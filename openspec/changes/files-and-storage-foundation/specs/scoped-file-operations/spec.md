## ADDED Requirements

### Requirement: Authorized metadata inventory and independent decisions
Files & Storage MUST expose an authorized metadata projection rather than a raw filesystem browser. Institution aggregate usage, office metadata browsing, confidential byte access, quota configuration, aggregate export, permitted-file export, hold management and cleanup execution MUST be separately authorized decisions. Scope filters MUST narrow an existing authorization and MUST NOT grant it. Authorization and classification filtering MUST happen before returning counts, rows, names, previews, filters or linked artifacts.

#### Scenario: Office view filters assets
- **WHEN** a staff member with owner-approved access selects an office, domain or cycle filter
- **THEN** the returned inventory is restricted to their already-authorized scope
- **AND** the filter does not grant access to another office, program, institution or confidential byte content

#### Scenario: Unknown/unregistered objects exist
- **WHEN** physical objects cannot be reconciled to a registered owner/allocation
- **THEN** the inventory reports the coverage gap/unknown allocation explicitly
- **AND** does not silently omit it from a complete-coverage claim or classify it as zero usage

### Requirement: Hold-aware export and cleanup
File export and byte destruction MUST be explicit owner-authorized operations with exact immutable revision manifests, purpose and limits. Asynchronous execution and download MUST reauthorize current scope. Cleanup previews MUST report exact object/reference/hold exclusions and estimated reclaimable physical bytes; execution MUST coordinate through a durable per-object destruction claim shared by reference/hold writers, active readers, export materializers and cleanup workers. The claim MUST serialize introduction/removal of references and holds against transition to destruction. Destruction invalidates new reads/leases and waits for or safely resolves existing open-stream/read leases before unlink and reclaimed-byte accounting. The system MUST track reverse provenance from originals to previews, transformed/temporary copies and materialized export bundles; the policy-governed dependency closure MUST be included in preview and execution outcomes. Bundle delivery MUST be blocked and the bundle invalidated when the owner's current authorization or lifecycle policy makes a source ineligible for export; a preservation-only hold MUST block destruction but MUST NOT alone restrict separately authorized reads or exports. Execution MUST be resumable/idempotent, preserve per-object outcomes, and release byte charges only after confirmed physical deletion and reader-lease resolution. Unknown retention or hold policy MUST block destruction.

#### Scenario: Cleanup preview becomes stale
- **WHEN** a previewed candidate acquires a new owner reference, active pin or hold before execution
- **THEN** execution rechecks fresh owner state and excludes that candidate from deletion
- **AND** the stale preview cannot authorize destruction

#### Scenario: Reference or hold races with a destruction claim
- **WHEN** an owner attempts to create a reference or hold while cleanup claims the object for destruction
- **THEN** both operations serialize on the shared owner/object lifecycle boundary
- **AND** either the new reference/hold wins and destruction is refused, or destruction wins and the new reference/hold cannot attach to the destroyed revision

#### Scenario: Read or export materialization races with destruction
- **WHEN** a stream or export materializer claims an object while cleanup attempts destruction
- **THEN** the same lifecycle claim/lease boundary prevents destruction from invalidating an authorized active read or allows destruction to fence the read before it opens
- **AND** export materialization reauthorizes and confirms the owner's current source eligibility at commit and download; revocation, destruction, or a hold explicitly restricting access/export invalidates the bundle, while a preservation-only hold alone does not prohibit separately authorized export

#### Scenario: Original destruction has dependent copies
- **WHEN** a cleanup manifest includes a source revision with previews, processing copies or materialized exports
- **THEN** preview and execution report the complete reverse-provenance closure and each copy's hold/retention disposition
- **AND** policy-permitted dependent copies are destroyed under their own object claims, while retained/excluded copies are explicit and continue to count as stored bytes

#### Scenario: Partial destruction fails
- **WHEN** cleanup successfully deletes some objects but one deletion fails or has uncertain outcome
- **THEN** the operation records per-object success/failure and can resume safely
- **AND** bytes are released from accounting only after successful deletion is verified and no open reader lease prevents physical reclamation

#### Scenario: Permitted-file export contains unavailable objects
- **WHEN** an explicitly authorized export manifest includes an object that is quarantined, unavailable or no longer authorized at materialization
- **THEN** the operation excludes it and reports the exact unavailable entry to the requester under the export's authorized scope
- **AND** does not silently claim the requested complete bundle or expose the unavailable bytes

#### Scenario: Aggregate-only export is requested
- **WHEN** an actor with approved summary export requests storage usage data
- **THEN** the output contains only authorized aggregates
- **AND** does not include filenames, applicant identifiers, file bytes or a file-download manifest

