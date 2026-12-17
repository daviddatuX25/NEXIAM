# NEXIAM Reconciliation & Next Work Roadmap

**Status:** ACTIVE PLANNING & EXECUTION ROADMAP  
**Date:** 2026-10-08  
**Authority:** Derived from Founder Operational Decisions, `docs/OPERATIONAL-ROLES-AND-AUTHORIZATION-INTENT.md`, `manuscript/system-context/03-terminology-reconciliation.md`, and `docs/DOMAIN-AUTHORIZATION-AUDIT.md`.  
**Purpose:** Segregates all remaining work into concrete, independent, and phased work packages ready for sequential execution across the manuscript, system engineering, and verification.

---

## Executive Track Segregation

```mermaid
graph TD
  subgraph TrackA["Package A: Manuscript Terminology & Chapter Alignment"]
    A1["A1: Chapter 1 Terms & Scope Alignment"] --> A2["A2: Chapter 3 Feature Tables & Plates (1-15)"]
    A2 --> A3["A3: Appendix RACI Matrix Integration"]
  end

  subgraph TrackB["Package B: System & OpenSpec Engineering Handoffs"]
    B1["B1: Advisory Quota Baseline Refactor"] --> B2["B2: Registrar Support Counter Unlocks"]
    B2 --> B3["B3: Exam & Proctor Authorization Fencing"]
    B3 --> B4["B4: UI Label Harmonization (Admissions/Release)"]
  end

  subgraph TrackC["Package C: Verification & Acceptance Gates"]
    C1["C1: Isolated Feature & Authorization Test Suite"] --> C2["C2: Role Access & Denial Acceptance Run"]
  end

  TrackA -.->|Aligned Terminology| TrackB
  TrackB --> TrackC
```

---

## Package A: Manuscript Terminology & Chapter Alignment

*Objective:* Bring all academic writing and chapter drafts into 100% harmony with the reconciled campus reality, without modifying the defended core structure of Chapter 1.

### Tasks:
- [X] **Task A.1: Update Chapter 1 Definitions & Scope (`manuscript/sections/01_chapter_1_introduction/`) — COMPLETED:**
  - **`01_6_definition_of_terms.md`:** 
    - Fixed ICAT definition: **ISPSC College Admission Test (ICAT)** (removed duplicate "College" typo).
    - Added **Notice of Admission (NOA) Number** as the authoritative primary public identifier (`NOA-2026-0142`).
    - Replaced "Intake" with **Admissions & Applications** across definitions.
    - Clarified **Release of Results and Academic Advising** as the post-exam milestone.
    - Refined OMR definition to reflect computer vision mark recognition under staff verification.
  - **`01_4_scope_and_limitations.md`:**
    - Documented the **Hybrid Document Delivery Policy** (mobile digital pass with QR + Registrar on-the-spot physical NOA slip; Guidance batch-printed Certificate of Rating).
    - Reconciled lifecycle boundaries: application submission $\rightarrow$ exam scheduling $\rightarrow$ testing $\rightarrow$ score preparation $\rightarrow$ face-to-face release of results with embedded advising $\rightarrow$ Registrar admission clearance.
    - Protected Chapter 1 defended baseline (structure and research objectives 100% untouched).

- [X] **Task A.1b: Reconcile Chapter 3 Recommendations (§3.5) — COMPLETED:**
  - Updated `03_4_conclusions_and_recommendations.md` with 8 comprehensive recommendations:
    1. Staged institutional adoption of unified workflow.
    2. **Automated Post-Admission Data Portability Pipeline** (exporting cleared applicant records into the external university SIS/Enrollment system to eliminate manual re-encoding).
    3. Institutional Admin Office activation and Advisory Quota baseline planning.
    4. Guidance validation of upcoming Career Interest Inventory (RIASEC).
    5. Annual freezing and archival of Norm Conversion Packages per academic cycle.
    6. **Senior-Cohort AI Exemplar Benchmarking** (utilizing 3rd/4th-year student competencies, college GPAs, and licensure outcomes for dynamic cutoff suggestion).
    7. External educational registry integration (DepEd/CHED LRN APIs).
    8. Physical hardware and scanner provenance qualification.
- [X] **Task A.2: Reconcile Chapter 3 Requirements, Tables & Plates (`manuscript/sections/03_chapter_3_results_and_discussion/03_2_so2_system_requirements_rad.md`) — COMPLETED:**
  - **Table 3.3 (FRs):** Updated FR-01 through FR-13 to eliminate "intake" and "counseling triage", replacing them with online/counter application submission, NOA number issuance, simple-capacity session scheduling, computer-vision OMR mark recognition with human review, Release of Results with embedded advising, advisory quota baselines, hybrid certificate delivery, and admission clearance with enrollment slip handoff.
  - **Table 3.4 (Lifecycle Areas):** Aligned lifecycle areas to standard operational stages: "Admissions and Application Review", "Release of Results and Academic Advising", "Result Preparation and Delivery", and "Admission Clearance and Pre-Enrollment Handoff".
  - **Plates 1–15 Titles and Descriptions:**
    - *Plate 1:* Public Application Portal.
    - *Plate 2:* Applicant Milestone and Schedule View.
    - *Plate 3:* Registrar Application Review and Verification.
    - *Plate 4:* Simple-Capacity Examination Session Management.
    - *Plate 5:* Examination Roster and Attendance.
    - *Plate 6:* Computer-Vision OMR Scoring Interface.
    - *Plate 7:* Mark Review and Adjudication Interface.
    - *Plate 8:* Score Finalization and Stanine Conversion.
    - *Plate 9:* Advisory Program-Match Review (TabPFN Decision Support).
    - *Plate 10:* Release of Results and Academic Advising Encounter.
    - *Plate 11:* Official Certificate of Rating (Physical Result Sheet Delivery).
    - *Plate 12:* Academic Leader Advisory Quota and Referral View.
    - *Plate 13:* Registrar Admission Clearance and Enrollment Handoff.
    - *Plate 14:* Tamper-Evident Audit and Event Record View.
    - *Plate 15:* Department Referral and Coordination Thread.

