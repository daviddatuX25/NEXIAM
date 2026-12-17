# Handoff: Restore Legacy Dashboards, Reports, and Operational Monitoring

## Status: ACTIVE MIGRATION & OPERATIONAL POLISH

Core restored surfaces and operational workflows have been enhanced with the production **3D Optical Depth Card System** (translucent frosted glass, 1px top specular bevel highlight, recessed crystal wells), Inter academic typography, centralized 8px sharp geometry, and SND01 pure mathematical Web Audio synthesis.

## Credentials & Seed Logins
All seed users share the password: `password`

| Role / Office | Email | Expected Dashboard & Views |
|---|---|---|
| **Registrar Administrator** | `registrar.admin@nexiam.test` | Admissions Inflow KPIs, 6-Mo Trajectory, 11-Stage Pipeline Donut, Top Course Preferences, Registrar Reports, Audit Log Explorer |
| **Registrar Clerk** | `registrar.clerk@nexiam.test` | Admissions Inflow KPIs, Pipeline Donut, Course Preferences |
| **Guidance Counselor (TA)** | `guidance.counselor@nexiam.test` | Testing KPIs, Scheduled vs Completed Line, Attendance Donut, Guidance Reports, Live Monitoring Radar |
| **Guidance Clerk (TA Delegate)** | `guidance.clerk@nexiam.test` | Testing KPIs, Live Monitoring Radar |
| **Program Head (BSN)** | `program.head.bsn@nexiam.test` | BS Nursing Quota Fill Bar (`82 / 90`), Candidate Pool Status |

## Feature URLs
- Operations Dashboard: `http://127.0.0.1:18000/staff`
- Admissions Queue: `http://127.0.0.1:18000/admissions`
- Exam Scheduling: `http://127.0.0.1:18000/exams/sessions`
- Exam Monitoring Live-Ops: `http://127.0.0.1:18000/exams/monitoring`
- Scoring & Grading Sessions: `http://127.0.0.1:18000/grading`
- Staff Personnel Management: `http://127.0.0.1:18000/staff/personnel`
- Reports & Analytics Hub: `http://127.0.0.1:18000/reports`
- Audit Log Explorer: `http://127.0.0.1:18000/staff/logs`
- Master UI Kit Studio: `http://127.0.0.1:18000/ui-design-lab.html`
## Automated Verification Evidence
```bash
# 1. Feature test suite (12 tests, 94 assertions - all passing)
docker exec nexiam-system-app-1 php artisan test --filter="StaffDashboard|ReportsHub|ExamMonitoringTelemetry|AuditLogExplorer"

# 2. Browser E2E suite (Playwright 2 tests, desktop & mobile, screenshots generated)
npx playwright test tests/browser/restored-surfaces.spec.ts

# 3. Formatting & compilation
vendor/bin/pint --dirty --format agent
npm run build
```

## Generated Visual Proof Artifacts
- Staff Operations Dashboard: `docs/restored-staff-dashboard.png`
- Reports & Analytics Hub: `docs/restored-reports-hub.png`
- Exam Live Monitoring: `docs/restored-exam-monitoring.png`
- Audit Log Explorer: `docs/restored-audit-logs.png`

## Registrar Responsive & Terminology Remediation (2026-10-07)

### Verified Visual & Geometric Proof:
1. **Admissions Cards View Zero-Overflow ($390\text{px}$ Mobile):**
   - **Before:** Card bounding box measured `left: 42px, right: 414px, width: 372px` ($24\text{px}$ offscreen horizontal overflow).
   - **After:** Card bounding box measured `left: 13px, right: 377px, width: 365px` ($13\text{px}$ symmetric gutters, $0\text{px}$ overflow, `hasHorizontalScroll: false`).
   - **Elimination of Triple Padding:** Removed duplicate `p-4 sm:p-6` from `Admission/Index.svelte` root and added `cardsInset={false}` prop in `SwitchableListView.svelte`.
