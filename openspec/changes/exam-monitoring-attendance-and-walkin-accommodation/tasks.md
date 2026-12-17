# Tasks: Exam Monitoring Attendance & Walk-in Accommodations

## 1. Domain Actions & Backend Slices
- [x] 1.1 Add `OUTCOME_VOID` to `ExamAttendanceRecord` and update `RecordExamAttendance` to support outcome corrections before session close.
- [x] 1.2 Refactor `CloseExamSession` to atomically auto-record `ExamSubmissionRecord` for all active `present` examinees lacking one, enforcing active seat allocation existence and auditing.
- [x] 1.3 Create `AccommodateApplicantExamSession` action with planning mutex, capacity checking, snapshot seat allocation, and tardy rescue from completed sessions.
- [x] 1.4 Implement `AccommodateApplicantRequest` FormRequest and controller endpoint in `ProctorDutyController` / `ExamMonitoringController`.
- [x] 1.5 Add `POST /exams/sessions/{session}/monitoring/assignments/{assignment}/attendance` route support for updating attendance outcomes before close.

## 2. Frontend Monitoring Interface Slices
- [x] 2.1 Simplify `Monitoring.svelte` attendance UX to single-click Present/Absent toggle and remove redundant per-row submission buttons.
- [x] 2.2 Add Void/Incomplete exception dialog in `Monitoring.svelte` for examinees who left without submitting.
- [x] 2.3 Implement "Accommodate Walk-in / Transfer" dialog in `Monitoring.svelte` with applicant search, source status preview, and reason selection.
- [x] 2.4 Update Close Room dialog copy and stats indicators to reflect automated closure submission reconciliation.

## 3. Verification & Testing
- [x] 3.1 Unit/Feature tests for `CloseExamSession` auto-submission reconciliation, missing-allocation rollback, and voided exclusion.
- [x] 3.2 Feature tests for `AccommodateApplicantExamSession`: open-session transfer, tardy rescue from completed session, full-capacity rejection, and prior-participation rejection.
- [x] 3.3 Controller feature tests for accommodation and attendance outcome updates.
- [x] 3.4 Full feature test run (`ExamMonitoringTest`, `GradingWorkflowTest`, `AutoCloseExamSessionsTest`).

## 4. Modernization, Card View, 12-Hour Time, Action Streamlining & Scanner Parity
- [x] 4.1 Project examinee `sex` in `MonitoringRosterQuery` for roster items and desk candidate payloads.
- [x] 4.2 Support fallback applicant reference code resolution, lock ordering, and structured outcomes (`ok`, `already_present`, `conflict`, `mismatch`) in `SessionQrCheckinAction`.
- [x] 4.3 Standardize time display to 12-hour AM/PM format (e.g. `10:20 AM`) across `MonitoringIndex.svelte` and `Monitoring.svelte`.
- [x] 4.4 Unbox `Monitoring.svelte` roster onto natural page canvas and integrate `SwitchableListView` with table view on desktop and responsive card view on mobile.
- [x] 4.5 Streamline actions to in-row/in-card `Present` and `Absent` buttons, moving secondary actions (`Void / Walkout`, `Accommodate Walk-in / Transfer`) into `ActionDropdown`.
- [x] 4.6 Implement instant client-side search by name/reference/seat and status filter chips (`All`, `Unrecorded`, `Present`, `Absent`, `Void`).
- [x] 4.7 Render male/female/neutral gender avatar badges in both table and card views.
- [x] 4.8 Overhaul QR door check-in modal with segmented Camera/Manual tabs, single-flight submission, tactile outcome feedback, and auto-rearm for rapid check-in.
- [x] 4.9 Add Pest backend tests and Vitest frontend tests; verify responsive layout at 390px and 1440px with 0px horizontal overflow.

