# NEXIAM Stakeholder Beta Demo Guide

## Purpose

This runbook prepares a repeatable, stakeholder-safe walkthrough of the NEXIAM admissions-to-enrollment lifecycle.

The demo intentionally covers:

- institutional readiness;
- application intake and registrar review;
- exam scheduling and applicant booking;
- live examination-room monitoring;
- result preparation and consultation scheduling;
- result release and applicant counseling; and
- registrar pre-enrollment and program-head visibility.

The OMR capture/scoring walkthrough is intentionally excluded. The current seeded OMR records are synthetic support fixtures, not proof that the production answer-sheet capture and scan-to-score path is ready.

## Environment

- Base URL: `http://localhost:18000`
- App container: `nexiam-system-app-1`
- Demo accounts use password: `password`
- All data is synthetic and local-only.

## 1. Prepare the full demo dataset

This is a **full lifecycle guide**, not an exam-monitoring-only guide. The compound command prepares Phases 0 through 6 in one pass:

```bash
docker exec nexiam-system-app-1 php artisan demo:seed-pipeline
docker exec nexiam-system-app-1 php artisan db:seed --class='Database\Seeders\MonitoringDemoSeeder' --force
docker exec nexiam-system-app-1 php artisan demo:touch
```

Expected pipeline output:

```text
setup        26/26 checks   Ready
review       3 applicants   Ready
reservation  3 applicants   Ready
seating      3 applicants   Ready
conduct      3 applicants   Ready
grading      3 applicants   Ready
consultation 3 applicants   Ready
program      3 applicants   Ready
enrollment   3 applicants   Ready
```

`MonitoringDemoSeeder` adds the dedicated live-operations room `EX-MON-1` with two assignments, proctor duties, attendance, and submission state.

`demo:touch` realigns all dates relative to the current time:

- booking sessions: two days in the future;
- live sessions: currently active;
- closed sessions: in the past; and
- consultation slots: two days in the future.

### Re-seed one phase only

Use `demo:stage <phase>` when rehearsing or repairing one part of the presentation. The phase command is different from the timeline command `demo:warp ... --stage=...`.

```bash
docker exec nexiam-system-app-1 php artisan demo:stage 0
docker exec nexiam-system-app-1 php artisan demo:stage 1
docker exec nexiam-system-app-1 php artisan demo:stage 2
docker exec nexiam-system-app-1 php artisan demo:stage 3
docker exec nexiam-system-app-1 php artisan demo:stage 4
docker exec nexiam-system-app-1 php artisan demo:stage 5
docker exec nexiam-system-app-1 php artisan demo:stage 6
```

| Command | Phase | Presentation surface |
|---|---|---|
| `demo:stage 0` | Setup | `/setup` |
| `demo:stage 1` | Intake/review | `/admissions` |
| `demo:stage 2` | Scheduling/booking | `/exams/sessions` and `/applicant/schedule` |
| `demo:stage 3` | Conduct/monitoring | `/exams/monitoring` |
| `demo:stage 4` | Results/consultation | `/result-sheets` and `/consultation/sessions` |
| `demo:stage 5` | Release/counseling | `/consultation`, `/release`, `/applicant/portal` |
| `demo:stage 6` | Enrollment | `/registrar/enrollment-eligibility` and `/staff/programs/BSN` |

Run the full compound command before a stakeholder presentation. Use an individual `demo:stage N` only for a focused rehearsal.

### Do not use for the normal stakeholder reset

```bash
php artisan foundation:reset --force
```

That command is destructive: it drops and recreates the greenfield database, clears private storage, and invokes the complete default database seeder including OMR seeders. Use it only when an intentional full database reset is required.

The three idempotent commands above are the normal beta-demo refresh.

## 2. Accounts and applicant credentials

| Role | Login / access | Use |
|---|---|---|
| Guidance Counselor | `guidance.counselor@nexiam.test` / `password` | Setup, scheduling, monitoring administration, results, consultation, release |
| Proctor | `guidance.clerk@nexiam.test` / `password` | Live room monitoring and attendance/submission actions |
| Guidance Support | `guidance.support@nexiam.test` / `password` | Secondary proctor-duty visibility |
| Registrar Clerk | `registrar.clerk@nexiam.test` / `password` | Intake review and pre-enrollment |
| Program Head (BSN) | `program.head.bsn@nexiam.test` / `password` | Incoming enrolled roster and quota view |
| Review applicant | Access key `REVW-DEM1`, birthdate `2003-01-01` | Intake-stage applicant flow |
| Reservation applicant | Access key `RESV-DEM1`, birthdate `2003-01-01` | Self-booking flow |
| Staff-seated applicant | Access key `SEAT-DEM1`, birthdate `2003-01-01` | Staff-seat scheduling path |
| Program-pool applicant | Access key `POOL-DEM1`, birthdate `2003-01-01` | Released result and program-choice flow |

## 3. Phase-by-phase presentation