- [X] **Task A.3: Integrate Research Appendix RACI Table (`manuscript/sections/04_appendices/`) — COMPLETED:**
  - Added Section 5 and Table O.1 (*NEXIAM Operational Governance and Lifecycle RACI Matrix*) to `04_appendix_o_use_case_activity_validation.md`.
  - Formalized R, A, C, and I roles across all 10 operational phases (Institutional Setup, Admissions, Scheduling, Exam Day, Scoring, Results Preparation, Release of Results & Advising, Department Referrals, Admission Clearance, and Audit/Accomplishment Reports).
  - Updated `04_appendices_inventory.md` with explicit registration of Table O.1.
---

## Package B: System & OpenSpec Engineering Handoffs (`system/`)

*Objective:* Implement the verified operational logic into Laravel backend and Svelte frontend, honoring single-core CQRS authority without breaking running services.

### Tasks:
- [X] **Task B.1: Advisory Quota Baseline Refactor (`system/app/Admission/Support/QuotaReservation.php`) — COMPLETED:**
  - **Target:** `QuotaReservation::assertCapacityFor()`.
  - **Change:** Removed hard-blocking `RuntimeException` stops when commitments meet or exceed planned slots.
  - **Feature:** Implemented non-blocking advisory variance calculation (`remaining`, `over_capacity`, `is_overflow`, `configured`) and recorded attributable `admission.quota_overflow` audit events.

- [X] **Task B.2: Registrar Support Counter Unlocks (`system/app/Authorization/CapabilityCatalog.php`) — COMPLETED:**
  - **Target:** `CapabilityCatalog::roleHelperGrants()`.
  - **Change:** Split `$registrarOps` into `$registrarSupportCounterOps` (11 counter capabilities including `REGISTRAR_APPLICATIONS_ACCEPT` and `REGISTRAR_ADMISSION_CLEARANCE_CONFIRM`) and `$registrarOps` (adds `DISMISS` and `IMPORT`).
  - **Safety:** `registrar_support_staff` receives strictly the 11 counter capabilities and is fenced from `DISMISS`, `IMPORT`, `CLEARANCE_REOPEN`, `ANNOUNCEMENTS_MANAGE`, and `KNOWLEDGE_SOURCES_MANAGE`.
  - **Seeder:** Synced via `php artisan capabilities:sync` (76 permissions, 8 role grant sets).

- [X] **Task B.3: Examination & Proctor Authorization Hardening (`ExamMonitoringController.php`) — COMPLETED:**
  - **Target:** `ExamMonitoringController::monitoringIndex()`.
  - **Change:** Enforced hard `abort(403, 'Unauthorized access to examination monitoring.')` for actors lacking both exam-management capabilities and active proctor duty, blocking Program Heads and Deans.

- [X] **Task B.4: Decouple Physical Result Sheet Printing (`system/app/ResultSheet/Actions/`) — COMPLETED:**
  - **Target:** `RequestResultSheetPrint.php`, `MarkResultSheetsPrinted.php`, and `ConfirmPhysicalPrintAction.php`.
  - **Change:** Authorized actors holding either `GUIDANCE_RESULTS_RELEASE` OR `GUIDANCE_RESULTS_PREPARE` to queue and confirm physical Result Sheet prints, separating physical print production from digital portal publication.

- [X] **Task B.5: User Interface Label & Vocabulary Harmonization (`StaffNavigationBuilder.php` & Svelte Pages) — COMPLETED:**
  - **Change:**
    - Updated `StaffNavigationBuilder.php` labels: `/release` $\rightarrow$ `Release of Results`, `$consultation` section $\rightarrow$ `Advising & Consultation`, `/registrar/enrollment-eligibility` $\rightarrow$ `Admission Clearance`.
    - Updated `Admission/Index.svelte` table header to `NOA / Reference` and `Registrar/EnrollmentEligibility.svelte` description to eliminate "intake".
    - Verified full frontend Vite build (`npm run build`).

---

## Package C: Verification, Testing & Acceptance Gates

*Objective:* Execute rigorous automated tests proving that all role boundaries, quotas, and workflows operate cleanly.

### Tasks:
- [X] **Task C.1: Repair Isolated Test Environment Prerequisites — COMPLETED:**
  - Supplied `staffSession` state for `EnsureActiveStaffSession` in test assertions and isolated tests from OMR bundle dependencies.
- [X] **Task C.2: Academic Role Isolation Verification — COMPLETED:**
  - Verified in `ExamMonitoringAccessTest.php` that Program Head, Dean, and HR accounts receive HTTP 403 Forbidden on `/exams/monitoring` while active Proctors and Guidance Counselors succeed.
- [X] **Task C.3: Counter Support Staff & Print Decoupling Verification — COMPLETED:**
  - Verified in `AdmissionSupportCapabilityTest.php`, `CapabilitySyncCommandTest.php`, and `ResultSheetPrintAuthorizationTest.php`.
- [X] **Task C.4: Advisory Quota Flow Verification — COMPLETED:**
  - Verified in `LegacyCutoverAndQuotaConservationTest.php` that over-quota selections return advisory overflow metadata and log `admission.quota_overflow` without throwing exceptions.
  - **Unified Gate:** **30 passed (162 assertions), 0 failures**.
