# HANDOFF — Global applicant lookup and contextual actions

## Current amendment — committed and live (2026-10-29)

The shared chooser now requires explicit Open for QR/reference/name and QR authentication continuation. Registrar, Guidance and PH/Dean candidates use current exact-attempt authorized facts, a consistent read snapshot, conflict-as-null and independent destination authorization. The former furthest-viewable priority is ordering only. Clearance fact reads retain the existing pre-read `registrar.eligibility_lookup` audit; an audit failure fails closed. Unready Release Scheduling remains available but is not suggested. Individually score-ready Release Day and exact focused exam waitlist evidence are distinguished. Unsupported, historical, conflicting, unauthorized and ambiguous evidence produces no suggestion.

Focused checks: lookup integration 23 tests/104 assertions plus ready-release transition 1/3; Registrar 13/26; Guidance 16/22; academic 11/18; QR authentication 8/52; frontend chooser 5/5; scoped Pint, detector `[]`, strict OpenSpec and selective Vite build passed. Independent security and correctness reviews found and drove fixes to audit binding, authorization, exact resource identity, current-document readiness and hidden-fact noninterference. Full suite and physical-camera acceptance were not run.

The private live-equivalent rehearsal used the actual public root and leaf-overlay union with the five owned PHP files, candidate build, isolated SQLite and separately isolated PostgreSQL. Both runtimes exercised authenticated Registrar, Guidance, Program Head and Dean lookup→explicit Open. In PostgreSQL the Registrar pending applicant suggested Application, the unassigned/unscored Guidance applicant suggested Exam Scheduling rather than Release Scheduling, PH/Dean chose their scoped program, and accepted Registrar lookup recorded one `registrar.eligibility_lookup` audit. Global staff lookup, name-result selection, and guest QR→staff login→same chooser were also exercised. Mobile chooser width was 390px without overflow and its choices/footer controls measured 44px. No domain action was submitted; no shared/public database or service was changed by rehearsal.

Synthetic walkthrough: staff `registrar.clerk@nexiam.test`, `guidance.counselor@nexiam.test`, `bsit.head@nexiam.test`, `cas.dean@nexiam.test` / `password`; applicant access keys `DEMO-ACPT` or `DEMO-PEND`, birthdate `2003-09-25`. On a freshly migrated disposable local/testing SQLite database only, `php artisan db:seed --class=GlobalApplicantLookupDemoSeeder --no-interaction` creates pending and accepted demo applicants; never seed shared/live data. Staff entry is `/login`, then global Scan QR or `/staff/scan`; the pending reference is `AY26-00003`, accepted is `AY26-00002` in the observed fixture.

Source commit `56ddce43` contains this cut; the commit used an isolated index and only owned fixture/checkpoint hunks. After founder confirmed the concurrent publishers were paused, guarded additive asset activation copied 587 collision-checked assets and switched the public manifest from byte-reproduced `3bf8b95f17da1dba683ba3cdf0c05224068d55522536f0cab8c57fd7548932c4` to `7b3076f95b70055e31c574f55d99939345f7e2f1db2b96420c40c1df8ec47681`. Only the app was recreated with the complete prior configuration plus the frozen query-directory and controller mounts; the pinned private ingress remained `192.168.224.5`. Public manifest hash, entry `assets/app-C6hH-uYq.js`, public `/up`, local ingress `/up` and all five mounted PHP hashes matched; PostgreSQL, queue, maintenance, OMR and ClamAV service IDs/start times were unchanged. A fresh public login rendered, but the documented private synthetic credentials did not establish a fresh public authenticated session; public authenticated chooser acceptance is therefore unobserved. Existing open staff tabs must reload for the new frontend.

Release and conditional recovery: `system/storage/app/private/qr-chooser-release-20261029/`. Under an exclusive publisher window, from `system/`, `node storage/app/private/qr-chooser-release-20261029/rollback.cjs` refuses if app identity, mounts, configuration hashes or candidate manifest have changed; it restores the prior app with ingress IP pin, verifies local health and restores the prior manifest while retaining additive assets. No schema migration, shared/live seed, database reset, queue or worker recreation occurred.


