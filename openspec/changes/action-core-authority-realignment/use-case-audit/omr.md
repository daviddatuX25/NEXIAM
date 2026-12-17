# OMR use-case register

## 1. Scope, authority, and source map

Inventory-only review of the 108 fixed OMR route entries, not a claim that every conceivable input or all of the 536 runtime routes have been exhaustively validated. This OMR route set is divided into four disjoint evidence snapshots: materials (30), authoring (31), qualification (19), operational (28). Route ownership is fixed by each snapshot; grader-owned scanner routes named in the cross-domain section are not added to this 108-route denominator. Inventory authority is action-core-authority-realignment; implementation behavior remains under each owning OMR OpenSpec, notably omr-dual-mode-and-flexible-paper-lifecycle, omr-operational-scanner-completion and physical qualification UX/corpus changes.

Protocol and system authority read first: openspec/changes/action-core-authority-realignment/use-case-audit/AUDIT-PROTOCOL.md:1-70; docs/GREENFIELD-MASTER-REFERENCE.md:4-6,16-19,290-300; docs/project-context.md:6-9,238-247; docs/legacy-reference/03-legacy-to-greenfield-crosswalk.md:1-56. Active OMR HANDOFF evidence cited by individual cards distinguishes current software boundary from historical observations. The four fixed route-ID inputs are `omr-materials-routes.json` (30), `omr-authoring-routes.json` (31), `omr-qualification-routes.json` (19) and `omr-operational-routes.json` (28); each is integrated into the one 108-row route register below.

Inspected repository sources include (exact branch ranges are recorded in the use-case source/test evidence):

- openspec/changes/action-core-authority-realignment/use-case-audit/AUDIT-PROTOCOL.md
- openspec/changes/action-core-authority-realignment/use-case-audit/omr-routes.json
- openspec/changes/omr-dual-mode-and-flexible-paper-lifecycle/HANDOFF.md
- openspec/changes/omr-operational-scanner-completion/HANDOFF.md
- docs/GREENFIELD-MASTER-REFERENCE.md
- docs/project-context.md
- docs/legacy-reference/03-legacy-to-greenfield-crosswalk.md
- system/app/Http/Controllers/Setup/OmrCanonicalTemplateController.php
- system/app/Http/Controllers/Assessment/OmrProductionWorkbenchController.php
- system/app/Http/Controllers/Assessment/OmrDiagnosticWorkbenchController.php
- system/app/Assessment/Actions/Omr/Canonical/CompileOmrCanonicalDraft.php
- system/app/Assessment/Actions/Omr/AnalyzeOmrPendingPage.php
- system/docker/inference/server.py
- system/docker/inference/detect.py
- system/docker/inference/rectify.py
- system/tests/Feature/Setup/OmrPhysicalChallengeFlowTest.php
- system/tests/Feature/Setup/OmrPhysicalQualificationTest.php
- system/tests/Feature/Assessment/OmrPendingCapturePairingTest.php
- system/tests/Feature/Assessment/OmrBlankPrintChunkTest.php
- system/app/Assessment/Omr/Operational/ProductionOmrAuthorityAdapter.php
- system/app/Console/Commands/Assessment/RecoverStaleOmrRunsCommand.php
- system/app/Console/Commands/PruneStagedBundles.php
- system/app/Console/Commands/ReconcileOmrPhysicalRuns.php
- system/app/Console/Commands/Assessment/RunOmrPhysicalCorpusCommand.php
- system/app/Console/Commands/Assessment/OmrCanonicalParityCommand.php
- system/routes/console.php
- system/tests/Feature/Setup/BookletLifecycleTest.php
- system/tests/Feature/Setup/OmrCanonicalAuthoringTest.php
- system/tests/Feature/Setup/OmrCanonicalActivationTest.php
- system/tests/Feature/Setup/OmrDigitalProofTest.php
- system/tests/Feature/Assessment/OmrOperationalWorkbenchTest.php
- system/tests/Feature/Assessment/OmrDiagnosticContractTest.php
- system/app/Jobs/Assessment/AnalyzeOmrCaptureSheetJob.php
- system/app/Jobs/Assessment/AnalyzeOmrTemplateVerificationCaptureJob.php
- system/app/Jobs/Assessment/RunOmrTemplateVerificationJob.php
- system/app/Jobs/Assessment/RunOmrTemplateVerificationVariantJob.php
- system/app/Jobs/Assessment/GenerateOmrDigitalProofJob.php
- system/app/Jobs/Assessment/RenderOmrSourcePagesJob.php
- system/app/Jobs/Assessment/RenderOmrBlankInstanceBatchJob.php
- system/app/Jobs/Assessment/RenderOmrMarkerCalibrationArtifactJob.php
- system/app/Jobs/Assessment/GcOmrCanonicalTempAssetsJob.php
- system/app/Http/Controllers/Setup/ExamMaterialsController.php
- system/app/Assessment/Actions/Omr/FinalizeBookletVersion.php
- system/app/Http/Controllers/Assessment/OmrBlankInstanceController.php
- system/app/Assessment/Actions/Omr/AdoptOmrPendingCaptureSet.php
- system/app/Assessment/Actions/Omr/ConfirmOmrCaptureBatch.php
- system/tests/Feature/Assessment/OmrEffectiveAnswerProjectionTest.php
- system/app/Http/Controllers/Assessment/GradingController.php
- system/app/Assessment/Omr/Operational/DiagnosticOmrAuthorityAdapter.php
- openspec/changes/action-core-authority-realignment/use-case-audit/omr-materials-routes.json
- system/app/Http/Controllers/Setup/OmrConfigurationController.php
- system/app/Http/Controllers/Setup/BookletAnswerSheetRasterController.php
- system/app/Http/Controllers/Setup/Concerns/HasSetupCapabilities.php
- system/app/Assessment/Omr/Queries/ExamMaterialsQuery.php
- system/app/Assessment/Omr/Queries/BookletWorkspaceQuery.php
- system/app/Assessment/Omr/Queries/BookletContractQuery.php
- system/app/Assessment/Omr/Queries/BookletAnswerSheetPreviewQuery.php
- system/app/Assessment/Omr/BookletAuthorization.php
- system/app/Assessment/Actions/Omr/CreateBookletDraft.php
- system/app/Assessment/Actions/Omr/SelectBookletAnswerSheet.php
- system/app/Assessment/Actions/Omr/SaveAuthoredBookletVersion.php
- system/app/Assessment/Actions/Omr/SaveBookletSetKeys.php
- system/app/Assessment/Actions/Omr/GenerateBookletSets.php
- system/app/Assessment/Actions/Omr/SetBookletSetsMode.php
- system/app/Assessment/Actions/Omr/CopyBookletVersionToDraft.php
- system/app/Assessment/Actions/Omr/DiscardBookletDraft.php
- system/app/Assessment/Actions/Omr/ArchiveBookletVersion.php
- system/app/Assessment/Actions/Omr/RestoreBookletVersion.php
- system/app/Assessment/Actions/Omr/RegisterNativeBundle.php
- system/app/Assessment/Actions/Omr/SaveAuthoredTemplateDraft.php
- system/app/Assessment/Actions/Omr/SolveOmrTemplateLayout.php
- system/app/Assessment/Actions/Omr/TestCaptureOmrTemplate.php
- system/app/Assessment/Omr/NativeBundle.php
- system/app/Http/Requests/Setup/StoreOmrBundleRequest.php
- system/app/Http/Requests/Setup/StoreBookletRequest.php
- system/app/Http/Requests/Setup/SaveBookletItemsRequest.php
- system/app/Http/Requests/Setup/SaveBookletSetKeysRequest.php
- system/app/Http/Requests/Setup/SetBookletSetsModeRequest.php
- system/app/Http/Requests/Setup/FinalizeBookletRequest.php
- system/app/Http/Requests/Setup/GenerateBookletSetsRequest.php
- system/app/Http/Requests/Setup/SelectBookletAnswerSheetRequest.php
- system/routes/web.php
- system/tests/Feature/Setup/OmrConfigurationTest.php
- system/tests/Feature/Setup/ExamMaterialsTest.php
- system/tests/Feature/Setup/OmrTestCaptureTest.php
- system/tests/Feature/Setup/SecureBookletAuthoringTest.php
- system/tests/Feature/Setup/BookletOptionVarianceTest.php
- system/tests/Feature/Setup/BookletAnswerSheetPreviewTest.php
- system/tests/Feature/Assessment/OmrMarkerBundleTest.php
- openspec/changes/action-core-authority-realignment/use-case-audit/omr-authoring-routes.json
- system/app/Assessment/Actions/Omr/Canonical/CreateOmrAuthoringDraft.php
- system/app/Assessment/Actions/Omr/Canonical/IngestOmrSourceDocument.php
- system/app/Assessment/Actions/Omr/Canonical/ConfirmOmrSourcePages.php
- system/app/Assessment/Actions/Omr/Canonical/UpdateOmrDraftPages.php
- system/app/Assessment/Actions/Omr/Canonical/SaveOmrCanonicalStudioState.php
- system/app/Assessment/Actions/Omr/Canonical/CompileOmrCanonicalDraft.php
- system/app/Assessment/Actions/Omr/Canonical/ActivateOmrCanonicalTemplate.php
- system/app/Assessment/Omr/Canonical/OmrMappingValidator.php
- system/app/Assessment/Omr/Canonical/OmrOverlaySpec.php
- system/app/Assessment/Omr/Canonical/OmrAuthoringDraftService.php
- system/app/Assessment/Omr/Canonical/CanonicalArtifactMaterializer.php
- system/app/Assessment/Omr/Canonical/OmrCanonicalNativeBundleCompiler.php
- system/app/Assessment/Omr/Verification/CurrentOmrDigitalVerification.php
- system/app/Assessment/Omr/Canonical/Queries/OmrCanonicalWorkflowProjection.php
- system/app/Http/Requests/Omr/Canonical/ActivateOmrCanonicalTemplateRequest.php
- openspec/changes/action-core-authority-realignment/use-case-audit/omr-operational-routes.json
- system/app/Http/Controllers/Assessment/OmrGradingItemReviewController.php
- system/app/Assessment/Omr/Operational/OmrWorkbenchCommand.php
- system/app/Assessment/Omr/Operational/OmrPendingCaptureTarget.php
- system/app/Assessment/Actions/Omr/StartOmrPendingCaptureSet.php
- system/app/Assessment/Actions/Omr/CaptureOmrPendingPage.php
- system/app/Assessment/Actions/Omr/ConfirmOmrPendingCaptureIdentity.php
- system/app/Assessment/Actions/Omr/RecordOmrItemReviewDecision.php
- system/app/Assessment/Actions/Omr/Canonical/PrintOmrBlankInstances.php
- system/tests/Feature/Assessment/OmrBlankInstanceLifecycleTest.php
- system/tests/Feature/Assessment/OmrItemReviewEndpointTest.php
- openspec/changes/action-core-authority-realignment/use-case-audit/omr-qualification-routes.json
- openspec/changes/omr-dual-mode-and-flexible-paper-lifecycle/design.md
- system/app/Http/Controllers/Setup/OmrVerificationItemReviewController.php
- system/app/Assessment/Actions/Omr/Canonical/RunOmrPhysicalQualification.php
- system/app/Assessment/Actions/Omr/Canonical/GenerateOmrMarkerCalibrationArtifact.php
- system/app/Assessment/Actions/Omr/Canonical/QualifyOmrMarkerProfile.php
- system/app/Assessment/Omr/Canonical/OmrMarkerProfileService.php
- system/app/Assessment/Actions/Omr/Verification/CreateOmrPhysicalChallenge.php
- system/app/Assessment/Actions/Omr/Verification/PrepareOmrPhysicalChallengePrint.php
- system/app/Assessment/Actions/Omr/Verification/MarkOmrChallengePrinted.php
- system/app/Assessment/Actions/Omr/Verification/SubmitOmrPhysicalCapture.php
- system/app/Assessment/Actions/Omr/Verification/SelectOmrPhysicalAttempt.php
- system/app/Assessment/Actions/Omr/Verification/ReviewOmrPhysicalCapture.php
- system/app/Assessment/Actions/Omr/Verification/RegenerateOmrPhysicalChallenge.php
- system/app/Assessment/Actions/Omr/Verification/RestartOmrPhysicalChallenge.php
- system/app/Assessment/Actions/Omr/Verification/RetakeOmrPhysicalPage.php
- system/app/Assessment/Actions/Omr/Verification/RetryOmrTemplateVerification.php
- system/app/Assessment/Omr/Verification/OmrPhysicalAssuranceCoordinator.php
- system/app/Assessment/Omr/Verification/OmrTemplateVerificationStatus.php
- system/app/Assessment/Omr/Diagnostics/OmrTemplateDiagnosticRunner.php
- system/tests/Feature/Setup/OmrPhysicalAttemptSelectionTest.php
- system/tests/Feature/Setup/OmrPhysicalChallengeHardeningTest.php
- system/tests/Feature/Assessment/OmrDiagnosticReportServiceTest.php

