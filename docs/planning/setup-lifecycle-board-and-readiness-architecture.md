# Institutional Setup Lifecycle Board & Readiness Architecture

**Status:** APPROVED FOR IMPLEMENTATION (Post-Reviewer Audit Plan & Handoff)  
**Date:** 2026-10-07  
**Authority:** GF-04, GF-21, D-087 (`Shared institutional setup + Program Head quota write`), D-016 (`Inherent Test Administrator`)  
**Context:** Transforms the `/setup` index from an accordion-bound, 14-category diagnostic checklist into an institutional lifecycle launchpad with direct status visibility, zero added nesting, modular readiness evaluation, and role-adaptive desk filtering.

---

## 1. Problem Statement & Audit Findings

An exhaustive, read-only code review of `system/` conducted by the `reviewer` agent revealed the following core architectural defects:

1. **Status Trapped in Inner Hubs:** Operational health is computed in deep queries (`ExamMaterialsQuery.php`, `AdmissionSupportSetupDashboardQuery.php`, `NotificationOccurrenceQuery.php`) but hidden from `/setup`. Staff cannot tell if an answer sheet is active, if booklets have keys, or if notification channels are functional without drilling into child hubs.
2. **Hidden & Missing Surfaces:** 8 active setup surfaces in `routes/web.php` were completely absent or buried on `/setup`:
   - `Academic Departments` (`/setup/departments`)
   - `Room Seating Arrangements` (`/setup/seating-arrangements`)
   - `Question Booklets & Keys` (`/setup/exam-materials/booklets`)
   - `Master Answer Sheets` (`/setup/exam-materials/answer-sheets`)
   - `Norm Conversion Packages` (`/setup/norm-packages` — orphaned from all nav)
   - `Office Report Templates` (`/setup/report-templates`)
   - `Notification Desks & Channels` (`/setup/notifications` — dead method in query)
   - `Program Public Profiles` (`/setup/programs/{id}/public-details`)
3. **Accordion Click Friction:** `Setup/Index.svelte` renders an accordion checklist (`expanded === category.key`) that requires expanding drawers to reveal direct links.
4. **Security & Query Integrity Regressions:**
   - `UpsertProgramQuota.php:82-87` dropped `$program` ownership validation; Program Heads with quota write permissions could mutate foreign department quotas.
   - `ComputeSetupReadinessQuery.php:527-540` hardcoded `SYN-CYCLE-2026` rather than querying the active `AcademicCycle`.
   - `POST /setup/omr/bundles` and `POST /setup/omr/templates/{version}/overlay` lacked capability authorization.
   - `Notifications.svelte` hardcoded static green "Active" badges, ignoring backend channel booleans.

---

## 2. Core Architectural Decisions

### A. Zero New Inner Hubs (Flattened Topology)
Existing child pages (`/setup/exam-materials`, `/setup/admission-support`, `/setup/notifications`) already contain authoring tools. We do not invent new sub-hubs or intermediary pages. All 18 primary configuration surfaces are promoted to **first-class cards** directly on `/setup`.

### B. Modular Readiness Registry (`SetupReadinessRegistry`)
Replace the monolithic 800-line `ComputeSetupReadinessQuery.php` with modular domain definition classes implementing `SetupDomainDefinition`:
- `key`: unique identifier
- `stage`: lifecycle stage (1 to 5)
- `desk`: primary desk (`registrar`, `testing`, `guidance`, `system`)
- `icon`: semantic Lucide icon name
- `href`: destination route
- `capability`: required capability from `CapabilityCatalog`
- `contributes_to_readiness`: boolean (true = impacts overall %; false = advisory)
- `summaryMetric(Institution $inst)`: returns glance-visible operational status
- `evaluateChecks(Institution $inst)`: returns detailed pass/attention/critical check list

### C. Visual Identity & Icon Synchronization
Every setup card is assigned a fixed Lucide icon. `PageHeaderBar.svelte` is updated to accept an optional `{icon}` component, ensuring that clicking a card (e.g. `CalendarRange` for Cycles) opens a destination page displaying that exact icon in its header.

### D. Role-Adaptive Desk Filtering
A persistent segmented filter (`All`, `Registrar`, `Testing Unit`, `Guidance & Deans`, `System Ops`) allows staff to filter the 18 cards to their office's purview. On page mount, the active tab defaults reactively to the actor's primary role helper while allowing instant switching to `All`.

---

## 3. The 5-Stage Institutional Lifecycle Board