## 5. Actual Start/Close Attendance Window (founder clarification 2026-10-15)
- [x] 5.1 Persist actual `started_at` without rewriting scheduled times or historical starts; retain actual `closed_at`.
- [x] 5.2 Align locked manual/QR attendance, evaluator, and practice projections with the actually running session.
- [x] 5.3 Hide attendance controls outside the actual window while retaining authorized Start access and the existing roster layout.
- [x] 5.4 Verify early-start, scheduled-end overrun, closure rejection, and frontend states; record runtime evidence and migration/demo instructions.

## 6. Monitoring refresh indicator simplification
- [x] 6.1 Remove redundant healthy auto-refresh helper text and duplicate green indicator, preserving the pulsing LIVE badge and paused/unavailable feedback.
- [x] 6.2 Verify existing monitoring search/polling interactions, compile and inspect the actual header; record evidence without changing polling cadence or data.

## 7. Duration-Anchored Start & Conduct Timing Cohesion (2026-10-17)
- [x] 7.1 Add `StartExamSessionRequest` and deepen `StartExamSession` + `ExamSession::scheduledDurationMinutes()` to anchor `effective_end_at = started_at + duration_minutes` when provided.
- [x] 7.2 Project `scheduled_duration_minutes` in `ExamSessionPresenter` and wall-clock `scheduled_date`/`scheduled_start_time`/`scheduled_end_time` in `ApplicantExamDayController`.
- [x] 7.3 Add Start Session duration confirmation modal and full date+time conduct display (`Started`, `Expected end`, `Closed`) in `Monitoring.svelte` and `Show.svelte`, and prevent UTC+8 shift on scheduled times in `Applicant/ExamDay.svelte`.
- [x] 7.4 Verify with focused Pest and Vitest regression tests, build production assets, sync the live `nexiam.dxtechph.online` mount, and repair `Batch-03`'s live `effective_end_at`.

## 8. Overtime Grace Warning & Self-Healing Overdue Reconciliation (2026-10-17)
- [x] 8.1 Extract `App\Examination\Actions\ReconcileOverdueExamSessions` and refactor `AutoCloseExamSessionsCommand` to delegate to it; wire on-demand overdue `in_progress` reconciliation into `ExamMonitoringController`, `ExamSessionController::show`, `ApplicantExamDayController`, and `ApplicantPortalProjection`.
- [x] 8.2 Add the Overtime Grace Warning Banner (`role="alert"`), remaining grace countdown (`MM:SS`), overtime-aware `Extend +15m` (`max(now, effective_end_at) + 15m`), and automatic reload on grace expiry in `Monitoring.svelte`.
- [x] 8.3 Verify with TDD Pest and Vitest tests, build production assets, sync the live `nexiam.dxtechph.online` mount, confirm `ExamSession 3` (`Batch-03`) auto-closes via domain logic, and commit.

## 9. Accidental Start Revert & Zero-Attendance Early-Start Recovery (2026-10-17)
- [x] 9.1 Implement `RevertStartedExamSession`, `RevertStartedExamSessionRequest`, and `POST /exams/sessions/{session}/revert-start`; update `ReconcileOverdueExamSessions` to revert unattended premature starts whose scheduled `starts_at` is still in the future.
- [x] 9.2 Add `Revert to Published` confirmation dialog on `Monitoring.svelte` when `session.status === 'in_progress'` and zero attendance is recorded.
- [x] 9.3 Verify with TDD Pest and Vitest tests, run two-axis code review, build and sync live assets, and commit.
## 10. Attendance-Only Monitoring Presentation (founder clarification 2026-10-19)
- [x] 10.1 Remove submission labels, counts, status columns, and sorting from the monitoring hub and per-session views while retaining attendance indicators and session lifecycle actions.
- [x] 10.2 Preserve close-time submission reconciliation and safety guards; add frontend regressions and update this handoff and the master checkpoint.

