# Examination, scheduling, and conduct audit

## 1. Scope, authority, and inspected sources

This inventory covers the fixed 37 route IDs in `examination-routes.json`, plus discovered examination-related scheduled commands and cross-domain system callers. It is source review, not runtime validation, stakeholder approval, institutional material approval, or proof of all possible states. The route denominator is the captured route snapshot, not a count of all behaviors or input combinations.

`action-core-authority-realignment` owns this inventory only. Examination implementation remains governed by its matching approved changes and GF contracts. Relevant authority and disposition references:

- `openspec/changes/action-core-authority-realignment/specs/domain-use-case-authority/spec.md:3-26` requires traceable Actions/Queries, channel-independent ownership, final predicates, resource scope, transaction, audit, idempotency, and scoped repairs. It does not authorize new behavior or Xiam tools.
- `docs/legacy-reference/11-exam-scheduling-trace.md:3-24,32-42` records staff list/create/edit/show shape as preserve; accepted-only assignment and one active session as preserve; applicant exam self-booking as an added greenfield path; publish gates, missed-exam policy, and proctor-conflict policy as unresolved or deferred. Its line 36 asks for a not-past end gate, which the inspected current publication source does not enforce.
- `openspec/changes/exam-session-bulk-actions-and-card-redesign/specs/exam-session-bulk-actions/spec.md:25-94` defines per-session partial bulk publication/cancellation and desired-state booking mode contracts.
- `openspec/changes/exam-monitoring-attendance-and-walkin-accommodation/specs/exam-monitoring-attendance-and-walkin-accommodation/spec.md:5-25` defines single-action attendance, close reconciliation, void non-submission, and reasoned capacity/seat-bounded accommodation.
- `openspec/changes/direct-assessment-and-ingestion-interoffice-authority/specs/direct-assessment/spec.md:3-49` defines schedule-free, accepted-only, atomic/idempotent Direct Assessment and its Test Administrator authorization contract. Current HTTP permissions and action replay behavior do not fully match it.
- `docs/greenfield-foundation/06-workflows-and-state-transitions.md:126-136,138-174` distinguishes applicant reservation, staff assignment, Direct Assessment, schedule publication, and later grading; `docs/greenfield-foundation/13-decision-and-batch-approval-matrix.md:173-177,233-235` records D-038 through D-042 and D-075 through D-078 as the governing authority decisions.

Inspected route declarations and adapters include `system/routes/web.php:565-566,598-602,614-684,753-770`, `system/app/Http/Controllers/Examination/ExamSessionController.php:88-618`, `ExamMonitoringController.php:47-187`, `ProctorDutyController.php:37-277`, `DirectAssessmentController.php:23-120`, and `ApplicantScheduleController.php:22-151,158-282`. Read/write Actions inspected include session creation, update, assignment, removal, reassignment, reservation, publication, cancellation, unpublication, start, extension, close, attendance, submission, bulk submission, accommodation, QR check-in, proctor duty assignment/revocation, cohort preview/commit, and Direct Assessment. Relevant models, queries, evaluators, policy, command, scheduler, and focused test assertions are listed in the JSON file.

Important inspected branch owners include `CreateExamSessionEvaluator.php:12-64`, `ExamSessionPublishPreflight.php:48-234`, `AssignmentInvariant.php:23-56,108-146`, `ReservationGuard.php:35-100`, `MonitoringRosterQuery.php:24-86,104-218,226-380`, and `ExamNotificationPolicy.php:26-189`.

Dependencies not exhaustively reviewed include all Laravel middleware internals and every CapabilityAuthorizer resource-scope path; the OMR booklet authoring and institutional approval lifecycle; room/cycle setup and full cross-tenant data model; all seat-relocation and grading internals; notification queue/provider delivery; browser page implementations; all import adapters; and every Action caller outside the searches listed here. No test, build, lint, formatter, seeder, reset, worker, or live-provider command was run. All `runtime_evidence` arrays remain empty.

## 2. Use-case cards

### UC-EXM-001: Plan, create, inspect, and edit an exam session

- **Actor, capability, scope:** Guidance Test Administrator or staff holding `guidance.exam.schedule`; reads are institution-filtered in `ExamSessionListQuery` and `ExamSessionDetailQuery`. The index presents the active cycle by default. Route authorization is principally capability middleware. Some Actions do not repeat capability or institution checks, so controller-free callers and target-resource scope need separate verification.
- **Trigger and prerequisites:** Open `/exams/sessions`, then create a draft or inspect/edit a session. Create/update requests need a cycle, room, code, start/end, and may select a booklet, seating arrangement, and notification policy. New sessions default to `staff_only` booking.
- **Normal flow:** `CreateExamSession` evaluates chronological order, exam-room suitability, and room overlap before writing an audited draft. `UpdateDraftExamSession` row-locks the draft, checks expected version, refuses schedule edits while reservation is open, and checks room overlap/type. List/detail queries present room, cycle, assignment, material, proctor, and publish readiness information. The legacy separate index/create/edit/show journey is retained.
- **Alternates and failures:** Invalid date order, unsuitable room, overlap, stale version, non-draft state, or open reservation returns a conflict. Create permits both material fields to be absent; this is a draft only, not publication readiness. Create/update do not show a future-date check; the update path also does not check room `is_active`, while publish later does. There is no source-backed claim here that user-hidden filters or page options are authorization.
- **State and handoff:** Before: cycle, room, policy, and optional draft material selection. After: a versioned draft plus audit event. No assignment, publication, applicant notice, grading session, or physical room readiness is implied.
- **Final owner, audit, idempotency:** `CreateExamSession` and `UpdateDraftExamSession` transact and audit. Update uses row locking and expected version. Create does not take expected version because it creates a new draft. Request authorization methods return true; route middleware is the HTTP capability fence.
- **Evidence and gaps:** `ExamSessionPagesTest.php:11-35,36-105`; `ExamSessionAccessTest.php:7-14`; `ExamSessionListQuery.php:27-157`; `ExamSessionDetailQuery.php:29-76`. The exact cycle-room institutional match and authorization behavior for direct Action calls are not established by this slice.

### UC-EXM-002: Open reservation, applicant calendar, reserve, and close reservation

