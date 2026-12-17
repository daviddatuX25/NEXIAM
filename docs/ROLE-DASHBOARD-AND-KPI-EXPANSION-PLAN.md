# Role-Scoped KPI, Analytics & Dashboard Expansion Blueprint

**Status:** ARCHITECTURAL & UX BLUEPRINT (Pending OpenSpec Promotion)  
**Target Workspace:** `system/`  
**Scope:** Role-scoped Home Dashboards (Dean, Program Head, Registrar, Guidance/TA, and Future Institutional Admin Office), Per-Page Contextual KPI Strips, and Printable Report Builder Integration (`DocumentSurfaceRegistry` + `ResultSheetBuilderSchema`).

---

## 1. Executive Summary & Architectural Principles

NEXIAM currently provides foundational dashboard projections in `StaffDashboardProjection` (`system/app/Staff/Queries/StaffDashboardProjection.php`), `ProgramHeadDashboardQuery` (`system/app/ProgramHead/Queries/ProgramHeadDashboardQuery.php`), `DeanCandidateQuery` (`system/app/Dean/Queries/DeanCandidateQuery.php`), and `ReportProjection` (`system/app/Reports/Queries/ReportProjection.php`). However:

1. **College Deans** (`dean.cte@nexiam.test`, `dean.cbme@nexiam.test`, `dean.cas@nexiam.test`) currently share the per-program list view (`/staff/programs`) without a dedicated **College-Wide Executive Home & Analytics View** showing application influx across their department's degree programs, program demand share ("piece of the pie"), college-wide Planned vs. Actual advisory quota utilization, and the department referral funnel.
2. **Program Heads** have a 10-card flat metric grid on `/staff/programs/{program}`, but lack visual demand breakdown (1st-choice vs. 2nd/3rd-choice backup demand), exam Stanine/score distribution against their published TabFM benchmark cutoffs, and a compact summary on their `/staff` home dashboard that uses real `ProgramQuota` and `QuotaReservation::committedForCycle()` data instead of static placeholders.
3. **Operational Workflow Pages** (Applications, Scheduling, Printing of Results, Day of Release, Admission Clearance) benefit from compact, domain-scoped **Per-Page KPI Strips** where staff make triage decisions, while single-focus authoring canvases and detail forms should remain uncluttered.
4. **Composable Widget & Query Architecture** allows every role-scoped query projection to be reused inside the upcoming **Institutional Admin Office** executive interface and exported through the existing **Report Template & Result Sheet Builder** (`DocumentSurfaceRegistry`, `DocumentBlueprintCompiler`, `ReportHtmlContextFiller`, `DocxTemplateFiller`, and `PrintRenderer`).

### Core Design Rules (GF-21 & D-ROLE-05 Alignment)
- **Server-Authored Scope Only:** Every KPI query scopes strictly by `User::actorScope()` and `CapabilityAuthorizer`. The frontend never filters or hides unauthorized records client-side.
- **Single Source of Truth for Quota Math:** All capacity and utilization widgets call `QuotaReservation::committedForCycle($cycleId, $programId)` and `ProgramQuota` so dashboard numbers match Consultation ("Day of Release"), Program Head workspaces, and Registrar exports.
- **Accessible Visualizations:** Every `LineChart.svelte` and `DoughnutChart.svelte` widget includes an `sr-only` summary or toggleable `<Table>` equivalent per `D-ROLE-05`.
- **Composable Projections:** Each role projection returns a typed DTO/array slice that can be rendered standalone on a role's Home view or aggregated into the future **Admin Office** multi-college overview.

---

## 2. Dean Home & College Analytics Dashboard

### 2.1 Actor Scope & Domain Resolution
A College Dean is bound to a `Department` (`departments.dean_user_id = $user->id` or `staff_profiles.department_id`) and holds `CapabilityCatalog::PROGRAM_HEAD_VIEW` across all active degree programs in that college (`DepartmentSeeder.php`):
- **CTE (College of Teacher Education):** `BSEd`, `BSEd-Eng`, `BSEd-Math`, `BEEd`, `BPEd`
- **CBME (College of Business Management and Entrepreneurship):** `BSBA`, `BSEntrep`
- **CAS (College of Arts and Sciences):** `BSMath`, `BA-EL`, `BA-Psych`, `BASS`, `BSIT`, `BPA`

