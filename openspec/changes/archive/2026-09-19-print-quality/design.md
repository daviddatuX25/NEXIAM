# Design: Print Quality & Architecture Hardening

## Context

The initial merge established the core capabilities of result-sheet printing. However, operational realities require finer reliability, better UX for non-technical office staff, and zero loss of visual fidelity. This design establishes:

1. **Item-Level Pipeline Architecture**: Migration to `print_job_items` with `Bus::batch` for true concurrency and fault isolation.
2. **Unified `ResultSheetPreviewRenderer` PDF Seam**: Absolute "preview == print" guarantee by embedding actual PDF bytes everywhere instead of degrading DOCX to HTML.
3. **Streamlined Single-Sheet Placeholder Core**: Complete removal of dual-slot (`_2`) and crosswise artifacts.
4. **Shared UI/UX Toolkit**: Reusable accessible components (`GuidePanel`, `CopyableItem`, `ResultSheetTemplateEditor`, `PrintJobCard`, `MarkPrintedDialog`).
5. **Print Oversight Queries**: Query projections for job history and release session status.

## Goals / Non-Goals

**Goals:**

- Make HTML result-sheet authoring a visual sheet-builder workflow with compiled HTML as derived, read-only output.
- Reuse the proven OMR studio interaction language while extracting only genuinely shared history, page-geometry, viewport, selection, and layer behavior.
- Leave a result-sheet studio shape that can support a later exam-roster poster adapter without prematurely building a universal document framework.
- Keep DOCX authoring operationally distinct: private document storage, checksum, analyzer, placeholder copying, LibreOffice preview, and no canvas-overlay ingestion.

**Non-Goals:**

- No QR, fiducials, bubble grids, OMR capture policy, raster ingestion, native OMR mapping, or capture verification in result sheets.
- No attempt to make result-sheet DOCX behave like OMR PDF/DOCX/image substrate ingestion.
- No editable raw-HTML source competing with builder state; compiled HTML is inspection/export output.
- No generic poster-builder features in this change. The later roster-poster feature must prove any additional shared seam.
- No wholesale rewrite of `OmrTemplateStudio.svelte` before the second consumer exercises a shared interface.

**Worktree boundary:** this printing worktree predates the current master OMR Template Studio and does not contain its implementation. OMR characterization uses the master reference only; this change MUST NOT rebase, port, or mutate the OMR studio. Shared result-sheet primitives remain local until a future sync proves a second in-tree consumer.

## Decisions

### 1. Schema & Migration (`print_job_items`, `is_preview`)

- New table `print_job_items`:
  - `id` (bigint PK)
  - `print_job_id` (foreignId -> `print_jobs`, cascade on delete)
  - `admission_attempt_id` (foreignId -> `admission_attempts`, cascade on delete)
  - `result_release_id` (foreignId -> `result_releases`, nullOnDelete)
  - `status` (string: `queued`, `filling`, `converting`, `ready`, `failed`)
  - `item_index` (integer)
  - `file_path` (string, nullable)
  - `file_checksum` (string, 64, nullable)
  - `safe_error` (string, nullable)
  - `created_at`, `updated_at`
  - Index: `unique(['print_job_id', 'result_release_id'])` where `result_release_id` is not null.
- Add `is_preview` (boolean, default `false`) to `print_jobs` table.
- Normalization: Update any existing `result_sheet_templates` with `logical_unit != 'full'` to `'full'`.

### 2. Item-Level Queue Jobs (`FillAndConvertJob`, `AssemblePrintJob`)

- `RequestResultSheetPrint` creates `PrintJob` and related `PrintJobItem` records.
- Dispatches a `Bus::batch` of `FillAndConvertJob` instances.
- Each `FillAndConvertJob`:
  - Updates item status to `filling` -> `converting`.
  - Performs template filling and converts to single-sheet PDF.
  - Stores single-sheet PDF in `SensitiveAssetStore`.
  - Updates item to `ready` with checksum and file path.
  - Immediately updates `result_releases.result_printed_at = now()` (idempotently).
  - Handles failures cleanly: marks item `failed`, writes `safe_error`, and allows batch to continue.
