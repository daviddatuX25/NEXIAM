## ADDED Requirements

### Requirement: Route-bound scanning carries session context
The system SHALL treat the Exam/Grading Session in the authorized scanner route as the server-owned context for every paper in that capture batch and SHALL NOT require staff to select the session again per paper.

#### Scenario: Start from a grading session
- **WHEN** authorized staff open OMR capture from one Grading Session
- **THEN** the server binds the capture batch to that session and every uploaded paper resolves inside it

#### Scenario: Browser attempts to replace route context
- **WHEN** a client submits another session identifier in capture data
- **THEN** the server ignores or rejects that identifier and retains the route-bound session

### Requirement: Generic scanning resolves only an exact unique session
The system SHALL auto-resolve a generic scan only when the detected Applicant Number maps to exactly one authorized, eligible assignment in a scannable session with a recorded submission and one frozen seat allocation.

#### Scenario: Exactly one eligible submitted session
- **WHEN** a generic scan detects an Applicant Number with exactly one eligible submitted assignment
- **THEN** the server selects that session, records `auto_resolved` context, and shows the resolved session before confirmation

#### Scenario: More than one eligible submitted session
- **WHEN** more than one eligible submitted assignment matches
- **THEN** the server returns `session_ambiguous`, bounded session choices, and no answer-key or score projection

#### Scenario: No eligible session
- **WHEN** no eligible assignment matches the detected Applicant Number
- **THEN** the server returns `session_unresolved` and performs no scoring write

### Requirement: Session discovery uses authoritative evidence only
The system SHALL NOT infer session context from current time, room proximity, handwriting, name, birthdate, signature, observed Set, or client-provided claims.

#### Scenario: Time and room imply one session but assignment evidence does not
- **WHEN** schedule or room metadata appears to point to a session without one exact eligible assignment
- **THEN** the system requires staff resolution and does not auto-select that session

### Requirement: Missing submission returns to Exam Monitoring
The system SHALL preserve the unresolved scan, direct authorized staff to the matching Exam Monitoring session, and re-run resolution on return rather than recording submission from the scanner.

#### Scenario: Assignment exists without submission
- **WHEN** the Applicant Number maps to an eligible assignment without a submission record
- **THEN** the system returns `submission_missing`, provides the authorized Monitoring destination, and stores no partial score

#### Scenario: Staff repairs submission and returns
- **WHEN** Monitoring records the submission and staff return through the scan continuation
- **THEN** the system reuses the immutable scan, re-resolves current state, and continues only if the frozen allocation is valid
