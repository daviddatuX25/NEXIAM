## Context

Two greenfield surfaces already expose OMR evidence:

1. Sheet Builder verification reads immutable `omr_template_verification_item_evidence` rows through `OmrEvidenceQuery` and renders them in the shared diagnostics panel.
2. Production grading adapts `omr_capture_sheets.proposal_json` into the same read shape, while `ReviewOmrCaptureSheet` currently resolves a whole sheet through optional aggregate score adjustment.

The shared component is not yet a trustworthy review workbench. `OmrRegionCrop` draws option letters rather than bubble evidence, suppresses markers when a dedicated crop asset is present, and can represent only one detected option. The production adapter currently emits no option geometry in its paginated evidence DTO even though `OmrReviewGeometryQuery` can provide pinned geometry. Ambiguous/multiple marks therefore lose the candidates a reviewer must inspect. Existing `reviewed_json` is a sheet projection, not item-level review history.

Authority and disposition:

- Founder-approved invariant: scan pixels and machine output are immutable; manual review is a separate versioned decision.
- `docs/legacy-reference/02-feature-replication-catalog.md` classifies OMR as proposal/manual-review only. No authoritative legacy item-review UI exists to mimic. Disposition is **REWRITE**, using the current greenfield Sheet Builder and grading scanner layouts as host surfaces.
- The archived `nexi-omr` contract already requires per-item crops, detected-to-final summaries, issue resolution, immutable revisions, idempotency, answer-key isolation, and canonical geometry. This design completes those seams rather than creating a second scanner model.
- `omr-physical-qualification-ux` remains responsible for real printer/device corpus qualification. Its unfinished corpus gate is not satisfied by generated scenarios here.

Stakeholders are Guidance staff reviewing scans, template authors rehearsing scanner behavior, applicants whose scores depend on review accuracy, and auditors reconstructing machine and human decisions.

## Goals / Non-Goals

**Goals:**

- One shared evidence item contract and one shared visual renderer for Sheet Builder and production scanner review.
- Bubble-accurate, non-destructive overlays that distinguish machine observation from expected answer and never present a human decision as scan evidence.
- Candidate-complete ambiguous evidence without leaking an answer key to the detector.
- Fast item review with explicit decisions, immutable revision history, idempotency, optimistic concurrency, capability/scope authorization, and audit.
- Context-specific downstream semantics: rehearsal decisions are observational only; grading decisions can determine the effective answer.
- A deterministic, versioned scenario pack that exercises mark, answer, and capture conditions in generated and hand-shaded lanes.
- Fail-closed behavior for stale geometry, changed evidence, unavailable images, and unresolved required issues.

**Non-Goals:**

- Changing detection thresholds, training/retraining a recognition model, or declaring new confidence cutoffs.
- Painting, cleaning, annotating, or replacing source/aligned scan pixels.
- Sending the booklet answer key or correctness classification to the inference provider.
- Letting Sheet Builder review make a failed raw recognition attempt pass.
- Replacing the outstanding physical qualification corpus, legal retention decisions, or post-commit score-correction workflow.
- Adding a generic annotation platform, generic polymorphic review framework, or a second coordinate/geometry registry.

## Decisions

### 1. Model three facts separately: machine observation, human decision, effective answer

The normalized item DTO will expose three named sections rather than overloading `detected`:

```text
machine:
  state: marked | blank | ambiguous | unreadable
  selected_option: string|null
  observed_options: string[]
  option_observations: [{ code, mean|null, classification }]
  confidence: number|null
  issue_codes: string[]
  evidence_hash: sha256
expected:
  option: string|null
review:
  revision: integer
  decision: confirm_machine | set_option | blank | unresolved | null
  selected_option: string|null
  reason_code: string|null
  note: string|null
  reviewer: { id, display_name }|null
  reviewed_at: timestamp|null
  evidence_hash: sha256|null
effective:
  state: selected | blank | unresolved | not_applicable
  selected_option: string|null
  source: machine | review | none
```

