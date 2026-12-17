## 1. Preservation Gate

- [x] 1.1 Record the current `CANONICAL-HTML` draft lock, definition hash, artifact hash, geometry identity, referenced artifact IDs, and file SHA-256 values without mutating the source database.
- [x] 1.2 Produce an immutable external backup of Draft 1 authoring data, verification rows, and retained assets; record the backup location and checksum in `HANDOFF.md` without committing the large historical evidence payload.
- [x] 1.3 Add a deterministic, stable-code canonical fixture manifest and the minimum required source/native/reference/print assets for the approved current answer sheet.
- [x] 1.4 Add focused tests that fail when fixture definition, artifact, geometry, or file hashes drift from the approved manifest.
- [x] 1.5 Reconstruct `CANONICAL-HTML` in an isolated clean database and prove matching semantic definition, rendered page, native bundle, artifact hash, and geometry identity before permitting seed cleanup.

## 2. Seeder Separation

- [x] 2.1 Inventory tests that implicitly depend on `OmrFocusedDemoSeeder`, `CANONICAL-PRESET`, `SYN-OMR-PROFILE-150`, or `SYN-DIAG-CONTRACT`.
- [x] 2.2 Move required synthetic OMR fixtures behind explicit focused test seeders so the normal developer seed no longer creates them.
- [x] 2.3 Update `OmrCanonicalDemoSeeder` to reconstruct only the approved `CANONICAL-HTML` lineage and its required clickable demo state from the verified fixture.
- [x] 2.4 Add and run focused seed tests proving a clean normal seed exposes one canonical OMR lineage while explicit diagnostic seeders still support their owning tests.
- [x] 2.5 Verify seed changes do not delete or rewrite existing OMR rows merely by opening a page or running a non-destructive default seed update.

## 3. Room Seating Domain

- [x] 3.1 Search the installed Laravel documentation for PostgreSQL uniqueness, transactional locking, validation, and migration patterns before changing backend code.
- [x] 3.2 Add failing feature/model tests for seating-profile CRUD, room capacity, normalized-name uniqueness, supported patterns, authorization, audit, and at-most-one-active-default concurrency.
- [x] 3.3 Add the `room_seating_profiles` migration with room ownership, geometry, supported pattern, active/default state, indexes, foreign keys, and database-enforced active-default uniqueness.
- [x] 3.4 Add the `RoomSeatingProfile` model, relationships, casts, factory, and developer seed data following existing room conventions.
- [x] 3.5 Implement deterministic row-major seat labels and uniform/checkerboard/latin-four/linear-alternating preview projection without persisted desk rows.
- [x] 3.6 Implement transactional create/update/activate/deactivate/default actions with `CapabilityAuthorizer`, row locking, typed validation failures, and audit events.
- [x] 3.7 Reject room capacity reductions that would invalidate an active seating profile and report the blocking profile/minimum capacity.
- [x] 3.8 Run the focused seating-profile and room-domain tests, then format changed PHP with Pint.

## 4. Rooms and Seating Interface

- [x] 4.1 Replace the inline room-create form with the legacy-aligned searchable room list and separate create/edit routes and pages.
- [x] 4.2 Add a room detail page that shows room facts, activation state, and its real seating-profile list.
- [x] 4.3 Add seating-profile create/edit pages with rows, columns, booklet pattern, active/default state, validation feedback, and derived desk count.
- [x] 4.4 Add a responsive deterministic seating preview that distinguishes seat label from booklet-pattern intent and states that no applicants are assigned in Setup.
- [x] 4.5 Add empty, validation, authorization-denied, inactive, and capacity-blocked interface states without placeholder controls.
- [x] 4.6 Add focused Inertia/route tests for room list/create/edit/detail and seating-profile pages.
- [x] 4.7 Browser-verify room and seating flows on desktop and mobile, including keyboard operation, visible focus, and no horizontal page overflow.

## 5. Exam Materials Read Model

