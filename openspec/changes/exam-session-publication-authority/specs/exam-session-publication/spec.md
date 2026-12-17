## ADDED Requirements

### Requirement: Exam session publication readiness MUST use one shared material-routed preflight

`ExamSessionPublishPreflight` MUST evaluate publication readiness without mutating state and MUST be used by `ExamSessionPresenter`, `ExamSessionProjection`, `ExamSessionPublishHandler`, and `PublishExamSession`. A session is publishable only when it is in `draft` status, has an active examination room, has valid `starts_at` and `effective_end_at` timestamps, has at least one active `ExamAssignment`, references both a finalized `OmrQuestionBookletVersion` (with a usable active `OmrAnswerSheetTemplateVersion`) and an active compatible `SeatingArrangement` for its room, has finalized Booklet Sets for every Set code required by the arrangement pattern, and has an active assignment count not exceeding the arrangement's generated desk count (`rows * columns`).

#### Scenario: Material-ready draft session passes preflight
- **WHEN** a draft exam session has an active exam room, valid schedule timestamps, at least one active assignment within desk capacity, a finalized Booklet with a usable Answer Sheet, a room-compatible active seating arrangement, and all required Set codes finalized
- **THEN** `ExamSessionPublishPreflight` returns `ok = true`, `reason = null`, the ordered list of passed checks, and a deterministic non-empty `roster_material_fingerprint`, and both `ExamSessionPresenter` and `ExamSessionProjection` report `is_publishable = true` with `publish_block_reason = null`

#### Scenario: Missing or incomplete materials block human UI and Xiam proposal identically
- **WHEN** a draft exam session with an active assignment is missing a Booklet or seating arrangement, or references a draft Booklet, an unusable Answer Sheet, an incompatible/inactive seating arrangement, an unavailable required Set code, or a roster exceeding desk capacity
- **THEN** `ExamSessionPublishPreflight` returns `ok = false` with the specific human-readable block reason, `ExamSessionPresenter` and `ExamSessionProjection` expose that exact `publish_block_reason` with `is_publishable = false`, and `ExamSessionPublishHandler` fails closed on proposal with the same reason

### Requirement: Final publication Action MUST enforce material-routed invariants and optional fingerprint under transaction locks

`PublishExamSession::handle` MUST execute inside a database transaction that locks the `ExamSession`, ordered active `ExamAssignment` rows (`admission_attempt_id ASC, id ASC`), `Room`, `OmrQuestionBookletVersion`, `OmrAnswerSheetTemplateVersion`, and `SeatingArrangement` rows with `lockForUpdate()`. It MUST NOT permit publishing when both `booklet_version_id` and `seating_arrangement_id` are null. Before writing any status transition, `ExamSessionMaterialSnapshot`, `ExamSessionSeat`, `ExamAssignmentSeatAllocation`, notification intent, or audit event, it MUST verify `expectedVersion`, re-verify all `ExamSessionPublishPreflight` invariants against the locked rows, and—when `$expectedFingerprint` is provided—verify that the locked `roster_material_fingerprint` matches `$expectedFingerprint`.

#### Scenario: Atomic material-routed publication
- **WHEN** `PublishExamSession::handle` is invoked with matching `expectedVersion` (and matching `expectedFingerprint` when supplied) on a material-ready draft session
- **THEN** it atomically transitions the session to `published`, increments `version`, creates one current `ExamSessionMaterialSnapshot` revision, creates the ordered `ExamSessionSeat` manifest (`rows * columns`), creates one active `ExamAssignmentSeatAllocation` per active assignment in canonical `(admission_attempt_id, id)` order, records the `exam.session_published` audit event, and dispatches applicant notification intents after commit

#### Scenario: Missing materials or failed invariant aborts with zero partial writes
- **WHEN** `PublishExamSession::handle` is called on a session with null Booklet/arrangement IDs, a non-finalized Booklet, an unusable Answer Sheet, an incompatible/inactive seating arrangement, a missing required Set, or a roster exceeding desk capacity
- **THEN** the Action throws a `RuntimeException` and rolls back completely, leaving the session in `draft` status at its prior `version` with zero snapshots, seats, allocations, or publication audit events

#### Scenario: Stale roster or material fingerprint between proposal and execution aborts with zero partial writes
- **WHEN** a caller (such as `ExamSessionPublishHandler`) captures `roster_material_fingerprint` at proposal time and the active assignment roster, Booklet/Template state, or seating arrangement changes before execution even while `ExamSession.version` remains unchanged
- **THEN** `PublishExamSession::handle` rejects the stale fingerprint under lock with `RuntimeException('Stale exam session roster or material state.')` and writes no status change, snapshot, seat, allocation, or audit event

### Requirement: Deterministic developer seed MUST provide clickable publish-ready and blocked draft fixtures

The default seed pipeline MUST include `ExamPublicationAuthorityDemoSeeder` after `CohortDistributionDemoSeeder` so developers and automated verification have an Action-backed publish-ready draft session (`EX-PUB-READY`) with a finalized Booklet (`DEMO-ROUTED-MATERIALS`), compatible active seating arrangement, and dedicated accepted applicant assignment, alongside the incomplete blocked draft session (`EX-DIST-002`), without consuming the unassigned cohort distribution pool (`APP-DIST-EX01`..`10`) or inserting synthetic un-snapshotted published sessions.

#### Scenario: Reseeded demo state supports immediate publication and negative verification
- **WHEN** `DatabaseSeeder` or `ExamPublicationAuthorityDemoSeeder` runs
- **THEN** `EX-PUB-READY` is in `draft` status with `is_publishable = true` and can be published via the human UI or `PublishExamSession`, `EX-DIST-002` is in `draft` status with `is_publishable = false`, and `EX-DIST-003` is published through `PublishExamSession` with a valid current material snapshot and seat allocation
