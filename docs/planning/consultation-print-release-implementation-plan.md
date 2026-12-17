# Consultation, Printing and Result Delivery: Implementation Plan

Status: APPROVED REVISED SCOPE — simple cycle-scoped online On/Off permission and explicit individual starts replace Setup exception CRUD. The prior review/audit reports remain historical evidence; the owning OpenSpec HANDOFF records known blockers and no full audited-feature completion is claimed.

## 1. Intent and authority

Deliver the normal face-to-face workflow without artificial release prerequisites, while supporting scheduled/direct online consultation with Jitsi, optional printing and separately attributable result-sheet delivery.

Existing predecessors: `result-sheet-printing`, `consultation-release-authority`, `direct-and-scheduled-consultation-cohesion`, `consultation-lifecycle-and-navigation-cohesion`. This plan and its owning `consultation-delivery-print-and-online-cohesion` change govern the revised print/delivery/online cut. Coordinate notification integration with `notification-policy-and-delivery-cohesion` and `notice-template-studio-document-bridge`; they own shared notification/template infrastructure, not consultation rules. Revised online scope is the simple policy toggle plus explicit individual Start command; prior reviewed exception design is superseded, and its reports remain historical evidence.

Authority: founder decisions -> master navigator/roadmap -> reconciled GF contracts -> approved owning OpenSpec -> behavioral tests -> legacy evidence. No code before the Legacy -> disposition -> FR/BR -> story -> page/state -> OpenSpec -> tests chain is complete.

## 2. Founder rules and precise vocabulary

| Fact | Meaning | Must not imply |
| --- | --- | --- |
| Prepared | Current result document exists for finalized grading | Printed, delivered, consulted |
| Generated | A PDF/Word artifact was successfully produced | Physical printer completion |
| Printed | Authorized staff confirms a physical copy of the current document was printed | Applicant received it |
| Released / delivered | Attributable issuance/handover of the result sheet through a specific channel | Prerequisite for printing, scheduling or online consultation |
| Scheduled | Applicant has a current consultation appointment | Result release or completed consultation |
| Consulted | Counselor recorded an actual consultation outcome | Paper necessarily handed over; call necessarily ended successfully |

- Consultation medium: `f2f` by default; `online` only after explicit per-applicant Start when the cycle policy is On. The toggle alone never changes a booking. The online medium is server-authored and snapshotted; it is not a routine counseling form choice.
- Booking path: `scheduled` / `direct`; direct online is a real on-demand conversation, not an exemption from conversation.
- Result delivery channel: `physical`, `portal`, `email`; more than one can occur for the same document.
- Physical print evidence: current confirmed / absent / invalidated.
- Outcome: existing approve/modify/override/defer/refer semantics and separate Program Head clearance remain intact.

Default F2F: finalize and prepare -> generate -> staff confirms printed -> paper-ready notification. Appointment creation/change supplies independent schedule notifications. Counselor conducts consultation and explicitly confirms physical handover if it happened. A scheduled notice never claims the paper was delivered. A generated artifact never claims it was printed.

Online: schedule or direct invitation -> authenticated waiting room -> counselor admits applicant -> actual discussion -> counselor records outcome. No released/printed prerequisite. Staff may issue the current softcopy through the portal separately and may print an online applicant's result on demand. A portal issuance notice is not an appointment notice.

Preserve the existing F2F physical-sheet prerequisite for ordinary completed physical consultation, but bind it to current document-level print confirmation, not a release record. Scheduling, searching and opening the applicant workspace remain available before printing; expose separate scheduling-ready and decision-ready facts. Never fabricate handover for defer/referral or simply because a decision was submitted.

### 2.1 Founder amendment: preserve ordinary F2F counseling

The institution operates face-to-face by default; online consultation is rare, opt-in, and explicitly started for an eligible applicant, not a peer mode advertised throughout daily counseling. Keep the current daily queue, session list/Create/Edit, direct lookup, applicant workspace and five-card decision modal layout. Add no normal medium selector/filter/column, handover checkbox, mandatory counselor picker, or media panel to F2F pages. Add only a subtle Setup link and conditional explicit Start action for eligible online applicants. Backend authorization, state, transaction and evidence fixes remain in scope.

Setup owns a versioned cycle-scoped Guidance consultation policy with `online_enabled=false` by default; `guidance.consultation.plan` governs toggle changes, while decision authority governs consultation. The existing `ConsultationPolicy` and `ManageConsultationPolicyAction` are adapted; additive migration renames `online_exceptions_enabled` to `online_enabled` while preserving existing values. Existing `ConsultationOnlineException` table rows are historical evidence only, not an authorization source. The simple Setup UI contains no target, date, reason, capacity, host, or exception CRUD.

When On, an authorized counselor may explicitly Start online consultation for an eligible scheduled applicant with a current active same-cycle booking, or an eligible direct applicant. Starts do not mutate other bookings, change schedule notices, publish results, or deliver sheets. Each start freshly checks scope/eligibility/current document/policy and binds acting counselor, booking path, policy version and bounded join window. The direct path uses a configured TTL. A GET/render never creates an encounter.

Turning Off denies new starts, token issuance and admission. Fence access first; media termination remains reported as pending until actual control-service acknowledgement. Setup may save On while media is unavailable, but `media_ready` is true only after configuration and audited admission/control prerequisites are positively proven. Otherwise show the safe unavailable reason, disable Start, and server-deny attempted starts with 422. Preserve the F2F schedule/counseling UI and forms except for a subtle Setup link and conditional Start action.


