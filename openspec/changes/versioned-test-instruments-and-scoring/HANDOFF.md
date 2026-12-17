# Versioned test instruments and scoring — implementation handoff

**Status: Implementation Milestones 0–4 and Dual-Mode Subtest/Aptitude Scoring + Dynamic Search/Filter Slices 0–7 are complete for this delivery.** R1–R12 broader cross-repo recovery and E1–E3 external holds remain as documented below.
**Date:** 2026-10-11 (Updated from 2026-10-07).

The 2026-10-11 implementation update delivers the founder-approved **Single Score per Aptitude Area (No-Stanine)** cutover, **Dual-Mode Manual Scoring (`Subtest Raw Auto-Convert` vs. `Direct Final / Converted`)**, **Hybrid OMR + Manual Subtest Coexistence** (fixing all 8 reviewer-identified blockers in `ConfirmOmrCaptureBatch`, `AcceptAssessmentRawResults`, `RecordScores`, `ClearScores`, `GradingController`, and `FinalizeGradingSession`), and **Dynamic Examinee Search + Filter Toolbars** across `/grading`, `/grading/sessions/{id}`, and `/grading/sessions/{id}/attempts/{attempt}`. Verified by **35 passed Pest tests (345 assertions)** across 7 feature test files, **26 passed Vitest tests** across 2 frontend search test files, and clean Pint formatting.
## 1. Read order and authority

1. `proposal.md`: scope and confirmed direction.
2. `design.md`: boundaries, finite rule kinds, proposed persistence/interfaces, safe rollout and evidence holds.
3. `TRACE.md`: current producers/consumers, legacy disposition and TIS-S01–07 stories/page states.
4. `specs/test-instrument-profiles/spec.md`, `assessment-raw-results/spec.md`, `versioned-norm-conversion/spec.md`, `typed-assessment-result-lifecycle/spec.md`: testable behavior contracts.
5. `tasks.md`: phased dependencies and activation gates.
6. Root `GLOSSARY.md`: settled domain vocabulary; master-reference/project-context record partial implementation and recovery status.

This change owns the proposed instrument/scoring semantic cut. The active OMR dual-mode change still owns source/geometry/identity/capture/provenance/qualification and uploaded-original no-reproduction. Secure Booklet/Set, imports, reports, documents/release, consultation and admission-support retain their unrelated authority; their affected contracts/callers must be explicitly reconciled before each recovery implementation. No new Xiam mutation or provider access is granted.

## 2. Founder decisions and planning verdict

- Use **test section/subtest**, such as Vocabulary—not domain one, not a physical mapping block, not an aptitude construct.
- Plan a bounded, versioned profile instead of global OASIS-specific branches; authorized Guidance staff manage draft/approval versions, without executable formulas.
- Retain complete reviewed raw subtests/measurements incrementally while other required raw work or official norms are missing. Missing metrics/composites remain incomplete/unavailable, not zero; the administration stays `raw_incomplete` until all required raw work is complete, then **Awaiting norm conversion** while required conversions are missing.
- Missing required approved conversions block grading finalization, release and percentile-based model use. Raw acceptance and conversion do not automatically prepare/release normative documents.
- Preserve historical sheets, keys, captures, score outputs, documents and releases; no silent retyping/recalculation. Every new path cuts over to typed metric/scale identity.
- Official OASIS form/counts/scoring/composite/dexterity/norm data remain unverified examples, not institution-ready configuration.

Founder selected **Accept handoff** on 2026-10-06 after the UI clarification; planning/shared-understanding gate 1.1 is complete. Some code already exists, but scoped recovery acceptance remains open. D-043 post-finalization institutional correction remains blocked until the office's authority/withdrawal procedure is established.

## 3. What the traces established

Earlier source review documented area-bound Studio/native labels, aptitude-grouped Booklet behavior, legacy manual limits/finalization checks, and numeric conversion/consumer paths. These are source-derived descriptions of reviewed code, not proof that a current browser or live operation exercised those outcomes. Raw-result persistence/action code now exists, but shared manual/import/OMR authority, invalidation and caller cutover are not established end to end.

