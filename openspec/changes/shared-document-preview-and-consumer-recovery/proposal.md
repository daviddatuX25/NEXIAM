# Change: Shared Document Preview and Consumer Recovery

## Why

Staff-facing document authoring and operational consumers need evidence that the current selected source produces a real, usable PDF. The shared editor traverses draft persistence and source-specific rendering paths: a stored result Word template uses a queued result print job, while result builders and report Word/builder previews return synchronous PDF bytes. A Stage 3 label, queued status, enabled Save button, index thumbnail, or historical successful render does not prove that the current PDF bytes were delivered and painted. The current Stage 3 failure cause is **unverified**; this change authorizes diagnosis and a smallest evidence-led repair, not a guessed cause.

A separate, observed consumer gap exists for operational report exports: the current export path preserves Word-based exports but can select a hard-coded layout when the active saved template is a builder. The selected builder's layout must reach the actual authorized PDF export without changing the existing data providers, Word DOCX, or CSV behavior.

## What Changes

- **1A — Stage 3 transport recovery:** Diagnose and close the smallest failing boundary in four real-transport cases: result Word, result builder, `passing_report` Word, and `course_quota_qualifiers` builder. After a successful final draft flush, preview starts automatically; acceptance requires current PDF bytes and an actual painted PDF, not a placeholder or mock. Preserve each source's existing synchronous or queued transport and capture failures without inferring root cause.
- **1B — Canonical result recovery:** For both result Word and builder templates, prove save/reopen and a current first-page PNG, then prepare and manufacture a result PDF from a domain-valid finalized synthetic attempt. The PDF must match the immutable, prepared result values and pinned source; generation, printing, and download must create no physical-handover receipt and must not release or send the result.
- **1C — Report consumer recovery:** For both registered surfaces (`passing_report` and `course_quota_qualifiers`), prove saved Word and builder layouts through authorized operational PDF export. The selected builder layout is mandatory in PDF. Existing Word DOCX and CSV exports, both report providers, scope filters, and authorization boundaries remain unchanged.

## Capabilities

### New Capabilities

- `shared-document-preview-and-consumer-recovery`: Real, source-bound preview, prepared result PDF, and selected-layout PDF recovery for the bounded existing result/report consumers.

### Modified Capabilities

- None. This change adds the bounded capability contract without creating a report type/provider or changing the notice authoring/delivery capabilities.

## Impact

- Target implementation area: `system/` only. Expected boundaries include the existing shared `ResultSheetTemplateEditor`, result/report template controllers and renderers, `RequestResultSheetPrint`, `PrepareResultDocument`, `PrintingController`, `ReportController`, the two registered report surfaces/data queries, and their existing feature/frontend/browser tests.
- Legacy behavior evidence: list-first result template management with separate create/edit pages and explicit list activation; the familiar Word/paper/placeholder vocabulary; academic-year/cycle-scoped report filtering and downloadable exports. Preserve these useful behaviors while rewriting authorization, ownership, concurrency, and artifact trust boundaries.
- Requirements: FR-024, FR-030, FR-031, FR-033, FR-034, FR-035, and FR-055; BR-007, BR-014, and BR-015; GF-19, GF-20, GF-21, and GF-22; existing result document contract E2-S14 / REQ-DOC-004 / REQ-REL-006.
- `REQ-REP-002` in GF-12 remains globally **PROPOSED**. This change explicitly scopes the two existing operational report surfaces; it does not promote the broader reporting requirement.
- Notice-template and notice-delivery 2A/2B work remains exclusively under `notice-template-studio-document-bridge`. Ordinary result/report recovery here does not authorize notice UI, notice documents, attachments, message publication, delivery, or acceptance.
- No builder-to-editable-DOCX layout compiler is in scope. Existing Word DOCX exports and CSV exports stay as they are; a selected builder must render its layout in PDF. No claim of builder-DOCX support is made.
- All implementation, browser, and consumer evidence remains pending until the parent verifies the isolated harness and observes it. This proposal does not claim a root cause, pass, or shipped behavior.
