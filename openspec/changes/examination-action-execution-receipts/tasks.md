## 1. Preserve the established exam authority

- [x] 1.1 Confirm D-016 Test Administrator capability membership and the shared `guidance.exam.schedule` page/Xiam gate; do not add a role or capability.
- [x] 1.2 Confirm D-088 `booking_mode`, applicant-owned accepted attempt, same-cycle, eligibility, capacity, and active-assignment behavior; keep the existing controller, handler, calendar Query, and `ReservationGuard` gates.

## 2. Add Examination-owned receipt persistence

- [x] 2.1 Add a typed server-only execution identity and an Examination-owned receipt table/store with a unique execution ID, action, actor, complete target set, proposal digest, normalized request fingerprint, allowlisted safe result, and completion time.
- [x] 2.2 Implement exact-match receipt replay and mismatch conflict handling inside the Action transaction; use the database unique constraint for concurrent claims and roll back incomplete receipts on failure.

## 3. Integrate the four Actions and Xiam handlers

- [x] 3.1 Pass the server-created identity from confirmed `InvocationContext` through `AssistantToolGateway` and the four matching handlers after input validation; never accept it from tool input, browser state, or model output.
- [x] 3.2 Integrate receipts into `OpenExamSessionReservation`, `AssignApplicantToExamSession`, and `PublishExamSession`; exact receipt replay must run after existing gateway capability/TaskGrant checks and before stale-state preflight.
- [x] 3.3 Integrate receipts into `ReserveExamSlot` after its existing applicant-own-attempt check; keep the existing human idempotency key separate from the Xiam execution ID.
- [x] 3.4 Keep receipt, domain write, audit evidence, and notification intent atomic; preserve after-commit notification dispatch and existing human Action callers.
- [x] 3.5 Return the stored action-specific safe result from exact replay; preserve existing Test Administrator and applicant booking gates without changing role or booking policy.

## 4. Recover confirmed proposals from Action receipts

- [x] 4.1 Keep `ProposalService` confirmation behind `AssistantToolGateway`; when an `executing` proposal has no proposal receipt, allow the handler's exact Action receipt replay to settle it.
- [x] 4.2 Reject missing or mismatched Action receipts without inferring success from current sessions or assignments; preserve the existing human-confirmation gate.

## 5. Verify and hand off

- [x] 5.1 Add focused Compose/PostgreSQL coverage for exact replay, action/actor/target/fingerprint mismatch, existing capability and applicant-ownership denials, rollback, concurrent duplicate confirmation, and single audit/notification effects.
- [x] 5.2 Run the focused Examination/Xiam tests and exercise a confirmed replay through the Compose runtime; record observed output.
- [x] 5.3 Update the Action Core ledger, this change's HANDOFF, the Xiam HANDOFF, and the master checkpoint with the existing D-016/D-088 authority, seed/reset commands, demo logins, feature URLs, and verified evidence before marking the feature cut shipped.
