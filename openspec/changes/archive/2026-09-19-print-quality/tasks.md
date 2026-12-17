# Tasks: Print Quality & Architecture Hardening

## 1. Schema & Single-Sheet Foundation

- [x] 1.1 Create migration for `print_job_items` table, `is_preview` on `print_jobs`, and normalize `result_sheet_templates.logical_unit`.
- [x] 1.2 Update `PrintJob` model relations and create `PrintJobItem` relationships.
- [x] 1.3 Purge `_2` dual-slot keys and crosswise constants from catalog, analyzer, placeholder service, CSS, and renderer.
- [x] 1.4 Update focused tests for the single-applicant document paradigm.

## 2. Pipeline Stage Execution & Bus::batch

- [x] 2.1 Implement `FillAndConvertJob` with item status transitions and per-item timestamping.
- [x] 2.2 Implement `AssemblePrintJob` for the batch tail and merged PDF.
- [x] 2.3 Refactor `RequestResultSheetPrint` to dispatch a Laravel `Bus::batch` of `FillAndConvertJob` and a completion `AssemblePrintJob` after commit.
- [x] 2.4 Add direct job tests for item retry, item failure isolation, batch completion, and idempotent assembly.
- [x] 2.5 Preserve per-item PDF/DOCX plus merged PDF, merged DOCX, and DOCX ZIP outputs with checksums and retention paths.

## 3. PDF Preview Seam & Queries

- [x] 3.1 Wire `ResultSheetPreviewRenderer` through one controller seam; HTML uses instant PDF, DOCX/ODT creates and dispatches a tagged preview job and returns a pollable PDF iframe URL.
- [x] 3.2 Implement `PrintJobHistoryQuery` for session-scoped job and item breakdown.
- [x] 3.3 Implement `ReleaseOverviewQuery` for session printed/unprinted counts.
- [x] 3.4 Extend `result-sheet:prune` for preview TTL and item-level DOCX/PDF artifacts.

## 4. Shared UI/UX Components & Pages

- [x] 4.1 Build collapsible `GuidePanel`, `GuideSection`, `CopyableGroup`, and `CopyableItem` with fallback clipboard behavior.
- [x] 4.2 Build unified `ResultSheetTemplateEditor` for Create/Edit with PDF iframe preview and DOCX preview polling.
- [x] 4.3 Update template gallery and editor pages.
- [x] 4.4 Integrate `MarkPrintedDialog` after PDF/DOCX/ZIP download and browser print on single, bulk, and batch surfaces.
- [x] 4.5 Show item-level stages (`queued`, `filling`, `converting`, `ready`, `failed`) in `PrintJobCard` and history.
- [x] 4.6 Update Release overview, PrintBatch, single, and bulk pages.
- [x] 4.7 Harden print-safety CSS so only the sheet prints.
- [x] 4.8 Add the approved paste cue animation: document opening → Ctrl+V keycaps → checkmark, one short loop, reduced-motion fallback.

## 5. Verification & Handoff

- [x] 5.1 Run the full backend test suite after the final pipeline/UI changes.
- [x] 5.2 Build frontend assets after the final Svelte changes.
- [x] 5.3 Validate OpenSpec strictly before implementation continues.
- [x] 5.4 Update `HANDOFF.md`, master reference checkpoint, and browser evidence after final verification.

## 6. OMR Characterization and Shared-Seam Proof

- [x] 6.1 Characterize the master OMR studio behavior for viewport, pan/zoom/fit, millimeter margins, history, selection, layers, locks, duplicate/delete, autosave, lock conflict, and compiled output.
- [x] 6.2 Define the smallest future shared interfaces for history, page geometry, viewport, selection, and layers; reject any interface carrying OMR, result-sheet, or future roster-poster fields.
- [x] 6.3 Record the master OMR reference contract and characterization evidence without importing or mutating the missing OMR implementation in this stale printing worktree.
- [x] 6.4 Defer actual OMR migration/extraction until this worktree is synchronized with master and a second in-tree consumer proves the seam.
## 7. Result-Sheet Builder Contract and Persistence

- [x] 7.1 Define and fixture the versioned builder document schema, component union, binding catalog, compiler version, diagnostics, and schema migration contract.
- [x] 7.2 Add `source_kind`, `builder_schema_version`, `builder_json`, `compiled_html`, `compiler_version`, and `lock_version` persistence with constraints and casts.
- [x] 7.3 Add optimistic-lock, replay, unknown-version, migration, reload-fidelity, and deterministic-compilation tests.
- [x] 7.4 Preserve existing HTML rows explicitly until converted; keep the official DOCX active by default.

