# Support domain use-case audit

## 1. Scope, contracts, and inspected evidence

This inventory covers the 37 assigned `SUP` HTTP route entries from the captured runtime route denominator, including `R0537`, the recovery route added during reconciliation: case-support projections, admission-support setup and governance, catalogs, quotas, and scoped Registrar quota grants. Route count is not a use-case count and does not prove coverage of all code, branches, inputs, static public files, or conditional production-only routes. It is a source audit, not proof of runtime behavior or completeness beyond the captured route denominator.

Authority:

- `docs/greenfield-foundation/decisions/D-087-shared-setup-and-program-quota.md:7-46,58-62` is verified founder authority: shared setup catalog rights; Program Head program-scoped quota writes; Guidance/Test Administrator quota writes with auditable PH-visible history; routine Registrar quota writes denied absent explicit later grant; aptitude setup remains TA-only. D-087 does not define the later scoped governance collaboration contract.
- Current planning authority for PH/Dean program-scoped governance, exact-revision benchmark workflow, separated case and governance discussions, narrow Registrar read/discussion grants, note publication, and quota lock/replay prerequisites is `openspec/changes/dean-program-head-tabfm-governance/design.md:42-58,60-104,106-126,184-213` and its `specs/` deltas. It is a planning contract, not evidence that all requirements have shipped or passed.
- `openspec/changes/admission-support-engine-tabular-adapter/design.md:1-36` establishes advisory output only, no automated pool/selection mutation, TabFM provider modes, and YuKee standby slot.
- Case-support adapter and scope evidence inspected: `system/app/Http/Controllers/Admission/AdmissionSupportController.php:49-115,118-213,215-252,254-307`; `GovernanceAuthorizer.php:12-108`; quota projection/write: `ProgramQuotaController.php:31-185,188-213`, `UpsertProgramQuota.php:16-97`; support setup/studio projection: `AdmissionSupportSetupController.php:26-100`, `AdmissionSupportSetupDashboardQuery.php:44-139,142-427`.
- Benchmark and recovery adapters/final owners inspected: `ProgramGovernanceController.php:114-235,304-335,386-441`; `RecoverBenchmarkDraftRequest.php:8-35`; `ImportBenchmarkSetRequest.php:9-110`; `ActivateBenchmarkSetRequest.php:7-36`; `SandboxPreviewRequest.php:10-89`; benchmark Actions `RecoverHistoricalProgramBenchmarkDraft.php:22-189`, `SaveProgramBenchmarkDraft.php:21-132`, `RebaseProgramBenchmarkDraft.php:20-131`, `RestoreProgramBenchmarkDraftRevision.php:20-76`, `PublishProgramBenchmarkSet.php:22-164`, `ActivateAdmissionBenchmarkSet.php:18-138`, `ImportAdmissionBenchmarkSet.php:24-183`; preview Query `ProgramBenchmarkPreviewQuery.php:25-205`.
- Governance and note final owners inspected: `ProgramGovernanceDiscussionQuery.php:16-271`; discussion Actions `OpenProgramGovernanceDiscussion.php:32-129`, `SendProgramGovernanceMessage.php:18-101`, `SetProgramGovernanceDiscussionState.php:17-90`, `MarkProgramGovernanceDiscussionRead.php:18-121`; note Actions and shared authority `ProgramAdvisingNoteCommandSupport.php:18-117`, `SaveProgramAdvisingNote.php:13-75`, `CopyProgramAdvisingNoteToCycle.php:13-85`, `PublishProgramAdvisingNoteRevision.php:15-83`, `RestoreProgramAdvisingNoteRevision.php:13-51`, `RetractProgramAdvisingNote.php:15-91`, `RecordProgramAdvisingNoteUse.php:28-206`.
- Catalog requests/controllers inspected: `DepartmentController.php:24-145`, `ProgramController.php:19-85`, `StoreDepartmentRequest.php:9-33`, `UpdateDepartmentRequest.php:7-25`, `StoreProgramRequest.php:9-33`, `UpdateProgramRequest.php:7-25`. Registrar grant adapter and Action: `RegistrarQuotaGovernanceGrantController.php:16-58`, `ManageRegistrarQuotaGovernanceGrant.php:20-259`.
- Quota reservation/preflight evidence: `QuotaReservation.php:11-17,24-39,47-49,55-79,87-112,121-147`, `EnrollmentStampingEvaluator.php:12-86`. Selection, transfer, cancel, pool, follow-up and final-stamp writer methods were found but not exhaustively inspected. Governance design `:114-118` still explicitly blocks claims of compatible all-writer lock ordering and race-safe quota edits.

