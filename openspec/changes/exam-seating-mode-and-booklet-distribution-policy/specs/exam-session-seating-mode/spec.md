## ADDED Requirements

### Requirement: Draft seating mode SHALL be explicit and default simple
Ordinary Exam Sessions SHALL own `seating_mode` with values `simple_capacity` or `assigned_seating`. New sessions SHALL default simple. Simple-mode saves SHALL require a null arrangement reference. Assigned mode SHALL require institution availability for new selections; publication SHALL require an explicit active compatible arrangement. The existing list/create/edit journey SHALL remain. With availability off, ordinary forms SHALL omit advanced controls; with availability on, the arrangement selector/preview SHALL appear only after explicit per-session opt-in. Incomplete assigned drafts SHALL have an actionable publication blocker, not fabricated configuration.

#### Scenario: Availability on does not preselect assigned seating
- **WHEN** staff opens a new session form while seating availability is enabled and the selected room has a default arrangement
- **THEN** the session SHALL start simple, show no arrangement preview and use the room's headcount capacity until staff explicitly enables assigned seating.

#### Scenario: Staff opts into physical seats
- **WHEN** staff explicitly selects assigned seating while availability is on
- **THEN** the form SHALL reveal only eligible room arrangements and suggest the compatible room default without overriding a saved explicit selection.

#### Scenario: Contradictory simple save
- **WHEN** a direct request submits simple mode with a non-null arrangement reference
- **THEN** validation SHALL reject it without silently using or discarding the contradictory arrangement.

#### Scenario: Explicit draft conversion
- **WHEN** staff confirms switching an assigned draft to simple with the current version
- **THEN** the session SHALL save simple mode and clear its draft arrangement reference atomically while preserving the reusable arrangement and historical snapshots.

#### Scenario: Retained disabled advanced selection
- **WHEN** an assigned draft is edited after institution availability is disabled
- **THEN** unrelated compatible edits SHALL preserve its exact existing selection, the interactive preview/new selection SHALL be absent, and publication SHALL remain blocked until re-enable or explicit conversion.

### Requirement: Simple publication SHALL pin room capacity and the selected Booklet Set A
Simple-capacity publication SHALL require an active exam room, legal schedule, eligible roster, usable finalized Booklet/Answer Sheet and finalized Set A belonging to that Booklet. It SHALL freeze room capacity and create exactly that many deterministic internal material slots through the existing allocation tables. Every slot SHALL use that exact Set A. It SHALL NOT inherit a room arrangement, create synthetic reusable layouts, expose logical slots as physical seating, automatically cycle alternate Sets or substitute another key for missing A.

#### Scenario: Smaller room default cannot truncate simple capacity
- **WHEN** a simple session's room holds 50 applicants, its default arrangement has 20 desks and its valid roster has 30 applicants
- **THEN** publication SHALL create a 50-slot A-only internal manifest and valid exclusive allocations for the 30 applicants without a physical seating map.

#### Scenario: Missing A cannot fall back to B
- **WHEN** a simple session's Booklet lacks finalized Set A but contains another finalized Set
- **THEN** preflight and locked publication SHALL fail with a missing-A reason and no status, snapshot, allocation, publication audit or notification writes.

#### Scenario: Multi-Set Booklet does not imply multi-Set use
- **WHEN** a simple session uses a finalized Booklet containing complete A–D
- **THEN** the session SHALL freeze only A as required, pin A for every slot and offer no multi-Set distribution controls.

### Requirement: Assigned publication SHALL freeze physical desks and validate exact required keys
Assigned-seating publication SHALL require seating availability, an active applicable capacity-compatible arrangement and a roster fitting its desk count. It SHALL freeze mode, capacity, arrangement revision/geometry/pattern and exact ordered desk/Set mappings. Every pattern-required Set SHALL exist finalized on the selected Booklet. New publication requiring B–D SHALL also require alternate-Set institution availability. A uniform A-only physical arrangement SHALL remain valid with a one-key Booklet. Immutable submission/OMR pins SHALL remain authoritative.

#### Scenario: A-only physical arrangement succeeds
- **WHEN** an assigned session uses an eligible uniform-A arrangement and an A-only usable Booklet while seating availability is on
- **THEN** publication SHALL freeze physical desks using A without requiring alternate availability or B–D keys.

#### Scenario: Pattern requiring unavailable B fails
- **WHEN** an assigned arrangement requires A/B but the Booklet has only A or institution alternate availability is off
- **THEN** preflight and publication SHALL fail with the exact key/availability reason and no partial writes.

#### Scenario: Spatial order and keys are frozen
- **WHEN** an assigned session is published and room defaults, arrangement names/dimensions or institution settings later change
- **THEN** operational seat order, required codes, material hashes and submission-frozen key selection SHALL remain unchanged.

