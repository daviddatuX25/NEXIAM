# HANDOFF: Dean & Program Head TabFM Departmental Calibration & Referral Governance
> **SUPERSEDED — historical planning only; do not execute these instructions.** Current authority is [`openspec/changes/dean-program-head-tabfm-governance/HANDOFF.md`](../../openspec/changes/dean-program-head-tabfm-governance/HANDOFF.md) and its linked proposal, design, tasks, TRACEABILITY, READINESS, and three delta specs. This document records an earlier proposal that conflicts with the approved Setup/Operations split, normalized Department schema, scoped shared drafts, and separate governance discussions. Its example mappings, credential strings, and workflow are not verified current evidence. Planning completion is not feature implementation or runtime readiness.


**Document:** `docs/handoffs/HANDOFF-DEAN-TABFM-GOVERNANCE-AND-REFERRAL-THREADS.md`  
**OpenSpec Change:** `dean-program-head-tabfm-governance`  
**Date:** 2026-10-04  
**Context:** Context handoff following Grilling Round 1 with Ask Matt / Architecture lead.  
**Primary References:**  
- `manuscript/NEXIAM_Chapter3_Results_Discussion.md` (Section 3.1.5 Failure Mode 3: Inter-Office Coordination Breakdowns; FR-13: In-System Official Deliberation Threads)  
- `docs/data-gathering/TABFM_BENCHMARK_CALIBRATION_GUIDE.md` (5-Tier Archetype Ladders & Tier 3 Cutoff Invariant)  
- `docs/handoffs/HANDOFF-ADMISSION-SUPPORT-ENGINE.md`  
- OpenSpec `tabfm-foundation-model-solidification`  
- OpenSpec `consultation-lifecycle-and-navigation-cohesion`

---

## 1. Executive Summary & Core Intent

This handoff packages the complete domain, database, UI, and test specifications for **Dean & Program Head TabFM Departmental Governance**:

1. **Department-Level Program Scoping:**
   - In NEXIAM, academic deans oversee multiple degree programs grouped under a **Department / College** (e.g., CCIT Dean governs `BSIT` and `BSCS`; CTE Dean governs `BSEd-Math` and `BSEd-Eng`).
   - The `programs` table gains a `department` string and `department_code` (e.g. `CCIT`, `CAS`, `CTE`, `CN`, `CEAT`).
   - When the Registrar creates or updates a degree program under `/setup/programs`, they designate its governing Department.
   - Deans inherit jurisdiction over all programs under their assigned Department, while Department Chairs (Program Heads) can be scoped to specific degree programs within that department.
2. **"Curriculum Benchmarks" Workspace Tab (`/staff/programs/{code}`):**
   - Embedded directly inside `resources/js/Pages/ProgramHead/ProgramShow.svelte` as an authoritative tab alongside *Potential*, *Upcoming*, and *Follow-ups*.
   - Renders the active **6-Axis Aptitude Radar** polygon against the program's Tier 3 minimum passing cutoff.
   - Displays the **5-Step Stepped Ladder** (Tier 1 Honors, Tier 2 Regular, Tier 3 Cutoff, Tier 4 Cross-Strand, Tier 5 Negative Anchor).
   - Provides an **Interactive Mini-Sandbox** with sliders (GWA, Strand, Aptitude Percentiles) so Deans, Chairs, and Guidance Counselors can empirically simulate applicant compatibility distributions before changing admission thresholds.
3. **Shared Responsibility Governance Matrix:**
   - **Department Chair / Program Head:** Proposes or tunes the 5-tier archetype ladder for their specific program.
   - **College Dean:** Endorses cutoffs across all department offerings and views cross-program comparison cards.
   - **Guidance Counselor / Psychometrician:** Verifies psychometric integrity across the testing instrument, imports sets, and executes cycle activation under an immutable SHA-256 hash.
4. **Official In-System Deliberation Threads (Manuscript FR-13):**
   - Directly resolves **Failure Mode 3** in Capstone Chapter 3: replacing informal, unrecorded Viber/Messenger text messages between Guidance and Department Heads.
   - When an applicant is referred to a department (e.g., borderline Tier 3, bridging evaluation, or Tier 4 non-traditional strand intake), Guidance and Deans communicate via an **in-system audit-backed thread attached to the applicant’s admission attempt**.
   - Thread messages are cryptographically attributed, logged in `AuditEvent`, and accessible on both the Counselor Consultation workspace and the Program Head candidate view.

