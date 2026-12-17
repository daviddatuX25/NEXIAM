# OMR profile test-readiness handoff

## Seed and reset

Run from the repository root:

```bash
docker compose -f system/compose.yaml exec -T app php artisan foundation:reset --force
docker compose -f system/compose.yaml exec -T app php artisan db:seed --class="Database\\Seeders\\GradingDemoSeeder" --force
```

`foundation:reset` runs the foundation seed chain, including the compact profile template/key pair. `GradingDemoSeeder` creates the profile capture batch and self-heals an interrupted prior batch.

## Staff login

- Email: `guidance.counselor@nexiam.test`
- Password: `password`
- Capability: `guidance.scoring.omr`

## Expected seeded state

- Template code: `SYN-OMR-PROFILE-150`, one active long-bond page, six 25-question blocks, 150 questions, compact 40×40 bubbles.
- Native identity: applicant number only, compact grid origin `[200,300]`; native birthdate is disabled. The six answer columns start at y=`940`, leaving the EDQ header and identity labels clear while preserving the 80px page margin.
- Booklet code: `SYN-OMR-PROFILE-KEY`, one active matching authored key with deterministic A/B/C/D answers.
- Render-only overlay: `EDQ / HEADER ZONE`, compact exam/batch line, one-line instruction, manual `BIRTHDATE:`/`MMDDYYYY` box, manual `NAME (PRINT):` box, and no footer/calibration copy. `reserve_native_identity: true` places EDQ content after the native identity footprint; the builder preview uses the same geometry.
- Capture batch: one open profile batch with exactly one sheet / one page:
  - `needs_review`: one complete profile sheet bound to applicant number `1234567890`; proposal/provider confidence values remain null until qualification.
  - No `pending_pages` or `failed_terminal` synthetic rows are seeded in the default near-production dataset; capture-state fixtures remain available through `OmrDemoMultiStateBatchSeeder` for targeted workflow tests.

## URLs

- OMR hub: `http://127.0.0.1:18000/setup/omr`
- Template list: `http://127.0.0.1:18000/setup/omr/templates`
- Grading OMR capture: `http://127.0.0.1:18000/grading/sessions/7/omr` (current seeded session; reset/reseed may allocate a different session id)
- Profile preview: open the active `SYN-OMR-PROFILE-150` version from the template list; after a clean reset its version id is currently `1`, so the direct route is `/setup/omr/templates/1/preview`.

## Verification evidence

- Clean `app`/`queue` image rebuild completed before the final run. Full suite: **401 passed, 1 skipped, 22,970 assertions**. Focused renderer regression: **10 passed, 65 assertions**; setup/profile suites: **12 passed, 1 skipped, 243 assertions**.
- Fresh profile preview: `200 application/pdf`, 648,260 bytes; rasterized at 96 DPI and visually checked for a clear EDQ header, native identity labels/bubbles, aligned manual name/birthdate boxes, six answer columns, 150 rows, bottom margin, and no footer/calibration copy.
- Fresh v4/v5 previews: `200 application/pdf`; all four pages remained raster/vision-checked for page margins, label/bubble separation, footer placement, and calibration separation.
- Manual name fallback: `BundleRenderer` keeps `NAME (PRINT):` on every page, preferring the upper-left gap and using a 50mm upper-right box for compact identity bands or full headers; the active blueprint builder preview shows the same upper-right box inside the dashed printable margin.
- Seed verification after `foundation:reset --force` + `GradingDemoSeeder --force`: exactly 1 template, 1 booklet, 1 active pair, 1 open batch, 1 sheet, 1 `needs_review` sheet, and 1 roster-bound examinee sheet.
- Focused readiness suites: **33 passed, 1,610 assertions** across the layout solver, profile readiness, and detection envelope suites. Frontend UUID fallback suite: **3 passed**.
- Browser verification at `/grading/sessions/7/omr`: headless preflight reports `Camera device unavailable` with upload fallback and disabled capture; gallery exposes one focused seeded scan; review opens private evidence with `Unqualified` confidence and truthful `OMRChecker` provenance.
- Upload smoke test with `crypto.randomUUID` removed from the browser runtime: no console/page errors; the new sheet transitioned `processing → needs_review`, and its worker run completed `succeeded` with OMRChecker commit `de3f6982822895491be760325fd43e65e90fa293`. The database was reset afterward to restore the one-sheet focused state.
- The physical acceptance matrix (baseline, blank, double mark, erase, rotation, shadow, fold, wrong paper) remains pending because this environment has no camera/scanner or physical sheets; do not treat synthetic previews or fake-provider evidence as scan acceptance.
- Verification refresh: `foundation:reset --force` followed by `GradingDemoSeeder --force` completed successfully; a read-only database check observed exactly 1 template, 1 active template version, 1 booklet, 1 active booklet version, 1 active pair, 150 authored questions, 1 capture batch, 1 capture sheet, 1 `needs_review` sheet, 1 capture page, and 1 roster-bound sheet.
- Verification refresh: OMR browser checks at `/setup/omr`, `/setup/omr/templates/1/preview`, and `/grading/sessions/7/omr` passed; setup showed `1 template`, `1 booklet`, and `1 active` pair, the preview returned `200 application/pdf`, and capture showed one scan with camera-unavailable upload fallback.
- Verification refresh: opening the focused review showed private evidence, `Unqualified` sheet/identity/item confidence, truthful OMRChecker provenance, the bound `Demo Accepted` examinee, and all six 25-item score areas.
- Verification refresh: worker smoke matrix passed for EXIF-oriented, manual-camera, and native aligned fixtures; all three returned `succeeded` with aligned 2060×3144 output and no provider crash.
- Verification refresh: the focused UUID fallback suite passed (`3 tests`); a browser reload of the OMR route produced no page or console errors. Workspace `svelte-check` and focused ESLint remain red on pre-existing unrelated diagnostics (`app.ts`, legacy Svelte warnings/errors, and TypeScript parser configuration), not on this UUID helper change. A local `npm run build` attempt was terminated by host memory exhaustion (exit 137; bounded retry hit Node heap exhaustion), with no source compilation diagnostic.
- Latest focused regressions: `OmrProfileReadinessTest` **5 passed, 181 assertions**; `OmrDetectionEnvelopeTest` + `OmrSheetMisalignmentTest` **22 passed, 1,417 assertions**; UUID fallback **3 passed**.
- Latest reset/reseed verification: exactly 1 template, 1 active template version, 1 booklet, 1 active booklet version, 1 active pair, 150 authored questions, 1 capture batch, 1 capture sheet, 1 `needs_review` sheet, 1 capture page, and 1 roster-bound sheet; queue health was `healthy`.