## 11. Test Administrator-only conduct and truthful offline attendance (founder-approved 2026-10-20)
- [x] 11.1 Retire active Proctor assignment/revocation, duty authorization and UI/capability/notification callers; preserve historical rows and existing institution/workspace scope.
- [x] 11.2 Add authorized baseline-checked offline attendance replay with immutable payload-bound execution receipts and atomic audit; reject closed sessions and intervening changes without data loss.
- [x] 11.3 Integrate actor/session-scoped IndexedDB manual attendance outbox, truthful connection/pending/conflict status and safe reconnect behavior; keep lifecycle/QR/transfers online-only.
- [x] 11.4 Verify focused authorization/replay/outbox regressions and actual compiled online→offline→attendance→reconnect browser behavior on isolated demo data; update credentials, limitations and master checkpoint.

Acceptance is bounded to implemented source and isolated current-source browser proof in HANDOFF. No successful final production build, public asset rollout, offline cold-start/reload, or whole-suite pass is claimed.

## 12. Operational Flexibility, Attendance Printing, Multi-Session Batch Creation & Default Auto-Distribute
- [x] 12.1 Auto-Close Safeguard (D-040 Narrow Amendment): Update `ReconcileOverdueExamSessions` to exempt published sessions with active registered candidates (`activeAssignments->isNotEmpty()`) from auto-cancellation and fake no-show records.
- [x] 12.2 Wall-Clock Independence & Duration Anchor: Update `StartExamSession` to permit late starts by authorized Test Administrators without conduct window rejections, anchoring `effective_end_at` from `started_at + scheduledDurationMinutes()`.
- [x] 12.3 Auto-Distribute Default ON: Update `Create.svelte` form default to `auto_assign_enabled: true` while preserving manual schedule test compatibility.
- [x] 12.4 Preserve Automation Preferences: Remove forced `auto_assign_enabled = false` writes from `PublishExamSession`, `OpenExamSessionReservation`, and `CloseExamSessionReservation`.
- [x] 12.5 Single Attendance Roster Print on Monitoring: Mount `<PrintDocumentsSlot slotKey="exam_session_show" sessionId={session.id} />` in `Examination/Monitoring.svelte` top action bar.
- [x] 12.6 Bulk Attendance Roster Printing: Add multi-select checkboxes and "Print Rosters" button to `Examination/Index.svelte` and `MonitoringIndex.svelte`; extend `DocumentPrintController` to accept `session_ids[]` and authorize Test Administrators specifically for `session_attendance_sheet`.
- [x] 12.7 Multi-Session Batch Creation Backend: Implement `CreateExamSessionBatchRequest`, `CreateExamSessionBatch` transactional action, and `POST /exams/sessions/batch` route.
- [x] 12.8 Multi-Session Batch Creation Frontend: Move batch generation out of `Examination/Create.svelte` to standalone `Examination/BulkCreate.svelte`, preserving parallel-room and sequential-time strategies with live capacity preview.
- [x] 12.9 Post-Close Attendance Reinstatement Backend: Implement `ReinstateGradingAttendanceRequest`, `ReinstateGradingAttendance` action (`POST /scoring/sessions/{session}/assignments/{assignment}/reinstate-present`), atomically restoring assignment, updating attendance to Present, and creating submission record.
- [x] 12.10 Post-Close Attendance Reinstatement Frontend: Add "Attendance Corrections / Excluded" drawer in `GradingSession.svelte` with 1-click reinstatement and reactive grading roster refresh.
- [x] 12.11 Focused Pest & Vitest Verification: Add backend unit/feature tests and frontend responsive (390px/1440px) tests covering the 5 slices without regression.

