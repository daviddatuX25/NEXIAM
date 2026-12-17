# Start slice 01 — Background of the Study

**Status: executed and published.** Section1.1's nine current prose paragraphs are inserted in `NEXIAM-slice-01-background.docx`, starting from the frozen original with the already-working bounded native IPO repair, not the demonstration trial. PDF preview is37pages. The rules below retain the preparation record; completion evidence is in `BACKGROUND-SLICE-01-REPORT.json`. All other Word sections remain old template content. Further IPO polishing is stopped at the researcher's request; manual adjustment remains permitted.

## Decision

Stay on this workspace for controlled content assembly. Use PDF as the review deliverable, with temporary image captures only when needed for visual inspection. Preserve the intended footer font in DOCX, disclose local substitution, and leave final Word/font parity for the submission workstation. Do not change the footer to make a local preview look superficially consistent.

## 1. Font preflight: known limitation, not a content blocker

Observed evidence is recorded in [`font-preflight.json`](font-preflight.json):

- `word/footer1.xml` and `word/footer3.xml` explicitly request **Edwardian Script ITC**, 32 half-points (**16 pt**), for the degree-program text.
- That exact family is **not installed locally**, and the DOCX contains no `word/fonts/` embedded font parts.
- Generic Fontconfig matching returns Noto Sans. The actual existing LibreOffice PDF's page 11 footer uses **Noto Serif**, established from PDF text/font mapping. Fontconfig and renderer selection are not interchangeable evidence.
- Times New Roman and Arial resolve to their actual installed families. Calibri/Cambria requests resolve to Carlito/Caladea; this is a secondary preflight observation, not proof that those fonts are used in the active footer.
- The PDF subset-embeds its selected fallback font. That stabilizes the **fallback appearance**; it does not recover Edwardian or prove template fidelity.

**For this slice:** header/footer XML, theme/font tables, styles and existing embedding state remain unchanged. The preview is labeled **“Local LibreOffice preview — Edwardian footer font substituted; final Word typography pending.”** No proprietary font download, package installation, font-name replacement, footer screenshot substitution or converted-outline workaround is authorized.

**Final compatibility options:** use the same legally available intended font on both workstations and verify the actual render, or explicitly approve a replacement font and inspect its metrics in both editors. Font embedding may be considered only if the font license/embedding permissions and editor support permit it; it is not a universal compatibility guarantee. Windows/Word is not assumed to include Edwardian automatically.

## 2. Frozen inputs and version checks

| Input | Current identity |
|---|---|
| Starting DOCX | `manuscript/exports/docx-engineering/googled_drive_nexiam_template.original.docx` |
| DOCX SHA-256 | `92a02b56cc66573ff77fb7f703b707f229e00a11edf801cb6169e1933b44f3bc` |
| Content source | `manuscript/sections/01_chapter_1_introduction/01_1_background_of_the_study.md` |
| Content SHA-256 | `c32b7b3a67791651f5d7d4bb8191ca9c388264e7df495ab7f5774214b29b9b82` |
| Content shape | One chapter heading, one section heading and **nine prose paragraphs**. |
| Proposed output | `manuscript/exports/docx-engineering/NEXIAM-slice-01-background.docx` and matching PDF; require a fresh path. |

Start from the frozen original, **not trial 02**. Trial 02 includes a demonstration page and unrelated ordinary-table edits; those do not belong in this production slice. If either input hash changes, re-read/re-map it before editing. Do not overwrite the author's source or an earlier output.

Current file content is the migration input, not newly fact-checked research. Preserve its wording/citations/numbers for this formatting cut; substantive claim review and wording revisions are separate decisions. Inline Markdown math such as `$N = 890$` must become formatted Word text, not visible dollar delimiters; log any such representation-only transformation. Do not add unsupported prose to meet a page-fill target.

## 3. Exact template boundary and bookmark hazard

The following indices are **zero-based direct children of `w:body` in the frozen document**, not Word paragraph numbers or permanent IDs. Semantic heading text and input hash must also match.

| Target | Observed location | Disposition |
|---|---|---|
| “Background of the Study” Heading 3 | Body child **61** | Preserve paragraph, style, run properties and all bookmark nodes. |
| Existing background prose | Children **62–72 inclusive**: eleven nonempty `Textbody` paragraphs | Replace only these prose nodes with the nine source paragraphs, using the established body-format specimen. |
| Apparently blank separator | Child **73** | **Preserve.** It holds bookmark start ID **18**, `__RefHeading___Toc2288_1625025179`. |
| “Conceptual Framework of the Study” | Child **74** | Preserve entire paragraph; bookmark ID 18 ends here. Preserve everything after it. |

The prose-only range 62–72 has no drawings, fields, section properties, footnote/endnote references or comment starts. The larger naïve heading-to-heading range **does contain the crossing bookmark at 73**. Removing that blank paragraph would break the next heading's bookmark even though it looks disposable. Preserve it rather than broadly deleting the whole range between headings.