## 2026-08-18 real-photo blocker evidence

- Historical queue blocker: `foundation:reset` once raced the queue against the dropped `cache` table and required a queue restart; the latest reset left `queue` running and healthy, but a repeatable no-manual-intervention proof remains open under task 9.1.
- Latest browser run kept the selected review synchronized: the same sheet rendered `PROCESSING` with progress text, then transitioned to `NEEDS REVIEW` without a manual reload; refreshed issues and overlays replaced the processing state.
- The served aligned evidence is now the clean unannotated raster. NEXIAM-owned green/red/amber overlays render from typed geometry, the legend is visible, the item crop contains the row label plus A/B/C/D bubbles, and the handwritten-name crop is explicitly crop-only.
- Declared ground truth for the supplied photo remains: answers `1=C, 2=B, 3=C, 4=D, 5=D`; items `6–150` blank; applicant-number shading `2000600002`; handwritten `NAME (PRINT)` is crop-only evidence.
- The worker smoke replay succeeds and now emits bounded `provider_diagnostics` with raw per-label values, local bubble means, and OMRChecker threshold keys (`global_thr`/page thresholds). The supplied photo still produces false marks/ambiguous items and no qualified identity; this is diagnostic evidence, not acceptance.
- The unsafe field-block gate is active: option-crossing shifts derive required `sheet_misaligned`, suppress answer/score proposals, and pass the focused misalignment suite.
- Current blockers are physical acceptance and real-photo recognition: tasks 7.7, 9.1, and 9.7–9.9/9.11 remain open. Synthetic previews and fake-provider evidence remain transport/UI evidence only; do not qualify automated checking from this one sample.

## 2026-08-19 marker registration, capture preflight, and web-runtime fix evidence

### Founder directive (2026-08-19)

The quadrilateral four-corner markings are STRICTLY REQUIRED — never accept a sheet without all four (`required_marker_count=4`, no three-of-four fallback, fail-closed typed rejection). The fiducial doubles as version-unique template identification: the pattern is derived from template code + immutable version, so photographing the wrong form fails the marker match loudly instead of registering (task 10.2).

### Frozen capture policy (10.1)

- `config/omr/capture-policy.php` freezes `nexiam.omr.capture-policy.v1`: `capture_mode=upload_first`, `target_dimensions=[2060,3144]`, `frame_anchor` (printer margin 50 / marker 142 / quiet 40 / inset 232), fiducial family `nexiam.omr.fiducial.v1`, `sheet_to_marker_width_ratio=14.0`, rescale `[30,140]`/12 steps, thresholds `0.3`/`0.41`, quadrant split `w/2 × h/3` with `required_marker_count=4`, `calibration_status=unqualified`.
- `OmrCapturePolicy` derives per-version policies (solver version, native bundle hash, review-manifest hash, engine/patch identity) and never duplicates field geometry or answer keys.