Remaining source boundaries include protected applicant query internals and case-thread message write Actions, `ProgramAdvisingNoteQuery`, `ProgramHeadApplicantQueries`, historical recovery helper internals not fully opened, benchmark rebase and publication specialized recovery tail, dashboard `deanComparison` helper, some listed Actions/Queries outside the inspected ranges, provider implementations and Python worker, full demo-seeder body, legacy controllers/pages, and every reservation/selection writer lock path. Findings are limited to inspected source/contract evidence. No test, build, lint, format, live provider, or runtime was executed.

## 2. Use-case cards

### UC-SUP-001: View applicant admission-support workspace

- **Actor / scope:** Guidance staff with fresh consultation decision or selection-management capability and active matching institution/cycle; or a Program Head currently assigned to a program with a qualifying protected-record relationship. A generic authenticated user is not enough. PH sees that program's scoped protected record and only its relevant case threads. Guidance sees the full support projection. Registrar is not a consumer of this shared workspace.
- **Trigger / preconditions:** Open `admission-support.show` for an attempt. Attempt/cycle/institution and live duty/scope must qualify. The UI projection-open audit is part of entry.
- **Normal:** Controller reloads principal, selects Guidance or assigned PH route, records audited projection open, and renders the same applicant support workspace with role-bounded props. Guidance-only analysis and active programs are not sent to PH; PH protected record and program context are not sent to Guidance as an equivalent field. Advising notes are conditional on relationship/tier, current cycle and note-view capability. The controller projects `internal_ph_guidance` case threads and paginated messages after filtering each thread by PH program (when relevant) and current read authorization; it is a read projection, not the general governance discussion or message-send owner.
- **Branches:** Ineligible visitors receive denied page/403 for JSON; missing qualifications yield no PH program; no active cycle or eligible published note gives empty notes; audit failure behavior and exact UI states were not verified here. R0057 is a narrower Guidance-only JSON support projection and returns 403 otherwise. Stale/revoked relationships are expected to be rechecked by current source authorization paths; end-to-end payload filtering remains an explicit test/runtime evidence gap for this audit.
- **Before/after and authority:** Read only; no applicant outcome, model advice, pool, selection, quota, enrollment, or note state changes. The projection-open audit is attributable. Final record authority remains the owning application/consultation Actions, not this display.
- **Handoff / evidence:** Governance of notes to UC-SUP-004; applicant case-message semantics to communications domain and admission case-thread Actions. Source: `AdmissionSupportController.php:49-115,118-213,215-252,254-307`; current authority: D-080/D-092 via governance design `:58,99`; tests `ScopedApplicantProjectionTest.php`, `CaseThreadAuthorizationTest.php`, and `AdmissionSupportWorkflowTest.php` were located but assertions not read, so assertion coverage is UNVERIFIED.

### UC-SUP-002: Inspect setup readiness and admission engine workspaces