2. **Institutional Terminology & Action Hierarchy:**
   - Replaced all occurrences of "Review Dossier" with canonical **"Review Application"** (per `CapstoneGlossaryCatalog.php` `review-dossier-button-ui`).
   - Eliminated duplicate `Open` button on cards.
   - Card footer structured into a full-width primary CTA (`Review Application`, min-h 40px) plus contextual secondary actions below (`Accept Application`, `Dismiss Application`, `Reopen Application`).
   - Renamed intake choice metadata from `Program Choice:` to `First Preference:`, and bare `Cycle:` to `Academic Year & Semester:`.
   - Enabled 2-line name clamping (`line-clamp-2 break-words`) to prevent truncation of long applicant names.
3. **Operations Dashboard Mobile Layout ($/staff$):**
   - Responsive KPI grid progression updated to `grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4`.
   - Decoupled Total Inflow YoY delta from comparison context: badge displays compact `+23 YoY`, and comparison cohort `(vs SYN-NOTICE-BRIDGE)` renders as a clean subtitle.
   - Executive header wrapped gracefully with `flex flex-wrap items-center gap-2 min-w-0`.
4. **Compilation & Test Proof:**
   - `npm run build` compiled clean production bundle in 1m 01s.
   - Pest tests passed: `StaffDashboardTest` (4 tests / 46 assertions), `AdmissionListTest` (5 tests), `BulkAdmissionActionsTest` (4 tests).
   - Pint code formatting verified clean.

## Post-login Registrar freeze repair (2026-10-08)

- Browser logs from the public mobile `/staff` surface recorded `Cannot read properties of undefined (reading 'toLocaleString')` at compiled `Home-C4UprfpY.js:1:17333`. Actual Registrar Clerk login reproduced the same error locally.
- Root cause: `StaffDashboardProjection::getRegistrarData()` computed `$dismissed` but omitted `kpis.dismissed` from the response; the existing compiled dashboard requires that numeric count. Restored the field, without a frontend fallback, rebuild, service restart, migration or data reset.
- Updated `tests/Feature/Staffing/StaffDashboardTest.php` to assert the actual cycle/workspace dismissed count and supply valid staff session epochs in authenticated cases. Regression failed on the missing field before repair; the complete focused file passed **4 tests / 48 assertions** afterward. Scoped Pint completed.
- Actual compiled dashboard rendered at desktop and 390px mobile with no captured page errors. Public mobile login at `https://nexiam.dxtechph.online` using the existing Registrar Clerk credentials above rendered the Dismissed card and exercised the Admissions link. No seeded domain records were changed.
- Separate observation, not repaired by this cut: pending Test Kit migrations and an older `test_kit_versions` missing-table error belong to the incomplete `versioned-test-kit-bundle` change. They were not the reproduced `/staff` crash and were not blindly deployed.

## Current-Cycle Placement and Home Simplification — delivered (2026-10-19)

- Root cause: `StaffDashboardProjection` withholds `academic_scope` from Guidance, while the Home placement value previously depended on that program-row payload; absent scope must not render as zero.
- Contract: `course_placement: {placed:int, quota:int, percent:float}|null`. `placed` is the sum of program commitments from the active academic cycle, using `QuotaReservation` and active programs in the actor's institution. The existing quota is `ProgramQuota.slots`, default 90. This counts current non-terminal choices, effective latest enrollment stamps, and latest confirmed clearance receipts; it does not count result documents or enrollment-sheet issuance.
- Guidance receives only the scalar when authorized by `GUIDANCE_REPORTS_VIEW`, the existing report capability for institution-wide aggregate projections. Exam scheduling/scoring permissions alone do not authorize placement totals. Guidance continues to receive no `academic_scope`, applicant data, or per-program rows. Executive/Registrar totals reuse their already-authorized scope; Program Head totals remain assigned-program/department scoped unless an Executive/Registrar capability grants broader scope.
- The roadmap examination metric counts present attendance records. Its scoring-step count is completed/finalized `ExamSession` rows, now labeled “sessions completed,” not scored applicants or score rows. The release count remains `ResultDocument` rows, not verified issuance receipts.
- Integrated the complete projection only after the staged file passed isolated regressions; the initial incomplete helper wiring was reverted during the server-recovery interruption. Home now consumes `course_placement`, labels it **Reserved program places / Current program commitments**, and distinguishes unavailable scope from a permitted zero. The horizontal elapsed-time track/pin and active-day pace card are removed; the existing gauge remains. Applications, Applicants tested and Exam sessions completed are separate values, not a mixed-unit ratio.
- Final backend command used direct `vendor/bin/pest --configuration /tmp/nexiam-staff-home-phpunit.xml --compact --log-events-text=/qa/events.txt` inside a dedicated explicit-environment Docker container, never shared Artisan test. The guard `/tmp/nexiam-staff-home-bootstrap.php` verified resolved PostgreSQL `nexiam_staff_home_tests_20261019`; its schema-only synthetic baseline ran transaction rollback without migrations. **18 passed / 266 assertions**, covering dashboard and existing navigation regressions. Early harness runs reported risky tests because the temporary bootstrap left Laravel exception handlers installed; flushing that bootstrap state before PHPUnit restored a clean final run. An initial strict JSON float/int comparison was normalized numerically without changing domain behavior.

