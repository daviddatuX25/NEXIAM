# Manuscript Browser Review Handoff

**Status:** Read-only research reader implemented and published; metadata and browser/download checks completed on 2026-10-05. This is not approval of manuscript findings, diagrams, an instrument, or institutional system readiness.

## Open and share

The current publication is served by the existing Compose app on port 18000:

- Same server: `http://localhost:18000/manuscript-review/<published-token>/`
- Tested private LAN address: `http://10.22.25.201:18000/manuscript-review/<published-token>/`
- The host also has ZeroTier addresses `10.147.19.141` and `192.168.192.141`; use the address on the team's connected network with the same port and path. The `10.147.19.141` reader endpoint returned HTTP 200 during the earlier check. Public ngrok access is described below.

The publisher prints the actual share path. The persistent 48-hex token is stored at `system/storage/app/private/manuscript-review-token`, not in this tracked handoff. Anyone with the link and network access can read the intentionally published documents. This is a bearer review link, not a staff-authenticated portal. Remote-user/team-device reachability was not observed; LAN HTTP was exercised from the connected browser environment.

No staff/applicant login, seeder, database reset, migration, or institutional API is needed. No application data or authorization was changed.

The researcher requested internet review access. The old ngrok tunnel stopped; its replacement public base is `https://74a4-136-239-226-74.ngrok-free.app`, forwarding to port 18000. The named `ManuscriptReviewNgrok` service is persistent; append the same reader share path. Anyone with the full link can read while the tunnel is available. First-time visitors may need to choose **Visit Site**. Reading Section 2.2 and its four phase headings was verified in the public browser with no errors. Browser data requests retain the documented warning-bypass header; no reader code or manuscript content was changed to restore access.

## Publish updates

From `system/`:

```bash
node bin/publish-manuscript.mjs
```

This refreshes the same share link, regenerates the Chapter 2/3 reading copies from canonical sections, and bundles the reader using installed dependencies. Reload the browser afterward. The page shows snapshot time; it is not a live filesystem editor or watcher. Edit manuscript source sections, not the publication files or compiled reading copies.

The fixed 25-document manifest includes the two full chapters, Chapter 1/2/3 sections, and Appendices C, D, E, F, J, N, and O. It also copies only two explicit local SO1 PNG figures. It does not publish arbitrary files, credentials, the database, remote images, or engineering audit directories. Assets and token are git-ignored; output is under `system/public/manuscript-review/<token>/`.

## Metadata

Reserved figures, plates, and results tables carry **Brief**, **Source**, and **Confirm** working notes. The two rendered SO1 figures keep their source map in `manuscript/V2_RESOURCES/figures/SO1_FIGURE_SOURCES.md`. Technical-diagram slots are now Figures C.1, D.1, E.1, and F.1 in appendices, not Chapter 3. Full questionnaires are Appendix J Tables J.1–J.4, and long coverage/task maps are Appendix N Tables N.1–N.2. All 38 item codes and statements are unchanged.

## Verification exercised