`observed_options` is the ordered, de-duplicated set the detector actually considered marked. `marked` has exactly one observed option and the same `selected_option`; `ambiguous` has at least two observed options and no selected option; `blank` has none. `unreadable` may expose observations but never a selected option. Additional phenomena such as erased, crossed, partial, or out-of-region remain issue codes/classifications rather than pretending to be selected answers.

`expected` is joined only inside Laravel from the pinned challenge/booklet. Provider requests and responses remain answer-key blind. `effective` is server-derived; clients cannot post it.

Why: a single `detected` scalar cannot truthfully render a double mark or explain why review is required.

Alternative rejected: infer ambiguous candidates in Svelte from raw means. That duplicates threshold logic, turns a display into a detector, and can disagree with the recorded provider result.

### 2. Use one image-space contract and an SVG bubble layer

Every evidence page will identify:

- aligned asset URL, dimensions, content hash, and page number;
- item crop rectangle normalized to that aligned page;
- option rectangles normalized to the same aligned page;
- geometry manifest hash and evidence version.

The shared crop computes a padded viewport from the item rectangle. A single SVG with that viewport renders an ellipse per option at the geometry center and footprint. A dedicated crop asset may be used only when its DTO also carries the source rectangle mapping it back to the same aligned-image space. Missing dimensions, hashes, geometry, or transform produce a visible evidence-unavailable state; the UI must not guess or silently hide overlays.

Layer recipe:

| Machine state | Fill | Expected layer |
|---|---|---|
| marked and matches expected | translucent green on the observed bubble | larger green outer ring on expected bubble |
| marked and differs | translucent red on observed bubble | larger green outer ring on expected bubble |
| blank | none | larger green outer ring when expected exists |
| ambiguous/multiple | translucent amber/yellow on each `observed_options` bubble | larger green outer ring; if expected is a candidate, both layers remain visible on that bubble |
| unreadable | no asserted-answer fill; amber crop/state treatment and candidate hatching only when observations exist | expected ring remains independent |
| no expected option | neutral blue machine fill/hatching | no correctness ring |

The outer expected ring is geometrically larger than the fill, so overlapping layers remain legible. Text state, icon/pattern, accessible labels, and a legend make color supplementary. Manual decisions appear only in controls, summary text, and a Reviewed badge—never as a new image fill.

Why SVG: exact geometry, bounded DOM, crisp zoom, keyboard/ARIA labels, and deterministic browser assertions without copying pixels to canvas.

Alternative rejected: CSS-positioned letter markers. They obscure the source mark, cannot show layered truth, and are already inconsistent across full-image and crop-asset paths.

### 3. Extend the detection envelope; do not change recognition policy in the browser

`OmrDetectedItem` and every real/fake adapter will carry `observedOptions` and per-option observations. The OMR worker response contract will be versioned. Validation rejects unknown/duplicate option codes and inconsistent state cardinality. Existing raw means may be retained for diagnostics but are not interpreted by the browser.

A processing run persists the complete normalized machine item envelope and its hash. Re-analysis creates a new processing/evidence version; it never mutates an old envelope. Review decisions bind to the evidence hash they reviewed.

Alternative rejected: retain only the winning option and reconstruct candidates later. Reconstruction is not auditable and cannot distinguish threshold-policy changes from historical evidence.

### 4. Persist append-only review revisions with explicit parentage

Create `omr_item_review_revisions` rather than a generic polymorphic review table. Each row has:

- explicit nullable FK `verification_item_evidence_id` or `capture_sheet_id`;
- server-resolved stable `item_key` for the grading item;
- monotonically increasing `revision` and nullable `supersedes_revision_id`;
- `decision`, nullable `selected_option`, structured `reason_code`, optional bounded `note`;
- reviewed `machine_evidence_hash`;
- `reviewed_by_user_id`, `created_at`, correlation/idempotency evidence.

