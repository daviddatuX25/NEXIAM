# Canonical template authoring handoff

## Implementation status

Unified Template Studio, Atomic Save Protocol, and Dual-Input Engine Integration complete and verified.
- **Stage 3 dual physical assurance (§36): Cut A characterization and the shared capture-analysis kernel (36.6–36.9) are implemented and verified; task 36.5 remains `[ ]` because `OmrEvidencePage` belongs to later persistence/evidence work.** Task `35.44` remains `[ ]`/unchecked; no candidate rehearsal, screenshot, seeded row, or marker calibration evidence qualifies a template.
- **Single Atomic Studio Save (`PUT /setup/omr/templates/canonical/drafts/{draft}/studio`)**: FormRequest `SaveOmrStudioStateRequest` + Action `SaveOmrCanonicalStudioState` persisting mapping, custom overlays, and studio state (`authoring_json.studio`) in a single DB transaction without mutual deletion or concurrency deadlocks.
- **Expanded Overlay Spec & Content Persistence**: `OmrOverlaySpec` supports `header_title`, `instructions_box`, `signature_box`, `metadata_box`, `custom_text`, and `blank_instance_qr` with sanitized `content`, `name`, and `font_size`.
- **Parametric Blank Canvas Mode**: `OmrCanonicalComposer.php` generates clean white 300 PPI rasters with 4 corner fiducials directly from paper dimensions and marker insets without requiring ingested documents.
- **Dynamic Blank Print QR Placement**: `OmrBlankPrintOrchestrator.php` positions cryptographic QR codes dynamically from overlay box reservations with safe top-right fallback.
- **Dual-Input Test Capture (Live Camera + Upload)**: Stage 5 in `OmrTemplateStudio.svelte` provides live viewfinder snapshot capture via `getUserMedia` and drag-and-drop file upload against OMRChecker diagnostic verification.

## Section 36.30–36.37 fast-path status (2026-09-01)

- **Implemented:** the shared `OmrDiagnosticEvidenceModal` owns responsive presentation, focus return/trap, Escape/backdrop close, and active-tab lazy assets; `OmrDiagnosticEvidencePanel` consumes bounded `OmrEvidencePage` rows (including identity/calibration groups), preserves Input/Aligned/Recognition overlay tabs, technical gates/hashes, row crops, pagination, retry/error/empty states, and never renders base64 crops. Grading `Capture.svelte` now keeps its legacy image/identity/score/review surface and opens the shared modal instead of rendering a stale unbounded panel.
- **Implemented:** canonical method cards are explicit `pre_shaded` and `hand_shaded` cards with method copy, medium selection, page attempts, selected-pass summary, retained failure/superseded history, print/guide/capture/evidence callbacks, and responsive two-column/stacked layout. Candidate physical runs visibly say **Rehearsal only** and expose no qualification action.
- **Implemented:** `OmrPhysicalQualificationDeriver` + `OmrPhysicalAssuranceStatus` expose the exact six-gate checklist (`digital passed`, `marker profile approved`, `final sheet compiled`, `pre-shaded passed`, `hand-shaded passed`, `measurements recorded`), deterministic next action, target/hash/method/page/renderer/profile/gate checks, and `candidate_not_qualification_capable`; `RunOmrPhysicalQualification` now requires the derived readiness before writing the manifest.
- **Seeder:** `OmrCanonicalDemoSeeder` creates both method-owned quick rehearsal packs (pre-shaded and hand-shaded) from one candidate run, with deterministic failed-landscape plus selected portrait-pass history; no physical qualification, printer/device/paper measurement, or supplier activation is seeded. The seeder now keeps captured targets immutable, skips stale persisted rehearsal geometry, and creates a clean candidate with the normalized A4 layout instead of rewriting evidence.
- **Focused evidence:** `OmrCanonicalDemoSeederTest.php` 2 passed / 2,337 assertions (both tests together, including the production emitter/validator geometry guard); `php -l` passed for the seeder and focused test. Non-reset `db:seed --class=OmrCanonicalDemoSeeder --force` completed with clean candidate draft #13, digital run #17, quick run #18, and both method cards with selected portrait passes plus retained landscape failures. Browser proof on draft #13 reached Recognition Mapping and Verification & Test without `Part_4`/`Examinee_ID` overlap; desktop and mobile showed both methods, medium copy, selected passes, Earlier attempts (1), candidate Rehearsal only, no qualification action, and no Quick/Full/Exclude controls. Evidence modal proof covered area navigation, 25-row pages 1–2 of 6, All/Mismatches filter, Input/Aligned/Recognition overlay tabs, Escape close, and focus trap. Screenshots: `/tmp/omp-sshots-156e49e11e313986.webp` (desktop) and `/tmp/omp-sshots-156e49f7e168d5d5.webp` (mobile).
- **Not claimed:** no genuine compiled dual-method physical capture/measurement evidence exists; `36.37` and `35.44` remain unchecked. Seeded candidate evidence and marker calibration remain rehearsal-only and do not qualify or activate a template.

## Section 36.38 — Dual Physical Qualification UX & Lifecycle Decoupling (2026-09-04)

- **Method Lifecycle Decoupling & Aggregate Derivation:** `OmrPhysicalAssuranceCoordinator` now derives parent run status from both methods and all required pages. An attempt failure on `pre_shaded` remains local to its child method and never blocks subsequent `hand_shaded` capture. Parent run enters `failed` only on true run-wide terminal conditions.
- **Route-Bound Selection & Low-Friction Acceptance:** `SelectOmrPhysicalAttemptRequest` resolves capture identity directly from the route URL (`/captures/{capture}/select`); duplicate body `capture_id` is optional. Initial selection operates with one click without mandatory prose, defaulting the structured reason to `staff_confirmed_exact_pass`. Replacing an existing selected pass enforces a written reason and supersedes the old attempt atomically.
- **Distinct Method Presentation & Advisory Indicators:** `OmrPhysicalTestMethodCard.svelte` provides distinct visual context (`Machine baseline` vs `Human marks`) with default `HB / #2 pencil` selection and toggleable `Dark black ballpoint pen`. Advisory `Print opened ✓` and `Instructions opened ✓` indicators persist in browser local storage scoped by target and challenge hash, while the explicit `Printed and ready` server acknowledgement governs the workflow transition.
- **Truthful Worker Telemetry:** Worker reports confirmed discrete phases (`queued`, `preflight`, `layout_verification`, `recognition`, `evidence_persistence`, `awaiting_review`, `passed`, `failed`) and surfaces stale worker recovery state without artificial timer rotations.
- **Verification Evidence:**
  - Feature test suite `OmrPhysicalMethodIndependenceTest.php`: 7 passed / 36 assertions.
  - Regression feature test `OmrVerificationRunStateTest.php`: 13 passed / 74 assertions.
  - Regression feature test `OmrPhysicalQualificationTest.php`: 16 passed / 87 assertions.
  - Playwright browser test `omr-physical-qualification-ux.spec.ts`: passed (4.3s).
  - Code style: formatted with Laravel Pint (`vendor/bin/pint --format agent`).
  - Frontend: built cleanly with Vite / Svelte compiler.

### Seed/reset credentials and URLs

- Staff: `guidance.counselor@nexiam.test` / `password`
- Start Compose: `docker compose -f system/compose.yaml up -d`
- Full reset (shared destructive operation; do not run during another session): `docker compose -f system/compose.yaml exec -T app php artisan migrate:fresh --seed --force`
- Idempotent feature seed: `docker compose -f system/compose.yaml exec -T app php artisan db:seed --class=OmrCanonicalDemoSeeder --force`
- Canonical index: `http://localhost:18000/setup/omr/templates/canonical`
- Draft 1: `http://localhost:18000/setup/omr/templates/canonical/drafts/1`
- Browser-ready clean rehearsal candidate after the idempotent seed: `http://localhost:18000/setup/omr/templates/canonical/drafts/13` (the numeric id can change on a clean database; use the `CANONICAL-HTML-REHEARSAL-*` row from the index).
- Draft 2: `http://localhost:18000/setup/omr/templates/canonical/drafts/2`
- Grading capture: `http://localhost:18000/grading/sessions/4/omr`
## Cut C — Shared diagnostic kernel (35.11–35.16, DONE 2026-08-26)
- **New module `system/app/Assessment/Omr/Diagnostics/`** (`App\Assessment\Omr\Diagnostics`): `OmrDiagnosticTarget` interface (kind/id, page count, native template/config/assets, review manifest, marker/profile identity, artifact/native/manifest/config/mapping hashes; kind-bound `qualificationCapable()` invariant + `buildRequest()` delegating to the shared builder, AD-1), `OmrDiagnosticTargetException` (typed `errorCode`), `CandidateArtifactDiagnosticTarget` (fails `candidate_artifact_stale`/`candidate_definition_stale`/`candidate_marker_profile_mismatch`/`candidate_draft_compiled`; `qualification_capable=false`), `CompiledVersionDiagnosticTarget` (reads only pinned version `native_bundle_json` + version-pinned `NativeBundle`; `qualification_capable=true`; refuses non-marker-bearing/no-review-manifest versions), `ProofPurpose` enum (`digital|quick_rehearsal|full_qualification`), immutable `OmrProofPlan` (version/seed/challenge code/expected vector/calibration digits/per-page instructions/target hashes/canonical `planHash()`, validated shape), `OmrDiagnosticEvidence` (read-only normalized projection: assets captured/aligned/overlay, gates, marker matches, shifts, declared-option item/ID evidence, expected/detected, exact/ambiguous/missing summary, timings, hashes, safe issues, calibration status; NO applicant/score/mutation fields; `normalize()` strips asset bytes; `evidenceHash()` canonical), `OmrTemplateDiagnosticRunner::verify(target, bytes, mime, ?plan, pageNo=1)` — delegates ONLY to `OmrDiagnosticRequestBuilder` + `OmrLayoutVerificationPort` + `OmrDetectionPort`; unsafe-shift gates reuse builder pitch math; response hash/HMAC validation inherited from `OmrCheckerDetection`; refuses `candidate_qualification_refused` and `plan_target_mismatch` before any worker call; typed failures keep the same evidence shape.
- **Extended existing seam**: `OmrDiagnosticRequestBuilder::build()` gained optional `int $pageNo = 1` (per-page items/nativeTemplate/pageNo); existing callers unchanged (regression: OmrTestCaptureTest, OmrCapturePreflightTest, OmrNoGoMatrixTest, OmrNoGoPolicyTableTest — 18 passed / 214 assertions).
- **Contract tests (35.16)** `system/tests/Feature/Assessment/OmrDiagnosticContractTest.php` — 12 tests / 104 assertions green: both adapters through the same fake seam produce identical normalized evidence shape (recursive schema comparison, variable-length lists normalized to element shape); candidate vs compiled target/hash identity; typed failures (layout `marker_missing`, detection `worker_unavailable` with retained layout assets/gates); candidate qualification refusal; plan-target hash mismatch; page-out-of-range; stale/compiled candidate refusal; plan determinism + purpose/target binding; forbidden-field scan; and the REAL worker seam via `Http::fake` signed multipart responses (proves response hash + HMAC validation end to end through `OmrCheckerDetection`).
## Cut D — Deterministic proof planner and renderers (35.17–35.20, DONE 2026-08-26)
- **`OmrProofPlanner`** (`system/app/Assessment/Omr/Diagnostics/OmrProofPlanner.php`): `plan(OmrDiagnosticTarget $target, ProofPurpose $purpose, string $planVersion='v1'): OmrProofPlan` expands native labels through `NativeBundle::expandLabel` per page, seeds from `sha256(artifactHash|nativeBundleHash|purpose|planVersion)`, balances declared options across every expanded label (declared-option authority is the review manifest fields, same source the worker uses), covers every page with a per-page instruction, and generates `APPLICANT_NUMBER_<pos> → digit` calibration digits ONLY when the manifest identity mode is `bubbled_applicant_number` (never fabricated). Challenge code is deterministic `CHAL-<10 hex>`; target hashes are the exact 5-key set the runner's `plan_target_mismatch` gate requires.
- **`OmrDigitalProofGenerator` refactor (35.18)**: `generate(OmrTemplateAuthoringDraft $draft, OmrProofPlan $plan)` — the modulo pattern is gone; shading consumes `$plan->expectedVectorForPage()` and, when the plan carries calibration digits, shades the mapped ID grid. The completed pre-36 implementation used a signed blank-instance QR + display code for proof rendering. Stage 3 changes verification proofs to a separate signed calibration-purpose QR and keeps the signed blank-instance QR injected only by a real print job; this handoff does not claim that correction is implemented. **Deliberate change:** `proof_hash` now includes `plan_hash` (proof hashes are bound through the plan hash; existing `OmrDigitalProofTest` passes with no hash-value assertions). `RunOmrDigitalVerification` now materializes → builds `CandidateArtifactDiagnosticTarget` → plans (Digital) → generates; `GenerateOmrDigitalProofJob` accepts a canonical plan payload rebuilt via new `OmrProofPlan::fromArray()`.
- **`OmrPhysicalChallengeRenderer`** (`system/app/Assessment/Omr/Diagnostics/OmrPhysicalChallengeRenderer.php`): (a) exact printable challenge sheet — 300-PPI GD-rendered canonical raster machine-filled from the plan (expected vector + calibration digits, marker-frame coords offset by caller-supplied `insetsPx`), with signed calibration-purpose QR (`nexiam:calibration:v1:CHAL-…:p<n>:p<count>:k<key>:<hmac>`, new `OmrCalibrationQrPayload`) and checksummed `CH-…` display code — NO browser geometry; (b) separate grouped human shading guide (stable HTML + A4 PDF via the shared `PrintRenderer`): quick mode = first/middle/last labels per section plus every option legend/section/ID column, full mode = every expanded label. Repeated rendering is byte/hash-stable.
- **Latent fixes surfaced by the planner's first nativeTemplate call**: `CandidateArtifactDiagnosticTarget` used bare `new stdClass` in a namespaced file (never reached before; now `\stdClass`); `OmrQrPayloadException` lived inside `OmrQrPayload.php` and was never PSR-4 autoloadable (worked only via class-name-string matching) — split into `OmrQrPayloadException.php`.
- **Tests (35.20)**: `system/tests/Unit/Assessment/OmrProofPlanTest.php` (7 tests / 114 assertions — determinism, purpose/version/target binding, option balance per block, full label + page coverage, identity-only-mapped calibration digits, seed formula, `fromArray` round-trip, no-scorable-fields rejection) and `system/tests/Unit/Assessment/OmrPhysicalChallengeTest.php` (6 tests / 83 assertions — quick vs full guide coverage, stable guide copy, byte/hash-stable multi-page sheet, challenge QR sign/verify/tamper/unknown-key, unmapped identity) against the shared `Tests\Fixtures\Omr\ProofPlanFixtureTarget` fixture. DomPDF embeds a creation timestamp, so guide PDF bytes are validated (`%PDF`, non-empty) while the guide HTML copy is asserted byte-stable.
- **Focused runs**: `--filter=OmrProofPlanTest` → 7 passed (114); `--filter=OmrPhysicalChallengeTest` → 6 passed (83); `--filter=OmrDigitalProofTest|OmrDiagnosticContractTest|OmrQrPayloadTest|OmrNoGoMatrixTest` → 18 passed (136). Next owner: 35.21 verification-run tables (Cut E).
## Cut E — Durable verification runs and truthful progress (35.21–35.26, DONE 2026-08-26)
- **Schema (35.21)**: migrations `2026_08_26_090000_create_omr_template_verification_runs_table.php` (+ `omr_physical_challenges`, `omr_template_verification_captures`): real FKs (draft/version target restrict, users restrict, `omr_template_assets` restrict), exactly-one draft/version target CHECK (`verification_target_violation`), status CHECK (queued|preparing_proof|clean_recovery|variant_matrix|awaiting_print|awaiting_capture|analyzing_capture|needs_review|passed|failed), mode CHECK (digital|quick_rehearsal|full_qualification), attempt ≥ 1, positive progress, pinned 5-key hashes + plan_hash/expected_vector_hash/proof_hash/clean_vector_hash, safe_error/error_code, actor + started/finished/heartbeat timestamps, optimistic_version; NO applicant/score FK. Deletion order captures → challenges → run; partial unique indexes (`omr_verification_runs_active_draft_unique`/`_version_unique`) enforce exactly ONE active run per target; indexes target+status, status+attempt, run+attempt, challenge run+attempt/run+status, capture run+attempt/run+variant/challenge+page. Models: `OmrTemplateVerificationRun`, `OmrPhysicalChallenge`, `OmrTemplateVerificationCapture`.
- **Start (35.22)**: `StartOmrTemplateVerification` action (+ `StartOmrTemplateVerificationRequest`), route `POST /setup/omr/templates/canonical/drafts/{draft}/verify/digital` (alias `/verification-runs`) now returns `202 {run_id, status_url}`; pins the run to current artifact/plan hashes (materializes if needed), audits `omr.verification.started`, dispatches `RunOmrTemplateVerificationJob` AFTER commit; idempotent replay (active run for target, or same idempotency key → same run). Old `RunOmrDigitalVerification` action, `RunOmrNoGoMatrixJob`, and `RunOmrDigitalVerificationRequest` DELETED (clean cutover; `OmrDigitalProofTest` rewritten against the durable flow).
- **Status (35.23)**: `OmrTemplateVerificationStatus` query + GET `setup/omr/templates/verification-runs/{run}` (capability-gated; draft-owned runs owner-scoped 404 for foreigners): phase, real done/total progress + percent, current_variant, safe issue, result summary, run version (optimistic_version), plan/target hashes, timestamps, per-capture evidence URLs, and available actions derived from the state machine (failed → retry; passed+compiled-version → create_challenge; awaiting_print → print_challenge; awaiting_capture → submit_capture; needs_review → review_capture). Evidence streaming route `verification-runs/{run}/assets/{asset}` serves only run-referenced assets with `Cache-Control: private, no-store`. Run/evidence rows are the sole resume authority.
- **Durable job (35.24)**: `RunOmrTemplateVerificationJob` (runId payload) executes `queued → preparing_proof → clean_recovery → variant_matrix → passed|failed`, persists proof + aligned/overlay evidence assets (run/attempt/variant metadata), one capture row PER variant, exact clean-vector comparison (`clean_vector_hash` + `vector_match`), typed-outcome enforcement for every non-clean variant (current enforcement honestly red: clean pass, everything else typed_rejection), progress + heartbeat after each actual variant, result_summary with matrix_hash; on pass promotes the draft to `digital_verified` (compile-compatible verification block incl. run_id) guarded by lock + artifact-hash revalidation; `OmrNoGoMatrixRunner` refactored to expose `runVariant()` (+ static `observedVector`/`detectedVector`/`answerVectorMatches`) with `run()` semantics preserved (OmrNoGoMatrixTest green).
- **Retry/timeout (35.25)**: `RetryOmrTemplateVerification` + `POST verification-runs/{run}/retry` (202, attempt+1, SAME pinned plan/hashes, resets progress, preserves prior-attempt evidence, refuses when another active run exists); worker liveness via `last_heartbeat_at` — stale heartbeat (> `omr.verification.run_timeout_seconds`, default 600) finalizes the run as failed `worker_timeout` from the status query/start replay; worker unavailable/timeout preserves completed evidence and exposes retry; stale target fails closed (`stale_target`) at job execution (pinned hashes vs current target/plan) and never promotes the draft; no pause/cancel endpoint.
- **Tests (35.26)**: `tests/Feature/Setup/OmrVerificationRunTest.php` (10 tests — 202 start + after-commit dispatch, duplicate start replay, same-key terminal replay, status/evidence URLs/private no-store, cross-owner 404 + capability 403, timeout→retry via status, retry attempt 2 same plan + audit, stale-target fail-closed, worker-unavailable partial-evidence preservation, typed no_go failure never promotes, audit events) and `tests/Feature/Assessment/OmrVerificationRunStateTest.php` (9 tests — every phase transition + optimistic version, idempotent claim, terminal immutability, fail preserves evidence, retry attempt/pinning/evidence retention, active-run conflict, non-failed retry refusal, heartbeat timeout finalization, partial unique index, postgres CHECK skip-on-sqlite); `OmrDigitalProofTest` rewritten to drive Start + job (2 tests, 18 assertions).
- **Focused runs**: `OmrVerificationRunTest|OmrVerificationRunStateTest|OmrDigitalProofTest` → 1 skipped, 21 passed (145 assertions); regression `OmrNoGoMatrixTest|OmrNoGoPolicyTableTest|OmrDiagnosticContractTest|OmrCanonicalCompileTest|OmrCanonicalAuthzTest|OmrCanonicalSchemaConstraintTest|SetupRouteBindingTest` → 1 skipped, 27 passed (308 assertions). Migrations ran cleanly on the Compose postgres; `omr_template_verification_runs` CHECK verified rejecting an invalid status row. Next owner: 35.27 physical challenge creation (Cut F).
## Pinned dependencies and security decisions
## Pinned dependencies and security decisions

