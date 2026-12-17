# Tasks: Restore Legacy Dashboards, Reports, and Operational Monitoring

## 1. Foundation & Primitives
- [x] 1.1 Install `chart.js` into `system/package.json` and verify dependencies.
- [x] 1.2 Register new capability keys in `system/app/Authorization/CapabilityCatalog.php`:
  - `REGISTRAR_REPORTS_VIEW`
  - `GUIDANCE_REPORTS_VIEW`
  - `AUDIT_LOGS_VIEW`
- [x] 1.3 Assign new capability keys to role helpers in `CapabilityCatalog::roleHelperGrants()`.
- [x] 1.4 Build reusable Chart & Bento primitives in `system/resources/js/Components/kit/`:
  - `LineChart.svelte`
  - `DoughnutChart.svelte`
  - `BentoCard.svelte`

## 2. Staff Main Dashboard (/staff)
- [x] 2.1 Implement `system/app/Staff/Queries/StaffDashboardProjection.php` with persona data shaping and cycle-scoped queries.
- [x] 2.2 Update `system/app/Http/Controllers/Staff/HomeController.php` to pass projection data.
- [x] 2.3 Rebuild `system/resources/js/Pages/Staff/Home.svelte` with 12-column Bento Grid layout.
- [x] 2.4 Add and pass Pest test `tests/Feature/Staff/StaffDashboardTest.php`.

## 3. Reports & Analytics Hub (/reports)
- [x] 3.1 Implement `system/app/Reports/Queries/ReportProjection.php` for demographic and pipeline distributions.
- [x] 3.2 Create `system/app/Http/Controllers/Reports/ReportController.php` with view and CSV export endpoints.
- [x] 3.3 Register `/reports` routes in `system/routes/web.php` and expose in `StaffNavigationBuilder.php`.
- [x] 3.4 Create `system/resources/js/Pages/Reports/Index.svelte`.
- [x] 3.5 Add and pass Pest test `tests/Feature/Reports/ReportsHubTest.php`.

## 4. Exam Monitoring Live Telemetry (/exams/monitoring)
- [x] 4.1 Update `system/app/Http/Controllers/Examination/ExamMonitoringController.php` to include active room telemetry stats.
- [x] 4.2 Enhance `system/resources/js/Pages/Examination/MonitoringIndex.svelte` with top telemetry ticker, LIVE radar beacon, and 15s auto-refresh.
- [x] 4.3 Add and pass Pest test `tests/Feature/Examination/ExamMonitoringTelemetryTest.php`.

## 5. Audit Log Explorer (/staff/logs)
- [x] 5.1 Implement `system/app/Staff/Queries/AuditLogProjection.php` querying `audit_events`.
- [x] 5.2 Create `system/app/Http/Controllers/Staff/AuditLogController.php` with search, filter, and CSV export.
- [x] 5.3 Register `/staff/logs` route in `system/routes/web.php`.
- [x] 5.4 Create `system/resources/js/Pages/Staff/Logs/Index.svelte` with filter toolbar and JSON payload modal.
- [x] 5.5 Add and pass Pest test `tests/Feature/Staff/AuditLogExplorerTest.php`.

## 6. Verification & Quality
- [x] 6.1 Run `vendor/bin/pint --dirty --format agent` to ensure styling compliance.
- [x] 6.2 Run `npm run build` inside `system/` to ensure clean TypeScript/Svelte compilation.
- [x] 6.3 Run all focused feature tests: `php artisan test --filter=StaffDashboard,ReportsHub,ExamMonitoring,AuditLog`.
- [x] 6.4 Browser verify all 4 live routes on `http://127.0.0.1:18000/`.
- [x] 6.5 Update `HANDOFF.md` with demo accounts and verification evidence.

## 7. High-Craft Visual Modernization & Sensory Experience
- [x] 7.1 Centralize design tokens in `system/resources/css/app.css`: Sharp 8px geometry (`--radius: 0.5rem`), Inter academic typography, and AAA dark contrast (`--primary-foreground: oklch(0.18 0.04 148)`).
- [x] 7.2 Implement 3D Optical Depth Card System (`.craft-card-depth` and `.recessed-well`): 1px top specular bevel reflection, saturated glass refraction (`blur(18px) saturate(180%)`), and ambient depth shadow.
- [x] 7.3 Build production Web Audio service in `system/resources/js/lib/sound.js`: SND01 "Sine" 6-tier acoustic hierarchy, opt-in default, `localStorage` persistence, and header toggle button in `StaffLayout.svelte`.
- [x] 7.4 Create Svelte 5 Shimmer Skeleton primitive in `system/resources/js/Components/ui/skeleton/Skeleton.svelte`: directional left-to-right gradient sweep (`shimmerSweep`), zero CLS, and `.content-kick-in` spring ingress.
- [x] 7.5 Upgrade Exam Scheduling (`/exams/sessions` -> `Examination/Index.svelte`): replace "When" with "DATE & TIME", localized 12-hour AM/PM formatting, live capacity fill gauges, and 3D depth cards.
- [x] 7.6 Upgrade Grading Sessions (`/grading` -> `Assessment/Grading.svelte`): "DATE & TIME" column, visual scoring progress meters, attendance exclusion notes, and 3D depth cards.
- [x] 7.7 Upgrade Admissions Registry (`/admissions` -> `Admission/Index.svelte`): "DATE SUBMITTED" column, localized timestamps, recessed credentials wells, and spacious 3D depth cards.
- [x] 7.8 Upgrade Staff Personnel (`/staff/personnel` -> `Staff/Personnel/Index.svelte`): 3D depth cards, initials avatars, recessed office/delegation wells, and tactile action triggers.
- [x] 7.9 Add ambient radial mesh glow to `StaffLayout.svelte` to match the validated UI lab atmospheric lighting.

