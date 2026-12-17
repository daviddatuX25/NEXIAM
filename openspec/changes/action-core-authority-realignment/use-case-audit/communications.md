# Communications use-case audit (COM)

## 1. Scope, authority, inspected sources

This is a finite route-denominator audit of the 37 assigned COM routes, not proof of all communication effects or stakeholder acceptance. `notification-policy-and-delivery-cohesion` is the notification behavior owner. `notice-template-studio-document-bridge` is the approved authoring/document-bridge owner, but its 2026-10-05 HANDOFF explicitly says corrected plan approved, implementation incomplete, and prior completion claims withdrawn. The audit uses current inspected code as implementation evidence and does not upgrade either change's incomplete acceptance status. The current master checkpoint likewise says the studio bridge is incomplete.

Source reviewed (line references are source locations; no execution was performed):

- Route snapshot: `openspec/changes/action-core-authority-realignment/use-case-audit/communications-routes.json:1-535` (exact assigned route IDs appear in §3).
- Notification owner evidence: `openspec/changes/notification-policy-and-delivery-cohesion/HANDOFF.md:89-107` and `docs/HANDOFF-NOTIFICATION-SYSTEM.md:39-50,102-110` establish current identity/read semantics and workflow-owned manual retry authority; the later OpenSpec handoff contradicts itself on retry status. Master checkpoint `docs/GREENFIELD-MASTER-REFERENCE.md:15` records recovery delivered. `design.md:111-147` is an older/planning statement and does not supersede this newer decision/source evidence.
- Corrected notice contract/current status/producer mapping: `openspec/changes/notice-template-studio-document-bridge/HANDOFF.md:1-29,101-188`; implementation incomplete and prior completion claims withdrawn. Its specs/tasks and full renderer/document internals were not reviewed.
- Current route/Action/query owners read: `system/app/Http/Controllers/Notifications/NotificationController.php:26-105`; `system/app/Notifications/NotificationProjection.php:18-120,134-168`; `system/app/Http/Controllers/Setup/NotificationSetupController.php:30-355`; `system/app/Notifications/Queries/NotificationOccurrenceQuery.php:41-473`; `system/app/Http/Controllers/Setup/NotificationAdmissionsDeskController.php:18-85`; `NotificationExaminationDeskController.php:19-104`; `NotificationResultsDeskController.php:14-57`; `AdmissionsCommunicationTemplateController.php:13-19`; `ExaminationCommunicationTemplateController.php:13-19`; `ResultsCommunicationTemplateController.php:13-19`; `system/app/Http/Controllers/Setup/NoticeDocumentStudioController.php:28-105`; `system/routes/web.php:1240-1278`.
- Notification operation source: `NotificationSetupController.php:30-355`; `NotificationOccurrenceQuery.php:41-473`; worker `ProcessNotificationDelivery.php:18-36,38-75,77-140,142-418`; recovery command `RecoverNotificationDeliveriesCommand.php:10-55`; scheduled reminder `SendExamRemindersCommand.php:16-33,45-188`; actual schedule `system/routes/console.php:11-15`. Targeted `NotificationIntent::v1`/`enqueueAfterCommit` search found the source-declared emitters listed in §4; their per-event branches were not all reviewed. Adapter/provider internals and production execution remain bounded.
- Thread final owners read: `CaseConversationController.php:27-227`; `CaseConversationQuery.php:56-193,366-388`; `RecordThreadService.php:20-31,138-401`; `CaseConversationToken.php:16-105`; `CaseMessageRecipients.php:17-122`; `SendAdmissionSupportMessage.php:19-126`; `OpenApplicantSupportConversation.php:21-158`; `MarkAdmissionSupportMessageRead.php:10-29`; all four case-conversation FormRequests and the HTML Program Head adapter `ProgramHeadActionController.php:90-118`.
- Source-level test assertions read, never executed: `NotificationDeliveryTest.php:112-140,143-155,315-405`; `NotificationDeliveryValidityTest.php:50-99`; `NotificationRecoveryTest.php:120-295`; `NotificationSetupHubTest.php:15-141`; `NotificationOperationsActivityTest.php:60-327`; `NotificationDomainDesksTest.php:21-146,148-215,217-280`; `NotificationPolicyTest.php:14-107,109-137,139-237`; `CommunicationTemplateScopeTest.php:49-95,97-195`; `AdmissionsCommunicationTemplateTest.php:40-199`; `ExaminationAndResultsTemplateTest.php:45-177`; `CommunicationTemplateImportLifecycleTest.php:101-310`; `NoticeEmailPreviewAndTestMailTest.php:78-204`; `NoticeDocumentBuilderBridgeTest.php:184-300`; `CaseConversationApiTest.php:42-384,386-533`; `CaseThreadAuthorizationTest.php:14-190`; `DepartmentalGovernanceAndThreadsTest.php:104-147`.
- Authority: current master checkpoint `docs/GREENFIELD-MASTER-REFERENCE.md:15` reports workflow-owned manual delivery recovery delivered with named domain capabilities and atomic row transitions. `docs/HANDOFF-NOTIFICATION-SYSTEM.md:39-50,102-110` records its settled design, terminal retry and outcome-unknown review distinction. The later notification OpenSpec handoff (`openspec/changes/notification-policy-and-delivery-cohesion/HANDOFF.md:100-107`) contradicts itself: §100 states recovery authority delivered, but §§105 and 107 say retry is absent/open. Treat the master and settled decision as authority for *who may act*, while report the current source's unknown-outcome resend mismatch against the review-only decision. Do not repeat stale design.md §§122-147 as a current no-authority decision.
- Legacy evidence: `legacy_codebase/application/app/Http/Controllers/NotificationController.php:13-83`, `Portal/NotificationController.php:12-77`, and `Admin/ExamSessionController.php:452-455,607-610,644-648,695-699,729-754,795-799`. Legacy endpoints show separate staff/applicant own-recipient database notifications; current target uses stable typed recipients. Matching legacy notification policy/template Index/Create/Edit pages were not reviewed; no parity conclusion.