- **Actor / scope:** Setup readiness route is capability-gated as `guidance.assessment.catalog`. TabFM studio is authenticated, with decisions made by `GovernanceAuthorizer` at actual query/action boundaries. YuKee studio route is also catalog-capability gated. Role-helper names alone are not an authorization rule.
- **Trigger / normal:** Staff view setup hub, TabFM authoring workspace, or YuKee workspace; backend projects current cycle, catalogs, active benchmark identity, and authorized governance capabilities. An absent cycle/set/draft is an empty state, not evidence of engine readiness.
- **Engine state distinction:** TabFM in-process or sidecar inference is an available implementation mode, not proof that a genuine Transformer service was exercised. Master checkpoint dated 2026-09-30 records TabFM compatibility engine shipped, and YuKee/K-Means formally on standby pending verified `.joblib` package. Admission engine tests or fallback do not prove the TabPFN model is live. Standby must remain explicitly standby, not projected as ready. Manual human consultation remains usable without inference.
- **Branches / state:** No cycle, no authorized program, no active benchmark, provider unavailable/fallback, or YuKee artifact absent must not be converted to successful model output. Exact page states and studio query internals were not fully inspected; identify as dependency gap.
- **Authority:** Setup dashboards and models supply projections only. No model result is a human decision or admission mutation.
- **Evidence:** `AdmissionSupportSetupController.php:24-76`; `openspec/changes/admission-support-engine-tabular-adapter/design.md:1-36`; `docs/GREENFIELD-MASTER-REFERENCE.md:7`; `openspec/changes/dean-program-head-tabfm-governance/design.md:16-18,120-126`. Exact inspected tests: `AdmissionSupportSetupTest.php:21-45` confirms capability-denied/authorized dashboard response and projected fields; `:47-91` confirms authorized scoped TabFM studio and YuKee standby workspace. No runtime/provider execution was observed.

### UC-SUP-003: Draft, recover, rebase, publish, review, activate or preview benchmark

- **Actor / scope:** PH and explicitly current owning Dean may edit assigned/owned program benchmark drafts only; Guidance performs separate publication and activation/runtime-sensitive work. Program and academic cycle must be same institution, current and authorized. No Registrar, applicant, or ungranted-staff inference. Exact capability decisions belong to fresh `GovernanceAuthorizer` and Actions.
- **Trigger / steps:** Authorized editor saves exact five-tier canonical content with expected version, reason and stable key; stale versions conflict. Explicit restore/recovery/rebase append history rather than erasing prior revisions. The recovery route is restricted to expected version 0, a recognized historical active set, exact current source-snapshot digest and authorized program in that source; it snapshots source/activation provenance and appends a mapped draft without claiming historical content was verified. Existing draft content is not overwritten. Guidance publishes a full immutable set pinned to exact program revision manifest and content/schema digest, then separately reviews and activates a published set against expected current activation/digest. Studio preview uses an authorized active set or explicit saved draft revision and returns advisory result with source/revision/backend provenance. Existing Setup import delegates to `ImportAdmissionBenchmarkSet` with human context and reports a published set, which is distinct from reviewed-manifest publication.
- **Branches:** Invalid tier/features/institution/cycle or payload returns invalid; stale version, changed base/schema/digest or changed activation is conflict; permission revocation denies even direct Action/replay; no result/provider unavailable/fallback is explicit, not a fabricated score. Preview cannot publish, activate, persist applicant state, or update selection/pool. Late/stale response UI cancellation behavior is designed but not independently inspected in this audit.
- **State / transaction / final owner:** Draft revision and history are authoritative only for benchmark configuration; publication and activation are distinct separately authorized state changes. Domain Actions own commits, expected-version/idempotency behavior and audit; controller `respond` exposes success/denied/invalid/conflict. Inference output is advisory only. D-087 aptitude catalog rights and current OpenSpec Guidance gating are not superseded by PH/Dean draft collaboration.
- **Evidence:** `ProgramGovernanceController.php:114-235,304-335,386-441`; recovery request/action `RecoverBenchmarkDraftRequest.php:8-35`, `RecoverHistoricalProgramBenchmarkDraft.php:22-189`; import adapter/action `AdmissionSupportSetupController.php:78-101`, `ImportAdmissionBenchmarkSet.php:24-183`; planning contract `dean-program-head-tabfm-governance/design.md:60-87,120-126,223-250`; engine baseline `admission-support-engine-tabular-adapter/design.md:1-36`. `BenchmarkGovernanceTest.php:52-79,80-101,102-150,151-193,194-264` asserts stable draft replay/immutability, invalid anchors/restore append, direct denial, exact activation and publication manifests. `AdmissionSupportSetupTest.php:92-126,128-172` asserts import returns published five-tier content and activation supersedes prior. `BenchmarkHistoricalRecoveryTest.php:147-214` asserts known historical active set is unusable, exact old-tier mapping, append-only recovery, replay, unchanged source and revoked access; `:216-259` asserts incomplete recovery preview/publication denial and changed source fails closed; `:261-366` asserts full exact successor publication and separate activation. `TabFmGovernancePreviewTest.php:80-209,210-270` asserts fake-backed preview provenance, no writes and stale/mismatched-source denials. Tests are source assertions only, not executed.

