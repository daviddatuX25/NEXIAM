# Instant Session Search Suggestions & Deep Lookup

## ADDED Requirements

### Requirement: Legacy-traced enhancement and unchanged business authority

The system SHALL preserve the existing monitoring/grading hub → session roster interaction, name/reference vocabulary, table/card presentation, and roster controls described by design traces SSS-L01–SSS-L05 and stories SSS-01–SSS-03. Suggestions SHALL be a bounded read-only enhancement governed by FR-013/015/017/019/033/034/035, BR-007/009/011/017/018/071/072, GF-04, GF-21, and GF-22; legacy role middleware SHALL NOT become authorization authority.

#### Scenario: Suggestion navigation does not perform an operation
- **WHEN** an authorized actor selects an examinee suggestion
- **THEN** the existing authorized session roster opens
- **AND** no attendance, submission, assignment, grading-session creation, score, release, notification, or provider action occurs.

### Requirement: Context-specific capability and exact-session duty authorization

The system SHALL authenticate and freshly resolve an active staff principal and resource scope at the Query boundary. Monitoring SHALL require scoped `guidance.exam.schedule` or an active, nonrevoked `ProctorDuty` for the exact conduct-phase session. Grading SHALL require scoped `guidance.scoring.manual`. Scheduling SHALL require Guidance office and scoped `guidance.exam.schedule` through `CapabilityAuthorizer`; Proctor duty alone SHALL NOT authorize scheduling. Role labels, ordinary Registrar capabilities, other scoring capabilities, and a duty for another session SHALL NOT substitute for these rules.

#### Scenario: Schedule and scoring authority are not interchangeable
- **GIVEN** an actor with only `guidance.exam.schedule` in the resolved Guidance scope
- **WHEN** the actor requests monitoring suggestions
- **THEN** eligible scoped monitoring parents may be returned
- **WHEN** the actor requests scheduling suggestions
- **THEN** eligible scoped scheduling parents may be returned under the exact selected institution-owned cycle
- **WHEN** the actor requests grading suggestions
- **THEN** the request is denied without protected items.
- **GIVEN** an actor with only `guidance.scoring.manual` and no duty
- **WHEN** the actor requests grading suggestions
- **THEN** eligible scoped grading parents may be returned
- **WHEN** the actor requests monitoring or scheduling suggestions
- **THEN** the request is denied without protected items.

#### Scenario: Registrar authority comes only from the applicable overlay
- **GIVEN** a Registrar with ordinary Registrar capabilities and no active ProctorDuty
- **WHEN** either context is requested
- **THEN** access is denied without identity or session disclosure.
- **GIVEN** the Registrar has an active duty for scoped published session A but not session B
- **WHEN** monitoring suggestions are requested
- **THEN** only eligible matches in A may be returned
- **AND** scheduling and grading remain denied without their independently authorized Guidance capabilities.

#### Scenario: Revocation and closure stop duty-only suggestion access
- **GIVEN** a duty-only actor whose last eligible duty is revoked or whose assigned session becomes completed or cancelled
- **WHEN** a new monitoring suggestion request is made
- **THEN** the surviving browser state or duty row does not grant access
- **AND** no protected suggestions or destinations are returned.

#### Scenario: Other capabilities do not grant scheduling or grading search
- **GIVEN** an actor with only Proctor duty, `guidance.scoring.omr`, `guidance.scoring.import`, Registrar authority, Program Head program visibility, HR authority, audit visibility, or role labels
- **WHEN** scheduling or grading suggestions are requested
- **THEN** the request is denied without protected items.

### Requirement: Institution, cycle, and exact-workspace isolation

