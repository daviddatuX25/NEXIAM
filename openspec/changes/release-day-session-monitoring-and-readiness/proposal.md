## Why

The Release Day dashboard (`/consultation`) originally showed only sessions scheduled for today, forcing staff to leave the operational hub for `/consultation/sessions` whenever an applicant from an upcoming Release Day session arrived early or when a future session needed to be opened early on today's board. In addition, the right-hand sidebar prioritized unscheduled walk-ins over upcoming scheduled Release Day sessions, session slots displayed single start timestamps instead of time ranges, and result-sheet printing controls did not adapt to whether an examinee's current result sheet was already confirmed printed.

## What Changes

- **Right Sidebar #1 — `Pending Release Sessions` (Closest Upcoming First):** Move non-today `published` Release Day sessions into the primary right-hand sidebar panel with search, sort, pagination, and expandable per-session applicant dropdowns so staff can either advise an individual early arrival directly or open the entire session for today.
- **Open Session Early for Today (`POST /consultation/sessions/{session}/open`):** Add a confirmation dialog and `StartConsultationSession` action (`published` → `in_progress` with optimistic version locking and audit logging) that pulls a future published session onto the Left Column's active Release Day schedule board while preserving its original `scheduled_at` timestamp.
- **Range-Based Active Schedule & Free Same-Day Session Switching:** Display session time ranges (e.g., `08:00 AM – 09:30 AM`) across active schedule tabs, batch summary headers, applicant cards, and sidebar session headers; allow staff to switch freely across all of today's scheduled sessions and any `in_progress` session opened early.
- **Right Sidebar #2 — `Results Not Printed Yet & Walk-Ins` & Conditional Print Action:** Reframe the unscheduled result-ready pool around print readiness (`All`, `Needs Print`, `Printed` filter pills). Across all dashboard lists (Active Schedule, Pending Release Sessions, and Unprinted/Walk-Ins), render the modular `<PrintDocumentsSlot>` action when `release_day_readiness === 'needs_print'` and render only a subtle `Printed` / `Ready for Release Day` badge (hiding the print button) when `release_day_readiness === 'ready'`.
- **Current Release Day Navigation Vocabulary:** Maintain `Release Day` and `Release Day Scheduling` in staff navigation and `Release Day > [Release Day session] > <applicant reference>` in Guidance advising breadcrumbs using standard Lucide icons and theme tokens (no emojis).

## Capabilities

### New Capabilities
- `release-day-session-monitoring`: Range-based active Release Day schedule, sidebar Pending Release Sessions with expandable rosters and early session opening (`in_progress`), and conditional print-readiness actions/badges across Release Day queues.

### Modified Capabilities

## Impact

- Affected areas: `StartConsultationSession`, `ConsultationSessionController`, `ConsultationDashboardQuery`, `ReleaseDaySessionMonitoringQuery`, `ConsultationDashboardController`, `Consultation/Dashboard.svelte`, `routes/web.php`, staff navigation, and the advising workspace breadcrumb.
- Tests: consultation dashboard/lookup feature tests, early session open lifecycle tests, dashboard consumer tests, navigation tests, and advising breadcrumb consumer coverage.
- No database migration or external dependency required (`consultation_sessions.status = 'in_progress'` and `version` already exist in schema). Existing current result/print receipt authorities remain canonical.