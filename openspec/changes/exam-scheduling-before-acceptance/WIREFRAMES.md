# Wireframes & State-to-Action Matrix — Exam Scheduling Before Acceptance

Reuses existing Svelte/Inertia UI kit (`StaffLayout`, `ApplicantLayout`, `Card`, `Badge`, `Button`, `InfoPopover`, `ReservationSlotList`, `ReservationConfirmSheet`, `ApplicantScheduleCalendar`, `IcatApplicationFormDownloads`). No new dashboard or custom visual tokens.

## 1. Desktop & Mobile Sketches

### A. Staff Setup (`Setup/Cycles/Edit.svelte`)

```text
DESKTOP (>=1024px)
+-----------------------------------------------------------------------------+
| Setup > Academic Years > Edit                                               |
+---------------------------------------+-------------------------------------+
| Application Window Card               | Active Academic Year Card           |
|  School year [2025-2026]              |  * Active Academic Year             |
|  Semester    [1st Semester v]         |                                     |
|  Start [date]  End [date]             | Email & Notifications Card          |
|  ------------------------------------ |  [Manage Email & Notifications]     |
|  Exam scheduling policy (i)           |                                     |
|  [x] Allow exam scheduling before     |                                     |
|      Registrar acceptance (per intake)|                                     |
|  Note: Pending applicants in this     |                                     |
|  intake may reserve/auto-assign and   |                                     |
|  sit published exams. Document review |                                     |
|  and clearance stay separate.         |                                     |
|  [Save]  [Cancel]                     |                                     |
+---------------------------------------+-------------------------------------+

MOBILE (390px) — single stacked column, full-width min-h-11 tap targets,
same switch + concise helper note above [Save] / [Cancel].
```

### B. Applicant Exam Schedule (`Applicant/Schedule.svelte`)

```text
DESKTOP                                  MOBILE (390px)
+------------------------------------+   +----------------------------------+
| Your status / Exam Schedule        |   | INSTITUTION BRAND     Bell Acct  |
+------------------------------------+   +----------------------------------+
| [Application review: Pending]      |   | [Review: Pending] [Exam: Ready]  |
| [Schedule: Reserved / Published]   |   +----------------------------------+
| (independent badges; color + text) |   | Seat reserved · awaiting pub.    |
|                                    |   | "You reserved Slot A. Your room, |
| Action/Slot Panel:                 |   |  date, and time appear once      |
| - calendar_open -> Slot list/cal   |   |  Guidance publishes the batch."  |
| - reserved draft -> awaiting pub.  |   |                                  |
| - published -> Date/Time/Room +    |   | Official ICAT paper copy         |
|   Form 1b permit + concise hint:   |   | "Already printed Form 1b? Copy   |
|   "Already printed Form 1b? Copy   |   |  the date, time, and room shown  |
|    the date, time, and room shown  |   |  here. No need to reprint."      |
|    here. No need to reprint."      |   | [Download Form 1b permit cut]    |
+------------------------------------+   +----------------------------------+
```

### C. My Application (`Applicant/MyApplication.svelte`)

- Keeps combined Form 1a/1b download card with single concise hint before schedule publication:
  *"To avoid printing twice, wait until your exam schedule is published. You can print now and add the schedule by hand later."*

## 2. State-to-Action Table (`Applicant/Schedule.svelte` & Portal)

| State (`page_state` / Condition) | Badge / Non-color Signal | Displayed Status Copy & Focus/Live Behavior | Available Actions |
|---|---|---|---|
| `loading` / `checking` (`scheduleSnapshotStatus === 'checking'`) | Neutral spinner + label `Checking latest schedule` | `role="status"` (`aria-live="polite"`): *"Checking the latest published schedule. Do not copy its date, time, or room until confirmed."* | Print Form 1b hidden; refresh button disabled while checking |
| `pending_acceptance` (gate ON, `status = pending` or `needs_correction`) | Amber/neutral badge `Acceptance required first` | *"Exam scheduling opens after your application is accepted."* | None on schedule (link to correction if `needs_correction`) |
| `calendar_open` (`isExamEligible()`, open slots exist) | Primary badge `Eligible to reserve` + review badge (`Pending review` or `Accepted`) | Shows open-reservation slots; keyboard-navigable list/calendar -> opens `ReservationConfirmSheet` with focus trap & visible focus ring | Select slot -> Confirm reservation (`ReserveExamSlot`) |
| `waiting_for_reservation_open` (eligible, 0 open slots) | Neutral badge `Awaiting open slots` | *"{Review status preserved.} No exam slots are open for self-reservation yet. Guidance may still assign you directly."* | Read-only status; notification bell / refresh |
| `waiting_for_reservation_open` (all open slots full) | Amber badge `No open slots available yet` | *"All currently open reservation sessions are full. Check back later or wait for Guidance assignment."* | Read-only status |
| `assigned_tentative` (seat reserved/auto-assigned, session `draft`) | Blue/amber badge `Seat reserved · awaiting publication` | Shows reserved session notice **without** exposing tentative room/date/time; allows slot switch only if open slots & `isExamEligible()` | Switch slot (when eligible & open slots exist); Form 1b unavailable |
| `assigned_published` (session `published`/`in_progress`/`completed`) | Emerald badge `Schedule published` (+ `Review: Pending` or `Accepted`) | Announces published date, Manila time, room, directions, seating, and concierge guidance; enables Form 1b permit & concise copy hint | View Exam Day, Wayfinding, **Download Form 1b permit cut** (when complete & online) |
| `assigned_published` + `print-unavailable` (missing room/interval or offline/failed) | `role="alert"` inline error | *"Could not confirm the latest schedule. Reconnect or refresh before copying any Form 1b date, time, or room."* (or inline render retry) | Retry check / Retry print (keeps saved record intact) |
| `withdrawn` / `dismissed` (`STATUS_DISMISSED` / closed) | Destructive badge `Application dismissed` (`role="status"`) | Future reservation cancelled; shows dismissal reason and Registrar contact note; completed/attended records stay historical | Read-only closed summary |
| `stale/conflict` (slot filled, policy flipped ON concurrently, stale version) | `role="alert"` inline error above slot picker | Inline actionable message (`aria-live="assertive"` / alert): e.g., slot full or policy changed; reloads fresh projection on dismiss/retry | Refresh slot list cleanly |

## 3. Accessibility Checklist
- Keyboard tab order: Skip link -> Header nav -> Review/Schedule status summary -> Actionable slot cards (`<button>` / `ReservationConfirmSheet`) -> Download/Print control.
- Focus rings (`focus-visible:ring-2 focus-visible:ring-ring`) and `min-h-[44px]` touch targets on all switches, buttons, and links.
- Eligibility and review status ALWAYS pair text badges/icons with semantic copy — color never conveys state alone.
