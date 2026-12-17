- [x] 0.1 Bounded founder correction: require finalized grading plus the exact current ready result document and its current confirmed physical-print receipt for consultation batch/continuous automation; compose preparation, print confirmation and grading after commit, serialize print confirmation/correction under the shared mutex, fingerprint receipt/document evidence, and cover either ordering, stale correction/successor, unchanged adjacent workflows, and no retroactive assignment repair. Focused Compose Pest 34 passed / 262 assertions, scoped Pint, strict OpenSpec and read-only compiled browser preview verified; wider printing-fixture failures disclosed in HANDOFF. No protected runtime reset/reseed.

## 1. Authority and Parallel-Change Contract

- [x] 1.1 Confirm the assignment ownership boundary with `dynamic-ingestion-and-field-policy` and require import assignment writes to use the shared locked invariant boundary.
- [x] 1.2 Define and implement the shared domain-plus-academic-cycle planning mutex contract for distribution, acceptance, result readiness, import assignment, and reconsideration cleanup.
- [x] 1.3 Confirm the seating/material publication contract: this change targets draft sessions only and does not create or mutate session seats.
- [x] 1.4 Confirm the applicant-reservation contract: `open_for_reservation` sessions are excluded from batch and continuous assignment.
- [x] 1.5 Confirm the result-document preparation seam with the parallel result-sheet change before enabling consultation continuous auto-assign.
- [x] 1.6 Record the approved UI Lab behavior and update its published/reservation rows to display as ineligible rather than actionable.

## 2. Data Model and Migrations

- [x] 2.1 Add `auto_assign_enabled` with a false default to `exam_sessions` and `consultation_sessions`.
- [x] 2.2 Add assignment-origin metadata to exam and consultation assignment tables with safe legacy/manual defaults and constrained values for manual, batch, continuous, and reservation origins.
- [x] 2.3 Add indexes supporting same-cycle enabled draft staff-only session lookup and active-assignment/pool queries without replacing existing uniqueness constraints.
- [x] 2.4 Add model fillable/cast/query-scope updates, factories, and migration-safe backfill behavior.
- [x] 2.5 Add version-update rules so successful distribution changes the touched session version and stale plans are rejectable.

## 3. Shared Assignment Invariant Boundary

- [x] 3.1 Extract or centralize eligibility, active-assignment uniqueness, terminal-state, room-capacity, and assignment-origin validation shared by manual, batch, continuous, and coordinated import paths.
- [x] 3.2 Preserve existing single-assignment route signatures and behavior while routing their invariant checks through the shared boundary.
- [x] 3.3 Define domain-specific pool predicates and canonical timestamps: accepted timestamp for exams and, as corrected by task 0.1, `result_ready_at = max(grading finalized_at, current ready-result-document created_at, current print confirmation confirmed_at)` for automated consultations.
- [x] 3.4 Define precise pool-fingerprint fields, phantom protection, and replan behavior for newly accepted/result-ready/imported candidates.
- [x] 3.5 Define reconsideration reconciliation for batch/continuous origins with session-first after-commit locking, retained history, released capacity, reason, retry, and audit event.

## 4. Batch Preview and Commit Actions

- [x] 4.1 Implement canonical candidate and session ordering with FCFS, alphabetical, program/strand, sequential, and balanced strategies plus deterministic tie-breakers.
- [x] 4.2 Implement server-side preview projection with one academic cycle, target eligibility, exact pool fingerprint, session versions, mapping, remainder, and plan hash under the planning mutex.
- [x] 4.3 Implement set-oriented exam planner/persister with ascending session locks, ascending candidate locks, rechecks, atomic writes, session-version bumps, assignment origin, and aggregate audit.
- [x] 4.4 Implement set-oriented consultation planner/persister with the same locking and audit contract and result-readiness timestamp.
- [x] 4.5 Implement stale-plan conflict responses for changed session versions, pool fingerprint, capacity, eligibility, or assignment state.
- [x] 4.6 Ensure batch and continuous operations share lock order and cannot deadlock on overlapping target sessions.

## 5. Continuous Auto-Assign Orchestration

- [x] 5.1 Implement `AutoAssignEligibleAttempt` with normal no-capacity/no-op results, deterministic target ordering by scheduled time then ID, shared planning mutex, and shared locking.
- [x] 5.2 Compose exam auto-assignment explicitly after `AcceptAdmissionAttempt` commits without rolling acceptance back on scheduling failure.
- [x] 5.3 Compose consultation auto-assignment after source commit; task 0.1 supersedes the prepared-only boundary with finalized grading plus the exact current ready document's confirmed physical print.
- [x] 5.4 Preserve enabled preferences as inert state when sessions fill, publish, or open reservation; make them effective again when a session returns to eligible draft staff-only state.
- [x] 5.5 Invoke reconsideration reconciliation after the admission state transaction commits; preserve source-action success if cleanup needs retry.
- [x] 5.6 Add idempotent operational no-capacity notification intents using existing notification infrastructure without configurable threshold policy in this change.

## 6. HTTP, Authorization, and UI

- [x] 6.1 Add capability-gated exam preview/commit routes using `CapabilityCatalog::GUIDANCE_EXAM_SCHEDULE`.
- [x] 6.2 Add capability-gated consultation preview/commit routes using `CapabilityCatalog::GUIDANCE_CONSULTATION_PLAN`.
- [x] 6.3 Add request validation for cycle, target IDs, strategies, packing, expected versions, pool fingerprint, plan hash, and auto-assign preference.
- [x] 6.4 Add scheduling-index controller projections for pool/capacity/eligible-session metadata without exposing unauthorized candidates.
- [x] 6.5 Implement the approved Auto-Distribute modal with preview, stale-plan reload, target eligibility states, sorting, packing, continuous toggle, confirmation, and result summary.
- [x] 6.6 Ensure published, in-progress, reservation-open, full, and cross-cycle sessions are visible only as ineligible/explanatory states.

## 7. Seeders and Focused Verification

- [x] 7.1 Extend deterministic stage seeders with same-cycle accepted exam pool, result-ready consultation pool, draft staff-only target sessions, full/ineligible sessions, and auto-assign examples.
- [x] 7.2 Add feature coverage for preview determinism, exact pool fingerprints, all sorting/packing strategies, partial capacity, no capacity, mixed-cycle rejection, reservation/published rejection, and aggregate audit.
- [x] 7.3 Add concurrency coverage for shared planning mutex, simultaneous batch, batch versus continuous, newly eligible candidate phantoms, stale versions, duplicate clicks, and shared active-assignment uniqueness.
- [x] 7.4 Add acceptance/result-readiness coverage proving source actions remain authoritative when no capacity exists; task 0.1 adds the current-print prerequisite and its precise eligibility timestamp.
- [x] 7.5 Add reconsideration coverage proving session-first after-commit reconciliation closes automated assignments and history remains queryable.
- [x] 7.6 Add browser coverage for the exam and consultation modal, ineligible session states, stale-plan recovery, balanced preview, continuous toggle, and success/error states.
- [x] 7.7 Run Pint on changed PHP files and the minimum focused Pest/browser tests; verify one seeded end-to-end exam and consultation distribution scenario.
