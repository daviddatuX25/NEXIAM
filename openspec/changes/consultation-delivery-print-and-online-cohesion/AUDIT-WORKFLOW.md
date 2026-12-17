# Consultation delivery, printing and online workflow audit

Date: 2026-10-04. Owning change: `consultation-delivery-print-and-online-cohesion`. Verdict: **NOT complete; do not treat the checked P0–P7 tasks or HANDOFF completion statement as acceptance evidence.** This is a read-only source audit and proposed repair contract, not permission to implement or redesign counseling. Only this assigned report was written. No tests, builds, linters, formatters, migrations, seeders or runtime gates were executed by this auditor.

## Evidence classification and present browser limitation

- **STATIC** means the named source/symbol was inspected; it does not mean a request, transport, physical printer or real call succeeded.
- **OBSERVED, parent-reported**: the main investigator reports authenticated GET `/setup/consultation-policy` and `/consultation/encounters/1` both returned HTTP 500 at `HandleInertiaRequests:91` because `App\Support\Navigation\StaffNavigationBuilder` was not imported. The parent captured actual desktop/mobile response screenshots. Those show the current failure, not a successfully rendered setup or call page. Screenshot paths and network details belong to the parent's browser evidence artifact; this auditor did not manufacture or independently recapture them.
- **OBSERVED, user-reported**: “key is too short” is ground truth. It was not deliberately re-executed. The parent owns effective secret-length diagnosis without exposing secret values. **STATIC**: `config/jitsi.php` has a short development signing default (28 bytes), and `JitsiTokenService::issue` passes the configured key directly to HS256 signing. A length-only configuration diagnosis and shared app/media secret repair are required; no claim is made here about the effective runtime secret or that increasing its length completes media integration.
- **OBSERVED, parent-reported**: no Jitsi instance is running and the default media host is `meet.local`. The separate companion compose file is not evidence of deployment or two-device audio/video.
- Normal F2F pages and their decision interface must remain untouched. The approved exception is a separate online call view. Existing applicant privacy remains: no unissued scores are disclosed to applicants merely because an online exception exists.

## 1. Complete task coverage (all 43 P0–P7 checkboxes)

Statuses: **Present** = statically present for the bounded task, not runtime-qualified; **Partial** = present but violates part of the contract; **Missing** = no corresponding implementation at the inspected dispatch/caller; **Unverified** = proof required but not exercised. Paths below are relative to `system/` unless prefixed `docs/` or `openspec/`.

