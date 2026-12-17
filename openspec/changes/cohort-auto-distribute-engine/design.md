## Context

Exam and consultation assignment currently have single-applicant Actions that lock one session and one attempt, validate eligibility, count active assignments, and record an audit event. The scheduling index has no safe cohort operation, while the UI Lab prototype now shows a staff modal with pool counts, target sessions, sorting, packing, preview, and continuous auto-assign.

Several concurrent changes touch the same state: seating/material publication freezes spatial rosters; dynamic ingestion may create assignments during import; applicant self-reservation owns open reservation sessions; result-sheet work changes the result-document preparation path; monitoring and OMR consume published assignment/seating invariants. This change must therefore define a narrow assignment-planning boundary rather than treat all non-terminal sessions as interchangeable.

## Goals / Non-Goals

**Goals:**

- Make batch assignment deterministic, reviewable, atomic, and safe under repeated or concurrent requests.
- Keep all candidates and target sessions inside one academic cycle.
- Restrict automated assignment to unpublished, staff-only sessions so publication, applicant notices, spatial seating, and self-service reservation remain separate authorities.
- Reuse the eligibility/capacity invariants of existing assignment Actions without performing hundreds of nested transactions and global audit-chain writes.
- Make preview and commit refer to one server-generated plan and reject stale execution.
- Apply the same allocator to exam acceptance and consultation result readiness without introducing a new listener architecture.
- Preserve assignment history and distinguish execution origin without corrupting the existing `source` meaning.

**Non-Goals:**

- Assigning into published, in-progress, completed, cancelled, or reservation-open sessions.
- Creating or changing seating arrangements, session seats, material snapshots, monitoring rosters, OMR scoring, or applicant-facing schedule notices.
- Replacing the dynamic-ingestion/import assignment path; it must coordinate through the shared invariant boundary.
- Configurable notification thresholds, arbitrary staff-defined session priority, or a general-purpose workflow engine.
- Changing the signatures or external behavior of existing single-assignment controller routes.

## Decisions

### 1. Draft staff-only target contract

A target is eligible only when it has:

- the requested academic cycle;
- `status = draft`;
- `booking_mode = staff_only`;
- a valid active room; and
- positive remaining capacity under lock.

The same contract applies to batch and continuous modes. Published sessions are deliberately excluded because spatial publication may already have materialized a fixed seat manifest and applicant notifications; a late assignment would require a separate seating and notification policy.

### 2. One server-generated plan for preview and commit

Preview accepts the academic cycle, target session IDs, sort strategy, and packing strategy. The server acquires a transaction-scoped planning mutex keyed by domain plus academic cycle, then:

1. validates capability and target eligibility;
2. locks target sessions in ascending ID order for planning;
3. queries the same-cycle eligible pool;
4. orders candidates with canonical keys;
5. calculates the assignment mapping and remainder;
6. returns target session IDs plus versions, the candidate-pool fingerprint, and a plan hash.

The fingerprint contains the cycle/domain, candidate IDs, eligibility timestamps, normalized ordering fields, program/strand keys, active-assignment state, target IDs, target versions, remaining capacities, and strategy/packing inputs. Eligibility producers (acceptance, result-document readiness, import assignment, and reconsideration cleanup) acquire the same planning mutex around changes that affect this fingerprint.

Commit receives the exact plan hash and expected session versions. It repeats authorization and eligibility checks, acquires the same mutex, locks the same target sessions and candidates in the same order, verifies versions/fingerprint, recalculates from locked state, and either commits the expected mapping or returns a stale-plan conflict. The preview is therefore not an authority that can drift silently. PostgreSQL uses a transaction-scoped advisory lock; supported non-PostgreSQL test drivers provide an equivalent serialized test lock or run the concurrency contract against PostgreSQL.

### 3. Canonical ordering and packing

Candidate order is:

- `fcfs`: accepted timestamp ascending for exams; for consultations, `result_ready_at = max(grading finalized_at, exact current ready-result-document created_at, current confirmed physical-print receipt confirmed_at)`, then admission-attempt ID ascending;
- `alphabetical`: normalized last name ascending, normalized first name ascending, admission-attempt ID ascending;
- `program`: normalized program/strand key ascending, then the FCFS keys.

Consultation candidate eligibility is stricter than the broad `AttemptResultReadiness::isReady`: require finalized grading, the exact `AdmissionAttempt.current_result_document_id` pointing to a `ready` document for that attempt, and a current confirmed physical-print receipt (`operation=confirmed`, `is_current=true`) scoped to that exact `result_document_id`, `admission_attempt_id`, and institution. Receipt `evidence_revision` and confirmation identity/time participate in the pool fingerprint; receipt status for a predecessor document or stale revision is not evidence. The selected current document identity and all readiness/receipt timestamps are fingerprinted. A correction or successor therefore invalidates a reviewed plan; commit re-derives all facts under the shared mutex and locks.

Session order is `scheduled_at`/`starts_at` ascending, then session ID ascending.

