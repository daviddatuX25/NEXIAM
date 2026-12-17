# Consumer Inventory: Admission Clearance Boundary & Workflow Cohesion

This inventory establishes the comprehensive map of all application interfaces, controllers, queries, background services, notifications, tools, and fixtures affected by the retirement of legacy enrollment stamps (`enrolling`, `enrolled`, `reverse_enrolling`, `reverse_enrolled`) and the introduction of attributable **Admission Clearance** (`AdmissionClearanceReceipt`) and physical **Enrollment Sheet Issue** (`EnrollmentSheetHandoffReceipt`).

This document maps all 10 areas defined in design §6 and required by task 1.5, establishing exact file paths, current behavior, required migrations, and exclusion rules.

---

## Global Invariant & Exclusion Rules

### Global Exclusion Rules (Do Not Search/Replace)
The following occurrences of "enroll" / "enrolled" / "enrollment" are strictly outside this domain cutover and MUST NOT be touched:
1. **Staff MFA Enrollment**: Two-factor authentication onboarding (`ConfirmStaffTwoFactorEnrollment`, `BeginStaffTwoFactorReEnrollment`, `StaffMfaPolicy`).
2. **Prior Educational History**: Demographic intake field `last_school_enrolled` across forms, DTOs, migrations, models (`AdmissionAttempt`, `AdmissionIntakeData`, `PhilippineAddressSelector`, FormRequests).
3. **Archived Institutional Reference Documents**: Pre-existing regulatory charters, scanned institutional policies, and static historical audit event logs recording past actions under legacy event types.
4. **Historical Event Wording in System Audit Log**: Historical immutable database records in `audit_events` referencing past operations.

### Core Authorization & Capability Grounding
- Authority model: Decision authority rests solely with **GF-21 CapabilityAuthorizer** and capability checks (`authorizer->decideFresh(...)` / `authorizer->allows(...)`). Role strings are never authorization barriers.
- New GF-21 Capability Keys:
  - `registrar.admission.clearance.confirm`: Confirms attributable admission clearance receipt.
  - `registrar.admission.clearance.reopen`: Revokes active clearance with explicit reason to allow prerequisite correction.
  - `registrar.enrollment_sheet.issue`: Records physical handoff of the institutional enrollment sheet.
  - `registrar.documents.verify`: Inspects, verifies, or flags deficiencies on attempt requirement checklist items.
  - `registrar.follow_up.verify_paper`: Records verified paper decision sheet for academic follow-up with specimen provenance.

---

## Area 1: Registrar Application Detail & Checker

### Exact Target File Paths
- `system/app/Http/Controllers/Registrar/EnrollmentEligibilityController.php`
- `system/app/Http/Controllers/Admission/AdmissionReviewController.php`
- `system/app/Consultation/Queries/EnrollmentEligibilityQuery.php`
- `system/app/Admission/Queries/ShowAdmissionAttemptQuery.php`
- `system/app/Http/Requests/Registrar/ConfirmAdmissionClearanceRequest.php` (new)
- `system/app/Http/Requests/Registrar/ReopenAdmissionClearanceRequest.php` (new)
- `system/app/Http/Requests/Registrar/RecordEnrollmentSheetIssueRequest.php` (new)
- `system/app/Http/Requests/Registrar/VerifyPaperFollowUpRequest.php` (new)
- `system/resources/js/Pages/Registrar/EnrollmentEligibility.svelte`
- `system/resources/js/Pages/Admission/Show.svelte`

### Current Behavior
- `EnrollmentEligibilityController` renders `Registrar/EnrollmentEligibility.svelte`, exposing a status search and an eligibility fact card.
- `EnrollmentEligibilityQuery::cardFor()` calculates status booleans (`accepted`, `grading_finalized`, `result_released`, `advised`), checks open follow-ups, and computes `may_start_enrolling` and `may_finalize_enrolled` based on active stamps (`EnrollmentStamp::STAMP_ENROLLING`).
- Writing is delegated to `EnrollmentStampController` invoking `StampAttemptEnrolling`, `StampAttemptEnrolled`, and `ReverseEnrollmentStamp`.
- `AdmissionReviewController` and `Admission/Show.svelte` surface attempt details with action states for accepting, dismissing, and amending, but show legacy status badges without unified physical checklist integration.

