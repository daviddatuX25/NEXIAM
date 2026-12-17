## 1. Contract and Evidence Baseline

- [x] 1.1 Record the final legacy `REWRITE` disposition and cross-links to FR-041, NFR-041, GF-10, GF-11 REQ-VS-010/032, GF-18, GF-20, GF-21, GF-22, archived `nexi-omr` OMR-3/4/6/7/8/10/15/18/20/21/24/26, and the physical-qualification dependency in the active change handoff
- [x] 1.2 Inventory every `OmrDetectedItem`, verification evidence, grading proposal, evidence DTO/cache, fixture, and frontend consumer that must migrate to the candidate-complete item envelope
- [x] 1.3 Define versioned PHP value objects/enums and TypeScript types for machine, expected, review, effective, asset-coordinate, and issue projections without compatibility aliases
- [x] 1.4 Add contract tests that reject answer-key leakage, unknown/duplicate options, and state/candidate cardinality mismatches before changing adapters
- [x] 1.5 Add evidence-hash golden fixtures for marked, blank, ambiguous, and unreadable item envelopes

## 2. Candidate-Complete Machine Evidence

- [x] 2.1 Extend the OMR provider request/response schema with ordered `observed_options`, per-option observations, and issue codes while keeping expected/correct answers absent
- [x] 2.2 Update the real OMRChecker/native adapter to emit and validate candidate-complete item evidence from engine-owned classifications rather than browser inference
- [x] 2.3 Update fake/synthetic providers and seed fixtures to cover definite, blank, ambiguous, unreadable, erased, crossed, partial, and out-of-region evidence
- [x] 2.4 Update `OmrDetectedItem`, `OmrDetectionPort`, analysis normalization, processing-run persistence, and immutable evidence hashes for the new response version
- [x] 2.5 Label historical payloads without candidate details as `legacy_evidence_limited` and prevent them from claiming candidate-complete ambiguity
- [x] 2.6 Run focused provider/normalization tests and an actual Compose detector smoke request that proves ambiguous candidates survive end to end

## 3. Review Revision Store

- [x] 3.1 Create the `omr_item_review_revisions` migration with explicit verification-item/grading-sheet FKs, exclusive-context check, decision/selection checks, parent-item revision indexes, actor, reason, evidence hash, correlation, and timestamps
- [x] 3.2 Add PostgreSQL update/delete rejection triggers so review revision rows are append-only
- [x] 3.3 Create the immutable review revision model, decision enum, factory states, relationships, and safe serialization conventions
- [x] 3.4 Add database tests for exclusive parentage, decision constraints, revision uniqueness, FK behavior, and update/delete rejection
- [x] 3.5 Implement latest-revision queries that load one page of item reviews without N+1 queries

## 4. Review Command Boundary

- [x] 4.1 Implement explicit verification and grading `OmrReviewContext` resolvers that derive parent, item key, option set, evidence hash, lifecycle, and resource scope server-side
- [x] 4.2 Implement `RecordOmrItemReviewDecision` with transaction, parent `lockForUpdate`, expected parent/item versions, evidence-hash check, decision/reason validation, append, parent version increment, and audit event
- [x] 4.3 Integrate `omr_command_receipts` so identical replays return one safe result and changed-payload key reuse conflicts
- [x] 4.4 Add context-specific Form Requests, thin controllers, and named item-review routes under existing Sheet Builder verification and grading session resources
- [x] 4.5 Enforce `CapabilityAuthorizer` `CapabilityCatalog::GUIDANCE_SCORING_OMR` (`guidance.scoring.omr`) decisions and host resource scope on every review read/write; retain `grading.omr.review` only as legacy crosswalk vocabulary and add no legacy role middleware
- [x] 4.6 Add feature tests for allowed decisions, reason rules, cross-scope denial, lifecycle denial, stale parent/item versions, changed evidence, idempotent replay, and immutable history

## 5. Shared Evidence Query and Asset Contract