Sequential fill consumes each session's remaining capacity in session order. Balanced fill computes a deterministic fair-share allocation over selected sessions, gives earlier sessions the remainder seats, and re-plans any shortfall when a session's remaining capacity is lower than its share. Program groups may cross a session boundary; the group ordering is preserved, but a session is not allowed to exceed capacity merely to keep a group intact.

### 4. Set-oriented locked allocator

The batch action does not call a nested transaction once per applicant. It uses a domain-specific planner/persister that:

- locks target sessions in sorted ID order;
- locks candidate attempts in sorted ID order;
- re-checks active assignments and eligibility after locks;
- derives room capacity from the locked session/room state;
- creates or reactivates assignments with origin metadata;
- increments target session versions once per successful operation; and
- writes one aggregate audit event containing the operation ID, plan hash, mapping/counts, and remainder.

The existing single-assignment Actions continue to serve manual routes. Their invariant logic is extracted into a shared locked boundary or validator so batch, manual, continuous, and import producers cannot drift. A batch does not produce a new `source` value; `source` remains `staff_assigned`, while a separate origin field records `manual`, `batch`, or `continuous` execution where reconciliation requires it.

### 5. Concurrency contract

Batch, continuous auto-assignment, coordinated import assignment, acceptance pool changes, result-readiness changes, and reconsideration cleanup all acquire the same domain-plus-cycle planning mutex before changing or planning against eligible-pool state. Within that mutex, every assignment operation uses session-first lock order: target sessions in ascending ID order, then candidate attempts in deterministic order. Reconsideration first commits its admission-state change, then runs idempotent after-commit reconciliation using session-first locks; it never holds an attempt-first lock while waiting for a session lock.

### 6. Continuous assignment is explicit after-commit Action composition

`AcceptAdmissionAttempt` remains the authority for acceptance. After its acceptance transaction commits, it invokes `AutoAssignEligibleAttempt` with the same actor context. No capacity is a normal result and never rolls acceptance back. Any unexpected operational failure is recorded and leaves the accepted applicant in the pool for manual/batch scheduling.

Consultation automation is gated by the conjunction of finalized grading, the exact current ready result document, and a current confirmed physical-print receipt for that exact document and attempt. `PrepareResultDocument`, `FinalizeGradingSession`, and `ConfirmPhysicalPrintAction` each may complete the conjunction and invoke `AutoAssignEligibleAttempt` after their own transaction commits; receipt confirmation must acquire the consultation cycle planning mutex and schedule only after the print transaction commits. A scheduling failure cannot roll back grading, document preparation, correction, or physical-print confirmation. The Action independently rechecks all evidence, so order is immaterial. `AttemptResultReadiness::isReady` remains intentionally broad and is not sufficient authority for automation.


### 7. Session preference and no-capacity notification

`auto_assign_enabled` records staff intent and remains true when a session is full, published, or reservation-open. The preference is inert while the session is not an eligible draft staff-only target; lifecycle actions record the transition, and returning to an eligible draft staff-only state can resume the preference. Fullness is derived, not persisted as a destructive flag. If an eligible incoming attempt cannot be placed, the system leaves it unassigned and may dispatch an idempotent operational notification to scheduling staff using the existing notification-intent infrastructure. The idempotency key includes domain, academic cycle, target-session set/fingerprint, and attempt identity so retries do not create duplicate notices. A later freed seat makes the still-enabled session eligible again.

### 8. Reconsideration reconciliation

Assignment rows receive separate origin metadata because the existing source values describe actor/channel, not execution mechanism. When `ReconsiderAdmissionAttempt` makes an attempt ineligible, it commits that authoritative state first, then invokes a session-first reconciliation Action after commit. The Action closes active `batch` and `continuous` assignments for that attempt, retains their history, records the reason, and emits an audit event. Reconciliation is idempotent and retryable; a cleanup failure does not roll back the admission decision or create an attempt-first/session-first deadlock. Existing manual-assignment policy is not silently changed by this feature; any broader cleanup remains a separate decision.

### 9. Shared ownership with parallel changes

The import pipeline must either call the shared assignment invariant boundary or declare its assignment rows outside the distribution operation. It must not write active assignments through a second unchecked path. Seating/material publication remains the authority for frozen spatial seats and must reject or reconcile any assignment-origin changes that occur before publication. Applicant reservation sessions are excluded. Result-document preparation is an explicit integration boundary, not a duplicated listener.

## Implementation Authority and Integration Evidence

### Legacy disposition and page contract

The legacy evidence is `legacy_codebase/application/app/Http/Controllers/Admin/ExamSessionController.php` and `legacy_codebase/application/resources/js/Pages/Admin/TestScheduling/Index.svelte`, plus the sibling create/edit/detail pages. Preserve the scheduling index-first journey, cycle/status/date filters, capacity cues, explicit create/edit/detail navigation, and single-applicant assignment fallback. Legacy has no trustworthy cohort allocator. Rewrite cohort planning, authorization, locking, provenance, stale conflicts, and batch audit under E2-S06, FR-008–012, REQ-VS-005, and REQ-EXAM-002/003/004/008.