## 2. Use-case cards

### UC-COM-001 — Recipient's own notification inbox and read state

- **Actor/scope:** authenticated User with `notify.read.own`; staff owns User-addressed rows, applicant User resolves through its linked ApplicantAccount to stable ApplicantIdentity. `belongsToUser` checks closed recipient type plus channel, never numeric ID/email alone.
- **Trigger/prerequisite:** open `/notifications`, request unread count, mark one in-app row read, or mark all own in-app items.
- **Normal:** inbox lists only own in-app rows; projection sets `seen_at` once (surfaced, not comprehended). A single in-app row can present its separate mail-attempt status. Explicit read updates only `read_at`, while `delivered_at` remains immutable; read-all is scoped to own unread in-app.
- **Branches:** unauthenticated request aborts 401; foreign owner/non-in-app is 403; already-read and empty views are safe. Superseded rows are excluded from count/list. For pre-login applicants, deliveries target identity before account; after access-key login, the linked User projects that same identity history.
- **State/owner:** `NotificationController` owns HTTP read boundary; `NotificationDelivery::forUser` resolves typed owner; `NotificationProjection` owns current in-app surface/count. `NotificationIntentDispatcher` dedupes per `(event_id, recipient type/id, channel)` inside caller transaction; mail and inbox are independent rows.
- **Evidence:** controller `NotificationController.php:26-105`; owner projection `NotificationDelivery.php:87-111`; `NotificationProjection.php:18-120,134-168`; dispatcher `NotificationIntentDispatcher.php:14-25,39-142`; design `notification-policy-and-delivery-cohesion/design.md:55-67`; tests `NotificationDeliveryTest.php:57-109,111-155,315-405,451-505,593-630`, `ReminderNoticeDeliveryTest.php:133-167`.
- **Gap/disposition:** explain with caveat. Per-recipient consent/contact preference policy was not identified in reviewed routes/policy; do not infer consent from a stored email address or global policy switch. Recipient deletion/retention behavior and human comprehension were not tested/observed.

### UC-COM-002 — Configure cycle notification policy

- **Actor/scope:** Registrar `registrar.setup.manage` at cycle institution for Admissions; Guidance `guidance.exam.schedule` at cycle institution for Examination. Each is independently authorized; no global editor.
- **Trigger/prerequisite:** cycle notification GET `R0265`; submit Admissions `R0266` or Examination `R0267`.
- **Normal:** GET returns only policy props the actor can manage. FormRequests allow only expected version plus closed fields; Action freshly authorizes, row-locks cycle, compares version, stores incremented typed policy, and audits.
- **Branches:** wrong office/institution 403; unknown keys and unsupported/duplicate offsets validation errors; expected version mismatch returns field error/no write; policy shape defaults are typed. Reminder offset list may be explicitly empty; session override null inherits effective cycle defaults and published session snapshot pins its effective policy. Missing active cycle on desk update is not found.
- **State/owner:** Cycle controller adapter; `UpdateAdmissionNotificationPolicy` / `UpdateExamNotificationPolicy` Actions own locked mutation and audit; requests and policy value objects own allowed shape.
- **Evidence:** `CycleNotificationPolicyController.php:24-97`; Actions above `:24-55`; request rules `UpdateAdmissionNotificationPolicyRequest.php:8-48`, `UpdateExamNotificationPolicyRequest.php:9-54`; notification policy design `:36-53,75-81`; tests `NotificationPolicyTest.php:14-78`, `NotificationDomainDesksTest.php:74-106,107-146,217-280`.
- **Gap/disposition:** explain with caveat. Source/tests establish branches, not a fresh run or stakeholder confirmation.

### UC-COM-003 — Inspect notification operations and retry a delivery

