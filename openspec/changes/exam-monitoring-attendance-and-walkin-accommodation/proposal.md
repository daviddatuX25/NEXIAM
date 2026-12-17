# Change Proposal: Exam Monitoring Attendance Simplification & Walk-in Accommodations


## Founder amendment — Calendar-default Exam Monitoring hub (2026-10-28)

The Exam Monitoring hub (`/exams/monitoring`) SHALL default to the shared Calendar/DateStrip/Session Tile view already used by Exam Sessions. Calendar SHALL be available on both Active Conduct and Conduct History, using only the rows already supplied for the selected tab; Conduct History remains server-paginated. Auto/responsive, Table, and Cards SHALL remain selectable. Existing search, room/date/status filters, pagination, 15-second polling, offline-stale messaging, capability checks, and session lifecycle behavior SHALL remain unchanged. Selecting a layout or calendar date SHALL be local-only and SHALL NOT issue another query or mutate exam data. Each tile’s primary action SHALL open the existing session-monitoring route, labeled “Open Station” for active conduct or “Review Roster” for history.

## Founder amendment — True month calendars across staff session scheduling (2026-10-29)

Replace the date-strip-only experience in Exam Scheduling and Exam Monitoring, and add the missing Calendar alternative to Release Day Scheduling, with navigable month grids and selected-date sessions. On desktop the calendar and session list are side by side; on mobile they switch in place as an inner view. Preserve each existing page's list/create/edit/detail journey, filters, sort, selection identities, actions, authorization, pagination, navigation and state handling. Group sessions by truthful available time facts: display a start–end range only when both are supplied; Release Day has only `scheduled_at`, so label the start time alone and never invent an end/duration. Keep Bulk Create preview row identity/order/error semantics unchanged. The owner design §15 and REQ-MON-013 are the binding contract; tasks 15.1–15.7 remain open and no implementation is authorized until those trace and acceptance gates are followed.

## Founder amendment — Multi-date Bulk Create, compact calendar preview, and truthful attendance printing (2026-10-28)

The standalone Bulk Create workflow SHALL keep its existing three room strategies and default single-date behavior, and now SHALL accept an inclusive start/end date range. Each configured room/time row expands once for every calendar date in that range; weekends are included, with no holiday/weekday inference. Session codes across multiple dates SHALL include a stable calendar-date suffix, preserve date-major row order, and stay within the existing 50-session batch limit.

The shared calendar and tile visualization SHALL fit the actual preview container rather than choose a three-column grid from viewport width. Every tile SHALL show its time range, use room labels without duplicated capacity, and describe simple-capacity values as candidate capacity, not assigned seats. Calendar and table previews SHALL project the same ordered rows and map errors to the original submitted index.

An official `session_attendance_sheet` print SHALL NOT render a fabricated/placeholder roster when a selected published exam session has no active in-scope examinees. Preflight SHALL identify that condition to staff and direct rendering SHALL fail closed before PDF/job creation. The roster projection SHALL not invent physical seat numbers for simple-capacity sessions; when assigned seating is frozen, use the actual allocated seat label. Ordinary Monitoring remains Set-free; only the already-authorized frozen multi-Set distribution flow may expose Set assignments.

The founder will redesign the active attendance-sheet DOCX using a rasterized page background and deliberate overlay fields. The exact active DOCX (template ID 3, SHA-256 `1e09c6762bfa9eeacb30792684d2cb9e49b8b36f6a1cb48593d40917356dbad3`) is copied to the private handoff path recorded in `HANDOFF.md`. Do not edit the active source, alter the seeder, or replace the live template until the founder returns the revised DOCX; the returned asset must use the supported `examinees.*` repeating-row contract and must omit the Booklet column from the ordinary attendance form.

## Founder amendment — Bulk Create naming, defaults, and parallel time windows (2026-10-30)

Bulk Create SHALL default to the currently active Academic Year supplied by the server and to **Dedicated per Batch** room propagation, while keeping the other room strategies available. Generated session codes SHALL be standalone sequence codes matching the single-session recommendation (`Batch-01`, `Batch-02`, …) when the optional extra prefix is empty; a supplied prefix SHALL be prepended. Multi-date generation SHALL include a `YYYYMMDD` segment (for example, `Batch-20261030-01`) and retain date-major preview/submission order. The prior `-B01`/`-R11` strategy suffixes SHALL no longer be appended to these standalone codes.

