# print-quality Specification

## Purpose
TBD - created by archiving change print-quality. Update Purpose after archive.
## Requirements
### Requirement: Item-level execution and failure isolation

Every print job comprising one or more release records SHALL spawn individual `print_job_items` rows representing the rendering units. Rendering of each item SHALL execute independently via `FillAndConvertJob` through Laravel `Bus::batch`. If an individual applicant sheet fails to render, its `print_job_items` row SHALL record the failure with a typed safe error code, while the surviving items SHALL continue rendering and assemble into the final output.

#### Scenario: Partial failure in bulk batch
- **WHEN** a batch of 5 applicants is queued and 1 applicant has corrupt data
- **THEN** 4 sheets are successfully rendered and merged, the job status becomes `ready` with partial indicators, and the failed item is explicitly listed.

### Requirement: Per-item printed status timestamping

When a `print_job_items` record successfully renders its output artifact, the corresponding `result_releases` row SHALL have `result_printed_at` set idempotently to the current timestamp immediately, without waiting for the entire batch tail assembly.

#### Scenario: Item ready timestamps release record
- **WHEN** an individual item completes rendering
- **THEN** its release record `result_printed_at` is populated immediately.

### Requirement: PDF-only preview fidelity

Template previews in the template editor, single sheet views, and bulk stacks SHALL exclusively render and display PDF representations. Previews for HTML templates SHALL render synchronously via DomPDF; previews for DOCX/ODT templates SHALL dispatch ephemeral preview print jobs (`is_preview = true`) and embed the resulting PDF in the iframe upon completion. Conversion of DOCX to HTML for previewing SHALL NOT be performed.

#### Scenario: DOCX template preview renders real PDF
- **WHEN** staff preview an uploaded DOCX template
- **THEN** a preview job generates a pixel-true PDF via LibreOffice and the UI displays the rendered PDF.

### Requirement: Single-sheet data model

The placeholder catalog, analyzer, filler, and renderer SHALL operate strictly on a 1-applicant-to-1-document model. All `_2` suffix dual-slot placeholders and `half_*` logical unit modes SHALL be removed.

#### Scenario: Analyzer rejects _2 as extra
- **WHEN** a template containing `{{applicant_name_2}}` is analyzed
- **THEN** the analyzer reports `applicant_name_2` as an extra unknown placeholder.

### Requirement: Format-gated authoring adapters

Result-sheet authoring SHALL begin with an explicit choice between `HTML Sheet Designer` and `Word / ODT`. Both formats SHALL use the shared studio shell, but the selected adapter SHALL own its ordered stage descriptors, labels, tools, document surface, validation, and save gate. For this cut, HTML preserves `Setup → Design → Verify` and Word / ODT preserves `Copy → Upload → Preview`; fuller labels remain adapter-owned descriptors rather than generic shell assumptions.

#### Scenario: Staff choose HTML
- **WHEN** staff choose HTML Sheet Designer
- **THEN** NEXIAM opens the current `Setup → Design → Verify` workflow and mounts the visual component canvas only in Design.

#### Scenario: Staff choose Word
- **WHEN** staff choose Word / ODT
- **THEN** NEXIAM opens the current `Copy → Upload → Preview` workflow and never mounts the HTML canvas, palette, layers, or geometry tools.

### Requirement: Centered adapter-defined stage context

Studio chrome SHALL render one compact current-stage control centered on mobile and desktop. The control SHALL consume adapter-provided ordered descriptors and callbacks and MUST NOT infer stage count, order, or neighbors through numeric arithmetic such as `current ± 1`. Desktop MAY additionally render ordered progress from those same descriptors; mobile SHALL keep the centered current-stage control primary without duplicating it with a generic standalone stepper.

#### Scenario: Stage control follows an adapter descriptor
- **WHEN** an adapter supplies an ordered stage descriptor and its navigation callback
- **THEN** the centered control displays that descriptor and invokes the supplied callback without deriving a neighboring stage numerically.

#### Scenario: Desktop progress is optional and ordered
- **WHEN** the desktop shell chooses to show ordered progress
- **THEN** progress follows the adapter-supplied descriptor order and does not alter the current HTML or Word workflow.

### Requirement: Unified full-bleed studio shell

Both adapters SHALL use the canonical OMR shell grammar: full-bleed viewport, compact centered current-stage control, optional desktop ordered progress, internally scrolling left tool card, centered document surface, contextual floating panel, and pinned stage actions. The shared shell SHALL contain no OMR or result-sheet domain fields and SHALL not assume a fixed adapter stage map.

