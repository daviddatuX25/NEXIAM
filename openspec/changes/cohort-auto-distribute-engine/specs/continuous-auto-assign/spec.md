## ADDED Requirements

### Requirement: Auto-assign SHALL be an explicit per-session staff preference
The system SHALL store `auto_assign_enabled` as false by default on exam and consultation sessions. The flag SHALL be effective only for a draft, staff-only, same-cycle session with a valid room and remaining capacity. Fullness SHALL be derived and SHALL NOT clear the preference. When a session is published or changes to applicant reservation mode, the flag SHALL remain persisted but become inert; the transition SHALL be audited, and returning to an eligible draft staff-only state SHALL make the preference effective again.

#### Scenario: Default disabled
- **WHEN** a session is created or existing rows receive the migration default
- **THEN** `auto_assign_enabled` is false and no applicant is automatically assigned

#### Scenario: Enable continuous mode
- **WHEN** authorized staff enable auto-assign for an eligible draft staff-only session
- **THEN** the server persists the preference after validating the session and capability

#### Scenario: Session fills
- **WHEN** an enabled session reaches room capacity
- **THEN** the preference remains enabled and the session is skipped until capacity becomes available again

#### Scenario: Reservation mode is opened
- **WHEN** an enabled session changes to applicant reservation mode
- **THEN** the server preserves the flag as staff intent, records an audited inert transition, and does not auto-assign while reservation mode is active

#### Scenario: Session is published
- **WHEN** an enabled session is published
- **THEN** the server preserves the flag as staff intent, records an audited inert transition, and does not auto-assign into the published roster

#### Scenario: Session returns to eligible draft state
- **WHEN** an inert enabled session is safely returned to draft staff-only state
- **THEN** the existing preference becomes effective again without requiring staff to re-enable it

### Requirement: Accepted exam attempts SHALL be auto-assigned only after acceptance commits
The acceptance Action SHALL remain authoritative. After a successful acceptance transaction commits and the shared domain-plus-cycle planning mutex is acquired, the explicit auto-assignment Action MAY assign the accepted exam-eligible attempt to the earliest eligible enabled session using the shared lock protocol. No capacity SHALL be a normal no-assignment result and SHALL NOT roll back acceptance.

#### Scenario: Accepted applicant with open target
- **WHEN** an accepted attempt has no active exam assignment and an enabled eligible draft session has capacity
- **THEN** the attempt is assigned to the earliest session ordered by starts-at then ID, with continuous origin metadata and an audit record

#### Scenario: Accepted applicant with no capacity
- **WHEN** acceptance commits but no enabled eligible session has capacity
- **THEN** acceptance remains committed, the attempt remains in the unassigned exam pool, and an idempotent operational notice MAY be queued

#### Scenario: Acceptance retry
- **WHEN** the same acceptance request is retried with a stale or non-eligible attempt
- **THEN** the acceptance action does not create a second auto-assignment

### Requirement: Consultation auto-assign SHALL require exact current physical-print evidence
Consultation continuous auto-assignment SHALL require all of: finalized grading; the attempt's exact current `current_result_document_id` resolving to a ready result document; and a current confirmed physical-print receipt for the same result document and attempt (`operation=confirmed`, `is_current=true`, matching institution and current evidence revision). `AttemptResultReadiness::isReady` remains a broad readiness predicate and alone SHALL NOT authorize automation. Preparation, grading finalization, and physical-print confirmation each SHALL invoke the shared automation Action after their own transaction commits when that edge could complete the conjunction. Physical-print confirmation/correction SHALL acquire the existing consultation cycle planning mutex. Assignment errors SHALL NOT roll back source transactions.

#### Scenario: Print confirmed after grading and preparation
- **WHEN** finalized grading and the exact current ready result document exist, then a confirmed physical-print receipt for that document commits
- **THEN** after the print transaction commits the attempt may be assigned to the earliest enabled eligible consultation session