### Required Migration
- **Replace Read Models**: Refactor `EnrollmentEligibilityQuery` (or replace with `AdmissionClearanceQuery` / `AdmissionClearanceReadiness`) to project:
  - `readiness`: `ready` | `not_ready` with specific named missing prerequisites (accepted status, exam finalized, result issued per policy, advised decision, mandatory verified checklist items, acknowledged program selection, and resolved targeted follow-ups).
  - `clearance`: `unconfirmed` | `confirmed` | `revoked` projected from `AdmissionClearanceReceipt`.
  - `sheet_handoff`: `not_recorded` | `recorded` projected from `EnrollmentSheetHandoffReceipt`.
  - `legacy_history`: Separately labeled read-only legacy stamp facts (`Legacy external-enrollment record`).
- **Retire Stamp Controls**: Completely remove buttons, dialogs, and routes for `stampEnrolling`, `stampEnrolled`, and `reverse`.
- **Add Clearance Controls**: Implement dialogs and endpoints for:
  - `Confirm admission clearance`: Pins attempt, program, prerequisite snapshot, and actor under attempt-root lock.
  - `Reopen admission clearance`: Appends reasoned revocation, preserving audit trail and handoff history.
  - `Record enrollment-sheet issue`: Attaches paper reference and issuing timestamp to confirmed clearance.
  - `Verify paper follow-up`: Gated behind specimen policy; records physical endorsement.
- **UI Update**: `Registrar/EnrollmentEligibility.svelte` and `Admission/Show.svelte` mimic legacy desk workflow with responsive desktop split panel / mobile stacked view, showing unified document checklist status and explicit clearance/handoff receipts.

### Exclusion Rules
- Do not remove the lookup search capability used by counter staff for walk-in applicants without smartphones.
- Do not expose counselor session clinical notes, raw psychological norm tables, or exam item stems to the Registrar.

---

## Area 2: Applicant Portal & Schedule

### Exact Target File Paths
- `system/app/Applicant/Support/ApplicantPortalProjection.php`
- `system/app/Http/Controllers/Applicant/ApplicantPortalController.php`
- `system/app/Http/Controllers/Applicant/ApplicantProgramChoiceController.php`
- `system/app/Http/Controllers/Applicant/ApplicantScheduleController.php`
- `system/app/Http/Controllers/Applicant/ApplicantConsultationController.php`
- `system/resources/js/Pages/Applicant/Portal.svelte`
- `system/resources/js/Pages/Applicant/ProgramChoice.svelte`
- `system/resources/js/Pages/Applicant/Schedule.svelte`
- `system/resources/js/Pages/Applicant/SchedulePipeline.svelte`
- `system/resources/js/Pages/Applicant/Consultation.svelte`

### Current Behavior
- `ApplicantPortalProjection` constructs stages 1–6: Stage 6 is hardcoded as `enrollingStage` and `enrolledStage`, displaying summary messages like "Registrar is processing your enrollment sheet" and "Enrolled — welcome to ISPSC".
- Stages are keyed on `AttemptProgramFacts::isEnrolling()` and `AttemptProgramFacts::isEnrolled()`.
- `ProgramChoice.svelte` disables program switching based on `AttemptProgramFacts::isEnrolling()`.
- Schedule controllers show CTAs for booking exam or consultation sessions even when no slots exist or after staff have already assigned sessions.

