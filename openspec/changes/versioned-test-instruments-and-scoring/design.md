## Context

**Recovery planning, 2026-10-07.** This change proposes the versioned instrument model spanning Answer Sheet authoring, Booklet keys, accepted raw results, norm conversion, finalization and downstream consumers. A partial implementation already exists; this session changes planning artifacts only and adds no code. `TRACE.md` distinguishes reviewed source findings, reported test output, and actually observed browser behavior. Corrected source research is linked below; publisher metadata does not establish scoring science or institutional eligibility.

Founder decisions settled in this session:

| ID | Decision | Status |
|---|---|---|
| TIS-D01 | Use **test section/subtest** (Vocabulary), not "domain one"; physical blocks and aptitude constructs are distinct | Confirmed by founder wording |
| TIS-D02 | Use narrowly configured versioned instrument profiles, not globally hardcoded OASIS rules | Founder accepted the planning handoff after UI clarification |
| TIS-D03 | Retain reviewed raw results while approved norm tables are unavailable; finalization/release and percentile-based model use remain blocked | Founder selected recommended option |
| TIS-D04 | Bounded Guidance-managed profiles rather than code-owned profile definitions | Founder selected recommended option |
| TIS-D05 | Supplied OASIS facts are unverified examples; official norms have not been received | Founder context/evidence hold |
| TIS-D06 | Preserve Studio geometry tools and Booklet content while profile/norm preparation is coordinated through the approved kit-first Test Kit workflow; do not create a competing standalone Test Profile/Norm authoring convention | 2026-10-06 founder approval of the earlier handoff is historical; 2026-10-14 `versioned-test-kit-bundle/HANDOFF.md` is the latest prospective navigation authority; implementation pending |

The current area-bound system already keeps detection blind to correctness and has pinned sheets/Booklet Sets and item review. Its semantic grouping and consumer interpretation need change; geometry/camera/OMRChecker replacement is not justified. Existing opaque conversion strings lack sufficient metadata to reconstruct source/norm meaning honestly. Current final Action and evaluator differ; this plan preserves the **intended stronger completeness contract**, not the accidental presence-only gap.

## Goals / Non-Goals

**Goals:**

- Separate subtests/items, page-bound mapping blocks, aptitude constructs, raw metrics and typed norm outputs.
- Give authorized Guidance staff understandable list/create/edit/approval workflows with bounded rules and immutable approved revisions.
- Retain useful raw work without fabricated conversions or workflow progression.
- Freeze all scoring dependencies to one administration; allow physical blocks for a subtest across pages and exact key/Set mapping.
- Preserve historic artifact bytes, outputs and attribution; provide explicit successor correction rather than silent recalculation.
- Keep the already-approved single 0–100 final score per Aptitude Area; no additional output scales, stanine, multi-output norm semantics, or scoring-policy changes are authorized by this change.

**Non-Goals:**

- Certifying OASIS counts, form identity, timing, dexterity apparatus/procedure, norm population or endpoints from conversation.
- Executable formulas, a psychometrics/plugin platform, arbitrary scoring scripts, automatic norm-population inference, weighted or penalty rules without a verified supported rule contract.
- New retake authorization, automatic ranking/pass cutoffs, new model training or evidence that different tests/norms are interchangeable.
- Weakening supplier licensing/no-reproduction, source/identity/duplicate control, physical-device qualification, release/consultation/enrollment or existing visibility policy.
- Additional AI/Xiam tools; source keys/tables/item evidence remain excluded from provider-bound paths.
- Implementing code in this planning session.

## Decisions

### 1. Use a bounded profile with explicit raw metric definitions

Reuse `AptitudeArea` identities as the construct catalog **only where the existing meaning is verified**. Do not create `AssessedConstruct` as a second catalog or retain aliases that disguise area-bound scoring. Instrument versions contain their own subtests, stable items, measurement definitions and raw metrics. A construct may be assessed by different instruments, but that does not establish score comparability.

Initial supported rule kinds:

- `correct_item_count`: approved keyed selected item = 1; approved incorrect/confirmed blank = 0. Required unlocated/unreviewed items block acceptance rather than receive zero. A profile needing a different rule remains blocked until a separately specified rule is implemented and verified.
- `sum_raw_metrics`: explicit named compatible raw inputs from the same administration; no partial sum, cross-sitting merge, cycle, percentile/stanine input, repeated input or arbitrary coefficient.
- `recorded_measure`: an authoritative manual/imported raw total or approved non-MCQ measurement with source, units, valid bounds and procedure evidence. Manual ingress must state whether it records a subtest total or a separately measured result; it cannot independently edit a composite whose components are authoritative.

A direct outcome references a subtest's raw metric rather than introducing an unnecessary identity formula. Metric definitions have explicit units, numeric precision, bounds, required/optional status and output requirements. Initial keyed counts and sums are integer-valued. Measured values must use source-defined precision; never truncate decimals as a hidden compatibility fallback. Unsupported procedure/precision/rule prevents approval, not runtime coercion.

**Alternative rejected:** OASIS-specific branches on global aptitude codes. They encode unverified science, collide with other instruments and let catalog activation change unrelated exams. **Alternative rejected:** a formula DSL. A small validated dependency graph with three named operations is easier to audit and sufficient for the proposed structures.

### 2. Separate stable item identity from physical/native position

Item identity is `(instrument_version, subtest, item_code)`; display/local item number is not a globally unique identity. Physical template/version, page and block contain mappings to those items. Vocabulary item 1 and Computation item 1 remain different items.

New physical blocks are page-bound. A subtest can have multiple blocks/columns/pages; never union coordinates from different pages into one physical area. A mapping record carries exact option token order, geometry/native field label and item identity. One scored physical item per form mapping is the default; duplicate/repeated measurement semantics are unsupported until approved. Practice/unscored rows are explicit and excluded from scored completeness.

Native labels remain globally unique transport identifiers, with an immutable manifest mapping labels/positions to stable items. Local printed numbering can restart for each subtest without weakening native uniqueness. Do not change historical labels. Identity/calibration fields are not subtest items and remain outside score inventory.

Extend existing Studio inventory/plotting controls to select **Test section/subtest** from the pinned profile. Preserve uploaded image/crop workflow and geometry. Booklet workspace uses the same inventory as the sheet, not a competing question catalog. Existing stored-question/key-only modes, protected content and metadata-only Studio lookup stay intact.

Sets group and permute within subtests only where the approved form permits permutation. Verified fixed-order supplier forms retain exact source order; no generated alternative Sets or key rearrangement is implied by selecting a profile. Scoring resolves the submitted assignment's frozen Set/key and item map, never a staff/browser-declared answer Set.

### 3. Bind each assessed attempt to one administration and immutable dependencies

An administration binds applicant attempt, eligible exam assignment/grading unit (including direct assessment), profile/form version and selected material/key/Set snapshot. Store session profile/material binding before new publication and per-attempt binding when the assignment is frozen; direct assessment must choose/pin its profile before raw entry. An approved profile's required metrics/output set is part of this binding, not queried from the current active catalog later.

One administration's raw metrics can combine only its own item/measurement revisions. Creating a successor correction is distinct from authorizing a new sitting. Existing re-examination policy guard remains; this change adds identity, not retake permission.

Raw acceptance pins inventory/profile, effective observation/review revisions, exact key/Set version/hash and scoring-rule identity. Editing a draft profile, key or physical map invalidates dependent prospective proof/key compatibility; approved versions require a successor. Source references have retention-managed lifetimes; lawful raw-image purge keeps appropriate derived scoring provenance and appeal-hold evidence, not permanent image retention.

### 4. Keep raw completeness separate from grading finalization

For a proposed administration:

| Derived readiness | Meaning | Permitted next step |
|---|---|---|
| `raw_incomplete` | Some required items/measures unresolved, missing, invalid or stale; complete metric revisions may already be retained | Save other complete subtests/measurements incrementally, capture/review/manual recovery; no finalization |
| `awaiting_norm_conversion` | Accepted valid required raw metrics, missing approved applicable conversion | Preserve/review raw results; no finalization, release or percentile-based model input |
| `ready_to_finalize` | Required raw metrics and all required typed conversions are valid/current and dependency-bound | Explicit authorized human finalization |
| `finalized` | Attributable result-set snapshot accepted under the current grading/release prerequisites | Existing document/release workflow; no implicit release |
| `correction_hold` | An explicitly accepted correction makes dependent current evidence obsolete | Approved successor workflow; no stale result treated as current |

