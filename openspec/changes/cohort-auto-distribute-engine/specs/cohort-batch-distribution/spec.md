## ADDED Requirements

### Requirement: A distribution operation SHALL be scoped to one academic cycle and eligible draft staff-only sessions
The system SHALL reject a preview or commit when target sessions span academic cycles, are not `draft`, use a booking mode other than `staff_only`, have no valid room, or have no remaining capacity. Candidate attempts SHALL belong to the same academic cycle and satisfy the domain-specific eligibility predicate.

#### Scenario: Mixed-cycle targets
- **WHEN** a request selects draft staff-only sessions from two academic cycles
- **THEN** the server rejects the request without locking or writing assignments

#### Scenario: Published or reservation-open target
- **WHEN** a request selects a published session or an `open_for_reservation` session
- **THEN** the server reports the target as ineligible and does not assign applicants to it

#### Scenario: Exam pool eligibility
- **WHEN** an exam distribution previews a same-cycle pool
- **THEN** only exam-eligible attempts without an active exam assignment are candidates

#### Scenario: Consultation pool eligibility
- **WHEN** a consultation distribution previews a same-cycle pool
- **THEN** only result-ready attempts without an active consultation assignment are candidates

#### Scenario: Preparation without current physical-print receipt
- **WHEN** finalized grading and a ready result document exist but there is no current confirmed physical-print receipt for the attempt's exact current result document
- **THEN** the attempt is excluded from consultation batch preview and commit

#### Scenario: Receipt belongs to predecessor document
- **WHEN** a confirmed receipt exists for an older document but `current_result_document_id` points to a successor
- **THEN** the attempt is excluded until a current confirmed receipt exists for the successor

#### Scenario: Print correction stales reviewed plan
- **WHEN** print evidence is corrected or its evidence revision changes after preview
- **THEN** commit returns a replan conflict and writes no assignments

#### Scenario: Current document successor stales reviewed plan
- **WHEN** the attempt's current result-document pointer changes after preview
- **THEN** commit returns a replan conflict and writes no assignments

#### Scenario: Manual consultation scheduling remains available
- **WHEN** staff manually schedule an otherwise eligible attempt without a qualifying physical-print receipt
- **THEN** this automation-only receipt gate does not change the existing manual scheduling contract

### Requirement: Preview SHALL produce a deterministic, versioned plan under a cycle planning mutex
A preview SHALL acquire a domain-plus-academic-cycle planning mutex and return the candidate-pool fingerprint, target session IDs and versions, strategy, packing method, ordered assignment mapping, projected remainder, and plan hash. The fingerprint SHALL include candidate IDs, exact eligibility/order fields, active-assignment state, target capacities/versions, cycle/domain, and strategy inputs. Canonical tie-breakers SHALL make repeated previews over unchanged state identical.

#### Scenario: FCFS preview
- **WHEN** staff preview first-come-first-served sequential fill
- **THEN** candidates are ordered by eligible timestamp ascending, then admission-attempt ID ascending, and sessions by scheduled time then ID

#### Scenario: Alphabetical preview
- **WHEN** staff preview alphabetical fill
- **THEN** candidates are ordered by normalized last name, normalized first name, then admission-attempt ID

#### Scenario: Program preview
- **WHEN** staff preview program/strand grouping
- **THEN** candidates are ordered by normalized program/strand key, then the FCFS tie-breakers

#### Scenario: Balanced preview with remainder
- **WHEN** staff preview balanced load and the division leaves a remainder
- **THEN** the earlier sessions receive the remainder seats deterministically, without exceeding any room capacity

### Requirement: Commit SHALL serialize and atomically apply the reviewed plan
Commit SHALL acquire the same domain-plus-academic-cycle planning mutex, lock all target sessions in ascending ID order, then lock candidates in deterministic order, re-check eligibility/capacity/active assignments, verify the expected session versions and precise pool fingerprint, and either commit the complete plan or write no assignments. Admission acceptance, result readiness, import assignment, and reconsideration cleanup SHALL use the same mutex when changing the eligible pool.

#### Scenario: Successful commit
- **WHEN** the plan hash, target versions, pool fingerprint, and locked state still match the preview
- **THEN** all planned assignments are committed, each touched session version increments, and the response reports per-session counts and pool remainder

#### Scenario: Stale session version
- **WHEN** another operation changes a target session after preview and before commit
- **THEN** commit returns a replan conflict and writes no assignments

#### Scenario: Newly eligible candidate after preview
- **WHEN** an acceptance, result-document readiness, or import operation changes the same cycle's eligible pool after preview and before commit
- **THEN** the shared planning mutex and pool fingerprint cause commit to return a replan conflict rather than silently assigning a different cohort

#### Scenario: Concurrent batch operations
- **WHEN** two staff members commit overlapping plans simultaneously
- **THEN** deterministic session locks serialize them, one commit succeeds, and the losing stale plan receives a replan conflict rather than a partial cohort

#### Scenario: Batch versus continuous assignment
- **WHEN** continuous assignment claims a candidate or capacity while a batch commit is waiting
- **THEN** the same lock protocol rechecks the state and the batch either commits its still-valid plan or returns a replan conflict

### Requirement: Assignment provenance SHALL preserve source meaning and batch traceability
Batch-created rows SHALL retain the existing staff source classification and SHALL record a separate batch origin where reconciliation needs it. The commit SHALL write one correlated aggregate audit event containing the operation ID, plan hash, domain, cycle, strategies, target sessions, mapping/counts, and remainder.

#### Scenario: Batch exam assignment audit
- **WHEN** an exam batch commits assignments
- **THEN** assignment rows remain `staff_assigned`, carry batch origin metadata, and one aggregate audit event identifies the operation and mapping

#### Scenario: Manual assignment remains unchanged
- **WHEN** staff use the existing single-assignment route
- **THEN** its source, audit behavior, validation, and route contract remain unchanged

### Requirement: Distribution endpoints SHALL enforce existing scheduling capabilities
Preview and commit SHALL be protected by `CapabilityCatalog::GUIDANCE_EXAM_SCHEDULE` for exam sessions and `CapabilityCatalog::GUIDANCE_CONSULTATION_PLAN` for consultation sessions. The server SHALL derive pool membership, capacities, cycle, and assignment authority rather than trust client projections.

#### Scenario: Unauthorized preview
- **WHEN** a user without the domain scheduling capability requests a preview
- **THEN** authorization fails before pool or target data is disclosed

#### Scenario: Tampered target capacity
- **WHEN** a client submits a capacity or candidate list that differs from the server preview
- **THEN** the server ignores the client projection and recalculates under lock