Database checks enforce exactly one parent context and decision/selected-option consistency. Unique indexes enforce revision order per verification item and per `(capture_sheet_id, item_key)`. Update/delete triggers reject mutation, matching immutable evidence conventions.

The write action locks the verification capture or grading sheet with `lockForUpdate()` inside a transaction, validates the submitted parent version and current item revision, verifies the current evidence hash and pinned option set, appends the revision, increments the parent lock/version, reconciles relevant issues/projections, records the audit event, and commits. `omr_command_receipts` provides idempotent replay and payload-fingerprint conflict behavior.

Why one table: review semantics and audit fields are identical, while explicit FKs retain database integrity. Context adapters resolve ownership, item identity, allowed state, and downstream behavior.

Alternatives rejected:

- Overwrite `detected` or `proposal_json`: destroys provenance.
- Store only latest JSON: cannot reconstruct corrections or concurrent edits.
- Loose `reviewable_type/reviewable_id`: no database FK or exclusive-context guarantee.
- Separate nearly identical tables: creates drift in review semantics and audit behavior.

### 5. Constrain decisions and reason rules

Allowed decisions:

- `confirm_machine`: only when machine state is `marked`; effective option is the immutable machine selection.
- `set_option`: option must belong to the pinned item option set.
- `blank`: explicit human determination that no answer should be scored.
- `unresolved`: reviewer cannot determine; it never satisfies a required production issue.

A structured reason code and note are required for `set_option` when it differs from a definite machine selection, for `blank` when clearing a definite selection, and for `unresolved`. Confirming the machine result needs no reason. Correcting a prior human decision creates another revision; no revision is deleted. If the evidence hash changes after re-analysis, the old review is shown as stale history and is not applied.

The API saves one item at a time. The UI keeps the selection local until explicit Save, disables duplicate submission, shows server-confirmed Reviewed state, then may advance to the next review-required item. Navigation with an unsaved selection requires discard confirmation.

Why explicit save: avoids accidental score-changing clicks while still allowing keyboard-first rapid review.

### 6. Apply context-specific authority without forking the UI

A shared domain command accepts a resolved `OmrReviewContext` implemented by two adapters:

- **Verification context:** parent is a selected verification capture/item evidence row. The revision is queryable and auditable but never participates in expected/detected vector hashes, raw mismatch totals, gate results, capture selection, or qualification status.
- **Grading context:** parent is an open-batch capture sheet and item from its pinned geometry/machine proposal. Latest valid review derives the effective answer, reconciles that item’s required issue, and regenerates `review_draft_json`/`reviewed_json` aggregate projections. Commit reads only the server-derived effective projection.

Review is allowed only through `CapabilityAuthorizer` using `CapabilityCatalog::GUIDANCE_SCORING_OMR` (`guidance.scoring.omr`) and the same grading-session or authoring-draft resource scope used by the host page. The legacy trace label `grading.omr.review` remains crosswalk vocabulary, not authorization input. Form Requests validate shape; the action repeats authority-relevant state checks inside the lock. Cross-scope IDs fail as not found or forbidden before evidence is disclosed.

A grading item issue can be resolved as selected or blank only by the corresponding item decision. Generic issue-resolution reasons remain valid for non-item concerns such as identity/page problems but cannot bypass item review. Once a sheet is reviewed/committed, this workflow is closed; later changes use the separate score-correction/revision contract.

### 7. Keep one shared frontend workbench with thin hosts

Deep shared modules:

- `OmrEvidenceQuery` and DTOs own pagination, filters, machine/expected/review/effective projection, asset provenance, and safe reviewer display.
- `OmrBubbleEvidenceOverlay` owns the pure layer recipe and SVG geometry transform.
- `OmrDiagnosticEvidencePanel` owns list/detail, filters, legend, item controls, save/conflict/error states, and keyboard behavior.
- Sheet Builder and grading pages provide URLs, context labels, and refresh callbacks only. Applicant binding, batch lifecycle, and capture orchestration stay in the grading host.

