## Why

The Booklet workspace currently requires staff to reason about Sets A–D even when their exam uses one answer key, and its key editor never shows where those answers land on the selected physical answer sheet. Staff need a safe, explicit Single Set default plus an immediate visual preview against the exact immutable Answer Sheet they selected.


## User Story and Trace

**BK-01 — Author and verify a Booklet key against its paper.** As a Guidance staff member preparing an exam, I want a new Booklet to use one Set A unless I explicitly enable multiple Sets, and I want each current answer to shade its physical bubble on the selected Answer Sheet, so I can catch a wrong or missing key before finalizing.

- **Disposition:** No matching Booklet authoring/answer-sheet preview page or controller exists in the moved legacy runtime. Preserve the approved greenfield Booklet workspace and its answer-key/question modes; extend rather than replace its page.
- **Requirements:** PRD FR-039 (one approved Answer Sheet/input contract), FR-086, FR-087, BR-093, and GF-22 keyboard/responsive/truthful-state contracts. This preview is not detector evidence and does not satisfy the gated OMR-provenance requirement.
- **Authorization/state:** Reuse the existing Booklet capability/resource checks and stored-question capability. Keep policy, geometry, and raster access server-authoritative; preserve finalized versions and immutable session/capture Set pins.
- **Page/state:** `/setup/exam-materials/booklets/{booklet}` owns Set policy, answer editing, preview, missing-position state, and finalized read-only preview. Raster/geometry unavailable, denied, stale, loading, and failed states remain explicit.
## What Changes

- Add a version-owned `allow_multiple_sets` policy. New Booklet drafts default to Set A only; staff can explicitly enable Sets A–D. Preserve existing Booklet versions' current four-Set behavior, and keep finalized versions immutable.
- Make workspace readiness, key saving, Set generation, finalization, and exam-publication compatibility derive required/allowed Sets from the Booklet version policy. Disabling multi-set on a draft requires confirmation before removing B/C/D draft data.
- Project the selected Answer Sheet's exact compiled raster pages and validated question-option bubble geometry through authorized, private Booklet-scoped reads.
- Add a responsive raster-backed preview to the existing Booklet workspace. Current valid local answers shade the matching physical bubbles immediately; missing answers remain visible and navigable. Preview is read-only evidence for authoring, not OMR recognition or scoring authority.
- Keep Set identity, selected Answer Sheet/version, encrypted question-content permissions, immutable session snapshots, and historical capture/scoring behavior unchanged outside the explicit single-set compatibility policy.

## Capabilities

### New Capabilities

None. This extends the existing Booklet-authoring and Exam Materials workspace capabilities.

### Modified Capabilities

- `secure-booklet-authoring`: version-owned single/multiple-Set policy, A-only completion, safe mode transitions, and mode-aware generation/finalization.
- `exam-materials-workspace`: authorized exact-version raster/geometry projection and live shaded preview in the existing Booklet workspace.

## Impact

- Database/model/actions/queries: add Set-mode state with historical compatibility; update create/copy, key-save, generation, readiness, finalization, and session compatibility paths.
- HTTP: add a locked Set-mode command and private, capability-authorized Booklet-version/page raster reads.
- Frontend: add a Booklet-only raster/SVG preview component, Set-mode control, accessible missing-answer navigation, and responsive split-pane/stacked layout.
- Tests/seeds/handoff: prove default OFF, explicit A–D opt-in, exact real geometry/raster, authorization, immutability, seating compatibility, and live browser shading.
- No dependency changes, public raster URLs, changes to published snapshots, OMR detector behavior, answer-sheet authoring geometry, or applicant-facing Set identities.