# Handoff: Consultation Lifecycle & Navigation Cohesion

## Release Day scheduling integrity — live repair 2026-11-06

This checkpoint supersedes older scheduling/version/date evidence below. Owner tasks§11 preserve FR-030/GF-21/GF-22, current Guidance/institution scope, lifecycle checks, audit and notifications. No shared reset/reseed/migration, global timezone change, existing schedule rewrite or public service restart.

### Reported failures and correction

- Actual deployed session1 had version5, but `ConsultationSessionPresenter::listPayload()` omitted `version`; list Publish/Cancel therefore supplied null. A read-only deployed projection→request validation probe reproduced exactly “The expected version field is required.” Added the actual integer version to that deployed and canonical-integrated projection. Same probe then returned actual5/listed5/no errors. Main source already had the version; this was deployed drift, not justification for request defaults or weakened optimistic locking.
- Real private native browser in `Asia/Manila`: Create selected `2026-11-20T23:30`; saved draft1 reopened on Edit as `2026-11-21T07:30`. Timezone-less `datetime-local` input had been stored as UTC; frontend hydration/display also relied on browser-local getters.
- `ConsultationScheduleTime::toStoredInstant()` now normalizes native local-minute/second input as Manila→UTC and preserves offset-bearing instants. Create/Update FormRequests use it before existing validation; global app timezone staysUTC and existing non-native/legacy input acceptance remains unchanged. The presenter projects campus date/time; shared frontend helpers keep Create summary, Edit hydration/summary, detail and list/calendar in Manila independently of device zone. Nonzero saved seconds survive Edit. No old row is guessed or auto-corrected.

### Exercised proof

- `ConsultationSessionFlowTest.php` plus `ConsultationScheduleTimezoneTest.php`: **23 passed /263 assertions**. Covers normal Publish/Unpublish/Complete, list-derived Cancel, stale Cancel with no session/assignment mutation, native near-midnight Create→read→unchanged Edit and explicit+09:00 instant. Focused date2/31, original publish1 and corrected cancel1/17 also passed. The first new Cancel fixture referenced a nonexistent route name; corrected to existing `consultation.sessions.reservation.open`, then passed.
- Frontend `consultation-schedule-timezone`, `consultation-session-sorting`, `date-utils`: **16 passed**. Existing initial-prop-capture Svelte warnings remain. Scoped dirty Pint, deployed PHP syntax and changed-interface detector (`[]`) passed; frozen-source Vite build completed135.21s.
- Actual normal private Guidance password login,1440px Create selected November20/23:30; detail showed `Nov 20, 2026, 11:30 PM`; Edit showed `2026-11-20T23:30`; unchanged Edit retained that value. Switched browser to `America/Los_Angeles` at390px: input remained identical. List showed the corrected campus value; ordinary row menu→Cancel Session→reason→Confirm cancellation completed without errors and removed synthetic draft2 from Needs scheduling. Reproduced-bad synthetic draft1 remains preserved as evidence; no automatic correction.
- Live read-only parser probe returns `2026-11-20T15:30:00+00:00` for native23:30 and `2026-11-20T14:30:00+00:00` for23:30+09:00; app timezoneUTC. Public manifest exact hash and health200 verified; actual public login loads new entry. Public authenticated session mutation was not performed; successful native actions were private. No physical-device or full-repository suite claim.

### Exact current deployment and rollback

