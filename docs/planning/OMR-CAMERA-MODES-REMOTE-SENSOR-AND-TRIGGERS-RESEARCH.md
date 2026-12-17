# OMR Camera Modes, Remote Sensor, and Trigger Research

**Scope:** research and design recommendations only; no application code changed. Existing behavior below is distinguished from proposed behavior. The active OMR OpenSpec remains authoritative for capture, identity, qualification, idempotency, and server-side state; this note does not authorize implementation beyond it.

## Findings at a glance

- `OmrCameraDeck.svelte` already owns local camera selection, the Manual/Auto/Batch selector, shutter, redo-shaped control, queue entry, and upload callback. `CameraSensor.svelte` is already a separate, stand-like camera page with its own local `MediaStream`, viewfinder, steady auto-capture, and direct `onCapture(file, hint)` callback. These are parallel components, not yet a unified source abstraction or paired remote-control system.
- The shared `createOmrViewfinderSession` hardcodes a 300 ms dwell after lock and uses a synchronous capture latch. Its Worker, stale-generation guard, and independent stability gate are reusable for either local video or a sensor-local viewfinder; only the transport of the resulting image and control events needs abstraction.
- Current Batch is effectively Auto (because all non-Manual modes enable viewfinder auto capture). The requested Batch + Manual/QR trigger is a distinct explicit submode, not existing behavior.
- QR detection is optional/experimental and not widely available. It must be capability-detected with a non-QR/manual fallback. QR actions should edge-trigger on a stable recognized command, not execute every frame.
- The camera tools expose a Voice Cues toggle, but the inspected component contains no speech synthesis implementation. An event-driven single-slot cue policy can use `speechSynthesis.cancel()` before speaking the latest relevant short cue.

## 1. Unified camera source: local stream or paired phone sensor

### Existing code evidence