### Integrated verification and publication

- Frontend: `npm run test -- tests/frontend/staff-home-summary.test.ts tests/frontend/staff-nav-state.test.ts tests/frontend/staff-account-generation.test.ts --maxWorkers=1` — **15 passed / 3 files**. Covers nonzero aggregate without academic rows, unavailable-versus-zero, disclosure state and account generation.
- Final build: `NODE_OPTIONS=--max-old-space-size=4096 npm run build -- --outDir /tmp/nexiam-staff-home-build --emptyOutDir` — **passed, 1m24s**, retaining existing broad Svelte and large-chunk warnings. Initial overlapping verification/build attempt timed out at 240s; no assets from that attempt were published.
- Dirty Pint and final projection Pint passed. Changed-interface detector returned `[]`. Strict validation passed for this change after adding its previously missing requirement delta and for `admission-lifecycle-four-phase-seven-step-realignment`. No full-suite or whole-repository lint claim.
- Actual compiled isolated staff logins: Guidance keeps authorized Examination/Release of Results work visible; Registrar only Dashboard/Applications/Admission Clearance; Dean Dashboard/My Programs; Program Head Dashboard/BSIT; Institutional Admin Dashboard and expanded Governance. All three supporting groups otherwise begin collapsed.
- Exercised manual disclosure persistence through refresh, manual active-section collapse, same-group pathname reveal, real logout/login default reset, hidden-region links, and mobile heading-keeps-drawer-open/destination-closes-drawer behavior. A browser-only history-state fixture with three unread Messages proved the badge appears on the collapsed heading and moves to Messages without duplication when expanded; no message records were inserted.
- Inspected desktop1440px and mobile390px compiled screenshots. Public Guidance HTTPS sign-in after publication rendered **Applications21 / Applicants tested6 / Exam sessions completed11 / Reserved program places5**; the placement value matched the server aggregate `{placed:5, quota:605, percent:0.8}`, while `academic_scope` remained null. The old false zero is corrected without broadening raw data access. Public totals may change with staff work.
- Public mobile document width was390px, all four metric cells145px; desktop document width1440px. No captured JavaScript exception. Browser transport diagnostics include expected/superseded `ERR_ABORTED` requests for Xiam frames and navigation/keepalive; this is not a zero-network-errors claim.
- Copied final hashed assets additively to `system/public/build/assets` and `system/storage/app/nexiam-public-build/assets`; switched each manifest only after assets existed, preserving older assets and `/tmp/nexiam-staff-home-{local,public}-manifest-before.json` rollback copies. No production source-tree overwrite, database reset/reseed/migration, password change, grant change or service restart.

### Fixture, credentials and safe recreation