Filters become `all`, `mismatch`, `needs_review`, and `reviewed`, with area/page filters orthogonal. Deep-link state remains in the URL. Pagination stays server-side (default 25, maximum 50); images lazy-load; one item produces at most one SVG and one element per option.

### 8. Generate a versioned scenario manifest, not an unbounded Cartesian product

The scenario taxonomy has three independent dimensions:

- mark style: normal dark, light/faint threshold, partial/small, off-center, overfilled, check/cross, erased, smudged, stray;
- answer condition: expected match, definite mismatch, blank, double with expected, double without expected, triple, unreadable, between bubbles;
- capture condition: clean scanner, phone, rotation, perspective, uneven lighting, low contrast, blur, shadow, partial page.

`OmrDiagnosticScenarioManifest` records scenario IDs, lane, item/page, deterministic seed, mark instructions/renderer parameters, capture transform, expected machine class (`exact`, `review_required`, or `capture_rejected`), expected option/candidates where applicable, geometry/renderer/profile versions and hashes, and artifact hashes. The manifest selects pairwise/targeted combinations; it does not generate every cross-product.

Two lanes share scenario IDs:

1. **Generated pre-shaded:** `OmrManifestBubbleShader` applies deterministic mark primitives and the existing variant pipeline applies capture transforms.
2. **Printed hand-shaded:** a guide tells a person exactly how to mark each labeled bubble and records printer/device/paper/capture metadata.

Quick Rehearsal v1 is fixed and bounded: one 18-item challenge sheet covering all answer conditions and mark-style families, plus at most four generated capture variants (clean, rotation/perspective, lighting/contrast, blur/shadow). Partial-page rejection is an explicit capture case. The full diagnostic pack expands targeted pairwise coverage and exports a coverage report. Real printer/device qualification remains governed by the physical corpus change.

A generated scenario’s human review never changes its raw expected/detected metrics. The scenario report presents machine outcome, optional rehearsal decision, and effective production semantics as separate columns.

Alternative rejected: random ad hoc shading. It cannot be reproduced, compared across renderer versions, or defended as qualification evidence.

### 9. Fail closed at every provenance boundary

The workbench blocks review/effective-answer application when any of these differ from the current pinned context: evidence hash, aligned asset hash/dimensions, geometry manifest hash, option set, page number, or parent version. Safe UI states distinguish loading, asset unavailable, geometry stale, unauthorized, validation error, network error, saving, saved, and stale conflict.

No response exposes storage paths, HMAC material, provider internals, applicant data beyond the already authorized host context, or an answer key to the detector. Audit payloads record identifiers, versions, hashes, decision/reason codes, and before/after effective state—not scan bytes or free-text note contents.

## Data and Interface Flow

```mermaid
flowchart LR
    Image[Immutable original/aligned image] --> Detector[Answer-key-blind detector]
    Geometry[Pinned native review manifest] --> Detector
    Detector --> Machine[Immutable machine item envelope + hash]
    Geometry --> Query[Shared evidence query]
    Machine --> Query
    Key[Expected option joined in Laravel] --> Query
    Review[Append-only human review revisions] --> Query
    Query --> UI[Shared SVG evidence workbench]
    UI --> Command[Record item review command]
    Command --> Review
    Machine --> Effective[Server effective-answer projector]
    Review --> Effective
    Effective -->|grading only| Score[Reviewed sheet projection / commit]
    Effective -. never .-> Qualification[Builder raw qualification gates]
```

## Implementation Shape

Expected touch points, subject to existing sibling conventions:

