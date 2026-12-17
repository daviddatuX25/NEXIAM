## Phase 1: OpenSpec Specification & Schema Migrations

- [ ] 1.1 Add `academic_cycles.allow_guidance_all_in_one_intake` with default false, model cast, cycle setup persistence, authorization, and audit feedback.
- [ ] 1.2 Add explicit applicant-consented/awaiting-Guidance batch and row phases with a forward-only migration preserving current history.
- [ ] 1.3 Make `exam_sessions.room_id` nullable, add nullable `label`, and preserve mode-aware scheduled-session constraints.
- [ ] 1.4 Update PostgreSQL `score_records_source_check` and `score_revisions` source constraints to allow `import` while preserving every existing source.
- [ ] 1.5 Add the database uniqueness boundary for one Direct Assessment session per canonical cohort/cycle and the `EX-DIR-{cycle}-{ulid}` contract.

## Phase 2: Interoffice Consent & Guidance Execution

- [x] 2.1 Implement batch applicant-consent and rejection Actions with exact state/type checks, locked selection, audit evidence, and replay-safe outcomes.
- [x] 2.2 Ensure non-delegated Guidance All-in-One and applicant-bearing Multi-Session staging creates no applicant, assignment, or score records and enters `pending_approval`.
- [x] 2.3 Implement Registrar consent to commit only applicant/admission effects for selected valid rows; never call exam-assignment or scoring Actions.
- [x] 2.4 Implement Guidance resume for only applicant-consented rows: All-in-One requires score-import capability; Multi-Session requires exam-schedule capability and score-import capability if score values are present. Use canonical Actions and do not recreate applicants.
- [x] 2.5 Make empty explicit selections invalid; distinguish omitted selection from all-eligible selection; reject foreign, ineligible, duplicate, and stale row IDs.
- [x] 2.6 Enforce cycle delegation as Registrar-controlled applicant auto-consent for All-in-One only; Guidance still requires score-import capability; deny Registrar score-bearing combined import.
- [x] 2.7 Make Multi-Session a Guidance-owned exam operation; split applicant consent from session assignment and optional score work, and never route it through Registrar authority.

## Phase 3: Direct Assessment Cohort Lifecycle

- [ ] 3.1 Implement the Direct Assessment command/preflight for authorized Test Administrators, validating eligible attempts and canonicalizing cohort membership.
- [ ] 3.2 Serialize cohort creation with `AssignmentPlanningMutex::DOMAIN_EXAM`; lock affected attempts in deterministic primary-key order and revalidate under lock.
- [ ] 3.3 Atomically create or replay the unique completed `EX-DIR-{cycle}-{ulid}` session and cohort assignments without slot reservation, publication, or monitoring.
- [ ] 3.4 Record attendance `present` and submission `submitted` through canonical contracts and open one grading context through the existing grading contract.
- [ ] 3.5 Preserve ordinary grading completeness, corrections, finalization, and release invariants.

## Phase 4: Beginner-Safe Import Hub

- [x] 4.1 Provide capability-filtered Applicant Intake, Score Intake, and Guidance-owned Exam Sessions modes; keep combined import explicitly advanced and Guidance-started.
- [x] 4.2 Add Auto-Detect suggestions based on active intake policy, active aptitude catalog, populated sheets, and unambiguous headers; require explicit resolution when ambiguous.
- [x] 4.3 Add cycle-specific CSV templates for authorized Applicant, Score, and Combined modes with headers resolved from current policy/catalog.
- [x] 4.4 Add Upload, Pending Approval, and Batch History views; default Registrar with actionable work to Pending Approval, retain explicit upload deep-links, and compute queue count independently of history limit.
- [x] 4.5 Add durable paginated/searchable batch row review; Registrar projections exclude scores; selection distinguishes select-all-eligible from zero selection.
- [x] 4.6 Provide truthful Guidance phase receipts and statuses; show actual phase outcomes, not requested counts.
- [x] 4.7 Add a collapsed Specialized Imports section for supported OMR answer-sheet bundles, result-sheet documents, admission benchmark sets, and report-template document authoring; filter report templates by authorable surfaces and every card by destination capability.
- [x] 4.8 Fix contextual Applicant/Score entry points to preserve active cycle, require relevant import capability, and use the same honest flow or retain an explicitly tested contextual contract.

## Phase 5: Behavioral Proof, Seeds, & Handoff

- [x] 5.1 Test Registrar consent creates applicants only and never mutates assignments or scores; test Guidance All-in-One delegation and post-consent score execution/replay.
- [x] 5.2 Test Guidance Multi-Session ownership, Registrar consent, schedule capability, optional scoring capability, row outcomes, and replay.
- [ ] 5.3 Test pending/rejected/awaiting-Guidance/completed transitions, cross-office denial, delegation, row-selection boundaries, concurrency, and idempotency.
- [ ] 5.4 Test detection boundaries: active aptitude catalog, applicant numbers, zero versus blank, blank sheets, multi-data-sheet topology, mixed/ambiguous headers, and ignored sensitive columns.
- [ ] 5.5 Test office-specific UI projections, visible approval queue, applicant-only Registrar review, accurate phase receipts, and template headers.
- [ ] 5.6 Test PostgreSQL source checks, Direct Assessment uniqueness/locking/replay, eligibility, evidence, and navigation.
- [ ] 5.7 Extend developer seeds for pending approval, awaiting Guidance, rejected, delegated, and completed states; update `HANDOFF.md` with credentials, Compose reset/seed commands, expected state, URLs, and exercised evidence.

## Phase 6: Runtime Regression Repair

- [x] 6.1 Correct the Direct Assessment identity eager-load projection to exclude nonexistent `applicant_identities.reference_number`; use `AdmissionAttempt.reference_code` and `Input` import.
- [x] 6.2 Use `AdmissionAttempt.reference_code` in Direct Assessment conflict messages; verify the authorized route in Compose browser and regression suite.
