# OMR Physical Qualification UX & Review Remediation Handoff

## Implementation Status

All 20 review findings and OpenSpec 36.38 implementation/UI-hardening deliverables are complete. The unavailable 48-positive/12-adversarial physical-device corpus in task 11.13 and production qualification remain open.

### 1. Aggregate Lifecycle Authority & Sibling Method Decoupling
- `OmrPhysicalAssuranceCoordinator` owns the single aggregate status derivation across both `pre_shaded` and `hand_shaded` methods and all required pages.
- Actionable sibling methods (unprinted or awaiting capture) take precedence over parent `needs_review`; unstarted/unprinted methods keep the run in `awaiting_print` so both test packs can be prepared without creating duplicate runs or abandoning shared evidence.
- Child capture failures remain local to their attempt and method (`STATE_FAILED`), keeping the parent run in `awaiting_capture` so sibling methods continue unblocked.
- Parent error fields (`error_code`, `safe_error`, `finished_at`) are reserved strictly for true run-wide terminal conditions (`stale_target`, `worker_timeout`, `target_changed_superseded`).

### 2. Multi-Page & Single-Image Preflight Bounds
- `OmrCapturePreflight` accepts single-image uploads/camera captures (PNG, JPEG, WebP) for multi-page templates when `1 <= input->pageNo <= input->expectedPageCount`, eliminating artificial single-page container rejections.
- `SubmitOmrPhysicalCapture::preflight` computes `expectedPageCount` from the target template/method's required page count, rather than the aggregate run `progress_total`.

### 3. Idempotent Child Retake & Stale Guards
- Route registered at `POST /setup/omr/templates/verification-runs/{run}/methods/{method}/pages/{page}/retake` with `RetakeOmrPhysicalPageRequest`, `RetakeOmrPhysicalPage` action, and controller delegation.
- Supports consecutive retakes across multi-page templates by permitting method states `[STATE_FAILED, STATE_NEEDS_REVIEW, STATE_PASSED, STATE_AWAITING_CAPTURE]` as long as the targeted page itself is `[STATE_FAILED, STATE_NEEDS_REVIEW, STATE_PASSED]`.
- Enforces optimistic `page_version` checks, command idempotency, and audit logging (`omr.challenge.page_retake_started`).

### 4. Route-Bound Evidence Acceptance & Audit
- Route `POST /setup/omr/templates/verification-runs/{run}/captures/{capture}/select` binds capture identity solely through the route URL; request body `capture_id` is optional.
- Initial selection operates without mandatory prose, defaulting the structured reason to `staff_confirmed_exact_pass`.
- Replacing an existing selected pass enforces a written reason and supersedes the old attempt atomically.

### 5. Truthful Worker Telemetry & Race Protection
- `OmrVerificationRunService::syncPhysicalWorkerPhase` updates telemetry (`phase_code`, `stage`, `last_heartbeat_at`) only while the referenced attempt is `ATTEMPT_ACTIVE` and the run is non-terminal, preventing late worker callbacks from resurrecting terminal runs.
- `OmrTemplateVerificationStatus` projects `mapped_positions_count`, `attempt_no` as `attempt`, and `superseded_by_attempt_id` / `superseded_at` in evidence and attempts arrays.

### 6. Selective Historical Failure Reconciliation
- Console command `php artisan omr:reconcile-physical-runs` re-derives eligible historical physical runs failed by ordinary child errors.
- Validates current target/plan bindings before recovery, ensuring drifted geometry/artifacts remain terminally failed.

### 7. Frontend & Playwright Browser Verification
- `OmrPhysicalTestMethodCard.svelte` provides distinct visual context (`Machine baseline` vs `Human marks`) with default `HB / #2 pencil` selection, toggleable `Dark black ballpoint pen`, and advisory preparation state.
- `StudioExportVerifyPanel.svelte` projects distinct `Rehearsal only` candidate disclaimers, `Rehearsal complete` candidate outcomes, and `Ready to qualify` compiled outcomes.
- Playwright spec `tests/browser/omr-physical-qualification-ux.spec.ts` passes deterministically across desktop and mobile viewports with `--retries=0`.