## 8. Result Sheet Studio

- [x] 8.1 Build the full-bleed result-sheet studio shell with canvas pan/zoom/fit, paper size, orientation, margins, palette, drag/drop, click-to-add, selection, layers, inspector, locks, duplicate/delete, undo/redo, explicit save status, and no speculative server autosave.
- [x] 8.2 Add institution header, applicant identity/field, examination details, overall score, recommendation, signature, note, footer/page number, text, image, divider, and spacer components.
- [x] 8.3 Add the dynamic score-table component with configured columns, active-area ordering, empty behavior, overflow diagnostics, and frozen-rating bindings.
- [x] 8.4 Add millimeter geometry, typography, alignment, spacing, border/background, binding, layer, and lock inspector controls.
- [x] 8.5 Exclude QR, fiducials, bubbles, rasterization, OMR capture, native mapping, and document-ingestion controls from the result-sheet adapter.

## 9. Compilation and Verification

- [x] 9.1 Compile versioned builder state into deterministic read-only HTML and route both preview and printing through `ResultSheetRenderer -> PrintRenderer`.
- [x] 9.2 Add seeded applicant/sample-data selection and real PDF preview.
- [x] 9.3 Block invalid builder activation on incompatible schema, missing/unknown bindings, unresolved macros, printable-bound overflow, or failed PDF generation.
- [x] 9.4 Include builder schema, compiler version, compiled output, page configuration, and applicable document checksum in print pinning/checksums.

## 10. Placeholder Picker and DOCX Separation

- [x] 10.1 Replace the expanded guide/chip cloud and paste-cue animation with an accessible searchable `PlaceholderPicker` dialog.
- [x] 10.2 Add categorized human labels, secondary canonical identifiers, keyboard navigation, focus trap, Escape close, mobile stacking, and local `aria-live` feedback.
- [x] 10.3 Add authoritative used-in-template state and separate session-only recently copied/inserted state.
- [x] 10.4 Bind builder components directly from the picker without clipboard use.
- [x] 10.5 Integrate DOCX analyzer output and clipboard fallback while retaining private upload, checksum, queued preview, LibreOffice, and output behavior.
- [x] 10.6 Verify DOCX authoring exposes no OMR substrate, raster, overlay, QR, fiducial, bubble, marker, or capture workflow.

## 11. Regression and Browser Evidence

- [x] 11.1 Run OMR characterization and focused regression checks after each shared-seam extraction.
- [x] 11.2 Test builder schema migration, persistence, conflict, undo/redo, component editing, dynamic scores, overflow, compilation, activation, and final PDF fidelity.
- [x] 11.3 Browser-verify desktop and mobile builder workflows, keyboard accessibility, placeholder modal state, DOCX workflow separation, and official-template preservation.
- [x] 11.4 Rebuild the isolated `nexiam-printing` review stack, update `HANDOFF.md`, and record exact credentials, seed/reset commands, URLs, screenshots, and starting state.

## 12. Future Roster-Poster Expansion Gate

- [x] 12.1 Leave an instructional adapter contract: the roster-poster feature owns its registry, compiler, pagination, fields, and verification rules.
- [x] 12.2 When roster-poster work begins, reuse only existing studio interfaces that fit without poster-specific parameters; deepen shared modules only where result sheets and posters demonstrably duplicate behavior.
- [x] 12.3 Keep roster fields, poster pagination, distribution rules, and poster-specific components outside the generic studio spine.

## 13. Studio Robustness Corrections

- [x] 13.1 Replace transform-only canvas scaling with a framed, container-aware fit model that removes phantom horizontal overflow and fits portrait/landscape pages.
- [x] 13.2 Add pointer-capture dragging for existing components plus native mouse and touch palette drop with constrained millimetre geometry.
- [x] 13.3 Prevent parent-prop synchronization from cancelling in-progress drags; synchronize paper-size/orientation controls with builder state.
- [x] 13.4 Verify desktop/mobile geometry, touch/drop, drag history, PDF preview, focused result-suite regression, OpenSpec strict validation, and quality detector output.

## 14. Visual Fidelity and Authoring Controls

