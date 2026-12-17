**Audit status (2026-10-04):** Prior all-complete assertion withdrawn. The [workflow audit](AUDIT-WORKFLOW.md) covers all 43 tasks and six delta specs; the [media audit](AUDIT-MEDIA.md) identifies missing server consumers/lifecycle and deployment proof. Reopened partial/missing/unverified tasks below must meet their original acceptance, not narrower legacy tests. Retained checks record only bounded source completion, not a current end-to-end runtime pass.

## 0. Planning, Traceability, and Contract Baseline (P0)

- [x] 0.1 Establish owning OpenSpec change `consultation-delivery-print-and-online-cohesion` with proposal, design, specs, tasks, TRACEABILITY.md, IMPLEMENTATION-CONTRACT.md, and HANDOFF.md
- [ ] 0.2 Reconcile exact promoted FR/BR IDs and legacy traces in `docs/legacy-reference/08-e2-connected-slice-trace.md` and `docs/greenfield-foundation/12-requirements-traceability-matrix.md`
- [x] 0.3 Update `docs/epics-and-stories-e2.md` with stories E2-S13–S16 extensions and GWT criteria for four medium/path combinations, physical print receipts, and channel issuance
- [x] 0.4 Reconcile §2.1 amendment in `docs/planning/consultation-print-release-implementation-plan.md` incorporating AmendmentReviewer findings REV-2.1-01 through REV-2.1-05 and CallerMap inventory

## 1. Document Authority and Print Receipt Core (P1)

- [ ] 1.1 Create additive database migrations for `admission_attempts.current_result_document_id`, `result_documents` manifest/successor fields, and `result_document_print_receipts` table in `system/database/migrations/`
- [ ] 1.2 Update Eloquent models `AdmissionAttempt`, `ResultDocument`, and create `ResultDocumentPrintReceipt` with audit and relationship definitions in `system/app/Models/`
- [ ] 1.3 Refactor `PrepareResultDocument` in `system/app/ResultSheet/Actions/PrepareResultDocument.php` to freeze applicant-safe payload snapshot, template source digest, and point `current_result_document_id` under attempt lock
- [ ] 1.4 Implement `AttemptResultReadiness` in `system/app/Consultation/Support/AttemptResultReadiness.php` returning canonical readiness facts (grading finalized, document prepared, physical print confirmed, channel issued)
- [ ] 1.5 Write unit and feature tests covering document snapshot immutability, successor pointer progression, and stale document rejection in `system/tests/Feature/ResultSheet/ResultDocumentAuthorityTest.php`

## 2. Print Workflow Decoupling & Manufacturing Independence (P2)

- [ ] 2.1 Refactor `RequestResultSheetPrint` in `system/app/ResultSheet/Actions/RequestResultSheetPrint.php` and `RequestResultSheetPrintRequest` to accept `document_ids`, decouple from `ResultRelease`, and allow unreleased/online printing
- [ ] 2.2 Implement `MarkResultSheetsPrinted` in `system/app/ResultSheet/Actions/MarkResultSheetsPrinted.php` and `MarkResultSheetsPrintedRequest` appending `result_document_print_receipts`, handling print corrections, and emitting `result.paper_ready.v1`
- [x] 2.3 Decouple manufacturing side effects from `FillAndConvertJob` and `AssemblePrintJob` in `system/app/ResultSheet/Pipeline/` to eliminate automatic `result_printed_at` stamping
- [ ] 2.4 Update `ReleasePrintController` in `system/app/Http/Controllers/Release/ReleasePrintController.php` to operate on `document_ids`, return exact batch receipts, and support print correction commands
- [ ] 2.5 Write feature tests covering physical print confirmation, unreleased printing, online applicant printing, and manufacturing independence in `system/tests/Feature/ResultSheet/ResultSheetPrintedTrackingTest.php`

## 3. Consultation Core, Policy, and Encounters (P3)

