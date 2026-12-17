## Why

The existing Greenfield Exam Session detail page already supports individual applicant selection, page-scoped Select All, Assign Selected, and Reassign Selected. However, it omits the visible selected-count and Clear selection controls that were present in the legacy available-applicant bulk-assignment flow. This makes multi-page selection harder to inspect and reset, and can make the controls appear absent when the user has selected rows.

## What Changes

- Add an explicit selected-count indicator and accessible Clear selection action to the manual exam-session assignment and reassignment selection groups.
- Preserve existing page-scoped Select All semantics and server-owned eligibility, authorization, concurrency, and assignment Actions.
- Do not add candidate-level checkboxes to Auto-Distribute. Its approved plan is based on the complete server-derived eligible pool; changing it to a staff-selected subset requires a separate business decision and contract update.

## Capabilities

### Modified Capabilities
- `exam-session-applicant-selection-feedback`: make current manual assignment and reassignment selections visible and reversible before submission without changing assignment semantics.

## Impact

- `system/resources/js/Pages/Examination/Show.svelte` only; no routes, request contracts, domain Actions, or database changes.
- Legacy UX evidence: `legacy_codebase/application/resources/js/Pages/Admin/TestScheduling/Show.svelte` selected count and Clear selection in the Available applicants bulk-assign section.
- Target authority remains `guidance.exam.schedule`; manual assignment/reassignment server checks remain unchanged.
- Browser acceptance on an eligible draft session verifies select, clear, page navigation, and unchanged assignment state until Assign selected is explicitly activated.