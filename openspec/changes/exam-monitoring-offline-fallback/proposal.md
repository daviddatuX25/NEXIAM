**Ownership supersession (2026-10-20):** The active bounded manual-attendance outbox and Proctor retirement cut is owned by `exam-monitoring-attendance-and-walkin-accommodation` §11, REQ-MON-007/008. This older broad plan is not a second implementation queue. Its service-worker/cold-start, offline submissions and client-timestamp post-close auto-repair claims are not delivered by that cut; post-close work is retained as a conflict for staff review. Historical tasks below are not completion evidence.

## Why

Exam monitoring during exam day conduct is currently an incomplete and brittle operational surface:
1. **Telemetry Inaccuracy:** The telemetry bar on `/exams/monitoring` computes present and absent counts via hardcoded mathematical multipliers (`* 0.92` and `* 0.08`) rather than querying authoritative `ExamAttendanceRecord` and `ExamSubmissionRecord` state.
2. **Missing Door QR Check-in:** Proctors stationed at classroom doors have no quick scanner on `/exams/sessions/{id}/monitoring` to scan examinee QR codes from printed test permits or mobile screens. Staff must manually hunt through tables.
3. **Missing Lifecycle Controls:** Proctors and Test Administrators cannot initiate `Start Session` (transitioning `published` to `in_progress`) directly from monitoring; session start actions were unrepresented in domain actions.
4. **Missing Bulk Submission:** Proctors must record booklet submissions row-by-row rather than having a one-click "Submit All Present" room submission action.
5. **Missing Spatial Seating Visualizer:** Proctors cannot visualize the physical classroom layout or confirm desk-to-booklet-set distribution (e.g., S01: Set A, S02: Set B).
6. **Network Vulnerability in Provincial Test Rooms:** Provincial test halls (such as ISPSC Tagudin campus) frequently suffer intermittent Wi-Fi or power outages. Proctors need an offline conduct roster that queues attendance and submissions locally in IndexedDB and replays them cleanly once reconnected.
7. **Hardcoded Notification Thresholds:** Reminder schedules (24h/1h) and auto-close grace periods (30m) are hardcoded in Artisan commands without a staff-configurable policy layer.

## What Changes

- **Live Telemetry Engine:** Replace mock multiplier math with authoritative database aggregations across active rooms, total scheduled, present examinees, absent no-shows, and submitted papers.
- **Modular QR Roster Check-In:** Connect the shared `ApplicantScanModal` component directly to `/exams/sessions/{id}/monitoring` with `preselect: { action: 'exam_attendance', session_id }`. Scanning an examinee immediately highlights their desk, verifies session eligibility, and records attendance.
- **Session Lifecycle Transitions:**
  - Add `StartExamSession` action (`published` $\to$ `in_progress`), audit logging (`exam.session_started`), and notification dispatch to proctors and test admins.
  - Expose `Start Session`, `Close Session`, and `Extend Session` directly on the monitoring detail view.
- **Proctor Bulk Submission:** Provide a "Submit All Present" action that transitions all present examinees without submissions to submitted in one transaction.
- **Spatial Desk Seating Map:** Add a visual room layout toggle to `/exams/sessions/{id}/monitoring` displaying desks in their grid matrix with desk label, examinee name, attendance badge, and Booklet variant (Set A / Set B).
- **Offline Conduct PWA & Durable Outbox:**
  - Cache room roster in IndexedDB via service worker.
  - Queue attendance and submission mutations into a client-side outbox with unique idempotency keys (`newIdempotencyKey()`).
  - Automatically replay queued mutations on network reconnect with deduplication.
  - Enforce server authority for session lifecycle (Start, Extend, Close cannot occur offline).
- **Staff-Configurable Monitoring Policies:** Introduce configurable thresholds for reminder countdown windows (e.g. 72h, 24h, 2h), auto-close grace periods (e.g. 15m, 30m, 45m), door check-in lead times (e.g. 30m), and absence alert thresholds (e.g. 20%).
- **Multi-State Mock Exam Seeding:** Provide robust pipeline seeders (`demo:stage conduct`, `demo:warp`, `demo:touch`) so developers and staff can rehearse mock exams across active, upcoming, and overdue states.

## Capabilities

### New Capabilities
- `exam-monitoring-live-ops`: Real-time authoritative telemetry, spatial seating layout visualization, session lifecycle transitions (`StartExamSession`, `CloseExamSession`, `ExtendExamSession`), and proctor bulk submission.
- `modular-qr-roster-checkin`: Door check-in scanning using the universal applicant QR locator, eligibility verification against room assignments, and zero-click attendance marking.
- `exam-monitoring-offline-fallback`: Offline conduct roster caching, IndexedDB mutation queuing, optimistic UI feedback, and durable outbox replay upon network restoration.
- `configurable-monitoring-thresholds`: Staff-adjustable policy configuration for exam reminder lead times, auto-close grace periods, door opening windows, and no-show alerts.

### Modified Capabilities
- None.

## Impact

- **Backend:** `ExamMonitoringController`, `MonitoringRosterQuery`, `StartExamSession`, `CloseExamSession`, `RecordExamSubmission`, `AutoCloseExamSessionsCommand`, `SendExamRemindersCommand`, and settings repository.
- **Frontend:** `MonitoringIndex.svelte`, `Monitoring.svelte`, `ApplicantScanModal.svelte`, `scan-modal.js`, and UI design lab (`ui-design-lab.html`).
- **Data Model:** `ExamSession` status transitions, `ExamAttendanceRecord`, `ExamSubmissionRecord`, and system monitoring thresholds configuration.
- **Developer Workflows:** `php artisan demo:stage conduct`, `demo:warp`, and `demo:touch` operate without constraint crashes or missing booklet/seating attributes.
