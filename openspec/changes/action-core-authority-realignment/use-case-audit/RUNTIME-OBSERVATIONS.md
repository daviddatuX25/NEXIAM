# Runtime observations and limits

Observed on2026-10-05 using the Compose application on local port18000 and managed Chromium. Credential values and applicant data are omitted. This log is not a full system test or mutation proof.

## Synthetic Guidance principal entry navigation

| Requested path | HTTP result | Rendered title | Observation |
|---|---:|---|---|
| `/staff/profile` | 200 | My Profile - NEXIAM | Profile Information; Your staff avatar; Campus Office Details; Change Password |
| `/setup` | 200 | Setup - NEXIAM | System Setup; Exam preparation; Institutional setup; Xiam |
| `/admissions` | 403 | Forbidden | Guidance principal denied; no Registrar data surfaced in this page |
| `/exams/sessions` | 200 | Exam Scheduling - NEXIAM | Exam Scheduling; Xiam |
| `/exams/monitoring` | 200 | Exam Monitoring - NEXIAM | Exam Monitoring; Xiam |
| `/grading` | 200 | Scoring - NEXIAM | Scoring; Xiam |
| `/setup/exam-materials` | 200 | Laravel | HTTP200/Inertia root, but page module fetch failed and no heading rendered; not a page pass |
| `/grading/omr` | 200 | Answer Sheet Scanner - NEXIAM | Answer Sheet Scanner; Capture the paper; Xiam |
| `/release` | 200 | Result Documents & Printing - NEXIAM | Result Documents & Printing; Active Print Template; Examination sessions; Xiam |
| `/consultation` | 200 | Consultation - NEXIAM | Consultation & Counselling; Xiam |
| `/consultation/sessions` | 200 | Consultation Scheduling - NEXIAM | Consultation Scheduling; Xiam |
| `/setup/admission-support` | 200 | Admission Decision Support - NEXIAM | Admission Decision Support & Models; Registered Model Studios; Benchmark Sets & Cryptographic Provenance; Xiam |
| `/setup/quotas` | 200 | Quotas - NEXIAM | Program quotas; Current quotas · 2025-2026 1st Semester; BA-EL · quota; Xiam |
| `/registrar/enrollment-eligibility` | 403 | Forbidden | Guidance principal denied; no Registrar data surfaced in this page |
| `/reports` | 200 | Reports & Analytics - NEXIAM | Reports & Analytics Hub; Xiam |
| `/notifications` | 200 | Notifications - NEXIAM | Notifications; Xiam |
| `/imports` | 200 | Import Hub - NEXIAM | Import Hub; Start with your spreadsheet; Xiam |
| `/knowledge` | 200 | Xiam Knowledge & Rules - NEXIAM | Xiam Knowledge & Rules |
| `/demo` | 200 | Master Presentation & Demo Guide · NEXIAM Capstone | Master Demo Guide; Demo Command Deck; Stage 1: Institutional Setup & Season Readiness; Stage 2: Application Intake & Registrar Review |

## Guest entry and access boundaries

| Requested path | Final path / HTTP result | Observation |
|---|---|---|
| `/` | `/` / 200 | Find your next beginning.; Learn close to what matters.; Programs that make room for your questions. |
| `/apply` | `/apply` / 200 | Admission application; Personal information; Academic background |
| `/login` | `/login` / 200 | NEXIAM - Staff Login |
| `/applicant/login` | `/applicant/login` / 200 | NEXIAM - Staff Login |
| `/capstone/demo-guide` | `/capstone/demo-guide` / 200 | Guest walkthrough rendered; separate anonymous payload inspection earlier in this audit observed demo credential/class disclosure without recording values |
| `/demo` | `/login` / 200 | Redirected to staff login, not demo-control access |
| `/truss` | `/truss` / 200 | Unauthenticated local development diagnostics page returned200; package/schema behavior not exhaustively inspected |
| `/up` | `/up` / 200 | Application up |
| `/storage/audit-nonexistent-file` | `/storage/audit-nonexistent-file` / 403 | 403 |

## Public read-only handoff

Guest homepage → Explore programs anchor → program-card Start with this path → `/apply`. The application form and Admission application heading appeared. No program query was passed by the card, and no application was submitted.

## Observed transport failure

The exam-materials page returned HTTP200 but its dynamically imported module and related chunks failed with connection-reset/socket errors during observation. A later HEAD request to that exact ExamMaterials asset returned200, JavaScript content type and10336 bytes. No deterministic underlying application defect, successful page reload, or repaired workflow is claimed. Aborted idle-avatar requests also appeared during navigation.

## Evidence boundary

- 19 Guidance entry navigations and9 guest entry navigations; response200 alone is not workflow success.
- One public browse-to-form handoff observed; admission creation and subsequent transitions were not exercised.
- No forms submitted, seed/reset/fixture commands, worker drain, model/provider request, physical print/scan, or media call intentionally executed.
- GET/session/audit/seen-state/cache effects may occur; an unchanged database is not claimed.
- No fresh Pest/Vitest/full-suite run. Existing tests are source pointers, not current pass results.
- Scoring/finalization, release/consultation/enrollment writes, same-key/different-payload retry, race conditions, revoked scope, lost response/recovery and external outcomes still need isolated scenario execution.

[Raw sanitized observations](runtime-observations.json). [Use-case register](COVERAGE-REGISTER.md).
