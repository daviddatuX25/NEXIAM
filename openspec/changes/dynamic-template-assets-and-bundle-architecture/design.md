# Technical Design: Dynamic QR & Image Asset Adoption and Template Bundle Architecture

## 1. Architectural Topology

```text
┌────────────────────────────────────────────────────────────────────────────────────────┐
│                                Document Template Studio                                │
│       (ResultSheetTemplateEditor · ResultSheetStudio · ReportTemplateEditor)           │
└───────────────────────────────────────────┬────────────────────────────────────────────┘
                                            │
               ┌────────────────────────────┴────────────────────────────┐
               ▼                                                         ▼
 [Microsoft Word / OpenXML Pipeline]                       [Visual Studio / HTML Canvas]
               │                                                         │
  ┌────────────▼─────────────┐                              ┌────────────▼─────────────┐
  │   DocxTemplateFiller     │                              │ DocumentBlueprintCompiler│
  └────────────┬─────────────┘                              └────────────┬─────────────┘
               │                                                         │
  ┌────────────▼───────────────────────────┐                ┌────────────▼─────────────┐
  │ DocxShapeAssetInjector                 │                │ ComponentRendererRegistry│
  ├────────────────────────────────────────┤                ├──────────────────────────┤
  │ 1. Scan `w:drawing`, `wp:anchor`       │                │ • `dynamic_image`        │
  │ 2. Match `{{photo_*}}`, `{{qr_*}}`     │                │ • `dynamic_qr`           │
  │ 3. Extract EMU dimensions (cx, cy)     │                │ • SVG / Canvas preview   │
  │ 4. Inject `a:blipFill` + `r:embed`     │                │ • DomPDF vector compile  │
  │ 5. Strip placeholder text run          │                └────────────┬─────────────┘
  └────────────┬───────────────────────────┘                             │
               │                                                         │
               └────────────────────────────┬────────────────────────────┘
                                            ▼
                       ┌─────────────────────────────────────────┐
                       │     DynamicAssetResolutionService       │
                       ├─────────────────────────────────────────┤
                       │ • QR: Render 300-DPI via endroid/qr-code│
                       │ • Photo: Load from SensitiveAssetStore  │
                       │ • Fallback: "AFFIX 2X2 PHOTO HERE" badge│
                       │ • Signatures: Authorized SVG/PNG seals  │
                       └─────────────────────────────────────────┘
```

---

## 2. OpenXML Word Shape-Fill Engine

### 2.1 The Problem in Standard WordprocessingML
In WordprocessingML, ordinary inline image replacement (`wp:inline`) expands line spacing:
$$\text{line\_height} = \max(\text{font\_size}, \text{image\_height})$$
A 2x2 inch photo ($144\text{ pt}$) forces the containing paragraph to expand by over an inch, causing tables and signature blocks to push downward and spill a strict 1-page document onto a second page.

### 2.2 The Solution: Shape Fill (`a:blipFill`)
Word DrawingML shapes (`wps:wsp` inside `<w:drawing><wp:anchor>`) have an **absolute, immutable bounding box** defined in English Metric Units (EMUs):
$$1\text{ inch} = 914,400\text{ EMUs} \quad\mid\quad 1\text{ mm} = 36,000\text{ EMUs}$$
$$\text{2.0 in} \times \text{2.0 in} = 1,828,800\text{ EMUs} \times 1,828,800\text{ EMUs}$$

When an author draws a shape in Word and types `{{applicant_photo_2x2}}` inside the shape:
1. `DocxShapeAssetInjector` opens `word/document.xml`.
2. Locates `<w:drawing>` containing `<wps:txbxContent>` with the registered placeholder.
3. Reads the exact extent: `<wp:extent cx="1828800" cy="1828800"/>`.
4. Allocates a new relationship in `word/_rels/document.xml.rels`:
   ```xml
   <Relationship Id="rIdAsset1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/image" Target="media/asset1.png"/>
   ```
5. Adds `asset1.png` into `word/media/` and ensures `image/png` is registered in `[Content_Types].xml`.
6. Replaces the shape's solid/no-fill with `<a:blipFill>`:
   ```xml
   <a:blipFill>
       <a:blip r:embed="rIdAsset1" cstate="print"/>
       <a:stretch>
           <a:fillRect/>
       </a:stretch>
   </a:blipFill>
   ```
7. Empties the `<w:t>` text node inside `<wps:txbxContent>`.
8. **Result**: Word renders the image clipped and styled to the author's native corner radius and borders with **zero line jumps, zero table pushes, and 100% frozen page height**.

---

## 3. Dynamic Asset Resolution & Fallbacks

### 3.1 Verification QR Generation (`DynamicAssetResolutionService`)
- Uses `endroid/qr-code` v6.0 (already pinned in `system/composer.json`).
- Generates high-resolution PNG bytes in-memory:
  ```php
  $qr = new QrCode(
      data: $verificationUrl,
      encoding: new Encoding('UTF-8'),
      errorCorrectionLevel: ErrorCorrectionLevel::Medium,
      size: 600,
      margin: 10,
  );
  $writer = new PngWriter();
  $pngBytes = $writer->write($qr)->getString();
  ```
