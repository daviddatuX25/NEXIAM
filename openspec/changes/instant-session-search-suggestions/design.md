# Design: Instant Session Search Suggestions & Deep Lookup

## 0. Authority, legacy disposition, and traceability

This change is the single owning OpenSpec for the suggestion read and destination-row focus enhancement. Target implementation is exclusively in system/ using the Compose runtime. It does not grant new office capabilities, change exam or grading lifecycle, replace the existing hubs, introduce AI search, or replace the walk-in/QR accommodation workflow.

Authority: docs/prd.md; GF-04 Capability and Data Scope Matrix; GF-21 Authorization Enforcement Design; GF-22 UI states; docs/project-context.md §§0.2 and 3. Legacy code is behavior evidence only.

### 0.1 Legacy evidence and dispositions

| Trace | Inspected evidence and observed behavior | Disposition | Target ownership |
|---|---|---|---|
| SSS-L01 | legacy_codebase/application/app/Http/Controllers/Proctor/SessionRosterController.php:30–97 returns the authorized session roster with name and reference. resources/js/Pages/Proctor/SessionRoster.svelte:72–84,269–340 filters the already-loaded roster by case-insensitive name/reference and distinguishes no matches from no assigned applicants. | PRESERVE name/reference vocabulary, roster table, and empty-state distinction; REWRITE server-side bounded lookup, authorization, and scope. | SessionSearchSuggestionQuery; existing Examination/Monitoring page. |
| SSS-L02 | legacy_codebase/application/app/Http/Controllers/Admin/ExamSessionController.php:51–114 filters scheduling by academic year and room/building. monitoring():967–1012 lists published/in-progress sessions in the active academic year and limits the Proctor view to assigned sessions. resources/js/Pages/Admin/TestScheduling/Monitoring.svelte:15–44 retains the monitoring hub and direct roster links. | PRESERVE hub → session roster navigation, parent room/schedule attribution, and contextual Proctor assignment; REWRITE institutional/cycle/workspace fences and resource authorization. | Examination/MonitoringIndex → exams.sessions.monitoring. |
| SSS-L03 | legacy_codebase/application/app/Http/Controllers/Grading/GradingController.php:25–70 lists grading sessions through their active-year exam parent. resources/js/Pages/Grading/Dashboard.svelte:66–140 provides table/card session entry; resources/js/Pages/Grading/Session.svelte:95–150 shows Reference/Name rows and explicit score-entry links. | PRESERVE grading hub → grading session → applicant workflow and existing table/card presentation; REWRITE grading eligibility and capability gates. | Assessment/Grading → grading.sessions.show; GradingRoster remains eligibility authority. |
| SSS-L04 | legacy_codebase/application/routes/web.php:155–185,255–260 and app/Policies/ExamSessionPolicy.php:15–79 use permanent role strings and broad administrator roster access. | REJECT legacy role middleware and administrator bypass as target authority. Ordinary Registrar visibility is not inferred from legacy access. | CapabilityAuthorizer plus fresh, exact-session ProctorDuty scope. |
| SSS-L05 | The inspected legacy roster has local substring filtering; the inspected monitoring and grading pages do not provide the proposed cross-session suggestion combobox or destination highlight. | NEW enhancement explicitly authorized by this change; do not describe it as recovered legacy autocomplete. Preserve the existing page layouts and operational controls. | SearchSuggestionDropdown.svelte and search-focus.ts. |

### 0.2 Requirement links

- FR-013 supplies contextual duty provenance; FR-015 supplies the monitoring roster workflow; FR-017 and FR-019 supply the authorized grading workflow. Search does not perform those mutations.
- FR-033 governs capability/resource/duty scope; FR-034 requires denied-path tests; FR-035 requires attributable access audit evidence.
- BR-007 requires preserved useful legacy interaction with rewritten trust boundaries; BR-009 and BR-011 separate duty and delegated capabilities from role inheritance; BR-017 and BR-018 prohibit using program visibility to gain assessment access; BR-071 and BR-072 require the complete evidence/story/acceptance chain.
- NFR-002–004 govern isolation and server authority; NFR-024–026 govern accessibility and reduced motion; NFR-029 governs correlation; NFR-049 governs evidence mapping.
- GF-04 CAP-013–015 and CAP-017–018, GF-21 §§1–5 and 7–9, and PRD REQ-VS-003/006 apply. No new canonical FR/BR number or search-specific capability is invented.

