# result-document-authority Specification

## ADDED Requirements

### Requirement: Frozen Result Document Snapshot
The system SHALL freeze the entire applicant-safe template payload, template source bytes, checksum, and render policy into an immutable `ResultDocument` record at preparation time. Live attempt or score records SHALL not be re-queried during artifact rendering or issuance.

#### Scenario: Preparation freezes all required template variables
- **WHEN** staff with `guidance.results.prepare` capability prepares a result document for a finalized admission attempt
- **THEN** the system generates an immutable `ResultDocument` snapshot containing attempt identity, applicant display attributes, complete score rows, converted ratings, aptitude constructs/labels, recommendation provenance, approved printable notes, template digest, and template version.

#### Scenario: Preparation succeeds without requiring prior print or release
- **WHEN** an admission attempt has finalized scores but has zero print receipts and zero release records
- **THEN** document preparation succeeds and establishes a valid immutable snapshot.

#### Scenario: Incomplete scores reject document preparation
- **WHEN** an admission attempt has pending, unfinalized, or missing required assessment scores
- **THEN** the system rejects preparation with a typed business conflict and writes no document snapshot.

#### Scenario: Applicant result table matches the issued frozen document
- **GIVEN** the owning applicant has access to a current issued result document
- **WHEN** the applicant opens My Results
- **THEN** the aptitude table SHALL use that document's frozen score rows, preserving their construct names, codes, order and converted values
- **AND** later live catalog entries, internal profile aliases or scores from another administration SHALL NOT add or replace released rows
- **AND** a missing converted value SHALL remain unavailable rather than fall back to a raw score or percentage; a converted zero SHALL remain available
- **AND** displaying the table SHALL NOT alter the issued PDF, recorded scores or release history


### Requirement: Immutable Current Document Pointer and Successor Tracking
The admission attempt SHALL maintain an explicit `current_result_document_id` pointer. Any revision or score correction SHALL create a successor `ResultDocument` linked to its predecessor, update the pointer atomically under the attempt root lock, and invalidate prior physical print proof as current evidence.

#### Scenario: Re-preparation creates successor and updates current pointer
- **WHEN** authorized staff re-prepares a result document following an audited score recalculation or template revision
- **THEN** a new `ResultDocument` is created referencing the previous document ID, the attempt's `current_result_document_id` is updated, and existing print receipts for the predecessor document remain immutable but cease to qualify as current print evidence.

#### Scenario: Stale document ID rejected for current operations
- **WHEN** a print or delivery command supplies a `result_document_id` that does not match the attempt's `current_result_document_id`
- **THEN** the system rejects the operation with a stale document conflict error.

### Requirement: Document Artifact Manifest and Render Independence
The system SHALL track generated physical and digital assets (PDF, DOCX) as document-bound artifacts within a structured artifact manifest on the `ResultDocument`. Rendering an artifact SHALL be an independent background manufacturing job that does not assert physical printing or result delivery.

#### Scenario: PDF artifact generation updates manifest without mutating print or release state
- **WHEN** background conversion completes producing an official PDF artifact from the frozen document snapshot
- **THEN** the system records the artifact storage path, file size, SHA-256 checksum, and ready status in the document's artifact manifest, while `result_printed_at`, print receipts, and release records remain completely unmodified.

#### Scenario: Preliminary HTML or text preview is not deliverable softcopy
- **WHEN** an applicant or delivery channel requests an official document download before the final PDF artifact is marked ready in the manifest
- **THEN** the system denies the download and returns a processing state, refusing to emit raw HTML or uncompiled text previews.

### Requirement: Scoped Access and Tamper Verification
Every query, download, or inspection of a result document SHALL verify `CapabilityAuthorizer` permissions and cycle/institution scope. The document content digest SHALL be validated prior to issuance.

#### Scenario: Cross-institution document inspection denied
- **WHEN** authorized Guidance staff from Institution A attempts to inspect or download a result document belonging to Institution B
- **THEN** the system denies access with a 403 Forbidden response.

#### Scenario: Tampered artifact checksum fails preflight
- **WHEN** an artifact download is requested and the stored file's runtime SHA-256 does not match the recorded manifest checksum
- **THEN** the system aborts the download, logs a security alert, and returns a 500 artifact integrity error.