### 2.2 Dedicated Query: `App\Dean\Queries\DeanCollegeAnalyticsQuery`
When a Dean lands on `/staff` (`Staff/Home.svelte`) or `/staff/programs` (`ProgramHead/Index.svelte`), the server projects a college-wide analytics payload (`dashboard.dean_college`) containing four primary visual modules:

#### A. Application Influx Over Time (Multi-Series Line / Stacked Bar Chart)
- **Purpose:** Shows the velocity of incoming applications targeting any degree program within the Dean's college across the active academic cycle (weekly buckets during peak intake, or rolling 6-month window).
- **Data Series:**
  - `total_submitted`: Applications naming a college program as 1st, 2nd, or 3rd preference by `submitted_at` / `created_at`.
  - `accepted_verified`: Applications verified and accepted by the Registrar (`status = 'accepted'`) by `accepted_at`.
- **Component:** `LineChart.svelte` with dual datasets (`Submitted` in Indigo `#6366f1`, `Accepted` in Emerald `#10b981`) and a toggle to filter by specific degree program within the college.

#### B. Department / Program Share of the Pie (Donut / Pie Chart)
- **Purpose:** Answers *"Which degree program in our college takes the largest piece of the pie?"* (e.g., `BSBA` vs. `BSEntrep` in CBME; `BSIT` vs. `BA-Psych` vs. `BA-EL` in CAS).
- **Metrics & Toggle Modes:**
  1. **1st-Choice Demand (`program_preference_1_code` / `preferred_program_code`):** Share of primary applicant intent across the college's offered programs.
  2. **Backup / 2nd & 3rd Choice Demand (`program_preference_2_code`, `program_preference_3_code`):** Reveals which programs act as high-volume fallback destinations when applicants are redirected during Day of Release advising.
  3. **Committed / Advised Share:** Share of actual post-consultation commitments (`QuotaReservation::committedForCycle()`).
- **Component:** `DoughnutChart.svelte` paired with a ranked breakdown rail showing exact counts, percentage of college total (`% of College Pie`), and YoY delta vs. the prior academic cycle.

#### C. Planned vs. Actual Advisory Quota Utilization (College Capacity Matrix)
- **Purpose:** Gives the Dean an immediate college-wide view of seat capacity across all constituent degree programs, highlighting programs approaching capacity or running Over-Quota.
- **Per-Program Row Contract:**
  - `program_code`, `program_name`
  - `planned_slots` (`ProgramQuota::slots`)
  - `committed_slots` (`QuotaReservation::committedForCycle()`)
  - `remaining_slots` (`max(0, planned_slots - committed_slots)`)
  - `over_capacity` (`max(0, committed_slots - planned_slots)`)
  - `utilization_pct` (`round((committed_slots / planned_slots) * 100, 1)`)
  - `status_badge`:
    - **Normal (`< 100%`):** Emerald progress bar (`X / Y committed · Z seats left`)
    - **At Capacity (`100%`):** Amber badge (`At Capacity · Y / Y committed`)
    - **Over-Quota (`> 100%`):** Rose/Destructive variance badge (`Over-Quota (+N) · Committed / Planned`)
    - **Unconfigured:** Muted outline badge (`No Quota Configured`) with quick link to `/setup/quotas`

#### D. College Referral & Endorsement Funnel
- **Purpose:** Tracks the Stage 6 → Stage 7 handoff across all programs in the college (`DeanCandidateQuery` aggregated at the department level):
  1. **Open Department Referrals (`ProgramFollowUp::OPEN_STATUSES`):** Candidates referred by Guidance for department interview, audition, or edge-case GWA/cutoff review (`open` vs. `appearance_requested`), with an aging indicator (`> 48h waiting`).
  2. **Endorsed / Cleared by Program Head (`cleared_by_ph`):** Candidates approved after department review.
  3. **Acknowledged Reservations (`acknowledged_reservation`):** Candidates holding an active slot awaiting final clearance confirmation.
  4. **Admission Clearance Confirmed (`admission_cleared`):** Confirmed `AdmissionClearanceReceipt` count.
  5. **Enrollment Sheet Issued (`sheet_issued`):** Physical `EnrollmentSheetHandoffReceipt` issued for matriculation.