These are assessment readiness projections, not a parallel generic workflow engine. Existing `GradingSession` owns grading transitions; consultation/release/enrollment retain their existing owners. Optional or unadministered status must be approved in the profile's required set; staff cannot toggle required work away to finish a candidate.

Raw acceptance is **metric-scoped**, not administration-wide completion. A manual/import command may retain a complete valid subtest or recorded measurement while other required metrics are absent. Validate and commit its explicitly requested vector atomically; never accept a partial total for a requested incomplete metric. Derive a composite only when all exact required components are valid/current; otherwise leave it unavailable without rejecting valid component retention. Whole-administration completeness remains a later readiness/finalization predicate. OMR still requires the complete expected same-applicant page set and valid reviewed mapped inventory before its acceptance command; this incrementality does not permit partial page claims. Correcting an accepted component atomically supersedes/fences its dependent composite/conversion even if a successor cannot yet be derived.

Raw-result presence alone never makes `can_finalize` true. `FinalizeGradingSession`, human progress/preflight and existing assistant evaluator must call one finalization predicate using the frozen requirement set, accepted raw revisions and typed conversion snapshots. Final Action reruns it after locking and fresh authorization; an advisory preflight is not permission.

Finalization checks nonempty valid requirement set, nonempty current eligible roster, coherent administration/profile, valid current raw and conversion dependencies, expected revision and no unresolved review/source/correction holds. It does not reconvert through today's active table. Current roster eligibility and post-finalization side effects stay governed by existing assessment/examination/consultation contracts.

### 5. Make norm conversion an independently approved immutable package

A norm package is named for the verified instrument/form/source edition and documented population. Example display text **only after verification**: `OASIS-3 · [form/edition] · [applicable norm population] · revision N`. A friendly label is metadata, not proof of scientific applicability.

Prospective normative scoring remains bounded by the approved single 0–100 final score per Aptitude Area. This design does not authorize additional output scales, stanine, or multi-output semantics. Historical retained outputs remain in their original format and are not reinterpreted. Norm/source evidence remains required before any institution-ready conversion; this section does not invent a conversion formula or make unverified OASIS material eligible.

Approval of any future norm-related preparation still requires its separately approved source/applicability/rights contract. Do not infer a rule from this design, add a second scoring convention, or treat kit preparation as delivered; the kit-first Test Setup owner is implementation-pending.

Select only the applicable approved preparation/version under its separately approved contract. Missing or ambiguous source applicability remains unavailable and blocks any result that would claim unsupported normative meaning. This design does not create an additional scale, authorize multi-output conversion, or permit selecting an unverified norm.

Existing approved scoring semantics remain one 0–100 final score per Aptitude Area. Any implementation that changes this contract requires separate explicit approval; this identity/kit-preparation work does not do so.

### 6. Proposed persistence and constraints

Names below are proposed implementation symbols, not existing tables. Final migrations/schema diagrams must follow code investigation and approved GF-19 propagation in Phase 1; no placeholder migrations are part of this deliverable.

| Proposed entity/table family | Responsibility and essential constraints |
|---|---|
| `test_instruments`, `test_instrument_versions` | Institution-owned named instrument identity; draft/approved/retired versions, source evidence, lock/content hash, approved actor/time; unique instrument/version; approved payload immutable |
| `test_instrument_subtests`, `test_instrument_items` | Version-owned procedure/modality and optional scored item count; unique version/subtest code and subtest/item code; exact options and scored/practice status; measurement-only subtest has no fabricated MCQ inventory |
| `test_instrument_metrics`, `test_instrument_metric_inputs` | Raw metric/rule/units/bounds/construct binding and explicit required raw/output set; inputs constrained to same profile version; no duplicate input, self/cyclic dependency or incompatible units |
| New physical mapping relations on template versions | Page/block and exact item/label/option geometry map; all references constrained to pinned profile/form; unique native label/item per form; subtest may span blocks/pages; existing historical area rows unchanged |
| Profile/item references on new Booklet/Set/material snapshots | Reuse existing Booklet and publication aggregates; add semantic references prospectively and ensure sheet/key/profile match; no duplicate key store or mutable historical Set |
| `assessment_administrations` | One identified assessed assignment/unit for an applicant, profile/material/Set binding and frozen requirements; a current binding cannot select another applicant/session/profile by posted IDs |
| `assessment_scoring_runs`, `assessment_raw_result_revisions` | Encrypted scored-item/measurement provenance and append-only raw metric revisions; unique administration/metric/revision; coherent dependency run; expected-version current pointer plus explicit supersedes link; no duplicate observation/image storage |
| `assessment_norm_packages`, versions/tables | Institution/source/profile/form/applicability metadata, draft approval and immutable table content. Proposed encrypted bounded table payload stores confidential ranges/outputs, rather than publicly searchable raw norm rows; metadata indexes support selection |
| `assessment_conversion_revisions` | References exact administration, raw revision, approved norm/table version, selection evidence, encrypted typed outputs; dependency-consistent atomic acceptance; no string-as-number guessing |
| `assessment_result_sets` | Append-only selected required raw/conversion revision vector, profile/administration hashes and finalization/correction evidence; current pointer changes under owning grading/correction Action |

New relations require ownership/same-version foreign-key checks, unique current/receipt constraints and no destructive cascade on historical results. Reuse existing admission attempts, exam/grading and key/review identities; do not create another applicant or key authority. Bounded payloads are loaded once per scoring/conversion run; no per-item live catalog/norm query and no replication of full original images in result revisions. Use deterministic fixed-precision arithmetic for supported metric units.

Existing `score_records`/opaque outputs are historical data, not new-result authority. The transition must explicitly distinguish original-format historical results from new typed result sets and migrate every new producer/consumer without dual writes or indefinite compatibility aliases. Old retained documents/outputs remain readable; unsupported historical scales remain untyped and unavailable to percentile/model/pass consumers. A retained historical format reader is data preservation, not a new scoring fallback.

### 7. One write authority and fresh GF-21 scopes

Proposed Actions/FormRequests (all future code under `system/`; names are planning interfaces):

| Write | Proposed owner / request | Gate and lock boundary |
|---|---|---|
| Draft profile and approve revision | `SaveTestInstrumentDraft`, `ApproveTestInstrumentVersion`; matching draft/approval requests | `guidance.assessment.catalog`, current institution/resource; lock draft/current pointer, source/complete-rule validation, expected revision, receipt/audit |
| Physical/item and Booklet binding | Extend existing Studio save/compile and Booklet save/generate/finalize requests/Actions | Existing OMR/Booklet/content capabilities remain distinct; lock profile-bound draft; validate all maps and fixed-order/Set contract |
| Bind administration | `BindAssessmentAdministration`, invoked inside ordinary publish/direct-assessment owner | Existing exam/direct assessment authority; same institution/attempt/assignment; profile/material revision locked and coherent |
| Accept raw ingress | `AcceptAssessmentRawResults`; manual/import/reviewed-OMR adapters with typed DTO and matching requests | Existing manual or OMR capability for that ingress, exact eligible roster/administration; lock grading/administration/result pointers; atomically append the complete requested metric vector and derivable successors, leave missing composites unavailable and fence stale dependents |
| Norm draft/approval/selection | `SaveAssessmentNormDraft`, `ApproveAssessmentNormVersion`, `SelectAssessmentNormPackage`; corresponding requests | Catalog authority to manage norms; manual scoring authority may select only approved applicable package for its eligible administration, without table-row access; exact version/reason/selection evidence |
| Accept conversions | `ConvertAssessmentResults`; conversion request | Existing scoring authority, eligible assessment/current raw revisions; lock package/reference and result pointer in consistent order; fresh approved source/applicability; atomic required outputs |
| Finalize selected result sets | Existing `FinalizeGradingSession` extended; shared final predicate | Existing manual/finalize GF-21 decision; mutex/locks then same final predicate, snapshot, audit and existing after-commit handoff |
| Correct accepted results | `CorrectAssessmentResults`; reasoned expected-version request, plus existing release/document Actions | Existing correction capability and approved D-043 lifecycle; blocked post-finalization until policy settled; no release authority gained from catalog/scoring permission |

