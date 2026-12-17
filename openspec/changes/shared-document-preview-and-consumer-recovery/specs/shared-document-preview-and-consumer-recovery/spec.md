# shared-document-preview-and-consumer-recovery Spec

## ADDED Requirements

### Requirement: Stage 3 preview uses the current acknowledged source

The system MUST wait for the existing final draft flush to be acknowledged before automatically starting Stage 3 preview. Each preview result MUST be bound to the current saved source or builder revision and its source digest. An older or failed preview MUST NOT replace newer output, clear a newer error, or enable Save. Save MUST remain unavailable until the current source has a current successful preview. A status label, iframe element/load event, historical PDF, or template thumbnail MUST NOT stand in for actual current PDF bytes and paint evidence.

#### Scenario: Result Word preview uses the queued result transport

- **GIVEN** an authorized staff member edits a saved result Word/DOCX template without selecting a replacement file
- **WHEN** the member advances through Stage 1 and Stage 2 to Stage 3
- **THEN** the final draft flush is acknowledged before preview dispatch, the existing queued preview job records its pinned source/template/requester, and the actual authorized job download returns the current checksum-verified PDF
- **AND** the browser confirms that the same PDF response is loaded and painted in the existing preview frame before Save is enabled

#### Scenario: Builder preview uses the synchronous PDF payload

- **GIVEN** an authorized staff member edits a saved result or report builder source
- **WHEN** the member reaches Stage 3 after the final draft flush
- **THEN** the existing synchronous JSON `pdf_base64` response is strictly decoded and verified as actual PDF bytes
- **AND** those exact decoded bytes are loaded and painted in the current preview frame
- **AND** the UI does not claim that a queued job or a server download endpoint exists for that synchronous path

#### Scenario: Older preview cannot replace newer input

- **GIVEN** a preview for source revision A remains in flight after staff changes the source to revision B
- **WHEN** the response for A arrives after B's request
- **THEN** A cannot replace B's current output, clear B's error, or make B saveable
- **AND** the result is attributed to its source/request identity

#### Scenario: Current preview failure is visible and non-saveable

- **GIVEN** the final draft flush, preview request, worker, PDF download/decode, checksum verification, or paint fails
- **WHEN** the editor receives that outcome
- **THEN** it preserves safe input, shows the applicable pending, validation, failed, stale/conflict, or denied state, and keeps Save disabled for that source revision
- **AND** it does not infer a root cause or report success from a thumbnail, old output, response envelope, or iframe load event

### Requirement: Current result templates survive save, reopen, and thumbnail rendering

The system MUST preserve the existing list-first template workflow and separate Create/Edit pages. A saved Word source MUST remain selected when editing unless staff explicitly replaces it. For both result Word and result builder templates, the index MUST provide a real first-page PNG derived from the current source digest; saving, returning to the list, reopening Edit, and previewing MUST resolve the saved source/revision rather than a stale draft or cached thumbnail.

#### Scenario: Saved result Word source reopens without replacement upload

- **GIVEN** an authorized staff member saves an existing result Word template with no replacement upload
- **WHEN** the member returns through the result-template list and opens Edit
- **THEN** the saved Word source and its current digest remain in use for analysis and preview
- **AND** the current versioned index-thumbnail URL returns a non-empty PNG for that source

#### Scenario: Saved result builder reopens with its current blueprint

- **GIVEN** an authorized staff member saves a result builder template
- **WHEN** the member returns through the list and opens Edit
- **THEN** the saved builder blueprint digest is restored and the current versioned first-page PNG is derived from that saved blueprint
- **AND** neither the preview nor thumbnail is represented by a historical or mismatched source

### Requirement: Canonical result manufacturing uses frozen current values without handover

For a domain-valid attempt with finalized authoritative scores, the existing `PrepareResultDocument` operation MUST freeze applicant-safe values and the current template/source checksum, update the attempt's current-document pointer under the existing lock/transaction, and expose only the resulting authorized current document. The existing result print-manufacturing path MUST pin document IDs, versions, source/template checksums, and job identity; it MUST make a PDF ready only after rendering, private storage, and checksum verification succeed. Manufacturing MUST NOT require or create result release, applicant delivery, notification send, or physical print/handover evidence. It MUST NOT silently substitute live values or a changed source after preparation.

#### Scenario: Domain-valid result is prepared and manufactured

- **GIVEN** an isolated attempt has passed the real current grading-finalization and result-preparation predicates
- **WHEN** an authorized Guidance actor prepares the current result and requests PDF manufacturing by the current document identity
- **THEN** the prepared payload and source/template checksum are frozen under the existing attempt lock and transaction
- **AND** the worker produces a private current PDF whose values match that frozen payload and whose stored checksum matches its bytes
- **AND** zero physical-print/handover receipts, release/delivery records, or notification sends are created

#### Scenario: Later live changes do not rewrite a prepared result

- **GIVEN** a current result document has been prepared with pinned source and frozen values
- **WHEN** source inputs or live score data change before a later authorized download
- **THEN** the existing prepared artifact retains its frozen values, or a stale/superseded request fails under the existing pin semantics
- **AND** no request silently regenerates the old document identity from new values