- **Actor, capability, scope:** Guidance Test Administrator opens/closes the session reservation flag. The applicant can only view the latest attempt attached to their own `ApplicantAccount` and reserve an attempt owned by that identity. ReservationGuard requires the same academic cycle.
- **Trigger and prerequisites:** After acceptance, the applicant sees pending acceptance, an assigned schedule, a waiting-for-reservation state, or a calendar. Guidance may open reservation on a nonterminal draft or published session when room and schedule are present. Publication is separate. The applicant can reserve an open session before the staff member publishes it.
- **Normal flow:** Calendar lists open-for-reservation sessions in the applicant attempt's cycle, displays occupancy, and groups by date. On reserve, `ReserveExamSlot` uses a transaction and session-then-attempt locks, checks accepted eligibility, open reservation, nonterminal session, cycle, one active assignment, and room capacity. It creates a reservation-origin assignment and audit, then queues a notice after commit. Closing reservation changes the booking flag and version; it does not publish or finalize assignments.
- **Alternates and failures:** No linked identity or no attempt produces a denied page; unaccepted attempt remains pending; no open slots produces waiting; a full slot, closed window, wrong cycle, or another active assignment fails. A stale opening/closing version conflicts. A repeated close when already closed is a no-op after the expected-version check. A reservation may be created while the session is still draft; the portal explicitly shows that publication is still pending. Calendar query does not suppress past sessions, and `OpenExamSessionReservation`/`ReserveExamSlot` do not independently enforce a future-start fence.
- **State and handoff:** Before: accepted attempt without active assignment; session has room/time and booking closed. After: active reservation assignment and an after-commit notification intent, while the session can remain draft. Closing the window preserves the assignment and is not schedule publication.
- **Final owner, audit, idempotency:** `ReserveExamSlot` plus `ReservationGuard` is the reservation transaction owner. Same idempotency key can replay a stored Action receipt where used. Applicant route ownership is enforced by `ApplicantScope` in the controller. Notification delivery is a Communications concern and is not implied by an intent.
- **Evidence and gaps:** `ExamSlotReservationFlowTest.php:159-233,235-407,409-513,528-553`; `ApplicantSlotCalendar.php:22-88`; `ReservationGuard.php:35-100`; `ApplicantScheduleController.php:22-151,158-175,204-281`. `page_state=assigned_published` is used for an assignment even when `session.published=false`; payload and copy make the pending official schedule state distinguishable. Past-date availability behavior has no test evidence.

### UC-EXM-003: Manually assign, remove, or reassign an applicant

- **Actor, capability, scope:** Guidance Test Administrator with `guidance.exam.schedule`; target attempt should belong to the same academic cycle and be accepted. The action uses `AssignmentPlanningMutex::DOMAIN_EXAM` and database row locks for ordinary assignment.
- **Trigger and prerequisites:** Staff selects one accepted applicant, removes an active assignment, or moves one or more assignments to another session. Removal reason is optional. Reassignment reason is optional and defaults to `Reassigned by staff`.
- **Normal flow:** `AssignApplicantToExamSession` locks session and attempt, checks accepted eligibility, same cycle, terminal session, active-assignment uniqueness, and room capacity; it creates a staff/manual assignment or reactivates a historical assignment on the same session. Removal locks session and assignment, confirms nested ownership and active status, then ends the assignment with history and audit. Reassignment locks source, target, and assignment; checks assignment ownership, active status, nonterminal sessions, same cycle, and target room capacity; it ends the old row and inserts a new row in one transaction.
- **Alternates and failures:** Attempts already assigned elsewhere must use reassignment; terminal, wrong-cycle, full-room, same-session, inactive/mismatched assignment conflicts. Controller handles a list of assignment IDs by calling the single-assignment action one at a time, not in one encompassing transaction: if a later move fails, earlier moves can remain committed. Current `AssignmentInvariant` and reassign/remove actions do not lock the roster to draft-only. Assignment/reassignment can target nonterminal published or in-progress sessions; those paths do not allocate a new frozen snapshot seat. Removal also does not end a current seat allocation in the inspected action. Assignment route may reactivate a removed row on its former session. Reassignment does not send an applicant notice in this cut.
- **State and handoff:** Assignment history remains appendable; only status `assigned` consumes active uniqueness/capacity. Reassignment creates a new active assignment, and grading/seat eligibility still depends on current conduct evidence and material allocation.
- **Final owner, audit, idempotency:** Assignment and removal write audit in their transaction; manual assign uses execution receipts only for confirmed assistant callers. Reassign has a transaction but no planning mutex or attempt lock; database partial uniqueness is the final one-active-assignment fence. `exam_assignments_one_active_per_attempt` is a partial unique index in the cited migration.
- **Evidence and gaps:** `ExamSessionPagesTest.php:107-145`; `ExamSlotReservationFlowTest.php:409-488,555-586`; `ExamSlotSchedulingSchemaTest.php:27-88`; `AssignApplicantToExamSession.php:74-151`; `AssignmentInvariant.php:23-56`; `RemoveApplicantFromExamSession.php:16-49`; `ReassignApplicantExamSession.php:21-103`; `2026_08_07_210000_create_exam_slot_scheduling_tables.php:33-35`. The legacy missed-exam/retake disposition remains unresolved; these routes do not define a general re-exam policy.

### UC-EXM-004: Preview and commit cohort distribution

- **Actor, capability, scope:** Guidance Test Administrator with `guidance.exam.schedule`, scoped to one institution cycle and selected draft, staff-only, active-room sessions. Candidate pool is accepted same-cycle attempts without active exam assignment.
- **Trigger and prerequisites:** Staff selects cycle, target session IDs, candidate order (`fcfs`, `alphabetical`, `program`), and packing (`sequential`, `balanced`) for preview.
- **Normal flow:** Preview locks eligible sessions under the exam cycle planning mutex and builds a deterministic plan hash from ordered candidates, session versions, room capacity, and remaining capacity. Commit locks selected sessions and attempts, rechecks versions, cycle/status/mode/room/capacity, recomputes the pool and plan, rejects a stale hash, inserts all assignment rows in one transaction, bumps touched session versions, optionally sets continuous auto-assignment, and records aggregate audit.
- **Alternates and failures:** Empty target list, foreign/mixed cycle, non-draft/open-reservation, inactive room, full target, invalid strategy, changed candidate pool, version mismatch, or hash mismatch rejects. Stale commit returns HTTP 409. The batch commit is atomic, unlike the controller's separate per-item bulk publish/cancel/reassign loops. Planning eligibility does not check schedule validity or OMR material readiness, so batch assignment does not mean a session can publish.
- **State and handoff:** Before: accepted unassigned pool plus eligible draft sessions. After: zero or more batch-origin assignments and version/audit changes; candidates beyond combined capacity remain unassigned. Optional `auto_assign_enabled` changes subsequent post-accept continuous assignment behavior.
- **Final owner, audit, idempotency:** `PreviewCohortDistribution` is read-only, `CommitCohortDistribution` owns the final recheck and atomic write. Stale plan has a typed conflict; operation has an audit UUID but no caller idempotency receipt was found.
- **Evidence and gaps:** `CohortDistributionEngineTest.php:85-207,209-316`; `CohortDistributionHttpTest.php:80-114,116-202`; `PreviewCohortDistribution.php:33-105`; `CommitCohortDistribution.php:42-278`; `CandidatePoolQuery.php:141-176`; `CohortPlanner.php:67-199,215-368`. The HTTP test proves synthetic fixtures only, not readiness of target sessions' institutional materials.