#### Scenario: Studio fits the viewport
- **WHEN** staff enter any authoring stage on desktop
- **THEN** stage content remains inside the studio viewport, secondary panels scroll internally, and the document surface does not inflate global page height.

### Requirement: Mobile Components palette states

On mobile, the Result Sheet Components palette SHALL start closed, open into an expanded full bottom catalog, and support a compact icon-only left rail after dismissal. The header opener SHALL toggle open/close and SHALL display a close icon while the full catalog is expanded. The icon rail SHALL remain negligible, pinned left, accessible by label, and SHALL NOT shrink or reflow the canvas.

#### Scenario: Staff open the Components catalog
- **WHEN** staff activate the closed Components opener
- **THEN** the full catalog opens as a bottom sheet, focus moves into the sheet, and the opener presents a close icon.

#### Scenario: Staff dismiss the Components catalog
- **WHEN** staff activate the close action or dismiss the expanded Components sheet
- **THEN** the catalog closes to the compact icon-only rail pinned left, the canvas retains its size, and focus returns to the opener.

### Requirement: Contextual Inspector and Layers selection

Mobile SHALL NOT show an always-present generic Inspector toggle. Selecting a component or completing a marquee selection SHALL open the Inspector as a bottom sheet. Closing the sheet SHALL preserve the selection. Layers SHALL remain a sibling/context action, and canvas and layer selections SHALL share selected IDs and visible highlight state.

#### Scenario: Selection opens the contextual Inspector
- **WHEN** staff select a component or complete a marquee selection on mobile
- **THEN** the selected IDs remain highlighted on the canvas and in Layers, and the Inspector bottom sheet opens for that selection.

#### Scenario: Closing Inspector preserves selection
- **WHEN** staff dismiss the contextual Inspector sheet
- **THEN** the selection remains active and highlighted while the canvas remains full width.

### Requirement: Staff source/prompt exclusion and shell extraction gate

Staff-facing `Source & Prompt`, Builder JSON, Suite Prompt, and editable Component HTML authoring surfaces SHALL NOT be exposed in the Result Sheet editor. (Supersedes the historical requirement that exposed adapter-owned Source & Prompt views.) Canonical Builder JSON and compiled HTML remain strictly internal engine representations. The generic shell/core SHALL expose only domain-neutral adapter slots and SHALL NOT own domain fields. A standalone generic Svelte shell SHALL NOT be extracted until a second non-OMR consumer proves duplicated structure; future template or placeholder functionality SHALL enter through adapter slots.

#### Scenario: Staff author result sheets without raw source or prompt tooling
- **WHEN** staff use the HTML Result Sheet editor
- **THEN** no `Source & Prompt`, Builder JSON, Suite Prompt, or Component HTML editing controls are exposed in the toolbar, menus, or workspace.
#### Scenario: Generic shell extraction remains deferred
- **WHEN** only the Result Sheet adapter consumes the shared shell
- **THEN** the implementation keeps the shared seam adapter-first and does not publish or extract a standalone generic Svelte shell.

### Requirement: HTML canvas viewport behavior

The HTML canvas SHALL support deterministic initial centering, empty-canvas pan, wheel/button zoom, and Fit. Initial load, viewport resize, paper-size change, and orientation change SHALL recompute centered fit from the actual canvas viewport. Component move and resize gestures SHALL remain distinct from canvas pan.

#### Scenario: HTML canvas loads
- **WHEN** the Design stage first renders
- **THEN** the paper is centered at a fit scale with zero stale pan offset.

#### Scenario: Staff pan the canvas
- **WHEN** staff drag an empty canvas region
- **THEN** pan changes without moving a component or changing document geometry.

#### Scenario: Staff select Fit
- **WHEN** staff select Fit after panning, resizing the viewport, or changing orientation
- **THEN** the system resets pan and recomputes a centered scale that keeps the paper visible.

### Requirement: Icon-led result-sheet component suite

The HTML palette SHALL provide representative icons, human labels, and concise descriptions for header, identity, exam details, field, score table, overall, recommendation, signature, note, footer, text, image, divider, and spacer components.

#### Scenario: Staff scan the palette
- **WHEN** the Design stage opens
- **THEN** each component type is recognizable by a project icon and text without relying on color alone.

### Requirement: Template-like component fidelity

