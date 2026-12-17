# Handoff: Consultation Delivery, Print, and Online Cohesion

**Owning Change**: `openspec/changes/consultation-delivery-print-and-online-cohesion/`  
**Current Status**: BASIC CONFERENCING/EXPIRED-CALL RECOVERY EXERCISED; RECURRING NATIVE HEALTH STALL FIXED — callback deadlines incorrectly called Prosody request cancellation without its receiver, stranding the single-flight probe after a timeout. Both hooks now use receiver-bound cancellation. Native regression failed before and passed after through healthy → timeout → unavailable → recovered, with stale evidence denied. Actual HTTPS applicant detail 16 showed enabled Start online exception; live nonce-bound health returned 200 with fresh verified callbacks. Remote Dokploy remains off/untouched; physical-device/public-Internet and wider P0–P7 acceptance remain unverified.
**Target Runtime**: `system/` via `system/compose.yaml`

**Current checkpoint:** [RESUME.md](RESUME.md) and [NETWORK-TESTING.md](NETWORK-TESTING.md) record current proof, DNS/tunnel boundaries, safe restart commands, paired identities and evidence limits. Healthy Start/Join has no beta label; real unhealthy media remains fail-closed with its safe reason. Prior shared-source/build failures are historical observations, not blanket current availability or all-build certification. Do not reset data or treat basic conferencing as full OpenSpec completion.

The conference proof in that checkpoint is historical: the deployment override below now disables online consultation.

**Deferred online consultation — live, bounded verification:** Founder authorized coordinated activation. `ONLINE_CONSULTATION_ENABLED` defaults false; the variable is absent from the current four service environments, so the default is effective without changing `.env`. Call Start/replay, token/admission, online-bound decisions and invitations are gated; staff/applicant call and policy entry projections and the online-call notice family are hidden. Saved cycle policies, F2F and online result delivery remain independent. The proposal, policy/encounter specs, design and tasks §15 capture the override.

The selected candidate files are also saved outside the repository as `/home/user/.cache/nexiam-online-deferral/candidate.tar.gz` (SHA-256 `2e29681b4a8a6adb0413c0fe6b01b1f9c616d4b4858fb314ea6c6e9967ea7c1f`). This archive contains full staged files, not a safe patch: reconcile each against current user changes before any integration.

Isolated, network-disabled SQLite verification: 51 PHP tests/308 assertions passed across the gate, projections, decision and release suites; four reconciliation cases/55 assertions passed; the notification-family boundary passed 1/19. The integrated decision guard additionally passed 1/7 against read-only mounted source with isolated storage. Policy UI Vitest passed 7/7. `config:show` returned false without the variable and true with it set. Synthetic 390px disabled dashboard rendered and its action menu retained Manage Release Days but omitted Policy settings; the enabled browser recheck failed with Chromium `ERR_INSUFFICIENT_RESOURCES`, so enabled visual acceptance remains open. The wider media test file has two unrelated existing `OnlineConsultationDemoSeeder` failures because its applicant lacks currently required intake fields. Real media shutdown and pending-close retry against Jitsi have not been exercised.

**Activation and re-enable:** Before activation, read-only checks found zero active/pending online encounters in both `nexiam` and `nexiam_public_ispsc_20261016`. Source was integrated after the founder-approved stop of `nexiam-system-app-1`, `nexiam-system-public-ispsc-app-1`, `nexiam-system-queue-1` and `nexiam-system-scheduler-1`; the same containers were restarted, preserving their configuration. On each app, `php artisan consultation:reconcile-disabled-online --no-interaction` reported zero active/pending encounters. All four services reported `jitsi.online_consultation_enabled=false`; the resolver returned false in both apps; both local health endpoints returned 200. The currently published dashboard bundles already condition Policy settings on the server-provided `policy_url`, which is null while disabled; no frontend assets were replaced. No real room termination or authenticated public UI acceptance was exercised.

To re-enable later, first ensure every deployment's web and queue processes run the same disabled config and run `php artisan consultation:reconcile-disabled-online --no-interaction` against each affected database until it reports zero and every room close is acknowledged. Then set `ONLINE_CONSULTATION_ENABLED=true` for every relevant service and reload/recreate those services and any config caches together. Re-enabling must not reopen fenced encounters. Keep media health/control available during reconciliation. Do not reset shared data or apply an old whole-file archive over concurrent changes. The preactivation file backup is `/home/user/.cache/nexiam-online-deferral/preactivation.tar.gz` (SHA-256 `922b305a2744412765c95ae15e573ec488e5af1d9da61c4a56ae663989b4a641`); it is not a blanket rollback instruction. Existing seed credentials and steps in §§2–3 remain historical and unchanged.

---

## 1. Feature Summary

- Setup selects Online or F2F, with optional Allow online exceptions visible only in F2F. Effective permission is Online OR (F2F AND exceptions allowed). Existing bookings and normal F2F forms/decisions remain unchanged; every online encounter still requires explicit Start.
- Existing `ConsultationOnlineException` records are historical evidence only, not authorization. No target/exception CRUD or mandatory reason form is part of the revised cut.
- Online start is an explicit POST and must freshly scope-check actor, eligibility, current document, policy and active same-cycle booking when scheduled. A successful start pins the acting counselor; existing invitation dispatch occurs only after commit.
- Policy modes save independently of media availability. Actual authenticated nonce health verifies installed admission/persistent-lobby/control hooks and bounded-age successful service callbacks; no URL/key-only or unconditional readiness fallback remains.
- F2F without exceptions denies new Start/token/admission and fences existing online access before real termination. Pending is not presented as disconnect success.
- `AdmissionAttempt.current_result_document_id`, document snapshot/manifests, physical-print receipts, and channel-specific result issuance remain separate facts.
- The program-stage fixture records consultation before physical delivery; consultation demo fixtures prepare current documents and print receipts without a release-mode gate.

## 2. Demo Credentials and Expected Fixtures

Synthetic staff accounts created by the standard seeding flow use the checked-in local password `password`:

