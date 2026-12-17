# Specification: Exam Monitoring Attendance & Walk-in Accommodations

## ADDED Requirements

### Requirement: Single-Action Attendance Recording (REQ-MON-001)
Proctors and Test Administrators monitoring an actually started (`in_progress`, not closed) exam session SHALL be able to record examinee attendance with a single click between `present` and `absent`. The system SHALL allow correcting an attendance record prior to session closure. Publication alone SHALL NOT open attendance.

#### Scenario: Correct an attendance outcome before close
- **GIVEN** an authorized operator monitoring a started, unclosed session
- **WHEN** the operator records Present and then corrects it to Absent
- **THEN** the single attendance record reflects Absent with actor attribution and an audit event.

### Requirement: Automated Submission Reconciliation on Session Close (REQ-MON-002)
When an exam session is closed via `CloseExamSession` (either manually by staff or automatically via `sessions:auto-close`), the system SHALL atomically create an `ExamSubmissionRecord` for every active examinee marked `present` who does not yet have a submission record.
- The system SHALL verify that an active `ExamAssignmentSeatAllocation` exists for each present examinee before recording the submission.
- If any present examinee lacks an active seat allocation, closure SHALL fail closed with an explicit error.
- All automatically reconciled submissions SHALL be assigned unique, stable idempotency keys and recorded in the audit log.

#### Scenario: Close reconciles present examinees
- **GIVEN** all active examinees have attendance and present examinees have valid seat allocations
- **WHEN** the running session closes
- **THEN** missing submission records for present examinees are created atomically without duplicate submissions.

### Requirement: Exceptional Non-Submission (REQ-MON-003)
The system SHALL support an explicit `void` outcome in `ExamAttendanceRecord` for examinees who were present in the examination room but did not turn in a test paper (e.g., walkout, illness, disqualification).
- Examinees with `void` attendance SHALL NOT have an `ExamSubmissionRecord` created upon session closure.
- Examinees with `void` attendance SHALL be excluded from the `GradingRoster` and SHALL NOT block grading finalization.

#### Scenario: Void examinee does not become submitted
- **GIVEN** an examinee has a Void attendance outcome
- **WHEN** the session closes
- **THEN** no submission is inferred for that examinee and they remain excluded from the grading roster.

### Requirement: Exam-Day Applicant Accommodation (REQ-MON-004)
The system SHALL provide an authorized action (`AccommodateApplicantExamSession`) enabling staff to transfer an applicant into an active exam session:
- **Early Arrivals:** When an applicant is scheduled for a future or open session in the same academic cycle, staff MAY reassign them to the earlier session. The prior assignment and its active seat allocation SHALL be terminated atomically.
- **Tardy Arrivals:** When an applicant missed an earlier session that is now `COMPLETED` and was marked `absent`, staff MAY rescue the applicant into the current session. The system SHALL verify that the applicant has zero submission records or scoring history.
- **Snapshot Seat Allocation:** The system SHALL allocate the lowest unoccupied seat from the target session's frozen material snapshot and create an `ExamAssignmentSeatAllocation`.
- **Capacity Enforcement:** The system SHALL reject accommodation if room capacity or snapshot seat count is exhausted.
- **Audit Requirement:** The action SHALL record a mandatory reason category (`travel_distance`, `tardiness_consideration`, or `administrative_override`) and descriptive text.

#### Scenario: Rescue an absent candidate without prior participation
- **GIVEN** a candidate was absent in a completed earlier session and has no submission or scoring history
- **WHEN** authorized staff accommodates them into a target session with available capacity and a mandatory reason
- **THEN** the old assignment is terminated and the new assignment and snapshot seat allocation are committed atomically.

### Requirement: Actual Session Attendance Window (REQ-MON-005)
Founder clarification (2026-10-15) supersedes the scheduled door-check-in attendance window for this change.