- **Actor/scope:** `/setup/notifications` is an operations hub, not the notification policy editor. Query separately gates Registrar Admissions (`registrar.setup.manage` or `registrar.applications.view`), Guidance Examination (`guidance.exam.schedule`), and Guidance Results (`guidance.results.prepare` or `guidance.results.release`) by active actor institution/office. Own inbox permission does not grant operations access.
- **Trigger/prerequisite:** hub/filter `R0312`, activity `R0320`, detail `R0321`, selected retry `R0322`; `R0316` is a separate legacy global-switch mutation, currently contrary to the hub's read-only/current domain-owned policy contract, and is blocked as an approved use case.
- **Normal:** query forms derived occurrence groups from event id/type/version/resource signature (not a persisted canonical occurrence record), 15-row pages, redacted summaries/channel aggregates and audit labels. Missing health probe reports `unknown`. Current business-validity guards supersede stale messages; manual retry reauthorizes domain and occurrence membership under transaction, validates expected timestamp when supplied, audits, resets eligible delivery and dispatches after commit.
- **Branches:** no actor institution/domain authority yields no scope/403; occurrence outside domain/resource returns not found; filters are allowlisted/date ordered; status other than `failed_terminal` or `outcome_unknown` rejects; stale version conflicts; stale business intent supersedes. **Settled authority:** master `GREENFIELD-MASTER-REFERENCE.md:15` and `docs/HANDOFF-NOTIFICATION-SYSTEM.md:39-50,102-110` authorize workflow-owned terminal retry for existing domain capabilities. Current October handoff §§100,105,107 is internally contradictory on whether retry is open. For `outcome_unknown`, settled decision is review only, but current route accepts duplicate-risk acknowledgement plus reason and actually requeues the send. That branch is an implementation/decision mismatch, not a lack of domain retry authority. Known `failed_terminal` retry accepts nullable reason and optional expected_version in source despite stronger UI/test usage.
- **Evidence:** `NotificationSetupController.php:30-355`; `NotificationOccurrenceQuery.php:41-473`; recovery handoff/master above; assertions `NotificationOperationsActivityTest.php:60-287`, `NotificationRecoveryTest.php:120-295`, `NotificationSetupHubTest.php:106-141`.
- **Gap/disposition:** scoped activity and terminal retry explain with caveat. Unknown outcome should be review-only but source resends; current derived occurrence identity/history is not canonical durable source occurrence identity; provider-health/source and actual provider acceptance remain unknown. No runtime/provider checks.

### UC-COM-004 — Admissions communication desk

- **Actor/scope:** Registrar metadata access and policy edits are institution-scoped; `CommunicationTemplateScope` requires `registrar.setup.manage` for full-source family/editor access.
- **Trigger/prerequisite:** `R0313` desk read, `R0314` active-cycle policy update, `R0315` family studio.
- **Branches/state:** unauthorized office denied; absent active cycle returns null policy/no cycle; update requires exact expected version and known fields. GET does not provision or mutate families. Canonical admissions list has five family slugs; family route returns metadata/version state with edit endpoint only for full-source user.
- **Evidence:** `NotificationAdmissionsDeskController.php:18-85`; `CommunicationTemplateEditorQuery.php:24-53`; `AdmissionsCommunicationTemplateTest.php:40-70`; `NotificationDomainDesksTest.php:17-89`.
- **Gap/disposition:** explain with caveat. Corrected studio implementation remains incomplete; matching legacy setup/template pages not reviewed.

### UC-COM-005 — Examination communication desk and reminder override policy

- **Actor/scope:** Guidance `guidance.exam.schedule` for institution-level cycle defaults and session edits; the desk lists up to 20 custom override sessions in its own institution. Canonical family metadata vs full-source editing follows the same Guidance scope.
- **Trigger/prerequisite:** `R0317` desk view, `R0318` active-cycle policy update, `R0319` family studio; session override is configured on session create/edit, outside this route set.
- **Normal/alternate:** cycle policy selects optional publication/reminder mail and configured reminder offsets. Session null override inherits; explicit closed override supports allowed offsets or empty list. Publish snapshots effective cycle/session policy and publication version; later cycle edit does not rewrite existing snapshot. Invalid/duplicate/unsupported offsets and stale versions reject.
- **Evidence:** `NotificationExaminationDeskController.php:19-104`; `UpdateExamNotificationPolicy.php:24-56`; `UpdateExamNotificationPolicyRequest.php:9-54`; design `notification-policy-and-delivery-cohesion/design.md:42-53,75-81`; tests `NotificationDomainDesksTest.php:91-106,127-146,148-215,248-280`, `NotificationPolicyTest.php:61-85,172-237`, `SendExamRemindersTest.php:17-98`, `ExaminationAndResultsTemplateTest.php:45-96`.
- **Gap/disposition:** explain with caveat. Reminder scheduler/scan source and written tests were reviewed, not run; there is no durable missed-window ledger beyond current scan tolerance. Notice-bridge mail context and actual provider acceptance remain unverified.

### UC-COM-006 — Results and consultation notice family desk