- Batch `.then()` / `.finally()` dispatches `AssemblePrintJob`:
  - Collects all ready `PrintJobItem` artifacts.
  - Merges into single merged PDF with requested copies (via `PdfMerger` / FPDI).
  - Stores final merged artifact on `PrintJob`.
  - Sets `PrintJob.status = 'ready'` or `'failed'` (if 0 items succeeded).
  - Emits `printing.job_ready` / `printing.job_failed` audit event.

### 3. Unified PDF Preview Seam (`ResultSheetPreviewRenderer`)

- `ResultSheetPreviewRenderer::renderFor(ResultSheetTemplate $template, array $applicants)`:
  - For `html` mode: Renders via `ResultSheetRenderer` (DomPDF) and returns raw PDF binary or data URL.
  - For `docx` mode:
    - In web request: Creates an ephemeral `PrintJob` with `is_preview = true`, runs fill/convert, returns job ID for live polling. Polling is strictly bounded (attempt limit and timeout bound) and recoverable; HTTP errors, job stalls, timeouts, or empty responses stop polling and display an actionable error state with a `Retry` action.
    - Embedded in UI using `<iframe src="/printing/jobs/{id}/download">`.

### 4. Purge Legacy Dual-Slot `_2` & Crosswise

- `TemplateFieldAliasCatalog`: Remove `_2` suffixes and dual mapping.
- `ResultSheetTemplateAnalyzer`: Remove `_2` loops from valid catalog keys.
- `ResultSheetPlaceholderService`: Strip dual-slot loop, simplify to single data payload.
- `ResultSheetRenderer` / `ResultSheetCssService`: Remove `wrapDualForPdf` and half-page CSS.
- `ResultSheetTemplate`: Drop `half_*` constants, set `LOGICAL_FULL = 'full'`.

### 5. Result Sheet Studio and focused DOCX authoring

#### 5.1 Source-of-truth and reuse rules

- The canonical OMR studio is the interaction and shell reference, not a result-sheet base class. Reuse only the full-bleed shell, stage context, viewport, pan/zoom/fit, history, selection, layers, and floating-panel behavior.
- The shared spine SHALL contain no applicant, score, document-analysis, QR, bubble, fiducial, raster, capture, native-mapping, or poster concepts.
- Result-sheet authoring begins with a format gate. The selected format chooses one adapter and its ordered stage descriptors/callbacks; the shared shell consumes those descriptors and never infers a sequence from numeric position, a fixed stage count, or `current ± 1`.
- For this cut, HTML preserves the current `Setup → Design → Verify` workflow and Word preserves the current `Copy → Upload → Preview` workflow. Adapters MAY expose fuller labels and stage-specific detail without changing those workflow boundaries.
- `ResultSheetRenderer -> PrintRenderer` remains final output authority for both adapters.

#### 5.2 Shared studio shell

- Both adapters use one shell grammar: full-bleed viewport, one compact centered current-stage control on mobile and desktop, optional ordered progress on desktop, internally scrolling left tool card, centered document surface, contextual floating panel, and pinned stage actions.
- Shell state is generic: active stage, adapter-provided ordered descriptors/callbacks, viewport dimensions, pan, zoom, fit mode, history status, selection, and panel visibility.
- Each adapter owns its stage descriptors, labels, tools, center surface, validation projection, and save gate; the shell only renders the supplied stage contract.
- Desktop SHALL avoid global page-scroll inflation. Mobile SHALL keep one primary surface visible, expose secondary tools through toggles/drawers, and show contextual controls as a bottom sheet.

#### 5.3 HTML Sheet Designer adapter

For this cut, the HTML adapter retains the current `Setup → Design → Verify` workflow. These labels and ordered descriptors remain adapter-owned; the shared shell MUST NOT promote this map into a fixed generic sequence.

1. **Setup** — template metadata and setup readiness.
2. **Design** — icon-led palette, semantic sample-data-backed components, layers, centered canvas, drag/drop, component move/resize, empty-canvas pan, wheel/button zoom, and Fit.
3. **Verify** — generated output inspection, diagnostics, production PDF, active-template choice, and save/activation.

