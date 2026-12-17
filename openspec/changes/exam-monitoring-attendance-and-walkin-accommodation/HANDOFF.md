# Handoff: Exam Monitoring Attendance Simplification & Walk-in Accommodations

## Delivered Capabilities

1. **Single-Action Attendance UX:**
   - Test Administrators record attendance with a single click (**Present** / **Absent**).
   - Removed redundant individual per-row "Submit" buttons and bulk submit bar.
   - Added support for `void` outcome (`ExamAttendanceRecord::OUTCOME_VOID`) for candidates who walk out, become ill, or are disqualified mid-exam, preventing false auto-submission.
   - Supported correcting attendance outcomes before session closure.

2. **Automated Submission Reconciliation on Room Close:**
   - In `CloseExamSession`, all active candidates marked `present` who do not yet have a submission record are atomically granted an `ExamSubmissionRecord`.
   - Validates that active seat allocations exist if the session has a published material snapshot, protecting downstream OMR scanning.
   - Candidates marked `void` or `absent` are excluded from submission creation, keeping `GradingRoster` eligibility clean.
   - Works identically for manual closures and the automated scheduler (`sessions:auto-close`).

3. **Exam-Day Walk-ins & Tardy Accommodations:**
   - Implemented `AccommodateApplicantExamSession` action wrapped in `AssignmentPlanningMutex::DOMAIN_EXAM`.
   - Supports early travelers (reassigning future/open session candidates into earlier sessions).
   - Supports tardy rescue (reassigning candidates marked `absent` from completed morning sessions into afternoon sessions, with zero prior participation guard).
   - Automatically allocates the next unoccupied seat from the target session's frozen material snapshot so booklet sets and seat numbers remain valid for OMR.
   - Added **"Accommodate Walk-in / Transfer"** action and dialog to `Examination/Monitoring.svelte` with live candidate lookup and reason logging.


4. **Conduct Surface Modernization & Mobile Ergonomics:**
   - **Canvas Unboxing & SwitchableListView:** Unboxed roster onto the natural page canvas; integrated `SwitchableListView` providing table on desktop ($\ge 768\text{px}$) and touch-safe cards on mobile ($< 768\text{px}$) with standard `ViewModeToggle`.
   - **Action Streamlining:** In-row and in-card primary buttons restricted to `Present` and `Absent` only; secondary actions (`Void / Walkout`, `Accommodate Walk-in / Transfer`) tucked into `ActionDropdown`.
   - **12-Hour AM/PM Standard:** Replaced 24-hour military time with `10:20 AM` formatting across `MonitoringIndex.svelte` and `Monitoring.svelte`.
   - **Client-Side Search & Filters:** Instant in-memory filtering by name, reference code, or seat label, plus live attendance count pills (`All`, `Unrecorded`, `Present`, `Absent`, `Void`).
   - **Gender Avatar Badges:** Eager-loaded `identity.sex` in `MonitoringRosterQuery` and rendered male/female/neutral avatar badges.
   - **QR Door Check-In Overhaul:** Inspired by staff scanner with segmented Camera/Manual tabs, single-flight submission, tactile result cards, reference code fallback in `SessionQrCheckinAction`, and auto-rearm for rapid door check-in.
   - **Responsive Verification:** Verified on Chromium at 390px mobile (4 cards visible, 0px horizontal overflow) and 1440px desktop (table visible, 0px horizontal overflow).
## Demo & Verification Credentials

### Staff Login
- **Email:** `guidance.counselor@nexiam.test`
- **Password:** `password`
- **Role / Capability:** Guidance Counselor (Test Administrator, holds `guidance.exam.schedule`)

### Historical duty-only login — no current conduct authorization
- **Email:** `registrar.clerk@nexiam.test`
- **Password:** `password`

## URLs
- **Exam Monitoring Hub:** `http://localhost:18000/exams/monitoring`
- **Session Conduct Screen:** `http://localhost:18000/exams/sessions/{session_id}/monitoring`
- **Applicant Lookup API:** `http://localhost:18000/exams/sessions/{session_id}/monitoring/lookup-applicant?reference_code={code}`

## Recreate & Verification Commands

```bash
cd system

# Run all test suites for attendance, accommodation, auto-close, and grading workflow
docker compose exec -T app php artisan test --compact \
  tests/Feature/Examination/ExamAttendanceAndAccommodationTest.php \
  tests/Feature/Examination/AutoCloseExamSessionsTest.php \
  tests/Feature/Examination/ExamMonitoringTest.php

# Code styling verification
docker compose exec -T app vendor/bin/pint --dirty --format agent
```

## Actual Start/Close Attendance Window — 2026-10-15

### Delivered decision

- Attendance opens on successful **Start Session**, not publication or the scheduled door-check-in clock. Existing Test Administrator early-start override and proctor start restrictions remain unchanged.
- `ExamSession::attendanceIsOpen()` requires `in_progress` and no `closed_at`; manual attendance, QR, evaluator preflight, and practice projections agree. Session-first row locking serializes new writes with close.
- `started_at` records actual start once; `closed_at` records actual manual/automatic close. Scheduled `starts_at`/`effective_end_at`, extension, and scheduled auto-close/grace policy remain separate and unchanged.
- Before start/after close, Present/Absent, Void, QR, and bulk attendance write controls are hidden across table/card/spatial modes. Authorized Start remains accessible before attendance opens. Counts, outcomes, and filters remain readable.
- Actual timestamps appear separately from the scheduled range. Existing sessions started before this migration retain unknown `started_at`; no historical start is fabricated.
- While a running page is visible and online, a 15-second partial lifecycle refresh removes stale write controls after co-proctor/scheduler closure. Server checks enforce closure immediately, including between refreshes.

### Applied runtime and demo starting state

The additive migration `2026_10_15_081955_add_started_at_to_exam_sessions_table.php` was applied to the Compose PostgreSQL runtime. No reset/reseed was performed. All mutating smoke scenarios below ran inside outer transactions and were rolled back; existing exam attendance, submissions, and statuses were preserved.

