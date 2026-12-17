## Context

NEXIAM's admission-to-enrollment lifecycle consists of eight interdependent stages: intake, registrar review, exam scheduling, exam conduct/proctoring, grading/scoring, consultation/advice, program choice/pool acknowledgment, and registrar enrollment.

Currently, developers and automated tests encounter two major impediments:
1. **Single-Applicant Progression Bias:** Seeders push synthetic applicants to the terminal state of their specific feature (e.g. `AdmissionSupportDemoSeeder` finishes all applicants to `enrolled`). This leaves upstream waiting queues (like pending review, open reservation, or unscored grading) completely empty. Testing any intermediate stage requires running multiple prior steps or writing throwaway tinker scripts.
2. **Overnight Timestamp Decay:** Seeded sessions use static relative times evaluated once at seed execution (e.g. `now()->subHours(2)`). By the next morning, `starts_at` and `effective_end_at` have aged out into the past, violating domain invariants for active conduct, QR check-in, or reservation availability.
3. **Missing Legacy Scheduled Crons:** Legacy's scheduled 24h/1h exam reminder notifications and session auto-close (D-040) were deferred during foundation migration, forcing manual workarounds to test reminder-dependent UI.

## Goals / Non-Goals

**Goals:**
- Provide a persistent, stage-pinned **Cohort Ladder** (`APP-REVW-*`, `APP-RESV-*`, `APP-SEAT-*`, `APP-EXAM-*`, `APP-GRAD-*`, `APP-CONS-*`, `APP-POOL-*`, `APP-ENRL-*`) so every stage is immediately testable without prerequisite steps.
- Make all stage seeders modular and independently runnable (`demo:stage <stage>`) with strict idempotency.
- Provide a 1-second date bumper (`demo:touch`) that shifts test session timelines relative to current real-time `now()` without resetting the database or destroying user test records.
- Provide a session timeline warper (`demo:warp <code?> --stage=<...>`) to instantly set up countdowns (`tomorrow`, `soon`), live conduct (`in-progress`), and post-conduct (`ended`) scenarios.
- Implement production-grade `notifications:send-exam-reminders` using the existing transactional `NotificationIntentDispatcher` with deterministic deduplication.
- Implement production-grade `sessions:auto-close` adhering to GF-13 D-040 and D-075.

**Non-Goals:**
- Replacing existing feature-specific deep seeds (e.g. `OmrDiagnosticDemoSeeder` which focuses on raw OMR geometry).
- Modifying production database constraints or authorization rules.
- Allowing `demo:*` commands to execute in production environments.

## Decisions

### 1. Stage-Pinned Cohorts via `config/seed.php` Registry
- **Decision:** Define fixed applicant profiles, access keys, and birthdates in `system/config/seed.php` grouped by stage.
- **Rationale:** Hardcoding keys in scattered seeder classes led to drift and memory fatigue. Centrally registered keys (all birthdate `2003-01-01` per D-085) give developers an instant, predictable lookup table.
- **Alternatives Considered:** Generating randomized Faker applicants on the fly. Rejected because reproducible browser and manual QA testing requires known, fixed access keys.

### 2. Granular Stage Actions Composed into `demo:seed-pipeline`
- **Decision:** Encapsulate each stage's seeding logic into dedicated classes under `system/app/Testing/Seeders/Stages/` (e.g. `SeedIntakeReviewStage`, `SeedReservationStage`, `SeedConductStage`, etc.), invoked either en-masse by `demo:seed-pipeline` or individually by `demo:stage <name>`.
- **Rationale:** If a developer consumes the `APP-RESV-*` cohort by testing booking, they can refresh just that stage with `php artisan demo:stage reservation` in under 1 second rather than wiping the database.
- **Alternatives Considered:** A monolithic seeder. Rejected because monolithic seeders cannot selectively replenish consumed cohorts without side effects.

### 3. Timestamp Relative Anchoring and `demo:touch` SQL Shift
- **Decision:** Store session creation anchors and provide `demo:touch` to execute atomic SQL date updates:
  - Upcoming booking sessions: `starts_at = now()->addDays(2)->setTime(9, 0)`, `effective_end_at = starts_at + 2h`.
  - In-conduct sessions: `starts_at = now()->subMinutes(30)`, `effective_end_at = now()->addMinutes(90)`.
  - Closed/grading sessions: `starts_at = now()->subHours(3)`, `effective_end_at = now()->subHours(1)`.
- **Rationale:** Executing an update query on demo sessions takes < 0.2 seconds and preserves all applicant records, assignment rows, and test notes.
- **Alternatives Considered:** Manipulating the system clock (`faketime` or Carbon test clocks). Rejected because server-wide clock shifts corrupt token expiry, queue heartbeats, and database audit trails.

### 4. Transactional Reminder Dispatch via `NotificationIntentDispatcher`
- **Decision:** `notifications:send-exam-reminders` evaluates sessions within defined windows (e.g. 24 hours ± window buffer, 1 hour ± window buffer) and dispatches `exam.reminder.v1` through `NotificationIntentDispatcher`.
- **Deduplication:** The event ID is computed as `hash('sha256', "exam.reminder:{$sessionId}:{$attemptId}:{$window}")`. Re-running the command within the same window is an idempotent no-op.
- **Rationale:** Reuses Greenfield's existing transactional outbox, in-app bell, and Mailpit email pipeline rather than introducing legacy ad-hoc notification loops.

### 5. Auto-Close Consolidation (D-040 / D-075)
- **Decision:** `sessions:auto-close` scans published or in-progress sessions where `effective_end_at < now() - grace_period`. It invokes the shared `CloseExamSession` domain action.
- **Behavior:** Sessions with zero attendance records transition to `cancelled`. Sessions with attendance transition to `completed` and open the `GradingSession` once.
- **Rationale:** Ensures automated closure and manual closure share identical domain logic, audit logs, and side effects.

### 6. Environment Safety Guard
- **Decision:** Every `demo:*` command asserts `app()->environment(['local', 'testing'])` and aborts immediately if executed in `production` or `staging`.
- **Rationale:** Prevents synthetic cohorts or test session alterations from ever corrupting live data.

## Risks / Trade-offs

- **Risk: Room Schedule Overlap on Date Shift:**
  - *Mitigation:* Demo rooms are partitioned by stage (e.g. `RM-STAGE-RESV`, `RM-STAGE-LIVE`, `RM-STAGE-GRAD`), preventing session overlap errors during date touch or warp operations.
- **Risk: Consuming Pinned Keys During Manual Testing:**
  - *Mitigation:* `demo:stage <name>` enables resetting a single stage cohort in < 1 second.
- **Risk: Reminder Outbox Spamming:**
  - *Mitigation:* Deterministic `event_id` hashing guarantees each applicant receives exactly one reminder per session per configured time window.
