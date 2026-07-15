<?php

namespace App\Services;

use Illuminate\Support\Facades\Crypt;

/**
 * Implements "Ballot Cryptography" (Section 1.3) and "Vote Encryption"
 * (Section 1.9): every cast ballot is encrypted server-side before
 * database insertion so that nobody — including a database administrator
 * with raw read access — can see live tallies while polling is open.
 *
 * Laravel's Crypt facade uses AES-256-CBC with a random IV per encryption
 * and an HMAC for integrity, keyed off APP_KEY (config/app.php). This
 * satisfies the proposal's requirement that ballots be encrypted "before
 * database insertion" (Section 1.3) without the team needing to hand-roll
 * cryptographic primitives, which Sharma & Gupta (2022) note is a common
 * source of vulnerabilities in student-built secure systems.
 */
class BallotEncryptionService
{
    public function encryptChoice(int $candidateId): string
    {
        return Crypt::encryptString((string) $candidateId);
    }

    public function decryptChoice(string $ciphertext): int
    {
        return (int) Crypt::decryptString($ciphertext);
    }
}