```text
┌───────────────────────────────────────────────────────────────────────────────────────────────────────────────────────────────────────┐
│ 🏛️ INSTITUTIONAL SETUP & READINESS DASHBOARD                                             Cycle: [ AY 2026-2027 1st Semester (Active) ]│
├───────────────────────────────────────────────────────────────────────────────────────────────────────────────────────────────────────┤
│ Macro Flow:  [1. Academic Core] ──► [2. Intake Policy] ──► [3. Exam Logistics] ──► [4. Psychometrics] ──► [5. Advising & Quotas]      │
│                                                                                                                                       │
│ Desk Filter: [ All Modules (18) ]  [ 📜 Registrar (7) ]  [ 🎯 Testing Unit (5) ]  [ ⚖️ Guidance & Deans (4) ]  [ 🛡️ System Ops (2) ] │
└───────────────────────────────────────────────────────────────────────────────────────────────────────────────────────────────────────┘

STAGE 1: ACADEMIC & CURRICULUM FOUNDATION (Office of the University Registrar)
┌──────────────────────────────────────┐ ┌──────────────────────────────────────┐ ┌──────────────────────────────────────┐
│ 📅 CalendarRange                     │ │ 🎓 GraduationCap                     │ │ 🏢 Building2                         │
│ ACADEMIC CYCLES & WINDOWS            │ │ DEGREE PROGRAMS CATALOG              │ │ ACADEMIC DEPARTMENTS                 │
│ Route: /setup/cycles                 │ │ Route: /setup/programs               │ │ Route: /setup/departments            │
│ Status: ● ACTIVE & OPEN              │ │ Status: ● 15 PROGRAMS ACTIVE         │ │ Status: ● 4 DEPARTMENTS CONFIGURED   │
│ Live Data: AY 2026-2027 1st Semester │ │ Live Data: 15 Offered / 15 Published │ │ Live Data: All Deans Assigned        │
│ [ Open Cycle Manager → ]             │ │ [ Manage Degree Programs → ]         │ │ [ Manage Departments → ]            │
└──────────────────────────────────────┘ └──────────────────────────────────────┘ └──────────────────────────────────────┘
                  │
                  ▼ (Unlocks Application Processing & Selection Offerings)

STAGE 2: APPLICANT INTAKE & ADMISSIONS GOVERNANCE (Registrar Desk)
┌──────────────────────────────────────┐ ┌──────────────────────────────────────┐ ┌──────────────────────────────────────┐
│ 📑 ClipboardCheck                    │ │ 📝 SlidersHorizontal                 │ │ 📊 Award                             │
│ INTAKE REQUIREMENTS                  │ │ DEMOGRAPHIC & CUSTOM FIELDS          │ │ HIGH SCHOOL GRADE SCALES             │
│ Route: /setup/requirements           │ │ Route: /setup/intake-fields          │ │ Route: /setup/grades                 │
│ Status: ● 4 MANDATORY / 2 OPTIONAL   │ │ Status: ● POLICY v3 ACTIVE           │ │ Status: ● GWA BANDS DEFINED         │
│ Live Data: Form 138, PSA, Good Moral │ │ Live Data: Strand & Track Fields On  │ │ Live Data: Grades 11-12 Scales Active│
│ [ Configure Requirements → ]         │ │ [ Edit Custom Intake Fields → ]      │ │ [ Configure Grade Scales → ]        │
└──────────────────────────────────────┘ └──────────────────────────────────────┘ └──────────────────────────────────────┘
┌──────────────────────────────────────┐ ┌──────────────────────────────────────┐
│ 🔒 ShieldCheck                       │ │ 📢 BellRing                          │
│ DATA PRIVACY POLICY                  │ │ NOTIFICATION DESKS & CHANNELS        │
│ Route: /setup/privacy                │ │ Route: /setup/notifications          │
│ Status: ● RATIFIED (Version 2)       │ │ Status: ▲ ATTENTION (1 Channel Off) │
│ Live Data: Form Consent Active       │ │ Live Data: SMTP: On | 0 Failed msgs │
│ [ Manage Privacy Policy → ]          │ │ [ Open Notifications Hub → ]         │
└──────────────────────────────────────┘ └──────────────────────────────────────┘
                  │
                  ▼ (Applicants verified; authorized for exam seat reservation)

STAGE 3: EXAM VENUES & PHYSICAL TESTING (Test Administration Unit)
┌──────────────────────────────────────┐ ┌──────────────────────────────────────┐ ┌──────────────────────────────────────┐
│ 🚪 DoorOpen                          │ │ 🪑 LayoutGrid                        │ │ 📄 FileSpreadsheet                   │
│ TESTING ROOMS & VENUES               │ │ SEATING ARRANGEMENT TEMPLATES        │ │ MASTER ANSWER SHEET STUDIO           │
│ Route: /setup/rooms                  │ │ Route: /setup/seating-arrangements   │ │ Route: .../exam-materials/answer-sh. │
│ Status: ● 12 ROOMS / 420 SEATS       │ │ Status: ● 3 DEFAULT GRIDS CONFIGURED │ │ Status: ● TEMPLATE #8 v4 ACTIVE      │
│ Live Data: Main Hall, Annex, Science │ │ Live Data: 5x7 Standard Spacing On   │ │ Live Data: 2-Page Document-Bound     │
│ [ Configure Testing Rooms → ]        │ │ [ Manage Seating Grids → ]           │ │ [ Launch Answer Sheet Studio → ]     │
└──────────────────────────────────────┘ └──────────────────────────────────────┘ └──────────────────────────────────────┘
┌──────────────────────────────────────┐ ┌──────────────────────────────────────┐
│ 📖 BookOpen                          │ │ 🔍 ScanLine                          │
│ QUESTION BOOKLET REGISTRY            │ │ SCANNER CALIBRATION & DIAGNOSTICS    │
│ Route: .../exam-materials/booklets   │ │ Route: .../exam-materials/omr-test   │
│ Status: ▲ ATTENTION (1 Draft)        │ │ Status: ● WORKER OPERATIONAL         │
│ Live Data: Form A Ready | Form B Keys│ │ Live Data: Flatbed OK | Camera Ready │
│ [ Open Booklet Repository → ]        │ │ [ Run Diagnostic Workbench → ]       │
└──────────────────────────────────────┘ └──────────────────────────────────────┘
                  │
                  ▼ (Exams conducted; answer sheets digitized and scored)

STAGE 4: PSYCHOMETRICS & SCORING ARCHITECTURE (Guidance & Assessment Unit)
┌──────────────────────────────────────┐ ┌──────────────────────────────────────┐ ┌──────────────────────────────────────┐
│ 🧪 Binary                            │ │ 🧠 Brain                             │ │ 📈 TrendingUp                        │
│ TEST INSTRUMENTS & SUBTESTS          │ │ APTITUDE DOMAINS & WEIGHTS           │ │ NORM CONVERSION PACKAGES             │
│ Route: /setup/test-instruments       │ │ Route: /setup/aptitude               │ │ Route: /setup/norm-packages          │
│ Status: ● 1 INSTRUMENT APPROVED      │ │ Status: ● 5 SCORING DOMAINS BOUND    │ │ Status: ▲ ATTENTION (Unbound norm)   │
│ Live Data: Scholastic Aptitude v2    │ │ Live Data: Math, Eng, Sci, Logic, Tech│ Live Data: TAGUDIN-UG-2026 In Review │
│ [ Manage Test Instruments → ]        │ │ [ Configure Aptitude Weights → ]     │ │ [ Manage Norm Packages → ]           │
└──────────────────────────────────────┘ └──────────────────────────────────────┘ └──────────────────────────────────────┘
┌──────────────────────────────────────┐ ┌──────────────────────────────────────┐
│ 📄 ReceiptText                       │ │ 📊 FileBarChart2                     │
│ RESULT SHEET SLIP TEMPLATES          │ │ OFFICE REPORT TEMPLATES              │
│ Route: /setup/result-templates       │ │ Route: /setup/report-templates       │
│ Status: ● TEMPLATE v2 ACTIVE         │ │ Status: ● 2 REPORT LAYOUTS READY     │
│ Live Data: QR Clearance Footer On    │ │ Live Data: Quota & Passing Reports   │
│ [ Edit Result Slips → ]              │ │ [ Manage Report Templates → ]        │
└──────────────────────────────────────┘ └──────────────────────────────────────┘
                  │
                  ▼ (Standardized percentiles feed into admissions cutoffs and counseling)

STAGE 5: ADMISSIONS DECISION SUPPORT & GOVERNANCE (Guidance, Program Heads & Deans)
┌──────────────────────────────────────┐ ┌──────────────────────────────────────┐ ┌──────────────────────────────────────┐
│ 🤖 Cpu                               │ │ 🎯 Users                             │ │ 💬 MessagesSquare                    │
│ TABFM BENCHMARK DECISION STUDIO      │ │ DEPARTMENTAL PROGRAM QUOTAS          │ │ ONLINE CONSULTATION POLICY           │
│ Route: /setup/admission-support      │ │ Route: /setup/quotas                 │ │ Route: /setup/consultation-policy    │
│ Status: ● BENCHMARK v1 IN USE        │ │ Status: ▲ 3 PROGRAMS MISSING QUOTAS  │ │ Status: ● 15-MINUTE SLOTS ACTIVE     │
│ Live Data: Cutoff GWA 80 | BSIT Set  │ │ Live Data: BSIT, BSN, BSBA Assigned  │ │ Live Data: Counselor Roster Active   │
│ [ Open TabFM Studio → ]              │ │ [ Allocate Program Quotas → ]        │ │ [ Edit Consultation Policies → ]     │
└──────────────────────────────────────┘ └──────────────────────────────────────┘ └──────────────────────────────────────┘
```

