# HANDOFF — Applicant Portal Interface (`2026-08-15-applicant-portal-interface`)

## Public repair rollout and ordinary-use acceptance — 2026-10-20

Founder authorized deployment and real applicant/staff acceptance. Published verified `/tmp/nexiam-issues-build-20261020/assets/.` additively to `system/storage/app/nexiam-public-build/assets/`; retained old hashes and backed up prior manifest to `/tmp/nexiam-public-manifest-before-repairs-20261020.json`, then atomically switched manifest. Public app binds current source read-only; effective PostgreSQL database verified `nexiam_public_ispsc_20261016`. Public repair bundle `app-CXQ8G_Z5.js` returned200.

Actual public HTTPS UI, no interception: created explicitly fictional **Demo ReservationProof**, reference **AY26-00022**, email `demo.reservation.20261020@example.test`; ordinary Registrar plain Accept (no document verification attestation). Guidance created **DEMO-RESERVATION-20261020**, session22, Oct25 2026 14:00–15:30, ITBR104, no Test Kit; opened reservation. Applicant clicked Confirm reservation once. Reload retained assignment24 (`applicant_reserved`/`reservation`); read-only database inspection found exactly one active assignment and one delivered readable in-app reservation notice with correct session/date.

Ordinary staff Publish made the same applicant page show Published / Schedule published. Reasoned Unpublish restored Draft and generic/card Tentative, with assignment intact. Final390px screenshot inspected: no conflicting `assigned_published`, no horizontal overflow. Final state: session22 Draft, one active reservation, no Test Kit. No existing applicant/session altered, resets/reseeds, exam start, scoring or quota mutation. One intake attempt was rejected for missing school/strand despite optional UI descriptions; filled explicit synthetic school/STEM and submitted successfully. Separate applicant Chromium profile avoided staff/applicant cookie collision; navigation aborted some optional Xiam frame-image requests.

Demo login: `/applicant/login`, **`DB7K-89HG` / `2005-01-01`** (UI01-01-2005); feature `/applicant/schedule`. Guidance `guidance.counselor@nexiam.test` and Registrar `registrar.clerk@nexiam.test`, existing demo password `password`, normal logins exercised, no credentials reset. Staff session URL `/exams/sessions/22`. Recreate through ordinary Apply → plain Accept → new dedicated Draft/open reservation; never reset the public/shared database or re-run a successful confirmation.


## Draft/Published same-page parity repair — 2026-10-20

Founder confirmed the Draft card was correct and generic Assigned Published wrong. Controller now derives `assigned_tentative` versus `assigned_published` from its loaded session publication state; pipeline and walkthrough recognize both. Schedule renders generic Tentative/Published labels and derives its existing Tentative card from actual Draft status. No layout, booking/source/origin, Test Kit publication or authorization change.

Verification: isolated Compose SQLite `:memory:` run of `ApplicantScheduleProjectionTest.php` and `ExamSlotReservationFlowTest.php`: **15 passed, 2 failed, 355 assertions**. New same-assignment Draft → Published → Draft projection and reservation/frozen-notice checks passed. Two OMR-backed publication fixtures failed before their target scenarios: physical sheet identity incomplete in `OmrTemplateGeometryProjector`; not repaired or claimed passing. Frontend Schedule/walkthrough/calendar: **26 passed**. Scoped dirty Pint passed; isolated Vite build `/tmp/nexiam-issues-build-20261020` passed in **1m22s**; existing warnings remain; UI detector `[]`.

Browser: actual isolated applicant login on container `nexiam-exam-change-demo`, port18009, key `6GTF-UZP9`, birthdate `2001-01-01`, existing session `EXCEPTION-DEMO`; current starting state observed Published. New build served through browser-local request interception only, not deployment. Published generic/card parity observed. Synthetic HTTP-response Draft replay (no database status change) showed Tentative, no `assigned_published`, and no horizontal overflow at390/1440px; screenshots inspected. This is compiled presentation proof, not actual live unpublication. No reservation/publication/domain writes, resets, seeds or public assets deployed. Existing recreation instructions below remain; do not reset shared data. Feature path `/applicant/schedule`.


## Status
Phase 8 bounded applicant cut delivered. Phase 9 bounded implementation and acceptance are complete for their recorded scope. Phase 11 QR recovery is implemented with bounded browser/PDF proof; final live HTTP acceptance is held as documented below. Archive/founder review remains pending. No shared reset/reseed was performed by this cut; the Phase 11 isolated synthetic demo is separate. The entire repository and full suite are not claimed green.
Phase 15 applicant Home, Exam Day, and My Application reference-label corrections are implemented with focused tests/build evidence; the user will confirm the authenticated account display.

## Phase 17 — Lifecycle-correct Exam Schedule (2026-10-19)

Repaired the mixed original scheduled start/live effective end range. Schedule now shows **In progress**, actual **Started at / Expected end**, and a separately labeled original campus-wall-clock scheduled start; completed sessions show actual **Started at / Ended at**, with **Not recorded** for missing facts. Unstarted tentative/published ranges use wall-clock values and include a distinct end date for overnight appointments. The existing card, session code, venue and booking/switch rules remain.

A 15-second partial refresh updates assignment, publication-dependent switching/calendar/seat-instruction props and lifecycle facts only while visible/online; it preserves component/scroll state, prevents overlapping requests and cleans up on unmount. A reservation response introducing the first assignment activates actual refresh without needing a visibility change. Exceptional applicant notices belong to `notification-policy-and-delivery-cohesion` §9, not the page.

**Proof:** Final frontend Schedule/calendar suites **13 passed / 2 files**. Combined focused backend **45 passed / 419 assertions** across the seven affected scheduling/conduct/notification suites, in isolated SQLite with four workers and a subsequently removed exact-file runner configuration. Vite **1m 9s**, scoped Pint, design detector `[]`, and strict owning OpenSpec validation passed. Compiled normal-key applicant login and desktop/390px checks showed actual **Oct 19, 8:12 AM / 8:42 AM** separately from original **Oct 20, 4:00 PM**, with no horizontal overflow. HTTP **200** partial reloads changed the already-open page after a real Start action; actual early-start/extension/reversion notices were visible in the own inbox. A stale pre-build browser initially received asset-version **409** responses; a fresh navigation after the final build restored normal partial responses. One Xiam frame-image request was aborted during navigation; no Schedule JavaScript exception was observed. No full-suite/public-authenticated-browser claim.

