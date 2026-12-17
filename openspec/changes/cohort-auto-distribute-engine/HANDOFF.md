# Cohort auto-distribute engine handoff

## Physical-print automation gate — repaired (2026-10-19)

Founder correction: consultation Auto-Distribute and continuous auto-assignment require **finalized grading + the exact current ready result document + its current confirmed physical-print receipt**. Prepared/generated/downloaded output is insufficient. Receipt ownership includes institution, attempt and current document; corrected evidence and predecessor documents cannot qualify.

`AssignmentInvariant::consultationResultReadyDetails` is the shared automation boundary, used by `CandidatePoolQuery`, `AutoAssignEligibleAttempt` and the locked `CommitCohortDistribution` recheck. `CohortPlanner` fingerprints document identity, receipt ID/revision/time and grading time; eligibility is the latest of grading finalization, current-document creation and physical print confirmation. `ConfirmPhysicalPrintAction` serializes confirmation/correction with the existing consultation-cycle mutex. Print confirmation, document preparation and grading finalization invoke automation only after commit; assignment failure does not undo those source facts.

Manual scheduling/reservation, online consultation, result issuance and exam automation retain their existing gates. Existing assignments are not cancelled or retroactively repaired. No protected-data reset/reseed, assignment commit, migration or historical rewrite was performed.

### Verification

- Exact fail-before regression: `prepared-only examinees are excluded from continuous consultation assignment` returned `assigned=true` before the guard.
- Final focused Compose Pest: **34 passed / 262 assertions**, covering HTTP preview/commit, prepared-only denial, current printed acceptance, reprint/correction stale-plan conflicts, unprinted successors, continuous assignment/replay, rollback, both print/grading completion orders, no capacity, capabilities and exam allocator regression coverage.
- Command from `system/`: `docker compose exec -T app php artisan test --compact tests/Feature/Scheduling/CohortDistributionHttpTest.php tests/Feature/Scheduling/CohortAutoAssignFunctionalTest.php tests/Feature/Scheduling/CohortDistributionEngineTest.php tests/Feature/Scheduling/CohortDistributionFoundationTest.php`.
- Scoped `vendor/bin/pint --dirty --format agent` passed for the eight production PHP files and two changed test files. Strict OpenSpec validation passed.
- Actual compiled Chromium, using the existing authenticated Synthetic Guidance Counselor session: opened `/consultation/sessions`, Auto-Distribute and candidate disclosure; preview returned HTTP 200 and one candidate (`APP-2026-00006`), while manual Waitlist remained three. Read-only database inspection confirmed that candidate's exact current ready document 3 has current confirmed print receipt revision 1. No Distribute commit or Mark Printed was clicked; browser errors were empty and the tab was closed.
- Wider initial run: **37 passed / 16 failed**. Two scheduling authorization fixtures lacked a genuine active/onboarded no-capability staff principal; corrected in the final green run. The other **14 failures** came from the existing `releasedScoredAttempts` printing fixture finding no result document at `ResultSheetPrintJobTest.php:80`, before reaching print confirmation. That wider fixture was left unchanged and not rerun; no full printing-suite success is claimed.

### Developer recreation and starting state

Use only a disposable development database. Existing staff fixture: `guidance.counselor@nexiam.test` / `password`; no applicant login is needed for this staff-only scheduling repair. The observed browser reused an authenticated session rather than rechecking those credentials.

From `system/`, the existing recreation command is `docker compose -f compose.yaml exec -T app php artisan db:seed --class='Database\Seeders\CohortDistributionDemoSeeder'`. **Not executed against protected runtime data.** It creates ten accepted exam candidates and five prepared-only consultation candidates with enabled draft staff-only targets. Prepared-only consultation candidates intentionally stay outside automation until staff confirms their current document through the existing Printing of Results **Mark Printed** action; that confirmation may immediately assign into an enabled draft target. It does not fabricate physical-print receipts.

Feature paths: `/exams/sessions`, `/consultation/sessions`, and the existing Printing of Results navigation entry. No reset is required to apply this PHP-only correction. Historical evidence below belongs to the prior contract and is not verification of this amendment.


## Delivered implementation status