---

## 2. Test Accounts & Active Environment Baseline

All staff accounts are pre-seeded and **100% exempt from 2FA** (direct login via email and password `password` at `http://localhost:18000/login`):

| Role | Email | Password | Scoped Programs | Department Scope |
|---|---|---|---|---|
| **College Dean (CCIT)** | `dean.ccit@nexiam.test` | `password` | `BSIT`, `BSCS` | College of Computing & IT |
| **Program Head (Nursing)** | `program.head.bsn@nexiam.test` | `password` | `BSN` | Department of Nursing |
| **Guidance Counselor** | `guidance.counselor@nexiam.test` | `password` | All | Guidance & Testing Center |
| **HR Administrator** | `hr.admin@nexiam.test` | `password` | — | Personnel Management Hub |
| **Registrar Admin** | `registrar.admin@nexiam.test` | `password` | All | Office of the Registrar |

---

## 3. Architecture & Data Contracts

### 3.1 Database Migrations
1. **Add `department` and `department_code` to `programs`:**
   ```php
   Schema::table('programs', function (Blueprint $table) {
       $table->string('department_code', 32)->nullable()->after('name');
       $table->string('department_name', 128)->nullable()->after('department_code');
   });
   ```
   *Seed Default Mapping (ISPSC Tagudin Campus):*
   - `BSIT`, `BSCS` $\to$ `CCIT` ("College of Computing and Information Technology")
   - `BSN`, `BSPSY` $\to$ `CAS` ("College of Arts and Sciences" / Health Sciences)
   - `BSCE`, `BAT` $\to$ `CEAT` ("College of Engineering & Agro-Industrial Technology")
   - `BSEd-Eng`, `BSEd-Math` $\to$ `CTE` ("College of Teacher Education")
   - `BSBA`, `BSHM` $\to$ `CBHM` ("College of Business & Hospitality Management")

2. **Benchmark Proposal & Staging Table (`admission_benchmark_proposals`):**
   ```php
   Schema::create('admission_benchmark_proposals', function (Blueprint $table) {
       $table->id();
       $table->foreignId('academic_cycle_id')->constrained('academic_cycles')->cascadeOnDelete();
       $table->foreignId('program_id')->constrained('programs')->cascadeOnDelete();
       $table->foreignId('proposed_by_user_id')->constrained('users');
       $table->string('status', 32)->default('pending'); // pending, endorsed_by_dean, activated_by_guidance, rejected
       $table->jsonb('proposed_tier3_cutoffs'); // ['gwa' => 83.0, 'num_apt' => 75, ...]
       $table->text('justification')->nullable();
       $table->foreignId('reviewed_by_user_id')->nullable()->constrained('users');
       $table->timestamp('reviewed_at')->nullable();
       $table->timestamps();
   });
   ```

3. **Deliberation Threads (`consultation_deliberation_threads` & `messages`):**
   Verify existing migrations or wire tables for FR-13:
   - `admission_attempt_id`
   - `program_id`
   - `author_user_id`
   - `message`
   - `created_at`

---

## 4. UI / UX Design Specifications

### 4.1 Program Setup Interface (`/setup/programs`)
- **File:** `resources/js/Pages/Setup/Programs.svelte`
- **Controller:** `App\Http\Controllers\Setup\ProgramController`
- Add input fields for `Department Code` (e.g. `CCIT`) and `Department Name` (e.g. `College of Computing and Information Technology`).
- Programs index groups programs under their respective Department headers.

### 4.2 Program Head & Dean Workspace (`/staff/programs/{code}`)
- **File:** `resources/js/Pages/ProgramHead/ProgramShow.svelte`
- Add new tab: `<Tabs.Trigger value="benchmarks">Curriculum Benchmarks</Tabs.Trigger>`.
- **Anatomy of the "Curriculum Benchmarks" Tab:**
  1. **Top Header & Status:** Shows active cycle, active benchmark version (`v1`), cryptographic hash, and departmental status.
  2. **6-Axis Aptitude Radar Overlay:** Reuses `AptitudeRadarHexagon.svelte` to display the program’s Tier 3 cutoff silhouette.
  3. **Stepped Archetype Table:** Displays the 5 tiers (Honors, Regular, Cutoff, Cross-Strand, Negative Anchor) with GWA, priority strand, and core aptitude percentiles.
  4. **Interactive Mini-Sandbox:**
     - Interactive sliders for GWA and the 6 ICAT percentiles.
     - Live simulated match readout: calculates estimated compatibility index and `Passed Cutoff: Yes/No`.
  5. **"Propose Cutoff Revision" Modal Dialog:**
     - Dean or Chair can adjust proposed Tier 3 minimum scores and submit with a required justification note.
  6. **College Comparison Card (Deans Only):**
     - When viewed by a Dean overseeing multiple programs (e.g. CCIT Dean viewing BSIT), displays a side-by-side card comparing BSIT vs BSCS minimum cutoff percentiles.

