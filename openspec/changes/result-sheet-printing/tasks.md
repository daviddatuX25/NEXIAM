# Result-Sheet Printing Tasks

## 1. Template storage and CRUD (HTTP seam)

- [x] 1.1 Migration `result_sheet_templates` + `result_printed_at` on `result_releases`; model with constants.
- [x] 1.2 RED: feature test — Test Administrator creates an HTML template, activates it, and the previous active template deactivates atomically.
- [x] 1.3 `SaveResultSheetTemplate` action (single-active transaction, private doc storage + checksum, audit) + `Store/UpdateResultSheetTemplateRequest` + thin controller + routes.
- [x] 1.4 RED: feature test — DOCX upload stores privately with checksum; invalid file refused.
- [x] 1.5 `ActivateResultSheetTemplate` / `DeactivateResultSheetTemplate` actions + routes.
- [x] 1.6 GREEN: full CRUD suite green; denied without `guidance.assessment.catalog`.

## 2. Analyzer, alias catalog, preview (HTTP seam)

- [x] 2.1 RED: feature test — validate-document returns found/missing/extra placeholder groups.
- [x] 2.2 `ResultSheetTemplateAnalyzer` + `TemplateFieldAliasCatalog` (legacy names → area codes) + `AnalyzeResultSheetTemplateRequest` + route.
- [x] 2.3 RED: feature test — preview renders sample-filled markup at configured paper width for HTML and uploaded DOCX.
- [x] 2.4 `ResultSheetPlaceholderService::sampleData()` + preview path (server-side render, no queue).

## 3. Data provider and placeholder engine (renderer seam)

- [x] 3.1 RED: unit test — `ResultSheetDataProvider` maps a released attempt to applicant data with per-area raw + frozen `converted_score` ratings.
- [x] 3.2 Data provider implementation (finalized GradingSession scores → ScoreRecord; aliases resolved via catalog).
- [x] 3.3 RED: unit test — legacy placeholders resolve: `{{verbal_aptitude}}`, `{{scores_rows}}`, `_2` dual-slot, course checkmarks, institution/personnel.
- [x] 3.4 `ResultSheetPlaceholderService::buildReplacements()` + `buildDocxReplacements()` + `buildScoresRows()`.
- [x] 3.5 RED: unit test — fragmented DOCX macro repaired and filled.
- [x] 3.6 `DocxMacroRepairer` port (merge adjacent runs, strip XML from macros).

## 4. Result-sheet renderer (renderer seam)

- [x] 4.1 RED: unit test — HTML template renders non-empty PDF bytes (`%PDF`) with watermark and paper size through `PrintRenderer`.
- [x] 4.2 `ResultSheetRenderer` (HTML path: placeholder fill + wrap CSS + DomPDF).
- [x] 4.3 RED: unit test — DOCX template fills and converts through `LibreOfficeConverter` (fake-backed in unit tests; real binary guarded by `isAvailable()`).
- [x] 4.4 `LibreOfficeConverter` port (chunked headless convert + pdfunite/FPDI merge) + `config/result-sheet.php` + `phpoffice/phpword` + `setasign/fpdi` deps + LibreOffice in Docker images.
- [x] 4.5 RED: unit test — dual-slot (crosswise) render pairs two applicants on one sheet.

## 5. Queued print jobs — single + bulk (action/HTTP seam)

- [x] 5.1 RED: feature test — `RequestResultSheetPrint` for one released applicant creates a `queued` `result_sheet` job with pinned inputs, dedupes duplicates, and returns the job id.
- [x] 5.2 Action + `RequestResultSheetPrintRequest` + `POST /release/print` route + audit.
- [x] 5.3 RED: feature test — `RenderPrintJob` renders the `result_sheet` artifact to sensitive disk, marks `ready`, sets `result_printed_at` idempotently, audits ready/failed.
- [x] 5.4 `ResultSheetArtifactRenderer` registry branch in `renderPayload`.
- [x] 5.5 RED: feature test — bulk (≤200, copies) job: progress counters, per-item manifest, ready-with-partial, merged PDF.
- [x] 5.6 Bulk manifest + merged-PDF support in the renderer/job.
- [x] 5.7 RED: feature test — retry refuses stale pinned inputs; download re-authorizes, verifies checksum, and is audited.
- [x] 5.8 Retry guard + `PrintingController::download` audit + `result-sheet:prune` retention command (scheduled).