## 3. Current contradictions requiring cutover

Verified entry points:
- `system/app/ResultSheet/Actions/RequestResultSheetPrint.php`: accepts release IDs, requires current release and rejects online releases.
- `system/app/ResultSheet/Actions/MarkResultSheetsPrinted.php`: updates a timestamp on current releases; release-based, no paper-ready producer.
- `system/app/ResultSheet/Pipeline/FillAndConvertJob.php`: existing item generation writes the print timestamp; remove this physical-evidence side effect.
- `system/app/ResultSheet/Pipeline/AssemblePrintJob.php`: generated artifacts/manifests; remains manufacturing output, never a print/handover notification producer.
- `system/app/Release/Actions/RecordConsultationDecision.php`: global `admission.release_mode` fallback, online release prerequisite, release-linked F2F evidence and auto-release branch. All conflict with independent axes.
- `system/app/Release/Actions/ReleaseResult.php`: creates a release before consultation and sends readiness wording. Retarget to actual issuance; remove physical readiness notification from it.
- `system/app/Http/Controllers/Release/ReleasePrintController.php`, `Release/PrintBatch.svelte`, `Release/ResultSheet*.svelte`: release IDs, release-dependent selection/previews and print toggles.
- `system/resources/js/Pages/Release/Index.svelte`: released counts obscure the actual printing workload.
- `system/app/Notifications/Templates/CommunicationTemplateRegistry.php`: existing F2F release template conflates readiness, appointment and disclosure.

Earlier review reported lookup scope/readiness mismatch, any-history advising projections and reservation/reassignment lock inversion. Treat these as required integration checks against current source, not proven present-day runtime failures. Do not rerun old reported failures simply to confirm them. Repair only defects within the changed workflow. Unrelated exam notification/global policy defects remain with their owners.

## 4. Data and transaction design

### 4.1 Document authority and frozen inputs

Use `ResultDocument` as the print/delivery subject. Freeze the entire approved applicant-safe template payload at preparation: identity/display fields, score rows and converted ratings, aptitude labels, recommendation provenance, approved printable notes and every other resolved template variable; freeze template content/source bytes, checksum and render policy too. Do not freeze only score IDs while continuing to read live `forAttempt()` values during rendering. Add an explicit current-document pointer on the attempt with an immutable successor chain and content revision/checksum. Commands identify exact document IDs and freshly verify that pointer under the attempt root lock.

Preparation creates a complete immutable input snapshot, not proof an official PDF exists. Actual PDF/DOCX artifacts render from that snapshot and have a document-bound format/path/checksum/readiness manifest. Current `PrepareResultDocument` stores HTML or extracted DOCX text; those are internal previews, not the deliverable softcopy. Portal/email issuance preflights the requested final artifact as ready and private; never issue a broken download to an HTML/text-only preview.

Ordinary consultation outcomes and new pool/default notes remain in the separate consultation receipt; they neither mutate a preprinted sheet nor automatically supersede its document identity. Explicit score correction or revised-sheet issuance creates a successor, invalidates old current print proof and fences stale notices. Previously delivered sheets retain their original bytes/history. A new recommendation included on a revised sheet requires the explicit revision path, not live re-rendering under the old document ID.

### 4.2 Physical print confirmations

Introduce document-bound append-only physical-print receipts (proposed `result_document_print_receipts`) with institution/attempt/document identity, actor, confirmed time, optional job-item evidence, payload-bound command key and correction/supersession provenance. Manual confirmation remains possible when printing occurred outside the managed generator. Preserve mark/unmark UX by appending correction evidence, never by erasing the original receipt. Batch confirmation returns exact success/rejected document IDs; it may not silently succeed on unknown or out-of-scope IDs.

No renderer, download, browser print-dialog event or file-ready callback creates this receipt. Reprints do not repeatedly notify paper readiness for the same current document. Correction/reprint history is preserved; a genuinely new document version has a new readiness occurrence. Worker validity checks suppress undelivered readiness notices for invalidated documents/print evidence.

### 4.3 Result delivery

Reuse/rework `ResultRelease` as the attributable delivery ledger rather than creating an additional competing delivery authority. Replace the overloaded mode with explicit channel and document version; allow physical plus portal plus email receipts for the same current document. Retain actor/time/idempotency/audit/retraction provenance. Current portal availability is channel-specific, not whichever receipt happens to be latest.

Physical delivery action requires current physical print confirmation, a recorded consultation triage/outcome receipt and explicit staff attestation of handover. The receipt links document, print evidence and encounter/decision; no bulk action asserts papers handed to absent applicants. Record that attestation on the result-sheet/delivery surface after the existing consultation action, not by adding fields to the counseling decision modal. Outcome submission alone creates no handover receipt. Later handover may link an already-recorded eligible consultation, including an online consultation, without forcing a second F2F consultation solely to collect the paper.

Portal issuance grants the authenticated applicant access to the exact current official sheet; availability itself is attributable issuance, not proof the applicant read/downloaded it. Track read/download separately if already supported, without equating those facts. Email notice/link is not result-sheet email delivery. Direct email softcopy requires the existing privacy authority to permit it and a reliable transport receipt; until then use an authenticated portal link, label it accurately and leave direct attachment issuance gated rather than inventing policy.

Retraction can revoke future portal access but cannot undo a physical handover or an email already sent. Append retraction/supersession facts and show historical delivery truth.

### 4.4 Consultation encounter

