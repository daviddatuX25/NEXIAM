## Why

`/staff/profile` is currently a read-only summary, while HR can directly change a staff account's email and the existing Google identity remains bound to its immutable provider subject. Staff need a safe self-service profile and local-account path, but the current Google auto-link implementation conflicts with the explicit-binding contract and session revocation is not yet enforced end to end.

## What Changes

This proposal records a sequenced plan, not authorization to start all three cuts together:

1. **Prerequisite cut (separate owning OpenSpec):** resolve the founder's D-026 Google decision and reconcile the live callback with the explicit identity-binding contract; establish a real session/authentication epoch gate across login, setup, MFA, Google, and remembered-session consumers. Until this cut is approved and proven, do not add profile-driven Google linking or claim that incrementing `session_version` revokes sessions.
2. **This change (staff profile and local account):** expand `/staff/profile` into a self-owned profile/security summary; support name, verified local email change, and local password controls; apply one audited pending-email transition through both self-service and authorized personnel entry points; revoke any linked Google binding only after the local email change is confirmed; display provider-link status without exposing subject IDs. Do not add link/relink controls unless the prerequisite Google contract explicitly authorizes them.
3. **Later separate cut:** specify and implement MFA factor reconfiguration/recovery-code management with operation-specific proof and recovery states. This change may show current required/enrolled status only; it does not change the role-based MFA policy or remove factors.

Profile-photo upload is excluded from this change. Keep the existing icon/initials fallback. A photo feature requires its own product/security decision for audience, private storage, validation, replacement/deletion, and retention; do not import or hotlink a Google photo.

The local email is the NEXIAM sign-in/contact address. A linked Google account is a separate external principal identified by `subject`; NEXIAM cannot change that Google account's email. When the local address is confirmed to change, the current Google binding is revoked and any later binding must follow the separately approved explicit-link contract. Email change means the same staff member correcting/changing their address; staff turnover remains deactivation plus a newly provisioned user, never account transfer.

## Capabilities

### New Capabilities
- `staff-account-profile-security`: Self-owned staff profile, verified local-email transition, local password state/control, and a safe projection of account-security status.

### Modified Capabilities
- None. No primary `openspec/specs/` staff-auth or profile spec currently exists. The completed staff-auth change remains a binding dependency; this draft explicitly flags its Google-link implementation/spec conflict instead of silently changing its contract.


## Review Checkpoint

The reviewer returned **NOT READY** for implementation and recommended three separately owned cuts: auth-contract/session-epoch reconciliation first; profile, verified local email, local password, and provider revocation/status second; MFA factor/recovery management later. Profile-photo upload is excluded. The findings and gates are reflected in `design.md`, `specs/staff-account-profile-security/spec.md`, and `tasks.md`.
## Readiness

**NOT READY for application-code implementation.** The proposal is structurally valid OpenSpec, but implementation is gated on: (1) a recorded D-026/provider-binding decision and remediation of the current email auto-link/spec mismatch; and (2) end-to-end staff-session/authentication-epoch enforcement. The account-email/profile cut may proceed only after those gates are recorded and verified in their own owning change.
