# Communications investigation and research trace — 2026-10-24

Status: **observed source + bounded live UI inspection; planning only**. No implementation, domain data migration, message send, thread read acknowledgement or questionnaire amendment was performed. Later independent trace findings are recorded below when received. Source line references are snapshots, not promises that concurrent files cannot move.

## 1. The missing feature, precisely

General staff office-addressed **Registrar ↔ Guidance operational messaging is absent from the central Messages hub**. It is not correct to say every cross-office communication mechanism is missing: quota governance has a narrow existing program/cycle conversation accessible to specifically granted Registrar staff.

| Channel | Existing behavior | Authority/scope | Evidence |
|---|---|---|---|
| Applicant → office inquiry and staff reply | Applicant or bounded local/testing public guest starts a topic to one office; staff of that office replies/resolves. Staff cannot start as applicant. | Identity/attempt + institution + cycle + one office, existing fresh capabilities and local/testing gates. | `system/app/Admission/Support/ApplicantOfficeInquiryAccess.php:59-112,130-262`; `Queries/ApplicantOfficeInquiryQuery.php:35-50,174-255,294-339`. |
| Guidance ↔ PH/Dean internal case discussion | Real applicant/program-bound staff discussion; applicant and Registrar excluded. | Case relationship, current scoped Guidance/academic authority and exact program. | `system/app/Models/Admission/RecordThread.php:19-21`; `Admission/Support/RecordThreadService.php:90-123,332-425`; `Actions/SendAdmissionSupportMessage.php:84-101`. |
| PH → applicant support, applicant reply | Authorized academic actor opens applicant-visible support; applicant can reply; distinct from internal case discussion. | Existing program selection/referral relationship and own applicant identity. | `Actions/OpenApplicantSupportConversation.php:36-103`; `RecordThreadService.php:392-400`; `CaseThreadAuthorizationTest.php:120-150`. |
| Program quota governance discussion | Existing staff-only program/cycle/topic thread; Registrar needs explicit narrow active quota grant; no applicant details. | `PROGRAM_QUOTA_READ`, quota discussion read/send + current per-user/program/cycle grant; not quota mutation. | `system/app/Authorization/GovernanceAuthorizer.php:56-84,109-125`; `Admission/Queries/ProgramGovernanceDiscussionQuery.php:25-68,212-265`; `Actions/ManageRegistrarQuotaGovernanceGrant.php:144-174,227-245`. |
| General Registrar ↔ Guidance office-addressed topic | **Missing** as a separate persisted message audience/start/reply collection. | Requires approved participant/context/lifecycle/GF-21 contract; do not infer from inquiry/case/quota grants. | `ApplicantOfficeInquiryController.php:116-148`; `Pages/Admission/Inquiries/Index.svelte:70-173`; `MessagingBadgeProvider.php:30-180`. |

Quota UI route: `/setup/programs/{program}/hub?cycle_id={cycle}&tab=quotas`; its discussion is not part of Messages. Existing `ProgramGovernanceDiscussionPanel.svelte` says staff-only and not to include applicant details. Broad office membership must not bypass its topic scope or copy this history. A navigation link can help discover it, but does not satisfy a general office-inbox requirement.

## 2. Actual live observation

Parent used a dedicated Chromium profile and normal existing Registrar login (`registrar.admin@nexiam.test`; unchanged documented demo password). Public ingress `/staff/inquiries` rendered `Admission/Inquiries/Index`, group `offices` with `groups_available.case_threads=false`, `.offices=true`. It displayed two existing applicant inquiries and “Select a conversation to read and reply.” There was no New office conversation or Guidance staff destination. Screenshot `/dev/shm/nexiam-registrar-messages-plan.png` was inspected at1440px.

This was list-only inspection: no transcript opened, no send/resolve/read action, no account reset or business fixture. Session/presence/authentication, list audit and dismissal of the automatic guide can write ordinary evidence; “read-only” does not mean zero writes. One normal signout attempt had no observed logout network request, so this pass does not claim completed signout or a verified second Guidance login. Browser handles/service are released at the end.

Public HTTPS appearance does not establish production-mode eligibility: `ApplicantOfficeInquiryAccess::actor` still rejects outside local/testing. The inspection proves the current deployed Registrar surface, not that production office-inquiry policy has been approved. New office coordination needs its own explicit runtime/activation scope.