Every mutation owns atomic state + redacted audit + exact-payload idempotency receipt. Same key/different payload is conflict; retries return the accepted receipt, not another revision. Version conflicts are refresh/review, never last-write-wins. Preserve existing per-ingress source rules: manual/import cannot overwrite an OMR result or leave mismatched capture provenance implicitly; authorized source replacement is a reasoned successor. No copying clinical values, keys or norm payloads into ordinary logs/audits/toasts.

New Query responsibilities: `TestInstrumentCatalogQuery`, `TestInstrumentDetailQuery`, `AssessmentResultQuery` and `AssessmentNormCatalogQuery` produce field-bounded human projections with fresh scope. Reuse existing page Queries rather than invent competing authority. No automatic Xiam publication. Source norm/key contents never serialize through public, Applicant, PH, Proctor, Registrar or AI-safe props. Existing own/program/case/release/view-audit rules govern permitted converted result access; neither raw retention nor profile approval broadens them.

### 8. UI shape and operational vocabulary
Preserve legacy list → create/edit → explicit lifecycle controls for existing legacy-backed authoring where applicable, but do not create a second top-level scoring-configuration navigation. The 2026-10-06 proposal for separate **Test instruments** and **Norm packages** destinations is superseded as navigation authority by the approved 2026-10-14 kit-first contract: Test Kits list → Create Test Kit (code/name only) → zero-version Preparing Kit → Test Setup (Subtests/formula work and Aptitude Scoring/norm intervals) → explicit assembly. This journey is specified by `versioned-test-kit-bundle/HANDOFF.md` and remains implementation-pending. Its standalone libraries are Answer Sheets and Booklets only; it retains authorized contextual/history component routes, not competing routine Test Profile/Norm Package catalog callers. This scoring change contributes only its agreed item/profile mapping, same-session administration, and shared raw evaluator seams; no Test Setup route/navigation delivery is claimed here.

The existing Answer Sheet Studio canvas, photo/PDF upload, crop, page tabs, bubble positioning/tilt/resize, option-token controls, identity mapping, recognition and verification surfaces remain. Add one selected/pinned **Test instrument / form / version** context and change the plotted section selector from **Aptitude Area** to **Test section/subtest**. Section/local-item labels, inventory counts and saved item links follow that approved subtest; derived constructs are not plot targets. This is a minimal visible semantic change, not merely a text rename: save/compile/item/key/proof bindings change behind the retained geometry tools. Profile assignment to an already mapped draft requires reviewed explicit matching or a successor; never infer from `area_code`, labels or counts or reset staff geometry. Booklet/Set grouping changes prospectively to subtest while protected question content remains in its existing workspace.

Existing Grading score detail shows source-labelled subtest raw totals/recorded measures, read-only derived raw metrics, and typed conversion outputs with truthful pending reasons. Saved raw results use `Awaiting norm conversion`, not a success message implying finalization. Import preview requires instrument/metric/scale declarations and never auto-interprets a numeric column. Finalized historical views retain original labels/limitations.

**Historical conversion-editor proposal (superseded navigation, not source fact):** The previously proposed standalone canonical Norm packages workspace and its separate destination are not the approved routine authoring path. The kit-first HANDOFF assigns Test Setup the combination of Subtests/formula work and Aptitude Scoring/norm interval tables. Do not build a second editor, maintain competing catalog callers, or claim the kit preparation route is delivered. Existing area-scoring code/history and contextual endpoints remain until the owning implementation establishes a reviewed cutover; this planning update does not authorize deleting routes, records, or sample data.

| Surface | Planned visible change | Retained behavior |
|---|---|---|
| Answer Sheet Studio | Pinned instrument/form/version plus subtest selector and profile-derived local-item/count labels | Existing layout/canvas/geometry/upload/page/identity/verification tools |
| Booklet workspace | Same pinned profile/subtest/item inventory and fixed-order/allowed Set context | Existing key-only/stored-content workflow and content/key capabilities |
| Guidance assessment configuration | No new top-level Test Profile/Norm catalog convention; TIS supplies only the agreed profile/item/raw seams to the pending kit-first Test Setup | Existing capabilities/permissions and Aptitude Areas construct identity remain; kit owner owns preparation navigation and assembly |
| Scoring detail | Subtest raw/recorded input, read-only derived metrics, typed outputs and pending conversion reason | Existing session → applicant score-entry journey, human finalization/release; route identity prospectively E |
| Norm interval preparation | Kit-first Test Setup owns the prospective combined subtest/formula and Aptitude Scoring/norm interval preparation | Existing area-scoring code/history and approved single 0–100 final-score semantics are not broadened by route identity |

Every page has loading, empty, invalid, denied, conflict, processing, source/applicability hold, unavailable and success states with accessible feedback and mobile usability. No replacement camera workbench or unrelated UI redesign is included. Proposed routes fit Setup inner pages; exact names/routes must be inventoried and approved in Phase 1, not guessed into implementation.

### 9. Downstream scale discipline and correction dependency graph

`AssessmentResultQuery` preserves the approved one-score-per-Aptitude-Area (0–100) contract and the result's existing source/provenance. Consumers may use only authorized, available values with their already-approved interpretation; raw, opaque historical, or unsupported values are not silently reinterpreted.

Result documents, reports, and model consumers retain their existing approval, privacy, release, and compatibility gates. No new scale, criterion, averaging rule, or cross-instrument comparability is authorized here. Preserve generated historical documents and original-format values without reinterpretation.
- Benchmark/model packages remain unavailable for incompatible instrument/norm/scale versions until their existing owner approves compatibility; don't silently map unrelated codes to canonical construct names.
- Applicant/PH projections preserve authorized released-result gates and show unavailable rather than invented values. Historical original-format outputs can still be displayed with their original labels, never passed as typed normative evidence without verified metadata.

Dependency chain: effective observation/key → scored-item evidence → subtest raw revision → dependent raw composites → conversion revisions → finalized result-set snapshot → prepared document/model/report snapshot → release/current evidence. Accepting a correction creates successors and invalidates affected **current** dependencies atomically; it does not rewrite old rows/artifacts or erase what was handed out. If already released, existing authorized retraction/corrected-document/re-release workflow is required; no auto-release. Existing consultation/enrollment decisions remain human-owned history and cannot be silently recomputed.

D-043 office post-finalization policy remains an evidence hold. Until its authority/withdrawal/reopening/notification consequences are approved, block post-finalization correction operationally, retain the requested correction evidence, and do not ship a no-op correction button. Define successor/current-pointer handling for one applicant inside a grading session without duplicating its unique session workflow before that cut is implemented.

## Risks / Trade-offs

- Unverified OASIS rules could become permanent science → draft example only; no real profile approval without source/manual/key/procedure and worked examples.
- New subtest terminology alone leaves hidden area coupling → migrate geometry labels, inventory, keys/Sets, aggregates, manual/import and every consumer together; `TRACE.md` is the baseline, rerun caller/schema inventory before implementation.
- Coordinate/page drift or swapped item IDs can yield plausible totals → exact identity+option+page correspondence tests, no count-only coverage; invalidate proof on semantic remapping.
- Raw-only presence bypasses current finalizer → new raw revisions are not legacy finalized-score markers; final Action and every readiness/consumer gate use the same pinned requirement/result snapshot before enabling new ingress.
- Mutation of active norms/key affects older assessments → approved version immutability and exact dependency snapshots; no current-table reconversion.
- Staff-managed configuration increases scope → three bounded rule types, existing capability, explicit draft/approve lifecycle, reject unsupported requirements; no scripting/plugin editor.
- Ambiguous historical outputs cannot be typed → retain as original-format history, not false percentile metadata; inventory evidence before any justified typed migration.
- Corrections affect released documents and models → explicit dependency invalidation and D-043 institutional gate; preserve delivered evidence and release permissions.
- Retake identity could be mistaken for retake authorization → preserve current re-examination guard and separate policy approval.
- Confidential table digitization/licensing remains unconfirmed → private approved-source evidence and encrypted payload plan; no uploads/exports/reproduction inferred from ownership of paper.
- Full migration spans active domain changes → one scoring integration owner; explicit handoffs and final cutover review, no overwriting unrelated active contracts.

