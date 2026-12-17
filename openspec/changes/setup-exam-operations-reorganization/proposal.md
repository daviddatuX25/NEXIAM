## Why

Setup currently exposes implementation-oriented catalogs instead of the staff workflows they support: the approved canonical answer sheet is hidden from the compiled-template list, room setup stops at capacity, and OMR configuration duplicates concepts already owned by the answer-sheet artifact. Reorganizing these surfaces now establishes one discoverable exam-preparation path without pre-empting the later redesign of live OMR scoring, auto/batch capture, and evidence review.

## What Changes

- Reorganize `/setup` into task-oriented groups while preserving its actionable readiness checks and capability gates.
- Add `/setup/exam-materials` as the staff entry for the current answer sheet, booklets/answer keys, and exam kits.
- Present the current `CANONICAL-HTML` authoring lineage as the only approved default OMR dataset; remove unrelated synthetic templates and the empty preset draft from the normal developer seed and staff-visible workspace.
- Preserve the exact current Draft 1 definition and required artifacts through a hash-verified, deterministic seed fixture before any reset or destructive cleanup.
- Replace the room page's inline create form with the legacy-shaped list → create/edit flow, then add real reusable seating-profile CRUD and a deterministic desk/pattern preview under each room.
- Keep result-sheet templates as an independent destination and do not modify or remove the preserved `feature/result-sheet-printing` worktree.
- Retire “OMR Engine” as a staff-facing setup concept. Do not add an OMR scoring dry-run route or placeholder in this cut; that surface follows the production OMR scoring workbench redesign and must reuse its capture/review modules.
- Preserve existing OMR deep links during migration through intentional redirects or stable routes; do not weaken compile, qualification, activation, authorization, audit, or concurrency gates.
- Defer session seating snapshots, automatic applicant/desk assignment, booklet-set allocation, monitoring seating grids, and seating-arrangement printing to a later change built on the seating-profile contract.

## Capabilities

### New Capabilities

- `setup-exam-operations-navigation`: Task-oriented Setup information architecture, readiness presentation, capability-aware destinations, route cutover, and compatibility behavior.
- `exam-materials-workspace`: A unified staff workspace for the current canonical answer sheet, booklets/keys, and exam-kit readiness, including exact approved-seed preservation and one visible answer-sheet lineage.
- `room-seating-profiles`: Room list/create/edit flows plus reusable, validated seating profiles with deterministic desk labels and pattern previews; session allocation remains out of scope.

### Modified Capabilities

<!-- No promoted main capability specifications currently exist under openspec/specs/. -->

## Impact

- Setup dashboard projection, navigation, routes, controllers, Inertia pages, breadcrumbs, and focused feature/browser coverage.
- OMR developer seeders and the canonical Draft 1 artifact fixture; current live Draft 1 evidence is backed up and verified before reset.
- Room persistence, validation, authorization, audit events, factories/seed data, and room setup pages.
- Existing OMR authoring, booklet, pair, result-template, exam-session, monitoring, and grading routes remain domain authorities outside this cut.
- No dependency changes. No merge or deletion of `feature/exam-monitoring-offline` or `feature/result-sheet-printing` worktrees.