- **Actor/scope:** Results metadata may be read by `guidance.assessment.catalog` or `guidance.results.release`; content, history/source, editor, preview, test-mail and mutations require `guidance.results.release` and same institution/Guidance office.
- **Trigger/prerequisite:** `R0323` metadata desk; `R0324` legacy endpoint is a no-op policy acknowledgement requiring full-source access; `R0325` family page.
- **Branches:** metadata-only audience sees only allowlisted family/version/draft metadata; direct editor/source routes deny. Results desk has no independent notification policy: release/consultation workflows own their effects. F2F and other noneligible slots are PDF-free; only approved released result-document authority can source a qualified attachment.
- **Evidence:** `NotificationResultsDeskController.php:14-57`; `CommunicationTemplateScope.php:66-100,141-173,198-252`; `CommunicationTemplateEditorQuery.php:24-53,56-163`; tests `CommunicationTemplateScopeTest.php:68-95,97-171,173-195`, `ExaminationAndResultsTemplateTest.php:98-177`; bridge handoff `notice-template-studio-document-bridge/HANDOFF.md:21-29,166-188`.
- **Gap/disposition:** explain with caveat. Corrected bridge remains incomplete; no release-document bridge or email-delivery acceptance is claimed.

### UC-COM-007 — Draft a canonical notice family

- **Actor/scope:** full-source author only: Registrar Admissions, Guidance Examination, Results release-only Guidance. Registry provides fixed family identity; one draft and immutable version history; no arbitrary family names.
- **Trigger/prerequisite:** family/editor GETs, create/update/discard draft `R0326-330`.
- **Normal:** family metadata route supplies fixed canonical name/status, versions, draft summary; full editor fetch selects current draft, read-only historical version, or server-authorized source-copy. Save/discard use `CommunicationTemplateMutation`: current family/base/draft lock guards, row locks, payload-bound idempotency, audit, receipt; publish creates immutable version. Stale family/draft/replay payload returns no-write 409. Discard schedules orphan private document pruning after commit.
- **Branches:** metadata-only Results reader lacks endpoints/content/history state; wrong/foreign family/draft hidden; source-copy denied while a sole draft exists; historical versions are read-only and unknown version is not found.
- **Evidence:** `NoticeDocumentStudioController.php:32-65`; `CommunicationTemplateScope.php:85-139,141-173`; `CommunicationTemplateEditorQuery.php:24-163`; `CommunicationTemplateMutation.php:23-109,128-133`; `SaveCommunicationTemplateDraft.php:14-51`; `DiscardCommunicationTemplateDraft.php:13-30`; tests `AdmissionsCommunicationTemplateTest.php:64-199`, `ExaminationAndResultsTemplateTest.php:147-177`.
- **Gap/disposition:** explain with caveat. Corrected authoring UI/browser acceptance remains open; legacy template page parity was not inspected.

### UC-COM-008 — Import/review, preview, publish, or test-mail a notice

- **Actor/scope:** same full-source office capability as UC-COM-007; source/report/image assets must be privately owned by the same family/institution. Test mail targets only the authenticated active staff actor's verified address; request rejects caller-selected recipient/context.
- **Normal:** import validates package/checksum, pins private DOCX/report and bounded email candidate; preserves existing authored email unless `replace_email`; failed import cleans new candidates. Review binds source/report/content hashes, requires exact finding resolutions, blocks security/unknown/missing-token findings, and records attributable acknowledgement. Check renders only requested email/portal/print branch from synthetic server context and issues content/view-bound receipt. Publish checks exact draft hash, current receipts, required review and print configuration under lock, writes immutable version, deletes draft. Test-mail claims idempotently, renders frozen current draft, never resends a prior in-flight/unknown operation.
- **Branches:** malformed/unsafe package, checksum corruption, stale report/draft, critical omissions, unsupported preview, expired receipt, missing provider, provider exception and unknown send return safe errors; author work remains protected. Current bridge HANDOFF still declares corrected UI/full integration acceptance incomplete. Test-mail is send-capable but was not invoked.
- **Evidence:** `NoticeDocumentStudioController.php:67-95`; `CommunicationTemplateRequest.php:11-38`; import/review/preview/publish/test-mail request files; `ImportCommunicationTemplateDocument.php:31-97`; `ReviewCommunicationTemplateImport.php:26-85`; `RenderCommunicationTemplatePreview.php:31-123`; `SendCommunicationTemplateTestMail.php:32-145`; `PublishCommunicationTemplateVersion.php:21-56`; tests `CommunicationTemplateImportLifecycleTest.php:101-310`, `NoticeEmailPreviewAndTestMailTest.php:78-204`, `NoticeDocumentBuilderBridgeTest.php:184-300`; bridge handoff `notice-template-studio-document-bridge/HANDOFF.md:11-29,54-92`.
- **Gap/disposition:** research-only for the user-visible end-to-end bridge: implementation incomplete and previous completion/compliance claims withdrawn. No mail/test-mail sent; actual responsive rendering, approved studio workflow, and recipient delivery remain unverified.

### UC-COM-009 — Read and message in an existing case conversation