- Successful `StartExamSession` SHALL capture `started_at` once and open attendance immediately, including authorized early starts. Existing start authorization and duty-based start restrictions SHALL remain unchanged.
- Scheduled `starts_at` and `effective_end_at` SHALL remain unchanged by manual start/close; actual closure SHALL retain `closed_at`. No historical start timestamp SHALL be invented.
- Manual attendance, QR check-in, evaluator preflight, and monitoring controls SHALL agree: attendance writes require `in_progress` and no `closed_at`, not a comparison against scheduled times.
- Before start and after completion/cancellation, Present/Absent, Void, QR check-in, and bulk attendance controls SHALL be hidden. The authorized Start action SHALL remain accessible to duty proctors before start.
- Session and assignment locks SHALL serialize attendance with closure, with the session locked first. Existing idempotent replay SHALL NOT duplicate writes.
- Standard close SHALL require an in-progress session. Existing scheduled auto-close/grace policy remains unchanged; an actual automatic close also ends attendance.

#### Scenario: Authorized early start
- **GIVEN** a published session scheduled beyond the door-check-in lead time
- **WHEN** an authorized Test Administrator starts it
- **THEN** the actual start is recorded, scheduled times are preserved, and both manual and QR attendance become available immediately.

#### Scenario: Actual close ends attendance
- **GIVEN** a started session, even beyond its scheduled end but not yet actually closed
- **WHEN** staff records attendance and closes the session
- **THEN** attendance succeeds before closure, actual close is recorded, and later new attendance writes fail without changing recorded outcomes.


### Requirement: Attendance-Only Monitoring Presentation (REQ-MON-006)
The Exam Monitoring hub and per-session monitor SHALL present attendance outcomes and room lifecycle state only. They SHALL NOT display individual submission labels, submission summary counts, submission-status history columns, submission-status sorting, or submission counts in monitoring assistant context. Existing close-time `ExamSubmissionRecord` reconciliation and Scoring handoff SHALL remain unchanged.

#### Scenario: Existing submissions do not change visible attendance status
- **GIVEN** a present examinee has a submission record or a historical session has submission-status data
- **WHEN** staff views the Exam Monitoring hub or a session in table, card, or spatial mode
- **THEN** the monitor presents attendance and room lifecycle states without displaying submission state.
#### Trace and bounded story
Legacy `Proctor/SessionRoster.svelte` and `SessionRosterController.php` → REWRITE disposition in `docs/legacy-reference/08-e2-connected-slice-trace.md` REQ-VS-006/007 → FR-013/015/033, NFR-010, GF-11/21 → this change task 5 → existing Monitoring table/card/spatial states → focused attendance and monitoring frontend regressions. Preserve roster layout, contextual duty authorization, audit attribution, and submission reconciliation; do not change Test Kit/scoring eligibility.

### Requirement: Test Administrator-only Exam Operations (REQ-MON-007)
The system SHALL authorize exam operations using existing Test Administrator capabilities and institution/workspace scope, without requiring per-session staff assignment. Historical Proctor duties SHALL NOT grant access. Active duty assignment/revocation controls SHALL be retired while historical duty rows and audit evidence remain unchanged. This requirement supersedes earlier Proctor authority references.

#### Scenario: Unassigned Test Administrator conducts a session
- **GIVEN** an authorized Test Administrator and an in-scope session without staff assignment
- **WHEN** they open monitoring and conduct the session
- **THEN** existing session state rules apply without a Proctor assignment prerequisite.

#### Scenario: Historical duty does not grant current access
- **GIVEN** a Guidance clerk without Test Administrator authority and an old duty row
- **WHEN** they request protected exam operations
- **THEN** access is denied and historical evidence remains retained.

### Requirement: Durable Offline Manual Attendance (REQ-MON-008)
An already-loaded running session SHALL support durable actor/session-scoped manual attendance capture during connection loss. The interface SHALL distinguish pending local outcomes from server-confirmed outcomes and show real pending/conflict counts in every roster view. Failed durable storage SHALL NOT be presented as saved. Lifecycle, transfers and server-resolved QR actions SHALL remain online-only. Cold-start/offline reload is outside this bounded cut.