- `npx vitest run tests/frontend/manuscript-reader.test.ts`: **6 passed**. Tests cover existing safety/transport behavior and approved-figure rendering versus remote, traversal, data, unknown, and executable image inputs.
- `openspec validate manuscript-browser-review --strict`: **valid**.
- Publisher retained the share token; current verified snapshot time: `2026-10-05T23:12:06.821Z`, **25 documents and two PNG assets**.
- Actual Compose-served reader exercised at **1440×1000** and **390×844**: section/chapter selection, heading outline, metadata, placeholders, four result tables, and no horizontal page overflow. Desktop article measured 872 px with 210 px outline after fixing grid order. Captured desktop/mobile visual proof.
- Native Section 3.3 and full Chapter 2 downloads matched canonical/published Markdown bytes through both LAN and ngrok. The public 1280px browser loaded all 21 document entries, navigated to SO3, showed four result tables and four metadata notes, and produced both correct downloads with no browser errors.
- Browser error collections were empty. All explicitly named metadata source paths existed; full reading copies matched published files byte-for-byte.
- Mechanical design scan could not resolve `reader.css` beside the source template (the publisher places it beside generated HTML), so its default-size hierarchy warning was not a meaningful rendered result. Actual computed manuscript sizes were body16 px/h1 29.6 px/h2 23.2 px. No full application build or suite pass is claimed.
- Approved manuscript content update: Section 2.1 now has two generic, purpose-focused design paragraphs; Table 2.1 restores the original five named roles, with Technical Writer and Documenter shared by all three researchers. The canonical files, generated Chapter 2 copy, and published Markdown match. Both sections were exercised through ngrok at 1280px with no browser errors. The reference index is `manuscript/MANUSCRIPT_REFERENCE_INDEX.md`; the remaining audit recommendations are not automatically approved.
- D2 v0.8.2 renders Figures 3.1 and 3.2 from editable `.d2` sources to SVG and PNG. From `system/`, run `node bin/render-manuscript-so1.mjs`, then the publisher. PNGs are 888×1810 and 1410×2158; published bytes match source outputs.
- Actual public desktop/mobile review at 1440×1000 and 390×844 confirmed both figures, captions, responsive page width, and full-size image links. The initial `img-src 'none'` policy blocked the figures; it was corrected to same-origin images while the exact asset whitelist remained enforced. Fresh full-chapter/mobile browser errors were empty.
- Browser navigation confirmed main Section 2.5 has one summary table and no full question rows; Appendix J shows all 38 items; Appendix C has the relocated use-case slot; Chapter 3 has no old technical diagram slots. Root Chapter 3 image paths resolve for document preparation, and 17 main/appendix table captions are unique.
- No new DFD, ERD, use-case, or activity model was generated. Select the researcher's existing diagrams later. Only existing SO1 chart drafts were rendered; a NEXIAM comparison must not imply measured before/after improvement.

## Remaining research work

Confirm student population and selection, instrument content review/pilot, approved actor/use-case/schema mapping, verified feature captures and runtime evidence, and actual TAM/task records. The reader provides access to drafts; it does not complete those research requirements. Mermaid diagrams remain labeled source code until approved rendered figures are integrated. Browser editing/comments and automatic re-publication are outside this request.

## YuKee original-research comparison — 2026-10-13

Refresh the existing reader link, then use **References → YuKee · Original research**. The native dialog includes the original scan and extracted text, organized page selection, previous/next, zoom, original PDF download, and reference-wide Find. Ctrl/Cmd+F targets the active reading surface. Closing returns focus and preserves the manuscript position. Section/scroll/reference-page state is saved locally per publication; explicit valid document URLs override saved selection.

The publication contains all **92 original scans**, with **77 verified numeric printed labels** and **15 unnumbered/non-numeric/uncertain labels**, plus OCR text. Printed labels **18 and 66** are verified gaps in the supplied scan; this is not a claim that the complete manuscript lacks them. Chapter opening pages remain explicitly unnumbered and appear before their chapter's numbered pages. Original PDF position remains visible. Appendix lettering is preserved from scans, including the visibly unusual Appendix P on PDF page 16.

Recreate from `system/` using `node bin/publish-manuscript.mjs`. Initial extraction requires `pdfinfo`, `pdftoppm`, `pdftotext`, and `tesseract`; rendered/OCR assets are cached privately under `storage/app/private/manuscript-reference-cache/<source-sha256>-v1/`. The pagination map is bound to the inspected source digest; replacing the PDF requires re-verifying its labels. No staff/applicant credentials, seeder, migrations, or reset are required. The existing bearer link now exposes this intentionally selected original reference too.

