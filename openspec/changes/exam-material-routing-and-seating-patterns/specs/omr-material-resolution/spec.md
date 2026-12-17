## ADDED Requirements

### Requirement: The selected session SHALL bound applicant resolution
The scanning caller SHALL establish one authorized Grading/Exam Session context before resolving sheets. Within that context, the shaded Applicant Number SHALL be the normal applicant identity input and SHALL resolve to exactly one eligible Admission Attempt and Exam Assignment.

#### Scenario: Unique eligible Applicant Number
- **WHEN** analysis detects an Applicant Number that matches exactly one eligible assignment in the selected session
- **THEN** the system proposes that assignment for the captured sheet without prior per-sheet proctor binding

#### Scenario: Applicant Number is unknown
- **WHEN** the detected Applicant Number matches no eligible assignment in the selected session
- **THEN** the sheet enters applicant-unresolved review and cannot be confirmed or scored

#### Scenario: Applicant Number is ambiguous
- **WHEN** the detected Applicant Number can match more than one eligible assignment in the selected context
- **THEN** the sheet enters applicant-conflict review and the system does not choose one automatically

#### Scenario: Applicant belongs to another session
- **WHEN** the number identifies an applicant who has no eligible assignment in the selected session
- **THEN** the system rejects automatic binding even if that applicant exists elsewhere

### Requirement: Applicant identity SHALL not be inferred from uncontrolled marks
The system SHALL NOT use handwritten name, date of birth, signature, room/seat image content, or guessed Booklet Set as applicant identity. Staff MAY explicitly resolve an exception through an authorized audited search.

#### Scenario: Applicant grid is unreadable but name is handwritten
- **WHEN** no reliable Applicant Number is detected and a handwritten name is visible
- **THEN** the system leaves identity unresolved rather than matching from the handwriting

#### Scenario: Staff resolves an exception
- **WHEN** authorized staff explicitly select one eligible assignment for an unresolved sheet
- **THEN** the system records the actor, previous evidence, selected assignment, reason, and time

### Requirement: The Answer Sheet QR SHALL identify only issued sheet provenance
A signed QR SHALL identify an opaque Answer Sheet instance, immutable Answer Sheet version, page number/count, signing key, and integrity signature. It SHALL NOT contain applicant identity, session identity, room/seat identity, Booklet identity, Booklet Set, or answer-key content.

#### Scenario: Valid signed QR
- **WHEN** a QR signature is valid and its issued instance, template version, and page record are active
- **THEN** the system accepts those provenance facts for further resolution

#### Scenario: QR contains no applicant binding
- **WHEN** the same unassigned blank instance is inspected before use
- **THEN** no applicant, Booklet Set, or answer key can be learned from its payload

#### Scenario: Invalid signature
- **WHEN** a decoded QR fails signature or key validation
- **THEN** the system rejects it and does not permit display-code fallback to override the invalid signature

#### Scenario: QR cannot be decoded
- **WHEN** the QR is absent or undecodable
- **THEN** authorized staff may use the existing audited display-code recovery path without changing the QR's authority boundary

### Requirement: QR validation SHALL make no physical-original claim
The system SHALL describe a valid signed QR as system-issued and unchanged, not as proof that the scanned paper is an original. Duplicate-use controls SHALL operate on instance/page lifecycle because a photocopy reproduces the same QR.

#### Scenario: Photocopy is scanned before the original
- **WHEN** a photocopy bearing a valid unused QR is accepted first
- **THEN** the system may claim that instance/page without asserting which physical paper was original

#### Scenario: Same instance page is presented twice
- **WHEN** an accepted or claimed instance/page is presented again
- **THEN** the second sheet enters a duplicate exception and cannot silently replace the first

#### Scenario: Superseded or void instance
- **WHEN** a valid QR identifies a superseded, void, or otherwise unusable instance
- **THEN** the sheet enters a lifecycle exception and cannot be confirmed

### Requirement: The frozen session material SHALL resolve the Booklet and key
For a uniquely resolved applicant, the system SHALL derive scoring material only through the selected session's current published snapshot, the assignment's submission-frozen session seat, that seat's hidden Booklet Set, and the corresponding frozen answer key. Browser input, operator choice, observed Set marks, and legacy assignment Set columns SHALL NOT independently select a key.

#### Scenario: Complete material chain
- **WHEN** applicant identity, submission allocation, session seat, hidden Set, and frozen Set key are all present and QR template provenance matches the session snapshot
- **THEN** the system resolves exactly one immutable answer key for effective-answer projection

#### Scenario: Session pins another Answer Sheet version
- **WHEN** the QR's immutable Answer Sheet version differs from the selected session snapshot
- **THEN** the system raises a template-mismatch exception and does not score the sheet

