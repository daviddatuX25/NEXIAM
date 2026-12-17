## ADDED Requirements

### Requirement: Scheduled Exam Session Reminders
The system SHALL provide a `notifications:send-exam-reminders` command that queries published exam sessions within configured countdown windows (e.g. 24 hours and 1 hour before `starts_at`) and dispatches `exam.reminder.v1` intents via `NotificationIntentDispatcher`.

#### Scenario: Dispatching 24-hour reminder to assigned examinees
- **WHEN** `php artisan notifications:send-exam-reminders --window=24h` runs and detects a published session starting in 24 hours
- **THEN** a `notification_deliveries` row is created for each assigned applicant with event type `exam.reminder.v1`
- **AND** the notification is queued for delivery across `in_app` and `mail` channels.

#### Scenario: Idempotent re-run does not duplicate reminders
- **WHEN** `php artisan notifications:send-exam-reminders --window=24h` is executed a second time for the same session and window
- **THEN** the deterministic `event_id` prevents duplicate delivery rows from being created.

### Requirement: Automated Session Closure
The system SHALL provide a `sessions:auto-close` command that scans published and in-progress exam sessions whose `effective_end_at` plus configured grace period has elapsed, and closes them via the canonical `CloseExamSession` domain action.

#### Scenario: Auto-closing a session with attendance records
- **WHEN** `php artisan sessions:auto-close` runs against an overdue session with at least one attendance record
- **THEN** the session status transitions to `completed`
- **AND** a `GradingSession` is opened for the session
- **AND** an audit event `exam.session_auto_closed` is recorded with source `scheduler`.

#### Scenario: Auto-closing a session with zero attendance records
- **WHEN** `php artisan sessions:auto-close` runs against an overdue session where no applicant attendance was recorded
- **THEN** the session status transitions to `cancelled` with reason `No attendance recorded before grace period expiry`
- **AND** zero grading session is created.