- **Actor/scope:** applicant-support participation resolves the authenticated User to stable ApplicantIdentity and current attempt/program selection/follow-up; staff membership is current program/office/capability scope. Internal threads are separate PH↔Guidance staff threads. Applicant support ends at enrollment. Any current participant may read an open thread; only open threads can receive messages.
- **Trigger/prerequisite:** JSON snapshot `R0051`, message `R0052`, sequence read `R0053`; HTML form aliases `R0516` send and `R0517` read.
- **Normal:** snapshot locks attempt/thread, returns up to 50 ordered sequence rows plus has-older/has-more-after cursors, per-actor unread count and a 5-minute HMAC token bound to actor, session, thread and returned high sequence. JSON read requires the observed sequence/token; read watermark advances only monotonically. Message request allows trimmed 1..4000 UTF-8 chars/16 KiB and UUID idempotency; Action locks attempt/thread, rechecks membership, appends sequence, audits, derives other recipients and after-commit sends in-app only. Same payload/key replay returns same message; changed payload conflicts.
- **Branches:** forged/foreign/currently ineligible thread is hidden as 404; cursor > latest, both cursors, unknown request fields and malformed JSON body are 422; invalid/expired/wrong-session token does not update read sequence; a newer message after snapshot remains unread; closed thread remains readable/read-markable but send denied. HTML closure has distinct weaker request handling: raw body is read directly and absent idempotency key becomes random. HTML read passes no observed sequence, so it sets `last_read_at` without advancing sequence-based unread watermark.
- **State/owner:** `RecordThreadService` owns current participant relationship, closed/open state and watermark; `CaseConversationQuery` owns safe paginated projection; send/open Actions own append/open transaction, payload-idempotency/audit and notification fanout.
- **Evidence:** `CaseConversationController.php:27-120,122-226`; query `CaseConversationQuery.php:56-193,366-388`; participant/read service `RecordThreadService.php:138-256,300-401`; token `CaseConversationToken.php:16-105`; `CaseMessageRecipients.php:27-122`; requests `ReadCaseConversationRequest.php:9-63`, `SendCaseConversationMessageRequest.php:9-63`, `MarkCaseConversationReadRequest.php:9-56`; HTML adapter `ProgramHeadActionController.php:90-118`; route closures `web.php:1240-1278`; assertions `CaseConversationApiTest.php:42-384,434-533`, `CaseThreadAuthorizationTest.php:14-190`, `DepartmentalGovernanceAndThreadsTest.php:104-147`.
- **Gap/disposition:** explain with caveat. Tests were read, not executed. HTML read watermark behavior and weaker message validation were established from source but have no cited focused test; do not claim they are equivalent to JSON semantics. Notification read (`read_at`) is separate from thread read sequence.

### UC-COM-010 — Open applicant support conversation across program office

- **Actor/scope:** Program Head with `program.head.message` scoped to target Program/Attempt. Action rechecks current selection or targeted follow-up and pre-enrollment state; ApplicantIdentity recipient derives from attempt; caller cannot choose recipient.
- **Trigger/prerequisite:** `R0507` POST sends bounded subject/body and UUID idempotency key. Current action atomically opens support thread and sequence-1 first message, audits both, derives recipient and dispatches its in-app intent after commit.
- **Branches:** no case relationship, enrolled attempt, cross-office Guidance opener, or invalid current Program Head scope denies; a same-key exact replay returns previously created thread; modified payload under reused key conflicts. On success the applicant identity gets notice, sender does not.
- **Evidence:** controller `CaseConversationController.php:122-163,165-226`; request `OpenApplicantSupportConversationRequest.php:9-72`; Action `OpenApplicantSupportConversation.php:21-158`; service `RecordThreadService.php:99-150`; tests `CaseConversationApiTest.php:386-432,434-533`; authorization assertions `CaseThreadAuthorizationTest.php:50-131`.
- **Gap/disposition:** explain with caveat. No tests executed; no later close/duplicate-thread lifecycle is inferred.

## 3. Assigned route-to-use-case coverage

