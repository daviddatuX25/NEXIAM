## Why

The requested one-page 150-item answer sheet is geometrically implemented and visually verified as a draft preview, but it is not yet a durable active template with a matching answer key and repeatable capture data. The current camera layer reports device readiness, while realistic mobile phone captures (such as the Samsung physical scans) demonstrate that raw marker registration fails when photos have perspective tilt, uneven framing, or background desk clutter. A developer needs a seeded, paired profile plus a no-license capture-preflight contract and a guarded document rectification recovery layer that can print, normalize, scan, review, and qualify evidence without inventing fixtures, introducing paid scanner SDKs, or degrading OMR scoring accuracy.

## What Changes

- Add a durable six-column, one-page long-bond profile template using the server-owned layout solver.
- Persist compact 40×40 bubble geometry, 52px option pitch, one native applicant-number grid, a render-only manual birthdate box, and a printed name line.
- Split the printed page into an extensible EDQ/header zone and a lower aptitude-answer zone; header blocks may independently expose identity, instructions, and exam information.
- Omit instructional footer text and calibration copy from the printed artifact; the bottom margin remains visually blank.
- Seed a matching 150-question authored booklet and activate the template/booklet pair.
- Seed a focused profile-specific capture batch with exactly one needs-review sheet by default; keep deterministic incomplete-page and retryable failure states in an explicit opt-in fixture seeder.
- Add focused regression coverage for persisted geometry, answer-key alignment, idempotent seeding, header rendering, and capture visibility.
- Verify the generated PDF and captured profile page visually on every page before handoff.
- Add a physical-readiness gate: NEXIAM owns conservative camera framing and capture states; OMRChecker remains a completed-image analysis provider.
- Reuse the pinned engine's `CropOnMarkers` preprocessor for no-license registration: print solver-rendered corner fiducials, materialize the fiducial asset through the bundle contract, and normalize server-side; the browser keeps only camera/upload UX plus optional advisory quality nudges (no OpenCV.js, no paid SDK).
- Authorize a NEXIAM-owned Python/OpenCV guarded document rectification recovery layer inside the inference worker as a secondary recovery seam when raw fiducial matching fails due to perspective distortion or background capture.
- Record source-validated architectural critique of OpenScan: `scan.cpp` is Android JNI/C++ glue rather than a reusable server library; its channel loop returns early on the first matching channel; its coordinate-delta warp dimension formulas are unsuitable for fixed OMR geometry; and its Magic Color (`alpha=1.9, beta=-80`) and global Otsu binarization post-processing corrupt grayscale bubble density and are strictly forbidden for OMR scoring.
- Enforce strict rectification invariants: raw `CropOnMarkers` remains first and authoritative; rectification runs only on raw marker/layout failure (`marker_missing`, `marker_mismatch`, `sheet_partial`); detect document quad on a bounded downsample; warp unenhanced original pixels to immutable target `pageDimensions`; and re-run unmodified `CropOnMarkers`.
- Accept only a unique rectified candidate that passes all four-marker, registration dimension, field-block shift, and vector gates; reject multi-candidate ambiguity fail-closed; and fall back safely to the raw diagnostic failure on any rectifier exception or timeout.
- Reject Hough fallbacks, arbitrary-angle rotation heuristics, threshold weakening, manual cropping, client WASM, and aggressive outward padding (exact page corners with <=1% bounded margin only if characterized). Keep exact quarter turns in PHP candidate transport.
- Maintain full forensic provenance: immutable raw upload retained, detector version, attempted/applied flags, normalized quad coordinates, area ratio, edge score, homography hash, input/output dimensions, raw and rectified marker scores, candidate selection reason, and duration.
- Require a staged rollout (isolated module/corpus -> shadow comparison -> guarded recovery -> full Samsung scan replay) with an explicit policy of no stage removal until shadow evidence proves zero raw-pass regression and verified recovery.
- Derive a versioned capture-policy contract from the solver output, including the four required corner-quadrant fiducial matches, normalized target dimensions, bundle/manifest hashes, typed failure states, and an unqualified calibration status.
- Extend the template builder with draft-only constrained block dragging, numeric inspection, collision/margin diagnostics, read-only bubble/manifest inspection, and builder-to-PDF parity proof; never allow freehand per-bubble geometry edits.
- Retain the original upload and let the worker's marker preprocessor register and normalize the page before recognition. Capture is automatic four-corner go/no-go; ordinary operators do not manually crop, drag page corners, or align bubbles.
- Make provider states, evidence crops, required issues, and unqualified confidence explicit in review before any batch commit.
- Prove crop coordinate parity against aligned evidence, protect a labeled real-photo regression, and execute a recorded physical acceptance matrix before production use.

## Capabilities

### New Capabilities

- `omr-profile-test-readiness`: Durable one-page 150-item OMR profile, matching answer key, developer-ready capture states, guarded document rectification recovery layer, and visual verification evidence.

### Modified Capabilities

- `omr-configuration-printing`: shared renderer supports an extensible EDQ/header zone, manual birthdate/name boxes, and no instructional footer text.

## Impact

- `system/database/seeders/OmrDemoSeeder.php` and `OmrDemoBatchSeeder.php` gain idempotent profile fixtures.
- OMR template/booklet activation and capture projections gain regression coverage for the profile pair.
- The setup template list, print preview, and grading capture surfaces gain a durable profile dataset; the default reset is the focused one-pair/one-booklet/one-sheet state, while the full v1–v5 catalog remains available for opt-in parity and state tests.
- Capture review gains explicit physical-evidence, rectification provenance, and issue-resolution gates; the worker contract remains proposal-only and confidence remains unqualified until calibration evidence exists.
- Browser capture gains typed preflight states driven by server registration results plus an optional advisory pure-JS quality nudge; the worker performs marker registration and normalization and preserves original plus normalized evidence. No commercial SDK, OpenCV.js dependency, or external recognition service is added.
- Add a read-only builder `Test capture` diagnostic backed by a worker layout-verification seam returning the engine's template-layout overlay over the normalized page.
- Inference worker gains a dedicated Python/OpenCV document rectification deep module (`docker/inference/rectifier.py`) invoked solely as a secondary fallback on raw marker failure, without modifying upstream OMRChecker code or introducing pixel-distorting filters.
- Backend DTOs and capture sheet metadata persist structured rectification telemetry (`attempted`, `applied`, `detector_version`, `candidate_count`, `quad_normalized`, `quad_area_ratio`, `quad_edge_score`, `homography_hash`, `raw_marker_matches`, `rectified_marker_matches`, `duration_ms`).
- The native OMR template remains the detection-geometry authority. Any marker-bearing profile is a new immutable template version whose fiducial asset is hash-covered by the native bundle and materialized beside `template.json` for activation and inference.
- No provider seam, authorization boundary, or production OMR acceptance behavior changes; recognition remains fail-closed and unqualified until labeled and physical evidence passes.

## Ownership update — 2026-09-12

This change is retained as historical worker/profile/rectification evidence and must not implement another ordinary scanner host. Generic session discovery, regular-scanner recovery UX, duplicate disposition, and Dry Run/production parity are owned solely by `omr-operational-scanner-completion`. Genuine physical corpus evidence remains under `omr-physical-qualification-ux`.
