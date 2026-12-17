# Public-domain conferencing network findings

**Direction:** A Cloudflare Tunnel can publish the NEXIAM app and Jitsi web/signaling endpoints over HTTPS, including WebSockets, but it is not a public UDP media path. Do not treat successful page load, signaling, or a two-person direct call as proof that JVB media works from the public internet. For a realistic remote beta, prefer a reachable JVB media path (normally UDP/10000) and treat TURN as a separately provisioned fallback—not as UDP tunneling over HTTP.

## What works without a public UDP endpoint?

- **App and Jitsi web:** Yes, at institution-controlled Cloudflare hostnames routed to their local HTTP(S) services. Published application routes proxy web requests; Cloudflare supports WebSockets, so Jitsi's web/signaling socket can traverse the HTTPS hostname. Cloudflare's published-app protocol list does not make the tunnel a browser-facing UDP/RTP proxy. [Cloudflare: published applications](https://developers.cloudflare.com/cloudflare-one/networks/connectors/cloudflare-tunnel/routing-to-tunnel/), [protocols](https://developers.cloudflare.com/cloudflare-one/networks/connectors/cloudflare-tunnel/routing-to-tunnel/protocols/), [WebSockets](https://developers.cloudflare.com/network/websockets/)
- **Exactly two people / P2P:** Potentially, if WebRTC ICE establishes a direct peer path. Jitsi tries P2P at exactly two participants, and stops sending media through JVB if it succeeds; on a third participant it switches back to JVB. Thus a successful two-party test only proves that those particular peers and networks found a media route. It does not demonstrate public JVB reachability, TURN fallback, third-participant calls, or success behind restrictive NAT/firewalls. [Jitsi: P2P configuration](https://jitsi.github.io/handbook/docs/dev-guide/dev-guide-configuration/#p2p)
- **When P2P cannot connect:** TURN can relay the P2P media, if Jitsi and the ICE clients have usable TURN service and credentials. STUN alone only aids candidate discovery; it is not a relay. Jitsi documents static TURN config (which exposes reusable credentials) and XEP-0215 external-service credentials; prefer short-lived credentials. [Jitsi: TURN setup](https://jitsi.github.io/handbook/docs/devops-guide/turn/)
- **JVB fallback/general calls:** The pinned Jitsi Docker `stable-9823` Compose file publishes `${JVB_PORT:-10000}/udp` and passes `JVB_ADVERTISE_IPS` to the bridge; the handbook explains that this advertised address receives WebRTC media, not HTTP through a reverse proxy. If the two-party P2P path fails or the room uses JVB, the normal deployment therefore needs public/NAT-routed JVB media reachability. Without that, remote operation is not established merely by exposing app and Jitsi web over Tunnel. [Jitsi stable-9823 Compose](https://github.com/jitsi/docker-jitsi-meet/blob/stable-9823/docker-compose.yml), [Jitsi: Docker networking](https://jitsi.github.io/handbook/docs/devops-guide/devops-guide-docker/#external-ports)

A TURN relay over TCP/TLS is legitimate WebRTC TURN transport, not “UDP over standard HTTP.” Jitsi documents TURN/TLS TCP on 5349 and the option of TLS on TCP/443; the TURN listener must actually terminate TURN, and clients need its ICE server configuration/credentials. This is distinct from routing Jitsi's web UI or WebSocket over Cloudflare Tunnel. [Jitsi: TURN ports and TCP/TLS](https://jitsi.github.io/handbook/docs/devops-guide/turn/#use-turn-server-on-port-443)

## Cloudflare Realtime TURN is a separate service

Cloudflare Realtime provides actual TURN endpoints over UDP, TCP, and TLS (including TURN/TLS TCP/443); it is not included just by creating a Cloudflare Tunnel or proxying a DNS hostname. A TURN key is server-side only; an authorized backend must use it to mint short-lived client credentials and deliver the resulting ICE server configuration to Jitsi/WebRTC. If using a custom TURN hostname, Cloudflare requires a CNAME to `turn.cloudflare.com`; for Cloudflare DNS that record must be DNS-only (grey-cloud), and custom hostnames do not support TURN/TLS. The Jitsi-to-Cloudflare credential/config integration and successful relay path would need explicit implementation/configuration and independent verification; neither is established by the current local setup. [Cloudflare: TURN service and ports](https://developers.cloudflare.com/realtime/turn/), [credential generation](https://developers.cloudflare.com/realtime/turn/generate-credentials/), [custom TURN domains](https://developers.cloudflare.com/realtime/turn/custom-domains/)

## Historical prerequisites before owner authorization

1. **Verified owner infrastructure; local connector authorization pending:** Historical local evidence identifies `dxtechph.online`, `nexiam.dxtechph.online`, wildcard Cloudflare → Dokploy/Traefik routing, and private gateway VM `10.22.25.205`. Dokploy CLI configuration has an API credential, but a current read-only request returned HTTP 530; private gateway ports 80 and 3000 were unreachable. The local cloudflared executable exists, with no running connector, service unit or login certificate; tunnel enumeration requires authorization. Do not start the remote NEXIAM instance or change wildcard/other-project routing. The owner must authorize the local connector through `cloudflared tunnel login`; no secret is copied into chat or this repository.
2. **HTTPS and host routing:** trusted public HTTPS origin/hostname(s), public route to the local app, and a Jitsi hostname/`PUBLIC_URL` matching its public URL. Route the HTTP(S)/WebSocket requests to the correct local service; confirm app iframe/CSP permissions and Jitsi signaling from an external client.
3. **Media choice, proved independently:** either accept a narrowly scoped two-peer P2P-only experiment and label it as such, or provide routable JVB address/NAT/firewall mapping for UDP/10000 and configure the correct advertised address. For restrictive client networks, provision and integrate TURN with server-generated expiring credentials, then prove actual relay use; do not assume TURN or Tunnel is already wired. Use independently networked real clients for proof, not only localhost or synthetic camera streams.
4. **Existing trust boundary is currently healthy, not deployment proof:** Actual authenticated local Prosody health returned HTTP 200 with installed hook/lobby/callback flags and callback age one second; Laravel readiness reported true. This supersedes the older paused snapshot's failure for this run, but must be rechecked at acceptance. Retain strong matching private app/Prosody credentials and fresh admission/control guards; hostname exposure alone is not camera, media-path or production proof.

The selected direction is **LAN / ZeroTier first**, using trusted public HTTPS hostnames for the app and media/signaling pages while video uses a reachable private-network JVB address. Planned app host is the owner's `nexiam.dxtechph.online`; a separate media hostname must route to local Jitsi, not localhost on a remote browser. No public DNS record has been changed. Local media is still `https://localhost:18443` with self-signed TLS and initially loopback JVB advertisement; these require configuration before cross-device acceptance. The existing remote Dokploy NEXIAM remains off. A local Cloudflare connector can be independent of Dokploy: no platform pairing or full deployment is required. This scope certifies basic conferencing only on the selected network; Internet/mobile-data reliability remains a separate public-JVB/TURN requirement. [Jitsi: Docker/LAN advertisement](https://jitsi.github.io/handbook/docs/devops-guide/devops-guide-docker/)

## Historical continuation plan — superseded by the exercised setup below

1. Verify the new local authorization can list owned tunnels. Create a dedicated local test tunnel rather than joining the existing wildcard connector (which could distribute unrelated traffic to this workstation).
2. Route only the chosen NEXIAM app/media hostnames to local app port 18000 and Jitsi web port 18080; inspect existing DNS before any overwrite. Do not start, deploy, delete or reconfigure the remote NEXIAM application.
3. Configure app HTTPS origin/trusted proxy handling, matching JITSI_ORIGIN/PUBLIC_URL, and JVB_ADVERTISE_IPS for the LAN/ZeroTier address reachable by both testers. Keep auth/control routes private and strong secrets unchanged.
4. Verify camera/microphone permission under the actual trusted HTTPS origin, applicant-before-host waiting, host approval, bidirectional decoded media and actual End disconnect. Only then describe basic functionality as working; do not claim whole-deployment or arbitrary Internet connectivity.

## Current local HTTPS setup and exercised proof — 2026-10-05

The owner authorized `cloudflared tunnel login` and selected **LAN / ZeroTier first**. Basic conferencing now works through trusted HTTPS web/signaling origins and the private-network JVB. This is not a public UDP/TURN or production-deployment claim.

- Dedicated tunnel `nexiam-local-conferencing`, ID `5e8750da-9423-4c5e-a1e5-dd2c3be10b8d`; the disconnected `dxtechph_dokploy_server` tunnel was neither joined nor changed.
- Only two exact DNS hostnames were added, without overwrite: `nexiam.dxtechph.online` → local app `127.0.0.1:18002`; `meet-nexiam.dxtechph.online` → local Jitsi web `127.0.0.1:18080`. Other tunnel requests return 404. Wildcard/other-project routing and the off remote Dokploy NEXIAM instance remain untouched.
- Both app `/up` and media `/external_api.js` returned 200 with normal TLS validation. Browser secure context, media devices and UUID APIs were present; no certificate bypass was used.
- `https-test-app` is an additive Compose overlay sharing local DB/storage, with its own secure session cookie, `APP_DEBUG=false`, narrow trusted proxies and an isolated Vite hot-file path. Main developer `APP_URL` and the existing Vite process were not repointed.
- JVB advertises `10.22.25.201,192.168.192.141,10.147.19.141`; clients must be able to reach one of these private LAN/ZeroTier addresses on UDP/10000. Actual published Jitsi config had P2P disabled and matching HTTPS/BOSH/WSS origins.
- Main Laravel readiness returned true without override. Actual encounter 8 was started from applicant detail; owned portal entry requested native admission, and the pinned host explicitly admitted it.
- Two independent Chrome processes with synthetic camera/audio streams reached connected RTC state. Host received 1,077,842 video / 48,639 audio bytes and sent 5,630,268 video / 227,778 audio bytes; applicant received 3,676,540 video / 167,400 audio bytes and sent 1,705,117 video / 70,566 audio bytes. Remote video decoded at 640×360. With P2P off this exercised JVB, not a direct-peer-only success.
- Actual End Conference showed the applicant “Consultation closed.” Encounter 8 persisted `closed_without_outcome`, media closure `acknowledged`, generation 2 and a closure timestamp. A subsequent host token request returned 409 with no token.

**Private configuration:** runtime tunnel YAML is ignored at `system/docker/jitsi/cloudflared-local.yaml`; its credential JSON and login certificate remain outside the repository and mode 0600. An environment search accidentally printed adjacent old local signing/admission values; both were privately rotated and synchronized across Laravel/Prosody before the HTTPS call. Never display env contents or use context-bearing searches on secret files.

### Resume the existing authorized local setup

From `system/`, retain the private ignored files; no DB reset or reseeding is needed:

```bash
# Only when origins/network addresses need reconciling; does not rotate secrets by default.
./bin/configure-conferencing-https-test.sh \
  https://nexiam.dxtechph.online https://meet-nexiam.dxtechph.online \
  10.22.25.201,192.168.192.141,10.147.19.141 127.0.0.1,172.21.0.1
docker compose up -d --no-deps app queue scheduler
docker compose --env-file .env -f docker/jitsi/docker-compose.jitsi.yml up -d
docker compose -f compose.yaml -f docker/jitsi/compose.https-test.yaml \
  up -d --no-deps --no-build https-test-app
cloudflared tunnel --config docker/jitsi/cloudflared-local.yaml run nexiam-local-conferencing
```

The connector was left running persistently for owner device testing. Revalidate the Docker gateway and reachable media addresses after changing networks; do not blindly reuse these workstation-specific IPs. Do not run a second connector against the unrelated wildcard tunnel.

**Remaining evidence boundary:** two real physical devices/cameras on the selected LAN/ZeroTier have not been observed; independently routed Internet/mobile-data calls, public JVB, restrictive-NAT/TURN relay, reboot/autostart and full production deployment are not certified. The earlier applicant-before-host persistent-lobby check is local historical evidence, not a fresh physical-device HTTPS check. Full same-page decision modal, wider document/print/notice and P0–P7 acceptance remain separate open scope.

**Build boundary:** rebuilding after the availability-copy change failed on unrelated `Setup/AdmissionSupport/TabFmStudio.svelte:139` (`tierContent` declared twice). That source was left untouched; the verified HTTPS call used existing built assets. Healthy calls already show Start/Join rather than a beta label. Source now uses ordinary temporary-unavailability wording when unhealthy; shipping that fallback wording in new compiled assets requires the workspace build blocker to be resolved.

## Final surface blocker and stop boundary

After the successful encounter 8 call/closure, reopening staff applicant detail returned 500. Current shared middleware logs report missing `App\Ai\Policy\XiamModePreference`; class availability in `https-test-app` was false. The founder identified this as unrelated and requested ending work. No Xiam/TabFM source was changed or error suppressed. The earlier media proof remains valid for that run, but the current app surface is not claimed ready. Owned synthetic-browser processes were stopped; the local connector and Docker test/media services remain running for the owner. Separate runtime settings do not isolate this frontend from concurrent source/DB changes.


## Latest recovery smoke

Owned HTTPS staff/detail/call pages subsequently rendered successfully. Backend expired-call recovery passed 3 focused cases / 40 assertions and actual browser Start: synthetic expired call 9 was fenced/terminated with acknowledgement, fresh call 10 rendered and reached waiting, and actual End acknowledged its closure. Both smoke calls are closed. Encounter 7's assigned-counselor detail now offers a fresh Start without the expired link. Earlier Xiam/build failures remain bounded historical evidence; no unrelated repair, timezone change, rebuild or remote deployment was performed for this fix. Details: HANDOFF §11.

## Latest live readiness boundary

Native health returned 503/callback-attestation-unavailable while direct authenticated Laravel callbacks returned their expected 200/denial and 403. Both native hooks now send explicit body length; Lua parsing passed, no unexpired calls existed before the local Prosody restart, and live readiness subsequently returned true. Actual HTTPS applicant detail 16 showed enabled Start online exception with no unavailable label. A later check failed app bootstrap on undefined `$xiamSessionLockSeconds` at `routes/web.php:256` during concurrent Xiam edits. That unrelated source was not changed. Shared development source can invalidate this public test frontend at any time; settle the owning edit or use an explicitly isolated snapshot for stable acceptance. See HANDOFF §12.

## Shared bootstrap repair verified

Founder authorized the Xiam closure/import repair, recorded in the owning Xiam HANDOFF §24. Actual HTTPS staff and mode GETs returned 200, empty turn POST returned the expected 422 validation denial, applicant detail showed enabled Start online exception, and native health returned 200/nonce match/callback age four seconds with Laravel readiness true. This clears the observed bootstrap blocker, not the ongoing shared-source isolation or physical-device/public-Internet evidence boundary.

## Corrected recurring-health root cause

Callback deadline handlers used `request.cancel()` instead of receiver-bound `request:cancel()`. After a timeout the nil-receiver exception stranded the probe/waiter, so restarting yielded only temporary recovery. Both handlers are fixed; the permanent native regression verifies healthy → timeout/unavailable → healthy recovery without restart and stale-positive denial. Explicit request-length additions were redundant with Prosody's HTTP client and removed; earlier framing attribution is superseded. Current live health was nonce-matched 200 with one-second-old callback attestation, and exact HTTPS applicant detail 16 showed enabled Start online exception. See HANDOFF §14 for the regression command and bounded evidence.

## Public connection-reset recovery — 2026-10-15

The existing connector's QUIC connections repeatedly timed out together. During diagnosis the public hostname passed DNS/TLS validation but returned HTTP 502; local `127.0.0.1:18002/up` and the homepage with public Host/HTTPS forwarding headers returned 200. Logs at 12:53:30–32 UTC showed all four QUIC connections terminating and a failed public application-bundle request. They reconnected afterward, so a single successful `/up` was not sufficient availability evidence.

The existing ignored `system/docker/jitsi/cloudflared-local.yaml` now includes top-level `protocol: http2`. This changes only the encrypted connector-to-Cloudflare transport to TCP; it does not change browser HTTPS, DNS, ingress destinations, origin trust or JVB media configuration. [Cloudflare run parameters](https://developers.cloudflare.com/cloudflare-one/networks/connectors/cloudflare-tunnel/configure-tunnels/run-parameters/#protocol) document the choice; HTTP/2 does not provide the QUIC transport's post-quantum key agreement.

`cloudflared tunnel --config docker/jitsi/cloudflared-local.yaml ingress validate` passed. Only the original named connector was stopped and replaced using the existing command in §Resume; no second connector or unrelated tunnel was joined. The new persistent managed service is `nexiam-cloudflared-http2-recovery`; readiness returned 200 with four connections and registration logs confirmed `protocol=http2`.

Three rounds of actual public HTTPS requests to `/`, `/login`, `/up` and the referenced app JavaScript bundle returned **12/12 HTTP 200**. Chromium rendered the public homepage and staff login with no captured page errors. This is bounded recovery evidence, not long-duration uptime, reboot/autostart, physical-device or conferencing-media certification. No application container, database, seed, session-policy or TLS-validation setting was changed. Keep `protocol: http2` when recreating this local private config on the same unreliable-UDP network; do not copy credentials into tracked files.