Preserve the chapter opening immediately before the background, including the bookmark spanning body children 59–61. Nine incoming paragraphs are not nine Heading 3 paragraphs: only the section title is Heading 3; prose uses verified body formatting (Times New Roman 12 pt, justified, double spacing and the existing first-line indent). Do not import the Markdown chapter/section headings as duplicates or change the TOC-visible title to include “1.1”.

## 4. Exclusions

No changes to title/approval/abstract/dedication pages, section breaks, margins, header/footer/font parts, TOC instructions/cache/direct indentation, numbering settings, captions, IPO group, RAD graphic, Gantt, tables, old use-case graphic, Chapters 2–3 or appendices. No public reader update or Google original edit/upload. No whole-document style normalization. Old content elsewhere remains visibly old until its own migration slice; this file is not a submission artifact.

A shorter background will move later material in the renderer. Preserve its **content/XML**, not its old physical page number. Cached TOC page values therefore remain provisional. Do not force an entire-table refresh just to hide stale cache values during the first slice.

## 5. Execution and acceptance

1. Verify input identities and semantic boundaries; inspect the protected bookmarks above. **Pass:** the exact cut remains applicable.
2. Create a fresh versioned DOCX and patch only the identified background prose. Preserve local paragraph formatting while removing obsolete text/run content from replaced paragraphs. **Pass:** nine source paragraphs in order, no repeated chapter/section headings, no trial page and no missing citations or quantities.
3. Compare package members. **Pass:** only `word/document.xml` changed; original sections, header/footer/font/style/media/relationships parts and the body outside the cut remain intact, including bookmark 18 and both its endpoints.
4. Render a PDF using an isolated LibreOffice profile. **Pass:** no new unreadable text, overflow, stranded heading, overlapping footer or accidental blank page attributable to the cut. Inspect the background start/end and next-section boundary; page numbers are determined from the new PDF, not assumed from the old one.
5. Apply the guideline's 25:75–75:25 review as an editorial trigger. **Pass:** a sparse boundary is either corrected without changing evidence/geometry or explicitly recorded for an author-approved prose/layout decision; no automatic filler.
6. Retain the final DOCX, reviewed PDF and compact verification/font-warning note. **Pass:** those files resolve; source hash unchanged; scratch files removed and absence verified.

The current utility `system/bin/manuscript-docx.py` offers `inspect`, `trial` and trial-specific `validate`. Its **trial** operation is not a production background-migration command, and its validator expects the trial's table/image edits. Do not invoke either as though it implements this cut. This handoff defines the narrow paragraph operation and its own acceptance comparison, not a hidden full-manuscript converter.

Useful existing preflight command, from repository root:

```bash
python3 system/bin/manuscript-docx.py inspect manuscript/exports/docx-engineering/googled_drive_nexiam_template.original.docx
```

## 6. Temporary preview/capture lifecycle

**Create → render → inspect → retain chosen deliverables → delete scratch → verify deletion.**

- Allocate a unique owned directory under `/tmp/nexiam-docx-<slice>-<unique>/`. Put temporary PDFs, page PNGs, extracted images/XML/text and the isolated LibreOffice profile **inside it**. Run extractors with that directory as their working/output directory; some PDF tools emit images beside their output or in the current directory.
- Prefer a PDF for handoff. Rendering a PDF alone does not provide visual proof: inspect the changed pages through a PDF viewer or temporary rasterized pages. Create captures only for the pages needing inspection. PDF font inspection remains necessary when typography is under review.
- Keep captures available until the inspection tool has read them. Only then remove them. Retain a selected image only if it materially documents an unresolved problem; record its purpose and owner rather than retaining every iteration.
- Copy the reviewed final PDF to the slice's persistent output path before deleting scratch. Retain the DOCX, source inventory and compact report. Do not retain disposable profiles or duplicate page dumps in the manuscript deliverable folder by default.
- Delete **only the exact owned scratch path**; never sweep `/tmp/nexiam-*`, the whole exports directory, source diagrams, original PDFs, user screenshots or signed evidence. On failed/interrupted runs, locate the owned directory, preserve any necessary diagnosis, then explicitly clean it before handoff.
- Verify that the directory is absent. Do not rely solely on an EXIT trap or a successful render exit code; cleanup verification is a separate completion condition.
- Earlier trial 02's persistent inspection evidence is retained as an intentional baseline; it is not automatically classified as disposable by this new rule. No unrelated existing capture is deleted without disposition.

**Exercised preflight:** a unique temporary directory was used to generate the existing trial's 38-page PDF, rasterize page 11 and inspect the footer. The shell EXIT-trap attempt did not remove scratch; the remaining directory was located, its PNG read, and the exact owned PDF/PNG/profile directory explicitly removed. The absence check passed. This establishes the verified manual lifecycle; automatic trap cleanup is **not** claimed. No production content was changed and no retained delivery file was removed.

## 7. Next execution boundary

This slice is now executed. The next content section is §1.2 Conceptual Framework; it has not been migrated. The existing native IPO result is retained without further polishing, and any remaining visual adjustment may be made manually by the researcher. Final Word/font/TOC review remains separate.
