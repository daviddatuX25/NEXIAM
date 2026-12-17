## ADDED Requirements

### Requirement: Cutover begins with protected source-backed inventory
Implementation SHALL start from a read-only inventory of all affected schemas, endpoints, actions, DTOs, workers, manifests/hashes, administration/result pins, private assets, UI consumers and existing tests. It SHALL trace disposition to the owning contracts/founder decisions and distinguish source-backed facts from proposed design. Original archives, restored material, immutable versions, usage history and result evidence SHALL be snapshotted before mutation. Missing institutional scoring source remains a hold rather than a fabricated replacement.

#### Scenario: Imported sheet is the only genuine sample available
- **WHEN** the inventory finds the recovered sheet but no authoritative scoring/norm/Booklet-key source
- **THEN** the plan preserves and exercises that sheet while recording the missing scoring source as a distinct release hold, without running fake replacement seeders or inventing approval

### Requirement: Recovery fixture retains every physical item and guide
The original supplied archive SHALL remain byte-identical with SHA-256 `dec8d98522f7aa968735f1071579afdec64a7a8e67253b4123b4cfd18f6318f8`. Its reviewed derivative SHALL retain provenance SHA-256 `35bf1fbd5677a31217219ffe8592091493bcc3932d64f152927e9dee6b1870c6`. The protected current restored-draft snapshot SHALL establish the actual current IDs/revision and preserve both pages, all 190 existing guide identities, normalized geometry, literal options, source/proof distinctions and stable physical item identity. Neither planning nor cutover SHALL reset/reseed or delete unrelated materials/results.

#### Scenario: Compare before and after migration
- **WHEN** the migrated recovered sheet is compared to its protected current-state snapshot
- **THEN** every preserved physical item/guide, page frame and option token matches under the declared fingerprint domains and any approved metadata-only grouping changes are reported separately
- **AND** no source or original archive is overwritten

### Requirement: Data transformation preserves history without implicit backfill authority
The cutover SHALL preserve existing compiled/finalized components, sealed kits, administration/capture pins, completed results, immutable manifests and receipts with their original bytes, identity and verification meaning. This change authorizes only the specifically reviewed additive physical inventory/group migration needed to preserve the protected editable sheet and prospective new-work schema, not present-record semantic classification/backfill, immutable hash restamping or a new historical interpretation/rescue lane. Existing authorized historical readers SHALL retain their established meaning. Ambiguous operational state or any required new historical interpretation SHALL become an exact scoped release hold awaiting explicit owner disposition. The deployment plan SHALL define verified backups, safe closure/hold of affected ingress, the cutover boundary and rollback limitations after new-format writes.

#### Scenario: Existing sheet-owned mapping cannot be proved as a kit map
- **WHEN** retained material contains incomplete or ambiguous profile/Booklet associations
- **THEN** the cutover preserves the source rows/evidence and holds affected new use for explicit reviewed composition without fabricating a sealed kit or automatically rewriting historical bindings

#### Scenario: Historical result remains preserved
- **GIVEN** a completed result with immutable component/kit/hash/acceptance pins
- **WHEN** the new ownership model is deployed
- **THEN** its rows, pins and original evidence remain unchanged and existing authorized historical readers do not resolve current/latest components
- **AND** if preserving verification would require new historical interpretation, the affected deployment remains held until its bounded disposition is explicitly authorized

### Requirement: New-work cutover migrates every caller without compatibility shims
All affected new-work component authoring/compile/clone/import/export, Booklet form/key/Accelerator paths, Test Kit preparation/seal/qualification/use, paired preview/private-media, publication/issuance/capture, raw/manual/import scoring, review/finalize/release and worker payload consumers SHALL move to the new ownership model in one coordinated deployment sequence. Obsolete new-work endpoints, sheet-owned formal map writers/readers, mandatory component foreign-key assumptions and activation controls SHALL be removed after caller migration. Existing authorized historical readers SHALL remain isolated from new-work authority; a new historical interpretation, compatibility alias or rescue workflow is not authorized by this change.

#### Scenario: Stale old-format worker payload arrives after cutover
- **WHEN** an old-format task reaches a new-work worker after the declared closed-ingress/cutover boundary
- **THEN** it is safely held/rejected through the explicit payload-generation policy without guessing a current composition or accepting a hidden legacy path
- **AND** automatic historical queue rescue, replay or reinterpretation is not introduced

#### Scenario: Old authoring action attempts sheet-owned formal mapping
- **WHEN** an obsolete new-work client attempts to save a profile map on an independent sheet
- **THEN** it cannot create competing composition authority and is rejected through the declared stale-client contract

### Requirement: Changed commands retain the established concurrency safety contract
Changed preparation selection/mapping, component finalization, kit sealing, import confirmation and scoring adapters SHALL retain fresh scoped CapabilityAuthorizer decisions, explicit optimistic revisions, consistent acyclic locking, transaction-safe audit and scoped idempotency semantics. Replays SHALL not bypass current authorization, eligibility or revocation. Database constraints SHALL prevent invalid cross-version joins/duplicate targets. Concurrency tests SHALL be limited to transaction boundaries actually changed by this refactor and SHALL use Compose PostgreSQL; unchanged lifecycle/finalization authorities SHALL retain their existing contracts rather than be broadly redesigned.

