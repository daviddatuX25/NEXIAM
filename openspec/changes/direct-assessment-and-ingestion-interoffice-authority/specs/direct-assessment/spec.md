## ADDED Requirements

### Requirement: Direct Assessment MUST create a schedule-free assessment context for an eligible cohort

An authorized Test Administrator MUST be able to start Direct Assessment for one or more accepted and eligible admission attempts without requiring ordinary slot reservation, room assignment, start/end scheduling, session publication, or proctor monitoring. The command MUST validate eligibility and authorization and MUST create a durable completed `ExamSession` with an optional `label`, a nullable `room_id`, and an identifier matching `EX-DIR-{cycle}-{ulid}`. It MUST create exactly one session for a canonical cohort within its cycle.

#### Scenario: Create a Direct Assessment cohort without scheduling
- **WHEN** an authorized Test Administrator starts Direct Assessment for a non-empty cohort of accepted eligible attempts
- **THEN** the system creates one completed Direct Assessment session identified as `EX-DIR-{cycle}-{ulid}`, binds each eligible attempt, records the assessment context, and does not create slot reservations, scheduled room/time requirements, publication notifications, or proctor-monitoring records

#### Scenario: Reject an ineligible attempt without partial cohort writes
- **WHEN** a requested cohort contains an attempt that is not accepted or otherwise ineligible for assessment
- **THEN** the command rejects the request before committing any session or assignment, reports the eligibility conflict, and leaves all cohort attempts unchanged

### Requirement: Direct Assessment cohort creation MUST be atomic, serialized, and idempotent

The command MUST acquire the exam planning mutex using `AssignmentPlanningMutex::DOMAIN_EXAM`, execute session and assignment writes in one database transaction, and lock all affected attempts using `lockForUpdate` in deterministic ascending primary-key order. It MUST revalidate the cohort under lock and enforce one completed Direct Assessment session per canonical cohort and cycle. Replays of the same operation MUST resolve to the same durable outcome and MUST NOT create duplicate sessions, assignments, audit events, or grading sessions.

#### Scenario: Concurrent requests target the same cohort
- **WHEN** two authorized commands concurrently start Direct Assessment for the same cycle and canonical cohort
- **THEN** the serialization and uniqueness boundaries permit only one completed session and one set of assignments; the losing/replayed command returns the existing result or a typed conflict without partial writes

#### Scenario: Cohort ordering does not change identity
- **WHEN** an idempotent retry submits the same cohort attempts in a different order
- **THEN** canonical membership ordering resolves to the existing Direct Assessment session and does not create duplicate assignments or grading context

### Requirement: Direct Assessment MUST record assessment evidence and open canonical grading

For every assigned attempt, Direct Assessment MUST record attendance with status `present` and submission with status `submitted` through the established domain contracts, including responsible actor, timestamps, audit, and idempotency evidence. It MUST open exactly one appropriate `GradingSession` through the canonical grading workflow. Direct Assessment MUST NOT create a score, finalize grading, or release results by implication; ordinary completeness, score correction/version, finalization, and release safeguards remain in force.

#### Scenario: Successful Direct Assessment opens grading
- **WHEN** a Direct Assessment cohort is committed
- **THEN** every assignment has `present` attendance and `submitted` submission evidence, exactly one grading context is opened for the assessment unit, and no score or result release is fabricated

#### Scenario: Grading invariants remain authoritative
- **WHEN** a Direct Assessment grading session is opened and later processed
- **THEN** score entry, completeness, correction, finalization, and release use the same canonical rules and authorization as ordinary grading

### Requirement: Direct Assessment navigation MUST be capability-safe

After successful creation or replay, the HTTP adapter MUST direct the staff actor to the next authorized grading or assessment surface based on their capabilities. The redirect MUST NOT itself grant access; destination routes MUST enforce their normal GF-21 authorization and scope checks.

#### Scenario: Actor is authorized for grading
- **WHEN** a Test Administrator starts Direct Assessment and is authorized to access the resulting grading workflow
- **THEN** the response directs the actor to that grading context

#### Scenario: Actor lacks access to a destination
- **WHEN** a successful command returns to an actor who is not authorized for a candidate destination
- **THEN** the adapter directs only to an authorized assessment surface, and direct navigation to the unauthorized grading route remains denied
