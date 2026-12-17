# Domain 1 — Shared OMR Workbench and Camera Engine

**Founder correction (2026-10-19):** The current production `Assessment/Omr/Capture.svelte` is the frozen visual/interaction baseline, not a redesign target. The owning OpenSpec's task10 and design amendment supersede this document's conflicting full-viewport/no-queue-rail and mandatory public-interface replacement instructions. Reuse the existing Workbench and its route authority callbacks; consolidate acquisition into CameraDeck with the extracted Capture appearance. Domain-specific intake/settings snippets remain permitted, never an alternate camera. Keep the shared mechanics, exact target/source protection and production/diagnostic isolation requirements below. Do not replace the production layout with the newer Mock design.

**Desktop-peripheral clarification (2026-10-19):** Founder subsequently selected continuous live phone-camera preview in the frozen desktop viewfinder, with the phone supplying camera/permission/recovery only. The owning OMR design§11/tasks11 now plan the whole remote+QR-card+countdown+voice lifecycle; the no-desktop-MediaStream/no-WebRTC recommendation at§4 is superseded for that plan. Defaults are3-second explicit Manual/QR countdown and fast Auto/Auto-steady, configurable in compact existing Settings. This is planned, not task10 acceptance or permission to redesign.

Status: source-grounded implementation specification for integration into the active OpenSpec; not implemented or runtime-verified. No repository files were changed and no checks were run.

## 1. Authority, scope, and source findings

The owning implementation change is `openspec/changes/omr-dual-mode-and-flexible-paper-lifecycle/`. Its existing design §§9–11 governs one server rectification, server-owned ordered pending sets, and advisory/single-flight viewfinder behavior. `assessment-composition-and-session-independence` supplies the adjacent Kit context, not a competing capture authority. The two planning/research documents supplied by the parent describe the intended shared experience; the shared-workbench document still says DRAFT FOR FOUNDER DECISION. The present founder instructions settle the three modes, trigger variants, common shell, and optional shared-header guide entry. Add these settled requirements and the new remote/crop transport contract to the owning OpenSpec before code changes. In particular, replace its fixed-300-ms statement with a 300-ms-default selectable dwell statement; do not treat a research note as executable authorization.

Observed source, not an inferred runtime result:

- `OmrWorkbench.svelte:55–90` exposes three injected Snippets plus many low-level callbacks. Its `:1018–1300` camera branch still renders a twelve-column camera/queue split and a permanent SCANS QUEUE rail. It does not mount `OmrCameraDeck` itself.
- `Capture.svelte:1–220` owns another stream, Worker session, camera mode, source selection, capture latch, manifest, polling, and review state. Its `:3335–4603` injects capture, selection, and queue markup into Workbench. Removing only Capture's historical split-mode CSS cannot remove Workbench's actual split rail.
- `Setup/OmrTest.svelte:884–1027` also injects capture markup, including three separate CameraDeck mounts and caller-owned pending-set panels. Its diagnostic evidence projection is a real reusable adapter, not grounds for a second UI.
- `OmrCameraDeck.svelte:27–163` treats all non-Manual modes as automatic; it has no Batch trigger subtype. `:329–379` calculates the target key after asynchronous work. The key contains only currentPage and captureRevision, not sheet/mock-instance identity. `:637–641` implements Redo as another ordinary shutter after clearing a client latch.
- The same file's upload loop (`:386–439`) stops at the first rejection and forgets the remaining per-file outcome. Its voice/QR tools only toggle local booleans. Its viewfinder already mounts `OmrViewfinderHud`; retain that real quad display, not just decorative brackets.
- `omrViewfinderSession.ts:7–24,157–200` already has Worker/clock injection, a 100-ms analysis cadence, fixed 300-ms dwell, generation checks, and synchronous encoding latch. These are the reusable implementation, not functionality to rebuild in both callers.
- `OmrRapidTriageGrid.svelte:1–3,175–279` uses six unimported Lucide symbols: ChevronLeft, CheckCheck, Check, AlertTriangle, ImageOff, ScanSearch. Workbench's `:759–811` transformation only produces ambiguous_bubble items. Production's `Capture.svelte:1162–1254` inventory loader also drops non-ambiguous rows. Fixing only the grid's union type cannot populate unresolved identity cards.
- `OmrBatchQueueModal.svelte:48–65` manufactures Q14 when no question is known. Its clean count includes everything not flagged, including unfinished processing. Share a real status classifier, rather than two subtly different classifiers in shell and modal.
- `CameraSensor.svelte:26–38` requires an in-memory callback prop and always enables Auto when ready. It has no authenticated pairing/control transport. A targeted search of routes, HTTP code, and JS found no CameraSensor route or camera-pairing implementation. The page's name and WakeLock UI are not evidence of a remote-camera feature.
- `omrIntakeManifest.ts:28–69` groups each new selection from Page 1, including when a previous selection left a sheet incomplete. Its fingerprint is metadata-only. `Capture.svelte:2293–2310` allocates a fresh idempotency key on each upload attempt. Retrying an uncertain accepted request must instead reuse the original intent identity.
- Production and diagnostic capture requests accept the image and advisory client_quad, but do not accept the requested operational crop policy. Stage-3 builder keep_original support is not proof that the production/diagnostic workbench path carries that policy.

Legacy disposition: preserve staff capture → inspect evidence → reviewed completion, private source/evidence, and the existing pending-set/identity/retry vocabulary. Rewrite shell composition, acquisition ownership, source transport and latches. Do not import legacy role middleware or permit OMR observations to write scores. Existing OMR trace tasks 1.3 and 7A.1 are evidence of the earlier trace, not coverage of new remote delegation. Add a specific trace/story row for remote pairing and operational Crop Check, including GF-21 scope, page/error states, idempotency, audit and privacy. No unrelated code, shared data reset or physical qualification is authorized.

## 2. Architecture invariants