Exercised proof:
- Focused Vitest: **16 passed**, including URL/storage precedence, failed-document position preservation, pending restoration under the dialog, Back/Forward, safe search, unavailable text, bounded image paths, and failed-scan retry.
- Standalone publisher succeeded with **25 manuscript documents plus the 92-page reference**; strict OpenSpec validation passed.
- Actual Compose Chromium at **1440×1000** and **390×844**: decoded scans, 92 page options, page selection/previous/next, zoom to 120%, manuscript Find, reference-wide Find/match navigation, Ctrl+F focus routing, Escape/Close focus restoration, and saved section/reference-page reload. Research Instruments restored at its actual clamped 310px position and close retained it.
- Original PDF fetched through HTTP: **57,978,045 bytes**, SHA-256 `80b03a5acdc7dd183865f35b35d51472d1728bde8921bd310e87523dae835fed`, identical to source; download control reported started.
- Mobile document width **390px** at a **390px** viewport; dialog width **380.39px**. Desktop/mobile visual captures inspected. No JavaScript exceptions observed; rapid page navigation intentionally canceled superseded scan requests (`ERR_ABORTED`).
- Mechanical UI detector warnings included the intentionally source-less hidden scan element, source-template stylesheet resolution, existing sidebar/annotation styling, and heading hierarchy; no broader redesign was performed.

Current approved PNGs reserve observed intrinsic dimensions **888×1810** and **1714×2462** to preserve scroll restoration before lazy image decoding. No manuscript findings, instrument selection, or institutional runtime behavior was changed. OCR is only a search aid; verify against the original scan.

## Objectives, development tools, and institutional beneficiary alternatives — 2026-10-13

Three comparison drafts are published beside their original sections: **1.3 Alternative 1 · Objectives and Research Integrity**, **1.5 Alternative 1 · Institutional Administration**, and **2.2 Alternative 1 · Development Tools and AI Assistance**. Source files are under `manuscript/sections/review_alternatives/`. All are explicitly unadopted and excluded from full-chapter assembly by their source location; original objectives, methodology, and beneficiary wording remain unchanged.

The recommendation retains three objectives, aligns SO2 wording with development, and places frameworks/oh-my-pi disclosure and evidence traceability under Section 2.2. A fourth technical-evaluation objective is conditional on a defined protocol and matching results. The beneficiary alternative separates Admin Office/institutional administration from DPO identity, retains privacy safeguards, and avoids unsupported compliance and longitudinal-retention claims.

Replies were saved through the existing annotation PATCH API to both Christine privacy notes, including the latest “jay data privacy under the institution...” note. Both remain open pending approval. The current notes drawer displays note bodies but does not render stored replies; the visible response and proposed paragraph are in the 1.5 alternative.

Recreate with `node bin/publish-manuscript.mjs` from `system/`, then reload the existing link. No staff/applicant credentials, seeder, reset, migration, or permission change is needed.

Exercised proof: publisher succeeded with **28 documents**; existing focused Vitest **16 passed**. Actual Compose Chromium opened all three alternatives through desktop navigation, inspected the beneficiary replacement, and read the methodology alternative at **390px** with **390px document width** and no captured JavaScript errors. HTTP confirmed full Chapter 2 excludes the alternative; annotation mutations returned **200** and retained original notes. Desktop/mobile screenshots inspected. Public tunnel reachability was not exercised in this cut.

## Research-prose correction and six-objective alternative — 2026-10-13

The researcher clarified that feature-specific research evaluation, not merely naming tools, was the request. This supersedes the earlier three-objective recommendation in the preceding checkpoint. The three alternative source files are now manuscript prose, with no instructional “proposed wording” or “evidence needed” blocks. The objectives alternative contains six objectives: process analysis, requirements/development, OMR evaluation, advisory admission-support evaluation, Xiam evaluation, and TAM acceptance.

