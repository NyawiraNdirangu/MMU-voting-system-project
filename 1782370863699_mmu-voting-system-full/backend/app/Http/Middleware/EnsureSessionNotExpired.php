<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;

/**
 * Implements "Session Management" (Section 1.3): session timeout
 * mechanisms automatically log out inactive users to reduce the risk
 * of unauthorized access on shared devices (e.g. faculty computer
 * labs / kiosks, per Section 1.6 Scope).
 *
 * The voting session token issued by AuthController::verifyOtp() carries
 * an issued_at timestamp; this middleware rejects it once it is older
 * than SESSION_TIMEOUT_MINUTES (default 10), forcing re-authentication.
 */
class EnsureSessionNotExpired
{
    private const TIMEOUT_MINUTES = 10;

    public function handle(Request $request, Closure $next)
    {
        $token = $request->bearerToken();

        if (! $token) {
            return response()->json(['message' => 'Missing voting session token.'], 401);
        }

        try {
            $payload = json_decode(Crypt::decryptString($token), true);
            $issuedAt = \Carbon\Carbon::parse($payload['issued_at']);
        } catch (\Throwable $e) {
            return response()->json(['message' => 'Invalid voting session token.'], 401);
        }

        if ($issuedAt->diffInMinutes(now()) > self::TIMEOUT_MINUTES) {
            return response()->json(['message' => 'Session expired due to inactivity. Please log in again.'], 419);
        }

        return $next($request);
    }
}