---

## 4. Implementation Cut Plan

### Cut 1: Pre-requisite Defect & Security Patches
1. `UpsertProgramQuota.php`: Restore `$program` boundary authorization ensuring Program Heads can only mutate quotas for assigned programs per D-087.
2. `ComputeSetupReadinessQuery.php`:
   - Replace literal `'SYN-CYCLE-2026'` with dynamic `AcademicCycle::query()->where('is_active', true)`.
   - Wire the dead `notifications()` method into `handle()`.
3. `OmrConfigurationController.php` & `StoreOmrBundleRequest.php`: Attach `GUIDANCE_SCORING_OMR` capability middleware.
4. `Notifications.svelte`: Bind live channel booleans to UI cards and wire `toggleMasterControl`.

### Cut 2: Modular Readiness Registry & Backend Projections
1. Create `app/Setup/Contracts/SetupDomainDefinition.php`.
2. Implement definitions for all 18 domains under `app/Setup/Definitions/`.
3. Refactor `ComputeSetupReadinessQuery.php` to delegate check evaluation to registered definitions, assembling:
   - `overall_percent`
   - `stages` (1 to 5) with sequential dependencies
   - `cards` with live summary metrics, status badges, and icon keys
4. Expose card-level capability flags in `SetupDashboardController.php`.