### Phase 0 — Institutional Setup and Season Readiness

**Account:** Guidance Counselor or Registrar Clerk  
**Start:** `http://localhost:18000/setup`

Walkthrough:

1. Open the Readiness Dashboard.
2. Show the `26/26` readiness checks passing.
3. Open institutional setup:
   - `/setup/cycles`
   - `/setup/rooms`
   - `/setup/aptitude`
4. Open exam preparation:
   - `/setup/exam-materials`
   - `/setup/result-templates`

Do not present OMR Studio as production-ready. It may be shown only as a visible roadmap surface if stakeholders ask about future answer-sheet authoring.

**Message:** The campus can prepare cycles, rooms, aptitude configuration, and result templates without database or IT intervention.

### Phase 1 — Application Intake and Registrar Review

**Account:** Registrar Clerk  
**Start:** `http://localhost:18000/admissions`

Walkthrough:

1. Open `/` and show the public institution and program cards.
2. Open `/apply` and show the digital intake flow, Form 138 grades, and privacy consent.
3. Open `/admissions` as Registrar Clerk.
4. Select `Rhea Reviewer` (`REVW-DEM1`).
5. Review GWA, English, Math, Science, and Filipino grades.
6. Click **Accept Application**.

**Message:** Intake becomes an auditable registrar decision rather than an unstructured paper handoff.

### Phase 2 — Exam Scheduling and Applicant Booking

**Account:** Guidance Counselor  
**Start:** `http://localhost:18000/exams/sessions`

Walkthrough:

1. Open the exam-session list.
2. Open `EX-STAGE-RESV`.
3. Show room capacity, seating arrangement, booking mode, date/time, and roster allocation.
4. Show the visual seating-layout preview.
5. Open `/applicant/login` in a second browser tab.
6. Sign in with `RESV-DEM1` / `2003-01-01`.
7. Open `/applicant/schedule`.
8. Select the available date and click **Confirm Reservation**.
9. Show the resulting permit/reservation state.

Use `SEAT-DEM1` to demonstrate the staff-seat path when needed.

**Message:** Scheduling is capacity-aware, race-condition-safe, and visible to both staff and applicants.

## 4. Reminder and notification rehearsal

Use `EX-MON-1`, the dedicated published monitoring fixture. It has assigned exam applicants and is the correct fixture for exercising the reminder command. `EX-STAGE-RESV` is a scheduling draft fixture and will scan with zero matching published sessions.

### 72-hour reminder

```bash
docker exec nexiam-system-app-1 php artisan demo:warp EX-MON-1 --stage=72h-reminder
docker exec nexiam-system-app-1 php artisan notifications:send-exam-reminders --window=72h
```

### 24-hour reminder

```bash
docker exec nexiam-system-app-1 php artisan demo:warp EX-MON-1 --stage=24h-reminder
docker exec nexiam-system-app-1 php artisan notifications:send-exam-reminders --window=24h
```

### 2-hour reminder

```bash
docker exec nexiam-system-app-1 php artisan demo:warp EX-MON-1 --stage=2h-reminder
docker exec nexiam-system-app-1 php artisan notifications:send-exam-reminders --window=2h
```

Expected rehearsal output:

- the command reports one published session in the selected scan window;
- the timeline is moved to approximately 72 hours, 24 hours, or 2 hours from now; and
- the command evaluates the configured in-app and mail delivery path.

Current limitation: the seeded applicant fixtures authenticate through access keys, not staff `User` records. The reminder scanner therefore finds `EX-MON-1`, but the current beta seed may dispatch zero delivery records because there is no matching applicant user row. Treat this as a command/readiness rehearsal, not a stakeholder-facing successful notification claim. Applicant notification recipient wiring is a separate follow-up from the OMR boundary.

For a real stakeholder notification demo today, use the existing staff notification bell after proctor assignment, session start, or room completion actions. Do not promise applicant reminder delivery until applicant notification recipients are seeded and verified.

### Door-open and live timeline states

```bash
docker exec nexiam-system-app-1 php artisan demo:warp EX-MON-1 --stage=door-open
docker exec nexiam-system-app-1 php artisan demo:warp EX-MON-1 --stage=live
```

Use these states to show the schedule/door-window transition. The `door-open` stage is approximately 20 minutes before start; it is not one of the configured 72h/24h/2h reminder windows.

### Restore the standard demo timeline

```bash
docker exec nexiam-system-app-1 php artisan demo:touch
```

Reminder delivery is idempotent per session, assignment, and window. Re-running the same window is expected not to create duplicate logical deliveries.

## 5. Phase 3 — Examination Conduct and Live Monitoring only

**Account:** Proctor or Guidance Counselor  
**Start:** `http://localhost:18000/exams/monitoring`

Use `EX-MON-1` for the dedicated monitoring demonstration. `EX-STAGE-LIVE` is also available from the phase pipeline.

Walkthrough:

1. Open the Campus Radar/monitoring list.
2. Select `EX-MON-1`.
3. Show the live session timer and start/end bounds.
4. Show the spacious spatial grid and front-of-room marker.
5. Show the combined roster `Status` column.
6. Demonstrate `Present`, `Submit`, and `Absent` actions.
7. Open **Close Room**.
8. If an unrecorded candidate exists, show the blocker explanation.
9. Use **Mark Unrecorded as Absent (No-Show)** when appropriate.
10. Confirm closure only after all attendance is recorded.

Do not open or present these paths as completed beta functionality:

- `/grading/omr`
- the OMR capture/review/scoring workflow;
- scan-to-score claims; or
- answer-sheet production readiness claims.

The current stage seed may create a finalized synthetic booklet so that foreign-key relationships and downstream result fixtures exist. That does not mean the stakeholder-facing answer sheet or physical scan-to-score workflow is complete.

**Message:** Room operations, attendance accountability, submissions, timing, and closeout are the beta-ready slice. OMR scoring is explicitly deferred.

## 6. Phase 4 — Result Preparation and Consultation Scheduling

**Account:** Guidance Counselor  
**Start:** `http://localhost:18000/result-sheets`

Walkthrough:

1. Open the result-sheet workspace.
2. Select the seeded finalized session.
3. Show the confidential result-sheet preview and watermark.
4. Open `/consultation/sessions`.
5. Show the consultation schedule for `CONS-DEM1`.

Treat the scores as synthetic downstream demo data. Do not describe them as the output of the unfinished OMR scan-to-score path.

**Message:** Results and consultation can be prepared as a controlled, confidential workflow after assessment decisions are available.

### Phase 5 — Result Release and Consultation Counseling

**Accounts:** Guidance Counselor, then applicant  
**Start:** `http://localhost:18000/consultation`

Walkthrough:

1. Record the counselor approval/recommendation.
2. Open `/release`.
3. Release the result under Online Mode.
4. Sign in at `/applicant/login` with `POOL-DEM1` / `2003-01-01`.
5. Show the released score card and the advised BSN program choice.
6. Click **Acknowledge & Confirm Choice**.
7. Show the reserved program quota state.

**Message:** Applicants receive a controlled result disclosure and an actionable counseling decision rather than an isolated score.

### Phase 6 — Post-Admission and Registrar Pre-Enrollment

**Accounts:** Registrar Clerk, then Program Head (BSN)  
**Start:** `http://localhost:18000/registrar/enrollment-eligibility`

Walkthrough:

1. Open the eligible list.
2. Select `Edward Enroller` (`ENRL-DEM1`).
3. Compare the signed physical slip with the digital program choice.
4. Click **Stamp Enrolling**, then **Stamp Enrolled**.
5. Sign in as Program Head.
6. Open `/staff/programs/BSN`.
7. Show incoming enrolled students and filled/remaining quota counts.

**Message:** The final paper-to-digital handoff remains auditable while program heads see cohort capacity without raw test sheets.

## 7. Recommended stakeholder narrative

Use this order:

1. **Readiness:** institution, cycle, rooms, scoring configuration, and templates.
2. **Intake:** applicant submits a structured record and Registrar accepts it.
3. **Scheduling:** Guidance creates the session and the applicant books a slot.
4. **Notifications:** warp the reservation session and send the 72h/24h/2h reminder windows.
5. **Conduct:** Proctor monitors the live room, records attendance, records submission, and closes the room safely.
6. **Results:** show the controlled result-sheet and consultation preparation surfaces using seeded downstream fixtures.
7. **Release:** counselor releases the result and the applicant confirms a guided program choice.
8. **Enrollment:** Registrar stamps enrollment and the Program Head sees the incoming roster/quota.
9. **Boundary:** state clearly that physical answer-sheet authoring/capture and OMR scan-to-score are not part of this beta demonstration.

## 8. Refresh checklist before a later demo

Run:

```bash
docker exec nexiam-system-app-1 php artisan demo:seed-pipeline
docker exec nexiam-system-app-1 php artisan db:seed --class='Database\Seeders\MonitoringDemoSeeder' --force
docker exec nexiam-system-app-1 php artisan demo:touch
```

Then confirm:

- setup reports `26/26 checks`;
- each pipeline stage reports `Ready`;
- `EX-STAGE-RESV` is the future booking fixture;
- `EX-STAGE-LIVE` and `EX-MON-1` are published/live fixtures;
- `EX-STAGE-GRAD`, `EX-STAGE-CONS`, `EX-STAGE-POOL`, and `EX-STAGE-ENRL` are completed downstream fixtures;
- the five staff accounts in the account table work; and
- the OMR route is omitted from the stakeholder script.

## Known beta boundary

The demo is ready to present the institutional lifecycle and live exam operations. It is not ready to claim production-grade answer-sheet generation, physical capture, OMR ambiguity resolution, or scan-to-score finalization. Keep those capabilities out of the stakeholder flow until the answer-sheet contract and physical verification path are complete.
