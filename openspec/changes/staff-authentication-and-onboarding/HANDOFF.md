# Handoff: Staff Authentication & Resilient Onboarding

## Implementation Summary
Delivered complete staff authentication overhaul under `openspec/changes/staff-authentication-and-onboarding/`:
1. **Prerequisite & Schema Migration:**
   - Restored `UNIQUE(user_id)` on `staff_profiles` in `system/database/migrations/2026_10_01_130000_create_staff_authentication_tables.php`.
   - Created `staff_authentication_states`, `staff_activation_vouchers`, `staff_authentication_attempts`, `staff_provider_identities`, and `staff_two_factor_recovery_codes`.
   - Backfilled all 7 seeded staff accounts with active authentication states.
2. **Svelte 5 Login UI:**
   - Redesigned `system/resources/js/Pages/Auth/Login.svelte` with Svelte 5 runes (`$state`, `$derived`), locked UI kit (layered glass/paper, 0.5rem radius, IBM Plex Sans), branded Google Sign-In button, password reveal toggle (`Eye`/`EyeOff`), and applicant redirection link.
3. **Headless Fortify & 2FA Pipeline:**
   - Configured `system/config/fortify.php` with `Fortify::ignoreRoutes()`.
   - Pipeline stages: `ValidateStaffPrimaryCredentials` and `RedirectIfStaffTwoFactorAuthenticatable`.
   - Actions: `BeginStaffAuthentication`, `CompleteStaffAuthentication`, `ConsumeStaffTwoFactorChallenge`.
   - RFC 6238 TOTP anti-replay tracking via `two_factor_last_accepted_step`.
   - Built `system/resources/js/Pages/Auth/TwoFactorChallenge.svelte`.
4. **Dual-Delivery HR Activation Vouchers & Setup:**
   - Actions: `IssueStaffActivationVoucher`, `ReissueStaffActivationVoucher`, `RevokeStaffActivationVoucher`, `RedeemStaffActivationVoucher`, `SetStaffSetupPassword`, `ConfirmStaffTwoFactorEnrollment`, `CompleteStaffAccountSetup`.
   - Dual delivery: In-person printable QR slip (128-bit random QR token + 40-bit 8-char Base32 fallback `XXXX-XXXX`) AND direct queued email link (`StaffActivationInviteMail`) using URI fragment `#v=REF&t=TOKEN` preventing automated link-scanner GET prefetch consumption.
   - Atomic invalidation of uncompleted pending setup attempts upon voucher reissue or revocation.
   - Built `system/resources/js/Pages/Staff/Activate.svelte`, `AccountSetup.svelte`, and `VoucherDialog.svelte`.
5. **Role-Based MFA Policy Engine:**
   - Configured `system/config/ciam.php` with disjoint `enforced_roles` (HR, Registrar, Guidance) and `exempt_roles` (Program Head, Dean, Secretary).
   - Policy evaluator `StaffMfaPolicy` with explicit HR database force flag.
   - 3-branch login ingress in `RedirectIfStaffTwoFactorAuthenticatable`:
     - Branch 1: Confirmed TOTP factor -> `/two-factor-challenge`.
     - Branch 2: Enforced role without TOTP -> `/staff/account-setup` (`purpose = 'mfa_enrollment'`).
     - Branch 3: Exempt role without TOTP (e.g. Program Head) -> immediate login to `/staff` dashboard.
6. **Workstation Ergonomics & Persistence:**
   - Redesigned `system/resources/js/Pages/Auth/Login.svelte` with `localStorage` email hint caching, autofocusing password, "Forget saved account" action, and URL shortcut prefill `?account=`.
   - Connected standard `remember_web_*` encrypted HTTP-only session cookie in `CompleteStaffAuthentication`.
   - Zero password storage in client-side cookies or `localStorage`.
7. **Google Verified-Email Auto-Linking & Offline Continuity:**
   - Implemented in `AuthenticateGoogleCallback`.
   - Auto-binds Google identity when `email_verified === true` and domain is in `config('ciam.google.allowed_domains')`.
   - Evaluates 3-branch MFA policy on auto-link (direct dashboard for exempt Program Heads/Deans; setup wizard for enforced roles).
   - 100% offline password fallback: email + password login remains operational during campus internet or Google outages.
8. **Segmented Bits UI PinInput Component (OTP UX Fix):**
   - Created reusable `resources/js/Components/ui/pin-input/` powered by `bits-ui` v2.
   - 3-and-3 cell structure with visual separator dot (`•`).
   - `pasteTransformer` automatically strips spaces, dashes, and non-digits without truncation.
   - Triggers `formElement.requestSubmit()` on 6th digit.
   - Eradicated the HTML5 `pattern="[0-9]{6}"` "Please match the requested format" browser validation error.
