> SUPERSEDED PLANNING, 2026-10-07: Use [`admission-clearance-boundary-and-workflow-cohesion`](../admission-clearance-boundary-and-workflow-cohesion/design.md). The external-enrollment boundary changed after this review. Keep the historical analysis; do not implement its enrolling/enrolled endpoint or lock rules.

## Context

This is the final planning package requested on 2026-10-07. No application code, migration, seed, test or workflow mutation is part of this planning assignment. Prior read-only investigation observed the printing page TypeError, false dashboard backlog (16 shown versus 2 unfinished grading sessions), finalized demo rows with no eligible conduct records, contradictory applicant schedule/consultation prompts, and enrolled applicants labeled merely eligible. Current source is shared and changing; re-establish affected evidence once before implementation, not by rerunning user-reported failures to doubt them.

Physical requirements already belong to `App\Models\Foundation\IntakeRequirement`. The catalog is not a per-applicant verification ledger. Institutional ground truth §2 and §5 requires physical inspection and complete mandatory requirements before official release and enrollment stamping. The founder now specifies per-student review/recording at any pre-enrollment point and no ordinary writes after final enrollment. `enrolling` and final `enrolled` are distinct: checklist correction remains possible during `enrolling`, without changing frozen acceptance/results/advice/selection or the provisional stamp.

## Goals / Non-Goals

**Goals:** One truthful per-applicant status checker; one reused physical checklist; authorized late receipt/correction before final enrollment; server-enforced document gates; correct applicant scheduling expectations; explicit current-document/issuance and enrollment facts; bounded resolution/handoff of every material audit finding.

**Non-Goals:** A new student-records/SIS module; QMS; duplicate requirements catalog; file-upload archive; automatic document waivers; universal override; arbitrary backdating; screen-only F2F approval; Word files automatically becoming official results; new AI tools; confidential score/table disclosure to Registrar; reimplementation of the ongoing typed assessment recovery.

## Decisions

### 1. Scope and founder decision record

- The checklist is per `AdmissionAttempt`, linked to durable applicant identity and its institution/cycle/practice provenance. A later attempt does not inherit Verified merely because an earlier attempt did.
- Application `accepted` is not physical clearance. Keep the existing acceptance semantics and exam-eligibility rule for this cut. Outstanding document evidence remains visible; no synthetic `conditionally_accepted` enum.
- Completion of mandatory physical items gates new official issuance and both enrolling/enrolled stamps. This implements institutional ground truth and the existing verification spec, not a new discretion-based bypass.
- A current final `enrolled` stamp makes checklist mutation unavailable at HTTP and Action boundaries. Authorized read/history remains available. Reversing enrollment does not automatically unfreeze the checklist; post-enrollment reopening needs a separate approved repair policy.
- “Anytime” means authorized pre-enrollment recording within attempt/institution/cycle scope, not unrestricted cross-institution, archived/dismissed/retired-practice writes. Do not apply a blanket global active-cycle requirement to historical pre-enrollment work; verify the command-specific scope.

### 2. One owner per work item

This named change owns checklist persistence, its stage gates, status-projection consistency and the bounded confirmed defect repairs below. It is not authority to change unrelated owners. Before each cut, record its precise prospective amendment in the matching contract/crosswalk; do not blanket-mark old changes complete.

