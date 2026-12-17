# Application calendar and opening alerts — implementation handoff

**Status (2026-10-23): granular commits landed and feature enabled on `https://nexiam.dxtechph.online`.** Founder explicitly authorized committing/applying live and reiterated feature-only scope. Section6 records the actual guarded release and acceptance. No push, public demo seeding, account/grant reset or admission-date change occurred; concurrent assets were adopted unchanged rather than overwritten.

## 1. Delivered behavior and authority

- `/setup/cycles` preserves its existing table/cards, separate Create/Edit pages and Activate/Deactivate actions. A compact monthly calendar appears below it, with one set of UTC bounds, opening/deadline/today markers and month navigation. Effective public intake is distinguished from a different primary configuration; separate-window metadata is collapsed instead of duplicating ordinary dates.
- Explicit +1/+3/+10/custom-day confirmation adds to the existing deadline, preserving closing time. Both mirrored cycle/window close dates are previewed and changed together. Ended, inactive, unpublished, foreign, independently bounded or stale targets reject. Fresh GF-21 authorization, institution→cycle→window locking, payload-bound idempotency receipt and old/new/reason audit are atomic.
- Closed `/apply` offers optional email-only consent and mailbox confirmation. Signup creates no ApplicantIdentity, AdmissionAttempt, ApplicantAccount or User. One confirmed signup covers the next actual opening, not annual marketing or an admissions place.
- Homepage, admissions gateway and public desktop/mobile/footer CTAs share actual intake availability. Email handoff prefills an editable email only; it does not log in, submit an application or satisfy application consent. Existing drafts/user edits win. Device memory is opt-in for7days with Forget.
- Scanner GETs do not confirm/unsubscribe/consume tokens. Prefill GET is repeatable until expiry/revocation, binds only a15-minute session hint and redirects to clean `/apply`. Token responses use parsed no-store directives and no-referrer. Hash verifiers and encrypted durable handoffs keep raw tokens out of ordinary outbox/audit payloads.
- Anonymous recipients use the existing versioned templates, outbox, validity checks, mail channel, fenced worker and provider-unknown semantics. They receive mail only, never bell/push rows. Current authored content-schema3 templates render through the existing blueprint renderer rather than blank legacy aliases; HTML and plain-text messages contain usable links.
- Durable availability generations detect scheduled clock openings and genuine close/reopen transitions without treating an ordinary deadline extension as another opening. Per-generation receipts and keyset recovery avoid duplicate scans, stale consent resurrection and starvation behind ineligible rows. Replacement identities use their persisted handoff revision, so unsent A→B→A date corrections do not collide with old superseded content. Unknown external outcomes are not blindly resent.
- A small, lazy, paginated subscriber dialog uses fresh current **`setup.institution.manage` + same institution + Registrar office** scope. Bare cycle access, Guidance, applicant-view capability and institution authority in another office do not disclose addresses/counts. The planned retired Registrar key was not reintroduced. Protected reads are audited without addresses. The Admissions delivery desk can identify anonymous occurrences without fabricating admission attempts.
- Signup limits:6/minute and30/hour per IP,3/hour per keyed-HMAC normalized email;60-second resend cooldown. Token endpoints:30/minute per IP and10/minute per token hash. Standard CSRF and FormRequests remain. Retention defaults:24h verification,7d pending,12mo confirmed waiting,90d terminal address erasure, per-subscription holds, and redaction of frozen-mail PII. These are controlled-development defaults, not a claim of institutional/privacy clearance.

Authority and trace: [proposal](proposal.md), [design §§9–10](design.md), [TRACE](TRACE.md), the two specs, GF-04 subscriber-resource amendment and GF-08 data-class amendment. No new role helper grants or real-user permission changes were made.

## 2. Developer runtime, logins and recreate commands

All commands below run from `system/`. `compose.opening-alerts-smoke.yaml` uses a separate network, PostgreSQL16 database, storage and public-assets volumes, a fixed synthetic encryption key, and Mailpit. It does not import the shared `.env` or connect to shared `nexiam`.

- App: `http://127.0.0.1:18361`
- Mailpit: `http://127.0.0.1:18362`
- Database: `nexiam_opening_alerts_smoke`, user `nexiam_smoke`; expected effective host is this Compose project's `postgres`.
- Staff Registrar: `opening.registrar@nexiam.test` / `Opening-Demo-2026!`; current cycle management and scoped institutional setup granted explicitly to this fictional account.
- Staff negative-scope example: `opening.guidance@nexiam.test` / `Opening-Demo-2026!`; cycle management only, no subscriber visibility.
- Applicant login: **not applicable**. No applicant account/attempt is seeded or created by this feature. `visitor.smoke@example.test` was the synthetic mailbox used through the actual signup/email/confirmation/opening/prefill/unsubscribe journey; it has no portal credential.

