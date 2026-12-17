# Consultation online media audit

**Verdict: NOT COMPLETE / NOT READY TO ENABLE.** Changing the JWT secret fixes one immediate defect; it does not deliver secure online consultation. Several required application and media-server consumers are absent.

## Evidence scope and disclosure

This is a read-only source/dependency audit of the owning `consultation-delivery-print-and-online-cohesion` change against `docs/planning/consultation-print-release-implementation-plan.md` §§2.1, 4.4–4.5, 6, 7, 12.3; `specs/online-consultation-encounter/spec.md`; and `specs/consultation-policy-and-exceptions/spec.md`. No application/configuration/environment/fixture changes, tests, builds, formatters, service startup, or media join/failure repro were performed by this auditor. Only this audit artifact was written.

Labels: **STATIC** = inspected repository/vendor/source fact; **PARENT-OBSERVED** = runtime observation supplied by the parent investigator; **INFERENCE** = the consequence of an identified source path, not an exercised media outcome. No secret values, bearer credentials, or applicant access credentials are reproduced.

**PARENT-OBSERVED:** effective Firebase JWT is v7.2.1; effective `jitsi.app_secret` length is 28 bytes; domain is `meet.local`; `jitsi.control_url` is unset. Running main Compose services include application/worker/database/mail infrastructure, not Jitsi services. Parent captured real desktop/mobile screenshots of current Setup and encounter GETs returning HTTP 500 in shared `HandleInertiaRequests::staffNavigation` because `StaffNavigationBuilder` is missing its import. This media audit does not reproduce that error, does not claim to have rendered the call page in a browser, and does not attribute the shared-navigation failure to the media files.

**STATIC:** both `system/composer.lock:1256–1257` and `system/vendor/composer/installed.json:3092–3094` identify `firebase/php-jwt` v7.2.1. `JWT::sign` calls `validateHmacKeyLength`; `JWT.php:698–704` requires `strlen(key) * 8 >= 256` for HS256. NEXIAM supplies the configuration value directly, without base64 decoding. The checked-in fallback is 28 bytes. The reported short-key error is accepted as ground truth and was not executed again.

## Prioritized implementation findings

All consequences below are STATIC path analysis / INFERENCE unless explicitly marked observed. Patch anchors refer to newly delivered files or changed hunks; new media files were examined with `git diff --no-index /dev/null <file>` because ordinary tracked diff does not include them. Ranges below are the corrected integration anchors for the parent review.

### M01 — P1 — Remove unsafe/undersized signing and service-secret defaults

- **Anchor:** `system/config/jitsi.php:8–10`; `JitsiTokenService::issue` at `system/app/Consultation/Services/JitsiTokenService.php:33–46`.
- **Proof:** locked/installed v7.2.1 checks the HS256 minimum in `system/vendor/firebase/php-jwt/src/JWT.php:698–704`; effective length 28 is PARENT-OBSERVED. The default is also 28 bytes. `ConsultationMediaController::generateToken` reaches this signer without a readiness check. The exception precedes any iframe/media request. Shared checked-in signing/admission-secret fallbacks are not safe production credentials.
- **Remediation:** require independently provisioned strong signing/service secrets; signing key must be at least 32 actual bytes and identical in NEXIAM and Prosody. Do not pad a predictable string, downgrade JWT, expose secrets in logs, or change iframe role flags. Validate media configuration before online enablement/invitation and return an honest unavailable state.
- **Dependency/proof gate:** deployment owner provisions secrets and the approved HTTPS origin. Parent verifies only lengths/matching configuration and then issuer behavior after explicit authorization.

### M02 — P1 — Add the mandatory Jitsi audience claim

- **Anchor:** `system/app/Consultation/Services/JitsiTokenService.php:43–46`.
- **Proof:** issuer has `sub`, `room`, `context`, `exp`, `nbf`, `iss`, but no `aud`. The pinned Jitsi `token/util.lib.lua` passes `acceptedAudiences` (default `{ '*' }`) into `luajwtjitsi.verify`. That verifier rejects missing `aud` before wildcard matching. A sufficient secret therefore does not by itself produce an acceptable media token.
- **Remediation:** agree one explicit audience, issue it, configure `JWT_ACCEPTED_AUDIENCES`, and validate it at the private service boundary. Keep actual Jitsi `sub` semantics (media/tenant domain) aligned to the selected server; the design document's user-ID `sub` sketch must not override the real consuming protocol.
- **Dependency/proof gate:** negative/positive tokens against the pinned media version, not a PHP-only decode test. Official pinned consumers are linked below.

