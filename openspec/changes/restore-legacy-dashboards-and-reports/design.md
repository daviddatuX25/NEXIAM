# Design: Restore Legacy Dashboards, Reports, and Operational Monitoring

## 1. Architectural Architecture & Authority Posture

### 1.1 One Core, GF-21 Capability Enforcement
All read endpoints and file export commands check `CapabilityAuthorizer` against `CapabilityCatalog` keys. No client-side role filtering or Spatie route-middleware role checks:
- `/staff`: Authenticated staff session (`NOTIFY_READ_OWN`). Sub-sections shaped via `ActorScope`.
- `/reports`: Requires `REGISTRAR_REPORTS_VIEW` or `GUIDANCE_REPORTS_VIEW`.
- `/staff/logs`: Requires `AUDIT_LOGS_VIEW` (GF-04 CAP-033).
- `/exams/monitoring`: Requires `GUIDANCE_EXAM_SCHEDULE` or active `ProctorDuty` (D-015).

### 1.2 Query Scalability & Performance Guardrails
To protect against PostgreSQL locks and slow page loads under concurrent staff use:
1. **Cycle Scoping:** All applicant and exam statistics are strictly filtered by `academic_cycle_id`.
2. **Indexed Composite Columns:** Leverages existing database indexes (`academic_cycle_id`, `status`, `created_at`).
3. **Freshness Metadata:** Projections return an ISO-8601 `as_of` timestamp.
4. **Formula-Safe Exports:** CSV/XLSX streams escape leading dangerous characters (`=`, `+`, `-`, `@`) to prevent CSV injection (GF-20 §5).
5. **Attributable Audit:** Export downloads emit an `audit_events` row (`RecordAuditEvent`) recording actor, office, filters, and timestamp.

---

## 2. Server Projections & Read Models

### 2.1 StaffDashboardProjection (`system/app/Staff/Queries/StaffDashboardProjection.php`)
Returns a typed payload tailored to the authenticated actor's capability and office:
```php
final class StaffDashboardProjection
{
    /**
     * @return array{
     *   as_of: string,
     *   active_cycle: array{id: int, code: string, name: string}|null,
     *   registrar: array{kpis: array, growth_trend: array, pipeline_distribution: array, top_courses: array}|null,
     *   guidance: array{kpis: array, session_trends: array, attendance_rate: array}|null,
     *   program_head: array{program: string, quota: int, allocated: int, pending_reviews: int}|null,
     *   course_placement: array{placed: int, quota: int, percent: float}|null,
     *   recent_activity: list<array{id: int, event: string, summary: string, created_at: string}>
     * }
     */
    public function for(User $user): array;
}
```
`course_placement` is a cycle- and institution-scoped scalar summary. Its `placed` value reuses `QuotaReservation` current commitment semantics: distinct attempts represented by current non-terminal selections, an effective latest enrollment stamp, or a latest confirmed clearance receipt; quota is the sum of active programs’ cycle quotas (default 90 where no row exists). It does not count result documents or sheet-issuance records. Guidance receives this aggregate only when the actor has `GUIDANCE_REPORTS_VIEW`, the existing capability used for institution-wide report aggregates; `GUIDANCE_EXAM_SCHEDULE` alone does not authorize it. This adds no applicant or per-program rows, and `academic_scope` remains `null`. Executive/Registrar values derive from their already-authorized program scope, and Program Head values remain within assigned program/department scope unless a stronger Executive/Registrar capability applies. A missing or foreign-institution cycle, missing institution, or absent report authority yields `null`, not a fabricated zero.

Cycle roadmap examination count is the number of present attendance records. The scoring-step count is completed/finalized `ExamSession` rows, not applicant score rows; its display metric is “sessions completed.” The release count is `ResultDocument` rows, not verified issuance receipts.

### 2.2 ReportProjection (`system/app/Reports/Queries/ReportProjection.php`)
Assembles demographic and intake distributions for the selected cycle:
```php
final class ReportProjection
{
    public function for(User $user, ?int $cycleId = null): array;
}
```

---

## 3. Frontend & Component System

### 3.1 Design Primitives & 3D Optical Depth
- **Typography Authority:** `Inter` prioritized centrally in `--font-sans`. Monospace reserved strictly for technical identifiers and fiducials; dates, labels, and numbers use `font-sans` with `tabular-nums`.
- **Sharp Formal Geometry:** Centralized `--radius: 0.5rem` (8px cards, 6px buttons/inputs, 4px badges).
- **3D Optical Depth Card (`.craft-card-depth`):**
  - Translucent gradient surface (`oklch(1 0 0 / 0.88)` to `oklch(0.98 / 0.78)`).
  - Saturated optical refraction: `backdrop-filter: blur(18px) saturate(180%)`.
  - 1px top specular bevel rim: `inset 0 1px 0 0 rgba(255, 255, 255, 0.95)` (light) / `0.16` (dark).
  - Ambient dark pine elevation shadow: `0 12px 28px -8px oklch(0.31 0.02 148 / 0.12)`.
- **Recessed Crystal Wells (`.recessed-well`):** Inner data containers sit in a sunken basin (`inset 0 2px 4px rgba(0,0,0,0.03)` in light, `0.45` in dark), providing a distinct 2-tier spatial plane.
- **LineChart.svelte & DoughnutChart.svelte:** Chart.js wrappers that adapt dynamically to dark/light modes with paired `<p class="sr-only">` screen-reader accessible summaries.