#### Scenario: Connection loss and restoration
- **GIVEN** a loaded running roster with available IndexedDB
- **WHEN** the browser loses connectivity and staff marks attendance
- **THEN** the immutable command is stored locally, displayed as pending, and submitted once connectivity returns under the same authenticated actor.

#### Scenario: Intervening change or session closure
- **GIVEN** a queued command whose baseline changed or whose session closed
- **WHEN** reconnect replay reaches the server
- **THEN** the server returns a conflict without overwriting attendance or reopening the session, and the browser retains the command for explicit review.

#### Scenario: Retry or account switch
- **GIVEN** a command already applied or a browser now signed into another account
- **WHEN** replay is attempted
- **THEN** an exact authorized receipt replay causes no additional attendance write, and another account cannot replay the original actor's queue.
### Requirement: Multi-Date Bulk Session Generation (REQ-MON-009)

The standalone Bulk Create page SHALL accept an inclusive start date and end date. For each calendar date in that range, it SHALL generate every configured time-batch or room session in the selected propagation strategy. All calendar dates are included, including weekends; the system SHALL NOT infer holidays or silently skip dates. The server-provided `default_cycle_id` for the current institution's active Academic Year SHALL be selected on initial load when available; other offered years remain selectable, and the page SHALL NOT guess an inactive year from option order when there is no active default.

Generated codes SHALL use a standalone `Batch-##` sequence. For a one-day plan, the first row SHALL start from the selected Academic Year's existing session-code suggestion (for a new year, `Batch-01`) and subsequent rows SHALL use the next numbers. For a multi-day plan, that suggested daily row sequence SHALL repeat consistently on each date, with the date inserted into every code (for example, `Batch-20261030-01`); codes SHALL remain unique across the whole submitted batch. The optional extra prefix SHALL be a separate value that defaults to empty and, when supplied, SHALL be prepended to each complete generated code (for example, `Campus-Batch-01`). One-day codes SHALL NOT append the prior `-B01` or `-R11` strategy suffix. The selected-year recommendation SHALL account for existing unprefixed date-qualified Bulk Create codes so it does not suggest an already-used sequence. The existing maximum of 50 sessions per atomic batch SHALL be visible and enforced before submission.

The initial room propagation strategy SHALL be **Dedicated per Batch**. The existing Targeted Room, Dedicated per Batch, and Parallel Rooms strategies SHALL remain available. Parallel Rooms SHALL allow one or more time windows; each configured window SHALL expand across every selected room on every date. Generation and POST order SHALL remain date-major, then configured time-window order, then selected-room order. The canonical rows SHALL retain stable `source_index`, exact count, and source-row validation/error mapping regardless of preview layout.

#### Scenario: Active Academic Year and Dedicated per Batch are the initial defaults
- **GIVEN** an authorized staff member opens Bulk Create and the server supplies the institution's active Academic Year
- **WHEN** the page first renders
- **THEN** that Academic Year and Dedicated per Batch are selected, the other years and room strategies remain selectable, and changing years updates the untouched code recommendation.

#### Scenario: No active Academic Year is not replaced by an arbitrary option
- **GIVEN** the server supplies no active Academic Year
- **WHEN** the page first renders
- **THEN** the page does not silently select the first inactive year.

#### Scenario: Standalone code sequence and optional prefix
- **GIVEN** the selected year recommends `Batch-01`, three rows are configured for one date, and the optional prefix is empty
- **WHEN** the preview is generated
- **THEN** the session codes are `Batch-01`, `Batch-02`, and `Batch-03`, without strategy suffixes.
- **GIVEN** the same rows and an optional prefix `Campus`
- **WHEN** the preview is generated
- **THEN** the prefix is prepended (`Campus-Batch-01`, etc.) and manual prefix text is preserved when the Academic Year changes.

#### Scenario: Multi-date codes remain distinct and follow date-major order
- **GIVEN** two inclusive dates and two configured rows per date
- **WHEN** the preview is generated
- **THEN** the codes are `Batch-20261030-01`, `Batch-20261030-02`, `Batch-20261031-01`, and `Batch-20261031-02` in date-major order, with unique submitted codes and unchanged source indexes.

