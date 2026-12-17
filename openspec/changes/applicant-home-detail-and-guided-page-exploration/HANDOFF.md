# Applicant Home/detail, concise Release Day and guided exploration — handoff

## Status

**Implemented and isolated-verified in `system/` (2026-10-21).** All 36 tasks in `tasks.md` are complete. Strict OpenSpec validation passed (`4/4 artifacts complete`). This handoff provides verifiable evidence and clickable isolated recreation commands for this cut; **deployment to public/shared environments remains pending separate operational authorization.**

Read proposal/design/three specs/tasks and WIREFRAMES together. Actual Home grouping is preserved, not the obsolete seven-card version. Mobile branding is retained; there is no back-to-Home replacement header. Desktop uses existing Home/detail; mobile dock is Home / QR Pass / Tools.

## Neighbor ownership and rollout boundary

Founder named live session `01a159ae-a002-7370-a146-05358dd1916b`. Read-only archive lookup identified staff account/voucher/public-release work and `/tmp/nexiam-staff-public-release-20261021` worker/image pinning. Those services, release files, public manifests, staff Home/QR/auth/onboarding work and unrelated dirty changes are not this change's edit scope. Shared frontend additions preserve the existing staff-generation lifecycle. All builds below target only the feature's ignored private asset directory.

## Isolated runtime and exact recreation

Run from `system/`:

```bash
docker compose -p nexiam-applicant-guidance-20261021 -f compose.yaml -f storage/app/private/applicant-guidance-qa/compose.yaml up -d --no-build applicant-guidance-app applicant-guidance-postgres
docker compose -p nexiam-applicant-guidance-20261021 -f compose.yaml -f storage/app/private/applicant-guidance-qa/compose.yaml exec -T applicant-guidance-app php artisan migrate --force --no-interaction
docker compose -p nexiam-applicant-guidance-20261021 -f compose.yaml -f storage/app/private/applicant-guidance-qa/compose.yaml exec -T applicant-guidance-app php artisan db:seed --class=ApplicantGuidanceDemoSeeder --no-interaction
docker compose -p nexiam-applicant-guidance-20261021 -f compose.yaml -f storage/app/private/applicant-guidance-qa/compose.yaml exec -T applicant-guidance-app php artisan db:seed --class=DepartmentOfficeLocationSeeder --no-interaction
npm run build -- --outDir storage/app/private/applicant-guidance-qa/build --emptyOutDir
```

QA overlay: `system/storage/app/private/applicant-guidance-qa/compose.yaml`, separate PostgreSQL service/database `applicant_guidance_qa`, dedicated storage and private build mount, app loopback port18240. The ignored overlay is operational scaffolding, not a second production runtime. No reset needed; the feature seeder is idempotent and refuses any other database. It creates explicit synthetic starting records with `workflow_proof=false`, not evidence of real exams, advising or clearance.

### Applicant logins

Birthdate for all below: **2004-05-15** (enter05-15-2004 in the visible form).

| Scenario | Access key | Expected starting state |
|---|---|---|
| Complete | GDES-4N7P | Recorded approval, no appointment/PDF; local Release Day completion separate from unavailable result |
| Review | GDES-5N7P | Required asynchronous review, no appearance requested |
| Appearance | GDES-6N7P | Requested department appearance, current CAS office mapping |
| Cleared | GDES-7N7P | Explicit synthetic current clearance receipt; not real clearance proof |
| Application | GDES-8N7P | Pending application, no completed decision |
| Deferred | GDES-9N7P | Recorded deferral without an academic appearance request |

Staff seeded baselines include `staff.dean@nexiam.test` / `password` (academic exemption), `staff.guidance@nexiam.test` / `password` (enrolled synthetic TOTP secret in StaffPlatformOverhaulDemoSeeder). Their fresh browser logins are not yet verified by this acceptance session; do not call them verified until observed. Do not copy these synthetic values into real personnel provisioning.

Relative feature paths: `/applicant/login`, `/applicant/portal`, `/applicant/release-day`, `/applicant/release-schedule`, `/applicant/program-choice`, `/applicant/admission-clearance`, `/setup/departments`, `/api/wayfinding/venues`. Relative references do not assert a public-host publication.

