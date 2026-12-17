## ADDED Requirements

### Requirement: Separate measured capacity and logical ceilings
The system MUST display measured physical capacity/headroom, physical safety reserve, application ceiling, office budgets, committed bytes, active reservations, measurement time/source and inventory coverage as distinct values. Unknown measurements or unknown inventory MUST NOT be represented as zero or as an available quota percentage. Configured limits MUST NOT resize the host filesystem or Docker volume.

#### Scenario: Capacity summary has unknown denominator
- **WHEN** the physical capacity measurement is missing, stale or failed
- **THEN** the projection identifies the measurement as unknown/stale with its observation time
- **AND** it does not display a misleading percentage or permit growth based on assumed headroom

#### Scenario: Authorized summary-only actor views capacity
- **WHEN** an actor has only the applicable aggregate-summary grant
- **THEN** the actor can view the allowed institution/office aggregate projection
- **AND** cannot infer confidential filenames, contents, owner records, configure budgets or execute file operations from summary access

### Requirement: Atomic capacity reservation and reconciliation
Before writing originals, quarantine objects, previews, temporary processing output or export bundles, the system MUST reserve bounded worst-case bytes/count atomically against every applicable application/office/resource budget and measured physical safety floor. Concurrent reservations MUST NOT spend the same remaining capacity. Every producer, finalizer, cancellation/expiry transition and sweeper MUST coordinate on one durable reservation state with a monotonically increasing generation or equivalent fencing token. A producer MUST prove its reservation is current before each write/finalize side effect; terminal transitions MUST fence late producers before releasing capacity. Finalization reconciles actual persisted bytes; committed bytes remain charged until successful physical destruction is reconciled. Present or uncertain bytes remain charged/reserved until a reconciler proves their absence or binds them to a committed allocation.

#### Scenario: Concurrent uploads compete for remaining capacity
- **WHEN** concurrent authorized operations each request a reservation that would exceed a shared logical ceiling or physical safety floor together
- **THEN** at most the operations that fit atomically obtain reservations
- **AND** a refused operation receives a typed capacity refusal without a partial authoritative asset

#### Scenario: Reservation expires while a producer is writing
- **WHEN** expiry/cancellation races an active upload, processor or export producer
- **THEN** the shared state transition fences the producer before releasing its reservation, and late writes/finalization cannot become authoritative
- **AND** any present or uncertain object remains charged/reserved until reconciled and safely bound or proven absent

#### Scenario: A fenced producer writes late
- **WHEN** a worker resumes after its reservation generation has expired, been cancelled or superseded
- **THEN** its generation check prevents commit/finalization and it cannot consume capacity reassigned to another operation
- **AND** any bytes it did write remain accounted until the sweeper verifies and removes or rebinds them

#### Scenario: Derivative or export consumes additional storage
- **WHEN** a preview, processing temporary or export bundle may consume managed storage
- **THEN** its bounded output capacity is reserved before materialization and charged to one accountable allocation
- **AND** a failed/cancelled operation releases only bytes proven absent after fencing the producer and reconciling storage

#### Scenario: Ceiling is lowered below used plus reserved bytes
- **WHEN** an authorized administrator lowers a ceiling below currently committed and reserved usage
- **THEN** the scope enters an explicit over-budget state and blocks new growth
- **AND** existing assets are not erased and authorized read, correction, recovery and safe cleanup continue

### Requirement: Single physical allocation and audited configuration
Each physical object MUST be counted once to one accountable owner/office or an explicitly approved shared/system pool, regardless of the number of logical domain references. Quota configuration MUST use fresh scope authorization, optimistic expected-version checks, and an audit receipt; office staff MUST NOT increase their own limits absent an explicit applicable grant.

#### Scenario: Shared object has multiple domain references
- **WHEN** several authorized records refer to the same physical object/revision
- **THEN** inventory shows the logical references separately while charging physical bytes exactly once
- **AND** one reference cannot cause deletion while another owner reference/pin remains

