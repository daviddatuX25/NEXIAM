## 1. Contract Baseline

- [x] 1.1 Search version-specific Laravel, Inertia, Svelte, validation, queue, and testing documentation before implementation; inspect the existing canonical-authoring physical-assurance contract and matching legacy/current page shape.
- [x] 1.2 Add focused Pest coverage for mixed method states, aggregate run status precedence, aggregate progress, child-failure `finished_at`, and sibling-method continuation.
- [x] 1.3 Add focused Pest coverage for passing-unselected evidence, first acceptance without free text, replacement-reason enforcement, optimistic page-version conflicts, and idempotent replay.
- [x] 1.4 Add focused Pest coverage for route-bound capture ownership across run, method, page, target, plan, and expected-vector mismatches.
- [x] 1.5 Add focused coverage for one-active-analysis-per-run, double submission, retry during analysis, and stale-tab conflict behavior.

## 2. Aggregate Lifecycle Authority

- [x] 2.1 Introduce one private physical-run aggregate derivation in `OmrPhysicalAssuranceCoordinator` covering run-wide failure, dual-method completion, active analysis, actionable print/capture/retry, and review precedence.
- [x] 2.2 Replace every physical challenge, print, capture-completion, failure, review, selection, retry, and invalidation parent-status write with the aggregate derivation.
- [x] 2.3 Count `progress_total` and `progress_done` across required pages of both methods; reserve parent error fields and `finished_at` for aggregate terminal outcomes.
- [x] 2.4 Re-derive eligible historical physical runs whose parent was incorrectly failed by an ordinary child attempt while preserving true run-wide terminal failures and immutable child evidence.
- [x] 2.5 Keep one active capture analysis per run under the existing lock/compare-and-swap discipline and return typed conflicts for concurrent submissions.

## 3. Evidence Acceptance and Route Identity

- [x] 3.1 Remove body `capture_id` validation from `SelectOmrPhysicalAttemptRequest`; retain route-bound capture as the sole identity.
- [x] 3.2 Make the request reason nullable and enforce it in the selection action only when replacing an existing selected pass.
- [x] 3.3 Validate route capture ownership and all run/method/page/target/plan/vector bindings before selection, returning typed non-leaking conflicts.
- [x] 3.4 Keep clean analysis as a passing-unselected attempt and project its page/method as reviewable rather than silently selecting it or presenting it as a fresh-capture state.
- [x] 3.5 Implement first acceptance with structured reason `staff_confirmed_exact_pass`, optional note, actor, timestamp, page-version check, idempotency, audit, and aggregate re-derivation.
- [x] 3.6 Preserve atomic supersession and mandatory written reason for replacement of an existing selected pass.

## 4. Truthful Worker Progress

- [x] 4.1 Define stable backend phase codes for `queued`, `preflight`, `orientation`, `layout_verification`, `recognition`, `evidence_persistence`, `awaiting_review`, `passed`, and `failed` without adding user-facing labels to PHP configuration.
- [x] 4.2 Persist phase and heartbeat updates at the real submission, pipeline-module, and evidence-persistence seams without per-item write loops or simulated percentages.
- [x] 4.3 Project the current phase and stale-heartbeat recovery state through the existing authorized verification status response.
- [x] 4.4 Add focused tests proving phase order, terminal phase behavior, stale heartbeat handling, and no recognition phase after preflight/layout refusal.

## 5. Method Card and Operator Flow

- [x] 5.1 Refactor `OmrPhysicalTestMethodCard.svelte` as one shared module with method-specific presentation data for Machine baseline and Human marks; reuse existing controls and preserve current page layout.
- [x] 5.2 Display the server-projected mapped-position count for Pre-shaded and the deterministic 18-mark instructions for Hand-shaded without hardcoding 150 globally.
- [x] 5.3 Add target-scoped advisory `Print opened` and `Instructions opened` indicators with safe storage fallback and automatic invalidation on binding changes.
- [x] 5.4 Preserve the server-owned `Printed and ready` acknowledgement; ensure advisory browser state never enables capture or contributes to qualification.
- [x] 5.5 Default Hand-shaded medium to `hb_2_pencil`, label the alternative `Dark black ballpoint pen`, submit the value on every Hand-shaded capture, and omit medium for Pre-shaded.
- [x] 5.6 Make actions state-specific: preparation in `challenge_ready`, upload only in `awaiting_capture`, confirmed progress in `analyzing`, evidence/Accept/Retake in `needs_review`, Retake in `failed`, and selected evidence/history in `passed`.
- [x] 5.7 Implement first-pass `Accept result` without mandatory prose; show the reason field only when replacing an existing selected pass.
- [x] 5.8 Make Resume restore an existing awaiting-capture surface without a retry mutation; make Retake call the idempotent server transition before enabling a new upload.
- [x] 5.9 Add one typed frontend phase-label map, unknown-phase fallback, polite live-region announcements, accessible non-color state cues, keyboard focus, dark-mode, and narrow-screen behavior.
- [x] 5.10 Distinguish `Rehearsal complete` for draft targets from `Ready to qualify` for complete compiled targets; never expose draft qualification or activation.