### Server-side QR renderer
- Package: `endroid/qr-code`
- Locked version: `6.1.3` (Composer lock)
- License: MIT
- Runtime: PHP 8.4; SVG and PNG writers are used in queue-safe PHP code.
- Fixed output contract: UTF-8, ECC `Medium`, quiet-zone margin `4`, `RoundBlockSizeMode::Margin`, no logo, no external/network calls.
- Determinism: identical payload and options produce identical renderer output; repeated canonical runs hash the bytes.
- Package source: https://github.com/endroid/qr-code

### HTML sanitizer
- Package: `ezyang/htmlpurifier`
- Locked version: `4.19.0` (Composer lock)
- License: LGPL-2.1-or-later
- Adapter policy: server-side allowlist, CSS filtering, remote resources disabled, scripts/events/iframes rejected, and deterministic configuration; unknown dynamic tokens rejected unless fixed `data-omr-overlay` slots.
- Package source: https://github.com/ezyang/htmlpurifier

### ICC conversion
- Images with no ICC profile or an sRGB profile are accepted; non-sRGB ICC input is rejected with typed `image_icc_unsupported`.
- Alpha is flattened onto white during image normalization.

## Runtime and reset

Use the Compose runtime, not Sail:

```bash
docker compose -f system/compose.yaml up -d
```

To reset and seed demo data:

```bash
docker compose -f system/compose.yaml exec -T app php artisan migrate:fresh --seed --force
docker compose -f system/compose.yaml exec -T app php artisan db:seed --class=OmrCanonicalDemoSeeder --force
```

### Dedicated worker deployment and restart requirements
- Service `inference` is running and healthy at `http://inference:8100`.
- Service `omr-verification-worker` runs dedicated queue worker for queue `omr-verification` with `--max-jobs=1`.
- Timeout hierarchy: job timeout `75s` < worker timeout `80s` < queue connection `retry_after` `90s`.
- Runtime requirement: Any deployment or code/configuration update touching OMR verification runtime requires restarting both `app` and `omr-verification-worker` (`docker compose -f system/compose.yaml restart app omr-verification-worker`) to ensure clean memory boundaries and fresh queue workers.

## Demo credentials and URLs

- Staff Login: `guidance.counselor@nexiam.test` / `password`
- Canonical Templates Index: `http://localhost:18000/setup/omr/templates/canonical`
- Studio Draft 2 (HTML / Sheet Designer): `http://localhost:18000/setup/omr/templates/canonical/drafts/2`
- Studio Draft 1 (Preset / Sheet Designer): `http://localhost:18000/setup/omr/templates/canonical/drafts/1`
- Verification Run Status: `http://localhost:18000/setup/omr/templates/verification-runs/{run_id}`
- Grading / Scanner Session 4: `http://localhost:18000/grading/sessions/4/omr`
- Applicant Score Review: `http://localhost:18000/grading/sessions/4/attempts/2`

Reseed after frontend/database changes:

```bash
docker compose -f system/compose.yaml exec -T app php artisan db:seed --class=OmrCanonicalDemoSeeder --force
```

Expected initial state:
- Draft 2 (`CANONICAL-HTML`) has a completed digital verification run (`passed`), an internal `quick_rehearsal` challenge created through the production planner/renderer (`CHAL-D8ADA9AC8F`), and separate printable sheet/shading-guide assets. This is historical seed state; the Stage 3 projection presents the required `Pre-shaded test` method card and `Shading instructions` terminology. Reseeding may recreate row ids while preserving the deterministic challenge code and hashes.
- Fresh canonical compiled template version `v2` (150-question projection across 6 aptitude areas) is paired with seeded Booklet `v2` on open Grading Session 4.
- Session 4 starts with an open capture batch and signed blank instances in `printed`; the server derives and registers a blank QR during upload before recognition. Demo data never pre-registers capture evidence or writes OMR scores.
- The historical Stage 4 / Verification implementation renders checkpoint cards using the pre-36 labels; the planned Stage 3 projection replaces them with `Digital check`, `Physical tests`, `Capture`, `Evidence review`, and `Qualification readiness` and restores state cleanly on reload/re-login.
- Physical qualification and activation remain derived and blocked until genuine physical marker/template evidence is recorded.
## Sheet Designer (Atomic Components & Floating Inspector, 2026-08-22)

Stage 1 of the html-mode studio is now the **Sheet Designer** ("Native Builder" term removed). Every component is atomic and absolutely positioned (`posX`/`posY`/`w_mm`/`h_mm` in mm). `renderFullSheetHtml` renders ONLY the components present on the sheet with zero implicit scaffolding.

- **Atomic Separable Palette**: 9 distinct draggable + click-to-add cards (`COMPONENT_PALETTE`: Document Header [title/subtitle/form code badge only], Candidate Name, Birthdate, Room / Seat, Instructions [notice box], Examinee ID Matrix [roll bubbles], Question Grid [subject questions & bubbles], Custom Text, Signature Box). Adding a Document Header adds ONLY the title block; adding Instructions adds ONLY the instruction box.
- **Absolute Canvas Positioning & Scaling**: Components own their exact mm positions from sheet edge. The live HTML preview iframe is scaled (`scale(0.65517)`) to align sub-pixel with canvas blocks at `2.476 px/mm`. Dragging on canvas updates mm positions; resizing via the bottom-right handle resizes text component bounds.
- **Lock / Unlock Authority**: Every component has a lock toggle in the sidebar list and in the inspector header. Locked components cannot be moved or resized on the canvas.
- **Floating Inspector (Top-Right of Canvas)**: Inspector sits directly below the top action bar on the right side of the canvas (`top-16 right-4`). Gated strictly to Stage 1 Sheet Designer so it NEVER bleeds onto Stage 2 or Stage 3. Features live mm Geometry (X/Y/W/H inputs), component-specific fields, and `StudioTypographyControls` (pt font size, font family, bold toggle, left/center/right align, color picker with hex readout).
- **Quick Scaffolds**: 150-Q (6 Subj), 100-Q (4 Subj), 50-Q (2 Subj) presets and an aptitude-area scaffold derived from active `AptitudeArea` rows with valid A4 margins (15mm) satisfying `OmrMappingValidator`.
- **Compiled HTML & AI Suite Reference**: Readonly compiled markup (`omr-comp`, `omr-header`, `omr-field-box`, `omr-instructions`, `omr-id-container`, `omr-grid-block`) + copyable `COMPONENT_SUITE_PROMPT` prompt contract with dedicated Copy buttons.
- **Persistence & Hydration**: Components persist in `authoring_json.studio.components` via single atomic `PUT /setup/omr/templates/canonical/drafts/{draft}/studio` with CSRF protection. Reloading hydrates all placed components and bypasses the entry gate.

## Shared palette, upload source, and spacing hardening (2026-08-22)

- **Source kind persistence**: Sheet Designer saves the selected `source_kind` through `SaveOmrStudioStateRequest` → `SaveOmrCanonicalStudioState`; choosing/uploading PDF, DOCX, or image updates the draft before ingestion, eliminating `source_kind_mismatch`.
- **Mode reset**: deliberate mode changes clear raster URL, Sheet Designer components, compiled HTML, Stage 3 sections, selection, and pending upload state before the next path renders.
- **Shared typed palette**: `ComponentPath`, `ComponentPaletteFilter`, `COMPONENT_PATH_FILTERS`, `paletteForPath()`, and `overlayPaletteForPath()` define the path contract; Upload Document filters roll/question components while retaining text and shared QR/margin/marker controls. The filter config is persisted under `authoring_json.studio.palette_filter`.
- **Sheet layout parity**: Sheet Designer now exposes margin inset, square/target/aruco marker pattern, QR reservation coordinates, printable overlay palette, and visible Stage-1 margin/marker/QR canvas layers.
- **Bubble geometry parity**: Sheet Designer grid and roll inspectors expose editable bubble/row pitch; entering Stage 3 derives sections from the component geometry so configured spacing carries forward.
- **Upload completion hardening**: successful source-run status accepts both `completed` and queue-native `succeeded`; Inertia reload refreshes the draft lock version before the automatic Stage-2 save. Source render jobs ignore stale source assets and concurrent normalized-page asset writes deduplicate safely.
## Compiled decorations, QR controls, and editor history (2026-08-22)

- **Decorated compiled HTML**: `renderFullSheetHtml()` now accepts explicit sheet decorations and emits four selected-pattern fiducials plus a `data-omr-overlay="blank_instance_qr"` reservation. Static HTML contains only a QR placeholder; signed instance QR generation remains server/print authoritative.
- **Shared QR controls**: Sheet Designer and Stage 2 use `StudioQrReservationControls.svelte` with lock, X/Y, and a 20–50 mm square size slider mapped to persisted `qrW`/`qrH`.
- **Local editor history**: `studioHistory.ts` provides a bounded 100-entry snapshot ring with branch invalidation, coalesced edits, undo/redo, and snapshot isolation. Durable authoring state is history-tracked; view/transport state is excluded. Undo/redo autosaves through the existing atomic endpoint and mode/source resets clear history.
- **History UX**: Toolbar Undo/Redo buttons expose disabled/ARIA state; `Ctrl/Cmd+Z`, `Ctrl/Cmd+Shift+Z`, and `Ctrl/Cmd+Y` work outside native text controls; drag and input edits commit as coalesced transactions.
## Functional inputs, appearance, and layers (2026-08-22)

- **Field components**: Candidate Name, Birthdate, and Room / Seat now render a separate label and response region. Input kind supports text/number/date/multiline; input shape supports box/dotted-line/underline. A Custom Input Box is available in the Sheet Designer palette.
- **Appearance**: Component background is independent from typography color and supports transparent, white, black, or custom hex colors. Input fill is separately configurable.
- **Layers**: Sheet Components is now a compact Back-to-front layer list with drag reorder, raise/lower buttons, lock, remove, persisted `zIndex`, and collapsible visibility.
- **Sidebar chrome**: Draft code remains visible; draft name is available as a tooltip. The mode description is a tooltip instead of persistent copy.
## Bubble-stage geometry and customization follow-up (2026-08-22)

- **Stage separation**: Stage 3 uses dedicated visual bounds that include the rendered label, bubble diameter, padding, and row gaps; Sheet Designer component bounds remain separate.
- **Row Pitch**: the rendered row height and CSS gap now use the same 10.5 px bubble footprint, so increasing Row Pitch moves rows and expands the green wrapper together.
- **Fiducials**: target markers are absolutely positioned at all four corners; ArUco has a distinct grid pattern instead of the square fallback.
- **Customization**: instructions expose an editable label; Examinee ID Matrix exposes typography and bubble diameter; typography alignment includes Justify; clicking canvas background clears component selection.
## Autosave serialization and refresh recovery (2026-08-22)

- **Save queue**: `performSave()` now serializes all atomic studio PUT requests through one promise queue, preventing same-lock concurrent autosaves and repeated conflict failures.
- **Refresh persistence**: browser proof added Document Header + Question Grid, waited for one `200` studio save, refreshed the draft, and recovered both components (`Layers (2)`, two canvas blocks).
- **Runtime path**: restored the `FONT_FAMILY_OPTIONS` import in `StudioTypographyControls.svelte`; final browser proof returned zero page errors and zero failed requests.

## Excalidraw-style Sheet Designer controls (2026-08-22)

- **Selection set**: `selectedComponentIds` supports plain single selection, Shift-click toggle on canvas and layer rows, blank-canvas clear, and group movement while `selectedComponentId` remains the inspector primary target.
- **Deletion**: Delete and Backspace remove the complete selection through the existing history/autosave transaction; the inspector and layer-row Remove controls remain available.
- **Duplication**: Ctrl/Cmd+D duplicates unlocked selected components with collision-safe IDs and an 8 mm offset. Alt/Option-drag duplicates the clicked unlocked component or selected group, then moves the copies with blue copy-drag feedback.
- **Lock semantics**: locked components remain selectable for inspection/unlock, but do not move and are excluded from duplication.
- **Layer and guidance**: Ctrl/Cmd bracket shortcuts retain raise/lower/front/back actions; the Layers panel visibly documents Shift-click, Alt-drag, and Delete. Grouping, lasso, frames, and deep selection remain deferred.

### Controls verification

- Browser proof on Draft 2: Shift-click selected two components, group drag moved both, Delete/Backspace removed the complete selection, Ctrl/Cmd+D created a new selected copy, and Alt-drag created and moved a second selected copy.
- Shortcut guards: Ctrl/Cmd+D did not duplicate while a numeric inspector input was focused; locked-component Ctrl/Cmd+D did not create a copy.
- Refresh proof: the final two-component demo state rehydrated with `Layers (2)`; page-error and failed-request listeners returned empty arrays, and the refresh response sweep found no HTTP status ≥400.
- Frontend suite: **7 files passed, 38 tests passed**; production build exited `0`; `openspec validate omr-canonical-template-authoring --strict` exited `0`.

## Unified QR canvas-item and modifier drag controls (2026-08-22)

- **Shared selection**: the unique QR reservation uses the `qr` canvas-item ID, appears as `QR Reservation` in Layers, participates in Shift selection, Delete, lock/unlock, and group movement.
- **Axis lock**: holding Shift during a drag locks movement to the dominant horizontal or vertical axis after the pointer crosses the threshold; this applies to components, QR group drags, overlays, and Stage 3 blocks.
- **Alt+Shift**: selected duplicateable components are copied and dragged with the axis lock; the unique QR reservation is intentionally not cloned because the server contract has one `blank_instance_qr` slot.
- **Browser proof**: QR + component multi-selection, Shift-locked QR/group movement, Alt+Shift copy drag, QR lock/remove controls, clean runtime reload, and no failed HTTP responses were verified on Draft 2.
- **Verification**: frontend suite **38 tests passed**; production build exited `0`; existing detector warnings remain limited to contrast suggestions and the intentional canvas grid background.

## Examinee ID Matrix footprint parity (2026-08-22)