### 8. Continuation and Artifact-Authority Hardening (2026-09-04)
- Action-returned physical-run status URLs are adopted before generation/URL guards, so a new run cannot be rejected against the prior digital run identity. Status hydration aborts after five seconds and releases the restoring state on current-request failure.
- Method actions stay disabled during hydration. Print acknowledgement requires a positive persisted challenge ID, sends only valid 64-hex optional hashes, and refreshes authoritative status instead of posting an incomplete binding.
- `Printed and ready` on the method card is the only server transition. Opening the print PDF, opening the shading guide, and finishing the guide modal are browser-local/advisory actions.
- Recognition Mapping renders the persisted canonical raster or an explicit unavailable state; it does not substitute editable HTML, source raster, or synthetic marker geometry at Stage 3.
- Draft 13 browser proof: hydration completed with both method cards and both acknowledgement controls enabled; PDF/guide actions emitted zero print POSTs; an intercepted acknowledgement carried challenge `41` plus valid target/plan/vector hashes and did not reach Laravel; Stage 3 rendered asset `798` at `2480×3508` with no composed-image or HTML fallback; zero current-session console errors.
- Focused frontend proof: 6 passed / 38 skipped across the run-identity, binding, guide, and canonical-raster regressions. `npm run build` completed successfully after formatting.

## Verified Evidence Summary

1. **Backend Pest Test Suites:**
   - `tests/Feature/Assessment/OmrPhysicalMethodIndependenceTest.php` (10 passed / 50 assertions)
   - `tests/Feature/Assessment/OmrCaptureAnalysisPipelineContractTest.php` (6 passed / 33 assertions)
   - `tests/Feature/Setup/OmrPhysicalQualificationTest.php` (16 passed / 87 assertions)
   - `tests/Feature/Setup/OmrPhysicalChallengeFlowTest.php` (43 passed / 615 assertions)
   - `tests/Feature/Setup/OmrPhysicalAttemptSelectionTest.php` (2 passed / 12 assertions)
   - **Total:** 77 passed / 797 assertions (100% green).

2. **Frontend Production Build:**
   - `npm run build` completed cleanly via Vite / Svelte compiler.

3. **Playwright Browser Suite:**
   - `npm run test:browser -- tests/browser/omr-physical-qualification-ux.spec.ts --retries=0` passed (5.5s, 0 retries).

4. **Code Formatter:**
   - `vendor/bin/pint --dirty --format agent` passed cleanly.

## Demo Credentials and URLs

- Staff Login: `guidance.counselor@nexiam.test` / `password`
- Canonical Templates Index: `http://localhost:18000/setup/omr/templates/canonical`
- Rehearsal Candidate Draft: `http://localhost:18000/setup/omr/templates/canonical/drafts/25`
- Idempotent Seed Command: `docker compose exec -T app php artisan db:seed --class=OmrCanonicalDemoSeeder --no-interaction`

## 9. Terminal Worker Timeout Recovery (2026-09-04)

- Initial mitigation projected terminal parent failure over stale child `analyzing` state so run 49 no longer spun forever.
- That mitigation was transitional and is superseded by Section 10: persisted parent and child transitions are now made coherent at the backend boundary, and the frontend no longer rewrites child state.
- Non-terminal `analyzing_capture` responses still render the live loader and confirmed phase label.
- `notifyRunFailure` sends a deduplicated terminal-run error through the shared toast store.

## 10. Capture State Authority Repair (2026-09-04)

- Root cause: timeout finalization changed only run `49` to `failed`; capture `381` was terminal, but its pre-shaded method/page/challenge remained `analyzing`. A later parent retry advanced to attempt 2 while the frontend rewrote that contradictory child projection to `awaiting_capture`, so the uploader appeared enabled and the server correctly rejected it with `verification_capture_active`.
- Timeout cleanup now closes the active capture, method page, method, challenge, and parent run atomically. Retry derives each method's resume boundary from retained captures, selected pages, and challenge print state; status refresh also repairs the historical prior-attempt orphan shape.
- Stage ownership now follows persisted child state: `not_started` and `challenge_ready` cards live only under Physical tests; capture, analysis, review, failure, and selected-evidence cards live only under Capture printed challenge. Parent status no longer fabricates child method/page state.
- The uploader accepts JPG, PNG, WebP, and the already-supported PDF capture type.
- Focused backend proof: `OmrPhysicalMethodIndependenceTest`, `OmrVerificationRunStateTest`, `OmrPhysicalChallengeFlowTest`, and `OmrVerificationRunTest` passed with 86 tests, 2 skipped, and 919 assertions.
- Focused frontend proof: `tests/frontend/omr-physical-assurance.test.ts` plus `tests/frontend/canonical-challenge-recovery.test.ts` passed, 19 tests total. Production Vite build passed.
- Browser proof on Draft 13/run 49 submitted a new PNG without `verification_capture_active`; the worker failure then closed the child and parent states instead of leaving an analyzing orphan. `Resume capture` advanced the retained run to attempt 3. Final persisted state is `awaiting_capture` for the parent and both method/page/challenge lifecycles, with two enabled uploaders and no capture-active error.