The methodology alternative contains Sections 2.2 and 2.6 with matching analyses. OMR uses independent reference responses/scores, explicit unresolved-item denominators, separate review timing, and physical/digital evidence boundaries. Admission support evaluates input/benchmark conformance, provenance and human authority, not predictive validity. Xiam uses source-backed reference inquiries, scoped-access and confirmation scenarios, and retains repeated attempts. These are alternative prospective methods, not completed results or adopted changes to the existing participant protocol. Physical OMR qualification and actual model invocation evidence remain prerequisites to relevant findings. Adopting this alternative requires coordinated scope, evaluation protocol, Chapter 3, and conclusion revisions.

Sidebar labels are now **1.3 Alternative 1 · Six Research Objectives** and **2.2 / 2.6 Alternative 1 · Development and Evaluation Methods**. The 1.5 alternative is a direct institutional-beneficiary passage with privacy safeguards separated from DPO appointment. Original sections/full-chapter copies remain unchanged in research scope; comparisons remain excluded.

Publisher succeeded with **28 documents**, focused Vitest **16 passed**, and actual Compose Chromium inspected the six-objective prose and matching methods at desktop and **390px** mobile (**390px** document width, no captured JavaScript exceptions). HTTP confirmed the original three objectives and exclusion of the six-objective analysis from full Chapter 2. Recreate using the existing publisher command; no credentials, seed/reset, migration, or application permission changes.

## Segmented adviser-review alternatives — 2026-10-13

Researcher approved publication of the explored plan for adviser review, not adoption of a revised research protocol. Six alternatives now sit immediately after their matching originals: **1.3 Objectives**, **1.4 Scope and Limitations**, **1.5 Institutional Administration**, **2.2 Software Development Model**, **2.5 Research Instruments**, and **2.6 Data Analysis**. The formerly combined 2.2/2.6 document now contains development methodology only; analysis has its own source and sidebar entry. Sources remain under `manuscript/sections/review_alternatives/`.

The six-objective account makes SO1 the descriptive basis for SO2 digitization and SO3–SO5 component evaluations, with SO6 TAM separate. OMR is bounded to independent reference-response/score comparisons on prepared sheets, not physical qualification or participant adjudication. Admission support is integration/conformance with explicit synthetic benchmark and unresolved calibration/licensing boundaries, not predictive validation. Xiam is read-only synthetic-applicant admission inquiry, not Assistant proposals or writes. Instruments and analysis match those boundaries without adding TAM items or participant tasks. The short 1.5 paragraph is retained.

Original canonical sections, Appendix J/N tasks/items, and Chapter 3 findings were not edited; alternatives remain outside full-chapter downloads. Research evidence reconciliation remains open: September applicant schedule/queue summaries disagree with the raw export, and the located visit brief is uncompleted. Alternative methods distinguish these records without silently recoding originals or inventing observations/results.

Recreate from `system/` with `node bin/publish-manuscript.mjs`; reload the existing bearer review link. No staff/applicant credentials, seeder, reset, migration, or permission changes are needed.

Exercised proof: publication **31 documents**; focused Vitest **16 passed**; Compose-served manifest confirms all six original/alternative pairs adjacent. Actual desktop navigation read objectives, scope, development, instruments, and analysis; screenshots inspected at **1440px** and **390px**, mobile document width **390px**, no captured JavaScript exceptions. HTTP confirmed development and instruments exclude the analysis and original full Chapter 2 excludes alternatives. Public tunnel reachability was not exercised.

## Section 1.5 alternative adopted — 2026-10-13

Researcher approved merging the short institutional-administration alternative into the actual Importance of the Study. Canonical Section 1.5 now uses **Institutional Administration and Admin Office Personnel** with that single paragraph, replacing the combined DPO heading and its compliance/longitudinal claims. The standalone alternative source and manifest entry were removed. Other beneficiaries and five remaining alternatives are unchanged.

Publisher succeeded with **30 documents**, focused Vitest **16 passed**. Actual Compose reader displayed the adopted heading among the six beneficiaries; HTTP manifest excludes the former alternative and its published Markdown returns **404**. No institutional permissions or DPO appointments changed. Recreate with the existing publisher command.