### Required Migration
- **Portal Stage Redefinition**:
  - Replace `enrollingStage` and `enrolledStage` with truthful admission stages:
    - Stage 5: **Advising & Program Choice** (Acknowledge advised default or select approved pool alternative).
    - Stage 6: **Admission Clearance & Enrollment Sheet**:
      - `upcoming`: Prerequisites outstanding (dossier documents, advising, or follow-ups).
      - `ready`: Ready for Registrar admission clearance. Missing checklist items explicitly listed.
      - `confirmed`: Admission clearance confirmed; instruct applicant to claim enrollment sheet at Registrar desk.
      - `sheet_issued`: Enrollment sheet handed off. Portal summary states: "Enrollment sheet issued. External university enrollment processing is conducted outside NEXIAM."
- **Program Choice Locking**: Choice lock is derived exclusively from active `AdmissionClearanceReceipt` confirmation or legacy history-only status, NOT from legacy stamp booleans.
- **CTA Fencing**: Schedule pages remove phantom "Book" buttons when sessions are full, ended, or when staff assignment is already active.

### Exclusion Rules
- Never promise matriculation, official SIS enrollment, subject load, or fee payment completion in portal UI copy.
- Keep applicant identity access key authentication intact.

---

## Area 3: Exam & Consultation Operations

### Exact Target File Paths
- `system/app/Consultation/Queries/ConsultationDashboardQuery.php`
- `system/app/Http/Controllers/Consultation/ConsultationDashboardController.php`
- `system/app/Http/Controllers/Consultation/ConsultationSessionController.php`
- `system/app/Consultation/Actions/AssignApplicantToConsultationSession.php`
- `system/app/Consultation/Actions/CancelConsultationAssignment.php`
- `system/app/Consultation/Actions/ReassignApplicantConsultationSession.php`
- `system/app/Consultation/Queries/ConsultationAdmissionSupportQuery.php`
- `system/app/Scheduling/AssignmentInvariant.php`
- `system/app/Examination/Actions/AssignApplicantToExamSession.php`
- `system/app/Http/Controllers/Release/ReleasePrintController.php`
- `system/resources/js/Pages/Consultation/Dashboard.svelte`

### Current Behavior
- `ConsultationDashboardQuery` aggregates daily queue statistics (scheduled today, pending advise, not yet scheduled, re-advising).
- Pre-clearance status filters do not explicitly account for post-confirmation freezes, relying on broad session assignment checks.
- Scheduling actions validate assignment invariants against admission acceptance, but lack awareness of confirmed clearance freezes.
- Batch printing in release controllers had namespace ambiguity (`ReleasePrintController` vs `ResultSheetBulk`).

### Required Migration
- **Clearance Freeze Guard**: Update `AssignmentInvariant` to enforce that applicants with confirmed admission clearance cannot have their exam or consultation sessions reassigned, cancelled, or newly booked. Confirmation freezes prerequisite evidence.
- **Dashboard Metric Truthfulness**:
  - `ConsultationDashboardQuery` isolates active advisees from admission-cleared applicants.
  - Re-advising queue specifically tracks applicants whose program choice was declined by Program Head or deferred, excluding any applicant whose clearance has already been confirmed.
- **Batch Print Repair**: Ensure print controllers strictly scope document generation to authorized staff and do not conflate document preview/printing with clearance or enrollment sheet handoff.

### Exclusion Rules
- Do not cancel already-conducted examination or consultation historical records.
- Guidance staff retain full access to consultation records, advising notes, and recommendations regardless of admission clearance status.

---

## Area 4: Program Head & Dean Governance

### Exact Target File Paths
- `system/app/ProgramHead/Queries/ProgramHeadCandidateListsQuery.php`
- `system/app/ProgramHead/Queries/ProgramHeadDashboardQuery.php`
- `system/app/Http/Controllers/ProgramHead/ProgramHeadController.php`
- `system/app/Http/Controllers/ProgramHead/ProgramHeadActionController.php`
- `system/app/ProgramHead/Support/ProtectedViewGuard.php`
- `system/resources/js/Pages/ProgramHead/Index.svelte`
- `system/resources/js/Pages/ProgramHead/ProgramShow.svelte`

