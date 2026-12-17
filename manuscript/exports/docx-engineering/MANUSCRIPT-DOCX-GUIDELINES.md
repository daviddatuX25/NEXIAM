# NEXIAM manuscript DOCX engineering rules

## Scope and authority

Produce the manuscript by editing a **duplicate of the researcher's working template**, not by recreating its appearance. This rule inventory and the accompanying formatting trial establish the workflow; the trial is not a completed/submission-ready manuscript.

Authority for formatting: current researcher instructions → the supplied working template → specific legible Yuukee examples → tool defaults. Authority for research content remains the approved manuscript sources and original evidence, not old template prose. Formatting references do not authorize new research claims.

Source: Google document `1yJ5wG916_7IjR4ujYNqtGSK6RfNjhDMg`, downloaded as DOCX on 2026-10-23. The user's spelling `googled_drive_nexiam_tempalte` identifies this base; it was not found as a local filename. Frozen source: `googled_drive_nexiam_template.original.docx`. Source hash and exact package properties are in `template-inventory.json`.

Evidence classes used below: **Required** = researcher instruction; **Observed** = source/package or rendered reference; **Workflow** = engineering decision; **Pending** = not yet settled by a supplied specimen.

## 1. Preservation contract

| Item | Exact observed base | Production rule |
|---|---|---|
| Paper | A4; `w:pgSz` 11906 × 16838 twips | Preserve both sections exactly. Do not apply generic Letter/long-bond defaults. |
| Margins | Top/left 2160 twips (1.5 in); right/bottom 1440 (1 in) | Preserve. Page balancing must not change margins. |
| Header/footer distance | 720 twips (0.5 in) each; gutter 0 | Preserve all default/first-page variants, logos, rules, content and relationships. |
| Available body width | 8306 twips, approximately 5.768 in | Tables/diagrams must fit this content area, not the full sheet width. |
| Sections | Two sections, each with page-number start 1 | Preserve boundary, header/footer links, and restart. Do not replace section breaks with page breaks. |
| Roman front matter | `word/footer1.xml` contains `PAGE \* roman \* MERGEFORMAT` | Preserve this field. Roman display here is a field switch, not an explicit `pgNumType fmt=lowerRoman`. |
| Arabic body | PAGE fields in body-section headers; restart at 1 | Preserve current location and field behavior. No typed page counters. |
| Styles | Custom CAPSTONE styles, Heading 1–3, TOC 1–3 and direct paragraph overrides | Keep style definitions intact unless a specific correction is approved. |
| Media/drawings | Existing images, floating/grouped shapes, fallback markup | Preserve original objects and relationships. Do not flatten or rebuild them wholesale. |

These are observed field/section settings, not a guarantee of every editor's pagination. In the local LibreOffice preview, PDF page 11 visibly ends with **xi**, and PDF page 12 restarts Chapter 1 with **1** in the header. Word/Google Docs continuity still requires final-editor inspection.

Freeze a new source copy and inventory if the researcher supplies a revised template. Do not silently replace the frozen source used for an earlier experiment. Keep signed letters and evidence artifacts private unless publication is specifically requested.

## 2. Headings and prose

**Required:** Section subtitles use the existing **Heading 3** paragraph style. A subtitle is its own heading paragraph, followed by an ordinary body paragraph; the body is not Heading 3. This deliberately supersedes earlier browser-only decisions to remove all subheadings.

**Observed:** Heading 3 is based on `CASPTONESUBHEADING`, with outline level 2 and 240 twips (12 pt) spacing before. Its base provides bold and double spacing. The rendered trial shows a bold, left-aligned subtitle. Preserve its inherited typography rather than approximating it with a manually bold Normal paragraph.

**Observed:** `Textbody` provides Times New Roman 12 pt, justified, double spacing, 540 twips (0.375 in) first-line indent and 140 twips (7 pt) after. `Standard` is a different imported style (Arial in its definition); existing paragraphs can override it. Consequently, do not treat all template paragraphs as identically formatted or globally normalize them. Use the verified local body specimen when inserting new prose.

**Workflow:** Keep a new heading with the next paragraph; avoid a stranded heading at a page bottom. Apply pagination properties locally. Do not globally enable keep-with-next on body paragraphs, which can push entire sections onto later pages.

## 3. Ordinary tables: three horizontal rules only

**Required:** Apply to ordinary research/data tables, **not** project-plan Figures or borderless figure/placeholder layouts.

- Header row: 1.5 pt top rule and 1.5 pt bottom separator.
- Final data row: 1.5 pt bottom rule.
- All remaining cell edges: no visible border, including verticals, intermediate horizontals and diagonals.
- A single-row table uses only a 1.5 pt top and 1.5 pt bottom rule.

