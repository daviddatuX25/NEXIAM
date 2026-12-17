# Friendly Message Composition & Separate Notice Documents Handoff

**Status (2026-10-07 current):** Task 11.11 remains OPEN: accepted-v1 history controls were corrected and rechecked disabled/no Save or Publish on the final bundle. The prior isolated frontend regression failed on a `StaffLayout`-only label query; after correcting the fixture to build its real image and `test_mail` state, the `notice-message-attachment` filter reported **1 passed / 5 skipped**. No combined final joined-suite pass, live released-scorecard send, broad founder acceptance, or full-change completion is claimed. Current bounded verification, data revisions, credentials, commands and omissions are in §22. Earlier sections retain historical evidence and explicit omissions.
**Date:** October 5, 2026  
**Change Directory:** `openspec/changes/notice-template-studio-document-bridge/`  
**Governing Greenfield Contracts:** `GF-19 Document & Template Authority`, `GF-20 Operational Notifications`, `GF-21 Capability Authorizer`, `GF-22 UX & State Contract`  
**UI authority:** existing staff shell/UI kit; direct friendly message composer with confirmed Option A layout; one visible Check preview action coordinates Email/Portal and eligible attachment proof; guarded future-only Publish. Existing `ResultSheetStudio` remains the shared physical-document host. Physical document authoring and ordinary result-sheet consumers retain their distinct behavior; no new builder.

---

## 1. Executive Summary

