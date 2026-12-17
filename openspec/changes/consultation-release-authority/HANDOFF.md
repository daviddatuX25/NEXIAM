# Consultation & Release Domain Authority — Handoff

## Delivered Scope

This change establishes Action-first authority for Result Preparation, Result Release, Unrelease, and Consultation Decisions:
- `App\Release\Actions\ReleaseResult`:
  - Enforces document ownership invariant (`$document->admission_attempt_id === $attempt->id`), preventing releasing foreign documents.
  - Requires ready document (`STATUS_READY`), accepted attempt (`isAccepted()`), and finalized exam grading session.
  - Inviolable founder decision: strictly permits result release before a consultation decision is recorded (`ReleaseWithoutDecisionTest.php`).
  - Row locking: locks `$attempt`, `$document`, and all active releases for the attempt with `lockForUpdate()`.
  - Atomically demotes previous active releases (`is_current = false`, `superseded_at = now()`, `unreleased_at = now()`) and assigns incremented `release_version`.
  - Idempotency: binds idempotency key to target attempt and document.
  - Records `release.result_released` audit event and dispatches notification intent after commit.
- `App\Release\Actions\UnreleaseResult`:
  - Row-locks target `ResultRelease`, enforces `is_current === true` and `unreleased_at === null`, records unrelease reason and timestamp, and records `release.result_unreleased` audit event.
- `App\Release\Actions\PrepareResultDocument`:
  - Enforces finalized exam grading session before private checksum artifact generation and `STATUS_READY` document settlement under `AssignmentPlanningMutex::DOMAIN_CONSULTATION`.
  - Prevents duplicate ready document generation for the same attempt and template version.
- `App\Release\Actions\RecordConsultationDecision`:
  - Row-locks attempt under transaction, requires an active consultation assignment (`ConsultationAssignment`), validates decision type (`approve`, `modify`, `override`, `defer`), records decision, and records `consultation.decision_recorded` audit event.

## Verification Evidence

- Backend tests passed:
  - `tests/Feature/Release/ConsultationReleaseAuthorityTest.php`: **9 passed / 64 assertions**
  - `tests/Feature/Release/ReleaseFlowTest.php`: **3 passed / 20 assertions**
  - `tests/Feature/Release/ReleaseWithoutDecisionTest.php`: **2 passed / 12 assertions**
  - Total: **14 passed / 96 assertions**
- Scoped Pint: passed.
- OpenSpec validation: `openspec validate consultation-release-authority --strict` passed.
