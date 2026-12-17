# Design Document: Exam Monitoring Attendance & Walk-in Accommodations

## Architecture & Data Flow

### 1. Attendance & Auto-Submission Lifecycle

```
[ Door Check-In ]
      │
      ▼
RecordExamAttendance
  ├── Outcome: PRESENT
  ├── Outcome: ABSENT
  └── Outcome: VOID / INCOMPLETE (Exceptional: walkout/disqualified)
      │
      │ (Conduct Phase)
      ▼
[ Session End / Room Close ]
      │
      ▼
CloseExamSession (Atomic Transaction)
  ├── 1. Verify missing attendance == 0
  ├── 2. Auto-Reconciliation:
  │      Find all active assignments where:
  │        - attendance.outcome == PRESENT
  │        - submissionRecord IS NULL
  │      For each:
  │        - Assert activeSeatAllocation exists (throw if missing)
  │        - Create ExamSubmissionRecord (idempotency key = session-close-sub:{session_id}:{assignment_id})
  ├── 3. Transition session status -> COMPLETED, increment version
  ├── 4. Open GradingSession
  └── 5. Audit event & Notification dispatch
```

### 2. Walk-in & Late Arrival Accommodation Action (`AccommodateApplicantExamSession`)

```
Input: Target Session, Admission Attempt, Actor, Reason Category, Reason Notes

1. Acquire AssignmentPlanningMutex::DOMAIN_EXAM.
2. Target Session Preconditions:
   - Status IN [PUBLISHED, IN_PROGRESS].
   - now() <= effective_end_at.
   - Active examinee count < room capacity.
3. Seat Allocation Preconditions:
   - Current material snapshot exists.
   - Select lowest ordinal unoccupied ExamSessionSeat from snapshot where allocations.effective_to IS NULL.
   - Throw if snapshot is fully occupied.
4. Source Assignment Resolution:
   - Find active or recent assignment for AdmissionAttempt.
   - IF source in another open session:
       * Assert no submission records and no scores.
       * Set old assignment status = STATUS_REMOVED, ended_at = now().
       * Set old active allocation effective_to = now().
   - IF source in COMPLETED session:
       * Assert attendance.outcome == ABSENT.
       * Assert no submission records and no scores.
       * Set old assignment status = STATUS_REMOVED, ended_at = now().
       * Set old active allocation effective_to = now().
   - IF candidate has any existing scores or submissions:
       * Throw RuntimeException('Applicant has already participated/submitted an exam attempt. Retakes require administrative policy clearance.').
5. Create Target Records:
   - Create new ExamAssignment (STATUS_ASSIGNED, SOURCE_STAFF_ASSIGNED, ORIGIN_MANUAL).
   - Create new ExamAssignmentSeatAllocation (seat_id = unoccupiedSeat.id, effective_from = now(), reason = notes).
6. Audit & Notices:
   - RecordAudit::handle('exam.applicant_accommodated', ...).
```

### 3. Monitoring Interface UI (`Monitoring.svelte`)

- **Attendance Toggle:**
  - One-click button: clicking "Present" marks Present. Clicking "Absent" marks Absent.
  - Desk/Row context menu or secondary button: "Mark Void / Incomplete" with reason dialog.
- The monitoring surface presents attendance outcomes only (Present, Absent, and existing attendance exceptions). Close-time submission reconciliation remains an internal scoring handoff; submission counts and statuses are not displayed in the monitoring hub, roster, spatial view, or conduct history.
- **Accommodate Walk-in / Transfer Action:**
  - Placed in top actions bar beside QR Scanner.
  - Search applicant by Reference Code or Name.
  - Displays preview banner: "Scheduled: Session 4 (2:00 PM)" or "Marked Absent: Session 1 (8:00 AM)".
  - Form: Reason dropdown (`travel_distance`, `tardiness_consideration`, `administrative_override`) + Notes.
  - Action: "Accommodate into Session" $\to$ posts to `/exams/sessions/{session}/monitoring/accommodate` $\to$ reloads roster with newly added candidate and assigned seat.

### 4. Actual Attendance Window (2026-10-15 founder clarification)

`ExamSession::attendanceIsOpen()` is the shared predicate: status `in_progress` with no `closed_at`. `StartExamSession` records nullable `started_at` on the published-to-running transition; idempotent repeat starts preserve it. Existing historical sessions retain unknown start times rather than being backfilled with invented values. `CloseExamSession` requires a running session and records `closed_at`. Scheduled times remain the scheduling/extension/auto-close policy inputs, not an additional attendance restriction.

