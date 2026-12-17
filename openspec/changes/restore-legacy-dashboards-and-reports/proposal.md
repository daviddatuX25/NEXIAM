# Change: Restore Legacy Dashboards, Reports, and Operational Monitoring

## Why

Greenfield currently leaves `/staff` as an empty developer debug card ("E1 identity" raw JSON), lacks a centralized `/reports` analytical export hub, lacks live-ops telemetry on `/exams/monitoring`, and has no staff-facing viewer for recorded `audit_events`. In the legacy application, these views provided staff with vital operational situational awareness, seasonal cohort tracking, and official census exports.

Restoring these surfaces now recovers the full operational power of the product while strictly adhering to greenfield guardrails:
1. **No Monolithic Leaks:** Dashboards and reports are strictly capability-gated and shaped per persona (`Registrar` vs. `Guidance Counselor` vs. `Program Head`).
2. **Read Scalability:** Replaces legacy unindexed raw table-scanning SQL with typed, cycle-bounded, indexed read projections (`StaffDashboardProjection`, `ReportProjection`).
3. **Institutional Realities:** Replaces generic SaaS month-over-month comparisons with seasonal academic cohort metrics (YoY cycle growth and approved quota capacity targets).
4. **Non-Interference:** Leaves active E2 admissions intake, exam scheduling, scoring, system setup, personnel, and OMR worktrees untouched.

## What Changes

- **Staff Main Dashboard (`/staff`):** Replaces the placeholder card in `system/resources/js/Pages/Staff/Home.svelte` with an elevated 12-column Bento Grid dashboard driven by `StaffDashboardProjection`. Shapes metrics server-side based on `ActorScope` (Registrar admissions funnel vs. Guidance testing conduct vs. Program Head quota).
- **Reports & Analytics Hub (`/reports`):** Adds a new capability-gated controller and Inertia view with tabbed Registrar and Guidance export catalogs, demographic distribution charts, and auditable 1-click XLSX/PDF downloads.
- **Exam Monitoring Real-Time Telemetry (`/exams/monitoring`):** Enhances `Examination/MonitoringIndex.svelte` with a non-intrusive live-ops header containing an animated LIVE status radar beacon, aggregate active room counters (present, absent, submitted), and 15-second background auto-polling.
- **Audit Log Explorer (`/staff/logs`):** Adds a secure, capability-gated administrative viewer for existing database `audit_events` with category/event/actor filters, a formatted JSON payload inspector, and filtered CSV exports.
- **Design System & Primitives:** Integrates `chart.js` and provides high-craft Svelte primitives (`LineChart.svelte`, `DoughnutChart.svelte`, `BentoCard.svelte`) adhering to the home page's 20px radii, ambient lighting, and dark/light mode parity.

## Capabilities

### New Capabilities
- `reports-analytics-workspace`: Server-projected reporting hub with cycle filtering, demographic distribution read models, and attributable file export commands.
- `audit-log-explorer`: Filterable security audit trail explorer with formatted JSON payload inspection and CSV streaming.

### Modified Capabilities
- `staff-home-dashboard`: Upgraded from raw identity debugging to capability-shaped bento operations projection.
- `exam-monitoring-telemetry`: Non-intrusive live telemetry strip added to conduct index.

## Impact

- Target code: `system/app/Staff/`, `system/app/Reports/`, `system/app/Examination/`, `system/resources/js/Pages/`.
- Zero database schema migrations required (queries against existing indexed tables and `audit_events`).
- CapabilityCatalog updated with `REGISTRAR_REPORTS_VIEW`, `GUIDANCE_REPORTS_VIEW`, and `AUDIT_LOGS_VIEW`.
- No interference with existing OpenSpec changes or active feature worktrees.