### UC-EXM-005: Publish, unpublish, or cancel, singly or in selected batches

- **Actor, capability, scope:** Guidance Test Administrator with `guidance.exam.schedule`; sessions are institution/cycle-scoped by the read model. User-facing bulk cancel collects a reason, and single cancel/unpublish require a reason.
- **Trigger and prerequisites:** Publish only a draft after room, schedule, active roster, and institutional material gates pass. Unpublish is a reasoned return to draft before start and before attendance, submission, or capture evidence. Cancel is a reasoned terminal path; in-progress sessions must be closed instead.
- **Normal flow:** `PublishExamSession` locks session, room, active assignments, booklet, template and arrangement; checks expected session version and optional roster/material fingerprint; creates immutable material snapshot and seat manifest, assigns active seats, snapshots notification policy, publishes and audits; notification intent is queued after commit. Bulk publish processes each selected draft through that Action and reports successes plus skipped reasons. Unpublish ends current seat allocations and supersedes the snapshot before returning to draft. Cancel locks session/assignments, ends active assignments, closes reservation, terminalizes session, audits, and enqueues applicant/proctor notices after commit.
- **Alternates and failures:** No assignment, inactive/non-exam room, missing schedule, missing/inactive/nonfinalized booklet or unusable answer sheet, incompatible/inactive arrangement, missing required booklet set, desk/room capacity overflow, stale session version, or stale roster/material fingerprint blocks publication with no partial publish writes. Unpublish rejects started/past-start or operational-evidence sessions. Cancel rejects terminal or in-progress sessions. Bulk publish is per-session partial, but the inspected handler invokes the Action directly rather than explicitly calling the presenter preflight. Bulk cancel is also per-session and catches failures, but reports only a cancelled count, not skipped IDs/reasons. Bulk operation tests do not establish mixed ready/blocked behavior. No email/provider success is implied by publication.
- **State and handoff:** Publish moves draft to published and freezes current OMR/seat evidence. Unpublish preserves history but supersedes current snapshot/allocations and returns to draft. Cancel terminalizes session and active assignment rows. After-commit notice intents go to Communications; publication opens the later monitoring and grading path only after conduct/close.
- **Final owner, audit, idempotency:** `PublishExamSession` owns final locked material/roster gate and supports Action execution receipts for confirmed callers. Cancel/unpublish own transactions and mandatory audits; notification dispatch is after commit. The HTTP controller's presenter preflight is only a precheck.
- **Evidence and gaps:** `ExamSessionPublishAuthorityTest.php:68-97,100-216,218-450`; `ExamSessionPagesTest.php:147-170,172-225`; `ExamSessionBulkActionsTest.php:29-104`; `ExamSlotReservationFlowTest.php:89-157`; `PublishExamSession.php:102-264,269-468`; `ExamSessionPublishPreflight.php:48-234`; `CancelExamSession.php:23-126`; `UnpublishExamSession.php:24-162`. **Blocked for institutional readiness claims:** test fixtures and the publication authority demo seeder prove synthetic material routing, not an institution-approved active finalized Booklet, current Answer Sheet, required finalized sets, room-compatible seating arrangement, or real local roster. A route or page must not be called publication-ready until those institutional artifacts are verified. Current source also does not enforce the legacy trace's not-past end gate during publication.

### UC-EXM-006: Bulk booking-mode desired-state update

- **Actor, capability, scope:** Guidance Test Administrator with `guidance.exam.schedule`, supplying one or more existing session IDs and explicit `open_for_reservation` or `staff_only` mode.
- **Trigger and prerequisites:** Selected sessions receive a desired booking mode from the index bulk bar.
- **Normal flow:** Request validates session IDs and accepted mode; `bulkBookingMode` performs one mass SQL update and reports the affected count and target mode.
- **Alternates and failures:** Empty/invalid IDs, unsupported mode, or missing capability rejects. Unlike the single open/close reservation Actions, the mass update has no session-status check, row lock, session version increment, audit, or reservation-opened/closed timestamps. It can therefore reopen a terminal session's booking flag or bypass schedule-level transition rules. This is not an atomic domain Action contract merely because SQL uses one statement.
- **State and handoff:** Only `booking_mode` changes. No reservations are finalized, no publication occurs, and no notice is queued.
- **Final owner, audit, idempotency:** Controller mass update is currently the only inspected write owner; no audit/idempotency contract was found.
- **Evidence and gaps:** `ExamSessionController.php:353-365`; `BulkExamSessionActionRequest.php:17-24`; `ExamSessionBulkActionsTest.php:29-52,81-104`; `exam-session-bulk-actions/spec.md:53-72`. Existing test covers ordinary desired-state toggling only, not terminal-state or lock/version semantics.

### UC-EXM-007: Create schedule-free Direct Assessment for a cohort

