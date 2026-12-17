## Why

Human scheduling (`ExamSessionPresenter`), Xiam read/propose adapters (`ExamSessionProjection`, `ExamSessionPublishHandler`), and the canonical domain Action (`PublishExamSession`) currently enforce divergent publication predicates. Specifically:
- `ExamSessionPresenter` checks only non-null `booklet_version_id` and `seating_arrangement_id` IDs without verifying Booklet finalization, Answer Sheet usability, seating-arrangement eligibility, required Booklet Set availability, or roster-vs-desk capacity.
- `ExamSessionProjection` reports `is_publishable = true` without checking Booklet or seating-arrangement readiness at all.
- `ExamSessionPublishHandler` proposes `exams.session.publish@1` by checking only draft status, `expected_version`, and `assigned_count >= 1`, omitting room, schedule, Booklet, Answer Sheet, seating arrangement, Set availability, and roster-material fingerprint checks.
- `PublishExamSession::snapshotMaterials` contains a both-null (`booklet_version_id === null && seating_arrangement_id === null`) loophole that allows a session to transition to `published` with no `ExamSessionMaterialSnapshot`, no `ExamSessionSeat` manifest, and no `ExamAssignmentSeatAllocation` rows—violating the approved `exam-material-routing-and-seating-patterns` (EMR-S02) contract. Furthermore, `AssignApplicantToExamSession` and `RemoveApplicantFromExamSession` do not increment `ExamSession.version`, so `expected_version` alone cannot detect roster or material drift between a preflight/proposal and final execution.

## What Changes

- **BREAKING:** Remove the booklet-less/arrangement-less publication loophole from `PublishExamSession`. Under EMR-S02 and `reusable-seating-arrangements`, every published `ExamSession` requires an active exam room, valid schedule timestamps (`starts_at < effective_end_at`), at least one active assignment, a finalized `OmrQuestionBookletVersion` with a usable `OmrAnswerSheetTemplateVersion`, an active compatible `SeatingArrangement` passing `SeatingArrangementEligibility`, all arrangement-referenced Booklet Set codes finalized on the Booklet, and active assignment count within generated desk capacity (`rows * columns`).
- Introduce `App\Examination\Support\ExamSessionPublishPreflight` as the single non-mutating preflight evaluator shared by `ExamSessionPresenter`, `ExamSessionProjection`, `ExamSessionPublishHandler`, and `PublishExamSession`. It returns structured readiness (`ok`, `code`, `reason`, `checks`, `assigned_count`, `desk_count`, `required_set_codes`, and a deterministic SHA-256 `roster_material_fingerprint` over ordered active assignments and Booklet/Answer Sheet/SeatingArrangement state).
- Enforce the exact same ordered invariants and optional `expectedFingerprint` check inside `PublishExamSession::handle` under `DB::transaction` and `lockForUpdate()` across `ExamSession`, ordered active `ExamAssignment` rows, `Room`, `OmrQuestionBookletVersion`, `OmrAnswerSheetTemplateVersion`, and `SeatingArrangement` before any status, snapshot, seat, allocation, notification, or audit write.
- Seed a deterministic Action-backed publish-ready draft session `EX-PUB-READY` via `ExamPublicationAuthorityDemoSeeder` (retaining `EX-DIST-002` as the incomplete draft negative fixture and ensuring `EX-DIST-003` does not bypass Action publication), and add focused Pest coverage for positive publication, all material/room/roster negative branches, stale version, stale roster/material fingerprint rejection with zero partial writes, and human/Xiam/Action parity.

## Capabilities

### New Capabilities

- `exam-session-publication`: Shared non-mutating publication readiness preflight, mandatory material-routed publication invariants, deterministic roster-material fingerprinting, and atomic snapshot/seat/allocation/audit execution for `PublishExamSession` (EMR-S02, E2-S06).

### Modified Capabilities

None. This scoped domain change implements task 3.2 of `action-core-authority-realignment` and reconciles `PublishExamSession` with `exam-material-routing-and-seating-patterns`.

## Impact

- `system/app/Examination/Support/{ExamSessionPublishPreflight,ExamSessionPresenter}.php`
- `system/app/Examination/Actions/PublishExamSession.php`
- `system/app/Application/Capabilities/Handlers/Exams/{ExamSessionPublishHandler,ExamSessionProjection}.php`
- `system/database/seeders/{ExamPublicationAuthorityDemoSeeder,CohortDistributionDemoSeeder,DatabaseSeeder}.php`
- `system/tests/Support/E2Helpers.php`, `system/tests/Feature/Examination/ExamSessionPublishAuthorityTest.php`, `system/tests/Feature/Ai/XiamExamSessionAssistantTest.php`, `system/tests/Feature/Admission/AdmissionFlowTest.php`
- Crosswalk: legacy `Admin/ExamSessionController` & `Admin/TestScheduling/{Index,Create,Edit,Show}` (`docs/legacy-reference/11-exam-scheduling-trace.md`, `REWRITE` per REQ-VS-005), FR-008–016, E2-S06 (`docs/epics-and-stories-e2.md`), EMR-S02 (`openspec/changes/exam-material-routing-and-seating-patterns/implementation-spec.md`), P-EXM-01/02 (`docs/e2-page-state-catalog.md`), `action-core-authority-realignment` task 3.2.
