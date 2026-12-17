# Instant Search Suggestion Dropdown & Examinee Lookup: Architectural Specification

**Status**: APPROVED ARCHITECTURAL SPECIFICATION & REVIEWER-VERIFIED BLUEPRINT  
**Date**: October 7, 2026  
**Context**: NEXIAM Greenfield Application (`system/`)  
**Authority**: Founder Intent ➔ Greenfield Reference Contracts ➔ Reviewer Formalization  

---

## 1. Intent, Scope & Authority Boundary

Staff searching within session-oriented operational hubs (Monitoring and Grading) require instant suggestions for inner values:
1. **Applicant Full Name** (partial case-insensitive tokens, e.g. `"ce"` ➔ `"Celia Santos"`, `"ce santos"` ➔ `"Celia Santos"`).
2. **Applicant Reference Number** (e.g. `"2026-0042"` ➔ `APP-2026-0042`).
3. **Session / Room Codes** (e.g. `"Lab 1"` ➔ `Science Lab 1 · EXAM-S01`).

Instead of an abrupt auto-match that silently filters the list or jumps without confirmation, typing opens a sleek, accessible **Combobox Suggestion Menu** anchored directly below the search input:
- Shows applicant identity, applicant reference code, and parent session context (room, time, code).
- Clicking or pressing `Enter` on a suggestion navigates directly to that session's roster, scrolls into view once, and applies a non-disruptive focus highlight ring to the target examinee row.
- Fallback action at the bottom allows pressing `Enter` to commit a standard free-text session filter.

### Operational Invariants
- Minimum **2 characters** to trigger suggestions.
- **250ms debounce** to prevent query spamming.
- Suggestions capped at **max 8 items**, with an honest `matches_truncated` indicator if a 9th match exists.
- Separate draft search query from committed filter query: typing requests suggestions only, leaving visible session results stable until an explicit fallback or selection occurs.
- Single owning OpenSpec proposed slug: `instant-session-search-suggestions`.

---

## 2. API Endpoint Contract

* **Route**: `GET /exams/search-suggestions`
* **Route Name**: `exams.search-suggestions`
* **Middleware**: `['web', 'auth', 'active.session', 'practice.workspace']`
* **Rate Limit**: 60 requests / minute per authenticated principal.

### Query Parameters
| Parameter | Type | Required | Description |
|---|---|---|---|
| `q` | `string` | **Yes** | Trimmed, normalized query string (2–100 Unicode chars). Rejects empty/short input with `422`. |
| `academic_cycle_id` | `int` | **Yes** | Positive integer identifying the operator's authorized cycle. |
| `domain_context` | `string` | **Yes** | Closed enum: `'monitoring'` or `'grading'`. |
| `tab` | `string` | No | Optional monitoring filter (`'active'` or `'history'`). |
| `date` | `string` | No | Optional monitoring filter (`YYYY-MM-DD`). |
| `room_id` | `int` | No | Optional monitoring filter. |

