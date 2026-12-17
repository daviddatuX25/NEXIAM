# Proposal: Instant Session Search Suggestions & Examinee Lookup

## Why

Staff need to find an examinee or a session from the existing exam hubs without typing into a field that silently changes the table. Suggestions must remain a separate protected read; the table changes only after an explicit filter action.

## What Changes

- Provide debounced, bounded suggestions for examinee reference/name and session-code/room matches after two or more trimmed characters.
- Keep the input draft separate from the last server-accepted table search. Typing, paste, deletion, and IME composition do not submit or locally filter the table.
 - Activating an examinee suggestion navigates once to its server-authored, freshly authorized destination. Monitoring and scheduling focus an assignment; grading focus remains an attempt. The destination validates membership and, for scheduling, reveals and focuses the assigned-roster row.
 - Activating a session suggestion, including a session found through its room, submits that session's `session_code` to the current hub's search and stays on that hub. It does not open the session roster.
 - Provide a selectable free-text fallback and explicit Enter and clear-search actions. Keep clear-search distinct from Reset/Clear All Filters.
 - Preserve monitoring and grading authorization, workspace, cycle, audit, DTO, and destination contracts. Add a separately traced scheduling management lookup under the schedule capability, with an institution-owned explicitly selected cycle and its own lifecycle, filters, focus, and audit semantics; this does not widen monitoring authorization or change grading eligibility.
 - Specify manual-selection combobox behavior, stale-response/dismissal ownership, truthful commit recovery, and stable monitoring rows during active search interaction.
 - Keep existing roster focus behavior: center the authorized target and show a 1.2-second outline with reduced-motion support.

## Capabilities

### New Capabilities

- `session-search-suggestions`: Bounded, authorized suggestions and explicit draft-to-commit behavior for the current exam hubs.

### Modified Capabilities

None.

## Current Coverage and Prerequisites

The current source mounts the dropdown in two Examination index pages. `Assessment/Grading.svelte` does not mount it; the grading destination URL in the backend contract is not evidence of a grading-hub integration. Existing tests provide limited endpoint and focus-helper coverage, not rendered combobox or full interaction-matrix proof.

The previous scheduling prerequisite prohibition is superseded only for the scheduling realignment explicitly requested for this change and traced in design §0.5 and §1–3. It does not assert that scheduling integration or acceptance is already verified. Grading remains a separate, unimplemented hub integration; its acceptance tasks stay open.
