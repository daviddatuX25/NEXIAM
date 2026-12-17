# Result-sheet printing handoff


## Current scoped maintenance (2026-10-02)

This existing, unarchived `result-sheet-printing` change owns two founder-approved studio defect fixes only: (1) allow the Word preview poller to recognize `rendering` between queued/processing and terminal `ready`/`failed`; (2) display the report surface title in the shared studio editor. The legacy page layout/vocabulary remains the UI reference; this maintenance does not change authorization, persistence, submission routes, transaction ownership, or printing behavior.

The archived [print-quality contract](../archive/2026-09-19-print-quality/specs/print-quality/spec.md) remains the reviewer boundary: preserve the queued/processing/ready/failed preview lifecycle, PDF-only preview, save disabled until a ready PDF, safe failure with retry, bounded polling, HTTP/malformed/unknown-status rejection, per-request abort and overall deadline, and generation/run ownership that prevents stale responses after replacement/invalidation/unmount. Do not accept arbitrary statuses or bulk-item states, mask queue stalls, or claim cancellation of server work. For title behavior, explicit `studioTitle` takes precedence over surface title, then report-path fallback; Result Sheet keeps its existing default. `studioTitle` is presentation-only. Actual browser `document.title` verification must include `StaffLayout` on initial load and Inertia navigation, which is required to catch competing document-title ownership.

**Last observed runtime state (not the reset default):** template ID 2 (Word) and its private file existed but were inactive; HTML template ID 1 was active. Do not activate either template or run the seeder as part of this maintenance. `ResultSheetTemplateSeeder` defaults to the official Word template when the tracked DOCX asset is available, deactivating other rows; it falls back to HTML only when that asset is absent. Thus a reset/reseed with the asset present would make Word active and HTML inactive, unlike the last observed runtime state.

Existing verified handoff information remains: staff login `guidance.counselor@nexiam.test` / `password`; template list `http://127.0.0.1:18000/setup/result-templates`; create `http://127.0.0.1:18000/setup/result-templates/create`; print batch `http://127.0.0.1:18000/release/print/batches/3` (the old demo-seed-specific ID, not guaranteed in a different database). Previously documented clean-Compose recreation commands are listed below; `migrate:fresh` is destructive and must not be run against a database with data to preserve. No new passwords or URLs are asserted here.

**Deferred boundary:** staff-facing template import/export/catalog is not part of this maintenance. A trusted seed-catalog approach was recommended during review but is not implemented or authorized by these tasks.

**Current verification status:** six frontend files passed **65 tests**, including **25 editor tests** and **2 report-title tests**, with restored HTTP 500 polling error coverage; the production build passed in **44.46s**; Prettier passed on all **5 touched frontend files**; strict OpenSpec validation passed. Standards and Spec reviews found no implementation issues. LSP was unavailable; the build emitted existing Svelte/a11y warnings. Automated/review task 9.3 is complete; authenticated browser task 9.4 remains blocked.

**Browser proof verified (task 9.4):** logged in as `guidance.counselor@nexiam.test` with valid TOTP challenge. Verified `/setup/report-templates/passing_report/2/edit` displays **Passing Report Studio** in the eyebrow and document title `Standard Passing Report (System Default) - NEXIAM`. Verified `/setup/result-templates/2/edit` displays **Result Sheet Studio**, advances to Stage 3 Preview, polls through `rendering` with zero unrecognized-status alerts, reaches `ready` at 4 seconds, and renders the live LibreOffice converted PDF iframe (`/printing/jobs/6/download#toolbar=0`). Screenshots captured: `report-template-studio-smoke.png` and `/tmp/omp-sshots-1596b468da90cc9a.webp`.

## What shipped

Previously implemented result-sheet printing baseline (this maintenance does not re-claim or re-verify that full feature):

