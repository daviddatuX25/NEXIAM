# Manuscript Reference Index and Review Workflow

## Purpose

Review the manuscript section by section. Each section and paragraph must serve its research purpose. Do not add system details, roles, methods, or claims merely because they are available. Preserve useful approved additions; do not roll the manuscript back wholesale.

## Reference set

| Reference | Use | Limit |
|---|---|---|
| [Defended manuscript: NEXIAM Capstone Manuscript.docx](https://docs.google.com/document/d/1JfYM1sM7sv3dwAsq7z_fto-aHOpUef43/edit#heading=h.a8ee0bfvnud6) | Researcher-identified defended baseline; full text export is accessible for section-by-section comparison. | Revisions are partly applied: objectives list three items and the framework describes a single post-test, while some method sections still mention SO4 and paired testing. Reconcile each section with the defense notes and latest researcher decisions. |
| `archive/Final Sweep Revision Capstone/Manuscript Final.odt` | Local historical manuscript candidate, named in the older defense bank. | Not an identical snapshot: the local reference has a June cover date and four objectives; the retrieved Google Doc has July and three. Use the Google Doc as the researcher-identified primary baseline. |
| [Local original Markdown reference](archive/Final%20Sweep%20Revision%20Capstone/Manuscript%20Final.reference.md) | Source-preserving conversion of the local ODT, with paragraph anchors, tables, and visual placeholders. | Not yet a verified conversion of the Google Doc; not the current manuscript or a reconstruction of Word layout. |
| `/home/user/Documents/BSIT Capstone Template.docx` | Available ISPSC template for title fields and section order. | Filler text is not a required paragraph length or study method; confirm final institutional format. |
| `inspiration/yuuke_researche_pages.pdf` and `inspiration/yuuke_researche_pages.txt` | Compare rhetorical purpose, section flow, and figure/plate presentation. | Do not import Yukee's CRISP-DM, SUS, results, or claims into NEXIAM. The text extraction requires `:raw` when read through the tools. |
| `NEXIAM_Panel_Decision_Log.md` | Consolidated defense/revision-note context for changes to review against the defended manuscript. | Notes may describe changes absent from the defended version. Check each against current researcher decisions; old counts and removed methods are not automatically restored. |
| `MANUSCRIPT_IMPROVEMENT_LEDGER.md` | Current approved decisions, outstanding evidence, and review progress. | Working record, not manuscript findings. |
| [Researcher-designated latest diagram and attachment folder](https://drive.google.com/drive/folders/16aEcQ4KDoC5rF22JJ8HZAtIjNa2xx6W8) | Latest researcher-provided DFD Level 0/1, use-case and ERD references; also contains IPO images and deployment/English critique letters. All nine current files have verified local copies in `V2_RESOURCES/latest_diagrams/`; file IDs, source links and SHA-256 hashes are recorded in `drive-reference-manifest.json` there. | Recheck this folder when future attachments are requested; this is a downloaded snapshot, not automatic background synchronization. Both compact and A4 core-admissions ERDs are retained. Reference availability does not establish deployment completion, diagram-to-code fidelity, or approval to replace current manuscript figures. |
| `exports/research-instruments/NEXIAM_TAM_Review_and_All_Roles.docx` and `.pdf`, plus four separate role forms | The English Critique Letter is the first physical page, replacing the custom signing cover. Its date and the separate Deployment Letter date are researcher-approved **October 6, 2026**; only the date digit changed, with the October 1 originals retained under `V2_RESOURCES/latest_diagrams/original_letters_2026-10-01/`. Print PDF preserves the revised letter page; DOCX uses its full-page facsimile followed by editable forms. Instrument margins: left/right/bottom 1 inch, top 1.5 inches for the header, no binding gutter; furniture and tables fit the text area. Form text remains Times New Roman 12 pt with full response labels and embedded cursive footer. All 38 items verified. | Combined packet: 19 physical pages, roles start on physical pages 2, 6, 11 and 16. Questionnaire numbering restarts at 1 after the letter; role starts are printed 1, 5, 10 and 15. Registrar/academic-leader forms have four pages; Guidance/student forms five pages. The letters retain their supplied shorter researcher names; questionnaires use confirmed full names. Date edits and blank approval spaces do not establish endorsement. Revised files replace earlier Drive copies. |

Latest explicit researcher decisions control changes. Compare the researcher-identified defended manuscript with the applicable defense notes, then use Yukee as a supplemental presentation example. Keep useful approved current revisions. Current system evidence supports only relevant, observed feature claims.

## Review loop

1. Read the matching section in the researcher-identified defended manuscript.
2. Read the applicable defense notes. Identify requested changes and whether they appear in the defended version; do not assume they were applied.
3. State the section's purpose and each paragraph's job; compare Yukee's presentation without importing its scope or methods.
4. Read the current NEXIAM section. Classify each paragraph as keep, shorten, move, or confirm.
5. Preserve valid approved updates and citations. Place details in the section that owns them.
6. Show only the proposed changes for the current section and obtain researcher approval. Do not apply the whole audit automatically.
7. Edit the canonical Markdown section and record the decision. After publication, check the same content in the browser reader.
8. Continue to the next section only after the current review is settled.

## Narrative format

Use the main section names and order in the approved template and references. Narrative is written in compact paragraphs; a short bold paragraph label may be used where it helps. Do not create nested decimal headings such as `3.3.3` or turn narrative into numbered substeps. Preserve required objective/questionnaire formats, tables, figure/plate captions, and their numbering.

Team instructions such as “confirm the student list” belong in the ledger or clearly separated working metadata, not the submitted prose. Keep unresolved facts visible there; do not replace them with invented completed procedures or numbers. Explain a rationale once in its owning section and cross-reference it where needed.

Long supporting material belongs in appendices, not in the main narrative: full questionnaires in Appendix J; full task procedures and item/coverage maps in Appendix N; use-case, DFD Level 0/1, and ERD material in Appendices C to F. Main chapters retain the method explanation, core requirements/features, key results, and their interpretation.

Use Yukee's presentation pattern, not its limitations or unverified claims. Its full SUS instrument is in Appendix H (reference text lines 469 onward), while Chapter 2 explains the instrument. Existing researcher-provided technical/activity diagrams are selected and placed, not regenerated without a request.


## Approved role correction

Technical Writer and Documenter remains one role shared by all three researchers: David Datu N. Sarmiento, Jaypee G. Pagaduan, and Christine M. Lopez. The five-role structure remains. Following the researcher’s 2026-10-20 correction, Lead Developer and Programmer is assigned to David and Jaypee; Quality Assurance Tester includes all three. The current section 2.3 source is authoritative. Do not add separate ML/CV, database, or UI/UX roles; further assignment changes require a researcher decision.

## Researcher identities and instrument numbering

Researcher-confirmed names: **David Datu N. Sarmiento**, **Jaypee G. Pagaduan**, and **Christine M. Lopez**. Use these exact names in instrument researcher lines, preparation/signature blocks and document author metadata. The earlier “David D. Sarmiento” and “C. M. Lopez” instrument exports are superseded.

Instrument pages use plain Arabic numerals at the right edge immediately above the institutional header rule, not beside the top of the logo; no “Page” label or footer page number. The questionnaire section restarts at **1**, independently of the preceding English Critique Letter. Retain the institutional bottom rule and degree footer. The original Edwardian Script ITC font is unavailable locally; the footer uses Pinyon Script at 16 pt as a disclosed calligraphic substitute, embedded in DOCX and PDF. Questionnaire text remains Times New Roman 12 pt. Other factual fields remain subject to evidence and researcher confirmation; these corrections do not approve the student population/sample basis, adviser details, consent/legal claims or deployment/data-collection permissions.


## Publication

Canonical files are under `sections/`. Chapter reading copies and browser files are generated, not separate editing sources. From `system/`, run `node bin/publish-manuscript.mjs`, then reload the existing reader link. Do not publish the historical reference as current findings. No BMAD workflow is used for capstone manuscript writing.

## Literature support vs. project evidence in the software model

References support the software model and its rationale:
- Martin (1991) and Pressman & Maxim (2020) define the four RAD phases.
- Olipas (2020) and Melendres & Aranda (2024) provide examples of descriptive-developmental administrative software projects in the Philippines.
- Osmani et al. (2026) describes specification-driven AI coding assistance and developer verification within software lifecycles.

Citations explain the method; they do not prove what our team built or how well it works. The team's development account in Chapter 3 must be supported by its own project records: requirements traces, review and revision logs, test outputs, and deployment evidence.