- [x] 5.1 Add failing projection tests for a draft-only canonical lineage, compiled version history, active/retired versions, truthful readiness, booklet/key summary, and Exam Kit summary.
- [x] 5.2 Implement a dedicated Exam Materials query/projection that unifies canonical draft and immutable versions by stable lineage code without copying mutation rules.
- [x] 5.3 Add the capability-gated `/setup/exam-materials` controller and named route.
- [x] 5.4 Add focused authorization and Inertia response tests for the Exam Materials page.
- [x] 5.5 Run the focused Exam Materials backend tests and format changed PHP with Pint.

## 6. Exam Materials Interface

- [x] 6.1 Build the responsive Exam Materials page with the current answer sheet first, truthful lifecycle status, direct studio/preview actions, booklet/key section, and Exam Kit section.
- [x] 6.2 Show draft and compiled versions as one lineage and remove storage-oriented catalog choices from the primary staff flow.
- [x] 6.3 Implement truthful empty states when no booklet/key or Exam Kit exists; never claim scoring readiness without the required active material.
- [x] 6.4 Change the completed studio Finish destination and relevant breadcrumbs to `/setup/exam-materials` while retaining incomplete verifier behavior.
- [x] 6.5 Add focused frontend/feature coverage for current-answer-sheet visibility, version lineage, empty states, and completion navigation.
- [x] 6.6 Browser-verify the exact approved Draft 1 is immediately visible and opens correctly on desktop and mobile.

## 7. Setup IA Cutover

- [x] 7.1 Refactor the setup-readiness projection into Exam preparation and Institutional setup groups without losing any current create/activate check or capability gate.
- [x] 7.2 Update `/setup` to present each owning destination once: Exam Materials, Rooms & seating, Result sheets, and the existing institutional catalogs.
- [x] 7.3 Ensure this cut renders no OMR Engine link, OMR scoring dry-run placeholder, duplicate scanner entry, or non-functional seating action.
- [x] 7.4 Keep `/setup/result-templates` as the result-template authority and restrict changes to required navigation/breadcrumb integration; do not modify the preserved result-sheet worktree.
- [x] 7.5 Migrate internal OMR hub callers and add intentional compatibility redirects only where an old list route is obsolete; retain studio, preview, booklet, and pair deep links.
- [x] 7.6 Add focused setup-readiness, capability, route-binding, redirect, and breadcrumb tests.
- [x] 7.7 Browser-verify Setup navigation for setup, assessment, and quota capability combinations on desktop and mobile.

## 8. Final Verification and Handoff

- [x] 8.1 Run all focused changed-area Pest tests and targeted frontend checks; fix only failures caused by this change.
- [x] 8.2 Run the production frontend build and changed-file formatting/lint checks.
- [x] 8.3 Run the Impeccable detector once across all changed interface targets and resolve every applicable finding.
- [x] 8.4 Perform one final browser pass across Setup, Exam Materials, Rooms & seating, existing Result Templates, retained OMR deep links, and capability-denied states.
- [x] 8.5 Update the OpenSpec task statuses, `HANDOFF.md`, and master checkpoint with seed credentials/recreate commands, fixture and backup hashes, feature URLs, observed starting state, and deferred scoring/seating integration boundaries.
- [x] 8.6 Confirm `feature/exam-monitoring-offline` and `feature/result-sheet-printing` worktrees remain present and unmodified by this change.

## 9. Answer-Sheet Route and Vocabulary Cutover

- [x] 9.1 Replace generated answer-sheet list, create, edit, save, and discard URLs with the `/setup/exam-materials/answer-sheets` resource hierarchy.
- [x] 9.2 Redirect supported legacy OMR Studio and canonical-draft GET bookmarks to the new staff-facing pages without weakening capability or owner checks.
- [x] 9.3 Remove canonical-artifact terminology from Exam Materials and Answer Sheet Studio headings, descriptions, messages, and image alternatives while preserving internal contracts and stable codes.
- [x] 9.4 Add focused route/projection tests for the new URLs, legacy redirects, authorization, and plain-language presentation.
- [x] 9.5 Run focused Pest and frontend tests, rebuild active assets, and browser-verify navigation from Exam Materials through the answer-sheet editor.
- [x] 9.6 Update `HANDOFF.md` and the master checkpoint with the final staff route and retained internal protocol boundary.