| Persona | Login | Password | Demo use |
|---|---|---|---|
| Guidance Counselor | `guidance.counselor@nexiam.test` | `password` | Historical seeded consultation, simple Setup policy, and result workflow; do not infer media readiness |
| Guidance Clerk | `guidance.clerk@nexiam.test` | `password` | Guidance workspace and result preparation |
| Registrar Clerk | `registrar.clerk@nexiam.test` | `password` | Intake/application support |

`ConsultationDemoSeeder` historically attempts to create `CONS-TODAY-01` and Juan's exception/encounter fixtures. Those exception rows remain historical only and do not authorize new online starts. Its existing-session early return skips new fixtures on an already-seeded database; a seeder reporting “already seeded” does not prove fixtures exist. An encounter was manually created during prior testing, not verified through a repeatable complete seed path. Inspect current seed state before using any encounter ID; no online happy path or Jitsi readiness is claimed.

| Applicant | Access key | Birthdate | Fixture |
|---|---|---|---|
| Online Portal | `PORT-ONLN` | `2003-09-25` | Historical portal journey with an online result mode; this does not mean online consultation is enabled or authorized |
| F2F Portal | `PORT-F2F2` | `2003-09-25` | Portal journey, F2F result mode |
| Default Portal | `PORT-DEFL` | `2003-09-25` | Portal journey with Guidance-advised default |

These portal journeys are different applicant identities from the named consultation demo candidates. `PORT-ONLN` describes a result-portal fixture; it does not authorize entering Juan's encounter. The earlier instruction to log in with that key and expect Juan's call entry was incorrect. A valid paired test needs the exact encounter's applicant credential, verified without printing secrets into audit output.


The `demo:stage consultation` and `demo:stage program` cohorts pin their own access keys (`CONS-DEM1`, `CONS-DEM2`, `CONS-DEM3`, and `POOL-DEM1` through `POOL-DEM3`, respectively), all with birthdate `2003-01-01`.

## 3. Reset and Seed Commands

Run these from the repository root; all Artisan commands execute in the greenfield Compose `app` service:

```bash
# Destructive greenfield DB/private-storage reset, full base seed, and applicant portal demo journeys
docker compose -f system/compose.yaml exec app php artisan foundation:reset --force

# Rebuild the consultation lifecycle stage fixtures
docker compose -f system/compose.yaml exec app php artisan demo:stage consultation

# Rebuild program-pool fixtures with consultation-linked physical delivery
docker compose -f system/compose.yaml exec app php artisan demo:stage program

# Seed only the named consultation-demo personas/session set when the base seed is already present
docker compose -f system/compose.yaml exec app php artisan db:seed --class='Database\Seeders\ConsultationDemoSeeder' --force

# Seed portal-specific applicant demo journeys when needed
docker compose -f system/compose.yaml exec app php artisan db:seed --class='Database\Seeders\ApplicantPortalDemoSeeder' --force
```

`foundation:reset --force` is destructive: it refreshes the greenfield database and clears private storage before reseeding. Do not run legacy commands or treat the legacy Laravel runtime as the target application.

## 4. Feature URLs

Local development base URL is `http://localhost:18000`.

- Setup consultation policy toggle and truthful readiness: `http://localhost:18000/setup/consultation-policy`
- Result release, printing, and physical handover workspace: `http://localhost:18000/release`
- Staff consultation dashboard: `http://localhost:18000/consultation`
- Consultation direct lookup: `http://localhost:18000/consultation/lookup`
- Online encounter: `/consultation/encounters/{encounter}` is a historical route reference only; no seeded encounter or working call flow is claimed.
- Applicant portal: `http://localhost:18000/applicant/portal`

## 5. Verification

- `DirectConsultationTest`: 7/7 passed.
- `UnifiedConsultationDecisionTest`: core tests passed.
- `ReleaseWithoutDecisionTest`: 2/2 passed.
- `ResultSheetPrintJobTest`: 4/4 passed.
- `ResultSheetPrintedTrackingTest`: 3/3 passed.
- Pint passed.
- Production Vite build passed (7,367 modules).

The full suite is not claimed; these are historical focused/filtered results, not a current audited end-to-end pass. Key media/policy/notification/download acceptance and real two-identity calls were not proved by them. Current runtime evidence and proposed repairs are in [AUDIT-FRONTEND.md](AUDIT-FRONTEND.md); checked task boxes alone are not implementation evidence.

The local media beta now has repeatable paired identities and actual live admission/video/termination evidence (§8). Wider result-notice/print regression and physical-printer/device provenance remain unverified; the historical audit reports are retained and prior P0–P7 blanket completion remains withdrawn. Testing was deliberately limited for this beta at the founder's request.

## 6. Current investigation limits

- Removed weak checked-in signing/admission defaults. Private local environment now has independently generated strong signing, admission, and control secrets, shared correctly with Prosody; values are withheld and no JWT minimum validation was bypassed.
- Four pinned `stable-9823` Jitsi services run from `system/docker/jitsi/docker-compose.jitsi.yml` on the existing application network. Local browser media origin is `https://localhost:18443`; internal authenticated control is `http://prosody:5280/nexiam_admission`.
- Authenticated Setup, owned applicant portal, and call views loaded. The earlier navigation-import HTTP-500 observation is historical, not the current state.
- Existing decision workspace is opened in a separate tab with validated host/attempt/encounter context, preserving the live iframe. The hidden online encounter ID is carried to the existing decision action; normal F2F layout is unchanged.

## 7. Verified simplified toggle surfaces

- Setup consultation policy: `/setup/consultation-policy`. Founder navigation correction: remove the standalone sidebar entry; use Setup → Admission decision support & benchmarks → Online consultation settings. The Consultation header shortcut remains. Benchmark checks and toggle behavior are unchanged.
- Desktop screenshot: `/tmp/nexiam-simplified-policy-desktop.png` proves cycle selection, clean On/Off toggle, and honest media unready callout.
- Mobile screenshot: `/tmp/nexiam-simplified-policy-mobile.png`.
- Consultation dashboard: `http://localhost:18000/consultation` (desktop screenshot `/tmp/nexiam-consultation-dashboard-desktop.png` proves subtle Consultation settings header action, unchanged F2F queue and no intrusive media columns).