#### Scenario: Grading finalized after current print receipt
- **WHEN** the exact current document is ready and has a current confirmed physical-print receipt, then grading finalization commits
- **THEN** after grading commits the same Action may assign the attempt

#### Scenario: Preparation without physical receipt
- **WHEN** preparation reaches ready and grading is finalized but no current confirmed receipt exists for the exact current document
- **THEN** no consultation assignment is created

#### Scenario: Receipt for predecessor document
- **WHEN** the attempt points to a successor current document but only its predecessor has a confirmed receipt
- **THEN** no consultation assignment is created

#### Scenario: Correction invalidates current receipt
- **WHEN** a correction makes the current receipt stale or not current
- **THEN** future automation denies the attempt until a current matching receipt is confirmed; existing assignments are not retroactively cancelled or repaired

#### Scenario: Current-document successor invalidates reviewed pool
- **WHEN** the current document pointer or its qualifying receipt evidence changes after a batch preview
- **THEN** the pool fingerprint changes and batch commit returns a replan conflict without writing assignments

#### Scenario: Manual and adjacent workflows remain unchanged
- **WHEN** staff manually schedule/reserve, an applicant uses online consultation, results are issued, or an exam attempt is auto-assigned
- **THEN** the consultation physical-print automation gate does not alter those existing contracts

#### Scenario: Parallel result-document owner changes
- **WHEN** the result-sheet change replaces the result preparation Action
- **THEN** integration preserves the two-prerequisite orchestration seam before consultation auto-assign is enabled; no duplicate listener is introduced


### Requirement: Continuous assignment SHALL serialize with batch and import assignment
Continuous assignment SHALL acquire the shared domain-plus-cycle planning mutex, lock sessions in ascending ID order and the candidate in deterministic order, re-check capacity and active assignments, and use the shared assignment invariant boundary.

#### Scenario: Batch wins the lock
- **WHEN** a batch operation assigns the candidate before continuous auto-assign obtains its lock
- **THEN** continuous assignment returns an already-assigned/no-op result without changing the batch assignment

#### Scenario: Continuous operation wins the lock
- **WHEN** continuous auto-assign commits first
- **THEN** a stale batch plan cannot overwrite it and must re-preview or return a conflict

### Requirement: Reconsideration SHALL reconcile automated assignments
When an attempt becomes ineligible through reconsideration or an equivalent admission state change, the source Action SHALL commit that state first and then invoke an idempotent after-commit reconciliation Action. Reconciliation SHALL acquire the shared domain-plus-cycle planning mutex, lock affected sessions before candidates, close active assignments with batch or continuous origin, preserve history, release capacity, and record the reason. Manual assignment policy SHALL remain unchanged in this capability, and a cleanup failure SHALL be retried/alerted without rolling back the admission decision.

#### Scenario: Auto-assigned attempt reconsidered
- **WHEN** an auto-assigned attempt is reconsidered to a non-eligible state
- **THEN** its active automated assignment is closed, no active seat remains occupied by it, and the reconciliation is audited

#### Scenario: Historical assignment retained
- **WHEN** reconciliation closes an automated assignment
- **THEN** the assignment row and audit history remain queryable with its original origin and reason

### Requirement: No-capacity notification SHALL be idempotent
If an eligible attempt cannot be placed because all enabled targets are full or unavailable, operational notification dispatch SHALL use a stable idempotency key and SHALL not cause the source acceptance or result preparation Action to fail.

#### Scenario: Repeated no-capacity retries
- **WHEN** the same accepted/result-ready attempt is processed repeatedly while no target has capacity
- **THEN** at most one equivalent operational notice is created for that target state

#### Scenario: Capacity later returns
- **WHEN** an assignment is cancelled or otherwise releases capacity on an enabled session
- **THEN** the session becomes eligible for a subsequent auto-assignment attempt without staff having to re-enable the preference