#### Scenario: Submission is missing
- **WHEN** the applicant has no valid submission record with a frozen seat allocation
- **THEN** the system raises a submission-missing exception and does not guess a seat or key

#### Scenario: Session seat or Set key is missing
- **WHEN** the submitted allocation cannot resolve one frozen session seat and one snapshot Set key
- **THEN** the system fails closed with a material-resolution exception

#### Scenario: Operator supplies a different Set
- **WHEN** a client request or historical observed mark names a Set different from the seat-derived Set
- **THEN** the system preserves the observation as mismatch evidence but scores with neither value until the exception is resolved under an explicit policy

### Requirement: Candidates SHALL not supply Booklet Set identity
New Answer Sheet instructions and capture flows SHALL NOT require an applicant-facing Set bubble, Set text field, or Set QR. Existing `observed_set_code` data MAY remain historical observation during migration but SHALL NOT be scoring authority.

#### Scenario: Answer Sheet has Applicant Number and answers only
- **WHEN** a valid sheet contains no applicant-supplied Set value
- **THEN** material resolution proceeds from the submitted session seat without treating Set as missing

#### Scenario: Historical Set observation agrees
- **WHEN** historical capture evidence contains an observed Set equal to the seat-derived Set
- **THEN** the system may retain the observation for audit without making it an additional source of truth

### Requirement: Applicant and sheet duplicates SHALL fail visibly
The system SHALL prevent one accepted instance/page from being used twice and SHALL prevent multiple unresolved sheets for the same applicant/session from silently overwriting one another. Duplicate policy decisions SHALL be explicit, authorized, and audited.

#### Scenario: Two sheets resolve to one applicant
- **WHEN** a second sheet resolves to an assignment that already has accepted capture evidence for the same scoring attempt
- **THEN** the second sheet enters an applicant-duplicate exception and neither sheet silently replaces the other

#### Scenario: Staff selects the surviving sheet
- **WHEN** authorized staff resolve a duplicate under the approved correction policy
- **THEN** the system records both evidence chains, actor, reason, and selected survivor before scoring can continue

### Requirement: Resolution SHALL be transactional and idempotent
Claiming a blank instance/page, attaching resolved applicant evidence, freezing material identity, and confirming a capture SHALL use row locking and idempotency so retries cannot create conflicting claims, score records, or audit histories.

#### Scenario: Concurrent claim of one QR page
- **WHEN** two requests concurrently attempt to claim the same unused instance/page
- **THEN** exactly one claim succeeds and the other returns the duplicate outcome

#### Scenario: Confirmation request is retried
- **WHEN** the same confirmation idempotency key is submitted again
- **THEN** the system returns the original result without creating another score or audit event

### Requirement: Authorization and audit SHALL cover every manual resolution
CapabilityAuthorizer SHALL govern session selection, exception matching, duplicate disposition, and confirmation. The system SHALL audit raw detected identity, resolved assignment, QR instance/page, snapshot revision, submitted seat allocation, hidden Set/key identity, actor, reason, and outcome without exposing answer keys to unauthorized users.

#### Scenario: Unauthorized identity correction
- **WHEN** a user without the required capability attempts to bind or correct a sheet
- **THEN** the system denies the action and changes no capture state

#### Scenario: Confirmed capture is audited
- **WHEN** an authorized sheet is confirmed
- **THEN** its audit trail can reconstruct the applicant and material-resolution chain used for scoring

### Requirement: Page-aware identity SHALL be preserved for a later multi-page cut
The resolver SHALL retain instance-level `page_count`, page-level `page_no`, QR page identity, and one-capture-per-instance-page constraints without assuming every template has one page. This change SHALL NOT add new two-page scanning or review behavior.

#### Scenario: Current one-page sheet
- **WHEN** a one-page template is captured
- **THEN** it resolves through page 1 using the same page-aware contract

#### Scenario: Future template declares more than one page
- **WHEN** a later change enables a multi-page template
- **THEN** this resolver's identifiers and uniqueness rules can distinguish its pages without embedding applicant or Set identity in either QR

### Requirement: Scanner user-interface work SHALL remain deferred
The production scanner, OMR Scoring Dry Run, camera/gallery parity, batch Review All, universal ingest, and new multi-page operator flow SHALL NOT be implemented by this change. Their later implementations SHALL consume the material-resolution outcomes defined here rather than introducing another identity path.

#### Scenario: This change is applied
- **WHEN** implementation tasks for this change are complete
- **THEN** seating, identity, and material resolution are available and tested while the existing scanner/dry-run surfaces remain behaviorally unchanged except for required compatibility migrations