The already-authorized monitoring projection separates `can_start` from `can_record`, so hiding attendance before start does not strand duty proctors. Manual and QR attendance lock the session before its assignment and check the actual window inside the transaction, serializing with close. Existing HTTP capability/workspace/duty guards remain unchanged. Evaluator and practice handoffs use the same predicate.

Table, card, and spatial layouts remain unchanged. Only write controls are gated; existing attendance outcomes, counts, and filters remain readable. Actual Started/Closed values are displayed separately from the scheduled range. An open running page refreshes lifecycle props every 15 seconds while visible and online, so automatic/co-proctor closure removes stale write controls; the backend remains authoritative between refreshes.

### 5. Monitoring indicator simplification (2026-10-15 founder request)

Preserve the existing pulsing LIVE / STANDBY badge as the normal header indicator. Remove the redundant healthy-state `Auto-refreshing (15s; throttled in background)` text and its second green indicator. Keep paused/unavailable feedback for search, filter/navigation and denied states. Polling cadence, background throttling, ownership/race guards, capabilities and attendance state remain unchanged. This is a bounded existing-page presentation change, not a new legacy layout or backend workflow.

### 6. Duration-anchored session start & conduct timing cohesion (2026-10-17 founder decision)

When a session is started outside its scheduled slot (prematurely or late), leaving `effective_end_at` at the original calendar timestamp breaks `Extend +15m`, `sessions:auto-close`, and the expected-end display on both Staff Monitoring and Applicant Exam Day.

- **FormRequest & Action Seam:** `StartExamSessionRequest` owns validation for `POST /exams/sessions/{session}/start` (`expected_version` required int, `duration_minutes` optional int `15..480`). `StartExamSession::handle(ExamSession $session, User $actor, int $expectedVersion, ?int $durationMinutes = null)` sets `started_at = now()`; when `$durationMinutes` is supplied, it anchors `effective_end_at = $started_at->copy()->addMinutes($durationMinutes)` so `Extend +15m` (`ExtendExamSession`) and `sessions:auto-close` operate on the real live sitting deadline.
- **Start Session Modal (`Monitoring.svelte`):** Clicking **Start Session** opens a confirmation dialog pre-filled with the session's scheduled duration (`scheduled_duration_minutes`, derived by `ExamSession::scheduledDurationMinutes()`), quick duration presets (`30m`, `1h`, `1h 30m`, `2h`, `3h`), custom minutes input, and live preview of **Starts now**, **Expected end**, and **Auto-close safety (+grace)**.
- **Wall-Clock Schedule vs Conduct Instants:** Scheduled `starts_at`/`effective_end_at` before start are campus wall-clock values (`date`, `start_time`, `end_time`) and must never be shifted by browser UTC offsets on `Applicant/ExamDay.svelte`. Once started (`started_at !== null`), `Monitoring.svelte` and `Show.svelte` display full date+time (`formatDateTime`) for `Started`, `Expected end` (while `in_progress`), and `Closed` (when `completed`) alongside the scheduled slot.

### 7. Overtime grace warning & self-healing overdue reconciliation (2026-10-17 founder decision)

- **Single Domain Action (`App\Examination\Actions\ReconcileOverdueExamSessions`):** Extracts the D-040 / D-075 overdue reconciliation logic out of `AutoCloseExamSessionsCommand` into a dedicated, concurrency-safe Action (`lockForUpdate()`). Unstarted `published` sessions with zero attendance past grace are cancelled via `CancelExamSession` (`exam.session_auto_cancelled`); started `in_progress` sessions past `effective_end_at + auto_close_grace_minutes` mark any unrecorded active assignments `ABSENT` (`auto-close-noshow-{id}`), close via `CloseExamSession` (`status -> completed`, `closed_at = now()`, auto-submitting `present` examinees and opening `GradingSession`), and record `exam.session_auto_closed`.
- **Three Callers, One Authority:**
  1. `AutoCloseExamSessionsCommand` (`sessions:auto-close`) delegates to `ReconcileOverdueExamSessions`.
  2. Read-path self-healing in `ExamMonitoringController` (`monitoringIndex`, `monitoring`), `ExamSessionController::show`, `ApplicantExamDayController::show`, and `ApplicantPortalProjection::for` calls `ReconcileOverdueExamSessions` so any `in_progress` session whose grace period has already lapsed is immediately reconciled without waiting for an external cron or manual database edit.
  3. Live UI grace expiry on `Monitoring.svelte` triggers an Inertia reload the moment the grace countdown hits `00:00`, executing the same server reconciliation.