Paradigm: one stateful deep module with two authority adapters and two camera-source adapters.

1. Production and Mock mount exactly the same OmrWorkbench. Their only differences are the route-bound adapter, title, exit destination and optional guide action. Mock setup/shading preparation exists before mounting, not inside injected camera markup.
2. Workbench owns one OmrWorkbenchHeader. Camera, Review and Triage are mutually exclusive center stages; Queue is an orthogonal modal/drawer, never a fourth stage. Opening Queue preserves the underlying stage and pauses acquisition. No permanent queue rail, duplicate camera, or caller-provided center-stage Snippet survives cutover.
3. Server projection/pending aggregate owns run, immutable template, expected pages, identity, eligibility, revisions, accepted captures and command permission. Shared controller owns UI navigation, source/settings, drafts, manifest and request lifecycle. Worker owns only advisory image observations.
4. Use existing OmrWorkbenchProjection validation, acceptOmrWorkbenchProjection, createOmrWorkbenchClient, operational polling, normalizeItem, buildOmrConsoleReviewPayload and acknowledged-review guards. Do not invent a second permissive transport or interpretation of command authority.
5. Every acquisition freezes its server target before drawing, hashing, cropping, awaiting a remote command, or uploading. Both target identity and source generation must still match before any late result changes UI state. Accepted old-target outcomes are reconciled into their own sheet; never relabeled with the newest page.
6. A selected UI mode chooses the trigger, not acceptance or scoring authority. Only explicit human completion invokes production_complete. A diagnostic adapter never submits that command or writes production claims/scores.
7. A raw input has at most one server warp. Crop Check does not pre-warp a JPEG and then submit it for a second rectification.
8. Local versus phone source varies at an internal CameraSource seam. Production versus diagnostic authority varies at the public WorkbenchAdapter seam. Exercise both real adapters at each seam; a fake-only test is not proof of either integration.

## 3. Exact external Workbench interface

### 3.1 Props and outward events

OmrWorkbench props:

- `initialProjection: OmrWorkbenchProjection` — required, validated route-bound bootstrap projection. An identity change requires a keyed remount; changing context in-place must not retain the previous manifest, source or drafts.
- `adapter: OmrWorkbenchAdapter` — required, identity-pinned authority adapter described below.
- `title?: string` — display label only. Default derives from safe projection context; never a source of scope.
- `onExit?: () => void` — called only after the shared module resolves dirty/pending/in-flight navigation. Default uses the safe backend-projected return URL.
- `onOpenGuide?: () => void` — optional; forwarded to the one Header, which renders a Shading Guide button only when supplied. This callback is the chosen seam, not arbitrary headerActions markup. Opening an external guide pauses acquisition, including while its dialog is present; resume requires a fresh lock interval. The modal may remain owned by the Mock route, but its trigger is in the shared header.

No bindable public stage, mode, selectedSheetId, busy flag, evidence-row callbacks, Snippets or external capture markup. Events use Svelte callback props, not a parallel dispatch-event protocol. Data changes flow through the adapter and acknowledged projections, not UI events that the caller must manually rewire.

### 3.2 WorkbenchAdapter interface

The adapter has immutable `workbenchId` and `executionKind`, and four operation groups:

- `load(signal: AbortSignal): Promise<WorkbenchSnapshot>`.
- `readEvidence(query: EvidenceQuery, signal: AbortSignal): Promise<EvidencePage>`.
- `readTriage(query: TriageQuery, signal: AbortSignal): Promise<TriageInventoryPage>`.
- `execute(command: WorkbenchIntent, signal: AbortSignal): Promise<WorkbenchAcknowledgement>`.

WorkbenchSnapshot contains `projection`, `intake`, and `sourceAvailability`. Projection retains the existing canonical shape; intake is the safe, typed view of pending-set/start/retake/identity state and allowed stock/issuance/mock-instance choices already resolved by the server. Source availability contains server-projected pairing links and capabilities, not credentials. The adapter composes existing server projections, it does not invent page targets or eligibility. InitialProjection renders shell/loading state; no capture is enabled before the first valid snapshot supplies intake.

EvidenceQuery identifies sheet/capture, physical page, area/filter and item pagination separately. Existing evidence endpoint `page` pagination must not be silently reinterpreted as physical page_no. TriageQuery has batch/run identity fixed by adapter, an optional cursor and a bounded page size. The controller loads all required decision inventory pages deliberately, not only the currently displayed sheet.

WorkbenchIntent is a discriminated command family:

- `capture` with frozen target, frame input, trigger, crop decision and stable operation/idempotency identities.
- `start_set` with a server-projected eligible issuance/stock/mock-instance choice.
- `retake_page` with frozen prior capture/page identity, expected revisions, replacement reason and stable operation identity. This means request/execute the domain-supported replacement; never alias capture_retry, which re-runs analysis.
- `confirm_identity` with scope ('pending_set' or 'sheet'), eligible assignment/attempt id, required reason, and all expected page evidence bindings when pending_set.
- `adopt_set`, production-only where currently required; diagnostic uses its real diagnostic set-ready contract, never production adoption.
- `review_item` with OmrReviewDecisionPayload and its exact capture/item reference; `retry_analysis` with capture and expected revision.
- Existing typed recovery intents for display-code/manual QR/duplicate/quarantine where projected; `complete` whose command is one of production_complete, diagnostic_compare, diagnostic_complete.

All write intents include `operationId`, `idempotencyKey`, expected workbench revision, and resource-specific revisions where applicable. Derive the current expected workbench revision at serialized dispatch, without changing the frozen physical target. Resource conflicts are surfaced/refreshed; do not automatically retarget a failed command to the newly current page. Adapter dispatch must explicitly handle every union member and return typed unsupported/denied errors for unavailable domain operations. No catch-all successful no-op.