## 6. Verification and Handoff

- [x] 6.1 Run the singular/new physical lifecycle, selection, route-binding, concurrency, and phase Pest tests with `php artisan test --compact` from `system/` via the Compose runtime.
- [x] 6.2 Run the existing focused canonical physical-assurance, qualification, and status-projection tests to detect contract regressions.
- [x] 6.3 Run `vendor/bin/pint --dirty --format agent` for modified PHP and the smallest applicable frontend type/build check for modified Svelte/TypeScript.
- [x] 6.4 Browser-drive Draft 13 through print-opened indicators, Printed and ready, both media, failed capture recovery, real analysis phases, evidence inspection, first acceptance, refresh, and stale second-tab behavior.
- [x] 6.5 Browser-drive a compiled-version fixture to prove both methods and every required page gate `Ready to qualify`, then prove one missing method blocks qualification and activation.
- [x] 6.6 Update `openspec/changes/omr-canonical-template-authoring/HANDOFF.md` with staff credentials, seed/reset commands, expected starting state, feature URLs, tested method states, and recovery instructions.
- [x] 6.7 Validate `omr-physical-qualification-ux` strictly and reconcile its checked tasks with the owning canonical-authoring checkpoint before implementation handoff.

### Review Findings

- [x] [Review][Patch] Preserve run-wide terminal failures against late child finalization [system/app/Assessment/Omr/Verification/OmrVerificationRunService.php:76]
- [x] [Review][Patch] Reject stale capture submissions that reopen passed or otherwise terminal runs [system/app/Assessment/Omr/Verification/OmrPhysicalAssuranceCoordinator.php:581]
- [x] [Review][Patch] Add and wire an idempotent child method/page Retake transition [system/resources/js/Pages/Setup/OmrConfiguration/Canonical/OmrPhysicalTestMethodCard.svelte:216]
- [x] [Review][Patch] Permit child evidence review while the sibling method remains actionable [system/app/Assessment/Omr/Verification/OmrPhysicalAssuranceCoordinator.php:1083]
- [x] [Review][Patch] Keep not-started pages actionable instead of classifying them as reviewable [system/app/Assessment/Omr/Verification/OmrPhysicalAssuranceCoordinator.php:1629]
- [x] [Review][Patch] Emit only real worker phases at their actual pipeline seams [system/app/Assessment/Actions/Omr/Verification/SubmitOmrPhysicalCapture.php:245]
- [x] [Review][Patch] Pass the active run phase into the analyzing method card [system/resources/js/Pages/Setup/OmrConfiguration/Canonical/OmrPhysicalTestMethodCard.svelte:206]
- [x] [Review][Patch] Project the template-specific mapped-position count into method data [system/app/Assessment/Omr/Verification/OmrTemplateVerificationStatus.php:145]
- [x] [Review][Patch] Persist the structured first-acceptance reason in the audit event [system/app/Assessment/Omr/Verification/OmrPhysicalAssuranceCoordinator.php:1399]
- [x] [Review][Patch] Exclude superseded attempts from acceptance candidates [system/resources/js/Pages/Setup/OmrConfiguration/Canonical/OmrPhysicalTestMethodCard.svelte:79]
- [x] [Review][Patch] Restore the non-mutating Resume capture action [system/resources/js/Pages/Setup/OmrConfiguration/Canonical/OmrPhysicalTestMethodCard.svelte:244]
- [x] [Review][Patch] Remove request-body capture_id from the route-bound selection contract [system/app/Http/Requests/Omr/Canonical/SelectOmrPhysicalAttemptRequest.php:22]
- [x] [Review][Patch] Recompute aggregate status and progress after retry [system/app/Assessment/Omr/Verification/OmrPhysicalAssuranceCoordinator.php:1157]
- [x] [Review][Patch] Validate parsed preparation state before dereferencing it [system/resources/js/Pages/Setup/OmrConfiguration/Canonical/OmrPhysicalTestMethodCard.svelte:42]
- [x] [Review][Patch] Include target kind and target ID in preparation-storage scope [system/resources/js/Pages/Setup/OmrConfiguration/Canonical/OmrPhysicalTestMethodCard.svelte:34]
- [x] [Review][Patch] Remove compatibility inference and synthetic collision-prone capture idempotency [system/app/Assessment/Actions/Omr/Verification/SubmitOmrPhysicalCapture.php:93]
- [x] [Review][Patch] Replace conditional browser assertions with deterministic end-to-end proof [system/tests/browser/omr-physical-qualification-ux.spec.ts:20]
- [x] [Review][Patch] Rename duplicated global Pest helpers so the combined suite can load [system/tests/Feature/Assessment/OmrPhysicalMethodIndependenceTest.php:58]
- [x] [Review][Patch] Implement the checked historical-run re-derivation task [openspec/changes/omr-physical-qualification-ux/tasks.md:14]
- [x] [Review][Patch] Render distinct Rehearsal complete and Ready to qualify outcomes [system/resources/js/Pages/Setup/OmrConfiguration/Canonical/StudioExportVerifyPanel.svelte:1234]