| Task | Requirement / actual evidence | Audit status and gap |
|---|---|---|
| 0.1 | Owning proposal/design/specs/tasks/TRACEABILITY/IMPLEMENTATION-CONTRACT/HANDOFF exist | Present planning artifacts; completion assertions are contradicted below. |
| 0.2 | `docs/greenfield-foundation/12-requirements-traceability-matrix.md` REQ-REL-001–006, REQ-DOC-004, REQ-COMM-001; `docs/legacy-reference/08-e2-connected-slice-trace.md` | Partial: promoted requirement extensions exist, but TRACEABILITY names nonexistent target paths and tests. Reconcile actual adapters/symbols, not just IDs. |
| 0.3 | `docs/epics-and-stories-e2.md` E2-S13–S16 | Present story extensions; their online/portal/handover GWT criteria are not met by source. |
| 0.4 | Approved plan §2.1 and §§4–12 contain founder no-disruption and reviewer contracts | Present baseline; several checked tasks implement less than this baseline. |
| 1.1 | Migrations `120000`, `120100`, `120200`, `120400`, `120500`, `120600` add pointer, snapshot, receipts, channels, encounters, job document link | Partial: additive fields/indices exist; legacy reconciliation incorrectly infers physical handover from mode; session/assignment generations absent. |
| 1.2 | `Models/Release/ResultDocument.php`, `Models/ResultSheet/ResultDocumentPrintReceipt.php`, attempt pointer | Partial: models expose fields but do not make snapshot/template immutable; successor/version provenance is not established by preparation. |
| 1.3 | Actual preparation is `Release/Actions/PrepareResultDocument::handle`, not the listed `ResultSheet/Actions/...` | Partial: payload and source bytes captured; render policy is not fully frozen, normal renderer still reads live inputs/template, predecessor and document version not populated. |
| 1.4 | `Consultation/Support/AttemptResultReadiness::isReady` | Partial: boolean latest active exam + ANY ready document; no current document/version, generated formats, print evidence, issued channels or encounter eligibility DTO. |
| 1.5 | Task names `tests/Feature/ResultSheet/ResultDocumentAuthorityTest.php` | Missing named test file in inspected tree; no executed immutability/successor/stale-proof evidence. |
| 2.1 | `RequestResultSheetPrint::handle` accepts document IDs and queues items | Partial: release-ID guessing shim remains; unknown IDs silently dropped; active template replaces document template; no exact command-key/revision contract or per-item scope preflight. |
| 2.2 | `ConfirmPhysicalPrintAction`, `MarkResultSheetsPrinted`, request | Partial: append confirmation/correction rows and paper-ready producer exist; reason/key optional, evidence revision not expected, legacy timestamp writer retained, readiness restoration dedupe broken. |
| 2.3 | `FillAndConvertJob`, `AssemblePrintJob`; `RenderPrintJob` delegates to these | Present bounded manufacturing independence: normal rendering writes artifact readiness, not physical receipt. Frozen rendering is still broken. |
| 2.4 | `ReleasePrintController::request/markPrinted` | Partial: request is JSON 202; confirmation returns redirect/count, not exact receipts/rejected document IDs or partial-batch contract. |
| 2.5 | `ResultSheetPrintedTrackingTest.php` | Partial: tests still assert release timestamp toggling; no named coverage of all correction/current-version/scope/batch outcomes. None executed here. |
| 3.1 | Policy/exception/encounter and channel migrations | Partial: no snapshotted policy/exception/document linkage on encounters/assignments; no generation on sessions/assignments; unsafe legacy inference. |
| 3.2 | Actual `ConsultationPolicy`, `ConsultationOnlineException`, `ConsultationEncounter`, `ResultRelease` | Partial: model names differ harmlessly, but lifecycle/provenance fields are missing, not merely renamed. |
| 3.3 | `ManageConsultationPolicyAction`, `ManageConsultationOnlineExceptionAction` | Partial: scoped enable/create/revoke with cycle mutex and overlap validation; no session preview/confirm/reconfigure, no disable/revoke closure, no mandatory verified host, no payload-bound replay. |
| 3.4 | `Release/Actions/RecordConsultationDecision` | Partial: removes global mode and auto-release, creates F2F encounter; stale/historical print fallback remains; any active online encounter bypasses print without admission/host/document/discussion proof. |
| 3.5 | `SetGuidanceProgramPool`, `OpenProgramFollowUp` | Partial: pool uses ready + advised; separate follow-up STILL requires release. Selection/enrollment/protected gates retain issuance requirements but consume any-current-release predicate rather than exact current issuance. |
| 3.6 | `ReserveConsultationSlot`, `ReservationGuard` | Partial: cycle mutex and virtual-capacity branch present; queries nonexistent session `institution_id`; no effective snapshot; roomless sessions cannot be created through ordinary required-room schema/form. |
| 3.7 | `CompleteConsultationSession::handle` | Partial: marks open online encounters closed/pending; does not terminalize unfinished assignments, invoke media termination, rotate generation or enqueue closure recovery. |
| 4.1 | Search migrations/models/actions for `schedule_generation` | Missing on consultation sessions/assignments; only encounter field exists. |
| 4.2 | `Notifications/Templates/CommunicationTemplateRegistry` and provisioning consumer | Missing new canonical consultation/paper-ready/digital-issued slots; registry retains only consultation publication/reservation slots. Dispatcher does not resolve new event templates. |
| 4.3 | `NotificationBusinessValidity::isCurrent` -> worker claim/pre-send | Partial: paper-ready and digital-issued checks exist; consultation events use default true, so schedule changes/cancellation cannot suppress them. |
| 4.4 | `PublishConsultationSession`, `AssignApplicantToConsultationSession`, `CancelConsultationSession`, reservation/reassignment | Missing canonical confirmed/changed/cancelled/reminder/direct-invited producers and generations; old publication/slot-reserved notices remain. |
| 4.5 | Task names `tests/Feature/Notifications/ConsultationDeliveryNotificationsTest.php` | Missing named test file; no exercised event/generation/channel/template acceptance. |
| 5.1 | `config/jitsi.php`, `docker/jitsi/docker-compose.jitsi.yml` | Partial: separate pinned-tag four-service companion exists, not in root compose; no custom module implementing admission/control endpoints, no explicit empty-token/affiliation validation proof or deployed image digest. Runtime absent (parent). |
| 5.2 | `JitsiTokenService::issue` | Partial: room/opaque user/role/expiry claims; absent encounter/institution/generation claims; short default signing key; role accepted from service caller without additional domain validation. |
| 5.3 | `ConsultationMediaController::admissionCallback`, `JitsiMediaAdapter::verifyAdmission` | Partial: authenticated callback source exists; companion does not wire a Prosody consumer to it; live checks omit active exception state/window/generation and scheduling state. |
| 5.4 | `JitsiMediaAdapter::terminateConference`, close controller | Partial: generic authenticated HTTP post; no implemented companion receiver, request identity, durable failed/pending closure or recovery; closes domain AFTER provider success. |
| 5.5 | `ConsultationMediaController`, `ConsultationEncounterController` | Partial: show/token/close only. No invitation command, waiting/admit/remove transitions or authoritative online outcome contract. |
| 5.6 | Task names `tests/Feature/Consultation/OnlineEncounterSecurityTest.php` | Missing named security test file; real copied-token/lobby/close proof absent. |
| 6.1 | `Release/PrintBatch.svelte`, `ResultSheet.svelte`, `ResultSheetBulk.svelte`, confirmation dialog | Partial: document payload selection is present; previews render current live data/template, correction response is not per-item and confirm errors not reliably surfaced. |
| 6.2 | Setup consultation policy view and backend actions | Partial source exists, but actual authenticated page HTTP500 parent-reported; no preview/confirm for affected booking conversion or active-access shutdown. |
| 6.3 | Actual `Consultation/OnlineEncounter.svelte` + controller | Partial: call iframe/sidebar exists; decision is a Link away, not embedded modal; no server-backed waiting/admission state; current request HTTP500 parent-reported. |
| 6.4 | `Release/Index.svelte`, routes and `ReleaseController`; searched `DeliverModal` | Missing handover/portal issuance UI and HTTP adapter. `DeliverResultAction` exists but ordinary release route still invokes old action. |
| 6.5 | `Applicant/Portal.svelte`, `ApplicantPortalProjection`, portal controller/routes | Missing own-sheet view/download adapters and portal-channel gate. UI still consumes old mode/live profile; online call entry props are never supplied. |
| 6.6 | Ordinary `ApplicantAdmissionSupport.svelte` form and normal scheduling surfaces | Bounded preservation is visible: no routine medium/handover/host fields introduced. Browser appearance not qualified; keep normal F2F behavior unchanged in repair. |
| 7.1 | @2 definitions/handlers/safety/projector registry/gateway consumers | Partial: @2 is catalog-published; F2F wrongly requires pre-existing encounter; no attestation/current-document input; pending @1 not explicitly invalidated; execution identity not propagated to either @2 handler. |
| 7.2 | `tests/Support/E2Helpers.php`, test-local result helpers | Missing canonical independent document/print/channel helpers; result print tests still pass release IDs and rely on overloaded releases. |
| 7.3 | Consultation/program stages, named consultation/portal/enrollment seeders | Partial: F2F receipts and one scheduled online encounter added; portal/enrollment seeders are not migrated and can now fail at F2F print gate; rerun does not reconcile old consultation demo; portal identity differs from encounter applicant. |
| 7.4 | Existing `ResultSheet`, `Release`, `Consultation` tests | Partial: one manufacturing-independent assertion added; `PrintJobItemsTest` still requires rendering to mark printed and release staleness to reject document jobs. Not executed. |
| 7.5 | All contracts + HANDOFF/master completion assertions | Not satisfied. Focused historical pass counts cannot prove missing routes, source validity, immutable rendering, media deployment or wrong-identity call entry. |