### M03 — P1 — Actually connect Prosody admission to NEXIAM

- **Anchor:** `system/docker/jitsi/docker-compose.jitsi.yml:42–50`.
- **Proof:** `system/docker/jitsi/` contains only the Compose file. The mounted `./prosody-plugins-custom` has no delivered Lua implementation. No Prosody callback URL/secret/module activation is configured. Official stable-9823 enables stock `token_verification`; that module does not know this NEXIAM endpoint or domain-state checks. A callback controller is not an installed join hook.
- **Impact:** direct joins at the trusted media origin using copied valid credentials bypass application closure/revocation/generation enforcement. No deployed secure-join claim can be made from current code.
- **Remediation:** implement/review a narrowly scoped fail-closed Prosody prejoin/admission module; install and explicitly enable it for the pinned image. Configure private network routing and service authentication. Every join/rejoin must verify encounter, applicant/host, current exception/window and generation; denied or unavailable verification must deny admission.
- **Contract gap:** OpenSpec requires `POST /internal/media/consultation-admit` and `{ admitted: true/false, reason }` with HTTP 200 for a business denial. Actual controller route is `/consultation/internal/jitsi/admission` returning `{ allowed }` and HTTP 403 for denial. Select one approved wire contract and migrate all producers/consumers without aliases. There is currently no delivered consuming module to reconcile.
- **Dependency/proof gate:** this is **missing implementation**, not an external credential-only gate. Require observed real Prosody callback traffic plus copied-token denial after closure/revocation and callback-unavailable fail-closed proof.

### M04 — P1 — Exempt the installed CSRF middleware for the service route

- **Anchor:** `system/routes/web.php:1336–1338`.
- **Proof:** installed Laravel web middleware is `Illuminate\Foundation\Http\Middleware\PreventRequestForgery` (`system/vendor/laravel/framework/src/Illuminate/Foundation/Configuration/Middleware.php:485–491`). `ValidateCsrfToken` is a deprecated subclass, not the registered middleware. Excluding the subclass does not exclude the parent class. `PreventRequestForgery::handle` requires accepted browser-origin metadata or a browser session token for a normal POST. A Prosody service POST carrying only its service header cannot satisfy the usual path.
- **Remediation:** place this endpoint in a genuinely stateless authenticated service group, or exempt the exact installed middleware on this exact route only. Keep explicit service authentication; do not disable CSRF globally. Add rate limiting/private ingress as appropriate to the existing approved service contract.
- **Proof gate:** production-like machine POST without browser cookies/CSRF reaches service auth; wrong/missing service credentials remain denied. Unit-test mode bypasses forgery protection and cannot certify this integration.

### M05 — P1 — Install role-affiliation and mandatory waiting/lobby enforcement

- **Anchor:** `system/docker/jitsi/docker-compose.jitsi.yml:44–52`; client `OnlineEncounter.svelte:129–135`.
- **Proof:** the pinned Compose file does not enable `token_affiliation` in `XMPP_MUC_MODULES`, nor explicitly configure automatic ownership/host waiting behavior. The official stable-9823 Prosody template does not enable `token_affiliation` by default. The shipped contrib module consumes `context.user.affiliation`/`moderator`, but an available module is not an enabled module. `ENABLE_LOBBY=1` enables lobby support, not mandatory room lobby activation. Client never activates lobby initially and its fallback `toggleLobby` omits the required boolean argument.
- **Impact:** moderator/participant claims have no configured affiliation consumer and the delivered configuration does not establish applicant-before-host or applicant-before-admit denial. Hiding UI controls or muting media at startup is not authorization.
- **Remediation:** explicitly configure/test the pinned token affiliation, automatic-ownership prevention and wait-for-host/lobby policy. Only the bound host can own/moderate; applicants must remain server-enforced waiting until admitted. Use `answerKnockingParticipant(id, true)` only after authoritative host/admission validation. Do not expose an unrestricted lobby-disable switch as the secure-entry fallback.
- **Proof gate:** independent host/applicant browser identities; applicant joins first; applicant cannot own/create/moderate/bypass; removal followed by re-knock requires admission again. No lasting ban is requested.