This change preserves the original18-slot canonical mapping as its inventory baseline, not an exclusion whitelist. The separately approved admission document-correction request is a real additive nineteenth authorable notice source; the current intended classification is19 mappings (Admissions6, Examination7, Results6;7 builtins,9 authorable-no-PDF,3 optional-PDF). See current authority correction in §25.6. Earlier sections retain historical evidence and explicit omissions. Read [proposal](proposal.md), [design](design.md), [tasks](tasks.md), the three normative [studio](specs/notice-template-studio/spec.md), [authoring](specs/notice-document-authoring/spec.md), [delivery](specs/notice-document-delivery/spec.md) deltas, and [E2-S33](../../../docs/epics-and-stories-e2.md#e2-s33--author-versioned-notices-with-an-optional-official-document) together. No code implementation, prototype approval or full-change acceptance is implied.

Target: domain list → existing family message direct; the standard shared `ResultSheetStudio` is the physical-document host for eligible families. The current target uses one **Check preview** orchestration and guarded future-only Publish. The physical document host is intentionally distinct from the ordinary template editor / result-sheet list surface; this plan does not introduce another builder.

New message publication selects an exact ready immutable same-family document version or permitted none, never a live report/template/latest pointer. Word upload is document-only for the three eligible families; general email uses the bounded semantic model and existing renderer without Word/XML review. Saving a document version does not silently change a message, send or publish it. Scorecard values remain canonical released-result authority; historical combined versions/import sources/readers are retained unchanged. Preserve original publication/delivery hashes, IDs, private assets and the original scorecard draft; no discard decision is authorized for that draft.

---

## 2. Current Approved Architecture & Technical Contracts

1. **Friendly separate tasks:** direct message composer has ordinary text/token/image controls and visible live Email/Portal preview; no paper canvas/Layers/Inspector/setup stages/Word upload. Separate PDF studio preserves useful incumbent Word/designer controls and correct document labels/source-first entry. Scope/builtin class still decides which actions exist.
2. **Independent artifacts:** new content3 message draft/version owns subject≤255, caption≤500, typed bounded email/actions/assets and optional document_revision_id. Separate notice-owned document draft/generation/lock and ready immutable versions own source/blueprint/paper/catalog/compiler/render data. Gm/Gd are independent; publication pins a fresh exact same-family ready reference, not mutable report data or latest. Original source assets remain UUIDs; document cache IDs are independently scoped numeric IDs, never cast UUIDs or borrowed report IDs.
3. **Private safe sources and result authority:** preserve bounded original-DOCX checksum/package safety, safe PNG/JPEG ownership/MIME/dimensions, HTTPS/exact verified local-origin link policy and no external fetching. New Word is document-only; old Word-to-email/source/report/review remains historical. Mandatory permit/offer fields require actual legacy/domain trace before implementation; scorecard uses existing typed released-result authority, not caller scores/live grades.
4. **Real separate previews:** Email uses production-safe renderer/real responsive HTML390/768/1024px and preview-only verified data-URI images with inert sandbox/CSP; CID production mail stays unchanged. Email/Portal/document/attachment proof digests are independent and stale async results cannot become current. No current proof from an unrelated whole-message/other-artifact lock; final write guards still fresh.
5. **PDF and thumbnail reuse:** actual physical compiler/verified Word/PDF path plus existing DocumentThumbnailService/PdfThumbnailRasterizer; private namespaced numeric artifact/render-digest cache, fresh full-source PNG/PDF authorization and stale job guards. Real first-page thumbnail is presentation-only. Thumbnail failure has honest placeholder/PDF fallback; no generated PNG/byte count/header can certify a blank source or ready version. Temporary PDF/source derivatives cleaned; thumbnail cache never stores email projections/live applicant facts.
6. **Atomic guarded changes and delivery:** fresh CapabilityAuthorizer/scope, artifact guards, canonical actor/payload-bound replay, atomic revision/receipt/audit and no-write409/422. Unknown outcomes/native navigation retain safe typing. New notice-delivery-3 freezes message+exact document/source/render pins, actual recipient facts and independently safe portal; no render/asset/provider/thumbnail work in producer transactions or latest lookup on retry. Old schema1/2 payloads/readers/rendered bytes remain unchanged. Missing email facts/postcommit failures stay email-only; atomic serialization/audit integrity still fails domain transaction.
7. **Policy/class/privacy:** seven configured read-only builtins, nine authorable email-capable/no-PDF families and three optional-PDF families are intended, including the separate admission document-correction notice. The original18 slots remain the comparison baseline, not an exclusion whitelist. Admissions registrar.setup.manage/Registrar; Exam guidance.exam.schedule/Guidance; Results full source/edit/PNG/PDF/test/mutations results.release/Guidance, metadata lists assessment.catalog OR results.release only. No report permission, client flag or role middleware grants notice access; metadata omits private text/assets/preview/thumbnail links and bytes. No arbitrary notice variants/delete/deactivate/channel switches or scoring/release in editors.
---

## 3. Inherited Demo Credentials and Recreate Facts (not newly verified)

The following credentials, origin, reset procedure, and synthetic starting state are inherited from the earlier handoff and [notification-policy handoff](../notification-policy-and-delivery-cohesion/HANDOFF.md#reproduction-seed-credentials-and-evidence-status). They were not revalidated by this planning correction. Environment/seed overrides may differ.

* **Historical base URL:** `http://localhost:18000` (or `http://192.168.192.141:18000`); not a newly resolved runtime origin.
* **Registrar Admin (Admissions Desk & Templates):** `registrar.admin@nexiam.test` / `password`
* **Guidance Counselor (Exam & Results Desks):** `guidance.counselor@nexiam.test` / `password`
* **Applicant Portal:** `http://localhost:18000/applicant/login`
  - Accepted Candidate: Access Key `DEMO-ACPT` / Birthdate `2003-09-25`
  - Pending Candidate: Access Key `DEMO-PEND` / Birthdate `2003-09-25`
* **Staff login path:** `/login`
* **Target feature paths (not proof of implemented hierarchy):**
  - Notice Hub: `/setup/notifications`
  - Admissions family list: `/setup/notifications/admissions`
  - Examination family list: `/setup/notifications/examination`
  - Results family list: `/setup/notifications/results`
  - Family revisions/draft: `/setup/notifications/{domain}/templates/{slug}`, including `admissions/accepted`, `examination/session-published`, and `results/released-online`
* **Inherited recreation command:** from `system/`, `docker compose -f compose.yaml exec app php artisan foundation:reset --force`. This is a destructive reset for a disposable synthetic development database only; it was not run here.
* **Inherited seed ownership/state:** `DatabaseSeeder` invokes `StaffIdentitySeeder` and `JourneyFixtureSeeder`; applicant defaults are in `system/config/seed.php`. Expect synthetic staff and accepted/pending applicant fixtures only. This does not establish notification occurrences, reviewed Word/email revisions, operational delivery history, or a ready bridge demo. Revised feature starting state remains unverified.

---

## 4. Limited Historical Checks and Current Evidence Gaps

The results below were recorded for the earlier implementation, not rerun for the revised plan and not proof of current end-to-end behavior. They do not establish responsive email import, full result/report non-regression, browser acceptance, or delivery correctness.

1. **Historical Notification Feature Directory:**
   ```bash
   docker compose -f system/compose.yaml exec app php artisan test --compact tests/Feature/Notifications/
   ```
   **Historical recorded result:** `Tests: 86 passed (826 assertions)` across 12 test files. This is a notification-suite slice, not the full repository or revised bridge acceptance.

2. **Historical Notice Document Builder Bridge Focused Suite:**
   ```bash
   docker compose -f system/compose.yaml exec app php artisan test --compact tests/Feature/Notifications/NoticeDocumentBuilderBridgeTest.php
   ```
   **Historical recorded result:** `Tests: 6 passed (67 assertions)`; the earlier handoff attributed this focused slice to office-scoped authorization, draft autosave, stale-base 409s, builder/DOCX previews, SHA-256 upload checks, and snapshot immutability. It does not prove semantic Word-to-email conversion or actual responsive email delivery.

3. **Historical Result Sheet Builder & Drafts Focused Slice:**
   ```bash
   docker compose -f system/compose.yaml exec app php artisan test --compact tests/Feature/ResultSheet/ResultSheetBuilderTest.php tests/Feature/ResultSheet/ResultSheetTemplateDraftTest.php
   ```
   **Historical recorded result:** `Tests: 12 passed (153 assertions)`. This is limited builder/draft coverage, not “zero regressions.” The full ResultSheet run timed out; no full ResultSheet pass is claimed.

4. **Historical Pint PHP Code Style Formatter:**
   ```bash
   docker compose -f system/compose.yaml exec app vendor/bin/pint --dirty --format agent
   ```
   **Historical recorded result:** `{"tool":"pint","result":"passed"}`; not rerun and not behavioral proof.

5. **Historical Frontend Production Build:**
   ```bash
   cd system && LARAVEL_BYPASS_ENV_CHECK=1 npm run build
   ```
   **Historical recorded result:** `✓ built in 50.59s` with zero errors reported at that time; no current rebuild or workflow acceptance is claimed.

6. **Withdrawn detector/compliance claim:** The earlier handoff recorded `[]` / “0 findings” for an Impeccable detector invocation and interpreted it as “100% compliant.” That compliance conclusion is withdrawn: it does not establish design quality, the approved hierarchy, responsiveness, accessibility, or workflow acceptance, and no new detector execution is claimed.

**Current read-only evidence and missing acceptance:** The parent agent's authenticated domain-desk/report browser inspection found a giant hard-coded illustrative permit/document and a redundant template catalog. It established the existing UI mismatch only, not DOCX conversion, email rendering, send, retry, or end-to-end behavior. Source inspection of `system/app/DocumentTemplate/Support/DocxTextExtractor.php` shows XML reduced to plain text via `strip_tags`; `system/app/DocumentTemplate/Rendering/LibreOfficeConverter.php` supplies `convertToPdf`, not semantic email import. No existing email importer is proven.

Authenticated browser acceptance of the corrected authoring flow, Word-to-both-output review/reupload, actual Phone/Tablet/Desktop email markup, scoped conflicts, publish, frozen delivery/retry, and unchanged result/report behavior remains open in the existing [tasks](tasks.md). No application edits, tests, build, lint, formatter, reset, upload, publication, or delivery were performed for this planning correction; parent-owned strict OpenSpec validation and review are separate planning checks, not runtime completion evidence.

## 5. Planning Review Record — 2026-10-05

- Parent-run `openspec validate notice-template-studio-document-bridge --strict` passed after the final projection correction (`Change 'notice-template-studio-document-bridge' is valid`; recorded duration 0.45s).
- `FinalBridgeIntentClosure`: PASS for planning coherence, confidence 0.94, no findings.
- `FinalBridgeArchitectureClosure` focused follow-up: PASS, confidence 0.94, no findings; supersedes the earlier inbox-projection finding.
- These are planning validation/review results only. Implementation tasks remain open except the recorded planning-evidence reconciliation; no application implementation, runtime execution, fresh tests/build/lint/formatter, seeded demo, upload/publication, browser acceptance, or delivery is established by this record.

## 6. Prerequisite source trace and producer inventory — 2026-10-05

**Evidence status:** tasks 1.2–1.4 are source-reviewed prerequisite evidence, not exercised implementation acceptance. `ScopeTraceRepair` re-opened the actual legacy Index/Create/Edit/controller, registry and every canonical producer below; the earlier `TraceAndScopeAuditor` report was used as a discovery aid, not authority. Its reminder event-ID wording, mail-channel assumptions, Results family count and scope-existence finding were stale and are corrected here. No tests, formatters, builds, browser mutation, publication or delivery were run for this record. Tasks 1.5–1.6 and all downstream acceptance remain open.

### 6.1 Legacy → disposition → requirements → E2-S33 → pages/states → tasks/tests

Legacy paths below are relative to `legacy_codebase/application/`. They establish staff-facing result-template behavior, not a legacy notice-email importer:

| Opened evidence / observed behavior | Exact disposition and binding requirements | E2-S33 target page/state and OpenSpec/test crosswalk |
|---|---|---|
| `resources/js/Pages/Admin/ResultSheetTemplates/Index.svelte:34–127`; `app/Http/Controllers/Admin/ResultSheetTemplateController.php:29–38,191–221`: Setup breadcrumb, list with Name/Mode/Paper/Status/Actions, separate Create/Edit, explicit active state, empty row, delete confirmation. | **PRESERVE** list-first discovery, breadcrumbs, distinct authoring entry and visible current status; **REWRITE** canonical family/current-version/sole-draft state; **REJECT** arbitrary notice names, delete/deactivate and direct historical activation. Corrected design §§1/3 explicitly supersedes the intermediate notice outer form and redundant catalog, not report CRUD. BR-007; FR-031/035; REQ-UX-003/004/009/012; GF-21/22. | Domain `/setup/notifications/{domain}` → family `F=/setup/notifications/{domain}/templates/{slug}` → `F/edit`; compact purpose/status, immutable history, begin/resume sole draft. Ready, truly empty, filtered-empty, unconfigured, loading/refresh, denied/not-found. Tasks 1.2/1.5,4.2–4.3,5.1–5.4; existing `CommunicationTemplateScopeTest`, `NotificationDomainDesksTest`, `AdmissionsCommunicationTemplateTest`, `ExaminationAndResultsTemplateTest` must migrate; authenticated hierarchy/accessibility checks in 8.4 remain unexecuted. |
| Legacy `Create.svelte:22–198,228–417`; `Edit.svelte:22–154,238–425`; controller `create/edit/store/update:40–189`: placeholder groups, HTML versus DOCX/ODT choice, source replacement, analysis loading, field errors, disabled processing submit, preview loading/error/empty and explicit approximate-preview warning. | **PRESERVE** useful Word/token guidance, separate edit and source identity/settings/preview; **REWRITE** raw HTML into closed semantic email schema, private checksummed sources, attributable conversion report/review, inert preview, atomic scoped revisions/replay/audit. Legacy native confirm bypass of missing placeholders and `allow-same-origin` preview are **REJECTED**, not inherited safety. Notice intake is bounded DOCX only; report ODT/default print APIs remain unchanged. FR-024/031/035; BR-007; REQ-DOC-001/003,REQ-UX-003/004/009/012; GF-19/20/21/22. | Existing shared `ResultSheetTemplateEditor`/`ResultSheetStudio` with explicit notice adapter: Setup short subject/caption, Design/Upload semantic email plus independent eligible print, Check email390/768/1024 + portal + optional PDF. Invalid422 preserves safe input/focus; stale409 retains pending edits and requires reconciliation; transport outcome unknown retains operation key; dirty navigation/discard confirmation; source/review/preview stale; unavailable503 is not success. Tasks 2.1–2.7,3.1–3.6,4.1–4.8,5.4; existing schema/import/action/bridge suites plus frontend adapter/studio tests and 8.2/8.4 are evidence targets, not passed claims. |
| Actual notification Actions/Command inventoried in §6.2; `NotificationIntentDispatcher`, `NotificationRecipients`, `NotificationIntent`, existing policy and delivery tests. No legacy counterpart proves editable responsive email. | **PRESERVE** stable identity recipients, mandatory inbox, producer-owned channels, deterministic event dedupe and after-commit provider work; **REWRITE** shared pre-recipient render into actual per-recipient frozen blueprint/context and independent portal snapshot. Cross-domain admission/exam/release resources are read-only inputs; the bridge never mutates them, authors scores or grants recipients/channels. FR-030/032/033/034/035; BR-007; REQ-COMM-001,REQ-DOC-001/003,REQ-UX-003/012; GF-19/20/21/22. | Reminder is first real proof; authoring status never claims delivery. Policy readbacks remain effective cycle/session values. Required inbox survives email-context/render/asset/provider failures; integrity/serialization/audit failure still aborts transaction. Tasks 1.3–1.4,6.1–6.6 then7.1–7.6 only after genuine reminder proof; `SendExamRemindersTest`, `NotificationPolicyTest`, `NotificationDeliveryTest`, `NotificationDeliveryValidityTest`, `NotificationRecoveryTest` and real browser/mail evidence are required. |

Story authority is `docs/epics-and-stories-e2.md:222–253` **E2-S33** with its existing GWT acceptance; E2-S14/S15 own canonical result documents/release, not competing notice score authority. FR/BR meanings were checked against `docs/prd.md` (FR-024/030–035,BR-007). The named REQ contracts are the existing E2-S33/spec bindings, not newly invented requirements. Legacy conflict/offline/retry safety is **UNVERIFIED**, so target GF-22 states above are explicit rewrites rather than claims of legacy parity. No page/browser acceptance is implied.

### 6.2 Canonical slot / actual producer / context inventory (task 1.3)

Registry source: `system/app/Notifications/Templates/CommunicationTemplateRegistry.php::admissionsSlots/examinationSlots/resultsSlots` — the original inventory is18 slots (Admissions5, Examination7, Results/Consultation6), preserved as the comparison baseline. The approved document-correction producer is a distinct additive authorable-no-PDF slot; current intended inventory is19 (Admissions6, Examination7, Results6). Producer paths below are relative to `system/app/`; `I` = in-app, `M` = mail. Actual intent defaults are **I only** (`NotificationIntent::v1`), regardless of registry channel samples. Every event ID below is SHA-256 of the listed literal input. Dispatcher dedupe is `(event_id,recipient_type,recipient_id,channel)`. All reviewed canonical producers dispatch within their authoritative transaction/mutex and enqueue after commit; this inspection is not a fresh operational test. The newly added source is detailed in §25.6, not retroactively counted as source verification or coverage in this historical table.

Authoritative token-source inventory (read-only to notice code):

- **A:** `AdmissionAttempt` → stable `ApplicantIdentity::fullName()` supplies `applicant_name`; attempt `reference_code` supplies `application_no`; `preferred_program_code` supplies `preferred_program` (legacy single acceptance still blank-defaults if unavailable); attempt `submitted_at` is the candidate source for `submission_date`, but is not currently bound by Submit; `institution_name` comes from matching attempt/identity institution, not global tenant; `portal_url` is the named authorized applicant portal route.
- **Q:** same admission facts plus named `admissions.index` URL for `queue_url`; recipient is scoped active Registrar application-viewer `User`, never applicant. Do not grant this staff alert mail because the registry displays it.
- **E:** assignment → attempt/identity **A** plus session `code`, `starts_at` date/time, room `name` for `session_code/exam_date/exam_time/room_name`; `building` and `seat_number` require actual room/material-seat evidence, **not sample “Main Building”/“A-12”**. These are missing current producer bindings and block authoring-to-delivery expansion where referenced. `portal_url` derives from the allowed applicant route; session institution derives from `academicCycle.institution_id`, compared with attempt/identity/room.
- **C:** cancellation reason is the Action's persisted/audited `$reason`, not reconstructed from arbitrary body text. **R:** correction notes are the Action's `$reason`; currently not bound to `correction_notes`.
- **L:** released-online general tokens are A's name/reference/institution/portal only. Scores/rank/qualification/access keys/answer sheets are forbidden general tokens. Optional scorecard must use immutable matching `ResultDocument`/release binding/checksum, not notice-authored values.
- `tokens=[]` below means the actual registry allowlist is empty; several registry defaults still contain placeholders. This is a **real registry/default mismatch blocker**, not permission to invent tokens or blank them. Each slot must reconcile its owning facts/allowlist before task7 expansion.

| Canonical family; event type / intent template key | Actual producer, recipient/resource/institution | Actual channels/policy; event identity | Complete catalog token source and current gap |
|---|---|---|---|
| admissions/submitted; `admission.submitted.v1` / `admission.submitted` | `Admission/Actions/SubmitAdmissionAttempt.php:193–213`; submitted attempt's stable identity; attempt/cycle institution. | I only; never infer optional M from registry. `admission.submitted:{attempt.id}:v{attempt.version}`. | A: name/reference/program/submission date/institution/portal; current payload has reference and portal action only, no institution/domain/slot or event-context bindings. |
| admissions/new-submission; `admission.new_submission.v1` / `admission.new_submission` | Same Action:215–237; `NotificationRecipients::registrarApplicationViewersFor(identity,authorizer)`; identity institution + active Registrar/capability scope. | I only if cycle `registrar_new_submission_alert_enabled`. `admission.new_submission:{attempt.id}:v1`. | Q: name/reference/program/queue URL; current payload has reference/action, no complete context/institution/slot. |
| admissions/accepted; `admission.accepted.v1` / `admission.accepted` | `AcceptAdmissionAttempt.php:65–105` **and** `AcceptAdmissionAttempts.php:106–136`; per-attempt stable identity, attempt/cycle institution. | Required I; M iff cycle `applicant_status_email_enabled`. `admission.accepted:{attempt.id}:v{attempt.version}` in both paths. | A excluding submission date. Single binds five tokens but uses unsafe blank defaults for unavailable facts; bulk supplies no institution/slot/context. Both must migrate consistently. PDF eligible independently. |
| admissions/dismissed; `admission.dismissed.v1` / `admission.dismissed` | `DismissAdmissionAttempt.php:62–91`; own stable identity/attempt institution. | I + policy-selected M, same status-email policy. `admission.dismissed:{attempt.id}:v{attempt.version}`. | name/reference/institution/portal from A; current context/institution/slot absent. Existing per-attempt application action must remain scoped. |
| admissions/correction-requested; `admission.correction_requested.v1` / `admission.correction_requested` | `RequestApplicationCorrection.php:66–95`; own identity/attempt institution. | I + policy-selected M. `admission.correction_requested:{attempt.id}:v{attempt.version}`. | A name/reference/institution/portal + R correction notes; current `$reason` is not bound to token, institution/slot/context absent. |
| examination/session-published; `exam.session_published.v1` / `exam.session_published` | `Examination/Actions/PublishExamSession.php:179–228`; `assignedApplicantsFor(session)`; session cycle and each assignment/identity institution. | Required I; M iff snapshotted effective publication policy (snapshot → cycle+session override). `exam.session_published:{session.id}:v{session.version}`. | E plus application_no/institution_name (10 tokens). Current event-context has only session/date/time/room/institution; name/reference/building/seat/portal missing and one shared payload currently reused. PDF eligible independently. |
| examination/reminder; `exam.reminder.v1` / `exam.reminder` | `Console/Commands/Notifications/SendExamRemindersCommand.php:88–175`; one published-session assigned assignment/attempt identity per dispatch; resource-derived cycle institution required. | Required I, optional M iff reminder-email policy; snapshot first else cycle+session override; offsets filter windows. `exam.reminder:{session.id}:{assignment.id}:{window}:v{publicationSessionVersion}`. | E's name/session/date/time/room/building/seat/portal (8 actual registry tokens). Current payload has IDs/window/time/static safe portal only, no complete context or scoped resolver mapping. Registry default email additionally references unlisted institution_name: explicit blocker to default conversion, not implicit allowlist extension. **PDF forbidden**. |
| examination/session-cancelled; `exam.session_cancelled.v1` / `exam.session_cancelled` | `CancelExamSession.php:75–95`; captured assigned applicant identities before cancellation; session cycle institution. Separate proctor staff intent at98–118 is not this applicant family. | Applicant I+M fixed producer policy; staff I only with `.staff` template key. `exam.session_cancelled:applicants:{session.id}:v{session.version}` (staff uses `proctors`). | E name/session/date/portal + C reason; no institution/slot/context binding. Do not mix proctor and applicant facts/channels. |
| examination/session-unpublished; `exam.session_unpublished.v1` / `exam.session_unpublished` | `UnpublishExamSession.php:76–133`; applicant identities plus separate `.staff` proctor intent; session cycle institution. | Applicant I+M, staff I only. Clears publication-policy snapshot; future republish takes fresh policy. `exam.session_unpublished:applicants:{session.id}:v{session.version}` (staff `proctors`). | tokens=[] yet default uses session_code; context/slot/institution absent. |
| examination/slot-reserved; `exam.slot_reserved.v1` / `exam.slot_reserved` | `ReserveExamSlot.php:138–173`; created assignment's own attempt identity/session cycle. | I only by actual intent default; reservation guards/mutex own eligibility/capacity/replay. `exam.slot_reserved:{assignment.id}:v1`. | tokens=[] despite name/session/date/time/room defaults; payload has session/assignment/code/time/action, not a typed context. |
| examination/proctor-duty-assigned; `exam.proctor_duty_assigned.v1` / `exam.proctor_duty_assigned` | `AssignProctorDuty.php:52–87`; assigned `User`/duty/session; scoped staff/session cycle, not applicant. | I only by actual default. `exam.proctor_duty_assigned:{duty.id}:v1`. | tokens=[] despite staff/session/date/time/room defaults; payload has duty/session/code/time/action. |
| examination/session-completed; `exam.session_completed.v1` / `exam.session_completed` | `CloseExamSession.php:92–134`; scoped proctors + capability-derived Test Administrator Users, unique by id; session cycle. | I only; completion/grading workflow. `exam.session_completed:{session.id}:v{session.version}`. | tokens=[] despite session_code default; payload has session/code/action, no institution/slot/context. |
| results/released-online; registry `result.released.online.v1`, producer `result.released.v1` / `result.released.online` | `Release/Actions/ReleaseResult.php:153–198`; own stable identity/attempt institution; immutable result document/release. | I+M fixed release workflow. `result.released:{release.id}:v{releaseVersion}`. | L (4 tokens); name/reference/institution supplied but portal token missing; existing document_snapshot references ResultDocument path/checksum. Must bind immutable release authority without scores in general context; PDF eligible independently. |
| results/released-f2f; registry `result.released.f2f.v1`, producer `result.released.v1` / `result.released.f2f` | Same Release Action, face-to-face branch; own identity/attempt institution. | I+M fixed workflow; same release event identity. | tokens=[] despite applicant_name default. Producer has same general event-context as online but `document_snapshot=null`; **PDF forbidden**. |
| results/unreleased; `result.unreleased.v1` / `result.unreleased` | `UnreleaseResult.php:43–72`; release→attempt identity/institution, retraction workflow. | I+M fixed producer. `result.unreleased:{release.id}:v{release.release_version}`. | tokens=[] despite applicant_name default; release/attempt/action available, no institution/slot/context binding. |
| results/consultation-published; `consultation.session_published.v1` / `consultation.session_published` | `Consultation/Actions/PublishConsultationSession.php:38–77`; actual assigned consultation identities, session academic cycle. Registry wording about open booking does not replace producer's assigned-recipient authority. | I+M fixed producer. `consultation.session_published:{session.id}:v{session.version}`. | tokens=[] despite applicant_name default; session code/scheduled_at/action available, no institution/slot/context binding. |
| results/consultation-reserved; `consultation.slot_reserved.v1` / `consultation.slot_reserved` | `ReserveConsultationSlot.php:69–104`; own created assignment/attempt identity/session cycle. | I only actual default; owning reservation/mutex/replay. `consultation.slot_reserved:{assignment.id}:v1`. | tokens=[] despite consultation_date/time_slot/counselor_name/room_name/applicant_name defaults; session/assignment/code/scheduled_at/action available, no context binding. Counselor/date/venue must be verified from owning resources before expansion. |
| results/consultation-online-invited; `consultation.online_invited.v1` / `consultation.online_invited` | `StartOnlineConsultation.php:224–259`; own attempt identity/encounter/cycle; scheduled/immediate branch/access window/result binding. | I only actual default, **not I+M** as old audit asserted. `consultation.online_invited:{encounter.id}:v1`. | tokens=[]; current producer includes institution and generation/window/document IDs but no domain/slot/context. Template must not alter encounter/window authority or include room credentials. |

**Historical renderer and tests:** current `NotificationIntentDispatcher::dispatch/resolveTemplate` resolves before recipient iteration and maps only accepted/session-published/released-online. `NotificationTemplateResolver::resolve` blank-defaults sample keys and renders immediately through `RenderCommunicationTemplatePreview`; unsupported slots keep existing top-level producer payload. These are observed legacy/current branches, not accepted `notice-delivery-2` behavior. Retained top-level `subject/body/action` deliveries and immutable published channel fields must remain unchanged; all 18 slots require exact schema-dispatched historical compatibility tests when expanded.

Existing source-backed test references: `NotificationDeliveryTest` covers submitted/new-submission/accepted/proctor/released/reminder identities; `NotificationPolicyTest` covers submission staff suppression and publication mail suppression; `SendExamRemindersTest` covers24h/1h and dedupe; `NotificationDeliveryValidityTest` covers reminder generation and release validity; `NotificationRecoveryTest` covers authorized recovery; `ReleaseFlowTest` checks released deliveries. Canonical slots without identified targeted context/render tests (dismissed, correction, cancellation/postponement, booking, completion, unrelease, consultation branches) remain **test-coverage gaps**, not inferred passes. `AdmissionFlowTest`, `BulkAdmissionActionsTest`, `ConsultationSessionFlowTest` are regression targets, not proof of semantic email context. Task7 requires producer/channel/token assertions for every row.

Additional actual producers found by `NotificationIntent::v1` inventory are deliberately **outside the canonical 18-slot mapping**: cancellation/postponement `.staff` branches above; `StartExamSession` (`exam.session_started`); `DeliverResultAction` (`result.digital_issued`); `ConfirmPhysicalPrintAction` (`result.paper_ready`); `AutoAssignEligibleAttempt` (`scheduling.{domain}.no_capacity`); `OpenApplicantSupportConversation` and `SendAdmissionSupportMessage` (`admission.case_message_sent`). They retain their owning workflow/static snapshot authority. No imaginary producer, extra family, PDF authority or channel is introduced for them. Cross-domain lookups are read-only; worker retries never obtain current facts to repair frozen missing context.

### 6.3 Locked genuine reminder first-proof contract (task 1.4)

- Exact mapping is `SendExamRemindersCommand::processWindow` → `exam.reminder.v1` / `exam.reminder` → **examination/reminder**. One assignment yields its own stable identity context, template/version/schema/renderer/asset pins and independent safe portal snapshot, never another assignment's name/seat/link.
- Existing supported windows are72h/24h/2h/1h; scan tolerance is±30min for72h/24h/2h and±15min for1h. Omitted `--window` scans configured threshold windows (fallback72h/24h/2h), not automatically all four. Effective policy offsets must contain the requested offset. Snapshot policy wins; otherwise cycle policy plus session override. Preserve published-session recheck, assigned status, publication `session_version` generation and exact event identity above.
- Missing actual building/seat/other required email facts freeze `email_context_missing` with catalog-key-only diagnostics; do not insert sample or blank facts. Required safe inbox remains independent. Reminder registry default's unlisted institution token must be reconciled by the owning reminder implementation rather than presumed valid.
- Freeze blueprint/context/checksum metadata only inside producer commit; no HTML/PDF/converter/asset-byte/provider work there. Postcommit renders the exact frozen branch and verifies bytes. Retry cannot reread a new applicant/session/current template or renderer.
- Reminder is **strictly PDF-free** even if invalid injected document mode exists. Only canonical accepted/session-published/released-online pairs are PDF eligible, separately from broad message coverage. Face-to-face and all unlisted slots remain PDF-free.
- Tasks6.1–6.6 require the actual imported/edited/reviewed/published Word reminder, two distinguishable applicants, current responsive/image parity checks, frozen snapshots and observed policy-selected mail/inbox/replay. They are **not complete**. No expansion beyond reminder is authorized until that genuine proof exists.

### 6.4 Scope/policy prerequisite repair boundaries (tasks 1.5–1.6 remain unverified)

The existing `CommunicationTemplateScope` is now present, unlike the old audit. Review found cached grant decisions (`allows`/`allowsAny`), actor/current mismatch resolution returning current instead of explicit fail-closed reconciliation, duplicated metadata logic and array-supplied token/channel values. The desk registry summary still contains sample/private copy; every desk must pass a strict metadata projection, Results especially. Results no-policy update currently authorizes metadata rather than release; it must require full-source even though it writes no standalone policy.

Approved policy persistence is only Admissions `applicant_status_email_enabled`/`registrar_new_submission_alert_enabled` and Examination `publication_email_enabled`/`reminder_email_enabled`/`reminder_offsets_minutes`, with `expected_version`; schema/version metadata is produced server-side. Session override/snapshot precedence remains unchanged. Unsupported `delivery_controls`, `send_email_body`, `attach_pdf_document`, `enable_portal_download` and any unknown top-level payload key must be rejected through named FormRequests, not inline desk Validator. Frontend removes those controls; Results retains no policy form. Seed/setup provisioning is explicit; **every GET** domain/family/editor/source must be read-only. Scope/privacy/protected endpoints and strict policy tests must be exercised after integration before1.5/1.6 are checked complete.

### 6.5 Scope/policy code handoff — implementation written, verification pending

`ScopeTraceRepair` updated `CommunicationTemplateScope`, the three domain desk controllers, the two existing owning `Setup/UpdateAdmissionNotificationPolicyRequest` and `UpdateExamNotificationPolicyRequest`, and existing `CommunicationTemplateScopeTest` / `NotificationDomainDesksTest`. This supersedes §6.4's observed pre-repair code defects, **not its unverified acceptance status**:

- `resolveInstitution(actor)` uses database-backed active `actorScope`, rejects actor/current mismatch403, and catches only missing-institution records (not arbitrary database/programming failures). `canAccessMetadata(actor,domain,institution?)` / `canAccessFullSource(...)` use `CapabilityAuthorizer::decideFresh` on scoped capability/office decisions; explicit foreign institutions cannot bypass deployment scope. Query/action owners must still compare the actual family/draft/source resource institution and ownership.
- `authorizeMetadata` returns the scoped Institution for safe lists; `authorizeFullSource` is required by every protected source/editor/render/test-mail/mutation caller. Results assessment-only readers cannot use the no-policy update endpoint; release-only staff do not need an additional assessment grant.
- `projectMetadata(model|array)` is a strict canonical allowlist: id/domain/slug/name/description/active_version/family_revision/has_draft/updated_at/channels/supports_pdf/pdf_name. Names/descriptions/channels come from the code registry, not caller-provided authored content; no token sample/context, nested blueprint, private IDs/report/path or protected endpoint is copied. All three desk queries select only metadata columns and draft identity, do not load published copy, and never provision on GET.
- Desk controllers now use the existing exact cycle-policy FormRequests rather than inline validation. Admissions legacy plural aliases are cut over to canonical `applicant_status_email_enabled`/`registrar_new_submission_alert_enabled`; both forms send `expected_version=policy.version`. Unsupported top-level controls/keys are rejected by the owning FormRequest `after()` hooks. Actual policy Actions/expected-version locks and session snapshot/override semantics are unchanged.
- Existing scope tests migrate the removed catalog to domain metadata and family `F`; protected direct edit/editor-state, historical edit/state, drafts/import/review/preview/publish/test-mail and Results policy writes must deny metadata-only users. Tests include fresh revoked grants, changed/inactive office, explicit foreign resource/deployment scope, canonical nested-data privacy, release-only access and all domain/family/editor GET provisioning absence. Existing policy tests now use actual policy version fields and canonical payloads and add strict unknown-key/no-write, stale-version/no-success and cross-office denials.

Additional source clarification: `Room::$fillable` has no building/venue field or relation. `seat_number` has an actual read-only candidate source `ExamAssignment::activeSeatAllocation()->sessionSeat()->seat_label` (`ExamAssignmentSeatAllocation`, `ExamSessionSeat`); the producer owner must validate its current material snapshot/session/assignment relationship before freezing it. No seat label may be invented when allocation is missing. The reminder implementation may explicitly reconcile its allowlist with the actual cycle institution name, but that is not a general registry expansion authorization.

`ReminderDeliveryIntegration` additionally reported a read-only Boost PostgreSQL `rooms` schema inspection: columns are `id,institution_id,code,name,capacity,is_active,created_at,updated_at,default_seating_arrangement_id,space_kind`, with no building/venue field or foreign key. This corroborates the source gap; it does not authorize a fabricated alias. Its written reminder test requires an authored `{{building}}` to freeze `email_context_missing` with missing key `building`; an unused optional catalog key does not fail a blueprint. This is peer-reported schema evidence and written-test intent, not an exercised test result or delivery claim.

Endpoint integration contract: no standalone source/asset byte/download endpoint is introduced by design§3. Protected historical/source identities are available only through freshly authorized `F/edit?version=N`, `F/editor-state?version=N` and owned read paths inside preview/import/publish/test-mail; metadata provides no public/private source links. Endpoint owner migrates all existing template/studio callers to the shared scope and removes GET provision calls/obsolete routes. Scope tests await those integrated exact endpoints.

**Earlier worker-suggested checks (not executed here; now subject to approved minimum§9):** the original proposed scope/policy command was `docker compose -f compose.yaml exec app php artisan test --compact tests/Feature/Notifications/CommunicationTemplateScopeTest.php tests/Feature/Notifications/NotificationDomainDesksTest.php tests/Feature/Notifications/NotificationPolicyTest.php` from `system/`. Reuse actual current gate evidence where it covers these unchanged files; do not repeat passed scopes merely because this historical suggestion exists. Tasks1.5/1.6 require actual recorded scope/policy acceptance, not automatic completion from this worker note. No seeded credentials, runtime origin, test/provider outcome or end-to-end proof was independently exercised by this worker.

## 7. Approved link-policy refinement — 2026-10-05

**User decision:** “Allow verified local origin in development.” Main relayed the explicitly approved choice: HTTP is permitted only for the exact server-configured verified **local** `app.url` origin in `local`/`testing`; every other origin and production remains HTTPS-only. Main reported effective Compose `app.url=http://localhost:18000` from `php artisan config:show app.url`. This is parent-observed configuration evidence, not a new worker-run runtime check or a blanket approval of all localhost/private-network URLs.

The shared authoring/import/schema/renderer policy compares parsed scheme, host and effective port with trusted server configuration; browser payloads cannot supply the environment, trusted origin or locality approval. HTTP foreign hosts, lookalikes, subdomains and different ports do not qualify. All credentials/user-info, protocol-relative URLs and unsafe schemes remain rejected. Link validation/import/render never fetch destinations or remote assets, and no frozen HTTP URL is rewritten into invented HTTPS or replaced by a later application origin.

This refinement changes no UI hierarchy, institution/office/privacy authority, recipient/channel policy, immutable snapshot semantics, image ownership or preview safety. Allowed links stay unchanged in `production_html` but inert in `preview_html`; the empty sandbox, CSP and no-network/navigation boundaries remain binding. Local-development allowance is not production downgrade permission.

Documentation updated: design§§5/6; authoring closed-schema URL requirement/scenarios; delivery renderer URL requirement/scenarios; studio Check link requirement/scenario; proposal boundary and tasks header/4.1 acceptance continuation. `EmailRenderCore` owns the shared implementation helper and schema/renderer callers. Its implementation/environment/origin/parity tests and all reminder/browser/mail/regression gates remain unverified here. Historical planning-only evidence is retained as history; current implementation is explicitly authorized/in progress, not accepted complete. No task checkbox or runtime gate was advanced by this decision update.

## 8. Approved scorecard-only Word/PDF refinement — 2026-10-05

**User decision relayed by Main:** SCORECARDS ONLY — **“Keep Word for PDF; design email separately.”** Normal notice Word-to-editable-email import remains unchanged. The scorecard uses the SAME protected `results/released-online` shared builder; no outer editor, new canvas, public file route, new general-email score tokens or permission is introduced. This is a task7 expansion contract after genuine reminder tasks6.1–6.6, not evidence that those gates passed.

**Existing endpoint and exact agreed shape:** `POST F/import` adds optional `purpose:'email'|'print'`, with omitted purpose still `email`. `print` is accepted only for `results/released-online` under release authority; all other families and `replace_email=true` with print purpose are rejected. Request retains multipart original `document`, full `{base_version,family_revision,lock_version}`, `idempotency_key`, and server-computed purpose/source-SHA payload binding. Success201 returns normal `{draft,family_revision,active_version,content_sha256,operation_id,replayed}` plus **`source:{asset_id,sha256,filename,mime,purpose:'print'}`** and package/typed print-token `diagnostics`. `ImportContractRepair` confirmed these names against private source metadata: opaque owned id, stored SHA, sanitized `original_name`, MIME; no private path and no invented semantic `import` report/candidate/ack or `print_import` alias. Internal response status bookkeeping is not a new public field.

**Safety/state semantics:** use existing bounded `DocxPackageInspector` plus a separate typed canonical scorecard print-token catalog/context. Store/select the original private source through existing `document_mode=docx`/`document_asset_id`; do not alter `email_blueprint`, its email original source, conversion report/candidate/provenance or review acknowledgment when those email digests are unchanged. Normal revisions/guard comparison/payload-bound replay/atomic audit still apply; the complete saved content fingerprint changes and **all preview receipts invalidate**, while unchanged email review stays valid. Publish needs current email/portal/selected-print previews for the new full fingerprint. Failure/conflict retains prior print and email work; prune only unreferenced candidates and preserve published/frozen sources.

**Result authority:** original Word controls layout only. Scorecard print values derive exclusively from canonical immutable released `ResultDocument`/release identity, recipient/institution, checksum and authorized data-provider binding, never browser scores or live mutable grades. General email/portal stays free of scores, ranks, qualification, access keys and answer-sheet facts. Unknown/malformed/required-missing typed print tokens, unsafe packages and foreign/stale/unreleased bindings fail safely, not by stripping score tokens or substituting samples. After commit, frozen source/context/binding controls PDF filling and retry; historical bindings/channel isolation/temp cleanup remain unchanged.

**Integration ownership coordinated:** `ImportContractRepair` owns source-only Action/diagnostics; `EndpointIntegration` owns existing request/endpoint projection; `StateContractRepair` owns saved state/fingerprint/review preservation; `ResultConsultationPrintExpansion` supplies canonical `NoticePrintContext` token/data-provider authority. Existing shared UI owner wires print-source purpose in the same builder after the reminder gate. Exact source-response keys were agreed with Import; canonical context/token validity remains those owners' implementation obligation, not a fabricated producer or runtime proof.

**Documentation only:** proposal, design§§1–5/7, authoring/studio/delivery clauses/scenarios and existing task3.5/4.3/7.5/7.6 continuations were reconciled. No code, new document, dependency, task checkbox, preview/publication/delivery or verification result was produced for this decision update. Source-only preservation/replay/conflict/retention/token/scope/preview/released-binding tests and real scorecard output remain acceptance gates; the normal eligible Word-email-plus-original-PDF proof and reminder PDF prohibition remain intact.

## 9. User-approved minimum verification — 2026-10-05

**Decision relayed by Main:** the user asked to deliver with less testing. Approved response is **reduced verification, not reduced implementation**. Stop full-repository suites, broad regression matrices and repeated unchanged runs. All18 canonical families, scoped authority/privacy, immutable recipient/source/renderer behavior, full specified state/safety handling, scorecard separation and existing report/result defaults remain implementation obligations; no family or behavior is silently removed.

**Baseline evidence at the reduced-verification decision:** Main reported **397 passing backend tests**, **16 unique frontend scopes**, and **production build PASS** at that point; the later mixed400-pass/1-failure snapshot and changed-frontend boundary are recorded in§10.4. These are parent-reported results, not checks run by this docs worker or a full-suite/no-regression claim. Reuse them only for their recorded files/content/results; counts do not prove newly changed consumers, real SMTP, every original-Word/browser path or all email clients. Main's final evidence must retain exact scope/results/failures/warnings; this decision does not invent filenames, assertions or client details.

**Remaining approved minimum gates:**

1. One targeted programmatic check for newly changed critical consumers not covered by retained passing evidence; no repeated unchanged-scope run.
2. A representative **genuine** real Word upload → visible email edit/review → current rendered email/portal preview → guarded publish → authoritative reminder → observed policy-selected SMTP/mail sink plus actual own-recipient inbox → replay/dedupe. Preserve two distinguishable per-recipient snapshots and actual source/report/content/asset/version/delivery identities; current responsive/CID/image/inert-preview evidence belongs to this real slice. Reminder remains PDF-free.
3. One eligible **original Word → actual PDF** path and representative canonical-result/source/scope smoke, including no caller/live-grade score authority and protected/private-source denial. This proves only the selected eligible branch and exercised smoke cases, not all print/tenant/state combinations.
4. Preserve the already-passed frozen-retry/dedupe/historical tests alongside the representative genuine reminder proof as **bounded task6.6 evidence**. The expansion gate still requires the genuine reminder slice plus those actual tests; it does not require a new exhaustive live renderer/schema-upgrade/provider-chaos matrix. Source-only/unexercised upgrade, restored-asset, race, transport-chaos or mail-client cases must be named honestly.

**Explicitly not required as additional execution matrices:** the full repository suite; broad/full ResultSheet/report reruns; repeated unchanged builds/scopes; exhaustive family×viewport×page-state×race×provider-failure runs; every physical/mail-client/image-blocking/dark-mode permutation; full live upgrade/provider-chaos rehearsal. Any applicable already-observed case may be reused with its original evidence, but omitted cases are **not exercised**, never “passed.” Existing authored tests/behavior remain; this decision only narrows the required execution sample.

Tasks8.1/8.2/8.4/8.5 now express this approved minimum and bounded omissions. The task6.1–6.6 genuine-proof-before-expansion dependency remains; no docs edit checks it complete. Final delivery must state actual minimum-gate outcomes and omissions, not full-suite success, zero regressions, universal Gmail/Outlook/Apple Mail compatibility or provider/client arrival inferred from enqueue/fakes. No task checkbox, runtime gate, test/build/formatter or browser/mail action was advanced/executed by this documentation refinement.

## 10. Genuine reminder proof and expansion gate — observed 2026-10-05

**Gate decision:** Main released task7 message/scorecard expansion after the genuine reminder slice. Evidence read by this documentation worker: `/tmp/notice-reminder-proof-final.json` (`acceptance`, `emailWidths`, `emailPreview`, `portalPreview`, `publication`, `applicants`, `mail`, `commands`, `frozenDeliveries`, `finalProvenance`, `cleanup`). Main additionally reports retained reminder tests **28 passed /257 assertions** (the reminder suites include `tests/Feature/Notifications/ReminderNoticeDeliveryTest.php` and `SendExamRemindersTest.php`). This is the user-approved representative live proof plus bounded frozen-retry tests; it is **not** a complete live upgrade/provider-chaos matrix or feature-complete claim.

### 10.1 Actual authoring, publication and frozen pins

- Managed **Chromium149.0.0.0** at recorded local origin `http://localhost:18000`; real fixture `system/database/fixtures/notice-bridge/reminder.docx`. Main observed2921-byte Word upload →7 semantic blocks → visible heading/paragraph edit → attributable review. JSON records the persisted edited heading **“Entrance examination reminder — reviewed browser”** and paragraph ending **“This reminder was reviewed in the shared studio.”** A reupload-comparison screenshot is `/tmp/omp-sshots-1599c7b962e72339.webp`; this does not certify all replacement/conflict permutations.
- Current synthetic email iframe widths were exactly390/768/1024 CSS pixels, empty sandbox, no transform/PDF scaling. Screenshots: `/tmp/omp-sshots-1599ca43913a9bc4.webp`, `/tmp/omp-sshots-1599ca8f36ba9bc5.webp`, `/tmp/omp-sshots-1599ca8f95fa9bc6.webp`. Preview has no scripts/forms, link `href=null`/`ariaDisabled=true`, and default-none/data-image/inline-style CSP. Portal Check is separate (`/tmp/omp-sshots-1599caa2effa9bc7.webp`).
- Publish returnedHTTP200, new immutable version2, `draft=null`, active version2, family revision21, operation `670f2c9c-9462-433c-9cea-db0b80c3ce01`. Current message is **document_mode=none**. Its independently producer-safe actual inbox copy remains the static reminder title/body; the synthetic template Portal Check is not falsely described as that actual inbox text.

| Persisted pin | Actual value |
|---|---|
| Family | `01a10557-dcb0-7007-85a0-b9224bc1b33a` (`examination/reminder`) |
| Published version2 | `01a109f5-3c5c-70f4-a31f-27acb9d17be4` |
| Canonical contentSHA256 | `f7c4a2192cf43ff913632b4bba1d9fe7285bd1b2dff9937bc8279810fe3ca0e2` |
| Original source id/SHA256 | `52e06644-4f2c-4dc2-ae3f-feca77586891` / `6d0de3af057e394bb44dd2f2d806de7a0a17829d88fbf440112abaf62d406e0c` |
| Import report id/SHA256 | `31807575-249e-4649-9c40-3227a769a8db` / `c53dfd1187bc1b452e47107af308af840393255bf4d822014be8b37394267344` |
| Review | actor22 at `2026-10-05T02:41:44+00:00`; emailSHA256 `3b48eee130dbd871635a4443c9117cd11e2fbd50f5d68f24153037cf908f38f4` |
| Image id/SHA256 | `a157a068-2853-4b0e-99e5-8a26811f5e83` / `5ebe188be3bd45dc80680fd26aa5fa2607919db45eab09d45b9fb773cdb518f7` |
| Image parity | Original `word/media/banner.png`: PNG240×64,214 bytes; identical SHA256 in preview metadata and both actual MIME CID inline parts |
| Preview projectionSHA256 | `564b66d0f716eff70a281763e99020c2b178b85b236583e87b8f42ff3b0b0a0d` |
| Retained snapshot/schema/renderer | `notice-delivery-2` / `notice-content-2` / `notice-email-1` |

Encrypted preview/review transport receipts, CSRF/session tokens and synthetic login session material are deliberately not copied into this handoff. The fixture's public demo credentials below are not institutional/provider secrets.

### 10.2 Actual SMTP, own inbox and dedupe

Main ran the durable prepare command for exact version2 (exit0), creating fixture session generation2 at `2026-10-06T02:47:55+00:00`; then the authoritative24h reminder emitter (exit0) created **four delivery rows**: one required inbox and one optional mail for each of two identities. Existing Compose queue sent actual SMTP into **Mailpit**, whose Received headers record both matching recipients at `2026-10-05T02:48:05+00:00`. This proves that local SMTP sink acceptance, **not** external provider or Gmail/Outlook/Apple Mail arrival.

| Recipient / identity / assignment | Frozen event and actual deliveries | Actual mail sink |
|---|---|---|
| Amara NoticeBridge /4522 /3624 | event `71c232c20b14355aaf182987871ceb85173c9a72d1d90b66c8d6eb98b053fce2`; inbox `4971e30a-48b6-4377-803a-cac8ad947ef1`; mail `35f9d145-df86-4bb8-a2c5-94b46b16e843` | `notice.bridge.amara@nexiam.test`; Mailpit `UktLftwABkk8xT5y9nPjNp`; raw `/tmp/notice-proof-amara.eml`, SHA256 `7ef969c821767fdd8905b9af4509dd4f16fd332e5b5b3270aa47ba74a366ff98` |
| Basil NoticeBridge /4523 /3625 | event `717a1bcfbe1fb078cb225ab92a83f6918dfd82eb06639d6c82f3dfaf43bd3737`; inbox `0252e16a-6839-4695-b1e1-ba8b41871d56`; mail `ed701608-1128-4c35-b25d-cab7cdf3a0dc` | `notice.bridge.basil@nexiam.test`; Mailpit `HQhfa2pkw5F44aJvwruthQ`; raw `/tmp/notice-proof-basil.eml`, SHA256 `a47e0375f6b90e6e408a28136acd65209d6cc4c0f238781858ba5be31f4a4861` |

Each actual email has its own name/subject, HTML/plain-text alternative and verified214-byte PNG CID part; JSON records no other-applicant spill, unresolved tokens, PDF or preview data URI in either MIME message. Both applicant accounts independently signed in and loaded `/notifications` withHTTP200: `/tmp/notice-applicant-amara-inbox.png`, `/tmp/notice-applicant-basil-inbox.png`, with required safe reminder and separate **Email accepted by mail service** status.

The exact emitter replay (exit0) created **zero** additional rows; original four row ids/frozen payload fingerprints/statuses and attempts1 remained. Mailpit total stayed4 (two pre-existing baseline messages plus these two); matching recipient mail IDs did not change. Recorded payload MD5 comparison fingerprints are `492fca4dee0e0ab7b9831142a3610ed8` (Amara) and `c224e4b693be04a9efeb64195ccc17d1` (Basil); they are replay-comparison evidence, not substitutes for source/contentSHA256 authority. Cleanup JSON records0 remaining preview iframes, closed isolated applicant/metadata contexts and absent own report cache.

### 10.3 Durable demo credentials, starting state and reproduction

Source: `system/database/seeders/NoticeTemplateBridgeDemoSeeder.php`, `system/app/Console/Commands/Demo/PrepareNoticeBridgeReminderCommand.php`, plus the actual JSON `applicants.actualInputs`. Use **raw eight-character login keys**, not the seeder's decorative hyphenated display strings:

| Synthetic principal | Login / expected authority |
|---|---|
| Amara applicant | `NBRA2345` + birthdate `2004-04-12`; `APP-NOTICE-BRIDGE-A`; own portal/inbox |
| Basil applicant | `NBRB6789` + birthdate `2003-09-25`; `APP-NOTICE-BRIDGE-B`; own portal/inbox |
| Dedicated Guidance author | `notice.bridge.author@nexiam.test` / `password` on a freshly created fixture; `guidance.exam.schedule` + `guidance.results.release`, no assessment grant |
| Metadata-only reviewer | `notice.bridge.assessment@nexiam.test` / `password` on a freshly created fixture; `guidance.assessment.catalog` only |
| Existing Guidance counselor | `guidance.counselor@nexiam.test` / inherited seed default `password`; seeder requires this existing principal and does not reset its password |

Passwords/grants are not overwritten on rerun; environment/fixture changes can invalidate these defaults. Actual raw-key applicant logins are in the JSON; fresh fixture staff password creation is source-backed, not a newly claimed password reset.

Additive seeding from `system/` (local/testing only):

```bash
docker compose -f compose.yaml exec -T app php artisan db:seed --class=NoticeTemplateBridgeDemoSeeder --no-interaction
```

Fresh seed deliberately creates inactive dedicated cycle `SYN-NOTICE-BRIDGE`, room `RM-NOTICE-BRIDGE`, session `EX-NOTICE-BRIDGE-24H` with two assigned accepted **synthetic prerequisites**, outside reminder windows at now+48h, snapshotted1440-minute reminder policy, reminder mail enabled and publication mail disabled. The Word fixture is generated at `system/database/fixtures/notice-bridge/reminder.docx`; fresh family draft starts unreviewed Design/Upload stage2, no print source. Seeding is **not** workflow acceptance, review, publication, preparation or delivery. Existing drafts/publications/schedule/credentials are retained on rerun; it will not replace current version2/proof to pretend a fresh run.

Staff uses `/login` → `/setup/notifications/examination` → `/setup/notifications/examination/templates/reminder` → `/edit` to upload/edit/review/preview/publish. After real publication, use the exact active reviewed version (the observed run used2):

```bash
docker compose -f compose.yaml exec -T app php artisan demo:prepare-notice-bridge-reminder --template-version=2 --no-interaction
docker compose -f compose.yaml exec -T app php artisan notifications:send-exam-reminders --window=24h --no-interaction
```

Prepare only accepts the dedicated local/testing fixture, reviewed new-schema active version, no remaining draft and exact policy/recipient scope; it arms the24h window without emitting. Replaying the same prepared fixture preserves schedule/generation; it does not delete old occurrences or silently rearm new proof. Delivery uses the existing running Compose queue/SMTP. Applicants use `/applicant/login`, then `/applicant/portal` and `/notifications`. Results metadata/author-scope checks use `/setup/notifications/results` and `/setup/notifications/results/templates/released-online` plus protected `/edit`/`/editor-state`.

For an intentionally clean disposable synthetic database only, the previously documented `docker compose -f compose.yaml exec -T app php artisan foundation:reset --force` followed by the additive seeder recreates prerequisites; no new reset was performed for this documentation. Do not reset shared/concurrent data to reproduce. **Current observed state** is published reminder version2/family revision21/no draft, prepared session generation2, two delivered mail/inbox pairs and preserved replay evidence, not the fresh unreviewed seed state.

### 10.4 Bounded current checks, known failure and remaining work

- Main's later integrated backend snapshot supersedes the earlier397-pass baseline: **400 passed,1 untouched report-catalog failure,28 files,2613 assertions**. This is **not** an all-green/global/full-suite pass; exact failure/source details belong to the parent gate record and were not rerun here. Retained reminder frozen/retry suites: parent-reported28/257. Frontend16 unique scopes and build PASS belong to the bundle before later history/source-choice edits; Main requires a changed final bundle check later, not repeated unchanged broad runs.
- JSON proves assessment-only Results domain/familyHTTP200 safe metadata and eight direct protected edit/state/draft/import/review/preview/test-mail/publishHTTP403 denials without protected data. Author scope shows Results editor-stateHTTP200 and Admissions editor-stateHTTP403. These are exercised cases only, not a full cross-institution/private-file matrix. Current report smoke generated/current PDF with notice-email controls absent and no save/activation; initial PDF-paint snapshot is dark, so visual report fidelity is not certified.
- Main reports the JSON graph bootstrap normalizer corrected empty-string/trailing-text decoding; the genuine proof proceeded. **Browser history UI restoration is still pending with SharedStudioIntegration**: JSON `backFailure` shows stale original UI text after Back while authoritative saved server revision18/lock17 retains the edited content. This is not lost server work, but it is not passed navigation/unsaved-state acceptance. Do not mark task8.4/all UI gates complete.
- Task6.1–6.6 expansion gate is accepted **under the approved bounded representative proof**, with retained frozen-context/renderer retry tests; JSON explicitly marks full live pinned-retry/upgrade browser matrix false, mail-client compatibility false, synthetic unknown test-response unexercised. Original Word/PDF eligible output, canonical scorecard print-only source path, all18 message expansion, history fix/changed smoke and remaining reduced minimum gates are still actionable.
- This worker read and persisted existing parent evidence; it did **not** execute tests, validation, build, formatter, browser, seed, prepare, upload, publish or mail. No feature-complete, zero-regression, universal-client or external-provider-success claim is made.

## 11. Eligible original Word/PDF and two-recipient SMTP proof — observed 2026-10-05

**Bounded evidence:** Main reports the live eligible path completed. This documentation worker read `/tmp/notice-eligible-pdf-proof.json`, `/tmp/notice-eligible-mail-summary.json`, the permit seeder source and `ReminderDemoSeeder`'s actual seed/repeat handoff. This is one isolated **Examination session-published** proof, not every eligible print family or mail client; prior reminder version2/proof was preserved. The eligible JSON's introductory Results/source-only references describe intended later smoke, not evidence that its scorecard-only browser cases already passed.

### 11.1 Source, previews and immutable publication

- Canonical tuple: `examination/session-published` / `exam.session_published.v1` / `exam.session_published`. Main observed the real2921-byte original Word fixture `system/database/fixtures/notice-bridge/reminder.docx` → semantic email → visible edit/review → Email/Portal/actual LibreOffice Print Check. The email heading is **“Your examination schedule and permit — email reviewed”**; the PDF deliberately retains the original Word heading/layout rather than using that edited email.
- Original source SHA256 remains `6d0de3af057e394bb44dd2f2d806de7a0a17829d88fbf440112abaf62d406e0c`; selected print is owned original **docx**, independently from editable email. Print previewHTTP200:26257-byte `%PDF-1.6`, `LibreOffice7.4` / `Writer`, SHA256 `c62a1def16905a2d5e1019f9744236b0d93f21837e73e45d431e7addfaeb7f0a`. Screenshots: `/tmp/omp-sshots-1599da239ea63e7c.webp` (email), `/tmp/omp-sshots-1599dad896a63e7d.webp` (PDF).
- Guarded publishHTTP200 consumed actual email/portal/print receipts for the same current fingerprint, created immutable **version2** `01a10a36-131d-732d-a177-e85d73a2f626`, contentSHA256 `3d7b72ab52fefb360e2b4d46e97f4bbfdb3f3e30d9e81f161596cc897375ea26`, family revision10/active version2/`draft=null`, operation `050815d0-4bed-4499-a02b-cd9c655e1a42`. Encrypted transport receipts/session material are not copied here.

### 11.2 Real publication, selected PDF attachments and cleanup

Actual `POST /exams/sessions/21/publish` returnedHTTP302 through the ordinary `PublishExamSession` workflow, advancing session generation2 and freezing material seats **A1/A2** with booklet sets **A/B**. Event id is `8f14151de8b8c6439eff179d0069a6b3b3761d97e20946829a5d053144383ded`. Queue SMTP delivered recipient-specific HTML/plain text, the same verified214-byte PNG CID and exactly one PDF to each **local Mailpit sink** recipient:

| Recipient and frozen deliveries | Actual selected PDF | Observed SMTP |
|---|---|---|
| Celia NoticePermit, identity4525/assignment3626; inbox `7ac768cb-12fb-4642-9705-2d77e6b52b1d`, mail `214cd0b2-6b61-41f4-b661-4b92a0b796e2` | `application/pdf`, attachment `notice.pdf`,26740 bytes,1 page; SHA256 `02d85c51b2dc14a2c192e20ea307c02b3c82a986d6833276991b4621f7bc165a` | `notice.permit.celia@nexiam.test`; Mailpit `LqVgTuXWQ5CAHU7Rs3RgeF`, Received `2026-10-05T04:00:07+00:00`; raw `/tmp/notice-permit-celia.eml`, SHA256 `de5f5b9b5c27aa711c2b49ca6996518312669dedb60a7152102d2d01641707fb` |
| Dario NoticePermit, identity4526/assignment3627; inbox `67909202-fb26-4cad-957c-37045e90018b`, mail `a16a4384-72db-4f45-9e04-c0ff976998dd` | `application/pdf`, attachment `notice.pdf`,26677 bytes,1 page; SHA256 `090d954ff234aede2032a11327fa1c1d469d7ffac8d2ce91c0152fd9b62a496f` | `notice.permit.dario@nexiam.test`; Mailpit `HEPkC3ZtLQA6N25heYqtMX`, Received `2026-10-05T04:00:09+00:00`; raw `/tmp/notice-permit-dario.eml`, SHA256 `da9c191c496959cef8d67254c038718fe09640f428d4f971ffd59262bddc0493` |

Both PDFs report `LibreOffice7.4` producer / `Writer` creator. Main's actual PDF text check confirms each contains its own name, original Word heading, session/date/room and not the edited email heading; Main also reports matching delivery-attempt source-kind `docx`, original sourceSHA and outputSHA metadata. The two `.eml` files preserve HTML/plain alternatives, use `notice-dcc8922d-27fb-414a-828d-bcf04c446e8c@nexiam.inline` for214-byte PNG SHA256 `5ebe188be3bd45dc80680fd26aa5fa2607919db45eab09d45b9fb773cdb518f7`, contain no preview data URI and no other recipient. This is actual original-Word PDF/mail evidence, not rendered screenshots masquerading as attachments.

Preview and mail cleanup snapshots show notice PDF, LibreOffice output and LibreOffice profile directories **0→0**, no added/removed artifacts. Existing unrelated filled/repaired temp inventory remained **628→628**, no additions/removals; it was not deleted to fabricate cleanup. The worker did not repeat cleanup or inspect private files independently. Mailpit version/client compatibility was not captured; this local sink observation does not certify external provider arrival or Gmail/Outlook/Apple Mail behavior.

### 11.3 Durable eligible fixture, material readiness and reproduction

`ReminderDemoSeeder` reports actual `NoticeBridgePermitDemoSeeder` seed and one idempotent repeat both exit0 (tool stdout in that agent's history, no separate artifact). It created/assigned the draft via ordinary `CreateExamSession`/`AssignApplicantToExamSession` under fresh GF-21 actor `notice.bridge.author@nexiam.test`; accepted applicant prerequisites are explicitly synthetic, **not admission acceptance proof**. At seed time no session21 occurrence/delivery was emitted.

| Ready fixture fact | Recorded value |
|---|---|
| Session / room |21 `EX-NOTICE-PERMIT`, draft version1 before live publication; room13 `RM-NOTICE-PERMIT`, capacity30 |
| Schedule | Start `2026-10-09T03:53:00Z`, end `2026-10-09T05:53:00Z` |
| Booklet / Answer Sheet | Booklet5 code `DEMO-ROUTED-MATERIALS`, version8; usable Answer Sheet version6; finalized setsA/B/C/D |
| Arrangement |1 **Main examination layout**,5×6 checkerboard, all-rooms availability; actual published seatsA1/A2 assigned setsA/B |
| Policy | Current cycle policyNULL → authoritative defaults with publication email enabled; session overrideNULL, no global policy rewrite |
| Seed repeat | Same full session comparison MD5 `7123237e3c444115be2c4809078e88c3`, exactly2 assignments; old reminder fixtures preserved |
| Celia login | Raw8 **`NPCA2345`** + DOB`2004-06-18`; `APP-NOTICE-PERMIT-A`; `notice.permit.celia@nexiam.test`; identity/attempt4525, assignment3626 |
| Dario login | Raw8 **`NPCB6789`** + DOB`2003-12-09`; `APP-NOTICE-PERMIT-B`; `notice.permit.dario@nexiam.test`; identity/attempt4526, assignment3627 |
| Staff | Dedicated author / initial fresh fixture `password` unchanged; assessor initial `password` unchanged and assessment-catalog only (§10.3) |

Source-backed additive recreation from `system/`, local/testing only:

```bash
docker compose -f compose.yaml exec -T app php artisan db:seed --class=NoticeTemplateBridgeDemoSeeder --no-interaction
docker compose -f compose.yaml exec -T app php artisan db:seed --class=NoticeBridgePermitDemoSeeder --no-interaction
```

The permit seeder requires the existing generated Word fixture, active academic cycle, currently authorized scoped Guidance actor, usable active/finalized `DEMO-ROUTED-MATERIALS` Booklet/Answer Sheet and active5×6 checkerboard arrangement; it runs the normal publish preflight and fails rather than fabricates readiness. It does not publish/release/send, deactivate real configurations, reset credentials, rewrite prior proof or invent OMR qualification. Existing finalized materials are reused; institutional printer/device/OMR qualification is not claimed. An optional clean disposable `foundation:reset --force` remains the separately labeled reset procedure in§10.3, not a reset executed by this docs worker.

Fresh state: eligible session draftv1 with two synthetic accepted assignments and real publish-ready materials, outside reminder windows; staff separately uploads/reviews/publishes `/setup/notifications/examination/templates/session-published` with `document_mode=docx`, then publishes the session through `/exams/sessions/{id}/publish` with current expected version. Current observed state: immutable notice version2/family revision10/no draft, actual session21 published generation2/material snapshot and two actual PDF/mail/inbox delivery pairs. Repeat seeding preserves that current state instead of replaying publication or modifying the reminder. Applicants use `/applicant/login` with raw8/date and own `/applicant/schedule`/`/notifications`; this proof does not add a new public source/download route.

### 11.4 Latest bounded integration evidence and remaining gates

- `FrontendIntegrationGate` reports the exact changed consumer command `LARAVEL_BYPASS_ENV_CHECK=1 npm run test -- --maxWorkers=1 tests/frontend/notice-shared-studio.test.ts -t 'critical (history consumer|scorecard print source)'`: exit0, **1 file /2 tests passed /15 skipped**,24.61s. The two cases exercise real history-generation/pending-Back consumer and print-purpose source/token/diagnostic isolation; skipped cases are not newly passed tests.
- Fresh production build exit0: **7394 modules,57.64s**, artifacts `artifact://468` / `artifact://469`; fingerprints `app-CnSEPFgD.js`, `ResultSheetTemplateEditor-B2tGhvGK.js`, `noticeTemplateEditorAdapter-BE5xCofM.js`. Existing Svelte configuration/reactivity/accessibility/markup diagnostics and>500KiB chunk warnings remain unsuppressed. These supersede the earlier pre-history/source-choice bundle only for this actual build, not browser acceptance.
- Main reports the reduced newly requested exact scorecard-purpose HTTP check stopped on unrelated consultation SQLite schema-drop setup with **0 assertions**: record **not exercised**, not an implementation failure or a passing consumer check. The original mixed400-pass/1 untouched report-catalog-failure snapshot remains bounded, not global green.
- Main source review confirms **18 exact canonical mapping pairs** and the online encounter visibility correction. The two print P2 source defects are reported closed through retained-Word-story token validation/post-fill unresolved checks and canonical `scores_rows`/`score_table` alias handling using trusted postcommit rows. `ResultConsultationPrintExpansion` confirms code/tests written but ran no checks; new source closure is not an invented fresh test pass.
- Actual Back/dirty-history and scorecard-only `purpose=print` browser smoke are still pending parent/browser closure; canonical scorecard source/binding acceptance and remaining final review/changed gates must be recorded before overall completion. Normal eligible Word/PDF proof is now observed, but all18 full end-to-end runtime paths, exhaustive UI/provider/upgrade matrices and universal mail-client behavior are not claimed. Final master checkpoint/E2-S33 completion update is deliberately deferred until Main's final closure.

## 12. Scorecard source-only GUI proof and newly observed blockers — 2026-10-05

Evidence: `/tmp/notice-eligible-proof-final.json` (minimal public metadata, no grade values copied) and `/tmp/notice-current-word-p2-failure.json`; supplied by `BrowserReminderProof` and read here. These supersede earlier **pending** source-only smoke notes, but they do **not** close overall acceptance: two new actual500 failures and native unsaved Back loss are explicitly retained below. The successful original-Word permit MIME/PDF proof and published reminder remain valid historical exercised cases, not a claim that every later changed path passed.

### 12.1 Actual source-only association and scoped denial

The actual protected Results GUI submitted `purpose=print` and returnedHTTP201 for family `01a109e3-7333-71ae-bf2a-3e29e3e0a9ba`, draft `01a10a3e-b5e1-71ab-bfab-e1b6391c45fa`, active version1/family revision6/draft lock5. Returned source is:

- Opaque asset `fc5dfd7f-676a-4819-b909-c22923c96289`
- SHA256 `f00efe5dac00d01babd34fdd96efb6d0a97569662c8807dc6229fb90c4b75735`
- Filename `generic_results.docx`, DOCX MIME and purpose`print`; no private path
- Typed print diagnostics `valid=true`; missing-required/unknown/unresolved/missing-recommended arrays empty

The nonnull independently designed general email remained unchanged, emailSHA256 before/after `c74a1ea2fb680389c1da22ee407e42004b8a07460212db47e6a091d39f267cad`; provenanceNULL stayedNULL and **no fake report** was created. Full saved fingerprint changed from `920d7ace23beccc32baa9c90eec7d0f8f9e7c88c3d9d170110cbcb06a94aa864` to `89df742ce8724beb8f599f5aea96215d4e7101bb1f3de684b6dafd0d1783fb12`, reflecting selected print source. This verifies unchanged general email/provenance in this case, **not** a nonnull email-review preservation matrix.

Metadata-only assessor21 (`notice.bridge.assessment@nexiam.test`, assessment-catalog only) receivedHTTP403 for source-only import, with no source payload. Canonical read-only smoke found `ResultDocument`919/attempt4519/institution1, ready version1, immutable snapshot present with8 score rows and7672-byte original file matching storedSHA256 `4c99d4c293accb444e25f231f60b4ae7523fcfd4b62f64eec706a83f809005ce`. **Current eligible online releases were0**: the canonical attachment prerequisite was rejected and neither release nor document was mutated. This is a correct negative prerequisite/source-scope smoke, **not** positive online release/binding/score-PDF proof. No actual grade/clinical/personnel values are copied into this handoff.

### 12.2 Actual current failures — not rechecked or hidden

1. **Print previewHTTP500:** `XMLReader::XML(): Argument #1 ($source) must not be empty`, `ValueError`, `DocxPackageInspector.php:472`, after the new post-fill inspection. Owner: `ResultConsultationPrintExpansion`. Existing real permit PDF evidence does not make this newly failed changed branch pass.
2. **DiscardHTTP500 after committed deletion:** PostgreSQL UUID comparison received a64-character semantic digest while pruning communication-template document references; owner `StateContractRepair`, `StoreCommunicationTemplateDocument.php:127`. The temporary permit draft `01a10a5c-0319-7079-964f-bb0f6490984f` was **actually deleted/committed** despite the after-commit failure. Reconciliation records permit active version2/family revision12/no current draft. Do not report this as no commit, silently retry it, delete unrelated files or fabricate successful cleanup.
3. **Native unsaved Back loss:** actual unsaved trailing`!` disappeared on `app-tYBMnmFj.js`, with no dialog; saved general email/source were recovered. Later diagnostics on intervening bundles/hot5179 were separate observations, not a repeated successful Back case. Owner: `SharedStudioIntegration`; final native fix/actual result are pending.

Main was notified of the two new failures before any final completion update. They are real observed failures, unlike the separate0-assertion consultation-SQLite setup blockage. No confirming rerun was performed. The scorecard draft was intentionally retained for developer handoff; no scorecard was published. Source review/no-findings for earlier deltas is not a blanket runtime guarantee.

### 12.3 Current disposition

Task7.4 is reopened for the newly failed changed Word print path; task2.7/7.5/7.6/8.4/final closure remain unaccepted where these failures or missing criteria apply. Main separately reports a real changed DomPDF score-alias control (3209-byte output, SHA prefix`22a5`) and two source-review closures; exact control metadata awaits the parent gate record, and this observation does not certify Word XML or prune cleanup.

Final master checkpoint/E2-S33 completion and the one final strict OpenSpec validation are held until final documents reflect Main's acceptance/fix closures. User-approved less testing is not permission to hide a known failed implementation path. No new tests/formatter/build/browser/SQL mutation, full-suite/zero-regression claim or archive was performed by this docs worker.

## 13. Three-defect continuation — 2026-10-05

Scope is the three recorded failures only. Implementation uses task agents; no database reset, notification resend, new workflow publication, broad review or full suite was run. `/tmp/notice-three-defect-closure.json` records this continuation separately from the retained reminder and permit proofs.

### 13.1 Word print and asset-pruning corrections

- `NoticeDocumentAttachmentCompiler::normalizeGeneratedSettings()` restores the verified original `word/settings.xml` when PHPWord emits it empty, or removes that optional generated part when the original has none. Other empty XML is not accepted. `DocxPackageInspector::parseXml()` reports empty source/core XML as a safe package diagnostic before calling XMLReader.
- A new isolated permit draft `01a10a77-9654-70df-9398-7976b72c7fae` copied immutable version2; actual protected print preview returned HTTP200, 26,257-byte `%PDF-1.6`, output SHA256 `f0199af266d37521849f919d283ccfa7b4139d388b625813917780e6637a5204`, matching the response hash. Source asset `802850f1-d5b0-4705-8f90-03647a195c65` remained the original Word. Extracted PDF retains the original heading and synthetic recipient/schedule, not the edited email layout.
- Before/after temporary inventories matched: 521 existing filled files with identical inventory digest `4cc172a33b9ae0af4111f5e70a90b70473e6b21c71fbedeeaea22a643fb9f1ae`; zero notice-PDF, converter-output and converter-profile directories. Unrelated preexisting files were not deleted.
- Existing concurrent `Str::isUuid` reference filtering was preserved. `deletePending()` now excludes non-string/non-UUID values before database lookup. The narrow pruning regression covers version, draft/provenance, receipt and frozen-delivery retention, semantic finding hashes and a truly unreferenced pending asset. Actual GUI confirmation discarded only the new draft with HTTP200, operation `336d42ac-5e16-467b-9a3c-deecd0ca78a7`, family revision16/active version2/no draft. Original Word, report `293b8291-904e-4071-8f9c-3b4d9b754590` (SHA256 `c53dfd1187bc1b452e47107af308af840393255bf4d822014be8b37394267344`) and CID image remained with their original checksums; the separate scorecard source remained untouched.
- Three changed backend cases passed across scoped runs: safe empty optional/core source XML, asset retention/pruning, and real PHPWord fill before the converter seam. The first compiler-regression attempts correctly rejected malformed synthetic drawing namespaces and incomplete synthetic token context; the fixture was corrected, not the security gates. Final corrected compiler case: 1 passed / 7 assertions. No unchanged passing case was rerun.

### 13.2 Native Back closure and final build

The first input-capture and DOM-reconciliation attempts passed their focused test but failed actual Back. Those failures are retained in the JSON evidence; a transient dialog was not accepted as success. The unnecessary DOM-versus-persisted-state heuristic was removed after identifying actual listener ordering.

Native ordering diagnosis: an isolated Chromium EventTarget registered the non-capture listener first and a capture listener second; dispatch invoked the earlier listener first despite the later listener's `stopImmediatePropagation`. Inertia initialized before the old per-editor listener; the old tests registered their mock downstream listener after the guard and missed that ordering. `initializeNoticeStudioHistoryGuard()` now installs one idle dispatcher before `createInertiaApp()` in `app.ts`; the mounted notice editor activates its callback, and disposal makes it a no-op again. Native input capture remains; normal result/report editor mode is intentionally unchanged.

Final changed frontend check: 2 files / 5 passed / 16 skipped, exercising early listener registration, Back/Forward, clean history, fallback without Navigation API indexes and real shared-editor trailing-character retention/save. Final build passed: 7,399 modules,59.09s; produced `app-tooBl_pb.js` and `ResultSheetTemplateEditor-eDf-bI4_.js`. Existing Svelte configuration/reactivity/accessibility/markup and chunk-size warnings remain. Concurrent work subsequently replaced the build manifest and changed hot-runtime availability; the successful final browser smoke used the normally served current production `app-D4NbT1Ti.js`, without interception or shared-runtime changes. Earlier script-substituted attempts are not passed browser acceptance.

Actual Chromium native Back was issued 3ms after a confirmed new trailing `!`, before the 300ms autosave. The SAME editor node remained mounted, the leave dialog stayed open through an authoritative HTTP200 save, and both DOM and receipt retained the exact typed text. Stay kept it; later clean Back reached the family with no dialog. Screenshot: `/tmp/omp-sshots-1599f856323b4766.png`. The disposable draft was then discarded once through its actual GUI confirmation. Staff `notice.bridge.author@nexiam.test` / `password` was successfully signed in; session renewals during diagnosis did not reset credentials.

### 13.3 Preserved starting state and developer handoff

- Reminder remains published version2/family revision21/no draft, content SHA256 `f7c4a2192cf43ff913632b4bba1d9fe7285bd1b2dff9937bc8279810fe3ca0e2`.
- Permit remains published version2/no draft, content SHA256 `3d7b72ab52fefb360e2b4d46e97f4bbfdb3f3e30d9e81f161596cc897375ea26`; family revision is now16 because of the isolated draft/save/discard, not a new publication.
- Scorecard remains version1/revision6 with original draft `01a10a3e-b5e1-71ab-bfab-e1b6391c45fa`, lock5/stage2, content SHA256 `89df742ce8724beb8f599f5aea96215d4e7101bb1f3de684b6dafd0d1783fb12`. No scorecard was published/released.
- All eight original reminder/permit delivery IDs in §§10–11 still report `delivered`. Their source Word/report/CID bindings are retained. No emitter, retry endpoint, test mail, reset, seed or workflow publication was invoked in this continuation.
- `docker compose -f compose.yaml exec -T app php artisan queue:restart --no-interaction` gracefully rolled out changed PHP to long-lived workers after a read-only empty-jobs check. Delivery worker PID changed from3155159 to4185078 and Compose reported healthy; this was code rollout, not a notification resend.

Resolved local origin: `http://localhost:18000`. Staff login `/login`; hub `/setup/notifications`; direct lists `/setup/notifications/admissions`, `/setup/notifications/examination`, `/setup/notifications/results`; family `/setup/notifications/{domain}/templates/{slug}`, shared editor `F/edit`. Representative families are `examination/reminder`, `examination/session-published`, and protected `results/released-online`.

Current verified author login is `notice.bridge.author@nexiam.test` / `password`. Metadata-only reviewer seed default is `notice.bridge.assessment@nexiam.test` / `password`; Registrar and Guidance inherited defaults remain `registrar.admin@nexiam.test` and `guidance.counselor@nexiam.test` / `password` (not newly reset or signed in here). Applicant raw-key/birthdate logins remain Amara `NBRA2345` / `2004-04-12`, Basil `NBRB6789` / `2003-09-25`, Celia `NPCA2345` / `2004-06-18`, Dario `NPCB6789` / `2003-12-09`, at `/applicant/login`; their earlier actual inbox proof is retained, not rerun.

Additive recreation from `system/`, using existing local/testing foundation prerequisites:

```bash
docker compose -f compose.yaml exec -T app php artisan db:seed --class=NoticeTemplateBridgeDemoSeeder --no-interaction
docker compose -f compose.yaml exec -T app php artisan db:seed --class=NoticeBridgePermitDemoSeeder --no-interaction
```

These commands preserve existing passwords, published notices and delivered fixture state; they do not publish or send. Fresh prerequisites/starting states and deliberately destructive disposable-only reset procedure remain in §§10.3/11.3. Do not reset shared data or replay delivery to reproduce the fixed UI paths.

Acceptance boundary: the requested three-defect continuation is delivered. Retain the earlier mixed400-pass/1 untouched report-catalog-failure snapshot, omitted scorecard HTTP test (consultation SQLite setup,0 assertions), report/result permutations, full suites, live upgrade/provider-chaos matrices, positive live released-scorecard delivery and cross-mail-client compatibility as unexercised/unaccepted where already recorded. No new broad review or full-change archive was performed, and unrelated unchecked tasks are not silently marked complete.

Final documentation gate: `openspec validate notice-template-studio-document-bridge --strict` returned **“Change 'notice-template-studio-document-bridge' is valid”**, exit0. This validates the owning change documents, not the omitted runtime/test matrices or every previously unchecked acceptance item.

## 14. Founder-approved direction: actual modular studio, read-only configured messages

**Planning only.** The founder rejected a separate notice editor/email-outline workbench merely hosted inside shared component files. The reference `http://192.168.192.141:18000/setup/result-templates/2/edit` was observed as the incumbent Word Copy → Upload → Preview studio, with its original document bar, navigation and categorized placeholder picker; ID2 is an example, not a binding. Preserve the same designer and Word interaction framework and put notice-specific settings/checks in existing Stage3. No new canvas, replacement header/stagebar or standalone "Email structure" layout is approved.

### 14.1 Agreed scope and current source facts

| Current canonical class | Families |
|---|---|
| **7 system-only; read-only UI, developer-owned copy** | Admissions submitted/new-submission; Examination slot-reserved/proctor-duty-assigned/session-completed; Results consultation-reserved/consultation-online-invited |
| **8 email-capable, PDF forbidden** | Admissions dismissed/correction-requested; Examination reminder/session-cancelled/session-unpublished; Results released-f2f/unreleased/consultation-published |
| **3 email-capable, PDF eligible** | Admissions accepted; Examination session-published; Results released-online |

These are source-reviewed producer/policy capabilities, not runtime coverage claims. The §14.1 table is the original18-slot baseline and omits the separately approved nineteenth authorable-no-PDF producer; see current inventory in §25.6. Current mail suppression does not remove builder capability. `new-submission`'s flag controls existence of a staff I-only alert, not email. Online invitation has scheduled/immediate copy variants. Result release uses actual `result.released.v1` plus online/f2f template key, not assumed registry event-key equality. Out-of-catalog/staff producers retain their current ownership; the §14.1 omission is not an exclusion decision.

Source evidence: `CommunicationTemplateRegistry`, `NotificationIntent`, `NotificationIntentDispatcher`, `NotificationTemplateResolver`, `Policies/AdmissionNotificationPolicy`, `Policies/ExamNotificationPolicy`, `CommunicationTemplateScope`, `CommunicationTemplateEditorQuery` and existing scope/policy/frozen-delivery tests. There is no current notification-copy configuration file. Initial code target is one `system/config/notification-messages.php`; its title/body/purpose and named copy variants must serve both the protected read-only view and future production-copy resolution. No recipients/channels/authz/event IDs/action-selection logic move into copy config.

**Mandatory copy-parity preflight:** registry defaults, active-version overrides and producer fallbacks currently differ. System-only active versions can currently override portal copy, despite having no mail capability. Initial configured text/variant meanings therefore need comparison and explicit disposition before new-occurrence cutover; do not choose an illustrative email default, erase protected work, silently change current wording or export private authored content into config. Config changes apply to genuinely new occurrence identities only; old inbox/read-state/replay/retry remains frozen.

### 14.2 Actual common-UI seams and compatibility

The current `ResultSheetTemplateEditor` has separate whole markup at `if noticeAdapter`; `ResultSheetStudio` has separate email block-outline markup at `if noticeEmailFlow`. The correction removes those forks and converges on the incumbent document bar, responsive stage navigation, Word picker/upload and shared palette/workspace/Layers/Inspector/history framework. Keep adapter/schema distinctions and flow-native render/capability controls inside that one UI; never turn mm geometry into responsive email.

Existing Stage3 sidebar/viewer and common document bar own notice subject/caption/action, source/review/readiness, Email/Portal/selected eligible Print PDF, email widths and guarded publish/test-mail/return. Ordinary result/report PDF-required Save/Create and activation stay unchanged. Body-only notices have no PDF gate; scorecard Word stays source-only with general email independent. Relocated controls preserve all earlier fields/source/review and notice ordinals1/2/3; do not infer email Word mode from print `document_mode` or treat privately persisted notice originals as lost browser files.

System-only F has no current builder or new authoring/import/preview/test-mail/publication API, even for otherwise authorized staff. Configured title/body and retained historical work keep existing full-source scope; metadata-only readers see purpose/type, not private copy/context/assets. Existing earlier templates/drafts/receipts/sources are preserved as protected read-only inspection/reconciliation, not deleted or auto-published.

### 14.3 Execution map and bounded acceptance

Existing design§10/tasks10.x contain the implementable sequence:

1. Classify canonical variants and resolve effective-copy/config parity.
2. Centralize developer copy and freeze new occurrences without changing old rows/dedupe.
3. Enforce class-based read-only views and server authoring denial.
4. Converge incumbent editor chrome/first two stages and common workbench, with one editor integration owner and separate coordinated Studio owner.
5. Extend existing Stage3 and cut over all callers, removing obsolete parallel UI/helpers rather than copying them elsewhere.
6. Verify only changed consumer behavior, then one batched authenticated desktop/mobile incumbent comparison; fix observed defects together and confirm affected paths once.

Use existing highest seams: real shared-editor interactions/receipt-gated checks and authoritative producer → durable delivery → own-recipient inbox projection. Cover new-config versus frozen-copy/replay, server write denial, suppressed mail without reclassification, actual shared Word/palette behavior and old-draft/source retention. Preserve early native Back listener ordering, XML/settings normalization and UUID pruning. No source-marker/mock-echo/layout-copy tests, repeated unchanged scopes, full suites or broad review loops. Future implementation gets one final Compose Pint/frontend build and strict owning-change validation.

This planning pass edited only existing OpenSpec/story/checkpoint documentation and published one ready-for-agent spec issue. No application code, migrations, dependencies, credentials, published content, queue state or database was changed; no tests/build/formatter, new notification, reset/reseed/republish/resend ran. All current seed credentials/additive commands and preserved starting states remain in §13; the eight delivered reminder/permit rows and unpublished scorecard draft are not fresh acceptance for this UI correction.

### 14.4 Published plan and validation

Ready-for-agent spec: [GitHub issue #12 — Adopt incumbent modular studio for email templates; configure read-only system notices](https://github.com/daviddatuX25/NEXIAM/issues/12), labeled `ready-for-agent` and `bug`. It consolidates the confirmed user stories, module decisions, task dependencies, behavioral test seams and exclusions; approved OpenSpec remains implementation authority. No extra tickets, new planning directory or code implementation was created.

After reconciling proposal/design/all three deltas/tasks/E2-S33/checkpoint, `openspec validate notice-template-studio-document-bridge --strict` returned **“Change 'notice-template-studio-document-bridge' is valid”**, exit0. This is planning/document validation only. Begin implementation with task10.1's class/current-copy parity contract, then the backend and common-UI slices; do not jump straight into another notice layout or repeat the completed delivery/repair proofs.

## 15. Actual modular studio and configured builtin cutover — 2026-10-05

### 15.1 Delivered boundaries

- Canonical server classes were originally seven `builtin`, eight `email`, three `email_pdf`; §14.1 records that historical baseline. Current intended inventory adds the separately approved `admissions/document-correction-requested` as `email`, producing seven `builtin`, nine `email`, three `email_pdf` (see §25.6). Mail-policy suppression does not reclassify an authorable family. Registry defaults do not create channel/PDF authority; result release maps its actual event/template variant.
- `system/config/notification-messages.php` is the single developer copy catalogue: purpose, primary title/body, producer-equivalent fallback and named invitation variants. Read-only PostgreSQL preflight found the seven institution1 builtin families at original activev1/revision1 with no custom successor/draft. Config primary text preserves that effective copy; existing producer fallback differences remain explicit. Actual tokens, predicates, recipients, channels, action destinations and occurrence identities stay in code.
- New builtin occurrences freeze copy once at authoritative dispatch. Frozen rows/inbox/replay/read state do not consult later config; no authored/email/print pins are added. The existing non-null delivery `template_version` retains the intent/schema discriminator, not an authored template selection. Missing primary facts use the configured producer-equivalent fallback only when its actual required facts exist; otherwise dispatch fails explicitly rather than inventing context.
- Staff see configured builtin purpose/copy under full-source scope, without builder/edit/publish controls. Historical versions/drafts/receipts/assets remain protected read-only. Direct new authoring/import/review/preview/test-mail/publish are denied server-side, including otherwise authorized office editors. Metadata-only readers receive no protected copy/context/assets.
- One incumbent editor chrome and one modular workbench: common document bar, stages, Exit/Back/Next, Word placeholder picker/upload, category palette/workspace/Layers/Inspector/history/mobile controls. Semantic flow blocks and px/relative controls replace the old separate email-outline layout; physical print geometry remains separate. Supported direct text and formatted runs render. Source workflow derives from email provenance, not selected print mode.
- Existing Stage3 owns subject/caption/action/source/review/readiness/test-mail, Email/Portal/selected eligible PDF and common guarded Publish. Real renderer widths390/768/1024 are sandboxed CSS viewports, not scaled paper. Body-only has no PDF gate. Protected scorecard Word remains source-only and independent from general email.
- Result-delivery regression exposed a prerequisite: `PrepareResultDocument` silently dropped canonical `current_result_document_id` through mass assignment. Both existing/new ready-document branches now `forceFill(...)->save()` under the existing planning mutex/transaction. No grading, release, status, consultation policy or live document preparation was relaxed/invoked.

### 15.2 Exercised checks and failures retained

- Changed backend scopes across six feature files: **11 unique cases passed across corrective runs**, covering producer/context, builtin dispatch/frozen copy/dedupe/inbox, office scope/denial, suppressed mail, result print binding and consultation policy. Additional current email+portal receipt-gated publication HTTP case: **1 passed /17 assertions**. This is not a consolidated full-suite pass.
- Frontend: **17 unique shared-studio cases passed across corrective runs**, four family cases, two semantic-workbench cases, four native-history-guard cases, and four selected ordinary result-editor/adapter cases. Responsive chrome/stage-host behavioral checks also passed; obsolete source-marker/wording assertions were removed rather than re-pinned.
- Initial joined compile/fixture failures were real: duplicate configured-copy declaration, rune-shadowing local name, invalid conditional component props/@const, missing preview import, disabled-input interaction during reload, ResizeObserver test setup and print-pointer persistence. Corrected at their actual seam. Critical history fixture now waits for the inspector to be editable after authoritative reload; no fake dirty-loading predicate or arbitrary sleep. Final focused history run: **1 passed /16 skipped**,37.98s (`artifact://244`). Diagnostic console instrumentation removed.
- Scoped PHP Pint ran over the feature-owned files, then the corrected dispatcher/result-pointer/fixtures; no repository-wide dirty formatting. Production frontend builds passed after integration. Actual mobile inspection found the sidebar first clipped, then its expanded content overlapped the viewer because the grid row stayed short. The final correction uses the incumbent **mobile flex stack /desktop grid**, not a new layout convention. Final changed build: **52.50s**, existing Svelte initial-reference/accessibility and >500KB chunk warnings remain (`artifact://270`); no clean global typecheck/full-suite claim.
- One manual UI detector invocation returned no findings; it does not replace the following visual/browser proof. No broad audit/retest loop or full-change archive was performed.

### 15.3 Actual browser proof

Normally served compiled UI at `http://localhost:18000`, authenticated as `notice.bridge.author@nexiam.test` / `password`; no shared `public/hot` recreation or substituted page HTML. Incumbent1440px Word/designer reference was observed before implementation, with no template-ID binding.

- Builtin family: configured title/body/purpose read-only at1440/390px; no edit links, document width390 at viewport390.
- Reminder: actual common palette added a paragraph, Inspector edited it and Undo restored the prior seven-block state. Stage3 had Email/Portal only, one no-PDF source option. Isolated drafts were discarded through the actual confirmation.
- Permit: actual Word Copy/Upload/Preview frame and semantic canvas retained the reviewed original. Current Email, Portal and original-Word PDF checks succeeded;768/1024 iframe widths were observed as exact CSS pixels with `sandbox=""`. Real one-page PDF displayed original Word content, not edited email. Guarded Publish enabled only after current selected checks; **not clicked**.
- Final390px reminder confirmation: subject top399px; sidebar bottom2039.67px and viewer top2052.80px, no overlap, document width390. Fields and lower check/width controls were scroll-reachable. Screenshot `/tmp/omp-sshots-159a40de3d5f63d4.webp`.
- Final390px permit **published-version read-only inspection**, without a new draft: subject top375.83px, separate sidebar/viewer, document width390, selected PDF control present. Screenshot `/tmp/omp-sshots-159a422d23edae80.webp`.
- Immediate native typing→browser history Back retained the **same editor node**, exact subject ending `!!`, and open **native** “Leave with unsaved changes?” dialog through saved state. Stay retained the exact value. Screenshot `/tmp/omp-sshots-159a41aaa42dae7f.webp`. Initial automation attempts did not focus/apply input, and a later wait incorrectly searched only explicit `[role=dialog]`; inspecting the actual `dialog[open]` proved the retained native dialog. These were not hidden application passes.

Screenshots are ephemeral workstation captures, not committed acceptance artifacts or a universal email-client certification.

### 15.4 Preserved state, runtime ownership and reproduction

Read-only final PostgreSQL checks:

| Family | Current state |
|---|---|
| Reminder | publishedv2/revision29/no draft; SHA256 `f7c4a2192cf43ff913632b4bba1d9fe7285bd1b2dff9937bc8279810fe3ca0e2` |
| Permit | publishedv2/revision19/no draft; SHA256 `3d7b72ab52fefb360e2b4d46e97f4bbfdb3f3e30d9e81f161596cc897375ea26` |
| Scorecard | activev1/revision6; original draft `01a10a3e-b5e1-71ab-bfab-e1b6391c45fa`,lock5/stage2; draft SHA256 `89df742ce8724beb8f599f5aea96215d4e7101bb1f3de684b6dafd0d1783fb12` |

Revision increases are isolated stage/edit/Undo/discard work, **not publication**. All eight original delivery IDs in §§10–11 still report `delivered`; published bindings and scorecard draft remain. No reset/reseed, emitter, old retry/resend, synthetic SMTP/test mail, live result preparation/release or demo republish occurred. Only our isolated reminder/permit drafts were discarded.

On resumed smoke, existing main Compose app/PostgreSQL were externally stopped and both localhost/LAN refused connections. `docker compose -f compose.yaml start postgres app` resumed existing services and Compose dependencies Mailpit/inference; no recreation/data wipe, other agents' `app-run-*` containers or isolated review/hot runtimes were stopped/removed. During our production build's temporary manifest replacement, one concurrent page request hit `ViteManifestNotFoundException`; after build completion the ordinary page loaded. Do not confuse that transient with a feature error or change shared runtime configuration to hide it.

Current author login above was verified. Metadata reviewer `notice.bridge.assessment@nexiam.test` / `password`, inherited Registrar/Guidance defaults and applicant raw-key/birthdate logins remain as recorded in §13.3; they were not reset or newly signed in here. Additive recreation commands remain:

```bash
# From system/, only when additive demo data is wanted; not run in this cutover.
docker compose -f compose.yaml exec -T app php artisan db:seed --class=NoticeTemplateBridgeDemoSeeder --no-interaction
docker compose -f compose.yaml exec -T app php artisan db:seed --class=NoticeBridgePermitDemoSeeder --no-interaction
```

These preserve passwords/published content and do not send. Do not reset shared data; disposable-only reset prerequisites remain §§10.3/11.3.

Resolved entry: `/login`; lists `/setup/notifications/{admissions,examination,results}`. Representative families: `/setup/notifications/examination/templates/reminder`, `/setup/notifications/examination/templates/session-published`, `/setup/notifications/admissions/templates/submitted`; email-capable editor is `F/edit`. To inspect without mutations use eligible `F/edit?version=2`; builtin earlier history stays inside its protected family view. For future config changes deploy the catalogue with the normal application config-cache/worker rollout; never retry old occurrences to demonstrate new copy.

Acceptance limits from §§10–13 remain: no positive live released-scorecard delivery, cross-client email matrix, full suites, every report/result permutation, live upgrade/provider-chaos matrix or blanket closure of older unchecked tasks. Task10 scope is delivered; full owning-change archive is not claimed.

Final owning-document gate: `openspec validate notice-template-studio-document-bridge --strict` returned **“Change 'notice-template-studio-document-bridge' is valid”**, exit0, after the task/story/checkpoint delivery updates. This validates documents, not omitted runtime matrices. Issue#12 is closed for the task10 correction, not full-change archival.

## 16. Founder-reported usability rejection: one actual permit walkthrough — 2026-10-05

**Request:** choose one existing sample, use it as staff, and record hardships/bugs before deciding whether to abandon the email-builder UI or separate it from document/report authoring. Investigation only: no application edits, tests/build, new implementation contract, publication, sending, reset/reseed or service changes.

### 16.1 Sample and ordinary actions

Authenticated desktop Chromium1440×1000, existing `examination/session-published` family, activev2. Starting family `01a10557-dcab-73b4-8263-93344617f433`,revision19,no draft; published SHA256 `3d7b72ab52fefb360e2b4d46e97f4bbfdb3f3e30d9e81f161596cc897375ea26`, original Word asset `802850f1-d5b0-4705-8f90-03647a195c65`. Selected Begin draft, advanced Setup→Design, edited the existing heading to “Please review your examination schedule” and24px, inspected the existing image, advanced Verify and checked actual email. Then selected Print builder, checked PDF, acknowledged the current Word report, checked all three outputs and inspected publication readiness. Finally returned to Design and inspected the newly exposed Print layout.

No Publish or test-mail button was clicked. Our sole draft was `01a10be8-759a-70b2-8364-bf1b1b93d710`; all findings below are observations, not hypothetical failures.

### 16.2 Recorded findings

| ID | Classification | Actual observation and hardship |
|---|---|---|
| PERMIT-01 | Major validation/readiness defect | Selecting **Print builder** in Verify saved an A4/portrait blueprint with **0 components**. Print Check returned a real **919-byte, one-page blank PDF** and marked it **Checked**. After review acknowledgement and current Email/Portal/PDF checks, UI said **“All selected output checks are current. Ready to publish.”** and visible **Publish was enabled**. Publication itself was deliberately not attempted; server acceptance of the final publish request is therefore unobserved. |
| PERMIT-02 | Major workflow/discoverability friction | Design initially exposed **Email only**. To discover PDF authoring, staff had to reach **Verify**, select **Print builder**, return to **Design**, then select the newly appearing **Print layout**. The output/source decision is downstream of the authoring step it unlocks. It did not convert the existing Word permit into editable print content; the new print workspace was blank. |
| PERMIT-03 | Major authoring visibility/capability gap | The existing actual banner displayed in email Check, but the design canvas showed only **alt text plus asset UUID**. Image inspector exposed one owned-asset dropdown, alt text and dimensions; no replacement-file/image-upload action was visible. Staff cannot visually judge the image while editing it. This is an observed control gap, not proof that no private import API exists. |
| PERMIT-04 | Major comprehension/review friction | A simple email heading edit returned Word conversion review to required. Five findings exposed `page_control`, `normalized_style`, `image_alt_review`, `word/document.xml` and XPath-like paths. All their boxes were already checked, but staff still needed a separate **Acknowledge current report and corrected email** action. No plain-language explanation tied the new heading edit to the stale Word review. |
| PERMIT-05 | Major preview discoverability friction | On first Verify entry, the large viewer was blank and said **“Choose an output above…”**. Actual **Email · Check required** was at **y1787.92** in a1000px-high desktop viewport, below source controls and the long Word findings inside the sidebar. The preview controls were neither above the viewer nor visible without scrolling that separate pane. |
| PERMIT-06 | Moderate coupled-workflow friction | Changing only the print source removed the already-current email preview/check. Acknowledging Word review then removed the print check; staff had to check Email, Portal and PDF again. The publication revision guards explain a shared bundle, but their current projection creates repeated work across otherwise separate outputs. No cross-output content overwrite was observed. |
| PERMIT-07 | Moderate context/language friction | With **Print layout** selected, the stagebar still described Design as **Build email**. The family list emphasized canonical families, immutable versions and frozen published pointers rather than showing a recognizable sample/message or document thumbnail. These are implementation concepts, not the staff task. |

### 16.3 Evidence and limits

- Actual editor/image-placeholder screenshot: `/tmp/omp-sshots-159a479d7b3b8aa2.webp`.
- First Verify entry/blank viewer: `/tmp/omp-sshots-159a47ac6a3b8aa3.webp`.
- Actual email Check showed edited heading and the real banner: `/tmp/omp-sshots-159a47ba633b8aa4.webp`.
- Blank PDF visibly loaded as one white page while **Print PDF · Checked**: `/tmp/omp-sshots-159a48141f3b8aa7.webp`.
- All checks/current-ready/Publish enabled: `/tmp/omp-sshots-159a4849867b8aa8.webp`; DOM inspection confirmed visible Publish `disabled:false`.
- Newly exposed blank Print layout under **Build email**: `/tmp/omp-sshots-159a48753efb8aa9.webp`.
- Actual preview bytes copied from the iframe into `/tmp/nexiam-permit-builder-hardship.pdf`. `pdfinfo` reported1 A4 page/919 bytes; `pdftotext ... -` emitted no text. Read-only PostgreSQL confirmed the selected print blueprint contained0 components. These captures are ephemeral workstation evidence, not committed golden artifacts.
- Browser-selector timeouts involving duplicate hidden controls, role selectors and native navigation waits were resolved by inspecting actual DOM targets/outcomes; they are **not counted as application defects**. Discard committed and navigated back; no discard failure is claimed.
- This is one desktop sample and normal editing/source/preview actions, not a broad technical/design audit, all-family proof, mobile run, delivery test or independent dual-agent Impeccable assessment. No fixes, probes in application code or permanent regression tests were added.

### 16.4 Cleanup and decision boundary

Discarded only our identified draft through the actual confirmation. Final read-only query: activev2,revision26,no draft, same published SHA256 above. The revision rise19→26 reflects isolated draft/edit/source/review/stage/discard work, not publication. Other feature drafts, frozen deliveries, published assets, scorecard work and other agents' services/code were not edited/reset.

**Recommendation, not an approved redesign:** separate staff-facing **email composition** (subject/body/allowlisted tokens/owned images/live responsive preview) from existing **document/report template authoring** (Word or physical print layout). Let a notice optionally select an eligible published document/template binding as an attachment. Keep institution/office/capability gates, actual producer context, immutable occurrence snapshots, delivery/dedupe and source integrity. Do not move scores/release authority into email, and do not delete historical versions/assets or frozen deliveries.

The evidence supports rejecting the current combined email-authoring workflow, not deleting all notification infrastructure. The email and PDF contents/renderers already behaved independently here; the observed coupling is principally authoring navigation, review/readiness and preview lifecycle. Fixing the blank-output guard alone would not solve the recorded staff hardships. Reusing the PDF/report builder as another email canvas would retain the same physical-page versus responsive-email mismatch.

At the end of this investigation, the replacement choice was pending and issue#12 was reopened. Subsequent founder approval of separate friendly composer/document authoring and existing PDF/thumbnail reuse is recorded in §17; it is planning authority, not retrospective acceptance of the rejected code.

## 17. Founder-approved separation and friendly PDF/thumbnail interface — 2026-10-05

### 17.1 Confirmed decisions and superseded assumptions

Founder accepted the ASCII plan and explicitly added: use real PDF preview and the existing thumbnail service like other sheet-builder consumers, and keep the interface friendly. The current approved model is **family workspace → direct message composition /independent physical document studio → explicit attachment version → one final Publish message**.

This supersedes active same-editor-for-email, late Stage3 source selection, one combined mutable draft/whole-fingerprint checks and new default Word-to-email authoring. It does not delete notification delivery/scope/token infrastructure, import history, source assets or ordinary report/result consumers. Source/schema/API/UX contract is in design§11 and all three existing deltas; current task frontier is tasks§11, not earlier unchecked conflicting tasks.

### 17.2 Staff-facing acceptance

- Family shows recognizable Message subject/sample/state/direct Edit message; only eligible families show a Document thumbnail/state/version/direct Edit document/Preview PDF and current attachment version.
- Composer directly edits subject≤255, caption≤500, ordinary rich content, permitted fields/actions and actual visible owned images with upload/replace/alt. Live real-HTML Email/Portal previews and Phone/Tablet/Desktop controls are visible; no Word/XML/paper/Layers/Inspector or empty preparation stage.
- Physical document editor is directly entered and source-first, using familiar Word Copy→Upload→Preview or Designer Setup→Design→Preview/Verify. Save document version creates an independently ready immutable definition, not a send/message publication.
- A newer document does not silently replace the current pin. Return offers Use version N /Keep version M after preserving pending message work through real save/reconciliation; save failure/unknown/conflict stays with the user's text.
- Document image/thumb is actual first-page PNG from verified PDF through the existing service; full Preview PDF shows actual PDF. Thumbnails are not email preview or validity proof. Unavailable thumbnail has honest placeholder plus valid PDF fallback; foreign/stale cache outputs are rejected.
- Mobile Write/Preview, reachable persistent actions, keyboard/focus/associated errors and plain Loading/Saving/Draft saved/Not saved/Conflict/Preview updating/current/error/Document not ready labels are required. Published/Sent/Ready needs real receipts, not simulation or technical success slogans.
- Content/check invalidation follows the independent matrix. Editing email never forces unrelated PDF review, replacing Word never alters email, and ordinary text editing never reopens raw Word conversion findings.

### 17.3 Existing-source reuse facts and stop gates

`DocumentThumbnailService` accepts int IDs, validated surface namespaces and source digests; it already delegates to PdfThumbnailRasterizer and performs private bounded PNG/atomic-cache/lock/cleanup checks. Notice document draft/version numeric IDs and separate `notice-document-drafts`/`notice-documents` namespaces avoid UUID casts/report ID collisions. Canonical render digest includes document source/definition, paper/catalog/compiler/renderer/synthetic-context inputs; a message digest or mutable ID alone is insufficient. Existing ReportTemplate warm job loads mutable report rows specifically, so use a notice-owned warm adapter rather than a fake ReportTemplate or duplicate rasterizer/cache.

The report update controller mutates rows/source in place; reuse its editor/compiler/PDF tooling, not mutable report attachments/permissions/activation/deletion. Frozen message/doc references must remain exact immutable definitions. General scorecard email remains score-free and actual document values remain canonical released-result identity/version/generation.

Still gated:

1. Actual required-field catalogue for permit/offer must be derived/approved from legacy/domain evidence; current NoticeTemplateSurface.required=[] does not authorize an invented list or blank PDF acceptance.
2. An isolated interactive frontend prototype and founder walkthrough must prove the agreed screens/ordinary/error/recovery/mobile use cases before replacement production UI. This approval is NOT the prototype acceptance.

No new dependency, schema migration, UI/API, generated thumbnail, prototype, tests/build or runtime acceptance was created by this planning reconciliation.

### 17.4 Build graph, preservation and next action

Tasks11.1/11.2 may gather catalogue/prototype evidence independently, then11.3 approval gates the changed UI. Actual HTTP blank-source safety precedes complete reminder message-only, document/PDF/thumbnail, explicit permit attachment/delivery, remaining legacy/offer/scorecard and all18class clean-cutover cuts. Each is end-to-end domain+UI behavior, not scaffolding followed by deferred UX. Integration closes with focused behavior, joined build/scoped format, Standards+Spec and actual staff/default sheet-builder walkthroughs; old broad unexercised matrices remain explicit.

Earlier verified author credentials/additive recreation commands and original published/delivery/scorecard facts remain §§13/15/16; they were not recreated or revalidated this planning turn. Last actual permit observation is activev2/revision26/no draft/same SHA in §16; reminder/scorecard retain their prior recorded boundaries, not fresh assertions. Preserve original publications/hashes/IDs, eight delivered rows, scorecard draft, Word/images/reports/review refs and old renderer branches during additive mappings. No reset/reseed/resend/retry/republish/branch checkout/hot override/services or other-agent source edits.

Next work is the first gated catalogue/prototype evidence, not immediate production implementation. Issue#12 remains open; its old `ready-for-agent` label is removed pending these explicit gates so unattended work cannot rebuild the rejected interface. No new tickets or competing planning directory, GLOSSARY or ADR file was created.

### 17.5 Published planning evidence

Reconciled existing proposal/design/all three deltas/tasks/E2-S33/checkpoint/HANDOFF; updated [issue#12](https://github.com/daviddatuX25/NEXIAM/issues/12) title/body to the approved separation and published [the gated plan comment](https://github.com/daviddatuX25/NEXIAM/issues/12#issuecomment-5994806267). Issue remains OPEN and its old ready-for-agent label was removed. No new implementation tickets were created.

`openspec validate notice-template-studio-document-bridge --strict` returned **“Change 'notice-template-studio-document-bridge' is valid”**, exit0 after reconciliation. This is planning-document validation only; no new runtime/prototype/thumbnail or usable-product acceptance is claimed.

## 18. Approved first implementation gates: catalogue trace and isolated prototype — 2026-10-05

### 18.1 Required-field evidence, not guessed requirements

Read-only source investigation completed before source-gated production work:

| Subject | Verified authority / disposition |
|---|---|
| Legacy admission slip | Legacy routes `routes/web.php:93–94,115,235–238` lead to AdmissionSlip services/preview/PDF. D-078 at `docs/greenfield-foundation/13-decision-and-batch-approval-matrix.md:235` explicitly omits this artifact from target answer-sheet identity flow. Its printed fields are historical evidence, not new mandatory permit/offer requirements. |
| Current permit/offer catalogue | `NoticeTemplateSurface::placeholderCatalog()` and `NoticePrintContext::catalog()` return `required=[]` for non-scorecard types. Registry tokens are allowlists/sample context, not a mandatory-document list. No authoritative mandatory permit/offer field catalogue was identified in the examined legacy/domain/code sources. |
| Scorecard required field | `TemplateFieldAliasCatalog.php:218–220` requires `applicant_reference`; aliases include applicant_number, applicant_no, ref, ref_no, app_no and app_num. Preserve this existing rule. |
| Scorecard recommended fields | `TemplateFieldAliasCatalog.php:226–228` recommends applicant_name, scores_rows and overall_pct; do not silently promote warning-only fields into required ones. Actual production values remain canonical immutable released-result authority. |
| Offer program wording | `AdmissionExaminationNoticeContext.php:78–79` obtains preferred_program from preferred_program_code. It is a preference, not authority to promise enrollment/admission into that program. No new mandatory admitted-program field is inferred. |

**Founder disposition, approved:** require the canonical `application_no` document field for admissions/accepted offer and examination/session-published permit. Keep other allowlisted fields optional/recommended; do not promise `preferred_program` as an admitted/enrolled program. Preserve the scorecard's existing canonical `applicant_reference` requirement, aliases, and recommended fields.

Task11.1 catalogue disposition and trace are complete. The founder approved the described workflow but did not review the prototype; task11.3 records this accurately and does not claim prototype acceptance. Production11.4+ is authorized.

### 18.2 Isolation and preservation baseline

Created `/home/user/Projects/NEXIAM-notice-separation-prototype` on `prototype/notice-message-document-separation` from committed HEAD without switching root master or staging its concurrent changes. Prototype code lives under its `system/resources/js/Pages/Setup/Notifications/Templates/` only; approved planning is read from current root, since the isolated checkout's original HEAD predates this new plan.

Read-only baseline before prototype rendering: reminder activev2/revision29/no draft, SHA `f7c4a2192cf43ff913632b4bba1d9fe7285bd1b2dff9937bc8279810fe3ca0e2`; permit activev2/revision26/no draft, SHA `3d7b72ab52fefb360e2b4d46e97f4bbfdb3f3e30d9e81f161596cc897375ea26`; scorecard activev1/revision6 with original draft `01a10a3e-b5e1-71ab-bfab-e1b6391c45fa`,lock5/stage2, SHA `89df742ce8724beb8f599f5aea96215d4e7101bb1f3de684b6dafd0d1783fb12`. All eight original reminder/permit delivery IDs still report delivered. No reset, seed, workflow emitter, retry/resend, test mail, publication or production draft mutation was performed.

### 18.3 Runnable isolated prototype and actual evidence — 2026-10-06

Review URL **`http://192.168.192.141:18037/`** was actually opened in Chromium; local URL `http://127.0.0.1:18037/`. No staff login is needed because every fixture/persona/receipt is explicitly synthetic and portable HTML is not an authorization boundary. The existing application remains at18000 with its rejected current editor; no production route or bundle was replaced.

From the isolated worktree:

```bash
node system/resources/js/Pages/Setup/Notifications/Templates/serve-notice-separation.prototype.mjs
```

This starts only the owned prototype HTTP listener on18037. It reads the self-contained `NoticeSeparation.prototype.html` and sends bounded synthetic document requests to a stateless PHP subprocess in the already-running root Compose app. It does not boot the application kernel/routes, query models, migrate, queue/send/publish or change runtime config files. In-process file/cache/filesystem roots and render artifacts are per-request private scratch; only those owned paths are cleaned. Host PHP was absent, so no host-PHP or production build is claimed.

Observed renderer paths:

| Actual request | Result |
|---|---|
| Synthetic builder permit | HTTP200, real1-page A4 PDF16,515 bytes, PNG8,999 bytes, PDF/PNG SHA matches returned values; pdftotext shows the supplied synthetic permit content. |
| Generated actual sample Word offer | HTTP200, PhpWord-generated DOCX→existing filler/LibreOffice→real1-page PDF14,404 bytes, PNG6,186 bytes, matching hashes and actual source_origin synthetic_word_sample. No admitted-program promise. |
| Uploaded safe Word with canonical applicant/reference/session placeholders | Initial422 exposed missing canonical application_no in prototype context; corrected path HTTP200, real PDF13,395 bytes, PNG4,143 bytes, uploaded source hash and PDF hash match. Invalid non-DOCX bytes remain422. |
| Empty definition | HTTP422 with no successful output; UI ready-version save stays disabled, correction alert is focused and associated with title/content. |
| Initial fixture assets | Actual synthetic permitv2, offerv1 and scorecardv1 PDF/PNG are embedded; first eligible workspace has real thumbnail/Preview PDF before new editing. They are not copied from live applicant documents. |

Prototype rendering reuses existing DomPdfPrintRenderer or DocxTemplateFiller/LibreOfficeConverter plus PdfThumbnailRasterizer. DocumentThumbnailService fingerprint is reused; its persistent read/store/cache lifecycle is **not exercised** and responses state thumbnail_cache:not_written. This is prototype proof, not completion of production task11.6. Current source/catalog/business readiness remains subject to the approved field gate and later production tests.

Actual browser controls exercised:

- Direct reminder composition and synthetic saved state; caption-only edit leaves Email Current and marks Portal stale, shared subject edit marks both stale.
- Actual image insert/replace/alt controls. Initial full-rerender/idless-alt bug kept only the first typed character and replacement failed to update body; stable-ID correction now retains full alternative text and changes both body/preview bytes. No blocking alt prompt remains.
- Published message version is separately labelled from saved draft revision; reminder shows no misleading version:null PDF text.
- Actual builder and Word PDF viewer/first-page PNG; saving document3 leaves published message/pin2 and current Email/Portal unchanged. Explicit Use3 only changes the message draft.
- Unknown-save/conflict keeps local edits, and attempted save/navigation does not claim a resolved receipt. Real browser Back and Stay retain exact typed subject.
- At390px, document width equals390; Write/Preview and persistent actions are reachable. An initial desktop-resize bug produced452px overflow/no mobile actions and was corrected without discarding edits. Actual iframe client widths390/768/1024 were measured after outline/containment correction, not inferred from button labels.
- Blank current document removes current PDF proof/disables ready save; final role=alert correction is beside printed content, focused and aria-describedby-associated.
- Builtin and Results metadata-only prototype projections omit edit/document/review controls and private visible content; this demonstrates UX, not real GF-21 server authorization.
- Guided thumbnail-unavailable flow actually runs all5 controls: current real PDF remains present while thumbnail is intentionally withheld, ready document3 is saved and message pin2 stays unchanged. Initial inert data-step lookup was corrected; the final walkthrough reports complete. This is a simulated thumbnail-failure state, not a claim that the rasterizer failed.

Initial startup SyntaxError/undefined export, PHP-r global-use warnings contaminating JSON, invented/missing sample tokens, image/state synchronization, mobile overflow, document-error state binding and guided-step wiring failures were retained and fixed at the observed input/output seams. No warning suppression, fake successful PDF or test/source-marker substitution was used. Browser pending native prompt once killed its worker; automation failure was reported separately and is not counted as application success.

Ephemeral captures: initial actual workspace `/tmp/omp-sshots-159a7522683f4133.webp`, direct composer `/tmp/omp-sshots-159a6a836d77aee0.webp`, mobile controls/image `/tmp/omp-sshots-159a754747bf4134.webp`, actual builder PDF `/tmp/omp-sshots-159a6df1187f4131.webp`, Word journey `/tmp/omp-sshots-159a7874ad7f4135.webp`, focused empty-source correction `/tmp/omp-sshots-159a7a7b20ff4136.webp`. These are workstation observations, not committed golden artifacts or founder acceptance.

No permanent tests/full-suite/formatter/production build was run for this throwaway prototype; actual endpoint and browser runs are the smoke evidence. It does not implement production storage, scope/authz, publication/mail, source migration, full sheet-builder reuse or private-thumbnail cache behavior. File-open mode permits message freeplay only; actual PDF generation requires the isolated server and root Compose app/vendor/classes/LibreOffice.

### 18.4 Final preservation and explicit human gates

Final Boost read-only query could not boot because another agent's shared `routes/web.php:256` referenced undefined xiamSessionLockSeconds. That unrelated source was not changed or rerun to confirm. Direct read-only PostgreSQL via the existing Compose postgres container verified the same reminderv2/revision29/hash, permitv2/revision26/hash, original scorecardv1/revision6/draft lock5/stage2/hash, and all eight delivered rows. Scratch inventories for owned notice-document, thumbnail and generated-upload prefixes were0 after render cases. No original source or production draft was deleted/reset.

Task11.2 prototype is built and locally exercised but was **not reviewed by the founder** because the supplied address was unreachable. The founder approved the described workflow and the source-field disposition (`application_no` required for permits/offers; existing scorecard `applicant_reference` rule preserved). The prototype is not production acceptance or a prerequisite. Task11.4+ proceeds; the integrated production journey still needs actual verification.

The isolated prototype source remains on `prototype/notice-message-document-separation`, outside root master. Its owned `notice-separation-prototype` listener was stopped after the founder said the prototype was unnecessary/unreachable; no shared Compose/app/review listener was stopped or changed. Other agents' dirty files/index, hot/review assets, branches and services remain theirs.

### 18.5 Primary-source capture and document gate

Prototype code and portable context were committed **only** in the isolated worktree as `c98d80e` (`prototype/notice-message-document-separation`); root master/index were not staged or committed. The branch contains the HTML, bounded Node/PHP-r runtime adapter and its existing HANDOFF pointer, not production implementation. No push or new implementation ticket was created.

Root task11.2/story/master/HANDOFF now record the exercised prototype and explicit open approval gates. Strict owning-change validation returned **“Change 'notice-template-studio-document-bridge' is valid”**, exit0; this is document validity, not founder UI/catalogue approval or completion of production tasks.
## 19. Founder authorization and implementation start — 2026-10-06

After the isolated prototype URL proved unreachable from the founder's device, the founder requested an ASCII description of the proposed production surfaces and then said to proceed with implementation. The production plan is the existing OpenSpec §11/task graph and issue#12. The ASCII is a scope explanation, not a claim that a running product or prototype was reviewed. No further prototype walkthrough is required.

The approved minimum print source field is canonical `application_no` for permits and offers. Scorecards retain their existing canonical `applicant_reference` requirement and aliases; recommended fields remain warning-only. Source mapping is in §18.1. Task11.4 implements the required-field/blank-source gate at the existing current-PDF and publication seams; task11.6 must enforce the same catalog before creating new immutable ready document versions. No live notification or publication was used for verification.

## 20. Production task11.4 — nonblank and required print-source gate — 2026-10-06

The current notice print catalogs now require `application_no` for `admissions/accepted` and `examination/session-published`. Existing Results scorecard `applicant_reference` and aliases remain unchanged. The same field requirement is confined to physical-document validation; the retained old Word-to-email import path does not acquire it.

`NoticePrintContext` now derives builder bindings and DOCX source meaning from typed/verified inputs. It rejects zero printable builder components, Unicode-whitespace-only source, missing required bindings, and unknown DOCX tokens before issuing a current PDF receipt. A verified embedded raster image remains printable source even without extractable text. `NoticeTemplateSyntheticPrint` maps these source failures to actionable422 responses; `CommunicationTemplateState::assertPublishable` rejects the same invalid source before publication mutation, version creation, receipt or success audit. Incomplete document drafts remain saveable. No byte-size or PDF-text threshold is used.

Observed Compose test results:
- `tests/Feature/Notifications/NoticeDocumentBuilderBridgeTest.php`: **17 passed /202 assertions**. Covers zero/whitespace/missing-reference builder sources, uninstantiated component-template tokens, inactive versus referenced DOCX headers, empty draft persistence, actual builder PDF preview, blocked publication with unchanged version/audit/operation-receipt state, both permit and offer catalogs, and image-only DOCX source semantics.
- `tests/Feature/Notifications/NoticeEmailPreviewAndTestMailTest.php`: **16 passed /111 assertions**. Covers blank DOCX, missing `application_no`, unknown DOCX field, current PDF receipts absent on rejection, valid filled DOCX cleanup, and no regression to independent message import.
- `tests/Feature/Notifications/AdmissionsCommunicationTemplateTest.php` named catalog case: **1 passed /14 assertions**.

The immutable notice document-version/thumbnail/attachment entities do not exist yet; task11.6 must apply the shared source guards before any new ready version or attachment receipt. The reminder now has a direct production message-only editor; other eligible families retain the rejected combined path until their independent document cuts and task11.10 caller migration. Task11.4 was a backend safety cut, not end-to-end feature acceptance. No live published notification, delivery, source asset or draft was reset or changed.

### 20.1 Founder clarification: no default sample PDF

The founder confirmed that an empty initial template/default for PDF-eligible notifications is acceptable and no sample PDF needs to be generated before authoring. This is an incomplete draft only: it cannot receive a current PDF Check, become a ready version, or satisfy an attachment/publication gate without meaningful printable content and applicable required fields. Keep `NoticeTemplateSurface::defaultBlueprint()` empty; do not add a fabricated/synthetic sample PDF to the default family card.

## 21. Production task11.5 — message-only reminder and delivery schema3 — 2026-10-06

The Examination reminder now opens directly into a message-only composer. It stores `notice-content-3`, retains old message versions, validates bounded `notice-email-1` content and family-owned raster assets, and keeps Email and Portal output digests/receipts independent. The page includes typed-token run editing, formatting/inline links, lists/tables, owned image upload/replace/alt controls, synthetic verified-staff test-mail receipt handling, future-occurrences-only publication wording, and Stay/Leave recovery for Inertia/native navigation. Direct reminder Word/email import and import-review operations are denied. No reminder PDF, print controls or fake default/sample PDF is exposed.

Reminder delivery freezes exact schema3 message/version pins and separate recipient facts. Portal content remains independently deliverable when required email context is missing. Schema3 carries no print attachment; forged print pins, wrong family/slug and invalid renderer pins are rejected. Historical schema1/2 readers and payload meanings remain unchanged.

Observed tests:
- `tests/Feature/Notifications/NoticeMessageComposerTest.php`: **7 passed /89 assertions**. Includes HTTP save → independent Email/Portal previews → reload → stale Portal proof blocked without version/audit/receipt/delivery writes → fresh Portal proof plus unaffected Email proof → immutable future-only publish and exact replay.
- `tests/Feature/Notifications/NoticeMessageDeliverySchema3Test.php`: **5 passed /96 assertions**. Covers exact per-recipient pins, independent inbox/email failure, immutable schema2/3 delivery, private inline raster handling and no PDF attachments.
- `tests/Feature/Notifications/NoticeDocumentBuilderBridgeTest.php`: **17 passed /202 assertions**. Includes the message-only endpoint/privacy boundary and rejection of direct reminder Word import.
- `tests/Feature/Notifications/NoticeEmailPreviewAndTestMailTest.php`: **16 passed /111 assertions**; `tests/frontend/notice-message-composer.test.ts`: **16 passed**.

Actual read-only browser proof used the existing Guidance Clerk (`guidance.clerk@nexiam.test`) at `/setup/notifications/examination/templates/reminder/edit`. The built page rendered with the active reminder v2, family revision29, no draft. At1280px, Write and Preview render side-by-side; at390px, the Write/Preview tabs switch without horizontal page overflow. Captures: `/tmp/omp-sshots-159af67e68dda9f3.webp` (desktop) and `/tmp/omp-sshots-159af6918edda9f4.webp` (phone Preview). The browser smoke did not save, request a server preview, send test mail, publish/republish or change live data. The complete save/check/publish path is covered against the isolated test database above; no SMTP/provider delivery was exercised.

Preserved shared app state: active reminder v2/revision29/no draft, existing source assets/deliveries, and all original publications unchanged. No reset, reseed, live send, resend or result release.

## 18. Verified document bridge, permit pinning, and handoff — 2026-10-07

The 2026-10-07 continuation verified the independent document/PDF workflow and closed the permit message/document pin and frozen-delivery work (Task 11.7), plus additive preservation (Task 11.8). The three previously closed defects remain verified; see §13 for native Back, PHPWord optional settings, and PostgreSQL-safe asset pruning evidence.

### 18.1 Permit attachment binding and publication

- Attachment-binding digest calculation is unified across `NoticeDocumentStudioController`, `NoticeMessageState`, and `noticeMessageComposer.ts`. Nullable document version selection (`none`) is supported.
- `family_revision` is excluded from attachment receipt identity, so caption/email changes do not stale an unchanged attachment proof. Publication enforces `notice_document_version_id` pin matching.
- Draft saves and composer queries preserve legacy `document_revision_id` and new `document_version_id` compatibility.
- Authenticated headless Chromium verification as Guidance Counselor (`guidance.counselor@nexiam.test`) was performed at:
  - `http://localhost:18000/setup/notifications/examination/templates/reminder` — countdown reminder is message-only; no PDF.
  - `http://localhost:18000/setup/notifications/examination/templates/session-published` — permit has optional eligible PDF; UI showed Published version 2, Edit message, and Create document.
- Existing reminder/permit delivery rows, hashes, and Mailpit evidence were preserved untouched. No database reset or duplicate resend occurred.

### 18.2 Reported focused verification

- Backend: `NoticeDocumentAttachmentDeliveryTest` **8/8 tests, 40 assertions**; `NoticeMessageComposerTest` **7/7, 89**; `NoticeMessageDeliverySchema3Test` **5/5, 96**; `NoticeEmailPreviewAndTestMailTest` **16/16, 111**; `NoticeDocumentLifecycleTest` **56/56, 443** — **92 tests passed / 779 assertions** total.
- Frontend Vitest: `notice-message-attachment.test.ts` **5/5**; `notice-document-studio.test.ts` **37/37** — **42 tests passed** total.
- Laravel Pint dirty check: clean (`{"tool":"pint","result":"passed"}`).
- `npm run build`: compiled clean, **7,437 modules transformed in 53.97s**.
- The test/build/format results above are the reported focused verification for this checkpoint, not a full-suite claim.

### 18.3 Credentials and safe recreation

Use the existing local/testing fixture and do not reset shared data:

```bash
docker compose -f compose.yaml exec -T app php artisan db:seed --class=NoticeTemplateBridgeDemoSeeder --no-interaction
docker compose -f compose.yaml exec -T app php artisan db:seed --class=NoticeBridgePermitDemoSeeder --no-interaction
```

Staff: `guidance.counselor@nexiam.test` / `password`; login at `http://localhost:18000/login`. Applicant permit fixtures: Celia `NPCA2345` / birthdate `2004-06-18`; Dario `NPCB6789` / birthdate `2003-12-09`; login at `http://localhost:18000/applicant/login`. Reminder proof fixtures: Amara `NBRA2345` / `2004-04-12`; Basil `NBRB6789` / `2003-09-25`. For the author account, `notice.bridge.author@nexiam.test` / `password` is documented in §13. These are synthetic local/testing credentials; seed reruns preserve existing passwords and publications.

Historical snapshot only: at the time §18 was written it recorded reminder v2/revision21, permit revision16 and eight delivery rows. This is superseded by the read-only current-state ledger in §22 (reminder revision29, permit revision26 and 14 delivered rows). No publication or resend is implied by later revision changes. Task 11.6–11.10 implementation closure and remaining acceptance limits are summarized in §22; do not treat this older section's checkpoint as the current handoff or full-change acceptance.
## 22. Tasks 11.9–11.12 implementation and bounded verification — 2026-10-07

### 22.1 Status and evidence boundary

Tasks 11.9 (offer/canonical scorecard implementation) and 11.10 (current caller cutover) are implemented under this change and `system/`. Delivery and authoring slices were separately integrated; the final source-only delivery and authoring reviews reported **no findings**. This is source review evidence, not a runtime guarantee. All current authorable message families use the separated composer; the seven developer-configured builtin families remain read-only. New Word documents are physical-document sources only; there is no current Word-to-email import or combined print/email editor escape. Canonical score values can only be sourced from the immutable released `ResultDocument` binding; the composer exposes no score, rank, qualification, access-key or answer-sheet tokens.

Task 11.11 is **not complete**. The 11/7 cutover means 11 authorable canonical families versus seven configured builtins, not 11 of 7 records: three Admissions authorable, four Examination, four Results; seven builtin families across domains. The read-only browser sample opened all eleven authorable entries, all seven configured builtins, Results metadata-only routes/denials and ordinary report/result defaults. The accepted-v1 history defect is now closed in the current browser bundle: a fresh real Chromium GET loaded `app-BYP7stG_.js`; mutable native controls were disabled, no Save/Publish control appeared, and screenshot `/tmp/notice-accepted-v1-history-retest.png` records the result. This closes that specific read-only issue only, not Task11.11.

### 22.2 Focused checks and failure-only closures

- Initial joined changed Pest run: **149 passed, 13 failed, 1,753 assertions**. This was not a pass. Repairs were followed by rerunning only the failed scopes; no subsequent combined joined run was made and no aggregate post-fix total is claimed. The previously reported named failures were addressed at their actual scope: authoring retained legacy print/provenance on first save and uses canonical `document_revision_id`; delivery stopped mutating ready immutable documents, supplied full guards/idempotency to attachment checks, and asserted the documented operations projection rather than an intentionally redacted resource field. Other failed-only request/preview/operations scopes passed after their individually reported corrections. Do not sum overlapping retries into a unique test total.
- Changed frontend Vitest scopes passed after failed-only repairs. The latest physical-document suite has **36 cases**; composer/attachment and shared-studio/preview scopes were also reported passing. The corrected read-only regression fixture uses a real image and `test_mail` state; its `notice-message-attachment` filter reported **1 passed / 5 skipped** (not a six-pass claim). These are scoped test results, not full frontend coverage. The authoring maintainer separately reports scoped Pint passed; the final delivery/failed-scope run also reports scoped Pint passed. No repository-wide formatter claim.
- Final production build after the mobile layout and accepted-history fixes: `npm run build` in `system/`, **7,432 modules transformed in 1m13s**. Existing Svelte state/accessibility and >500kB chunk warnings remain. This supersedes the earlier 53.54s build note.
- The 390×844 final-bundle check on the accepted composer measured action bounds x=211.91–379.5/y=795–833.5 and Xiam launcher x=330.5–372.5/y=732–774: **no overlap**, 21px vertical gap, 390px document/body width. Screenshot `/tmp/notice-accepted-mobile-postbuild.png`. Earlier pre-fix overlap screenshots remain historical only. Desktop read-only inspection was 1440×1000; phone document width was 390px with no horizontal overflow. Interface scale reached 125% maximum; keyboard browser zoom did not establish larger text scaling.
- Real Chromium read-only route coverage: all 11 authorable entries returned 200 for their authorized office, seven configured builtin family pages exposed no authoring controls, and scorecard metadata was available to the metadata-only user while direct scorecard authoring/document endpoints returned 403. Guidance Counselor's Admissions request returned 403; Registrar Clerk opened all three Admissions authorable families and the accepted/Official Offer family (200). Ordinary `/reports`, `/release`, and `/setup/result-templates` returned 200 and showed the existing Standard Passing Report and ICAT Results defaults. No action, edit, upload, preview/check, publish, test mail, send, retry or release was performed. A guessed legacy builtin `/edit` suffix returned 404 (missing route, not an authorization denial).
- Permit and reminder v1/v2 history screens were read-only in the observed browser state. Following the accepted-v1 correction, a fresh browser GET verified its native editable controls disabled/no Save or Publish control on the current built bundle (screenshot `/tmp/notice-accepted-v1-history-retest.png`). The prior isolated frontend regression failed on a label query in a `StaffLayout`-only render; after correcting the fixture with the real image and `test_mail` state, the targeted `notice-message-attachment` filter reported **1 passed / 5 skipped**. Current message composer used PNG/JPEG images only and showed real token catalogs; it did not offer DOCX/Word import. Separate `/document/edit` exposed source-first Word-versus-designer choices, but no draft/source was available and its save/check/version controls were disabled.

### 22.3 Real PDF/PNG boundary and canonical score proof

No safe isolated browser/runtime fixture existed for a production browser sequence of document draft → Check PDF → immutable PDF and first-page thumbnail → ready version → explicit message pin. The shared permit/accepted families had no document draft/ready version; shared state was intentionally not seeded or changed. The isolated SQLite `NoticeDocumentLifecycleTest` was run earlier: **56 tests / 443 assertions** exercised real PDF output/hash, ready-version persistence, PDF retrieval and a thumbnail-job PNG signature. This is real producer/test evidence, but it is not browser evidence, no PDF/PNG byte-count/hash artifact is available here, and it does not prove the explicit pin UI journey.

The current runtime had no eligible released-online scorecard to send. Source and focused tests preserve canonical immutable released-result authority and reject caller/foreign/unreleased values, but no positive live scorecard release/delivery was performed. A source-only scorecard association/pin is not evidence of an actual released scorecard. No result was released, republished or sent.

### 22.4 Current data state, migration boundary, and safe demo handoff

Read-only current-state record: reminder is version 2, family revision **29**, with original SHA-256 `f7c4a2192cf43ff913632b4bba1d9fe7285bd1b2dff9937bc8279810fe3ca0e2`; permit is version 2, family revision **26**, original SHA-256 `3d7b72ab52fefb360e2b4d46e97f4bbfdb3f3e30d9e81f161596cc897375ea26`; scorecard remains active version 1/revision **6**, original draft retained with SHA-256 `89df742ce8724beb8f599f5aea96215d4e7101bb1f3de684b6dafd0d1783fb12`. The current read-only delivery count is **14 delivered rows**, not the historical eight copied into §§9–18 and older checkpoint entries. Earlier “eight” statements remain historical observation counts only; this later count reflects the current database record, not a resend in this verification. Original reminder/permit hashes and scorecard source/draft remain preserved.

Only the three targeted additive migration batches corresponding to migrations 39–41 were applied sequentially: current `document_revision_id` FK columns/copy contract. They added the canonical pin contract and copied legacy pin values where applicable; no pin backfill rows were mutated in the observed state. No broad migrate, reset, reseed, shared ready-PDF fixture, new publication, release, send, retry or resend was performed.

Local/testing login and route paths (not claims of fresh seeding):

- Staff login: `http://localhost:18000/login`; Notice Hub `/setup/notifications`; Admissions `/setup/notifications/admissions`; Examination `/setup/notifications/examination`; Results `/setup/notifications/results`.
- Guidance Counselor: `guidance.counselor@nexiam.test` / `password`.
- Registrar Clerk: `registrar.clerk@nexiam.test` / `password` (existing `StaffIdentitySeeder` default; no password reset was run).
- Results metadata-only reviewer: `notice.bridge.assessment@nexiam.test` / `password` (existing `NoticeTemplateBridgeDemoSeeder` entry; assessment-catalog capability only).
- Representative family paths: `/setup/notifications/examination/templates/reminder`, `/setup/notifications/examination/templates/session-published`, `/setup/notifications/admissions/templates/accepted`, `/setup/notifications/results/templates/released-online`; independent document entry appends `/document/edit`.
- Existing safe additive fixture commands from `system/` (verified seeder classes; **not run** in this handoff):
  ```bash
  docker compose -f compose.yaml exec -T app php artisan db:seed --class=NoticeTemplateBridgeDemoSeeder --no-interaction
  docker compose -f compose.yaml exec -T app php artisan db:seed --class=NoticeBridgePermitDemoSeeder --no-interaction
  ```
  The first provisions only the feature's synthetic reminder fixture where prerequisites permit; the second requires the existing active cycle, approved materials and Guidance authority and fails instead of fabricating them. These are additive, not proof of fresh state; reruns preserve existing passwords/publications. Do not run `foundation:reset --force` against shared data. Applicant credentials and the permit seeder prerequisites remain as detailed in §§10.3/11.3.

### 22.5 Open acceptance and issue state

Issue [#12](https://github.com/daviddatuX25/NEXIAM/issues/12) remains OPEN. The accepted-v1 history control defect is fixed and verified on a fresh GET of the current bundle; see `/tmp/notice-accepted-v1-history-retest.png`. The focused regression fixture correction now reports **1 passed / 5 skipped**; this closes the test-only label mismatch at the reported scope, not the separate browser journey. Task11.11 still cannot close: no safe isolated browser runtime was available for the production document draft→real PDF→PNG thumbnail→ready version→explicit pin sequence, and founder-approved workflow acceptance is not recorded. Text scale >125%, positive live released-scorecard delivery, full joined/full-suite tests, SMTP/universal-client coverage and wider matrix are not claimed or required as substitutes. Do not treat the history/test fixes as broad acceptance.

### 22.6 OpenSpec validation

After incorporating the final test report and documentation update, `npx openspec validate notice-template-studio-document-bridge --strict` was run from the repository root → **`Change 'notice-template-studio-document-bridge' is valid`** (exit success). Strict document validation does not close the remaining browser/founder acceptance gaps.

## 23. Notifications-only recovery plan and evidence distinction — 2026-10-07

**Status:** Planning-only recovery contract. No implementation, original user-request replay, shared-database write, reset/reseed, save, publish, upload, test mail, send, event, release, retry, resend, or new production workflow acceptance was performed for this section. The owning Tasks 11.13–11.16 are proposed and remain unchecked; Task 11.11 remains open. This section does not update or close issue #12.

### 23.1 User-reported 422 versus isolated diagnostic

The original report was an observed browser-console `session-cancelled` preview HTTP 422. The original request body, response body, and response diagnostics were not recorded, and this task did not replay that original request. Do not quote the isolated diagnostic as though it were the missing original response.

The independent read-only/source diagnosis and a narrow isolated diagnostic establish a likely root cause: the retained schema1 published cancellation message has authored `email_body`, while its current schema3 composer projection supplies `email_blueprint=null` and null actions. The current saved draft also has no semantic Email blocks. The source path is `system/app/Notifications/Templates/Queries/NoticeMessageComposerQuery.php:110–111`. The actual isolated preview Action rejected the empty semantic body with HTTP 422; `RenderNoticeMessagePreview.php:63–65` catches the intentional HTTP validation exception as a `RuntimeException` and replaces its actionable detail with the generic JSON message **“Correct the current message before checking it.”** The underlying validation message is **“Author semantic email blocks before Check.”** This confirms a real server-side 422/error-loss path, not the original unrecorded request's exact response and not evidence of an invalid token, synthetic context, digest, guard, or user-entered content.

Read-only database evidence for that diagnostic: published family version1/revision2; draft `01a1154e-0784-72f1-9c0a-6a2845fc92ea`, saved `2026-10-07 07:39:57`, schema `notice-content-3`, lock1, canonical subject/caption, null Email blueprint/actions. Its successful message-save receipt `efebcbed-5c14-4af5-a38f-c88e584e021a` returned HTTP201 and email digest `0a9f26d15f13cd26742e1ba01440e168f843006f066825002b2c6b2c0056b755`. These values identify the observed diagnostic state; they are not a license to modify or recreate that shared state.

Separate **counterfactual, memory-only** diagnostics did not persist a mutation: unchanged Portal preview returned HTTP200; adding one paragraph containing canonical cancellation tokens and invoking the real save→check Actions returned success. Publication remained v1 and shared drafts/publications/deliveries were unchanged. This narrows the defect to the Email projection/empty-body handling but is not an actual browser save/reload journey or proof the original reported request would succeed. Existing happy-path tests use authored reminder content and bypass the empty legacy projection; no family-specific cancellation projection regression was established by that coverage.

### 23.2 Independent interface review and limits

The two read-only interface reviews examined the examination desk and session-cancelled composer at 1440×1000 and 390×844, plus the live result-sheet list as a shape reference. They observed seven examination families followed by separate rules and active-session override sections, repeated technical metadata competing within rows, a desktop footer clipped under the fixed sidebar, and the visible literal CTA `Review &amp; publish`. The composer was correctly message-only, with no PDF control. The actual captured browser screen had no preview error; no Preview action was clicked. One review counted visible widths without horizontal overflow; fixed-footer, focused-input, keyboard/safe-area behavior remain execution checks.

An independent Impeccable JSON scan reported empty findings for `Examination.svelte`, `NoticeFamilyList.svelte`, and `Message.svelte`; this is not UI acceptance and no overlay was injected. Browser pages rendered after an authentication redirect/direct GET, but the reviewer did not submit login or establish/export the principal, so this is visual-page evidence only, not authenticated authorization coverage. The browser review did not exercise check/save/history/native Back, API denials, PDF path, or transport.

### 23.3 User-directed simple flow: direct edit, one Check, separate policy

The user clarified that the proposed extra family-workspace intermediate click is superseded. The approved workflow is:

1. **Compact notice list:** Simple list matching the Result Sheet Templates rhythm (name + purpose, state, one direct action).
2. **Direct edit (no intermediate click):** Clicking an actionable notice enters the composer directly. Existing published email content and portal text are fully populated (never empty). Advanced blocks and contextual tokens are collapsed by default.
3. **ONE visible Check action:** Instead of prominent competing “Email Check”, “Portal Check”, and “Attachment Check” buttons, the staff UI exposes one primary **“Check preview”** action that orchestrates server readiness checks. The backend preserves independent proof/digest authority (Email, Portal, and Attachment proofs remain distinct server-side hashes and receipts).
4. **Preserve fixed canonical action routes:** Arbitrary action button URLs or sender names are non-goals. The canonical action binding (e.g. `applicant.schedule` or `applicant.portal`) remains fixed by domain slot; secondary settings collapse into a quiet `> Button label / Portal caption / history` disclosure.
5. **Optional attachment behind an action:** For the three PDF-eligible families (`admissions/accepted`, `examination/session-published`, `results/released-online`), document attachment tools sit behind an explicit disclosure (`> Attachments (eligible families only: [Attach official document])`); no-PDF families omit them entirely.
6. **Streamlined footer actions:** Avoid permanently showing four large action buttons. Default footer provides `[More v]` (containing discard), `[Save draft]` (secondary), and `[Check preview]` (primary). When the preview is checked and valid, `[Review & publish]` becomes primary.
7. **Policy strictly separated:** Annual examination rules and session overrides are moved to a separate secondary section or tab, removing clutter from the notice list.

### 23.4 Two concrete ASCII UI alternatives for user decision

This section is historical decision context only. The user selected Option A and rejected Option B; see §24. Option B and the earlier “awaiting layout decision” note in §23.6 are superseded, not current alternatives.

* **Option A (selected):** Desktop splits the existing message editor and live preview side-by-side. Token insertion is contextual in the formatting toolbar; Check preview validates Email/Portal and eligible attachment proofs in one orchestration. Footer actions are More, Save draft and Check preview; Review & publish appears only when current checks are valid.
* **Option B (rejected):** The earlier proposal used a full-width form with a slide-over preview. It is historical only, not an implementation alternative.
* **Mobile (390px):** Write/Preview switch; preserve keyboard/safe-area padding and reachable actions without obscuring inputs.


Recommendation: **Option A** is the most conservative and predictable path for staff authors.

### 23.5 Recommended dependency order

**Current execution order:** (1) reproduce exact saved-content projection, missing-content 422, keyless read-only attachment-proof and late-output/unsaved-Back cases in an isolated fixture; (2) repair only evidenced behavior; (3) direct list → existing message → one Check preview → guarded future-only Publish, Option A desktop and 390px mobile, separate policy and eligible-only attachment; (4) run cancellation and permit tracers plus existing-consumer smoke, then final handoff. Strict OpenSpec validation occurs after final documents are stable. No broad reruns.

### 23.6 TesterArmy npx audit — original diagnostic run and exact coverage limits

The original failure-run report records TesterArmy `e2e@0.18.0` / `@e2e-dev/web@0.13.0` from `/tmp/nexiam-notice-testerarmy/`, telemetry disabled, no repository dependency change, and URL `http://127.0.0.1:18099` with a temporary SQLite database/storage path. The report described this as isolated; subsequent review did not establish that the runner was isolated from shared state. Do not merge this original diagnostic run with the later repaired-runner summary in §25.3.

```bash
APP_URL=http://127.0.0.1:18099 E2E_TELEMETRY_DISABLED=1 XDG_CONFIG_HOME=/tmp/nexiam-notice-testerarmy/xdg NO_COLOR=1 npx --no-install e2e run --config e2e.config.ts
```

Original-run outcomes:

* **Scenario 1 (SCN-1) reported PASS:** authenticated synthetic Guidance user opened the Notifications/examination catalog and inspected published reminder v1 history (`Inspect v1`).
* **Scenario 2 (SCN-2) reported PASS:** metadata-only Results access rendered redacted content; three protected editor/document/PDF GETs returned 403.
* **Scenario 3 (SCN-3) reported PASS:** edited subject, portal caption, and a semantic paragraph text run; saved/reloaded and observed the Email and Portal previews. This was message editing/check evidence, not cancellation-message publication.
* **Scenario 4 (SCN-4) FAILED at attachment Check:** uploaded permit DOCX, compiled a PDF, saved ready version 1, selected it in the `session-published` message composer, saved, and observed `document_revision_id = 1` across reload. The attachment Check returned HTTP 422, `"The idempotency key field is required."` The runner asserted this diagnostic, so its green process exit did not mean the attachment workflow passed. The original report attributes the request mismatch to `CheckNoticeMessageAttachmentRequest::rules()` requiring a mutation key for a read-only proof; that historical repair is separately reported in §25.2.

The original run performed no message publication or delivery. Its report said the disposable container and temporary SQLite/storage paths were removed and that shared PostgreSQL was untouched. **Correction (2026-10-08):** runner isolation is unproven, and shared draft/source/version/pin writes were later established for the shared runner work. Withdraw the broad “shared state untouched” assertion; the temporary-path cleanup report does not prove isolation or undo those writes. No corruption finding or allegation is made.

Option A remains selected. This original failed-run account is historical evidence, not current acceptance and not the outcome of the later repaired runner. No application source was edited in the planning-only record that originally described this run.

### 23.7 Workflow preference

The user requested GPT-6 Luna for future subagents. In accordance with project policy, no configuration files or model defaults were modified; running subagents remain on their current assigned model. If future tasks request GPT-6 Luna, spawn with that exact model only if available; do not substitute an unrequested alternative.

### 23.8 Founder refinement: simplification, live preview and office scoping

The notification-template refinement is recorded in design.md §11.13 and tasks.md §13. It captures seven founder decisions: remove user-facing `v1`/`Published v1`/`Draft v2` and raw database timestamps; update interpolated preview text immediately on every keystroke with sample candidate `Maria Santos` and `Oct 25, 2026`, without requiring “Check preview” to see edits; make functional breadcrumbs (for example, `Setup > Examination Notices > Template Name`) the primary navigation and remove redundant header sub-navigation pills; use a single-row `/staff/logs`-inspired toolbar with dynamic search, `All`/`Active`/`Draft`/`System` pills and a view toggle; enforce Guidance = Examination/Results, Registrar = Admissions, and Admin = all three with oversight authority; render system templates in `Studio.svelte` as real email previews with a `System Template` badge rather than a raw database property inspector; and use toasts for transient operation outcomes.

The hub must filter inaccessible desks out entirely, including Admissions for Guidance staff, while direct routes and data/actions remain protected by server authorization. Work is tracked as unchecked Task Section 13; this record does not claim implementation or acceptance.

**Recorded commits:** `c610ffb`, `70b688b`.

**Current verification state:** the latest recorded bounded results in §26 are 38 backend notice tests / 395 assertions and 20 frontend Vitest tests. They predate this refinement and do not verify its seven decisions. No focused test, formatter, build, or browser workflow was run for this refinement; Task Section 13 remains unchecked. The broader implementation/acceptance state remains as recorded elsewhere in this handoff. Commits do not substitute for task-level verification.

## 24. Corrected execution priority: documents first, notices optional — 2026-10-08

**Reviewer handoffs:** `DocumentPhasePlanReviewer` (`agent://DocumentPhasePlanReviewer/explanation`) sets the document-first sequence; `ResultPreviewEvidenceReviewer` (`agent://ResultPreviewEvidenceReviewer/explanation`) bounds the preview-recovery evidence; `NoticeContractReviewer` (`agent://NoticeContractReviewer/explanation`) supplies the remaining notice source-review findings summarized in §25.5. These are session handoff references, not invented repository documents. Concrete, durable source paths are recorded below.

The founder-reported current journey is accepted as ground truth: **index thumbnail → reopen existing template → Stage 1 → Stage 2 → Stage 3 preview fails**. Historical preview successes do not rebut that report, and a thumbnail does not prove current PDF bytes. No contemporaneous failing response establishes the recurrence’s cause; do not invent one.

### 24.1 Phase 1A — diagnose Stage 3, then make only an evidenced repair

First retain a diagnostic ledger for the affected source kind/template: saved-source digest, Stage 1/2/3 draft flush, preview request/response, queue timeline where applicable, worker safe error, authorized PDF download/MIME/checksum, and visible Stage 3/save-gating outcome. Locate retained feedback before asking for any new human reproduction. Future execution requires a separate traced recovery OpenSpec: `result-sheet-printing` currently owns only its recorded rendering-status/title maintenance, while this notice bridge excludes broader shared-engine recovery.

Preserve the distinct transports; a result-side failure must not be generalized to reports or the builder:

* Ordinary result Word preview is queued by `system/resources/js/Components/ResultSheet/ResultSheetTemplateEditor.svelte` and `system/app/Http/Controllers/Setup/ResultSheetTemplateController.php`, then rendered by `system/app/ResultSheet/Rendering/ResultSheetPreviewRenderer.php` and `system/app/ResultSheet/Pipeline/PreviewResultSheetJob.php`.
* Result HTML/builder preview returns synchronous PDF bytes through `system/app/Http/Controllers/Setup/ResultSheetTemplateController.php`; the Word and builder paths share useful renderer seams, not orchestration.
* Report preview is synchronous in `system/app/Http/Controllers/Setup/ReportTemplateController.php`.
* Existing thumbnail jobs/services render a separate cached first-page image; a thumbnail is not current preview, download, or document-readiness proof.

Use synthetic isolated fixtures and an agent-driven real consumer. A failing trace authorizes only the smallest repair at its demonstrated boundary plus a real-consumer regression. If the trace passes, report scoped success and unresolved recurrence rather than rewriting a working path. No blanket retry, converter downgrade, shared-engine redesign, or notice-host scope expansion.

### 24.2 Phase 1B — ordinary result-template and generation proof

After an evidenced recovery, prove existing result template edit → current Stage 3 PDF → save → reopen → current preview and actual first-page PNG thumbnail. Then use a domain-valid isolated finalized/result fixture through preparation and permitted print-job generation → ready → authorized PDF download. Compare actual rendered applicant/result values and pinned identities. A sample preview is not canonical result-generation proof; release, scoring, applicability, and immutable result data remain domain-owned. See `openspec/changes/result-sheet-printing/design.md#L82`.

### 24.3 Phase 1C — report consumers and operational exports

Cover both registered surfaces, `passing_report` and `course_quota_qualifiers`, retaining their report permissions, office/cycle filters, source-replacement lifecycle, CSV exports, and Word behavior. Each existing template must open, preview, save/reopen, and render a real thumbnail; the actual report export must consume the intended template and existing authorized provider data. Builder preview is not export proof: `system/app/Http/Controllers/Reports/ReportController.php` selects a stored Word source when present and otherwise constructs a PhpWord fallback. Any selected-builder-to-export integration must be explicitly scoped; do not invent report types, fields, or providers.

### 24.4 Phase 2 — optional notice bridge, then the nearly-approved UI Lab

Only after the document engine and ordinary result/report consumers pass their gates may the optional notice bridge and UI Lab notification UI proceed. Keep the notice-owned `PhysicalDocument`/`ResultSheetStudio` host distinct from the ordinary `ResultSheetTemplateEditor` wrapper and persistence/authorization/lifecycle. For the Lab, reconcile the four-section presentation with the recorded Option A and one-effective-Check contract before code: Audience & Subject, Message Content, Action, Document & Publish; existing scoped desks remain the source of inventory and authority. Preserve all 18 slots (5 Admissions /7 Examination /6 Results: 7 builtin, 8 authorable-no-PDF, 3 optional-PDF). Do not copy Lab count/token/action examples as production facts.

Notice acceptance remains open: no publication is implied by a document save or Check; no-PDF remains a real eligible choice; a ready candidate must return by exact identity and require explicit Attach/Keep. Conflict/unsaved/discard recovery, action/Email CTA parity, one visible Check, an accessible publish confirmation, and mobile flows remain source-review/acceptance obligations in §25.5.

### 24.5 Authority and stopping boundary

Sequence is **separate recovery authority → Stage 3 diagnostic/minimal repair → ordinary result template and generation proof → both report export consumers → optional notice bridge/UI**. Record PASS/FAIL/BLOCKED/NOT RUN at each gate. This update does not assert document recovery complete or notice publication/delivery completed; any isolated future-only publication remains separately gated. No send or delivery is claimed. The source-backed maps and reviewer handoffs are planning inputs only; code work requires the separate recovery authority and named consumer contracts.

## 25. Historical implementation reports and reopened acceptance — 2026-10-08

### 25.1 Current status

Tasks 11.13–11.16 are **INCOMPLETE**. The earlier blanket “implemented and verified” conclusion is withdrawn. This section preserves earlier reported implementation and verification as bounded historical observations; it does not convert them into complete cancellation/permit, publication, responsive, or ordinary-consumer acceptance.

The original failure-run Scenario 4 in §23.6 ended at attachment Check with HTTP 422. The later repaired-runner summary below is a separate run, reported as 4/4 scenarios passed. Do not attribute the original failure to that later run or use the later aggregate to erase the original evidence.

### 25.2 Previously reported implementation (not a blanket acceptance claim)

Earlier handoff reports described the following changes:

1. `system/app/Notifications/Templates/Queries/NoticeMessageComposerQuery.php` projects historical schema1 HTML/plain text into `notice-email-1` flow blocks. The claim of lossless projection is withdrawn pending the source review in §25.5; action and semantic content can be lost.
2. `system/app/Notifications/Templates/Actions/RenderNoticeMessagePreview.php` preserves specific HTTP/schema diagnostics rather than genericizing all preview failures.
3. `system/app/Http/Requests/Notifications/CheckNoticeMessageAttachmentRequest.php` was changed to treat attachment proof as read-only and omit mutation `idempotency_key`; this is reported implementation, not proof that the original failing run passed after repair.
4. `system/app/Notifications/Templates/NoticeMessageState.php` was reported to accept the documented applicant action routes.
5. `system/resources/js/Components/Notifications/NoticeFamilyList.svelte` and `system/resources/js/Pages/Setup/Notifications/Examination.svelte` were reported to provide a compact family list and separate Notices from Rules & Overrides.
6. `system/resources/js/Pages/Setup/Notifications/Templates/Message.svelte` and `system/resources/js/lib/noticeMessageComposer.ts` were reported to implement Option A, a mobile Write/Preview switch and `checkAll()` orchestration. These source changes do not establish one effective visible Check or a confirmation-gated publication; see §25.5.

### 25.3 Historical test, runner, and build observations

The later repaired-runner report recorded **64 backend Pest tests /541 assertions**, **71 frontend Vitest tests across 7 suites**, **TesterArmy 4/4 scenarios in 44.91s**, a Pint pass, and a production build in **58.96s /7,441 modules**. These aggregate observations are retained without deriving or adding per-file totals. They are scoped historical reports; no gates were run for this documentation correction.

The later runner’s four recorded scenario summaries were:

* **Scenario 1 — PASS as reported:** deterministic GET entry, catalog, and published-history inspection.
* **Scenario 2 — PASS as reported:** Results metadata-only denial; three protected GETs returned 403.
* **Scenario 3 — PASS as reported:** email subject/caption/text customization, save/reload, Email/Portal checks and iframe rendering.
* **Scenario 4 — PASS as reported in this later run:** eligible Word/PDF → ready version → select attachment → attachment-proof check → pin persistence.

These scenarios stop at inspection, denial, message checking, and document-pin persistence. They do not establish the promised cancellation tracer (text/token/owned image/alt through guarded publication), permit PNG thumbnail and publication, message publication/delivery, 390px mobile, tablet fit, or ordinary result/report consumer behavior. The original Scenario 4 HTTP 422 is the distinct earlier failure-run evidence in §23.6; the later repaired-runner summary does not erase it.

### 25.4 Shared-state and historical-evidence boundary

The earlier account reported historical published message versions, hashes, IDs and delivery rows unchanged, and also claimed shared databases were untouched. Keep the former as a historical report only; the broad shared-state-untouched assertion is withdrawn. Runner isolation was not proven, and shared draft/source/version/pin writes were established. Temporary container/SQLite/storage cleanup reported in §23.6 does not establish isolation or undo writes. No corruption finding or allegation is made, and this record does not assert that publication, send, release, or shared reset occurred.

### 25.5 NoticeContractReviewer source-review handoff and remaining obligations

`NoticeContractReviewer` provided read-only source findings; the following are source-review obligations, not verified tests or implementation claims.

**Schema1 projection and action loss.** `system/app/Notifications/Templates/Queries/NoticeMessageComposerQuery.php:107–235` maps historical `action_label`/`action_route` to null, does not independently preserve `in_app_title` when Email subject differs, flattens headings/lists/tables, loses nested formatting in some handlers, drops mixed text around descendant paragraphs, and can fall back to `strip_tags` without a conversion-review marker. `system/tests/Feature/Notifications/NoticeMessageRegressionTest.php:105–137` is reported to assert nonempty valid blocks and token presence only; it does not establish semantic or action parity. Preserve original safe content/history and require a lossless supported mapping or explicit conversion-review blocker; never silently blank, flatten, merge titles, or remove an existing action.

**Canonical action and Email CTA parity.** `system/app/Notifications/Templates/NoticeMessageState.php:38–42` permits alternative applicant routes; `system/resources/js/Pages/Setup/Notifications/Templates/Message.svelte` has label editing but no explicit action-enable control. `system/app/Notifications/Templates/Actions/RenderNoticeMessagePreview.php:48–62` supplies actions to Portal only; `system/app/Notifications/Templates/NotificationTemplateResolver.php:273–282` does not freeze an Email action; `system/app/Notifications/Channels/MailDeliveryChannel.php:94–108` renders the body without an action; `system/app/Notifications/Mail/NotificationMailable.php` uses prepared HTML without appending the legacy CTA. Define a versioned persistence/digest/receipt/freeze/dispatch contract before implementing Email actions. Acceptance must cover enabled/disabled state, server-owned destination, Email HTML/plain text plus Portal parity, frozen action semantics and the real synthetic mail-channel/MIME consumer without a live send.

**One effective Check and eligible No PDF.** `system/resources/js/Pages/Setup/Notifications/Templates/Message.svelte:275–315,476–534`, `system/resources/js/lib/noticeMessageComposer.ts:444–458`, and `system/app/Notifications/Templates/Actions/PublishNoticeMessageVersion.php:49–59` show peer Check/Refresh/preview controls and a publish path that checks selected PDFs but skips a null selection. Acceptance requires one visible primary Check, independent current proof reuse/invalidation, a server-checked eligible No-PDF selection, and stale/error/409 behavior that retains input and never enables publication.

**Conflict, unsaved work, Back and discard.** `system/resources/js/Pages/Setup/Notifications/Templates/Message.svelte:50–52` omits conflict from its unsaved-work guard; `system/resources/js/lib/noticeMessageComposer.ts` blocks save/discard in conflict without a reload/reconcile path and may replace conflict status on edit. `system/resources/js/Pages/Setup/Notifications/Templates/PhysicalDocument.svelte` already has preserve-local/reload-server recovery but that does not resolve the message host. Review two-editor 409, protected Back/Forward, explicit preserve-local/reload-server, latest acknowledged save before document handoff, same-identity unknown retries, and independent message/document discard without late autosave resurrection.

**Exact candidate return/adoption and PNG.** `system/app/Notifications/Templates/Actions/NoticeDocumentWorkflow.php:512–516` returns a document version and direct `return_url`; `system/resources/js/Pages/Setup/Notifications/Templates/PhysicalDocument.svelte:235–245` currently navigates via `props.return_url` instead, while `system/app/Notifications/Templates/Queries/NoticeDocumentWorkspaceQuery.php:86` supplies a family-workspace return and `Message.svelte:472–487` changes the pin directly on selection. Require exact returned immutable identity, direct composer return, explicit Attach this version / Keep current attachment, reload proof, real PDF-to-PNG or honest Unavailable, and unchanged old pin/content. Never infer the candidate from “latest.”

**Publish confirmation and responsive acceptance.** `system/resources/js/Pages/Setup/Notifications/Templates/Message.svelte:321–337` publishes immediately from `reviewPublish`; the button text “Review & publish” does not evidence a confirmation dialog. Use the existing `system/resources/js/Components/ui/dialog` with exact audience/family, document-or-none and proof summary, future-only explanation, Cancel and explicit Publish message; opening it must make no publish request and changed state must invalidate it. The Lab overlay at `docs/ui-design-lab.html:8838–8880` is demo evidence only. Phone/mobile, tablet and desktop acceptance must exercise both message and document hosts, keyboard/safe-area/visual-viewport behavior and reachable actions; no such responsive acceptance is claimed here.

**UI Lab inventory is presentation evidence, not canonical data.** Its displayed Examination/Results counts at `docs/ui-design-lab.html:8262–8264` are not authority. Preserve the original18-slot matrix as baseline, not an exclusion whitelist; the separately approved document-correction producer brings the intended current inventory to19 (Admissions6 /7 Examination /6 Results;7 builtin,9 authorable-no-PDF,3 optional-PDF). The code registry—not persisted desk-row totals—is canonical inventory; row counts are a separate storage observation and do not prove coverage. Domain/family GETs do not provision rows. Keep the current scoped domain desks; do not add a cross-office hub, fake actions/tokens/routes, generic CRUD, or production behavior from a demo overlay.


### 25.6 Additive admission document-correction notice inventory — 2026-10-08

The original18-slot matrix (Admissions5 / Examination7 / Results6) is the preservation and comparison baseline, not an exclusion whitelist. The separately approved Admission document-correction request adds one genuine nineteenth producer-backed mapping: `admissions/document-correction-requested`, `admission.document_correction_requested.v1` / `admission.document_correction_requested`. It is authorable/email-capable and PDF-ineligible. Intended current inventory is19 (Admissions6 / Examination7 / Results6), classified7 configured builtins,9 email-capable/no-PDF,3 optional-PDF. No additional PDF slot or result/report source is authorized.

Read-only verification of the source paths confirms the actual producer and consumer seams: `system/app/Admission/Actions/RequestAdmissionDocumentCorrection.php` dispatches after recording the request, deriving its payload from `AdmissionExaminationNoticeContext::admissionPayload(..., 'document-correction-requested')`; `system/app/Notifications/Templates/CommunicationTemplateRegistry.php` owns the registry row; `NotificationTemplateResolver.php` binds event/template key to the family; `AdmissionExaminationNoticeContext.php` resolves the request-bound snapshot/context; `NotificationProjection.php` projects the applicant request; `NotificationBusinessValidity.php` checks current request validity. The separate owner boundary is admission clearance `design.md` §§3.6–3.7 and `tasks.md` tasks9.2/9.6; `agent://NoticeContractReviewer` is cited for the read-only source-review/owner handoff, not as runtime or acceptance evidence.

The registry is the intended canonical slot count. Actual persisted desk-row count is a distinct database state and does not establish slot coverage; do not substitute it for the registry or infer coverage from a count. A domain/family GET does not provision the nineteenth row. No source code, shared data, GET provisioning, frontend-test/gate, or formatting changes are authorized or claimed by this documentation correction.

### 25.7 Historical projection correction frontier — 2026-10-08

The source-first projection contract is now explicit in `system/app/Notifications/Templates/NoticeHistoricalMessageProjection.php`: `project($source, $family)` rejects a source whose `communication_template_id` does not exactly match the selected family ID (UUID string comparison), retains original historical channel fields in a flat `conversion_review`, and reports `ready` or `blocked` with structured blockers. The composer query exposes the selected source's `content_schema_version`, `email_renderer_version`, and that flat review as top-level metadata; these are not editable message state. The helper leaves the converted email blueprint `null` when source conversion is blocked. `NoticeMessageState::assertHistoricalConversionReady($source, $family)` blocks saving a non-current source with unresolved review. The new current email renderer pin is `notice-message-email-2`; this correction adds no migration.

This is a partial safeguard, not lossless-conversion acceptance. Source checks identify title mismatch (`differing_channel_titles`), noncanonical/incomplete historical action (`historical_action_not_canonical`), and unsupported HTML (`unsupported_html_element`) as blockers; original values remain available in the flat review and historical rows are not rewritten. The Svelte transport is not yet end-to-end: `Message.svelte` does not forward the query's three metadata fields into the composer, so the typed client-side blocked-review guard cannot reliably acknowledge and fence the selected historical source. Until guarded title/action/content resolution and that transport are complete, affected historical sources remain **BLOCKED**: do not client-acknowledge conversion, autosave, Check/preview, publish, or handoff-save them. No loss, client acknowledgment, successful conversion, or permission to rewrite source history is inferred.

Current correction-gate evidence is **not green**: artifact 482 records **5 failed / 25 passed / 239 assertions**; the corrective run is pending and must not be represented as a pass. The document gate records **38 passed / 1 unhandled animation failure** and is **FAIL**, not pass. These are bounded gate observations, not whole-feature or canonical scorecard proof. Preserve the original 18-slot baseline separately from the source-backed 19-slot intended inventory in §25.6; neither row counts nor this projection correction establish full registry coverage. No master checkpoint or OpenSpec task closure, runtime/credential claim, or test/build/formatter rerun is part of this correction.
### 25.8 Document-component gate correction and exact candidate-return boundary — 2026-10-08

The document-component test observation is corrected: after applying the animation shim, the component suite reported **38 passed / 0 unhandled errors**. The earlier **38 passed / 1 unhandled animation failure** observation remains historical and is superseded for that bounded test run only. This is component-test evidence, not visual/browser acceptance, native-PDF proof, or complete document-host behavior. Source review still identifies unknown-version handling, retry after dirty navigation/reload, and inline-dialog recovery gaps; the corrective owner has not completed those paths.

The candidate producer's exact ready-document receipt identity and return query parameters are correct. The consumer integration is not implemented: backend/UI adoption of that receipt and query parameters remains pending. A `router.visit` test or observation does not count as end-to-end candidate adoption. The candidate must return to the direct originating composer and support explicit Attach this version / Keep current attachment without inferring “latest”; the composer must consume the exact identity and reload current proof before changing the pin.

No standalone UI test is green as a feature-completion claim. Full notice acceptance remains **OPEN**: canonical 1B external document/consumer gate is blocked, while the separately approved user-independent stream remains authorized but unproved here. New pin renderer H/I/F remain pending. This correction closes no OpenSpec task, makes no master checkpoint or new credential claim, and records no formatter, build, or additional gate execution.

### 25.9 Current pinned-consumer and candidate gate frontier — 2026-10-08

**Pinned consumers are implemented but not green or accepted.** H/I/F pin-consumer gate artifact 607 reports **7 failed / 28 passed / 267 assertions**. The failures are: three preview HTTP tests and the composer HTTP flow receive **302** with “Your session has expired due to a security update” instead of the expected responses; the production-HTML escaping assertion expects a backslash-escaped quote; an immutable-version test attempts an ORM update that is correctly blocked by the model guard; and a composer preview expectation receives “This output has changed. Check the current content.” The old-pinned-preview-digest acceptance still requires the actual renderer. These are unresolved gate/test issues, not evidence that the consumer behavior passes. Do not describe the new PIN consumers as shipped or as UI acceptance.

The separate candidate gate artifact 605 reports **3 failed / 0 assertions**. All three candidate-return tests fail inserting fixture versions because the SQLite fixture omits the mandatory non-null `email_subject` column. This is a fixture compatibility defect, not an identified production default or schema defect; do not add a production default or weaken the migration/schema to accommodate it.

**Metadata authority trace:** `CommunicationTemplateScope::projectMetadata` (`system/app/Notifications/Support/CommunicationTemplateScope.php:185–224`) is the canonical family metadata projection. It exposes only family facts (`id/domain/slug/name/description`, `active_version/family_revision`, `has_draft/updated_at`, `channels/supports_pdf/pdf_name/authoring_mode/type/purpose`), resolving the canonical slot through `CommunicationTemplateRegistry::findBySlug(domain, slug)`. When a persisted family is supplied, its `event_key` is retained, and `supports_pdf` is true only when that persisted key exactly matches the registered slot's event key. The composer facts contract should reuse this projection and take `default_action_label` / `default_action_route` from that same exact registered slot, never independently inventing the action or route. For example, the canonical `examination/session-published` row is in `CommunicationTemplateRegistry.php:157–180`, with event key `exam.session_published.v1` and registry channels `in_app` / `mail`; PDF support remains gated by the family and matching registered event key. These are supported registry channels, not inferred active delivery channels. No audience, current delivery policy, active-channel state, or timing may be inferred or added as family metadata. Preserve this distinction from §25.6's intended registry inventory and its separate persisted-row observation; none of these facts authorizes or proves delivery behavior.


### 25.10 Document-notice acceptance request contract — preparation only (2026-10-08)

**Status: acceptance evidence is BLOCKED pending the parent’s source-freeze and gate.** This section defines the request/ledger interface for a later isolated execution; it is not evidence that the browser sequence, credentials, source artifacts, converters, HTTP requests, document outputs, or preserved ledgers have been exercised. Do not mark tasks complete, claim acceptance, publish/send, or present clickable demo data from this preparation note. The parent must review the integrated source after the owners finish, freeze the exact revision/input, then run the acceptance sequence against that immutable prepared input. Generate or record credentials only from that future actual fixture manifest; do not invent, reset, or repeat passwords from historical sections as current proof.

#### Request artifact and authority

The parent’s future immutable preparation manifest is the sole input authority. It must identify the source revision and the exact isolated fixture/database/storage/runtime ownership, actor identities and credentials as actually generated, authorized actor roles and route entry paths, expected starting state, private source asset IDs/checksums and document/message version pins, and a before-state ledger for every protected original row and artifact. Preserve the source manifest as an artifact; acceptance must reference its actual artifact identity and digest. If the source manifest, role/scope, route, private input, isolated runtime, expected state, or baseline ledger is missing or inconsistent, mark the run **BLOCKED** before login or mutation—do not substitute shared mutable state, a broader TestKit/seeder dependency, cloned private source, a generated default sample, or guessed data.

The only permitted inputs are the source-backed `application_no` Word-builder private inputs and the actual fixture files explicitly named by that manifest. Never copy, expose, or attach private source bytes in the handoff. Convert/render only when the parent runs the approved isolated acceptance sequence; record actual converter/compiler identities and outputs then. This preparation performs no source-byte read, upload, conversion, compiler call, PDF/PNG generation, reset, fixture seed, request, or route access.

#### Browser/API acceptance sequence and expected state

Use only the manifest’s authorized staff actor and routes. Require the exact actual role/capability and owning-scope checks on each route; test metadata-only access as metadata-only and deny cross-scope/private bytes. Open the existing document editor with the manifested private input. The existing message must stay pinned to its exact current document version (`v2` where the manifest confirms that state); do not infer “latest.” Exercise the document workflow in this order:

1. Record a **before** ledger for message publication/version/pin, document versions and source identities/checksums, ready status, render receipt, thumbnail/private PNG receipt if applicable, family revisions, notification occurrences, deliveries, and relevant audit/operation receipts. Rows and versions are immutable evidence; do not update or replace them to make the run easier.
2. Enter `application_no` only from the manifest’s private builder input, save, reload, and check the current proof. Record exact request body shape with secret values redacted, HTTP status, returned version/source identity, current proof digest and ready result. Do not claim success from a click, route visit, stale proof, empty PDF, thumbnail alone, or test fixture assertion.
3. If a real PDF and PNG are produced and verified ready, explicitly return to the originating message composer. Show both choices: **Adopt this exact version** and **Keep current attachment**. A candidate return is not adoption. Adoption must name the exact returned immutable version identity (not “latest”), obtain a fresh current proof, and survive reload with the selected pin unchanged. Keeping current must likewise preserve the old pin and current proof after reload. If no verified ready candidate exists, do not show either as completed.
4. Test cancellation message copy with the exact final ledgers: canonical cancellation text, typed token set, owned image and alt text, and independently recorded Email/Portal/current attachment proof digests. Save, reload, and Check each current proof. Submit no HTTP POST that publishes, sends, creates an occurrence/delivery, or changes activation/release state. The only permitted cancellation request body is a non-mutating preview/check or draft-save shape explicitly authorized by the frozen acceptance contract; record method/path/body shape and response. **No PDF control, PDF request, or document attachment is permitted for the cancellation family.**
5. Exercise native unsaved-navigation behavior only with the isolated manifested draft: focus the editor, type a distinctive suffix, immediately invoke browser Back before autosave, and observe the same editor node plus native Cancel/Stay protection. Cancel must preserve the typed suffix; reload must restore the saved version without pretending unsaved text was persisted. Do not use a Publish action or create a new version.
6. Capture desktop and 390px phone views and a bounded tablet-width view. Confirm 390px-safe layout and reachable Back/Cancel/check controls, no horizontal overflow or fixed-shell overlap, and legible metadata/results; display metadata only, never private source bytes. Cross-scope actor attempts and direct private-source/byte requests must be denied without leaking content.

#### Immutable comparison and result record

The final acceptance ledger must compare actual before/after identities and checksums row by row. All 19 current registry mappings must remain classified against the preserved original 18-slot baseline; classification itself is not runtime coverage. Preserve every original document/message version and historical row byte-for-byte/identity-for-identity, including immutable v1 and existing rows. New immutable versions may be additive only within the manifested isolated fixture. Cancellation check/save and candidate keep/adopt must create no publication, occurrence, delivery, activation, release, or send. Specifically, zero new cancellation occurrences/deliveries and zero provider/mail-sink messages are required; any unexpected mutation blocks acceptance and must be reported, not cleaned up or hidden.

Record each case as **PASS / FAIL / BLOCKED / NOT RUN**, with actual route, actor role/scope, viewport, method/status, immutable IDs/digests, before/after ledger comparison, and artifact references. Keep final ledger text exact for cancellation body, token names, image ID/checksum/alt, Email/Portal proof digests, and attachment version/proof; redact credentials and private source values. Include denials and failures. The canonical scorecard remains **BLOCKED** absent required institutional data; do not create institutional-looking identities, fabricate fixtures or award a positive scorecard result. This contract does not close a task or authorize publication.

No acceptance execution or runtime gate is performed by this handoff update. The next action is the parent’s post-integration source review, frozen manifest preparation and execution of the bounded sequence above; only that run may supply evidence, generated credentials, current starting state, or task-closure claims. The other reported bounded snapshots remain **36 backend tests passed / 378 assertions** and **68 frontend tests passed**; they are bounded evidence, not full feature-surface or acceptance passes. H/I/F consumer behavior, candidate return/adoption, and the affected end-to-end surface remain open. No task checkbox, feature acceptance, master checkpoint, runtime/credential claim, or full-suite claim is advanced by these results. This handoff update records the supplied gate outcomes only; it does not rerun tests, change fixtures/schema, or claim a formatter/build.

## 26. Integrated composer and candidate recovery verification — 2026-10-09

### Verified bounded test results

- Backend notice feature tests: **38 passed / 395 assertions** across `NoticeDocumentCandidateReturnTest`, `NoticeMessageComposerTest`, `NoticeEmailPreviewAndTestMailTest`, and `NoticeMessageDeliverySchema3Test`.
- Frontend Vitest: **20 passed** in `notice-message-composer.test.ts`.

These are the reported bounded suites, not a claim that all notice acceptance, delivery, browser, or master-checkpoint gates are complete.

### Composer and document bridge behavior

- **Option A responsive composer:** desktop presents the existing message editor and live preview side by side; at mobile width, authors switch between Write and Preview without losing the responsive layout.
- **One Check preview:** a single visible action coordinates current Email, Portal, and eligible attachment proofs; publication is offered only after the current checks are valid.
- **Future-only publish dialog:** Review & publish opens an accessible confirmation modal that summarizes the publication and future-only effect. The modal traps focus; Escape and Cancel close it and restore focus to the invoking control. Opening/canceling does not publish.
- **Accessible controls:** form controls have associated accessible labels; keyboard navigation and dialog focus handling are part of the composer behavior.
- **Exact candidate attachment return/adoption:** a ready candidate document returns to its originating composer with its exact immutable version identity. The author explicitly chooses to adopt that exact version or keep the current attachment; no “latest” inference or silent pin change.
- **Contenteditable runs and image alternative text:** inline formatting is represented as editable content runs, while image alt text is preserved through editing and serialization.
- **Xiam proposal integration:** the Xiam proposal action is confirmed integrated in the composer.

These implementation/test observations do not imply that publication or delivery was performed in this update.

### Developer seed login and routes

Use the active synthetic cycle **`SYN-CYCLE-2026`** and the seeded staff accounts below:

| Staff role | Login | Password |
|---|---|---|
| Guidance Counselor | `guidance.counselor@nexiam.test` | `password` |
| Guidance Support | `guidance.support@nexiam.test` | `password` |
| Registrar Clerk | `registrar.clerk@nexiam.test` | `password` |

Staff login: `/login`. Feature routes:

- Session-cancelled composer: `/setup/notifications/examination/templates/session-cancelled/studio`
- Session-published composer: `/setup/notifications/examination/templates/session-published/studio`
- Examination notices: `/setup/notifications/examination`
- Admissions notices: `/setup/notifications/admissions`
- Results notices: `/setup/notifications/results`

Credentials and cycle identify the developer seed state; they do not establish that every role is authorized for every family or that a live runtime was exercised in this handoff update.
