# System use-case coverage register

Date: 2026-10-05. Inventory owner: `action-core-authority-realignment`. This is a derived view of the domain registers, not implementation permission or an acceptance certificate.

## Coverage denominator

- 146 unique use-case cards across 14 domains.
- 537 route entries mapped exactly once: initial536 plus the later observed benchmark recovery endpoint R0537.
- Route classifications:518 source-reviewed,9 blocked,10 unverified. These classify inspected source/contract boundaries, not runtime passes.
- 133 discovered entrypoint records and111 declared handoff records. Records can overlap on files; these are not133 unique jobs.
- Application filename census:17 commands and19 jobs in `system/app/Console/Commands` and `system/app/Jobs`; additional pipeline jobs/workers/callers are recorded separately.
- 38 actor-lane activity views; all were rendered to visible SVG in Chromium.
- Runtime evidence is limited to28 entry-page navigations and one public browse-to-application handoff. Tests were inspected, not run.

## Reading the table

A test pointer is not a passing result. An observed entry page is not execution of its write path. Open the domain card for actors, prerequisites, normal/alternate branches, state before/after, final owner, scope, audit/replay and explicit gaps.

| Use case | Goal / detailed source | Route entries | Test pointers | Entry observations | Manual disposition | Recorded gaps |
|---|---|---:|---:|---|---|---:|
| UC-IDN-001 | [Authenticate and end a staff session](identity.md) | 3 | 4 | /login:200 | explain_with_caveat | 2 |
| UC-IDN-002 | [Redeem staff activation, password reset, or MFA reset voucher and complete setup](identity.md) | 7 | 6 | Not observed | explain_with_caveat | 2 |
| UC-IDN-003 | [Manage staff accounts, assignments, activation, and HR recovery vouchers](identity.md) | 10 | 5 | Not observed | explain_with_caveat | 2 |
| UC-IDN-004 | [Maintain own profile, credentials, email, linked identity, and MFA recovery](identity.md) | 13 | 3 | /staff/profile:200 | explain_with_caveat | 3 |
| UC-IDN-005 | [Complete MFA challenge, recovery, or cancel a pending challenge](identity.md) | 8 | 5 | Not observed | explain_with_caveat | 2 |
| UC-IDN-006 | [Keep a staff session alive or expire the workstation after inactivity](identity.md) | 1 | 2 | Not observed | explain_with_caveat | 2 |
| UC-IDN-007 | [Bind or authenticate a staff Google identity](identity.md) | 4 | 2 | Not observed | blocked | 2 |
| UC-IDN-008 | [Grant or revoke delegated Test Administrator capabilities](identity.md) | 2 | 4 | Not observed | explain_with_caveat | 2 |
| UC-SET-001 | [Inspect institutional readiness hub](setup.md) | 1 | 2 | /setup:200 | explain_with_caveat | 2 |
| UC-SET-002 | [Create, edit, activate, or deactivate academic cycle](setup.md) | 7 | 2 | Not observed | explain_with_caveat | 2 |
| UC-SET-003 | [Create or update cycle application window](setup.md) | 1 | 1 | Not observed | explain_with_caveat | 1 |
| UC-SET-004 | [Publish or activate privacy policy revision](setup.md) | 3 | 2 | Not observed | explain_with_caveat | 2 |
| UC-SET-005 | [Maintain applicant intake grade-field catalog](setup.md) | 3 | 2 | Not observed | explain_with_caveat | 1 |
| UC-SET-006 | [Create or edit institutional intake requirement](setup.md) | 3 | 2 | Not observed | explain_with_caveat | 1 |
| UC-SET-007 | [Revise cycle-scoped intake field policy and Guidance delegation](setup.md) | 3 | 2 | Not observed | explain_with_caveat | 1 |
| UC-SET-008 | [Maintain institutional rooms, venues, and service points](setup.md) | 8 | 3 | Not observed | explain_with_caveat | 1 |
| UC-SET-009 | [Set institutional seating arrangement policy](setup.md) | 1 | 2 | Not observed | explain_with_caveat | 1 |
| UC-SET-010 | [Create, revise, activate, or deactivate seating arrangement](setup.md) | 7 | 2 | Not observed | explain_with_caveat | 1 |
| UC-SET-011 | [Follow setup namespace redirects to OMR and exam-material configuration owners](setup.md) | 6 | 0 | Not observed | explain_with_caveat | 1 |
| UC-ADM-001 | [Find and render current public intake](admissions.md) | 1 | 0 | /apply:200 | explain_with_caveat | 2 |
| UC-ADM-002 | [Submit intake and show one-time confirmation](admissions.md) | 2 | 2 | Not observed | explain_with_caveat | 3 |
| UC-ADM-003 | [Registrar reviews and opens application](admissions.md) | 2 | 2 | /admissions:403 | explain_with_caveat | 3 |
| UC-ADM-004 | [Registrar applies admission lifecycle and access-key transitions](admissions.md) | 11 | 4 | Not observed | explain_with_caveat | 5 |
| UC-ADM-005 | [Applicant authenticates and reads or corrects own application](admissions.md) | 9 | 3 | /applicant/login:200 | explain_with_caveat | 4 |
| UC-ADM-006 | [Staff resolves QR or manual applicant locator into scoped destinations](admissions.md) | 2 | 0 | Not observed | explain_with_caveat | 3 |
| UC-ADM-007 | [Browse institutional information and enter an admission service](admissions.md) | 1 | 1 | /:200 | explain_with_caveat | 4 |
| UC-EXM-001 | [Plan, create, inspect, and edit an exam session](examination.md) | 6 | 2 | /exams/sessions:200 | explain_with_caveat | 4 |
| UC-EXM-002 | [Open reservation, applicant calendar, reserve, and close reservation](examination.md) | 4 | 1 | Not observed | explain_with_caveat | 3 |
| UC-EXM-003 | [Manually assign, remove, or reassign an applicant](examination.md) | 3 | 3 | Not observed | explain_with_caveat | 4 |
| UC-EXM-004 | [Preview and commit cohort distribution](examination.md) | 2 | 2 | Not observed | explain_with_caveat | 3 |
| UC-EXM-005 | [Publish, unpublish, or cancel singly or in selected batches](examination.md) | 5 | 4 | Not observed | blocked | 4 |
| UC-EXM-006 | [Bulk booking-mode desired-state update](examination.md) | 1 | 1 | Not observed | explain_with_caveat | 2 |
| UC-EXM-007 | [Create schedule-free Direct Assessment for a cohort](examination.md) | 3 | 1 | Not observed | blocked | 3 |
| UC-EXM-008 | [Monitoring lists, session roster, applicant lookup, and proctor duty](examination.md) | 5 | 3 | /exams/monitoring:200 | explain_with_caveat | 4 |
| UC-EXM-009 | [Start, extend, close, and automatically reconcile an examination](examination.md) | 3 | 2 | Not observed | explain_with_caveat | 3 |
| UC-EXM-010 | [Record attendance, submission, or QR check-in](examination.md) | 4 | 2 | Not observed | explain_with_caveat | 4 |
| UC-EXM-011 | [Accommodate a walk-in, early traveler, or tardy applicant](examination.md) | 1 | 1 | Not observed | explain_with_caveat | 2 |
| UC-EXM-012 | [Continuous exam assignment after acceptance](examination.md) | 0 | 1 | Not observed | explain_with_caveat | 3 |
| UC-EXM-013 | [Reconcile automated assignments after admission reconsideration](examination.md) | 0 | 1 | Not observed | explain_with_caveat | 2 |
| UC-EXM-014 | [Apply snapshotted reminder policy and queue exam reminders](examination.md) | 0 | 1 | Not observed | operator_only | 2 |
| UC-GRD-001 | [Open or revisit a grading session and view the eligible roster](grading.md) | 3 | 3 | /grading:200 | explain_with_caveat | 3 |
| UC-GRD-002 | [Record, clear, and retry a manual score vector](grading.md) | 3 | 5 | Not observed | explain_with_caveat | 4 |
| UC-GRD-003 | [Finalize a complete grading session](grading.md) | 1 | 3 | Not observed | explain_with_caveat | 4 |
| UC-GRD-004 | [Maintain aptitude-area definitions](grading.md) | 3 | 2 | Not observed | explain_with_caveat | 2 |
| UC-GRD-005 | [Configure confidential conversion tables](grading.md) | 2 | 3 | Not observed | explain_with_caveat | 2 |
| UC-GRD-006 | [OMR scanner identity, capture, recovery, and adoption boundary](grading.md) | 7 | 4 | /grading/omr:200 | explain_with_caveat | 2 |
| UC-GRD-007 | [OMR batch setup, preflight, confirm, reject, and status boundary](grading.md) | 7 | 5 | Not observed | explain_with_caveat | 3 |
| UC-GRD-008 | [OMR sheet upload, review, identity/duplicate resolution, evidence, and retry boundary](grading.md) | 10 | 6 | Not observed | explain_with_caveat | 2 |
| UC-OMR-001 | [Booklet, sets and private key metadata](omr.md) | 15 | 5 | /setup/exam-materials:200 | explain_with_caveat | 3 |
| UC-OMR-002 | [Answer-sheet source authoring and page pipeline](omr.md) | 10 | 2 | Not observed | explain_with_caveat | 3 |
| UC-OMR-009 | [Public static OMR preview files](omr.md) | 2 | 0 | Not observed | explain_with_caveat | 1 |
| UC-OMR-010 | [Draft discovery, ownership and private assets](omr.md) | 7 | 0 | Not observed | explain_with_caveat | 1 |
| UC-OMR-011 | [Create, import/export and discard draft](omr.md) | 5 | 0 | Not observed | explain_with_caveat | 1 |
| UC-OMR-012 | [Source ingestion, cancellation and page decisions](omr.md) | 4 | 1 | Not observed | explain_with_caveat | 1 |
| UC-OMR-013 | [Rectify photographed pages and manage page order](omr.md) | 2 | 1 | Not observed | operator_only | 1 |
| UC-OMR-014 | [Studio, overlays, mapping and identity constraints](omr.md) | 5 | 1 | Not observed | explain_with_caveat | 1 |
| UC-OMR-015 | [Compose, materialize and preview candidate](omr.md) | 3 | 1 | Not observed | explain_with_caveat | 1 |
| UC-OMR-016 | [Digital verification, current proof and recovery](omr.md) | 1 | 1 | Not observed | explain_with_caveat | 1 |
| UC-OMR-017 | [Compile immutable candidate version](omr.md) | 2 | 1 | Not observed | explain_with_caveat | 1 |
| UC-OMR-018 | [Activation gate and current blocking condition](omr.md) | 1 | 1 | Not observed | blocked | 1 |
| UC-OMR-019 | [Diagnostics and configuration metadata](omr.md) | 1 | 0 | Not observed | explain_with_caveat | 1 |
| UC-OMR-020 | [Create physical challenge assets](omr.md) | 1 | 2 | Not observed | explain_with_caveat | 2 |
| UC-OMR-021 | [Prepare and acknowledge method-specific print](omr.md) | 2 | 2 | Not observed | explain_with_caveat | 2 |
| UC-OMR-022 | [Submit and analyze physical capture page](omr.md) | 1 | 2 | Not observed | explain_with_caveat | 3 |
| UC-OMR-023 | [Review capture disposition and selected-page item evidence](omr.md) | 2 | 2 | Not observed | explain_with_caveat | 1 |
| UC-OMR-024 | [Select passing method and page attempt](omr.md) | 1 | 1 | Not observed | explain_with_caveat | 1 |
| UC-OMR-025 | [Regenerate challenge reference or restart after target drift](omr.md) | 2 | 2 | Not observed | explain_with_caveat | 1 |
| UC-OMR-026 | [Retake a page or retry verification run](omr.md) | 2 | 1 | Not observed | explain_with_caveat | 1 |
| UC-OMR-027 | [Read status, assets, evidence, and diagnostic reports](omr.md) | 5 | 1 | Not observed | explain_with_caveat | 1 |
| UC-OMR-028 | [Generate marker calibration artifact and qualify profile](omr.md) | 2 | 2 | Not observed | explain_with_caveat | 2 |
| UC-OMR-029 | [Attempt full physical qualification for compiled version](omr.md) | 1 | 1 | Not observed | blocked | 3 |
| UC-OMR-030 | [Register and govern blank instance sets](omr.md) | 5 | 2 | Not observed | explain_with_caveat | 1 |
| UC-OMR-031 | [Queue and retrieve blank-sheet print jobs](omr.md) | 1 | 1 | Not observed | explain_with_caveat | 1 |
| UC-OMR-032 | [Start, inspect and retrieve diagnostic evidence](omr.md) | 6 | 1 | Not observed | explain_with_caveat | 1 |
| UC-OMR-033 | [Capture, retry, review and compare or complete a diagnostic run](omr.md) | 5 | 1 | Not observed | explain_with_caveat | 1 |
| UC-OMR-034 | [Capture diagnostic pending pages and confirm identity](omr.md) | 2 | 2 | Not observed | explain_with_caveat | 1 |
| UC-OMR-035 | [Open production workbench and allocate or start a capture source](omr.md) | 3 | 1 | Not observed | explain_with_caveat | 1 |
| UC-OMR-036 | [Capture production pending pages, adopt and resolve identity](omr.md) | 3 | 1 | Not observed | explain_with_caveat | 1 |
| UC-OMR-037 | [Capture production sheets and resolve sheet exceptions](omr.md) | 4 | 1 | Not observed | explain_with_caveat | 1 |
| UC-OMR-038 | [Record a grading item review decision](omr.md) | 1 | 1 | Not observed | explain_with_caveat | 1 |
| UC-OMR-039 | [Confirm production batch and commit eligible scores](omr.md) | 1 | 1 | Not observed | explain_with_caveat | 1 |
| UC-DOC-001 | [Author, review, and manage result-sheet templates](documents.md) | 14 | 3 | Not observed | explain_with_caveat | 3 |
| UC-DOC-002 | [Prepare a current result document](documents.md) | 1 | 2 | Not observed | explain_with_caveat | 4 |
| UC-DOC-003 | [Preview, request, inspect history, and attest or correct physical print](documents.md) | 6 | 4 | /release:200 | explain_with_caveat | 5 |
| UC-DOC-004 | [Poll print job and download protected artifacts](documents.md) | 3 | 3 | Not observed | explain_with_caveat | 3 |
| UC-DOC-005 | [Release or unrelease current result visibility](documents.md) | 2 | 3 | Not observed | explain_with_caveat | 4 |
| UC-CON-001 | [Applicant consultation calendar and reservation](consultation.md) | 2 | 1 | Not observed | explain_with_caveat | 2 |
| UC-CON-002 | [Applicant program choice and assisted-default acknowledgement](consultation.md) | 5 | 2 | Not observed | explain_with_caveat | 2 |
| UC-CON-003 | [Guidance daily queue, lookup, and applicant advisory workspace](consultation.md) | 2 | 2 | /consultation:200 | blocked | 3 |
| UC-CON-004 | [Plan, publish, reserve, assign, and close consultation sessions](consultation.md) | 20 | 2 | /consultation/sessions:200 | explain_with_caveat | 3 |
| UC-CON-005 | [Record consultation decision, supplemental evidence, pool, and referral](consultation.md) | 4 | 2 | Not observed | explain_with_caveat | 4 |
| UC-CON-006 | [Configure cycle-scoped online consultation policy](consultation.md) | 2 | 1 | Not observed | explain_with_caveat | 2 |
| UC-CON-007 | [Explicit online consultation start, encounter, token, callback, and close](consultation.md) | 6 | 2 | Not observed | blocked | 4 |
| UC-CON-008 | [Program Head and Dean scoped department review, referral clearance, decline, and thread](consultation.md) | 7 | 4 | Not observed | explain_with_caveat | 3 |
| UC-SUP-001 | [View scoped applicant admission-support workspace](support.md) | 2 | 3 | Not observed | explain_with_caveat | 3 |
| UC-SUP-002 | [Inspect support readiness and admission-engine workspaces](support.md) | 3 | 4 | /setup/admission-support:200 | explain_with_caveat | 2 |
| UC-SUP-003 | [Author, recover, preview, publish and activate benchmark versions](support.md) | 9 | 5 | Not observed | explain_with_caveat | 2 |
| UC-SUP-004 | [Maintain and use program advising notes](support.md) | 6 | 2 | Not observed | explain_with_caveat | 2 |
| UC-SUP-005 | [Conduct scoped program governance discussions](support.md) | 6 | 3 | Not observed | explain_with_caveat | 2 |
| UC-SUP-006 | [Inspect and change scoped quota and issue narrow Registrar grant](support.md) | 4 | 4 | /setup/quotas:200 | operator_only | 3 |
| UC-SUP-007 | [Maintain department and program catalogs](support.md) | 7 | 2 | Not observed | explain_with_caveat | 3 |
| UC-ENR-001 | [Find applicant status and review enrollment readiness](enrollment-reports.md) | 2 | 1 | /registrar/enrollment-eligibility:403 | explain_with_caveat | 3 |
| UC-ENR-002 | [Record paper receipt and finalize NEXIAM enrollment state](enrollment-reports.md) | 2 | 1 | Not observed | explain_with_caveat | 3 |
| UC-ENR-003 | [Append a reasoned enrollment stamp reversal](enrollment-reports.md) | 1 | 1 | Not observed | explain_with_caveat | 2 |
| UC-ENR-004 | [Inspect report dashboard and export report data](enrollment-reports.md) | 2 | 2 | /reports:200 | research_only | 4 |
| UC-ENR-005 | [List, upload, preview, and activate legacy DOCX report templates](enrollment-reports.md) | 4 | 1 | Not observed | explain_with_caveat | 3 |
| UC-ENR-006 | [Manage setup report-template lifecycle and cached drafts](enrollment-reports.md) | 14 | 1 | Not observed | explain_with_caveat | 4 |
| UC-ENR-007 | [Serve or enqueue a version-fingerprinted template thumbnail](enrollment-reports.md) | 1 | 0 | Not observed | explain_with_caveat | 3 |
| UC-ENR-008 | [Open capability-shaped staff dashboard](enrollment-reports.md) | 1 | 0 | Not observed | research_only | 3 |
| UC-ENR-009 | [Filter audit events and export bounded CSV log](enrollment-reports.md) | 2 | 1 | Not observed | explain_with_caveat | 3 |
| UC-COM-001 | [Recipient own notification inbox and read state](communications.md) | 4 | 2 | /notifications:200 | explain_with_caveat | 2 |
| UC-COM-002 | [Configure cycle notification policies](communications.md) | 3 | 2 | Not observed | explain_with_caveat | 1 |
| UC-COM-003 | [Inspect notification operations and retry delivery](communications.md) | 5 | 2 | Not observed | explain_with_caveat | 4 |
| UC-COM-004 | [Admissions communication desk](communications.md) | 3 | 2 | Not observed | explain_with_caveat | 1 |
| UC-COM-005 | [Examination notification desk and reminder policy](communications.md) | 3 | 4 | Not observed | explain_with_caveat | 2 |
| UC-COM-006 | [Results and consultation notice desk](communications.md) | 3 | 2 | Not observed | explain_with_caveat | 1 |
| UC-COM-007 | [Draft a canonical notice family](communications.md) | 5 | 2 | Not observed | explain_with_caveat | 1 |
| UC-COM-008 | [Import, review, preview, publish, or test-mail a notice](communications.md) | 5 | 3 | Not observed | research_only | 2 |
| UC-COM-009 | [Read and message an existing case conversation](communications.md) | 5 | 3 | Not observed | explain_with_caveat | 2 |
| UC-COM-010 | [Open an applicant support conversation across program office](communications.md) | 1 | 2 | Not observed | explain_with_caveat | 2 |
| UC-IMP-001 | [Discover, analyze, and select an authorized import](ingestion.md) | 3 | 2 | /imports:200 | explain_with_caveat | 3 |
| UC-IMP-002 | [Stage, inspect, and export a durable batch](ingestion.md) | 3 | 2 | Not observed | explain_with_caveat | 5 |
| UC-IMP-003 | [Registrar consents to or rejects applicant/admission phase](ingestion.md) | 2 | 2 | Not observed | explain_with_caveat | 3 |
| UC-IMP-004 | [Commit applicant-only, score-only, or authorized all-in-one rows](ingestion.md) | 1 | 2 | Not observed | explain_with_caveat | 5 |
| UC-IMP-005 | [Guidance resumes Registrar-consented combined or multi-session work](ingestion.md) | 1 | 2 | Not observed | explain_with_caveat | 3 |
| UC-XIA-001 | [Govern policy and FAQ text lifecycle](xiam-knowledge.md) | 10 | 1 | /knowledge:200 | explain_with_caveat | 3 |
| UC-XIA-002 | [Establish cross-office scope and collect independent approvals](xiam-knowledge.md) | 4 | 1 | Not observed | explain_with_caveat | 2 |
| UC-XIA-003 | [Approve, publish, index, revoke, and reconcile knowledge](xiam-knowledge.md) | 6 | 2 | Not observed | explain_with_caveat | 3 |
| UC-XIA-004 | [Read, resume, and clear actor-scoped conversation history](xiam-knowledge.md) | 3 | 1 | Not observed | explain_with_caveat | 2 |
| UC-XIA-005 | [Submit Inquiry or Assistant turn, ground, and process run](xiam-knowledge.md) | 2 | 4 | Not observed | explain_with_caveat | 5 |
| UC-XIA-006 | [Start bounded skill and create exact proposal](xiam-knowledge.md) | 2 | 3 | Not observed | explain_with_caveat | 2 |
| UC-XIA-007 | [Confirm, cancel, or invalidate exact-action proposal](xiam-knowledge.md) | 2 | 2 | Not observed | explain_with_caveat | 3 |
| UC-XIA-008 | [Review AI control center and change institutional stop/tool exposure](xiam-knowledge.md) | 4 | 1 | Not observed | explain_with_caveat | 3 |
| UC-OPS-001 | [Prepare and inspect a synthetic pipeline stage](operations.md) | 2 | 1 | /demo:200; /demo:200 | explain_with_caveat | 2 |
| UC-OPS-002 | [Warp a synthetic exam-session timeline](operations.md) | 1 | 2 | Not observed | operator_only | 2 |
| UC-OPS-003 | [Read local capstone and demo reference surfaces](operations.md) | 6 | 1 | /capstone/demo-guide:200 | research_only | 4 |
| UC-OPS-004 | [Read or save local capstone documentation state](operations.md) | 2 | 1 | Not observed | research_only | 2 |
| UC-OPS-005 | [Probe application dependencies](operations.md) | 3 | 1 | /up:200 | explain_with_caveat | 3 |
| UC-OPS-006 | [Inspect Inertia DevTools request entries](operations.md) | 2 | 0 | Not observed | operator_only | 2 |
| UC-OPS-007 | [Submit browser logs to Boost](operations.md) | 1 | 0 | Not observed | operator_only | 1 |
| UC-OPS-008 | [Serve or receive files through Laravel local storage routes](operations.md) | 2 | 0 | Not observed | explain_with_caveat | 2 |
| UC-OPS-009 | [Inspect Truss diagnostics](operations.md) | 4 | 0 | /truss:200 | explain_with_caveat | 1 |
| UC-OPS-010 | [View the authenticated UI kit gallery](operations.md) | 1 | 0 | Not observed | explain_with_caveat | 1 |
| UC-OPS-011 | [Reset greenfield database and private storage for synthetic development](operations.md) | 0 | 0 | Not observed | operator_only | 2 |
| UC-OPS-012 | [Reconcile capability catalog rows and role helper grants](operations.md) | 0 | 1 | Not observed | operator_only | 1 |
| UC-OPS-013 | [Prepare the synthetic notice reminder proof fixture](operations.md) | 0 | 0 | Not observed | operator_only | 1 |

