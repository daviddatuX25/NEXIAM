# NEXIAM — Unified Master Handoff & Architecture Blueprint

**Status:** Evidence-backed architecture consolidation and prospective implementation contract.  
**Date:** October 7, 2026  
**Context:** NEXIAM Greenfield Application (`system/`)  
**Authority:** Founder Decisions ➔ Master Roadmap ➔ Greenfield Reference Contracts ➔ Reviewer Formalization  

---

## 1. Executive Summary & System Invariants

NEXIAM retains its modular Laravel Action/Query architecture with server-authorized Inertia/Svelte projections. The application environment runs PHP 8.4, Laravel 13.24.0, Inertia Laravel 3.2.1, Inertia Svelte 3.6.1, PostgreSQL, and Pest 5.0.3 within Docker Compose (`system/compose.yaml`).

The unified architectural direction delivers:
1. **Compact, Progressive Operational Surfaces**: Two-tier `OperationalCard` progressive disclosure (Glance vs Revealed) and standard glass data tables.
2. **Card/Table Selection Parity**: Shared aggregate selection control (`Select visible` / `Deselect visible` / `Clear all`) across both table and card views.
3. **Centralized Program Hub & Quota Governance**: Scoped `Department ➔ Program Hub` at `/setup/programs/{id}/hub` with 5 lazy-loaded tabs. Guidance Counselor holds operational write authority (`program.quota.manage`); Program Heads have read-only capacity views and discussion-based adjustment requests.
4. **Canonical Policy Publication & Intake Consent**: Merged `Foundation\PrivacyPolicy` into canonical `Communications\PublicPolicy` (`kind: 'privacy'`) with atomic intake consent designation.
5. **Standardized Communications Management**: `Communications/Index.svelte` and `Policies/Index.svelte` aligned to canonical layout (`PageHeaderBar` + `HeaderActions`, `FilterToolbar`, `SwitchableListView`, `ActionDropdown`, `SimplePagination`).
6. **Instant Search Suggestion Dropdown**: Autocomplete combobox (`SearchSuggestionDropdown.svelte` + `GET /exams/search-suggestions`) resolving examinee names and reference numbers to parent sessions, with one-shot scroll and outline highlight.

### Binding Invariants
- **Authority Order**: Founder decisions ➔ Master Roadmap ➔ GF Contracts ➔ Active OpenSpec ➔ Tests ➔ Legacy Evidence.
- **Single Authorization Authority**: GF-21 `CapabilityAuthorizer` is the decision authority. Spatie roles are helper grants only; no bare role checks decide access.
- **Cohort vs Individual Journeys**: Scheduling ➔ Monitoring ➔ Scoring ➔ Release is a cohort batch workflow. Consultation is strictly individual 1-on-1 counseling.
- **Examinee Scope Guard**: Searches only match within the operator's active academic cycle, institution, and duty scope. Credentials, birthdates, contact info, and raw scores are never exposed in search suggestions.

---

## 2. Delivered & Verified Architecture Slices (What Exists Now)

### 2.1 OperationalCard Progressive Disclosure
- `system/resources/js/Components/kit/OperationalCard.svelte` provides Glance Tier (title, subtitle, status, summary, actions) and Revealed Tier (`details` slot toggled via `[Details ▾]` button).
- **Svelte 5 Bug Fix**: Prop declared as `expanded = $bindable()` without a fallback value, with `const isExpanded = $derived(Boolean(expanded))`. This completely eliminates Svelte 5's runtime `props_invalid_value` error (`Cannot do bind:expanded={undefined} when expanded has a fallback value`).
- Integrated into `Examination/Index.svelte`, `Examination/MonitoringIndex.svelte`, `Release/Index.svelte`, `Communications/Index.svelte`, and `Communications/Policies/Index.svelte`.

### 2.2 Glass Data Tables & 5-Column Release Table
- Standard translucent glass containers (`rounded-xl border border-border/80 bg-card/60 backdrop-blur-md shadow-xs`) applied across all catalog tables (`Setup/Aptitude.svelte`, `Setup/Grades.svelte`, `Setup/Programs.svelte`, `Setup/Privacy.svelte`, `Setup/Rooms/Index.svelte`).
- `Release/Index.svelte` consolidated from 9 columns to 5 clean columns: `Session & Room`, `Grading Status`, `Candidates` (monospaced right-aligned tabular numbers), `Document Progress` (`Prep`, `Print`, `Deliv`), and `Action` (Batch print button).

### 2.3 Homepage Tactile Policy Bulletin
- `Components/public/PolicyBulletinCard.svelte` upgraded to a warm paper substrate (`bg-[#FDFBF7] dark:bg-card/90`) with layered elevation shadows and an authentic 3D metallic pushpin with cast shadow, replacing the flat green dot.