## 8. Beta reproduction and exercised proof

Run from `system/`:

```bash
./bin/provision-jitsi-local-env.sh
./bin/provision-jitsi-local-tls.sh
docker compose up -d --no-deps app queue scheduler
docker compose exec -T app php artisan config:clear
docker compose exec -T app php artisan migrate --force --path=database/migrations/2026_10_05_120300_add_media_host_joined_at_to_consultation_encounters.php
docker compose exec -T app php artisan migrate --force --path=database/migrations/2026_10_05_170000_replace_consultation_online_enabled_with_mode_policy.php
docker compose --env-file .env -f docker/jitsi/docker-compose.jitsi.yml up -d
docker compose exec -T app php artisan db:seed --class=OnlineConsultationDemoSeeder --force
```

- Prerequisite: existing synthetic foundation catalog/staff/cycle. No destructive reset was used. Provisioning is idempotent, preserves existing strong values, writes ignored `.env` mode 0600, and does not display secrets.
- Dedicated staff: `online.counselor@nexiam.test` / `password`. Separate from the shared default account to avoid concurrent single-session login revocation.
- Exact paired applicant: `ONLN-CNSL` / birthdate `2004-05-15`, email `online.walkin@nexiam.test`. Observed attempt 4519; use the seed output rather than assuming this ID elsewhere.
- Staff opens Consultation → applicant detail via Start Advising/Re-Advise → subtle online Start/Open action. No online call CTA belongs on dashboard or session roster. F2F exceptions are a secondary optional action, never a replacement for Record Consultation. Applicant uses the owned Join Consultation Call entry; host approval remains native and explicit.
- Local TLS uses a self-signed development certificate. Trust the local media origin before using an embedded call. Browser automation bypassed certificate trust only for this local smoke, not application validation. Remote beta use requires a trusted HTTPS hostname, routable JVB advertisement/NAT address, and appropriate UDP/firewall configuration; these were not provisioned or verified.

Observed checks:

- Shipped Setup: Online selection, F2F-only checkbox, reload/save persistence; F2F without exceptions returned Start 422, checked exceptions returned 200. Policy was left Online. No standalone sidebar policy link.
- Actual encounter 5: pinned host approved the owned applicant, server stored `in_progress`/admission timestamps, remote videos decoded 640×360 with frame counts 701 and 4256 in opposite directions (synthetic browser camera streams, not physical-device proof).
- Final cleaned/persistent-lobby encounter 6: applicant asked before host arrival, request reached the host without applicant reload, host approval recorded `in_progress`; End Conference returned acknowledged closure with timestamp. Applicant saw Consultation closed.
- Decision link opened `/consultation/applicants/4519?encounter_id=6` while the call iframe stayed mounted. Focused server regression proved an admitted online outcome without physical print and rejected another counselor's encounter context.
- Mode/editor frontend: 2 files / 7 passed. Integrated policy/media/F2F/referral run: 36 passed; 7 wider notice-fixture failures were observed. Their score identity and configured-storage source issues were corrected, but the notice suite was not rerun after the founder cut further testing; no all-suite pass is claimed.
- Production Vite build passed with existing warnings. Scoped Pint passed/fixed touched PHP. Mode/host-presence migrations passed. Temporary debug log, diagnostic endpoint, and smoke server/script were removed.
- Screenshot of shipped policy: `/tmp/nexiam-consultation-beta-policy.png`. Prior video smoke screenshot: `/tmp/omp-sshots-1599cdf4f9546407.webp`.


## 9. Detail-only action and LAN UUID correction

- Removed online call actions and their handlers/state from Dashboard and session roster. Applicant detail retains Record Consultation as primary; Start/Open online is plain muted secondary text. F2F exception label is Start online exception, without a badge or reason form.
- Uses existing `newIdempotencyKey()` rather than direct `crypto.randomUUID()`. Error retries retain the same key; changing applicant clears it. Existing owned online encounters link to the actual call route, never back to the same detail page.
- Focused verification: 3 server detail cases / 67 assertions passed; 3 rendered frontend cases passed; production build passed. Actual HTTP LAN origin had `isSecureContext=false` and `crypto.randomUUID` undefined. Dashboard had no online call CTA; detail exception text measured 10.5px, normal weight, transparent background.
- Later live-media health returned `callback_attestation_unavailable`. The detail correctly disabled its action with the safe reason; this correction does not claim a fresh live-call success or bypass that independent gate. Video device access still requires a secure deployment.
- Another concurrent Vite process owned the dev asset marker. Its process/configuration was left untouched; browser verification loaded the built entry/CSS against the real LAN server. Screenshot: `/tmp/nexiam-detail-online-exception-lan.png`. Policy preference restored to Online after exception-mode presentation check.

## 10. Trusted HTTPS basic conferencing — 2026-10-05