- **Overtime Grace Warning Banner (`Monitoring.svelte`):** While an `in_progress` session is in the grace window (`effective_end_at < now < effective_end_at + grace_minutes`), `Monitoring.svelte` displays a prominent `role="alert"` Overtime Warning Banner with a live `Auto-closing in MM:SS` countdown and direct `[ Extend +15m ]` / `[ Close Room ]` controls. Clicking `Extend +15m` extends from `max(now, effective_end_at) + 15m` so extending during overtime always grants a full 15 minutes and clears the overtime warning.

### 8. Accidental start revert & zero-attendance early-start recovery (2026-10-17 founder decision)

- **Revert Accidental Start (`App\Examination\Actions\RevertStartedExamSession` + `RevertStartedExamSessionRequest`):** If a session is started by mistake (`status = in_progress`) and **zero** examinee attendance or submission records exist on the session, an authorized Test Administrator (`guidance.exam.schedule`) or active session Proctor may invoke `POST /exams/sessions/{session}/revert-start` (`exams.sessions.revert-start`). The Action locks the session row, verifies `expected_version` and zero attendance/submission evidence, resets `status = published` and `started_at = null`, restores `effective_end_at = starts_at + scheduledDurationMinutes()`, increments `version`, and records `exam.session_start_reverted`.
- **Zero-Attendance Early-Start Auto-Recovery (`ReconcileOverdueExamSessions`):** When an `in_progress` session that was started prematurely (`started_at < starts_at`) reaches `effective_end_at + auto_close_grace_minutes` with **zero attendance recorded (`attendedCount === 0`)** while its scheduled `starts_at` is still in the future, `ReconcileOverdueExamSessions` delegates to `RevertStartedExamSession` instead of marking all assigned applicants `Absent` and closing the session into Scoring. That preserves the scheduled session and student assignments if an early start was accidental and unattended.

### 9. Test Administrator-only authority and durable attendance outbox (2026-10-20)

This section supersedes contextual duty authorization in earlier sections. Existing GF-21 Test Administrator capabilities and institution/Guidance/workspace scope authorize exam conduct, search and distribution; historical Proctor duties grant nothing. Remove assign/revoke routes, active capability controls, assignment UI and duty-only notifications without deleting historical rows. No replacement per-session staff assignment or exclusive ownership is introduced.

Preserve the legacy roster/table/card/spatial interaction shape (`legacy_codebase/application/resources/js/Pages/Proctor/SessionRoster.svelte`, `app/Http/Controllers/Proctor/SessionRosterController.php`), but REWRITE authority and network boundaries. Trace: existing REQ-VS-006/007 and FR-013/015/033, NFR-010, GF-11/21; this amendment owns the cut, including the bounded manual-attendance subset of the older offline fallback plan.

The browser stores only actor/session/assignment identifiers, outcome, stable UUID and baseline attendance identity/outcome/recorded timestamp in IndexedDB. Queue persistence must succeed before showing a pending outcome; pending is never labelled server-confirmed. Partition by authenticated actor and session; account switching cannot replay another actor's queue. Keep at most one unresolved command per assignment and retain immutable command payload on retries.

`POST /exams/sessions/{session}/monitoring/offline-attendance` freshly authorizes the actor, checks institution/workspace/assignment, locks session then assignment, and compares baseline attendance before invoking ordinary `RecordExamAttendance`. Use existing examination execution receipts for payload-bound, atomic write/audit/receipt completion. Matching receipt replay acknowledges without rewriting later attendance; changed payload/key/actor conflicts. Intervening baseline changes and new writes after close return 409 and retain the local command for review. Never trust client clock to bypass close.

Connection and API failure status must be visible independently of table/card/spatial view. Online-only lifecycle, QR and transfer controls are disabled while disconnected or pending work would be stranded. Reconnect drains serially; authentication/authorization/CSRF failure pauses rather than dropping or replaying under another identity. IndexedDB failure explicitly blocks offline capture. An open, already-loaded page supports a connection loss; cold-start and offline reload are not claimed.

## 13. Multi-date Bulk Preview, Truthful Attendance Printing & Template Handoff (2026-10-28)