| Work | Matching existing authority | Disposition here |
|---|---|---|
| Catalog → per-attempt verification/release gate | `setup-spaces-and-intake-requirements`; ground truth §2/5 | Extend its catalog contract with ledger, snapshot and stage-consumer behavior; catalog CRUD remains Setup-owned |
| Applicant scheduling/status | `2026-08-15-applicant-portal-interface`, exam/consultation scheduling contracts | Fix projections and availability/action parity; no new reservation policy |
| Printing crash, current document/print/issuance facts | `result-sheet-printing`, `consultation-delivery-print-and-online-cohesion` | Bounded repair and checklist consumption; preserve medium/path/channel separation |
| Registrar display and existing stamping controls | D-091 and archived admission-model contract | Reuse existing stamp adapters with full paper contract and scope; no new enrollment authority |
| Backlog/fixed chart values | `restore-legacy-dashboards-and-reports` | Use observed aggregates or explicit Unavailable; no invented business metric |
| Typed assessment progress/result/print consumers | `versioned-test-instruments-and-scoring` R2/R10/R11 | Required dependent delivery by that owner, then integrate acceptance here; do not duplicate its implementation or advance its external gates |
| Published reassignment/reconsideration/past reservation | exam-session-publication/monitoring/cohort contracts | Confirm source behavior and authority, then repair exact invariants under this bounded cut; preserve historical data and approved timing exceptions |
| External/manual official preparation, screen-only F2F, retrospective conduct | No complete approved contract | Decision-required recovery work, not implementation tasks disguised as bug fixes |

`action-core-authority-realignment` coordinates inventory only. `public-content-source-and-navigation-cohesion` does not own operational booking or Registrar mutation.

### 3. Requirement snapshots, ledger and history

Proposed additive storage in existing Admission namespace:

- `admission_attempt_requirement_sets`: attempt FK, institution/cycle, revision, canonical applicant track, catalog-content fingerprint, reason, actor and recorded time. Unique `(attempt_id, revision)`. A requirement set is frozen content, not a second configurable catalog.
- `admission_attempt_requirement_items`: requirement-set FK, existing catalog requirement FK, frozen code/label/kind/mandatory/track/order, current verification revision pointer. Unique `(set_id, requirement_id)`. Catalog deletions remain restricted; disabled records remain historical.
- `admission_attempt_requirement_verifications`: item FK, monotonically allocated revision, outcome `verified|deficient|missing`, public-facing deficiency text, internal reason, physical custody/reference note where supplied, verifying actor, `recorded_at`, optional evidenced `observed_on`, predecessor and payload-bound command receipt. Unique `(item_id, revision)`. Prior observations are never overwritten/deleted.
- `admission_attempt_requirement_command_receipts`: actor, attempt, operation, idempotency key, payload digest and result IDs/revision. Reuse existing `CommandIdempotency` conventions rather than inventing a competing key algorithm. Exact transactional receipt layout must match actual helper behavior.

Before any observation, the item has no verification row and is projected as **No verification recorded**; unknown is not an inspection outcome. Unknown, missing and deficient mandatory items all prevent clearance. Optional items do not. Uploaded/digital grade data is not physical verification. No fabricated certificate issuer/date fields, compulsory attachments or bulk “verify all” without reviewing actual items.

Snapshot the applicable active `all + mapped track` catalog for an attempt through an explicit authorized initialization Action (or the ordinary new-attempt creation transaction once adopted). GET renders a read-only preview before initialization and never writes a set. Existing accepted/released attempts are not initialized as cleared. Application `new` versus catalog `freshman`, transferee and ALS mapping must be grounded; unresolved classification returns an explicit unresolved-track blocker, not silently all-only clearance.

Catalog revisions are prospective: changing Setup does not silently reset earlier applicants, waive an item or rewrite their labels. A deliberate pre-enrollment requirement-set reconciliation appends a successor set under attempt lock, shows added/removed/changed items and reason, and invalidates verified evidence for changed definitions. Carry unchanged observations only with explicit provenance links to the same immutable definition and inspected evidence. No automatic deadline or waiver semantics. This design chooses snapshots over a live mutable checklist because staff must be able to explain what was verified. A changed current set with outstanding mandatory items blocks subsequent release/stamps even during enrolling.

Applicant classification amendments are not ordinary catalog changes. Every clearance evaluation SHALL compare the locked attempt's current resolved track and classification revision with the pinned requirement set. If an authorized application correction/amendment changes classification, its transaction must either append the reviewed successor requirement set or mark the existing set stale; release/enrollment and further verification against the stale set then fail with **Checklist needs classification review** until explicit reconciliation. This is not a reconsideration of acceptance. Preserve unchanged evidence only under the immutable-definition rule above; new track-specific items start unknown. Include every applicant/staff/import classification writer in the caller inventory. Do not freeze incorrect classification silently or certify a transferee using the previous freshman set.