The system SHALL derive the current institution and authorized PracticeWorkspace from the server. For monitoring and grading it SHALL resolve the unique active academic cycle, require ActorScope's active cycle code to match, and require `academic_cycle_id` to equal that active cycle ID. For scheduling it SHALL resolve `academic_cycle_id` as the exact selected cycle owned by the current institution; that cycle need not be active and ActorScope's active cycle code need not equal the selected cycle. Every parent session and examinee attempt SHALL independently match the context's exact institution/cycle and workspace. Operational roots SHALL have null practice provenance; practice roots SHALL belong only to the selected authorized set. No missing scope SHALL fall back to institution 1, all cycles, or all workspaces. Scheduling capability authorization SHALL use institution and Guidance office scope without passing a selected historical cycle code into CapabilityAuthorizer's active-cycle scope field; the selected cycle SHALL be enforced by authoritative institutional membership and exact query fences. Monitoring/grading capability checks remain unchanged.

#### Scenario: Selected scheduling cycle differs from active cycle
- **GIVEN** an authorized Guidance schedule-capability holder selects an institution-owned inactive cycle
- **WHEN** scheduling suggestions are requested for that exact cycle
- **THEN** only matching parents and attempts in that cycle and exact workspace may be returned
- **AND** no active-cycle equality is required for scheduling.

#### Scenario: Foreign, nonexistent, or unavailable cycle
- **WHEN** a scheduling request names a missing, nonexistent, or foreign cycle
- **THEN** it fails closed without protected suggestions.
- **WHEN** a valid authorized scheduling cycle has no matches
- **THEN** the response is an empty success.
- **WHEN** monitoring/grading assert a foreign or inactive cycle, the actor scope mismatches, or no unique active cycle can be resolved
- **THEN** those requests fail closed without protected suggestions
- **AND** no broader cycle or institution query supplies fallback results.

#### Scenario: Operational and practice data never mix
- **GIVEN** operational data and two practice sets contain matching names/references in the same academic cycle
- **WHEN** the operational workspace is selected
- **THEN** only operational matches are eligible
- **WHEN** an authorized practice set is selected
- **THEN** only that exact set's matches are eligible
- **AND** another set's roots, counts, and destinations are not disclosed.

#### Scenario: Malformed assignment cannot cross root fences
- **GIVEN** an authorized session assignment links to an attempt from another institution, cycle, or workspace
- **WHEN** the linked identity would match q
- **THEN** the examinee candidate is excluded before ranking or truncation.

### Requirement: Parent lifecycle and filter parity

The system SHALL constrain both examinee and session candidate branches with the same authorized parent relation and date/room filters. Monitoring active SHALL mean published/in_progress; history SHALL mean completed/cancelled within the active academic cycle and SHALL require the scoped schedule capability. Grading SHALL require an existing GradingSession; omitted tab SHALL include open/review/finalized, active SHALL include open/review, and history SHALL include finalized. Scheduling SHALL include all five `ExamSession` statuses (`draft`, `published`, `in_progress`, `completed`, `cancelled`) within the exact selected institution-owned cycle and workspace. Scheduling SHALL use optional `status`, not `tab`: omitted/empty SHALL mean all five; `active` SHALL mean draft/published/in_progress; a concrete status SHALL mean exactly that status. A nonempty tab in scheduling context SHALL be rejected. Scheduling examinees SHALL require an assignment in `ExamAssignment::ACTIVE_STATUSES`, but SHALL NOT require attendance, submission, publication, or a GradingSession.

#### Scenario: Scheduling status filter narrows both candidate branches
- **GIVEN** matching session and examinee candidates in each of the five session statuses
- **WHEN** scheduling is searched with omitted/empty status
- **THEN** candidates in all five statuses may match
- **WHEN** status is `active`
- **THEN** only draft, published, and in_progress parents may match
- **WHEN** a concrete status is selected
- **THEN** only that status may match in both branches.

#### Scenario: Scheduling permits active assignments without grading eligibility
- **GIVEN** an active assignment in a draft or terminal scheduling parent without attendance, submission, publication, or GradingSession
- **WHEN** authorized scheduling suggestions are resolved
- **THEN** the assignment may match if its attempt and identity pass exact institution/cycle/workspace fences
- **AND** removed or inactive assignments are excluded.

#### Scenario: Restrictive filters cannot broaden deep lookup
- **WHEN** an examinee matches q but its parent fails the selected tab/status, date, or room filter
- **THEN** neither the examinee suggestion nor a session suggestion for that excluded parent is returned.