### 2.3 Wireframe Layout (`Staff/Home.svelte` Dean Section & `/staff/programs` College Overview)
```text
+---------------------------------------------------------------------------------------------------+
| COLLEGE OF ARTS AND SCIENCES (CAS) — EXECUTIVE OVERVIEW                     [Cycle: AY 2025-2026] |
| 6 Active Degree Programs  ·  Total 1st-Choice Demand: 412  ·  Committed Quota: 184 / 210 (87.6%)  |
+---------------------------------------------------------------------------------------------------+
| [KPI 1: College Inflow]   [KPI 2: Top Program Pie]  [KPI 3: Open Referrals]  [KPI 4: Cleared]     |
|  412 1st-Choice (+18 YoY)  BSIT (44% of College)     7 Pending Interview      142 Confirmed       |
|  198 Backup (2nd/3rd)      181 applicants            2 Appearance Requested   118 Sheets Issued   |
+---------------------------------------------------------------------------------------------------+
| APPLICATION INFLUX OVER TIME (8 Cols)              | PROGRAM SHARE OF THE PIE (4 Cols)            |
| [LineChart: Submitted vs Accepted by Week/Month]   | [DoughnutChart: 1st Choice | Backup | Advised]|
|                                                    |  #1 BSIT      181 (43.9%)  [=======   ]      |
|                                                    |  #2 BA-Psych  112 (27.2%)  [====      ]      |
|                                                    |  #3 BA-EL      64 (15.5%)  [===       ]      |
+----------------------------------------------------+----------------------------------------------+
| PLANNED VS. ACTUAL ADVISORY QUOTA UTILIZATION (7 Cols)   | REFERRAL & CLEARANCE FUNNEL (5 Cols)   |
|  BSIT      [====================] 52/50  [Over-Quota +2] |  Open Referrals            7  [Review] |
|  BA-Psych  [====================] 45/45  [At Capacity]   |  Cleared by Program Head  19           |
|  BA-EL     [==============      ] 28/40  [12 seats left] |  Acknowledged Selection   42           |
|  BSMath    [=========           ] 18/30  [12 seats left] |  Admission Cleared       142           |
|  BPA       [===============     ] 41/45  [ 4 seats left] |  Enrollment Sheet Issued 118           |
+----------------------------------------------------------+----------------------------------------+
```

---

## 3. Program Head Home & Per-Page Contextual KPIs

### 3.1 Upgrading `StaffDashboardProjection::getProgramHeadData()`
Currently, `StaffDashboardProjection::getProgramHeadData()` (`system/app/Staff/Queries/StaffDashboardProjection.php:312-334`) uses a hardcoded `$quota = 90` and `$pending_follow_ups = 0`.
- **Blueprint Fix:** Delegate directly to `ProgramHeadDashboardQuery` and `QuotaReservation::committedForCycle()` for all programs in `$user->actorScope()->programCodes`, returning:
  - Real `ProgramQuota::slots` (`capacity`), `committed`, `remaining`, and `over_capacity`.
  - Real `open_follow_ups` (`ProgramFollowUp::OPEN_STATUSES`).
  - Real `first_choice_count` vs. `backup_choice_count` (`program_preference_2_code` / `program_preference_3_code`).
  - Real `admission_cleared` and `sheet_issued` counts.

### 3.2 Enhancing `/staff/programs/{program}` (`ProgramHead/ProgramShow.svelte`)
While preserving the operational tabs (`Potential`, `Upcoming`, `Follow-up`, `Enrolling`, `Enrolled`) and Setup links (`Benchmark Studio`, `Quotas`), organize the top analytics into three high-signal visual cards above the candidate tabs:

1. **Applicant Demand Split Card (1st Choice vs. Backup Choice vs. Guidance Pool):**
   - Breaks `preference_candidates` into:
     - **1st Choice (`P1`):** Applicants whose primary goal is this program.
     - **2nd / 3rd Choice (`P2 / P3`):** Applicants considering this program as an alternate option.
     - **Redirected into Pool:** Applicants advised into this program's pool by Guidance despite not listing it in P1–P3.
2. **Exam Performance vs. TabFM Benchmark Distribution:**
   - Histogram / horizontal band distribution of tested candidates' composite scores or Stanine bands (`Honors`, `Regular`, `Near Cutoff / Borderline`, `Below Cutoff`) compared against the program's active `AdmissionBenchmarkActivation` revision.
   - Immediately tells the Program Head what fraction of their applicant pool meets the published benchmark before Day of Release begins.
3. **Advisory Quota & Clearance Progress Bar:**
   - Visual segmented progress bar showing:
     - `Pending Ack Selection` + `Acknowledged Reservation` + `Admission Cleared` + `Sheet Issued` stacked against `Planned Quota (slots)`, with an explicit `Normal (<100%)`, `At Capacity (100%)`, or `Over-Quota (+X)` badge.

### 3.3 Per-Page Contextual KPI Strip Recommendations (Across All Workflow Pages)

Not every page should have a KPI strip. Below is the page-by-page decision matrix:

| Domain & Page | Route / Component | KPI Strip Applicable? | Recommended Contextual KPI Strip (3–5 Compact Cards) |
|---|---|---|---|
| **Admissions — Applications List** | `/admissions` (`Admission/Index.svelte`) | **YES** | 1. **Total Applications** (active cycle)<br>2. **Pending Review** (with oldest queue age, e.g. `> 24h`)<br>3. **Needs Correction** (awaiting applicant resubmission)<br>4. **Accepted & Verified** (ready for exam scheduling)<br>5. **Dismissed / Ineligible** |
| **Admissions — Applicant Detail / Create / Edit** | `/admissions/{attempt}` (`Admission/Show.svelte`, `Create.svelte`, `Edit.svelte`) | **NO** | *Not applicable.* Single-applicant record inspection and intake forms already use the top status header banner and prominent Course Preferences card. Adding aggregate KPIs here would clutter record review. |
| **Examination — Scheduling** | `/exams/sessions` (`Examination/Index.svelte`) | **YES** | 1. **Published Sessions** (Active vs. Draft count)<br>2. **Seat Capacity Utilization** (`Total Assigned / Total Room Capacity %`)<br>3. **Unscheduled Accepted Queue** (Accepted applicants still needing a session)<br>4. **Open Reservation Sessions** (Sessions open for applicant self-booking) |
| **Examination — Live Monitoring & Attendance** | `/exams/monitoring` (`Examination/MonitoringIndex.svelte`, `Monitoring.svelte`) | **YES** | 1. **Active / Today's Sessions**<br>2. **Present Checked-In** (`% Attendance Rate`)<br>3. **Absent / No-Show**<br>4. **Walk-In / Transfers Accommodated** |
| **Assessment — Grading & Scoring** | `/grading` (`Assessment/Grading.svelte`) | **YES** | 1. **Sessions Awaiting Scoring** (`opened` / `in_progress`)<br>2. **Finalized Grading Sessions**<br>3. **Scored Examinees** (`OMR Scanned` vs. `Manual Entry`)<br>4. **Pending OMR Diagnostics / Exceptions** |
| **Release of Results — Printing of Results** | `/release?tab=preparation` & `/release/print-batch` (`Release/Index.svelte`, `PrintBatch.svelte`) | **YES** | 1. **Grading Finalized (Total Eligible)**<br>2. **Result Documents Prepared** (`ResultDocument::STATUS_READY`)<br>3. **Printed & Confirmed** (`ResultDocumentPrintReceipt` current)<br>4. **Pending Print Queue** (Ready documents without print confirmation) |
| **Release of Results — Scheduling** | `/consultation/sessions` (`Consultation/ConsultationSessions.svelte`) | **YES** | 1. **Published Advising Sessions**<br>2. **Scheduled Examinees**<br>3. **Printed & Ready for Advising** (Unscheduled examinees with confirmed print receipts)<br>4. **Open Self-Reservation Slots** |
| **Release of Results — Day of Release** | `/consultation` (`Consultation/Dashboard.svelte`) | **YES** *(Enhance existing)* | 1. **Today's Scheduled Roster** (`Advised / Total` + `% Completion`)<br>2. **Waiting / In-Progress Now**<br>3. **Unscheduled Walk-In Ready** (Printed & ready for direct consultation)<br>4. **Re-Advising & Department Referral Queue** (`Deferred` + `Declined by PH`)<br>5. **At-Capacity / Over-Quota Programs Alert** (Count of programs at $\ge 100\%$ quota) |
| **Registrar — Admission Clearance** | `/registrar/enrollment-eligibility` (`Registrar/EnrollmentEligibility.svelte`) | **YES** | 1. **Advised & Eligible Queue**<br>2. **Acknowledged Reservations**<br>3. **Pending Department Follow-Ups** (Blocking clearance)<br>4. **Admission Clearances Confirmed** (`AdmissionClearanceReceipt`)<br>5. **Enrollment Sheets Issued** (`EnrollmentSheetHandoffReceipt`) |
| **Setup & Governance Studios** | `/setup/*` (`TabFmStudio.svelte`, `OmrTemplateStudio.svelte`, `Studio.svelte`) | **NO** | *Not applicable.* Authoring studios require maximum viewport height for canvas, range tables, and preview rails. Setup readiness belongs on `/setup` (`Setup/Index.svelte`). |