### Previous broader implementation plan (historical scope; tasks remain pending unless individually proven)

The following prior P3 tasks were based on target-scoped exception CRUD and must not be treated as authorization for that functionality. Any code work in those entries is superseded by §8's simple toggle/explicit-start cut. Reopened audit requirements remain open and are not marked complete here.

- [ ] 3.1 Inspect existing migrations/models; add only additive compatibility migration(s) needed to rename `online_exceptions_enabled` to `online_enabled` while preserving every existing value. Keep exception table/rows intact as historical data.
- [ ] 3.2 Adapt existing `ConsultationPolicy` model and `ManageConsultationPolicyAction`; do not invent policy model/action names or add exception CRUD.
- [ ] 3.3 Preserve current F2F decision behavior, outcomes, print/release independence, authorization and transaction invariants; remove new consultation medium logic only where it depends on exception targets.
- [ ] 3.4 Ensure existing appointment/session writes and notices do not mass-convert F2F bookings when toggle changes.
- [ ] 3.5 Keep current `ConsultationOnlineException` historical rows readable for audit; ensure new online start/admission authorization ignores them.

### Previous broader UI/media tasks

Policy/encounter UI and media rows below remain pending and are narrowed by §8. They do not authorize exception management, new F2F form steps, or claims of media readiness.

- [ ] 6.2 Adapt existing policy controller/page to cycle selection, Online/F2F mode, optional F2F-only exception checkbox, version, readiness/reason and subtle Setup entry; no exception CRUD/target/date/reason/capacity form.
- [ ] 6.3 Add the eligible applicant conditional Start online consultation action and separate online encounter view; normal F2F queue/session/applicant layout and decision modal stay unchanged.


## 4. Notifications & Template Event Cohesion (P4)

- [ ] 4.1 Add `schedule_generation` column to `consultation_sessions` and `consultation_assignments` tables
- [ ] 4.2 Provision canonical communication templates in `CommunicationTemplateRegistry.php` and `ProvisionCanonicalCommunicationTemplates.php` for `consultation.*.v1`, `result.paper_ready.v1`, and `result.digital_issued.v1`
- [ ] 4.3 Update `NotificationBusinessValidity.php` to suppress invalid deliveries (cancelled assignments, superseded documents, corrected prints, retracted portal releases)
- [ ] 4.4 Update `PublishConsultationSession`, `AssignApplicantToConsultationSession`, and `CancelConsultationSession` in `system/app/Consultation/Actions/` to bind generation and emit decoupled schedule events
- [ ] 4.5 Write feature tests covering generation-bound notices, paper-ready dispatch on print confirmation, digital-issued dispatch on portal release, and cancellation suppression in `system/tests/Feature/Notifications/ConsultationDeliveryNotificationsTest.php`

## 5. Media Admission and Control Evidence (P5; pending audit blocker)

These retained tasks are not proof that Jitsi admission or close control exists. Inspect actual current `JitsiMediaAdapter.php` and deployment artifacts before any edit. No guessed class/module or mocked readiness can close this blocker.

- [ ] 5.1 Define required media configuration only after inspecting actual deployment contract; do not change secrets or claim readiness from URL/key presence.
- [ ] 5.2 Audit the existing `JitsiMediaAdapter` token path for claims, key validation, room/participant/window binding, and policy-Off denial.
- [ ] 5.3 Prove a real authenticated media-admission path positively validates every join; current external module/control implementation is unverified.
- [ ] 5.4 Prove authenticated room termination by the actual control service; until acknowledged, persist/report pending close.
- [ ] 5.5 Align the actual existing route/controller/service after inspection; do not invent absent route owners or parallel controllers.
- [ ] 5.6 Security/integration evidence for real admission and close; unit fakes alone do not prove media readiness or close.

## 6. Scoped UI Surfaces (P6)

