# OMR Evidence Visual Review Handoff

## Authority and disposition

Legacy disposition: **REWRITE**. Legacy OMR screens establish proposal/manual-review vocabulary only; they do not define an authoritative item-level review surface. Greenfield Sheet Builder Verify & Export and grading capture remain the integration hosts. Machine evidence, expected truth, human review, effective answer, and raw/qualification outcomes are separate records and projections.

This change implements FR-041 and NFR-041 under GF-10, GF-11 REQ-VS-010/032, GF-18, GF-20, GF-21, and GF-22. It carries forward archived `nexi-omr` OMR-3/4/6/7/8/10/15/18/20/21/24/26 as evidence crosswalks, not implementation authority.

`omr-physical-qualification-ux` remains authoritative for the unfinished real printer/device corpus gate. Generated diagnostics and Quick Rehearsal in this change cannot mark physical qualification complete.

## Staff login

- Email: `guidance.counselor@nexiam.test`
- Password: `password`
- Decision authority: `CapabilityCatalog::GUIDANCE_SCORING_OMR` (`guidance.scoring.omr`) plus host resource scope. `grading.omr.review` remains legacy vocabulary only; no legacy role middleware is used.

## Recreate the demo state

From the repository root:

```bash
docker compose -f system/compose.yaml up -d app queue omr-verification-worker scheduler postgres inference mailpit
docker compose -f system/compose.yaml exec -T app php artisan foundation:reset --force
docker compose -f system/compose.yaml exec -T app php artisan db:seed --class=OmrCanonicalDemoSeeder --no-interaction
```

Expected starting state: the canonical OMR demo draft and grading scanner session are clickable. Both hosts contain deterministic clean-match, mismatch, blank, ambiguous-with-expected, ambiguous-without-expected, unreadable, and stale-reviewed examples. Review history is append-only; resetting and reseeding is the supported way to recreate a clean local state.

## Feature URLs

- Sheet Builder Studio, Draft 1: `http://localhost:18000/setup/omr/templates/canonical/drafts/1`
- Grading OMR Scanner, Session 1: `http://localhost:18000/grading/sessions/1/omr`

IDs are seed-local. If a reset produces different IDs, open the canonical-template list and grading-session list rather than treating these URLs as stable production identifiers.

The dedicated `omr-verification-worker` service is required for Digital Test runs. New and legacy queued digital runs project the fixed 14-variant denominator; an unclaimed run is shown as waiting rather than active `0 / 0` progress.

HTML-authored drafts use one Sheet Designer stage. Persisted legacy HTML stage `2` values normalize to stage `1`, where the component palette, layout controls, marker profile, and four generated fiducials are visible together. The content margin is restored independently from four staff-adjustable fiducial insets; changing Top/Right/Bottom/Left persists through the marker-profile authority boundary and invalidates stale canonical/digital artifacts. The selected scanner profile still owns marker shape and matching configuration—arbitrary visual marker patterns are never offered. Upload-authored drafts retain the separate page-registration stage with the same inset controls.

Sheet Designer now owns Recognition Mapping input as a strict derivation rather than retaining the previous stage’s local sections. Any Stage 1 component, layout, QR, or fiducial edit immediately clears the stale raster/canonical preview and derives the next mapping from the current component tree, including an empty mapping when the rebuilt sheet contains no recognition components. Moving forward no longer requires first navigating backward through the raster-reset warning to clear ghost Stage 2 state.

Verification state now follows the same invalidation boundary: rebuilding or editing Sheet Designer clears the prior digital pass and physical run from the live Stage 3 panel, and the successful studio-save response refreshes the draft stage. Restart recovery also accepts the intentionally advertised zero-capture `failed` rehearsal state; it preserves terminal evidence bindings and `finished_at`, supersedes the old challenge transactionally, and starts current-target digital re-verification instead of failing with `challenge_restart_claim_failed`.

Sheet Designer persistence now validates and retains the complete studio payload rather than retaining only `marginMm`. Placed visual components (including header, candidate name, room/seat, and recognition grids), sections, generated HTML, overlay settings, palette state, and editor geometry now survive the Stage 1 save and feed `CanonicalSheetDefinition::visualComponents` for Recognition Mapping and Verification/Test rendering. Draft 1’s already-persisted row predates this repair and contains no `studio.components`; those discarded values cannot be reconstructed from the database.