### 0.3 Change-local stories

SSS-01 — As staff authorized for exam monitoring, I can find an examinee by reference/name and open its authorized roster, or find a session by code/room and filter the current hub by that session's code without losing the other filters. Links: SSS-L01/L02/L04/L05; FR-015/033/034/035; BR-007/009/011/072. Given scoped schedule authority or active duty for a conduct-phase session, when I search, then only eligible parents and active assignments appear. Given no authority, foreign scope, revoked duty, or terminal duty-only session, then no protected suggestion or destination is disclosed.

SSS-02 — As a staff member holding manual-scoring authority, I can find a score-eligible examinee in an existing grading session and open that grading roster with the correct row focused. Links: SSS-L03/L04/L05; FR-017/019/033/034/035; BR-007/009/017/018/072. Given guidance.scoring.manual in the resolved scope, when I search, then examinee matches satisfy GradingRoster eligibility. Schedule authority, a Proctor duty, Registrar authority, and OMR-only authority do not independently grant this grading read.

SSS-03 — As an authorized keyboard or touch user, I can use suggestions while retaining the existing free-text filter and recover safely from empty, invalid, denied, offline, or stale responses. Links: SSS-L01/L05; FR-034; NFR-024–026; GF-22. Given two or more characters, suggestions load after 250ms; activating an examinee opens its authorized destination, activating a session filters the current hub by its code, and Enter without an active option commits the ordinary filter. Failed or superseded requests never display old protected results as current success.

SSS-04 — As Guidance staff holding `guidance.exam.schedule`, I can find an assigned examinee or session across the lifecycle of my exact institution-owned selected academic cycle, including a draft session, and open the actual session detail with the assigned roster row focused. Links: SSS-L02/L05; E2-S06/P-EXM-01/P-EXM-02; GF-04 CAP-009–011; FR-033/034/035; NFR-002–004/024–026/029. The selected cycle need not be active. Assignment eligibility is `ExamAssignment::ACTIVE_STATUSES`; scheduling requires no attendance, submission, publication, or GradingSession. Only the schedule capability authorizes this management lookup; duty alone does not. Monitoring and grading scopes and eligibility are unchanged.

### 0.4 Current implementation evidence and bounded prerequisites

The present frontend source mounts the dropdown in two Examination index pages; `Assessment/Grading.svelte` does not mount it. The grading route and `focus_attempt_id` remain the authorized destination contract for a future grading-hub integration, not evidence that the grading hub currently consumes suggestions. Existing endpoint and frontend coverage remain limited and do not prove the full acceptance contract. Grading integration and acceptance remain open.

The scheduling index previously supplied `domain_context=monitoring`; that did not establish scheduling coverage. The earlier prohibition on scheduling in this change is superseded by the user's explicitly requested scheduling realignment recorded here. This approval is limited to the contract below; it is not a claim that implementation or acceptance is verified. Monitoring retains its unique-active-cycle and monitoring lifecycle/duty rules; grading retains its existing scoring scope and roster eligibility.

### 0.5 Scheduling realignment trace (approved scope; implementation/acceptance unverified)

The requested scheduling lookup is a distinct third `domain_context=scheduling`, not a monitoring alias. Its trace is SSS-L02 (legacy `legacy_codebase/application/app/Http/Controllers/Admin/ExamSessionController.php:51–114` scheduling index; legacy evidence only), E2-S06/P-EXM-01/P-EXM-02, GF-04 CAP-009–011, FR-033–035, and the existing search accessibility/isolation requirements. Preserve scheduling's hub interaction and room/session attribution; rewrite authority, scope, lifecycle filtering, query fences, destination validation, and audit under the target contracts below.