- [x] 5.1 Replace the flat detected fields in `OmrEvidencePage` item projections with named machine, expected, review, and effective sections plus evidence/geometry provenance
- [x] 5.2 Update verification pagination to join current review revisions while keeping expected/detected vectors and raw gate summaries untouched
- [x] 5.3 Update grading pagination to combine `OmrReviewGeometryQuery`, aligned page assets, normalized machine proposals, issues, and current review revisions without trusting proposal geometry
- [x] 5.4 Return aligned dimensions/hash/page, normalized crop and option rectangles, geometry manifest hash, and explicit crop-source transforms for dedicated crop assets
- [x] 5.5 Add server filters for `all`, `mismatch`, `needs_review`, and `reviewed`, orthogonal area/page filtering, stable pagination, and bounded 25/50 page sizes
- [x] 5.6 Invalidate/version evidence caches when a review revision is appended without invalidating immutable machine assets
- [x] 5.7 Add query/feature tests for both contexts, crop/full-image provenance, filter counts, pagination stability, private asset access, stale geometry, and bounded query counts

## 6. Bubble Overlay Renderer

- [x] 6.1 Replace letter-marker utilities with pure crop-viewport and SVG bubble-layer functions using one aligned-image coordinate space
- [x] 6.2 Implement green match fill/ring, red mismatch fill plus green expected ring, expected-only blank ring, candidate-specific amber ambiguity, unreadable hatching/state, and neutral no-expected styling
- [x] 6.3 Ensure an expected bubble among ambiguous candidates displays both the amber machine layer and larger green outer ring
- [x] 6.4 Render manual decisions only as controls, text summaries, and Reviewed badges; never add a review layer to image pixels or SVG bubbles
- [x] 6.5 Add textual/pattern/icon equivalents, legend, ARIA descriptions, forced-color behavior, and keyboard focus for every visual state
- [x] 6.6 Add pure frontend tests for every layer recipe and geometry transform, including page corners, crop assets, missing provenance, and zoom-stable registration
- [x] 6.7 Preserve pinned native mapping-guide geometry across persisted preview reloads and keep the canonical raster and translucent guides on one physical A4 coordinate surface, with live top/middle/bottom registration proof

## 7. Shared Review Workbench UX

- [x] 7.1 Refactor `OmrDiagnosticEvidencePanel`/modal to consume the normalized item contract and shared SVG renderer in both hosts
- [x] 7.2 Add confirm-machine, set-option, blank, and unresolved controls with structured reason selection, bounded note, explicit Save, saving/error states, and retry
- [x] 7.3 Add unsaved navigation protection for close, filter, pagination, area/page changes, and host navigation
- [x] 7.4 Add current/stale review detail disclosure with machine answer, reviewed answer, reviewer, timestamp, reason code, and evidence hash/version indicators
- [x] 7.5 Add keyboard-first save-and-next-review-required flow while preventing duplicate submissions and optimistic Reviewed claims
- [x] 7.6 Add truthful loading, empty, asset-unavailable, geometry-stale, unauthorized, validation, network, and concurrency-conflict states
- [x] 7.7 Remove scanner-local duplicate overlay logic and keep applicant binding, capture, batch, and page orchestration in the grading host
- [ ] 7.8 Run focused Svelte tests and Playwright verification on Sheet Builder and grading at wide/narrow viewports, representative zoom levels, keyboard flow, missing image, stale conflict, and top/middle/bottom/corner items

## 8. Sheet Builder Rehearsal Integration

- [ ] 8.1 Expose item review routes and current revisions for selected verification attempts only, with authoring-draft scope enforcement
- [ ] 8.2 Add immutable review revisions without changing verification item evidence rows or machine vector hashes
- [ ] 8.3 Prove by feature tests that saving/correcting reviews cannot change mismatch totals, gate results, selected attempts, run completion, or qualification status
- [ ] 8.4 Present machine outcome, expected truth, rehearsal decision, and qualification result as four separate concepts in summaries/exports
- [ ] 8.5 Add a selected-attempt replacement/re-analysis test proving old reviews become stale history and never transfer by item label alone

## 9. Production Effective Answers and Commit Cutover

