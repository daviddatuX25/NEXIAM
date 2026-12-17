# Design: Scoped Configuration, Discussions, and Change History

## Context

This planning revision incorporates the founder's Setup/Operations split and independent `GovernancePlanReviewer` findings. It supersedes the earlier mandatory proposal queue and configuration tab in `ProgramShow.svelte`. No implementation work is claimed.

### Observed baseline

- Normalized Department storage and program/staff foreign keys already exist (`2026_10_04_020000_create_departments_and_link_to_programs.php`). Reuse them; reconcile mappings rather than creating department strings on programs.
- Studio routes/controller currently require `GUIDANCE_ASSESSMENT_CATALOG`. Opening Studio to scoped readers/editors must not widen import/activation/runtime/instrument authority.
- `User::actorScope()` currently expands program scope from `staff_profiles.department_id` without establishing current dean ownership. This is a prerequisite repair, not a safe grant model.
- `AdmissionSupportController` projects unfiltered support/internal threads before enforcing PH projection boundaries. Preserve layout but correct payload construction and protected-open auditing.
- Applicant-bound `RecordThread`, messages, and reads exist. They are not general governance discussions; current open/read/send paths need relationship and capability enforcement.
- Benchmark import creates a published set immediately; activation locks the cycle and supersedes previous activations. Neither operation currently supplies the complete Action-level authorization, payload-bound replay, and exact-reviewed-revision contract required here.
- `UpsertProgramQuota` stores actor/from_slots/to_slots/notice history but lacks the required expected-version and serialized/payload-bound replay contract.
- Runtime inspection in this planning session reports `admission_engine.tabfm.driver = in_process`. The dedicated Python service is `tabfm-inference`; the Compose service named `inference` is separate. No live Transformer execution is claimed.
- Studio's displayed sandbox loops `localRecommendations`; its local evaluator reads Tier 4 as cutoff and Tier 3 as regular. Server recommendations are assigned but not rendered. The sandbox endpoint returns recommendations/coverage without backend provenance. Correctness must precede shared preview use.
- Existing screenshots are historical visual evidence, not current browser acceptance. The current source and founder's preservation decision govern the applicant layout.

## Goals / Non-Goals

**Goals:** one configuration home per domain; explicit scoped collaborative editing; attributable recoverable history; contextual inter-office discussion; reviewed reusable advising notes; honest inference provenance; preserved operational consultation interface.

**Non-goals:** consultation redesign, a second sandbox in ProgramShow, mandatory endorsement queue, generic inbox, new engines/dependencies, unrestricted editing, or automated admission/capacity/selection/enrollment from messages/models/notes.

## Decisions

### 1. One surface per job

| Job | Existing surface | Planned change |
|---|---|---|
| Programs/departments | `/setup/programs`, `/setup/departments` | Reuse normalized catalog and existing list/create/edit/activate conventions; no catalog redesign |
| Capacity | `/setup/quotas` | Scoped edit/read variants, contextual discussion and attributable history |
| Benchmark configuration | `/setup/admission-support/tabfm` | Scoped program selector, draft/active identity, calibration, server preview, notes, discussion/history |
| Daily program operations | `/staff/programs/{code}` | Keep Potential/Upcoming/Follow-up/Enrolling/Enrolled; links to authorized Setup contexts |
| Applicant consultation | named `admission-support.show`, `/consultation/applicants/{attempt}` | Keep existing layout/tabs/decision/modal/mobile dock; filter data/actions server-side; published notes within existing relevant content |

Alternative rejected: a Curriculum Benchmarks editor and mini-sandbox in each program operations page. It duplicates configuration and makes draft versus active context ambiguous.

Use existing named routes. Do not create the earlier illustrative `/staff/admission-support/{id}` route or aliases. Program workspace links retain selected program/cycle context but the server reauthorizes those selectors.

### 2. Ownership and authorization

All Queries, HTTP adapters, direct Actions, and replay paths use GF-21 `CapabilityAuthorizer` plus current domain relationships. Authentication, active staff profile, institution, cycle, program/department activity, and assignments must be checked from current server state. Revoke access on subsequent reads/writes even when the actor/model was previously loaded. Frontend hiding is not authority.

| Actor | Benchmark draft / preview | Publish / activate / runtime | Quotas | Governance discussion |
|---|---|---|---|---|
| Program Head | All draft cells for explicitly assigned programs, including exam, GWA, subjects, and RIASEC | Publication: Guidance/designated-TA capability only. Activation, note-sharing, and other existing scoped powers remain separately checked and unchanged by the publication restriction; no instrument/runtime control | Assigned-program edit with quota capability | Assigned-program authorized topics |
| College Dean | All draft cells for programs in active institution-matching departments currently owned through explicit dean assignment, including exam, GWA, subjects, and RIASEC | Publication: Guidance/designated-TA capability only. Activation, note-sharing, and other existing scoped powers remain separately checked and unchanged by the publication restriction; no instrument/runtime control | Same scoped quota capability; not implicit ownership alone | Owned-college authorized topics |
| Guidance / designated TA | Institution/year-scoped draft and preview | Publish through current Guidance/TA capability; existing scoped activation remains a separate operation. Import/instrument/runtime authority stays independent | Existing separately authorized quota path | Institution/year/topic capabilities |
| Explicitly granted Registrar | No benchmark edit or model access inferred | Denied | Scoped read/history only; no routine mutation | Quota topic only |
| Applicants / ungranted staff | Denied | Denied | Denied | Denied |

Department membership does not mean Dean ownership. Keep explicit PH program assignments distinct from college expansion; department activation/reassignment and dean replacement must take effect immediately. Avoid role-name conditions as the decision boundary. Keep the existing `program_head` helper grant set for PH/Dean capability keys where appropriate; Dean authorization still additionally requires current explicit dean ownership of the active institution-matching department. Do not introduce a new Dean helper or treat helper membership as ownership.

Stable operation keys and scoped grant issuance/revocation targets are recorded in `TRACEABILITY.md`. Registrar issuance is narrow quota read/history plus quota-topic discussion access, scoped to institution/cycle/program, and available only through existing setup authority; it is not a general capability-console grant. Read and send are separate topic-specific gates. Note `view` is independent from note draft edit or publication, and applicant note projection additionally requires the existing tiered protected-record relationship.

A dean seeing college programs does not gain unconditional applicant records: D-080 released-result/current-acknowledged-selection or targeted-follow-up relationships still apply, program by program. Protected opens remain audited and fail closed if the required audit cannot be recorded.

The latest founder policy treats Guidance and designated Test Administration as one governance authority lane, not as a new permanent role. Extend the canonical grant/delegation lifecycle deliberately and migrate existing eligible designations without interpreting a single exam permission as global governance authority. Active/planned-year benchmark/note configuration must not be locked solely by a passed calendar/intake close date; truly archived years remain read-only. Do not remove the shared authorizer's deadline checks indiscriminately from quota or unrelated domains.


### 3. Scoped collaborative benchmark drafts

Replace `admission_benchmark_proposals` / pending-endorsement workflow with persistent program/cycle drafts and revisions. Intended persistence: a required institution/program/cycle draft root, current version/base published-set identity and feature-schema digest; append-only revision rows containing the canonical five-tier payload, actor ID, old/new diff, reason, timestamp, predecessor, and stable command receipt identity.

- PH/Dean edit only authorized program cells; payloads cannot smuggle sibling programs, feature definitions, program catalog changes, or activation fields.
- Guidance maintains feature schema/test definitions; schema changes make an incompatible draft require explicit rebase/review, never silent conversion.
- Exactly five tiers: Honors, Regular, Cutoff (Tier 3), Cross-Strand (Tier 4), Negative (Tier 5). Targets follow the established engine contract (positive 1 for Tiers 1-4, negative 0 for Tier 5); these are exemplar labels, not admission outcomes.
- Use the active `AptitudeArea` catalog's exact current key and display name; preserve its current unit/value representation without inventing scientific mappings or conversions. Resolve MEMORY/LANGUAGE construct labels and score units only against instrument-owner evidence. Until then, keep those meanings explicitly unresolved; synthetic developer examples must be visibly labeled synthetic and must not be presented as institutionally mapped, psychometrically validated, percentile-based, or authentic benchmark data.
- Each edit includes `expected_version`, reason, and a stable idempotency key bound to actor/command/aggregate/canonical payload. Lock the root; reject stale edits with current revision/diff and preserve unsaved input. No automatic last-write-wins, speculative merge, or real-time coediting engine.
- Replaying the same command returns the original receipt without another revision/audit. Same key with changed payload conflicts. Reauthorize before replay disclosure.
- Saving a draft does not mutate any published set, active cycle binding, inference snapshot, or admission state.
- An explicit restore creates a new draft revision referencing the selected historical revision and requires reason/version authorization; it never erases history or changes live activation.

Intended seams: scoped `AdmissionSupportSetupDashboardQuery`, `SaveProgramBenchmarkDraft`, and `RestoreProgramBenchmarkDraftRevision` with FormRequests using the same Action capability. Names are implementation targets, not existing/shipped symbols.

### 4. Reviewed publication and separately scoped activation

Only current Guidance/designated-TA publication capability may publish a benchmark set. A dual-designated academic actor may publish only when the actor separately holds the genuine current Guidance/TA authority; PH or Dean scope alone is not publication authority. Remove obsolete PH/Dean publication helper grants and explicit grants safely during implementation, without inventing a permanent TA role or role-middleware decision path.

Guidance/designated-TA publishers review exact program revisions and construct an immutable full set. Every changed program must be within the publisher's institution/year capability scope; unchanged program content stays identical to the pinned current base. Normal publication cannot silently drop programs. Explicit catalog-retirement exclusions require independent catalog-owner approval and preserved historical lineage.

Publication captures an exact revision manifest, predecessor set, feature/content SHA-256 digests, actor, reason, and command receipt. Review cannot mean 'whatever is latest': draft changes or a replaced base between review and publish conflict.

Activation remains a separate operation with its existing current scoped authority; this publication-only restriction does not silently revoke PH/Dean activation where current capability and program-delta checks authorize it. Because current storage activates a whole-cycle set, enforce its program delta against the latest live base before permitting a narrow actor to use it. Reject stale bases, unauthorized sibling changes, omissions or whole-set rollbacks. A program revert creates a new successor carrying that program's historical content plus the latest unchanged sibling content, then uses the ordinary Guidance/TA review-publication and separately authorized live-use flow. Prior results, note usages and admission state never change.

At the authoritative publication Action, recheck current Guidance/TA capability, institution/year scope, exact manifest/revision/base/schema/content identity, expected version and payload-bound idempotency. All HTTP, queue, import, seed, system, and other adapters/replay paths invoke that same Action; none may confer publication authority from a helper role, actor-supplied context, trusted-context omission, or stale preflight. Every non-HTTP caller must carry an explicit server-owned trusted execution context with declared purpose and permitted scope. HTTP payloads cannot claim that context; null actor/request fields or omitted context never bypass authorization. Migrate every current caller; remove obsolete PH/Dean publication helper grants/explicit grants without revoking unrelated activation, note-sharing, discussion, quota, or case powers.

Published content and children are immutable through supported write paths. Verify canonical content integrity before use/activation; hash alone does not enforce immutability. Describe hashes as content digests, audit history as attributable/tamper-evident where supported, not individual cryptographic signatures.

Historical inference results remain pinned to their original input, activation ID, set/version/schema/content digests and actual backend. Carry this identity from evaluation into snapshots; do not reread a newer activation afterward and stamp its hash on an older evaluation. Activation does not recalculate or rewrite previous consultation evidence.

### 5. Separate governance discussions from case-private threads

Keep existing `RecordThread` applicant-bound. Add separate staff governance thread/message/read persistence with required `institution_id`, `program_id`, `academic_cycle_id`, topic (`benchmark`, `quota`, `advising`), subject, creator, timestamps, and open/read-only/closed state. Messages may reference a revision or quota receipt in the same scope. Never require a fake applicant or make `admission_attempt_id` nullable to hide two different privacy domains.

Use shared presentation primitives/composer where useful, not a broad generic messaging backend. College-level comparison may link scoped program discussions; no global channel/participant picker/general inbox is introduced.

- Participants resolve from current capabilities and explicit assignments, never client-submitted actor/role/program fields.
- Independent `canRead`/`canSend`: closed/read-only history remains readable by currently authorized readers; only open threads permit sends. Reassignment/revocation removes future access, not historical attribution.
- Validate route program, cycle, institution, thread context and any referenced revision/receipt before reads, sends, open/close, or marking read.
- Message append/open/state changes have actor-bound idempotency and audit; stable pagination and read markers prevent the whole history from loading indefinitely.
- Applicant internal threads additionally require qualifying released/current case relationships and D-080/D-092 filtering. Do not project all attempt threads to a PH related to only one program.
- Governance threads carry configuration content, not applicant PII or unrelated clinical/counseling notes. No automated copy from case to governance. The UI states 'No applicant details' near the governance composer; enforce structured context separation and escaped text, without claiming free-text PII can be perfectly detected.
- A message saying 'approved' does not change quota, benchmark activation, selection, follow-up resolution, or enrollment. The corresponding authorized business Action is still required.
- No UI hard deletion or message rewriting; corrections are new messages. Institutional retention policy remains governing; broader retention/deletion workflows are not invented here.

Registrar scope: explicit quota read/discussion only, including that scoped quota history. No benchmark/advising thread access, applicant-internal threads, or quota mutation from this grant. Existing broader Registrar workflow permissions remain separate.

### 6. Reusable advising notes

Many short program/year sticky notes have independent note IDs, shared drafts and immutable revisions. Assigned PH, current owning Dean and Guidance/designated TA can edit/share/unshare/restore within their current capabilities and program scope, without a mandatory counselor approval. Note-read remains independent and consultation additionally requires the current protected case relationship.

Current shared revisions for each eligible note appear in the existing relevant consultation advising area. Drafts and discussion text do not become advising instructions. Each use pins the exact note/revision/publication; edits/reverts/unsharing do not rewrite earlier receipts or enact decisions.

Replace the existing one-note-per-program/year uniqueness with an index supporting multiple notes, retaining old note/revision/publication/usage IDs and content as one board card. Every mutation/copy/share request identifies the exact note ID; no caller may arbitrarily choose the first note for a program. The old body is not split into new notes by guess.

Copying a selected source revision creates a new target note draft with source provenance at version zero; existing target board notes stay unchanged. An explicit edit of an existing target must name its note ID and version. No automatic year rollover, sharing or source mutation. Truly archived years remain readable but immutable.

### 7. Quota changes remain a separate business command

Extend existing `UpsertProgramQuota`; do not write capacity through benchmark saves or discussion endpoints. Preserve the `PROGRAM_QUOTA_MANAGE` decision boundary and D-087 Registrar routine-write denial. Remove role-helper-dependent scoping from decision paths.

Do not assume a universal cycle/program/quota/selection lock order: current selection writers use inconsistent sequences. Before any quota edit/create implementation, inspect every quota, reservation, and selection writer; design and document one compatible protocol, including serialization when the quota root is absent, and align all participating writers as an explicit prerequisite. Only after that alignment may quota edit work proceed. Require expected version, institution/cycle/program consistency, reason, and canonical payload-bound idempotency. History records exact original from/to/version/actor/reason even after subsequent edits. If capacity falls below current commitments, preserve existing reservations and display over-capacity; never evict, reject, transfer or release an applicant implicitly. Post-commit notices reuse the existing notification domain contract, not a second notification service.

### 8. Shared consultation playground and truthful runtime

The shallow workspace's Preview action opens a read-only playground using the real consultation result presentation, not a Try sample scores editing tab or a second local scoring implementation. It evaluates an exact saved draft or current active source through the existing provider and preserves request/revision/set/activation/backend identity. Preview disables applicant evidence capture, decisions, messages and record mutation while actual consultation keeps those operational controls.

Inputs use actual feature definitions and explicit missingness; display labels/units match verified catalog. Respond with request/input identity, program/draft revision or active activation/set identity, content/schema digests, index, bands, cutoff comparison, and actual backend/fallback reason. Browser cancellation/request identity prevents late responses overwriting newer inputs; old results are marked stale while input is changed. Error/unavailable is explicit, not a fabricated local score. Radar geometry may remain local presentation but does not become a second business evaluator.

Remove the local compatibility evaluator from the displayed result path and fix Tier 3 semantics. Real Python verification must separately exercise the dedicated Compose `tabfm-inference` service, verify model readiness and actual `tabpfn_pytorch` output, then observe PHP/Studio end-to-end provenance. Unit/fake-backed tests, health alone, and a fallback response do not prove Transformer execution. If only fallback is available, report that fact; manual consultation stays usable.

## Minimal UI contracts (illustrative data only)

These earlier illustrative layouts are historical; the latest shallow-workspace block below governs the correction. Preserve their scope/transaction/privacy intent, not the obsolete permanent side panel or counselor-only publication controls.

Operate mode; reuse StaffLayout, PageHeaderBar, existing controls/tables/tabs, typography and themes. No descriptive card wall, invented staff names, decorative metrics, or PASS/admission promises. Preserve actual catalog vocabulary.

### Studio: one selected program, contextual collaboration

```text
+--------------------------------------------------------------------------+
| Setup / TabFM Studio                       Cycle [2026 v]  Program [BSIT v]|
| Active v1   Draft r4   Edited by [actor]          [Save draft] [Activate*]  |
+--------------------------------------------------------------------------+
| [Calibrate]  [Sandbox]  [Advising notes]  [Sets]  [History]                  |
+-----------------------------------------------+--------------------------+
| Tier       Strand    GWA   [aptitude columns]  | [Discussion] [Changes]   |
| 1 Honors   STEM      91.0  ...                 | Topic [Benchmarks v]     |
| 2 Regular  TVL-ICT   86.0  ...                 | [actor] 10:20            |
| 3 Cutoff   GAS       83.0  [editable cells]     | Review the Math cutoff.  |
| 4 Cross    HUMSS     88.0  ...                 |                          |
| 5 Negative GAS      78.0  ...                 | [Message...           ]  |
|                                               | [Send]                   |
| Reason [...................................]  | No applicant details     |
+-----------------------------------------------+--------------------------+
```

`Publish*` is Guidance/designated-TA only and opens exact-set/revision/diff confirmation; it is not 'publish unsaved draft'. Activation remains a distinct operation under existing current scoped capability, including any authorized PH/Dean scope, and is not a consequence of save or publication. Import/runtime controls remain separately gated. Editing is explicit and versioned; readable program comparisons are available to authorized Deans without another editor.

### Quotas: existing job, explicit contextual history

```text
+--------------------------------------------------------------------------+
| Setup / Quotas                       Cycle [2026 v]  Program [BSIT v]     |
+-----------------------------------------------+--------------------------+
| Capacity 120   Committed 92   Remaining 28     | [Discussion] [Changes]   |
| Slots [120]  Reason [.......................] | Topic: Quota             |
|                               [Save quota*]   | [actor] 10:20            |
|                                               | Can we add a section?    |
| History: actor | 100 -> 120 | reason | version | [Message...     ] [Send] |
+-----------------------------------------------+--------------------------+
```

`Save quota*` is absent for read/discussion-only Registrar staff. Discussion and history remain useful without edit access. These figures are not live data.

### Operations: preserve, link, and bound

```text
Program workspace: existing lists + [Open Studio] [Open Quotas]
Applicant workspace: existing layout + existing Case Threads
                     + published program note in existing relevant content
```

No replacement applicant ASCII is offered as a new layout contract. Preserve current Guidance composition, applicant decision modal, released-score table/charts, navigation and mobile dock; PH/Dean projection differs by authority, not by a new page.

Mobile: retain cycle/program selectors; one full-width active tab at a time. Discussion/Changes opens a full-width view with Back to editor and preserved unsaved state, not a squeezed permanent right column. Horizontal scrolling belongs to the five-tier table only; labeled numeric inputs supplement sliders. Keyboard order, focus return, error association, loading/denied/empty states, theme/zoom and touch targets use incumbent kit conventions.

Required states: no active cycle, no assigned program, no active set, no draft, ready/read-only, dirty/saving/saved, stale-version conflict, changed-feature-schema, validation error, scope revoked, preview pending/stale/unavailable/fallback, unpublished/published/retracted note, closed/read-only discussion, and zero/over capacity. Empty guidance names the next permitted action in one sentence; errors preserve input.

## Trace and acceptance gates

- PRESERVE legacy `Admin/Courses/Index.svelte`, `Create.svelte`, `Edit.svelte` list/form/activate feel where catalog work is necessary; do not duplicate obsolete legacy quota/department fields.
- PRESERVE existing greenfield shared consultation and operational ProgramShow shape. REWRITE unsafe scope/state/replay/projection boundaries. Add bounded governance discussions/drafts/notes as explicit founder-approved extensions; never infer they existed in legacy.
- Map each changed behavior to FR/BR + GF + story + page/state + spec scenario + behavior evidence. FR-053/D-087 quota rules remain intact; FR-054/D-092 case rules remain intact; record the bounded non-case governance addition and PH draft-write exception to BR-017 before code.
- Campus mappings and psychometric labels require evidence; if unresolved, record the exact hold rather than seeding invented institutional facts. Synthetic demo rows must be labeled as such.
- The three change-local specification deltas are present and passed the parent strict OpenSpec contract gate. This closes the planning contract gate only; code, runtime, institutional catalog, and unit evidence remain pending.

Behavioral proof must cover member-not-dean denial, dean replacement/deactivation, inactive/cross-institution IDs, actual Tier A/Tier B Inertia/JSON filtering, two-program thread isolation, read-only history, revoked direct Action/replay access, stale edits, same-key changed payload, exact activation and evaluation provenance under races, quota edit-versus-selection and over-capacity, published-note-only projection and explicit future copy, and zero authoritative mutations after messages/previews/notes.

## Risks / Trade-offs

- Shared editing without live coediting is deliberately boring: explicit conflict/reload avoids silent loss and a collaboration-engine dependency.
- Separate case/governance storage repeats a small amount of structure but prevents applicant/privacy semantics becoming nullable and implicit.
- Guidance publication is the safety boundary, not a mandatory PH/Dean endorsement bureaucracy. Future policy changes require an explicit decision.
- Existing happy-path tests and screenshots are not proof of current role isolation or UI preservation. Browser acceptance must inspect actual role-scoped payloads and desktop/mobile surfaces.
- A real Python backend may be unavailable even while fallback is useful. Report actual runtime provenance; do not block manual consultation or claim model validity.

## Implementation sequence and handoff

Execution waves and file ownership are mandatory to avoid shared-file races:

1. **Shared contract/API owner (one owner):** define/implement the shared capability catalog and types/schema/API surfaces first, with one named owner for `CapabilityCatalog` and shared route files. That owner publishes the stable interfaces and migration/route contract before downstream slices start.
2. **Disjoint backend slices:** after the shared contract lands, assign benchmark drafts/publication, quota protocol+Actions, governance discussions, notes, and applicant projection to separate owners with disjoint target files. Shared routes and `CapabilityCatalog` remain with their single owner; other agents provide route/capability needs as interface requests, not parallel edits.
3. **Frontend integration:** begin only after backend request/response and authorization contracts stabilize. Assign frontend areas disjointly; integrate consultation changes against the existing layout, never duplicate it.
4. **Parent integration gate:** the parent alone runs union checks, Pint, build, and browser acceptance once per gate after all slices land. Workers do not run checks or formatters mid-flight.

Follow `tasks.md` ordering, including quota lock-protocol alignment before quota write work. No code edits are authorized by this planning operation.

At delivery, update tasks, the master checkpoint and the owning change HANDOFF with verified credentials, non-destructive recreate/reset commands, active/draft starting state, scoped URLs, preserved consultation evidence, runtime backend/model limitations, and remaining institutional evidence holds. Do not reset existing demo/application data merely to reproduce this plan.

## Shared calibrator recovery cut — founder direction 2026-10-05 (HISTORICAL CUT)

**Status:** delivered historically; exercised evidence is in HANDOFF §6. This records the prior recovery cut only, not the latest delivery or publication policy. Later founder-approved refinements supersede its presentation and any Guidance-only activation implication. Its historical recovery, integrity, scope, shared-draft, and model contracts remain binding where not changed by the latest section below.
### Intent and authority

The former Studio's program rail and bounded calibration forms are useful interaction evidence. Preserve those interactions, but do not restore min/max synthesis, browser-computed matching, hardcoded defaults, or Save & Activate All. Configuration remains in Setup; applicant consultation and ProgramShow remain unchanged. This extends GF-GOV-BENCH-01/02/03/04/05/07, BR-024, and the existing setup/state trace.

### Recovery contract

- Historical published sets and activations remain unchanged. Old hashes identify historical import payloads; a mismatched modern digest must not be overwritten or treated as proof of corruption or intact historical content.
- Identify the known historical schema/tier format explicitly. Other integrity failures still fail closed; no generic integrity bypass.
- Authorized explicit recovery snapshots the source rows and their current computed digest, historical stored digests, actor, reason, institution/cycle/program, and original activation. The snapshot is recovery evidence, not verification of original authored content.
- Map historical Honors High (1) to Honors (1), Regular (3) to Regular (2), Cutoff (4) to Cutoff (3), and Below Cutoff (5) to Negative (5). Preserve the unused Honors Low row in the historical source/snapshot. Cross-Strand (4) has explicit missing values; do not manufacture it or relabel Honors Low as Cross-Strand.
- Recovery creates append-only scoped drafts with source provenance, expected-version conflict handling, payload-bound replay, current capability checks, and audit. Reads must not create drafts.
- Draft saves may retain unresolved recovery cells. Provider evaluation, publication, and activation cannot consume an incomplete recovery. Guidance must supply required Cross-Strand values and review exact current revisions for every source program before publishing a successor.
- Successor publication preserves every source program, pins the full reviewed revision manifest and source snapshot, and uses canonical current feature/content hashes. Concurrent source, activation, schema, or draft changes conflict. Publication does not activate; existing Guidance-only exact-set activation remains separate.
- No automatic reevaluation, applicant/pool/decision/quota/release/enrollment changes, resets, or new institutional claims.

### Surface and states

Restore an authorized program rail (horizontal on small screens), explicit cycle selection, clear active/draft/recovery identity, and usable empty-state guidance. Selecting a program opens its context; do not silently select another program. Guard dirty edits and pending writes on navigation.

Present five-tier cells in familiar per-tier forms using the existing kit. Sandbox numeric controls retain explicit missingness; sliders supplement populated synthetic applicant inputs only and never generate scores or benchmark cells. Existing request cancellation, stale-result rejection, source identity, and backend/fallback provenance remain authoritative.

Known historical contexts render a recovery explanation and the explicit Recover as draft action instead of a fatal page. Existing modern-set integrity failures remain errors. Publication review must distinguish recovery from active content and show incomplete-program prerequisites without exposing unauthorized sibling cells.

### Code map and acceptance

- `system/resources/js/Pages/Setup/AdmissionSupport/TabFmStudio.svelte` and `Components/admission-support/TabFmBenchmarkCalibrator.svelte`: restore rail/forms and wire recovery state without changing consultation.
- `system/app/Setup/Queries/AdmissionSupportSetupDashboardQuery.php`, benchmark Actions/preview Query, governance controller/request/routes, and scoped recovery persistence: expose recovery, preserve immutable source, save/review/publish through current authority.
- Given a known historical active set, opening an authorized context displays provenance and recovery controls without rewriting data.
- Given explicit recovery, original cutoff values occupy Tier 3, Cross-Strand stays missing, and saving creates a versioned draft without activating.
- Given incomplete recovery, preview/publication fails with actionable validation. Given completed exact revisions for every source program, Guidance can publish and separately activate an intact successor.
- Given revoked scope, altered source, stale revision/activation, or changed replay payload, commands deny/conflict without mutation.
- Parent verification: focused Compose behavioral suites; one integrated frontend build; authenticated desktop/mobile recovery, save, sandbox, publication/activation and PH scope checks. Record exercised evidence in HANDOFF/tasks/master only after verification.

