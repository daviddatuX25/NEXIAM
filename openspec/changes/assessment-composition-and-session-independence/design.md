## Context

**Status: five-cut simplification approved; implementation remains paused.** This is the implementation design for the existing change, not a second architecture project. The founder confirmed that Test Kit is a thin wrapper around one existing Test Setup and applicable materials: Save edits a draft; Lock creates the numbered immutable version; editing a locked version starts the next draft. Real client scoring rules and seeded conversion data stay intact.

The old unchecked tasks 3–10 are replaced, not completed, by tasks 11–15 in `tasks.md`. The ten previously verified tasks 1.1–2.5 remain an evidence ledger, not proof that the revised implementation passes. `HANDOFF.md` records actual migration/runtime results and unverified edits. `IMPACT.md` retains the source/caller inventory; refresh its concrete citations before implementation.

## Goals / Non-Goals

**Goals:** a small staff workflow, one scoring authority, applicable paper/OMR support, independent session logistics, exact applicant sitting identity, and correct existing conversion/result consumers. Preserve manual, import/resume, paper-manual, mixed inputs, external typed finals, quarantine recovery, unassigned stock, proof renewal, and dormant advanced identities.

**Non-goals:** another scoring engine, new framework/dependency, generic workflow/evidence/observer system, new pages/wizards/redesign, recalibration, invented keys/norms/qualification, new retake or D-043 permission, advanced/multi-Set activation, or a repository-wide cleanup. Disposable development Kit history is not a reason to build perpetual format compatibility. Protected client/source data is not disposable merely because production has not started.

## Decisions

### AD-0 — Approved product contract and authority

- A Kit references one exact Test Setup version from the existing pool; it does not copy or redefine its scoring or conversion rules. Applicable Booklet/form and Answer Sheet selections belong to the same configuration.
- Save updates the editable draft. **Only Lock creates a numbered locked Kit version.** Editing a locked version starts or reopens the next draft without modifying the locked version.
- Setup-only is complete when the approved procedure requires no paper. A manual/import label or absent selection does not establish no-paper applicability.
- Lock establishes configuration identity, not OMR verification, source rights, physical qualification, finalization or release.
- The editing workflow is Draft → Lock → next Draft. Existing Candidate/Active/Retired/revocation policy remains operation-specific availability/evidence policy, not another authoring workflow. Add no extra approval stage merely to wrap an approved Setup.
- Necessary corrections to existing controls/selectors/labels/readiness/wiring are approved. Preserve layouts, navigation, editor stages and vocabulary; broader functional work stays inside existing Kit matching/paired preview. A substantial new workflow needs founder approval.

This supersedes the earlier requirement to implement every frozen schema/ledger choice before proving the simple wrapper. It does not supersede exact identity, authorization, applicable evidence or any retained client result rule. The active six capability specs remain the behavioral acceptance contract.

### AD-1 — Reuse map and smallest storage model

| Existing owner | Decision / implementation seam |
| --- | --- |
| `TestKit` | Keep named identity, institution/provenance and existing availability policy. It owns no copied scoring rules. |
| `TestKitPreparation` | Reuse as the internal editable draft; one open draft per Kit. Keep one caller-visible draft concurrency revision. |
| `TestKitVersion` | Reuse for locked exact selections and immutable manifest/hash. Allocate its number under the Kit lock. |
| Preparation composition revision/row tables | Internal saved-vector/map storage only, not a separate staff workflow. A Setup-only draft has no physical mapping rows. Retain these tables only where the shared resolver/real callers need them; do not add another equivalent ledger. |
| `KitCompositionContext`, `ExactTestKitItemMap`, `TestKitManifestBuilder` | One requirements/vector/map authority and canonical serializer, reused by Lock, preview, acceptance and production. |
| Existing Test Setup/Booklet/Sheet/norm owners | Keep their definitions, approval/compile/finalize integrity, permissions and exact versions independent. |
| `AssessmentAdministration` and existing raw/conversion/result ledgers | Keep one exact sitting, shared evaluator, typed conversion and finalization authority. No parallel Kit score storage. |

Retain `composition_revision` as an internal generation key only if the inspected map storage requires it; every material/map edit also advances the public draft revision. Callers must not coordinate three independently editable revision counters. Reuse existing route/action names where semantics still match; an existing Assemble control may say Lock without renaming unrelated routes/events/classes.

The initial new-write manifest format is the existing schema-3 conditional format, not a new schema 4. Keep old readers only for records actually retained after AD-3 disposition; remove obsolete callers/formats after safe cutover rather than introducing aliases. No automatic historical classification or synthetic owner defaults.

### AD-2 — Explicit requirements, unchanged client rules

Resolve requirements from the selected approved Setup/procedure and existing metric declarations. Reuse its rule evaluator, units, bounds, precision, metric graph and allowed sources. Do not infer a declaration from source route, empty fields, capacity mode, metric names or count equality. Missing input is not zero.

| Configuration / operation | Required identity / evidence |
| --- | --- |
| Genuine Setup-only manual/import | Exact approved Setup/procedure and sitting; no Sheet, Booklet, Set, physical map or OMR receipt manufactured. |
| Paper-manual | Exact actual applicable material/form/procedure; key where its rule/use requires it. No mandatory scanner acceptance solely for manual entry. |
| Recognized responses | Exact applicable Sheet, Booklet/form/key, complete explicit mapping, current canonical acceptance and independent applicable source/physical permission. |
| Mixed | Union of the actual per-input requirements; same-sitting inputs retain distinct sources. Missing automation prerequisites block the dependent operation, not permitted independent measurements. |
| External Direct Assessment final | Existing supported complete typed-final values and external provenance; no fabricated raw observations or internal norm lineage. |

Incomplete drafts may Save with issues but cannot Lock as complete. An existing approved client Setup with unresolved applicability may be selected/saved; name the precise declaration gap before Lock. If a reviewed definition successor is required, preserve the client formulas and conversions; never rewrite an immutable approved profile or invent declarations to fix a fixture.

### AD-3 — Data, schema and migration gate (11.1)

Before any implementation or migration, record the actual schema and classify the exact affected records as **protected**, **disposable development Kit data**, or **unresolved**. Include references from administrations, raw/conversions/results, stock/captures/receipts/jobs and component owners. No record is disposable solely because `is_synthetic` is true or a database is private.