**Clickable isolated demo:** `nexiam-exam-change-demo`, port **18009**, separate SQLite/storage volumes; applicant key **`6GTF-UZP9`**, birthdate **`2001-01-01`** (UI `01-01-2001`), attempt/assignment/session **1**, **EXCEPTION-DEMO**. Last observed state: early-started `in_progress` with no attendance; existing overdue recovery may later restore its future published appointment. Seeded action actor **`guidance.counselor@nexiam.test` / `password`**; staff browser login was not exercised. Resume: `docker start nexiam-exam-change-demo`. URLs: `/applicant/login`, `/applicant/schedule`, `/notifications`. The notification HANDOFF's “Exceptional applicant exam changes” section records the isolated migration/fixture/recreation sequence and exact runtime proof. Do not rerun fixture creation on shared data.

Shared Batch-06 and real applicant accounts/keys were untouched; no retroactive notification was manufactured. New ordinary domain transitions emit notices. Current compiled assets were copied additively to `system/storage/app/nexiam-public-build` for existing public/HTTPS mounts, retaining prior hashed assets; the new Schedule bundle returned public HTTP **200**, and the public queue was running after its graceful restart signal. Refresh an already-open pre-build page once. No migration, shared reset/reseed or commit was required.

## Applicant Schedule HTTP 500 — repaired (2026-10-19)

- Public runtime log repeatedly recorded `Target class [App\Http\Controllers\Applicant\ApplicantSlotCalendar] does not exist.` Restored the missing `use App\Examination\Queries\ApplicantSlotCalendar;` in `ApplicantScheduleController`; the existing constructor now resolves the existing shared calendar query. No calendar, booking, eligibility, authorization, page layout or route behavior was changed.
- Existing `ApplicantScheduleProjectionTest` structured-venue regression failed before with the exact reported HTTP 500/container exception. After the import repair, Compose `php artisan test --compact tests/Feature/Applicant/ApplicantScheduleProjectionTest.php tests/Feature/Examination/ApplicantSlotSwitchTest.php` passed **7 tests / 134 assertions**. Scoped dirty Pint passed. Existing behavioral tests cover this dependency failure; no duplicate wiring-only test was added.
- Founder confirmed the actual applicant Schedule page is working after the repair. Agent's separate managed-browser attempt could not authenticate with historical `PORT-F2F2`; a read-only public-runtime check confirmed that documented historical key has no current challenge. No credential was reset, reissued or created, and no applicant account was impersonated. No agent-authenticated public applicant screenshot or reservation mutation is claimed.
- Canonical URL remains `/applicant/schedule`; literal `/applicant/shedule` returned **404** and has no route alias. No frontend rebuild, migration, seed or reset is required for this PHP-only fix. Existing staff/applicant credentials are unchanged; use the founder's current applicant login. Historical credentials below are not asserted current on the public database.
- No commit made, per founder request. This bounded dependency repair does not close unrelated portal acceptance tasks.


## Phase 15 — Applicant Home, Exam Day, and My Application reference presentation (2026-10-16)

- **Home status:** The own-applicant Home projection keeps Exam Scheduling done after the active assignment is published; that session's `in_progress` state makes Exam Day current before attendance, while the existing applicant-specific `exam_completed` predicate remains the only source for Exam Day done. No attendance or absence is inferred.
- **Exam Day timing:** The own-scope projection includes existing `started_at` and `closed_at` timestamps. Before start, the page shows Scheduled start/Scheduled end without a countdown. While `in_progress`, it shows actual Started at/Expected end and session status, but no numeric countdown, even when the expected end is far away. The synchronized server sample can disclose that the effective end passed while the session remains open; it never closes the session or changes attendance. After completion, the page shows recorded Started at/Ended at facts; missing actual timestamps read Not recorded.
- **Applicant reference:** The own `reference_code` was duplicated and mislabeled as NOA No. My Application now shows it once as Applicant No. (the legacy ApplicationShow wording); Schedule uses Applicant No. too. The source reference value and server projection did not change.
- **Exercised evidence:** `ApplicantPortalInterfaceTest.php` **14 passed / 209 assertions** and the Home regression **1 passed / 18 assertions**; `ApplicantExamDayTest.php` **4 passed / 70 assertions**; ExamDayClock and Exam Day UI suites **8 passed** and **4 passed**, My Application reference test **1 passed**, and Schedule reference test **1 passed**. Scoped Pint and targeted Prettier checks passed; production Vite build passed in **55.74s** with the existing chunk-size warning. The built Exam Day chunk contains no `Time remaining` or countdown display.
- **Browser boundary:** A prior read-only GET to `http://127.0.0.1:18000/applicant/exam-day` redirected to `/applicant/login`; the earlier documented local sign-in attempt also returned to login. The user will confirm their live account display; no further login attempt or user-browser navigation was made.
- **Repository-wide checks:** `npm run check` did not produce a clean result: Vite's CI-environment guard and broad workspace diagnostics (919 errors / 52 warnings) prevented a repository-wide typecheck claim; the single new Exam Day test literal-type diagnostic was fixed afterward. The scoped ESLint invocation also reported TypeScript parser/configuration errors and existing Card `shadcn/no-restyle` warnings. The production build and focused behavior tests passed.
- **OpenSpec:** This applicant change passed strict validation. Aggregate `openspec validate --changes --strict` reported 77 changes passing and six unrelated existing failures: `institutional-admin-office-activation`, `restore-legacy-dashboards-and-reports`, `staff-authentication-and-onboarding`, `staff-preferences-and-resilient-session-expiry`, `theme-state-persistence`, and `universal-sheet-builder-augmentation`.
- **Data and access:** No reset, reseed, new demo identity, or shared-data mutation. Existing applicant/staff credentials and safe recreation notes remain in the Phase 9 demo section; no new login was created.