#### Scenario: Parallel windows expand across every selected room
- **GIVEN** two dates, two parallel time windows, and two selected rooms
- **WHEN** the preview is generated
- **THEN** it contains eight sessions in date → window → selected-room order, with the same simultaneous time for rooms within each window and unique codes.

#### Scenario: Reject an invalid or oversized range before submission
- **GIVEN** an end date earlier than the start date, or a date/strategy combination that exceeds 50 sessions
- **WHEN** the user reviews the preview
- **THEN** the page explains the problem and disables Create; it SHALL NOT truncate or submit a partial batch.

#### Scenario: Compact calendar preview remains legible in its actual container
- **GIVEN** the narrower sticky preview column or a mobile viewport
- **WHEN** Calendar is selected
- **THEN** every tile visibly shows the time range, room, code, and accurate capacity terminology without clipped time/status text or duplicate room-capacity labeling.


### Requirement: Truthful Empty Attendance-Roster Printing (REQ-MON-010)

The `session_attendance_sheet` print workflow SHALL NOT generate a placeholder roster or print job when the selected published exam session has no active in-scope examinees. Preflight SHALL show a direct “No examinees are assigned” message and the direct render endpoint SHALL enforce the same rule before creating a job or PDF. When a bulk session-roster request includes any empty session, it SHALL identify those sessions and create no partial output.

#### Scenario: Empty session cannot produce a fake roster
- **GIVEN** an authorized Test Administrator and a published session with zero active in-scope assignments
- **WHEN** the user preflights or directly requests the attendance sheet
- **THEN** the UI reports that no examinees are assigned and no placeholder-filled PDF or print job is produced.

#### Scenario: Mixed bulk roster selection is rejected truthfully
- **GIVEN** a bulk roster selection containing at least one published session with no active in-scope assignments
- **WHEN** the user requests the print
- **THEN** the response identifies the empty session code(s) and produces no partial set of roster PDFs.

#### Scenario: Simple-capacity roster does not invent physical seat labels
- **GIVEN** an attendance sheet for a frozen `simple_capacity` session
- **WHEN** its examinee rows are projected
- **THEN** no synthetic `Seat N` value is emitted; assigned seating may display only the seat label from the frozen active allocation.

### Requirement: Ordinary Monitoring Remains Set-Free (REQ-MON-011)

Ordinary Exam Monitoring and the attendance-sheet data contract SHALL NOT expose Booklet Set identifiers. The protected Booklet Distribution List SHALL remain available only when the selected session’s frozen material snapshot requires multiple Sets. The default attendance-sheet DOCX SHALL omit the Booklet column. The current active DOCX is founder-owned for visual redesign and SHALL NOT be replaced or reseeded until the founder supplies the revised source.

#### Scenario: Single-set session stays outside advanced booklet distribution
- **GIVEN** a simple-capacity or frozen single-set session
- **WHEN** an authorized Test Administrator opens Monitoring
- **THEN** the ordinary roster has no Booklet/Set values and the Booklet Distribution List is not offered.

#### Scenario: Multi-set history retains its guarded distribution path
- **GIVEN** a published session whose frozen snapshot requires multiple Sets
- **WHEN** an authorized Test Administrator opens Monitoring
- **THEN** the normal roster remains Set-free and the separately authorized, on-demand Booklet Distribution List remains available.

### Requirement: Calendar-First Exam Monitoring Hub (REQ-MON-012)

The Exam Monitoring hub (`/exams/monitoring`) SHALL show the shared Calendar/DateStrip/Session Tile view by default for both Active Conduct and Conduct History. Auto/responsive, Table, and Cards SHALL remain available. The calendar SHALL consume the existing filtered session projections; changing the layout or selected calendar date SHALL NOT submit a request or mutate exam data. Calendar date selection SHALL affect only which date group is displayed. Conduct History SHALL remain bounded to the current server-paginated `history_sessions.data` page.