Sheet Designer and canonical rendering now preserve staff-entered casing for document headers, input labels, instruction labels, signatures, and examinee-number titles. The examinee-number matrix uses one unnumbered rectangular write-in box above each column; only the vertical bubble rows carry `0`–`9` labels. Focused proof: `OmrCanonicalCompositionTest.php` passed 4 tests/17 assertions and `studio-geometry-alignment.test.ts` passed 7 tests. Live browser inspection was attempted, but the harness browser daemon was unavailable; no browser-proof claim is made.

Physical continuation recovery is authoritative and single-path: stale challenges expose only repair/restart, a restarted digital run must pass against the current target before either physical method is enabled, and prepare-print, regenerate, and print acknowledgement all fail closed when the target, plan, or digital verification is stale. Status hydration adopts action-returned run URLs immediately and aborts after five seconds rather than leaving the interface indefinitely at “Restoring verification status…”. Compose smoke proof repaired Draft 1 through the normal marker-profile boundary, passed digital run 6, created physical run 7, and acknowledged both method-bound challenges (`hand_shaded` challenge 4 and `pre_shaded` challenge 5); the final run state was `awaiting_capture`.

Verification now presents four checkpoints: Digital Engine Check, Physical Tests, Evidence Review, and Qualification. Physical Tests owns preparation and capture together, ordered as `1. Pre-shaded` then `2. Hand-shaded`. Both method cards remain visible and independently stateful, while an explicit selection exposes exactly one capture/upload surface at a time. Submission replaces that surface with an eight-step vertical pipeline driven only by polled server phases: upload received, image validation, orientation/markers, layout verification, mark detection, expected-answer comparison, evidence persistence, and terminal pass/retake. Refresh preserves method-scoped phase and safe failure detail; a failed page stops at its real phase and exposes the child-page retake action without blocking the sibling method. Non-actionable immutable-evidence metadata no longer hides the cards, and the former separate Capture Printed Challenge checkpoint remains removed. Focused proof: physical frontend contracts passed 9 tests, the method-independence backend file passed 13 tests/89 assertions, its refresh-specific case passed 1 test/18 assertions, Pint passed, and the production build passed. The unrelated pre-existing zero-mismatch evidence-filter test still fails when the complete frontend file is run. Live browser inspection was attempted but the harness browser daemon remained unavailable.

Physical Tests sidebar guidance is compact by default. The calibration-ID disclaimer and method-order explanation now live under the keyboard-accessible `Physical test information` disclosure; each method’s purpose and marking instructions live under `About this method`. Method identity, page state, upload, the live pipeline, failure detail, and retake remain directly visible. Focused proof passed 5 tests; the production build passed. Capture 75 diagnosis found a complete 4000×3000 JPEG with all four printed bullseyes visibly present, but roughly 16% perspective taper, a curled left edge, uneven lighting, and nearby background clutter. The engine’s portrait candidates detected only three markers (`sheet_partial`); the 90°/270° candidates found none (`marker_mismatch`). That evidence established the need to prefer the actionable partial-sheet diagnosis over weaker rotated mismatches.

Physical analysis feedback now keeps the eight-step lineup compact and places a deterministic current-activity sentence directly below it, keyed only to the latest polled backend phase. Terminal failures render outside the lineup with a bounded explanation, the worker observation, a catalog-owned recommended fix, child-page retake, and collapsed technical identifiers. Mixed rotated candidates now prefer a `sheet_partial` observation over weaker `marker_mismatch` candidates, matching the actionable three-of-four-marker diagnosis from capture 75. Pre-shaded and hand-shaded guide actions open the shared in-app dialog; guide PDF open/download controls and guide-URL dependencies were removed. Focused proof passed 23 backend tests/144 assertions plus five targeted frontend tests; Pint and the production build passed. Live surface inspection was attempted, but the shared browser daemon was unavailable, so no new browser-proof claim is made.

## Canonical preview registration repair

Persisted canonical previews now reconstruct the exact native mapping guides from the pinned artifact template and pixel insets instead of returning an empty guide list after reload. Fresh diagnostic preview and persisted workflow projection share `OmrCanonicalMappingGuideGeometry`, preserving native integer bubble and row pitches.

The Sheet Builder canvas now uses the A4 paper dimensions as the coordinate surface and draws the paper and recognition bounds with non-layout-consuming outlines, so the raster and guides do not diverge by the former border thickness.