### Hardened fiducial contract (10.2)

- The original single-radius 5×5 lattice measured NO wrong-form/rotation discrimination at the engine gate (aligned TM_CCOEFF_NORMED cross-seed 0.59–0.91; end-to-end wrong-form/rotated/marker-less sheets all accepted). Replaced by a **multi-radius 2-bit level lattice (0.32/0.55/0.78 × pitch) inside a version-unique 16-segment dashed square ring** — same lattice positions and marker/inset budget (features never smaller than before).
- Measured under the engine's exact erode-subtract preprocessing: self=0.353, wrong-seed max 0.042, 90/180/270° rotation max 0.110 (margin ≥ 0.30); correct-form end-to-end quadrant scores rose from ~0.35 to 0.691 uniform.
- Cross-language contract: PHP `OmrFiducial::matrixHash` == Python `fiducial.matrix_hash` == golden `bf24baecf7c033caa01b040736da77dfb42ba24eda13b741b799d3fbb4dfb669` for `SYN-OMR-PROFILE-150|v2` (pinned in `OmrFiducialTest` and `test_marker_pipeline`).
- Marker-bearing is strictly opt-in via blueprint `markers` (`OmrMarkerlessContractTest`: marker-less solve emits no fiducial/marker/capture-policy vocabulary; `markers.enabled=false` is byte-identical to absent; enabled without seed is refused).

### Solver frame anchoring (10.2) and bundle carriage (10.3)

- `OmrTemplateLayoutSolver::markerLayout` derives the fiducial-center frame (pageDimensions = paper − 2×inset = 1596×2680 for long bond), re-derives identity/flow inside the frame, asserts the `w/2 × h/3` quadrant contract, and swaps `CropPage` for `CropOnMarkers` (with the fiducial asset) on marker pages only.
- `OmrMarkerBundleTest` (5 passed): the fiducial rides the immutable bundle (staged by `SaveAuthoredTemplateDraft`, SHA-256 + manifest hash covered, `OmrPinnedSnapshot` carries the bytes to the worker); a bundle missing the asset fails validation — the engine `exit(31)` path is unreachable.

### Worker marker-only normalization, no Hough fallback (10.4), layout verification (10.5), preflight

- Marker-bearing templates use the marker-only `CropOnMarkers` chain; `detect.py` never runs the Hough `align_camera_page` fallback for marker versions (asserted in `test_marker_pipeline.py`); failures map to typed states (`marker_missing`, `marker_mismatch`, `sheet_partial`, `preprocessing_failed`, `marker_asset_missing`) with corrective copy and orientation hints; no three-of-four fallback.
- `/v1/layout-verification` (verify.py, `OmrCheckerDetection::verifyLayout`, `OmrLayoutVerificationResult`) returns the clean aligned raster, the `draw_template_layout` overlay, per-bubble means, marker matches, and field-block shifts — read-only, HMAC-enveloped, never recognition output.
- `/v1/preflight` (preflight.py, `PreflightOmrCapture`, `OmrCapturePreflight`) answers `mode=marker` validated/rejected (four gates: marker_count, registration, dimensions, shifts) or `mode=scan, outcome=not_applicable` for CropPage batches.

### Test capture panel (10.6) and capture preflight HUD (10.7/10.18)

- `TestCapturePanel.svelte` (builder + template show, marker-bearing versions only): uploads a photo of the printed sheet to the real `POST /setup/omr/templates/{versionId}/test-capture`, shows the normalized raster + engine overlay, gate chips, bounded diagnostics, and the `Unqualified` calibration note; marker-less drafts show a clear explanation, never a fake green state.
- `Capture.svelte` preflight HUD: `Checking` / `Validated` (four gate chips + normalized dimensions) / `Rejected` (typed code + detail + orientation hint + retake/replace) / error states; the preflight gate runs before every file, camera-frame, and page-replace upload; scan `not_applicable` passes straight to the normal upload path; camera permission/device/upload fallback intact; no browser CV, no manual crop/drag; wording is `Ready to check` and recognition stays `Unqualified`.

### Web-runtime fix (root cause + resolution)

