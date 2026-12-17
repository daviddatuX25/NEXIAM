## ADDED Requirements

### Requirement: Private immutable asset revisions
The system MUST persist each managed physical asset as an immutable revision with an opaque asset and revision identity, server-resolved owner/resource scope, registered classification/use, one accountable physical allocation, private storage locator, byte count, checksum, detected media type and lifecycle/processing metadata. A replacement MUST create a successor revision/object rather than overwrite prior bytes. Client-supplied paths, disks, owners, classifications and authorization facts MUST NOT control persistence.

#### Scenario: New asset is staged and finalized
- **WHEN** an authorized owner submits bytes under an approved policy and an operation identity
- **THEN** the system reserves bounded capacity, writes to a private opaque quarantine location, verifies successful persistence and byte identity, and binds metadata to exactly the resolved owner/resource as an immutable revision
- **AND** the receipt exposes opaque identifiers/state but no filesystem path

#### Scenario: Duplicate finalization replays the same request
- **WHEN** the same owner repeats the same operation identity and payload for an already-finalized operation
- **THEN** the system returns its original receipt without creating another revision, byte allocation or quota charge
- **AND** a changed payload or expected revision conflicts without silently overwriting the original

#### Scenario: Byte storage and database commit disagree
- **WHEN** storage write/readback fails, the DB commit fails, or reconciliation finds an unbound staged object
- **THEN** the asset is not represented as successfully finalized
- **AND** the system records/reconciles the orphan or missing-object condition and retains/release reservations according to verified physical bytes

### Requirement: Bounded streaming and safe processing
The system MUST process bytes using bounded streaming and registered server-side content policies, with independently bounded input/output bytes, item count, parser pages/pixels, time and concurrency. Derived views MUST identify their exact parent revision and processor/version, and MUST be separately allocated and reserved. Unsafe, timed-out, unavailable, skipped/oversize or indeterminate processing MUST remain quarantined/non-previewable and MUST NOT be treated as a clean result.

#### Scenario: Client claims a permitted MIME but bytes are unsafe
- **WHEN** the supplied extension or browser MIME claims an allowed format but server content detection/parser/policy rejects it
- **THEN** finalization is rejected or held in a non-previewable quarantine state
- **AND** the browser claim cannot override the owner-registered policy

#### Scenario: Scanner or parser is unavailable or exceeds a limit
- **WHEN** required processing times out, fails, is stale, skips content or exceeds an approved bound
- **THEN** the asset stays pending/failed and unavailable for preview/export
- **AND** the failure is visible to authorized owner operations without implying authenticity or evidence acceptance

#### Scenario: Preview is generated
- **WHEN** a supported asset passes applicable processing and preview generation
- **THEN** the derived object has its own immutable identity, checksum, bounded byte allocation, parent revision and processing provenance
- **AND** a view request rechecks fresh owner authorization and streams safe output without disclosing its storage path

### Requirement: Fresh owner-authorized reads
Every byte read, preview or download MUST resolve the opaque identifier through a fresh owner/domain authorization and resource-scope check before accessing bytes. Unregistered owners, unknown classifications, revoked access, mismatched owner/resource references and guessed IDs MUST fail closed. Storage MUST NOT treat possession of an identifier or global staff role as authorization.

#### Scenario: Foreign or forged asset identifier is requested
- **WHEN** an actor requests an asset outside their currently authorized owner/resource scope or a nonexistent/forged identifier
- **THEN** no content, filename, processing metadata or existence-sensitive cross-scope information is disclosed
- **AND** the failed request does not bypass the owner action or expand authority

### Requirement: Historical custody is separate from managed asset lifecycle
Historical preservation custody MUST use a storage-specific ledger and MUST NOT be represented as a managed family, ordinary revision, applicant evidence, catalog sample, or current domain reference. Registration MUST be exact-manifest-bounded, metadata-only, idempotent, and fail closed on unexpected locator/root, symlink/non-regular file, metadata drift, conflicting current link/revision/reservation/claim, or changed expected state. It MUST record runtime/root identity, exact locator, observed size/mtime, manifest and historical provenance references, named system custodian/allocation, explicit unresolved ownership/preservation-only state, approver/operator, operation identity and audit receipt. It MUST NOT read/hash object content or claim current content integrity from historical provenance hashes.