#### Scenario: Monitoring history remains lifecycle history
- **WHEN** a scoped schedule-capability holder searches monitoring history
- **THEN** completed/cancelled parents in the current active cycle may match
- **AND** inactive-cycle and draft parents remain excluded.

### Requirement: Grading-roster eligibility

The system SHALL use the GradingRoster eligibility predicate for grading examinee suggestions: active assignment, present attendance, and an existing submission record under an authorized existing grading parent. It SHALL NOT create eligibility or a grading parent as a side effect of searching.

#### Scenario: Only score-eligible examinees match
- **GIVEN** matching examinees are respectively present/submitted, absent, void, removed, and present/unsubmitted
- **WHEN** grading suggestions are resolved
- **THEN** only the active present/submitted examinee is an examinee candidate
- **AND** ineligible examinees do not affect matches_truncated.
### Requirement: Validated autocomplete trigger and current-response ownership

The endpoint SHALL validate trimmed q at 2–100 characters, academic_cycle_id, domain_context, and optional tab/date/room filters. The client SHALL dispatch no suggestion request below two characters and SHALL debounce eligible requests by 250ms. Requests SHALL be authenticated, principal-rate-limited to 60/minute, and use the existing staff-session/workspace middleware.

#### Scenario: Short or invalid input
- **WHEN** fewer than two trimmed characters are entered
- **THEN** the client dispatches no suggestion request and clears suggestions.
- **WHEN** invalid input is sent directly to the endpoint
- **THEN** a safe JSON validation response is returned without protected items.

#### Scenario: Late results cannot replace current scope
- **GIVEN** query A is in flight
- **WHEN** the query, filters, domain context, workspace, or principal changes before A completes
- **THEN** A is cancelled or ignored
- **AND** it cannot repopulate the current dropdown.

### Requirement: Case-insensitive matching and parent attribution

The system SHALL match literal exact/partial references, case-insensitive multi-token names, and session/room names or codes using bound query values. Every nonempty name token SHALL match a permitted name field. Examinee items SHALL include name, reference_code, assignment_id, attempt_id, and the actual assigned parent session's room, start time, code, and ID.

#### Scenario: Name lookup retains the correct assignment parent
- **WHEN** multiple tokens match an eligible examinee name
- **THEN** the returned attribution and destination identify that candidate's authorized assignment parent
- **AND** an unrelated session of the same applicant identity is not substituted.

### Requirement: Set-based global bounding and honest truncation

The system SHALL filter authorization and eligibility before ranking, deduplicate candidates before the global limit, and project at most eight items. matches_truncated SHALL be true only when a ninth distinct authorized eligible candidate exists. Permission/duty checks and relationship resolution SHALL be set-based or fixed batched reads, without per-candidate queries or whole-roster materialization.

#### Scenario: Eight versus nine combined candidates
- **WHEN** exactly eight distinct eligible examinee/session candidates exist
- **THEN** eight items are returned and matches_truncated is false
- **WHEN** a ninth exists
- **THEN** only the first eight deterministically ranked items are returned and matches_truncated is true.

#### Scenario: Hidden matches and duplicate joins do not count
- **GIVEN** matching hidden/ineligible records and multiple duty/join rows for a parent
- **WHEN** candidates are resolved
- **THEN** hidden/ineligible records and duplicate candidates do not affect the cap or truncation
- **AND** database query count does not grow per candidate or per session.

### Requirement: Minimal protected projection and mandatory view evidence

The system SHALL return only the minimal attributed suggestion DTO with explicit examinee/session discriminants and server-authored destinations. It SHALL append attributable scoped protected-view evidence before releasing the payload, without logging raw search text or unnecessary personal content. It SHALL NOT return scores, scans, keys, Booklet Set allocations, confidential conversion data, or public/cacheable suggestion payloads.