## 6. Printed tracking and release seam (action seam)

- [x] 6.1 RED: feature test — `MarkResultSheetsPrinted` toggles `result_printed_at` on release records, capability-gated and audited.
- [x] 6.2 Action + request + route + Release batch page props (printed state per release).
- [x] 6.3 RED: feature test — `PrepareResultDocument` produces a template-backed ready artifact with checksum; failure never fake-ready.
- [x] 6.4 Rewrite `PrepareResultDocument` (template-backed, private storage, checksum, typed failure); `ReleaseResult` unchanged.

## 7. UI (browser seam)

- [x] 7.1 Setup › Result Sheet Templates Index/Create/Edit (UI kit, placeholder guide, analyzer panel, live preview, activate/deactivate, delete confirm).
- [x] 7.2 Release › Print Batch page (selection, copies, PDF/DOCX/ZIP, mark-printed, job status strip polling, `release_mode` gate).
- [x] 7.3 Release › ResultSheetBulk preview (paper width, scale control) + single ResultSheet page.
- [x] 7.4 Playwright smoke: template create → validate → preview; print batch → job ready → download; online mode disables printing.

## 8. Seeds, HANDOFF, evidence

- [x] 8.1 `ResultSheetTemplateSeeder` — active HTML template + SecureCAT DOCX seed asset; `config/seed.php` wiring.
- [x] 8.2 HANDOFF.md — staff credentials, seed/reset commands, expected state, feature URLs.
- [x] 8.3 Historical focused feature evidence and OpenSpec handoff recorded; no whole-suite pass is claimed (the later backend full-suite attempt timed out).

## 9. Scoped studio defect maintenance (founder-approved)

- [x] 9.1 Preview rendering-status handling: accept the archived contract's queued/rendering/processing progression while polling DOCX preview; preserve ready/failed handling and reject unknown/malformed states. Keep the existing HTTP-error behavior, per-request abort, overall deadline, generation/run ownership, and cancellation on replacement, invalidation, or unmount. Do not broaden this to bulk-item states or claim queue-stall recovery.
- [x] 9.2 Report surface title: pass the report surface through both report-template Create/Edit editor consumers and use presentation-only title precedence explicit `studioTitle` → report surface → report-path fallback, retaining the existing Result Sheet default. Do not change persistence, submission routes, authorization, or layout.
- [x] 9.3 Automated verification + independent review: six frontend files, 65 tests passed (including 25 editor tests and 2 report-title tests), with restored HTTP 500 polling error coverage. Production build passed in 44.46s; Prettier passed on all 5 touched frontend files; strict OpenSpec validation passed. Standards and Spec reviews found no implementation issues. LSP is unavailable; build reports existing Svelte/a11y warnings. Browser evidence is tracked separately in 9.4.
- [x] 9.4 Live browser proof: verified authenticated guidance counselor login with 2FA TOTP code; verified `/setup/report-templates/passing_report/2/edit` renders eyebrow title "Passing Report Studio" with document title "Standard Passing Report (System Default) - NEXIAM"; verified `/setup/result-templates/2/edit` renders eyebrow title "Result Sheet Studio" with document title "ICAT Results (Word) - NEXIAM"; verified Stage 3 preview refresh polls through `rendering` without unrecognized-status alert, transitions to `ready` in 4s, and embeds the converted PDF iframe (`http://127.0.0.1:18000/printing/jobs/6/download#toolbar=0`). Captured screenshots `/tmp/omp-sshots-1596b468da90cc9a.webp` and `report-template-studio-smoke.png`.