## 8. Remaining Operational Module Standardization
- [ ] 8.1 Upgrade Rooms & Seating (`/setup/rooms` -> `Setup/Rooms/Index.svelte`): add visual capacity occupancy gauges and 3D depth layout preview cards.
- [ ] 8.2 Upgrade Audit Log Explorer (`/staff/logs` -> `Staff/Logs/Index.svelte`): convert raw ISO strings to localized timestamps, add color-coded category badges, and copyable event hash chips.
- [ ] 8.3 Run full verification suite (Pint, Vite build, Pest tests, browser inspection).

## 9. Registrar Mobile Responsive & Terminology Remediation
- [x] 9.1 Replace "Review Dossier" with institutional "Review Application" in `Admission/Index.svelte` and eliminate duplicate `Open` link.
- [x] 9.2 Eliminate canvas padding nesting: remove duplicate `p-4 sm:p-6` on `Admission/Index.svelte` wrapper and add optional `cardsInset={false}` in `SwitchableListView.svelte`.
- [x] 9.3 Fix card footer actions hierarchy: single primary `Review Application` button + contextual secondary action group (`Accept Application`, `Dismiss Application`, `Reopen Application`).
- [x] 9.4 Fix mobile card geometry: `grid-cols-1 md:grid-cols-2 xl:grid-cols-3`, `min-w-0` on card children, 2-line clamp on applicant names, wrapping preferences well.
- [x] 9.5 Fix mobile dashboard (`Staff/Home.svelte`): `grid-cols-1 sm:grid-cols-2 lg:grid-cols-4`, separate `yoy_delta` from `yoy_comparison_label`, and wrap executive header.
- [x] 9.6 Run `npm run build` so that production assets are compiled, test with live browser, and verify 0px horizontal overflow.

## 10. Post-login Registrar freeze repair
- [x] 10.1 Restore the computed `kpis.dismissed` in `StaffDashboardProjection`; prove the missing-field regression fails before repair and the dashboard feature file passes afterward.
- [x] 10.2 Supply current valid staff session epochs in dashboard tests; verify compiled desktop/mobile rendering and public mobile login/navigation without restart, reset or rebuilding assets.

## 11. Current-Cycle Course Placement Truth
- [x] 11.1 Add a scalar `course_placement` aggregate gated for Guidance by `GUIDANCE_REPORTS_VIEW` (not exam-scheduling/scoring capability alone), scoped to the actor’s institution and active academic cycle, and derived from existing `QuotaReservation` semantics; keep Guidance `academic_scope` null and preserve executive/Registrar and assigned Program Head scope.
- [x] 11.2 Add a nonzero current-cycle placement regression in `tests/Feature/Staffing/StaffDashboardTest.php`; assert quota/default semantics, no applicant/program rows for Guidance, null for Guidance without report authority, and assigned-only Program Head totals.
- [x] 11.3 Correct the roadmap scoring metric to “sessions completed” because its count is completed/finalized exam sessions, not scored applicants or score rows.
- [x] 11.4 Verify the focused dashboard/navigation regressions through the guarded isolated test bootstrap, confirming `nexiam_staff_home_tests_20261019`, rolled-back per-test transactions and no migrations; never use the shared test launcher/`nexiam`. Final result: 18 passed / 266 assertions.
- [x] 11.5 Simplify staff Home to one elapsed-time gauge, remove the duplicate horizontal progress bar and active-day pace card, and render separate Applications, Applicants tested, Exam sessions completed, and Reserved program places metrics with an explicit unavailable state.
- [x] 11.6 Verify frontend regressions, production build, scoped detector/strict OpenSpec, compiled desktop/mobile staff surfaces and the actual public Guidance placement correction; record storage recovery, fixture credentials and publication evidence in HANDOFF and the master checkpoint.

## 12. Role-Tailored Staff Home Views & Quota Placement Alignment
- [x] 12.1 Update `StaffDashboardProjection.php` to authorize campus `academic_scope` and `course_placement` for Guidance counselors (holding consultation or report capability) while preserving strict null exclusion for isolated exam-scheduling alone.
- [x] 12.2 Supply role-tailored operational telemetry for Guidance (`today_release_appointments`, `pending_scoring`, `open_referrals`, `open_inquiries`) in `StaffDashboardProjection.php`.
- [x] 12.3 Refactor `Staff/Home.svelte` into clean, minimal, role-tailored cockpits adhering to UI theme and design philosophy (Guidance, Registrar, Academic Leader, Executive), eliminating redundant counters and empty placeholder dashes, removing OMR as primary highlight, and avoiding the term "intake" on staff cards.
- [x] 12.4 Update feature tests in `StaffDashboardTest.php` and verify isolation.
- [x] 12.5 Compile and verify frontend build (`npm run build`), ensuring 0px horizontal overflow and clean type checking.

## 13. Two-choice preference statistics reconciliation
- [x] 13.1 Align staff Home preference counts and quota demand with the ICAT two-choice contract; preserve historical slot 3 and all advising pools, recommendations, selection and authorization behavior.
- [x] 13.2 Correct Home, Reports and applicant walkthrough preference wording without changing their layouts or advisory-option limits.
- [ ] 13.3 Verify scoped historical-third exclusion and first/second inclusion, report and dashboard behavior, and actual rendered surfaces; record isolated evidence and handoff.