- **Actor, capability, scope:** Current controller/action allows either `guidance.exam.schedule` or `registrar.applications.accept`, scoped in the adapter to institution cycle and accepted attempts. The matching Direct Assessment contract says authorized Test Administrator only. This authorization mismatch is unresolved.
- **Trigger and prerequisites:** Staff opens the create page or posts selected accepted applicant IDs, optional label, optional date and times. This special path bypasses ordinary slot reservation and scheduled-room publication.
- **Normal flow:** `CreateDirectAssessmentCohort` sorts attempt IDs, obtains exam planning mutex, opens one transaction, creates a completed `EX-DIR-{cycle}-{ulid}` session with optional room and default timestamps, locks each attempt, verifies same cycle, accepted status, and no current assigned row, then writes one assignment, present attendance, submitted record, open grading session, and audit.
- **Alternates and failures:** Empty cohort, wrong cycle, unaccepted attempt, or existing active assignment aborts the transaction without partial session/assignment writes. The adapter chooses a grading redirect if the actor has grading or exam capability; otherwise it flashes a success return. No room/material/seating, reservation, publication, proctor, ordinary monitoring, or scores are created. Same cohort retry is not a receipt replay; it fails after first creation due existing active assignment. The action does not verify applicant IDs are distinct before transaction, and the approved spec's exact-once canonical cohort guarantee is not established by an idempotency receipt.
- **State and handoff:** Completed direct assessment session, submitted/present assignment rows, and open grading context. Direct Assessment does not imply a score, finalized grade, consultation, or release.
- **Final owner, audit, idempotency:** `CreateDirectAssessmentCohort` owns exam mutex and transaction and writes audit. The controller owns the capability check; the Action itself has no actor-authorizer dependency.
- **Evidence and gaps:** `DirectAssessmentController.php:23-120`; `CreateDirectAssessmentCohort.php:30-131`; `StoreDirectAssessmentRequest.php:17-27`; `DirectAssessmentTest.php:44-164`; `direct-assessment/spec.md:3-49`. **Blocked:** current route permits Registrar acceptance capability and test asserts the Registrar happy path, conflicting with its matching spec's Test Administrator-only rule. The action does not implement the spec's same-cohort replay/idempotency or creates records directly rather than through canonical attendance/submission Actions. Resolve the owning contract before presenting authorization/replay as ready.

### UC-EXM-008: Monitoring lists, session roster, applicant lookup, and proctor duty

- **Actor, capability, scope:** Test Administrators with `guidance.exam.schedule` see conduct/history lists; other staff see sessions only for active session-scoped `ProctorDuty`. Assignment/revocation requires `guidance.exam.proctor.assign`. Eligible assignees have active Guidance staff profiles and Guidance clerk/support helper roles; Proctor is a duty, not a role. `ProctorDutyGate` checks active session/user relation.
- **Trigger and prerequisites:** Staff opens monitoring hub or one session. Monitoring hub returns denied page state if neither manager nor any duty is present; a per-session page returns 403 without schedule capability or active duty. Session roster includes active assignments and current attendance/submission/seat state. Lookup requires nonblank reference code and can return another active session's code, time and room for a mismatched attendee.
- **Normal flow:** Query reports published/in-progress sessions for current active cycle and paginated completed/cancelled history, with present/absent/void/submission counts and status summaries. TA sees all cycle conduct sessions; duty-only actors are filtered to active duties. Assign/revoke actions enforce capability, active eligible assignee, idempotency/duplicate duty handling, active-duty state, and audit. Assign sends a post-commit notice; revoke records revocation.
- **Alternates and failures:** No duty/capability gives denied hub or forbidden detail. Assignment of Registrar/noneligible/inactive staff is rejected. Revoke of non-active duty conflicts. Lookup missing reference returns 400; not found returns 404; found attempt with no assignment returns an error. The lookup source reads attempts globally by reference and does not explicitly enforce institution/cycle scope; same-session duty is its controller access gate. Monitoring index uses `AcademicCycle::active()` and this audit did not inspect whether that helper is institution-scoped. `monitoringIndex` exposes a fixed `auto_close_grace_minutes=15` while the per-session page reads config default 30; scheduler runs with 15. Treat telemetry/policy scope and displayed threshold alignment as unresolved.
- **State and handoff:** Reads do not mutate domain state. Duty assignment adds/removes active session access; it does not grant permanent Proctor role or general exam management. Monitoring is the interface for attendance/accommodation/submission, whose own Actions are separate.
- **Final owner, audit, idempotency:** Monitoring Query owns its projections. `AssignProctorDuty`/`RevokeProctorDuty` own writes and audit, with assignment idempotency key and active duplicate reuse. The request/controller remains an access layer for lookup and monitoring queries.
- **Evidence and gaps:** `ExamMonitoringTest.php:12-108,110-149`; `ExamProctorDutyAssignTest.php:38-133`; `ExamAttendanceAndAccommodationTest.php:197-249`; `ExamMonitoringController.php:47-187`; `MonitoringRosterQuery.php:24-86,104-218,226-380`; `EligibleProctorCandidates.php:14-71`; `ProctorDutyGate.php:8-17`; `ProctorDutyController.php:37-64,145-183,266-277`. Cross-tenant lookup and active-cycle selection are not demonstrated by tests.

### UC-EXM-009: Start, extend, close, and automatically reconcile an examination

- **Actor, capability, scope:** Test Administrator with `guidance.exam.schedule` or an active session Proctor duty may start/close/extend through controller gates. Start Action also authorizes. Close and extension Actions do not repeat the HTTP controller's capability/duty decision; system command calls close directly.
- **Trigger and prerequisites:** Start requires a published session and expected version. Extend requires published or in-progress state, expected version, and a later effective end. Close accepts published or in-progress state and expected version. `sessions:auto-close --grace=15` is scheduled every 15 minutes.
- **Normal flow:** Start locks session and versions it to `in_progress`; non-TA proctor start is allowed from 30 minutes before start through effective end. The TA schedule capability bypasses that conduct time window. Extend locks the session and changes the single effective deadline and legacy `ends_at` mirror. Close locks session, requires an attendance row for every active assignment, creates a stable-idempotency submission for each present assignment still missing one, fails if a published-snapshot present examinee has no active seat, marks session complete, first-or-creates an open `GradingSession`, audits, and enqueues staff notice after commit. Auto-close locks/rechecks each overdue published/in-progress session: no active assignments or no attendance records cancels; any attendance record fills missing attendance as absent, then closes and opens grading.
- **Alternates and failures:** Stale version conflicts. Start outside the conduct window fails for duty-only actors. Close fails on missing attendance or required seat. Already-completed close returns without another write. Manual close is not time-bounded. Auto-close interprets any attendance record as attendance for its cancel-vs-close fork, including absent/void rows; it does not interpret only `present` as attendance. Auto-close chooses a seeded Guidance user as its audit actor with a first-user fallback, rather than a distinct system principal. Extend has no reason field, no maximum policy, and no room-collision recheck. D-039's reasoned/audited start override is not evidenced. Close Action itself lacks final actor authorization for a future non-HTTP human caller.
- **State and handoff:** Published -> in-progress -> completed; absent no-show with zero recorded attendance may become cancelled in auto-close; grading context is opened once. Only present attendance is auto-submitted. Absent and void are excluded by close reconciliation. Grading roster and scoring are Assessment-owned.
- **Final owner, audit, idempotency:** `StartExamSession`, `ExtendExamSession`, and `CloseExamSession` own row locks, state transitions, audit, and after-commit notices. Auto-close's per-session transaction rechecks state. Close's generated submission idempotency key is stable by session/assignment.
- **Evidence and gaps:** `AutoCloseExamSessionsTest.php:59-121`; `ExamAttendanceAndAccommodationTest.php:55-107`; `ExamMonitoringController.php:133-187`; `StartExamSession.php:25-106`; `ExtendExamSession.php:17-49`; `CloseExamSession.php:27-141`; `AutoCloseExamSessionsCommand.php:15-132`; `routes/console.php:11-16`. No inspected feature assertion covers start time-boundary/override, extension room overlap, or close Action direct authorization. Scheduler command's `--grace=15` overrides its config default.