---

## 4. Registrar & Guidance Office Home Dashboards

### 4.1 Registrar Office Home (`StaffDashboardProjection::getRegistrarData()`)
Expand the Registrar section on `/staff` (`Staff/Home.svelte`) to reflect the complete Stage 2 (Intake) and Stage 7 (Admission Clearance & Handoff) responsibilities:
1. **Counter Acceptance Velocity & Queue Aging:**
   - **Intake vs. Verification Trend:** Dual-line chart comparing daily/weekly `Submitted` applications against `Accepted` verifications so the Campus Registrar can spot verification bottlenecks immediately.
   - **Pending Queue Age Badge:** Highlights how many `pending` applications have waited $> 48\text{ hours}$ for document verification, and how many `needs_correction` applications are awaiting applicant resubmission.
2. **Notice of Admission (NOA) & Permit Issuance:**
   - Tracks examination permits and NOA / offer notices dispatched and verified across active communication occurrences.
3. **Stage 7 Admission Clearance & Enrollment Sheet Handoff Funnel:**
   - Replaces legacy matriculation conflation with the three truthful greenfield counters already computed in `StaffDashboardProjection`:
     - `admission_clearances_confirmed` (`AdmissionClearanceReceipt::STATUS_CONFIRMED`)
     - `enrollment_sheets_issued` (`EnrollmentSheetHandoffReceipt`)
     - `legacy_enrolled_records` (`EnrollmentStamp::STAMP_ENROLLED`, historical/legacy reference)
4. **College & Program Demand vs. Quota Snapshot:**
   - Upgraded `Top Degree Program Preferences` card that pairs 1st-choice applicant volume with each program's configured `ProgramQuota::slots` (`Demand-to-Seat Ratio`, e.g., `181 applicants for 50 seats = 3.6x oversubscribed`).

### 4.2 Guidance & Testing Office Home (`StaffDashboardProjection::getGuidanceData()`)
Expand the Guidance / Test Administrator section on `/staff` (`Staff/Home.svelte`) to cover Stages 3, 4, 5, and 6 end-to-end:
1. **Venue & Exam Room Fill Rate (`Room Capacity Utilization`):**
   - Aggregates `ExamAssignment` count vs. `Room::capacity` across upcoming published `ExamSession` rows so Guidance Clerks and Test Administrators know when to open additional sessions.
2. **Attendance & Walk-In Accommodation Rate:**
   - `Present` vs. `Absent` vs. `Walk-In / Rescheduled Accommodated` (`ExamAttendanceRecord`).
