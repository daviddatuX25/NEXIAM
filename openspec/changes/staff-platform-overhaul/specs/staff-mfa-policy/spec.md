# Staff MFA Policy Specification

## ADDED Requirements

### Requirement: Environment-Invariant Role-Based MFA Policy
The system SHALL make MFA policy decisions through one server-side policy evaluator with no local/testing bypass. `institutional_admin` and other central administrative staff SHALL be in enforced policy. Academic Program Heads and Deans SHALL be enrollment-exempt by default unless an individual forced-MFA state applies. Enforced and exempt role configuration SHALL be disjoint and explicit. A role-policy exemption SHALL NOT waive an already-confirmed factor challenge.

#### Scenario: Central administrative staff enrolls or signs in
- **WHEN** an institutional administrator, HR administrator, or other enforced central administrative staff member signs in without a confirmed factor
- **THEN** login remains incomplete until MFA enrollment succeeds
- **AND** behavior is identical in local, testing, and production environments

#### Scenario: Unenrolled academic head/dean signs in
- **WHEN** an unenrolled Program Head or Dean signs in and is not individually forced
- **THEN** the person may complete primary authentication without mandatory enrollment
- **AND** no administrative personnel capability is inferred from that exemption

#### Scenario: Exempt role has a confirmed factor
- **WHEN** an exempt Program Head/Dean has a confirmed factor
- **THEN** successful primary credentials route through the applicable MFA challenge
- **AND** role exemption does not bypass, remove, or replace that factor

#### Scenario: Academic staff is individually forced
- **WHEN** an authorized actor has set a fresh individual forced-MFA state for an otherwise exempt academic staff account
- **THEN** enrollment is required before login completes
- **AND** the decision uses current server-owned policy state

#### Scenario: Environment is local or testing
- **WHEN** the same identity and role policy are evaluated in local/testing versus production
- **THEN** the result is the same
- **AND** environment name cannot skip required enrollment or an enrolled-factor challenge

### Requirement: Challenge Dispatch Is Purpose-Bound
After primary credentials are accepted, staff authentication SHALL use exactly one current purpose-bound branch: enrolled users enter login challenge; enforced unenrolled users enter account enrollment; exempt unenrolled users may complete primary login. Each pending attempt SHALL be bound to expected actor, session, purpose, phase, expiry, authentication epoch, revocation state, and factor generation. Only its named consumer may complete it.

#### Scenario: Enrolled staff completes login MFA
- **WHEN** a current staff login attempt has purpose `login` and phase `challenge` and valid TOTP or unused recovery code is submitted
- **THEN** the challenge is consumed once, authentication completes, and the successful-session finalizer establishes the lease

#### Scenario: Enforced unenrolled staff completes account setup
- **WHEN** a current attempt has purpose `mfa_enrollment` and valid account-setup proof is completed
- **THEN** only the setup finalizer consumes it and completes onboarding/login

#### Scenario: Profile enrollment attempt reaches login or setup finalizer
- **WHEN** an attempt has purpose `mfa_profile_enrollment` and is presented to a login or account-setup consumer
- **THEN** it is rejected without authenticating, consuming factor proof, or changing setup state

#### Scenario: Attempt is stale, revoked, expired, or bound to another session
- **WHEN** the attempt's epoch, purpose, phase, session, expiry, factor generation, or revocation state does not match current server state
- **THEN** challenge completion is denied and no credential/factor mutation occurs

### Requirement: Profile First Enrollment and Personnel Force Controls
An exempt, active, authenticated staff member MAY initiate first-time MFA enrollment from the self-owned profile using dedicated begin/confirm operations. The operations SHALL bind to the current user/browser session and require current-account proof according to the established staff security contract. Personnel Require MFA SHALL be a distinct HR-authorized policy mutation; it does not reset an enrolled factor. Reset MFA Voucher SHALL use the existing `mfa_reset` purpose, preserving its independent proof and delivery rules.

#### Scenario: Exempt staff enrolls voluntarily
- **WHEN** an active exempt staff member begins profile enrollment and confirms a valid code with the required current-account proof
- **THEN** factor state is confirmed atomically, the attempt is consumed, and recovery codes are returned once in a no-store response
- **AND** later login requires the confirmed factor challenge

#### Scenario: Profile enrollment is replayed or belongs to another session
- **WHEN** a begin/confirm attempt is expired, replayed, stale, or presented by a different actor/session
- **THEN** confirmation fails without revealing/consuming another user's factor data
- **AND** any prior confirmed factor/recovery state remains unchanged

#### Scenario: HR requires MFA for a target
- **WHEN** an authorized HR actor selects Require MFA
- **THEN** the server sets only the individual's forced policy and invalidates applicable stale authentication attempts with audit
- **AND** the target's roles, office, and any existing enrolled factor remain unchanged

### Requirement: MFA Status and Secret Privacy
MFA screens and API projections SHALL expose only required/enrolled/pending status and necessary one-time enrollment material to the owning staff member. Inputs for current-password/code-bearing requests SHALL be serialized explicitly. Secret-bearing responses SHALL be no-store, self-scoped, and excluded from URL, analytics, logs, shared props, and durable browser storage. Recovery codes SHALL be stored as one-way digests and disclosed only once after successful issuance/confirmation.

#### Scenario: Profile form submits enrollment proof
- **WHEN** `Show.svelte` submits a first-enrollment or existing MFA operation
- **THEN** the request body contains the intended current-password/code fields for the matching endpoint
- **AND** a missing payload cannot be presented as a successful server operation

#### Scenario: Unauthorized actor requests security projection
- **WHEN** a user requests another staff member's MFA status or secret-bearing response
- **THEN** the request is denied and no factor secret, QR payload, or recovery code is disclosed

#### Scenario: One-time recovery values are returned
- **WHEN** enrollment confirmation succeeds
- **THEN** recovery codes are returned once over a no-store response and not written to durable browser storage or logs
- **AND** subsequent reads expose only safe enrollment status