HTML invariants:

- Initial load, viewport resize, paper-size change, and orientation change SHALL compute a deterministic centered fit. Fit resets pan and recomputes scale from the actual canvas viewport.
- Empty-canvas drag pans; component drag moves the component; resize handles alter printable-bound-clamped geometry. These gestures must not conflict.
- The component palette SHALL use representative icons from the project icon library plus human labels and descriptions.
- Components include header, identity, exam details, field, score table, overall, recommendation, signature, note, footer, text, image, divider, and spacer.
- Each component persists normalized typography, named text-part styles, appearance, spacing, binding, geometry, lock state, and layer position.
- Generated final HTML is deterministic, derived, and read-only.
- Direct staff-facing editing of component-template HTML and staff-facing component-suite prompts are superseded and removed from the interface. (Superseded: prior phases allowed staff editing of component definitions via allowlisted HTML.) All template styling occurs visually through geometry, typography, and inspector controls. Component definitions are maintained in the system registry, and any persisted `component_templates` in `builder_json` remain internal compiler fallbacks.

#### 5.4 Word / ODT adapter

The Word/ODT adapter retains the current `Copy → Upload → Preview` workflow and remains deliberately copy-first. Its fuller labels and ordered descriptors are adapter-owned.

1. **Copy** — searchable categorized catalog, required-field guidance, exact macro copy, external-authoring instructions, and session-only recently copied state. No upload is required.
2. **Upload** — private DOCX/ODT upload after external authoring; checksum, analyzer results, used placeholders, missing required placeholders, unknown/extra placeholders, unresolved macros, and corrected-file reupload loop.
3. **Preview** — LibreOffice production PDF, conversion result, final placeholder checks, active-template choice, and save/activation.

Word invariants:

- Word never mounts the HTML canvas, component palette, geometry, layers, or component inspector.
- Resumable Word/ODT creation drafts cannot persist or restore client-side binary File handles across sessions. Resuming a Word draft recovers scalar setup metadata (such as name, mode, paper size, orientation, and logical unit) but truthfully returns to the Upload stage requiring staff to reselect the source file.
- Switching away from Word/ODT format is guarded by a confirmation warning dialog when an uploaded file or analysis exists because switching formats clears the selected file and authoritative analysis. Format switching does not clear HTML canvas components.
- `Recently copied` means only copied in this editor session. It SHALL NOT be presented as `Used in document`.
- `Used`, `Missing required`, `Unknown/extra`, and `Unresolved` become authoritative only after uploaded-document analysis.
- Missing required, unknown/extra, unresolved macros, failed checksum/storage, or failed LibreOffice conversion block activation.
- DOCX replacement is XML-local: `TemplateProcessor::setValue` changes text inside the existing Word run and never injects application CSS or a new font/style run. Fragment repair only normalizes macro text nodes and leaves surrounding run properties intact.
- Runtime conversion images ship metric-compatible Calibri/Cambria substitutes (`Carlito`/`Caladea`) with explicit fontconfig aliases, while embedded/source-declared fonts remain preferred.
- The official DOCX remains the active seeded default until staff explicitly review and activate another template.

#### 5.5 Persistence and compilation

- `ResultSheetTemplate` retains `source_kind`, `builder_schema_version`, `builder_json`, `compiled_html`, `compiler_version`, and `lock_version`.
- Builder saves use optimistic locking and one atomic payload. Old builder documents are migrated by schema version before editing.
- Customized component-template HTML (where present historically in `builder_json.component_templates`) remains internal compiler state, keyed by component type with a template revision; absent entries use compiler registry defaults. Direct staff authoring of these templates is superseded and removed. No parallel database column or second document source exists.
- Final HTML flows through `ResultSheetRenderer -> PrintRenderer -> DomPdfPrintRenderer`; DOCX flows through the existing private storage, filler, LibreOffice conversion, and print pipeline.
- Preview and final print cannot diverge.

#### 5.6 Content-fit geometry

