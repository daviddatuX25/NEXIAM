## Context

The current `/staff/profile` route is a read-only projection (`Staff/Profile/Show.svelte`) of the authenticated `User` and `StaffProfile`. The placeholder defers self-service password and account changes. `User` stores `name`, unique `email`, password hash, `email_verified_at`, and remember token; no profile-photo field or avatar storage flow was found. Google identities are separate `staff_provider_identities`, keyed by immutable provider `subject`, with link-time email/verification snapshots and `revoked_at`.

Authorized personnel currently update `users.email` immediately through `UpdateStaffAssignment`; it neither verifies the new address nor revokes a provider identity or invalidates sessions. The legacy self-service Profile page edited name/email and password separately; on email change it set `email_verified_at` to null and deleted the Google credential. The legacy page also warned that changing email removes the Google link. This is useful UX evidence, not target authority.

**Critical current-state conflict:** the completed staff-auth spec says initial Google binding requires an authenticated staff session or redeemed HR voucher and forbids attachment by matching email alone. The current callback instead auto-links a matching active staff email. D-026 still has no founder outcome, and GF-08 leaves provider trust/takeover policy as a gate. This conflict and the incomplete session-version enforcement are prerequisites, not profile implementation details.

## Legacy-to-Target Trace

| Behavior | Legacy evidence | Disposition | Target surface/state | Authorization and evidence | Requirements status |
|---|---|---|---|---|---|
| View and edit own name/email | `ProfileController::edit/update`; `Profile/Edit.svelte` | Preserve profile-information and separate password interaction; rewrite state/security | `/staff/profile`: ready, editing, validation, pending email, conflict, delivery failure, expired, confirmed, re-login required | Self-only authenticated actor; display-name mutation and email transition audited | BR-012 covers HR account lifecycle, but no promoted FR/BR for self-service profile/email confirmation was found in the searched PRD/GF sources; assign named FR/BR before implementation, do not invent IDs |
| Change own password | `ProfileController::updatePassword`; separate form on legacy page | Preserve separate journey; rewrite local-password proof and session invalidation | Profile security: password-not-set, first-password setup, current-password change, denied/retry | Fresh target account proof and MFA if enrolled; audit without credential values | Profile/password-specific FR/BR gap remains |
| Google link state on email change | Legacy controller deletes Google credential and clears email verification; page warns email change removes link | Preserve consequence; rewrite to soft revocation tied to immutable subject and durable audit | Provider status view; confirmed local-email change revokes binding; no link/relink controls in this cut | OAuth permission is blocked on D-026 and explicit-binding reconciliation; provider subject never changes with local email | Current greenfield spec and callback conflict; separate auth-contract change required |
| Authorized personnel email update | Greenfield `UpdateStaffAssignment`; direct `users.email` update; no provider/session invalidation | Rewrite through shared pending-email transition, retain existing role/scope checks | Personnel edit shows pending request and terminal states, not false “saved” | `CapabilityAuthorizer`/`StaffRoleCeiling`; lock/unique check, token digest, audit, after-commit mail | BR-012 supports HR lifecycle; exact email-change FR/BR still needed |
| Photo/avatar | No legacy staff photo behavior or greenfield schema/storage found | Defer | Keep neutral icon/initials | No upload or external image fetch | Separate decision required; excluded here |

The implementation-ready trace must add the named FR/BR, story, explicit request/confirmation/cancellation page states, denial/scope behavior, transaction and concurrency rules, retry/recovery, audit fields, and targeted Pest/browser evidence. Until that trace exists, this remains exploratory planning rather than an implementation handoff.

## Goals / Non-Goals

**Goals:**
- Expand the existing `/staff/profile` into a self-owned profile/local-account page after auth/session prerequisites are met.
- Support an auditable, verified local email transition shared by self-service and authorized personnel adapters while preserving their separate authorization rules.
- Keep the old email and credentials usable until new-mailbox and target-account control have both been established.
- On successful same-person local-email change, revoke linked Google credentials without changing any external Google account.
- Keep roles, office/program scope, status, and delegations read-only on self-service profile.
- Show role-based MFA requirement/enrollment state, and support establishment/change of the local password without claiming fallback when no usable password exists.

**Non-Goals:**
- Editing the user's external Google account email or changing Google account data.
- Email-only auto-linking, silent provider relink, OAuth activation without a recorded D-026/explicit-binding decision, or automatic trust of prior email-created bindings.
- Full TOTP replacement/removal/recovery-code management in this cut; that is a later separately specified change. The page may report status.
- User transfer or staff offboarding by changing email; deactivate the old account and provision a new identity.
- Profile-photo upload/import/hotlink. Keep the existing neutral icon/initials fallback until a separate decision approves photo audience and lifecycle.

## Decisions

### 1. Two gates precede profile mutations

**Provider/authentication gate:** Create a separate owning OpenSpec cut that records the founder outcome for D-026. If Google OAuth is not approved, disable its ingress/link mutations and keep local authentication; if approved, specify immutable-subject login, explicit link intent, approved provider trust, session-bound OAuth state, and what to do with identities previously created by email auto-link. Unknown or revoked subjects never fall back to matching email.

**Session gate:** This owning change enforces a server-owned authentication epoch on every successful password/Google/MFA/setup completion and validates it on every protected staff request and remembered-session restoration. Include active-account status. Password, Google, voucher, enrollment, and setup attempts must check epoch, session binding, purpose, phase, expiry, revocation, and factor/provider generation at every consuming endpoint. An increment without those consumers is not revocation. Account email/password/provider changes SHALL NOT ship before this boundary works.

