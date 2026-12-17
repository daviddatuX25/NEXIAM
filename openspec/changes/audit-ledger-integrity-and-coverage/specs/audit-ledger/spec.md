## ADDED Requirements

### Requirement: Explicit canonical event contract
The system SHALL append new-epoch events using a catalog-validated versioned envelope containing stream/epoch, event ID and sequence, occurred-at and recorded-at UTC timestamps, actor kind/identity and effective authorization context, scope, subject references, execution/correlation references, outcome, required reason, minimized facts, predecessor digest and key/canonicalization versions. Server-owned facts SHALL establish identity/scope; missing context SHALL NOT default to a system actor or global scope. Exact canonical bytes SHALL be preserved and agree with queryable envelope columns.

#### Scenario: Human command supplies explicit context
- **WHEN** an authorized staff command records a required event
- **THEN** the event identifies the staff principal, effective capability, institution and target, command execution and outcome without accepting actor/scope overrides from browser or provider fields.

#### Scenario: Missing or unsafe event data
- **WHEN** a caller omits required scope/actor facts or supplies unsupported types, excessive payload size or catalog-forbidden secrets
- **THEN** append fails and the owning critical mutation is not committed; no generic system/global event is substituted.

#### Scenario: Canonical representation is stable
- **WHEN** semantically identical supported map values arrive in different insertion orders or processes
- **THEN** canonical bytes agree, list ordering and scalar types remain meaningful, and both timestamps and all envelope versions are authenticated.

### Requirement: Transactional serialized append
The system SHALL serialize each institution/epoch stream through its unique locked chain head, with an explicitly allowlisted global stream for true system-global events. Event insertion, unique contiguous sequence and head advancement SHALL commit or roll back with the required domain transaction, command receipt and durable outbox. Random event IDs SHALL NOT determine predecessors.

#### Scenario: Concurrent append to one stream
- **WHEN** multiple PostgreSQL processes append to the same existing stream concurrently
- **THEN** committed events have exactly one contiguous sequence and predecessor chain with no branches, missing committed positions or lost head updates.

#### Scenario: Concurrent first append
- **WHEN** two processes attempt first-use creation/append for the same new stream
- **THEN** unique initialization produces one genesis/head and both successful appends serialize without separate roots.

#### Scenario: Owner rollback or append failure
- **WHEN** event insertion, head advancement, command receipt or required domain persistence fails
- **THEN** none of that owner transaction's domain mutations, event, receipt/outbox or head advance becomes committed.

#### Scenario: Distinct institutions
- **WHEN** independent institutions append events
- **THEN** their stream identities and predecessor links remain separate and neither institution gains visibility through the other's stream.

### Requirement: Authenticated append-only storage
The system SHALL authenticate canonical events using audit-specific versioned HMAC-SHA-256 keys and SHALL enforce append-only committed event storage through non-owner non-superuser runtime database privileges and database/model protections. Ordinary app, queue and scheduler identities SHALL NOT update, delete, truncate or cascade-delete events, immutable target/legacy associations or acknowledged checkpoints. Key material SHALL NOT be persisted in audit rows or exposed in user-visible outputs.

#### Scenario: Ordinary runtime attempts history modification
- **WHEN** an actual runtime database identity attempts SQL update, delete, truncate or DDL against protected audit history
- **THEN** the database denies it regardless of Eloquent model guards and committed evidence remains unchanged.

#### Scenario: Timestamp or query-column alteration
- **WHEN** privileged tamper fixtures change a covered timestamp, actor, scope, target, payload or queryable column without a valid corresponding canonical authenticated event
- **THEN** verification reports the affected stream/range as failed instead of accepting the stored hash string.

### Requirement: Non-destructive historical cutover
The system SHALL preserve existing event IDs, stored payloads and hashes unchanged, document their known topology/timestamp/authentication limits, and begin a separately identified epoch bound to a preserved historical manifest. Deterministic legacy scope/target associations SHALL be append-only and provenance-bearing; unresolved scope SHALL remain restricted. Cutover SHALL prevent old and new writers from appending concurrently.

#### Scenario: Branched historical history is retained
- **WHEN** the new epoch is activated after baseline capture
- **THEN** historical row identities and digests match the captured manifest, historical events remain labelled legacy-unverified, and no fabricated historical sequence or valid-chain claim is introduced.

#### Scenario: Scope cannot be established
- **WHEN** a historical event lacks institution scope and a trustworthy deterministic association
- **THEN** ordinary institution/office queries cannot discover the row, its metadata or count merely because its original scope is null.

#### Scenario: Rollback after new events exist
- **WHEN** activation recovery is required after a new-epoch event commits
- **THEN** affected writers stop and recovery preserves/reconciles committed domain and audit history; the obsolete writer is not resumed over that history and no new epoch evidence is dropped to simulate rollback.