The full `cohort-auto-distribute-engine` vertical slice is implementation-complete, verified, and active in the application.

All OpenSpec tasks across Sections 1 to 7 are **complete (61/61)**:

1. **Authority & Contract:**
   - Same-cycle draft staff-only sessions are the exclusive automation target; published, reservation-open, full, and terminal sessions remain visible but strictly ineligible.
   - Domain-plus-academic-cycle transaction advisory mutex (`AssignmentPlanningMutex`) serializes batch distribution, continuous assignment, imports, acceptance, result readiness, and reconsideration.

2. **Data & Provenance:**
   - `auto_assign_enabled` defaults to `false` on `exam_sessions` and `consultation_sessions`.
   - Constrained assignment `origin` distinguishes `manual`, `batch`, `continuous`, and `reservation`, with existing applicant reservations backfilled to `reservation`.
   - Touched session versions increment atomically upon successful distribution, invalidating concurrent stale previews.

3. **Shared Invariant Boundary & Candidate Pools:**
   - Centralized `AssignmentInvariant` guards manual, batch, and continuous paths while preserving existing controller signatures.
   - `CandidatePoolQuery` projects unassigned candidates with deterministic canonical tie-breakers and exact consultation `result_ready_at = max(grading finalized_at, earliest qualifying ready-result-document created_at)`.
   - Deterministic pool fingerprinting and SHA-256 plan hashing protect against phantom applicants, capacity drift, and race conditions.

4. **Batch Preview & Commit Actions:**
   - `PreviewCohortDistribution` and `CommitCohortDistribution` implement FCFS, alphabetical, and program/strand sorting with sequential and balanced water-filling packing.
   - Commit enforces session-first ascending ID locking, version matching, pool hash verification, candidate ID locking, and atomic batch insertions under the planning mutex.
   - Emits aggregate audit events (`exam.batch_distribution_committed` / `consultation.batch_distribution_committed`) with full operation mapping and count summaries.

5. **Continuous Auto-Assign & Reconsideration:**
   - `AutoAssignEligibleAttempt` assigns accepted exam candidates and result-ready consultation candidates to the earliest enabled session without rolling back the source action on capacity exhaustion.
   - Idempotent no-capacity notification intents are queued when enabled capacity is exhausted.
   - `ReconcileReconsideredAttempt` runs after-commit to cancel batch and continuous assignments while preserving manual assignments and retaining complete audit history.

6. **HTTP Routes & Production Svelte UI:**
   - Capability-gated endpoints:
     - `POST /exams/sessions/auto-distribute/preview`
     - `POST /exams/sessions/auto-distribute/commit`
     - `POST /consultation/sessions/auto-distribute/preview`
     - `POST /consultation/sessions/auto-distribute/commit`
   - Reusable `CohortAutoDistributeModal.svelte` wired into both `Examination/Index.svelte` and `Consultation/ConsultationSessions.svelte`.
   - Minimalist, Scandinavian/Apple-grade design abiding by NEXIAM's emerald theme (`oklch(0.52 0.13 144.33)`).
   - Interactive SVG mini-diagrams for Sequential Fill (100% first) vs Balanced Load (equal split).
   - Target sessions filtered to only available draft sessions, ordered chronologically with priority step badges (1, 2, 3...).
   - Prominent Continuous Auto-Assign hero toggle card with active switch and probability inflow indicators.
   - Technical plan hash removed from staff view.
   - **Candidate Cohort Inspector:** real-time expandable candidate roster with destination badges, filter tabs, and live re-sorting.
7. **Deterministic Stage Seeding:**
   - `CohortDistributionDemoSeeder` seeds 10 accepted unassigned exam applicants, 5 result-ready consultation applicants, draft staff-only sessions with auto-assign enabled, full sessions, and reservation sessions for clickable verification.

## Developer-ready starting state

Run from `system/`:

```bash
docker compose -f compose.yaml up -d postgres app
docker compose -f compose.yaml exec -T app php artisan db:seed --class='Database\Seeders\CohortDistributionDemoSeeder'
```

Staff login:

- `guidance.counselor@nexiam.test`
- password: `password`

