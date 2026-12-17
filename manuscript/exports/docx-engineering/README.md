# NEXIAM manuscript DOCX engineering

**Current working copy — slice08, not final:** [editable Word DOCX](NEXIAM-slice-08-cumulative-author-corrections.docx), [package/content report](BULK-MANUSCRIPT-SLICE-08-REPORT.json), and the [existing direct reader](https://nexiam.dxtechph.online/manuscript-review/85733ec6bc596d730a1f49c07529efa40e5dc86980120222/index.html?document=chapter-1-2). No same-source PDF could be rendered; the previous slice07 PDF is not paired with this DOCX.

**Content coverage:** slice07's cumulative sections remain. Slice08 updates the §2.3 role matrix, placeholder slots, table rules, terminology, appendix headings, retained-image mappings and Appendix O Figure O.1. The Gantt Figure, IPO and template furniture remain unchanged.

**Still for the researcher/final editor:** supply the 15 real plate pairs and true C/D/E diagrams; revise the Gantt content; provide final captions/list-field refresh; complete Appendix J.4/academic-leader matrix and pending evidence/certificates; fill approval/abstract pages. Appendix O Table O.1 and IPO labels remain for manual review.

**Preservation/rendering:** The source is slice07. Slice08 preserves page geometry, sections, headers/footers, styles, the original IPO/Gantt, custom TOC cache and Roman/Arabic transition. LibreOffice 26.2.6.3 failed to load slice08, slice07, the frozen template and a minimal DOCX; its PDF export also failed. No PDF or page-count claim is made. Word/Google Docs pagination, page balance and footer typography remain unverified. The Google original and Drive were not changed.

Production rules: [DOCX engineering guide](MANUSCRIPT-DOCX-GUIDELINES.md) · [portable workflow](skill/SKILL.md) · [formula transfer register](FORMULA-TRANSFER-REGISTER.md) · [D2 conversion register](D2-CONVERSION-REGISTER.md).

## Historical slice notes (superseded by slice08 above)

The notes below describe earlier trial and slice snapshots; their file IDs, page counts and “current” labels are historical.

## IPO status

The one-page layout places the concise description, bold Figure1 caption, and editable three-column/two-arrow IPO on the same page. It preserves the IPO group's original aspect ratio and keeps Objectives with its opening paragraph on the following page. As requested, IPO internals were not polished or reconciled to current prose; adjust them manually if needed. LibreOffice page17 inspected; final Word typography/pagination remains pending.

**Historical formatting trial 02:** This was a template-preserving formatting experiment, not the finished manuscript. The frozen Google original was not edited or replaced. Old template prose, values and graphics in trial02 were layout specimens, not endorsed current claims.

## Changes made

Trial02 adds a Heading3 demonstration page and normalizes two ordinary tables. Trial03 repairs the native editable IPO: three boxes, two arrows, top caption and no footer overlap in the local PDF. Per the researcher's direction, the repaired diagram remains otherwise unreconciled and its internal labels are for manual review; subsequent content migration proceeds without another IPO iteration.
 

## Exercised verification

| Check | Observed result |
|---|---|
| Original input hash | `92a02b56cc66573ff77fb7f703b707f229e00a11edf801cb6169e1933b44f3bc` |
| ZIP/XML preservation | Only `word/document.xml` and its `.rels` changed; one PNG added. All other package parts are byte-identical. |
| Protected body structures | Both section properties, all cached TOC paragraphs, and the Gantt table compare equal by canonical XML. |
| Page furniture/styles | Every original header/footer, style part and original image remains byte-identical. |
| Original prose | All pre-existing text nodes retained in order; one new trial block appended. |
| Ordinary table borders | Both tables checked cell by cell; all unrequired edges are explicitly nil. |
| Source/output protection | Same-source and already-existing output paths refused; hashes unchanged. |
| Malformed PNG boundary | Reviewer-identified 24-byte invalid PNG was accepted before correction; after correction it is refused before an output file is created. Valid PNG generation still passes. |
| PDF rendering | LibreOffice 26.2.6.3: baseline 37 pages; trial 38 pages. |
| Original-page raster comparison | 36 of 37 original pages pixel-identical at 600-pixel page sampling; only PDF page 30 differs (ordinary table). |
| TOC | PDF page 7 pixel-identical; original field/cache/direct formatting preserved, not regenerated. |
| Numbering transition | Visually inspected PDF page 11 ending **xi** and page 12 restarting Chapter 1 at **1**. |
| Changed surface | Inspected ordinary tables at PDF pages 30/32 and the new diagram/caption at page 38; inspected all-page contact sheet. |

Machine-readable evidence: `template-inventory.json`, `trial-preservation-report.json`, `render-comparison.json`. Selected inspection images and the contact sheet are under `preview/`. No full OOXML XSD validation was performed; ZIP/XML checks and successful rendering are not a substitute for that claim.

Independent review of the initial local trial covered patch/package correctness and requirement/evidence coverage. The malformed-image acceptance issue was reproduced and corrected; wording clarifications distinguish preserved pre-existing content, actual visible numbering and guarded TOC refresh. The later reader publication is a separate approved extension, recorded below.

## What remains a final-production gate

- This preview was rendered by LibreOffice, **not Microsoft Word or Google Docs**. Final-editor field update, save/reopen, TOC indentation and pagination parity have not been exercised.
- Cached TOC/front-matter list defects inherited from the template are not repaired here. The trial page is not added to cached lists. Follow the guarded refresh procedure on a copy; do not replace the custom TOC with a default one.
- The template includes sparse/unfilled ceremonial pages and old research wording. Filling those requires current approved material, not invented content. The rule inventory gives the 25:75–75:25 editorial balancing procedure without changing margins or stuffing prose.
- Complete content migration needs an explicit section/object/caption-number mapping against the current manuscript. Training/demo videos made later remain distinct from evidence of historical instrument administration.

## Recreate

Use the commands in the production guide; **03** is the next unused output name. The tool is `system/bin/manuscript-docx.py` and uses Python 3, lxml and Pillow already present on this workstation. For a PDF preview, run LibreOffice with a fresh `-env:UserInstallation=file:///tmp/<unique-profile>` and a separate `--outdir`; never save a LibreOffice DOCX round-trip over the source.

No staff/applicant login, database seed/reset, migration or application rebuild is needed. The later review publication uses the existing Compose-served manuscript reader. The portable skill file is supplied in the repository, not globally installed.

Frozen input: [original downloaded template](googled_drive_nexiam_template.original.docx). Evidence: [exact template inventory](template-inventory.json), [package preservation report](trial-preservation-report.json), [render comparison](render-comparison.json).

## Completed content slices

**Slice01 — §1.1 Background:** nine current paragraphs replaced eleven template paragraphs. See [report](BACKGROUND-SLICE-01-REPORT.json).

**Slice02 — §1.2 Conceptual Framework:** four current paragraphs replaced three template paragraphs; source Markdown diagram code was omitted from DOCX while the existing live caption and native IPO group were retained. Bold emphasis in the Process phrase was transferred. The group retains old internal label text; no further automated IPO edit was made. See [package/report](CONCEPTUAL-FRAMEWORK-SLICE-02-REPORT.json).

Both are cumulative DOCX copies derived from the prior working slice. **DOCX sections 1.3 onward remain template text.** Source Google file and frozen local original are unmodified. The Section 1.2 PDF is 37 pages and was visually checked around pages 17–20. IPO page 19 has caption above, all columns/arrows and no footer overlap; its labels remain unreconciled with new prose for your manual review. Other pages use LibreOffice PDF rendering, not Word.
## Web review and Drive retention

- **Current reader:** [Chapter 1 · Conceptual Framework](https://nexiam.dxtechph.online/manuscript-review/85733ec6bc596d730a1f49c07529efa40e5dc86980120222/index.html?document=chapter-1-2).
- **Current generated artifact:** [slice08 Word DOCX](NEXIAM-slice-08-cumulative-author-corrections.docx). No PDF preview is published for this slice.

Per your latest instruction, no Google Drive upload was made for slice02 and no Drive metadata is included in the current reader. Earlier separately authorized trial02/slice01 folders remain historical, unchanged snapshots; they do not match this current working document. Keep them or ignore them—no further Drive cleanup or upload is in scope.

### Working-copy lifecycle

Start from the latest verified slice; map the next section's paragraph/figure/bookmark boundary; create a fresh DOCX/PDF; inspect package preservation and rendered pages; select it in the fixed publisher manifest; run `node system/bin/publish-manuscript.mjs`; then verify the reader preview/download bytes and retain the chosen snapshot. Temporary renderer profiles, captures and browser-download copies are deleted after inspection from exact owned paths; never sweep unrelated files or historical review copies.

This is not automatic Google Drive synchronization. Upload to Drive only if you request it again.

## Current scope

- The active reader publishes cumulative **slice08** as a Word download only; no previous-slice PDF is paired.
- Appendix C/D/E D2 exports remain source assets but are withheld from slice08 Word. The 15 plate pairs and C/D/E are explicit placeholders; see the [D2 conversion register](D2-CONVERSION-REGISTER.md).
- The [formula-transfer register](FORMULA-TRANSFER-REGISTER.md) and portable skill define equation preservation/Word OMML guidance; no automatic equation conversion or recalculation was implemented.
- Slice08 checks: package/XML preservation report, Python table-format test **1 passed**, reader suite **31 passed**, and publisher **40 documents**. The public DOCX hash matches local; browser view and a **206** range request were exercised. PDF print layout remains unverified because the local renderer could not load DOCX files.

## Cumulative author corrections — slice08 (2026-10-23)

Current DOCX: [`NEXIAM-slice-08-cumulative-author-corrections.docx`](NEXIAM-slice-08-cumulative-author-corrections.docx), [machine report](BULK-MANUSCRIPT-SLICE-08-REPORT.json). Size **6,438,893 bytes**; SHA-256 `38993e17d10789b4c1c2970da7237c1bd3d7093c7ea8acd07c482896b3709a7f`. The frozen slice07 source remains unchanged.

§2.3 now matches the current five-role source matrix: David and Jaypee share Lead Developer and Programmer; all three researchers are Quality Assurance Testers. The Gantt/project-schedule Figure and caption remain unchanged. All 15 desktop/mobile screenshot pairs and Appendix C/D/E diagrams are editable author placeholders. No new formal captions or list/TOC refresh were added.

All 17 ordinary research tables use 1.5 pt top/header/final-row rules only, with other edges suppressed and cell padding. The three Appendix C/D/E placeholders, 15 plate layouts, and Gantt remain borderless. The first appendix page has a centered `APPENDICES` title; letter headings are centered, and section subtitles use Heading 3. Respondent/participant/scope wording is aligned in current prose.

Twenty-two retained PNG drawings map to their canonical source assets; the original template `Group 26` EMF and IPO are untouched. Figures are centered; source-to-shape ratios are checked. Appendix O Figure O.1 is a 2756×4238 D2 export, centered at 7.5 in high in the DOCX and visibly larger in the published reader.

**PDF gate:** LibreOffice 26.2.6.3 could not load slice08, slice07, the frozen template, or a minimal `python-docx` file. A text-to-ODT probe succeeded, but PDF export failed with an I/O write error. No PDF preview was created. Word/Google Docs page balance, final pagination, footer typography, and print-scale table/figure layout remain unverified; do not treat the XML checks or reader view as visual proof of the DOCX.

No new Google Drive copy was uploaded. The selected Word artifact is published through the existing reader link; its notice hides unavailable PDF controls and reports the renderer limitation. See the slice08 handoff for the public URL, tests, and exact renderer attempts.