- Evidence root: `system/storage/app/private/release-scheduling-integrity-20261106/`; `release-evidence.json`, old presenter/request snapshots, `rollback/resources/js/`, old `manifest.before.json`, frozen `frontend-source/`, `compose.proof.yaml`.
- Public PHP source remains the mounted integrated `NEXIAM-unified-release-20261101/system/.cache/cmi-ui-publication-20261104/release/runtime-source/app`. Canonical integrated copies were reconciled too. Four affected files: presenter `8df99dd5db919f52362b2bc5b64aae9e5989f8bdf7c5f43d1a5db8b24bca7caa`; new helper `5a72af43dcf9174b8cc08287e09c25aa784ef17ffd9d4240df95a9ed145c0094`; Create request `12f5b605daaa5910efa199694425db030794ee275ca76a61295f5c3ac5aa18d8`; Update request `b0d2028ccd6c580d72004811c001ede642fd03e38d5c6bec1f202b0c2dc13bcf`. Existing Action authorization/concurrency paths were untouched.
- Frontend froze the current Apply-repaired effective tree, changed only four Consultation pages and schedule helpers in `date-utils.js`, and preserved unrelated page/header/tour differences. Copied507 new hashed files additively after574-file dependency/collision checks; retained old assets; checked exact preceding manifest before atomic switch. Persistent asset mount unchanged: `NEXIAM-unified-release-20261101/system/.cache/cmi-education-groups-publication-20261106/release/runtime-assets`.
- Current manifest **`733f111fc29afd2924f5300272a222b88f9b754adbacb465d90ec2e01738f74f`**, entry `app-BV9YJxOM.js`; previous Apply manifest `e9fb635c…` remains historical rollback, not current serving authority. Previous Apply PHP fix/source and all other mounted runtime/config/data services were retained. Operator `CURRENT-RESUME.private.json` points here. Capture current baseline before another publication; do not replay old CMI/Apply recipes.
- Rollback must coordinate matching old frontend and the saved Create/Update requests/presenter; restore the old manifest atomically only after checking current hash. Retain old/new hashed assets and all data; no database restore or older Compose recipe. Reverting restores the known defects.

### Clickable private developer state

Existing isolated ICAT proof database/volume retained, no seeder/reset. Loopback18369 `/login`, Guidance `guidance.counselor@nexiam.test` / `password`; actual login verified. `/consultation/sessions` has synthetic before-draft1; synthetic after-session2 is cancelled and available under History. Session1's old wrong instant is intentionally unchanged. No applicant login is needed; existing seeded applicant access remains under the intake HANDOFF.

From `system/`, recreate the current private build/runtime without touching shared data:

```sh
npm --prefix storage/app/private/release-scheduling-integrity-20261106/frontend-source run build -- --outDir /tmp/nexiam-release-scheduling-build-20261106 --emptyOutDir --base /build/ --logLevel error
docker compose -f compose.yaml -f compose.icat-proof.yaml -f storage/app/private/release-scheduling-integrity-20261106/compose.proof.yaml --profile icat-proof up -d --no-deps icat-proof-app
```

This supersedes the old generic reset instructions below for this cut. Fresh disposable fixture seeding remains documented in the ICAT handoff; never use shared `migrate:fresh` or reseed for this repair. Earlier incorrectly saved real schedules need deliberate authorized Edit to the intended campus date/time; this cut cannot infer those intentions.


## 1. Demo Credentials & Staff Logins

| Persona / Role | Email | Password | Visible Navigation Sections |
|---|---|---|---|
| **Guidance Counselor (Office Lead)** | `guidance@nexiam.test` | `password` | Home, Admissions, Assessment, **Consultation & Counselling** (Daily Queue, Session Scheduling), Reports, System |
| **Test Administrator (Delegated)** | `testadmin@nexiam.test` | `password` | Home, Admissions, Assessment, **Consultation & Counselling**, Reports, System |
| **Guidance Clerk (Support)** | `clerk.guidance@nexiam.test` | `password` | Home, Admissions, Assessment (Monitoring, Scoring, Result Documents & Printing), Reports, System |
| **Registrar Admin (Office Lead)** | `registrar@nexiam.test` | `password` | Home, Admissions, **Registrar & Handoff** (Enrollment Eligibility), Reports, System |

## 2. Recreate & Seed Steps

To reset the database and seed the complete pipeline from scratch:
```bash
cd system
docker compose exec app php artisan migrate:fresh --seed
# Or reset foundation data:
docker compose exec app php artisan foundation:reset --force
```

## 3. Expected Starting State

