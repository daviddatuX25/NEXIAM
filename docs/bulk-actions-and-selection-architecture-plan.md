# NEXIAM Universal Selection & Bulk Actions Architecture Plan
**Document ID:** `PLAN-BULK-ACTIONS-2026-10-01`  
**Status:** REVISED ARCHITECTURAL STANDARD (POST-REVIEW AUDIT)  
**Scope:** Greenfield UI (`system/resources/js/`) & Domain Actions (`system/app/`)  
**Authority:** Aligned with `GF-21 CapabilityAuthorizer`, `exam-monitoring-attendance-and-walkin-accommodation` lifecycle contract, and multi-page optimistic concurrency.

---

## 1. Executive Summary & Design Principles

NEXIAM manages high-throughput university admissions operations where staff routinely handle cohorts of examinees and sessions. This document sets the authoritative standard for table/card selection, bulk action bars, and batch execution.

### Core Architectural Invariants (Post-Review Refinements)
1. **Selection Snapshot Contract (Not Bare IDs):**
   - Multi-page selection must preserve an object snapshot rather than bare integer IDs:
     ```typescript
     interface SelectedEntitySnapshot {
       id: number;
       version: number;
       reference_code: string;
       name: string;
       status: string;
       academic_cycle_id?: number;
     }
     ```
   - **Rationale:** Because Inertia unmounts Page 1 records when navigating to Page 2, storing only `id` loses the applicant's name (needed for confirmation dialogs) and their `expected_version` (strictly enforced by `AcceptAdmissionAttempt` and `CloseExamSession` under GF-21 optimistic concurrency).
2. **Page-Local Multi-Select Toggle:**
   - Header "Select All" operates **page-locally**:
     - **Checked:** Unions visible page rows into the selection snapshot set (`[...selectedSnapshots, ...newPageSnapshots]`).
     - **Unchecked:** Subtracts *only* the visible page IDs from the selection snapshot set, preserving selections from other pages.
     - **Indeterminate State:** Derived strictly from visible page rows (`visibleSelectedCount > 0 && visibleSelectedCount < visibleCount`).
     - **Deselect All:** An explicit global action in `BulkActionBar` that empties the entire cross-page selection set.
3. **Preserve Close-Time Exam Submission Reconciliation:**
   - *Reviewer Ruling:* Do **NOT** re-introduce "Submit All Present" during live exam conduct. 
   - Under `openspec/changes/exam-monitoring-attendance-and-walkin-accommodation`, individual and bulk submission during conduct were deliberately retired to prevent premature paper locking before final attendance and void outcomes are verified.
   - `CloseExamSession` atomically reconciles all attending examinees into `ExamSubmissionRecord` at room closure.
4. **Single Selection Component (`BulkActionBar.svelte`):**
   - Retire ad-hoc floating footers across all tables/cards and adopt `Components/kit/BulkActionBar.svelte`.
5. **Authorization & Concurrency Invariants:**
   - GF-21 standard capabilities (`REGISTRAR_APPLICATIONS_ACCEPT`, `REGISTRAR_APPLICATIONS_CORRECT`, `GUIDANCE_CONSULTATION_PLAN`) govern bulk actions directly; no separate `bulk` capability bloat.
   - All bulk operations execute inside atomic database transactions and validate `expected_version` per entity.

---

## 2. Domain-by-Domain Bulk Actions Blueprint

```mermaid
graph TD
    A[Universal Selection Standard] --> B[Admissions Intake Queue]
    A --> C[Exam Scheduling Directory]
    A --> D[Consultation Scheduling Directory]
    A --> E[Exam Monitoring Lifecycle]
    A --> F[Results Release & Printing]
```