WorkbenchAcknowledgement contains a fresh snapshot and a receipt. Receipt is a discriminated union: capture_accepted (captureId, targetKey, pageNo, completeSet, reviewSubject), decision_saved (exact capture/item or identity evidence binding), set_transitioned, or completed (actual existing completion receipt). reviewSubject can refer to a held pending set as well as an adopted sheet. A void return, merely opening Review, HTTP 200 without a matching receipt, or a projection for another context is not success. Existing denied/invalid/stale/expired/conflict error classes remain transport errors; transient transport uncertainty preserves the operation id for replay.

### 3.3 Canonical capture target

Add a typed nullable `context.capture_target` to the projection contract and both backend authority projections. Required when capture is available:

- `instance_id: string | null` — Mock sheet-instance identity, not a page number.
- `sheet_id: number | null` — known production/diagnostic sheet when available.
- `client_capture_id: string` — UUID stable across that sheet/set's pages.
- `page_no: 1 | 2 | 3 | 4`.
- `target_revision: number` — changes when that target is replaced, retaken or reissued; not merely because unrelated background work updates global projection revision.
- `pending_capture_id: string | null`, `pending_capture_revision: number | null`.

The authoritative expected ordered pages remain in intake/compiled page context. At least one instance/sheet/client-set identity must identify the sheet. Null capture_target means no legal acquisition target, not Page 1 by default.

`captureTargetKey = workbench_id + instance_id + sheet_id + client_capture_id + page_no + target_revision`, encoded unambiguously (e.g. a JSON tuple). Use an explicit snapshot object, not a reactive getter read again after await. Separately bind sourceGeneration and cameraConfigRevision to the operation. Page 1 of Mock Instance #2 cannot equal Page 1 of Instance #1. Switching local lens or paired node invalidates sensor results even if target is unchanged.

## 4. Shared UI state and CameraDeck interface

Internal state owned by a new `omrWorkbenchController.ts`:

- `stage: 'camera' | 'review' | 'triage'`, default camera.
- `queueOpen: boolean`, independent of stage; Review/Triage selected subject and query.
- `mode: 'manual' | 'auto' | 'batch'`, default auto to preserve current behavior.
- `batchTrigger: 'auto_steady' | 'manual_qr'`, default auto_steady, retained when leaving and returning to Batch.
- `steadyDelayMs: 150 | 300 | 500 | 800`, default 300.
- `sourceSelection: { kind:'local', deviceId:string|null } | { kind:'paired_phone', pairingId:string }`.
- settings voiceCuesEnabled and qrTriggerEnabled; module-owned settings dialog/tool popover.
- acquisition state idle, locking, capturing, crop_check, submitting, reconciling, waiting_for_swap, paused, blocked. Only one acquisition operation at a time.
- immutable authoritative snapshot; manifest; selected evidence/triage request generation; keyed review drafts; error/outcome and connection state.

No second independent screen state in Capture or OmrTest. Distinguish Workbench UI stage from projection.phase (domain lifecycle); polling phase changes do not steal operator navigation.

CameraDeck props are exactly:

- `source: CameraSource`.
- `state: Readonly<CameraDeckState>`.
- `onIntent: (intent: CameraDeckIntent) => void`.

CameraDeckState contains mode, batchTrigger, steadyDelayMs, source selection/display status, frozen current target/page count, acquisition status, busy/disabledReason, viewfinder result/availability/dwell progress, queue progress summary and supported upload/voice/QR flags. Projection, transport functions, roster, completion rules and arbitrary children do not cross this internal UI seam.

CameraDeckIntent is a closed union of capture(trigger: shutter|space|qr), change_mode, change_batch_trigger, change_delay, choose_source, toggle_voice, toggle_qr, upload(files), retry_file(entryId), redo_last, next_set, open_queue and source_retry. Every variant routes through one controller dispatcher; no separate QR or redo capture implementation.

CameraSource is an internal interface implemented by LocalCameraSource and PairedPhoneCameraSource:

- immutable source id/kind;
- `start(listener, signal)`, `attachPreview(videoOrNull)`, `configure(config)`, `capture(request, signal): Promise<CameraFrame>`, `stop()`.
- configure carries generation/config revision, frozen target, mode/trigger/delay and active/paused state. Events are status, viewfinder (quad, four gates, capturedAt, dwell progress, generation), and trigger_requested (event id, trigger, target/config revision).
- Local source owns getUserMedia, device enumeration, stream attachment, Worker session and reusable encoding canvas. Phone source owns authenticated command/poll transport. The phone owns its actual camera/Worker; it sends concise sensor state, not a MediaStream to the laptop. No WebRTC/TURN requirement.
- capture requests from every trigger reach the same controller single-flight gate. The phone can report a dwell-trigger request; the controller returns a target-bound CAPTURE command. Node rechecks the current configuration and fresh framing before encoding; 150 ms is a minimum steady dwell, not a promise of 150-ms network shutter latency. Reject stale node requests rather than executing against a newer page.

CameraFrame contains frameId, sourceId/generation, targetKey, width, height, orientation, SHA-256, advisory quad and input: either `{kind:'local', file:File}` or `{kind:'staged', stagedFrameId:string, previewUrl:string}`. No public remote file URL or unscoped browser-selected asset id is accepted.

The Deck displays a single edge-to-edge preview beneath the Header, a bottom floating mode pill, optional Batch sub-choice, centered 64px shutter and dwell ring, page progress, queue thumbnail and top-right ingestion pill. Manual fallback stays available when Worker/QR/Speech/WakeLock are unavailable. The actual source can still be disabled by server target/authorization/qualification holds.

## 5. Acquisition state machine

### 5.1 Common cycle

armed → locking → capturing → [crop_check for Manual] → submitting → capture_accepted → waiting_for_swap / next server target / Review.