### Current Behavior
- `ProgramHeadCandidateListsQuery` reads `EnrollmentStamp::STAMP_ENROLLING` and `EnrollmentStamp::STAMP_ENROLLED` to build candidate sub-lists: `enrolling` and `enrolled`.
- `ProgramHeadDashboardQuery` counts `enrolling` and `enrolled` attempts by querying `admission_attempt_enrollment_stamps` matching `provisional_program_id` and `final_program_id`.
- `ProgramHeadActionController::endorsePreEnrollmentList()` endorses candidates based on browser table counts rather than a server-verified manifest.

### Required Migration
- **Projection Realignment**:
  - Replace `enrolling` and `enrolled` lists in `ProgramHeadCandidateListsQuery` with a dedicated program-scoped **Admission Cleared** candidate list (`admission_cleared`) alongside `Potential`, `Upcoming`, and `Follow-up`.
  - Do not relabel historical final enrollment records as admission-cleared; keep legacy records in a distinct historical sub-panel.
- **Dashboard Counters**:
  - Update `ProgramHeadDashboardQuery` KPI metrics: replace `enrolling` / `enrolled` counters with `admission_cleared` (derived from active `AdmissionClearanceReceipt` matching the program) and distinct `legacy_enrolled` (historical only).
- **Server-Derived Endorsement**:
  - `endorsePreEnrollmentList` must resolve its target candidate manifest on the server using verified attempt IDs and cycle bounds, not client-supplied counts.
- **Dual Outcome Seam**:
  - In follow-up views, reflect both "Recorded digitally by PH/Dean" and "Paper decision verified by Registrar" through a single effective outcome projection.

### Exclusion Rules
- Program Heads and Deans see only their departmentally assigned programs; clearance verification creates no universal cross-program data grant.
- Confidential counselor counseling notes remain inaccessible to academic heads.

---

## Area 5: Quota & Reports

### Exact Target File Paths
- `system/app/Admission/Support/QuotaReservation.php`
- `system/app/Reports/Queries/CourseQuotaQualifiersDataQuery.php`
- `system/app/Reports/Surfaces/CourseQuotaQualifiersSurface.php`
- `system/app/Staff/Queries/StaffDashboardProjection.php`
- `system/app/Reports/Queries/ReportProjection.php`
- `system/app/Http/Controllers/Reports/ReportController.php`
- `system/resources/js/Pages/Reports/Index.svelte`

### Current Behavior
- `QuotaReservation::committedCount()` queries `EnrollmentStamp` where `stamp_type IN ('enrolling', 'enrolled')` to count committed slots against program quotas.
- `CourseQuotaQualifiersDataQuery` counts all `accepted` attempts as qualifiers against quota without distinguishing advised, reserved, cleared, or legacy-enrolled applicants.
- `StaffDashboardProjection` reports pipeline metrics (`in_pipeline`, `completed`) where `completed` is equated to accepted status.
- `ReportProjection` provides pipeline distribution across `pending`, `needs_correction`, `accepted`, `dismissed`, `archived`.

### Required Migration
- **Quota Commitment Deduplication**:
  - Refactor `QuotaReservation`: replace `EnrollmentStamp` queries with deduplicated count of:
    1. Active non-terminal selections (`ProgramSelection::STATUS_ACTIVE`).
    2. Active `AdmissionClearanceReceipt` records pinned to the program.
    3. Retained latest-effective legacy stamped attempts (historical commitments counted once per attempt, respecting reversals).
  - Clearance confirmation does NOT create a secondary duplicate reservation; it reuses and pins the applicant's held selection slot.
- **Reporting Metrics Differentiation**:
  - `CourseQuotaQualifiersDataQuery` and CSV exports must distinguish:
    - Total Accepted
    - Program Reserved (acknowledged choice)
    - Admission Cleared (confirmed clearance receipt)
    - Enrollment Sheet Issued
    - Legacy Enrolled (historical baseline)
  - Prevent double-counting of applicants who hold both a legacy record and current selection.
- **Executive Telemetry**:
  - `StaffDashboardProjection` and `ReportProjection` must label metrics truthfully: "Admission Cleared" instead of "Matriculated" or "Enrolled".