- **Root cause**: Stage 1 `canvasComponentBlockSizeMm()` sized the selected border from a bubble-only section formula, while the renderer added a title, write-in row, padding, and a fixed `gap-0.5`; the last two digit rows therefore overflowed the border.
- **Fix**: added a shared Stage-1 matrix footprint helper covering the title/write-in/padding/ten-row structure, and replaced the fixed row gap with the configured Row Pitch-derived value.
- **Evidence**: the supplied reproduction measured the old border bottom at `366.6 px` while row 9 ended at `398.4 px`; after the fix the compact border bottom is `402.0 px` and the last row ends at `398.4 px`. At Row Pitch `12 mm`, the border grows to `553.3 px` while the last row ends at `549.7 px`.
- **Verification**: frontend suite passed; production build exited `0`; browser reload returned zero page errors and zero HTTP responses ≥400.

## Matrix pitch and printable-page constraints (2026-08-22)

- **Content-hug width**: Stage-1 canvas width now follows the actual label/bubble footprint instead of the legacy stored 58 mm width, removing right-side dead space and allowing the matrix to move closer to the page edge.
- **Pitch floor**: matrix and question-grid pitch values normalize to a rendered minimum of **5.2 mm**; the UI exposes that minimum and valid maxima. Values below the floor no longer appear editable while producing unchanged bubble positions.
- **Page constraints**: oversized question grids normalize pitch, row count, and X/Y placement against the printable A4 area; a 50-row/25 mm test normalized to 11 rows and stayed inside the sheet instead of overflowing.
- **Browser evidence**: default matrix width measured `112.2 px` at the canvas scale, Row Pitch displayed `5.2 mm`, lower input attempts stayed at `5.2 mm`, and current runtime/HTTP checks were clean.

## Canonical aptitude-area scaffold (2026-08-22)

- **Canonical labels**: General Ability, Verbal Aptitude, Numerical Aptitude, Spatial Aptitude, Perceptual Aptitude, and Manual Dexterity.
- **Projection**: the canonical workflow now filters to those six compatibility codes and orders them in that exact sequence, excluding legacy profile-only areas from this scaffold.
- **Scaffold output**: each area creates exactly 25 MCQ items with contiguous ranges Q1–25 through Q126–150.
- **Verification**: seeded projection showed `Scaffold from System Aptitude Areas (6)`; browser proof produced six grids with 25 rows each. Focused PHP tests passed (3 tests / 48 assertions); frontend suite and production build passed.

## Scaffold inspector binding and grid controls (2026-08-22)

- **Aptitude binding**: scaffolded grids persist `aptitudeAreaCode`; the inspector select is now controlled and opens on the selected area instead of `-- Choose Aptitude Area --`.
- **Grid appearance**: Question Grid now exposes Bubble Size `4.2–8 mm` and Question Label Size `5–12 pt`; canvas and compiled HTML use both values.
- **Verification**: browser proof showed `LOGIC` selected for General Ability, 25 rendered rows, and both controls present. Frontend suite passed **40 tests** and production build exited `0`.

## Reliable Sheet Designer → Question Bubbles transition (2026-08-22)

- **Runtime fix**: `StudioCanvas` now receives the bindable `activeSectionIndex` prop required by Stage 3 section selection; this removes the `ReferenceError: activeSectionIndex is not defined` crash.
- **Persistence fix**: explicit stage transitions cancel pending autosave timers, save the converted component/section state first, and roll back the visible stage if the save fails instead of leaving an unsaved Stage-3 view.
- **Verification**: Draft 1 transitioned to Question Bubbles with zero page errors or HTTP failures; reload preserved the active Question Bubbles step and Examinee ID matrix.

## Roll mapping schema parity (2026-08-22)

- **Preview contract**: the exported studio JSON now identifies the Examinee ID Matrix as `QTYPE_INT` and emits options `0`–`9`; it no longer labels the roll section as `QTYPE_MCQ4` with A–D.
- **Verification**: Stage 3 → Verify & Export showed `examinee_id_5` as `QTYPE_INT` with ten digit options, zero page errors, and no failed responses.

## Sheet Designer → bubble-stage visual parity (2026-08-22)

- **Visual root cause**: HTML-mode Stage 1, compiled HTML, and Stage 3 previously rendered the bubble matrix independently. The non-green label reported by the founder is the compiled renderer's `.omr-subject-header` (`subjectName || name`), not the Stage 3 diagnostic badge. Switching to the compiled iframe exposed that print-only render path and its different header/spacing rules.
- **Current visual fix**: HTML authoring keeps the Stage 1 component render tree mounted through Question Bubbles and Verify & Export. Stage 3 adds only selection/mapping outlines, and section edits synchronize back to their source component. Question-grid `bubbleDiameterMm` survives component → section conversion.
- **Browser proof, Draft 1**: Stage 1 and Stage 3 each render the same 11 component IDs with byte-for-byte identical inline geometry; Stage 3 adds seven empty-text outlines, renders no HTML preview iframe, and transitions with zero page/request failures. `Part_2` remains `top: 207.984px; left: 113.896px; width: 81.708px; height: 433.3px` in both stages.
- **Accuracy limitation**: this proves editor-stage visual continuity only. It does NOT prove that the Sheet Designer, server-composed 300-PPI PDF, compiled native bundle, and OMRChecker-aligned raster share one geometry authority.

## Engine-parity implementation (2026-08-23)

- **Canonical definition/materializer**: `CanonicalSheetDefinition` normalizes editable studio intent and saved mapping into 300-PPI marker-frame geometry. `CanonicalArtifactMaterializer` validates the native template through `NativeBundle::loadFromDirectory`, derives the review manifest, emits a non-blank reference SVG, renders the server page/PDF, asks `pdftoppm` for the exact target dimensions without a second full-page GD allocation, checks page-count parity, and computes stable artifact hashes.
- **Compile promotion**: materialized native template/config/manifest/reference/marker/raster/PDF assets are draft-owned and immutable. Compile promotes the candidate files byte-for-byte when its candidate version and verification artifact hash match; stale candidates are rejected.
- **Stage 3 accuracy boundary**: HTML-mode Stage 3 now requests `/preview`, uses the server canonical page as the underlay, and draws only native mapping guides. A persisted Stage-3 state is reopened only after preview revalidation. Missing marker geometry or worker failures return typed 422 errors instead of showing an unverified green sheet.
- **Studio/runtime hardening**: `StudioCanvas.svelte` now defines the primary-selection and aggregate-drag predicates used by component chips, resize handles, and drag styling. Candidate profiles may materialize draft previews with explicitly provisional 12 mm / 3 mm geometry; their artifact manifests record `geometry_status=provisional`, while compile and activation still require evidence-bound qualification. Native worker projection strips authoring-only field metadata, emits `customLabels` as an object, preserves semantic native labels, and uses the exact bundle/config hash contracts.
- **Invalidation and page ownership**: mapping, overlay, studio, source, and marker-profile changes clear candidate artifacts and verification; validated field blocks retain source page ownership so multi-page candidates cannot silently collapse into page 1.
- **Label contract**: section header visibility/text is explicit in the component definition and carried into native rendering; compiled-only subject labels are no longer silently introduced by a separate iframe path.
- **Worker proof**: digital verification shades the materialized PDF, runs clean answer recovery through the detection port, executes image variants through a queue-safe `RunOmrNoGoMatrixJob` boundary plus layout verification, records real typed outcomes/hashes/evidence, and keeps application-owned instance lifecycle variants explicit.
- **Stage 4/export**: physical Test Capture is disabled before immutable compile; the aligned raster returned by OMRChecker is the default proof tab; engine overlay remains separate; native template download streams the immutable version asset, while client JSON is labeled non-authoritative.
- **Pinned worker characterization**: `test_marker_pipeline.py` and `test_layout_verification.py` pass against the pinned OMRChecker image after fixing the wrapper's missing `sys` import. The worker still owns preprocessing/alignment/classification; NEXIAM owns lifecycle, review, and grading.

- **Browser proof, Draft 1**: the seeded candidate profile now advances through `/preview` without fabricated qualification. The live page displays the canonical server-rendered underlay, seven native mapping guides, and “Native OMR geometry verified against the canonical server-rendered page,” with zero browser errors. The toolbar labels the marker geometry `preview provisional`; compile remains blocked until genuine profile qualification supplies measured size/quiet-zone evidence.
- **Builder/render visual-footprint correction**: native bubble origins begin inside the component footprint—grid `+5 mm/+8 mm`, ID matrix `+6.4 mm/+14 mm`—so subject headers, option labels, row numbers, and bubbles no longer share one origin. Builder/server subject bands now share a 3.5 mm physical height; candidate fields use stored typography plus a shared padding/label/gap/input formula instead of hardcoded `7pt`/`4.5mm`; same-row grids validate/reflow their complete 28 mm visible footprints with ≥2 mm gaps (Draft 1 normalized to X `15, 45.4, 75.8, 106.2, 136.6, 167`); Stage 3 retains the QR reservation, and returning to Sheet Designer restores four profile-family bullseye markers.
- **Printable artifact continuity**: Sheet Designer now has `Print Preview`, generated by the same materializer used by compile. Navigation-only `current_stage`/palette changes do not invalidate it. Entering Question Bubbles with an unchanged definition reuses the exact candidate without another `/preview` request. Question Bubbles defaults to the full `Print Sheet`, keeps the QR reservation, and offers marker-frame `Engine Aligned` and `Engine Overlay` comparisons without replacing or stretching the paper raster. Browser proof recorded zero extra preview requests across the transition.

## Verification snapshot (2026-08-23)

- Final focused visual-parity backend regression: **4 tests passed / 27 assertions**; broader canonical regression remains recorded above.
- Frontend: **42 tests passed**; production Vite build exits `0` with only pre-existing Svelte accessibility/state warnings.
- Pinned inference characterization: `test_marker_pipeline.py`, `test_layout_verification.py`, and `test_source_rectification.py` exit successfully in the Compose inference image.
- Full backend suite: **554 passed / 2 skipped**; two unrelated setup-readiness tests still expect 8 capability categories while the current application projects 9.
- Strict OpenSpec validation exits `0`.
- Remaining OpenSpec tasks are intentionally blocked, not fabricated complete: old-builder cutover, genuine physical end-to-end proof, and the final browser proof requiring a physically qualified marker profile.
## Verification update (2026-08-24)

- Source adapter matrix: `OmrSourceAdapterTest` now covers HTML, DOCX, PDF, image, and preset adapters converging on the same canonical page boundary contract (7 tests passed / 7 tests).
- Canonical continuity: `OmrCanonicalAuthoringTest` confirms uploaded page ownership survives studio save and marker-profile selection; `OmrCanonicalCompileTest` confirms candidate provisional geometry and immutable promotion.
- Memory boundary: digital no-go evidence is persisted through a per-variant callback, and large raster mutations run in an isolated PHP child with an explicit memory ceiling; the app process no longer retains all aligned/overlay payloads in the matrix.
- Browser proof: uploaded Draft 7 reaches the single keyed Verify & Export panel with no page errors; the digital request reaches the real worker and returns a visible typed `no_go_variant_failed` notice for perspective/rotation/light/blur/glare/low-resolution variants. Compile remains disabled because digital verification did not pass.
- Qualification truth is unchanged: candidate marker profiles remain provisional; no physical evidence, compile, activation, or native immutable download is claimed.
- Adversarial review fixed five load-bearing defects: stale long-running verification commits, provisional→qualified marker geometry promotion, failed-idempotency false success, cross-owner draft/asset reads, and unbounded/leaking raster mutation failures.
- Review regression: **25 backend tests / 155 assertions**, **42 frontend tests**, Vite production build, strict OpenSpec validation, and `git diff --check` pass. Added direct tests for owner-scoped reads, failed-key retry, and rejection of marker geometry changed after materialization.
- Two decisions remain open: evidence-backed no-go expectations/severity for six accepted perturbations, and which of the two in-progress OMR OpenSpecs is authoritative. No code change may manufacture either answer.
- Sidebar regression repaired: a missing close tag had nested the absolute 350 px tool card inside the bottom canvas-controls bar, collapsing it to 12.5 px high at the viewport bottom. Browser proof now measures `[x=210, y=84, width=350, height=902]`, confirms the controls bar no longer contains the sidebar, and reports zero page errors.
- Question Bubbles separation repaired: the three switches are views of one candidate (`Print Sheet` full raster, `Engine Aligned`, `Engine Overlay`). The printed raster never moves. An unlocked guide moves only the recognition origin emitted to the same native `template.json`; locking is editor metadata, persists without invalidating artifacts, and prevents guide movement. A normal guide move keeps the raster mounted and shows one amber “changes saved; refresh diagnostics” status, with no red error. Test & Verify reruns preview (`200`) and clears it. Genuine mapping refusals are typed 422. Browser proof: rose messages `0`, amber statuses `1` while dirty and `0` after verification, canonical raster continuously mounted.
- Recognition Mapping redesign: Sheet Designer and uploaded Draft 7 now render the same translucent MCQ/ID overlay (`7 guides / 670 rings` designed; `1 guide / 80 rings` uploaded), the fixed canonical raster remains underneath, and collision-bound drags stop before an invalid autosave (`0` failed responses). Stage-1-style Single question/Question range cards replace the compressed buttons. `Run recognition test` is separate from `Continue to Verification`; surfaces are `Print Sheet`, `Aligned Check`, and `Recognition Overlay`.
- Verification & Test Capture now exposes `Open printable PDF` with Actual Size instructions, retains device-camera and uploaded-photo paths, and removes normal-staff native-download/client-JSON controls. Scanner/runtime pairing remains signed-instance QR → immutable template version plus capture-batch template/booklet pair; internal `template.json` is automatic, not a staff file-selection burden.
- Redesign regression: **13 backend tests / 69 assertions**, **42 frontend tests**, production build, strict OpenSpec, and diff checks pass. Browser checks report canonical raster present, no rose errors, both source paths equivalent, print/camera/upload present, and native download absent.
- Exact overlay correction: the client no longer reconstructs rows with padding/number labels. Preview now returns one paper-space rectangle per expanded native bubble, derived from the same field blocks used by OMRChecker. Draft 1 proves `100` rings per MCQ25 block and `70` rings for the 7-column × 10-row Examinee ID grid; canvas labels are absent, rose errors are absent, and screenshot `/tmp/omp-sshots-15657b37e647ab8e.webp` shows the rings aligned without covering row/option labels.
- Examinee ID upward-drag blocker removed: Recognition Mapping had a legacy `marginMm + 15` minimum Y clamp that forced sections to ≥30 mm on A4. The uniform minimum is now the normal 15 mm printable margin. Browser proof moved the 7×10 ID guide upward by 10 screen pixels, produced no rose error, then returned it to persisted Y `20`.
- Zoom controls repaired: the toolbar previously mutated a parent `scale` that was never bound into `StudioCanvas`. Browser proof measures the sheet at `405.6×573.3`, Zoom In at `483.6×683.6`, and Zoom Out restored to `405.6×573.3`; `Fit` now describes the action without a false fixed percentage.
- Studio chrome refinement: top utility controls are now Undo/Redo, save state, and Save only. Page registration owns the marker profile explanation and provisional/qualified state; `nexiam.custom` comparison profiles are absent for ordinary sample-profile drafts. The Studio uses semantic theme tokens across workspace/sidebar/inspector/mapping/verification, while the paper remains `rgb(255,255,255)`.
- Responsive/theme browser proof: at 1024px there is no horizontal overflow, Save ends at x `1003.75`, and stage steps collapse to three 28px numbered controls with descriptive tooltips. At desktop the full stage labels return. Dark sidebar/registration compute to the elevated dark card token; printable paper remains white. Screenshot: `/tmp/omp-sshots-15658a536a1f3b73.webp`.
- Final UX regression: **10 authoring tests / 49 assertions**, **43 frontend tests**, production build, strict OpenSpec and diff checks pass. Impeccable reports only the advisory canvas grid, which is intentional on this measurement/editing surface.
- Current Studio PUT path rechecked: a valid Part 1 move returns `200`. An intentionally overlapping Part 2 numeric input is stopped by `validateStudioLayout`, shows `Block "Part_1" overlaps with block "Part_2".`, and emits **no PUT request**, eliminating the repeated browser-console 422 for ordinary invalid edits. Frontend suite is now **43 tests**.
- The former blue “OMR Optical Recognition Grid” row is now a semantic muted Recognition guides explanation with an emerald icon in both themes.
- Error presentation normalized: backend `mapping_invalid` now returns structured `errors[]`; Laravel field-validation maps are flattened; legacy JSON detail is decoded defensively. Recognition Mapping renders one titled bullet list with recovery copy, while the toolbar says only `Save blocked`. The manual Save button now wraps `performSave()` so its MouseEvent cannot become `source_kind`; browser proof shows manual Save `200` with no source-kind error and overlapping input produces no PUT.

## Cut B — template geometry projector and scanner repair (tasks 35.4–35.10, done 2026-08-26)