Protected: real client Setup definitions/rules and seeded conversion data; supplied original/recovered 190-guide Sheet, archives, derivatives, ledgers, geometry, manifests, actual keys/norms, captures, results and rendered bytes unless explicitly dispositioned otherwise. Keep before/after hashes/counts for the actual retained set. Unresolved references block only their dependent cleanup/cutover.

Development Kit records may be removed only after the exact owned dependency closure and preservation checks are recorded and authorized. This is not permission for shared reset/reseed, destructive down migrations, broad trigger disabling, unrelated deletion or a whole database rebuild. Rehearse approved disposal on an isolated copy first; exclude every protected parent/child. New work thereafter preserves locked identities and accepted evidence normally.

Choose minimal additive storage corrections after the inventory. Enforce one open draft, unique `(test_kit_id,version_number)`, exact Setup ownership, conditional material/form tuples, immutable locked selections and exact saved-map ownership. Keep required IDs mandatory; absence must be approved inapplicability, not blanket nullable integrity. Reuse the existing administration/raw/norm/result tables; add only constraints needed at changed relationships/current-selection seams.

**Known parked migration state:** `150600` succeeded on both private databases but was edited afterward; `150610` is written, unapplied and contains literal patch markers and prepared-DDL JSON `?` hazards. Do not run it blindly or finish it merely because the old handoff said next. Decide whether its saved-vector correction is required by AD-1; if retained, repair its source, parse-check it, and exercise it on the guarded private PostgreSQL target. Do not rewrite an applied shared migration from assumptions. `150500`/`150700` and their partial evidence remain separately recorded in HANDOFF.

### AD-4 — Save / Lock / Edit algorithms (Cut 1)

These are required operation order and outcomes, not claims that the current Actions implement them.

**Start/Edit — reuse `StartTestKitPreparation`:** freshly authorize against the Kit institution, lock Kit then draft, reuse the one open draft or create it from the explicitly reviewed locked source. Copy exact selections and applicable saved mapping, not the latest component versions. An ordinary Edit of the current locked edition can use that acknowledged edition as source; an arbitrary historical source must be explicit. Material identity changes invalidate inherited matching/proof. Retain existing command-replay protection; GET/read does not create drafts or bindings.

**Save — reuse `SaveTestKitPreparation` / `SaveTestKitComposition`:**

1. Accept draft identity, its expected revision, explicit selections/clears and existing command idempotency context. Actor/institution/provenance come from persisted scope, never request assertions.
2. In the existing transaction/receipt mechanism, freshly authorize, lock Kit → draft → applicable exact component roots in the shared deterministic order. Safe replay returns its original scoped result; changed payload under the same key is denied.
3. Reject a stale/closed draft. Validate selected references, required permissions and internally coherent owner/form tuples; incomplete draft selections become truthful issues rather than fake readiness. Do not require OMR acceptance for Save.
4. Compute the canonical selection vector from the selected records **before requiring a saved copy of that same vector**. Do not create a producer/consumer cycle through the resolver's saved-ledger requirement.
5. Persist selections and applicable matching with the next draft revision. If map generation changes, advance its internal key too. Ensure the current saved vector exists even on the first unchanged Save of a copied draft. Setup-only writes zero physical map rows; any retained vector row has truthful null inapplicable paper pins.
6. Commit draft, required audit and replay result atomically. Return acknowledged identity/revision and issues. Create zero locked editions, acceptance receipts, administrations or scores.

**Lock — reuse `AssembleTestKitPreparation` / `AssembleTestKitVersion`:**

1. Fresh authorization and scoped replay; lock Kit → open draft → exact applicable component roots. Validate the acknowledged draft revision before new work. Derive the next edition number server-side under the Kit lock, not from a client-supplied number or arbitrary latest resource.
2. Resolve the saved exact vector and applicable map. Recheck approved Setup/hash, ownership, procedure, material/key/token integrity and completeness for that configuration. Unknown applicability and stale/missing required references reject with the draft intact. Do not demand nonapplicable paper/map/evidence.
3. Canonicalize schema-3 manifest with the shared builder. Freeze exact profile/hash, required resources, selected applicable component/form/key hashes and applicable saved mapping; acceptance receipt is not part of the material hash.
4. Atomically insert one locked `TestKitVersion`, its applicable immutable map rows, close/link the draft, and record audit/replay result. Failure leaves no partial usable version. Repeated exact Lock returns the same version; competing Lock cannot allocate duplicate editions.
5. Existing operational holds/retirement/revocation remain checked at use. A locked Setup-only version needs no OMR qualification; paper Lock does not claim verified recognition.

**Known source traps to resolve once, not by fixture iteration:** Save currently creates a vector row only on selection change; Start copies selections without recreating that ledger/map. Cover Edit → unchanged Save → Lock. `SaveTestKitPreparation` references `TestKitPreparationCompositionRevision` without its model import in the inspected source; `KitCompositionContext::resolvePreparation` has an empty conditional block for invalid Booklet/Set selections. These are unverified source findings, not newly run failures. Inspect actual guard coverage before repairing them. `KitCompositionEditor.svelte` omits required `preparation_id`, and `TestKitHelpers.php` still submits `omr_enabled`; migrate both real and fixture callers to the closed contract without a compatibility shim.

### AD-5 — Canonical paper mapping and evidence (Cut 3)

Reuse `KitCompositionContext` → `ExactTestKitItemMap` → existing formal raw evaluator. Saved mapping connects exact physical location/literal tokens to Booklet/form occurrence and formal item identity; count/name/position equality cannot replace it. Preview, diagnostics and production consume the same saved/locked mapping. Preserve opaque tokens such as `A-B`, independent key/material permissions, private/no-store media and stale-response guards.

Reuse `TestKitAcceptancePlan`, `TestKitCurrentEvidence`, receipt record/select and existing diagnostic/capture pipeline. A complete run proves known responses (including wrong/blank) and independently expected raw outputs across required cases/pages/modes, with exact current protocol/kernel/worker and selected reviewed attempts. No toggle, Active status or directly inserted passed row establishes verification. Candidate rehearsal stays possible. Same unchanged Active/legitimately pinned Retired materials can renew proof; later operations store the renewed receipt without changing original bindings/accepted inputs. Retired new use and revoked use remain denied under their policy.