## 7. Post-Handoff Continuation Hardening

- [x] 7.1 Adopt action-returned verification status URLs before stale-response guards and bound status hydration with an abort deadline.
- [x] 7.2 Refuse print acknowledgement without a positive challenge binding and omit malformed optional binding hashes.
- [x] 7.3 Keep `Printed and ready` as the sole server mutation; make PDF, guide, and guide-modal completion advisory only.
- [x] 7.4 Render Stage 3 from the persisted canonical raster only and fail closed when that raster is unavailable.
- [x] 7.5 Cover run-identity hydration, incomplete/complete print bindings, guide completion, and Stage 3 raster authority with focused frontend regressions.
- [x] 7.6 Build production assets and browser-verify Draft 13 with an intercepted non-mutating print acknowledgement.

## 8. Terminal Worker Timeout Recovery

- [x] 8.1 Close timed-out capture, method, page, challenge, and parent run state atomically; do not project over contradictory persisted child state.
- [x] 8.2 Remove infinite physical-capture spinner and expose the existing server-authorized `Resume challenge` retry path.
- [x] 8.3 Preserve live loader behavior for non-terminal `analyzing_capture` runs.
- [x] 8.4 Route terminal worker failures through the shared toast store with deduplication.
- [x] 8.5 Browser-verify Draft 13/run 49: no spinner after `worker_timeout`; intercepted retry posted to `/verification-runs/49/retry` without mutating state.

## 9. Capture State Authority Repair

- [x] 9.1 Reproduce the `verification_capture_active` rejection with a timed-out parent and orphaned `analyzing` child state.
- [x] 9.2 Restore each method to its own persisted retry boundary under one transaction while retaining immutable attempt evidence.
- [x] 9.3 Reconcile historical retried runs whose terminal prior-attempt capture left an orphaned analyzing child.
- [x] 9.4 Partition preparation and capture cards by authoritative child state; remove parent-to-child state fabrication.
- [x] 9.5 Accept the backend-supported PDF capture type in the browser uploader.
- [x] 9.6 Regression-test timeout cleanup, retry acceptance, separated stage ownership, and live analyzing behavior.
- [x] 9.7 Browser-submit a new capture without `verification_capture_active`, observe terminal worker cleanup, and return the live run to an upload-ready state.

## 10. Real-Photo Fiducial Recovery