- **`OmrTemplateGeometryProjector`** (`system/app/Assessment/Omr/OmrTemplateGeometryProjector.php`): the single owner of version-owned page/area/question/option persistence. `project(OmrAnswerSheetTemplateVersion, array $reviewManifest): GeometryProjectionResult` derives pages/areas/questions/options from the review manifest (normalized regions, declared option order 1..N — MCQ4 A–D, MCQ5 A–E, int 0–9), computes a canonical projection hash, replays identical manifests idempotently (`reused=true`, no duplicate rows), and rejects a differing manifest with `geometry_projection_stale`. `currentFor()` throws `geometry_projection_missing`/`geometry_projection_stale` and backs the pair activation/analysis gates.
- **Activation delegation (35.5)**: `ActivateOmrConfiguration` now calls the projector inside its transaction and only validates the pair contract (typed `pair_geometry_coverage_mismatch` for per-area booklet coverage, `pair_option_set_mismatch` for correct options outside the declared set) and links/key-generates booklet questions. Its duplicate `withProjections`/`persistProjections`/`assertConfiguration`/`assertAuthoredQuestions`/`persistBookletQuestion` code is deleted. Key generation cycles the question's DECLARED option set (generalizes the legacy ABCD-only rule to MCQ5/int).
- **Both compile paths project (35.6)**: `OmrCanonicalNativeBundleCompiler::compile` (parametric fieldBlocks branch) and `promoteMaterializedCandidate` (materialized-candidate promotion) both call the projector inside the version-creation transaction, after `review_manifest_json` is stored and before the draft commit; any projection failure rolls back the version and leaves the draft uncompiled (existing catch deletes bundle dirs).
- **`OmrReviewGeometryQuery`** (`system/app/Assessment/Omr/Queries/OmrReviewGeometryQuery.php`): merges booklet correct options with template-owned projected geometry by validated area code + within-area question position — never `template_question_id` links. Throws the four typed failures instead of degrading.
- **Grading repair (35.8)**: `GradingController::omr()` replaces the booklet-question→optional-templateQuestion projection (the `[0,0,1,1]` fallback emission is removed) with `OmrReviewGeometryQuery`; roster/applicant/batch/score props unchanged.
- **Typed analysis blocking (35.9)**: `OmrPinnedSnapshot::pin` asserts a current projection (`geometry_projection_missing`/`geometry_projection_stale`) and reports a missing booklet link as `pair_geometry_coverage_mismatch`; `RunOmrSheetAnalysis` fails runs with the typed code instead of `provider_unavailable`.
- **Tests**: `OmrCanonicalScannerGeometryCharacterizationTest` flipped to the repaired behavior (compile creates one idempotent page/area/question/option set; grading items carry exact projected regions + declared options with no `template_question_id` links). New `OmrTemplateGeometryProjectorTest` (6 tests / 51 assertions): MCQ4/MCQ5/int option completeness + declared order, idempotent identical retry, stale/different-manifest rejection, `currentFor` missing/stale, exact booklet merge (B/C correct options), activation blocking (`pair_option_set_mismatch` leaves no rows/pair), and analysis blocking (`geometry_projection_missing` run failure). Updated fixtures: canonical compile tests now use semantic `LOGIC_Q_NNN` labels (bare `Q_NNN` has no area identity and is rejected); `OmrNativeGeometryTest` expects `projection_source = template_geometry_projection`.
- **Focused verification**: `OmrCanonicalScannerGeometryCharacterizationTest` 2 passed/54 assertions; `OmrTemplateGeometryProjectorTest` 6 passed/51 assertions; `OmrCanonicalCompileTest` 4 passed/24; `OmrConfigurationTest` 5 passed/58; `OmrMultipageTest` 9 passed/98; `OmrHardeningTest|OmrSheetMisalignmentTest|OmrDetectionEnvelopeTest` 31 passed/1493; `OmrProfileReadinessTest|OmrCapturePreflightTest` 10 passed/234; `OmrMarkerBundleTest|OmrConfigurationUsabilityTest` 15 passed/140 (1 skipped); `OmrDigitalProofTest|OmrCanonicalAuthoringTest|OmrCanonicalActivationTest|OmrCanonicalAuthzTest|OmrCanonicalCutoverTest|OmrCanonicalCompositionTest` 20 passed/84; `OmrTemplateAssetOwnershipTest|OmrTestCaptureTest|OmrManualRecoveryTest|OmrBlankInstanceLifecycleTest|OmrBlankPrintChunkTest|OmrNativeGeometryTest` 11 passed/73; `OmrCapturePreflightTest|OmrCapturePolicyTest|OmrDetectionEnvelopeTest|OmrSheetMisalignmentTest` 33 passed/1499; `OmrCanonicalWorkflowBrowserProofTest|OmrCanonicalActivationTest|OmrCapturePolicyTest|OmrNoGoPolicyTableTest` 16 passed/178. No full-suite run; no commit; `git diff --check` clean.
- **Fixture contract note**: scorable labels must now carry the semantic area prefix (`AREA_Q_NNN`) — the label grammar is unchanged from the legacy activation assertion, but it is enforced at compile time (projection) instead of at activation. Templates with grids unbound to an aptitude area fail compile with a clear message before any pair is attempted.

## Shared verification/scanner repair cut — status (tasks 35.1–35.47)

- OpenSpec tasks 35.1–35.47 define the junior-executable shared verification/scanner repair cut. It introduces one deterministic proof plan, candidate/version diagnostic target adapters, durable verification runs, physical challenge packs, one normalized evidence projection, shared capture/evidence Svelte modules, and scanner signed-QR/pair wiring.
- Corrective scanner finding: canonical compile currently persists `review_manifest_json` but does not create the version-owned page/area/question/option rows that grading `Capture.svelte` expects through booklet-question `templateQuestion` links. This can produce missing/default per-item regions/options. `OmrTemplateGeometryProjector` + `OmrReviewGeometryQuery` are stop-gate tasks before claiming scanner per-item evidence works.

### Ownership — sole active OMR implementation owner (35.1, done 2026-08-26)

- This change (`omr-canonical-template-authoring`) is now the **sole active OMR implementation owner**. `omr-profile-test-readiness` implementation work is **paused/read-only**: its content remains untouched and nothing is copied from it; only the pinned worker/bundle/Test-capture evidence is cross-referenced.

### No-go policy table fixture (35.3, done 2026-08-26)

- Added `system/tests/Fixtures/Omr/NoGoPolicyTable.php` and `system/tests/Unit/Assessment/OmrNoGoPolicyTableTest.php`; the table now records fixture-backed clean + six mild exact decided-vector recoveries, severe/partial/missing/wrong marker typed rejection, and four lifecycle application gates.
- `OmrNoGoMatrixRunner` now invokes detection for every image variant; clean/mild pass only on exact expected decided vectors with no extra marked field, while severe/lifecycle variants pass only on typed rejection. Ambiguity remains explicit item evidence and is never treated as correctness.
- 35.43 characterization evidence pins aligned/overlay hashes, ambiguity sets, declared MCQ4/MCQ5/int option cardinality, QR/template mismatch failures, and seven severe typed rejection codes. Recognition thresholds/math and pinned worker behavior remain unchanged.
- Focused no-go/durable run: **11 passed / 188 assertions**; the scanner geometry regression after the projection cleanup: **28 passed / 1,540 assertions**.






## Verification evidence
- Functional browser proof: Candidate Name and Custom Input Box expose separate input regions, Input Type/Shape controls, Component Background control, compact `Layers (2)` list, custom layer selection, and zero page/request errors.
- Frontend suite: **7 files passed, 38 tests passed**.

- Focused Sheet Designer browser proof (Draft 2, `CANONICAL-HTML`):
  - Compiled HTML textarea contains four `omr-fiducial-square` elements and `data-omr-overlay="blank_instance_qr"` with the selected QR size.
  - QR size slider updates the compiled reservation to 34 mm.
  - Undo after adding a component returns `Sheet Components (0)`; redo restores `Sheet Components (1)`.
  - Keyboard undo works after the toolbar path and emits the live “Undid …” status.
  - Upload Document Stage 2 exposes the same QR size control.
- Stage 3 geometry proof: green wrapper height grows from **422.6 px** at Row Pitch 6.8 mm to **731.7 px** at Row Pitch 12 mm; last bubble remains inside the wrapper.
- Marker proof: target and ArUco classes render at all four corner coordinates.
- Selection proof: clicking blank canvas clears the floating inspector.
- Focused OMR PHP suites: **47 passed, 229 assertions**.
- Canonical focused Laravel suite before this hardening: **56 passed, 1 skipped, 261 assertions**.
- Parity command: `php artisan omr:canonical-parity` → **PASSED for all 7 seeded versions**.

## Qualification truth

- Both seeded marker profiles remain `candidate`.
- All supplier/canonical demo drafts remain unqualified and inactive.
- No seeder fabricates `physical_qualified`; qualification remains server-derived from genuine evidence with explicit printer/device identity, measured marker-center distances, and the planned dual-method gates. No manual matrix-pass checkbox is an authority.
- Real physical printer/device/paper acceptance remains open and is the production activation blocker.
## Cut F — Physical challenge capture and derived qualification (35.27–35.31, DONE 2026-08-26; pre-36 historical contract)
- **`CreateOmrPhysicalChallenge`** (`system/app/Assessment/Actions/Omr/Verification/CreateOmrPhysicalChallenge.php`, request `CreateOmrPhysicalChallengeRequest`, route `POST setup/omr/templates/canonical/drafts/{draft}/challenge`): quick/full modes BOTH require the current digital pass (draft stage `digital_verified|compiled` + `verification.status=passed`, typed `digital_pass_required`). Quick rehearsal targets the materialized candidate draft; FULL requires a compiled immutable version target (`full_requires_compiled_version` refusal otherwise). Renders exact printable sheet + separate human shading guide via `OmrPhysicalChallengeRenderer`, stores sheet/guide assets (draft- or version-owned, AD-10 cleanup on failure), persists plan hash/expected-vector hash/page-1 signed calibration-QR payload hash on the challenge row, creates the durable run pinned to the target/plan hashes (`quick_rehearsal → awaiting_print`, `full_qualification → awaiting_capture`) and returns print/guide/status URLs (202).
- **`MarkOmrChallengePrinted`** (`POST verification-runs/{run}/print`): awaiting_print → awaiting_capture + challenge `printed`.
- **`SubmitOmrPhysicalCapture`** (`system/app/Assessment/Actions/Omr/Verification/SubmitOmrPhysicalCapture.php`, request `SubmitOmrPhysicalCaptureRequest`, route `POST verification-runs/{run}/capture`): shared camera/upload action accepting JPEG/PNG/WebP AND scanned PDF (rasterized via the existing bounded `OmrPdfPageRasterizer`; forensic asset keeps the ORIGINAL bytes); enforces source preflight limits (`max_upload_bytes`, `max_pixels_per_page`, `max_pages_per_source`, magic vs declared mime); optional calibration-QR gate — readable QR must be CALIBRATION purpose matching this challenge/page (`qr_purpose_mismatch` for blank-instance QRs, `wrong_challenge`/`qr_signature_invalid` for others), absent QR allowed (camera may fail decode; run pins identity); rebuilds target + plan from the pinned run hashes (stale target fails the run closed `candidate_artifact_stale`/`plan_target_mismatch`); runs `OmrTemplateDiagnosticRunner::verify`; persists forensic/aligned/overlay assets + normalized evidence per attempt (input hash, evidence hash, expected/detected vector hashes, exact vector_match); transitions `analyzing_capture → awaiting_capture|needs_review|passed|failed` — exact recovery + passing marker/dimension/shift gates per page, ALL pages for multi-page challenges; ambiguous/missing answers or failing gates park the run in `needs_review` (human review via `ReviewOmrPhysicalCapture` resolves `needs_review → passed|failed`, `omr.challenge.capture_reviewed`); hard worker/layout failures fail the run with the typed worker code.
- **`RunOmrPhysicalQualification` REPLACED (35.30, AD-7)** (`system/app/Assessment/Actions/Omr/Canonical/RunOmrPhysicalQualification.php` + request + route `POST verification-runs/{run}/qualify`): accepts ONLY a compiled full-qualification run id; derives pass from the run's persisted evidence — every capture row must be `pass` with `vector_match=true` covering every page (`physical_exact_recovery_missing`/`physical_capture_incomplete`), all marker/dimension/shift gates pass (`physical_gates_failed`), compiled version + already-qualified marker profile (`marker_profile_unqualified`), and staff printer/device/paper/measured marker-center mm within `omr.canonical.physical_measurement_tolerance_mm` (1.0) of the pinned paper geometry (`physical_measurement_out_of_tolerance`). Candidate runs / quick rehearsals / non-passed runs get typed refusals. Writes the `physical_qualification` manifest block (run_id, capture hashes, exact_recovery=true) — activation reads the same block. Old manual `outcomes`-based path and `/setup/omr/templates/{version}/verify/physical` route DELETED; frontend (`CanonicalWorkflow.svelte`, `StudioExportVerifyPanel.svelte`) now posts evidence to the run-bound `/verification-runs/{run}/qualify` with NO manual matrix checkbox; `OmrCanonicalWorkflowProjection` exposes the latest passed full-qualification `physical_run_id` per draft.
- **Grading wiring (35.31, AD-8)** (`system/app/Assessment/Actions/Omr/UploadOmrCaptureSheet.php` + `StoreOmrSheetRequest` + `GradingController::storeOmrSheet`): canonical batches (template version has `authoring_manifest`) must resolve their signed blank-instance QR BEFORE the analysis processing runs are constructed — valid `nexiam:blank:*` payloads register the capture (`RegisterOmrBlankInstanceCapture`, instance/template/page checks, `page_already_captured`); calibration-purpose QRs are HARD-rejected (`qr_purpose_mismatch`); absent/unreadable QRs require audited manual recovery (`ResolveOmrBlankInstanceManually`, `instance_resolved_manually`, display code + confirmation, template/page re-check) before recognition — otherwise `qr_undecodable` blocks the upload; `present_invalid` never overrides a bad signature. Legacy batches without an authoring manifest are untouched.
- **Retry support for physical runs**: `OmrVerificationRunService::retry()` resumes physical runs in `awaiting_capture` (attempt+1, same pinned plan, challenge reset to awaiting_capture) instead of `queued`; `RetryOmrTemplateVerification` skips the digital job for physical modes.
- **Schema/service additions**: `OmrTemplateAssetStore::putVersionAsset()` (version-owned run assets); `OmrVerificationRunService::resolveReview()` (the ONLY transition out of terminal `needs_review`); config `omr.canonical.limits.physical_measurement_tolerance_mm`.
- **Tests (35.29/35.30/35.31)**: `system/tests/Feature/Setup/OmrPhysicalChallengeFlowTest.php` (17 tests / 153 assertions — digital-pass gate, sheet/guide assets + QR pinning, full-refusal on uncompiled, print ack, camera/upload equivalence, exact pass + assets, vector mismatch/ambiguous/missing → needs_review + review pass/fail, failing dimension gate, partial page/missing marker hard-fail, wrong-challenge/tampered/blank-purpose QR rejection, repeated capture refusal, multi-page pass, scanned-PDF equivalence, stale-target fail-closed), `system/tests/Feature/Setup/OmrPhysicalQualificationTest.php` (7 tests / 33 assertions — derived qualification writes the manifest + enables activation, candidate/quick/non-passed refusals, reviewed non-exact never qualifies, out-of-tolerance measurements, unqualified marker profile), `system/tests/Feature/Assessment/OmrGradingBlankInstanceWiringTest.php` (7 tests / 75 assertions — valid registration before analysis, calibration hard-reject, absent-QR block + audited manual recovery, present-invalid override refusal, cross-template hard-reject, already-captured refusal, legacy untouched), `OmrCanonicalActivationTest` rewritten for the derived contract. Shared fixtures in `system/tests/Support/PhysicalChallengeHelpers.php` (candidate draft, marker-bearing compiled version + on-disk bundle + print PDF, signed multipart worker fake with the exact marker-centre frame, plan-aware detector fake).
## Cut G — Shared frontend modules without workflow authority (35.32–35.37, DONE 2026-08-26)
- **`OmrRegionCrop.svelte` moved (35.32)** from `Pages/Assessment/Omr/` to `resources/js/Components/Omr/Diagnostics/OmrRegionCrop.svelte`; the only caller (`Capture.svelte`) was updated to the new `@/Components/Omr/Diagnostics/…` import. Lazy aligned-image crop behavior (IntersectionObserver + canvas draw) is preserved byte-for-byte; the `correctOption` prop was renamed to `expectedOption` and tone derivation now flows through the shared pure module (`lib/omrRegionCrop.ts`: `cropBox`, `optionMarkerStyle`, `markerClass`, `stateClassFor`) so declared-option/expected/detected states are independent of grading correctness.
- **`OmrDiagnosticEvidencePanel.svelte` (35.33)**: `Components/Omr/Diagnostics/OmrDiagnosticEvidencePanel.svelte` owns captured/aligned/recognition tabs, gate summary chips, `All | Problems` filter, item and ID crop cards (expected/detected/mean/threshold/shift/hash/score), loading/empty/error states, optional return-to-mapping URL (`?row=<label>` on the first problem item), and external link `actions`. Inputs are normalized evidence + labels/actions only; the panel posts nothing and mutates no domain state. All projection logic lives in the pure module `resources/js/lib/omrDiagnosticEvidence.ts` (`normalizeEvidence` accepts the builder Test-capture response, the canonical `OmrDiagnosticEvidence::normalize()` shape, and the grading scanner review shape; `computeSummary` mirrors the backend summarize formula exactly; `itemProblem`/`filterItems`/`shiftForItem`/`hashesEntries`/`returnLabel`/`mappingUrl` drive the UI).
- **`OmrCaptureInput.svelte` (35.34)**: `Components/Omr/Diagnostics/OmrCaptureInput.svelte` owns the camera lifecycle (getUserMedia, switch camera/facing, viewfinder, snapshot), file picker + drag/drop with MIME/size validation, accepted-type/size copy ("Accepts JPG, PNG, WebP, PDF · up to 25 MB"), preflight display (validated/rejected/scan tones), capture/retry, and exactly ONE `submit(File)` callback (`autoSubmit` toggles immediate submission). Pure decisions live in `resources/js/lib/omrCaptureInput.ts` (`validateFile`, `acceptedCopy`, `supportsGetUserMedia`, `initialCaptureMode` — camera unavailable ⇒ upload fallback, `preflightTone`). No run/grading/qualification/applicant knowledge.
- **Deduplication (35.35)**: `Pages/Setup/OmrConfiguration/Templates/TestCapturePanel.svelte` shrank from 428 to 121 lines — its capture UI, failure alert, gate chips, item-evidence list, marker/shift/bubble-means accordion, and hashes/timings are now `<OmrCaptureInput>` + `<OmrDiagnosticEvidencePanel>`; the `markerBearing` notice and the read-only test-capture POST remain. `Pages/Setup/OmrConfiguration/Canonical/StudioExportVerifyPanel.svelte` shrank from 577 to 350 lines — the dual-input switcher, viewfinder, dropzone, failure alert, and result visualization are replaced by the shared modules (a latent undeclared `activeProofTab` reference in the old proof-image tabs is gone); digital lifecycle, compile, physical qualification, activation, and print-sheet cards are untouched. Obsolete local state/functions/imports deleted (camera state machine, lucide imports, `activeProofTab`).
- **Grading adoption (35.36)**: `Pages/Assessment/Omr/Capture.svelte` keeps all gallery/session/applicant binding/issues/score/confirm orchestration and its identity/name crops, but the Item review card now renders `<OmrDiagnosticEvidencePanel>` fed by a new `reviewEvidence` derived — proposal detection fields merged with `OmrReviewGeometryQuery` projected regions/options (`correct_option_code` as expected), crops sourced from `reviewImageUrl` (the grading image route serves the ALIGNED asset by preference, so per-item crops use the aligned raster + projected option regions exactly as required). The old item table, `itemMark`/`itemScore`/`itemStateLabel`/`itemCropTitle`, and their CSS were deleted; the "Open manual editor" path and per-area score card are retained.
- **Contract tests (35.37)**: `tests/frontend/omr-diagnostic-evidence.test.ts` (13 tests — MCQ4/MCQ5/int declared option sets, expected≠detected ⇒ incorrect + summary math, ambiguous/missing exactly per backend `summarize`, failed-crop null handling, problems filter, hashes/gates ordering, identity expected/detected digits, return-URL mapping, and builder/scanner **identical projection schema + identical items** for the same page), `tests/frontend/omr-region-crop.test.ts` (4 tests — padded/clamped crop box, failed crop for zero/invalid regions, percent marker positions, expected/detected marker tones), `tests/frontend/omr-capture-input.test.ts` (7 tests — MIME/size validation incl. 25 MB cap, camera-unavailable upload fallback, accepted-copy text, preflight tones, snapshot naming). **Focused run: 3 files / 24 tests passed.** All changed `.svelte` files compile clean through `svelte/compiler` (no build run, no full suite).
- Next owner: 35.38–35.41 Cut H Stage-3 checkpoints/polling.
## Cut H — Stage-3 verification experience: checkpoints, polling, gates (35.38–35.41, DONE 2026-08-26; pre-36 historical UI contract)
- **Five visible checkpoints (35.38)** — `resources/js/Pages/Setup/OmrConfiguration/Canonical/StudioExportVerifyPanel.svelte` rebuilt as five ordered checkpoint cards driven by the pure module `resources/js/lib/omrVerificationRun.ts` (`CHECKPOINT_DEFINITIONS` + `deriveCheckpointStates`): Digital engine check → Physical challenge → Capture printed challenge → Evidence review → Qualification. Every card shows purpose, prerequisites (blocked cards), persisted phase/status text from the durable run row, the actual next action, retry/recovery, and completed evidence summary (real exact/ambiguous/missing totals, never a percentage).
- **Real polling with teardown (35.39)** — `createVerificationPoller` (same module): immediate first fetch, fixed bounded cadence (clamped 500–8000 ms via `boundedInterval`), terminal stop on `passed`/`failed`, `stop()` wired to `onDestroy` so navigation/unmount tears down the timer. The UI shows only `phase · variant` and real `done/total` (`progressText`); no client-side percentage is ever synthesized. **Reload/re-login restore is server-backed**: `OmrCanonicalWorkflowProjection::workflowProps()` now returns `verification_run` (latest ACTIVE run: id/mode/status/status_url) and `OmrTemplateVerificationStatus::get()` now returns a `challenge` block (challenge_code/mode/status/print_url/guide_url) — the panel resumes polling the active run on mount and restores challenge print/guide links and evidence URLs from rows only. Both run queries in the projection were also scoped precisely (`where('draft_id')` + `when(compiled) orWhere('template_version_id')`) to fix a latent cross-draft leak in the pre-existing `physical_run_id` lookup.
- **Challenge UX (35.40)** — quick/full mode selector (full disabled until compiled; quick card labelled Rehearsal only), printable challenge sheet + SEPARATE shading guide buttons (window.open of the run's asset routes), grouped expected marks per page, calibration-ID disclaimer ("deterministic digits for THIS challenge only — not a real applicant identity"), Actual Size / no Fit-to-page instruction on every print surface, camera/upload capture via the shared `OmrCaptureInput` (page 1–20 selector; capture source inferred from the camera-snapshot-* filename contract, never a lie), captured/aligned/overlay tabs + gate summary + exact/ambiguous/missing totals + problems-first item list via `OmrDiagnosticEvidencePanel` (new additive props `defaultFilter` and `problemsFirst` — problems sort first in the All list; evidence fed from `capture.summary.evidence` merged with the run's private asset URLs via `evidenceWithCaptureUrls`), review pass/reject with note when `needs_review`, and Return to Recognition Mapping footer. Per-page captured/failed chips show real capture rows.
- **Explicit gates (35.41)** — candidate/quick runs carry a `Rehearsal only` badge on the physical + qualification cards and an amber banner; qualification is only ever DERIVED (measurements + passed full-compiled run id; no manual matrix checkbox; requires a qualified marker profile), and activation stays unavailable (reason shown) until `physical_qualified` is true.
- **Small backend seams (status query + projection)**: `OmrTemplateVerificationStatus::get()` adds `challenge` (sheet/guide asset URLs via the existing private no-store asset route); `OmrCanonicalWorkflowProjection` adds `verification_run` resume info and scopes both run lookups to the draft (or its compiled version). No new tables, no new routes, no schema change.
- **Tests** — `tests/frontend/omr-verification-run.test.ts` (24 tests): five-checkpoint derivation per phase (pending/active/blocked/done incl. retry, awaiting_print, awaiting_capture, needs_review grouped marks, passed full challenge, physical_qualified), gate honesty (Rehearsal only, failed full challenge, activation unavailable, qualified-profile requirement), polling (bounded cadence with fake timers, terminal stop, `stop()` teardown, no-start-without-url, onError, interval clamp, real done/total with no fabricated %), capture helpers (camera/upload source, URL merge, next page). Focused runs: `npx vitest run tests/frontend/omr-verification-run.test.ts` → 24 passed; full frontend suite `npx vitest run` → **11 files / 91 tests passed**; backend regression `php artisan test --filter=OmrVerificationRunTest|OmrVerificationRunStateTest|OmrPhysicalChallengeFlowTest` → **36 passed, 1 skipped (280 assertions)**. All four touched Svelte components compile clean via the Svelte 5 compiler (no new warnings); new TS files typecheck clean under strict tsc. No commit made; no formatter/linter/full build run.