## 2. Normative requirement coverage (all six delta specs)

Each row names the exact Requirement heading in `openspec/changes/consultation-delivery-print-and-online-cohesion/specs/<capability>/spec.md`. These cover their happy/denied/correction scenarios, not just the headline.

| Capability / Requirement heading | Coverage and evidence |
|---|---|
| result-document-authority / Frozen Result Document Snapshot | PARTIAL: preparation captures payload/source bytes; `FillAndConvertJob:136–145` uses `forAttempt()` and live template. Renderer reads live paper/watermark/builder/DOCX source. Missing-score completeness not validated per applicant by preparation, only any finalized grading session. |
| result-document-authority / Immutable Current Document Pointer and Successor Tracking | FAIL: `PrepareResultDocument:120–146` can repoint to old matching checksum; new row has no predecessor/version; `RecordConsultationDecision:230–239` accepts any historical receipt. |
| result-document-authority / Document Artifact Manifest and Render Independence | PARTIAL: normal item job writes PDF manifest and no receipt; DOCX manifest not added. Preview remains separate live render. Applicant processing/download surface is missing. |
| result-document-authority / Scoped Access and Tamper Verification | PARTIAL: `PrintingController::resultSheetContext` scopes job downloads and digest checks; request/previews/delivery actions do not consistently scope every document. `issuePortal` verifies metadata shape, not actual file digest/size/existence. |
| physical-print-confirmation / Document-Bound Append-Only Physical Print Receipts | PARTIAL: receipt exists, actor/time/manual support exists, online and unreleased not prohibited. Confirmation can initialize missing pointer; current/evidence/command contracts incomplete. |
| physical-print-confirmation / Separation of Rendering from Physical Printing | PRESENT STATIC for normal pipeline/download: no print receipt created. Contradictory preexisting tests remain, so the test cutover is not complete. |
| physical-print-confirmation / Print Correction and Supersession | PARTIAL: correction row references predecessor; reason silently synthesized by wrapper; superseded document receipts still accepted by F2F decision. |
| physical-print-confirmation / Batch Confirmation Scoping and Idempotent Replay | FAIL: redirect/count rather than authoritative HTTP200 item receipts; optional command key; per-item transactions can commit a prefix then throw; no explicit rejected IDs; scope lacks cycle; changed correction reason/job-item not payload-bound. |
| result-delivery-channels / Attributable Multi-Channel Result Issuance | PARTIAL action only: `DeliverResultAction` supports distinct physical/portal rows but no ordinary HTTP/UI caller. Old HTTP writer makes null-channel receipts and demotes all channels; migration infers channels from mode. |
| result-delivery-channels / Physical Result Handover Attestation | FAIL end-to-end: no delivery surface/attestation request. New action checks a completed encounter/current print but takes latest decision independently; no decision-to-encounter/document binding. |
| result-delivery-channels / Authenticated Portal Access Control | FAIL: no own-document/download route; portal selects any current release by mode and computes live score profile. Applicant ownership on existing portal is present, but does not supply the new artifact contract. |
| result-delivery-channels / Retraction and Delivery Provenance | PARTIAL unreachable new retract action with reason and physical rejection; existing HTTP unrelease can retract physical ledger rows; retraction command key bound only to receipt, not actor/reason. |
| consultation-policy-and-exceptions / Setup-Governed Consultation Policy | PARTIAL: stored policy defaults F2F/off if created, scoped plan capability; no cycle provisioning default row observed; disable only changes boolean and does not close access. |
| consultation-policy-and-exceptions / Explicit Target-Scoped Online Exceptions and Precedence | PARTIAL: resolver uses attempt before session with effective interval; media resolver is different and omits revoked/window/scope predicates; no whole-session preview/confirm, assignment snapshot/generation/correction notices. |
| consultation-policy-and-exceptions / Virtual Capacity in Reservation Guard | PARTIAL: mutex + capacity callback; policy queries `$s->institution_id`, absent from session schema, thus enabled online policy is not found on ordinary session objects. Required room prevents roomless online booking surface. |
| consultation-policy-and-exceptions / Preservation of Ordinary Face-to-Face Counseling Experience | PRESENT bounded no-disruption UI shape; FAIL current print evidence; existing grouped three action tabs represent five outcomes, do not redesign their arrangement to satisfy a planning nickname. |
| online-consultation-encounter / Exceptional Online Encounter Lifecycle and Pinned Counselor Hosting Duty | FAIL: no producer for waiting/in_progress/admitted_at; only seeded invited encounter and outcome/close writes. Outcome can be recorded while invited by another decide-capable counselor without discussion proof. |
| online-consultation-encounter / Authenticated Jitsi Token Issuance and Strict Claims | PARTIAL: authenticated POST, short-lived room token; no generation/encounter/institution claims or verification. No explicit tested anonymous/affiliation boundary in companion. |
| online-consultation-encounter / Private Service Admission Verification | FAIL integration: callback route exists but no custom Prosody module consumes it; source resolver accepts revoked/not-yet-effective exception while policy enabled. |
| online-consultation-encounter / Synchronous Media Close Adapter and Session Cleanup | FAIL: provider success required before domain closure; failure leaves access open. Completion never invokes adapter/terminalizes assignments; no request-ID/durable recovery. |
| consultation-delivery-notifications / Session Schedule Generation and Decoupled Consultation Events | FAIL: absent session/assignment generations and five canonical producers. Manual assignment/cancel actions write audit only; publication/reservation use old identities. |
| consultation-delivery-notifications / Decoupled Result Readiness and Digital Issuance Events | PARTIAL: new print/portal action events, deterministic dedupe and after-commit queues; old conflated release producer remains; templates/effective channel controls not integrated; restore-after-correction misses suppressed notices. |
| consultation-delivery-notifications / Notification Business Validity and Suppression | PARTIAL: valid print/document and portal release checks consumed by worker; consultation defaults true; no reasoned document_superseded classification; no generation-aware appointment suppression. |