### Exclusion Rules
- Do not automatically release held quotas upon admission clearance or sheet handoff; external enrollment status is unobservable by NEXIAM.
- Do not alter historical quota snapshots from closed academic cycles.

---

## Area 6: QR Lookup & Action Hub

### Exact Target File Paths
- `system/app/Admission/Queries/ApplicantActionMenuQuery.php`
- `system/app/Http/Controllers/Staff/ApplicantQrController.php`
- `system/app/Admission/Support/ApplicantQrCode.php`
- `system/resources/js/Pages/Staff/ApplicantScan.svelte`
- `system/resources/js/Components/kit/ApplicantScanModal.svelte`
- `system/resources/js/Components/consultation/ApplicantLookupDialog.svelte`

### Current Behavior
- `ApplicantQrController::scan()` and `resolve()` verify cryptographic QR token or reference code.
- `ApplicantActionMenuQuery::for()` builds navigation destinations:
  - `application_facts` -> `admissions.show`
  - `enrollment_eligibility` -> `registrar.enrollment-eligibility.show` (with label "Check enrollment eligibility")
  - `admission_support` -> `admission-support.show`
  - `consultation_dashboard` -> `consultation.index`
- Scanning currently provides links directly into the legacy stamp workflow.

### Required Migration
- **Destination Relabeling & Routing**:
  - Update `ApplicantActionMenuQuery`:
    - Relabel `enrollment_eligibility` destination to **"Admission clearance & document verification"** pointing to `/registrar/enrollment-eligibility/{attempt}`.
    - Add explicit clearance status metadata to the resolved payload so staff immediately see whether clearance is required, ready, confirmed, or revoked.
- **Action Invariant**:
  - Scanning a QR code NEVER automatically commits clearance or confirms document verification. Scan is strictly an attributable navigation and lookup resolver.
- **No-Destination Scoping**:
  - If the scanning staff member has no permitted action for the candidate's current cycle, program, or status, the hub returns a safe generic message (`no_destination`) without leaking applicant PII.

### Exclusion Rules
- The applicant QR token structure (`ApplicantQrCode`) remains a permanent, non-expiring HMAC locator; do not alter token generation format.

---

## Area 7: Notifications & Messaging

### Exact Target File Paths
- `system/app/Admission/Support/RecordThreadService.php`
- `system/app/Admission/Support/ApplicantOfficeInquiryAccess.php`
- `system/app/Admission/Actions/OpenApplicantSupportConversation.php`
- `system/app/Admission/Actions/SendAdmissionSupportMessage.php`
- `system/app/Notifications/NotificationBusinessValidity.php`
- `system/app/Notifications/Services/NoticeDocumentAttachmentCompiler.php`
- `system/app/Http/Controllers/Admission/CaseConversationController.php`

### Current Behavior
- `RecordThreadService`, `OpenApplicantSupportConversation`, and `CaseConversationController` contain hardcoded guard:
  - `if (AttemptProgramFacts::isEnrolled($attempt)) { throw new RuntimeException('Applicant support messaging ends once the applicant is enrolled.'); }`
- `ApplicantOfficeInquiryAccess` blocks inquiries if `AttemptProgramFacts::isEnrolled()`.
- Notification templates refer to enrollment completion.

### Required Migration
- **Decouple Messaging Cutoff**:
  - Do not blindly replace `isEnrolled` with `isCleared`.
  - Confirmed admission clearance does NOT instantly terminate applicant support messaging. Applicants may need to ask clarification questions about document handoff or next steps.
  - Messaging access is governed by thread resolution, window closure, or explicit cycle-end policy, not a premature clearance lockout.
- **Retire Enrolled Claims**:
  - Audit all notification templates and `NotificationBusinessValidity` to remove claims that the student is "Enrolled at ISPSC".
  - Replace with "Admission Clearance Confirmed" and "Enrollment Sheet Issued".
  - If a clearance is revoked via `ReopenAdmissionClearance`, invalidate queued delivery jobs matching that attempt and revision.