## Cut I — acceptance, cleanup, and handoff (35.42–35.47, 2026-08-26)

### Verified implementation commits
- `94ed448`: policy/Postgres/inference/cleanup
- `e9dae5c`: bounded proof memory + production seeder
- `d884854`: Stage4 + fresh projected pair
- `e5021b1`: streaming signed multipart/live bundle validation
- `e3eb2f0`: isolated verification variants + server signed QR
- `2e355cd`: Docker context exclusion

### 35.42 focused backend evidence
- `OmrNoGoMatrixTest` + `OmrNoGoPolicyTableTest` + `OmrDigitalProofTest`: **11 passed / 188 assertions** after the enforcement flip.
- Scanner geometry regression after removing the optional `templateQuestion` geometry path: `OmrDetectionEnvelopeTest`, `OmrHardeningTest`, `OmrCanonicalScannerGeometryCharacterizationTest`, and `OmrTemplateGeometryProjectorTest`: **28 passed / 1,540 assertions**.
- Backend focused suites: verification 14/105 + state 9, QR 9/18, blank wiring 10/111, capture preflight 5/42, manual 1/12, lifecycle 2/13, multipage 9/98, detector memory 3/17.
- Real PostgreSQL constraint environment (`NEXIAM_TEST_PIN_SQLITE=0`): **71 passed / 691 assertions**; verification-run CHECK constraints, foreign keys, and unique indexes verified against PostgreSQL.

### 35.43 pinned inference characterization & no-go policy
- Runtime policy enforces `pass` only on exact decided vector recovery with no extra marked fields for `clean`, `perspective`, `rotation`, `uneven_light`, `blur`, `glare`, and `low_resolution`.
- Runtime policy requires `typed_rejection` for `partial_page`, `missing_marker`, `wrong_marker`, `wrong_instance`, `superseded_instance`, `duplicate_capture`, and `multipage_order`.
- Mild-glare root cause/fix: the opaque synthetic mask obscured scorable marks, so it was replaced by an alpha-blended fixture (`alpha=96`, 24.4% white reflection; center `0.52w, 0.46h`, size `0.62w, 0.24h`) whose overlap now covers scorable rows; detector math is unchanged. Severe glare remains full-page opaque white (`size 1.3w, 1.3h`) and produces typed `marker_missing` rejection.
- Ambiguity sets committed in fixture (ambiguity remains forensic evidence, never correctness):
  - clean: `[]`
  - perspective: `[]`
  - rotation: `[]`
  - uneven-light: `LOGIC_Q_1..19, LOGIC_Q_20` (19 items in shadowed area)
  - blur: `[]`
  - glare: `[]` (exact answer recovery across all glare-covered questions and applicant digits)
  - low-resolution: `[]`
- Pinned clean/mild aligned SHA-256:
  - `clean=96957ec118715c86ee18d4fe5a09fc5f1164a200df5a40f6c2289c1d4c3a0009`
  - `perspective=9ce3bca04343a3e7a558a8f9486e7a10511e860a22c4a463319e0fa91be5f5ee`
  - `rotation=5d182ae2c6ad0ef59dd969b837fb989d5c2c20d3eaac965b29eeedbeb16adb6b`
  - `uneven_light=3a8ca6c5651fea8aff1d359d817ea164056d329da178c1118c156ec77ea73488`
  - `blur=9ae1f92e66492f456b6357c780bdbfba2e78101f0a2f2655689a66eb22a82f0f`
  - `glare=194374c4b037fbb0c8faa875ea13d8152d9bcce73133a3b715fc93b3236f17ae`
  - `low_resolution=6c4c8c22d95ffdda8d19624b748335beac1a32cc11768cdb09a3a06bdd713d23`
- Pinned clean/mild overlay SHA-256:
  - `clean=86ea86da69ac9e90fc527ebc5e851be66efd9e46f8cc7c8c147729e96af55b40`
  - `perspective=8f21bf4de3ac0512c7d7fa13083fd9ce49c28cb3f336759b3251d91f89c08a6c`
  - `rotation=005f1c7724ab34f424495b8f4c27aedeef1e1bdb53f20bb06b092cbc278288f5`
  - `uneven_light=12926e7707f3a7c1b5d95e4fd41a9c6b463bed3e7813a9aa3d5148d11445722d`
  - `blur=9fecc188cc2f1742cc983f644b3345d5d61e406b108813625647f6f3d1801149`
  - `glare=5c6cf71d2fb046c6125e2ffc59db79ffc498d8f39dba7f5bfb22a9ce8e6d3d04`
  - `low_resolution=bd41d1210379808ffec8836aa1444ff6f950af4993aa51c0ad0ff29f6f3579bb`
- Severe characterization codes: perspective `marker_mismatch`, rotation `marker_mismatch`, uneven-light `sheet_partial`, blur `marker_missing`, glare `marker_missing`, low-resolution `marker_missing`, partial-page `sheet_partial`.

### 35.44 Designed digital proof status and physical blocker (INTENTIONALLY UNCHECKED)
- Designed Draft 1 run21 reached terminal **14/14**; matrix hash `fde0b1e527440763e7caf34590c69e085904c6c13222f0514302bdd256454857`; proof hash `6b10c809836407cc732ff00d592614e3731cf21c5a87ed491fdefe13c2da4a39`.
- Mild-glare capture **159** recorded expected/actual/status `pass` with `vector_match=true`; input hash `926607a75c547482c1d0ca91b751e533f96c19a8cb039a1046d84817d000ae2c`, aligned hash `a34abf89ad2d806e9e0a70760c721c841e243999f52c3811e16c8afa8b94d7ed`, and overlay hash `7ed02e9512319d25e325cba483591a9b32e4992dbc00cad661a1a4964aa41c01`.
- Active UI proof showed the spinner/progressbar at **1/14** (`/tmp/omp-sshots-15677f85c7cc4897.webp`); the terminal state screenshot is `/tmp/omp-sshots-15678029b68c4898.webp`. Physical challenge status is **READY/unlocked**.
- Historical run18 mild-glare mismatch is superseded by run21 after the fixture fix and is not a current blocker.
- Task 35.44 remains unchecked. Remaining prerequisites only:
  1. Actual printed full challenge.
  2. Genuine camera/upload capture.
  3. Recorded printer/device/paper measurements.
  4. Full uploaded-candidate quick capture -> evidence review acceptance, if not already evidenced.

### 35.45 Grading scanner acceptance (DONE 2026-08-26)
- Verified Session 4, Batch 3 with canonical compiled template version `v2` and booklet pair `v2`.
- Signed blank instance 4 `NI-25VNE57TNPSPFMWFV38SA6Q2PH` with QR payload hash `081833bb12c29e17fd75f4764cd4b3159d45ca076b730fd4cd6735ef80cac98e` registered automatically before analysis.
- Sheet 2 / Run 2 processed via OMRChecker: **150 exact / 0 ambiguous / 0 missing** with aligned evidence.
- Audit blank registration uuid `b7e006b4-5758-4f3f-8740-a258dd38ebad`.
- Batch confirmed and 6 OMR scores (ids 25–30) written.
- Screenshot: `/tmp/omp-sshots-1566edb0bd3e7c1e.webp`.
- Correct options are distinct from declared options via `OmrReviewGeometryQuery`, and Problems count is 0.

### 35.46 Architectural cleanup (DONE 2026-08-26)
- `OmrPinnedSnapshot` consumes version-owned `OmrReviewGeometryQuery` projection rows; optional `templateQuestion`/placeholder geometry fallback and eager relations were removed.
- Obsolete `drafts/{draft}/verify/digital` compatibility alias removed after all projection/test callers migrated to `drafts/{draft}/verification-runs`.
- Durable verification comments and capture persistence record clean/mild exact-vector checks plus severe/lifecycle typed rejection; no synchronous HTTP result is assumed.
- Retained compatibility paths: version-scoped `test-capture` endpoint remains for `Templates/TestCapturePanel.svelte`; authenticated immutable native-template endpoint remains for scanner/diagnostic automation.

### 35.47 Final validation, seeder, and handoff (DONE 2026-08-26)
- `OmrCanonicalDemoSeeder` prepares `CANONICAL-HTML` with deterministic digital pass, quick rehearsal run in `awaiting_print`, and printable challenge sheet plus separate guide assets (`CHAL-35A4700001`).
- Vite production build exits 0.
- Vitest final suite: **49 passed / 49 tests**.
- Pinned Python real-worker characterization passes (`test_marker_pipeline.py`, `test_layout_verification.py`, `test_source_rectification.py`, `test_corner_false_positive.py`, `test_item_evidence.py`).
- Strict OpenSpec validation (`openspec validate --strict`) exits 0.
- Git diff check (`git diff --check`) clean.
- Challenge instructions:
  1. Open quick run marked **Rehearsal only**.
  2. Open both printable sheet and separate shading guide via status response URLs.
  3. Print at **100% / Actual Size** (never Fit to page).
  4. Treat candidate captures as rehearsal evidence only. Remaining 35.44 acceptance is an actual printed full challenge, genuine camera/upload capture, recorded printer/device/paper measurements, and full uploaded-candidate quick capture -> evidence review acceptance if not already evidenced.


## Canonical authority and recovery correction cut (2026-08-30)

- **One canonical geometry identity:** `OmrCanonicalGeometryIdentity` hashes the server-normalized `CanonicalSheetDefinition`; `geometry_identity`/`mapping_hash` is a distinct recognition-geometry domain and is never substituted with `definition_hash` or raw client payloads.
- **Mapping authority:** validated `authoring_json.mapping.field_blocks` is primary whenever present. Studio components only derive missing field blocks or receive reconciled visual coordinates; they never rewrite validated labels, options, or physical bubble geometry.
- **Plan compatibility:** existing v1 runs retain their exact v1 seed/replay contract; v2 plans are the only new-plan path and include manifest/config/geometry identity in the seed and target binding.
- **Digital authority and projection:** current digital verification requires the current artifact hash plus the current normalized geometry identity and complete durable evidence. The workflow projection excludes stale digital passes but keeps stale physical runs discoverable so the status endpoint can expose the matching recovery action.
- **Repair versus restart:** a same-target stale renderer with no captures exposes only `repair_reference`/`regenerate_challenge`; a drifted quick draft with no captures exposes only `restart_rehearsal`/`restart_challenge`; any captured evidence is `evidence_immutable` with no mutation action.
- **Locked recovery:** create, regenerate, and restart paths lock the relevant draft/run/challenge rows, re-check target hashes, status, challenge ownership, and evidence under lock, and keep supersession/replacement atomic and idempotent without mutating evidence.
- **Typed errors and lock synchronization:** worker code/detail survives Python → HTTP → preview/save/recovery UI without `[object Object]` or generic-only rendering; technical codes remain expandable, and typed save/preview failures return the latest draft `lock_version` for monotonic client synchronization.
- **Move-away/move-back:** studio invalidation retains prior materialized target history; returning to the exact canonical identity restores the artifact set only when the durable passing verification still validates, while genuine drift starts a new rehearsal.
- **Browser evidence:** authenticated Chromium proof on Draft 1/run 22 (`CANONICAL-PRESET`, `guidance.counselor@nexiam.test` / `password`) showed `awaiting_capture`, attempt 2, challenge `CHAL-A3620EF501`, renderer `v2`, `reference_current=false`, `restart_rehearsal` with reason `target_changed`, `Start new rehearsal` visible, and no `Update sheet` repair action; returning to Recognition Mapping produced no concurrency/conflict banner. The repair route was not advertised for the drifted target.
- **Final focused verification:** backend authority/recovery slice **34 tests / 256 assertions**, plus the earlier focused physical challenge, diagnostic, and worker suites; frontend **127 tests**; Vite production build exited `0`; owned OMR `git diff --check` exited clean. `35.44` remains intentionally unchecked because genuine printed full-challenge/camera-or-upload/measurement evidence is still required.


