<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\VotingController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes — MMU Direct Voting System
|--------------------------------------------------------------------------
| Maps directly onto the modules in Section 3.3.3:
|   - User authentication module
|   - Voting module
|   - Results and audit module
|   - Administration dashboard
*/

// Public verification — no auth required, anonymous by design (Section 2.4.4)
Route::post('/receipts/verify', [VotingController::class, 'verifyReceipt']);

// Two-factor authentication (Section 2.4.2)
Route::post('/auth/check-reg-number', [AuthController::class, 'checkRegNumber']);
Route::post('/auth/verify-otp', [AuthController::class, 'verifyOtp']);

// Voting (requires Authorization: Bearer <voting_session_token>)
// `session.timeout` middleware enforces the auto-logout requirement
// from Section 1.3 "Session Management" — see app/Http/Middleware/EnsureSessionNotExpired.php
Route::middleware('session.timeout')->group(function () {
    Route::get('/ballot', [VotingController::class, 'ballot']);
    Route::post('/ballot/cast', [VotingController::class, 'castBallot']);
});

// Election board admin dashboard (would sit behind its own admin auth guard)
Route::prefix('admin')->group(function () {
    Route::get('/turnout', [AdminController::class, 'turnout']);
    Route::post('/issue-voting-codes', [AdminController::class, 'issueVotingCodes']);
    Route::get('/results', [AdminController::class, 'results']);
});