- Detection contract/value objects and adapters under `system/app/Assessment/Omr/`.
- `OmrEvidenceQuery`, evidence DTOs/cache invalidation, and `OmrReviewGeometryQuery` integration.
- New immutable review revision model, migration, factory/seed data, context resolver/action, Form Requests, controllers, and named routes.
- `RunOmrSheetAnalysis`, verification evidence persistence, issue reconciliation, `ReviewOmrCaptureSheet`, and `ConfirmOmrCaptureBatch` projection cutover.
- Shared Svelte diagnostics panel/modal plus a focused SVG overlay component and pure TypeScript layer/geometry helpers.
- `OmrManifestBubbleShader`, physical challenge renderer/guide, scenario manifest, seed/demo artifacts, and HANDOFF URLs/credentials/recreate steps.

No implementation belongs in the repository root or legacy application.

## Migration Plan

1. Introduce the extended machine envelope with backward-safe parsing for existing rows only; old evidence without candidate details is labeled `legacy_evidence_limited` and cannot claim candidate-complete ambiguity.
2. Add the append-only review revision table, checks, indexes, and immutable trigger. No historical human decisions exist to backfill.
3. Upgrade shared evidence DTO/query and renderer while preserving read-only access to historical evidence.
4. Add Sheet Builder rehearsal writes first and prove they cannot affect qualification.
5. Add grading item decisions, effective projection, and issue reconciliation behind the existing open-batch lifecycle.
6. Cut commit over from manual aggregate overrides to derived effective item answers. Remove obsolete item-bypass behavior and UI; retain aggregate JSON only as projection/read compatibility inside the same release.
7. Add scenario manifests/artifacts and seed data; run generated, browser, and physical/manual acceptance in that order.

This is a clean cutover: no permanent alias, dual-write mode, or deprecated review endpoint remains.

## Risks / Trade-offs

- **Risk: old machine payloads lack ambiguous candidates.** Mitigation: explicit limited-evidence state; never infer candidates client-side; reprocess only through an authorized new run.
- **Risk: overlays look precise while coordinate provenance is wrong.** Mitigation: one aligned space, hashes/dimensions in DTO, synthetic edge/corner geometry assertions, and browser zoom review.
- **Risk: expected-ring color biases production reviewers.** Trade-off: correctness comparison is useful in Sheet Builder but production review should default to hiding expected/correctness until the item decision is saved. The grading host uses a `blind_review` presentation flag; after save it may reveal detected-to-final summary according to the pinned contract.
- **Risk: append-only latest-revision queries add cost.** Mitigation: parent/item/revision indexes, page-size cap, grouped latest-revision query, and no per-row query loop.
- **Risk: locking a verification capture serializes simultaneous item saves.** Accepted: rehearsal is low-volume and parent locking gives simple correct version semantics. Grading locks one sheet, permitting other sheets concurrently.
- **Risk: scenario taxonomy becomes unmaintainable.** Mitigation: versioned pairwise manifest and explicit coverage report rather than Cartesian generation.
- **Risk: aggregate review consumers drift.** Mitigation: one server projector owns effective item answers and reviewed score snapshots; commit tests reject hand-authored aggregate values.
- **Risk: color-dependent interpretation.** Mitigation: independent ring/fill geometry, patterns/icons, textual labels, ARIA descriptions, and legend.

## Verification Strategy

- Contract tests for machine-state cardinality, provider answer-key isolation, unknown option rejection, and evidence hashing.
- PostgreSQL tests for exclusive parentage, append-only enforcement, decision constraints, version conflicts, idempotent replay, authorization/scope denial, and no N+1 query regression.
- Feature tests proving Builder reviews leave every raw vector/gate/qualification field unchanged and grading reviews alone drive effective answers/issues/derived scores.
- Pure frontend tests for every overlay recipe, including expected-among-ambiguous layering and neutral no-expected behavior.
- Browser verification on the actual Sheet Builder and grading surfaces at top/middle/bottom/corner items, zoom levels, keyboard flow, unsaved navigation, missing image, stale conflict, and narrow viewport.
- Deterministic challenge tests that regenerate identical manifests/artifact hashes for a seed and prove quick/full coverage declarations.
- Generated scenario smoke run through the actual Compose OMR runtime, followed by printed hand-shaded/device evidence under the separate physical qualification gate.