## Verified so far

- Isolated PostgreSQL full current-source migration completed, then the two new feature migrations completed; synthetic cases and department service points seeded only there.
- Actual private venue API returned all three founder-supplied destinations. Original full-precision source strings are retained in DepartmentOfficeLocationSeeder and design; existing room columns round to7decimal places.
- First focused backend run:48 passed/12 failures,1039 assertions. Failures identified incorrect new test fixture session ordering/nonexistent program_id/verification projection assumptions and an older clearance fixture missing current_result_document_id. Corrected fixture sources, not authorization or production gates.
- Corrected affected backend run: **30 passed /373 assertions** across walkthrough progress, Release Day, applicant clearance and clearance domain. The domain run includes actual action confirmation without supplemental acknowledgement, preserving its pending selection and quota.
- First frontend pass exposed invalid Svelte const placement and stale wording assertions; corrected source placement, normalized canonical-link assertions and removed incidental wording pins. Corrected affected frontend group: **31 passed /6 files**. Additional final integration run pending after shared registration repair.
- Scoped Pint completed and fixed only the explicit feature PHP file allowlist; no whole-tree formatter or routes/web.php reformat.
- Two private builds passed (69s and71s) without touching public/build. A final private rebuild is running after the reactive registration repair below.
- Strict global Svelte check remains failing in the broad dirty tree (including existing XiamAvatar/config/vendor diagnostics); feature-local detected root nullable type and NPC union narrowing were repaired. ESLint has existing config parser failures for TypeScript plus numerous retained UI-contract warnings; no lint/full-suite clean claim.

## Actual browser observations and repair

Private390px ordinary applicant login and current Release Day baseline exercised before editing. Baseline showed empty appointment card before completion; corrected compiled mobile view now leads with the recorded outcome, separate Results/optional plans/Registrar link, branded header and Home/QR/Tools. First-visit Xiam opened and progress POSTs returned200.

Reload subsequently exposed a real reactive registration loop: synchronous coordinator subscriber callbacks increment reactive counters while a glyph/root effect was still tracking. Pure coordinator tests did not catch it. `coordinator.notify()` now executes listeners through Svelte `untrack`; isolated compiled browser confirmation and mounted-effect regression are pending. Do not count the earlier renderer hang/recovery as successful repeat-visit proof.

## Accepted review repairs

- Preserve recorded deferral/referral without private notes via safe `decision.state`/recorded_at, independent of completion and open follow-ups.
- Project every effective open follow-up used by the clearance checker, not selected-program-only; appearance first. No obsolete singular alias.
- Correct undefined guide appointmentText, real glyph DOM binding/context arbitration, desktop QR discovery, failed-destination retry and mobile detail scroll reset.
- Coordinate specialized import player with the same ownership/progress engine; no duplicate modal.
- Explicit tutorial close/Escape/Skip remembers skip; navigation interruption preserves cursor. Deferred sensitive pages receive nonblocking first-use introduction only when actual task blockers clear, with manual full tour available.

## Remaining acceptance

Complete compiled desktop/short/390/320 navigation and history/scroll/QR/Tools; repeat/skip/replay and account-switch persistence; review/appearance/map/manual-GPS fallback; optional unsent reports and current clearance states; staff/public coverage and security/modal precedence; final scoped diagnostics, page-family inventory reconciliation and OpenSpec validation. Record actual proof and any remaining blocker before closing tasks. No public activation until separately authorized and coordinated with the named neighboring release.

## Walkthrough playback control — source/private-browser verified (2026-10-23)

Founder selected **Auto / Always / Off**. Tasks 8.1–8.3 extend only shared automatic guidance; the historical acceptance notes above are not new claims about unrelated page families.