## 3. Prioritized findings and concrete repair requirements

### W01 — P1: Render the frozen document, not the latest applicant/template

**STATIC.** `ResultSheet/Pipeline/FillAndConvertJob:105–145` loads the job's template (pinned at print REQUEST, not preparation), then calls `ResultSheetDataProvider::forAttempt` and `ResultSheetRenderer::renderItem`. `ReleasePrintController::bulkPreview/showApplicant` does the same live data render. `ResultSheetArtifactRenderer::render` consumes snapshot data on one path but still loads a live template; `ResultSheetRenderer::renderHtml/renderDocumentItem` reads current content, margin, paper, orientation, watermark and DOCX file. Prepared source bytes are never used by the actual consumer. Change notes/recommendations or activate another template after preparation and the PDF can differ under the same document identity/checksum; subsequent manufacturing can replace the manifest after issuance. Fix one document-bound renderer consuming frozen payload AND template bytes/render policy, migrate all previews/jobs to it, and preserve previously issued bytes.

### W02 — P1: Reject predecessor print proof for a successor document

**STATIC.** `RecordConsultationDecision:230–239` tests any current receipt on the ATTEMPT, not `result_document_id=current_result_document_id` and `operation=confirmed`, and then ORs a legacy release timestamp. `PrepareResultDocument` creates a new document without predecessor/version progression or invalidating prior evidence. Confirm document N, prepare N+1, and ordinary F2F recording still passes although N+1 was never printed. Bind decisions and handovers to exact current document/revision and current confirmed receipt; reject legacy timestamp as physical evidence.

### W03 — P1: Complete the delivery HTTP/UI/portal cutover

**STATIC.** `DeliverResultAction::deliverPhysical/issuePortal/retract` has no delivery HTTP controller caller; its actual callers are a stage seeder and Xiam issuance handler. `routes/web.php:1011–1016` -> `ReleaseController::release/unrelease` -> `ReleaseResult/UnreleaseResult` still exposes overloaded mode, chooses latest ready document rather than supplied exact pointer, creates no channel and demotes every current release. `Release/Index.svelte` only links Batch Print; no DeliverModal exists. `ApplicantPortalProjection:74–79,278–314` selects any current release and live scores by mode; `routes/web.php` has no `/applicant/results/{document}` or owned artifact download routes. Complete exact document/channel/revision/key HTTP contracts, add human handover attestation on result surface, retire old writers, and serve verified private PDF only after own current portal issuance. Keep direct attachment email gated.

### W04 — P1: Do not convert legacy release mode into handover evidence

**STATIC.** `2026_10_04_120500_reconcile_legacy_print_and_release_facts.php:30–38` bulk labels all online releases portal and all F2F releases physical without checking current artifact, print audit or completed handover. Under the predecessor workflow a release could be permission BEFORE consultation and `result_printed_at` could be renderer-produced. The migration now falsely labels that as delivered paper; `ReleaseOverviewQuery` counts any current release as Delivered and `AttemptProgramFacts::isResultReleased` unlocks issuance-dependent boundaries. Reconcile only proved digital availability; mark ambiguous physical evidence legacy_unverified and require staff reconciliation. Do not retroactively create notices.

### W05 — P1: Require admitted, pinned, document-bound online discussion before outcome

**STATIC.** `RecordConsultationDecision:163–215,246–257` selects any invited/waiting/in_progress encounter for the attempt, switches to its medium, bypasses F2F print, and writes outcome_recorded. It does not check actor equals pinned counselor, admission/in_progress state, live policy/exception/interval/generation, exact document or discussion attestation. Request/controller has no encounter/document/discussion input; the controller does not forward even encounterId. Thus another decide-capable counselor can record an invited online encounter without an admitted call. Add ONLINE-ONLY server proof/attestation inputs and exact receipt linkage; ordinary F2F submission must still create its internal encounter without new fields or steps. Include encounter/document/attestation in command digest.

### W06 — P1: Keep Record Consultation in the active call page

**STATIC, also parent source-confirmed.** `OnlineEncounter.svelte:257–259` links to decision_url; `onMount` cleanup at 164–167 disposes the Jitsi API when the Inertia page changes. The target is the full `Admission/ApplicantAdmissionSupport` page (`ConsultationEncounterController:46`), not an embedded modal and not even an automatically opened decision dialog. Clicking it leaves the call, removes iframe/audio/video, and forces a second Record Consultation click. Reuse the existing decision dialog on the same online page, with stable Jitsi instance and server-only online proof. See §5; no normal counseling layout redesign.

### W07 — P1: Wire real invitation/admission and portal entry consumers