Quota is action-specific. Preserve ordinary applicant-selection capacity rejection. D-090 §5/§7 permits Registrar's verified signed-paper final program to be recorded even when quota is full or unconfigured, with attributable variance and no automatic capacity increase. Checklist completion does not waive physical or paper requirements, and checklist integration must not remove this existing record-of-truth quota exception.

### 4. Actions, APIs, authorization and concurrency

New planned Actions/Queries (names are proposed, not claims of existing code):

- `InitializeAttemptRequirementSet`, `RecordAttemptRequirementVerification`, `ReconcileAttemptRequirementSet` under `app/Admission/Actions/`.
- `AttemptRequirementChecklistQuery` under `app/Admission/Queries/`; `AttemptRequirementClearance` under `app/Admission/Support/` provides facts/missing IDs for final commands and authorized projections. It returns structured facts, not a mutable global eligible boolean.
- Thin `AttemptRequirementController` with `InitializeAttemptRequirementsRequest`, `RecordAttemptRequirementVerificationRequest`, `ReconcileAttemptRequirementsRequest`. Proposed named POSTs under `/admissions/{attempt}/requirements/{initialize|record|reconcile}`. Views reuse current application/eligibility/portal routes. Requests reject foreign item/set IDs, unsupported outcomes, empty deficiency explanation and stale revision.
- Read grants reuse authorized application view / Registrar eligibility / own applicant access. Proposed dedicated GF-21 write key `registrar.documents.verify` is the decision authority for initialize/record/correct/reconcile, not role middleware and not Setup management. Update capability matrix, HTTP+Action checks and seeds explicitly; seeded Registrar lead/clerk may receive it, support requires explicit delegation, other offices gain no automatic grant. Capability naming/delegation must be approved in readiness task 1.2 before code. Existing application-correction authority alone is not proof of physical verification authority.

Each mutation freshly checks principal capability, attempt ownership, institution/cycle/practice scope and terminal enrollment. Lock attempt root before requirement set/items in ascending ID order; existing enrollment stamping uses that same root, so final enrollment versus verification races serialize. Where existing release/session commands require a cycle mutex, preserve their established mutex→attempt→document/ledger order; do not acquire earlier locks from within the checklist helper. Use expected set/verification revisions and transaction-scoped exact-payload idempotency receipts. Commit verification, current pointer, command receipt and redacted audit atomically. Same key/payload returns same receipt; changed payload conflicts. No notices before commit and no provider-delivery claims from a saved record. This cut adds applicant-readable deficiency state, not a new notification delivery policy.

Final-enrollment write, checklist record/correction and requirement-set reconciliation lock the same root and re-evaluate current clearance before commit. Only one may win; a stale page cannot modify the ledger after enrollment. Ordinary correction appends a successor even if a result has already been issued; it blocks future gated writes, displays a review-needed discrepancy, but never silently retracts prior issuance or enrollment history. Existing ordered reversal/retraction remains separate and attributable.

### 5. Stage-specific gate matrix

| Action | Checklist requirement | Other invariants retained |
|---|---|---|
| Review / lookup | Read permitted facts even when unknown | Scope/privacy; no evidence mutation on GET |
| Accept / assign exam | Do not add completeness gate in this cut | Existing acceptance, roster/capacity/publication and same-cycle rules |
| Score / finalize / internal prepare / staff consultation lookup | Checklist is visible where useful, not a substitute score gate | Exact eligible roster, selected finalized result, private preview and medium-specific conduct/print proof |
| Record F2F advice | Preserve current actual-print rule | No prior handover required; no screen-only bypass inferred |
| New physical/portal official issuance | All applicable mandatory items Verified | Exact current document, channel, print/decision/encounter when required, authority and valid artifacts |
| Applicant select/acknowledge | Preserve actual-issuance/advised/pool/quota rules | Do not replace release with ready OR released |
| Start enrolling / finalize enrolled | All applicable mandatory items Verified | Existing signed-paper, selection/acknowledgement, PH follow-up, quota-variance and Registrar authority |
| Ordinary checklist write after enrolled | Denied | History readable; reversal does not automatically unlock |