- Absolute component geometry remains authoritative for placement and print bounds, but default heights SHALL be content-proportional rather than padded to the maximum expected collection size.
- The inspector SHALL provide `Fit height to content`, measuring the rendered component at its current width and persisting the resulting height in millimetres.
- Width remains the wrapping control. Fit-height never changes x, y, or width and never bypasses printable-bound diagnostics. Dynamic collections can still report overflow after fitting.

#### 5.7 Palette refinement and staff source exclusion (supersedes Source & Prompt)

- Staff-facing `Source & Prompt` UI (including Builder JSON, Suite Prompt, and Component HTML views) is removed from the editor. (Supersedes the historical responsive three-view source panel.) Canonical builder state and compiled HTML are internal runtime representations, not staff authoring tools.
- The HTML component rail SHALL collapse to an icon-only navigation rail; expanded labels remain concise and the canvas width SHALL recenter when the rail changes width.
- Word copy-first instructions SHALL be visually distinct from HTML design guidance and SHALL never show a Ready-to-design surface.

#### 5.8 Word missing-field return flow

- The upload/analyze stage SHALL show counts and correction status, not duplicate the copy catalog in a modal.
- When required fields are missing, the correction action SHALL return to the Copy Placeholders stage and highlight the missing-field callout there.
- The copy panel SHALL list the missing labels and exact macros with direct Copy actions; analysis truth remains separate from recently copied state.

#### 5.9 Async authoring feedback

- The shared UI kit exposes `LoadingState` with analysis and render variants, status semantics (`role="status"`, `aria-live`, `aria-busy`), reduced-motion-safe animation, and inline/surface variants.
- Word analysis shows the analysis state in both the upload card and document surface; PDF preview shows the render state in the production surface until the actual PDF iframe is ready.
- Loading states are bounded to the active work surface; they do not blank the entire editor or claim success before analyzer/renderer evidence arrives.

#### 5.10 Studio zoom and semantic theme

- Result Sheet wheel zoom SHALL be continuous, cursor-fixed against the rendered paper frame, delta-mode normalized, and clamped; Fit SHALL recompute from the actual canvas and safe insets.
- Space-pan SHALL remain active while the pointer crosses the canvas boundary and SHALL end only on keyup, blur, visibility loss, Escape, or pointer cancellation.
- Studio shell roles SHALL use semantic light/dark tokens for shell, toolbar, canvas, sheet, panels, selection, focus, overlays, warning, and success; print-artifact styles remain adapter-owned.
- Queued DOCX/ODT preview SHALL render a checksum-pinned private source copy and clean it after success or failure.

#### 5.11 Centered stage context and responsive editor chrome

- Shared chrome renders one compact current-stage control centered on mobile and desktop. It consumes adapter-provided ordered stage descriptors/callbacks and never assumes a fixed count, numeric neighbors, or `current ± 1`.
- Desktop MAY additionally render ordered progress from those same descriptors; mobile keeps the centered current-stage control primary and does not duplicate it with generic standalone stage chrome.
- This cut preserves HTML `Setup → Design → Verify` and Word `Copy → Upload → Preview`; the refinement changes how stage context is displayed, not the workflows.
- Mobile Components follows explicit `closed → expanded full bottom catalog → compact icon-only left rail` states. It starts closed; the header opener toggles open/close and shows a close icon while expanded; closing leaves a negligible icon-only rail pinned left without consuming canvas width.
- No generic mobile Inspector toggle is always present. A selection or marquee opens the Inspector bottom sheet; closing preserves selection. Layers remains a sibling/context action, and canvas and layer selections share selected IDs and highlight.
- At `≥1280px`, the workspace uses Components, canvas, and inspector rails. Below desktop, the canvas remains full width while Components and Inspector/Layers open as workspace-anchored bottom sheets with modal focus-in, Escape/backdrop/close dismissal, and focus return to the opener; sheet state never shrinks the canvas or document.
- Staff-facing `Source & Prompt` is removed; future template/placeholder surfaces enter through adapter slots.
- Adapter seam comes first: do not extract a standalone generic Svelte shell until a second non-OMR consumer proves shared structure. The headless shared spine remains limited to domain-neutral interaction contracts.
- A horizontal Nexi safe-area reservation protects editor and Verify surfaces. Semantic `studio-*` theme tokens remain chrome-only, while Result Sheet print artifacts and Word/ODT source/print styles remain adapter-owned and separate.