- Staff: `guidance.counselor@nexiam.test` / `password`; verified browser login.
- Duty-only staff seed: `registrar.clerk@nexiam.test` / `password`; requires active duty on the selected session. No duty grants were changed.
- Applicant login: not required for this staff-only cut; no applicant credentials or applicant seed data were created or changed.
- Existing `Batch-03` (session 6): published, five assigned applicants; `/exams/sessions/6/monitoring` shows Start, not attendance write buttons.
- Existing `Batch-01` (session 3): already in progress, two assigned applicants; `/exams/sessions/3/monitoring` shows attendance/QR/close controls. Historical actual start is unknown.
- Existing completed session 1: `/exams/sessions/1/monitoring` remains read-only for attendance.
- Seed/reset command: none for this cut. Reuse existing clickable demo data; do not run `migrate:fresh` or `FoundationalScoringSeeder` to recreate this UI verification.

Apply only the additive migration on another existing runtime:

```bash
docker compose -f system/compose.yaml exec -T app php artisan migrate \
  --path=database/migrations/2026_10_15_081955_add_started_at_to_exam_sessions_table.php \
  --force --no-interaction
```

### Exercised verification

- Before fix: actual `StartExamSession` on published future session 6 returned `in_progress`, but `RecordExamAttendance` rejected it as outside the approved time window.
- After fix, same real kit/session under rollback: actual start captured, scheduled times unchanged; early manual Present and QR check-in both succeeded; attendance at scheduled end +5 minutes succeeded while still running; close generated two submissions for present examinees; new manual/QR writes after close were rejected.
- Actual `sessions:auto-close --grace=30`, under rollback with a started session and clock at scheduled end +31 minutes: exit 0, completed state, actual `closed_at`, attendance closed, four unrecorded applicants reconciled absent.
- `ExamAttendanceLifecycleTest.php`: **3 passed / 20 assertions**, using real actions without OMR fixtures. Covers pre-start/terminal-state rejection, early manual/QR success, overrun, unchanged schedule, repeat-start timestamp preservation, actual close time, and unchanged outcomes after rejected writes.
- `PracticeCaseHandoffsTest.php`: **10 passed / 117 assertions**. Removed an obsolete wording assertion rather than repinning the explanation.
- `ExamMonitoringTest.php --filter='monitoring index denied'`: **1 passed / 1 assertion**.
- `exam-monitoring-conduct.test.ts`: **10 passed**.
- Final Vite build **64 seconds**, Pint, scoped Impeccable detector (`[]`), and strict OpenSpec validation passed. Build retains unrelated existing Svelte/OMR export/chunk warnings.
- Authenticated final compiled Chromium: published/running/completed pages at **390px and 1440px**; Start/Present/Absent/QR visibility matched state, filters remained available, zero horizontal overflow and zero browser page errors. Screenshots captured and visually inspected; no browser exam mutations.

### Verification limit

Broader attendance/monitoring/auto-close fixture suites depend on existing OMR geometry setup that fails SQLite's physical-sheet identity constraint before attendance assertions. The focused auto-close attempt likewise failed during setup with zero assertions. Existing suite callsites were updated to start sessions explicitly, but these fixture-dependent suites are **not certified passing**. The real PostgreSQL rollback lifecycle and auto-close smoke above exercised the changed behavior without weakening OMR/Test Kit guards.

## Monitoring indicator simplification — 2026-10-15

Founder requested removing the redundant `Auto-refreshing (15s; throttled in background)` helper because the header already has a pulsing LIVE badge. `MonitoringIndex.svelte` now omits the healthy helper and its second green dot; the existing LIVE/STANDBY badge and paused/unavailable feedback remain. Poll cadence, background throttling, filter/request ownership, authorization and attendance data are unchanged.

Verification: final production build passed in **226s** with existing warnings; strict OpenSpec validation passed. The monitoring search-page suite timed out at 180s during compilation without a test verdict; the focused existing `keeps rows static while typing` polling/search regression subsequently passed **1 test / 8 unselected**. No wording-only permanent test was added.

Actual authenticated compiled Chromium at `/exams/monitoring`, **1365×768** and **390×844**, showed LIVE without the helper/duplicate dot. A real automatic Inertia refresh returned **200**; focusing Search showed the retained paused message. Mobile had no horizontal document overflow, and no page errors were captured. Screenshots were visually inspected. Reused `guidance.counselor@nexiam.test` / `password` and existing sessions; no applicant login, seeder, reset or domain mutation was needed. Existing seed/state guidance above remains unchanged.

## Duration-anchored session start & conduct timing cohesion — 2026-10-17

- **Root cause resolved:** Prematurely started sessions (such as `Batch-03` started on Oct 16 at 9:10 PM PH time for an Oct 17 10:30 AM – 12:00 PM schedule) retained their future calendar `effective_end_at`, causing `Time Left` and `sessions:auto-close` to wait until the next day; `Monitoring.svelte` also stripped the date from `Started 9:10 PM`, `Applicant/ExamDay.svelte` shifted wall-clock schedules by +8h (`10:30 AM` $\to$ `6:30 PM`), and `nexiam.dxtechph.online` was serving an older bind-mounted bundle from `/tmp/nexiam-kit-shipping-build-O1gu6BhI`.
- **Backend & FormRequest seam:** Added `StartExamSessionRequest` (`expected_version`, nullable `duration_minutes` 15..480), `ExamSession::scheduledDurationMinutes()`, and updated `StartExamSession` to anchor `effective_end_at = started_at + duration_minutes` when supplied so `Extend +15m` (`ExtendExamSession`) and `sessions:auto-close` operate on the real live sitting deadline.
- **Projections & UI:** `ExamSessionPresenter` projects `scheduled_duration_minutes`; `ApplicantExamDayController` projects wall-clock `scheduled_date`, `scheduled_start_time`, and `scheduled_end_time` so `ExamDay.svelte` never shifts scheduled times by browser UTC offset. `Monitoring.svelte` opens a **Start Session** confirmation modal pre-filled with the scheduled duration (with `30m`, `1h`, `1h 30m`, `2h`, `3h` presets and custom minutes) and displays full date+time (`formatDateTime`) for `Started`, `Expected end`, and `Closed` (mirrored on `Examination/Show.svelte`).
- **Verification & live sync:** Focused Pest (`ExamAttendanceLifecycleTest`, `StartExamSessionNotificationTest`, `ApplicantExamDayTest`: **9 passed / 119 assertions**), Vitest (`exam-monitoring-conduct.test.ts`, `applicant-exam-day.test.ts`, `applicant-exam-clock.test.ts`: **25 passed**), scoped Pint, and production Vite build (**60s**) passed. Synced built assets to `/tmp/nexiam-kit-shipping-build-O1gu6BhI` and updated `Batch-03` (`id=3`) in `nexiam_public_ispsc_20261016` so `effective_end_at = 2026-10-16 14:40:00` (`Oct 16, 2026, 10:40 PM` PH time). Verified live `https://nexiam.dxtechph.online/build/manifest.json` serves `ExamDay-CWwpg3GF.js` (no countdown) and `Monitoring-BrwpB80u.js` (with Start Session modal).