The request's `academic_cycle_id` identifies the exact institution-owned selected cycle. Resolve it under the fresh server institution; active status is not required. Missing, nonexistent, or foreign selected scope fails closed; a valid authorized cycle with no matches succeeds empty. Do not select an arbitrary cycle, merge cycles, or fall back to ID 1. When the hub supplies a default, it must be server-resolved as a unique active cycle; absent/ambiguous default disables suggestion lookup rather than selecting a fallback. An explicit valid selected cycle remains usable without active-cycle availability.

Scheduling authorization requires a freshly resolved active staff principal, current Institution equal to `ActorScope.institutionId`, Guidance office, and `CapabilityCatalog::GUIDANCE_EXAM_SCHEDULE` through `CapabilityAuthorizer`. Proctor duty alone, scoring authority, Registrar authority, program/audit visibility, or role labels do not grant this management lookup. `CapabilityAuthorizer`'s existing `cycle` scope check compares against `ActorScope.activeCycleCode`; do not pass a selected historical-cycle code into that field or alter the authorizer globally. For scheduling, decide capability with institution and Guidance office, then enforce the explicitly selected cycle through authoritative institutional membership and exact query fences. Preserve monitoring/grading active-cycle and actor-cycle checks unchanged.

The scheduling parent relation is institution-, selected-cycle-, and exact-workspace-fenced and includes all five `ExamSession` statuses: `draft`, `published`, `in_progress`, `completed`, `cancelled`. Both session and examinee branches use that same relation and apply date/room filters consistently. Scheduling uses optional `status`, not `tab`: omitted/empty means all five; `active` means `draft`, `published`, `in_progress`; a concrete status means exactly that status. A nonempty `tab` is invalid in scheduling context. Examinees require an active assignment in `ExamAssignment::ACTIVE_STATUSES` and independently institution/cycle/workspace-fenced attempt and identity. They do not require attendance, submission, publication, or a GradingSession. Terminal parent sessions may be suggested, but inactive/removed assignments are excluded.

Scheduling session activation continues to submit `session_code` to the current hub and retain other committed filters. Examinee activation directly visits `exams.sessions.show` for the actual parent, with `destination.focus_kind=assignment`, `destination.focus_id=assignment_id`, and `focus_assignment_id`. It never routes through monitoring or grading. The detail destination freshly authorizes and fences scope, validates the optional focus ID against the active assigned roster actually returned for this session/workspace, and passes only validated focus. Invalid, inactive, foreign-session, or excluded targets follow established validation behavior. The page locates the assignment in `assigned_applicants`, sets its assigned-roster page to `floor(index / 10) + 1`, waits for `tick()`, and calls `applySearchFocus` on a stable row ID (for example `scheduling-assignment-{id}`). This is visual focus only; it does not select or mutate the assignment. Ensure this positioning occurs after any `searchAssigned` effect that resets the page to 1; a row beyond the first ten is required coverage.

The protected-view event remains `exam.session_search_suggestions_viewed`, with purpose `scheduling_lookup`, effective branch `guidance.exam.schedule`, selected academic cycle, institution, actor, request correlation, returned session/assignment/attempt IDs, count, and truncation. Append evidence before returning protected results; do not log raw query text or add business writes, mutation locks, notifications, or idempotency keys. Responses remain private/no-store.

Reviewer evidence for the implementation handoff: the current `ExamSessionController::show` and Show page do not validate, pass, or consume `focus_assignment_id`; simply appending that query parameter is not functional focus. The implementation must complete the destination and page integration above. The supplied Celia-in-draft example is reproduction evidence only; never hardcode its IDs. Scheduling backend/frontend acceptance remains unverified until the open implementation and test tasks are completed.

### 0.4 Current implementation evidence and bounded prerequisites

The present frontend source mounts the dropdown in two Examination index pages; `Assessment/Grading.svelte` does not mount it. The grading route and `focus_attempt_id` remain the authorized destination contract for a future grading-hub integration, not evidence that the grading hub currently consumes suggestions. The existing Pest coverage is limited to endpoint behavior and the Vitest coverage to the focus helper; neither proves the rendered combobox or the interaction acceptance below.

The earlier scheduling exclusion was a prerequisite, not a permanent prohibition. It is superseded by the explicitly requested and bounded scheduling contract in §0.5. Do not use monitoring context for scheduling; implement the distinct request validation, capability dispatch, lifecycle/status semantics, selected-cycle scope, candidate construction, detail destination/focus membership, response context, audit purpose, and tests together. This contract does not change monitoring or grading rules, and does not claim implementation/acceptance completion.