- Enter capturing synchronously, before draw/encode; freeze target, source generation, trigger, mode and operation IDs at that instant.
- Busy, hidden page, non-Camera stage, open Queue/Guide/settings/crop modal, stale/expired/denied context, missing target, source disconnect or an unresolved prior transport outcome blocks additional capture.
- On transport timeout after submission, enter reconciling. Replay/query the same operation; do not release the latch into a new uncertain submission. A known rejection may rearm the same target after a fresh interval; stale/conflict must refresh context first.
- On target/source/config/mode/delay/visibility/stage change, invalidate dwell and pending sensor work. Delay changes start a new dwell even if the new delay is shorter.
- Auto modes require all four gates and a fresh Worker observation. Use performance.now for local dwell and send relative elapsed/progress for remote telemetry; never compare device monotonic clocks across hosts. Treat analysis gaps over 250 ms as discontinuous, aligned to the existing worker stability freshness rule. Ring animation may interpolate, but it never fires capture itself.

### 5.2 Manual

Live quad remains visible. Shutter, Space or single-file upload takes the current target into Crop Check. Crop Check is a shared modal owned by Workbench, not by a route wrapper. It shows the raw immutable frame and four editable ordered corners with pointer and keyboard controls. Invalid/self-crossing/out-of-bounds/degenerate geometry disables Straighten. A missing automatic quad offers explicit manual corners; it must not fabricate a detected quad.

Actions:

- Straighten: send raw frame plus confirmed normalized quad as the server's one rectification request, policy auto_document_quad.
- Keep Original: send the same raw frame with explicit keep_original. This does not mean qualified, correctly aligned or safe to score. Keep applicable dimensions/layout/inference/identity gates and immutable policy provenance. For fiducial_anchored mode preserve required marker registration; Keep Original bypasses optional document cropping, not required marker gates.
- Cancel/Retake: no page advancement or domain capture acceptance. Release staged/raw preview resources and reacquire the same still-valid target.

Do not mutate bytes before hashing while retaining a hint for the old bytes. Existing camera-canvas files have orientation 1; uploaded originals may have EXIF orientation and require oriented display/coordinate conversion with a matching source binding. An absent hint permits manual capture but not a false alignment pass.

After acknowledged page acceptance, use the server's next target. On complete expected page inventory, automatically select that just-completed sheet or held pending set and enter Review. Evidence may still be processing: Review then shows honest processing/identity hold, not an empty success panel. A write-in pending set is reviewable for all-page identity confirmation without adopting/creating partial production scores first.

### 5.3 Auto

Auto uses the same live overlay and target snapshot, with 150 Fast / 300 Std / 500 Careful / 800 Deliberate controls and a 0..1 progress ring. Successful capture advances only on acknowledgement. Full sheet completion opens Review exactly as Manual. A manual shutter in Auto is allowed and is classified as a manual trigger; it does not silently change the selected mode.

The target latch and physical swap latch are independent. A new page target does not by itself authorize recapturing the page still in view. After acceptance, require either explicit Sheet swapped/NEXT_SET intent or paper absent (quad == null) for at least 500 ms of continuous fresh observations followed by a new full lock interval. A single dropped frame, angle failure, lighting change or steady_ok false is insufficient. This absence rule is a physical-swap proxy, not applicant/identity evidence; server page/identity checks remain mandatory. Do not rely on the existing any-gate-failure clearLock to enforce swap safety.

### 5.4 Batch

Batch + auto_steady enables the same dwell and swap gates. Batch + manual_qr disables all dwell-triggered capture; the quad/HUD continues but shutter/Space/QR explicitly trigger. Only selected Batch shows this two-choice control.

Automatic page/set completion never changes stage away from Camera. Background accepted captures and held/failed sets appear in the queue; write-in identity holds are queued rather than pretending to resolve them. Moving to another set requires the adapter to provide the next eligible server target; if current aggregate rules cannot support multiple held sets, this is a backend prerequisite, not permission to locally increment a mock/production counter. Explicit operator Review/Triage navigation is allowed and pauses acquisition.

Batch file selection/drop accepts multiple supported raster images, preserves FileList order, displays order/group/page assignment for multi-page input, and keeps visible per-file state/progress/error/retry. Do not silently support PDFs/TIFF because the legacy input accepts them: current production Workbench capture accepts JPEG/PNG/WebP. Add document expansion only with an explicit backend contract; otherwise show those types as unsupported. This preserves the supported workbench transport rather than shipping inputs that will always fail.

An incomplete final multi-page group is visibly awaiting remaining pages. Later enqueue can append to that same incomplete group; it must not restart at Page 1. For QR-disabled work, grouping is a proposed file order until the server creates each pending set; send pages serially to its projected target. Never use arithmetic grouping as final ownership or mix assignments across sets. Successful entries remain successful; retry only the chosen failed entry with unchanged operation identities. A dependency failure holds later pages of the same group while independent groups may continue if their server target is available.

## 6. Plugin and phone sensor contracts

### 6.1 Voice Cues

Optional side-effect adapter over acknowledged controller events. Store only a boolean under versioned localStorage key `nexiam.omr.voice-cues.v1`; missing means false until explicitly enabled. Handle unavailable/throwing storage without blocking camera. Never persist image/identity/roster/pairing secrets.

Feature-detect speechSynthesis and SpeechSynthesisUtterance. On a new eligible event, call speechSynthesis.cancel() then speak a short phrase: Page 1 captured. Place Page 2.; Sheet complete.; Flagged item queued.; Hold steady. Emit captured/complete phrases only from acknowledged capture receipts. Deduplicate by operation/event ID, throttle Hold steady to once per five seconds, and cancel on disable/unmount/context change. Never speak applicant names/numbers or scores. Only the controller device speaks in paired operation, avoiding two devices narrating simultaneously. Speech failure is nonblocking and never causes repeated capture or false state changes.

### 6.2 In-frame QR command trigger

