# Capstone Demo & Manuscript Plate Guide

This is the **facilitator/presenter** runbook and evidence registry. It is deliberately separate from the neutral, non-coaching Appendix N participant task cards in `system/resources/views/capstone/research-session-guide/research-data.json`; do not show this script as participant instructions. Capture only synthetic records, redact secrets/tokens, and preserve existing document-template and OMR source graphs. Canonical viewports are **1440×900 desktop** and **390×844 mobile**.

## Master Plate Registry — 15 canonical slots

One registry row represents a manuscript slot; use paired files at both required viewports, retaining the canonical plate number in the artifact directory. Each capture is intended as post-fix evidence only for the behavior actually visible. Captions may not imply unsupported hardware, physical handoff, model, signing, accuracy, or authorization claims.

| Slot | Manuscript interface / route | Actor | Wave owner | Desktop artifact (1440×900) | Mobile artifact (390×844) | Status | Caption / claim boundary |
|---|---|---|---|---|---|---|---|
| [PLATE 1] | Public Applicant Intake — `/apply` | Public Guest | Wave 1 | `docs/planning/plates/wave1/plate-01-public-application-1440x900.png` | `docs/planning/plates/wave1/plate-01-public-application-390x844.png` | Post-fix verified | Mobile-first intake/validation interface, synthetic data only; do not claim submission based on a form screenshot alone. |
| [PLATE 2] | Applicant Portal & Assigned Schedule — `/applicant/portal`, `/applicant/schedule` | Synthetic applicant persona | Wave 1 portal / Wave 2 schedule re-check | `docs/planning/plates/wave2/wave2-a5-applicant-schedule-1440x900.png` | `docs/planning/plates/wave2/wave2-a5-applicant-schedule-390x844.png` | Post-fix verified (Wave 1 portal + Wave 2 schedule re-check) | Show own portal/notice from Wave 1 and assigned schedule from Wave 2; schedule lookup does not imply applicant self-booked a slot. |
| [PLATE 3] | Registrar Intake Review — `/admissions/{attempt}` | Registrar Clerk / Admin | Wave 1 | `docs/planning/plates/wave1/plate-03-registrar-review-1440x900.png` | `docs/planning/plates/wave1/plate-03-registrar-review-390x844.png` | Post-fix verified | Scoped synthetic review/checklist surface; action results only claimed where separately exercised. |
| [PLATE 4] | Examination Session Management — `/examination` | Guidance Counselor / Test Administrator | Wave 2 | `docs/planning/plates/wave2/plate-04-exam-session-management-1440x900.png` | `docs/planning/plates/wave2/plate-04-exam-session-management-390x844.png` | Post-fix verified; current publish candidate blocked by OMR booklet #8 `content_hash` | Draft creation, row actions, reservation and distribution controls are verified. Do not claim a published roster: material preflight blocks publish until the protected content hash exists. |
| [PLATE 5] | Exam Roster & Attendance — `/exams/monitoring`, `/exams/sessions/{id}/monitoring` | Proctor Duty Staff + Test Admin | Wave 3 | `docs/planning/plates/wave3/plate-05-exam-roster-attendance-1440x900.png` | `docs/planning/plates/wave3/plate-05-exam-roster-attendance-390x844.png` | Post-fix verified | Synthetic attendance records only; present/absent/void are not biometric proof and attendance is not exam completion. |
| [PLATE 6] | OMR scoring / software viewfinder — `/grading/omr` | Test Administrator | Wave 4 | `docs/planning/plates/wave4/plate-06-omr-scoring-viewfinder-1440x900.png` | `docs/planning/plates/wave4/plate-06-omr-scoring-viewfinder-390x844.png` | Post-fix verified — software UI rendered | The software OMR viewfinder/upload UI is rendered. Physical OMR camera and sheet hardware are **EXCLUDED**; the UI states “Camera unavailable; use image upload.” Do not imply a physical scan or device qualification. |
| [PLATE 7] | OMR Mark Review — `/grading/sessions/{id}/omr` | Test Administrator | Wave 4 | `docs/planning/plates/wave4/plate-07-mark-review-adjudication-1440x900.png` | `docs/planning/plates/wave4/plate-07-mark-review-adjudication-390x844.png` | Post-fix verified — Mark Review UI rendered | Shows the software Mark Review UI. Uncertain-mark adjudication is **excluded from C2**; do not claim a participant completed adjudication or that model confidence is accurate. |
| [PLATE 8] | Score Finalization — `/grading/sessions/{id}` | Guidance Counselor / Test Administrator | Wave 4 | `docs/planning/plates/wave4/plate-08-score-finalization-1440x900.png` | `docs/planning/plates/wave4/plate-08-score-finalization-390x844.png` | Post-fix verified — `0–100` converted scale | Caption Score Finalization on the current `0–100` converted scale. The legacy Stanine caption is discrepant; do not claim a Stanine output. |
| [PLATE 9] | Program match review — `/consultation/applicants/{attempt}` | Guidance Counselor | Wave 5 | `docs/planning/plates/wave5/plate-09-program-match-tabfm-1440x900.png` | `docs/planning/plates/wave5/plate-09-program-match-tabfm-390x844.png` | Post-fix verified — rendered advisory UI | Qualitative Holland/RIASEC radar and supplemental evidence are rendered; neural TabFM inference is held (`inference_not_approved` / unconfigured-model hold). Do not claim model execution. |
| [PLATE 10] | Guidance consultation / official advising decision — `/consultation/applicants/{attempt}` | Guidance Counselor | Wave 5 | `docs/planning/plates/wave5/plate-10-guidance-consultation-decision-1440x900.png` | `docs/planning/plates/wave5/plate-10-guidance-consultation-decision-390x844.png` | Post-fix verified — decision modal rendered | Official Advising Decision modal renders **Endorse**, **Refer**, and **Defer** actions; the screenshot alone does not claim real counselor advice or a committed decision. |
| [PLATE 11] | Result release & batch print — `/release` | Guidance results-release staff | Wave 5 | `docs/planning/plates/wave5/plate-11-result-release-batch-print-1440x900.png` | `docs/planning/plates/wave5/plate-11-result-release-batch-print-390x844.png` | Post-fix verified — release and print workflow | Official Result Sheet print preview and batch printing verified on `/release` with an active DOCX/LEGAL template. Physical F2F paper handover is **HELD — physical paper handover**. |
| [PLATE 12] | Academic Leader workspace — `/staff/programs`, `/staff/programs/{code}` | Program Head / Dean | Wave 6 | `docs/planning/plates/wave6/plate-12-academic-leader-advisory-1440x900.png` | `docs/planning/plates/wave6/plate-12-academic-leader-advisory-390x844.png` | Post-fix verified | Own-program quota headroom and candidate workspace only; foreign-program request is separately verified HTTP 403. |
| [PLATE 13] | Registrar eligibility & clearance handoff — `/registrar/enrollment-eligibility`, attempt detail, `/{attempt}/sheet/issue` | Registrar Admin / Clerk | Wave 7 | `plates/wave7/plate-13-registrar-clearance-handoff-1440x900.png` | `plates/wave7/plate-13-registrar-clearance-handoff-390x844.png` | Post-fix verified | Checklist-bound clearance and enrollment-sheet issue; not external SIS completion. |
| [PLATE 14] | Audit event record — `/staff/logs`, `/staff/logs/export` | Authorized Staff Auditor | Wave 7 | `plates/wave7/plate-14-audit-event-record-1440x900.png` | `plates/wave7/plate-14-audit-event-record-390x844.png` | Post-fix verified | Stored SHA-256 event/previous hash fields are visible; external HMAC and verified-chain claims are unverified and disclaimed. |
| [PLATE 15] | Guidance/Academic Leader paired case thread — `/consultation/applicants/{attempt}?tab=threads` | Guidance Counselor + Program Head/Dean | Wave 6 | `docs/planning/plates/wave6/plate-15-department-referral-coordination-1440x900.png` | `docs/planning/plates/wave6/plate-15-department-referral-coordination-390x844.png` | Post-fix verified | Same authorized internal case thread across distinct staff actors; redact applicant details; not applicant-support or office inquiry. |

> Wave 7 canonical plate pairs are captured under `plates/wave7/`; see the verified inventory and claim boundaries below.

## Supplemental Engineering Capture Registry

