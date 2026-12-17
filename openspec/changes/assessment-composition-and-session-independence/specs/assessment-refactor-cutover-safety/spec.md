## ADDED Requirements

### Requirement: Protected client data and scoped development disposition
Schema changes MUST preserve real client Test Setup/scoring rules, seeded conversion data, supplied source/recovery/geometry and every retained evidence/result/material identity. New conditional relationships MUST enforce exact ownership and applicable completeness rather than blanket nullable pins or disabled integrity. Because this is not production, compatibility solely for explicitly disposable development Kit records is not required; exact owned rows and their dependent closure MUST first be inventoried as protected, disposable or unresolved. No blanket shared reset/reseed, destructive down migration, automatic historical classification/restamping or unrelated deletion is authorized.

#### Scenario: Retained paper and direct-manual records
- **WHEN** new callers and storage changes are deployed while old records remain outside an explicitly approved disposable closure
- **THEN** their original identity/meaning and protected bytes remain unchanged and no migration manufactures Kit correspondence or acceptance for them

#### Scenario: Dispose development Kit data without touching client definitions
- **WHEN** an explicitly authorized row-level development Kit/dependency closure has passed an isolated preservation rehearsal
- **THEN** only that closure may be removed, no protected Setup/conversion/source/material/evidence parent or child is deleted, and unresolved references block their dependent cleanup rather than justify a broad purge

### Requirement: Complete caller cutover with explicit disposition
Every affected producer/consumer MUST be inventoried as changed, intentionally unchanged with reason, or blocked. Replacement commands, projections, imports/resume, jobs, seeds and assistant preflight/execution MUST switch coherently before exposure. Obsolete new-work component activation, sheet-map/positional inference, stale aliases and alternate eligibility calculations MUST be removed after the replacement works; historical readers MUST NOT become new-work fallbacks.

#### Scenario: Forgotten indirect caller
- **WHEN** an import, assistant proposal, queued job or seed still selects legacy material authority after the new path is ready
- **THEN** release remains blocked until it is migrated or explicitly fenced with an attributable disposition, not hidden behind a permissive alias

### Requirement: Changed mutations are atomic and concurrency safe
Changed commands MUST freshly authorize under GF-21 against persisted scope, validate expected revisions, use actor-scoped exact-payload replay and deterministic compatible locks, and commit required audit/outbox state atomically. Heavy recognition/rendering/inspection MUST remain outside long-held database locks. Lock ordering MUST include nested actions, receipts, FK/trigger edges and existing scoring finalization; a new generic lock/audit framework is not required by this refactor.

#### Scenario: Audit failure or duplicate command
- **WHEN** a changed seal/bind/publish/input command fails its required audit or is retried after a lost response
- **THEN** failure leaves no partial usable state and exact authorized replay returns the original result without duplicate allocation, administration, receipt or score

#### Scenario: Binding races with use or revocation
- **WHEN** binding replacement races with issuance/capture/scoring or revocation
- **THEN** only a valid serial outcome commits and no command mixes old/new material or evidence vectors

### Requirement: Behavioral tests replace coupled conveniences
Affected tests MUST use the highest practical existing command/query/HTTP seam and assert consumer-visible invariants. Session-only tests MUST NOT require OMR materials or advanced settings by default. Scoring-only, paper composition and actual acceptance fixtures MUST be distinct. Acceptance-path tests MUST produce complete evidence through the real actions using independent synthetic truth; directly inserted passed rows MUST NOT stand in for acceptance proof. Meaningful authorization, lifecycle, source, raw/conversion/finalization and history protections MUST be preserved while obsolete wording/wiring/ownership assertions are retired under repository test policy.

#### Scenario: Physical fixture failure does not weaken validation
- **WHEN** a paper test fixture lacks complete selected-version physical identity
- **THEN** its fixture is corrected or removed from unrelated tests; the projector/compiler identity check is not disabled to make the suite green

#### Scenario: Ordinary fixture leaves advanced features dormant
- **WHEN** an ordinary session/scoring fixture is created
- **THEN** it does not globally enable seating/multi-Set or construct fake acceptance; separate explicit advanced cases preserve dormant/historical behavior

### Requirement: Honest developer data and bounded release evidence
Developer preparation MUST leave useful clickable supported scenarios with attributable synthetic provenance and documented existing staff/applicant access, safe recreate commands and starting state. No seeder or test receipt MUST assert official keys/norms, genuine physical qualification or institutional readiness without real evidence. Verification reports MUST separate source findings, observed tests/browser runs and external holds.

#### Scenario: Software demo without genuine institutional evidence
- **WHEN** a synthetic software journey is prepared
- **THEN** it stays clearly nonofficial and isolated, does not modify protected institutional material or release synthetic institutional results, and missing external evidence remains an explicit hold

### Requirement: Deployment and rollback are evidence preserving
The coordinated cutover MUST close affected new-work ingress, inventory affected queued commands, apply reviewed additive/prospective migrations in dependency order, switch all dependent callers and verify before reopening. It MUST NOT promise historical queue rescue, reset shared data or execute destructive down migrations. Rollback MUST stop affected new work and retain committed data/evidence; old code is eligible only if its interpretation of new data is proven safe, otherwise use forward repair.

#### Scenario: Queued old-format work at cutover
- **WHEN** an affected queued command uses obsolete assumptions
- **THEN** it is explicitly completed before closure or held/rejected under the reviewed deployment disposition; it cannot silently resume through a compatibility fallback

#### Scenario: Acceptance gate fails after migration
- **WHEN** the new caller cutover fails an acceptance gate
- **THEN** affected ingress remains closed, prior evidence/history remains readable and no destructive rollback erases committed versions or results

### Requirement: Bounded orchestration and truthful completion
Implementation MUST follow the five-cut task graph and named existing design interfaces. A bounded delivery MUST identify exact owned files, dependencies, input/output contract, meaningful acceptance check and separate implemented/observed/unverified/blocker/next reports. Parent integration MUST own shared schema/routes/contracts and serialize verification; child implementation jobs MUST NOT compete with tests/builds/formatters. A repeated failure after a claimed correction MUST trigger actual producer/consumer inspection rather than more blind fixture edits. Regrouping tasks or finishing planning MUST NOT mark unverified behavior complete.

#### Scenario: Junior resumes from an old migration-first prompt
- **WHEN** a fresh agent finds an old instruction to repair migration 150610 or continue superseded tasks 3–10
- **THEN** it starts at current task 11.1, reconciles actual source/schema/data disposition with the approved thin-Kit design, and only executes a migration or retry required by that concrete decision

#### Scenario: Agent reports edits finished without execution
- **WHEN** an implementation owner delivers source changes without an observed acceptance result
- **THEN** the task remains unchecked, parent runs the smallest affected seam after writers freeze, and source findings are not advertised as runtime proof