Keep command QR separate from signed sheet identity QR/calibration QR. Use exact versioned payloads `NEXIAM:OMR:CMD:1:CAPTURE`, `...:REDO_LAST`, `...:NEXT_SET`; unknown/identity payloads do nothing in the command detector and continue through ordinary sheet handling as appropriate. Maximum command rawValue length 64. Do not parse URLs or execute arbitrary strings.

Feature-detect BarcodeDetector plus qr_code support; unavailable/construction failure disables this toggle with explanation and preserves shutter/Auto-Steady. One detect promise in flight; downsample/throttle to at most ten successful detection attempts per second; pause when hidden/blocked and discard stale-generation promises.

Latch states clear → candidate → latched. Require two consecutive fresh successful detections of the same command; then emit once. Re-arm only after the card is absent on three successful detections spanning at least 300 ms AND 1500 ms cooldown elapsed. Detection errors/blank telemetry are not absence. Multiple command cards in one observation are ambiguous and execute none. Capture receives the same single-flight operation gate as shutter. REDO_LAST opens the reasoned replacement intent; NEXT_SET requests next authorized set or explicit physical-swap confirmation, never advances applicant/page locally. In Review, Crop Check, dialogs or stale context, command capture is ignored/blocked, not queued to fire later unexpectedly.

Prefer a separate optional QR plugin from the existing paper Worker. Its present onmessage dispatcher accepts only type analyze. Adding an emitted QR message without adding an explicit dispatch branch is a silent no-op. If the same Worker is deliberately used, define a discriminated request/result protocol and exhaustively route analyze, reset and QR results on both sides; keep bitmap ownership explicit.

### 6.3 Phone pairing and command poll

Existing CameraSensor callback cannot work across phones. Required backend slice, before calling this feature connected:

- Add an authenticated GET sensor page and server-projected route-bound pairing/control URLs for both production batch and diagnostic run. Endpoint names/URLs are supplied by Laravel projections; JS never reconstructs them or relies on a session/run id from a QR card.
- Parent-selected security policy: same authenticated operator on both devices, with fresh GF-21 guidance.scoring.omr + resource/institution/session/run checks. A pairing grant does not grant a new role or permit another actor to capture/review.
- Pair create POST returns one-use code (stored as hash), five-minute expiry and safe sensor-page link. Authenticate and POST the code to join; no grant token or code in query strings, logs, analytics, browser history or persisted localStorage. Server binds pairing id/node id, exact workbench, operator and generation. Join consumes it transactionally. An unpaired node never activates a domain upload target.
- Pairing controller commands are POSTed under current revision/idempotency. Sensor polls a bounded GET queue with after_sequence every 500 ms while active; single poll in flight, visibility-aware, backoff on disconnect. Commands carry commandId, monotonic sequence, config revision, target snapshot, issued/expiry timestamps and kind. Command TTL is 10 seconds; pairing idle heartbeat timeout 15 seconds blocks acquisition; maximum pairing age one hour or context completion/revocation, whichever occurs first. These are proposed implementation constants to record in the OpenSpec, not pre-existing behavior.
- Explicit node dispatcher handles SET_CONFIG, CAPTURE, REDO_LAST, NEXT_SET, PAUSE, STOP. SET_CONFIG and CAPTURE apply only to the current target/config generation. REDO_LAST/NEXT_SET route an intent back to the controller and wait for an authorized resulting config; they do not mutate domain state on the node. Unknown commands get a rejected acknowledgement. Commands are at-least-once delivery with server-stored ack/result; duplicate commandId returns original outcome without a second encoding.
- Sensor acknowledgements are applied, rejected, or failed with safe reason and optional stagedFrameId. Heartbeat/status carries source/config generation, targetKey, camera readiness, gate/progress summary and last acknowledged sequence. It carries no score, key or roster. Controller displays disconnected/stale state honestly.
- Required two-phase remote frame handling: sensor stages immutable raw bytes directly to an authenticated scoped frames POST, bound to pairing generation + command + target + input hash. Controller receives an expiring private preview reference and the same CameraFrame shape as local. This staging is necessary for controller-side Manual Crop Check before domain acceptance; it is not an accepted capture. After crop choice, ordinary production/diagnostic capture command resolves that staged reference server-side under the same actor/context and existing capture authority. No full-resolution blob relayed over control polling, public image, browser-chosen arbitrary asset, or premature page advancement. Auto/Batch can finalize the staged frame immediately through the same guarded command.
- Stage/ref transport must be explicitly added to both capture FormRequests/controllers and authority command payload validation, mutually exclusive with a raw uploaded file, and bind all policy/hash/target checks. Existing endpoints require an uploaded image and do not already support this. Staged bytes expire after ten minutes; cancel/revoke/expiry makes them unavailable; cleanup uses the existing private asset lifecycle pattern. Keep input immutable and one accepted finalization per operation with durable replay, actor, target, policy and audit binding.
- Revocation, logout/permission loss, source switch, terminal/expired context or node visibility loss pauses command execution and releases Worker/stream/WakeLock. Reconnect requires fresh projected context/config; never apply a buffered shutter to the new current page.

CameraSensor owns permission, stream, local Worker/QR, encoding, optional dim UI and WakeLock only. It does not select a template, candidate, score, material, page or authoritative mode. Dim does not mean hidden/background; resume after actual browser visibility loss must reacquire WakeLock when supported and wait for fresh controller configuration. Permission and WakeLock failures have visible recovery; late getUserMedia resolutions after teardown stop their tracks.

## 7. Evidence, triage, queue and honest progress

### 7.1 Review and triage

Reuse OmrEvidenceStage + OmrSheetEvidenceCanvas + OmrRegionCrop. One identity credentials row, one main interactive sheet, item inspector and bottom filmstrip. No return to the plain OmrCaptureStage image viewer. Bind every image/crop to its own asset coordinate space: aligned geometry uses aligned image, raw geometry requires the recorded transform; an overlay URL is not automatically interchangeable.