Apply clearance to every real issuance route/Action, including legacy `ReleaseResult` and channel `DeliverResultAction` callers until clean cutover; no gap between page, AI preflight and final Action. Do not add new AI mutations. Existing portal access requires effective exact-current portal issuance; changing a checklist alone neither exposes unissued scores nor silently revokes prior access. Prior enrolled/released records retain their facts and show **Verification evidence not recorded** where appropriate.

### 6. Surface/state contract

Preserve legacy application list→detail and personal/preferences/timeline layout. Add one compact **Document requirements** side panel to `Admission/Show.svelte` and the selected `Registrar/EnrollmentEligibility.svelte` record, using one component/query, not two ledgers. On phones stack in reading order; no horizontally trapped panel. Show applicant/attempt/track, verified mandatory count, unknown/missing/deficient rows first, item outcome, public deficiency instruction, last verifier/time, edit controls only with write authority, and history on demand. Full internal reasons/custody remain Registrar-scoped. Loading/error/empty/denied/stale/save/replay/terminal/read-only states are explicit. Empty catalog/unknown track is not Complete. No hidden forced reconfirmation of unchanged Verified originals on every visit; staff may review them and append a correction when evidence changes.

Eligibility shows `Enrolled > Enrolling > stage-specific readiness` plus provisional/final program and pending requirements, not a generic four-check eligible certificate. Reuse existing enrolling/enrolled/reverse endpoints and FormRequests; action dialogs retain paper reference/hash/verifier, acknowledgement and reason fields, and show field errors. Affordance hints do not authorize execution. Scores/counselor private notes remain outside Registrar payload.

Applicant portal shows own applicable requirements, outcome and safe next instruction; read-only, no self-verification. Unknown displays **Not yet checked**, not a claim that the applicant failed to submit. Receiving a scan/file is not proof of physical verification. No invented deadlines, office hours or required walk-in directions.

Scheduling facts: existing assignment takes precedence over calendar absence; source (`staff_assigned`/`applicant_reserved`), publication, session state and individual conduct are independent. Draft assignment is **Assigned by Guidance · awaiting publication**; future published assignment is confirmed; reservation is **Reserved by you** only with that source. Closed session uses individual present/submitted/absent/void/unverified facts; never infer Passed. Empty eligible calendar distinguishes no booking currently offered, all full, expired or not eligible where proven. Conditional example for supported paths: “No schedule is assigned yet. No self-booking sessions are currently available. If booking opens, sessions will appear here. Guidance may also assign your schedule.” Do not promise either future event. No Book CTA unless the applicant can reserve a currently eligible slot; a read-only View availability link is allowed with accurate labeling. Apply the same logic to consultation and exam pages.

Consultation dashboard separates **Result prepared** from action-specific F2F **Print not confirmed**, and no assignment from actual arrival. Opening a workspace is navigation, not evidence of conduct. On Start Advising, show a small readiness explanation only if a relevant blocker remains; normal navigation has no repeated modal. Offer workspace review and the actual permitted recovery link; no override action unless approved. Record decision preflight and final Action use the same facts. Advised removes stale Book consultation prompts but results may remain **Delivery pending**; scores require exact portal issuance. Referred/deferred outcomes do not masquerade as completed advice.

Dashboard backlog derives current unfinalized grading on the relevant roster/scope, not all completed exams. Turnaround/trends require real documented aggregates or explicit Unavailable, never fixed example numbers. Synthetic demo fixtures use truthful conduct evidence and practice provenance; do not repair institutional history by injecting attendance/submission.

### 7. Recovery and risk classification