- [x] 14.1 Replace generic tiny component blocks with semantic, sample-data-backed result-sheet component previews.
- [x] 14.2 Persist normalized typography, appearance, and spacing state with safe defaults and compiler versioning.
- [x] 14.3 Add OMR-language typography, color, border, spacing, and resize controls without importing OMR-specific fields.
- [x] 14.4 Verify styled canvas output, deterministic compiled HTML/PDF behavior, desktop/mobile layout, keyboard nudge, and regression coverage.

## 15. Resizable Wrapping and Text Parts

- [x] 15.1 Add directional corner resize handles that update width, height, x, and y within printable bounds.
- [x] 15.2 Make component content wrap naturally as width changes and preserve geometry through undo/redo and reload.
- [x] 15.3 Add named text-part style state for titles, labels, values, headings, body text, notes, and roles.
- [x] 15.4 Verify per-part canvas/compiler styling, resize wrapping, keyboard behavior, mobile overflow, and full result-sheet regression coverage.

## 16. Staged Authoring Workflow

- [x] 16.1 Add sequential Setup, Design, and Verify stage navigation with guarded transitions.
- [x] 16.2 Move template metadata into Setup and production PDF verification/save into Verify.
- [x] 16.3 Keep Design as a focused full-width builder workspace with no lower-page PDF section.
- [x] 16.4 Make mobile Design canvas-first with palette toggle and selected-component bottom-sheet inspector.
- [x] 16.5 Verify stage transitions, desktop/mobile viewport composition, PDF preview, save controls, and update critique evidence.

## 17. Unified Full-Bleed Studio Shell

- [x] 17.1 Add the OMR-aligned full-bleed shell with compact current-stage context, optional desktop progress, left tool card, centered canvas surface, floating inspector, and pinned stage actions.
- [x] 17.2 Render result-sheet Setup, Design, and Verify stages inside the same shell grammar without OMR-specific domain fields.
- [x] 17.3 Preserve the editable component-suite HTML prompt/source panel while keeping generated HTML derived and read-only. *(Superseded in Phase 32: staff-facing source and prompt tooling removed per architectural review)*
- [x] 17.4 Verify desktop/mobile zero global scroll inflation, stage transitions, PDF preview, bottom-sheet inspector, and full regression coverage.


## 18. Canonical Adapter Completion

> This phase is the current implementation frontier and supersedes earlier completion claims where pan/centering, editable component-template HTML, icon-led palette, or Word sequencing were only approximated.

- [x] 18.1 Establish the format gate and adapter-provided ordered stage descriptors: HTML `Setup -> Design -> Verify`; Word `Copy -> Upload -> Preview`; do not encode a fixed generic map or numeric neighbor navigation.
- [x] 18.2 Extract/reuse a domain-neutral studio shell and viewport controller from the canonical OMR interaction contract without importing QR, bubble, raster, capture, or native-mapping state.
- [x] 18.3 Complete HTML viewport behavior: deterministic initial center, empty-canvas pan, wheel/button zoom, Fit reset/recenter, and recenter after viewport, paper-size, or orientation changes.
- [x] 18.4 Replace the text-only HTML palette with representative project icons and preserve accessible labels, descriptions, click-to-add, drag/drop, layers, and mobile palette behavior.
- [x] 18.5 Implement controlled per-component HTML template editing with sanitization, allowlists, approved bindings, validation errors, versioned persistence/checksum provenance, deterministic compilation, reset, and successful-preview apply gate. *(Superseded in Phase 32: direct staff editing of component HTML templates removed per architectural review)*
- [x] 18.6 Build Word Stage 1 as a no-upload-required copy workspace with instructions, required-field guidance, searchable categories, exact macro copy, and session-only recently copied state.
- [x] 18.7 Build Word Stage 2 upload/analyze and correction loop with private checksum storage plus authoritative used, missing-required, unknown/extra, and unresolved projections; never mount HTML canvas tools in Word.
- [x] 18.8 Build Word Stage 3 LibreOffice PDF verification and activation gate; block missing, unknown, unresolved, checksum/storage, and conversion failures.
- [x] 18.9 Add focused contracts for viewport centering/pan/fit, component-template validation/round-trip, copy-before-upload semantics, analyzer truth states, adapter separation, and activation gates.
- [x] 18.10 Browser-verify HTML and Word adapters on desktop/mobile, run the focused result-sheet suite once, then update OpenSpec tasks, master checkpoint, and HANDOFF evidence.