Review model supports an accepted sheet OR a held pending-set subject. The latter renders all expected pages and identity evidence, reason and eligible scoped assignment before confirm/adopt. Mock shows only its synthetic instance labels; no fabricated production examinee/session/score. Physical page switch invalidates old item/image promises and does not show the previous page while loading. Page/area/filter/item-pagination have distinct typed fields. Filmstrip navigation preserves drafts through shared save/discard/cancel guard, and never saves or completes merely because the user moved to the next page.

RapidTriageItem is a true discriminated union, not a flat record with every identity field optional:

- ambiguous_bubble: stable id including capture + physical page + item + evidence revision/hash; capture/item identities, current parent/item revision, machine observation/options, crop/asset binding, review reason choices and existing saved decision state. Options preserve exact variable tokens (including non-A–D); Void maps deliberately to the existing blank decision rather than inventing an authoritative void answer.
- unresolved_applicant_id: stable pending-set or sheet identity with target revision; declared identity method; all expected page image/crop/decision bindings; scoped eligible candidate assignment/attempt ids with labels; resolution command and required reason. Never use a display applicant number in place of the candidate's canonical assignment/attempt id.

Both adapters' readTriage must return both item kinds. Use typed recovery codes/identity state for unresolved_applicant_id, not parsing English messages. For pending QR-disabled identity resolution, one card can represent the set but must expose confirmation of every expected page. A single-page match must not clear a cross-page conflict. Keep failed processing rows in queue recovery rather than fabricate bubble evidence.

Grid props: items, load state, density, canCommit and one typed onIntent (choose/save decision, choose/confirm match, commit, back). Mutations return acknowledged controller state; remove successful-default callbacks and localConfirmed based on result !== false. Confirm is valid only after the exact decision_saved receipt and fresh projection. A merely opened review screen is not linked identity. After parent/item revision/hash changes, invalidate prior local selection/confirmation and reload/rebase explicitly. Persisted machine observations remain immutable.

Fix the six Lucide imports. Remove the triage h1/application-header duplication: its title/count/density is a subordinate toolbar under the sole WorkbenchHeader. Empty/loading/denied/failed/stale states are distinct; failed identity link has inline error and retry, not an unhandled rejection or silent false confirmation. Commit uses projected completion command/holds and actual receipt, not allResolved alone.

### 7.2 Queue

Use one shared classification helper for unfinished/needs_review/clean/failed; clean means a server-ready/reviewed/complete state with no unresolved recovery, not simply !isFlagged. All includes processing; unfinished rows retain status without green Clean badges. Total/flagged counts use the same inventory as the displayed list (flagged sheets/sets, not number of ambiguous bubbles).

Replace Q14 fallback with exact structured question_no when present; else Ambiguous bubble. Unknown failures get their real recovery label or Needs review. Use Applicant Number/Unresolved Applicant ID consistently with current staff vocabulary; do not infer an examinee match from a file name or QR command.

Queue receives typed progress and callbacks for select/openTriage/retryFile/complete/close; it remains a desktop centered modal >=1024px and mobile bottom drawer below that. Reuse repository dialog primitives for focus trap, return focus, scroll containment, Escape/backdrop and reduced motion. Dismissal never clears a manifest or marks work complete. Clicking a sheet explicitly chooses Review; clicking Triage chooses Triage after the same dirty guard. Closing restores the prior stage, not forced Camera.

Progress semantics must be explicit:

- `ingestion = {acceptedPages, knownPageTotal|null, activePages, failedPages}`. For selected files, total is exact; for an open-ended live batch it is unknown and UI uses `X/—`, not invented 100% completion.
- Queue separately shows sheet/set counts and analysis/review status; do not divide sheet count by page count.
- File progress has observed uploading bytes when available; if transport does not expose upload byte progress, show real stage/indeterminate progress, not synthetic 55% bytes. Accepted receipt finishes upload only; it does not mean analysis or batch completion.
- `Ingesting: X/Y · Z Flagged` uses accepted pages versus selected expected pages, and Z counts held/flagged sets. Spinner animates only when real work is active. Per-file retries remain visible in queue/dropzone without leaving Camera.

## 8. File-by-file implementation responsibilities

