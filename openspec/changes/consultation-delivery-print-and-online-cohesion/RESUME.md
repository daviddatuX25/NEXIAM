# Consultation delivery — basic HTTPS conferencing checkpoint

**Checkpoint:** 2026-10-05. Basic host/applicant conferencing is now working at the owner-authorized public HTTPS origins, with private LAN/ZeroTier JVB media. Actual encounter 8 passed explicit native admission, two-way synthetic audio/video, acknowledged End/disconnect and post-close token denial. This supersedes the paused callback-attestation snapshot below, not the wider OpenSpec acceptance. Remote Dokploy remains off and untouched. See [NETWORK-TESTING.md](NETWORK-TESTING.md#current-local-https-setup-and-exercised-proof--2026-10-05) for exact configuration, restart commands and evidence limits.

**Later stop boundary:** Staff detail subsequently returned 500 while shared Inertia/Xiam middleware reported missing `App\Ai\Policy\XiamModePreference`, confirmed absent in the public test container. Founder requested ending work rather than investigating the unrelated cut. Treat the successful basic call as exercised evidence, not a claim that the current whole app surface is healthy. Local HTTPS/test services remain running; owned test browsers are closed.

## Current state and correctly bounded evidence

**Availability:** Healthy calls expose the ordinary subtle Start/Open and owned Join actions, without a beta label. Keep unverified/unavailable readiness fail-closed and retain the concrete safe staff reason. Source fallback copy now says temporarily unavailable; 10 focused rendered cases passed. New compiled fallback assets are blocked by an unrelated duplicate `tierContent` declaration in `Setup/AdmissionSupport/TabFmStudio.svelte:139`; the actual HTTPS call used existing built assets. Do not suppress that error or modify the unrelated owner’s source in this cut.

- Consultation policy is Online by default for a new/unsaved row, or F2F with an optional F2F-only online-exceptions toggle. No exception CRUD/reason form or standalone sidebar policy link. Ordinary F2F forms and decision behavior were kept unchanged. Online Start/Open is a subtle secondary action on applicant detail only, not dashboard/session roster.
- Focused detail behavior was verified earlier: 3 server cases / 67 assertions, 3 rendered frontend cases; production build passed. The insecure HTTP LAN path lacked `crypto.randomUUID`; code now uses the shared `newIdempotencyKey()` with stable retries. These checks do not prove current live media readiness.
- Earlier self-signed local synthetic-camera runs and the later failed callback-attestation snapshot are historical. Current trusted HTTPS proof used no certificate bypass: two independent browser processes exchanged audio/video through JVB with P2P disabled. This is not physical camera/device or independently routed Internet proof.
- Historical page-render failure from the missing `StaffNavigationBuilder` import was subsequently fixed; it is not the current identified media blocker. Do not repeat the old HTTP-500 claim as current.
- Historical short checked-in Jitsi secret defaults were removed and private local strong secrets were provisioned. Never copy, display, commit, or request their values. Correct secret length/shared configuration alone does not establish a valid media integration.
- A small number of wider notice-fixture issues (score identity and configured-storage source) were corrected, but the notification suite was not rerun after those corrections. Mark them **unverified**, not passed.
- Earlier separate-tab consultation decision-context check, hidden encounter-ID submission, regression against a printed online outcome, popup URL, and iframe preservation were exercised. This is not completion of the approved same-page decision modal, full print/release audit, or release audit trail.

## Prioritized remaining work

1. **Preserve truthful media health and finish the workspace build boundary.** Readiness was positively healthy for encounter 8 without override; keep callback/admission/control freshness and fail-closed guards. Resolve the unrelated TabFM build blocker with its owner before rebuilding the new unavailable-state copy. No full-suite pass or production rollout is implied by the focused conferencing checks.
2. **Verify the implemented lifecycle instead of repeating historical missing-code claims.** Explicit scoped Start/invitation, owned portal entry, native wait/admit host/member enforcement, admitted receipts, generation/window/duty checks, and fence-before-close with actual acknowledged control now exist and have bounded local evidence. Reconcile each historical media finding against current code, then verify failure/rejoin/remove/reassign/security paths on independently routed devices. The separate-tab decision context is an interim integration; same-page modal reuse and full physical/result workflow acceptance remain open.
3. **Finish document and print authority before trusting delivery.** Freeze rendered inputs/template and artifact manifest to the prepared document; establish immutable current-pointer/successor revisions; require exact-current confirmed print receipts; eliminate inferred/legacy physical-print evidence and release-ID guessing; require scoped, payload-bound idempotent commands and exact batch receipts/correction behavior.
4. **Complete real delivery and applicant access.** Wire the existing delivery action through ordinary scoped HTTP/UI paths, physical handover attestation, portal-only issuance/retraction and authenticated owned-document download. Current release-mode/live-profile fallbacks and legacy writers must not stand in for exact current issuance or handover proof.
5. **Complete notifications and all consumers.** Add missing canonical templates, event producers, generation-aware cancellation/suppression, correction restoration, reminder policy, and workflow-scoped operations. Rerun the corrected notice regression only when authorized; it currently has no post-fix pass evidence.
6. **Migrate assistant schemas, fixtures, and old callers.** Finish @2 payload/execution identity and pending @1 invalidation, replace contradictory release-ID/timestamp test callers, and make all named demo seeders rerunnable and identity-correct. Preserve selection, quota, enrollment, privacy, and current-issued-document gates.
7. **Only then execute parent-authorized end-to-end acceptance.** Required surfaces include all four consultation medium/path combinations; document snapshot/successor/print/correction/batch scope; delivery and own portal download/privacy/retraction; notification producer-to-consumer behavior; assistant replay; current seeded applicant ownership; authenticated desktop/mobile same-page call with iframe persistence; and real pinned media join/admit/remove/rejoin/end/failure across independently networked devices. Physical printer/device provenance and remote deployment remain separate evidence gates.

The three read-only audit reports contain the exhaustive findings, task-by-task coverage, normative requirement matrix, and proposed repair details: [AUDIT-WORKFLOW.md](AUDIT-WORKFLOW.md), [AUDIT-MEDIA.md](AUDIT-MEDIA.md), and [AUDIT-FRONTEND.md](AUDIT-FRONTEND.md). Treat all remaining P0–P7 boxes in [tasks.md](tasks.md) as the full acceptance inventory; checked boxes are not blanket completion proof. In particular task 8.6 remains open pending the wider notice-regression gate. Do not mark the change complete from the beta evidence.

## Commit boundary in the shared workspace

This is an owned-module checkpoint in a workspace with extensive unrelated pending changes. Private `.env`, generated Jitsi state/certificates, compiled assets, and unrelated OMR, Xiam, governance, chat, staff-auth and public-communications work must not enter this commit. Shared decision/referral, notification and document-authority integration depends on other pending cuts; preserve those working-tree changes and coordinate their owners before attempting an isolated clean-checkout acceptance run. Do not claim this checkpoint independently certifies the whole repository or P0–P7 integration.

**Latest verification boundary:** The paused-note changes initially passed 9 focused rendered cases and a production build. A later portal-readiness guard passed its isolated rendered case. The broader detail-suite rerun was blocked before execution by a concurrent, unrelated `AptitudeRadarHexagon.svelte:119` invalid closing-tag edit; that file was left untouched. The selectively staged PHP and Svelte integration blobs passed syntax checks. Rebuild the complete workspace after that component's owner finishes; do not mistake earlier assets or isolated checks for a final whole-workspace build.

## Local resume prerequisites and safe commands

Use only the greenfield runtime in `system/` via `system/compose.yaml`. Do not run `foundation:reset --force`: it destroys the greenfield DB/private storage. Do not run any seeder until existing local data has been inspected; `ConsultationDemoSeeder` may early-return on an existing session and does not reliably reconcile fixtures. No command below prints or embeds secret values.

The following is the historical local self-signed provisioning sequence. For the current trusted HTTPS test setup use NETWORK-TESTING.md instead; retain private configuration and do not reset or reseed existing data. Run from `system/` only:

```bash
./bin/provision-jitsi-local-env.sh
./bin/provision-jitsi-local-tls.sh
docker compose up -d --no-deps app queue scheduler
docker compose exec -T app php artisan config:clear
# Only if migration status shows these are not already applied:
docker compose exec -T app php artisan migrate --force --path=database/migrations/2026_10_05_120300_add_media_host_joined_at_to_consultation_encounters.php
docker compose exec -T app php artisan migrate --force --path=database/migrations/2026_10_05_170000_replace_consultation_online_enabled_with_mode_policy.php
docker compose --env-file .env -f docker/jitsi/docker-compose.jitsi.yml up -d
```

The provisioning scripts are idempotent and preserve existing strong values; ignored env files have restrictive permissions. Do not echo env files, paste credentials into chat or rotate secrets casually. Current HTTPS configuration uses the dedicated additive Compose overlay and local tunnel documented in NETWORK-TESTING.md. Service startup alone is not health/admission proof; keep Start disabled if live callback attestation fails.

If an authorized fresh/demo fixture is needed after inspecting DB state, use the existing paired identity recorded by the beta run (not the unrelated `PORT-ONLN` identity): staff `online.counselor@nexiam.test` / `password`; applicant access key `ONLN-CNSL` / birthdate `2004-05-15`. The observed attempt was 4519; use current seed output/ownership rather than assuming that ID. Prior seeding command was `docker compose exec -T app php artisan db:seed --class=OnlineConsultationDemoSeeder --force` from `system/`; do not assume a rerun repairs an old fixture. Never substitute `PORT-ONLN` (`2003-09-25`), which belongs to a different identity. These are local synthetic demo credentials, not production credentials.

Applicant/staff base URLs previously used locally: `http://localhost:18000/applicant/portal`, `http://localhost:18000/consultation`, and `http://localhost:18000/setup/consultation-policy`. The detail-to-Start path is via staff applicant detail; online call URL is encounter-specific and must come from current authorized UI/seed output, not a guessed encounter ID.

## Wider remote/device prerequisites — still unverified

The two institution-controlled HTTPS hostnames, trusted TLS and local tunnel routing are now provisioned and browser-verified. Arbitrary Internet/mobile-data JVB reachability, public UDP/NAT/firewall configuration, TURN relay and independently routed physical-device/camera acceptance remain unverified. Cloudflare Tunnel supplies HTTP/WebSocket transport, not a public UDP media relay. The owner selected LAN/ZeroTier testing, not full deployment; do not start remote Dokploy or change its wildcard tunnel. Preserve private strong matching credentials, authenticated callbacks/control and readiness fencing.

## Latest expired-call recovery

The later owned HTTPS staff/detail/call path rendered successfully. Expired-call selection/replay/start recovery is now fixed and verified: 3 focused cases / 40 assertions, plus actual expired smoke call 9 → fresh call 10 with acknowledged old/new closure. Encounter 7 itself is not reopened; its assigned-counselor detail now offers fresh Start with no stale Open URL. See HANDOFF §11. The earlier shared Xiam 500 remains historical evidence; no unrelated Xiam/TabFM repair or timezone/TTL change was made here.

## Latest readiness boundary

Native body framing was restored in both hooks and live health/HTTPS Start returned healthy/enabled. A subsequent check failed Laravel bootstrap on undefined `$xiamSessionLockSeconds` at `routes/web.php:256` in unrelated concurrent Xiam work. Current stable-readiness verification is blocked by that owning edit; no guard bypass or unrelated fix was made. Treat prior positive checks as dated observations, not current whole-app availability. See HANDOFF §12.

## Shared bootstrap repair verified

Founder authorized repair of the blocking Xiam route closure and missing controller import. Xiam HANDOFF §24 records scope and the separate unresolved stale-session preference test. Actual HTTPS staff/detail and enabled Start were observed; native health was 200/nonce-matched/fresh and Laravel readiness true. Earlier bootstrap failure is historical for this observation. Shared development source is still not an isolated acceptance deployment.

## Recurring native-health stall repaired

HANDOFF §14 supersedes the earlier request-framing attribution: Prosody already supplies request length. The real recovery bug was receiver-less `request.cancel()` throwing before deadline settlement. Both hooks now use `request:cancel()`, with redundant length overrides removed. Native regression failed before/passed after across healthy/timeout/unavailable/recovered/stale-denied transitions. Exact HTTPS applicant detail 16 rendered enabled Start online exception; later live health was 200/nonce-matched with one-second-old verified callbacks. Do not bypass health or revive encounter 7; use fresh Start from reloaded detail.