## Phase 14 — Examination Day Slot Switch Feedback & Modal State Synchronization (2026-10-16)

Diagnosed and resolved applicant examination day slot switching unresponsiveness on `/applicant/schedule` (and parity in `/applicant/release-schedule`):
- **Two-way modal state synchronization:** In `ReservationConfirmSheet.svelte`, marked `open = $bindable(false)` and hooked `onOpenChange={(isOpen) => { open = isOpen; if (!isOpen) onClose(); }}`. In `Schedule.svelte` and `ReleaseSchedule.svelte`, replaced one-way `open={confirmOpen}` with two-way `bind:open={confirmOpen}`. When an applicant dismissed the sheet with Close (X), Escape, or backdrop click, the parent's `confirmOpen` state was previously left `true` while the dialog primitive was closed, permanently suppressing subsequent clicks to switch slots without an error.
- **Interactive date & slot feedback:** In `Schedule.svelte` and `ReleaseSchedule.svelte`, clicking an available date on the calendar with a single alternative slot immediately triggers the switch confirmation sheet (`openSwitchConfirm(daySlots[0])`), providing instant reaction without dead clicks. Dates with multiple slots scroll the slot list into view.
- **Accessible clickable card surface & session identity:** Wrapped switch slot cards in accessible button targets displaying the session code badge (e.g., `Batch-03`, `Batch-04`), session code in confirmation rows/descriptions, and full card clickability so applicants are not restricted to hitting the small right-hand button.
- **Inertia error visibility:** Rendered inline error banner if `page.props.errors.switch` or `page.props.errors.reserve` is returned by the server.
- **Evidence:** Scoped Vitest suite `calendar-components.test.ts` **5 passed (5)** in 18s; Compose backend `ApplicantSlotSwitchTest.php` **4 passed / 34 assertions**; `npm run build` clean pass in 61s; scoped Pint clean pass; live browser verified as applicant Ghanny on `https://nexiam.dxtechph.online/applicant/schedule` with dialog re-opening across multiple clicks and session code rendering.

## Phase 13 — Privacy & Access History standard domain format & filter repair (2026-10-15)

Repaired `/applicant/access-history` filtering and adopted the canonical system list format (`SwitchableListView`, `Table.Root`, `ActiveFilterChips`, `SimplePagination`):
- **Filter & count correction:** Expanded `ApplicantAuditLogQuery::CATEGORIES` and `LABELS` to map all relevant applicant domain events (`admission.clearance.confirmed`, `admission.clearance.revoked`, `admission.document_verified`, `admission.requirement_set_initialized`, `registrar.eligibility_lookup`, `admission.attempt_corrected`, `admission.attempt_imported`, `admission.attempt_archived`, `admission.accepted_amendment_authorized`, `exam.direct_assessment_assigned`, `program.selection_declined`, `program.selection_cancelled`, `admission.access_key_reissued`, `auth.applicant_logout`). Replaced undefined key crash risks with title-cased fallback.
- **Reactive filtering & scoped counts:** Synchronized secondary filters (`actor_office`, `search`, `sort`) and category selection (`all`, `application`, `examination`, `results_release`, `clearance`, `security`). Dynamic category count badges reflect the active search/office filter base rather than static counts. Paginator preserves query parameters with `->withQueryString()`.
- **Standard domain format:** Integrated `SwitchableListView` with `'responsive'`, `'table'`, and `'cards'` modes; sortable Date & Time column (`newest`/`oldest`); clear badge indicators for categories and direction ("By you" vs "On your record"); `ActiveFilterChips` for quick filter dismissal and "Clear all filters"; responsive mobile disclosure trigger for secondary filters (`Filters (N)`); standard empty state distinguishing uninitialized history from filtered-out results.
- **Bulk selection omission:** Personal privacy access history is an immutable, read-only audit log. Bulk select / row actions are intentionally omitted as there are no permissible applicant mutations on compliance records.
- **Evidence:** Scoped Pest suite `ApplicantAccessHistoryTest` + `ApplicantMessagingProjectionTest` **16 passed / 657 assertions** in Compose; `npm run build` passed (**61.25s**); `vendor/bin/pint --dirty --format agent` clean.


## Clerk displayed in applicant shell — diagnostic finding (2026-10-15)

- Live Compose browser: `registrar.clerk@nexiam.test` / `password` signed in through `/login` and reached `/staff` with the Registrar dashboard. Opening `/applicant/portal` in that same authenticated session rendered `APPLICANT MENU`, only Public policies / Announcements / FAQs, the clerk's name, and “No application found for this account.” An executable browser assertion verified that combination; screenshot `/tmp/omp-sshots-15a6c0eb49dbfcf2.webp`.
- Cause of the rendered mismatch: `ApplicantPortalController::dashboard()` renders `Applicant/Portal` with `page_state = empty` when its applicant projection is null. `ApplicantNavigationBuilder::for()` returns no navigation for a user without an applicant account; `ApplicantLayout.svelte` then adds the three public links. An empty applicant projection is not sufficient evidence that the principal belongs in the applicant shell.
- The founder's original post-login destination cause remains unverified. `CompleteStaffAuthentication::handle()` honors `url.intended`; a stale applicant destination is a candidate, not a proven original-session fact.
- **Repair delivered under amended authority (2026-10-19):** [`staff-applicant-portal-boundary`](../staff-applicant-portal-boundary/HANDOFF.md) now clears saved intent at successful staff login/setup, redirects valid staff before applicant-dashboard projection and fences/recover stale staff tabs with the existing generation UUID. Clerk/Admin/Support remain in the same existing workspace with GF-21/CQRS authority. Focused backend and frontend regressions plus actual compiled HTTPS staff/applicant-dashboard recovery passed; genuine applicant empty/own-data behavior remains independently governed and is not replaced with staff rendering. See the owning handoff for exact proof and limits; no reset/reseed.

## Phase 11 — My QR recovery (2026-10-15)

Implementation is complete for the QR sizing, default layout, modal controls, and same-tab print interaction. Final live acceptance is **held by concurrent, unrelated staff-platform boot errors**; this is not a whole-repository or physical-printer certification. Phase 10 is unaffected.

