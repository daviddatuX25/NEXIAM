## ADDED Requirements

### Requirement: Complete traced mandatory coverage
The system SHALL maintain a concrete caller/event coverage ledger covering GF-08 mandatory families and all seven admission operational steps, with actor, scope, subject cardinality, transaction/replay behavior, stored-field policy, applicant visibility and observable acceptance proof. Unimplemented upstream capabilities SHALL have explicit owning dependencies and activation holds; producer counts SHALL NOT be accepted as proof of complete coverage.

#### Scenario: Coverage gate is reviewed
- **WHEN** a feature cut claims audit completion
- **THEN** each mandatory executable command/read/job maps to an implemented event contract and proof, and unresolved upstream families remain explicitly held rather than counted as covered.

### Requirement: Required mutation and replay evidence
The system SHALL commit each critical mutation with its mandatory event and existing command receipt/outbox in one owner transaction. Exact successful command retries SHALL return the prior authoritative result without another business-completion event; changed-request reuse SHALL conflict. Per-attempt worker outcomes SHALL remain distinguishable from authoritative completion.

#### Scenario: Security configuration append fails
- **WHEN** audit append fails during AI Emergency Stop or provider reconfiguration
- **THEN** no new configuration version or associated owner mutation is committed and the response does not claim success.

#### Scenario: Active clearance receipt is retried
- **WHEN** Registrar retries an already successful confirmed-clearance or reasoned-reopening command with the same idempotency key and request
- **THEN** the original authoritative receipt is returned without another completion event, while retired enrollment-stamp/sheet operations remain unavailable and historical evidence is preserved.

### Requirement: Protected access and denial evidence
The system SHALL durably record approved protected report, audit-query, additional protected-inspector and domain-record access before returning protected data. Evidence SHALL include actor, scope/target or bounded result reference, purpose/category, safe normalized query or digest, execution correlation, snapshot boundary and outcome. Required denial evidence SHALL reveal no protected record existence or submitted credentials. Recording access evidence SHALL NOT recursively invoke protected audit queries.

#### Scenario: Report or audit query succeeds
- **WHEN** an authorized actor queries protected report or audit data
- **THEN** durable evidence identifies the queried scope and result snapshot before the response releases protected data, excluding its own newly written access receipt from that snapshot.

#### Scenario: Access evidence cannot be appended
- **WHEN** a protected read requires evidence but its append fails
- **THEN** the protected response is denied without partial payload release and a safe independent operational incident can identify the failure.

#### Scenario: Protected action is denied
- **WHEN** a protected action is denied under the approved policy
- **THEN** safe attributable denial evidence is recorded without granting access or disclosing a hidden target through its response, counts or metadata.

### Requirement: Authentication and lockout transitions
The system SHALL record required authentication outcomes and persist voucher/account lockout transitions atomically with security evidence. Unknown principals SHALL have explicit anonymous/service provenance and approved safe target references. Submitted keys, PINs, tokens and credential-derived guesses SHALL NOT enter audit payloads. Attempt-volume controls SHALL preserve actual security-state transitions and keep authentication denied if evidence persistence fails.

#### Scenario: Voucher threshold is crossed
- **WHEN** an invalid voucher attempt triggers temporary blocking or permanently disables fallback
- **THEN** the security-state transition and its safe outcome event commit together, with no submitted PIN/token recorded.

#### Scenario: Repeated invalid unknown credentials
- **WHEN** invalid authentication attempts exceed bounded request/rate limits
- **THEN** authentication remains denied, recorded outcomes are safely bounded/attributable under policy, and arbitrary input does not create unbounded secret-bearing audit rows.

### Requirement: Event-time actor and execution provenance
The system SHALL distinguish staff, applicant, system, service and unresolved actors and preserve event-time scope/identity provenance. Current account labels SHALL NOT silently replace historical office/capability facts. Service callbacks SHALL distinguish executor from originating human command rather than inventing a human actor.

#### Scenario: Applicant account has no staff profile
- **WHEN** an applicant's numeric user ID resolves during staff audit inspection
- **THEN** the actor is classified as applicant, with only audience-approved identity fields, not staff personnel.

#### Scenario: Staff office changes after access
- **WHEN** a staff member's assignment changes after an audited access
- **THEN** historical event provenance remains attributable to the event-time authority and any current display label is not represented as the historical office.

#### Scenario: Stale staff tab is rejected
- **WHEN** existing session middleware rejects a stale account-generation request before its domain boundary
- **THEN** no command is executed or completed under the replacement principal and no audit context trusts the client generation as actor authority.

### Requirement: Safe applicant access history
The system SHALL resolve applicant history from server-owned attempt/subject references including cohort targets, preserve approved event visibility, and normalize persisted academic office `program` to Program Head presentation/filter semantics. Applicant history SHALL NOT expose raw payloads, contact fields, confidential reasons or staff-private notes. PH access evidence SHALL remain separate from deduplicated applicant notices.

#### Scenario: Program Head access is filtered
- **WHEN** an applicant selects the Program Head filter after an approved PH record open
- **THEN** the access remains visible with the correct human office attribution instead of Assessment System.

#### Scenario: Direct-assessment cohort event
- **WHEN** a cohort assignment event references multiple owned and unowned attempts
- **THEN** each affected applicant sees only their approved history entry and no other cohort member's identity or metadata.

#### Scenario: Current protected academic paths are opened
- **WHEN** authorized PH record, admission-support workspace or protected PDF access passes the existing released-result and relationship gates
- **THEN** required per-access evidence remains attributable, applicant notices alone may deduplicate, and private staff-discussion bodies and other-program facts remain excluded from applicant history.

### Requirement: Xiam and conditional-family reconciliation
The system SHALL link required Xiam proposal/confirmation/execution/privacy/security evidence to the central audit contract at the existing owning boundary while retaining run events as separate execution diagnostics. Existing offline/retention/break-glass paths SHALL have audited hooks or explicit owner/activation holds; this change SHALL NOT fabricate an unimplemented upstream engine.

#### Scenario: Confirmed Xiam action retries
- **WHEN** a confirmed Xiam action is retried or its run is replayed
- **THEN** the ordinary domain receipt and central evidence remain authoritative, causation links to the run/proposal, and raw prompts/tool payloads are not copied into the audit ledger or counted as a second business completion.