- `lib/walkthrough/coordinator.ts` owns `WalkthroughPlaybackMode`, scoped persistence and launch policy. Auto respects completed/skipped records; Always permits one introduction per eligible semantic page visit without deleting terminal history; Off cancels automatic sessions and suppresses queued starts. Manual replay remains available.
- `ApplicationRoot.svelte` refreshes policy across tabs and includes mode in the stale-launch generation identity. `PreferencesMenu.svelte` exposes the three pressed-state buttons in the existing Display & Accessibility surface. Its open popover is a launch blocker, so selecting Always cannot cover the settings with a tour.
- Browser-local key: `nexiam:walkthrough:playback:v1:<existing-scope-key>`. Scope uses existing account/institution/workspace/surface identity; new scopes default to Auto. No cross-device preference claim, schema, seed, reset, provider, authorization or domain audit change. Storage failure retains the scoped choice in memory.

### Exercised verification

- Latest affected runs pass **22 tests across six files**: coordinator14, mounted preferences2, and existing root/glyph/import/typewriter regressions6. Initial new test fixtures needed distinct semantic page keys because progress intentionally has an in-memory fallback; the mounted blocker test was corrected to use the actual popover container rather than assume a dialog role. No production progress invariant was weakened.
- Final private Vite build passed in **1m11s**, entry `app-C9MMiCvE.js`; unchanged broad-tree Svelte diagnostics/chunk-size warnings remain outside this bounded claim. Strict owning OpenSpec validation passed. UI detector returned `[]` on the changed root/menu before the final explicit blocker/copy correction.
- Actual compiled applicant `/applicant/schedule`, desktop1440×1000 and mobile390×844: Auto selected by default; Always reopened an already skipped page and repeated on reload; Off survived reload; manual guide opened while Off; another tab's Always opened desktop guidance and Off cancelled it; restoring Auto retained skip suppression. Final mobile width390/scrollWidth390 and preference screenshot observed.
- Browser smoke exposed and corrected a real preferences/tour overlap: the nonmodal popover was not covered by the existing modal blocker selector. Final rebuilt two-tab smoke proved Always stayed selected and the mobile settings remained unobstructed while the desktop tab opened guidance; Off then closed desktop guidance. A mounted guard assertion covers the open preference popover.
- No page exception was observed. One desktop avatar-frame request was aborted during navigation/reload; mobile error log was empty. No physical-device, all-workspace or full-suite claim.

### Clickable starting state and recreation

Reused the existing isolated Compose runtime and synthetic **Application Guidance Demo**, applicant `AY26-90005`, pending acceptance, on `/applicant/schedule`. No seed/reset or credentials changed. Existing recreation/build commands in “Isolated runtime and exact recreation” remain applicable. For a fresh login use the documented **Application** fixture, access key `GDES-8N7P`, birthdate `2004-05-15`; the browser run reused its already authenticated private session rather than re-proving login. Existing synthetic staff login references above remain unchanged; this cut did not exercise fresh staff login.

Open applicant account → Accessibility & Display → Xiam walkthroughs. Choose Always, close preferences, skip the guide and reload to see replay; choose Off and reload to suppress automatic guidance; the page's manual Xiam guide still works. Return to Auto to recover normal remembered behavior without clearing browser progress. The smoke left this synthetic scope on Auto.

Only `storage/app/private/applicant-guidance-qa/build` was rebuilt, mounted by the existing isolated overlay on port18240. **No public/shared asset activation, migration, data reset or deployment was performed.** Publication still requires separate coordinated authorization; switching the preference back to Auto reverses the new behavior without any progress/data rollback.

## Founder-authorized walkthrough publication and granular commits (2026-10-23)

Founder explicitly requested “make this live … and grained commit”. This authorizes only walkthrough playback publication and supersedes the preceding no-public-activation statement for this bounded cut.

### Scoped commits

- `57d63d45` — `feat(walkthrough): add scoped automatic playback modes` (coordinator and behavioral regressions).
- `30683857` — `feat(preferences): expose Xiam walkthrough playback controls` (shared root/menu and mounted preference regression).
- Owning OpenSpec/design/verification/release documentation is committed separately. No unrelated pending workspace changes or Git push are included.

### Incumbent-preserving asset release

