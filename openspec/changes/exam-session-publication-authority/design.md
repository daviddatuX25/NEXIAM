## Context

Under `exam-material-routing-and-seating-patterns` (EMR-S02) and E2-S06, publishing an `ExamSession` freezes an immutable `ExamSessionMaterialSnapshot`, deterministic `ExamSessionSeat` manifest, and canonical `ExamAssignmentSeatAllocation` rows ordered by `(admission_attempt_id, id)`. However, `PublishExamSession::snapshotMaterials` retained a fallback returning `null` when both `booklet_version_id` and `seating_arrangement_id` were `null`, while `ExamSessionPresenter`, `ExamSessionProjection`, and `ExamSessionPublishHandler` each implemented partial, mutually inconsistent readiness checks. In addition, roster mutations (`AssignApplicantToExamSession`, `RemoveApplicantFromExamSession`) and external Booklet/Template/SeatingArrangement updates do not increment `ExamSession.version`, allowing a preflighted proposal to execute against a drifted roster or material configuration.

No approved product contract defines a non-OMR or booklet-less exam session publication mode. Unless the founder explicitly approves a separate non-OMR source mode with its own seat/allocation, monitoring, scoring, and notification invariants, every published `ExamSession` must satisfy the EMR-S02 material-routed contract.

## Goals / Non-Goals

**Goals:**
- Establish one canonical predicate order shared by non-mutating preflight (`ExamSessionPublishPreflight`) and final locked execution (`PublishExamSession`).
- Ensure `ExamSessionPresenter`, `ExamSessionProjection`, and `ExamSessionPublishHandler` delegate readiness, block reasons, and proposal evidence to `ExamSessionPublishPreflight`.
- Compute and verify a deterministic `roster_material_fingerprint` so roster or material drift between proposal and execution fails closed with zero partial writes.
- Provide an idempotent, Action-backed publish-ready draft demo fixture (`EX-PUB-READY`) alongside the existing incomplete draft fixture (`EX-DIST-002`) and eliminate synthetic non-Action publication in `CohortDistributionDemoSeeder` (`EX-DIST-003`).

**Non-Goals:**
- Introducing a second capability or permission registry beside GF-21 `CapabilityAuthorizer` (`guidance.exam.schedule` remains the sole capability key).
- Changing draft authoring rules in `CreateExamSession` or `UpdateDraftExamSession` (staff may still save incomplete draft sessions before materials or applicants are ready).
- Modifying Xiam gateway/worker/grant containment outside ` system/app/Application/Capabilities/Handlers/Exams/` (owned separately by `xiam-assistant-architecture-reset`).

## Decisions

1. **Single non-mutating preflight (`ExamSessionPublishPreflight`):**
   `ExamSessionPublishPreflight::evaluate(ExamSession $session)` inspects the session without mutating state and evaluates predicates in strict order:
   1. `draft`: `$session->status === ExamSession::STATUS_DRAFT` (`only_draft_may_publish` — `'Only draft sessions may be published.'`)
   2. `room_active`: `$session->room` exists, `is_active === true`, and `isExamRoom() === true` (`room_required` / `room_inactive` / `room_invalid_kind`)
   3. `schedule_valid`: `$session->starts_at !== null`, `$session->effective_end_at !== null`, and `effective_end_at > starts_at` (`schedule_required` / `schedule_invalid`)
   4. `has_assignments`: active `ExamAssignment` count $\ge 1$, ordered by `(admission_attempt_id ASC, id ASC)` (`assign_required_before_publish` — `'Assign at least one applicant before publishing.'`)
   5. `materials_selected`: both `booklet_version_id` and `seating_arrangement_id` are non-null (`materials_required` — `'Select a finalized Booklet and compatible seating arrangement before publish.'`)
   6. `booklet_usable`: `OmrQuestionBookletVersion` exists, `isFinalized()` is true, `template_version_id` is non-null, and `templateVersion->isUsable()` is true (`booklet_not_finalized` / `answer_sheet_unusable`)
   7. `seating_arrangement_compatible`: `SeatingArrangement` exists and passes `SeatingArrangementEligibility::assertEligible($room, $arrangement)` (`seating_arrangement_incompatible`)
   8. `required_sets_available`: every Set code in `SeatingArrangementPreview::requiredSetCodes($arrangement)` exists on the Booklet with `isFinalized() === true` (`required_set_unavailable`)
   9. `roster_within_desk_capacity`: active assignment count $\le$ generated desk count (`rows * columns`) (`roster_exceeds_desk_capacity` — `'The seating arrangement does not have enough desks for this roster.'`)

