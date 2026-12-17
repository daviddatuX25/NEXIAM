## Patch finding

**Title:** Restore the AdmissionAttempt model import  
**Priority:** P1  
**Confidence:** 1.0  
**File:** `system/app/ResultSheet/Data/ResultSheetDataProvider.php`  
**Lines:** 5–5  
**Body:** The patch removes `use App\Models\Admission\AdmissionAttempt` while `forAttempt()`, `finalizedGradingFor()`, and other methods still reference the unqualified `AdmissionAttempt` type. PHP therefore resolves those parameters to `App\ResultSheet\Data\AdmissionAttempt`, causing calls with the actual admission model to fail with a `TypeError`; `forAttempts()` also resolves its model query to the nonexistent class. Restore the model import alongside the new `ApplicantReference` import.

**Overall correctness:** incorrect  
**Explanation:** The inspected patch introduces a result-sheet runtime failure through the missing model import. The specification below also identifies existing implementation gaps; those are planning evidence, not additional patch-introduced findings.  
**Confidence:** 0.99

# Domain 2 — Implementation Specification

## 1. Authority and implementation seams

**Owning change:** `assessment-composition-and-session-independence`. Extend that change rather than creating a competing assessment specification.

Use the existing deep modules:

- **Kit configuration:** preparation Actions → `KitCompositionContext` → `ExactTestKitItemMap` → `TestKitManifestBuilder`.
- **Scoring:** exact administration → `RecordScores` / raw acceptance → explicit norm conversion → finalized result set.
- **Downstream reads:** existing exact-sitting `AssessmentResultQuery`, not a new scoring/result engine.

Two distinctions must remain explicit:

1. **Ready material is not qualified production material.** `compiled` and `active` are selectable Answer Sheet statuses; neither proves source rights, physical qualification, current acceptance, or production eligibility.
2. **An attached OMR map is not permission to accept OMR scores.** The foundational profile currently permits manual/import inputs only. Its immutable declarations cannot be changed by attaching materials.

### Current-source prerequisite

`FoundationalScoringSeeder` defines:

- `OASIS-3-ICAT`;
- `material_requirement = no_paper`;
- 190 formal items;
- four direct raw metrics and two derived raw metrics;
- `allowed_sources = ['import', 'manual']`;
- no required paper resources.

Consequently, **actual OMR scoring against that exact profile is currently prohibited**. The requested optional attachment requires an additive material contract. Enabling accepted `source=omr` additionally requires a reviewed Test Setup/input-contract successor preserving the existing formulas, item identities/correspondence, constructs, and applicable norm compatibility.

Do not silently change `omr_applicable` to true when materials are selected.

---

## 2. Ready Answer Sheets and Booklet status cleanup

### `TestKitDetailQuery.php`

Apply the same predicate everywhere:

**Ready Answer Sheet = `status IN ('compiled', 'active')`.**

| Location | Required change |
|---|---|
| Selected-version readiness, approximately 99 | Already accepts both statuses; retain it. |
| Preparation selector, approximately 360 | Replace compiled-only query with compiled-or-active. |
| Preparation blocker, approximately 409 | Use the same predicate; change the message to “Select a ready Answer Sheet version.” |
| Preparation readiness check, approximately 445 | Use the same predicate. |

Keep institution, provenance, and capability filters. Include the persisted selected version in the projection even when it is no longer selectable, so staff see a truthful unavailable/retired selection rather than an apparently cleared field.

For Booklet choices, require **both**:

- a finalized, nonarchived Booklet version;
- its exact finalized Set A.

Currently the selector filters versions through finalized Set A presence without equivalently enforcing the Booklet version’s finalized status. Choice eligibility and Lock validation must agree.

### `OmrCanonicalWorkflowProjection.php`

Replace the compiled-only ready-material query with compiled-or-active.

Return one collection, **`ready_answer_sheets`**, keyed by template-version identity, containing:

- exact template/version IDs and actual status;
- name/version/page count;
- linked authoring-draft ID where one exists;
- permitted preview/inspection/export destinations.

