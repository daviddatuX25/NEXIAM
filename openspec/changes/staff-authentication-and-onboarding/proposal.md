# OpenSpec Proposal: Staff Authentication, HR Onboarding & Resilient MFA

## 1. Problem Statement
The current NEXIAM staff authentication path relies on an E1 synthetic placeholder in `AuthenticatedSessionController.php` with direct `Auth::attempt()`, unverified password resets, and no MFA. 

In Philippine State Universities & Colleges (SUCs) and Local Universities & Colleges (LUCs):
1. **Email Domain Fragmentation:** Campuses frequently lack universal institutional email accounts (`@univ.edu.ph`). Staff, adjuncts, and clerks use personal Gmail or third-party email addresses.
2. **SMTP Fragility:** Campus servers suffer from outbound port 25/587 blocking, lack of domain DKIM/SPF, and aggressive spam filters, rendering email-based activation unreliable or impossible.
3. **No SMS Budget:** Cellular OTP gateways are cost-prohibitive and fail in concrete campus dead zones.
4. **Password Overhead:** Manual password resets place an unsustainable administrative burden on HR.
5. **Legacy Vulnerabilities:** The legacy application attempted Google login via email string matching (`LOWER(TRIM(email))`), creating an account takeover vulnerability.

Applicant authentication is separately locked under **Decision D-085 (Access Key + Birthdate)** and must remain strictly isolated.

## 2. Proposed Solution
A modular, resilient, offline-capable staff authentication and onboarding system:

1. **Svelte 5 Login UI Overhaul:**
   - Layered paper/glass aesthetic (`ui-kit-locked-start-set.md`), 0.5rem radius, IBM Plex Sans typography.
   - Branded Google Sign-In button, password reveal toggle (`Eye`/`EyeOff`), "Trust this personal device" option, and distinct link routing applicants to `/applicant/login`.
2. **Dual-Delivery HR Voucher Lifecycle:**
   - HR creates staff without setting a password and issues an ephemeral 24-hour activation voucher: a 128-bit random token in a QR code, plus an independent 40-bit 8-character Base32 fallback (`XXXX-XXXX`).
   - Deliver the voucher both as an in-person printable slip and an email invitation link whose secret is carried in the `#v=REF&t=TOKEN` URL fragment. The fragment keeps the token out of HTTP requests and prevents passive GET link scanners from redeeming or burning it; redemption remains an explicit POST.
   - Reissue or revocation invalidates any pending authentication/setup attempt bound to the prior voucher.
   - Staff redeem at `/staff/activate` and continue to `/staff/account-setup` to choose their own password and enroll TOTP when required.
3. **Headless Fortify & Role-Based 2FA Pipeline:**
   - Headless Laravel Fortify handles the authentication pipeline (`Fortify::ignoreRoutes()`).
   - A role-based `StaffMfaPolicy` reads `config/ciam.php` (`enforced_roles` and `exempt_roles`) to decide whether unenrolled staff must enroll MFA.
   - Primary credentials establish a restricted session-bound pending attempt in `staff_authentication_attempts`. Web guard login is deferred until MFA/setup completion.
   - Login ingress has three branches: enrolled staff with a confirmed factor go to `/two-factor-challenge`; unenrolled staff whose role requires MFA go to `/staff/account-setup` with attempt purpose `mfa_enrollment`; unenrolled exempt staff complete login directly to `/staff`.
   - Authenticator-app TOTP (RFC 6238) with anti-replay tracking (`two_factor_last_accepted_step`) and 8 SHA-256 hashed recovery codes.
4. **Google Socialite with Explicit Subject Binding:**
   - Initial linking requires an active staff session or valid setup voucher proof.
   - Matches immutable Google `sub` and requires `email_verified=true`. No auto-attaching on email.
5. **Database Integrity, Concurrency & Workstation Ergonomics:**
   - Restore `UNIQUE(user_id)` on `staff_profiles`.
   - Dedicated tables: `staff_authentication_states`, `staff_activation_vouchers`, `staff_authentication_attempts`, `staff_provider_identities`, `staff_two_factor_recovery_codes`.
   - Cache only the login email hint in browser `localStorage`, accept `?account=` as a login email prefill, and use `remember_web_*` session cookies for trusted workstations. Passwords SHALL never be stored in browser storage or cookies.

## 3. Success Criteria
- [ ] Existing staff can log in and reach `/staff` through the correct enrolled, MFA-enforced, or exempt ingress branch.
- [ ] HR can deliver activation vouchers as printable slips and email invitation links; passive GET link scans do not consume vouchers, and reissue/revocation invalidates bound pending attempts.
- [ ] Staff can redeem vouchers and self-select passwords; enforced roles enroll TOTP before access, while exempt unenrolled staff can log in directly.
- [ ] TOTP codes cannot be replayed within the same time step; Google OAuth links by immutable `sub` without unverified-email hijacking.
- [ ] Login remembers only an email hint, supports `?account=` prefill and trusted-workstation session cookies, and never stores passwords in browser storage or cookies.
- [ ] No regression to applicant D-085 portal authentication.