| Route | Endpoint | Use case | Classification / note |
|---|---|---|---|
| R0051 | GET case-conversations/{thread} | UC-COM-009 | source_reviewed |
| R0052 | POST case-conversations/{thread}/messages | UC-COM-009 | source_reviewed |
| R0053 | POST case-conversations/{thread}/read | UC-COM-009 | source_reviewed |
| R0193 | GET notifications | UC-COM-001 | source_reviewed |
| R0194 | POST notifications/read-all | UC-COM-001 | source_reviewed |
| R0195 | GET notifications/unread-count | UC-COM-001 | source_reviewed |
| R0196 | POST notifications/{delivery}/read | UC-COM-001 | source_reviewed |
| R0265 | GET cycle notification policy | UC-COM-002 | source_reviewed |
| R0266 | PUT Admissions cycle policy | UC-COM-002 | source_reviewed |
| R0267 | PUT Examination cycle policy | UC-COM-002 | source_reviewed |
| R0312 | GET notification hub | UC-COM-003 | source_reviewed; separate legacy global-switch mutation is blocked |
| R0313 | GET Admissions desk | UC-COM-004 | source_reviewed |
| R0314 | PUT Admissions desk policy | UC-COM-004 | source_reviewed |
| R0315 | GET Admissions family studio | UC-COM-004 | source_reviewed |
| R0316 | POST hub communication controls | UC-COM-003 | blocked; conflicts with current read-only hub/domain-owned policy contract |
| R0317 | GET Examination desk | UC-COM-005 | source_reviewed |
| R0318 | PUT Examination desk policy | UC-COM-005 | source_reviewed |
| R0319 | GET Examination family studio | UC-COM-005 | source_reviewed |
| R0320 | GET occurrences | UC-COM-003 | source_reviewed |
| R0321 | GET occurrence detail | UC-COM-003 | source_reviewed |
| R0322 | POST retry delivery | UC-COM-003 | source_reviewed; terminal retry authority is settled, unknown-outcome resend mismatches review-only decision |
| R0323 | GET Results desk | UC-COM-006 | source_reviewed |
| R0324 | PUT Results desk policy | UC-COM-006 | source_reviewed; authorized route intentionally changes no policy |
| R0325 | GET Results family studio | UC-COM-006 | source_reviewed |
| R0326 | POST draft create | UC-COM-007 | source_reviewed |
| R0327 | PUT draft update | UC-COM-007 | source_reviewed |
| R0328 | DELETE/discard draft | UC-COM-007 | source_reviewed |
| R0329 | GET editor/studio | UC-COM-007 | source_reviewed |
| R0330 | GET editor state | UC-COM-007 | source_reviewed |
| R0331 | POST import | UC-COM-008 | source_reviewed; user-visible end-to-end bridge acceptance remains incomplete |
| R0332 | POST import review | UC-COM-008 | source_reviewed; end-to-end bridge acceptance remains incomplete |
| R0333 | POST preview | UC-COM-008 | source_reviewed; responsive browser acceptance remains incomplete |
| R0334 | POST publish | UC-COM-008 | source_reviewed; bridge integration acceptance remains incomplete |
| R0335 | POST test-mail | UC-COM-008 | source_reviewed; send-capable and not exercised |
| R0507 | POST open support conversation | UC-COM-010 | source_reviewed |
| R0516 | POST thread message (content-negotiated closure) | UC-COM-009 | source_reviewed; HTML and JSON request semantics differ |
| R0517 | POST thread read (content-negotiated closure) | UC-COM-009 | source_reviewed; HTML timestamp read differs from JSON sequence read |

No assigned endpoint is excluded. Each route ID appears once in JSON coverage.

## 4. Non-HTTP entrypoints

| Entrypoint | Behavior and scope |
|---|---|
| `system/app/Jobs/Notifications/ProcessNotificationDelivery.php:18-36,38-75,77-140,142-418` | Queued per delivery. A row lock claims pending/due retrying work, increments attempts, and sets fencing token/120-second lease; business validity runs before I/O and before completion. Channel I/O is outside DB transaction. In-app can be completed after an expired lease because its durable row is the channel result; expired mail processing becomes `outcome_unknown` and is not automatically retried. Known errors back off from 30 seconds exponentially to five attempts, then terminalize. All state/audit writes are fenced; provider evidence remains unknown. Job not executed. |
| `system/app/Console/Commands/Notifications/RecoverNotificationDeliveriesCommand.php:10-55` | `notifications:recover-deliveries --limit` clamps 1..500 and dispatches pending/due retrying or expired processing leases in creation order. Scheduler calls every minute with limit 100, no overlap, one server (`system/routes/console.php:15`). This requeues work/leases; it does not reconcile provider outcome. |
| `system/app/Console/Commands/Notifications/SendExamRemindersCommand.php:16-33,45-188`; scheduler `system/routes/console.php:11-14` | 72h/24h scan daily 06:00; 2h/1h every 15 minutes; all no-overlap/one-server. Tolerances are ±30 minutes for 72/24/2h and ±15 for 1h. Explicit invalid window returns failure; unknown configured window warns/skips. Scan selects published sessions currently inside window; transaction locks/rechecks session status/time, snapshot-or-cycle+override policy, assigned rows and stable institution-matched ApplicantIdentity; no identity is skipped. Sends required in-app plus policy-selected mail, deduped by session/assignment/window/publication generation, after commit. No durable missed-window task exists, so a scan missed beyond tolerance is not caught up. No command/provider was executed; context resolver/render integration remains runtime-unverified. |
| `system/routes/console.php:11-15` | Scheduler registrations for all four reminder windows plus minute delivery recovery were read. Scheduler daemon, production invocation, queue backend and process supervision were not observed. |
| `system/app/Admission/Actions/SendAdmissionSupportMessage.php:99-117` | Thread message creates an in-app intent for derived other participants only; event identity binds message ID/sequence; enqueue is after commit. |
| `system/app/Admission/Actions/OpenApplicantSupportConversation.php:98-124` | Opening creates sequence-one message and after-commit in-app intent for the derived recipient; applicant identity is fallback if ordinary participant resolution is empty. |
| `system/app/ProgramHead/Support/ProtectedViewGuard.php:79-98` | Targeted intent search found throttled `program_head.record_viewed` staff alert. It is not a delivery/retry operator event; recipient/purpose authorization remains unverified. |
| Canonical and additional Action producers | The notice-bridge handoff `openspec/changes/notice-template-studio-document-bridge/HANDOFF.md:117-155` inventories canonical producer events. All additional discovered `NotificationIntent::v1` paths are listed in JSON. This is source-callsite discovery, not complete use-case/guard review of every event. |
| `system/app/Notifications/NotificationIntentDispatcher.php:194-198` | Shared durable delivery job dispatch occurs after commit. |
| Queue / scheduler deployment | Scheduler source was reviewed; scheduler daemon, queue backend/worker process and production schedule were not. |