### UC-EXM-010: Record attendance, submission, or QR check-in

- **Actor, capability, scope:** Test Administrator or active duty Proctor for the exact route session. Controller verifies nested assignment belongs to that session for attendance/submission, or session-level permission for QR/bulk. No permanent Proctor role is used.
- **Trigger and prerequisites:** Attendance takes `present`, `absent`, or `void` plus idempotency key. Single submission takes idempotency key and optional repair reason. QR takes signed QR payload and idempotency key. Bulk submission takes batch key.
- **Normal flow:** Attendance Action validates outcome, published/in-progress state, and door-open through effective-end window; creates or corrects the one attendance row and audits. Single submission permits published/in-progress before effective end, or completed-session repair while grading is open/review with a specific reason of at least eight characters; it requires active seat allocation. Bulk submission picks active present assignments without submission and derives a child key from batch key plus assignment ID. QR validates token and active-cycle attempt, finds active assignment in this session, and records present idempotently.
- **Alternates and failures:** Repeating existing attendance key returns that row. A new key changes the current outcome before close. Attendance Action does not check the assignment's active status, but the route checks session nesting and duty/capability. Single submission does not require present attendance or active assignment in the inspected Action; completed repair reason and seat are its repair gates. Bulk submission can create with null seat allocation if a published roster is malformed. QR mismatch returns the other session's location/time; QR Action does not reuse attendance Action's session status/time fence. Its idempotency key replay returns success but does not compare payload. No physical camera or applicant attestation is proven. Route `R0117` remains callable although the current handoff describes removal of the redundant bulk-submit UI.
- **State and handoff:** Attendance row projects present/absent/void; submission row records chain-of-custody receipt; only present plus submission enters `GradingRoster`. `void` describes a present person who did not hand in a paper, such as a walkout; absent and void are not close-reconciled into submissions.
- **Final owner, audit, idempotency:** Attendance/submission/QR/bulk Actions transact and audit their write paths, but actor/session authorization is primarily in controllers. Attendance key replay is not payload-bound. Bulk batch child keys make rows repeatable, but no all-or-nothing per-row failure contract is asserted.
- **Evidence and gaps:** `ExamAttendanceAndAccommodationTest.php:38-92`; `AdmissionFlowTest.php:62-117`; `RecordExamAttendance.php:17-83`; `RecordExamSubmission.php:19-82`; `RecordExamSubmissionBulk.php:24-83`; `SessionQrCheckinAction.php:26-134`; `ProctorDutyController.php:66-114,207-277`; `exam-monitoring-attendance-and-walkin-accommodation/spec.md:5-17`. No inspected feature test exercises the QR, single-submission, or bulk-submission endpoint, their time fences, or repair path. The tests assert action-level attendance correction and close reconciliation only.

### UC-EXM-011: Accommodate a walk-in, early traveler, or tardy applicant

- **Actor, capability, scope:** Current adapter permits Test Administrator schedule capability only; an active-duty-only Proctor can lookup but cannot accommodate. Target is an active published/in-progress session. Action requires one of `travel_distance`, `tardiness_consideration`, or `administrative_override` and descriptive notes.
- **Trigger and prerequisites:** Staff lookup by reference to check existing active assignment and prior submission, then submits reasoned accommodation.
- **Normal flow:** Action obtains exam planning mutex and transaction, locks target session and attempt history, requires conduct window not elapsed, verifies room capacity and a current material snapshot with lowest unoccupied seat, rejects prior submission or score, permits transfer from a future/open assignment or a completed prior session only when attendance was absent, ends prior active assignments/seat allocations, creates the new assignment and target snapshot seat allocation, then audits.
- **Alternates and failures:** Target terminal/not conduct-ready, room/seat full, active target duplicate, any prior submission/score, or completed source without absent outcome rejects atomically. Existing Action does not explicitly check target cycle equals attempt cycle, accepted status, or attempt institution before reassignment; the controller finds attempt globally by reference. Route-level schedule capability and reason validation are present, but Action-level authorization and the cross-cycle check remain gaps. No general retake policy is authorized; completed absent transfer is this specific operational exception.
- **State and handoff:** Source assignment is ended and target assignment plus active snapshot seat is created; score/submission history is not deleted. Grading downstream receives only eligible current roster evidence.
- **Final owner, audit, idempotency:** `AccommodateApplicantExamSession` owns mutex, target lock, seat selection, transfer, and audit. It does not take a user idempotency receipt.
- **Evidence and gaps:** `ExamAttendanceAndAccommodationTest.php:109-195,197-249`; `AccommodateApplicantExamSession.php:25-160`; `AccommodateApplicantRequest.php:17-23`; matching spec `:19-25`. The successful tests use accepted same-cycle attempts and do not establish behavior for a foreign cycle, unaccepted attempt, or duplicate replay.

### UC-EXM-012: Continuous exam assignment after acceptance

