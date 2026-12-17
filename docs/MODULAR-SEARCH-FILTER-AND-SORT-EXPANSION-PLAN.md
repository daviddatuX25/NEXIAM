# Full-System Modular Search, Inner-Match Suggestion, Filter & Sort Architecture Plan

**Status:** ARCHITECTURAL INVENTORY & MODULARIZATION BLUEPRINT  
**Date:** 2026-10-11  
**Context:** NEXIAM Greenfield Application (`system/`)  
**Scope:** Complete page-by-page and query-by-query audit of search, inner-match suggestion dropdowns, filter toolbars, and sort controls across all operational domains.

---

## 1. Executive Summary of Current State

Our full-system exploration across all Svelte pages (`system/resources/js/Pages/**/*.svelte`), kit components (`system/resources/js/Components/kit/`), and backend Controllers/Queries (`system/app/`) established the following facts:

1. **Tokenized Inner-Match Search Exists in Only One Backend Path:**
   - Only `SessionSearchSuggestionQuery` (`GET /exams/search-suggestions`) implements true whitespace-tokenized, case-insensitive, escaped inner-matching (`AND` across tokens, `OR` across allowed columns/relations) with deterministic 4-band relevance ranking.
   - Even on the 3 exam pages where `SearchSuggestionDropdown.svelte` is wired (`Examination/Index.svelte`, `Examination/MonitoringIndex.svelte`, `Assessment/Grading.svelte`), the **underlying committed table queries** (`ExamSessionListQuery`, `MonitoringRosterQuery`, `GradingSessionListQuery`) do **not** share that token matcher—they fall back to single-substring `LIKE '%term%'` where a multi-word query like `"Celia Santos"` fails if first and last name are stored in separate columns!
2. **Incomplete Wiring on Two Assessment Pages:**
   - `Assessment/GradingSession.svelte` and `Assessment/GradingScoreInput.svelte` mount `SearchSuggestionDropdown.svelte`, but their `<Input>` elements do not forward `oninput` / `onfocus` / `onkeydown` handlers to the dropdown instance.
3. **Fragmented Search Implementations Across Other Domains:**
   - **Auto-submitting raw inputs:** `Admission/Index.svelte` uses `FilterToolbar`, but fires `router.get` on a 280ms timer while typing and has no inner-match suggestion combobox.
   - **Custom lookup endpoints:** `Consultation/Dashboard.svelte` ("Day of Release") uses a separate `/consultation/lookup` endpoint and client-side array filtering/sorting.
   - **Plain form submits:** `Registrar/EnrollmentEligibility.svelte` ("Admission Clearance"), `Staff/Personnel/Index.svelte`, and `Staff/Logs/Index.svelte` use raw inputs without `FilterToolbar` or inner-match suggestions.
   - **Pages with ZERO search/filter/sort:** `Release/Index.svelte` ("Printing of Results"), `Release/PrintBatch.svelte`, `ProgramHead/ProgramShow.svelte` (candidate tables), `Import/Index.svelte`, and several `/setup` catalogs (`Programs`, `Departments`, `Cycles`, `TestKits`, `TestInstruments`, `NormPackages`, `ResultTemplates`).
4. **Absence of Modular Sort Controls:**
   - **Zero backend list queries** currently accept a user-selectable `sort` / `direction` parameter—every backend query hardcodes `orderByDesc('created_at')`, `orderBy('code')`, or `orderByDesc('starts_at')`.
   - Only `Consultation/Dashboard.svelte` has a local client-side sort button (`Name` / `Reference` asc/desc) on in-memory queue arrays.
   - There is no reusable `SortDropdown.svelte` or `ModularSortScope` in the kit.

---

## 2. Full-System Page & Query Matrix

### Tier 1: High-Volume Operational Queues & Hubs (Must Adopt Full Modular Search + Inner-Match Combobox + Filter + Sort)

