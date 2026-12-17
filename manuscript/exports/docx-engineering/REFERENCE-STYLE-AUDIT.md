# Reference style audit

**Purpose:** Record what the supplied reference PDFs actually demonstrate for subtitle, table, caption, TOC, IPO, and project-plan treatment. This is an evidence inventory, not a style prescription. The manuscript's later reference images have not yet been supplied; unresolved decisions below must remain open rather than be inferred.

## Sources and inspection limits

| Source | PDF facts | Inspection |
|---|---|---|
| `manuscript/inspiration/yuuke_researche_pages.pdf` | 92 pages; A4 (595 × 842 pt); 57,978,045 bytes; CamScanner-produced scan | `pdfinfo` confirmed metadata. `pdftotext -layout` produced no text (0 lines). Rendered all 92 pages as low-resolution thumbnails and visually surveyed the complete contact sheet; rendered and inspected selected examples at higher resolution, including PDF indices 1–5, 7, 14, 17, 20, 33, 52–56, 74, and 88–92. |
| `manuscript/V2_RESOURCES/Capstone set Guidelines.pdf` | 5 pages; Letter (612 × 792 pt); Google Docs Renderer; tagged PDF | `pdfinfo`, `pdftotext -layout`, and visual review of rendered pages 1–2. Text extraction is readable across the PDF; visual examples cited below are limited to reviewed pages. |

The Yuukee PDF is a 92-page scan; page images appear to be assembled out of manuscript order, so citations below use PDF index and, when legible, printed page number independently. Full-page thumbnails supported a survey for likely examples but are not sufficient to resolve fine typography, subtle border weights, italics, or unclear text. Selected images were rendered at higher resolution for the examples cited. Do not interpret features that cannot be resolved visually as absent from the full manuscript.

## Yuukee manuscript: observed examples

| PDF page index | Printed page | Example and evidence | What can safely be concluded |
|---:|---:|---|---|
| 1 | 17 | Running institutional header/logo, Arabic page number upper right, horizontal rule beneath; degree/program footer and bottom rule. Indented prose paragraphs. | These repeated body-page elements are visible; exact dimensions and target-template requirements are not established. |
| 2 | 16 | CRISP-DM prose uses visibly bold phase names (“Business Understanding,” “Data Understanding,” “Data Preparation,” “Modeling,” “Evaluation,” “Deployment”). | Bold is used for inline named phases in this example. Italics cannot be reliably evaluated from the scan generally. |
| 3 | 15 | Colored CRISP-DM diagram; caption below it: “Figure 2. CRISP-DM (Cross-Industry Standard Process for Data Mining)”; caption appears bold. | Figure numbering with a period and bold-looking caption below is directly observed. This convention is not universalized from one specimen. |
| 7 | 14 | “Software Model” appears as a left-aligned, bold subsection heading within the prose. | A direct subsection/subtitle example: bold, left-aligned, title case, visually larger/heavier than body text. Exact Heading 3 style, size, spacing, and whether it is the appropriate manuscript level remain unverified. |
| 14 | 74 | Appendix H questionnaire with five response columns and numbered prompts. Horizontal rules divide rows; no clear outer box/vertical gridlines are apparent. | This is a questionnaire/form layout, not evidence for ordinary manuscript tables. Fine border weights are uncertain. |
| 17 | 71 | Appendix E “Data Flow Diagram Level 1”; a full-page data-flow diagram with heading above it. | Diagram title is above the graphic in this appendix example; it is not a standard caption specimen. |
| 20 | 68 | Appendix B “ICAT Process Flow Chart”; title above a large flow chart. | Appendix heading/title treatment only; not sufficient to infer figure caption conventions. |
| 33 | 54 | Figure 20 bar chart; preceding prose introduces it; caption “Figure 20. SUS Distribution Responses” is below the chart, bold-looking. | A second example supports bold-looking figure captions below figures. Numbering continues into double digits. |
| 52 | 35 | Figure 15 and Figure 16 code/image blocks each have bold-looking numbered captions immediately below the block. | Caption-below placement also occurs for code-like figures. |
| 53 | 34 | Figure 14 code image with caption beneath: “Figure 14. Automated insight generation function.” | Another caption-below example; surrounding prose references figures by number. |
| 56 | 31 | Two code blocks/illustrations, Figure 7 and Figure 8, each captioned immediately below in bold-looking text. | Captions can occur mid-page between prose and subsequent examples. |
| 74 | 9 (legible) | Conceptual framework diagram explicitly has INPUT, PROCESS, OUTPUT columns, with arrows between them. “Figure 1. Conceptual Framework” is centered and bold-looking **below** the diagram. | This is an actual IPO-like/Input-Process-Output example, and its caption is visibly below, not above. This conflicts with the user's explicit instruction to place IPO caption above; preserve the user requirement for the deliverable and flag the reference discrepancy rather than silently imitate this page. |
| 88–92 | not applicable / not reliably legible | Final images include documentation/deployment-letter material; contact-sheet thumbnails are too small for reliable style details. | No additional requested style rule established. |