| ID | Surface / route | Actor | Wave owner | Viewports / artifact paths | Status | Caption / claim boundary |
|---|---|---|---|---|---|---|
| SUPP-01 | Room authoring / spatial Wayfinding — `/setup/rooms`, room editor, public `/api/wayfinding/venues` → `VenueCompassHud` | Admin Lead; public/applicant HUD | Wave 0 | [`plates/wave0/room-authoring-1440x900.png`](plates/wave0/room-authoring-1440x900.png), [`room-authoring-390x844.png`](plates/wave0/room-authoring-390x844.png), [`room-spatial-editor-1440x900.png`](plates/wave0/room-spatial-editor-1440x900.png), [`room-spatial-editor-390x844.png`](plates/wave0/room-spatial-editor-390x844.png), [`wayfinding-compass-hud-1440x900.png`](plates/wave0/wayfinding-compass-hud-1440x900.png), [`wayfinding-compass-hud-390x844.png`](plates/wave0/wayfinding-compass-hud-390x844.png) | Post-fix verified | Five canonical venues returned HTTP 200; HUD screenshot shows ITBR-106, Building/2nd Floor, directions and 3:4 SVG. This demonstrates software wayfinding data/UI, not GPS accuracy or indoor positioning. |
| SUPP-02 | Requirements catalog — `/setup/requirements` | Setup/Registrar Admin | Wave 0 | [`setup-requirements-1440x900.png`](plates/wave0/setup-requirements-1440x900.png), [`setup-requirements-390x844.png`](plates/wave0/setup-requirements-390x844.png) | Post-fix verified | Shows distinct `document` sheet and `container` folder requirement types; not proof of applicant submission or clearance. |
| SUPP-03 | Notification desk/Templates — `/setup/notifications` | Admin Lead / scoped staff reader | Wave 0 | [`setup-notifications-1440x900.png`](plates/wave0/setup-notifications-1440x900.png), [`setup-notifications-390x844.png`](plates/wave0/setup-notifications-390x844.png), [`communications-1440x900.png`](plates/wave0/communications-1440x900.png), [`communications-390x844.png`](plates/wave0/communications-390x844.png) | Post-fix verified; read-only for protected source records | Existing templates are inspected/read-only. No provisioning, revision, activation, clone, repair, or mutation of live Document Template graph. |
| SUPP-04 | Applicant Office Inquiry — `/applicant/admission-support`; staff inquiry queue — `/staff/inquiries` | Applicant and Guidance / Registrar Support counterpart | Wave 1 | [`supp-04-applicant-inquiry-390x844.png`](plates/wave1/supp-04-applicant-inquiry-390x844.png), [`supp-04-applicant-inquiry-1440x900.png`](plates/wave1/supp-04-applicant-inquiry-1440x900.png), [`supp-04-staff-inquiries-390x844.png`](plates/wave1/supp-04-staff-inquiries-390x844.png), [`supp-04-staff-inquiries-1440x900.png`](plates/wave1/supp-04-staff-inquiries-1440x900.png) | Post-fix verified | A3 Applicant Office Inquiry is separate from COM-009/010 case conversation; audit has no dedicated canonical UC card. `PracticeRecordGuard` checks typed Operation provenance. |
| SUPP-05 | Manual scoring input — `/grading/sessions/{id}/attempts/{attempt}` | Guidance scorer | Wave 4 | `docs/planning/plates/wave4/supp-05-manual-scoring-input-1440x900.png`, `docs/planning/plates/wave4/supp-05-manual-scoring-input-390x844.png` | Post-fix verified | `GradingScoreInput.svelte` demonstrates the manual scoring progression on the `0–100` converted scale. This is distinct from C2's OMR task and does not claim OMR capture or uncertain-mark adjudication. |
| SUPP-06 | Institutional setup / personnel / delegation — `/setup`, `/staff/personnel` | Admin Lead, HR Admin, Guidance/Registrar Admin | Wave 0 | [`setup-cycles-1440x900.png`](plates/wave0/setup-cycles-1440x900.png), [`setup-cycles-390x844.png`](plates/wave0/setup-cycles-390x844.png), [`setup-departments-1440x900.png`](plates/wave0/setup-departments-1440x900.png), [`setup-departments-390x844.png`](plates/wave0/setup-departments-390x844.png), [`setup-programs-1440x900.png`](plates/wave0/setup-programs-1440x900.png), [`setup-programs-390x844.png`](plates/wave0/setup-programs-390x844.png), [`program-edit-modal-1440x900.png`](plates/wave0/program-edit-modal-1440x900.png), [`program-edit-modal-390x844.png`](plates/wave0/program-edit-modal-390x844.png), [`staff-personnel-1440x900.png`](plates/wave0/staff-personnel-1440x900.png), [`staff-personnel-390x844.png`](plates/wave0/staff-personnel-390x844.png) | Post-fix verified | Shows setup/staff authorization surfaces. Demonstrates capability-scoped UI, not that role labels themselves authorize actions. |

## Wave 0 capture-pair inventory

The capture batch contains **18 named desktop/mobile pairs** at 1440×900 and 390×844 (36 screenshots), plus an additional spatial-editor-details desktop/mobile pair and one photo-detail mobile capture (39 files total). Paths are relative to `docs/planning/plates/wave0/`.

| Capture scene | Desktop | Mobile |
|---|---|---|
| Programs | `setup-programs-1440x900.png` | `setup-programs-390x844.png` |
| Programs edit modal | `program-edit-modal-1440x900.png` | `program-edit-modal-390x844.png` |
| Room spatial editor | `room-spatial-editor-1440x900.png` | `room-spatial-editor-390x844.png` |
| Room spatial editor details (additional pair) | `room-spatial-editor-details-1440x900.png` | `room-spatial-editor-details-390x844.png` |
| Rooms list | `setup-rooms-1440x900.png` | `setup-rooms-390x844.png` |
| Wayfinding Compass HUD | `wayfinding-compass-hud-1440x900.png` | `wayfinding-compass-hud-390x844.png` |
| Room authoring | `room-authoring-1440x900.png` | `room-authoring-390x844.png` |
| Exam Materials (read-only) | `setup-exam-materials-1440x900.png` | `setup-exam-materials-390x844.png` |
| Seating arrangements | `setup-seating-arrangements-1440x900.png` | `setup-seating-arrangements-390x844.png` |
| Demo/research facilitator surface | `demo-research-facilitator-1440x900.png` | `demo-research-facilitator-390x844.png` |
| Demo/research reader surface | `demo-research-1440x900.png` | `demo-research-390x844.png` |
| Staff personnel | `staff-personnel-1440x900.png` | `staff-personnel-390x844.png` |
| Public policies | `communications-policies-1440x900.png` | `communications-policies-390x844.png` |
| Public communications | `communications-1440x900.png` | `communications-390x844.png` |
| Notifications | `setup-notifications-1440x900.png` | `setup-notifications-390x844.png` |
| Requirements catalog | `setup-requirements-1440x900.png` | `setup-requirements-390x844.png` |
| Departments | `setup-departments-1440x900.png` | `setup-departments-390x844.png` |
| Cycles | `setup-cycles-1440x900.png` | `setup-cycles-390x844.png` |
| Photo detail | — | `room-spatial-editor-photo-390x844.png` |

All image files are under [`plates/wave0/`](plates/wave0/). This registry identifies what was captured; do not infer unlisted contents or treat screenshots as proof of hidden database invariants. Wave 0 runtime facts: live Compose `demo:stage setup` preview and UUID confirmation both succeeded; protected document-template/OMR table counts remained unchanged; API returned HTTP 200 with all five canonical venues and the SVG URL served HTTP 200 `image/svg+xml`. The Wayfinding Vitest suite (4 files/40 tests), `WayfindingPrivacyPolicyTest` (1/8 assertions), and `SetupRouteBindingTest` (1/82 assertions) passed. Other setup/pipeline coverage was still in progress at the reported checkpoint.

## Wave 0 live defense presenter script

### Starter: exact preview and confirmation commands

Run in repository root; application commands execute inside the Compose `app` service. This is a two-step preview/confirm operation. Keep the returned UUID for the confirmation, and do not reuse a stale/expired UUID.

```bash
docker compose -f system/compose.yaml exec -T app php artisan demo:stage setup --operator=5 --action=prepare
```

Record the operation UUID printed by the preview, then confirm exactly that operation:

```bash
docker compose -f system/compose.yaml exec -T app php artisan demo:stage --operator=5 --action=prepare --confirm=<uuid>
```

### Verified staff account identities

| Persona | Login email | Use |
|---|---|---|
| Institutional Admin Lead | `admin.lead@nexiam.test` | Institutional setup authority and delegation oversight |
| HR Administrator | `hr.admin@nexiam.test` | Personnel/rank-scope demonstration |
| Guidance Counselor | `guidance.counselor@nexiam.test` | Guidance capability-scoped exam/seating surface |
| Registrar Admin | `registrar.admin@nexiam.test` | Registrar administration surface |
| Program Head (BSIT) | `program.head.bsit@nexiam.test` | Canonical program owner where demonstrated |

These emails are verified identities; passwords are intentionally not published here. Use the approved local credential handoff/login method. **No BSN**: use canonical ISPSC Tagudin catalog courses only. Strict preservation: do not mutate/reseed/delete any live Document Templates (`result_sheet_templates`, `communication_templates`, notice/result template versions/drafts/assets) or OMR Answer Sheet/Test Kit/Booklet records/assets. Existing active versions may be read/select only. Setup preparation was confirmed not to alter protected counts: result templates 2, communication templates 18, booklets 5, answer-sheet templates 4.

### Scene-by-scene presenter script

