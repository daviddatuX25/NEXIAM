# Tasks: Exam Monitoring Live-Ops, Modular QR, & Offline Fallback

## 1. Specification & UI Lab Prototyping
- [x] 1.1 Draft OpenSpec proposal, design, and capabilities for `exam-monitoring-offline-fallback`
- [ ] 1.2 Update UI Design Lab (`ui-design-lab.html` Section 4) with real-time telemetry strip, QR door scanner simulation, session start/close lifecycle controls, bulk submit, spatial seating desk map, and offline outbox status badge
- [ ] 1.3 Visually inspect UI Design Lab across desktop and tablet viewports via headless Puppeteer browser
- [ ] 1.4 Solicit pre-review feedback on UI Lab design before proceeding to real system implementation

## 2. Backend Domain Actions & Authoritative Telemetry
- [ ] 2.1 Refactor `MonitoringRosterQuery::sessionsFor` to compute authoritative attendance and submission counts from database records instead of mock percentages
- [ ] 2.2 Implement `StartExamSession` domain action (`published` $\to$ `in_progress`), audit logging, and `exam.session_started.v1` notification dispatch
- [ ] 2.3 Implement `RecordExamSubmissionBulk` domain action to submit all attending candidates in a single transaction
- [ ] 2.4 Wire `POST /exams/sessions/{session}/start` and `POST /exams/sessions/{session}/monitoring/submissions/bulk` routes and controllers

## 3. Frontend Live-Ops & Modular QR Integration
- [ ] 3.1 Update `MonitoringIndex.svelte` to render live telemetry with total submitted papers and status indicators
- [ ] 3.2 Add `Scan QR Check-In` button to `Monitoring.svelte` header, opening `ApplicantScanModal` with preselected session context
- [ ] 3.3 Implement instant auto-match and attendance recording in `Monitoring.svelte` when an applicant QR is scanned
- [ ] 3.4 Add `Start Session` and `Close Session` lifecycle buttons and confirmation dialogs to `Monitoring.svelte`
- [ ] 3.5 Add `Submit All Present` button and bulk confirmation dialog to `Monitoring.svelte`
- [ ] 3.6 Add spatial seating arrangement grid view toggle showing desk positions and assigned booklet sets

## 4. Configurable Monitoring Policies & Notifications
- [ ] 4.1 Create `config/examination.php` policy configuration for reminder windows, auto-close grace periods, door opening windows, and absence alert thresholds
- [ ] 4.2 Update `SendExamRemindersCommand` to dynamically read configured reminder windows
- [ ] 4.3 Update `AutoCloseExamSessionsCommand` to read configured grace periods
- [ ] 4.4 Add settings controls in Setup for staff to adjust monitoring thresholds

## 5. Offline Proctoring PWA & Durable Outbox
- [ ] 5.1 Implement client-side IndexedDB session caching and outbox storage (`lib/offline-outbox.js`)
- [ ] 5.2 Add offline detection and queue mutations when network is disconnected
- [ ] 5.3 Implement automated and manual outbox drain/sync upon network reconnection
- [ ] 5.4 Display offline status badge and pending queue count in `Monitoring.svelte`

## 6. Verification & Automated Testing
- [ ] 6.1 Unit and Feature tests for `StartExamSession`, bulk submission, and real telemetry queries
- [ ] 6.2 Browser test covering QR door check-in, bulk submit, and session lifecycle transitions
- [ ] 6.3 Verify seeder-per-phase commands (`demo:stage conduct`, `demo:warp`, `demo:touch`)
