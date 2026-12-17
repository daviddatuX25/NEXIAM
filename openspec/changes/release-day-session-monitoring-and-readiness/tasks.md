## 1. Failing Behavior Contracts

- [x] 1.1 Add a Release Day HTTP regression covering a current printed walk-in with no appointment and a published session outside today; assert the walk-in readiness state, separate session visibility, unchanged daily schedule, and institution/cycle/capability boundaries.
- [x] 1.2 Add consumer tests for the collapsed non-today session list, `Ready for Release Day` versus `Needs Result Sheet Print`, manual applicant lookup focus, Release Day sidebar wording, and the advising breadcrumb without old Consultation/Counselling labels.

## 2. Scoped Read Projections

- [x] 2.1 Add `ReleaseDaySessionMonitoringQuery` for bounded published/in-progress sessions scheduled outside today, scoped to the actor's institution and active academic cycle, with room and active assignment counts.
- [x] 2.2 Project that read-only list through `ConsultationDashboardController` without changing today's schedule, existing capability checks, or session lifecycle.
- [x] 2.3 Batch current prepared-document and current confirmed print-receipt state for walk-in rows; remove per-row readiness re-query and return a truthful readiness status. Update direct lookup's successful label to `Ready for Release Day`; do not use print-job readiness or legacy `result_printed_at` as current print evidence.

## 3. Release Day Presentation and Navigation

- [x] 3.1 Add the collapsed `Other Release Day sessions` list and existing roster links to `Consultation/Dashboard.svelte`; retain the current daily schedule and the existing full scheduling destination.
- [x] 3.2 Render `Ready for Release Day` or `Needs Result Sheet Print` on eligible walk-in rows without changing queue membership or consultation eligibility.
- [x] 3.3 Label the staff scheduling navigation `Release Day Scheduling` and replace Guidance advising breadcrumbs with `Release Day`, optional `Release Day session`, and applicant reference; preserve Program Head breadcrumbs and all internal routes.

## 4. Verification and Handoff

- [x] 4.1 Run the focused Pest/Vitest tests, scoped Pint, new-test Prettier check, production build, strict OpenSpec validation, and compiled Compose browser checks at desktop/mobile widths; record visibility/readiness/navigation/lifecycle evidence. Record existing whole-file formatting drift and OMR setup blockers in HANDOFF; make no broad restyle or full-suite claim.
- [x] 4.2 Update HANDOFF with staff/applicant login status, seed/recreate steps, expected starting state, URLs, exercised evidence and blockers; record the feature checkpoint in `docs/GREENFIELD-MASTER-REFERENCE.md`.

## 5. Slice 2 — Pending Release Sidebar Swap, Early Session Open, Range Display & Conditional Print

- [x] 5.1 Add failing feature tests in `DirectConsultationTest.php` covering: (a) `POST /consultation/sessions/{session}/open` transitioning a future `published` session to `in_progress` with version check and audit logging while preserving `scheduled_at`, (b) `in_progress` non-today sessions moving into `today_schedule` with `time_range` and per-applicant `release_day_readiness`, and (c) `other_sessions` (`Pending Release Sessions`) returning inner assigned applicants with batched `release_day_readiness` (`ready` vs `needs_print`).
- [x] 5.2 Implement `StartConsultationSession` action and `ConsultationSessionController::open` (`POST /consultation/sessions/{session}/open`, route `consultation.sessions.open`), gated by `guidance.consultation.decide` or `guidance.consultation.plan` within institution/active-cycle scope.
- [x] 5.3 Update `ConsultationDashboardQuery` and `ReleaseDaySessionMonitoringQuery` to project session `time_range` (`08:00 AM – 09:30 AM`), include `in_progress` sessions in `today_schedule`, batch `release_day_readiness` (`ready` vs `needs_print`) across `today_schedule` and `other_sessions` applicants, and include expandable applicant rosters + `version` on `other_sessions.items`.
- [x] 5.4 Update `Consultation/Dashboard.svelte` using existing UI kit components and Lucide icons (no emojis): (a) display session time ranges and allow free switching across active schedule tabs, (b) swap the top Right Sidebar to `Pending Release Sessions` with search, `SortDropdown`, pagination, expandable per-session applicant dropdowns, and the `Open for Today` confirmation dialog, (c) reframe the second Right Sidebar panel as `Results Not Printed Yet & Walk-Ins` with `All | Needs Print | Printed` filter pills, and (d) conditionally render `<PrintDocumentsSlot>` only when `release_day_readiness === 'needs_print'` while showing a subtle `Printed` / `Ready for Release Day` badge when `ready`.
- [x] 5.5 Update and run Vitest consumer tests (`release-day-dashboard.test.ts`), focused Pest feature tests (`DirectConsultationTest.php`), scoped Pint, production Vite build, `openspec validate release-day-session-monitoring-and-readiness --strict`, and compiled browser smoke at desktop (1440px) and mobile (390px); update `HANDOFF.md` and `docs/GREENFIELD-MASTER-REFERENCE.md`.