### UC-SUP-004: Maintain and use program advising notes

- **Actor / scope:** Assigned PH/current Dean within program and cycle may author draft subject to current capability and ownership. Guidance controls publication/retraction. Note view is distinct from edit/publish. Applicant-case projection requires qualifying relationship and only current published note; staff case use receipt is recorded against exact revision.
- **Trigger / steps:** Save draft, copy exact historical source revision into an allowed target cycle, restore exact prior revision, publish/retract exact version, or record use for the eligible case. Mutations use expected version, reason, stable idempotency key; a copy to existing target appends revision, not overwrite. A note is advice, never automatic clearance, bridging, quota reservation, admission decision or applicant instruction until human action.
- **Branches:** Invalid source/program/cycle context, closed historical target, stale version, revoked permissions and invalid case relationship reject. No published note or no qualifying support relationship yields empty projection. Retraction changes future display only; prior consultation receipt pins its revision. `RecordProgramAdvisingNoteUse` rechecks active identity/institution/cycle, note scope, view capability, current publication and protected PH tier; its stable receipt records exact published revision and does not create a consultation decision.
- **Evidence:** controller `ProgramGovernanceController.php:237-297`, case projection `AdmissionSupportController.php:118-176`; final Actions and shared guards `ProgramAdvisingNoteCommandSupport.php:18-117`, `SaveProgramAdvisingNote.php:13-75`, `CopyProgramAdvisingNoteToCycle.php:13-85`, `PublishProgramAdvisingNoteRevision.php:15-83`, `RestoreProgramAdvisingNoteRevision.php:13-51`, `RetractProgramAdvisingNote.php:15-91`, `RecordProgramAdvisingNoteUse.php:28-206`; contract `dean-program-head-tabfm-governance/design.md:106-113`. Exact inspected tests `ProgramAdvisingNotesTest.php:75-122` append/restore/version replay; `:123-161` exact publication and retraction receipts; `:261-325` protected-case gate, exact pinned idempotent use without changing consultation decision; `:327-380` Guidance eligibility, use receipt replay after retraction. `ScopedApplicantProjectionTest` was identified but its assertions were not inspected. Tests were not run.

### UC-SUP-005: Conduct scoped program governance discussions

- **Actor / scope:** Current authorized participant according to topic-specific read/send/manage capability and active institution/program/cycle. PH/Dean only within current ownership, Guidance within authorized institution/cycle. Registrar access, if issued, is read/history and quota-topic discussion only. Governance discussion storage is distinct from applicant-bound private case thread. Do not treat a message saying “approved” as an authoritative state transition.
- **Trigger / normal:** Open thread with topic and optional exact same-scope revision/quota receipt reference; paginate history; send message; mark read through a message; change thread open/read-only/closed state. Open/read/send/state are topic/resource-scoped by final Actions/Queries, except the source-observed read-marker authorization gap below. Governance messages never substitute for benchmark, quota or applicant business Actions.
- **Branches / state:** Wrong topic/reference/scope, closed thread sends, revoked send/read permissions, malformed or stale request deny/invalid/conflict. Read markers and paginated history do not change quota/benchmark/note/decision. No fake applicant is introduced for governance; no automatic copy from case messages. The read-marker Action does not call the injected `GovernanceAuthorizer` despite defining topic read capabilities, so do not claim current read-capability enforcement there.
- **Evidence:** controller `ProgramGovernanceController.php:55-111,299-384,386-441`; Actions `OpenProgramGovernanceDiscussion.php:32-129`, `SendProgramGovernanceMessage.php:18-101`, `SetProgramGovernanceDiscussionState.php:17-90`, `MarkProgramGovernanceDiscussionRead.php:18-121`; Query `ProgramGovernanceDiscussionQuery.php:16-271`; design `:89-104`. Tests inspected: `ProgramGovernanceDiscussionTest.php:76-157` attributed paged messages, open/closed read vs send, current auth; `:159-190` actor-specific monotonic marker and foreign-message denial but not revoked read-capability; `:192-279` forged context and audit rollback; `:280-394` same-scope references and no authoritative mutation; `:395-502` closed-cycle read/write boundaries, current assignment and replay denial, receipt scope. `RegistrarQuotaGovernanceGrantTest.php:44-133` covers exact narrow grant and immediate revoke. Tests were not run.