Review boundaries not closed by these source inspections:

- Full handlers and delegated requests, policies, Actions/Queries/models for all route entries are not completely reviewed.
- Source ingest job/callback graph, Python worker internals and OMRChecker dependency are not fully reviewed.
- Genuine printer/device, institutional marked corpus and ground truth unavailable.
- Most discovered OMR queue job bodies, scheduled cleanup effects and CLI command owners have only been identified, not fully traced.
- Static assets and conditional production-only OMR routes are outside the local runtime route denominator.
- Booklet, authoring, activation, digital proof and diagnostic tests were searched for exact scenario names, but not all assertion bodies were inspected.
- Python request/dispatch, signature/hash gate and crop/detection entrypoints reviewed; complete detector algorithms, auxiliary child workers and OMRChecker internals remain unreviewed.
- Public demo file contents/callers at public/omr-split-preview.html and public/original-preview.html were not inspected.
- Document/PDF/DOCX parser and rasterizer library internals
- Full OMR detector and OMRChecker algorithm internals
- Production Compose worker health and storage deployment configuration
- Trusted printer/device provenance provider or institutional evidence source
- Exhaustive mapping-validator geometry/token test matrix
- 24 GradingController scanner/batch routes and detailed feature assertions; owned by AuditGrading
- system/app/Assessment/Actions/Omr/AnalyzeOmrPendingPage.php and external inference/provider/hardware internals
- system/app/Jobs/Assessment/RenderOmrBlankInstanceBatchJob.php body and physical printer integration
- Exact assertions in OmrBlankPrintChunkTest.php, OmrIssuanceScopeTest.php and registration-integrity tests
- Complete production capture/retry/duplicate action bodies and corresponding batch finalization assertions owned by AuditGrading
- Physical printed stock/blank custody, device provenance, live providers, real OCR evidence and stakeholder acceptance
- system/app/Jobs/Assessment/AnalyzeOmrTemplateVerificationCaptureJob.php (discovered as dispatched entry; job body not opened)
- system/app/Assessment/Omr/Review/VerificationOmrReviewContextResolver.php (item review context resolution implementation not opened)
- remaining validation and decision methods in system/app/Assessment/Actions/Omr/RecordOmrItemReviewDecision.php beyond line 261
- complete coordinator reviewCapture, selectAttempt, retakePage, retryRun/reconcileRetriedRun methods outside cited ranges
- system/app/Assessment/Omr/Queries/OmrEvidenceQuery.php and full status/report projection internals
- physical capture worker/provider and trusted printer/device provenance implementation; genuine hardware not available as source-level attestation

- Finite route-snapshot coverage only; not exhaustive proof of all conceivable behavior.
- Handoff test reports are historical context, not independently rerun results.
- runtime_evidence intentionally empty; no parent-supplied runtime observation.
- No answer key content copied; no synthetic qualification claim.
- Source-reviewed means entry adapter and relevant final owners were inspected, not exercised.
- Existing test source assertions are evidence only and were not run.
- No uploaded content, answer keys, credentials, or personal data are included.
- Activation's successful branch is unreachable while trusted physical provenance is unavailable.
- Source and test-file assertion review is not runtime observation, a passing test claim, physical qualification, or production readiness.
- Unknown/current physical proof must not be conflated with server-denied, invalid, stale, replayed, or not-found outcomes.
- Diagnostic workbench is a separate execution kind and is not evidence of production completion, score commit, or template activation.
- Blank print job status does not prove printer output, custody, or applicant receipt.
- All inspection is source and test-code review. No tests, commands, providers, workers, seeders, mutations, or runtime scenarios were executed.
- No source-derived method can prove a printed page was produced by the intended printer or a capture came from a trusted device; the physical qualification Action explicitly fails closed.
- Synthetic/fake-worker geometry and exact vector fixtures are not genuine physical qualification evidence.
- Current physical corpus readiness, genuine supplier/institution paper and human-marked captures, full supported page/mode coverage, and 48-positive/12-adversarial evidence remain open per owning OMR HANDOFF.

Parent supplied one read-only entry-page observation for UC-OMR-001 only; no command, form or OMR workflow was exercised. No build, tests, seed/reset, queue drain, provider call, physical scan or database mutation was performed by this audit.
## 2. Use-case cards

### UC-OMR-001: Booklet, sets, and private key metadata

The Exam Materials hub requires `guidance.assessment.catalog`; booklet route group requires `guidance.assessment.booklet.manage`, with stored question-content paths additionally requiring `guidance.assessment.booklet.content`. The hub projects one current answer-sheet lineage, booklet summaries and diagnostic readiness without embedding answer keys or question content. Booklet index/detail projects draft/finalized/archived/in-use states and a next action; finalized versions are read-only. Creation defaults to answer-key-only mode when omitted, selects an active immutable answer-sheet version explicitly when more than one is active, and creates an audited draft with lock version 1. Binding a different active sheet locks the draft and revalidates existing items/sets against that sheet's aptitude/option contract. Stored-question save requires content capability; key-only mode stores per-Set answers but no stored question rows. Set generation is deterministic under an explicit seed, preserves Set A source order, permutes other allowed Sets, and records order/key hashes. Switching to single-Set mode is a no-op when unchanged; otherwise it refuses finalized alternate Sets and requires explicit discard confirmation for populated draft alternates. Finalization locks the draft, validates full question content/area/options and exact required Set coverage, finalizes Sets and booklet atomically and audits the hashes. Copy creates a fresh draft only when one does not already exist; archive/restore are idempotent for already-retired/active status; discard refuses any session/snapshot/diagnostic/capture/pair reference and deletes the parent only if no version survives. Duplicate/out-of-scope IDs, incompatible answer sheets, stale lock versions, unsupported options, invalid/incomplete sets and finalized edits reject without treating error as success. Routes R0272 and R0282-R0295. Final owners: `ExamMaterialsQuery`, `BookletWorkspaceQuery`, `BookletContractQuery`, `BookletAuthorization`, the individual booklet Actions and `BookletAnswerSheetRasterController`. Raster stream is staff-capability gated, page/version-bound, private/no-store, MIME/byte-count/SHA-256 checked and returns 404 on missing/corrupt asset. Source branches: `ExamMaterialsController.php:68-95,131-255,257-418`; `BookletWorkspaceQuery.php:26-207,254-307`; `BookletContractQuery.php:34-234`; the named Actions and raster controller are listed in §1. Tests inspected: `ExamMaterialsTest.php:40-269`; `SecureBookletAuthoringTest.php:95-218`; `BookletLifecycleTest.php:49-163`; `BookletOptionVarianceTest.php:85-139`; `BookletAnswerSheetPreviewTest.php:185-320`. Tests not run; synthetic fixtures establish contract scenarios only. Parent runtime observation: GET /setup/exam-materials returned 200 with an Inertia root, but title Laravel and no headings; it does not establish a usable page or successful workflow (`runtime-observations.json:1-5,82-90`).

### UC-OMR-002: Source ingest, cropping, page map and authoring

This card covers the older OMR configuration/native-bundle surface, not the newer canonical multi-page source-authoring routes assigned elsewhere. Authenticated configuration pages call `requireAssessment` (`guidance.assessment.catalog`). Bundle intake request requires template/config/manifest JSON and 1-8 SVG references within size limits; `RegisterNativeBundle` checks code/manifest/pinned engine identity, loads and validates immutable bundle shape/mode/reference/marker asset hashes, creates a new draft version and audits registration. The legacy bundle Action materializes under the in-tree `system/app/Assessment/Omr/NativeBundles/<code>/vN` path; that compatibility surface is distinct from the newer private canonical-source asset pipeline. Native bundle registration can reject malformed JSON, missing/unsafe files, engine/version mismatch, unsupported mode or duplicate content. Layout preview parses a semantic blueprint, validates area codes and delegates to `SolveOmrTemplateLayout`; invalid blueprint returns structured 422 diagnostics, valid result remains preview-only. Legacy builder redirects to canonical Answer Sheets when canonical feature is enabled; otherwise it exposes draft edit state. Authored template save optionally solves blueprint server-side, stages immutable bundle files under the configured local/private bundle disk, checks duplicate/hash/version races, and publishes a draft reference transactionally; failure cleans staged objects. Draft preview and version preview render PDFs only, private/no-store, without activation. Overlay save updates a legacy draft directly; for a non-draft it creates a new immutable draft from the existing bundle rather than editing that version. That draft branch has no lock-version request in this adapter; the active-version branch is owner/action-bound through `SaveAuthoredTemplateDraft`. Show/list pages expose lifecycle/hash/engine/pair metadata only, not key contents. `test-capture` is a separate marker-bearing diagnostic: worker typed failure returns 422 and no pair/key/score mutation; success returns aligned/overlay rasters and evidence, labels calibration `unqualified`, optionally projects diagnostic counts against a finalized matching Booklet Set, and never establishes qualification. Raster GET is separately capability-gated and no-store; token-path expiry and cleanup are not established here. The static public `/omr-preview` and `/original-preview` routes return `public/omr-split-preview.html` and `public/original-preview.html`; their contents were not inspected. Source branches: `OmrConfigurationController.php:47-193,195-315,317-399,432-470,551-650,662-849`; `RegisterNativeBundle.php:41-188`; `SaveAuthoredTemplateDraft.php:49-283`; `NativeBundle.php:44-166,342-548`; `SolveOmrTemplateLayout.php:19-57`; route declarations `routes/web.php:1001-1003,1164-1179`; guard `HasSetupCapabilities.php:44-47`. Tests inspected: `OmrConfigurationTest.php:18-53,182-239`; `OmrMarkerBundleTest.php:55-128`; `OmrTestCaptureTest.php:170-404`. Tests not run; fake worker outputs are not physical proof.

### UC-OMR-009: Legacy preview utility routes

R0197 `omr-preview` and R0198 `original-preview` are public static-file routes, not workflow commands: `system/routes/web.php:120-125` returns the two files under `public/`. Route behavior and actor boundary are source-reviewed. Static file contents, callers and whether any embedded demo details remain current were not reviewed, so they are not evidence of an OMR authoring/capture workflow.

### UC-OMR-010 Draft discovery, ownership and private assets (R0273-74, R0280, R0344, R0350-52)

Actor: authenticated staff with route capability `guidance.scoring.omr`; drafts are owner-scoped. List is the projection index. Direct studio with no draft redirects to index; supplied draft must belong to actor (404), then redirects to edit. Edit/workflow and source-run/booklet-options require ownership. Asset access permits owner or any authenticated actor for a compiled draft/version-bound asset, but enforces draft/version association and returns uploaded-original print-PDF/digital-proof assets as 403. Responses are private/no-store and `nosniff`. Booklet-options is metadata projection only; it does not reveal booklet answer key or create a key-bearing workflow. Empty index/options shapes are projection-defined; detailed component presentation is outside the controller audit. `OmrCanonicalWorkflowProjection` is the read owner; no source suggests these routes expose key contents.

### UC-OMR-011 Create, import/export and discard draft (R0275-77, R0279, R0281)

Staff creates HTML/generated draft with validated code/name/registration mode/QR mode/requested page count. `CreateOmrAuthoringDraft` transaction calls draft service and records creation audit, then redirects to edit. Invalid request is rejected by FormRequest; duplicate/limit semantics are in request/service and not treated as UI success. Import validates bundle request, authorizes capability again, catches invalid/runtime bundle failures and returns errors; successful import creates draft via bundle Action and redirects. Export draft/version delegates to `ExportAnswerSheetBundle`, downloads temporary ZIP and deletes it after response. Discard delegates to `DiscardOmrSandboxDraft`; its owner/stage rules and audit belong there. Source/input bundle algorithms and full request limits are below. Failed import does not redirect as imported.

### UC-OMR-012 Source document ingestion, cancellation and page decisions (R0362-65)

Owner selects source kind matching draft and uploads PDF/image/DOCX with idempotency key. `IngestOmrSourceDocument` asserts owner, rejects compiled and kind mismatch; transaction claims payload-bound idempotency over draft/kind/SHA256/options, stores source asset, invalidates downstream source-derived state, persists queued source-run, dispatches `RenderOmrSourcePagesJob` after commit, records audit. Identical replay returns existing operation; nonidentical key reuse is governed by shared idempotency contract. GET run is owner-only and projects run/pages/count/lock. Cancel is owner-only and only queued/processing (else 409); sets `cancel_requested`/status and emits audit. This is a cancellation request, not proof worker halted. Confirm action locks draft, compares lock version, requires ingested count exactly requested, a decision for every page, reason on rejected page, records actor/time and preserves page order; all-confirmed yields source-confirmed, any rejected remains draft. Missing/incomplete decisions, bad count, stale lock reject. `RenderOmrSourcePagesJob` is asynchronous; provider/converter internals not fully inspected. Uploaded original is a recognition reference, not a print master: asset guard forbids print-PDF and digital-proof access. Generated HTML is designed output and may be printable; these modes are not interchangeable.