## Counselor-friendly range editor — approved ASCII direction 2026-10-05 (HISTORICAL CUT)

**Status:** delivered historically; exercised evidence and limits are in HANDOFF §7. This records prior range-cut work, not the latest delivery or active interface contract. The latest one-range preparation rule and shallow editor below supersede per-tier authoring and any former Guidance-only activation implication. It remains an Operate-mode refinement within the staff UI kit, not a replacement visual identity or institutional calibration/model-validity approval.
### Job, evidence, and disposition

- Guidance and assigned Program Heads select a program, enter familiar ranges, save a shared draft, and move to the next program. Guidance alone reviews, publishes, and separately puts an exact published version into use.
- Incumbent interaction evidence: `system/public/admission-benchmark-studio.html` (program rail, strand/interest choices, subject-grade ranges, three From–To bands, Save and next program); `docs/data-gathering/benchmark-wizard.html` provides related guided-authoring evidence. Both were source-inspected; the public range mock and current Guidance hub/editor were browser-inspected during approval.
- PRESERVE the range mock's authoring shape. REWRITE local-only save, authorization, concurrency, and publication boundaries through the existing scoped governance Actions. REJECT unverified match-percentage promises, automatic admission/rejection, browser scoring, fabricated defaults, and implicit activation.
- Retain FR-085/D-093, BR-024/025, GF-21/GF-22, and GF-GOV-BENCH-01 through 08. Layout approval does not replace the canonical five-tier requirement or authorize the differing synthesis formulas in the two mocks.

### Approved surface brief

1. **Hub:** Admission support; academic year and semester; one TabFM card with factual readiness and Open TabFM; one empty slot saying “Contact the developer to add a new admission model.” Do not present YuKee as an installed/available model or make the empty slot a fake upload action. Previous versions are secondary.
2. **Editor:** program rail and search; selected program/title; Draft / Not in use state; Benchmarks, Try sample scores, and Previous versions navigation. Main form contains preferred school strands, career interests, Honors range, Regular range, Cutoff range, and expandable subject-grade ranges. Every numeric range uses labeled From and To inputs. No five-tier button row in the everyday form.
3. **Actions:** required Reason for change, Save draft, and Save and next program. Advance only after a confirmed successful save; errors/conflicts preserve input and current program. Discussion and Change history open on request rather than occupying a permanent right column. Existing Advising notes remains accessible as a secondary authorized action; this refinement does not remove its feature.
4. **Copy and technical detail:** use short instructions, consistent staff/catalog vocabulary, and action labels inspired by ASD-STE100; no claim of standards compliance. Move hashes, internal field keys, model targets, and runtime internals into authorized Technical details. Missing required values and unconfirmed score units remain concise visible field-level blockers, not concealed warnings.
5. **Responsive and scope:** replace the program rail with a labeled Program selector on phones; vertically stack range fields without page-level horizontal overflow. The same authoring form serves Guidance and Program Heads, with server-filtered assigned-program scope and Guidance-only publication/activation controls. Preserve dirty/pending navigation guards, keyboard/error association, and existing consultation layout.

Approved composition (blank fields are not seeded or suggested scores):

```text
Admission support / TabFM
Program benchmarks              [Academic year · Semester v]
[Benchmarks] [Try sample scores] [Previous versions]

Programs          BSIT · Information Technology
[Search...]       Draft · Not in use
> BSIT            Preferred school strands [checkbox choices]
  BSCS            Career interests        [checkbox choices]
  BSN
                  HONORS RANGE
                  Score                       From       To
                  Overall grade               [     ] — [     ]
                  Verbal Aptitude             [     ] — [     ]
                  Numerical Aptitude          [     ] — [     ]
                  ...catalog test scores

                  REGULAR RANGE
                  ...same labeled From–To fields

                  CUTOFF RANGE
                  ...same labeled From–To fields

                  > Subject grade ranges
                  Reason for change [                       ]
                  [Save draft] [Save and next program →]
                  [Discussion] [Change history]
```

### Approved range authoring contract — implementation authorization

The founder explicitly approved: Honors uses its upper endpoint, Regular its midpoint, and Cutoff its lower endpoint. These prepare the three main model examples for Guidance review; existing other-strand and below-cutoff examples remain explicit, never automatically synthesized. Saving never publishes or activates.

- Persist optional `content.authoring` in the existing immutable revision JSON beside `content.tiers`, including `version: 1`, `ranges` maps for `honors`, `regular`, and `cutoff`, `preferred_strands`, and `interests`. Each numeric range is `[from, to]`; each endpoint is a numeric value or explicit null. Preference choices are review metadata; exact per-example categorical/binary cells stay explicit for review, not automatically assigned from checkbox order.
- Server authority derives numeric cells for tiers 1–3 from entered complete ranges. Midpoints round to existing two-decimal benchmark precision. Use existing finite numeric storage bounds and precision, require From ≤ To, and permit overlap because these are example-profile ranges, not disjoint admission bands. Do not infer percentiles or score units.
- A range key not authored leaves the existing explicit model cell unchanged. A partial pair or two explicit null endpoints produces a missing model cell; incomplete pairs may save as drafts but cannot preview/publish. Optional fully missing pairs remain allowed where the existing schema permits missingness. Existing completeness/integrity checks still apply to every required cell of all five profiles.
- Only pinned-schema numeric features may occur in range maps. Preserve exact ranges in revision diffs, payload-bound replay, history, restore, and explicit rebase; incompatible feature schema requires review/rejection, never silently dropped metadata.
- Historical single-point data shows blank range endpoints plus its existing model value. Do not fabricate endpoints or substitute PROFILE_* for VERBAL/QUANT. Other-strand/negative examples remain available for explicit authoring in secondary review; incomplete recovery remains non-consumable until completed.
- Guidance reviews exact saved revision(s), ranges, and actual model score/strand/interest cells before the existing full-set publication command. Published canonical content remains five-tier; the immutable publication revision manifest retains range provenance. Activation remains separate.

No new inference provider, institution-validated data, automatic admission decision, or hidden local-only save is authorized. Existing modern integrity and historical recovery rules remain unchanged.

### Acceptance and bounded verification

- Assigned PH and Guidance can locate a program, enter ranges, and save without interpreting tier targets, hashes, or internal keys.
- A successful Save and next program persists the exact author input before navigation; denied/stale/invalid/unconfirmed saves never advance or discard input.
- Reopening restores the exact authored ranges; review shows exact model values and any unresolved prerequisites before publication; no publication or live use is implied by saving.
- One integrated build, only affected behavioral checks, and one batched desktop/mobile Guidance/assigned-PH inspection; fix material findings together and confirm at most once. Do not repeat the preceding cut's broad verification cycle solely for this interface refinement.

### Suggested review order

- Start with the familiar authoring form and explicit missingness.
  [`TabFmBenchmarkCalibrator.svelte`](../../../system/resources/js/Components/admission-support/TabFmBenchmarkCalibrator.svelte)
- Check confirmed-save navigation, pending outcomes, and scoped review before live use.
  [`TabFmStudio.svelte`](../../../system/resources/js/Pages/Setup/AdmissionSupport/TabFmStudio.svelte)
- Verify the approved mapping and complete-consumption rules.
  [`BenchmarkRangeAuthoring.php`](../../../system/app/AdmissionEngine/Support/BenchmarkRangeAuthoring.php)
- Check immutable authored ranges, exact replay, and publication completeness.
  [`SaveProgramBenchmarkDraft.php`](../../../system/app/AdmissionEngine/Actions/SaveProgramBenchmarkDraft.php) · [`PublishProgramBenchmarkSet.php`](../../../system/app/AdmissionEngine/Actions/PublishProgramBenchmarkSet.php)
- Read consumer regressions and guarded synthetic seed setup.
  [`BenchmarkRangeAuthoringTest.php`](../../../system/tests/Feature/Admission/BenchmarkRangeAuthoringTest.php) · [`GovernanceDemoSeeder.php`](../../../system/database/seeders/GovernanceDemoSeeder.php)



## Guided implementation path — founder correction 2026-10-05 (HISTORICAL CUT; SUPERSEDED BY §18)

**Status:** earlier cuts were historically delivered; their evidence is in HANDOFF §§6–7. This section is not the newest delivery or current authority for publication, activation, subject schemas, range preparation, or editor navigation. The latest authoritative refinement in §18 controls; unchanged external holds and previous evidence remain.
### Target workspace and honest cues

```text
TabFM
Program [BSIT v]      Academic year [2025–2026 · Sem 1 v]
BSIT · Information Technology           [Preview] [More]

[Benchmarks · needs values] [Advising notes · none] [Discussion · 2 new]

[Cutoff]   Regular   Honors
Score                                      From       To
...current catalog fields                  [   ] — [   ]
> Subject grades       > Strand and interest preferences
Unsaved changes                                      [Save]
```

The “2 new” count is illustrative, never a seed/default. Switching a local tab/band or opening/closing Preview retains unsaved input. Actual program/year/page changes remain guarded. One main area is visible at a time; no permanent discussion sidebar, expanded history wall or model telemetry. History/versions/revert stay in More, while required missing-value/conflict/access warnings remain actionable.

| Cue | Authority and meaning | Presentation / effect |
|---|---|---|
| Benchmarks needs values | Selected saved/current content required cells and partial authored pairs; distinguish no content, recovery, schema conflict and integrity failure | Amber action cue for incomplete data; error cue for true unusable/conflicted source. Opens relevant fields/details; never disables otherwise authorized draft entry/save |
| Advising notes none | Zero notes readable in selected program/year | Neutral cue, not a model/admission blocker |
| Notes drafts only / shared count | Exact permitted note aggregate counts and current sharing state | Drafts do not masquerade as live advice; inaccessible totals never leak |
| Discussion N new | Distinct readable unread threads for this actor/scope, using existing read cursors and authorized topics | Accent count/text; own activity excluded. Reading a notification/tab does not clear all threads; selected visible read boundary updates the cue |

Use words/accessibility labels with color, not color alone. Refresh after accepted edits/sharing/read events, on selected-scope change and via existing notification refresh paths; reject late old-scope responses. Notifications retain their own delivery/read lifecycle—no second inbox or invented count source.

### Catalog facts and safe gate

READINESS's [official catalog crosswalk](READINESS.md#tagudin-undergraduate-program-catalog-evidence--2026-10-05) cites both official ISPSC pages. It confirms 11 Tagudin undergraduate award families, five BSEd majors and three BSBA majors, not exact codes/current-cycle offerings or every department assignment. Read-only live inventory found 19 active rows; several source-verified family names have zero benchmark content, whereas unlisted seeded entries carry historical exemplars and some linked operating records. An uneditable program is therefore not evidence of a dummy.

Before catalog mutation, the authorized catalog owner must approve target institution/year, exact IDs/codes, major-choice representation and department assignments (especially BSIT), then a forward retirement/disposition manifest. “Remove from current offerings” must preserve linked cases, staff historical access, old exemplars/revisions/activations/usages and original IDs; no automatic transfer, rename of a different award, hard deletion or reset. BSPSY (BS Psychology) must not become BA-Psych (BA Psychology) by alias. Correct reference/department/benchmark/import paths so unoffered entries cannot reappear after seeding/import.

Do not simply set `programs.is_active=false` before lifecycle review: current governance and case scope use that flag, and historical recovery demands full source coverage. A catalog retirement must distinguish new-offering/picker eligibility from historical case access and explicitly account for excluded profiles in a future dataset. An approved retirement manifest—not a silently partial full-set import—resolves the old coverage gate. Complete required retained profiles and schema integrity still remain mandatory before live use.

### Authority and model seams

Reuse canonical GF-21 grants, current actor/program/department/year relationship queries, immutable revisions, expected versions and replay receipts. The existing whole-cycle set/activation representation can remain if a reviewed changed-program manifest and delta check compose a successor from the latest live base, carry unrelated programs unchanged, and reject stale sibling changes. Do not grant PH/Dean the unrestricted global activation/import/catalog/instrument capability as a shortcut. If those boundaries cannot be kept behind existing Actions, stop at this contract and revise the implementation seam before code.

For real offered programs lacking exemplars, provide explicit start/save of a missing-valued draft against an approved schema/source; reads do not create it. Historical source integrity/recovery must be honored rather than bypassed. No prior score is inferred into a From–To range, and no missing cross-strand/negative profile or source feature is synthesized.

Sticky notes use independent identities/history while retaining all previous FKs. The board offers search, New note and compact cards; one card editor plus Save/Cancel, one change reason at persistence, and history/share/revert in secondary actions. Shared advice remains program/year/case scoped and distinct from private counseling and discussions.

Extract shared read-only TabFM result presentation from operational consultation wiring. Restore readable actual match-band labels (not merely colored percentages), ranked selection and supported applicant/benchmark hexagon comparison in both real consultation and Preview. Missing/unmapped values are unmeasured, not zero; no unsupported percentile/construct claim. Keep the model frame and exact unavailable/readiness reason when not evaluated. Preserve supplemental-evidence capture, release/evidence, decision/referral/pool/quota behavior, private threads, lookup/QR and mobile layout in the real case; those actions cannot execute in the playground.

### Tracer-bullet cuts and true dependencies

1. **Catalog reconciliation and safe retirement:** end-to-end approved offering picker + historical preservation + seed/import prevention; gated on catalog-owner evidence. This can be investigated now, but no mutation is authorized by public-source absence alone.
- **Scoped editing, publication, and live versions:** Guidance/TA can publish; Guidance/TA plus current authorized PH/Dean may start/edit/save all draft cells and perform separately authorized existing live activation/use/revert operations for permitted programs. No PH/Dean publication authority. Sibling and prior-case data remain unchanged. Can begin on existing IDs independently of the catalog hold; authentic mapping still gates catalog acceptance.
3. **Shallow benchmark workspace:** direct band editing and scoped benchmark badge, More actions, dirty/pending-safe tabs and responsive layout. Blocked by cut 2's resolved API/operation contract; no deep navigation/wizard.
4. **Many sticky notes:** board, individual save/share/unshare/history/copy/revert and consultation projection with migrated old IDs/usages. Blocked by cut 2's common authority/lifecycle contract, not by benchmark UI work.
5. **Discussion and tab cues:** standard selected conversation plus empty-thread/read-boundary unread counts, notes empty/drafts counts, notification refresh and no cross-scope/self-message leakage. Core discussion can begin with cut 2; final notes cues require cut 4 and common workspace integration uses cut 3.
6. **Shared consultation card and playground:** real hexagon/named bands/unavailable states and read-only Preview using exact server source, while preserving existing case operations. Can proceed on current result DTOs; Preview integration uses cut 3 and multi-note consultation integration uses cut 4.

Every cut delivers schema/API/UI/consumer behavior where applicable, not a horizontal backend-only ticket. Catalog hold and quota tasks 4.0–4.3 must not artificially block unrelated workspace work. A ticket is executable only when its actual prerequisites are satisfied; no ready label substitutes for an approved OpenSpec contract or external catalog decision.

### Additional source-seam findings — read-only, not fixed

- Current selector eligibility is independent from exemplar coverage, but the editor clones null when a valid program has no examples/draft. The empty message incorrectly calls that a missing feature catalog. Ordinary save also requires a negative anchor even for a draft, while new incomplete-draft entry must defer consumption-only requirements.
- Distinguish no global schema, modern schema without this program, and recognized historical source without this program. Initial schema bootstrap remains separately instrument/catalog-authorized. C2 must define an explicit approved-schema/reconciled-source draft-start path; it cannot borrow sibling values, use a historical integrity bypass or wait for the user to fabricate a Tier-5 anchor.
- Current normal publication authorizes all nonzero cycle drafts; narrow publishers must authorize only the actual changed manifest and preserve base siblings. Current activation authorizes through the first exemplar rather than a changed-program delta, so widening a helper grant alone is insufficient.
- Current discussion unread counts include self messages and do not recognize unseen empty threads. MarkProgramGovernanceDiscussionRead's topic-capability helper is not called by its handler; enforce fresh read authority at the Action, not just the authenticated controller, before adding cues.
- Provider band enums are `high_match`, `moderate_match`, and `below_threshold`. Use readable words for those exact results (High match / Moderate match / Below threshold), not a new client threshold or invented fourth band. Current hexagon missing values become zero coordinates and its no-selection text claims normalized percentiles; the shared result view must remove those unsupported implications while retaining genuine six-axis evidence.
- Consultation card currently marks every source Active and wires supplemental capture even without a real attempt. Preview must carry active-vs-draft identity and isolate display from operational controls, not merely pass a null ID into a no-op submission.

### Bounded acceptance and evidence

- Given each current permitted actor and active/planned program/year, edit/save/review/live-use/revert succeeds within scope; wrong program/department/institution, revoked or stale actors deny through HTTP and direct Actions.
- Given no benchmark examples, explicit draft start remains usable with missing values; incomplete data cannot preview/share live, reads create nothing, and historical sources remain unchanged.
- Given two live program updates, a narrow publish/revert preserves latest sibling content; stale global base conflicts without implicit rollback. Replays do not duplicate history and existing consultation snapshots stay pinned.
- Given multiple sticky notes, edits/copies/reverts isolate note IDs, migrate existing usage history intact, expose only current shared advice in authorized cases, and preserve draft/unsaved state.
- Given new/empty/read/self/concurrent discussion activity, the actor's selected-scope cue reports actual unread threads and only visible acknowledged messages clear; no phantom or unauthorized totals.
- Given evaluated/missing/unmapped source data, consultation and Preview use the same result view, named bands and supported comparison; neither fabricates zeros, percentiles or scores, and Preview cannot execute operational case actions.
- Given desktop/mobile navigation, one primary area is visible, direct bands/tabs are one action, typed data survives local switches, required blockers stay visible and actions remain readable.

Verification plan: targeted existing Action/HTTP/Pest boundaries and deterministic client-state cases; no source-text/wiring tests or automatic full-suite run. One integrated build and one batched role/desktop/mobile inspection after each cohesive integrated cut; fix material observations together and confirm once. A passing build is not institutional/model validity or proof that user-reported blockers vanished. At delivery update tasks/master/HANDOFF with exercised evidence, safe developer seeds, logins/URLs and remaining holds. Keep the founder-selected compiled frontend; independent mock Vite services must not override the shared hot marker.



## Latest founder-approved interaction and data refinement — authoritative

This section supersedes contradictory earlier live prose and illustrative delivery status above for publication authority, the editor interaction, range preparation, configurable subjects, programme RIASEC mapping, comparison, consultation evidence capture, Preview isolation, and consultation settings navigation. It is a planning contract, not a claim that runtime behavior, model validity, institutional schema approval, or acceptance has shipped. Prior exercised evidence remains historical; no unrelated quota, catalog, instrument, or shared frontend hold is closed here. Normative identifiers BENCH-13 through BENCH-17 and tasks 17.1–17.10 apply.

### 18.1 Authority and unchanged live operations

- Guidance / authorized designated TA, assigned PH, and currently owning Dean may edit and save every authorized programme benchmark draft cell: examination features, GWA, dynamic subjects, and programme RIASEC preferences/activities. There is no exam-specific PH/Dean read-only split.
- Only actors with the current Guidance/TA publication capability may publish. PH/Dean draft scope is not publication authority. A dual-designated academic actor may publish only by separately qualifying under genuine current Guidance/TA authority. At publish Action/replay and every adapter boundary, freshly reauthorize and validate the exact reviewed manifest, schema/source version, base, content, reason, and receipt; HTTP cannot supply trusted authority context. Remove obsolete PH/Dean publication helper/explicit grants safely. Do not create a permanent TA role or role middleware.
- Existing scoped activation/live-use authority, note sharing, discussion, quota and case permissions remain separate and unchanged. Publishing restriction is not an implicit revoke of PH/Dean activation or any other operation. Restore creates a draft revision; Guidance/TA publication is required before restored content becomes new published content. Activation is then a distinct operation under the existing current scoped activation authority.
- Use GF-21 capabilities and current ownership/scope in Queries, Actions, HTTP, background adapters, and replay. Seeds/helpers only grant; role labels alone never decide. A stale loaded actor, replay receipt, or client field cannot preserve revoked authority.

### 18.2 Context entry, compact workspace, and states

On entry, choose programme and academic-year/semester context once in the workspace, not through an extra page or wizard. Preserve the selected context while changing editor tabs and local views. Show a single compact breadcrumb/context line and one Change action; do not repeat page title, selector form, or selected-program heading elsewhere. Change opens a chooser; if data is dirty or a request is pending, require save/discard/cancel or wait for the authoritative result, and retain input on cancel/error.

```text
Admission support / TabFM     BSIT · 2025–2026 · Semester 1   [Change]
[Benchmarks · cue] [Notes · cue] [Discussion · cue] [Preview] [Compare] [More]

Reference input: Common range | Separate profiles     Draft rN · In use vM
Numeric ranges / approved subject fields / programme activities
                                              [Prepare model examples]
Reason for change is collected when Save is confirmed
[Save draft] [Save and next programme]
```

Exactly one main task area is visible. Benchmarks, Notes, Discussion, Preview, Compare, and More remain shallow views of this chosen context. Opening Preview or switching a local tab/band does not save, reset, or change model state. Save and next advances only after confirmed save. Show compact edited/in-use identity without implying that a revision is live. Existing kit iconography and conventions are retained; icon-only History/Details affordances have accessible names, visible focus, tooltips where incumbent kit provides them, adequate touch targets, and text remains on consequential primary actions.

The UI distinguishes initial/loading, no authorized programme, no active cycle, no draft, draft-only/not-in-use, dirty, saving/pending, success, actionable field validation, denied/revoked scope, stale-version conflict, schema/source mismatch, unavailable Preview, and empty/no-results views. Successful save feedback is transient. Actionable errors persist until corrected/dismissed and preserve user input. No-content/empty-notes/search-no-results are not loading, denied, or error states. Dirty or pending navigation cannot silently discard input.

### 18.3 BENCH-13: one-range explicit proposal/apply

The everyday model-examples editor exposes one common numeric range per comparable feature, with the currently saved authored state shown as the before value. `Prepare model examples` is an explicit proposal action, distinct from merely focusing, switching tabs, or viewing a range. It proposes the lower endpoint to the existing Cutoff authoring/model example, the midpoint rounded to two decimals to Regular, and the upper endpoint to Honors, using the existing authoring representation and cell mapping rather than introducing a second range schema. Show both the exact authored-range before → proposed after state and each affected existing model cell before → proposed after, including Missing explicitly. No change is applied on view switch or merely because a field was visited.

The actor reviews every affected range and cell and explicitly confirms Apply into the local working copy. Prepare/review/Apply creates no server-side draft revision, standalone proposal aggregate or receipt; cancellation leaves the working copy unchanged. Applying copies the reviewed interval into the existing three authored range groups and retains the shared input, original/accepted cells and explicit override provenance in versioned authoring metadata. Only the ordinary `SaveProgramBenchmarkDraft` persists these values as an immutable revision, collects the reason once and binds actor/programme/cycle/current revision/schema/source/canonical payload to its existing expected-version and idempotency receipt. The server independently validates the endpoint/midpoint cells and compatible metadata before Save; a collaborator/schema/base change conflicts through that normal command rather than silently applying against a different version. No implicit save, publication, activation or separate preparation service is introduced. Exact-key retries preserve the original accepted payload; changed preparation cannot masquerade as that retry.

Use the existing five-profile contract and current pinned feature precision, units, bounds, and missingness. The mapping only prepares the existing cutoff/regular/honors numeric example cells. It does not split overlapping ranges into disjoint academic bands, infer authenticity or percentile semantics, normalize units, fabricate negative or cross-strand examples, or change profile targets/cutoff contract. Advanced profile-specific authoring remains a separate explicit path for existing Cross-Strand and Negative values. Keep blank/missing distinct from zero.

```text
Prepare model examples · BSIT · draft rN
Score field             Current saved cells             Proposed cells
Overall grade           Cutoff  Missing                 Cutoff  [lower]
                        Regular 84.00                    Regular [midpoint]
                        Honors  91.00                    Honors  [upper]
Subject: Mathematics    Cutoff  87.00                     Cutoff  [reviewed lower]
                                                  [Cancel] [Apply reviewed values]
```

The values above are illustrative only, not defaults or institutional examples. Show the exact actual before/after values and Missing state from the chosen saved draft and proposal payload; include all changed cells before confirmation.

### 18.4 BENCH-15: approved, versioned subject/source definitions

Programme-specific custom subject fields are usable end-to-end only when bound to an approved schema and source definition. Reuse the approved subject/source catalogue and existing registration authority; PH/Dean may select and author values from currently approved definitions but may not globally author schemas, instruments, or catalogue definitions. A new field or schema successor requires explicit Guidance-authorized schema review/rebase. It does not silently widen old drafts, saved sets, evidence, or model inputs.

Each schema/source definition needs a stable immutable identity/version and an explicit field definition contract sufficient to validate the selected source, field type, numeric range/precision, confirmed unit, and missing-value representation. This names a required contract, not implementation-specific defaults: exact new symbol/column names, numeric defaults/bounds, and source catalogue entries remain proposed only where separately approved; do not invent them here. Unknown, retired, cross-source, or schema-mismatched fields fail closed with actionable review/rebase guidance. No value is coerced between units.

Use the existing `IntakeGradeField` institution/code/label/kind/order/bounds and recorded `AdmissionAttemptGradeValue` source as catalogue evidence, with explicit immutable source/binding snapshots in the benchmark schema. Only `field_kind=subject` definitions are selectable as custom subject inputs; do not duplicate GWA as a subject. Catalogue authority, approved model binding/schema authority and per-programme draft selection are distinct. Snapshot source identity, confirmed unit/scale, bounds/precision, ordering and model missingness; catalogue `is_required` for intake does not automatically become a mandatory model or consultation field. A subject already present in an old published schema keeps its frozen definition; renaming/deactivation/new scale requires explicit new-schema review, not in-place modification or label-based aliasing.

The same selected approved source and schema identity must drive editor fields, request validation, `AdmissionInputPayload`, provider/worker input, coverage, preview and stored evidence display. Preserve the original benchmark set, schema/source snapshots, evidence, and history. Missing remains null/explicit Missing, never zero. No new scientific feature, unit, calibration, or Transformer acceptance is inferred by this contract.

### 18.5 BENCH-16: programme activities and explicit six-flag projection

Programme RIASEC authoring includes the existing activity subitems, grouped under the six existing parent categories and keyed by shared stable activity IDs. Selecting programme preferences records programme metadata only; it never preselects applicant answers or asserts the applicant performed an activity.

The editor and applicant evidence form use the approved shared catalogue and exact activity IDs. Project selected activities into model-consumed six binary cells only through an exact, reviewed parent/category-to-model-flag mapping. No guessed subitem weights, counts, duplicate bonuses, or new model dimensions. Preserve the activity selections separately from the six model flags in audit/evidence so readers can distinguish recorded activities from model inputs and see whether an item is model-affecting or metadata-only. Unknown IDs, invalid parents, duplicates where identities are expected unique, and parent mismatches are rejected. Existing model features remain the model contract; no recalibration or scientific validity claim follows from this mapping.

