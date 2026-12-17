# HANDOFF — Modular Document Thumbnail & Media Service

**OpenSpec Change:** `modular-media-thumbnails`  
**Status:** COMPLETE — Verified 2026-10-01  
**Date:** 2026-10-01  

---

## 1. Verification Evidence

### Backend Pest Test Suites (All Pass — 331 Assertions across 10 Suites)
- `tests/Unit/Support/ImageThumbnailScalerTest.php`: **10 passed (31 assertions)**
- `tests/Unit/Support/PdfThumbnailRasterizerTest.php`: **3 passed (29 assertions)**
- `tests/Unit/Support/MediaStreamResponderTest.php`: **3 passed (15 assertions)**
- `tests/Feature/Support/SensitiveAssetStoreDerivativeTest.php`: **9 passed (31 assertions)**
- `tests/Unit/DocumentTemplate/DocumentThumbnailServiceTest.php`: **6 passed (26 assertions)**
- `tests/Unit/Reports/ReportTemplateChecksumTest.php`: **3 passed (11 assertions)**
- `tests/Feature/ResultSheet/ResultSheetRendererTest.php`: **4 passed (12 assertions)**
- `tests/Feature/Setup/ReportTemplateSetupTest.php`: **9 passed (116 assertions)**
- `tests/Feature/ResultSheet/ResultSheetTemplateTest.php`: **2 passed (19 assertions)**
- `tests/Feature/Assessment/OmrHardeningTest.php`: **1 passed (41 assertions)**

### Frontend Vitest Suite
- `tests/frontend/material-document-preview.test.ts`: **5 passed (5 assertions)**
  - Renders wireframe fallback when `src` is null or empty string.
  - Renders `<img>` when `src` is provided.
  - Renders wireframe fallback when image `onerror` triggers.
  - Resets failure state when `src` property changes to a new URL.

### Code Style
- `vendor/bin/pint --format agent`: **passed** across all modified and newly created files.

---

## 2. Demo Credentials & Recreate Commands

### Recreate / Reset Commands
```bash
cd system
docker compose exec -T app php artisan foundation:reset --force
docker compose exec -T app php artisan test tests/Feature/Setup/ReportTemplateSetupTest.php
docker compose exec -T app php artisan test tests/Feature/ResultSheet/ResultSheetTemplateTest.php --filter="thumbnail"
docker compose exec -T app php artisan test tests/Feature/Assessment/OmrHardeningTest.php --filter="gallery thumbnails"
```

### Staff Logins
| Role | Email | Password | Starting URL |
|---|---|---|---|
| **Guidance Counselor** | `guidance.counselor@nexiam.test` | `password` | `/setup/report-templates` |
| **Registrar Administrator** | `registrar.admin@nexiam.test` | `password` | `/setup/report-templates` |
| **Test Administrator** | `guidance.counselor@nexiam.test` | `password` | `/setup/result-templates` |
| **Scoring / OMR Proctor** | `guidance.counselor@nexiam.test` | `password` | `/grading` |

---

## 3. Feature URLs

- **Report Templates Hub:** `/setup/report-templates` (Shows office-partitioned surfaces with real raster thumbnails)
- **Guidance Passing Report Surface:** `/setup/report-templates/passing_report` (Surface listing with per-template cards)
- **Registrar Quota Surface:** `/setup/report-templates/course_quota_qualifiers` (Registrar surface cards)
- **Reports Hub:** `/reports` (Visual report cards consuming active template thumbnails)
- **Result Sheet Templates Index:** `/setup/result-templates` (Management list with real raster thumbnails)
- **OMR Scoring & Scanner Gallery:** `/grading/sessions/{id}/omr` (Batch gallery cards render lightweight WebP thumbnails; detailed item review retains full-resolution captures)

---

## 4. Key Architectural Invariants & Security Guarantees

1. **Zero New Composer Dependencies & Zero ImageMagick/Ghostscript Attack Surface:**
   - Image scaling, EXIF orientation, and WebP re-encoding run natively via installed `ext-gd` and `ext-exif`. Re-encoding strips all incoming EXIF/XMP/comment polyglots.
   - PDF rasterization runs strictly through `/usr/bin/pdftoppm` using Symfony `Process` argument arrays (immune to shell injection), avoiding Ghostscript RCE vectors (CVE-2024-29510).
   - Temporary PDF rasterization directories in `/tmp` are strictly cleaned up within `finally` blocks on both success and failure.

2. **Authenticated AEAD Encryption for Sensitive OMR Derivatives:**
   - Sensitive capture thumbnails are encrypted with `sodium_crypto_aead_xchacha20poly1305_ietf` under `storage/app/sensitive/{path}.thumbnail.v1`.
   - Additional Authenticated Data (`AAD`) binds the exact stored path and source HMAC: `v1:{$path}:{$sourceHmac}`.
   - Decryption enforces tag authentication before any bytes are served. If a sheet is replaced or re-aligned, the old sidecar fails authentication and is safely purged without database migrations.

3. **Inertia Page Protection & Thundering-Herd Defenses:**
   - No document conversion runs within Inertia `GET` page projections.
   - Cold thumbnail misses return a fast, non-image private `404` (`Cache-Control: private, no-store`) while unique background jobs (`RenderReportTemplateThumbnailJob`, `RenderResultSheetThumbnailJob`) compile the PDF outside HTTP requests.
   - `MaterialDocumentPreview.svelte` displays its SVG/CSS schematic wireframe while loading or upon 404, smoothly switching to the raster image upon load.
   - Version-pinned URLs (`?v={fingerprint}`) deliver HTTP `304 Not Modified` and `Cache-Control: private, max-age=31536000, immutable` without stale browser cache poisoning.