Do not hardcode every returned status as `compiled`.

Build this collection from template versions, not exclusively from authoring drafts: a usable compiled version may have no corresponding authoring workspace in the returned draft collection.

Retain authoring/read-only/discard policy separately.

### `Canonical/Index.svelte`

Replace the singleton “Recorded Active Component Status” presentation with:

1. **Ready Answer Sheets** — all compiled/active versions;
2. **Drafts** — unfinished authoring workspaces;
3. existing archived-history disclosure, where applicable.

Remove `activeDraft`, singleton `active_template`, and active-versus-nonactive grouping from this page and its producer. Update affected tests and any remaining consumers together.

A compiled draft linked to a ready version must not also appear as an unfinished draft. Preserve owner-only editing and permitted read-only inspection. In Kit context, preserve exact selected-version indication and contextual navigation.

**Acceptance:** two active/compiled versions both appear; a ready version without a draft appears; draft-only work stays under Drafts; retired versions are not new selections; no badge claims production authorization.

---

## 3. Thin Kit UI and optional attachment contract

### Required state model

Do not add a writable `omr_enabled` toggle.

| Configuration | Locked material representation |
|---|---|
| Foundational no-paper | Exact approved Setup; no attached Sheet/Booklet/Set/map; manual/import according to approved source declarations. |
| Optional complete material attachment | Exact ready Sheet + finalized Booklet + finalized Set A + complete explicit saved map. Manual/import permissions remain unchanged. |
| Declared OMR-capable assessment | Above material identity plus approved OMR input declarations and operation-specific acceptance/source/physical gates. |

A partial attachment is **saveable as an incomplete draft**, but cannot Lock. Foreign resources, invalid owner tuples, mismatched Set/Booklet identities, or forged vector hashes are validation errors—not merely readiness warnings.

### `Show.svelte`

Always render the three preparation cards:

- **Test Setup**
- **Answer Sheet**
- **Question Booklet**

Remove the `requiresAnswerSheet` / `requiresBooklet` wrappers that hide the latter cards and the one-card grid branch. Preserve the existing card layout: one column on narrow screens, progressing to three columns.

For a no-paper Setup:

- show “Optional attachment” on the material cards;
- explain that no-paper Lock remains available without them;
- do not call an unselected optional attachment a failed required check.

When either attachment selection is present:

- show the missing counterpart and mapping requirements;
- block Lock until the complete tuple/map is valid;
- permit explicit removal of the entire optional attachment;
- do not clear saved materials implicitly when changing Setup.

Mount `KitCompositionEditor` and `KitPairedPreview` from **map applicability**, not solely from production OMR permission. Retain exact preparation ID, revision, component-vector digest, stale-response protection, private media, and independent key-read authorization.

Display separately:

- configuration completeness;
- attachment completeness;
- OMR scoring applicability;
- current verification and independent operational holds.

### `SaveTestKitPreparation.php`

Retain its closed payload, explicit null clears, scoped receipt, and public expected revision.

Change resource validation so it distinguishes:

- resources required by the approved Setup;
- explicitly selected optional attachment resources.

Preserve these guarantees:

1. Kit → preparation → exact component locking.
2. Fresh institution-scoped capability decision.
3. Stale/closed draft rejection.
4. Compute current selected vector before requiring its saved copy.
5. Material/Setup changes advance the composition generation and invalidate inherited matching.
6. Norm-only changes do not alter material identity.
7. Save creates no numbered version, acceptance, administration, or scores.

Retain the current unchanged copied-draft/vector handling; the inspected source already contains this repair.

### `SaveTestKitComposition.php`

Use resolved **`map_applicable`**, not `omr_applicable`, to decide whether matching is permitted.

Continue validating each submitted row through the same exact identity rules:

- physical item UID;
- Booklet item and Set occurrence;
- formal subtest/item;
- ordered literal tokens;
- scored/practice disposition.

No count-based automatic correspondence. The UI’s “match in order” remains a reviewed proposal, not a backend identity inference.