- **Root cause:** `php artisan serve` spawns the built-in `php -S` child with a STRIPPED environment (only two variables), so the compose `OMR_WORKER_*` env vars never reached the web runtime → `config('omr.omrchecker.signing_secret')` was empty → `OmrCheckerDetection::secret()` threw `RuntimeException('OMRChecker signing secret is invalid.')` → every direct worker call (test-capture, preflight) returned `worker_configuration_invalid`, while CLI tinker/queue worked.
- **Fix:** the OMR worker transport vars are now baked into `.env` at image build (`docker/php/Dockerfile` ARG + guarded append, mirroring the existing APP_KEY pattern) and documented in `.env.example`; `OmrCheckerDetection` now logs the exact exception (class + message + stack) in the `detect()`/`verifyLayout()`/`preflight()` build catches so future transport failures are visible in `storage/logs/laravel.log`.
- **Live verification (real HTTP through the rebuilt container):**
  - `POST /setup/omr/templates/2/test-capture` → **HTTP 200, `outcome: succeeded`**, `aligned_url` + `overlay_url`, aligned/overlay image metadata (1596×2680), `marker_matches` four quadrant scores 0.652/0.651/0.653/0.651, field-block shifts present.
  - `POST /grading/sessions/8/omr/batches/2/preflight` (marker batch, synthetic photo) → HTTP 200, `mode: marker, outcome: rejected, code: geometry_rejected` with gates `{marker_count: pass, registration: pass, dimensions: fail, shifts: not_run}` and `submit_allowed: false` — typed fail-closed through the real worker.
  - Same endpoint with a marker-less photo → HTTP 200 typed rejected with low quadrant scores (0.31–0.38).
  - Scan batch preflight → HTTP 200, `mode: scan, outcome: not_applicable` (normal upload path stays authoritative).

### Exact test suite outcomes (2026-08-19 final run)

| Suite | Result |
|---|---|
| `OmrFiducialTest` | 9 passed |
| `OmrCapturePolicyTest` | 6 passed |
| `OmrTemplateLayoutSolverMarkerTest` | 5 passed |
| `OmrMarkerlessContractTest` | 6 passed |
| `OmrMarkerBundleTest` | 5 passed |
| `OmrTestCaptureTest` | 5 passed |
| `OmrCapturePreflightTest` | 5 passed |
| `OmrDetectionEnvelopeTest` | 11 passed |
| `OmrProfileReadinessTest` | 5 passed |
| **PHP total (9 suites)** | **58 passed, 1,789 assertions** |
| `test_marker_pipeline.py` | 17 checks pass (matrix hash `bf24baec…`, Hough-free, typed failures, frame-sized alignment) |
| `test_layout_verification.py` | all checks pass (overlay PNGs decode to the frame, bubble means numeric/bounded, marker-less rejected, typed failures) |
| `test_preflight.py` | all checks pass (four quadrant matches, frame dimensions, orientation hint, no recognition output, scan rejected) |
| `test_server_contract.py` | all checks pass (signed envelope, preflight shares envelope, 404/health paths) |

### Physical qualification status (unchanged)

`calibration_status` remains **`unqualified`**. The protected labeled regression (10.10), the physical acceptance matrix (10.11, incl. rotation/fold/glare/wrong-paper), and the operator-loop re-proof on the focused dataset (10.12) still require REAL printed sheets — no synthetic preview or fake-provider evidence qualifies automated checking. The focused default seed intentionally stays on the marker-less profile pair (founder decision 2026-08-17) until the marker-bearing pair passes 10.10/10.11.

## OpenSpec checks

```bash
openspec validate omr-profile-test-readiness --strict
```

Result: `Change 'omr-profile-test-readiness' is valid`.

## 2026-09-02 exact-target digital start and checkpoint regression

- Digital start/resume now resolves the current draft artifact/mapping target and `digital` mode before reusing an active run. A stale active physical run is failed closed with `target_changed_superseded` (its row/evidence remains queryable); a current-target physical run returns the typed `verification_active_run_mode_conflict` instead of being returned as a digital run.
- Start responses and status projections expose `target_current`, `target_stale`, and `digital_verification_current`; the Studio poller binds responses to the expected run ID/mode and drops late wrong-run/wrong-mode payloads before merge.
- Physical checkpoint 2 is labelled **Physical tests**. It requires both current server-owned `pre_shaded` and `hand_shaded` method packs to have crossed into capture; run-level `awaiting_capture` without current method rows cannot complete it. Capture/evidence states require current attempts and selected pages.
- Focused proof: `OmrVerificationRunTest.php --filter="digital start|same idempotency key resumes|stale target fails closed"` — **4 passed, 27 assertions**; `OmrVerificationRunStateTest.php` — **13 passed, 1 skipped, 74 assertions**; `OmrNoGoMatrixTest.php --filter="marker-sensitive"` — **1 passed, 2 assertions**; `omr-verification-run.test.ts` — **52 passed**; `canonical-challenge-recovery.test.ts` — **12 passed** (pre-existing Svelte warnings remain).
- Live Draft13 click (`/setup/omr/templates/canonical/drafts/13`) initially created digital run **19** bound to current artifact `5178f315…` / mapping `3732ed9f…`; historical physical run **18** was retained and closed as stale. Diagnosis found the web and long-lived queue images produced different PDF/raster artifact hashes (`5178f315…` vs `a20a7b53…`) from the same mutable draft. Queue preparation now rehydrates the persisted candidate bundle and validates current geometry against the durable run pin, avoiding cross-image false `stale_target` failures; the variant loader uses the same boundary.
- After rebuilding the frontend asset and restarting the queue worker, Draft13 retry run **20** attempt 4 reached `clean_recovery` then `variant_matrix` at **8/14** with no `stale_target`; the PostgreSQL writer/schema mismatch was corrected so no-go `false_accept` is a valid digital-capture actual. Attempt 5 reached **14/14** and failed closed correctly as `no_go_variant_failed` (`uneven_light`, `missing_marker`, `wrong_marker`), preserving every evidence row. Attempt 6 then reached **14/14** with `status=passed`; the browser showed **1 of 5 complete**, **Digital engine check DONE**, **Physical tests READY** (two untouched method cards), and no challenge/method rows or transient checkpoint completion.