Components SHALL render semantic sample-data-backed previews at print-oriented sizes, expose printable-bound-clamped move/resize, and persist geometry, bindings, layer order, lock state, typography, appearance, spacing, and named text-part styles. Content SHALL wrap according to persisted width.

#### Scenario: Staff narrow a component
- **WHEN** staff resize a component inward
- **THEN** content wraps, geometry remains within printable bounds, and undo/redo and reload preserve the change.

#### Scenario: Staff style one text part
- **WHEN** staff style a named part such as Header > Subtitle
- **THEN** only that part changes on canvas and in deterministic compiled output.

### Requirement: Controlled component definitions and internal HTML compilation (supersedes staff-facing component HTML authoring)

Builder state SHALL remain authoritative. Generated final HTML SHALL be deterministic, derived, and read-only. Direct staff-facing editing of component-template HTML and staff-facing component-suite prompts are superseded and SHALL NOT be exposed in the user interface. (Supersedes the historical capability where staff could edit per-component HTML templates.) Component definitions and layouts are owned by the system registry and visual canvas inspectors. Any legacy persisted `builder_json.component_templates` remain internal compiler fallbacks and SHALL NOT be presented for direct staff authoring. Scripts, executable handlers, and invalid definitions remain strictly rejected.

#### Scenario: Staff configure components visually
- **WHEN** staff customize a component on canvas
- **THEN** authoring occurs exclusively through visual geometry, typography, and inspector controls, with no raw HTML template editor displayed.

#### Scenario: Generated final output remains internal and read-only
- **WHEN** final HTML is compiled for preview or print
- **THEN** the output is deterministic, read-only, and produced directly from canonical builder state without exposing editable source code to staff.

### Requirement: Copy-first Word placeholder authoring

Word / ODT Stage 1 SHALL expose a searchable categorized placeholder catalog, required-field guidance, exact macro copy, external Word/LibreOffice authoring instructions, and session-only recently copied state without requiring an upload.

#### Scenario: Staff copy before upload
- **WHEN** staff copy Applicant number before uploading a document
- **THEN** the exact macro is copied and appears under Recently copied, while no `Used in document` claim is made.

### Requirement: Authoritative Word upload analysis

After external authoring, Word / ODT Stage 2 SHALL accept a private checksummed upload and report used placeholders, missing required placeholders, unknown/extra placeholders, and unresolved macros. These document states SHALL become authoritative only from analyzer output. Staff SHALL be able to copy a missing field, correct the document externally, reupload, and rerun analysis.

#### Scenario: Uploaded document misses a required field
- **WHEN** analysis does not detect Counselor name
- **THEN** Counselor name appears under Missing required, activation remains blocked, and staff can copy the exact macro for correction.

#### Scenario: Uploaded document contains an obsolete macro
- **WHEN** analysis detects `{{applicant_name_2}}`
- **THEN** it appears under Unknown/extra and activation remains blocked.

### Requirement: Word missing-field correction return

When Word analysis reports missing required placeholders, the Upload & Analyze stage SHALL show the missing count and a correction action that returns staff to Copy Placeholders. The Copy Placeholders stage SHALL show the authoritative missing labels and exact macros with direct Copy actions. The upload stage SHALL not open the placeholder-copy modal or mount HTML canvas tools.

#### Scenario: Staff corrects a missing Word field
- **WHEN** analysis reports one missing required field and staff choose the correction action
- **THEN** the editor returns to Copy Placeholders, highlights the missing-field section, and exposes the exact macro to copy.

### Requirement: Word production preview and save gate

Word / ODT Stage 3 SHALL render the uploaded document through LibreOffice and show the production PDF plus checksum, analysis, unresolved-token, and conversion status. Missing required, unknown/extra, unresolved macros, storage/checksum failure, or conversion failure SHALL block activation.

#### Scenario: Word document passes verification
- **WHEN** required fields are present, no unknown or unresolved macros remain, and LibreOffice PDF conversion succeeds
- **THEN** staff may save or activate the template and preview/final print use the same document pipeline.

### Requirement: Word typography preservation

DOCX/ODT placeholder replacement and PDF conversion SHALL preserve the source document's run, paragraph, and declared font styling. The result-sheet application SHALL NOT inject its HTML/UI font stack into Word rendering. When a declared Office font is unavailable in the runtime, the conversion image SHALL provide the approved metric-compatible fallback and embed the resolved font in the PDF.

#### Scenario: Word placeholder receives a replacement value
- **WHEN** a placeholder is replaced in a styled Word run
- **THEN** the replacement remains in that run with its original font, size, weight, color, and paragraph styling.