### Cut 3: Frontend Svelte 5 Lifecycle Board & Icon Synchronization
1. `PageHeaderBar.svelte`: Add optional `icon` prop.
2. `Setup/Index.svelte`:
   - Replace the accordion checklist with the 5-stage lifecycle grid.
   - Implement desk filter buttons (`All`, `Registrar`, `Testing Unit`, `Guidance & Deans`, `System Ops`), reactively selecting the actor's primary desk.
   - Render direct 1-click navigation links (`href={card.url}`) on every card.
   - Keep a compact top-strip readiness gauge with an expandable diagnostic drawer.

### Cut 4: Test Suite & Viewport Verification
1. Pest test coverage:
   - `tests/Feature/Setup/SetupDashboardControllerTest.php`
   - `tests/Feature/Setup/SetupReadinessRegistryTest.php`
   - `tests/Feature/Setup/UpsertProgramQuotaBoundaryTest.php`
2. Run `npm run build` to verify zero frontend bundle errors.
3. Verify zero horizontal overflow at 1440px (desktop), 768px (tablet), and 390px (mobile).

---

## 5. Developer Handoff Specification

### Test Credentials
* **Registrar Admin:** `registrar_admin@nexiam.test` / `Password123!` (Full Registrar scope)
* **Registrar Clerk:** `registrar_clerk@nexiam.test` / `Password123!` (Catalog & verification)
* **Guidance Counselor (TA):** `guidance_counselor@nexiam.test` / `Password123!` (Testing, OMR, Psychometrics)
* **Program Head (BSIT):** `program_head_bsit@nexiam.test` / `Password123!` (BSIT Quota & TabFM review)
* **Dean (College of Science):** `dean_science@nexiam.test` / `Password123!` (College Quotas & TabFM review)

### Seeder & Reset Commands
```bash
docker compose exec app php artisan migrate:fresh --seed
docker compose exec app php artisan test --compact tests/Feature/Setup/
npm run build
```

### Route Index
* `/setup` — Institutional Setup Lifecycle Board
* `/setup/cycles` — Academic Cycles & Application Windows
* `/setup/programs` — Degree Programs Catalog
* `/setup/departments` — Academic Departments & College Deans
* `/setup/requirements` — Intake Document Prerequisites
* `/setup/intake-fields` — Custom Intake Demographic Fields
* `/setup/grades` — High School Grade Scales & GWA Bands
* `/setup/privacy` — Data Privacy Policy
* `/setup/notifications` — Notification Desks & Outbound Channels
* `/setup/rooms` — Testing Rooms & Capacities
* `/setup/seating-arrangements` — Seating Arrangement Grid Templates
* `/setup/exam-materials/answer-sheets` — Master Answer Sheet Studio
* `/setup/exam-materials/booklets` — Question Booklet Registry & Answer Keys
* `/setup/exam-materials/omr-test` — Scanner Diagnostics Workbench
* `/setup/test-instruments` — Test Instruments & Subtests
* `/setup/aptitude` — Aptitude Domains & Composite Weights
* `/setup/norm-packages` — Standardized Norm Conversion Packages
* `/setup/result-templates` — Result Sheet Slip Templates
* `/setup/report-templates` — Institutional Report Templates
* `/setup/admission-support` — TabFM Benchmark Decision Studio
* `/setup/quotas` — Departmental Program Quotas
* `/setup/consultation-policy` — Online Consultation Policy
* `/setup/ai-center` — AI Control Center & Guardrails
