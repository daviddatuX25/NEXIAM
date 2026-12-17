## Context

The sessions index at `/exams/sessions` presents exam sessions in table and card forms but has no single session-level multi-select contract for applying repeated actions. The UI Lab card presentation is visually dense. Session publication readiness and state transitions already belong to existing domain Actions; bulk endpoints must orchestrate these authorities rather than create a parallel write path. All staff session operations use `CapabilityCatalog::GUIDANCE_EXAM_SCHEDULE` as the decision capability.

## Goals / Non-Goals

**Goals:**
- Give table rows and cards the same persistent-in-view selected-session set and selection controls.
- Apply bulk operations to explicitly selected IDs, communicate partial results, and preserve existing session invariants.
- Improve card scanability and responsive layout while keeping the selection/action context visible.
- Keep authorization and state decisions server-side.

**Non-Goals:**
- Change single-session behavior, publication policy, booking-mode semantics, cancellation policy, or schema.
- Add select-all-across-pages semantics, background jobs, a new domain Action, or client-side authorization.
- Treat browser selection as evidence of authorization or eligibility.

## Decisions

### Session selection is one shared set

The page owns `selectedSessionIds` as the canonical selection state. The table and cards read and update this same set; switching presentation modes does not discard selections. Selecting/deselecting one item adds/removes its session ID. A visible selected count and clear-selection affordance make the current state explicit. Selection is a UI convenience only: bulk requests submit IDs and the server resolves authorization/current state.

Select-all semantics are limited to the currently loaded/displayed sessions; it must not imply selecting unseen sessions on other server pages. If the page changes filters or replaces the loaded result set, retain selected IDs until cleared or submitted, and display the count consistently. The server still validates submitted IDs as existing integer session identifiers.

### Bulk endpoint boundary

Use `BulkExamSessionActionRequest` under `app/Http/Requests/Examination/` for the shared request shape: `session_ids` is a required non-empty array of existing integer IDs; optional `booking_mode` is limited to `open_for_reservation` or `staff_only`; optional `reason` is at most 500 characters. Controller methods live in `ExamSessionController.php`; authenticated exam scheduling routes remain in the existing route group. Every endpoint checks the `guidance.exam.schedule` capability through the approved authorization authority.

Each endpoint handles only the operation named by its route. It calls existing authoritative Actions for state transitions and returns a user-readable summary; it does not mutate session status directly in the controller. Selection IDs are individually resolved server-side and stale/ineligible state is handled safely. No database schema changes are required.

### Bulk Publish preflight and partial summary

For each selected session, evaluate the existing publication preflight using the same material-routed readiness contract used by the single-session publish flow. Only draft sessions are candidates. Invoke the existing publish Action for sessions that pass preflight; do not bypass its locked invariant checks, version/fingerprint safeguards, audit, or transaction boundary. A preflight failure, non-draft status, or caught `RuntimeException` Action failure skips that session without preventing independent eligible sessions from being attempted. A failure must leave the affected session unmodified according to the Action's atomicity guarantees.

The response reports how many sessions published and how many were skipped, with skip reasons summarized by reason/count. The success message is `N sessions published.` when all selected candidates publish; when any are skipped it is `N sessions published; M skipped: <reason summary>.` The page presents this as truthful partial feedback and does not imply that every selected session published. Existing publication post-commit behavior remains owned by the Action.

### Bulk Booking Mode uses explicit target mode

The UI offers the two valid destination modes, `open_for_reservation` and `staff_only`; the request expresses the chosen target, not a server-inferred toggle. The server updates only selected sessions using the existing booking-mode field semantics and reports `N sessions updated to <mode>.` Repeating a target is therefore idempotent at the desired-state level. Do not silently map unknown values or infer the target from a mixed selection.

### Bulk Cancel requires audited reason

The user must enter a nonblank cancellation reason before submitting the bulk-cancel action. The request accepts an optional reason (maximum 500 characters) because the endpoint's established server contract supplies `Bulk cancelled by administrator` when omitted; the UI must collect and send the reason for this user flow. The controller calls `CancelExamSession` individually with each session's current version and the supplied reason. This preserves the existing command's transaction, audit, and transition rules. Report the cancelled count; surface per-session failures rather than claiming those sessions cancelled. A single failure must not falsely count as success for that session.

### UI Lab card redesign

Use the established craft-card visual treatment rather than adding a new design system. Cards emphasize session identity/status and a small, clean set of useful metrics; avoid duplicative labels and dense metadata blocks. Lay cards out using `grid-cols-1 md:grid-cols-2 xl:grid-cols-3`. Each card has an accessible checkbox/selection control with a clear session-specific label. The floating action bar appears when the selection is nonempty, exposes selected count and available bulk actions, and remains usable at narrow widths without obscuring essential content. Selection and action state are shared with the table view.

## Risks / Trade-offs

- A large selection results in sequential authoritative Action calls and may take longer than one-session work. This cut favors existing correctness and auditable per-session transitions over a new bulk transaction model.
- Per-session publication races can occur after preflight; the publish Action remains final authority and such failures must be summarized as skipped.
- IDs retained across filtering may refer to sessions no longer visible. The selected count/clear control must remain apparent, and server validation/current-state handling must not trust stale client state.
- Cancellation UI requires an explicit reason even though the endpoint accepts an omitted reason for compatibility; the displayed flow must not quietly submit the fallback.
- Responsive floating action controls need keyboard, focus, and screen-reader treatment so they do not obscure cards or become unreachable on mobile.

### Backend feedback recovery — founder request 2026-10-15

Preserve the existing list, selection and reason-dialog shape. Legacy `legacy_codebase/application/resources/js/Components/ToastManager.svelte` is evidence for flash-to-toast interaction (PRESERVE); greenfield Inertia 3 event handling is REWRITE. Existing bulk task 2.3 and GF-22 error/conflict/success states own this repair; authorization, Action transactions, version checks, audit and after-commit effects are unchanged.

The shared `ToastManager` must announce actual Inertia validation-event messages, including FormRequest and controller `withErrors()` failures, while retaining inline field errors. Consume events, not persistent page errors, so navigation does not replay stale failures; unregister on unmount and use existing store deduplication. This shared correction applies to existing consumers without changing their validation or permissions.

Exam bulk cancellation and booking mode must preserve per-session rejection reasons. All-rejected results use error flash; mixed results use warning flash; full success keeps status flash. Bulk publication uses the same severity contract. Never report a rejected operation as successful. Request validation failure retains cancellation dialog text and selected IDs; accepted bulk responses retain the established selection-clearing behavior.

Given a completed session, when bulk cancellation is attempted, then the session remains completed and an error toast includes its code and backend reason. Given mixed eligible and rejected sessions, then independent eligible changes succeed and a warning includes actual success/skipped counts and reasons. Given invalid form data, then an error toast announces the backend validation message and the cancellation input remains available to correct.
