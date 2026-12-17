# Handoff: Release Day Session Monitoring & Walk-In Readiness

## 1. Demo credentials

| Persona | Email | Password | Use |
|---|---|---|---|
| Guidance Counselor | `guidance.counselor@nexiam.test` | `password` | Release Day dashboard, scheduling list, applicant lookup, advising workspace |
| Applicant portal | Not provided by this slice | — | Applicant records are staff-side fixtures; the seeded contact emails below are not portal credentials |

The seeded lookup examples are Pedro Penduko (`cons.walkin@nexiam.test`) and Ana Bautista (`cons.noprint@nexiam.test`). Search by name or the current attempt reference; no applicant sign-in is needed to verify this staff-only flow.

## 2. Recreate and seed

Use the Compose runtime from `system/`. On a disposable database, apply migrations and seed only the required baseline and consultation fixtures:

```bash
cd system
docker compose up -d app
docker compose exec -T app php artisan migrate --force --no-interaction
docker compose exec -T app php artisan db:seed --class=ProductionBaselineSeeder --force --no-interaction
docker compose exec -T app php artisan db:seed --class=ConsultationDemoSeeder --force --no-interaction
```

Do not use `migrate:fresh` or `foundation:reset` against shared data. No reset was run for this handoff. `ConsultationDemoSeeder` is idempotent when `CONS-TODAY-01` already exists.

## 3. Expected starting state and URLs

- Sign in as the Guidance Counselor and open `http://localhost:18000/consultation`.
- `CONS-TODAY-01` remains in today's schedule. The current demo has Juan Dela Cruz waiting and Maria Santos already advised.
- `CONS-FUTURE-01` is published for five days after seeding, has Enrique Gil assigned, and appears only after expanding **Other Release Day sessions**. **View roster** opens the existing authorized roster; it does not start or mutate the session. On this Compose instance the observed roster URL was `/consultation/sessions/2`; use the disclosure link after reseeding because database IDs may differ.
- `CONS-DRAFT-01` remains a draft and is excluded from the active-session disclosure.
- Pedro Penduko has a prepared current result and confirmed print receipt, no active appointment, and `Ready for Release Day`. Ana Bautista has a prepared result but no current print receipt and shows `Needs Result Sheet Print`.
- Use **Quick Lookup & Scanner → Manual Search** to find `APP-2026-00006` (Pedro in the observed database). Manual Search focuses **Search accepted examinees**; the result keeps its existing advising eligibility and shows `Ready for Release Day`.
- The sidebar remains under **Release of Results** and uses **Release Day** / **Release Day Scheduling**. Guidance advising breadcrumbs use `Release Day > Release Day session > <applicant reference>` when opened with a session context. Internal `/consultation/...` routes are intentionally unchanged.
- Release Day Scheduling: `http://localhost:18000/consultation/sessions`
- Existing advising workspace: `http://localhost:18000/consultation/applicants/{attempt}`; roster context adds `?session_id={session}`.

## 4. Implementation boundary

- `ReleaseDaySessionMonitoringQuery` is a bounded, institution/active-cycle-scoped read projection for active published/in-progress sessions outside today; it uses the existing roster route and does not grant lifecycle authority.
- `ConsultationDashboardQuery` batches readiness from the current prepared `ResultDocument` pointer and current confirmed print receipts. Print-job completion and legacy `result_printed_at` alone do not produce readiness.
- `ApplicantLookupDialog.svelte` now binds its manual-search focus target through the shared `Input` component's bindable DOM `ref`, not the component instance. A consumer test reproduces the prior `focus is not a function` error and verifies the named input receives focus.
- No schema or route changes. No session start, status, schedule, appointment, result, or print mutation is part of this change. FR-085 decision-support content remains owned by E2-S29 and was not changed.

## 5. Verification evidence

- `DirectConsultationTest.php`: **15 passed, 1 skipped, 127 assertions**; includes no-appointment readiness, current-print evidence, cycle/institution scope, denied access, and future-session read-only visibility.
- `DepartmentReferralLifecycleTest.php` filtered dashboard regression: **1 passed, 5 assertions**.
- `StaffNavigationTest.php`: **12 passed, 150 assertions**; the existing scheduling-label expectation now matches `Release Day Scheduling`.
- Focused Vitest: **3 passed** across `applicant-lookup-dialog.test.ts` and `release-day-dashboard.test.ts`; the lookup-focus regression failed before the `bind:ref` fix and passed after it.
- Targeted advising breadcrumb cases in `simple-online-consultation.test.ts` passed. An earlier full-file attempt also had two existing failures (`Add BSIT to the advised pool` missing); the corrected breadcrumb expectation was verified by targeted tests, not by a later full-file rerun.
- Scoped Pint passed for the changed PHP files. Prettier passed for the new lookup test; the earlier whole-file check reported formatting drift in four existing frontend files, so no broad restyle was applied. The initial component lint reported seven unused imports/arguments and existing styling warnings; unused symbols were removed and the final error-only ESLint check passed. No unrelated class restyle was attempted.
- `npm run build`: passed in **1m 6s**; Vite emitted the existing large-chunk warning.
- Compose browser smoke at 1440px showed the expanded future-session disclosure, `CONS-FUTURE-01`, and both truthful walk-in badges. The existing roster showed Enrique Gil with status **Published** and the scheduled time; no start action was used. Direct lookup returned Pedro with `Ready for Release Day`, and Manual Search showed the input focused. The advising breadcrumb showed `Release Day > Release Day session > APP-2026-00009`; no page errors remained after the focus fix.
- The earlier 390px browser check measured document/body widths of **390px** with no horizontal overflow; mobile disclosure and breadcrumb were inspected.

