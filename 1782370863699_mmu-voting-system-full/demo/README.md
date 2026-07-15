# Demo Walkthrough

Just open `index.html` in any browser — no server, no install.

## Suggested click-through (for presenting to your supervisor)

1. **Vote** tab → enter reg number `BUS-242-077/2022` → Continue
2. Enter the OTP shown on screen (`111111`) → Verify & Continue
   - Notice the screen says this code is "normally never shown" — it's
     surfaced here purely so you don't need a real mailbox for the demo.
3. Pick a candidate for each position shown — note only **Chairperson**,
   **Secretary General**, and **FOBE Representative** appear, because this
   student is in FOBE, Year 3 — this is the Section 1.3 Access Control rule.
4. Re-enter the OTP (`111111`) and click **Cast My Vote**.
5. Note the receipt codes — copy one.
6. Go to **Verify My Vote**, paste the receipt code, click Check — see it
   confirmed without revealing the candidate chosen.
7. Go to **Election Board** → see turnout tick up → click
   **"Demo: Force-Close Polls"** to simulate the 18:00 hrs cutoff → results
   table appears with decrypted tallies.
8. Try logging in again with the same reg number/OTP — it will correctly
   reject the reused, already-spent OTP (double-vote / replay prevention).
9. Try a second demo account (`BUS-242-008/2023`, OTP `222222`, CIT
   faculty Year 2) to see a *different* set of positions appear — proving
   access control is per-student, not hardcoded.

## What's deliberately simplified here vs. the real backend

| This demo | Real backend (`/backend`) |
|---|---|
| Base64 "encryption" | AES-256-CBC via Laravel `Crypt` |
| In-memory JS array | MySQL via Eloquent models |
| OTP shown on screen | Emailed + printed, never displayed |
| No real session timeout | `EnsureSessionNotExpired` middleware enforces a 10-minute cutoff |

Point your supervisor at this file to show you understand the gap between
"demonstration" and "production-ready" — that distinction is exactly what a
good proposal defense expects you to be able to articulate.
