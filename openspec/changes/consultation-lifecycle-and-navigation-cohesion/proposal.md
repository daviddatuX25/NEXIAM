# Proposal: Consultation Lifecycle & Navigation Cohesion

## Why

NEXIAM follows a 7-stage operational lifecycle across Admissions, Examination, Result Preparation, Consultation & Counselling, and Post-Admission Enrollment Eligibility. However, the current implementation exhibits architectural fragmentation:
1. `StaffNavigationBuilder.php` silently hides the `/consultation` entry for all staff because `canSeeAssessment()` lacks a `/consultation` case, evaluating to `false`.
2. Legacy conflation between result release and consultation summary left `ReleaseController.php` hosting both Result Printing/Release and the Consultation Hub / Decision recording, violating single-responsibility and domain boundaries.
3. Stage 6 (Consultation & Counselling) and Stage 5 (Result Preparation) are tangled in presentation, with Stage 7 (Enrollment Eligibility) incorrectly filed under Admissions on the sidebar.
4. The handoff between Consultation Session scheduling (6a) and the 1-on-1 Advisory workspace (6b) lacks direct linking on session rosters.

## What Changes

- **Server-Authored Navigation Realignment (`StaffNavigationBuilder.php`)**:
  - Add a dedicated **Consultation & Counselling** sidebar section with two distinct, capability-gated leaves:
    - **Daily Queue** (`/consultation`) gated by `guidance.consultation.decide`
    - **Session Scheduling** (`/consultation/sessions`) gated by `guidance.consultation.plan`
  - Group Assessment into **Exam Monitoring** (`/exams/monitoring`), **Scoring** (`/grading`), and **Result Documents & Printing** (`/release`).
  - Move **Enrollment Eligibility** (`/registrar/enrollment-eligibility`) out of Admissions and into a dedicated **Registrar & Handoff** section.
- **Controller Decoupling**:
  - Introduce `App\Http\Controllers\Consultation\ConsultationDashboardController` to own `/consultation`.
  - Introduce `App\Http\Controllers\Consultation\ConsultationDecisionController` to own `/consultation/{attempt}/decision`.
  - Retain `ReleaseController` strictly for `ResultDocument` preparation, batch printing, and `ResultRelease`.
- **Frontend Alignment**:
  - Move `Release/Consultation.svelte` to `Consultation/Dashboard.svelte` and align page titles and breadcrumbs to "Consultation & Counselling".
  - Add an **"Open Advisory Workspace"** action button to each applicant row in `ConsultationSessionShow.svelte` linking to `/consultation/applicants/{attempt}`.
  - Connect the Advisory workspace back to either the Daily Queue or the Session Roster cleanly.
- **Banned Term Enforcement**:
  - Ensure zero occurrences of the prohibited term ("triage") across all user-facing, internal, and documentation artifacts.

## Capabilities

### New Capabilities
- `consultation-lifecycle-navigation`: Clean 7-stage lifecycle alignment, capability-gated navigation leaves, decoupled consultation controllers, and direct session-to-advisory roster transitions.

### Modified Capabilities
None.