### CSRF boundary correction (2026-08-30)
- LAN-IP restart `419` was caused by raw OMR fetches preferring stale Inertia `meta[name="csrf-token"]` after session rotation; requests now use the URL-decoded encrypted `XSRF-TOKEN` cookie in Laravel's `X-XSRF-TOKEN` header, with a plain `X-CSRF-TOKEN` fallback only when the cookie is absent.
- Shared cookie-first headers cover OMR Studio, challenge capture, preflight, test capture, blank-instance, and conversion requests; `credentials: 'same-origin'` remains on the restart/capture boundary, and broad OMR CSRF exemptions were removed.
- Focused route regression: **1 test / 8 assertions**; focused frontend regression: **14/14 tests**; `git diff --check` clean. Enhanced LAN browser click was not run because the shared live run 22 currently lacks `restart_rehearsal` recovery state; no shared database reset or mutation was performed.


### One-click stale-artifact recovery correction (2026-08-30)

- A drifted candidate quick rehearsal now follows one executable path: `RestartOmrPhysicalChallenge` invokes the normal `MaterializeOmrCanonicalDraft` with the current draft lock, then starts a durable digital re-verification on the newly materialized artifact. `CreateOmrPhysicalChallenge` retains its `candidate_artifact_stale` guard and is not called until the new digital run has a real passing authority match.
- The stale quick run and challenge are superseded atomically only with the new digital run creation, under draft/run/challenge locks and zero-capture guards. Their rows, assets, and evidence remain historical; materialization or verification-start failure does not claim a quick challenge or mutate evidence.
- The recovery response is idempotently stored in the `Operation` payload (`digital_reverification=true`, pending digital `run_id`/`status_url`, current `lock_version`). Replay returns that same result; the UI switches to the new digital run immediately, keeps quick challenge creation blocked until `passed`, and displays safe typed failure detail with technical code separated.
- Existing v1 plans replay unchanged. The recovery’s newly created digital run uses the v2 plan path. Same-target stale renderer still exposes repair only; superseded target history exposes no retry/restart action.
- Authorized Chromium proof on Draft 1/run 22 confirmed CSRF via the URL-decoded `XSRF-TOKEN` cookie (`X-XSRF-TOKEN`, no `X-CSRF-TOKEN`), `restart_status=200`, no repair action, current-target re-verification UI, and return to Recognition Mapping without a conflict banner. A real authorized current-target smoke reached 14/14 variants but failed the existing `uneven_light` no-go exact-vector gate; the UI correctly kept quick challenge creation blocked and did not report a false success.
- Focused verification for this correction: authority/recovery **11 tests / 100 assertions**; durable run/state **28 passed / 185 assertions, 1 expected PostgreSQL-only skip**; physical challenge flow **30 tests / 252 assertions**; frontend recovery + run **58 tests passed**; Vite build exited `0`; OMR diff check clean. `35.44` remains unchecked because genuine printed full-challenge/capture/measurement evidence is not covered.


### Uneven-light proof and renderer correction (2026-08-30)
- Canonical `OmrManifestBubbleShader` now uses a centered `round(53 * 0.88) = 47px` fill and renderer version `v4`; the strict 53px pixel contract keeps centroid and neighboring-option isolation checks while asserting the rounded 47px footprint.
- `bin/omr-variant.php` normalizes decoded PNGs to truecolor with explicit alpha blending before deterministic transforms. Mild uneven light remains the evidence-backed black ellipse (`center=.64W/.58H`, footprint `.56W/.48H`, alpha `44`); severe variants and worker thresholds were not changed.
- The six-column production regression uses `OmrDigitalProofGenerator` → `OmrNoGoMatrixRunner::runVariant('uneven_light')` with `OmrCheckerDetection` for both detection and layout verification (no fake detector/layout). The 53px `QTYPE_MCQ4` fixture completed **150 exact / 0 ambiguous / 0 missing**, `vector_match=true`, and 150 item-evidence rows; the entry records `bin/omr-variant.php` and renderer `v4` identities.
- Durable digital proof tests continue to assert one hash-matching persisted input asset per capture and declared item evidence without score fields. Direct mounted worker characterization (`docker run --rm -v "$PWD/docker/inference:/app" -w /app --entrypoint python3 nexiam-system-inference test_characterization.py`) passed with `{"status":"ok","expected_items":40}`.
- Focused post-correction evidence: `OmrDigitalProofTest.php` **5 passed / 385 assertions**; `OmrPhysicalChallengeTest.php` **15 passed / 173 assertions**; `OmrNoGoPolicyTableTest.php` **7 passed / 146 assertions**; `OmrGlarePerturbationPixelContractTest.php` **4 passed / 21 assertions**; `git diff --check` clean. Physical qualification and task `35.44` remain unchecked.


### Physical-create replay and Studio polling race correction (2026-08-30)
- Physical challenge create now records the original `run_id`, `challenge_id`, mode, and target binding in the successful `CommandIdempotency` operation. Same-key replay validates those IDs against the original draft/version target and challenge mode; it never guesses from a latest row, and an in-flight same-key request returns a safe `idempotency_in_progress` response.
- A duplicate request for the same current target and physical mode resumes the authoritative existing challenge with HTTP `202`, safe run/challenge/status/print/guide URLs, and available actions. Active digital runs or target-mismatched histories remain typed refusals; latest lookup is explicitly draft/version and mode scoped, including the null compiled-version case.
- Studio challenge responses merge the complete returned run/challenge/action/status projection. Base-prop hydration tracks run identity independently from the active status URL; a monotonic generation prevents an older same-URL fetch or stopped poller from overwriting a newer local run.
- Focused race evidence: `OmrPhysicalChallengeFlowTest.php` **34 passed / 281 assertions** (including duplicate resume, same-key result/mode binding, same-key in-progress, draft isolation, active-digital refusal); `OmrPhysicalChallengeHardeningTest.php` **9 passed / 57 assertions**; frontend OMR suites **68 passed** (`omr-verification-run.test.ts` 48, `studio-refresh-hydration.test.ts` 20); `git diff --check` clean. Live Draft 1 reload showed run 31 quick rehearsal/challenge 10 with guide assets 578–581 and no Create action; physical qualification/task `35.44` remain unchecked.


The completed §35 records above preserve the pre-36 `quick` / `full` implementation as historical evidence. New Stage 3 UI, plans, and persistence follow the method-bound contract in §36 below.

## 36. Approved Stage 3 dual physical assurance and evidence review decision (2026-08-30)

**Implementation status: `PARTIAL — HARDENING APPLIED; FINAL ACCEPTANCE PENDING`.** Persistence/DTO/model hardening for tasks `36.5`, `36.10`, and `36.11` is present, but their checkboxes remain pending until the orchestrator records the complete focused evidence and diff review. This section remains planning authority for later transition, evidence-review, and qualification work. It does not close task `35.44`, qualify a candidate, qualify a marker profile, or claim full Stage 3 implementation. Task `35.44` remains `[ ]`/unchecked.

### 36.1 Founder/user intent and evidence boundary

- Stage 3 is a trustworthy physical-assurance journey, not a checkbox: **Digital check → Physical tests → Capture → Evidence review → Qualification readiness**. The two physical methods are both required for a physical-assurance pass and may be completed in either order.
- Candidate/draft runs are rehearsal-only even when both methods pass. They can prove that the candidate is usable, but they MUST NOT set `physical_qualified`, activate a template, or stand in for final qualification.
- Marker-profile qualification remains the separate, template-independent calibration-artifact workflow. It is never inferred from a template rehearsal or a passing candidate capture. Compile still requires a qualified marker profile.
- The lifecycle invariant remains **digital → marker profile readiness → compile → compiled dual physical tests → qualification → activation**. Final template qualification is post-compile and is bound to the immutable compiled version.
- Final qualification requires both methods rerun against that immutable compiled version, every required page passed, exact recovery and all physical gates passed, printer/device/paper and measurements recorded, and the qualified marker profile already present. No checkbox, inferred pass, or latest-row lookup may qualify a template.

### 36.2 Accepted physical evidence and current blockers

- Live Run 31 is accepted as runtime evidence that the durable history model is needed: the first **landscape** capture failed with `marker_mismatch` and remains retained history; the second **portrait** capture produced a valid four-marker `CropOnMarkers` crop and passed; Run 31 ended `passed`. The earlier failure is not qualification poison and MUST NOT hide or invalidate the later selected passing attempt.
- Run 31 is still rehearsal evidence. It does not complete `35.44`, does not qualify the marker profile, and does not qualify the template.
- Current blockers are explicit: Draft 1 is `digital_verified` but uncompiled; its marker profile is still a candidate; no immutable compiled-version dual-method qualification has been proven; genuine printer/device/paper measurements and the final qualification gates are not recorded; and `35.44` remains unchecked.
- Existing candidate evidence, including a passing portrait capture, MUST remain discoverable as immutable evidence while the UI clearly says `Rehearsal only`. A failed earlier capture MUST NOT poison a later selected pass.

### 36.3 Locked additive persistence and two-method state contract

- The existing `omr_template_verification_runs` row remains the overall durable authority and derives its summary from child rows. Add `omr_template_verification_methods` with unique `(run_id, method)` plus method state, plan/challenge/page summary, and version; add `omr_template_verification_method_pages` with unique `(method_id, page_no)`, required flag, `selected_attempt_id`, page state, and version; extend `omr_physical_challenges` with immutable method and method-bound plan/artifacts; extend `omr_template_verification_captures` with method, attempt number/state, orientation, supersession metadata, and measurement fields plus unique `(run_id, method, page_no, attempt_no)`; and add `omr_template_verification_item_evidence` with unique `(capture_id, item_id)` rows, inline option evidence, and private crop references. These names are fixed; no columns-only or alternate method table is permitted, and no applicant or score foreign key is added.
- Internal method IDs are `pre_shaded` and `hand_shaded`; the user-facing labels are **Pre-shaded test** and **Hand-shaded test**. Do not expose Quick/Full as a user choice; `quick|full` challenge modes and `quick_rehearsal|full_qualification` run-purpose values may remain internal compatibility modes only.
- **Pre-shaded test:** the system fills all mapped answers; staff print the challenge at actual size and capture the physical sheet. Its purpose is printer, paper, camera/scanner, four-marker `CropOnMarkers`, alignment, and full-position recognition coverage.
- **Hand-shaded test:** the system prints a blank challenge sheet with a signed calibration-purpose QR plus concise **Shading instructions**; staff manually shade a distributed sample and capture it. Its purpose is human pencil/pen density, incomplete marks, erasure, and physical capture behavior.
- Default hand-shaded sample is deterministic and target-bound: first, middle, and last item of each of six sections (18 marks), option-balanced across A/B/C/D, plus deterministic calibration marks (calibration-number marks only when a mapped calibration-number grid exists; never a fabricated identity field). Record the medium as **HB/#2 pencil** or **dark black pen**. The sample MUST be derived from the pinned target/plan, never random or client-authored.
- Persisted method lifecycle states are `not_started`, `challenge_ready`, `awaiting_capture`, `analyzing`, `needs_review`, `passed`, and `failed`. User-facing method summary states are `pending`, `printed`, `captured`, `passed`, and `failed`; they are projections only. Underlying durable run phases remain the existing `awaiting_print`, `awaiting_capture`, `analyzing_capture`, `needs_review`, `passed`, and `failed`; the projection MUST NOT create a second progression authority.
- Each method owns its capture status and attempts. Attempt records use `active`, `passed`, `failed`, or `superseded` only. There is no separate skip, ignore, or post-submission removal action, route, button, or reason. A submitted accidental or unusable capture remains a `failed` attempt with a typed safe reason; retry creates a new attempt. A newer valid pass may be selected, while prior attempts remain discoverable under **Earlier attempts**. `selected_attempt_id` points only to a same-method/page `passed` attempt, never to an attempt state named `selected`; failed attempts are never selected and never block a later selected pass. `superseded` means that a previously selected passing attempt was replaced by another explicit passing selection, not a generic ignore path. Selection and supersession require the existing locks, audit, and reason policy.
- A shared camera/upload input is allowed, but the selected method MUST be explicit and persisted on the challenge/capture evidence. A capture submitted for one method MUST never be silently assigned to the other. Before upload submission, the client may cancel local file selection without creating an attempt; after submission, no delete or state-erasing action is available.

### 36.3.1 Persistence implementation evidence (2026-08-31)

- Persistence hardening now includes explicit `method_id` capture ownership, bounded/target-valid legacy backfill, deterministic duplicate-attempt normalization before the unique index, explicit PostgreSQL-only checks/triggers with SQLite model parity, immutable item/capture facts, selected-pointer reverse guards, and bounded DTO sanitization.
- Focused SQLite proof: `OmrCanonicalSchemaConstraintTest.php` + `OmrEvidencePageTest.php` passed (**13 passed, 100 assertions; 1 PostgreSQL-only skip**) and `OmrPhysicalChallengeHardeningTest.php` passed (**9 passed, 71 assertions**).
- Focused PostgreSQL proof used `NEXIAM_TEST_PIN_SQLITE=0 DB_CONNECTION=pgsql`; the schema/DTO command printed `physical_assurance_schema_driver=pgsql` and passed (**14 passed, 110 assertions**). The database trigger inventory includes item-evidence immutability, capture immutability/reverse selection, and deferred selected-pointer validation.
- Earlier persistence counts are historical and must not be read as final §36 acceptance; the task checkboxes remain pending until the orchestrator reruns the full review matrix without a shared database reset.
- Remaining §36 work is intentionally open: coordinator transitions, method-bound challenge/capture orchestration, evidence query/controller/panel, qualification derivation, seeds, and browser proof.

### 36.4 Evidence review, modal, and performance contract

- Preserve the three diagnostic views **Input**, **Aligned**, and **Recognition overlay**. Reuse the shared presentation module `OmrDiagnosticEvidencePanel` plus the planned `OmrDiagnosticEvidenceModal` in canonical authoring and grading scanner workflows; each caller retains its own state, score, confirmation, and review authority.
- The Stage 3 sidebar shows only compact summaries for Pre-shaded test and Hand-shaded test plus **Open evidence**. It must not duplicate the full evidence gallery or expose hashes/renderer codes as normal copy.
- **Open evidence** uses a wide responsive modal: desktop gets the image/evidence layout; tablet gets tabbed views; phone gets a full-screen, read-only presentation where appropriate. Keep focus, keyboard, escape, labels, and reduced-motion behavior accessible.
- Complete evidence remains queryable. Pagination is a read/presentation view and MUST NOT remove, sample, or hide evidence. The authorized immutable read is `OmrEvidenceQuery`; it supports `method`, `capture_id`, `area`, `filter`, `page`, and `per_page`, defaults to `per_page=25`, and bounds it at a maximum of `50`.
- The default grouping is aptitude area in canonical order. For the current six-area, 150-item sheet, one area naturally contains 25 rows. Identity/calibration items are a separate named group. Area navigation shows total counts, mismatch counts, and page counts; **All areas** allows traversal across every item.
- Results have stable order `area_position → question_no → item id`. Filters, including **Mismatches only**, are views only and never alter evidence. Each row represents one item with declared A/B/C/D options inline; detail and crop assets load on demand for the opened row/tab.
- A normal status response MUST NOT contain base64 crops or a 150-item evidence payload. Keep loading, empty, error, retry, pagination, and accessibility states explicit; a cache miss or read error MUST NOT become a false empty state.
- The panel, modal, and query remain presentation/read concerns: no applicant/score mutation fields, no scoring-authority move, no qualification write, and no caller-state mutation.

### 36.4.1 Immutable evidence backend implementation evidence (2026-09-01)

- `OmrEvidenceQuery` is the authorized, bounded read boundary for both `pre_shaded` and `hand_shaded` captures. It resolves the selected method/page attempt, applies stable area/question/item ordering, set-based totals, all-area traversal, mismatch views, 25-row default/50-row maximum pagination, bounded crop metadata eager loading, and provider/byte/score sanitization.
- `OmrEvidenceCache` keys include actor, authority, institution, resource scope, run, method, capture, evidence hash/version, area, filter, page, and per-page size. JSON and hash-addressed private assets use strong ETags and private cache headers; mutable grading projections remain `no-store`.
- Canonical and grading evidence endpoints are registered under the existing OMR capability middleware and repeat capability/resource checks before query, cache, conditional response, or asset reads. Asset responses verify SHA-256 bytes and use safe MIME/content-disposition headers without exposing storage paths.
- Focused proof: `OmrPhysicalEvidenceQueryTest.php` passed (2 tests, 35 assertions), `OmrEvidencePageTest.php` passed (3 tests, 41 assertions), `OmrPhysicalAttemptSelectionTest.php` passed (2 tests, 12 assertions), and the targeted verification status/asset case passed (1 test, 27 assertions). No broad regression suite was run.