#### Scenario: Word preview converts with Office theme fonts
- **WHEN** a DOCX uses Calibri/Cambria theme fonts and the source does not embed them
- **THEN** the renderer resolves the configured Carlito/Caladea metric-compatible fonts instead of falling through to an unrelated default, and the PDF embeds the resolved fonts.

### Requirement: Shared authoring loading states

Long-running template analysis and PDF rendering SHALL use a reusable UI-kit loading state with accessible status semantics, reduced-motion behavior, and truthful phase copy. Loading SHALL be bounded to the active work surface and SHALL remain visible until analyzer or PDF evidence is available.

#### Scenario: Word fields are being recognized
- **WHEN** an uploaded DOCX/ODT is being analyzed
- **THEN** the Upload & Analyze card and document surface show an animated recognition state with `aria-busy`, and controls that would advance on incomplete analysis remain disabled.

#### Scenario: Production PDF is rendering
- **WHEN** Stage 3 is waiting for the HTML or queued DOCX/ODT renderer
- **THEN** the production surface shows an animated rendering state, does not claim `PDF rendered`, and transitions to the iframe only after a ready PDF response.

### Requirement: Minimal reusable studio spine

Shared modules SHALL expose only shell, history, page geometry, viewport, pan/zoom/fit, selection, layers, and floating-panel behavior. OMR QR, fiducials, bubbles, rasterization, capture, and native mapping SHALL remain in OMR. Result-sheet applicants, scores, bindings, component templates, and document analysis SHALL remain in result-sheet adapters.

#### Scenario: Shared shell evolves
- **WHEN** result sheets consume a shared viewport or shell behavior
- **THEN** OMR characterization remains unchanged and the interface carries no adapter-specific fields.

### Requirement: Content-fit component geometry

Absolute components SHALL retain explicit millimetre x/y/width/height geometry for placement and print verification, but default component heights SHALL be content-proportional. The inspector SHALL provide a Fit height to content action that measures the current rendered content at its current width and persists only the resulting height. Width SHALL remain the wrapping control, and dynamic collection overflow SHALL remain diagnosable.

#### Scenario: Staff fit a score table
- **WHEN** staff select Fit height to content on a score table
- **THEN** excess blank height is removed, the table keeps its current x/y/width, and the fitted height is undoable and persisted.

#### Scenario: Dynamic rows exceed fitted height
- **WHEN** a dynamic score collection grows beyond the fitted component bounds
- **THEN** overflow diagnostics remain visible and activation remains blocked until staff resize or otherwise resolve the overflow.

### Requirement: Responsive palette tooling and source exclusion (supersedes Source & Prompt views)

The HTML Result Sheet adapter SHALL NOT expose `Source & Prompt`, Builder JSON, Suite Prompt, or Component HTML panels to staff. (Supersedes the historical responsive three-view source panel.) The mobile Components palette SHALL support closed, expanded full bottom catalog, and compact icon-only left-rail states while preserving accessible labels and recentering the canvas when its width changes. Word copy-first guidance SHALL remain visually separate from HTML design surfaces.

#### Scenario: Staff minimize the component suite
- **WHEN** staff dismiss the expanded HTML component catalog
- **THEN** the catalog closes to a negligible icon-only rail pinned left, representative icons remain available, and the canvas recenters without document overflow.

#### Scenario: Source inspection excluded from staff UI
- **WHEN** staff use the editor toolbar, canvas, or generic editor actions
- **THEN** no Source & Prompt options, Builder JSON, Suite Prompt, or Component HTML views are rendered.

### Requirement: Studio zoom and semantic theme

The Result Sheet Studio SHALL provide continuous cursor-fixed wheel zoom against the rendered paper frame, normalized mouse/trackpad deltas, bounded scale, and deterministic Fit recalculation from the available canvas. Its shell, toolbar, canvas, sheet, panels, selection, focus, overlays, warning, and success states SHALL use semantic light/dark Studio tokens without changing print-artifact styles. Space-pan SHALL remain active through pointer boundary crossings and end only on keyup, blur, visibility loss, Escape, or pointer cancellation.

#### Scenario: Staff zoom a document detail
- **WHEN** staff wheel over the paper center, corner, background, or nested component
- **THEN** the scale changes smoothly, the same paper point remains under the cursor within the accepted sub-pixel tolerance, browser page scroll is prevented, and Fit restores a deterministic centered view.