### M06 — P1 — Add actual host-bound invitation/reconfiguration commands

- **Anchor:** `system/app/Consultation/Actions/ManageConsultationOnlineExceptionAction.php:128–136`; `system/app/Http/Controllers/Setup/ConsultationPolicyController.php:153–189`.
- **Proof:** exception creation persists only the exception and audit. Setup does not validate or pass `pinned_counselor_user_id`, though the model/action can store it. The only online encounter producer found is `ConsultationDemoSeeder.php:159–172`. Production `RecordConsultationDecision` creates only F2F encounters and refuses an applicable online exception without an existing encounter. There is no invite endpoint or session preview/confirm reconfiguration command.
- **Impact:** outside the seeded Juan fixture, authoring an exception produces neither a callable scheduled encounter nor a direct invitation. Staff cannot configure the required pinned host through Setup.
- **Remediation:** explicit POST invitation and preview/confirm reconfiguration Actions sharing the cycle mutex and fresh plan/decide scope; accepted/prepared target validation; Setup-pinned host/window/virtual capacity; exact policy/exception revisions and schedule snapshots; payload-bound command identity; notices after commit. No GET side effects or new fields/clicks on normal F2F counseling.
- **Additional replay gap:** exception create checks overlap before recovering a same-key receipt and never claims a payload-bound idempotency receipt. A repeated successful create is rejected as overlap rather than replaying; a changed payload is not compared. Preserve the original receipt and bind the command payload.
- **Proof gate:** staff-created direct and scheduled exceptions, not raw seeded encounters, can progress invitation → owned portal entry → waiting/admission. Session conversion preview affects only confirmed target bookings and increments generations/notifies corrections.

### M07 — P1 — Implement authoritative waiting/admit/remove state and host-only outcomes

- **Anchor:** `system/app/Release/Actions/RecordConsultationDecision.php:163–172`, with update at `254–257`; media client `OnlineEncounter.svelte:129–148`.
- **Proof:** no application writer transitions an encounter to `waiting` or `in_progress` or sets `admitted_at`. Client admission/removal are only iframe commands. `RecordConsultationDecision` accepts invited/waiting/in-progress encounters; does not check the caller against the encounter host, active exception/policy/window or admission; and the HTTP controller does not pass `encounter_id`. It marks the assignment consulted and encounter outcome recorded from any matching active encounter.
- **Impact:** another decide-capable counselor can record a seeded online outcome before applicant admission or after policy disable/revoke. Existing active online encounters bypass the F2F print gate without establishing an actual discussion.
- **Remediation:** same domain Actions for host-bound invitation/waiting/admit/remove/end/outcome; fresh scoped authority and exception/window/generation validation under the shared lock protocol. Server-attested admission transitions, not client event assertions. Outcome requires the approved admitted/in-progress context and explicit host attestation; disconnect/leave/end never synthesize outcomes. Bind encounter ID into online request validation and command idempotency; preserve ordinary F2F automatic internal encounter creation.
- **Receipt gap:** decisions are not linked to their encounter in a dedicated FK or current audit payload. Persist the exact linkage rather than trying to infer it from whichever encounter/decision is latest.
- **Proof gate:** host mismatch, not-admitted, disabled/revoked/window-expired/stale-generation outcome denials; outcome replay returns the immutable receipt without changing another encounter.

### M08 — P1 — Deliver a real close service and fence first, terminate second