Prior review suggestions that exceeded evidence—including dexterity apparatus/procedure, school-year norm groups, endpoints, counts, mappings and formulas—are not promoted as OASIS facts. The corrected publisher-source evidence boundary is linked in §4; source-dependent assertions remain hypotheses until authorized evidence is reviewed.

## 4. OASIS evidence boundary and protected demo

The corrected source review is [`docs/greenfield-foundation/evidence/oasis-source-and-seed-readiness-2026-10-07.md`](../../../docs/greenfield-foundation/evidence/oasis-source-and-seed-readiness-2026-10-07.md). It inspected publisher product listings, not the manual or scoring/norm tables. Verified public metadata includes publisher PRO-ED Inc., author Randall M. Parker, product IDs, six named aptitude scores, kit contents, testing-time range, norming-sample statement and intended audience as stated in the listings. It does **not** establish item counts, maxima, number/mapping of administered subtests, General Ability formula, timing by section, scoring keys/rules, dexterity procedure, norm tables/applicability/endpoints, rights to digitize/store, or OMR compatibility.

Keep the OASIS catalog draft distinctly unapproved and institution-ineligible. If software needs conversion data, use a separate explicitly synthetic fixed-table demo fixture; synthetic values prove software wiring only, not psychometrics or scientific validity.

The protected synthetic demo is allowed a complete software rehearsal only through ordinary fresh-authorized Actions scoped to immutable demo profiles/packages and demo identities/assignments. It must be impossible to use that provenance with institutional applicants, rosters, publication, release, reports or model evidence. Do not relabel a synthetic artifact, bypass authorization, seed guessed OASIS structure as fact, or treat an institutional rejection as proof of demo behavior.

No resets/seeds were executed by this planning update. HANDOFF §7 records existing developer identities/commands from the prior feature handoff; implementation work should reuse those approved entries and add exact current demo starting state and URLs there. Demo refresh must be source-aware and idempotent, preserve unrelated/institutional history, and avoid duplicate receipts/revisions. Never put credentials in temporary notes.

## 5. Recovery status and gates