### `KitCompositionContext.php`

Keep declaration-derived `requirements` and `omr_applicable` unchanged.

Add a distinct attachment projection with states such as absent/incomplete/complete, derived from exact selections—not a caller-set enablement flag.

Derive:

- `map_applicable` from required recognition mapping **or an explicitly selected optional attachment**;
- `map_complete` only from `ExactTestKitItemMap`;
- effective selected material identity separately from the Setup’s mandatory-resource union.

Update preparation resolution, sealed-version resolution, vector conditionalization, key-hash inclusion, and protected key reads together. Optional keyed materials must retain their real Set key hash even when the Setup itself requires no key.

### `ExactTestKitItemMap.php`

Reuse it unchanged in principle. It already enforces exhaustive identity coverage and identical ordered tokens.

The ICAT attachment must account for:

- 40 Vocabulary items;
- 30 Computation items;
- 20 Spatial items;
- 100 Word Comparison items;
- both physical pages;
- every exact Set A occurrence and formal item disposition.

Do not weaken this module to accept a “190 items” count check.

### `TestKitManifestBuilder.php`

Keep manifest schema **3**. Because the new optional-material semantics change canonical representation, distinguish new writes with an explicit canonicalizer generation, for example `.v3.1`.

For new writes, freeze a separately versioned optional-attachment object containing the exact material/vector/map identities and hashes. Keep approved profile requirements unchanged.

Preserve the existing `.v3` verifier for retained locked versions. Do not rebuild old v1 manifests with the new shape or restamp their hashes.

Update `build()`, `verify()`, selected Set key-hash checks, and `KitCompositionContext::resolveConditionalVersion()` coherently.

### Additional required consumers

The attachment contract also crosses:

- `TestKitCompositionQuery`;
- `AssembleTestKitPreparation`;
- `AssembleTestKitVersion`;
- `TestKitEligibility`;
- session Kit-pin projections/guards;
- diagnostic material-context consumers.

Lock must seal an optional complete map without claiming OMR permission. Production raw acceptance must continue checking the metric’s approved allowed sources. Diagnostic/rehearsal use and accepted applicant scoring remain separate.

---

## 4. Forward PostgreSQL migrations

**Do not edit already-applied migrations.** Create forward migrations replacing the affected constraints/functions. First inventory the requested target’s actual migration state.

| Existing migration/object | Exact forward correction |
|---|---|
| `150600`: `test_kit_versions_lifecycle_check` | Preserve the no-paper/null-material branch; add a complete explicit optional-attachment branch. Partial locked tuples remain invalid. |
| `150600`: `nexiam_test_kit_version_owner_guard()` | Continue exact profile requirement comparison and institution/provenance checks. Validate optional material identities and exact Set key/order hashes without pretending those resources are mandatory profile requirements. |
| `150610`: `nexiam_test_kit_preparation_composition_revision_guard()` / `kit_prep_comp_revision_insert_guard` | Permit saved attachment vectors independently of declared OMR permission. Verify pins/digest against the actual draft. An incomplete selection must not be saved as a complete vector/map. |
| Composition sealing: `nexiam_test_kit_composition_seal_guard()` / `kit_version_composition_seal_guard` | Require complete attachment pins/map/digest when sealing; retain immutable rows, unique identities, and composite FKs. |
| `020200`: `nexiam_assessment_binding_guard()` / `assessment_admin_exact_binding_guard` | Recognize exact optional material pins. Preserve exact sitting/Setup/manifest ownership, required-metric comparison, declared-resource comparison, and canonical decimal-bound comparison. |
| `020100`: `nexiam_exam_session_kit_pin_guard()` | Permit the exact optional Booklet pin supplied by the selected locked Kit. Do not create snapshots, seats, receipts, or administrations during scheduling. |

Do not blanket-null required relationships, remove ownership FKs, disable triggers, or rewrite historical rows.

The older design’s claim that `150610` contains patch markers is stale relative to the inspected source. Migration application is database-specific; neither that note nor isolated acceptance evidence establishes the requested target’s current state.