## Delivery status

Implementation integrated and isolated-verified on 2026-10-20. Founder requested closing after the core checks passed, then requested granular local commits. **This cut performed no public frontend asset rollout, shared database reset/reseed/recovery, new permission grant, dependency installation or push.** Physical/native-device acceptance and an exhaustive advanced-state UI sweep remain unchecked; no whole-suite or entire admission-lifecycle completion is claimed. Parallel publishers may deploy integrated assets independently; this handoff does not certify their current public deployment.

## Delivered behavior

- QR, reference and name selection share `ApplicantActionMenuQuery` and scoped HTTP adapters. Lookup authorizes institution, practice workspace, office/cycle, capabilities and program relationship before returning identity or links.
- Registrar defaults to the applicant's pending/ready/confirmed Admission Clearance. Guidance defaults to its furthest viewable case or its legal scheduling/scoring context. Incomplete prerequisites never become permission to confirm, release, score, assign or record attendance.
- Compact portaled **Applicant actions** menus retain explicit applicant/program/session context on application, clearance, shared case, focused scheduling/monitoring/waitlist, scoring, result, Release Day, online-encounter and Direct Assessment preparation surfaces. Dean ambiguity requires a program choice; other authorized programs remain reachable afterward. PDF actions use native document navigation.
- Name search has current-cycle default, authorized history filter, minimal identity results, tokenized case-insensitive name prefixes, 20-row simple pagination, 250ms debounce and stale request/context discard. It does not preload the applicant population or filter permissions after pagination.
- New pass representations encode `/scan/applicant/{locator}` at the configured root HTTPS origin; exact configured loopback HTTP is allowed only in local/testing. Existing raw locators remain accepted. Login vouchers, activation/MFA, document verification and OMR families remain distinct.
- A fresh signed locator alone can survive ordinary staff authentication/MFA/setup or an expired/revoked staff session for 10 minutes. Resolution uses the account actually authenticated. Ordinary login still discards arbitrary intended URLs and opens Home; no write is replayed.
- Subtle staff/applicant scan controls have explicit cancellation. Last-successful portal is only a local navigation hint, never a role or access credential.
- Shared applicant camera scanning reuses the installed native/worker decoder without moving or rewriting the concurrent OMR helper files. Detection stays single-flight, pauses during resolution, disposes camera/worker resources and reports acquisition/decoder failures truthfully.

## Concurrent-work preservation

The tree contained hundreds of unrelated changes. Existing scoring/readiness, result preview, examination conduct, advising and OMR work was preserved. Concurrent `ReleasePrintController::showApplicant` changed to exact prepared-document rendering during integration; that body was retained, with only applicant/exam IDs added for navigation. No frozen production/Mock OMR layout was edited. Current proctor retirement remains the examination owner's authority; no retired role portal or new grant was invented.

Focused exam scheduling/monitoring/waitlist navigation skips the existing GET-triggered overdue reconciliation; ordinary unfocused maintenance remains. Readiness, assignment, scoring, print attestation, advising, release and clearance writes remain on their ordinary action boundaries.

## Verification

| Check | Observed result |
|---|---|
| Final isolated lookup, QR auth/continuation and applicant-print contracts | **30 passed / 197 assertions** |
| Focused raw/canonical/manual check-in, conflict/mismatch, ordinary safe login and actor menu compatibility | **8 passed / 23 assertions** |
| Frontend login/cancellation, applicant login/QR/print and contextual lookup | **12 passed / 5 files** |
| Scoped Pint | Passed on owned integration files; final repair pass passed |
| New lookup components/helper lint | Passed; broader inherited-page lint is not certified clean |
| Impeccable mechanical detector | `[]` |
| Final isolated full-source Vite build | Passed in **67 seconds**, with existing Svelte/chunk warnings |
| PostgreSQL name-discovery EXPLAIN ANALYZE | **20,000 synthetic applicants**, 20 returned plus `has_more`; execution **7.781ms**, planning **0.237ms** |