- **Anchor:** `system/app/Http/Controllers/Consultation/ConsultationMediaController.php:102–107`; `JitsiMediaAdapter.php:71–83`.
- **Proof:** `terminateConference` posts only `room_name` to an optional URL and accepts any HTTP-success response. No service/control module implements that contract in the repo/companion. PARENT-OBSERVED `control_url` is unset. `closeEncounter` returns 502 before persisting closed state if the URL is missing/failed, and calls external termination before locking/closing the encounter.
- **Impact:** End Conference currently cannot close the encounter; with a future adapter, concurrent issuance/join remains possible while termination runs. Transport success is not a request-ID-bound occupant termination acknowledgement. The path has no durable command replay/audit/closure retry receipt.
- **Remediation:** first commit terminal domain state and increment/invalidate generation under the cycle mutex, then synchronously invoke a delivered private authenticated, request-ID-bound close implementation. Validate room/generation/request identity and occupant termination acknowledgement. Keep failed/pending media-close evidence and bounded explicit retry without reopening admission, including timeout/connection exceptions.
- **Dependency/proof gate:** implementing the Prosody/control service is **missing code**. After delivery, deployment routing/credentials are external gates. Prove active occupants are disconnected, copied credentials denied, command replay stable and media failure cannot revive the closed encounter.

### M09 — P1 — Complete sessions through the same real media closure path

- **Anchor:** `system/app/Consultation/Actions/CompleteConsultationSession.php:58–62`.
- **Proof:** writes `media_close_status=pending`; no job/listener/loop consumes that value. Only the separate HTTP close action calls `terminateConference`. The session action excludes `outcome_recorded` and does not terminalize unconsulted assignments.
- **Impact:** live occupants remain connected; outcome-recorded rooms are skipped; unfinished assignments remain active. A pending flag is not a media operation.
- **Remediation:** reuse the lifecycle closer for every non-terminal online encounter including outcome-recorded rooms, preserving outcome classification. Terminalize unfinished assignments as the approved no-show/unconsulted state without fake decisions. Add the necessary schema/state dispatch consumers rather than inventing status strings unhandled elsewhere.
- **Proof gate:** session completion produces closed-with/without-outcome accurately, releases unfinished seat holds, terminates real occupants and leaves attributable close failure/retry evidence.

### M10 — P1 — Disabling/revoking must close active access and never revive invitations

- **Anchor:** `system/app/Consultation/Actions/ManageConsultationPolicyAction.php:63–68`; revoke at `ManageConsultationOnlineExceptionAction.php:169–175`.
- **Proof:** policy update only toggles/version-increments; revoke only changes exception status. Neither previews affected bookings, terminalizes encounters, rotates generations, nor terminates active media. Disabled policy temporarily makes `accessWindowEnd` return null, but re-enable restores the same invited/in-progress encounters.
- **Remediation:** explicit affected-booking preview/confirm and shared closure/fencing on disable/revoke. Historical facts remain snapshotted. Re-enable permits new explicit invitations/replanning only; never revive old room/token identity.
- **Proof gate:** disable/revoke while waiting/in progress; existing occupants closed; copied and newly requested credentials denied; re-enable does not restore an old invitation.

### M11 — P1 — Bind and revalidate the exact exception and interval

- **Anchor:** `system/app/Consultation/Services/JitsiMediaAdapter.php:109–118`, plus `122–132`.
- **Proof:** `accessWindowEnd` queries any matching target without institution/cycle, status, effective_from or current-time predicates, selects the earliest end, and returns its end timestamp. `hasActiveException` checks only non-null. The correctly filtered `ManageConsultationOnlineExceptionAction::resolveActive/activeFor` is not used.
- **Impact:** revoked rows still authorize credentials/admission; future rows allow early entry; a stale expired row can mask a later valid exception; shortening the window does not deny an already issued JWT within its original expiration. A new target exception can authorize an old encounter because no exact exception snapshot exists.
- **Remediation:** use a shared resolver with exact snapshotted exception/revision, current scope/status and both interval bounds, pinned host validation and explicit reconfiguration rules. Freshly apply it to issuer, callback and outcome under consistent locks.
- **Proof gate:** revoked/future/expired and predecessor/successor exceptions; target precedence; old-token admission after interval shortening; foreign scope denial.

### M12 — P1 — Generation/cancellation fencing is missing from producer and consumer