### Changes and causes

- `DocumentBlueprintCompiler` now gives QR components explicit dimensions; the image renderer keeps square geometry. Previously, an image's `height:100%` resolved against a tall page container because its component had only `min-height`.
- The generated `AdmissionSlipSurface` v3 keeps Applicant and Office/Backup copies, separate fields/QR/footer areas, and the cutline. It removes empty QR placeholders and A4-only positioning, adjusts supported paper orientations, and removes default text-component padding. Custom Registrar sources are not replaced.
- `ApplicantQrController::print` keeps session-derived own-attempt scope and read-only GET, prefers institution-owned templates over global defaults, and respects builder versus HTML source selection. `embedded=1` suppresses toolbar/automatic printing. Screen-only preview scaling cannot override print-media margins.
- Both applicant entry points use `lib/applicant-qr-print.js`: same-origin iframe, font/image readiness, native print, afterprint cleanup, timeout/error recovery, and no popup fallback. The initial `about:blank` iframe load is ignored. PDF download no longer opens a tab.
- `ApplicantLayout` has internally scrolling QR content and pinned header/footer Close controls; the header target is 44×44 CSS pixels even with reduced base font size.
- Ordinary `ReportTemplateSeeder` creates missing defaults only. `RepairApplicantQrPassDefaultSeeder` is an explicit opt-in repair for exact known unowned/global legacy generated defaults; paper, source metadata, exact legacy builder JSON, and compiled HTML digest must match. A customized builder with a stale compiled cache is rejected without mutation.

### Exercised evidence and limits

- Original live PDF: HTTP 200, 10,081 bytes; raster reproduced the stretched QR and OpenCV decoded **zero** QR codes.
- Corrected isolated own-applicant server PDF: HTTP 200, 6,721 bytes, **one A4 page**. Raster inspection showed separate fields/QR/footer regions; OpenCV decoded **two identical locator payloads**. A native-pagination probe initially found a blank second page; screen-only CSS and default padding were corrected. Final actual `ApplicantQrController::print` HTML was captured with an own-applicant request and printed by Chromium at 390px: **one A4 page**, 78,659 bytes, both copies decoded to the same locator at **300 DPI**. This final capture used direct HttpKernel/controller invocation to avoid the unrelated broken middleware/console boot; it proves final rendering, not final live route acceptance.
- Built browser: both page and quick-modal actions invoked the loaded iframe's native print method, left **one tab**, and removed the print iframe. No staff picker or print-receipt controls appeared. Main-world print instrumentation was removed by navigation.
- Final modal checks: 390×740, 740×390, and 1440×900; after layout settled, dialog bounds stayed inside each viewport, header Close measured **44×44**, internal scrolling worked in the short viewport, and Close dismissed the dialog. Standalone 390px pass preview had `scrollWidth === 390`, square loaded QR images, and no field intersections.
- Backend before the last pagination-only correction: **15 passed / 109 assertions**, applicant print feature plus compiler suite. Final rerun could not certify the HTTP cases: direct Pest reported **10 failed / 5 passed**, all ten failures at unrelated `app/Auth/Support/StaffMfaPolicy.php` (`Unclosed '{'`); Artisan additionally failed at unrelated `routes/console.php:31` (`withoutOverlapping` requires a scheduled name). These failures are not suppressed or represented as passing.
- Final frontend: **7 passed / 2 files**, including initial blank iframe load, custom one-QR template support, loading/error/retry and cleanup. Final Vite build passed in **66s**; Pint passed; scoped design detector returned `[]`; strict OpenSpec validation passed. Existing Svelte warnings and large bundles remain; no full-suite/global-typecheck claim.
- No physical Brother/Android print service or paper scan was exercised. Final live HTTP acceptance must resume once the concurrent staff boot defects are repaired; do not alter their files from this cut.

### Demo, source repair, and safe recreation

The original shared PostgreSQL applicant records disappeared during concurrent work (Compose read-only count **0**). This cut did **not** reset/reseed shared PostgreSQL or run the guarded legacy repair there. Prior `PORT-*` credentials are historical, not current acceptance access.

Isolated demo remains in container `nexiam-qr-smoke`, port **18003**, with SQLite volume `nexiam-qr-smoke-storage` and separate `nexiam-qr-smoke-app-storage`. Applicant key **`XHM2-399J`**, birthdate **`2001-01-01`** (UI `01-01-2001`), attempt **1**, pending synthetic application. Seeded staff: **`registrar.clerk@nexiam.test` / `password`**; staff login was not exercised after the concurrent MFA change. URLs: `/applicant/login`, `/applicant/portal` → My QR, `/applicant/qr`, `/applicant/qr/print`, `/applicant/qr/print?format=pdf`, and Registrar `/setup/report-templates/admission_slip`. Shared code boot defects also affect this isolated database; isolation does not bypass authorization.

Resume the existing demo with `docker start nexiam-qr-smoke`. For a fresh isolated demo, run from `system/` only after command boot is repaired, using **new volumes** (never the shared PostgreSQL database):

```bash
docker compose run --rm --no-deps -v nexiam-qr-demo-data:/qr-smoke -e DB_CONNECTION=sqlite -e DB_DATABASE=/qr-smoke/qr-smoke.sqlite app sh -c 'touch /qr-smoke/qr-smoke.sqlite && php artisan migrate --force'
docker compose run --rm --no-deps -v nexiam-qr-demo-data:/qr-smoke -e DB_CONNECTION=sqlite -e DB_DATABASE=/qr-smoke/qr-smoke.sqlite app php -r 'require "vendor/autoload.php"; $app=require "bootstrap/app.php"; $app->make(Illuminate\Contracts\Http\Kernel::class)->bootstrap(); require "tests/Support/E2Helpers.php"; seedE2Foundation(); $s=submitSyntheticApplicant("applicant.qr-smoke@example.test", "QrSmoke"); echo $s["access_token"].PHP_EOL;'
docker compose run -d --no-deps --name nexiam-qr-demo -p 18004:8000 -v nexiam-qr-demo-data:/qr-smoke -v nexiam-qr-demo-app-storage:/var/www/html/storage -e DB_CONNECTION=sqlite -e DB_DATABASE=/qr-smoke/qr-smoke.sqlite -e SESSION_DRIVER=file -e CACHE_STORE=file -e APP_URL=http://localhost:18004 app php artisan serve --host=0.0.0.0 --port=8000 --no-reload
```