### UC-SUP-006: Inspect and change program quota; issue narrowly scoped Registrar grant

- **Actor / scope:** D-087: PH writes assigned-program quota; Guidance/Test Administrator can write institution/program-scoped quota and provide PH-visible notice/history. Routine Registrar mutation is denied. Current OpenSpec allows a Registrar-issued scoped quota read/history and quota-topic discussion grant only, not quota mutation, benchmark/advising access, or case threads. This is explicit capability/assignment/grant scope, not a role ceiling and not a general Registrar widening.
- **Normal:** Quota page derives authorized cycle/program subset, shows configured slots, an occupied/committed count, remaining and over-capacity, history and permitted discussions. Quota write creates/updates cycle+program capacity, appends from/to/actor/notice history and audit event in a transaction. Separately, admission selection Actions reserve a hold against capacity; transfer attempts target reservation before terminalizing the old selection; an authorized terminal selection releases the hold; final paper-confirmed enrollment records the final-program stamp and quota variance.
- **Quota states and branches:** Configured slots are the capacity limit; a non-terminal selection is a hold, while active enrollment stamps and reservations contribute to capacity accounting. `EnrollmentStampingEvaluator` preflights acceptance, completed exam, released result, consultation advice, available program quota and absence of active enrollment stamp before `enrolling`; it does not itself commit the enrollment stamp. At capacity, the reservation guard rejects a new hold; transfer must preserve the existing hold on failure. Lowering capacity below existing occupancy preserves records and reports over-capacity; it does not evict. Cancellation/release and final enrollment are separate authorized Actions. The helper documents attempt-root then ascending quota-row locking, but current governance planning requires a compatible lock protocol across all writers, so this is not proof quota edits are race-safe. Current `UpsertProgramQuota` has transaction/history/audit but no expected-version/idempotency/version contract required by the governance plan.
- **Registrar grant:** Setup authority issues/revokes capability grant scoped to recipient + institution/program/cycle, reason/version/idempotency; stale version or inactive/mismatched grant is rejected. Scope changes/revocation remove future read/send rights while retained capability persistence is not itself effective without active grant. No routine capacity write is implied.
- **Evidence:** `ProgramQuotaController.php:31-185,188-213`; `UpsertProgramQuota.php:16-97`; `ManageRegistrarQuotaGovernanceGrant.php:20-27,59-118,152-241`; `QuotaReservation.php:11-17,24-39,47-49,55-79,87-112,121-147`; `EnrollmentStampingEvaluator.php:12-86`; D-087 `:25-46`; governance design `:46-58,89-104,114-118`. `RegistrarQuotaGovernanceGrantTest.php:44-133` asserts exact scoped read/quota discussion grants, denied extra authority, stale/changed-payload behavior, immediate revocation and replay; `:135-173` asserts issuer/recipient active/institution restrictions. Quota mutation-specific test assertions were not inspected.

### UC-SUP-007: Maintain department/program catalogs