Normal supported methods: direct/scheduled consultation, published staff assignment, independent printing of authoritative unreleased documents, manual scoring with existing controls, and Registrar recording real documents before enrollment. Do not force an override ceremony onto these.

Policy-required methods: externally edited Word/DOCX/PDF accepted as official results (identity/score/template/approval/successor/artifact verification); F2F screen-only decision; retrospective exam conduct or after-finalization repairs (evidenced occurred-at versus recorded-at, source, authority, lock/replay/correction consequences). These remain in the final plan as decision records with bounded owner handoffs, not implied code authorization. Reason/double-confirm alone cannot fabricate identity, submission, Verified, printed, handover, issuance, applicant acknowledgement or finalization. Confirmation is for the actual consequential action; no generic bypass toggle.

### 8. Rollout and compatibility

Add schema and ledger before enabling write gates. For existing pre-enrollment records, present Unknown and allow actual Registrar verification; do not infer clearance from Accepted, old release, scans or stamps. Before deployment, preview affected pre-enrollment attempts/new-write blockers and arrange staff verification; preserve every prior receipt and artifact. Gate switches may stage rollout but must not become staff bypasses or allow contradictory page/final-action policy. Future commands evaluate the gate regardless of prior release; exact-payload replays return prior receipts without creating a new unverified action. Already enrolled records are history-only.

Backups/migrations are additive Compose operations. Rollback disables new ingress while retaining evidence, not dropping populated ledger tables or deleting records. No live reset or destructive backfill. New attempts pin a real catalog snapshot; legacy pre-enrollment attempts initialize explicitly. Correct catalog/track mismatch before enabling a group; e.g. current white-folder seed scope differs from institutional transferee/ALS examples. Never conceal this discrepancy with all-only fallback.

### 9. Traceability and local stories

| Story | Legacy evidence / disposition | FR/GF / target | Acceptance / evidence |
|---|---|---|---|
| WSC-S01 Registrar checklist | Legacy `ApplicationController.php` acceptance and `Pages/Applications/Show.svelte` lack checklist; PRESERVE list/detail, REWRITE evidence boundary; institutional §2/5 and catalog spec supply new behavior | FR-001/003/004/033/062, E2-S03/05; GF-19/21/22; new ledger/actions/panel | Unknown→Missing/Deficient→Verified; scoped history, retries/conflict; desktop/mobile + Action proof |
| WSC-S02 Pre-enrollment status/late receipt | Legacy timeline/acceptance; REWRITE separate verification from acceptance; founder latest instruction | D-091, GF-05/06/21; shared checklist + eligibility | Accepted with outstanding evidence; during enrolling corrections allowed; final enrolled locks and race; historical read preserved |
| WSC-S03 Gated release/enrollment | Legacy release controllers/pages and signed-paper workflow; REWRITE checks/history, PRESERVE approved paper ceremony | FR-028–033, E2-S13–16, ground truth §5; release/stamp Actions | Unknown/missing/deficient mandatory blocks, optional does not, all Verified permits only otherwise-valid commands; no privacy widening |
| WSC-S04 Applicant scheduling | Legacy Portal schedule/application and scheduling controllers; PRESERVE origin/appointment detail, REWRITE projections | FR-008–016/029/062, E2-S05/06/08/09; portal and calendar/query/controllers | Staff/self/draft/full/none/expired/closed/absent/void cases, truthful conditional future path, no false Book |
| WSC-S05 Consultation/delivery/Registrar coherence | Legacy result/consultation and existing GF daily queue/eligibility; REWRITE lifecycle facts, PRESERVE approved F2F modal | FR-018–032/062, D-090/091; support query + portal/eligibility | Prepared unprinted reason visible, no release prerequisite for staff advice, advised vs issued separated; stamp precedence/actions |
| WSC-S06 Broken-path/aggregate repair | Legacy printing/scoring and current audit; REWRITE namespace/aggregate/seed evidence, no institutional backfill | FR-015–019/031/062/065, GF-06/23; printing, dashboard, fixture Actions | Actual batch route, real backlog, unavailable unsupported metrics; truthful demo roster |
| WSC-S07 Examination invariants | Legacy reassignment/monitoring; REWRITE allocation/history/concurrency boundary | FR-003/011/015/016, GF-06/19/21; current exam owner handoff | Reassign published target retains required logical allocation even simple-capacity; source freed; reconsideration origin policy explicitly reconciled; no retroactive booking |
| WSC-S08 Typed handoff | Current typed partial implementation is evidence; REWRITE consumer discovery within its owner | FR-017–019/031; TIS R2/R10/R11 | Raw complete not finalize-ready, typed finalized appears in documents/backlog; institutional source holds remain |