## 2026-09-02 Draft13 challenge GD runtime repair

- The live `app` image was stale relative to `docker/php/Dockerfile`: `php -m` showed no `gd`/`exif` in app while the long-lived queue image had GD. Compose defines separate service image tags from the same Dockerfile, so rebuilding only one service can leave the web runtime on an older PHP extension layer; the bind-mounted source cannot add a compiled extension.
- Ran `docker compose -f system/compose.yaml build --no-cache app queue`, then restarted only `app` and `queue` with `up -d --no-deps`; PostgreSQL, inference, and the database volume were untouched. Both rebuilt containers report PHP 8.4.25, `extension_loaded('gd') === true`, and `function_exists('imagecreatefrompng') === true`. Endroid QR PNG smoke in both containers produced 325-byte PNG output beginning with the PNG signature.
- Added `OmrRenderException` with a static safe detail and preserved previous Throwable, QR writer catches, an injected `OmrPhysicalChallengeRendererPort`, persisted-target loading for challenge creation (including integrity-checked print PDF), and bounded operation finalization. Known renderer failures return HTTP 503 with `omr_renderer_unavailable`; domain conflicts retain their existing 422 responses; unknown non-runtime failures are finalized then rethrown.
- Focused proof: `OmrQrCodeRendererTest` **1 passed, 4 assertions**; `OmrPhysicalChallengeFlowTest` **39 passed, 588 assertions**; `OmrPhysicalQualificationTest` **16 passed, 87 assertions**. Added regressions cover generic renderer failure (failed operation, no run/challenge/assets/creation audit, new-key retry) and runtime materialization byte drift (challenge uses the persisted digital target).
- Finalized only the two diagnosed processing operations, preserving rows and recording bounded failure: `01a06236-e2a3-71e2-ad45-3e28f564d8cf` and `01a06237-2188-738c-8cbe-e92de1e13359` → `failed`, attempts `1`, `omr_renderer_unavailable: The OMR renderer is temporarily unavailable.`; no operation rows were deleted.
- Live browser at `/setup/omr/templates/canonical/drafts/13` as `guidance.counselor@nexiam.test`: first pre-shaded request succeeded with run `21`, challenge `13`, code `CHAL-71B9B313F6`, sheet/guide assets `297`/`298`; second hand-shaded request reused run `21`, challenge `14`, code `CHAL-28B412A747`, sheet/guide assets `301`/`302`. Both returned HTTP `202`, `awaiting_print`, PDF MIME, and independent `challenge_ready` method rows; each print/guide URL opened successfully in the browser. Read-only database verification observed two method pages, two challenges, four PDF assets, two challenge page assets, and two `omr.challenge.created` audit rows. No captures were submitted.

## 2026-09-02 Draft13 method-bound print/capture repair

- Hand-shaded challenge `14` was acknowledged through the live HTTP route with **202**, operation `01a062cd-8ca6-7052-b8c2-933651cd209a`; run `21` remained `awaiting_capture` and the hand method/page became `awaiting_capture` with challenge status `printed`. Pre-shaded challenge `13` remained independently printable/capturable.
- Existing pre-shaded page asset `296` was fetched over authenticated HTTP (**200**, `image/png`, `1,671,276` bytes) and uploaded to run `21` challenge `13`; capture POST returned **201**, capture `132`, operation `01a062ce-4033-72ba-bfda-7b620cf5eb99`, initially `analyzing_capture`.
- The first queue attempt exhausted the old PHP `128M` limit at `OmrQuarterTurnNormalizer.php:87`; `uploads.ini` now sets a checked-in `memory_limit = 512M`, the app/queue/OMR worker images were rebuilt/restarted, and all three containers report `512M`. The failed queue UUID was retried through the normal `queue:retry` command.
- Terminal proof: capture `132` is `passed`/`pass` with input asset `304`, aligned asset `305`, overlay asset `306`, and `164` durable item-evidence rows. Run `21` remains `awaiting_capture`; both method rows and both page rows are `awaiting_capture`; challenge `13` returned to `awaiting_capture` after its pass because it was not auto-selected, while challenge `14` remains `printed`. Capture operation `01a062ce-4033-72ba-bfda-7b620cf5eb99` is `succeeded` with a finish timestamp; hand print operation is also `succeeded`.
- Audit evidence includes `omr.challenge.printed` for challenge `14` with method/target/plan/vector bindings and `omr.challenge.capture_passed` for pre-shaded capture `132` with `vector_match=true`. No hand capture was fabricated; physical acceptance remains pending.
- Read-only consistency recheck: asset bytes match stored SHA-256 and byte counts (`304` input `47c68384…`, 1,671,276; `305` aligned `ebe91511…`, 1,477,043; `306` overlay `036e5805…`, 1,277,954); all `164` item rows are `match` across six 25-item areas plus identity/calibration evidence. No `jobs` or `failed_jobs` row references capture `132` or its operation; the one remaining failed queue row is unrelated run `20`. Compose `app`, `queue`, and `omr-verification-worker` are healthy. The latest application log retains only the historical 128M fatal/max-attempt marker before retry; the durable operation now finalized successfully, with no newer capture failure surfaced.