- **Anchor:** `system/app/Consultation/Services/JitsiTokenService.php:33–42`; callback lookup at `JitsiMediaAdapter.php:48–55`.
- **Proof:** encounter has a `schedule_generation` default/seed, but issuer emits no generation/encounter/institution/window binding and callback validates no generation. Encounter schema has no policy/exception snapshot. Session/assignment models and delivered consultation migrations do not implement the asserted schedule-generation fields/writes. Cancel/reassign paths never close/rotate the online encounter; callback does not inspect session/assignment status.
- **Impact:** copied credentials for a cancelled/reassigned booking remain authorized by the old invited encounter until expiration. Current global/target policy lookup silently changes historical meaning instead of explicitly reconfiguring.
- **Remediation:** snapshotted policy/exception identity/revision and assignment/session generation; signed bounded claims; exact consumer validation; room rotation and fresh invitation on changes/cancellation. Share the cycle mutex then sorted sessions/attempts/assignments/encounters lock order; token issuance/close currently lock only encounter rows.
- **Proof gate:** cancellation, reassignment, session conversion, correction and concurrency against issuance/admission/outcome; every obsolete generation denied.

### M13 — P1 — Reauthorize copied moderator tokens against current duty and scope

- **Anchor:** `system/app/Consultation/Services/JitsiMediaAdapter.php:58–60`.
- **Proof:** moderator admission compares only the opaque participant ID to `counselor_user_id`. It never reloads staff/account state or freshly checks decide capability. `show`, `generateToken`, and `closeEncounter` check the grant but pass no resource institution/cycle scope. `CapabilityAuthorizer` checks scope only when supplied. Neither compares the encounter host to the bound exception's configured host.
- **Impact:** a copied previously issued host token remains accepted after decide capability revocation; host ID alone is not current scoped duty.
- **Remediation:** fresh scoped authority/account/duty validation for the pinned host and resource consistency across institution/cycle/attempt/session/assignment at all commands and callback. Applicant branch correctly traverses the attempt's actual identity→applicantAccount→user ownership; preserve that rule and do not grant a portal demo persona ownership by its label.
- **Proof gate:** revoke host grant/active state, move scope, wrong host/foreign attempt and wrong cycle; existing credentials denied.

### M14 — P1 — Keep recording outcomes on the live call page

- **Corrected anchor:** `system/resources/js/Pages/Consultation/OnlineEncounter.svelte:257–259` (not the nearby End Conference button).
- **Proof:** decision control is a Link away to admission support. `onMount` cleanup at `165–167` disposes the API on unmount. No decision modal/component is embedded. Existing five-card decision UI is inline in `system/resources/js/Pages/Admission/ApplicantAdmissionSupport.svelte:1016` onward. `ConsultationEncounterController::show` rejects outcome-recorded status, so a later return cannot show End Conference.
- **Remediation proposal only:** reuse the existing five-card modal and authorized staff projection in the exceptional online view, supplying the explicit encounter-bound command context. Keep the Jitsi subtree mounted during modal open, submit, validation and successful outcome. Allow the host's outcome-recorded view to retain End Conference until actual closure; preserve post-outcome call continuity/resume policy. Do not navigate away, add another decision authority or expose applicant scores before issuance. Ordinary F2F counseling pages/modal are untouched; any shared extraction must preserve their exact contract/layout.
- **Proof gate:** actual host browser: audio/video survives modal open/error/success; one encounter-linked receipt; explicit End Conference afterwards; mobile modal does not recreate iframe.

### M15 — P1 — Applicant entry card has no server-side props producer

- **Anchor:** `system/resources/js/Pages/Applicant/Portal.svelte:119–120`.
- **Proof:** card requires `appointment_active` plus `active_online_encounter`/`applicable_online_exception`. No producer exists in application PHP. `ApplicantPortalController.php:134–145` spreads `ApplicantPortalProjection::for`, whose `78–113` output contains identity/stages/notices/quick_links only. Defaults therefore always hide the card. Direct online would additionally be incorrectly tied to a scheduled-appointment boolean.
- **Remediation:** project the authenticated identity's applicable invited/active encounter and window, with separate direct/scheduled semantics. Produce truthful invitation/waiting states and a signed authenticated entry link, not room JWTs in notifications. Bind real applicant demo credentials to the actual encounter owner in the handoff after approved seeding work; `PORT-ONLN` is not proof of Juan ownership.
- **Proof gate:** actual correct applicant can find owned invitation, wrong applicant cannot, direct needs no fake scheduled appointment; expired/revoked/closed entry absent/denied. Coordinate with the parent's portal audit to avoid duplicate findings.