## 11. Real-Photo Fiducial Recovery (2026-09-04)

- Root cause for hand-shaded capture `387`: the contour rectifier joined the white sheet to a floor/grout contour, selected a quadrilateral whose bottom-left corner was the image edge, and clipped two printed bullseyes. The photographed sheet itself contains all four markers.
- The worker now adds a bounded Hough-circle proposal for the four large corner bullseyes, reconstructs the paper quadrilateral from the target's pinned marker insets, and still requires the unchanged OMRChecker four-marker threshold plus exactly one valid candidate. No threshold was weakened.
- `OmrDiagnosticRequestBuilder` carries target marker insets in signed native-bundle metadata. `OmrQuarterTurnNormalizer` applies JPEG EXIF orientation once before creating 0/90/180/270 candidates; this removes the duplicate-upright ambiguity produced by phone-camera EXIF.
- Regression fixture: `docker/inference/tests/fixtures/hand-shaded-perspective-redacted.jpg`. Identity fields and QR content are blurred; page edges, perspective, floor background, fiducials, and hand-shaded bubbles remain representative.
- Current retained-image replay through `OmrCaptureAnalysisPipeline` succeeds at accepted orientation `0`; rectification is `unique_four_marker_pass`, marker matches are `0.882/0.876/0.883/0.854`, every registration/dimension/shift gate passes, and all 18 instructed hand marks recover exactly with `vector_match=true` and zero ambiguous or missing expected marks. The PII-redacted fixture protects geometry/layout recovery only because its identity and QR content are intentionally blurred.
- Dated recovery proof at this cut: Python rectifier/recovery/corpus suites passed `27` tests; the then-current PHP normalizer suite passed `10` tests / `57` assertions, the marker-metadata contract passed `1` test / `8` assertions, and the EXIF/pipeline filter passed `2` tests / `12` assertions.
- Operator guidance: keep the complete paper visible and reasonably flat. A contrasting background helps. The photographed green tiled floor is covered by one retained/redacted regression, not production acceptance; no black-and-white filter or manual crop is required.

## 12. Scanner Preprocessing Decision (2026-09-04)

- Decision: keep the NEXIAM/OpenCV geometry and OMRChecker recognition pipeline. Do not import OpenScan or enable its presentation filters.
- OpenScan delegates scanning to an Android-only plugin. Its native crop uses median blur, per-channel Canny/threshold contours, largest convex quadrilateral selection, and a whole-image fallback. Its Magic Color filter is fixed linear contrast (`alpha=1.9`, `beta=-80`); B&W is global Otsu. The app is BSD-3-Clause, while the processing plugin is Apache-2.0.
- Controlled replay on the PII-redacted retained capture: baseline, grayscale, and Magic Color all passed registration with essentially identical marker matches; grayscale did not improve the first hand mark; Magic Color changed that first expected mark from `ambiguous` to `blank`; global Otsu failed marker registration. These filters are not safe defaults.
- Production architecture remains immutable original → one-time EXIF normalization → signed-QR-guided orientation when available → raw marker attempt → guarded contour/fiducial recovery → authoritative marker crop → clean aligned evidence → derived recognition-only illumination normalization → one profile-pinned recognition strategy.

## 13. Orientation Fast Path, Corpus Benchmarking, and Live Analysis Checklist (2026-09-05)

- **Authenticated QR Orientation:** Python inference worker extends `/extract-qr` to return ordered corners `[top_left, top_right, bottom_right, bottom_left]`, top-edge angle, residual angle, and correction turn `0 | 90 | 180 | 270`. `OmrPhysicalQrOrientation` validates payload signature, purpose, challenge code, and page number before promoting the geometry to a trusted orientation hint.
- **Fast Path Execution:** after one-time EXIF normalization, QR inspection reads the canonical orientation-`0` candidate and may only reorder the already-generated `[0, 90, 180, 270]` candidates. If the trusted turn passes the full marker/layout gate, remaining remote layout calls are skipped; otherwise the bounded fallback remains available and a marker-valid contradictory turn fails closed with `orientation_mismatch`.
- **Corpus Benchmark Runner & Comparator:**
  - `OmrPhysicalCorpusManifest` (`nexiam.omr.qualification-corpus.v1`) requires the exact 48-positive Cartesian matrix and exactly one of each 12 adversarial condition, with sha256 bytes, ground-truth vectors, identity labels, and safe exact/review/reject outcomes. Development manifests remain regression-only and cannot produce a passing production gate.
  - `omr:qualification-corpus` evaluates every case through the same `OmrCaptureAnalysisPort` used by live capture. Strategy identity binds configuration plus the PHP/Python implementation-source hashes. A production invocation requires a compiled full-qualification target and an externally supplied baseline hash; `OmrPhysicalCorpusBenchmark` recomputes report integrity, binds corpus/case/input/target identities, and blocks any regression.
  - No production corpus manifest or report exists yet. These are implemented capabilities, not qualification evidence.