## 6. Sidebar Containment and Disclosure — Founder Refinement

- [x] 6.1 Bound the existing right-hand queues in `Consultation/Dashboard.svelte` with independent keyboard-accessible scrolling and desktop sticky positioning; preserve mobile queue tabs.
- [x] 6.2 Add a labeled Show/Hide control for Pending Release Sessions, retaining its count and local filters/roster state while collapsed; leave authorization, lifecycle and print boundaries unchanged.
- [x] 6.3 Exercise disclosure/state retention in the frontend regression and compiled desktop/mobile browser; run the focused test, build and strict OpenSpec validation, then update the handoff and master checkpoint.

## 7. Draft Assignment Visibility — Founder Correction

- [x] 7.1 Keep result-ready applicants with draft-only active assignments in the lower right queue; exclude draft sessions from today's board and retain publication as the date-appropriate session-group handoff. Preserve print readiness and adjacent eligibility/scope rules.
- [x] 7.2 Prove draft → published transitions for today/future sessions and printed/unprinted applicants with focused HTTP regression coverage; inspect compiled desktop/mobile, run scoped Pint/build/OpenSpec, and update HANDOFF/master checkpoint without protected-data writes. Evidence: Pest 8/123, frontend 2, Vite 1m 1s, detector clean, 1440px/390px browser without overflow/errors; populated transitions use isolated HTTP fixtures.

## 8. Scheduled-first Sidebar and Applicant Names — Founder Refinement

- [x] 8.1 Default secondary Walk-In/Re-Advising bodies to collapsed, preserving counts, mounted filters and mobile tab access; constrain desktop queues below header/statistics without nested scrolling.
- [x] 8.2 Include the actual belongs-to identity foreign key in the pending-session projection; display wrapping names alongside references, retaining scope/readiness/action rules.
- [x] 8.3 Run focused backend/frontend regressions, Pint/build/OpenSpec and compiled desktop/short/mobile interaction checks; record actual evidence and reusable credentials/recreation in HANDOFF and master checkpoint. Pest1/35, frontend2, Vite1m9s, strict validation/Pint/detector passed; compiled isolated desktop/mobile checks and shared name read exercised (HANDOFF §11).

## 9. Applicant Coverage and Early Printing — transferred, not implemented (2026-10-20)

The next-cut tasks formerly recorded here as 9.1–9.6 are superseded and fully carried by [`individual-score-readiness-and-release-workspace/tasks.md`](../individual-score-readiness-and-release-workspace/tasks.md), specification [#54](https://github.com/daviddatuX25/NEXIAM/issues/54), and implementation tickets #55–#58. Execute them only under that change; do not run a duplicate sidebar/scoring implementation queue here. Historical decisions and source investigation remain in this change's design. Founder selected atomic individual locking **when existing Prepare succeeds**, including printing hub/roster visibility and actual preview/PDF/confirmed-print behavior before batch finalization. No feature implementation is claimed.
