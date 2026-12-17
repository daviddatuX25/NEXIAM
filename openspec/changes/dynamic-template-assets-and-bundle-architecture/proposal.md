# Change: Dynamic QR & Image Asset Adoption and Template Bundle Architecture

## Why
NEXIAM's modular document studio (`ResultSheetTemplateEditor`, `ResultSheetStudio`, and `ReportTemplates`) powers all institutional stationery: Official Score Sheets, Examination Permits, Certificates of Eligibility, Passing Reports, and Transcripts.

Two operational limitations and one strategic capability gap currently constrain the document pipeline:
1. **Word Stage 3 Auto-Preview Defect**: In `ResultSheetTemplateEditor.svelte`, navigating to the final stage for Word templates fails to trigger PDF generation automatically because the transition guard expects the HTML stage ID (`verify`) rather than the Word stage ID (`preview`). Users land on an empty preview requiring a manual click on "Refresh".
2. **Dynamic Visual Artifacts & Layout Shifts in Word (.docx)**: Institutional stationery requires candidate 2x2 ID photos, cryptographic verification QR codes, and digital signatures. Standard inline image insertion (`wp:inline`) expands line heights, pushes tables off-screen, and spills strict one-page documents onto a second page. Authors need a way to draw visual Word shapes (e.g. 2.0" × 2.0" rectangle) with native borders and corners that dynamically fill with verified assets (`a:blipFill`) while keeping the document pagination budget 100% frozen.
3. **Template Portability & Seeder Catalog**: Templates currently live across database seeders with hardcoded SQL/HTML strings and loose filesystem assets. A standardized, Git-diffable directory catalog and self-contained bundle format (`nexiam.document-bundle.v1`) is required so seeders and future multi-campus deployments can package template metadata, blueprints, Word sources, and placeholder schemas without manual setup.

## What Changes
1. **Immediate Word Preview Auto-Trigger**:
   - Update `ResultSheetTemplateEditor.svelte` so `goToStage()` and `onMount()` recognize both `verify` (HTML) and `preview` (Word) as the final preview stage, initiating `runPreview()` automatically upon arrival.
2. **Word Shape-Fill Asset Engine (`DocxShapeAssetInjector`)**:
   - Ingest native Word shapes (`wps:wsp` inside `w:drawing -> wp:anchor` and `v:shape`) containing dynamic placeholders (`{{applicant_photo_2x2}}`, `{{verification_qr}}`).
   - Extract exact author-defined bounding box in EMUs ($1\text{ in} = 914,400\text{ EMUs}$, $1\text{ mm} = 36,000\text{ EMUs}$).
   - Inject image binaries into `word/media/` and apply shape fill (`a:blipFill` with relationship ID `r:embed="rIdX"`).
   - Strip internal placeholder text runs from `w:txbxContent` and freeze layout dimensions with zero line jumping.
   - For missing candidate photos, generate a crisp 2x2 dashed placeholder frame with centered text: `"AFFIX 2X2 PHOTO HERE"`.
3. **Verification QR Generation Pipeline**:
   - Generate high-resolution ($300\text{ DPI}$) verification QR codes in-memory via `endroid/qr-code` using active signed tokens and URLs.
4. **Visual Studio Canvas Integration (`dynamic_image` & `dynamic_qr`)**:
   - Register dedicated `dynamic_image` and `dynamic_qr` component renderers in `ComponentRendererRegistry`.
   - Implement millimeter bounding physics, aspect-ratio lock ($1:1$, $2:2$, $4:3$), and cover/contain fit in `ResultSheetStudio.svelte`.
   - Compile to deterministic vector markup in `DocumentBlueprintCompiler` for DomPDF.
5. **Pluggable Template Bundle Specification (`nexiam.document-bundle.v1`)**:
   - Define `manifest.json` schema specifying surface key, mode, paper bounds, compiler version, file roles, and SHA-256 hashes.
   - Implement `DirectoryBundleReader` for Git-diffable, reviewable seed catalogs under `database/seed-assets/templates/`.
   - Implement transport-only `DocumentBundlePackage` (ZIP) with strict security bounds (Zip-Slip prevention, 50MB aggregate cap, nested archive inspection budget for DOCX, zero XML external entity expansion).
   - Domain-owned adapters (`ResultSheetBundleAdapter`, `ReportTemplateBundleAdapter`) ensure imported bundles always land as inactive drafts (`is_active = false`) requiring explicit staff approval.

## Modified Capabilities
- `guidance.assessment.catalog`: Author and export/import Result Sheet templates with dynamic visual assets.
- `registrar.setup.manage` & `registrar.reports.view`: Author and export/import Registrar report templates with dynamic visual assets.
- `guidance.reports.view`: Author and export/import Guidance report templates with dynamic visual assets.

## Non-Goals
- No automatic activation of imported bundles: imported templates must always land as unapproved drafts with `is_active = false`.
- No remote image URL fetching (SSRF prevention): dynamic assets are resolved strictly from verified local/sensitive storage or in-memory generators.
- No executable Office content: macro-enabled templates (`.docm`, VBA projects, OLE objects, ActiveX controls) are rejected fail-closed.
- No generic poster builder: admission slips and examination permits consume this engine via adapters; no universal document framework rewrite is attempted.
