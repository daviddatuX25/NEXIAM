# Individual score readiness and Release Day workspace

## Ownership and safety

Implementation tickets **#55–#58 are completed and closed**; all17 active OpenSpec tasks are checked. Parent specification **#54 remains open for integration review**. Founder subsequently requested a feature-only commit: isolate this change's owned hunks and preserve concurrent working-tree/index changes. No public asset rollout is included.

Approved scope: spec [#54](https://github.com/daviddatuX25/NEXIAM/issues/54), implementation tickets #55–#58. This change owns individual scheduling readiness, Prepare-time freeze, early printing, printed-individual allocation and the compact Release Day workspace. Batch grading finalization remains a truthful separate fact and whole-roster administrative closure, not an individual scheduling prerequisite.

Founder identifies concurrent OMP session **`01a158ea-4112-771c-b6ad-68a891faa408`**. Preserve that session's edits. This integration used surgical changes and explicit formatter paths; no reset, stash, broad revert, broad staging, shared/public seed/reset or public asset rollout. A transient raw-patch ParseError in unowned `system/routes/web.php` was observed and later corrected externally; this session did not edit that file. The feature-only commit excludes unrelated hunks even when they share a modified file; the full current working tree still includes other agents' ongoing work.

## Behavior delivered in source

- `IndividualScoringReadiness` derives exact current sitting completeness with typed ranges, nonempty required metrics/scales, provenance and current raw dependencies. Supported external finals do not require invented raw scores. Valid finalized legacy ledgers retain their own evidence variant rather than forged typed result IDs.
- Manual/bulk/applicant scheduling uses individual readiness before batch closure, without requiring a document or print receipt. Scoring corrections and scheduling serialize through the consultation-cycle boundary. An existing appointment remains held with a scoring blocker if unfrozen scores become incomplete; new placement and preparation remain blocked.
- Successful existing Prepare atomically creates/reuses the exact immutable individual result set and current prepared document, then commits the individual freeze and audit. Failed preparation rolls back newly created database effects and owned staging; later print failure does not thaw earlier preparation. The confirmation dialog states the score-lock consequence and captures eligible-only bulk inputs.
- Clear/raw/manual/external/conversion/import/OMR confirmation/binding mutation producers honor individual freezes while the batch remains open. Batch Finalize still requires the entire eligible roster and reuses earlier snapshots unchanged.
- Printing of Results includes individually scored open/review batches. Roster/scored/eligible-unprepared/prepared/prepared-unprinted/confirmed-printed counts remain distinct. Overview evidence is processed in bounded session windows; default date order can stop after enough matching rows, and aggregate sorts retain bounded top-N rows across windows. Only current document IDs and the required frozen-result identity are selected, not every historical document payload.
- Printing search alternatives are grouped beneath relationship keys. A real applicant-reference search now narrows to the correct open session, including an incomplete roster member whose session has other eligible work; an unrelated search or incompatible print filter returns a truthful filtered-empty state in both table and card views.
- Preview and asynchronous print generation use pinned prepared data/template bytes and exact result identity. PDF generation/download, explicit physical-print confirmation, physical handover and portal issuance remain separate facts and authorities.
- Print requests accept result-document IDs only, require the already-current pointer and enforce GF-21 institution/workspace scope for every selected record before committing work. The old release-ID fallback and missing-pointer inference were removed. A synthetic mixed-institution request reproduced202, then returned403 with zero print jobs after the fix.
- Automated allocation still requires current ready document plus current confirmed physical-print evidence, but not whole-batch finalization. Reviewed hashes include individual scoring fingerprint, snapshot/document/receipt identity and versions. Locked eligibility revalidation, cycle mutex and no-capacity waiting remain.
- Headline metrics are Pending Release, Released and For Follow-up. The wider hideable right sidebar has Scheduled, Unscheduled, Released and Follow-ups with local search, relevant sort choices, independent print filters and pagination. Pending remembers the last pending subview across other metric visits. Scheduled uses the complete active-cycle published-session collection rather than a twenty-session sample. Main daily board and early-open confirmation remain.
- Pending is accepted, individually score-ready and not currently released. Draft-only appointments remain tentative/Unscheduled. Advice and printing do not imply release. Current unretracted Released and outstanding Follow-ups remain discoverable even without new-scheduling readiness; actual blockers are exposed without command bypasses. Outstanding work is evaluated across programs, including later declines after earlier completed advice.
- Advising/registrar consumers use explicit prepared-result readiness instead of treating the batch-finalized field as individual result authority; the original batch fact remains truthful.

## Clickable isolated runtime

Private Compose project: `nexiam-release-readiness-20261020`, base `system/compose.yaml` plus `/tmp/nexiam-release-readiness-20261020.compose.yaml`. Private PostgreSQL database independently checked before migration/seeding: **`nexiam_release_readiness_20261020`**. App container: `nexiam-release-readiness-20261020-app-1`. Browser base: `http://127.0.0.1:18192`.

Assets mount from `/tmp/nexiam-release-readiness-build`, not shared `system/public/build`. App config/routes/events caches and session cookie have dedicated private paths/names. Mail is logged, AI gateway is fake, OMR worker is disabled; no institutional norm/material qualification, real email delivery or actual physical printer operation is claimed.

Boost's default route resolver points at `http://localhost:18000`, not this isolated project. The private application's own `route('consultation.index')` returned `http://127.0.0.1:18192/consultation`, matching the actual browser. Do not run proof seed/reset commands against the default runtime.

| Login | Credentials | Purpose |
|---|---|---|
| Staff `/login` | `guidance.counselor@nexiam.test` / `password` | Guidance/Test Administrator software proof |
| Applicant `/applicant/login` | `8RX6-LEKC`, DOB `01-01-2001` | `AY26-00011`: individually scored, booked while batch open and document absent; subsequently prepared through final confirmation UI |
| Applicant `/applicant/login` | `Z89T-B44R`, DOB `01-01-2001` | `AY26-00012`: incomplete in the same open batch; no booking controls/document/freeze |

| Surface | Relative URL | Retained starting state after exercised proof |
|---|---|---|
| Release Day dashboard | `/consultation` | Published daily board, tentative/printed/unscheduled cases, current released and outstanding follow-ups |
| Printing hub | `/release` | Open partly scored batches visible; separate backlog and batch state |
| Primary roster | `/release/print/sessions/1` | A3 (`AY26-00003`) prepared/printed, B4 incomplete; G1 remains open |
| Applicant booking roster | `/release/print/sessions/5` | A11 document9 and one frozen snapshot, PDF job4 Ready but not physically confirmed; B12 no document/snapshot; G5 remains open |
| Advising | `/consultation/applicants/3?session_id=1` | A3 has real recorded Defer; prepared-result milestone usable despite batch Open |
| Applicant reservation | `/applicant/release-schedule` | A11 holds ordinary `applicant_reserved` draft appointment2; B12 is individually incomplete |

Other private proof records: A5 printed and continuously allocated to draft session3; A6 currently released; A7 outstanding Defer. Two real competing-seat workers used candidates13/14 and capacity-one session4: one assigned and one `no_capacity`; automatic assignment on proof targets was then disabled. Earlier software race fixtures remain as private history, not institution baseline seeds.

## Exercised runtime evidence

- Real staff login, printing hub and open two-person roster: A3 eligible, B4 incomplete. Browser Prepare created current document6 and one frozen snapshot for A3 only; batch stayed Open.
- Actual preview PDF and real queued print job3 contained A3's frozen declared score82. Explicit UI Mark printed created current receipt; generation alone did not. Ordinary advising modal remained usable with raw `grading_finalized=false`; Defer persisted and increased Follow-ups.
- Final compiled confirmation dialog on roster5: Cancel left A11 document null/snapshot count0 and B12 null/0. Confirm prepared only A11 (document9, snapshot count1); B12 stayed null/0 and G5 stayed Open. This is actual browser plus private persisted-state proof, not a mocked dialog.
- Real queued Word/PDF job1 produced221149 bytes with SHA256 `d006586dca52051004b3c70e22ee2c6cbac2d1f1a78e7efa52a2db6d2ceb2c98`. The later software HTML template job2 produced17183 bytes with SHA256 `2c15bb54fa458f2afe528ea6f67682d36cd5fb1c29c8ec8d1d10c9aaa89f50d2`; `pdftotext -layout` showed A5's exact frozen77. Encrypted bytes and `%PDF-` were checked, and generation initially had zero confirmed receipts.
- After document-only request and scope hardening, actual staff UI queued job4 for current document9 and the real private worker completed it. Verified16709-byte PDF SHA256 `df4327b276581ea458028077a732ead94c80959e4644615cac9f05eb02babee8`; extracted content showed `AY26-00011` and exact frozen86. G5 remained Open, A11 physical-print receipt count stayed0 and B12 still had no document.
- Actual A11 applicant login and calendar booked a permitted draft slot with G5 Open, no prepared document and no frozen result. Persisted assignment source was `applicant_reserved`. Same-batch incomplete A12 had the scoring message and no reservation button. Desktop and fresh390px applicant surfaces were exercised.
- Real PostgreSQL multi-process barriers observed both workers waiting on the consultation advisory lock. Duplicate Prepare returned one snapshot/document; score correction versus Prepare yielded one consistent frozen83; two ready/printed candidates competing for one seat yielded exactly one active assignment and one `no_capacity`. All batches stayed Open.
- Actual desktop sidebar width465.25px beside659.75px board; hidden board expanded to1146px within1440px document. Hide/restore, print filter, per-tab search, Released/Follow-up metric links and keyboard tab activation exercised. Fresh390px dashboard and printing entries had document width390px; printing's wide table scrolled inside its container rather than expanding the document.
- Final compiled Pending → Unscheduled → Released metric → Pending returned to Unscheduled (`aria-selected=true`) and showed only Name/Applicant Reference sorts, with the complete printed/unprinted population. Final held-case15 mobile login showed its actual scoring blocker above the Tentative card, no Switch Slot buttons and390px document width.
- Final1440×620 printing table/card search exposed and then verified a relationship-OR bug: reference `AY26-00011` originally returned three unrelated session groups, and now returns only session5. Fully printed plus that reference correctly returned no matches in both modes, without claiming that no grading sessions exist. The short dashboard kept465.25px sidebar width, a452px internal scroll region over815px content, and1440px document width.

## Verification record and limits

Bounded verification is complete. Pass sets below overlap and must not be summed as a unique-test/full-suite total. The final private production build passed in1m16s;71 affected PHP files passed syntax parsing and real class/signature type resolution. Pint used explicit24-path, final6-test-path and2-search-path scopes, never the concurrent whole dirty tree.

| Final pass set | Result | Assertions |
|---|---:|---:|
| Printing authorization and worker lifecycle | 34 passed | 341 |
| Allocation, scoring repair and registrar | 30 passed | 255 |
| Dashboard/referral boundary transitions | 9 passed | 222 |
| Early preparation, bounded overview and applicant search | 14 passed | 227 |
| Seven frontend behavior files | 40 passed | — |
| Final no-repeat-advising sidebar check | 2 passed | — |
| Walkthrough behavior | 8 passed | — |

Earlier broad legacy runs exposed invalid fixtures (unbound area-only scoring, out-of-range raw scores, partial logistics tuples, incorrect imports/TestCase usage, pre-Prepare view expectations, release IDs passed as document IDs, live-template edits mistaken for frozen-source invalidation, missing historical PH program scope and finalized flags without conduct/scores). Fixtures now use supported Kit-bound software scoring or complete bounded historical evidence; runtime prerequisites and protected source rules were not weakened. The historical PH cases retain explicit BSN test scope, and allocation's old batch-finalization expectation was replaced by real typed individual preparation/print before closure. Clinical/ingestion compatibility chunks passed68 and31 cases; their later fixture failures were repaired and the affected cases/files passed in subsequent runs. The local search regression was observed failing with2 sessions instead of1, then passed together with the14-case printing group and actual PostgreSQL/browser replay. This is not an entire-suite claim.

Observed existing time-display limitation: applicant slot selection showed02:00PM while the reserved-card rendering showed10:00PM for stored14:00UTC. This cut did not change the time-formatting path and does not claim label parity. Physical-device camera/scanner/printer acceptance, institutional instrument/norm activation and production launch are outside this software-only proof.

The last browser trace contained two aborted `/staff/session-keepalive` and `/staff` navigation requests during deliberate page changes; no JavaScript exception was observed in that trace. Owned browser tabs were closed. The four owned source/build proof scaffolds and disposable container script copies were removed; private data, verified PDFs, assets and the explicit Compose override remain available.

## Recreate without retained throwaway scripts

The existing private database is retained for the logins above. Do not reseed it merely to inspect the feature. For a fresh copy, use a new uniquely named Compose project, database and free loopback port, and change every guard/override below consistently. Do not reset the shared `nexiam` database or another session's volumes.

The exercised override is `/tmp/nexiam-release-readiness-20261020.compose.yaml`:

```yaml
services:
  app:
    image: nexiam-system-app
    ports: !override ['127.0.0.1:18192:8000']
    environment:
      APP_NAME: NEXIAM Release Readiness Isolated Proof
      APP_ENV: local
      APP_URL: http://127.0.0.1:18192
      APP_CONFIG_CACHE: /tmp/release-readiness-config.php
      APP_ROUTES_CACHE: /tmp/release-readiness-routes.php
      APP_EVENTS_CACHE: /tmp/release-readiness-events.php
      DB_CONNECTION: pgsql
      DB_HOST: postgres
      DB_PORT: '5432'
      DB_DATABASE: nexiam_release_readiness_20261020
      DB_USERNAME: nexiam
      DB_PASSWORD: nexiam-local-only
      DB_URL: ''
      CACHE_STORE: array
      SESSION_DRIVER: database
      SESSION_COOKIE: nexiam_release_readiness_20261020_session
      QUEUE_CONNECTION: database
      MAIL_MAILER: log
      VITE_HOT_FILE: /tmp/nexiam-release-readiness-no-hot
      INERTIA_DEVTOOLS_ENABLED: 'false'
      OMR_WORKER_ENABLED: 'false'
      XIAM_AI_GATEWAY: fake
    volumes:
      - /tmp/nexiam-release-readiness-build:/var/www/html/public/build:ro
  postgres:
    ports: !reset []
    environment:
      POSTGRES_DB: nexiam_release_readiness_20261020
    healthcheck:
      test: ['CMD-SHELL', 'pg_isready -U nexiam -d nexiam_release_readiness_20261020']
```

Run from `system/`. Define a shell helper for this explicit private target; do not substitute an unqualified Compose command:

```bash
proof() {
  docker compose -p nexiam-release-readiness-20261020 \
    -f compose.yaml -f /tmp/nexiam-release-readiness-20261020.compose.yaml "$@"
}
proof up -d --no-build app postgres
proof exec -T app php artisan tinker --execute 'if (DB::selectOne("select current_database() as name")->name !== "nexiam_release_readiness_20261020") { throw new RuntimeException("Wrong proof database"); }'
# Fresh, verified PRIVATE database only; these are not reset commands.
proof exec -T app php artisan migrate --force --no-interaction
proof exec -T app php artisan tinker --execute '(new Database\Seeders\DatabaseSeeder)->run(Database\Seeders\DatabaseSeeder::testSeeders());'
```

The software fixture uses ordinary intake/acceptance, supported Setup-only profile/Kit, Direct Assessment conduct and score Actions. Its helper names explicitly identify test-only synthetic source qualification. Do not use these helpers to qualify institutional norms, physical materials or production records. This additive example leaves one scored/unprepared and one incomplete person in an Open batch and prints their newly issued applicant credentials:

```bash
proof exec -T app php <<'PHP'
<?php
require '/var/www/html/vendor/autoload.php';
$app = require '/var/www/html/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
if (Illuminate\Support\Facades\DB::selectOne('select current_database() as name')->name !== 'nexiam_release_readiness_20261020') {
    throw new RuntimeException('Wrong proof database');
}
require_once '/var/www/html/tests/Support/E2Helpers.php';
require_once '/var/www/html/tests/Support/AdmissionSupportHelpers.php';
require_once '/var/www/html/tests/Support/IndividualReleaseReadinessFixtures.php';
$test = new class('developerReadyReleaseProof') extends Tests\TestCase {};
$actor = App\Models\User::query()->where('email', 'guidance.counselor@nexiam.test')->firstOrFail();
$suffix = Illuminate\Support\Str::lower(Illuminate\Support\Str::random(8));
App\Models\ResultSheet\ResultSheetTemplate::query()->update(['is_active' => false]);
App\Models\ResultSheet\ResultSheetTemplate::query()->create([
    'name' => 'Synthetic individual result proof '.$suffix,
    'mode' => App\Models\ResultSheet\ResultSheetTemplate::MODE_HTML,
    'paper_size' => 'a4', 'orientation' => 'portrait', 'logical_unit' => 'full',
    'content' => '<h1>Synthetic software proof</h1><p>{{applicant_reference}} {{applicant_name}}</p><table><tbody class="scores-rows-placeholder"></tbody></table>',
    'is_active' => true,
]);
$fixture = individualReleaseReadinessFixture($test, $actor, 'developer-'.$suffix);
recordIndividualReleaseExternalFinal($fixture, 'complete', $actor, '82', '7');
$cycle = App\Models\Foundation\AcademicCycle::query()->findOrFail($fixture['session']->academic_cycle_id);
$room = App\Models\Foundation\Room::query()->findOrFail($fixture['session']->room_id);
$booking = app(App\Consultation\Actions\CreateConsultationSession::class)->handle(
    $cycle, $room, 'RELEASE-BOOKING-'.$suffix, now()->addDays(2)->setTime(14, 0)->toDateTimeString(),
    App\Models\Consultation\ConsultationSession::BOOKING_OPEN_FOR_RESERVATION, $actor,
);
echo json_encode([
    'staff' => ['email' => $actor->email, 'password' => 'password'],
    'scored' => ['reference' => $fixture['attempts']['complete']->reference_code, 'access_key' => $fixture['access_tokens']['complete']],
    'incomplete' => ['reference' => $fixture['attempts']['incomplete']->reference_code, 'access_key' => $fixture['access_tokens']['incomplete']],
    'birthdate' => '01-01-2001',
    'batch_status' => $fixture['grading_session']->fresh()->status,
    'printing_path' => '/release/print/sessions/'.$fixture['session']->id,
    'booking_session_id' => $booking->id,
], JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR).PHP_EOL;
PHP
```

This constructor-only helper pattern was exercised against the private PostgreSQL database when creating held case15; it does not call TestCase setup, pin a connection, migrate or reset data. To create further Released/Follow-up/printed examples, repeat the fixture with a fresh suffix, score the selected person, then call the same ordinary boundaries used by this proof: `PrepareResultDocument::handle`, `ReleaseResult::handle(..., MODE_ONLINE)`, `ConfirmPhysicalPrintAction::confirmPrint` and `RecordConsultationDecision::handle(..., 'defer', reason, key)`. Do not set fabricated release/print flags. A physical confirmation in this software-only environment remains a synthetic attestation, not evidence that paper left a printer.

For an applicant-held scoring blocker, assign a scored/unprepared person to an ordinary Draft session, then call `ClearScores::handle` on their actual grading session. The actual retained example is **AY26-00015 / EYGF-EG29 / DOB01-01-2001**, assignment5, Release Day session5, no document, batch Open. Compiled390px proof showed the retained Tentative card, scoring warning, zero Switch Slot buttons and document width390px.

Assets must remain private. The exercised temporary Vite configuration used:

```js
import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import { svelte } from '@sveltejs/vite-plugin-svelte';
import tailwindcss from '@tailwindcss/vite';
import path from 'node:path';
export default defineConfig({
    plugins: [
        laravel({ input: ['resources/js/app.ts'], refresh: false, hotFile: 'storage/app/release-readiness-proof.hot' }),
        svelte(),
        tailwindcss(),
    ],
    resolve: { alias: { '@': path.resolve('resources/js') } },
    build: { outDir: '/tmp/nexiam-release-readiness-build', emptyOutDir: true },
});
```

Save it temporarily as `system/storage/app/release-readiness-proof.vite.config.mjs`, build from `system/` with `NODE_OPTIONS=--max-old-space-size=4096 npm run build -- --config storage/app/release-readiness-proof.vite.config.mjs`, then remove only that temporary configuration after proof. The private build directory must be writable by the build user (here1001:1001); do not chmod/chown shared assets. No shared hot-file or build-manifest switch is needed.

Process actual private jobs with:

```bash
proof exec -T app php artisan queue:work --stop-when-empty --max-time=60 --max-jobs=80 --tries=1 --timeout=45
```

Pest runs use the same private container but the repository's forced SQLite`:memory:` configuration, not the retained PostgreSQL demo. Run focused files serially; concurrent tests sharing fake storage can invalidate artifact evidence.

## Focused verification commands

Use the explicit `proof` helper above. These are bounded feature/compatibility checks, not permission to run a destructive trait on a shared connection. They must run serially because artifact tests use shared fake-storage paths.

```bash
proof exec -T app php artisan test --compact \
  tests/Feature/Consultation/ReleaseWorkspacePopulationTest.php \
  tests/Feature/Consultation/IndividualScoringSchedulingTest.php \
  tests/Feature/ResultSheet/IndividualPreparationPrintingTest.php \
  tests/Feature/ResultSheet/ResultSheetPrintAuthorizationTest.php

proof exec -T app php artisan test --compact \
  tests/Feature/ResultSheet/ResultSheetPrintAuthorizationTest.php \
  tests/Feature/ResultSheet/ResultSheetPrintJobTest.php \
  tests/Feature/ResultSheet/PrintJobItemsTest.php \
  tests/Feature/ResultSheet/ResultSheetPrintedTrackingTest.php

proof exec -T app php artisan test --compact \
  tests/Feature/Consultation/DepartmentReferralLifecycleTest.php \
  tests/Feature/Registrar/EnrollmentEligibilityTest.php \
  tests/Feature/Ingestion/DynamicIngestionPipelineTest.php \
  tests/Feature/Scheduling/CohortAutoAssignFunctionalTest.php

npm test -- \
  tests/frontend/release-day-dashboard.test.ts \
  tests/frontend/simple-online-consultation.test.ts \
  tests/frontend/advising-decision-alternates.test.ts \
  tests/frontend/applicant-release-day.test.ts \
  tests/frontend/registrar-clearance-selection.test.ts \
  tests/frontend/result-preparation-confirmation.test.ts \
  tests/frontend/applicant-release-schedule.test.ts
```

From the repository root: `openspec validate individual-score-readiness-and-release-workspace --strict --no-interactive`. PHP formatting used explicit affected paths with the private container's `vendor/bin/pint --format agent`; no whole-dirty-tree formatter or commit was run. Historical PostgreSQL-only LIKE-escape coverage was skipped by its existing driver guard under SQLite; the separate real PostgreSQL proof above covers locking/allocation rather than claiming that skipped search scenario.

## Feature-only commit isolation

The requested commit is assembled in a separate Git index, not by staging the mixed working tree. Shared files retain the parallel calendar redesign, GWA/requirements, inference-provenance and duplicate-print-job edits outside this feature patch. The narrow `GradingSession` result-set relationship/roster-ID interface is included because the isolated feature tree requires it.

An export of that selected tree, without parallel WIP, passed31 backend behavior cases/428 assertions,4 sidebar/preparation/scoring-hold frontend cases, and69 changed-PHP syntax checks. Snapshot application/test autoload paths and SQLite`:memory:` were independently asserted; its missing `.env` warning was resolved with a synthetic snapshot-only environment rather than copying runtime secrets. No actual shared index or source files were reset to prepare this proof.