### 2.4 Responsive Apply Privacy Reader
- `Admission/Apply.svelte` enhanced with a mobile-responsive bottom sheet viewer (`< sm`) with full 44px touch targets for "Close & Return" and "Accept & Apply".

### 2.5 Selection Parity Components
- Created `AggregateSelectionControl.svelte` with `visibleCount`, `visibleSelectedCount`, `totalSelectedCount`, and callbacks `onSelectVisible`, `onDeselectVisible`, `onClearAll`.
- Added `controls` snippet to `SwitchableListView.svelte` toolbar row beside `ViewModeToggle`.

### 2.6 Quota Authority Cutover
- `CapabilityCatalog.php`: Removed `PROGRAM_QUOTA_MANAGE` from `program_head` role helper array while preserving `PROGRAM_QUOTA_READ`.
- `UpsertProgramQuota.php`: Strictly enforces `PROGRAM_QUOTA_MANAGE` check and removed the Program Head write branch.
- `StoreProgramQuotaRequest.php`: Uses `CapabilityAuthorizer::allows($user, CapabilityCatalog::PROGRAM_QUOTA_MANAGE)`.
- `ProgramQuotaTest.php`: Verified 5/5 tests pass (Program Head write denied with 403; Guidance Counselor write permitted with 302; Program Head read-only view verified).

### 2.7 Centralized Program Hub
- Route `GET /setup/programs/{program}/hub` registered as `setup.programs.hub`.
- `ProgramHubController.php` and `Setup/Programs/Hub.svelte` built with 5 tabs: Overview, Quota Governance, Announcements, Policies, and Benchmarks/TabFM.
- Linked from `Departments.svelte` and `Programs.svelte`.

### 2.8 Canonical Privacy Policy Merger
- Database migration `2026_10_07_120000_add_kind_and_intake_designation_to_public_policies_table` added `kind` (default `'policy'`) and `is_designated_intake` (boolean) to `public_policies`.
- `PublicPolicy.php` includes `designatedIntake()` and `contentRevision()` returning SHA-256(title + NUL + content).
- `CurrentIntakeQuery.php` and `SubmitAdmissionAttempt.php` verify designated canonical privacy policies.
- `/policies/privacy` and `AnnouncementQuery.php` project canonical designated policy.

### 2.9 Communications Layout Standardization
- `Communications/Index.svelte` and `Communications/Policies/Index.svelte` unified using `PageHeaderBar` with `HeaderActions`, `FilterToolbar`, `SwitchableListView` (Table and `OperationalCard`), `ActionDropdown`, and single `SimplePagination`.

---

## 3. Blueprint: Instant Search Suggestion Dropdown & Deep Lookup

### 3.1 Overview & Interaction Contract
- Typing 2+ characters in the search toolbar opens an accessible autocomplete combobox dropdown anchored beneath the input.
- Displays matches for:
  1. Exact / Partial Applicant Reference Number (`#APP-2026-0042`)
  2. Applicant Full Name (case-insensitive multi-token matching, e.g. `"ce santos"` ➔ `"Celia Santos"`)
  3. Session / Room Code (e.g. `"Lab 1"` ➔ `Science Lab 1 · EXAM-S01`)
- Bounded to maximum **8 items**, debounced by **250ms**, with an honest `matches_truncated` indicator if a 9th match exists.
- Separate `draftSearch` from committed filter: typing requests suggestions only, leaving visible sessions stable until explicit selection or Enter fallback.

### 3.2 API Endpoint Contract
- **Route**: `GET /exams/search-suggestions` (name: `exams.search-suggestions`)
- **Middleware**: `['web', 'auth', 'active.session', 'practice.workspace']`
- **Rate Limit**: 60 requests/minute per principal.
- **Parameters**:
  - `q` (string, 2–100 chars, required)
  - `academic_cycle_id` (int, required)
  - `domain_context` (`'monitoring'` | `'grading'`, required)
  - `tab` (`'active'` | `'history'`, optional)
  - `date`, `room_id` (optional)
- **Response Schema**:
  ```json
  {
    "q": "ce",
    "academic_cycle_id": 1,
    "domain_context": "monitoring",
    "matches_truncated": false,
    "items": [
      {
        "key": "monitoring-examinee-42",
        "kind": "examinee",
        "assignment_id": 42,
        "attempt_id": 108,
        "reference_code": "APP-2026-0042",
        "name": "Celia Santos",
        "exam_session_id": 14,
        "session_code": "EXAM-2026-S01",
        "session_status": "in_progress",
        "room_label": "Science Lab 1",
        "starts_at": "2026-10-08T08:00:00+08:00",
        "ends_at": "2026-10-08T10:00:00+08:00",
        "grading_session_id": 5,
        "matched_fields": ["applicant_name"],
        "destination": {
          "url": "/exams/sessions/14/monitoring?focus_assignment_id=42",
          "focus_kind": "assignment",
          "focus_id": 42
        }
      }
    ]
  }
  ```