**STATIC.** `ConsultationEncounterController::show` consumes a pre-existing encounter; route/controller offers show/token/close only. No normal invitation POST creates it. `ConsultationSessionDetailQuery::forShow` emits no online entry/encounter action; AdmissionSupportController emits no encounter props. Portal UI requires `appointment_active && active_online_encounter?.id` or exception encounter, but `ApplicantPortalProjection::for` supplies none of those fields and `ApplicantPortalController::dashboard` only spreads that projection. Therefore even the correct applicant cannot discover the call in the portal. Add scoped applicable exception/valid invitation props, POST invitation from conditional appointment action, canonical direct/scheduled notices and server waiting/admit transitions. Do not infer entry from result release mode.

### W08 — P1: Enforce live exception/generation and close access before provider I/O

**STATIC.** `JitsiMediaAdapter::accessWindowEnd:104–140` checks policy enabled, then finds any target exception without institution/cycle/status/effective_from predicates; revoked and future exceptions can pass. JWT contains no encounter/institution/generation. Callback does not check assignment/session cancellation or generation. `ConsultationMediaController::closeEncounter:102–123` calls termination first, returns 502 without closing domain on failure, and only then persists terminal state. `ManageConsultationPolicyAction` disable and exception revoke do not invalidate encounters or disconnect occupants. Fix one shared effective resolver and snapshot fence, commit closed state/new generation first, persist request-ID pending/failed/acknowledged media close and retry the real adapter. No client lobby toggle or role option replaces server authority.

### W09 — P1: Implement the media-side callback and control receivers

**STATIC.** `docker/jitsi/` contains only `docker-compose.jitsi.yml`. It mounts `./prosody-plugins-custom` but supplies no custom module or configuration linking it to `/consultation/internal/jitsi/admission`; no service consumes `JITSI_CONTROL_URL`. Four pinned-tag containers and an application callback method are not a fail-closed media integration. Parent reports no deployed service. Implement the approved narrow Prosody admission/close module, pin configuration/digest, forbid empty/anonymous JWT and enable verified affiliation/lobby semantics before any media success claim. Real two-identity/two-device proof is a later parent-owned gate, not fabricated here.

### W10 — P1: Terminalize unfinished assignments and actually close rooms on completion

**STATIC.** `CompleteConsultationSession:47–63` marks encounters closed_without_outcome/media_close pending but never calls adapter or recovery and never transitions active unconsulted assignments. The completed session can leave a candidate's active assignment occupying the one-active-per-attempt constraint and a connected room not terminated. Complete under agreed mutex/session/attempt lock order, preserve recorded outcomes, terminalize unfinished bookings honestly, and dispatch/attempt durable media closure after state fencing.

### W11 — P1: Finish every notification producer and consuming dispatch branch

**STATIC.** All five canonical consultation event names are absent from real producers; session/assignment generation columns are absent. `AssignApplicantToConsultationSession` and cancellation only audit; publication and reservation use old event names. `NotificationIntentDispatcher::resolveTemplate:115–120` maps admissions accepted, exam publication and old online result release only, so new paper-ready/digital-issued messages bypass editable template versions. Registry lacks their new slots; `NotificationBusinessValidity::isCurrent:13–18` defaults every consultation event true. No consultation reminder scheduler/policy exists; `routes/console.php:11–14` schedules EXAM reminders only. New print/digital producers hardcode in-app/mail instead of effective controls. Implement registry/provisioning, shared frozen template resolution, all assign/reserve/manual/cohort/reassign/change/unpublish/cancel/direct-invite producers, dedicated schedule generations, consultation effective offsets/channels/timezone and validity dispatch branches. Reading only emitters is insufficient: worker -> validity and dispatcher -> resolver were traced.

### W12 — P2: Recover paper-ready notices after correction instead of deduping them away

**STATIC.** `ConfirmPhysicalPrintAction:128–135` event ID is only attempt/document. `NotificationIntentDispatcher` unique insertOrIgnore keeps old deliveries forever. If a first confirmation's queued notices become superseded after correction, restoring valid print confirmation inserts no new rows and no notice is enqueued. Implement plan §5.1 readiness generation with per-channel delivered history: already delivered channels remain deduped; superseded-before-send channels receive a new valid occurrence. Preserve prior attempts rather than resetting delivery history.

### W13 — P1: Scope document print/delivery before mutations, not only downloads

**STATIC.** `RequestResultSheetPrint::handle` uses `decide(actor, capability, [])`, selects arbitrary documents and never compares their institution/cycle with actor. `ReleasePrintController` uses capability-only checks for batch/preview, not session tenant; single preview checks session membership but not actor scope. `DeliverResultAction::authorize:339–346` likewise receives no resource. New @2 release handler resolves arbitrary attempt/document IDs; gateway scope checks actor vs invocation institution, not target institution (`AssistantToolGateway:143–151`). A decide/release-capable Institution A actor can submit Institution B target IDs to the handler/action; downstream own-download denial does not undo an unauthorized issuance or notification. Scope each target freshly with office/institution/active-cycle and ownership before writing; do not assume generic capability middleware provides resource scope. Confirmation action already supplies institution but omits cycle.

### W14 — P2: Replace print ID guessing and redirect-only partial batches

**STATIC.** `RequestResultSheetPrint:45–61` converts unmatched DOCUMENT IDs to release IDs and silently drops unknown IDs. A deleted document ID equal to a live release ID can print the wrong document, and mixed valid/unknown requests pretend success. `MarkResultSheetsPrinted` commits each item independently but throws on later error with no list of the committed prefix; reason/key optional and replay digest does not cover reason/job-item/expected revision. `ReleasePrintController::markPrinted` returns only redirect/count. Accept document IDs only, required payload-bound key plus expected revisions; return exact committed/rejected IDs/receipts and preserve errors in UI. Delete the release-ID compatibility branch after callers migrate.

### W15 — P2: Reconcile readiness/follow-up and preserve selection/enrollment privacy