- **Actor / scope:** Institutional shared catalog setup follows D-087 shared setup capability for programs. Department controller methods call the shared setup capability helper, and ProgramController's list/create/update also require shared setup. This does not establish all FormRequest foreign-ID validation. Do not equate department membership with Dean ownership.
- **Normal:** List current catalog, create, edit, and explicitly activate/deactivate departments. Programs preserve normalized department foreign key rather than a free-form department label. Catalog changes affect future scope lookup; a currently assigned Dean owner must be an explicit current assignment for an active department matching institution. Existing legacy list/create/edit interaction shape is default preserved where present; legacy files were not located in this audit.
- **Branches:** Invalid, inactive, foreign-institution or stale catalog references reject according to request/action; exact details unverified. Department activation/reassignment and Dean replacement/deactivation must immediately affect downstream authorization per governance contract.
- **Evidence:** `DepartmentController.php:24-145`; `ProgramController.php:19-85`; D-087 `:9-23,58-62`; governance design `:42-58,186-190`; tests `DepartmentSetupTest.php` and `GovernanceOwnershipTest.php:13-118,120-197` (explicit Dean replacement/deactivation, active staff, inactive/cross-institution program, historical read versus closed-cycle write, and fresh-grant revocation asserted); legacy UI files remain uninspected.

## 3. Route coverage (37/37 assigned entries)

Every route ID is represented exactly once in `support.json`.

| Route IDs | Use case | Operation summary |
|---|---|---|
| R0055, R0057 | UC-SUP-001 | Applicant support page; Guidance-only support JSON |
| R0224, R0245, R0246 | UC-SUP-002 | Setup hub, scoped TabFM studio, YuKee standby workspace |
| R0226, R0228, R0234-R0237, R0244 | UC-SUP-003 | Activate/publish, draft save/rebase/restore/history, preview |
| R0227 | UC-SUP-003 | Existing Setup import publishes a set, distinct from reviewed-revision publication |
| R0537 | UC-SUP-003 | Explicit known-historical recovery creates a mapped draft only |
| R0225, R0229-R0233 | UC-SUP-004 | Use note, copy/save/publish/restore/retract |
| R0238-R0243 | UC-SUP-005 | Open/history/send/read/state/show discussions/governance |
| R0268-R0271 | UC-SUP-007 | Departments list/create/update/toggle |
| R0411-R0413 | UC-SUP-007 | Programs list/create/update |
| R0414-R0415 | UC-SUP-006 | Quota list and mutation |
| R0416-R0417 | UC-SUP-006 | Registrar quota grant issue/revoke |

R0537 was added during parent route reconciliation and maps to UC-SUP-003. Every assigned route ID has one row in `support.json`; per-route status distinguishes completed source traces from remaining query boundaries. No routes were silently excluded.

## 4. Non-HTTP entrypoints

| Entry | Relation | Limits |
|---|---|---|
| `system/database/seeders/AdmissionBenchmarkSeeder.php:14-19,162-188` | Seeder supplies hard-coded 11-program benchmark profiles through trusted-seed import and activates the resulting cycle set. | Data profile bodies and institutional provenance were not verified. Never present seeded values as verified calibration. No seeding executed. |
| `system/database/seeders/AdmissionSupportDemoSeeder.php:45-57` | Demo seeder class is identified as admission-support demo data. | Full seeder body was not inspected and it was not executed; demo data does not prove model readiness. |
| `system/app/Testing/Seeders/Stages/SeedSetupStage.php:36-49`, `SeedProgramStage.php:44-53`, `SeedEnrollmentStage.php:47-56` | Stage fixture loops activate selected programs and create/update cycle-scoped 10-slot quotas. | Test/developer fixture only; no execution. |
| `system/app/Admission/Support/QuotaReservation.php:11-17,24-39,87-112,121-147` plus selection/transfer/cancel/pool/follow-up/enrollment Action callsites | Reservation helper locks attempt root before program-sorted quota rows, checks capacity and snapshots variance; the Actions are distinct non-HTTP business command callers. | Callsite search found relevant writers but every method/lock path was not read. Governance design requires compatible all-writer lock order; no race-safety conclusion. |
| `openspec/changes/admission-support-engine-tabular-adapter/design.md:7-17,27-36` | Contract names the TabPFN sidecar worker as model evaluation entrypoint. | `system/docker/inference/tabpfn_worker.py` and caller were not source-inspected or invoked; no live TabPFN proof and YuKee remains standby. |
| Support scheduled command/callback | No support-specific scheduled command or callback was identified in targeted searches. | Search scope does not establish absence. No mutation/worker was run. |