| Scene | What to click | Expected visible result | What to say | Exact claim proven |
|---|---|---|---|---|
| 1. Prepare Wave 0 | Run preview command; review operation summary; confirm returned UUID with second command | Setup doctor completes without SQL error and returns prerequisite projection; protected table counts remain unchanged | “This is a preview-and-confirm synthetic setup operation, not a hidden reset. It checks current setup readiness and leaves protected template and OMR records intact.” | The named Compose command preview/confirm path ran successfully for operator 5; protected counts remained 2/18/5/4 at verification. It does not prove every prerequisite is ready. |
| 2. Cycle readiness | Sign in as Admin Lead; open Setup → Academic Cycles; inspect active cycle/window state | Cycle list and application-window readiness are visible | “Cycle lifecycle and the application window are separate state owners; readiness is shown without pretending a window was created by this screenshot.” | Visible current cycle/window UI and scoped access; not participant TAM task completion. |
| 3. Departments & programs | Open Departments, then Programs; open a program row's Edit modal | Department/program catalog appears; edit modal exposes program fields; canonical Tagudin course names only | “The catalog uses canonical Tagudin courses. This demo has no BSN course or BSN persona.” | Wave 0 catalog pages and edit modal are captured at desktop/mobile; not proof of external catalog completeness. |
| 4. Personnel and delegation | As HR/Admin Lead open Staff Personnel; inspect staff row access menu and Setup/TA delegation controls; do not grant/revoke unless the approved demo state requires it | Personnel list and authorized delegation affordances appear for the actor; out-of-scope actions are unavailable/denied | “Role labels are descriptive. GF-21 capabilities and current institution/office/rank scope decide what can be done; deactivation revokes active delegations.” | Captured personnel/delegation surface and tested grant boundaries only to the extent exercised; no claim that a screenshot alone proves a grant mutation. |
| 5. Room spatial authoring | Open Rooms → edit `ITBR-106`; inspect coordinate/building/floor/directions and entrance image; compare `RM-101` and `RM-LabA` | Five canonical rooms expose paired coordinate values, building/floor/directions and 3:4 SVG paths | “Wayfinding is a software projection from active rooms with paired coordinates. The entrance illustration is a static 3:4 SVG, not a live indoor-positioning feed.” | Live DB inspection established all five records; no real GPS accuracy or physical navigation claim. |
| 6. Public Compass HUD | Open Wayfinding Compass HUD at 390×844 and 1440×900; select `ITBR-106` | HUD shows IT Building · 2nd Floor, directions and SVG illustration | “The public API supplied five venues; the companion renders this selected venue on both viewport sizes.” | `GET /api/wayfinding/venues` returned HTTP 200 with five venues; SVG served HTTP 200 `image/svg+xml`; screenshots document visible UI. |
| 7. Seating arrangements | As Guidance Counselor open Setup → Seating Arrangements; inspect active arrangements for `RM-101` and `RM-LabA` | Arrangement index and room assignment/default are visible | “Seating configuration is a Guidance exam-scheduling capability and is separate from room location metadata.” | Captured UI and the exercised authorized scope; not proof of a published exam roster. |
| 8. Requirements catalog | Open Setup → Requirements; inspect one `document` and one `container` card | Paper-sheet document and folder/container motifs are visibly distinct | “A requirement can ask for a document or a container; this is catalog guidance, not an applicant’s completed checklist.” | Requirements catalog distinction at both viewports. |
| 9. Exam Materials read-only | Open Setup → Exam Materials; inspect links and current material availability without entering a mutating workflow | Read-only landing hub with links to material workspaces | “We are inspecting existing materials only. We will not create, clone, activate, repair, or reseed an answer sheet, booklet, test kit, or template.” | Landing/read-only view only; protected graph remains unchanged. |
| 10. Notifications and templates | Open Setup → Notifications; view existing families/status; do not edit, publish, retry or test-send | Notification/template overview is visible under actor's source scope | “This page shows the existing source family. The display is not evidence of message delivery, and the live template graph is untouched.” | Scoped read-only surface; no delivery/provider claim. |
| 11. Public Communications & Policies | Open Communications and Policies; inspect published state and designated intake policy without editing | Public-facing announcement/policy catalog displays eligible records | “Publishing and designating intake policy are separate transitions. The synthetic program example uses BSIT; we do not invent a BSN record.” | Visible communication/policy lifecycle state only; no claim a new policy was published during this script. |
| 12. Close and preserve | Return to setup, note active actor and stage projection; make no reset call | Current setup remains available; protected counts remain as recorded | “Appendix N cards remain neutral task prompts. This guided defense narration explains system behavior and is never given to participants as a task card.” | Separation of defense demonstration from TAM participant instructions; strict data-preservation boundary. |

### Claim ledger and limitations

- The executed preview/confirm commands succeeded in Compose; `SeedSetupStage` is a **doctor projection/checklist**, not an environment bootstrap seeder. It does not create cycles, programs, rooms, requirements, policies, templates, staff or delegations.
- Setup compatibility fix: the Admin Lead query resolves institution through the active `staffProfile` (`institution_id`, `office=admin`, active status, non-deactivated) rather than nonexistent `users.institution_id`; `Room` import is present. Both preview and confirmation completed without SQL errors.
- Five live room records contain coordinates, building, floor, directions and 3:4 SVG `photo_path`. API response and selected HUD state were exercised. This is not evidence of a physical GPS reading or actual indoor positioning.
- `PublicPoliciesDemoSeeder` uses canonical `program:BSIT`; no BSN appears in the live demo catalog/persona set.
- Strict protected inventory preservation verified at the stated checkpoint: `result_sheet_templates=2`, `communication_templates=18`, `omr_question_booklets=5`, `omr_answer_sheet_templates=4` before/after unchanged.
- Wave 0 named test evidence: `WayfindingPrivacyPolicyTest` 1 test/8 assertions; Wayfinding Vitest suite 4 files/40 tests; `SetupRouteBindingTest` 1 test/82 assertions. PipelineCohortSeeder/setup bundle was reported still running at handoff; do not describe it as passed until a result is recorded.
- The six supplemental capture IDs document engineering surfaces; none alters, expands or coaches the canonical 24 Appendix N tasks or 38 Appendix J items.

## Wave 1 — Plate Captures and Live Defense Script

### Verified Wave 1 capture inventory

All 19 files are post-fix PNG captures from the Wave 1 mobile-first browser pass. The named paired sets use 390×844 first and 1440×900 parity; the validation capture is mobile-only. Paths are relative to `docs/planning/plates/wave1/`.

| Capture | 390×844 mobile | 1440×900 desktop | Use / claim |
|---|---|---|---|
| [PLATE 1] Public application | `plate-01-public-application-390x844.png` | `plate-01-public-application-1440x900.png` | `/apply` public intake; screen affordances, synthetic data only |
| [PLATE 2] Applicant portal | `plate-02-applicant-portal-390x844.png` | `plate-02-applicant-portal-1440x900.png` | `/applicant/portal` own status/notice view |
| [PLATE 3] Registrar review | `plate-03-registrar-review-390x844.png` | `plate-03-registrar-review-1440x900.png` | `/admissions/{attempt}` scoped synthetic review |
| SUPP-04 applicant inquiry | `supp-04-applicant-inquiry-390x844.png` | `supp-04-applicant-inquiry-1440x900.png` | `/applicant/admission-support`, A3 office inquiry surface |
| SUPP-04 staff inquiry | `supp-04-staff-inquiries-390x844.png` | `supp-04-staff-inquiries-1440x900.png` | `/staff/inquiries`, authorized reply/resolve queue |
| Apply validation | `wave1-apply-validation-390x844.png` | — | Mobile invalid/required-field feedback |
| Applicant application | `wave1-applicant-application-390x844.png` | `wave1-applicant-application-1440x900.png` | Own application status/correction projection |
| A4 applicant notice | `wave1-a4-applicant-notice-390x844.png` | `wave1-a4-applicant-notice-1440x900.png` | Prepared `needs_correction` portal banner |
| Admissions index | `wave1-admissions-index-390x844.png` | `wave1-admissions-index-1440x900.png` | Registrar review queue |
| B4 correction modal | `wave1-b4-correction-modal-390x844.png` | `wave1-b4-correction-modal-1440x900.png` | Registrar correction/document interaction |

The files total 19 PNGs: five two-viewport plate/SUPP pairs (10), four additional viewport pairs (8), and one mobile validation view. They document visible behavior and viewport parity; they do not prove unshown provider delivery, physical document receipt, or import workflow execution.

### Runnable review-stage starter

Run the preview in the repository root through Compose:

```bash
docker compose -f system/compose.yaml exec -T app php artisan demo:stage review --operator=5 --action=prepare
```

Use the UUID returned by that preview to confirm the exact operation:

```bash
docker compose -f system/compose.yaml exec -T app php artisan demo:stage review --operator=5 --action=prepare --confirm=<uuid>
```

The review-stage fixture includes a position-0 `needs_correction` attempt and corresponding prepared notice for the applicant portal. Do not pre-complete a TAM task or use raw database status forcing. Start with the seeded synthetic applicant access key and birthdate provided by the local demo credential channel; do not write access keys, birthdates, passwords, cookies or tokens into screenshots or this guide. Switch to the verified Registrar persona using the local staff credential channel.

### Mobile-first presenter sequence

This guided presenter script is **not** a participant card. Appendix N remains neutral and unchanged; the facilitator should issue its canonical task verbatim and must not coach respondents with these steps.