#### Scenario: Staff switches theme
- **WHEN** staff toggle light/dark mode
- **THEN** Studio shell surfaces and foregrounds resolve to the corresponding semantic token values while the printable document styling remains unchanged.

### Requirement: Print oversight and post-print prompts

After staff trigger browser printing (`window.print()`) or download a ready print job artifact, the UI SHALL display a `MarkPrintedDialog` allowing staff to mark all involved releases as printed with a single click or dismiss the prompt. A session print history SHALL list recent print jobs and their item breakdowns.

#### Scenario: Download prompt to mark printed
- **WHEN** staff download a batch PDF
- **THEN** a dialog prompts them to mark all records in the batch as printed.

### Requirement: Extended retention and preview cleanup

The `result-sheet:prune` command SHALL purge completed DOCX/ZIP artifacts beyond the configured retention threshold, and SHALL purge ephemeral preview jobs (`is_preview = true`) older than 24 hours.

#### Scenario: Preview jobs pruned after 24 hours
- **WHEN** `result-sheet:prune` executes
- **THEN** all preview jobs completed more than 24 hours ago are deleted.

### Requirement: Builder verification and output fidelity

Before a builder template can be activated, the system SHALL verify schema compatibility, required bindings, unknown bindings, unresolved macros, printable bounds, deterministic compilation, and successful production-path PDF rendering. Preview and final print SHALL both use `ResultSheetRenderer -> PrintRenderer`.

#### Scenario: Staff activate a builder template
- **WHEN** staff request activation after verification
- **THEN** activation succeeds only if compilation is deterministic, the PDF renders, and no blocking binding, version, overflow, or unresolved-token diagnostics remain.

### Requirement: Legacy delivery formats remain available

The item pipeline SHALL preserve per-item PDF and filled DOCX artifacts, while the batch assembler SHALL provide merged PDF, merged DOCX, and DOCX ZIP outputs when the selected template mode supports them. Each output SHALL carry its own checksum and retention lifecycle.

#### Scenario: Office staff choose a delivery format
- **WHEN** a DOCX template batch is ready
- **THEN** staff can download the merged PDF, merged DOCX, or per-item DOCX ZIP without rerunning applicant filling.

### Requirement: Template creation lifecycle and draft management

In create mode, the Result Sheet editor SHALL provide explicit lifecycle controls: `Continue later`, `Start over`, and `Discard draft`. `Continue later` SHALL immediately flush any pending autosave debounce and navigate to the templates index with the draft intact. `Start over` SHALL delete the active creation draft via `DELETE /setup/result-templates/drafts/{id}` and reset the editor to a pristine state while remaining on the create route. `Discard draft` SHALL delete the active creation draft via `DELETE /setup/result-templates/drafts/{id}` and navigate away to the templates index.

#### Scenario: Staff choose Continue later
- **WHEN** staff click Continue later during template creation
- **THEN** any pending autosave debounce is flushed immediately to the server and staff are navigated to the template index with their draft preserved.

#### Scenario: Staff choose Start over
- **WHEN** staff choose Start over on an existing creation draft
- **THEN** the server draft is deleted, local editor state resets to a clean default template, and the editor remains ready for new input on the create route.

#### Scenario: Staff choose Discard draft
- **WHEN** staff choose Discard draft
- **THEN** the server draft is deleted and staff are returned to the template list without retaining uncommitted creation state.

### Requirement: Autosave exit safety and teardown isolation

The template editor autosave mechanism SHALL guarantee exit safety. When staff navigate away or close the editor, any pending debounced save (such as a 300ms window) SHALL be flushed or safely finalized without dropping unpersisted changes. Asynchronous in-flight draft save responses SHALL NOT attach stale draft query parameters (e.g. `?draft=id`) to destination routes after navigation has already begun.

#### Scenario: Navigation occurs during pending autosave
- **WHEN** staff navigate away while an autosave debounce is pending
- **THEN** the pending write is flushed before teardown without dropping unsaved modifications.

#### Scenario: In-flight draft response during exit
- **WHEN** a background draft save completes after staff have initiated navigation away from creation
- **THEN** the late response is discarded and does not append query parameters to the new destination route.

### Requirement: Truthful Word draft recovery

Resumable creation drafts SHALL store scalar setup metadata (such as name, mode, paper size, orientation, and logical unit) but SHALL NOT pretend to retain uploaded client binary files across browser reloads or new sessions. When staff resume an in-progress Word/ODT creation draft from storage, the editor SHALL truthfully return staff to the Upload stage and require explicit re-selection or re-upload of the Word/ODT document before analysis and preview can proceed.