- App: `https://nexiam.dxtechph.online`; media/signaling: `https://meet-nexiam.dxtechph.online`. Main local developer URL remains `http://localhost:18000`. The public test frontend is the additive `docker/jitsi/compose.https-test.yaml` overlay on loopback 18002, not a remote Dokploy deployment.
- Staff demo: `online.counselor@nexiam.test` / `password`; applicant: `ONLN-CNSL` / DOB `2004-05-15` (`online.walkin@nexiam.test`). These are synthetic local/testing credentials, not production credentials. Staff enters `/consultation`, opens the applicant detail through the ordinary advising flow and clicks subtle Start online consultation; applicant enters `/applicant/portal` and uses owned Join Consultation Call. Do not invent a fixed active encounter URL.
- Current starting state: policy Online; actual paired applicant attempt 4519/current result document 919; owned smoke encounters through 8 closed and media termination acknowledged. No reset/reseed was run for this HTTPS check. For a new authorized fixture after inspecting DB, existing command is `docker compose exec -T app php artisan db:seed --class=OnlineConsultationDemoSeeder --force`; its old-session early return is not a repair guarantee.
- Dedicated local tunnel and exactly two DNS additions route public HTTPS to app 18002 and media web 18080. Its credential files stay outside source control. The unrelated wildcard/Dokploy tunnel and off remote instance were untouched. Connector/test frontend/media are left running for owner LAN/ZeroTier device checking.
- Actual normal-TLS browser call used independent host/applicant Chrome processes with fake camera/audio devices, P2P disabled and private-network JVB. Both sent and received audio/video; remote video decoded at 640×360. Native host approval recorded admission. End showed Consultation closed to the applicant, stored acknowledged closure/generation 2 and denied a later token request with 409/no token.
- Focused availability checks: 3 files / 10 passed. Scoped PHP Pint completed. Full Vite rebuild failed on unrelated duplicate `tierContent` in `Setup/AdmissionSupport/TabFmStudio.svelte:139`; that file was left untouched. Existing built assets served the verified call. Updated unavailable wording is source-only until the build owner resolves the blocker.
- Recreate/configuration commands and network limitations are in NETWORK-TESTING.md. Clients need LAN/ZeroTier access to JVB UDP/10000; trusted public HTTPS alone does not make that private UDP path reachable from mobile data. No physical-device, TURN, reboot/autostart, same-page decision-modal or full print/result/notice certification is claimed.


## 11. Expired-call recovery — 2026-10-05

- Root cause: detail selection counted expired `invited`/`waiting`/`in_progress` rows as active and offered their forbidden Open URL. Start also treated expired rows as blocking, and idempotent receipts could return an expired call URL. UTC/Asia-Manila comparisons agreed; no timezone/env/TTL change was required.
- Detail now excludes expired rows from reusable calls; future/missing-window or pending-close rows do not expose an owned Open URL. A fresh authorized Start validates ordinary scope/result/policy/media gates, locks and fences the expired online row, increments generation, records audit/close reason and dispatches existing real termination after the transaction. Unknown-window/F2F/live rows still block duplicate Start. Replay preserves command identity but does not reopen expired calls.
- Regression failed before the fix on the stale Open URL. Focused expiry/owned-active/foreign-owner cases passed **3 / 40 assertions**; scoped Pint completed. No frontend rebuild needed for this backend-projection fix; unrelated build/source fallback-copy boundary remains unchanged.
- Actual HTTPS smoke used only owned synthetic applicant 4519/counselor 25: created call 9, shortened only that smoke row's window, reloaded detail and observed enabled Start online exception with no stale Open link, then created/rendered call 10. Old call 9 was `closed_without_outcome`, generation 2, media closure acknowledged; old page returned 404. Call 10 reached waiting, then actual End acknowledged closure. Both smoke calls are closed; owned browser/profile cleaned up. Existing F2F+exceptions preference was preserved.
- Encounter 7's assigned-counselor detail now reports `can_start=true`, `reason=null`, `encounter_url=null`. Reload applicant detail and use the returned Start action; old encounter 7 remains denied until a fresh authorized Start retires it. Never extend/revive its window or redirect an unrelated user around scope checks.

## 12. Live callback readiness and concurrent source boundary

- The unavailable label reflected actual Prosody HTTP 503 `callback_attestation_unavailable`, not applicant eligibility/timezone. Direct authenticated admission/presence probes returned expected 200/business denial and 403 respectively.
- Restored explicit `Content-Length = #body` in both native admission and control-hook HTTP requests, preserving all authentication, nonce and freshness checks. Both hooks passed Lua parsing; no unexpired online encounters existed before local Prosody restart.
- After restart, `https-test-app` reported `ready=true`; encounter 7's assigned-counselor detail returned `can_start=true`, no reason/no stale URL. Actual authenticated HTTPS applicant detail 16 rendered enabled Start online exception and no temporary-unavailability label.
- A later verification could not bootstrap Laravel: undefined `$xiamSessionLockSeconds` at `routes/web.php:256` in the concurrent Xiam route group. No unrelated route repair or guard bypass was attempted. A stable current readiness claim is blocked until that owning cut restores app bootstrap; the earlier positive observation is bounded evidence, not permanent availability.
- Owned readiness browser tab closed. Local tunnel/media/test services retained. For stable testing, settle shared development edits or explicitly provision an isolated code/data snapshot; an extra hostname/port/cookie alone does not isolate shared source.

## 13. Shared bootstrap blocker cleared

The founder authorized fixing the unrelated-but-blocking server errors. Xiam's own change records the route closure capture and missing turn-controller import repair in HANDOFF §24. Actual HTTPS staff/detail rendered, Start online exception was enabled, native health returned 200/nonce match/callback age four seconds and Laravel readiness returned true. No authorization/health bypass, timezone/TTL change, new encounter, reset or remote deployment occurred in that repair. The separate Xiam stale-session preference test remains unresolved; no whole-app/all-suite acceptance is implied.

## 14. Recurring callback-timeout recovery — corrected root cause