## 3. Research items and what they do—and do not—claim

| Current item | Exact wording | Valid feature interpretation | Not established |
|---|---|---|---|
| REG-PU-04 | “The handoff information helps me coordinate with Guidance.” | Usefulness of authorized shared handoff information. | Registrar sending a message to Guidance. |
| REG-PEOU-04 | “Finding the information needed for a Guidance handoff is easy.” | Findability of permitted status/handoff facts. | A staff recipient selector, send or reply function. |
| GUD-PU-04 | “The applicant discussion thread helps me coordinate with the Program Head or Dean.” | Guidance ↔ eligible academic staff case discussion. | Registrar participation or general office messaging. |
| STU-PU-02 / STU-PEOU-02 | “The inquiry reply provides useful information about admission requirements.” / “Using the inquiry function is easy.” | Applicant office inquiry and response. | Staff-to-staff office coordination. |

Primary current sources: `manuscript/sections/04_appendices/04_appendix_j_tam_evaluation_instrument_sheet.md:59-68,79-93,104-114`; deployed guide source `system/resources/views/capstone/research-session-guide/instruments/registrar.md:29-38`. The two Registrar coordination items match between these sources. Other Registrar wording differs (application review versus applicant intake), so do not declare the complete instrument copies identical.

The method section `manuscript/sections/02_chapter_2_methodology/02_5_research_instruments.md:5-21` names Guidance workflow/follow-up interview protocols, Program Head quota/referral survey and three-group30-item summary. Current guide also contains an academic-leader questionnaire not present in the inspected Appendix J. These are evidence-source alignment issues requiring researcher disposition; no manuscript rewrite is part of this engineering plan.

The guide's `use-case-trace.json` B5/B6 trace concerns Registrar handoff information and explicitly does not imply broad messaging or allow private counseling-thread substitution. A secondary current trace remains under independent review; record exact paths/item/task text rather than treating older review drafts, exported DOCX/PDF or defense slides as founder authority.

Appendix J instruction at34-42 and deployed Registrar instruction at23 require untested/unavailable/unauthorized items to remain unanswered, not Neutral; attempted-but-failed functionality may be rated based on the attempt and problems/help are recorded separately. Do not adjust evaluation results or instrument text to hide missing office coordination.

## 4. Existing implementation authority and requirement leads

- `openspec/changes/case-messaging-reliability-and-applicant-replies/proposal.md:27,36-40`: D-092 / FR-054 / FR-082 case scope and explicit exclusion of general Registrar/Guidance messaging; completion is not permission to add an audience.
- `openspec/changes/unified-messaging-hub-and-attention-pulse/design.md:17-21`: fresh real-profile inquiry capability checks; in-memory demo compatibility relation is not persisted registration authority. Older inquiry design requiring persisted demo markers is superseded on this point; local/testing gate remains.
- `GovernanceOwnershipTest.php:233-263`, `RegistrarQuotaGovernanceGrantTest.php:44-117`, `ProgramGovernanceDiscussionTest.php:76-148,159-209`: narrow quota grant/discussion boundary is test-source evidence; no new run claimed.
- `ApplicantOfficeInquiryTest.php:126-257`, `CaseThreadAuthorizationTest.php:43-150`, `DepartmentalGovernanceAndThreadsTest.php:120-148`, `ApplicantMessagingProjectionTest.php:54-128,199-202`: useful existing behavioral suites/seams, not rerun in planning.
- Canonical FR/GF-21 action matrix for the **new** coordination behavior must be promoted in task1.5; do not invent a correspondence between existing FR-054 case chat and a new office-wide grant.

## 5. Legacy and runtime fixture disposition

Read-only legacy search found no human office-inquiry/staff office-message route/page. Legacy `Portal/AiCompanion.svelte:27-49`, corresponding AI route/controller, and schedule-assistant conversation (`legacy_codebase/application/routes/web.php:84-87`, `ExamSchedulingAssistantController.php:144-185`) are AI chat, not human two-office communication. Disposition: PRESERVE current two-pane staff messaging feel; NEW bounded office-coordination audience; REJECT impersonation or legacy role-based authority reuse.