**STATIC.** `AttemptResultReadiness` uses any ready document, `ConsultationDecisionEvaluator` keeps ready OR released, `ConsultationReadyPoolQuery` excludes ANY historic approve/modify/override/refer instead of latest decision, `OpenProgramFollowUp:57–59` still requires release, lookup resolves only attempt exception (not assignment session), and support only exposes a mislabeled boolean grading_finalized. Pool action was correctly moved to ready + latest advised and retains quota/selection guard; do not weaken it globally. Keep `SelectionGuard`, `StampAttemptEnrolling`, `EnrollmentStampingEvaluator`, `ProgramHead/Support/ProtectedViewGuard` issuance prerequisites, but make `isResultReleased` mean proved CURRENT issuance rather than any is_current row. Consolidate canonical readiness and document/print/channel/encounter eligibility projection, keeping scheduling-ready distinct from decision-ready.

### W16 — P2: Finish @2 assistant payload and confirmation cutover

**STATIC.** `CapabilityDefinitions:878–881` and decision handler require encounter_id for ALL decisions, although ordinary F2F encounters are only created inside the outcome action. Online schema has no exact document/revision/discussion attestation. New @2 tools are present in catalog/projector/safety tiers; @1 channel lists empty correctly remove new exposure, but pending proposals are not explicitly migrated/invalidated with a reason. `AssistantToolGateway::RECEIPTED_ACTION_TOOL_IDS` omits both @2 tools; `ProposalService::extractCommandInput` only injects stable execution key for exam reservation. Release @2 handler requires idempotency_key although schema makes it optional, so valid proposals without it fail confirmation; decision handler invents random key when omitted. Fix execution identity across producer -> catalog -> preflight -> proposal confirm -> action, resolve F2F encounter internally, bind online exact facts, and invalidate incompatible pending @1 proposals while preserving completed receipts. Frontend @2 catch-all still renders generic Review changes/Changes saved (no silent drop); update labels as part of caller migration, not as a security finding.

### W17 — P1/P2: Deliver reproducible demo identities and migrate every seeder

**STATIC.** `ConsultationDemoSeeder:61–66` returns immediately if CONS-TODAY-01 exists, before adding new policy/exception/encounter. Existing developer databases running the advertised command never gain the feature. Its one online candidate is Juan (`cons.pending@nexiam.test`, birthdate 2004-05-15), already printed, scheduled; it does not pin his applicant login. `ApplicantPortalDemoSeeder` binds PORT-ONLN to a DIFFERENT identity (`demo.portal.online@nexiam.test`, 2003-09-25), so that login must not be used for Juan's encounter. Portal seeder prepares then invokes decision with no print receipt before any release; current action defaults F2F and rejects it. `SeedEnrollmentStage:167–192` still changes obsolete admission.release_mode around a no-print/no-encounter decision, so it also cannot traverse the changed gate. `SeedConsultationStage`/`SeedProgramStage` have new synthetic receipts, but no complete direct online, untouched neighboring F2F, revoked invitation, portal issued/retracted, superseded/foreign matrix. Reconcile desired fixtures on rerun; pin credential for the exact encounter applicant; populate all independent axes honestly and tag synthetic proof as software-only. Do not bypass ownership to make PORT-ONLN join somebody else's call.

### W18 — P2: Correct verification claims and migrate contradictory test callers

**STATIC.** The three named new tests for document authority, delivery notifications and online security are absent. `PrintJobItemsTest:32–82` still expects rendering to mark legacy release timestamps and deactivating a release to stale a document print item. `ResultSheetPrintJobTest:107–155` still passes release IDs. `ResultSheetPrintedTrackingTest` tests timestamp toggles, not full receipt/version/correction scope. HANDOFF/master claim P0–P7 complete with only a narrow pass list; source proves omitted integration. Replace obsolete callers/assertions without narrowing acceptance. Parent must independently exercise required gates AFTER authorized implementation; no test pass is claimed by this report.

## 4. Admission boundaries and privacy disposition

| Consumer | Required disposition | Actual static state |
|---|---|---|
| Staff scheduling/lookup/pools | accepted + current finalized/prepared; no release/print prerequisite | Scheduling uses any-history ready document; current/printed and latest-decision facts disagree across queries. |
| Normal completed F2F outcome | current confirmed physical print, no prior handover/release | Any attempt receipt OR legacy timestamp accepted; must fix without adding UI inputs. |
| Exceptional online outcome | active admitted pinned encounter, current document/discussion attestation; no print/release | Any active invited encounter accepted; protected proof missing. |
| Guidance default/program pool | accepted + prepared + latest advised, quota atomic, no forged acknowledgement | New pool ready guard is present; standing selection and FCFS quota preserved. |
| Guidance separate follow-up | consultation readiness + latest advised; preserve PH authority/enrollment limits | Old release prerequisite remains and fails no-release counseling follow-up. |
| Applicant choice/acknowledgement | retain approved actual-issuance and pool/decline/quota rules | SelectionGuard retains release/advised/freeze; any-current-release predicate is too weak. Do not globally remove release checks. |
| Registrar enrollment | retain finalized/current issuance/advised/quota and stamp/slip rules | Evaluator and StampAttemptEnrolling retain checks but same weak issuance predicate. |
| PH protected projection | retain issued/protected tier scope and audit; not raw sheets | ProtectedViewGuard still requires release. Needs current-proven-issuance semantics, not blanket disclosure after consultation. |
| Applicant call view | own identity; no unissued scores | Encounter controller sends score_summary ONLY to counselor; this is a useful privacy boundary to preserve. |
| Applicant portal/own-data assistant | own currently issued portal sheet; no mode/any-history fallback | Portal still live mode profile; own-data assistant only says any release exists, not exact current portal availability. |

## 5. Same-page Record Consultation solution (proposal only)

### Existing reuse seam

There is no standalone DecisionModal component in the inspected tree. Actual logic/markup is inline in `Admission/ApplicantAdmissionSupport.svelte`: form/init and branch helpers at 160–269; `submitDecision` at 297–359; dialog at 1030–1195. It implements five outcome semantics through grouped Endorse Program / Refer to Dean / Defer Session controls. Preserve that real interface and vocabulary; do not invent a different five-card layout.