Each calendar tile SHALL expose its existing session-monitoring destination (`/exams/sessions/{session}/monitoring`), labeled “Open Station” on Active Conduct and “Review Roster” on Conduct History. Tile status labels and variants SHALL reuse Monitoring’s state-aware projection, including explicit stale labels while offline. Existing authorization, page states, filters, polling, pagination, offline-stale indicator, and session conduct behavior SHALL remain unchanged.

#### Scenario: Active Conduct opens in Calendar and reaches the monitor
- **GIVEN** an authorized Test Administrator and active sessions on multiple dates
- **WHEN** the user opens `/exams/monitoring` on Active Conduct
- **THEN** Calendar is selected by default, the DateStrip groups the current active-session rows by date, and selecting a date shows only that date’s tiles
- **AND** each tile’s “Open Station” link opens that session’s existing monitoring route through normal Inertia navigation.

#### Scenario: Conduct History remains paginated in Calendar
- **GIVEN** an authorized Test Administrator viewing a page of Conduct History
- **WHEN** the user selects Conduct History
- **THEN** Calendar groups only the current `history_sessions.data` rows, the existing pagination controls remain available, and each tile’s “Review Roster” link opens that session’s existing monitoring route.

#### Scenario: Existing non-calendar layouts and filters remain usable
- **GIVEN** the hub has accepted search, room, date, or status filters
- **WHEN** the user selects Auto/responsive, Table, or Cards
- **THEN** the selected layout renders the same accepted session data, the filter state and polling behavior remain unchanged, and changing layout or selected calendar date does not trigger a hub request.

#### Scenario: Existing denied, empty, and offline states remain authoritative
- **GIVEN** the hub is denied, has no matching sessions, or has stale data while offline
- **WHEN** the user views or changes the layout
- **THEN** the existing denied/empty state or offline-stale indicator remains visible and the calendar does not invent sessions or present stale data as newly refreshed.

#### Trace and bounded story
Legacy `legacy_codebase/application/resources/js/Pages/Admin/TestScheduling/Monitoring.svelte` and `Admin/ExamSessionController::monitoring` provide a list-only table/card monitoring baseline; neither has a calendar. Add Calendar to the existing greenfield Monitoring hub while preserving its monitoring-specific states and the legacy list/card affordances. FR-014/FR-015 and GF-11 REQ-VS-007 remain the existing conduct context; this requirement adds no command, data projection, capability, or mutation. The read-only layout/date selection uses the existing `ExamMonitoringController::monitoringIndex` projection and Test Administrator scope. Verify Active Conduct, paginated History, existing filters, stale/empty/denied states, tile navigation, and 390px/1440px browser layouts.

### Requirement: Month Calendars for Staff Session Scheduling (REQ-MON-013)

Exam Scheduling (`/exams/sessions`), Exam Monitoring (`/exams/monitoring`), and Release Day Scheduling (`/consultation/sessions`) SHALL provide a genuine navigable month-grid Calendar view and a date-specific list of sessions. Calendar is an additional presentation over each page’s existing already-authorized row projection, not a replacement for the existing list/create/edit/detail workflows or other available views. On desktop, month grid and selected-date sessions SHALL appear side by side. On mobile, the month and date-specific session list SHALL be shown as an in-place inner view, with accessible navigation between them and no new route. Month/date selection is local presentation state and SHALL NOT change server query, submit a request, or mutate domain state.

For each selected date, sessions SHALL be sorted chronologically and grouped under truthful time headings. A range SHALL be shown only when both persisted/projected start and end values are available. Release Day session rows have one `scheduled_at` instant and no end-time fact: its heading SHALL label that start time (e.g. “9:00 AM start”), and SHALL NOT invent an end time or imply duration from a meeting-provider window, monitoring label, actual lifecycle timestamps, or another derived interval. Missing time SHALL be visibly grouped as “Time not specified”, never formatted as midnight.

