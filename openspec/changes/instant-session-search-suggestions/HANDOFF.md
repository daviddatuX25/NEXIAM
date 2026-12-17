# Manual-Selection Search Recovery — Handoff

**Status: IN PROGRESS — prior missing-table/build blockers removed by the 2026-10-08 runtime recovery; partial real-UI search acceptance verified, not whole-feature completion.** Public mobile Celia → draft roster focus and failed-year explicit retry now work. Current scheduling frontend file passes 14 tests and the non-clearing compiled build passes. Tasks 2.3/2.8/4.6–4.8 remain open for their complete acceptance matrix. The linked session is paused, not abandoned; resume from the continuity checkpoint below.

## Runtime, access, and starting data

- **Runtime:** greenfield Compose app in `system/compose.yaml`, service `app`; start the existing local stack from `system/` with `docker compose up -d` if it is stopped.
- **Compose origin:** <http://localhost:18000>
- **Staff login:** <http://localhost:18000/login> — `guidance.counselor@nexiam.test` / `password`. This synthetic local account is listed in `system/app/Foundation/DemoPersonaCatalog.php` and provisioned by `system/database/seeders/StaffIdentitySeeder.php`; this login was observed in the current environment.
- **Starting database state:** existing Compose database; no reset or seeder was run for this handoff. Preserve it.
- Clean-database recreation is unverified; no reset/migration command is prescribed.

## Actual entry points and code paths

- Scheduling hub: <http://localhost:18000/exams/sessions> — `system/resources/js/Pages/Examination/Index.svelte`.
- Monitoring hub: <http://localhost:18000/exams/monitoring> — `system/resources/js/Pages/Examination/MonitoringIndex.svelte`.
- Protected suggestion read: `GET /exams/search-suggestions` — `system/routes/web.php`, `system/app/Examination/Queries/SessionSearchSuggestionQuery.php`.
- Shared interaction: `system/resources/js/Components/kit/SearchSuggestionDropdown.svelte`.
- Monitoring examinee destination: `/exams/sessions/{session}/monitoring?focus_assignment_id={assignment}`; server-authored and server-authorized.

Typing edits only the draft and requests suggestions; it does not apply a table filter. Examinee selection navigates to its authorized destination. Session/free-text selection explicitly filters the current hub. The explicit X clears only search; Reset retains the page's clear-all meaning.

## Current source realignment and boundaries

The scheduling hub previously sent `domain_context=monitoring`, whose permitted parent statuses exclude draft sessions. Celia's active assignment belongs to draft session `EX-NOTICE-PERMIT`, so that context correctly excluded her but was wrong for scheduling. The source now uses an independently scoped `scheduling` context. A same-origin authenticated browser request to `GET /exams/search-suggestions?q=cel&academic_cycle_id=1&domain_context=scheduling` returned **200**, **Celia NoticePermit**, `APP-NOTICE-PERMIT-A`, and `/exams/sessions/21?focus_assignment_id=3626`. This proves the endpoint, not the rebuilt dropdown or detail surface.

A shared Test Kit provenance fixture was repaired: `system/tests/Support/ExamSessionKitFixture.php` now accepts an optional existing `ExamSession`, allowing publication page tests to attach a coherent synthetic kit to the exact session under test instead of creating a competing session. In `ExamSessionPagesTest.php`, the reassignment/journey and simple-capacity publication cases now use that helper and assert the frozen kit version, manifest, and acceptance receipt. Canonical OMR fixture restoration was also repaired to derive institution ownership with `MaterialOwnerAccess::institutionId(owner, GUIDANCE_SCORING_OMR)`, persist explicit `institution_id`, `owner_user_id`, and `is_synthetic=true`; its standalone test creates an active OMR-authorized Guidance owner directly and avoids recursive `seedE2Foundation()`. These are fixture-producer repairs, not acceptance evidence.