### Exclusion Rules
- Case conversation privacy rules remain intact: applicant identities can never view internal staff-to-staff threads.

---

## Area 8: AI & Xiam Assistant

### Exact Target File Paths
- `system/app/Application/Capabilities/CapabilityDefinitions.php`
- `system/app/Application/Capabilities/Handlers/Registrar/RegistrarEnrollmentStampEnrollingHandler.php`
- `system/app/Application/Capabilities/Handlers/Registrar/RegistrarEnrollmentStampEnrolledHandler.php`
- `system/app/Application/Capabilities/Handlers/Registrar/RegistrarEnrollmentReverseStampHandler.php`
- `system/app/Ai/Proposals/ProposalSafetyPolicy.php`
- `system/app/Ai/Gateway/AssistantToolCatalog.php`
- `system/app/Ai/Adapters/LaravelAi/AssistantToolBridge.php`
- `system/app/Ai/Proposals/ProposalService.php`
- `system/app/Ai/Orchestration/ProcessXiamRun.php`

### Current Behavior
- `CapabilityDefinitions` registers:
  - `registrar.enrollment.stamp_enrolling@1` (T2 propose)
  - `registrar.enrollment.stamp_enrolled@1` (T3 propose with phrase 'ENROLL APPLICANT')
  - `registrar.enrollment.reverse_stamp@1` (T3 propose)
- `ProposalSafetyPolicy` configures execution safety tiers and required confirmation phrases for these capabilities.
- `AssistantToolCatalog` exposes these capabilities to Xiam assistant runs for staff actors.

### Required Migration
- **Retire Capability Definitions**:
  - Remove `registrar.enrollment.stamp_enrolling@1`, `registrar.enrollment.stamp_enrolled@1`, and `registrar.enrollment.reverse_stamp@1` from `CapabilityDefinitions`.
  - Remove associated handlers (`RegistrarEnrollmentStampEnrollingHandler`, etc.).
- **Proposal Safety Policy Invalidation**:
  - Remove stamp entries from `ProposalSafetyPolicy::REQUIREMENTS`.
  - Proactively invalidate any existing pending `XiamProposal` rows referencing these retired capabilities with failure reason `capability_retired`.
- **Zero AI Mutation for Admission Clearance**:
  - Per founder decision and GF-21 contracts, **Admission Clearance, Revocation, and Paper Follow-up Verification are HUMAN-ONLY operations**.
  - NO new AI proposal tools shall be registered for `ConfirmAdmissionClearance`, `RevokeAdmissionClearance`, or `RecordPaperFollowUpVerification`.
  - Assistant tools for this domain are strictly read-only informational queries projecting safe clearance status.

### Exclusion Rules
- Existing historical execution receipts in `xiam_proposals` and `xiam_run_events` must remain intact and readable for audit verification.

---

## Area 9: Walkthroughs, Seeds & Tests

### Exact Target File Paths
- `system/database/seeders/DatabaseSeeder.php`
- `system/database/seeders/AdmissionSupportDemoSeeder.php`
- `system/database/seeders/PublicIntakeDemoSeeder.php`
- `system/app/Testing/Seeders/Stages/SeedEnrollmentStage.php`
- `system/tests/Support/E2Helpers.php`
- `system/tests/Feature/Admission/AdmissionSupportWorkflowTest.php`
- `system/tests/Feature/Admission/CaseThreadAuthorizationTest.php`
- `system/tests/Feature/Admission/ProgramSelectionTest.php`
- `system/resources/js/lib/walkthrough/types.ts`
- `system/resources/js/lib/walkthrough/tours/enrollment-eligibility.ts`
- `system/resources/js/Components/kit/Walkthrough/XiamNpcDialog.svelte`

### Current Behavior
- `AdmissionSupportDemoSeeder` executes `StampAttemptEnrolling` and `StampAttemptEnrolled` to seed demo applicants (Santos, Cruz, Reyes).
- `SeedEnrollmentStage` creates synthetic enrolled applicants with dummy paper references and hashes.
- Test helpers in `E2Helpers.php` and tests in `AdmissionSupportWorkflowTest.php` assert on `EnrollmentStamp` creation, type transitions, and reversal mechanics.
- `enrollment-eligibility.ts` guides staff through stamping applicants as enrolling and enrolled.