## 1. HTTP and actor authorization contract

Endpoint: `GET /exams/search-suggestions`. Route name: `exams.search-suggestions`.

Register in the existing authenticated web route group. Reuse the web stack's `SelectPracticeWorkspace` and `EnsureActiveStaffSession`. Apply a 60-request/minute limiter keyed by authenticated principal. The controller is an adapter to the authorized Query, not the sole enforcement boundary.

Validated parameters:
- `q`: required string, trimmed, 2–100 characters after trimming.
- `academic_cycle_id`: required integer. For monitoring/grading it is a consistency assertion against the server-resolved active cycle, not a selector. For scheduling it selects the exact institution-owned cycle.
- `domain_context`: required enum `monitoring`, `grading`, or `scheduling`; no permissive default.
- `tab`: optional enum `active` or `history`. Monitoring defaults to active when omitted; its UI sends the selected tab. Grading omission searches existing open/review/finalized grading sessions; explicit active means open/review and history means finalized. Scheduling rejects a nonempty tab and uses `status`.
- `status`: optional scheduling-only filter. Omitted/empty means all five statuses; `active` means draft/published/in_progress; a concrete `ExamSession` status means exactly that status. Invalid or non-scheduling use is rejected.
- `date`: optional real YYYY-MM-DD date, using the same date interpretation as the owning hub.
- `room_id`: optional integer parent-session filter. It cannot expand scope or trigger an unscoped room lookup.

Actor must be an authenticated, active staff User with a freshly resolved nonempty ActorScope and a valid active staff session. Resolve the principal and scope once per query invocation; do not perform permission or actorScope queries per candidate.

Resolve I from the current server-owned Institution and require `ActorScope.institutionId = I.id`. Monitoring/grading resolve C from AcademicCycle rows belonging to I with `is_active = true`, require exactly one, require `ActorScope.activeCycleCode = C.code`, and require `academic_cycle_id = C.id`. Scheduling resolves the exact `academic_cycle_id` as a cycle belonging to I, without requiring active status or `ActorScope.activeCycleCode` equality. Missing/ambiguous monitoring/grading active configuration, or missing/nonexistent/foreign selected scheduling scope, fails closed. Never fall back to institution 1, the first institution row, every cycle, or a browser-supplied institution.

Use `CapabilityAuthorizer` decisions with resource scope `institution_id = I.id`. Monitoring/grading retain `cycle = C.code` and their current checks. Scheduling requires Guidance office and `CapabilityCatalog::GUIDANCE_EXAM_SCHEDULE`; make that capability decision with institution and office, then independently enforce selected-cycle institutional membership and exact query fences. Do not change `CapabilityAuthorizer` globally or use a selected historical cycle code as its `cycle` scope value.

| Context | Capability/duty rule | Permitted parent set |
|---|---|---|
| monitoring | Fresh guidance.exam.schedule through `CapabilityCatalog::GUIDANCE_EXAM_SCHEDULE` and scoped `CapabilityAuthorizer` decision. | Active: published/in_progress; history: completed/cancelled, all within I/C/workspace and filters. Draft scheduling sessions are not monitoring suggestions. |
| monitoring | Without the schedule capability: a freshly queried `ProctorDuty` for actor.id and the exact candidate exam_session_id, status active and not revoked, intersected with I/C/workspace. | Published/in_progress sessions only. A duty elsewhere never authorizes this session; a surviving duty row does not grant terminal-session history. |
| grading | Fresh guidance.scoring.manual through `CapabilityCatalog::GUIDANCE_SCORING_MANUAL` and scoped `CapabilityAuthorizer` decision. | Parents having an existing `GradingSession` in the permitted grading status set and I/C/workspace. |
| scheduling | Fresh `CapabilityCatalog::GUIDANCE_EXAM_SCHEDULE` decision through `CapabilityAuthorizer`, institution scope, and Guidance office. Proctor duty alone never grants management lookup. | All five statuses in the exact selected institution-owned cycle and workspace, narrowed only by scheduling status/date/room filters. |