Keep unassigned physical stock preparation before applicant binding and quarantined unresolved scanner intake without production claims/scores. At adoption/issuance/claim/use/commit, require exact applicable configuration/form/sitting and current proof. Retain copy/custody, uploaded-original, QR-enabled/disabled, page-set, signed-source and no-reproduction restrictions. Conflicting Set evidence is held; no key substitution. Preserve supported Set A and dormant advanced identities without activating unsupported multi-Set functionality.

### AD-6 — One operation-specific eligibility decision

Reuse existing eligibility authority with explicit requested operation and new-use/pinned-use purpose. Resolve immutable configuration once per operation; derive paper applicability from approved requirements, current automation proof from canonical evidence, and independent source/physical/lifecycle holds from their actual authorities. Batch list projections; avoid per-row graph/evidence reconstruction or stale authorization caches.

Expose truthful configuration completeness, OMR not-applicable/current/stale/incomplete/failed status, historical evidence and independent holds. Do not create a generic readiness engine, new workflow registry, or writable `omr_enabled` authority.

### AD-7 — Session logistics, not assessment readiness (Cut 4)

Reuse the session-owned logistics plan/seat/allocation implementation already authored; inspect it before creating anything. Simple capacity freezes a positive capacity and uses assignment counts, with no fabricated physical seat or Set. Assigned seating uses exact plan/seat ownership and unique active occupancy under existing availability. Reuse already-present logistical tables; finish missing constraints/callers only.

Publication, reservations/staff/bulk/cohort/auto assignment, accommodation/relocation/cancellation/unpublication use the same session capacity authority. Preserve Draft reservation policy, cycle/room/roster/collision rules, reason/audit/outbox, retake/reversal restrictions and current notification/reminder semantics. Publication creates no material snapshot or scoring administration as a prerequisite.

Preserve actual `started_at`/`closed_at`, authorized early Start, session-first attendance/QR serialization, scheduled times, auto-close/grace and unique grading-ledger creation. Keep Scheduling/Monitoring/Scoring queues, missing-ledger work and explicit history. Dormant physical seating/form history remains distinct from new activation permission.

### AD-8 — Actual use, scoring and conversion algorithms (Cut 2)

Extend the existing `BindAssessmentAdministration` seam rather than introduce another binder. Its current direct branch pins a Setup/procedure without Kit; its scheduled branch depends on material/seat. Migrate both to exact selected locked Kit version + Setup/procedure, with applicable material/form and optional real logistical seat. Keep one current binding per assignment, exact assignment/session/attempt ownership and source-specific permissions.

**Bind/use:** resolve the explicitly selected assignment/sitting and locked Kit; authorize and recheck under the caller's existing session/grading → assignment → administration lock roots. If no current binding, validate operation applicability and create it with required metric set. Same exact binding reuses it. An unused replacement may supersede with reason/audit; issuance, capture or accepted input prevents silent incompatible replacement. Bind before applicant-specific material use or first accepted input, never on GET. Late actual-use selection needs attributable evidence, not latest/sole Kit inference.

**Input:** existing `RecordScores`, raw acceptance and import/direct callers pass that exact administration/metric context to the existing evaluator. Preserve consent, bounds/precision, row review/resume/replay, append-only current inputs, reasoned OMR replacement and same-sitting derived dependencies. A source label is not an applicability exemption. Missing automation proof blocks only dependent recognition; missing required metrics still block finalization.

**Convert:** pass the explicitly selected approved norm to existing `ConvertAssessmentResults`; do not let `RecordScores::attemptNormConversion` silently choose newest compatible. Freeze exact current raw dependencies and typed outputs for that conversion. Reuse client math/tables; do not carry outputs from an unrelated prior norm. Norm-only changes do not alter Kit/material/raw identity or trigger a scanner rerun. Keep external typed finals distinct without fabricated internal raw/norm evidence, and keep post-finalization correction under D-043.

### AD-9 — Small downstream result interface (Cut 5)

Keep existing administration/raw/conversion/result-set ownership and payload meanings. Use `AssessmentResultQuery::forGradingSession` with its exact session and existing finalized result-set projections; remove attempt-wide fallback at an explicitly selected sitting. Where a real caller needs single-administration selection, put that exact projection on the existing query, not another result engine or facade. Preserve `attempt_id`, `administration_id`, `instrument_id`, `form_code`, status/provenance and typed metrics semantics.

A chosen result set must belong to the requested administration/session and exact conversion/raw lineage. An unready sitting returns pending/unavailable, not another sitting, legacy percentages or zero. Current `forAttempt` and `ResultSheetDataProvider` contain latest-attempt selection; inspect real callers before treating these as safe exact-selection helpers.

Consultation/admission support, applicant/Program Head, documents/notifications/release, reports and assistant projections are **verify-first consumers**. Change only direct moved-owner reads, wrong result selection or stale preflight fingerprints. Preserve scope, confidential artifacts, typed scales, released bytes and existing UI/model/template policy. Unsupported reporting criteria remain unavailable; do not invent cutoffs or recalibrate a model. Exact result selection is required for future multiple sittings even if old development records are disposable.

### AD-10 — Five-cut dependency and interface ownership

Default execution: **11 → 12 → 13 → 14 → 15**. After 11.1, a disjoint logistics slice can proceed independently of Kit logic only when one parent owns migrations/shared interfaces and reserves a single verification runner. Cut 2 cannot expose use before Cut 1 identity/constraints pass; recognition cannot expose before Cut 3 current evidence; downstream release cannot expose before Cut 5 selection/completeness.

`tasks.md` maps every former unchecked ID to a new task; no behavior disappears by regrouping. The historical phase-2 proof is reused, then rerun only where later code changes affect it. Parent owns shared routes, schema, payload and transaction decisions. The junior's first task is **11.1**, not migration 150610 or another full fixture repair.

### AD-11 — Changed-edge transaction and orchestration contract

Preserve each real caller's outer locks; inventory nested FK/trigger edges before changing them. Keep these roots compatible: Kit edit/Lock = Kit → draft/version → exact component roots; logistics = existing cycle mutex where applicable → sessions ordered → attempts/assignments ordered → logistics rows; attendance/Close = session → assignment → attendance/submission/grading; accepted inputs = caller session/grading → assignment → administration → current raw metrics → scoring run → Kit/receipt/evidence; conversion = administration → current raw → norm → conversion/dependencies; finalization retains its planning/grading root before administrations/raw/conversion/result. Do not pre-lock Kit/evidence before entering the raw/run roots in nested OMR commits. Heavy recognition/rendering stays outside long transactions with exact-vector recheck before commit.