- Retained synthetic runtime: container `nexiam-staff-home-smoke-20261019`, host `staff-home.localhost:18171`, database `nexiam_staff_home_smoke_20261019`. It is a copy of the existing dedicated quota-navigation synthetic fixture, not the damaged shared `nexiam` or public database. Assets are mounted from `/tmp/nexiam-staff-home-build`; the verified complete staged projection is mounted from `/tmp/nexiam-staff-dashboard-staged.php`. Source integration now matches the tested file.
- Synthetic logins, all with password `password`: `guidance.counselor@nexiam.test`, `registrar.admin@nexiam.test`, `cas.dean@nexiam.test`, `bsit.head@nexiam.test`, `admin.lead@nexiam.test`. Each genuine login was exercised. Start at `/login` then `/staff`; supporting URLs include `/setup`, `/setup/document-templates`, `/staff/inquiries`. Initial synthetic active-cycle commitments are0, quota1074; Guidance has no academic rows. No applicant login or changed applicant state is needed for this staff-only cut.
- Public verification reused existing `guidance.counselor@nexiam.test` / `password`; no account was seeded or reset. All six managed verification tabs were closed.
- To restart the retained fixture: `docker start nexiam-staff-home-smoke-20261019`. To recreate, choose fresh owned names/ports; never reset/reseed shared databases. The original fixture was created with the following database-copy procedure; substitute a fresh target for a new copy:

```bash
# From system/; create a NEW owned DB, never overwrite an existing one.
docker compose exec -T postgres createdb -U nexiam nexiam_staff_home_smoke_fresh
docker exec nexiam-system-postgres-1 pg_dump -U nexiam -d nexiam_staff_home_smoke_20261019 --no-owner --no-acl \
  | docker exec -i nexiam-system-postgres-1 psql -U nexiam -d nexiam_staff_home_smoke_fresh -v ON_ERROR_STOP=1
# Use the verified asset directory or build a fresh unique /tmp output.
docker run -d --name nexiam-staff-home-smoke-fresh --network nexiam-system_default \
  -p 127.0.0.1:18172:8000 -v "$PWD:/var/www/html" \
  -v /tmp/nexiam-staff-home-build:/var/www/html/public/build:ro \
  -e APP_ENV=local -e APP_URL=http://staff-home.localhost:18172 \
  -e APP_CONFIG_CACHE=/tmp/staff-home-smoke-fresh-config.php \
  -e DB_CONNECTION=pgsql -e DB_HOST=postgres -e DB_PORT=5432 \
  -e DB_DATABASE=nexiam_staff_home_smoke_fresh -e DB_USERNAME=nexiam \
  -e DB_PASSWORD=nexiam-local-only -e DB_URL= \
  -e SESSION_DRIVER=file -e SESSION_COOKIE=nexiam_staff_home_smoke_fresh \
  -e SESSION_DOMAIN= -e SESSION_SECURE_COOKIE=false \
  -e CACHE_STORE=array -e QUEUE_CONNECTION=sync -e MAIL_MAILER=log \
  -e CIAM_MFA_ENABLED=false nexiam-system-app \
  php artisan serve --host=0.0.0.0 --port=8000 --no-reload
```

The fresh-name command is a recreation recipe, not an additional claimed smoke. The retained fixture and named isolated test database were exercised; no shared seed/reset command from older sections is authorized by this cut.

### Disk-full interruption and recovery

Root reached zero available bytes; public PostgreSQL logged `SQLSTATE[53100]` / `No space left on device` at07:02UTC. Founder authorized unused Docker-image removal; `docker image prune -a --force` reported1.065GB reclaimed, with3.5GB available observed afterward and3.3GB during final resource inspection. No volumes/databases were pruned. Failed empty source/test artifacts were removed. Initial synthetic database-copy failure was retried only after space recovered. Real public Guidance login/render and read-only projection then succeeded; public database still reported37 users and a sessions table. This does not resolve or authorize recovery of the independent shared-local test-isolation incident recorded in the master reference.

## Role-Tailored Staff Home Views & Quota Placement Alignment — delivered (2026-10-23)

- Root cause: Guidance counselors experienced duplicate metrics (applications and sessions displayed in road meter, cycle summary, and operational queue), an empty program quota card ("No active programs are available in this scope"), and placeholder dashes (`—`). The backend projection previously restricted `academic_scope` from Guidance counselors who actively advise applicants on course placement.
- Projection updates (`StaffDashboardProjection.php`):
  - Authorized campus-wide `academic_scope` and aggregated `course_placement` for Guidance counselors holding consultation, selection, or report capabilities (`$canAdviseGuidance`), enabling live quota placement awareness during Release Day advising.
  - Isolated exam schedulers without advising authority remain strictly excluded from raw program rows (`academic_scope === null`).
  - Added counselor operational queue telemetry: `today_release_appointments`, `pending_scoring`, `open_referrals`, `open_inquiries`, and `pending_advising_qualifiers`.