The explicit supported projection is one binary flag per reviewed parent: selecting one or several supported activities within the same parent sets that parent's flag to 1 once; an explicitly reviewed empty response may produce zeros, while an unreviewed/absent assessment remains missing. Programme preferences must be projected only into the exact reviewed profile cells, never automatically into all five profiles or inferred Negative values. Retain old directly recorded six flags when there is no new reviewed activity assessment; a conflicting replacement needs an explicit attributable evidence/profile revision. Current `RecordSupplementalEvidence` stores activity IDs and `AdmissionInputPayload` reads six flags without a demonstrated activity projection: completing this seam is part of 17.3/17.4/17.7, not existing delivery.

### 18.6 BENCH-14: section-aware exact-version comparison

Default comparison is the in-use published set versus the exact saved revision selected by the user. The authoring working copy is a third, explicitly labeled unsaved diff, never silently substituted for the saved revision. An authorized historical published set that is not in use may be chosen explicitly and labeled published-not-in-use. Recheck actor scope for every displayed cell; do not reveal sibling-program cells or unauthorized historical content.

Provide per-section change cues and optional Changed only filtering; side-by-side values are on demand. On narrow screens, render paired values stacked, not a page-wide horizontal table. Compare source/ranges and resulting model cells, plus subject and RIASEC metadata; distinguish Missing from numeric 0 and metadata-only from model-affecting values. Comparison is read-only: it has no automatic merge, save, restore, or publication action. Restoring remains an explicit append-only draft operation with reason and fresh expected-version authorization.

```text
Compare · BSIT · 2025–2026 Sem 1
Baseline [In-use set vM v]   Against [Saved revision rN v]
[ ] Changed only                         [History/Details]

Benchmarks  2 changes
Overall grade             In use: 84.00       Saved rN: 85.00
Subject · Mathematics     In use: Missing    Saved rN: 0
RIASEC · activity A       In use: Selected    Saved rN: Not selected
                           [Metadata only / Model input]
```

The paired values are independently authorized and exact; on mobile, each label is followed by its two stacked labeled values. If the working copy is compared, replace the baseline/against label with explicit `Unsaved working copy` and show its unsaved status. Zero remains numeric zero; Missing is text/state, not a blank interpreted as zero.

### 18.7 Existing consultation evidence modal and source consistency

Preserve the existing consultation workflow and modal shape established by `TabFmConsultationCard` and `SupplementalEvidenceModal` (original GREENFIELD commit `77f4472`): Applicant Evidence → Record Supplemental Evidence; subject inputs; source selection for reviewed physical Form 138 or applicant declaration; six RIASEC activity groups; counselor notes; Cancel / Record Evidence. Extend that modal and its source-bound inputs, not a new page, separate editor, or alternative capture path.

```text
Applicant Evidence
[Record Supplemental Evidence]

Record Supplemental Evidence
Subject fields from selected approved source
Source  ( ) Reviewed physical Form 138  ( ) Applicant declaration
RIASEC activities
  [group 1] [existing activity subitems]
  [group 2] [existing activity subitems]
  [group 3] [existing activity subitems]
  [group 4] [existing activity subitems]
  [group 5] [existing activity subitems]
  [group 6] [existing activity subitems]
Counselor notes [..........................................]
[Cancel] [Record Evidence]
```

These controls extend the existing modal and catalogue; the six displayed groups are the current six categories, not six invented group names. Source availability/review status and field-specific units/missingness come from approved server definitions. Cancel discards only unsubmitted modal input; Record Evidence is not exposed in sample Preview.

Real supplemental capture is authorized independently through current case capability/relationship checks, active benchmark conditions, and existing case privacy rules. Draft Preview uses only the exact saved source revision and sample input, and cannot persist applicant/case evidence. A real supplemental save is reevaluated into a new pinned snapshot using the selected source/schema; publication or activation alone never auto-reevaluates old cases. Preserve prior snapshots and source provenance. Same chosen source drives form, validation, provider/worker, coverage and evidence display. Do not claim the custom-source path works until all these seams accept the same identity.

### 18.8 Preview identity and operational isolation

Preview is a sample-only view over an exact saved source: exact saved draft revision for draft preview, or the current in-use activation/set for active preview. Display source kind and exact revision/set/activation identity, schema/source identity, backend/fallback state when returned by the real provider, and stale/unavailable reasons. Do not preview an unsaved authoring working copy as if saved. Preview never writes a case, snapshot, evidence, or applicant state.

Use the shared consultation result presentation but omit/disable actual-case controls, supplemental capture, decision/referral/pool/quota actions, private threads, lookup/QR, and case-only navigation. Actual consultation keeps its real evidence capture and operational wiring. A Preview request cannot be converted to actual-case submission by supplying a case identifier or forged client mode. Do not automatically evaluate existing cases on publication/use; a separately authorized new real evidence save is the point that produces a new pinned evaluation.

```text
Preview · Sample only
Source: Saved draft rN · schema Sx · source version Vy
[shared consultation result presentation]
Backend / unavailable reason: [server-returned provenance]
[Close preview]

No applicant evidence or case actions in Preview.
```

No sample scores, source choice, output, chart axis, backend label, or model result is fabricated by the page. A draft source must be an exact saved revision; active preview names the exact in-use activation/set. Empty/unavailable responses remain explicit.

### 18.9 BENCH-17: consultation settings chooser

Replace the current consultation policy-only text link with one compact accessible Settings/gear chooser pointing to the existing policy and admission-support destinations. Show/launch it when either destination is separately authorized; do not require a blanket `can_plan` capability. Each destination is independently server-gated and preserves valid programme/year context plus a safe return location. Existing dirty/pending guards apply. Use the same grouping in Setup; destinations open their own bounded existing configuration surface, not embedded full editors. This chooser is new refinement work, not an already-shipped component.

```text
Consultation settings
Choose a destination you can access:
[Policy settings]     (only when independently authorized)
[Admission support]   (only when independently authorized)
[Cancel]
```

Omit destinations the actor cannot access; if neither is authorized, do not expose the chooser launcher. Preserve the valid return context and block context switching while unsaved or pending state is unresolved.

### 18.10 Empty notes, history, accessibility, and status

When the selected context has no notes and the actor can create, show one sticky-shaped `Add note` button. Do not show empty search, duplicated paragraphs, or an empty board. Opening note editor is local state and creates no record until Save. Preserve distinct denied, loading, error, and search-no-results messages. History is an on-demand icon/action; Share keeps icon plus text. Copy and Restore are secondary actions with exact source/note/revision, reason and current version checks. Note-sharing authority remains separately scoped for all current authorized actors and is not restricted by the publication-only rule.

Across editor, modal, comparison, chooser and history, preserve keyboard order, focus return, visible focus, associated errors, screen-reader labels, theme/zoom behavior, and touch targets from the incumbent kit. Focused accessibility details must not introduce redundant headings or duplicate selectors.

### 18.11 Proposed seams, task links, and acceptance boundary

Existing names known from source/evidence include `SaveProgramBenchmarkDraft`, `RestoreProgramBenchmarkDraftRevision`, `PublishProgramBenchmarkSet`, `ActivateAdmissionBenchmarkSet`, `RecordSupplementalEvidenceRequest` / action, `AdmissionInputPayload`, `IntakeGradeField`, `AdmissionAttemptGradeValue`, `AdmissionBenchmarkFeature`, `TabFmStudio.svelte`, `TabFmConsultationCard`, and `SupplementalEvidenceModal`. Reuse their existing Actions, revisions and field identities; preparation has no separate persistent proposal/receipt service. New versioned authoring metadata, immutable source/schema binding fields and shared comparison/input projections must implement the explicit contracts above without a parallel catalogue or invented institutional definitions. These are proposed seam extensions, not currently shipped custom-source or six-flag behavior.

Acceptance dependencies map to task section 17: 17.1 reconcile design authority and existing contracts; 17.2 publication-only Guidance/TA authority across Action/replay/adapters while preserving scoped activation and other powers; 17.3 shared approved subject and RIASEC definitions/source contract; 17.4 dynamic subject/activity authoring, model mapping and explicit schema/rebase; 17.5 local one-range prepare/review/apply with exact authoring provenance persisted only through ordinary Save; 17.6 exact section/pair comparison; 17.7 extend existing evidence modal and complete source/schema DTO/provider/worker/coverage/snapshot seam; 17.8 saved-source Preview and real-case isolation; 17.9 sticky-note/accessibility and consultation-settings chooser; 17.10 focused behavioral/build/browser synthetic demo and safe seed/HANDOFF acceptance. Task 17.1 becomes complete only after the parent's final strict validation; implementation tasks 17.2–17.10 remain unchecked until actually completed.

No criterion here establishes model/scientific validity, authentic applicant evidence, verified institutional field mappings, or physical document authenticity. Unknown approved definitions and runtime prerequisites remain explicit blockers. Preserve quota tasks 4.0–4.3, external catalog/instrument holds including 11.1, prior exercised evidence, and the shared final 16.6 gate; this design change claims none resolved.

## 19. Decision Support cutover — founder execution approval 2026-10-15

This section supersedes earlier navigation, optional-subject and RIASEC-as-ML-input directions for new work. The founder approved execution after reviewing the program-centered ASCII and selecting aptitudes plus GWA only. Existing immutable sets, revisions, snapshots, publications and note usages remain historical evidence and MUST NOT be rewritten.

### 19.1 Surface and aggregate boundaries

Canonical page GET is `/setup/decision-support`, retaining authorized program/year, selected tab/tool/note and the exact allowlisted Release Day return destination. Replace both old page entries and all in-repo callers; retain existing scoped governance JSON/POST route identities. The page uses scoped governance projection, never the institution-wide catalog dashboard. Context is selected once. Tabs are `ML Engine & Other Tools`, `Advising Notes`, `Discussion`. The first tab shows Program benchmarks with the current TabFM badge and, below under `Other tools`, Strand Priority & Career Alignment. Open existing editors directly; no engine selection/detail page or model placeholder. Local view switches retain one full draft and its dirty/pending command identity. Profile tools remain authoring metadata within the same versioned governance draft; never split publication or activation lifecycle.

### 19.2 New inference boundary and historical preservation

New evaluations use only approved aptitude measures and GWA. Remove optional subject authoring/binding/input controls and live subject-grade input paths; do not restore removed application-form collection. Strand and RIASEC/career tools remain separate advisory data, not inference features or admission eligibility. Cutover must be an explicit schema/feature contract rather than silently ignoring unsupported declared inputs: new drafts/successors and evaluation payloads are aptitude-plus-GWA, old immutable sources remain intact and distinctly identified. Preserve historical displays, old evaluation provenance and snapshots without inference or automatic reevaluation. Existing source units, missingness, five profiles, negative anchors, exact saved-source preview, separate publication/activation and unavailable-state truthfulness remain enforced. No automatic active-set replacement, data reset, synthetic completion, model substitution or validity claim is authorized.

The current approved feature-key boundary is `LOGIC`, `PROFILE_VERBAL`, `PROFILE_QUANT`, `SPATIAL`, `MEMORY`, `LANGUAGE`, `gwa`; unsupported declared keys fail closed. Explicit cutover pins the expected draft version and `expected_source_digest`: verified canonical content digest for a modern broad source, or the full immutable source-snapshot digest for recognized historical recovery. Missing retained values remain missing for explicit review; publication requires the full retained-program manifest and activation remains a separate command.

### 19.3 Notes: optional reason and explicit audience

All five note mutations accept an omitted human reason; normalize absent/null/blank to the empty string under existing non-null storage, preserving supplied nonblank reason bytes, old receipts and factual actor/event/version/time audit. Benchmark/quota reasons remain mandatory. Simplify the note editor without a routine reason input.

Audience is `program` (current authorized program/year staff) or `private` (stable creating user AND current scope/operation authority). Existing notes stay `program`; new notes default to `program` for continuity, with an explicit Only me choice before first save. Audience is immutable for an existing note: do not promise retroactive privacy for team history. A private note may become staff advice only through an explicit exact-reviewed copy into a distinct program note, excluding private earlier revisions; copying to another year preserves private ownership/audience unless explicitly creating a staff copy. Owner departure/revocation grants no takeover or bypass. Object visibility must constrain list/count/search/detail/history, edits, restore/copy/share, consultation and receipt replay before disclosure; operation-only known-ID callers cannot bypass privacy. Hide inaccessible private source lineage from staff-copy readers.

Keep existing exact-revision publication/retraction, relabelled Share saved version for consultation / Stop sharing for consultation. Private notes cannot publish directly. Consultation still requires protected case access and note capability; use receipts pin exact publication and remain unchanged. No independent boolean use switch, arbitrary recipient ACL, applicant visibility or counselor-case-note migration is introduced.

### 19.4 Required implementation proof

Given scoped Guidance/TA, assigned PH, owning Dean, note-only/read-only, foreign and revoked actors, the canonical entry and endpoints expose only independently authorized content. Given an editor switches tools or saves one section, all untouched authoring content and pending payloads survive; given old broad sources, successor cutover is explicit and immutable history remains unchanged. Given two same-program staff and private/program notes, direct HTTP and Action reads/writes/replays, counts/search/history/copy and consultation enforce audience. Given no human reason, save/share/restore/copy/retract retain atomic audit/version/replay semantics. Verify Release Day return, exact note deep links, publication/activation separation, no inference from viewing historical evidence and no changes to decisions, pools, quotas, printing/release or clearance. Reuse existing HTTP/domain/frontend seams; final acceptance requires actual compiled desktop/mobile and isolated data, not a source-text assertion.


## 20. Direct PH and TA quota editing — planning amendment 2026-10-19

This section refines §7 and task section 4 only. Preserve D-087 / FR-053 / GF-21/22; do not extend benchmark, instrument, applicant or staff-administration authority. Prior runtime investigation found the assigned BSIT PH could open `/setup/quotas?cycle_id=1&program_id=13` but lacked Edit Quota because `program.quota.manage` returned `capability_missing`; `CapabilityCatalog::roleHelperGrants()` currently omits that key for `program_head`. The existing Action also lacks the required safe mutation contract. Neither problem is solved by displaying a button.

### 20.1 Independent authority, shared command

- Assigned PH: current quota-write capability AND active assigned program/institution/cycle scope. Current owning Dean: the same capability plus existing explicit active department ownership; ordinary department membership is not ownership.
- Guidance Counselor/current designated TA: current quota-write capability and existing authorized Guidance/TA scope; no global or cross-institution access is implied. Reuse existing inherent/delegated TA lifecycle and GF-21 decisions, not a new role string. Ordinary Clerk/Support, Registrar read/discussion grants and past/revoked TA designation do not suffice.
- Recheck actor, capability and resource scope in single/bulk HTTP, direct Action, reads and receipt replay. Preserve current cycle eligibility rules; do not invent a new post-release freeze or permit edits to a closed cycle as part of this correction.
- Both paths invoke the same `UpsertProgramQuota` boundary. No PH endorsement queue, message approval parser, separate TA save implementation or benchmark-save side effect.

Communication explains why the TA path is useful, not why it is authorized. Existing quota-topic discussion can precede/follow an edit but is not mandatory approval. No message, read marker, acknowledgement or notification grants quota-write rights. Other configurable domains retain their own capabilities.

### 20.2 Reservation safety before access rollout

Refresh the census in `CONCURRENT-INTEGRATION.md`; its historical observations are not current adoption proof. With the protected owners, establish one supported cycle-scoped protocol before any attempt/pool/selection/quota row locks, including absent-root creation, transfers, declines/releases and every committing consumer. All participants must adopt it; no private competing mutex. Single and existing bulk adapters must enter that protocol in the same order rather than retaining a wrapper that inverts it.

Require exact program/cycle, nonnegative integer total capacity under one shared server validation rule, mandatory reason, expected version (explicit absent-root state for first creation), and stable canonical payload-bound command key. Lock/revalidate under the common boundary; stale PH-versus-TA edits conflict, never silently overwrite. Identical authorized retries return the original receipt even after later changes; changed payload conflicts. Atomic capacity/version/history/receipt/audit persistence fails closed on audit failure. Do not convert validation or stale-version errors to a generic authorization 403.

Preserve existing bulk all-or-nothing behavior: authorize every requested program, require each expected version, and bind the key to the exact normalized batch. One unauthorized/stale member rejects the whole batch without partial writes/notices. Identical batch retry returns its original receipts; derive deterministic child command identities without bypassing the shared Action. Do not widen PH scope through mixed-program selection.

Capacity means total places, not remaining places. Existing commitments are conserved on reductions, including reductions to zero. If commitments exceed new capacity, show the explicit over-capacity amount; no eviction, status change, implicit transfer/release, quota optimization or external enrollment claim. All consumers use authoritative current capacity and the established selection rules; this correction creates no exception for admitting extra reservations during an edit.

### 20.3 Coordination, presentation and recovery

Keep `/staff/programs/{code}` operational with its compact three-count overview and quota summary; the existing Quotas link retains program/cycle context. Reuse `/setup/quotas`, its existing Edit/Set Quota dialog, and any existing Program Hub quota entry. Every editable projection uses current write authorization including cycle eligibility; read-only access must not display a doomed edit control.

The dialog names program/year, total capacity, current commitments, required Reason for change and Save/Cancel. Keep entered capacity/reason on validation, conflict and network failure; show current server capacity/version after conflict and require an explicit reviewed resubmission. Unknown save outcome retains the command key; retry must not create duplicate history or notices. Cancel performs no write. Never change capacity from an overview card or discussion.

Every accepted change has PH-visible exact actor, time, old/new capacity, reason and revision history. TA-originated changes notify currently authorized responsible program heads through the existing notification domain after the outer single/bulk transaction commits; recheck recipient access at delivery/link opening and avoid self-notices. A notification links the exact authorized program/cycle/change. No applicant or unrelated-program recipients; no required PH acknowledgement to make a valid save effective. Failed notification delivery does not undo a committed quota change or report it as failed; reuse existing delivery/retry/deduplication rather than creating another messaging system. Replays and failed/rolled-back changes generate no duplicate or premature notices.

### 20.4 Ordered delivery and acceptance

1. Complete task 4.0 protocol/owner adoption and PostgreSQL contention proof. Preserve the hold until proven.
2. Implement tasks 4.1–4.3: one safe single/bulk command contract, immutable history, existing commitments and scoped after-commit notices. Use explicit isolated test grants; do not enable shared PH writes just to test unfinished code.
3. Complete tasks 4.4–4.5: correct helper defaults and prepare targeted audited reconciliation for eligible active PH/Dean principals. Inventory current effective grants first; preserve direct grants, explicit revocations, inactive assignments and unrelated capabilities. Do not infer an intentional revocation from a missing baseline grant, or override a recorded revocation. No blanket permission sync, seeding, role middleware or account/password reset. Existing TA designation/revocation behavior remains authoritative.
4. Integrate existing UI/callers and prove task 4.6 before applying shared grant reconciliation (4.7). Integration owner coordinates protected/shared files; no UI-only or grant-only shipment.

Acceptance includes PH own-program save and foreign denial; current TA in-scope save and revoked/out-of-institution denial; Dean ownership replacement; Registrar discussion-only denial; PH/TA stale races; absent-root creation; edit-versus-selection/transfer; exact replay after later changes; changed-payload denial; atomic mixed-validity batches; reason/validation/audit failure; zero and below-commitment capacities; no applicant-state mutation; after-commit/no-duplicate notifications and delivery failure; desktop/390px save/reopen/conflict/Cancel/read-only controls. Final handoff must record isolated synthetic PH/TA logins, exact seed/recreate commands, initial capacity/commitments, entry URLs and exercised results without resetting shared data.

## 21. Program Head/Dean workspace language, tablet header and sortable lists — planned 2026-10-19

Founder accepted the recommended plain-language set, replacing academic-review wording with **Follow-up**, requested compact printing/readable tablet titles and sortable well-formatted tables, and removed the strand filter. This is a bounded presentation/list interaction cut, not quota-write implementation or applicant data correction.

### 21.1 Exact visible vocabulary

| Existing label | Target label |
|---|---|
| Program demand | Applicants interested |
| Reserved places | Slots taken |
| Pending reviews / For academic review | For follow-up |
| Potential | Interested applicants |
| Upcoming (tab) | Confirmed program choice |
| Follow-up (tab) | Follow-up |
| Ready for enrollment | Cleared for enrollment |
| Basis | Program connection |
| Stage | Application progress |
| Accepted | Application accepted |
| Result released | Exam result released |
| Advised | Guidance advising completed |
| Selection pending ack | Awaiting applicant confirmation |
| Selected | Program choice confirmed |
| preference #1 / #2 / #3 | 1st choice / 2nd choice / 3rd choice |
| guidance pool | Guidance-added option |
| Open (program follow-up) | Pending follow-up |
| Appearance requested | Visit requested |
| Cleared by program head (follow-up) | Follow-up cleared |
| Declined by program head (follow-up) | Declined for this program |
| Resolve | Record follow-up outcome |

Use Follow-up in program-workspace headings, outcome dialog, helper/error/empty copy and accessible attention labels; do not rename unrelated Messages Open/Closed states or globally replace the technical/legal concept of academic review. Raw enum/DTO/command/event keys stay unchanged. Keep actual actor attribution in history; Follow-up cleared is not Registrar admission clearance. The current confirmed-clearance endpoint remains authoritative; Cleared for enrollment is a display synonym, never evidence of external enrollment or a return of Enrolling/Enrolled tabs.

Counts retain exact existing sources: preference count (Applicants interested), quota commitments (Slots taken), and effective pending-review count (For follow-up). The Interested applicants tab also includes Guidance-added options, so its count need not equal the preference-only summary; concise accessible help must explain this distinction without another persistent information panel. Interested and confirmed-choice groups currently can overlap; preserve membership, explain they are views rather than exclusive funnel stages, and do not silently deduplicate or alter transitions. Remove the Upcoming table's repeated group-only Stage column instead of repeating Confirmed program choice per row.

### 21.2 Compact Print and tablet title priority

Reuse `PrintDocumentsSlot.svelte`'s existing `compact`/`label` API at the ProgramShow caller: icon plus **Print**, not the long template title. Zero mounted templates means no print action; one opens the existing manager directly; multiple retain the existing chooser. Actual template/report names remain identifiable in the chooser/manager and generated document; do not rename a template, change document contents, permissions, scope, selected program/year or print/download behavior.

Give the full program name its own wrapping row, with the existing actions in a separate wrapping row below. Apply this at ProgramShow through the existing header API/scoped layout, not a site-wide PageHeaderBar redesign. No title ellipsis, clipping, fixed height or action-row squeeze at 768/820/1024px. Keep existing authorized Studio/Quotas/public-details links, keyboard focus, meaningful Print text and comfortable touch targets. Mobile/desktop use the same hierarchy; no icon-only print ambiguity or new action menu for unrelated controls.

Source evidence: PageHeaderBar currently switches to a shrink-free actions row at `sm`; ProgramShow passes the full-width default print template label, which is truncated at 200px. The founder's tablet observation is accepted; a fresh unauthenticated local tablet attempt returned Forbidden, not an authenticated visual verification. Actual changed-surface browser proof remains task 20.5.

### 21.3 Tables and sorting tied to visible facts

Preserve existing management shape: Interested applicants and Confirmed program choice as tables; Follow-up as applicant cards with its existing facts/actions; Cleared for enrollment as its current clearance table. Do not add hidden GWA/score columns, expand protected data, invent a score aggregate or redesign follow-up records just to make sorting easier.

| View | Columns / content | Supported ordering |
|---|---|---|
| Interested applicants | Applicant number, Applicant name, Program connection, Application progress | Applicant name, Applicant number, Application progress |
| Confirmed program choice | Applicant number, Applicant name; remove empty Basis and repeated Stage | Applicant name, Applicant number |
| Follow-up | Existing applicant card/profile, referral reason, outcome and opened date | Applicant name, Applicant number, Follow-up status, Date opened |
| Cleared for enrollment | Applicant number, Applicant name, Clearance receipt, Confirmed on | Applicant name, Applicant number, Confirmed on |

Use existing `SortableTableHead` for supported table columns; leave multivalued Program connection and clearance receipt static rather than inventing ambiguous orderings. Use the existing compact sort control for cards and narrow displays, with only active-view-supported options. One selected-tab sort state drives both headers and control, including direction and `aria-sort`; default Name ascending. Preserve search, selected tab and program/year during sort/reload. An unsupported sort when changing tabs falls back visibly to Name ascending. No GWA/Score/Date opened options on tables that do not show those facts.

The current page duplicates client sorting and `ProgramHeadCandidateListsQuery::filterAndSortRows`; eliminate that competing ordering. Use the existing scoped query as the authoritative ordering path via the existing program GET, with allowlisted active-view sort keys and normalized direction; retain local search filtering without reordering authoritative rows. Label-based progress/status sort is alphabetical by the displayed wording, not raw enum order or a fabricated lifecycle ranking. Dates sort chronologically, not formatted text; missing values stay last in both directions; equal values use stable attempt/follow-up identity tie-breaks. No new API or shared table abstraction.

Table presentation: consistent cell padding and header alignment, wrapping readable applicant names/progress labels, compact non-secret applicant numbers, aligned dates and restrained Program connection badges. Use existing table containers for local horizontal scrolling only where necessary; no page-wide overflow. At tablet/mobile widths, title/actions/tabs remain reachable and count labels wrap or scroll within their own control, not clip. Preserve loading/error/denied/empty states and field-level privacy.

### 21.4 Remove strand filtering, not strand data

Remove desktop/mobile Strand selectors, allStrands options, candidateStrand state, strand-specific sorting/filter choices and hidden query filtering for this program workspace. Existing bookmarked `strand=BSIT` or other strand values must not silently exclude applicants after removal. Remove the corresponding Query parameter/filter DTO and migrate its actual callers/tests using reference discovery; preserve general search's existing authorized text matching unless the founder separately changes search.

Do not delete/correct applicant SHS-strand values, options, catalog, CSVs or other offices' filters. Do not remove the read-only SHS-strand fact from an authorized Follow-up profile. The reported BSIT-as-strand value is evidence of bad input, not permission to guess its intended replacement.

### 21.5 Trace, delivery and verification

Disposition: PRESERVE current ProgramShow index/list/card/detail shape, scoped projection and existing print manager; REWRITE display vocabulary, header arrangement and sort interaction; REMOVE this workspace's strand filtering only. Legacy Courses index is catalog setup, not a PH operations equivalent; prior academic-referral legacy investigation found no equivalent PH queue. Trace: FR-053/054, D-080/087/092, GF-21/22, existing `GF-GOV-PROGRAM-OVERVIEW` plus new `GF-GOV-PROGRAM-UI`. No new command, idempotency, audit event or admissions transition; existing print/outcome commands retain their own authority and audit.

Story: as an assigned PH/current owning Dean, understand applicants and follow-ups using familiar terms, read the program title on a tablet, print the existing authorized report and order each list by meaningful visible facts without an irrelevant strand filter.

Seams: existing program GET/Inertia projection for scope, query sorts and stale-strand removal; rendered page/header/print-slot interactions for sort controls, vocabulary/context and zero/one/many print choices. Test meaningful behavior (record order, retained search/context, denied scope, stale filter no longer hiding applicants), not a copy snapshot of labels. One compiled browser pass for PH/Dean at 390/768/820/1024/1440px, including long program names, populated/empty lists, keyboard sort, active tab, Print open/close and bounded overflow. Follow-up outcome/print dialogs open read-only for this smoke unless an isolated fixture explicitly owns mutation proof. Verify both no-template and multi-template cases in isolated component fixtures if not available live.

