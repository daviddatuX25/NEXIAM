## ADDED Requirements

### Requirement: Modular Stage-Pinned Cohort Seeding
The system SHALL provide a modular seeding architecture that populates independent applicant cohorts pinned to each of the 8 pipeline stages (`review`, `reservation`, `seating`, `conduct`, `grading`, `consultation`, `program`, `enrollment`) using deterministic access keys and birthdate `2003-01-01`.

#### Scenario: Developer seeds the full cohort ladder
- **WHEN** the developer executes `php artisan demo:seed-pipeline`
- **THEN** applicant identities and attempts for all 8 stages are created or updated idempotently
- **AND** each cohort is left in its exact target state without advancing into downstream stages.

#### Scenario: Developer refreshes a single consumed cohort
- **WHEN** the developer executes `php artisan demo:stage reservation`
- **THEN** only the `reservation` stage cohort (`APP-RESV-*`) is reset to accepted status with unassigned sessions
- **AND** all other cohorts and applicant states remain untouched.

### Requirement: Relative Date Touch Command
The system SHALL provide a `demo:touch` command that shifts timestamps of all demo exam and consultation sessions relative to the current execution time (`now()`) without dropping tables or losing user progress.

#### Scenario: Developer touches expired demo sessions
- **WHEN** the developer executes `php artisan demo:touch`
- **THEN** future booking sessions have their `starts_at` updated to a future date
- **AND** conduct sessions have their timestamps updated so they span `now()`
- **AND** closed sessions remain in the past
- **AND** existing applicant reservations and test notes are preserved.

### Requirement: Timeline Warp Command
The system SHALL provide a `demo:warp` command to shift a designated session's timeline to specific testing stages: `tomorrow` (24h countdown), `soon` (45m countdown), `in-progress` (live conduct), or `ended` (overdue for close).

#### Scenario: Developer warps session to live conduct
- **WHEN** the developer executes `php artisan demo:warp EX-101 --stage=in-progress`
- **THEN** session `EX-101` has its `starts_at` updated to `now() - 30 minutes` and `effective_end_at` updated to `now() + 90 minutes`
- **AND** proctor conduct actions (attendance check-in and submission) become immediately actionable.

#### Scenario: Developer warps session to ended
- **WHEN** the developer executes `php artisan demo:warp EX-101 --stage=ended`
- **THEN** session `EX-101` has its `effective_end_at` updated to `now() - 15 minutes`
- **AND** the session becomes immediately eligible for automated or manual session closure.

### Requirement: Environment Safety Protection
Every `demo:*` command SHALL abort immediately with an error if executed in an environment other than `local` or `testing`.

#### Scenario: Demo command executed in production
- **WHEN** `php artisan demo:touch` is executed with `APP_ENV=production`
- **THEN** the command terminates with exit code 1 and outputs an error refusing to run outside local/testing.
