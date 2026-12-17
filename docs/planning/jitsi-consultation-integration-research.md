# Jitsi consultation integration research

**Research date:** 2026-10-04  
**Scope:** Official Jitsi documentation/source and read-only inspection of NEXIAM's existing consultation and runtime infrastructure. This is a research note, not implementation authorization or an approved OpenSpec contract. Findings that depend on deployed image/version/configuration are marked **VERSION/DEPLOYMENT-DEPENDENT**; items needing empirical validation are **PROOF GATE**.

## Executive recommendation

Use a **separate, self-hosted Jitsi Meet deployment**, hosted on a dedicated HTTPS hostname and maintained independently from NEXIAM's existing Compose stack. Integrate through Jitsi's IFrame API served by that same pinned deployment. Authenticate participants with short-lived, server-signed, room-scoped JWTs; do not expose the signing key. Use an explicitly deployed and tested Prosody authorization module/configuration that makes only the authorized staff participant a moderator and leaves the applicant a non-moderator guest. Enable server-enforced lobby admission for applicants. Issue a fresh, high-entropy room name for every consultation occurrence; never encode applicant PII or reuse room names as durable appointment identities.

This is a conservative proposal, not a claim that stock JWT claims or iframe options automatically implement the desired role split. The upstream token verifier establishes token/room validity; role mapping and actual Prosody/Jicofo behavior must be confirmed on the exact pinned release. Build a deny-by-default policy around the live server's role, lobby, kick, mute and room-destruction behavior, and retain NEXIAM's consultation lifecycle as the sole authority for consultation decisions/completion.

Do **not** use `meet.jit.si` for private institutional consultations requiring an authenticated staff-only moderator. Jitsi's own security page explicitly says all users on that service are moderators; the public service also has Jitsi-operated analytics and service-specific data handling. It is useful for a non-sensitive feature experiment only, not as a substitute for an institution-controlled meeting service.

## Evidence boundary and repository inspection

- The consultation OpenSpecs describe scheduled and direct/walk-in consultation journeys and consultation decisions, but the reviewed design/handoff does not specify a Jitsi provider integration. They do not grant implementation authority for this new integration. See [direct-and-scheduled-consultation-cohesion design](../../openspec/changes/direct-and-scheduled-consultation-cohesion/design.md) and [handoff](../../openspec/changes/direct-and-scheduled-consultation-cohesion/HANDOFF.md).
- `system/compose.yaml` currently describes the Laravel app, queue/scheduler, PostgreSQL, Mailpit, inference and evaluation services; it contains no Jitsi Meet stack. It publishes the app on `18000`, PostgreSQL on `5432`, and Mailpit ports. Do not treat that local application Compose file as a ready Jitsi deployment topology.
- The inspected `system/composer.json`, `system/package.json`, `system/compose.yaml`, `.env.example` and consultation change contain no Jitsi SDK/dependency or Jitsi service reference. This is bounded to those inspected files, not a claim that every repository file is free of incidental references.
- The IFrame API is browser-side JavaScript served by the Jitsi host (`/external_api.js`), not an indication that a Jitsi service or package is already installed in NEXIAM. No repository files other than this requested note were changed.

## IFrame API: useful surface and limits

Jitsi documents `new JitsiMeetExternalAPI(domain, options)` with `roomName`, `parentNode`, dimensions, `configOverwrite`, `interfaceConfigOverwrite`, optional `jwt`, and optional `userInfo`; `userInfo` provides participant metadata such as display name/email. The self-hosted integration should load `https://<jitsi-host>/external_api.js` from the deployment's own origin and create/destroy the API object as the consultation view mounts/unmounts. The API also supports event listeners, commands and functions including `dispose()` ([IFrame API](https://jitsi.github.io/handbook/docs/dev-guide/dev-guide-iframe/), [functions](https://jitsi.github.io/handbook/docs/dev-guide/dev-guide-iframe-functions/)).

**Security boundary:** IFrame constructor options, `configOverwrite`, `interfaceConfigOverwrite`, `userInfo`, `displayName`, toolbar visibility and client-side UI configuration are not server authorization. Do not infer staff moderator status from an iframe prop, a hidden button, a participant display name, client-side role state, or an `executeCommand` call. Jitsi documents role-gated commands such as ending the conference and muting all participants; the actual authority comes from Jitsi's conference/XMPP role and server configuration, not the parent application passing a command ([IFrame API commands](https://jitsi.github.io/handbook/docs/dev-guide/dev-guide-iframe-commands/)).

### Participant events are UI observations, not NEXIAM evidence