### 3.2 Production Web Audio Architecture (`system/resources/js/lib/sound.js`)
- **Pure Mathematical Sine Synthesis:** Inspired by `snd.dev` SND01 "Sine" (zero external audio file dependencies).
- **Institutional Safety:** Opt-in by default (`enabled: false`), restored from `localStorage`.
- **Lazy Singleton AudioContext:** Created and resumed strictly upon explicit user interaction.
- **6-Tier Acoustic Hierarchy:**
  1. `tick()` (1200Hz -> 900Hz, 14ms): Dials, navigation links, breadcrumb items.
  2. `press()` (480Hz -> 240Hz, 32ms): Primary command buttons and dialog actions.
  3. `success()` (Major 9th chime: C5, E5, G5, B5): Completed task commits and affirmative toasts.
  4. `error()` (Two-tone descending minor dissonance: 420->280Hz, 240->150Hz): Rejection alerts.
  5. `pop()` (360Hz -> 840Hz, 45ms): Drawer, modal, and assistant expansion.
  6. `slot()` (Dual mechanical latch: 900Hz / 1400Hz): Desk and seat reservation.

### 3.3 Zero-CLS Skeleton Loading & Motion Hygiene
- **Directional Shimmer Wave:** Left-to-right gradient sweep (`shimmerSweep`) proven in UX studies to reduce perceived latency by 20% compared to uniform pulsing.
- **Zero CLS Parity:** Pre-allocates exact container dimensions matching final content.
- **Content Kick-In Transition (`.content-kick-in`):** Cross-fade spring ingress (`y: 14px -> 0`, `scale: 0.985 -> 1`) using `cubic-bezier(0.22, 1, 0.36, 1)`.
- **Motion Hygiene:** `lib/motion.js` clears inline `style.transform` on animation completion so CSS hover lifts function without cascade override.
- **Reduced Motion:** Respects `prefers-reduced-motion: reduce` across all animations and indicators.

### 3.4 Simplified staff Home summary — founder amendment (2026-10-19)
- Preserve the existing elapsed-cycle gauge and date context; remove the duplicate horizontal elapsed-time track/pin.
- Replace the nested Operational Pulse cards with one compact Cycle Summary definition list: Applications, Applicants tested, Exam sessions completed, Reserved program places. Remove the secondary active-day pace card.
- Tested and completed-session figures are independent values with explicit units, never a ratio. The session figure describes lifecycle completion, not the presence of scored applicant records.
- Reserved program places consumes the nullable server `course_placement` aggregate, not client-side sums of optional academic rows. A permitted zero renders as zero; unavailable data renders an em dash with an explicit scope message. Existing milestone facts and other Home workflows remain unchanged.
---

## 4. Test Strategy
- `tests/Feature/Staffing/StaffDashboardTest.php`: Proves persona redaction (Registrar intake data, Guidance exam metrics and `GUIDANCE_REPORTS_VIEW`-gated scalar placement only, schedule-only Guidance denied the placement field, and Program Head placement limited to assigned programs); covers current-cycle placement/quota semantics and absence of academic scope rows for Guidance.
- `tests/Feature/Reports/ReportsHubTest.php`: Proves capability-gating, cycle filtering, and audit log generation on CSV export.
- `tests/Feature/Examination/ExamMonitoringTelemetryTest.php`: Proves live counter calculations and proctor duty scope.
- `tests/Feature/Staff/AuditLogExplorerTest.php`: Proves administrative capability gate and event filtering.

## 5. Two-choice statistics reconciliation (2026-10-30)

Legacy `resources/js/Pages/Dashboard.svelte`, `app/Http/Controllers/DashboardController.php`, and `resources/js/Pages/Admin/Reports/Index.svelte` supply the dashboard and reports journeys: PRESERVE their read-only summary shape; REWRITE their role-based authority using the existing GF-21 and scoped projections in §1. ICAT native-intake design §3 and specification require quota demand to include only preference slots 1 and 2, retaining historical slot 3 unchanged. This correction owns the existing `/staff` and `/reports` read projections and their labels, plus the existing applicant My Application walkthrough copy; it does not change advising, pool membership, recommendations, authorization, or saved records.

Story: Given a permitted staff member viewing a current-cycle program statistic, when an attempt has a historical third preference, then that slot does not contribute to current preference demand; first and second preferences do. Given a Guidance-added option, it remains an independent advising option and is not an intake preference. Given an applicant reading the guide, it describes two intake choices without limiting later advising options.

Scope and state: `/staff` retains its authenticated session and capability-shaped `ActorScope`, institution/cycle/practice filters, null/empty/denied states, and program/department restrictions; `/reports` retains `REGISTRAR_REPORTS_VIEW`/`GUIDANCE_REPORTS_VIEW` and existing filters. Applicant guide remains bound to the existing authenticated My Application surface. These are read-only projections/copy: no transaction, idempotency, audit event, mutation, retry or reversal is introduced; refresh reloads authoritative data. Tests: isolated `StaffDashboardTest` covers first/second versus historical third and scope, report projection stays two-slot, with rendered surface verification for labels. Existing historic and advising workflows remain untouched.