---

## 5. Discard and successor preparation

### New `DiscardTestKitPreparation.php`

Interface: actor, Kit ID, preparation ID, expected revision, idempotency UUID.

Within one transaction:

1. Lock Kit then exact preparation.
2. Freshly authorize assessment-catalog capability for the Kit institution.
3. Claim the actor/payload-scoped existing preparation receipt.
4. Replay the original acknowledged result for an identical command.
5. Require `state=preparing` and matching revision.
6. Transition to `discarded`, advance the public revision, record actor/time.
7. Persist audit and receipt atomically.

Do not delete material selections, saved vectors/maps, or independently owned components. Discard is not revocation of a locked version.

### Forward state migration and model

Extend:

- `kit_preparations_state_check`;
- `kit_preparations_assembly_context_check`;
- `nexiam_test_kit_preparation_immutable_closed()`.

Rules:

- allowed states: `preparing`, `assembled`, `discarded`;
- only an open preparation can become discarded;
- discarded preparations have no assembled-version/assembly-context result;
- assembled and discarded rows are terminal and undeletable;
- transition cannot simultaneously rewrite selection/source history.

Keep `kit_preparations_one_open_per_family` unchanged.

Add `STATE_DISCARDED` and matching model guards. If attribution columns are added, include them in `TestKitPreparationReceipt::remember()` so replay retains the original terminal snapshot.

### `StartTestKitPreparation.php`

The inspected source already recreates the saved vector and copies applicable locked mapping. Preserve that behavior.

After discard:

- reuse another current open draft, if present;
- otherwise derive a new draft from the latest locked version;
- never reopen/resurrect discarded selections;
- with no locked version, create an empty draft.

### Header and transport

In `Show.svelte`:

- **Prepare New Version** on the latest locked version;
- **Resume Draft** when a current draft already exists;
- **Discard Draft** while preparing, with accessible confirmation;
- retain Save/Lock in the preparation area.

Add the Request/controller/route for discard and its projected action URL. Do not hide the successor action under “More.”

Discard redirects to the surviving locked version or the no-open-preparation view. Locked v1 pins, manifest bytes, and hash must remain unchanged throughout.

---

## 6. Additive sync for `nexiam_public_ispsc_20261016`

**Target data was not inspected.** The connected Boost database identified itself as `nexiam`, not the requested database. Historical numeric IDs must not be used as target identities.

The additive producer must:

1. Assert the exact database and institution.
2. Resolve `TK-ICAT-2026`, the intended OASIS-3 Setup, `ICAT-AS-2026`, and `ICAT-BOOKLET-2026` by institution-scoped natural keys.
3. Verify provenance, exact version IDs, content hashes, two-page inventory, finalized Set A, and 190 actual key occurrences.
4. Require a reviewed 190-row physical → Booklet occurrence → formal item crosswalk.
5. Preserve existing approved definitions, norms, source assets, locked versions, results, and evidence.
6. Use Start → Save selections → Save composition → Lock for a successor.
7. Reuse an already matching immutable configuration; reject conflicting source/hash identities.
8. Never force Active status or create passing acceptance/qualification evidence.

**Do not run the current `IcatRealMaterialsSeeder` as this sync.** It generates cyclic synthetic keys and changes other materials’ archive/active statuses. The foundational norms also identify themselves as synthetic fixtures.

The inspected repository does not establish an authoritative real Set A key/crosswalk for this sync. That source, plus verified target pins, is the precise prerequisite for execution—not a reason to fabricate keys or infer mapping from counts.

The handoff must record the actual resulting version, exact staff login/recreation command, starting state, feature destinations, and remaining source/physical holds.

---

## 7. Six-construct scoring contract

Preserve the approved metric graph:

| Raw metric | Construct | Rule | Raw maximum |
|---|---|---|---:|
| `VOCABULARY_RAW` | `VERBAL` | Direct count | 40 |
| `COMPUTATION_RAW` | `QUANT` | Direct count | 30 |
| `SPATIAL_RAW` | `SPATIAL` | Direct count | 20 |
| `WORD_COMP_RAW` | `MEMORY` | Direct count | 100 |
| `GENERAL_ABILITY_RAW` | `LOGIC` | Vocabulary + Computation | 70 |
| `MANUAL_DEXTERITY_RAW` | `LANGUAGE` | Spatial + Word Comparison | 120 |

For the inspected fixture, raw unit is **`count`** and required converted output is **`percentile_rank`**. Those are different facts.

Use one explicit downstream code crosswalk:

- `VERBAL` → benchmark `PROFILE_VERBAL`;
- `QUANT` → benchmark `PROFILE_QUANT`;
- the remaining four retain their codes.

Resolve IDs dynamically; never merge the persisted area rows or use numeric IDs as constants. Reject conflicting duplicate alias inputs rather than letting iteration order choose a winner.

The physical seed’s `WORD_COMP` area label points at `LOGIC`, while the raw metric belongs to `MEMORY`. The formal metric graph—not the printed grouping label—owns score meaning.

### `GradingScoreInput.svelte`

- `manual_raw`: display direct declared metric inputs with exact unit/bounds/precision; derive the two sums through existing scoring authority.
- `manual_converted`: retain exact typed outputs and external provenance for all required metrics; no fabricated raw or internal norm lineage.
- Remove the generic `points` fallback when no raw unit is declared.
- Preserve source-locked OMR values and existing replacement controls.

### `CommitScoreIngestionBatch.php`

Preserve exact applicant/session/Kit/norm binding.

For the existing raw CSV path:

- stage/commit direct metric codes and declared raw units;
- reject direct submissions of derived metrics;
- derive LOGIC and LANGUAGE through `RecordScores`;
- keep missing distinct from zero;
- retain replay and consent/resume behavior.

Do not infer converted mode from a value being within 0–100. Converted CSV is not currently dispatched; adding it would require an explicit staged mode, typed columns, provenance, and migration of all-in-one/resume producers through the existing `manual_converted` branch. It is not necessary merely to preserve current raw CSV support.

---

## 8. Decision Support and result consumers

### `BenchmarkInputSchema.php`

Retain the six benchmark keys plus GWA. Add the explicit code crosswalk above.

Project separately:

- source metric/construct identity;
- raw unit, where relevant;
- typed output scale;
- actual declared source/norm identity and precision.

Do not use hardcoded `2026-v1` metadata as evidence of a real norm. Changes to model-input meaning require the existing schema digest/rebase/publication mechanism; do not mutate published benchmarks.

### `AdmissionSupportSetupDashboardQuery.php`

At the cited unit projections around 170, 301, and 351:

- treat only nonblank trimmed strings as declared units;
- expose `declared_unit` and `declared_scale` separately;
- distinguish missing measurement metadata from a declared converted scale.

A feature consuming percentile rank should display **Percentile rank**, not a false raw-unit warning and not `%`.

### `TabFmStudio.svelte`

Replace the hardcoded “unit unverified” comparison caption around 1213 with projected measurement metadata.

Apply the same rule in publication/review summaries. Preserve a warning when neither a unit nor a supported scale is declared.

### `TabFmBenchmarkCalibrator.svelte`

Use the same measurement projection. Do not activate sliders from a display label alone: retain declared bounds/precision requirements. Missing raw unit must not conceal an explicitly declared output scale.

### `ConsultationScoreProjection.php`

Retain its exact assignment → administration → grading → finalized-result joins. Its current selection is the sole active assignment; that is not an explicit historical sitting selector.

Where a caller selects a sitting, pass that exact context and do not fall back to the current assignment. Apply the shared construct crosswalk and consume explicit typed outputs only. Do not promote arbitrary `converted_score` to percentile by numeric range or report an output scale as a raw unit.

### `AdmissionInputPayload.php`

Apply the explicit aliases before canonical-key validation.

Require supported typed scale and finite in-range values; do not silently clamp invalid scores. Carry selected-result identity into the input/digest path.