```sh
docker compose -f compose.opening-alerts-smoke.yaml up -d
docker compose -f compose.opening-alerts-smoke.yaml exec -T app php artisan tinker --execute 'dump(app()->environment(), config("database.default"), DB::connection()->getDatabaseName(), DB::selectOne("select current_database() as name")->name, config("mail.mailers.smtp.host"));'
# Proceed only when the actual connection is the dedicated database above.
docker compose -f compose.opening-alerts-smoke.yaml exec -T app php artisan migrate --force --no-interaction
docker compose -f compose.opening-alerts-smoke.yaml exec -T app php artisan db:seed --class=ApplicationOpeningAlertsDemoSeeder --no-interaction
npm run build -- --outDir /tmp/nexiam-opening-alerts-build --emptyOutDir
docker cp /tmp/nexiam-opening-alerts-build/. nexiam-opening-alerts-smoke-app-1:/var/www/html/public/build
docker cp public/assets/. nexiam-opening-alerts-smoke-app-1:/var/www/html/public/assets
```

The application image is the existing Compose-built `nexiam-system-app`; build the main Compose app image first if absent, without starting/recreating shared services. Do not copy a private acceptance build into the public runtime.

The demo seeder refuses other database names/environments and never seeds applicants. It preserves existing owned fixture records, edited deadlines, credentials and receipts on replay; it adds the reviewed suggestion catalog and canonical templates without overwriting published versions. Synthetic rows cover pending, verified, consumed, unsubscribed, expired and explicitly labelled terminal-failure delivery. That failure fixture is an expected demonstration state with **no external send attempted**, not fabricated provider evidence.

To deliberately recreate one fixture's page state without a database reset:

```sh
docker compose -f compose.opening-alerts-smoke.yaml exec -T app php artisan tinker --execute 'Database\Seeders\ApplicationOpeningAlertsDemoSeeder::scenario("upcoming");'
# Accepted states: no-active, upcoming, open, ended.
docker compose -f compose.opening-alerts-smoke.yaml exec -T app php artisan admission:reconcile-opening-alerts
docker compose -f compose.opening-alerts-smoke.yaml exec -T app php artisan queue:work --stop-when-empty --max-jobs=100 --tries=1 --timeout=60
```

Fixture code is `OPENING-ALERTS-DEMO`; its primary window ends20days from the current UTC date when a scenario is explicitly recreated. Seeder replay itself does not reset it. At handoff the last explicit scenario is **open**, seven subscriptions remain, the smoke visitor is **unsubscribed**, and applicant identity/attempt counts are both zero. The actual email and delivery records are retained. An extension to November14 and a concurrent one-day extension to November15 were exercised before explicitly recreating the open fixture; their audits/receipts remain.

Production scheduling is registered in `routes/console.php`: reconciliation every minute; purge daily; existing `notifications:recover-deliveries --limit=100` remains the common outbox recovery path. A bounded private worker was exercised, not left running as a production daemon.

## 3. Observed proof

| Check | Observed result |
|---|---|
| Feature backend | **27 passed /236 assertions**, five focused files listed below; SQLite forced by existing isolated test harness inside the dedicated app container |
| Frontend | **21 passed /5 files**, including real token-page hydration, explicit consent/remembering, draft precedence, exact duplicate-STEM catalog options and failed-page retry |
| Build | Final private Vite build passed; output copied only to the dedicated named public-assets volume |
| Formatting | Scoped Pint passed/fixed only affected PHP paths; global `--dirty` formatting was intentionally avoided because hundreds of unrelated user changes exist |
| PostgreSQL | Dedicated migration installation; actual runtime connection identity verified; no-active/upcoming/ended/open queries returned expected states and only open permitted extension |
| Concurrent extension | Two real simultaneous PHP processes against PostgreSQL, same baseline/different request UUIDs: exactly one `committed:2026-11-15 23:59:59`, one `conflict` |
| Actual email | Real shared worker→private SMTP→Mailpit verification and opening messages; both HTML and plain text contained actionable links |
| Actual visitor flow | Closed homepage CTA→Apply consent→email link→explicit confirmation→opening→email prefill→editable Apply; repeating link/reloading preserved edited draft email; explicit unsubscribe completed |
| Actual staff flow | Ordinary private password login→cycles→+3-day before/after confirmation→reload; subscriber dialog showed accepted vs failed states; Escape restored trigger focus;390px viewport/scroll width both390 |
| Catalog prerequisite | Real seeded Apply showed both legacy and Strengthened SHS STEM choices without `each_key_duplicate`; both records and existing values retained |
| Duplicate suppression | Final Mailpit contained3messages: one verification and two opening emails for two distinct recipients; the smoke visitor had exactly one opening email despite extension/reconciliation/reopen probes |
| No applicant scaffolding | Final private ApplicantIdentity count0 and AdmissionAttempt count0; subscriber deliveries were mail-only |
| Token negative boundaries | Real PostgreSQL Action calls rejected expired, superseded, old-generation, wrong-purpose and unknown tokens as invalid, without consuming tokens or changing pending consent; temporary boundary records were transactionally rolled back |
| Unsubscribe-before-send | Real PostgreSQL fanout queued a synthetic opening notice, then explicit unsubscribe ran before the real worker; the worker marked it superseded and Mailpit's message count did not change. All boundary records were rolled back |