## Cross-domain handoffs

Receiver references connect registers, not new authority. Each receiving Action must enforce its own current scope/state predicate. Generic source destinations remain labelled for owner reconciliation.

| From | Declared destination | Register routing | Condition | Remaining evidence / contract gap |
|---|---|---|---|---|
| UC-IDN-001 | admissions | admissions | Shared login/logout detects applicant-only principal and routes to applicant schedule or login. | Applicant credential, lockout, recovery, and session behavior are owned by admissions and were not audited here. |
| UC-IDN-008 | examination | examination | Delegated TA capability holder invokes examination session/proctor duty actions. | Downstream exam/proctor operation routes and duty state are owned by examination; no runtime demonstration supplied. |
| UC-IDN-003 | all staff domains | identity, setup, admissions, examination, grading, omr, documents, consultation, support, enrollment-reports, communications, ingestion, xiam-knowledge, operations | Staff office, role-helper, program assignment, active state, or session epoch changes alter future actor scope/access. | Downstream page-by-page capabilities and post-update navigation/access consequences are not exhaustively enumerated in this identity register. |
| UC-SET-003 | admissions | admissions | Application attempt selection/submission relies on active cycle and effective application window. | Older recovery-plan eligibility gaps are superseded by the scoped intake repair and UC-ADM-002 source review. Setup configuration still does not prove the full applicant journey or delivery outcome. |
| UC-SET-004 | admissions | admissions | Applicant views and consents to current privacy-policy text during application. | Exact policy revision captured by applicant command, stale consent rejection, and retained historical record need admissions contract/evidence. |
| UC-SET-005 | admissions | admissions | Apply collects digital grades from active intake_grade_fields. | Catalog edit/deactivation effects on historical admission_attempt_grade_values and form validation are not proven in this setup review. |
| UC-SET-006 | admissions | admissions | Applicant track determines required intake checklist items. | Requirement presentation, evidence submission and completion transition are beyond setup catalog handlers. |
| UC-SET-007 | admissions | admissions | Intake form uses cycle-specific field requirements and effective policy version. | Downstream version pinning/late-change policy and exact dynamic form behavior require admissions consumer audit. |
| UC-SET-008 | examination | examination | Exam scheduling/publication selects active room, capacity, and venue reference data. | Room configuration is not physical occupancy proof; exam assignment and published roster effects belong to examination owner. |
| UC-SET-011 | omr | omr | R0348 canonical OMR path redirects to the answer-sheet authoring destination; OMR template authoring and verification remain OMR-owned. | Only redirect/capability adapter inspected here. Complete OMR 108-route behavior, branch guards, worker/job callers and physical evidence belong to OMR audit. |
| UC-SET-011 | examination | examination | R0336-R0339 and R0343 preserve legacy setup namespace links to exam-material/booklet surfaces. | Redirect adapters reviewed; destination exam-material workflows and OMR effects belong to their specialist audit owners. |
| UC-SET-001 | documents | documents | Setup readiness links result-document configuration destination. | Document templates and generated-result readiness belong to documents owner. |
| UC-ADM-004 | examination | examination | Registrar accepts an attempt and acceptance invokes eligible-attempt auto-assignment under scheduling coordination. | Scheduling assignment predicate and subsequent publication/notification path not fully reviewed; acceptance is not exam publication. |
| UC-ADM-004 | examination | examination | Registrar reconsiders an accepted attempt, returning it to pending while preserving existing assignment history for reconciliation. | Listener registration, transaction timing and final assignment states unverified. |
| UC-ADM-002 | communications | communications | Successful submit constructs applicant and optionally registrar notification intents; enqueue occurs after commit. | Delivery policies, workers, provider outcome and recipient reachability not established. |
| UC-ADM-004 | communications | communications | Acceptance and correction transitions may construct workflow notification intents. | Delivery, channel semantics and correction recipients need Communications-domain review. |
| UC-ADM-005 | examination | examination | Applicant portal projection can show current schedule/exam-progress data for the applicant's own attempt. | ApplicantPortalProjection and scheduling query dependencies not fully inspected. |
| UC-ADM-005 | consultation | consultation | Applicant support and later program advising/selection surfaces link into distinct downstream domain workflows. | Those workflows are separate authority and were not audited as admissions transitions. |
| UC-EXM-012 | admissions | admissions | A successful Registrar acceptance is committed before continuous exam assignment is attempted. | Auto-assignment failure is logged after acceptance and does not roll the accepted state back; an automatic retry path was not found. |
| UC-EXM-009 | grading | grading | Manual close or overdue auto-close passes attendance and required seat reconciliation. | Close creates/open grading context; full score-entry/finalization Action internals were not part of this audit. |
| UC-EXM-007 | grading | grading | Direct Assessment cohort creation commits. | Direct Assessment creates an open GradingSession but the current Registrar acceptance permission conflicts with the spec's Test Administrator-only authority. |
| UC-EXM-005 | communications | communications | Publication/cancellation/unpublication commits and creates notice intents. | Intent creation/after-commit enqueue is source-reviewed; real recipient delivery, provider success, and retry are not examination evidence. |
| UC-EXM-014 | communications | communications | A published assigned applicant falls in an enabled reminder window. | Notification delivery outcome and live provider behavior are not verified here. |
| UC-EXM-010 | omr | omr | A published session has a frozen material snapshot and seat allocation, then present submissions close into grading. | Institutional booklet/answer sheet provenance and physical print/capture evidence were not observed. |
| UC-EXM-013 | admissions | admissions | Acceptance/dismissal is reconsidered and exam automated assignments are reconciled. | Admission reconsideration and cleanup are separate best-effort operations; logged cleanup failure may leave an assignment active. |
| UC-EXM-009 | consultation | consultation | Later grading is finalized or a ready result document is prepared, which may invoke the shared assignment service with consultation domain. | These callers were inspected as downstream consultation handoffs and do not create exam assignments; full consultation readiness is outside EXM scope. |
| UC-GRD-001 | examination | examination | Exam session is completed; current assignment, present attendance, and submission records define score eligibility. | CloseExamSession auto-opens outside OpenGradingSession and omits opener/audit provenance fields visible on manual open. |
| UC-GRD-002 | setup | setup | Manual score conversion requires an aptitude area and conversion table covering the score. | Manual request max 100 differs from setup max_items max 1000; area active-only write guard is not present in inspected action. |
| UC-GRD-003 | consultation | consultation | After a grading session finalizes, action attempts consultation auto-assignment for every eligible roster attempt. | Post-finalization assignment errors are logged and swallowed; no recovery path was traced here. |
| UC-GRD-003 | documents | documents | Finalized grading enables downstream result-document preparation and result publication. | Document preparation and publication branches remain owned by documents/results domains and were not audited here. |
| UC-GRD-002 | omr | omr | OMR review/confirmation commits scan-derived scores through a separate source-aware action that shares roster eligibility and ScoreConverter. | OMR owns the deeper workflow and its 108 assigned routes; this inventory maps only the 24 fixed grading route IDs. |
| UC-GRD-006 | omr | omr | Scanner pending capture becomes a reviewable OMR sheet after identity/session/material resolution and explicit adoption. | OMR resolver and analysis workers remain delegated. |
| UC-GRD-007 | omr | omr | Batch creation pins current immutable material; preflight is advisory; confirm commits only reviewed eligible source=omr scores; rejection only accepts empty open batches. | OMR owns material readiness, worker lifecycle, and full batch behavior. |
| UC-GRD-008 | omr | omr | Nested sheet upload, review, identity/duplicate disposition, issue resolution, evidence, and retry feed OMR batch confirmation. | OMR owns full evidence, media, page replacement, item review, and async job branches. |
| UC-GRD-007 | grading | grading | Confirmed OMR score records are visible to grading completeness/finalize rules; OMR confirmation rejects already-finalized sessions. | No route-level or runtime observation. |
| UC-OMR-001 | examination | examination | Finalized booklet selected as exam session material. | Exam-session binding Action and caller tests not traced. |
| UC-OMR-035/037/039 | grading | grading | Separate routes R0127, R0130-R0135, R0141-R0146, R0158-R0162, R0164-R0169 own scanner capture/identity/review/adoption/batch-confirm adapters. | These route IDs are excluded from OMR snapshot and assigned to grading. Batch confirmation atomically commits score_records; grading-session finalization is a separate action/workflow. |
| UC-OMR-017 | omr_qualification | omr | Compiled candidate requires current physical qualification and trusted provenance before normal activation. | Trusted printer/device provenance is unavailable; action fails closed. |
| UC-OMR-016 | inference | omr, support | Digital run evaluates current artifact, mapping and source hashes. | Detector algorithm and production worker health are not live verified. |
| UC-OMR-012 | private_media | documents, omr | Uploaded source and rectified pages require private asset retrieval. | Deployment storage policy not runtime checked. |
| UC-OMR-030 | assessment-materials | omr | Blank instance registration, status list or transition binds to a selected compiled template version. | Physical blank custody and non-OMR institutional issuance processes are not established by these routes. |
| UC-OMR-031 | printing | documents | Print request creates/reuses print job and asynchronous renderer processes it. | Queued/ready print status is not verified physical output or printer/device provenance. |
| UC-OMR-032 | assessment-materials | omr | Diagnostic start pins template version, booklet version and declared set. | Diagnostic exercise is not physical qualification or activation evidence. |
| UC-OMR-036 | examination | examination | Production set start checks the current exam material snapshot and roster-backed session. | Physical page provenance and custody require real operator/device evidence. |
| UC-OMR-038 | grading | grading | Item review stores human decision revision separately from sheet-level batch confirmation. | Downstream grading finalization/release remains outside this item decision. |
| UC-OMR-039 | grading | grading | Production batch confirmation derives and commits eligible score records. | Session finalization and result release are distinct downstream actions. |
| UC-OMR-022 | omr-inference | omr | A reserved physical attempt reaches asynchronous analysis using pinned target and page bindings. | Worker contract evidence is recorded in HANDOFF and test doubles, not independently audited worker internals or genuine hardware provenance. |
| UC-OMR-023 | omr-review | omr | A current selected method/page capture has item-level machine evidence requiring human disposition. | Verification context resolver and remaining action validators need full source inspection for complete review decision branch evidence. |
| UC-OMR-028 | omr-marker-profile | omr | Fiducial target requires a qualified profile bound to current marker asset. | Submitted printer/device/paper fields are not independently trusted attestation. |
| UC-OMR-029 | omr-template-activation | omr | Physical qualification would gate production activation after full exact method/page recovery. | Handler always refuses with physical_provenance_unavailable; physical corpus, trusted printer/device provenance, and supplier capture remain unverified. |
| UC-OMR-025 | omr-digital-verification | omr | Candidate quick challenge restart is requested after target drift with no captures. | New digital worker dispatch and callback internals were not read. |
| UC-DOC-002 | grading | grading | Preparation requires a non-cancelled exam assignment and finalized grading. | Multiple historical assignment/session ownership semantics were not exhaustively checked. |
| UC-DOC-002 | admissions | admissions | Document is attached to an AdmissionAttempt; release separately requires accepted attempt. | Final actor institution/cycle scope for preparation/release is not fully demonstrated. |
| UC-DOC-003 | communications | communications | First print receipt and release/unrelease may enqueue after-commit applicant notices. | Notification template/delivery behavior and provider runtime were not audited here; notice templates are communications-owned. |
| UC-DOC-005 | consultation | consultation | Founder decision permits release before consultation decision; separate consultation may require current printed evidence for face-to-face readiness. | Consultation evidence must bind exact current document; do not treat consultation requirement as release prerequisite. |
| UC-DOC-003 | enrollment-reports | enrollment-reports | None for result-sheet template authoring; report templates have separate office/surface authority. | Report template workflows intentionally excluded from this domain. |
| UC-DOC-005 | communications | communications | Result release records visibility/issuance and schedules mode-specific notification after commit. | Current f2f/online mode implementation and approved independent portal/physical/email channel ledger are not shown to be fully reconciled. |
| UC-CON-001 | identity/admissions | identity, admissions | Applicant requests calendar or reserves a consultation slot for own attempt. | Expiry, rescheduling and applicant self-cancellation are not established. |
| UC-CON-002 | admissions | admissions | Applicant acknowledges, selects, transfers or cancels a program choice. | Admission-owned action guards for every pre/enrolling/post-enrollment state were not fully inspected. |
| UC-CON-003 | assessment/results | grading, documents | Readiness and current prepared result document determine whether Guidance may decide. | Current artifact revocation/supersession and safe exposed-field allowlist need complete owner review. |
| UC-CON-004 | communications | communications | Session publish/reservation changes create notification intents after commit. | Delivery, retry, and truthful recipient status not exercised or audited here. |
| UC-CON-005 | admissions | admissions | Guidance sets program pool or refers applicant to a program. | Complete downstream pool/quota/follow-up transaction owners were not fully reviewed. |
| UC-CON-005 | result-documents/release | documents | Face-to-face decision requires current attributable print evidence. | Correction, supersession, printer/device provenance and current physical print receipt recovery require document owner evidence. |
| UC-CON-005 | program-head | consultation | Referral creates/refreshes program follow-up for scoped department action. | Department resolution is a separate receipt and not applicant selection or enrollment. |
| UC-CON-008 | registrar/enrollment | enrollment-reports | Department follow-up cleared and candidate later meets enrollment eligibility. | Registrar final action guard and current receipt checks were not inspected in this audit. |
| UC-CON-008 | support | support | Program Head/Dean needs program benchmark or quota support setup. | Benchmark, quota, and model setup is explicitly outside Consultation ownership. |
| UC-CON-006 | media-deployment/communications | operations, communications | Online toggle On and eligible actor starts online encounter. | Signing key, live Jitsi/Prosody admission, media control, online GET UI and real invite are not proven in current handoff. |
| UC-SUP-001 | communications | communications | Applicant-bound case conversation is read or written from protected applicant workspace. | Case-message Actions, legacy support communication handlers and delivery semantics are not fully inspected here; Communications audit owns delivery path. |
| UC-SUP-003 | consultation | consultation | Authorized preview or published active benchmark is shown in a result-ready support workspace. | Preview/provider live provenance is unverified; model output must remain advisory and never mutate applicant selection/pool. |
| UC-SUP-004 | consultation | consultation | An eligible case may project a current published note or record exact revision use. | Underlying note Actions and consultation use receipts are not exhaustively inspected; notes cannot become automatic clearance. |
| UC-SUP-006 | admissions | admissions | An authorized selection reserves, transfers or releases cycle/program capacity; verified final enrollment commits paper-truth program and returns provisional hold. | Compatible lock ordering for quota edits and every selection/reservation writer is not yet specified/aligned; no race-safety claim. |
| UC-SUP-006 | identity | identity | Setup authority explicitly issues or revokes recipient-scoped Registrar quota read/history and quota-topic discussion capabilities. | No Registrar capacity mutation, benchmark/advising authority or applicant-private thread access is implied; direct Action/replay denial proof remains incomplete. |
| UC-SUP-007 | identity | identity | Department/program catalog and explicit active Dean assignment establish current governance resource scope. | Current implementation source and tests for assignment replacement/deactivation, cross-institution linkage and immediate scope revocation were not fully reviewed. |
| UC-ENR-001 | admissions | admissions | Eligibility card reads accepted attempt and identity status. | Readiness does not establish physical checklist verification or per-institution resource scope. |
| UC-ENR-001 | grading | grading | Grading-finalized fact is found through the attempt exam assignment and session grading session. | Source linkage proves a finalized session exists, not external attestation or full applicant record completeness. |
| UC-ENR-001 | consultation | consultation | Current result release and advised consultation are required facts. | No release artifact or physical form check is performed in the eligibility query. |
| UC-ENR-002 | consultation | consultation | Confirmed advice is a prerequisite to starting enrolling. | No SIS completion callback or independently verified paper contents found. |
| UC-ENR-002 | admissions | admissions | An open targeted Program Head follow-up allows enrolling but blocks enrolled finalization. | No physical or external Registrar evidence confirms terminal follow-up resolution beyond NEXIAM state. |
| UC-ENR-002 | setup | setup | Paper-final program can differ from provisional selection and captures quota variance without changing capacity. | No runtime/concurrency/ledger reconciliation evidence supplied. |
| UC-ENR-003 | admissions | admissions | Enrolled reversal restores linked paper-finalized selection to active. | External system or paper-record reversal is not shown. |
| UC-ENR-004 | documents | documents | Report data is formatted into CSV/DOCX/PDF using configured active templates where available. | Scope, protected-field authorization, immutable generated version, and client receipt are not proven. |
| UC-ENR-006 | documents | documents | Surface registry authorizes template authoring/view and thumbnail service owns derivative fingerprints. | Registry and thumbnail service internals were not fully reviewed; cross-office/privacy scope remains unverified. |
| UC-ENR-009 | operations | operations | Audit records are queried and exported for staff oversight. | Retention, payload minimization, filter parity, and cryptographic chain verification are not established here. |
| UC-COM-002 | admissions | admissions | Admission event policy selects optional email or staff alert for an eligible committed event. | Owning Actions and all event-specific recipients/channels were not exhaustively inspected; required in-app notices cannot be suppressed by optional-mail policy. |
| UC-COM-002 | examination | examination | Exam publish snapshots effective policy; scheduled scan finds an assignment/session inside the requested offset tolerance. | Scanner processes current time windows only; a missed scan outside tolerance leaves no durable catch-up row. Context rendering and provider acceptance remain unverified. |
| UC-COM-003 | admissions | admissions | Occurrence detail/retry maps event to current Admissions institution/resource scope. | Terminal retry is authorized by workflow-owned capability; current endpoint also resends outcome_unknown after acknowledgement despite settled review-only decision. Provider result evidence is absent. |
| UC-COM-003 | examination | examination | Occurrence detail/retry maps event to current Guidance examination scope and reminder business-validity predicate. | Stale reminders are superseded; outcome_unknown should be review-only but current endpoint resends after acknowledgement. No provider-specific acceptance classifier/evidence. |
| UC-COM-007 | documents | documents | Canonical notice version optionally pins eligible private document artifact/source with email blueprint. | Bridge implementation/acceptance incomplete; no semantic DOCX email-import or rendered output acceptance claim. |
| UC-COM-009 | admissions | admissions | Thread creation, reads and messages require current case relationship/program scope and stable applicant identity. | No runtime evidence; HTML and JSON thread interfaces intentionally differ in validation/read semantics. |
| UC-COM-001 | identity | identity | Applicant portal User maps through ApplicantAccount to stable ApplicantIdentity for own inbox delivery selection. | Deletion/retention behavior for polymorphic recipient rows not inspected. |
| UC-IMP-003 | admissions | admissions | Registrar consents applicant-bearing rows or staff commits applicant-only rows. | Review CreateAdmissionAttempt for final institution/cycle/window/duplicate and lifecycle invariants; not claimed verified here. |
| UC-IMP-004 | examination | examination | All-in-one commit creates direct-assessment assignment; Guidance continuation assigns mapped multi-session rows. | Exam Actions' final scope, uniqueness, and assignment policy are outside the fully reviewed ingestion boundary. |
| UC-IMP-004 | grading | grading | Score-only, combined, or consented multi-session rows contain recognized score values and have a grading context. | Full RecordScores invariants, correction/version rules, capability and institution scope require Assessment owner review. |
| UC-IMP-001 | setup | setup | Analysis, templates and staging compile cycle intake policy and active aptitude catalog. | Policy changes between analysis and stage and catalog-version pinning are not specified or tested. |
| UC-IMP-001 | omr | omr | Hub links to specialized OMR answer-sheet bundle authoring when capability allows. | Destination OMR bundle lifecycle is separately authorized and was not traced in this ingestion audit. |
| UC-IMP-001 | documents | documents | Hub links to report-template authoring when actor can author a registered surface. | Destination document/report template lifecycle is separately authorized and was not traced here. |
| UC-IMP-001 | admission-support | support | Hub links to admission benchmark package authoring for authorized assessment-catalog capability. | Destination benchmark package workflow is separately authorized and was not traced here. |
| UC-XIA-001 | admissions/examination/scoring/consultation/setup | admissions, examination, grading, consultation, setup | Question needs canonical institutional or operational facts rather than separately approved text. | Structured source classes are not all backed by authorized live Queries; owning domain audits must verify their Query contracts. |
| UC-XIA-003 | xiam-knowledge | xiam-knowledge | Published approved FAQ/policy text is requested through grounding. | Applicant FAQ retrieval stays closed pending central inquiry policy and trusted institution-scoped retrieval scope. |
| UC-XIA-006 | owning domain Action/Query | Generic/external; explicit owner review | Assistant tool creates a proposal or executes an authorized read. | Action transaction, receipt, audit and replay semantics are specific to each domain and not guaranteed by proposal ledger alone. |
| UC-XIA-005 | privacy/provider operations | operations, xiam-knowledge | Minimized turn and authorized evidence are projected to configured provider. | Privacy-owner approval, provider behavior, approved tariffs/currency/FX and production spend enforcement remain unverified or unavailable. |
| UC-XIA-007 | setup governance | setup, support | Confirmation is gated by institution emergency stop and registered tool exposure. | Central applicant inquiry settings do not have an approved backend writer; local testing stop endpoint is not production authority. |
| UC-OPS-001 | admissions | admissions | Demo stage refresh seeds admission fixtures | Stage-specific seeder transaction and replay details were not all inspected. |
| UC-OPS-001 | examination | examination | Demo stage refresh seeds sessions, assignments or exam setup fixtures | Fixture seeding is not examination transition authority. |
| UC-OPS-001 | grading | grading | Demo stage refresh seeds conduct/grading fixtures | Fixture seeding is not score/OMR transition authority. |
| UC-OPS-001 | consultation | consultation | Demo stage refresh seeds consultation fixture | Exact side effects of stage-specific seeder not fully reviewed. |
| UC-OPS-001 | enrollment-reports | enrollment-reports | Demo stage refresh seeds program/enrollment or report fixtures | Fixture seeding remains synthetic and not domain transition authority. |
| UC-OPS-002 | examination | examination | Timeline warp changes demo exam session timestamps/status | Demo time warp must not be presented as a real examination transition. |
| UC-OPS-002 | communications | communications | A warped session becomes eligible for a scheduled reminder window | Warp emits no reminder; producer/delivery evidence is outside operations ownership. |
| UC-OPS-013 | communications | communications | Prepared fixture is later processed by scheduled reminder producer | Preparation is not delivery proof. |
| UC-OPS-012 | identity | identity | Permission/role helper catalog drift needs reconciliation | GF-21 CapabilityAuthorizer remains final decision authority. |

