# Audit ledger integrity and coverage — reconciled containment handoff

## Manila audit timestamps — committed and live (2026-10-23)

- Founder approved the bounded plan and then explicitly authorized granular commits and live publication, followed by the other separately owned bug repairs without routine approval stops.
- `AuditLogProjection` now formats human timestamps using a copy in `Asia/Manila`; offset-bearing machine timestamps and stored evidence remain unchanged. Manila calendar-day inputs become UTC lower bounds and exclusive next-midnight upper bounds, shared by list/CSV. No ledger writer/schema/hash/authz change.
- `StaffPresenceProjection` now emits explicit UTC-offset timestamps instead of raw timezone-less database strings. Review caught this additional boundary; its regression failed on the raw string before correction and passed afterward. Nullable login/end timestamps remain null.
- Staff presence and applicant history use the narrowly named shared `formatManilaDateTime`; existing generic date helpers retain their defaults. Both audit pages explain Manila/UTC+08:00 without changing layout.
- Tests: isolated Compose SQLite `AuditLogExplorerTest.php` **17passed/191assertions**; `StaffPresenceTelemetryTest.php` **7passed/84assertions**; date utilities plus audit component frontend **12passed/2files** under `TZ=America/Los_Angeles`. First calendar-day regression failed with2rather than3events. Its final preservation assertion uses unordered associative equality because fresh database column order differs. Scoped Pint and strict OpenSpec passed; detector returned`[]`.
- Actual public normal existing Guidance login reached `/staff/logs`; current bound PHP source returned `2026-10-23T03:58:52+00:00` with human `Oct23,202611:58AM`. No staff credentials/factors/grants or applicant workflows changed.
- Compiled private browser proof used the actual Vite entry/components with in-memory synthetic audit/presence timestamps and an authorized page contract, not a new route or fake backend authority. Los Angeles device timezone rendered Oct23T16:30Z as Oct24,12:30AM in staff table/cards/named inspector/presence and applicant history. Desktop1440/mobile390 screenshots inspected; mobile width390/scrollWidth390. An initial malformed presence fixture lacked`user.name`; corrected fixture then rendered. Applicant history has rows/cards, not an inspector; no new inspector was added.
- Reused isolated applicant18240 ordinary login, key`GDES-8N7P`, birthdate`2004-05-15`; existing synthetic starting state remains unchanged except ordinary authentication/access events. Recreation and guarded seed commands remain in `applicant-home-detail-and-guided-page-exploration/HANDOFF.md`; no seed/reset is needed for this repair. Paths:`/staff/logs`, `/staff/logs/export`, `/applicant/access-history`.
- Source commits:`a48e1377` backend/boundary regressions; `d1df2f24` frontend/formatter regression; `4c808352` scoped presence-test formatting. No Git push. Public frontend activation/evidence is recorded separately below when exercised; full ledger-remediation/custody assurance remains open.
- Public frontend release: manifest`fa27b4eb7dd3bf4b1ef8cebee93e5e582f08b30f61b489f3f8b02cfa868e7970`, entry`assets/app-DuArTmvc-auditManila20261023.js`. Preserved incumbent module behavior/CSS/binaries; added523 coherently versioned JavaScript files to both asset destinations, retaining old files and baseline-guarded atomic manifests. Release/evidence/previous manifests live in`system/storage/app/private/audit-manila-release-20261023/`. Rollback only while live manifest still matches this release: atomically restore the saved per-destination manifest, retaining additive assets.
- The initial private transplant had mixed old/new Svelte roots and failed with`effect_orphan`; it was never published. Corrected single-runtime closure passed the actual compiled staff/presence/applicant smoke with no page exceptions before activation.
- Actual public acceptance after ordinary Guidance reauthentication: `04:16:08+00:00` displayed`12:16PM`, presence emitted explicit UTC offsets, the new entry/Manila notice rendered, and Los Angeles-timezone mobile390 had scrollWidth390 and no page exceptions. The earlier session expired normally during inactivity; no timeout policy or credentials changed. No public applicant authentication is claimed. No migration/seed/reset, historical timestamp correction or queue restart occurred.

## Applicant category filter validation correction — 2026-10-23