**Specimen evidence:** Table 3.1 in the archived `Manuscript Final.odt` has the same three-rule placement and all visible rules at 1.5 pt. The researcher confirms 1.5 pt for each visible rule in this slice.

**Implementation:** Use `w:sz=12` for all three visible rules. Set borders at both table and cell level; explicitly suppress every other edge. Preserve widths, column grid, alignment, merges, shading, text, and role labels. Set cell padding to 40 twips top/bottom and 80 twips left/right; set cell paragraph indents and before/after spacing to zero. Do not convert data to screenshots. Repeat genuine header rows where appropriate and inspect long-table page breaks.

## 4. Captions and object classification

| Object | Required placement | Numbering and treatment |
|---|---|---|
| Ordinary table | Above table | Caption paragraph plus `SEQ Table` field; feeds List of Tables. |
| Ordinary diagram / figure | Below object | Caption paragraph plus `SEQ Figure` field; feeds List of Figures. |
| IPO framework | **Above** grouped object, per current instruction | Still a Figure; preserve the group and its drawing anchors. |
| Project plan / Gantt | Retain existing specimen placement while editing | **Figure**, even though its implementation is an editable table; never run ordinary-table border normalization on it. |
| Plates | Use a separate Plate label/sequence | Exact caption typography and screenshot layout await the researcher's later specimens. Do not invent them from Figure examples. |
**Appendix openings:** Begin the first included appendix with a centered `APPENDICES` title. Center appendix letter/title headings in the template's existing bold 12 pt style; correct the template specimen's misspelling. Image placeholders are not captions and do not receive `SEQ Figure` fields.

**Observed caption conflict:** The base `Caption` style is italic 9 pt, theme color `44546A`, single spaced. Existing caption paragraphs/runs override this to **bold, upright 12 pt, automatic black, centered**. The trial copies the **effective Figure 3 caption formatting**, not the misleading base style alone. Table captions above the ordinary tables also visibly use bold upright text. This is the current template-derived choice, not a claim that every future plate/title must look the same.

**Observed reference conflict:** Yuukee's IPO example (PDF index 74, printed page 9) places its caption **below** the diagram. The researcher explicitly requested IPO caption **above**; follow that instruction and retain the discrepancy in the decision record. See `REFERENCE-STYLE-AUDIT.md` for reference page indices and confidence limits.

Use Word References → Insert Caption, or equivalent balanced OOXML field markup. Label text plus a manually typed number is not an automatic caption. Keep the sequence identifier consistent with the appropriate list; do not count a Gantt table as a Table because its container is `w:tbl`. Do not copy source bookmark IDs/names into newly created captions.
**Slice08 exception:** Do not add formal table/figure/plate captions or refresh cached lists; the researcher will supply final labels. Preserve the existing IPO and Gantt captions. Replace only the §2.3 role matrix from current source, retain the Gantt, and use explicit placeholders for unknown plate and Appendix C/D/E images.

**Renderer failure rule:** Never pair a new DOCX with a previous-slice PDF. If LibreOffice cannot load the slice and a known-good template, record the exact failure, publish DOCX-only only when the reader supports it, and keep pagination, page balance, page numbers, footer typography, and target-editor parity explicitly unverified.

The current template uses simple Figure 1/2/3 and Table 1/2 numbering. The Markdown manuscript has chapter/appendix-style numbers. **Pending production decision:** map these schemes explicitly before full content migration; never silently mix the two or hard-code every number. The trial's cached Figure 4 demonstrates the existing simple sequence only.

## 5. Diagrams, wrapping and grouped elements

**Workflow:** For newly inserted diagrams, default to **In Line with Text**, in a centered paragraph, with proportional dimensions. This participates in text flow and avoids overlapping prose. 'Centered' means centered between the text margins, not centered on the physical A4 page. Keep the diagram paragraph with its following caption. For a caption above (IPO), keep the caption with the object instead.

Preserve existing floating/grouped objects rather than converting them to inline automatically. For a deliberately floating new object, use an explicit anchor and Top and Bottom wrapping with clearance; inspect the actual target editor. Square/Tight wrapping around dense diagrams is not the default. Keep IPO constituent shapes together; do not allow text boxes, arrows and their caption to drift onto different pages.