Reuse GF-21 fresh authorization, actor/payload-scoped receipts and atomic audit/outbox. Test only changed intersecting transactions on guarded isolated PostgreSQL; SQLite success alone is not proof of those guarantees. Preserve the ordinary supported test runtime; do not start an unrelated test-database migration or implement redundant SQLite machinery without a real consumer requirement.

**Orchestrator recipe:** select the earliest ready acceptance task; refresh exact files/schema/callers; freeze the payload/result and ownership; implement one connected producer/consumer slice; run one parent-owned meaningful check; classify the result; update observed evidence. One owner integrates shared paths. Delegate implementation only when allowed and genuinely independent; agents receive exact owned files, dependencies, non-goals, seam to exercise and completion criteria. They skip tests/builds/linters/formatters; parent may fix small mistakes directly. A reviewer is read-only and does not compete for source ownership.

**Handoff contract:** report `Implemented` (paths/symbols), `Observed` (exact command, target DB, exit/result), `Unverified`, `Blocked` (specific missing input), and `Next` (single correction/check). Edits finished is not a passing task. Freeze writers before integration. One verification process at a time; build after connected wiring, not after every field edit. Do not kill other sessions/processes to recover resources without authorization.

**Retry rule:** every retry names the concrete correction supported by the previous failure. A repeated failure after a claimed fix stops fixture editing and triggers producer/consumer inspection. Classify production defect, invalid setup, unrelated baseline or external hold. Fix shared setup once. A failure on the tiny path is not a reason to run a broad suite or add a new fixture framework.

### AD-12 — Behavioral regression contract

KEEP required behavior/boundaries; REFACTOR obsolete setup/assertions; REMOVE obsolete requirements, genuinely redundant retained coverage, wiring/wording/copy/tautology checks. Name the retained test before removing a duplicate; never remove a test merely because it fails. Preserve client Setup/conversion tests. Old Kit-format/development-history tests may retire only after AD-3 disposition removes their actual requirement; new locked-state and exact-sitting protections remain required.

Use four existing-convention fixture shapes: session-only; Setup-only exact Kit/admin; small independent paper composition; complete action-produced acceptance. Default fixtures enable no advanced seating, fabricate no passed receipt and create no unrelated OMR data. Physical fixture identity must satisfy real compiler/projector requirements.

| Seam | Smallest meaningful proof / risk |
| --- | --- |
| Draft/Lock/Edit | Repeated Save creates no editions; Lock creates one; Edit → unchanged Save → Lock works without changing the prior edition; scoped replay/stale/unauthorized/foreign selections fail correctly. |
| Binding/manual/import | Exact applicant/sitting/Kit; no-paper needs no scanner; paper-manual keeps actual identity; import resume/replay cannot move targets; missing input/source replacement and external-final semantics preserved. |
| Client scoring/norms | Known approved raw/conversion behavior unchanged; explicit norm/raw lineage; raw correction invalidates applicable readiness; finalized correction remains held. |
| Paper/OMR | Nonordinal opaque mapping survives saved preview → actual acceptance → production raw score; stale/retake/current proof and key/media/custody/page-set denials remain applicable. |
| Logistics | Real no-kit create/assign/publish/early Start/attendance/Close; capacity/attendance changed races, one ledger, preserved queues and default-off advanced behavior. |
| Results | Two sittings never cross-select; unready/unauthorized stays unavailable; selected released snapshot/bytes and typed scale remain correct. |

Tests accompany each changed seam, not every conceivable category per test. Use existing affected tests and a new regression only for a real uncovered risk. Parent runs PostgreSQL constraint/changed-race checks at those seams, scoped formatting once writers settle, one necessary integrated build, then actual Compose/browser proof. A source review, static validation or previously passing test is not a new runtime result.

## Risks / Trade-offs

- Thin UI over unchanged overcoupling → public draft revision plus one saved selection/map authority; no duplicate lifecycle, generic facade or copy of scoring rules.
- Disposable development data hides a protected dependency → explicit row/reference inventory and isolated rehearsal; no broad purge or invented correspondence.
- Locked does not mean recognized/qualified → independent operation policy, canonical evidence and source/physical holds.
- Existing real Setup lacks declarations → select/save with precise issues, block incomplete Lock and use a reviewed rule-preserving successor rather than fabricate metadata.
- Broad result audit becomes unrelated rewrite → verify-first consumers and concrete changed selector/fingerprint only.
- Previous evidence is mistaken for present green state → preserve its date/command and rerun only affected connected paths after integration.

## Migration Plan

1. Complete 11.1 schema/caller/data disposition and exact before-vectors; keep shared source/data and concurrent changes intact. Record pending jobs and actual private migration state.
2. Implement Cut 1 with minimal additive corrections, fresh isolated migration/constraint proof and real Save/Lock/Edit behavior. Any approved development-row cleanup is separately rehearsed and scoped; no shared reset/reseed/down migration.
3. Complete binding/scoring/import and applicable paper/OMR cuts through shared authorities. Remove obsolete new-work callers/aliases only after migration. Keep dependent ingress closed until its acceptance passes.
4. Finish/verify no-kit logistics, then exact downstream results and concrete shared callers. Hold obsolete queued payloads with explicit disposition; no generic historical queue rescue.
5. Parent completes connected checks/browser, retained-data comparison and a useful isolated synthetic demo. HANDOFF records actual credentials, recreated state/commands, migrations and holds. External source/rights, physical qualification and D-043 remain separate.

Rollback holds affected ingress/jobs and preserves committed configuration/input/result/evidence. Restore old code only if it cannot reinterpret new data; otherwise forward-fix with the affected path held. No compatibility alias or destructive down migration substitutes for a safe cutover.

## Open Questions and implementation stops

The product workflow and five-cut sequence are approved. Task 11.1 is a bounded engineering/data gate: exact disposable dependency closure, actual migration/source drift, existing parent tuples/lock edges and the minimal storage correction must be recorded before code. Stop only the dependent action when a retained protected row or missing actual-use identity cannot be resolved. Substantial new workflows, new source/retake/correction permission and new advanced activation still require founder approval. Do not reopen the whole architecture or ask the founder for facts available in code/schema.

## AD-13 — Founder-approved bounded formulas, item scope and advising derivation (2026-10-18)