### UC-OMR-013 Rectify photographed pages and manage page order (R0360, R0366)

Owner uploads image, four selected corner points, target geometry, page number, idempotency key and expected lock. Rectify Action dispatches authoring crop worker and persists a page source separate from original upload; handler maps forbidden to 404, lock conflict to 409, worker unavailable to 503, malformed crop to 422. Response is accepted with operation/status/page/updated lock/pages/rectified count/all-rectified and private preview URL. Photo page remains `confirmed:false`; staff must explicitly confirm pages. Cropping is not a physical capture or qualification. Page add/remove/reorder action locks, compares lock version and stage, rejects once mapping/verification exists, renumbers pages and associated studio identity/components, clears mapping, verification and canonical artifact, and records invalidation/audit. Reorder must cover page list; page operation invalid yields domain error. The test asserts source SHA differs from rectified page SHA, stale retry 409 preserves hash, and new crop clears mapping while requiring guide review. Exact worker internals are outside this audit.

### UC-OMR-014 Studio, overlays, mapping and identity constraints (R0278, R0356-57, R0359, R0367)

Owner edits page-specific overlay/mapping/studio under expected `lock_version`; action checks owner, editable stage, source-kind compatibility, exact page count, page indices and whether corrected crop must be reviewed. One transactional `SaveOmrCanonicalStudioState` writes overlay/mapping/studio atomically with audit and lock increment; mapping validation errors surface as 422, stale lock as conflict/domain error. Uploaded sources require a declared question inventory and Applicant Number identification method; mapping validator checks blocks, identity/document fields, geometry and page bounds. Custom question tokens/options are constrained by validator (2-10 choices, values up to 32 chars per current OMR contract); global contiguous question numbering is required only for generated modes. Bubble guide geometry and source-dependent minimum diameter rules are enforced by mapping validator; this is recognition metadata, not key data. Corrected crop invalidation cannot be bypassed by a stale mapping; until reviewed, mapping is cleared. Overlay rejects applicant-identity tags; tests assert fixed template scope accepted and `applicant_name` denied. Marker profile selection is another owner/lock guarded Action and preserves existing pages and authoring state; an unqualified profile may be selected as candidate but cannot satisfy compile for fiducial mode. Full mapping-validator edge matrix was not enumerated.

### UC-OMR-015 Compose, materialize and preview candidate (R0355, R0358, R0361)

Owner composes canonical page artwork; domain composition exceptions and unexpected failures become 422, success persists artifact state/lock and raster preview URL. Materialize requires expected lock and editable prerequisites; Action returns artifact-set hash, definition hash, review-manifest hash and page raster asset refs; errors return failure code/detail/current lock. Preview uses same lock request and page number, materializes current target and runs clean page through layout worker; failure is explicit 422 and does not claim qualified calibration. Success returns artifact/template/config/review hashes, page numbers/assets SHA, mapping guides, align/overlay images, per-field evidence/gates and timing. All generated temporary diagnostic assets are opaque-token paths. Candidate artifact and source hash pinning are explicit; edits invalidate materialization/proof. Worker algorithm is external boundary, no live result claimed.

### UC-OMR-016 Digital verification, current proof and recovery (R0368)

Staff starts digital proof with idempotency key; controller claims operation, marks processing/attempt, calls `StartOmrTemplateVerification`, then succeeds/fails operation. Replayed success resolves only latest *current digital* run; if no such current run, 422 asks for a new key rather than resurrecting physical/old proof. Returned run pins target hashes; poll/status, evidence pagination, report and retry have their own owner/capability final guards in controller/status/query. Invalid evidence filters/page parameters return 422. Verification worker tests assert mode-bound target / artifact / mapping/proof hashes and stale-target behavior; worker queue can fail/retry and evidence remains tied to a run. The full job/variant internal algorithm and external detector are not re-described here. A passing digital run is not physical qualification and is insufficient for activation.

### UC-OMR-017 Compile immutable candidate version (R0354, R0394)

Owner compile calls `CompileOmrCanonicalDraft`: assert owner; uploaded PDF/image/DOCX must pass complete declared-question and Applicant Number mapping; current digital pass must match candidate artifact hash and geometry identity; current rematerialized artifact must reproduce hash; fiducial mode requires currently qualified marker profile. Then compiler builds native immutable version/manifest. Transaction re-locks draft and checks lock version, candidate hash, every asset owner/kind/unpinned state/SHA before pinning assets to version and setting compiled stage/version. On failure it deletes the generated version/assets/temp directory and rethrows. Successful compile increments lock and records audit with mode/pages/bundle hash/manifest. Compiled draft is immutable; matching already-compiled hash is idempotently returned. Native-template route requires authenticated user and downloads pinned native JSON asset or bundle fallback; no key is returned. Exact binary/ZIP internals are out of scope.

### UC-OMR-018 Activation gate and current blocking condition (R0389)

Staff activation request must pass `ActivateOmrCanonicalTemplateRequest`; adapter delegates to transaction-owning `ActivateOmrCanonicalTemplate`. Version must be draft; normal path requires `physical_qualified`, matching registration/QR/page manifest and qualification-capable mode. Fiducial path locks/rechecks profile and exact pinned profile code/version/hash. Regardless, action currently fails closed with `physical_provenance_unavailable` because genuine printer/device provenance cannot be verified. `confirm_activation` does not override that blocker: it only skips qualification metadata checks before reaching same provenance error. No old active version is retired and no activation audit is written on error. If trust provenance path becomes supported, successful branch locks candidate, retires prior active version(s), marks target active/by/time and records activation audit atomically. Tests assert absent/bare qualification cannot activate, fake metadata still fails provenance, and previous active version remains active; profile downgrade race is rejected. This route is therefore source-reviewed but presently blocked for successful manual explanation as an available transition.

### UC-OMR-019 Diagnostics/config metadata (R0349)

Authenticated capability-gated diagnostics returns configured authoring limits, candidate/qualified marker-profile counts, drafts grouped by stage, named QR renderer/sanitizer versions and ICC policy. Read-only operational metadata; no answer keys, applicant data or mutations. No runtime availability/configuration claim.

### UC-OMR-020 — Create physical challenge assets

- **Actor/scope:** Authenticated OMR-authorized staff; draft-based challenge creation also requires the draft owner (controller returns 404 to non-owner). `guidance.scoring.omr` is the route capability. Target is either a current candidate draft for quick rehearsal or a compiled immutable version for full qualification.
- **Trigger/prerequisites:** `POST .../drafts/{draft}/challenge` with mode, optional method and required idempotency key. The action checks the source mode, current durable digital pass and target/hash coherence; the full path requires a suitable compiled version. Method, target, ordered page manifest, plan, expected answer vector and challenge code are pinned. Missing current digital pass, stale/mismatched artifact, or conflicting active run refuses creation. Mode/method payload-bound key conflict yields 409; same in-progress key returns 409; stale prior result returns 409.
- **Normal path/state:** Candidate quick rehearsal creates/returns run and challenge plus private print/guide URLs, normally `awaiting_print`; compiled full challenge starts at `awaiting_capture` per challenge action/run setup. Each method has its own challenge and page requirements. Document-bound challenge metadata records `registration_mode=document_bound`, `qr_mode=qr_disabled`, ordered pages, target-policy hash and source hashes; it is marker-free. Designed fiducial flow binds the marker profile and calibration QR. Render failure cleans new assets and leaves no partial run/challenge. Challenge creation is audited.
- **Not a physical claim:** Candidate quick is rehearsal only. A rendered PDF is a software artifact, not proof it reached a printer or describes an institution-issued or genuinely marked sheet.
- **Evidence:** controller `OmrCanonicalTemplateController.php:1075-1187`; `CreateOmrPhysicalChallenge.php:45-61,` class inspected (implementation spans 61-905); challenge creation tests `OmrPhysicalChallengeFlowTest.php:87-179` (digital-pass refusal and quick assets/hash/QR/audit assertions), `:181-228` (document-bound marker-free policy/pages/hash/assets), `:247-282` (compiled full challenge source/page binding), `OmrPhysicalQualificationTest.php:300-407` (target mismatch and render failure leave no partial state).

### UC-OMR-021 — Prepare and acknowledge method-specific print

- **Actor/scope:** OMR-authorized staff with accessible run. Print acknowledgement is system-designed-only; uploaded-original print/reproduction is forbidden by source policy.
- **Trigger/prerequisites:** `POST .../prepare-print` produces/reuses Actual-Size PDF and references challenge method; `POST .../print` acknowledges named method and challenge with optional target/plan/vector hashes and required idempotency key. The target loader resolves the persisted current target before generation/transition.
- **Normal path/state:** Prepare is idempotent when a PDF already exists; updates challenge asset binding and records audit when conversion occurs. A print ack validates physical run, method, exact challenge/run/method target/version/hash/plan/vector bindings, optional supplied hashes, challenge state and method/page readiness. It advances that method to capture, and moves aggregate run to `awaiting_capture`; printing another method is independent. Replaying an already printed challenge is idempotent and does not create another transition/audit unless state changed.
- **Denied/conflict/error:** Wrong challenge, superseded challenge, mode/source prohibition, stale binding or invalid state returns a conflict/validation error. This is a staff-recorded print acknowledgement, not hardware attestation.
- **Evidence:** controller `OmrCanonicalTemplateController.php:1189-1269,1434-1482`; `PrepareOmrPhysicalChallengePrint.php:26-188`; `MarkOmrChallengePrinted.php:18-117`; coordinator `OmrPhysicalAssuranceCoordinator.php:410-539`.

### UC-OMR-022 — Submit and asynchronously analyze one physical page

- **Actor/scope:** Authorized staff on an accessible challenge run. Request accepts camera/upload and image/PDF bytes, not an assertion that the source is genuine.
- **Trigger/prerequisites:** `POST .../capture` requires an image, allowed capture source, page number, named method/challenge, idempotency key and optional target/plan/expected-vector hashes, QR and medium. Controller validates request and ownership; action checks physical run, challenge belongs to run/method, target loader, optional calibration QR, page and source preflight. Hand-shaded needs an allowed medium; pre-shaded forbids one.
- **Normal path/state:** Compute content hash; claim idempotent operation; reserve a single active attempt under transaction and deterministic run→method→page→challenge/latest-attempt locking. Store private immutable input evidence with source, page, method, attempt, challenge and target bindings. Dispatch `AnalyzeOmrTemplateVerificationCaptureJob` only after transaction commit. Durable states expose capture active/analyzing and phase/heartbeat. The worker verifies input asset hash, loads the pinned method target/plan, validates/rasterizes requested PDF page within bounded preflight, calls diagnostic analysis, retains aligned/overlay evidence, compares every expected item/option exactly while requiring no unexpected marks, and persists result. A run passes only when its required method/page states are complete and passing.
- **Document-bound trust checks:** Refuse stale marker metadata. Require exactly one accepted paper-bound candidate/homography/warp and accepted document/content gates; both layout and detection rectifications must each claim document_bound, success, one candidate/homography/warp, accepted gates, a SHA-256 homography hash and normalized four-point quad. `sameSelectedWarp` requires exact same selected candidate index, normalized quad and homography hash across the two paths. Capture also binds the persisted target kind/id/hash, compiled page, method plan/vector, run/capture input hash, worker response envelope/engine/config/native/manifest/patch identity, source image identity and expected page. Fiducial mode instead checks marker registration/count/dimensions/shifts. Synthetic `calibration_status` remains unqualified/synthetic; never promote it to physical provenance.
- **Alternate/error/retry:** Missing image 422. Invalid method/challenge, wrong target/method, superseded, stale target/plan/vector, no capture-ready page, active capture or reused-key payload conflict refuse (409 for enumerated conflicts, otherwise validation error). Exact same key/input replay returns its capture; missing old capture produces `idempotency_result_stale`; processing replay reports in progress. Worker target drift or any thrown worker/asset error marks retained attempt failed with safe code and failed operation; worker can be retried at the durable attempt/run boundary. Failed/ambiguous vectors do not become passes. No parallel in-flight capture is accepted.
- **Evidence:** controller `OmrCanonicalTemplateController.php:1484-1541`; `SubmitOmrPhysicalCapture.php:41-207,209-302,308-402`; coordinator `OmrPhysicalAssuranceCoordinator.php:541-723`; active OpenSpec HANDOFF `:71-76`; exact synthetic/fake-worker fixtures `OmrPhysicalQualificationTest.php:127-298,485-570,573-725`; test-created captured geometry includes one candidate and homography in `:191-218`, not genuine paper. Physical task job: `system/app/Jobs/Assessment/AnalyzeOmrTemplateVerificationCaptureJob.php` (discovered through dispatch; internals not inspected in this slice).