## Overtime grace warning & self-healing overdue reconciliation — 2026-10-17

- **Single Domain Authority (`ReconcileOverdueExamSessions`):** Extracted D-040 / D-075 overdue reconciliation out of `AutoCloseExamSessionsCommand` into `App\Examination\Actions\ReconcileOverdueExamSessions`. Unstarted `published` sessions with zero attendance past grace are cancelled via `CancelExamSession` (`exam.session_auto_cancelled`); started `in_progress` sessions past `effective_end_at + auto_close_grace_minutes` mark any unrecorded active assignments `ABSENT` (`auto-close-noshow-{id}`), close via `CloseExamSession` (`status -> completed`, `closed_at = now()`, auto-submitting `present` examinees and opening `GradingSession`), and record `exam.session_auto_closed`.
- **Three Callers:** `AutoCloseExamSessionsCommand` (`sessions:auto-close`) delegates to `ReconcileOverdueExamSessions`; `ExamMonitoringController` (`monitoringIndex`, `monitoring`), `ExamSessionController::show`, `ApplicantExamDayController::show`, and `ApplicantPortalProjection::for` invoke `reconcileSessionIfOverdue()` on read; and `Monitoring.svelte` triggers `router.reload()` when the on-screen grace countdown hits `00:00`.
- **Overtime Grace Warning Banner (`Monitoring.svelte`):** Added a `role="alert"` Overtime Warning Banner during the grace window (`effective_end_at < now < effective_end_at + grace_minutes`) with a live `Auto-closing in MM:SS` countdown and `[ Extend +15m ]` / `[ Close Room Now ]` actions; `Extend +15m` now computes `max(now, effective_end_at) + 15m` so extending during overtime always grants a full 15 minutes from the current time.
- **Exercised Evidence & Live `Batch-03` Proof:** Without any direct DB edit, live `Batch-03` (`id=3` in `nexiam_public_ispsc_20261016`) automatically transitioned to `status = completed` (`closed_at = 2026-10-17 05:15:20`) with assignment `#5` (`APP-2026-000003`) reconciled as `absent` (`auto-close-noshow-5`) via `ReconcileOverdueExamSessions`. Focused Pest (`ExamAttendanceLifecycleTest`, `AutoCloseExamSessionsTest`: **7 passed / 48 assertions**), Vitest (**27 passed**), Pint, and production Vite build (**59.96s**) passed and were synced to `/tmp/nexiam-kit-shipping-build-O1gu6BhI`.

## Accidental start revert & zero-attendance early-start recovery — 2026-10-17

- **Revert Accidental Start (`RevertStartedExamSession` + `RevertStartedExamSessionRequest`):** Added `POST /exams/sessions/{session}/revert-start` (`exams.sessions.revert-start`) and the **Revert to Published** confirmation dialog on `Monitoring.svelte` when a session is `in_progress` and zero attendance or submission records exist. Reverting locks the session row, verifies `expected_version` and zero conduct evidence, resets `status = published` and `started_at = null`, restores `effective_end_at = starts_at + duration`, and audits `exam.session_start_reverted`.
- **Zero-Attendance Early-Start Auto-Recovery (`ReconcileOverdueExamSessions`):** When an `in_progress` session started before its scheduled `starts_at` reaches `effective_end_at + auto_close_grace_minutes` with zero attendance (`attendedCount === 0`) while `starts_at` is still in the future, `ReconcileOverdueExamSessions` delegates to `RevertStartedExamSession` inside the locked transaction rather than marking examinees `Absent` and closing into Scoring.
- **Two-Axis Code Review Fixes (`StandardsReview` + `SpecReview`):** Placed `ReconcileOverdueExamSessions` strictly after the 403/404 capability, duty, institution, and workspace checks in `ExamMonitoringController` (scoped to the active academic cycle on index), and removed heuristic read-time `effective_end_at` mutation so all deadline changes happen exclusively under row lock.
- **Verification:** Focused Pest (`ExamAttendanceLifecycleTest` + `AutoCloseExamSessionsTest`: **9 passed / 71 assertions**), Vitest (`exam-monitoring-conduct.test.ts`: **15 passed**), Pint, and production Vite build (**1m 29s**) passed and were synced to `/tmp/nexiam-kit-shipping-build-O1gu6BhI`.

## Zero-Present Session Cancellation & Absentee Waitlist Re-Availability — 2026-10-18

- **Zero-Present Close & Auto-Close (`CloseExamSession`, `ReconcileOverdueExamSessions`, `CloseExamSessionEvaluator`):**
  - Count `$totalPresentCount` strictly where `attendanceRecord.outcome === ExamAttendanceRecord::OUTCOME_PRESENT`.
  - When `$totalPresentCount === 0` (whether an unstarted `published` session or a started `in_progress` session like `Batch-01` and `Batch-03`, and whether closed manually or auto-closed past grace), `ReconcileOverdueExamSessions` records `absent` (`auto-close-noshow-{id}`) on unrecorded assignments and `CloseExamSession` transitions the session to **`status = 'cancelled'`** (`closed_at = now()`, `booking_mode = 'staff_only'`), ends all active assignments (`status = 'cancelled'`, closing seat allocations and superseding unused administration bindings), and **never** opens a `GradingSession` (preventing `0/0` pending sessions in `/scoring`).
  - When `$totalPresentCount >= 1`, `CloseExamSession` transitions the session to **`status = 'completed'`**, auto-reconciles submissions for `present` examinees, opens the `GradingSession` once, and immediately releases any `absent` or `void` examinees from active seat holds (`status = 'removed'`, `ended_at = now()`, preserving their `ExamAttendanceRecord` on that closed session).