The query plan used existing reference/cycle indexes and a hashed identity subplan with sequential identity scan. This is a local measured dataset, not a production latency guarantee; no speculative index was added.

### Actual compiled browser proof

- Registrar name search and manual Resolve **click** reached the correct applicant's pending clearance; confirmation remained disabled. Applicant actions returned to the same application without rescanning.
- Mobile viewport390 produced document width390; portaled menu bounds stayed within viewport and Escape dismissed it. Focused one-row scheduling menus were outside their table rather than clipped.
- Guidance Counselor reached the applicant case and grouped profile/analysis/history/discussion, exam scheduling, Direct Assessment and Release Scheduling entries. Pending scores/results were not fabricated.
- Guidance Clerk and Support reached the focused exam waitlist without counseling/scoring choices. Registrar Admin, Clerk and Support reached pending clearance. Institutional Admin without QR capability had no scan control.
- Dean saw an explicit chooser, opened BA-Psych, and could switch to the other authorized BSIT program from Applicant actions.
- Program Head opened a canonical QR URL as a guest, signed in normally, resumed the BSIT case and retained the unreleased Tier A privacy hold.
- A seeded explicitly delegated TA completed its real existing MFA challenge and resumed the scanned Guidance applicant case. No factor policy or secret was changed for this proof.
- Applicant scan cancellation, normal access-key/birthdate sign-in and actual own pass rendering succeeded. Its240×240 QR image contained the canonical entry URL.
- That actual rendered applicant pass image was supplied as real video frames to the compiled staff scanner in secure Chromium with **no native BarcodeDetector**. The installed worker decoded it and the authorized Registrar reached `/registrar/enrollment-eligibility/2`, with no page errors. This is software-frame acceptance, **not physical laptop/phone camera acceptance**.
- Direct Assessment preparation retained exactly one eligible selected applicant and the focused applicant actions control. No cohort was created merely by opening it.

Remaining browser checks used independent Puppeteer browser contexts to avoid sharing cookies with parallel agents; the managed control tab was blank. The dedicated demo runtime also uses its own `SESSION_COOKIE=nexiam_qr_context_session`. No other agent's browser context or service was cleared/stopped.

### Repairs found during verification

Review and real use found and repaired the missing Direct Assessment submit-request import; click events accidentally submitted as applicant codes; processing state not reset on scanner close; camera detection continuing during slow resolution; table-clipped menus; missing login scan cancellation; QR loss during staff expiry; focused scheduling triggering automatic session transitions; and undefined remembered-email/Guidance-context bindings. A fresh-QR expiry regression failed before repair and passed afterward. New UI regressions exercise the actual form helper, not a nonreactive fake. The old menu fixture now uses ordinary submit/accept for its actual menu seam instead of requiring an unrelated failing OMR-material journey; no material gate was weakened.

## Isolated runtimes and synthetic logins

**Never run this seeder against shared `nexiam` or public data.**

| Runtime | Database / storage | Port |
|---|---|---|
| `nexiam-qr-context-20261020` | SQLite `/tmp/nexiam-qr-context.sqlite`; `/tmp/nexiam-qr-storage`; isolated config cache path | 18189 |
| `nexiam-qr-browser-20261020` | Independent container-local SQLite `/tmp/nexiam-qr-browser.sqlite`; `/tmp/nexiam-qr-browser-storage`; unique session cookie; read-only `/tmp/nexiam-qr-build-20261020` mount at `public/build` | **18190** |
| PostgreSQL `nexiam_qr_lookup_20261020_2005` | Separate synthetic query-plan dataset on existing PostgreSQL service | No public UI |