| Surface & Route | Svelte Page & Backend Query | Current Search & Filter State | Current Sort State | Required Inner-Match & Sort Upgrade |
|---|---|---|---|---|
| **1. Applications Queue**<br>`GET /admissions` | `Admission/Index.svelte`<br>`ListAdmissionAttemptsQuery` | Uses `FilterToolbar` + `ActiveFilterChips` (`status`, `cycle`). Single-string `ILIKE` on ref, email, first/last name, pref 1. Ignores middle name, strand, school, pref 2/3. Auto-submits table on typing. | Hardcoded `created_at DESC`. No sort UI. | • Add `admissions` adapter to `ModularSearchSuggestionQuery`.<br>• Tokenize across first/middle/last/suffix, NOA (`reference_code`), strand, school, and all 3 program preferences.<br>• Add sort: `Submitted Date`, `Applicant Name`, `NOA No.`, `GWA`, `Status`. |
| **2. Exam Scheduling**<br>`GET /exams/sessions` | `Examination/Index.svelte`<br>`ExamSessionListQuery` | Uses `SearchSuggestionDropdown` (`scheduling`). Committed table query uses non-tokenized single substring `LIKE`. Filters: `status`, `academic_cycle_id`. | Hardcoded `starts_at DESC`. No sort UI. | • Share `TokenizedInnerMatchScope` with committed table query.<br>• Add sort: `Exam Date`, `Session Code`, `Room`, `Occupancy / Capacity`, `Status`. |
| **3. Exam Monitoring**<br>`GET /exams/monitoring`<br>`GET /exams/sessions/{s}/monitoring` | `Examination/MonitoringIndex.svelte`<br>`Monitoring.svelte`<br>`MonitoringRosterQuery` | Hub uses `SearchSuggestionDropdown` (`monitoring`). Session detail uses client-side roster filter. Filters: `tab`, `date`, `room_id`. | Active: `in_progress` first, `starts_at ASC`. History: `closed_at DESC`. No sort UI. | • Share `TokenizedInnerMatchScope` on hub query.<br>• Add sort on hub & roster: `Start Time`, `Room`, `Seat No.`, `Examinee Name`, `Attendance Status`. |
| **4. Scoring & Grading**<br>`GET /grading`<br>`GET /grading/sessions/{gs}` | `Assessment/Grading.svelte`<br>`GradingSession.svelte`<br>`GradingSessionListQuery` | Index has working `SearchSuggestionDropdown` (`grading`). `GradingSession.svelte` mounts dropdown but lacks input event wiring! | Hardcoded `opened_at DESC`. No sort UI. | • Fix input event forwarding in `GradingSession.svelte` and `GradingScoreInput.svelte`.<br>• Share `TokenizedInnerMatchScope` on committed query.<br>• Add sort: `Opened Date`, `Exam Date`, `Session Code`, `Progress %`. |
| **5. Printing of Results**<br>`GET /release`<br>`GET /release/print/batches/{gs}` | `Release/Index.svelte`<br>`Release/PrintBatch.svelte`<br>`ReleaseOverviewQuery` | **No search, filter, or sort on either page!** Caps at 50 sessions (`id DESC`). Batch page lists examinees in arbitrary order. | Hardcoded `id DESC` (index) / un-ordered (batch). | • Add `FilterToolbar` + `printing` inner-match dropdown.<br>• Match session code, room, examinee name, NOA No.<br>• Add filters (`Ready`, `Printed`, `Unprinted`) and sort (`Exam Date`, `Session Code`, `Unprinted Count`, `Applicant Name`). |
| **6. Day of Release**<br>`GET /consultation`<br>`GET /day-of-release` | `Consultation/Dashboard.svelte`<br>`ConsultationDashboardQuery` | Custom `/consultation/lookup` (single string on ref/first/last; ignores middle name, strand, program). Local client-side queue filter. | Local client-side sort (`Name`, `Reference` asc/desc) on re-advising queue only. | • Unify onto `ModularSearchSuggestionQuery` (`advising` domain) matching name tokens, NOA No., strand, and endorsed/preferred program.<br>• Standardize sort control across all Day of Release queues (`Schedule Time`, `Name`, `NOA No.`, `Program`). |
| **7. Day of Release Scheduling**<br>`GET /consultation/sessions` | `ConsultationSessions.svelte`<br>`ConsultationSessionListQuery` | Raw `<Input>` + `status` select. Single-string `LIKE` on code/room only (cannot find which session an applicant is in). | Hardcoded `scheduled_at DESC`. No sort UI. | • Upgrade to `FilterToolbar` + `advising_scheduling` inner-match suggestions (find session by code, room, or assigned applicant name/NOA).<br>• Add sort: `Schedule Date`, `Session Code`, `Room`, `Assigned Count`. |
| **8. Admission Clearance**<br>`GET /registrar/enrollment-eligibility` | `Registrar/EnrollmentEligibility.svelte`<br>`EnrollmentEligibilityQuery` | Raw `<Input>` with explicit Search button. Case-sensitive `LIKE` on ref/first/last/email (ignores middle name, receipt no., program). | Hardcoded `id DESC` (max 50). No filter or sort UI. | • Mount `FilterToolbar` + `clearance` inner-match combobox (instant jump to candidate clearance card by name tokens, NOA No., clearance receipt number, or program).<br>• Add status filter (`Ready`, `Confirmed`, `Pending Requirements`) & sort (`Name`, `NOA No.`, `Clearance Status`). |
| **9. Program Head & Dean Candidate Lists**<br>`GET /staff/programs/{code}` | `ProgramHead/ProgramShow.svelte`<br>`ProgramHeadCandidateListsQuery` | **No search, filter, or sort on candidate buckets!** Conversation box only searches thread subject (case-sensitive). | Hardcoded `id ASC` / `opened_at ASC`. | • Add `FilterToolbar` + `program_candidates` inner-match search across candidate buckets (match name tokens, NOA No., strand, GWA, referral reason).<br>• Add sort: `Compatibility / Score`, `GWA`, `Applicant Name`, `Referral Date`. |

---

### Tier 2: Administrative Directories, Logs & Setup Catalogs (Adopt Shared `FilterToolbar` + `TokenizedInnerMatchScope` + `ModularSortScope`)

