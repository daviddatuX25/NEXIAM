## ADDED Requirements

### Requirement: Per-intake exam scheduling acceptance policy
The system SHALL store `exam_scheduling_requires_acceptance` (boolean, default `true`) and `version` (integer >= 1) on each `ApplicationWindow`. When `exam_scheduling_requires_acceptance` is `true` (default or when window provenance is missing or mismatched), Registrar acceptance (`STATUS_ACCEPTED`) SHALL remain required for exam scheduling and examination sitting. Only when the attempt's recorded `ApplicationWindow` in the same cycle explicitly sets `exam_scheduling_requires_acceptance` to `false` MAY a valid submitted `pending` applicant enter Exam Scheduling and complete the examination lifecycle.

#### Scenario: Fail-closed default and GF-21 setup concurrency control
- **WHEN** an `ApplicationWindow` is created or belongs to a historical attempt without `application_window_id`
- **THEN** `exam_scheduling_requires_acceptance` defaults to `true` and pending attempts remain blocked (`pending_acceptance`)
- **AND** only an actor authorized by `CapabilityAuthorizer` (`setup.institution.manage` or `setup.cycles.manage`) scoped to the cycle's institution MAY change the flag, supplying the exact `window_id` and current `expected_window_version` / `expected_version` inside the exam planning mutex (`AcademicCycle -> ApplicationWindow`), incrementing `version` and producing `setup.window_exam_scheduling_policy_updated`

#### Scenario: Pending applicant reserves draft slot with tentative details withheld, then downloads Form 1b PDF on publish
- **GIVEN** an attempt's recorded `ApplicationWindow` has `exam_scheduling_requires_acceptance = false` and `status = pending`
- **WHEN** the applicant reserves an `open_for_reservation` draft session
- **THEN** `ReserveExamSlot` creates the active `ExamAssignment` (`authorized_without_acceptance = true`, `authorized_window_id = $window->id`) without modifying `accepted_at` or `status`
- **AND** before publication, `ApplicantScheduleController` and `Schedule.svelte` show tentative status with draft `date`, `start_time`, `scheduled_at`, `room`, and `venue` omitted (`null`) and reject Form 1b print requests
- **AND** once Guidance publishes the session, the applicant sees **review pending** alongside **schedule published**, downloads an authentic Form 1b PDF, checks in at Exam Monitoring, submits, and proceeds through Assessment binding and raw score entry

### Requirement: Exact-booking opt-in authorization and authoritative reversal
Each `ExamAssignment` SHALL record `authorized_without_acceptance` (boolean) and `authorized_window_id` (nullable FK/index) reflecting whether that exact sitting was authorized under an opted-in window policy at assignment creation/reactivation. All booking/assignment/setup paths (`ReserveExamSlot`, `ChangeApplicantExamSlot`, `AutoAssignEligibleAttempt`, `AssignApplicantToExamSession`, `BulkAssignApplicantsToExamSession`, `CommitCohortDistribution`, `ReassignApplicantExamSession`, `UpdateAcademicCycle`, `StoreApplicationWindow`, `UpdateApplicationWindow`) SHALL share `AssignmentPlanningMutex::DOMAIN_EXAM` and consistent lock order (`AcademicCycle -> ApplicationWindow -> ExamSession -> AdmissionAttempt`).

#### Scenario: Turning acceptance gate back On preserves pre-reversal opt-in sitting only for itself
- **GIVEN** a pending applicant holds an active `ExamAssignment` created with `authorized_without_acceptance = true` on their current window
- **WHEN** Setup flips `exam_scheduling_requires_acceptance` back to `true`
- **THEN** all new pending self-bookings, staff single/bulk/cohort/auto assignments, slot switches, accommodation replacements, walk-ins, and new direct-assessment cohorts are rejected
- **AND** the pre-reversal opted-in assignment remains valid solely for viewing, Form 1b permit, attendance/submission, and scoring on that exact sitting

#### Scenario: Reconsidered accepted applicant loses permit and sitting access under gate-On policy
- **GIVEN** an `accepted` applicant reserves a seat (`authorized_without_acceptance = false`) and is later moved back to `pending` via `ReconsiderAdmissionAttempt`
- **WHEN** the window has `exam_scheduling_requires_acceptance = true`
- **THEN** `canContinueExistingExamSitting($assignment)` returns `false`, withholding Form 1b permit and blocking attendance, QR check-in, offline sync, submission, and assessment binding/scoring

### Requirement: Atomic dismissal reconciliation and attendance write-boundary enforcement
`DismissAdmissionAttempt` SHALL execute attempt dismissal, future pre-conduct exam assignment cancellation (`ReconcileTerminalAttemptExamAssignments`), seat-allocation closure, and single notification dispatch (`admission.dismissed.v1` with `cancelled_exam_assignments_count`) atomically inside one `AssignmentPlanningMutex` transaction. `RecordExamAttendance`, `SessionQrCheckinAction`, `SyncOfflineAttendance`, `RecordExamSubmission`, and `RecordExamSubmissionBulk` SHALL enforce `$attempt->canContinueExistingExamSitting($assignment)` under row lock at the write boundary.

#### Scenario: Atomic rollback on cleanup error and write-boundary block on dismissed in-progress sitting
- **WHEN** exam seat reconciliation fails inside `DismissAdmissionAttempt`
- **THEN** the dismissal transaction rolls back completely without marking `dismissed` or sending notifications
- **AND** when an attempt is dismissed while an in-progress assignment exists, manual attendance, QR check-in, offline attendance sync, single submission, and bulk submission reject or exclude that dismissed attempt

### Requirement: Post-submission automatic assignment via transactional outbox and durable job
When a valid submitted application commits for an `ApplicationWindow` with `exam_scheduling_requires_acceptance = false`, `SubmitAdmissionAttempt` SHALL persist an `Operation` outbox intent (`type = scheduling.exam.post_submission_auto_assign`, `status = pending`) inside the submission transaction and dispatch `AutoAssignSubmittedAttemptJob` (`ShouldQueue`, `ShouldBeUnique`, `$tries = 3`, `$backoff = [5, 30, 60]`) after commit. If enqueue fails or processes exit before queueing, document-receipt replay and `RecoverPendingPostSubmitAutoAssigns` (`exams:recover-post-submit-auto-assign`) SHALL recover the pending intent without creating duplicate seats or rolling back submission.

#### Scenario: Durable outbox recovers after initial enqueue failure with no duplicate seat
- **WHEN** an applicant submits into an opted-in intake and the post-commit queue push throws before enqueueing `AutoAssignSubmittedAttemptJob`
- **THEN** submission commits with `status = pending` alongside the persisted `pending` `Operation` row, and subsequent recovery (`RecoverPendingPostSubmitAutoAssigns`) executes the job, assigns one draft seat, marks the `Operation` `succeeded`, and re-running recovery creates zero duplicate seats

### Requirement: Condensed ICAT print guidance
`MyApplication.svelte` and `Schedule.svelte` SHALL display concise single-line guidance aligned with Form 1a/1b lifecycle rules without changing PDF templates or claiming handwriting validates an unpublished/ineligible permit.

#### Scenario: Print hints respect publication and policy state
- **WHEN** a submitted applicant views `MyApplication.svelte` or `Schedule.svelte`
- **THEN** `MyApplication.svelte` advises printing now (filling schedule by hand later) or waiting for publication, and `Schedule.svelte` advises no reprint is needed once a current published schedule and eligible permit exist