### M16 — P2 — Stop presenting a mute operation as participant unmute

- **Anchor:** `system/resources/js/Pages/Consultation/OnlineEncounter.svelte:138–141`; label at `239–240`.
- **Proof:** every click executes `muteEveryone`, then flips a local flag. That flag also tracks counselor-local `audioMuteStatusChanged`, not remote media state. Pinned API dispatch consumes `mute-everyone` as mute-all only.
- **Remediation:** keep a truthful mute-only action; use verified `askToUnmute` consent requests if needed. Separate local microphone state from participant moderation state. Never force mic/camera on or fake success.
- **Proof gate:** caller/participant media state and consent observed across both identities.

## Actual authoritative endpoint / operation map

| Transition | Actual implementation | Gap / authority disposition |
|---|---|---|
| Enable policy | Setup policy POST → `ManageConsultationPolicyAction::handle` | Scoped plan grant and optimistic version exist; no closure preview/fencing on disable |
| Author exception | Setup exception POST → `ManageConsultationOnlineExceptionAction::create` | Target cycle/institution, overlap interval and reason checks exist; no host input, snapshot, invitation or reconfiguration command |
| Invite online | Seeder creates `invited` encounter | No production invite endpoint; seeded success is not product flow |
| Open room view | Auth GET `/consultation/encounters/{encounter}` | Reads owner/host and active-ish status; no creation side effect (good); defective exception checks and unscoped host grant |
| Issue JWT | Auth POST `/consultation/encounters/{encounter}/token` | Room assigned under encounter lock; online status/owner grant checked; no waiting transition, no no-store response, missing aud/generation/bound snapshot |
| Applicant waits | No authoritative writer | Startup mute is only UX; no `waiting` write or mandatory lobby admission |
| Admit | JS `answerKnockingParticipant(id, true)` | Valid pinned API command, but no NEXIAM authoritative admission action/receipt/in-progress transition |
| Remove | JS `kickParticipant(id)` | Valid pinned API command; no server-authoritative lifecycle/audit update; do not call it a persistent ban |
| Verify join | POST `/consultation/internal/jitsi/admission` with shared secret | Signature/alg/iss/sub/room/opaque ID/role checks exist; route CSRF bug; no Prosody caller; incompatible OpenSpec wire contract; weak live exception/duty/generation checks |
| Record outcome | Existing ordinary decision POST → `RecordConsultationDecision` | Not online-host/admission/window-bound; explicit encounter lost by HTTP adapter; can mark invited encounter consulted |
| End | POST `/consultation/encounters/{encounter}/close` | Host-grant check; optional external URL first; no delivered control service; closure not persisted on failure |
| Session complete | `CompleteConsultationSession` | Writes pending media-close flag with no consumer; misses outcome-recorded rooms and unfinished assignment cleanup |
| Policy disable/revoke | Existing Setup Actions | Toggle/status/audit only; active media not closed; re-enable revives |
| Leave/disconnect | iframe events + component dispose | Does not auto-record decision (good); no authoritative presence needed, but do not treat iframe events as consultation proof |

## JWT/signature/ownership details that are present versus missing

**Present:** issuer rejects unknown role and expiration not after now; opaque HMAC-derived participant ID avoids putting raw user IDs/name/email in the JWT. Callback requires nonempty token/participant ID, fixes the verification algorithm to HS256, verifies signature via Firebase, checks room/sub/iss and exact opaque participant ID, and requires the moderator+owner or participant+member pair. Applicant identity ownership lookup is actual account ownership, not a guessed portal label. Staff-only score summary is serialized only when `isCounselor`; applicant response receives `score_summary=null`. Preserve that disclosure boundary.