| Scene | What to click | Expected visible result | What to say | Exact claim proven |
|---|---|---|---|---|
| 1. Prepare review demo | Run preview command; inspect the operation; confirm its returned UUID | Stage command reports successful preparation and a `needs_correction` applicant ready for review | “This creates the prepared demonstration state through the stage command; it does not mark the participant’s task complete.” | `review` preview and exact-operation confirmation ran in Compose; demo review seed prepares a position-0 correction case. |
| 2. Public application and validation (390×844) | Open `/apply`; submit once with required fields empty; then enter synthetic applicant details and current policy consent | Required-field feedback is visible on mobile; the current intake form exposes policy/consent and allowed fields | “The server validates the submission against the current intake and consent revision; a form screenshot alone does not establish a committed application.” | Mobile validation view and responsive public form; submitted row is claimed only if the subsequent confirmation screen is reached. |
| 3. A1 → A2 applicant portal (390×844) | Switch to seeded applicant login; enter assigned access key and birthdate at `/applicant/login`; open `/applicant/portal` and locate current status | Own portal opens; status is visible without exposing another applicant | “Authentication uses the assigned key and birthdate. This portal projection belongs to the authenticated applicant identity.” | A1 login/navigation and A2 own-status lookup on the exercised synthetic account; not access-key security beyond the executed journey. |
| 4. A4 correction notice (390×844) | On portal, locate and open the actual `needs_correction` notice banner; open the applicant’s correction path if shown | Prepared correction notice is visible in the portal; its position-0 demo fixture and applicant copy correspond | “This is the notice prepared for the synthetic fixture. Notice intent/visibility is separate from proving email delivery.” | A4 notice lookup/read; banner screenshot; no mail/provider-delivery claim. |
| 5. A3 Applicant Office Inquiry (390×844) | Open `/applicant/admission-support`; tap **New inquiry**; enter the supplied demo prompt and send; read the response | Mobile entry has at least 44px minimum height; inquiry appears in applicant’s office thread | “This is an Applicant Office Inquiry, not the separate applicant/Program Head or Guidance case-conversation use case.” | A3 inquiry create/send/read path plus `PracticeRecordGuard` typed `Operation` provenance root for `admission.office-inquiry.create/send/resolve`; this feature has no dedicated canonical UC card. |
| 6. Registrar B1 review queue | Switch to authorized Registrar Clerk/Admin; open `/admissions`; filter/find the synthetic attempt and open `/admissions/{attempt}` | Registrar queue and detail display within target institution/workspace | “The list and detail use the Registrar’s authorized workspace. A URL or role label does not grant cross-institution access.” | B1 review/detail projection and scoped target. |
| 7. B2 / B4 review actions | On attempt detail, inspect accept/request-correction/dismiss controls; open checklist and verify a prepared eligible document item; use a bulk action only on visible target set | Correct action controls appear; document checklist item changes only through authorized action; bulk pre-resolution surfaces conflicts before commit | “The attempt lifecycle and per-document checklist are separate state owners. The server resolves bulk targets first and rejects stale or out-of-scope targets.” | B2 decision affordance and B4 checklist interaction; claim committed state only for the action actually submitted and observed. |
| 8. Staff inquiry reply and preservation | Open `/staff/inquiries`; open the same authorized office inquiry; reply; inspect read/unread or resolution state; stop without changing unrelated data | Counterpart reply appears in applicant thread; permitted resolution controls are scope-bound | “Typed operation provenance is resolved and rechecked at the action boundary. We do not map this A3 flow onto COM-009/010.” | Staff reply/resolution journey and dual-surface UI; message/notice delivery limited to visible/read state; no email receipt claim. |

### Wave 1 fix and verification ledger

- `PracticeRecordGuard` uses the typed `Operation` provenance root for `admission.office-inquiry.create`, `.send`, and `.resolve`.
- Applicant mobile `AdmissionSupport.svelte` offers a **New inquiry** entry with `min-h-[44px]`.
- `BaseStageSeeder` places the `needs_correction` notice at position 0 in the demo `review` stage; this does not pre-complete any participant response.
- `AdmissionActionController` and `AdmissionReviewController` scope targets by institution and workspace. `reissueAccessKey` confirmation reads/pulls the one-time key from session rather than treating a flash value as persistent.
- Verified implementation/test record from Wave 1 handoff: 27 Pest tests passed / 264 assertions across `ApplicantOfficeInquiriesTest.php`, `AdmissionRouteBindingTest.php`, `BulkAdmissionActionsTest.php`, and `AdmissionDetailTest.php`; Vite build and Pint passed; post-fix browser verification passed at 390×844 (mobile-first) and 1440×900.
- Import use cases `UC-IMP-001`–`UC-IMP-004` were not exercised in this wave and remain `source-reviewed`, not runtime-verified.
- Appendix N A3 retains its explicit canonical register coverage gap; do not relabel `UC-COM-009` or `UC-COM-010`.

## Wave 2 — Plate Captures and Live Defense Script

### Promoted plate and A5 schedule re-check

`[PLATE 4]` and the Wave 2 re-check of `[PLATE 2]` are **post-fix verified**. Paths below are relative to `docs/planning/plates/wave2/`.

| Slot / scene | 390×844 mobile | 1440×900 desktop | Status / claim |
|---|---|---|---|
| [PLATE 4] Exam session management | `plate-04-exam-session-management-390x844.png` | `plate-04-exam-session-management-1440x900.png` | Verified draft lifecycle controls; live publication blocked by protected OMR booklet #8 missing `content_hash`. |
| [PLATE 2] A5 assigned schedule | `wave2-a5-applicant-schedule-390x844.png` | `wave2-a5-applicant-schedule-1440x900.png` | A5 schedule lookup; does not claim applicant self-booking. |
| A5 applicant portal context | `wave2-a5-applicant-portal-390x844.png` | `wave2-a5-applicant-portal-1440x900.png` | Applicant portal context supporting the schedule re-check. |
| A5 Schedule Compass HUD | `wave2-a5-schedule-compass-390x844.png` | `wave2-a5-schedule-compass-1440x900.png` | Verified at both viewports; includes the current applicant's `RM-PL-DEF` route/context. |

### Wave 2 capture inventory

All **24 PNGs** in `plates/wave2/` are verified at the exact 1440×900 and 390×844 viewports (12 capture pairs):

| Capture | 390×844 mobile | 1440×900 desktop |
|---|---|---|
| [PLATE 4] Exam session management | `plate-04-exam-session-management-390x844.png` | `plate-04-exam-session-management-1440x900.png` |
| C1 create session | `wave2-c1-create-session-390x844.png` | `wave2-c1-create-session-1440x900.png` |
| Create-session validation | `wave2-create-validation-390x844.png` | `wave2-create-validation-1440x900.png` |
| Session detail | `wave2-session-detail-390x844.png` | `wave2-session-detail-1440x900.png` |
| Row action menu | `wave2-row-actions-menu-390x844.png` | `wave2-row-actions-menu-1440x900.png` |
| Auto-Distribute modal | `wave2-auto-distribute-modal-390x844.png` | `wave2-auto-distribute-modal-1440x900.png` |
| Waitlist Pool | `wave2-waitlist-390x844.png` | `wave2-waitlist-1440x900.png` |
| Direct Assessment | `wave2-direct-assessment-390x844.png` | `wave2-direct-assessment-1440x900.png` |
| A5 applicant portal | `wave2-a5-applicant-portal-390x844.png` | `wave2-a5-applicant-portal-1440x900.png` |
| [PLATE 2] A5 assigned schedule | `wave2-a5-applicant-schedule-390x844.png` | `wave2-a5-applicant-schedule-1440x900.png` |
| A5 Schedule Compass HUD | `wave2-a5-schedule-compass-390x844.png` | `wave2-a5-schedule-compass-1440x900.png` |
| A5 Schedule Compass door photo | `wave2-a5-schedule-compass-door-photo-390x844.png` | `wave2-a5-schedule-compass-door-photo-1440x900.png` |

Each file is a verified viewport capture; the door illustration is a visual room asset, not a physical sensor/GPS result.

### Runnable reservation-stage starter

```bash
docker compose -f system/compose.yaml exec -T app php artisan demo:stage reservation --operator=5 --action=prepare
```

Confirm the exact preview operation with its returned UUID:

```bash
docker compose -f system/compose.yaml exec -T app php artisan demo:stage reservation --operator=5 --action=prepare --confirm=<uuid>
```

Use the verified local Guidance/Test Admin account and a seeded synthetic applicant supplied by the local credential channel. Do not publish, reseed, edit or repair protected OMR booklet/answer-sheet data. For the current live candidate, `PublishExamSession` fails closed because protected booklet version `#8` is missing `content_hash`; demonstrate the preflight blocker honestly and stop there.

### Wave 2 presenter sequence

