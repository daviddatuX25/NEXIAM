## ADDED Requirements

### Requirement: Import has durable scoped operation status
Answer Sheet import SHALL use a persisted, institution/actor-authorized operation with bounded phases for uploaded/staged, inspecting, needs-review, restoring, completed, failed and permitted cancellation/retry. It SHALL distinguish actual upload progress from server inspection/restoration and show the current phase, meaningful completed/total counts where known, last update and actionable failure state. It SHALL not invent percentages or report a client upload as a completed restore. Status and issue review SHALL survive navigation/reload and follow existing staff import-review vocabulary/theme without copying applicant-import business authority.

#### Scenario: Reload during archive inspection
- **WHEN** staff reload or return after uploading a supported large archive while inspection is pending/running
- **THEN** authorized status shows the persisted operation and current phase rather than restarting the upload or hanging on an uninformative spinner

#### Scenario: Upload rejected before application handling
- **WHEN** the request exceeds the supported upload boundary or encounters a transport failure
- **THEN** the UI reports a transport/upload failure separately from archive inspection and does not display a successful restore

### Requirement: Review separates restoration issues from kit use issues
The system SHALL provide an issue report with stable issue identity, severity, artifact/path/location, evidence, user-readable cause, allowed correction/recovery action and current resolution. Missing or ambiguous physical identities/options/pages/assets/geometry SHALL block safe restoration as appropriate. Missing external profile/norm/Booklet associations SHALL be informational or kit-use issues rather than a mandatory sheet-import mapping stage. The report SHALL not promise source approval, scoring compatibility or restored data absent from the archive.

#### Scenario: Referenced profile does not exist locally
- **WHEN** a valid legacy sheet archive mentions an unavailable external profile ID/code
- **THEN** the import can retain the reference as historical provenance without binding it by numeric coincidence, creating a fake profile or blocking independent physical restoration
- **AND** any later scoring association belongs to Test Kit composition

#### Scenario: Ambiguous physical item requires correction
- **WHEN** archive inspection cannot unambiguously identify a guide's physical location or literal option tokens
- **THEN** the review identifies that exact ambiguity and safe available actions instead of guessing a formal subtest or silently discarding the guide

### Requirement: Import inspects untrusted archives before materialization
Import SHALL validate the archive format/version, path safety, bounded compressed/expanded size and entry counts, checksum manifests, schemas, asset media and references before creating the restored component. Asset identifiers SHALL be translated only in schema-declared asset-reference fields, never arbitrary numeric/text scalar values. Source identity, recognition/proof artifacts and page identity SHALL be retained distinctly. Invalid archives SHALL not leave a partially restored public component.

#### Scenario: Asset token appears in a numeric geometry field
- **WHEN** inspection encounters a logical asset marker where numeric geometry is required
- **THEN** it reports a specific review/failure issue before materialization instead of coercing the value or creating a damaged editable sheet

#### Scenario: Repeated page references remain distinct
- **WHEN** a two-page archive includes per-page references, raster/proof media and mixed option tokens
- **THEN** restoration preserves correct page identity and does not overwrite an explicit proof with a raster fallback

### Requirement: Legacy recovery is evidence-based and preserves the original
A supported archive repair SHALL create a separate derived artifact/repair plan with input/output hashes, per-path changes, recovery evidence and uncertainty classification. It SHALL leave the supplied original archive unchanged. Deterministic contract reconstruction SHALL be labelled as reconstruction rather than proof of original raw values; ambiguous non-derivable content SHALL require correction or remain unresolved. Restoring physical sheet data SHALL not fabricate absent scoring/norm/Booklet records.

#### Scenario: Restore a previously damaged export
- **GIVEN** the original input hash and an explicitly reviewed deterministic repair ledger
- **WHEN** restoration proceeds from its separately hashed derivative
- **THEN** the operation records both provenance identities and exact approved changes and retains the original bytes

### Requirement: Reviewed restore is revisioned idempotent and recoverable
Restore confirmation SHALL bind the inspected archive hash, operation/review revision, approved repair plan, institution and authorized actor. The operation SHALL use explicit valid transitions, exactly-once component commit semantics, recoverable worker claims and scoped retained staging. Duplicate submits/retries SHALL not create duplicate drafts/assets or reuse another actor/institution's operation. File staging and database commit SHALL have an explicit failure/cleanup strategy; cancellation/retention cleanup SHALL never delete the user's original archive or committed material. No partial component shall be presented as successfully restored.

#### Scenario: Retry after successful commit but lost response
- **WHEN** a restore request or worker delivery is repeated after its result committed
- **THEN** the operation returns the original scoped draft/result rather than making another copy

#### Scenario: Worker crashes before successful restore
- **WHEN** a worker lease expires during restoration
- **THEN** an authorized recovery uses the operation's checked input and transition rules, exposes the interrupted state and does not silently publish a partial sheet

#### Scenario: Review changes after confirmation was opened
- **WHEN** staff submit confirmation against an older issue/repair revision
- **THEN** no restore commit occurs and the latest report is required

### Requirement: Completion opens the restored sheet not an activated kit
A successful import SHALL navigate to the retained/restored editable Answer Sheet, summarize actual restored page/section/location counts and unresolved nonblocking provenance notes, and permit authorized later kit preparation. A restore SHALL not implicitly compile, physically qualify, finalize a Booklet, approve a norm, activate a component or authorize a Test Kit. Name/code collision resolution SHALL be explicit and shall not overwrite an unrelated existing draft.

#### Scenario: Restore finishes without scoring records
- **WHEN** physical sheet restoration succeeds and no profile/norm/Booklet data exists in the archive
- **THEN** staff can edit the restored sheet immediately, see truthful restoration results and choose subsequent work without fabricated scoring readiness

### Requirement: Status issue and staging access obey confidentiality
Operation status, uploaded archives, issue payloads and repair ledgers SHALL require fresh scoped authorization and redaction appropriate to the material. Capability changes SHALL apply to polling/review/confirmation, not only upload. Logs SHALL not leak keys, private source media or unrestricted local file paths. Kit association suggestions SHALL not expose inaccessible component data.

#### Scenario: Capability is revoked during import
- **WHEN** a previously authorized uploader loses the required capability before review/confirmation
- **THEN** subsequent protected status/material/commit requests are denied and no restore is authorized by a stale client state
