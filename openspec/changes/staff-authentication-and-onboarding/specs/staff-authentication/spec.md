# Specification: Staff Authentication & Resilient Onboarding

## Requirements

### Requirement: Staff Login UI & Presentation
The system SHALL present a staff login page under `/login` adhering to the locked UI kit (layered glass/paper card, 0.5rem radius, IBM Plex Sans typography) with:
- An interactive password reveal toggle (`Eye`/`EyeOff`).
- An official branded Google Sign-In button redirecting to Google OAuth.
- A "Trust this personal device" checkbox.
- A clear link directing applicant users to `/applicant/login`.
- Fluid loading states and subtle validation error micro-animations.

### Requirement: Dual-Delivery Staff Activation Vouchers
The system SHALL allow authorized HR personnel to issue activation vouchers for new or existing staff records:
- Each voucher SHALL contain a 128-bit random token for the QR code and an independent 40-bit 8-character RFC4648 Base32 fallback (`XXXX-XXXX`).
- The system SHALL provide the voucher for in-person delivery as a printable QR slip and by email invitation link containing `#v=REF&t=TOKEN`.
- The raw token SHALL be exposed only once to authorized HR in a `Cache-Control: no-store` issuance response and delivered through the email invitation link; it SHALL never appear in server logs or database plaintext. The email client SHALL transport it to the server only through an explicit redemption POST.
- A passive GET of the email invitation SHALL NOT redeem, consume, or burn the voucher.
- The system SHALL enforce an atomic lockout on a voucher after 5 consecutive failed fallback attempts.
- Redemption SHALL atomically transition into a session-bound pending setup attempt.
- Reissue or revocation SHALL invalidate any pending authentication/setup attempt bound to the prior voucher; an invalidated attempt SHALL NOT authenticate or complete setup.

### Requirement: Role-Based MFA Policy and Login Ingress
The system SHALL determine staff MFA enrollment requirements through `StaffMfaPolicy::isMfaRequired($user)`, using the disjoint `enforced_roles` and `exempt_roles` lists in `config/ciam.php`. Confirmed MFA enrollment SHALL continue to require a challenge regardless of the role policy. After successful primary credentials, the system SHALL route staff through these branches:
- **Enrolled:** If `hasConfirmedTwoFactor() === true`, create/retain a restricted pending attempt and redirect to `/two-factor-challenge`; complete authentication only after successful factor verification.
- **Enforced and unenrolled:** If the factor is not confirmed and `StaffMfaPolicy::isMfaRequired($user) === true`, create a pending attempt with `purpose = 'mfa_enrollment'` and redirect to `/staff/account-setup`; complete authentication only after successful setup and MFA enrollment.
- **Exempt and unenrolled:** If the factor is not confirmed and `StaffMfaPolicy::isMfaRequired($user) === false`, complete authentication and redirect directly to the `/staff` dashboard without requiring an MFA challenge or setup.

### Requirement: Multi-Factor Authentication (TOTP) & Anti-Replay
The system SHALL enforce authenticator-app TOTP (RFC 6238) for confirmed factors and for unenrolled staff whose role policy requires enrollment:
- The system SHALL record `two_factor_last_accepted_step` upon successful verification. Replay of an OTP code within the same 30-second step SHALL be rejected.
- The system SHALL provide 8 single-use recovery codes stored as SHA-256 digests. Once consumed, a recovery code CANNOT be reused.

### Requirement: Workstation Login Ergonomics
The system MAY cache only the login email hint in browser `localStorage` and SHALL support pre-filling it from the `?account=` query parameter.
- The “Trust this personal device” option SHALL preserve the existing encrypted `remember_web_*` cookie, but staff restoration SHALL accept only a full-auth-issued `users.remember_token` in strict `n1:<session_version>:<two_factor_generation UUID>:<40-character CSPRNG alphanumeric nonce>` format. Its epoch and factor generation must match fresh server state; an old unbound token requires fresh password/MFA login. The cookie SHALL never contain a password or be browser-readable.
- The system SHALL NOT store passwords in `localStorage`, `sessionStorage`, cookies, or another browser-readable cache.


### Requirement: Explicit Google Identity Binding
The system SHALL support Google Sign-In via Laravel Socialite:
- Google authentication SHALL match against `staff_provider_identities.subject` (the immutable Google `sub`).
- Initial account linking SHALL require an authenticated staff session or an active, redeemed HR voucher setup proof.
- The system SHALL reject unverified Google emails (`email_verified != true`) and SHALL NEVER automatically attach a staff identity based on matching email text alone.
