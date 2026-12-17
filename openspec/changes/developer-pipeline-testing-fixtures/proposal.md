## Why

Testing features across the 8-stage admission-to-enrollment pipeline currently requires manually advancing applicants through all preceding stages, leaving testing workflows slow, fragile, and prone to state exhaustion. Furthermore, existing demo seeders freeze static timestamps (e.g. `now()->subHours(2)`), causing test exam sessions to decay overnight into expired past sessions where slot reservation, QR conduct, and attendance gates no longer function. Greenfield also lacks legacy's scheduled reminder crons (24h/1h notifications) and session auto-close, making time-dependent event verification difficult without clock manipulation.

## What Changes

- **Modular Cohort Ladder Fixtures:** Introduce dedicated, stage-pinned applicant cohorts (`APP-REVW-*`, `APP-RESV-*`, `APP-SEAT-*`, `APP-EXAM-*`, `APP-GRAD-*`, `APP-CONS-*`, `APP-POOL-*`, `APP-ENRL-*`) with fixed birthdate `2003-01-01` (D-085) so every pipeline stage is immediately testable without running prior stages.
- **Granular Seeding & Quick Restores:** Provide modular seeder actions and console entrypoints (`demo:seed-pipeline`, `demo:stage <stage>`) that can re-seed individual cohorts idempotently without wiping the entire database.
- **Relative Date Anchoring & 1-Second Date Bump (`demo:touch`):** Provide a lightweight command that recalculates demo session and deadline timestamps relative to real-time `now()` in under 0.5s without losing applicant state or database progress.
- **Session Time-Warp Trigger (`demo:warp`):** Add a command to shift any exam session's timeline (`tomorrow`, `soon`, `in-progress`, `ended`) for instant testing of countdowns, live conduct, and auto-close conditions.
- **Scheduled Exam Reminders Command (`notifications:send-exam-reminders`):** Implement the production-grade scheduled command querying sessions at 24h and 1h countdown windows, dispatching deduplicated `exam.reminder.v1` intents via `NotificationIntentDispatcher` to `in_app` and `mail` channels.
- **Session Auto-Close Command (`sessions:auto-close`):** Implement the scheduled auto-closer per D-040 and D-075 that transitions overdue sessions past their grace period to `completed` (or `cancelled` if zero attendance) and automatically opens grading.

## Capabilities

### New Capabilities
- `developer-pipeline-fixtures`: Cohort ladder specification, stage-pinned applicant datasets, modular stage actions, `demo:touch`, and `demo:warp` developer commands for instant testing.
- `exam-reminders-and-auto-close`: Scheduled exam notification reminders (24h/1h windows) and automated session closure with grace-period reconciliation and grading auto-open.

### Modified Capabilities
- None.

## Impact

- `system/app/Console/Commands/Demo/`: New developer commands `demo:seed-pipeline`, `demo:stage`, `demo:touch`, and `demo:warp` guarded by `app()->environment('local', 'testing')`.
- `system/app/Console/Commands/Notifications/`: New `notifications:send-exam-reminders` command.
- `system/app/Console/Commands/Examination/`: New `sessions:auto-close` command.
- `system/config/seed.php`: Cohort definitions, access keys, and scenario profiles.
- `system/routes/console.php`: Scheduling entries for reminders and auto-close.
- Zero production breaking changes; developer and test velocity significantly improved.