Each implementation cut must extend the matching permanent FR/story/page/authz/transaction trace before code. Existing audit reports are leads, not permission to delete fixtures, suppress errors or weaken guards.

### 10. Decision gates and execution order

1. Confirm GF-21 verification delegation and document set/track mapping; reconcile contradictory glossary statement that all documents gate acceptance against authoritative release/enrollment rule. Do not add an earlier blanket gate. Confirm literal examples against catalog, not against invented student history.
2. Implement independent confirmed bounded defects/status fixes with existing policies; typed work stays dependent on its owner's R2/R10/R11. No claim that a consumer path is complete because only its page changed.
3. Build checklist schema/ledger/queries, snapshots and pre-enrollment lock boundary; expose staff and own-applicant surfaces and stage-specific reasons.
4. Wire checklist into all new issuance and enrolling/enrolled Actions and preflights; rollout preview/verification before gates are enabled; retain history/privacy.
5. Complete enrollment surface adapters, only with full existing paper contract and authority; validate cross-stage behavior with the full scenario matrix, safe clickable demo seeds and HANDOFF.
6. Record recovery-policy questions separately; proceed with implementation only after verified approval for each new capability, not through a universal override.

Open policy decisions do not invalidate the written final plan: they are explicit entry gates for specific cuts. Post-enrollment checklist repair and externally authored results have no authorized implementation path in this package. The founder's latest statement approves ordinary pre-enrollment checklist recording, not those extensions.

## Risks / Trade-offs

- Unknown historical evidence blocks new writes → preflight rollout impact and let Registrar record real inspections, never manufacture backfill.
- Live catalog changes could strand applicants or erase proof → pin definitions and require reasoned reconciliation; do not silently alter already verified sets.
- Concurrent enrollment/checklist writes → root-lock serialization, expected revisions, atomic audit/receipt.
- A verification correction after release conflicts with prior facts → show discrepancy, preserve issuance, use existing separate retraction/correction policy; never silently revoke or pretend prior delivery did not happen.
- Broad audit could duplicate active owners → explicit owner handoffs above and fresh current-file reads, especially TIS recovery changed during planning.
- “One pass” could mean one unverified edit batch → use one coordinated implementation plan with bounded review and real scenario proof, not a promise of flawless software or omission of checks.

## Planning verification — 2026-10-07

- `openspec validate admission-workflow-status-and-document-clearance --strict` passed for the corrected package. CLI status reports proposal/design/specs/tasks complete as planning artifacts; all 43 implementation tasks remain pending.
- Two capability specs contain 17 requirements and 64 acceptance scenarios.
- Independent reviewer first identified two material issues: classification amendment could leave a verified wrong-track snapshot, and task acceptance incorrectly required quota denial for signed-paper final enrollment. Both were corrected in design, specs and tasks.
- Reviewer re-read all five revised artifacts and returned `correct` with no additional material findings, subject to the named cut-specific readiness/policy gates and pending typed-owner deliveries. This is source/document planning review, not runtime certification.
- This planning cut wrote OpenSpec artifacts and the master planning checkpoint only. No application code, test, build, formatter, migration, seed, reset, account or workflow mutation was executed. Historical live observations cited in Context were from the earlier investigation, not a new current-runtime pass.
