## 1. Authority and Evidence Gate

- [x] 1.1 Reconcile overlapping active OMR changes, mark scanner/dry-run UI work deferred, and record this change as the sole owner of seating/material resolution before editing application code
- [x] 1.2 Complete the Legacy → disposition → FR/BR → story → page/state evidence chain for reusable arrangement management and session selection, stopping if any required authority is absent
- [x] 1.3 Open matching legacy room, seating, Exam Session, and OMR pages/controllers and record the UI elements and staff vocabulary that greenfield pages must preserve
- [x] 1.4 Add focused failing Pest scenarios for reusable applicability/defaults, snapshot immutability, seat allocation, Applicant Number matching, QR lifecycle, duplicate handling, and key resolution

## 2. Reusable Seating Data Model

- [x] 2.1 Create migrations for reusable seating arrangements, selected-room applicability, and nullable room defaults with foreign keys, normalized uniqueness, active state, and lock version
- [x] 2.2 Create migrations for snapshot revisions, copied arrangement provenance, exact manifest hashes, immutable session seats, append-only assignment-seat allocations, and submission-frozen allocation references
- [x] 2.3 Add PostgreSQL constraints and partial unique indexes for one current session snapshot, one active allocation per assignment, one active occupant per session seat, and unique seat labels/ordinals per snapshot
- [x] 2.4 Implement conservative data migration from each room-owned profile to one selected-room arrangement and preserve room defaults without automatically merging similar profiles
- [x] 2.5 Backfill published session seats, allocations, and submission references only from provable legacy profile/assignment evidence, retaining explicitly marked legacy exceptions where exact history cannot be reconstructed
- [x] 2.6 Add or update Eloquent models, enums, relationships, factories, and seed states for arrangements, applicability, session seats, allocations, and snapshot revisions

## 3. Arrangement Application and Session Publication

- [x] 3.1 Implement capability-authorized arrangement create/update/activate/deactivate operations with optimistic concurrency and normalized global naming
- [x] 3.2 Implement room applicability, capacity compatibility, and room-default invariants in domain actions reused by setup, preview, session save, and publication
- [x] 3.3 Replace room-owned seating queries with reusable arrangement catalog/default queries and remove obsolete write callers rather than maintaining compatibility aliases
- [x] 3.4 Make publication derive the required Set codes from the selected pattern and validate exactly those codes against the pinned finalized Booklet snapshot
- [x] 3.5 Materialize deterministic ordered session seats and hidden Set assignments atomically with the immutable material-snapshot revision and initial roster allocations
- [x] 3.6 Implement safe pre-start unpublish/republish using superseded snapshot revisions and block it once attendance, submission, or capture evidence exists
- [x] 3.7 Implement audited pre-start seat relocation with append-only allocation history, active-seat exclusivity, and no direct applicant Set mutation
- [x] 3.8 Freeze the effective seat allocation when recording OMR submission and keep emergency post-start physical relocation separate from scoring identity

## 4. Staff UI and Candidate Redaction

- [x] 4.1 Implement the reusable seating-arrangement list/create/edit flow using the established legacy-shaped list and form layout, existing greenfield components, and staff vocabulary
- [x] 4.2 Implement all-rooms versus selected-rooms controls, compatible-room feedback, optimistic conflict handling, and room-default selection without copying arrangements
- [x] 4.3 Update Exam Session create/edit/preview to select only applicable compatible arrangements and preview the exact deterministic desk pattern before publication
- [x] 4.4 Update authorized operational seating views to use frozen session seats and show hidden variants only where physical distribution or reconciliation requires them
- [x] 4.5 Remove Booklet Set and answer-key identity from applicant-facing serializers, Inertia props, notices, and ordinary Answer Sheet instructions
- [x] 4.6 Verify the changed web surfaces in Playwright at desktop and mobile widths, including empty, incompatible, stale-edit, selected-room, and published/read-only states

## 5. OMR Identity and Material Resolver

- [x] 5.1 Implement one typed resolver for selected session + detected Applicant Number + signed blank instance/page, returning the specified resolved and exception outcomes
- [x] 5.2 Match Applicant Number only against eligible assignments in the selected session and add capability-authorized audited exception matching without handwriting or personal-detail inference
- [x] 5.3 Enforce QR signature, immutable Answer Sheet version, page, lifecycle, claim, and duplicate rules while preserving display-code recovery only for absent or undecodable QR
- [x] 5.4 Update capture upload/analysis so clients cannot provide authoritative applicant or Booklet Set values and historical observed Set codes remain evidence only
- [x] 5.5 Resolve the answer key through submission-frozen seat → hidden session-seat Set → frozen material Set key and fail closed on missing or conflicting links
- [x] 5.6 Update effective-answer projection, batch confirmation, and score creation to consume only the unified resolver and preserve transaction/idempotency guarantees
- [x] 5.7 Add audited duplicate-applicant and duplicate-instance disposition without silent replacement, including concurrent-claim coverage
- [x] 5.8 Preserve instance `page_count`, page `page_no`, and per-page claim uniqueness without implementing new two-page scanner/review behavior

## 6. Clean Cutover and Verification

- [x] 6.1 Compare legacy assignment Set projections against seat-derived Sets on representative migrated sessions, resolve discrepancies explicitly, then remove legacy Set columns and readers
- [x] 6.2 Remove obsolete room-profile routes, actions, models, requests, presenters, React props, and tests after every caller uses reusable arrangements
- [x] 6.3 Run Pint on changed PHP files and the minimum focused Pest files for migrations, arrangement rules, publication, relocation, submission, QR resolution, duplicates, and scoring-key selection
- [x] 6.4 Exercise one Compose-backed end-to-end scenario: create/reuse an arrangement, publish a session, submit, scan by Applicant Number and QR, resolve the hidden key, and confirm scoring
- [x] 6.5 Seed clickable demo rooms, arrangements, applicants, published session seats, and blank sheets; update `HANDOFF.md` with credentials, reset/seeder commands, expected state, URLs, and known physical-paper limitations
- [x] 6.6 Update the master checkpoint and OpenSpec task state, retaining the production scanner/dry-run workbench and new multi-page operator flow as explicit follow-up changes