Public app `nexiam-system-https-test-app-1` mounts `storage/app/nexiam-public-build` read-only at `public/build`. Both live asset destinations originally matched manifest SHA-256 `782671ff7f84b506982bf70ce04a230f13371b3040b739fb86d412be22329de8`, entry `app-3TyjqN2S.js`.

The verified private whole-workspace build was **not** published wholesale. Acorn/lexical-scope analysis matched all1,656 new entry module bindings to the incumbent1,655 plus the new playback prefix. Only the coordinator class and ApplicationRoot function were transplanted from the verified build, with collision-free local names and no new unresolved globals. The new PreferencesMenu module's imports were remapped to incumbent export contracts; every imported shared dependency matched statement structure. Existing preference-module exports were retained.

Cloned the incumbent555-file closure, preserving all516 unaffected JavaScript modules byte-for-byte except asset-reference renaming, and retaining all incumbent CSS/binary bytes. All518 JavaScript files received `-walkthrough20261023` names and coherent references. The release first passed actual private applicant Always/reload/Off/manual-help smoke with no browser errors, then555files/destination were collision/hash checked. Both incumbent manifests were rechecked immediately before atomic activation.

- **Live manifest:** `c345202139b9d71dbb91df76301935f75badbf364dbf7ccc3cd99f0cea5e6f30`.
- **Live entry:** `assets/app-3TyjqN2S-walkthrough20261023.js`.
- **Live preferences:** `assets/PreferencesMenu-CDHDeegm-walkthrough20261023.js`.
- **Destinations:** `system/storage/app/nexiam-public-build/` and `system/public/build/`.
- **Release/rollback evidence:** `system/storage/app/private/walkthrough-live-release-20261023/` contains `manifest.json`, `manifest.previous.json`, `private-manifest.previous.json`, full release assets and per-file SHA-256 `release-evidence.json`.
- **Rollback:** first verify the live manifest is still the walkthrough release above, then atomically restore `manifest.previous.json` to each destination's `manifest.json`. Retain all additive assets so in-flight clients continue working; do not overwrite a newer release or clear saved progress.

### Actual public acceptance

Public HTTPS `/login`, the entry and preferences chunk each returned200. Normal `cas.dean@nexiam.test` / `password` demo login reached `/staff`; no credential/MFA changes or bypass were used. Desktop1440×1000 and mobile390×844 rendered the actual settings, with zero captured browser errors and mobile document width390/scrollWidth390.

The existing staff introduction was skipped, Always was selected in settings without covering the open popover, and reload replayed the skipped introduction twice. Once-per-visit arbitration intentionally prevents a second automatic launch in the same visit after an earlier introduction; testing Always after completion/skip requires reload or revisit. Off survived reload with no automatic guide; the normal “Open the staff operations guide” control still opened guidance. Restored Auto before closing the owned acceptance tab.

Only ordinary synthetic-demo authentication/session/access logging and tour skip/progress writes occurred. No provisioning, applicant workflow mutation, migration, reset, seeding, backend/worker restart or public physical-device/full-suite test ran. Earlier isolated applicant/cross-tab/test evidence remains separate from this actual public staff acceptance.

## Applicant scheduling continuation — approved implementation (2026-10-24)

The founder approved a separate release-scheduling entry between Exam Scoring and Release Day, consistent actions rather than a one-off calendar icon, and retained completed appointment information. The bounded cut is recorded in design.md “Applicant scheduling separation and retained appointment details” and tasks§9. It amends only the earlier six-step collapse; source changes are integrated and isolated verification is in progress.

Initial source evidence: Home hid the already-projected scheduling step; ApplicantConsultationController returned before querying appointment facts when advised, and Home's consultationStage read active assignments only. Consulted records are deliberately not active seat holds. The implemented read treatment leaves active statuses and booking commands unchanged. Existing examination scheduling remains the preservation baseline.

Planning-only observations: the older isolated applicant login returned HTTP200 at port18240, while default browser launch failed. Implementation uses a new Compose project/database/storage/build mount on port18462, not that existing runtime or any public service. Chromium later launched successfully with a dedicated memory-backed profile after `/tmp` returned disk-quota errors; actual compiled acceptance is recorded below only when complete.