Persist encounter identity, resolved medium, policy-version snapshot, booking path, optional assignment/session identity, attempt/institution/counselor and decision linkage. Scheduled and direct contexts resolve online only from an explicit successful start under current `online_enabled`; neither receives a routine UI medium selector. Ordinary F2F decision submission creates/links its attributable internal encounter atomically using existing authorized staff/assignment context. Online invitation/admission remains explicit in the separate call view. Never derive medium from result delivery.

Online encounter states: invited/waiting -> admitted/in_progress -> outcome_recorded, with declined/cancelled/ended_without_outcome alternatives. Call leave/end/disconnect never marks consulted. Counselor outcome attestation is authoritative; iframe participant events are UX hints, not trusted proof. An interrupted call can resume in the same active encounter; cancellation/new appointment rotates room identity. Direct consultations retain a receipt even with no assignment.

### 4.5 Concurrency and scope

Every read/download/lookup/print/delivery/room action enforces `CapabilityAuthorizer` plus institution/cycle/attempt ownership; applicants can access only their own attempt. Use existing capability keys; media moderator authority is derived from counseling duty, never an admin UI flag.

Chosen protocol: reuse `AssignmentPlanningMutex::DOMAIN_CONSULTATION` for the academic cycle as the outermost consultation transaction; then lock participating consultation sessions in ascending ID order, attempts in ascending ID order, assignment/encounter, current document/print/delivery evidence, then the existing pool/quota/referral lock discipline. No first mutex/session acquisition occurs after an attempt root is locked. Reservation, staff/manual/cohort assignment, reassignment, cancellation, outcome, document preparation/revision and handover must use that protocol where they touch these shared rows. Attempt-only pool/follow-up operations acquire no session lock and preserve their existing downstream order. Shared exam reservation consumers retain their exam-domain semantics; consultation wraps the common `ReservationGuard` consistently rather than silently changing its session-first contract for exams. This deliberately serializes consultation mutations per cycle using the existing mutex; correctness wins over new fine-grained lock machinery. PostgreSQL overlap tests verify the chosen ordering and capacity.

All commands are payload-bound idempotent; immutable original receipts replay after later revisions. Reauthorize/preflight new commands, preserve shared pool/quota/referral/enrollment transaction invariants. Revalidate current document/print/encounter under lock before authoritative outcomes or handover. Job generation and delivery notification failures never roll back a valid consultation decision after commit.

### 4.6 Nested release gates and admission boundaries

`RecordConsultationDecision` invokes `SetGuidanceProgramPool`, which independently requires `isResultReleased`. Replace that pool/default prerequisite with accepted + current finalized/prepared result + authoritative latest advised decision; otherwise a no-release online consultation rolls back despite passing the outer gate. Apply the same decided readiness rule to staff Guidance follow-up operations where their release check is merely a counseling prerequisite. Preserve program catalog scope, quota commitments, applicant acknowledgement and enrollment freezes.

Do not globally delete `isResultReleased`: applicant result-sheet retrieval still requires channel-specific issuance; Registrar enrollment stamping and applicant selection/disclosure retain existing approved prerequisites unless the new OpenSpec explicitly revises them. Update `AttemptProgramFacts`, `SelectionGuard`, `EnrollmentStampingEvaluator`, `StampAttemptEnrolling`, `OpenProgramFollowUp` and Program Head protected projections with a per-consumer disposition: consultation-ready vs advised vs actually issued. A positive counseling outcome/default can exist before actual delivery; that must not fabricate applicant acknowledgement or silently unlock protected external sheet access.

### 4.7 Proposed HTTP/action contracts

Preserve existing route families; replace write payloads cleanly without aliases. `POST /release/print` accepts `document_ids` (1..200), copies (1..10), command key and exact document revisions; scoped per-document validation precedes job creation. `/release/print/mark-printed` accepts document IDs, confirmed/correction operation, reason for correction, expected evidence revision and payload-bound key, returning exact per-item receipts/errors. Single/bulk previews and downloads use document IDs; artifact ownership and session membership are rechecked.

`POST /release/{attempt}` issues a ready final document via the explicitly requested channel, with document ID/revision, key and (physical only) consultation/print evidence plus handover attestation. Reversal identifies the exact channel receipt and requires reason/version/key. Printing/confirmation retain `guidance.results.release` as their existing capability, preparation retains `guidance.results.prepare`; changing capability names is not part of this cut.

Keep ordinary consultation session Create/Edit fields and F2F room-capacity behavior unchanged. Toggle writes use the existing policy action/model and plan capability. Explicit online start is `POST /consultation/applicants/{attempt}/online/start` with an idempotency key, but no caller-selected medium, host, target exception, or manual reason. Scheduled starts require the active same-cycle booking; direct starts use configured bounded TTL. Successful create returns `{encounter_id, url, status}` and only then dispatches the online invitation through existing notification routes. Token/admission endpoints freshly check policy and participant/window. Missing media readiness returns 422 with safe actionable reason and no invite/result notice.


## 5. Notifications: three separate meanings

| Event | Producer | Message | Dedupe/validity |
| --- | --- | --- | --- |
| Physical paper ready (proposed `result.paper_ready.v1`) | Staff-confirmed print action | Paper printed; how to book/attend/claim according to actual schedule | Once per current document; reject stale/invalidated evidence |
| Appointment confirmed/changed/cancelled | Every effective assignment/reservation/change/cancellation path | Actual time, timezone, medium, venue or authenticated room-entry route | Assignment/schedule generation; superseded notices fenced |
| Consultation reminder | Existing scheduler/policy seam extended for consultation | Reminder for actual current appointment | Effective offsets + current assignment/schedule generation |
| Digital sheet available | Portal issuance action | Current result sheet available securely | Document + channel issuance receipt; retract/supersede fence |