### UC-OMR-023 — Review physical capture disposition and item evidence

Authorized OMR staff reviews failed physical capture at two distinct levels. R0388 reviews the capture-level failure through ReviewOmrPhysicalCapture: only a failed eligible attempt may receive the reviewed disposition; review preserves original analyzer result and does not synthesize exact recovery. R0376 records a per-item verification decision only when route run/capture/item ancestry, currently selected method/page attempt, current evidence hash and expected versions still match. The item action uses current scoped resource authorization, rejects foreign/stale/malformed decisions and appends immutable review revision/audit/idempotency receipt. These review adapters are recorded together as evidence review; they are not one mutation or an automatic pass. Missing capture, stale target, wrong run/capture/item, nonselected attempt or mismatched evidence remains refused. Tests inspect OmrPhysicalQualificationTest.php:1033-1080 for non-exact reviewed capture not qualifying and OmrItemReviewEndpointTest.php:723-976 for capability, context, stale, revision and replay conflicts. Neither review operation establishes physical qualification or printer/device provenance.

### UC-OMR-024 — Select a passing attempt for a method/page

- **Actor/scope:** OMR-authorized staff, accessible run and route-bound capture. Selection is explicit per method/page.
- **Trigger/guards:** Requires method, page number, capture ID, optional reason, target/plan/vector hashes, page version and idempotency key. Coordinator rejects cross-run/method/page capture, failed/nonpassing attempts, missing required page/method, stale target/plan/vector/page version and invalid replacement of selected pointer. An existing passing pointer can only be replaced with valid current page state and required reason. Lock order serializes run, methods, pages, challenge/capture.
- **Normal/state:** Passing attempt pointer is set with page state/version and audit; superseded-attempt relationship is only written for an explicit replacement decision, previous evidence remains immutable. Response reports selected attempt and page state/version. Exact replay uses receipt; key mismatch/in-progress and stale selection are conflicts.
- **Evidence:** `OmrCanonicalTemplateController.php:1620-1669`; `SelectOmrPhysicalAttempt.php:10-42`; coordinator `OmrPhysicalAssuranceCoordinator.php:1585-1764` locks run→method→page before capture; verifies current page version, method/page/run/target/version/plan/vector/challenge identity and passing non-superseded attempt, rejects stale bindings, requires reason to replace an existing selected pass, records supersession, updates page/method/challenge states, audits and stores idempotent receipt. Test assertions prove method/page binding, retake then replace selected pass, failed attempt retained and not selectable: `OmrPhysicalAttemptSelectionTest.php:43-130,132-171`.

### UC-OMR-025 — Repair stale challenge or restart after target drift

- **Actor/scope:** Accessible quick candidate rehearsal for restart; physical run with no captured evidence for reference regeneration. Owner check applies to draft-targeted runs.
- **Regenerate:** `POST .../challenge/regenerate` accepts idempotency key. Requires quick/full physical run in awaiting-print/awaiting-capture/failed state, active challenge and zero captures. If reference is already current, return same unchanged (`regenerated=false`). Otherwise rebuild target/method plan against pinned hashes, refuse mismatch, rerender page/PDF/guide assets, then transactionally relock run/challenge and candidate draft, recheck target identity and evidence count, swap asset/manifests/hashes and audit; cleanup new unreferenced files after failure. Capture evidence freezes the reference against regeneration.
- **Restart:** `POST .../challenge/restart` is narrower: candidate quick rehearsal only, owned system-designed draft, run at awaiting-print/awaiting-capture/failed, and no captures. Target must actually have drifted. Materialize current draft, start a new durable digital reverification; atomic start supersedes old stale physical run. Old challenge/evidence remains history; after digital pass a new normal physical challenge is created. Materialize/start errors leave old physical attempt untouched; already superseded/not drifted/has evidence refuses. Idempotent command replay uses saved result or reports stale result.
- **Evidence:** controller `OmrCanonicalTemplateController.php:1271-1432`; `RegenerateOmrPhysicalChallenge.php:77-403`; `RestartOmrPhysicalChallenge.php:54-127`; tests `OmrPhysicalChallengeHardeningTest.php:268-378` (current idempotent replay, stale repair, updated hash/audit), `:379-432` (evidence blocks repair), `OmrPhysicalChallengeFlowTest.php:230-245` (document-bound stale marker refusal).

### UC-OMR-026 — Retake a page or retry a failed run

- **Actor/scope:** Authorized OMR staff and accessible run; retake targets an explicit method/page, retry an existing run.
- **Retake:** `POST .../methods/{method}/pages/{page}/retake` requires current page version and idempotency key. Coordinator invalidates the selected-page pointer/state and increments page version; old capture remains evidence. Stale version/state or idempotency conflict returns 409. A new capture must be submitted and selected again.
- **Retry:** `POST .../retry` claims optional operation key. Physical run awaiting print/capture reconciles persisted challenge to its resume boundary; other physical states use coordinator retry to advance run attempt and restore only method/page cursors while retaining captures. Active orphan worker attempts are reconciled when appropriate; physical retry never dispatches the digital verification job. General digital retry is outside this use case and dispatches after commit. Prior evidence remains immutable and retry transitions are audited; exceptions fail the operation.
- **Evidence:** controller `OmrCanonicalTemplateController.php:872-885,1579-1618`; `RetakeOmrPhysicalPage.php:10-31`; `RetryOmrTemplateVerification.php:14-91`; coordinator `OmrPhysicalAssuranceCoordinator.php:1284-1583` includes stale page-version/active capture/state guards, selected-pointer invalidation and retry cursor recovery; exact retake/replace page state and version assertions `OmrPhysicalAttemptSelectionTest.php:91-129`.

### UC-OMR-027 — Read run status, assets, evidence, and diagnostic report

- **Actor/scope:** Authenticated OMR-capable staff; status/report/evidence require accessible run, asset also requires capability and the asset must be referenced by that run or explicitly run-owned. Private asset responses hash-check metadata and optional sha256 URL; uploaded-original print/challenge assets are forbidden. Evidence query accepts method/capture/area/filter/page/per-page, validates parameters, private ETag/304. Diagnostic export is redacted and no-store.
- **Status/empty/error:** Status is a derived projection, not state mutation; exposes current challenge, methods/pages, selected attempt and recovery controls, suppressing recovery on superseded target. Asset not belonging to run is 404; unreferenced asset 404; invalid hash/hash URL 404; uploaded-source disallowed printable asset 403. Invalid evidence query 422. Empty/no manifest report is an untested diagnostic report; it cannot imply qualified status. Report view/export expose diagnostic findings, not authoritative physical acceptance.
- **Evidence:** controller `OmrCanonicalTemplateController.php:784-835,837-870,887-969`; `OmrTemplateVerificationStatus.php:412-420,703-720,754-760,815-869` (targeted search portions only); `OmrDiagnosticReportService.php:57-64,144-149,168-171,484-527`; `OmrEvidenceQuery.php:67-179,1958-2005` validates query dimensions, filter, area and limits; tests `OmrDiagnosticReportServiceTest.php:172-264,267-281` prove report keeps machine outcome separate from human review and diagnostic-pass status separate from pending physical qualification. Report service produces an untested report when no manifest is present.

### UC-OMR-028 — Generate marker calibration artifact and qualify marker profile

- **Actor/scope:** OMR capability through route middleware; profile is bound to its marker asset. These routes serve the fiducial-anchored designed-paper lane; document-bound registration forbids marker state and does not need profile calibration.
- **Calibration artifact:** Request uses idempotency claim bound to profile/evidence, dispatches `RenderOmrMarkerCalibrationArtifactJob` and returns `queued` 202. Job loads profile, generates calibration artifact, audits profile/asset/evidence hash, renderer, and false-positive cases; failed job audits failure. Request path currently dispatches job without explicit `afterCommit`; no runtime queue behavior was observed. Job sets tries=1, timeout=300.
- **Qualification:** Evidence must name renderer version, printer, device, paper; include SHA256 evidence hash and exact profile asset hash; profile must be candidate or qualified; marker size >0 and quiet zone >=0. Transaction locks profile, retires any other qualified profile, freezes geometry/evidence hash, actor/time, then action audits qualification. A submitted text field is not proof those physical claims are independently authentic; the API evidence object can be caller-provided, so trusted calibration provenance remains unverified. Route replay returns current profile/status; key conflicts handled by idempotency mechanism.
- **Evidence:** controller `OmrCanonicalTemplateController.php:2070-2127`; `GenerateOmrMarkerCalibrationArtifact.php:10-35`; `RenderOmrMarkerCalibrationArtifactJob.php:15-54`; `QualifyOmrMarkerProfile.php:10-35`; `OmrMarkerProfileService.php:88-145`. Source tests assert one profile promoted and prior qualified profile retired, and calibration SVG hash is bound to the pinned marker asset with four image marks and controlled false-positive corpus: `system/tests/Unit/Assessment/OmrMarkerProfileTest.php:10-42`; `OmrMarkerCalibrationTest.php:11-30`. Those fixtures use test printer/device labels; they are not real calibration provenance.

### UC-OMR-029 — Attempt full physical qualification for a compiled version

An OMR-authorized operator requests qualification for a compiled full-qualification run; draft quick rehearsal is refused. The controller request admits measurement inputs only when mode requires them, then RunOmrPhysicalQualification checks current run/target and delegates derivation under the authoritative run/page/method selection. Current exact selected capture for every required compiled page/method, correct target/source/registration policy, current digital proof, method-specific gates, accepted identity/worker binding and complete expected exact vector must all hold before provenance is considered. Fiducial mode enforces marker geometry/center tolerance and profile pinning; document-bound mode prohibits marker claims and requires document/content/dimension/shift/rectification evidence with the same selected warp for layout and detection. Incomplete, stale, candidate-only, reviewed-nonexact, failed, mismatched or adversarial evidence cannot be qualified. The current final owner ends with physical_provenance_unavailable because genuine trusted printer/device and real-paper provenance cannot be verified; request confirmation does not override this gate, no qualification-success audit/state is written, and old active version remains unchanged. OmrPhysicalQualificationTest.php:837-1085 exercises the request-mode rule, current page selection, draft/quick refusal, required passing/exact capture, out-of-tolerance measurements, synthetic candidate rehearsal and unavailable provenance. No test fixture or synthetic image proves qualification.

### UC-OMR-030 — Register and govern blank instance sets

**Actors/scope:** Guidance OMR operator; authenticated actor plus `guidance.scoring.omr` and current institution/academic-cycle scope. Routes register and manually resolve a captured signed-QR blank instance, list the scoped blank-instance/QR-disabled issuance projection, supersede a printed set with a same-template/scope replacement, or void an eligible printed set. **Preconditions/state:** Material/template version and captured-page state must satisfy action-specific QR mode, page-count, signed payload/hash and lifecycle checks. Listing is bounded to the newest 100 rows per material/scope and projects page claim counts and currently open, unexpired reproduction authorizations; it is not a complete history export. **Normal path:** Register claims actor-scoped operation idempotency, resolves template and capture page, then invokes registration Action. Manual resolution similarly claims idempotency and returns `resolved_pending_confirmation`; recognition remains blocked pending the independent confirmation process. Supersede validates both instances belong to route template and authorized scope, claims idempotency, then invokes set transition. Void follows same instance scope and idempotency fences. **Alternates/denials:** QR-invalid, unknown, expired, wrong-page, wrong-template/mode, cross-scope, non-printed or claimed lifecycle states are rejected by request/action/service; unknown/mismatched route instance is 404 and authorization is denied. Exact replay yields stored operation / `replayed` response rather than a second transition; same idempotency key with different payload is not permission to substitute. Supersede and void are not reversals; captured/superseded/void lifecycle transitions may be unavailable. **Final owner/state/audit:** `RegisterOmrBlankInstanceCapture`, `ResolveOmrBlankInstanceManually`, `SupersedeOmrBlankInstanceSet`, `VoidOmrBlankInstanceSet` and `OmrBlankInstanceService` own constraints; HTTP idempotency receipt and audit events exist in the command layer. Manual identity is explicitly unresolved for recognition until confirmation. **Evidence:** `OmrBlankInstanceLifecycleTest.php:50-75,76-122`; registration integrity tests exist but not read here, so implementation details beyond reviewed endpoint/action remain unverified. No answer keys or QR secret values disclosed.

### UC-OMR-031 — Queue and retrieve blank-sheet print jobs