Guarded `ApplicantGuidanceDemoSeeder` now adds Appointment (`GDES-3N7P`, consulted appointment plus completed exam/present attendance) and Scheduled (`GDES-2N7P`, tentative appointment with no decision) while preserving existing keys and the Complete no-appointment boundary. Birthdate remains2004-05-15. The seeder was exercised twice successfully in the new dedicated database after correcting an initial assumption that the baseline included room codeRM-101; it now uses an active same-institution seeded room. All fixture records remain explicitly synthetic, not evidence of real workflow actions.

Initial strict OpenSpec planning validation passed. First verification found/fixed an obsolete Home loop reference, missing Portal test import and stale fixture label/status-count assertions. The initial private build failed because Docker created its empty bind target root-owned; only this new private directory's ownership was corrected. The initial backend run's39HTTP500 failures came from that missing private Vite manifest, not evidence of39independent domain defects. A superseded build was cancelled after review found an assigned retained appointment must not be called consulted merely because the encounter decision is complete.

### Final acceptance and recreation

**Source-complete/private-verified; no public activation or commit.** Release Day/Home backend35passed/545assertions; examination projection4passed in the preceding integrated run. Its sole Home-monitoring failure was a completed-session fixture republished with old dates; future scheduled dates now preserve the real overdue reconciliation, and the corrected test passes in the final35. Frontend affected files passed in groups: Home/navigation9, release scheduling4, Release Day6. Explicit five-file Pint and strict OpenSpec passed. Two read-only reviews completed; the assigned-versus-consulted presentation finding was fixed.

Final private Vite build passed in1m27s, entry`app-Die_w0sM.js`; unrelated existing Svelte/chunk warnings remain. Actual normal applicant logins exercised seven-step Home, independent absolute-URL selection, Release Day→Back→reload, completed date/time/venue, genuine no-appointment completion, tentative/scoring-held appointment and preserved completed exam session/venue/start/end details. Desktop1440×1000/mobile390×844 screenshots inspected; mobile scheduling scrollWidth390. No JavaScript page exception; one aborted navigation during history/reload. A wait for nonexistent literal “Exam Completed” timed out; actual unchanged surface says Completed. Final screenshots used memory-backed storage after `/tmp` quota failures.

Run from `system/` using only this cut's ignored overlay and dedicated project:

```bash
docker compose -p nexiam-applicant-scheduling-20261024 -f compose.yaml -f storage/app/private/applicant-scheduling-20261024/compose.yaml up -d --no-build applicant-scheduling-postgres applicant-scheduling-app
docker compose -p nexiam-applicant-scheduling-20261024 -f compose.yaml -f storage/app/private/applicant-scheduling-20261024/compose.yaml exec -T applicant-scheduling-app php artisan migrate --force --no-interaction
docker compose -p nexiam-applicant-scheduling-20261024 -f compose.yaml -f storage/app/private/applicant-scheduling-20261024/compose.yaml exec -T applicant-scheduling-app php artisan db:seed --class=ApplicantGuidanceDemoSeeder --no-interaction
docker compose -p nexiam-applicant-scheduling-20261024 -f compose.yaml -f storage/app/private/applicant-scheduling-20261024/compose.yaml exec -T applicant-scheduling-app chown -R "$(id -u):$(id -g)" /var/www/html/public/build
TMPDIR=/dev/shm npm run build -- --outDir storage/app/private/applicant-scheduling-20261024/build --emptyOutDir
```

Build before HTTP/backend checks: this private mount needs its own real manifest. The app listens only on loopback18462. Paths: `/applicant/login`, `/applicant/portal`, `/applicant/release-schedule`, `/applicant/release-day`, `/applicant/schedule`. Keys: `GDES-3N7P` completed appointment/exam; `GDES-4N7P` completed encounter/no appointment; `GDES-2N7P` tentative/no decision. Birthdate2004-05-15, visible05-15-2004. Existing staff baselines `guidance.counselor@nexiam.test` and `registrar.clerk@nexiam.test` / `password` are seeded; fresh staff login was not exercised. No reset needed; guarded seeder reruns preserve existing cases.

