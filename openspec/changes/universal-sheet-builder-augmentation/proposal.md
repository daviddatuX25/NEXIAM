# Proposal: Guided document builder, usable information and repeating branding

## Status

Founder-requested planning revision, 2026-10-24. This revision consolidates the conversation through the instruction to make the plan robust. It supersedes the former crowded 22rem/70% Setup layout and the proposed per-element first/specific-page repetition controls. No implementation, template repair, authenticated UI acceptance or public deployment is claimed.

The single owner remains `universal-sheet-builder-augmentation`. Existing domain permissions, document outcomes, institutional baselines, independent custom-document activation and office-document printing contracts remain binding. Earlier unchecked work is not evidence that those features are absent or complete.

## Why

Staff cannot reliably understand what selectable information means or how it becomes document content. The editor combines identity, outcome, field selection, format and placement settings. Word mode hides the name input while requiring a name for forward navigation. The founder reports distorted default-template borders in preview/output; its precise cause is unverified. Format labels overstate ODT parity.

## What Changes

1. Keep list-first discovery and separate Create/Edit. Use five focused steps: Basics → Information → Build → Check output → Save & availability. Back preserves work; editing can revisit steps without replaying creation.
2. Explain information with verified meaning, source, illustrative example and single-value/table shape. Distinguish allowed, selected and actually used fields. Selection never silently inserts content.
3. Provide a contextual Add content menu of implemented components. Explicit insertion creates editable content: selected single values form a labelled information block; repeating records require their actual dataset/columns. No guessed joins or arbitrary staff-defined renderers.
4. Use one staff-facing choice: **Part of the template branding**, OFF by default for new elements. ON places supported content in Header, Footer, Left sidebar or Right sidebar and repeats it on every page of that document. OFF inserts body content once in reading order; long text/tables can continue across pages without being duplicated. Branding reserves space; no first-page or page-range settings.
5. Repair the Word naming blocker without replacing the upload workflow. Keep one editable identity across format switches, draft restoration and steps. Source changes invalidate their analysis and preview, not unrelated inputs.
6. Investigate the exact affected default source, filled source, preview and final output before choosing a border repair. Preserve approved stationery. Never substitute a text-only conversion and call it a layout preview.
7. Do not force ODT. Keep DOCX upload operational; expose ODT only on endpoints whose upload, analysis, filling, storage and rendering are verified. Existing ODT records must be inventoried and preserved; broader ODT parity is a separate scope decision, not a hidden prerequisite.
8. Configure a server-generated PDF filename pattern for single-applicant ICAT Form 1a/1b output in the existing template builder. Resolve only approved ICAT placeholders from the same authorized applicant context and use the resulting filename in both Registrar and applicant downloads; keep batch and other-surface names generic and non-personal.

## Capabilities

### New Capabilities
- `guided-office-document-authoring`: focused steps, explicit information insertion, supported component choices, branding/body layout, accurate conversion status, exact-source output checks, and safe server-authored ICAT PDF filenames.

### Modified Capabilities
- None asserted by name until existing canonical specification ownership is mapped in the first implementation cut. The new capability does not replace domain authorization or result release contracts.

## Boundaries / Non-goals

- No changes to OMR/scoring, result release/delivery, notification publication or production result-sheet workers. `/setup/result-templates` remains frozen for this cut. Shared component changes require regression coverage for its existing consumers, not a result-workflow redesign.
- No new role middleware, permissions, cross-office access, released-score policy, dataset joins or live applicant data in illustrative examples.
- No automatic DOCX-to-builder conversion, ODT-only policy, new rendering dependency, arbitrary plugins, page-range repetition, global hub redesign or bulk replacement of active templates.
- Filename templating is limited to the single-applicant ICAT form and code-owned safe tokens; other surfaces and combined batches keep generic template-based names. No client-supplied paths, arbitrary tokens, or personal-name default.
- Preserve existing async `office_document` workers, authenticated downloads, idempotent physical print receipts and independent system-default/custom activation semantics. No print action implies release or admission completion.
- Source edits only in `system/` when implementation is authorized. No shared reset/reseed, historical rewrite, blanket migrations, public activation or broad asset publication from this planning request.

## Impact and readiness

Affected seams: shared editor, surface component catalogs, field catalog/policy projection, document schema/compiler/rendering, private image assets, Word analysis/preview, and office-document consumers. Reuse existing seams; align menu, validation, persistence and rendering rather than adding a parallel builder.

Design §4–§10 supplies behavior, trace, failure states and acceptance. Tasks R0–R8 define the active graph. R0 is actionable without another product interview: inventory exact callers/records, map existing schema/spec ownership and establish isolated proof. It blocks later code where authorization, source semantics or migration behavior is unverified. Completing documents is not a claim that those engineering gates already passed.
