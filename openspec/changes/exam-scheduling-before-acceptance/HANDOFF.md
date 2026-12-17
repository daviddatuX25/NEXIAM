# Handoff — Exam Scheduling Before Acceptance (`exam-scheduling-before-acceptance`)

## 1. Baseline & Policy Decisions
- **Working Baseline:** `/home/user/.local/share/nexiam-onprem-cmi-20261113/progressive-cmi-release/private-integration-worktree` at commit `17804432337c209cc9119fd72ea01ff5fbc5f43d` with pre-existing uncommitted baseline changes preserved untouched (verified zero file overlap).
- **Locked Policy Decisions:**
  1. Pending applicants on an opted-in `ApplicationWindow` (`exam_scheduling_requires_acceptance = false`) may both schedule and sit the examination while independent Registrar review remains `pending`.
  2. Post-submission auto-assignment (`AutoAssignSubmittedAttemptJob`) reserves draft seats for Guidance to publish later (`PublishExamSession`).
  3. Turning `exam_scheduling_requires_acceptance` back ON blocks all new pending self-bookings, staff single/bulk/cohort/auto assignments, slot switches, walk-in accommodations, and new direct-assessment cohorts, while preserving pre-reversal opt-in bookings strictly for that sitting; `DismissAdmissionAttempt` atomically cancels future pre-conduct seats while preserving attended/submitted records.
  4. Consultation, CMI, Release, Enrollment Clearance, and accepted-qualifier institutional reports remain strictly `STATUS_ACCEPTED`.

## 2. Schema & Architecture Summary

### Migrations
- [`2026_11_18_000001_add_exam_scheduling_policy_to_application_windows_table.php`](system/database/migrations/2026_11_18_000001_add_exam_scheduling_policy_to_application_windows_table.php): adds `application_windows.exam_scheduling_requires_acceptance` (boolean, default `true`) and `application_windows.version` (unsigned integer, default `1`).
- [`2026_11_18_000002_add_opt_in_authorization_to_exam_assignments_table.php`](system/database/migrations/2026_11_18_000002_add_opt_in_authorization_to_exam_assignments_table.php): adds `exam_assignments.authorized_without_acceptance` (boolean, default `false`) and `exam_assignments.authorized_window_id` (nullable foreign key to `application_windows` with `nullOnDelete` on PostgreSQL; indexed unsigned bigint on SQLite to avoid trigger-blocked table rebuilds).

### Finding 1 — Exact-Booking Opt-In Binding
- `ExamAssignment::optInAuthorizationAttributes(AdmissionAttempt $attempt)` stamps `authorized_without_acceptance = true` and `authorized_window_id = $attempt->application_window_id` only when created/reactivated for a `STATUS_PENDING` attempt across all booking/assignment actions (`ReserveExamSlot`, `ChangeApplicantExamSlot`, `AutoAssignEligibleAttempt`, `AssignApplicantToExamSession`, `BulkAssignApplicantsToExamSession`, `CommitCohortDistribution`, `ReassignApplicantExamSession`, `AccommodateApplicantExamSession`, `CreateDirectAssessmentCohort`).
- `AdmissionAttempt::canContinueExistingExamSitting(?ExamAssignment $assignment = null)` and `scopeWhereExamSittingEligible` allow continuation only when `isExamEligible()` OR the exact active assignment matches `authorized_without_acceptance = true` and `authorized_window_id === $attempt->application_window_id` in the same cycle. Accepted applicants later moved back to `pending` via `ReconsiderAdmissionAttempt` under gate-ON lose schedule, permit, attendance, and scoring access immediately.
- Replacements and new direct-assessment paths (`AccommodateApplicantExamSession`, `ChangeApplicantExamSlot`, `ReassignApplicantExamSession`, `CreateDirectAssessmentCohort`, `DirectAssessmentController`, `MonitoringRosterQuery`, `ExamMonitoringAttendanceController::walkInCheck`) strictly require `isExamEligible()` / `whereExamEligible()`.