2. **Deterministic `roster_material_fingerprint`:**
   When all preflight checks pass, `ExamSessionPublishPreflight` computes a SHA-256 digest over canonical JSON containing:
   - `session_id`, `room_id`, `starts_at`, `effective_end_at`
   - ordered active assignments (`id`, `admission_attempt_id`)
   - `booklet_version_id`, `booklet_version`, `booklet_status`, `booklet_content_hash`, `booklet_answer_key_hash`
   - `template_version_id`, `template_version`, `template_status`
   - `seating_arrangement_id`, `arrangement_lock_version`, `arrangement_rows`, `arrangement_columns`, `arrangement_pattern`
   - finalized Booklet Sets (`set_code => [id, order_hash, answer_key_hash]`)

3. **Locked final enforcement in `PublishExamSession`:**
   Inside `DB::transaction`, `PublishExamSession::handle(ExamSession $session, User $actor, int $expectedVersion, ?string $expectedFingerprint = null)` locks `ExamSession`, ordered active `ExamAssignment` rows, `Room`, `OmrQuestionBookletVersion`, `OmrAnswerSheetTemplateVersion`, and `SeatingArrangement` with `lockForUpdate()`, re-evaluates all preflight invariants against the locked rows, and if `$expectedFingerprint !== null` verifies `hash_equals($expectedFingerprint, $lockedFingerprint)`. Any mismatch throws `RuntimeException('Stale exam session roster or material state.')` before any status transition, material snapshot, seat manifest, seat allocation, notification intent, or audit event is written.

4. **Seeded fixtures (`ExamPublicationAuthorityDemoSeeder`):**
   Registered in `DatabaseSeeder` after `CohortDistributionDemoSeeder`, `ExamPublicationAuthorityDemoSeeder` idempotently ensures `DEMO-ROUTED-MATERIALS` is finalized with all four Sets (`A`–`D`), upgrades `EX-DIST-003` into a genuine Action-published session with its own dedicated accepted applicant (`APP-PUB-DIST003`), and seeds `EX-PUB-READY` as a draft session (`version = 1`) in `RM-101` with `DEMO-ROUTED-MATERIALS`, compatible active seating arrangement, and one dedicated accepted applicant (`APP-PUB-READY01`) assigned via `AssignApplicantToExamSession`. `EX-DIST-002` remains untouched as the incomplete draft negative fixture, and the 10 unassigned cohort pool candidates (`APP-DIST-EX01`..`10`) remain unassigned.

## Risks / Trade-offs

- Legacy tests that previously published sessions without attaching a Booklet and seating arrangement would fail once the both-null loophole is removed; we provide a shared test helper in `system/tests/Support/E2Helpers.php` (`attachPublishReadyExamMaterials`) and update affected test callers (`XiamExamSessionAssistantTest`, `AdmissionFlowTest`) so positive tests exercise genuine material-routed publication.
- `CohortDistributionDemoSeeder` is invoked standalone by `CohortDistributionHttpTest` without OMR seeders; keeping `EX-DIST-003` as `STATUS_DRAFT` (`auto_assign_enabled = false`) inside `CohortDistributionDemoSeeder` and promoting it via `PublishExamSession` inside `ExamPublicationAuthorityDemoSeeder` avoids breaking standalone cohort tests while eliminating synthetic published rows.