- [ ] 6.1 Update `Release/PrintBatch.svelte` and `Release/ResultSheet*.svelte` in `system/resources/js/Pages/Release/` to consume `document_ids`, display print confirmation status truthfully, and support print correction
- [ ] 6.2 Adapt existing Setup policy page/controller to Online/F2F selection with optional F2F-only exception permission and independent readiness; preserve page footprint and navigation.
- [ ] 6.3 Add conditional explicit online Start action and separate online view for eligible applicants; no GET-created state; ordinary F2F forms/modal remain unchanged.
- [ ] 6.4 Implement physical handover attestation controls on `Release/Index.svelte` and `Release/DeliverModal.svelte`, requiring confirmed print and recorded consultation
- [ ] 6.5 Update `Applicant/Portal.svelte` and `ApplicantPortalProjection.php` to gate result sheet download strictly on `channel=portal` release, serving verified PDF artifacts
- [ ] 6.6 Verify that ordinary counseling pages (`Consultation/DailyQueue.svelte`, `SessionDetail.svelte`, `Applicants/Show.svelte`, and `DecisionModal.svelte`) remain visually and structurally unchanged

## 7. Cutover, AI Schemas @2, Seeders, and Comprehensive Verification (P7)

- [ ] 7.1 Cutover Assistant capabilities `release.result.publish@2` and `consultation.decision.record@2` in `CapabilityDefinitions.php`, handlers, and `ProposalSafetyPolicy.php`
- [ ] 7.2 Update test helpers in `system/tests/Support/E2Helpers.php` to set up prepared documents, print receipts, and channel releases independently
- [ ] 7.3 Update stage seeders `SeedConsultationStage.php`, `SeedProgramStage.php`, `ConsultationDemoSeeder.php`, and `ApplicantPortalDemoSeeder.php` with demo data for all four medium/path combinations
- [ ] 7.4 Update existing test suites in `tests/Feature/ResultSheet/`, `tests/Feature/Release/`, and `tests/Feature/Consultation/` to assert decoupled print, delivery, and online behaviors
- [ ] 7.5 Verify complete implementation across all P1–P7 contracts without running unauthorized gates

## 8. Consultation Modes and Explicit Online Start Cut (revised scope)

Historical local mode/media acceptance is in HANDOFF §8; current trusted-HTTPS basic conferencing proof is in §10. Neither is full P0–P7 or remote-production certification. Founder selected minimal LAN/ZeroTier-first testing, not whole deployment.

- [x] 8.1 Migrate policy/model/action/all callers to `normal_method` and F2F-only `allow_online_exceptions`. Online is the unsaved/new-row default; preserve prior explicit Off as F2F/false and prior On as Online/false. Drop obsolete boolean after cutover; retain exception history.
- [x] 8.2 Preserve Setup page footprint with Online/F2F selection, F2F-only optional exception checkbox, cycle/version/save/readiness feedback and existing Setup-card entry. No sidebar entry or exception CRUD.
- [x] 8.3 Mode/exception setting changes create no encounters, notices, result issuance, or mass booking conversion; authorization never consults historical exception rows.
- [x] 8.4 Explicit idempotent Start freshly validates effective mode permission, scope, current document and booking/window. Pin actual host/document/path/version; unsaved default pins numeric zero, while missing historical context remains denied.
- [x] 8.5 Require positively verified configuration plus audited media admission/control prerequisites for `media_ready=true`. If unavailable, return safe actionable readiness reason, disable UI Start, and deny attempted start with 422; never infer readiness from non-empty URL/key.
- [ ] 8.6 Dispatch the online invitation through existing in-app/mail notification dispatch only after successful encounter creation. Denied/replayed-invalid start emits no invite or result notice. Keep F2F schedule and release/delivery notification behavior independent.
- [x] 8.7 Place online Start/Open only as a subtle secondary applicant-detail action; remove dashboard/session-roster online buttons, handlers and readiness work. Shared UUID fallback and stable retry identity verified with missing randomUUID. Actual LAN detail presentation checked; live media was unavailable at this later check and was not overridden.
- [x] 8.8 F2F without exceptions denies new Start/token/admission. Persist fencing before real termination; expose pending until exact-room disconnect is acknowledged, never revive closed calls by changing mode.
- [x] 8.9 Update implementation `HANDOFF.md` with safe limitations and actual verified seed/login/recreate details only. No all-suite, remote deployment, physical-printer, or blanket audit completion claim.