- [x] 10.1 Reproduce Draft 13/run 49 attempt 387 against the retained 3000×4000 hand-shaded phone capture and preserve a PII-redacted regression fixture.
- [x] 10.2 Add fiducial-frame page recovery using the pinned marker inset geometry while retaining the unchanged four-marker gate and fail-closed unique-candidate rule.
- [x] 10.3 Carry marker inset geometry in signed worker metadata for compiled and candidate diagnostic targets.
- [x] 10.4 Normalize JPEG EXIF orientation once before generating quarter-turn candidates so one physical orientation cannot produce duplicate valid candidates.
- [x] 10.5 Prove the exact retained capture through the shared pipeline with one accepted orientation, rectification, four strong marker matches, and every layout gate passing.

## 11. Scanner Preprocessing Decision

- [x] 11.1 Inspect OpenScan's native crop, Magic Color, grayscale, and Otsu implementations plus their applicable licenses.
- [x] 11.2 Replay baseline, grayscale, Magic Color, and Otsu variants through the retained real-photo pipeline and record the observed gate/mark effects.
- [x] 11.3 Lock immutable-original, geometry, aligned, and recognition-raster boundaries; reject wholesale OpenScan import and unconditional destructive filters.
- [x] 11.4 Extend the authenticated QR-extraction envelope with ordered QR corners, a bounded residual angle, and the quarter-turn correction to apply after EXIF normalization.
- [x] 11.5 Return one immutable PHP QR observation; migrate payload-only callers and reject malformed geometry without trusting it.
- [x] 11.6 Verify the calibration/blank QR signature and purpose before promoting its geometry to a trusted orientation hint.
- [x] 11.7 Evaluate the trusted hint first, short-circuit after its full marker/layout pass, and fail `orientation_mismatch` when a different marker-valid turn contradicts it.
- [x] 11.8 Preserve the marker-only four-turn unique-winner fallback for absent, unreadable, or geometry-less QR observations.
- [x] 11.9 Cover QR rotation 0/90/180/270, malformed response geometry, signed-payload gating, one-call fast path, contradiction refusal, and marker-only fallback.
- [x] 11.10 Add a manifest-driven physical-corpus command that validates category coverage and evaluates profile-pinned captures without selecting a runtime transform from expected answers.
- [x] 11.11 Emit deterministic JSON/human benchmark reports with source/result hashes, exact/review/reject outcomes, gate failures, per-phase timing, and zero-regression strategy comparison.
- [x] 11.12 Render the existing real server phases as a numbered vertical analysis checklist with completed/current/pending/failure states, polite announcements, reduced motion, dark mode, and narrow-screen support.
- [ ] 11.13 Capture and label the bounded 48-positive/12-adversarial real-photo corpus; keep production qualification blocked until the unavailable physical-device evidence exists.
- [x] 11.14 Unify EXIF and QR coordinates by inspecting canonical orientation `0` and reordering the one existing candidate set without decoding or normalizing twice.
- [x] 11.15 Route corpus cases through `OmrCaptureAnalysisPort`, require the exact positive/adversarial matrix, and bind reports to full target, strategy configuration, implementation-source, baseline, and case identities.
- [x] 11.16 Persist method-scoped failed analysis phases, refresh the worker lease when capture analysis starts, and prevent parent/run failure presentation from poisoning a passed sibling card.
- [x] 11.17 Replay the retained Draft 13 hand-shaded capture without mutation and recover all 18 instructed marks exactly with zero expected ambiguities or misses.

## 12. Evidence Acceptance Repair

- [x] 12.1 Preserve aligned/overlay image dimensions across immutable evidence asset persistence and backfill retained physical captures.
- [x] 12.2 Allow first-pass acceptance without prose while retaining mandatory replacement reasons at the transactional coordinator.
- [x] 12.3 Return the authoritative status URL after selection and immediately hydrate the selected method/page state.
- [x] 12.4 Prove retained evidence crops/overlays and first-pass acceptance through focused Pest, Vitest, migration, and authenticated browser checks.

## 13. Hand-shaded In-app Marking Guide

- [x] 13.1 Project each method-owned challenge's structured guide and private sheet-view metadata instead of relying on the run's latest challenge.
- [x] 13.2 Render the exact challenge-specific page, area, question, answer-option, and calibration-digit instructions inside the shared modal for hand shading.
- [x] 13.3 Keep the printable blank sheet and generated guide PDF as distinct optional actions; never present the blank sheet raster as the shaded answer pattern.
- [x] 13.4 Browser-verify the retained hand-shaded guide without mutating print, capture, or qualification state.