- **Versioned result-sheet templates** (`result_sheet_templates`): HTML or Word/ODT upload, paper/orientation/logical-unit, watermark, single-active swap, private checksummed document storage, placeholder analyzer (found/missing required+recommended/extra), live sample preview. Gated by `guidance.assessment.catalog`.
- **Placeholder engine**: legacy ICAT alias map (`{{verbal_aptitude}}` → VERBAL, etc.), per-domain raw/rating/pct, `scores_rows` table injection, dual-slot `_2` variants, course checkmarks, institution + personnel fields, fragmented DOCX macro repair (DOM-safe).
- **Queued printing**: `result_sheet` print jobs — single + bulk (≤200, copies 1–10), pinned inputs, duplicate dedupe, per-item manifest with partial/ready states, merged stack PDF, typed failures, retry with stale-release refusal, `result_printed_at` idempotent on ready, manual mark/unmark (audited), download audit, retention prune (`result-sheet:prune`, scheduled daily).
- **DOCX/ODT → PDF**: LibreOffice headless inside the worker only (real ICAT template conversion proven); HTML → DomPDF.
- **Release seam**: `PrepareResultDocument` now produces a template-backed, checksummed private artifact (no more stub HTML).
- **UI (locked kit)**: Setup › Result Sheet Templates (index/create/edit with placeholder guide, analyzer panel, live preview) and Release › Print Batch (selection, copies, bulk print, preview stack, mark-printed, job status strip + polling), bulk stack preview page.
- Online releases refuse printing; F2F/Both print normally.

## Seed and reset (clean disposable database only)

**Warning:** the following `migrate:fresh` sequence destroys existing database data. Use only for an intentionally disposable clean Compose database. `ResultSheetTemplateSeeder` is run by `foundation:reset` and `db:seed`; with the tracked Word asset present, it selects Word as active and deactivates the other rows (HTML is the fallback only if the asset is absent). Do not invoke it as casual recovery or to preserve a chosen active template.

```bash
docker compose -f system/compose.yaml up -d --build   # image now includes libreoffice-writer
docker compose -f system/compose.yaml exec -T app php artisan migrate:fresh --force
docker compose -f system/compose.yaml exec -T app php artisan db:seed --force
docker compose -f system/compose.yaml exec -T app php artisan db:seed --class="Database\\Seeders\\GradingDemoSeeder" --force
```

`foundation:reset` and `db:seed` run `ResultSheetTemplateSeeder`. With `database/seed-assets/result-sheets/template_main_icat_test1.docx` present, expected reset default is active **ICAT Results (Word)** and inactive **ICAT Results (HTML)**. If that official Word asset is absent, HTML is selected active as the fallback. This reset default differs from the last observed runtime state recorded above.
## Staff login

- Email: `guidance.counselor@nexiam.test` — Password: `password`
- Capabilities: `guidance.assessment.catalog` (template CRUD), `guidance.results.release` (printing/mark-printed)
- Registrar admin (`registrar.admin@nexiam.test` / `password`) must be denied from template + print surfaces.

## Expected seeded state

- Reset default with the tracked Word asset present: `ICAT Results (Word)` active; `ICAT Results (HTML)` inactive. HTML is active only when the official Word asset is absent.
- Grading demo: finalized session with scored applicants (raw 85 → `Above Average`). Release one applicant (Guidance › Release › prepare → release, mode f2f) to make it printable — or re-run the demo seeder, which does not auto-release.

## URLs

- Template list: `http://127.0.0.1:18000/setup/result-templates`
- Create: `http://127.0.0.1:18000/setup/result-templates/create`
- Print batch (finalized session id 3 after demo seed): `http://127.0.0.1:18000/release/print/batches/3`

## Historical implementation evidence (not current maintenance verification)

- Earlier feature-cut evidence recorded 444 passed / 2 skipped / 23,346 assertions and a live browser print flow. This is historical and does not establish a current full-suite pass.
- Current maintenance gates observed earlier: editor tests **18/18**, Result Sheet frontend tests **104/104**, production build passed, and targeted backend coverage **36 tests / 196 assertions**. A full backend attempt timed out at **120 seconds**; no full-suite pass is claimed.
- Browser proof for the current preview-status and report-title fixes, including initial-load and Inertia-navigation `StaffLayout` document-title behavior, remains MFA/enrollment-blocked. Final independent Standards and Spec reviews found no implementation issues.

## Open follow-ups (not in this cut)

- Reports/export reuse of the pipeline; admission-slip printing; result-sheet template editor beyond HTML/DOCX; global `release_mode` settings toggle (currently per-release mode gates printing).