- **Live Analysis UI Checklist:** `OmrPhysicalTestMethodCard.svelte` renders a vertical numbered 6-step checklist (`Receive capture` → `Validate image` → `Resolve orientation` → `Verify sheet layout` → `Read response marks` → `Save evidence`) from method-scoped `phase_detail.phase_code`. Terminal failures retain `failed_phase_code`, mark the actual failed seam, and leave later steps pending without propagating a sibling's parent/run state.
- **Current verification:** focused command results are recorded after the final source pass below; older totals elsewhere in this handoff are dated snapshots with different scopes.
- Qualification remains blocked. Clearance requires one production-mode manifest containing the actual 48-positive/12-adversarial real captures, a compiled full-qualification target with complete method/page and physical metadata, every declared exact/review/reject outcome passing, and a hash-valid pinned production baseline with zero regressions. No production corpus manifest, baseline, or report currently exists; expected answers may never select a per-sheet recognition path.

## 14. Shared Evidence Viewer Corrective Closeout (2026-09-05)

- Draft 13/run 49 diagnosis found that the hand-shaded quick rehearsal persisted 18 instructed answer marks plus neutral rows outside the expected vector. Those expected-null rows were incorrectly included in mismatch totals and displayed as ambiguous problems. `OmrEvidenceQuery` and the shared frontend normalization now treat only exercised rows as matchable; neutral rows read **Not tested** / **Not part of this rehearsal**.
- Equal persisted scalar values such as **Expected A / Detected A** now normalize as exact. The grading scanner adapter also projects `correct_option_code` and derives state from expected versus detected values, preserving the shared viewer contract for the main scanner.
- Missing per-item crop assets now fall back to the private aligned image plus immutable `crop_rect`. The evidence modal portals to `document.body`, fills the dynamic viewport, and exposes sticky Previous/numbered/Next server pagination with complete tab semantics.
- Focused proof: Pest **6 / 94 assertions**; Vitest **17/17**, **10/10**, and **52/52** across evidence, physical assurance, and run-summary suites; Pint and the Vite production build passed. Authenticated Chromium verified both Draft 13 method modals, full-viewport geometry, pages 1–7, aligned row crops, zero false mismatches, and neutral hand-shaded untested rows.
- Run 49's current two-method `passed` state came from an earlier automated retained-photo replay selecting hand-shaded attempt 5/capture 389, not from a new operator upload. History remains immutable and no qualification was derived. Use **Retake** to append the operator's intended manual capture; production qualification remains blocked on the genuine compiled physical matrix and measurements.

## 15. Evidence Asset and First-Accept Repair (2026-09-06)

- Physical analysis already retained authoritative aligned/overlay dimensions, but `SubmitOmrPhysicalCapture` discarded them when creating immutable assets. New evidence assets retain width/height, role-scoped content paths prevent input/aligned/overlay collisions for identical bytes, and migration `2026_09_06_134147_backfill_omr_evidence_asset_dimensions` repairs retained assets.
- First `Accept result` previously emitted the contractually valid blank note but was silently rejected by the parent frontend guard. First acceptance now reaches the existing route-bound, page-versioned, idempotent coordinator; replacement still requires a written reason.
- Successful selection responses now include the canonical status URL. The frontend immediately hydrates the authoritative projection instead of waiting for a later poll.
- Focused proof: physical asset persistence **1 test / 26 assertions**, route-bound selection **1 test / 4 assertions**, and first-accept frontend behavior **1 test passed / 16 skipped**. Pint and the production Vite build passed.
- Migration runtime proof repaired retained run 9/capture 76 aligned asset 210 to `2292×3320`. Authenticated Chromium then showed 25 ready crop recipes, lazy-loaded SVG bubble overlays with machine fill and expected ring, zero `missing-asset-dimensions`, and zero console/page/application errors.
- Browser acceptance posted blank-reason first selection for capture 76, received `200` with page version 7 and status URL, immediately hydrated run 9, and rendered `Passed`, `Page 1: selected pass`, and `Attempt 2 is the selected passing evidence.`

## 16. Hand-shaded In-app Marking Guide (2026-09-06)