This cut is independent of unresolved quota-write locking, model/instrument and other governance release holds; it must not enable grants, weaken protected-record access or close unrelated tasks. Before editing code, discover all references to changed Query arguments and shared component APIs. After integration, run focused behavioral suites and one build; update HANDOFF/master with actual evidence and existing seed/recreate instructions. No shared reset/reseed.

## 22. Separate context: Program Hub quota navigation — planned 2026-10-19

Founder reports `/setup/programs/12/hub` → Quota governance remains read-only as PH and requests direct hyperlinks. Keep this separate from the applicant-workspace language/tablet/sorting cut (§21 / issue52); this is quota-context navigation and truthful authorization presentation, not immediate permission enablement.

Observed local authenticated Dean walkthrough: program12 is BASS; its Quota governance tab selected cycle1, showed capacity60/commitments0/remaining60, no quota settings link or input, and the misleading message “Quotas are governed by Guidance. Program Heads can submit quota adjustment requests via discussion.” Following the dedicated `/setup/quotas?program_id=12&cycle_id=1` by direct navigation returned five authorized CAS program rows, all read-only, because `ProgramQuotaController::quotas` ignores program_id. Separate existing BSIT-PH runtime inspection still returns quota-write `capability_missing`. These are local fixture observations, not proof of the founder's live account identity or public database IDs.

Navigation contract:
- Hub Quota governance shows **Open quota settings** when the actor has current read or write access to this exact program/cycle. Generate the existing named Quotas route with validated program_id and cycle_id. No selected/authorized cycle means no actionable link.
- The destination must actually honor that program_id within its already authorized projection, showing only that program's quota for the selected cycle; no arbitrary first/default program, silent sibling fallback or grant inference. Preserve the existing general list when program_id is absent. Invalid/inaccessible program/cycle values follow existing opaque denied/not-found behavior.
- The selected row exposes **Back to program hub**, generated server-side from the validated program ID/cycle with `tab=quotas`. No arbitrary return URL. Existing ProgramShow→Quotas and Quotas→Hub links must share this context contract.
- Label links for navigation, not **Edit quota**, while writes are unavailable. Replace Guidance-only/request-only policy claims with factual “Quota editing is not available for your current access.” Do not claim a deliberate view-only PH policy or present a discussion as mandatory approval. Grant/protocol repair remains tasks4.0–4.7.
- Hub `can_manage_quota` currently checks a broad capability without selected resource/cycle. Align it to the same fresh resource-scoped write decision as the destination and Action; do not enable it by role name or by rendering the link. Read-only quota/history/discussion stay available only within their current authorized scope. Existing inline save adapters remain subject to the shared safe-save cut; add no new editor or bypass.

Delivery can expose accurate read navigation/message before quota-write rollout, but does not cure or advertise editing. Changes are bounded to existing Hub/Quotas controllers/pages and their program/cycle links; no new endpoint, broad Setup redesign, quota/grant/data mutation, protected projection expansion or dependency on applicant table refinements.

Story / acceptance (D-087, FR-053, GF-21/22): given an authorized PH/Dean opens program P/year C in Hub, Open quota settings displays P/C only and Back returns to P/C/Quota governance. Given a cycle change, both links use the new validated cycle. Given foreign/revoked or absent context, no misleading accessible target or edit control appears. Read-only navigation never unlocks POST. Verify real HTTP scoped projections and compiled desktop/tablet/mobile bidirectional navigation; ordinary unfiltered quota index still lists all authorized programs. No shared reset/reseed.

## 23. Category-based benchmark authoring and independent Release Day comparison

**Authority and state:** This change owns the planned successor. Founder direction replaces successor-only five-tier authoring, separate relationship editing and mandatory routine Save reason with four-category course benchmarks, integrated relationship authoring, editable generated/manual profiles and course-level draft history. Historical seven-feature/five-tier sets, snapshots and digest algorithms remain immutable. CMI remains one separately identified 0–100 TabPFN-derived advisory result; no live weighted aggregate, fallback, admission/success probability or automated decision is authorized. Weighted calculation is permitted only as an explicitly reviewed draft profile-target generator. Independently derived domain categories are comparisons, never a second aggregate score. Historical applicant import is out of scope.

### 23.1 Interface and alignment definition

**Pathway contract:** Resolve the current `applicant_type` before interpreting education facts: `new` uses an SHS strand/track, `transferee` uses a previous college course, and `als` is a distinct pathway. Both SHS and previous-course text currently occupy `admission_attempts.strand`; that storage name does not merge their meanings. Retained inactive-track values are not current ALS evidence. Maintain separate reviewed strand→target-program and previous-course→target-program relationship namespaces. Unlisted or unresolved course text remains unknown; never infer identity from substrings or destination-program similarity.

Founder-selected successor display labels are **Very strong alignment**, **Strong alignment**, **Moderate alignment** and **Low alignment**, in descending order. The private candidate retains the existing category keys `highly`, `good`, `less` and `not` respectively; those keys are identities, not definitions. Low alignment is the lowest reviewed level, not automatically a finding of no alignment, ineligibility or rejection. Substantive meanings, exact intervals, endpoint inclusion, category-to-y encoding and missingness require qualified review; this wording decision does not approve numeric policy or change historical results. An education relationship value may use these reviewed category names only under an approved shared definition; the names do not establish numeric distances. Preserve unreviewed, reviewed unknown and reviewed value with source/reviewer/time; ALS applicability is separate, never a fabricated strand, prior course, neutral or low value. Without approved handling of a missing case, that domain or successor CMI is unavailable; other independently supported domains and manual advising remain available. Assess differential availability without claiming no bias.

**Required catalog-first intake prerequisite:** The ICAT and maintained-source owners establish Admin Office **Schools**, **Strands / tracks** and **Previous college courses**, with incumbent list → separate Create/Edit → explicit Activate/Deactivate. §23.10 adds shared JSON/CSV preview, alias-aware search and bulk lifecycle tools. Strands/previous courses provide benchmark source identities; schools remain lightweight name/alias/optional-address assistance, not a new accreditation registry, required applicant foreign key or CMI input. This supersedes successor-only compact/no-CRUD/Registrar maintenance and school-unchanged-management clauses, not school free-text intake, cultural suggestions or target Program catalogs. Maintain one authoritative source per domain and existing history; no applicant backfill or inferred relationships. Map precise current GF-21 operation/resource decisions without role-label grants.
 
`/apply` MUST use maintained previous-course choices with **Other / not listed**, preserving the applicant's original entry separately from optional selected source identity/revision and any approved matching normalization. Other, empty-list and unresolved cases remain valid intake and unknown relationship evidence, never zero or Low alignment. Label edits retain stable identity; inactive referenced entries remain historically readable, not silently remapped. Current pathway is resolved before using education facts; ALS never inherits hidden strand/course text. Coordinate staff/walk-in/correction/import adapters under their owners, retaining grandfathered records and existing channel-specific SHS rules until explicitly amended. No historical-applicant import or inferred backfill.

**Example adequacy and generator:** For each of four approved course categories, propose one coordinated lower-endpoint, midpoint and upper-endpoint vector across GWA and six aptitudes: 4 × 3 = 12 raw starting proposals. For each explicitly requested mixed category pattern, propose three coordinated lower/mid/upper seven-dimensional vectors, not the Cartesian 3^7 combinations. Education fit is a separately reviewed categorical relationship with no endpoints; unsupported/unknown relationship holds the applicable proposed target unless the exact missingness rule is approved. For m requested mixed patterns the theoretical count is 12 + 3m before reviewer selections, rejected/duplicate candidates or manual additions; equal endpoints can yield duplicates. Do not force distinctness with fabricated epsilon, multiply by every education list entry, overwrite customized examples, or treat 12 as sufficient validation.

For each numeric input, an approved, versioned rule converts actual position within its category interval to a generation contribution; qualified owners determine endpoint inclusivity, reversed direction, interpolation, overlaps, gaps, zero-width bands, scales, decimal precision, out-of-range behavior, category encoding, weight domain/total, target scale and rounding. The eight approved weights combine those provisional contributions to propose a context target y, not an applicant score, neural feature importance, actual model influence or fallback. The example retains original numerical model values and source metadata. A qualified professional may review, edit, reject or add a custom example; preserve proposed/final values, generator identity, generated/manual/customized origin and actor/time as part of the course revision. Independent study assessments must be recorded before exposure to the proposed y or other reviewers' answers; a reviewer who saw them is not blind. Retain dissent and adjudication distinctly. Changing settings makes a pending preview stale and never auto-rewrites previously accepted or customized profiles.

**Workspace:** `/setup/decision-support` remains the sole benchmark workspace, using category-first tabs and all seven numerical From/To fields per category. Consume the applicant's existing current/finalized typed aptitude outputs and their available lineage as supplied by scoring; do not select another norm, reconvert, re-score or require a norm for a valid direct-final result. Respect the recorded unit and valid 0–100 PR bounds without relabeling another scale. Original GWA and declared scale are preserved; ambiguous scale remains unknown, not inferred. Program benchmarks is the sole successor education-relationship editor; catalog CRUD only maintains names/identities, not fit levels. Holland/career reference information is secondary, accessible through an optional information control, not an independently configured successor module, a fuzzy fit decision or a model input. One shared institution/program/cycle draft retains expected-version, fresh GF-21 checks, payload-bound replay, atomic actor/time audit and no required routine-save reason. A course revision pins exact profile content/provenance; no mandatory per-profile version UI. Preserve historical reasons and other operation reason policies, PH/Dean scoped editing and separate publication authority.

**Release Day:** Preserve the existing consultation layout and human actions. Separate the nested comparison sidebar from CMI result gating: select an authorized target course even if neural CMI is unavailable, then show independent tabs **Aptitude**, **Strand / previous-course fit**, and **GWA**. Each shows only its own server-derived direct comparison of captured applicant evidence against the exact approved current course bands/relationship; no weights are used to combine them and no deterministic overall score/category is produced. An unavailable, stale or unknown input holds only its own direct comparison; no zero, penalty, inferred ALS strand, old-policy relabeling, model invocation or replacement CMI. Distinguish active policy from recorded historical snapshots. Program Head/Dean Tier B gets only own authorized program; Guidance keeps existing scope and protected-view audit; no applicant-safe query expansion.

The Aptitude tab keeps the six-axis spider graph and exact accessible table but removes Cutoff/Regular/Honors labels for successor. Map each axis to its actual approved four category intervals, first three green→yellow and fourth red, with labels/legend and patterns/text so color is never sole information. No equal-radius or interpolated colors may invent thresholds: if intervals are missing, overlapping, gapped, non-nested, differently scaled or direction ambiguous, show specific unavailable or exact per-axis classification and do not draw misleading continuous regions. Preserve zeros, show missing points without fabricated filled polygon, honor reduced motion/forced colors. GWA and education remain independent concise sections, not axes in the aptitude chart. Historic five-tier charts remain labeled and unchanged.

When an aptitude axis is unknown, retain supported classifications for the other axes and show the unknown axis explicitly; do not invent a value or a complete polygon.

### 23.2 Model and label integrity

The existing worker fits binary labeled context examples and obtains the positive-class `predict_proba`, multiplied by 100 for CMI. Current draft and import conventions label tiers 1–4 as 1 and tier 5 as 0; these are authored conventions, not demonstrated outcomes, validated fit or admission/success labels. Qualified owners must approve the construct, target meaning, example source, treatment of each tier, alignment definition/encoding, scale and permitted missingness before successor inference is enabled. Changing labels requires an explicit successor contract, never rewriting historical rows. A model run or synthetic fixture alone does not demonstrate accuracy, fairness, calibration or predictive validity for applicants.

The founder confirmed regression for the successor's decimal example targets; this selects the model task, not the exact target scale, construct, generation formula or 0–100 output mapping. Those remain subject to qualified review. Current `tabpfn==9.1.0` worker and pinned `tabpfn-v3-classifier-v3_20260417_binary.ckpt` cannot be repurposed as a v3 regressor. A separately identified regression artifact and checksum, compatibility, output-range policy, latency/resource proof, institutional purpose and exact local/hosted/API/operational rights are prerequisites before download or service use; no automatic download, runtime activation or license inference is authorized by this plan. Model output may fall outside target range and need not be monotonic; no unapproved clipping or mapping. Compare candidate with the generation rule as a research-only baseline on separate, independently judged profile families; this is not a live alternative or fallback.

Resolve applicant alignment separately for each applicant–program pair and independently resolve every context example against its own program using the same approved definition and evidenced source. Browser data supplies applicable education identity, never trusted alignment, target or sibling context. Unknown/unreviewed, non-applicable or missing example evidence holds successor CMI unless an independently approved and verified missingness contract explicitly permits that exact case. Unsupported inputs, unavailable model or missing rights yield a truthful unavailable state, no rank or substitute; manual advising remains available.

### 23.3 Full context and provenance

Production uses a full set while existing active/draft previews filter to selected-program examples. Capture one immutable, authorized, schema-compatible full-manifest context: active is the exact captured activation; draft substitutes only the selected program's exact saved successor. Same input/context/model/schema yields parity within documented deterministic tolerance. Old seven-feature siblings cannot be guessed, reinterpreted, borrowed from mutable drafts or dropped. Full-context processing requires a separately documented server-owned purpose and current GF-21 institutional/cycle scope beyond selected-program read; disclose only authorized program/case output and no sibling examples, drafts or hidden ranks. If purpose is not established, hold.

Pin model package/checkpoint/image and rights, schema/encoding, review definition and sources, catalog, immutable base/revision/activation/context, target evidence and applicant assessment/evidence identities. Alignment-only and schema changes enter digest and activation-delta checks. Preserve old digest algorithms and historical result identity. Reuse existing scoped authorization, exact-version, payload-bound replay, locking, atomic audit and publication/activation boundaries; only successor routine draft Save omits mandatory human reason, preserving unchanged reason requirements elsewhere. Capture immutable inputs before network evaluation and recheck evidence and authority at commit without holding applicant locks across inference. Evidence changes invalidate evidence applicability; activation-only changes mark old-policy provenance without rewrite or automatic recomputation.

### 23.4 Evidence and release gates

Real use requires institution/privacy purpose authorization, approved scale and reviewed pair relationships, evidenced exemplar inputs and label semantics, valid GWA/aptitude sources and scale, independently approved missingness, model/exemplar review and documented rights for the exact TabPFN artifact and hosted/API operational use. Validate accuracy, fairness and predictive claims separately against appropriate evidence; synthetic execution proves software behavior only. Stakeholder selection of alignment does not depend on an experiment. Existing runtime flags and prior execution do not establish permission.

Test exact catalog distinctions and review states, no invented values, exemplar and per-program query matrices, old-schema holds, full-context parity/privacy, save/rebase/replay/revocation/activation races, evidence and policy currentness, unavailable model/inputs, historical preservation and no placement writes. Verify authorized desktop/mobile surfaces. Model-service proof, even with synthetic input, requires applicable service permission before startup/request. No claim of successor execution or model validity follows from historical seven-feature proof.

### 23.6 Execution fences and handoff corrections

Start at §22.1. The integration owner alone owns shared routes/controllers, Svelte and serialized verification. Inspect current concurrent ownership and obtain narrow handoffs before protected release/decision/pool/OMR actions, shared capabilities/routes or schemas; preserve unrelated work. Never run the old §18 shared-DB test command: HANDOFF §14 records its protected `nexiam` incident. Provision uniquely named owned container/database and verify effective DB_CONNECTION, DB_DATABASE, DB_HOST, DB_URL and dedicated config inside it before direct Pest; use owned PostgreSQL for contention and owned SQLite for an isolated fixture. No shared reset/reseed.

An optional separately opted-in versioned GOV fixture may use only explicitly labeled synthetic values supported by an approved test contract and existing owned SQLite guard; it must preserve GOV-DEMO-A/B, Tier 4/5, staff work and all unrelated data, and must never publish or activate the successor. Do not conflate Tagudin seeder recipes. Record exact observed commands and credentials only after exercising them.

Use a narrow immutable approval reference bound to institution, purpose, scope, exact model/schema and evidence with reviewer/time and current revocation checks. Existing flags are not documentary authorization. Activation, direct Actions, jobs and replay recheck authority. No unapproved successor calls or snapshot writes on protected GET or queued work; existing view audit remains allowed. Predecessor jobs retain predecessor semantics or safely fail without silent upgrade. A first approved active evaluation may remain transient on an authorized protected read, subject to existing audit and fresh execution-purpose authority; historical reads never trigger inference. Keep manual advising available and protected decisions untouched.

Transient preview and authorized first-view GET have no persistence commit: immediately before returning their results, freshly recheck actor/resource scope, execution purpose and applicable approval/revocation against captured evidence. If any is revoked in flight, return no protected result and write no successor snapshot; only the ordinary required access audit remains.

### 23.7 Integration, seeder and regression handoff

**Order and approval dependency:** 22.1 records each qualified approval, evidence reference, institution/purpose/scope, reviewer/time, revocation check, consuming task and offline/synthetic-service/real-use permission. Missing decisions hold only the work that requires them, but never permit fabricated definitions or protected edits. Then establish compatibility readers/migrations (22.2), bands/relationships (22.3), generator/review (22.4), guarded fixture (22.5), approved model task/context (22.6), independent domains/snapshots (22.7), parent UI (22.8), serialized verification/release (22.9–22.10). Approved per-domain comparisons have their own source/privacy/policy gates and may be staged independently of unavailable neural artifact rights; no CMI call or score follows. Final release approval is not a substitute for prerequisites earlier in the sequence.

**Consume recorded aptitude results, do not redesign scoring:** Use whichever valid current/finalized six typed outputs already exist: raw-to-norm converted results, direct `manual_converted` results on a raw-capable profile, or an `external_final`-only profile. The latter two may legitimately have no norm; retain actual available conversion/result/profile/source identity and any actual consumed norm, never invent one or substitute the preparation's selected norm. The direct PR recording path already validates finite 0–100 values; preserve its bounds, zero/null distinction and declared scale. Do not add norm authoring, source reapproval, repeated conversion or scoring redesign as this feature's prerequisite for otherwise valid recorded results. An actually absent, stale or incompatible result holds its affected comparison/model input; scoring-owner defects and policy changes remain separately owned work, not a new benchmark workflow.

**Version transition:** `BenchmarkInputSchema` currently defines canonical seven-feature inputs. `AdmissionBenchmarkSet::computedSchemaDigest` / `computedContentDigest`, `SaveProgramBenchmarkDraft`, `StartProgramBenchmarkDraft`, `RestoreProgramBenchmarkDraftRevision`, `RebaseProgramBenchmarkDraft`, `CutoverProgramBenchmarkDraftSchema`, `PublishProgramBenchmarkSet`, `ImportAdmissionBenchmarkSet`, `ActivateAdmissionBenchmarkSet` and `RecordedEvaluationApplicability` must dispatch by immutable schema, authoring and digest version, not replace the predecessor predicate globally. Document Start/Save/Restore/Rebase/recovery/publish/activation allowed transitions and pin restored revision's actual schema and evidence. Unsupported cross-schema restore/rebase fails before mutation; only an explicit authorized successor operation appends new history. Never retrofit missing evidence, alter historical hashes or implicitly publish/activate. Full successor manifest must have compatible independently evidenced siblings.

**Pairwise protocol and GWA:** Existing `TabFmPairwiseProvider::dispatchHttp` sends one `query_applicant`, and worker `_tabpfn_scores` reuses it for all programs. Define versioned request/response identities with one server-derived pair input per candidate and independently evidenced context row, while keeping exact seven-feature protocol validation intact. Do not silently downgrade unknown schema or accept client-provided alignment/targets. Both preview and advising share one approved scale-aware GWA projection including original value/scale/source; ambiguous historical scales hold rather than infer or normalize twice. Version successor evidence identity/digest to include applicable pathway, education source and scale, while predecessor digest verification remains unchanged.

**Snapshot/job sequence:** Inventory `PrecomputeAdmissionSupportSnapshot`, `PrecomputeApplicantCmiJob`, `PrecomputeAdmissionSupportSnapshotsCommand`, `RecordSupplementalEvidence`, `ConsultationAdmissionSupportQuery` and protected dispatch owners. Capture immutable inputs/authority in a short transaction; perform network inference outside applicant locks; then short commit freshly checks evidence, scope, approval/revocation and duplicate identity. Evidence changes prevent applicability to new facts; activation-only change preserves captured policy and marks superseded without rewrite or automatic recompute. Older queued attempt-only jobs retain predecessor semantics or fail safely; they never silently upgrade. Disabled/unapproved GET/job/Action/replay cannot issue a successor request or snapshot write. Preserve protected decision, pool, release and OMR boundaries.

**Seeder disposition and fixture guard:**

| Entry point | Existing source behavior | Successor disposition |
|---|---|---|
| `DatabaseSeeder` → `ProgramPriorityStrandSeeder` | Production seeder can save preferred-strand and numeric drafts with a CHED claim. | Inventory/correct successor consumers; preferences, strings and seed reasons are not reviewed policy or approval. Preserve unrelated existing data and coordinate its owner. |
| `AdmissionBenchmarkSeeder` / indirect `AdmissionSupportDemoSeeder` | Nonproduction predecessor synthetic baseline may import/activate when no activation exists. | Preserve predecessor contract; never use it to migrate or approve successor evidence. |
| `FoundationalScoringSeeder` / `RepairConsultationTabFmDemo` | Separate synthetic recipes may create or activate predecessor benchmark data. | Do not reuse as successor provisioning or live repair; regression-check their indirect entrypoints and ownership. |
| `GovernanceDemoSeeder` | Explicit local/testing SQLite opt-in/path guard; existing bootstrap can activate predecessor A/B baseline. | Only a separately opted-in, versioned successor fixture after an approved synthetic test contract; create an editable synthetic successor draft, never publish/activate it or overwrite staff work. Preserve predecessor behavior when opt-in absent. |

Fixture acceptance: first and repeated run retain GOV-DEMO-A/B, five tiers, notes, credentials, grants, applicants and unrelated rows; repeat produces no duplicate revision or overwrite and detects changed fixture identity/staff edits. Reject mismatched `NEXIAM_GOVERNANCE_DEMO_DATABASE`, production, PostgreSQL/shared DB, invalid/symlink or non-owned path before writes. Existing historical recovery and successor variants cannot silently supersede each other. Record actual credentials, recreate steps, URLs and starting state only after observed. Do not reinterpret old synthetic values as approved relationships.

**UI consumer cutover:** Inventory `TabFmStudio`, `TabFmBenchmarkCalibrator`, `TabFmRevisionCompare`, `TabFmResultView`, `HollandRadarHexagon`, `ApplicantAdmissionSupport`, `ConsultationAdmissionSupportQuery` and `ProgramHeadApplicantQueries`. Replace server/browser substring and preferred-program heuristics as successor relationship authority with one selected-program/pathway server projection. Keep useful existing Holland/career context behind an optional information control with source/limitations; no independently configured Holland module or inference of reviewed levels. Exercise the required catalog-backed Apply selector and public/staff/walk-in/correction/import-created attempts through identity and downstream resolution. Preserve dirty edits, receipts, conflicts, preview cancellation, denied states and human decisions.

**Combined old/current/future regression:** In one owned database verify recognized broad historical recovery, intact canonical seven-feature sources/revisions/snapshots, intact noncanonical seven-feature hold, complete approved synthetic successor P/Q context, mixed successor P with old sibling Q hold, revoked/unapproved successor, and predecessor queued work with newer activation. Independently captured frozen predecessor digest expectations must not be computed by changed code. Extend `BenchmarkGovernanceTest`, `BenchmarkHistoricalRecoveryTest`, `BenchmarkRebaseTest`, `BenchmarkRangeAuthoringTest`, `AdmissionBenchmarkActivationGovernanceRegressionTest`, `BenchmarkInputSchemaTest`, `TabFmGovernancePreviewTest`, `AdmissionSupportEngineTest`, `GovernanceHttpIntegrationTest`, `ConsultationAdmissionSupportReadEffectsTest`, `RecordSupplementalEvidenceTest`, worker `test_worker.py` and affected frontend suites where behavioral seams apply. Context-sensitive fake/spy must detect filtered sibling rows and differing P/Q queries; fake tests are not real-model or contention proof. Use separately owned PostgreSQL connections/processes for races, SQLite for guarded fixture behavior, and authorized compiled desktop/mobile/keyboard/theme checks. Record known unrelated fixture failures only as attributed prerequisites, never successor proof.

**Deployment and recovery:** Before any release identify the actual authorized target's effective app/queue source mounts, DB, network/endpoint, config cache, model package/checkpoint/image, worker and asset manifest; do not assume shared Compose or a historical demo matches it. Rehearse additive migrations and reviewed cutover on an owned clone. Deploy predecessor-compatible readers before successor activation; coordinate app, queue, worker protocol and frontend assets, stage successor inactive and obtain separate activation authority. Define and rehearse rollback before activation and recovery after successor rows/results exist; an old activation or asset-only rollback is not necessarily compatible with current delta rules. If rollback cannot safely preserve successor data, keep inference held and use separately authorized forward recovery. No shared reset/reseed, unrelated restart, sibling rollback or destructive schema rollback.

### 23.8 Responsive visual reference — founder direction, not implemented

Angle brackets below represent actual authorized values or truthful states, never assumed thresholds, y values or default weights. The existing Decision Support shell and notes/discussion stay; these sketches are concrete layout references, not claims of rendered acceptance.

```text
SETUP > DECISION SUPPORT > PROGRAM BENCHMARKS
<program>  ·  <academic year>  [Change]             In use <version> | Draft <revision>
[Definitions] [Weights] [Profiles] [History]

[Very strong alignment] [Strong alignment] [Moderate alignment] [Low alignment]
 Selected category: <category>                  <course-level saved/unsaved/conflict>

GWA             From [____] To [____]  <approved GWA source / scale>
Logic           From [____] To [____]  <exact Test Setup output / unit>
Verbal          From [____] To [____]
Quantitative    From [____] To [____]
Spatial         From [____] To [____]
Memory          From [____] To [____]
Language        From [____] To [____]
<specific gap / overlap / source or bounds warning>

EDUCATION FIT — selected category
SHS strand / track       <reviewed entries>                    [+ Add strands]
Previous college course  <reviewed entries>                    [+ Add courses]
ALS                      <separate applicability / unavailable; never inferred>
<Unreviewed and reviewed unknown remain distinct from Low alignment>

[Save course draft]     [Preview seed profiles]
```

**Greenfield interface review:** Keep these two pathway lists within the existing category-first Studio, using the current staff shell, search/controls and responsive list-or-card patterns. Place an explicitly **Unreviewed** source pool outside the four reviewed category lists; selecting a source does not assign its alignment or mark it reviewed. Distinguish same-name sources by their actual source-qualified identity and version; show a retained snapshot as current, stale or unavailable without silently replacing it. The current active-only read does not distinguish inactive from deleted or otherwise unavailable sources; do not assert a reason without separately authorized evidence. On mobile, stack rows and actions with visible labels and keyboard/touch access. Preserve course-level dirty, conflict and exact-retry states. Reviewed-unknown is not neutral, Low alignment is not evidence of zero transferable competencies, and ALS has no invented toggle or equivalent; the remaining review and applicability policies still need authorization. This is an interaction reference, not a claim of implementation, approval or browser acceptance.

**Founder source-read decision:** A staff member with freshly checked `admission.benchmark.governance.view` for the selected institution/program/cycle may read that institution's active strand/track and previous-course names, IDs, versions and source identifiers in a bounded benchmark-only list. This does not grant catalog management, schools/addresses, applicant information, benchmark edit, academic review or model execution. New capture independently rechecks draft-edit authority and the exact source version. No catalog access is inferred from a role or another Setup delegation.