#### Scenario: Two staff race a mapping edit and seal
- **WHEN** the changed mapping update and candidate seal race from the same preparation revision
- **THEN** one valid revision outcome commits and the other receives a stale/retry outcome without an incomplete sealed map, duplicate kit or lost audit

#### Scenario: Two deliveries restore the same import
- **WHEN** concurrent confirmation/delivery reaches the changed import materialization boundary
- **THEN** one scoped draft/result commits and retries resolve that result without duplicate assets or a partially visible restoration

### Requirement: Focused release gates prove the smallest coherent cutover
The release SHALL require targeted tests for six changed behaviors: preservation of all 190 guides, independent Booklet save/finalize, exact kit mapping, correct paired shading, import status/retry and scoring authorization. It SHALL include one actual browser journey joining these surfaces, with a bounded narrow-viewport checkpoint for the new controls rather than a separate multi-role/device matrix. Existing recognition transport SHALL remain unchanged where validated response coordinates/positions resolve through the exact server-owned immutable geometry-to-physical-identity lookup; transport position SHALL NOT infer formal/profile identity. Permanent tests SHALL assert consumer-visible behavior/invariants rather than copied wording or internal wiring. Missing official-source and physical qualification SHALL remain separate institutional holds, not fabricated software passes. No cosmetic redesign, unrelated cleanup, recognition-engine rewrite, norm/report rewrite or global audit repair project SHALL be added to this cut.

#### Scenario: Demonstrate guide preservation in the focused journey
- **WHEN** the browser journey opens both recovered pages, makes a non-destructive printed-section edit, saves and reloads
- **THEN** before/after fingerprints show all 190 guides, native labels, coordinates and literal tokens preserved
- **AND** targeted tests cover destructive-impact/stale-confirmation handling and existing undo/redo semantics without expanding the browser matrix

#### Scenario: Independent components compose only at the kit
- **WHEN** the same journey saves/finalizes an independent Booklet, confirms exact kit mapping, inspects paired shading and reaches authorized scoring preflight
- **THEN** evidence identifies exact versions and actual outcomes, with targeted negative tests for stale maps, missing keys and unauthorized scoring
- **AND** any isolated software fixture is explicitly noninstitutional and does not substitute for missing official keys, norms or physical qualification

### Requirement: Handoff documents remain truthful about implementation and eligibility
The owning OpenSpec tasks, master checkpoint and HANDOFF SHALL separately record planning completion, implemented slices, exercised evidence, migration/rollback commands, feature routes and approved source-backed demo/recreate steps. They SHALL distinguish software-only evidence from physical qualification and institutional source approval. Existing unrelated acceptance tasks SHALL remain open until their own evidence is satisfied.

#### Scenario: Planning artifacts validate before implementation
- **WHEN** this proposal/design/spec/task set validates
- **THEN** implementation tasks remain unchecked and no runtime behavior, production kit readiness or physical acceptance is claimed as delivered

### Requirement: Default recovered-sheet seed is source-pinned and non-qualifying
Founder2026-10-28 authorizes the sole normal/production/demo Answer Sheet baseline to restore the exact recovered two-page uploaded archive SHA-256`35bf1fbd5677a31217219ffe8592091493bcc3932d64f152927e9dee6b1870c6` with ledger SHA-256`db4c5c9ba7832b8bd60b23c79bf5af936788e2d35db0f8cd749239f3501c3925`, not generated geometry or placeholder hashes. Sources MUST remain privately provisioned and byte-preserved. Explicit synthetic testing fixtures MAY remain available separately. Missing/corrupt sources MUST reject the default seed before writes, not install a substitute.

#### Scenario: Fresh baseline restores the intended sheet
- **WHEN** the normal baseline seeds an empty authorized destination with the verified private source pair
- **THEN** its sole seeded Answer Sheet contains the two uploaded pages and all190 preserved guides/assets, remains editable/uncompiled/unqualified and has no restored scoring binding or generated answer keys
- **AND** a baseline Kit is absent or an explicitly unready preparation; no seed grants OMR readiness, automatic Lock/activation, physical/source approval or official-scoring acceptance

#### Scenario: Seed repeats after staff work
- **GIVEN** the source-bound seeded draft or existing Kit was subsequently edited or advanced
- **WHEN** the seed runs again
- **THEN** it resolves the original institution/source identity without duplicating, overwriting edits/stage/revisions/assets or advancing the Kit
- **AND** neither numeric draft IDs, a matching display name nor placeholder version hashes establish recovered-source identity

#### Scenario: An old default demo remains in an existing database
- **WHEN** bounded correction finds an exact unused synthetic sandbox or generated-placeholder sheet
- **THEN** existing guarded discard or valid retirement may remove only that explicitly inventoried stand-in from current preparation choices after preservation backup
- **AND** used/edited/ambiguous records, immutable identities, original sources, captures and historical scoring pins remain protected; the seed itself MUST NOT perform broad destructive cleanup