Size against both usable width and remaining height. Inspect labels at actual print scale; increasing PNG pixel count alone does not make tiny diagram text readable. Prefer SVG when the target editor demonstrably preserves it; otherwise use a sufficiently resolved PNG. If the figure must be made illegibly small, split it into meaningful domain/subfigure views or seek an approved landscape section—do not change all manuscript pages to landscape. For D2/Mermaid, retain source files and a source-to-export mapping.
Before placement, verify each image's source name, embedded relationship, pixel dimensions, and source-to-shape aspect ratio. Center images between the text margins and preserve their aspect ratio. Crop whitespace only after checking that labels and arrows remain intact. Inspect every retained figure in the rendered PDF at print scale. When a graphic is unapproved or unavailable, use a clear author placeholder rather than a stale, mismatched, synthetic, or stretched image.

The trial uses the existing evidence-to-process D2 PNG, centered, aspect-locked and capped at 6 in height. This is a local sizing decision for that graphic, not a universal figure dimension. The existing RAD graphic, IPO group and project-plan object remain untouched. Old use-case/other graphics are formatting evidence only until reconciled against current manuscript content.

**IPO one-page rule (researcher-confirmed, 2026-10-23):** Place a short explanatory summary **before** Figure1 and keep the summary, bold centered caption and full editable three-column/two-arrow diagram on one page. The current summary is57 words: it names input categories, RAD/TAM process and output categories without repeating the diagram's item list. Keep the heading/summary/caption together; clear the IPO floating-group paragraph's old `keepNext` that had been intended for a below-caption layout. Resize the group to available width using its original child-coordinate aspect ratio, not a stretched height. Keep the next Objectives heading with its opening paragraph on the following page. If source text/diagram detail later changes, remap and render before changing group geometry; internal label reconciliation remains the researcher's manual choice. Current PDFpage17 proves the one-page fit under LibreOffice only.


## 6. TOC and generated lists: protect custom indentation

**Observed:** The main field is `TOC \o "1-3" \h \z \u`. Table/Figure lists use `TOC \h \z \c "Table"` and the corresponding `"Figure"`. Preserve these as fields, with their cached paragraphs and hyperlink/bookmark associations.

The template contains both style-level and direct entry-level formatting:

| Layer | Observed setting |
|---|---|
| TOC 1 / TOC 2 | Right dot-leader tab at 8296 twips, close to the 8306-twip content boundary. |
| TOC 2 | First-line indent 284 twips in the style. |
| TOC 3 style | Left indent 440 twips. |
| Several actual TOC 3 entries | Direct left indent 567 and first-line indent 284 twips; direct tab settings also exist. |

Preserving only `styles.xml` is insufficient. Preserve the cached TOC entry properties as well. Do not replace tab leaders with strings of periods/spaces, force all levels to one indent, or recreate the TOC from default settings.

### Safe manual refresh procedure

1. Save a versioned copy and a PDF/screenshot of the TOC before refreshing.
2. Finish text, heading and caption edits first. Update caption fields in their story ranges, including text boxes if present; inspect for duplicates and fallback artifacts.
3. If only pagination changed, try **Update page numbers only** on the existing TOC; this does not introduce new headings.
4. If headings changed, **Update entire table** is necessary to refresh its membership. Do this in a duplicate, compare the result against the reference, and restore the captured style/direct-indent rules where regeneration changes them. Do not promise Word will retain every manual entry override.
5. Refresh List of Tables, Figures, and later Plates, and inspect classification, caption titles and page references.
6. Re-render; verify the Roman/Arabic boundary and every list entry against the actual page, then save/reopen.

**Known source issue:** The rendered template TOC has missing front-matter page values and cached entries that can be stale; the trial preserves these rather than claiming to repair them. Its newly added engineering heading/Figure is intentionally absent from unchanged cached lists until fields are updated. Remove the trial page before preparing a submission document. Google Docs import/export and LibreOffice field recalculation are not evidence of Word-identical output.

## 7. Pagination and the 25–75 balance rule

**Required intent:** Avoid unnecessary near-empty pages/sections; favor useful expansion over cutting, unless the passage is already verbose.

**Working interpretation:** On a page shared by adjacent sections, aim for an approximate **25:75 to 75:25** balance of their occupied content. Flag a tiny carryover (less than roughly one quarter of the usable page) or a large unnecessary blank area. These are editorial review triggers, not a hard numeric acceptance law and not a requirement to fill title/approval/chapter-opening/evidence-only pages. Confirm the interpretation against a real troublesome page before automating thresholds.

Use this decision order:

1. Identify why the space exists: unnecessary manual break, keep chain, unsplittable row/object, oversized blank paragraph, genuinely short section, or required ceremonial page boundary.
2. Fix accidental layout causes locally, keeping mandated chapter/appendix starts and all page geometry.
3. Adjust figure size/position within readability bounds; move a short paragraph or intact object to its proper nearby position if the argument remains coherent.
4. Add a useful explanation, transition, definition or interpretation **only when supported by the existing evidence and scope**. No invented respondents, dates, observations, benchmarks, security guarantees or filler.
5. When the text repeats itself, condense it rather than inflate the neighboring section. Present meaning-changing revisions for author review; do not silently alter numerical results, citations or caveats for page fit.
6. Re-render after each meaningful adjustment, because pagination changes propagate to captions and lists.

Keep a heading with substantive following prose; avoid widows/orphans and captions stranded from their objects. Never force balance by shrinking all fonts, compressing line spacing, moving margins, adding blank lines, or falsifying evidence.

## 8. Content and evidence boundaries

The template is the **layout authority**, not the current research account. It contains older sample sizes, pre/post-test language, HMAC terminology, dates and graphics. Do not transplant those into a final manuscript without source reconciliation. Likewise, the prior Appendix N draft contains strong security claims that require code/evidence qualification; this formatting task does not certify them.

Keep applicant conduct evidence separate from future Guidance/Registrar training/demo videos. A later reenactment can document deployment/training, not retroactively prove an earlier evaluation. Say 'no recording retained' only for the actual missing record, not 'not conducted' unless that is true. An appendix may document architecture without claiming a formal security or model-accuracy evaluation.

For full production, maintain one object register: source section, object ID/type, source diagram or image, current caption/title/placement, target heading/appendix, content-version/evidence status and expected list. Keep scientific wording changes separate from formatting patches. This inventory will govern later conversion in either direction; Markdown alone does not preserve DOCX sections, TOC overrides or grouped drawings.
**Research terminology for the manuscript:** Use **respondents** for people who complete the TAM questionnaire and **participants** for people performing simulated tasks. Use **scope** for the study's inclusion/exclusion boundary. Do not cycle *evaluators*, *stakeholders*, and *respondents* when referring to the same survey group; retain *stakeholder* only for the broader institutional actor set. Prefer direct, concise sentences; remove repetition without changing data, attribution, limits, or claims.
## 9. Mathematical notation and equation transfer

The source inventory and row-by-row disposition are in [`FORMULA-TRANSFER-REGISTER.md`](FORMULA-TRANSFER-REGISTER.md). Consult it before transferring equations; it distinguishes source forms from confirmed output behavior. The register describes source text, not completed DOCX conversion or mathematically revalidated results.

### Preserve meaning, not markup

For every mathematical expression in the selected publisher-allowlisted source, map the exact source span to its target Word representation before editing. Preserve symbols, names, grouping, operators, values, units, sample labels and qualifiers. Treat this as representation-only work: do not recalculate, reconcile competing versions, infer a missing definition, or turn an unverified formula into a validated finding. Record literal TeX, malformed/unclear notation and conflicting variants as unresolved in the register; ask for source authority before altering meaning.

Use a native Word equation (Office Math Markup Language, OMML) when mathematical structure matters: stacked fractions, summations with indices, subscript/superscript structure, bars over variables, or nested/grouped denominators. Do not substitute a screenshot, visible TeX delimiters, or a flattened text approximation for these structures. Inline variables, sample labels and simple unambiguous symbols may remain formatted Word text: italicize variables, use true subscript/superscript where meaningful, and retain ordinary prose labels and units upright. Do not italicize unit symbols or explanatory labels merely because they occur beside a variable.

Preserve case and role distinctions: ordinary prose `n` (valid sample count) and `N` (population/evaluator count) are not interchangeable; a capital `N` in a formula remains capital `N`. Preserve Greek letters and operators exactly. Use Unicode only for a symbol whose semantics and rendering are unambiguous in the target editor; Unicode is not a substitute for structured equation layout.

Group signs and denominators explicitly. For example, `n = N / [1 + N(e)^2]` has the entire `1 + N(e)^2` as denominator; do not render as `N/1 + N(e)^2`. Preserve the source's parentheses/brackets and minus signs, and check that a leading negative sign applies to the intended complete term.

### Equation transfer verification

For each changed expression, retain a source-to-target mapping (source file/section and exact expression → Word paragraph/equation location). Verify structure in the DOCX package and inspect the equation in the actual rendered Word document and its PDF at readable print scale; check fraction bars, numerator/denominator grouping, summation limits, bars, subscripts, superscripts, signs and adjacent punctuation. Reopen the saved DOCX and verify it remains editable. A browser's text fallback must communicate the same symbols and grouping accessibly; browser font metrics/rendering are not evidence of Word or PDF font parity.

