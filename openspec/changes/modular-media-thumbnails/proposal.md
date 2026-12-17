## Why

Report and result-sheet template cards currently receive no raster preview, while OMR gallery cards request the complete encrypted capture image even though they display only a small card. This change adds bounded, versioned document thumbnails and encrypted OMR thumbnail derivatives without changing document authority, OMR scoring, or full-resolution evidence review.

## What Changes

- Add bounded, domain-neutral PDF first-page rasterization and image thumbnail scaling using the existing `pdftoppm`, GD, and EXIF runtime capabilities; do not add image-processing Composer dependencies.
- Add a private, source-versioned document-thumbnail cache for report and result-sheet templates. Template page projections stay render-free; conversion runs in bounded queue jobs, and authorized thumbnail requests return a non-image miss while work is pending.
- Add fixed-size OMR gallery derivatives encrypted with a versioned authenticated format, bound to the exact source path and source HMAC. Keep existing full-resolution capture reads and review behavior unchanged.
- Preserve existing surface and session authorization at thumbnail fetch time. Add conditional HTTP responses, cache keys bound to source and renderer versions, and visible CSS/SVG fallback when an image fails.
- Preserve existing template list layouts and vocabulary. Applicant credential-photo upload/storage, general-purpose dynamic image transformation URLs, public media serving, OMR scoring/qualification policy, and changing the legacy sensitive-asset format are out of scope.

## Capabilities

### New Capabilities
- `document-preview-thumbnails`: authorized, source-versioned thumbnails for report and result-sheet template catalog previews, generated outside page requests.
- `sensitive-capture-thumbnails`: bounded OMR gallery derivatives stored encrypted and source-bound, with full-resolution authorized evidence remaining available for review.

### Modified Capabilities

None. The change adds preview behavior; it does not modify the requirements of the active OMR paper lifecycle or scoring authority.

## Impact

- PHP modules under `system/app/Support`, `system/app/DocumentTemplate`, `system/app/Assessment/Omr`, `system/app/ResultSheet`, and affected setup/report controllers and projections.
- `system/routes/web.php`, `system/resources/js/Pages/Assessment/Omr/Capture.svelte`, `system/resources/js/Components/kit/MaterialDocumentPreview.svelte`, and their current template-page consumers.
- Focused Pest and frontend coverage; `system/compose.yaml` only if required for queue execution. No database migration and no Composer dependency change are intended.
- Product trace: PRD `REQ-VS-031` (responsive accessible OMR/document preview) and `REQ-VS-032` (document graphics and authorized alternatives); OMR behavior remains gated and unchanged under `REQ-VS-010` and E2-S21. Legacy disposition: preserve existing result-template list and review journeys; rewrite only image delivery/storage and preserve the full-resolution OMR evidence path.