## 19. Content-Fit Geometry

- [x] 19.1 Reduce oversized score-table defaults and keep absolute component geometry explicit.
- [x] 19.2 Add a Fit height to content action that measures rendered content at the current width and persists the fitted height.
- [x] 19.3 Preserve printable-bound and dynamic-content overflow diagnostics after content fitting.
- [x] 19.4 Verify score-table blank-space reduction, wrapping, fit-height history, and result-sheet regression coverage.


## 20. Source Panel and Palette Refinement

- [x] 20.1 Replace the compiled-source wall with responsive Builder JSON, Suite Prompt, and Component HTML panels. *(Superseded in Phase 32: staff-facing Source & Prompt panel removed)*
- [x] 20.2 Add minimized icon-only component rail behavior with recentered canvas layout.
- [x] 20.3 Keep Word copy-first instructions visually distinct from HTML Ready-to-design content.
- [x] 20.4 Verify source panel responsive layout, palette rail behavior, Word adapter separation, and regression coverage.


## 21. Word Missing-Field Return Flow

- [x] 21.1 Show analyzer missing-required fields directly in the Stage 1 copy panel.
- [x] 21.2 Redirect Stage 2 missing-field correction actions to the Stage 1 copy panel with a clear instruction.
- [x] 21.3 Keep the upload stage canvas-free and modal-free for placeholder copying.
- [x] 21.4 Verify real DOCX analysis, missing-field state, redirect, and result-sheet regression coverage.

## 22. Queued Word Preview Repair

- [x] 22.1 Pin the unsaved DOCX template snapshot across the asynchronous preview queue boundary.
- [x] 22.2 Reconstruct ephemeral upload templates in the worker while preserving stored-template lookup and private-source cleanup.
- [x] 22.3 Prove the uploaded-DOCX preview job becomes ready, stores valid PDF bytes, and renders through the browser iframe.

## 23. Word Typography and Authoring Loading States

- [x] 23.1 Preserve styled Word placeholder run properties through replacement and add an explicit font-preservation regression assertion.
- [x] 23.2 Add metric-compatible Calibri/Cambria runtime font aliases and embed resolved fonts in LibreOffice-generated PDFs.
- [x] 23.3 Add the reusable UI-kit LoadingState primitive and wire truthful analyzer recognition and PDF rendering states with reduced-motion and accessible status semantics.
- [x] 23.4 Verify Word-compatible PDF fonts, loading transitions, browser preview output, focused result-sheet coverage, and strict OpenSpec validation.

## 24. Modular Studio Core & Result Sheet Proving Ground

- [x] 24.1 Implement pure domain-neutral history, selection, layers, keymap, command, geometry, alignment, and snap-guide modules with no adapter-specific fields.
- [x] 24.2 Add focused frontend contracts for 100-step labeled/coalesced history, selection/primary semantics, stable multi-item ordering, input/IME shortcut guards, marquee/alignment/snap math, and pointer-cancel restoration.
- [x] 24.3 Add the accessible paired slider/exact-value `NumericControl` UI primitive and adopt it for geometry, margin, spacing, border, and typography controls without changing persisted shapes.
- [x] 24.4 Integrate Shift-click, blank-click clear, marquee, select-all, group move/nudge, Shift axis lock, Alt-drag duplication, batch duplicate/delete/lock, edge alignment, and visible snap guides into Result Sheet only.
- [x] 24.5 Add the full Result Sheet Layers panel with stable drag reorder, step/front/back actions, lock state, primary-selection synchronization, keyboard alternatives, and no persisted visibility/group model.
- [x] 24.6 Replace local history and global shortcut handling with focus-owned core modules; support Undo/Redo, Duplicate, Delete, Select All, 1mm/5mm nudge, layer commands, Escape cancel/clear, live announcements, and discoverable platform-aware shortcut help.
- [x] 24.7 Harden HTML diagnostic preflight, PDF readiness, current-stage semantics, focus transfer, and optimistic-lock conflict recovery without changing server compiler/save authority.
- [x] 24.8 Preserve builder JSON/schema/compiler/checksum output for unchanged documents and keep DOCX analysis, queued LibreOffice preview, private storage, print items, and release tracking behavior unchanged.
- [x] 24.9 Browser-verify desktop and 390px mouse/touch/keyboard workflows, reduced motion, multi-selection, layers, exact controls, history transaction boundaries, diagnostics/conflict behavior, and real PDF iframe output.
- [x] 24.10 Run focused frontend/backend/build/OpenSpec gates, prove zero OMR diff, and update HANDOFF/master evidence.

