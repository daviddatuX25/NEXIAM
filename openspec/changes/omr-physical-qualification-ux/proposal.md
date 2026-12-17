## Why

The physical-test workflow currently lets an ordinary failed capture terminalize its parent run, which blocks the still-actionable sibling method, and the attempt-selection endpoint validates a duplicate body `capture_id` even though route binding already owns that identity. The operator flow also obscures real worker state, conflates passing analysis with reviewed evidence, and adds unnecessary free-text ceremony to first-time selection.

## What Changes

- Derive the parent physical-run status from both method/page lifecycles instead of allowing one capture failure to terminalize the run.
- Keep one active capture analysis per run, but allow either method to continue after the other method finishes with a failed, reviewable, or passing-unselected attempt.
- Treat route-bound `{capture}` as the sole capture identity and enforce its run, method, page, target, plan, and vector bindings in the selection action.
- Preserve human evidence review: a clean analysis creates a passing candidate, and staff accepts the first passing result with one click and no mandatory free-text note. Replacing an existing selected pass still requires a reason.
- Present Pre-shaded and Hand-shaded tests as operationally distinct experiences inside one shared method-card module.
- Keep print and instructions-opened indicators lightweight and browser-local, clearly advisory, target-scoped, and separate from the server's explicit `Printed and ready` transition.
- Default Hand-shaded captures to `HB / #2 pencil` and offer `Dark black ballpoint pen` as the other supported medium.
- Expose only backend-confirmed capture-analysis phases; never simulate phases or percentages in the browser.
- Give `awaiting_capture`, `analyzing`, `needs_review`, `failed`, and `passed` states distinct Resume, Review, Retake, and evidence actions.
- Preserve the existing candidate-versus-compiled boundary: draft tests are rehearsals; only an immutable compiled version with both methods, every required page, reviewed selected evidence, and required physical metadata can derive qualification.

## Capabilities

### New Capabilities

- `omr-physical-qualification-ux`: Operator-facing orchestration, truthful status presentation, route-bound attempt acceptance, and recovery behavior for the existing dual-method physical-assurance capability.

### Modified Capabilities

- None. The change implements and clarifies the already-approved independent-method, selected-attempt, evidence-review, and compiled-qualification invariants in `omr-canonical-template-authoring` Requirement 36; it does not redefine recognition thresholds or qualification policy.

## Impact

- **Backend:** Physical-run status derivation, coordinator transitions, capture selection validation/action rules, phase-detail updates, and focused feature tests.
- **Frontend:** `OmrPhysicalTestMethodCard.svelte`, `StudioExportVerifyPanel.svelte`, and one typed user-facing map for server-emitted phase codes.
- **Persistence:** No migration. Existing run, method, page, capture, operation, and audit records remain authoritative.
- **Security and audit:** Capability authorization, route ownership, target/hash binding, idempotency, optimistic page versions, immutable attempt history, actor attribution, and replacement reasons remain enforced.
- **Qualification:** Both methods remain mandatory. Passing analysis never directly qualifies a draft or compiled version.

## Ownership update — 2026-09-12

This change remains the authority for genuine printer/device corpus evidence and physical qualification lifecycle only. `omr-operational-scanner-completion` is the sole implementation owner of generic session discovery, ordinary grading-scanner exception recovery, duplicate-disposition presentation, and Dry Run/production parity. A successful rehearsal or Dry Run cannot satisfy this change's open 48-positive/12-adversarial physical corpus gate.

## Supersession update — 2026-09-22

`omr-dual-mode-and-flexible-paper-lifecycle` supersedes marker-only diagnostic-target, gate, and evidence assumptions and owns mode-specific all-page qualification dispatch. This proposal retains authority for truthful method/page/attempt state, route-bound attempt selection, staff evidence acceptance, and the genuine 48-positive/12-adversarial printer/device corpus gate. No synthetic or UI-lab result qualifies production paper.