## Uninspected and blocked interfaces

| Route ID | Method / URI | Domain | Classification | Reason |
|---|---|---|---|---|
| R0054 | GET/HEAD `/consultation` | consultation | blocked | Dashboard adapter/query source reviewed but accepted-attempt search and queue/session reads show no institution/cycle predicates; scope isolation requires owner review, while projection privacy is also unverified. |
| R0056 | POST `/consultation/applicants/{attempt}/online/start` | consultation | blocked | Start adapter/action reviewed; real media readiness, provider, UI, and end-to-end behavior are not verified and handoff records blockers. |
| R0058 | GET/HEAD `/consultation/encounters/{encounter}` | consultation | blocked | Encounter adapter source reviewed; handoff records authenticated GET failure and media deployment blockers. |
| R0059 | POST `/consultation/encounters/{encounter}/close` | consultation | blocked | Close adapter source reviewed; actual control-service acknowledgment is not evidenced. |
| R0060 | POST `/consultation/encounters/{encounter}/token` | consultation | blocked | Token adapter source reviewed; signing configuration and real service use are blocked/unverified. |
| R0061 | POST `/consultation/internal/jitsi/admission` | consultation | blocked | Admission callback adapter source reviewed; live authenticated Prosody callback not exercised. |
| R0062 | POST `/consultation/internal/jitsi/presence` | consultation | blocked | Presence callback adapter source reviewed; live media service callback not exercised. |
| R0066 | POST `/consultation/sessions/auto-distribute/commit` | consultation | unverified | Commit adapter and stale-plan response reviewed; scheduling commit internals not exhaustively inspected. |
| R0067 | POST `/consultation/sessions/auto-distribute/preview` | consultation | unverified | Preview adapter is read-only by contract; full planner algorithm not inspected. |
| R0086 | POST `/consultation/{attempt}/follow-up` | consultation | blocked | OpenProgramFollowUp adapter/action source reviewed, but source requires result released while approved IMPLEMENTATION-CONTRACT.md:299-304 requires current result readiness; owner reconciliation needed. |
| R0508 | POST `/staff/programs/{program:code}/applicants/{attempt}/threads` | consultation | unverified | Internal thread route adapter inspected but full thread service policy and assertions not exhaustively audited. |
| R0055 | GET/HEAD `/consultation/applicants/{attempt}` | support | unverified | Page role/scope/projection entry branches inspected, but ProgramHeadApplicantQueries protected-record relationship and case-thread write policy are not fully inspected. |
| R0057 | GET/HEAD `/consultation/applicants/{attempt}/support` | support | unverified | Fresh Guidance capability/scope guard is source-reviewed; ConsultationAdmissionSupportQuery final projection branches are not. |
| R0316 | POST `/setup/notifications/controls` | communications | blocked | Handler validates and writes global communication switches, but current owning contract defines the hub as read-only and policy domain-owned; legacy master-controls write is a contract conflict. |
| R0518 | GET/HEAD `/truss` | operations | unverified | Route metadata reports package Authorize middleware; package handler/config/final authorization semantics not inspected. |
| R0519 | GET/HEAD `/truss/api/schema` | operations | unverified | Route metadata reports package Authorize middleware; schema handler/config/data exposure not inspected. |
| R0520 | GET/HEAD `/truss/assets/{file}` | operations | unverified | Route metadata reports package Authorize middleware; asset handler/path/content behavior not inspected. |
| R0521 | GET/HEAD `/truss/theme.css` | operations | unverified | Route metadata reports package Authorize middleware; theme handler/config not inspected. |
| R0526 | GET/HEAD `/up` | operations | unverified | Captured framework route identity and Compose healthcheck use inspected; framework health-check implementation was not. |

## Linked evidence

- [Protocol and labels](AUDIT-PROTOCOL.md)
- [Route snapshot](route-snapshot.json) and [observed route drift](route-drift-check.json)
- [Machine-readable register](coverage-register.json)
- [Activity diagrams](ACTIVITY-DIAGRAMS.md)
- [Runtime observations and limits](RUNTIME-OBSERVATIONS.md)
- [Audit entry point and manual adoption](README.md)

No parity, production-readiness, live-provider, physical-device or stakeholder-acceptance pass is implied.