### 2.1 Admissions Intake Queue (`/admissions` — `Admission/Index.svelte`)
* **Selection Scope:** Support selection across both `pending` and `accepted` rows.
* **Selection State:** `selectedSnapshots = $state<SelectedEntitySnapshot[]>([])`.
* **Actions in `BulkActionBar`:**
  1. **`[Bulk Accept ({N})]`**
     - **Eligible Status:** Active when selected snapshots are all `pending` or `needs_correction`.
     - **Capability:** `REGISTRAR_APPLICATIONS_ACCEPT`.
     - **Modal:** Lists selected applicant names and counts; requires confirmation.
     - **Backend:** `POST /admissions/bulk-accept` passing `[{ id, version }]`.
  2. **`[Bulk Request Correction ({N})]`**
     - **Eligible Status:** Active when selected snapshots are all `pending`.
     - **Capability:** `REGISTRAR_APPLICATIONS_CORRECT`.
     - **Modal:** Presets dropdown (`[Blurry PSA Birth Certificate]`, `[Missing Grade 12 SF-9 / Form 138]`, `[Unsigned Good Moral]`) + instructions textarea.
     - **Backend:** `POST /admissions/bulk-request-correction` passing `[{ id, version }]` and `reason`.
  3. **`[Direct Assessment Bypass ({N})]`**
     - **Eligible Status:** Active when selected snapshots are all `accepted`.
     - **Modal:** Direct assessment setup (Cycle, Label, Date, Start Time).

---

### 2.2 Exam Scheduling Directory (`/exams/sessions` — `Examination/Index.svelte`)
* **Selection Scope:** Exam sessions in Table View and Card View.
* **Selection State:** `selectedSnapshots` storing `{ id, version, code, status, booking_mode }`.
* **Refactoring:**
  1. Replace ad-hoc bottom floating bar with `<BulkActionBar>`.
  2. Upgrade Bulk Cancel dialog with the 4 agreed preset chips:
     * `[Weather / Typhoon Suspension]`
     * `[Holiday Declaration]`
     * `[Venue / Room Maintenance]`
     * `[Administrative Rescheduling]`
     * Free-text textarea for specific notes.

---

### 2.3 Consultation Scheduling Directory (`/consultation/sessions` — `ConsultationSessions.svelte`)
* **Operational Parity with Exam Scheduling:**
  1. **Selection Layer:** Add row checkboxes to Table View and Card View in `ConsultationSessions.svelte`.
  2. **Bulk Action Bar:** Mount `<BulkActionBar>` with:
     * `[Bulk Publish ({N})]` $\rightarrow$ `POST /consultation/sessions/bulk-publish`
     * `[Open for Reservation ({N})]` $\rightarrow$ `POST /consultation/sessions/bulk-booking-mode` (`open_for_reservation`)
     * `[Staff Only ({N})]` $\rightarrow$ `POST /consultation/sessions/bulk-booking-mode` (`staff_only`)
     * `[Bulk Cancel ({N})]` $\rightarrow$ Dialog with typhoon/holiday/leave presets + cancel action.

---

### 2.4 Live Exam Monitoring (`Monitoring.svelte`)
* **Status Confirmed by Reviewer:** Attendance-first conduct.
* Proctors single-click Present/Absent/Void.
* Room closure (`CloseExamSession`) atomically submits all verified present candidates without requiring intermediate bulk submission during the test.

---

### 2.5 Results Release & Batch Printing (`Release/PrintBatch.svelte` & `Release/Index.svelte`)
* **Print Batch Selection:**
  - Auto-select all unprinted released candidates on open.
  - Quick action chips: `[Select All Unprinted]`, `[Select All]`, `[Deselect All]`.
* **Results Release Overview:**
  - Add session-level release trigger on finalized exam sessions.

---

## 3. Implementation Phasing & Task Graph

```mermaid
graph TD
    T1[1. Selection Snapshot Contract & Page-Local Toggle] --> T2[2. Migrate Examination/Index to BulkActionBar & Preset Chips]
    T1 --> T3[3. Admissions Bulk Accept & Request Correction with Version Checks]
    T2 --> T4[4. Consultation Sessions Bulk Parity]
    T3 --> T5[5. Print Batch Auto-Select & Release Actions]
```

1. **Step 1:** Implement `SelectedEntitySnapshot` and page-local toggle in `Admission/Index.svelte`.
2. **Step 2:** Refactor `Examination/Index.svelte` to use `BulkActionBar.svelte` with the 4 cancellation preset chips.
3. **Step 3:** Implement Consultation Sessions selection and bulk management routes/actions.
4. **Step 4:** Implement Admissions `bulkAccept` and `bulkRequestCorrection` with optimistic version concurrency.
5. **Step 5:** Wire Print Batch auto-selection on open.