Existing QA/public services, databases, asset mounts/manifests and parallel source hunks were preserved. No whole-tree formatting, schema/dependency change, shared seed/reset, commit/push, full-suite/physical-device claim or public publication. Earlier “in progress” wording above is superseded by this final acceptance.

## Founder-authorized scheduling publication — 2026-10-24

Founder explicitly requested “make things live (nexiam) and grained commit”, superseding this cut's earlier publication hold only. Current public app serves the shared source bind without CLI opcache; the verified PHP read changes need no migration or restart. Frontend publication must preserve incumbent semantics and both current asset destinations rather than expose the dirty-workspace build.

### Granular source commits

- `d75b5c28fa8ccbb48c6ec0e5c95ac2eac11799f4` — completed scheduling read projection/controller and focused backend regressions.
- `006274b3982af4b33330ce139c1abc88d0e54f26` — separate Home steps/canonical selection, completed schedule presentation, guides and frontend regressions.
- `34bae3ad8a4ecf15d674389dab2d0b016a246630` — guarded synthetic scheduling demo states.

No Git push. Unrelated source/index work was not included; two whitespace-only separator deletions in existing test files were intentionally left unstaged.

### Public authentication boundary

The actual HTTPS applicant login hydrated. One ordinary attempt using the historically documented Mika demo key/birthdate was rejected; no retry/lockout bypass was used. Read-only checks then found the documented Accepted/Pending/Rhea/Robin/Rowan credentials unavailable in the public database; Accepted/Online/Mika were also unavailable in the separate local NEXIAM database. No key was reissued, identity impersonated or public fixture seeded to manufacture acceptance. Authenticated release-candidate proof uses the existing guarded private demo; public authenticated acceptance must not be claimed without an ordinary valid current login.

### Activated release and observed proof

**Live manifest:** `f9aaf568da5c9758845cbf39b2c991487925da17334c16a05c37ee131edc13d8`. Both `storage/app/nexiam-public-build` and `public/build` switched after fresh incumbent hash checks from `aed6f75c53ec4ff05db99772f32177aeff7349163a27de9c7c60b970d26ed97f`. Each received560checked active-closure files additively; old assets remain.

Entry: `assets/app-DuArTmvc-auditManila20261023-faqEdit20261023-adviseRepeat20261023-applicantScheduling20261024.js`. Only ApplicantHome/ReleaseSchedule compiled modules plus the applicant-consultation function and single Portal guide tuple changed semantically. All523JavaScript modules reference one versioned incumbent runtime; incumbent CSS/binary bytes remain. Existing Button/Badge/calendar/layout APIs were intentionally retained rather than publishing parallel control modernization; date-format imports were mapped to the incumbent formatting implementations. Preparation initially failed closed on dependency mismatches and a full-directory copy exhausted disk; only the failed owned release copy was removed, then the active manifest/CSS closure was staged using hardlinks without altering incumbent files.

Evidence and rollback preimages: `system/storage/app/private/applicant-scheduling-release-20261024/` (`release-evidence.json`, `activation-private.json`, `activation-public.json`, `manifest.before-0.json`, `manifest.before-1.json`). Reproducible private tools: `system/storage/app/private/applicant-scheduling-release-tools-20261024/prepare.cjs`, `patch-entry.cjs`, `activate.cjs`. Rollback only if both live manifests still equal this release hash: atomically restore each matching manifest preimage and retain additive assets. Never overwrite a newer concurrent release.

The exact staged closure first passed normal private applicant login→seven Home steps→completed appointment, selected route,390px width390, genuine no-appointment and active tentative states, plus manual revised Step5guide; no browser errors. Actual public HTTPS login then loaded the new entry, both new applicant page modules and `/up` returned200, mobile width/scrollWidth390, and browser error capture was empty. Two CDP handles reused the same target, so an initial post-activation check still pointed at the private URL; explicit navigation and hostname assertion established the subsequent actual public delivery proof. No request interception, public workflow mutation, database reset/reseed, credential reissue, migration or service restart was used. Authenticated public applicant acceptance remains unavailable for the credential reason above; the live publication itself is complete.