## 2026-09-03 Guarded document rectifier prototype hardening & exact full-gate Samsung qualification (Tasks 11.1–11.3)

- **Hardened Deep Module (`system/docker/inference/document_rectifier.py`)**:
  - Non-bypassable safety ceilings: `MAX_CANDIDATES_CEILING = 3`, `MAX_DOWNSAMPLE_DIM_CEILING = 1024`, `MAX_TARGET_PIXELS = 25_000_000`, `MIN_DIMENSION = 300`, `MAX_DIMENSION = 8000`.
  - Strict input ndarray rank/channel validation (rejects rank 0, 1, 4 and unsupported channel counts as `invalid_input`).
  - Target aspect ratio derived strictly from `target_width / target_height` (rejects non-finite, negative, or mismatched overrides).
  - Total-order contour sorting: `(-area, -perimeter, p0_x, p0_y)`.
  - Robust cyclic `[Top-Left, Top-Right, Bottom-Right, Bottom-Left]` point ordering via coordinate sum `(x + y)` and difference `(x - y)` extrema.
  - Proper `[0.0..1.0]` coordinate normalization by `(W - 1)` and `(H - 1)`.
  - Set-based `contributing_maps` consensus tracking in deduplication; atomic full-record replacement on higher edge scores.
  - Monotonic wall-clock deadline containment checked at every stage and before each warp; fails closed with `status="timeout"`.
  - Top-level exception containment returning typed `status="rectifier_exception"`.
  - Safe `bounded_decode_image` helper enforcing max payload bytes (25MB) and decoded pixel limits (60MP) with single EXIF orientation handling (`IMREAD_IGNORE_ORIENTATION` + `apply_exif_orientation`).
  - Packaged in `system/docker/inference/Dockerfile` (`COPY --chown=10001:10001 ... document_rectifier.py`), keeping production `detect.py`/`verify.py`/`preflight.py` unwired.
- **Unit Test Proof (`system/docker/inference/test_document_rectifier.py`)**: Passed all **40 checks** (ordering permutations, boundary/interior normalization, target integer/dimension/pixel validation, limits clamping, malformed ndarray validation, monotonic timeout containment, bounded decode limits, hard rejection gates, homography stability/hash determinism, input immutability, unenhanced pixel preservation, grayscale/BGR support, candidate capping, and execution bounds).
- **Guarded Adversarial Corpus Harness (`system/docker/inference/test_rectifier_corpus.py`)**:
  - Implements `evaluate_guarded_recovery` orchestration: raw-first bypass -> conditional trigger on raw failure -> multi-candidate layout verification -> full gate evaluation -> unique candidate promotion / ambiguity containment.
  - **Case 1 (Raw flat pass)**: succeeds directly on raw image (`quarter_1..4: [0.833, 0.838, 0.832, 0.837]`), rectification bypassed (`attempted=False, applied=False`).
  - **Case 2 (Severe perspective skew 15%/12%)**: raw CropOnMarkers fails, rectifier detects quad, rectified warp recovers 4-marker valid layout (`quarter_1..4: [0.828, 0.824, 0.837, 0.839]`), unique candidate promoted.
  - **Case 3 (Rotated sheet 90°)**: quad detected on rotated sheet.
  - **Case 4 (Uneven lighting / shadow gradient)**: recovered via guarded pipeline.
  - **Case 5 (Glare / specular highlight)**: recovered via guarded pipeline.
  - **Case 6 (White-on-white low contrast background)**: quad detected on paper boundary, rectified candidate layout verified (`quarter_1..4: [0.781, 0.781, 0.784, 0.783]`).
  - **Case 7 (Dark clipboard background)**: sheet quad detected and verified (`quarter_1..4: [0.815, 0.814, 0.811, 0.810]`).
  - **Case 8 (Partial crop / cut off page)**: fails closed (`outcome: failed`).
  - **Case 9 (Missing markers `skip_markers=True`)**: quad detected on paper, CropOnMarkers rejects missing fiducials (`sheet_partial`), fails closed (`valid_candidates=0`).
  - **Case 10 (Wrong/mismatched markers)**: non-matching fiducials rejected fail-closed (`error_code: marker_mismatch`, `valid_candidates=0`).
  - **Case 11 (Internal strong rectangle)**: outer document quad prioritized over internal box (area ratio >= 0.60), verified valid layout.
  - **Case 12 (Ambiguity containment)**: multi-sheet canvas detected multiple candidate quads, fails closed with `error_code: ambiguous_rectification`.
  - **Case 13 (Timeout containment)**: tight deadline returns `error_code: rectifier_timeout`, zero false proposals promoted.