### Requirement: Print and generated artifacts remain owner-authoritative
Inventory MUST link or pin real, materialized artifacts under existing domain ownership without creating duplicate print queues, statuses, actions or histories. Guidance `PrintJob` state/actions/history and pinned input/output manifests remain authoritative. Queued, prepared-but-not-materialized or otherwise absent bytes MUST NOT be counted as physical stored files. Active/running jobs and current pinned artifacts MUST be protected from storage cleanup; all logical references to shared bytes MUST be resolved before destruction. Before print artifacts are admitted as managed objects, the printing owner MUST formally amend its lifecycle contract and integrate existing `PruneResultSheetPrintJobs` and its `routes/console.php` scheduled invocation with the shared reference/hold checks, destruction claim, byte accounting and `ResultDocument` artifact-manifest references (including artifacts consumed by `ResultDocumentPdf`). Until that owner amendment and cutover are implemented and proven, print artifacts remain under their current owner lifecycle and MUST NOT be represented as managed/cleanup-protected inventory.

#### Scenario: Print job is queued or prepared but has no stored bytes
- **WHEN** an inventory query encounters a queued job, prepared result or other non-materialized record without an existing physical object
- **THEN** it reports the owner record/link as applicable but counts no physical bytes and creates no duplicate queue item

#### Scenario: Active job pins a materialized artifact
- **WHEN** cleanup considers an object referenced by an active/running PrintJob or pinned owner manifest
- **THEN** cleanup excludes it and preserves the existing job status, action, history and artifact relationship
- **AND** file inventory does not become a parallel authority for print lifecycle

#### Scenario: Existing print pruner runs against a managed artifact
- **WHEN** the scheduled `result-sheet:prune` action considers an artifact admitted to managed inventory
- **THEN** the amended printing-owner pruner participates in the same destruction claim and rechecks holds, active PrintJob state and every `ResultDocument` reference before deleting
- **AND** accounting releases bytes only after the common deletion receipt confirms physical reclamation

### Requirement: Preservation custody has no ordinary file-operation surface
Historical preservation-custody entries MUST be identified in authorized metadata/reconciliation as ownership-unresolved preservation records, not managed owner assets. Custody bytes MUST NOT be streamed, previewed, attached to applicant or sample records, exported, processed, transformed, or destroyed through ordinary file operations, cleanup, expiry, or retention sweeps. Any future change to custody status MUST require separate explicit approval, expected-state fencing, operator/approver identity, an idempotent operation identity, and an immutable audit receipt. Rollback MUST be an audited transition that retains custody history and leaves preserved bytes in place.

#### Scenario: Ordinary read or attachment targets custody
- **WHEN** any ordinary owner read, preview, download, or attachment operation targets a custody locator
- **THEN** the operation is denied before opening bytes and returns no content or ownership inference
- **AND** custody state and accounting remain unchanged

#### Scenario: Export, processing, or destruction targets custody
- **WHEN** an export, processor, cleanup, expiry, or destruction operation encounters custody
- **THEN** custody is excluded and cannot be materialized, transformed, unlinked, or auto-expired
- **AND** its accounted bytes remain charged until a separately approved audited transition

#### Scenario: Custody status transition or rollback is requested
- **WHEN** an approved operator requests a status transition using the recorded expected state and operation identity
- **THEN** the transition records approval, operator, idempotency identity and audit receipt without changing the file bytes
- **AND** stale/conflicting transitions fail closed; rollback preserves the complete prior custody history

#### Scenario: One-time production custody registration is explicitly scoped
- **WHEN** historical custody registration is requested in production
- **THEN** it is permitted only for the dedicated production runtime and exact configured `pgsql` connection to `document_submission_demo`, exact runtime/root/manifest digest and operation identity, fresh distinct operator/approver approval, quiescence reference, and unexpired trusted configuration
- **AND** production preview, rollback, recovery binding, any missing/mismatched/expired pin, or any other action/runtime/database is refused; local/testing behavior remains unchanged
- **AND** expiration removes execution authority without disabling existing custody protection, accounting, or reads

### Requirement: Custody protection precedes all managed lifecycle access
Every ordinary file operation and reconciliation path MUST enforce custody protection by exact locator and embedded asset/revision identity before opening, streaming, publishing, attaching, processing, expiring, deleting, or recovering bytes. This includes cases where a managed revision, reference, reservation, read lease or destruction claim already exists or is later introduced for a custody locator. Custody/managed collisions MUST invalidate coverage, preserve custody protection, prevent duplicate charge, and block both serving and deletion; locator checks alone are insufficient. Validation and managed writes MUST serialize at the existing capacity/lifecycle boundary. Reconciliation MUST NOT route custody through ordinary digest, availability-recovery, expiry, or cleanup handlers. A missing required custody schema MUST NOT be treated as permission to ignore custody or unexplained objects; code/schema downgrade MUST NOT be advertised safe once custody is active unless older code demonstrably preserves its accounting and protections.

#### Scenario: Managed row collides with custody locator or identity
- **WHEN** a managed revision/reference/reservation/read/destruction claim targets a custody locator or its embedded asset/revision identity, whether pre-existing or subsequently introduced
- **THEN** reconciliation marks coverage blocked and preserves the custody protection
- **AND** ordinary read, publication, processing, expiry, cleanup and deletion are denied before byte access
- **AND** the object cannot be double-charged or become unaccounted

#### Scenario: Reconciliation encounters valid custody bytes
- **WHEN** a normal inventory or reconciliation pass processes a valid custody locator
- **THEN** it accounts the recorded metadata without invoking ordinary managed digest/availability-recovery or lifecycle handlers
- **AND** custody remains non-servable and protected from cleanup
