## ADDED Requirements

### Requirement: Authorized template catalogs SHALL expose versioned image previews
Report-template and result-sheet-template catalog rows SHALL expose a thumbnail URL derived from the current template content identity and thumbnail-renderer version. The URL SHALL contain no document bytes, applicant data, or storage path. Fetching it SHALL reauthorize the current actor and template/surface scope; a stale fingerprint or cross-surface template SHALL fail closed.

#### Scenario: Render report-template catalog thumbnail
- **WHEN** a user with the surface's current view capability requests a report-template thumbnail URL whose fingerprint matches the current template
- **THEN** the system returns the current first-page PNG with private cache headers and an ETag

#### Scenario: Deny cross-surface or stale template thumbnail
- **WHEN** a user requests a template from an unauthorized surface or supplies a fingerprint from a previous template version
- **THEN** the system returns a safe denial or not-found response and never serves the old thumbnail

#### Scenario: Expose result-sheet template thumbnail
- **WHEN** an authorized Guidance assessment-catalog user loads the result-template index
- **THEN** each row receives a URL fingerprinted by `ResultSheetTemplate::printChecksum()` and the renderer version without changing the existing list layout or permissions

### Requirement: Template thumbnail generation SHALL not run in page requests
The system SHALL generate template thumbnails in bounded queue work, not while assembling an Inertia page or serving a template-image GET. A cache miss SHALL enqueue at most one job for that template version, return a non-image private `404` with `Cache-Control: private, no-store`, and allow the existing preview fallback to render. Successful template saves/updates MAY warm the exact current version after commit; warm dispatch failure SHALL NOT fail the saved template.

#### Scenario: Cold thumbnail request
- **WHEN** an authorized thumbnail GET finds no cached image
- **THEN** it queues unique version-bound work and returns a non-image miss without rendering PDF/DOCX in the request

#### Scenario: Duplicate cold requests
- **WHEN** multiple authorized requests ask for the same uncached template fingerprint
- **THEN** at most one queued render is active for that fingerprint and document-render concurrency remains bounded across different templates

#### Scenario: DOCX conversion timeout
- **WHEN** a DOCX thumbnail conversion exceeds its dedicated deadline or fails
- **THEN** the job stores no thumbnail, the template save and list page remain successful, and the preview URL returns the documented non-image miss state

### Requirement: Template thumbnail generation SHALL use bounded sample-only rendering
The template thumbnail job SHALL render only approved template sample context, rasterize only page one, validate output MIME/dimensions/size, apply a hard process timeout, and remove every temporary input/output/profile file on success and failure. It SHALL NOT use live applicant or score data. The thumbnail cache identity SHALL include source checksum, surface/template identity, output transform, and renderer version.

#### Scenario: Content edit invalidates prior preview
- **WHEN** a template's rendered HTML, builder content, DOCX checksum, paper layout, or renderer version changes
- **THEN** the next URL uses a new fingerprint and cannot return the prior cached image

#### Scenario: Renderer failure cleanup
- **WHEN** PDF conversion, rasterization, image validation, or storage fails
- **THEN** temporary files are removed, no incomplete cache entry is treated as ready, and callers receive the fallback state

### Requirement: Template preview components SHALL show truthful loading and failure fallback
`MaterialDocumentPreview` SHALL show its existing CSS wireframe while a thumbnail is absent or loading, show the raster after a successful image load, and return to the wireframe after a failed load. A changed thumbnail URL SHALL clear the previous failure state. All current report/result-template consumers SHALL pass the server-projected URL when present.

#### Scenario: Preview image is loading or absent
- **WHEN** a template card has no thumbnail URL or its image has not loaded successfully
- **THEN** the existing wireframe remains visible and accessible

#### Scenario: Preview image fails then URL changes
- **WHEN** an image request fails and later the server projects a different versioned URL
- **THEN** the component displays the fallback until the new image loads, then displays that image