## Migration Plan

1. **Evidence and contract gate:** inventory current records/callers/schemas in Compose without resets, verify source rules, decide supportable procedures/precision, propagate scoped approved changes into GF-05/06/19/20/21/22 and local stories. Obtain source/physical/license prerequisites separately. Scope must stay planning-blocked where absent.
2. **Profile/binding cut:** additive versioned profile/subtest/item/metric model, staff authoring/approval and administration/material binding; initial synthetic instrument visibly non-institutional and production-ineligible. Construct identities are retained, not aliased to a new parallel catalog.
3. **Mapping/key cut:** page-bound stable item map and shared Booklet contract, exact Set permutations/source order, prospectively replace generic scaffold. Existing drafts migrate only by explicit reviewed matching; history untouched.
4. **Raw-result cut:** one shared ingress authority with integer/approved measured validity, append-only provenance and derived raw metrics. Can ship raw-only work after verified rules and foundation safety; finalization and every downstream current-result path remain blocked without required conversion. Production OMR still needs genuine qualification.
5. **Norm/preparation cut:** Kit-first Test Setup and any norm-related preparation remain owned by the separate pending kit workflow. Preserve the approved single 0–100 final score per Aptitude Area; no multi-output or stanine semantics are enabled by this plan. Source evidence and institutional applicability gates remain independent.
6. **Finalization/consumer/correction cut:** one final predicate, typed snapshot Queries, all consumer cutovers and model/report compatibility gates. Corrected lifecycle must meet D-043 evidence before post-finalization activation. End-to-end new producer/result paths must not run against old fallback consumers.
7. **Activation/handoff:** de-identified office-scored cases, real mapped supplier sheets, authorized/denied scenarios and genuine physical qualification; deterministic demo seeds and final HANDOFF. No institutional OASIS activation while evidence is missing.

Phase 6 scale-discipline and readiness fencing must be in place before Phase 4 raw-only ingress is enabled, even if later normative conversion/consumer presentation follows afterward. Build order is not permission to expose half-migrated paths. Phase tasks record this blocking edge.

Deploy additively, classify existing records without rewriting bytes, verify binding/ownership constraints, then cut over **all new callers**. No dual-write/shim lifetime or destructive reclassification. Rollback disables new-profile ingress/current-result publication while retaining new immutable records; history readers remain available. Never roll back by rewriting prior artifacts or downgrading source provenance.

## Open Questions / External Evidence Holds

Guidance must provide/confirm:

1. Actual publisher/instrument/form/edition/language and lawful private use of supplier form, keys and norm tables; exact manual/source page references.
2. Scored/practice inventory, local numbering and option tokens per subtest/page; alternate form/order/key policy.
3. Correct/incorrect/blank/erasure/multiple-mark, discontinuation/accommodation and invalid-administration scoring rules, raw bounds/units/precision.
4. Whether General Ability is exactly Vocabulary + Computation, component validity/same-sitting requirements, and its own output norms.
5. Manual Dexterity's actual task/procedure/timing/observation/errors/penalties/unit/maximum/accommodations; no pegboard, marking task or apparatus claim is verified here.
6. Official norm tables and population selection rules, age/date/grade criteria if actually applicable, endpoint notation/precision and required output set. No assumed 1..99 percentile or school-year bands.
7. Mandatory vs optional/not-administered metrics, report labels and any pass criterion; whether model/benchmark package inputs are scientifically compatible.
8. Post-finalization correction/retake authority and delivery/notification/enrollment consequences under D-043, with de-identified worked cases.

Founder raw-retention and staff-configuration decisions do not substitute for institutional facts. Scoped readiness review precedes further authorized implementation; existing partial code does not complete this gate. OpenSpec artifact completeness is not implementation readiness or production permission.

## 10. Phase 1 schema and route decisions — 2026-10-06

The following choices resolve scoped profile persistence and authoring-route questions for TIS-S01. They do not authorize institutional OASIS approval, institutional raw ingress/material binding, normative conversion, or finalization. R1's protected synthetic demo lifecycle is a separate, isolated software test seam and does not confer institutional eligibility.

### Persistence and identity

- `test_instruments` must retain a server-enforced distinction between institution-owned profiles and protected demo-only fixtures. Demo provenance is immutable; demo approval/binding/score/conversion/finalization may execute only through ordinary fresh-authorized Actions against demo-scoped administrations and demo applicants. No demo object is institution-eligible, publishable to real rosters, releasable as an institutional result, or eligible for reports/model inputs. Never relabel synthetic content to bypass gates.
- `test_instrument_versions` is unique by instrument/version and carries a monotonically increasing `lock_version`, predecessor identity, approval/retirement attribution, source metadata, and a content digest. At most one draft exists per instrument. Approved content is immutable; retirement changes lifecycle metadata only.
- Subtests, items, metrics, and metric inputs all carry the same version identity. Composite foreign keys enforce same-version ownership for item→subtest and metric-input→metric references. Stable item codes are unique within a subtest; printed local numbers may repeat in different subtests. Items store identity, scored/practice state, and exact response tokens only—never question text or keys.
- Raw bounds use PostgreSQL `numeric(18,6)` and are transported as decimal strings. A metric declares precision from 0–6 places; keyed counts and sums require precision 0. Validation rejects values whose precision exceeds the declaration; the system never rounds or truncates. A source requiring more than six places is unsupported and blocks approval.
- Supported metric rules remain `correct_item_count`, `sum_raw_metrics`, and `recorded_measure`. Inputs must belong to the same version, use compatible units/precision, be unique and acyclic. Rule validation runs on draft save and again on approval.
- Item order defaults to `fixed`. Permutation may only be declared within one subtest when verified source evidence explicitly permits it; no rule permits cross-subtest permutation.

### Source approval and production eligibility

Every non-synthetic institutional approval requires verified publisher/instrument/form/edition/language identity, a source citation, separate permitted-use/digitization evidence, complete supported item/metric/output definitions, and explicit authorized Guidance review attribution. These fields reference evidence; application storage must not retain source forms, keys, licensed item text, or norm tables absent approved rights. An unverified source cannot approve for institution use. The protected synthetic demo may use a separate immutable approval-like lifecycle, exclusively in demo scope and never as institutional approval. Corrected publisher research confirms public catalog metadata only; OASIS structure/scoring/norms/procedure/rights remain unverified. See [`oasis-source-and-seed-readiness-2026-10-07.md`](../../../docs/greenfield-foundation/evidence/oasis-source-and-seed-readiness-2026-10-07.md); product listings do not verify scientific rules, permission, scoring content, or institutional readiness.

### Routes, authority, and binding

**Historical component-route contract, superseded for routine navigation:** the following institution scope, fresh `guidance.assessment.catalog` authorization, server-resolved institution, transactional recheck, expected revision, receipt and audit requirements remain relevant to authorized contextual component endpoints, but the proposed `/setup/test-instruments` catalog routes below are not a new routine destination. The approved kit-first owner controls the preparation entry point and assembly.
- The earlier proposal named `setup.test-instruments.*` routes under `/setup/test-instruments` for profile list/create/edit/successor/approval/retirement. Treat this route list as historical planning evidence only; do not implement or advertise it as the canonical Test Setup journey.
- Any retained component endpoint remains institution-scoped and freshly authorized with `guidance.assessment.catalog`; institution identity is server-resolved, writes recheck scope/revision in-transaction, and receipt/audit semantics remain mandatory.
- Approved profiles/materials remain immutable and are never inferred onto existing mapped sheets/booklets by area name, count or local item number. This semantic constraint does not authorize altering existing records.
- Aptitude Areas remains the construct identity. Kit-first Test Setup combines subtest/formula preparation with Aptitude Scoring/norm intervals. Existing area-scoring implementation/history is preserved until the owning implementation provides an approved cutover; no parallel catalog or alias is introduced.