- [x] 9.1 Implement a server-only effective-answer projector for machine-confirmed, review-set, reviewed-blank, unresolved, and stale-review states
- [x] 9.2 Reconcile item-level required issues atomically with valid review decisions while preserving generic issue resolution for identity/page concerns only
- [x] 9.3 Regenerate grading `review_draft_json` and `reviewed_json` per-item/area score projections from pinned correct answers and effective item answers
- [x] 9.4 Update sheet review and batch confirm to consume derived projections and reject client-supplied aggregate score overrides or generic item-issue bypasses
- [x] 9.5 Default unresolved production review to blind expected/correctness presentation, revealing detected-to-final comparison only after successful save according to host policy
- [x] 9.6 Remove obsolete area-score adjustment controls/branches and migrate every caller, request, fixture, and test in the same cutover
- [x] 9.7 Add feature tests for correct/wrong/blank/ambiguous decisions, stale evidence, unresolved commit blocking, derived area scores, reviewed lifecycle closure, and immutable score provenance
- [x] 9.8 Exercise an actual grading capture through review and batch commit in Compose and verify the committed score provenance identifies machine and human revisions correctly

## 10. Diagnostic Scenario Manifest and Renderers

- [x] 10.1 Implement `OmrDiagnosticScenarioManifest` validation, canonical serialization, deterministic hash, stable scenario IDs, and expected classes `exact`, `review_required`, and `capture_rejected`
- [x] 10.2 Define Quick Rehearsal v1 as one fixed 18-item plan covering all answer conditions and mark-style families, four bounded generated capture variants, and one partial-page rejection case
- [x] 10.3 Define the full deterministic targeted/pairwise plan and machine-readable coverage report across all required mark, answer, and capture taxonomy values
- [x] 10.4 Extend `OmrManifestBubbleShader` with deterministic dark, faint, partial/small, off-center, overfilled, check/cross, erased, smudged, stray, double, triple, and between-bubble primitives
- [x] 10.5 Extend the capture variant pipeline with manifest-recorded phone, rotation, perspective, lighting, contrast, blur, shadow, and partial-page transforms
- [x] 10.6 Generate the printed hand-shaded guide from the same scenario IDs/geometry with printer, paper, device, method, and execution-deviation evidence fields
- [x] 10.7 Persist challenge manifest, coverage, renderer/profile/geometry identities, source/transformed artifact hashes, and per-scenario outcomes without treating ad hoc images as evidence
- [x] 10.8 Add deterministic hash/golden tests, taxonomy coverage tests, primitive geometry tests, transform tests, and expected uncertainty/rejection behavior tests

## 11. Rehearsal and Qualification Reporting

- [x] 11.1 Add Quick Rehearsal entry/progress/result states to the existing Sheet Builder verification flow without creating a parallel wizard
- [x] 11.2 Show generated and hand-shaded lanes with machine outcome, optional review, raw gate outcome, scenario identity, and coverage gaps separated
- [x] 11.3 Prevent any review decision from changing raw scenario success, generated diagnostic status, or physical qualification status
- [x] 11.4 Label generated diagnostic pass separately from pending/failed physical printer-device qualification
- [x] 11.5 Export a redacted manifest/coverage report that preserves hashes and outcomes without storage paths, applicant data, or free-text review notes
- [ ] 11.6 Run Quick Rehearsal through the actual Compose runtime and visually verify every overlay/decision scenario against its manifest

## 12. Security, Performance, and Failure Hardening

- [x] 12.1 Threat-test route binding, cross-scope IDs, private asset URLs, reviewer identity exposure, answer-key isolation, note/audit redaction, and forged effective-answer fields
- [x] 12.2 Test simultaneous item saves on one parent and independent saves on different sheets, including deadlock-safe lock order and stale-conflict recovery
- [x] 12.3 Measure paginated evidence query counts and browser rendering for 25 and 50 items; remove N+1 queries and per-option image requests
- [x] 12.4 Verify missing image, changed asset hash, changed geometry hash, changed option set, re-analysis, rejected batch, and closed lifecycle all fail closed
- [x] 12.5 Run targeted PHP static analysis, affected Pest files, frontend unit tests, formatter/linter, and Playwright specs once after integrated implementation

## 13. Developer Handoff and Governance