## 25. Rendered Interaction Audit Hardening

- [x] 25.1 Make wheel anywhere over the Result Sheet canvas zoom around the transformed paper-frame cursor anchor with real non-passive WheelEvent handling.
- [x] 25.2 Give temporary Space-pan precedence over component/marquee/resize interactions and restore the prior tool on keyup, blur, visibility loss, Escape, or pointer cancel.
- [x] 25.3 Add active pointer ownership and complete pan/marquee/selection restoration for pointercancel and interrupted gestures.
- [x] 25.4 Route all editor shortcuts through the shared keymap and coalesce every typography/appearance/geometry property path into one logical history transaction.
- [x] 25.5 Correct reversed visual layer drag indexes to canonical compiler-array indexes and prove locked items remain immutable.
- [x] 25.6 Replace helper-only wheel, stage, layers, and pointer tests with rendered Svelte interaction tests that assert actual scale, translation, tool, selection, order, history, focus, and default prevention.
- [x] 25.7 Run full frontend/build/ResultSheet/OpenSpec/browser/adversarial gates and prove zero OMR diff before marking the studio robust.

## 26. Responsive Chrome and PDF Containment

- [x] 26.1 Replace phantom desktop palette offsets with flow-based responsive toolbar/canvas layout and reserve the desktop inspector column.
- [x] 26.2 Make Components, Inspector, and Layers panels explicit dismissible mobile/tablet overlays with stable openers, backdrops, and no canvas-flow shrink.
- [x] 26.3 Move all Setup, Upload, and Verify-stage cards into non-overlapping responsive flow below the stage context.
- [x] 26.4 Contain Stage 3 PDF preview with flex-column sizing, responsive insets, and fixed-assistant safe area at every viewport.
- [x] 26.5 Add rendered responsive tests for breakpoint boundaries, panel open/close, stage/PDF containment, and zero document overflow.
- [x] 26.6 Rebuild and browser-verify 1365/1280/1024/768/390 layouts, run all ResultSheet/frontend/OpenSpec gates, and prove zero OMR diff.

## 27. Activation and md-boundary hardening

- [x] 27.1 Centralize builder/DOCX activation verification so compiler/PDF evidence, private-file integrity, and placeholder analysis cannot be bypassed by direct save paths.
- [x] 27.2 Remove the responsive safe-inset reactive feedback loop that caused `effect_update_depth_exceeded` and inert controls at the `md` boundary; prove 768/769 opener and stage transitions.
- [x] 27.3 Rebuild and rerun frontend/backend/browser/OpenSpec gates after activation and md-boundary corrections with zero tracked OMR diff.

## 28. OMR-Like Zoom Feel and Semantic Studio Theme

- [x] 28.1 Implement frame-aware cursor-fixed wheel zoom with delta-mode normalization, trackpad sensitivity, stable Fit reset, and rendered center/corner/background/nested anchor tests.
- [x] 28.2 Add semantic Studio shell tokens for light/dark backgrounds, toolbar, canvas, sheet, panels, selection, focus, overlays, warning, and success; apply them without changing print-artifact styles.
- [x] 28.3 Preserve Space temporary-pan across canvas boundary crossings, with cleanup on keyup/blur/visibility/Escape, and pin queued DOCX preview sources with checksums and cleanup.
- [x] 28.4 Run full frontend/build/ResultSheet/OpenSpec/browser/adversarial gates, verify theme and zoom behavior, and update handoff/master evidence.

## 29. Compact Responsive Studio Chrome and Final Evidence

- [x] 29.1 Keep the current HTML `Setup -> Design -> Verify` stage context compact and inline in the Studio toolbar; defer the centered-control/progress and contextual palette/Inspector refinement to Phase 30.
- [x] 29.2 Use a flow-based responsive toolbar: one row at 1365/1280, compact wrapped rows at 1024/768/390, and no document overflow.
- [x] 29.3 Render Components and Inspector/Layers as true workspace-anchored bottom sheets below desktop, with modal focus-in, Escape/backdrop/close dismissal, focus return to the opener, and no canvas-flow shrink.
- [x] 29.4 Keep the horizontal Nexi safe-area reservation active across editor and Stage 3 surfaces, with the real `%PDF-1.7` preview contained.
- [x] 29.5 Complete the five-viewport browser proof (1365x900, 1280x800, 1024x768, 768x1024, 390x844) and final frontend/backend/build/OpenSpec/git-diff/OMR/runtime gates; record exact evidence in HANDOFF and the master checkpoint.