```text
WEIGHTS — profile generation only
+----------------------+  +---------------------+  +-----------------------+
| APTITUDE             |  | GWA                 |  | EDUCATION FIT         |
|  six-cut pie/legend  |  | pie + input [____]  |  | pie + input [____]    |
|  Logic        [____] |  | exact scale <source>|  | exact relationship     |
|  Verbal       [____] |  +---------------------+  +-----------------------+
|  Quantitative [____] |
|  Spatial      [____] |  Total <calculated> · <approved total rule or not approved>
|  Memory       [____] |  All pie values remain keyboard-editable numeric fields.
|  Language     [____] |  Incomplete weights never render as zero or fake slices.
+----------------------+
```

The three group visuals are proportional to the same defined denominator only after qualified approval of weight semantics; the aptitude group displays six true component slices. Include non-color text values and keyboard-accessible inputs; no silent rebalance. Graphic-only placeholders show no invented proportions or numbers.

```text
GENERATE FROM <EXACT SAVED COURSE REVISION>       No model request / no publication
[Preview 12 starting profiles]
Very strong L/M/U | Strong L/M/U | Moderate L/M/U | Low L/M/U
[Choose mixed category pattern] [Preview 3 mixed profiles]
<each row: 7 input values + reviewed education fact + proposed y + issue>
[Inspect] [Add selected to working draft] [Discard preview]
No automatic replacement of existing/customized profiles; changed settings mark preview stale.

PROFILES   [Search] [Category v] [Pathway v] [Origin v] [Review v]
           [Sort: Proposed y / Reviewed y / Name / Updated v] [+ Add profile]
<neutral sample avatar> <category> <SHS / prior college / ALS>
<Generated | Generated + customized | Manual>  proposed y <value/unknown>
reviewed y <value/unknown>  <review state>                    [Open]

PROFILE DETAIL / EDIT   [Back to profiles] [Save changes]
GWA + six aptitude values with exact scales     Education: <pathway/source/status>
Proposed y <value>  Reviewed y <value/unknown>  Generator origin <version>
<source, actor/time, generated-versus-custom changes; no required human reason>
```

Independent research assessment is a separate authorized view: record first category/rationale/insufficient evidence before showing proposed y, generated category or other reviewers' assessments. Review after seeing them is ordinary editing, not blind validation. Course-level draft save pins all profile content, review and provenance; no per-profile history UI required. Save/edit/review never publishes, activates, invokes model or overwrites manual edits. Preserve focus, dirty values, stale version conflict, exact same-key unknown-outcome retry, denied/loading/unavailable states and readable errors.

**Reachable manual-authoring contract:** Recording an editor's unreviewed proposal does not approve its interpretation or consumption. The incomplete successor may therefore support a separately versioned manual-profile authoring slice while generator/category/scale/target approval remains held. In `successor-json-v3`, `profiles` is a map keyed by stable lowercase UUID; each entry contains seven explicitly entered finite numeric `values` (`gwa`, `LOGIC`, `PROFILE_VERBAL`, `PROFILE_QUANT`, `SPATIAL`, `MEMORY`, `LANGUAGE`), optional name and optional finite `target_y`. Zero remains distinct from unset. This contract intrinsically means **Manual · Unreviewed**; browser-supplied approval/reviewer/generated-origin/source assertions are rejected. No target range, normalization, rounding, category, pathway relationship or automatic y is inferred. These proposals are not approved model context or CMI.

Explicit course Save may append v1/v2 → v3 or v3 → v3, retaining prior immutable revisions and exact server-owned education snapshots; a combined source-capture/profile Save stays v3. Full payload and version transition are receipt-bound. Minimum Restore remains same-authoring-version only. Profile identities survive edits; removal changes only the working/new revision, not history. Course-level actor/time/receipt lineage supplies provenance; no separate profile-history module or new permission is introduced.

Use the existing shallow course sections **Definitions / Weights / Profiles / History**, one course Save and an in-place manual list/detail form. Local section switches make no request and retain all work. Add/edit affects the working course only; an unfinished local profile must be added or canceled before course Save/Restore. Scope snapshots retain unfinished form state without displaying another scope's data. Stable-ID conflict review preserves unrelated collaborator additions; conflicting local changes require explicit user choice. Technical identities belong in inspection, not the default list. Do not add a nonfunctional generator or review control.

When an edited profile was deleted from the newer server revision, retain its complete local values for conflict inspection but do not promise resurrection of its retired UUID. Identify the affected profiles and offer an explicit **Keep other edits; discard changes to removed profiles** disposition. Discard only those records after that choice; preserve unrelated remote additions, other local proposals and pending-generation pairing. No automatic re-identification or stripping of generated provenance is permitted. Explicit same-version historical Restore remains a separate operation.


**Remaining generator contract:** A numerical implementation still needs an explicitly reviewed versioned position/contribution rule, endpoint/direction/inclusivity/zero-width policy, weight domain/total, education encoding/missingness, decimal y formula/range/rounding and output mapping. The 12 + 3m proposal count is already specified; manually entered draft targets do not supply or silently become that generation rule. Synthetic software fixtures and academically reviewed benchmark evidence remain distinct.

#### Synthetic-only generator contract — founder-authorized software demonstration

The founder explicitly selected the synthetic-only implementation path. `synthetic-quarter-v1` is an invented, transparent **software-test rule**, not researched institutional bands, academic relationship ratings, an approved target construct or permission for model/applicant use. Keep the offered-course catalog, existing bands/weights and all earlier history unchanged; do not prefill institutional values or infer education from names. New preview/addition requires a separate default-off `ADMISSION_ENGINE_SYNTHETIC_GENERATION_ENABLED` switch **and** local/testing environment plus fresh scoped draft-edit authority. Disabling it blocks new generation, not authorized historical readback, ordinary edits/removal of existing proposals or same-version Restore. Exact committed receipt replay freshly authorizes and returns the original outcome without recomputation.

**Explicit toy arithmetic:** Assign ordinal `k = 0,1,2,3` to `not,less,good,highly`. This synthetic rule assumes increasing raw numbers; it makes no claim about actual source direction or scales. For each selected numeric band `[a,b]`, propose `a`, `round(a/2+b/2, 2, half-up)`, and `b`, coordinated across the seven metrics. For a valid nonzero finite span and actual proposed value `x` within the band, use contribution `q = (k + (x-a)/(b-a))/4`. Preserve endpoints exactly; never normalize raw inputs, clip, invent epsilon or move a rounded midpoint back inside a band.

For demonstration only, explicitly selected fictional education categories use the quarter midpoints `0.125, 0.375, 0.625, 0.875`. Settings choose pathway `new`, `transferee`, `als` or `unknown` and an explicit `include_synthetic_education` boolean. When true for `new`/`transferee`, starting patterns use their category as a **fictional scenario**, not a catalog relationship; mixed patterns require their own explicit education category. ALS/non-applicable and unknown scenarios have no numeric equivalent. Without the applicable explicit fictional scenario, proposed y stays null even when education weight is zero.

Canonicalization is shared by preview and Save: `als`/`unknown` force the inclusion flag false and mixed education categories null; `new`/`transferee` with inclusion false also canonicalize mixed education categories to null. Applicable explicit inclusion/category yields `{kind:synthetic,pathway,category}`; ALS always yields `{kind:als,pathway:als,category:null}`; every other case yields `{kind:unknown,pathway:<selected>,category:null}`. Duplicate-pattern detection and candidate hashing use these canonical effective scenarios; inapplicable submitted education categories are canonicalized away, not consumed.

All eight authored weights must be present, finite, nonnegative and total 1 within absolute tolerance `1e-9`; never rebalance or supply defaults. Only then, with valid numeric inputs and applicable explicit fictional education, propose `y = round(sum(w_i*q_i) + w_education*q_education, 6, half-up)`, in `[0,1]`. A held target is null with a reason, never zero. This is draft preparation only; no CMI or applicant score is computed. Equal weights `0.125` are explicit test inputs, not a default. No 0–100 model-output mapping is approved by this rule.

Missing/nonfinite/reversed bands, nonrepresentable spans, zero-width intervals and out-of-band rounded midpoints produce specific issues and hold the affected target. Strict cross-category overlaps and disjoint bands contradicting ascending category order also hold affected targets; touching endpoints are allowed anchors. Adjacent gaps are reported and never interpolated. As a technical PHP/browser interoperability guard, endpoints outside ±9,007,199,254,740,991 hold interpolation and addition; preserve exact server-side endpoints and return preview-only `display_values` decimal strings rather than showing browser-rounded integers. This is not an academic raw-score boundary. Repeated complete numerical vectors are flagged across the complete immutable preview universe, not only subsequent occurrences. Preview retains the raw `12 + 3m` rows. A row without all seven finite, supported numerical values cannot be added; a supported complete row with null y may be explicitly added as an unreviewed proposal with its issue/provenance intact.

Immutable duplicate-vector diagnostics compare only the exact pinned source's profiles plus the complete candidate set of that preview/settings batch. Save reproduces that same universe. Additional working-draft or cross-pending-batch duplicate warnings are non-provenance UI information and must not alter or invalidate the original generation snapshot. Re-adding a candidate identity already present/pending is rejected separately; equivalent numerical vectors with distinct origins remain explicit, never silently merged.
Candidate-identity duplication is checked against the current draft and the pending selection, not a lifetime ban after removal. A fresh profile UUID may explicitly re-add a removed candidate from its exact historical source. Retired profile UUIDs remain reserved; ordinary Save cannot resurrect them, while explicit same-version Restore retains its separate historical semantics.

Keep presentation separate from content: origin filters distinguish Manual / Generated / Generated + customized by immutable-original comparison, including zero versus null. Name ordering uses a stable identity tie-break and never ranks an unapproved target. Search/filter/order and decorative profile marks create no course revision and retain incomplete local form state. Source units and review authority are unchanged.



**Linear pattern contract:** Four starting patterns assign one category to all seven metrics. Each explicitly requested mixed pattern assigns all seven metric categories and optional fictional education category, producing only three coordinated anchors. Mixed patterns use at least two numeric categories; exact duplicate patterns/scenarios are rejected. Limit the software preview to 32 explicit mixed patterns (108 candidates); reject excess rather than truncate. No Cartesian generation occurs.

**Preview and persistence interface:** A scoped read-only POST `/benchmarks/successor/generation-preview` accepts exact `source_revision_identity` and settings `{pathway, include_synthetic_education, mixed_patterns:[{name?,categories:{seven metric keys},education_category?}]}`. The response pins source revision/version/content SHA, `generator_identity`, settings and deterministic candidate IDs, names, values, nullable target and provenance/issues. Candidate identity depends on contract, immutable source identity/hash, actual category pattern, anchor and education scenario—not a mutable name or list position. Preview writes no revision/receipt/profile and invokes no model.

Local **Add selected to draft** creates new UUID-keyed entries in the existing profile map, retains manual/customized profiles and stages `pending_profile_generations` batches shaped `{source_revision_identity, settings, selections:{new_profile_uuid:candidate_id}}`. The submitted profile includes ordinary mutable name/values/target plus a server-derived `generation` snapshot: `generator_identity`, `candidate_id`, source revision identity/hash, seven-key `pattern`, `anchor` (`lower`,`midpoint`,`upper`), actual `education_scenario`, `original_name`, `original_values`, nullable `proposed_y`, and issue codes. Do not repeat the entire mixed-pattern batch in every stored profile.

The first explicit generation-bearing course Save upgrades to `successor-json-v4` with server-owned `synthetic_generation: "synthetic-quarter-v1"` and preserves all old content. The server freshly authorizes, binds the full original request to its receipt, then re-derives new candidate provenance from the exact authorized immutable source; rejects forged/missing/changed snapshots, reused/duplicate profile IDs and unsupported source/version; and atomically saves manual edits, selected candidates and pending catalog selections with one audit/receipt. Existing generated provenance is immutable under ordinary edits; editable name/values/target never become “reviewed y.” Display Generated or Generated + customized by comparing with original content, not accepting browser origin claims. Deletion cannot launder an old identity into a new manual profile; ordinary new IDs must not revive retired historical IDs. Explicit same-version Restore may reintroduce its exact historical profiles. All v1–v3 validators/digests remain intact; unsupported downgrades/cross-version Restore fail closed.

Preview settings/source changes mark a preview stale and prevent further selection from it; existing/manual/customized and already-added proposals are never regenerated or overwritten automatically. Their exact pinned older origin remains attributable through ordinary explicit conflict review. Keep the same Profiles surface, an inline preview, select/add/discard and the existing edit form; one persistent course Save. Generation and manual local state follow the same scope, denied-access, late-response, discard and exact unknown-outcome retry protections. No shared seed/reset, model execution, manuscript edit, applicant decision, publication or activation is authorized by this synthetic contract.

**Task 22.5 fixture boundary:** The separately opted-in synthetic fixture requires a local/testing console, both authoring/generation flags and an existing real nonsymlink `/tmp/nexiam-governance-*.sqlite` file whose declared opt-in, configured and effective database paths match; a connection URL override is refused. Reuse the existing offered **BSIT** catalog identity and original owned GOV Guidance actor, not a duplicate course or new grant. GOV-DEMO-A/B already have predecessor draft roots; do not convert/delete them to make room. Require initialized owned GOV identities/activation and an existing offered catalog; use ordinary Start, source Save, saved-source Preview and generated Save with actor/revision-bound stable receipts. Prepare explicitly fictional quarter bands, eight 0.125 test weights, twelve generated records and one manual null-target proposal; never publish, activate or claim institutional defaults. Exact own-stage retry may resume; foreign, predecessor or edited roots refuse without overwrite or a readiness claim. No production/shared reset or generic reseed command follows from this fixture.



```text
RELEASE DAY  <authorized applicant>     Course [<authorized selection> v]
Existing consultation tabs / notes / human decision / journey remain.

CMI  <model score or unavailable reason>            [model provenance]
               (no replacement CMI, no automated decision)

PROGRAM COMPARISON — independent of CMI and weights
[Aptitude] [Strand / previous-course fit] [GWA]

APTITUDE                  <same four labels / exact per-axis ranges>
   six-axis applicant radar over approved category regions, when geometrically valid
   Very strong → Strong → Moderate: green to yellow; Low: red
   [Accessible table: metric | original value/unit | approved band | result/status]
   <If thresholds/geometry or scale unavailable: precise explanation; no fake polygon>

EDUCATION                GWA
<current pathway>        <original value + scale>
<exact reviewed result>  <independent approved band or unavailable>
<source / details>       <source / details>
ALS / unknown are not zero or automatic penalty.
```

```text
MOBILE 320/390/720px — same workspace; no persistent competing sidebar
< Back   <program / year wraps>       [Change]
In use <version> · Draft <state>
[Definitions v]
[Very strong alignment] [Strong alignment]
[Moderate alignment]    [Low alignment]  (wrap/scroll only this local control)
GWA             From [____]  To [____]
Logic           From [____]  To [____]
... remaining five inputs ...
SHS strands    <entries>       [+ Add]
Previous study <entries>       [+ Add]
ALS            <applicability>
[Save course draft]

Profiles: search/filter/sort → stacked neutral-avatar cards → full-width detail.
Weights: stacked three sections, six aptitude fields remain visible/editable.
Release Day: existing outer journey and mobile dock preserved; independent comparison
opens in-place or existing viewport-bounded sheet with focus/Escape restoration even
when CMI is unavailable; no persistent duplicate sidebar. Include exact same-value
table, non-color category labels and accessible screen-reader summary.
```

**Responsive acceptance:** Compiled actual Guidance, PH, owning Dean and denied/revoked routes, 320/390/720/768/1024/1440px, light/dark, keyboard, zoom/reduced-motion/forced-colors; no page-level overflow, text wrapping/touch targets, sorted/filtered state retained, empty/loading/errors/conflict and same-key retry, no cross-program disclosure, unrelated consultation/print/decision actions preserved. Category tiles/icons and neutral example avatars never imply an applicant outcome, eligibility or institutional endorsement. Verify selected program stays available when CMI is absent.

### 23.9 Simplified delivery, seed research and manuscript boundary

**Founder-confirmed delivery direction:** Build familiar catalog CRUD first; consume scores already present; preserve the benchmark workflow rather than adding norm-selection or Holland-configuration modules. Task 22.1 records missing decisions against the exact dependent path. Qualified numerical/model decisions do not block independently authorized catalog work or adapters that merely consume valid recorded results.

```text
ADMIN OFFICE / SETUP
[Schools]  [Strands / tracks]  [Previous college courses]

PREVIOUS COLLEGE COURSES                         [+ Create course]
[Search________________]  [Status: Active v]
Code       Name                         Status       Actions
<code>     <maintained name>             Active       Edit | Deactivate
<code>     <maintained name>             Inactive     Edit | Activate

Create / Edit: Code [____]  Name [________________]  [Save] [Cancel]
Stable identity is internal; referenced entries are not hard-deleted.
Mobile: stacked rows/cards, the same actions, separate full-width forms.

/apply — Previous course
[Search / select maintained course________________v]
[Other / not listed] -> Actual previous course [________________]
Selection != reviewed fit. ALS has its own pathway.
```

Proposed catalog route identities, schema and exact operation capability keys are finalized by the intake/catalog owner against the existing Setup pattern, not guessed from labels. Admin Office maintenance grants confer no benchmark relationship, model, publication or case rights. Replace duplicate successor source maintenance callers; project school assistance from the same maintained names while retaining free-text acceptance, cultural suggestion behavior and historical display. §23.10 governs shared import/search/bulk actions.

**Three seed deliverables, not one misleading default:**

| Package | Purpose / evidence boundary |
|---|---|
| Catalog/reference | Reviewed source names/codes and useful prior information. Existing strand/course names may be reused after explicit source disposition; membership establishes no alignment level. |
| Synthetic demonstration | Explicitly synthetic editable profiles with traceable fixture origin for software/UI acceptance. No claim of institutional norms, outcome validity or production approval. |
| Academically reviewed benchmark handoff | A separate bounded academic/qualified-review workstream supplies course-specific category definitions/ranges, reviewed education relationships, approved generation rules/weights/targets, evidenced examples and review/source/version. No fit levels are invented from existing priority-strand/Holland seeds. |

The academic handoff is a data/evidence deliverable, not a new runtime authoring module. Keep review records necessary to justify seeded values; staff need not fill invented source forms for every ordinary save. Publish and activate only through their separate existing authorities. Unknown cases remain explicit until reviewed; safe catalog seeds are not automatically safe four-level CMI benchmark seeds.

**Decisive collateral cutover:** Create a clean successor authoring template/guide when implementation is authorized instead of translating every obsolete five-tier mockup. Mark predecessor guides/templates/prototypes historical and exclude them from successor staff instructions. Preserve frozen results and attributable source evidence; do not rewrite archives to suggest they always used the new model. No manuscript edit or new collateral file is made by this planning amendment.

**Practical demonstration operations:** Verification stays in an owned isolated runtime/database. A later expressly identified disposable demonstration dataset may be backed up and its exact opted-in fixture replaced through a targeted, audited operation with confirmed environment/DB/record scope and recovery steps. Ordinary reruns preserve staff edits; replacement is separate explicit intent, not a hidden seed side effect. Do not reset/reseed shared `nexiam`, remove unrelated records, alter historical seven-feature results or restart unrelated services. Public demo deployment/activation needs its own bounded target authorization and model-service rights; saying “not true production” does not waive hosted/API/output license terms. This plan executes no live operation.

**Concise manuscript framing — proposed wording only, not an implemented-results claim:**

> NEXIAM's planned decision-support component uses professionally reviewed course benchmark profiles as context for a pretrained TabPFN model. A weighted profile-generation tool assists benchmark authoring, and qualified reviewers can revise its proposals. The resulting Course Match Index supports human admission advising; it does not determine admission or represent a probability of student success. Evaluation distinguishes software correctness, synthetic model behavior and agreement with independent professional judgments.

Describe this as one bounded component of the integrated admissions system, not development of a new neural architecture. Change planned to implemented wording only after observed delivery. Do not claim fixed model feature weights, guaranteed ordering, accuracy, fairness, causal effects or student outcomes from synthetic profiles or software tests. The manuscript itself remains unchanged.

