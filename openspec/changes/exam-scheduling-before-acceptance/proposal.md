## Why

The founder requested a per-intake policy switch allowing valid submitted applicants to enter Exam Scheduling (and complete their exam sitting if scheduled and published) without waiting for Registrar acceptance, alongside asynchronous document verification, automatic seat assignment where permitted, and condensed ICAT Form 1a/1b guidance.

## Status

Approved policy owner decisions (2026-11-18) on the `private-integration-worktree` baseline (matching live VPS `20261118-r3`):

1. **Decision 1 (Sit exam while pending):** Allow opted-in pending applicants to both schedule **and sit** the exam (amending scheduling, official Form 1b permit, examination notices, check-in/monitoring/accommodation, and assessment scoring together cleanly, while keeping Registrar acceptance, document review, Consultation, CMI, Release, and Enrollment Clearance gated on `STATUS_ACCEPTED`).
2. **Decision 2 (Reservation vs immediate confirmation):** Reuse existing draft seat reservation (`ReserveExamSlot`) and draft auto-distribution (`AutoAssignEligibleAttempt`), displaying `Seat reserved · schedule not yet published` until staff explicitly publish the session.
3. **Decision 3 (Policy reversal & terminal decisions):** Turning `acceptance required` back ON blocks **new** pending bookings, replacements, and auto-assignments while preserving existing bookings; authoritative dismissal/rejection cancels future draft/pre-attendance reservations via standard release/notice paths without erasing completed/attended/submitted records.
4. **Target Baseline & Execution Order:** `private-integration-worktree` -> OpenSpec/design -> Cut A (policy, projection, self-service & downstream gates) -> Cut B (post-submission automatic assignment) -> Cut C (condensed print guidance) -> Cut D (verification).

## Coordinated Owners & Superseded Rules

This single owning OpenSpec delta supersedes strict accepted-only scheduling and sitting gates **only** within the exact opted-in `ApplicationWindow` exception (or pre-existing active exam sitting created under that opt-in):

- **Legacy / Founding Trace:** `SCH-01–08`, `SCH-11–17` (`docs/legacy-reference/11-exam-scheduling-trace.md`), `GF-06`, `FR-010`, `FR-011`, `D-088` (preserved `booking_mode` and draft/publish split; bounded exception to `SCH-04` accepted-only gate).
- **ICAT Official Form (`icat-official-application-form-and-intake-alignment`):** Supersedes the strict `accepted` gate on Form 1b `permit_cut` ONLY when an opted-in pending applicant holds a current published exam assignment (`canContinueExistingExamSitting()` + published complete schedule). Unpublished draft reservations remain `NOT VALID` with blank room/date/time.
- **Examination Action Execution Receipts (`examination-action-execution-receipts`):** Supersedes the `accepted`-only limitation on new applicant `ReserveExamSlot` confirmations ONLY when the attempt's recorded `ApplicationWindow` opts out of pre-acceptance gating, preserving exact actor ownership, `booking_mode = open_for_reservation`, capacity, active-assignment uniqueness, and idempotent replay rules.
- **Applicant Home Detail (`applicant-home-detail-and-guided-page-exploration`):** Keeps existing Home card composition, desktop/mobile layout, and distinct portal states (**review pending**, **seat reserved · awaiting publication**, **schedule published**, **official permit available**).
- **GF-21 Capability & Scope:** Window policy mutation uses `CapabilityAuthorizer` with `setup.institution.manage` OR `setup.cycles.manage` (`RequireCycleSetup`) scoped to the cycle's `Institution` + optimistic concurrency check (`expected_version`) + `RecordAuditEvent`. Registrar acceptance, clearance, consultation, CMI, and results release retain their existing GF-21 gates unchanged.

## What Changes

- **Cut A — Intake Policy, Portal Projection & Exam Sitting Gates:**
  - Add `exam_scheduling_requires_acceptance` (boolean, default `true`) and `version` (unsigned integer, default `1`) to `application_windows`.
  - Expose the switch in **Setup → Academic Years → Edit** (`Setup/Cycles/Edit.svelte`) and `AcademicCycleController` / `ApplicationWindowController` (`StoreApplicationWindow`, `UpdateApplicationWindow`, `UpdateAcademicCycle`) with stale-write conflict detection and `setup.window_upserted` / `setup.window_exam_scheduling_policy_updated` audit events.
  - Introduce unified eligibility helpers on `AdmissionAttempt`:
    - `requiresAcceptanceForExamScheduling()`: resolves recorded `applicationWindow` scoped to matching `academic_cycle_id`; defaults `true` (fail-closed) when missing or mismatched.
    - `isExamEligible()`: true when `status === STATUS_ACCEPTED`, or when `status === STATUS_PENDING` and `!requiresAcceptanceForExamScheduling()` (new scheduling, waitlist, auto-assign, manual assign).
    - `canContinueExistingExamSitting()`: true when `isExamEligible()`, or when `status === STATUS_PENDING` and an active non-cancelled `ExamAssignment` exists for the same cycle/institution (preserving existing bookings on policy rollback).
  - Reconcile future draft/pre-conduct active exam assignments on `DismissAdmissionAttempt` (dismissal/rejection) and keep `ReconcileReconsideredAttempt` releasing automated reservations, retaining history, incrementing session version, auditing, and notifying once.
  - Align self-service (`ApplicantScheduleController`, `ReserveExamSlot`, `ApplicantPortalProjection`), staff scheduling (`CandidatePoolQuery`, `ExamSessionDetailQuery`, `SchedulingWaitlistQuery`, `SessionSearchSuggestionQuery`, `AccommodateApplicantExamSession`, `BulkAssignApplicantsToExamSession`, `AssignmentInvariant`), ICAT permit (`IcatApplicationFormContext`), and exam-day monitoring/assessment sitting (`MonitoringRosterQuery`, `BindAssessmentAdministration`, `IndividualScoringReadiness`, `AcceptAssessmentRawResults`, `ConvertAssessmentResults`, `CreateDirectAssessmentCohort`, `DirectAssessmentController`) with the unified policy while keeping **Consultation, CMI, Release Scheduling/Day, Enrollment Clearance, and Registrar Acceptance** strictly `STATUS_ACCEPTED`.
- **Cut B — Post-Submission Automatic Assignment:**
  - Trigger safe automated seat assignment (`AutoAssignEligibleAttempt`) after `SubmitAdmissionAttempt` commits when the recorded `ApplicationWindow` has `exam_scheduling_requires_acceptance === false`, using a system automation actor/origin (`auto_assigned`) inside a non-blocking post-commit step/job so worker/capacity failures never fail submission or touch `accepted_at`.
  - Ensure `AcceptAdmissionAttempt` / `AcceptAdmissionAttempts` retain existing bookings cleanly (`already_assigned`) without double allocation or duplicate schedule notices.
- **Cut C — Condensed ICAT Print Guidance:**
  - Condense duplicate guidance in `MyApplication.svelte`, `Schedule.svelte`, and `IcatApplicationFormDownloads.svelte` while preserving physical paper hand-in rules, retry/error states, and existing test accessibility.
- **Cut D — Acceptance Evidence:**
  - Expand PHPUnit/Pest and Vitest suites (including PostgreSQL contention, replay/stale-window conflict, dismissal reconciliation, Form 1b PDF lifecycle, and mobile/desktop UI states) and verify in isolated runtime.
