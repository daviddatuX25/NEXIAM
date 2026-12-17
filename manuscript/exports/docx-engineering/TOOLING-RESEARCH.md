# DOCX editing workflow research

## Recommendation

For **editing an existing, supplied manuscript template**, preserve the original package and make the smallest possible change. Prefer a selective OOXML/ZIP patch (or targeted edits using a library only where its support is documented and adequate) over reconstructing the document from paragraphs. Do not regenerate the document or round-trip it through another office suite as the default. A DOCX is a package of related XML parts; section properties, styles, headers/footers, numbering, fields, and drawing assets are distributed across these parts and relationships. Any transform that rebuilds the document body risks losing or perturbing things outside its narrow target.

This recommendation follows the task's preservation requirement and the documented scope of the tooling. Anthropic's DOCX skill explicitly recommends unzip/edit `word/document.xml`/rezip for existing files and says docx-js cannot open existing files; it also warns not to pretty-print XML. `python-docx` can open and save existing DOCX while retaining unhandled features, but its docs acknowledge that some content cannot yet be manipulated. For a strict preservation target, retaining original package parts and replacing only the necessary XML nodes minimizes the affected surface.

## Practical workflow

1. **Keep an immutable source and a working copy.** Record a hash of the supplied DOCX and never overwrite it. Work in a distinct output file; retain the source as the comparison authority.
2. **Inventory before editing.** Treat the package as a ZIP. List entries, content types, relationships, and identify relevant parts before writing. For an existing document, inspect `word/document.xml`, `word/styles.xml`, `word/numbering.xml`, `word/settings.xml`, `word/_rels/document.xml.rels`, section properties (`w:sectPr` in body/paragraph properties), and each referenced `word/header*.xml` / `word/footer*.xml`. Also inspect drawing/relationship parts only if the target content uses them. The final section properties and per-section header/footer references matter; do not infer page layout solely from the first section.
3. **Map actual structure, not visible text alone.** Paragraph text can be split across runs and wrapped by bookmarks, proofing marks, revisions, hyperlinks, or fields. Locate the intended structural unit (paragraph/table/drawing/field) in XML; avoid broad string replacement. Keep XML namespace prefixes/relationships valid and preserve unrelated nodes and attributes.
4. **Patch the narrowest part(s).** For plain text/style edits, edit the specific paragraph/table node in `word/document.xml` and preserve its `w:pPr`, run formatting, section breaks, fields, bookmarks, and drawing references unless explicitly intended to change. If changing style definitions, edit the existing style in `styles.xml`; do not create a parallel style or re-create page geometry in a generator. If introducing/removing relationships or media, update the owning `.rels` and `[Content_Types].xml` correctly. Leave all untouched ZIP members byte-for-byte intact where possible.
5. **Repack without changing unrelated content.** Preserve original part names and relationships. Avoid following or retaining symlink entries from untrusted packages (Anthropic skill directs removal of extracted symlinks). Do not pretty-print/reformat the XML: byte-level noise impedes review and can expose unsupported constructs to accidental alteration.
6. **Validate at two levels.** (a) Package/XML validation: unzip integrity; compare package members/hashes to confirm only intended part(s) changed; parse XML and validate applicable OOXML schema/package relationships; inspect changed nodes and field boundaries. Anthropic provides a DOCX validator/XSD workflow, with optional auto-repair—use repair only on a copy and inspect changes. (b) Rendering validation: render the output with the intended office target and visually inspect every page, especially section transitions, page numbering, table breaks, captions, TOC, headers/footers, and figures. Visual validation is essential: valid XML does not guarantee equivalent layout. Use Word as the final authority when fidelity to a Word-origin template is required. LibreOffice rendering is useful as a secondary compatibility check, not a proof of Word-equivalent rendering.
7. **Refresh fields in the intended application and save a final copy.** Fields can carry stale cached results. Update captions/SEQ and TOC in Word, inspect visible numbering and page entries, then save the output. Reopen the saved artifact and inspect again.

## Tool boundaries and risks

### `python-docx`

Official `python-docx` documentation describes it as a library for creating/updating DOCX and explains that a starting document can preserve custom styles, headers, and footers. It also says existing content not yet manipulable is left alone on load/save. This is a useful convenience for bounded operations supported by the API, but it is not a full Word editor or pagination engine. The documented public API supports sections and inline pictures, but does not expose all Word features. In particular, field codes such as TOC/SEQ are not a high-level create/update/evaluate API; complex fields require low-level OOXML. Floating pictures and arbitrary drawing positioning are not supported by the normal shape API. Its paragraph/run model also does not give a complete abstraction for every construct in WordprocessingML. Therefore:

- Do not use `python-docx` to reconstruct the document or normalize its full body when existing structures must be preserved.
- It may be used for a precisely scoped supported change, but diff all package parts afterward; a successful save is not evidence that every feature is preserved.
- Direct XML patching of only the target node is safer for fields, drawing anchors, unusual tables, and section-sensitive edits, provided XML and package relationships are handled carefully.