- [x] 13.1 Add deterministic clickable demo data for a clean match, mismatch, blank, ambiguous-with-expected, ambiguous-without-expected, unreadable, and stale reviewed item in both hosts
- [x] 13.2 Update this change’s `HANDOFF.md` with staff login, seed/reset/recreate commands, expected starting state, Sheet Builder and grading URLs, quick/full scenario commands, and physical-gate status
- [x] 13.3 Update affected OpenSpec task/checkpoint evidence and the master roadmap checkpoint without marking `omr-physical-qualification-ux` task 11.13 complete
- [x] 13.4 Record final provider contract version, database constraints, authorization scope, audit event names, performance measurements, scenario hashes, and verification commands/results in handoff
- [ ] 13.5 Perform the required human checkpoint on actual Sheet Builder and grading surfaces before declaring the feature cut complete
- [x] 13.6 Align Sheet Designer component casing and examinee-number write-in headers with canonical rendering, retaining numeric labels only on the vertical `0`–`9` bubble rows
- [x] 13.7 Consolidate physical preparation and capture into one ordered Physical Tests checkpoint with one explicitly selected upload surface, independently persisted method pipelines, refresh-safe failed-state recovery, and child-page retake
- [x] 13.8 Distill Physical Tests sidebar guidance into accessible native disclosures while keeping method state, upload, pipeline failure, and retake controls visible
- [x] 13.9 Add polled current-phase activity, structured terminal failure recovery, partial-sheet failure precedence, and modal-only pre-shaded/hand-shaded guides without guide PDF actions
- [x] 13.10 Repair physical-capture asset dimension persistence and backfill retained aligned/overlay assets so the shared viewer can render fail-closed crops and overlays.
- [x] 13.11 Bind internal evidence cache keys and HTTP ETags to the projected asset metadata so retained dimension repairs cannot serve stale unavailable crops
- [x] 13.12 Register item evidence against printed bubble rings and persist worker-corrected geometry so SVG overlays remain concentric after physical rectification
- [x] 13.13 Refine uniquely matched printed option centers independently after bounded row registration while retaining pinned geometry on weak evidence
- [x] 13.14 Add the hybrid full-sheet spatial map, canonical selected-item crop/detail, issue rail, and bounded one-image SVG projection shared by both hosts
- [x] 13.15 Restore post-retake first acceptance by using the method-page pointer as the sole current-selection authority while retaining historical capture evidence
- [x] 13.16 Bound physical status polling payloads by retaining lightweight attempt history and serving detailed evidence only through the dedicated evidence projection
- [x] 13.17 Collapse alternative passing attempts into attempt history after selection and reveal one justified replacement form only on explicit intent
- [x] 13.18 Introduce prospective Quick Rehearsal v2 guides that bind sampled rows to diagnostic dark/faint/partial/multiple/mismatch/expected-blank instructions while preserving existing challenge artifacts
- [x] 13.19 Distill the universal review workbench around the full-sheet viewer, issue rail, selected crop/confidence, explicit no-expected controls, and plain-language item decisions
- [x] 13.20 Auto-collapse completed Physical Tests when Evidence Review becomes active and require all physical methods to finish analysis before handoff
- [x] 13.21 Remove report-like capture actions from the Evidence Review checkpoint, move test completion into the modal, and enforce a desktop 70/30 workbench with a single-column mobile layout
- [x] 13.22 Give examinee-number columns answer-grade bubble geometry, hide duplicate calibration navigation, add whole-ID correction with expandable digit evidence, and expose configured applicant fields as image-only crops
- [x] 13.23 Repair passed-capture completion routing and distill the evidence modal into a stable examinee summary, Raw/Stencil/Markings canvas, one item editor, and bounded mobile review dock
- [x] 13.24 Implement ticket metadata, synchronized queue modes, contextual Mark/Edit actions, wider desktop rail, and the one-row adaptive mobile review dock
- [x] 13.25 Remove the visible Qualification checkpoint and orphaned measurement/activation controls while retaining server-side production gates and Draft 1 evidence
- [x] 13.26 Add a completion-only, non-mutating exit from the three-step verifier to the current OMR Configuration hub