## 30. Centered Stage Context and Adapter-First Responsive Chrome

- [x] 30.1 Define the adapter stage-descriptor/callback contract and wire the current HTML `Setup -> Design -> Verify` and Word `Copy -> Upload -> Preview` workflows without numeric `current ± 1` assumptions.
- [x] 30.2 Implement one compact current-stage control centered on mobile and desktop, with optional desktop ordered progress driven by the supplied descriptor order and no duplicate generic stepper.
- [x] 30.3 Implement the mobile Components state machine: closed by default, expanded full bottom catalog, and compact icon-only left rail; toggle the header icon to close while expanded, keep the rail pinned left, and preserve canvas width.
- [x] 30.4 Make Inspector contextual on mobile: selection or marquee opens the Inspector bottom sheet, dismissal preserves selection, Layers remains a sibling/context action, and canvas/layer highlights share selection IDs.
- [x] 30.5 Keep Result Sheet `Source & Prompt` in adapter slots (Builder JSON, Suite Prompt, Component HTML), route future template/placeholder surfaces through those slots, and defer standalone generic Svelte shell extraction until a second non-OMR consumer proves shared structure. *(Superseded in Phase 32: staff-facing Source & Prompt removed; future extensions use adapter slots)*
- [x] 30.6 Add rendered Svelte interaction and accessibility coverage for descriptor callbacks, centered context, optional desktop progress, Components transitions, Inspector/Layers selection, modal focus-in, Escape/backdrop/close dismissal, focus return, accessible labels, and reduced motion.
- [x] 30.7 Browser-verify 1365x900, 1280x800, 1024x768, 768x1024, and 390x844 with mouse, touch, and keyboard workflows; confirm stage context, palette/Inspector/Layers behavior, focus semantics, canvas containment, no document overflow, and adapter separation.
- [x] 30.8 Record implementation evidence and residual risks in HANDOFF, including the responsive/accessibility/browser proof and confirmation that OMR remains outside the shared seam.


## 31. Generated DOCX Import Assurance

- [x] 31.1 Generate real DOCX fixtures from the live placeholder catalog, including body, table, header/footer, duplicate, adjacent, whitespace, fragmented, unknown, malformed, Unicode, and XML-sensitive cases.
- [x] 31.2 Cover analyzer truth, catalog-to-replacement completeness, all-part filling, private byte-identical storage, checksums, and metadata in focused Pest tests.
- [x] 31.3 Repair header/footer analysis and fragmented-run filling, normalize whitespace macros, reject unknown/malformed macros, XML-escape replacement values, and align advertised checkmark/alias keys with the filler.
- [x] 31.4 Verify the generated fixture through focused and full Result Sheet tests, real LibreOffice DOCX-to-PDF conversion, and the authenticated browser import/analyze/correct/preview/save/delete workflow.

## 32. Architectural Readiness Review Findings