A Registrar without an applicable overlay is denied. A Registrar assigned active duty receives only that exact-session monitoring branch, not scheduling management or grading. Registrar role strings and `registrar.applications.view/accept/setup` grants are insufficient. A duty alone, `guidance.exam.proctor.assign`, `guidance.scoring.omr`, `guidance.scoring.import`, or `guidance.results.prepare/release` is insufficient for grading. Applicant-own, Program Head program, HR/personnel, audit visibility, and Super Admin labels confer no routine search authority. This route does not implement a break-glass bypass.

The duty-only monitoring ingress requires at least one eligible duty in the scoped conduct set before the text/date/room filters. Revoked or exclusively foreign/terminal duties produce safe denial, not global access. Authorized actors with no text/filter matches receive an empty successful result.

Build one authorized parent relation S before matching, ranking, counting, or limiting:

1. `ExamSession` joins an `AcademicCycle` belonging to I; monitoring/grading require `exam_sessions.academic_cycle_id = C.id`; scheduling requires equality to its exact selected cycle ID.
2. Apply `ExamSession::forWorkspace()`. Operational mode requires `practice_fixture_set_id IS NULL`. Practice mode requires equality to the exact `PracticeWorkspace::currentId()` selected and authorized by `SelectPracticeWorkspace`; other sets and operational roots remain excluded. Do not treat a browser workspace UUID as trusted scope.
3. Apply the context/lifecycle/capability-or-exact-duty predicates from §1.
4. Apply monitoring/grading tab semantics or scheduling status semantics, and apply date/room_id to every candidate branch. Monitoring history denotes terminal lifecycle within C, never arbitrary prior academic cycles.

Examinee candidates require an active `ExamAssignment` whose `exam_session_id` belongs to S. Its `AdmissionAttempt` must independently match I, the context's exact cycle, and the same workspace via `forWorkspace()`; resolve the name through that attempt's `ApplicantIdentity`, with consistent workspace provenance. A malformed cross-institution, cross-cycle, or cross-workspace assignment must not expose an identity merely because its session is permitted.

For grading, require an existing authorized `GradingSession` and the exact `GradingRoster` predicate: active assignment, attendance outcome present, and an existing submission record. Exclude absent, void, removed/superseded, and present-but-unsubmitted examinees. Do not open a grading session, create a submission, fabricate a score, or select an arbitrary grading parent to manufacture a destination.

For scheduling, do not require attendance, submission, publication, or a `GradingSession`; the active assignment predicate remains mandatory. Session candidates match session code or room name/code within S. Grading session candidates always resolve the existing `grading_session_id`. Ordinary projection contains no score values, scans, answer keys, Booklet Set allocation, or confidential conversion data.

Perform case-insensitive matching with bound values and literal wildcard handling. Multi-token names require every nonempty token to match a permitted name field; parent attribution remains attached to the matching assignment, not an arbitrary session for the same identity.

Ranking: exact reference, partial reference, multi-token name, session/room match; add deterministic parent/candidate ID tie-breakers. Deduplicate before the combined cap. Fetch at most nine ranked distinct candidates, emit at most eight, and set `matches_truncated` only when a ninth authorized eligible candidate exists. Hidden or ineligible matches must not affect truncation, counts, or no-match messages. Multiple duties or join rows cannot duplicate a parent candidate.
Destinations use existing named routes:
- Monitoring examinee: `exams.sessions.monitoring` with the actual exam session and `focus_assignment_id`.
- Scheduling examinee: `exams.sessions.show` with the actual exam session and `focus_assignment_id`; destination focus kind/id are `assignment`/the actual assignment ID. Show validates active-roster membership, paginates to the target's ten-row page, then applies visual focus.
- Grading examinee: `grading.sessions.show` with the actual grading session and `focus_attempt_id`.
- Session suggestion destination fields remain part of the existing server response contract, but the consumer MUST NOT navigate to that destination; session activation filters the current hub by `session_code`.