- No remote network requests; generated entirely in CPU in <3 milliseconds.

### 3.2 Candidate Photo Ingestion & "AFFIX 2X2 PHOTO HERE" Fallback
- Candidate photos are stored on `SensitiveAssetStore` or local private disk.
- When an applicant record has an uploaded photo:
  - Validated with `exif_imagetype()`, re-scaled/cropped to $1:1$ or $2:2$ aspect ratio.
- When an applicant record has **no uploaded photo** (common on examination day prior to photo capture):
  - Injects a pre-rendered, professional fallback graphic: a $2\times 2$ inch light gray dashed box with a subtle camera icon and centered uppercase text:
    `AFFIX 2X2 PHOTO HERE`
  - Allows staff to print permits and result sheets without validation failure, preserving campus operational continuity.

---

## 4. Visual Studio Mode Integration

### 4.1 Component Trait Contract (`docs/pluggable-document-studio-architecture.md` §9.2)
Two dedicated components are added to `ComponentRendererRegistry`:
1. `dynamic_image`:
   - Millimeter coordinates $(x, y, w, h)$.
   - Aspect ratio constraints ($1:1$, $2:2$, $4:3$, free).
   - Fit modes (`cover`, `contain`).
   - Fallback modes (`affix_box`, `silhouette`, `blank`).
2. `dynamic_qr`:
   - Square millimeter coordinates ($15\text{ mm}$ to $50\text{ mm}$).
   - Error correction level (`L`, `M`, `Q`, `H`).
   - Data binding selector (`verification_qr`, `applicant_locator_qr`).

### 4.2 DomPDF Vector Compilation
In `DocumentBlueprintCompiler.php`:
- `dynamic_image`: Compiles to `<div class="component-dynamic-image" style="position:absolute; left:{x}mm; top:{y}mm; width:{w}mm; height:{h}mm; overflow:hidden;"><img src="{resolved_data_uri}" style="width:100%; height:100%; object-fit:cover;" /></div>`.
- `dynamic_qr`: Compiles to `<div class="component-dynamic-qr" style="position:absolute; left:{x}mm; top:{y}mm; width:{w}mm; height:{h}mm;"><img src="data:image/png;base64,{qr_base64}" style="width:100%; height:100%;" /></div>`.

---

## 5. Template Bundle Specification (`nexiam.document-bundle.v1`)

### 5.1 Bundle Manifest Schema (`manifest.json`)
```json
{
  "$schema": "https://nexiam.test/schemas/document-bundle-v1.json",
  "schema_version": "nexiam.document-bundle.v1",
  "surface_key": "passing_report",
  "template": {
    "code": "PASSING_REPORT_STD",
    "name": "Standard Passing Report",
    "mode": "html",
    "source_kind": "builder",
    "paper_size": "a4",
    "orientation": "portrait",
    "margin_mm": 12,
    "logical_unit": "full"
  },
  "engine": {
    "compiler_version": "document-blueprint-1",
    "builder_schema_version": 1
  },
  "files": {
    "blueprint.json": {
      "role": "blueprint",
      "size_bytes": 14205,
      "sha256": "e3b0c44298fc1c149afbf4c8996fb92427ae41e4649b934ca495991b7852b855"
    }
  },
  "bindings": {
    "required": ["institution_name", "academic_cycle", "report_date"],
    "repeating_regions": ["passers"]
  },
  "provenance": {
    "system": "NEXIAM Greenfield Monolith",
    "exported_at": "2026-10-03T10:00:00Z"
  }
}
```

### 5.2 Seeder Directory Catalog vs ZIP Transport
* **Seeders (Git-Tracked Directory Catalog)**:
  `system/database/seed-assets/templates/{surface_key}/{template_code}/`:
  - `manifest.json` (human-readable, diffable in Git PRs)
  - `blueprint.json` (for HTML builder templates) OR `template.docx` / `template.odt`
  - Ingested directly by `DirectoryBundleReader` with zero ZIP overhead.
* **Portable Exchange (ZIP Transport)**:
  - `DocumentBundlePackage` wraps the manifest and member assets into a single `.zip` file for download/upload.

### 5.3 Security Boundaries on Untrusted Import
1. **Zip-Slip & Path Traversal**: Enforce canonical paths without leading `/`, `\`, or `..` dot segments.
2. **Nested ZIP Bombs**: DOCX files are nested ZIP containers. The unpacker limits outer archive to 50MB and inspects nested Word XML/media up to a strict 100MB expanded limit with maximum 200 internal members.
3. **XXE Elimination**: All XML parsing (manifest, Word XML, SVG) disables `LIBXML_DTDLOAD`, `LIBXML_DTDATTR`, and entity substitution (`LIBXML_NOENT` disabled). Any XML containing `<!DOCTYPE` or `<!ENTITY` is rejected fail-closed.
4. **Macro & Executable Rejection**: Templates containing `vbaProject.bin`, macros, ActiveX controls, or OLE packages are rejected immediately.
5. **Zero Auto-Activation Invariant**: Imported bundles **always create unactivated drafts with `is_active = false`**. Activation requires human review, validation against `DocumentSurfaceInterface`, and an explicit activation command.