#### Scenario: Staff reload or resume a Word template draft
- **WHEN** staff resume a stored Word/ODT creation draft after page reload or session restore
- **THEN** setup metadata is restored, the workflow returns staff to the Upload stage, and the UI explicitly indicates that the source file must be selected again.

### Requirement: Format-switch destructive warning

Switching template format away from Word / ODT SHALL be guarded against accidental data loss. When staff attempt to switch template format while an uploaded Word/ODT file or active analysis results exist, the UI SHALL display a confirmation warning explaining that the selected file and authoritative analysis will be cleared, requiring explicit staff confirmation before proceeding. Switching template formats does not clear HTML canvas components.

#### Scenario: Staff attempt to switch format with an uploaded Word/ODT document
- **WHEN** staff attempt to change the template format while an uploaded Word/ODT file or authoritative analysis exists
- **THEN** a confirmation dialog warns that the selected file and analysis will be cleared and requires explicit confirmation before switching.

#### Scenario: Staff cancel format switch
- **WHEN** staff cancel the format-switch confirmation dialog
- **THEN** the Word/ODT format, uploaded file, and analysis remain completely intact.

### Requirement: Bounded recoverable preview polling

Asynchronous DOCX preview generation (`PrintJob` with `is_preview = true`) SHALL NOT poll indefinitely. Polling SHALL be bounded by an explicit attempt limit and timeout duration. If preview generation encounters an HTTP error, job failure, polling timeout, or structurally empty response, polling SHALL cease immediately and display an accessible, clear error state with a recoverable `Retry` action.

#### Scenario: Preview generation times out or fails
- **WHEN** queued preview polling exceeds the timeout bound or returns an HTTP/job error
- **THEN** polling stops, an actionable error banner is displayed, and staff are provided a Retry button to re-trigger preview rendering.

#### Scenario: Staff retry failed preview
- **WHEN** staff activate Retry after a preview failure
- **THEN** a new preview job is requested and polling resumes within fresh bounded limits.

### Requirement: Concurrency-safe item claims, progress serialization, and preview pruning

Mass printing pipeline execution SHALL prevent worker collisions, progress regression, and storage leaks. Individual print item workers (`FillAndConvertJob`) SHALL acquire an atomic claim inside a database transaction with a UUID `claim_token` and a 5-minute lease, enforcing a strict parent-row-then-item-row lock order. Rendering SHALL occur outside database locks, and terminal settlement updates SHALL be fenced by the claim token. Parent batch progress increments SHALL be serialized within the same settlement transaction, and batch assembly SHALL record settled items (`ready + failed`) so failures do not regress progress. Preview source cleanup SHALL be restricted to workers that successfully commit terminal preview state under their lease, and ephemeral pruning (`result-sheet:prune`) SHALL purge only terminal preview jobs older than 24 hours without racing active queued or rendering jobs.

#### Scenario: Stale worker attempt is reclaimed safely
- **WHEN** a worker's item claim lease expires past 5 minutes and another worker reclaims it
- **THEN** the original worker's late settlement update fails safely without corrupting the winning worker's artifact, and parent progress reflects the settled state accurately.

#### Scenario: Active preview jobs are protected from pruning
- **WHEN** the prune command runs while a preview job is in queued or rendering status
- **THEN** the prune command skips the active job and deletes only completed or failed preview jobs older than 24 hours.

### Requirement: Deterministic component identity and capability traits

Component identities across backend schema normalization and frontend canvas authoring SHALL be pure, monotonic, type-scoped ordinals (`header-1`, `text-1`, `score_table-1`) allocated by pre-scanning existing document components. Component schemas SHALL declare capability traits (`aspect_ratio`, `resize_axes`, `min_dimensions`, `max_dimensions`, `dynamic_rows`) that govern canvas physics without per-type branching in the interaction engine. Document schemas SHALL provide a canonical `sampleContext()` dictionary passed to the client and server compiler to guarantee visual parity between canvas preview and compiled print output.

#### Scenario: Staff add or duplicate components on canvas
- **WHEN** staff add or duplicate a component on the canvas
- **THEN** the new component receives a deterministic, collision-free ordinal ID that remains stable across saves and reloads.

#### Scenario: Staff resize a constrained component
- **WHEN** staff resize a component with fixed aspect ratio or restricted axes
- **THEN** the canvas physics clamp to the declared traits and prevent distortion or out-of-bounds geometry.