## 5. Cross-domain handoffs and open contracts

| From | To | Condition and handoff | Evidence / gap |
|---|---|---|---|
| UC-SUP-001 | communications | Applicant-bound case thread operations/messages retain applicant relationship, current program scope and protected-record rules. | Current governance design `:89-104` distinguishes storage domains; legacy controller path not found under `legacy_codebase/application/app/Http/Controllers/`, and greenfield case-message request/action chain not completely inspected. Communications audit owns message delivery semantics. |
| UC-SUP-003 | consultation / admission support | Preview output is advisory; case projection may show inference only when result-ready and active benchmark exists; a human still owns pool/selection/follow-up decision. | Engine design `:1-36`; no automated selection mutation. Live backend/provenance remains unverified. |
| UC-SUP-004 | consultation / enrollment | Published note may be shown only to qualifying current case/program relationship; recording use pins revision. It does not satisfy clearance or enroll. | Governance design `:106-113`; exact underlying Action guards not fully inspected. |
| UC-SUP-006 | admission selection and enrollment | Selection holds cycle+program quota; transfer/cancel/terminal decision changes reservation; Registrar verifies actual paperwork and stamps final enrollment, returning provisional hold and recording variance. | `QuotaReservation.php` and listed Actions; canonical compatible lock order for quota edit versus all reservation writers is unresolved and blocks claims of race-safe changes. |
| UC-SUP-006 | operations / Registrar | Registrar can be granted quota-only read/history and quota-topic discussion access, exactly scoped; no routine quota write, benchmark access, advising notes, or applicant-private thread follows. | Governance design `:51-56,89-104`; per-request direct-query/action/replay denial proof remains incomplete. |
| UC-SUP-007 | identity / governance | Program department linkage, explicit Dean ownership assignment, active status and institution consistency determine scoped governance; department membership alone is not ownership. | Governance design `:42-58`; legacy catalog behavior and actual implementation current ownership constraints need further tests/source trace. |

## 6. Activity diagrams

### Benchmark authoring to publication and activation

```mermaid
flowchart TD
  subgraph PH[Program Head or currently owning Dean]
    A([Open scoped Setup studio]) --> B{Current explicit program scope and capability?}
    B -- no --> X[Denied; no draft disclosure]
    B -- yes --> C[Read authorized program and cycle context]
    C --> D[Save exact five-tier draft revision with expected version, reason, idempotency key]
    D --> E{Version/schema/base current?}
    E -- no --> F[Conflict; preserve prior revision and unsaved input]
    E -- yes --> G[Append immutable draft revision]
    G --> H[Optional read-only preview of saved draft]
    H --> I[Return advisory output and source/backend provenance]
  end
  subgraph Guidance[Authorized Guidance reviewer]
    G --> J[Review exact program revisions and full-set manifest]
    J --> K{Content, cycle, schema and digest valid?}
    K -- no --> Y[Invalid or conflict; no publication]
    K -- yes --> L[Publish immutable version with exact manifest and digest]
    L --> M[Review published set and expected current activation]
    M --> N{Exact set/current activation match?}
    N -- no --> Z[Conflict; active identity unchanged]
    N -- yes --> O[Append activation sequence]
  end
  O --> Q([End: new activation; applicant decisions remain human-owned])
  X --> R([End: denied])
  F --> S([End: stale revision])
  I --> T([End: advisory only])
  Y --> U([End: not published])
  Z --> V([End: not activated])
```

Edges derive from `ProgramGovernanceController.php:114-235` and governance design `:60-87,120-126`. Actor eligibility and Action-level authorization are delegated to cited fresh-authority Actions; no implied “PH approval” is a publication requirement.

