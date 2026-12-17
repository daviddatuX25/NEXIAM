# Spec: Document Studio Dynamic Assets & Template Bundle Architecture

## ADDED Requirements

### Requirement: Word Stage 3 Auto-Preview
When staff navigate to the final stage in the template editor, the system SHALL automatically initiate production PDF preview generation regardless of template mode (HTML or Word).

#### Scenario: Word template auto-previews upon reaching Stage 3
- **GIVEN** staff are editing or creating a Word template on Stage 2 (Upload & Analyze) with a valid analysis
- **WHEN** staff click "Next to Preview"
- **THEN** the editor advances to Stage 3 and dispatches `runPreview()` automatically without requiring staff to click "Refresh".

#### Scenario: Word template auto-previews when loaded directly on Stage 3
- **GIVEN** an existing Word template or draft is opened directly at Stage 3
- **WHEN** the editor component mounts
- **THEN** the system automatically schedules and renders the production PDF preview.

---

### Requirement: OpenXML Word Shape-Fill Asset Injection
The Word document filler SHALL detect registered dynamic visual asset placeholders inside native Word shapes, calculate their exact English Metric Unit (EMU) dimensions, inject the generated asset as a shape fill (`a:blipFill`), and strip the placeholder text run, preserving the exact document pagination budget.

#### Scenario: 2x2 Photo injected into Word shape
- **GIVEN** a Word (.docx) template containing a 2.0" × 2.0" rectangle shape with text `{{applicant_photo_2x2}}`
- **WHEN** the template is filled for an applicant with a verified intake photo
- **THEN** the shape background is updated to `a:blipFill` referencing the photo binary, the internal placeholder text is stripped, and the shape's original width, height, position, and border properties remain 100% frozen.

#### Scenario: Candidate has no digital photo
- **GIVEN** a Word template containing `{{applicant_photo_2x2}}`
- **WHEN** the template is filled for an applicant who has not uploaded an ID photo
- **THEN** the engine injects a 2x2 inch dashed placeholder graphic with centered text "AFFIX 2X2 PHOTO HERE", permitting physical paper distribution without generation failure.

---

### Requirement: On-The-Fly Verification QR Code Generation
The system SHALL generate high-resolution (300 DPI) verification QR codes in-memory at render time using `endroid/qr-code`, binding to canonical signed URLs or locator tokens without persisting redundant image files to storage.

#### Scenario: Verification QR code injected into document
- **GIVEN** a template declaring `{{verification_qr}}`
- **WHEN** document generation executes
- **THEN** an in-memory 300-DPI PNG QR code is generated from the signed verification URL, injected into the designated shape or image frame, and verified for scanner legibility.

---

### Requirement: Visual Studio Canvas Components
The web-based template builder (`ResultSheetStudio`) SHALL provide dedicated `dynamic_image` and `dynamic_qr` canvas blocks supporting millimeter dimensions, aspect-ratio clamping, and visual inspector configuration.

#### Scenario: Author drags dynamic QR code onto canvas
- **GIVEN** staff are designing an HTML template in Visual Studio mode
- **WHEN** staff drag a `Dynamic QR` block from the component palette onto the canvas
- **THEN** the canvas renders a square QR code at the configured millimeter size ($15\text{ mm}$–$50\text{ mm}$), and the compiled DomPDF output matches the canvas dimensions exactly.

---

### Requirement: Pluggable Template Bundle Specification
The system SHALL provide a versioned, portable bundle format (`nexiam.document-bundle.v1`) allowing templates and their configurations to be packaged, exported, and imported across surfaces.

#### Scenario: Staff export an approved template
- **GIVEN** an active, approved template exists in the catalog
- **WHEN** staff invoke the export action
- **THEN** a ZIP archive containing `manifest.json`, blueprint/source files, and SHA-256 checksums is generated and returned as a downloadable binary.

#### Scenario: Staff import an untrusted template bundle
- **GIVEN** staff upload a `.zip` template bundle
- **WHEN** the import action processes the archive
- **THEN** the system validates the archive against Zip-Slip, decompression bombs, XXE in XML parts, and macro injection
- **AND** the imported template is created strictly as an unapproved draft with `is_active = false`, requiring human review and explicit activation before production use.
