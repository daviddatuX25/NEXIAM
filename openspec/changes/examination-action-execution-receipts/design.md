## Context

The examination actor and booking rules are already decided and implemented; this change must preserve them rather than reopen them.

- Founder decision D-016 makes Test Administrator a capability set, not a separate Spatie role. Guidance Counselors hold it inherently; Guidance Clerks and Guidance Support Staff receive it through approved Guidance delegation. Exam-session pages and Xiam use the same `guidance.exam.schedule` capability (`CapabilityCatalog::examSessionManagementCapabilities()`), and Registrar does not receive that key by default.
- Founder decision D-088, Option A, uses `ExamSession.booking_mode`: `staff_only` is the default; an authorized Test Administrator opens reservation; an accepted applicant can reserve an available session while it is open; closing prevents new reservations. Staff may assign unassigned applicants while open, but cannot silently overwrite an active assignment.
- The applicant schedule resolves the authenticated applicant's own attempt. `ApplicantScope`, the shared calendar Query, and `ReservationGuard` enforce ownership, accepted eligibility, same-cycle/open-session rules, capacity, and one active assignment. Existing staff routes and the Xiam gateway use the Test Administrator capability; the Xiam applicant handler checks own-attempt scope before the Action.

The missing behavior is narrower: the four ordinary Actions do not persist the server-created Xiam execution ID or an Action-owned safe result. `ProposalService` has a proposal-level receipt, and state-matching recovery was removed. The Action Core ledger's `UNPROVEN` labels describe Action-level receipt/target-bound replay evidence; they do not mean the Test Administrator role or applicant booking policy is undecided.

## Goals / Non-Goals

**Goals:**

- Persist the server-created Xiam execution identity in an Examination-owned receipt atomically with each supported Action's domain mutation, audit evidence, and database notification intent.
- Return the original safe result for an exact replay; reject execution-identity reuse with a different actor, action, target, digest, or normalized command fingerprint.
- Recover an interrupted Xiam proposal only by rerunning through the existing gateway and returning an exact Action receipt; never infer ownership from current domain rows.
- Preserve D-016, D-088, the existing `guidance.exam.schedule` gate, applicant-own-attempt check, human pages, routes, and direct applicant idempotency-key behavior.

**Non-Goals:**

- Redefine RBAC, introduce a new role, change the Test Administrator capability set, or change when applicants may book.
- Add a new office/institution/session authorization policy or move all existing human authorization out of route/controller adapters.
- Change human page layout or add receipts to other domains or unrelated Examination Actions.
- Backfill Action receipts from existing session, assignment, or proposal state.

## Decisions

1. **Carry identity only through server-confirmed Xiam execution.** `InvocationContext` already carries the proposal's server-created `executionId` and canonical digest. The gateway creates a typed Examination execution identity after schema validation and only for the four supported command IDs. The tool schema, browser, provider, and proposal command fields cannot supply it. Human callers keep the current Action signatures and receive no synthetic Xiam identity.

2. **Preserve existing authorization gates.** The gateway continues to check actor identity, active staff status, emergency stop, mode, TaskGrant target when present, and the same application capability used by the page. The applicant handler continues to check `ApplicantScope::attemptBelongsToUser`; the human reservation controller keeps its own check. Receipt lookup happens only after these existing gates/preflights, so a receipt never grants permission or bypasses D-016/D-088 behavior. This change does not create a second authorization matrix.

3. **Persist one Examination-owned receipt per execution ID.** Use an additive table with a unique execution ID and fields for action key, actor ID, complete target identifiers, canonical proposal digest, normalized command fingerprint, allowlisted safe result, and completion time. The execution ID is globally unique in `xiam_proposals` and therefore can be unique in the domain receipt table.

4. **Keep receipt and Action effects in one transaction.** Claim and complete the receipt inside the same database transaction as the Action state change, audit, and database notification intent. The synchronous Actions need no durable `started` lease: the claim row is uncommitted while work is in progress, and a thrown error rolls it back. PostgreSQL's unique execution-ID constraint serializes concurrent duplicates; an exact contender returns the committed safe result, and any mismatch conflicts. `ReserveExamSlot`'s receipt transaction encompasses `ReservationGuard` and its after-commit notification dispatch.

5. **Replay the stored result, not current state.** Each Action exposes a confirmed execution path that checks the receipt before re-running business preconditions, allowing an exact retry after the first command changed version or booking state. A new execution still runs the Action's current invariant checks. A matching receipt returns its allowlisted result with no second mutation, audit, or notification intent. `ProposalService` continues to invoke `AssistantToolGateway`; if the proposal remains `executing` without a proposal receipt, the handler's Action receipt replay supplies the original result. No direct state matching or capability-specific heuristic returns.

6. **Store no inferred or provider data.** Existing executed Xiam proposals continue to use their proposal receipt. No domain rows are used to backfill receipts. Action results are small action-specific projections; provider arguments/results and raw exception text are not copied.

## Risks / Trade-offs

- **[Preflight rejects an exact retry after the command changed version/state]** → Check an exact Action receipt after the gateway's existing actor/capability/TaskGrant and applicant-own-attempt gates, but before version/booking preflight. If no receipt exists, run the normal preflight and Action invariants.
- **[Concurrent confirmations race on one execution ID]** → Enforce a PostgreSQL unique constraint and lock/read the existing receipt inside the Action transaction; test duplicate and mismatched execution IDs.
- **[Receipt and domain writes use different transaction boundaries]** → Keep claim, Action writes, audit, notification intent, and completion on the same connection and transaction; prove rollback and after-commit behavior.
- **[A stale `executing` proposal has no Action receipt]** → Retry through the gateway; if no exact receipt exists, execute only if the existing Action invariants still pass. Never infer success from matching current session or assignment state.
- **[Receipt data contains more than the caller needs]** → Persist only the action-specific safe result projection, not arbitrary tool input, provider data, or exception text.

## Migration Plan

1. Add the receipt table and typed contract. Do not backfill from existing sessions, assignments, or proposal state.
2. Integrate the four Actions and Xiam handlers/gateway using the existing authorization and booking rules. Human routes and their request behavior remain unchanged.
3. Keep proposal confirmation's existing human-confirmation gate and same outer transaction; settle the Xiam proposal receipt from the Action result.
4. Run focused Compose/PostgreSQL coverage for exact replay, identity mismatch, existing capability/ownership denials, rollback, concurrent claim, and single audit/notification intent.
5. Once receipts exist, roll back application code without dropping receipt data. A destructive migration rollback erases idempotency evidence; use a forward fix after first use.

## Open Questions

None for the Test Administrator capability or applicant booking flow. D-016 and D-088 are the authority; this change preserves them. New authorization or booking policy is out of scope.