Session publication/booking invitation is not assigned-appointment confirmation. Staff/manual/automatic assignment into an already-published session must notify too, not wait for a publication event that already happened. Direct online invitation is issued when the counselor opens the encounter; do not create a fake appointment or scheduled reminder for it.

Keep event registry, editable template resolution/version, policy owner, occurrence desk authority and transport producers consistent. Persist stable applicant identity recipients through the existing dispatcher and enqueue after commit. Readiness/schedule notifications honor existing configurable channel policy independently of release. Printing an online-only encounter does not force a F2F attendance message; readiness text follows the intended physical consultation/claim context, not old release mode. Already-queued old release notices require generation fencing during migration.

### 5.1 Occurrence and correction rules

All scheduled appointment producers use one source identity: assignment ID + published schedule generation + notice kind. Draft assignment creates no confirmed-appointment notice; publication confirms its assigned appointments, while the public booking invitation remains distinct. Assignment into an already-published schedule emits that same confirmation kind. Reservation replay produces no second confirmation. Reassignment cancels the old assignment generation and confirms the new one only if published; otherwise the portal shows pending scheduling. Change/unpublish/cancel invalidates unsent confirmation/reminder notices before transport, and sends the appropriate change/cancellation notice when a previously announced appointment actually changed. Worker validity checks current assignment, published schedule generation, recipient ownership and cancellation state; delivery of a notice cannot resurrect a booking.

Paper-ready dedupe is per document + recipient + readiness generation. Ordinary repeated confirmation/reprint of valid evidence keeps that generation and sends nothing new. A correction invalidates current evidence and suppresses unsent notices. If a new valid confirmation restores readiness after correction, create a new generation; suppress repeat readiness for channels already successfully notified for that unchanged document, and use existing delivery history for channels whose earlier notice was superseded before sending. A successor document always gets its own readiness identity. This preserves truthful current state without resetting prior delivery attempts or silently losing the first notification after correction.

Consultation policy owns reminder offsets, effective channels and timezone; its scheduler enumerates those effective offsets, not the exam command's incidental config list. Default proposed appointment confirmation/reminder delivery is in-app + email, subject to existing global/cycle controls. Print readiness and actual digital issuance have separate configurable channel selection and source identity. Staff-facing occurrence/recovery scope follows `guidance.consultation.plan` for appointment notices and `guidance.results.release` for paper/delivery notices; no new broad notification permission.

Shared delivery controls, active-template snapshot resolution, typed logical occurrence identity and reasoned/idempotent recovery are dependencies owned by `notification-policy-and-delivery-cohesion` / `notice-template-studio-document-bridge`. P4 cannot claim completion while a published template affects only preview or controls are ignored by transport. Reuse their approved dispatch-time frozen payload/document contract, not a new consultation-specific mailer or template engine.


## 6. Jitsi boundary and deployment

Chosen engine: Jitsi Meet External API in a separate exceptional online call view, reusing existing authorized applicant information and decision components. The normal F2F applicant workspace is unchanged. Deployment/security requirements and primary citations are in `jitsi-consultation-integration-research.md`; public `meet.jit.si` is not assumed to provide institution-controlled moderator/guest authorization or applicant privacy.

Proposed production deployment: pinned, self-hosted authenticated Jitsi Docker services as a separate Compose project, with deployment files under `system/`, separate HTTPS origin and institution-controlled room admission. The four core services are web, Prosody, Jicofo and JVB; optional TURN is configured for restrictive applicant networks. Use the deployed host's `external_api.js` with server-issued JWTs and explicitly enabled/tested token-affiliation and lobby/wait-for-host modules. Source module availability is version-dependent: pin a supported official release and record image digests/configuration before the P5 proof gate, not a moving branch or public service. NEXIAM issues short-lived encounter-bound credentials from the authenticated server. Signing secrets remain server-side. Room identifiers are opaque and non-enumerable, with no applicant name/reference/cycle PII. Invitations point to NEXIAM, not a reusable unauthenticated room URL.

Counselor has server-enforced moderator role. Applicant has non-moderator permissions, waits for admission and cannot view another applicant's dossier or join another encounter. Only one applicant encounter per private room; never one shared session room exposing candidates to each other. Enable lobby without applicant bypass; counselor admit/remove/mute and applicant camera/mic/leave controls use verified Jitsi commands. Moderator mute must not silently force microphone/camera back on.

Remove means disconnect the applicant from the current conference; a later re-knock may be admitted again. It is not a persistent ban and this cut adds no ban subsystem. End/cancel closes the encounter and denies future NEXIAM token issuance; the media server must also reject entry using a previously copied credential for that ended room. Use server-enforced active-room/encounter-generation checks at join, plus moderator termination of the existing conference; prove these against the pinned Prosody configuration. JWT expiry alone and hiding the Join button do not close an existing connection or revoke a copied token. If the selected module cannot enforce closure, P5 must implement and review the narrowly scoped server admission check before shipping, not promise access revocation through iframe UI.

Recording disabled by default; no clinical notes or full applicant dossier sent to Jitsi. Credentials excluded from URLs/logs/notifications except the unavoidable SDK token transfer to the configured trusted origin. Configure HTTPS, iframe permissions/CSP, media port exposure, NAT/public address and TURN as needed. Provide denied-camera/audio/device/browser/network states and an honest 'call unavailable' state; F2F remains usable during provider outages. No automatic fake online completion.

