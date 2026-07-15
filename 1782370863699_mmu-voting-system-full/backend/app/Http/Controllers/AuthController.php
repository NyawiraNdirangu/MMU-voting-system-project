<?php

namespace App\Http\Controllers;

use App\Models\LoginAttempt;
use App\Models\Student;
use App\Services\OtpService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Jenssegers\Agent\Agent;

/**
 * Implements the two-factor authentication module described in
 * Section 1.4.2 (Specific Objectives) and Section 2.4.2:
 *   Factor 1 — something the student knows: registration number.
 *   Factor 2 — something the student has: the OTP from email/printed slip.
 *
 * Every attempt (success or failure) is logged with IP, device type and
 * timestamp to satisfy the suspicious-activity monitoring requirement in
 * Section 2.4.2.
 */
class AuthController extends Controller
{
    public function __construct(private OtpService $otpService) {}

    /** Step 1: verify reg number exists and is eligible. */
    public function checkRegNumber(Request $request)
    {
        $request->validate(['reg_number' => 'required|string']);

        $student = Student::where('reg_number', $request->reg_number)->first();

        if (! $student || ! $student->is_eligible) {
            $this->logAttempt($request, false, 'unknown_or_ineligible_reg_number');
            return response()->json(['message' => 'Registration number not recognised or not eligible to vote.'], 404);
        }

        return response()->json(['message' => 'Reg number verified. Enter the OTP sent to your MMU email / printed slip.']);
    }

    /** Step 2: verify the OTP and issue a short-lived signed voting session token. */
    public function verifyOtp(Request $request)
    {
        $request->validate([
            'reg_number' => 'required|string',
            'otp' => 'required|string|size:6',
        ]);

        $student = Student::where('reg_number', $request->reg_number)->first();

        if (! $student || ! $student->votingCode) {
            $this->logAttempt($request, false, 'no_voting_code_issued');
            return response()->json(['message' => 'No voting code on record for this student.'], 404);
        }

        if (! $this->otpService->verify($student->votingCode, $request->otp)) {
            $this->logAttempt($request, false, 'invalid_or_expired_otp', $student->reg_number);
            return response()->json(['message' => 'Invalid or expired OTP.'], 401);
        }

        $this->logAttempt($request, true, null, $student->reg_number);

        // Short-lived signed token identifying the voting session.
        // The OTP itself is NOT marked used yet — it is only consumed
        // once a ballot is actually submitted (see VotingController),
        // so a student who logs in but abandons voting can retry.
        $token = Crypt::encryptString(json_encode([
            'student_id' => $student->id,
            'issued_at' => now()->toIso8601String(),
        ]));

        return response()->json([
            'message' => 'OTP verified.',
            'voting_session_token' => $token,
            'student' => [
                'full_name' => $student->full_name,
                'faculty' => $student->faculty,
                'year_of_study' => $student->year_of_study,
            ],
        ]);
    }

    private function logAttempt(Request $request, bool $success, ?string $reason, ?string $regNumber = null): void
    {
        $agent = new Agent();
        $agent->setUserAgent($request->userAgent());

        LoginAttempt::create([
            'reg_number' => $regNumber ?? $request->input('reg_number', 'unknown'),
            'ip_address' => $request->ip(),
            'device_type' => $agent->device() ?: ($agent->isMobile() ? 'mobile' : 'desktop'),
            'was_successful' => $success,
            'failure_reason' => $reason,
        ]);
    }
}
