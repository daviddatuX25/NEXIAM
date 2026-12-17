## ADDED Requirements

### Requirement: Self-Scoped Staff Profile
After the staff authentication/session prerequisite is satisfied, the system SHALL provide an authenticated staff member a `/staff/profile` view of their own local account and staff assignment summary. The page MAY permit changing the member's display name. Office, program scope, role, account status, and delegated capabilities SHALL remain read-only. It SHALL NOT disclose raw Google subjects, credentials, recovery-code values, or another user's account/security data.

#### Scenario: Staff member views their profile
- **WHEN** an active authenticated staff member opens `/staff/profile`
- **THEN** the response contains only that actor's name/local email, staff status, office, role display names, and approved security status
- **AND** it does not expose provider subjects, credential secrets, or another user's information

#### Scenario: Staff member submits assignment-authority fields
- **WHEN** the profile form submits role, office, program-scope, status, or delegation fields
- **THEN** those fields are rejected or ignored by the self-service command
- **AND** assignment changes remain in the existing authorized personnel workflows

### Requirement: Authentication Epoch Before Account Mutations
Before this change enables profile/account mutations, every staff login and setup completion path SHALL stamp a server-owned authentication epoch, and every protected staff request SHALL validate it and current staff-active status. Preserve the existing encrypted `remember_web_*` trusted-workstation experience only through an issuance-bound token stored in `users.remember_token` with strict format `n1:<session_version>:<two_factor_generation UUID>:<40-character CSPRNG alphanumeric nonce>` (maximum 91 characters; the nonce MUST NOT contain `|`). A remembered restoration MUST require Laravel `viaRemember()`, a valid Recaller whose ID/token/password hash match the fresh user, an active onboarded staff profile/state, the exact current epoch and factor generation encoded in the exact stored token, and current MFA policy/enrollment. Populate session markers only from this validated encoded epoch, never from the current database epoch alone. Old opaque tokens fail closed until a new full staff authentication explicitly requests remember. Password, account-status, factor, recovery, and provider transitions that invalidate proof SHALL atomically advance the required epoch/generation and replace the remembered token. Account and credential attempts SHALL be bound to the current account/factor/recovery epoch and checked for purpose, phase, session, expiry, revocation, block state, and provider identity at every consuming endpoint.

#### Scenario: Stale authenticated or remembered session is restored
- **WHEN** the session's stored epoch differs from the staff account's current epoch or the staff account is inactive
- **THEN** the session is rejected before protected staff data is returned

#### Scenario: A current, server-bound remembered staff session is restored
- **WHEN** an active staff identity presents a valid recaller bound to the current authentication epoch and current confirmed-factor generation
- **THEN** the system restores the trusted staff session and initializes its server-owned surface/epoch markers from the verified credential
- **AND** no current epoch is copied into an unbound or stale recaller

#### Scenario: An unbound or stale remembered staff session is restored
- **WHEN** a staff recaller lacks server-verifiable epoch/factor binding or its binding differs from current staff state
- **THEN** the request is rejected before staff data is projected, the remembered credential is cleared, and the person must use the existing password and applicable MFA ingress
- **AND** applicant-only identities and guests are not treated as staff

#### Scenario: Old authentication/setup attempt is completed after an epoch change
- **WHEN** a password, Google, voucher, enrollment, or setup attempt has a stale epoch, is expired/revoked, has the wrong purpose/session binding, or has an invalid factor generation
- **THEN** the completion is denied and does not authenticate or mutate credentials

#### Scenario: A setup or reset attempt cannot complete a login MFA challenge
- **WHEN** an attempt has a purpose or phase other than the expected active `login` MFA challenge
- **THEN** the submitted TOTP or recovery code is not consumed and no staff session is established

#### Scenario: A Google identity is revoked while MFA is pending
- **WHEN** the provider identity used for a pending Google login is revoked before challenge completion
- **THEN** the pending attempt is rejected without authenticating or mutating factor state

### Requirement: Verified Local Staff Email Change
The system SHALL treat `users.email` as the local NEXIAM sign-in/contact address, distinct from an external Google email. A requested local-email change SHALL remain pending until both the target staff member proves current account control (including any enrolled MFA factor) and the proposed mailbox proves receipt of a short-lived, single-use confirmation. The current local email and credentials SHALL remain usable until confirmation. Self-service and authorized personnel entry points SHALL use the same transition while retaining separate authorization checks.

#### Scenario: Staff or authorized personnel requests an email change
- **WHEN** a staff member requests their own change or an authorized personnel actor initiates a target change
- **THEN** the system validates actor scope and canonical address uniqueness
- **AND** creates one pending request bound to the target and current auth epoch
- **AND** sends proof only to the proposed address while leaving `users.email` unchanged