## 7. Interface contract, without wireframes

Founder-approved direction: preserve existing counseling pages and the legacy list -> batch/single-sheet printing shape. Earlier sketches showing routine medium controls or redesigning the decision modal are superseded by §2.1. Only Setup, result-sheet/delivery surfaces and the exceptional online call view gain the scoped new controls; detailed state/error layout is captured in the owning OpenSpec before coding.

Print hub/batch: readiness, generated/printed totals and document eligibility drive work. Released/delivered remains secondary read-only administrative information. Unreleased but finalized/prepared candidates are selectable. Show document preparation/generation/print state separately, batch generate and physical confirmation, per-item failures and scoped history. No 'Batch Release for Consultation' prerequisite button.

Consultation daily queue/session list/Create/Edit/direct lookup retain current layout, fields and actions. No medium selector/filter/column, mandatory host/window, or exception UI. Setup manages only cycle On/Off and truthful media readiness; existing booking changes/notices remain unchanged. A conditional Start online consultation action appears only for an eligible scheduled/direct applicant when policy and media readiness permit it.

Applicant counseling workspace retains current results/recommendations/outcome layout and decision modal. The separate exceptional call view reuses those existing components without a competing decision path. Physical handover controls live on result-sheet/delivery surfaces. Counselor-visible scores do not grant applicant portal disclosure. GF-06 prohibits unreleased applicant scores: admitted applicant co-view requires an explicit bounded consultation-view approval in the new OpenSpec; absent that approval, the call shows results to staff only. Never expose confidential notes, answer keys, raw responses, program-head-only data or another applicant; full-sheet delivery remains separate.

Applicant portal preserves the normal F2F experience. Online entry/waiting/call UI appears only after an accepted explicit online start with valid policy/window; policy On alone grants no encounter or entry. Own issued sheet/download, appointment, print readiness/claim instructions and outcome remain separate facts. Waiting never means consulted. Responsive call/results switching is limited to the separate online call view and preserves active audio and inputs; it is not a redesign of existing counseling mobile navigation.

## 8. Migration and clean cutover

1. Inventory schema and live value provenance before migration; use read-only schema tooling. Preserve old releases/print/job/notification history.
2. Add document-level receipts, explicit delivery channels and encounter medium/identity with constraints/indexes. Bind print job items/manifests/pinned inputs to documents rather than release IDs. Existing print items already have attempt identity; ensure deterministic per-job/document uniqueness independent of nullable release links.
3. Backfill only provable facts. Old `result_printed_at` can originate from rendering, and old `released_at` can mean pre-consultation authorization: neither proves physical print or handover. Mark ambiguous evidence `legacy_unverified`; require staff reconciliation before it satisfies current physical gates. Verified staff print audit evidence may migrate as attributed confirmation. Existing digital portal availability can migrate as portal issuance when provenance and current document are demonstrable, not as viewed/delivered email.
4. Existing scheduled F2F sessions retain that medium; ambiguous/direct historical outcomes preserve unknown legacy modality. Additively rename policy column `online_exceptions_enabled` to `online_enabled`, preserving historical values. Existing exception rows remain untouched historical evidence and do not authorize new starts. No online conversion, notice, result publication, or room is inferred or backfilled.
5. Drain or explicitly cancel old release-bound queued jobs and fence pending old notification occurrences before a coordinated cutover. Do not run two writers with conflicting semantics. Preserve historical authorized downloads using their pinned archival metadata; removed write APIs/payload aliases are not kept as compatibility shims.
6. Migrate every controller, request, query, action handler/Xiam exposure, seeder, UI component and test caller. Remove obsolete release-mode config reads, render-as-print mutations, release-ID write payloads and online print ban. Drop obsolete columns only after audited migration/reconciliation and consumer replacement; no unrelated deletion.
7. Reconcile affected GF/master/OpenSpec descriptions before implementation signoff. Update HANDOFF with recreate commands, staff/applicant credentials and expected starting states. No claims of actual physical provenance for software-only fixtures.

## 9. Execution graph and acceptance gates

| Slice | Blocked by | Work | Observable acceptance |
| --- | --- | --- | --- |
| P0 Trace/authority | Focused Setup-amendment review + owning OpenSpec approval | Reconcile GF/FR/BR/stories, unchanged F2F page contracts, new Setup/call states and privacy/deployment decisions | One owner; complete trace; founder's no-disruption boundary preserved |
| P1 Document evidence/migration | P0 | Frozen inputs, document print receipt, delivery channels, legacy reconciliation plan | Generated/downloaded != printed; ambiguous old release != handover; old artifacts readable |
| P2 Print workflow | P1 | Cut over jobs/requests/previews/downloads/manifests/mark dialog/hub | Finalized prepared unreleased applicant can generate and confirm print; online also printable |
| P3 Consultation core/policy | P1 | Existing cycle policy toggle, explicit individual start, internal F2F encounters, eligibility/scope and outcome | F2F remains unchanged; On alone creates nothing; scheduled/direct start requires explicit accepted command and current checks |
| P4 Notifications | P2 + P3, shared notification/template owner contracts | Paper readiness, assignment paths, reminders, changes/cancellations, separate digital issuance | Correct event meaning, recipients, dedupe, stale suppression and editable template version |
| P5 Jitsi security/deployment | P0 + P3 | Authenticated media server, credentials/admission/lifecycle/network behavior | Two real browser identities; lobby/admit; guest never moderator; remove/rejoin enforcement proved |
| P6 Scoped interfaces | P2 + P3 + P4 + P5 + new-state approval | Setup toggle/readiness, printing/delivery, conditional explicit Start and separate online call view | F2F layouts/forms/modal preserved; Start disabled and server-denied when media is unready |
| P7 Cutover/verification/handoff | P6 | Data rehearsal, obsolete caller removal, seeded scenarios, scoped tests/browser proof | All acceptance below, successful migration rehearsal and honest evidence/handoff |

