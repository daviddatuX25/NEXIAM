# Handoff: Document Studio Dynamic Assets & Template Bundle Architecture

**Date:** 2026-10-03  
**Status:** IMPLEMENTATION COMPLETE & VERIFIED  
**Target OpenSpec Change:** `openspec/changes/dynamic-template-assets-and-bundle-architecture/`  

---

## 1. Executive Summary & Verification Evidence

All 28 tasks across all 6 phases of `dynamic-template-assets-and-bundle-architecture` have been fully implemented, verified, and locked with passing automated suites and real Chromium browser evidence.

### Implemented Capabilities
1. **Word Stage 3 Auto-Preview**:
   - `ResultSheetTemplateEditor.svelte`: Navigation to Stage 3 now recognizes `(targetDescriptor.id === 'verify' || targetDescriptor.id === 'preview')`. Advancing to Stage 3 immediately invokes `runPreview()` without requiring a manual click on "Refresh".
   - `onMount()` automatically schedules preview on Stage 3 for both HTML and Word templates.
2. **OpenXML Shape-Fill Engine (`DocxShapeAssetInjector`)**:
   - Scans DrawingML shapes (`wps:wsp` inside `<w:drawing><wp:anchor>`) and VML `<v:shape>` for registered asset placeholders (`{{applicant_photo_2x2}}`, `{{verification_qr}}`).
   - Extracts bounding box dimensions in EMUs ($1\text{ in} = 914,400\text{ EMUs}$).
   - Injects `<a:blipFill>` referencing image binaries in `word/media/` via new relationships in `word/_rels/document.xml.rels`.
   - Clears internal placeholder text runs from `wps:txbxContent` to keep the photo clear.
   - Preserves 100% frozen layout budget: zero line jumps, zero table pushes, zero page spills.
3. **Dynamic Asset Resolution & Missing Photo Fallback**:
   - `DynamicAssetResolutionService`: Renders 300-DPI verification QR codes in-memory via `endroid/qr-code`.
   - Loads candidate intake photos from storage with EXIF validation and centering crop.
   - For candidates without digital photos, renders a crisp 2x2 inch dashed box with uppercase centered text `"AFFIX 2X2 PHOTO HERE"`, allowing campus operations to print physical permits without failure.
4. **Visual Studio Canvas Integration**:
   - `dynamic_image` and `dynamic_qr` registered in `ComponentRendererRegistry.php` and `ResultSheetBuilderSchema.php`.
   - Added Svelte canvas preview badges and inspector controls for fit, fallback, QR error correction level, and data bindings in `ResultSheetStudio.svelte` and `ResultSheetComponentPreview.svelte`.
5. **Template Bundle Package & Directory Catalog (`nexiam.document-bundle.v1`)**:
   - `DocumentBundlePackage`: Zip-Slip defense, 50MB uncompressed limit, nested Word XML bomb inspection budgets (max 100MB expanded, 200 members), and strict XXE guard (`<!DOCTYPE`, `<!ENTITY` rejection).
   - `DirectoryBundleReader`: Zero-ZIP Git-diffable template directory ingestion from `system/database/seed-assets/templates/`.
   - Adapters (`ResultSheetBundleAdapter`, `ReportTemplateBundleAdapter`) and actions (`ExportDocumentTemplateBundle`, `ImportDocumentTemplateBundle`) enforcing the inviolable rule: **imported templates always land as inactive drafts (`is_active = false`)**.
   - `ResultSheetTemplateSeeder` refactored to read from directory catalog.

---

## 2. Test Suite & Verification Results

1. **Frontend Vitest Suites:**
   ```bash
   cd system && npx vitest run tests/frontend/result-sheet-template-editor-interaction.test.ts tests/frontend/result-sheet-studio-dynamic-assets.test.ts tests/frontend/report-template-page-title.test.ts
   ```
   - **Result:** `Test Files 3 passed (3), Tests 29 passed (29)`
2. **Backend Pest Unit & Feature Suites:**
   ```bash
   docker compose -f system/compose.yaml exec -T app php artisan test --compact tests/Unit/DocumentTemplate/ tests/Feature/DocumentTemplate/
   ```
   - **Result:** `Tests 25 passed (103 assertions)`
3. **Pint PHP Formatter:**
   ```bash
   docker compose -f system/compose.yaml exec -T app vendor/bin/pint --dirty --format agent
   ```
   - **Result:** `{"tool":"pint","result":"passed"}`
4. **Prettier Frontend Formatter:**
   - **Result:** All touched `.svelte` and `.ts` files clean and formatted.
5. **Production Build:**
   ```bash
   cd system && npm run build
   ```
   - **Result:** `✓ built in 57.45s` with zero errors.
6. **Live Chromium Browser Smoke Proof:**
   - Word template edit (`/setup/result-templates/2/edit`): Advanced Stage 1 -> Stage 2 -> Stage 3. Immediate state observed: `hasRenderingNotice: true, hasEmptyNotice: false, iframePresent: false`. Settled state observed: `isVerifiedText: true, iframeSrc: "http://127.0.0.1:18000/printing/jobs/8/download#toolbar=0", saveButtonDisabled: false`. Zero manual clicks on Refresh!
   - Passing Report Visual Studio mode (`/setup/report-templates/passing_report/2/edit`): Stage 2 palette confirmed with `11` component types, including `hasDynamicImage: true` and `hasDynamicQr: true`.

---

## 3. Seed Credentials & Live Testing

| Role | Email | Password | 2FA / Authentication Method | Permitted Surfaces |
|---|---|---|---|---|
| **Guidance Counselor** | `guidance.counselor@nexiam.test` | `password` | TOTP Authenticator (seed user ID 5) | `/setup/result-templates`, `/setup/report-templates/passing_report`, `/release` |
| **Registrar Admin** | `registrar.admin@nexiam.test` | `password` | Password login | `/setup/report-templates/course_quota_qualifiers`, `/reports` |

### Generating Live TOTP Code for Testing
```bash
docker compose -f system/compose.yaml exec -T app php artisan tinker --execute '
$state = \Illuminate\Support\Facades\DB::table("staff_authentication_states")->where("user_id", 5)->first();
$secret = \Illuminate\Support\Facades\Crypt::decryptString($state->two_factor_secret);
$g2fa = new \PragmaRX\Google2FA\Google2FA();
echo "Current OTP: " . $g2fa->getCurrentOtp($secret) . "\n";
'
```

### Clean Database Recreation
```bash
docker compose -f system/compose.yaml exec -T app php artisan migrate:fresh --force
docker compose -f system/compose.yaml exec -T app php artisan db:seed --force
docker compose -f system/compose.yaml exec -T app php artisan db:seed --class="Database\\Seeders\\GradingDemoSeeder" --force
```

### Feature URLs
- **Result Sheet Template Edit (Word):** `http://127.0.0.1:18000/setup/result-templates/2/edit`
- **Passing Report Template Edit:** `http://127.0.0.1:18000/setup/report-templates/passing_report/2/edit`
- **Course Quota Qualifiers Edit:** `http://127.0.0.1:18000/setup/report-templates/course_quota_qualifiers/1/edit`
- **Result Sheet Templates Index:** `http://127.0.0.1:18000/setup/result-templates`