The new fixture prints its access key; birthdate is `2001-01-01`. Reuse the existing seeded demo rather than rerunning a foundation helper against a populated/shared database. The recreation commands describe the exercised isolation method, not a second clean recreation run.

For a database still holding the exact original generated default, repair explicitly after reviewing the guard:

```bash
docker compose exec -T app php artisan db:seed --class='Database\Seeders\RepairApplicantQrPassDefaultSeeder' --force
```

The command fails closed for custom/nonmatching sources. It was not run on shared PostgreSQL in this checkpoint. GET never performs this source migration.


## Phase 9 bounded implementation and acceptance — 2026-10-14 (archive/founder review pending)

The approved seven-step refinement is accepted within this bounded scope. Phase 0–8 evidence remains historical. This handoff records acceptance evidence and its limits; it does not claim full-repository readiness or live proctor-session proof.

### Implemented behavior

- Home retains its left progress line as the sole overall status indicator and links all seven step cards to single-purpose details. Applicant step labels and distinct sidebar entries follow the approved seven-step vocabulary.
- `/applicant/exam-day` is own-applicant scoped: attendance is shown only when recorded; missing attendance is not absence; submission status is omitted. A countdown is limited to actual live conduct and synchronized server time; direct assessment has no fictitious timer. Help opens the existing Messages office composer with an editable allowlisted draft; no message was sent and no extension was granted.
- `/applicant/exam-scoring` exposes source-backed status/attribution only, with no score values in the applicant payload.
- Release scheduling now uses `/applicant/release-schedule` and `/applicant/release-schedule/reserve`, retaining internal names `applicant.consultation` and `applicant.consultation.reserve` for immutable communication-template bindings. The old `/applicant/consultation` URI is removed without an alias. Known own-applicant in-app schedule/reserved action URLs are canonicalized at projection without rewriting stored payloads. Previously delivered email URLs cannot be retroactively changed.
- `/applicant/release-day` keeps appointment and completion separate and exposes result/program-choice actions independently under their existing rules. The canonical official result PDF remains unchanged.
- `/applicant/admission-clearance` is own-scope and read-only, shares the Home Step 7 clearance projection, shows the latest clearance receipt separately from historical sheet issue, and does not infer external enrollment.

### Acceptance evidence

- Backend: Home/navigation/messaging **25 passed / 755 assertions**; Exam Day/Release Day/Clearance **15 passed / 221 assertions**; Scoring **3 passed / 60 assertions**; release-booking focused rerun `--filter='open reservation'` **2 passed / 48 assertions**. These are focused runs, not a full-suite run.
- Frontend: **33 passed across 7 files**. Final Vite build passed in **78.43s**; strict OpenSpec validation passed. Scoped Pint passed on the owned PHP files. The obsolete assertion was removed after an initial release-booking flow run reported **18 passed**; the whole flow was not rerun, so that earlier count is retained as history, not a clean final whole-flow result.
- Browser: existing completed-F2F attempt `APP-2026-00006`; all seven Home detail links returned **200** on desktop. Current pages had `scrollWidth === 390` at 390px with no horizontal overflow. The full local schedule month matched Exam Day's October 1, 2026, 9:33 AM–12:03 PM instants. Release Schedule showed no appointment while Release Day showed the completed encounter and independently eligible Result and Program Choice actions. Scoring displayed actual recorder/finalizer and time metadata with no scores; Exam Day showed own present attendance/time and no submission status; Admission Clearance showed six applicant-safe requirements. The canonical official PDF remained unchanged.
- Help: the existing Guidance reason preset opened an editable draft; Review → Edit preserved the captured body. `Inertia.replace` left the URL at `?group=offices` through a subsequent successful messaging XHR. No message POST occurred; the draft was cancelled without Send.
- Reviewer fixes and runtime regressions were addressed: latest clearance receipt determines current status, retained sheet issue remains separate, the applicant read-vs-write program-choice boundary is respected, and stale/delayed timer samples do not overstate precision. Scoped review reported no remaining findings. This is not a broad repository security review.
- Timer limit: deterministic tests/fixtures cover live-state rules, stale/delayed samples and session-wide extension behavior, but browser evidence used completed sessions; live proctor conduct is not claimed.
- The final environment-bypass global check reported **431 errors / 866 warnings** and is not clean. A scoped diagnostic scan found no `ERROR` markers in the owned Applicant pages, `applicant-exam-clock`, `OfficeInquiryWorkspace`, or applicant frontend tests. This is not a full-repository or full-suite green claim.
- No OMR/staff behavior or database migrations changed. No reset, reseed, recreate, commit, archive, or full-suite run was performed. Optional admission slip remains deferred.

### Existing demo access and reproduction boundary

Use the existing documented applicant access keys and birthdate `2003-09-25`; no new credentials or seed identities were created:

| Existing local scenario | Access key | Existing attempt/state reported |
|---|---|---|
| Online result | `PORT-ONLN` | `APP-2026-00005`; released online |
| F2F result | `PORT-F2F2` | `APP-2026-00006`; completed encounter |
| Guidance default | `PORT-DEFL` | `APP-2026-00007`; default program choice |

These are existing workspace records, not a claim that a clean reset was run or that the displayed sessions are live. Login is `/applicant/login`. Existing historical clean-database recreation command (not run for this checkpoint; do not run against the active/shared workspace):

```bash
cd system
docker compose exec -T app php artisan foundation:reset --force
```

Feature URLs: `/applicant/portal`, `/applicant/application/{own-attempt}`, `/applicant/schedule`, `/applicant/exam-day`, `/applicant/exam-scoring`, `/applicant/release-schedule`, `/applicant/release-day`, `/applicant/results`, `/applicant/program-choice`, `/applicant/admission-clearance`, and `/applicant/admission-support`.