## Original and Alternative 1 full-chapter reading sets — 2026-10-13

Researcher requested separate full-chapter reading copies containing the alternatives. The sidebar now separates **Full chapter reading copies · Original** (Chapters 1–3) from **Full chapter reading copies · Alternative 1** (Chapters 1–2). Original Chapter 1 is newly assembled from its canonical sections. Alternative Chapter 1 substitutes Sections 1.3/1.4; Alternative Chapter 2 substitutes Sections 2.2/2.5/2.6. Other sections, including the adopted 1.5 paragraph, are shared without rewriting. Chapter 3 remains original because no alternative findings have been written.

Alternative full chapters are generated directly into the publication, not treated as new canonical manuscript sources. Chapter headings retain 1.1–1.6 and 2.1–2.6 numbering; replacement sections appear once, without “Alternative 1” in section headings. A chapter-level adviser-review note identifies the substitutions and unchanged findings. Selected/chapter Markdown controls include the new copies. The original Chapter 2/3 source reading-copy refresh remains unchanged.

Recreate with `node bin/publish-manuscript.mjs` from `system/`. No credentials, seeder, reset, migrations, or dependencies were changed.

Exercised proof: publisher **33 documents**; focused Vitest **16 passed**. Actual Compose desktop navigation read both alternative chapters and confirmed separate groups; HTTP checked original three-objective versus alternative six-objective content, exact section numbering, six alternative analysis sections, and absence of duplicate original analysis. The adopted beneficiary exists in both Chapter 1 copies. Mobile **390px** document width equals viewport width; screenshots inspected and JavaScript error collection empty. Clicking the selected alternative Chapter 2 Markdown control displayed **Download started**; browser download artifact capture was empty, so saved local download bytes were not verified. Full Markdown content was fetched through HTTP.

## Plain-language OMR and instrument-sheet revision — 2026-10-13

Researcher noted that OMR was introduced without clear context and that the instrument paragraph was hard to understand. Expanded **Optical Mark Recognition (OMR)** on first mention in Background Section 1.1, simplified the Definition of Terms entry, and rewrote the alternative OMR/admission-support/inquiry objective, scope, instrument, and analysis passages in plain academic prose. Republished **33 documents**; focused Vitest **16 passed**; Compose reader and alternative full-chapter copy verified.

## ASD-STE100 / avoid-ai-writing rewrite and Chapter 3 alternative set — 2026-10-13

Updated the local `avoid-ai-writing` pattern catalog with the project's documented GPTZero improvement patterns (`gained traction`, `empirical findings`, `"Once X, Y"` opener, uniform citation-reporting structure, textbook definition dumps, repeated `"This study [verb]s..."` framing, and uniform SVO clause structure).

Rewrote the Chapter 1 and Chapter 2 alternatives (`1.3`, `1.4`, `2.2`, `2.5`, `2.6`) in ASD-STE100-style controlled plain English, removing paragraph-level subheadings and adding structured tables/figures (`Figure 2.1`, `Table 2.1A`, `Table 2.3`, `Table 2.3A`). Added the matching Chapter 3 alternative sections (`3.2` SO2 RAD and workflow plates, `3.3A` SO3 OMR with Figure 3.4 IPO, Plates 6–8, and blank `Table 3.5A`, `3.3B` SO4 admission support with Figure 3.5 IPO, Plate 9, and blank `Table 3.5B`, `3.3C` SO5 Xiam inquiry with Figure 3.6 IPO, Plate 16, and blank `Table 3.5C`, `3.3D` SO6 TAM with blank `Tables 3.5–3.8`, and `3.4` six-objective conclusions/recommendations) plus **Alternative 1 · Chapter 3 · Results and Discussion (Full Chapter)**.