#### Scenario: Protected read evidence succeeds
- **WHEN** authorized suggestions are returned
- **THEN** an attributable view event records actor, context-specific purpose (`monitoring_lookup`, `grading_lookup`, or `scheduling_lookup`), effective capability/duty, institution and context-appropriate cycle, request correlation, and returned resource IDs
- **AND** the response is private and no-store.

#### Scenario: Mandatory evidence fails
- **WHEN** the required evidence append fails
- **THEN** a safe retryable error is returned without protected items
- **AND** the read does not report success or mutate business state.

### Requirement: Distinct examinee navigation and current-hub session filtering

The system SHALL treat suggestion lookup, hub-filter submission, and inner-record navigation as separate actions. Activating an examinee option SHALL navigate exactly once to its server-authored, freshly authorized destination with the context-specific focus parameter and SHALL NOT submit a hub filter first. Activating a session option SHALL submit that option's `session_code` to the current hub's ordinary search, retain other filters, and remain on the current hub; it SHALL NOT navigate to the session item's roster destination. The response DTO and its server-authored destination fields remain unchanged by this client interaction contract. Matching a room identifies its parent session; the UI SHALL use that session's code, not parse a room ID or claim to filter all sessions in the room. The existing table search semantics remain authoritative and are not an exact session-ID guarantee.

#### Scenario: Examinee activation navigates only
- **WHEN** the actor activates an examinee option by click or Enter
- **THEN** the page visits its server-authored URL with the correct focus parameter exactly once
- **AND** it issues no hub-filter visit first.

#### Scenario: Session activation filters this hub only
- **WHEN** the actor activates a session option by click or Enter
- **THEN** the current hub submits the option's `session_code` with its other current filters
- **AND** no roster destination is visited.

#### Scenario: Room match selects its parent session
- **WHEN** a session option was matched through a room name/code
- **THEN** activation filters by the parent session's `session_code`
- **AND** the UI does not claim that a room ID or every session in the room was selected.

#### Scenario: Destination authority remains fresh
- **GIVEN** an examinee suggestion was previously returned
- **WHEN** grant, duty, scope, workspace, parent state, or roster membership changes before destination load
- **THEN** the destination rechecks capability, scope, lifecycle, and membership
- **AND** denies or reports an unavailable target without highlighting another row or performing repair.
### Requirement: Scheduling detail destination validates and focuses the assignment

Scheduling examinee suggestions SHALL identify the actual parent session and active assignment. Their server-authored destination SHALL be `exams.sessions.show` with `destination.focus_kind=assignment`, `destination.focus_id` equal to the assignment ID, and `focus_assignment_id` in the destination URL. The detail destination SHALL freshly authorize and fence institution, selected cycle, workspace, parent, and active-roster membership; it SHALL pass only a focus ID validated against the assigned roster actually returned for that session/workspace. Invalid, inactive, foreign-session, or excluded targets SHALL follow established validation behavior. The page SHALL locate the target in `assigned_applicants`, reveal its ten-row page using `floor(index / 10) + 1`, wait for rendering, then call `applySearchFocus` on a stable assignment row ID. Focus SHALL not select an assignment or cause a scheduling mutation. Monitoring continues to focus assignments on its existing roster destination; grading continues to focus attempts on its grading destination.

#### Scenario: Scheduling opens and focuses an active assigned examinee
- **GIVEN** an authorized scheduling suggestion for an active assignment in the selected session
- **WHEN** the examinee suggestion is activated
- **THEN** exactly one direct visit opens `exams.sessions.show` with the validated assignment focus
- **AND** the assigned-roster page containing the target is revealed and focused without selecting it or mutating scheduling state.

#### Scenario: Scheduling destination rejects stale or foreign focus
- **GIVEN** a focus assignment ID that is nonexistent, inactive, belongs to another session/workspace, or is excluded from the returned assigned roster
- **WHEN** the scheduling detail destination is requested
- **THEN** the established validation behavior is returned and no other row is highlighted.

#### Scenario: Focus target is beyond the first assigned-roster page
- **GIVEN** a valid focus assignment appears after the first ten assigned applicants
- **WHEN** the scheduling detail page renders
- **THEN** the correct assigned-roster page is selected before DOM focus
- **AND** the stable target row receives focus without changing assignment selection.