Word caption numbering remains a separate field concern: `SEQ Figure` / `SEQ Table` fields number captions; they are not equations and must not be represented as OMML. Do not confuse a caption sequence field with mathematical content.

The current bounded `manuscript-docx.py` utility is not an automatic OMML converter. Do not claim automated equation conversion or final Word parity unless that behavior has been implemented and directly verified.

## 10. Tools, commands and acceptance


Decision: selective OOXML package edits for this existing template; LibreOffice PDF rendering for local inspection; Word final field/layout review. No new dependency installation, computer-use service or global skill installation was required. See `TOOLING-RESEARCH.md` for primary-source citations and tool limitations.

From repository root:

```bash
python3 system/bin/manuscript-docx.py inspect manuscript/exports/docx-engineering/googled_drive_nexiam_template.original.docx
python3 system/bin/manuscript-docx.py trial manuscript/exports/docx-engineering/googled_drive_nexiam_template.original.docx manuscript/exports/docx-engineering/NEXIAM-formatting-trial-03.docx --diagram manuscript/V2_RESOURCES/figures/figure_3_1_evidence_to_process_mapping.png
python3 system/bin/manuscript-docx.py validate manuscript/exports/docx-engineering/googled_drive_nexiam_template.original.docx manuscript/exports/docx-engineering/NEXIAM-formatting-trial-02.docx
```

The creation example uses **03 as the next unused output**, not an existing artifact. The delivered experiment is **02**. Python 3, lxml and Pillow are already available in the inspected environment; no packages were added.

The helper is intentionally specific to this inspected template and refuses unknown table identities or existing output paths. It is **not** a complete manuscript converter, a TOC calculator, or an automatic content migration tool. Trial mode modifies two identified ordinary tables, leaves the Gantt Figure intact, and appends one labeled Heading 3/prose/diagram/caption demonstration. Use a new output filename for each experiment.

Acceptance for each production cut:

- Original input unchanged; ZIP/XML and all media relationships valid.
- Changed-part list matches approved edits; sections/header/footer/styles/TOC properties compared to baseline.
- Caption fields and sequence classification remain live; actual target-editor refresh checked before final submission.
- Rendered changed pages plus section boundaries, list pages and adjacent pages inspected for overflow, readability and empty-page problems.
- Claims identify the renderer used. A LibreOffice preview does not establish Word/Google Docs parity.
- Deliver DOCX, preview PDF, rule changes and exact verification/limitations together.

## 11. Font preflight and disposable inspection files

Before a production slice, distinguish the requested DOCX font from the installed family and the actual PDF font. Fontconfig matching alone is not proof of the renderer's selection. Current evidence: [`font-preflight.json`](font-preflight.json). Edwardian Script ITC 16 pt is requested in the active footer parts but unavailable locally; the inspected preview footer is Noto Serif. Preserve the intended DOCX definition and label the PDF substitution; subset embedding of a fallback does not restore the intended font. The researcher permits proceeding with this warning and deferring final Word typography. Do not silently change the footer or acquire proprietary fonts.

Use the verified **create → render → inspect → retain → delete → verify absence** lifecycle in [`START-SLICE-01.md` §6](START-SLICE-01.md#6-temporary-previewcapture-lifecycle) for all subsequent slices. Keep temporary PDFs/page images/extractions and isolated renderer profiles in one uniquely owned scratch directory. Read captures before deleting them; retain only the chosen DOCX/PDF and compact evidence by default. Explicitly verify cleanup on success and after interrupted runs; an EXIT trap alone is not a verified cleanup mechanism in this environment. Never sweep unrelated captures or source/evidence directories.


## 12. Selected review copies on Drive and the manuscript reader

The researcher authorizes temporary Drive manuscript review copies under **`temp-manuscript-generation-`** plus PDF preview and DOCX/PDF downloads through the existing `/manuscript` entrypoint. Follow the explicit upload/republication and retention procedure in [`README.md` §Drive and web review copies](README.md#drive-and-web-review-copies). Only the deliberately selected generated pair is published; not the frozen original, the whole export directory, local font inventory or credentials.

Keep the current review version available until its replacement is uploaded and verified. Distinguish a reviewed snapshot from continuous/live editing: neither a source-file save nor a public reader refresh uploads edits to Drive automatically. Updating a chosen version requires a fresh generation, remote integrity checks, matching selected manifest/link metadata and republication. Maintain trial/font warnings until the actual final-editor checks pass. Never broaden Drive sharing or delete unrelated material as a cleanup side effect.