Focused proof:

```bash
docker compose -f system/compose.yaml exec -T app php artisan test --compact tests/Feature/Setup/OmrCanonicalAuthoringTest.php --filter='workflow projection derives nonempty native mapping guides'
cd system && npm test -- --run tests/frontend/studio-geometry-alignment.test.ts && npm run build
```

Results: persisted-guide regression **1 test passed, 9 assertions**; focused studio geometry **7 tests passed**; production build passed. Live Draft 1 browser proof at 153% measured first/middle/last question deltas of approximately `-0.96/-0.96/-0.95px`, with cumulative pitch drift reduced from approximately `4.66px` to `0.01px`.

## Implementation contract

- Provider envelope: `omr.detection.v3`. It emits ordered `observed_options`, per-option `option_observations`, and typed `issue_codes`. Expected/correct answers remain forbidden at the detector boundary. Historical candidate-incomplete payloads are labeled `legacy_evidence_limited`.
- Review store: `omr_item_review_revisions`; exactly one of `verification_item_evidence_id` and `capture_sheet_id` is present. PostgreSQL checks enforce decision shape, foreign keys use restricted deletion, parent/item/revision indexes are unique, and triggers reject updates and deletes.
- Review decisions: `confirm_machine`, `set_option`, `blank`, and `unresolved`. Required overrides use structured reason codes and bounded notes.
- Command boundary: `RecordOmrItemReviewDecision` locks the parent, re-resolves server-owned item context, checks expected parent/item versions and machine-evidence hash, appends one revision, increments the parent version, and records an idempotent receipt.
- Idempotency command: `omr.item_review.record`. Audit event: `omr.item_review_recorded`.
- Query contract: `OmrEvidenceQuery` returns named `machine`, `expected`, `review`, `effective`, `geometry`, `provenance`, and `issues` sections. Filters are `all`, `mismatch`, `needs_review`, and `reviewed`; page size is bounded to 50.
- Effective grading: `GradingOmrEffectiveAnswerProjector` derives item answers and area/total scores from current evidence, current review revisions, and pinned booklet keys. Client aggregate score overrides and generic item-issue bypasses are rejected. Unresolved or stale items block commit.
- Diagnostic reporting: deterministic scenario manifests and capture transforms preserve manifest/profile/geometry/renderer identities and artifact hashes. Redacted reports retain outcome hashes while excluding private storage paths, applicant data, and free-text review notes.
- Scenario/report hashes are target-derived, not global constants. Obtain the manifest hash from the generated report; `report_hash` is the SHA-256 of the canonical redacted report payload.


## Seeded evidence states

Both hosts receive deterministic `omr-evidence-visual-review` v1 examples: `clean_match`, `mismatch`, `blank`, `ambiguous_with_expected`, `ambiguous_without_expected`, `unreadable`, and `stale_reviewed`. Verification labels are `PROFILE_VERBAL_Q_001` through `_007`; grading item keys are `PROFILE_VERBAL_Q_1` through `_7`. Stale examples are real append-only review revisions whose reviewed evidence hash no longer matches current machine evidence.

## Verification evidence

The integrated backend command passed:

```bash
docker compose -f system/compose.yaml exec -T app php artisan test --compact \
  tests/Feature/Assessment/OmrDetectionEnvelopeTest.php \
  tests/Feature/Assessment/OmrItemReviewEndpointTest.php \
  tests/Feature/Assessment/OmrEffectiveAnswerProjectionTest.php \
  tests/Feature/Setup/OmrPhysicalEvidenceQueryTest.php
```

Result: **47 tests passed, 2,348 assertions**.

Database constraints were run in two bounded groups because the complete file exceeds the harness command timeout:

```bash
docker compose -f system/compose.yaml exec -T app php artisan test --compact tests/Feature/Assessment/OmrItemReviewDatabaseConstraintTest.php --filter='exclusive|integrity|uniqueness'
docker compose -f system/compose.yaml exec -T app php artisan test --compact tests/Feature/Assessment/OmrItemReviewDatabaseConstraintTest.php --filter='foreign|append|latest'
```

Results: **3 tests/54 assertions** and **3 tests/41 assertions**.

Diagnostic report/transform proof:

```bash
docker compose -f system/compose.yaml exec -T app php artisan test --compact \
  tests/Feature/Assessment/OmrDiagnosticReportServiceTest.php \
  tests/Unit/Assessment/OmrDiagnosticCaptureTransformPipelineTest.php
```

Result: **8 tests passed, 130 assertions**.

Frontend proof:

```bash
cd system
npm test -- --run tests/frontend/omr-diagnostic-evidence.test.ts tests/frontend/omr-region-crop.test.ts tests/frontend/omr-physical-assurance.test.ts
npm run build
```

Focused unit result: **3 files passed, 75 tests**. The production build passed. Playwright exercised Sheet Builder and grading at 1440×1000 and 768×1000 with no horizontal overflow or runtime page errors. The Builder warning is now an opaque readable layer, topbar controls remain visible, and canvas controls no longer collide with the Nexi button. Camera-unavailable console messages in grading are expected in the headless environment and the upload fallback remained visible. The full zoom/keyboard/corner-item interaction matrix remains open under task 7.8.

Evidence pagination measured **20 SQL queries** for both 25-row and 50-row pages on cold cache, demonstrating a bounded count independent of page size. On the seeded 150-item grading sheet, headless Chromium opened the 25-row workbench in 1.58 seconds at 771 DOM nodes, changed to 50 rows in 1.52 seconds at 1,031 DOM nodes, and retained zero horizontal overflow. The run exposed and fixed missing reactive declarations for `activeReviewPage` and `reviewReady`; the repeated run had no page error.

Compose runtime proof used the seeded grading capture, appended decisions for ambiguous/unreadable/stale items through `RecordOmrItemReviewDecision`, reviewed the sheet, and confirmed the batch. Final persisted state was `sheet=committed`, `batch=confirmed`, with five immutable item-review revisions and six OMR score records. A synchronized two-process PostgreSQL race against one parent yielded one successful append and one `omr_review_parent_version_stale`; separate-sheet save behavior remains covered by the focused action tests.

Final hardening reruns: the full review endpoint file passed **15 tests/210 assertions**; the canonical seeder file passed **2 tests/2,345 assertions**; the combined review-action/hardening run passed 16 tests before exposing one corrupt-ciphertext 500, and the repaired fail-closed asset case then passed **1 test/17 assertions**. Pint passed after the PHP repairs. PHP LSP diagnostics were unavailable because this workspace has no PHP language server.

## Physical gate and remaining evidence

- Generated diagnostic behavior is not physical qualification.
- No approved 48-positive/12-adversarial real printer/device corpus report is recorded by this change.
- Pilot/production clearance remains **NOT GRANTED**.
- Keep `omr-physical-qualification-ux` task 11.13 open.
- Remaining release evidence: complete zoom/keyboard/corner-item Playwright coverage, physical corpus qualification, and founder/human checkpoint.

## Retained Physical Evidence Dimension Repair (2026-09-06)

- Physical capture analysis retained authoritative aligned/overlay dimensions but omitted them from immutable asset metadata. New role-scoped evidence assets persist width/height, and migration `2026_09_06_134147_backfill_omr_evidence_asset_dimensions` backfills retained captures without weakening shared viewer validation.
- Retained run 9/capture 76 now projects aligned asset `2292×3320`. Authenticated Chromium reported 25 `ready` crop recipes, loaded item crops with machine-fill and expected-ring SVG layers, and no `missing-asset-dimensions`.
- Focused persistence proof passed **1 test / 26 assertions**; Pint and the production Vite build passed. Production physical qualification remains blocked on the required real printer/device corpus.

## Evidence Projection Cache Invalidation Repair (2026-09-06)

- Evidence responses were cached only by capture evidence hash/version, even though aligned/overlay asset metadata is part of the projected representation. A retained dimension repair could therefore leave both the application cache and browser conditional cache serving stale `missing_asset_dimensions`.
- The application cache now includes a digest of the projected input/aligned/overlay asset identities, hashes, and metadata. HTTP ETags are derived from the complete `OmrEvidencePage` representation, so metadata-only repairs return `200` with a new ETag while unchanged responses retain `304`.
- Focused regression proof passed **1 test / 19 assertions** and Pint passed. Authenticated Chromium on Draft 1/run 9/capture 76 received `200` with a new representation ETag, then `304` conditionally; all 25 crops were ready, row-cropped overlays rendered, `missing_asset_dimensions` was absent, and there were zero page/console errors.

## Printed Bubble Registration for Evidence Overlays (2026-09-06)

