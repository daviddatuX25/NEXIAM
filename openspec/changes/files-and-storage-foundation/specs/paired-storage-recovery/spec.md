## ADDED Requirements

### Requirement: Paired database and byte recovery evidence
Recovery status MUST report database backup, file/object backup, key recovery readiness, inventory manifest/checksum reconciliation, and last verified paired restore as separate observed facts with timestamps and unknown/failed/healthy state. It MUST NOT report healthy paired recovery based on a database dump, persistent volume or unverified file copy alone. Backup objects remain outside ordinary office inventory deletion and cleanup.

#### Scenario: Database dump succeeds without a file backup
- **WHEN** the database backup is available but a compatible file backup or object manifest is missing
- **THEN** database backup is shown independently as available
- **AND** paired recovery is not shown healthy

#### Scenario: Restore finds a missing or corrupt object
- **WHEN** paired restore finds a missing byte object, checksum mismatch, absent required historical key, or owner-reference mismatch
- **THEN** the affected asset is explicitly marked unavailable/quarantined and the restore records a recoverable failure
- **AND** the system never synthesizes a healthy asset receipt or silently discards the discrepancy

#### Scenario: Restore reconciliation includes lifecycle decisions
- **WHEN** a paired restore is verified
- **THEN** it reconciles object manifests with DB owners/references, active pins, current holds and applicable post-backup deletion receipts
- **AND** reports only the exact restore evidence actually exercised

### Requirement: Key recovery and rotation are explicit gates
Any encrypted family MUST identify its encryption/key version and approved recovery custodian/procedure before a paired restore can claim its bytes recoverable. Rotating application keys MUST NOT silently make historical assets unreadable. This requirement does not assert encryption-at-rest for filesystems that do not implement it.

#### Scenario: APP_KEY-dependent OMR object is in recovery scope
- **WHEN** restore or migration includes an OMR asset protected by the specialized application-key-derived `SensitiveAssetStore`
- **THEN** the corresponding historical key/version and approved recovery path are required before it is reported recoverable
- **AND** its encryption scheme is not silently replaced by the general asset lifecycle

### Requirement: Preservation custody is recovered as paired metadata, never inferred integrity
Paired backup and restore MUST include the custody ledger and exact disposition manifest together with the corresponding file objects. Restore MUST reconcile runtime/root identity, locators, regular-file status and recorded metadata; missing, changed, conflicting, or unmanifested objects remain blocked and prevent complete coverage/growth. Restoring custody metadata alone MUST NOT establish that corresponding bytes exist or are intact. Historical hashes are provenance evidence only and MUST NOT be described as freshly verified without an independently authorized content-integrity read. Paired restore MUST preserve custody audit/idempotency history and MUST NOT recreate applicant/sample relationships.

#### Scenario: Paired recovery restores exact custody
- **WHEN** a disposable paired restore contains the ledger, matching disposition manifest, exact files and matching recorded metadata
- **THEN** it accounts custody bytes once in the application/system pool with ownership still unresolved
- **AND** it preserves audit history and does not create ordinary owner references or revisions

#### Scenario: Custody file or manifest is absent or changed at restore
- **WHEN** restore finds missing custody metadata, absent/mismatched bytes, changed metadata, or an unmanifested physical object
- **THEN** custody recovery remains failed/unknown and inventory coverage is blocked
- **AND** no healthy receipt or complete inventory is synthesized from metadata alone

### Requirement: Cross-runtime custody recovery requires explicit source-target binding
When paired recovery moves a custody ledger and files to a different runtime/root/filesystem identity, the restore MUST preserve the recorded source identity/provenance and MUST remain blocked unless trusted configuration supplies an explicit authorized source→target recovery binding. Recovery MUST NOT silently rewrite custody identity to whatever runtime/root mounts restored files. Without the binding, mismatches remain blocked and cannot be reported as complete inventory or healthy custody. This requirement is custody-specific and does not authorize implementation of broad recovery tooling.

#### Scenario: Paired restore targets a different runtime
- **WHEN** restored custody source runtime/root differs from the target runtime/root
- **THEN** recovery remains blocked unless an explicit trusted authorized source→target binding is present
- **AND** the original source identity/provenance is retained rather than rewritten from target configuration

#### Scenario: No source-target binding exists
- **WHEN** custody is restored to a different runtime/root without the approved binding
- **THEN** custody remains unavailable/blocked and inventory cannot be complete
- **AND** no automatic identity rewrite or healthy receipt is created
