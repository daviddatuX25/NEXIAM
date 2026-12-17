# Tasks: Direct and Scheduled Consultation Cohesion with Academic Department Referral

## 1. Domain Action & Invariant Refinement
- [X] 1.1 In `system/app/Release/Actions/RecordConsultationDecision.php`:
  - Lock attempt root first (`AdmissionAttempt::lockForUpdate()`).
  - Preflight replay check under attempt lock before release or assignment mutations.
  - Require attributable physical printed sheet evidence for F2F mode.
  - Add `refer` decision type: requires target program & reason, atomically creates `ProgramFollowUp` in status `open`.
  - Atomically transition active assignment to `STATUS_CONSULTED` and record audit event.
- [X] 1.2 In `system/app/Admission/Actions/ResolveProgramFollowUp.php`:
  - Enforce attempt-root lock ordering (`AdmissionAttempt` before `ProgramFollowUp`).
  - On `cleared_by_ph`: confirm active `ProgramSelection`, lock quota, mark attempt advised, unlocking Registrar Enrollment.
  - On `declined_by_ph`: create `ProgramDecline`, release held reservation, and flag candidate in Guidance re-advising queue.
- [X] 1.3 In `system/app/Consultation/Actions/ReassignApplicantConsultationSession.php`:
  - Acquire `AdmissionAttempt` lock first, eliminating PostgreSQL reassignment deadlocks.
- [X] 1.4 In `system/app/Scheduling/AssignmentInvariant.php`, `ConsultationReadyPoolQuery.php`, and `CandidatePoolQuery.php`:
  - Exclude candidates with completed advising approval from all manual and cohort consultation assignment producers.

## 2. Producers & Dashboard Projections
- [X] 2.1 In `system/app/Consultation/Queries/ConsultationDashboardQuery.php`:
  - Derive advised status strictly from confirmed consultation decisions (`approve`, `modify`, `override`).
  - Differentiate outcomes on today's schedule roster: `Advised`, `Deferred`, `Referred to Department`.
  - Expose actionable `re_advising` queue with direct consultation links for deferred and department-declined examinees.
- [X] 2.2 In `system/app/Scheduling/Actions/AutoAssignEligibleAttempt.php`:
  - Exclude attempts that are already advised (`AttemptProgramFacts::isAdvised`).
- [X] 2.3 In `system/app/Http/Controllers/Applicant/ApplicantConsultationController.php` and `ReserveConsultationSlot.php`:
  - Exclude already-advised applicants from booking new consultation slots.

## 3. Lookup Endpoint, Controller & Frontend UI
- [X] 3.1 In `system/app/Http/Controllers/Consultation/ConsultationDashboardController.php` and `routes/web.php`:
  - Implement `GET /consultation/lookup` JSON endpoint returning candidate readiness data.
- [X] 3.2 In `system/app/Http/Controllers/Consultation/ConsultationDecisionController.php` and `ConsultationDecisionRequest.php`:
  - Accept `refer` decision type with validated `target_program_code` and `referral_reason`.
- [X] 3.3 In `system/app/Http/Controllers/ProgramHead/ProgramHeadActionController.php`:
  - Fix route parameter binding for `resolveFollowUp` by binding `{program:code}` and `{followUp}`.
- [X] 3.4 In `system/resources/js/Pages/Admission/ApplicantAdmissionSupport.svelte`:
  - Restore workspace `<header>` and state-aware "Record consultation" button.
  - Add `refer` option to decision dialog with target program selection and referral reason.
- [X] 3.5 In `system/resources/js/Pages/Consultation/Dashboard.svelte`:
  - Add "+ Direct Consultation" button in header actions and debounced modal.
  - Render distinct badges: Advised (green), Deferred (amber), Referred to Department (blue).
  - Render actionable Re-Advising Queue card with instant navigation.
- [X] 3.6 In `system/resources/js/Pages/ProgramHead/ProgramShow.svelte`:
  - Render candidate cards with score vs cutoff summary and referral reason.
  - Provide 30-second rapid action buttons: `[✓ Clear / Approve]`, `[✕ Decline]`, `[⟲ Request Appearance]`.

## 4. Verification & OpenSpec Validation
- [X] 4.1 Write feature tests in `tests/Feature/Consultation/DirectConsultationTest.php` and `DepartmentReferralLifecycleTest.php`.
- [X] 4.2 Run Pest test suite, Pint formatting, and frontend build.
- [X] 4.3 Validate OpenSpec change with `openspec validate direct-and-scheduled-consultation-cohesion --strict` and update `HANDOFF.md`.
## 5. Unified Consultation Decision Review Closure
- [X] 5.1 Consolidate consultation decisions in one five-card modal (approve, modify, override, defer, refer) with primary/alternate pool options; submit the chosen decision and pool handling in one atomic POST.
- [X] 5.2 Bind idempotency to the submitted payload and persist append-only consultation decision receipts. Program Head clearance appends a separate immutable clearance receipt without replacing the referral receipt; both remain replayable by their original keys.
- [X] 5.3 Enforce capability gates at both HTTP and shared action boundaries: `consultation.decide` for decisions, `selection.manage` for pool writes, and both `selection.manage` plus `follow_up.manage` for referral. Validate branch-specific payloads, active institutional program catalog membership, reason limits, and pool limit contracts.
- [X] 5.4 Require current attributable printed-release evidence for face-to-face decisions. When the current-pool referral target is declined, derive the successor pool from the current pool while preserving the opening follow-up's original idempotency key.
- [X] 5.5 During enrolling, ordinary out-of-pool preference/standing follow-up clearance preserves the existing selection and pool and creates no invalid selection or second quota commitment. Program Head clearance may append a separate in-pool selection while preserving the prior student receipt. Activate pending Guidance defaults while retaining actor, idempotency-key, and acknowledgement provenance; do not fabricate applicant acknowledgement. Before enrollment, the applicant may explicitly acknowledge an active-but-unacknowledged PH-cleared Guidance default in Applicant Program Choice without yet enrolling. The acknowledgement operation replays the original selection after later transfer/enrollment. After enrollment starts, selection actions are locked and the acknowledgement action is hidden.
- [X] 5.6 Cover modal projection, payload-bound replay, atomic rollback, branch validation, capability gates, active-catalog and limit contracts, current printed-release gate, referral succession/clearance, out-of-pool enrolling clearance, pending Guidance-default activation and applicant acknowledgement visibility/locking/replay behavior, complete chronological consultation history, and truthful unknown-quota copy.
- [X] 5.7 Order demo stage seeders before dependent consultation fixtures and sequence test fixtures so stage transitions have the required prior state.
- [X] 5.8 Final scoped evidence: Consultation + Release suites — 84 passed (655 assertions); combined admission-support/consultation-decision/department-referral tests — 51 passed (453 assertions); demo stage-seeder prerequisite regression — 2 passed (17 assertions). Pint passed after final PHP edits. Production Vite build passed with 7,349 modules transformed and `ProgramChoice-m5X5Ic07.js` generated; existing reactive-state, accessibility, and chunk-size warnings remain. Full repository suite timed out after one hour; no full-suite pass is claimed. Browser password login reached 2FA with no authorized code, so authenticated visual acceptance was not completed; LSP was unavailable. Exact commands, results, and limits are recorded in `HANDOFF.md`.
- [X] 5.9 Re-ran strict OpenSpec validation after the final task, handoff, and master-reference documentation updates; validation passed: `openspec validate direct-and-scheduled-consultation-cohesion --strict`.