- Frontend Cockpit Architecture (`Staff/Home.svelte`):
  - **Guidance Counselor Cockpit:** Replaced the generic fallback with 4 high-contrast action tiles: `Release Day Advising` (with direct `[ Enter Board → ]` link), `Score Finalization` (avoiding "OMR" as primary title and eliminating the term "intake"; with `[ Finalize Scores → ]` link), `Academic Referrals` (`[ Triage Referrals → ]`), and `Applicant Inquiries` (`[ Open Inbox → ]`). Restored the `Campus Program Quotas & Advising Radar` with college filters, showing 0%–100% fill meters and 1st-choice demand. Added linear `Assessment Progression` pipeline.
  - **Registrar Desk:** Provides admissions verification queues (`Pending Review`, `In Review & Deficiencies`, `Confirmed Clearances`, `Dismissed / Closed`), program clearance demand meters, and intake receiving velocity.
  - **Academic Leader & Executive Cockpits:** Preserved existing Program Head, Dean, and Admin setup readiness views.
- Automated Verification:
  - Backend feature suite: `docker compose exec -T app php artisan test --compact tests/Feature/Staffing/StaffDashboardTest.php` passed (**6 passed / 117 assertions**).
  - Frontend unit suite: `npm test tests/frontend/staff-home-summary.test.ts` passed (**5 passed / 5 assertions**).
  - Code formatting: `vendor/bin/pint --dirty --format agent` passed cleanly.
  - Production asset build: `npm run build` completed in 1m2s without errors.

### Safe Recreation & Verification
- Seed logins (all password `password`):
  - Guidance Counselor: `guidance.counselor@nexiam.test`
  - Registrar Admin: `registrar.admin@nexiam.test`
  - Program Head: `program.head.bsit@nexiam.test`
  - Institutional Admin: `admin.office@nexiam.test`
- URLs: `/staff`, `/consultation`, `/scoring`, `/admissions`, `/registrar/enrollment-eligibility`, `/reports`.

## Two-choice preference reconciliation — local candidate (2026-10-30)

- Staff Home quota demand and Program Head interested-applicant count now exclude historical third preference; first and second remain counted. Reports already used two slots; its labels, Home labels and the applicant My Application guide now say two. Historical values, existing program-scope authorization and Guidance-added program pools/recommendations are unchanged. `SetGuidanceProgramPoolRequest` accepts a nonempty options array without a two-option maximum; this change does not impose one.
- Isolated SQLite regression first failed with demand 3 instead of 2; after correction, `StaffDashboardTest` and `ReportsHubTest` passed **10 tests / 155 assertions**. The new test observes first and second additions, excludes historical third, checks the Program Head HTTP payload and confirms the historical field remains stored. Applicant walkthrough Vitest passed **13 tests**. Scoped Pint passed; strict OpenSpec validation passed; Vite built to `/tmp/nexiam-two-choice-reconcile-build`, not shared assets.
- The separate four-option advising workflow test could not reach its assertions: existing SQLite OMR fixture setup failed at `OmrTemplateGeometryProjector.php:592` on incomplete physical sheet identity. Advising code was not changed, but runtime preservation of that path is not claimed. Actual browser rendering of these candidate assets remains unverified; the previously documented private staff fixture container is absent. Task 13.3 remains open. No public deployment, shared database migration/reset/seed, service restart, or shared asset replacement was performed.
- Developer fixture: isolated ICAT proof uses applicant `ICAT-PEND` / birthdate `02-29-2008` and Registrar `registrar.clerk@nexiam.test` / `password`; see `icat-official-application-form-and-intake-alignment/HANDOFF.md` §“Disposable developer runtime and clickable scenarios” for the guarded Compose migration/seeder commands and `/applicant/applications/{attempt}`. Staff dashboard seed credentials and fresh isolated recreation appear in this handoff’s “Fixture, credentials and safe recreation”; `/staff` and `/reports` are the relevant staff surfaces. The former retained staff fixture is absent and must not be assumed running. Never reset shared data.