### Bulk date-range state and projection

- Store the selected range as date-only `YYYY-MM-DD` values (`start_date`, `end_date`). The range is inclusive and expands every configured daily batch/parallel-room row for every calendar day, including weekends. Do not convert date-only values through UTC ISO strings or infer holidays.
- Keep a single canonical date-major `sessions[]` array. Each preview row has a stable UI key and `source_index` equal to its submitted index; calendar grouping may reorder presentation, but row validation always uses `source_index`.
- Original naming from the 2026-10-28 Bulk Create cut (superseded only by §16 below): a single-day range kept `BASE-B01` / room suffix codes; a multi-day range inserted `YYYYMMDD` before the strategy suffix (for example `BASE-20261028-B01`).
- Compute the intended count before materializing preview rows. Render at most the server limit of 50; for an over-limit range, show the intended total and reason, disable Create, and never truncate a POST into an apparently valid partial batch.
- Calendar view and Table view derive from the same generated rows. Table adds an explicit date column. Calendar uses date groups from the shared grouping helper and retains the same source identity.

### Calendar tile density and simple-capacity vocabulary

- The preview column is narrower than the page viewport. Use a container-width-aware auto-fit grid or equivalent so a tile never receives less than its readable minimum width; do not decide three columns solely from `lg` viewport breakpoints.
- In preview density, put the time range on its own readable line with a clock icon, shorten the Draft Preview badge, and keep capacity/mode labels in a wrap-safe row. Do not render “planned seats” for simple capacity; show candidate capacity. Strip the capacity suffix from room labels when capacity is also shown separately.
- On the Scheduling index, retain full-density staff cards, page-wide selection, actions, and printing behavior.

### Empty-roster printing and seat provenance

- Attendance-sheet preflight and direct render share the same no-roster rule. A single empty session produces a specific no-examinees message; if a bulk `session_ids[]` selection contains any empty session, identify the empty codes and create no partial print job/PDF.
- In the report query, simple-capacity rows have no seat assignment. Emit no fabricated `Seat N`; assigned seating may expose only the current frozen seat label from the active logistics/legacy allocation.
- Existing single-set/simple Monitoring remains free of Set codes. The advanced distribution list remains separately authorized and visible only when frozen material requires multiple Sets.

### Founder-owned DOCX refresh boundary

- The exact active published attendance DOCX was downloaded through its authorized source route (template ID `3`, SHA-256 `1e09c6762bfa9eeacb30792684d2cb9e49b8b36f6a1cb48593d40917356dbad3`) and copied, byte-identically, to `system/storage/app/private/founder-template-handoff-20261028/room-seating-and-attendance-sheet.docx`.
- The active document source and `ReportTemplateSeeder` remain untouched until the founder returns the redesigned source. The returned DOCX must use supported `examinees.*` repeating-row tokens, include a truthful empty-roster treatment, and omit the default Booklet column. The seeder must then create a new checksum-addressed source revision and preserve the existing stored template/history rather than overwrite its bytes in place.

## 14. Calendar-default Exam Monitoring hub (founder-approved 2026-10-28)

- Extend `SwitchableListView` with an optional calendar snippet. Callers without that snippet keep the existing Auto/Table/Cards contract and behavior.
- `MonitoringIndex.svelte` defaults its shared `viewMode` to `calendar` and feeds the existing `activeRows` or current-page `historyRows` to `ExamSessionCalendar`. Both tabs use the same selected-date state; `resolveInitialSelectedDate` resolves a date that is absent from the current tab’s rows.
- Keep existing search, room/date/status filters, history pagination, 15-second polling, offline-stale header, denied/empty states, and read projection. Selecting a layout or date is client-local; do not add a backend route, request, authorization path, or write.
- Configure the shared calendar tile link for each tab to use `/exams/sessions/{id}/monitoring`, preserving Inertia navigation and the existing `prepareSessionNavigation` polling pause. Scheduling callers keep their current `/exams/sessions/{id}` destination and “View Session” label.
- Reuse Monitoring’s stale-aware status-label and badge-variant helpers for tile state, so offline `published`/`in_progress` sessions are labeled stale rather than LIVE/STANDBY.
- The monitoring page’s existing GET reconciliation and capability/workspace checks remain unchanged. Use only existing session data; no seed, migration, or session-state mutation is required.
 
## 15. True staff session calendars across scheduling, monitoring, and Release Day (founder request 2026-10-29; planning contract)