P2 and P3 may proceed independently after P1. P5 can run alongside domain print/notification work after its prerequisites. Same-file mutation ownership must be assigned before parallel implementation; nobody edits shared capability/notification contracts opportunistically. No production rollout before all slices complete.

## 10. Verification matrix

Permanent tests cover consumer-visible invariants, not copied wording/source wiring:
- Accepted finalized prepared attempt with no release prints successfully; unfinalized/foreign/stale document rejected; online printing succeeds.
- Item generation/preview/download/parent job readiness never mark physically printed or trigger paper readiness, including partial/failed batch assembly.
- Staff print confirmation triggers exactly one applicable readiness occurrence per document; replay/correction/reprint/new document behave truthfully; no backfill sends.
- Physical print != delivery; decision without handover attestation != delivery; confirmed physical handover links current document/evidence/actor/encounter and replays atomically.
- Portal issuance exposes only the applicant's exact current sheet; retraction fences future access; email link != attachment-delivery evidence.
 - Default-Off cycle policy introduces no medium fields, handover input, mandatory host picker, or extra F2F interaction; only the conditional explicit Start action and subtle Setup link are added.
 - Policy On alone creates nothing, changes no appointment, sends no booking notice, and publishes/delivers no result. Scheduled online starts require a current same-cycle booking; direct starts use bounded server TTL.
 - Existing exception records never authorize a start. Toggle Off denies starts/token/admission and fences online access; media close remains pending until actual service acknowledgement. Missing admission/control proof means readiness false, even if URL/key strings are configured.
 - After a successful individual start, invitation dispatch uses existing in-app/mail flow; failed starts produce no invite/result notice. Replays do not duplicate notice or encounter.

Existing suites to adapt/extend: `tests/Feature/ResultSheet/ResultSheetPrintJobTest.php`, `ResultSheetPrintedTrackingTest.php`, Release `ReleaseWithoutDecisionTest.php`, `ConsultationReleaseAuthorityTest.php`, `ReleaseFlowTest.php`; Consultation `UnifiedConsultationDecisionTest.php`, `DirectConsultationTest.php`, `ConsultationSessionFlowTest.php`, `ConsultationCqrsAcceptanceTest.php`, `DepartmentReferralLifecycleTest.php`. Preserve meaningful authorization/idempotency/referral cases; replace obsolete release prerequisite/renderer-as-physical-print assertions. A replay test must assert the first successful response and authoritative receipt, then exact receipt replay.

Execution evidence after implementation: focused Compose Pest/Vitest suites; PHP Pint; production build; authenticated staff/applicant browser exercises; real two-device Jitsi audio/video admission/removal across independent networks; Mailpit/in-app occurrence inspection for scheduling and print confirmation; PostgreSQL migration/legacy reconciliation rehearsal. Software print fixtures are not real printer proof. No runtime/test pass is claimed by this planning document.

Developer-ready data includes: default F2F/online-Off policy; prepared and print/delivery candidates; scheduled/direct F2F; eligible scheduled/direct candidates that may be started only by explicit action; policy-On but media-unavailable state with clear disabled Start; online invitation/closed states only if genuinely seeded by an accepted command. No demo seed may claim live Jitsi/media admission proof without verified deployment evidence. Implementation HANDOFF records approved seeded logins and recreation commands, not a bypass.

## 11. Legacy-to-requirement trace and caller inventory

| Evidence / existing trace | Disposition for this cut | Planned acceptance |
| --- | --- | --- |
| Legacy `legacy_codebase/application/app/Http/Controllers/Release/ReleasePrintController.php` and `resources/js/Pages/Release/{PrintBatch,ResultSheet,ResultSheetBulk}.svelte` | PRESERVE list/single/bulk/manual-confirm feel; REWRITE ownership and physical evidence; REJECT online print ban | P2; unreleased/online can print, generated is not printed |
| Legacy `legacy_codebase/application/app/Http/Controllers/ReleaseController.php`, `resources/js/Pages/Release/Index.svelte`, `app/Http/Controllers/PortalAuthController.php` | REWRITE status/notification/global-mode semantics into actual channel issuance; preserve authorized own-data retrieval | P1/P3/P4/P6; delivery truth and protected portal access |
| E2-S13, REQ-VS-011, FR-023/FR-048, SCN-VS-011 | EXTEND existing consultation story with independent medium/path and unchanged outcome/pool/referral authority | P3; four medium/path combinations and no nested release rollback |
| E2-S14, REQ-VS-014/022/032, FR-030–031, SCN-VS-019 | REWRITE generated vs printed provenance and immutable artifact identity | P1/P2; frozen bytes, print attestation, stale proof rejection |
| E2-S15, REQ-VS-012/013/023/030, FR-032, SCN-VS-012/020 | REWRITE release as actual issuance and split paper/appointment/digital notices | P4/P6; notification meaning and actual sheet access |
| E2-S16, REQ-VS-012, SCN-VS-013 | PRESERVE history/reasoned reversal; channel-specific access retraction without undoing physical facts | P1/P7; migration/retraction truth |
| GF-06 §§8–10, GF-20 command catalog, GF-22 §9.6, GF-04/GF-21 protected scope | RECONCILE overloaded release prerequisites and explicitly authorize admitted consultation co-view before sheet issuance | P0/P3/P5; scoped privacy/admission tests |