- **Actor, capability, scope:** System-side call after a successful Registrar acceptance; actor provenance is the accepting staff user. This is not a route in the EXM denominator. `AutoAssignEligibleAttempt` supports exam and consultation domains; only its exam branch is in this card.
- **Trigger and prerequisites:** `AcceptAdmissionAttempt` commits accepted status, audit, and admission notice inside its planning transaction, then calls exam `AutoAssignEligibleAttempt` afterward. A draft staff-only session must have `auto_assign_enabled`, same cycle, active room, and remaining room capacity.
- **Normal flow:** Action locks attempt in exam cycle mutex, verifies exam eligibility and no active assignment, selects earliest auto-assignment-enabled target, makes a continuous-origin assignment and bumps session version. If there is no capacity, it dispatches a no-capacity notice. Acceptance catches/logs any exception from this follow-on operation, so admission acceptance remains committed even if assignment fails.
- **Alternates and failures:** Ineligible/already-assigned return non-assigned reason; no target returns `no_capacity`. Target query and assignment invariant do not check that the session has valid times, a publishable room schedule, or finalized institutional OMR materials. Auto-assignment can therefore create an accepted applicant assignment on a draft which is not publishable. Only action-level continuous assignment is tested; an exact acceptance-to-assignment integration assertion was not found.
- **State and handoff:** Admission is accepted first; continuous assignment may follow. Publication/official applicant schedule remains a separate staff transition. No successful-assignment notification is emitted by this action; no-capacity notice intent is separate.
- **Final owner, audit, idempotency:** `AcceptAdmissionAttempt` owns acceptance, then `AutoAssignEligibleAttempt` owns its follow-on assignment under a second exam mutex; errors are logged. The cross-action sequence is not one atomic acceptance/assignment transaction.
- **Evidence and gaps:** `AcceptAdmissionAttempt.php:30-120`; `AutoAssignEligibleAttempt.php:38-188`; `ExamSession.php:126-144`; `AssignmentInvariant.php:108-146`; `CohortDistributionEngineTest.php:318-381`. Current source does not make a publishability/material-ready promise for a continuously assigned session.

### UC-EXM-013: Reconcile automated assignments after admission reconsideration

- **Actor, capability, scope:** Registrar reconsideration is an Admissions transition. Its scheduling side effect is a system caller. It locks per-cycle exam then consultation domains and receives the same actor/reason.
- **Trigger and prerequisites:** Acceptance or dismissal is pulled back for a decision-level mistake with a nonblank reason.
- **Normal flow:** `ReconcileReconsideredAttempt` finds active exam assignments with `batch` or `continuous` origin, locks their sessions and the attempt, cancels those assignments, bumps each session version, and audits each assignment. It separately reconciles consultation auto-assignments.
- **Alternates and failures:** No eligible automated-origin assignment returns zero; `manual` and `reservation` origins are outside the exam query. Reconsideration catches/logs reconciliation exceptions after the admission state transition, so failures can leave automated exam assignments active after the attempt was reconsidered. The one inspected test actually creates/asserts a batch-origin assignment only; its test title claims continuous and manual behavior not demonstrated by those assertions.
- **State and handoff:** Automated assignment rows become historical cancelled rows with reason. Manual and reservation assignment treatment is not changed by this specific query; no applicant notice is emitted in this Action.
- **Final owner, audit, idempotency:** Reconciliation uses exam planning mutex, locks target sessions/attempt, and writes audit. The admission action and scheduling cleanup are not in one shared all-or-nothing transaction.
- **Evidence and gaps:** `ReconsiderAdmissionAttempt.php:29-98`; `ReconcileReconsideredAttempt.php:28-79`; `CohortDistributionEngineTest.php:383-417`. Failure recovery/retry of a logged reconciliation failure was not established.

### UC-EXM-014: Apply snapshotted reminder policy and queue exam reminders

- **Actor, capability, scope:** System scheduler; cycle policy and session override are selected at publication. Applicant recipients are current assigned attempts/identities, but external delivery is Communications-owned.
- **Trigger and prerequisites:** Session create/edit can override publication email, reminder offsets, and reminder email. Publication snapshots merged cycle/session policy. Scheduled commands scan 72-hour and 24-hour windows daily and 2-hour and 1-hour windows every 15 minutes.
- **Normal flow:** `SendExamRemindersCommand` accepts one of four window labels, selects published sessions within a window tolerance, rechecks session under lock, uses snapshotted policy when present or current cycle+session policy for older unsnapshotted sessions, filters disabled offsets, builds in-app and optionally mail intents, and queues after commit. Event identity includes session, assignment, window, and publication session version.
- **Alternates and failures:** Unsupported explicit window exits failure; unknown configured windows warn/skip; missing applicant identity is skipped; disabled policy offset creates no delivery. Reminder command dispatch is not provider success. Publication notices use in-app always and mail only when effective publication mail is enabled. Policy validation allows up to four distinct supported offsets.
- **State and handoff:** Scheduling state remains unchanged; reminder delivery/occurrence state belongs to Notifications. Publication policy is immutable for the published version.
- **Final owner, audit, idempotency:** Exam policy object resolves versioned defaults/overrides and snapshot; scheduler emits deterministic notification event IDs. Communications owns rendered delivery, retries, and provider outcome.
- **Evidence and gaps:** `CreateExamSessionRequest.php:28-68`; `ExamNotificationPolicy.php:26-189`; `PublishExamSession.php:178-228`; `SendExamRemindersCommand.php:45-188`; `routes/console.php:11-16`; `ReminderNoticeDeliveryTest.php:106-180,304-423`. Notification integration tests cover reminder snapshots/delivery boundaries, not the full examination scheduler plus physical applicant reminder acceptance.

## 3. Assigned route-to-use-case coverage

Each fixed route ID occurs exactly once in `examination.json`. GET|HEAD is one route entry. All are classified `source_reviewed` because the route declaration, adapter branch, and relevant current owner or explicit controller write were inspected. That label does not assert runtime proof or that the owner is complete.

| Route IDs | Surface | Use case | Classification and material caveat |
|---|---|---|---|
| R0094-R0095, R0101-R0103, R0109 | Index, create, show, update, edit | UC-EXM-001 | Source reviewed; read queries institution fence, but creation/update Action scope and future-date behavior are unresolved. |
| R0034-R0035, R0108, R0118 | Applicant schedule/reserve, staff close/open reservation | UC-EXM-002 | Source reviewed; reserve-before-publication is supported; past-session eligibility is not fenced. |
| R0104-R0105, R0121 | Manual assignment, remove, reassignment | UC-EXM-003 | Source reviewed; multi-assignment route loops individually; nonterminal roster lock/seat transfer gap remains. |
| R0096-R0097 | Cohort distribution commit/preview | UC-EXM-004 | Source reviewed; commit is atomic and stale plan returns 409; assignment does not prove publish readiness. |
| R0099-R0100, R0106, R0120, R0123 | Bulk cancel/publish and single publish/cancel/unpublish | UC-EXM-005 | Source reviewed; bulk operations are per-session partial, cancellation does not expose skip detail. Publication requires verified institutional material. |
| R0098 | Bulk booking mode | UC-EXM-006 | Source reviewed; direct mass update bypasses lifecycle version/audit/status checks. |
| R0007, R0091-R0092 | Admissions bulk and examination Direct Assessment create/store | UC-EXM-007 | Source reviewed; current Registrar permission/test path conflicts with Test Administrator-only OpenSpec. |
| R0093, R0111, R0115, R0119, R0202 | Monitoring hub/session/lookup and duty assign/revoke | UC-EXM-008 | Source reviewed; tenant/cycle fencing of lookup/monitor query needs separate review. |
| R0107, R0110, R0122 | Close, extend, start | UC-EXM-009 | Source reviewed; Action-level close/extend actor fence, time override, and extension room-overlap claims are not established. |
| R0113-R0114, R0116-R0117 | Attendance, single/bulk submission, QR check-in | UC-EXM-010 | Source reviewed; no endpoint test found for QR or single/bulk submission. |
| R0112 | Accommodation | UC-EXM-011 | Source reviewed; controller gate exists; Action does not itself check attempt cycle or accepted status. |