### Findings and gaps from the full-page survey

- **Subtitle / heading:** PDF index 7 (printed p. 14) provides a visible bold, left-aligned “Software Model” subsection heading. It is evidence of one subsection style, not proof of the required Word Heading 3 semantics or exact typography. Centered all-caps appendix labels/titles occur separately and should not be confused with body subtitles.
- **Tables:** The full-page survey revealed questionnaire matrices and tabular-looking forms (including PDF index 14), but no clearly identifiable ordinary manuscript data table suitable for determining the user's precise border convention. The questionnaire's row rules are not a substitute for an ordinary table specimen. No reliable evidence was found for header-only top/bottom rules plus final-row bottom rule.
- **TOC:** No legible, identifiable table-of-contents page or contents-page example was found in the complete thumbnail survey. Exact TOC indentation, leaders, page-number alignment, and roman/Arabic pagination behavior remain unverified. The scan's page ordering and scan quality limit certainty.
- **IPO:** The conceptual framework at PDF index 74 (printed p. 9) is demonstrably labeled Input/Process/Output and illustrates an IPO layout. Its caption is beneath the image. This is a real visual discrepancy with the user-prescribed above-image IPO caption; user direction takes precedence for the experiment/manuscript work, while the discrepancy is explicitly retained as evidence.
- **Project plan:** No identifiable Gantt chart or project timeline was found in the full-page contact-sheet survey. Do not treat unrelated process diagrams, graphs, or flowcharts as project-plan examples. The guideline PDF names Gantt/timeline as presentation content only. User instruction that the project plan is Figure remains authoritative; its visual treatment is unverified.
- **Captions:** Multiple inspected figures (PDF indices 3, 33, 52–53, 56, and 74) show the caption directly below the visual and bold-looking, formatted as “Figure N. …”. The IPO sample at index 74 follows that same below-image pattern, despite the user's exception. No convincing table-caption specimen was located. Italic usage and exact caption font/spacing are not safely measurable.
- **Roman front matter / margins:** Contact sheet indicates front-matter-like pages and the scan contains body pages with Arabic pagination, but thumbnail/page-order limitations prevent confirming front-matter roman numbering sequence, margins, or precise header/footer geometry from this source.


## Capstone set Guidelines PDF: what it does and does not specify

`pdftotext -layout` yields five pages of presentation and manuscript guidance. Page 2 lists required PowerPoint content, including “Project Plan (Gantt Chart or Timeline)” (item 8). Page 4 lists a “Use Case Diagram” and the required manuscript components (title page, Chapter 1, Chapter 2, use case diagram, references). Page 5 requests formal academic language and proofing.

The guidelines give content/sequence expectations, not manuscript formatting instructions. They do not specify subtitle styles, table borders, caption location or typography, TOC indentation, IPO formatting, or whether a manuscript project plan should be a Figure. “Gantt Chart or Timeline” is presentation content and does not decide the manuscript's object type. Do not derive those styles from this guidance document.

## Decisions still unresolved pending the promised reference images

1. Exact Heading 3/subtitle typography, alignment, capitalization, spacing, and pagination behavior. The “Software Model” specimen (PDF index 7, printed p. 14) only supports a broad observation of a bold, left-aligned subsection.
2. Ordinary-table border convention: no clear ordinary data table specimen; questionnaire/form rules are not a reliable proxy for the requested border pattern.
3. Caption typography details (font, bold/italic, size, spacing), table captions, and any exceptions. Several figure captions appear bold and below visuals; italic use is not resolved.
4. TOC leader, indentation levels, type styles, and page-number alignment. No legible contents page was found in the full thumbnail survey.
5. IPO caption placement: source example at PDF index 74 (printed p. 9) uses a caption below the IPO diagram, contrary to the user rule requiring it above. For the experiment, keep the user-prescribed above placement unless later reference images or a higher authority explicitly resolve this.
6. Project-plan figure's visual form and caption details. No Gantt/timeline was found in the scan; the guideline mentions presentation content only. User instruction that project plan is Figure remains authoritative.
7. Roman front-matter pagination, exact margins, and precise header/footer geometry. The scan includes body pages with Arabic numbering but does not provide sufficiently clear, ordered evidence for these details.

**Audit conclusion:** The directly verified examples include one bold left-aligned subsection heading, repeated body-page header/footer elements, inline bold phase labels, and several bold-looking numbered figure captions below visuals. A real IPO diagram is captioned below, conflicting with the user's explicit above-caption instruction; preserve and flag the conflict. No reliable standard table, TOC, or project-plan style could be established. Keep the user constraints (Heading 3 subtitles; ordinary-table borders only at header top/bottom and final-row bottom; real captions; project plan as Figure; IPO caption above) as requirements, while leaving other styling open pending later reference images.
