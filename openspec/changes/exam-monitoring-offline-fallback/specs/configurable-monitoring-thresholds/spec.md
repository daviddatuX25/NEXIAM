## ADDED Requirements

### Requirement: Configurable Exam Session Reminder Windows
The system SHALL support configurable countdown reminder windows so staff can define the lead times (e.g., 72 hours, 24 hours, 2 hours) at which automated reminders are dispatched to assigned examinees.

#### Scenario: Running reminder dispatcher with configured windows
- **WHEN** the scheduled reminder command executes
- **THEN** it queries all active reminder windows configured in system policies
- **AND** dispatches `exam.reminder.v1` intents without requiring hardcoded CLI parameter edits.

### Requirement: Configurable Auto-Close Grace Period
The system SHALL allow authorized staff to configure the grace period (in minutes) after a session's `effective_end_at` before automated session closure executes.

#### Scenario: Auto-close honors configured grace period
- **WHEN** `auto_close_grace_minutes` is set to `45`
- **THEN** an overdue session ending at 12:00 PM is not closed until 12:45 PM
- **AND** any attendance or submission recorded prior to 12:45 PM is preserved.

### Requirement: Configurable Door Check-In Lead Window
The system SHALL allow authorized staff to define the lead window (in minutes prior to `starts_at`) when proctor door check-in unlocks.

#### Scenario: Early door check-in within configured lead window
- **WHEN** `door_checkin_lead_minutes` is set to `30`
- **THEN** proctors can start recording attendance 30 minutes prior to the scheduled exam start time.

### Requirement: Absence Rate Warning Alerts
The system SHALL evaluate session attendance rates against a configured threshold and highlight rooms exceeding acceptable absence rates on the Test Administrator monitoring dashboard.

#### Scenario: High absence rate triggers alert banner
- **WHEN** a session with 40 assigned examinees has 12 no-shows (30% absence rate) and the warning threshold is set to 20%
- **THEN** the session card displays an "Elevated Absence Alert: 30% No-Shows" badge.