### Founder-requested live release preflight

- Granular commits: `5cdb420b` (scoped dashboard projections and regression), `a5bf8281` (preference wording), `9db625b3` (owning trace and handoff).
- Live app mounts a read-only source snapshot, not `system/`; both affected PHP files match the pre-change Git baseline. Its served build mount has manifest `6835185af9d4bddc7847dc3cf70c48f57c9be0a2b34c3bf302cbf244e95b6464`. The working-tree build is not a safe live replacement. A separately reconstructed candidate was built from the prior walkthrough source with the three owned UI files overlaid, but full compiled baseline parity and browser acceptance have not been established. Do not activate its manifest or overwrite the mounted source snapshot without a guarded rollback and verified live-compatible candidate.
- No live change was made. Remaining release work: prove candidate graph parity and actual desktop/mobile rendered pages, then guardedly publish only this cut against the still-current manifest and install the two PHP changes without disturbing existing mounts. The prior four-option advising test remains blocked before assertions by the unrelated OMR fixture.
- An additional clean-baseline rebuild from the copied source failed the parity gate: 512 of 554 prior manifest entries differed and 289 keys were added, including dependency-path changes. This build must not be published as the incumbent. No assets were copied or activated.
- Continuation preflight rebuilt the unmodified previous walkthrough source in place, to a new isolated output directory, both with a no-op overlay config and with its original Vite config. Both reproduced the 512 differing manifest entries and 289 renamed dependency keys; the live manifest still matched `6835185a…6464`. The no-op rebuild is not byte-identical and cannot establish a safe incumbent-preserving release. No active source, public assets, services or data were changed.
- A further independent same-depth source reconstruction reduced but did not resolve drift: 505 manifest entries differed and 242 dependency keys were renamed. The current dependency/build environment therefore does not reproduce the live closure. Continue from the incumbent assets or a matching retained toolchain; do not release either rebuilt graph.

### Narrow incumbent transplant — live, bounded verification (2026-10-30)

- The earlier release hold is superseded for this cut: cloned the current 532 manifest JavaScript assets with unique suffixes and rewrote their internal asset references as one coherent runtime. Only the two Home labels, four Reports labels and applicant-guide preference sentence were changed; all other JS content is incumbent content apart from asset reference names. Preserved current CSS including the independent operational CTA stylesheet. Node syntax checks passed on the three modified modules; no old active JS filenames remain referenced in the candidate closure.
- Candidate interception on authenticated Guidance desktop showed Home, and Reports displayed first–second wording; mobile390 showed the same and zero overflow. On activation, checked manifest and both PHP preimage hashes, copied assets additively without collisions, atomically replaced the two scoped PHP files and switched the served manifest `6835185a…6464` → `895f377b…0614`. No migrations, seeds, DB changes, container recreation or other service restarts. PHP post-hashes: `15a4f968…2fe8`, `b881f811…845d`.
- Fresh authenticated live Guidance `/staff` and mobile `/reports` rendered without browser page errors; report displayed `1st–2nd`, no `1st–3rd`, and width/scrollWidth were both390. The real `/staff` Inertia payload showed 13 academic programs, each total equal to its first plus second count, with no third-demand field; BSIT was12+1=13. `/up` returned200. An earlier reused interception tab recorded Svelte `effect_orphan` from mixed runtimes; clean new-tab live navigation had no page errors. Applicant walkthrough and Program Head live views were not exercised; four-option advising integration remains blocked by the separate SQLite OMR fixture. Task 13.3 therefore remains open.
- Rollback evidence and exact preimages: `system/storage/app/private/two-choice-release-20261030/`. From `system/`, `node storage/app/private/two-choice-release-20261030/rollback.cjs` restores only if the mounted manifest and both live PHP hashes still equal this release; it retains additive assets and refuses to overwrite a newer release. Existing synthetic credentials/recreation and feature paths remain above; no shared reset was performed.