- Diagnosis separated the renderer from the source geometry: CSS image positioning and SVG transforms agreed within subpixel tolerance, while capture 76's pinned nominal option rectangles drifted across the physically rectified raster. Browser measurements showed a **5.51 DOM-pixel median / 7.14 maximum** displacement before correction.
- The inference worker now performs bounded, answer-independent local registration against all printed bubble-ring edges in each item after global marker rectification. One shared PHP projector validates the worker's pixel rectangles against aligned-image bounds, binds them by native label/option, normalizes them, and supplies both physical diagnostic and no-go evidence paths; weak, ambiguous, invalid, missing, or unrecognized geometry retains the pinned manifest region.
- Synthetic filled/blank/fallback registration proof passed **4 tests**; layout-verification proof passed **18 checks**. The PHP diagnostic and no-go suites passed **18 tests / 275 assertions**; Pint passed. Registration processed all 150 retained capture-76 question rows in **850 ms** without fallback.
- Authenticated retake capture 78 passed with 150/150 question-vector matches and remained unselected. Across 72 bubbles in 18 top/middle/bottom items spanning all six columns, printed-ring/overlay displacement improved to **1.61 DOM-pixel median / 5 maximum**; all 164 crops rendered, evidence returned `200`, and browser/page errors were zero. Captures 77 and 78 are verification history only; selected attempt 2 remains unchanged.

## Option-level Registration and Hybrid Sheet Review (2026-09-07)

- Capture 76 is immutable and was not retroactively reprocessed. It retains its historical `selected_at`, but the explicit verification retake cleared the method-page's current selection as designed. Its remaining overlay error established that one shared translation per row could not correct local option-to-option print/capture displacement.
- The inference worker now keeps the answer-independent row registration gate, then uniquely matches printed circles inside the accepted row and refines each option center independently while preserving option size. Incomplete, ambiguous, weak, or excessive corrections retain the pinned geometry.
- `OmrEvidenceQuery` now returns a bounded `sheet_map`: at most 500 lightweight mapped items, page dimensions/hash, machine/expected state, option rectangles, geometry hash, and evidence version. The shared workbench renders one aligned full-sheet image and one page-coordinate SVG as the primary surface; the selected crop/detail and issue rail derive from the same item geometry. Detailed review rows remain server-paginated at 25/50 and query count remains 20.
- Focused proof: **5 worker checks**, backend **14 tests / 199 assertions**, frontend **35 tests**, Pint, production Vite build, and Impeccable detector with **0 findings**. The successful retained-photo replay is capture **80 / attempt 6**: `pass`, `vector_match=true`, 150 mapped rows, aligned asset 217 at `2292×3320`, and overlay asset 218. Capture 80 remains unaccepted; verification issued no review, acceptance, or attempt-selection write.
- Capture 79 / attempt 5 remains immutable failed history. Its first cold-worker replay stopped before alignment with `sheet_partial` after the rectifier timeout; the warm retry produced capture 80. This failed attempt does not constitute evidence for the registration change.
- Authenticated Chromium opened capture 80 at 1440×1000 and 768×1000. The aligned surface had viewBox `0 0 2292 3320`, one full-sheet raster, 150 selectable item groups, 600 geometry rings, and working Geometry/Machine/Expected, zoom, fit, and tab controls. Representative top/middle/bottom samples across all six columns measured **0 native-pixel median / 1.41 maximum** printed-ring displacement (about **0 / 0.67 DOM pixels** at fit). The selected-item crop showed machine/expected truth with zero evidence-unavailable reasons after provenance propagation.
- Final pagination is normal document flow rather than a sticky overlay; measured intersection with the full-sheet SVG is false. Narrow mode had no page-level horizontal overflow; the calibration tab row remains intentionally horizontally scrollable. Final browser session recorded zero page, console, or failed-request errors and issued no review, acceptance, or attempt-selection writes.

## Transient Verification Status Recovery (2026-09-07)