| Scene | What to click | Expected visible result | What to say | Exact claim proven |
|---|---|---|---|---|
| 1. Prepare reservation stage | Run preview and exact UUID confirmation | Synthetic reservation-stage records are prepared without declaring a participant task complete | “The command prepares the stage through the controlled preview/confirm boundary.” | Compose stage command ran with operator 5; no raw database status forcing. |
| 2. C1 create a draft session | At 1440×900, open `/examination` → Create; enter valid session details and save; show empty/invalid form validation separately | Draft session appears with room/capacity context; invalid required fields show FormRequest feedback | “C1 asks the Guidance user to create a draft and inspect capacity. It does not ask the user to publish a roster.” | `CreateExamSession` draft path and validation state; focused browser/test evidence. |
| 3. Open/close reservation row actions | Open the eligible draft's row overflow menu; choose **Open Reservation**; reopen menu and choose **Close Reservation (Staff Only)** | Explicit state/action affordance toggles only for eligible draft; applicant booking mode closes to staff-only | “Opening reservation is a draft-only control. Close Reservation is the staff-only counterpart; neither action silently changes unrelated auto-assignment settings.” | Draft-only index/detail row actions and Open/Close Actions; captured at both viewports in the verified `wave2-row-actions-menu-*` pair. |
| 4. Auto-Distribute | Open preview, inspect projected cohort allocation, then commit from the authorized draft workflow | Preview is visible before commit; committed assignments appear; `auto_assign_enabled` remains unchanged | “Preview and commit are separate. Committing a distribution preserves the configured automatic-assignment flag.” | `PreviewCohortDistribution` and `CommitCohortDistribution` path with flag preservation. |
| 5. Waitlist and Direct Assessment | Open `/exams/sessions/waitlist`; then open `/exams/direct-assessment` | Waitlist Pool is visible under session scope; direct assessment form creates a schedule-free assessment path | “These are adjacent scheduling surfaces, not part of C1 or A5 TAM scoring.” | Captured and runtime-observed adjacent pages; not a participant task extension. |
| 6. Honest publish preflight | On the draft, click Publish only to inspect preflight; do not mutate the OMR graph or bypass error | Publish is blocked with protected booklet #8 `content_hash` prerequisite failure; session remains unpublished | “The final roster lock is implemented, but this current candidate cannot be published because its protected booklet lacks `content_hash`. We preserve that artifact rather than repairing it as demo setup.” | Honest live preflight blocker; no published roster claim. |
| 7. A5 schedule (mobile-first 390×844) | Sign in as the seeded applicant; open `/applicant/schedule`, locate assigned schedule; tap **Find Venue** | The authenticated applicant sees only their own latest active assignment; verified recapture for `APP-2026-00007` → `EX-PL-DEF` / `RM-PL-DEF`; Compass HUD shows `ITBR-106` and 3:4 entrance illustration | “A5 is locating the assigned examination schedule, not booking a slot. The server filters assignment rows to this applicant's attempt before projecting the structured venue DTO.” | A5 own-attempt schedule projection and mobile Wayfinding Compass visible state; not physical GPS or indoor-positioning proof. |
| 8. Schedule status / QR projection boundary | Inspect the synthetic status after a check-in state if available; compare schedule/portal copy | Check-in or present does not display `examCompleted`; submission/session completion is the completion signal | “A QR check-in is not the examination result. Completion is projected only from submission/session completion.” | Regression behavior in `ApplicantScheduleController` and `ApplicantPortalProjection`; no claim about camera decoding/hardware. |

### Wave 2 verification ledger

Vite build and Pint passed. Vitest: `EntityRowActions` 4/4 and `scheduling-search-focus.test.ts` passed. Focused Pest suites passed: 30 tests across `ExamSessionBulkActionsTest`, `CohortDistributionHttpTest`, `CohortAutoAssignFunctionalTest`, `ApplicantScheduleProjectionTest`, and `ExamSlotReservationFlowTest`; an additional focused `ApplicantScheduleProjectionTest.php` run passed (1 test, 52 assertions). Live/browser verification used `APP-2026-00007` / `EX-PL-DEF` / `RM-PL-DEF`. `ApplicantScheduleController` now filters assignments by the authenticated attempt id and takes its latest active assignment, fixing cross-applicant schedule leakage; the fixed behavior is covered by the 52-assertion regression and recaptured at both viewport sizes. All 24 Wave 2 PNGs are verified at exact 1440×900 and 390×844 dimensions. Live and test verification covers draft creation, open/close reservation, applicant slot calendar/reservation, bulk booking-mode Action delegation, Auto-Distribute preservation, Direct Assessment and applicant schedule/Compass projection. Protected booklet `#8` content hash is the remaining live publication blocker. Physical QR scanning and actual indoor-positioning/GPS accuracy are not claimed.

## Wave 3 — Plate Captures and Live Defense Script

### Promoted [PLATE 5] and Wave 3 capture inventory

`[PLATE 5]` is post-fix verified at **1440×900** and **390×844**. Paths are relative to `docs/planning/plates/wave3/`.

| Capture scene | 390×844 mobile | 1440×900 desktop |
|---|---|---|
| [PLATE 5] Exam roster / attendance | `plate-05-exam-roster-attendance-390x844.png` | `plate-05-exam-roster-attendance-1440x900.png` |
| Monitoring index | `wave3-monitoring-index-390x844.png` | `wave3-monitoring-index-1440x900.png` |
| Accommodation modal | `wave3-accommodate-modal-390x844.png` | `wave3-accommodate-modal-1440x900.png` |
| Booklet distribution | `wave3-booklet-distribution-390x844.png` | `wave3-booklet-distribution-1440x900.png` |
| Proctor duty panel | `wave3-proctor-duty-panel-390x844.png` | `wave3-proctor-duty-panel-1440x900.png` |

The current capture set contains 10 verified PNGs across these five viewport pairs. The single-set booklet distribution screen is an unavailable response; do not caption it as a booklet distribution success.

### Wave 3 live defense presenter script

Use the local verified staff credential channel for these accounts; passwords are not reproduced here:

| Actor | Login |
|---|---|
| Test Admin | `guidance.counselor@nexiam.test` |
| Proctor Duty Staff | `guidance.clerk@nexiam.test` |

| Scene | What to click | Expected visible result | What to say | Exact claim proven |
|---|---|---|---|---|
| 1. Enter exam-day monitoring | Sign in as `guidance.counselor@nexiam.test`; open `/exams/monitoring`; select `EX-WAVE3-CONDUCT` in `ITBR-106` | Scoped session row opens the monitoring roster with its current status and room | “Monitoring is a current institution/workspace-scoped operation; this is a synthetic Exam Day session.” | Runtime session `EX-WAVE3-CONDUCT` / `ITBR-106` is available to the authorized Test Admin. |
| 2. Proctor duty boundary | Switch to `guidance.clerk@nexiam.test`; open `/exams/sessions/{id}/monitoring` for the assigned session; inspect duty panel | Proctor Station renders only for assigned eligible session duty; unauthorized/foreign scope is not exposed | “A Proctor's authority is the assigned duty for this session, not the role label alone.” | Proctor Duty panel and controller scope for this session. |
| 3. C8 Ready-to-Attempt roster | Return to roster; inspect Carlos, Mina, and Leo before any write | Carlos remains unmarked; Mina is present; Leo is absent | “For C8, Carlos is deliberately left unmarked so the participant can perform the task. Mina and Leo provide visible present/absent states.” | Baseline facts in live `EX-WAVE3-CONDUCT`; Carlos remains ready-to-attempt and is not pre-completed. |
| 4. Single-click attendance | On a separate explicitly designated synthetic test row (not Carlos), click one `Present`, `Absent`, or `Void` action once | Row shows the chosen status immediately; no multi-step edit form is required | “Attendance is a single Action-backed click. It records attendance, not submission or exam completion.” | `RecordExamAttendance` path and single-click UI. Preserve Carlos unmarked. |
| 5. Extend examination | As authorized Test Admin/Proctor, select **Extend +15m** | Session end time advances by 15 minutes and current lifecycle remains in progress | “An authorized extension updates the session lifecycle under the planning mutex.” | `ExtendExamSession` +15m control and resulting time change. |
| 6. Walk-in accommodation | Open **Walk-in Accommodation**; search/select Nina; inspect eligibility and confirm only if current synthetic state permits | Nina is shown walk-in ready; accommodation is available only for accepted, same-cycle/institution/workspace attempt; bound instrument metadata is present after commit | “Accommodation is a scoped transactional action. Assignment and the assessment-instrument binding are committed together.” | `AccommodateApplicantExamSession` calls `BindAssessmentAdministration::bindScheduledAssignment`, setting instrument version and binding revision within the transaction. |
| 7. Session close reconciliation | Reopen session actions and click Close only when the scripted stage permits; inspect resulting roster | Close reconciles present examinees only; absent/void records are not silently treated as submissions | “Session closure and attendance are separate state owners; only present candidates enter present-only reconciliation.” | `CloseExamSession` present-only reconciliation behavior; no fictional submission is created. |
| 8. Mina's applicant schedule (390×844) | Sign in as Mina via local applicant credentials; open `/applicant/schedule` on mobile while session is in progress | Message reads **“Attendance recorded — examination in progress, Checked in”**; it does not say “Exam Completed” | “Check-in is not completion. Absent or void without submission also remains `examCompleted=false`.” | Post-fix `ApplicantScheduleController`, `ApplicantPortalProjection`, and `Schedule.svelte` projection for in-progress check-in and absent/void/no-submission states. |
| 9. Single-set booklet response | Open booklet distribution panel for the current single-set session | UI returns the unavailable response; no alternate/multi-set distribution is claimed | “The current session has only one set, so booklet distribution is unavailable.” | Single-set unavailable branch; not evidence of a successful distribution. |