The approved [formula-scoring-spec.md](formula-scoring-spec.md) extends this owner with Excel-style bounded raw arithmetic, stable selected-item counts, synthetic draft examples and exact finalized-result explanations. It supersedes the predecessor's blanket formula-language exclusion for this bounded grammar only; no spreadsheet runtime, arbitrary evaluation, new operational permissions or normative-science claim is authorized.

Legacy evidence: `legacy_codebase/application/resources/js/Pages/Admin/AptitudeAreas/Edit.svelte` exposes a formula textarea, table paste/copy and sample calculation. Preserve those useful interaction patterns inside the current Test Setup modal/tabs; reject legacy executable/normalized conversion semantics. This change computes raw metrics before the separately governed norm lookup, not a replacement percentile formula.

Trace: FR-017–019, FR-039–041 and FR-065; BR-005/007/018/030/035; TIS-S01/S03/S05/S07 from the predecessor TRACE. Current stories: formula/subset draft authoring → existing Save/approve/Lock owners; accepted exact-sitting inputs → existing raw acceptance/finalization; advising explanation → existing scoped selected-result query. Page states include invalid syntax/subset, missing input, coverage gap, stale/conflict, unauthorized, immutable locked, unavailable historical lineage and external converted-only result.

Formula dependencies remain explicit and same-version/sitting. Parent integrates algorithm identity, immutable payload shape and component revision snapshots; null columns alone do not prove compatibility. Conservative interval ranges are not exact attainability. Decimal-grid norm coverage/generation must not truncate weighted results. Synthetic examples are distinctly owned draft records; existing founder drafts, approved OASIS versions, protected materials and shared runtime data remain untouched. All acceptance evidence is recorded after actual integration checks, not inferred from agent completion.

## AD-14 — Mock preparation acknowledgment and separate scanner tab (2026-10-19)

Founder requests a separate scanner tab while retaining the existing mock preparation page. The public Kit2 initial guide projects pages/count/pattern but not the separately returned manifest hash. A rendered guide is therefore not launch acknowledgment: fetch the existing read-only guide endpoint unless the initial guide includes its exact hash and matching configuration. Disable Launch while guide refresh is pending; retain the exact config/hash check and backend stale rejection.

Reserve the new tab synchronously from explicit Launch/Resume, detach its opener, then navigate only to the exact Kit plus acknowledged public run URL. A blocked popup creates no rehearsal; rejected launch closes the blank tab and preserves setup/error. Keep the acknowledged run locally for explicit Resume without duplicate creation. Merely discovering an open run does not replace preparation; only an explicit `run_public_id` URL hydrates the scanner. Back removes that parameter and retains the run's acknowledged projection.

No authorization, receipt, scoring, acceptance, norm, source, physical qualification or official-result policy changes. This is bounded wiring of the existing isolated rehearsal, not proof that a Candidate Kit is production eligible.

Actual compiled Kit2 launch exposed three further connected seams. An optional complete material attachment does not change approved `omr_applicable`; only mock purpose uses the existing `rehearsal` operation, while acceptance and production keep `omr`. Uploaded canonical references can carry registration/QR policy in the recognized `nexiam.omr.canonical-artifact-set.v1`; read both explicit policy locations and reject conflicts, retaining page/hash checks and the uploaded-original reproduction prohibition. Do not rewrite immutable material rows to duplicate metadata.

Keep the full shading guide on its existing authenticated exact-run guide endpoint, not duplicated inside every workbench snapshot. Its nested page/instance/instruction/token structure exceeded the client's bounded projection depth. Remove the unused embedded copy and its assembly work rather than raising safety limits. The actual Kit2 GET now passes the same client validator that rejected the old payload.

At the AD-14 investigation checkpoint, the zero-subtest external-only profile kind was a coverage gap, not implementation authority. Prospective AD-15 now plans that kind after founder approval to record the plan; existing application validation remains unchanged until implementation. Never manufacture a dummy subtest, source or norm. Optional attachments remain rehearsal-only unless approved metric contracts permit OMR; production raw→conversion/finalization and source/physical acceptance retain their separate gates.

## AD-15 — Pure Aptitude Final Scores, connected consumer plan (2026-10-19)

### Status, goal and boundary

Founder reconfirmed the three scoring journeys and authorized connected continuation on 2026-10-20. Tasks20.1–20.9 remain unimplemented; the generic scanner route repair and existing two-tab proof do not complete them. Execute against refreshed isolated source/runtime, not by restoring the preserved patch into the public bind mount. Scope remains one complete final-only path, preserving raw/manual-final/qualified OMR behavior and independent activation gates. Current sequence and source evidence: `docs/planning/SCORING-IMPORT-OMR-INTEGRATION-PLAN.md` §8.

Staff may use a minimal named/versioned score definition containing the six explicitly selected institutional aptitude constructs and their final PR contract without authoring subtests, questions, raw formulas or local norm tables. Reuse the existing Setup→locked Kit→assignment/administration→conversion revision→finalized ResultSet→document/release chain. Not Kit-less scoring. Existing raw profiles, their current external-final entry alternative, raw formulas, norms, OMR and session lifecycle retain their meaning.

Trace: FR-017–019, FR-039–041/065; BR-005/007/018/030/035; GF-21/GF-22; existing D-043 correction and D-080 disclosure boundaries. Legacy `resources/js/Pages/Grading/ScoreInput.svelte:108–137` preserves the configured-aptitude/manual-final entry shape; `Portal/Dashboard.svelte:99–105` and `Release/ResultSheet.svelte:43–116` are document-flow evidence, not authority to copy legacy zero defaults or executable formulas. Current stories are F1 zero-subtest final definition, F2 scheduled/direct final entry, F3 external-result explanation, F4 exact final-only documents/released views; capability scenarios below are their Given/When/Then contracts.

### Source findings that must be resolved, not assumed away

