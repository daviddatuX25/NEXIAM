# OpenSpec Design: Staff Authentication, HR Onboarding & Resilient MFA

## 1. Architectural Overview
This design implements a defense-in-depth, offline-resilient staff authentication layer integrated with GF-21 CapabilityAuthorizer and Svelte 5.

```
                           AUTHENTICATION BOUNDARY
                           ═══════════════════════

  Primary Ingress           Local Password (Fortify Pipeline) │ Google OAuth (Socialite)
                                           │
  Pending Session           staff_authentication_attempts (Session-Bound Pending)
                                           │
  Challenge / Setup         /two-factor-challenge (TOTP) │ /staff/account-setup (Voucher)
                                           │
  Authorization Gate        CompleteStaffAuthentication (auth.surface = 'staff')
                                           │
  Application Surface       /staff (GF-21 CapabilityAuthorizer enforces permissions)
```

## 2. Database Schema
1. `staff_authentication_states`:
   - `user_id`: BIGINT PK references `staff_profiles(user_id)`.
   - `activation_completed_at`, `password_set_at`, `must_change_password`, `session_version`, `mfa_required`.
   - `two_factor_secret` (encrypted), `two_factor_confirmed_at`, `two_factor_generation`, `two_factor_last_accepted_step`.
   - `recovery_generation`, `pending_two_factor_secret`, `pending_two_factor_expires_at`, `pending_enrollment_attempt_id`.
2. `staff_activation_vouchers`:
   - `id`: UUID PK.
   - `public_reference`: CHAR(10) UNIQUE.
   - `user_id`: BIGINT FK references `staff_authentication_states(user_id)`.
   - `purpose`: `activation`, `password_reset`, `mfa_reset`.
   - `token_digest`: CHAR(64) UNIQUE (SHA-256 of 128-bit hex token).
   - `fallback_hash`: VARCHAR(255) (Argon2id of 8-character RFC4648 Base32 code).
   - `issued_by_user_id`: BIGINT FK references `users(id)`.
   - `expires_at`: TIMESTAMPTZ (24h).
   - `redeemed_at`, `revoked_at`, `revoke_reason`, `failed_attempts`, `blocked_until`.
3. `staff_authentication_attempts`:
   - `id`: UUID PK.
   - `user_id`: BIGINT FK references `staff_authentication_states(user_id)`.
   - `purpose`, `primary_method`, `phase`, `voucher_id`, `session_binding_digest`, `expected_session_version`, `mfa_verified_at`.
   - `failed_attempts`, `remember_requested`, `intended_path`, `pending_google_subject`, `completed_at`, `expires_at`.
4. `staff_provider_identities`:
   - `id`: BIGINT PK.
   - `user_id`: BIGINT FK references `staff_authentication_states(user_id)`.
   - `provider`: `google`.
   - `subject`: VARCHAR(255) UNIQUE (Google `sub`).
   - `email_at_link`, `email_verified_at_link`, `linked_at`, `revoked_at`.
5. `staff_two_factor_recovery_codes`:
   - `id`: UUID PK.
   - `user_id`: BIGINT FK references `staff_authentication_states(user_id)`.
   - `generation`: UUID.
   - `code_digest`: CHAR(64) UNIQUE.
   - `consumed_at`: TIMESTAMPTZ NULL.

## 3. Cryptographic Invariants
- **Voucher QR Token:** 16 CSPRNG bytes $\rightarrow$ 32 canonical lowercase hex chars. URL fragment `#v=REF&t=TOKEN` prevents token leakage in server logs.
- **Voucher Fallback:** 5 CSPRNG bytes $\rightarrow$ 8 RFC4648 Base32 chars `XXXX-XXXX`. Argon2id hashed at rest. Maximum 5 failed attempts per voucher before temporary lockout.
- **Recovery Codes:** 8 independent 16-byte values formatted as 32 lowercase hex characters grouped in blocks of four. Stored as SHA-256 digests.
- **Anti-Replay TOTP:** Evaluated via Google2FA `verifyKeyNewer()` against `two_factor_last_accepted_step`. Replaying the same 30s code step fails immediately.

## 4. Role-Based MFA Policy
`config/ciam.php` defines `enforced_roles` and `exempt_roles` as the staff-role policy inputs. These role lists are disjoint: roles in `enforced_roles` require MFA enrollment before completing staff login; roles in `exempt_roles` may complete login without an enrolled factor. `StaffMfaPolicy::isMfaRequired($user)` is the single policy decision API used by login ingress; Spatie roles are inputs to this policy, not route-authorization authority. Confirmed MFA enrollment remains honored independently of the current role policy.

## 5. Three-Branch Login Ingress
After primary credentials are verified, route the user through exactly one branch:

- **Branch A — Enrolled:** When `hasConfirmedTwoFactor() === true`, create/retain the restricted pending authentication attempt and redirect to `/two-factor-challenge`. Complete staff authentication only after a valid non-replayed TOTP or recovery code.
- **Branch B — Enforced and unenrolled:** When no factor is confirmed and `StaffMfaPolicy::isMfaRequired($user) === true`, create a session-bound pending attempt with `purpose = 'mfa_enrollment'` and direct the user to `/staff/account-setup`. Complete authentication only after password setup requirements and TOTP enrollment confirmation succeed.
- **Branch C — Exempt and unenrolled:** When no factor is confirmed and `StaffMfaPolicy::isMfaRequired($user) === false`, complete staff authentication directly and redirect to the `/staff` dashboard without creating an MFA challenge or enrollment requirement.

All branches retain the existing session-version, attempt-expiry, and GF-21 authorization boundaries. An attempt is not an authenticated web session until its branch's completion condition is met.

## 6. Dual-Delivery Voucher and Invalidation
An activation voucher is delivered through both a printable in-person QR slip and an email invitation link. The email URL places the public reference and raw token in the fragment as `#v=REF&t=TOKEN`; fragments are not sent in HTTP requests, so passive GET link scanners cannot redeem or consume the voucher. Client-side code extracts the fragment and sends the secret only in an explicit redemption POST. The database stores only token digests, never the raw token.

Reissuing or revoking a voucher atomically invalidates any pending authentication/setup attempt bound to that voucher, including its session binding. Subsequent requests using such an attempt fail and require a fresh voucher/attempt; invalidation must not complete or authenticate the old attempt.

## 7. Workstation Ergonomics
The login page may cache the email hint in `localStorage` and may initialize it from the `?account=` query parameter. It must never persist a password in `localStorage`, `sessionStorage`, cookies, or another browser-readable cache. The “Trust this personal device” option uses the framework's `remember_web_*` session-cookie mechanism; trusted-device state is session-cookie-only, not a saved password or second credential. Email hint retention is presentation convenience only and does not alter account lookup, authentication, or authorization behavior.