Backend command:

```sh
docker compose -f compose.opening-alerts-smoke.yaml exec -T app php artisan test --compact tests/Feature/Setup/ApplicationWindowExtensionTest.php tests/Feature/Setup/ApplicationOpeningSubscriberAccessTest.php tests/Feature/Admission/ApplicationOpeningAlertTest.php tests/Feature/Admission/ApplicationOpeningAvailabilityTest.php tests/Feature/Admission/ApplicationOpeningAlertRecoveryTest.php
```

Frontend command:

```sh
npm run test -- tests/frontend/opening-alert-ui.test.ts tests/frontend/opening-alert-subscriber-dialog.test.ts tests/frontend/opening-alert-page.test.ts tests/frontend/apply-shs-strand-identity.test.ts tests/frontend/calendar-components.test.ts
```

Independent read-only security/spec review findings were repaired and locked by regressions: current vs primary window, missing page bindings/draft ID, failed-page retry, real authored template rendering/Mailable consumer, scanner-safe prefill, consent-generation fencing, recovery beyond500ineligible receipts and non-reusable replacement identities. Browser smoke caught the Svelte `state` prop/rune collision; aliasing the prop and rendering the real page regression fixed it. Mechanical design detector returned `[]` during the bounded implementation pass; no general redesign was performed.

## 4. Private implementation limits and release qualification

- The initial private phase did not publish. Section6 now supersedes that hold with actual live schema/configuration/acceptance evidence; concurrent publication was preserved.
- Additional shared-delivery consumer probe: **35passed /8fixture-setup failures**. Two `NotificationDeliveryTest` cases hit OMR physical-sheet identity prerequisites; six `NoticeMessageDeliverySchema3Test` cases attempted duplicate seeded `examination/reminder` template insertion. No OMR or broad fixture cleanup was made to force green. This is not a full-suite success claim.
- The affected-file ESLint probe was not clean: existing unused bindings and kit/style diagnostics remain; newly introduced reactive Date/query-parameter errors were corrected. No repository-wide lint/typecheck success is claimed. Initial-value Svelte notices remain where one-shot prefill deliberately must not overwrite user edits.
- Early private migration100200 ran before `available_since` was finalized; that isolated database received the nullable column additively without reset. The finalized migration includes it for fresh installs. Public installation used the finalized three scoped migrations under §6, not a private schema copy.
- Mail `delivered` means SMTP/transport acceptance, not human receipt. Physical-device mail/push delivery, production load, real institutional privacy approval and real-user capability assignment were not claimed.
- LSP reported no configured language servers; targeted source/reference inspection was used. All browser tabs were released after acceptance; the isolated Docker services remain for clickable review.

## 5. Pre-release plan and guarded rollback

Founder subsequently authorized the scoped live release described in §6. The following was the release plan; actual backup, provisioning, runtime and acceptance evidence is recorded below. This is operational/product-owner approval, not a claim of institutional/NPC certification. Do not run the demo seeder on public/shared data.

Apply only this change's three additive migrations, individually and in order, not every unrelated pending migration:

1. `2026_10_23_100000_create_application_opening_alert_tables.php`
2. `2026_10_23_100100_expand_notification_recipient_type_for_opening_alerts.php`
3. `2026_10_23_100200_create_application_opening_availability_states.php`

Keep the flag false while migrating/provisioning. Provision missing Admissions template families through the existing idempotent provisioner, preserving published versions:

```php
app(App\Notifications\Templates\ProvisionCanonicalCommunicationTemplates::class)
    ->provision(App\Models\Foundation\Institution::current(), null, 'admissions', ['opening-alert-verify', 'opening-alert-opened']);
```