| Seam | Current evidence / required disposition |
| --- | --- |
| `TestInstrumentProfileValidator::assertApprovable`, `normalizeMetrics`; `SaveTestInstrumentDraftRequest`; metric PostgreSQL rule CHECK | Requires subtests and raw-rule kinds. Add a real external-final declaration, not a recorded-measure/dummy-subtest workaround |
| `SaveTestKitTestSetup::handle:253–336`, `receiptResult`; `TestKitTestSetupQuery` | Kit-bound save always creates/saves/selects a Norm Package and requires numeric norm receipt IDs. Make norms genuinely inapplicable for final-only work, including null-safe result/audit/query contracts |
| Both `TestInstruments/TestInstrumentEditor`/aptitude modal and `TestKits/TestSetup`/shared aptitude card | Raw formula/subtest/table assumptions and metadata under the Subtests tab. Keep shared identity/source details reachable; final-only rows must not say Needs Formula/Table |
| `ComputeSetupReadinessQuery::omr:713–742` | Calls default OMR eligibility even for no-paper Kits. Derive readiness from the requested approved final-only operation rather than scanner applicability |
| `CreateDirectAssessmentCohort:111`, `BindAssessmentAdministration`, `RecordScores` | Direct creation currently binds `manual` raw operation. Final-only creation/entry must use `external_final`, with manual/import acquisition provenance retained separately |
| `GradingScoreController:337,466–469`; `ClearScores:57`; `GradingController:322–383` | Provenance map is cast to string; initial empty entry defaults raw; internal cleared state is raw-named; roster already reads typed finals. Restore exact attribution, derive available entry mode, use final-only pending labels, reuse correct typed progress rather than manufacture ScoreRecords |
| `ResolvedImportContract`, `StageImportBatch`, score/all-in-one/multi-session commit and resume callers | Current score payload is raw metric/value. Freeze explicit typed-final mode/scale/source and exact Kit/session in staged metadata; no numeric/header guess or old raw-CSV reinterpretation |
| `AssignDirectAssessmentSession:105`, used by all-in-one commit and `ResumeGuidanceIngestionBatch` before score save | Hardcodes raw `import` binding and freezes it in `procedure_snapshot_json.operation`; same-Kit reuse will not repair that later. Derive/pass `external_final` before the initial final-only binding and retain import separately as acquisition provenance |
| `ConsultationScoreProjection`, `ApplicantAdmissionSupport`; applicant controller/results and Program Head projections | External finals can inherit raw-derived classification; student values display `/100`; broad series props include unrendered raw/source fields; applicant live projection is not pinned to the released PDF result. Make origin/scale/disclosure/selection explicit |
| `ResultSheetDataProvider:161–208,234–289,341–400`, placeholder service, builder/canvas | Attempt-wide lookup/legacy raw fallback, missing overall/row pct→0, and fixed Raw Score/Descriptive Rating tables. Use exact selected frozen finals, availability states and final-only presentation |
| ScoreRecord-only reports/candidate aggregates; aptitude-plus-GWA model | Do not invent raw rows or average PRs into old pass cutoffs. Existing supported PR feature mappings remain usable; raw-only statistics require explicit not-applicable/exclusion, not false zero/failure |

These are source findings unless the dated HANDOFF records an exercised observation. The current direct-final form and prior zero-subtest rejection do not prove the new connected journey.

### Decision 1 — One new metric declaration, no duplicate mode system

Extend existing `TestInstrumentMetric::rule_kind` with `external_final` and its PostgreSQL closed-rule CHECK through a new forward migration. Derive a final-only definition from a nonempty set of exclusively external-final metrics; do not persist a redundant institution/profile toggle or introduce a second result table/engine. A pure final-only definition has the six deliberately selected unique construct bindings, stable metric codes/names, required PR outputs and explicit numeric precision; no duplicate construct binding or mixed raw/external-final metric definition is accepted by this cut.

For these metrics: subtest/inputs/item scope/formula/raw bounds are absent; required resources are empty; manual/import acquisition is declared and OMR is forbidden. Use the existing source/resource contract with the external-final rule identifying what is acquired. PR is numeric0–100 at the declared precision, not percent correct; the new path does not add stanine/category support. Shared normalized profile/manifest/required-metric snapshots carry the exact declaration. Existing rule kinds and raw-profile validation remain unchanged.

Final-only approval requires a named exact definition, actual source/authority and permitted-use/intake-procedure references, construct/scale completeness and existing review/approval capability. Publisher/edition/language fields describe an actual instrument only where applicable; do not invent publisher metadata or demand a proprietary raw-scoring method merely to approve receipt of external finals. A report/source must actually declare percentile rank; a generic0–100 mark is not silently PR. Empty-resource applicability means NEXIAM requires no scoring-paper artifacts; it does not assert that the external examination itself used no paper.

Alternative rejected: globally relaxing the existing subtest requirement, storing fake raw maxima, or treating the existing UI tab as a new definition contract. Those approaches leave downstream consumers unable to distinguish not-applicable raw data.

### Decision 2 — Existing authoring, Kit and session surfaces

Both existing editors offer the final-only choice when authoring the definition; its aptitude rows edit construct/name/required PR precision rather than raw rules. Keep shared identity/source details accessible outside the conditional Subtests section. Hide subtests/items/formulas/norm grids/simulators for final-only work. Do not silently delete an already populated raw draft when changing kind; use a deliberately new definition or existing explicit successor/clear-confirmation semantics before saving incompatible draft changes.

Standalone and Kit-bound Save must save/reopen final-only definitions without creating an empty Norm Package. Their operation receipts, audit payloads, selection revision checks and queries must permit an actually absent norm while keeping raw-mode norm behavior. Kit Save/Lock/Activate reuses existing owners and exact schema-3 composition with no material/map/receipt; no-scanner readiness is a valid state, not a failed rehearsal. Retain the three component cards with N/A and omit their inapplicable actions.

Session creation/edit pins that exact Kit/profile without a Booklet. Candidate selection remains draft intent; new accepted scoring still needs Active eligibility. Existing no-Kit logistics may publish/conduct/close before a later explicit eligible final-only binding; never choose a sole/latest Kit automatically. Simple capacity and authorized assigned seating remain logistical choices, not evidence of paper use. Direct Assessment binds the final operation through the same authority. No new session state or alternate attendance/Close workflow is needed.

Per-session/per-Kit final-only surfaces hide raw, norm and OMR actions and reject their incompatible commands server-side. Do not add a global OMR switch or remove an authorized operator's other applicable scanner work. Preserve source/capability-driven access to existing raw/OMR paths.

Founder clarification (2026-10-20): these are three coexisting journeys, not exclusive institution modes. Implementation must offer final-only versus calculation from raw inputs in the existing Test Setup UI; derive that meaning from versioned metric declarations, not a redundant Kit toggle. A raw setup retains both permitted scoring tabs; OMR adds qualified acquisition to applicable raw setups. Missing formulas/norms are an incomplete raw setup, never an automatic final-only fallback. Successful Mock does not confer production-scoring eligibility.


