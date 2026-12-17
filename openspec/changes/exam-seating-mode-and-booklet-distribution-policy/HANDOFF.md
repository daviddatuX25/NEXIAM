# Simple exam defaults and advanced controls — implementation handoff

## Status and entry point

Planning is complete and reviewed directly by the parent assistant on 2026-10-06, as requested. The founder confirmed the default/opt-in/draft-transition rules; no additional reviewer agent was spawned for this final plan. This change is the sole owner of this scoped cut, not the only in-progress change in the repository.

Read `proposal.md`, `design.md`, `TRACEABILITY.md`, all four `specs/*/spec.md`, then `tasks.md`. Strict OpenSpec validation passed in the planning session. All application implementation tasks remain unchecked. No PHP/frontend/migration/runtime data was changed, no new test was executed in this planning pass, and no seed/reset/service command was run.

Planning verification: OpenSpec apply instructions returned `state: ready` with **0/43 implementation tasks completed** and all four specification context files. A throwaway structural check passed: **22 requirements, 57 scenarios, eight traced stories**, unique parseable task IDs and no prematurely checked implementation task.

Ask Matt specification: [GitHub #34](https://github.com/daviddatuX25/NEXIAM/issues/34), labelled `ready-for-agent`. An issue organizes work but does not replace OpenSpec authority. Dependency-ordered implementation slices are in `tasks.md`; no separate child tickets were published in this planning pass.

## Locked behavior

- New institution advanced availability: seating off, alternate Sets off; preserve existing saved institution settings.
- New ordinary Exam Session: room-capacity scheduling; no arrangement preview/picker. With availability on, staff must explicitly opt into physical seats before those controls appear.
- New Booklet: one own Set A key. Different Booklets have independent keys. Institution availability does not automatically enable A–D on a version.
- Simple publication: exact room-capacity logical allocations, all using selected Booklet's A. No physical arrangement inheritance, synthetic catalog creation, first-key fallback or automatic A–D cycling.
- Assigned publication: freeze the chosen physical manifest and every required valid Set. Missing required key/policy/roster/stale evidence fails atomically.
- Disabled advanced drafts retain saved choices/keys but cannot complete advanced publication/finalization. Re-enable or explicitly convert; populated B–D removal requires confirmation.
- Published mode/capacity/seats/Set pins remain authoritative regardless of later flags, room defaults or names. Unknown old intent is classified conservatively before live projection cutover.
- Normal roster/check-in: Set-free. Simple/A-only sessions have no misleading seat/grid/distribution controls. Actual multi-Set snapshot: separately requested simple applicant/Set list, fresh exact-session authority, no seat coordinates/keys or automatic preload. Existing published obligations survive availability-off with a truthful history label.
- Exam/consultation booking remains independently owned, with unchanged open/close/eligibility semantics. Applicant/Xiam guidance must not promise a physical seat. Preserve the existing notice's own assigned-mode seat number only when verified from the frozen current allocation.

## Ordered slices and genuine blockers

| Slice | Blocked by | Complete observable result |
|---|---|---|
| A — Working settings | Scoped inventory/ownership | Both default-off availability settings save/read with revision, scope and audit; no mass session/key/booking side effects |
| B — Session mode/publication | A | Ordinary form has no preview; explicit assigned opt-in; correct A-only logical or physical publication and frozen later capacity |
| C — Booklet gating | A; integrate publication checks with B | One-key editor by default, backend alternate gates, retained disabled drafts and confirmed recovery |
| D — Historical interpretation | B schema; before E activation | All revisions reported; proven classification or explicit unknown; management evidence resolution; material hashes/pins unchanged |
| E — Monitoring/list | B + C + D | Correct frozen physical/simple display, ordinary payload privacy, conditional explicit multi-Set list and fresh duty checks |
| F — Cross-surface proof/delivery | A–E | Applicant/Xiam/report/print consumers and independent booking agree; focused Compose/browser/build proof and clickable seeded paths |

B and C can be implemented as independent owned slices after A, but have shared material/publication files: one integration owner, no concurrent conflicting edits. D expansion/backfill is part of the integrated schema cut; do not promise a separately deployable partial snapshot migration. Every shipped slice must be end-to-end and verified, not a model/UI scaffold.

## Direct review conclusions

The plan repairs the observed missing dependency; makes initial preview opt-in; keeps the founder-requested institution Set switch; enforces gates inside Actions; avoids the previous review's unapproved A–D cycling; derives list visibility from the actual full manifest rather than all stored keys; protects serialized props rather than just HTML; preserves required live advanced history; supplies an evidence-resolution/activation path; and keeps booking/report claims bounded. The review correction ledger is in `design.md`.

## Established before-fix evidence

Earlier exploration ran, from `system/`:

```bash
docker compose -f compose.yaml exec -T app php artisan test --compact tests/Feature/Setup/SpaceKindAndIntakeRequirementsTest.php tests/Feature/Examination/ExamMonitoringTest.php
```

Observed result: **1 failed, 13 passed, 153 assertions**. The seating-policy HTTP test received 500 because Laravel attempted to resolve nonexistent `App\Http\Controllers\Setup\RecordAuditEvent`. The inspected RoomController lacks the necessary Action import. This is established before-fix evidence; the final planning pass did not re-run the failing command. The 500 has not been fixed by documentation.

Planning proof: `openspec validate exam-seating-mode-and-booklet-distribution-policy --strict` passed. Artifact readiness/status and structural acceptance coverage checks are planning evidence only, not an app build or runtime pass.

## Developer starting state and credentials (verified 2026-10-06)

Additive named demo seeder:

```bash
docker compose -f compose.yaml exec -T app php artisan db:seed --class='Database\Seeders\ExamSeatingModeDemoSeeder' --force --no-interaction
```

Seeder output and expected starting state:
- Institution settings preserved default-off: `enable_seating_arrangements = false`, `enable_multi_set_booklets = false`, `exam_feature_policy_version = 1`.
- Draft session: `EX-SIMPLE-DEMO-01` in Lecture Hall 101 (`RM-101`), Simple Capacity, A-only Booklet, accepted applicant assigned (`DEMO-ACPT`).
- Published session: `EX-SIMPLE-PUB-01` in Lecture Hall 101 (`RM-101`), Simple Capacity, frozen snapshot with 40 logical Set-A slots, accepted applicant assigned (`DEMO-PUB9`).
- Advanced historical fixtures preserved without modification (`EX-NOTICE-PERMIT`, existing arrangements).

Verified demo logins:
- Guidance Counselor (Test Administrator): `guidance.counselor@nexiam.test`, password `password`.
- Guidance Clerk (proctor-eligible): `guidance.clerk@nexiam.test`, password `password`.
- Registrar Clerk: `registrar.clerk@nexiam.test`, password `password`.
- Draft applicant: access key `DEMO-ACPT`, birthdate `2003-09-25`.
- Published applicant: access key `DEMO-PUB9`, birthdate `2003-09-25`.

Verified feature URLs:
- Staff Login: `/login`
- Exam Sessions index: `/exams/sessions`
- Create Exam Session: `/exams/sessions/create` (ordinary headcount capacity, no preview, no arrangement picker)
- Draft Session: `/exams/sessions/{id}` (shows simple capacity draft, assigned applicant, Publish action)
- Published Session: `/exams/sessions/{id}` (shows Simple capacity snapshot badge, frozen snapshot, Go to monitoring)
- Exam Monitoring: `/exams/sessions/{id}/monitoring` (clean Set-free roster: Reference, Name, Status, Actions; no physical seat columns or grid; distribution button cleanly omitted for simple A-only sessions)
- Rooms Setup: `/setup/rooms` (Allow assigned seating toggle card with versioned save and future-use explanation)
- Booklets Setup: `/setup/exam-materials/booklets` (Allow alternate Booklet Sets toggle card with versioned save)
## Feature routes and API contracts

Existing relative routes: staff `/login`, `/setup/rooms`, `/setup/exam-materials/booklets`, `/exams/sessions`, `/exams/sessions/create`, `/exams/sessions/{session}`, `/exams/sessions/{session}/monitoring`; applicant `/applicant/schedule` and consultation scheduling via its existing named route. Resolve actual route names through `php artisan route:list` before browser use; do not invent an absolute host.

Planned new/changed contracts:
- Existing POST `/setup/rooms/seating-policy`: boolean + shared policy `expected_version`.
- New POST `/setup/exam-materials/booklets/set-policy`: alternate boolean + shared policy `expected_version`, before parameterized Booklet routes.
- New GET `/exams/sessions/{session}/monitoring/distribution`: explicit selected snapshot/revision, fresh scope/duty, no-store list only for real required multi-Set use.
- Bounded snapshot interpretation Request/Action/management detail panel: only unknown metadata with snapshot/revision/provenance/reason; no material edit.
- Read-only `exams:seating-mode-report` and evidence-only idempotent `exams:backfill-seating-mode`: implementation targets, not available commands claimed here.

## Release/activation gates

Resolve provenance for current operational sessions before swapping their physical/simple interpretation. If evidence is unreachable, report exact unresolved IDs/reasons and block that activation; continue all reachable schema/action/test work without a guessed mode. Historical unknown snapshots remain explicit, and valid submission pins can still support scoring.

## Read-only implementation baseline (2026-10-06)

Boost read-only PostgreSQL inspection found the incumbent `SYN-INST-001` values `enable_seating_arrangements=true` and `enable_multi_set_booklets=true`; these must be preserved by the forward migration. The installed Booklet model and draft Action already default newly created versions to A-only, but the deployed database column default is still true; migration 2026-10-01 must remain unchanged.

The database contains eight material snapshot revisions; seven belong to completed sessions and one current snapshot belongs to published `EX-NOTICE-PERMIT` (session 21). Its audit record records two assignments and snapshot 8. Current source `NoticeBridgePermitDemoSeeder` explicitly chooses the active 5×6 checkerboard Main examination layout for its dedicated RM-NOTICE-PERMIT room and its two assignments carry `synthetic_fixture=notice-bridge-permit-demo`; that is verified source evidence for the assigned-seating demonstration and may drive an evidence-bound mode classification. Its frozen manifest has 30 slots and two Sets. This is synthetic local/testing data, not institution-ready exam proof.

Published `EX-NOTICE-BRIDGE-24H` (session 20) has zero assignments and zero material snapshots; its seed label says “Synthetic notice fixture; not publication proof.” Preserve it as an unresolved/non-operational synthetic fixture rather than inventing a published material interpretation. The remaining seven completed snapshots have no new seating-mode metadata; classify only when the read-only report finds exact evidence. Existing audit inventory contains no seating-policy setting event in this database, so the incumbent true value alone is not historical mode evidence.

The SQLite-focused Pest command currently fails before reaching project tests on an existing migration in the concurrent `versioned-test-instruments-and-scoring` worktree: SQLite rejects its raw `ALTER TABLE test_instrument_versions ADD CONSTRAINT ... CHECK` at `2026_10_05_230503_create_test_instrument_profile_tables.php:140`. Do not modify that unrelated migration under this change. Use the isolated Compose PostgreSQL test database `nexiam_exam_policy_test` for focused verification, never the shared `nexiam` database for `RefreshDatabase`.

Coordinate shared files with `versioned-test-instruments-and-scoring`. No new dependencies, provider calls, AI key tools, online consultation changes, new retake policy or new distribution-print subsystem. Passing OpenSpec validation never certifies live readiness. Finish Compose state paths and actual browser surfaces before marking task acceptance/shipment evidence.

## Session creation duplicate-code recovery — 2026-10-15

Founder screenshot showed `Batch-01` colliding with the existing `(academic_cycle_id, code)` unique constraint and exposing PostgreSQL SQL in an error toast. `CreateExamSession` now checks that pair after acquiring its existing institution lock and raises a `code` ValidationException before insertion/audit. No workspace/status filter: cancelled and practice records still reserve their codes, matching the database. Existing controller validation handling supplies inline error and toast; manual codes, existing data and schema remain unchanged. No frontend build is required for this PHP-only repair.

Verification:
- New regressions initially **2 failed**, demonstrating raw SQL and the wrong exception type.
- Final Compose `php artisan test --compact tests/Feature/Examination/ExamSessionPagesTest.php --filter='session code'`: **2 passed / 13 assertions**, including unchanged existing record/count, corrected-code creation, direct Action rejection and cross-year reuse.
- Full page-file attempt before correcting two new test-fixture mistakes: **4 failed / 3 passed**. The two new-test fixture issues were corrected and both new tests rerun successfully. Two other tests failed in `OmrTemplateGeometryProjector` with `physical sheet identity must be complete and belong to the selected sheet version`; no broader page-suite pass claimed.
- Scoped Pint passed; strict OpenSpec validation passed.
- Actual Compose/PostgreSQL mobile Chromium at **390×844**, isolated Guidance login, submitted existing `Batch-01` on the Create form. Observed short validation toast plus inline Session code error, preserved editable value, no SQLSTATE and no horizontal overflow. Screenshot `/tmp/nexiam-session-code-repair.png` inspected. Isolated browser context closed.

Demo entry remains `guidance.counselor@nexiam.test` / `password`; open `/exams/sessions/create`. Select the active academic year and a room, enter an existing code, and submit: expect “This session code is already used in the selected academic year. Enter a different code.” Correct to an unused code to create normally (creation/correction exercised only in isolated tests). Existing `Batch-01` in year 1 supplied the live rejection fixture. No shared records created, reset or reseeded; existing seed/recreation instructions above remain unchanged.

## Editable exam and Release Day code suggestions — 2026-10-19

- **Scope/authority:** founder-requested EXMODE-S09 amendment, owned here for both existing creation surfaces. Shared `App\Scheduling\Queries\SessionCodeSuggestions` streams only prefix-matching code/cycle pairs for the offered years. It advances beyond the largest numeric suffix using decimal-string arithmetic, so gaps, leading zeroes, `99 → 100` and large suffixes cannot cause integer overflow. No status/practice exclusions, name reservation, new endpoint, migration or save-time automatic renaming.
- **Forms:** exam and Release Day Create consume `session_code_suggestions`; untouched suggestions follow year selection. Input events preserve custom names and deliberate clears. Existing `useForm` validation recovery and duplicate checks remain; no Create/Edit layout, authz, assignment or scoring change.
- **Verification:** Compose isolated SQLite focused backend command below passed **6 tests / 53 assertions**, including query behavior, both Create responses and existing duplicate/corrected-code contracts. After strengthening the maximum-suffix fixture to make the practice record decisive, the complete new query file reran **2 passed / 5 assertions**. Rendered Vitest interaction suite passed **6 tests**, exercising both pages' untouched-year selection and custom/clear preservation. Scoped dirty Pint passed; explicit Pint also formatted the two new PHP files (untracked files are not covered by dirty selection). Vite production build passed **1m 5s**; strict OpenSpec validation passed.
- **Observed/corrected during verification:** initial backend run had **2 failed / 4 passed**: a new fixture incorrectly assumed Institution has a factory; corrected to the existing query-create convention and a real FK-backed practice fixture. The existing index regression also exposed a missing `SchedulingWaitlistQuery` import in the touched exam controller; restored the exact existing dependency, without changing waitlist behavior. The same six-test command passed afterward, not a narrowed replacement.
- **Commit review correction:** restored the Release Day controller's existing `SchedulingWaitlistQuery` import, which the suggestion import had inadvertently replaced. Scoped Pint passed; the existing dedicated waitlist/index regression passed **1 test / 41 assertions**. Only this thread's naming, dependency repair and handoff hunks are selected for commit; unrelated workspace work remains unstaged.
- **Actual compiled public smoke:** ordinary Guidance authentication, then `/exams/sessions/create` rendered **`Batch-06`** rather than the observed old fixed `Batch-01`; `/consultation/sessions/create` rendered **`Release-01`**. Both matched server props. On each page, deselect/reselect year changed an untouched suggestion correctly and preserved both typed custom text and a deliberate clear. Desktop **1440px** and mobile **390px** measured zero horizontal overflow; code-field screenshots inspected, browser errors empty at final inspection. This was form interaction only: no shared session creation or POST validation attempt.
- **Build delivery:** `npm run build -- --outDir storage/app/nexiam-public-build --emptyOutDir false`, followed by additive `cp -a storage/app/nexiam-public-build/. public/build/`. Public browser loaded `app-CXNaulUv.js`. Existing hashed assets retained; no hot marker or service reset.
- **Diagnostics/limits:** scoped ESLint is not clean: existing exam Date/unkeyed-each errors and eight existing form-style warnings remain; ESLint also cannot parse the TypeScript annotations in the new frontend test under its current test-parser configuration. Vitest compiles and passes that test. Build emits initialization/accessibility/chunk warnings; no full-suite/typecheck claim. No live session submission or multi-year live fixture was created; two-year behavior is covered by rendered isolated tests.
- **Other instances:** Release Day's empty initial code was the directly analogous creation field and is now covered. Booklet Create's `BKLT-2026-01` is a placeholder only, not a submitted default; left unchanged. No other directly analogous prefilled numbered creation default was found under `resources/js/Pages`. Existing records, arbitrary custom names and all Edit forms remain unchanged.
- **Developer access/recreation:** existing staff `guidance.counselor@nexiam.test` / `password`; URLs above. No applicant login needed for these staff-only fields; existing applicant credentials unchanged. No seed/reset/migration command is needed or authorized. Suggestions always reflect the retained runtime data, so the observed numbers are not permanently pinned.

Focused backend command from `system/`:

```bash
docker compose exec -T app php artisan test --compact tests/Feature/Examination/SessionCodeSuggestionsTest.php tests/Feature/Examination/ExamSessionPagesTest.php tests/Feature/Consultation/ConsultationSessionFlowTest.php --filter='session code suggestions|exam sessions index uses management|Release Day create page|session code'
npm run test -- tests/frontend/session-code-suggestions.test.ts
```

No commit was made, per founder request.