Feature URLs:

- Exam scheduling index & Auto-Distribute modal: `http://localhost:18000/exams/sessions`
- Consultation scheduling index & Auto-Distribute modal: `http://localhost:18000/consultation/sessions`
- UI Lab Prototype reference: `http://localhost:18000/ui-design-lab.html#section-auto-distribute`

## Verification evidence

1. **Backend Tests:**
   ```text
   CohortDistributionFoundationTest.php — 4 passed, 16 assertions
   CohortDistributionEngineTest.php — 6 passed, 47 assertions
   CohortDistributionHttpTest.php — 8 passed, 65 assertions
   CohortAutoAssignFunctionalTest.php — 6 passed, 85 assertions
   CandidatePoolSafeQueryTest.php — 3 passed, 22 assertions
   Total: 27 passed, 235 assertions
   Pint: passed
   ```

2. **Frontend Build:**
   ```text
   npm run build: built in 1m 7s (7,466 modules transformed, CohortAutoDistributeModal-OZANMt3X.js compiled cleanly)
   ```

3. **Browser Proof:**
   - Logged into real staff session (`http://localhost:18000/staff`) as `guidance.counselor@nexiam.test`.
   - Verified `http://localhost:18000/exams/sessions`:
     - "Auto-Distribute Applicants" button present in header actions.
     - Clicked button: modal opened with title "Auto-Distribute Applicants", candidate sorting options (FCFS, Alphabetical, Program Track), distribution methods (Sequential, Balanced), target session selection, and preview generation.
   - Verified `http://localhost:18000/consultation/sessions`:
     - "Auto-Distribute Examinees" button present in header actions.
     - Clicked button: modal opened with title "Auto-Distribute Examinees" and consultation target sessions.
## 8. Usability, Functional Robustness & Auto-Assign Parity Refinement (Delivered)

1. **Session-First Lock Ordering:**
   - In `AutoAssignEligibleAttempt`, target sessions are locked in ascending ID order before the candidate attempt is locked, eliminating lock order inversion against session-first operations.

2. **Staff-Only Operational Notifications:**
   - Removed applicant-facing `no_capacity` waitlist notifications. When enabled session capacity is exhausted, notifications are dispatched to scheduling staff only with deterministic domain-cycle idempotency.
   - When auto-assign is disabled by default across a cycle, no false waitlist alerts are generated.

3. **Two-Way Toggle & Direct Control (Disable & Enable):**
   - Added `PATCH /exams/sessions/{session}/toggle-auto-assign` and `PATCH /consultation/sessions/{session}/toggle-auto-assign` endpoints to flip `auto_assign_enabled` on draft staff-only sessions with optimistic feedback.
   - Batch distribution commit supports `'auto_assign_enabled' => false` to explicitly disable auto-assignment on selected sessions.
   - Presenters expose `auto_assign_enabled` in `listPayload()` and `detailPayload()`.

4. **Pipeline Back-and-Forth Resilience:**
   - `AssignApplicantToExamSession` allows assigning an applicant to a new session when prior assignments are inactive/cancelled without throwing `Attempt belongs to another exam session`.
   - `ReconcileReconsideredAttempt` fences automated assignment cancellations to `draft` sessions only, preserving published/completed rosters and properly closing active seat allocations (`effective_to`).
   - `CandidatePoolQuery::forConsultation` excludes already consulted/referred examinees and examinees absent from exam attendance.

5. **UI Simplification & Progressive Disclosure:**
   - Refactored `CohortAutoDistributeModal.svelte` to a clean 3-block breathable layout (~55% vertical height reduction).
   - Progressive disclosure buttons: `[ Show options ▾ ]` / `[ Hide options ▴ ]` for candidate sorting/packing rules and `[ Show N candidates ▾ ]` for the candidate roster.
   - Merged target sessions list and projected occupancy simulator into a single list with inline multi-state capacity progress bars.
   - Added direct 1-click `[⚡ Auto-Assign: ON/OFF]` pills and header pool count badges (`Auto-Distribute (N)`) on both Exam and Day-of-Release Scheduling indexes.
   - Added auto-assign configuration switches to session Create and Edit forms.