### Requirement: Scheduling view audit purpose

Scheduling suggestion reads SHALL append `exam.session_search_suggestions_viewed` evidence before returning protected results, with purpose `scheduling_lookup`, effective branch `guidance.exam.schedule`, selected academic cycle, institution, actor, request correlation, returned session/assignment/attempt IDs, result count, and truncation. The audit SHALL omit raw query text. This does not change monitoring/grading audit purposes or scopes.

#### Scenario: Scheduling lookup evidence is attributable
- **WHEN** a scheduling suggestion response returns protected results
- **THEN** its audit records the exact selected cycle and schedule capability branch before payload release
- **AND** no raw search text or business mutation is recorded.

### Requirement: Page-owned draft and explicit table-search commit

Each consuming hub SHALL own `draftSearch`, `committedSearch`, `pendingSearch`, and `draftRevision`. Both search values SHALL initialize from server `filters.search`. Suggestions SHALL read the draft only; typing, paste, deletion, and IME composition SHALL NOT trigger a hub GET or local table filtering, mutate the URL, replace rows/counts/selection/empty state, or change applied-filter indicators. The 250ms debounce applies only to the suggestions read for 2–100 trimmed characters. Free-text Enter and an explicit clear may submit one-character or empty search values using existing hub validation/semantics. No suggestion request SHALL occur solely because a page mounts with a committed search.

Only free-text Enter, activation of a session/fallback option, or the explicit search-clear control SHALL submit search. Examinee activation SHALL navigate only and SHALL NOT submit a hub filter. Non-search filter changes SHALL use `committedSearch`, never a dirty draft, while retaining the page's other current filter semantics.

#### Scenario: Draft editing does not filter the table
- **GIVEN** the table displays the server result for committed query A
- **WHEN** the actor types, pastes, deletes, or completes composition to form draft B
- **THEN** the page may issue only the eligible debounced suggestions read
- **AND** query A's URL, rows, counts, selection, empty message, and applied indicators remain unchanged.

#### Scenario: Autocomplete threshold is independent of free-text submit
- **WHEN** the trimmed draft has fewer than two characters
- **THEN** no suggestions request is dispatched
- **WHEN** the actor explicitly presses Enter with that draft or an empty draft
- **THEN** the current hub submits it once using its existing filter contract.

#### Scenario: Dirty draft is not committed by another filter
- **GIVEN** the actor has draft B while committed search A is displayed
- **WHEN** the actor changes status, cycle, tab, date, or room
- **THEN** the request carries A and the explicitly changed filter
- **AND** does not carry B.

#### Scenario: Fallback is a selectable option
- **GIVEN** the fallback option is displayed
- **WHEN** the actor clicks it or selects it with arrows and presses Enter
- **THEN** one filter action submits the query captured by that fallback option
- **AND** loading, empty, error, and truncation announcements are not options.

#### Scenario: Enter fallback works without a current option
- **GIVEN** there is no active current option because the popup is closed, loading, empty, or unavailable
- **WHEN** the actor presses Enter
- **THEN** the current trimmed draft is submitted once without waiting for suggestions or activating an old item.

### Requirement: Truthful pending, success, failure, and history state

A hub submission SHALL capture its query, non-search filters, and draft revision. Starting a submission SHALL set pending state without changing the displayed rows or committed search. Only the current successful response's server-returned `filters.search` SHALL become committed state. It SHALL synchronize the input to that value only if the user has not edited since submission began. Failure or cancellation SHALL preserve prior committed search and rows, retain the draft, and show a truthful request error; speculative search SHALL NOT appear applied. Superseded submission callbacks SHALL NOT overwrite a newer accepted result. Explicit browser-history restoration or external full hub navigation SHALL synchronize both search values from the restored server filters and invalidate old suggestion context; ordinary partial/poll updates SHALL NOT reset the draft.