### 4.3 Applicant Deliberation Thread Drawer / Modal (FR-13)
- Embedded in `Follow-up` list on `ProgramShow.svelte` and on `TabFmConsultationCard.svelte`.
- Allows Guidance Counselor and Department Chair/Dean to send structured messages regarding applicant placement or bridging course conditions without leaving the system.

---

## 5. Phased Implementation Tasks (Ready for Next Turn / Subagents)

### Phase 1: Department Data Layer & Seeder Enrichment
- [ ] 1.1 Create migration adding `department_code` and `department_name` to `programs`.
- [ ] 1.2 Update `ProgramSeeder` / `ReferenceCatalogSeeder` with authentic ISPSC department codes.
- [ ] 1.3 Update `ProgramController` store/update logic and validation requests (`StoreProgramRequest`, `UpdateProgramRequest`).
- [ ] 1.4 Update `Setup/Programs.svelte` to include Department inputs and group listings by Department.

### Phase 2: Dean & Program Head Scope Enrichment
- [ ] 2.1 Update `ActorScope` / `StaffProfile` to support querying programs by `department_code`.
- [ ] 2.2 Seed explicit Dean accounts: `dean.ccit@nexiam.test` (CCIT: `BSIT`, `BSCS`), `dean.cas@nexiam.test` (CAS: `BSPSY`, `BSHM`), `dean.cte@nexiam.test` (CTE: `BSEd-Eng`, `BSEd-Math`).
- [ ] 2.3 Write feature test asserting Dean access to all programs within their assigned department.

### Phase 3: Benchmark Proposal & Cutoff Staging
- [ ] 3.1 Create `admission_benchmark_proposals` table migration.
- [ ] 3.2 Create Action `ProposeBenchmarkCutoffRevision` and `EndorseBenchmarkProposal`.
- [ ] 3.3 Create Query `ProgramBenchmarkDetailQuery` returning the 5-tier archetypes, radar coordinates, and pending proposals.

### Phase 4: Frontend "Curriculum Benchmarks" Tab in `ProgramShow.svelte`
- [ ] 4.1 Update `ProgramHeadController::show` to inject benchmark detail payload for the program.
- [ ] 4.2 Add "Curriculum Benchmarks" tab to `ProgramShow.svelte`.
- [ ] 4.3 Embed `AptitudeRadarHexagon.svelte` with Tier 3 cutoff line.
- [ ] 4.4 Embed the Interactive Mini-Sandbox sliders.
- [ ] 4.5 Add the Cutoff Proposal dialog and College comparison cards.

### Phase 5: Official Deliberation Threads (FR-13)
- [ ] 5.1 Wire `program-head.threads.open` and `threads.messages.store` actions to candidate follow-ups.
- [ ] 5.2 Add deliberation message UI to `ProgramShow.svelte` follow-up resolution dialog.
- [ ] 5.3 Project deliberation history to Counselor Consultation detail view.

### Phase 6: Automated Verification & Formatting
- [ ] 6.1 Write Pest feature tests for Dean department access and benchmark proposals.
- [ ] 6.2 Format PHP code with `vendor/bin/pint --dirty --format agent`.
- [ ] 6.3 Run `npm run build` and ensure clean Vite compilation.

---

## 6. How the Next Agent Should Proceed

When starting after `/clear`:
1. Read this handoff file: `docs/handoffs/HANDOFF-DEAN-TABFM-GOVERNANCE-AND-REFERRAL-THREADS.md`.
2. Follow the 6 phases sequentially.
3. Verify at each phase with `php artisan test --compact` and `npm run build`.
4. Run as `dean.ccit@nexiam.test` and `program.head.bsn@nexiam.test` to smoke-test the live UI.