D-043 remains a separate institutional hold: no post-finalization institutional correction, reopening, release, or document operation is enabled without approved policy. A protected synthetic demo may execute only its isolated demo lifecycle through ordinary Actions; it confers no institutional permission.

## 11. Recovery graph and finite implementation contract — 2026-10-07

The existing implementation is partial. Do not describe the original four specs or delivered subparts as complete end-to-end behavior. The R tickets are the sole recovery graph; R1–R12 are finite software work packages, and E1–E3 are separate operation-specific evidence/policy gates. Implement synthetic software paths without waiting for external evidence, but never let E gates masquerade as software rejection or block unrelated synthetic work wholesale.

```text
R1   Protected demo lifecycle                                      (no dependency)
R2   Fresh command authority, shared predicate, consumer fences     (no dependency)
R3   Studio profile/reviewed draft/exact item maps                   (R1)
R4   Booklet/key/Set identity and scheduled/direct pins              (R3)
R5   Manual raw, source-aware correction, dependency invalidation    (R1, R2, R4)
R6   Every staged/multimode/resumed import                           (R5)
R7   Reviewed OMR exact mapped items                                 (R5)
R8   Confidential canonical Norm packages workspace/editor cutover  (R1, R2)
R9   Scorer-only applicable package selection/frozen conversion     (R5, R8)
R10  Selected snapshots/charts/Applicant/PH/consultation/
     supplemental/model/AI-safe consumer cutover                     (R2, R9)
R11  Typed documents/approved report criterion/separate release     (R10)
R12  Synthetic rehearsal/history-safe deploy and rollback           (R6, R7, R11)

E1   Official source/manual/form/scoring/key/procedure/rights/norm/
     applicability/transcription/examples and report/model approval:
     gates only corresponding institutional operations.
E2   Genuine physical OMR qualification under owning OMR change:
     institutional OMR requires E1 + R7 + that owner's approval.
E3   D-043 correction/withdrawal/reopen policy:
     gates post-finalization institutional correction and successor/
     release integration; it does not block synthetic or pre-finalization work.
```

R1 explicitly allows an immutable synthetic demo profile/package to be approval-like and executable only inside a protected demo namespace, via normal fresh-authorized Actions and exact demo-only identities/assignments. It is a hard invariant that demo provenance cannot bind institutional applicants/sessions, publish to institution rosters, or create institutional finalization/release/report/model evidence. Keep OASIS draft metadata distinct from synthetic fixed-table fixtures; never make the OASIS draft production-eligible.

Before each implementation phase, the owner MUST present a deterministic reviewer checkpoint containing: exact delivered diff and linked acceptance matrix; focused tests; API/Action request seams and denied/stale/replay cases; developer seed and expected starting state; actual browser route, actor, viewport, and observed success/empty/denied/conflict state; dependency-invalidation evidence; and remaining E-gates. Reviewer signs off that checkpoint before the next phase starts. Test success alone does not prove UI behavior; browser smoke alone does not prove authorization/transaction invariants.

All callers are inventoried in `TRACE.md`: authoring/projection/Studio; Booklet, Set, template compile and scheduled/direct assignment; manual scoring and all staged/multimode/resumed import paths; reviewed OMR projection/batch confirmation; finalization/progress/preflight; conversion and source readiness; result charts/consultation/supplemental/Applicant/Program Head; admission engine/model/AI-safe projections; documents/templates/report criteria/release and current-result selection; glossary/tutorial/catalog copy. Do not leave a second key authority, per-item catalog query, raw-to-percentile/zero fallback, retake behavior, or new AI tool. Load bounded profile/table data once per Action/run, not per item.

