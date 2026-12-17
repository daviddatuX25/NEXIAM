---
name: NEXIAM Exam Materials
status: draft
updated: 2026-09-10
sources:
  - ../../../openspec/changes/setup-exam-operations-reorganization/design.md
  - ../../omr-unified-lifecycle-and-ingestion-master-plan.md
  - ../../greenfield-foundation/22-user-experience-and-interface-contract.md
components:
  application-shell: Existing NEXIAM StaffLayout
  controls: Existing shadcn-svelte component layer
  page-header: Existing PageHeaderBar
  status: Existing Badge and alert patterns
---

## Brand & Style

Exam Materials inherits the existing NEXIAM staff application and component system. This change introduces no new visual identity, palette, typography, icon language, or decorative card system. It reorganizes the existing staff workflow around recognizable exam materials instead of OMR implementation concepts.

The interface should feel smaller than the underlying domain. Show one decision at a time, disclose detail only when it becomes actionable, and keep the primary journey to three surfaces: Exam Materials, Answer Sheet Studio, and one Booklet workspace. The printed answer sheet remains visually distinct from application chrome.

## Colors

All colors inherit from the existing semantic theme tokens: `background`, `foreground`, `card`, `border`, `muted`, `muted-foreground`, `primary`, `destructive`, and their existing dark-mode variants.

Color communicates state only when paired with text. Do not create separate colors for Answer Sheets, Booklets, Answer Keys, or Exam Kits merely to decorate their cards.

## Typography

Inherit the existing NEXIAM staff typography scale. Staff-facing labels use plain language:

- **Answer Sheet**, not canonical template.
- **Booklet Set A**, not booklet version identifier.
- **Answer Key**, not key digest.
- **Exam Kit**, not template–booklet pair.
- **Publish**, not activate configuration pair.

Internal codes, hashes, database IDs, and engine terms remain absent from ordinary staff views. Diagnostics may expose them only behind an explicitly technical disclosure.

## Layout & Spacing

Use the existing responsive staff content container and spacing scale.

- Exam Materials overview: two destination cards only—Current Answer Sheet and Booklets.
- Answer Sheet and Booklet indexes: matching low-volume visual rows with a compact document preview, metadata, status, and one action; no search until volume proves it necessary.
- Generated Sets and finalization stay inside the Booklets workspace. The session workflow creates the internal material snapshot when it uses a finalized Booklet.
- Tablet/mobile: one column. The active aptitude area and question occupy the screen; secondary lists collapse into drawers.

## Elevation & Depth

Inherit existing card borders and elevation. Hierarchy comes from section order, headings, readiness text, and primary actions—not additional shadows or tinted panels.

## Shapes

Inherit existing component radii. Status badges may remain pill-shaped. Material cards and dialogs use existing card/dialog radii without new variants.

## Components

- **Material visual row** — Shared Answer Sheet/Booklet index treatment. A compact portrait preview leads; name, mode/stage, progress, updated time, status, and one action follow. Real saved Answer Sheet rasters render when authorized. Booklet placeholders communicate stored-question or external-key truth without invented question content.
- **Booklet mode choice** — Two simple choices at creation: store questions in NEXIAM, or keep questions outside NEXIAM and store answer keys only.
- **Aptitude-area navigation** — Uses the configured aptitude-area catalog. Shows completed and required question counts per area.
- **Question editor** — In stored-question mode, owns stem, choices, and correct answer. Printed numbering is derived later when Sets are generated.
- **Answer-key editor** — In key-only mode, groups positions under aptitude areas and supports paste/import.
- **Generate Sets action** — In stored-question mode, creates deterministic A/B/C/D orderings by shuffling only within each aptitude area.
- **Finalize Booklet action** — Accepts the reviewed Set orderings, freezes their derived/imported keys, and makes the Booklet selectable by an Exam Session. It is not an Exam Kit publication control.

## Do's and Don'ts

| Do | Don't |
|---|---|
| Keep Exam Materials as two destination cards; put the Booklet list and functions on `/setup/exam-materials/booklets` | Embed the full Booklet editor on Exam Materials or add Pair/Exam Kit navigation |
| Ask once whether questions will be stored, and ask once in the Answer Sheet editor between Sheet Designer and Upload Document | Ask for an Answer Sheet source format before opening an editor that asks for the mode again |
| Mirror the visual-row grammar across low-volume Answer Sheet and Booklet indexes | Add search, dense tables, or an embedded editor before record volume requires them |
| Use a real saved sheet raster or a truthful mode-aware Booklet cover | Fabricate external question content or imply that key-only documents are stored |
| Group questions by aptitude area while authoring | Make staff choose an aptitude area on every answer-key row |
| Generate Set order within each aptitude area | Shuffle questions across aptitude boundaries |
| Derive numbering and keys from generated Set order | Make staff renumber and remap generated Sets manually |
| Show one next action | Display Publish, Pair, and Exam Kit controls beside the editor |
| Keep diagnostics behind an explicit disclosure | Show hashes, codes, pair IDs, or engine configuration |