- **Absentee Waitlist & Reassignment Cohesion (`ExamAssignment`, `SchedulingWaitlistQuery`, `CandidatePoolQuery`, `ExamSessionDetailQuery`, `SessionSearchSuggestionQuery`, `ExamSessionController`):**
  - Added `ExamAssignment::scopeBlockingScheduling()` and `ExamAssignment::releaseTerminalMissedAssignmentsForAttempt()` so examinees from zero-present cancelled sessions and absentees/voids from completed sessions immediately return to the **Applicant Waitlist** (`Ready` bucket on `/exams/sessions/waitlist` and `waitlist_counts.ready` on `/exams/sessions`) with badge **`Ready · Absent (Reschedule)`** (`ready_absent_reschedule`) or **`Ready · Voided Sitting (Reschedule)`** (`ready_void_reschedule`) and detail hint naming the missed session code.
  - Invoked `ReconcileOverdueExamSessions` on `ExamSessionController::index`, `ExamSessionController::waitlist`, and `ApplicantScheduleController::show`, and passed `active_cycle` and `distribution` props on `ExamSessionController::waitlist` for direct **Assign to Session…** and **Auto-Distribute** from `/exams/sessions/waitlist`.
- **Historical Conduct Turnout Preservation (`MonitoringRosterQuery`, `AccommodateApplicantExamSession`, `ProctorDutyController`):**
  - Added `ExamAssignment::scopeForConductRoster()` so `MonitoringRosterQuery` (`historySessionsFor`, `telemetryForCycle`, `forSession`) preserves historical `assigned_count`, `present_count`, `absent_count`, and `void_count` on completed/cancelled sessions even after absentees are released to the Waitlist or reassigned to a new session.
- **Live Runtime Reconciliation (`nexiam_public_ispsc_20261016`):**
  - Reconciled `Batch-01` (`id=1`) and `Batch-03` (`id=3`) from `completed` to `cancelled`, removed their empty `0/0` open `grading_sessions` (`#2` and `#3`), and released `APP-2026-00002` and `APP-2026-00003` so `waitlist_counts.ready = 2` on `/exams/sessions` and `/exams/sessions/waitlist`, leaving only `Batch-04` (`0 / 1`, 1 present examinee) in active `/scoring`.

## Attendance-Only Monitoring Presentation — founder clarification (2026-10-19)

- **Decision:** Staff want Exam Monitoring to show attendance (Present/Absent and existing attendance exceptions), not exam-submission status. Removed submission counters/status badges, spatial submitted coloring/legend, the history submissions column/sort, and the submitted-count walkthrough context. The close-room explanation now describes closing the attendance roster and opening Scoring.
- **Preserved behavior:** `CloseExamSession` still reconciles present examinees into `ExamSubmissionRecord`; scoring eligibility, close actions, transfer guards, and revert-start safety checks are unchanged. Submission data remains internal and is not displayed in Exam Monitoring.
- **Demo state:** Existing Guidance staff credentials are listed in §Demo & Verification Credentials; applicant login is not required. No reset, seeder, migration, or shared-database mutation is needed. Frontend regression props include a Present examinee with `submitted=true` and a completed history session with submission-status data. Do not reset/reseed the shared local database; see the master-reference incident checkpoint.
- **URLs:** `/exams/monitoring` and `/exams/sessions/{session_id}/monitoring`.
- **Verification commands:**
  ```bash
  cd system
  npm run test -- tests/frontend/exam-monitoring-conduct.test.ts
  npm run test -- tests/frontend/monitoring-search-page.test.ts
  npm run build
  ```

- **Verification:** `exam-monitoring-conduct.test.ts` **21 passed**; `monitoring-search-page.test.ts` **12 passed**; production Vite build passed in **1m 18s** with Svelte/chunk warnings; strict OpenSpec validation passed; Impeccable detector returned `[]`.
- **Verification limits:** `npm run check` could not load the Vite config under CI (`LARAVEL_BYPASS_ENV_CHECK` required) and reported project-wide diagnostics. `npx eslint --quiet` reports two `svelte/require-each-key` errors elsewhere in `Monitoring.svelte` (lines 1295 and 1312). The scoped Prettier check did not pass for the two page files and two test files, so no whole-file reformat was applied. No authenticated browser route was opened: monitoring GETs can reconcile overdue sessions, and the shared local database is under a no-test/no-reset hold. Vitest rendered both changed surfaces; no DB mutation or asset publication occurred.

## Test Administrator-only conduct and real offline attendance — 2026-10-20

**Status: source and isolated current-source UI verified; live bundle not published.** Task 11 is bounded to this cut, not a successful production build, public deployment or whole-suite approval.

### Delivered contract

The founder retired the separate Proctor duty rather than replacing it with mandatory named Test Administrator assignment. Existing `guidance.exam.schedule` capability and institution/Guidance/workspace checks authorize conduct. Existing scheduling grants are not bulk changed; professional qualification remains an institutional grant decision, not inferred or newly certified here.

- Removed active duty assign/revoke routes, capability controls, duty-only authorization, projections, recipients, navigation exposure and the reserved Proctor AI surface. Historical `proctor_duties`, audit evidence and lookup-only historical notice rendering remain. The stored `exam_proctor` avatar key remains for existing user data; its visible label is Test Administrator.
- Renamed the conduct adapters to `ExamMonitoringAttendanceController` / `IdempotentExamConductRequest`. The monitoring seeder no longer assigns duties and attributes conduct to the Test Administrator.
- `exam-monitoring-offline.js` commits actor/session-scoped attendance commands to IndexedDB before replay, online or offline. Pending outcomes are separate from confirmed attendance. Conflicts remain reviewable, including when the assignment no longer appears in the roster.
- `SyncOfflineAttendance` freshly resolves the actor, checks expected actor/sitting and baseline attendance, locks session then assignment, and atomically completes attendance/audit/execution receipt. Exact retries acknowledge without rewriting later corrections. Changed baselines and closed/restarted sittings conflict; unexpected server/audit failure is not a false success.
- Session lifecycle, QR server resolution, transfers and distribution lookup remain online-only. Offline capture requires an **already-open roster and usable IndexedDB**. No service worker, offline cold-start/reload or offline submission workflow was introduced.

### Observed browser proof

All exam mutations used the separate SQLite volume `nexiam-exam-change-demo-db`, database `/exam-change/demo.sqlite`. No shared PostgreSQL or public applicant attendance was modified.