### Decision 3 — Entry, import, clear and finalization

Default new final-only entry to the existing `manual_converted` action before the first score exists; offer only Aptitude Final Scores for that definition. Submit every required PR with explicit external attribution atomically, preserving zero as a real supplied value. No raw result revision, fabricated norm or shadow ScoreRecord is created. Existing raw-profile external entry remains available.

Restore keyed per-metric provenance faithfully on reopen. A common-source input may populate all rows only by explicit staff intent; distinct saved references must not collapse into `Array` or be silently overwritten by a shared field. Store manual/import acquisition context in provenance while retaining the established external-final result source, not a new scoring engine.

For existing import surfaces, the selected definition determines a frozen explicit final-versus-raw contract before analysis/staging. Include exact output scale, provenance, metric/construct mapping, target Kit and per-row target sitting; run the same typed-final validation at commit/resume. Change every affected score-only/all-in-one/multi-session adapter or reject an incompatible operation before staging; completion requires the supported existing score-bearing modes to work, not a late silent drop. Existing raw CSV semantics do not change.

Include the pre-score sitting producer `AssignDirectAssessmentSession`, not only the commit adapters. All-in-one and Guidance resume call it before `RecordScores`; it must create a final-only binding with `procedure_snapshot_json.operation=external_final` at inception. A later same-Kit `RecordScores` call cannot be relied on to rewrite an already frozen raw-import operation. Verify the stored operation after normal all-in-one commit and completed-session/multi-session Guidance resume while keeping the acquisition channel `import`.

Use existing grading progress and shared completeness/finalization owners. Missing finals cannot become ready because raw work is absent; complete external finals need no raw/norm rows. Clear supersedes the current final and displays Awaiting final scores using the existing internal state model. Allowed pre-final edits retain revision history; finalized corrections remain D-043-gated. Finalization freezes exact typed outputs, external source/provenance, sitting/profile/Kit identity and an empty raw vector for this new kind.

### Decision 4 — Explain the result actually recorded

The selected finalized conversion source, not a profile's old raw-rule category, determines result origin. Reuse the existing typed-result query/projection seam with value/scale, `origin=external_final`, and `calculation_state=not_calculated_locally`. A genuinely internally calculated result with absent frozen lineage is `unavailable`, not reclassified as an external final. No new generic projection framework is required.

Guidance's existing detail table shows the supplied PR and attributable staff-only source plus: “Externally supplied final score. No subtest calculation was performed in NEXIAM; calculation details were not supplied.” Do not invent components/norm tables or classify a supplied General Ability/Manual Dexterity final as locally derived. Preserve actual frozen raw/formula explanations on their existing paths.

The existing applicant Results table and eligible academic released view receive an explicit safe row allowlist: construct label, value, PR scale, generic external-final origin/method note and existing release state. Do not serialize staff references, actor/Kit/internal result IDs, raw/capture provenance or norm/formula data merely because the component ignores them. Use PR notation, not percent correct or `/100`. Retain all own-applicant/D-080/release/hold checks and show nothing before release.

Bind the applicant inline table and released academic score view to the exact result identity frozen in the current authorized released document/result, not a new live attempt-wide projection. Internal selectors may use result IDs, but applicant props need not expose them. Staff pre-release advising retains its independently authorized exact selected sitting. TabFM's course compatibility is a downstream advisory calculation, not the method that produced an aptitude PR.

### Decision 5 — Existing document tags, truthful availability

Preserve supported existing construct aliases and `scores_rows`; do not publish the provider's unregistered metric-code/scale payload as a new placeholder family. New final-only results use explicit construct bindings, not aptitude names or `_RAW` suffix guesses. Keep valid PR0 visible.

| Tag/presentation | Final-only contract |
| --- | --- |
| Supported aptitude bare/`_rating` aliases | Same exact construct's supplied final value; descriptions/PR presentation must not pretend the numeric PR is an invented descriptive category |
| Supported aptitude `_pct` aliases | Existing percentile-display semantics from an available supplied PR; missing stays blank, valid0 stays0, established formatting precision is not silently redefined |
| Supported `_raw` aliases | Blank because raw is not applicable; never borrow an attempt-wide ScoreRecord or output0/max0 |
| `overall_pct`; `overall`, `pct`, `total`, `gen_ability` | Existing binding may use an explicitly defined supplied overall/General Ability metric; otherwise blank/unavailable, never a fabricated six-PR average |
| System-owned builder `score_table` and its canvas/HTML renderer | Adapt final-only headers/columns to aptitude/final score/PR without raw examples; raw-mode tables stay unchanged |
| Authored HTML `scores_rows` | Preserve the existing three-cell row shape: aptitude, blank raw cell, supplied final. The tag owns body rows, not the enclosing table header; static headings require owner review and a context warning |
| Word/HTML tables with per-aptitude tags | Final tags fill normally and raw cells remain blank; no automatic template rewrite. Static Word and authored HTML headings/column structure remain template-owned |

Use the exact selected finalized result-set/administration/session in `ResultSheetDataProvider`; missing raw or final data in that result cannot fall back to another sitting/legacy row. The same selected data feeds Word, HTML and builder rendering. Provide an additive non-blocking preview/context warning for raw-only fields, raw-oriented static table headings or an unavailable overall in a final-only document, using existing diagnostics rather than a new template eligibility framework. Only builder-owned tables may adapt headers/columns automatically; `scores_rows` replacement must not rewrite arbitrary authored HTML or silently produce rows incompatible with its existing three-column structure. Use an owner-reviewed suitably labeled template for acceptance/issuance; static wording is not certified correct merely because tags render. Unknown/malformed tags retain normal rejection. Keep frozen document/template/PDF/notification bytes unchanged after issuance.

### Decision 6 — Downstream integration without changing scientific policy

Map approved external PRs to the same six canonical construct/features consumed by existing aptitude-plus-GWA admission support. Preserve value/scale/missingness and independent GWA; no calibration, profile count, cutoff, benchmark publication or quota/admission decision change. Unsupported or missing source/scale/mapping stays unavailable. Academic candidate-list aggregates and reports that read only ScoreRecords must not label a valid final-only applicant unscored or failed solely because no raw row exists: use the applicable typed-result fact for score availability, and explicitly exclude/not-applicable any raw-only average/pass/distribution statistic. Do not manufacture ScoreRecords or extend old raw cutoffs to PRs.

