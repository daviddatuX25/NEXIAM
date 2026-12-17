# physical-print-confirmation Specification

## ADDED Requirements

### Requirement: Document-Bound Append-Only Physical Print Receipts
The system SHALL record physical printing confirmations as immutable, append-only receipt records (`result_document_print_receipts`) linked directly to the specific `ResultDocument` being printed. A physical print confirmation SHALL require authorized Guidance staff attestation and record the actor, timestamp, payload-bound idempotency key, and optional manufacturing job-item identifier.

#### Scenario: Staff confirms single document physical print
- **WHEN** authorized staff submits a print confirmation for a current `ResultDocument` with a valid idempotency key
- **THEN** the system appends a `result_document_print_receipts` record containing the institution ID, admission attempt ID, document ID, actor ID, and confirmed timestamp, returning an authoritative receipt.

#### Scenario: Online applicant result printing is permitted
- **WHEN** staff prints a physical copy of a result document for an applicant who is scheduled for or completed an online consultation
- **THEN** the system accepts the print confirmation and appends a valid print receipt without requiring face-to-face medium.

#### Scenario: Unreleased document can be physically printed
- **WHEN** an applicant's result document is finalized and prepared but has zero release records
- **THEN** physical print confirmation succeeds and records the print receipt without requiring prior release.

### Requirement: Separation of Rendering from Physical Printing
Manufacturing pipeline completion, preview generation, document download, and browser print-dialog invocations SHALL not assert physical printing.

#### Scenario: Download or preview leaves document unconfirmed
- **WHEN** staff downloads an official PDF or opens a print preview in the browser
- **THEN** the system emits the artifact stream but writes zero records to `result_document_print_receipts`.

#### Scenario: Render print job completion does not mark physically printed
- **WHEN** the background queue finishes assembling and rendering a 50-document print batch
- **THEN** all job items are marked generated/ready, but zero documents are marked as physically printed until staff explicitly attests physical output.

### Requirement: Print Correction and Supersession
Staff may correct an accidental print confirmation by submitting a print correction command with a mandatory reason. The system SHALL append a correction record rather than deleting historical receipts. Document supersession SHALL automatically invalidate prior print receipts from serving as current print evidence.

#### Scenario: Print correction appends correction evidence
- **WHEN** authorized staff marks a previously confirmed document as unprinted with a mandatory correction reason
- **THEN** the system appends a correction receipt referencing the original receipt and reason, rendering the document physically unconfirmed without deleting the prior confirmation audit.

#### Scenario: Successor document invalidates prior document print evidence
- **WHEN** a new `ResultDocument` version is prepared for an attempt after physical printing of the prior version was confirmed
- **THEN** queries for current physical print confirmation on the attempt return false until the new document version is physically confirmed.

### Requirement: Batch Confirmation Scoping and Idempotent Replay
Batch confirmation commands (`POST /release/print/mark-printed`) SHALL validate institution and cycle scope for every supplied document ID. Operations SHALL be payload-bound idempotent, returning exact successful and rejected item details.

#### Scenario: Replaying duplicate batch confirmation returns original receipts
- **WHEN** a client resubmits an identical batch confirmation payload with the same idempotency key
- **THEN** the system returns HTTP 200 with the previously issued receipts without creating duplicate records or sending duplicate readiness notifications.

#### Scenario: Partial batch contains out-of-scope document
- **WHEN** a batch confirmation request contains 10 valid documents and 1 document from another institution
- **THEN** the system rejects the out-of-scope item with an explicit error in the response payload while committing valid scoped items under the transaction contract.