1. Before: actual hub retained STANDBY without offline feedback when Chromium networking was disabled. On the started station, clicking Present offline left Not recorded; IndexedDB had no database and Outbox stayed at the hardcoded zero.
2. Desktop after, 1440×1000: disabling actual browser networking and clicking Present committed an IndexedDB command for actor7/session1/assignment1. QR, transfers, Extend and Close were disabled. Reconnect returned HTTP200; refreshed server roster showed Present and no pending command. Retry requests were observed; the guarantee is idempotent server application, not exactly one HTTP request.
3. Mobile after, 390×844: the visible card saved Absent offline. Actual IndexedDB inspection returned assignment1/outcome`absent`/state`pending`. Viewport and document widths were both390px.
4. Conflict: an independent authenticated ordinary attendance request changed the synthetic server outcome to Void while the first page was offline. Reconnect returned HTTP409, retained Absent as a conflict and refreshed confirmed attendance to Void. The queued outcome did not overwrite the server. Actual review/dismissal and a subsequent normal Present action recovered to Present with no pending/conflicting command.
5. Hub at390px: network loss displayed **OFFLINE · DATA STALE**, a stale-data warning and last-seen session state. No captured `pageerror` occurred during this resumed exercise. Expected failed requests during disconnection are not claimed absent.

Captured and visually inspected screenshots are retained under `system/storage/app/exam-offline-proof-evidence-20261020/`:

- `nexiam-exam-offline-mobile.png`
- `nexiam-exam-offline-conflict.png`
- `nexiam-exam-hub-offline.png`

### Verification and limits

- Isolated17-file PHP integration: **117 passed, 2 failed, 1,240 assertions**. Both remaining failures occur in `AdmissionExaminationNoticeContextTest.php` during existing OMR fixture construction: `physical sheet identity must be complete and belong to the selected sheet version`. That guard was not weakened. No whole-suite pass is claimed.
- Frontend: **65 passed / 3 files** — `exam-monitoring-conduct.test.ts`, `monitoring-search-page.test.ts`, `tabfm-result-view.test.ts`. Conduct mocks are cleared between cases.
- Scoped Pint, seeder PHP syntax and strict OpenSpec validation passed. No project-wide type/lint pass is claimed.
- Full build initially encountered concurrent admission UI syntax errors. Before the founder's parallel-edit warning, only const placement in `ApplicantAdmissionSupport.svelte` and missing loop/container openers in `TabFmResultView.svelte` were repaired. The result component compiled and its existing tests passed above. That unrelated area was not edited afterward.
- Later full builds timed out under workstation contention; a serial2GiB Node attempt exhausted its heap. Final visual proof used Vite current-source compilation in a separately hot-file-mounted Compose runtime, **not a successful production bundle**. No main `public/hot`, local/shared build manifest or public asset mount was replaced.
- Explicitly set `CACHE_STORE=array` for disposable database checks. A file-backed permission cache shared with a different database can retain different permission IDs; this was diagnosed in the private fixture, not bypassed with broader authorization.

Focused reproduction commands from the repository root:

```bash
docker exec -e APP_ENV=testing -e CACHE_STORE=array -e SESSION_DRIVER=array \
  -e QUEUE_CONNECTION=sync -e BCRYPT_ROUNDS=4 -e DB_CONNECTION=sqlite \
  -e DB_DATABASE=:memory: -e DB_URL= -e DB_HOST= \
  nexiam-exam-change-demo php artisan test --compact \
  tests/Feature/Examination/OfflineAttendanceReplayTest.php \
  tests/Feature/Examination/ExamProctorDutyAssignTest.php \
  tests/Feature/Examination/ExamAttendanceLifecycleTest.php \
  tests/Feature/Examination/StartExamSessionNotificationTest.php

npm --prefix system run test -- \
  tests/frontend/exam-monitoring-conduct.test.ts \
  tests/frontend/monitoring-search-page.test.ts \
  tests/frontend/tabfm-result-view.test.ts --maxWorkers=1

openspec validate exam-monitoring-attendance-and-walkin-accommodation --strict
```

If `/tmp` is quota-constrained, use a disposable `TMPDIR` under `system/storage/framework/testing/` for Vitest and remove it afterward. Restart only the named private test container when running the Docker command; do not point it at the shared app.

### Credentials, data and replay setup

- Staff: `guidance.counselor@nexiam.test` / `password`; actual sign-in exercised. No password, MFA factor or staff grant was reset.
- Applicant login is not required; no applicant credential was created or changed.
- Retained fixture: `EXCEPTION-DEMO`, session1, applicant`AY26-00001`, assignment1, in the separate SQLite volume above. At final proof: in progress, Present, expected end **2026-10-20 20:35 Asia/Manila**, no local pending/conflict. Later normal reads may auto-close it. Do not rewrite history to keep this old sitting open indefinitely.
- Reset/seeder execution: **none**. No `foundation:reset`, `migrate:fresh`, shared reseeding or volume pruning. `MonitoringDemoSeeder` callers were migrated; no fresh whole-demo seeding success is asserted.
- The temporary source preview used Compose app service defaults with `DB_CONNECTION=sqlite`, `DB_DATABASE=/exam-change/demo.sqlite`, `DB_URL=`, separate storage, and only `nexiam-exam-change-demo-db` mounted at `/exam-change`. PHP listened on loopback18184; Vite on15184 used a separate hot file mounted only into that private app. Temporary services/configuration are cleaned up; data volume and screenshot evidence remain.
- After a normal asset build is available, start a disposable Compose app with those SQLite overrides and retained volume, sign in, and open `/exams/monitoring` or `/exams/sessions/1/monitoring`. If the sitting closed, use a fresh synthetic applicant/session through normal application → acceptance → assignment → publication → start. Do not invent a retake or backdate attendance.
- Canonical current-source preview, when needed during parallel work: copy existing `system/vite.config.ts` into a temporary config; set Laravel plugin `hotFile` to an isolated file under `storage/app/`, set server host`127.0.0.1`, port`15184`, origin`http://127.0.0.1:15184`, and CORS origin`http://127.0.0.1:18184`. Mount that hot file at `/var/www/html/public/hot` only in the private Compose app. Never run this by replacing the shared hot file or publishing an unreviewed parallel-work bundle.