### Required Migration
- **Seed Data Cutover**:
  - Refactor `AdmissionSupportDemoSeeder` and `SeedEnrollmentStage` to seed:
    1. Applicants with incomplete requirement checklists (`not_ready`).
    2. Applicants ready for clearance with complete verified documents (`ready`).
    3. Applicants with confirmed `AdmissionClearanceReceipt` and issued `EnrollmentSheetHandoffReceipt`.
    4. Applicants with revoked clearance for audit demonstration.
    5. Intact legacy historical cases to demonstrate legacy reconciliation.
- **Walkthrough Tour Update**:
  - Update `enrollment-eligibility.ts`: Step through verifying checklist items, checking prerequisites, confirming admission clearance, and recording enrollment sheet handoff. Replace "Stamp Enrolled" with "Confirm Clearance".
- **Test Suite Modernization**:
  - Update tests to assert against `AdmissionClearanceReceipt`, `EnrollmentSheetHandoffReceipt`, attempt requirement checklists, and quota reservation retention rather than retired stamp models.

### Exclusion Rules
- Do not fabricate simulated handwritten signatures, physical stamps, or institutional seals in seed data.

---

## Area 10: Legacy Stamp Retirement

### Exact Target File Paths
- `system/app/Admission/Actions/StampAttemptEnrolling.php`
- `system/app/Admission/Actions/StampAttemptEnrolled.php`
- `system/app/Admission/Actions/ReverseEnrollmentStamp.php`
- `system/app/Admission/Support/EnrollmentStampingEvaluator.php`
- `system/app/Admission/Support/AttemptProgramFacts.php`
- `system/app/Admission/Support/SelectionGuard.php`
- `system/app/Http/Controllers/Registrar/EnrollmentStampController.php`
- `system/app/Models/Admission/EnrollmentStamp.php`
- `system/routes/web.php`

### Current Behavior
- `StampAttemptEnrolling` creates `EnrollmentStamp` of type `enrolling` and sets provisional program.
- `StampAttemptEnrolled` transitions `enrolling` to `enrolled`, verifies string paper reference/hash, releases provisional quota, commits final program quota (even if different or exceeding configured slots), and marks `ProgramSelection` as `paper_finalized`.
- `ReverseEnrollmentStamp` creates append-only `reverse_enrolled` or `reverse_enrolling` stamps and restores `ProgramSelection` to `active`.
- `EnrollmentStampController` exposes HTTP POST routes `/registrar/enrollment-eligibility/{attempt}/enrolling`, `enrolled`, and `reverse`.
- `AttemptProgramFacts` exposes `isEnrolling()` and `isEnrolled()`.

### Required Migration
- **Clean Action Retirement**:
  - Mark `StampAttemptEnrolling`, `StampAttemptEnrolled`, `ReverseEnrollmentStamp`, and `EnrollmentStampingEvaluator` as retired legacy services.
  - Remove corresponding write routes from `system/routes/web.php`.
  - DO NOT provide legacy shims or hidden bridges that translate old stamp calls into new clearance receipts.
- **Model & Database Table Preservation**:
  - Keep `EnrollmentStamp` model and `admission_attempt_enrollment_stamps` table strictly **READ-ONLY**.
  - All existing rows remain immutable historical evidence.
- **Selection & Attempt Fact Decoupling**:
  - Remove `AttemptProgramFacts::isEnrolling()` and `AttemptProgramFacts::isEnrolled()` as active write guards.
  - Implement `AttemptProgramFacts::clearanceReceipt()` and `AttemptProgramFacts::isClearanceConfirmed()`.
  - Update `SelectionGuard`: prevent ordinary selection changes if an active confirmed clearance exists (must be revoked first) or if the attempt is flagged as `Legacy history-only`.