These existing story/trace IDs are pointers, not approval for new semantics. Some existing story-era FR labels differ from the promoted PRD catalog; P0 must reconcile exact FR/BR references in GF-12/PRD rather than copy mismatched numbers. Add new acceptance rows for physical confirmation, actual handover, direct/scheduled online room and consultation notices where predecessors lack them. GF-13's alias index maps D-RELEASE-01 to D-077; D-080 is a protected reporting/view decision, not a generic consultation lifecycle approval.

The scout inspected the matching legacy pages/controllers; no legacy video-room equivalent was found in the mapped consultation surface. The founder accepted keeping those counseling layouts; only the separate exceptional online call view extends that surface.

Required consumer inventory, before P7:
- Print: Request/Mark actions and FormRequests; `ReleasePrintController`; `FillAndConvertJob`, `AssemblePrintJob`, `RenderPrintJob`, result-sheet renderers/data providers; `PrintJobItem` uniqueness/relations/manifests; job-history/download authorization; all ResultSheet components and `ReleaseOverviewQuery`.
 - Consultation/Setup: existing scoped policy toggle using `ConsultationPolicy`, `ManageConsultationPolicyAction`, `ConsultationPolicyController`, and `ConsultationPolicy.svelte`; explicit start/admission and close fencing; `AttemptResultReadiness`, `RecordConsultationDecision`, lookup/search/dashboard and assignment/reservation/cancellation paths. Preserve existing F2F layout and capacity. Exception table is historical only.
- Admission boundaries: `SetGuidanceProgramPool`, `OpenProgramFollowUp`, `SelectionGuard`, `AttemptProgramFacts`, `EnrollmentStampingEvaluator`, `StampAttemptEnrolling`, Program Head dashboard/protected views; preserve existing selection acknowledgement/quota/PH/enrollment invariants under §4.6.
- Applicant/digital: `ApplicantPortalProjection`, `ApplicantOwnDataProjector`, result/download queries and own-data assistant projection; portal checks channel issuance, not media mode or any latest release.
- Notifications: event registry/provisioning, dispatcher template snapshots, business-validity worker, effective policy/scheduler, occurrence/detail/recovery desks and consultation operation authority.
- Assistant integration: existing shared action handlers/preflights/proposal safety and result/consultation queries must accept the new truthful state/payload without restoring a release prerequisite. No new AI mutation capability or clinical/media control exposure is authorized.
- Fixtures: seeders/demo packs, PHP feature helpers that directly set `result_printed_at` and frontend props/tests; create separate generated, physically confirmed, handed-over and portal-issued facts.

Additional existing tests to include in the affected inventory: `PrintJobItemsTest` currently equates generated items with printed releases; `ApplicantPortalInterfaceTest` gates score serialization using release mode; notification validity/policy/template suites cover source-generation and dispatch snapshots. Replace those obsolete assertions with actual evidence/issuance behavior while retaining meaningful own-data and privacy denial cases.

## 12. Final technical decisions for implementation handoff

### 12.1 Delivery ledger and owned artifacts

`ResultRelease` is one immutable issuance receipt per attempt/document/channel/command; corrections/retractions append linked evidence. A partial unique constraint enforces at most one effective current issuance for `(admission_attempt_id, result_document_id, channel)`; new document issuance supersedes prior availability for that channel, not the other channels. Historical physical handover remains true after correction. Current sheet access requires the attempt's current document plus effective portal issuance for that document; `isResultReleased` downstream means proven current issuance, while portal code explicitly checks its channel rather than any issuance.

Applicant own-sheet read/download uses authenticated `GET /applicant/results/{document}` and `GET /applicant/results/{document}/download/{format}`, resolves the user's owned attempt server-side, and preflights issuance plus the stored private artifact manifest/checksum. No provider media token grants this access. Retracted/superseded portal issuance cannot grant a new download; old authorized internal job/artifact history remains readable only under existing privileged staff scope and is visibly historical. No public storage URL or unreleased historical applicant fallback.

### 12.2 Encounter transitions, counselor duty and windows

Ordinary F2F retains the existing capability-scoped interaction; decision submission records acting counselor and internal encounter without new mandatory form fields. For an explicit online start, the acting authorized counselor is pinned as host; no exception-configured host, interval, capacity, or reason exists in the new contract. Setup permission alone does not grant consultation outcome authority.

The following transitions apply to exceptional online encounters only; ordinary F2F uses the existing decision action with current print preflight and internally linked encounter evidence.

| Current state | Authorized transition | Evidence/effect |
| --- | --- | --- |
| None | Authorized counselor explicitly starts eligible scheduled/direct applicant -> invited | Cycle policy On, current attempt/document; scheduled binds active same-cycle assignment |
| Invited | Applicant requests entry -> waiting | Own identity; no completion |
| Waiting | Counselor admits -> in_progress | Server-enforced online admission |
| Waiting/in_progress | Counselor declines/removes | No invented outcome; removed applicant may request entry again while permitted |
| In_progress | Counselor submits existing outcome -> outcome_recorded | Decision receipt and discussion attestation; no auto-handover |
| Invited/waiting/in_progress | Authorized end/cancel/revoke -> closed_without_outcome | Admission revoked with actor/reason; no fabricated decision |
| Outcome_recorded | Counselor ends -> closed_with_outcome | Media closure only; preserves decision |

