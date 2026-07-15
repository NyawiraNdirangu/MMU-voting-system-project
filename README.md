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
