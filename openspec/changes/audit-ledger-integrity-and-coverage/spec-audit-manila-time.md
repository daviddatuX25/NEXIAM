---
title: 'Display and filter audit times in Asia/Manila'
type: bugfix
created: '2026-10-23'
status: done
review_loop_iteration: 0
baseline_commit: 2c5dd1d0cbd0d78c0c88b322c8cbe7418d87f555
context:
  - docs/project-context.md
  - openspec/changes/audit-ledger-integrity-and-coverage/design.md
  - openspec/changes/audit-ledger-integrity-and-coverage/HANDOFF.md
---

<frozen-after-approval reason="human-owned intent — do not modify unless human renegotiates">

## Intent

**Problem:** The founder reports discrepancies in audit dates and requires Philippine time (UTC+08:00). The staff reader formats Carbon timestamps without selecting Manila; applicant history and staff presence use the browser timezone. The staff date filter builds unconverted midnight boundaries, so a display-only correction would leave calendar-day membership inconsistent.

**Approach:** Make audit human-facing timestamps and staff audit calendar-day filters explicitly Asia/Manila. Preserve UTC storage and offset-bearing machine timestamps. Keep this repair separate from FAQ editing/polish, announcement visibility and repeat advising; none is an implementation dependency.

## Boundaries & Constraints

**Always:** Work under this existing OpenSpec owner; code only in system/. Preserve existing list/card/inspector and presence layouts, authorization, search/privacy projection, pagination and export capability. Use an isolated Compose runtime/database for behavioral proof. Display a concise Manila/UTC+08:00 explanation beside the affected audit date controls or timestamp heading. Staff audit export membership must match the same applied Manila-day filters; retain its existing ISO timestamp representation.

**Ask First:** Any historical timestamp correction, ledger/hash rewrite, application-wide timezone change, public asset activation, shared database mutation, commit or deployment. Incorrectly recorded historical instants are a separate integrity issue, not an automatic eight-hour update.

**Never:** Change the audit writer/schema, add migrations, reseed/reset shared data, infer past provenance, redesign the UI, change unrelated date utilities' defaults, or implement the other reported bugs in this context.

## I/O & Edge-Case Matrix

| Scenario | Input / State | Expected Output / Behavior | Error Handling |
|---|---|---|---|
| Date rollover | 2026-10-23T16:30:00Z | Oct 24, 2026, 12:30 AM Manila | No persisted mutation |
| Browser elsewhere | Same instant, browser UTC or America/Los_Angeles | Same Manila wall time | Browser timezone has no authority |
| Offset equivalence | Same instant expressed with Z or +08:00 | Same human timestamp | No double conversion |
| Manila-day filter | date_from=date_to=2026-10-24 | Include UTC instants from Oct 23 16:00 inclusive to Oct 24 16:00 exclusive | Keep existing validation |
| Last fractional second | Just before exclusive upper bound | Included | Do not truncate at 23:59:59 |
| Absent/invalid UI value | null or malformed input | Existing em-dash unavailable presentation | No rendering exception |
| Denied/foreign event | Existing unauthorized actor/scope | Existing denial/exclusion unchanged | No new disclosure |

</frozen-after-approval>

## Code Map

- `system/app/Staff/Queries/AuditLogProjection.php`: staff authorized query, date boundaries at lines101–106, human projection at line353.
- `system/resources/js/Pages/Staff/Logs/Index.svelte`: server human timestamps in table/cards/inspector; local formatter for presence timestamps.
- `system/resources/js/Pages/Applicant/AccessHistory.svelte`: browser-local timestamp formatter, shared by rows and inspector.
- `system/resources/js/lib/date-utils.js`: existing shared formatting convention; defaults also serve unrelated pages and must remain unchanged. A narrowly named Manila-instant formatter can live here after references review.
- `system/app/Http/Controllers/Staff/AuditLogController.php`: consumes the shared query for exports; retain offset-bearing ISO values.
- `system/tests/Feature/Staff/AuditLogExplorerTest.php`: HTTP projection/filter/export behavior fixtures.
- `system/tests/frontend/audit-log-explorer.test.ts`: rendered staff audit component conventions; extend relevant behavior, not source-text assertions.
- `legacy_codebase/application/app/Http/Controllers/Admin/AuditLogController.php`: list/filter/export evidence. Disposition PRESERVE navigation/interaction; REWRITE explicit timezone interpretation, never copy legacy Gate authority.

## Tasks & Acceptance

**Execution:**
- [x] Reconcile this bounded reader task into owning tasks/trace under FR-035, NFR-015/016 and GF-21/GF-22; preserve existing ledger protocol gates.
- [x] Add failing HTTP regression cases to `AuditLogExplorerTest.php` for Manila human projection, day boundaries and same-filter export membership using synthetic scoped events.
- [x] Correct `AuditLogProjection.php` display conversion without mutating the Carbon/model timestamp; translate Manila date boundaries to UTC with an exclusive next-midnight upper bound.
- [x] Use one narrowly scoped Manila formatter in the two audit pages, preserving existing shared defaults; cover browser-timezone independence, invalid values and equivalent offsets in focused frontend tests.
- [x] Verify compiled staff table/cards/inspector/presence and applicant rows/cards in an isolated browser. Applicant history has no inspector; no new one introduced. Keep actual authenticated verification distinct from controlled component-fixture proof.
- [x] Record exercised results, runtime/fixture recreation and remaining limits in owning HANDOFF and master checkpoint; founder's subsequent approval authorizes granular commits/public activation.

**Acceptance Criteria:**
- Given an authorized staff or applicant reader, when opening an audit timestamp surface, then the human time is Manila regardless of the device timezone.
- Given staff-selected calendar dates, when listing or exporting events, then both return the same authorized Manila-day membership, including the final fractional second.
- Given existing immutable audit evidence, when reading/filtering/exporting, then its stored instant, payload and hashes remain unchanged.

## Spec Change Log

- Founder approved execution, granular commits and live deployment on 2026-10-23, superseding the earlier publication/commit hold. Other domain repairs have separate owners and verification; no further routine approval checkpoints requested.

## Design Notes

Observed source evidence identifies reader inconsistencies, not proof that every historical stored instant is correct. A dependency-only Compose PHP probe using the existing projection expression formatted a UTC fixture as `Oct 23, 2026 04:30 PM`; explicit Manila conversion returned `Oct 24, 2026 12:30 AM`, while the original instant remained `2026-10-23T16:30:00+00:00`. This was not an authenticated page reproduction or an HTTP regression test. Establish those before implementation claims.

Laravel13 documentation recommends UTC date storage/serialization: https://github.com/laravel/docs/blob/13.x/eloquent-mutators.md#date-casting-and-timezones . No global timezone adjustment is needed for this reader correction.

## Verification

Reuse the isolated Compose SQLite test command in owning HANDOFF, narrowing to `tests/Feature/Staff/AuditLogExplorerTest.php` and the added timestamp cases. Keep `DB_CONNECTION=sqlite`, `DB_DATABASE=:memory:`, `NEXIAM_TEST_PIN_SQLITE=1`, an absent config-cache path and invalid PostgreSQL fallback credentials. Run affected frontend files through the existing npm test command, scoped PHP formatting, and strict owning OpenSpec validation. Compile to private assets and exercise actual audit components in Chromium at desktop and390px; test a non-Manila browser timezone. Report fixture-only visual limits explicitly. No whole-suite or live acceptance claim.