Staff password for the explicitly fictional demo identities: `password`.

- Registrar: `registrar.clerk@nexiam.test`, `registrar.admin@nexiam.test`, `registrar.support@nexiam.test`.
- Guidance: `guidance.counselor@nexiam.test`; scheduling-only `guidance.clerk@nexiam.test`, `guidance.support@nexiam.test`.
- Academic: `bsit.head@nexiam.test`; multi-program `cas.dean@nexiam.test`.
- Applicant: key `DEMO-ACPT` or `DEMO-PEND`, birthdate `2003-09-25`.
- The additional `staff.clerk@nexiam.test` fixture is explicitly TA-delegated and authenticator-enrolled by the existing staff-platform demo seeder; it is not the factor-unenrolled friendly deployment baseline. Its MFA policy was preserved.

Starting state: the dedicated `GlobalApplicantLookupDemoSeeder` reuses the existing test foundation, intake policy and Journey fixtures: pending Journey applicant plus accepted/pending demo applicants. Accepted `AY26-00002` has BSIT/BA-Psych preferences and no fabricated official scores/result/appointment. Do not click real workflow controls merely to make a later destination appear.

### Safe recreation

Only after inspecting the named isolated runtime's environment/database:

```sh
docker exec nexiam-qr-context-20261020 php artisan migrate --force --no-interaction
docker exec nexiam-qr-context-20261020 php artisan db:seed --class=GlobalApplicantLookupDemoSeeder --no-interaction
```

The demo seeder rejects non-local/non-testing environments. No reset command is required. Tests additionally force `NEXIAM_TEST_PIN_SQLITE=1`, `DB_CONNECTION=sqlite`, `DB_DATABASE=:memory:` and empty `DB_URL`; current PHPUnit/TestCase also enforce in-memory isolation.

Build independently of other agents' public assets:

```sh
npm run build -- --outDir /tmp/nexiam-qr-build-20261020 --emptyOutDir
```

The browser runtime was created with `docker compose run --no-deps` from `system/`, port18190, the above read-only build mount, a read-only synthetic seed SQLite file copied to its own `/tmp` database at startup, `APP_ENV=testing`, `APP_URL=http://localhost:18190`, SQLite connection, empty DB_URL/DB_HOST, array cache, database sessions, unique SESSION_COOKIE, sync queue and unique storage/config/routes cache paths. A single-file writable SQLite bind mount initially caused readonly-session errors; use a container-local copy, not that mount strategy. Only the cut's own browser container was replaced to correct this.

Feature paths: `/login`, `/applicant/login`, `/staff/scan`, `/staff/scan/search`, `/staff/scan/applicants/{attempt}/actions`, `/scan/applicant/{locator}` and the existing contextual destinations listed in design.md. Port18190 is this cut's compiled isolated demo; its bundle was not published by this cut. Reconcile current public assets with the parallel publisher's handoff.

## Explicit limits

- The user's physical laptop, native detector branch, real phone camera/app cookie stores and physical paper scanning were not exercised. The changed worker fallback path was exercised with real QR video frames.
- The full repository suite, every advanced scored/result/media lifecycle UI state and public rollout are not certified. Domain source/material/activation holds were not bypassed to manufacture those scenarios.
- OpenSpec tasks retain these acceptance limits rather than claiming blanket completion or archiving the change.

## Granular local commits

- `6ed72e28` — shared native/WASM decoder prerequisite and applicant scanner fallback.
- `afcca62d` — canonical pass presentation, login controls and safe authentication continuation.
- `ef00d7ca` — scoped discovery/destinations, focused navigation and backend regressions.
- `69b384be` — applicant search and contextual action UI.
- OpenSpec and this cut's checkpoint paragraphs are recorded in a separate documentation commit.

Mixed files were staged by QR-owned hunks only. Parallel advising/readiness/printing/ingestion changes, unrelated test removal and other agents' documentation remain outside these commits. No stash, reset or push was used.