- Diagnosis reproduced the reported unavailable state without a persistent backend failure: hydration succeeded, one status poll returned `503`, the following poll returned a valid run, and the interface retained `status_unavailable`. The run-9 endpoint was otherwise healthy in ten uncached checks (`1.04–2.87 s`), so the five-second hydration timeout was not changed.
- Successful hydration and polling now clear only a prior `status_unavailable` failure. Capture, validation, and review failures remain untouched. The capture input remains intentionally gated to `awaiting_capture`; at this verification point run 9 was `needs_review` with capture 80 awaiting acceptance or an explicit retake. The later post-retake section records the current selected state.
- The regression test failed before the repair and passed afterward. Focused capture-availability proof passed **3 tests**, and the production Vite build passed. Authenticated Chromium then injected one run-9 `503`, delayed the next successful poll, observed the banner transition `absent → present → absent` without a reload, and finished on Physical Tests / pre-shaded `needs_review`.

## Post-retake Capture Acceptance Repair (2026-09-07)

- Run 9 contains seven immutable pre-shaded attempts, not seven user submissions: captures 77–80 were created during the registration/evidence verification work recorded above; capture 81 is the staff retake reported afterward. Capture 81 passed with the same run, method, challenge, page, target, plan, and expected-vector bindings.
- Both failed capture-81 selections reached the coordinator with current `page_version=22`; their operation-ledger error was `replacement_reason_required`. Retake had correctly cleared the method-page `selected_attempt_id`, but selection incorrectly fell back to capture 76's historical `selected_at` and treated the new current selection as a replacement.
- `selected_attempt_id` is again the sole current-selection authority. A post-retake passing capture may be accepted without free text; selecting a different capture while the page still points to a current passing attempt continues to require a reason and atomically supersede that current attempt.
- Focused proof passed **2 endpoint tests / 15 assertions**, the explicit-current-replacement gate passed **1 test / 7 assertions**, frontend first/replacement acceptance passed **2 tests**, Pint passed, and the production Vite build passed. Authenticated Chromium accepted capture **81 / attempt 7** with HTTP `200`; page 1 and the pre-shaded method are now `passed`, `selected_attempt_id=81`, `page_version=23`, and the audit reason is `staff_confirmed_exact_pass`.

## Accepted-state Status Payload Repair (2026-09-07)

- After capture 81 was accepted, the status endpoint still embedded each physical capture's complete diagnostic summary in both top-level `evidence[]` and `methods[].attempts[]`. Run 9 therefore returned **39,173,837 bytes**. Under slower delivery/parsing this exceeded the five-second hydration guard, surfaced `status_unavailable`, and left only the lightweight initial page projection, which has no attempt history.
- Physical status rows now retain capture IDs, attempt numbers/states, failures, hashes, selection/supersession metadata, and asset URLs while setting their inline `summary` to `null`. Complete item geometry, crops, overlays, and machine/expected evidence remain immutable and available from the dedicated bounded evidence endpoint; no capture or item evidence was deleted or rewritten.
- A realistic oversized-summary regression failed at **2,038,123 bytes** before the repair and passed below the **262,144-byte** contract afterward. Live run 9 dropped from **39,173,837** to **70,503 bytes**, returned HTTP `200` in 1.36 seconds, cleared the unavailable banner, restored selected attempt 7 plus attempts 1–6, and produced no page errors.

## Selected-attempt History Distillation (2026-09-07)

- Once a page has selected passing evidence, alternative passes no longer render as a stack of acceptance cards and replacement inputs. The selected attempt remains primary; all retained attempts move behind the native `Attempt history` disclosure with evidence inspection intact.
- `Use this pass` opens one inline replacement form for the chosen alternative. Cancel and successful submission clear the candidate and reason; first acceptance on an unselected page remains unchanged and note-free.
- Focused first-acceptance/replacement proof passed **2 tests**; the Impeccable detector reported zero findings and the production Vite build passed. Final browser acceptance is intentionally left to the user.

## Prospective Diagnostic Guide and Review UX (2026-09-07)

