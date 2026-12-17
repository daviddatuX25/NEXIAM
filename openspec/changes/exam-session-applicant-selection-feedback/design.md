## Context

Legacy `Admin/TestScheduling/Show.svelte` exposes an Available applicants bulk assignment area with row checkboxes, Select All, a selected-count label, and Clear selection. Greenfield `Examination/Show.svelte` already has checkboxes, a Select All checkbox explicitly scoped to the current page, Assign selected, and Reassign selected. It lacks a visible selected count and a direct reset affordance.

The current session-detail query supplies accepted applicants in the session cycle without an active assignment, capped at 200. Server authorization and `AssignmentInvariant` remain authoritative. The selection set is presentation state only until the existing assignment or reassignment command is invoked.

## Decisions

1. **Add visible count and Clear selection actions for both existing selection sets.** The available-applicant set drives Assign selected; the assigned-roster set drives Reassign selected.
2. **Clear affects the full in-memory selection set, including selections made on earlier pages or filters.** It performs no request and creates no domain mutation.
3. **Keep Select All page-scoped.** The checkbox's current accessible label already says “Select all ... on this page”; do not change the 10-row pagination or imply that the 200-row query cap is the entire institutional pool.
4. **No change to assignment command execution.** Existing routes, FormRequests, Actions, transaction boundaries, audits, notifications, and typed conflicts remain unchanged.
5. **Auto-Distribute candidate selection is out of scope.** That flow's OpenSpec requires a complete server-derived pool fingerprint and atomic reviewed plan. Candidate-level subset selection needs a separate decision about excluded candidates, continuous assignment, remainder, and stale/newly eligible candidates.

## Page States

- No selection: selected-count and Clear selection are absent; existing bulk action remains disabled.
- One or more selected: count and Clear selection are visible; existing bulk action shows the selected count.
- After Clear selection: all row checkboxes and page-select state return to unselected; the bulk action is disabled.
- Completed/cancelled session: existing selection controls remain hidden as before.

## Authorization and Safety

No client-side selection grants authority. GET session detail and assignment/reassignment POST routes continue to require `guidance.exam.schedule`; each existing Action revalidates actor, session state, cycle, applicant eligibility, active assignment, and capacity. Clearing selection changes no server state. This work does not modify Exam Monitoring attendance/submission handling.

## Acceptance

1. On a draft session with eligible available applicants, selecting rows exposes a truthful count and Clear selection. Clearing removes all selected IDs without posting an assignment request.
2. Selecting assigned rows exposes the same reset affordance for Reassign selected; clearing leaves the roster unchanged.
3. Select All remains limited to the current page, as its label states.
4. Completed/cancelled sessions keep their current controls hidden.
5. Browser acceptance exercises both selection groups without invoking write commands; existing assignment endpoints and tests remain unchanged.