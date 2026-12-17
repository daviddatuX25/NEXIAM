## Why

The current exam-session model makes seating arrangements room-owned and copies a Booklet Set directly onto each applicant assignment, while OMR capture can also accept separately selected applicant and Set values. That couples volatile planning to scoring authority and leaves the signed Answer Sheet QR, shaded Applicant Number, session Booklet, effective seat, and answer key without one efficient and coherent resolution path.

This change corrects that foundation before the production scanner and OMR Scoring Dry Run are mirrored. It also removes repetitive per-room seating setup by making seating arrangements reusable globally or explicitly applicable to selected rooms.

## What Changes

- **BREAKING**: replace room-owned seating profiles as the target model with reusable seating arrangements that may be available to all compatible rooms or restricted to selected rooms, with an optional default per room.
- Materialize an immutable ordered seat manifest when an Exam Session is published. Each session seat owns its hidden Booklet variant derived from the arrangement; the variant is not applicant-facing and is not independently selected for an applicant.
- Link an Exam Assignment to an effective session seat and preserve relocation history. Scoring derives the expected Booklet Set from the effective submitted seat and frozen session material snapshot rather than treating `exam_assignments.booklet_set_id` as independent authority.
- Make the shaded Applicant Number the normal sheet-to-applicant resolver within the selected grading/session context. Ambiguous, unknown, duplicate, ineligible, or conflicting numbers enter explicit review rather than requiring proctors to bind every paper during distribution.
- Keep the signed Answer Sheet QR limited to system-issued sheet instance, immutable Answer Sheet version, page identity, signature verification, lifecycle, and duplicate-use detection. It contains no applicant or Booklet Set identity and does not claim to distinguish a physical original from its photocopy.
- Resolve the scoring key through `Applicant Number → eligible Admission Attempt → Exam Assignment → effective submitted session seat → hidden Booklet variant → frozen session Set key`, with mismatches and missing links failing closed.
- Preserve existing page-aware blank-instance rows and QR page identity so a later two-page OMR cut can extend the operator flow without another identity-schema rewrite.
- Explicitly defer the mirrored production scanner/OMR Scoring Dry Run workbench, universal ingest, camera/gallery redesign, and new two-page operator behavior. Those follow after this relationship and seating foundation is implemented and proven.

## Capabilities

### New Capabilities
- `reusable-seating-arrangements`: Globally reusable or selected-room seating arrangements, room compatibility/defaults, immutable session seat manifests, effective seat allocation, and relocation history.
- `omr-material-resolution`: Efficient Applicant Number, signed Answer Sheet QR, session Booklet, hidden seat-derived variant, frozen answer-key, duplicate, and exception resolution without per-sheet proctor binding.

### Modified Capabilities

None. The repository has no promoted root capability specs; this change supersedes conflicting requirements only within the active change set and records the migration explicitly.

## Impact

- **Data:** room seating profiles, Exam Session material snapshots, session seats/allocations, Exam Assignments, OMR capture sheets, blank Answer Sheet instances, and migration/backfill rules.
- **Backend:** room/seating setup Actions and queries; session create/update/publish/unpublish; attendance/submission seat capture; OMR upload, identity matching, effective-answer projection, and batch confirmation.
- **Frontend:** seating arrangement setup and Exam Session selection/preview. Applicant-facing and ordinary proctor surfaces must not expose Booklet variant letters.
- **Security/audit:** capability-gated arrangement management; immutable publication snapshots; reasoned seat relocation; signed QR validation; duplicate sheet detection; applicant/Set mismatch evidence; no applicant PII or answer-key identity in QR payloads.
- **Deferred dependents:** shared production/dry-run scanning workbench and expanded multi-page scanner behavior remain planned follow-ups, not implementation scope for this change.