#### Scenario: Successful response commits server state without losing newer typing
- **GIVEN** a submission starts at draft revision N and the user edits the input to revision N+1 before success
- **WHEN** the current response succeeds with server `filters.search` C
- **THEN** `committedSearch` becomes C
- **AND** `draftSearch` remains the newer revision N+1 value.

#### Scenario: Failed or cancelled search does not become applied
- **GIVEN** committed query A and its rows are displayed
- **WHEN** explicit query B fails or is cancelled
- **THEN** A and its rows remain committed, B remains available as draft, pending state clears, and a truthful error is shown.

#### Scenario: History restoration resets search from the server
- **WHEN** browser history or an external full navigation restores server query A
- **THEN** both draft and committed state synchronize to A and old suggestions are invalidated
- **AND** an ordinary partial poll does not perform that reset.

### Requirement: Explicit search clear is distinct from all-filter reset

The search X SHALL be an explicit search-removal action, not an input event. It SHALL be visible whenever either draft or committed search is nonempty, clear the draft, dismiss/invalidate suggestions, and return focus to the input. If committed or pending search is nonempty, it SHALL submit removal immediately while retaining the page's other filters. If only uncommitted draft text exists and no request must be superseded, it SHALL clear locally without a redundant hub request. The existing Reset/Clear All Filters action SHALL remain separate and retain its page-defined all-filter behavior.

#### Scenario: Clear applied search and retain other filters
- **GIVEN** search A is committed with other filters active
- **WHEN** the actor activates X
- **THEN** the page submits an empty search and preserves the other filters
- **AND** focus returns to the input.

#### Scenario: Clear draft-only text without a request
- **GIVEN** committed search is empty and only a draft is nonempty
- **WHEN** the actor activates X
- **THEN** the draft is cleared and suggestions dismissed without a redundant hub request.

#### Scenario: Clear all remains distinct
- **WHEN** the actor activates Reset/Clear All Filters
- **THEN** the existing page behavior clears all of its filters rather than acting as search X.

### Requirement: Manual-selection combobox, IME, and single Enter ownership

The dropdown SHALL use the WAI-ARIA manual-selection combobox/listbox pattern and retain DOM focus in the input. Options, including the free-text fallback labeled `Filter sessions matching ‘{q}’`, SHALL have stable unique IDs, `role="option"`, and `aria-selected`; non-option loading/empty/error/invalid/truncation messages SHALL be announced accessibly but not selectable. The fallback SHALL remain selectable during suggestion-service failure while the page/session still permits hub filtering. `aria-activedescendant` SHALL be absent while closed, loading, invalidated, or without a current active option. Arrow selection SHALL never edit draft text; no option SHALL auto-activate on response. While `event.isComposing` is true, handlers SHALL not intercept Enter or arrows. One Enter handler SHALL own the action and prevent default only when handling that action. Option activation and clear SHALL NOT trigger another bubbled input/change submission. Tab/Shift+Tab SHALL retain normal browser focus movement without selection. The input SHALL have an accessible label and the explicit clear control an accessible `Clear search` label; native search cancellation SHALL not provide a competing clear path.

#### Scenario: Arrow navigation retains input focus
- **WHEN** the actor uses ArrowDown from no selection, then advances, or uses ArrowUp
- **THEN** the current option and `aria-selected`/`aria-activedescendant` follow the manual-selection boundaries
- **AND** DOM focus remains in the input and input text is unchanged.

#### Scenario: IME composition is not an activation
- **GIVEN** the input is composing and `event.isComposing` is true
- **WHEN** Enter or an arrow key is used
- **THEN** no suggestion activation or table submission is intercepted.

#### Scenario: Escape and Tab do not commit
- **WHEN** the actor presses Escape, Tab, or Shift+Tab
- **THEN** the popup closes without clearing the draft, submitting a filter, or navigating
- **AND** Tab follows normal focus movement.

#### Scenario: Action cues expose different consequences
- **WHEN** examinee and session options are displayed
- **THEN** the accessible presentation distinguishes “Open examinee” from “Filter sessions”.