### Response Schema (`application/json`)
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
    },
    {
      "key": "monitoring-session-16",
      "kind": "session",
      "assignment_id": null,
      "attempt_id": null,
      "reference_code": null,
      "name": null,
      "exam_session_id": 16,
      "session_code": "EXAM-2026-S03",
      "session_status": "published",
      "room_label": "Chemistry Lecture Hall",
      "starts_at": "2026-10-09T13:30:00+08:00",
      "ends_at": "2026-10-09T15:30:00+08:00",
      "grading_session_id": null,
      "matched_fields": ["room_name"],
      "destination": {
        "url": "/exams/sessions/16/monitoring",
        "focus_kind": null,
        "focus_id": null
      }
    }
  ]
}
```

---

## 3. Query Structure & Authorization Fence

### Set-Based Resolution Without N+1
1. **Parent Relation `S`**:
   `ExamSession` constrained by `academic_cycle_id`, `institution_id`, `practice_workspace`, and actor authorization (Proctor duty or guidance capability).
2. **Examinee Candidate Branch**:
   Query active `ExamAssignment` where `EXISTS (S)`:
   - For Monitoring: Active assignment status.
   - For Grading: `GradingRoster` eligibility (`assignment.active` AND present attendance AND recorded submission) within an existing grading session.
   - Eager-load minimal identity columns: `admissionAttempt:id,reference_code,applicant_identity_id`, `identity:id,first_name,middle_name,last_name,suffix`, `examSession:id,code,status,room_id,starts_at,ends_at`.
3. **Session Candidate Branch**:
   Query authorized parents `S` matching session code or room name/code.
4. **Ranking & Bounding**:
   Rank exact reference match first ➔ partial reference match ➔ name match ➔ session/room code match.
   Fetch top 9 candidates, evaluate `matches_truncated = (count > 8)`, and project exactly 8 items into response.

---

## 4. Component Architecture (`SearchSuggestionDropdown.svelte`)

### Location: `system/resources/js/Components/kit/SearchSuggestionDropdown.svelte`
Integrates directly into `FilterToolbar.svelte`'s search region via the `searchSuggestions` snippet.

### WAI-ARIA Combobox 1.2 Specification
- **Input attributes**:
  - `role="combobox"`
  - `aria-autocomplete="list"`
  - `aria-expanded={isOpen}`
  - `aria-controls={listboxId}`
  - `aria-activedescendant={activeOptionId}`
- **Listbox attributes**:
  - `role="listbox"`
  - `id={listboxId}`
  - Each item: `role="option"`, `id={optionId}`, `aria-selected={isSelected}`.

### Keyboard Navigation Contract
| Key | Action |
|---|---|
| `ArrowDown` | Opens dropdown (if closed); moves active selection to next option; scrolls option into view. |
| `ArrowUp` | Moves active selection to previous option; wraps or clamps at boundary. |
| `Enter` (on suggestion) | Invokes `onselect(item)`: navigates to `item.destination.url` via `router.visit(..., { preserveState: false, preserveScroll: false })`. |
| `Enter` (no active suggestion) | Invokes `onfilter(q)`: commits standard session filter query to current page. |
| `Escape` | Closes dropdown without clearing search input text. |
| `Tab` | Closes dropdown and advances focus to next DOM element. |

### Visual Layout & States
- **Glass Container**: `bg-card/95 backdrop-blur-md border border-border rounded-xl shadow-2xl p-1.5 max-h-80 overflow-y-auto`.
- **Examinee Row**:
  - Top line: `👤 {item.name}` in bold with matched tokens highlighted + font-mono `({item.reference_code})`.
  - Subline: `📍 {item.room_label} · {item.session_code} · {formatHumanSchedule(item.starts_at)}`.
- **Session Row**:
  - Top line: `🏛️ {item.room_label}` + font-mono `({item.session_code})`.
  - Subline: Status badge + schedule.
- **Fallback Row (Bottom)**:
  - `⏎ Press Enter to filter sessions matching "{q}"` (safe escaped text).
- **Loading State**: 3-row subtle pulsing skeleton + polite screen-reader status (`Searching...`).
- **Empty State**: `"No matching examinees or sessions found."` with the fallback row still accessible.

---

## 5. Destination Focus & Highlight Contract

### Query Parameter Binding
- **Monitoring**: `/exams/sessions/{id}/monitoring?focus_assignment_id={assignment_id}`
- **Grading**: `/grading/sessions/{id}?focus_attempt_id={attempt_id}`

### Scroll and Visual Pulse
- Destination controller validates `focus_id` belongs to authorized active session roster.
- `search-focus.ts` helper executes once on destination mount:
  - Switches to Roster tab if spatial/desk view is active.
  - Awaits Svelte `tick()`.
  - Queries `document.getElementById('monitoring-assignment-' + focus_id)` or `document.getElementById('grading-attempt-' + focus_id)`.
  - Calls `element.scrollIntoView({ block: 'center', inline: 'nearest', behavior: prefersReducedMotion ? 'auto' : 'smooth' })`.
  - Adds CSS class `.search-focus-highlight`:
    - Gentle 1.2s primary-tinted outline pulse (`ring-2 ring-primary bg-primary/10 transition-all`).
    - Respects `prefers-reduced-motion: reduce` by showing static border without animation pulse.
  - Temporary `tabindex="-1"` set to move keyboard focus safely to the row.

---

## 6. Execution Roadmap & Verification Plan

```
Phase 0: OpenSpec Package Registration
└── Create openspec/changes/instant-session-search-suggestions/