- Founder reported **“The search field must be a string”** when choosing Application, Examination or another category with no search text. Existing `AccessHistory.svelte::navigate` includes `search=`; Laravel's empty-string middleware normalizes it to `null`, but `ApplicantAuditLogController` previously allowed only strings.
- Retained the existing layout, query, own-attempt scope and safe event projection. Added `nullable` to the optional search validation; the existing normalization returns `filters.search = ''`. Arrays and searches longer than120characters remain invalid. This is the bounded query-state correction under task2.3, not a ledger or authorization change.
- Regression coverage in `ApplicantAccessHistoryTest.php` exercises all six categories with empty and whitespace-only search through the real HTTP middleware/controller/query, plus array and overlength rejection.
- Verification: disposable Compose SQLite `:memory:` run of `ApplicantAccessHistoryTest.php` and `ApplicantAuditContainmentTest.php`: **23 passed /367 assertions**,181.90s. Explicit invalid PostgreSQL fallback and absent config-cache path preserved the existing isolation guards. Scoped Pint passed; strict owning OpenSpec validation passed. No whole-suite claim.
- Actual private Chromium login using the existing **Application** synthetic case at loopback18240, then all six category buttons: **HTTP200**, correct selected category, empty normalized search and no search error. Security/All retained the two own login events; the other four categories rendered filtered empty state. No captured browser exceptions. No public applicant login or public data mutation was performed.
- Reuse the existing isolated applicant-guidance runtime and credentials documented in `applicant-home-detail-and-guided-page-exploration/HANDOFF.md` (Application key `GDES-8N7P`, birthdate `2004-05-15`). No new seed/reset/schema/build is required; do not reseed shared/public databases. Feature path remains `/applicant/access-history`.
- Public app source is bind-mounted from `system/`; no frontend asset publication or runtime restart was performed. Public authenticated acceptance is not claimed.

## Status and authority

**2026-10-19: dependency-ready reader containment implemented and isolated-verified; full ledger remediation remains open.** Founder requested rechecking newer commits/OpenSpecs and then implementation without collision with independent OMR and feature-mapping work. This change owns audit remediation, not the other owners' domain behavior.

The plan now follows confirmed admission clearance as the terminal normal action (`08213721`), current academic referral/review/messages (`d546fcc9`), validated staff account-switch generation, the institution-only applicant-free seed baseline and the shared-database isolation incident. No retired stamp/sheet workflow is revived. Existing historical receipts remain history.

## Implemented scope

- `system/app/Staff/Queries/AuditLogProjection.php`: one fresh GF-21/institution/private-note reader boundary shared by rows/options/counts/export; no null institution as global. Conservative operational-field allowlist with recursive masking before summaries/CSV and safe differences; hidden narratives/contact aliases cannot escape through raw JSON or search. Scalar approved-root search only; scoped visible staff identity search; explicit literal SQL-wildcard escaping and case-insensitive system matching. Query/date/sort/page validation. Actor batches are institution-scoped and reused by CSV; applicants are not staff and private actor email is not projected/searchable. Current staff labels explicitly say current profile, not historical office.
- `system/app/Staff/Support/AuditLogEventCatalog.php`: shared office visibility and domain classification; restores actual `admission.`/`grading.` keys and consistent fallback-System filtering. Preserves the pre-existing dirty `setup.application_suggestions_saved` Registrar exception.
- `system/app/Http/Controllers/Staff/AuditLogController.php`: CSV uses the same safe payload/actor projection before summary/encoding; formula protection stays at CSV encoding. Existing export capability remains unchanged.
- `system/app/Applicant/Queries/ApplicantAuditLogQuery.php`: Program Head filter/search/display maps to persisted `program`; owned direct-assessment cohort targets match integer/string IDs without returning peer payloads or private staff messages.
- `system/resources/js/Pages/Staff/Logs/Index.svelte`: selection and inspector clear on changed result membership/filter/page/snapshot, but equivalent results preserve state. Selected download uses applied result filters rather than an unsubmitted draft. Legacy hash values are explicitly unverified. The retained inspector portals to body so mobile shell chrome cannot obscure it.
- Tests: new `AuditContainmentTest.php`, `ApplicantAuditContainmentTest.php`, frontend `audit-log-explorer.test.ts`; existing explorer tests now use explicit institution-scoped synthetic events. Scoped and unscoped private-note fixtures distinguish privacy exclusion from legacy-scope quarantine without rewriting original event rows.

No recorder signature/model/schema/migration, OMR/Assessment/Examination producer, shared route, seed path, GLOSSARY or feature-map document was edited. No git branch switch/reset/stash/commit, shared database reset/reseed/restore, runtime restart or public asset publication was performed.

## Exercised verification

| Check | Observed evidence |
|---|---|
| Focused backend | **38 passed / 527 assertions**, four Staff/Applicant audit files, direct Pest in disposable Compose processes with SQLite `:memory:`; final run **274.43s** |
| Frontend behavior | **6 passed**, including equal-length result replacement, filter/snapshot/page reset, equivalent-result preservation, draft-vs-applied export and unverified status; final post-portal run **39.56s** |
| PHP formatting | Scoped Pint `--format agent` on the seven owned PHP files; fixed only owned files, not the dirty workspace |
| Production compilation | Isolated Vite output outside public assets; final corrected build **1m 23s** |
| Browser | Real compiled app/Staff audit component on an isolated synthetic Inertia fixture at **1440px and 390px**. Selected link retained applied query despite draft edits; inspection/hash status worked. Final screenshots/hit-testing showed unobscured modal heading, no horizontal page overflow and no captured page errors. This is not an authenticated public or applicant-browser acceptance claim. |
| Mechanical UI check | Scoped Impeccable detector returned `[]` before the final portal-only correction |
| OpenSpec | Strict validation passed during reconciliation; final handoff validation recorded by the execution transcript |