### Requirement: Publication concurrency SHALL preserve one atomic interpretation
Preflight SHALL be a pure read and produce a versioned fingerprint of mode, effective capacity, relevant policy revision, roster and immutable material identities. Publication SHALL revalidate under the existing cycle exam planning mutex and consistent policy/domain locks. Confirmed receipts already committed SHALL replay their original results; stale unconfirmed proposals SHALL fail instead of changing meaning. Failed checks SHALL roll back all publication writes and after-commit intents.

#### Scenario: Policy changes between preview and publish
- **WHEN** an advanced publication preview is prepared and availability/revision changes before final execution
- **THEN** execution SHALL reject stale evidence or disabled availability without publishing mixed state.

#### Scenario: Toggle races final publication
- **WHEN** toggle-off and advanced publication execute concurrently
- **THEN** either publication SHALL commit first and remain a valid historical advanced session or toggle-off SHALL commit first and publication SHALL fail, with no deadlock-dependent partial artifact.

#### Scenario: Committed confirmation replay
- **WHEN** a previously committed publication receipt is retried after settings change
- **THEN** the original safe result SHALL replay without creating another snapshot or changing original pins.

### Requirement: Published capacity SHALL govern later assignments and accommodation
Published assignment/reservation/accommodation capacity SHALL use the frozen manifest and its unoccupied allocations, not current room capacity or global flags. Existing eligibility, same-cycle, active-assignment uniqueness, booking and duty guards SHALL remain unchanged. Spatial relocation SHALL be exposed only for assigned mode, with existing reason/lifecycle/submission-frozen protections.

#### Scenario: Room grows after publication
- **WHEN** a published exam has 20 frozen slots and its room is later changed to capacity 50
- **THEN** the 21st reservation/assignment/accommodation SHALL fail without allocation or partial reassignment even though the current room has spare nominal capacity.

#### Scenario: Room shrinks after publication
- **WHEN** a published exam has valid frozen capacity and the room's configuration later changes
- **THEN** existing allocations SHALL not be removed or relabelled by that configuration edit and any genuine physical relocation SHALL follow the existing explicit operational policy.

### Requirement: Historical interpretation SHALL be evidence based and recoverable
All existing snapshot revisions SHALL retain hashes, material/Set/seat identities, allocation/submission pins and times. Classification SHALL use attributable retained provenance, never current flags/defaults/name prefixes or uniform geometry alone. Complete frozen manifests SHALL supply historical capacity and required codes. Unknown interpretation SHALL remain explicit, with bounded management-only attributable resolution of previously null metadata and no general snapshot editing. Current operational sessions SHALL be resolved before projection cutover; direct-assessment cohorts SHALL remain not-applicable rather than receiving fabricated seating snapshots.

#### Scenario: Ambiguous renamed legacy layout
- **WHEN** a historical session has a uniform layout or a generated-looking name but no verified mode provenance
- **THEN** classification SHALL report it unresolved, retain valid frozen-key scoring, and neither invent a physical map nor label it simple based on its name.

#### Scenario: Attributable classification preserves material truth
- **WHEN** authorized management supplies verified references and a reason to resolve previously unknown snapshot interpretation
- **THEN** only unknown interpretation metadata SHALL be filled atomically with audit evidence and all old material hashes/keys/seats/pins SHALL be identical before and after.

#### Scenario: Direct assessment remains outside room seating
- **WHEN** a completed direct-assessment cohort has no normal room/material publication
- **THEN** migration and projection SHALL preserve its assessment purpose and show no assigned-seating or distribution controls without creating a snapshot.

### Requirement: Session creation SHALL suggest an unused editable numbered code

Authorized exam and Release Day Create surfaces SHALL suggest the next numbered code independently for each offered academic year and domain. Exam suggestions SHALL use `Batch-`; Release Day suggestions SHALL use `Release-`. The positive numeric suffix SHALL exceed the highest retained matching suffix, with at least two digits and `01` for an empty sequence. Cancelled and practice records SHALL remain occupied; unrelated custom codes SHALL not advance the sequence. Suggestions SHALL be read-only, disclose only offered-cycle suggestions, and SHALL NOT reserve names or replace existing save-time uniqueness validation.

#### Scenario: Retained names and independent sequences
- **GIVEN** the selected year's retained exam codes include `Batch-01` and `Batch-03`, including cancelled or practice records
- **WHEN** an authorized scheduler opens exam Create
- **THEN** it SHALL suggest `Batch-04`, not fill the gap or repeat `Batch-01`
- **AND** another year and Release Day SHALL retain independent sequences, with `99` advancing to `100`.

#### Scenario: Manual naming remains authoritative
- **GIVEN** the scheduler has not edited the suggested Session code
- **WHEN** the selected academic year changes
- **THEN** the untouched code SHALL follow that year's suggestion
- **BUT GIVEN** a manually entered or deliberately cleared value
- **THEN** year changes and validation recovery SHALL preserve that value.

#### Scenario: A suggestion becomes occupied before saving
- **GIVEN** two schedulers receive the same suggestion
- **WHEN** one saves it before the other
- **THEN** the existing save-time duplicate-code validation SHALL govern the later attempt without automatic renaming, SQL leakage or partial writes.
