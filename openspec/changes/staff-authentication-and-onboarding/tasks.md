# Tasks: Staff Authentication & Onboarding

## Phase 1: Database Migrations & State Entities
- [x] 1.1 Create migration to restore `UNIQUE(user_id)` on `staff_profiles` if absent.
- [x] 1.2 Create migration for `staff_authentication_states`, `staff_activation_vouchers`, `staff_authentication_attempts`, `staff_provider_identities`, and `staff_two_factor_recovery_codes`.
- [x] 1.3 Backfill `staff_authentication_states` for all existing staff profiles.
- [x] 1.4 Create Eloquent models in `app/Models/Auth/` with encrypted casts and relationships.

## Phase 2: Svelte 5 Login UI Redesign
- [x] 2.1 Overhaul `resources/js/Pages/Auth/Login.svelte` with Svelte 5 runes (`$state`, `$derived`).
- [x] 2.2 Add password visibility toggle with Lucide `Eye`/`EyeOff` and Bits UI button.
- [x] 2.3 Add official branded Google Sign-In button and "or continue with password" divider.
- [x] 2.4 Add applicant portal navigation routing to `/applicant/login` and campus assistance modal.

## Phase 3: Headless Fortify & 2FA Pipeline
- [x] 3.1 Install and configure `laravel/fortify` with `Fortify::ignoreRoutes()`.
- [x] 3.2 Implement `ValidateStaffPrimaryCredentials` and `RedirectIfStaffTwoFactorAuthenticatable` pipeline stages.
- [x] 3.3 Implement `BeginStaffAuthentication`, `ConsumeStaffTwoFactorChallenge`, and `CompleteStaffAuthentication` actions.
- [x] 3.4 Build Svelte 5 `resources/js/Pages/Auth/TwoFactorChallenge.svelte` with numeric OTP input, anti-replay check, and recovery code fallback.

## Phase 4: HR Voucher & Onboarding Setup
- [x] 4.1 Implement `IssueStaffActivationVoucher`, `ReissueStaffActivationVoucher`, `RevokeStaffActivationVoucher`, and `RedeemStaffActivationVoucher` actions.
- [x] 4.2 Update `CreateStaffAccount` action and `PersonnelController` to use activation vouchers instead of admin-assigned passwords.
- [x] 4.3 Build Svelte 5 `resources/js/Pages/Staff/AccountSetup.svelte` onboarding wizard (password choice, TOTP QR setup, recovery code pack).
- [x] 4.4 Build Svelte 5 `VoucherDialog.svelte` inside `resources/js/Pages/Staff/Personnel/Index.svelte` for printing voucher slips.

## Phase 5: Google Socialite Identity Binding
- [x] 5.1 Install and configure `laravel/socialite` for Google OAuth.
- [x] 5.2 Implement `GoogleAuthController` redirect and callback endpoints.
- [x] 5.3 Enforce subject identity binding in `LinkGoogleAccount` and `AuthenticateGoogleCallback` actions (strict `sub` lookup, `email_verified` check, no auto-attach on email).

## Phase 6: Full Verification & Handoff
- [x] 6.1 Implement Pest feature tests under `tests/Feature/Auth/`: `StaffAuthenticationTest`, `StaffActivationVoucherTest`, `StaffAccountSetupTest`, `StaffTwoFactorAuthenticationTest`, `StaffGoogleAuthenticationTest`.
- [x] 6.2 Implement PostgreSQL concurrency acceptance test for voucher and recovery code redemption races.
- [x] 6.3 Run full quality suite (Pint, Pest, TypeScript, svelte-check) and update `HANDOFF.md`.

## Phase 7: Role-Based MFA Policy Engine
- [x] 7.1 Add `config/ciam.php` with disjoint `enforced_roles` and `exempt_roles` staff-role lists.
- [x] 7.2 Implement `StaffMfaPolicy::isMfaRequired($user)` as the single MFA policy decision point, honoring confirmed factors independently of role enrollment policy.
- [x] 7.3 Cover enforced-role, exempt-role, and confirmed-factor decisions with focused policy tests.

## Phase 8: Login Ingress & Setup Wizard Hardening
- [x] 8.1 Route confirmed-factor staff to `/two-factor-challenge` after primary credential verification.
- [x] 8.2 Route unenrolled staff requiring MFA to `/staff/account-setup` using a session-bound attempt with `purpose = 'mfa_enrollment'`.
- [x] 8.3 Complete login directly to `/staff` for unenrolled staff exempt from MFA.
- [x] 8.4 Cover all three ingress branches and ensure restricted pending attempts do not authenticate before their required completion condition.

## Phase 9: Dual-Delivery Activation & Reissue Invalidation
- [x] 9.1 Deliver activation vouchers as both a printable in-person QR slip and an email invitation link using `#v=REF&t=TOKEN`.
- [x] 9.2 Extract email-link secrets client-side and redeem only through explicit POST; prove passive GET requests do not consume vouchers.
- [x] 9.3 Atomically invalidate voucher-bound pending attempts on voucher reissue and revocation, including their session bindings.
- [x] 9.4 Cover both delivery paths, passive-link scanning, and pending-attempt invalidation on reissue/revocation.

## Phase 10: Workstation Ergonomics
- [x] 10.1 Cache and restore only the login email hint using `localStorage`, and prefill the email from `?account=`.
- [x] 10.2 Implement the trusted-workstation option with `remember_web_*` session cookies.
- [x] 10.3 Ensure login passwords are never persisted in browser storage or cookies and cover the email-prefill and remember-session behaviors.

## Phase 11: Segmented PinInput OTP Component
- [x] 11.1 Build reusable Bits UI v2 PinInput component (`resources/js/Components/ui/pin-input/`) with 3-and-3 cell layout and center dot separator.
- [x] 11.2 Sanitize pasted input using `pasteTransformer` to strip non-digit characters and handle spaces/hyphens without digit truncation.
- [x] 11.3 Auto-submit via `formElement.requestSubmit()` on 6th digit completion in both `TwoFactorChallenge.svelte` and `AccountSetup.svelte`.
- [x] 11.4 Eliminate HTML5 `pattern="[0-9]{6}"` on outer inputs to eradicate the browser "Please match the requested format" error.

## Phase 12: Google Verified-Email Auto-Linking & Offline Continuity
- [x] 12.1 Auto-link Google accounts when `email_verified === true` and domain is in `config('ciam.google.allowed_domains')`.
- [x] 12.2 Atomically create `StaffProviderIdentity` and audit `auth.staff_google_autolinked` on first Google login for matching active staff.
- [x] 12.3 Route auto-linked Google logins through 3-branch MFA policy (challenge if enrolled, setup if enforced, direct dashboard if exempt).
- [x] 12.4 Preserve 100% offline password continuity when Google servers or campus WAN connections drop.

## Phase 14: Blank login asset recovery (2026-10-20)
- [x] 14.1 Reproduce the served login exception and distinguish current source from the incomplete published chunk.
- [x] 14.2 Preserve concurrent source changes and old assets; build and additively publish a complete manifest-checked release to both existing asset destinations.
- [x] 14.3 Extend email-shortcut/focus/forget regression coverage; verify public password sign-in to `/staff`, narrow login controls and record exact evidence/recovery in HANDOFF.
