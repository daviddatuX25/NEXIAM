## 1. Action Invariant Hardening

- [x] 1.1 Enforce document ownership invariant (`$document->admission_attempt_id === $attempt->id`), accepted attempt check, finalized grading session check, and founder decision (no consultation decision required) in `ReleaseResult`.
- [x] 1.2 Lock and atomically demote previous active releases (`is_current = false`, `superseded_at = now()`) on new release creation, with caller idempotency key binding.
- [x] 1.3 Harden `UnreleaseResult` to lock target release, verify `is_current === true` and `unreleased_at === null`, and record reason and audit event.
- [x] 1.4 Verify `PrepareResultDocument` checks finalized grading before generating ready document, and `RecordConsultationDecision` verifies active consultation assignment and valid decision type under transaction lock.

## 2. Feature Tests & Parity Verification

- [x] 2.1 Verify `ConsultationReleaseAuthorityTest.php` covering foreign document rejection, unready document rejection, release without consultation decision, concurrent/idempotent release, active unrelease, and duplicate prepare document prevention (**14 passed / 96 assertions** across `tests/Feature/Release/`).
- [x] 2.2 Validate OpenSpec artifacts under `openspec/changes/consultation-release-authority/` with `--strict`.
