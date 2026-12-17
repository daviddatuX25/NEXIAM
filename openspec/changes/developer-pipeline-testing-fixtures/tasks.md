## 1. Configuration and Stage Registry

- [x] 1.1 Register stage cohort profiles and access keys in `system/config/seed.php` for each of the 8 pipeline stages (`review`, `reservation`, `seating`, `conduct`, `grading`, `consultation`, `program`, `enrollment`) with fixed birthdate `2003-01-01`.
- [x] 1.2 Define stage session codes, partitioned test room definitions, and default aptitude scores in `system/config/seed.php`.

## 2. Modular Stage Seeder Actions

- [x] 2.1 Implement `SeedReviewStage` to ensure pending intake applications with complete grades for `APP-REVW-*`.
- [x] 2.2 Implement `SeedReservationStage` to ensure accepted applicants `APP-RESV-*` and an active, published `open_for_reservation` exam session with available capacity.
- [x] 2.3 Implement `SeedSeatingStage` to ensure unassigned accepted applicants `APP-SEAT-*` and a draft exam session ready for staff assignment.
- [x] 2.4 Implement `SeedConductStage` to ensure session `EX-STAGE-LIVE` spanning current time with assigned applicants `APP-EXAM-*` (present, absent, and pending attendance).
- [x] 2.5 Implement `SeedGradingStage` to ensure closed session `EX-STAGE-GRAD` with open `GradingSession` and applicants `APP-GRAD-*` (unscored, partially scored, and OMR batch ready).
- [x] 2.6 Implement `SeedConsultationStage` to ensure applicants `APP-CONS-*` with finalized grading and pending consultation decision/release.
- [x] 2.7 Implement `SeedProgramStage` to ensure applicants `APP-POOL-*` with online release and Guidance advised default ✦ ready for applicant choice acknowledgment.
- [x] 2.8 Implement `SeedEnrollmentStage` to ensure applicants `APP-ENRL-*` ready for Registrar signed-slip verification and enrollment stamping.
- [x] 2.9 Compose stage actions into `App\Console\Commands\Demo\SeedPipelineCommand` (`php artisan demo:seed-pipeline`) and `App\Console\Commands\Demo\StageCommand` (`php artisan demo:stage <stage>`).

## 3. Time-Anchor, Touch, and Timeline Warp Tooling

- [x] 3.1 Implement `App\Console\Commands\Demo\TouchCommand` (`php artisan demo:touch`) to execute atomic SQL timestamp shifts relative to `now()` for all demo sessions without dropping data.
- [x] 3.2 Implement `App\Console\Commands\Demo\WarpSessionCommand` (`php artisan demo:warp <session_code?> --stage=<tomorrow|soon|in-progress|ended>`).
- [x] 3.3 Add environment safety checks to all `demo:*` commands ensuring execution is blocked in non-local environments.

## 4. Scheduled Exam Reminders and Auto-Close
- [x] 4.1 Implement `App\Console\Commands\Notifications\SendExamRemindersCommand` (`php artisan notifications:send-exam-reminders {--window=24h}`) querying published sessions and dispatching deduplicated `exam.reminder.v1` intents via `NotificationIntentDispatcher`.
- [x] 4.2 Add `exam.reminder.v1` in-app notification projection and mail template.
- [x] 4.3 Implement `App\Console\Commands\Examination\AutoCloseExamSessionsCommand` (`php artisan sessions:auto-close`) integrating with `CloseExamSession` per D-040 and D-075.
- [x] 4.4 Register scheduled jobs and commands in `system/routes/console.php`.

## 5. Automated Verification and Developer Documentation

- [x] 5.1 Write Pest feature test `tests/Feature/Testing/PipelineCohortSeederTest.php` proving full ladder seeding and single-stage refresh idempotency.
- [x] 5.2 Write Pest feature test `tests/Feature/Testing/DemoTouchAndWarpTest.php` proving `demo:touch` and `demo:warp` time-shifting logic.
- [x] 5.3 Write Pest feature test `tests/Feature/Notifications/SendExamRemindersTest.php` and `tests/Feature/Examination/AutoCloseExamSessionsTest.php`.
- [x] 5.4 Run Pint code formatting (`vendor/bin/pint --dirty --format agent`).
- [x] 5.5 Document master credentials and command workflows in `HANDOFF.md` and `docs/GREENFIELD-MASTER-REFERENCE.md`.
