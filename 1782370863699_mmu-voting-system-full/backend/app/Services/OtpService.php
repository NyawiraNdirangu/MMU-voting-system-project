<?php

namespace App\Services;

use App\Models\Student;
use App\Models\VotingCode;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Implements "Unique Voting Codes" (Section 1.3) and the
 * "One-Time Voting Code (OTP)" definition (Section 1.9):
 *
 *   - A 6-digit numeric code is generated per student ahead of election day.
 *   - It is hashed (never stored in plaintext) — mirrors how passwords are
 *     handled, so a database leak does not leak usable voting codes.
 *   - It is delivered via the student's MMU email AND a printed slip
 *     (dispatch is mocked here as a Mailable; see sendCode()).
 *   - It expires at the close of the election window (18:00 hrs on
 *     election day) and is single-use, consumed the instant a ballot
 *     is submitted (see VotingController::castBallot()).
 */
class OtpService
{
    public function generateFor(Student $student, \DateTimeInterface $expiresAt): array
    {
        $plainCode = (string) random_int(100000, 999999);

        $votingCode = VotingCode::updateOrCreate(
            ['student_id' => $student->id],
            [
                'code_hash' => Hash::make($plainCode),
                'is_used' => false,
                'used_at' => null,
                'expires_at' => $expiresAt,
            ]
        );

        // In production this plaintext code is only ever used once, here,
        // to email it / render it for the printed slip batch — it is
        // never persisted unencrypted.
        return ['voting_code' => $votingCode, 'plain_code' => $plainCode];
    }

    public function verify(VotingCode $votingCode, string $suppliedCode): bool
    {
        if ($votingCode->is_used || $votingCode->isExpired()) {
            return false;
        }

        return Hash::check($suppliedCode, $votingCode->code_hash);
    }

    public function markUsed(VotingCode $votingCode): void
    {
        $votingCode->update(['is_used' => true, 'used_at' => now()]);
    }

    /**
     * Generates a unique, unguessable receipt code shown to the voter
     * after a successful ballot submission (Section 2.4.4).
     */
    public function generateReceiptCode(): string
    {
        return strtoupper(Str::random(4)) . '-' . strtoupper(Str::random(4)) . '-' . strtoupper(Str::random(4));
    }
}
