<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Ballot;
use App\Models\Position;
use App\Models\Student;
use App\Services\BallotEncryptionService;
use App\Services\OtpService;
use App\Services\TallyingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

/**
 * Implements the Voting module described in Section 3.3.3:
 * digital ballot, vote encryption, and vote submission — plus the
 * Results and Audit module: automated tallying, anonymous audit log,
 * and receipt code generation.
 */
class VotingController extends Controller
{
    public function __construct(
        private BallotEncryptionService $encryption,
        private OtpService $otpService,
        private TallyingService $tallying,
    ) {}

    /** Returns the positions/candidates visible to this student (Section 1.3 Access Control). */
    public function ballot(Request $request)
    {
        $student = $this->studentFromToken($request);

        return response()->json([
            'positions' => Position::visibleTo($student),
            'already_voted_position_ids' => $student->ballots()->pluck('position_id'),
        ]);
    }

    /**
     * Casts one or more ballots in a single atomic transaction.
     * Payload: { votes: [{ position_id, candidate_id }, ...], otp }
     */
    public function castBallot(Request $request)
    {
        $request->validate([
            'otp' => 'required|string|size:6',
            'votes' => 'required|array|min:1',
            'votes.*.position_id' => 'required|integer|exists:positions,id',
            'votes.*.candidate_id' => 'required|integer|exists:candidates,id',
        ]);

        $student = $this->studentFromToken($request);

        if ($this->tallying->pollsAreClosed()) {
            return response()->json(['message' => 'Voting has closed for the day (18:00 hrs cutoff).'], 403);
        }

        $votingCode = $student->votingCode;
        if (! $votingCode || ! $this->otpService->verify($votingCode, $request->otp)) {
            return response()->json(['message' => 'Invalid or expired OTP. Vote not recorded.'], 401);
        }

        // Reject any position the student has already voted for —
        // belt-and-suspenders on top of the DB unique constraint.
        $alreadyVoted = $student->ballots()->pluck('position_id')->all();
        foreach ($request->votes as $vote) {
            if (in_array($vote['position_id'], $alreadyVoted)) {
                return response()->json(['message' => 'You have already voted for one of the selected positions.'], 409);
            }
        }

        $receipts = [];

        DB::transaction(function () use ($request, $student, $votingCode, &$receipts) {
            foreach ($request->votes as $vote) {
                $receiptCode = $this->otpService->generateReceiptCode();
                $castAt = now();

                Ballot::create([
                    'student_id' => $student->id,
                    'position_id' => $vote['position_id'],
                    'encrypted_choice' => $this->encryption->encryptChoice($vote['candidate_id']),
                    'receipt_code' => $receiptCode,
                    'cast_at' => $castAt,
                ]);

                // Append-only, anonymous: links ONLY to position + receipt
                // code, never to student_id or candidate_id (Section 1.9
                // "Voter-Verifiable Audit Log").
                AuditLog::create([
                    'receipt_code' => $receiptCode,
                    'position_id' => $vote['position_id'],
                    'recorded_at' => $castAt,
                    'is_valid' => true,
                ]);

                $receipts[] = ['position_id' => $vote['position_id'], 'receipt_code' => $receiptCode];
            }

            // OTP is single-use: consumed only once the ballot transaction commits.
            $this->otpService->markUsed($votingCode);
        });

        return response()->json([
            'message' => 'Vote(s) recorded successfully.',
            'receipts' => $receipts,
        ], 201);
    }

    /**
     * Public verification endpoint (Section 2.4.4): a voter enters their
     * receipt code and learns whether their vote was recorded and when —
     * WITHOUT revealing which candidate they chose, unless they explicitly
     * request that (handled separately, requiring re-authentication).
     */
    public function verifyReceipt(Request $request)
    {
        $request->validate(['receipt_code' => 'required|string']);

        $log = AuditLog::where('receipt_code', $request->receipt_code)->with('position')->first();

        if (! $log) {
            return response()->json(['found' => false, 'message' => 'No vote found for this receipt code.'], 404);
        }

        return response()->json([
            'found' => true,
            'is_valid' => $log->is_valid,
            'position' => $log->position->title,
            'recorded_at' => $log->recorded_at->toIso8601String(),
        ]);
    }

    private function studentFromToken(Request $request): Student
    {
        $payload = json_decode(Crypt::decryptString($request->bearerToken()), true);
        return Student::findOrFail($payload['student_id']);
    }
}
