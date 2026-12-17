## ADDED Requirements

### Requirement: Bounded verifiable threat model
The system SHALL verify canonical bytes against query columns and authenticate covered stream/epoch/sequence/timestamps/actor/scope/subjects/facts, predecessor continuity, genesis and trusted checkpoint/head boundaries. Assurance SHALL be limited to the declared attacker/key/checkpoint model and SHALL distinguish historical limitations from detected new-epoch corruption. Verification SHALL NOT repair evidence in place.

#### Scenario: Covered history is changed
- **WHEN** privileged test fixtures modify, insert, reorder, branch or delete covered events including an end-of-stream tail
- **THEN** verification detects the covered inconsistency using trusted boundaries and records the failing range without rewriting history.

#### Scenario: Attacker controls all trust roots
- **WHEN** the deployment cannot establish independent key/checkpoint/verifier custody against its declared threat model
- **THEN** the system reports the assurance hold and does not claim protection against that attacker or pilot-ready SEC-G5 completion.

### Requirement: Independent idempotent checkpoints
The system SHALL publish sequence/digest/epoch/key-version manifests to an independently controlled append-only off-database-host checkpoint destination with authenticated acknowledgements. Durable publishing work SHALL be committed with local evidence; publication SHALL be idempotent and external failure SHALL NOT undo committed domain history. Cadence, freshness thresholds, alert owner and destination SHALL be approved before activation.

#### Scenario: Checkpoint publishing is unavailable
- **WHEN** the external destination or signer is unavailable after events commit
- **THEN** publishing retries preserve the same checkpoint identity, health becomes pending/degraded under approved thresholds, an operational incident is visible and no committed event is rolled back or rehashed.

### Requirement: Key rotation and historical verification
The system SHALL use audit-specific versioned keys under approved custody, record authenticated rotation boundaries and retain authorized historical verification material for its approved lifecycle. Runtime keys, independent signer authority and maintenance credentials SHALL not be treated as one undifferentiated application secret. Unavailable historical keys SHALL produce an explicit unverifiable state rather than a false pass.

#### Scenario: Key rotates between committed events
- **WHEN** an authorized rotation changes the active key version
- **THEN** events on both sides remain verifiable with their declared versions, sequence continuity/checkpoints remain intact and old events are not rehashed.

### Requirement: Recoverable verification health
The system SHALL expose durable range-specific verifier/checkpoint outcomes and independent redacted operational incidents when ledger recording itself is unavailable. Scheduler/worker execution SHALL be bounded and idempotent across replicas. Restored backups SHALL be reconciled against independent checkpoints, separately preserved committed boundaries/recovery logs and approved recovery objectives before protected writes resume. Agreement with the last checkpoint SHALL NOT imply recovery of a subsequently committed uncheckpointed suffix.

#### Scenario: Restore omits committed events
- **WHEN** a restored database is behind or inconsistent with an acknowledged independent checkpoint
- **THEN** verification blocks healthy activation, identifies the missing boundary and requires reconciliation instead of accepting the shorter local chain.

#### Scenario: Restore loses an uncheckpointed suffix
- **WHEN** checkpoint 100 is acknowledged, a backup contains events through 105, events 106–110 subsequently commit before another checkpoint, and that backup is restored
- **THEN** recovery reconciles the missing committed suffix using separately preserved boundary/recovery evidence; if its complete boundary cannot be established, activation remains held with unresolved-loss status rather than accepting checkpoint agreement as full recovery.

### Requirement: Bounded query and workload qualification
The system SHALL index supported scope/ordering/subject queries, use stable bounded pagination/export iteration, batch actor loading and SQL-bound presence rows before mapping/decryption. Search SHALL NOT fall back to full unredacted payload scanning. Activation SHALL require measured query plans, hot-stream concurrency, memory and latency evidence on documented synthetic PostgreSQL workloads and agreed budgets.

#### Scenario: Large historical event and presence sets
- **WHEN** a scoped default page or presence tab is requested against the documented qualification dataset
- **THEN** returned-row mapping/decryption remains bounded by page limits, scope/ordering plans use intended indexes and measurements satisfy the agreed reference-environment budgets without full-history PHP materialization.

### Requirement: Hold-aware audit retention and archive integrity
The system SHALL evaluate audit evidence, target/legacy indexes, exports, backups and key/checkpoint material under approved lifecycle/data-class policy and active retention holds. Before institutional approval it SHALL preserve evidence and permit only non-destructive evaluation. A covering active hold SHALL forbid archival, purge and destruction. Maintenance SHALL recheck hold/policy coverage at execution under the existing retention controller's concurrency contract. Sealed archive segments SHALL retain authorized retrieval, immutable manifests and restore verification. Ordinary runtime identities SHALL NOT perform destructive retention or create sequence holes.

#### Scenario: Active retention hold or unapproved lifecycle
- **WHEN** evaluation finds an active hold or lacks an approved destructive policy
- **THEN** no held evidence is archived, purged or destroyed, no unapproved evidence/key/archive destruction occurs, and the evaluation outcome is attributable and inspectable.

#### Scenario: Hold is placed after evaluation
- **WHEN** an archive/purge plan was evaluated as eligible but a covering hold is placed before maintenance execution
- **THEN** execution-time rechecking blocks the move/destruction before it occurs, regardless of the earlier approved dry-run plan.

#### Scenario: Hold is released
- **WHEN** an authorized actor releases a hold
- **THEN** release is audited but no data is automatically deleted; a separately authorized subsequent evaluation is required.

#### Scenario: Approved archive is restored
- **WHEN** a sealed audit segment is archived and later restored under an approved procedure
- **THEN** event identity/canonical bytes, sequence range, keys/checkpoints and manifest checks agree, access remains scoped, and archive state does not masquerade as missing or freshly rewritten history.
