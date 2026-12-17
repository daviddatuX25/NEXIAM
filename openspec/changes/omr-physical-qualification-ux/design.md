## Context

The existing canonical-authoring contract already requires two independent physical method lifecycles, append-only attempts, a selected passing attempt for every required page, explicit evidence review, and compiled-only qualification. The implementation currently conflicts with that contract in three places:

1. `OmrPhysicalAssuranceCoordinator` rejects capture unless the parent run is exactly `awaiting_capture`, then terminalizes that run when one child attempt fails.
2. `SelectOmrPhysicalAttemptRequest` requires a body `capture_id` although the controller uses route-bound `{capture}` as the actual identity.
3. The method card presents passing-unselected evidence as another capture state and requires a replacement reason even when no selection exists.

The run row remains the durable resume and qualification summary. Method/page/capture rows remain the detailed evidence authority. No storage migration or recognition-algorithm change is required.

## Goals / Non-Goals

**Goals:**

- Make ordinary capture outcomes local to their method/page while retaining a truthful aggregate run projection.
- Preserve staff evidence acceptance without requiring free text for an initial selection.
- Keep route identity, concurrency, idempotency, and immutable evidence rules fail-closed.
- Show distinct Pre-shaded and Hand-shaded operating instructions without duplicating frontend implementations.
- Report only phases actually persisted by the backend worker.
- Make print, guide, capture, review, retry, and resume actions unambiguous.
- Preserve rehearsal-only draft behavior and compiled-only qualification.

**Non-Goals:**

- Changing OMR thresholds, marker geometry, OpenCV rectification, answer detection, or qualified marker-profile policy.
- Removing either physical method or bypassing evidence review.
- Running two capture analyses concurrently within one physical run.
- Proving that the operating-system print dialog produced paper.
- Adding database columns, a generic workflow framework, or a second state authority.

## Decisions

### 1. Child lifecycles are authoritative; parent status is derived

`OmrPhysicalAssuranceCoordinator` SHALL expose one private aggregate derivation used after challenge, print, capture completion, review, selection, retry, and invalidation transitions. Callers SHALL NOT independently choose the parent status.

Aggregate precedence:

1. A run-wide invalidation or unrecoverable run failure produces `failed` and may set `finished_at`.
2. Selected passing attempts for every required page in both methods produce `passed` and set `finished_at`.
3. Any active capture produces `analyzing_capture`.
4. Any actionable method/page (`not_started`, `challenge_ready`, `awaiting_capture`, or retryable `failed`) produces `awaiting_print` or `awaiting_capture` according to the next required server action.
5. Only when no capture/print action remains and at least one page has ambiguous or passing-unselected evidence does the run produce `needs_review`.

A failed image, marker rejection, vector mismatch, or other retryable analysis result terminates that attempt, not the parent run. It does not set parent `finished_at`. Method-specific issues remain on child projections; parent `error_code` and `safe_error` are reserved for run-wide failures and are cleared when the aggregate returns to an active state.

`progress_total` is the sum of required pages across both methods. `progress_done` is the number of those pages with valid selected passing attempts. It is never calculated from only the method that most recently changed.

The coordinator continues to serialize one active capture analysis per run because the run has one durable `phase_detail`/heartbeat. Method independence means a completed outcome on one method cannot block the sibling; it does not imply concurrent worker execution.

A stale worker heartbeat is a run-wide failure, but its transition is not parent-only. Status reconciliation SHALL lock and close the active capture, its method page, method, challenge, and parent run in one transaction. Retry SHALL then derive each method's resume boundary from selected pages, challenge print state, and retained captures. Historical runs with a newer active parent attempt and an orphaned `analyzing` child from a terminal prior attempt are reconciled through the same boundary derivation. The interface renders these persisted child states directly; it SHALL NOT rewrite them from the aggregate parent state.

**Rejected:** Checking only the method state while leaving parent transitions unchanged. The later parent compare-and-swap would still reject mixed states.

### 2. Analysis pass and evidence acceptance remain separate facts

A capture that clears the existing qualified-profile, layout, safe-shift, recovery, and expected-vector gates becomes an immutable `passed` attempt. It does not automatically become `selected_attempt_id`.

For a page without a selected attempt, the UI presents `QA checks passed — review evidence` and a primary `Accept result` action. The first acceptance:

- uses the route-bound capture;
- records the staff actor and timestamp;
- records the structured reason `staff_confirmed_exact_pass`;
- accepts an optional staff note;
- verifies page version and all method/page/target/plan/vector bindings; and
- atomically sets the selected pointer and re-derives method/run readiness.

When a selected pass already exists, selecting a different passed attempt is a replacement. Replacement requires a non-empty written reason, optimistic `page_version`, actor attribution, audit, and atomic supersession of the prior selection. Failed or mismatched attempts can never be selected.

**Rejected:** Automatic worker promotion. It would conflate machine analysis with human evidence review and incorrectly attribute an asynchronous decision to either “the system” or the capture-submitting actor.

### 3. Route-bound capture is the sole selection identity