| File | Required change and prohibited responsibility |
|---|---|
| Components/Omr/Workbench/OmrWorkbench.svelte | Replace Snippet-rich interface with §3. Instantiate shared controller. Render exactly Header + one stage + queue/crop/settings/dirty dialogs. Mount CameraDeck directly. Delete permanent split rail, duplicate queue launch controls, injected capture/selection/queue paths and legacy stage aliases live/gallery/queue. Render typed pending-set/identity holds internally. Preserve existing authorization/recovery/acknowledged review rules. |
| OmrWorkbenchHeader.svelte | Single application header, safe context title, connection status, Camera/Review/Triage navigation, settings, projected completion, exit and optional onOpenGuide. Completion labels come from production/diagnostic semantics; no production-success wording for Mock. Remove unused restart/shortcuts callback props unless wired to actual shared settings/menu actions. No arbitrary center-stage slot. |
| OmrCameraDeck.svelte | §4 props only. Render preview/HUD, mode/submode/delay and ring/shutter, page target, source selector, tools/upload/drop progress and queue entry. Emit intents; do not issue capture HTTP, resolve a candidate, mutate server page or implement redo as shutter. Camera acquisition moves into LocalCameraSource, while preview attachment remains internal. |
| OmrBatchQueueModal.svelte | Shared status/progress helper, truthful badges and pending rows; no Q14. Render manifest states/retry, real sheet/set progress, eligible triage/complete controls and accessible responsive modal behavior. |
| OmrRapidTriageGrid.svelte | Add six named Lucide imports. Consume both discriminated item kinds and acknowledgement-based state. Support all-page identity confirmation/reason and safe revision invalidation. No default successful no-op handlers; no standalone second application header. |
| OmrEvidenceStage.svelte | Preserve interactive sheet/crop/density/filmstrip implementation. Consume typed sheet/pending subject and evidence query; render image+identity coordinates correctly, stable item keys and authoritative saved state. Parent controller handles drafts, intent dispatch and permission. No invented Mock applicant/score. |
| Pages/Assessment/Omr/CameraSensor.svelte | Make a real authenticated node page receiving safe pairing/node bootstrap props, not an onCapture function from Inertia. Reuse local source/Worker/plugin engine and implement explicit remote command dispatcher, staging, ack/heartbeat, dim/WakeLock teardown. No domain review or template/page selection. |
| Pages/Assessment/Omr/Capture.svelte | Keep route/page-state bootstrap and production adapter creation only. Mount shared Workbench keyed by workbench_id with initialProjection/adapter/title/onExit. Move all live camera, latch, manifest, queue/evidence/triage and pending-set UI/logic behind the shared module; delete obsolete JS/CSS/imports and markup, not compatibility aliases. Keep absent-material/start/denied states truthful and preserve existing supplier-stock/issuance/manual-QR/reproduction/recovery operations as typed shared tools where currently offered—do not drop them just to thin the wrapper. |
| lib/omrViewfinderSession.ts | Preserve injected worker/clock and single-flight lifecycle. Add selectable dwell configuration, lock-progress callbacks, fresh observation timestamps, snapshot identity/config and reset reasons. Separate in-flight latch from accepted-target and physical-swap latch in coordinator. Do not reset accepted swap protection just because start() recreates Worker. |
| lib/omrViewfinderWorker.ts | Retain bounded downscale, four gates, normalized TL/TR/BR/BL and bitmap cleanup. Include observation timestamp/geometry availability needed by dwell and absent-paper state; explicitly route every new message if extended. Do not receive roster, answer keys, expected truth or HTTP authority. Avoid duplicate pixel scans/copies when existing analysis output suffices. |
| lib/omrIntakeManifest.ts | Give every entry/group stable intent and idempotency IDs, state including awaiting_target/crop_check/reconciling/accepted/failed/blocked, immutable target snapshot once assigned and source hash. Append to incomplete groups; maintain separate proposed grouping versus authoritative server assignment. Targeted retry only. Metadata fingerprint is a UI convenience, not canonical duplicate detection. Do not retain Files/object URLs beyond needed retry lifetime. |
| lib/omrWorkbench.ts | Add canonical capture_target, safe shared snapshot/receipt/intent/error/triage/status/progress types and validation while preserving strict identity/revision acceptance. Backend-provided capabilities remain authority. New variants must be traced through both adapters and controller switch, not only added to a type union. |

Supporting files are required, not optional handwaving: add `lib/omrWorkbenchController.ts`, `lib/omrWorkbenchAdapters.ts` (or one file per real authority adapter if sibling convention favors it), `lib/omrCameraSource.ts`, `lib/omrCapturePlugins.ts`, and a shared Workbench/OmrCropCheckModal.svelte. Extend existing omrWorkbenchClient only for the new explicitly supported crop/staged-frame/command transport; do not create another generic HTTP client. Add backend pairing/command/staging Actions, Query, controller/FormRequests, schema/private-frame lifecycle and authorization tests in system/ as a named end-to-end slice. Exact backend filenames follow the existing Operational namespace and Action/Query conventions during implementation; do not pretend frontend-only work satisfies paired operation.

Remove OmrCaptureStage/OmrReviewStage only after all active imports/callers are migrated; preserve independent diagnostic/Studio consumers of evidence canvas/crops. No cross-domain Domain-2 query/business changes belong to this cut.

## 9. Tracer-bullet task graph and acceptance

Each task is a connected behavior through the public or internal seam, not a layer-only scaffold. All tasks begin unchecked in the parent OpenSpec; existing source is not completion evidence.

### D1.0 — Lock authority and interfaces

Record §3 props, target, intent/receipt contract, mode matrix, remote/staging security, crop one-pass policy and exact trace/stories in owning OpenSpec; reconcile 300-ms wording and prior live-scoring hold with current founder scope. Coordinate onOpenGuide and capture_target fields with Domain 3. Acceptance: Production and Mock adapter contract cases identify same field meanings; every command producer has a named consuming dispatch branch; missing backend operation is explicitly blocked, not successful no-op. Main updates master checkpoint/HANDOFF during integration, without claiming code shipped.

### D1.1 — Single-shell vertical cut

Depends D1.0. Migrate production route into the exact shared Header + CameraDeck mount using a real production adapter; keep capture→projection→private evidence path functional and preserve pending stock/issuance/retake/identity tools. Provide matching adapter contract fixture for diagnostic to unblock Domain 3. Acceptance: exactly one data-omr-workbench-header, one live video/Worker per local source, full-width center stage and no data-omr-stage=queue rail. Q opens overlay preserving stage; close restores it. No caller snippets/legacy aliases/hidden fallback camera remain. GF-22 empty/denied/loading/error/expired states are exercised.

### D1.2 — Manual capture, Crop Check, ordered pages and Review

Depends D1.1. Connect real crop policy request validation/authority/worker handling, shared dialog, immutable raw frame/hint binding and acknowledgement. Acceptance across 1-, 2- and 4-page targets: shutter/Space/single upload → editable four corners → Straighten or Keep Original → acknowledged next page; cancellation/failure never advances. One selected warp only; original policy does not bypass marker/identity/layout/qualification gates. Complete set opens Review, including held write-in identity and processing state. EXIF input, missing quad, invalid corners, source switch during encode and stale response cannot cross target/page. No score exists before real production completion.

### D1.3 — Adjustable Auto and physical-swap latch

