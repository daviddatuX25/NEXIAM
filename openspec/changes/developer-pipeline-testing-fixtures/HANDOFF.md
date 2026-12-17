# Developer Testing Fixtures & Pipeline Scenarios HANDOFF

## Overview
This change establishes a persistent **Cohort Ladder** across all eight stages of the admission-to-enrollment lifecycle, dynamic time-shifting tools (`demo:touch`, `demo:warp`), and scheduled background crons (`notifications:send-exam-reminders`, `sessions:auto-close`).

Developers can test any stage in 1 step without running preceding stages or fighting overnight session expiration.

---

## 1. Staff Test Accounts (Password: `password`)

| Role | Email | Target Feature Surfaces |
|---|---|---|
| **Guidance Counselor (Test Admin)** | `guidance.counselor@nexiam.test` | `/exams/sessions`, `/exams/grading`, `/consultation`, `/knowledge` |
| **Registrar Clerk** | `registrar.clerk@nexiam.test` | `/admissions` (intake review/accept), `/enrollment` (signed slip stamp) |
| **Guidance Clerk (Proctor)** | `guidance.clerk@nexiam.test` | `/exams/monitoring`, `/proctor` (active exam conduct & attendance) |
| **Guidance Support (Proctor)** | `guidance.support@nexiam.test` | `/exams/monitoring` (proctor conduct & submission verification) |
| **Program Head (Nursing)** | `program.head.bsn@nexiam.test` | `/program-head/roster` (program applicant view & follow-ups) |
| **HR Administrator** | `hr.admin@nexiam.test` | `/staff` (personnel management & role assignment) |

---

## 2. Cohort Ladder Test Applicants (`/applicant/login`, Birthdate: `2003-01-01`)

| Stage | Milestone Name | Access Key | Target Screen / Test Scenario |
|---|---|---|---|
| **1. Review** | Pending Intake Review | `REVW-DEM1` | Registrar `/admissions`: Test applicant verification, accept, dismiss, and intake grade edits. |
| **2. Reservation** | Slot Booking | `RESV-DEM1` | Portal `/applicant/schedule`: Accepted applicant with open calendar; test self-booking into `EX-STAGE-RESV`. |
| **3. Seating** | Staff Session Assign | `SEAT-DEM1` | Guidance `/exams/sessions`: Accepted unassigned pool; test manual staff seat assignment into `EX-STAGE-SEAT`. |
| **4. Conduct** | Live Exam Conduct | `EXAM-DEM1` | Proctor `/exams/monitoring`: Assigned to active session `EX-STAGE-LIVE` spanning `now()`; test QR scanning and attendance. |
| **5. Grading** | Open Grading Session | `GRAD-DEM1` | Guidance `/exams/grading`: Closed session `EX-STAGE-GRAD`; test item scoring, validation, and finalization blocks. |
| **6. Advice** | Consultation Decision | `CONS-DEM1` | Guidance `/consultation`: Scores finalized; test decision entry (approve/deny), result sheet prep, and release mode. |
| **7. Program** | Program Acknowledgment | `POOL-DEM1` | Portal `/applicant/portal`: Released online with Guidance advised default ✦; test one-click choice acknowledgment. |
| **8. Enroll** | Registrar Enrollment | `ENRL-DEM1` | Registrar `/enrollment`: Program locked; test signed slip verification, follow-up flags, and stamp enrolled. |

---

## 3. Developer CLI Commands

```bash
# 1. Seed or replenish all 8 cohort stages idempotently (safe to run anytime)
docker compose exec -T app php artisan demo:seed-pipeline

# 2. Replenish only ONE stage cohort if you consumed its test applicants
docker compose exec -T app php artisan demo:stage reservation
docker compose exec -T app php artisan demo:stage grading

# 3. Morning touch (<0.5s): shifts all demo sessions relative to real-time now() so nothing expires
docker compose exec -T app php artisan demo:touch

# 4. Instant timeline warp: set up countdown or auto-close conditions for testing
docker compose exec -T app php artisan demo:warp EX-STAGE-RESV --stage=tomorrow   # ready for 24h reminder
docker compose exec -T app php artisan demo:warp EX-STAGE-RESV --stage=soon       # ready for 1h reminder
docker compose exec -T app php artisan demo:warp EX-STAGE-RESV --stage=in-progress # live conduct
docker compose exec -T app php artisan demo:warp EX-STAGE-RESV --stage=ended      # ready for auto-close sweep

# 5. Trigger scheduled exam reminders (inspect bell in portal or emails at http://localhost:18025)
docker compose exec -T app php artisan notifications:send-exam-reminders --window=24h
docker compose exec -T app php artisan notifications:send-exam-reminders --window=1h

# 6. Trigger scheduled session auto-close (D-040)
docker compose exec -T app php artisan sessions:auto-close --grace=15
```

---

## 4. Recreate from Scratch

```bash
cd system
docker compose exec -T app php artisan foundation:reset --force
docker compose exec -T app php artisan demo:seed-pipeline
```

All 8 cohorts, demo rooms, active sessions, and grading pipelines are populated and ready for immediate testing.