Review release readiness, print orchestration, document tags, applicant/academic views, notifications, reports and assistant consumers only at their changed selection/value/readiness seams. Existing release/physical-print/clearance rules remain; finalization alone does not issue a result.

### Implementation order, acceptance and open prerequisites

Tasks20.1–20.9 are the execution order: definition/storage→both editors/no-norm bridge→Kit/session/direct readiness→entry/finalization→imports→explanations/release-safe projections→documents/tags→downstream seams→connected proof. This sequencing is a plan, not a claim of independent deployment readiness at an intermediate step.

Completion requires real isolated Compose journeys for scheduled and Direct Assessment final-only work, editable six-PR save/reopen/clear/resave/finalize, typed-final import/review/resume, actual Word/HTML/PDF and canvas output, release and student/academic displays at desktop390px/narrow widths, and affected existing raw/formula/OMR regressions. Include valid zero, missing/invalid scale, no source, no raw/norm/material rows, two sittings, a later current result versus an earlier released document, and source privacy at serialized-prop level. Use current test seams, not broad fixture repair or fake acceptance receipts.

Real institutional source/scale/use approval remains required before institutional use; synthetic fixtures prove software only. No unresolved product choice is delegated to implementation: new path is PR-only, existing construct tags suffice, builder-owned final-only tables omit raw columns while authored HTML/Word retains its reviewed structure, and raw-only reports use explicit N/A/exclusion rather than a new passing policy. Exact migration/schema applicability, current source and test target safety must be refreshed at task20.1. No implementation, shared seed/reset, source certification or full integration assurance is authorized/claimed by saving this plan.

### Planning review record — not runtime assurance

Two independent read-only integration-plan reviews identified two material omissions: authored HTML headings cannot be adapted by a body-row placeholder alone, and the import-side `AssignDirectAssessmentSession` producer freezes its operation before score recording. Parent confirmed each boundary in current source and amended Decision5/task20.7/document scenarios for template ownership, and Decision3/task20.5/import scenarios for the initial external-final binding. The reviews did not run application code or approve a deployed feature. Strict OpenSpec validation checks the amended artifacts; implementation tasks20.1–20.9 remain unchecked and connected runtime/rendering/privacy/regression evidence is still required.

## AD-16 — Final Kit presentation refinement (founder-approved 2026-10-21)

Preserve the three existing component cards and all lifecycle/qualification rules. Test Setup occupies approximately half the wide-screen layout and owns only the scoring-definition label. Answer Sheet and Question Booklet share the other half as paired paper materials, with the existing paper trial/readiness presentation in that group, never on Test Setup. Smaller viewports stack the groups and then the material cards without horizontal overflow. Final-only contexts retain both material cards as Not applicable with no inapplicable configuration/trial actions.

Expose the existing read-only version-history links near the Kit header rather than inside More; inspection must not activate or rebind anything. The index remains one family row with a latest-version summary. Save retains an editable preparation, while Lock creates an immutable numbered version only when its applicable requirements are complete. A partial paper selection is not labeled a complete/qualified version, and historical trial success is not inferred from lifecycle status. No new savepoint, fallback, scoring or OMR workflow is introduced.

Acceptance: given raw and final-only Kits, desktop presents a balanced Test Setup/paper-pair hierarchy and mobile stacks without overflow; given an existing version history, version navigation performs only inspection; given incomplete preparation, existing Save/Lock eligibility and explanations remain authoritative.


## AD-17 — Session fast entry and scoring-focused summary (founder-approved continuation 2026-10-21)

This bounded extension implements the previously separate Cut E under this owner. Legacy `Pages/Grading/Session.svelte` supplies the preserved roster → individual-input shape and scored/total evidence; current attendance cards are replaced by Scored / Not scored from the existing unfiltered eligible roster counters. Eligibility, detailed row progress and finalization remain unchanged. Trace: IMPACT AC-04, REQ-GRD-001–006, E2-S10/S11, P-GRD-01/02, the existing FR-039–041 and BR-030/035/068/071/072 crosswalk, GF-21 authorization/GF-22 page-state contracts, operation-scoped-assessment-use requirements and integration-plan Cut E. No OMR, PDF, admission, template-export or Kit lifecycle expansion.

An alternate Fast entry mode remains on the existing session page. Each applicant row consumes the same exact individual scoring projection and submits through `RecordScores`; there is no global catalog, fixed column count or new scoring engine. Raw profiles retain raw and permitted final entry; final-only profiles expose finals only. Computed raw cells remain read-only, source references remain per metric, valid zero remains numeric zero, and norms/OMR replacement reasons follow the existing contract. Individually frozen results remain read-only even in an open batch.

Transport: existing individual GET may return its authorized scoring props as JSON; existing score PUT may return JSON for row callers while preserving normal Inertia redirects. A row baseline identifies its exact sitting/binding/Kit/current raw and conversion state. The canonical transaction checks this baseline before mutation, not an unrelated applicant's batch revision. Exact authorized successful retries retain existing operation identity and payload conflict checks; stale writes cannot silently overwrite intervening manual/import/OMR/clear/conversion work. Permission, scope, roster, freeze, audit and existing domain validation remain authoritative.

Interaction: Tab/Shift+Tab follow native editable controls; Enter advances without autosave; Ctrl/Cmd+Enter explicitly invokes Save applicant row. Each row reports loading, unchanged, unsaved, saving, saved, validation failure, uncertain failure or conflict. Validation focuses the first invalid control and preserves the row draft. A successful row survives another row's failure. An uncertain save retains the original operation key and payload for retry; editing cannot silently reuse that key with new values. Conflict requires explicit reload/review, not forced overwrite. Navigation/filter/mode changes warn about dirty rows; browser reload uses its native unsaved warning. Reload discards unsaved edits after confirmation: no browser persistence, bulk paste or new spreadsheet dependency is included.

Acceptance: given eligible scored and pending applicants plus excluded attendance records, the two summary counts reflect the full eligible roster regardless of filters; given an exact raw or final-only contract, keyboard entry and explicit row Save preserve values/source/precision and reload correctly; given intervening writes or individual freeze, stale/locked saves fail without changes; given another dirty row, saving or failing this row preserves that draft. Compiled desktop/390px proof must show contained table scrolling, usable feedback and no page overflow. Tests/browser work use isolated Compose data only; no shared reset, public score write or automatic deployment.