8.6 remains open for the wider notification-regression gate; its implementation is present, but earlier notice fixture failures were corrected without another suite run after the founder limited beta testing.

- [x] 8.10 Publish only owner-authorized local app/media HTTPS hostnames through a dedicated tunnel, leaving remote Dokploy and wildcard routing untouched. Prove actual scoped Start, owned join, host approval, JVB-backed two-way audio/video with P2P disabled, acknowledged End/disconnect and post-close token denial. Current proof uses independent synthetic-camera browser processes; physical-device/public-Internet acceptance is not claimed.
- [ ] 8.11 Rebuild temporary-unavailability fallback wording after the unrelated `Setup/AdmissionSupport/TabFmStudio.svelte:139` duplicate `tierContent` blocker is resolved by its owner. Source and 10 focused rendered availability cases pass; current verified HTTPS call used existing built assets.
- [x] 8.12 Recover from expired online calls without stale Open links: validate replay windows, fence expired rows during a fresh authorized Start, dispatch existing acknowledged media termination and preserve live/foreign/unknown-window guards. Failing-before/passing-after regression plus actual HTTPS owned-demo recovery and closure recorded in HANDOFF §11.
- [x] 8.13 Investigate native callback health and record bounded positive health/HTTPS action observations plus the later Xiam bootstrap blocker without bypassing readiness. The earlier explicit request-length attempt was redundant and removed by the corrected recovery fix in 8.14.
- [x] 8.14 Correct receiver-bound cancellation in both native callback deadline handlers; retain fail-closed failed/stale evidence and prove timeout-to-healthy recovery without native restart. Permanent native regression failed before/passed after; actual HTTPS detail and fresh live health verified in HANDOFF §14.
- [x] 8.15 Recover the existing public hostname's intermittent resets: verify local origin against public failure, replace unstable QUIC connector transport with HTTP/2 on the same dedicated tunnel, and prove public pages/assets plus browser rendering without DNS/data/auth changes. Bounded evidence and persistence limits are in HANDOFF §16 and NETWORK-TESTING.

## 9. Printing workspace boundary — founder direction 2026-10-15

- [x] 9.1 Remove the Day of Release queue header CTA from `/release` for both template-manager and non-manager states; keep Result templates permission-gated and printing/session actions unchanged. Compiled authenticated desktop/mobile smoke and production build completed; see HANDOFF §17.
- [x] 9.2 Inspect registered release/consultation routes and distinguish result publication from online consultation. No dedicated staff online-result-release GET workspace currently exists; existing online encounter and applicant result destinations are recorded in HANDOFF §17. No new page or publication behavior added.

## 10. Confirmed F2F Release Day → Applicant Portal Copy (founder-approved 2026-10-19)

- [x] 10.1 Connect committed latest approve/modify/override F2F decisions to exact-current-document portal issuance; keep physical handover explicit and preserve denial before completion.
- [x] 10.2 Prepare a pending PDF through queued frozen-document rendering, store and verify the private artifact, then issue once; fence stale decisions/documents, revoked authority, retractions, retries and rollback.
- [x] 10.3 Serve Download and Print from the issued stored artifact under own-applicant scope; expose truthful preparing/unavailable states and usable My Results navigation without GET-side publication.
- [x] 10.4 Reuse existing digital-issuance in-app/mail delivery and authenticated My Results link; fence stale delayed notices and retain separate configured release-email behavior, without introducing raw attachments or a second delivery provider.
- [x] 10.5 Prove focused regressions and actual isolated completion→PDF/download/print/mail-link smoke; record exact fixtures, safe targeted historical-repair command, recreation, limitations and master checkpoint. No mass backfill/shared reset.


