## Context

Result preparation, result release, unrelease, and consultation decisions are core post-assessment operations. Per greenfield architecture rules, every mutation must be owned by an ordinary Action that enforces its own resource ownership, locks, prerequisites, audit events, and idempotency, without relying on ambient HTTP request state.

## Goals / Non-Goals

**Goals:**
- Enforce that a released document strictly belongs to the attempt (`$document->admission_attempt_id === $attempt->id`).
- Atomically demote previous active releases when releasing a new version.
- Ensure result releases are idempotent via an explicit caller idempotency key bound to the attempt and document.
- Honor the founder decision that permits releasing results before a consultation decision is made.
- Ensure unrelease requires an active release and records reason and audit.
- Ensure consultation decisions require an active consultation assignment.

**Non-Goals:**
- Creating new staff capabilities or changing route middleware.
- Modifying PDF/HTML document templates or layout.
- Introducing autonomous AI execution of consultation decisions (which remain staff-only).

## Decisions

1. **Document Ownership Verification under Lock:**
   Inside `ReleaseResult::handle`, lock both `$attempt` and `$document` with `lockForUpdate()`. Verify that `$document->admission_attempt_id === $attempt->id`. Releasing a foreign document throws `RuntimeException('Result document does not belong to this admission attempt.')`.

2. **Founder Decision on Consultation Prerequisite:**
   `ReleaseResult` explicitly does NOT check for a prior consultation decision. This preserves the approved workflow in `ReleaseWithoutDecisionTest.php` where applicants can receive their exam results before attending or completing consultation.

3. **Active Release Demotion & Versioning:**
   Previous active releases (`is_current = true`) for the attempt are locked and updated to `is_current = false`, `superseded_at = now()`, `unreleased_at = now()`. The new release is assigned `release_version = max + 1` and `is_current = true`.

4. **Idempotent Replay:**
   If a release with the given `idempotency_key` already exists, verify it matches the target attempt and document, then return it directly. A different attempt/document with the same key throws a conflict exception.

## Risks / Trade-offs

- *Concurrently releasing results:* Mitigated by locking the attempt and document rows and locking current releases with `lockForUpdate()` within the transaction.