**Missing strictness:** `Firebase\JWT\JWT::decode` validates exp/nbf only if present (`JWT.php:165–191`); the callback does not require exp/nbf/iat/aud or enforce TTL/window maximum on signed payloads. This is a strict-claims acceptance gap, not proof an unsigned attacker token is accepted: signature checking exists. Producer/consumer need explicit mandatory numeric time claims, bounded exp/nbf, audience, encounter/generation/institution and opaque identity/role binding; avoid public raw identity claims if they are unnecessary. Token POST response lacks explicit `Cache-Control: no-store` and all short-lived credentials must stay out of logs/notification URLs. The SDK token handoff to the configured trusted media origin is unavoidable but must not become a room invite URL.

**UX/error gaps:** client listens to join/leave/knock/audio-mute events only. No camera/microphone/browser/connection/fatal conference error handlers, retry/unavailable state after an iframe-level failure, or server-backed waiting/admitted/outcome state refresh is delivered. Initial script/token failures are caught honestly, but SDK-level failures can leave the connecting overlay indefinitely. Both participants are given the applicant's display name by `userInfo`; use actual privacy-approved host/applicant labels. These are static coverage gaps, not an observed media failure.

## Completed checkboxes versus inspected code

| Completed claim | Audit status |
|---|---|
| 3.3 Setup policy + exception/reconfigure Actions | PARTIAL: two manage Actions; no session preview/confirm reconfiguration; host not authorable via controller |
| 3.7 Session completion terminalizes assignments/closes media | FALSE: no assignment terminalization, pending flag unconsumed, no close adapter invocation |
| 4.1 Session and assignment schedule generations | NOT DELIVERED in inspected consultation models/migrations/writers; only encounter generation exists |
| 5.1 Companion in `system/compose.yaml` / consultation config | Separate unstarted companion exists at `system/docker/jitsi/docker-compose.jitsi.yml`; actual config is `system/config/jitsi.php`; deployment itself remains unproven |
| 5.2 Strict role/generation/window JWT issuer | PARTIAL/BROKEN: short key and absent mandatory aud; no generation/bound context claims |
| 5.3 Private admission verification for Prosody | PARTIAL: controller exists but wrong middleware exemption, no Prosody module/caller, different wire contract |
| 5.4 Synchronous occupant termination adapter | NOT DELIVERED end-to-end: HTTP client stub to optional URL, no implementing service and no request-ID acknowledgement |
| 5.5 Token/admission/removal/termination controller | PARTIAL: token/close/callback only; no authoritative waiting/admit/remove transitions |
| 5.6 `OnlineEncounterSecurityTest.php` and security/retry cases | ABSENT: test file is not present; repository search found no Jitsi service/controller/token/callback tests anywhere. No tests run here |
| 6.3 Call view with waiting and embedded decision components | PARTIAL: basic iframe and SDK controls; no authoritative waiting UI/embedded modal; Link disposes call |
| 6.5 Applicant portal call integration | New card has no props producer; parent owns broader issuance/download audit |
| 7.3 All four medium/path developer scenarios | Unsupported for media: a single seeded scheduled online encounter does not prove direct invitation/real ownership journey |
| 7.5 / HANDOFF / master complete assertions | CONTRADICTED by source. Recorded print/decision/build tests do not certify missing media integrations. Reopen affected tasks and correct handoff/checkpoint after integration |

## Missing code versus external deployment gates

**Must be implemented/repaired before deployment proof:** M02–M16 (and M01 configuration validation), Prosody prejoin callback implementation/enabling, token affiliation/lobby/host enforcement, actual close service, invitation/state/reconfiguration/closure Actions, snapshots/generation/schema and every producer/consumer fence, correct CSRF/wire contract, explicit host-authorized online outcome, same-page modal and portal owned-entry projection, and focused media/security tests. These cannot be marked done with an externally supplied URL or an HTTP fake.