Disconnection records nonauthoritative UI presence only. Reconnection returns to admission policy, not a second automatic decision. Outcome must attest actual discussion and identify the pinned document; a decision form cannot claim a different encounter or stale current sheet. New follow-up consultation is a new encounter with its own receipt. No-show/session completion closes unused encounters and active bookings with explicit terminal scheduling outcomes, never `consulted` without a decision. If an appointment is cancelled after an outcome, preserve the completed encounter and decision; cancellation does not erase them.

Scheduled online joins require a published noncancelled same-cycle assignment, current On policy, positively proven media readiness, counselor-created encounter and current scheduled window. Direct online starts require On policy and use the configured bounded TTL. End/cancel/Off denies new joins; termination is reported pending until control-service acknowledgement. No hidden grace window or exception configuration.

### 12.3 Media admission and close adapter

Use only an audited, authenticated media admission/control path. Every request checks live encounter, current policy On, counselor/applicant identity, interval, cancellation and generation. Timeout/failure denies admission; no stale allow cache. JWT verification is mandatory with `allow_empty_token=false`. `media_ready` requires positive proof that configuration and admission/control prerequisites work; configured URL/key alone is insufficient. If a close request is not acknowledged, retain pending closure state and truthful UI copy; never claim occupants were disconnected.

On explicit end/cancel, commit the NEXIAM closed state and generation invalidation first; synchronously attempt an authenticated, request-ID-bound media close adapter that terminates conference occupants. Persist pending/acknowledged/failed closure evidence on the encounter, reuse the request identity for existing queue redelivery, and show 'access closed; media disconnect pending' until server acknowledgement. Provider outage cannot restore admission, fabricate consultation completion or claim everyone disconnected. The adapter acknowledges only after actual room termination; tests cover invalid callback auth, join denial during outage, copied token rejoin, close failure/ack and host disconnect. This is the required narrow server integration, not a new persistent-ban or generic retry subsystem.

### 12.4 Schedule event identity

Introduce dedicated `schedule_generation` on consultation sessions, separate from general optimistic `version`; increment only on relevant published schedule/medium/counselor/window/capacity/availability changes, not unrelated note edits. Persist the generation on appointment occurrences. Canonical proposed events: `consultation.appointment_confirmed.v1`, `.appointment_changed.v1`, `.appointment_cancelled.v1`, `.reminder.v1`, `.direct_invited.v1`, `result.paper_ready.v1`, `result.digital_issued.v1`; register and provision matching template slots and worker validity rules. Existing consultation publication becomes an availability invitation, not another appointment confirmation. Cancellation notice validity checks the cancelled assignment and its recorded cancellation generation, not a rule demanding an active assignment, so the correction can actually send.

### 12.5 Assistant and fixture cutover

Current Assistant proposals remain outside online start and media mutation authority. Decision records resolve F2F/encounter server-side; online outcome requires a previously created human-started encounter and human discussion attestation. No exception policy mutation or caller-provided medium is exposed. A proposal never proves a call occurred.

Physical print/handover attestations, media credentials/admit/remove/end and encounter presence remain human-controlled, not new model mutation tools. Existing scheduling proposals do not choose medium or create encounters. Setup toggle mutation is outside assistant authority. A proposal never proves a call occurred.

Named fixtures to migrate: `system/app/Testing/Seeders/Stages/SeedConsultationStage.php`, `SeedProgramStage.php`, `SeedEnrollmentStage.php`; `system/database/seeders/ConsultationDemoSeeder.php`, `AdmissionSupportDemoSeeder.php`, `ApplicantPortalDemoSeeder.php`, `JourneyFixtureSeeder.php`; `system/app/Console/Commands/Demo/StageCommand.php`; `system/tests/Support/E2Helpers.php` plus named affected test-local helpers. Demo URLs/help must match real routes and stage prerequisites. Seed software-generated/confirmed/issued facts explicitly with test provenance; never call them real printer/call evidence.

One canonical readiness result returns the exact current document ID/revision, finalized snapshot state, generated-format readiness, physical-confirmation state, issued channels and encounter-specific decision eligibility. `AttemptResultReadiness`, evaluators, lookup, scheduling pools, workspace, actions and assistant projections consume it; do not keep `ready OR released`, ready-document-as-printed or any-history-print fallbacks. Scheduled outcome receipt does not imply overall session completion, and completed session does not imply each assignment was consulted.

## 13. Review closure and implementation status

The earlier reviewer closed CPR-01–CPR-06 and the then-current §2.1 Setup amendment underwent focused review of REV-2.1-01 through REV-2.1-05. Those reports document the superseded target-exception design; they do not approve or prove the revised simple-toggle/explicit-start scope. Preserve the original review and audit reports as historical evidence. The current authority is the revised proposal/design/spec/tasks and its new unchecked task section. No runtime, Jitsi admission/close, printer, seed, test, or browser completion is claimed.

The user has approved implementation of the revised scope. The owning OpenSpec contains the revised toggle/start contract and a new unchecked implementation task section. Historical broader tasks and audit reports remain open unless individually proven. Actual runtime acceptance, Jitsi admission/close capability, printer evidence, seed readiness, tests and browser checks are not claimed complete by this plan.