**Remembered staff session (founder decision: preserve securely):** Retain the existing `remember_web_*` trusted-workstation experience and bind it using only the existing `users.remember_token` column. Its strict server-side token format is `n1:<session_version>:<two_factor_generation UUID>:<40-character CSPRNG alphanumeric nonce>` (at most 91 characters; never use `|`). Reuse the current token only if the parsed epoch/factor values exactly match the current locked state; otherwise rotate to a fresh opaque token before issuing a newly bound token after successful full authentication. Legacy opaque tokens fail closed and require one full login. Restoration requires framework `viaRemember()`, a valid Recaller ID/token/password-hash match, current active/onboarded staff identity, exact stored token and current state binding, and current MFA policy. Initialize a missing factor UUID only during a new verified primary proof; never rewrite an old attempt/cookie snapshot to current state. Restore session markers from the verified encoded epoch and audit the remembered login before protected projections. Applicant-only and guest identities remain outside the staff restoration gate.

### 2. Keep identity concepts separate

Use the current composed records (`User`, `StaffProfile`, `StaffAuthenticationState`, `StaffProviderIdentity`); do not introduce a second generic Account model. `User.email` is the local NEXIAM sign-in/contact address. Google `subject` is the external principal, while `email_at_link` is only a historical snapshot. The UI shows linked status and a safe provider email snapshot, never the raw subject.

### 3. One pending-email lifecycle; separate caller authorization

Self-service proves ownership of the current staff account. Personnel routes retain existing `CapabilityAuthorizer`/`StaffRoleCeiling` scope and rank checks. Both call one email-change Action; HR authority to initiate does not replace proof from the target staff member.

Use a small dedicated pending-email record, not an activation voucher reused for a different purpose. Store target user, initiating actor and entry point, canonical proposed address, expected account/email epoch, token digest, expiry, and lifecycle timestamps. Permit one live request per target; lock/serialize request, resend, cancel, and confirmation. Resend rotates the proof and supersedes the earlier proof. Apply one canonical normalization consistent with login and database uniqueness; do not add Gmail dot/plus equivalence. A request for the unchanged canonical address is a no-op and must not revoke credentials.

The current `users.email` remains active through pending, expiry, conflict, cancellation, and delivery failure. Confirmation requires both (a) a deliberate single-use proof delivered to the proposed mailbox and (b) fresh proof of control of the target account, including its enrolled MFA factor. HR's session or mailbox possession alone cannot complete the target's change. Confirmation uses non-mutating GET/HEAD and a CSRF-protected POST, no-store response, token digest at rest, redaction from logs/referrers/analytics, uniqueness recheck and row locking. On success, atomically promote the email, set `email_verified_at`, consume/supersede requests, append audit evidence, revoke every active Google binding, and advance the enforced auth epoch. Deliver after commit through a mechanism that does not persist a raw token in a durable notification payload. After completion, send security notices to both the prior and new addresses where delivery is available; access to the old mailbox is not a condition for the change. If the target cannot prove account control, use an independently approved recovery flow; no HR or mailbox-only bypass is added here.

### 4. Local password is independent of Google

Keep local email/password as the campus-WAN/Google-independent login method when the NEXIAM server and its database/session infrastructure remain reachable. First-password establishment and password change are different operations: first password requires an approved authenticated setup proof and mandatory MFA if policy requires it; changing an existing password requires current-password proof and enrolled MFA. `password_set_at` is lifecycle metadata, not proof that the password is usable, especially because legacy data was backfilled. Do not remove or invalidate the only usable login route before a replacement is established.

### 5. Confirmed local-email change revokes, but does not mutate, Google identity

After local email confirmation, revoke active Google binding(s), invalidate existing sessions/remember credentials and outstanding authentication/setup/link attempts, and audit the transition. Do not mutate external Google data. New provider linking is not part of the profile/email cut unless the provider gate is approved.

If a later explicit relink authorizes the same subject already present in the globally unique identity table, serialize the operation and reactivate the existing row only for the same owning user after fresh account/factor proof. Preserve prior link/revoke evidence in immutable audit before updating current-link metadata. Reject a subject owned by another user, including a revoked row; never delete its history or transfer ownership. The link metadata may record provider email drift but must not update `users.email`.

### 6. Profile surface and security status

Reuse the legacy Profile Information and separate Change Password interaction shape while respecting the current Svelte/Tailwind kit. Project only the authenticated user's own name, local email/pending-email state, active status, office and role labels, local password set state, MFA required/enrolled status, and approved Google-link status. Assignment and delegation fields remain read-only. Use visible pending, resend/cancel, conflict, expired-proof, delivery-failed, denied, and completion states. MFA factor replacement/removal and recovery-code regeneration require their own operation-specific lifecycle and stay out of this cut; existing confirmed factors remain login-required regardless of optional role policy.

## Risks / Trade-offs

- The live email auto-link code contradicts its approved spec; feature work based on that behavior would cement an unapproved account-takeover path.
- A new mailbox proof alone does not prove that the person still controls the target staff account; require target-account step-up at final confirmation, including HR-initiated changes.
- The existing `session_version` field is not currently a complete session-revocation mechanism; consumers and remember-cookie restoration must enforce the epoch.
- The globally unique provider subject prevents naïve reinsert after revoke; audited same-owner reactivation and cross-owner denial must be defined before link management ships.
- Email infrastructure failure must leave the old local address/password usable; resend/cancel and recovery must be explicit. No mail dispatch success may be claimed before actual delivery evidence.
- There is no current staff-photo contract. Adding photos now would add data, storage, visibility, and retention obligations unrelated to safely changing an account email, so it is deferred.
- The reviewer recommended three separately owned cuts: (1) provider-contract reconciliation plus enforced auth/session epoch; (2) self-profile, verified local-email transition, local password and provider revocation/status; (3) MFA factor/recovery management. The profile/email cut is blocked on the first; photo upload is excluded.