#### Scenario: Fallback remains actionable when suggestions fail
- **GIVEN** the suggestion service is unavailable and the page/session still permits hub filtering
- **WHEN** the actor opens the suggestion interaction
- **THEN** the selectable fallback remains available with the current captured query
- **AND** activating it submits a hub filter rather than navigating to a session roster.

### Requirement: Suggestion context generation and dismissal ownership

Suggestion results and selectable options SHALL be owned by the trimmed query, domain, academic cycle, tab, date, room, principal/workspace context key, and request generation. Context changes SHALL invalidate options and abort prior work. The client SHALL recheck generation/current context before accepting a response and after JSON parsing; abort alone is insufficient. Escape, Tab, outside click, selection, explicit clear, and blur SHALL dismiss and invalidate pending work so late results cannot repopulate options, change current status, reactivate an old option, or reopen the popup. Blur handling SHALL cover the input and popup so pointer activation is not lost before click.

#### Scenario: Context change fences old response
- **GIVEN** a suggestion request is in flight
- **WHEN** query, domain, cycle, tab, date, room, principal, workspace, or request generation changes
- **THEN** the old result and option cannot become current or be activated, including after JSON parsing.

#### Scenario: Dismissal fences late response
- **GIVEN** a suggestion request is in flight
- **WHEN** the actor dismisses by Escape, Tab, outside click, or blur
- **THEN** the popup remains closed when that request later completes
- **AND** the draft and committed values remain unchanged.

### Requirement: Stable monitoring rows during search interaction

Monitoring table polling SHALL not replace displayed rows while the actor is composing, actively searching, or inspecting the popup. Pausing scheduled polls SHALL also fence an already-running poll from replacing rows or superseding a newer explicit filter result; stopping the polling schedule alone SHALL NOT be treated as cancelling in-flight work. Polling SHALL resume after dismissal/blur or completion of the explicit action using committed URL state. Ordinary poll props SHALL not reset the draft, and polling SHALL NOT hide denied or session-invalid security transitions.

#### Scenario: Poll cannot replace rows during active interaction
- **GIVEN** monitoring polling is scheduled or already in flight
- **WHEN** the actor is composing, searching, or inspecting suggestions
- **THEN** no poll response replaces the table during that interaction
- **AND** later polling resumes from the committed search after dismissal or action completion.

#### Scenario: Polling preserves security transitions
- **WHEN** an authorization denial or invalid session occurs during refresh
- **THEN** the page surfaces that security transition rather than suppressing it to preserve the table.

### Requirement: Scheduling lookup is distinct from monitoring

The explicitly requested scheduling realignment in design §0.5 supersedes the earlier prerequisite prohibition. Scheduling SHALL use the distinct `scheduling` context and the selected-cycle, schedule-capability-only, lifecycle/status, destination-focus, and audit contracts above. This does not broaden monitoring or alter grading scope; implementation and acceptance remain unverified until their tasks are completed.

#### Scenario: Draft scheduling matches do not broaden monitoring
- **GIVEN** Celia has an active assignment in a draft session in the selected institution-owned cycle
- **WHEN** authorized staff request `scheduling` suggestions for her name prefix
- **THEN** her scheduling detail destination may be returned
- **AND** the same draft parent remains excluded from `monitoring` suggestions.

### Requirement: Rendered-row focus and reduced motion

The focus helper SHALL wait for the validated roster row to render, center it, and apply a 1.2-second outline highlight without data mutation or focus theft. Reduced-motion users SHALL receive nonanimated scrolling and a static border. Absent targets and no-focus navigation SHALL not highlight unrelated rows.

#### Scenario: Authorized target is rendered
- **WHEN** a validated focus target is present in the destination roster
- **THEN** its rendered row is centered and highlighted after rendering
- **AND** under prefers-reduced-motion the effect remains static and nonanimated.

#### Scenario: No valid focus target
- **WHEN** navigation has no focus target or the target is absent from the authorized rendered roster
- **THEN** no other row is highlighted and no additional unauthorized lookup occurs.