### 36.5 Rotation and crop authority

- `OmrQuarterTurnNormalizer` tries exactly the ordered orientations `0`, `90`, `180`, and `270` degrees, returning ordered candidates and diagnostics without crop, detection, or workflow-state writes. A candidate is accepted only when all four markers are valid.
- Existing `OmrLayoutVerificationPort` with its `CropOnMarkers` adapter is the only registration/alignment authority. It requires all four markers and handles small skew or perspective after quarter-turn normalization; it performs registration/alignment only.
- There is no three-marker fallback, Hough crop, arbitrary-angle search, manual crop in ordinary capture, or new external crop library/provider. Do not add a browser crop that can become an authority. Imported supplier borders are not rejected; the corner-pattern false-positive probe must prove they do not register.
- Preserve the existing marker asset/profile identity, marker-center geometry, `fieldBlocks`, recognition thresholds, unsafe-shift gates, response hash/HMAC validation, and immutable evidence chain. Orientation recovery may select a valid quarter-turn candidate, but it may not change recognition math or silently discard failed orientation attempts.

### 36.6 Terminology and interaction copy

- Use: **Pre-shaded test**, **Hand-shaded test**, **Shading instructions**, **Capture**, **Evidence**, and **Qualification**.
- Hide challenge IDs, hashes, and renderer codes from normal UI; retain them under **Technical details** for authorized troubleshooting.
- Remove `(N of 5 complete)`, **Collapse all**, redundant badges, repeated descriptions, and multi-line button copy. Each step has one title, one short sentence, one primary action, and at most one secondary action.
- Compact one-line buttons sit side-by-side on desktop and stack on narrow screens. Copy is human and concise, with little or no em-dash punctuation and no jargon-heavy prose.

### 36.7 Implementation sequence and authority seams

Implement the approved behavior in this order, without moving authority: (1) Digital check; (2) both physical tests, in either order; (3) method-bound Capture; (4) server-paginated Evidence review; (5) Qualification readiness. The candidate rehearsal path stops at readiness and remains non-qualifying. The lifecycle then applies marker profile readiness, compile, and the compiled-version dual-method rerun before qualification and activation.

The shared post-processing design uses deep modules with small interfaces and typed immutable results/value objects. It is a planned reuse seam for canonical physical testing and the grading scanner, not a generic framework:

- `OmrCapturePreflight` enforces MIME, byte, pixel, and page limits only.
- `OmrQuarterTurnNormalizer` tries exactly the four quarter-turns and returns ordered candidates plus diagnostics; it does not crop, detect, or write state.
- `OmrLayoutVerificationPort` with the existing `CropOnMarkers` adapter owns four-marker registration/alignment only, including small skew/perspective after quarter-turn normalization.
- `OmrCaptureAnalysisPipeline` orchestrates preflight → orientation candidates → layout port → the existing diagnostic/detection runner and returns one typed immutable `OmrPreparedCaptureEvidence`; it never mutates workflow state.
- `OmrPhysicalAssuranceCoordinator` is transition-only: it owns method/run/page/attempt transitions, idempotency, locks, audit, and selection, and calls the analysis interface; it contains no GD/OpenCV/threshold code.
- `OmrEvidenceQuery` is the authorized immutable paginated evidence read; it performs no state, score, or qualification write.
- `OmrDiagnosticEvidencePanel` and the planned `OmrDiagnosticEvidenceModal` are shared presentation only. Canonical and grading caller adapters retain their own workflow, scoring, confirmation, and review authority.

Use constructors/dependency injection for these real seams only; do not introduce interfaces for hypothetical variation or a generic workflow framework. Add contract tests for the pipeline and both canonical/grading caller adapters. Cut over progressively without a duplicate pipeline.
Reuse these existing seams rather than introducing parallel implementations:

- `OmrProofPlanner`, `OmrPhysicalChallengeRenderer`, `OmrDigitalProofGenerator`, `OmrTemplateDiagnosticRunner`, `OmrDiagnosticEvidence`, the existing durable `OmrTemplateVerificationRun` row, and the method/challenge/capture/item-evidence rows above.
- `CreateOmrPhysicalChallenge`, `SubmitOmrPhysicalCapture`, `ReviewOmrPhysicalCapture`, `RunOmrPhysicalQualification`, `OmrVerificationRunService`, `OmrTemplateVerificationStatus`, and `OmrCanonicalWorkflowProjection`; preserve CSRF, idempotency, row locks, optimistic `lock_version`, audit, and after-commit seams.
- `OmrCanonicalGeometryIdentity`, the canonical materializer/native bundle and review-manifest path, and validated `mapping.field_blocks`; visual Studio components remain projections and never replace recognition geometry.
- The existing four-marker worker/CropOnMarkers path and marker-calibration artifact/profile qualification flow; no new crop or profile authority.
- Frontend `OmrCaptureInput.svelte`, `OmrDiagnosticEvidencePanel.svelte`, `OmrRegionCrop.svelte`, `omrCaptureInput.ts`, `omrDiagnosticEvidence.ts`, and `omrVerificationRun.ts`. Canonical and grading callers keep workflow/score/review authority while sharing only capture/evidence presentation.

Private cache and resume rules are part of the same read boundary:

- Evidence rows and assets are immutable after capture. Cache paginated projections by institution and authorized scope plus capture/evidence hash or version, area, filter, page, and `per_page`; never key by numeric ID alone.
- HTTP uses private cache semantics and `ETag`/`If-None-Match` for immutable evidence JSON and hash-addressed private images. Never use public/shared cache. Authorization MUST execute before a `304` or asset response.
- Qualification readiness, `selected_attempt_id`, attempt/method state, permissions, and current workflow status are mutable and MUST bypass the cache or version-invalidate it.
- The frontend remembers method, capture, area, filter, page, and open tab in URL query or Inertia remembered state. Refresh restores the view and conditionally refetches; it MUST NOT replay writes.
- Cache miss/error falls back to the database/private storage and never reports a false empty state. Invalidate by immutable version/hash key, not fragile manual deletion. Add query indexes and prevent N+1 reads.
- Measure query count, payload size, and render time against these budgets: status omits 150 item rows and base64; initial sidebar response is bounded; the modal fetches only the first page and active image; subsequent pages/images load on demand.

Quality guardrails are mandatory: single-responsibility/deep-module seams, immutable DTOs, typed failures, fail-closed authorization, temporary-file cleanup, bounded memory, idempotency, optimistic locks, after-commit dispatch, authorization before cache/read, structured logs and metrics without sensitive bytes, contract and adapter tests, query indexes/budgets, and progressive cutover with no duplicate pipeline.

### 36.8 Seed and browser-proof expectations

- Use the Compose runtime and the existing demo reset path; do not use Sail. The baseline commands are:

  ```bash
  docker compose -f system/compose.yaml up -d
  docker compose -f system/compose.yaml exec -T app php artisan migrate:fresh --seed --force
  docker compose -f system/compose.yaml exec -T app php artisan db:seed --class=OmrCanonicalDemoSeeder --force
  ```

- The developer-ready seed MUST expose both method cards and their persisted method/attempt states, including a deterministic non-qualifying rehearsal/history example showing a retained failed attempt and a later selected passing attempt. It MUST never seed `physical_qualified`, a qualified marker profile, an activated template, or pretend that a candidate rehearsal is final qualification. Record any credentials, reset steps, expected starting state, and URLs in the final handoff.
- Browser proof must use the authenticated staff path already recorded above (`guidance.counselor@nexiam.test` / `password`) and the canonical templates index. Prove, without fabricated evidence: digital progress; both method cards; print and **Shading instructions** links; actual-size capture; explicit method persistence; retained failed/later selected-pass history; Input/Aligned/Recognition overlay; aptitude-area navigation and All areas; mismatches-only default and complete paginated evidence; private conditional reads; loading/empty/error/retry/accessibility states; Return to Recognition Mapping; and reload/re-login recovery.
- For candidate rehearsal, browser-prove both a designed and an uploaded candidate through their non-qualifying paths. For final acceptance, browser-prove one immutable compiled full challenge with genuine pre-shaded and hand-shaded physical captures, all required pages, exact four-marker recovery, evidence review, recorded printer/device/paper/measurements, and derived qualification. The browser record MUST retain the first landscape `marker_mismatch` and show that the later portrait pass is the selected progression source.
- No screenshot, seeded row, client-only flag, or passing candidate run may be reported as qualification. If physical hardware or measurements are unavailable, leave `35.44` unchecked and report the precise missing evidence.

### 36.9 Explicit non-goals

- No additional code, migration, route, test, formatter, or new file is introduced by this HANDOFF update; the remaining persistence, evidence-review, and qualification implementation stays pending in the active OpenSpec tasks.
- No new detector, threshold, crop algorithm/provider, external crop library, Hough path, arbitrary-angle search, manual ordinary-capture crop, or three-marker fallback.
- No `fieldBlocks` contract change, recognition/scoring-authority move, applicant/score mutation in diagnostic evidence, generic workflow framework, or replacement of the current lock/idempotency/audit seams.
- No physical deletion, state erasure, or mutation of failed/accidental evidence; no post-submission skip/ignore command; no latest-row guessing; and no replay that changes the original method/target binding.
- No candidate/draft qualification, no marker-profile qualification inferred from a template rehearsal, no compile without a qualified marker profile, and no activation without post-compile dual-method evidence and measurements.
- No normal UI exposure of Quick/Full, challenge IDs, hashes, renderer codes, redundant progress/badge copy, base64 crops, or unbounded item payloads.

### 36.10 Resume instructions for the orchestrator and junior subagents

1. **Orchestrator owns integration:** treat §36 as the approved planning contract; keep proposal, design, spec, tasks §36, and this handoff synchronized with the exact method IDs, labels, state names, sequence, and invariants above. Follow tasks §36 after `35.55`; do not rewrite completed history and do not mark `35.44` complete from Run 31.
2. **Orchestrator assigns named ownership before edits:** (a) the physical-assurance owner implements only coordinator/run/method/page/attempt transitions and persistence; (b) the analysis owner implements only the preflight/orientation/layout/diagnostic pipeline seam; (c) the evidence owner implements only `OmrEvidenceQuery`, pagination, private caching, and modal/panel presentation; (d) canonical and grading caller owners provide adapters while retaining their own state/scoring/review authority; and (e) the seed/browser owner records demo states and proof. Resolve same-file ownership first and prohibit a second pipeline.
3. **Junior subagents:** read the matching legacy page/controller and the existing reusable module before editing; work only in the assigned `system/` slice; do not add a parallel crop/detector/provider or invent state names; preserve CSRF, idempotency, locks, `lock_version`, audit, after-commit behavior, target binding, immutable assets, authorization-before-cache/read, and bounded payloads.
4. **Implementation stop gates:** stop and report the gap if the legacy disposition, FR/BR/story, route/page/state/authz scope, idempotency/lock/audit contract, immutable target/version binding, pagination/cache contract, or focused contract/adapter test is missing. Fail closed on stale targets, unauthorized reads, invalid markers, typed analysis failures, and cache authorization uncertainty; do not substitute a client flag or latest-row lookup.
5. **Evidence stop gate:** prove each observable slice with focused tests or an actual browser interaction, but do not claim qualification from a fake/seeded fixture. Keep full Stage 3 qualification unclosed until the complete compiled physical acceptance is recorded: qualified marker profile; immutable compiled target; both methods; every required page; exact recovery and all physical gates; measurements; retained first failure/later selected pass; evidence review; and durable qualification audit.
6. **Final verifier:** use the Compose reset/seed commands, capture authenticated browser evidence and durable run/capture IDs, verify both methods and the retained first failure/later selected pass, verify area pagination and private conditional reads without replayed writes, then update tasks and handoff only after all `35.44` acceptance evidence exists.


## Section 36 capture-kernel closeout (2026-08-31)

### Cut A characterization evidence (36.1–36.4)

- Physical characterization passed: Flow **36 tests / 551 assertions**, Hardening **9 / 66**, Qualification **12 / 65**, and Verification **15 / 127**. Run 31 retains the first landscape `marker_mismatch` failure and the later portrait four-marker pass; this remains rehearsal evidence only.
- Caller characterization passed the required frontend command: **4 files / 96 tests**, including the retry link/state correction.
- Pinned worker characterization passed all four scripts with status `ok`; seeded-baseline characterization passed **2 tests / 2,321 assertions**. Draft 1 remains `digital_verified` and uncompiled, its marker profile remains a candidate, and no seeded row claims physical qualification.

### Shared capture-analysis kernel evidence (36.6–36.9)

- Shared `OmrCapturePreflight` is read-only and limited to MIME/magic bytes, byte limits, decoded pixel budgets, and page counts; source-ingestion preflight remains separate. `OmrCapturePreflightTest` passed **5 tests / 53 assertions**, the focused kernel command passed **5 / 40**, and markerless grading hardening passed **2 / 16**.
- `OmrQuarterTurnNormalizer` emits exactly ordered `0`, `90`, `180`, `270` candidates, while immutable `OmrPreparedCaptureEvidence` carries the prepared analysis result. Quarter-turn/pipeline coverage passed **7 tests / 30 assertions** with zero risky findings; output-buffer ownership is corrected.
- `OmrLayoutVerificationPort` remains the only layout port and uses the existing four-marker `CropOnMarkers` adapter. PHP adapter evidence passed `OmrLayoutVerificationTest` (**5 / 46**), `OmrDiagnosticContractTest` (**13 / 117**), and pipeline coverage (**2 / 12**), plus canonical port, unsafe-shift, gate, typed-failure, markerless, asset, preflight, and guarded provider-binding cases.
- `OmrCaptureAnalysisPipeline` evaluates the fixed quarter-turn candidates, rejects unsafe block shifts before detection, and returns one immutable prepared-evidence result without workflow, score, qualification, or audit writes. Canonical and marker-bearing grading callers use the shared pipeline; markerless grading intentionally retains the historical direct-detection path.

### Remaining boundary

- Tasks `36.5`, `36.10`, and `36.11` are complete per the isolated PostgreSQL persistence/index acceptance closeout below. Tasks `36.12`–`36.17` are complete; tasks `36.18` onward remain unchecked. Task `35.44` remains `[ ]`; no candidate rehearsal, seeded row, screenshot, or marker calibration evidence qualifies a template.

## Section 36 persistence/index acceptance closeout (2026-08-31)

- Tasks `36.5`, `36.10`, and `36.11` are now complete. The focused harness is `system/bin/omr-physical-assurance-pg-acceptance.sh`; it creates `nexiam_omr_acceptance_<utc>_<random>_<pid>` on the Compose PostgreSQL 16 service (`driver=pgsql`), runs `migrate:fresh --seed --force`, runs the scoped `php vendor/bin/pest --configuration=phpunit.pg.xml` suite, and drops the temporary database in the `EXIT` cleanup trap. No database credentials are printed.
- Final isolated run: **16 tests / 158 assertions passed**. `OmrPreparedCaptureEvidenceTest` + `OmrEvidencePageTest` passed **4 tests**, including immutable property/array attempts, nested provider/URL/bytes sanitization, per-page truncation/rejection, stable ordering, and validation. The PostgreSQL schema test passed **11 tests** with `physical_assurance_schema_driver=pgsql`.
- The acceptance fixture rolled back and replayed the physical-assurance migration tail, inserted valid, corrupt, and ambiguous legacy targets, normalized duplicate attempt numbers deterministically (`1`, `2` by row id), verified corrupt/ambiguous rows were skipped, and confirmed the second backfill left immutable facts and evidence counts unchanged.
- Representative method/page/capture/item rows were inserted, `ANALYZE` was run, and `EXPLAIN (FORMAT JSON, ANALYZE false)` covered method summary, selected page, attempts, area pagination, mismatch pagination, and evidence-hash reads. All locked index names were enumerated; PostgreSQL documented `Seq Scan`/alternative-index choices for tiny selective relations. A 150-item capture was eager-loaded with selected columns in **4 queries** and no N+1 reads.
- The acceptance run fingerprinted shared database `nexiam` read-only before and after: `tables=100`, checksum `af0cf7f6b837e8dbab829539f3751c7ae243fd48385eb50eea72db877106c0bd` both times. Temporary database `nexiam_omr_acceptance_20260831151754_19608_3917498` was dropped successfully.
- Two real PostgreSQL defects found by the harness were corrected: duplicate-attempt normalization now runs before the immutable capture trigger, and the deferred selected-attempt trigger qualifies its method/capture columns to avoid PL/pgSQL variable ambiguity. `35.44` remains `[ ]`; this evidence does not qualify a candidate, marker profile, or template.

## Section 36.12–36.17 coordinator closeout (2026-09-01)