The search-isolated backend suite now passes **9 tests / 98 assertions**. Do not treat the earlier backend 6/43 result as evidence for current source; it is superseded by these corrections. The authenticated scheduling page remains blocked by the missing `test_kit_versions` table required by concurrent `ExamSessionPublishPreflight`; this is not evidence of a search-query failure.

Canonical fixture review (`agent://ReviewCanonicalFixtureMismatch`) concluded that the archived `canonical-html` artifact predates the current policy contract: its persisted artifact representations lack `compiled_pages`, `registration_mode`, and `qr_mode`. The fixture must be regenerated through the current producer with genuine digital verification and matching artifacts. Do not weaken the fail-closed guard or patch arbitrary hashes. This prevents current shared restore-material acceptance. Related implementation and acceptance flags remain unfinished; no gates were run for this note, and no commit or deployment was made.

Scheduling now uses `domainContext="scheduling"` with server-confirmed selected-cycle scope, status narrowing, and pending-cycle response fencing. `Assessment/Grading.svelte` mounts the dropdown and commits server-owned filters; its focused frontend suite passed **6 tests**. Full acceptance remains open because the shared runtime and material fixture are blocked.

## Prior verification record and blockers (superseded for current runtime availability)

Latest observed results:

- Search-isolated backend suite: **9 passed / 98 assertions**.
- Grading frontend suite: **6 passed**.
- Scheduling frontend suite: **12 passed**, including pending/failed cycle changes and late old-cycle suggestion fencing.
- Final focused frontend run: **6 files / 51 tests passed**, one Vitest worker. Strict OpenSpec validation passed after adding the scheduling-vs-monitoring scenario. Existing compiler/style warnings remain.
- Latest authenticated `/exams/sessions` request: **HTTP 500**, because PostgreSQL lacks `test_kit_versions`, used by concurrent `ExamSessionPublishPreflight`.
- Production build: **300-second timeout**.
- Same-origin authenticated browser HTTP endpoint smoke: `GET /exams/search-suggestions?q=cel&academic_cycle_id=1&domain_context=scheduling` returned **200** with Celia NoticePermit, `APP-NOTICE-PERMIT-A`, and the draft destination `/exams/sessions/21?focus_assignment_id=3626`. This is not dropdown/new-assets surface acceptance.
- No new asset smoke, deployment, or commit was performed.

The preceding missing-table and build-timeout observations are historical after the recovery below. Remaining Test Kit schema/material-fixture acceptance and wider search parity stay open; do not infer complete publication/scoring readiness from page-opening or this one examinee path. No reset, seeder, institutional activation or whole-project green gate is claimed.

## 2026-10-08 cross-session recovery and preserved next work

- Session `01a11704-ad9f-7743-a317-6aba19a5c003` (**Find Draft Sessions in Search**) was correlated through its archive recap/prompts with this exact Celia/draft lookup and Test Kit runtime blocker. Continue one repair thread; pause that session's execution, not the plans.
- [Durable continuity checkpoint](../../../docs/planning/search-and-runtime-recovery-continuity.md) captures founder intent, owning plans, runtime repairs, exact test limitations and future sequence. It is the resume entry, not a replacement architecture.
- Reproduced and fixed the uncommitted failed-cycle guard suppressing ordinary Enter/fallback retries while preserving stale-suggestion fencing. Corrected the default academic-year label without changing selected/default cycle request semantics. Two added regressions failed before repair; `npx vitest run tests/frontend/session-search-page.test.ts` passed **14/14** afterward.
- `npm run build -- --emptyOutDir=false` passed after final repair, retaining earlier hashed assets; compiler/accessibility/chunk-size warnings remain. Actual compiled failure-injection smoke changed **one aborted year request / zero Enter retries** before repair to **one aborted request / one accepted Enter retry** afterward.
- Public 390px Guidance login: `cel` displayed Celia NoticePermit; selecting her opened `/exams/sessions/21?focus_assignment_id=3626` and revealed the target roster row with its focus ring. No captured page errors on that final flow. This is the real dropdown/destination evidence absent from the older session, not all-role/all-context acceptance.