## 6. Environment caveats

- The default `docker compose exec -T app php artisan db:seed --force --no-interaction` attempt failed during unrelated `OmrDemoSeeder` work at PostgreSQL constraint `omr_questions_physical_identity_all_or_none`. It partially seeded baseline data; targeted `ProductionBaselineSeeder` and `ConsultationDemoSeeder` then succeeded. No database reset was performed.
- `AdmissionSupportWorkflowTest.php --filter='consultation dashboard groups schedule by session with stats'` failed in OMR fixture setup before assertions on the same physical-identity constraint; it does not exercise this change.
- No full Pest or Vitest suite result is claimed.

## 7. Public host status

- The first public probe showed the old dashboard asset `Dashboard-QmVl0LqK.js`, which lacked both Release Day strings. After the local public-ispsc rollout, a cache-busted public manifest and bundle GET returned **200** for `assets/Dashboard-Ce1-f9Vx.js`, containing `Other Release Day sessions` and `Ready for Release Day`. The asset set was built from commit `3724900e`, copied into the shared `/tmp/nexiam-kit-shipping-build-O1gu6BhI` mount, and the `public-ispsc-app` container restarted healthy on `127.0.0.1:18155`; old hashed assets were retained for cached clients.
- The addition is a collapsed `Other Release Day sessions` disclosure on `/consultation`, not a new sidebar `Waitlist` item. The walk-in queue remains on that page, and the disclosure renders only when qualifying active-cycle/institution sessions outside today exist.
- No database migration, seed, reset, or applicant-domain mutation was performed during this rollout. The public app uses the separate `nexiam_public_ispsc_20261016` database.
- The public asset rollout used the local Compose `public-ispsc-app` service, not Dokploy or production. An unauthenticated `/consultation` request redirects to login; the synthetic Guidance login reached the required 2FA challenge. No 2FA/recovery code was supplied or attempted, so the public bundle is verified but the authenticated public dashboard has not been visually inspected. `docs/HANDOFF-TEAMMATE.md:108` still blocks production push/deploy from this workspace.
- A read-only aggregate against the public test database found one published session in the active cycle (`SYN-INST-001` / `SYN-CYCLE-2026`) scheduled for 2026-10-19, outside today; no applicant rows were queried. It should satisfy the disclosure filter for a Guidance account scoped to that institution/cycle.

## 8. Slice 2 — Pending Release Sidebar Swap, Early Session Open, Range Display & Conditional Print (2026-10-17)

### Delivered behavior
- **Right Sidebar #1 — `Pending Release Sessions` (Closest First):** Moved upcoming `published` sessions scheduled outside today into the primary Right Sidebar panel (`Consultation/Dashboard.svelte`) with search, `SortDropdown`, pagination, and expandable per-session applicant dropdowns so staff can either start advising an early arrival directly (`/consultation/applicants/{attempt}?session_id={session}`) or open the entire session for today.
- **Open Session Early for Today (`POST /consultation/sessions/{session}/open`):** Added `App\Consultation\Actions\StartConsultationSession` and `ConsultationSessionController::open` (`consultation.sessions.open`), gated by `guidance.consultation.decide` or `guidance.consultation.plan` within the actor's institution/cycle scope. Confirming **Open for Today** transitions `published` → `in_progress` under `lockForUpdate()` + `expected_version`, preserves `scheduled_at` for audit accuracy, records `consultation.session.opened`, and moves the session into the Left Column's active schedule (`today_schedule`).
- **Range-Based Active Schedule & Free Switching:** `ConsultationDashboardQuery` and `ReleaseDaySessionMonitoringQuery` project `time_range` (e.g., `08:00 AM – 09:30 AM`) and `is_opened_early`. Staff can freely switch across all of today's scheduled range tabs and any early-opened `in_progress` session.
- **Right Sidebar #2 — `Results Not Printed Yet & Walk-Ins` & Conditional Print Action:** Reframed the unscheduled result-ready pool with `All | Needs Print | Printed` filter pills. Across all three dashboard surfaces (Active Schedule cards, Pending Release inner rows, and Unprinted/Walk-In rows), `<PrintDocumentsSlot>` renders only when `release_day_readiness === 'needs_print'`; when `release_day_readiness === 'ready'` (already confirmed printed), a subtle `Printed` / `Ready for Release Day` badge with `CheckCircle2` is shown without print-button clutter.