### Granular commit preparation — transfer-mode regression

Hunk separation exposed a dropped `accommodationModalMode = 'outbound'` assignment in the new online guard for the per-row transfer action. Restored that existing assignment without changing the guard. The outbound regression now opens the actual row menu instead of manually switching the header modal's tab: it failed before the restoration and passed afterward. Focused inbound/outbound/bulk-transfer cases: **3 passed, 24 unselected**. Parallel scan/focus, scoring, notification and unrelated admission-page changes were excluded from these commits rather than staging their shared files wholesale.

## Operational Flexibility, Attendance Printing, Batch Creation & Post-Close Reinstatement — Live 2026-10-27

- **Delivered features:**
  1. **Preserved Auto-Distribute Intent:** Default toggle in `Create.svelte` set to ON (`auto_assign_enabled: true`); removed forced `auto_assign_enabled = false` wipes from `PublishExamSession`, `OpenExamSessionReservation`, and `CloseExamSessionReservation`.
  2. **Attendance Roster Printing:** Individual session print mounted directly on `Examination/Monitoring.svelte`; bulk printing mounted on `Examination/Index.svelte` (`BulkActionBar`) and `Examination/MonitoringIndex.svelte`; extended `DocumentPrintController` with `session_ids[]` array handling and authorized Test Administrators for `session_attendance_sheet`.
  3. **Multi-Session Batch Creation:** Dedicated `Examination/BulkCreate.svelte` page supports parallel room expansion and sequential time batches with live code/capacity preview; transactional `CreateExamSessionBatch` (locking Institution first, then rooms in ascending ID order). The former accordion was removed from `Examination/Create.svelte`.
  4. **Post-Close Attendance Reinstatement:** `ReinstateGradingAttendance` action and FormRequest (`POST /scoring/sessions/{session}/assignments/{assignment}/reinstate-present`), restoring `ExamAssignment` to active, setting `ExamAttendanceRecord` outcome to `PRESENT`, and recording `ExamSubmissionRecord` (including logistics seat provenance) to satisfy `GRE-1`; added "Excluded / Absent Examinees" drawer in `GradingSession.svelte`.
  5. **Operational Auto-Close Safety:** Guarded `ReconcileOverdueExamSessions` so published sessions with registered candidates are not cancelled behind staff's back; duration anchor in `StartExamSession` anchors `effective_end_at` from `started_at + duration`.
- **Granular commits:** `782b343b`, `a685989c`, `db77feaa`, `084c6977`, `52f458b8`.
- **Live publication:** Additive assets built via Vite and published to `https://nexiam.dxtechph.online` under entry `assets/app-CxbIYuI1.js`. Target container `nexiam-document-demo-app-1` refreshed and verified returning HTTP/2 200 on `https://nexiam.dxtechph.online/login`.
- **Live URLs & Logins:**
  - Live Ingress: `https://nexiam.dxtechph.online`
  - Live Exam Scheduling: `https://nexiam.dxtechph.online/exams/sessions` — login `guidance.counselor@nexiam.test` / `password`.
  - Live Create Exam Session: `https://nexiam.dxtechph.online/exams/sessions/create`
  - Live Exam Monitoring Hub: `https://nexiam.dxtechph.online/exams/monitoring`
  - Live Grading: `https://nexiam.dxtechph.online/scoring`

## Standalone Bulk Create & Default Calendar Scheduling View — Live 2026-10-27

- **Delivered features:**
  1. **Calendar View as Default:** Set `viewMode = 'calendar'` as the default selected view mode on the Exam Scheduling Hub (`/exams/sessions` -> `Examination/Index.svelte`), with a first-class 3-mode toggle: `[ 📅 Calendar (Default) ]  [ ☷ Table ]  [ ⊞ Cards ]`.
  2. **Dedicated Standalone Bulk Create Page:** Built `Examination/BulkCreate.svelte` mounted on `GET /exams/sessions/bulk-create` -> `ExamSessionController::bulkCreate`.
  3. **3 Flexible Room Propagation Modes:**
     - **Targeted Room (Shared):** Venue selected once; daily time slot rows show start/end times with dynamic add/remove slot buttons.
     - **Dedicated Room per Batch:** Each time slot row dynamically displays its own room selector.
     - **Parallel Rooms:** Single simultaneous time window across multiple room checkboxes.
  4. **Dual-Mode Live Preview:**
     - Sticky preview card with `[ ☷ Table (Default) ]  [ 📅 Calendar ]` toggle.
     - Unified visualization: Calendar preview reuses the exact DateStrip + Session Tiles pattern as the Scheduling index for visual consistency.
  5. **Restored Single-Session Create:** Reverted `Examination/Create.svelte` to a clean, focused single-session form with default `auto_assign_enabled: true` and quick link to Bulk Create.
  6. **Side-by-Side Primary Actions:** `[+ Create session]` and `[▤ Bulk Create]` placed side-by-side in `Index.svelte`.
  7. **Backend & Action Hardening:** Chronology (`after:sessions.*.starts_at`) and `distinct:strict` code validation in `CreateExamSessionBatchRequest`; row-indexed validation mapping in `CreateExamSessionBatch`; removed invalid arrangement `institution_id` query constraint.
- **Granular commits:**
  - `30aeafb7`: `feat(examination): add standalone bulk create routing, controller, and batch action hardening`
  - `09c6b15f`: `feat(examination): create shared examination calendar and session tile components`
  - `c7447cf6`: `feat(examination): build dedicated BulkCreate page and restore single session Create`
  - `65a496b6`: `feat(examination): set calendar as default view mode with 3-mode toggle and bulk create action`
- **Live publication:** Additive assets built via Vite and published to `https://nexiam.dxtechph.online` under entry `assets/app-CFGYq4Kr.js` and `assets/BulkCreate-CCyOWH-w.js`. Live container `nexiam-document-demo-app-1` refreshed and verified returning HTTP/2 200 on `https://nexiam.dxtechph.online/login`.
- **Live URLs & Feature Paths:**
  - Live Ingress: `https://nexiam.dxtechph.online`
  - Live Exam Scheduling Hub (Calendar View default): `https://nexiam.dxtechph.online/exams/sessions`
  - Live Dedicated Bulk Create: `https://nexiam.dxtechph.online/exams/sessions/bulk-create`
  - Live Single Create: `https://nexiam.dxtechph.online/exams/sessions/create`
  - Test Administrator login: `guidance.counselor@nexiam.test` / `password`.