- Existing Draft 1 sheets, guides, hashes, captures, and evidence remain immutable. The new `quick_rehearsal_v2` scenario manifest and guide schema apply only to newly created challenges.
- New pre-shaded quick challenges render the bounded scenario candidates instead of 18 ordinary dark expected answers. New hand-shaded guides bind the same 18 sampled rows to explicit dark, faint, partial, off-center, overfilled, crossed, erased, smudged, stray, mismatch, expected-blank, double, triple, unreadable, and between-bubble instructions. Unlisted rows are explicitly identified as intentionally unkeyed controls with no expected answer.
- The shared Sheet Builder/grading evidence workbench retains the accurate zoomable full-sheet SVG and issue rail, moves confidence into selected-item context, labels unkeyed rows `No expected answer`, uses plain decisions (`Use detected answer`, `Choose answer`, `Mark blank`, `Leave unresolved`), and keeps structured reasons plus explicit save semantics. Sheet Builder now uses the existing append-only verification item-review endpoint from the same modal.
- Physical Tests hands off only after both required methods have analyzed evidence. When Evidence Review becomes active, an action-open Physical Tests checkpoint collapses automatically; staff may still reopen it manually.
- Focused proof: diagnostic manifest/guide **5 tests / 225 assertions**, physical status guide **1 test / 52 assertions**, frontend evidence/checkpoint **94 tests**, Pint, production Vite build, and Impeccable detector **0 findings**. Authenticated Draft 1 visual proof showed Physical Tests collapsed/done and Evidence Review expanded/in progress with pre-shaded `passed` and hand-shaded `needs_review`; no retained evidence was mutated.
- Evidence Review checkpoint cards now expose only `Reviewed`/`Not reviewed` state and one `Review` entry point. Test completion and recapture decisions live inside the evidence modal, whose full-sheet workbench uses a sticky 70/30 sheet/review rail on desktop and naturally stacks into one column on mobile.

## Identity and Recorded-field Review (2026-09-07)

- Identity columns now reuse the pinned review-manifest option rectangles used by answer bubbles. Retained captures reconstruct missing option rectangles at read time without rewriting immutable evidence; new captures persist the option rectangles, observed classification, and detector confidence.
- Duplicate `Calibration` evidence rows are no longer written and retained calibration rows are excluded from navigation, totals, filters, and review lists. The calibration challenge remains internal proof-plan evidence.
- The Identity view presents the detected examinee ID as one editable value and preserves expandable per-digit crop, bubble, decision, and history controls. Saving a whole-ID correction records only changed digits through the existing append-only, evidence-hash-bound item-review path.
- Configured `candidate_name`, `birthdate`, `room_seat`, `custom_input`, and `signature` components appear as aligned image crops when present. They are explicitly image-only and never OCR/transcribed.
- **Soon, regular scanner only:** if automatic examinee-ID matching fails, add a capability-authorized applicant/attempt search and explicit match workflow. Do not infer a person from name, birthdate, room/seat, signature, or other untranscribed crops; this workflow is intentionally not implemented in the template-verification harness.

## Evidence Workbench Distillation and Review Completion Repair (2026-09-08)

- Retained run 9 exposed a lifecycle mismatch: hand-shaded capture 82 was already an eligible `passed` attempt while its method page still required explicit selection. The modal sent `Done reviewing` to the failed-attempt review endpoint, which rejected it as `verification_capture_review_invalid` and the controller leaked that expected domain conflict as HTTP 500.
- The host now routes completion of an already-passed attempt through the existing method/page selection command. The review endpoint also renders domain conflicts as typed HTTP 409 JSON instead of an internal-server error. Failed attempts retain the separate review endpoint and immutable evidence semantics.
- The shared modal now follows one linear task flow: stable examinee/document summary, dominant sheet canvas, and one review rail. Identity summary comes from the bounded sheet map so filters and pagination cannot hide the detected value; Identity focus exposes rectangular digit cells, whole-ID correction, and collapsed per-digit bubble crops.
- Normal canvas controls are `Raw`, `Stencil`, and `Markings`. Raw shows captured input without interpretive layers. Stencil uses expected-option geometry to black out non-expected bubbles and refuses disclosure during blind review. Markings shows machine classifications and expected rings. The former Recognition tab and independent Geometry/Machine/Expected switches are absent from the normal workbench.
- Item rows select the sheet directly and expose one inline `Edit` surface with one explicit save. The duplicate selected-item Review button and repeated Item evidence card list were removed. Capture completion is named `Done reviewing`; recapture remains secondary.
- Desktop retains a canvas-first 70/30 split. Mobile uses a full-height modal, compact fixed completion footer, normal-flow canvas, and a bounded 27-dvh review dock after the canvas so the queue cannot cover the sheet.
- Focused backend proof: `OmrPhysicalChallengeFlowTest --filter='an expected-vector mismatch parks the run in needs_review'` passed 1 test/25 assertions, including the typed repeated-review conflict. Frontend proof: targeted ESLint and Prettier passed, the production Vite build passed, the Impeccable detector reported zero findings, and authenticated 1440×1000 plus 390×844 inspection found zero page overflow, no Calibration/Review item/Item evidence duplication, stable ID `3426000`, and only Raw/Stencil/Markings.