Deployment is additive and history-preserving: take a pre-deploy history/manifest/result hash baseline; deploy migrations additively in Compose; prove exact retained-history readback and owner/scope constraints; enable only the completed feature seam. Rollback disables new-profile ingress/publication/current selection without deleting records, rewriting old hashes, or changing source provenance. R12 tests synthetic rehearsal only, not psychometric, publisher-rights, supplier-paper or physical-device proof.
**Published issue mapping:** Parent [#35](https://github.com/daviddatuX25/NEXIAM/issues/35). The native child graph maps R1–R12 to [#36–#47](HANDOFF.md#11-published-recovery-issue-index-and-next-session-execution), and E1–E3 to [#48–#50](HANDOFF.md#11-published-recovery-issue-index-and-next-session-execution). Issue numbers and native edges are indexed in the active HANDOFF; publication does not change this design's acceptance or clear any gate.

## 12. Reviewer-authored dual-mode scoring, no-stanine, and dynamic search/filter plan — 2026-10-11

**Authority & Provenance:** Authored by the `reviewer` agent (`ScoringMasterPlanReviewer`) following founder lock on 2026-10-11. This section supersedes prior multi-output `stanine` clauses in §§1–11 and records the complete architectural, UI/ASCII, and dynamic search/filter plan before code execution.

### 12.1 Settled Founder Decisions (2026-10-11)

1. **Strip `Stanine` Out Completely — One Score Per Aptitude Area:**
   - Guidance works with **one final number per Aptitude Area** (`0–100` converted/percentile score feeding Consultation, TabFM bands, and Result Sheets).
   - Eliminate prospective `stanine` and multi-output/category selection across norm authoring, conversion, score entry, consultation projections, Program Head views, Result Sheets, and Passing Reports.
2. **Two Explicit Manual Scoring Modes on `GradingScoreInput.svelte`:**
   - **Mode 1 (Default): Subtest Raw Scores (`scoring_mode = manual_raw`)** — Raw scores attach to **Subtests** (`TestInstrumentSubtest` / `TestInstrumentMetric`), never `AptitudeArea`. Displays physical/measured subtests (`Vocabulary`, `Computation`, `Spatial Relations`, `Word Comparison`, `Making Marks / Dexterity`) + read-only derived composite (`General Ability = Vocab + Comp`), per-subtest source badges (`[OMR]`, `[MANUAL]`, `[IMPORT]`, `[DERIVED]`), locked `[OMR]` inputs with inline `[Edit]` reasoned override, and a single `Converted (<Aptitude>): <score>` preview per card.
   - **Mode 2: Direct Final / Converted Scores (`scoring_mode = manual_converted`)** — Displays one card per required **Aptitude Area** (`General Ability (G)`, `Verbal (V)`, `Numerical (N)`, `Spatial (S)`, `Perceptual (P)`, `Manual Dexterity (M)`) with **one numeric input (`0–100`)** per card.
3. **Hybrid OMR + Manual Subtest + Direct Converted Coexistence:**
   - Within one examinee and across a session, OMR-scored MCQ subtests, manually entered measured subtests (`Making Marks`), reasoned OMR overrides, and direct converted scores coexist without false overwrite blocks or cross-sitting fallbacks.
4. **Dynamic Search, Instant Redirect/Focus, and Filter Adoption Across All Three Scoring Surfaces:**
   - The checked Slice 6 currently exercises `/grading`, `/grading/sessions/{id}`, and `/grading/sessions/{id}/attempts/{attempt}` as historical/current source routes. The intended clean cutover is E-addressed `/scoring` and `/scoring/sessions/{examSession}`; the semantic search context `grading` may remain unchanged unless its owning API contract is explicitly versioned.

### 12.2 Eight Reviewer-Identified Backend Blockers & Architectural Fixes

| # | Blocker | Source Anchor | Architectural Fix |
|---|---|---|---|
| **B1** | OMR confirmation submits `sum_raw_metrics` composites into `AcceptAssessmentRawResults`, which rejects submitted composites even for `source = omr`. | `ConfirmOmrCaptureBatch.php:320-328` | Filter `RULE_SUM_RAW_METRICS` out of the OMR ingress vector; submit only base `correct_item_count` subtest metrics and let `AcceptAssessmentRawResults` derive composites. |
| **B2** | OMR confirmation calls `AssessmentRawEvaluator::evaluate()` with empty `recordedMeasures`, failing whenever a profile includes a required `recorded_measure` (e.g., `Making Marks / Dexterity`). | `ConfirmOmrCaptureBatch.php:317` | Add an OMR-ingress evaluator path that validates the exact item/key map and scores only OMR-mapped MCQ subtests, leaving `recorded_measure` subtests to manual/import ingress and whole-battery completeness to readiness evaluation. |
| **B3** | `ConfirmOmrCaptureBatch` rejects OMR confirmation if *any* manual revision exists on the administration, blocking MCQ OMR when `Making Marks` was entered first. | `ConfirmOmrCaptureBatch.php:239-246` | Scope the overwrite check to `whereIn('metric_id', $incomingBaseMetricIds)` so non-overlapping manual subtests never block OMR confirmation. |
| **B4** | `GradingScoreInput.svelte` submits all pre-filled non-derived metrics as `manual`, causing `AcceptAssessmentRawResults` to fail with `assessment_raw_metric_omr_overwrite_forbidden` when saving an unrelated manual subtest. | `GradingScoreInput.svelte:65-73` | Keep `[OMR]` subtests locked by default, submit only dirty manual subtest inputs, and route explicit inline `[Edit]` overrides through a reasoned pre-finalization replacement command (`CorrectAssessmentRawResult`). |
| **B5** | `RecordScores`, `GradingScoreController`, `RecordScoresRequest`, and `CommitScoreIngestionBatch` fall back to `where('admission_attempt_id', $attempt->id)->active()->first()`, which can read/write another exam sitting. | `RecordScores.php:78-82`, `GradingScoreController.php:47-53` | Introduce `AssessmentScoringContext` resolving the exact `(grading_session_id, exam_assignment_id, admission_attempt_id)` and its exact sitting administration; fail closed with no attempt-wide fallback. |
| **B6** | `ClearScores` deletes only legacy `ScoreRecord` rows, leaving `AssessmentRawResultRevision`, `AssessmentConversionRevision`, and `binding_state` untouched while flashing `"Scores cleared."` | `ClearScores.php:37-40`, `GradingScoreInput.svelte:29-32` | Extend `ClearScores` (`ClearScoresRequest`) to supersede current leaf/derived raw, conversion, and final score revisions, reset readiness to `raw_incomplete`, and preserve historical revisions/captures. |
| **B7** | `GradingController::show` and `UnscoredExamineesQuery` check only `scoreRecords()`, while `GradingSessionListQuery` counts `awaiting_norm_conversion` as scored. | `GradingController.php:161-189`, `GradingSessionListQuery.php:210-220` | Unify hub, session roster, preflight, and finalization on one shared per-assignment readiness projection (`Not Started`, `Incomplete`, `Awaiting Norms`, `Complete`). |
| **B8** | `FinalizeGradingSession` locks `GradingSession` and runs the predicate before locking `AssessmentAdministration` and current raw/conversion/final revisions. | `FinalizeGradingSession.php:68-76` | Enforce canonical parent-first locking (`GradingSession` → `ExamAssignment` → `AssessmentAdministration` → current raw/conversion/final revisions) across all scoring writers and finalization before re-evaluating readiness and snapshotting `AssessmentResultSet`. |

### 12.3 Canonical Final-Score Ledger & Dual-Mode Data Flow

- **`AssessmentScoringContext`:** Resolves the exact grading session + eligible active assignment + attempt + sitting administration. Freezes required final `AptitudeArea`s and their subtest/metric mappings.
- **`AssessmentFinalScoreRevision`:** Immutable per-assignment, per-`AptitudeArea` final score revision (`0–100` numeric scale, `source = norm_converted | manual_converted`, `is_current`, `revision_no`, `superseded_at`, exact raw/conversion lineage or manual attribution).
- **Mode 1 (`scoring_mode = manual_raw`):** Accepts dirty subtest `metric_id` + `raw_value` entries via `AcceptAssessmentRawResults`, derives `sum_raw_metrics` composites (`GENERAL_ABILITY_RAW`), and—when an applicable approved `AssessmentNormPackageVersion` is bound—automatically runs `ConvertAssessmentResults` to materialize the single `0–100` `norm_converted` final score per `AptitudeArea`.
- **Mode 2 (`scoring_mode = manual_converted`):** Accepts dirty `aptitude_area_id` + `final_score` (`0–100`) entries via `RecordConvertedScores`, appending `manual_converted` final score revisions for those areas without fabricating raw subtest counts or requiring norm lookup. Automatic conversion on other areas never overwrites a `manual_converted` area unless staff explicitly switch that area back to raw/auto conversion.

### 12.4 Dynamic Search, Redirect/Focus, and Filter Contract Across Scoring Surfaces

1. **Scoring Hub (prospective `/scoring` E-addressed route; current source `/grading` is historical/current implementation evidence — `Assessment/Grading.svelte` & `GradingSessionListQuery`):**
   - **Filters:** `Status` (`All`, `In progress`, `In review`, `Finalized`), `Academic Year & Semester` (defaults to active cycle; permits explicit historical cycle selection), `Room` (`All rooms` + institution rooms), plus `Clear search` and `Clear all filters`.
   - **Search & Suggestions:** Extends mounted `SearchSuggestionDropdown` (`domainContext="grading"`). Typing (2–100 chars, 250 ms debounce) shows up to 8 ranked matches:
     - **Examinee match:** Primary action `[Open scores]` navigates to the prospective E-addressed scoring route `/scoring/sessions/{examSession}/attempts/{attempt}/scores`; secondary action `[Focus in roster]` navigates to `/scoring/sessions/{examSession}?focus_attempt_id={attempt}`. The route name and visible identifier are E (ExamSession); no numeric fallback to the internal G ledger.
     - **Session match:** Filters hub by `session_code`.
     - **Pressing Enter:** Filters the hub table/cards before pagination/limit by session code, room name, **or** `EXISTS` matching eligible examinee name/reference code in that session.
2. **Session Roster (`/scoring/sessions/{examSession}` — proposed E-addressed scoring adapter and existing roster page):**
   - **Search & Scope:** Search examinee name or reference code with lookup scope `This session` (default) or `Other sessions in this Academic Year & Semester`. Dropdown offers instant `[Open scores]` (same or other session) and `[Focus row]` (this session). Pressing Enter filters the current session roster table. Any G is resolved only by scoped E→G FK.
   - **Filter Controls:**
     - **Progress pills/select:** `All`, `Complete`, `Incomplete`, `Awaiting Norms`, `Not Started`.
     - **Scoring Source/Mode select:** `All`, `OMR`, `OMR + Manual`, `Manual Raw`, `Direct Converted`.
   - **Focus Recovery:** Validated `focus_attempt_id` clears incompatible presentation filters if hidden, scrolls into view after `tick()`, and applies reduced-motion-safe highlight (`applySearchFocus`). Header totals and `Finalize grading` gate always reflect the unfiltered eligible roster.
3. **Examinee Score Page (`/scoring/sessions/{examSession}/attempts/{attempt}/scores` — proposed E-addressed adapter and existing score page):**
   - **Header Quick-Jump Combobox:** Navigation-only variant of `SearchSuggestionDropdown` (`Find examinee by name or reference`, default scope `This session`, optional `Other sessions in this year`).
   - **Safety:** Pressing Enter without an active suggestion never submits/saves the score form or triggers a session filter. If the current examinee has unsaved score edits in Mode 1 or Mode 2, an accessible confirm dialog prompts before discarding drafts to jump to the selected examinee.


4. **Truthful scoring vocabulary and setup navigation across all grading pages:**
   - Distinguish legacy aptitude-area scores from instrument subtests: legacy area scores are unbound and must not be presented as if they came from a selected/versioned instrument; subtest raw scores are bound to the exact versioned test instrument and its subtest. Show the applicable binding/source plainly and do not imply an instrument binding where none exists.
   - Keep examinee quick-jump search as a compact inline header combobox on the score page, rather than a separate prominent search area.
   - Setup navigation is a contextual return-link adapter only: where the kit owner supplies verified Test Kit context, return to that kit's Test Setup under its own fresh capability checks; do not create a new `/setup/test-instruments` or `/setup/norm-packages` destination. This link remains blocked until the kit owner delivers a safe return contract. On the score page, dirty edits require an accessible discard confirmation before any approved navigation.
   - **Identity boundary:** These are prospective route destinations. The visible session key is `ExamSession.id` (E); the internal grading ledger (G), assignment/admin (AId), result/document/release (R), and OMR job/child identities remain distinct. Never infer G from numeric equality, initialize on read, or let a Registrar/scheduler-only creator score by virtue of creating the sitting.

### 12.5 Reviewer-Approved ASCII Wireframes

#### A. Scoring Hub (prospective `/scoring`; current `/grading` is not cut over)
```text
+----------------------------------------------------------------------------+
| Scoring                              [Import] [Scanner]                             |
| No Open-session modal; preserve the existing responsive table/card switch.           |
+----------------------------------------------------------------------------+
| [ Search session, room, examinee name or reference.................... ][ X ] |
| [Status: All v] [Academic Year & Semester: selected v] [Room: All v]          |
| +------------------------------------------------------------------------+ |
| | EXAMINEES                                                               | |
| | REF-...  Examinee name   EX-... / room / date    [Open scores]            | |
| |                                                 [Focus in roster]       | |
| | SESSIONS                                                                | |
| | EX-... / room / date                          [Filter by session code]   | |
| | [Filter sessions containing matches for '...']                           | |
| +------------------------------------------------------------------------+ |
| Press Enter to filter.   Applied filters stay unchanged while typing.       |
+----------------------------------------------------------------------------+
| Exam / room | Date & time | Readiness / blockers | Status / Action |
| EX-...      | ...         | 12 / 20; conversion pending | [Open scores] |
| EX-...      | ...         | Finalized                | [View]         |
+----------------------------------------------------------------------------+
```

#### B. Session Roster (prospective `/scoring/sessions/{examSession}`)
```text
+----------------------------------------------------------------------------+
| Scoring > Exam EX-...                                                      |
| Exam / room / date             [Scanner] [Print] [Finalize: readiness gated] |
| Assigned: 24   Present & submitted: 20   Absent: 3   No submission: 1          |
| Final scores complete: 12 / 20       Awaiting norms: 3   Remaining: 5          |
+----------------------------------------------------------------------------+
| [ Search examinee name or reference................................. ][ X ] |
| Lookup: [This session v]              (or Other sessions in this year)       |
| +------------------------------------------------------------------------+ |
| | THIS SESSION                                                            | |
| | REF-...  Examinee name        [Open scores]  [Focus row]                  | |
| | OTHER SESSION: EX-... / room / date  [Open scores]                        | |
| | [Filter this roster matching '...']                                      | |
| +------------------------------------------------------------------------+ |
| Progress: [All] [Complete] [Incomplete] [Awaiting Norms] [Not Started]         |
| Source/Mode: [All v]                                   [Clear filters]       |
+----------------------------------------------------------------------------+
| Reference | Examinee name | Final-score progress | Source/Mode | Action      |
| REF-...   | Examinee A    | Complete 6/6         | OMR + Manual | [Edit]      |
| REF-...   | Examinee B    | Awaiting Norms       | Manual Raw   | [Open scores] |
| REF-...   | Examinee C    | Complete 6/6         | Direct Conv. | [Edit]      |
| REF-...   | Examinee D    | Not Started         | --           | [Input]     |
+----------------------------------------------------------------------------+
```

#### C. Score Input Mode 1 (Default — Subtest Raw Scores, Auto-Computes & Converts to 1 Aptitude Score)
```text
+----------------------------------------------------------------------------+
| Scoring > Exam EX-... > REF-...                         [Back to roster]|
| Find examinee [ Name or reference................................. ][ X ]    |
| Lookup: [This session v]   Dropdown: reference / name / exam / Open scores|
+----------------------------------------------------------------------------+
| Examinee name / reference / session / room                                  |
| (o) Subtest Raw Scores          ( ) Direct Final / Converted Scores          |
| Instrument/profile: exact sitting        Approved norm: selected metadata   |
| Raw values belong to subtests. Converted values are one score per aptitude. |
+-------------------------+-------------------------+------------------------+
| Vocabulary       [OMR]  | Computation       [OMR] | Spatial Relations [OMR]|
| Raw: [34] LOCKED [Edit]  | Raw: [20] LOCKED [Edit]  | Raw: [..] LOCKED [Edit] |
| Converted (Verbal): 85  | Converted (Numerical):60| Converted (Spatial):80 |
+-------------------------+-------------------------+------------------------+
| Word Comparison  [OMR]  | Making Marks / Dexterity| General Ability        |
| Raw: [..] LOCKED [Edit]  |                 [MANUAL]|               [DERIVED]|
| Converted (Perceptual):85| Raw: [.....]            | Raw: 34 + 20 = 54      |
|                         | Converted (Manual): 45  | Converted (General):45 |
+-------------------------+-------------------------+------------------------+
| When Edit is active: raw input unlocked + reason + Cancel override          |
| Only dirty requested metrics are saved; unchanged OMR values are excluded. |
| Preview pending/error/awaiting norms is explicit; zero is a valid score.    |
| [Save raw & auto-convert]  [Clear scores...]    Inline validation/conflict    |
+----------------------------------------------------------------------------+
```

#### D. Score Input Mode 2 (Direct Final / Converted Scores — 1 Score Input per Aptitude Area)
```text
+----------------------------------------------------------------------------+
| Scoring > Exam EX-... > REF-...                         [Back to roster]|
| Find examinee [ Name or reference................................. ][ X ]    |
| Lookup: [This session v]       Direct score-page jump; never submits this form|
+----------------------------------------------------------------------------+
| Examinee name / reference / session / room                                  |
| ( ) Subtest Raw Scores          (o) Direct Final / Converted Scores          |
| Enter already-computed final scores, 0–100. No raw input or norm lookup.      |
+-------------------------+-------------------------+------------------------+
| General Ability (G)     | Verbal Aptitude (V)     | Numerical Aptitude (N) |
| Final score: [45]       | Final score: [85]       | Final score: [60]      |
| [DIRECT CONVERTED]      | [DIRECT CONVERTED]      | [DIRECT CONVERTED]     |
+-------------------------+-------------------------+------------------------+
| Spatial Aptitude (S)    | Perceptual Aptitude (P) | Manual Dexterity (M)   |
| Final score: [80]       | Final score: [85]       | Final score: [45]      |
| [DIRECT CONVERTED]      | [DIRECT CONVERTED]      | [DIRECT CONVERTED]     |
+-------------------------+-------------------------+------------------------+
| Each card has exactly ONE numeric score input. No stanine/category field.  |
| Existing auto-derived value can be shown read-only with its current source.|
| An edited card explicitly replaces that area's final source; others remain.|
| [Save final scores]        [Clear scores...]        Final-area coverage: 6/6 |
+----------------------------------------------------------------------------+
```

## 13. Subtest-first Booklet Answer Keys and tactile response tiles — 2026-10-14

Booklet answer keys attach to the pinned instrument version's **subtests and stable item identities**, not cumulative aptitude areas. For example, Vocabulary owns its questions 1–40 and Computation owns its questions 1–30; local numbering belongs to that subtest and does not merge or collide with another subtest's questions. Booklet authoring, answer-key storage, Set resolution, compilation and scoring all use the same exact subtest/item inventory. An aptitude-area total or composite is derived from its configured subtest metrics; it is never an answer-key owner.

Each question's key is authored with a tactile bubble tile displaying the exact response-option token used by that item, in its source-defined order. The tile vocabulary is item-specific: Vocabulary uses pair tokens such as `A-B`, `A-C`, and the other configured pairs; Computation uses `A`–`E`; Word Comparison uses `S` / `D`. Do not normalize these to generic A/B/C/D choices, infer tokens from another subtest, or display choices that are not present in that item's approved inventory. Selected tiles must remain visibly distinct and usable by keyboard and assistive technology.

**Simple and Advanced Sets are explicit version-level modes:**

- **Simple (default):** one Set, `A`. Show no redundant Set tabs or controls; authoring and assignment use Set A without implying alternate forms.
- **Advanced:** only when multiple Sets are explicitly enabled on the Booklet version, author/manage Sets `A`–`D`. Set-specific keys remain attached to the same subtest/item identities and the selected Set is frozen with the Booklet/material assignment. Hidden or disabled Advanced mode cannot be enabled by a request payload or by the presence of old Set records.

An **Accelerator** action opens a bulk-paste modal for rapid key entry. It presents a validation preview before applying pasted answers, using the selected subtest, item sequence, exact option tokens, and applicable Set. Invalid tokens, malformed entries, or a mismatch with the subtest's expected item inventory are identified in the preview and must not be silently coerced or partially applied. The staff member explicitly confirms a valid preview before the draft key changes; existing revision, authorization and audit boundaries remain in force.

This preserves the existing Booklet workspace and authoring vocabulary while replacing cumulative-area key semantics with versioned subtest/item ownership. It does not certify supplier content, item counts, keys, or option tokens: institutional values still require the source and rights evidence in E1.

## 14. Prospective session-centric scoring authority — 2026-10-14

This section incorporates [`docs/planning/SESSION-CENTRIC-SCORING-IMPLEMENTATION-PLAN.md`](../../../docs/planning/SESSION-CENTRIC-SCORING-IMPLEMENTATION-PLAN.md) §10 as a requested planning delta. The plan is a proposal, not founder implementation approval, a delivered cut, or live-state evidence. It does not close R1–R12, E1–E3, or the existing Slice 8/9 work.

### Canonical identity and initialization

- Public scoring and session-scoped print addresses use the existing `ExamSession.id` (E), prospectively `/scoring/sessions/{examSession}`. The unique `GradingSession` (G) remains the internal ledger with its own primary key, status/version/actors/times and all existing score, OMR, result, receipt, audit and historical foreign-key meanings.
- Resolve G only from a freshly institution/workspace-scoped E relation through `exam_session_id`; never use numeric equality, `GradingSession::find($examSession->id)`, dual-table fallback, or client-supplied G as route authority. Expected scoring version remains G's version, separately validated after resolution.
- A shared initializer is proposed only within valid completion/direct-assessment transactions (CloseExamSession, CreateDirectAssessmentCohort, AssignDirectAssessmentSession); scheduler completion uses the same close path, while cancellation/empty invalid lifecycle never fabricate scoring or attendance. Initializer attribution does not grant scoring capability.
- Remove normal public `POST /grading` / `grading.store`, the Open action/modal and callers once all initializer/repair paths are implemented. No public replacement open endpoint. GET, prefetch, search, pending/scanner preview and detail are read-only for grading/domain state. Existing pending-resolution GET mutation is replaced by explicit versioned POST only when its OMR owner contract is satisfied.
- Missing historical G is explicitly `repair_required`, never repaired by read or normal Open. Reconciliation requires an approved, bounded, exact-scope preview and digest; separately authorized apply rechecks scope/source/lifecycle, writes attributable audit atomically, and preserves all existing rows and identities. No reset, blanket sample cleanup, guessed counts, data relabeling, or automatic undo.

### Product trace, ownership and scope

The 50 grouped boundary families are inventoried in plan §3 (close/scheduler/Direct/Registrar, scoring/raw/finalization/import/OMR and nested jobs, results/print/release/consultation/admission/PH/applicant/reports, search/nav/notices/Xiam/receipts/guides/seeds/schema). Every row is prospective until the integrator refreshes exact revision-specific callsites and classifies each as migrated, retained internal, historical reader, unrelated or generated; zero dangling operational callers/aliases/unhandled E-vs-G transport fields is required before cutover. It is not an LSP-complete graph or a claim those consumers are already migrated.

Existing anchors: TIS-S03/S05/S07 and E2-S09/10/11/12 are the scoring/result story anchors; P-GRD-01/02, P-OMR-01/02 and print-ready states are the page/state anchors. Upstream evidence is FR-016/017/018/019/030/031/039–041/086–087, BR-005/007/017/018/035/054/071/072, GF-05/06/07/08/19/20/21/22/23 and REQ-GRD-001–006 / REQ-EXAM-009 / REQ-REP-010. These IDs are trace anchors, not new approval. GF-06's operator-Open language and broader reopening/D-043 correction hold are not silently reinterpreted; the proposed clarification is limited to lifecycle-owned initialization and E addressing. The missing explicit Direct/import story disposition, current R/E readiness, exact live scope/counts and refreshed callsites remain prerequisites.

### Historical data and preservation-gated cleanup

Preserve unique G ledgers, unequal/overlapping E/G numeric IDs, finalized snapshots, revisions, material and OMR pins, receipts, audits, documents/attachments/render hashes, releases, notices and original frozen URLs/payloads. Historic `scope_type=grading_session` print jobs continue to mean G; old unexecuted Xiam @1 proposals refuse/expire, executed receipts and frozen events remain readable without becoming operational shims. Typed historical projection may add a separate fresh-authorized E link only where a verified typed relation exists; ambiguous history gets no guessed destination.

Founder preference for one canonical developer seed and cleanup of competing samples is preserved as a goal, not destructive authorization. Before any cleanup, inventory owned/generated/manual/unrelated records and dependency/history lineage in an approved read-only scope; classify records and exact provenance. Delete/retire only records proven disposable, owned by the scoped fixture, and not referenced by user edits, active work, immutable evidence or history, under a separately approved exact action. No blanket reset/delete, global seeding, or use of existing paper-backed seeders to create a no-paper case. At implementation handoff choose one canonical scoring demo seeder or extend the explicitly owner-approved canonical kit builder path; do not create parallel competing sample families. This choice is not permission to run either now.

### Kit-first preparation dependency and independent holds

The latest approved preparation-navigation authority is `openspec/changes/versioned-test-kit-bundle/HANDOFF.md` §1–3: Test Kits list → code/name Create → zero-version Preparing Kit → Test Setup for subtests/formula plus Aptitude Scoring/norm intervals → explicit assembly; only Answer Sheets and Booklets remain standalone libraries. This dependency is approved but implementation-pending, owned by the kit change. TIS does not ship that journey, create a parallel routine Test Instruments/Norm Packages destination, or claim its component navigation. Existing TIS Test Instruments authoring and Norm package code are partial implementation evidence, not an override of the new navigation owner; contextual/history endpoints remain until its owner delivers a safe cutover.

The kit HANDOFF removes present-record compatibility/backfill/classification, in-flight recovery, deployed queue drain, and historical job-reader compatibility as requirements for disposable samples. This supersedes the older session plan's blanket historical compatibility/queue-drain lane **for disposable samples only**. It does not authorize deletion or presume any record is disposable; preservation and exact lineage review still gate cleanup. Any irreconcilable retained user/history state is escalated as a specific integrity hold, not a compatibility architecture imposed automatically.

Retain distinct R1–R12 and E1–E3 holds: kit preparation does not complete profile/norm recovery, source/rights, raw/finalization/consumer cutover, report/model eligibility, physical OMR, or D-043 correction. Existing manual-raw and manual-converted modes, no-stanine Slice 0–7 evidence, and §13 Booklet work remain intact; approved single 0–100 final score per Aptitude Area semantics are not broadened by this identity cut. Do not restore extra prospective norm outputs.

### Unchecked phase delta

Before code, obtain critical preservation findings and resolve them; reconcile story/GF trace and kit owner dependency; refresh the 50-family exact inventory and all producer/receiver contracts. Then implement scoped E→G context/request-before-validation and three initializer callers, preview-only reconciliation plus separately approved apply, E-led list/roster/input/search/print and no-Open UI, followed by imports/OMR/return-link adapter, downstream/navigation/notices/Xiam/history consumers, canonical seed disposition and integrated evidence. Preserve owner boundaries and shared interfaces; only one integration owner edits shared route/schema contracts. Tests, build, formatters, runtime mutation and seed execution are later parent-owned gates.

Required proof includes unequal-ID collision (e.g. E 101→G 700 and E 700→G 101), missing/incoherent/empty/cancelled rows, direct Registrar/scheduler/manual scorer separation, read nonmutation including pending resolution, exact nested child membership, dirty navigation, historical print/receipt/notice preservation, scoped preview/digest/replay/audit rollback, additive demo ownership and all 50 consumer dispositions. None is claimed exercised by this planning update.