| Surface & Route | Svelte Page & Backend Query | Current State & Identified Bugs | Recommended Upgrade |
|---|---|---|---|
| **10. Staff Personnel Directory**<br>`GET /staff/personnel` | `Staff/Personnel/Index.svelte`<br>`PersonnelController@index` | Raw `<Input>` + Role select (`300ms` debounce). Searches `name` or `email` only (ignores staff ID, office). | • Adopt `FilterToolbar` + `ActiveFilterChips`.<br>• Tokenize name, email, staff ID, office.<br>• Add Status filter (`Active`/`Inactive`) and Sort (`Name`, `Role`, `Office`, `Created`). |
| **11. Audit Log Explorer**<br>`GET /staff/logs` | `Staff/Logs/Index.svelte`<br>`AuditLogProjection` | Custom 4-column filter bar (`event`, `date_from`, `date_to`, `search`). **Bug:** "Export Filtered CSV" link does not forward active query parameters! | • Tokenize search across actor, event type, and safe allowlisted payload references (NOA/attempt/session ID).<br>• Fix export link to pass active filter query string.<br>• Add sort (`Timestamp DESC/ASC`, `Event Type`, `Actor`). |
| **12. Setup: Document Requirements**<br>`GET /setup/requirements` | `Setup/Requirements.svelte`<br>`ListDocumentRequirementsQuery` | Uses `FilterToolbar` (`track`, `kind`, `mandatory`, `status`). Single-string `LIKE` on `code`/`label`. | • Apply `TokenizedInnerMatchScope` on `code`, `label`, `description`.<br>• Add sort (`Sort Order`, `Code`, `Label`, `Track`). |
| **13. Setup: Seating Arrangements**<br>`GET /setup/seating-arrangements` | `Setup/SeatingArrangements/Index.svelte`<br>`SeatingArrangementController` | Uses `FilterToolbar` (`search`, `status`). **Bug:** UI sends `status`, but `SeatingArrangementController@index` ignores `status`! | • **Fix bug:** Apply `status` (`is_active`) filter in `SeatingArrangementController@index`.<br>• Add sort (`Name`, `Capacity`, `Status`). |
| **14. Setup: Rooms & Venues**<br>`GET /setup/rooms` | `Setup/Rooms.svelte`<br>`RoomController@index` | Raw `<Input>` + `kind` select (`250ms` debounce). Single-string `LIKE` on `code`/`name`. | • Adopt `FilterToolbar` + `ActiveFilterChips`.<br>• Add `status` (`Active`/`Inactive`) filter and sort (`Code`, `Name`, `Capacity`, `Kind`). |
| **15. Communications & Policies**<br>`GET /communications`<br>`GET /communications/policies` | `Communications/Announcements/Index.svelte`<br>`Policies/Index.svelte` | Uses `FilterToolbar` + `ActiveFilterChips` (`status`, `placement`). Single-string `whereLike`. | • Apply `TokenizedInnerMatchScope` across title, summary, publisher, and program code/name.<br>• Add sort (`Updated Date`, `Published Date`, `Title`). |
| **16. Knowledge Catalog**<br>`GET /knowledge` | `Knowledge/Index.svelte`<br>`KnowledgeCatalogQuery` | Uses `FilterToolbar` + client-side tabs/filters after a hardcoded `limit(100)` DB fetch. | • Move search & status/office filtering into SQL before `limit` / pagination.<br>• Add sort (`Updated Date`, `Title`, `Status`). |

---

## 3. Target Modular Architecture

```mermaid
graph TD
    subgraph FrontendKit["Shared Frontend Kit (system/resources/js/Components/kit/)"]
        FT["FilterToolbar.svelte<br/>(Search Input + Filter Slot + Sort Slot)"]
        SSD["SearchSuggestionDropdown.svelte<br/>(Domain-Agnostic Combobox, 250ms Debounce, ARIA Listbox)"]
        SD["SortDropdown.svelte (NEW)<br/>(Allowlisted Sort Key + Asc/Desc Toggle)"]
        AFC["ActiveFilterChips.svelte<br/>(Filter & Non-Default Sort Chips)"]
    end

    subgraph BackendEngine["Shared Backend Search & Sort Primitives (system/app/Support/Search/)"]
        MSQ["ModularSearchSuggestionQuery<br/>(GET /api/search-suggestions?domain=...&q=...)"]
        TIM["TokenizedInnerMatchScope<br/>(Unicode NFC, Whitespace Token AND, Column/Relation OR, Escaped ILIKE)"]
        MSS["ModularSortScope<br/>(Allowlisted Sort Key Map + Asc/Desc + Deterministic ID Tie-Break)"]
    end

    subgraph Adapters["Domain Search & List Adapters"]
        A1["AdmissionsSearchAdapter"]
        A2["ExaminationSearchAdapter (Scheduling / Monitoring / Grading)"]
        A3["PrintingSearchAdapter (/release & PrintBatch)"]
        A4["DayOfReleaseSearchAdapter (/consultation & Scheduling)"]
        A5["ClearanceSearchAdapter (/registrar/enrollment-eligibility)"]
        A6["ProgramHeadCandidateSearchAdapter"]
    end

    FT --> SSD
    FT --> SD
    FT --> AFC
    SSD -->|GET /api/search-suggestions| MSQ
    MSQ --> Adapters
    Adapters --> TIM
    Adapters --> MSS
```

### A. Shared Backend Primitives (`system/app/Support/Search/`)