- Root cause: hand-shaded challenge sheets are intentionally blank, but the modal's second screen reused that blank `challenge_sheet_page` raster and labeled it as the pattern to copy. The exact challenge-specific marks already existed in persisted `guide_json.sections`; method-owned status projections omitted part of the guide/view contract.
- Each method challenge now projects its own method, print MIME/readiness, guide PDF URL, structured guide, and private sheet pages. The Hand-shaded modal reads the authoritative structured guide and groups the exact question-to-option instructions by page and aptitude area, including calibration digits.
- The modal no longer presents a blank sheet image as a shaded reference. The in-app mark list is primary; **Open guide PDF (optional)** and **Print blank sheet (optional)** are separate secondary actions.
- Focused proof: method status projection **1 test / 49 assertions**; guide interaction **2 passed / 23 skipped**; Impeccable detector **0 findings**; production Vite build passed. Existing unrelated stale assertions remain in the broader legacy guide-modal test file and are not part of this behavior cut.
- Authenticated browser proof on Draft 1/run 9/challenge 7 rendered all 18 exact marks across six areas plus seven calibration digits in the modal, with zero guide-screen images, distinct optional guide/blank-sheet controls, working Escape/Close/Done behavior, unchanged `awaiting_print` state, and zero console/page errors.

## 17. Evidence Projection Cache Invalidation (2026-09-06)

- Asset metadata is part of the evidence representation but was absent from both the internal evidence cache key and HTTP ETag. Retained dimension repairs could therefore remain stale for five minutes or return `304` against obsolete crop availability.
- Evidence caching now binds the projected asset identities, hashes, and metadata; the HTTP ETag hashes the complete evidence page. Metadata repairs invalidate both layers without changing the immutable capture evidence hash/version.
- Focused regression proof passed **1 test / 19 assertions** and Pint passed. Authenticated Draft 1/run 9/capture 76 proof returned `200` with ETag `"e737af8117b75c8af78ad416fddfe04ef755a6a018d78a61a672e20e9ceba03a"`, then `304` for the unchanged representation; 25/25 crops were ready, row crops and machine/expected overlays rendered, and no page/console errors occurred.

## 18. Printed Bubble Registration for Evidence Overlays (2026-09-06)

- Global marker rectification produced a valid aligned raster, but evidence overlays still used nominal manifest rectangles. The renderer was correct; residual local print/capture displacement made SVG circles visibly non-concentric.
- The worker now registers each item against the complete printed bubble-ring pattern, independent of expected answers and shade darkness, with bounded translation and fail-safe fallback. A shared server projector validates and normalizes those worker rectangles into both physical diagnostic and no-go evidence.
- Focused proof passed **4 worker registration tests**, **18 layout checks**, and **18 PHP tests / 275 assertions**; Pint passed. Real capture-76 registration covered 150/150 question rows in **850 ms**.
- Browser retake capture 78 remained unselected and passed 150/150 question-vector matches. Measurement across 72 bubbles in 18 items spanning all six columns improved the previous **5.51 DOM-pixel median / 7.14 maximum** displacement to **1.61 median / 5 maximum**. All 164 crops rendered, the evidence request returned `200`, and there were zero browser/page errors. Selected attempt 2 and hand-shaded evidence remain unchanged.

## 19. Option-level Registration and Hybrid Evidence Review (2026-09-07)

- The common per-row printed-ring translation reduced global residual error but could not make every option concentric. The worker now performs a second bounded, answer-independent circle match inside an accepted row and refines uniquely matched option centers independently; any weak or ambiguous match retains pinned geometry.
- Existing captures are immutable. Capture 76 retains its historical `selected_at`, while the explicit verification retake cleared the method-page's current selection as designed. Capture 79 records a cold-worker `sheet_partial`/rectifier-timeout failure without aligned evidence; the warm retained-photo retry produced unaccepted capture 80 / attempt 6 with `pass`, `vector_match=true`, 150 mapped rows, aligned asset 217 (`2292×3320`), and overlay asset 218.
- The shared evidence response now includes a bounded page-level map with complete geometry provenance. The Aligned tab uses one full-sheet raster plus one SVG coordinate surface; selection drives a crop/detail and issue rail from the same coordinates. Authenticated Chromium measured **0 native-pixel median / 1.41 maximum** overlay displacement across representative top/middle/bottom rows in all six columns, no pagination/SVG overlap, no narrow page overflow, and zero page/console/request errors.
- Focused proof: worker **5 checks**, backend **14 tests / 199 assertions**, frontend **35 tests**, Pint, production Vite build, and Impeccable detector **0 findings**. This improves rehearsal evidence review only; production physical qualification remains blocked on the required real printer/device corpus.