## Multi-date preview, truthful attendance printing & founder-owned template handoff — live 2026-10-28

- **Scheduling index:** `/exams/sessions` already defaults to the shared Calendar/DateStrip view; Table and Cards remain available. No index-view change was needed.
- **Bulk Create:** Start/Through dates are inclusive, repeat each selected room/time row on every date, include weekends, and keep date-major submission order. Multi-day codes include `YYYYMMDD`; existing single-day room-code suffixes remain unchanged. The page rejects batches over the server's 50-session maximum instead of submitting a truncated preview. Table rows show dates. Calendar reuses the shared DateStrip and Session Tiles, with container-aware columns, a separate readable time line, truthful candidate capacity, and no duplicate room capacity.
- **Attendance printing:** Empty published exam rosters show an explicit preflight message, with empty session codes named in bulk selection. Direct render returns 422 before PDF rendering or PrintJob creation. Failed preflight cannot fall through to cached PDFs. Simple-capacity rows have null `seat_label` and `seat_number`; assigned seating returns the current frozen seat label in both.
- **Ordinary booklet behavior:** Monitoring already hides the Booklet Distribution action for ordinary single-set/simple-capacity sessions and retains it for frozen multi-set sessions. No Monitoring code change was needed.
- **Founder-owned template:** Active live report-template ID `3`, **Official Room Seating and Attendance Sheet** (`session_attendance_sheet`, session grain, DOCX, letter/landscape). Exact source staged at:
  `/home/user/Projects/NEXIAM/system/storage/app/private/founder-template-handoff-20261028/room-seating-and-attendance-sheet.docx`
  Size: `6,001,060` bytes. SHA-256: `1e09c6762bfa9eeacb30792684d2cb9e49b8b36f6a1cb48593d40917356dbad3`.
  ```bash
  scp <ssh-user>@<repo-host>:/home/user/Projects/NEXIAM/system/storage/app/private/founder-template-handoff-20261028/room-seating-and-attendance-sheet.docx .
  ```
  No SSH host alias is configured here. Active DOCX and `ReportTemplateSeeder` remain unchanged. After the founder returns the redesigned background/overlay DOCX, validate its supported `examinees.*` repeater bindings and activate a new checksum-addressed template revision. The default Booklet column will be omitted from that returned template; no template or seeder change is made before then.

### Verification and live publication

- Frontend: `npm test -- tests/frontend/exam-session-batch.test.ts tests/frontend/document-print-empty-roster.test.ts` — **5 passed**. The existing ordinary-versus-frozen-multi-set Monitoring regression passed in its focused run.
- Backend: empty-roster + simple-capacity direct-render tests — **2 passed / 10 assertions**; consultation HTML-render regression — **1 passed / 8 assertions**; assigned-seat attendance projection regression — **1 passed / 12 assertions**, including both actual seat aliases.
- Scoped Pint and `openspec validate exam-monitoring-attendance-and-walkin-accommodation --strict` passed.
- Production Vite build used the exact `nexiam-document-demo-app-1` mounted source snapshot with only the seven scoped runtime files changed. Build completed in **68 seconds**; existing Svelte diagnostics and the large Mermaid/ELK chunk warning remain, with no compile error.
- Published additive hashed assets before atomically activating the manifest; restarted `nexiam-document-demo-app-1` and cleared Laravel optimized caches. No unrelated workspace files were synchronized. Manifest SHA-256: `b49652986b3233fccd637801177daf47fcfb783bbaaf1c34be96ba36deed3eab`. App entry `assets/app-Bzi2exZQ.js`, Bulk Create `assets/BulkCreate-D7NOXEvb.js`, and stylesheet `assets/app-SMwm51Iy.css` returned HTTP 200.
- Authenticated live browser at `/exams/sessions/bulk-create`: Oct 29–30, 2026 produced six draft rows from three configured time slots, date-major order, unique date-qualified codes, and `180 cumulative candidate capacity`. DateStrip showed both dates; selecting Oct 30 displayed the matching `...20261030...` codes. At 1440px the preview remained readable. At 390px document/body widths were both 390px and tile widths were 297px, with no clipping. Page error and console error lists were empty. No sessions were submitted.
- `/exams/sessions` remains Calendar-default with Table/Cards available as verified in the 2026-10-27 live cut. Its controller performs overdue-session reconciliation on GET, so this follow-up did not reopen that route and risk changing demo state.
- No exam, assignment, attendance, template, or material data was mutated; no migration, seed, reset, or roster-generation submission occurred. Staff login: `guidance.counselor@nexiam.test` / `password`; login may create its normal authentication session. Applicant login is not required. No reset/seeder command.
- Live URLs: `https://nexiam.dxtechph.online/exams/sessions` and `https://nexiam.dxtechph.online/exams/sessions/bulk-create`.


## Calendar-default Exam Monitoring hub — locally implemented and verified (2026-10-28)

### Delivered behavior

- `/exams/monitoring` now defaults to the shared Calendar/DateStrip/Session Tile view on both Active Conduct and Conduct History.
- Auto/responsive, Table, and Cards remain selectable. The calendar receives the existing filtered active rows or current server-paginated history page; calendar date selection is local state and sends no request.
- Tiles link to `/exams/sessions/{id}/monitoring` with “Open Station” or “Review Roster” labels and retain Monitoring’s stale-aware status labels while offline.
- No controller, query, route, schema, capability, session lifecycle, or attendance behavior changed.

### Demo state and recreation

- Existing staff login: `guidance.counselor@nexiam.test` / `password` (Test Administrator capability). Applicant login is not required.
- Open `/exams/monitoring`; a published/in-progress session is needed for Active Conduct, and a completed/cancelled session for Conduct History. Existing Exam Scheduling workflows at `/exams/sessions` create sessions; do not write fixtures or reset the shared Compose database for this view change.
- No new seed, migration, or reset command is required by the Calendar view. Existing shared demo data and the URLs/credentials in §§3 and 11 remain the normal clickable environment.

### Verification