3. **OMR & Scoring Completion Pipeline:**
   - Progress bar from `Completed Exam Sessions` $\rightarrow$ `Grading Finalized` $\rightarrow$ `Result Documents Prepared`.
   - Computes real `turnaround_days` from `ExamSession::closed_at` to `ResultRelease::released_at` (or `ResultDocumentPrintReceipt::confirmed_at`) instead of hardcoded `0.0`.
4. **Printing of Results & Day of Release Advising Throughput:**
   - **Physical Print Readiness:** `Printed & Confirmed` vs. `Unprinted Ready Documents`.
   - **Day of Release Velocity:** `Advised` (`approve` / `modify` / `override`), `Referred to Department` (`refer`), and `Deferred` (`defer`) counts across the active cycle.

---

## 5. Future Institutional Admin Office Dashboard (Composable Architecture)

As NEXIAM expands to the **Admin Office / Campus Executive Interface** on the grand roadmap, the dashboard architecture must not duplicate SQL queries. Instead, `AdminExecutiveDashboardProjection` composes the role-scoped query services into a unified institutional command center:

```text
                       +---------------------------------------+
                       |   AdminExecutiveDashboardProjection   |
                       |   (Future Institutional Admin View)   |
                       +-------------------+-------------------+
                                           |
        +----------------------+-----------+-----------+----------------------+
        |                      |                       |                      |
        v                      v                       v                      v
+---------------+    +-------------------+   +-------------------+   +--------------------+
| Registrar     |    | Guidance & TA     |   | Dean College      |   | Staff & Office     |
| Intake &      |    | Testing, Scoring  |   | Analytics         |   | Accomplishment     |
| Clearance KPI |    | & Release KPI     |   | (CTE, CBME, CAS)  |   | Audit Aggregator   |
+---------------+    +-------------------+   +-------------------+   +--------------------+
```

### Key Executive Modules for the Admin Office Interface:
1. **Campus-Wide Application Influx & YoY Trajectory:**
   - Aggregates `RegistrarDashboardProjection` across academic cycles with college-level filter pills (`All Colleges`, `CTE`, `CBME`, `CAS`).
2. **Cross-College & Cross-Program Share of the Pie:**
   - Two-level interactive Donut / Sunburst breakdown:
     - **Outer Ring / Level 1:** Share of applications by College (`CTE` vs. `CBME` vs. `CAS`).
     - **Inner Drill-Down / Level 2:** Share of applications by Degree Program within each college, alongside `Demand-to-Quota Ratio`.
3. **7-Stage Institutional Pipeline Health Radar:**
   - Live conversion funnel across all 7 operational stages:
     `1. Setup Readiness` $\rightarrow$ `2. Applications Accepted` $\rightarrow$ `3. Exam Scheduled` $\rightarrow$ `4. Exam Tested` $\rightarrow$ `5. Scored & Printed` $\rightarrow$ `6. Advised` $\rightarrow$ `7. Admission Cleared & Sheet Issued`.
4. **Office Accomplishment & Throughput Telemetry:**
   - Summarizes completed operational actions by office (`Registrar`, `Guidance`, `Academic Departments`) from `AuditEvent` streams for institutional accomplishment reporting.

---

## 6. Report Builder & Printable Analytics Integration

NEXIAM already features a dual-mode **Report Template & Result Sheet Builder** architecture:
- `DocumentSurfaceRegistry` (`system/app/DocumentTemplate/DocumentSurfaceRegistry.php`)
- `ResultSheetBuilderSchema` & `ResultSheetBuilderCompiler` (`system/app/ResultSheet/Builder/`)
- `DocumentBlueprintCompiler`, `ReportHtmlContextFiller`, `DocxTemplateFiller`, `LibreOfficeConverter`, and `PrintRenderer` (`system/app/Http/Controllers/Reports/ReportController.php`)

Currently, `DocumentSurfaceRegistry` registers two printable surfaces (`course_quota_qualifiers` for Registrar and `passing_report` for Guidance), while other reports in `ReportProjection` (`applications-census`, `program-demand`, `geographic-origin`, `exam-attendance`, `room-utilization`, `score-distribution`) are CSV-only.