1. **`TokenizedInnerMatchScope`:**
   - Normalizes query string (trim, collapse whitespace, split into unique tokens, escape `%`, `_`, `\`).
   - Applies `AND` across every token, and within each token applies `OR` across the domain adapter's allowlisted columns and relation callbacks:
     ```php
     // Every token must match at least one allowed field on the candidate or its correlated relation
     foreach ($tokens as $token) {
         $pattern = '%' . self::escapeLike($token) . '%';
         $query->where(function (Builder $sub) use ($fieldMatchers, $pattern) {
             foreach ($fieldMatchers as $matcher) {
                 $matcher($sub, $pattern);
             }
         });
     }
     ```
   - Used identically by **both** the instant suggestion endpoint (`ModularSearchSuggestionQuery`) **and** the committed table query (`ListAdmissionAttemptsQuery`, `ExamSessionListQuery`, `ReleaseOverviewQuery`, etc.) so typing `"Celia STEM"` or `"2026-0142 BSIT"` works seamlessly in both autocomplete and table filtering!

2. **`ModularSortScope`:**
   - Accepts `?sort=<key>&dir=<asc|desc>` validated against a domain-owned allowlist map, falling back to the domain's deterministic default sort and always appending a unique `id` tie-breaker so pagination never drifts.

3. **`ModularSearchSuggestionQuery` (`GET /api/search-suggestions`):**
   - Dispatches to the registered domain adapter (`admissions`, `scheduling`, `monitoring`, `grading`, `printing`, `day_of_release`, `clearance`, `program_candidates`).
   - Enforces fresh `CapabilityAuthorizer` + `ActorScope` (institution, cycle, workspace, office, proctor duty, or assigned program) **before** matching or ranking.
   - Returns up to 8 ranked items (`exact_id` $\rightarrow$ `partial_id` $\rightarrow$ `name_tokens` $\rightarrow$ `context_tokens`) with `matches_truncated`, `matched_fields`, `badges`, and explicit action (`navigate` to detail/focus URL or `filter` table).

### B. Shared Frontend Kit (`system/resources/js/Components/kit/`)

1. **Generalized `SearchSuggestionDropdown.svelte`:**
   - Accepts `domain` (e.g. `'admissions'`, `'printing'`, `'day_of_release'`, `'clearance'`, `'monitoring'`, `'grading'`, `'scheduling'`), `endpoint` (defaulting to `/api/search-suggestions`), `contextParams` (cycle, tab, status, room, session), and renders domain-appropriate badges, primary/secondary labels, and matched-field pills.
2. **New `SortDropdown.svelte` Slot in `FilterToolbar.svelte`:**
   - Renders a compact, accessible Sort control (`ArrowUpDown` icon + select for allowlisted sort options + Asc/Desc direction toggle) right alongside the filter controls in `FilterToolbar.svelte`.
   - Automatically syncs with `ActiveFilterChips.svelte` when a non-default sort is active.

---

## 4. Prioritized Rollout Sequence

1. **Phase 1 — Core Primitives & Kit Upgrade:**
   - Build `TokenizedInnerMatchScope`, `ModularSortScope`, and `ModularSearchSuggestionQuery`.
   - Add `SortDropdown.svelte` to `FilterToolbar.svelte` and generalize `SearchSuggestionDropdown.svelte` + fix the missing input event forwarding in `GradingSession.svelte` and `GradingScoreInput.svelte` + fix the ignored `status` filter in `SeatingArrangementController.php` and CSV export filter forwarding in `Staff/Logs/Index.svelte`.
2. **Phase 2 — Operational Queue Rollout:**
   - Wire `admissions` (`/admissions`), `printing` (`/release` & `PrintBatch`), `day_of_release` (`/consultation` & `/consultation/sessions`), and `clearance` (`/registrar/enrollment-eligibility`).
3. **Phase 3 — Academic & Admin Directory Rollout:**
   - Wire `ProgramHead/ProgramShow.svelte` candidate lists, `Staff/Personnel/Index.svelte`, `Staff/Logs/Index.svelte`, and `/setup` catalogs.

---

## 5. Dual-Scheduling Waitlist / Pool Tab, Pipeline Readiness Categorization & Connected Search Architecture

### A. Structural Gaps Found in Both Scheduling Modules (`/exams/sessions` & `/consultation/sessions`)

1. **Hard 200-Row Pool Truncation & FCFS Inversion on Session Detail Pages:**
   - Both `ExamSessionDetailQuery::forShow()` (`line 107`) and `ConsultationReadyPoolQuery::forSession()` (`line 32`) hard-cap available applicants at `->orderByDesc('id')->limit(200)`. In cohorts $>200$, the earliest accepted/result-ready applicants (who have FCFS priority) are truncated out of the payload and cannot be found by client-side search.
   - `ConsultationSessionShow.svelte` also lacks pagination on both its Assigned and Ready Pool tables.
2. **Sequential $N$-Request HTTP Waterfall on Manual Bulk Assignment:**
   - Both `Examination/Show.svelte` (`assignSelected()`) and `ConsultationSessionShow.svelte` (`assignSelected()`) loop over selected applicant IDs on the client and fire $N$ sequential `router.post(.../assign)` calls one by one, bypassing `AssignmentPlanningMutex` batch semantics.
3. **No Top-Level Waitlist / Pipeline Readiness Visibility:**
   - Staff must click into a specific room session (or open `CohortAutoDistributeModal`, which fails to load candidates if no draft staff-only session currently has open capacity) just to see who is waiting. Neither hub exposes `Not Yet Ready` applicants or their upstream pipeline blockers.
4. **Search Blind Spot for Unassigned & Upstream Applicants:**
   - On `/exams/sessions`, `SessionSearchSuggestionQuery::examineeItems()` inner-joins `exam_assignments` (`status = 'assigned'`), so searching for an applicant on the Waitlist or still at the Registrar returns `"No matching sessions found"`.
   - On `/consultation/sessions`, `SearchSuggestionDropdown` is not mounted at all and `ConsultationSessionListQuery` only searches session code and room name.

---

### B. Top-Level Hub Navigation: `[ Sessions ]` vs `[ Applicant Waitlist / Pool ]`

Both `/exams/sessions` (`Examination/Index.svelte`) and `/consultation/sessions` (`Consultation/ConsultationSessions.svelte`) introduce a top-level segmented tab bar immediately below `PageHeaderBar`:

```text
┌──────────────────────────────────────────────────────────────────────────────────────────┐
│ [ 🗓️ Sessions (12) ]   [ 👥 Applicant Waitlist / Pool (Ready: 48 · Not Ready: 19) ]      │
└──────────────────────────────────────────────────────────────────────────────────────────┘
```

#### Pipeline Readiness Sub-Buckets Inside the Waitlist Tab

1. **Exam Scheduling Waitlist (`/exams/sessions?tab=waitlist`):**
   - **`Ready for Scheduling` (`readiness=ready`):**
     - `ready_first_time`: `status = 'accepted'` with no active `ExamAssignment` $\rightarrow$ Badge: `[Ready · NOA Issued]` (`emerald`).
     - `ready_reschedule`: `status = 'accepted'` with prior cancelled/removed `ExamAssignment` $\rightarrow$ Badge: `[Ready · Reschedule Needed]` (`primary`).
     - Actionable: Checkboxes, server-paginated (`perPage = 25`), searchable, sortable (`FCFS`, `Alphabetical`, `Program`), with bulk **`Assign to Session…`** (`POST /exams/sessions/{session}/bulk-assign`) and **`Auto-Distribute`**.
   - **`Not Yet Ready · Pending Prerequisite` (`readiness=not_ready`):**
     - `pending_registrar_review`: `status = 'pending'` $\rightarrow$ Badge: `[Not Ready · Pending Registrar Review]` (`amber`).
     - `needs_applicant_correction`: `status = 'needs_correction'` $\rightarrow$ Badge: `[Not Ready · Needs Applicant Correction]` (`destructive`).
     - `reconsidered_pending`: Reconsidered application awaiting Registrar re-acceptance $\rightarrow$ Badge: `[Not Ready · Reconsidered (Pending Review)]` (`amber`).

2. **Day of Release Scheduling Waitlist (`/consultation/sessions?tab=waitlist`):**
   - **`Ready for Scheduling` (`readiness=ready`):**
     - `ready_result_prepared`: `status = 'accepted'`, finalized `GradingSession`, `ResultDocument::STATUS_READY`, no active `ConsultationAssignment`, and no terminal advising decision $\rightarrow$ Badge: `[Ready · Result Prepared]` (`emerald`).
     - Actionable: Checkboxes, server-paginated (`perPage = 25`), searchable, sortable (`FCFS`, `Alphabetical`, `Program`), with bulk **`Assign to Session…`** (`POST /consultation/sessions/{session}/bulk-assign`) and **`Auto-Distribute`**.
   - **`Not Yet Ready · Pending Prerequisite` (`readiness=not_ready`):**
     - `awaiting_exam_slot`: Accepted, no active `ExamAssignment` $\rightarrow$ Badge: `[Not Ready · Awaiting Exam Slot]` (`slate`).
     - `exam_scheduled_or_in_progress`: Active `ExamAssignment` in draft/published/in_progress session $\rightarrow$ Badge: `[Not Ready · Exam Scheduled ({code})]` (`amber`).
     - `exam_absent_or_unsubmitted`: Completed session without attendance/submission $\rightarrow$ Badge: `[Not Ready · Exam Absent / No Submission]` (`destructive`).
     - `awaiting_exam_scoring`: Present + submitted, `GradingSession` not finalized $\rightarrow$ Badge: `[Not Ready · Awaiting Exam Score]` (`amber`).
     - `awaiting_result_prep`: `GradingSession` finalized, no ready `ResultDocument` $\rightarrow$ Badge: `[Not Ready · Awaiting Result Sheet Prep]` (`amber`).

---

### C. Connected Dynamic Inner-Match Search Across All 3 Applicant States

When staff type an applicant's name or NOA No. into the search bar on either `/exams/sessions` or `/consultation/sessions`, `ModularSearchSuggestionQuery` executes a single indexed query across `admission_attempts` + `applicant_identities` (`LEFT JOIN` active assignments and stage tables) and surfaces all three states in `SearchSuggestionDropdown.svelte`:

```text
┌──────────────────────────────────────────────────────────────────────────────────────────┐
│ [🔍 juan                                        ✕ ] [Status: All ▾] [⇅ Sort: Date ▾]     │
├───────────────────────────────────────────────────┬──────────────────────────┬───────────┤
│ 👤 Juan Dela Cruz · NOA-2026-0088                 │ [Scheduled · EX-2026-01] │ [RM-101]  │
│    Oct 12, 2026 · 08:00 AM                        │ ↵ Open Session Roster    │           │
├───────────────────────────────────────────────────┼──────────────────────────┼───────────┤
│ 👤 Juana Reyes · NOA-2026-0102                    │ [Waitlist · Ready]       │ [BSIT]    │
│    NOA Issued · Awaiting Exam Slot                │ ↵ Jump to Waitlist & Book│           │
├───────────────────────────────────────────────────┼──────────────────────────┼───────────┤
│ 👤 Juanito Gomez · APP-2026-0149                  │ [Not Ready · Registrar]  │ [BSBA]    │
│    Pending Registrar Review (Submitted Oct 10)    │ ↵ View Pipeline Blocker  │           │
└───────────────────────────────────────────────────┴──────────────────────────┴───────────┘
```

- **Clicking a `Scheduled` examinee:** Navigates to `/exams/sessions/{id}?focus_assignment_id={id}` (or `/consultation/sessions/{id}?focus_assignment_id={id}`) and highlights their roster row.
- **Clicking a `Waitlist · Ready` applicant:** Switches to `?tab=waitlist&readiness=ready&focus_attempt_id={id}`, auto-resolves the exact paginator page containing that applicant, scrolls to `#waitlist-attempt-{id}`, and highlights their row so staff can immediately assign them.
- **Clicking a `Not Ready` applicant:** Switches to `?tab=waitlist&readiness=not_ready&focus_attempt_id={id}`, auto-resolves the page, and highlights their row showing the exact upstream office/stage blocker.

---

## 6. Phased Orchestration Handoff (Context-Separated Subagent Tasks)

### Global Non-Interference Guardrails
- **Do NOT touch active parallel tracks:**
  - OMR files (`system/app/Assessment/Omr/*`, `system/resources/js/Pages/Setup/Omr*`, `system/resources/js/Pages/Assessment/Omr*`)
  - TabPFN / ML inference files (`system/app/AdmissionEngine/*`, `docker/tabfm/*`)
  - Admin Office / Institutional Setup ownership transfer files
- **Subagent Execution Rule:** Subagents edit only their assigned target files and skip running `npm run build`, `pint`, or `php artisan test` mid-flight; the orchestrator runs verification and formatting once at the end of each phase.

---

### PHASE 1: Core Backend & Frontend Primitives (2 Parallel Subagents)

*Objective:* Build the shared SQL matching/sorting primitives, the dual-domain Waitlist query, atomic bulk assignment actions, and the reusable Svelte kit components consumed by all Phase 2 subagents.

#### Subagent 1A: `BackendSearchAndWaitlistCore` (Parallel with 1B)
- **Target Files (Create / Edit):**
  1. `system/app/Support/Search/TokenizedInnerMatchScope.php` *(CREATE)*
  2. `system/app/Support/Search/ModularSortScope.php` *(CREATE)*
  3. `system/app/Scheduling/Queries/SchedulingWaitlistQuery.php` *(CREATE)*
  4. `system/app/Examination/Actions/BulkAssignApplicantsToExamSession.php` *(CREATE)*
  5. `system/app/Consultation/Actions/BulkAssignApplicantsToConsultationSession.php` *(CREATE)*
  6. `system/app/Examination/DTOs/SessionSearchSuggestion.php` *(EDIT)*
  7. `system/app/Http/Requests/Examination/SessionSearchSuggestionRequest.php` *(EDIT)*
  8. `system/app/Examination/Queries/SessionSearchSuggestionQuery.php` *(EDIT)*
- **Contract & Changes:**
  - `TokenizedInnerMatchScope::apply(Builder $query, ?string $rawSearch, array $fieldMatchers)`: Trims, collapses whitespace, splits into unique tokens (max 8), escapes `%`, `_`, `\`, and applies `AND` across tokens with `OR` across `$fieldMatchers` using case-insensitive `LOWER(...) LIKE LOWER(?)`.
  - `ModularSortScope::apply(Builder $query, ?string $sortKey, ?string $direction, array $allowedSorts, string $defaultKey, string $defaultDir = 'desc', string $tieBreakColumn = 'id')`: Applies allowlisted column/expression ordering plus deterministic ID tie-breaking.
  - `SchedulingWaitlistQuery::forDomain('exam'|'consultation', int $institutionId, int $cycleId, array $filters)`: Returns `{ counts: { ready: int, not_ready: int, blockers: array<string,int> }, paginator: LengthAwarePaginator, focus_attempt_id: ?int }`. When `focus_attempt_id` is passed, calculates the exact page number containing that attempt before paginating (`perPage = 25`).
  - `BulkAssignApplicantsToExamSession` & `BulkAssignApplicantsToConsultationSession`: Executes inside `AssignmentPlanningMutex`, locks session and sorted attempt IDs, validates remaining capacity atomically, inserts assignments, increments session version once, and records a single audit event.
  - `SessionSearchSuggestionRequest` & `SessionSearchSuggestionQuery`: Adds `'consultation_scheduling'` to `domain_context` and resolves 3 applicant states (`scheduled` -> session roster focus URL; `waitlist_ready` -> `?tab=waitlist&readiness=ready&focus_attempt_id=X`; `not_ready` -> `?tab=waitlist&readiness=not_ready&focus_attempt_id=X`).
- **Acceptance:** All classes parse cleanly with strict types; `SessionSearchSuggestion::toArray()` remains 100% backward-compatible with `monitoring` and `grading`.

#### Subagent 1B: `FrontendKitSearchSortAndWaitlistComponents` (Parallel with 1A)
- **Target Files (Create / Edit):**
  1. `system/resources/js/Components/kit/SortDropdown.svelte` *(CREATE)*
  2. `system/resources/js/Components/scheduling/WaitlistPoolTab.svelte` *(CREATE)*
  3. `system/resources/js/Components/scheduling/BulkAssignToSessionModal.svelte` *(CREATE)*
  4. `system/resources/js/Components/kit/FilterToolbar.svelte` *(EDIT)*
  5. `system/resources/js/Components/kit/SearchSuggestionDropdown.svelte` *(EDIT)*
- **Contract & Changes:**
  - `SortDropdown.svelte`: Props `{ options = [], sort = '', dir = 'desc', onchange }`. Renders `ArrowUpDown` select for sort key + Asc/Desc direction toggle button.
  - `FilterToolbar.svelte`: Adds optional `sortSlot` snippet / `sortProps` pass-through alongside `filters` while keeping existing props 100% backward-compatible.
  - `SearchSuggestionDropdown.svelte`: Supports `domainContext` in `['monitoring', 'grading', 'scheduling', 'consultation_scheduling']`, validates and renders `waitlist_applicant` (`emerald` badge) and `pipeline_applicant` (`amber` blocker badge), and includes `targetTab` and `readinessBucket` in `onactivate` payload.
  - `WaitlistPoolTab.svelte`: Renders sub-bucket pills (`Ready for Scheduling ({counts.ready})` vs `Not Yet Ready · Pending Prerequisite ({counts.not_ready})`), blocker filter pills, `FilterToolbar` with `SortDropdown`, checkbox selection on `ready` rows, `BulkActionBar` (`Assign Selected to Session…` + `Auto-Distribute`), and `$effect` calling `applySearchFocus('waitlist-attempt-' + focus_attempt_id)`.
  - `BulkAssignToSessionModal.svelte`: Lists open non-terminal sessions with remaining capacity, posts `admission_attempt_ids` to `POST /{domain}/sessions/{id}/bulk-assign`, and triggers toast feedback.
- **Acceptance:** Components compile cleanly under Svelte 5 runes (`$props`, `$state`, `$derived`, `$effect`).

---

### PHASE 2: Parallel Domain Wiring Wave (5 Disjoint Subagents)

*Objective:* Wire the Phase 1 primitives and components into all 8 operational surfaces in parallel with zero file overlap.

#### Subagent 2A: `WireExamSchedulingHubAndShow`
- **Target Files:**
  1. `system/app/Http/Controllers/Examination/ExamSessionController.php`
  2. `system/app/Examination/Queries/ExamSessionListQuery.php`
  3. `system/app/Examination/Queries/ExamSessionDetailQuery.php`
  4. `system/resources/js/Pages/Examination/Index.svelte`
  5. `system/resources/js/Pages/Examination/Show.svelte`
- **Changes:**
  - `ExamSessionController@index`: Passes `tab`, `waitlist` payload (from `SchedulingWaitlistQuery::forDomain('exam', ...)`), and `sort`/`dir` to `Examination/Index`. Adds `bulkAssign()` action.
  - `ExamSessionListQuery`: Uses `TokenizedInnerMatchScope` and `ModularSortScope` (`starts_at`, `code`, `room`, `assigned_count`, `status`).
  - `ExamSessionDetailQuery`: Replaces unscoped `pluck('admission_attempt_id')` and `orderByDesc('id')->limit(200)` with `whereDoesntHave('examAssignments', fn ($q) => $q->active())` ordered by FCFS (`accepted_at ASC, id ASC`).
  - `Examination/Index.svelte`: Adds top-level `[ Sessions ]` / `[ Applicant Waitlist / Pool ]` segmented tabs, mounts `WaitlistPoolTab.svelte`, wires `SortDropdown`, and handles `SearchSuggestionDropdown` deep-link switches to the Waitlist tab.
  - `Examination/Show.svelte`: Replaces sequential $N$-request `assignSelected()` loop with single `POST /exams/sessions/${session.id}/bulk-assign`.

#### Subagent 2B: `WireDayOfReleaseSchedulingAndDashboard`
- **Target Files:**
  1. `system/app/Http/Controllers/Consultation/ConsultationSessionController.php`
  2. `system/app/Consultation/Queries/ConsultationSessionListQuery.php`
  3. `system/app/Consultation/Queries/ConsultationReadyPoolQuery.php`
  4. `system/resources/js/Pages/Consultation/ConsultationSessions.svelte`
  5. `system/resources/js/Pages/Consultation/ConsultationSessionShow.svelte`
  6. `system/resources/js/Pages/Consultation/Dashboard.svelte`
- **Changes:**
  - `ConsultationSessionController`: In `index()`, fences metrics by `institution_id`, passes `tab` and `waitlist` payload (`SchedulingWaitlistQuery::forDomain('consultation', ...)`). In `show()`, validates and passes `focus_assignment_id`. Adds `bulkAssign()` action.
  - `ConsultationSessionListQuery`: Uses `TokenizedInnerMatchScope` (matching session code, room name/code, and assigned examinee name/NOA) + `ModularSortScope` (`scheduled_at`, `code`, `room`, `assigned_count`, `status`).
  - `ConsultationReadyPoolQuery`: Aligns readiness predicates with `CandidatePoolQuery::forConsultation()` (`active()` exam assignment + `['approve', 'modify', 'override']` decision check) and orders by FCFS.
  - `ConsultationSessions.svelte`: Mounts top-level `[ Sessions ]` / `[ Applicant Waitlist / Pool ]` tabs, `WaitlistPoolTab.svelte`, `SearchSuggestionDropdown` (`domainContext="consultation_scheduling"`), and `SortDropdown`.
  - `ConsultationSessionShow.svelte`: Adds 10-row pagination to Assigned and Ready tables, replaces $N$-request loop with `POST /consultation/sessions/${session.id}/bulk-assign`, and applies `applySearchFocus('consultation-assignment-' + focus_assignment_id)`.
  - `Consultation/Dashboard.svelte`: Upgrades applicant lookup to tokenized matching across first/middle/last/NOA/strand/program and unifies queue sort controls.

#### Subagent 2C: `WireAdmissionsAndClearanceSearchSort`
- **Target Files:**
  1. `system/app/Admission/Queries/ListAdmissionAttemptsQuery.php`
  2. `system/app/Http/Controllers/Admission/AdmissionReviewController.php`
  3. `system/resources/js/Pages/Admission/Index.svelte`
  4. `system/app/Registrar/Queries/EnrollmentEligibilityQuery.php`
  5. `system/app/Http/Controllers/Registrar/EnrollmentEligibilityController.php`
  6. `system/resources/js/Pages/Registrar/EnrollmentEligibility.svelte`
- **Changes:**
  - `ListAdmissionAttemptsQuery` & `AdmissionReviewController`: Applies `TokenizedInnerMatchScope` (first/middle/last/suffix, `reference_code`, email, phone, `strand`, `last_school_enrolled`, all 3 program preference codes and program names) and `ModularSortScope` (`created_at`, `name`, `reference_code`, `status`, `preferred_program_code`).
  - `Admission/Index.svelte`: Adds `SortDropdown` to `FilterToolbar` and displays active sort chip in `ActiveFilterChips`.
  - `EnrollmentEligibilityQuery` & `EnrollmentEligibilityController`: Applies `TokenizedInnerMatchScope` (first/middle/last, `reference_code`, email, program code, and `AdmissionClearanceReceipt.receipt_number`), adds `status` filter (`all`, `ready`, `confirmed`, `pending_requirements`), and `ModularSortScope` (`id`, `name`, `reference_code`).
  - `EnrollmentEligibility.svelte`: Upgrades raw search form to `FilterToolbar` + status filter + `SortDropdown`.

#### Subagent 2D: `WirePrintingStudioAndGradingSearchSort`
- **Target Files:**
  1. `system/app/ResultSheet/Queries/ReleaseOverviewQuery.php`
  2. `system/app/Http/Controllers/Release/ReleaseController.php`
  3. `system/app/Http/Controllers/Release/ReleasePrintController.php`
  4. `system/resources/js/Pages/Release/Index.svelte`
  5. `system/resources/js/Pages/Release/PrintBatch.svelte`
  6. `system/app/Assessment/Queries/GradingSessionListQuery.php`
  7. `system/resources/js/Pages/Assessment/Grading.svelte`
  8. `system/resources/js/Pages/Assessment/GradingSession.svelte`
  9. `system/resources/js/Pages/Assessment/GradingScoreInput.svelte`
- **Changes:**
  - `ReleaseOverviewQuery` & `ReleaseController@index`: Adds `TokenizedInnerMatchScope` (session code, room name/code, examinee name/NOA), print status filter (`all`, `unprinted`, `fully_printed`), and `ModularSortScope` (`exam_date`, `session_code`, `unprinted_count`, `prepared_count`).
  - `Release/Index.svelte` & `Release/PrintBatch.svelte`: Mounts `FilterToolbar` + print status filter + `SortDropdown`; removes residual digital/portal delivery badges so `/release` is strictly a physical Printing Studio.
  - `GradingSessionListQuery` & `Grading.svelte`: Shares `TokenizedInnerMatchScope` + `ModularSortScope` (`opened_at`, `starts_at`, `code`, `status`).
  - `GradingSession.svelte` & `GradingScoreInput.svelte`: Wires missing `oninput`, `onfocus`, and `onkeydown` handlers on the search `<Input>` to `suggestionDropdown`.

#### Subagent 2E: `WireProgramHeadPersonnelAuditAndSetupFixes`
- **Target Files:**
  1. `system/app/ProgramHead/Queries/ProgramHeadCandidateListsQuery.php`
  2. `system/resources/js/Pages/ProgramHead/ProgramShow.svelte`
  3. `system/app/Http/Controllers/Staff/PersonnelController.php`
  4. `system/resources/js/Pages/Staff/Personnel/Index.svelte`
  5. `system/app/Foundation/Projections/AuditLogProjection.php`
  6. `system/resources/js/Pages/Staff/Logs/Index.svelte`
  7. `system/app/Http/Controllers/Setup/SeatingArrangementController.php`
  8. `system/app/Http/Controllers/Setup/RoomController.php`
  9. `system/resources/js/Pages/Setup/Rooms.svelte`
- **Changes:**
  - `ProgramHeadCandidateListsQuery` & `ProgramShow.svelte`: Adds `FilterToolbar` + tokenized search (name, NOA, strand, school, follow-up reason) + `SortDropdown` (`name`, `reference_code`, `opened_at`).
  - `PersonnelController` & `Staff/Personnel/Index.svelte`: Upgrades to `FilterToolbar` + `TokenizedInnerMatchScope` (name, email, office, role) + `status` filter (`active`/`inactive`) + `ModularSortScope` (`name`, `email`, `role`, `created_at`).
  - `AuditLogProjection` & `Staff/Logs/Index.svelte`: Applies `TokenizedInnerMatchScope` + `ModularSortScope` (`created_at`, `event_type`, `actor`) and fixes `"Export Filtered CSV"` button so it appends `?event=...&date_from=...&date_to=...&search=...`.
  - `SeatingArrangementController@index`: Fixes bug where `status` (`active`/`inactive`) filter from `Setup/SeatingArrangements/Index.svelte` was ignored on the backend.
  - `RoomController@index` & `Setup/Rooms.svelte`: Adopts `FilterToolbar` + `TokenizedInnerMatchScope` + `ModularSortScope` (`code`, `name`, `capacity`).

---

### PHASE 3: Route Registration & Verification Gate (1 Integration Subagent + Orchestrator Gate)

#### Subagent 3A: `RegisterBulkAssignRoutesAndFeatureTests`
- **Target Files:**
  1. `system/routes/web.php`
  2. `system/tests/Feature/Examination/SchedulingWaitlistAndSearchTest.php` *(CREATE)*
  3. `system/tests/Feature/Consultation/ConsultationWaitlistAndSearchTest.php` *(CREATE)*
- **Changes:**
  - Registers `POST /exams/sessions/{session}/bulk-assign` (`exams.sessions.bulk-assign`, middleware `capability:guidance.exam.schedule`) and `POST /consultation/sessions/{session}/bulk-assign` (`consultation.sessions.bulk-assign`, middleware `capability:guidance.consultation.plan`) in `system/routes/web.php`.
  - Writes feature tests asserting:
    1. `SchedulingWaitlistQuery` accurately segregates `Ready for Scheduling` vs `Not Yet Ready` (with exact upstream blocker codes) for both Exam and Day of Release scheduling under `(institution_id, academic_cycle_id, workspace)` fences.
    2. `POST .../bulk-assign` atomically assigns multiple selected waitlist applicants and rejects over-capacity requests without partial assignment.
    3. `GET /exams/search-suggestions` with `domain_context=scheduling` and `domain_context=consultation_scheduling` returns `scheduled`, `waitlist_ready`, and `not_ready` matches with deep-link focus destinations.
    4. `TokenizedInnerMatchScope` and `ModularSortScope` filter and sort multi-word cross-column queries (`"Celia STEM"`, `"Juan BSIT"`).

#### Orchestrator Final Verification Gate
1. `docker compose exec app php artisan test --compact tests/Feature/Examination/SchedulingWaitlistAndSearchTest.php tests/Feature/Consultation/ConsultationWaitlistAndSearchTest.php`
2. `npm run build` (in `system/`)
3. `docker compose exec app vendor/bin/pint --dirty` (in `system/`)