## 4. Non-HTTP entrypoints

| Entry point | Use case | Evidence and scope limit |
|---|---|---|
| `sessions:auto-close --grace=15`, scheduled every 15 minutes | UC-EXM-009 | `AutoCloseExamSessionsCommand.php:15-132`; `routes/console.php:16`. Per-session source uses locks and Actions. No command run. No attendance cancels; any attendance record fills unrecorded assignments absent and closes. |
| `AcceptAdmissionAttempt` then `AutoAssignEligibleAttempt::handle('exam', ...)` | UC-EXM-012 | `AcceptAdmissionAttempt.php:30-120`; `AutoAssignEligibleAttempt.php:38-188`. This occurs after the acceptance transaction and exceptions are logged, not rolled back. |
| `ReconsiderAdmissionAttempt` then `ReconcileReconsideredAttempt` | UC-EXM-013 | `ReconsiderAdmissionAttempt.php:29-98`; `ReconcileReconsideredAttempt.php:28-79`. Failed reconciliation is logged after the admission decision, with no retry contract inspected. |
| `notifications:send-exam-reminders` windows 72h/24h daily at 06:00 and 2h/1h every 15 minutes | UC-EXM-014 | `SendExamRemindersCommand.php:45-188`; `routes/console.php:11-14`. It freezes policy and emits intents; no live provider or schedule command run. |
| Demo stage seeders which call exam Actions, including `system/app/Testing/Seeders/Stages/SeedGradingStage.php:119-123`, plus matching Consultation, Enrollment, and Program stage seeders | UC-EXM-009 | Demo journey fixture creation only, not a production event. No seeder executed. Stage caller source branches were not exhaustively inspected. |
| `FinalizeGradingSession` and `PrepareResultDocument` invoke `AutoAssignEligibleAttempt` with the consultation domain | Cross-domain handoff only | `system/app/Assessment/Actions/FinalizeGradingSession.php:30-99`; `system/app/Release/Actions/PrepareResultDocument.php:42-166`. These are not exam assignment callers; they can initiate downstream consultation assignment after grading/result readiness. |

## 5. Cross-domain handoffs and unresolved contracts

| From | To domain | Condition | Contract and gap |
|---|---|---|---|
| UC-EXM-012 | Admissions | Registrar acceptance succeeds | `AcceptAdmissionAttempt.php:34-120`; admission commit/audit/notice precedes a separate best-effort continuous assignment. Acceptance test-to-autoassignment coupling was not proven. |
| UC-EXM-005, UC-EXM-009 | Communications | Publish/cancel/unpublish/start/close/duty assignment/reminder intent | `PublishExamSession.php:192-254`; `CancelExamSession.php:75-124`; `StartExamSession.php:63-90`; `CloseExamSession.php:110-140`; `SendExamRemindersCommand.php:135-181`. Intents enqueue after commit; delivery/provider success is not implied. |
| UC-EXM-009 | Assessment / Grading | Session closes or auto-closes | `CloseExamSession.php:60-108` opens `GradingSession`; `system/app/Assessment/Support/GradingRoster.php` is the downstream roster owner and was not fully inspected here. Source tests confirm present submitted assignments eligible, absent/void excluded. |
| UC-EXM-007 | Assessment / Grading | Direct Assessment cohort commits | `CreateDirectAssessmentCohort.php:92-127` creates present/submitted records and open grading directly. Direct Assessment spec requires canonical scoring/finalization/release afterward; no score is fabricated. |
| UC-EXM-014 | Notifications | Reminder or publication policy creates a notice intent | `ExamNotificationPolicy.php:26-189`; `SendExamRemindersCommand.php:102-181`; provider and durable delivery guarantees belong to Communications audit. |
| UC-EXM-009 / UC-EXM-010 | OMR / Assessment | Published snapshot seats a roster; close creates submission receipts | `PublishExamSession.php:269-468`; `CloseExamSession.php:60-108`. Institutional answer-sheet/booklet validity and physical print/device evidence are not established by synthetic tests. |
| UC-EXM-013 | Admission and Consultation | Admission decision is reconsidered | `ReconcileReconsideredAttempt.php:28-135` has distinct exam and consultation mutex passes. It cancels only batch/continuous exam assignments. Failure can leave assignment state inconsistent with reconsidered admission. |
| `FinalizeGradingSession` / `PrepareResultDocument` | Consultation | Grade finalized or result document prepared | `FinalizeGradingSession.php:87-97`; `PrepareResultDocument.php:160-164`. These callers pass consultation domain and do not make new exam assignments. |

Unresolved decisions/evidence include missed-exam/re-exam limits; exact target resource scope for Action-only or controller-free calls; future-date and effective-end eligibility; post-publication roster immutability; exact cross-session seat behavior; Registrar versus Test Administrator Direct Assessment authority; distinct system actor identity; reconciliation retry on reconsideration errors; and institution-approved material availability. No result here elevates a legacy disposition over an approved OpenSpec.

## 6. Activity diagrams

These are source-derived activity views. They include unexercised branches and do not claim UML conformance, physical procedure, actual notification delivery, or institutional acceptance.

### 6.1 Schedule, open, reserve, close booking, and publish (UC-EXM-001, UC-EXM-002, UC-EXM-005)