**Later manuscript addition — wording rationale, not yet inserted:** Consider one short explanation beside the planned Chapter 3 §3.2 TabPFN description: “The interface uses four alignment labels to describe reviewed relationships to program benchmarks; these labels support discussion and do not themselves decide admission.” Confirm that the feature is actually delivered before changing tense or describing results. The [UK Department for Education's plain-language guidance](https://design.education.gov.uk/content-design/plain-language) recommends using audience-understood terms and user research; [UIC's rubric guidance](https://teaching.uic.edu/cate-teaching-guides/assessment-grading-practices/rubrics/) explains why level labels need descriptions tied to criteria. These sources support the communication approach, not these exact labels, local thresholds or model validity. The four selected labels and boundaries still need staff comprehension testing and qualified definition; do not use TAM findings as evidence for them. The existing manuscript, administered questions and responses remain unchanged; reconcile the separate TAM evidence conflict before any findings claim.

### 23.10 Catalog usability — imports, search and bulk lifecycle

**Founder-confirmed scope:** Apply the same practical management tools to Schools, Strands / tracks and Previous college courses. This expands school maintenance, not the school's admission or educational authority. Cultural-group suggestions retain their current independent workflow. No generic registry platform, external lookup, applicant-history import, new model input, scoring or benchmark-fit rule is introduced.

**Delegation amendment:** Founder supersedes the Admin Office-only restriction below: Admin Office retains responsibility and may explicitly delegate catalog management to eligible non-admin staff through GF-21 and the existing Setup delegation workflow. Use the narrow institution-scoped `setup.education_catalogs.manage` capability and `education_catalogs` delegation scope; do not infer permission from office/role or grant other Setup, assessment, benchmark or model privileges. Recheck current authority for reads, writes and replay; reconcile authority-changing writers with the catalog transaction fence before exposure. Existing cycle/room/program delegation semantics remain unchanged.

**Approved engineering cutover:** For `setup.education_catalogs.manage` only, GF-21 freshly resolves an active, non-deactivated staff principal and positive current institution even for unscoped navigation/middleware checks. Explicit institution scope must match; other supported scope restrictions still apply. Authority is the union of independent Spatie role/direct permission and an exact same-institution, unrevoked, explicitly `education_catalogs`-scoped delegation for a currently eligible recipient. Extract the existing recipient predicate into one dependency-free helper; do not inject `EligibleSetupRecipients` back into its authorizer dependency or trust a preloaded delegation relation. Null legacy scopes do not confer catalog authority. Cycle attribution must reference the same institution, not create a new expiry rule.

Grant/replacement/revoke/lifecycle Actions exclude catalog permission from all Spatie materialization/removal paths, including same-scope repair; audit still records the effective delegated capability and source. Preserve cycle/room/program materialization and combined institution authority unchanged. No new grant ledger, generic provider registry, capability or recipient class is introduced.

Catalog writes and participating staffing role, assignment, activation/deactivation, archive and delegation writers serialize on the existing institution row before authority-bearing user/profile/delegation locks or mutation. Resolve actor institution from persisted data; reject foreign targets before acquiring their locks, then recheck membership/authority under the fence. Acquire known actor/target user sets in ID order before their profiles and maintain compatible descendant locks. Cleanup of newly ineligible recipients is atomic and permanent for that delegation, preventing authority resurrection on later eligibility. Keep last-usable-HR protections, personnel ceilings and composed outer transactions intact. No live/global role-permission sync or independent permission maintenance may race this cutover; future direct-grant writers must honor the same fence.

Fresh verified demo databases use the new source representation directly. Existing ambiguous catalog pivots are never guessed deleted or ignored: the unified-release owner either includes them in the exact approved disposable reset or separately resolves them before exposure. No reset, legacy-data reconciliation command or preservation project is implicitly authorized. Parent owns shared integration; staffing P20.5 owns its writers. Verify independent direct/inherited grant survival, delegation-only revocation, stale principals, foreign/inactive scope, promotions/demotions, no resurrection, audit rollback and actual PostgreSQL contention orderings before exposing routes.

**Founder-confirmed strand and print clarification:** Admin Office alone manages these catalogs under fresh scoped authority. Strand entries carry an acronym and full name; distinguish current and legacy education labels from the catalog's independently controlled active/inactive lifecycle. Applicants who actually took a legacy strand may select it, labeled legacy; do not infer unspecified statuses, convert old strands into new tracks, or rewrite historical applicant facts. Result sheets use the recorded or exactly resolved SHS acronym for the new-applicant pathway, preserving unmatched historic text, previous-course and ALS behavior and already-prepared/issued document snapshots. School free text remains valid; only an explicit selection with a stored address can assist editable address prefill, without changing existing requiredness.

```text
ADMIN OFFICE / SCHOOLS
[Search name, acronym, keyword_____________]  [Status: Active v]
[+ Create school]  [Import JSON / CSV]  [Download template]

[ ] NAME                          ALIASES / KEYWORDS       STATUS
[ ] Tagudin National High School  TNHS, Tagudin NHS         Active
[ ] <another school>              <maintained search terms> Inactive
2 selected                 [Activate] [Deactivate] [Clear selection]

IMPORT PREVIEW — <source catalog> / <captured revision>
[New] [Updates] [Unchanged] [Conflicts / errors]
[x] <entry>        Add               -
[x] <known ID>     Update aliases    -
[ ] <ambiguous>   Resolve           <specific error>
[Cancel]                             [Apply selected changes]
```

**Simple fields and single source:** Use the catalog's display name, stable internal identity, local code where applicable, active status and one editable **Aliases / keywords** collection (not duplicate alias/keyword stores). Keep the existing optional school address where available for explicit selection assistance; no external school identifier, accreditation or credential proof is required. Strands and previous courses remain separate from offered target programs. Downloadable JSON/CSV templates describe only the selected catalog's supported fields; compatible catalog-only export may reuse that shape. Export no applicant facts, protected audit identities or benchmark relationships/targets.

**Explicit bounded import:** Accept supported UTF-8 JSON and the existing CSV affordance with file/row/field limits and a fixed versioned field schema. Upload/parse/preview never saves, activates, invokes the model or follows executable/remote content. Validate structure, field types, exact source/institution, known IDs/codes, duplicates/alias collisions and expected revision; unknown existing IDs cannot be fabricated into updates. Distinguish add/update/unchanged/conflict/error with original row location and proposed before/after. Match updates only by known scoped stable identity or explicitly reviewed unambiguous local code, never guessed label similarity. New-row identity is server-created.

Staff select proposed content changes and explicitly Apply. Invalid/conflicting selected rows block the selected commit; retain preview/input and actionable errors. Commit the exact selected payload/fingerprint with expected versions and fresh scoped authorization atomically through ordinary audited/idempotent Actions. No silent merge, full-catalog replacement/deletion or seed-like reset. **Catalog Apply never activates/deactivates:** imported new rows are visibly inactive and updates retain current status. Any supported active-state value from a template/export is shown as an unapplied lifecycle request, not silently consumed. After Apply, staff may explicitly select the resulting rows and confirm the separate bulk Activate/Deactivate command under its own current authority/versions. Catalog import contains no applicant or benchmark data.

Catalog-specific JSON/CSV template downloads are required; catalog-only current-data export may remain optional. The display name is separate from one Aliases / keywords collection. Optional address on a school catalog row does not relax existing applicant school/provider-address requirements; manual address entry remains subject to current channel/pathway requiredness and historical grandfathering.

**Reuse and improve search:** Existing `filterApplicantIntakeSuggestions` already searches labels/aliases and derives initials. Reuse the same behavior in staff catalog lists and applicable intake controls, extending search-only normalization for case, accents, whitespace and punctuation. Preserve display and original applicant text. Rank exact name/code/alias matches ahead of partial terms/initials using a deterministic shared rule; support maintained abbreviations and multiword terms without a new AI/fuzzy-identity service. `TNHS` can find Tagudin National High School through initials/aliases. Saint/St./St spelling variants should match through punctuation-tolerant search and appropriate maintained aliases, never a blind global St=Street=Saint equivalence.

Shared acronyms/keywords may produce several results; show full names and available campus/address context without auto-merging identities or auto-selecting. Staff may maintain explicit aliases, including through reviewed import previews. Click/Enter explicitly chooses; Tab/Escape/blur do not rewrite text. Empty/no-match retains school free text and previous-course Other. Search, alias or catalog membership never establishes education equivalence, reviewed fit, credibility or a model feature.

**Bulk lifecycle, not bulk deletion:** Select explicit record IDs; show selected count and action confirmation for Activate/Deactivate. Do not silently select all filtered pages. Capture IDs, expected versions, catalog and institution in a stable payload; freshly authorize each selected member/action before mutation and replay disclosure. One unauthorized/foreign/stale member rejects the selected operation atomically, with actionable recovery and no partial success or extra audit receipt. Preserve historical identities/labels and relationships; deactivation's current applicability follows existing reviewed policy, not guessed reassignment. No forced academic reapproval for a label-only rename. Preserve exact retry semantics after unknown network outcomes.

**Responsive and regression acceptance:** List search/filter/sort and selection state remain understandable across paging; no hidden selected rows or destructive bulk control. Mobile stacks rows, wraps toolbars and exposes selected count/actions; use full-width preview/detail or the existing bounded sheet, accessible labels/live result/error counts, keyboard selection and focus restoration. Verify invalid JSON/CSV, malformed/oversized/unknown fields, no writes before Apply, duplicate/foreign IDs, stale preview, repeat/mismatched retry, audit rollback and selected-set atomicity. Test TNHS/full-name/accent/punctuation/Saint alias/colliding acronym cases in staff and applicant controls without text substitution; case/keyword search never changes stored names. Include empty/inactive/denied/loading/error states and existing 320–1440px acceptance. No code/runtime acceptance is claimed by these sketches.

### 23.11 Reviewed successor boundaries — execution and rollout gated

This amendment adds the independent review's missing integration gates. The founder subsequently confirmed decimal targets and regression as the successor model task; that does not approve a target scale, policy, model use, authorization or implementation. The founder's four benchmark categories describe separately reviewed **input comparisons**, not automatically the neural CMI. Successor output is one model-derived 0–100 advisory index with actual provenance; it MUST NOT inherit the predecessor's 80/68 CMI bands, Tier 3 cutoff boolean or equality-based “drivers” as explanations. Any future CMI category, cutoff or explanation needs a separately approved and versioned interpretation contract. Historical results retain their recorded presentation, subject to current output-access rights; no admission/success probability or automatic decision is implied.

**Implementation-only continuation:** Approval/evidence gates apply to their consuming execution, interpretation, disclosure and rollout decisions; they do not freeze independent software implementation. Build the separate regressor transport, applicant no-execution boundary and recovery safeguards without loading a model or inventing admission encoding/ratings. A numeric-matrix wire adapter is not an approved applicant feature schema or a new CMI definition.

The separate `tabfm-regression-matrix-v1` service accepts an exact request UUID, configured input/target/purpose identities, ordered unique feature keys, complete finite numeric context rows with decimal `target_y`, and complete query rows. It performs no education encoding, normalization, imputation, thresholding, target rescaling or CMI conversion. Response binds the exact received body SHA/UUID/contract/purpose and ordered raw finite means to explicit regression package/checkpoint provenance; raw predictions are not applicant CMI or probabilities. Never clip, binarize targets, silently drop rows or reuse the classifier response contract.

Regression execution is default-disabled and controlled by one operator switch, `TABPFN_REGRESSION_EXECUTION_ENABLED`, shared by worker and PHP client. Protected calls still require a private bearer credential, explicit input/target/purpose identities, configured operational limits and exact local regressor/task/package/hash validation. Application-level institutional/hosted license attestations and approval-reference strings are not runtime prerequisites. Licensing compliance belongs to the operator/institution; no permission is fabricated or represented as verified, and notices/vendor access controls remain intact. Authentication/configuration/shape failures precede model import/load; cold health never claims warm readiness. One admitted inference, bounded uploads and explicit busy/error states remain. Test/fake-estimator proof is not genuine neural verification.

Applicant program-choice support uses a distinct non-executing read path: actual visibility is checked before snapshot processing, only narrow readiness/pool and allowlisted eligible recorded predecessor fields return, and no inference-registry entry occurs even without a snapshot. Unknown/successor results cannot enter the old fit-label mapper. Staff transient behavior remains on its existing separate path.

**Founder-approved synthetic development contract:** For explicitly owned synthetic software fixtures only, the founder authorized separate binary columns for the pinned offered-course vocabulary and the four education-alignment categories, alongside the seven recorded numeric inputs. Synthetic context targets are on 0–1; a finite regression mean in that interval maps once to advisory CMI = 100 × prediction. Values outside the interval remain unavailable, never clipped. Unknown/unreviewed/non-applicable education and ALS do not become zero or a guessed equivalent. This approval is not an academically reviewed target definition, real-applicant processing approval, permission to execute the checkpoint, or release approval.

`synthetic-cmi-onehot-v1`, `synthetic-quarter-target-v1` and `synthetic_cmi_software_proof_v1` identify this separate development input/target/purpose. A default-off local/testing switch and server-owned fixture manifest restrict eligibility. The manifest pins the existing offered-course IDs, immutable source revisions/digests and explicit fictional education per owned applicant–course pair. Full context retains every explicitly selected row; an incomplete selected row holds evaluation rather than being dropped. Changing P's saved preview replaces only P's captured baseline source, without claiming unchanged Q predictions.

`successor-json-v5` adds explicit `synthetic_context` profile selection and fictional pathway/category alongside existing manual/generated provenance. It does not mark profiles academically reviewed. Existing v1–v4 history/digests/readers remain; forward Save is explicit and gated, Restore remains same-version. Incomplete selected targets/education can remain drafts but cannot execute. Disabling the development switch prevents ordinary new selections/tuple changes while preserving authorized ordinary edits, removal-only cleanup, exact same-version historical Restore and historical reads. Restore recovers an existing immutable choice, never a new interpretation or model execution.

Independent aptitude, education and GWA comparisons use saved bands and valid recorded units without weights or a combined score. Missing, conflicting boundary and unknown-unit states stay explicit. A radar requires complete, safely representable six-axis geometry; missing values never become polygon zeroes. Staff inference is an explicit transient command: institution-first capture, inference outside locks, then fresh full authorization/evidence/source checks before disclosure. No inference on page/applicant reads and no persistent-result recovery claim is implied by this transient development interface.

**Synthetic selected-source binding:** Comparison discovery may omit its revision and resolves current selected P. Explicit evaluation requires the nonnull UUID of the displayed saved P revision at both the HTTP and context boundary. Missing identity is not permission to use P's older fixture baseline. Changed P conflicts; immutable sibling Q baselines remain distinct from Q's current editor head.

**Shared read-only guard:** Enforce the synthetic no-execution predicate in the shared staff projection, including secondary consumers such as an optional online encounter GET. An owned synthetic marker remains recorded-only even after the switch is disabled; the enabled local/testing synthetic workspace also stays recorded-only without a valid manifest. Preserve independently authorized recorded history and ordinary predecessor behavior outside this predicate.


**Applicant channel and history:** Existing `ApplicantProgramChoiceProjection::for()` calls the support query before checking result visibility. Applicant program-choice reads MUST NOT initiate successor inference, including no-snapshot and stored-successor cases. Disposition each existing applicant-visible field by result version; successor results or explanations are not disclosed there absent separately approved purpose and scope. Separate four decisions: recognition of the recorded model/schema, applicability of captured evidence, current authority to view the output, and permission for new execution. A new model pin or revoked execution permission MUST NOT be mislabeled as changed applicant evidence; a recognized historical identity does not itself grant current output-use rights.

**Split-phase recovery:** Capture a stable server-owned identity binding actor/purpose, applicant evidence, schema, model, activation/context and payload; evaluate outside applicant locks; then freshly recheck authorization, approvals, evidence and exact captured identity before transient return or atomic persistence. For persistent commands define pending/succeeded/unavailable/conflicted outcomes and supplemental-evidence failure semantics before implementation. Identical pending retries resolve the original identity without recapturing newer context; changed payload conflicts. Specify crash-after-worker-success recovery and one-result deduplication for persistent commands using existing receipts, without a second workflow engine. Authorized staff preview/first-view GET remains transient under §23.6: no durable execution receipt, evidence or result snapshot and only the ordinary required access audit. A lost transient response is unavailable; any later explicit request is a new execution with fresh capture and authorization, not a recovered or guaranteed-once call. Applicant GET never triggers successor inference.

**Whole-context effects and evaluation:** Full-context preview/advising parity is necessary but does not prove acceptable behavior. The current worker fits one model across all programs, so a change in program P's examples or counts can affect Q's output. Do not claim unchanged sibling predictions, silently rebalance or truncate profiles, or treat added synthetic duplicates as independent evidence. Before any candidate evaluation, freeze the intended continuous target meaning and scale, family-level held-out split, independent reviewer rubric/adjudication, pathway/missingness coverage, primary measure, disagreement and uncertainty reporting, and acceptance/stop criteria. Compare the candidate to the frozen approved target-generation rule as a research baseline, never a live fallback. No numerical thresholds or universal profile minimum are supplied here.

**Artifact and operational boundary:** The repository worker pins `tabpfn==9.1.0` and the v3 binary classifier; it cannot be repurposed as a v3 regressor. The [v9.1.0 model loader](https://github.com/PriorLabs/TabPFN/blob/v9.1.0/src/tabpfn/model_loading.py) lists the separate `tabpfn-v3-regressor-v3_default.ckpt`; the [pinned model-repository metadata](https://huggingface.co/api/models/Prior-Labs/tabpfn_3/tree/24a16a89d245878b846555110985634aa2e656d7?recursive=true&expand=true) publishes LFS SHA-256 `311ce18d97e9533d8585eaadafe040fbdd8070533209ed8696641dadc97a7301` and size 233,289,807 bytes. These are source metadata, not downloaded-byte verification, selection, licensing or approval. Download or use only after the task/target and exact use rights are established; [TabPFN-3 license](https://huggingface.co/Prior-Labs/tabpfn_3/blob/24a16a89d245878b846555110985634aa2e656d7/LICENSE) distinguishes internal nonproduction research from production/output and hosted-service rights, while vendor API terms are separate. No automatic download, silent model substitution, unapproved clipping or fallback.

**Exact license boundary for the intended demo:** The [pinned TABPFN-3 Licensev1.0](https://huggingface.co/Prior-Labs/tabpfn_3/raw/24a16a89d245878b846555110985634aa2e656d7/LICENSE) allows qualifying noncommercial research subject to professional-purpose party/entity authority and acceptance; §1(c) excludes end-user/production interaction, §2(d) restricts business-process output use, and §3(d) requires a separate commercial license for hosted/managed/API/SaaS use whether paid or free. For the hosted staff demonstration, identify the actual legal licensee and authorized signatory and obtain PriorLabs GmbH's coverage of the exact artifact/hash and use before execution. A download, software flag, founder demo authorization or synthetic arithmetic is not that evidence. Non-executing implementation and an editable unreviewed draft package remain independently allowed.

Before rollout define context-size/resource limits, failure and timeout behavior, accountable stop/recovery actions, and privacy-safe monitoring of protocol rejection, stale/conflicted commits and unavailable reasons; never log applicant vectors or silently truncate context. Disabling inference preserves authorized independent domain comparisons and historical reads subject to their own rights. Rehearse compatible-reader-first app/queue/worker/asset deployment and coordinated rollback or forward recovery against an owned isolated clone.

**Manuscript and survey boundary:** Keep existing administered questions and responses intact. The existing Guidance workflow interview is requirements evidence; TAM is perceived usefulness/ease, not model accuracy or agreement. Any new optional comprehension or professional-review question is a separately dated and consented follow-up, not a retroactive TAM item or a replacement participant response; follow applicable local ethics/privacy procedures. Before manuscript edits, reconcile planned versus demonstrated predecessor and successor behavior, source/construct meanings, the currently reported TAM sample/results against actual response-level and administration evidence, and incompatible instrument versions. Do not report unlocated evidence as a completed result, claim expert review from a workflow interview, or invent findings; no manuscript change is made by this amendment.

### 23.12 Founder-authorized end-to-end unreviewed proposal implementation

The founder explicitly authorizes research-informed, editable starting defaults for all13 maintained offered-program identities. Academic approval is not a prerequisite for drafting, editing, generating profiles or verifying fictional students. Each curricular citation supports its stated curricular context only; category cutoffs, relative weights and relationship judgments are clearly recorded authoring assumptions with status `unreviewed`, never psychometric facts, credit equivalence, applicant subject completion or institutional policy. Unknown/Other/ALS remain explicit. Applicable checkpoint-use permission and real-applicant processing authorization remain specific external gates.

`successor-json-v6` adds `draft_proposal` and `education_relationship_proposals` to the existing categories/weights/profiles/context contract. Proposal identity/version, maintained program code, URLs, rationale and assumptions survive ordinary Save/history/conflict recovery. Education proposals use exact source namespace/key and independent new/transferee pathways, nullable category and unreviewed status. Explicit preview/local Apply changes only proposal-owned sections; custom/manual profiles are retained. The existing12 coordinated plus3-per-explicit-mixed-pattern generator remains a draft-target proposal rule; weights never produce a live weighted CMI or fallback. No existing v1–v5 revision/digest is reinterpreted or rewritten.

The successor is one reusable production workflow, not a second fictional-only business path. Its server-owned context resolves the current maintained offered-program identities and verified immutable draft heads for the applicant's institution/cycle; no special demonstration manifest or email authorizes execution. Real-applicant processing requires its explicit recorded authorization; fictional data is marked separately. Independent six-aptitude, education and GWA comparisons remain unweighted and available without neural execution, with unreviewed sources/assumptions distinct from values. Only the prediction adapter/binding is test-only, strictly guarded by the exact isolated testing database; its results carry `test_adapter` origin and conspicuous “not genuine TabPFN output” presentation. Production binds the real regression client. No fake production output, weighted fallback, automatic placement, eligibility or probability interpretation is authorized.

Persistent explicit staff evaluation reuses ordinary operation receipts rather than adding a second workflow engine. Actor/institution/applicant/course/displayed-source UUID and command UUID bind one immutable server capture. Institution-first scope authorization and the first claim are serialized before inference; inference runs outside database locks. Same-key retries resolve the original pending/final command without recapturing newer context; changed scope/source payload conflicts. A fresh authorization/evidence/source recheck and result commit share the institution fence. States are pending, succeeded, unavailable and conflicted; there is one result for a command. A lost worker outcome is never silently rerun: an expired pending claim becomes explicit unavailable/unknown-outcome under the configured deadline, requiring a separately explicit fresh command. A returned result is committed atomically; a crash after that commit resolves the receipt without another prediction. Failed supplemental-evidence recording creates no CMI command/result; successful evidence recording and explicit evaluation stay separate commands, so this change does not commandeer the protected evidence Action.

Authorized historical command reads recheck current case/program access but do not require current execution permission, silently use newer evidence or initiate inference. They expose recorded test/genuine provenance and indicate historical source identity. Applicant GETs never call or reveal the successor command surface. Publication/institutional activation and real-applicant use are not inferred from an unreviewed draft or fictional proof.

Receipt claim order uses a server-owned monotonically increasing sequence within the serialized actor/institution/applicant/course scope, not second-resolution timestamp ties. A recorded CMI's original evidence, complete-context and schema basis remains immutable. Current comparison reads report applicability against those same identities, distinguishing changed applicant evidence, changed full context, changed schema and unresolved applicability even when selected P's revision is unchanged. Execution/license configuration changes do not themselves become changed applicant evidence. A historical pending retry reads its exact original command/status URL; it never combines an old key with the current source.

Integration preparation uses the current unified source, composing catalog fields with photo-selection receipt and purpose binding across public/staff/applicant corrections. Staffing and benchmark writers share the existing institution-first authority fence and independent-grant provenance protocol. Resolve current-generation receipt identity explicitly; no migration/preservation shim is required merely for disposable demo records. All source composition is private until its owning unified-release integration, with no shared reset/reseed, commit, deployment, live model retirement or manuscript change.

### 23.13 Founder source-integration and operator-control amendment

The founder authorizes merging the verified catalog-first successor into current unified source while preserving concurrent Photo/OMR/staffing changes. One integration owner handles shared routes, DI, capability authority, Setup registration and runtime configuration. This does not authorize a shared reset/reseed, commit, deployment, manuscript edit or unrelated deletion.

Remove self-imposed regression license-attestation gates consistently from worker, PHP client, health/status, configuration and tests. Do not replace them with academic-signoff or demonstration-status gates. Intentional execution follows the one operator switch plus actual technical prerequisites. Licensing remains separately tracked operator/institution compliance, not a blocked development task or a claim of permission. Explicit real-applicant processing authorization remains independent and default-disabled.

Genuine isolated verification uses the exact staged regressor checkpoint and real provider, not a test prediction adapter. Report actual package/task/hash/context/output provenance and observed failures; do not turn unreviewed targets or successful execution into academic/model-quality validation. Preserve GF-21, full-context scope, applicant no-execution, unknown/ALS states, fresh revocation, immutable history, idempotency/recovery, operational limits and no weighted fallback. Existing historical license discussions are retained as compliance/history, not current application runtime requirements.

### 23.14 Founder layout-fidelity correction — actual page rail and recorded evidence

The founder rejected §27's nested comparison layout: putting a small two-column CMI card inside the existing main column while Applicant journey/Case facts retain the actual page rail is not faithful. On the analysis surface, the **main left** owns the course selector, explicit evaluation, saved CMI and provenance; the **actual page right rail** owns Aptitude / Education fit / GWA, with the aptitude spider visible without a competing inner sidebar. Journey/Case facts remain beneath that rail and retain their existing positions on other outer tabs. On mobile use one linear flow: course/CMI, then the same three-view panel, with the existing journey/dock preserved.

One page-owned reactive CMI controller serves both presentational panels; course, view, source, pending-command key, abort/late-response sequence and historical output remain single-owned across outer-tab changes. No duplicate request/controller or portal-based detached interface. Preserve the new regression/command/history behavior rather than restoring predecessor ranking, five-tier inference or implicit evaluation.

Already-authorized facts visible on the same protected Profile/Assessment page may drive a **recorded profile**, independently of CMI execution and course-alignment availability. Show the exact existing six aptitude values/units and table; a neutral six-axis PR polygon is allowed only for six complete, finite recorded PR values in0–100, with0 preserved. No invented norm, scale conversion, category regions or missing-to-zero polygon. Existing authorized education text/current pathway and recorded GWA remain facts, not inferred fit ratings. Unsupported course bands/relationships remain held separately; ALS, Other, unknown and source lineage stay explicit.

The existing server score projection can emit multiple display aliases with the same canonical construct key. The neutral spider groups only those server-owned six canonical keys, and only when every alias for an axis agrees in finite PR value and supported unit. Preserve all original rows/labels in the table. A disagreement or missing canonical axis holds the polygon; never choose a convenient alias, merge by display name or relabel historical untyped values as PR.

This presentation reuse does not enable real-applicant processing, relabel an ordinary demo as fictional, produce a CMI or disclose fields absent from the current authorized page projection. Denied/expired/mismatched refreshes hide both comparison data and recorded fallback; case/auth scope changes clear old state. Eligible server-derived four-band comparisons and saved genuine results retain their provenance. No model request occurs on page, course or tab reads.


### 23.15 Founder comparison/execution and six-aptitude correction — 2026-11-05

The founder explicitly removes the extra `CMI_REAL_APPLICANT_USE_AUTHORIZED` / authorization-reference requirement from **both** independent comparisons and explicit staff TabPFN evaluation. This supersedes the real-use runtime prerequisite in §§23.12–23.14, not ordinary GF-21 case/program/institution/cycle authority, applicant no-execution, full-context integrity, fresh revocation, explicit Evaluate, operational limits or the one regression execution switch. Delete obsolete config/method/callers/messages rather than returning constant permission or hiding a warning. Licensing remains operator-owned compliance, not fabricated approval.

The six visible constructs are **Verbal, Numerical, General, Spatial, Perceptual, Manual**, per the founder and existing reference-catalog names. Current immutable opaque keys `PROFILE_VERBAL`, `PROFILE_QUANT`, `LOGIC`, `SPATIAL`, `MEMORY`, `LANGUAGE` remain wire/schema/history identities; correcting their misleading display labels does not reinterpret historical numeric values or create a new model input. Do not add duplicate legacy/profile aliases as seventh/eighth aptitudes. The current comparison table has exactly six construct rows; agreeing canonical aliases appear once. Conflicting records are explicit within their single construct row and suppress misleading geometry. Historical source records/readers are not deleted or rewritten to achieve this.

The aptitude spider has **two visual layers**: four selected-course benchmark regions, red inner / orange / yellow / green outer, and the student's dark outlined polygon with six recorded points. Use saved per-axis band endpoints, not generic25/50/75 cutoffs or invented course targets. Four disjoint polygon rings are acceptable and more exact than a decorative gradient; legend and exact-value table make color nonessential. Unknown/missing/invalid units or malformed geometry are not zero and do not fabricate a polygon.

Education fit and GWA show their actual selected-course benchmark basis separately from applicant evidence and CMI. Expose source-qualified saved education proposals, with unreviewed labels/rationale and exact identity; expose valid saved GWA category intervals even if the applicant's GWA is missing. An absent attributable education selection or GWA stays a specific missing-data state, not a model/approval hold or guessed classification. Preserve ALS/Other/pathway distinctions and historical snapshots. Selecting a course/tab performs reads only; explicit model evaluation retains command idempotency/history/recovery.

Qualify source/backend and frontend together on an owned isolated target. Existing e534 frontend-only publication authority cannot be reused for these PHP/config changes; current-generation source integration and any live switch need a new exact coordinated window preserving Photo, accounts/MFA, other sessions and current data.

### 23.16 Founder sidebar distillation and recorded-data clarification — 2026-11-05

The founder requests a quieter right-side comparison panel, not a new layout or classification rule. On Education fit and GWA, the saved comparison result (for example **Very strong alignment**) is the primary visible content, followed by the actual recorded identity/value. Keep the existing three tabs, course context, six-aptitude/four-region student spider and single state controller. Do not animate routine tab changes, add cards/modals or alter inference/authz.

Move source revision, non-policy explanation, assumptions/citations, precise ranges, source-qualified relationship tables and verbose pathway/missingness explanations into one native collapsed **Comparison details** disclosure. A compact unreviewed-source indication may accompany that disclosure; do not present draft assumptions as academically approved. Do not repeat “Recorded education”, “Pathway”, a generic SHS/transferee/ALS paragraph and the result as equal-weight blocks. A result may never be hidden after a successful authorized read; denied/stale/scope-changed content remains suppressed, including all details.

Aptitude leads with its chart and compact legend; exact values remain keyboard-accessible in details. GWA may show the four actual saved normalized intervals as a compact visual, marking the applicant only when a compatible finite value is present; missing, invalid, ambiguous and out-of-band values are not clamped or drawn at zero. Education has an ordinal alignment label, not an invented numeric distance. Show concise neutral incomplete states rather than dominant diagnostic paragraphs; retain precise reasons in details.

Read-only evidence distinguishes data remediation from UI work: live Demo Accepted2 and Xilbur18 both have null GWA and no catalog selection/entry/version. Xilbur’s legacy TVL track text cannot be treated as a particular ICT specialization. The source-qualified catalog has37 SHS references but only one is active; maintained education intake is disabled, and course relationships cover selected exact identities, not every catalog label. Existing names include separate legacy tracks/strands/specializations and strengthened-SHS clusters. A reset alone would not fix capture or coverage. No applicant rewrite, guessed identity, bulk activation, reset/reseed or data deletion is authorized by this UI request. Capture/activation and any owner-approved cleanup manifest remain separate work.

### 23.17 Founder benchmark-editor simplification — 2026-11-05

The current benchmark editor owns education alignment; retire the duplicate **Other tools → Strand Priority & Career Alignment** authoring surface. Preserve historical benchmark/result readers, their original seven-feature/five-tier content and career metadata. Do not delete issued snapshots or infer replacement education identities.

Within **Definitions**, provide three independent views: **Aptitude fit**, **Education fit**, and **GWA**. Aptitude exposes only the six canonical constructs; GWA edits only its own intervals. Both retain the same saved four-category content and explicit missing/zero semantics, without generating cutpoints, changing inclusive/exclusive rules or combining scores. Ordinary view changes preserve local values and selected context.

Education fit uses a compact relationship list by SHS/previous-college pathway and alignment, including an explicit Unknown state. Search exact source-qualified references by name, acronym, alias and source; distinguish colliding names and inactive references without activating them. Staff may explicitly add a relationship with their rationale, move its category, edit its evidence or remove it from the local draft. Never merge identities by name, copy one identity's rationale to another or silently invent a rating. Retain unreviewed status, rationale, citations, assumptions and exact source under a row disclosure rather than repeated prose. Missing/unavailable historical references remain identifiable.

New relationship forms participate in unsaved-work, discard, scope restoration and access-revocation handling. Switching Definitions/Profiles/Weights does not discard a form or issue a request. Existing expected-version Save, command retry, conflict recovery, provenance and fresh authorization remain authoritative. Align Profiles and Weights with the same restrained spacing and disclosure hierarchy; generation targets remain unreviewed draft-profile inputs, never CMI weights or a fallback score.

Prove focused editing/state behavior and compiled authenticated desktop/mobile flows on the owned isolated target. A live source/assets successor requires a NEW exact window against current848e/cf741/978c, preserving its four backend files, Photo, worker, account/MFA and all data. The founder authorizes scoped local CMI commits, not a public push, reset/reseed, catalog activation, model execution or manuscript edit.

### 23.18 Founder-confirmed grouped education-fit management — 2026-11-06

The founder rejected §31's row-by-row relationship form as the primary management experience and confirmed the compact ASCII direction: use **SHS strands / tracks** and **Previous college courses** views, each with visible **Very strong / Strong / Moderate / Low alignment** lists and a separate **Unknown** list. Empty groups retain their Add action. Names lead; exact source qualification remains visible where needed to distinguish collisions and available in Notes & sources. Do not create or rename catalog records here; use existing choices only.

Each group's **Add strands / Add courses** opens a compact in-place searchable checkbox picker, using current catalog names/acronyms/aliases/source identity and allowing multiple choices. The target group determines the explicit proposed category. A choice already assigned elsewhere shows its present group; the final action explicitly identifies moves rather than silently duplicating/reclassifying. One staff-entered batch note supplies the rationale for newly assigned choices; do not invent an academic justification. Preserve existing citations, assumptions and unreviewed status when moving the same identity. Unassigned remains unassigned, not Low or Unknown; Unknown is an explicit null proposal, not an invented equivalent or ALS rating.

Rows provide explicit **Move** and **Remove from this course** actions. These update the same local draft, not the catalog or applicant history. Remove the redundant Save row workflow and broad edit-button lock caused by an unfinished search. Notes & sources remain available in a quiet disclosure, including editable rationale where already supported. Reuse the established Input/Select-or-menu/Checkbox/Textarea/Label/Button components, normal form grouping,44px touch actions, dark-mode and validation/focus treatment; no new palette, layered cards or decorative motion.

Keep one course-level **Save draft**, expected version, payload-bound idempotency, conflict/access-loss recovery and current GF-21 authority. Picker/query/multiple selections/batch note survive view switches and scoped draft recovery; explicit Cancel discards only that pending picker. Changing reference availability or proposal ordering cannot redirect a retained selection or move to a different exact tuple. Multi-add applies locally all-or-nothing after validation; missing references are explicit and never silently skipped. Routine view/search/list edits do not execute models or issue additional source reads.

Implement in the owned CMI worktree; one integration owner owns SuccessorDraftWorkspace, authority/docs and publication. Preserve currentf5cb/5dd76e6c/20c59163 live source/data/Photo/MFA/genuine worker and concurrent XIAM work. Verify focused behavior and actual compiled desktop/mobile composition—not just0px overflow—then use a fresh exact current-generation publication window. No reset/reseed, catalog lifecycle change, new model operation or manuscript edit is implied.

### 23.19 Founder live recovery and immediate integration — 2026-11-06

The founder explicitly requests restoring the nonworking public site and integrating the verified grouped manager, while protecting parallel deployment session `01a1abf2-f1c1-760a-85fa-61f2d9cb5152`. Its recorded target is disjoint OVH private staging, not a local Cloudflare cutover; do not alter that VM, source/data, lifecycle service or SSH forwards18882/18883.

The observed power-return failure is runtime networking, not CMI data: app's pinned private224.5 conflicts with the running OMR endpoint. Recovery may replace only the stopped app with identical image/source/assets/environment/storage/security/resources, private224.9 and unchangedegress208.4; never stop/remap OMR, PG or the genuine worker or reset/reseed/migrate data. Preserve the initial acted plan as immutable history and bind later publication to a separately sealed, verified current-generation plan/state/handoff. Candidate and rollback must use the installed source baseline and recoveredapp9, not an older broken-address rollback.

Cloudflare1033 is a separate missing-connector failure. Restore only the original named local tunnel and its loopback18002 origin bridge, preserving existing credentials/DNS, meeting route18080 and404fallback. Forward the bridge to recoveredprivate224.9, matching the existing trusted-proxy boundary; do not weaken proxy trust or force redirects to hide an untrusted egress hop. Record normal HTTPS login, not merely `/up`200. Existing persistent process management is not a claim of reboot autostart.

Publish the exact two-JS/complete-assets successor only after fresh authority, independent exact-plan reviews and immediate preflight. Retain global locking, three-writer fences,307-table stopped equality before first start, current-data recovery/rollback, all seven backend pins, Photo aliases/history/accounts/MFA and model source/checkpoint protections. No provider/credential rotation, model execution, academic validation claim, public push or manuscript change follows from this recovery authority.

### 23.20 Approved end-to-end solidification — verified initial bachelor's references and shared education identity

#### Authority, problem and non-goals

Founder approved the three ASCII surfaces, bachelor's-only loading and, on2026-11-07, the verified550 title observations plus Other as the initial reference catalog without a national-completeness claim. This supersedes only the exhaustive-national initial-release requirement. This section and tasks§33/BENCH-42–46 refine linked ICAT§14; governance remains integration owner, not a second catalog owner. Preserve FR-001/002/004/037/085, BR-017/018/024/025, GF-08/10/20/21/22 and §23.15 precedence over obsolete real-use runtime gates.

Observed live gap: Apply has14 fixed SHS values and27 prior-course labels, but managed intake is off; the maintained catalog has37 strand/35 prior-course records with only1/0 active, respectively. Only1 of16 new-applicant records is linked;2 transferees are unlinked. Sources/defaults exist for13 target programs and156 profiles, but the starter relationship package has39 rows (two SHS and one prior-course row per target), not exhaustive choice coverage. Akiro22/AY26-00019 has valid sixPR/GWA92 but no education identity/snapshot and no STEM relationship in BPEd/BSIT; saved BPEd evaluation is unavailable/not_executed. These dated observations are evidence, not future hard-coded counts or permission to repair live data.

Non-goals: new benchmark/scoring engine, new mapping editor, new academic validation claims, changing existing bands/weights/targets/profile counts, default Low/zero, automatic CMI on reads, school accreditation or school FK, expanded import levels, national institution-offering/accreditation claims, fuzzy historical backfill, global resets or unrelated UI/runtime changes.

#### A. One released selectable source set

Reuse `education_catalog_entries` and `education_catalog_source_crosswalks`. The stable matching contract is institution + pathway + exact source namespace/key (or the existing explicit local-entry identity), not label/hash-of-label/acronym or target `Program.code`. Database IDs are resolved within each environment from the source crosswalk, not copied from live fixtures. Snapshot the selected ID/version/choice, official label/acronym, pathway category and source tuple on the attempt; preserve original submitted text separately from server-owned attribution. New listed text must agree with its permitted canonical display value; forged text/identity combinations reject rather than mislead.

Keep the14 current SHS choices through an explicit reviewed crosswalk in a planned `database/data/education-intake-choices.json` release manifest. The proposed source dispositions below are release-level mappings of the known fixed controls, not rules for silently matching old applicant text:

| Existing Apply value | Exact `application-suggestions.json#shs` source key |
|---|---|
| STEM | `legacy-strand-stem` |
| ABM | `legacy-strand-abm` |
| HUMSS | `legacy-strand-humss` |
| GAS | `legacy-strand-gas` |
| TVL-ICT | `legacy-tvl-sector-ict` |
| TVL-HE | `legacy-tvl-sector-he` |
| TVL-IA | `legacy-tvl-sector-ia` |
| TVL-AFA | `legacy-tvl-sector-afa` |
| SPORTS | `legacy-track-sports` |
| ARTS | `legacy-track-arts-design` |
| ACADEMIC | `current-sshs-academic` |
| TECHPRO | `current-sshs-techpro` |
| TVL | `legacy-track-tvl` |
| MARITIME | `legacy-pathway-maritime` |

Verify source semantics, collisions and current catalog edits before executing this manifest. Current STEM elective cluster, ICT specialization and Maritime Transport remain distinct retained references, not aliases of these choices. Adding a new selectable identity is explicit catalog lifecycle work with visible benchmark coverage impact, not implicit activation of all reference rows.

Previous courses expand beyond27 to the verified initial550 bachelor-title observations. Do not use the13 locally offered target programs as the previous-course list. Retain attributable CHED/HEIDA title/source keys, declared regional/date/edition limits, raw hashes, exclusions and distinct observations. This is not an exhaustive/current national register, recognized-program list or institution-offering claim. PSCED classification rows alone do not establish active bachelor's programs. Missing national completeness evidence limits future claims/expansion; it no longer blocks this explicitly approved initial scope and never permits invented titles, degree levels, status or fit.

The planned `database/data/ched-bachelor-programs.json` package contains only source-verified bachelor's qualifications. Keep general titles, distinct majors and historical/renamed qualifications distinct unless an explicit sourced equivalence disposition supports a common selectable identity; preserve all source observations. Existing curated/supplement records and staff-authored entries are reconciled by exact keys and reviewed crosswalks, never a label-only merge. Associate/diploma/postgraduate records are retained for history but not added/activated by this load. Other/not listed accommodates unresolved or out-of-scope prior qualifications without silently converting them into bachelor's records.

#### B. Course details, classification and bounded selection

Extend existing catalog storage additively with qualification level and discipline code/name plus attributable classification provenance; do not overload SHS `classification=current|legacy` with academic fields. Reuse existing source/date/version metadata; retain imported classification facts and separately attributed staff corrections. Missing discipline is explicitly Unclassified, not a guessed field. Qualification must be verified before inclusion in the bachelor-only package. A versioned rename/group edit does not change source identity or silently reinterpret old snapshots.

Admin Office previous-course Index keeps name/acronym search, discipline, qualification, selectable-status filters and stable sorting/pagination. Separate details/Edit contains official title, acronym, aliases, discipline, qualification, selectable status and a collapsed source/code/date section. Existing GF-21 catalog capability, institution fence, expected versions, payload-bound replay and audits remain authoritative; catalog maintenance grants no benchmark/case/model rights.

Extend `BenchmarkSuccessorEducationSourceQuery` and the existing picker with discipline/qualification/assignment filters and bounded server pagination. One Add action chooses the target alignment group; exact checkbox choices determine members. Show already-assigned state and explicit moves; one staff note applies to new assignments, preserve old rationale/provenance for unchanged tuples. Select this page never selects unseen pages; retained selections show their exact total and remain recoverable across filter changes. Final selected IDs are freshly resolved/validated atomically before local Apply/ordinary course Save. No group-wide inferred fit, background save, catalog activation, hidden across-page selection or second Save workflow.

Public prior-course lookup remains bounded: `/apply/education-options` returns active eligible bachelor references with server-resolved institution, safe category/filter/cursor validation and minimized nonpersonal fields. Do not serialize the entire reference corpus or thousands of school references into page props. Retain exact selected options across search/pagination/restoration. Small fixedSHS options may remain in initial props. Preserve deterministic school name/acronym/alias/initial search and free text; the intake switch must not erase school assistance or require a school ID. Mobile retains current styling, keyboard, focus and narrow-width behavior.

Approved ASCII interaction reference, amended to initial bachelor's-only loading. Course names, grouping labels and example alignment positions below illustrate layout only; they are not imported national coverage or founder-approved academic ratings. Final official classifications come from verified sources; local corrections remain attributed.

```text
ADMIN OFFICE > PREVIOUS COLLEGE COURSES                  [+ Create]

[Search title, acronym or source code.........................]
[Discipline: All v] [Level: Bachelor's v] [Selectable: Yes v]
[Sort: Course name v]

Course                                  Discipline      Actions
----------------------------------------------------------------
BS Information Technology               Computing       Details
BS Computer Science                     Computing       Details
Bachelor of Elementary Education        Education       Details
...
                                               [Previous] [Next]
```

```text
PREVIOUS COLLEGE COURSES > COURSE DETAILS / EDIT

Official title [Bachelor of Science in Information Technology....]
Acronym        [BSIT..........]
Discipline     [Computing                                     v]
Qualification  [Bachelor's degree                             v]
Aliases        [BS Information Technology.......................]
Selectable     [Yes v]

Source & classification details                                >
  Source reference / verified code / date / original classification

                                                 [Cancel] [Save]
```

```text
PROGRAM BENCHMARKS > BSIT > DEFINITIONS > EDUCATION FIT

[SHS strands / tracks]  [Previous college courses]

VERY STRONG ALIGNMENT
  BS Information Technology                       [Move v] [Remove]
  [+ Add courses]
STRONG ALIGNMENT
  BS Computer Science                             [Move v] [Remove]
  [+ Add courses]
MODERATE ALIGNMENT
  [+ Add courses]
LOW ALIGNMENT
  [+ Add courses]
UNKNOWN
  [+ Add courses]

Notes & sources                                                 >
                                                   [Save draft]
```

```text
ADD PREVIOUS COURSES TO: STRONG ALIGNMENT

[Search courses................................................]
[Discipline: Computing v] [Level: Bachelor's v]
[Assignment: All v]

[ ] Select this page
[x] BS Computer Science
[x] BS Information Systems
[ ] BS Computer Engineering
[ ] BS Information Technology          Already in Very strong

2 selected
Note for these new relationships [.............................]

                         [Cancel] [Add 2 to Strong alignment]
```

Discipline selection filters results; it never selects/rates the whole discipline. An already-assigned course appears when included by the chosen assignment filter, with its current group and explicit move confirmation. All-members batch actions, if later proposed, require a separate exact-target/count contract; they are not implied by Select this page. Mobile uses the same stacked filters and checkbox/member actions, not a new workflow.

#### C. One interactive intake/correction contract

Use `EducationCatalogIntake::resolve`, `EducationCatalogCorrectionIdentity` and existing Actions/FormRequests, not a parallel admission service. Public Apply, Registrar Create/walk-in, Registrar correction/accepted amendment, applicant pending edit and correction resubmit must persist the same listed-source snapshot. Close `PunchInAdmissionAttempt`'s omit-identity bypass and optional parallel free-text/identity controls for newly selected fixed values. Hydrate saved identity/snapshot on Edit; do not initialize an attributed record as null merely because the user reopened it.

New listed selections require current same-institution/category active ID/version/choice; server rechecks after stale page load. Transferee Other retains exact supplied text with no listed identity; ALS has no SHS/previous-course identity. Pathway changes cannot keep an incompatible old snapshot. Unchanged historical education facts remain grandfathered for unrelated corrections; catalog rename/deactivation does not erase their history or silently select a replacement. Accepted amendments retain their existing acceptance authority, reason, version and clearance/history restrictions. Preserve actual existing correction replay semantics; do not falsely claim identity-specific command receipts where none exist.

Applicant imports currently carry text and target-program codes, not source identity. Preserve their acceptance/defaults and mark unresolved education truthfully; no fuzzy linkage. Any optional identity-aware import fields/template extension require an explicit ingestion-owner handoff and dedicated compatibility acceptance, not a silent global behavior change. Audit and update all caller/fixture/seed paths affected by enabling intake. Keep reference seeds, reproducible developer demos and CMI profile proposals distinct; do not patch ordinary cases with hidden fictional flags or force-fill data to bypass the contract.

#### D. Complete accounted-for benchmark coverage

For each current target program/cycle, compare the exact released selectable sources with `education_relationship_proposals`. Coverage is13 × (14 + N) for the initial catalog, where N is the verified selected bachelor's identity count; recompute from actual active target/source manifests, never freeze27/35/597 as the new count. Coverage distinguishes exact nonnull relationship, explicit Unknown/null and Unassigned/missing; duplicates of an exact tuple reject.

Preserve every existing authored category, rationale, citations, assumption and revision. Complete supported missing starter proposals using the established research-informed editable/unreviewed policy and documented curricular rationale; review the exact proposed changes once per course/package, not once per applicant. Source membership, field grouping, name similarity, old priority/Holland labels and “not otherwise listed” cannot create a category. Unknown requires an explicit reasoned decision; blanket Unknown to pass coverage or blanket Low to force model readiness is unacceptable. Unsupported pairs remain visibly held and cannot be represented as CMI-supported. In particular the intended exact STEM→BPEd/BSIT relationships must be explicitly dispositioned and saved before Akiro's positive evaluation acceptance; this plan assigns neither a level nor academic validation.

Use the current grouped Education fit editor and `SaveBenchmarkSuccessorDraft`; preview/apply additive completion with expected source versions. Never reseed edited live drafts or alter numeric bands/weights/manual/custom/generated profile content. The existing12 + 3m generator and156 context rows do not multiply by reference count; exact identity resolves the existing categorical input. Inventory every approved initial-source/target pair, preserving Unknown and Unassigned. Genuine model calls remain bounded to representative supported cases.

#### E. Readiness, current applicability and recovery

`captureComparison()` and explicit `capture()` must share the actual prerequisites without invoking the predictor on reads. Extend the existing CMI GET response with server-authored blockers and current `execution.allowed`; distinguish missing selection, invalid/inapplicable snapshot, missing relationship, explicit Unknown, ALS, invalid/missing measure or unit, incomplete saved profile/target/full context, operator-disabled execution and genuine provider readiness failure. Do not report execution allowed solely because sources/switches exist. A message identifies the failed prerequisite and only an already-authorized correction/benchmark destination; no raw vectors/private sibling content is exposed.

Disable only a new unready evaluation, keeping independent comparisons and authorized recorded historical/pending command recovery available. Render precise current reasons and meaningful historic `synthetic_context_incomplete` feedback; never relabel an immutable old command as a fresh diagnosis. Catalog/evidence/source changes require a new explicit capture/command when appropriate; same-key pending/final replay reads the original result, never recaptures or reexecutes. Current applicability distinguishes selected-source, evidence, full-context and schema changes; historical results are not silently stamped current.

Preserve institution-first fresh authority and the capture→unlocked genuine inference→atomic fresh recheck/commit sequence. Identity/relationship/profile changes during inference conflict without publishing stale results. No tab/course/GET inference, weighted fallback, clipping, invented score, new academic-signoff/runtime real-use flag or applicant command access. A deterministic input identity/relationship lookup is not a promise that a neural CMI is an eligibility decision or empirically validated score.

#### F. Reviewed existing-record reconciliation

Prepare a read-only reconciliation report listing exact attempt/version/pathway/original text, present snapshot, candidate source provenance and ambiguity. Source crosswalks alone do not authorize joining old applicant text. An applicant or appropriately scoped Registrar explicitly confirms a selection, then the existing pending/correction/accepted-amendment Action saves it with ordinary reason/audit/version/state restrictions. A reviewed execution manifest can identify exact records/expected values but cannot bypass those Actions. Unsupported/ambiguous cases remain unresolved, not silently mapped.

Start acceptance with Akiro22/AY26-00019 and selected BPEd/BSIT; preserve all six scores/GWA and the unavailable original command. Correct attribution only after explicit reviewed choice, use deliberately saved course relationships and refresh readiness; a new explicit evaluation may then run. Do not copy fictional20's snapshot/result or alter assessment/issued-document/history evidence. Existing inactive/nonbachelor records stay readable; unrelated historical edits must not trigger blanket recapture or retrospective mandatory fields.

#### G. Implementation and release gates

Implement in the current dependency-complete integrated source, not the partial older main checkout or an obsolete frozen publication snapshot. One integration owner coordinates intake/catalog, benchmark, applicant/import, shared authority and publication seams; linked ICAT§14 remains the intake contract, not a competing implementation queue. Reconcile the approved catalog subset, metadata/migration, all affected caller/UI/test/seed code, ordinary correction and readiness first on a uniquely owned Compose/PostgreSQL target. Reference import and lifecycle changes remain separate explicit commands, with a dry-run/exact diff and rerun preserving all edited records.

Before a live intake switch: source package/crosswalk/classification verified; catalog authority/revocation fences proved; chosenSHS/bachelor entries intentionally activated; all intended supported relationships accounted for; public/Registrar/applicant identity channels coherent; unrelated imports/schools/result-sheet behavior preserved. Schema, selected source activation, course draft updates and record remediation need their own exact scoped data plan; no global env flip or shared seeder substitutes for cutover. Additive work that committed before interruption is identified by receipt and preserved/reconciled before reopening; do not assume all13 separate course Saves form one atomic transaction.

Proof must start with native public `/apply` HTTP submissions, not direct construction of `AdmissionIntakeData` with prefilled IDs. Exercise newSTEM, a listed bachelor transferee, Other/ALS holds, Registrar creation and permitted corrections, a reviewed Akiro-shaped existing case, stale/foreign/deactivated/colliding choices, changed source/evidence during inference and exact receipt replay. Run focused regression/PG concurrency and actual320/390/1440 native selection/detail/picker/Save/reopen journeys. In isolated software tests, adapters are explicitly labeled; final eligible ordinary-shaped flow uses the genuine provider and persists/reloads actual provenance, without a forced fictional marker, special email or alternate business path. Live Akiro inference/remediation requires its separately reviewed execution scope.

Release acceptance records the exact approved initial-reference scope and explicit exceptions, never national completeness from sample counts. Preserve older assets/data/credentials/MFA and refresh all Apply/Scheduling/CMI/TAM/Photo/OMR dependency pins before any future release. Recovery must not delete snapshots/revisions/receipts/history. Developer demos preserve linked paths and truthful missingness without shared resets. Current authority is private qualification only; publication, live activation/remediation and inference require later bounded owner authority.


### 23.21 Founder-approved private qualification continuation (2026-11-07)

The founder chose verified initial references and Finish qualification privately. Record the550-reference scope consistently in proposal/spec/tasks/checkpoints; no national offering/completeness claim is introduced.

Repair project type/lint failures on the integrated private source without weakening strict checking, removing diagnostic coverage, suppressing errors, introducing `any`/unsafe casts to hide mismatches, deleting meaningful behavior assertions or changing domain/privacy/authz/lease/source/physical gates. Align shared primitive optional props, real event/data interfaces, current consumer callsites and complete typed fixtures. Use a TypeScript-aware lint parser and deterministic keyed collections where required. Fix genuine runtime defects exposed by checking while preserving intended behavior; no unrelated redesign or new business feature.

Preserve the existing deterministic school acronym/initial-search contract during bounded lookup cutover. Search may rank references; it never attributes identity or academic fit automatically.

Investigate institutional scoring prerequisites against the owning source/rights contracts. The existing missing official profile/key/norm/rights evidence remains held until real authorized evidence is available; do not activate synthetic material, reinterpret historical opaque scores or manufacture six finals to close genuine proof.

Parent owns serialized checks and actual native smoke after integration. Qualification records full type/lint/build/test output and representative surfaces, not just a narrowed green subset. All work stays in `system/` and existing planning artifacts; no live mutation, deployment, worker/model/MFA changes or shared reset/reseed is authorized.


### 23.22 Priority reproducible reference/default seeding (founder2026-11-07)

Provide one explicit, guarded, reproducible seed workflow after the existing foundation prerequisites that loads the approved550 source references alongside TabFM/CMI defaults. Reuse the verified source-package/import and existing reference/default seed boundaries; do not bypass source hashes, exact target checks or fresh catalog/benchmark authority.

New catalog references start inactive. Activation remains a separate explicit authorized lifecycle command; seeding never changes the intake/processing switches, activates a Kit/model or silently promotes source observations into institutional offerings. Reruns preserve exact existing source identities, staff-edited title/aliases/classification/provenance/activation and authored benchmark revisions/numeric profiles/weights/rationale. Unsupported source–program tuples stay Unassigned; neither catalog membership, discipline, title similarity nor seeding creates Low/Unknown/any other rating.

Document executable seed/guard/activation commands, prerequisites, exact default counts and expected states/logins/routes in the existing HANDOFF. Prove first seed and edited rerun privately through consumer-visible persistence/coverage invariants. A fresh private smoke must not reset the retained demo or shared/public data.

### 23.23 Founder-locked capstone handoff — Kit not fit for OMR (2026-11-07)

The founder's immediate clarification is authoritative: **Level2 means the Test Kit is not fit for OMR.** It is a handoff description of OMR fitness, not a new persisted mode, an `external_final` selection, a `no_paper` declaration, a ban on automated arithmetic or a requirement to remove Test Setup computations.

Deliver the existing research-informed CMI/TabFM benchmark baseline as the starting content already prepared; do not invent additional academic ratings or expand research merely to fill every pair. Retain the approved550 initial references and Other, inactive first import, explicit authorized activation, staff-edit preservation and Unassigned unsupported course–program pairs. Seeded/researched content is not automatically reclassified as institution-validated or published.

The assessment handoff retains the existing Test Setup, six configured aptitude constructs and applicable raw/direct/derived formulas and conversions, together with supported manual entry/import. Preserve the actual declared operation, exact approved/versioned Setup and Kit/sitting/result identities and source/scale/completeness/finalization/release rules. A Kit not being OMR-fit must not block an otherwise eligible manual operation or force it into external-final entry. Conversely, the label does not waive a genuinely required norm, source reference or material-use restriction. `assessment-composition-and-session-independence` and its formula-scoring contract remain the assessment owners; no second scoring engine or speculative formula/norm is introduced.

Supplying or qualifying answer sheets, answer keys and questionnaires, OMR recognition/capture, physical OMR acceptance and automated OMR scoring are outside this capstone handoff package. Do not make OMR completion an acceptance prerequisite for the selected manual/computation journey. Preserve existing uploaded/recovered materials, source records and history; this is not deletion authority, a global feature-toggle change or permission to represent held paper as qualified.

Authorized recipient staff must be able to review and edit benchmark drafts and Test Setup definitions/computations through existing editors. Used/locked definitions and finalized results remain immutable; changes use the existing draft/successor, review and explicit activation mechanisms with audit/conflict controls. Reproducible seed reruns must not restore shipped defaults over staff changes. Do not expand PH/Dean benchmark authority into confidential Test Setup administration.

Acceptance is bounded to: recreate the documented initial state; inspect/save/reopen a benchmark edit and preserve it on seed repeat; inspect/save/reopen the six-aptitude Setup/computation definitions through permitted versioning; exercise an eligible manual-entry/import→actual configured computation/conversion→six complete typed aptitude results→ordinary selected-program CMI/reload journey, including unsupported/missing-input states. OMR qualification is not part of that journey. Record actual results and remaining manual-path blockers rather than marking prior unverified work complete. Current no-live-mutation/deployment boundary and unrelated security/privacy/recovery gates remain unchanged.

### 23.24 Final-freeze preparation — committed is not live (2026-11-07)

Freeze further benchmark content/research, model-algorithm, general UI and unrelated OMR expansion. Remaining work is the existing bounded capstone's reproducible seed/edit contract, actual non-OMR computation/CMI acceptance, blocker fixes and coordinated publication. Staff retain the existing post-handoff editing mechanisms; a scope freeze does not make their definitions immutable.

HANDOFF§21's read-only audit is a preparation observation, not a writer-fenced recovery or execution plan. It distinguishes the committed integration branch from the current live app/queue/maintenance, private proof from live activation, current six-metric raw Setup from the final-only Candidate and five-metric formula draft, and private-target-only seeding from a production recreation contract. Preserve actual synthetic/source labels and do not force institutional activation to make a demo appear genuine.

Do not invoke `FoundationalScoringSeeder` unchanged as an assessment-only handoff seed: it creates demo applicants and has benchmark publish/activate side effects. The handoff's production/recreation path needs its own approved exact target and assessment owner disposition, preserving staff edits, existing benchmark revisions/activation and an empty or explicitly approved operational-data boundary. Existing private target regex/environment/actor guards must not be bypassed; a guard refusal is not permission to fake target identity.

The release candidate must be reconciled against the actual current nested source mounts and asset closure, preserving newer XIAM, Apply, Scheduling, Photo/TAM, storage and credentials. The93-path comparison envelope and186-file private qualification cut are not wholesale overlay permissions. Refresh operator pins/recovery inputs for the real app/queue/maintenance and obtain the existing required exact publisher window before any live migration, import, lifecycle/flag change or deployment. No live Akiro correction or new academic relationship is inferred from this request.

Final freeze requires: an edit-preserving, activation-explicit handoff recreation recipe for the approved baseline; recipient editing/reopen proof; an otherwise eligible ordinary manual/import computation/conversion with all six exact typed results and an explicit genuine-provider CMI saved/reloaded; honest unsupported/missing/revoked states; current scoped regression disposition; and verified publication of the exact reviewed candidate/data scope with preserved prior history and recovery. OMR qualification is excluded. A cold worker health response is recorded precisely, not treated as proof of permanent failure or authority for a model/worker change. Do not mark final or close the owner issue until these gates are evidenced.

### 23.25 Explicit production-bound handoff defaults and six-computation draft (2026-11-07)

Founder authorizes execution of§37's closure. `system/app/Foundation/Support/HandoffSeedTarget.php` supplies a separate explicit production-capable PostgreSQL mode, not a weakened private prefix or spoofed local environment. Requested mode requires `NEXIAM_HANDOFF_SEED_ENABLED=1`, exact database/host/port/user/configured and resolved connection pins, actual write-PDO database/user identity, empty environment/configured/resolved URL, no read/write overrides, console execution, sole matching institution and `preserve-edits-inactive-unpublished` confirmation. Ordinary private guards remain unchanged without a request; malformed/partial requests refuse before writes. Existing stage opt-ins, source SHA and fresh per-operation actors remain mandatory.

`SixAptitudeComputationDefaultsSeeder.php` reuses the existing four direct count/two raw-sum definitions and construct bindings without calling the old scoring/demo/benchmark seeders. Its own opt-in/assessment actor and fresh assessment-catalog/active-staff institution checks are required. A fresh target gets only truthful synthetic draft provenance, six editable computations, formal item scopes and a preparing Kit, with no norm tables, keys, approval, immutable Kit version or activation. Existing instrument or Kit families cause preservation, not adoption/repair/overwrite. The initial `no_paper` declaration is inherited from that existing starting definition, not inferred from the Level2 label. Missing operational norms/approval remain actual domain state.

`CapstoneHandoffDefaultsSeeder.php` preflights both catalog/benchmark and assessment stages before either writes, then runs the canonical stages without an outer transaction around CMI successor commands. Per-stage atomicity and receipts permit safe repeat after interruption; staff drafts/successors, published/used history, activation, accounts, grants, applications and runtime flags are not reset. Foundation/schema/authorized actors are existing prerequisites, never rerun automatically on an edited target.

Private qualification must exercise production mode on a PostgreSQL database name outside old private prefixes, stale/configured/writer identity and actor refusals, initial inactive550/Unassigned policy, no seeder applicant/benchmark-publication side effects, fresh six-draft visibility/edit/reopen/repeat and existing-version preservation. Existing SQLite suites remain valid. Actual manual workflow proof must preserve selected sitting/norm/result identity, derived values, all six typed outputs, ordinary preparation before score visibility, explicit genuine CMI provenance, stored reload and unsupported-course/no-implicit-prediction behavior. Synthetic software norm evidence is labelled as such and is not institutional scientific approval.




### 23.26 Packet-bound three-role publication and interrupted recovery

The founder's exact packet05d0fbe2 coordination authorization permits preparing the source2be307ee/build444e772c cut only under BENCH-50's existing live gates. `system/bin/publish-cmi-capstone-release.py` implements prepare/check/activate/resume/recover/status for that fixed packet, production project/database and a separate explicitly isolated rehearsal namespace. Source/build/recipe/operator/target/network identities, full opaque environment and non-code bindings remain sealed; only the source projection and approved+actual predecessor asset inventory are staged. Full resolved candidate/rollback semantics and per-role runtime fingerprints are checked. Nested old CODE mounts are replaced, not left shadowing the new parent, while storage/TAM/other bindings remain unchanged.

The existing continuous maintenance loop does not respect Laravel down mode and its ordinary stop was observed137 in an owned rehearsal. Do not repeat/waive that uncertainty live. The bounded drain requires separate owner acceptance for this new use of the existing restore fail-stop marker: journal a token, stage/fsync it and atomically publish without replacing a foreign marker, await natural guarded exit, stop the restartable idle loop, remove only the owned marker, retain the HTTP fence. Maintenance is staged stopped until controlled reopening; recognized, parsed queue commands cannot use force/expansion/extra shell work.

Durable per-role create intents survive simultaneous missing-role/app recovery; owner-only unique atomic journals and pair-checkpoint intents tolerate interruption. Marker reconciliation works without running apps and tolerates unlink-before-state-save. Recovery makes only a known, identity-verified, still-fenced app available, captures/reuses the proper current recovery baseline and retains all data/import versions. A possibly crossed reopen boundary forces a fresh fenced baseline so newer legitimate writes are not rejected or restored away. Candidate and per-role rollback builds retain both asset generations with the appropriate manifest. No automatic PostgreSQL/TAM restoration or deletion is part of source/assets recovery.

Production activation additionally refuses without genuine current producer/custody/TAM-pause/marker-drain acceptance and a plan-bound reviewed live paired-recovery receipt. A private fixture acknowledgment never supplies those facts. A pending shared-journal record is separate from old XIAM/CMI windows; source-only preparation/preflight is not an all-writer or custody integrity proof.


### 23.27 Founder-approved education identity/alignment closure

Founder approved the concrete six-step plan after the read-only Akiro investigation: inventory exact selectable-source coverage across13 programs, apply only missing existing source-qualified default proposals, close the current public/staff/correction identity producer mismatch, correct confirmed Akiro22 through the existing authorized amendment workflow, qualify privately, then commit/publish the bounded correction and complete HANDOFF. This is not permission to rate unsupported550-reference pairs, change scientific claims, reset data, rewrite receipts or run new live inference automatically.

The verified live discrepancy is distinct from catalog membership: legacy STEM is active but Akiro has only raw `strand=STEM`, with no listed choice/ID/version/snapshot; public managed intake is off. Existing saved BPEd/BSIT revision3 drafts omit STEM although current `UnreviewedCmiDefaults` explicitly proposes Moderate/Strong respectively. Preserve the bootstrap seeder's edited-draft refusal. Use `BenchmarkEducationProposalCompletion` and `CompleteBenchmarkEducationRelationships`/ordinary successor Save through a separate explicit target-bound preview/apply workflow, retaining existing authored/Unknown rows and all numeric/profile/lifecycle/history content. Repeats and partial resumes must not append redundant revisions.

Intake qualification must determine and close the actual released producer path rather than merely prove the already-managed branch. Newly selected listed values require exact approved source identity and current institution/category/activation/version; historical/imported raw text remains unresolved until explicit correction. Catalog imports remain inactive. Any necessary catalog lifecycle/flag cut must be separately listed and deliberately executed after its exact preview and ordinary authority checks, not hidden in seeds or inferred from the550 count. Do not expose all37 strand references or confuse strengthened STEM with legacy STEM. Unsupported relationships remain Unassigned, including source-distinct same-name observations without an authored relationship.

The existing publication safeguards remain mandatory: qualify the current source and data diff on an isolated target, retain assets/credentials/MFA/TAM/Photo/assessment/model/history, obtain a fresh exact current window and paired recoverable checkpoint, and prove the deployed normal surface. Akiro's six aptitude results/GWA, documents, lifecycle and original unavailable command remain unchanged; current readiness is separate. HANDOFF must distinguish exercised private proof, actual live changes, explicit lifecycle state and outstanding prerequisites for a laterVPS.


#### Read-concurrency qualification blocker

Actual parallel authenticated comparison GETs for Akiro BPEd/BSIT reproduced200/500: the second waited on `institutions` while the first held the ordinary exclusive staff fence longer than the existing250ms lock timeout. The same serial read returned200. Preserve the timeout and GF-21 decisions; do not add retries, suppress exceptions, weaken revocation or serialize read-only projections unnecessarily. Add a shared read fence with the same institution→ordered users→profiles ordering and shared case locks only for comparison and recorded-result reads. Existing mutations, command capture/recheck and mutation callbacks retain exclusive fences. PostgreSQL proof must hold one actual HTTP read, complete an independent read with no inference, show a genuine authority revoker blocked until the protected read releases, and retain the existing stale-source/evidence/revocation command tests. Re-run the original parallel browser scenario before publication.


#### Source, ordinary data maintenance and final intake switch

Use one packet-bound publication window. Prepare against the exact reviewed source/version preimages, without claiming inactive catalog rows are selectable. Under the actual writer fence and current paired recovery checkpoint, execute only the reviewed aliases/activation, two missing default proposals and confirmed Akiro attribution through existing fresh-authority/versioned/idempotent domain Actions. These are explicit data commands, never seeder activation or a private database restore. Resume the existing guarded source/environment cut only after the exact564 final active IDs/versions qualify; public intake remains fenced until acceptance. Mutation callbacks stay ordinary and old scores/receipts survive. No second release framework, reused closed window or automatic live inference is introduced.

The measured served bundle is554,078,050bytes/22,005files and is unchanged by this backend-only correction. Preserve all old/new URLs while avoiding four byte-identical asset allocations per window: copy verified predecessor/build bytes into each new owned candidate once, then share only that new generation's immutable chunks among its rollback inventories. Each role's root manifest remains an independent copy. Never hardlink the sealed Photo/predecessor trees or mutate a linked candidate manifest; verify final trees and retain the2GiB/10kinode reserve.


### 23.28 Release Day CMI comparison and explicit preparation (2026-11-08)

This approved cut adds current-offering CMI comparison and explicit CMI preparation to the existing Release Day session workflow. It is advisory only. It cannot gate printing, result release, consultation decisions, admission, program selection, quota, or enrollment. Do not add a scoring engine, course ratings, generic workflow framework, or assessment/OMR changes.
The existing human action is independent: `ApplicantAdmissionSupport.svelte` renders “Record Decision” only in an authorized, ready Guidance case and disables it when `support.readiness.result_ready` is false; the mobile dock uses the same readiness. `AttemptResultReadiness` derives that value from the individual exam assignment, finalized result evidence, and current prepared result document—not CMI. CMI `Unavailable` MUST NOT hide or disable the action when these existing Guidance and individual-result conditions pass. A Program Head may view authorized CMI but does not gain Guidance decision authority.


#### One authorized current-offering status projection

Use one server-side course-status/freshness projection from both the existing applicant CMI comparison and the session preparation page. Resolve the current institution/cycle's actual active, admission-offered programs under current GF-21 case and benchmark-view authorization; do not use applicant preferences as the denominator, hardcode a count, infer from catalog membership, or expose an unauthorized course. Reuse the existing `CmiContextBuilder` exact identity, education relationship, measure/unit, profile, selected source revision, and full benchmark-context checks. Unsupported, Unknown, Other, ALS, absent, ambiguous, or incomplete required context is `unavailable`, never unfinished, zero, or Low.

Readiness is independent of provider health. Report provider/configuration availability separately; provider downtime does not remove an otherwise eligible pair or stale a matching saved result. A successful result is `current` only when it is finite and in range, from the genuine TabPFN regression contract, and its evidence snapshot, exact education identity, selected source revision, full-context digest, schema/target/model contract all match the current projection. Test-adapter, malformed, non-finite, or wrong-contract values are not current.

Keep current comparable successful results separate from historical, unevaluated, unavailable, pending, failed, and uncertain states. Sort scores descending only inside the same exact comparable cohort; break ties by course code and stable course ID. Do not rank missing or historical results as low. A newer failed/unavailable attempt must not hide an earlier still-current successful result. Historical receipts remain attributed to their original actor; an authorized coworker may see an authorized matching current result/status without acquiring that command's key, actor, or execution ownership.

#### Explicit, inference-free comparison surface

The existing course comparison presents five current offered programs and an explicit Explore more disclosure. Selecting a program continues through `createCmiConsultation` and the existing `CmiComparisonPanel`; the compact scan/disclosure interaction from the earlier `TabFmResultView.svelte` is visual precedent only. Do not restore ranking, cutoff, quota, or pairwise snapshot scoring. GET/open/expand/select/switch/poll/refresh requests may read saved comparisons and receipts but MUST NOT call a provider or enqueue work. Only an explicit Evaluate action or a separately confirmed preparation request can begin execution.

#### Session roster and exact pair confirmation

Add “CMI preparation” to the existing Release Day session row overflow menu. It opens one session-scoped preparation page: active assigned students are paginated 25 per page; each student can expand to the current offered-course status rows and existing result states. Only explicitly selected visible, currently eligible student/course pairs can be reviewed. Show the exact server-revalidated pairs in a confirmation preview; reject over-50, duplicate, stale-context, foreign-institution, unauthorized, non-offered, or no-longer-assigned selections atomically. Selection is per pair; never add a hidden cross-page select-all.

#### Durable pair claims and immutable command receipts

Add one CMI pair-work table with a database unique key over institution, admission attempt, offered program, and pinned context identity. Store the original execution actor, exact session/assignment membership, pinned source/context identity, stable CMI command key, durable claim token and expiry, and safe work state. Use one shared claim Action from both individual `EvaluateCmiCommand` and session preparation so a fresh command key cannot bypass an active pair claim. A current matching success is skipped; historical results remain visible. Authorized coworkers may join the work status/result projection, but may not rebind the actor or replay another actor's `Operation`.

The worker must reauthorize the original actor, exact live session membership/assignment, current offered program, and pinned context immediately before invoking the existing `EvaluateCmiCommand`. Pass/enforce the pinned identity inside the command's fresh capture fence so a changed context cannot be silently recaptured or evaluated. Persist claims and queue dispatch intent transactionally, dispatch only after commit, and reconcile an already committed `Operation` receipt after interrupted acknowledgment without another prediction. A stale/revoked/removed assignment cannot execute. An uncertain execution is terminal for automatic processing; display `Uncertain` and require a separate reviewed attempt.

#### Default-on dedicated worker and bounded execution budget

Founder operational amendment (2026-11-08): include `cmi-preparation-worker` in normal Compose without an opt-in profile, with one replica/consumer. App and dedicated worker resolve `CMI_PREPARATION_ENABLED` consistently to true unless explicitly overridden false. Keep the shared/default worker unchanged. Require job timeout 210 seconds, worker timeout 240 seconds, provider timeout 120 seconds, CMI command deadline 180 seconds and queue visibility 300 seconds; refuse incompatible settings. App and dedicated-worker execution budgets must agree. Provider failure or incompatible budget does not rewrite saved result applicability or eligibility. The founder now authorizes complete source/assets/additive-pair-work migration publication to `nexiam.dxtechph.online` through the existing guarded release process, reusing authorized genuine runtime/model settings and preserving data/credentials/results/unrelated services/root master. No bulk inference or reset. Existing historical private qualification limits remain recorded; this operational cut uses only required safety checks and minimal public/worker health smoke. CI/CD integration must use an actual deployment workflow; the legacy quality-only workflow is not deployment authority.

#### Acceptance and recovery

Use real isolated PostgreSQL races for batch-versus-individual and two-staff duplicate claims; prove stale/revoked/removed assignment rejection, post-commit interruption, receipt reconciliation without a second prediction, and uncertain no-auto-retry. Exercise desktop and mobile compiled UI in isolated Compose. GET, poll, expansion, selection, switching, and refresh must produce zero inference calls; confirmation must enqueue exactly the explicit reviewed pair count. Perform one explicitly bounded genuine model execution on isolated synthetic data only. Update this existing change's tasks, master checkpoint, and HANDOFF with actual committed/private/deployed status, developer-ready credentials, recreation steps, starting state, and URLs. Do not alter live data, active catalog, Akiro's record, or existing CMI receipts.

#### Routes and server-owned response identity

The applicant-support projection is `GET /consultation/applicants/{attempt}/cmi/courses` (`admission-support.cmi.courses`) and returns current authorized offerings with eligibility, independent provider/execution status, result state, current finite score only when applicable, comparison/evaluation URLs, and a pinned context digest for eligible work. Its status values are `current`, `historical`, `unevaluated`, `unavailable`, `pending`, `failed`, and `uncertain`; it does not expose another actor's operation key.

The row action opens `GET /consultation/sessions/{session}/cmi-preparation` (`consultation.sessions.cmi-preparation.show`). It returns one session and only its active assignments, with 25 students per page and the shared per-student course projection. Include fresh `can_prepare_cmi` visibility in the existing row data; the page still reauthorizes every request.

`POST /consultation/sessions/{session}/cmi-preparation/preview` (`…preview`) accepts only explicit `{attempt_id, program_id, context_digest}` pairs and returns the exact server-revalidated pair list/count plus a token bound to actor, session, scope, and those pinned identities. `POST /consultation/sessions/{session}/cmi-preparation/prepare` (`…prepare`) requires the same exact list/token and rechecks it atomically before any claim. A changed offer, assignment, authority, or context rejects the whole confirmation. Page refresh/poll uses the read route only; no status GET dispatches work.

#### Application modules and validated write seams

`CmiCourseStatusProjection` is the shared query invoked by `CmiController::courses` and `CmiPreparationController`; it owns offered-program scoping, per-pair readiness/currentness, and safe result-state projection. `CmiPreparationController` remains a thin route adapter for the page and JSON actions. `CmiPreparationPreviewRequest` and `PrepareCmiPairsRequest` validate only the explicit pair list/token shape; `PreviewCmiPreparationPairs` and `PrepareCmiPairs` actions reauthorize and recheck every pair. `PrepareCmiPairs` calls the single `ClaimCmiPairWork` Action and dispatches `CmiPreparationJob` after commit.

The existing `CmiRequest` accepts `context_digest` as a pin, not as applicant/model input, and an optional `reviewed_new_attempt` intent. `EvaluateCmiCommand` compares the pin with its server capture inside the fresh transaction fence before creating/replaying a receipt or calling the predictor. The worker passes the same pin and original actor; all caller routes use this command path.

#### Explicit reviewed attempt after uncertainty

The course-status DTO exposes `review_retry_allowed` only to the original execution actor while that actor retains current authority. For an `uncertain` pair, a new attempt requires an explicit reviewed confirmation carrying `reviewed_new_attempt: true` in both preview and confirmation; that intent is bound into the preview token and exact context identity. The individual Evaluate request uses the same explicit intent. A new command key alone MUST NOT clear uncertainty or claim the pair. A coworker may continue to read status/result but cannot authorize or own the retry. The old `Operation` remains attributed and unchanged; the reviewed attempt receives a new command key only after fresh authority/context checks.

#### Legacy disposition, actor scope, and UI states

The legacy crosswalk classifies consultation decisions as `REWRITE` and notes no legacy active-session monitor; it does not specify a legacy CMI-preparation surface. Preserve the existing greenfield Release Day sessions Index, `EntityRowActions` overflow, roster page, and named `admission-support.show` layout. Add only the CMI-preparation row action and its scoped page. Preserve the existing `CmiComparisonPanel` details and explicit Evaluate command; the earlier `TabFmResultView` is greenfield visual precedent only, not a legacy score-ranking contract. Do not copy recommendation ranking/cutoff/quota behavior.

Trace: FR-085/D-093 and BR-024/025 keep model output advisory; GF-21 owns fresh actor/case/course authorization; GF-22 owns the page states and accessible modal/list/poll interactions. The legacy runtime source tree is absent from this integrated worktree, so this cut claims no newly inspected legacy behavior beyond the controlled `docs/legacy-reference/` dispositions.

### 23.29 Evidence-bounded CMI education mappings and clean-scaffold path

Audit the current source-pair universe from the 13 offered programs, the exact 14-entry SHS manifest, and the 550-record HEIDA bachelor-title package: `13 × (14 + 550) = 7,332`. Keep the new-applicant and transferee pathways separate and preserve every source namespace/key. Only the following 14 exact SHS pairs currently have source-backed, editable proposals:

| Target | Pathway | Exact source namespace/key and SHS identity | Unreviewed tier | Cited source/context |
| --- | --- | --- | --- | --- |
| BSEd | new | `application-suggestions.json#shs` / `legacy-strand-gas` (GAS) | Moderate (`less`) | [DepEd K–12 Academic Track](https://www.deped.gov.ph/k-to-12/about/k-to-12-basic-education-curriculum/academic-track/) |
| BSEd-Eng | new | `application-suggestions.json#shs` / `legacy-strand-humss` (HUMSS) | Strong (`good`) | [DepEd K–12 Academic Track](https://www.deped.gov.ph/k-to-12/about/k-to-12-basic-education-curriculum/academic-track/) |
| BSEd-Math | new | `application-suggestions.json#shs` / `legacy-strand-stem` (STEM) | Very strong (`highly`) | [DepEd K–12 Academic Track](https://www.deped.gov.ph/k-to-12/about/k-to-12-basic-education-curriculum/academic-track/) |
| BEEd | new | `application-suggestions.json#shs` / `legacy-strand-gas` (GAS) | Moderate (`less`) | [DepEd K–12 Academic Track](https://www.deped.gov.ph/k-to-12/about/k-to-12-basic-education-curriculum/academic-track/) |
| BPEd | new | `application-suggestions.json#shs` / `legacy-track-sports` (SPORTS) | Very strong (`highly`) | [DepEd MisOr Senior High School reference](https://www.depedmisor.com/senior-high-school.html) |
| BPEd | new | `application-suggestions.json#shs` / `legacy-strand-stem` (STEM) | Moderate (`less`) | [DepEd K–12 Academic Track](https://www.deped.gov.ph/k-to-12/about/k-to-12-basic-education-curriculum/academic-track/); [CHED CMO 80, s. 2017](https://legacy.ched.gov.ph/wp-content/uploads/2017/11/CMO-No.-80-s.-2017.pdf) |
| BSBA | new | `application-suggestions.json#shs` / `legacy-strand-abm` (ABM) | Very strong (`highly`) | [DepEd K–12 Academic Track](https://www.deped.gov.ph/k-to-12/about/k-to-12-basic-education-curriculum/academic-track/) |
| BSEntrep | new | `application-suggestions.json#shs` / `legacy-strand-abm` (ABM) | Strong (`good`) | [DepEd K–12 Academic Track](https://www.deped.gov.ph/k-to-12/about/k-to-12-basic-education-curriculum/academic-track/) |
| BPA | new | `application-suggestions.json#shs` / `legacy-strand-humss` (HUMSS) | Very strong (`highly`) | [DepEd K–12 Academic Track](https://www.deped.gov.ph/k-to-12/about/k-to-12-basic-education-curriculum/academic-track/) |
| BSIT | new | `application-suggestions.json#shs` / `legacy-strand-stem` (STEM) | Strong (`good`) | [DepEd K–12 Academic Track](https://www.deped.gov.ph/k-to-12/about/k-to-12-basic-education-curriculum/academic-track/); [CHED CMO 25, s. 2015](https://legacy.ched.gov.ph/wp-content/uploads/2017/10/CMO-no.-25-s.-2015.pdf) |
| BSMath | new | `application-suggestions.json#shs` / `legacy-strand-stem` (STEM) | Very strong (`highly`) | [DepEd K–12 Academic Track](https://www.deped.gov.ph/k-to-12/about/k-to-12-basic-education-curriculum/academic-track/) |
| BA-EL | new | `application-suggestions.json#shs` / `legacy-strand-humss` (HUMSS) | Strong (`good`) | [DepEd K–12 Academic Track](https://www.deped.gov.ph/k-to-12/about/k-to-12-basic-education-curriculum/academic-track/) |
| BA-Psych | new | `application-suggestions.json#shs` / `legacy-strand-humss` (HUMSS) | Very strong (`highly`) | [DepEd K–12 Academic Track](https://www.deped.gov.ph/k-to-12/about/k-to-12-basic-education-curriculum/academic-track/) |
| BASS | new | `application-suggestions.json#shs` / `legacy-strand-humss` (HUMSS) | Very strong (`highly`) | [DepEd K–12 Academic Track](https://www.deped.gov.ph/k-to-12/about/k-to-12-basic-education-curriculum/academic-track/) |

These are editable `unreviewed` contextual proposals only; the category, rationale, and source citations stay on each exact row in `UnreviewedCmiDefaults`. They do not establish subject completion, individual attainment, eligibility, or admission outcomes. Within this source universe, 14 of 182 SHS pairs are mapped and 168 remain Unassigned. All 7,150 HEIDA-program pairs remain Unassigned: the package contains observed bachelor titles, not prior-program curricula, academic-year detail, current offerings, or discipline evidence. Exact-title matches alone do not support an alignment tier; do not fill these gaps with Low, Unknown, or automatic name matching. Total: 14 mapped, 7,318 Unassigned.

The six former null transferee proposals were reviewed separately under `application-suggestions.json#programs`: retain BPEd → `program-elementary-education` as Moderate (`less`) with the existing CHEDRO XI, CMO 74, and CMO 80 citations; leave BSEntrep → `program-entrepreneurship`, BPA → `program-business-administration`, BA-EL → `program-secondary-education`, BA-Psych → `program-business-administration`, and BASS → `program-secondary-education` Unassigned. These legacy suggestion identities are outside the 14 + 550 active source-pair counts. Same-title BSEntrep/BPA HEIDA observations remain Unassigned because the existing research package does not establish a reliable curricular relationship.

Other existing proposal rows use legacy/current-cluster SHS keys outside the approved 14-entry intake manifest. Preserve those exact identities separately; they are not part of this 7,332-pair inventory and are not merged with the HEIDA namespace.

The clean-scaffold path remains the existing guarded `CapstoneHandoffDefaultsSeeder` → `EducationCatalogCmiDefaultsSeeder` → `CmiBenchmarkDefaultsSeeder`; it consumes `UnreviewedCmiDefaults` through the ordinary editable Save boundary. Do not add a second seeder or put CMI defaults into broad/default `DatabaseSeeder` reset lists. This audit does not execute a seed, reset, inference, live write, or deployment.

### 23.30 Complete provisional CMI education mappings (2026-11-09)

This founder amendment supersedes §23.29's 14-mapped/7,318-Unassigned count and its conclusion that same-title BSEntrep/BPA HEIDA observations remain Unassigned. It does not change the exact 13 offered targets, 14-entry SHS manifest, 550 exact HEIDA observations, pathway separation, or source namespace/key identity.

`system/database/data/cmi-education-alignment-reviews.json` stores a provisional proposal for each target/SHS identity and each target/distinct HEIDA title. `UnreviewedCmiDefaults` validates those entries against the source packages, expands every title review over each exact HEIDA observation without merging same-title region/source keys, and emits 564 source pairs per offered target. The resulting 7,332 rows have separate new-applicant/transferee pathways, rationale, citations, basis label, missing-evidence caveat, and `unreviewed` status. The existing `CmiBenchmarkDefaultsSeeder` and guarded `CapstoneHandoffDefaultsSeeder` → `EducationCatalogCmiDefaultsSeeder` → `CmiBenchmarkDefaultsSeeder` path remain unchanged; the new JSON is review data, not another seeder.

The editable overlap rubric is:

| Stored category | Display tier | Meaning in this provisional map |
| --- | --- | --- |
| `highly` | Very strong | Direct or multiple core-domain overlaps are plausible from the identified pathway/domain; not course equivalence. |
| `good` | Strong | Several meaningful adjacent curricular areas are plausible; not completion or transfer credit. |
| `less` | Moderate | One material shared area or broad pathway context is plausible; partial only. |
| `not` | Low | Limited identifiable shared academic foundations; never an unknown marker or penalty. |
| `null` | Unassigned | Reserved for a reviewed pair with no defensible relationship; not used solely because direct source-curriculum citations are unavailable. |

Each rationale labels its basis as **cited curriculum**, **general domain knowledge**, or **provisional inference**. HEIDA source-program curricula, academic year, detailed learning outcomes, and learner transcripts are absent; title-based HEIDA proposals are therefore provisional and include that limitation. Low means limited plausible curricular overlap, not “no data,” missing identity, or a negative admission signal. No pair asserts course completion, credit/equivalence, individual fit, eligibility, or admission.

The exact inventory contains 4,505 Low, 2,267 Moderate, 415 Strong, 145 Very strong, and zero Unassigned pairs; totals reconcile to 7,332. The six formerly null `application-suggestions.json#programs` identities were separately reviewed and assigned without merging them into HEIDA: BPEd → elementary education Moderate, BSEntrep → entrepreneurship Strong, BPA → business administration Moderate, BA-EL → secondary education Moderate, BA-Psych → business administration Moderate, and BASS → secondary education Moderate. They remain outside the exact 7,332-pair count. The 14 out-of-manifest legacy/current-cluster rows also remain distinct.

This changes clean-scaffold defaults only. No seed/reset, live applicant change, inference, or deployment is authorized here. Current saved drafts and live applicant CMI availability do not change. Client visibility requires both a later guarded source release and a separately authorized fresh setup through the existing clean-scaffold seed path.