Phase 1: Backend Endpoint & Query
├── Create app/Http/Requests/Examination/SessionSearchSuggestionRequest.php
├── Create app/Examination/Queries/SessionSearchSuggestionQuery.php
├── Create app/Examination/Queries/SessionSearchSuggestion.php (DTO)
├── Create app/Http/Controllers/Examination/SessionSearchSuggestionController.php
└── Register GET /exams/search-suggestions in routes/web.php

Phase 2: Frontend Autocomplete Component
├── Create system/resources/js/Components/kit/SearchSuggestionDropdown.svelte
├── Update FilterToolbar.svelte to support combobox bindings
└── Wire into Examination/MonitoringIndex.svelte and Assessment/Grading.svelte

Phase 3: Destination Focus Helper
├── Create system/resources/js/lib/search-focus.ts
├── Refine Monitoring.svelte with search-focus helper
└── Refine GradingSession.svelte with search-focus helper

Phase 4: Automated Verification
├── Pest Feature Tests: SessionSearchSuggestionTest.php
├── Vitest Component Tests: search-suggestion-dropdown.test.ts
├── Playwright E2E: Search typing ➔ dropdown ➔ click ➔ row highlight
└── Lint & build verification (vendor/bin/pint & npm run build)
```

## 7. Memory-Safe Verification

Use the [master plan's common memory-safe procedure](master-architecture-blueprint-and-search-dropdown-handoff.md#7-memory-safe-verification) for readiness, timeout handling, formatting/lint scope, build, and browser-smoke rules. The current implementation status and starting state are in the [owning search HANDOFF](../../openspec/changes/instant-session-search-suggestions/HANDOFF.md); the [package scripts](../../system/package.json) and [Compose runtime](../../system/compose.yaml) are the command sources. This specification is an approved target contract, not a feature-completion report.

For subsequent work, one integration owner runs the checks after changes land, in order and from `system/`; workers do not run gates concurrently. First inspect `free -h` and confirm your own heavy jobs are finished. Then run:

1. The four existing focused frontend suites, serially with one worker:
   ```sh
   npm test -- --maxWorkers=1 tests/frontend/search-suggestion-dropdown.test.ts tests/frontend/monitoring-search-page.test.ts tests/frontend/session-search-page.test.ts tests/frontend/search-focus.test.ts
   ```
2. The affected endpoint suite through the Compose app without allocating a TTY:
   ```sh
   docker compose exec -T app php artisan test --compact tests/Feature/Examination/SessionSearchSuggestionTest.php
   ```
3. Format/lint only changed code in changed languages, following the linked common procedure. Do not run code checks for a documentation-only change.
4. Once test integration and preceding checks are complete, run `npm run build` exactly once.
5. Do one manual smoke in one browser tab against the existing Compose monitoring page (`http://localhost:18000/exams/monitoring`), using the login/data instructions in the owning HANDOFF; close the tab afterward. Do not reset/reseed the shared database or treat a smoke/build as deployment evidence.

The HANDOFF records, as prior evidence rather than fresh checks for this documentation update, four frontend files / 39 tests, endpoint 3 tests / 29 assertions, and an isolated production build completed in 6m 1s. It remains provisional: scoped lint is recorded failing on page-style diagnostics and the project TypeScript parser; `Assessment/Grading.svelte` still lacks the dropdown, and scheduling-context coverage lacks its separate approved contract. The only current search test targets are the existing suites named above. Other proposed next-feature tests are templates until actually created and run; do not claim them as passing or use this procedure as a full-feature completion claim.
