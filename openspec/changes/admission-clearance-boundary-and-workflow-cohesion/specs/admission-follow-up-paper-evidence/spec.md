## ADDED Requirements

### Requirement: Digital and Verified Paper Outcomes Remain Distinct
The system SHALL retain assigned PH/Dean digital resolution and authorized Registrar verification of a targeted institutional paper decision as distinct attributable sources. Paper verification SHALL reference the exact applicant, follow-up, target program, paper/document revision, permitted outcome, claimed academic signatory and actual verifying actor/time. It SHALL NOT impersonate the signatory in a digital resolution record or overwrite previous decisions. Either method SHALL feed the same effective targeted-clearance evaluation only when valid under approved policy.

#### Scenario: PH records digitally
- **WHEN** the assigned authorized academic actor resolves a follow-up in NEXIAM
- **THEN** the existing digital receipt identifies that actor and its normal scope/decision history

#### Scenario: Registrar verifies a countersigned result sheet
- **WHEN** approved paper policy is active and authorized Registrar verifies the actual matching institutional endorsement
- **THEN** the new receipt identifies the claimed signer separately from Registrar and displays Paper decision verified by Registrar without claiming PH logged in

### Requirement: Specimen and Verification Policy Gate (BR-026 / AC-S04)
Paper outcome recording SHALL remain unavailable and fail closed until the founder-supplied institutional paper specimen and signatory/valid-endorsement/authority/conditions/outcome rules are formally approved. When paper specimen policy is not active, any paper verification action or attempt SHALL throw `PaperVerificationGatedException` with message "Physical paper follow-up verification is currently gated pending approved institutional paper specimen and signatory policy." A signature, uploaded bytes, double confirmation, reason or automatic recognition SHALL NOT alone authorize clearance. The absence of this policy SHALL NOT block existing digital resolution or unrelated projection/printing repairs, but full paper capability delivery SHALL NOT be claimed.

#### Scenario: Specimen unavailable or inactive
- **WHEN** no approved institutional paper verification specimen policy exists or policy is inactive
- **THEN** paper-verification actions fail closed with `PaperVerificationGatedException` and UI controls explain the unavailable method and direct users to the existing authorized digital path rather than accepting invented signatory rules
#### Scenario: Wrong applicant or program
- **WHEN** paper refers to a different applicant, follow-up target or incompatible document revision
- **THEN** paper verification is denied and cannot satisfy current admission clearance

### Requirement: Conflict and Conditional Outcomes
Digital-versus-paper conflicts, terminal declines, ambiguous endorsements and unresolved conditions SHALL be surfaced and SHALL block confirmation until an authorized academic resolution. Registrar SHALL not override an academic decline merely by recording paper. Request appearance SHALL remain unresolved. Effective evidence SHALL bind the current required follow-up scope and preserve superseded evidence.

#### Scenario: Paper approval conflicts with digital decline
- **WHEN** the paper appears to approve a case with an effective digital decline
- **THEN** the checker displays a follow-up evidence conflict and confirmation stays blocked until approved academic reconciliation

#### Scenario: Countersignature has unmet conditions
- **WHEN** a valid endorsement still requires appearance/interview or another unresolved condition
- **THEN** it is not treated as unconditional clearance

### Requirement: Shared Resolution Effects and Fresh Scope
Paper verification SHALL require its approved Registrar capability at HTTP and Action, target/document identity checks, expected follow-up/document revisions, payload-bound replay and root/follow-up lock serialization. Any approved resolution side effects SHALL use the ordinary shared pool/selection/quota authority exactly once, not invoke a PH-only method as Registrar or create a second decision engine. Clearance-confirmed cases SHALL require authorized reopening before new conflicting evidence is made effective.

All follow-up queue/count/readiness/support and digital-resolution preflight consumers SHALL use the same source-aware effective outcome/state and evidence generation. A valid paper outcome SHALL remove the effective outstanding work item without rewriting digital attribution. Subsequent digital resolution SHALL not silently duplicate side effects or ignore current paper evidence.

#### Scenario: Paper clearance updates all outstanding-work consumers
- **WHEN** valid verified paper clears an unresolved required targeted case
- **THEN** checker, PH queues/counts/Upcoming eligibility, support relationships and resolution preflight agree it is effectively resolved while retaining paper signer/verifier provenance

#### Scenario: Digital resolution after effective paper clearance
- **WHEN** an academic actor later submits a decision for a case already effectively resolved by verified paper
- **THEN** the shared seam refuses duplicate resolution/quota effects and requires the defined equivalent-evidence or conflict/correction path rather than treating the unchanged old digital row as still open

#### Scenario: Retried paper verification
- **WHEN** the same verified command is replayed
- **THEN** its prior receipt returns without duplicate follow-up resolution or quota commitment

#### Scenario: Foreign program or stale follow-up
- **WHEN** a forged or stale request identifies an unrelated academic case
- **THEN** scope/version checks reject it without exposing or modifying that case

#### Scenario: Confirmed clearance has new contrary evidence
- **WHEN** paper evidence would invalidate an already confirmed clearance
- **THEN** the authorized reopen/conflict process is required and the original confirmation and paper records remain history