`MessagingAcceptanceDemoSeeder` is guarded for dedicated `nexiam_messaging_acceptance`. It creates applicant inquiries/case threads, not Registrar quota grants/governance conversations or general staff-office topics. Its one-process DB override does not repoint a running web app. Never run its historical seed command against shared/public or assume it creates a paired office-chat scenario. Future Cut C/D must provision a distinct verified isolated runtime and paired fixtures under the approved authority; HANDOFF must document actual actor credentials, recreate command, exact database and starting state.

Read-state caveat: inquiry list/snapshot emits audit; `CaseConversation.svelte:1070-1114,1680-1681` may automatically mark the observed newest transcript read. Preserve read state during investigation by avoiding unread transcript opening. No tests/builds/migrations/seeders were executed for this planning investigation.

## 6. Plan consequence

The four-capability proposal retains content separation/routes and public-only explicit publication convenience, then sequences new general office coordination behind explicit participant/context/lifecycle/GF-21 decisions. Existing handoff/status information and quota governance need separate discoverability/trace work, not replacement or an unqualified missing-feature claim. Research files remain unchanged; their owner must settle which instrument/task copy is current before any research acceptance claim.

## 7. Independent research trace and source-version mismatch

The independent research read corroborated the exact Registrar handoff wording, and identified these additional sources:

- `docs/prd.md:182`, GF-04 capability matrix `04-role-capability-and-data-scope-matrix.md:82-87`, and D-092 authorize PH↔Guidance / bounded PH↔applicant case threads. Public communications FR-088 / CAP-045–051 at PRD216-218 and matrix95-101 are publication, not internal office conversation.
- Current Appendix O `04_appendix_o_use_case_activity_validation.md:85-105` distinguishes Consulted two-way input from Informed read-only notices. Guidance is Informed during application review and Registrar during exam scheduling; its explicit discussion relationship is academic/Guidance. RACI does not itself prove a send/reply path.
- Earlier `manuscript/system-context/research-simulation-tasks.md:24-79` has TASK-R3 application acceptance→Guidance pool, TASK-R4/R5 eligibility/handoff, TASK-A4 academic reply, TASK-S6 applicant inquiry. It is an older four-role/24-task document, not a safe current protocol merely because it calls itself an Appendix N summary.
- Current actual Appendix N is `manuscript/sections/04_appendices/04_appendix_n_ai_architecture_and_privacy_specification.md:1-18`: AI architecture/privacy, not facilitator task cards. Current Chapter2§2.5 and AppendixJ describe30items/3groups; the October6 export manifest `manuscript/exports/research-instruments/print-publication-manifest.json` reports38items/4roleforms and24tasks (8Registrar+13Guidance+9Student+8AcademicLeader). These source sets conflict; publication metadata does not prove which was administered.
- Published Academic Leader form has LEAD-PU-04 coordination with Guidance and LEAD-PEOU-04 ease of replying in the applicant discussion thread. These are academic↔Guidance, not Registrar↔Guidance, and do not settle the missing-office-chat decision.
- Primary Guidance Round2 interview CSV in `manuscript/Phase(RAD-based) Work/01-requirements-planning/Preliminary Interviews & Questionaire/ISPSC Guidance Office — Admission Workflow Validation (Responses) - Round 2 (Interview).csv:1-2` contains one response about Viber/Messenger scheduling coordination and occasional miscommunication. No respondent identity/content dump is reproduced. A single response does not establish the exact Registrar↔Guidance audience requirement.
- `manuscript/Phase(RAD-based) Work/01-requirements-planning/feature-alignment-checklist.md:124-133` explicitly proposed F9 Guidance/Registrar messaging, but its Confirmed/Revised/Remove boxes are unmarked; line162 calls messaging P2 Nice to have. It is a real early idea, not approved current authority. `interview-guide.md:63-71,126-127` contains proposed Registrar handoff/PH-dashboard questions, not completed Registrar responses. `docs/requirements-gathering/requirements-and-interview-brief.md:27-42,84-96` leaves official-versus-convenience communication questions open.

**Engineering decision:** preserve the complete founder request as a proposed capability, not silently narrow it to dashboard visibility; also do not call it an already-approved requirement or a verified TAM task. Researcher must identify the governing instrument/task version before any evaluation claim. Content split and its private engineering proof can proceed after its own approval without waiting for research publication reconciliation. This investigation changes no manuscript, questionnaire, sample count, responses or exported packet.