### 3.3 Set-Based Query Resolution (Zero N+1)
- Query authorized parent sessions `S` matching institution, cycle, workspace, and proctor duty/capability.
- Match examinee candidates via `EXISTS (S)` across active `ExamAssignment` ➔ `AdmissionAttempt` ➔ `ApplicantIdentity`.
- For Grading: add `GradingRoster` eligibility (`assignment.active` AND present attendance AND recorded submission).
- Rank: exact reference ➔ partial reference ➔ name tokens ➔ session/room.
- Eager load minimal columns and project top 8 items.

### 3.4 WAI-ARIA Combobox 1.2 Component (`SearchSuggestionDropdown.svelte`)
- `<input role="combobox" aria-autocomplete="list" aria-expanded={isOpen} aria-controls={listboxId} aria-activedescendant={activeOptionId}>`
- Listbox popup: `role="listbox"`, each item `role="option"`, `aria-selected`.
- Keyboard navigation:
  - `ArrowDown` / `ArrowUp`: moves active option; scrolls option into view.
  - `Enter` (on active item): navigates via `router.visit(item.destination.url, { preserveState: false, preserveScroll: false })`.
  - `Enter` (no active item): commits free-text filter `onfilter(q)`.
  - `Escape`: closes dropdown without clearing input text.
  - `Tab`: closes dropdown and advances DOM focus.
- Fallback row at bottom: `⏎ Press Enter to filter sessions matching "{q}"`.

### 3.5 Destination Focus & Highlighting
- Monitoring: `/exams/sessions/{id}/monitoring?focus_assignment_id={id}`
- Grading: `/grading/sessions/{id}?focus_attempt_id={id}`
- `search-focus.ts` helper on destination mount:
  - Revalidates target ID in authorized roster.
  - Switches to Roster tab if needed; awaits `tick()`.
  - Calls `scrollIntoView({ block: 'center', inline: 'nearest', behavior: prefersReducedMotion ? 'auto' : 'smooth' })`.
  - Flashes a 1.2s outline pulse (`ring-2 ring-primary bg-primary/10 transition-all`). Static outline under `prefers-reduced-motion: reduce`.
  - Applies temporary `tabindex="-1"` with `preventScroll: true` to move keyboard focus safely.

---

## 4. Industry Benchmark & Standards Alignment

| Pattern | Industry Precedent | NEXIAM Alignment |
|---|---|---|
| **Combobox Autocomplete** | W3C WAI-ARIA APG 1.2, Algolia, Baymard | Exact match: input-retained DOM focus, `aria-activedescendant`, 250ms debounce, 2-character threshold. |
| **Parent Attribution in Search** | Linear CMDK, Salesforce Master-Detail Lookup | Exact match: displays examinee name + assigned room, schedule, and session code. |
| **Row Scroll & Focus Highlight** | GitHub comment/line pulse, Linear, Stripe | Exact match: one-shot `scrollIntoView`, 1.2s outline pulse, reduced-motion safe. |
| **Set-Based Database Resolution** | PostgreSQL `EXISTS`, Eloquent Subqueries | Exact match: zero N+1 queries, zero duplicate parent rows, max 8 bounded results. |
| **Two-Tier Quota Governance** | Ellucian Banner, Workday Student, PeopleSoft | Exact match: Guidance Counselor holds write authority; Program Head holds read-only capacity & adjustment request thread. |

---

## 5. Developer Handoff Reference

### 5.1 Seed Logins (Development & Testing)
* **Guidance Counselor**: `guidance.counselor@nexiam.test` / `password`
* **Program Head**: `program.head.bsn@nexiam.test` / `password`
* **Registrar Admin**: `registrar.admin@nexiam.test` / `password`
* **Registrar Clerk**: `registrar.clerk@nexiam.test` / `password`
* **Applicant Portal**: Access Key `PORT-DEFL` (Birthdate: `2003-09-25`)

### 5.2 Key URLs
* Homepage: `/`
* Apply Flow: `/apply`
* Public Policies: `/policies` and `/policies/privacy`
* Exam Scheduling: `/exams/sessions`
* Exam Monitoring: `/exams/monitoring`
* Scoring / Grading: `/grading`
* Results Release: `/release`
* Program Hub: `/setup/programs/{id}/hub`
* Announcements Management: `/communications`
* Policies Management: `/communications/policies`

### 5.3 Verification Commands
```bash
# Style formatting
docker compose -f system/compose.yaml exec app vendor/bin/pint --dirty --format agent

# Test suites
docker compose -f system/compose.yaml exec app php artisan test --compact tests/Feature/Setup/ProgramQuotaTest.php
docker compose -f system/compose.yaml exec app php artisan test --compact tests/Feature/Admission/PublicIntakeAuthorityTest.php
docker compose -f system/compose.yaml exec app php artisan test --compact tests/Feature/Communications/PublicPoliciesTest.php

# Frontend production compilation
cd system && npm run build
```