- **Stage 5 (Result Preparation)**:
  - Finalized grading sessions appear under `/release` ("Result Documents & Printing") ready for batch printing and release.
- **Stage 6 (Consultation & Counselling)**:
  - `/consultation` displays the Daily Queue with stat counters (*Today's scheduled*, *Pending advise*, *Not yet scheduled*, *Sessions open/closed*), QR scanner for examinees, applicant search, and today's schedule grouped by session.
  - `/consultation/sessions` lists scheduled consultation sessions, counselor assignments, and room capacities.
  - Opening any consultation session (`/consultation/sessions/{session}`) displays the assigned examinee roster with a direct **"Advisory Workspace"** action button for each candidate leading to `/consultation/applicants/{attempt}`.
- **Stage 7 (Registrar & Handoff)**:
  - `/registrar/enrollment-eligibility` allows searching candidates and checking the 4-point eligibility criteria (`accepted`, `grading_finalized`, `result_released`, `advised`).

## 4. Feature URLs

- Daily Queue: `http://localhost:18000/consultation`
- Consultation Sessions: `http://localhost:18000/consultation/sessions`
- 1-on-1 Advisory Workspace: `http://localhost:18000/consultation/applicants/{attempt}`
- Result Documents & Printing: `http://localhost:18000/release`
- Scoring: `http://localhost:18000/grading`
- Enrollment Eligibility: `http://localhost:18000/registrar/enrollment-eligibility`

## 5. Verification Evidence

- **Pest Feature Tests**:
  - `tests/Feature/Staffing/StaffNavigationTest.php`
  - `tests/Feature/Release/` (`ReleaseFlowTest`, `ConsultationReleaseAuthorityTest`, `ReleaseWithoutDecisionTest`)
  - `tests/Feature/Consultation/` (`ConsultationSessionFlowTest`, `ConsultationCqrsAcceptanceTest`)
  - Result: **39 passed (342 assertions)**.
- **Frontend Build**:
  - `npm run build` compiled 7,296 modules in 46.81s without errors; generated `Consultation/Dashboard` chunk (`Dashboard-C_i0kgVc.js`).
- **Terminology Compliance**:
  - Scanned across all modified/created files; **zero occurrences** of the prohibited term.

## 6. Unified mobile consultation navigation (2026-10-03)

- Index mobile dock: one prominent circular Search control. Detail guidance dock: List, center Search, Record. Manual lookup opens first; Scan QR hands off to the existing global scanner after lookup closes.
- Record opens the existing consultation decision modal; grading readiness and all server decision behavior remain unchanged. Desktop retains inline index lookup and header Record action.
- Mobile tabs stay sticky within `main#main-content` and use the actual Bits UI `data-state="active"` for selected text/underline. Dock clearance includes safe area and tablet sidebar offset. On these mobile pages, Xiam's launcher sits above the dock instead of covering Record.
- Two task agents independently integrated index and detail; a reviewer identified stale desktop lookup selection, selected-state selector, tablet bottom padding, and sidebar overlap. These were corrected. Browser inspection also caught and corrected Xiam overlap.

### Exercised verification

- Production build: final `npm run build -- --logLevel error` completed with exit 0. Earlier full build passed with existing unrelated Svelte/chunk warnings; intermediate rebuild timed out. Temporary Vite smoke server was stopped and its `public/hot` file removed automatically.
- Authenticated browser: 390px phone screenshots for index and applicant #5; Search focused manual input; real query `APP-2026-00005` returned an eligible Already Advised record and opened its workspace.
- Real query `APP-2026-00001` returned Awaiting Scores with no Open action. Applicant #2's Record was disabled. List returned to `/consultation`.
- No-match query and an intercepted 503 response exercised distinct empty/error states and visible Retry. QR handoff opened the existing scanner with Applicant locator code and Camera controls; physical camera permission/QR decoding were not tested.
- At 320px and 768px, all three detail dock targets were unobstructed. At 1440px the dock was hidden and desktop Record remained visible. Analysis selection had a 2px active underline and remained visible while scrolling its content.
- Record opened the existing decision dialog; no decision was submitted, no applicant scores or optional information were modified, and no database reset was run. Backend contracts/tests were intentionally unchanged for this frontend cut.

### Demo reproduction

- Exercised staff: `guidance.counselor@nexiam.test`, password `password`; use the existing configured staff second-factor flow. Do not disable authentication for UI verification.
- Existing runtime examples: `/consultation`, `/consultation/applicants/5` (finalized/advised), `/consultation/applicants/2` (awaiting scores).
- Fresh developer setup can use the seed/reset commands in section 2 and `docker compose exec -T app php artisan db:seed --class=AdmissionSupportDemoSeeder --force` from `system/`. These commands were documented, not run in this cut; runtime IDs can differ after reseeding.
- No applicant portal login is required: this feature is staff-only.


## 7. Consultation applicant lookup hardening (pending final integration verification)

- `/consultation/lookup` and legacy `/consultation?q=...` now share the same accepted-applicant query, institution and practice-workspace fences, literal `%`/`_`/backslash matching, two-Unicode-character minimum, and bounded limits (10 and 20 respectively).
- Both paths append a minimized `consultation.applicant_lookup` audit before returning applicant details or redirecting. It records matched attempt IDs, institution/workspace scope, relationship basis, purpose, correlation ID, outcome, and count; raw search text and names are excluded. Audit exceptions propagate before protected output.
- The `/consultation/lookup` named limiter and route middleware are owned by the Track F ingress change.
- Regression coverage is authored in `system/tests/Feature/Consultation/DirectConsultationTest.php` for PostgreSQL literal wildcard/backslash behavior, response shape, institution/accepted-state exclusion, Unicode short query, audit minimization, and fail-closed behavior. **Not yet executed; this is not a passing verification claim.**
- Final integration verification command: `cd system && docker compose exec -T app php artisan test --compact tests/Feature/Consultation/DirectConsultationTest.php`.
- Smoke after tests: as a Guidance Counselor in Compose, load `/consultation`, search an accepted same-institution applicant whose surname contains literal `%`, `_`, and `\`, verify only literal matches appear, then inspect `audit_events` for `consultation.applicant_lookup` with target IDs/scope and no query/name. Repeat via `/consultation/lookup?q=...`; no real applicant data is required.

## 8. Release Day page-opening recovery — 2026-10-15

Founder reported that Release Day could not open. Authenticated `GET /consultation` returned HTTP 200, but the compiled client threw `ReferenceError: SortDropdown is not defined` and left `#app` blank. `Consultation/Dashboard.svelte` used the shared control in its scheduled, walk-in and re-advising queues without importing it.

Restored only the existing `@/Components/kit/SortDropdown.svelte` import. No layout redesign, route/model renaming, permission changes, backend changes or direct-assessment changes. Release Day remains the sidebar label; `/consultation` remains the established internal URI under the approved lifecycle contract.

Verification:
- `npm test -- tests/frontend/release-day-dashboard.test.ts`: **1 failed before** with the exact runtime ReferenceError, **1 passed after**. The real page renders and the consumer test exercises walk-in name ordering, direction change, reference sorting and name filtering with synthetic candidates.
- `npm run build`: **passed in 66s**, existing repository warnings remain.
- `openspec validate consultation-lifecycle-and-navigation-cohesion --strict`: passed.
- Real compiled Compose browser: Guidance opened `/consultation` directly at **1365×768**, then navigated from Scheduling using the **Release Day** sidebar link. The header, metrics and walk-in controls rendered with no page errors. Selecting reference sort and toggling direction updated the actual controls.
- At **390×844**, the page rendered without horizontal document overflow; Walk-In Desk exposed the filter/sort controls, and Quick Lookup & Scanner opened its existing dialog. Desktop/mobile screenshots were visually inspected. The current live queue was empty; populated ordering/filtering behavior was verified by the consumer regression, not by fabricating live candidates.

Demo entry: staff `/login`, `guidance.counselor@nexiam.test` / `password` (actual successful login in this runtime), then `/consultation`. No applicant login is required. Existing seeded data was reused; **no seeder, reset, migration, applicant edit, advising decision or direct-assessment action was run**. To recreate this acceptance, use the existing Compose runtime and credentials; no fixture recreation is needed to reproduce page opening. Earlier reset commands in §2 are historical developer setup instructions, not part of this repair. Existing §7 and unrelated unchecked tasks remain open; no full-suite claim.

## 9. Release Day terminology alignment — 2026-10-15

Founder approved the terminology contract and ASCII walkthrough in [spec-release-day-terminology.md](spec-release-day-terminology.md). Current staff/applicant presentation now consistently names the operational queue **Release Day**, the planning workspace **Release Day Scheduling**, the create entry **Schedule Release Day**, and queue-to-list navigation **Manage Release Days**. A staff-managed event is a **Release Day session**; an individual reservation is a **Release Day appointment**. Draft creation still says **Save draft**.

Aligned titles, breadcrumbs, empty/cancel states, contextual links, applicant booking/status/validation messages, Xiam scheduling descriptions, registered guides, and built-in future notice copy. Academic advising/counseling, actual online consultation, and the broader Release of Results phase retain their meanings. Stored notices/templates and historical Xiam chat text were not rewritten. No routes, registered tour/tool IDs, permissions, state predicates, schema, notification triggers, or domain-action behavior were changed.

Integration repairs required for actual guide acceptance:
- Applicant scheduling passed an unregistered guide key; both page props now reference the existing `applicant-consultation` registration, and guide steps target the existing release-schedule elements.
- Staff scheduling now exposes its existing registered guide through the shared header; steps target its existing session list and create control.
- Review completed omitted empty/cancel strings and the separate runtime built-in reservation-copy source in `config/notification-messages.php`.
- Verification caught and repaired a missing adjacent Svelte options-object closer and an omitted template action-route field. The original `applicant.consultation` route was restored, not replaced.

### Exercised verification and limits

- Final `npm run build -- --logLevel error`: **passed, 70.86s**. Earlier successful build was 88.09s; initial parse failure was repaired, and a competing-check attempt timed out under shared workstation load (~87).
- Six focused frontend files: **34 passed**. After final queue/guide-entry fixes, overlapping dashboard/scheduling/walkthrough rerun: **11 passed**; these counts are not additive. Obsolete exact wording assertions were removed, not repinned. Existing Svelte state-capture/accessibility warnings remain.
- Scoped PHP Pint `--dirty --format agent`: passed for owned changed PHP files, including the final restored template route.
- Nine-file Compose backend run after route restoration: **64 passed, 20 failed, 928 assertions, 396.02s**. Not green. Failures cover reservation-fixture booking/status assumptions, bulk consultation endpoint 404s, feature-setting authority, OMR physical-sheet-identity fixture constraints, duplicate canonical-template fixtures, an incidental template-category count, and a renewed-authentication expectation. Pre-edit action reads confirm this cut did not change reservation readiness, draft-status predicates, booking updates or authorization. Do not widen this copy cut to alter those behaviors/fixtures or claim full backend acceptance. Initial broad run timed out while all fixtures hit the subsequently repaired missing action-route field; diagnostic navigation run failed before assertions for that same omission.
- Both owner and lifecycle presentation OpenSpecs passed strict validation before final evidence recording; final validation is repeated after this handoff update.
- Actual compiled browser: authenticated Guidance at 1440px followed **Manage Release Days → Release Day Scheduling → Schedule Release Day**; create showed **Save draft** and no submission occurred. The queue title, header and empty-state list action align. Staff queue and scheduling Xiam guides opened; scheduling progressed to the draft-save instruction step. At 390×844, queue, scheduling/create and guide surfaces had no document horizontal overflow; screenshots were inspected.
- Existing isolated applicant at port 18003 opened Release Day Scheduling, successfully opened/progressed **Your Release Day Appointment**, and opened Release Day with no appointment, incomplete encounter, unavailable results, and the independently available program-choice link. No appointment was reserved. Browser diagnostic entries were canceled Xiam image/superseded navigation requests; no JavaScript page exception was observed.
- Live staff queue/session list were empty and isolated applicant was pending. Populated reservation, historical assignment and online/F2F availability coverage is limited to existing tests; no live publication, reservation, encounter completion, result release or notification dispatch was performed.

### Existing demo access and safe recreation

- Staff: `http://localhost:18000/login`, **`guidance.counselor@nexiam.test` / `password`**; successful ordinary login exercised. Paths `/consultation`, `/consultation/sessions`, `/consultation/sessions/create`.
- Applicant: existing isolated QR demo **`http://localhost:18003/applicant/login`**, access key **`XHM2-399J`**, birthdate **`2001-01-01`** (UI `01-01-2001`); ordinary login exercised. Paths `/applicant/release-schedule`, `/applicant/release-day`. This is the existing `nexiam-qr-smoke` SQLite runtime documented by the applicant-portal owner, not new shared fixtures.
- No new seeds, credentials, migrations, reset or fixture recreation are required for this wording cut. Reuse the running Compose app and existing isolated demo; if that existing demo is stopped, its documented resume command is `docker start nexiam-qr-smoke`. Do not run historical reset/reseed commands against shared work.
- Git was not staged, committed, reset, stashed, rebased or pushed. Three isolated implementation slices and two read-only review slices preserved concurrent user work.

## 10. Release Day scheduling control visibility correction — 2026-10-20

### Trace and findings

- No legacy consultation Pages/controller are present. Closest legacy scheduling evidence reviewed: `legacy_codebase/application/resources/js/Pages/Admin/TestScheduling/Index.svelte` and `legacy_codebase/application/app/Http/Controllers/Admin/ExamSessionController.php`; they preserve an authorized create entry, list-first navigation and separate detail/edit pages.
- The current Release Day list already contains the `/consultation/sessions/create` header CTA plus an empty-state create link; the create destination is not missing. The header CTA retains the responsive `HeaderActions` primary-action placement and the empty state retains its list CTA.
- Actual missing affordances were hidden by `bookingUnlocked`, a query/localStorage/Easter-egg visibility toggle, rather than business readiness. It hid create/edit booking-mode radios and reservation controls.
- `ConsultationSessionController` passes `can_plan` to the detail page; its detail authorization allows plan OR decide capabilities. The client previously failed to use `can_plan` for reservation controls. The create/edit routes and POST endpoints retain `guidance.consultation.plan`, institutional scope and existing validation.
- `ConsultationReservationEvaluator` still requires a matching session version, draft state, assigned room and scheduled time to open reservations. Existing close remains available for an open, nonterminal session. This change does not alter applicant eligibility, writes, audit, or notification behavior.

### Implementation

Removed hidden client-only gating from create/edit, removed the Easter-egg click wrapper on those pages and session detail, exposed booking-mode options to users who can reach the already capability-protected create/edit pages, and gated detail reservation actions on `can_plan`. List table/card action menus now offer opening/closing only for draft sessions, matching Examination Scheduling; open reservation may still be closed from detail while the session is nonterminal.

### Regression and verification status

- Added a Vitest assertion that both staff-only and self-booking modes render on the create page without an unlock gesture. The existing empty-state test continues to assert the create destination.
- Suggested serialized checks: from `system/`, `npm test -- tests/frontend/consultation-session-sorting.test.ts`; then `php artisan test --compact tests/Feature/Consultation/ConsultationSessionFlowTest.php` for existing reservation creation/close/readiness coverage; then strict OpenSpec validation.
- No tests, build, formatting or browser verification were run by this worker. Parent reported Vitest startup aborted with filesystem quota error (`EDQUOT`) and browser launches crashing; UI behavior, especially decide-only detail visibility and desktop/mobile rendering, remains unverified. No shared/local database access, reset, seed, migration or public data mutation was performed.
- This handoff does not claim live or compiled UI acceptance. Existing staff demo credentials and `/consultation/sessions` and `/consultation/sessions/create` URLs remain as recorded in §9.

## 11. Integration QA evidence and current blockers — 2026-10-20

- Actual existing isolated Guidance login (`guidance.counselor@nexiam.test` / `password`, `nexiam-exam-change-demo`, separate SQLite/storage volumes) exercised staff **Release Scheduling** navigation → list → **Schedule Release Day** → create. Desktop1440px and mobile390px show both Staff-only and Self-booking radios without an unlock gesture; mobile keeps the create CTA outside the overflow menu and has no horizontal overflow. No session was saved or published.
- The 45-test/7-file frontend run includes passing `consultation-session-sorting.test.ts` and release calendar/switching checks. Initial broader backend run exposed three stale published-only reservation fixtures. Migrated them to the already-approved draft-only contract in applicant design §14.1, retaining close, published rejection, replay/source and explicit tentative projection assertions; no production reservation rule changed.
- **Current backend blocker:** the subsequent full `ConsultationSessionFlowTest.php` run reports **19 failed / 1 passed**, failing dependency resolution for `App\Assessment\Support\IndividualScoringReadiness` during the user's concurrent individual-release work. Live own-applicant release scheduling also returns that 500. Do not claim current end-to-end reservation/close/detail acceptance or bypass readiness. Resume task9.4 after that owner supplies the real dependency.
- Current presentation evidence used an isolated full build (2m5s) and final requested-surface smoke build; a later full-workspace build is blocked by concurrent `Release/PrintBatch.svelte:101` syntax. The sidebar label, create shape and authorized mode choices were visually inspected. Decide-only detail gating remains code/test-limited, not a separately exercised live role login.
- Reuse the existing isolated fixture via `docker start nexiam-exam-change-demo`; feature paths `/consultation/sessions` and `/consultation/sessions/create`. No seed/reset/migration, new credentials, shared/public domain writes or asset rollout. Parent-scoped Pint passed; existing broader open tasks stay open.

## 12. Effective-default policy readiness — corrected live (2026-10-23)

The reported Setup Critical audit found a second false positive here: `ConsultationPolicyDefinition` inherited raw stored-row readiness, while `ConsultationPolicyResolver::forCycle` already supplies an unsaved Online/version0/no-online-exceptions policy. Public read-only diagnosis confirmed zero stored rows, that effective policy and runtime Online permission. No Save or reseed is necessary to use the supported default.

The definition now resolves the supplied institution's current active cycle and existing effective policy. Supported default/saved Online/F2F policy is configured; missing own active context or unsupported method remains Critical. Summary distinguishes package default from saved policy. Preserved `guidance.consultation.plan`, existing editor/link, method/exception semantics and all media/session preflights. This check does not establish media-service health.

The first worker's fail-before attempt did not establish the intended absence state. Parent made the new isolated regression explicitly remove own-institution policy rows and mounted the original definition into a disposable test app without reverting live source. It then failed exactly at `ready` vs `critical` (1failed/3assertions). With the corrected definition, the same filtered regression passed1/10, covering supported saved methods, foreign-only rows, missing active cycle and unsupported persisted method. Broader existing online-encounter behavior was not changed or rerun.

Actual public Guidance1440px/390px Setup showed Ready/Package default; the original policy link opened successfully with no page exception and no horizontal overflow. Screenshot `/tmp/nexiam-default-consultation-ready.png`. Live read-only recheck still found no persisted policy row. Scoped Pint and strict owning OpenSpec passed.

No new UI, migration, reset/reseed, policy write, applicant action, credential or media/session/authorization change. Use existing `guidance.counselor@nexiam.test` / `password`, `/setup` and `/setup/consultation-policy`; existing private18271 fixture and ordinary existing data suffice. Do not run older shared reset instructions. Notification diagnostics are independently owned by `notification-policy-and-delivery-cohesion` design§13/HANDOFF final section. Personnel/assessment parallel work remains outside this correction.