### Wave 3 fix and claim ledger

- `BindAssessmentAdministration::bindScheduledAssignment` sets `test_instrument_version_id` and `binding_revision`; `AccommodateApplicantExamSession` calls it inside its transaction and requires accepted status plus matching cycle, institution and workspace.
- Monitoring and Proctor controllers enforce both institution and workspace boundaries.
- Applicant schedule/portal now leave `examCompleted=false` for absent/void without submission and show checked-in in-progress attendance as **“Attendance recorded — examination in progress, Checked in.”** They do not show **“Exam Completed”** for QR check-in alone.
- Live roster data recorded above: Carlos unmarked for C8, Mina present, Leo absent, Nina walk-in ready. Test Admin and Proctor staff emails are listed for actor switching.
- Attendance changes are software records, not biometric or physical check-in evidence. Submission, session completion, exam scoring and booklet distribution are separate operations/claims.

## Wave 4 — Plate Captures and Live Defense Script

### Promoted Wave 4 captures

The Wave 4 capture pairs are recorded at **1440×900** and **390×844** under `docs/planning/plates/wave4/`. These captures document rendered software interfaces and the visible manual scoring path; they do not establish physical OMR capture or adjudication outcomes.

| Slot / scene | 390×844 mobile | 1440×900 desktop | Status / caption boundary |
|---|---|---|---|
| [PLATE 6] OMR software scoring viewfinder | `plate-06-omr-scoring-viewfinder-390x844.png` | `plate-06-omr-scoring-viewfinder-1440x900.png` | Post-fix verified software UI. Physical OMR camera/scanner and sheet hardware are **EXCLUDED**. Viewfinder says “Camera unavailable; use image upload.” |
| [PLATE 7] Mark Review | `plate-07-mark-review-adjudication-390x844.png` | `plate-07-mark-review-adjudication-1440x900.png` | Post-fix verified Mark Review UI rendering. Uncertain-mark adjudication is excluded from C2; no adjudication completion or confidence-accuracy claim. |
| [PLATE 8] Score Finalization | `plate-08-score-finalization-390x844.png` | `plate-08-score-finalization-1440x900.png` | Post-fix verified on the `0–100` converted scale. The legacy manuscript Stanine caption is discrepant and must not be repeated as a current result claim. |
| SUPP-05 Manual Scoring input | `supp-05-manual-scoring-input-390x844.png` | `supp-05-manual-scoring-input-1440x900.png` | Post-fix verified `GradingScoreInput.svelte` manual-scoring progression on `0–100`; distinct from C2's OMR task. |

### Wave 4 Live Defense Presenter Script

Use the verified local staff credential channel for the account below; do not include passwords or secrets in captures. Keep the demonstration on existing synthetic grading data. Do not reset or re-seed the protected Document Template or OMR Answer Sheet/Test Kit/Booklet graphs.

| Actor | Login |
|---|---|
| Guidance Counselor / Test Admin | `guidance.counselor@nexiam.test` |

| Scene | What to click | Expected visible result | What to say | Exact claim proven |
|---|---|---|---|---|
| 1. Open grading | Sign in as `guidance.counselor@nexiam.test`; visit `/grading` | Authorized grading session list appears | “This is the Guidance scoring workspace. Its list is scoped by target institution and PracticeWorkspace, not by a role label alone.” | The rendered grading list route and its scoped user journey. |
| 2. Open a session and inspect roster | Select an available session from `/grading`; visit its `/grading/sessions/{id}` page | Session summary, eligible examinee roster, scoring readiness and finalization state are visible | “The roster and score readiness are projections for this grading session. Finalization is separately guarded by current version and completeness.” | Session-show page and visible roster/readiness state; do not infer hidden writes from the screenshot. |
| 3. Open manual score input | From the roster, select an eligible attempt and open `/grading/sessions/{id}/attempts/{attempt}` | `GradingScoreInput.svelte` renders manual score inputs and area-score preview | “Manual scoring is the software scoring progression for downstream Waves 5–7. This is not the C2 OMR participant task.” | Manual score-entry interface and area-score preview at the converted `0–100` scale. |
| 4. Test out-of-range validation | Enter `101` in a `0–100` score field and submit; inspect the validation response; do not substitute a valid value in the same evidence capture | Request validation reports the out-of-range value and does not accept it as a score | “The server rejects a score outside the converted scale; the displayed preview is not a committed score.” | `RecordScoresRequest` range validation on the tested payload; not a committed score or full score-vector claim. |
| 5. Inspect the OMR software boundary | Visit `/grading/omr`, then open `/grading/sessions/{id}/omr` if authorized | Software viewfinder/upload and Mark Review surfaces render; camera-unavailable copy directs the user to image upload | “This is software UI only. Physical camera and sheet hardware are excluded, and uncertain-mark adjudication is not part of C2.” | Rendered software OMR surfaces and their explicit boundary copy; no physical capture/device qualification or uncertain-mark decision. |
| 6. View score finalization state | Return to `/grading/sessions/{id}`; inspect current readiness and finalization state; do not submit finalization unless the already-prepared demo data is complete and the authorized demonstration requires it | Current state shows whether finalization is available or locked; finalized views remain immutable | “Finalization requires `expected_version` as an integer greater than or equal to 1 and the `AssessmentAdministrationFinalizationPredicate`. The current score scale is `0–100`, not Stanine.” | Visible finalization/readiness state and captioned `0–100` scale; only claim a state transition if a successful finalization is separately observed. |

### Wave 4 claim and scope ledger

- `FinalizeGradingSessionRequest` requires `expected_version` to be an integer ≥ 1. The finalization Action uses `AssessmentAdministrationFinalizationPredicate` to enforce eligible-roster completeness and lock/snapshot finalized results.
- The grading controllers scope by the institution reached through `$session->examSession?->academicCycle?->institution_id` and by `PracticeWorkspace`; `exam_sessions` has no `institution_id` column.
- Manual score entry through `GradingScoreInput.svelte` and `RecordScoresRequest` is the verified `0–100` converted-scale progression for Waves 5–7.
- Physical OMR camera and sheet hardware are **EXCLUDED**. The software viewfinder displays **“Camera unavailable; use image upload.”**
- Plate 7 proves only Mark Review UI rendering. Uncertain-mark adjudication is excluded from C2 and should not be described as a completed participant action.
- Appendix N C2 remains an OMR task. Manual Scoring is adjacent progression evidence, kept separate from participant task instructions.
- Canonical route list: `/grading`, `/grading/sessions/{id}`, `/grading/sessions/{id}/attempts/{attempt}`, `/grading/sessions/{id}/omr`, and `/grading/omr`.

## Wave 5 — Plate Captures and Live Defense Script

### Promoted Wave 5 plates and capture inventory

Wave 5 is post-fix verified at the canonical **1440×900 desktop** and **390×844 mobile** viewports. The inventory below is **14 PNGs (seven paired scenes)** under `docs/planning/plates/wave5/`. Paths are relative to that directory.

| Capture scene | 390×844 mobile | 1440×900 desktop | Verified claim / boundary |
|---|---|---|---|
| [PLATE 9] Program match / advisory | `plate-09-program-match-tabfm-390x844.png` | `plate-09-program-match-tabfm-1440x900.png` | Qualitative Holland/RIASEC radar and supplemental evidence rendered. Neural TabFM inference held (`inference_not_approved` / unconfigured-model hold). |
| [PLATE 10] Guidance consultation decision | `plate-10-guidance-consultation-decision-390x844.png` | `plate-10-guidance-consultation-decision-1440x900.png` | Official Advising Decision modal renders Endorse, Refer, Defer. A rendered action is not itself proof a decision was committed. |
| [PLATE 11] Result release & batch print | `plate-11-result-release-batch-print-390x844.png` | `plate-11-result-release-batch-print-1440x900.png` | Official Result Sheet print preview and batch printing verified on `/release` with active DOCX/LEGAL template. Physical paper handover held. |
| Consultation sessions | `wave5-consultation-sessions-390x844.png` | `wave5-consultation-sessions-1440x900.png` | Consultation session management rendering; use route `/consultation/sessions`. |
| Release batch history | `wave5-release-batch-history-390x844.png` | `wave5-release-batch-history-1440x900.png` | Release overview/batch history surface at `/release`; visible software state only. |
| A6 applicant consultation portal | `wave5-a6-applicant-portal-390x844.png` | `wave5-a6-applicant-portal-1440x900.png` | Mobile-first `/applicant/consultation` view of the applicant’s own consultation; do not expose credentials or another applicant. |
| A6 applicant result view | `wave5-a6-applicant-result-view-390x844.png` | `wave5-a6-applicant-result-view-1440x900.png` | Own applicant result view and claim guidance; canonical F2F paper sheet receipt remains held. |