### Verification evidence
- `DirectConsultationTest.php`: **16 passed, 1 skipped (162 assertions)**, including `Pending Release Sessions projects inner applicant readiness and time range and can be opened early onto today schedule` (**35 assertions**).
- `tests/frontend/release-day-dashboard.test.ts`: **2 passed (2)**.
- Scoped Pint (`./vendor/bin/pint --dirty --format agent`): **passed**.
- Production Vite build (`npm run build`): **passed in 1m 12s**.
- OpenSpec validation (`openspec validate release-day-session-monitoring-and-readiness --strict`): **valid**.
- Chromium browser smoke (`http://localhost:18000/consultation` as `guidance.counselor@nexiam.test`): verified `Pending Release Sessions`, `Results Not Printed Yet & Walk-Ins`, the `Open Session on Today's Release Day Board?` confirmation dialog at 1440×900, and 390×844 mobile viewport (`scrollWidth === 390`, `bodyScrollWidth === 390`, 0px horizontal overflow).

## 9. Independent sidebar scrolling and Pending Release disclosure (2026-10-18)

- Preserved the existing board, queue order, filters, native session-roster disclosures and mobile tabs. Right-hand queues now share one named, focusable, viewport-bounded vertical scroll area with contained overscroll, reserved scrollbar space and desktop sticky positioning. No nested roster scrollers.
- Pending Release Sessions starts expanded. **Hide / Show** retains the title/count and preserves the mounted panel's search, sort, pagination and roster state; it does not request data or mutate a session. Scope, printing, early-open and advising boundaries are unchanged.
- Reuse §1's Guidance login (`guidance.counselor@nexiam.test` / `password`), §2's disposable-only Compose recreation commands and `/consultation`; no reset, seed, migration, appointment or session write was performed. Staff-only refinement; no applicant login required. Existing live fixtures currently expose two pending sessions, two walk-ins and one re-advising candidate, with no session scheduled on the current date. Relative demo dates in §3 are historical, not current assertions.
- Before: the actual sidebar measured **1,005px**, `overflow-y: visible`. Compiled Chromium after: desktop 1440×900 sidebar **788px** with **1,042px** content and `overflow-y: auto`, `position: sticky`. A real wheel gesture moved sidebar scroll **0 → 150px** while main scroll remained **280px**. Short desktop 1440×600 constrained it to **488px**.
- Browser Hide → keyboard Enter on Show preserved `CONS-FUTURE` search. At 390×844, opening both existing rosters produced **647px** content inside a **591px** scroll area; document width stayed **390px**. Hide/Show, Walk-In tab and Schedule hiding the queues worked. Desktop/short/mobile screenshots inspected; no browser errors observed.
- `npm run test -- tests/frontend/release-day-dashboard.test.ts`: **2 passed**, including added search and collapsed-roster state-retention assertions. `npm run build`: **passed, 1m 22s** (existing chunk-size warning). Strict OpenSpec validation passed; scoped Impeccable detector returned `[]`. The final source-only accessibility suppression explains the intentional keyboard-focusable scroll region; final Vitest rerun passed without that compiler warning.
- Scoped ESLint remains blocked by existing diagnostics: 12 in Dashboard (unused symbols, two initial assignments and mutable Map) plus existing TypeScript mock syntax parsing at test line 13. No full-suite/lint-clean claim or unrelated cleanup.
- Compiled assets also copied additively into the existing `system/storage/app/nexiam-public-build` bind used by local HTTPS/public test apps, retaining older hashed assets; HTTPS-test manifest returned HTTP **200**. Authenticated visual proof is the normal Compose app, not the public host. No production deployment performed.

## 10. Draft-assigned applicants stay pending until publication (2026-10-19)

Founder correction: tentative assignment is not a published schedule. The lower **Results Not Printed Yet & Walk-Ins** queue now includes accepted result-ready applicants with no active assignment or only a draft assignment. `Needs Print` / `Printed` remains independent. Draft sessions, even those dated today, stay out of the active board and upper **Pending Release Sessions** panel. Publication removes the applicant from the lower queue and places them in today's board or the non-today published-session panel.

`ConsultationDashboardQuery` preserves the existing all-assignment pending-advice total, derives the lower queue's exclusion set from active non-draft assignments, and excludes draft/cancelled sessions from the daily board. Existing referred/advised/re-advising, terminal, scope and print gates remain unchanged. `Dashboard.svelte` keeps the same layout and controls; its queue description, accessible filter and empty-state text now describe pending publication instead of claiming every candidate is unassigned. Internal payload names remain unchanged.

