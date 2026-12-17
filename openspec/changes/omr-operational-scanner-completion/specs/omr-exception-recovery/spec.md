## ADDED Requirements

### Requirement: Every blocking outcome has server-owned recovery guidance
The system SHALL map every typed session, applicant, QR, duplicate, template, submission, seat, Set, and key failure to a plain-language explanation, blocking state, responsible role, support code, and allowed next actions.

#### Scenario: Operator opens a blocked sheet
- **WHEN** a resolver failure blocks one sheet
- **THEN** the interface states what happened, whether scoring is blocked, and one safe primary next action without exposing sensitive key data

#### Scenario: Unknown issue code
- **WHEN** retained evidence contains an unsupported historical code
- **THEN** the interface presents a safe generic quarantine/support state and never exposes the raw code as the only operator instruction

### Requirement: Applicant recovery remains session-eligible and explicit
The system SHALL allow authorized staff to match an unresolved/conflicting Applicant Number only to an eligible assignment returned by the server for the resolved session.

#### Scenario: Staff resolves unreadable Applicant Number
- **WHEN** an authorized staff member selects one eligible assignment and records the required reason
- **THEN** the system appends the audited resolution and re-runs material resolution

#### Scenario: Staff supplies personal-detail inference
- **WHEN** staff attempt to identify the applicant from handwriting, name, birthdate, signature, or another untranscribed crop
- **THEN** the system does not use that evidence as matching authority

### Requirement: Duplicate disposition is explicit and append-only
The system SHALL show both relevant capture summaries and require an authorized Keep/Reject decision without deleting or silently replacing either capture.

#### Scenario: Duplicate applicant or QR page
- **WHEN** two captures claim the same applicant or issued page
- **THEN** the interface shows the first and current captures, requires an explicit survivor and reason, and records the audited disposition

#### Scenario: Concurrent duplicate decisions
- **WHEN** two staff members resolve the same duplicate concurrently
- **THEN** exactly one decision succeeds and the other receives a stale-change response with authoritative state

### Requirement: Invalid signed QR cannot use manual recovery
The system SHALL distinguish absent/undecodable QR from a present invalid signature.

#### Scenario: QR is absent or undecodable
- **WHEN** authorized staff cannot obtain a QR payload after retry
- **THEN** the interface may offer audited display-code recovery

#### Scenario: QR signature is invalid
- **WHEN** a present QR fails signature verification
- **THEN** the interface offers rescan or quarantine and SHALL NOT offer display-code bypass

### Requirement: Authority-source repair resumes the same sheet
The system SHALL route submission, seat, material, and template defects to their owning workflow and preserve a continuation back to the immutable scan.

#### Scenario: Missing submission
- **WHEN** a sheet is blocked by `submission_missing`
- **THEN** the primary action opens authorized Exam Monitoring and returning retries the same scan

#### Scenario: Missing seat or key
- **WHEN** a sheet is blocked by missing frozen seat, Set, or key evidence
- **THEN** the interface routes authorized staff to session/material support and does not permit manual score confirmation

#### Scenario: Observed Set conflicts with frozen Set
- **WHEN** capture evidence contains a different observed Set
- **THEN** the interface shows the conflict, retains the observed value as evidence only, and does not change the seat-derived key

### Requirement: Recovery is usable and testable
The recovery workflow SHALL support desktop/mobile layout, keyboard operation, retry, denial, invalid input, stale state, automatic authoritative refresh, and return to the same sheet.

#### Scenario: Recovery succeeds
- **WHEN** an authorized repair completes
- **THEN** the system refreshes resolver state for the same sheet and clearly shows whether scoring may continue

#### Scenario: Recovery remains blocked
- **WHEN** the source defect still exists after return
- **THEN** the sheet remains in Needs attention with no partial score write

### Requirement: Needs attention preserves throughput and ownership
The system SHALL retain unresolved sheets in a Needs attention queue grouped by responsible owner, SHALL state the blocking scope as page, sheet, or batch, and SHALL allow unrelated sheets to continue capture and processing.

#### Scenario: One sheet requires another owner
- **WHEN** a submission, seat, snapshot, template, or key defect blocks one sheet
- **THEN** the queue groups it under the authoritative owner while capture and processing continue for unrelated sheets

#### Scenario: Repair returns to the workbench
- **WHEN** an authoritative repair completes and the operator returns
- **THEN** the same sheet remains selected, current state refreshes, and only the affected resolution stage is retried

### Requirement: Confirmation is revision-bound
The system SHALL validate an explicit batch revision before completion and SHALL invalidate confirmation when a page, recognition result, resolver outcome, review decision, or relevant configuration changes.

#### Scenario: State changes during confirmation
- **WHEN** the batch revision changes after validation
- **THEN** production commit is rejected as stale and the operator receives the current authoritative summary