**Actor/scope:** authorized OMR staff with complete guidance institution/cycle scope and OMR capability. POST validates quantity (1..10000), copy policy and idempotency; `PrintOmrBlankInstances` locks active template version, applies system-designed source policy, checks the sole pinned print PDF and exact contract hashes, claims idempotency and transactionally creates the actor/template-scoped job and QR-disabled issuance before dispatching renderer after commit. Worker rechecks pinned inputs, job/issuance/template/actor/scope/page-count/copy-policy identity and PDF checksum. QR-disabled output contains immutable static pages only; per-page hashes and manifest hash are verified and ready job transitions issuance to `printed`; reusable-master renders one set while preserving intended count. Failed render retains failed issuance history with safe `blank_print_failed` and audit; a fresh idempotency key can queue a recovery issuance. Endpoint returns `202` queued/rendering, `200` ready, or `409` failed/unavailable. The server's `printed` label is job output state, not evidence a physical printer printed or custody/receipt occurred. Actor/template/job filters prevent using another actor's job outcome. Exact replay reuses operation/job; conflicting payload is not a new issuance. Invalid/inactive material, unsupported quantity/policy, missing/ambiguous PDF, hash mismatch and render/write failure are errors.

### UC-OMR-032 — Start, inspect and retrieve diagnostic evidence

**Actor/scope:** assessment-catalog staff; run scope bound to institution/cycle, selected template/booklet revisions and declared set. Start request excludes client-owned tenant, actor, workbench, production context, answer key and expected vector. `StartOmrDiagnosticRun` pins selected material and creates diagnostic run; adapter projects safe workbench status. GET status is run-scoped; asset download is available only for an asset already projected as diagnostic capture evidence, tied to that template/run, sensitive disk, an allowed evidence role, nonempty path/HMAC and matching SHA-256. Invalid or unknown asset and integrity failure are 404-safe. Diagnostic display explicitly omits answer key/expected vectors and production completion. Empty run starts at capture; missing run/material is not a stale revision. **Final owner/state:** run-start action and diagnostic authority projection/query; no production batch, claim or score write. **Evidence:** `OmrOperationalWorkbenchTest.php:66-105,107-144,195-240` asserts server-owned diagnostic identity and production aggregate immutability; adapter/controller sources cited above.

### UC-OMR-033 — Capture, retry, review and compare/complete a diagnostic run

**Actor/scope:** same diagnostic actor and run authorization. Capture upload is validated, bytes/MIME normalized, then closed adapter dispatch checks current projected `capture_start`, server run/actor/context, expected run revision, selected immutable template mode and idempotency. Diagnostic retry validates the route capture id equals any body id and capture belongs to this run; review validates route item id and evidence/capture/run association, decision enum and exact run/capture/item/evidence revisions + evidence hash + idempotency. Item review appends immutable review revision. Compare and complete have their own projected phase commands and revision/idempotency. Out-of-phase/unprojected command yields typed failure; unknown/foreign run/entity and path/body mismatch are distinguished; stale versions are stale, invalid content is invalid, capability/scope failures blocked. On all failures the adapter refreshes safe projection; response translation does not turn this into a successful mutation. **Final owner/state:** `CaptureOmrDiagnosticRun`, `RetryOmrDiagnosticCapture`, `RecordOmrDiagnosticItemReview`, `CompareOmrDiagnosticRun`, `CompleteOmrDiagnosticRun`; diagnostic only, with no production score commit. **Evidence:** `OmrOperationalWorkbenchTest.php:107-192` checks stale capture and spoofed client fields without writes; `388-555` checks projected review mutates once, unprojected completion / foreign context / foreign item do not, and production aggregates remain unchanged. See separate diagnostic and production actor lanes below.

### UC-OMR-034 — Capture QR-disabled diagnostic page sets and confirm manual identity

**Actors/scope:** diagnostic capture operator; routes require both catalog and OMR scoring capabilities. Create pending capture set pins compiled page list/hash, native bundle and artifact hashes, template version, registration mode, actor, institution/cycle, diagnostic run and idempotency fingerprint; expiry is 30 minutes. Per-page capture enforces correct diagnostic open/capture phase, actor/scope/material contract, exact revision, expected page order and bounded supported image bytes/MIME/hash. First evidence per page advances the active page; replacing evidence requires reason and creates supersession evidence, increments revision, invalidates previous resolution state. Repeated client capture ID only replays when page, bytes hash, MIME, replacement reason and normalized quad all match; else idempotency conflict. Once captured, analyzer pairs current selected-page recognition; missing/conflicting recognition blocks pairing and can be corrected by retaking, not by asserting a passing result. Manual identity confirmation binds to set/run/actor, expected revision and selected page identities with its own idempotency; adopted/expired/closed/stale set is rejected. **Final owner/audit:** start/capture/identity actions transactionally lock relevant run/set, audit selected transitions and keep diagnostic linkage, never production batch/claim/scores. **Evidence:** `OmrPendingCapturePairingTest.php:40-294` has matching, missing-then-retaken and conflicting-then-retaken data cases; full detailed assertion bodies not exhaustively expanded in this audit. `OmrOperationalWorkbenchTest.php:195-240` explicitly checks diagnostic-start isolation, but is not a claim that pending-page operations were runtime observed.

### UC-OMR-035 — Open production workbench and allocate/start capture source

**Actors/scope:** scoring operator with `guidance.scoring.omr` and scope for exact academic cycle/institution/guidance office. Nested session/batch route must agree; status projection is production-only with server-generated `production:<session>:<batch>` identity. Supplier stock allocation validates quantity/key and delegates to transactionally allocated stock Action; pending capture set start selects either printed QR-disabled issuance for system-designed sheet or active supplier stock allocation for uploaded original. Both lock session+batch and verify current exam material snapshot matches template/booklet, actor institution/cycle, QR mode, page count, copy policy, hashes/stock lot+allocation and batch/session not closed/finalized. Stock claim exhaustion, lot/material/scope mismatch and batch closed fail. Set creation pins page set, hashes, source, page count, copy policy, actor and 30-minute expiry; replay of same idempotency fingerprint returns existing set, a changed fingerprint conflicts. Supplier allocation does not itself prove physical stock custody or paper printing. **Final owner:** `AllocateOmrSupplierStockToBatch`, `StartOmrPendingCaptureSet`, `ProductionOmrAuthorityAdapter`; database locks, idempotency and audit. **Evidence:** `OmrOperationalWorkbenchTest.php:242-285` nested ownership; `287-325` route family and revision-binding evidence; `OmrIssuanceScopeTest.php` and stock tests exist, not opened here.

### UC-OMR-036 — Capture pending production pages, adopt and resolve identity

Production QR-disabled capture requires a pending set owned by authenticated actor and exact batch, pinned production material/current snapshot, eligible printed issuance or available supplier allocation claim, page count/compiled page set, registration mode, native bundle/artifact hashes, exact set revision, ordered page number and unexpired open batch/nonfinal session. Upload stores private sensitive asset; analysis follows transaction commit. Current selected capture drives recognition, not any older superseded attempt. Retake must state reason; replay must match capture UUID plus hash/MIME/page/quad/reason exactly. Identity selections require explicit bounded input and exact set revision; manual write-in/shaded-grid resolution is retained with the set and pairing conflicts/missing values keep it unresolved. Adoption only turns complete, correctly paired, printed QR-free set into one reviewable production sheet; it locks and validates pinned snapshot, claims/custody, current page analyses and actor scope; then creates sheet/page provenance and consumes applicable supplier stock/claim atomically. Duplicate key/payload is safe replay; stale set/revision, expired set, wrong material, duplicate or cross-scope identity, missing/conflicting evidence, and already-adopted set are rejected, not silently repaired. **Evidence:** `OmrPendingCapturePairingTest.php:40-294`; `OmrPendingCaptureTarget.php:17-39,83-123` only projects current actor’s unadopted, unexpired sets; action sources cited above.

### UC-OMR-037 — Capture production sheets and resolve item/sheet exceptions

For signed QR mode, capture uses standard upload Action and cannot include pending-set fields; for QR-disabled mode capture must target pinned pending set and forbids QR/display-code/identity substitution. Production adapter confirms request’s server batch/session, projection execution kind, projected command and exact expected revision. Sheet route IDs are loaded within batch; any body ID disagreement is a route mismatch. Retry must be exposed as current sheet recovery action; review permits only `confirm` or `abstain` and requires abstention reason; applicant resolution must select present, submitted, gradable assignment from current grading session and supply reason; duplicate disposition must bind both survivor and rejected sheets inside current batch with both expected versions and reason. Repeated client capture identity is action-idempotent; changed batch revision or sheet versions are stale/conflict. Missing/foreign resources return not found, not “physical proof unknown.” Physical QR readability, page matching or identity beyond code-backed evidence is not demonstrated by source audit. **Final owner:** upload/retry/review/resolve Actions and transaction/revision guards. Exact per-source feature test assertions require further consultation with AuditGrading; these routes end at workbench adapter and are distinct from the 24 scanner/batch routes assigned to them.

### UC-OMR-038 — Record a grading item review decision

**Actor/scope:** authorized scoring actor, exact grading session and capture sheet belonging to its production batch. Request form validates allowed review decision and fields. Resolver derives current review context/resource scope; `CapabilityAuthorizer` decides; controller confirms sheet belongs under the route grading session. `RecordOmrItemReviewDecision` re-resolves the server-owned item/evidence while locking parent serialization row and latest revision, checks current lifecycle, current capture/evidence versions/hash, decision compatibility, required reason/note, actor scope and payload idempotency; appends immutable revision and audit. Exact key+payload is replay-safe, changed payload is conflict; out-of-order versions/evidence are stale; unknown item/foreign session is 404, denied scope forbidden/not found as policy dictates. This item adjudication path is separate from production workbench’s sheet-level `review_save`, and from final score commit: it records review only. **Evidence:** `OmrItemReviewEndpointTest.php:255-720` includes auth/capability, prohibited/required fields, decision branches, stale/evidence/lifecycle, replay/conflict and cross-session/scope scenarios; exact body citations are test-name range references, not a runtime pass.

### UC-OMR-039 — Confirm production capture batch and commit eligible scores

**Actor/scope:** scorer on exact production batch with latest expected workbench revision, open grading session and eligible reviewed sheets. Workbench offers `production_complete` only when projector says available. `ConfirmOmrCaptureBatch` locks batch/session, checks revision/status and completeness, derives effective answers from immutable capture/review evidence, requires eligible present/submitted roster assignment per bound sheet and writes/upserts score rows from server-derived area scores/conversion mapping with source/provenance/confidence, then closes batch/audits atomically. Abstained sheets do not become ordinary committed scores; unresolved/duplicate/invalid/non-roster/missing effective-score paths block completion. Repeating already-confirmed batch is a no-op at state boundary; stale revision or concurrently changed rows conflict. Diagnostic `complete` does not enter this action. This score commit is not identical to later grading-session finalization/release; the latter remains an AuditGrading / owning grading workflow boundary. **Evidence:** `OmrOperationalWorkbenchTest.php:287-385` distinguishes command sets and requires `expected_revision`; `ConfirmOmrCaptureBatch.php:21-281` describes transaction and commit policy. Related detailed batch completion assertions are owned by AuditGrading; do not infer omitted scanner/batch routes into this case.

## 3. Complete route-to-use-case coverage

Every assigned route ID appears exactly once. All 108 handlers and immediate Action/query guards are source-reviewed; source-reviewed is not runtime proof. The qualification route R0386 is source-reviewed but its successful transition remains explicitly blocked by unavailable provenance.