The target page-state contract is: loading/skeleton, empty pool, no eligible targets, preview ready, partial-capacity remainder, stale-plan conflict with reload, validation/denied, commit in progress, committed summary, and retryable operational error. Published, reservation-open, in-progress, full, terminal, and cross-cycle rows remain visible only as explanatory ineligible targets. The approved modal lives on the existing exam and consultation scheduling indexes; it does not replace the list/create/edit/detail shape.

### Parallel-change ownership

- `dynamic-ingestion-and-field-policy` owns durable import staging and row orchestration. Its scheduled assignment path calls `AssignApplicantToExamSession`; completed direct-assessment imports call `AssignDirectAssessmentSession`. Both now enter `AssignmentPlanningMutex` before locking the session and attempt, so import assignment writes use the same domain-cycle mutex and session-first lock order. Completed direct-assessment sessions remain outside distribution targets.
- `exam-material-routing-and-seating-patterns` owns publication snapshots, immutable session seats, and assignment-seat allocations. Distribution may write only draft-session assignments and never creates or changes seats, material snapshots, allocations, Booklet variants, or published rosters.
- Applicant reservation Actions own `open_for_reservation`. Distribution preserves those rows as visible but ineligible and never converts or assigns into them.
- `result-sheet-printing` owns result-document readiness and print lifecycle. This change's bounded founder correction narrows only consultation automation eligibility: exact current document plus current confirmed physical receipt plus finalized grading, not merely broad result readiness. Manual scheduling/reservation, online consultation, result issuance, and exam automation are unchanged. Physical receipt confirmation/correction participates in the existing consultation cycle planning mutex; after-commit assignment errors do not undo the source print operation.

### Founder correction: consultation automation readiness

This amendment supersedes any prepared-only automation wording elsewhere in this change; earlier implementation/evidence text remains historical, not current contract. Legacy disposition remains **preserve** the index-first staff scheduling journey, capacity cues, explicit session detail, and manual assignment fallback; **rewrite** automation eligibility, synchronization, and invalidation. Existing legacy sources are `legacy_codebase/application/app/Http/Controllers/Admin/ExamSessionController.php`, its consultation scheduling controller counterpart, `legacy_codebase/application/resources/js/Pages/Admin/TestScheduling/Index.svelte`, and sibling create/edit/detail pages; legacy is evidence of presentation/workflow, not authority for receipt gating.

The relevant existing FR/BR/story/page boundary remains the batch/continuous distribution requirement (FR-008–012; REQ-VS-005 and REQ-EXAM-002/003/004/008): staff preview/commit on the existing consultation scheduling index; loading, empty-pool, no-target, preview, partial remainder, stale conflict/reload, denied/validation, commit, success, and retryable-error states. Capability authority remains `GUIDANCE_CONSULTATION_PLAN` with resource/cycle scope, not role middleware. Print confirmation/correction and grading finalization serialize through the same domain-plus-cycle mutex; successful print confirmation triggers assignment only after source commit. Exact current receipt identity/revision and document pointer are pool-fingerprint inputs. The plan revalidates all three readiness facts; stale plans conflict. Audit remains tied to confirmed receipt/correction and assignment outcomes. No correction reassigns/cancels existing assignments, and no data repair/reset is authorized by this bounded amendment.
- Existing notification infrastructure owns delivery. This change may create idempotent operational notification intent only after the authoritative source transaction; it never reports provider delivery without evidence.

### Lock and ownership boundary

The mutex key is owned by this change and is stable for `(assignment domain, academic_cycle_id)`. Import, acceptance, result readiness, distribution preview/commit, continuous assignment, and reconsideration reconciliation must invoke the same mutex service. Inside it, assignment writers lock sessions in ascending ID order before attempts in deterministic order. No caller may hold an attempt lock while waiting for a session lock. Publication remains a separate command but its draft/status recheck prevents overlap because distribution excludes non-draft targets and commit revalidates under the session lock.

## Risks / Trade-offs

- **Draft-only automation delays late scheduling.** This is intentional: accepting published assignment would invalidate spatial and notification invariants. A later change can coordinate late published assignment with seating relocation and notices.
- **One aggregate audit event is less granular than one event per row.** Assignment origin plus the persisted mapping/counts retains traceability without holding the global audit hash-chain lock for an entire cohort. A future audit projection can expand the aggregate without changing assignment semantics.
- **Preview may become stale.** Version/hash validation makes staleness visible and safe; the UI must ask staff to preview again rather than silently changing the approved plan.
- **Balanced packing with program groups requires boundary splits.** Canonical ordering and explicit split behavior preserve fairness and capacity; strict no-split grouping would leave capacity unused and is not the default.
- **Consultation auto-assignment depends on result preparation ownership.** The implementation must wait for the parallel result-sheet change's final seam; batch consultation distribution remains independently implementable.