### 6.1 Enhancing `CourseQuotaQualifiersDataQuery` & Surface for Over-Quota Variance
`CourseQuotaQualifiersDataQuery` (`system/app/Reports/Queries/CourseQuotaQualifiersDataQuery.php`) already computes `target_quota` and `committed_reservations` via `QuotaReservation::committedForCycle()`. We will expand its template bindings and summary table to include per-program accreditation variance columns:
- `{{planned_quota}}` (`ProgramQuota::slots`)
- `{{committed_count}}` (`QuotaReservation::committedForCycle()`)
- `{{remaining_quota}}` (`max(0, slots - committed)`)
- `{{over_quota_variance}}` (`max(0, committed - slots)`, formatted as `+N` when Over-Quota)
- `{{utilization_status}}` (`Normal`, `At Capacity`, or `Over-Quota (+N)`)

### 6.2 New Printable Surfaces in `DocumentSurfaceRegistry`
To empower Deans, Program Heads, Registrar, Guidance, and the future Admin Office to print official, template-governed PDF and DOCX analytics reports using the visual builder or uploaded Word templates:

| Surface Key | Report Type Slug | Owning Office / Scope | Purpose & Bound Repeaters / Variables |
|---|---|---|---|
| `program_demand_and_quota_variance` | `program-demand` | `registrar` / `dean` / `program_head` | **Program Demand & Advisory Quota Variance Report:** Exports 1st/2nd/3rd choice applicant demand, share-of-college pie `%`, planned quota, committed reservations, `Over-Quota (+N)` variance, and clearance counts per degree program. |
| `college_executive_summary` | `college-executive-summary` | `dean` / `admin` | **College Dean Executive KPI & Referral Summary:** Printable college packet for Academic Council meetings containing program influx table, preference pie breakdown, quota utilization matrix, and department referral outcomes. |
| `exam_room_and_attendance_summary` | `exam-attendance` | `guidance` | **Examination Conduct, Attendance & Venue Utilization Report:** Session-by-session table of room capacity, assigned examinees, present/absent counts, walk-in accommodations, and scoring completion status. |
| `score_and_stanine_distribution` | `score-distribution` | `guidance` / `program_head` | **Aptitude Score & Stanine Distribution Report:** Subtest mean, median, standard deviation, and Stanine 1–9 frequency bands across the active cycle or per degree program. |

### 6.3 Exporting Directly from Role Dashboards
- **Dean & Program Head Workspace (`/staff/programs` and `/staff/programs/{code}`):** Add an **"Export College / Program KPI Report (PDF / DOCX / CSV)"** action button in `PageHeaderBar` that invokes `/reports/export/program-demand?department_code={dept}&program_code={code}&format=pdf`, rendered through the active `ReportTemplate` via `PrintRenderer`.
- **Reports & Analytics Hub (`/reports`):** Upgrade `program-demand`, `exam-attendance`, and `score-distribution` from CSV-only cards to full `surface_key`-backed cards with `MaterialDocumentPreview` thumbnails and `DOCX / PDF / CSV` export buttons, matching `course-quota-qualifiers` and `passing-report`.

---

## 7. Phased Implementation Roadmap

### Phase 1: Data Accuracy & Clickable Over-Quota Seed (Immediate)
1. **Clickable Over-Quota Demo Seed (`ConsultationDemoSeeder.php`):**
   - Ensure `Maria Santos` (`cons.advised@nexiam.test`) holds a committed `BSIT` slot via `RecordConsultationDecision(..., defaultProgramCode: 'BSIT')` / `SetGuidanceProgramPool`.
   - Configure `BSIT`'s `ProgramQuota` (`SYN-CYCLE-2026`) with `slots` equal to the already-committed baseline (`1` standalone or `3` when seeded after `AdmissionSupportDemoSeeder`), so `BSIT` starts at **100% Capacity (`0 seats left · Capacity full`)**.
   - Advising `Juan Dela Cruz` (`cons.pending@nexiam.test`) or `Pedro Penduko` (`cons.walkin@nexiam.test`) into `BSIT` on `/consultation` ("Day of Release") immediately demonstrates the **non-blocking Over-Quota (`+1`)** flow (`2/1 committed` or `4/3 committed`, `Over capacity by 1`).