All seven pairs are accounted for: the three canonical plate pairs plus four supporting pairs. Captures document visible software UI; they do not prove hidden authorization state, neural inference, or physical delivery.

### Wave 5 Live Defense Presenter Script

Use the approved local credential channel for the Guidance staff and synthetic applicant accounts. Do not write passwords, access keys, birthdates, cookies, or tokens into the guide or screenshots. Keep the applicant workflow mobile-first at **390×844**, with desktop parity at **1440×900**. Do not reset/reseed or mutate live Document Template or OMR Answer Sheet/Test Kit/Booklet records; select the existing active DOCX/LEGAL result template only.

| Scene | What to click | Expected visible result | What to say | Exact claim proven |
|---|---|---|---|---|
| 1. Consultation schedule | Sign in as authorized Guidance staff; open `/consultation/sessions`; inspect the consultation schedule and eligible session actions | Consultation session list/schedule appears at both registered viewports | “This is the consultation planner. Session ownership is resolved through the academic cycle or room institution; it is not an exam scheduling session.” | Consultation Sessions interface is captured; toggling auto-assignment is constrained to `GUIDANCE_CONSULTATION_PLAN`. |
| 2. Applicant slot reservation | Switch to the synthetic applicant on mobile; open `/applicant/consultation`; inspect own availability and reserve only if the prepared demo state permits | Applicant sees own consultation portal and available reservation/status | “The mobile portal is applicant-scoped. It shows this applicant’s consultation, not a public roster.” | A6 own `/applicant/consultation` surface and claim guidance; no cross-applicant access claim beyond the scoped route. |
| 3. Counselor advisory review | Return to Guidance; open `/consultation/applicants/{attempt}` for the synthetic attempt; inspect evidence and qualitative radar | Applicant advisory detail shows available evidence, supplemental evidence, and qualitative Holland/RIASEC radar | “The qualitative radar and evidence are visible. Neural TabFM inference is held: `inference_not_approved` / unconfigured-model hold.” | Plate 9 rendered advisory content only; explicitly no model inference/accuracy claim. |
| 4. Advising decision modal | On the scoped consultation detail, open the decision modal; show Endorse, Refer, and Defer without submitting unless the scripted synthetic action is authorized | Official Advising Decision modal shows all three actions | “These are the official decision choices. The command boundary is `RecordConsultationDecision`; opening the modal alone does not record a decision.” | Plate 10 decision UI and named action; claim a committed decision only if submitted and observed. |
| 5. Program pool and referral scope | Open `/program-pool`, then `/follow-up`; inspect only the authorized synthetic applicant’s target program/follow-up | Program/follow-up surfaces show institution-scoped target data | “The target program is checked against the applicant attempt’s institution. A role label or supplied program ID does not expand scope.” | `SetGuidanceProgramPool` and `OpenProgramFollowUp` enforce attempt-institution program scope; `PracticeRecordGuard` resolves the typed `Operation` root. |
| 6. Result release overview | Open `/release`; inspect result release overview and batch history | Eligible result/release information and batch history are visible | “The release overview is separate from the applicant’s paper receipt. Existing active template content is selected, not changed.” | `/release` overview and batch history rendering; no protected template mutation. |
| 7. Official print preview and batch print | Use the prepared eligible result and active DOCX/LEGAL template; open the print preview and batch-print workflow; stop at the print receipt | Official Result Sheet print preview and batch print render; print receipt is shown when the verified flow produces one | “Batch printing is verified with an active DOCX/LEGAL template. A print receipt records software printing; it is not proof of face-to-face handover.” | Plate 11 software preview/batch-print path on `/release`; no physical delivery claim. |
| 8. Applicant result view and handover boundary | Return to the applicant’s `/applicant/consultation` view on mobile; inspect only own released result; do not present a paper sheet as received | Applicant result view renders for the authenticated applicant | “A6 mobile-first portal guidance is verified. Canonical F2F paper sheet receipt remains HELD — physical paper handover.” | A6 own portal/result UI; physical paper receipt is not verified. |

### Wave 5 claim and scope ledger

- Verified routes: `/release`, `/consultation/sessions`, `/consultation/applicants/{attempt}`, `/applicant/consultation`, `/consultation/{attempt}/decision`, `/program-pool`, and `/follow-up`.
- `ConsultationSessionController::toggleAutoAssign` is restricted strictly to `GUIDANCE_CONSULTATION_PLAN`.
- `ConsultationSession` has no `institution_id` column. Resolve scope relationally via `$session->academicCycle?->institution_id ?? $session->room?->institution_id`.
- `SetGuidanceProgramPool` and `OpenProgramFollowUp` scope the target program by the attempt institution; `PracticeRecordGuard` resolves typed consultation `Operation` roots.
- **C3:** qualitative Holland/RIASEC radar and supplemental evidence are rendered; neural TabFM inference is held (`inference_not_approved` / unconfigured-model hold).
- **C6:** official Advising Decision modal renders **Endorse**, **Refer**, and **Defer**. UI rendering is not a completed decision unless the Action was submitted and observed.
- **C7 / A6:** active DOCX/LEGAL template-backed official Result Sheet print preview and batch printing are verified on `/release`. **HELD — physical paper handover**; print receipt is not proof of canonical F2F paper receipt.
- All 14 capture files are the seven pairs listed above. Screenshot presence establishes visible rendering, not unshown mutations, model provenance, authorization outcomes, or physical events.

## Wave 6 — Plate Captures and Live Defense Script

### Promoted plates and capture inventory

Wave 6 is post-fix verified at **1440×900 desktop** and **390×844 mobile**. The capture inventory contains **10 PNGs (five viewport pairs)** under `docs/planning/plates/wave6/`; paths below are relative to that directory.

| Capture scene | 390×844 mobile | 1440×900 desktop | Verified claim / boundary |
|---|---|---|---|
| [PLATE 12] Academic Leader advisory workspace | `plate-12-academic-leader-advisory-390x844.png` | `plate-12-academic-leader-advisory-1440x900.png` | Own-program quota headroom and candidate tabs; no foreign-program data. Foreign program detail returns HTTP 403. |
| [PLATE 15] Department referral coordination / paired thread | `plate-15-department-referral-coordination-390x844.png` | `plate-15-department-referral-coordination-1440x900.png` | Scoped referral action and paired staff thread presentation; internal `internal_ph_guidance` audience, applicant is not a participant. |
| D2 candidate list | `wave6-d2-candidate-list-390x844.png` | `wave6-d2-candidate-list-1440x900.png` | Candidate list within the Program Head's own program; does not imply selection or enrollment. |
| D3 referral action | `wave6-d3-referral-action-390x844.png` | `wave6-d3-referral-action-1440x900.png` | Open referral and Program Head resolution affordance; a rendered control alone is not proof of a committed transition. |
| Foreign-program isolation | `wave6-foreign-program-403-390x844.png` | `wave6-foreign-program-403-1440x900.png` | Foreign-program detail returns HTTP **403 Forbidden**; no foreign program data is rendered. |

The 10 PNG files are the five pairs listed above. Screenshots establish rendered state only; claim an action transition only where the corresponding response/state was separately observed.

### Wave 6 Live Defense Presenter Script

Use the local staff credential channel for the named accounts; passwords are not included here. Use synthetic canonical Tagudin programs **BSIT** and **BA-Psych**. Wave 6 fixtures no longer use legacy `BSN`. Capture only synthetic data and do not touch the protected Document Template or OMR Answer Sheet/Test Kit/Booklet graphs.

Prepare the academic-leader scenario through the existing preview/confirm boundary if a fresh fixture is needed:

```bash
docker compose -f system/compose.yaml exec -T app php artisan demo:stage academic-leader --operator=5 --action=prepare
```

Confirm only the UUID returned by that preview:

```bash
docker compose -f system/compose.yaml exec -T app php artisan demo:stage academic-leader --operator=5 --action=prepare --confirm=<uuid>
```