## 5. Cross-domain handoffs and unresolved contracts

| From | To | Handoff | Contract / gap |
|---|---|---|---|
| UC-COM-002 | Admissions | Cycle policy affects optional applicant status mail and Registrar new-submission alert; own event Actions still govern commit, recipients and mandatory in-app channel. | `UpdateAdmissionNotificationPolicy.php:24-55`; producer inventory `notice-template-studio-document-bridge/HANDOFF.md:117-155`; every admission emitter guard was not independently reviewed. |
| UC-COM-002 / UC-COM-005 | Examination | Cycle defaults/session override flow to publication snapshot; scheduled scanner applies offset/tolerance and active assigned identity. | `NotificationPolicyTest.php:172-237`; `SendExamRemindersCommand.php:80-188`; `routes/console.php:11-15`. Scanner has no durable missed-window ledger; context renderer/provider execution unverified. |
| UC-COM-003 | Admissions / Examination / Results | Activity/detail/retry joins event payload resource and current institution/office capabilities. Terminal retry uses workflow-owned existing capability. | Master checkpoint `GREENFIELD-MASTER-REFERENCE.md:15`; settled recovery design `HANDOFF-NOTIFICATION-SYSTEM.md:39-50,102-110`; current controller `NotificationSetupController.php:212-335`. Outcome-unknown resend is inconsistent with review-only decision; provider status evidence absent. |
| UC-COM-007/008 | GF-19 document authority / domain producer Actions | One canonical family revision binds safe subject/caption/email blueprint and optionally eligible private print artifact/source. Domain producer remains owner of context, recipients and event. | Bridge handoff `notice-template-studio-document-bridge/HANDOFF.md:21-29,101-188`; implementation and integration acceptance incomplete. |
| UC-COM-009/010 | Admissions attempt + Program Head/Guidance participants | Thread participants derive from current attempt/program relationship and current office/capability; in-app notice derives from other current thread participants. | `RecordThreadService.php:138-187,300-399`; `CaseMessageRecipients.php:27-122`; `OpenApplicantSupportConversation.php:98-124`; no runtime observation. |
| UC-COM-001 | ApplicantIdentity / User | Applicant User links through ApplicantAccount to stable identity for inbox ownership; staff rows target User. | `NotificationDelivery.php:87-111`; `NotificationController.php:79-94`; `notification-policy-and-delivery-cohesion/design.md:55-67`. Recipient deletion/retention not inspected. |
Key limits: this finite 37-route denominator and discovered `NotificationIntent`/scheduler sources do not cover all imaginable inputs, static public files or conditional production-only routes. Some indirect/package callsites and all domain producer branches were not exhaustively reviewed. Current notification history is a derived delivery aggregation rather than durable canonical occurrence identity; provider outcome/health evidence is unknown. Corrected notice bridge implementation and UI acceptance remain incomplete. No credentials or personal data are reproduced. No sends, commands/jobs, provider requests, database mutations, builds, or tests were run. Runtime evidence arrays remain empty.

## 6. Activity diagrams

### A. Event → delivery → recipient read or recovery

```mermaid
flowchart TB
  subgraph Domain[Domain command / event owner]
    A[Commit domain transition and scoped intent] --> B{Required / policy-enabled channel?}
    B -->|Yes| C[Create deduped delivery rows in transaction]
    B -->|No optional mail| N[No mail row; mandatory in-app policy remains]
    C --> D[After-commit dispatch]
  end
  subgraph Worker[Delivery worker]
    D --> E[Claim pending or due row with lease and token]
    E --> F{Business intent still current?}
    F -->|No| G[Mark superseded and audit]
    F -->|Yes| H[Call in-app or mail adapter outside DB transaction]
    H --> I{Known accepted / available?}
    I -->|Yes| J[Persist delivered with fenced claim]
    I -->|Known failure| K{Attempts exhausted?}
    K -->|No| L[Persist retrying and due time]
    K -->|Yes| M[Persist terminal failure]
    I -->|Provider outcome uncertain| U[Persist outcome_unknown; no automatic mail retry]
    L --> R[Recovery command dispatches due/expired lease]
    R --> E
  end
  subgraph Recipient[Applicant identity or staff User]
    J --> P{Channel is in_app?}
    P -->|Yes| Q[Own-recipient projection; first surfaced is not read]
    Q --> S{Recipient explicitly marks read?}
    S -->|Yes| T[Set own read_at; delivered timestamp unchanged]
    S -->|No| V[Remain unread]
    P -->|No, mail| W[Transport acceptance is not inbox receipt or human read]
  end
  subgraph Operator[Scoped domain staff]
    M --> X[Inspect redacted scoped occurrence]
    U --> X
    X --> Y{Retry permitted by authority and current business validity?}
    Y -->|No / unknown contract| Z[Hold for reconciliation; do not claim resend]
    Y -->|Yes only under approved authority| AA[Selected delivery retry and audit]
  end
```