#### Scenario: HR initiates a change for another user
- **WHEN** an authorized personnel actor initiates the email change
- **THEN** the personnel actor's own session does not substitute for the target's account proof
- **AND** the target must complete the same target-account step-up and proposed-mailbox confirmation

#### Scenario: Confirmation URL is scanned or fetched passively
- **WHEN** a scanner or browser performs GET/HEAD against the confirmation URL
- **THEN** the request does not consume the proof or change account state
- **AND** promotion requires a deliberate CSRF-protected POST

#### Scenario: Valid target and mailbox proofs confirm the change
- **WHEN** the target submits valid fresh account proof and the proposed mailbox submits its valid unexpired unused proof
- **THEN** the system locks/rechecks target-active state, current epoch, canonical uniqueness, request status, expiry, and revocation
- **AND** atomically promotes the address, sets `email_verified_at`, consumes/supersedes the pending request, revokes active Google bindings, invalidates old sessions/remember credentials/attempts, and records audit evidence
- **AND** sends a security notice to the prior and new address after commit when delivery is available; inability to reach the prior address does not block the confirmed change
#### Scenario: Request is unchanged, expired, superseded, canceled, undelivered, or conflicts
- **WHEN** the requested canonical email equals the current address or a confirmation uses an invalid/expired/superseded proof, the account is inactive, delivery failed, or another account owns the canonical address
- **THEN** the old email and credentials remain usable, no provider binding or session state is changed, and the response is safe and recoverable

#### Scenario: Staff account is being transferred
- **WHEN** the intended account holder changes to a different person
- **THEN** the existing staff account is deactivated and the new person receives a separately provisioned account
- **AND** the user ID, provider history, audit events, and operational records are never transferred

### Requirement: Google Identity Status and Binding Contract
The system SHALL identify a Google binding by immutable provider `subject`, not by mutable email text. A local-email change SHALL NOT attempt to edit the external Google account. This profile/email change SHALL NOT authorize email-only auto-linking or silent restoration of a revoked provider binding. Google ingress/link mutations SHALL remain unavailable or follow only the separately approved explicit-binding contract until D-026/provider trust and takeover policy are recorded and the current callback/spec conflict is reconciled.

#### Scenario: Staff views provider status
- **WHEN** a staff member views account security
- **THEN** the page shows a safe linked/unlinked state and may show the provider email snapshot and link time
- **AND** it does not expose the raw provider subject

#### Scenario: Local email changes while Google is linked
- **WHEN** a local email change is confirmed
- **THEN** the current Google binding is revoked and its external Google account remains unchanged
- **AND** the revoked binding cannot authenticate until an explicit, separately approved relink flow succeeds

#### Scenario: Google callback has no approved binding
- **WHEN** an unknown or revoked subject returns from Google and no separately approved explicit link intent is present
- **THEN** the system rejects the callback without matching or creating a binding solely from email text

#### Scenario: Same provider subject is explicitly relinked later
- **WHEN** an approved relink operation is implemented for a revoked subject
- **THEN** it serializes and reactivates the existing subject row only for its same owning user after current-account and MFA proof
- **AND** it preserves prior link/revoke evidence and rejects cross-owner reuse

### Requirement: Local Password and MFA Status
The system SHALL display the local-password state and the existing role-based MFA requirement/enrollment state. It SHALL distinguish first-password establishment from changing an existing password. A local password SHALL be verified usable before the system claims email/password as an outage fallback or removes another working sign-in method. Confirmed MFA SHALL remain required at login regardless of role exemption. This change SHALL NOT add TOTP replacement/removal or recovery-code regeneration; those controls require a later operation-specific contract.

#### Scenario: Staff views account security
- **WHEN** a staff member opens account security
- **THEN** the system shows whether a local password exists, whether role policy requires MFA, and whether an MFA factor is confirmed
- **AND** it does not serialize TOTP secrets or recovery-code plaintext

#### Scenario: Staff establishes or changes a local password
- **WHEN** a staff member establishes a first password or changes an existing one
- **THEN** the server applies the approved distinct proof flow for that case and requires enrolled MFA where applicable
- **AND** sensitive state changes are audited and invalidate stale sessions/attempts through the enforced authentication epoch

### Requirement: No Profile Photo Upload in This Cut
The staff profile SHALL continue to render without a profile photo. This change SHALL NOT add a photo upload route, database field, public URL, or Google-avatar import. Profile photo work requires a separate approved audience, storage, validation, replacement/deletion, and retention contract.

#### Scenario: No profile image exists
- **WHEN** a staff member views their profile
- **THEN** the page renders the neutral icon/initials fallback
