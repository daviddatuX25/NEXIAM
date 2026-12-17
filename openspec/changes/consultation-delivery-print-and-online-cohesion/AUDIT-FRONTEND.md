# Frontend investigation and proposed in-call decision interaction

Status: INVESTIGATION / PROPOSED SOLUTION, not a shipped fix. This report is based on actual browser responses, read-only effective configuration and current source. Independent media/workflow reviewer reports are companion evidence. No reported short-key failure was re-executed merely to confirm the user.

## 1. Actual screenshots and runtime observations

Authenticated browser inspection at desktop 1440x700 and mobile 390x700:

- `/setup/consultation-policy`: HTTP 500.
- `/consultation/encounters/1`: HTTP 500.
- Both fail at `HandleInertiaRequests::staffNavigation`, `system/app/Http/Middleware/HandleInertiaRequests.php:91`: `App\Http\Middleware\StaffNavigationBuilder` cannot be resolved.
- The existing class is `App\Support\Navigation\StaffNavigationBuilder`; the middleware lacks its import. This is a shared current runtime blocker. Its author/change attribution was not established in this investigation.

Captured files (temporary local artifacts, not screenshots of a working call):
- [Online encounter desktop](/tmp/nexiam-online-encounter-desktop.png)
- [Online encounter mobile](/tmp/nexiam-online-encounter-mobile.png)
- [Setup response](/tmp/nexiam-consultation-policy-blocker.png)

Only the upper error viewport was captured; session queries/auth headers/token material were excluded. A working call screen cannot be certified through these blocked live responses. No authentication/middleware bypass or fake Jitsi iframe was used for screenshots.

## 2. Reported short-key error: verified cause without repeating failure

Observed through Compose/Laravel context, values withheld:
- Installed `firebase/php-jwt`: `v7.2.1`.
- Effective `jitsi.app_secret`: 28 bytes.
- Effective `jitsi.admission_secret`: 22 bytes (not the HS256 signing input).
- Configured media domain: `meet.local`.
- `jitsi.control_url`: unconfigured.
- Running application Compose services: app, inference, Mailpit, OMR verification worker, PostgreSQL, queue, scheduler. No Jitsi web/Prosody/Jicofo/JVB service was observed running.

`JitsiTokenService::issue` calls `JWT::encode(..., config('jitsi.app_secret'), 'HS256')`. Installed vendor `JWT::validateHmacKeyLength` computes bytes*8 and requires the SHA bit length. HS256 therefore requires at least 32 bytes; 28 fails. The integration's checked-in short fallback is the cause, not applicant access-key length. The user's reported exception is ground truth; code and effective length establish its mechanism without issuing another failing token.

Proposed fix:
1. Remove predictable signing/admission-secret defaults; disabled/unconfigured service should show an actionable unavailable state instead of attempting credential issuance.
2. Provision a cryptographically random signing secret with at least 32 bytes of entropy (for example, securely generate 32 random bytes and distribute the same agreed representation to Laravel and Prosody). Validate length/readiness at the service boundary, retain HS256 security checks, and keep values out of logs/chat/screenshots.
3. Reload/recreate affected runtime services/configuration consistently; rotating a secret changes credential validity and the current opaque participant-ID derivation, so old invitations/media credentials need deliberate fencing.
4. Use the institution-controlled HTTPS Jitsi origin and implement the required server modules/control adapter. Replacing the short key alone does not make the call work while `meet.local` has no verified service and termination has no server endpoint.

## 3. What the current frontend actually does

Static source evidence in `OnlineEncounter.svelte`:
- Lines 257–259 render a navigation `Link` to `decision_url`, not a decision modal.
- Lines 165–168 dispose the Jitsi instance when the page unmounts. Navigating to the ordinary workspace destroys that instance, contrary to continuous in-call recording.
- The page contains an applicant overview and simple scores, but no embedded existing program/pool/alternate/referral/deferral form.
- Mute control calls `muteEveryone` and changes its label to 'Unmute participants' without issuing an unmute operation. The label misrepresents the action; host must not force another user's microphone on.
- Admit control falls back to `toggleLobby` when no knocking participant is present. 'Admit' should not disable mandatory admission policy.
- The controller supplies `decision_url` and simple summary, not the full decision-modal data/permissions/readiness/version payload.
- Existing `ConsultationDecisionController::store` and its FormRequest do not validate/forward an encounter ID. The action's optional encounter argument is not sufficient to bind an online browser decision to that encounter.

Mechanical Impeccable detector over OnlineEncounter, Setup ConsultationPolicy and ApplicantAdmissionSupport returned `[]`. That checks its own deterministic rules only; it does not certify server behavior, JWT readiness, modal reuse, access controls or responsive live media.