The existing GWA 1–5 transformation needs its declared input/conversion contract checked against the pinned benchmark. Do not recalibrate it incidentally during a label fix or invent equivalence between differently scaled GWA values.

### `ResultSheetDataProvider.php`

After restoring the missing model import, fix selection through the existing exact-sitting result seam.

The inspected source first selects the latest finalized result set **for the attempt**, before its grading-scoped fallback. It also contains attempt-wide `ScoreRecord` fallback. Therefore the previous handoff’s “already exact” description is insufficient for this current path.

Require the selected grading/sitting context and verify:

- attempt;
- administration;
- exam session;
- grading session;
- finalized result-set ownership.

Remove attempt-wide score substitution for a selected sitting. Unready selected sitting means unavailable, not another sitting’s result or zero.

Preserve typed decimals and scale; do not fill `pct` from arbitrary `converted_score`. Missing overall metric is unavailable, not an invented average or zero.

Migrate connected callers together: document preparation, release-print controller, batch provider calls, and `FillAndConvertJob`. Reprints should use the selected immutable document snapshot; `ResultSheetArtifactRenderer` already supports that path.

---

## 9. Tracer-bullet graph and acceptance

| Task | Dependencies | Observable acceptance |
|---|---|---|
| **D2.1 — Lock contracts/data inventory** | None | Actual target identity/migrations recorded; protected vectors captured; optional attachment explicitly separated from OMR source permission. |
| **D2.2 — Ready material projection** | D2.1 | Compiled and active selectable; two ready versions displayed; no singleton active authority; finalized Booklet/Set parity. |
| **D2.3 — Draft discard/successor** | D2.1 | Discard/replay/stale/authz/terminal guards; Start after discard; unchanged locked v1 bytes/hash. |
| **D2.4 — Optional attachment vertical slice** | D2.1 | All three cards → Save partial draft → complete exact map → preview → Lock successor; no-paper Lock still works. |
| **D2.5 — Forward database integrity** | D2.4 contract | Direct SQL rejects foreign/partial/tampered locked tuples and maps; binding/session guards preserve exact ownership and decimal bounds. |
| **D2.6 — Raw/typed construct wrapping** | D2.1 | Four direct raw inputs derive six constructs; manual converted preserves typed finals; CSV preserves exact sitting and cannot submit derived raw sums. |
| **D2.7 — Benchmark measurement alignment** | D2.6 | Declared count/scale displayed correctly; verbal/quant aliases populate canonical keys; duplicate aliases conflict; unknown metadata stays unknown. |
| **D2.8 — Exact downstream result slice** | D2.6 | Two sittings cannot cross-select; Consultation/payload/printing use the chosen result; frozen reprint bytes unchanged. |
| **D2.9 — Guarded additive material sync** | D2.4–5 + authorized source/key/crosswalk | Exact target successor created/reused without reset, old-version mutation, synthetic official keys, or fake qualification. |
| **D2.10 — Parent integration/handoff** | Above | Serialized focused checks; compiled desktop/narrow journeys; actual credentials/recreation/state/holds recorded. |

### Essential negative checks

- partial attachment Lock;
- foreign institution/provenance;
- wrong Booklet Set;
- missing/duplicate/token-mismatched mapping;
- stale map/vector and late preview response;
- competing Start/Lock/Discard;
- changed-payload replay and revoked authority;
- no-paper OMR score submission;
- wrong-session CSV commit;
- unscored second sitting borrowing finalized first-sitting data;
- untyped/out-of-range benchmark input;
- discarded/assembled preparation mutation;
- original v1 manifest/hash alteration.

Use existing preparation, manifest, paired-preview, PostgreSQL binding, raw/norm, ingestion, benchmark, consultation, and result-sheet suites. Exercise the same composition interface through diagnostic and production consumers where applicable; do not introduce a hypothetical second persistence adapter solely to satisfy a testing slogan.

**Verification performed here:** source/patch inspection and read-only database identity/metadata research only. No application files were changed; no migrations, seeds, tests, builds, linters, or formatters were run.