Depends D1.2. Acceptance with injected clock/Worker: each of 150/300/500/800 waits at least selected continuous fresh dwell; ring follows that dwell; gate loss/gaps/mode/delay/source/visibility changes reset it. One synchronous gate prevents simultaneous shutter/Auto/QR/remote requests. Awaiting upload/crop/reconciliation disables duplicates. Target changes alone do not recapture stationary paper; 500-ms confirmed absence plus new lock or explicit Sheet swapped rearms. Page 1 of Instance #2 is not latched by Instance #1, and late Instance #1 capture cannot mark Instance #2 captured.

### D1.4 — Real Batch with both trigger variants and manifest

Depends D1.3 plus any required backend next-set/held-set support. Acceptance: Auto-Steady uses dwell; Manual/QR never captures from lock alone. Multi-file picker/drop shows ordered page groups, progress, per-file result/retry; selecting remaining page later continues the incomplete group. Server target wins over client grouping, all pages bound to one set, independent failures isolated and same-key retry produces one capture. Network timeout after server acceptance reconciles exactly once. No automatic transition out of Camera, including flagged/complete set; explicit Review pauses camera. Upload accepted versus analyzed versus human-completed progress remain distinct; unknown live total is not fabricated. Unsupported file types fail before submission.

### D1.5 — Review, triage and universal queue through both adapters

Depends D1.1/D1.2; may proceed alongside D1.3/D1.4. Acceptance renders real ambiguous-bubble and unresolved-identity cards from Production and diagnostic contracts, all six icons resolve, exact variable options preserved and no Q14 invented. Multi-page conflicting/write-in identity requires all-page evidence + reason and canonical eligible assignment, then actual ack/adoption; navigation alone cannot mark resolved. Stale item/hash, denied save, partial inventory and failed link stay unresolved with retry. Header/Queue/Triage completion all dispatch only a currently projected command and require its receipt. Canvas bubble click, physical-page navigation, arrow filmstrip, pinch/wheel zoom, Save & Next and dirty save/discard/cancel work on desktop/mobile without stale images.

### D1.6 — Optional voice and QR plugins

Depends D1.3/D1.4. Acceptance: storage survives reload, unavailable APIs fail nonblocking, cancel precedes new speech, repeated events speak once, no private identity spoken. Held QR fires once, candidate instability/multiple cards fires none, remove+cooldown rearms, stale detect promise never fires after switch/pause. CAPTURE shares shutter latch; REDO_LAST requires real replacement reason/path and invalidates superseded evidence per existing domain contract; NEXT_SET gets server target/arms swap and cannot infer candidate. In-flight errors never count as card removal. Worker message extension, if any, has tested receiving branches.

### D1.7 — Paired-phone source as real second adapter

Depends D1.0/D1.2/D1.3 and backend pairing/command/staging slice. Acceptance uses two independently authenticated browser contexts, same scoped operator: create/join one-use grant, node polls current config, local Manual capture and paired Manual capture both yield same Crop Check/receipt; Auto/Batch match same state machine. Wrong actor/run/institution, expired/reused code, revoked capability, duplicate/stale/expired command, target/source generation switch and late staged frame are denied/no duplicate. Controller shows truthful disconnect; no fresh config means no new capture. Sensor directly stages private bytes, controller finalizes through existing authority, and no domain capture/page advancement exists before finalization. Test STOP/PAUSE/SET_CONFIG/CAPTURE/REDO_LAST/NEXT_SET dispatch explicitly. Real phone camera/WakeLock/QR performance is separate hardware evidence, not inferred from Playwright.

### D1.8 — Integrate callers and acceptance handoff

Depends all above and Domain-3 real adapter integration. Domain 3's Shading Guide trigger lives inside the same Header via onOpenGuide; returning from guide/crop/queue resets dwell. Run parent-owned serialized focused checks after changes land: omr-viewfinder-session/worker, intake-manifest, client-quad-hint, workbench/components/dialogs/operational-run and new source/plugin/controller/adapter contract suites; focused Pest operational Workbench, pending pairing/manual identity/replacement/item-review and new crop/remote security/idempotency/transaction cases. Browser acceptance at 1440×900 and 390×844 checks one header/full-stage camera, centered shutter/ring, responsive Queue focus/dismiss/return, both triage kinds, explicit Review and dirty guards, no overflow/duplicate camera or fabricated data. Build/typecheck and changed-file formatting run once by main, not concurrently by slice agents.

Update active tasks, master checkpoint and HANDOFF with actual checks and their scope; include additive/isolated seed commands, staff logins, source/target starting state, supported feature URLs resolved by route tooling, teardown/recreate steps, and remote pairing repro. Do not run shared reset/reseed, expose real pairing secrets or claim physical qualification. Existing known staff credential in OMR HANDOFF is guidance.counselor@nexiam.test / password, but its current ability to access a particular isolated scenario must be verified by main rather than assumed. No applicant login is required merely to operate staff OMR; if a seeded applicant is used, record its current scenario credential in that final handoff.

## 10. Integration decisions and limits

Settled for this design: onOpenGuide callback instead of arbitrary Snippet, single external authority adapter, context.capture_target with instance identity, Queue orthogonal to stage, trigger-derived capture_mode, server one-pass crop, two-phase phone staging for Manual Crop Check, acknowledged decisions, shared two-kind triage, and explicit unsupported/denied command outcomes.

New remote timeout/poll/cooldown/default-voice constants above are concrete proposed specification values; adopt them in the OpenSpec before implementation, not as assertions about present code. Remote transport, operational crop policy, and multiple held Batch sets are real backend dependencies. The research note's suggestion to upload straight into an existing accepting capture endpoint needs the staging refinement for Manual Crop Check; otherwise it advances the page before the operator chooses/cancels. Backend supported sheet/hold/replacement operations must be preserved or implemented, not concealed by a thin frontend.

This audit provides structural source evidence only. No test/build/browser execution, runtime acceptance, device capability, actual data readiness or paper qualification is claimed.