| Route ID | Use case ID(s) | Classification | Reason |
|---|---|---|---|
| R0128 | UC-OMR-030 | source_reviewed | Manual blank-instance resolution records pending confirmation and keeps recognition blocked until confirmed. |
| R0129 | UC-OMR-030 | source_reviewed | Signed blank-instance capture registration uses actor-scoped idempotency and registration Action. |
| R0147 | UC-OMR-035 | source_reviewed | Projects exact nested session/batch production workbench after scope authorization. |
| R0148 | UC-OMR-035 | source_reviewed | Starts production pending capture against printed QR-disabled issuance or stock allocation. |
| R0149 | UC-OMR-039 | source_reviewed | Explicit production-complete command delegates to score-commit action with expected revision. |
| R0150 | UC-OMR-036 | source_reviewed | Starts actor-owned pending production capture set. |
| R0151 | UC-OMR-036 | source_reviewed | Adopts current actor-owned pending set at expected set revision. |
| R0152 | UC-OMR-036 | source_reviewed | Confirms manual page identity for actor-owned pending production set. |
| R0153 | UC-OMR-037 | source_reviewed | Resolves production sheet applicant via route-bound sheet and projected command. |
| R0154 | UC-OMR-037 | source_reviewed | Resolves duplicate disposition with route-bound survivor sheet and rejected sheet in batch. |
| R0155 | UC-OMR-037 | source_reviewed | Retries capture only when sheet exposes retry recovery action. |
| R0156 | UC-OMR-037 | source_reviewed | Saves sheet-level review with explicit confirm/abstain and required abstention reason. |
| R0157 | UC-OMR-035 | source_reviewed | Allocates supplier stock to exact nested production session/batch with idempotency. |
| R0163 | UC-OMR-038 | source_reviewed | Records immutable grading item review after context, scope, evidence and concurrency checks. |
| R0197 | UC-OMR-009 | source_reviewed | Assigned material route handler, immediate owner/guard and relevant scenario evidence inspected; source/test, not runtime proof. |
| R0198 | UC-OMR-009 | source_reviewed | Assigned material route handler, immediate owner/guard and relevant scenario evidence inspected; source/test, not runtime proof. |
| R0272 | UC-OMR-001 | source_reviewed | Assigned material route handler, immediate owner/guard and relevant scenario evidence inspected; source/test, not runtime proof. |
| R0273 | UC-OMR-010 | source_reviewed | Index adapter and capability-gated projection inspected. |
| R0274 | UC-OMR-010 | source_reviewed | Alias index route uses same inspected handler. |
| R0275 | UC-OMR-011 | source_reviewed | Validated create adapter and transaction/audit Action inspected. |
| R0276 | UC-OMR-011 | source_reviewed | Import adapter, request and bundle Action inspected. |
| R0277 | UC-OMR-011 | source_reviewed | Version export adapter and export Action inspected. |
| R0278 | UC-OMR-014 | source_reviewed | Studio state adapter and atomic state Action inspected. |
| R0279 | UC-OMR-011 | source_reviewed | Discard adapter delegates to inspected named Action owner. |
| R0280 | UC-OMR-010 | source_reviewed | Edit projection owner scope guard inspected. |
| R0281 | UC-OMR-011 | source_reviewed | Draft export adapter and export Action inspected. |
| R0282 | UC-OMR-001 | source_reviewed | Assigned material route handler, immediate owner/guard and relevant scenario evidence inspected; source/test, not runtime proof. |
| R0283 | UC-OMR-001 | source_reviewed | Assigned material route handler, immediate owner/guard and relevant scenario evidence inspected; source/test, not runtime proof. |
| R0284 | UC-OMR-001 | source_reviewed | Assigned material route handler, immediate owner/guard and relevant scenario evidence inspected; source/test, not runtime proof. |
| R0285 | UC-OMR-001 | source_reviewed | Assigned material route handler, immediate owner/guard and relevant scenario evidence inspected; source/test, not runtime proof. |
| R0286 | UC-OMR-001 | source_reviewed | Assigned material route handler, immediate owner/guard and relevant scenario evidence inspected; source/test, not runtime proof. |
| R0287 | UC-OMR-001 | source_reviewed | Assigned material route handler, immediate owner/guard and relevant scenario evidence inspected; source/test, not runtime proof. |
| R0288 | UC-OMR-001 | source_reviewed | Assigned material route handler, immediate owner/guard and relevant scenario evidence inspected; source/test, not runtime proof. |
| R0289 | UC-OMR-001 | source_reviewed | Assigned material route handler, immediate owner/guard and relevant scenario evidence inspected; source/test, not runtime proof. |
| R0290 | UC-OMR-001 | source_reviewed | Assigned material route handler, immediate owner/guard and relevant scenario evidence inspected; source/test, not runtime proof. |
| R0291 | UC-OMR-001 | source_reviewed | Assigned material route handler, immediate owner/guard and relevant scenario evidence inspected; source/test, not runtime proof. |
| R0292 | UC-OMR-001 | source_reviewed | Assigned material route handler, immediate owner/guard and relevant scenario evidence inspected; source/test, not runtime proof. |
| R0293 | UC-OMR-001 | source_reviewed | Assigned material route handler, immediate owner/guard and relevant scenario evidence inspected; source/test, not runtime proof. |
| R0294 | UC-OMR-001 | source_reviewed | Assigned material route handler, immediate owner/guard and relevant scenario evidence inspected; source/test, not runtime proof. |
| R0295 | UC-OMR-001 | source_reviewed | Assigned material route handler, immediate owner/guard and relevant scenario evidence inspected; source/test, not runtime proof. |
| R0296 | UC-OMR-032 | source_reviewed | Setup OMR Test page derives material readiness and approved compatible template/booklet choices. |
| R0297 | UC-OMR-032 | source_reviewed | Starts server-owned diagnostic run for selected template/booklet/set. |
| R0298 | UC-OMR-032 | source_reviewed | Projects safe status for diagnostic-only run identity. |
| R0299 | UC-OMR-032 | source_reviewed | Returns only projected sensitive diagnostic evidence with HMAC and content-hash checks. |
| R0300 | UC-OMR-033 | source_reviewed | Starts validated diagnostic capture through diagnostic-only authority. |
| R0301 | UC-OMR-033 | source_reviewed | Retries capture only when route capture ID matches body and belongs to diagnostic run. |
| R0302 | UC-OMR-033 | source_reviewed | Runs separately revision/idempotency-bound diagnostic comparison. |
| R0303 | UC-OMR-033 | source_reviewed | Completes diagnostic run only, not production batch or score commit. |
| R0304 | UC-OMR-033 | source_reviewed | Reviews route-bound diagnostic item using capture/evidence/revision hashes. |
| R0305 | UC-OMR-034 | source_reviewed | Starts diagnostic-only QR-disabled pending capture set with both catalog and scoring capabilities. |
| R0306 | UC-OMR-034 | source_reviewed | Confirms identity for diagnostic-only pending set after run authority check. |
| R0340 | UC-OMR-002 | source_reviewed | Assigned material route handler, immediate owner/guard and relevant scenario evidence inspected; source/test, not runtime proof. |
| R0341 | UC-OMR-002 | source_reviewed | Assigned material route handler, immediate owner/guard and relevant scenario evidence inspected; source/test, not runtime proof. |
| R0342 | UC-OMR-002 | source_reviewed | Assigned material route handler, immediate owner/guard and relevant scenario evidence inspected; source/test, not runtime proof. |
| R0344 | UC-OMR-010 | source_reviewed | Direct studio redirect and draft owner guard inspected. |
| R0345 | UC-OMR-002 | source_reviewed | Assigned material route handler, immediate owner/guard and relevant scenario evidence inspected; source/test, not runtime proof. |
| R0346 | UC-OMR-002 | source_reviewed | Assigned material route handler, immediate owner/guard and relevant scenario evidence inspected; source/test, not runtime proof. |
| R0347 | UC-OMR-002 | source_reviewed | Assigned material route handler, immediate owner/guard and relevant scenario evidence inspected; source/test, not runtime proof. |
| R0349 | UC-OMR-019 | source_reviewed | Read-only diagnostics handler branches inspected. |
| R0350 | UC-OMR-010 | source_reviewed | Direct draft studio owner guard inspected. |
| R0351 | UC-OMR-010 | source_reviewed | Private asset owner/compiled association and uploaded print-proof denial inspected. |
| R0352 | UC-OMR-010 | source_reviewed | Owner guard and metadata-only projection inspected. |
| R0353 | UC-OMR-020 | source_reviewed | Owner-scoped challenge creation pins source/mode/method/page/plan and requires current digital verification. |
| R0354 | UC-OMR-017 | source_reviewed | Compile adapter and final compile guard/transaction inspected. |
| R0355 | UC-OMR-015 | source_reviewed | Compose adapter, error handling and composition Action inspected. |
| R0356 | UC-OMR-014 | source_reviewed | Mapping adapter and validation Action inspected. |
| R0357 | UC-OMR-014 | source_reviewed | Marker selection adapter and profile Action inspected. |
| R0358 | UC-OMR-015 | source_reviewed | Materialization adapter and artifact Action inspected. |
| R0359 | UC-OMR-014 | source_reviewed | Overlay adapter and validation Action inspected. |
| R0360 | UC-OMR-013 | source_reviewed | Page structure adapter and lock/invalidation Action inspected. |
| R0361 | UC-OMR-015 | source_reviewed | Preview adapter and worker/materializer Action inspected. |
| R0362 | UC-OMR-012 | source_reviewed | Upload adapter, request, idempotent ingest Action and queue job inspected. |
| R0363 | UC-OMR-012 | source_reviewed | Cancel adapter owner/status guard and audit behavior inspected. |
| R0364 | UC-OMR-012 | source_reviewed | Run status adapter owner guard inspected. |
| R0365 | UC-OMR-012 | source_reviewed | Page confirmation adapter and locked final Action inspected. |
| R0366 | UC-OMR-013 | source_reviewed | Rectification adapter, error mapping and crop Action inspected. |
| R0367 | UC-OMR-014 | source_reviewed | Studio adapter and final atomic validation owner inspected. |
| R0368 | UC-OMR-016 | source_reviewed | Verification adapter replay/current-target logic and status/evidence guards inspected. |
| R0369 | UC-OMR-028 | source_reviewed | Queues marker calibration artifact rendering for the profile and audits request. |
| R0370 | UC-OMR-028 | source_reviewed | Validates evidence and marker asset hash before transactional profile qualification. |
| R0371 | UC-OMR-002 | source_reviewed | Assigned material route handler, immediate owner/guard and relevant scenario evidence inspected; source/test, not runtime proof. |
| R0372 | UC-OMR-032 | source_reviewed | Capability-gated legacy diagnostic raster endpoint restricts file name and serves stored private no-store raster. |
| R0373 | UC-OMR-027 | source_reviewed | Read-only derived run-status projection after run-access check. |
| R0374 | UC-OMR-027 | source_reviewed | Private run-scoped asset response validates reference, source policy and hashes. |
| R0375 | UC-OMR-022 | source_reviewed | Submits idempotent method/challenge/page-bound capture for asynchronous analysis. |
| R0376 | UC-OMR-023 | source_reviewed | Per-item review resource chain, selected method/page and evidence revision/hash checks inspected; review cannot create qualification. |
| R0377 | UC-OMR-024 | source_reviewed | Explicitly selects a passing attempt within method/page and target version boundary. |
| R0378 | UC-OMR-025 | source_reviewed | Repairs stale challenge assets only before capture and while target remains pinned. |
| R0379 | UC-OMR-025 | source_reviewed | Supersedes drifted candidate quick rehearsal and starts fresh digital reverification only before capture. |
| R0380 | UC-OMR-027 | source_reviewed | Read-only diagnostic report projection; not qualification evidence by itself. |
| R0381 | UC-OMR-027 | source_reviewed | Returns redacted diagnostic report as a private no-store attachment. |
| R0382 | UC-OMR-027 | source_reviewed | Validates/paginates run evidence and supports private ETag response. |
| R0383 | UC-OMR-026 | source_reviewed | Retakes one method/page with expected page version and idempotency key. |
| R0384 | UC-OMR-021 | source_reviewed | Prepares/reuses method-specific actual-size physical challenge PDF. |
| R0385 | UC-OMR-021 | source_reviewed | Records method/challenge-specific print acknowledgement after current binding checks. |
| R0386 | UC-OMR-029 | source_reviewed | Checks full compiled methods/pages/exact recovery but refuses qualification absent genuine printer/device provenance. |
| R0387 | UC-OMR-026 | source_reviewed | Retries/resumes physical run at print/capture boundary while preserving prior evidence. |
| R0388 | UC-OMR-023 | source_reviewed | Human capture review cannot manufacture exact vector recovery or qualification. |
| R0389 | UC-OMR-018 | source_reviewed | Complete route adapter, request and transaction inspected; successful activation currently blocked by explicit provenance guard. |
| R0390 | UC-OMR-030 | source_reviewed | Returns template version scope-filtered blank instances and QR-disabled issuance projection. |
| R0391 | UC-OMR-030 | source_reviewed | Supersedes scoped instance through idempotent transition Action. |
| R0392 | UC-OMR-030 | source_reviewed | Voids scoped instance through idempotent transition Action. |
| R0393 | UC-OMR-031 | source_reviewed | Queues blank print operation and returns actor/template-bound job outcome, not physical print proof. |
| R0394 | UC-OMR-017 | source_reviewed | Authenticated native JSON download handler and compiled bundle fallback inspected. |
| R0395 | UC-OMR-002 | source_reviewed | Assigned material route handler, immediate owner/guard and relevant scenario evidence inspected; source/test, not runtime proof. |
| R0396 | UC-OMR-002 | source_reviewed | Assigned material route handler, immediate owner/guard and relevant scenario evidence inspected; source/test, not runtime proof. |
| R0397 | UC-OMR-002 | source_reviewed | Assigned material route handler, immediate owner/guard and relevant scenario evidence inspected; source/test, not runtime proof. |
| R0398 | UC-OMR-032 | source_reviewed | Diagnostic test-capture upload gates against marker-bearing target and remains read-only/unqualified. |

## 4. Non-HTTP entrypoints

Discovered scheduled, queued, CLI and worker entrypoints with scope limits. No job/command was run.