## Demo Credentials & Starting State

### Staff Credentials
- **HR Admin:** `hr.admin@nexiam.test` / `password`
- **Registrar Clerk:** `registrar.clerk@nexiam.test` / `password`
- **Guidance Counselor:** `guidance.counselor@nexiam.test` / `password`

### Applicant Credentials (D-085 Unchanged)
- **Accepted Applicant:** `DEMO-ACPT` / `2003-09-25`
- **Pending Applicant:** `DEMO-PEND` / `2003-09-25`

## Verification Evidence
- **Feature Tests:** 39/39 passed (232 assertions) across `tests/Feature/Auth/`.
- **Personnel Tests:** 26/26 passed (168 assertions) across `tests/Feature/Staffing/PersonnelLifecycleTest.php`.
- **PostgreSQL Concurrency Acceptance:** 2/2 passed (4 assertions) via `phpunit.pg.xml` proving atomic single-use voucher and recovery code redemption under concurrent processes.
- **Code Style:** Pint formatted and passed with zero diagnostics.
## Verification Commands
```bash
# Run all Auth feature tests:
docker compose exec -T app php artisan test --compact tests/Feature/Auth/

# Run PostgreSQL concurrency acceptance test:
docker compose exec -T app php artisan test -c phpunit.pg.xml --compact tests/Unit/Auth/StaffAuthPostgresAcceptanceTest.php

# Run Personnel lifecycle regression test:
docker compose exec -T app php artisan test --compact tests/Feature/Staffing/PersonnelLifecycleTest.php
```

## Key Feature URLs
- Staff Login: `/login`
- Two-Factor Challenge: `/two-factor-challenge`
- Account Setup Wizard: `/staff/account-setup`
- Voucher Activation Landing: `/staff/activate`
- Personnel Management: `/staff/personnel`
- Google OAuth Redirect: `/auth/google`
- Applicant Portal: `/applicant/login`

## Blank staff login — asset repair, live verified (2026-10-20)

- Owner: this change's Phase 2/10 login and email-hint contract; no new UI, authentication or authorization policy.
- Reproduced `/login` locally as an empty page with `ReferenceError: isRememberedEmail is not defined` in `Login-CjOjU8b7.js`, loaded by `app-BvSXHLXP.js`. The served chunk referenced the identifier without declaring it. Current source already declares `$state(false)`; blame traces that declaration to `cc1bd781` (2026-10-13). Source component tests passed before publication. This proves source/build divergence, not which editing session produced the incomplete build.
- Both existing release manifests had SHA-256 `8394242f985bf87c48ee18fd4654c8b403c704c1821be143007ab79f67dc66e0`, matching the recorded OMR release. Concurrent QR/login source additions were preserved. No source state workaround or auth bypass was introduced.
- Built from `system/`: `npm run build -- --outDir public/build-login-repair-20261020 --base /build/` passed in 61s (62.95s wall). Checked 546 manifest-referenced files and import keys, checksum-checked existing same-name files, copied additively to `system/public/build/` and `system/storage/app/nexiam-public-build/`, and switched manifests by temporary-file rename after checking the prior manifests had not changed. Old hashed assets remain available.
- Release manifest SHA-256: `bb73d93fbdf47ee149a87f3702da77ffbec41efbfd69af6f4449037d53302db2`; entry `app-CSEbM8Di.js`, staff login `Login-D5XAIghz.js`. Prior manifests and retained staged build: `/tmp/nexiam-login-repair-20261020/`.
- Verification: staff/applicant login Vitest files passed 4 tests; added account-shortcut/password-focus/Forget-account regression and reran staff file: 3 passed. Actual public anonymous staff form rendered, existing Guidance credentials completed password sign-in to the rendered `/staff` dashboard, no observed page exceptions. Actual local 390px login rendered at document/scroll width 390, with working Forget account and password reveal. Dashboard screenshot: `/tmp/nexiam-login-repair-20261020/staff-login-success.png`.
- Starting state/URLs: `/login`, `/applicant/login`; existing `guidance.counselor@nexiam.test` / `password` verified publicly. No seed/reset command is required or authorized for this repair. No credentials, factors, grants, domain data, migrations, Google secrets or runtime configuration changed. Google OAuth and MFA completion were not exercised.
- Earlier backend log mentioning missing `IndividualScoringReadiness` is a separate concurrent scoring dependency, not this JavaScript exception; actual post-repair public Guidance dashboard rendered successfully. No scoring implementation was changed.