Parallel Rooms SHALL support one or more configurable time windows. Each window SHALL be generated concurrently in every selected room for each date, with deterministic date → time-window → room ordering and the existing 50-session cap. The inclusive date behavior, canonical preview rows, validation mapping, and all current create/authorization boundaries remain unchanged.


## Founder amendment — Test Administrator-only operations and real offline attendance (2026-10-20)

The founder approved retiring the separate Proctor duty workflow. Test Administrators operate sessions within their existing institution/workspace scope without advance per-session staff assignment. This amendment supersedes D-015's active duty overlay and older references to proctor authorization in this change; historical duty rows and audit events remain evidence, not authority. Qualification remains an institutional grant decision, not inferred from a role label.

The current monitor has a cosmetic offline badge and hardcoded outbox count but no attendance outbox. Implement durable, actor/session-scoped manual attendance storage, truthful pending/conflict status, and authorized idempotent reconnect replay. Start/revert/extend/close, walk-in transfers and QR server resolution remain online-only. An already-loaded roster can be used during a connection loss; this cut does not promise cold-start navigation or offline page reload without a service worker.

Replay must not overwrite intervening attendance changes or reopen closed sessions. Unlike the older `exam-monitoring-offline-fallback` design's client-timestamp reconciliation proposal, closed-session work remains a visible conflict for staff review. Client timestamps cannot authorize post-close grading repairs.

## Problem Statement
1. **Attendance / Submission Double-Entry Overhead:**
   In `Examination/Monitoring.svelte`, proctors must currently mark attendance (Present / Absent) and then separately record an exam submission for each examinee (or trigger bulk submission). If proctors close the session without recording submissions, all present candidates are excluded from the `GradingRoster` (GRE-1) and cannot be scored until an administrator performs an out-of-band submission repair with an 8+ character reason. In pen-and-paper examinations where booklets are collected synchronously at session end, this creates severe proctor fatigue and operational failure modes.
2. **Inflexible Exam-Day Walk-ins & Tardy Candidates:**
   On examination days, two critical operational events occur:
   - **Early Arrival (Travel Accommodation):** Candidates traveling from far-flung towns/provinces arrive hours early and request to test in an earlier session to catch transport home before nightfall.
   - **Late Arrival (Mid-day Rescue):** Candidates delayed by transit or weather arrive mid-day after their morning session was sealed and marked absent.
   The current domain models block both: `ReassignApplicantExamSession` hard-rejects transfers out of completed sessions, does not allocate an `ExamAssignmentSeatAllocation` for published sessions (causing downstream OMR failures with `Cannot record submission without an active seat allocation`), and lacks a proctor-accessible UI in the monitoring interface.

## Proposed Changes
1. **Single-Click Attendance & Automated Closure Reconciliation:**
   - Simplify monitoring attendance UX to a single click (**Present** / **Absent**).
   - In `CloseExamSession`, atomically auto-record `ExamSubmissionRecord` for every active examinee marked `present` who does not yet have a submission record, verifying seat allocation presence.
   - Support an explicit exception outcome: `void` (for candidates who left without submitting, were disqualified, or became ill), ensuring they are never falsely auto-submitted into the grading roster.
   - Allow proctors to correct attendance mistakes before session closure.
2. **Dedicated Walk-in / Transfer Action (`AccommodateApplicantExamSession`):**
   - Provide a transactional domain action that moves candidates into a published/in-progress target session.
   - Permit tardy rescue for candidates marked `absent` in a closed session, provided they have zero submission records or scoring history.
   - Dynamically allocate the next unoccupied physical or simple seat from the target session's frozen material snapshot so booklet set and seat references are immutable and valid for OMR scanning.
   - Enforce room and snapshot capacity limits.
   - Require mandatory reason category and audit documentation.
3. **Monitoring Interface Enhancements:**
   - Add an **"Accommodate Walk-in / Transfer"** action and modal to `Examination/Monitoring.svelte` with live candidate lookup, status detection, and reason selection.
   - Streamline table and spatial desk cards to reflect single-click attendance and exception status.

## Non-Goals
- Changing grading scoring eligibility rules (`GradingRoster` still demands `present` + submission record).
- Removing multi-set booklet or physical seating arrangement gates (both remain dynamically respected).
- Allowing retakes for examinees who actually submitted or received scores in an earlier session.