This is a protected read. Before returning identities or parent attribution, append attributable protected-view evidence through `RecordAuditEvent`, with event `exam.session_search_suggestions_viewed`, actor, correlation/request ID, purpose `monitoring_lookup`, `grading_lookup`, or `scheduling_lookup`, effective capability/duty branch, institution, context-appropriate cycle, domain_context, returned resource IDs, authorized result count, and truncation.

The read makes no business mutation, takes no assignment/session mutation locks, requires no command idempotency key, sends no notifications, invokes no provider, and creates no background work.

Validation errors are JSON 422; capability/scope/duty denials are generic JSON 403; rate limit is 429. Protected JSON uses `Cache-Control: private, no-store`.

## 4. Explicit commit, action, and focus contract

Preserve the existing MonitoringIndex and Grading hub layouts, table/card presentation, breadcrumbs, operational controls, and search-input placement. Keep any existing custom toolbar shape; do not introduce a second input or restyle the hub to accommodate suggestions. The dropdown overlays the table rather than changing its layout.

### 4.1 Page-owned state and table submission

Each consuming page owns four independent values:

- `draftSearch`: raw input text, initialized from the server's `filters.search`.
- `committedSearch`: the normalized `filters.search` associated with the currently displayed server-returned table, initialized from the same server value.
- `pendingSearch`: the normalized query captured by a single explicit table submission, or `null`.
- `draftRevision`: incremented for each user edit, including typing, paste, deletion, and completed IME composition.

On initialization, set both search values from `filters.search`; do not request suggestions merely because the page has a committed query. Typing, paste, deletion, or composition updates only `draftSearch`/its revision and suggestion state. It MUST NOT call the hub filter visit/reload, locally derive table rows, or change the URL, rows, result counts, selection, empty-state message, or applied-filter indicators. Deleting the draft to empty is not a search reset.

Suggestion lookup is independent of table submission: after 250ms, issue the existing suggestions GET only for 2–100 trimmed characters. Values below two characters issue no request; overlength input is shown as invalid rather than silently truncated. The debounce never applies to explicit hub submissions. The hub's existing free-text filter semantics and validation remain authoritative; Enter can submit a one-character or empty query even though autocomplete does not run for it.

Only explicit free-text Enter, activation of a session or fallback option, or the explicit search-clear control may submit a hub search. Examinee activation navigates only and MUST NOT submit a hub filter. Every page action that changes another filter (including scheduling status/cycle, monitoring tab/date/room) submits `committedSearch`, never a dirty `draftSearch`, and snapshots the non-search filters before dispatch. Search commits retain the other filters and reset the relevant paginator (`history_page` on monitoring).

Before dispatch, capture query, non-search filter values, and `draftRevision`; set `pendingSearch` but leave the displayed rows and `committedSearch` unchanged. On the current successful response, adopt the server-returned `filters.search` as `committedSearch`. Synchronize `draftSearch` to that accepted value only if the draft revision still equals the captured revision; newer typing remains visible and uncommitted. A failed or cancelled request clears its own pending state, preserves the prior rows and `committedSearch`, retains the draft, and reports the ordinary truthful request error. Stale callbacks from a superseded submission cannot commit over a newer result. A history restoration or external full hub navigation is an explicit reset that synchronizes both search values from server filters and invalidates suggestions; ordinary partial/poll updates do not reset the draft.

### 4.2 Activation and clear/reset matrix