## 13. Multi-Date Bulk Preview, Truthful Attendance Printing & Template Handoff (founder-approved 2026-10-28)
- [x] 13.1 Inclusive date range: Expand each configured daily batch/parallel room across all dates in the inclusive range, preserve date-major submission order, preserve existing single-day room-code suffixes, generate unique date-qualified codes for multi-day ranges, enforce the server's 50-session maximum, and show dates in the Table preview.
- [x] 13.2 Compact unified calendar preview: Use container-aware tile columns in Bulk Create; show time, room, code, truthful simple-capacity maximum, and row errors in the same DateStrip/tile anatomy as Scheduling without clipped labels or duplicate capacity.
- [x] 13.3 Empty attendance roster: Preflight identifies empty published exam sessions (including codes in a bulk selection); direct render returns 422 before PDF/PrintJob creation; the modal displays an explicit empty state and does not expose cached output after a denied preflight.
- [x] 13.4 Truthful seat projection: Do not synthesize `Seat N` for simple-capacity sessions; emit both seat aliases as null or the actual active physical-seat label for assigned seating, including the direct-render merge path.
- [x] 13.5 Ordinary booklet behavior & source handoff: Ordinary Monitoring already hides the distribution action unless the frozen session requires multiple Sets. Stage the exact active live DOCX privately for founder editing; preserve the active source/seeder until the founder returns the redesigned background-and-overlay template, which must use supported `examinees.*` bindings and omit the default Booklet column.
- [ ] 13.6 Founder-owned DOCX activation: After the founder returns the edited source, validate its background/overlay layout and supported repeater bindings, create a checksum-addressed new report-template revision, and activate it without overwriting the preserved source or historical template record.
- [x] 13.7 Public release: Built from the exact source mounted in the live app plus only scoped source changes, published additive assets, and verified authenticated live Bulk Create at desktop/mobile. No unrelated workspace edits, database mutations, or template changes were published.

## 14. Calendar-default Exam Monitoring hub (founder-approved 2026-10-28)
- [x] 14.1 Add the shared Calendar/DateStrip/Session Tile view to both Monitoring hub tabs, default to Calendar, keep Auto/responsive, Table, and Cards selectable, and route tile actions to the existing session monitor without changing filters, polling, authorization, or history pagination.
- [x] 14.2 Add focused frontend behavior coverage and verify active/history navigation, empty/denied/offline states, filters, pagination, and desktop/mobile rendering; update the handoff and master checkpoint without changing exam data or publishing unrelated system work.

## 15. True month calendars across Exam Scheduling, Monitoring, and Release Day (founder request 2026-10-29; planned)
- [x] 15.1 Trace and contract: implement only after reviewing design §15 and REQ-MON-013; record matching legacy/no-legacy dispositions, existing route/query contracts, capability/scope and unchanged actions for all three surfaces. No code unless projection and page-state gates are satisfied.
- [ ] 15.2 Shared month-calendar behavior: add true month grid, date navigation and local date selection; desktop month + selected-date sessions side by side; mobile in-place inner view with accessible return navigation. Preserve caller’s current view choices/defaults and avoid local calendar state changing query or issuing requests.
- [ ] 15.3 Truthful session time groups: sort selected-date rows chronologically and group using a real start/end range only when both exist; Release Day’s `scheduled_at` becomes a start-time label with no inferred end; missing time remains “Time not specified”. Add unit coverage for end-time truthfulness, start-only sessions, null times, same-time ordering, date boundaries and month navigation.
- [ ] 15.4 Exam Scheduling + shared Bulk Create consumer: retain supplied rows, filters, page-wide selection, source IDs, pagination, row links, print/bulk/status actions; calendar cannot claim beyond the loaded result page. Preserve canonical date-major generated preview rows, exact count/50 cap, source_index and error mapping across preview Calendar/Table; add frontend and behavior regressions.
- [ ] 15.5 Monitoring: upgrade month presentation on Active Conduct and Conduct History without disturbing Test Administrator capability/institution/workspace gates, filter semantics, polling, offline stale labels, selected-date state, existing links, current-page-only history and pagination. Add focused projection/authorization/pagination assertions and frontend tests.
- [ ] 15.6 Release Day Scheduling: add Calendar to existing `Consultation/ConsultationSessions.svelte` Auto/Table/Cards choices over the same already-scoped/filtered loaded rows; preserve sort/search/status/cycle filters, selected-session identities, Create/Edit/detail navigation, command authorization and page_state/empty/error/denied states. Ensure month rendering never supplies an end/duration, new query, route, capability or session mutation.
- [ ] 15.7 Verify with focused PHP/Vitest tests and desktop/mobile browser cases for side-by-side/in-place layouts, dates with multiple sessions, no sessions, denied/error/stale states, existing filters/selections/actions/navigation, Bulk Create row parity and truthful start-only release times. Record evidence/limitations in the existing HANDOFF and master checkpoint; do not close feature tasks on source-only inspection.

