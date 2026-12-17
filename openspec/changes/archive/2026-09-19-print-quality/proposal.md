## Why

The result-sheet printing pipeline and PDF preview seam are operational, but template authoring still lacks one settled product contract. Prior iterations mixed OMR behavior into result sheets, treated HTML and Word as one workflow, placed Word upload before the placeholder-copy task, and claimed canvas behavior complete before pan/centering were proven. This change locks one shared studio shell with separate HTML and Word adapters so implementation can proceed without inventing another layout or conflicting source of truth.

## What Changes

- **Item-Level Queued Architecture (`print_job_items`)**: Break bulk and single printing into discrete, idempotent per-item units (`FillAndConvertJob`) orchestrated by `Bus::batch`, followed by `AssemblePrintJob`. Isolate per-item failures so surviving sheets render successfully.
- **Immediate Item-Level `result_printed_at`**: Stamp `result_printed_at` idempotently as each individual sheet becomes ready.
- **Unified PDF-Only Preview Seam (`ResultSheetPreviewRenderer`)**: HTML uses the production HTML renderer; DOCX/ODT uses tagged ephemeral LibreOffice preview jobs. DOCX-to-HTML preview conversion remains prohibited.
- **Single-Sheet Paradigm**: Purge `_2` dual-slot placeholders, `half_*` logical units, and crosswise branches.
- **Format Gate**: Staff first choose `HTML Sheet Designer` or `Word / ODT`; each format then follows its own three-stage adapter inside the same studio shell.
- **Shared Studio Shell**: Standardize on the canonical OMR shell grammar—full-bleed viewport, floating stage stepper, internally scrolling left tool card, centered document surface, contextual floating panel, and pinned stage actions—without sharing OMR domain state.
- **HTML Workflow**: `Design -> Bind & Style -> Verify & Save`. Provide an icon-led component suite, centered pan/zoom/fit canvas, drag/resize, layers, bindings, named text-part styling, and deterministic PDF verification.
- **Controlled HTML Authoring**: Builder state remains authoritative. Generated final HTML remains derived and read-only. Staff may edit validated component-template HTML and an editable/copyable component-suite prompt/reference; those edits cannot bypass the builder schema or compiler.
- **Word / ODT Workflow**: `Copy Placeholders -> Upload & Analyze -> Preview & Save`. Stage 1 works without an uploaded file. After external Word/LibreOffice authoring, staff upload the completed document, then NEXIAM reports used, missing-required, unknown/extra, and unresolved placeholders before LibreOffice PDF preview and activation.
- **Truthful Placeholder States**: `Recently copied` never means `Used in document`. Used/missing/extra states become authoritative only after uploaded-document analysis.
- **Strict Adapter Separation**: Word never mounts the HTML canvas, component palette, geometry, layers, or component-template editor. Result sheets never inherit OMR QR, fiducial, bubble, raster, native-mapping, or capture behavior.
- **Legacy Delivery Parity**: Preserve per-item PDF/DOCX plus merged PDF, merged DOCX, and DOCX ZIP outputs without rerunning item filling.

## Capabilities

### New Capabilities

- `print-quality`: Granular item-level print execution, PDF-based previewing, a canonical studio shell, separate visual HTML and copy-first Word authoring adapters, guided mark-printed workflow, and session-level print history.

### Modified Capabilities

- `result-sheet-printing`: Remove dual-slot `_2` / crosswise requirements; require item-level failure isolation, per-item timestamping, truthful placeholder analysis, and format-specific authoring workflows.

## Impact

- Schema: Result-sheet templates retain versioned builder state, compiled HTML provenance, optimistic locking, and the official private DOCX storage contract. Component-template HTML must be schema-versioned if persisted.
- Architecture: `ResultSheetRenderer -> PrintRenderer` remains output authority. Shared modules stop at shell, history, page geometry, viewport, selection, and layers. HTML, Word, and OMR remain separate adapters.
- UI: Staff enter through one format gate. HTML uses the visual studio; Word begins with placeholder copying, then upload/analysis, then PDF verification. The official DOCX remains the active seeded default until a builder template is explicitly reviewed and activated.