`OmrCameraDeck` requests a local `MediaStream` through `navigator.mediaDevices.getUserMedia`, selects a local device, assigns the stream to a `<video>`, and captures a canvas frame before calling its `onCapture` prop ([`OmrCameraDeck.svelte`, lines 83–124, 252–308, 329–379](../../system/resources/js/Components/Omr/Workbench/OmrCameraDeck.svelte#L83)). `CameraSensor` independently requests its rear-facing local stream, starts the same viewfinder session, converts the video frame to JPEG and invokes its `onCapture(file, hint)` callback ([`CameraSensor.svelte`, lines 26–63, 93–123, 125–173](../../system/resources/js/Pages/Assessment/Omr/CameraSensor.svelte#L26)). It advertises a “Remote Stand Camera Node” and offers a manual shutter, dim-screen state and wake lock ([same file, lines 69–91, 192–227, 230–253, 256–317](../../system/resources/js/Pages/Assessment/Omr/CameraSensor.svelte#L69)). The word “Remote” currently describes a stand-device page; these inspected lines do not implement pairing, remote state commands, or a controller/sensor message channel.

Both pages depend directly on an HTML video source and `createOmrViewfinderSession`; the source session currently only accepts a `video()` provider and an `onCapture` callback ([`omrViewfinderSession.ts`, lines 7–20](../../system/resources/js/lib/omrViewfinderSession.ts#L7)). Diagnostic and production capture are separate server adapters: diagnostic capture requires an authenticated actor, accepts the image and dispatches `CaptureStart` against the route-bound run ([`OmrDiagnosticWorkbenchController.php`, lines 193–223](../../system/app/Http/Controllers/Assessment/OmrDiagnosticWorkbenchController.php#L193)); production verifies the authenticated user, scoring capability/session, and that the batch belongs to the grading session before dispatching capture ([`OmrProductionWorkbenchController.php`, lines 274–297](../../system/app/Http/Controllers/Assessment/OmrProductionWorkbenchController.php#L274)). Thus the trusted destination should remain server-selected by the active route/run/batch, not supplied as a free client-selected template.

`getUserMedia()` asks permission and resolves to a `MediaStream`; it is HTTPS/secure-context restricted, and camera access has explicit permission and browser indicator requirements (MDN: [MediaDevices.getUserMedia](https://developer.mozilla.org/en-US/docs/Web/API/MediaDevices/getUserMedia)). This is the correct local sensor API on both laptop and phone. The phone can run its own local camera stream and upload captured JPEG frames; it need not stream live video to the controller.

### Recommended interface and channel

Use one conceptual `CameraSource` contract at the workbench boundary, with source-specific acquisition hidden behind adapters:

| Contract area | Local source | Paired phone sensor |
|---|---|---|
| Source identity | Device id + current stream generation | Paired sensor id + pairing generation |
| Viewfinder | Controller page owns `<video>` and Worker | Sensor page owns `<video>` and Worker; send concise status to controller |
| Capture result | `File`/image + advisory quad and dimensions | Same `File`/image + advisory quad and dimensions, posted directly to the active run/batch capture endpoint |
| Trigger/control | Controller calls local capture/manual/redo/set-mode | Controller emits versioned `SET_MODE`, `CAPTURE`, `REDO_LAST`, `NEXT_SET`, `PAUSE`, or `STOP` command; phone acknowledges command id/state |
| State projection | Local viewfinder and queue state | Sensor heartbeat, readiness, current page/target, lock/countdown, last acknowledged command; authoritative queue/review remains on controller |

Keep the controller as the sole owner of Manual/Auto/Batch, current page/target, shutter and redo intent, queue/review, and diagnostic-versus-production context. The sensor owns permission, stream, local framing/lock analysis, and encoding. The phone should upload images directly to the already route-bound capture endpoint rather than relay full-resolution image blobs over a control channel; only bounded state and commands cross the pairing channel. Its submitted quad is advisory, consistent with the active OMR contract: server validates/refines it and it must not bypass registration/qualification ([active design, lines 109–125](../../openspec/changes/omr-dual-mode-and-flexible-paper-lifecycle/design.md#L109)).

For a practical same-origin no-TURN channel, use authenticated HTTP pairing/control plus either a small authenticated command/state poll or same-origin SSE for server-to-phone push, with ordinary authenticated POST for acknowledgements and image upload. The current WHATWG HTML Living Standard defines EventSource as an HTTP push interface and specifies its one-way event-stream and reconnection behavior ([Server-sent events, §9.2](https://html.spec.whatwg.org/multipage/server-sent-events.html#server-sent-events)); the sensor posts acknowledgements/results separately. EventSource credential behavior and CORS configuration must be treated deliberately (MDN: [EventSource constructor](https://developer.mozilla.org/en-US/docs/Web/API/EventSource/EventSource)). A bounded DB/cache cursor poll is a simpler fallback if the deployment/runtime does not support a durable event stream. Neither design needs WebRTC or TURN because no peer-to-peer media connection is being established.

**Security boundary (recommendation, not current feature):** create a short-lived, revocable pairing grant tied server-side to the authenticated operator, exact diagnostic run or production batch/session, and camera-node identity. Exchange it through an authenticated same-origin pairing action, keep it out of URLs/logs, and scope sensor credentials to that exact capture context and minimum allowed operations. Each command should have an opaque id, monotonic revision/expiry and acknowledgement; reject stale/replayed commands and verify current run/batch ownership/capability server-side at upload. Treat pairing as delegation of capture only—not permission to select a template, assign identities, review/accept scores, or broaden operator access. Disconnect/expiry/revocation must fence future uploads/commands. Existing controller checks support this shape but do not themselves establish phone pairing.

## 2. Adjustable steady-lock delay and sheet-swap state machine

`createOmrViewfinderSession` samples approximately every 100 ms, scales frames for analysis, keeps one analysis request in flight, rejects stale generation/frame responses, and defines `LOCK_DURATION_MS = 300` as a module constant ([`omrViewfinderSession.ts`, lines 12–44, 97–147](../../system/resources/js/lib/omrViewfinderSession.ts#L12)). A result is locked only when the quad exists and all four gates (`in_bounds`, `angle_ok`, `steady_ok`, `lighting_ok`) pass; `lockedSince` starts on the first such result and automatic capture occurs when elapsed time reaches the fixed duration ([same file, lines 157–200](../../system/resources/js/lib/omrViewfinderSession.ts#L157)). The worker's `steady_ok` compares the current quad with a prior recent quad and the other gates independently constrain geometry and lighting ([`omrViewfinderWorker.ts`, lines 282–337, 391–406](../../system/resources/js/lib/omrViewfinderWorker.ts#L282)). The existing contract describes this viewfinder as advisory, single-flight, latched and manually capturable ([active OMR design, lines 123–125](../../openspec/changes/omr-dual-mode-and-flexible-paper-lifecycle/design.md#L123)).

Make `lockDurationMs` an explicit session option with validation/clamping and a selected duration (`150` Fast, `300` Standard, `500` Careful, `800` Deliberate). Keep Standard as default to preserve current behavior. Compute countdown from monotonic `performance.now()` timestamps, not wall time: `remaining = max(0, lockDurationMs - (now - lockedSince))`; visualize progress as a ring (`elapsed / lockDurationMs`, clamped to 0..1) and show a short accessible countdown/status. At current 100 ms cadence, the ring advances on analysis results rather than guaranteeing millisecond-precise UI timing; a display timer may animate between results but the capture decision must remain in the session, based on monotonic time and a fresh valid lock.

Changing delay, source generation, page/target, visibility, or mode resets dwell and countdown. Changing to a shorter delay while already locked must not fire immediately from elapsed time accumulated under the old value; re-arm from a fresh lock interval. Preserve the existing synchronous capture latch and pending-upload guard so timer ticks, remote triggers, and QR events cannot encode duplicate frames.

Suggested lock-cycle state:

```text
unlocked → steady_dwell(startedAt, lockDurationMs) → capture_in_flight → captured_wait_for_swap
   ↑                 │ lock/gate fails                 │ upload accepted
   └─────────────────┴─────────────────────────────────┘
```

For Batch + Auto-Steady, each successful capture enters `captured_wait_for_swap`; do not capture again merely because the same sheet stays in view. Re-arm only after a physical swap signal: preferably an explicit `NEXT_SET` command/visible operator “Sheet swapped” action, or a defined sustained “paper absent / lock broken” interval followed by a new lock. A genuine unlock clears the current lock/dwell, but requiring explicit swap confirmation is safer when an operator may momentarily misframe the same sheet. Leave threshold/timeout/confirmation as a product-tunable value; do not infer a new applicant identity or set from CV.

## 3. Mode and batch trigger matrix

The current component type has `manual | auto | batch`; `setAutoEnabled(mode !== 'manual')` means Auto and Batch presently both auto-trigger, while Manual disables auto and retains the shutter ([`OmrCameraDeck.svelte`, lines 27–28, 154–163](../../system/resources/js/Components/Omr/Workbench/OmrCameraDeck.svelte#L27)). The current Batch value is selected from the mode buttons and surfaced as “Hands-Free Batch,” but there is no Batch trigger submode control in the inspected component ([same file, lines 506–525, 627–644](../../system/resources/js/Components/Omr/Workbench/OmrCameraDeck.svelte#L506)). The current shared capture callback does not change diagnostic/production scope and the current screen exposes queue counts and a queue-opening action ([same file, lines 484–498](../../system/resources/js/Components/Omr/Workbench/OmrCameraDeck.svelte#L484)).

| Mode | Auto on steady lock? | Shutter/remote trigger | Review/navigation | Intended behavior |
|---|---|---|---|---|
| **Manual** | No | Local shutter or controller-authorized remote shutter | Use normal current capture/review flow | Operator deliberately frames and captures one page; preserve a simple manual fallback. |
| **Auto** | Yes, after selected dwell | Manual shutter remains available | Use normal current capture/review flow | One capture for the active page/target; existing target latch and queue flow remain authoritative. |
| **Batch — Auto-Steady** | Yes, after selected dwell and a new-sheet arm | Manual/remote controls may pause or force capture | Stay on Camera; append captures to background queue; review from queue without leaving capture mode | Repeated sheet cycle; after each accepted capture wait for explicit/sustained sheet-swap reset before rearming. |
| **Batch — Manual / QR Trigger** | No | Local shutter, authenticated remote shutter, or recognized in-frame `CAPTURE` command | Stay on Camera after each capture; append to background queue; review is a separate queue action | The camera remains ready and does not auto-capture on lock; QR/manual command gates each capture. |

Model this as `mode: Manual | Auto | Batch` plus `batchTrigger: AutoSteady | ManualQr` rather than treating batch as a fourth exclusive mode. Manual/Auto changes should not silently switch batch submode; leaving Batch clears any batch-specific “waiting for swap” arm. In all modes the server-backed pending capture set, current page target, duplicate/identity resolution, and review workflow continue to own acceptance; the UI mode only chooses when to request a capture. For QR-disabled multipage work, the active design already requires route-bound context and server-owned pending capture set with revision/idempotency/expiry/page target, rather than client-selected template ([active design, lines 115–120](../../openspec/changes/omr-dual-mode-and-flexible-paper-lifecycle/design.md#L115)).

## 4. In-frame QR command triggers

`BarcodeDetector` can decode barcodes from image sources and returns each code's `rawValue`; MDN marks it experimental and says availability varies, even though it may run in Web Workers (MDN: [BarcodeDetector](https://developer.mozilla.org/en-US/docs/Web/API/BarcodeDetector), [detect()](https://developer.mozilla.org/en-US/docs/Web/API/BarcodeDetector/detect)). The existing `QrScanner.svelte` checks `BarcodeDetector` availability, constructs it with `{ formats: ['qr_code'] }`, scans asynchronously, and suppresses repeat identical values for 1500 ms; its loop is scheduled with `requestAnimationFrame` and catches per-frame failures ([`QrScanner.svelte`, lines 202–260](../../system/resources/js/Components/qr/QrScanner.svelte#L202)). That is a useful project-local implementation pattern, but a fixed time cooldown alone does not encode the desired QR-card state transitions.

Recommended state machine, in the phone/local camera sensor context:

```text
clear → candidate(command) → accepted(command, eventId) → latched(command)
  ↑             │ not repeated/stable               │ card absent for N detections or cooldown + clear
  └─────────────┴───────────────────────────────────┘
```

1. Feature-detect the constructor and `getSupportedFormats()` where available; if `qr_code` is unsupported or construction/detection fails, keep shutter and ordinary Auto-Steady available and show QR trigger unavailable. Do not make the browser API a requirement for capture.
2. Allow only exact, versioned command payloads such as `CAPTURE`, `REDO_LAST`, `NEXT_SET`; reject unknown, malformed, oversized or run-identifying payloads. These are local trigger intents, not authorization, identity or scoring data.
3. A detection frame may return the same QR repeatedly. Require the same normalized command across a small number of successful detections, then edge-trigger once and latch that exact command. Also maintain a cooldown; re-arm only after the QR is absent across a configured number/time of scans (recommended) and cooldown has elapsed. This requires a remove/re-present gesture and avoids repeat firing while the card remains in frame.
4. Keep scan calls single-flight; use generation/cancellation tokens so late `detect()` promises after pause/unmount/source switch cannot invoke commands. Do not run expensive `detect()` on every frame if prior detection is still pending.
5. Route `CAPTURE` through the same guarded capture entry point as the shutter. `REDO_LAST` must call the domain-supported retry/replacement/review intent and preserve its revision/idempotency/audit rules; it must not merely clear a client target latch and pretend the server's prior capture was replaced. `NEXT_SET` requests the existing authorized pending-set transition or explicitly arms a new sheet; never advance authoritative page/applicant identity solely because a QR card says so.

## 5. Non-blocking voice cues

The viewfinder has an in-memory `voiceCuesEnabled` flag and a Voice Cues menu item, but the inspected `OmrCameraDeck.svelte` contains no call to `window.speechSynthesis` ([`OmrCameraDeck.svelte`, lines 91–99, 506–524](../../system/resources/js/Components/Omr/Workbench/OmrCameraDeck.svelte#L91)). This is a UI toggle, not evidence that cues are currently spoken.

`window.speechSynthesis.cancel()` removes all queued utterances and immediately stops any currently speaking utterance; `SpeechSynthesisUtterance` is the per-message speech request and exposes completion/error events (MDN: [SpeechSynthesis.cancel](https://developer.mozilla.org/en-US/docs/Web/API/SpeechSynthesis/cancel), [SpeechSynthesisUtterance](https://developer.mozilla.org/en-US/docs/Web/API/SpeechSynthesisUtterance)). The W3C Web Speech API draft describes scripted speech synthesis and its utterance queue/event model ([W3C Community Group Draft](https://webaudio.github.io/web-speech-api/)).

Use speech as optional, non-authoritative feedback. Keep one active cue at most: on a new higher-value OMR event, call `speechSynthesis.cancel()`, create a short `SpeechSynthesisUtterance`, set language/rate, then `speak()` it. Do not `speak()` every analysis frame. Map events to concise phrases: accepted capture (“Page 1 captured. Place Page 2.”), completed set (“Sheet complete.”), sustained poor framing (“Hold steady.”), and queued review (“Flagged item queued.”). Apply event deduplication and throttling to repetitive “Hold steady”; suppress stale prompts after mode/page/run changes. A new capture/page transition should cancel an obsolete “hold steady” prompt. Low-value cues may be dropped while speaking; the current state and accessible visual status remain the source of truth. On disable/unmount cancel speech and clear pending cue state. Feature-detect `speechSynthesis` and preserve all controls when absent or unavailable; no polling or awaited speech completion belongs in the capture/upload path.

## Sources

### NEXIAM code / active contract

- [`OmrCameraDeck.svelte`](../../system/resources/js/Components/Omr/Workbench/OmrCameraDeck.svelte): local camera, mode control, capture callback, queue, shutter/redo affordances, voice/QR toggles.
- [`CameraSensor.svelte`](../../system/resources/js/Pages/Assessment/Omr/CameraSensor.svelte): separate camera-node page, local stream, viewfinder, direct callback, manual shutter, wake-lock/dim display.
- [`omrViewfinderSession.ts`](../../system/resources/js/lib/omrViewfinderSession.ts) and [`omrViewfinderWorker.ts`](../../system/resources/js/lib/omrViewfinderWorker.ts): 100 ms worker-based advisory lock analysis, fixed 300 ms dwell, capture latch, geometry/stability/lighting gates.
- [`QrScanner.svelte`](../../system/resources/js/Components/qr/QrScanner.svelte): project-local `BarcodeDetector` capability check and duplicate-value suppression pattern.
- [`OmrDiagnosticWorkbenchController.php`](../../system/app/Http/Controllers/Assessment/OmrDiagnosticWorkbenchController.php), [`OmrProductionWorkbenchController.php`](../../system/app/Http/Controllers/Assessment/OmrProductionWorkbenchController.php): existing authenticated, route/run/session-bound capture adapters.
- [`omr-dual-mode-and-flexible-paper-lifecycle/design.md`](../../openspec/changes/omr-dual-mode-and-flexible-paper-lifecycle/design.md): active authority for advisory client geometry, server-owned pending capture sets, and viewfinder capture guard.

### Primary Web API sources

- MDN, [`MediaDevices.getUserMedia()`](https://developer.mozilla.org/en-US/docs/Web/API/MediaDevices/getUserMedia).
- MDN, [`BarcodeDetector`](https://developer.mozilla.org/en-US/docs/Web/API/BarcodeDetector) and [`BarcodeDetector.detect()`](https://developer.mozilla.org/en-US/docs/Web/API/BarcodeDetector/detect).
- W3C, [Server-Sent Events](https://www.w3.org/TR/2021/SPSD-eventsource-20210128/) (W3C-hosted specification record); MDN, [`EventSource()`](https://developer.mozilla.org/en-US/docs/Web/API/EventSource/EventSource).
- WHATWG, [HTML Living Standard §9.2, Server-sent events](https://html.spec.whatwg.org/multipage/server-sent-events.html#server-sent-events).
- MDN, [`SpeechSynthesis.cancel()`](https://developer.mozilla.org/en-US/docs/Web/API/SpeechSynthesis/cancel) and [`SpeechSynthesisUtterance`](https://developer.mozilla.org/en-US/docs/Web/API/SpeechSynthesisUtterance); W3C Web Speech API [Community Group Draft](https://webaudio.github.io/web-speech-api/).