Verify current `setup.institution.manage` with same-institution/Registrar scope without changing real grants. Keep current assets if another publication already contains the verified feature. Recreate only the matching public app/queue and feature-only scheduler with preserved image/key/provider context; enable the flag consistently. The dedicated scheduler must not activate unrelated OMR/session/reminder work. Preserve UTC instants.

Rollback begins by disabling the flag in the private runtime pin for app/queue, stopping the dedicated opening-alert scheduler and reviewing in-flight claims under the existing unknown-outcome policy. Retain new consent/token/receipt/delivery/audit tables and the expanded discriminator; never shrink/delete history or restore a database over newer writes. The current assets were concurrently published and adopted, not replaced by this release: do not restore the older manifest as an automatic rollback. Keep diagnostics disabled on token routes; retain all backups privately. No new retry/broadcast authority is granted.

## 6. Founder-authorized granular commits and live activation — 2026-10-23

### 6.1 Scope and commits

Founder requested granular commits and live application, then explicitly said to work only on this feature and leave other agents' changes alone. Committed:

| Commit | Scope |
|---|---|
| `25073e7a` | Verified subscription/outbox/schema, scoped reads, deadline extension, routes and runtime selection |
| `735e45e3` | Monthly calendar, extension dialog, public CTA/signup/token pages, stable STEM identity and prefill |
| `bcb3bbc1` | Feature regressions, guarded demo data and isolated/public runtime definitions |
| `e5749301` | Provision only the two opening-alert families, preserving existing published versions |
| `8be27d7d` | Exclude public consent links from request diagnostics |

The source/contracts/release record are committed separately. No Git push, branch switch, shared reset/reseed, orphan cleanup, account/factor reset or real permission grant was performed.

### 6.2 Backups and preservation

Durable host evidence directory: `system/storage/app/private/opening-alerts-live-20261023/`, mode0700; sensitive backups/configuration mode0600.

- `public-before.dump`: consistent online PostgreSQL custom archive,70,836,188bytes; SHA-256 `b2598b7540e81e9dc5fc20f570c1be1cb31a4bf7b444bb52471e71c4d9e40c53`. `pg_restore --list` read3,292archive entries. No restore rehearsal/live restore is claimed.
- `storage-before.tgz`:554,389,690bytes,8,179listed entries; SHA-256 `6423b9c43a70874203170e666e1f0585b9db18b6ce67001f1dc92717d33f940b`. Hot logs, compiled view cache and framework cache were excluded; durable app/framework contents were retained.
- Actual Docker environment/image/mount preimages, root `.env` copy and private runtime pin were captured without printing secrets. The root `.env` itself was not modified.
- Before/after migration/provisioning counts and complete-row digests matched for users, staff profiles/authentication states, applicant identities, admission attempts, result releases and existing deliveries. All19existing template roots and versions retained their exact digests; net additions were the two feature families.
- Initial domain-wide provisioning also filled one absent `clearance-confirmed` default. It was immediately restricted: only that exact, unchanged, newly-created and unreferenced row/version was removed under transaction/ownership/draft/reference guards, and the bootstrap gained an explicit two-slug filter. No pre-existing template or other agent's authored version was removed.

The deployment remained online: additive migrations ran while the feature flag was false. No maintenance mode was entered, no public business dates changed and no public demo seeder ran.

### 6.3 Public schema and canonical templates

Actual connection was verified twice as `nexiam_public_ispsc_20261016` on `nexiam-system-postgres-1`. Applied only:

1. `2026_10_23_100000_create_application_opening_alert_tables`
2. `2026_10_23_100100_expand_notification_recipient_type_for_opening_alerts`
3. `2026_10_23_100200_create_application_opening_availability_states`

The first nested Artisan attempt rejected unsupported `--no-interaction` before applying anything; the corrected guarded call used only the three explicit `--path` values plus `--force`. No unrelated pending migration was applied.

`opening-alert-verify` and `opening-alert-opened` have active version1. Exact provisioning is the four-argument call in §5; replay preserves published versions and creates no other family. Final canonical root/version counts were21/21, from19/19.

### 6.4 Assets and scoped services

During preparation, both live manifests changed concurrently from the captured `7e474ddb…` baseline to the exact verified feature candidate. This release did not restore or overwrite that publication.