| User action | Accepted action | State and table invariant |
|---|---|---|
| Type, paste, delete, or finish IME composition | Update the page draft and (when eligible) debounced suggestion read only. | No table GET/local filtering; URL, rows, counts, selection, empty state, and applied indicators remain tied to `committedSearch`. |
| Enter with the current active examinee option | Navigate once to its server-authored URL with its suggestion key; pages call `router.visit`. | No hub filter first; no second visit. Destination authorization and membership are rechecked. |
| Click/Enter on a current session option, including a room match | Filter the current hub with that item's `session_code`, source `session`. | Stay on the current hub; never visit the session item's `destination.url`. Retain non-search filters. This uses ordinary hub text-search semantics, not an exact ID filter or guarantee of a single returned row. |
| Click/Enter on the fallback option | Filter the current hub with the query captured by that fallback option, source `fallback`. | It is a real selectable final option, not explanatory footer text; retain other filters. |
| Enter with no active current option, a closed popup, suggestions loading, or suggestions unavailable | Filter once with the current trimmed draft, source `enter`. | Do not wait for results or activate stale data. Empty Enter removes search while retaining other filters. |
| Click X | Explicitly clear only search and return focus to the input. | Show X if either draft or committed search is nonempty. If committed/pending search is nonempty, submit search removal immediately; if only a dirty draft exists, clear it without a redundant visit. Preserve status/cycle or monitoring tab/date/room. |
| Reset/Clear All Filters | Use the page's existing all-filter reset behavior. | It remains distinct from X and clears filters only as currently specified by that page. |
| Change any non-search filter with dirty draft | Submit the changed filters with `committedSearch`. | Never accidentally commit the unfinished draft. |
| A commit succeeds | Adopt the response's server `filters.search`. | Preserve the previous draft if the user edited after this submission began. |
| A commit fails or is cancelled | Clear only that submission's pending state and show truthful error. | Keep previous applied search and rows; do not mark the proposed query as committed or overwrite the draft. |
| Restore from browser history/external hub navigation | Treat the restored server filters as authoritative and synchronize draft plus committed values. | Invalidate old suggestion context. Ordinary partial polling is not a history reset. |

Free-text fallback preserves each hub's current query behavior; it does not reuse autocomplete token matching. A session/room suggestion filters through its `session_code`; a room label is attribution for its parent session, not a room ID or promise to filter every session in the room. The existing API DTO and any server-authored session destination remain unchanged for backend-contract compatibility, but the consumer MUST NOT navigate to that destination for a session action.

### 4.3 Dropdown adapter, keyboard, IME, and ARIA

`SearchSuggestionDropdown.svelte` is a presentational suggestion/action adapter, not an Inertia router or table-filter owner:

- `search` is a nonbindable prop sourced from page-owned `draftSearch`.
- It receives `academicCycleId`, `domainContext`, `tab`, `date`, `roomId`, and `contextKey`; `contextKey` represents the current principal/workspace identity as well as other consumer-owned lookup context.
- It requires one `onactivate(action)` callback. `action` is `{ type: 'navigate', url, key }` for an examinee or `{ type: 'filter', query, source: 'enter' | 'fallback' | 'session' }`. Session query is `item.session_code`; Enter/fallback query is the captured draft. The page dispatches both action types explicitly.
- `FilterToolbar.svelte` remains presentational and keeps its existing bindable `search` prop for other callers; these consumers bind it only to page-owned `draftSearch`. Preserve any page-specific toolbar layout and use its existing input/ref, explicit input/focus/blur/clear hooks, and accessible `Clear search` button. Continue its `searchSuggestions` and `comboboxProps` pass-through contract. Use a text input for the combobox or suppress the native search-cancel control so there is one defined clear action.
- The page binds its existing input ref and forwards the actual `event.currentTarget.value` to `handleInput`; it forwards focus/blur and keydown exactly once. Keep one Enter owner, prevent default only when handling the single explicit navigation or filter action, and do not add a parent form `oninput`/`onchange` submission path. Option activation and clear MUST NOT trigger a second bubbled input/change submission.

Use the WAI-ARIA manual-selection combobox/listbox pattern with an accessible input name, `aria-autocomplete="list"`, `aria-expanded`, `aria-controls`, and `aria-activedescendant`. Keep DOM focus in the input. Every selectable item, including the fallback labeled `Filter sessions matching ‘{q}’`, has a stable unique ID, `role="option"`, and `aria-selected`; option controls, if used, have `tabindex="-1"` and preserve input focus. Loading, empty, error, invalid, and truncation announcements are accessible status text, never selectable options. Keep the fallback available and selectable during suggestion-service failure while the page/session still permits hub filtering. Rows explicitly cue “Open examinee” versus “Filter sessions”.

No option is active merely because results arrived. Down from no selection chooses the first option and otherwise advances, clamping at the last. Up from no selection chooses the last; from the first it returns to no selection; otherwise it moves upward. Arrow selection never edits the input. Enter on the active current option uses that option's single action; Enter without an active current option commits free text. While `event.isComposing` is true, do not intercept Enter or arrows. Tab/Shift+Tab keep native focus movement and never select.

