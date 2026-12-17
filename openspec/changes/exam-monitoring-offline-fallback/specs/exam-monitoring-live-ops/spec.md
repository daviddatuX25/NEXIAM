## ADDED Requirements

### Requirement: Authoritative Real-Time Live-Ops Telemetry
The system SHALL compute campus-wide and room-level monitoring telemetry directly from database records without pagination limits, returning active rooms, total scheduled, present examinees, absent no-shows, submitted papers, and attendance rates.

#### Scenario: Telemetry aggregates real database records
- **WHEN** an authorized Test Administrator views `/exams/monitoring`
- **THEN** the system aggregates actual `ExamAttendanceRecord` and `ExamSubmissionRecord` rows across all current-cycle sessions
- **AND** returns real counts rather than hardcoded mathematical percentage approximations.

### Requirement: Atomic Session Start with Duty-Scoped Authorization
The system SHALL provide a `StartExamSession` action guarded by optimistic version locking that transitions a session from `published` to `in_progress`, callable by proctors carrying active duty for that session or by Test Administrators holding schedule override authority.

#### Scenario: Proctor starts assigned session atomically
- **WHEN** an assigned duty proctor calls `StartExamSession` with the current `expected_version` within the allowable start window
- **THEN** the session row is locked via `lockForUpdate()`, its status transitions to `in_progress`, and its version increments by 1
- **AND** an audit event `exam.session_started` is committed
- **AND** an `exam.session_started.v1` notification is delivered to proctors and test administrators.

#### Scenario: Concurrent start calls by co-proctors
- **WHEN** two proctors click "Start Session" simultaneously with version 1
- **THEN** the first transaction commits version 2
- **AND** the second transaction fails with a version conflict error without duplicating notifications or audit entries.

### Requirement: In-Progress Prerequisite for Session Close
The system SHALL require that an exam session holds status `in_progress` before executing standard completion via `CloseExamSession`.

#### Scenario: Attempting to close an un-started published session
- **WHEN** an operator attempts to call `CloseExamSession` on a session that is still in `published` status
- **THEN** the action rejects the request: "A session must be started before it can be closed. Use cancellation to cancel an un-started session."

### Requirement: Batch-Safe Bulk Submission
The system SHALL derive unique per-assignment child idempotency keys from a single request `batch_key` to guarantee safe bulk submission without database constraint collisions on retry.

#### Scenario: Bulk submission derivation
- **WHEN** a proctor executes bulk submission with `batch_key = 'bulk-xyz'` for 20 present examinees
- **THEN** each submission record receives a deterministic child key: `hash('sha256', "bulk-xyz:{$assignment->id}")`
- **AND** all 20 records are created within a single database transaction.

### Requirement: Spatial Seating Arrangement Projection
The system SHALL materialize a spatial seating layout on `/exams/sessions/{id}/monitoring` returning the complete room desk matrix, desk labels, assigned examinee names, attendance status, and frozen Booklet Set variants (Set A / Set B).

#### Scenario: Proctor views spatial seating arrangement
- **WHEN** an authorized proctor opens the spatial seating view on `/exams/sessions/{id}/monitoring`
- **THEN** the system returns each desk's coordinate, desk label, and assigned Booklet Set variant matching the frozen session snapshot
- **AND** associates current examinee attendance and submission states with each desk.