| Entrypoint | Use case(s) | Source | Evidence | Scope limit |
|---|---|---|---|---|
| JOB-OMR-CAPTURE-ANALYSIS | UC-OMR-037, UC-OMR-022 | system/app/Jobs/Assessment/AnalyzeOmrCaptureSheetJob.php:16-69 | source_reviewed | Retry policy and failure callback identified; called RunOmrSheetAnalysis body not fully traced. Analysis runs after capture reservation commit; target drift or worker exceptions fail the retained attempt and operation. Job retry schedule, job failed callback and queue execution are unverified. Analysis runs after capture reservation commit; target drift or worker exceptions fail the retained attempt and operation. Job retry schedule, job failed callback and queue execution are unverified. |
| JOB-OMR-PHYSICAL-ATTEMPT | UC-OMR-020 | system/app/Jobs/Assessment/AnalyzeOmrTemplateVerificationCaptureJob.php:13-30 | source_reviewed | Delegates immutable capture analysis; owner internals not fully reviewed. |
| JOB-OMR-VERIFY-MATRIX | UC-OMR-016 | system/app/Jobs/Assessment/RunOmrTemplateVerificationJob.php:46-62; system/app/Jobs/Assessment/RunOmrTemplateVerificationVariantJob.php:42-80 | unverified | Coordinator pins candidate mapping/artifact/proof plan and queues variant jobs after commit; variant work preserves evidence, fails on unsuccessful exact clean recovery or no-go variant, and records pass only if target remains current. Worker algorithms and actions beyond orchestration not fully reviewed. |
| JOB-OMR-DIGITAL-PROOF | UC-OMR-016 | system/app/Jobs/Assessment/GenerateOmrDigitalProofJob.php:13-33 | source_reviewed | Delegates generator; worker/dependency details not fully reviewed. Synthetic/source proof only; no live worker execution. Synthetic/source proof only; no live worker execution. |
| JOB-OMR-SOURCE-PAGES | UC-OMR-002 | system/app/Jobs/Assessment/RenderOmrSourcePagesJob.php:26-55,127-170 | unverified | Source-run binding and locking observed; complete conversion/failure behavior not reviewed. |
| JOB-OMR-BLANK-PRINT | UC-OMR-031 | system/app/Jobs/Assessment/RenderOmrBlankInstanceBatchJob.php:27-82 | unverified | Entrypoint, pinned asset and QR-disabled dispatch identified; full render/rollback branches not read. |
| JOB-OMR-MARKER-CALIBRATION | UC-OMR-020, UC-OMR-028 | system/app/Jobs/Assessment/RenderOmrMarkerCalibrationArtifactJob.php:15-50 | unverified | Entry point only. One try and 300 second timeout; generation and failure audit bodies inspected. No queue execution observed. One try and 300 second timeout; generation and failure audit bodies inspected. No queue execution observed. |
| JOB-OMR-TEMP-ASSET-GC | UC-OMR-002 | system/app/Jobs/Assessment/GcOmrCanonicalTempAssetsJob.php:15-58 | unverified | Scheduled daily; deletion safety branches not fully reviewed. |
| CMD-OMR-RECOVER-STALE | UC-OMR-037 | system/app/Console/Commands/Assessment/RecoverStaleOmrRunsCommand.php:18-108; system/routes/console.php:8 | unverified | Scheduled each minute; command recovery transaction/failure behavior only partially reviewed. |
| CMD-OMR-PRUNE-STAGED | UC-OMR-002 | system/app/Console/Commands/PruneStagedBundles.php:19-38 | unverified | Optional dry-run command; full deletion boundary not reviewed. |
| CMD-OMR-RECONCILE-PHYSICAL | UC-OMR-020 | system/app/Console/Commands/ReconcileOmrPhysicalRuns.php:11-28 | unverified | Explicit command; coordinator transition body not reviewed. |
| CMD-OMR-CANONICAL-PARITY | UC-OMR-002, UC-OMR-016 | system/app/Console/Commands/Assessment/OmrCanonicalParityCommand.php:38-108 | unverified | CLI parity verifier identified; full semantic checks not reviewed. |
| CMD-OMR-PHYSICAL-CORPUS | UC-OMR-020 | system/app/Console/Commands/Assessment/RunOmrPhysicalCorpusCommand.php:14-56 | unverified | Reads manifest and baseline, runs corpus; command not executed and runner not fully reviewed. |
| CMD-OMR-DEMO-SEED | UC-OMR-001, UC-OMR-035 | system/app/Console/Commands/Demo/SeedPipelineCommand.php:38-49 | unverified | Local/testing pipeline precondition only; no seeder execution or exhaustive caller trace. |
| SCHEDULE-OMR | UC-OMR-002, UC-OMR-037 | system/routes/console.php:8-10 | source_reviewed | Stale analysis recovery runs every minute; temp asset GC daily; result-sheet:prune also scheduled but downstream OMR artifact deletion not traced. |
| CMD-RESULT-SHEET-PRUNE-OMR-ASSETS | UC-OMR-031 | system/app/Console/Commands/PruneResultSheetPrintJobs.php:91-94; system/routes/console.php:9 | unverified | Daily result-sheet prune contains a QR-disabled OMR artifact path; full cleanup conditions not reviewed. |
| JOB-OMR-SOURCE-RENDER | UC-OMR-012 | system/app/Jobs/Assessment/RenderOmrSourcePagesJob.php | source_reviewed | Queued after commit; document converter/parser internals and runtime cancellation timing not verified. Queued after commit; document converter/parser internals and runtime cancellation timing not verified. |
| JOB-OMR-DIGITAL-RUN | UC-OMR-016, UC-OMR-017 | system/app/Jobs/Assessment/RunOmrTemplateVerificationJob.php | source_reviewed | Run target pinning and worker failure status reviewed at entry; inference algorithm/OMRChecker internals not reviewed. Run target pinning and worker failure status reviewed at entry; inference algorithm/OMRChecker internals not reviewed. |
| JOB-OMR-DIGITAL-VARIANT | UC-OMR-016 | system/app/Jobs/Assessment/RunOmrTemplateVerificationVariantJob.php | source_reviewed | Variant continuation is asynchronous; provider/detector internals not independently verified. Variant continuation is asynchronous; provider/detector internals not independently verified. |
| JOB-OMR-CANONICAL-GC | UC-OMR-015, UC-OMR-016 | system/app/Jobs/Assessment/GcOmrCanonicalTempAssetsJob.php | source_reviewed | Cleanup path only; no scheduled invocation or storage runtime inspected. Cleanup path only; no scheduled invocation or storage runtime inspected. |
| JOB-OMR-BLANK-RENDER | UC-OMR-031 | system/app/Jobs/Assessment/RenderOmrBlankInstanceBatchJob.php | source_reviewed | Job identified as queued print renderer; its body and physical printer integration were not reviewed. Job identified as queued print renderer; its body and physical printer integration were not reviewed. |
| ACTION-OMR-PENDING-PAGE-ANALYSIS | UC-OMR-034, UC-OMR-036 | system/app/Assessment/Actions/Omr/CaptureOmrPendingPage.php:192 | source_reviewed | Analysis is invoked after persisted page evidence; analyzer and external inference internals are not reviewed or exercised. Analysis is invoked after persisted page evidence; analyzer and external inference internals are not reviewed or exercised. |
| JOB-OMR-DIGITAL-RETRY | UC-OMR-026 | system/app/Assessment/Actions/Omr/Verification/RetryOmrTemplateVerification.php:74-88 | source_reviewed | Digital retry job dispatches after commit; physical retries explicitly do not dispatch this digital job. Digital job internals are outside slice. Digital retry job dispatches after commit; physical retries explicitly do not dispatch this digital job. Digital job internals are outside slice. |

Static public assets and conditional production-only routes outside the captured local route denominator were not exhaustively enumerated. Python worker boundaries were inspected; detector algorithms, auxiliary children and OMRChecker internals remain unverified.

## 5. Cross-domain handoffs and unresolved evidence

| From use case | To domain/boundary | Condition | Contract/source | Gap |
|---|---|---|---|---|
| UC-OMR-001 | examination | Finalized booklet selected as exam session material. | openspec/changes/omr-operational-scanner-completion/HANDOFF.md:70-75 | Exam-session binding Action and caller tests not traced. |
| UC-OMR-035/037/039 | grading | Separate routes R0127, R0130-R0135, R0141-R0146, R0158-R0162, R0164-R0169 own scanner capture/identity/review/adoption/batch-confirm adapters. | system/app/Assessment/Actions/Omr/AdoptOmrPendingCaptureSet.php:30-; system/app/Assessment/Actions/Omr/ConfirmOmrCaptureBatch.php:21-280; system/tests/Feature/Assessment/OmrEffectiveAnswerProjectionTest.php:181-1095 | These route IDs are excluded from OMR snapshot and assigned to grading. Batch confirmation atomically commits score_records; grading-session finalization is a separate action/workflow. |
| UC-OMR-017 | omr_qualification | Compiled candidate requires current physical qualification and trusted provenance before normal activation. | system/app/Assessment/Actions/Omr/Canonical/ActivateOmrCanonicalTemplate.php:30-80 | Trusted printer/device provenance is unavailable; action fails closed. |
| UC-OMR-016 | inference | Digital run evaluates current artifact, mapping and source hashes. | system/app/Assessment/Actions/Omr/Canonical/CompileOmrCanonicalDraft.php:72-96 | Detector algorithm and production worker health are not live verified. |
| UC-OMR-012 | private_media | Uploaded source and rectified pages require private asset retrieval. | system/app/Http/Controllers/Setup/OmrCanonicalTemplateController.php:153-175 | Deployment storage policy not runtime checked. |
| UC-OMR-030 | assessment-materials | Blank instance registration, status list or transition binds to a selected compiled template version. | system/app/Http/Controllers/Setup/OmrCanonicalTemplateController.php:1953-2068 | Physical blank custody and non-OMR institutional issuance processes are not established by these routes. |
| UC-OMR-031 | printing | Print request creates/reuses print job and asynchronous renderer processes it. | system/app/Assessment/Actions/Omr/Canonical/PrintOmrBlankInstances.php:27-155 | Queued/ready print status is not verified physical output or printer/device provenance. |
| UC-OMR-032 | assessment-materials | Diagnostic start pins template version, booklet version and declared set. | system/app/Assessment/Actions/Omr/Operational/StartOmrDiagnosticRun.php:30- | Diagnostic exercise is not physical qualification or activation evidence. |
| UC-OMR-036 | examination | Production set start checks the current exam material snapshot and roster-backed session. | system/app/Assessment/Actions/Omr/StartOmrPendingCaptureSet.php:35-143 | Physical page provenance and custody require real operator/device evidence. |
| UC-OMR-038 | grading | Item review stores human decision revision separately from sheet-level batch confirmation. | system/app/Assessment/Actions/Omr/RecordOmrItemReviewDecision.php:26-506 | Downstream grading finalization/release remains outside this item decision. |
| UC-OMR-039 | grading | Production batch confirmation derives and commits eligible score records. | system/app/Assessment/Actions/Omr/ConfirmOmrCaptureBatch.php:21-281 | Session finalization and result release are distinct downstream actions. |
| UC-OMR-022 | omr-inference | A reserved physical attempt reaches asynchronous analysis using pinned target and page bindings. | openspec/changes/omr-dual-mode-and-flexible-paper-lifecycle/HANDOFF.md:9,71-76 | Worker contract evidence is recorded in HANDOFF and test doubles, not independently audited worker internals or genuine hardware provenance. |
| UC-OMR-023 | omr-review | A current selected method/page capture has item-level machine evidence requiring human disposition. | system/app/Http/Controllers/Setup/OmrVerificationItemReviewController.php:39-85; system/app/Assessment/Actions/Omr/RecordOmrItemReviewDecision.php:96-240 | Verification context resolver and remaining action validators need full source inspection for complete review decision branch evidence. |
| UC-OMR-028 | omr-marker-profile | Fiducial target requires a qualified profile bound to current marker asset. | system/app/Assessment/Omr/Canonical/OmrMarkerProfileService.php:88-145; system/app/Assessment/Actions/Omr/Canonical/RunOmrPhysicalQualification.php:93-101 | Submitted printer/device/paper fields are not independently trusted attestation. |
| UC-OMR-029 | omr-template-activation | Physical qualification would gate production activation after full exact method/page recovery. | system/app/Assessment/Actions/Omr/Canonical/RunOmrPhysicalQualification.php:103-183; openspec/changes/omr-dual-mode-and-flexible-paper-lifecycle/design.md:78-82,177-179 | Handler always refuses with physical_provenance_unavailable; physical corpus, trusted printer/device provenance, and supplier capture remain unverified. |
| UC-OMR-025 | omr-digital-verification | Candidate quick challenge restart is requested after target drift with no captures. | system/app/Assessment/Actions/Omr/Verification/RestartOmrPhysicalChallenge.php:90-125 | New digital worker dispatch and callback internals were not read. |