## Ticket Metadata and Adaptive Review Dock (2026-09-08)

- The shared Sheet Builder/grading workbench now exposes only `All` and `Needs review`; legacy part grouping and page-size/report controls are absent. The compact ticket separates sheet-native Examinee ID and Answer Sheet No. from host-supplied applicant, session, schedule, room/seat, and score context. Sheet Builder labels its deterministic values as simulated, while production context remains outside immutable diagnostic evidence.
- `Raw`, `Stencil`, and `Markings` drive both the full-sheet canvas and every queue crop from the same mode-specific image source. Unreviewed blank, ambiguous, unreadable, low-confidence, and unresolved rows use `Mark`; definite or resolved/reviewed rows use `Edit`. Stable `item_id` keys now bind sheet selection and grading review URLs, and selecting a mapped sheet item opens its editor directly. Existing evidence-bound review persistence is unchanged.
- Desktop uses an approximately 64/36 sheet/queue split. At 390×844 the collapsed review dock measured exactly 46 px and rendered only its filters, three modes, and expand control; a downward scroll gesture expanded it to 438.88 px (52dvh), collapsed the ticket to one line, and exposed the sticky queue header and rows. The reverse gesture restored the compact state.
- Focused ESLint, Prettier, the production Vite build, and the Impeccable detector passed. Authenticated Chromium at 1440×1000 measured zero modal overflow, a 488.69 px review rail beside the canvas, no `PART_1`–`PART_6` labels, synchronized raw/stencil/markings crop states, and working optional identity/document crop disclosure. At 390×844, Raw canvas and queue crops resolved the same input asset, and mapped Q1 opened `Edit Q1` directly. The required founder/human checkpoint and physical printer/device corpus remain open.

## Three-checkpoint Verification Distillation (2026-09-08)

- Verify & Export now ends with Evidence Review: `Digital engine check → Physical tests → Evidence review`. The former visible Qualification checkpoint, printer/device measurement form, and activation button were removed from this candidate-rehearsal interface.
- This is a presentation cut only. Candidate/Quick Rehearsal evidence remains non-qualifying, and the existing backend full-qualification and activation commands continue to reject missing or ineligible production evidence.
- Draft 1 remains the sole working sample. No reset, seed, save, review mutation, qualification command, or activation command was issued during this change.
- Focused frontend proof passed **6 tests** across the three-step rail, qualified-data presentation, and refresh hydration; targeted ESLint and Prettier passed, the production Vite build passed, and the Impeccable detector reported zero findings.
- Authenticated Chromium verified exactly three checkpoints at 1440×1000 and 390×844 with no Qualification copy, measurement fields, activation action, or mobile horizontal overflow. The post-check Draft 1 snapshot exactly matched the pre-check values: `digital_verified`, lock version `501`, no compiled version, marker profile `1`, updated `2026-09-07 20:46:39`.

## Completed Verification Exit (2026-09-08)

- When Digital engine check, Physical tests, and Evidence review are all done, the verifier now shows `Finish & return to OMR Configuration`. The destination is `/setup/omr`, the current broad hub for answer-sheet templates, question booklets, and active scanning pairs.
- The action is navigation only. It does not save, compile, qualify, activate, or mutate retained Draft 1 evidence. Incomplete verification continues to show only the backward Recognition Mapping action.
- The longer-term Setup IA plan remains `docs/omr-unified-lifecycle-and-ingestion-master-plan.md`: human-facing Answer Sheets, Booklets, Keys, and Exam Kits move to `/setup/exam-materials`; machine calibration moves to `/setup/omr-engine`. That plan originated in commit `68208bc` on the exam-monitoring line and is already present on both `feature/exam-monitoring-offline` and `master`.
- Focused navigation proof passed **3 tests** (completed exit, incomplete backward action, no activation), targeted ESLint passed, the production Vite build passed, and the Impeccable detector reported zero findings. Authenticated Chromium on the reported `10.22.25.201:18000` surface rendered the completion action against three `Done` checkpoints and navigated to `/setup/omr`; the post-navigation Draft 1 row remained `digital_verified`, uncompiled, and bound to marker profile `1` at its current user-produced lock version `502`.