Each surface SHALL preserve its current query filters, sort behavior, loaded-row boundary, selection identity, pagination, navigation, commands, and page states. Exam Scheduling keeps current search/date/status/academic-year filters, page-wide selection and bulk/print/status actions; Calendar shows only the rows supplied by its existing paginated query. Monitoring keeps REQ-MON-012’s current filtered active rows and page-bounded history, Test Administrator capability and institution/Guidance/workspace authorization, tile destinations, polling and offline-stale/denied/empty states. Release Day keeps its current search/status/cycle filters and sort, selected-session identities, commands, page_state and list/create/edit/detail journey; no new scope or authorization is implied. Calendar SHALL not expose information outside the existing projection.

The existing Bulk Create preview remains a consumer of shared date/session grouping, not a new scheduling authority. Calendar and Table preview SHALL represent the same canonical generated rows and preserve date-major POST order, `source_index`, exact total/50-session bound, and source-row validation/error mapping despite visual grouping.

#### Scenario: Month calendar and date sessions are usable at desktop and mobile
- **GIVEN** an authorized staff member with sessions on multiple dates
- **WHEN** they open Calendar, navigate months, and select a date
- **THEN** the correct date’s chronologically sorted sessions appear under time-based headings, desktop shows the month and sessions side by side, and mobile switches in place between month and sessions with accessible return navigation.
- **AND** selection/navigation changes no filter, server request, or domain record.

#### Scenario: Release Day start time is not fabricated into a range
- **GIVEN** Release Day Scheduling returns a session with `scheduled_at` and no persisted end time
- **WHEN** Calendar groups that date’s sessions
- **THEN** the session appears under its start-time heading only, with no inferred end time or duration; a null time appears under “Time not specified”.

#### Scenario: Existing projections and actions remain authoritative
- **GIVEN** existing filters, selections, pagination, actions, and authorized projections on the three pages
- **WHEN** Calendar is selected or the month/date changes
- **THEN** only the current loaded rows are displayed, selection/action targets remain the same session IDs, all existing filters and pagination remain effective, and no new route, query, command, capability, or mutation is used.

#### Scenario: Bulk Create calendar preview preserves canonical rows
- **GIVEN** a generated multi-date batch with row-specific validation errors
- **WHEN** the staff member switches between the preview’s Calendar and Table layouts
- **THEN** both show the same generated session set, retain each source index/error identity and 50-session rule, and submission remains date-major and unchanged by display grouping.

#### Trace and bounded story
**Story:** As a staff scheduler/monitor, I need a month-oriented overview with the sessions for a selected date so I can scan schedules and reach existing session workflows without losing current filters or authority. Legacy Exam Scheduling evidence is `legacy_codebase/application/resources/js/Pages/Admin/TestScheduling/Index.svelte` and `legacy_codebase/application/app/Http/Controllers/Admin/ExamSessionController`; preserve its list/table/card journey and commands, while the month view is a new alternate presentation (no legacy month calendar observed). Monitoring evidence is `legacy_codebase/application/resources/js/Pages/Admin/TestScheduling/Monitoring.svelte` and `Admin/ExamSessionController::monitoring`; preserve list/table/card access and conduct states while extending existing REQ-MON-012. For Release Day, `system-wide-table-and-control-modernization/design.md` §5 records no matching legacy consultation scheduling list; preserve the current greenfield list/create/edit journey and add only an alternate view. `ConsultationSessionListQuery`/`ConsultationSessionPresenter` project `scheduled_at`, date and time only; source inspection confirms the consultation session has no end-time scheduling fact. Source contracts are `design.md` §15. Exam Monitoring remains authorized by Test Administrator capability `guidance.exam.schedule` and existing institution/Guidance/workspace scope; Release Day preserves existing Guidance capability/scope. FR-N/A: presentation-only amendment; retains FR-014/FR-015 and GF-11 REQ-VS-007 for conduct, and does not establish new domain FR, capability, command, backend projection, route, data field, or write. Verify focused unit/frontend and authorization/projection feature coverage plus desktop/mobile behavior for all state branches and existing consumer behavior; task 15 is implementation gate, not completed evidence.