```mermaid
flowchart TD
  subgraph Guidance_Test_Administrator[Guidance Test Administrator]
    A([Entry: open Exam Scheduling]) --> B{Has guidance.exam.schedule?}
    B -- no --> X[Denied]
    B -- yes --> C[Create or edit a draft session]
    C --> D{Room suitable, chronology valid, no room overlap?}
    D -- no --> D1[Conflict: correct room or schedule]
    D -- yes --> E[Assign applicants manually or preview cohort]
    E --> F{Cohort preview still current?}
    F -- no --> F1[409 stale plan; refresh and preview]
    F -- yes --> G[Commit assignment batch]
    G --> H{Open reservation now?}
    H -- yes --> I[Set open_for_reservation]
    H -- no --> P[Keep staff-only; publish when ready]
    I --> J[Close reservation when staff chooses]
    J --> P
  end
  subgraph Applicant[Applicant]
    I --> K[Open own schedule page]
    K --> L{Own accepted attempt?}
    L -- no --> L1[Denied or pending acceptance]
    L -- yes --> M{Open slots in attempt cycle?}
    M -- no --> M1[Waiting state]
    M -- yes --> N{Session has capacity and attempt unassigned?}
    N -- no --> N1[Reservation conflict; choose another slot]
    N -- yes --> O[Reserve selected slot]
    O --> O1{Session already published?}
    O1 -- no --> O2[Assigned; official schedule awaits staff publication]
    O1 -- yes --> O3[Published schedule is visible]
  end
  subgraph Examination_System[Examination system]
    E --> Q[Planning mutex, locked targets, current eligibility/capacity]
    Q --> G
    O --> R[ReservationGuard locks session then attempt]
    R --> S[Assignment and audit commit]
    S --> T[Queue reservation notice after commit]
    P --> U{Active room, schedule, roster, usable booklet, answer sheet, compatible seating and capacity?}
    U -- no --> U1[Blocked; no publication or material snapshot]
    U -- yes --> V[Lock and fingerprint current roster/material]
    V --> W[Create frozen material snapshot and seat allocations]
    W --> Y[Publish and queue applicant notice after commit]
  end
  Y --> Z([Exit: published schedule, monitoring may begin])
  O2 --> Z2([Exit: assignment exists but official schedule is not published])
```

### 6.2 Cohort distribution preview and atomic commit (UC-EXM-004)

```mermaid
flowchart TD
  subgraph Guidance_Test_Administrator[Guidance Test Administrator]
    A([Entry: choose cycle, targets, sort, and packing]) --> B{Has guidance.exam.schedule?}
    B -- no --> X[Denied]
    B -- yes --> C[Request non-mutating preview]
    C --> D{Targets are same-cycle draft staff-only with active room and capacity?}
    D -- no --> D1[Reject invalid target selection]
    D -- yes --> E[Review deterministic assignments and unassigned count]
    E --> F[Submit plan hash and expected session versions]
  end
  subgraph Examination_System[Examination scheduling system]
    C --> G[Lock exam cycle planning mutex and target sessions]
    G --> H[Build accepted unassigned candidate pool]
    H --> I[Order sessions/candidates and compute capacity quotas]
    I --> J[Return fingerprinted plan]
    F --> K[Lock targets and planned attempts]
    K --> L{Versions, target invariants, candidate pool, capacity, and hash still match?}
    L -- no --> M[409 stale plan; write nothing]
    L -- yes --> N[Insert batch assignments, bump touched versions, optional auto-assign flag]
    N --> O[Commit aggregate audit]
  end
  O --> P([Exit: batch-origin active assignments; publication remains separate])
```

### 6.3 Examination conduct and close reconciliation (UC-EXM-008, UC-EXM-009, UC-EXM-010)

```mermaid
flowchart TD
  subgraph Test_Administrator[Guidance Test Administrator]
    A([Entry: open conduct session]) --> B{Schedule capability or active duty on this session?}
    B -- no --> X[Denied]
    B -- yes --> C[Review active roster and material seats]
    C --> D[Start session or oversee conduct]
    D --> E[Record attendance for every active assignment]
    E --> F{Outcome?}
    F -- present --> G[Present examinee]
    F -- absent --> H[No-show]
    F -- void --> I[Present but did not submit, for example walkout]
    G --> J[Record submission in conduct window if captured]
    J --> K[Close session]
    H --> K
    I --> K
  end
  subgraph Proctor[Session duty Proctor]
    P[Open assigned session] --> B
    P --> Q[QR check-in or manual attendance]
    Q --> F
    Q --> R[Record individual submission when authorized]
    R --> K
  end
  subgraph Scheduler[Auto-close scheduler]
    S([Scheduled every 15 minutes]) --> T[Scan overdue published/in-progress sessions after 15-minute grace]
    T --> U{Any active assignments or any attendance record?}
    U -- no --> V[Cancel zero-attendance session]
    U -- yes --> W[Mark unrecorded active assignments absent]
    W --> K
  end
  subgraph Examination_System[Examination state owner]
    K --> Y{Every active assignment has attendance?}
    Y -- no --> Y1[Close conflict; record missing attendance]
    Y -- yes --> Z[Create missing submission only for present outcomes]
    Z --> AA{Published snapshot and each present assignment has active seat?}
    AA -- no --> AB[Fail closed; preserve session open]
    AA -- yes --> AC[Complete session and open GradingSession]
    AC --> AD[Queue completed notice after commit]
  end
  subgraph Assessment[Assessment and Grading]
    AC --> AE[Build eligible grading roster from present plus submitted]
    AE --> AF([Exit: score entry owns the next transition])
  end
  AD --> AF
```

## 7. Manual disposition

- **Explain with caveat:** Draft planning, the two distinct assignment paths, applicant booking, cohort preview/commit, monitoring/duty, conduct attendance, close reconciliation, and reminder policy can be explained from source and inspected assertions only. Mention the specific unverified/fenced branches listed in their cards.
- **Blocked:** Calling session publication institution-ready without verified institutional active/finalized Booklet, usable Answer Sheet, required finalized sets, and room-compatible seating material. Calling Direct Assessment contract-complete until Registrar versus Test Administrator authority and exact replay/idempotency are reconciled.
- **Operator-only / explain with caveat:** `sessions:auto-close` and reminder commands are scheduled operational transitions. Source traces establish timing and state branches, not that a scheduler, worker, delivery provider, or seed is currently running.
- **Research-only:** Physical applicant check-in/QR camera procedure, real answer-sheet printing/capture provenance, stakeholder-confirmed absence/walkout policy, retake limits, actual provider delivery, and tenant-scope behavior not verified in this audit.

This register does not claim runtime pass, institutional acceptance, complete route parity beyond the fixed snapshot, or exhaustive handling of every possible input.
