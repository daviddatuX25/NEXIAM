## 1. Bounded media primitives and encrypted derivative storage

- [x] 1.1 Add `App\Support\Media\ImageExifOrientation` and fixed-policy `ImageThumbnailScaler` for JPEG/PNG/WebP, max 25 MiB input, configured dimensions/pixels, orientation, white alpha flattening, 240px-wide WebP re-encoding, and metadata removal; add unit tests for formats, dimensions, EXIF, invalid/mismatched MIME, and size/pixel rejection.
- [x] 1.2 Add `App\Support\Media\PdfThumbnailRasterizer` for first-page PDF bytes to 240px PNG using Symfony Process argument arrays, 150-PPI/first-page bounds, explicit input/output/process limits, and `finally` cleanup; add success, invalid PDF, timeout/failure, and temp cleanup tests.
- [x] 1.3 Add `App\Support\Http\MediaStreamResponder` for allowlisted inline image responses, ETag/304, nosniff, content length, and caller-owned cache policy; add response behavior tests.
- [x] 1.4 Add versioned XChaCha20-Poly1305 sensitive-derivative storage to `SensitiveAssetStore`, with HKDF purpose separation, random nonce, path/source-HMAC AAD, fixed sidecar naming, single-flight source lock, authenticated cache read/regeneration, and sidecar cleanup on source overwrite/delete; preserve existing CBC `store()`/`read()` bytes and callers, and add tamper/context/legacy-compatibility tests.

## 2. Private document-thumbnail cache and bounded rendering

- [x] 2.1 Add deterministic `ReportTemplate::sourceChecksum()` covering only rendered source/layout inputs and a unit test for stable identity and source/layout invalidation.
- [x] 2.2 Add `DocumentThumbnailService` for first-page PNG generation, renderer/source fingerprinting, private `local` storage at `thumbnails/{surface}/{id}/{fingerprint}.png`, version checks, per-template single-flight, bounded global render concurrency, stale sibling cleanup, read, and purge; add cache-hit/miss/invalidation/concurrency/failure tests.
- [x] 2.3 Add optional explicit timeout support to the shared `LibreOfficeConverter` and result-sheet converter/renderer call chain while preserving existing default timeouts; add a focused timeout/delegation test without changing ordinary print behavior.
- [x] 2.4 Add unique after-commit report-template thumbnail jobs that render only `DocumentSurfaceInterface::sampleContext()`, generate the PDF outside HTTP requests, verify the source fingerprint before storing, and leave no artifact on timeout/failure; add job tests for HTML/DOCX, stale-source discard, temp cleanup, and failure.
- [x] 2.5 Add unique result-sheet thumbnail jobs using `ResultSheetTemplate::printChecksum()`, `ResultSheetPlaceholderService::sampleData()`, and `ResultSheetRenderer`; apply the thumbnail-only conversion deadline and the same source/version check; add job tests for HTML and DOCX/failure.

## 3. OMR capture thumbnail derivative and authorized delivery

- [x] 3.1 Add `OmrCaptureThumbnailService` over `ImageThumbnailScaler` and the authenticated `SensitiveAssetStore` derivative API; use aligned image when present, raw image otherwise, and return no result for invalid source evidence; add source selection, cache reuse, corruption regeneration, and size-bound tests.
- [x] 3.2 Extend `GradingOmrCapturePresenter` with separate sheet/page `thumbnail_url` values while retaining each existing full-resolution `image_url` unchanged.
- [x] 3.3 Add the fixed `variant=thumbnail` branch to `GradingController::serveOmrImage`; preserve `GUIDANCE_SCORING_OMR`, grading-session ownership, source HMAC/hash checks, and full-resolution behavior; use `image/webp` and `private, no-store`; add feature tests for authorized sheet/page delivery, denied/wrong-session requests, invalid variants, tampering, and source replacement.

## 4. Template routes, projections, and preview UI

- [x] 4.1 Add a fingerprint-bound, surface-authorized report-template thumbnail route. On miss, dispatch one version-bound job and return private `404 no-store`; on hit, use `MediaStreamResponder` with version-pinned immutable caching. Project URLs into `ReportTemplateController::index()` / `surface()` and `ReportProjection`; add feature tests for author/view capabilities, cross-office denial, stale fingerprint, cold queue miss, hit/304, and source update/delete.
- [x] 4.2 Project result-sheet thumbnail URLs from the existing `ResultSheetTemplatesListQuery::forHumanIndex()` without replacing the user’s existing query change. Add a `GUIDANCE_ASSESSMENT_CATALOG`-authorized, checksum-bound thumbnail route, cold-job miss, and cleanup on template deletion; extend `ResultSheetTemplateTest.php` for permissions, source invalidation, hit/304, and non-500 miss/failure.
- [x] 4.3 Update `MaterialDocumentPreview.svelte` to keep the existing wireframe visible until image load succeeds and after failure; reset state when `src` changes. Pass thumbnail URLs through report hub, report surface, reports index, and result-sheet index; use `thumbnail_url` only for OMR cards while detailed review keeps `image_url`. Add/update frontend tests for absent/loading/success/error/changed URL.

## 5. Compose verification and handoff

- [x] 5.1 Run the focused unit/Pest/frontend suites for all changed surfaces, Pint, and required LSP diagnostics/references once after the implementation batch; fix any red result before marking tasks complete.
- [x] 5.2 Smoke actual authorized report-template, result-template, and OMR gallery surfaces with cold/warm cache, stale source, DOCX timeout/failure, and image-load failure; verify the wireframe and full-resolution review path in browser.
- [x] 5.3 Update this change's `HANDOFF.md` with staff seed credentials, Compose reset/recreate commands, expected starting state, feature URLs, verification evidence, OMR derivative security/retention limitations, and the fact that this does not qualify/promote OMR.