`SelectOmrPhysicalAttemptRequest` SHALL remove `capture_id` from body validation. The controller SHALL continue passing `(int) $capture->id`. The selection action SHALL validate that the route-bound capture belongs to the requested run, method, page, target, plan, vector, and non-superseded passed state.

`reason` becomes nullable at request validation. The action requires it only when the command replaces an existing selected pass. Cross-run, cross-method, cross-page, stale-page, and stale-target requests fail with typed conflict responses and leave all evidence unchanged.

**Rejected:** Merging route identity into the request body. That hides the duplicate source rather than removing it.

### 4. Worker phases are persisted facts, not browser animation

The backend emits stable phase codes only when the corresponding real work begins:

| Phase code | Owner | Staff-facing meaning |
|---|---|---|
| `queued` | submission/job dispatch | Capture accepted and waiting for analysis |
| `preflight` | `OmrCapturePreflight` | Validate file type, bytes, pixels, and page count |
| `orientation` | `OmrQuarterTurnNormalizer` | Check the four supported page orientations |
| `layout_verification` | layout adapter | Find four markers, rectify perspective, and verify alignment |
| `recognition` | diagnostic/detection runner | Measure marks and compare the expected vector |
| `evidence_persistence` | coordinator | Preserve immutable evidence and the attempt outcome |
| `awaiting_review` | coordinator | Analysis finished; staff evidence acceptance is required |
| `passed` / `failed` | coordinator | Terminal outcome for the current attempt/run projection |

The worker writes the run heartbeat and phase code at real seams. If the underlying inference call cannot expose sub-phases, the UI remains on the last confirmed coarse phase; it does not rotate messages or infer percentages.

The frontend owns one typed phase-code-to-copy map and an unknown-code fallback. PHP owns only stable machine codes and transition rules; no duplicate PHP label configuration is added. Screen readers receive polite status announcements. A stale heartbeat shows a recovery message and the existing safe retry path.

### 5. One deep method-card module provides two distinct presentations

`OmrPhysicalTestMethodCard.svelte` remains one module. Method-specific presentation data changes headings, badges, instructions, icons, and available preparation controls:

- **Pre-shaded test / Machine baseline:** server-filled sheet, actual-size printing, dynamic mapped-position count, full expected-vector recovery.
- **Hand-shaded test / Human marks:** blank sheet, separate shading instructions, deterministic 18-mark sample, and marking-medium control.

Color reinforces but never solely communicates method or state. Both variants retain the same accessible state/action interface and shared attempt/evidence presentation.

The mapped-position count comes from the server projection. The UI may display 150 for Draft 13 but SHALL NOT hardcode 150 as a universal template rule.

### 6. Browser preparation indicators are advisory and target-scoped

Opening a print asset records `Print opened`; opening the hand-shaded guide records `Instructions opened`. Neither claims that paper was printed or instructions were understood.

The existing server-owned `Printed and ready` acknowledgement remains the transition from `challenge_ready` to `awaiting_capture`. Browser indicators never authorize capture or contribute to qualification.

Advisory storage is keyed by target kind/id, target hash, method, challenge ID, and plan hash. A changed or regenerated challenge naturally uses a new key. Missing, malformed, or unavailable storage degrades to unchecked indicators without blocking the workflow.

### 7. Capture actions follow state, not challenge presence

- `challenge_ready`: show preparation assets and `Printed and ready`; uploader disabled.
- `awaiting_capture`: show enabled uploader. `Resume capture` only restores this existing view and performs no retry transition.
- `analyzing`: disable uploader and show confirmed worker phase.
- `needs_review`: disable uploader; show evidence, `Accept result`, and `Retake`.
- `failed`: show the typed failure and `Retake`.
- `passed`: show selected evidence; replacements live under attempt history.

`Retake` performs the existing lock-protected, idempotent retry transition and then exposes a new upload. Retrying appends a new attempt and never mutates prior evidence. Double submission, retry during analysis, and stale-tab commands fail safely and trigger projection refresh.

### 8. Medium choice is explicit but low-friction

Hand-shaded cards default to persisted value `hb_2_pencil`, labelled `HB / #2 pencil`. The alternative remains `dark_black_pen`, labelled `Dark black ballpoint pen`. The chosen value is submitted and stored on every hand-shaded capture. Pre-shaded captures send no medium.

### 9. Qualification semantics remain unchanged

Draft/candidate runs can end with `Rehearsal complete` but cannot derive `physical_qualified`. A compiled immutable version shows `Ready to qualify` only when both methods and every required page have reviewed selected passes and required printer, device, paper, and measurement evidence. Qualification remains a separate derived command; activation remains a separate atomic action.

### 10. Scanner preprocessing is staged; OpenScan filters are not imported

The 2026-09-04 real-photo study accepts the proposed ordering with one correction: quarter-turn work SHALL be guided by an asymmetric semantic anchor when available, not accepted from four identical bullseyes alone.

The production pipeline boundaries are:

1. retain the uploaded bytes and hash as immutable evidence;
2. apply EXIF orientation exactly once;
3. inspect the QR on the EXIF-normalized raster and verify its signed payload before treating its ordered corner geometry as a trusted quarter-turn hint;
4. attempt unchanged OMRChecker `CropOnMarkers`;
5. when that fails, propose contour and pinned-inset fiducial homographies, then require exactly one candidate to pass the unchanged four-marker gate;
6. retain the clean marker-aligned raster;
7. apply illumination/background normalization only to a derived, hash-identified recognition raster;
8. run one profile-pinned recognition strategy.

The trusted QR hint participates both before and after marker work. Before marker work, its correction turn is evaluated first and avoids the other three remote layout calls when it passes. After marker work, the accepted marker-aligned candidate must agree with that signed semantic orientation. If the hinted candidate fails but another quarter-turn passes the symmetric marker gates, the pipeline SHALL return a typed `orientation_mismatch` instead of silently overriding the signed QR. When QR is absent, unreadable, or has no reliable ordered corners, the existing four-turn search remains and still requires one unique valid layout. Invalid or wrong-purpose signed payloads remain hard refusals.

The system SHALL NOT import OpenScan's fixed “Magic Color” transform or global Otsu black/white filter. OpenScan's native implementation uses a fixed `alpha=1.9, beta=-80` linear transform and global Otsu thresholding; both are generic document-display filters rather than OMR qualification logic. On the retained hand-shaded capture, grayscale was equivalent to baseline, Magic Color changed the first expected pencil mark from ambiguous to blank, and Otsu caused marker rejection. The existing NEXIAM contour/fiducial recovery is stricter than OpenScan's largest-convex-quad selection and whole-image fallback.

Any future local-contrast or adaptive-threshold strategy is an offline qualification candidate, not a runtime heuristic. It SHALL be pinned by profile/version, evaluated without using an answer key to select a per-sheet winner, and admitted only when it improves the labeled corpus with zero new false marks, missed marks, or unsafe acceptances. Original and derived raster hashes, transform identity, and parameters remain evidence provenance.

**Rejected:** wholesale OpenScan/plugin import. The useful primitives are already available through pinned OpenCV; importing the Android plugin adds an Apache-2.0 attribution surface, mobile-only code, and weaker geometry fallback without improving the observed capture.

**Rejected:** unconditional black/white conversion, Magic Color, CLAHE, sharpening, or adaptive thresholding before marker registration. These operations can destroy faint graphite, strengthen erasures/background artifacts, and interfere with OMRChecker's own global/local threshold logic.

Qualification SHALL use a bounded labeled corpus rather than a Cartesian explosion:

- 48 admissible real captures: three representative phone classes × two supported media × normal/faint marks × even/shadowed illumination × near-square/mild perspective;
- 12 adversarial captures covering glare, blur, aggressive JPEG compression, patterned/light backgrounds, 90°/180°/270° rotation with EXIF 1/3/6/8, erased marks, double marks, missing/covered fiducials, partial sheets, and wrong sheets;
- the existing deterministic digital/rectifier corpus remains mandatory.

An admissible strategy passes only with exact registration, identity, and expected-vector recovery on every positive capture. Erased/double marks must become explicit ambiguous/review outcomes; wrong/partial/occluded or unusably blurred/glared sheets must reject; no negative may become a confident mark. A proposed transform must beat or equal the pinned baseline per category with zero regressions. Timing is measured on the Compose CPU limit and must stay within the configured provider deadline without multiplying full recognition across speculative variants.

## Risks / Trade-offs

- **Passing analysis now needs one staff click.** This is intentional: the click is the human evidence-acceptance fact. Removing mandatory prose keeps it low-friction.
- **The parent run can show `awaiting_capture` while one child needs review.** Child cards are the detailed authority; the aggregate prioritizes the next actionable operation so the sibling remains usable.
- **Only one capture is analyzed per run at a time.** This preserves truthful single-phase progress without a schema migration. It does not couple completed method outcomes.
- **Browser print indicators are weaker than printer telemetry.** They are deliberately advisory; final captured physical evidence and recorded metadata remain the qualification proof.
- **Phase reporting adds worker writes.** Writes occur only at coarse module seams and update the existing heartbeat/phase fields; no per-item progress write loop is introduced.
- **Existing historical runs may contain a terminal parent failure caused by one child attempt.** Resume/retry logic must re-derive eligible physical runs under lock rather than trusting the stale aggregate, while true run-wide failures remain terminal.

## Implementation Sequence

1. Lock behavior with aggregate-state, selection, route-binding, and concurrency tests.
2. Centralize aggregate derivation and migrate every physical coordinator transition to it.
3. Correct first-selection versus replacement rules and route-bound validation.
4. Persist real worker phases and project them through the existing status response.
5. Refine the shared method card and panel state/actions.
6. Run focused backend/frontend checks and browser-drive Draft 13 plus a compiled-version fixture.
7. Update the owning canonical-authoring handoff with seed credentials, reset commands, starting state, and tested URLs.