#### Scenario: Approved historical object enters custody
- **WHEN** an authorized isolated operation registers an exact manifest-listed object with matching metadata and no conflicting state
- **THEN** the storage-specific custody entry is created with unresolved ownership and preservation-only status
- **AND** no managed revision, applicant/sample relationship, owner reference, or content-integrity claim is created

#### Scenario: Registration is not exact or has changed
- **WHEN** a requested registration includes an unexpected path, mismatched runtime/root, non-regular file, symlink, changed metadata, conflicting reservation/reference, or stale expected state
- **THEN** the operation refuses without reading or altering file content
- **AND** inventory remains incomplete and growth remains blocked

#### Scenario: Synthetic upload acceptance is exercised
- **WHEN** isolated synthetic custody/accounting checks are complete and a newly generated synthetic image is submitted through the actual local HTTP requirement/draft/stage workflow with the real bounded scanner/processor
- **THEN** the observed result includes `status: available`, selected stage state, original and derivative allocations, and processing provenance
- **AND** no historical applicant bytes are copied into or read by the proof
- **AND** an HTTP success response without the required persisted workflow state does not satisfy acceptance

### Requirement: Custody authority, exact-set validation, and rollback-safe replay
Historical custody registration MUST be executable only through the trusted isolated local/testing operator boundary, or through the single dedicated production registration boundary after its conditional approval gates pass. Server-side configuration MUST pin the canonical exact manifest identity, approval identity, runtime scope, private disk/root and filesystem identity. Production authorization MUST be disabled by default and pin the exact operation, trusted distinct operator/approver, approval, quiescence, and expiry. Before any production custody access, the service MUST resolve the pinned `pgsql` connection, verify its actual driver and resolved database name, query PostgreSQL `current_database()`, and perform all registration reads/writes on that same connection instance under the pinned connection name; caller-controlled `DB_URL` or raw configuration labels MUST NOT bypass the check. Production preview, rollback and recovery MUST be refused. Caller-supplied approval strings, actor IDs, root/runtime labels, paths, or arbitrary manifests MUST NOT grant authority. Before any custody write, registration MUST validate the entire set, rejecting duplicate, omitted, extra or altered entries, symlinked path ancestors, metadata drift and conflicting state. Synthetic proof MUST use a separately authorized synthetic manifest and MUST NOT substitute a lookalike set for the historical manifest. Idempotent replay MAY return its immutable historical receipt but MUST NOT reactivate rolled-back custody, remove a rollback fence, or imply current validity. Any re-registration after rollback requires separately trusted approval and a fresh expected-state transition.

#### Scenario: Caller-supplied identity attempts to authorize registration
- **WHEN** a request supplies approval text, operator/actor ID, runtime/root label, path, or manifest not pinned in trusted configuration
- **THEN** registration is refused without creating entries or audit claims of authorization
- **AND** trusted local configuration remains the sole registration authority

#### Scenario: Registration manifest is incomplete, duplicated or expanded
- **WHEN** the requested registration omits, duplicates, alters or adds any entry relative to the trusted canonical manifest
- **THEN** the complete operation is refused before any custody row is committed
- **AND** validation does not read or hash object content

#### Scenario: Historical registration replays after rollback
- **WHEN** an exact prior registration is replayed after custody has been rolled back
- **THEN** at most its immutable historical receipt is returned
- **AND** custody remains rolled back/protected from implicit reactivation, with current coverage decided by fresh reconciliation

#### Scenario: Production registration connection resolves elsewhere
- **WHEN** production registration is requested with a different driver/database, `DB_URL` redirects the configured connection, PostgreSQL reports a different `current_database()`, or the approved connection instance changes
- **THEN** the service refuses with a typed failure before custody schema access or any write
- **AND** every registration read and write uses the same verified `pgsql` connection instance

#### Scenario: Production requests another custody action
- **WHEN** production requests preview, rollback, or recovery through the service or CLI
- **THEN** the operation is refused before database access