Diagram traces UC-COM-002, UC-COM-003, UC-COM-005 and UC-COM-001. `M`/`U` states are supported by worker architecture. Workflow-owned terminal retry authority is settled; unknown provider outcome belongs in review/reconciliation, not resend. Current controller's unknown-outcome resend-after-acknowledgement branch is an implementation/decision mismatch, not the target flow.

### B. Cross-office applicant conversation and read tracking

```mermaid
flowchart TB
  subgraph ProgramHead[Program Head / authorized staff]
    A[Open support thread for attempt and program] --> B{Current selection or targeted follow-up and pre-enrollment?}
    B -->|No| X[Denied; no thread]
    B -->|Yes| C[Create server-owned applicant-support thread]
  end
  subgraph Participant[Applicant / PH / Guidance participant]
    C --> D[Request scoped conversation snapshot]
    D --> E{Current participation relation valid?}
    E -->|No| F[Not found / denied without exposing thread]
    E -->|Yes| G[Return paged sequence and observation token]
    G --> H{Append message while open?}
    H -->|No, stale relationship or closed| I[Denied; no message]
    H -->|Yes| J[Lock attempt/thread; recheck participant and idempotency]
    J --> K{Same idempotency payload already committed?}
    K -->|Yes| L[Return prior message; no duplicate]
    K -->|No| M[Append sequenced message and audit]
    M --> N[Derive other current participants]
    N --> O[After-commit in-app intent]
    G --> P[Submit observed sequence and token]
    P --> Q{Valid token and sequence newer?}
    Q -->|No / stale| R[Reject or leave last-read unchanged]
    Q -->|Yes| S[Advance only this participant's last_read_sequence]
  end
  subgraph RecipientInbox[Notification recipient]
    O --> T[Own inbox row may surface]
    T --> U[Explicit in-app read is separate from thread message read]
  end
```

Diagram traces UC-COM-009 and UC-COM-010. A thread read marker (`last_read_sequence`) and a notification delivery `read_at` are distinct state machines.

### C. Canonical template authoring is a separate workflow

```mermaid
flowchart LR
  subgraph Staff[Scoped office author]
    A[Select canonical family] --> B[Open one draft and immutable version list]
    B --> C[Edit or import owned document]
    C --> D[Review findings and correct draft]
    D --> E[Preview current draft]
    E --> F{Base family and draft revisions current?}
    F -->|No| G[409 conflict; preserve pending work]
    F -->|Yes| H[Publish immutable revision]
    H --> I[Optional test-mail to authorized test destination]
  end
  subgraph Studio[Notice/document studio]
    B --> J[Scoped source access]
    C --> K[Validate private source and content]
    D --> L[Bind acknowledgement to source hash]
    E --> M[Safe preview only; no external fetch]
    H --> N[Pin email and optional eligible print snapshot]
  end
  subgraph Producer[Domain producer and worker]
    N --> O[Later committed event creates frozen delivery snapshot]
    O --> P[Worker sends only frozen context/version]
  end
```

This workflow (UC-COM-007/008) is separate from domain notification policy and delivery. Nodes beyond the currently reviewed route delegation express approved bridge target contract only; handoff says implementation and acceptance are incomplete, so no delivery success is implied.

## 7. Manual disposition

- **Ready to explain with caveat:** own notification inbox/read semantics at source/contract level; cycle domain-specific policy intent; stable identity recipient model; current basic thread participant/sequence/idempotency intent.
- **Operator-only / explain with caveat:** hub/detail are current institution/office/resource scoped. Terminal failed-delivery retry authority is confirmed by the master and settled recovery handoff. **Blocked branch:** current `outcome_unknown` retry action sends after user acknowledgement; settled decision permits review only, so do not teach it as a safe/approved resend. Provider outcome must be reconciled.
- **Research-only:** corrected notice/document bridge. Its implementation is incomplete and earlier completion/compliance claims withdrawn. Do not claim tested responsive email, semantic Word-to-email conversion, successful publish, actual provider acceptance, live mailbox delivery, or browser acceptance.
- This audit is source evidence, not runtime, provider, stakeholder, or production-readiness evidence. All runtime evidence arrays are empty.