- Bounded Phase 9 acceptance is complete. Do not reset/reseed the active workspace. Archive/founder review is still pending; no archive or commit was made.


## Phase 8 founder cut — 2026-10-14 (delivered; historical)

- **Home:** keep the applicant portal home free of hero/marketing content and score details. Results have a dedicated destination using the same active Result Sheet template for online and F2F applicants after the encounter is completed.
- **F2F results:** remain unavailable until the Day of Release encounter is completed (`AttemptConsultationStatus::isAdvised`); then the applicant can view and download the official result. Online results are available after release.
- **Admission slip:** optional and deferred. Guidance/Admin own the future builder decision; this cut does not add a slip page or link.
- **Counselor/model signals:** any TabPFN/TabFM compatibility signal shown to applicants must carry the explicit expert-advisory warning; it is not an admission decision.
- **Personal audit history:** searchable/filterable events must be restricted to the applicant's own target record and must not expose payloads.
- **Schedule:** retain the existing detail-and-booking interaction, with complete human-readable dates. Do not add a floating action rail.
- **Evidence status:** bounded Results/Home/schedule, scoped terminology, model privacy boundary, and personal audit behavior were exercised as recorded below. Evidence limits remain explicit: model insights were unavailable and not surfaced; audit browser evidence covered own records plus Examination/Guidance filters, not every category; global npm check is not clean. No full-suite claim.
 
## Supplied acceptance evidence — 2026-10-14

- Combined backend after formatting: **25 passed / 420 assertions** across four owned files. The separate audit rerun after the outer allowlist correction passed **5 / 85 assertions**.
- Strict OpenSpec validation passed. Scoped Pint passed after formatting only the owned PHP files.
- Final copy Vite build passed in **58.95s** after type edits. Latest `npm check` with `LARAVEL_BYPASS_ENV_CHECK=1` completed with **452 errors / 855 warnings** globally. A scoped scan found no errors in the six owned pages (Portal, Schedule, Consultation, Results, ProgramChoice, AccessHistory); global errors are not represented as a clean check.
- Real PostgreSQL demo `APP-2026-00006`, F2F encounter completed: applicant Home remained score-free and linked to Results; encounter-completed labels rendered. Results displayed **Download PDF** and **Print Official Result Sheet**, both using the canonical PDF; download returned **200 `application/pdf`**, `%PDF`, **221122 bytes**. No page errors.
- Mobile Schedule at 390px displayed the full October 2026 month and complete date/time **October 1, 2026, 1:33 AM–4:03 AM**, with no duplicate floating rail or horizontal overflow.
- Mobile own-target audit showed **18 events**; Examination filter showed **2 events**, and Guidance filter was exercised; no horizontal overflow at 390px. Backend/frontend acceptance passed; browser filter evidence is scoped to the reported filters.
- Scoped terminology grep found no “advising” in the six owned applicant pages. The live model was unavailable; held/privacy unit coverage passed and unavailable insights were truthfully not surfaced. No live model behavior is claimed.
- No reset, reseed, commit, or full-suite run. The full suite was not a gate for this bounded cut. The applicant cut is delivered with the evidence limits above; unrelated global diagnostics and unavailable live-model insights are not represented as feature failures.

## Historical checkpoint and credentials

The following credentials, seed state, and command are carried forward from the earlier checkpoint as historical reference only. They are not instructions to rerun a reset or evidence that the current founder cut is accepted.

## Historical implementation checkpoint

The following implementation notes describe the earlier checkpoint and are retained as history, not as claims that they satisfy the 2026-10-14 founder cut.

- Status-spine hub at `/applicant/portal`: server-projected journey spine — Submitted → Review → Exam → Results → Consultation → Program choice → Enrolling → Enrolled; `✓ done · ◐ current · ○ upcoming · ⚠ action · ✦ auto`; stage actions and quick links.
- Earlier results placement: online scores inline; F2F scores withheld pending consultation. This prospective rule is superseded: use a dedicated Results destination, and unlock F2F after encounter completion.
- Guidance default ✦: earlier note described `pending_acknowledgement` as active ("No action needed") with optional **This is my choice** acknowledgement.
- My Application: earlier note described a read-only own-scope page with correction prompt gated on `needs_correction`.
- Applicant shell: earlier note described server-authorized nav, breadcrumbs, document titles, and NexiDock.
- Shared reservation UX: earlier note described `ReservationSlotList` + `ReservationConfirmSheet` on Schedule and Consultation.
- Landing: earlier note described active-season badge, 5-step process strip, and 3 CTAs. Public `/` is now owned by `institutional-public-experience`.
- Login: earlier note described landing on `/applicant/portal` instead of Schedule.

- **Public landing ownership:** `/` is now the institution-first surface documented in `openspec/changes/institutional-public-experience/`; the legacy process-strip notes below are historical baseline only.

## Temporary login default (2026-08-15)

Historical login default from the 2026-08-15 checkpoint: **`PORT-DEFL` · `2003-09-25`** (released online + consultation booked + Guidance default ✦ with optional ack); default was described as local/testing-only.

## Historical demo credentials (all birthdate `2003-09-25`)

| Historical scenario | Access key | Historical expected view |
|---|---|---|
| Released online | `PORT-ONLN` | Full spine; earlier checkpoint showed Results DONE with released score profile inline; consultation booked |
| Released f2f | `PORT-F2F2` | Earlier checkpoint showed Results NEEDS ACTION — claim at consultation; this is historical, not current unlock policy |
| Guidance default ✦ | `PORT-DEFL` | Program choice AUTO — "set by Guidance · projection active" + optional This-is-my-choice |
| Accepted (existing) | `DEMO-ACPT` | Spine through Review; exam reservation states |
| Pending (existing) | `DEMO-PEND` | Spine through Submitted/Review current |

## Seed / recreate

Historical seed/recreate note (not to be rerun for this task; never reset the database):

```bash
cd system
docker compose exec -T app php artisan foundation:reset --force
```

Historical note: `DatabaseSeeder` → `ApplicantPortalDemoSeeder` (described as idempotent; distinct identities/rooms per journey; pinned access keys; released via the real `ReleaseResult` action with mode).

