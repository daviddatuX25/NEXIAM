## Why

The current OMR evidence surfaces expose immutable captures but render letter markers, lose ambiguous-candidate detail, and stop at read-only or sheet-level score review. Staff need one truthful item-level visual review model that works first in Sheet Builder rehearsal and later in production grading without allowing a human correction to rewrite machine evidence or inflate qualification results.

## What Changes

- Replace letter markers with a shared bubble-layer renderer driven only by pinned native geometry and aligned-image coordinate provenance: translucent machine fills, independent expected-answer rings, candidate-specific ambiguous fills, and neutral styling when no expected answer exists.
- Extend normalized machine evidence to retain every observed candidate option and per-option observation needed to explain marked, blank, ambiguous/multiple, unreadable, erased, crossed, partial, and out-of-region outcomes. The provider remains answer-key blind.
- Add a shared item review workflow with explicit choices to confirm the machine result, set one option, declare blank, or leave unresolved. Human decisions remain separate from immutable scan pixels and immutable machine output.
- Persist append-only, versioned, actor-attributed review revisions behind context-specific adapters for Sheet Builder verification captures and grading capture sheets, with idempotency, optimistic concurrency, resource-scoped authorization, and audit events.
- In Sheet Builder, display and retain review decisions for rehearsal only; they MUST NOT change raw recognition metrics, expected/detected vectors, gate outcomes, attempt selection, or qualification status.
- In production grading, derive the effective answer from an allowed reviewed decision while preserving the original machine answer and provenance; unresolved required items continue to block commit.
- Add deterministic pre-shaded and printed hand-shaded challenge packs covering mark styles, answer conditions, and capture conditions. Quick rehearsal uses a bounded representative subset; the full diagnostic/physical corpus remains a separate qualification gate.
- Add review-focused filters, detail disclosure, Reviewed badges, keyboard operation, accessible non-color labels, stale-conflict recovery, and fail-closed missing/misaligned evidence states.
- Replace the current area-score override path as the way to resolve item recognition uncertainty; item decisions become the source for effective answers, while approved aggregate reviewed scores remain a derived snapshot consumed by commit.

## Capabilities

### New Capabilities

- `omr-evidence-visual-review`: Shared immutable machine-evidence projection, geometry-true bubble overlays, manual item review decisions, context-specific effective-answer semantics, authorization, audit, and concurrency behavior.
- `omr-diagnostic-challenge-pack`: Versioned deterministic and hand-shaded scenario manifests, generated artifacts, bounded rehearsal subsets, full diagnostic packs, and qualification-safe scoring rules.

### Modified Capabilities

- None. The repository currently has no promoted baseline specs under `openspec/specs/`; this change records its dependencies on the archived `nexi-omr` contract and the active physical-qualification work in the design rather than pretending either is a promoted baseline capability.

## Impact

- **Greenfield modules:** `system/app/Assessment/Omr`, OMR HTTP requests/controllers/routes, OMR models and migrations, `OmrEvidenceQuery`, detection DTOs/adapters, physical challenge renderer/shader, and OMR seed/demo data.
- **Frontend:** shared OMR diagnostics components and their Sheet Builder and grading scanner hosts; no second scanner-only visualization implementation.
- **Data:** one append-only review revision store with explicit verification-item or grading-sheet parentage, database-enforced exclusive context, evidence hashes, actor/time/reason, and decision versions. Existing grading `review_draft_json`/`reviewed_json` remain projections, not machine-evidence authority.
- **Authorization:** reuse `CapabilityAuthorizer` with `CapabilityCatalog::GUIDANCE_SCORING_OMR` (`guidance.scoring.omr`) and the existing resource scope; the legacy trace label `grading.omr.review` is vocabulary only, not middleware or an assignable authority.
- **Legacy disposition:** `REWRITE`. Legacy evidence identifies OMR only as a proposal/manual-review concept and has no authoritative item-level scanner review layout to preserve. Existing greenfield scanner and Sheet Builder surfaces are the UI integration references.
- **Dependencies:** builds on canonical native geometry/review manifests and the shared evidence query; coordinates with `omr-physical-qualification-ux` but does not satisfy its outstanding real device/print corpus gate.
- **Ownership boundary (updated 2026-09-12):** this change remains historical/implementation evidence for immutable machine evidence, item-review decisions, and shared evidence presentation. `exam-material-routing-and-seating-patterns` owns frozen session-seat/material resolution. `omr-operational-scanner-completion` is the sole implementation owner of generic session discovery, ordinary grading-scanner recovery UX, duplicate-disposition presentation, and Dry Run/production parity. Unfinished tasks 7.8, 8.1–8.5, 11.6, and 13.5 move to that continuation where they affect ordinary scanner completion; this change must not implement a competing host flow.
- **Breaking behavior:** production item uncertainty may no longer be cleared by a generic issue reason or aggregate score adjustment alone. Every required issue must be resolved by an allowed item decision before commit.