Original Chapter 1–3 sections and reading copies remain unchanged; all evaluation tables remain blank templates without fabricated results. Republished **40 documents**; focused Vitest **16 passed**; strict OpenSpec validation passed; desktop (**1440×1000**) and mobile (**390×844**, `scrollWidth === 390`, 0 errors) reading verified in Chromium.

## Comparison info chips (`ⓘ Original`) and printable equations — 2026-10-13

Replaced the yellow block fills on Alternative 1 sections and full chapters with subtle left-border markers and interactive **`ⓘ Original text` / `ⓘ Original` / `ⓘ New row`** badges on changed paragraphs, headings, and individual table cells. Hovering or clicking any badge opens a floating comparison popover showing the exact original manuscript text or cell value (`Original text: ...` / `Original cell (FR-01): ...`), with a **Hide `ⓘ` markers / Show `ⓘ` markers** toggle in the top bar. Also replaced all raw `$$...$$` LaTeX strings across Sections `1.6`, `2.4`, `2.6`, and `2.6 Alternative 1` with printable Unicode formulas (`n = N / [1 + N(e)²]`, `x̄ (person, construct) = (∑ xᵢ) / k`, and `Item Agreement (%) = (Correctly Read Items / Total Submitted Reference Items) × 100`). Republished **40 documents**; focused Vitest **16 passed**; strict OpenSpec validation and 1440px/390px Chromium checks (`scrollWidth === 390`) passed.

## Registrar-confirmed first-year population (`N = 890` → `n = 276`, total `284`) — 2026-10-13

Updated the first-year student population from the unverified `700` estimate to the Registrar-confirmed count of **890 enrolled first-year students** from the last admission period across Sections `1.1`, `1.4`, `1.6`, `2.4` (`Table 2.2`), `3.3` (`Table 3.7`), `Appendix J`, `Appendix N`, and the matching `Alternative 1` sections (`1.4`, `2.5`, `3.3D`, and full chapters). Slovin’s formula at `e = 0.05` now computes `n = 890 / [1 + 890(0.05)²] = 890 / 3.225 ≈ 275.97 → 276` first-year students, bringing the total planned sample to **284** (`3` Registrar + `2` Guidance + `3` Academic Leaders + `276` First-Year Students). Republished **40 documents**; focused Vitest **16 passed**; strict OpenSpec validation and Chromium verification passed.

## Purposive convenience sampling adopted (`N = 890`, `n = 276`, CAS/CBME/CTE) — 2026-10-13

Adopted researcher-specified **purposive convenience sampling** for the first-year student cohort across Sections `1.4`, `2.4` (`Table 2.2`), `3.3` (`Table 3.7`), `Appendix J` (Part I affiliation checkboxes `[ ] CAS [ ] CBME [ ] CTE`), `Appendix N`, and `Alternative 1` sections `1.4` and `3.3D`. Removed former references to stratified random sampling, noting that individual enrollment rosters and per-program headcounts are protected under institutional data-privacy rules, with actual departmental distributions to be tabulated in Chapter 3 after the 276 completed responses are gathered. Republished **40 documents**; focused Vitest **16 passed**; strict OpenSpec validation and Chromium verification passed.

## Table 3.8 (Task Observation Log) removed — 2026-10-13

Researcher decided to omit individual cognitive walkthrough logs due to evaluation time constraints and group classroom walkthrough ratios (1-to-many). Completely removed **Table 3.8: Observed Task Completion and Assistance by Respondent Role** across all sections (`00` List of Tables, `2.6`, `3.3`, `3.4`, `Alternative 1` sections `2.5`, `2.6`, `3.3D`, `3.4`, and both original and Alternative 1 full Chapter 3 reading copies). The evaluation now focuses purely on quantitative role-adapted TAM survey analysis across **Tables 3.5, 3.6, and 3.7** (PU, PEOU, and construct completeness). Republished **40 documents**; focused Vitest **16 passed**; strict OpenSpec validation and reader checks passed with zero Table 3.8 occurrences.