2. **Real Program Head Home Projection (`StaffDashboardProjection::getProgramHeadData()`):**
   - Replace static `$quota = 90` placeholder with live `ProgramQuota` and `QuotaReservation::committedForCycle()` metrics.

### Phase 2: Dean College Analytics & Program Head Visual KPIs
1. Build `App\Dean\Queries\DeanCollegeAnalyticsQuery` and wire into `StaffDashboardProjection` and `ProgramHeadController::index`.
2. Render the **College Dean Executive Section** on `Staff/Home.svelte` and `ProgramHead/Index.svelte` (Application Influx `LineChart`, Program Share of the Pie `DoughnutChart`, Planned vs. Actual Quota Utilization bars with `Over-Quota (+X)` badges, and Referral Funnel).
3. Add the **Applicant Demand Split (P1 vs. P2/P3)** and **Score vs. Benchmark Distribution** cards to `ProgramHead/ProgramShow.svelte`.

### Phase 3: Per-Page Contextual KPI Strips & Registrar/Guidance Enhancements
1. Introduce reusable compact `PageKpiStrip.svelte` across `/admissions`, `/exams/sessions`, `/release` (Printing of Results), `/consultation` (Day of Release), and `/registrar/enrollment-eligibility` (Admission Clearance).
2. Enhance `StaffDashboardProjection::getRegistrarData()` (queue age, verification velocity, demand-to-quota ratio) and `getGuidanceData()` (real scoring turnaround days, print batch readiness, Day of Release throughput).

### Phase 4: Printable Analytics Surfaces & Future Admin Office Composition
1. Register `program_demand_and_quota_variance`, `college_executive_summary`, `exam_room_and_attendance_summary`, and `score_and_stanine_distribution` in `DocumentSurfaceRegistry` with default `ResultSheetBuilderSchema` / HTML / DOCX templates in `ReportTemplateSeeder`.
2. Compose role projections into `AdminExecutiveDashboardProjection` when the Institutional Admin Office interface cut opens.

---

## 8. Use Case #4 Clickable Verification Guide (Over-Quota Advising Flow)

### Seed / Refresh Command
Run inside the Compose app container (or local `system/` runtime):
```bash
php artisan db:seed --class=Database\\Seeders\\ConsultationDemoSeeder
```
*(Idempotent: even if `CONS-TODAY-01` was already seeded previously, re-running `ConsultationDemoSeeder` ensures `Maria Santos` holds her `BSIT` pool commitment and sets `BSIT`'s `ProgramQuota` to the exact at-capacity baseline.)*

### Step-by-Step Verification
1. Sign in as **Guidance Counselor** (`guidance.counselor@nexiam.test`) or **Test Administrator**.
2. Navigate to **Release of Results → Day of Release** (`/consultation`).
3. In **Today's Complete Schedule (`CONS-TODAY-01`)** or via **Find Applicant**, click **Juan Dela Cruz** (`cons.pending@nexiam.test`, 1st preference `BSIT`) or **Pedro Penduko** (`cons.walkin@nexiam.test`).
4. Click **Record Consultation Outcome** to open the consultation decision modal:
   - Observe that **`BSIT` (★ 1st Preference)** displays **`● Capacity full`** (`1/1 committed` standalone, or `3/3 committed` with `AdmissionSupportDemoSeeder`).
5. Keep **Endorse Program (`BSIT`)** selected and click **Confirm Consultation Outcome**:
   - The endorsement succeeds **non-blockingly** (`QuotaReservation::assertCapacityFor()` records the `admission.quota_overflow` audit event without throwing a blocking error).
   - `BSIT` transitions immediately to **`Over-Quota (+1)`** (`2/1 committed` or `4/3 committed`, `over_capacity = 1`), which is reflected on `/consultation/applicants/{attempt}`, `/staff/programs/BSIT` (`Over capacity by 1` badge), and `/setup/quotas`.