Verification:
- Before the correction, all four new HTTP scenarios failed because the draft-assigned applicant was absent from the lower queue.
- Focused Compose Pest: **8 passed / 123 assertions**, including **today/future × printed/unprinted** draft → actual `PublishConsultationSession` → date-appropriate group transitions, retained assignments/current document, consulted history, cycle/institution exclusion and early-open/readiness regressions.
- Command from `system/`: `docker compose exec -T app php artisan test --compact tests/Feature/Consultation/DirectConsultationTest.php --filter='draft-assigned|dashboard retains consulted|Release Day monitoring excludes|walk-in readiness|Pending Release Sessions projects'`.
- Existing frontend consumers: **2 passed** with updated accessible-control selectors. Production Vite build passed in **1m 1s** with existing unrelated compiler/chunk warnings; scoped Pint, strict OpenSpec and Impeccable detector (`[]`) passed.
- Real compiled Chromium inspection at **1440px and 390px** confirmed the existing two panels, corrected description/filter, truthful printed/unprinted rows and working mobile pending-candidate tab. Document widths matched both viewports; browser errors were empty. No session was published and no assignment or print action was performed in the browser.
- Current local fixtures have an empty draft roster; the public test projection also reported zero draft assignments. The populated draft/publication transitions were therefore exercised in isolated HTTP fixtures, not by modifying protected runtime records. No full-suite or live publication-transition claim.

Use the existing §1 Guidance staff fixture (`guidance.counselor@nexiam.test` / `password`) and §2 disposable-only seed commands. No applicant sign-in is required. On a disposable database, manually assign a result-ready applicant to a **draft** session through existing Release Day Scheduling, then open `/consultation`: they remain in the lower queue. Publish through the existing session action and refresh: today moves to the active board; another date moves to Pending Release Sessions. Both printed/unprinted candidates follow this read-only classification; the separate **printed-only automation** gate is unchanged. No reset/reseed/migration or protected-data write was run. Updated compiled assets were copied additively into the existing persistent test-app build directory, retaining older hashed assets; no production deployment.

## 11. Scheduled-first sidebar and real applicant names (2026-10-19)

- Scheduled sessions remain expanded on entry; Walk-In and Re-Advising lists now start collapsed with visible counts and Show/Hide. Their mounted search/filter state survives toggling. Mobile queue tabs open the chosen body directly.
- Desktop sidebar height now accounts for the header/statistics above it; one keyboard-accessible contained scroller remains. Applicant names wrap rather than truncate.
- Root cause of reference-only scheduled rows: `ReleaseDaySessionMonitoringQuery` selected attempts without `applicant_identity_id`, preventing eager-loaded belongs-to identity matching. Include that key and select the identity's actual required columns. Names and references remain separate; authorization, scope, printing and session lifecycle unchanged.
- Exact name assertions failed before and passed after: isolated SQLite Compose Pest **1 passed / 35 assertions**. Existing frontend consumer tests **2 passed**, covering default collapse and filter retention. Scoped Pint passed; Vite passed **1m 9s** with existing unrelated Svelte/chunk warnings; strict OpenSpec valid; scoped detector `[]`. No full-suite claim.
- Before-build live read on port18000 confirmed `Dela Cruz, Juan` plus `APP-2026-00004`, replacing the duplicate reference. That account subsequently rejected the documented password (also the dedicated online account); no account was reset. Final compiled browser checks therefore used the existing isolated `nexiam-portal-copy-smoke` runtime on port18010 with `guidance.counselor@nexiam.test` / `password`.
- Compiled desktop1440×900 showed scheduled content and both secondary bodies hidden, sidebar bottom865.5px inside the viewport. Desktop1440×600 showed a292px sidebar ending529.75px; real wheel moved sidebar245→425px while main stayed84px. Show/Hide retained `Bea` search. At390×844 the Walk-In, Re-Advising and Pending Release tabs exposed their controls; document/body widths390px. Desktop/mobile screenshots inspected. Browser diagnostics contained aborted navigation/idle-image requests, no observed JS exception.
- Isolated starting state: two advised applicants on today's board, one empty future published session, one walk-in and one re-advising candidate. Shared populated pending-session names were observed before credential rejection; isolated HTTP regression covers populated names/readiness. No applicant login required. Reuse §2 disposable-only seed commands or the existing isolated container (`docker start nexiam-portal-copy-smoke`); route `/consultation`, staff entry `/login`. No reset/reseed/migration or domain mutation performed.
- Built assets copied additively from `system/public/build/` into existing `system/storage/app/nexiam-public-build/`, retaining older hashes for local HTTPS/public test consumers. No production deployment or authenticated public acceptance claim.