- Repeated native health 503 persisted while direct authenticated Laravel admission/presence callbacks returned expected 200/denial and 403 in 0.162/0.187 seconds. The button was therefore correctly fail-closed, but the native verifier could remain stuck after an earlier timeout.
- Both native deadline handlers called `request.cancel()`; Prosody's HTTP cancellation requires the request object. The resulting nil-receiver exception occurred before `resolve(timeout)`/`done()`, stranding the health single-flight promise or admission waiter. Both now call `request:cancel()`.
- **Correction to the earlier framing attribution:** Prosody `net.http` already supplies Content-Length for request bodies. The explicit request-length additions were redundant and removed. Earlier restarts reset the stalled probe and produced temporary positive health; framing was not the recurring root cause. [Primary HTTP/cancellation implementation](https://hg.prosody.im/0.12/raw-file/tip/net/http.lua).
- Permanent native regression `system/tests/consultation-native-health-recovery.lua` loads the real control hook and installed Prosody promise implementation with a controlled callback transport/timer clock. It failed before the fix on nil cancellation receiver and passed afterward through healthy → completed timeout → 503/unavailable → later healthy probe/200 without restart; stale successful evidence is still denied. Admission hook parsing also passed.
- Run from `system/`: `docker compose --env-file .env -f docker/jitsi/docker-compose.jitsi.yml run --rm -T --no-deps --entrypoint lua -v "${PWD}/tests:/tests:ro" prosody /tests/consultation-native-health-recovery.lua`. The ephemeral test container is removed and does not publish ports.
- No unexpired calls existed before loading the corrected hooks via local Prosody restart. Actual HTTPS applicant detail 16 rendered enabled Start online exception with no unavailable label; assigned-counselor projection was `can_start=true`, reason/null and no stale encounter URL. Later authenticated native health was 200, nonce-matched, callback age one second and both callback attestations true.
- No readiness/nonce/secret/freshness bypass, TTL/timezone/policy change, reset, seed, new encounter or remote deployment occurred. Owned browser and incidental diagnostic process were cleaned up; test/media/tunnel services retained. Existing synthetic logins and starting fixture state remain unchanged.


## 15. Release page-opening regression repair — 2026-10-08

Actual `/release` returned HTTP 200 but rendered blank with `ReferenceError: route is not defined`. Both new table/card Batch Print links in `Release/Index.svelte` called the undefined helper and nonexistent `release.batch` name. They now use the existing `/release/print/batches/{gradingSession}` sibling convention. A non-clearing production build passed; actual rebuilt Release and Batch Print #16 rendered without captured page errors. No print submission, delivery receipt, applicant release, consultation transition or session data changed. This closes a page/navigation regression, not the remaining delivery/online acceptance. Cross-session plans and other runtime risks are preserved in the [continuity checkpoint](../../../docs/planning/search-and-runtime-recovery-continuity.md).

## 16. Public hostname connection-reset recovery — 2026-10-15

Owner reported `nexiam.dxtechph.online` resetting connections. Public DNS/certificate validation succeeded, but an actual request returned 502 while the local HTTPS-test origin returned 200. The dedicated connector logs showed concurrent QUIC timeouts on all four connections, including a failed app-bundle request.

Set `protocol: http2` in the existing ignored `system/docker/jitsi/cloudflared-local.yaml` and restarted only the dedicated connector. Its persistent managed service is now `nexiam-cloudflared-http2-recovery`; the prior `nexiam-cloudflared-local-conferencing` process is stopped. The same tunnel, credentials, exact hostnames and origin ports remain; remote Dokploy/wildcard routing and app/media containers were not changed.

Ingress validation passed; new connection registrations report HTTP/2 and local connector readiness reports four healthy connections. Three rounds across public home, staff login, `/up` and the referenced 516,613-byte app bundle returned **12/12 HTTP 200**. Real public Chromium homepage/login rendered without captured page errors. No authentication credentials were needed for this availability check, and no reset/seeder/migration/applicant mutation was run. Existing demo logins and fixtures are unchanged.

Resume command remains `cloudflared tunnel --config docker/jitsi/cloudflared-local.yaml run nexiam-local-conferencing` from `system/`, with top-level `protocol: http2` retained. The connector is persistent in the current process manager; reboot/autostart and long-duration uptime are not certified. See NETWORK-TESTING's recovery section for the transport tradeoff and exact evidence.

## 17. Printing workspace queue CTA removal — 2026-10-15

- Founder direction: `/release` is the printing workspace; remove its “Day of Release queue” header CTA. Removed both template-manager/non-manager branches of that link and its unused icon; retained the permission-gated Result templates action. No route, release command, encounter, print receipt, or authorization behavior changed.
- Route inventory: `/release` and `/printing-of-results` render the printing workspace; `/consultation` and `/day-of-release` render the encounter/queue workspace. There is no dedicated staff online-result-release GET page in the current registered routes. `POST /release/{attempt}` remains the existing release command. Online consultation is separate: applicant-detail Start/Open leads to `/consultation/encounters/{encounter}`; this is a call page, not digital result publication. Applicants view released results at `/applicant/results`.
- Verification: Compose `route:list --path=release` and `--path=consultation` executed; production build exited successfully with existing Svelte/OMR warnings; scoped UI detector returned `[]`. Authenticated compiled-browser `/release` checked at 1365×768 and 390×844: queue CTA absent, Result templates retained, Batch Print links retained, mobile document width 390px. No print/release mutation was submitted; no physical-printer or online-publication happy-path claim.
- Existing synthetic Guidance login: `guidance.counselor@nexiam.test` / `password`, staff entry `/login`. Current printing overview contains two sessions. Existing seed/recreate instructions in §3 remain unchanged; no reset/reseed/migration was run.

## 18. Confirmed F2F Release Day → downloadable portal copy (2026-10-19)

### Delivered contract

Founder approved automatic portal softcopy after latest confirmed approve/modify/override F2F outcome. `RecordConsultationDecision` pins its current document/version on the F2F encounter and queues through `QueueConsultationPortalCopy` after commit; decision rollback emits nothing and delivery failure does not undo the clinical outcome. `GenerateConsultationResultPdf` renders only the frozen template source/settings and applicant snapshot, persists an encrypted checksummed PDF, and queues `IssueConsultationPortalCopy`. Existing `DeliverResultAction::issuePortal` supplies attributable portal receipt and existing `result.digital_issued.v1` notices, now linking My Results. No inferred physical handover or printer receipt.

`ApplicantResultAccess` supplies exact-current-document, own-identity portal availability to Results, Release Day, Home and delayed notice validity. It validates bytes through `ResultDocumentPdf`, including encrypted storage, size, SHA-256, PDF signature and document-owned result/print-item path. Physical-only, stale, foreign, failed, missing, corrupted or withdrawn copies cannot be downloaded. Automatic receipt pins exact approved decision and completed F2F encounter; newer refer/defer blocks it. Withdrawn document access is not resurrected by duplicate jobs or another automatic decision. Explicit online issuance remains independent of attendance; existing legacy mode receipts require a verified artifact, with no physical-handover bypass.

My Results serves the stored PDF with `private,no-store`, attachment download and a separate inline print link; it no longer renders live scores/current templates on download. Completed pending work says **Preparing your official PDF**; terminal/unrecoverable source failures say unavailable. Home's merged release milestone offers **View My Results** while the booking destination remains before completion. The actual first unlocked rendering exposed duplicate score aliases causing Svelte `each_key_duplicate`; read-only score rows now use list position, covered by a regression, leaving the PDF/score domain unchanged. Existing authored online-release mail/PDF configuration remains untouched; automatic copy notice is the existing link-only event, not a new attachment path.

### Exercised verification

- Final focused parallel Pest: **39 passed / 549 assertions** across lifecycle, Results, Home, digital-copy notice and release-without-decision files, excluding only unchanged `Home preserves scheduling completion and advances Exam Day when monitoring starts`. Full five-file attempt had **39 passed / 1 failed / 556 assertions**; that unrelated past published-exam fixture projects scheduling current rather than done, outside this repair. No full-suite claim.
- Final frontend: **18 passed / 3 files** (`applicant-results`, `applicant-portal`, `registrar-clearance-selection`). Final Vite **1m 3s** with existing Svelte/chunk warnings; scoped Pint and strict owning OpenSpec passed. Scoped detector returned `[]` before the final read-only-row identity fix; no broad lint/typecheck claim.
- Corrections during integration: two missing PHP class closers, two test imports, ignored fixture current-document mass-assignment, duplicate test identities, mail baseline contamination and stale URL/header assumptions were corrected. Initial parallel CLI did not accept multiple paths; a temporary exact-file XML runner was used and removed. These earlier failed attempts are not counted as passing.
- Actual isolated browser login used key/birthdate, not an injected auth session. Before outcome, direct PDF GET returned **403**. After actual approve, My Results rendered Preparing. Real queue worker ran generation→issuance→notices. A second ordinary walk-in approve independently completed automatically (no reconciliation): attempt 3, decision 4, portal receipt 2, **221,364-byte** PDF. This proves the normal trigger, not only a manually invoked action.
- Applicant 1/receipt1 served **221,355 bytes**, `%PDF-`, SHA-256 `a5a64397bc70d48f127b219678a3ddf4e3ca063a7256dddcf81fe951aaf48e8f` for both attachment and inline requests, each **200 application/pdf** and `no-store, private`. The same bytes were saved and inspected: LibreOffice PDF1.6, two pages, existing 612×936pt template, correct Juan Dela Cruz/AY26-00001 identity and six printed aptitude rows. No template pagination redesign is claimed.
- Compiled Chromium desktop **1440×900** and mobile **390×844** showed Download/Print; mobile document width390, Home **View My Results** navigated correctly. Final unlocked page had no JS error after the alias-key repair. A native download click was exercised, but the harness did not expose a saved browser-download receipt; verified HTTP attachment bytes and separately saved response are the file proof. Browser closed.
- Existing mail worker delivered one synthetic message through Mailpit: **Your digital result is available**, recipient `cons.pending@nexiam.test`, My Results URL on isolated port18010, **zero attachments**. Existing email provider policy and independently configured release notice were not changed.

### Clickable isolated demo / safe recreation

- Container **`nexiam-portal-copy-smoke`**, Compose app image/source bind, separate named volume **`nexiam_portal_copy_smoke_storage`**, SQLite `/var/www/html/storage/portal-copy.sqlite`, file sessions/cache and database queue; port **18010**. Resume `docker start nexiam-portal-copy-smoke`. No shared database reset, reseed or result mutation was performed.
- Applicant: access key **`COPY-7K9M`**, birthdate **`2004-05-15`** (UI `05-15-2004`), Juan Dela Cruz, attempt1/reference `AY26-00001`; `/applicant/login`, `/applicant/portal`, `/applicant/results`, `/applicant/results/pdf?presentation=attachment`, `/applicant/results/pdf?presentation=inline`. Current starting state: approved F2F, frozen PDF ready, portal receipt1, download available.
- Staff: existing isolated **`guidance.counselor@nexiam.test` / `password`**, user7. Staff browser sign-in was not exercised in this cut. Existing demo seeder records include Pedro Penduko attempt3, now approved/current portal receipt2.
- To recreate in a **new disposable-only database/volume**, run migrations, seed the standard test foundation (`require_once base_path("tests/Support/E2Helpers.php"); seedE2Foundation();`), then `PublicIntakeConsentDemoSeeder` and `ConsultationDemoSeeder`. That yields pending/ready Juan and Pedro plus approved Maria. Pin a disposable own-applicant access challenge with the approved access-key action/fixture convention; do not reset a shared login. The temporary smoke harness was removed after verification; the surviving isolated container retains its own key/data.
- Process jobs: `docker exec nexiam-portal-copy-smoke php artisan queue:work --stop-when-empty --tries=3 --timeout=120`. For a queued generation failure, use ordinary failed-job retry only after repairing its actual source/prerequisite; a missing historical frozen source is not reconstructed from today's template.

### Existing reported case and bounded recovery

Full identity is now verified read-only: **Christine Collado Lopez**, attempt28/reference **AY26-00016**, latest approve decision5 by staff7, deterministic linked F2F encounter7, current ready PDF and no publication. Earlier name search treated Collado as a surname and missed her middle name; that uncertainty is resolved. No credential change, impersonation or shared protected-result issuance was performed.

For one specifically authorized existing case, ordinary bounded recovery is `php artisan results:reconcile-portal-copy 28 --actor=7` in the correct public app runtime, followed by its ordinary queue worker. It reports queued/already-issued/ineligible/reprepare-needed, resolves only deterministic encounter provenance and rechecks current artifact, actor, decision, document and withdrawal. Do not run a bulk loop or use a GET to publish. This command was exercised only against isolated attempt1 (`queued`, then real worker generated/issued); **not executed for Christine** under the shared protected-data-write restriction. No claim that her historical portal access is already repaired.


## 19. Release Day reliability, decision updates and honest program options (2026-10-19)

### Delivery

- Restored missing `ConsultationEncounter` import in `ApplicantReleaseDayController`. Existing route regressions failed **2 cases** with the exact reported HTTP500/missing-class exception before repair. No catch/suppression or fake encounter.
- Release Day distinguishes approved completion, appointment and verified PDF availability. `result.available` means actual PDF access; separate `review_available` keeps My Results reachable while preparing/unavailable/withdrawn. Latest defer/refer removes old approved completion and shows neutral follow-up copy. Expired/unready online invitations expose no join link or private room/key/notes.
- New `ReleaseDayDecisionNotice` persists **in-app-only** `release_day.decision_recorded.v1` / `release_day.decision_recorded` inside each new decision transaction. Generic **Release Day update** links `/applicant/release-day`, pins exact decision/attempt/identity/institution/cycle/generation and enqueues after commit. Replay/rollback safety and latest decision/attempt validity apply to delayed workers and inbox projection. Existing PDF-issued in-app/mail remains independent; no new email setting/provider or attachment.
- Record Decision now exposes primary recommendation and optional deliberately selected allowed alternatives before the long catalog/notes. Add starts blank; invalid/blank/duplicate rows prevent Save. Reopening preserves recorded defaults/options/bases. If no default is provable, staff must explicitly select a primary while retaining saved options; no first-row/applicant-selection inference. Switching to Endorse does not reset a saved primary to P1. Note label is Guidance Notes & Findings.
- Program Choice projects existing action readiness, current-pool declines and confirmed-clearance freeze. One option shows recommendation/confirmation without a fake chooser; multiple options show only recorded alternatives; no-pool/pre-release/deferred/locked states are honest waits. Guidance approval never implies applicant acknowledgement. Active Guidance-source rows without acknowledgement stay awaiting confirmation. Real alternatives remain available after acknowledgement under ordinary transfer rules; existing cancellation stays separate even for one option. No placement/quota/domain-command policy changed.

### Verification and limitations

- Focused Compose parallel Pest **51 passed / 902 assertions** across ReleaseDay, Results, ProgramChoice, DecisionNotice, F2fPortalCopyNotice and PortalCopyLifecycle files. Frontend **29 passed / 5 files**; final counselor-label subset **6 passed**. Final Vite **1m12s** passed with existing Svelte/chunk warnings; scoped Pint, strict OpenSpec and scoped design detector `[]` passed. No full-suite/lint/typecheck or universal applicant-portal claim.
- Initial notice test fixtures had redundant global RuntimeException import, duplicate synthetic identity names and a same-cycle duplicate-attempt insert; corrected those fixtures (distinct names/separate next cycle), not production constraints. Temporary exact-file runner removed afterward.
- Actual isolated Guidance login used the real modal on Enrique6. Blank alternate Save was rejected; staff deliberately saved **BSIT primary + BA-Psych alternate** together (decision5/version1). Reopen retained both. Worker delivered the generic update before PDF generation. Normal applicant-key login saw completed Release Day, PDF preparing and a review link; the bell showed the safe update, and following it from Program Choice opened Release Day.
- Subsequent ordinary generation/issuance made PDF GET **200 application/pdf** and `result.available=true`. Pre-release Program Choice showed recorded BSIT without blocked writes. After issuance, it offered explicit confirmation plus the actual BA-Psych alternative. UI confirmation persisted acknowledgement while retaining legal alternatives/cancellation. Maria's sole-BSIT case showed confirmation without a chooser; confirming removed the redundant acknowledgement control without adding options.
- Compiled 1440px/390px screenshots inspected for counselor modal, Release Day and single/multiple Program Choice; widths stayed within viewport. Actual own-applicant navigation GET smoke returned **12/12 HTTP200**: Home, application, exam schedule/day/scoring, release schedule/day, Results, Program Choice, clearance, Messages and access history. These are response/navigation checks, not full interaction coverage for all12 features.
- Isolated SQLite contention caveat: a confirmation returned `database is locked` while synthetic PDF/notification jobs ran; UI retry after workers settled succeeded. One synthetic issuance job also retried before completion. No suppression/database workaround added; PostgreSQL contention acceptance not claimed. First private Chrome launcher timed out; dedicated headless profiles then worked. No other agents' tabs were closed or their browser profiles reset after the founder's parallel-work warning.

### Clickable isolated demo and recovery

- Reuse §18's container **`nexiam-portal-copy-smoke`**, separate storage volume/SQLite and port18010. Staff **`guidance.counselor@nexiam.test` / `password`**, user7, was authenticated normally. Acceptance set BSIT and BA-Psych quota rows to50 each **only in isolated SQLite**, never live capacity.
- **Enrique Gil**, attempt6/AY26-00006: key **`ENRQ-7K9M`**, birthdate **2004-05-15** (UI05-15-2004). Current state: approved F2F, acknowledged BSIT, recorded BA-Psych alternative, stored PDF issued, decision update read and later PDF notice present.
- **Maria Santos**, attempt2/AY26-00002: key **`MARI-7K9M`**, same birthdate. Current state: sole BSIT acknowledged, no chooser, stored PDF issued. Bounded historical reconciliation was exercised **only on isolated attempt2**, via `results:reconcile-portal-copy 2 --actor=7`, then ordinary queue.
- Entry `/applicant/login`; feature URLs `/applicant/release-day`, `/applicant/program-choice`, `/applicant/results`, `/notifications`; counselor `/consultation/applicants/6`. Resume `docker start nexiam-portal-copy-smoke`. Disposable-only recreate: §18 migrations/test foundation/PublicIntakeConsentDemoSeeder/ConsultationDemoSeeder, then named synthetic own-applicant challenges using the existing fixture convention. No shared key reset. A new printed/pending Enrique fixture can be endorsed in the real modal with BSIT and optional BA-Psych; `queue:work --once` delivers its decision notice first, then `queue:work --stop-when-empty --tries=3 --timeout=120` finishes PDF work. Never seed/change quotas/challenges on shared data.
- Read-only public evidence: Christine **Collado Lopez**, attempt28/AY26-00016, approve + sole **BEEd** pool/default pending acknowledgement and no current publication; attempt21 has BSIT-only active Guidance source without acknowledgement. Historical records were not rewritten to look complete. §18's authorized named reconciliation remains necessary for missing historical portal issuance; no notice/decision backfill or impersonation.
- Parallel-work boundary: preserved unrelated edits and scoped formatter paths. No shared reset/reseed/protected-record write, broad rollback, remote deploy or public/HTTPS build-bind copy. Main source/isolated compiled acceptance is not a concurrent public-rollout claim. Temporary harness/runner files removed after checks.

## Authorized public recovery for AY26-00016 (2026-10-19)

This supersedes the earlier “not executed for Christine” recovery status only for the named case. Founder explicitly selected **Repair the missed automatic issuance** after the public account remained on Preparing. This was authorization for live-record recovery, not a new business approval or a second staff release requirement.

- Actual public origin is `nexiam.dxtechph.online`, routed to port18002 / `nexiam-system-https-test-app-1`, database `nexiam_public_ispsc_20261016`. Before recovery: attempt28 / AY26-00016 had latest approved decision5, completed linked F2F encounter7 and an already verified ready PDF, but zero portal receipts, zero queued copy jobs and zero failed copy jobs. The inferred pending state misleadingly claimed PDF preparation; refreshing could not enqueue missing issuance.
- Ran only `docker exec nexiam-system-https-test-app-1 php artisan results:reconcile-portal-copy 28 --actor=7 --no-interaction`. It queued ordinary issuance; the existing public worker produced portal receipt2 linked to the existing decision5/encounter7. Access became available=true/pending=false; physical_handover_at remained null. No new decision, score edit, PDF regeneration, credential reset, migration, seed, mass backfill or shared-local recovery.
- Replayed the same ordinary command: **The current result document already has a portal issuance.** The operation remains scoped to one approved case; it does not introduce a GET-side publication or a manual business gate after F2F approval.
- Authenticated normally on the actual public HTTPS portal using the existing applicant credential, without resetting it or injecting an authenticated session. My Results rendered Download Official Result Sheet (PDF) and Print Official Result Sheet. Attachment and inline requests both returned **200 application/pdf**, correct AY26-00016 disposition, `no-store, private`, **221,234 bytes**, `%PDF-`, SHA-256 `f0caa1ce99021c4b86e9a859123a55f96f51b66cb9d096174f4639f8b8516144`. Desktop screenshot inspected; no captured JavaScript error. Raw live access key/birthdate are deliberately not copied into repository documentation.
- Existing F2F automation is still decision-triggered: `RecordConsultationDecision` schedules approved-outcome work after commit; eligibility requires latest approve/modify/override, a completed F2F encounter, current finalized result and current issuer authority. `PrepareResultDocument`/printing alone does not invoke portal-copy issuance. No print/preparation-only public record was altered to manufacture proof.
- Current starting state: this existing public account can open `/applicant/results` and download/print its issued private PDF. No reset or recreation is appropriate for this protected record. Other historical cases were not reconciled. This operation does not change the pending-state classifier or claim that every legacy Preparing case has an active job, nor does it certify a newly recorded public decision end-to-end.

## Released applicant aptitude table — frozen-record parity (2026-10-19)

- Founder reported eight rows instead of the six released aptitude areas. `ConsultationScoreProjection` iterates all active catalog entries, while `BenchmarkInputSchema` canonicalizes VERBAL/PROFILE_VERBAL and QUANT/PROFILE_QUANT to the same consumer codes but retains each entry's name. `ReferenceCatalogSeeder` contains both pairs. The applicant table incorrectly used this expanded live profile, not the document it described as the released examination record.
- Corrected only `ApplicantResultController::show`: after the unchanged own-applicant/current-issued-document gate, map frozen `snapshot_payload_json.scores` to the existing table DTO. Preserve frozen names, codes, order and converted values; keep numeric zero available and missing conversion unavailable. Do not truncate to six, infer aliases from equal values, delete catalog entries or change recorded scores. Six is the row set of this issued result, not a global cap for every approved instrument.
- Authority/disposition: FR-018/019/030/031, E2-S13–S16 and the delivery owner's frozen-document requirement; legacy `AptitudeAreaSeeder` lists the six official named constructs, while modern reference/profile fixtures also contain internal profile entries. Preserve released document history; rewrite only the applicant table source. Broader typed-profile/staff projection work remains with its existing scoring owner.
- Regression proof: two new endpoint cases failed before with the expanded live rows. Final isolated network-disabled SQLite run of `ApplicantResultTest.php`: **15 passed / 316 assertions**. Tests cover live catalog additions/renaming after release, exact frozen row/value preservation, zero and no raw/percentage fallback. Scoped Pint passed; no shared application tests, reset, seed or migration.
- Actual public HTTPS applicant login and My Results showed exactly six frozen rows and no Profile Reasoning extras at 1440px and 390px; screenshots inspected, mobile document width390, no captured browser errors. The existing PDF still returned **200 application/pdf**, **221,234 bytes**, SHA-256 `f0caa1ce99021c4b86e9a859123a55f96f51b66cb9d096174f4639f8b8516144`. No score, decision, document, release or credential rewrite; the already-issued PDF was not regenerated.
- Backend-only correction is active through the existing public source bind; no frontend source/build or public asset replacement was needed. Existing protected AY26-00016 login is unchanged and raw credentials are not copied here. No new synthetic applicant or clinical scenario was seeded. Live consultation/benchmark projections are intentionally unchanged; this cut does not certify all other score consumers or close the broader scoring refactor.
