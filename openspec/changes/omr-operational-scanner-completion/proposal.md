## Why

The OMR engine, evidence review, and seat-derived answer-key resolver exist, but ordinary scanning still lacks a single fluid session-resolution and exception-recovery journey. This blocks trustworthy end-to-end scoring and makes the Dry Run feel different from real OMR Scoring.

## What Changes

- Make this change the sole owner of ordinary scanner completion, Dry Run parity, and resolver recovery UX; older OMR changes remain evidence owners for canonical authoring and physical qualification only.
- Keep session context implicit when scanning from an Exam/Grading Session, so staff select the session once for the batch rather than for every paper.
- Add hybrid smart matching for a generic scanner: automatically choose a session only when the detected Applicant Number resolves to exactly one eligible assignment with a recorded submission; otherwise stop and ask staff.
- Return missing-submission cases to Exam Monitoring for repair, then retry the same retained scan without creating partial score state.
- Give every typed identity, QR, template, duplicate, submission, seat, Set, and key failure plain-language status, one safe primary action, authorization-aware recovery, stale/concurrent conflict handling, and return-to-sheet behavior.
- Wire the existing audited duplicate disposition into the ordinary operator UI.
- Make OMR Scoring Dry Run use the same capture, preflight, resolver, evidence, review, confirmation, and score-projection services as real OMR Scoring. Dry Run may provide simulated context/expected evidence but cannot fork recognition or key-resolution rules.
- Preserve fail-closed behavior, immutable evidence, applicant-facing Set/key redaction, and the production physical-qualification gate.
- Replace the two-card Exam Materials overview with Answer Sheet, Booklets, and OMR Test; remove the global Setup Dry Run shortcut.
- Add signed-paper copy policies for unique issued sheets and photocopy-compatible masters without expanding QR identity.
- Add narrowly scoped, audited emergency reproduction so a unique source page can receive bounded additional claims during one Exam Session.
- Keep proctor spatial seating/Booklet distribution and per-aptitude timers as separate follow-up changes.

## Capabilities

### New Capabilities

- `omr-operational-session-resolution`: Batch-carried session context plus exact-one hybrid session discovery for generic scanning, with explicit ambiguity handling.
- `omr-exception-recovery`: State-specific operator recovery for identity, QR, duplicate, template, submission, seat, and key failures.
- `omr-dry-run-parity`: One shared production/Dry Run processing pipeline with explicit mode/context differences and identical resolver/scoring behavior.
- `omr-paper-lifecycle`: Three-area Exam Materials setup, Booklet-only session material selection, policy-aware print issuance and claims, and controlled emergency reproduction.

### Modified Capabilities

None. Policy-aware copy recovery remains part of the new `omr-paper-lifecycle` capability and reuses the existing exception-recovery contract.

## Impact

- Affected application areas: grading OMR capture/review, generic scan entry, Exam Monitoring return links, Dry Run host, OMR resolver/query services, audit/idempotency boundaries, demo seeds, and focused Pest/Vitest/Playwright coverage.
- No QR payload expansion: QR remains instance/version/page provenance and does not gain applicant, session, Booklet Set, or answer-key identity.
- No automatic guess from time, room, handwriting, name, birthdate, signature, or observed Set.
- Additive paper-policy, append-only claim, and emergency-authorization persistence plus Setup/production reconciliation UI.
- No production qualification claim until the separate real printer/device corpus and qualification evidence pass.

## Supersession update — 2026-09-22

`omr-dual-mode-and-flexible-paper-lifecycle` is the implementation authority for QR-disabled issuance/provenance, one-to-four-page pending capture sets, same-Applicant-Number page pairing, registration-aware inference, and live viewfinder behavior. It supersedes this proposal's signed-QR-only paper assumption and the classification of richer multi-page operator drills as a follow-up. This proposal retains authority and completed evidence for server-owned session discovery, ordinary recovery UX, duplicate disposition, and production/OMR-Test parity.