### Quota configuration, reservation and enrollment handoff

```mermaid
flowchart TD
  subgraph Setup[Authorized PH or Guidance setup actor]
    A([Open quota page for cycle]) --> B{Program and cycle authorized?}
    B -- no --> X[No quota data or denied]
    B -- yes --> C[Inspect capacity, occupied commitments, remaining, over-capacity and history]
    C --> D[Submit scoped capacity change and optional PH-visible notice]
    D --> E{Authorized and capacity input valid?}
    E -- no --> F[Denied or invalid]
    E -- yes --> G[Record quota and from/to history plus audit]
    G --> H{Existing holds/commitments exceed new capacity?}
    H -- yes --> I[Preserve existing records; report over-capacity]
    H -- no --> J[Report current availability]
  end
  subgraph Applicant[Applicant / admission selection Actions]
    K([Human-authorized program selection or transfer]) --> L{Current quota capacity guard passes?}
    L -- no --> M[Reject; existing selection and hold remain]
    L -- yes --> N[Create target reservation; transfer releases old only atomically]
    N --> O{Enrollment preflight passes?}
    O -- no --> P[Remain in current state; do not stamp enrolling]
    O -- yes --> Q[Authorized Action stamps enrolling]
    Q --> R{Selection cancelled or terminalized before final enrollment?}
    R -- yes --> S[Authorized terminal action releases reservation]
    R -- no --> T[Continue to paper verification]
  end
  subgraph Registrar[Registrar enrollment handoff]
    T --> U{Paper truth and final program verified?}
    U -- no --> V[No enrolled stamp]
    U -- yes --> W[Stamp final program; terminalize provisional selection and snapshot quota variance]
  end
  J --> K
  I --> K
  W --> ENROLL_END([End: final enrollment truth recorded])
  S --> Y([End: reservation released])
  P --> Z([End: preflight failed; no enrolling stamp])
  M --> AA([End: target capacity unavailable])
  F --> AB([End: no quota change])
  V --> AC([End: not enrolled])
```

Configuration/source: `ProgramQuotaController.php:31-109`, `UpsertProgramQuota.php:27-79`, `EnrollmentStampingEvaluator.php:12-86`; reservation and finalization hooks: `QuotaReservation.php:11-17,24-39,47-49,55-79,87-112,121-147` and `StampAttemptEnrolled.php` (writer callsites found, full transition not independently reviewed). Hold, enrollment preflight, and paper-confirmed final enrollment are separate states. Quota writer lock-order and absent-root serialization remains explicitly unresolved by governance design `:114-118`; diagram shows distinct existing handoff stages but does not certify concurrency safety.

## 7. Manual disposition

 - **Ready to explain with caveat:** D-087 quota authority and shared program catalog boundary; TabFM/admission support as advisory, not decision; separate benchmark edit/publish/activate states; configured quota versus held reservation versus final enrollment commitment.
 - **Explain with caveat / not readiness-certified:** TabFM output and model backend readiness; YuKee formal standby pending verified artifact; current PH/Dean scoped governance implementation has test source but no runtime proof in this audit.
 - **Operator-only pending complete authorization review:** quota mutation uses a role-helper-dependent scope branch and lacks expected-version replay contract; current governance plan requires role-independent scoped authority and all-writer quota-lock alignment. Scoped Registrar grant issue/revoke has source and test assertion evidence but no runtime execution.
- **Blocked for claims of race-safe quota mutation:** OpenSpec expressly requires compatible lock ordering across every quota/reservation/selection writer first.
 
The assignment is bounded to the captured local runtime routes. Static public assets and conditional production-only route registrations were not audited here; route coverage is not system-wide parity. No scheduled support job/CLI was identified in targeted searches, which does not establish absence.
- **Explicit gap:** This inventory is not evidence that every branch, legacy layout, current assertion, worker, schedule, or full implementation dependency was exhaustively reviewed. No tests or runtime were executed.
