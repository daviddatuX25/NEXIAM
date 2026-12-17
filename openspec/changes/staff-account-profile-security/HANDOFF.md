# HANDOFF: Staff Account Profile Security, Session Epochs & MFA Lifecycle

## 1. Summary of Delivered Work
- **Session Epoch & Account Deactivation Guard:** `EnsureActiveStaffSession` middleware enforces active `staff_profiles.status` and validates `session('auth.session_version')` against `staff_authentication_states.session_version`. Account deactivation and password changes immediately invalidate stale sessions across campus terminals.
- **Profile Self-Service & Verified Email Change:** `/staff/profile` expanded from read-only view to full self-service following the legacy 2-column card layout (`Profile/Edit.svelte`). Display name edits, current-password-verified password updates, and pending email changes via `staff_email_changes` table and single-use verification links. Confirmation atomically swaps email, revokes linked Google accounts, bumps the session epoch, and emits audit evidence.
- **MFA Lifecycle Management:** Self-service recovery code regeneration (`POST /staff/profile/mfa/recovery-codes`), two-phase authenticator re-enrollment (`/staff/profile/mfa/re-enroll/begin` and `confirm`), and HR administrative MFA reset drill (`purpose='mfa_reset'`) via `VoucherDialog.svelte` and direct step-2 routing in `AccountSetup.svelte`.
- **Workstation Ergonomics & D-026 Google Remediation:** Client-side `IdleTimeoutGuard.svelte` mounted in `StaffLayout.svelte` (13m warning countdown, 15m auto-logout, `/staff/session-keepalive` ping). Removed insecure email auto-linking from `AuthenticateGoogleCallback`; implemented explicit authenticated account binding and password-verified unlinking from `/staff/profile`.

## 2. Developer-Ready Seed Credentials
All seed users use password `password`:
- **HR Administrator:** `hr.admin@nexiam.test`
- **Registrar Administrator:** `registrar.admin@nexiam.test`
- **Registrar Clerk:** `registrar.clerk@nexiam.test`
- **Guidance Counselor (MFA Enrolled):** `guidance.counselor@nexiam.test`
- **Program Head (MFA Optional):** `program.head.bsn@nexiam.test`
- **Dean (MFA Optional):** `dean.engineering@nexiam.test`

## 3. Database & Seeder Reset Commands
```bash
# From system/ directory:
docker compose exec -T app php artisan migrate:fresh --seed
# Or run specific identity seeder:
docker compose exec -T app php artisan db:seed --class=StaffIdentitySeeder
```

## 4. Key Feature URLs
- **Staff Profile & Security:** `http://localhost:18000/staff/profile`
- **Personnel Directory & Voucher Modal:** `http://localhost:18000/staff/personnel`
- **Staff Account Activation & Setup:** `http://localhost:18000/staff/activate`
- **Staff Login:** `http://localhost:18000/login`

## 5. Verification Commands
```bash
# Run Auth and Staff test suite (64 passed, 448 assertions):
docker compose exec -T app php artisan test --compact tests/Feature/Auth/ tests/Feature/Staff/

# Compile frontend assets:
npx vite build
```

## 6. Remembered Staff Restoration Gate

`EnsureActiveStaffSession` classifies staff from a fresh `StaffProfile` and `StaffAuthenticationState` and rejects absent/inactive identities and stale or forged session metadata before protected data is projected. Applicant-only identities and guests remain outside the staff-specific gate.

The founder selected **preserve secure remembered login**. A valid recaller must be bound at successful authentication to the current account epoch and confirmed-factor generation; missing session markers may be restored only from that validated server-side binding. The current middleware's blanket rejection of markerless staff recaller restoration is a temporary fail-closed state, not the accepted final behavior. The token-binding and full transition invalidation work remains open under OpenSpec tasks 6.2–6.5.

The self-password action commits password, remember-token rotation, session epoch, and audit evidence in one transaction. Regression coverage uses real encrypted recaller cookies, verifies restoration and provider validity before password mutation and rejection afterward, and checks audit-failure rollback. Successful profile-security test personas establish the current staff surface/epoch once at setup. Tests are authored but not run in this implementation pass.

### Verification for this correction
```bash
cd system
php artisan test --compact tests/Feature/Auth/StaffSessionEpochTest.php
php artisan test --compact tests/Feature/Staff/StaffProfileSecurityTest.php
vendor/bin/pint --dirty --format agent
```

Final test/format results remain pending integration verification. No server-side human-inactivity policy or polling exception was added.

## 7. Staff Profile Surface Boundary and Applicant Session Isolation Checkpoint (2026-10-15)

Delivered strict surface isolation between staff profile operations and applicant sessions without affecting concurrent print feature refactoring (`system/app/Reports/*`, `system/app/DocumentTemplate/*`, `DocumentPrintController.php` untouched):
1. **Session Lifecycle & Fixed Redirect:** In `ApplicantPortalController`, both `login()` and `redeemVoucher()` now pass through `establishApplicantSession()`: the previous session is invalidated, the new guard principal logged in, the session regenerated (rotating CSRF), and an explicit `auth.surface = 'applicant'` is written. `login()` now redirects directly to `route('applicant.portal')`, discarding stale `url.intended` staff paths.
2. **Typed Form Requests:** Created `RedeemApplicantLoginVoucherRequest` and `UpdateStaffProfileNameRequest`.
3. **Staff Surface Authorization:** Created `StaffSurface` predicate and `EnsureStaffSurface` middleware (alias `'staff.surface'` in `bootstrap/app.php`).
4. **Targeted Route Gating:** Nested `/staff/profile/*` and `/staff/profile/google/unlink` under `staff.surface` in `routes/web.php`. The public tokenized email confirmation route uses `staff.surface:allow-guest` to preserve anonymous link previews.
5. **Controller Gates:** `ProfileController::show()` asserts `$staffSurface->allows($request)` (aborts 403 on non-staff). `updateName()` validates authorization via `UpdateStaffProfileNameRequest`.

### Verification Evidence
```bash
docker compose exec -T app php artisan test --compact tests/Feature/Applicant/ApplicantSessionBoundaryTest.php tests/Feature/Staff/StaffProfileSurfaceBoundaryTest.php
# 8 passed (33 assertions)

docker compose exec -T app vendor/bin/pint --dirty --format agent
# 10 files checked, 2 fixed, clean formatting
```

All 8 boundary tests pass, proving:
- Stale `url.intended` (/staff/profile) is wiped upon applicant login.
- Stale staff session markers (`auth.surface`, `staff.pending_attempt_id`) are purged on login and voucher redemption.
- Authenticated applicants receive 403 on `/staff/profile` and `/staff/profile/name`.
- Staff members with active profiles retain full view and name update access.
- Guest email confirmation GET and HEAD remain accessible with valid tokens.