#### Scenario: Invalid domain prerequisites cannot be bypassed

- **GIVEN** a synthetic attempt lacks a required current score, finalized grading version, valid profile/norm relationship, or other authoritative preparation prerequisite
- **WHEN** canonical preparation is requested
- **THEN** the existing domain boundary denies or reports the missing prerequisite without creating a fake-ready artifact
- **AND** the acceptance ledger marks the canonical scenario blocked if authoritative fixtures cannot satisfy the current domain contract

### Requirement: Both registered report surfaces export the selected layout as PDF

Operational report PDF exports MUST continue to use the registered report surface's existing authorized provider and current requested cycle/program scope. When a saved Word source is selected, its existing DOCX fill and PDF conversion path MUST remain intact. When a saved builder source is selected, the operational PDF MUST use that exact selected builder layout and actual surface data through the existing compiler/print-renderer boundary; it MUST NOT substitute a hard-coded Word/default layout or another source. The two covered surfaces are exactly `passing_report` and `course_quota_qualifiers`.

#### Scenario: Passing report Word and builder layouts reach actual PDF export

- **GIVEN** an authorized report actor and a current `passing_report` source, first saved as Word and then as builder in isolated cases
- **WHEN** the actor previews, saves, reopens, and performs the operational PDF export for each source
- **THEN** the Word export preserves its existing Word fill/conversion behavior and the builder export contains its distinctive saved-layout marker
- **AND** the export uses `PassingReportSurface` / `PassingReportDataQuery` and only the authorized requested cycle/program rows

#### Scenario: Course quota qualifiers Word and builder layouts reach actual PDF export

- **GIVEN** an authorized Registrar report actor and a current `course_quota_qualifiers` source, first saved as Word and then as builder in isolated cases
- **WHEN** the actor previews, saves, reopens, and performs the operational PDF export for each source
- **THEN** the Word export preserves its existing Word fill/conversion behavior and the builder export contains its distinctive saved-layout marker
- **AND** the export uses `CourseQuotaQualifiersSurface` / `CourseQuotaQualifiersDataQuery` and only the authorized requested cycle/program rows

#### Scenario: Missing selected builder never silently falls back

- **GIVEN** a report surface is currently configured to use a builder source but that source is missing, stale, invalid, or cannot be rendered
- **WHEN** an operational PDF export is requested
- **THEN** the export returns a truthful typed failure or conflict
- **AND** it does not report success using a hard-coded PhpWord document, another template, or a default layout

### Requirement: Existing report data and export formats remain unchanged

This change MUST NOT add or replace report surfaces, providers, metrics, or scoring behavior. Existing CSV/Excel data shape, columns, cycle/program filters, formula neutralization, and export attribution MUST remain unchanged. Existing Word source/DOCX behavior MUST remain unchanged. A builder layout is required for PDF only; no builder-to-editable-DOCX compiler or support claim is introduced.

#### Scenario: CSV and Word compatibility is preserved

- **GIVEN** either existing report surface has an authorized request using its existing CSV/Excel or Word format
- **WHEN** that export runs before and after builder-PDF integration
- **THEN** CSV/Excel columns and formula-safety behavior remain unchanged
- **AND** Word source/DOCX output and Word-to-PDF behavior remain unchanged
- **AND** selecting a builder changes only the required PDF layout behavior, not the provider data or CSV schema

### Requirement: Document and report operations retain fresh authorization and audit boundaries

The server MUST re-evaluate current capability, office/resource/cycle/surface scope, lifecycle, and pinned version for every protected template preview/save/source read, result preparation, job request/status/download, and report export. UI visibility or an earlier page load MUST NOT authorize an operation. The existing `CapabilityAuthorizer`, `DocumentSurfaceRegistry`, owning Actions/Queries, and audit facilities remain the authority. Required audit evidence MUST be attributable and fail closed when its owning contract requires it.

#### Scenario: Revoked or cross-scope result authority is denied

- **GIVEN** a staff actor lacks or has lost the required Guidance capability, or the target template, attempt, document, or job is outside the actor's office/resource scope
- **WHEN** the actor calls a preview, prepare, print/status, or download route directly
- **THEN** the server safely denies the request without leaking private source bytes, applicant values, or unrelated record existence
- **AND** no state transition, ready artifact, release, or physical receipt is created

#### Scenario: Report template authoring and operational export use separate current grants

- **GIVEN** an actor can view a report but lacks a required template-authoring grant, or can edit a template but lacks operational export authority
- **WHEN** the actor directly requests the unauthorized action, a foreign surface, or a foreign cycle/template
- **THEN** the server applies the existing surface-specific `canAuthorSurface`, `canViewSurface`, and operational export checks independently
- **AND** it returns a safe denial without returning report rows or another source's content

#### Scenario: Required audit evidence failure fails closed

- **GIVEN** a protected mutation, document download, or report export requires attributable audit evidence
- **WHEN** the audit append fails
- **THEN** the protected transition or response fails closed under the existing transaction/audit boundary
- **AND** the user sees a safe incident/retry state rather than a successful download, release, send, or ready claim