The smallest maintainable seam is an extracted decision dialog/form component with existing markup and behaviors unchanged for the normal workspace, reused by the exceptional online call view. An extraction is a later authorized implementation, not an edit performed here. If a separate consumer projection endpoint is needed, reuse `AdmissionSupportController::supportJson` for authorized staff and add exact scoped attempt/program/online proof props to the call page, not the entire normal workspace embedded alongside video.

Component contract: attempt identity; existing staff-only support/preferences/pool/history; available active scoped program choices; open/onOpenChange/onCommitted; explicit ONLINE context when provided. The existing F2F caller passes no medium selector, handover, mandatory host or new step and gets identical dialog/form behavior. Online context is a server projection containing exact encounter/document/revision/status/authorization, not browser-selected authority. Normal page layout/action labels/mobile dock remain unchanged.

### Payload and error contract

- Approve: first preference (or existing fallback) as default; primary + unique alternates with existing preference/guidance_option basis and order; optional notes and pool reason.
- Modify: chosen different default; same primary/alternate pool contract; optional existing consultation notes.
- Override: chosen default/pool plus required institutional justification; quota is still enforced.
- Refer: target program and mandatory referral reason ONLY; no default/pool fields; preserve follow-up/decline/successor-pool rules.
- Defer: mandatory pending-items notes ONLY; no pool/referral payload; preserve active-selection/enrollment guards.
- Online-only additions: exact encounter ID and current document ID/revision plus explicit human actual-discussion attestation. Server freshly verifies in_progress/admitted_at, pinned counselor, active resolved policy/exception and current generation/window. A proposal or iframe event cannot assert the discussion occurred.
- Same stable idempotency key survives a timeout/unknown outcome retry; changing the intended command after conflict creates a new reviewed key. The backend digest includes encounter/document/attestation and all branch fields.
- Preserve existing client errors and field errors (`default_program_code`, indexed `pool_options.*`, notes/target/referral) and add inline online proof/version/authorization errors. Domain failure stays in the modal; inputs and active call remain. Successful recording is an outcome receipt, not print/handover, applicant acknowledgement, call end, email success or enrollment.
- Do not use the current Inertia redirect to a different page. An authorized JSON adapter (or genuinely same-page Inertia response) must return the committed decision/encounter/readiness/pool summary while keeping the call page component and iframe mounted. Revalidate the action once; do not add a competing decision writer.

### Proposed desktop interaction (ASCII, not a screenshot)

    +--------------------------------------------------------------------+
    | Online consultation - Juan                [Call connected] [Back]  |
    +------------------------------------------+-------------------------+
    |                                          | Applicant overview      |
    |          Existing Jitsi iframe           | staff-only score summary|
    |          stays mounted throughout        | [Record Consultation]   |
    |          audio continues during modal    | [Admit waiting applicant]|
    |                                          | [Mute participants]     |
    |                                          | [Remove] [End Conference]|
    +------------------------------------------+-------------------------+

    +---------------- Record Consultation Decision ----------------------+
    | Choose advising outcome for Juan (existing controls unchanged)      |
    | [Endorse Program] [Refer to Dean] [Defer Session]                   |
    | Existing preferred/chosen degree, override, alternates or reason   |
    | Online discussion confirmation (online context only)               |
    | Field/domain conflicts appear here; video remains behind dialog    |
    |                                         [Cancel] [Save Decision]   |
    +--------------------------------------------------------------------+

On mobile, use the existing dialog's scrolling/accessibility/focus behavior over the SAME call page. Switching visible call/summary panels or closing the modal must not unmount iframe, dispose API or lose the form. No new navigation/dock changes to ordinary F2F.

### Sample in-call states

| State | Staff interaction / truth |
|---|---|
| Invite not yet opened | Scoped applicable exception exposes conditional POST Open online consultation on appointment/direct context; no normal F2F media button. |
| Connecting/token or device failure | Honest inline Connecting / Call unavailable with safe error; no consulted/outcome claim; controls not enabled merely because SDK object exists. |
| Applicant waiting | Server status waiting; Admit targets owned waiting identity and commits admitted_at/in_progress before media grant. Never fallback to Toggle lobby. |
| Discussion active | Live video plus staff-only current document/score facts; Record Consultation enabled only for pinned eligible counselor. Applicant does not get unreleased scores. |
| Decision dialog open | Video/audio remains mounted; existing branches/pool fields; online-only discussion proof. Cancel closes modal only. |
| Saving | Disable duplicate Save; keep call usable; stable command key; do not dispose media or claim notification provider success. |
| Validation/conflict | Preserve form, show exact field or stale document/exception/assignment message; refresh authorized facts without replacing call component; force review for changed target. |
| Request timed out | Show Outcome unknown, retry same key / retrieve receipt; do not fabricate success or create second decision. |
| Recorded | Show authoritative outcome and pool summary; meeting stays active until explicit End Conference; no handover or portal issuance fabricated. |
| Disconnected/reconnecting | No automatic consulted flag; reconnect same permitted encounter through server admission. Retain draft input; window/revocation can deny. |
| End requested/provider unavailable | Domain access closed first; show Access closed, media disconnect pending/failed; no claim all occupants disconnected until acknowledgement. |
| Closed with outcome | Preserve immutable receipt; deny new tokens, no revival on policy re-enable; historical receipt visible to authorized staff. |

Mic UI currently always executes `muteEveryone` yet changes label to Unmute participants (`OnlineEncounter:135–139`): do not pretend that unmutes everybody or force remote microphone on. Use truthful mute state/copy and participant-controlled unmute. Removal currently invokes iframe kick only; server policy must handle a permitted re-knock without permanent-ban invention. Admission fallback toggling lobby is not authorized admission and must be removed from the exceptional controls. Both are media fixes, not ordinary F2F interface changes.

