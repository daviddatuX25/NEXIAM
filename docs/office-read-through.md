# NEXIAM Office Read-through Guide

## The short answer

Bring three things:

1. **Requirements brief** — what the office process becomes and why.
2. **Decision matrix** — what changes, who owns the decision, and what still needs confirmation.
3. **Low-fidelity wireframe packet** — the screen-by-screen flow to review with the client.

Open the live project status page before leaving: **`/foundation/status`**. It shows the current system boundary, completed work, remaining tracked tasks, and the next interview as an open item.

## Suggested meeting order

### 1. Align on the system vision — 5 minutes

Say:

> NEXIAM keeps the office responsibilities, but gives every important applicant, consultation, examination, grading, and release handoff a visible status, owner, next action, and evidence trail.

Do not start with buttons or colors. Confirm that the office recognizes the process.

### 2. Read the requirements brief — 10 minutes

Open `docs/requirements-gathering/requirements-and-interview-brief.md` and cover:

- the first-session process recap;
- the digital process changes;
- the role-specific responsibilities; and
- the Chapter 3 working completion.

Ask only the eight validation questions at the end if time is limited.

### 3. Validate the decision matrix — 15 minutes

Open `docs/requirements-gathering/process-decision-matrix.md`.

For every row that is wrong or incomplete, record:

| Field | Example |
|---|---|
| Matrix ID | B3 |
| Office wording | “Invitation-only for examination” |
| Correct owner | Guidance Office |
| Required state or reason | Booking policy |
| Follow-up owner/date | Name + date |

### 4. Review the low-fi wireframes — 20 minutes

Open `docs/user-design/session-1-wireframe-packet.md` or `/capstone-wireframe-review.html` and walk WF-01 through WF-10. Ask the client to mark:

- missing steps;
- confusing words;
- wrong role ownership;
- missing exception states; and
- information they need before taking action.

The existing product UI is not changed during this review. The packet is the safe discussion surface.

### 5. Show the component language — 5 minutes

Open **`/ui-kit`** after the process review. Use it to discuss button labels, badges, tables, forms, dialogs, navigation, and responsive behavior. Do not let visual preference override an agreed workflow or authority rule.

### 6. Close the meeting — 5 minutes

Confirm:

- which matrix rows are accepted;
- which wireframe corrections are accepted;
- who owns unresolved decisions;
- the date of the next interview/follow-up; and
- which items may move into the product backlog.

The next interview stays open in the task interface until the client validation is recorded.

## What to bring back

- Client-marked wireframe photo or scan.
- Corrected decision matrix rows.
- Vocabulary changes.
- Policy exceptions and approval rules.
- Follow-up owner and due date.
- Confirmation of Chapter 3 evidence used in the capstone draft.

## Deliverable map

| Deliverable | Location | Status |
|---|---|---|
| First-session recap and second-session preparation | `docs/requirements-gathering/requirements-and-interview-brief.md` | Ready |
| Process and decision matrix | `docs/requirements-gathering/process-decision-matrix.md` | Ready for client validation |
| Requirements task list | `docs/requirements-gathering/tasks.md` | Next interview open |
| Session 1 wireframe packet | `docs/user-design/session-1-wireframe-packet.md` | Ready |
| User design task list | `docs/user-design/tasks.md` | Client review open |
| Browser wireframe packet | `/capstone-wireframe-review.html` | Ready |
| Existing component gallery | `/ui-kit` | Existing |
| Live implementation status | `/foundation/status` | Ready |