#### 5.12 Template creation lifecycle, draft controls, and autosave safety

- In creation mode, explicit lifecycle controls are provided:
  - **Continue later**: flushes any pending debounced autosave write immediately and navigates back to the templates list, preserving the draft.
  - **Start over**: calls `DELETE /setup/result-templates/drafts/{id}` to remove the active server draft and resets the editor to a pristine state while remaining on the create route.
  - **Discard draft**: calls `DELETE /setup/result-templates/drafts/{id}` to delete the active server draft and navigates away to the templates list.
- **Autosave exit safety**: Teardown logic guarantees that pending debounced writes (e.g. 300ms window) are flushed rather than dropped when leaving the editor. Late in-flight draft save responses are isolated so they do not append stale draft query parameters to destination routes.
- **Truthful Word draft recovery**: Client binary File objects cannot be serialized into scalar drafts or local storage. Resuming a Word creation draft restores scalar setup metadata (such as name, mode, paper size, orientation, and logical unit) but places staff at the Upload stage, explicitly requiring the document file to be reselected.
- **Format-switch destructive warning**: Switching away from Word/ODT when an uploaded file or analysis exists clears the selected file and authoritative analysis. The editor displays a confirmation warning requiring explicit staff approval before clearing that state. Format switching does not clear HTML canvas components.
- **Bounded recoverable preview polling**: Live polling for queued DOCX preview jobs (`is_preview = true`) enforces timeout and iteration bounds. HTTP errors, job stalls, timeouts, or empty responses halt polling and display an actionable error state with a `Retry` action.

#### 5.13 Worker Concurrency, Deterministic Allocators & Capability Traits

1. **Atomic Item Claim & Zombie Recovery**:
   - Worker claims in `FillAndConvertJob` acquire a short transaction with `lockForUpdate()`, transitioning `queued -> processing` while recording a `claimed_at` timestamp.
   - Rendering and LibreOffice conversion occur strictly outside database transactions.
   - Stale claims (where `status = 'processing'` and `claimed_at` is older than 5 minutes) can be reclaimed by subsequent worker retries or supervisor recovery without deadlock.
2. **Progress Synchronization**:
   - `syncParentProgress()` uses atomic database increments (`UPDATE print_jobs SET progress_done = progress_done + 1 WHERE id = ?`) under a short row lock rather than a race-prone `SELECT count(*)` overwrite.
   - `AssemblePrintJob` records settled progress (`ready + failed`) so failures do not regress the overall batch progress counter.
3. **Coordinated Preview Job Claiming & Storage Pruning**:
   - `PreviewResultSheetJob` claims jobs inside a short transaction before performing conversion or temporary source removal.
   - `result-sheet:prune` targets strictly terminal preview jobs (`status = 'failed'` or completed preview jobs older than 24 hours) and skips any active `queued` or `processing` jobs.
4. **Deterministic Component ID Allocation**:
   - Component IDs use monotonic type-scoped ordinals (`header-1`, `text-1`, `score_table-1`) across both backend schema defaults and frontend canvas actions (add, duplicate, Alt-drag).
   - Allocators scan existing document components to guarantee collision-free, deterministic IDs, eliminating `uniqid()` and `Date.now()` timestamp jitter across reloads.
5. **Component Capability Traits & Sample Context**:
   - Schemas declare capability traits (`aspectRatio`, `resizeAxes`, `minDimensions`, `maxDimensions`, `dynamicRows`) that drive generic canvas physics without per-type code branching.
   - Document schemas provide a canonical `sampleContext()` dictionary passed via Inertia, guaranteeing that real-time canvas previews and compiled DomPDF outputs resolve identical test values.
6. **Word/ODT Stage 3 Evidence Card**:
   - Document analysis computes and returns the source file SHA-256 checksum.
   - Preview generation pins the source checksum into the preview job, and polling responses expose both the checksum and explicit LibreOffice conversion state.
   - The Stage 3 verification card displays this evidence tuple, and template activation requires the active upload to match the verified evidence.