### Legacy disposition and boundaries

- **Exam Scheduling:** Preserve the existing staff list/index journey, query filters, selection and bulk actions, row/card affordances, Create/Edit/Show navigation, and status commands. Add an alternate month calendar, not a replacement index or new command. Legacy evidence: `legacy_codebase/application/resources/js/Pages/Admin/TestScheduling/Index.svelte` and `Admin/ExamSessionController::index`; legacy scheduling is list/table/card, not a month calendar. Greenfield projection: `system/app/Examination/Http/Controllers/ExamSessionController::index` and `system/resources/js/Pages/Examination/Index.svelte`.
- **Exam Monitoring:** Preserve list/card access plus the 2026-10-28 Calendar-default/date-group behavior, monitoring-specific navigation and state, and current Active Conduct/Conduct History split. Upgrade the existing calendar from date strip to month grid; do not replace monitoring state or introduce commands. Legacy evidence: `legacy_codebase/application/resources/js/Pages/Admin/TestScheduling/Monitoring.svelte` and `legacy_codebase/application/app/Http/Controllers/Admin/ExamSessionController::monitoring` (list/table/card only). Greenfield authority/projection: REQ-MON-012 and `system/resources/js/Pages/Examination/MonitoringIndex.svelte`.
- **Release Day Scheduling:** The existing OpenSpec evidence at `system-wide-table-and-control-modernization/design.md` §5 records no matching legacy consultation scheduling list. Preserve the greenfield list → create/edit → detail journey, query/selection/actions, plus Auto/Table/Cards; add Month Calendar as an alternate view only. Source: `system/resources/js/Pages/Consultation/ConsultationSessions.svelte` and `ConsultationSessionListQuery`. Consultation sessions persist a single `scheduled_at` instant; neither session list projection nor model has an end-time fact. `ReleaseDaySessionMonitoringQuery` currently presents a 90-minute display range, but that derived monitoring display is not a persisted or session-list availability duration and SHALL NOT be imported as the calendar's session end time.

### Shared calendar projection and visual contract

- Reuse the existing staff session-calendar grouping/tile conventions and session-specific links; the layout must remain a read-only projection of each surface’s already-authorized rows. Keep each surface’s query, filters, scope, selected-row identities, pagination, and mutations unchanged. Calendar selection/month navigation is local presentation state and MUST NOT alter URL/query or submit a request.
- Desktop: place the month grid and selected-date session list side by side. On mobile: show one inner view at a time in place (month grid or selected date’s sessions), with an explicit, keyboard-accessible way to return to the month; do not create a second route or push a separate page.
- A selected date’s session list is ordered chronologically, then by existing stable session identity. Each group heading is based on available session time facts, not a fabricated duration: where both `start_time` and `end_time` exist, display the truthful formatted range; where only a start instant/time exists (Release Day), group by that start time and visibly label it as a start time (for example `9:00 AM start`), never render an end time or imply a duration. Missing time is grouped under `Time not specified`; no null/empty time may be formatted as midnight.
- Preserve the existing density distinction for Bulk Create preview: the preview remains a constrained preview column, uses its date groups and 50-session safety/validation behavior, and any month-grid reuse must not impair source-index identity, row error mapping, or generated-row parity between Calendar and Table.

### Page states, authority, and acceptance boundary

- Exam Scheduling: retain existing search, date/status/academic-year filters, page-wide selected session IDs, select-all-visible behavior, printing, bulk actions, and pagination. Month cells show only the currently supplied/paginated/filter-matched projection; don't claim month-wide counts or selection when the server has not supplied them. Selection/actions remain identical to existing index behavior.
- Exam Monitoring: retain Test Administrator capability authorization (`guidance.exam.schedule`) and institution/Guidance/workspace scope; Spatie roles and historical proctor duties grant no authority. Keep current filters, polling, calendar-local selected date, Active Conduct/Conduct History tabs, page-bounded history pagination, stale/offline indication, denied/empty/error behavior and monitor links. No data mutation or extra GET for presentation.
- Release Day: retain Guidance capability/scope and existing current query result plus filters/search/sorting, bulk-selection, action authorization and all existing session lifecycle commands. Calendar is another display over the same loaded result set, not a broader discovery surface. Keep `page_state`/denied/error/empty behavior. `scheduled_at` is the only session scheduling instant; don't derive calendar end time from meeting-provider windows, fixed-duration monitoring labels, or elapsed/actual lifecycle timestamps.
- Bulk Create preview is a shared consumer implication: preserve date-major input order and source_index even when grouped/reordered visually, retain exact generated row count and errors, and prevent preview actions from posting a different dataset than the canonical generated rows.
- Required evidence: unit tests for month/date grouping, chronological time grouping and start-only/unknown-time truthfulness; frontend behavior tests for each of the three calendars and Bulk Create preview; controller/query feature assertions for projection/scope/filter/pagination invariance and authorization; responsive browser acceptance at desktop and mobile for side-by-side versus in-place inner view, empty/denied/stale states, keyboard navigation, and existing actions. No new backend route/action/capability/data field is authorized by this presentation amendment.