Failed-before evidence was observed for contact-email leakage, unresolved-institution inclusion, hidden-field search and office/category omissions. Review caught applied-vs-draft export binding and system-token matching; both were corrected. The first browser pass exposed mobile inspector stacking under the shell header; a local incumbent-pattern body portal fixed it and the final desktop/mobile pass confirmed the correction.

Harness corrections were not disguised as feature fixes: the Inertia test callback receives a Collection, initial frontend fixture lacked required presence props, and Inertia 3 bootstrap requires its application/json page script rather than an old div attribute. Existing Svelte warnings about initial presence references/noninteractive section roles and existing large-bundle warnings remain; no full-workspace lint/typecheck or whole-suite success is claimed.

Scoped ESLint on the new TypeScript component test could not parse its type annotations (`Unexpected token :`). `system/eslint.config.js` applies the TypeScript parser only inside Svelte parser options, not to standalone `.ts` tests. No shared lint configuration or suppression was changed; Vitest compiled/executed the test successfully. This check is not reported as passed.

## Reproduce backend and frontend checks

From repository root, with the existing Compose image available:

```sh
docker compose -f system/compose.yaml run --rm --no-deps -T \
  -e APP_CONFIG_CACHE=/tmp/nexiam-audit-uncached.php \
  -e APP_ENV=testing -e DB_CONNECTION=sqlite -e DB_DATABASE=:memory: \
  -e DB_URL= -e DB_HOST=invalid.audit.test \
  -e DB_USERNAME=audit_no_pg_access -e DB_PASSWORD=invalid \
  -e NEXIAM_TEST_PIN_SQLITE=1 --entrypoint php app \
  vendor/bin/pest \
  tests/Feature/Staff/AuditContainmentTest.php \
  tests/Feature/Staff/AuditLogExplorerTest.php \
  tests/Feature/Applicant/ApplicantAuditContainmentTest.php \
  tests/Feature/Applicant/ApplicantAccessHistoryTest.php --compact

npm --prefix system run test -- tests/frontend/audit-log-explorer.test.ts
openspec validate audit-ledger-integrity-and-coverage --strict
```

The explicit invalid PostgreSQL fallback and absent config-cache path are intentional. Do not replace this with `php artisan test` against the shared app environment. PostgreSQL concurrency/privilege/load proof needs a separately provisioned disposable runtime/database; SQLite success does not prove those properties.

Browser proof used a temporary local static harness loading the actual production entry/chunks with synthetic safe props, not a new application route. It had no backend credentials or protected data. Temporary fixture/server assets are removed after verification; no demo bypass endpoint is retained.

## Runtime and developer data

The shared `nexiam` database remains incident state and was not queried or repaired for this cut. No applicant/staff accounts or pipeline records were added to a shared/default baseline, and no login credential is newly verified. Existing login tables from older changes are historical reference only. Tests use their isolated synthetic fixtures; the institution-only default remains applicant/pipeline-free and factor-unenrolled staff onboarding is unchanged.

Retained feature paths are `/staff/logs`, `/staff/logs/export` and `/applicant/access-history`; no new public feature URL or production deployment is claimed. This backend policy intentionally excludes unknown-institution legacy events rather than infer their owner from the viewer/current actor. An explorer can therefore show less history until reviewed legacy associations exist; this is a visible-functionality limitation of fail-closed containment, not deletion or proof that no events were recorded.

## Remaining gates — not complete

- Task 1.2 remains a caller-by-caller contract/transaction/lock-order certification task. Source inventories found broad adoption, but approximate static keys/file counts are not proof of coverage. Use the other feature-mapping work as input without editing its artifacts here.
- Tasks 2.1b/2.5b retain historical scope/actor provenance and approved global/program visibility; do not backfill from present role membership or rewrite stored hashes.
- Task 2.7b and the ledger/verifier stages retain real verified/pending/degraded range states. The current recorder still has the previously demonstrated UUID predecessor/chain limitations; the copy change does not repair cryptography.
- Recorder API/canonical envelope/head/privilege cutover requires complete caller/owner handoffs, including the independently edited OMR producers. No compatibility shim or partial writer migration was introduced to bypass that dependency.
- Tasks 4–6 retain required access/denial/security producer closure, frozen queued export membership/replay/delivery, independent checkpoints/key custody, load/index/retention/backup/WAL qualification. Existing CSV live-query iteration is not certified snapshot-safe by this cut.
- External checkpoint/key/alert custody and actual shared activation remain unapproved/unprovisioned; institutional lifecycle approval remains mandatory before real archival/destruction. No SEC-G5, tamper-proof, production readiness or legal certification claim follows from this handoff.

Read `proposal.md`, `design.md`, `TRACEABILITY.md`, the four specs and `tasks.md` for the complete retained plan. Continue from the earliest dependency-ready unchecked task after actual owner/custody gates clear; do not call the whole plan implemented or archive it.
