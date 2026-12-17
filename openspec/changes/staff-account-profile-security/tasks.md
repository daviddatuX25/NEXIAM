## 1. Blocking Authentication Prerequisites (Separate Owning Change)

- [X] 1.1 Record the founder outcome for D-026 and reconcile the live Google callback with `Explicit Google Identity Binding`; if OAuth remains unapproved, disable Google ingress and link mutations rather than authorizing email-only auto-linking.
- [X] 1.2 Audit existing provider rows created by email auto-linking; classify and remediate them without treating a matching email as proof of an explicit link.
- [X] 1.3 In a separate auth/session-revocation OpenSpec, stamp an authentication epoch on every password, Google, MFA, and setup completion path and enforce it with active-account status on protected staff requests and remembered-session restoration.
- [X] 1.4 Bind all consuming password/Google/voucher/enrollment/setup/link attempts to expected epoch, session, purpose, expiry, revocation, and factor generation; prove stale attempts fail before starting profile mutations.
- [X] 1.5 Complete the required Legacy → disposition → named FR/BR → story → page/state → authorization/transaction/recovery → acceptance trace. Reuse existing approved FR/BR IDs where applicable; record a decision gap instead of inventing identifiers.

## 2. Pending Local-Email Change State

- [X] 2.1 Define a dedicated pending-email request record; do not reuse staff activation vouchers. Store target, initiator, entry point, canonical proposed email, expected epoch, token digest, expiry, and lifecycle timestamps.
- [X] 2.2 Enforce one live request per target and serialize request/resend/cancel/confirm; resend rotates and supersedes the prior proof; unchanged canonical email is a no-op.
- [X] 2.3 Keep `users.email` and its current credentials active until the target account and proposed mailbox both provide valid confirmation proof.

## 3. Shared Local-Email Transition

- [X] 3.1 Implement a single request/confirm/cancel Action used by self-service and personnel adapters; retain self-ownership versus CapabilityAuthorizer/StaffRoleCeiling caller checks.
- [X] 3.2 Require fresh target-account proof and enrolled MFA at confirmation, including HR-initiated changes; HR's session or mailbox-only proof must not substitute for target control.
- [X] 3.3 On confirmation, lock and recheck active status, expected epoch, canonical uniqueness, request validity and expiry; atomically promote email, set `email_verified_at`, consume/supersede requests, revoke active Google bindings, advance epoch, invalidate remembered sessions and pending auth/setup attempts, and append audit evidence.
- [X] 3.4 Keep old email and credentials usable on expiry, cancellation, conflict, or delivery failure; non-mutating GET/HEAD, deliberate CSRF-protected POST, safe resend/cancel states, no-store responses, secret redaction, and after-commit delivery are required.
- [X] 3.5 Keep staff turnover as deactivate-old/provision-new; never transfer a user ID, provider history, audit, or operational records.

## 4. Self-Service Profile and Local Account

- [X] 4.1 Extend `/staff/profile` using the legacy profile-information and separate password-change shape; return only self-owned fields and safe provider/security status.
- [X] 4.2 Allow bounded display-name and local-email edits; keep role, office, program scope, status, and delegated capabilities read-only.
- [X] 4.3 Display Google binding status/provider email snapshot only; add no link/relink controls until the separate provider-contract gate is approved.
- [X] 4.4 Add distinct first-password establishment and existing-password change paths; require current proof/MFA per the approved policy and do not claim offline fallback until a usable local password is established.
- [X] 4.5 Display required/optional MFA and confirmed-factor state; add no factor replacement/removal or recovery-code regeneration in this cut.
- [X] 4.6 Keep the current initials/icon fallback; add no avatar field, upload route, storage object, Google photo import, or hotlink.

## 5. Acceptance and Handoff

- [X] 5.1 Cover self-versus-personnel authorization, same-address no-op, pending lifecycle/resend/expiry/cancel/conflict, scanner-safe GET/HEAD, target account plus mailbox proof, normalized-address races, and atomic confirmation.
- [X] 5.2 Cover email-change-triggered Google revoke, revoked-subject denial, local password fallback, role-based MFA preservation, stale sessions/remember cookies, and stale password/Google/voucher/enrollment/setup attempts across every completion/restoration consumer.
- [X] 5.3 Exercise the actual profile and confirmation journeys in the browser, including delivery failure and re-login after epoch invalidation; prove profile projections leak neither other accounts nor provider subjects/secrets.
- [X] 5.4 Run targeted and relevant full tests, format PHP, update HANDOFF with developer-ready seed/reset/reproduction evidence, and complete code review before shipping.

## 6. Remembered Staff Restoration Enforcement

- [x] 6.1 Classify staff identity from a fresh server-owned `StaffProfile` and `StaffAuthenticationState`; fail closed for absent/inactive identity, malformed markers, or stale epochs, while preserving applicant-only and guest flows.
- [x] 6.2 Add `expected_recovery_generation` to pending auth attempts; keep the remembered issuance proof in the strict versioned `users.remember_token` value, with no parallel trust-device state or legacy token decoder.
- [ ] 6.3 Mint and validate trusted-workstation proof only on the existing successful authentication finalizer and verified recaller restoration path; hydrate session markers only from that proof.
- [ ] 6.4 Advance the correct epoch/generation and atomically invalidate remember tokens and dependent attempts across approved password, account-status, factor/recovery, and provider transitions.
- [ ] 6.5 Require exact purpose, phase, epoch, factor/provider binding, session, expiry, and revocation checks at every MFA/setup challenge consumer.
- [ ] 6.6 Cover valid remembered restoration, stale/unbound tokens, credential/factor/provider invalidation, MFA re-entry, audit-failure rollback, and applicant/guest preservation with genuine encrypted recaller tests.
- [x] 6.7 Update successful staff test personas to establish current server-owned session metadata once, without restamping after a security mutation.
- [ ] 6.8 Run targeted Pest and Pint verification; record final command results after integration.

## 7. Staff Profile Surface Boundary and Applicant Session Isolation

- [x] 7.1 Create `StaffSurface` predicate and typed FormRequests (`RedeemApplicantLoginVoucherRequest`, `UpdateStaffProfileNameRequest`) validating active staff profiles and applicant voucher tokens.
- [x] 7.2 Implement `EnsureStaffSurface` middleware with `allow-guest` mode and register `'staff.surface'` alias in `system/bootstrap/app.php`.
- [x] 7.3 Guard `/staff/profile` in `ProfileController::show()` and `UpdateStaffProfileNameRequest`, and wrap `/staff/profile/*` plus `google/unlink` in nested `staff.surface` route middleware.
- [x] 7.4 Establish clean applicant sessions in `ApplicantPortalController::establishApplicantSession` with session invalidation, CSRF regeneration, explicit `auth.surface = 'applicant'`, and fixed `applicant.portal` redirection.
- [x] 7.5 Author and verify Pest regression test suites (`ApplicantSessionBoundaryTest` and `StaffProfileSurfaceBoundaryTest`) proving zero cross-surface leaks, 403 on applicant profile/mutation requests, and unaffected shared printing contracts.
