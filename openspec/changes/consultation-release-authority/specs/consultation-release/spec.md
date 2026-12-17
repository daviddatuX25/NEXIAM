## ADDED Requirements

### Requirement: Result release MUST enforce document ownership and finalized grading

`ReleaseResult` MUST verify that the target document belongs to the target attempt (`document.admission_attempt_id === attempt.id`), the document is ready (`status === 'ready'`), the attempt is accepted, and the attempt has an active exam assignment with finalized grading. It MUST NOT require a prior consultation decision.

#### Scenario: Foreign document release rejected
- **WHEN** a caller invokes `ReleaseResult` with a document belonging to a different admission attempt
- **THEN** the Action throws a `RuntimeException` and creates no release or audit event

#### Scenario: Legitimate release without consultation decision
- **WHEN** an accepted attempt with finalized exam grading has a ready result document
- **THEN** `ReleaseResult` creates a current `ResultRelease`, demotes previous releases, and records `release.result_released` audit

### Requirement: Result release MUST demote previous active releases atomically

When a new result release is created for an admission attempt, any existing active releases for that attempt MUST be marked `is_current = false` with `superseded_at` and `unreleased_at` set to the current timestamp.

#### Scenario: Superseding an existing release
- **WHEN** a second result release is created for an attempt
- **THEN** the previous release has `is_current = false`, the new release has `is_current = true` with incremented `release_version`, and both are committed atomically

### Requirement: Result unrelease MUST require an active release and record a reason

`UnreleaseResult` MUST verify under row lock that the target release is currently active (`is_current === true` and `unreleased_at === null`). It MUST set `is_current = false`, record the unrelease reason and timestamp, and emit `release.result_unreleased` audit.

#### Scenario: Unreleasing an active release
- **WHEN** an authorized user unreleases an active release with a valid reason
- **THEN** the release is updated to `is_current = false` with `unreleased_at` recorded, and audit event is emitted