- **Private Samsung Phone Scan (Asset 308) Replay Forensics**:
  - Input: Stored 4000×3000 photo (`sha256: 2f46d613bcb6dac8aa6760151f2b42518fe33bc2b9c9f307c48fa9c52a04a026`, 3,641,098 bytes, single EXIF orientation transform via `bounded_decode_image`). No user image or handwritten PII was copied or committed.
  - Target: derived strictly from immutable template `pageDimensions` (`[2196, 3201]`, fiducial-center frame), not a hardcoded raster.
  - Raw `CropOnMarkers` baseline: FAILS (`outcome != succeeded` due to perspective distortion / background).
  - Rectifier proposal: `status=success`, candidate 0 normalized quad: `[[0.102899, 0.047864], [0.939115, 0.078145], [0.958653, 0.963131], [0.062521, 0.979737]]`, homography hash `sha256:5edba41a77e55bdc920df4912edeb06c0f25641a9f07af3f26a3449afb24342e`.
  - Candidate warp shape: exact target dimensions `(3201, 2196, 3)`.
  - Promoted layout verification: `outcome: succeeded`.
  - Rectified marker matches: `quarter_1: 0.860`, `quarter_2: 0.865`, `quarter_3: 0.830`, `quarter_4: 0.852` (all four well above the 0.30 floor).
  - Field block shifts: `x=0, y=0` across all 7 field blocks (`Examinee_ID_3`, `Part_1`..`Part_6`). All shifts are safe under `OmrDetectionResultValidator` (0 px < half-pitch 35.5 px / 34 px).
  - Exactly one candidate passed full gate validation; promoted with `rectification: {attempted: True, applied: True, candidate_index: 0}`.
- **Raw Pass Capture 132 (Asset 304) Replay**:
  - Input: Stored pre-shaded raster (`sha256: 47c68384e4a7c330672112bca71a0ebd550286a0ba0c6902bb59daf9c0e1c350`, 1,671,276 bytes).
  - Raw `CropOnMarkers`: `outcome: succeeded` directly (`quarter_1..4: [0.883, 0.882, 0.884, 0.883]`).
  - Bypasses rectification in guarded flow with `rectification: {attempted: False, applied: False}` and **zero regression**.
- **Deterministic Repeatability**: Verified across multiple runs with 100% deterministic status, quad coordinates, homography hash, composite score, and pixel-identical warped raster byte hashes.
- **Provenance & Licensing**: Pinned upstream OpenScan (`e18b8492...`, BSD-3-Clause), Flutter Plugin (`e64259b3...`, Apache-2.0), and AndroidScannerDemo (`f3c530bb...`, MIT) in `SOURCE.lock` and `design.md`. Documented clean-room independent Python implementation with zero copied or vendored foreign source code.
- **Acceptance Gate Verdict**: **`PASSED`** for prototype qualification (Tasks 11.1–11.3).

## 2026-09-03 Production Wiring & Stage 2/Stage 3 Integration (Tasks 11.4–11.8)

- **Production Wiring (`detect.py`, `verify.py`, `preflight.py`)**:
  - `detect.py`: wired guarded document recovery via `document_rectifier.py` when raw `CropOnMarkers` fails on marker-bearing templates. Runs raw first; evaluates all candidate proposals through fresh candidate template/image_ops; validates all four quadrant markers >= 0.30; promotes unique valid candidate with structured `rectification` metadata in both top-level response and `provider_diagnostics`; fails closed on multiple candidate ambiguity (`ambiguous_rectification`); preserves truthful raw failure on 0 valid candidates.
  - `verify.py`: layout-verification child now integrates the guarded recovery layer; on raw registration failure, evaluates candidates and returns the clean aligned raster, `draw_template_layout` overlay, per-bubble means, item evidence, and `rectification` provenance for the unique valid candidate.
  - `preflight.py`: registration preflight child integrates guarded recovery; returns `outcome="validated"` with `rectification` telemetry when a unique candidate recovers marker geometry.