- [x] 32.1 [Review][Patch] Remove `More → Source & Prompt` and every staff-facing Builder JSON, Suite Prompt, and editable Component HTML surface; delete the obsolete interaction tests and reconcile proposal, design, spec, tasks, and handoff clauses. [system/resources/js/Components/ResultSheet/ResultSheetTemplateEditor.svelte:108]
- [x] 32.2 [Review][Patch] Add explicit creation controls with distinct semantics: Continue later flushes and exits, Discard deletes the owned draft and exits, and Start over deletes the owned draft then resets a pristine editor. [system/resources/js/Components/ResultSheet/ResultSheetTemplateEditor.svelte]
- [x] 32.3 [Review][Patch] Make draft teardown safe: do not drop the 300 ms pending write, and prevent a late draft response from attaching its query parameter to a destination route. [system/resources/js/Components/ResultSheet/ResultSheetTemplateEditor.svelte]
- [x] 32.4 [Review][Patch] Truthfully exclude uploaded DOCX/ODT source and analyzer state from resumable creation drafts, restore at Upload, and require file reselection. [system/resources/js/Components/ResultSheet/ResultSheetTemplateEditor.svelte]
- [x] 32.5 [Review][Patch] Warn before a format switch clears the selected Word/ODT file and authoritative analysis. [system/resources/js/Components/ResultSheet/ResultSheetTemplateEditor.svelte]
- [x] 32.6 [Review][Patch] Bound queued-preview polling and surface HTTP, timeout, stalled-job, and structurally empty success responses with a recoverable Retry action. [system/resources/js/Components/ResultSheet/ResultSheetTemplateEditor.svelte]
- [x] 32.7 [Review][Patch] Replace numeric `currentStage` neighbor arithmetic with opaque adapter-owned stage identifiers and callbacks; keep workflow guards local to each adapter. [system/resources/js/Components/ResultSheet/ResultSheetTemplateEditor.svelte:176]
- [x] 32.8 [Review][Patch] Render one stage control per viewport and use the contract's 1280 px three-rail breakpoint consistently across editor and Studio chrome. [system/resources/js/Components/ResultSheet/ResultSheetTemplateEditor.svelte:1301]
- [x] 32.9 [Review][Patch] Move focus into the contextual mobile Inspector when selection opens it and restore focus to the originating canvas control when it closes. [system/resources/js/Components/ResultSheet/ResultSheetStudio.svelte:183]
- [x] 32.10 [Review][Patch] Remove nested pointer-only resize buttons or provide a real keyboard resize command outside the component button. [system/resources/js/Components/ResultSheet/ResultSheetStudio.svelte:3290]
- [x] 32.11 [Review][Patch] Make component IDs deterministic across both backend schema defaults and frontend Studio canvas: implement a pure monotonic type-scoped allocator (e.g. `header-1`, `text-1`) with collision avoidance for add, duplicate, and Alt-drag, eliminating `uniqid()` and `Date.now()` jitter so serialized documents and checksums are 100% reproducible. [system/app/ResultSheet/Builder/ResultSheetBuilderSchema.php, system/resources/js/Components/ResultSheet/ResultSheetStudio.svelte]
- [x] 32.12 [Review][Patch] Implement the component capability traits contract (`aspectRatio`, `resizeAxes`, min/max dimensions, `dynamicRows`) and schema-owned `sampleContext` dictionary; add output fidelity gates that compare preview-versus-final outputs on identical frozen sample contexts using page counts, font inventories, and normalized 300-DPI rasters. [docs/pluggable-document-studio-architecture.md, system/tests/Feature/ResultSheet/ResultSheetBuilderTest.php]
- [x] 32.13 [Review][Patch] Deliver authoritative evidence for the Word/ODT Stage 3 verification card: compute and return source SHA-256 checksum from document validation, pin it to preview jobs, expose explicit LibreOffice conversion state, and bind the Preview verification card and activation gate to this evidence. [system/app/Http/Controllers/Setup/ResultSheetTemplateController.php, system/resources/js/Components/ResultSheet/ResultSheetTemplateEditor.svelte]
- [x] 32.14 [Review][Patch] Implement recoverable atomic item claims in `FillAndConvertJob`: wrap claim in a short DB transaction with `lockForUpdate()`, set `claimed_at` timestamp and attempt count, allow stale claims (>5min) to be reclaimed by queue retries, and keep heavy rendering/conversion outside database locks. [system/app/ResultSheet/Pipeline/FillAndConvertJob.php]
- [x] 32.15 [Review][Patch] Serialize parent batch progress updates using atomic increments under a parent row lock so concurrent worker completions never overwrite or regress counts, and preserve settled items (`ready + failed`) in `AssemblePrintJob`. [system/app/ResultSheet/Pipeline/FillAndConvertJob.php, system/app/ResultSheet/Pipeline/AssemblePrintJob.php]
- [x] 32.16 [Review][Patch] Coordinate preview job execution and storage pruning: claim preview jobs atomically inside a transaction, make terminal writes ownership-checked, and ensure `result-sheet:prune` purges only strictly terminal preview records (>24h old or failed) without racing active `queued` or `processing` jobs. [system/app/ResultSheet/Pipeline/PreviewResultSheetJob.php, system/app/Console/Commands/PruneResultSheetPrintJobs.php]

> Task count: **168/168 complete** (Phase 32 Architectural Readiness Review Findings 100% complete; print-quality milestone complete).