## 16. Bulk Create code naming, defaults, and repeatable Parallel Rooms (founder request 2026-10-30)

### Evidence and disposition

- Legacy `legacy_codebase/application/resources/js/Pages/Admin/TestScheduling/Create.svelte` has the separate single-session Create journey but no bulk-create workflow or session-code recommendation. Bulk Create remains a greenfield-only workflow; do not invent a legacy bulk layout or change the existing separate Create/Edit journey.
- Greenfield `system/resources/js/Pages/Examination/Create.svelte` follows the selected Academic Year's server-provided `session_code_suggestions` until its code is manually edited. Use that recommendation convention for the Bulk Create sequence while retaining its standalone page and current submission/action boundary.
- `ExamSessionController::creationProps` supplies `default_cycle_id` from the institution's active Academic Year. Bulk Create SHALL use that server value as its initial selection; it SHALL NOT substitute the first list option when no active default is supplied.

### Code sequence and prefix

- The optional extra prefix defaults to empty. Without it, generated one-day session codes are consecutive standalone values (`Batch-01`, `Batch-02`, …); with it, prepend the entered prefix (`Campus-Batch-01`).
- Start the row sequence from the selected Academic Year's existing `Batch-##` recommendation and increment for each configured row on a one-day plan. For multi-date plans, insert `YYYYMMDD` between `Batch` and the row number (`Batch-20261030-01`); number the configured daily rows consistently on each date. A supplied optional prefix is prepended to this complete code.
- Remove the strategy-specific `B01` / room-code `R11` suffix from generated final codes. Time/room remain explicit session facts and each generated code remains distinct within the batch.
- Keep the optional prefix intact when the Academic Year changes after manual entry; when untouched, update the suggested sequence with the selected year, matching the single-session Create behavior.
- Extend the selected-cycle session-code recommendation to recognize unprefixed date-qualified Bulk Create codes, so later recommendations skip identifiers already used by multi-date batches. Existing server-side uniqueness validation remains authoritative; custom-prefix collisions continue to fail through the existing row-indexed validation path.

### Defaults and Parallel Rooms expansion

- Initialize `roomStrategy` to `dedicated_rooms`; preserve all three strategies and existing per-batch room/time controls.
- Replace the single `parallelStartTime` / `parallelEndTime` pair with a repeatable list of parallel time windows, initially one window. Add/remove controls mirror the existing repeatable slot patterns. The same selected room set applies to every window, and every window runs simultaneously across those rooms.
- Expand all strategies as date → configured time/window row → selected-room order. For Dedicated per Batch, one time row has its assigned room; for Parallel Rooms, each time window expands once per selected room. Preserve date-major canonical `sessions[]`, source indexes, exact count, original-row error mapping, and the server-enforced 50-session limit; an oversized plan is disabled, never silently truncated into a valid submission.
- Changing default strategy or adding Parallel Rooms windows does not add a backend route, capability, persistence field, or separate scheduling authority. Preview and POST continue to use the same canonical generated rows and existing atomic batch action.



## 17. Publication-bound interval integrity — isolated repair, 2026-11-01

Task 15 includes the printed conduct guard, not merely a UI warning. Preserve existing scheduling/conduct journeys, GF-21 authorization, scope, locks, receipts and notification semantics. Never join the original scheduled start to a mutable conduct end.

The interval is persisted only in nullable JSON `exam_sessions.published_schedule_snapshot`, independently of notification policy. The exact additive migration is `system/database/migrations/2026_11_01_120000_add_published_schedule_snapshot_to_exam_sessions_table.php`; it adds one nullable JSONB column, with no default, data update or historical backfill. Its down operation drops only that column and is not the source-only rollback procedure. Apply only this explicitly approved migration before activating any candidate writer; retain the additive column on source rollback. Parent publication tooling owns target identity, path/hash binding, coordinated execution and evidence. The implementation agent has not executed it.