- **PHP Response Parsers & Telemetry DTOs**:
  - `OmrLayoutVerificationResult`: carries `public ?array $rectification = null`.
  - `OmrDetectionSuccess`: carries `public ?array $rectification = null`.
  - `OmrCapturePreflightResult`: carries `public ?array $rectification = null`.
  - `OmrCheckerDetection`: parses `rectification` telemetry across `/v1/detections`, `/v1/layout-verification`, and `/v1/preflight`.
  - `OmrPreparedCaptureEvidence`: includes `rectification` in `layoutProjection()` and `projection()`.
  - `OmrPhysicalAssuranceCoordinator`: records rectification telemetry in capture `summary` and `layout_result`.
  - `TestCaptureOmrTemplate` & `OmrConfigurationController`: exposes `rectification` in test capture responses.
  - `TestCapturePanel.svelte` & `omrDiagnosticEvidence.ts`: projects `rectification` badge/chips in UI without client-side WASM or manual crop dragging.
- **Post-review isolated verification (Tasks 11.4–11.7)**:
  - `system/docker/inference/tests/test_rectifier.py`: **11 passed**.
  - `system/docker/inference/tests/test_rectification_recovery.py`: **15 passed** (raw precedence, guarded promotion, ambiguity, timeout/exception fallback, non-trigger bypass, endpoint parity, bubble-axis behavior, EXIF parity, preflight provenance).
  - `system/docker/inference/test_document_rectifier.py`: **52 checks passed**.
  - `system/docker/inference/test_layout_verification.py`: **18 checks passed**.
  - `system/docker/inference/test_preflight.py`: **15 checks passed**.
  - `system/docker/inference/test_server_contract.py`: **23 checks passed**.
  - `system/docker/inference/test_source_rectification.py`: **2 passed** under the production-image `unittest` runner.
  - `system/docker/inference/test_rectifier_corpus.py`: **13 synthetic adversarial cases passed** with deterministic repeatability; private Assets 304/308 reported `SKIPPED_ASSETS_ABSENT` in the isolated inference container.
  - `OmrCaptureAnalysisPipelineContractTest.php`: **6 passed / 31 assertions**.
  - `OmrRectificationShadowTest.php`: **3 passed / 18 assertions**.
  - `OmrReviewDiagnosticsTest.php`: **4 passed / 19 assertions**.
  - `OmrBinaryEvidenceSerializationTest.php`: **2 passed / 58 assertions**.
  - `OmrDetectionEnvelopeTest.php`: **11 passed / 1057 assertions**.
  - `OmrSheetMisalignmentTest.php`: **11 passed / 58 assertions** as an isolated file after removing cross-test helper dependencies.
- **Frontend Diagnostic Suite**:
  - `omr-diagnostic-evidence.test.ts`, `omr-physical-assurance.test.ts`, `omr-components.test.ts`: **44 passed**.
- **Live Reprocess of Draft 13 Samsung Physical Scan (Asset 308, Task 11.8 Layout Recovery Only)**:
  - Physical capture: 4000×3000 photo (`sha256: 2f46d613bcb6dac8aa6760151f2b42518fe33bc2b9c9f307c48fa9c52a04a026`).
  - Read-only reprocess through the inference layout-verification path; Draft 13 database state remained unmodified:
    - Outcome: `succeeded` (layout verification only)
    - Accepted orientation: 0
    - Layout outcome: `succeeded`
    - Rectified marker matches: `quarter_1: 0.860`, `quarter_2: 0.865`, `quarter_3: 0.830`, `quarter_4: 0.853` (all > 0.80)
    - Rectification telemetry: `{"applied": true, "attempted": true, "candidate_count": 1, "detector_version": "nexiam.rectifier.v1", "homography_hash": "sha256:5edba41a77e55bdc920df4912edeb06c0f25641a9f07af3f26a3449afb24342e", "quad_normalized": [[0.102899, 0.047864], [0.939115, 0.078145], [0.958653, 0.963131], [0.062521, 0.979737]], "quad_area_ratio": 0.7865}`.
  - **Qualification Status**: Layout recovery **`PROVEN`**; full 150-answer vector recognition, identity, and calibration qualification remain **`UNQUALIFIED / PENDING`** physical sheet acceptance (Task 11.8 unchecked).
  - Current isolated-container replay status: `SKIPPED_ASSETS_ABSENT`; this does not replace the recorded prior read-only physical layout evidence and does not qualify answers or identity.
- **Acceptance Gate Verdict**: **`STAGE 2/3 IMPLEMENTATION COMPLETE`**; physical matrix acceptance remains **`PENDING`** (Task 11.8).
