## Why

Consultation decisions and result releases require strict Action-level resource ownership, row locking, and idempotency guarantees to be safely automated by human staff, queued workers, or AI assistants. The ordinary `ReleaseResult` action must enforce that the released document belongs to the attempt, grading is finalized, and current releases are demoted atomically, while strictly honoring the founder decision that permits result release before a consultation decision.

## What Changes

- Enforce document ownership invariant in `ReleaseResult`: verify `$document->admission_attempt_id === $attempt->id` under row lock to prevent releasing foreign documents.
- Enforce prerequisites in `ReleaseResult`: require `$document->status === ResultDocument::STATUS_READY`, `$attempt->isAccepted()`, and an active exam assignment with finalized grading session.
- Preserve inviolable founder decision: do NOT require a consultation decision prior to result release.
- Concurrency and idempotency in `ReleaseResult`: lock attempt and document under transaction, lock and demote previous active releases (`is_current = false`, `superseded_at = now()`), create new `ResultRelease`, record audit event, and enqueue notifications after commit.
- In `UnreleaseResult`: lock target release, verify it is currently active, mark `is_current = false` with unrelease timestamp and reason, and record audit event.
- In `PrepareResultDocument`: verify grading is finalized before creating ready document, lock mutex, and prevent duplicate ready document creation.
- In `RecordConsultationDecision`: lock attempt, assert active consultation assignment, verify decision type, record decision and audit event under transaction.

## Capabilities

### New Capabilities

- `consultation-release-authority`: Action-first invariants, document ownership verification, atomic demotion, and idempotent receipts for result release and consultation decisions.

### Modified Capabilities

None.