## 11. Applicant Release Day Reliability and Decision Updates (founder-approved 2026-10-19)

- [x] 11.1 Repair the applicant Release Day HTTP 500 and cover no-encounter, appointment, completion, deferred/referred and redacted online-invitation paths.
- [x] 11.2 Keep actual PDF availability distinct from links to preparing/unavailable My Results; preserve independent appointment/completion and safe applicant next steps.
- [x] 11.3 Persist one own-applicant in-app Release Day update per committed recorded decision; preserve replay/rollback safety, latest-decision validity, privacy and independent PDF-issued mail.
- [x] 11.4 Exercise actual applicant page, decision notification target and Results navigation at desktop/mobile; run affected regressions/build and record only observed evidence without claiming the entire portal is bulletproof.


## 12. Honest Counselor Options and Applicant Confirmation (founder clarification 2026-10-19)

- [x] 12.1 Trace recorded decision, result availability, pool/default and applicant acknowledgement independently; never fabricate missing historical publication or selected options.
- [x] 12.2 Make primary recommendation and deliberately added alternative options visible in the existing counselor modal; preserve current options on revision and reject incomplete alternate rows instead of selecting unseen defaults.
- [x] 12.3 Show one recorded recommendation/confirmation without a fake alternate chooser; show only real alternatives when multiple current-pool options exist, using server-derived existing action prerequisites.
- [x] 12.4 Verify single/multiple/no-pool/deferred/locked choice states, counselor option persistence and actual applicant navigation; retain separate applicant acknowledgement and unchanged quota/domain commands.

## 13. Named Public Recovery — Explicit Founder Authorization (2026-10-19)

- [x] 13.1 Reconcile only existing approved F2F case AY26-00016 through the ordinary authorized portal-copy action; preserve decision, PDF, physical-handover and credential history.
- [x] 13.2 Verify actual public applicant login, rendered Download/Print controls, exact stored-PDF attachment/inline responses and idempotent recovery replay; record evidence and remaining historical-case limits in HANDOFF.
- [x] 13.3 Reconfirm that F2F preparation/printing alone does not invoke automatic portal issuance; retain the committed approved-decision trigger without creating public clinical records for verification.

## 14. Released Applicant Aptitude Table Matches Its PDF (2026-10-19)

- [x] 14.1 Trace the extra Profile Verbal/Quantitative rows to live catalog/alias expansion; preserve the existing six-row released snapshot and all recorded constructs/scores.
- [x] 14.2 Project My Results aptitude rows from the exact issued document snapshot, retaining frozen names/order/converted values, numeric zero and unavailable missing conversions; do not use a global six-row cap or raw-score fallback.
- [x] 14.3 Prove the failing-before regressions in isolated SQLite and the corrected actual public table/PDF parity without changing artifact bytes, scores, decisions, credentials or issuance history; record the scoped handoff.

## 15. Founder-requested Online Consultation Deferral

- [x] 15.1 Implement `ONLINE_CONSULTATION_ENABLED` as a default-off config override; retain saved cycle policies, F2F and independent result publication.
- [x] 15.2 Gate Start and replay, online-bound decision writes, encounter entry, tokens, admission and pending invitations server-side; hide online configuration and staff/applicant call entry points while disabled.
- [x] 15.3 Provide an operator-invoked, repeatable reconciliation that fences online encounters under the existing cycle mutex, preserves outcomes and retries pending authenticated room termination; document safe process/config rollout and re-enable prerequisites.
- [ ] 15.4 Prove disabled and enabled paths, replay and stale-credential fencing, pending-close retry, F2F and online result independence, and actual affected UI without touching shared data or parallel work. Update handoff and master checkpoint with observed evidence and deployment limits.