The IFrame API emits `videoConferenceJoined`, `videoConferenceLeft`, `participantJoined`, `participantLeft`, `participantKickedOut`, `participantRoleChanged`, `participantMuted`, lobby-related events, and `readyToClose`. Documented payloads include a room name, ephemeral participant ID, display name and (for some events) JWT `userContext.id`. These are messages from the embedded client/API and are useful for view state and user feedback. They do **not**, by themselves, prove authoritative identity, admission, presence duration, consultation quality, a consultation decision, or completion. A page unload, browser suspension, disconnection, iframe teardown and normal leave can all affect client-side observations; names are participant-supplied display data. Never auto-complete a consultation when the call ends or infer a committed NEXIAM action from a Jitsi event. If a durable attendance/evidence use case is later authorized, define a separate authenticated server-to-server event/verification and audit contract, with replay, missing-event, reconnect and participant-binding treatment. Jitsi documents event payloads and callback registration but does not promise them as an application audit log ([IFrame API events](https://jitsi.github.io/handbook/docs/dev-guide/dev-guide-iframe-events/)).

### Lifecycle and teardown

`api.executeCommand('hangup')` ends the local participant's call; `api.dispose()` removes the embedded conference and is recommended before page unload. `endConference` ends the conference for everyone, is moderator-only, and requires deployment support. These are different actions. A UI unmount or browser close must not be treated as ending NEXIAM's consultation record, nor is `dispose()` proof that every remote participant disconnected. If authorized, an explicit “end meeting for everyone” action should use the role-protected server-supported conference command and report success only on appropriate confirmation; this still must not commit a consultation decision automatically ([commands](https://jitsi.github.io/handbook/docs/dev-guide/dev-guide-iframe-commands/), [functions](https://jitsi.github.io/handbook/docs/dev-guide/dev-guide-iframe-functions/)).

Jitsi describes rooms as ephemeral: they are created when a first participant joins and destroyed after the last leaves; joining the same room name later can create a new meeting with that name. Therefore, use a cryptographically random, per-occurrence room name, not a static staff room, applicant number, attempt ID, name or other guessable/PII-bearing identifier. Keep the appointment/consultation identity and state in NEXIAM. A room name is effectively an access secret in configurations that allow guests to join ([Jitsi security and privacy](https://jitsi.org/security/)).

## Authentication, roles and admission

### What official token auth proves

The self-hosting token-authentication guide configures Prosody's `authentication = "token"`, application ID/secret, token verification at the conference MUC, optional anonymous guest domain, `allow_empty_token`, and optional `muc_wait_for_host`/persistent lobby support. It specifically says authenticated token users can create rooms and others can join through the anonymous domain ([Token Authentication](https://jitsi.github.io/handbook/docs/devops-guide/token-authentication/)). The current upstream `mod_token_verification.lua` source verifies the JWT's room claim during room create/join, and can require a token for room modification; this is server-side enforcement, not client configuration ([source](https://github.com/jitsi/jitsi-meet/blob/master/resources/prosody-plugins/mod_token_verification.lua)).

A JWT can carry identity/context/room/feature claims; the IFrame API's `jwt` option merely passes a token to Jitsi. A token is authorization only because server components validate its signature, issuer/audience/expiry and configured claims. Do not confuse a signed role-looking claim with a role that the running Jitsi server actually enforces.

### Moderator vs applicant: important implementation caveat

Current upstream Jitsi source includes `mod_token_affiliation.lua`, which maps `context.user.affiliation` values (`owner`, `moderator`, `teacher`) or `context.user.moderator=true` to MUC owner affiliation/moderator; other authenticated users become members. Its own header documents this mapping and the module runs in Prosody's occupant-join path ([source](https://github.com/jitsi/jitsi-meet/blob/master/resources/prosody-plugins/mod_token_affiliation.lua)). The Jitsi Meet Prosody plugin README also says the `moderators` and `participants` fields in room data describe allowed IDs, but that setting participants as moderators based on the field requires a custom module ([plugin README/source tree](https://github.com/jitsi/jitsi-meet/tree/master/resources/prosody-plugins)). This distinguishes verified identity/token claims from the server-side code that maps claims to XMPP role.

**VERSION/DEPLOYMENT-DEPENDENT:** Do not assume this role-affiliation module is included, enabled, or behaviorally identical in a given released `docker-jitsi-meet` image merely because it exists on the upstream `jitsi-meet` branch. Its source header says it was originally imported from a contrib plugin. The official token-auth guide does not define an applicant-vs-staff role contract. Pin the official stable Docker release and audit its bundled Prosody modules/configuration. Either deploy a reviewed supported role-mapping module that is loaded on the MUC and enforce role server-side, or choose a supported authentication integration with equivalent server-authorized role distinction. Verify with a raw non-UI applicant token that moderator-only server operations fail.

Conservative token issuance proposal:

1. NEXIAM authorizes a staff actor and the exact active consultation occurrence, then generates a short-lived JWT server-side using a secret held only in server secret storage.
2. The token is bound to the random room name and an opaque stable participant identifier; it contains a staff role claim only for the authorized counsellor. Applicant token is scoped to that same room, identifies the applicant opaquely, and carries no moderator claim.
3. Both JWT validity and the role mapping are enforced by the exact Jitsi server configuration/module. Keep identity data minimal; do not place applicant PII, consultation reasons, scores or decision data in JWT claims.
4. Do not embed reusable service credentials in the parent page or issue a broad token that can join arbitrary rooms. Do not rely on token expiry as instant revocation of an already-established media/XMPP session; test actual behavior.

These are design recommendations; JWT claim schema, issuance library, lifetime, revocation and exact Prosody deployment configuration remain **DECISION/PROOF GATES**.

### Lobby, kick, mute and rejoin control

Jitsi's official token guide shows `muc_wait_for_host`, guest authentication and persistent-lobby modules; Docker Compose exposes `ENABLE_LOBBY`. The IFrame API offers lobby UI/control and lobby events, but that client surface does not itself authorize admission. Use a server-configured lobby/wait-for-host admission gate and test the intended flow: the applicant cannot enter the main room until the authenticated staff moderator admits them; only authorized staff can admit/deny ([token auth](https://jitsi.github.io/handbook/docs/devops-guide/token-authentication/), [Docker guide](https://jitsi.github.io/handbook/docs/devops-guide/devops-guide-docker/), [commands](https://jitsi.github.io/handbook/docs/dev-guide/dev-guide-iframe-commands/)).

Moderator commands such as `muteEveryone` and `endConference` are documented as moderator-only. Kicking/removing a participant is available in Jitsi moderation UI/API depending on version and configuration. A kick is not the same as a lasting ban: if the same applicant still has a valid token and can rejoin, do not claim removal prevents re-entry. **PROOF GATE:** test post-kick reconnect with the same token, a new token, same browser/session, and a second browser; verify whether server-side identity/room bans persist, whether waiting-room admission is required again, and whether credential invalidation takes effect on an existing connection. If rejoin prevention is required, it needs a server-enforced persistent deny/revocation strategy matched to stable token identity, not an iframe event or changed display name. Test anti-collusion behavior under reconnect and lobby races.

### Public `meet.jit.si` comparison

- Jitsi's security page states **all users on meet.jit.si are moderators**, describing its moderation model as soft controls available to everyone. Therefore it cannot satisfy the required moderator-only staff actions by merely passing a staff JWT/iframe prop or hiding applicant controls ([Jitsi security/privacy](https://jitsi.org/security/)).
- Jitsi states meet.jit.si requires an account for the room creator; later meeting participants do not need accounts. It uses Amplitude, Datadog and Crashlytics, including service/product/connection analytics; data retention and policy are service-specific. That creates a third-party service/data-processing dependency absent from self-hosting ([Jitsi security/privacy](https://jitsi.org/security/), [meet.jit.si privacy policy](https://jitsi.org/meet/privacy)).
- Public rooms depend on room-name secrecy and are not institution-controlled. Jitsi describes room names as sensitive and warns public deployment may attract unwanted guests. Do not use predictable NEXIAM-derived room names or include sensitive consultation data in the meeting title ([Jitsi security/privacy](https://jitsi.org/security/)).

## Self-hosted Docker topology and network

The official Docker deployment separates the `web` frontend, Prosody XMPP server, Jicofo focus and Jitsi Videobridge (JVB) into linked containers; optional services include Jigasi and Jibri. Its XMPP signaling network is internal/user-defined, not intended to expose Prosody publicly. Public firewall requirements for the basic stack are 80/TCP, 443/TCP and 10000/UDP for media; JVB's Compose publishes UDP media, while Prosody's XMPP ports are exposed only to the container network. Set a real `PUBLIC_URL`, use a valid trusted TLS certificate, strong distinct internal service credentials, persistent configuration/state and pinned release images ([official Docker guide](https://jitsi.github.io/handbook/docs/devops-guide/devops-guide-docker/), [official Compose source](https://github.com/jitsi/docker-jitsi-meet/blob/master/docker-compose.yml)).

Recommended deployment shape:

```text
Applicant/staff browser (HTTPS)
     | 443/TCP web signaling/API; media negotiation
     v
Jitsi web (external_api.js / UI) ---- Prosody (internal XMPP auth, room/lobby/roles)
                                              |                 |
                                           Jicofo             JVB ---- 10000/UDP RTP
                                                               |
                                           optional TURN relay for restrictive networks

NEXIAM backend -- authenticated token-issuance boundary --> Jitsi via browser JWT
```

Run this as a distinct Jitsi project/stack and operational boundary, not as an unpinned addition to NEXIAM's app Compose. Keep Prosody/Jicofo/JVB management/control ports private. Include no recording/transcription services unless separately approved; those are optional Docker components and should remain disabled for a consultation default. Restrict outbound requests/analytics according to institutional policy, with applicable self-hosted settings verified against the chosen release.

### HTTPS, WebRTC, UDP and TURN

- Jitsi explicitly warns direct HTTP (rather than HTTPS) can break browser camera/microphone access. WebRTC device capture requires a secure context, user permission and working browser/device policy; HTTPS is REQUIRED outside localhost ([Docker guide](https://jitsi.github.io/handbook/docs/devops-guide/devops-guide-docker/)).
- The default documented media firewall path is UDP 10000 to JVB. UDP-blocked/corporate/mobile network behavior cannot be assumed to work just because web signaling is reachable. Advertise the correct public/NAT address and verify connectivity from actual applicant networks/device classes.
- TURN is a separate relay for cases where direct peer-to-peer connectivity is blocked; Jitsi's guide describes XEP-0215 external service credentials and default TURN ports UDP 3478 and TLS/TCP 5349, plus TLS/TCP 443 as an option for restrictive networks. Jitsi warns against static TURN credentials exposed in client configuration and recommends ephemeral credentials so discovered credentials cannot be freely reused ([TURN setup](https://jitsi.github.io/handbook/docs/devops-guide/turn/)).
- **PROOF GATE:** validate call setup and stable two-way audio/video on UDP-available and UDP-blocked networks, TURN fallback (including credential expiry), NAT/firewall configuration, bandwidth loss, reconnect and documented degraded/error states. `iceServers` IFrame override is explicitly experimental and should not be used as a production substitute for correct server TURN/XEP-0215 configuration ([IFrame API](https://jitsi.github.io/handbook/docs/dev-guide/dev-guide-iframe/)).

## Browser/mobile behavior and privacy

The IFrame API docs say it works on mobile browsers like desktop and document custom-scheme deep links to Android/iOS Jitsi apps, including custom servers. That does **not** certify a particular embedded NEXIAM page, browser, OS version, camera permission, playback policy, responsive sizing, app-switch return path, or mobile network. The docs note the Jitsi mobile apps do not work with self-signed certificates ([IFrame API](https://jitsi.github.io/handbook/docs/dev-guide/dev-guide-iframe/), [Docker TLS notes](https://jitsi.github.io/handbook/docs/devops-guide/devops-guide-docker/)).

**PROOF GATE:** test current supported desktop browsers and representative Android/iOS browser/app combinations; permission denied, no device, camera/mic in use, orientation/resizing, background/sleep, app-switch, slow/lost network, iframe unmount, CSP/frame restrictions and keyboard/screen-reader use. Parent page must grant only necessary iframe permissions (camera/microphone; screen share only if product-approved), deploy compatible Content Security Policy/frame settings, and communicate browser/device permission prompts. Do not silently fallback to an insecure origin.

Jitsi says audio/video traffic is encrypted on the network using DTLS-SRTP; the outer transport encryption is removed at the JVB, which processes packet media in memory and does not persist it by default. Optional E2EE covers audio/video/screen share but not chat/polls and requires compatible client support; it does not replace authenticated access, room secrecy, TLS, or privacy controls. The public service uses analytics; self-hosted services avoid that public-service dependency but still require an explicit configuration/data-retention review ([Jitsi security/privacy](https://jitsi.org/security/)).

Recommended default privacy posture: disable recording, streaming, transcription and file sharing unless a separately approved policy and notice explicitly requires them; use opaque participant identifiers and minimal display names; avoid names/IDs in room name/title; prohibit analytics to third parties unless approved; document what media traverses the JVB and that standard transport encryption is not end-to-end encryption. **VERSION/DEPLOYMENT-DEPENDENT:** confirm all feature flags and data paths against the pinned image rather than assuming upstream defaults.

## Technical proof gates before integration approval

1. **Deployment/version lock:** choose a supported official Docker release (never the moving `unstable` tag), record image digests/version, confirm security updates and rollback process, and test any configuration/plugin against that exact build.
2. **Role enforcement:** prove a staff-issued token becomes moderator through server-side Prosody affiliation and applicant token remains participant; applicant attempts moderator-only end conference, lobby toggle, kick, mute/role changes must be rejected server-side even with a modified client.
3. **Token isolation:** reject absent/invalid/expired/wrong-issuer/wrong-audience/wrong-room/replayed or altered signatures; ensure only the correct occurrence can be entered; ensure signing secret never reaches browser or logs.
4. **Lobby/rejoin:** verify wait-for-host/lobby admission, race ordering, knock approval/denial, staff absent/disconnect behavior, kicked applicant rejoin prevention policy and active-session token revocation limitations.
5. **Meeting teardown:** last-participant leave destruction, reuse of old room identifier creating a fresh room, explicit moderator endConference support and response, iframe `hangup`/`dispose`, and no coupling to NEXIAM's persisted consultation status.
6. **Network:** HTTPS trusted cert; DNS/public advertised address; UDP 10000 JVB path; TURN relay for UDP-restricted clients, TLS 443 option, short-lived TURN credentials, NAT/firewall and production load.
7. **Browser/mobile/privacy:** actual browser/device permission matrix; mobile app/deep-link behavior; screen sharing policy; no unexpected recording/transcription/analytics; privacy notice and retention review.
8. **Authority boundary:** demonstrate that Jitsi callbacks are only client-side UI observations; the NEXIAM server's consultation command remains the only route that records consultation decision/authoritative lifecycle outcome. Leaving the call must not automatically finalize the consultation.

## Primary sources

1. [Jitsi Meet IFrame API](https://jitsi.github.io/handbook/docs/dev-guide/dev-guide-iframe/) — constructor options, JWT option, mobile notes.
2. [IFrame API functions](https://jitsi.github.io/handbook/docs/dev-guide/dev-guide-iframe-functions/) — participant/room queries, `dispose()`.
3. [IFrame API commands](https://jitsi.github.io/handbook/docs/dev-guide/dev-guide-iframe-commands/) — `hangup`, lobby controls, moderator-only actions.
4. [IFrame API events](https://jitsi.github.io/handbook/docs/dev-guide/dev-guide-iframe-events/) — participant/lobby/role/join/leave event payloads.
5. [Self-Hosting Guide - Docker](https://jitsi.github.io/handbook/docs/devops-guide/devops-guide-docker/) — components, ports, HTTPS, Compose operation.
6. [Jitsi official Docker Compose source](https://github.com/jitsi/docker-jitsi-meet/blob/master/docker-compose.yml) — actual service and port topology; branch head is mutable, so pin a release for deployment.
7. [Token Authentication](https://jitsi.github.io/handbook/docs/devops-guide/token-authentication/) — Prosody JWT authentication, guests, lobby/wait-for-host modules.
8. [Current upstream token verification module](https://github.com/jitsi/jitsi-meet/blob/master/resources/prosody-plugins/mod_token_verification.lua) — room-claim verification and room modification policy.
9. [Current upstream token-to-affiliation module](https://github.com/jitsi/jitsi-meet/blob/master/resources/prosody-plugins/mod_token_affiliation.lua) — role claim to MUC affiliation behavior; deployment/version-dependent.
10. [Current upstream token utility source](https://github.com/jitsi/jitsi-meet/blob/master/resources/prosody-plugins/token/util.lib.lua) — server-side token parsing/validation and room verification implementation.
11. [Current upstream Prosody plugin README](https://github.com/jitsi/jitsi-meet/tree/master/resources/prosody-plugins) — notes custom module requirement for role assignment based on token fields.
12. [TURN setup](https://jitsi.github.io/handbook/docs/devops-guide/turn/) — TURN fallback and ephemeral credential guidance.
13. [Jitsi Meet Security & Privacy](https://jitsi.org/security/) and [meet.jit.si privacy policy](https://jitsi.org/meet/privacy) — public-service moderator model, analytics, transport encryption and data handling.
14. NEXIAM [direct/scheduled consultation design](../../openspec/changes/direct-and-scheduled-consultation-cohesion/design.md), [consultation handoff](../../openspec/changes/direct-and-scheduled-consultation-cohesion/HANDOFF.md), and [`system/compose.yaml`](../../system/compose.yaml) — local workflow/topology evidence only.