---

## 6. Next Execution Roadmap

```
Phase A: OpenSpec Package Registration
└── Register openspec/changes/instant-session-search-suggestions/

Phase B: Backend Suggestion Endpoint
├── Create app/Http/Requests/Examination/SessionSearchSuggestionRequest.php
├── Create app/Examination/Queries/SessionSearchSuggestionQuery.php
├── Create app/Examination/Queries/SessionSearchSuggestion.php (DTO)
├── Create app/Http/Controllers/Examination/SessionSearchSuggestionController.php
└── Register GET /exams/search-suggestions in routes/web.php

Phase C: Frontend Combobox Component
├── Build resources/js/Components/kit/SearchSuggestionDropdown.svelte
├── Update FilterToolbar.svelte with combobox ARIA attributes
└── Wire into Examination/MonitoringIndex.svelte and Assessment/Grading.svelte

Phase D: Destination Focus Helper
├── Build resources/js/lib/search-focus.ts
├── Wire focus_assignment_id scroll & pulse in Monitoring.svelte
└── Wire focus_attempt_id scroll & pulse in GradingSession.svelte

Phase E: Verification & Delivery
├── Pest Feature Tests: SessionSearchSuggestionTest.php
├── Vitest Component Tests: search-suggestion-dropdown.test.ts
├── Playwright E2E: Keyboard navigation & row highlight journey
└── Final Pint & npm run build verification
```

## 7. Memory-Safe Verification

This is the common verification procedure for subsequent search work. The architecture and delivered-feature summaries above, including §5.3's general examples, are historical snapshots—not current search completion evidence. The [owning search HANDOFF](../../openspec/changes/instant-session-search-suggestions/HANDOFF.md) is authoritative for current behavior, demo state, verification results, and open gaps; its status remains provisional.

**Ownership and readiness:** one integration owner coordinates the gates after changes land; workers do not run them in parallel. From `system/`, check `free -h` and confirm your own previously launched heavy jobs have finished. If memory is tight or an owned job is still running, wait. Run only one heavy gate at a time across workers. Never kill shared/user processes, stop shared Compose services, or reset/reseed the shared database. Commands below follow [`system/package.json`](../../system/package.json) and the app service in [`system/compose.yaml`](../../system/compose.yaml).

Run sequentially from `system/`:

1. Run the existing focused frontend search suites with one Vitest worker:
   ```sh
   npm test -- --maxWorkers=1 tests/frontend/search-suggestion-dropdown.test.ts tests/frontend/monitoring-search-page.test.ts tests/frontend/session-search-page.test.ts tests/frontend/search-focus.test.ts
   ```
2. Run the affected Compose backend endpoint suite with non-TTY execution:
   ```sh
   docker compose exec -T app php artisan test --compact tests/Feature/Examination/SessionSearchSuggestionTest.php
   ```
3. Format and lint only changed code files, and only for languages changed. For PHP, use `docker compose exec -T app vendor/bin/pint --format agent` with the exact changed PHP paths; for frontend JS/TS/Svelte, use `npx prettier --write` and then `npx eslint <changed-frontend-paths> --max-warnings=0`. A documentation-only change needs no code formatter or lint.
4. After all edits are integrated and the preceding gates finish, run the production build once:
   ```sh
   npm run build
   ```
5. Do one browser smoke in one tab against the existing Compose app, using the starting state and login in the owning HANDOFF. For the current monitoring path, open `http://localhost:18000/exams/monitoring`, exercise only the implemented/in-scope search flow, and close the tab when done. Do not reset or reseed the database; a browser smoke or successful build is not deployment evidence.

If a gate times out, record its exact command and result, stop launching gates, inspect `free -h` and the status of jobs you own, then diagnose before deciding whether one retry at the normal settings is justified. Do not repeatedly rerun with larger timeouts; never clean up or terminate shared jobs to make room.

**Evidence boundary:** the owning HANDOFF's verification record reports four frontend files / 39 tests, the endpoint suite 3 tests / 29 assertions, and an isolated production build completed in 6m 1s. Those are prior reported results, not fresh checks for this documentation change. An earlier full build reached peak RSS 2,674,412 KiB (about 2.55 GiB); overlapping heavy checks timed out while 4 GiB of swap was full. This observation does not prove tests alone caused the pressure. Scoped lint remains recorded as failing on page-style diagnostics and the project TypeScript parser; do not claim a clean full-lint gate. Grading-hub dropdown integration is absent and scheduling-context coverage still lacks its approved contract. The existing suites listed above are the current search targets; proposed tests for other next-feature work are templates until created and run, not passing coverage or feature completion.