Current physical gates remain open: genuine printed institutional sheets, trusted printer/device provenance, complete relevant page/mode positive/adversarial corpus, genuine mark/identity ground truth and successful real device capture. Synthetic fixtures, a generated page, a provider-simulated test response, diagnostic review, print acknowledgement, hand-entered calibration values or a source-code PASS do not establish those facts. QR-disabled diagnostic evidence-to-review bridge remains an unapproved contract. Preview-file contents and callers remain outside this source review.

## 6. Activity diagrams

These are source-derived actor-lane activity views, not physical qualification or runtime observations. No answer-key values are modeled. Source endpoints/routes without a source citation in an individual use-case paragraph have line-specific references in the JSON `source_evidence` arrays.

### Booklet and Set authoring through finalization (UC-OMR-001)

~~~mermaid
flowchart TD
  subgraph Staff[Booklet author]
    A([Entry: Exam Materials]) --> B[Create draft and bind active immutable Answer Sheet]
    B --> C{Stored questions or answer keys only?}
    C -->|Stored questions| D[Save question content and answer metadata]
    C -->|Keys only| E[Save per-Set key metadata]
    D --> F[Choose Set mode and generate deterministic Sets]
    E --> F
    F --> G{Required question and Set contracts complete?}
    G -->|No| H[Correct draft; lock conflict requires refresh]
    H --> D
    H --> E
    G -->|Yes| I[Finalize booklet]
  end
  subgraph Owner[Booklet Actions and contract query]
    J[Lock draft, check capability/version/sheet contract]
    K{Draft still editable and no forbidden references?}
    L[Persist hashes, final Set state and audit transaction]
    M[Reject conflict or invalid/incomplete contract]
  end
  B --> J
  J --> K
  K -->|No| M
  K -->|Yes| C
  I --> L --> X([Exit: immutable finalized booklet; no session is finalized])
  G -. missing/invalid .-> M
~~~

## 6. Actor-lane activity diagrams

### Source ingestion, page ordering and authoring (UC-OMR-010..015)

~~~mermaid
flowchart LR
  subgraph Staff[Authorized OMR staff]
    A([Entry: sheet index]) --> B[Create generated draft or choose uploaded original]
    B --> C[Upload source with key / crop page]
    C --> D[Review every page and explicitly confirm/reject]
    D --> E[Reorder/add/remove pages before mapping]
    E --> F[Set recognition guides, identity method and question inventory]
  end
  subgraph App[Actions, storage and worker]
    G{Owner, source kind and draft editable?}
    H[Claim idempotent ingest, hash/store source, invalidate old target]
    I[Queue source conversion after commit]
    J{Requested pages complete and lock current?}
    K[Persist ordered pages and decisions]
    L{Crop corrected or mapping valid?}
    M[Save atomically with lock, audit and hashes]
    N[Reject / remain draft; no current mapping]
  end
  C --> G
  G -->|No| N
  G -->|Yes| H --> I --> D
  D --> J
  J -->|No, missing/rejected/stale| N
  J -->|Yes| K --> E --> F --> L
  L -->|No| N
  L -->|Yes| M --> X([Exit: authored candidate, not proof])
~~~

### Materialize, digital proof and compile (UC-OMR-015..017)

~~~mermaid
flowchart LR
  subgraph Staff[OMR author]
    A([Entry: saved mapping]) --> B[Compose and materialize candidate]
    B --> C[Preview clean page]
    C --> D[Start digital verification with idempotency key]
  end
  subgraph System[Actions and asynchronous worker]
    E{Lock/source/mapping current?}
    F[Build artifact set and pin hashes]
    G{Worker succeeds on same current target?}
    H[Persist run evidence and proof hashes]
    I{Compile guards pass?}
    J[Compile native bundle]
    K{Lock, asset ownership and hashes still match?}
    L[Pin assets, immutable version, audit]
    N[Failure, stale target, unavailable worker; no compile]
  end
  B --> E
  E -->|No| N
  E -->|Yes| F --> C --> D --> G
  G -->|No / stale / failed| N
  G -->|Yes| H --> I
  I -->|No proof/mapping/profile mismatch| N
  I -->|Yes| J --> K
  K -->|No| N
  K -->|Yes| L --> X([Exit: compiled draft version])
~~~

### Compile to activation attempt (UC-OMR-017..018)

~~~mermaid
flowchart LR
  subgraph Staff[Authorized OMR staff]
    A([Entry: compiled version]) --> B[Request activation]
  end
  subgraph Owner[Activation Action]
    C{Draft version and qualification evidence current?}
    D{Fiducial profile still qualified and hash-pinned?}
    E{Trusted printer/device provenance verifiable?}
    F[Atomic retire old active; activate target; audit]
    G[Reject; leave previous active unchanged]
  end
  B --> C
  C -->|No| G
  C -->|Yes| D
  D -->|Mismatch| G
  D -->|Yes or document-bound| E
  E -->|Unavailable: current state| G
  E -->|Verified, intended future gate| F --> X([Exit: active version])
~~~

## 6. Activity diagrams

Source-derived software paths only; no diagram represents physical-device provenance or genuine paper observation.

### A. Print → capture → select → qualification attempt (UC-OMR-020..024, UC-OMR-029)

```mermaid
flowchart TD
  subgraph Staff[OMR-authorized staff]
    A([Entry: choose physical method]) --> B[Request challenge / prepare print]
    B --> C[Print physical page outside verified software boundary]
    C --> D[Submit camera or uploaded page and bindings]
    D --> E{Worker report status?}
    E -->|pass, exact vector and gates| F[Review evidence if desired]
    E -->|ambiguous or gate fail| G[Review capture; do not infer pass]
    F --> H[Explicitly select passing attempt for method/page]
    H --> I{All methods/pages selected?}
    I -->|no| D
    I -->|yes| J[Request full qualification]
    G --> K([Exit: needs review / fail; qualification unavailable])
  end
  subgraph System[Application and worker]
    B --> B1{Current digital pass and valid target?}
    B1 -->|no| X([Exit: denied/stale; no challenge])
    B1 -->|yes| B2[Pin method, target, plan, vector, page set]
    B2 --> B3[Persist challenge assets and awaiting_print/capture]
    D --> D1{Challenge/method/page/hashes/current target valid?}
    D1 -->|no| Y([Exit: conflict/validation; no accepted attempt])
    D1 -->|yes| D2[Idempotency claim and single active attempt transaction]
    D2 --> D3[Persist private input, commit, dispatch analysis]
    D3 --> D4[Preflight, analyze, persist evidence, compare exact vector]
    D4 --> E
    H --> H1{Passing attempt current and method/page-bound?}
    H1 -->|no| Z([Exit: stale/invalid selection])
    H1 -->|yes| H2[Transactionally select attempt; version/audit]
    J --> J1{Full run, compiled target, both methods, all pages, exact recovery?}
    J1 -->|no| P([Exit: qualification refused])
    J1 -->|yes| J2[Derive readiness and provenance checks]
    J2 --> J3([Exit: physical_provenance_unavailable; no success audit/manifest])
  end
```

### B. Retake / stale-target recovery (UC-OMR-025..026)

```mermaid
flowchart TD
  subgraph Staff[OMR-authorized staff]
    A([Entry: stale reference, failed page, or target drift]) --> B{What is stale?}
    B -->|challenge rendering only; no captures| C[Request regenerate]
    B -->|page attempt needs replacement| D[Retake method/page with expected page version]
    B -->|candidate target drift; quick rehearsal; no evidence| E[Request restart]
    B -->|failed/recoverable run| F[Request retry]
    D --> G[Submit replacement capture]
    G --> H[Select exact passing replacement]
    E --> I[Run fresh digital verification]
    I --> J{Digital pass current?}
    J -->|yes| K[Create new quick physical challenge]
    J -->|no| L([Exit: digital failure/review; no physical reuse])
  end
  subgraph System[Application, worker, and durable state]
    C --> C1{Allowed status and zero captures?}
    C1 -->|no| M([Exit: evidence/state conflict])
    C1 -->|yes| C2{Reference already current?}
    C2 -->|yes| C3([Exit: return unchanged reference])
    C2 -->|no| C4[Rebind pinned target and atomically swap assets/audit]
    D --> D1{Expected page version current?}
    D1 -->|no| N([Exit: stale page version])
    D1 -->|yes| D2[Invalidate selected pointer; increment page version]
    G --> G1[Reserve new immutable attempt; analyze async]
    H --> H1{Exact pass, current method/page bindings?}
    H1 -->|no| O([Exit: retain failed attempt; no selection])
    H1 -->|yes| H2[Set selected pointer and preserve history]
    E --> E1{Candidate owner, quick mode, no capture, target changed?}
    E1 -->|no| Q([Exit: restart refused])
    E1 -->|yes| E2[Materialize current target; supersede old run and start digital run]
    F --> F1[Resume physical print/capture boundary; preserve past evidence]
    F1 --> R([Exit: awaiting print/capture or retry conflict])
  end
```

## Actor-lane activity diagrams

Source-derived, not runtime exercised. Unknown physical possession/printing is deliberately not modeled as a server-confirmed node.

```mermaid
flowchart TD
  subgraph Assessment_catalog_operator[Assessment catalog operator]
    D0([Start diagnostic request]) --> D1{Catalog capability and material scope?}
    D1 -- denied --> DERR([Denied or material not found])
    D1 -- allowed --> D2[Start diagnostic run with pinned template booklet set]
    D2 --> D3[Capture or retry diagnostic image]
    D3 --> D4{Run phase revision and capture identity current?}
    D4 -- stale invalid foreign --> DREC([Refresh safe status; no successful transition])
    D4 -- yes --> D5[Inspect evidence and record item review]
    D5 --> D6{Review evidence hashes and versions current?}
    D6 -- no --> DREC
    D6 -- yes --> D7[Compare diagnostic evidence]
    D7 --> D8{Diagnostic requirements satisfied?}
    D8 -- no --> D9[Retake or record another review]
    D9 --> D3
    D8 -- yes --> D10[Complete diagnostic run]
    D10 --> DEND([Diagnostic state complete; no production scores])
  end
  subgraph OMR_diagnostic_authority[OMR diagnostic authority]
    DA[Load diagnostic-only run; authorize scoped actor; project safe commands]
    DB[Closed enum dispatch to diagnostic Actions]
    DC[Lock revisions, evidence and lifecycle; audit transition]
  end
  D2 -. authority .-> DA
  D3 -. dispatch .-> DB
  D5 -. dispatch .-> DB
  D7 -. dispatch .-> DB
  D10 -. dispatch .-> DB
  DA --> DB --> DC
```

```mermaid
flowchart TD
  subgraph Scoring_operator[Scoring operator]
    P0([Open nested session and batch]) --> P1{Capability and institution cycle scope?}
    P1 -- denied --> PERR([Denied or not found])
    P1 -- allowed --> P2{Signed QR or QR-disabled material?}
    P2 -- signed QR --> P3[Capture production sheet]
    P2 -- QR-disabled --> P4[Start pending capture from printed issuance or allocated stock]
    P4 --> P5[Capture ordered pages; retake only with reason]
    P5 --> P6{All pages paired; identity resolved; pin and revision current?}
    P6 -- no --> P7[Show missing conflict stale or invalid recovery]
    P7 --> P5
    P6 -- yes --> P8[Adopt into reviewable production sheet]
    P3 --> P9[Resolve applicant or duplicate when required]
    P8 --> P9
    P9 --> P10[Review sheet and item evidence]
    P10 --> P11{Batch current and eligible for score commit?}
    P11 -- no --> P12([Keep unresolved; refresh or correct evidence])
    P11 -- yes --> P13[Confirm production batch]
    P13 --> P14([Commit server-derived eligible scores])
  end
  subgraph Production_authority[OMR production authority and Actions]
    PA[Load exact production session batch actor and scoped material]
    PB[Check command projection and expected workbench revision]
    PC[Lock pinned page set; hash custody claims actor and expiry]
    PD[Append evidence and audit; adopt only after valid pairing]
    PE[Confirm batch transaction writes score provenance]
  end
  P0 -. status .-> PA
  P3 -. command .-> PB
  P4 -. source claim .-> PC
  P5 -. capture .-> PC
  P8 -. adoption .-> PD
  P13 -. final command .-> PE
```

## 7. Manual disposition

- Explain with caveat: source-derived booklet and key-metadata boundary, generated/uploaded sheet authoring, compilation, digital evidence, worker and capture/review state transitions, blank printing/custody, diagnostic isolation, and production batch score commit. Cite each as source/test evidence, not observed runtime behavior.
- Operator-only: manual page decisions, human identity resolution, duplicate disposition and evidence reviews where an authorized staff decision is part of the contract.
- Blocked: successful physical qualification/activation, real print/device attestation, institutional OMR accuracy claims and genuine physical capture claims until required evidence exists.
- Explain with caveat only for public static preview routes: closure returns the named static public file; static contents/current use were not assessed, and these routes do not constitute a validated workflow.
