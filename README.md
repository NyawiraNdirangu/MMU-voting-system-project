# MMU Direct Voting System — Reference Implementation

This is a working proof-of-concept implementation of the system described in
*"Multimedia University Direct Voting System"* (Joshua Misati et al., June 2026).
It implements every functional feature from Chapter 1 (Sections 1.3–1.9) and
follows the technology stack and module breakdown from Chapter 3 (React.js,
PHP-Laravel, MySQL; Section 3.3.3 module list).

## What's included

```
mmu-voting-system/
├── backend/        Laravel 11 API (PHP) — auth, voting, tallying, audit log
├── frontend/        React 18 SPA — login, ballot, receipt, verification, admin
└── demo/            Self-contained HTML/JS demo (no install needed — open and click)
```

## Proposal feature → code map

| Proposal feature (section) | Where it lives |
|---|---|
| Two-factor auth: ID + OTP (1.3, 2.4.2) | `backend/app/Http/Controllers/AuthController.php` |
| One-Time Voting Code, hashed, single-use (1.3, 1.9) | `backend/app/Services/OtpService.php` |
| Ballot encryption before DB insert (1.3, 1.9) | `backend/app/Services/BallotEncryptionService.php` |
| Receipt code + audit verification (1.3, 2.4.4) | `VotingController::castBallot` / `verifyReceipt` |
| Access control by faculty/year (1.3) | `backend/app/Models/Position.php::visibleTo()` |
| Session timeout on shared kiosks (1.3) | `backend/app/Http/Middleware/EnsureSessionNotExpired.php` |
| Automated tallying at 18:00 hrs cutoff (1.9, 3.3.3) | `backend/app/Services/TallyingService.php` |
| Login attempt / IP / device logging (2.4.2) | `AuthController::logAttempt`, `login_attempts` table |
| Admin/election board dashboard (3.3.3) | `AdminController.php`, `frontend/.../AdminDashboard.jsx` |
| Double-vote prevention | DB unique constraint `(student_id, position_id)` + app-level check |

## Honest limitations of this prototype

- **Not deployed.** This sandbox cannot run a live PHP/MySQL server, so the
  Laravel code is real and runnable but untested against a live database here.
  The `demo/` folder gives you something clickable right now using the same
  logic in plain JavaScript.
- **Mail/SMS dispatch is mocked.** `AdminController::issueVotingCodes` shows
  where you'd call `Mail::to($student->email)->send(...)` — wire up an actual
  Mailable once you have SMTP credentials.
- **Admin auth is not implemented.** The election board routes (`/admin/*`)
  have no auth guard yet — add Laravel Sanctum or a simple admin login before
  any real deployment.
- **No blockchain/advanced cryptography.** The proposal's "Ballot Cryptography"
  is satisfied with Laravel's built-in AES-256-CBC (`Crypt` facade), which is
  appropriate for a Ksh 17,000 budget system — flag this explicitly in your
  report rather than overclaiming military-grade security.

## Running the backend (Laravel)

```bash
cd backend
composer install
cp .env.example .env
php artisan key:generate
# create a MySQL database named mmu_voting, then:
php artisan migrate
php artisan db:seed --class=Database\\Seeders\\ElectionSeeder
php artisan serve   # http://localhost:8000
```

## Running the frontend (React)

```bash
cd frontend
npm install
cp .env.example .env
npm start            # http://localhost:3000
```

## Running the standalone demo (no install required)

Open `demo/index.html` directly — see `demo/README.md` for the walkthrough
script (sample reg numbers + OTPs are printed on screen).