### Finding 2 — Authoritative Setup Reversal & Global DAG Lock Order
- Setup actions (`UpdateAcademicCycle`, `StoreApplicationWindow`, `UpdateApplicationWindow`), booking/assignment actions (`ReserveExamSlot` via `ReservationGuard` `$beforeSessionLock`, `ChangeApplicantExamSlot`, `AutoAssignEligibleAttempt`, `AssignApplicantToExamSession`, `BulkAssignApplicantsToExamSession`, `CommitCohortDistribution`, `ReassignApplicantExamSession`), and terminal reconciliation (`DismissAdmissionAttempt`, `ReconcileTerminalAttemptExamAssignments`) share `AssignmentPlanningMutex::run(DOMAIN_EXAM, $cycleId, ...)`.
- Row lock acquisition follows strict DAG order **`AcademicCycle -> ApplicationWindow -> ExamSession -> AdmissionAttempt -> ExamAssignment`** (fixed lock inversion in `UpdateApplicationWindow`, `ReserveExamSlot`, `ChangeApplicantExamSlot`, `AutoAssignEligibleAttempt`).
- Changing `exam_scheduling_requires_acceptance` on an existing window requires exact `window_id` and exact `expected_window_version` / `expected_version` (checked via `UpdateAcademicCycleRequest`, `StoreApplicationWindowRequest`, `AcademicCycleController::editCycle`, and `Setup/Cycles/Edit.svelte`).

### Finding 3 — Atomic Dismissal & Write-Boundary Attendance/Submission Checks
- `DismissAdmissionAttempt` runs `ReconcileTerminalAttemptExamAssignments::reconcileLocked(...)` inside the same `AssignmentPlanningMutex` transaction before commit, cancelling future pre-conduct draft/published assignments, closing active seat allocations, bumping session `version`, auditing `exam.terminal_assignment_reconciled`, and emitting a single `admission.dismissed.v1` notification carrying `cancelled_exam_assignments_count`. Cleanup failure rolls back the entire dismissal atomically.
- `RecordExamAttendance`, `SessionQrCheckinAction`, `SyncOfflineAttendance`, `RecordExamSubmission`, and `RecordExamSubmissionBulk` acquire ordered locks and enforce `$attempt->canContinueExistingExamSitting($assignment)` at the write boundary.

### Finding 4 — Recoverable Outbox Auto-Assign, Draft Withholding & Condensed Print Guidance
- Inside `SubmitAdmissionAttempt`'s database transaction, opted-in pending submissions (`!requiresAcceptanceForExamScheduling()`) atomically persist a transactional `App\Models\Foundation\Operation` outbox record (`type = scheduling.exam.post_submission_auto_assign`, `idempotency_key = exam.post_submit_auto_assign:{attemptId}`, `status = pending`); document-receipt replays also re-enqueue pending/failed intents.
- Post-commit dispatch runs `App\Scheduling\Jobs\AutoAssignSubmittedAttemptJob` (`ShouldQueue`, `ShouldBeUnique`, `$tries = 3`, `$backoff = [5, 30, 60]`), releasing any acquired `UniqueLock` on enqueue failure so recovery never stalls behind a stale cache lock. `RecoverPendingPostSubmitAutoAssigns` (scheduled every minute via `exams:recover-post-submit-auto-assign` in `routes/console.php`) recovers stranded `pending`/`failed`/stale-`processing` intents without creating duplicate seats.
- `ApplicantScheduleController::show` and `Schedule.svelte` omit/hide tentative draft `date`, `start_time`, `end_date`, `end_time`, `scheduled_at`, `scheduled_end_at`, `effective_end_at`, `room_id`, `room_code`, `room`, and `venue` while `!$published`.
- `MyApplication.svelte` and `Schedule.svelte` include condensed Form 1a/1b print hints aligned with publication state.

## 3. Observed Verification Results (Post-Final-Edit)
- **OpenSpec Strict Validation:**
  - Command: `openspec validate exam-scheduling-before-acceptance --strict --no-interactive`
  - Result: **Passed** (`Change 'exam-scheduling-before-acceptance' is valid`).
- **Laravel Pint (`pint --test`):**
  - Command: `./vendor/bin/pint --test` on all 45 created/modified PHP files
  - Result: **Passed** (`45 files`, 0 style issues).