- The coordinator is now the only physical method/page/challenge/capture/selection state writer. It locks `run → method → page → challenge → attempt`, persists immutable active attempts, keeps failures, supports explicit review/selection/replacement, and dispatches analysis after commit. Digital run-phase mutation remains in `OmrVerificationRunService`; status remains a read projection.
- Both method packs are target-bound and idempotently materialized. `pre_shaded` covers all mapped labels; `hand_shaded` uses deterministic first/middle/last samples and requires `hb_2_pencil` or `dark_black_pen`. Candidate runs remain rehearsal-only.
- Explicit submissions carry method/challenge/page and target/plan/vector hashes. The omitted-method path remains a narrow legacy compatibility rule with synchronous exact-pass auto-selection; it cannot satisfy the two-method run gate. Reviewed non-exact evidence preserves analyzer `actual` and requires explicit method/page selection.
- Failed attempts and their private input/evidence assets are append-only. Explicit replacement clears the page pointer, supersedes the prior selected pass with an actor reason, selects the new pass, and audits the atomic change. No post-submit delete/exclude path remains.
- The forward migration `2026_09_01_090000_harden_omr_physical_assurance_capture_trigger.php` repairs active-finalization/selected-pointer target identity and narrows the legacy variant unique index to digital rows on both PostgreSQL and SQLite. Deployed `2026_08_31_090005_add_omr_physical_assurance_constraints.php` is unchanged.
- Final affected Compose characterization: **175 passed / 2 skipped / 2,730 assertions** across Flow, Hardening, Qualification, Verification, authorization, status, pipeline, diagnostic, schema, selection, planner, and DTO/action suites. The dedicated selection contract covers failed retention, explicit selection, replacement, idempotency, and the dual-method reverse ordering.
- Final isolated PostgreSQL acceptance: **17 tests / 161 assertions passed**, including concurrent attempt reservation, migration replay, immutable/reverse guards, indexes, query plans, and bounded eager loading. Fresh shared database fingerprint was unchanged before/after: `tables=100`, checksum `6a7665287c098594ff710c7804570f44bd46387afcbac35c1b36133f4a4bba7a`; temporary database was dropped.
- Physical hardware acceptance matrix and compiled real-photo qualification remain outstanding; task `35.44` and tasks `36.22` onward remain `[ ]`.

## Section 36.18–36.21 deterministic plans and printable artifacts (2026-09-01)

- `OmrProofPlan` now carries a server-derived expected-vector hash, required page count, method-bound sample manifest, and hand-medium declaration; plan hashes include these immutable bindings and round-trip through `fromArray`.
- `pre_shaded` retains every mapped answer and signed calibration-number marks when an identity grid exists. `hand_shaded` deterministically selects first/middle/last items from each aptitude area, yields the six-area 18-mark sample, balances A/B/C/D within one, and leaves unselected answer labels blank.
- Physical rendering now keeps hand-shaded answer bubbles blank while retaining all markers, signed calibration QR/display code, exact-size PDF output, and `v4`/`FILL_RATIO=0.88`. Its separate guide is titled **Shading instructions**, states the 18-mark sample, medium choices, A/B/C/D distribution, calibration-only identity disclaimer, and plan/vector/page metadata.
- Challenge creation, method-owned status projections, prepare-print, and pre-capture regeneration preserve method/target/plan/vector/page-manifest/asset hashes; each method exposes only its own sheet and guide assets. Capture comparison rejects unexpected marks outside the positive vector and persists area/position item evidence for later reads.
- Focused evidence: `OmrProofPlanTest` **8 / 150 assertions passed**; `OmrPhysicalChallengeTest` **16 / 328**; selected challenge-flow contracts **3 / 274**; `OmrPhysicalChallengeHardeningTest` **9 / 71**; changed helper PHP lint passed. No commit was made.
## Recognition pitch normalization regression (2026-09-02)

- `omrStudioGeometry.ts` now owns the effective recognition bubble diameter and X/Y center-to-center pitch, enforcing the native minimum (`4.5 mm + 1.26 mm = 5.76 mm`) for persisted and edited values.
- Sheet Designer components, StudioCanvas guides/bubbles, Studio section state, native mapping emission, and the Studio save payload all consume the same effective geometry; persisted `4.8 mm`/`5.2 mm` row pitches normalize visibly on load and before save.
- Focused frontend proof: `tests/frontend/omr-components.test.ts` + `tests/frontend/studio-geometry-alignment.test.ts` passed (**27 tests**), including a real Svelte stage transition save assertion and safe-pitch/origin coverage.
- Browser proof on seeded 150-item Draft 13 after `npm run build`: Designer rendered 70 Examinee Number bubbles; after clicking `Recognition Mapping`, the same 70 native guide bubbles rendered with no alert errors and verified-copy status. Screen-space pitch was `11.11499/11.11501 px` before and `11.11505/11.11501 px` after (horizontal/vertical); bubble extents were `75.37964 × 108.72469 px` before and `75.36749 × 108.72469 px` after. The page-space first origin is the same component origin plus the locked ID offset (`+6.4/+14.0 mm`); the sub-pixel screen offset is only the stage canvas recentering.

## Current-target stale physical-run regression (2026-09-02)

- `OmrCanonicalWorkflowProjection` now projects only runs bound to the current draft artifact plus normalized geometry identity, or the current compiled version ID. The unscoped physical fallback is removed, and `physical_run_id` uses the same current-target binding.
- Workflow and status payloads expose explicit `target_current`, `target_stale`, and `digital_verification_current` fields. `OmrPhysicalQualificationDeriver` uses `CurrentOmrDigitalVerification` for draft-target digital authority and immutable compiled-version verification hashes; stale legacy draft verification JSON cannot recreate a digital pass.
- Frontend `omrVerificationRun.ts` requires explicit digital/mapping authority, ignores stale run payloads in checkpoint derivation, and prevents stale physical runs from marking Digital, Physical, Capture, Evidence, or Qualification complete. Status hydration also refuses to promote a stale digital response.
- Focused backend regression `OmrDigitalVerificationAuthorityTest.php --filter='omits stale physical run'`: **1 test / 9 assertions passed**. It uses a valid materialized canonical target, passed `pre_shaded` and `hand_shaded` method/page selections, then drifts the draft artifact; workflow projection omits the run and physical ID, while the historical status remains available with `target_stale=true`, four retained captures, both selected method pages, and `digital_verification_current=false`.
- Focused frontend `npm test -- --run tests/frontend/omr-verification-run.test.ts`: **49 tests passed**. The full authority file was not run because unrelated foundation seeding currently fails on the Compose image's missing GD extension.
- Authenticated Chromium reload of Draft 13 (`/setup/omr/templates/canonical/drafts/13`) showed `1 Digital engine check READY`, `2 Physical challenge BLOCKED`, and checkpoints 3–5 blocked. Direct historical `GET /setup/omr/templates/verification-runs/18` returned HTTP 200 with run 18, `target_current=false`, `target_stale=true`, `digital_verification_current=false`, four retained evidence rows, and both passed method cards with one selected page each. No database reset or mutation was used.

## Orientation candidate transport defect repair & live scan forensics (2026-09-03)

- **Root cause resolution (`OmrQuarterTurnNormalizer`)**:
  - Replaced unconditionally uncompressed/PNG raster encoding for non-0° orientations with bounded, format-aware encoding.
  - JPEG uploads (e.g. 12MP 4000×3000 phone camera captures) now encode rotated quarter-turn candidates as high-quality JPEG (`jpegQuality=92`), shrinking candidate sizes from 11.35 MiB to ~2.41–2.45 MiB per candidate and reducing 4-candidate generation time from >30s (timeout) to ~520ms.
  - In-memory PNG candidates that exceed `$maxCandidateBytes` (10 MiB) fall back to high-quality JPEG (`quality=95`) to guarantee worker transport compatibility without mutating raw storage assets.
  - Added explicit candidate byte bounds check (`<= 10 MiB`) before candidate emission.
- **Pipeline error categorization (`OmrCaptureAnalysisPipeline` & `OmrCheckerDetection`)**:
  - Transport/infrastructure errors (`multipart_part_too_large`, `worker_http_413`, `worker_unavailable`, `worker_timeout`, `worker_busy`, etc.) are now explicitly categorized and reported directly when visual layout inspection cannot occur, never masking as `marker_missing` / "All four required alignment markers were not detected."
  - Layout verification results distinguish visual evidence (`marker_mismatch`, `sheet_partial`, `sheet_misaligned`, `marker_missing`) and preserve specific provider detail messages.
- **Live Draft 13 / Run 21 pre-shaded scan forensics (Asset 308 & Asset 307)**:
  - Reprocessed stored scan asset 308 (4000×3000 JPEG, EXIF orientation 6) and asset 307 through the repaired pipeline against `challenge13` pre-shaded candidate target.
  - All 4 quarter turns (0°, 90°, 180°, 270°) are now successfully delivered to the OMR inference worker without transport rejections.
  - Exact provider gate and marker scores from CropOnMarkers:
    - **Orientation 0° (upright portrait)**: Strong marker detection in 3 quadrants (`all_max_t = 0.8516`). Quad 1, Quad 2, Quad 4 scored > 0.85. Quad 3 (bottom-left) scored `max_t = 0.28877` (under `min_matching_threshold = 0.30`) due to physical lighting/shadow/contrast in the camera photo. Classifier reported `sheet_partial` ("Three of four corner markers were found — part of the sheet is out of frame or covered.").
    - **Orientation 180°**: Strong global peak (`all_max_t = 0.8495`), Quad 2 scored `max_t = 0.2936 < 0.30` (inverted bottom-left marker).
    - **Orientations 90° & 270°**: Sideways raster with weak cross-correlation (`all_max_t ≈ 0.300–0.305`), reported `marker_mismatch`.
    - Overall pipeline failure accurately reports `marker_mismatch` / `sheet_partial` with full candidate diagnostic records in `orientationDiagnostics`, without transport masking.
- **Focused test evidence**:
  - `system/tests/Unit/Assessment/OmrQuarterTurnNormalizerTest.php`: **9 passed / 53 assertions** (includes 12MP JPEG within size budget, rotation clarity/contrast, PNG over-budget JPEG fallback, and size budget enforcement).
  - `system/tests/Feature/Assessment/OmrCaptureAnalysisPipelineContractTest.php`: **5 passed / 27 assertions** (includes 4-orientation winner detection, missing marker fail-closed, transport 413 elevation, worker unavailable elevation, and sheet_partial preservation).
  - `php -l` syntax check passed for all touched files with 0 errors.
- Scoped OMR `git diff --check` passed with no whitespace errors.

## Shared evidence viewer corrective closeout (2026-09-05)

- Draft 13/run 49 exposed two semantic defects without changing immutable evidence: expected-null positions outside the 18-mark hand-shaded rehearsal vector were counted and displayed as problems, while persisted scalar rows with `state=match` and equal expected/detected values were normalized as non-exact. The shared query now excludes untested rows from mismatch totals and filters, and the frontend labels them **Not tested** / **Not part of this rehearsal**. The run checkpoint summary now counts declared expected marks rather than all evidence rows.
- The grading adapter now projects persisted `correct_option_code` as expected evidence and derives `match`/`mismatch` from expected versus detected values. Canonical and grading callers continue to use `OmrEvidenceQuery`, `OmrDiagnosticEvidencePanel`, `OmrDiagnosticEvidenceModal`, and `OmrRegionCrop`; no caller-specific viewer was added.
- When immutable evidence has `crop_rect` but no dedicated crop asset, each row uses the private aligned page plus server geometry. The aligned-page crop wrapper has no placeholder minimum height, preventing thin row regions from shifting to adjacent content. Dedicated crop and unavailable states retain their existing behavior.
- The modal portals to `document.body`, fills `100dvh × 100vw`, owns one bounded scroll region, and preserves focus/Escape/body-scroll handling. The viewer has mounted labelled tab panels with `aria-selected`, lazy active images, sticky Previous/numbered/Next server pagination, and neutral untested rows.
- Focused proof: Compose Pest **6 tests / 94 assertions** (`OmrPhysicalEvidenceQueryTest`, `OmrEvidencePageTest`); Vitest **17/17** shared evidence, **10/10** physical assurance, and **52/52** verification-run tests; Compose Pint passed; Vite production build passed. Independent layout and semantics audits found no remaining defect in the corrected paths.
- Authenticated Chromium on Draft 13 opened both selected captures. The pre-shaded modal measured exactly the `1440 × 1000` viewport, was a direct body child, showed `164 items · 0 mismatches`, rendered **Expected A · Detected A · match**, exposed pages `1–7`, and loaded aligned-image row crops without unavailable errors. Page 2 returned the next server slice. The hand-shaded modal showed `164 items · 0 mismatches`; unexercised rows displayed **Expected Not tested · Detected — · Not part of this rehearsal**.
- Run 49 is currently `passed` with both method pages selected because an earlier automated verification replay submitted and selected hand-shaded attempt 5/capture 389 while diagnosing the retained photo. The immutable history is intentionally preserved; no reset, deletion, or qualification was performed. A staff operator may use **Retake** to append their own manual hand-shaded capture. Draft 13 remains a candidate/quick rehearsal and cannot satisfy `35.44` or `36.37`.

## Stage-3 Escape deselection (2026-09-27)

- Escape clears the selected Stage-3 section set and sets its inspector target to none. Existing Escape priority remains: active drag, plotting, or auto-grid interaction is cancelled first; repeated Escape keydowns are ignored so holding Escape cannot also deselect the section. Text inputs, textareas, and contenteditable controls keep their keyboard guard; a focused select can still clear the section selection.
- `StudioBubblePanel` now uses only the indexed active section. A cleared index no longer falls back to `sections[0]`, so the item area/number editor, tilt controls, and item actions disappear until a section is selected again.
- Focused regression `cd system && npm run test -- tests/frontend/studio-tactile-mapping.test.ts`: **19 tests passed**. `npm run build` succeeded with existing Svelte warnings and the large-chunk warning.
- Authenticated Chromium proof on Draft 1: selected `Part_1` (`GENERAL · Q1–25`), changed the plot target to `VERBAL`, then pressed Escape while the Aptitude Area select was focused. The canvas selection cleared, the item inspector disappeared, `Part_1` remained `GENERAL · Q1–25`, and the plot button remained `VERBAL · Q1`. The selection/target interaction emitted no requests and browser errors remained empty. The draft was restored to Verification & Dry Run through the normal stage controls; section geometry was not changed.
- No seeder or reset ran. Staff login: `guidance.counselor@nexiam.test` / `password`. Start runtime with `docker compose -f system/compose.yaml up -d`. The shared destructive clean reset is `docker compose -f system/compose.yaml exec -T app php artisan migrate:fresh --seed --force` (do not run during another session); the idempotent OMR seed is `docker compose -f system/compose.yaml exec -T app php artisan db:seed --class=OmrCanonicalDemoSeeder --force`.
- Expected start: open `CANONICAL-HTML` (the stable code in `CanonicalOmrFixture`) from the canonical list at Recognition Mapping. Its fixture contains one Examinee Number grid and six 25-question blocks (157 responses total); the numeric draft id varies. The shared browser proof used Draft 1.
- URLs: canonical list `http://localhost:18000/setup/exam-materials/answer-sheets`; browser-proof draft `http://localhost:18000/setup/exam-materials/answer-sheets/1/edit`.

## Dual-mode identity, plain-language Stage 3, and Review Modal modernization (2026-09-30)

- **Dual-mode Applicant Number identity (Stage 2)**:
  - Independent toggles for Shaded Grid (0–9 bubble matrix) and Handwritten Write-in Box.
  - Interactive draggable/resizable amber box on canvas for authoring handwritten student ID regions in physical mm (`x_mm`, `y_mm`, `w_mm`, `h_mm`).
  - Native bundle compiler projects distinct `applicant_number` and `applicant_number_write_in` normalized `[0, 1]` coordinates into `identity_regions_json`.
  - Validation allows `bubbles_and_write_in`, `bubbles_only`, and `write_in_only` without `identity_method_conflict`.
- **Stage 3 Plain-Language Modernization**:
  - Primary action button updated to "Lock Version for Physical Testing" with plain-language subtext.
  - Uploaded pre-printed sheet guidance explains testing on genuine supplier paper.
  - `OmrPhysicalChallengeRenderer::renderGuide()` made public; uploaded pre-printed sheet challenges store structured 6-section `guide_json` so modal renders complete bubble marking instructions.
- **Review Modal Modernization**:
  - **Examinee ID Header Card**: displays cropped image of the student's handwritten Applicant Number box directly above/alongside the machine-detected bubble digit boxes.
  - **Aptitude Section Dividers & Prefixes**: full-width divider bars separate each subject section in the queue (`LOGIC — 25 items`, `VERBAL — 25 items`), and item rows display `LOGIC · Q1`, `VERBAL · Q1`.
  - **Area Filter Dropdown**: queue toolbar exposes complete `groups` catalog (`All areas`, `LOGIC`, `VERBAL`, `QUANT`, `SPATIAL`, `MEMORY`, `LANGUAGE`) with automatic page clamping.
  - **Read-Only Physical Verification**: physical test modal sets `reviewable={false}`, hiding item-level "Mark"/"Edit" buttons while retaining capture-level "Request recapture" / "Done reviewing". Row clicks inspect/highlight on canvas.
- **Template Discard Lifecycle & Audit Protection**:
  - Uncompiled authoring drafts without test history can be cleanly discarded with one click.
  - Drafts with verification runs or compiled versions are protected by PostgreSQL `restrictOnDelete()` audit constraints; Discard button is cleanly hidden when ineligible.
- **Developer Seed & Verification Reference**:
  - Login: `guidance.counselor@nexiam.test` / `password`
  - Runtime: `docker compose -f system/compose.yaml up -d`
  - Reset/Seed: `docker compose -f system/compose.yaml exec -T app php artisan foundation:reset --force --no-interaction && docker compose -f system/compose.yaml exec -T app php artisan db:seed --class=Database\\Seeders\\OmrDiagnosticDemoSeeder --no-interaction`
  - Live proof URL: `http://localhost:18000/setup/exam-materials/answer-sheets/16/edit` (Draft #16 / Version #11).