- Adopted manifest SHA-256: `fd2f4ea00931c4b7d0ece9a65865db47bb20218f1cf067cb9888b6fb7744b40a`.
- HTTPS entry: `assets/app-Bc6dp7dh.js`, body SHA-256 `b6530820f7d03c8503a321d6fbf33560fda6950dc3d09f5d9835159c5d910241`, matching the verified candidate.
- Both asset destinations matched;559manifest file/CSS/asset references existed and hash-matched. The five feature pages'100-entry/106-file closure had zero unresolved static imports. No reachable worker/binary asset was replaced by this feature release.
- Current asset evidence is `adopted-assets.json` / `adopted-asset-closure.json`; earlier manifests are historical preimages, not automatic rollback targets. The abandoned private transplant stage was not activated.

Activated only `nexiam-system-https-test-app-1`, `nexiam-system-https-test-queue-1`, and new `nexiam-system-https-test-opening-alerts-scheduler-1`. All use preserved image `sha256:84707c1d3d1afa8e6d35eb2de2d3a50dfff2da277d514f18cbb3e462e7329579`. App/queue APP_KEY SHA-256 stayed `2cb74c07a33bc0b5275b0a13ee18a5daf50ad794664f374b0ccfaa0989cc1c85`; no key rotation.

The existing main scheduler pointed at another database, so it was not repurposed or restarted. The new public scheduler uses `APPLICATION_OPENING_ALERTS_SCHEDULER_ONLY=true` and registers exactly:

- minute `admission:reconcile-opening-alerts`;
- daily `admission:purge-opening-alerts`;
- minute `notifications:recover-deliveries --opening-alerts-only --limit=100`.

The opt-in recovery filter selects only anonymous opening-alert **mail**, leaving unrelated admission notices and anonymous push untouched. Default recovery/scheduling behavior is unchanged elsewhere. Actual scheduler logs showed opening reconciliation and no OMR/session/reminder commands.

Public app access output is quiet and `INERTIA_DEVTOOLS_ENABLED=false` is explicit on these public services, preventing consent URLs from entering request diagnostics. Real invalid-token responses retained no-store/no-referrer and no DevTools identifier; the app output contained no token route.

Exact recreation (from `system/`; private pin contains preserved environment secrets, never commit/publish it):

```sh
docker compose -f compose.yaml -f docker/jitsi/compose.https-test.yaml \
  -f docker/jitsi/compose.opening-alerts-live.yaml \
  -f storage/app/private/opening-alerts-live-20261023/compose.runtime-pin.private.json \
  up -d --no-deps --no-build --pull never https-test-app https-test-queue https-test-opening-alerts-scheduler
```

Do not add `--remove-orphans`, change the main `.env`, run all migrations, or replace the current manifest to reproduce this release.

### 6.5 Actual public acceptance and limits

- Ordinary existing Registrar password login rendered `/staff`, then `/setup/cycles`; no account reset or permission grant. Existing Registrar institution-setup scope exposes the dialog; general Admin/Guidance cycle access does not imply subscriber access.
- Desktop1440 and mobile390 showed the preserved list/cards and compact calendar. Extension +3-day preview worked; Cancel was used, not a real period extension. Empty signup dialog loaded, Escape restored trigger focus, mobile viewport/scroll widths were390/390, with no page exceptions.
- Public Homepage→Apply rendered both real STEM catalog options, without duplicate-key/reference exceptions. Current intake remained open with bounds **2026-08-01 00:00:00 UTC →2026-12-31 23:59:59 UTC**; no live cycle was closed/reopened to manufacture signup UI.
- Actual authenticated invalid extension returned422 with `days`; malformed-email/unchecked-consent signup returned422 with both fields, with no subscriber or attempt created.
- Invalid token GET rendered the recovery page with200, parsed no-store and no-referrer, no diagnostics identifier and no page exception. Scanner/expiry/generation/queued-unsubscribe and the closed-state/full-email journey remain the earlier real private/Mailpit proofs; no unauthorized external test mail was sent.
- Existing live SMTP transport authenticated successfully against Plunk and stopped without sending a message. This verifies authentication, not sender/recipient deliverability or human receipt.
- All three public feature services were running/healthy. Final counts:49users,24applicant identities,24admission attempts,0subscribers,0feature deliveries,1availability state,1opening occurrence and0pending jobs. Existing2failed jobs were left untouched; no new failed job appeared.
- Final isolated feature suite: **29passed /241assertions**. The prior21frontend tests/5files and actual HTTPS surface/asset checks remain valid. No unrelated test/fixture repair or full-suite/lint success is claimed.

Privacy, app/queue/scheduler readiness and preservation are in `release-evidence.json`, archive indexes and preservation JSONs. Both acceptance tabs and the isolated CDP browser service were released/stopped. Docker demo services remain available for private review. Current asset publications and other agents' uncommitted work were left alone.