`aria-activedescendant` is absent while closed, loading, invalidated, or without a current active option. Escape, Tab/Shift+Tab, outside click, blur, explicit clear, and successful activation dismiss the popup without an implicit table commit (except the explicit Enter/activation/clear action itself). Dismissal preserves draft and committed values except when the selected explicit action commits. Blur is managed across the input/popup boundary so a pointer option can activate before the popup closes.

### 4.4 Suggestion request generations, dismissal, and polling

Suggestion ownership includes the trimmed query, domain context, academic cycle, tab, date, room, and `contextKey` (principal/workspace identity). Any change invalidates active options and prior requests. Increment a request generation, abort prior work, and also compare generation/current context before accepting a response and after JSON parsing; abort alone is insufficient. If the draft is still eligible and the interaction remains active after a context change, schedule a fresh lookup after 250ms using the new full context; do not submit a hub filter. A stale response cannot replace options, set a current error/loading state, or reopen the popup. Dismissal invalidates pending debounce/network work and prevents late results from reopening the popup after Escape, Tab, outside click, blur, selection, or clear.

Monitoring's 15-second polling must not replace session rows while the user is composing, searching, or inspecting the popup. Pause scheduled polling for that interaction and resume after dismissal/blur or completion of the explicit action, always against the committed URL. Fence any already-running poll as well: `usePoll.stop()` only controls scheduling and is not proof that an in-flight response was cancelled. A poll response cannot replace the table during the protected interaction or supersede a newer explicit filter result. Ordinary poll props do not reset the draft. Do not suppress denied/session-invalid security transitions; preserve truthful refresh status.

### 4.5 Full reviewer acceptance matrix

This matrix is the acceptance contract for recovery work, not evidence that the current implementation passes it:

| Area | Required acceptance |
|---|---|
| Initial/applied state | Initialize draft and committed values from server `filters.search`; do not fetch suggestions on mount. Applied-filter labels and table messages describe committed state only. |
| Editing | Typing, paste, deletion, and completed IME composition cause zero hub GETs and leave URL, rows, counts, selection, and applied indicators unchanged. Only the debounced suggestions read may occur. |
| Suggestion trigger | Send no autocomplete request under two trimmed characters; issue one lookup after 250ms for 2–100 characters. This is not a table debounce. |
| Examinee action | Click or active-option Enter makes one server-authored destination visit and zero hub-filter visits; fresh destination authorization and focus-membership validation remain required. |
| Session action | Click or active-option Enter sends `session_code` to the current hub exactly once and makes zero inner-roster visits. Room matching identifies the parent session; do not parse a room ID or claim exact/single-session table semantics. |
| Fallback/free text | A final selectable fallback labeled `Filter sessions matching ‘{q}’` is clickable and arrow-selectable, including when suggestions fail if hub filtering is still allowed. Enter with no active option, closed/loading/empty/unavailable suggestions submits the current trimmed draft once, including one-character and empty drafts, without waiting or selecting stale options. |
| Pending/success/failure | Pending leaves old rows/committed state in place. Success adopts server-returned `filters.search`. Failure/cancellation preserves old rows and committed state and retains the draft; no speculative value appears applied. |
| Newer draft/history | Typing after a submission starts survives that earlier success. Explicit browser-history/external hub restoration synchronizes from server state and invalidates options; ordinary partial polling does not reset draft. |
| X and reset | X clears only search, remains available for an applied filter even after draft deletion, retains all non-search filters, avoids a redundant request for draft-only text, and returns focus. Reset remains the existing all-filter action. |
| Context and authority | Existing denied, stale-target, workspace, cycle, active-duty, and destination-focus checks remain intact. Scheduling is a separately authorized schedule-capability management lookup, never a duty branch; monitoring and grading rules remain unchanged. |

Destination controllers/Queries repeat capability, institution, cycle, workspace, parent lifecycle, and roster membership checks. `search-focus.ts` receives only a server-validated target present in the returned roster, waits for Svelte `tick()`, centers the rendered row, and applies a 1.2-second outline highlight.