Historical expected starting state: the earlier note described a fresh DB with three released demo applicants, each with exam seat + mode-specific released result, and the ✦ applicant with an advised default selection reserving quota. This is not a current-state assertion.

## Historical URLs and current route contract

Earlier checkpoint URLs (not evidence that the current cut is accepted):
- `/applicant/login` → `/applicant/portal`
- `/applicant/applications/{attempt}` (My Application)
- `/applicant/schedule` · `/applicant/consultation`
- `/applicant/program-choice`
- `/notifications`

Current cut destinations exercised: `/applicant/results` and `/applicant/results/pdf` (completed F2F in supplied browser evidence; same active template contract for online and eligible post-encounter F2F); `/applicant/access-history` (own-target audit, partial filter evidence); existing schedule detail and booking at `/applicant/schedule`. See the scoped evidence above; full audit-category/terminology acceptance remains pending.

## Historical verification (not acceptance evidence for the current cut)

- Earlier Pest note: `tests/Feature/Applicant/ApplicantPortalInterfaceTest.php` (9 tests: empty/needs_correction/online/f2f/dismissed/auto-default/stage-order/own-scope/nav) + `ApplicantAccessTest` updated (login lands on hub).
- Earlier Vitest note: `tests/frontend/applicant-portal.test.ts` (8 tests: stage order/statuses, mode serialization, ✦ contract, slot states, nav).
- Earlier browser note (mobile 390px + desktop 1280px): landing badge+strip; hub spine for three demo keys; old F2F blocking behavior; ✦ card; My Application + breadcrumbs; nav 8 items; no horizontal overflow; zero console errors. This evidence predates and does not accept the current founder cut.

## Deferred and excluded

- Admission slip: optional and deferred to a future builder decision owned by Guidance/Admin; no page/link in this cut.
- Missed-exam/reassignment policy — separate parity item.
- Notification delivery outbox — parked DEFERRED change.

## Landing baseline — superseded by institutional public experience (2026-08-17)

The public `/` page was previously a port of legacy `Home/Index.svelte` (one-screener hero, season badge, institution eyebrow, Admissions CTA, and 5-phase process strip). That baseline remains recorded for traceability; it is not the current public composition.

- **Applicant sign in** → `/applicant/login` (D-085 access key + birthdate)
- **Staff sign in** → `/login`
- **Auth-aware portal pill** in the header: staff → `/staff` ("Staff Portal"), applicant → `/applicant/portal` ("View Portal"), guests → Login
- Access-key hint copy under the CTAs

The earlier landing checkpoint recorded this command as its fresh-seed procedure. It is retained as historical reference only and is not an instruction for this cut:

```bash
cd system
docker compose exec -T app php artisan foundation:reset --force
```

### Files

- `resources/js/Pages/Home.svelte` (rewrite)
- `resources/js/Layouts/HomeLayout.svelte` (new — legacy `HomeLayout` port)
- `resources/js/Components/blocks/ProcessFlow.svelte` (new — legacy block port)
- `resources/css/app.css` + `package.json` (`tw-animate-css` — activates `animate-in` utilities already referenced by kit components)
- `tests/Feature/FoundationHealthTest.php` (seeded `activeSeason` payload assertion)
 
## Phase 10 — Mixed-modality scheduling & applicant slot reallocation (Pure Rule)

### Delivered Capabilities

- **Status-bound cutoff:** Draft assignments are tentative and switchable. Published status locks switching; if staff unpublishes back to draft, switching naturally resumes. This adds zero columns and uses zero origin conditionals.
- **Dual-domain symmetry:** Exam Scheduling uses `ChangeApplicantExamSlot`, `SwitchExamSlotRequest`, and `POST /applicant/schedule/switch`. Release Day / Consultation Scheduling uses `ChangeApplicantConsultationSlot`, `SwitchConsultationSlotRequest`, and `POST /applicant/release-schedule/switch`.
- **Sorted session lock ordering:** `ReassignApplicantExamSession` and `ReassignApplicantConsultationSession` use sorted session lock ordering, eliminating deadlocks with applicant moves and cohort distribution.
- **Consultation calendar query alignment:** `ApplicantConsultationCalendar::openSessions` queries `STATUS_DRAFT`.
- **Minimalist calendar UI:** `CalendarViewToggle.svelte` provides a Month vs Strip toggle; `MonthGrid.svelte` is a compact seven-column month grid with indicator dots and zero horizontal overflow at 320px and 390px; `DateStrip.svelte` provides a horizontal day-pills carousel.
- **Tentative appointment card:** Includes a Guidance inquiry link to `route('applicant.admission-support', ['group' => 'offices'])`.
- **Audit registration:** `exam.slot_switched` and `consultation.slot_switched` are registered in `ApplicantAuditLogQuery` and `AuditLogEventCatalog`.

### Verified Evidence

- Backend Pest: `tests/Feature/Examination/ApplicantSlotSwitchTest.php` — **4 passed / 34 assertions**.
- Frontend Vitest: `tests/frontend/calendar-components.test.ts` — **3 passed / 3 assertions**.
- Pint passed cleanly with zero formatting issues.

### Seed & Recreation

- Command: `php artisan test tests/Feature/Examination/ApplicantSlotSwitchTest.php`
- Feature URLs: `/applicant/schedule`, `/applicant/release-schedule`, and `/applicant/admission-support?group=offices`.
- Login: `/applicant/login` with an applicant access key and birthdate `2001-01-01`.

## Phase 12 — Applicant Login Polish: Demo Account Chooser Removal & Clean Manual Authentication Entry

### Delivered Capabilities