## 4. Recommended page interaction: existing modal, same live call

Decision: reuse the existing consultation decision UI/form logic in the exceptional call view. Keep ordinary F2F workspace layout, behavior and decision semantics unchanged. Extract the existing modal and its load-bearing form logic into a single shared component; do not copy a second parallel decision form or repurpose the whole applicant page inside the call.

Proposed desktop surface (wireframe, not screenshot):

```text
ONLINE CONSULTATION                                  [End call]
Applicant / reference     Connected / Waiting / Unavailable
+------------------------------------+----------------------------+
|                                    | Applicant / current results|
|          LIVE VIDEO                | Existing recommendations   |
|                                    | Latest outcome: Not recorded|
|    Counselor preview               |                            |
|                                    | [Record Consultation]       |
+------------------------------------+----------------------------+
| Mic | Camera | Devices             | Admit waiting applicant    |
+------------------------------------+----------------------------+

Record Consultation opens the EXISTING dialog content:
                    +--------------------------------------------+
                    | Record consultation                  [X]  |
                    | Endorse Program | Refer | Defer           |
                    | Program choices / primary / alternates    |
                    | Override and required justification       |
                    | Existing notes, reasons, validation       |
                    |                                            |
                    | [Cancel]                 [Save Decision]  |
                    +--------------------------------------------+
The video instance stays mounted and audio remains connected.
```

The current modal groups endorsement/referral/deferral UI; it still supports the five authoritative decision types approve/modify/override/refer/defer. Reuse the current labels/content rather than inventing another five-card presentation.

On mobile, the same dialog may cover most of the viewport; audio/call instance stays alive beneath it. Focus is trapped in the dialog, errors remain near fields, and Cancel returns to the call without reconnecting. Avoid adding a redesigned mobile dock to ordinary F2F pages.

### Important interaction decisions

- **Open:** only the pinned authorized counselor can record; online outcome requires authoritative admitted encounter and actual discussion, not mere token issuance or a client callback. Wait/unavailable states do not silently bypass those gates.
- **Save:** same shared `RecordConsultationDecision` Action and existing pool/referral/quota validation. Online request includes exact encounter/current document/revision and payload-bound idempotency key; server freshly reauthorizes and validates them.
- **Response:** add a JSON response branch to the ordinary decision endpoint (or a thin JSON adapter invoking the same Action), while retaining existing Inertia redirects for F2F. The call view saves without navigating/reloading/unmounting the iframe. Return a scoped authoritative decision receipt and refresh only necessary outcome/selection data.
- **Outcome recorded:** keep call available long enough to explain the decision and explicitly end it. Current GET/token status allowlists must support that state consistently; saving must not turn the still-open room into 404 or reconnect unnecessarily.
- **Error:** 422 stays inside the modal with inputs retained. Stale/revoked encounter or authorization failure clearly closes/locks decision access; no fake success toast. Timeout/unknown write result keeps the same submitted key and checks/replays the original receipt before a new command.
- **Cancel:** dismiss only the dialog. Does not end call, issue results or mark consulted.
- **End:** distinct from Save. If no decision, confirm ending without outcome; closure fences admission before media I/O and exposes pending disconnect until actual server acknowledgement. Never mark consulted on leave/end.
- **Delivery:** no physical-handover checkbox or auto-portal issuance inside this modal. Keep document delivery controls separate as already approved.

## 5. Repair order and proof

1. Restore shared route rendering (missing navigation import) and safe media configuration/readiness. Then capture actual working desktop/mobile call and Setup surfaces.
2. Implement missing provider admission/role/lobby/termination pieces and backend encounter lifecycle with scope/version/policy fences; fix guards before exposing success UI.
3. Extract/reuse the existing modal and add encounter-bound JSON submission without iframe teardown. Parent-run browser proof: iframe node identity/persistent connection unchanged across open/cancel/save, correct latest receipt, five decision branches/errors/replay, mobile keyboard/focus, no ordinary F2F visual change.
4. Complete remaining document/delivery/notification/assistant/seed contracts from reviewer reports; tests must cover real consumer-visible boundaries, not old fallback assertions.
5. Parent-run focused tests/build/formatting and real authenticated staff + SAME applicant identity browser/media checks. A portal-release demo for a different applicant does not authorize access to this encounter. Independent-network/camera/TURN/physical-printer proof stays explicitly unverified until exercised.

This investigation does not certify a working frontend call, successful media transport or completed P0–P7. Existing task/HANDOFF completion claims require evidence reconciliation.