- `npm run test -- tests/frontend/monitoring-search-page.test.ts`: **15 passed**. `exam-monitoring-conduct.test.ts` and `exam-session-batch.test.ts`: **31 passed**.
- `openspec validate exam-monitoring-attendance-and-walkin-accommodation --strict` passed. The Impeccable detector returned `[]`.
- Production Vite build completed in **67 seconds** to a disposable `/tmp` output directory; no public build manifest or asset mount was changed. Existing project-wide Svelte diagnostics and the large ELK chunk warning remain; no compile error occurred.
- Authenticated browser smoke used a separate loopback-only Compose app and disposable SQLite volume. Calendar was the initial view at **1440px** and **390px**. Active DateStrip had two distinct days; selecting the second showed only its session tile and produced no `/exams/monitoring` request. Table showed both active rows. Conduct History showed its completed-session tile and “Review Roster” link; that link opened the existing session monitor route. At 390px, document/body widths were **390px**, tile width was **334px**, and page errors were empty.
- The disposable app, SQLite volume, factory-created smoke sessions, Vite server, hot file, and temporary config/build output were removed. The main `nexiam-system-app`, shared PostgreSQL, public assets, attendance data, and session records were not changed.

### Seed limitation observed during isolated smoke setup

- A fresh private seed attempt showed that the existing `MonitoringDemoSeeder` and `ExamSeatingModeDemoSeeder` synthetic intake data fail current admission validation (`citizenship` plus five required fields). This calendar cut does not change those unrelated seeders. No fresh-reset seed success is claimed; use the existing local Compose demo data documented above.


## Bulk Create defaults, naming, and repeatable Parallel Rooms — live (2026-10-30)

### Delivered behavior

- Bulk Create now initializes to the server-provided active Academic Year and **Dedicated per Batch**. Other years and Targeted Room / Parallel Rooms remain selectable. With no active year supplied, the selector stays blank and Create is disabled until a year is chosen.
- The optional code prefix is empty by default and separate from the selected-year `Batch-##` suggestion. Without a custom prefix, a one-day batch generates consecutive standalone codes (`Batch-02`, `Batch-03` in the live demo); a multi-date range uses `Batch-YYYYMMDD-##`. Time/room suffixes `-B01` / `-R11` are no longer appended. Existing date-qualified unprefixed codes advance subsequent suggestions.
- Parallel Rooms supports Add Window / Remove Window. Each window expands simultaneously across selected rooms. Rows stay canonical in date → window → room order, with original row identity, preview/error mapping, and the 50-session limit preserved.
- Legacy has no bulk-create equivalent; the separate single-session Create/Edit journey remains unchanged. The crosswalk now records `SCH-18`.

### Demo state and recreation

- Staff login: `guidance.counselor@nexiam.test` / `password` (Test Administrator). Applicant login is not needed.
- Open `https://nexiam.dxtechph.online/exams/sessions/bulk-create`. The live default is Academic Year **2025–2026 1st Semester**, Dedicated per Batch, and two unsaved draft preview rows. Current selected-year suggestion is `Batch-02`; no prefix displays `Batch-02` onward.
- Recreate from existing `document_submission_demo` Compose data. No seed, reset, or migration command is needed or authorized for this UI change. Do not submit the preview to reproduce it.

### Verification and live release

- Vitest: `exam-session-batch.test.ts` **7 passed**; `bulk-create-defaults.test.ts` **4 passed**.
- Pest: `SessionCodeSuggestionsTest.php` **3 passed / 7 assertions**; `CreateExamSessionBatchTest.php` **3 passed / 26 assertions**.
- Scoped Pint passed. Scoped `npx eslint --quiet` returned no errors. The full frontend lint was not claimed.
- Production Vite build completed in **64 seconds** from the active live source snapshot at `staff-credentials-release-20261029-r1/app-source`, with only `BulkCreate.svelte` and `exam-session-batch.js` overlaid. A clean-HEAD trial was not publishable because that commit lacks the unrelated `ApplicantScheduleCalendar.svelte` required by its Release Schedule page; that parallel work was not included. The live-source build completed with existing Svelte diagnostics and the large ELK chunk warning; no compile error.
- Guarded additive publication used a new read-only build mount at `storage/app/private/bulk-create-live-20261030/build-evidence` and a single-file PHP overlay for `SessionCodeSuggestions.php`. The old `public/build` manifest `9ce0c390…e7ac0c2` remains in `manifest.previous.json`; new manifest SHA-256 is `c7b057b13c68a17c7d021c8fb75cf4308e45c286fd77a2d570345aa0c775c69d`, entry `assets/app-m5j_E7z9.js`, Bulk Create chunk `assets/BulkCreate-BkngdHuF.js`. **574** new assets were added; no same-path asset collisions were found. Only `nexiam-document-demo-app-1` was recreated with `--no-deps`; queue, document-maintenance, database, and inference services were left running. Compose printed an orphan-container warning; no orphans were removed.
- Public `/up` rendered “Application up” before and after activation. Authenticated browser verified the active-year and Dedicated defaults; `Campus-Batch-02`/`Campus-Batch-03`; two Parallel Rooms windows across both selected rooms; and two-date date-major codes `Campus-Batch-20261031-02` through `Campus-Batch-20261101-05` (8 rows). A 51-day, 4-rows-per-day plan displayed **204** intended sessions, capped preview rows at 50, and disabled Create.
- Desktop **1440px** and mobile **390px** were exercised. At 390px, document and body widths were both **390px**. No browser page/console exceptions; the managed browser blocked Google Fonts and Cloudflare Insights requests. No Create/POST was submitted and no session, assignment, attendance, template, or academic-cycle data changed. Login created its ordinary staff session.
- Manifest-only rollback: `node storage/app/private/bulk-create-live-20261030/rollback.cjs` verifies the active mount and new manifest before restoring `9ce0c390…e7ac0c2`; additive assets remain.
- Full source/mount rollback, if needed, omits the Bulk Create override and recreates only the app from the original private Compose configuration:
  ```sh
  docker compose --project-name nexiam-document-demo \
    --project-directory /home/user/Projects/NEXIAM/system/storage/app/private/qr-chooser-release-20261029 \
    -f /home/user/Projects/NEXIAM/system/storage/app/private/qr-chooser-release-20261029/app.release.private.json \
    -f /home/user/Projects/NEXIAM/system/storage/app/private/qr-chooser-release-20261029/ingress-ip.private.json \
    up -d --no-deps app
  ```