- **PHPUnit/Pest SQLite Feature Suite (targeted regression + scheduling acceptance suite):**
  - Command: `./vendor/bin/pest tests/Feature/Scheduling/ExamSchedulingBeforeAcceptanceTest.php tests/Feature/Printing/IcatOfficialFormLifecycleTest.php tests/Feature/Examination/AssessmentAdministrationBindingTest.php tests/Feature/Examination/ExamAttendanceAndAccommodationTest.php tests/Feature/Examination/OfflineAttendanceReplayTest.php tests/Feature/Scheduling/CohortDistributionFoundationTest.php`
  - Result: **53 passed (444 assertions), 0 failed, 0 skipped**.
  - Notes: Covers exact `window_id` + version enforcement, draft detail withholding, real Form 1b PDF render (`PrepareDocumentPrintJob`) + HTTP download (`%PDF-` + `pdftotext`), unconditional `TestKitVersion` binding + `AcceptAssessmentRawResults`, transactional `Operation` outbox persistence + `RecoverPendingPostSubmitAutoAssigns` recovery after simulated initial queue outage with zero duplicate seats, `ReconsiderAdmissionAttempt` denial, reversal blocking replacements/direct-assessment/staff assignments, atomic dismissal rollback + single notice, and attendance/QR/offline-sync/submission blocking.
- **PostgreSQL Multi-Process Contention Suite (`postgres:16-alpine` ephemeral DB):**
  - Command: `./vendor/bin/pest --configuration=phpunit-scheduling-pg.xml tests/Feature/Scheduling/ExamSchedulingBeforeAcceptancePostgresTest.php`
  - Result: **2 passed (12 assertions), 0 failed** (`44.00s`).
  - Covers: (1) two concurrent OS worker processes barrier-synchronized via `pg_advisory_lock`/`pg_stat_activity` racing for capacity `= 1` under `ReserveExamSlot` -> strictly `1` winner + exact `'This exam session is full.'` `RuntimeException`; (2) `toggle_on` worker holding live PostgreSQL `AssignmentPlanningMutex` + row locks while `assign_staff` worker is observed blocked on `wait_event_type = 'Lock'` via `pg_blocking_pids`, then unblocking on commit and failing with exact `'Only exam-eligible (accepted) attempts may be assigned.'` `RuntimeException`.
- **Note on Pre-Existing Unrelated Suites Run Earlier (Before Final Formatting Polish):**
  - `SetupFoundationAuthorityTest`, `ExamSlotReservationFlowTest`, `ApplicantScheduleProjectionTest`, `CohortAutoAssignFunctionalTest`, `CohortDistributionHttpTest`, and `ExamAttendanceLifecycleTest` contain pre-existing failures outside this change (`StoreApplicationWindowTest` hardcoded March dates, `OmrTemplateGeometryProjector` OMR fixture constraint, `ApplicantScheduleProjectionTest` missing cycle match on factory session, `AcceptAdmissionAttempts` evaluator fail, `CohortDistributionHttpTest` consultation fixture, and `ExamAttendanceLifecycleTest` revert-start time comparison).
- **Vitest Frontend Specs:**
  - Command: `./node_modules/.bin/vitest run tests/frontend/applicant-schedule-reference.test.ts tests/frontend/applicant-my-application-reference.test.ts tests/frontend/icat-form-downloads-guidance.test.ts`
  - Result: **3 files passed, 17 tests passed** (includes withheld draft schedule prop test in `applicant-schedule-reference.test.ts`).
- **Vite Production Build Check:**
  - Command: `./node_modules/.bin/vite build --outDir /tmp/nexiam-vite-check-$$ --emptyOutDir`
  - Result: **Passed** (`built in 1m 17s`).

## 4. Demo & Rollout Setup
1. **Migrate:** `php artisan migrate --force` (applies `2026_11_18_000001` and `2026_11_18_000002`; existing and new windows remain fail-closed `exam_scheduling_requires_acceptance = true`).
2. **Build Assets & Ensure Queue Worker:** Build frontend bundle (`npm run build`) and ensure the queue worker processes `AutoAssignSubmittedAttemptJob` for deployments with `QUEUE_CONNECTION=database` or `redis`.
3. **Demo Opt-In Flow:**
   - Sign in as authorized Setup admin -> `/setup/cycles/{id}/edit` -> uncheck *"Require acceptance before exam scheduling"* (`window_id` and `expected_window_version` submitted automatically) and save.
   - Ensure at least one `draft` `ExamSession` has `auto_assign_enabled = true` (for auto-assign demo) and/or `booking_mode = open_for_reservation` (for self-booking demo).
   - Submit an applicant via public intake -> queued `AutoAssignSubmittedAttemptJob` assigns a draft seat (with tentative date/time/room withheld until publish) -> applicant remains `pending` review -> Guidance publishes session -> applicant views schedule and downloads Form 1b PDF -> Guidance marks attendance/submission and binds Assessment Administration -> Setup can flip acceptance back ON cleanly at any time while pre-reversal sittings remain valid solely for that sitting.