#### Scenario: Stale quota edit is submitted
- **WHEN** two administrators edit a quota from the same expected version
- **THEN** only a current-version edit succeeds; stale edits conflict and do not silently overwrite the newer ceiling

### Requirement: Preservation custody is charged once and blocks unsafe growth
Historical preservation-custody entries MUST be accounted separately from managed asset revisions and MUST NOT create applicant/sample ownership. An exact valid entry MUST contribute its observed bytes once to application usage and the approved system allocation, never an office quota. Missing, changed, conflicting, reserved, or otherwise invalid custody and any unmatched physical object MUST invalidate complete inventory coverage and block growth. Custody registration and reconciliation MUST use existing serialization/capacity boundaries; no manual complete-inventory override is permitted.

#### Scenario: Exact custody entry is reconciled
- **WHEN** the expected historical object exists at its exact locator with matching runtime/root and recorded metadata, and has no conflicting registration/reference/reservation
- **THEN** reconciliation accounts its observed bytes once in application/system-pool usage
- **AND** does not create an applicant or sample allocation, revision, or reference

#### Scenario: Custody operation is replayed
- **WHEN** the same approved custody registration operation is replayed with the same exact manifest and expected state
- **THEN** the original audit receipt is returned without creating another entry or capacity charge
- **AND** a changed manifest, locator, metadata, or expected state conflicts without changing custody

#### Scenario: Custody object is missing, changed, or conflicts
- **WHEN** an expected custody object is missing, its recorded metadata differs, or a competing managed reference/reservation/claim exists
- **THEN** custody reconciliation is incomplete/blocked and the discrepancy is reported
- **AND** new reservations/growth are refused without silently dropping the recorded charge or declaring inventory complete

#### Scenario: Additional unknown bytes coexist with custody
- **WHEN** a physical object is present that is not an exact approved custody entry or other registered allocation
- **THEN** it remains an explicit unknown coverage gap
- **AND** valid custody accounting does not mask the unknown object or permit growth

### Requirement: Fresh custody validation gates every growth decision
Every new reservation or other storage-growth decision MUST stat-validate each active custody entry against trusted current runtime/root/filesystem identity, exact locator, presence, regular-file/no-symlink status, observed size/mtime and managed conflicts, regardless of whether ordinary inventory remains within its freshness window. A cached complete inventory MUST NOT conceal missing, changed, rolled-back, conflicting or wrong-runtime custody. Invalid custody MUST block growth without silently dropping its recorded charge. The custody charge MUST be included in both application usage projections and reservation enforcement; the system-pool amount is a breakdown of the application charge, not an additional charge, and custody MUST NOT affect Registrar office usage. If required custody schema is unavailable, ordinary reads remain unaffected, registration refuses clearly, and growth requiring custody accounting returns a typed unavailable/refusal rather than an uncaught database error; the unknown-object gate remains effective.

#### Scenario: Custody drifts immediately after reconciliation
- **WHEN** a custody object is missing, changed in size/mtime, has a symlink/nonregular path, conflicts with managed state, has rolled back, or runtime/root identity differs after successful reconciliation but before inventory TTL expires
- **THEN** the next new reservation revalidates custody and refuses growth with incomplete/blocked coverage
- **AND** it does not trust cached completeness, release recorded custody charge, or expose the object

#### Scenario: Custody consumes the application ceiling
- **WHEN** ordinary allocations plus custody reach the application ceiling
- **THEN** the next reservation is refused by reservation-time enforcement as well as reflected in capacity summary
- **AND** the system-pool figure is only a breakdown and Registrar usage/ceiling is unchanged

#### Scenario: Custody schema is unavailable to older code
- **WHEN** a new reservation requires custody accounting but the schema is absent
- **THEN** growth returns a typed unavailable/refusal before attempting a missing-table query
- **AND** ordinary reads remain available and unexplained physical objects remain unknown rather than accounted
