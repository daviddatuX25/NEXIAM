# Tasks: Dynamic QR & Image Asset Adoption and Template Bundle Architecture

## Phase 1: Word Stage 3 Auto-Preview Repair (Immediate)

- [X] 1.1 In `system/resources/js/Components/ResultSheet/ResultSheetTemplateEditor.svelte`, update `goToStage()` at line 1098 to recognize `(targetDescriptor.id === 'verify' || targetDescriptor.id === 'preview')` as the final stage condition for triggering `runPreview()`.
- [X] 1.2 In `system/resources/js/Components/ResultSheet/ResultSheetTemplateEditor.svelte`, update `onMount()` at line 202 to schedule preview on stage 3 for both HTML and Word templates when an existing template or raw file is present.
- [X] 1.3 Add Vitest regression tests in `system/tests/frontend/result-sheet-template-editor-interaction.test.ts` proving that navigating to the final stage in Word mode automatically dispatches `runPreview()` without requiring a manual click on Refresh.

## Phase 2: Dynamic Asset Resolution & Verification QR Pipeline

- [X] 2.1 Create `App\DocumentTemplate\Services\DynamicAssetResolutionService` in `system/app/DocumentTemplate/Services/DynamicAssetResolutionService.php`.
- [X] 2.2 Implement `renderVerificationQr(string $url, int $size = 600): string` using `Endroid\QrCode\QrCode` and `PngWriter`, returning 300-DPI PNG bytes.
- [X] 2.3 Implement `resolveCandidatePhoto(?string $path, int $widthEmu, int $heightEmu): string` loading from `SensitiveAssetStore` / local storage with aspect-ratio validation.
- [X] 2.4 Implement `renderPhotoAffixFallback(int $widthEmu, int $heightEmu): string` generating the standard 2x2 dashed placeholder box with "AFFIX 2X2 PHOTO HERE" centered text.
- [X] 2.5 Add unit tests in `system/tests/Unit/DocumentTemplate/DynamicAssetResolutionServiceTest.php` covering QR rendering, photo ingestion, missing photo fallback, and dimensions.

## Phase 3: OpenXML Shape-Fill Engine (`DocxShapeAssetInjector`)

- [X] 3.1 Create `App\DocumentTemplate\Support\DocxShapeAssetInjector` in `system/app/DocumentTemplate/Support/DocxShapeAssetInjector.php`.
- [X] 3.2 Implement DrawingML parser scanning `w:drawing -> wp:anchor -> a:graphic -> a:graphicData -> wps:wsp` and VML `v:shape` for registered placeholder tags (`{{applicant_photo_2x2}}`, `{{verification_qr}}`).
- [X] 3.3 Implement EMU extent extractor reading width/height from `<wp:extent cx="..." cy="..."/>`.
- [X] 3.4 Implement relationship allocator injecting media assets into `word/media/` and adding `rId` references in `word/_rels/document.xml.rels`.
- [X] 3.5 Implement `a:blipFill` injector replacing shape fill with the image relationship and emptying placeholder text from `w:txbxContent`.
- [X] 3.6 Wire `DocxShapeAssetInjector` into `DocxTemplateFiller::fillDocx()`.
- [X] 3.7 Add unit tests in `system/tests/Unit/DocumentTemplate/DocxShapeAssetInjectorTest.php` proving zero reflow, correct EMU extents, and valid relationship IDs.

## Phase 4: Visual Studio Canvas Components (`dynamic_image` & `dynamic_qr`)

- [X] 4.1 Register `dynamic_image` and `dynamic_qr` component definitions in `system/app/DocumentTemplate/Rendering/ComponentRendererRegistry.php`.
- [X] 4.2 Add DomPDF HTML compilation in `system/app/DocumentTemplate/Rendering/DocumentBlueprintCompiler.php` compiling dynamic image and QR blocks to print-ready CSS/image tags.
- [X] 4.3 Add Svelte canvas preview renderers in `system/resources/js/Components/ResultSheet/ResultSheetStudio.svelte` supporting millimeter sizing, aspect ratio locks, and sample data rendering.
- [X] 4.4 Add inspector controls in `system/resources/js/Components/ResultSheet/` for fit mode, fallback mode, QR error correction level, and data binding selectors.
- [X] 4.5 Add Vitest component tests in `system/tests/frontend/result-sheet-studio-dynamic-assets.test.ts` asserting canvas rendering, dragging, and inspector updates.

## Phase 5: Template Bundle Specification & Seeder Directory Catalog

- [X] 5.1 Create `App\DocumentTemplate\Packaging\DocumentBundlePackage` in `system/app/DocumentTemplate/Packaging/DocumentBundlePackage.php` for `nexiam.document-bundle.v1` ZIP archives.
- [X] 5.2 Implement Zip-Slip prevention, 50MB uncompressed cap, nested Word XML bomb inspection budgets (max 100MB expanded, 200 members), and strict XXE prohibitions.
- [X] 5.3 Implement `App\DocumentTemplate\Packaging\DirectoryBundleReader` in `system/app/DocumentTemplate/Packaging/DirectoryBundleReader.php` reading Git-diffable directory catalogs from `system/database/seed-assets/templates/`.
- [X] 5.4 Implement domain adapters `ResultSheetBundleAdapter` and `ReportTemplateBundleAdapter` implementing `DocumentTemplateBundleAdapterInterface`.
- [X] 5.5 Create `ExportDocumentTemplateBundle` and `ImportDocumentTemplateBundle` actions enforcing `is_active = false` unapproved draft invariants.
- [X] 5.6 Refactor `ResultSheetTemplateSeeder` and `ReportTemplateSeeder` to use `DirectoryBundleReader`.
- [X] 5.7 Add feature tests in `system/tests/Feature/DocumentTemplate/DocumentBundlePackageTest.php` covering export, import, malicious ZIP rejection, XXE rejection, and seeder parity.

## Phase 6: Verification, Browser Proof, and Review

- [X] 6.1 Run full frontend Vitest suite across all document studio tests.
- [X] 6.2 Run backend Pest feature and unit suites for document templates.
- [X] 6.3 Run production build `npm run build` and Prettier format checks.
- [X] 6.4 Live browser smoke testing: verify Word 2x2 photo and QR code preview in live browser, verify Visual Studio canvas rendering, and verify directory catalog seeder execution.
- [X] 6.5 Conduct two-axis independent code review (Standards + Spec) and update handoff evidence.