- **Historical Classification**:
  - Stamped attempts default to `Legacy history-only`. Any transition to modern admission work requires an explicit, audited operational disposition manifest.

### Exclusion Rules
- NEVER drop the `admission_attempt_enrollment_stamps` table.
- NEVER run destructive updates or deletions against existing historical stamp records.
- Preserved historical stamps are displayed as `Legacy external-enrollment record` in UI audit views.

---

## Consumer Crosswalk Matrix

| Area # | Consumer Domain | Primary Files | Current Mechanism | Target Modern Mechanism | Hard Exclusions |
|---|---|---|---|---|---|
| **Area 1** | Registrar Detail & Checker | `EnrollmentEligibilityController`, `EnrollmentEligibilityQuery`, `EnrollmentEligibility.svelte` | `may_start_enrolling` / `may_finalize_enrolled` via `EnrollmentStamp` | `readiness` vector + `AdmissionClearanceReceipt` + `EnrollmentSheetHandoffReceipt` | No raw exam sheets or counselor private notes to Registrar |
| **Area 2** | Applicant Portal & Schedule | `ApplicantPortalProjection`, `Portal.svelte`, `ApplicantScheduleController` | Stages 5 & 6 show "Enrolling" / "Enrolled" | Stage 6: "Admission Clearance & Enrollment Sheet" with checklist transparency | No matriculation or SIS enrollment claims |
| **Area 3** | Exam & Consultation Ops | `ConsultationDashboardQuery`, `ConsultationSessionController`, `AssignmentInvariant` | Loose pre-clearance checks; no post-clearance freeze | Invariant blocks reassignment/rescheduling if clearance confirmed | No cancellation of conducted history |
| **Area 4** | PH & Dean Governance | `ProgramHeadCandidateListsQuery`, `ProgramHeadDashboardQuery`, `ProgramShow.svelte` | Lists and KPIs for `enrolling` / `enrolled` stamps | List & KPIs for `admission_cleared` + dual digital/paper follow-up outcome | PH/Dean scope limited to assigned programs |
| **Area 5** | Quota & Reports | `QuotaReservation`, `CourseQuotaQualifiersDataQuery`, `StaffDashboardProjection` | `EnrollmentStamp` slot counting; accepted = qualifiers | Deduplicated reservation (Selection + Clearance + Legacy); separate reporting metrics | No quota release at clearance or sheet handoff |
| **Area 6** | QR & Action Hub | `ApplicantActionMenuQuery`, `ApplicantQrController`, `ApplicantScan.svelte` | Links to enrollment eligibility stamp routes | Links to "Admission clearance & document verification"; scan never mutates | Permanent QR HMAC format unchanged |
| **Area 7** | Notifications & Messaging | `RecordThreadService`, `ApplicantOfficeInquiryAccess`, notice templates | Messaging blocked if `isEnrolled` | Support open until explicit thread/cycle closure; notices state "Clearance Confirmed" | Internal staff threads never revealed to applicants |
| **Area 8** | AI & Xiam Assistant | `CapabilityDefinitions`, `ProposalSafetyPolicy`, `AssistantToolCatalog` | Propose tools for `stamp_enrolling`, `stamp_enrolled`, `reverse_stamp` | Capabilities retired; pending proposals invalidated; clearance is HUMAN-ONLY | Historical execution receipts kept readable |
| **Area 9** | Walkthroughs, Seeds & Tests | `DatabaseSeeder`, `AdmissionSupportDemoSeeder`, `enrollment-eligibility.ts` | Seeds & walkthroughs run stamp Actions | Seeds create checklist states, clearance receipts, and legacy history | No simulated handwritten signatures or seals |
| **Area 10** | Legacy Stamp Retirement | `StampAttemptEnrolling`, `StampAttemptEnrolled`, `ReverseEnrollmentStamp`, `web.php` | Active write routes and mutating stamp Actions | Write routes removed; actions retired; tables read-only legacy evidence | Table never dropped; old rows never deleted |