## Test Strategy (TDD Seams)

1. **Schema Seam**: Migration tests verifying `print_job_items` schema, unique constraints, and `is_preview` flag.
2. **Job Seam**:
   - `FillAndConvertJobTest`: Individual item render, storage, and per-item `result_printed_at` timestamping.
   - `AssemblePrintJobTest`: Multi-item merging and partial failure resilience.
3. **Preview Seam**:
   - `ResultSheetPreviewRendererTest`: PDF generation for HTML and preview job dispatch for DOCX.
4. **Oversight Seam**:
   - `PrintJobHistoryQueryTest`: Session-scoped job and item breakdown.
   - `ReleaseOverviewQueryTest`: Session tallies.
5. **Pruning Seam**:
   - `PruneResultSheetPrintJobsTest`: Purging preview jobs after 24h and general jobs after 30d.

6. **Studio Characterization Seam**: Preserve OMR viewport, history, geometry, selection, layer, save, and compiled-output behavior before extracting shared modules.
7. **Builder Contract Seam**: Prove schema migration, optimistic-lock conflict, deterministic compilation, dynamic score rows, printable-bound diagnostics, and reload fidelity.
8. **Placeholder Modal Seam**: Prove search, category filtering, used/recent distinction, direct builder binding, DOCX copy fallback, focus management, keyboard use, and mobile layout.
9. **Typography and feedback seam**: Verify Word run typography survives replacement, compatible runtime fonts resolve for PDF conversion, and analyzer/PDF loading states expose accessible progress without false success.
10. **Studio chrome seam**: Rendered Svelte checks prove adapter descriptor/callback navigation, centered current-stage context, optional desktop ordered progress, mobile Components state transitions, contextual Inspector/Layers selection and focus semantics, staff source exclusion, creation lifecycle controls (Continue later, Start over, Discard), and zero canvas shrink/overflow across responsive breakpoints; browser proof covers mouse, touch, keyboard, and reduced motion.
### 6. Placeholder interaction

The shared modal distinguishes three states:

1. `available`: binding/macro exists in the catalog;
2. `used`: detected in builder bindings or DOCX analyzer output;
3. `recent`: copied or inserted during the current editor session.

Copy/insert feedback is local to the selected row and announced through an `aria-live` region. The previous chip cloud, per-chip paste animation, and persistent checkmark noise are removed. Clipboard fallback remains for non-secure DOCX authoring contexts.

### 7. Delivery outputs

The per-item pipeline produces authoritative item artifacts. The assembler exposes:

- per-item PDF;
- per-item filled DOCX for DOCX templates;
- merged batch PDF with copies;
- merged batch DOCX;
- DOCX ZIP containing the filled per-item documents.

The batch UI shows only formats valid for the active template mode and never reruns filling for a second download format.


## Risks / Trade-offs

- Extracting too much from the 3,000-line OMR studio can destabilize proven OMR behavior. Mitigation: characterization tests first; extract one seam at a time only when the result-sheet adapter consumes it.
- Builder schemas can outlive UI components. Mitigation: version every saved document and compiler, provide deterministic migrations, and reject unknown newer versions truthfully.
- Arbitrary HTML cannot round-trip safely into visual components. Mitigation: builder state is canonical and compiled HTML is read-only.
- Dynamic score rows can exceed page bounds. Mitigation: collection components report deterministic overflow diagnostics before activation.
- A future roster-poster builder may need different flow/layout primitives. Mitigation: extend only after that feature proves variation; do not broaden the current interface speculatively.

## Expansion Instructions

When adding the exam-roster poster feature:

1. Define its own adapter, component registry, compiler, and verification rules.
2. Reuse an existing studio-spine interface only if the poster implementation can consume it without poster-specific parameters.
3. If both result sheets and posters duplicate behavior, deepen the shared module then migrate both callers in one clean cutover.
4. Never move roster fields, poster pagination, or print-distribution rules into the generic spine.