- **Removed Demo Persona Access Chooser:** Removed the `{#if demo?.portals?.length} ... {/if}` button-based demo persona selector from `system/resources/js/Pages/Applicant/Login.svelte`. The applicant login interface now presents a clean, authentic authentication form without shortcut buttons (`PORT-ONLN`, `PORT-F2F2`, `PORT-DEFL`).
- **Blank Initial Input Display:** Initialized `birthdateInput = $state('')` and `form.access_key = ''`, avoiding pre-populating applicant fields with default credentials while preserving saved-key (`localStorage`) restoration, URL fragment `#k=...` prefill, and intake submission flash redirect prefill.
- **Preserved Compatibility:** The backend Inertia prop `demo.access_key` in `ApplicantPortalController::loginForm` remains intact for backward compatibility and test assertions.
- **Verified Demo Credentials Preserved:** Fictional testing accounts and pipeline cases remain available for capstone adviser demonstration:
  - **Mika Santos** (`icat.mika@nexiam.test`): Access Key `FCKS-VPJ6`, Birthdate `2005-02-14` (Direct assessment scores + TabFM benchmark results)
  - **Rhea Santos** (Intake Review Case): Access Key `Q7G2-Y38D`, Birthdate `2003-01-01` (Needs Correction status for Registrar review demo)
  - **Robin Reyes** (Intake Review Case): Access Key `8728-R7VS`, Birthdate `2003-01-01` (Pending status)
  - **Rowan Mendoza** (Intake Review Case): Access Key `4G6A-66BU`, Birthdate `2003-01-01` (Pending status)
  - **Demo Accepted**: Access Key `DEMO-ACPT`, Birthdate `2003-09-25`
  - **Demo Pending**: Access Key `DEMO-PEND`, Birthdate `2003-09-25`

### Verified Evidence

- **Frontend Unit Test:** `tests/frontend/applicant-login.test.ts` — **2 passed**.
- **Full Applicant Vitest Suite:** 13 test files / **66 passed**.
- **Backend Pest:** `tests/Feature/Admission/ApplicantAccessTest.php` — **10 passed / 132 assertions**.
- **Production Build:** Vite built in 1m 6s with zero errors.
- **Pint:** Clean pass on all modified PHP files.
## Initial reservation calendar parity follow-up (2026-10-16)

### Change

- The initial exam reservation and Release Day appointment views now share `ApplicantScheduleCalendar.svelte` with the existing switch flows. It composes `CalendarViewToggle`, `MonthGrid`, and `DateStrip`; the initial reservation view starts in Strip, while the existing switch view retains Month as its default.
- Initial booking slot cards now show only the selected date. The existing `ReservationSlotList` and explicit confirmation action remain. Date selection, month state, and HTTP commands stay in the owning pages.
- Corrected `MonthGrid.svelte` to the Monday-first layout already specified in Phase 10. Month remains seven columns.

### Verification

- `npm test -- tests/frontend/calendar-components.test.ts` — **7 passed**.
- `npm run build` — passed in **1m 1s**. Existing Svelte warnings in unrelated pages and the large-chunk warning remain.
- `npm exec prettier -- --check resources/js/Components/applicant/ApplicantScheduleCalendar.svelte resources/js/Components/applicant/MonthGrid.svelte resources/js/Pages/Applicant/Schedule.svelte resources/js/Pages/Applicant/ReleaseSchedule.svelte tests/frontend/calendar-components.test.ts` — passed.
- `npm exec eslint -- resources/js/Components/applicant/ApplicantScheduleCalendar.svelte resources/js/Components/applicant/MonthGrid.svelte resources/js/Pages/Applicant/Schedule.svelte resources/js/Pages/Applicant/ReleaseSchedule.svelte --quiet` — passed with no errors. Existing design-system warnings were excluded by `--quiet`.
- `npm run check` remains a repository-wide failure: the CI environment blocks the Vite HMR config used by `svelte-check`, and the run reports 918 TypeScript/Svelte errors and 52 warnings across 514 files. No clean global type-check claim.
- Headless Chromium loaded `/applicant/login` at 390×844 with no browser errors. The documented `DEMO-ACPT` credential was reported temporarily locked; no retry, reset/reseed, authenticated schedule navigation, or reservation POST occurred. This does not count as browser acceptance for the changed booking view. The 10.7 browser/seed acceptance task remains unchecked.

### Demo state and limits

- Feature URLs: `/applicant/schedule` and `/applicant/release-schedule`.
- Existing applicant demo credentials and safe recreation notes remain in this HANDOFF. No new seed identity or login was added. The current locked-login result means a clickable initial-reservation browser state was not verified; do not reset the shared database to recreate it.

## Phase 19 — release reservation and switching QA — 2026-10-20

The shared slot list maps the selected room to `venue`; the release confirmation now reads that presentation value instead of saying “the assigned room.” Added calendar regressions cover initial reservation venue, tentative current appointment, explicit switch payload/current assignment version, dismissal/reopening, no alternatives and publication hiding switching. The final combined frontend run passed **45 tests / 7 files**, including all10 calendar cases.

Compiled **synthetic, write-disabled browser replay**, not live applicant acceptance: desktop1440px/mobile390px tentative date/venue, alternative-date calendar, current/new appointment confirmation, Back→reopen, published official label with no Switch Slot, and initial selected-venue confirmation. No horizontal overflow at390px. Fixtures explicitly displayed SYNTHETIC-UI-QA and synthetic office names; initial replay omitted a server-provided date field and duplicated a time, then was corrected to the actual calendar-query shape before final inspection. No application fix was inferred from that replay-only fixture omission.

Live `/applicant/release-schedule` acceptance is blocked by the concurrently referenced missing `App\Assessment\Support\IndividualScoringReadiness`. The existing login also exposes a malformed DOB pattern (`[0-9]4` instead of a four-digit quantifier); neither concurrent path was edited. Preserve these as separate recovery gaps, not evidence of a successful live reserve/switch. No applicant/session/publication/notification domain write or reset was performed.

Existing isolated runtime: `docker start nexiam-exam-change-demo`, separate SQLite/storage volumes; applicant `6GTF-UZP9` / `2001-01-01`, staff `guidance.counselor@nexiam.test` / `password`. Those credentials are historical fixture values, not a current successful applicant-login claim. Paths `/applicant/release-schedule`, `/notifications`. Do not reseed/reset shared data to recover acceptance. Initial full Vite build passed2m5s; later full build is blocked by concurrent PrintBatch syntax, while final requested-surface smoke build passed. Public/shared assets remain unchanged.
