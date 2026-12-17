## Why

Xiam confirmation currently stores a proposal-level receipt, while the ordinary examination Actions do not persist the preallocated Xiam execution identity. Matching a live session or assignment to an interrupted proposal is not proof that this execution caused the state change; that heuristic has been removed. The active Action/Query ledger holds these Xiam mutations until the Action itself owns resource-scoped, crash-recoverable receipts.

## What Changes

- Add an Examination-owned execution-receipt contract for the four currently Xiam-proposable Actions: open reservation, assign applicant, publish session, and reserve applicant slot.
- Pass the server-created execution identity from the Xiam proposal confirmation context into the ordinary Action. The model, browser, and tool input schema cannot choose or override it.
- Preserve the approved existing actor and booking rules: staff scheduling remains gated by the Test Administrator `guidance.exam.schedule` capability; applicants may reserve their own accepted attempt only while the session booking mode is open. This change adds receipts, not a new RBAC or booking policy.
- Return the stored safe result for an exact replay; reject reuse of an execution identity with a different action, actor, target, or fingerprint. Recovery must consult the Action receipt, never infer ownership from matching live rows.
- Replays must pass through the existing capability, applicant-ownership, and TaskGrant checks before an Action receipt is returned.
- Keep the existing human pages, routes, and interaction layout unchanged. Human callers that do not provide an Xiam execution identity retain their existing request contract.
- Update Xiam confirmation to settle/recover its proposal receipt from the Action receipt and preserve the existing human-confirmation gate.

## Capabilities

### New Capabilities
- `examination-action-execution-receipts`: Action-owned execution identity and replay receipts for Xiam-proposable examination mutations under the existing Test Administrator and applicant booking rules.

### Modified Capabilities
- None. Existing Xiam proposal confirmation remains human-confirmed; this change supplies the ordinary examination Action receipt contract it depends on.

## Impact

- Examination Actions: `OpenExamSessionReservation`, `AssignApplicantToExamSession`, `PublishExamSession`, and `ReserveExamSlot`.
- Xiam proposal execution adapters: the four corresponding handlers, `AssistantToolGateway`, and `ProposalService` receipt settlement/recovery.
- Examination-owned receipt model/migration and audit/notification transaction boundaries.
- Focused Compose PostgreSQL/Pest coverage for exact replay, fingerprint conflict, actor/target scope, failure rollback, concurrent confirmation, and notification/audit uniqueness.
- Legacy-to-target references: `docs/legacy-reference/11-exam-scheduling-trace.md` SCH-01–05 and SCH-07/08; E2-S06; P-EXM-02 and P-APP-03; Action Core use-case ledger rows for assignment, reservation, and publication.
