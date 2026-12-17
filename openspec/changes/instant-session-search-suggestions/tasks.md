# Tasks: Instant Session Search Suggestions & Deep Lookup

## 1. Existing backend suggestion contract

- [x] 1.1 Existing `SessionSearchSuggestionRequest.php` validates `q`, `academic_cycle_id`, and `domain_context`.
- [x] 1.2 Existing `SessionSearchSuggestion.php` DTO represents examinee and session projections.
- [x] 1.3 Existing `SessionSearchSuggestionQuery.php` resolves bounded set-based candidates under the current authorization contract.
- [x] 1.4 Existing `SessionSearchSuggestionController.php` and `GET /exams/search-suggestions` route are present.

## 2. Consumer integration and explicit action recovery

- [x] 2.1 The existing `SearchSuggestionDropdown.svelte` and focusable suggestion UI are present; this records source presence, not acceptance of the revised interaction contract.
- [x] 2.2 Current source mounts the dropdown in two Examination index pages; this does not establish scheduling parity or full interaction acceptance.
- [ ] 2.3 Add the dropdown and page-owned draft/committed/pending/revision state to `Assessment/Grading.svelte`; the former checked claim of grading integration is incorrect.
- [x] 2.4 Implement one explicit page action dispatcher for examinee navigation and current-hub `session_code`/fallback filtering, without navigation or a preliminary filter for examinees.
- [x] 2.5 Remove typing-to-table requests; make non-search controls use `committedSearch`; implement server-confirmed success, failure/cancellation, newer-draft, and history behavior.
- [x] 2.6 Implement explicit X search removal versus existing Reset/Clear All Filters; preserve page filters, pagination behavior, and input focus.
- [x] 2.7 Add the established dropdown callback/ref/interaction contract, current-context generation checks, dismissal ownership, IME/ARIA semantics, and selectable fallback without adding a second input or toolbar.
- [ ] 2.8 Implement the explicitly requested scheduling-context realignment under the traced contract in design §0.5 and §1–3: preserve monitoring/grading contracts; use exact institution-owned selected cycles, schedule capability only, five-status narrowing, validated assignment detail focus, and `scheduling_lookup` audit. Contract recorded; implementation remains open.

## 3. Destination focus

- [x] 3.1 Existing `search-focus.ts` centers and outlines a validated rendered row.
- [x] 3.2 Existing monitoring and grading destination pages accept the context-specific focus parameter; this does not imply that `Assessment/Grading.svelte` currently integrates the dropdown.

## 4. Acceptance regressions and verification

- [x] 4.1 Existing `SessionSearchSuggestionTest.php` provides limited endpoint coverage; it does not prove all endpoint authorization/interaction acceptance.
- [x] 4.2 Existing `search-focus.test.ts` covers focus-helper behavior only, not the rendered combobox.
- [x] 4.3 Add rendered dropdown regressions for explicit action types, fallback click/arrow selection, keyboard boundaries, IME, ARIA state, dismissal, and stale query/context/principal/workspace responses.
- [x] 4.4 Add page regressions for no typing-driven hub request, pending/success/failure, newer draft/history, X versus reset, committed filter preservation, and one-visit navigation/filter actions.
- [x] 4.5 Add and pass monitoring polling regressions for paused scheduling, in-flight poll fencing, committed-state resume, and visible authorization/session-invalid transitions. Main reports 8 monitoring-page tests passed, the final poll-fence review found no findings, and authenticated Chromium smoke confirmed history typing made only suggestion GETs with static rows/URL; session selection committed the current-hub session code and history page.
- [ ] 4.6 Implement and verify scheduling backend/frontend coverage for the approved contract, including Celia lookup in a draft EX-NOTICE-PERMIT; keep unchecked until all corresponding acceptance is evidenced.
- [ ] 4.7 Keep grading dropdown integration and any grading paths not already verified open; the current tests do not cover the new Show/grading paths.
- [ ] 4.8 Final focused tests passed: four files / 39 frontend tests; endpoint 3 tests / 29 assertions; strict OpenSpec validation. Final current-source isolated production build passed in 6m 1s. Authenticated desktop/390px Chromium exercised real Compose Inertia JSON with isolated assets: suggestion-only typing, Enter/X, session-code filtering, examinee direct navigation/focus, and paused monitoring polling. Full project gates remain open because scoped lint still fails on page styling diagnostics and the project TypeScript parser; do not report a green full-lint gate or remote deployment.

## 5. Bounded runtime recovery and session continuity (2026-10-08)
- [x] 5.1 Reproduce failed academic-year request followed by suppressed ordinary search; retain stale-suggestion fencing while allowing explicit retry and add failing-before/passing-after regressions.
- [x] 5.2 Correct the default year scope label without broadening backend scope; pass the 14-test scheduling frontend file and non-clearing production build.
- [x] 5.3 Exercise real public-mobile Celia → draft assignment focus and compiled failed-year retry; record exact evidence and retain open wider acceptance tasks.
- [x] 5.4 Correlate session `01a11704-ad9f-7743-a317-6aba19a5c003`, preserve original intent/future plans in the linked continuity checkpoint, and use one active continuation thread.