## 6. Full plan acceptance disposition

| Plan §10 acceptance family | Static disposition / proof still needed |
|---|---|
| Unreleased/online current documents can print; stale/foreign/unfinalized denied | Positive source branch exists; unknown-ID alias/scope/current-readiness denial incomplete. |
| Generation/preview/download/partial assembly never physically prints | Normal job path no longer stamps receipts; retained timestamp wrapper/tests conflict, real printer proof absent. |
| Once-per-document/replay/correction/reprint/successor/no-backfill notices | Basic dedupe/pointer validity present; restoration generation, successor proof and migration provenance missing. |
| Print vs actual physical handover independent and replayable | New action distinct but no staff delivery adapter/attestation UI; legacy writer undermines ledger. |
| Own current portal sheet, retraction, no unapproved email attachment | Download endpoint missing; old release producer still carries document attachment snapshot. |
| Scheduled/direct x F2F/online; no release/print prerequisite online | F2F source supported with weak evidence; one seeded scheduled online only; invitation/admission/decision integration missing. |
| Manual/cohort/reservation/reassignment/change/cancel/unpublish/reminder generation notices | Canonical producers/generations/reminders absent, worker catch-all admits stale consultation events. |
| Latest defer/referral/PH decline consistency and pool/quota/enrollment | Pool action latest-advised and locks present; any-history ready-pool filter, separate followup gate and issuance predicate inconsistent. |
| Cross-institution/cycle/attempt/host/privacy and copied-token denial | Job downloads scoped and call applicant ownership checked; action/previews and live media fences incomplete. |
| Payload-bound replay and PostgreSQL lock protocol | Several actions use cycle mutex; confirmation/delivery/old publication/cancel/revoke do not all share prescribed order/key/version; no concurrency test exercised. |
| Leave/end/disconnect/device/mute truth | No auto outcome on disconnect, useful; SDK events lack structured device/error state; mute label/admit toggle falsehood, close ordering fail. |
| F2F unchanged with online off; provider outage not blocking normal pages | No new normal fields observed; current shared middleware runtime failure blocks parent browser proof. |
| Targeted exceptions/session preview/overlap/scope/applicant medium rejection | Scoped resolver/create overlap validation useful; no session preview/generation/snapshot/explicit booking reconfiguration. |
| Disable/revoke copied credentials and close active rooms; never revive | Boolean/status mutations only; media resolver ignores revoked state and no room closure. |
| Host/window/virtual capacity from Setup; F2F capacity preserved | Host optional/unverified, media windows not effective, session policy lookup wrong attribute; no roomless contract. |
| Data migration rehearsal and clean caller cutover | Unsafe mode backfill, aliases/timestamps/old release writers/seeder/global-mode callers retained; no rehearsal executed. |
| Developer-readable seeds/logins/recreate/feature URLs | HANDOFF gives commands but wrong applicant identity and no complete four-path/state matrix; rerun no-op on old fixture; static fresh-seed gate failures. |
| Focused suites/build/browser/two-device/Mailpit/printer evidence | Historical narrow counts only. No verification executed by auditor; parent actual browser failure and unavailable Jitsi are explicit blockers. |

## 7. Prioritized proposed solution and parent handoff

1. **Unblock observed page ingress and signing configuration with their owners.** Fix the concrete middleware import and validate effective signing LENGTH/config propagation without exposing secret values; preserve user-reported failure as evidence. Do not represent this as media completion.
2. **Repair document/evidence authority before further delivery.** Frozen renderer shared by preview/job/issuance, immutable predecessor/version/current pointer, strict current receipt; reject ambiguous legacy evidence; required payload-bound keys/revisions and target scope.
3. **Complete one delivery authority.** Migrate actual routes/controllers/requests/UI/portal download/retraction to DeliverResultAction, remove old null-channel/mode writers and aliases after explicit migration. Add human handover only on result surface.
4. **Complete server-owned exceptional online lifecycle.** Scoped invitation, correct applicant portal props, effective policy/exception snapshots, pinned host/admission/current-document/discussion proof, generation and fail-closed Prosody/control integration with durable closure.
5. **Reuse same-page decision modal without F2F redesign.** Extract existing dialog/branch form behavior unchanged and use in online view, keep Jitsi mounted; online proof added only to online caller. No routine medium/handover/host selectors in ordinary counseling.
6. **Finish notifications at both ends.** Registry/templates/effective controls + every producer + generation-aware worker consumers + correction restoration + workflow-scoped occurrence/recovery desk (plan capability for appointments, release capability for paper/issuance). Existing NotificationOccurrenceQuery currently groups consultation under results/preparation authority; align rather than broadening roles.
7. **Migrate @2 proposals and all fixtures/callers/tests, then let the main investigator verify.** Stable execution identity, reasoned @1 pending invalidation, exact encounter applicant credential, rerunnable complete matrix. Report corrected tasks/master/HANDOFF only with exercised evidence.

Recommended later parent-owned checks (NOT run here): snapshot/template mutation and successor stale-print feature tests; mixed scoped batch receipt/replay/correction restoration tests; HTTP physical/portal/retract/own-download integrity/privacy tests; all four medium/path branches and latest defer/referral/pool/enrollment boundaries; online invited-vs-admitted/foreign-host/revoked-window/copied-token/closure-failure tests; canonical producer/template/effective-controls/reminder validity tests; @2 confirmation replay and @1 invalidation; fresh and rerun demo reconciliation; authenticated desktop/mobile same-page modal with live iframe persistence and structured errors; pinned real two-device Jitsi lobby/admit/remove/rejoin/end and failure across networks. Software-generated/seeded confirmation is not real physical printing, and a screenshot of a 500 is not a successful call page.
