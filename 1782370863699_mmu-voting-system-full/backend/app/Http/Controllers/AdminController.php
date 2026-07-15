<?php

namespace App\Http\Controllers;

use App\Models\Position;
use App\Models\Student;
use App\Services\OtpService;
use App\Services\TallyingService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/**
 * Implements the "Administration dashboard (for monitoring election
 * progress and managing voters)" module from Section 3.3.3, plus the
 * automated tallying engine exposed to the election board only after
 * polls close at 18:00 hrs.
 *
 * In a real deployment this controller sits behind the election board's
 * own authenticated admin guard (separate from student auth) — omitted
 * here for brevity but flagged clearly so it is not forgotten.
 */
class AdminController extends Controller
{
    public function __construct(private OtpService $otpService, private TallyingService $tallying) {}

    /** Live turnout monitoring: how many eligible students have cast at least one ballot. */
    public function turnout()
    {
        $totalEligible = Student::where('is_eligible', true)->count();
        $totalVoted = Student::where('is_eligible', true)
            ->whereHas('ballots')
            ->count();

        return response()->json([
            'total_eligible' => $totalEligible,
            'total_voted' => $totalVoted,
            'turnout_percent' => $totalEligible ? round(($totalVoted / $totalEligible) * 100, 2) : 0,
        ]);
    }

    /** Generates & "sends" (Section 1.3 OTP delivery) voting codes ahead of election day. */
    public function issueVotingCodes(Request $request)
    {
        $request->validate(['election_date' => 'required|date']);
        $expiresAt = Carbon::parse($request->election_date)->setTime(18, 0, 0);

        $issued = [];
        foreach (Student::where('is_eligible', true)->get() as $student) {
            $result = $this->otpService->generateFor($student, $expiresAt);
            // In production: dispatch Mail::to($student->email)->send(new VotingCodeMail($result['plain_code']))
            // and queue the printed-slip batch job here.
            $issued[] = ['reg_number' => $student->reg_number, 'email' => $student->email];
        }

        return response()->json(['message' => count($issued) . ' voting codes issued.', 'students' => $issued]);
    }

    /** Results endpoint — only returns data once polls have closed (18:00 hrs). */
    public function results()
    {
        if (! $this->tallying->pollsAreClosed()) {
            return response()->json(['message' => 'Results are unavailable until polls close at 18:00 hrs.'], 403);
        }

        return response()->json(['results' => $this->tallying->tallyAll()]);
    }
}