Cross-version evidence: all three effective incumbent `ExamNotificationPolicy.php` files are SHA-256 `c8d09d5852951dfb9375a2607d05c25e3b2ff30532bffa2017a88ec80a2a05ec`. Their closed decoder throws on additional JSON keys, so embedding schedule metadata in `notification_policy_snapshot` was rejected before release. Candidate policy decoder is restored to those exact incumbent bytes; notification-policy values and absence remain untouched by Start/Extend/Revert. No metadata-only decoder, recovery shim or extra-key compatibility layer remains. Incumbent code ignores the new separate column; candidate-created schedule/provenance values cannot change its notification-policy interpretation.

`PublishExamSession` captures exact scheduled start/end and session/cycle/institution/publication/revision binding under its existing transaction and locks, separately from its unchanged notification-policy snapshot. Unpublish clears both columns while withdrawing publication. Republish establishes a new interval identity even for unchanged times. An authorized unstarted scheduled-end extension revises a valid existing schedule entry in place; live expected-end extension is conduct-only. `RevertStartedExamSession` resolves before mutating conduct state and restores the exact captured end; existing guards, locks, versions and no-conduct-evidence prohibition remain.

`PublishedExamInterval` is shared by ICAT eligibility/context and applicant Schedule scheduled props. It validates scope, publication binding, revisions, exact current start, chronology and (when unstarted) end correspondence. Its identity participates in the current-output fingerprint. Request/render/delivery freshness and immutable historical pins remain enforced. Actual `started_at`, `effective_end_at` and `closed_at` remain conduct facts. A published 08–11 permit remains 08–11 after 07–10 conduct or after reversal of a different conduct duration.

Legacy limitations and cutover:
- An unstarted published row with a null schedule column may use its still-authoritative current ordered interval read-only. Before new Start can overwrite its end, the existing locked operation captures those known facts with explicit `pre_conduct_current_interval` provenance, capture time/version and current publication/scope. Unknown original publication version stays null; no original approval/history is invented.
- Already-started/completed legacy rows with no authoritative interval remain held: no end inferred from duration/current conduct, applicant permit unavailable, Guidance confirmation shown. Combined/staff copies remain printable with blank schedule and a truthful confirm-published-times invalidity statement, not awaiting publication.
- When legacy reversal uses its existing bounded operational-duration fallback, it writes a separate-column `provenance_unavailable` hold bound to current publication/scope, with no invented start/end. Clearing `started_at` cannot promote the reconstructed end to authoritative. Extend retains the hold. Only ordinary Unpublish→explicit current schedule Edit→fresh Publish establishes new authority.
- Existing authoritative or non-null malformed/unavailable metadata is never replaced by opportunistic Start capture. SQL null means absence, not a synthetic malformed-marker state. Malformed/scoped/revision-mismatched entries fail closed.

Writer audit: Publish/Start/Extend/Revert own the separate schedule column; Unpublish clears it. Draft update changes current schedule/notification overrides only in draft. Dedicated notice-bridge policy preparation no longer has access to schedule metadata; its existing fixture/generation guards remain. Practice warp leaves metadata intact and a changed start fails resolver freshness. Direct-assessment completed-session creation has no publication authority. No additional ordinary effective-end reversal writer required changes.

Focused regressions cover publication rollback and exact policy preservation, early conduct, different-duration reversal, repeated-publication freshness, known-legacy pre-conduct capture, unknown-legacy hold and fresh-publication recovery, scheduled/live extensions, and scope/chronology/malformed values. Source is isolated; parent-owned execution and compiled UI/PDF acceptance remain open. No live operation, catalog/photo/CMI activation, historical rewrite, reset or reseed is authorized. Shared release HANDOFF/master checkpoint remain parent-owned.


Interval identity is semantic, not JSON serialization order: after validation, hash an explicitly ordered field projection containing schema/state/provenance, scope, publication/schedule/capture bindings and UTC-canonical start/end instants. Ignore unknown irrelevant metadata. PostgreSQL JSONB key reordering cannot change freshness identity; real interval/revision changes do. Regressions cover reversed associative key order plus extra fields and independent end/revision negative controls for publication and pre-conduct captures. Parent execution pending.