Sources: [python-docx: Working with Documents](https://python-docx.readthedocs.io/en/latest/user/documents.html), [Sections](https://python-docx.readthedocs.io/en/latest/user/sections.html), [Shapes](https://python-docx.readthedocs.io/en/latest/user/shapes.html), [Anthropic DOCX skill](https://github.com/anthropics/skills/blob/main/skills/docx/SKILL.md).

### Fields, captions, and TOC

Word captions are not just typed label-and-number text. Microsoft documents that Word inserts the sequential number as a field (typically `SEQ`), that it can be updated after captions move/delete, and that captions can feed a generated table of figures. Preserve the field itself and its cached result; do not flatten a field to literal visible text if future updates are expected. WordprocessingML complex fields use `w:fldChar` begin/separate/end delimiters and `w:instrText` for the instruction; the result is stored between separator and end. Field instructions and cached results can span several runs, so detect a balanced field rather than assuming one run contains the whole instruction. A TOC is likewise a field with a cached display result; plain hand-authored TOC lines cannot be refreshed by Word.

Fields are not guaranteed to refresh merely because a file was modified or reopened. Microsoft's supported user workflow is References → Update Table, choosing page numbers only or entire table. For captions, select all and update fields (F9); after moves/deletions, refresh numbering. Final publishing should explicitly update the entire TOC (because heading text may have changed), update caption fields, and verify results in Word. A document can contain valid instructions but display stale cached values until updated.

Sources: [Microsoft: Add, format, or delete captions](https://support.microsoft.com/en-us/word/add-format-or-delete-captions-in-word), [Microsoft: Update a table of contents](https://support.microsoft.com/en-us/word/update-a-table-of-contents), [Microsoft Open XML SDK: FieldChar](https://learn.microsoft.com/en-us/dotnet/api/documentformat.openxml.wordprocessing.fieldchar?view=openxml-3.0.1), [FieldCode (`w:instrText`)](https://learn.microsoft.com/en-us/dotnet/api/documentformat.openxml.wordprocessing.fieldcode?view=openxml-3.0.1).

### LibreOffice round-trip and rendering

LibreOffice officially supports opening and saving DOCX, but its own compatibility documentation cautions that complex Office formatting may be handled differently or unsupported and lists Word-specific conversion challenges including AutoShapes, revision marks, OLE, controls/forms, indexes, tables/frames/multicolumn layout, hyperlinks/bookmarks, and WordArt. Thus a DOCX saved by LibreOffice can be a valid DOCX yet differ in layout or package structure from the Word-authored original. Opening/rendering read-only is lower risk than editing and saving, but even a PDF render is LibreOffice's layout result, not Word's. Do not use a LibreOffice DOCX round-trip as a preservation strategy for this template; if it is unavoidable, retain the untouched original, compare package parts, and check in Word afterward.

Sources: [LibreOffice: About Converting Microsoft Office Documents](https://help.libreoffice.org/latest/en-US/text/shared/guide/ms_import_export_limitations.html), [Using Microsoft Office and LibreOffice](https://help.libreoffice.org/latest/en-US/text/shared/guide/ms_user.html), [Saving Documents in Other Formats](https://help.libreoffice.org/latest/en-US/text/shared/guide/export_ms.html).

## Acceptance checklist for this manuscript

- Original page geometry, section boundaries, margins, and all header/footer variants/inheritance remain intact.
- Front-matter Roman numbering and body Arabic numbering remain section/field-driven as in source; do not replace with typed page numerals.
- Existing style definitions and custom TOC indents remain; heading hierarchy uses the intended existing styles (Heading 3 for subtitles per manuscript rules), and the TOC's field/instruction is preserved.
- Captions remain real fields, not manually typed counters. Caption placement follows manuscript-specific rules (table above, figure below, IPO above); the project-plan table-like visual remains classified as a Figure per the manuscript specification.
- Ordinary table borders retain only top/bottom on header and bottom on final row as specified; do not normalize borders globally.
- Drawings, images, anchors, captions, and rels still resolve; do not convert anchored objects to inline by round-tripping.
- Field results/TOC are explicitly refreshed in Word; rendered output is visually checked against the supplied template and Yuukee reference where specified. Where reference evidence is unavailable, report the uncertainty instead of guessing.
- Package diff shows only intentionally edited members; no claim of Word-equivalent rendering based solely on XML validation or LibreOffice output.

## Sources

1. Anthropic, `skills/docx/SKILL.md` (editing workflow, XML handling, validation/render guidance): https://github.com/anthropics/skills/blob/main/skills/docx/SKILL.md
2. python-docx, “Working with Documents” (existing-document behavior and limits): https://python-docx.readthedocs.io/en/latest/user/documents.html
3. python-docx, “Working with Sections”: https://python-docx.readthedocs.io/en/latest/user/sections.html
4. python-docx, “Understanding pictures and other shapes”: https://python-docx.readthedocs.io/en/latest/user/shapes.html
5. ECMA-376, Office Open XML File Formats (normative format/packaging standard): https://ecma-international.org/publications-and-standards/standards/ecma-376/
6. Microsoft Support, caption fields and updating caption numbering: https://support.microsoft.com/en-us/word/add-format-or-delete-captions-in-word
7. Microsoft Support, TOC refresh behavior: https://support.microsoft.com/en-us/word/update-a-table-of-contents
8. Microsoft Open XML SDK, field delimiters and instruction representation: https://learn.microsoft.com/en-us/dotnet/api/documentformat.openxml.wordprocessing.fieldchar?view=openxml-3.0.1 and https://learn.microsoft.com/en-us/dotnet/api/documentformat.openxml.wordprocessing.fieldcode?view=openxml-3.0.1
9. LibreOffice Help, Microsoft Office conversion limitations: https://help.libreoffice.org/latest/en-US/text/shared/guide/ms_import_export_limitations.html
10. LibreOffice Help, opening/saving Office formats: https://help.libreoffice.org/latest/en-US/text/shared/guide/ms_user.html and https://help.libreoffice.org/latest/en-US/text/shared/guide/export_ms.html