The finite R1–R12 dependency graph, FR/GF/story/acceptance matrix, seed start states, Action/HTTP seams, browser acceptance, reviewer checkpoint, caller inventory, and deploy/rollback plan are in [`design.md` §11](design.md#11-recovery-graph-and-finite-implementation-contract--2026-10-07) and [`tasks.md`](tasks.md). Every recovery ticket is pending. E1–E3 are operation-specific external gates, not blanket blocks on synthetic software work:

- **E1:** authorized official source/manual/form/scoring/key/procedure/rights/norm/applicability/transcription/worked examples and corresponding report/model approval.
- **E2:** genuine physical OMR qualification under the owning OMR change; requires E1 plus R7 for institutional OMR. Synthetic digital OMR does not satisfy it.
- **E3:** approved D-043 correction/withdrawal/reopen/current-pointer and delivery consequences; gates post-finalization institutional correction only.

No official OASIS activation, institutional scoring eligibility, report criterion, psychometric validation, or genuine physical qualification is claimed.

## 6. Required future acceptance evidence

The original acceptance themes remain binding and are expanded by R1–R12:

| Boundary | Required proof |
|---|---|
| Subtest/physical item identity | Repeated local numbers remain distinct; multi-page subtest exact item/key map; swapped identities fail independent of counts |
| Versioning/scope | Fresh authority and resource scope; approved content immutable; stale revision/idempotency conflict; catalog changes cannot mutate pinned requirements |
| Observation validity | Reviewed located blank vs missing/ambiguous/stale rows/pages; invalid/unadministered measures are not zero |
| Raw authority | Manual/import/reviewed OMR share exact source-aware Action; no manual fabrication of item evidence |
| Composite validity | Same-administration compatible components; correction invalidates all current dependents |
| Raw-only workflow | Durable demo raw pending state; finalization/document/release/model gates stay blocked when conversion absent |
| Norm validity | Exact applicability/form/metric, coverage/endpoints, stale dependency, confidentiality; synthetic package is demo-only |
| Scale discipline | Stanine/raw/opaque data never become percentile; unsupported values/criteria remain unavailable |
| History/correction | Old artifact/result/document hashes unchanged; successor is attributable; D-043 institutional hold honored |
| Confidentiality | Keys/tables absent from Applicant/PH/Registrar/Proctor/AI/detector/log projections |
| Physical validity | Only owning OMR change's genuine stock/device/custody/page/mode evidence can qualify institutional OMR |

Each phase requires focused HTTP/Action contract tests and actual UI/browser acceptance; a test does not prove the UI and a browser smoke does not prove transaction/authz behavior. Reviewer checkpoint gates the next phase. R12 proves a synthetic software rehearsal only.

## 7. Developer baseline and existing smoke identities

Existing seed credentials and documented reset/seeder commands remain in the feature handoff recorded at `../omr-dual-mode-and-flexible-paper-lifecycle/HANDOFF.md:108-145`; reuse that source rather than duplicating credentials in temporary handoffs. Guidance staff: `guidance.counselor@nexiam.test` / `password`. Existing applicant identity: access key `DEMO-ACPT`, birthdate `2003-09-25` (email is not portal credential). These are prior documented seed identities, not credentials newly verified by this planning session.

Previously documented URLs include `/setup/test-instruments`, `/setup/exam-materials/answer-sheets`, `/setup/exam-materials/booklets`, `/grading`, `/applicant/login`, and `/setup/norm-packages`. The Norm packages route and list/create/edit/detail/approval pages now exist in source, but no authenticated browser check was performed for this update. IDs are database-state-specific and historical scaffolds do not prove qualified institutional paper. No destructive reset, migration, or seeder command was run.

On an authorized disposable Compose database, run from `system/`:

`docker compose exec -T app php artisan foundation:reset --force --no-interaction`

Then seed the synthetic instrument/norm fixture:

`docker compose exec -T app php artisan db:seed --class=Database\\Seeders\\TestInstrumentDemoSeeder --no-interaction`

The reset is destructive and MUST NOT be run against shared state. `TestInstrumentDemoSeeder` also updates OMR authoring Draft #7 if present; use only with a disposable database. This seeder creates authoring fixtures, not an applicant administration or full end-to-end result journey.

The source-defined expected norm state is package `OASIS3-NORM-DEMO`, marked synthetic, with approved version 1 (`OASIS3_DEMO`) and fixed `percentile_rank`/`stanine` interval tables for five raw subtests plus `GENERAL_ABILITY_RAW`. Mapping values are explicitly synthetic software fixtures, not official norms or psychometric evidence. The package schema has no `name` column, so the human-readable fixture label is stored in the approved version's `display_name`. Existing seed credentials are listed above; staff surface: `/setup/norm-packages`. This seeder was not executed here, so no live database state is claimed.

## 8. Evidence record and current operational disposition

Reported historical focused output totals 30 tests / 367 assertions across seven files. Individual file totals previously recorded in the historical evidence record are evidence for those tested subparts only; do not derive false per-file counts or infer whole acceptance. Authenticated Chromium observed Test instruments authoring and separately observed Draft #7 in Answer Sheet Studio still displaying legacy Aptitude Areas with `test_instrument=null`. Source/review findings and browser facts are distinguished in `TRACE.md`; no unsupported client 404, blank-chart, or state-transition assertion is promoted.

Partial code evidence includes profile tables/authoring, binding persistence, result/raw/norm models/actions, and some focused tests. Norm package routes, controller/actions, and list/create/edit/detail pages now exist in source; the new named fixture seeder defines a synthetic approved norm package and typed interval tables. The result query and result-sheet projection consume finalized result-set data in source. Conversion applicability/invalidation, manual/import/OMR shared semantics, all consumer cutovers, typed document/report acceptance, and full demo rehearsal/history readback remain incomplete or unverified. R1–R12 acceptance and independent review remain open; external E gates remain blocked as individually described. No institutional readiness or end-to-end acceptance is claimed.

## 9. Current recovery handoff

For exact dependencies, finite acceptance and story/FR/GF mapping, use the R1–R12 table in `tasks.md`; it is the sole recovery graph. Each ticket requires a protected deterministic seed start state, HTTP/Action seam, and observed browser acceptance. Before the next phase, the reviewer must sign the design §11 checkpoint. Full caller inventory is in `TRACE.md` §4.

Implementation deployment must use Compose from `system/`, additive migrations, pre/post history and manifest/result hash comparison, and a rollback that disables new ingress/publication/current selection without deleting or rewriting history. No new key authority, per-item profile/table query, retake behavior or AI tool. E1–E3 must not block unrelated synthetic software work.


## 10. Operational execution order

Use the dependency graph in `design.md` §11 and acceptance rows in `tasks.md`. R1–R12 remain pending; E1–E3 remain independently blocked. The order follows prerequisites: R1 and R2 can proceed independently; R3 follows R1; R4 follows R3; R5 follows R1/R2/R4; R6 and R7 follow R5; R8 follows R1/R2; R9 follows R5/R8; R10 follows R2/R9; R11 follows R10; R12 follows R6/R7/R11.

Every ticket's seed start state, Action/HTTP seam and UI/browser acceptance is specified in `tasks.md`. Reuse existing seed credentials/commands from the owning OMR handoff (linked in §7); do not copy secrets into temporary notes or invent credentials. R1 must provide a demo-only test actor/profile/package and synthetic applicant/assignment identities with at least raw-pending and converted/finalized variants. Refresh only demo-owned state idempotently; no global reset or destructive history cleanup. No database-changing command was run for this planning update.

### Deterministic reviewer checkpoint

Before starting each next phase, submit the completed phase evidence to an independent reviewer and hold until disposition:

1. Exact code diff and task-to-FR/GF/story acceptance mapping.
2. Focused contract results for allowed, denied, stale, conflicting/replay, and source/dependency cases.
3. HTTP/Action seam and fresh authorization/resource scope evidence.
4. Seed command and clean expected starting state; actual actor and stable route names. Credentials stay in the approved existing seed section.
5. Actual browser viewport, URL, actions, and observed empty/success/denied/conflict/pending states (not inferred from tests).
6. Dependency/hash invalidation plus retained-history readback evidence.
7. Remaining E1/E2/E3 scope and explicit confirmation it did not contaminate synthetic evidence or block unrelated software work.

Reviewer approval is required before the next phase. R12 additionally requires Compose additive deployment, pre/post history/manifest/result hash comparison, and rollback that disables new ingress/publication/current-result selection without deleting or rewriting immutable data. R12 is synthetic software rehearsal only; it does not establish OASIS science, rights, institutional accuracy, or physical OMR qualification.
## 11. Published recovery issue index and next-session execution

The complete approved recovery scope is published under parent [#35 — Recover versioned test instruments and scoring end to end without claiming institutional activation](https://github.com/daviddatuX25/NEXIAM/issues/35). Published issue bodies carry the full actor stories, decisions, acceptance contracts, and evidence/policy gate criteria; this index is the canonical local entry point. Public GitHub may show a different revision of workspace files: local OpenSpec, design, tasks, TRACE, and corrected research remain authoritative. Issue publication is not implementation evidence or institutional activation.

| Issue | Scope | Native blockers | Status |
|---|---|---|---|
| [#36 R1](https://github.com/daviddatuX25/NEXIAM/issues/36) | Protected synthetic-only software rehearsal | None | Ready-for-agent |
| [#37 R2](https://github.com/daviddatuX25/NEXIAM/issues/37) | Fresh authority, shared finalization predicate, raw-only fences | None | Ready-for-agent |
| [#38 R3](https://github.com/daviddatuX25/NEXIAM/issues/38) | Studio profile/item identity | #36 | Ready-for-agent |
| [#39 R4](https://github.com/daviddatuX25/NEXIAM/issues/39) | Booklet/key/Set/admin pins | #38 | Ready-for-agent |
| [#40 R5](https://github.com/daviddatuX25/NEXIAM/issues/40) | Manual raw, source-aware correction and invalidation | #36, #37, #39 | Ready-for-agent |
| [#41 R6](https://github.com/daviddatuX25/NEXIAM/issues/41) | All score import modes and resume | #40 | Ready-for-agent |
| [#42 R7](https://github.com/daviddatuX25/NEXIAM/issues/42) | Reviewed OMR exact item scoring | #40 | Ready-for-agent |
| [#43 R8](https://github.com/daviddatuX25/NEXIAM/issues/43) | Confidential Norm packages workspace/cutover | #36, #37 | Ready-for-agent |
| [#44 R9](https://github.com/daviddatuX25/NEXIAM/issues/44) | Exact applicability and typed conversion | #40, #43 | Ready-for-agent |
| [#45 R10](https://github.com/daviddatuX25/NEXIAM/issues/45) | Selected finalized snapshots and consumer fences | #37, #44 | Ready-for-agent |
| [#46 R11](https://github.com/daviddatuX25/NEXIAM/issues/46) | Typed documents/reports, separate release | #45 | Ready-for-agent |
| [#47 R12](https://github.com/daviddatuX25/NEXIAM/issues/47) | Full synthetic rehearsal/history-safe deploy | #41, #42, #46 | Ready-for-agent |
| [#48 E1](https://github.com/daviddatuX25/NEXIAM/issues/48) | Official source, rights, rules, norms and decision evidence | External deliverables | Blocked; not ready-for-agent |
| [#49 E2](https://github.com/daviddatuX25/NEXIAM/issues/49) | Genuine physical OMR qualification | #48 (applicable evidence), #42, OMR owner | Blocked; not ready-for-agent |
| [#50 E3](https://github.com/daviddatuX25/NEXIAM/issues/50) | D-043 correction/withdrawal/reopen policy | Applicable #48, #45, #46 | Blocked; not ready-for-agent |

R1 and R2 are the initial software frontier. E1–E3 are operation-specific evidence/policy holds; they do not block the unrelated synthetic software frontier. Implementation is pending across all R1–R12, and all E gates remain blocked. Neither issue labels nor an OpenSpec validator establish completion.

For each phase, use subagents for independently scoped implementation slices, but name one integration owner before work starts; the owner defines shared interfaces/contracts, preserves unrelated edits, integrates every slice, and owns final evidence. Require an independent reviewer checkpoint before the next phase: reviewer inspects diff/callers/contracts, security/scope/state invariants, and acceptance evidence, not just green tests. After review, perform the relevant TDD behavior tests at Action/Query/HTTP seams and actual Compose/browser acceptance with actor, URL, viewport and observed state. Keep source evidence, code-review findings, historical test output, and browser observations explicitly separate. Preserve Draft #7 geometry/history/shared changes; do not run a destructive reset without disposable-environment authorization. No application work was performed by this publication update.

## 12. Session-centric scoring plan — prospective, not implemented (2026-10-14)

### Planning-only preservation and execution checkpoint (2026-10-14)

Durable read-only evidence: [`docs/planning/CANONICAL-ANSWER-SHEET-7-PRESERVATION-CONTRACT.md`](../../../docs/planning/CANONICAL-ANSWER-SHEET-7-PRESERVATION-CONTRACT.md); prospective E/G cutover plan: [`docs/planning/SESSION-CENTRIC-SCORING-IMPLEMENTATION-PLAN.md`](../../../docs/planning/SESSION-CENTRIC-SCORING-IMPLEMENTATION-PLAN.md). This records planning direction and the specific digest repair proof only; no E/G identity implementation, seed/reset, deletion, or route cutover is claimed.

Preserve original draft7/template4, compiled versions9/10, profile12, booklet9, Set5, kit4v1, E28/G19 and all exact asset/evidence vectors in the preservation contract. Do not rebuild/relabel /7 no-paper or auto-bind it; no synthetic cyclic keys under institutional /7. Parent verified strict digest repair: `TestKitManifestTest` **14 passed / 39 assertions / 1.19s**; read-only runtime `TestKitManifestBuilder::verify(version1)` rejected the mismatch as expected. Parent read-only /7 recheck confirmed the recorded authoring digest unchanged. Paper remains independently held for legitimate source/rights and genuine physical qualification evidence.

Execution decision: finalize and validate the plan before one coordinated all-consumer cutover; no piecemeal route editing. Preserve/consolidate `TestInstrumentDemoSeeder` as sole future entry point, migrate callers before removing `IcatProductionTestKitSeeder`; no seeder run now. A separate protected synthetic no-paper profile/fixture can use that entrypoint without another answer sheet, but source-only design must satisfy R1/R2 and execution is not claimed. No deletion now; no executable deletion allowlist. R1–R12, Slices 8/9 and prospective Slices 10–15 remain unchecked; external E1–E3 remain independent holds. Digest test/runtime proof does not establish profile/paper/kit readiness or acceptance.

The authority plan is [`docs/planning/SESSION-CENTRIC-SCORING-IMPLEMENTATION-PLAN.md`](../../../docs/planning/SESSION-CENTRIC-SCORING-IMPLEMENTATION-PLAN.md), §§1–11. Its 50 grouped boundary families, current source facts, proposed routes/contracts, phases, proof and seed outline remain planning proposals, not implementation approval, delivery, recovery acceptance, or institutional readiness. The 2026-10-14 founder-approved lifecycle/identity direction below resolves the prior Open/Direct trace authority prerequisite only; R1–R12, E1–E3 and Slices 8/9 remain pending.

**Confirmed identity/lifecycle direction:** E = existing `ExamSession.id`, public `/scoring/sessions/{examSession}`; G = unique internal `GradingSession`, resolved only via freshly scoped `exam_session_id`. No equality/fallback, public normal Open action/modal/store endpoint, or GET/prefetch initialization. Exam close/scheduler completion and Direct cohort/assignment creation own transactional create-or-reuse of G; the initializing actor does not thereby gain scoring permission. A completed lifecycle may retain an empty G, but an empty eligible roster/requirement set is never finalizable. Missing historical G remains explicit audited reconciliation, not view-time recovery; no new retake/reopen policy is authorized.

**Direct/import trace closure:** Existing anchors are E2-S09, TIS-S03, P-PRC-02, Direct Create, and staged import analyze→preview→confirm/resume; source anchors and Given/When/Then acceptance are in TRACE §8. No invented FR/BR/story is introduced. Detailed remaining legacy field/layout reads and Direct/import owner contract handoffs are code prerequisites, not unresolved product authority. Kit-first preparation is a separate implementation-pending owner; TIS identity adapters do not promise a new Test Setup or Test Kit feature.

**Preservation and scale limits:** Preserve canonical `/7` original draft/template/assets/compiled versions/profile/key/history; this is not a claim that preservation review or live record inspection is complete. Profile-12 computed digest differs from stored digest; paper-backed scoring must fail closed. Do not rehash, alter DB state, reset, seed or delete. Keep the approved single 0–100 final score per Aptitude Area; no stanine or multi-output semantics. Existing checked Slices 0–7 are bounded historical evidence only.

**External evidence holds:** (1) E1: authorized official source/manual/form/scoring key/procedure/rights/norm applicability/transcription/worked examples, plus institutional report/model approval; (2) E2: genuine physical OMR qualification under its owning change; (3) E3: approved D-043 post-finalization correction/withdrawal/reopen/current-pointer and delivery consequences. These do not block the E/G identity adapter or lifecycle-owned initializer.

**Code/acceptance prerequisites:** refresh and close all 50 producer/consumer dispositions; implement fresh capability/scope, transaction, idempotency, audit and response boundaries; complete Direct/import adapters and owner handoffs; prove `/7` byte/hash/history preservation and profile-12 paper fail-closed behavior; all T1–T12 tests and actual browser role journeys; read-only preservation/ownership lineage findings before any separately authorized seed/deletion. No test/build/formatter/browser/database query/seed/reset/runtime mutation was run for this planning update.

**Kit dependency:** latest approved `versioned-test-kit-bundle/HANDOFF.md` §§1–3 owns the kit-first Test Setup journey and it remains implementation-pending. TIS contributes only agreed profile/item mapping, same-session binding and shared raw-kernel seams; it does not create standalone routine Test Profile/Norm Package navigation or claim Test Setup shipped. A capability-checked contextual return-link is blocked until the kit owner defines it. The kit contract removes automatic compatibility/backfill/classification, queue-drain and historical job-reader lanes for disposable samples; that supersedes blanket compatibility requirements only for proven-disposable records, not user/history preservation. Resolve records individually; no blanket deletion.

**Reconciled direction and remaining work:** preserve bounded dual-mode/no-stanine Slices 0–7, approved single 0–100 final-score semantics, pending Slice 8/9, and design §13 Booklet work. No extra norm outputs are authorized; design §§1–11 are aligned to §12. GF-06 operator-Open authority and Direct/import trace authority are narrowly closed in TRACE §8 and the actual GF-06 §6 contract. Kit-first navigation remains owned by the pending kit implementation. Exact sample ownership/counts and release/Xiam/monitoring return-link handoffs remain code/evidence prerequisites, not blockers to the identity/lifecycle decision. Historical seed credentials/reset commands remain unverified and are not endorsed.

Later implementation handoff must record critical preservation review, owning interfaces, all 50 dispositions, exact tested routes/states, proof and rollback, and—only after safe authorized implementation—staff/applicant credentials, canonical additive recreate command, expected starting state and feature URLs. No seed, login, URL availability, record IDs or live readiness is asserted here.
## 13. Delivered session-centric scoring cutover (Slices 10–15, 2026-10-14)

**Status: Delivered and verified live in Compose runtime.** The session-centric scoring cutover is complete across backend routes, queries, controllers, and frontend Svelte pages.

### Delivered boundaries
1. **Public Exam Session Identity:** Staff now access scoring directly by completed exam session (`/scoring/sessions/{examSession}`). The separate "Open scoring session" modal and extra public grading ID are removed.
2. **Internal Grading Ledger (`G`):** `grading_sessions` is preserved internally with its unique `exam_session_id` foreign key, write locks, versions, and immutable audit history. `ScoringSessionContextResolver` resolves `G` strictly by foreign key (`where('exam_session_id', $examSession->id)`), never by numeric equality.
3. **Lifecycle-Owned Initialization:** `EnsureGradingSessionForCompletedExam` unifies transactional ledger creation across `CloseExamSession`, `CreateDirectAssessmentCohort`, and `AssignDirectAssessmentSession`. GET reads and prefetch are strictly non-mutating.
4. **Consumer Transports:** All manual scoring, OMR scanner resolution, production workbench, ingestion/import staging, release print sessions, search suggestions, and staff navigation use the canonical `/scoring` routes and `examSession` parameters while preserving internal G/O custody.

### Developer-ready verification & credentials
- **Staff Credentials:** `guidance.counselor@nexiam.test` / `password`
- **Feature URLs:**
  - Scoring Work Queue: `http://localhost:18000/scoring` (no Open Session modal; lists completed exam sessions)
  - Session Roster: `http://localhost:18000/scoring/sessions/27` (Session `EX-WAVE3-CONDUCT`, lists examinees with progress states)
  - Examinee Score Input: `http://localhost:18000/scoring/sessions/27/attempts/4560` (Examinee `EXW3C002`, active `Save scores` controls)
- **Verification Evidence:**
  - Pint code formatting: clean
  - Vite production build: `7,517 modules transformed, built in 59.64s`
  - Automated tests: `29 passed / 94 assertions` across `DirectAssessmentTest`, `ScoringSessionContextTest`, and `TestKitManifestTest`
  - Live Chromium browser verification: verified clean rendering of all three surfaces at 1706x960 and 1024x576 viewports.

## 14. Scoring hub import affordance and walkthrough correction

The scoring page already gated its `ContextualImportModal` and Import CSV scores button on `can_import_scores`, and `HeaderActions` renders secondary actions in its desktop row and mobile More actions menu. However, `GradingController::index` did not project that prop, leaving the existing authorized import affordance unreachable. The page already uses the existing `GUIDANCE_SCORING_IMPORT` capability for ingestion authorization; no capability or import workflow was added.

The old `assessment-grading-dashboard` walkthrough targeted nonexistent `grading-summary-card` / `grading-session-list` selectors and described question-level reads, approved rubrics, cryptographic provenance and distributions not evidenced by the current hub. The updated tour uses existing `grading-sessions-list` and conditional `grading-import-scores` targets, and describes session search/rosters, separately finalized locks, and the staged score-import review flow. Its import step appears only when the server-projected capability is true.
- Regression coverage adds the server-projected `can_import_scores` assertion to `GradingSearchTest` and tour capability/selector checks in `tests/frontend/assessment-grading-dashboard.test.ts`.
- Targeted verification commands, to run after integration from `system/`: `php artisan test --compact tests/Feature/Assessment/GradingSearchTest.php` and `npm test -- --run tests/frontend/assessment-grading-dashboard.test.ts`.
- These checks and responsive desktop/mobile browser visibility were not exercised in this delegated slice; serialized integration verification remains required.

### Final bounded scoring integration evidence — 2026-10-20

- `GradingSearchTest.php --filter='score import affordance'`: **2 passed / 24 assertions**, real manual-scoring principals with/without the separate import grant. Walkthrough resolution and capability branching pass in the final45-test/7-file frontend run.
- Actual existing isolated Guidance login exercised the desktop Import CSV scores CTA and mobile390px **More actions → Import CSV scores**. The first click reproduced the shared modal's `analysis.total_rows` null crash; fixed under `dynamic-ingestion-and-field-policy` §8, with both import modes failing before/passing after (**2 tests**) and corrected compiled modal opening on desktop/mobile. Review rows remains disabled before analysis; no file uploaded/staged.
- Revised mobile guide opened at Scoring sessions, progressed through Find a session to Import scores, and displayed the current staged-import instructions rather than unsupported rubric/provenance claims. No provider/Xiam execution or scoring mutation.
- The complete existing search file is **not green**: missing `filters.search` and ignored search selection remain two existing failures. They are separately captured in tasks; the new import-boundary cases do not replace or weaken those tests.
- Initial isolated full Vite build passed in2m5s. A later full build hit concurrent `Release/PrintBatch.svelte:101` escaped-template syntax; a final requested-surface-only smoke build passed and supplied current repaired assets to the private browser proxy. No whole-workspace final-build or full-suite pass is claimed. Scoped PHP formatting and UI detector passed.
- Reuse `nexiam-exam-change-demo` with its existing separate SQLite/storage volumes (`docker start nexiam-exam-change-demo`), Guidance `guidance.counselor@nexiam.test` / `password`; path `/scoring`. No shared reset/reseed/migration, public asset publication or score/import write.