**External prerequisites after code exists:** provision matching strong secrets without exposing values; choose/verify approved HTTPS origin/cert/DNS; pin image digests and retain generated Prosody/Jicofo config/module evidence; private NEXIAM↔Prosody callback/control connectivity and service ingress; consistent XMPP/auth/MUC domains/passwords for all four services (the current companion leaves several domains at upstream defaults, so generated cross-service agreement must be verified); NAT/public JVB UDP address/port, firewall and TURN for restrictive applicant networks; CSP/iframe permissions; recording disabled; two actual authorized identities/devices and independent-network media availability proof. Parent observed no running Jitsi services; do not describe them as deployed.

**External live acceptance matrix:** correct owner waits, wrong owner/empty/forged/wrong-room/wrong-aud token denied; applicant never moderator; explicit host admit; host mute does not forcibly unmute; remove then re-knock requires admission; end/revoke/disable/session completion disconnect active occupants and deny copied token; failures remain honest; same-page outcome receipt survives call and explicit close; F2F unaffected during Jitsi outage. None of this audit claims these media gates passed.

## Proposed repair order and founder boundary

1. Correct completion/evidence claims; resolve the parent's separately observed shared HTTP-500 navigation blocker without conflating it with media readiness. Keep online entry disabled/unavailable rather than fake a successful call.
2. Deliver bound consultation policy/exception/host snapshots, explicit invitation/reconfiguration and full generation/lifecycle Actions. Use fresh scope and the shared cycle/session/attempt lock protocol. Preserve normal F2F UI/forms/modal exactly.
3. Fix JWT configuration/required claims and service endpoint CSRF/auth contract together with actual Prosody prejoin/affiliation/lobby and close implementations. Fences must persist before external termination; outages never fabricate completed consultations.
4. Add owned applicant invitation/waiting projection and the exceptional **same-page Record Consultation modal** reusing the existing five-card decision contract; no navigation away from a mounted call and no second decision authority. Keep unissued applicant scores hidden; reuse staff-only result context.
5. Parent authorizes and runs minimum domain/security tests plus real authenticated browser/media proof. Only then update completed tasks/HANDOFF/master to what was actually exercised. This report is a proposal, not authorization to rewrite the UI or mutate runtime/configuration.

## Official consuming-side references

- [Pinned docker stable-9823 Prosody configuration](https://github.com/jitsi/docker-jitsi-meet/blob/stable-9823/prosody/rootfs/defaults/conf.d/jitsi-meet.cfg.lua): default `JWT_ALLOW_EMPTY=0`, default `JWT_TOKEN_AUTH_MODULE=token_verification`, optional `XMPP_MUC_MODULES`, lobby support/module declarations. Empty-token denial is the pinned template default, not itself a missing-code finding. Explicit config/proof remains recommended.
- [Pinned docker stable-9823 Prosody image sources](https://github.com/jitsi/docker-jitsi-meet/blob/stable-9823/prosody/Dockerfile): stock/contrib modules installed; contrib version `20241017`; custom module path does not implement a NEXIAM callback automatically.
- [Pinned contrib token affiliation](https://github.com/jitsi-contrib/prosody-plugins/blob/v20241017/token_affiliation/mod_token_affiliation.lua): explicit consumer of context.user affiliation/moderator.
- [Pinned Jitsi token util](https://github.com/jitsi/jitsi-meet/blob/stable/jitsi-meet_9823/resources/prosody-plugins/token/util.lib.lua) and [pinned JWT verifier](https://github.com/jitsi/jitsi-meet/blob/stable/jitsi-meet_9823/resources/prosody-plugins/luajwtjitsi.lib.lua): mandatory audience check and signature/claim processing.
- [Pinned External API command/event router](https://github.com/jitsi/jitsi-meet/blob/stable/jitsi-meet_9823/modules/API/external/external_api.js) and [pinned consuming command handlers](https://github.com/jitsi/jitsi-meet/blob/stable/jitsi-meet_9823/modules/API/API.js): admission/kick/lobby/mute mapping and actual dispatch behavior.
- [Jitsi API command documentation](https://jitsi.github.io/handbook/docs/dev-guide/dev-guide-iframe-commands/) and [events](https://jitsi.github.io/handbook/docs/dev-guide/dev-guide-iframe-events/): toggleLobby requires desired boolean; muteEveryone is mute-only; answerKnockingParticipant takes ID+approved; events are UX signals, not NEXIAM decision authority.