## 16. Bulk Create naming, defaults, and repeatable Parallel Rooms (founder-approved 2026-10-30)
- [x] 16.1 Default Bulk Create to the server-provided active Academic Year and Dedicated per Batch; keep alternative years/strategies available and preserve a manually entered optional prefix across year changes. Add behavior coverage for active/no-active defaults and recommendation changes.
- [x] 16.2 Generate standalone `Batch-##` codes from the selected-year suggestion, support an empty optional extra prefix and date-qualified `Batch-YYYYMMDD-##` codes, and extend code suggestions to recognize date-qualified unprefixed codes. Preserve existing server uniqueness validation and canonical-row error mapping; add regression coverage for one-day, multi-date, prefix, and existing-code collision cases.
- [x] 16.3 Add repeatable Parallel Rooms time windows applied across all selected rooms; verify date → window → room expansion, stable row identities, correct count, preview/POST parity, and the 50-session hard limit.
- [x] 16.4 Run focused backend/frontend checks and an authenticated desktop/mobile Bulk Create smoke of the defaults, naming, multiple parallel windows, preview, and errors. Record actual seed credentials/recreate steps, expected state, URLs, evidence, and limitations in HANDOFF and the master checkpoint; do not claim unexercised cases.



## 17. Publication-bound interval integrity — isolated source repair
- [ ] 17.1 Verify the actual publication transaction captures exact scheduled start/end with scope/publication/revision identity in independent nullable `published_schedule_snapshot`, preserving the original closed notification-policy decoder and all existing policy values. Bind/apply only the exact additive migration before source activation, with no backfill; retain its column on source-only rollback.
- [ ] 17.2 Verify canonical ICAT/Schedule resolution separates 08–11 published times from 07–10 actual conduct, handles scheduled versus live extensions, fences unpublish/republish and rejects malformed/foreign/stale bindings.
- [ ] 17.3 Verify unstarted legacy read-only fallback and started/completed unknown-interval Guidance/permit hold plus truthful printable combined/staff copies. Focused regressions added; parent-run tests, compiled UI/PDF acceptance and release evidence remain open. Shared release HANDOFF/master checkpoint are parent-owned.

- [ ] 17.4 Verify Publish→early Start with a different conduct duration→Revert restores the exact frozen published end and permit while retaining snapshot identity, locks/version checks and the no-conduct-evidence prohibition. Source/regression added; no agent-run checks.

- [ ] 17.5 Verify legacy start reversal records only publication/scope-bound unavailable provenance (no invented times/policy), remains held through extension, and recovers only on explicit current-schedule publication; verify both existing and absent notification-policy snapshots. Writer audit and regressions added, parent execution remains open.

- [ ] 17.6 Verify new Start preserves known unstarted legacy 08–11 times before 07:00/90-minute conduct, with honest pre-conduct capture time/version, null unknown publication version and unchanged policy fallback. Existing snapshots/holds/malformed entries must remain untouched; already-started legacy stays held. Verify reversal/extension of honest legacy capture. Source/regressions added; parent execution pending.

- [ ] 17.7 Verify the exact additive `2026_11_01_120000_add_published_schedule_snapshot_to_exam_sessions_table.php` operation against the isolated and intended target identities before activation; verify null legacy rows, unchanged incumbent notification-policy decoding, no backfill and source-only rollback retaining the column. Migration source added, not executed.