| Scene | What to click | Expected visible result | What to say | Exact claim proven |
|---|---|---|---|---|
| 1. Academic Leader own-program list | Sign in as `program.head.bsit@nexiam.test`; open `/staff/programs` | Only the actor's assigned program list is available | “This workspace starts from the programs this account is currently authorized to manage. A role label does not grant every program.” | Registered `/staff/programs` own-program list and its scoped presentation. |
| 2. Quota and candidate tabs (D1, D2) | Open the BSIT row at `/staff/programs/{code}`; inspect quota capacity, commitments/headroom and candidate tabs | Program detail shows own-program quota facts and the scoped candidate list | “Headroom is a quota projection. It does not itself select, reserve, or enroll an applicant.” | Own-program `/staff/programs/{code}` detail, quota/headroom and candidate tabs; no selection/enrollment claim. |
| 3. Foreign-program denial | Navigate to the captured foreign-program case using the approved demo URL; do not alter the target or query to bypass access | The foreign-program request returns HTTP **403 Forbidden** and no foreign detail is rendered | “The server denies this foreign program with status 403. The denial is not an empty success and does not disclose its contents.” | Verified HTTP 403 foreign-program isolation; screenshot is supplementary UI evidence. |
| 4. Open referral review (D3) | Open a candidate with an open targeted referral; inspect referral context and available decision choices | The Program Head sees the exact scoped referral and permitted resolution actions | “A referral is attached to this applicant and program. The server rechecks the exact follow-up and owned program when resolving it.” | Scoped open-referral review and action affordance; do not claim resolution until submitted and observed. |
| 5. Referral resolution | Submit an allowed resolution for the prepared synthetic referral; inspect the returned lifecycle state | The referral shows the committed resolution; capacity-constrained clearance remains blocked when quota does not permit it | “`ProgramFollowUp` owns this referral lifecycle. Clearance is not an applicant selection, Registrar clearance, or enrollment stamp.” | Only the resolution actually committed and observed; capacity permitting for `cleared_by_ph`. |
| 6. Guidance opens the paired case thread (C5) | Switch to `guidance.counselor@nexiam.test`; open `/consultation/applicants/{attempt}?tab=threads`; choose the `internal_ph_guidance` thread type and send a real first message in the native composer | The first message opens the thread; the workspace URL now identifies the selected thread | “Guidance opens this internal case thread by sending actual content. Preparation does not create an empty thread or message.” | Native case workspace and Guidance first-message opening; audience is internal staff only. |
| 7. Program Head reads and replies (D4) | Switch back to `program.head.bsit@nexiam.test`; open the same attempt's thread workspace and reply | The Program Head sees the same thread and its Guidance message, then the reply appears in that thread | “This is one exact case thread shared by currently authorized staff participants. It is not an applicant support conversation or office inquiry.” | Paired read/reply journey in `CaseConversation.svelte`; no applicant access or provider-delivery claim. |
| 8. Mobile parity and finish | At 390×844, inspect the own-program workspace and paired thread captures; stop without changing unrelated fixtures | Mobile presentation remains within the viewport and reflects the same scoped objects | “The mobile captures document the same software boundaries; a screenshot alone does not establish hidden authorization or state.” | Paired Wave 6 captures at 390×844 and 1440×900; no unsupported state transition claim. |

### Wave 6 post-fix claim ledger

- Registered routes: `/staff/programs`, `/staff/programs/{code}`, and `/consultation/applicants/{attempt}?tab=threads`.
- `ProgramHeadController::show` returns HTTP 403 for foreign-program access by setting status code 403; do not present this as 404 or a successful empty projection.
- `ProgramHeadActionController` scopes follow-up resolution and selection decline to the authorized target program.
- `PreparePracticeExchange` points to the native interactive consultation case workspace. Existing thread links carry `thread_id`; a thread not yet created opens the native composer with `thread_id` omitted.
- Paired exchange lifecycle: `unopened` → `thread_opened` when Guidance sends the first message → `active_exchange` when the Dean/Program Head replies → `closed` when closed by an authorized action. This is an internal case thread, not applicant support.
- Wave 6 test fixtures use canonical `BSIT` and `BA-Psych`; no legacy `BSN` program fixture is part of this promoted wave.
- The Wave 6 inventory contains exactly **10 PNGs** in five 1440×900 / 390×844 pairs. Captures prove visible software states, not unshown commits.
## Wave 7 — Plate Captures and Live Defense Script

### Promoted [PLATE 13] and [PLATE 14]

Both manuscript plates are post-fix verified at 1440×900 and 390×844. All paths below are relative to `docs/planning/`.

| Slot / capture | 1440×900 desktop | 390×844 mobile | Status / claim |
|---|---|---|---|
| [PLATE 13] Registrar clearance handoff | `plates/wave7/plate-13-registrar-clearance-handoff-1440x900.png` | `plates/wave7/plate-13-registrar-clearance-handoff-390x844.png` | Registrar eligibility/checklist/clearance and sheet-handoff surface; not external enrollment completion. |
| [PLATE 14] Audit event record | `plates/wave7/plate-14-audit-event-record-1440x900.png` | `plates/wave7/plate-14-audit-event-record-390x844.png` | Audit event display and redacted diff/payload fields; not HMAC proof or a verified hash chain. |

### Wave 7 capture inventory

The capture inventory contains exactly **8 PNGs** (four desktop/mobile pairs) under `plates/wave7/`:

| Capture scene | Desktop | Mobile |
|---|---|---|
| [PLATE 13] Registrar clearance handoff | `plate-13-registrar-clearance-handoff-1440x900.png` | `plate-13-registrar-clearance-handoff-390x844.png` |
| Clearance attempt detail | `wave7-clearance-detail-1440x900.png` | `wave7-clearance-detail-390x844.png` |
| [PLATE 14] Audit event record | `plate-14-audit-event-record-1440x900.png` | `plate-14-audit-event-record-390x844.png` |
| Audit diff inspector | `wave7-audit-diff-inspector-1440x900.png` | `wave7-audit-diff-inspector-390x844.png` |

Captures document the displayed software state and viewport layouts. They do not alone establish hidden authorization, a committed transition, physical paper receipt, external SIS enrollment, or cryptographic verification.

### Wave 7 Live Defense Presenter Script

Use synthetic data only and the verified demo accounts below. Never reset/reseed or mutate the protected Document Template or OMR Answer Sheet / Test Kit / Booklet graphs.

| Actor | Login | Demonstration |
|---|---|---|
| Registrar Admin | `registrar.admin@nexiam.test` / `password` | Eligibility queue and clearance |
| Registrar Clerk | `registrar.clerk@nexiam.test` / `password` | Attempt checklist and handoff |
| Institutional Admin Lead | `admin.lead@nexiam.test` / `password` | `/staff/logs` and export |
| Guidance Counselor | `guidance.counselor@nexiam.test` / `password` | Referenced related workflow only |
| Program Head (BSIT) | `program.head.bsit@nexiam.test` / `password` | Referenced related workflow only |

| Scene | What to do | What to say / exact claim |
|---|---|---|
| 1. Eligibility queue | Sign in as Registrar Admin and open `/registrar/enrollment-eligibility`; search for a synthetic applicant and open `/{attempt}`. | “This is a readiness projection and checklist view for a scoped attempt; eligibility is not external enrollment.” |
| 2. Checklist verification | Inspect required items. Use `VerifyAdmissionAttemptDocument` only for the prepared eligible synthetic evidence. | “A requirement changes only through its verified Action; missing or deficient requirements leave clearance pending.” |
| 3. Clearance confirmation | When every required checklist item is verified, submit `ConfirmAdmissionClearance`; inspect the resulting confirmed state. | “Clearance is confirmed from the checklist boundary, not inferred from the exam or a screenshot.” |
| 4. Sheet handoff and replay | Use the registered attempt-bound `/{attempt}/sheet/issue` action once; repeat the same operation identity only to show the safe replay response. | “The request is scoped to this exact attempt and confirmed clearance. Replay returns the existing handoff rather than duplicating it.” |
| 5. Audit event inspection | As Institutional Admin Lead, open `/staff/logs`; inspect filters, an eligibility event, and the 5-tab diff inspector. | “The event taxonomy has six domains. Sensitive `birthdate` and `phone` values are redacted in projected payload and diff; eligibility events are Admissions.” |
| 6. Export boundary | Use `/staff/logs/export` only under the authorized audit capability; inspect the downloaded export without sharing sensitive data. | “Export is a bounded audit surface, not access to unredacted source payloads.” |
| 7. Plate 14 integrity claim | Point to event hash and previous-event-hash fields and explain the code evidence boundary. | “SHA-256 event and previous-event hash fields are stored. We have not verified an external HMAC or a tamper-evident chain, so we make neither claim.” |
| 8. Criterion #10 Sentinel | Report the already-executed real HTTP journey: `/apply` created `APP-2026-00032` for `BSIT`; Registrar accepted it through `POST /admissions/{id}/accept`. Attempt publication only to show the fail-closed preflight, then stop. | “Application and acceptance were executed and verified live. The following exam publication is **PARTIAL — BLOCKED AT PUBLICATION** by protected OMR booklet #8 missing `content_hash`; we will preserve it rather than repair or reseed it.” |
| 9. Close | Show that Stage 1 through Stage 7 Action contracts were verified under their real contracts; do not claim a published exam. | “The individual stage contracts are verified, but the Sentinel sequence is still blocked at publication. No protected document or OMR graph was changed.” |

### Wave 7 verification and claim ledger

- Sentinel record: real HTTP `/apply` → `APP-2026-00032` (`BSIT`) → Registrar Review & Accept at `POST /admissions/{id}/accept`, executed and verified live.
- Publication status: **PARTIAL — BLOCKED AT PUBLICATION** by the OMR booklet `#8` `content_hash` preservation gate. Do not change the protected record or claim publication.
- Every individual Stage 1–Stage 7 Action contract was verified. This is contract evidence, not a bypass of the publication blocker.
- `IssueSheetRequest` and `RecordEnrollmentSheetHandoff` use `AttemptRequirementChecklistBoundary` for target-attempt scope and confirmed-clearance enforcement; replay is safe.
- `AuditLogProjection` / `AuditLogEventCatalog` redact `birthdate` and `phone` from payload and diff output; eligibility event types map to Admissions.
- Plate 14 shows stored SHA-256 event and previous-event hash fields. Code verification is not an external HMAC check or verified chain validation; disclaim both.
