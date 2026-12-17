---
name: NEXIAM Exam Materials
status: draft
updated: 2026-09-10
sources:
  - ../../../openspec/changes/setup-exam-operations-reorganization/design.md
  - ../../omr-unified-lifecycle-and-ingestion-master-plan.md
  - ../../greenfield-foundation/22-user-experience-and-interface-contract.md
---

# Exam Materials — Experience Spine

`DESIGN.md` owns how this experience looks. This document owns its information architecture, behavior, states, routes, and low-fidelity screen plan. These two spines win if a later mockup conflicts with them.

## Foundation

Responsive staff web application inside the existing NEXIAM `StaffLayout`, Inertia/Svelte surface, shadcn-svelte component layer, and semantic Tailwind theme. Desktop is the primary authoring surface; tablet remains fully functional; mobile supports review and focused edits.

The interface deliberately hides most of the underlying version and compatibility model. Staff work with an Answer Sheet and Booklets. Exam Session publication creates the immutable version bindings required by scanning, but no separate Pair or Exam Kit management screen interrupts the authoring flow.

Each Booklet chooses one content mode:

1. **Store questions in NEXIAM** — questions, choices, aptitude area, and correct answer are stored under restricted access. NEXIAM can generate and print multiple shuffled Sets.
2. **Answer keys only** — confidential questions remain outside NEXIAM. Staff import the finalized key for each externally prepared Set.

The mode applies to the whole Booklet. A Booklet cannot mix stored-question and key-only rows. Staff may change the mode only while the draft has no questions, keys, or generated Sets and has never been finalized or used by a session.

## Information Architecture

| Surface | Route | Purpose |
|---|---|---|
| Exam Materials | `/setup/exam-materials` | Open the Current Answer Sheet or the dedicated Booklets workspace |
| Answer Sheet Studio | `/setup/exam-materials/answer-sheet` | Low-volume visual list/create surface with saved first-page previews; the editor asks once between Sheet Designer and Upload Document |
| Booklets | `/setup/exam-materials/booklets` | Matching low-volume visual list/create surface with truthful mode-aware covers |
| Booklet workspace | `/setup/exam-materials/booklets/{booklet}` | Author by aptitude area, generate/import Sets, and finalize |

Exam Materials is a two-card overview, not a Booklet editor. New Booklet and all Booklet functions live on the dedicated Booklets page. Answer Sheet creation asks only for its reference code and name; source-format choices do not appear before the editor's Sheet Designer versus Upload Document decision.

Staff navigation does not expose `/setup/omr/booklets`, `/setup/omr/pairs`, pair IDs, canonical codes, answer-key hashes, or engine configuration.

## Domain Presentation

### Stored-question mode

```text
BOOKLET
  ├── Verbal Aptitude
  │     ├── Question: stem + choices + correct answer
  │     └── Question: stem + choices + correct answer
  ├── Numerical Aptitude
  │     ├── Question: stem + choices + correct answer
  │     └── Question: stem + choices + correct answer
  └── Spatial Aptitude
        └── Questions...

                         [ Generate Sets ]
                                  │
                ┌─────────────────┼─────────────────┐
             SET A             SET B             SET C
          authored order    shuffled inside   shuffled inside
                            each aptitude      each aptitude
                │                 │                 │
          derived key       derived key       derived key
```

Questions belong to one aptitude area when authored. They do not own permanent printed numbers. A generated Set assigns positions and derives its answer key from the question ordering.

An **item shuffle** moves the whole question, not merely its answer:

```text
Authored Verbal order:  Question A (answer B), Question B (answer D)
Set B Verbal order:     Question B (answer D), Question A (answer B)
Derived Set B key:      Position 1 = D, Position 2 = B
```

The stem, choices, correct answer, aptitude ownership, and any approved attachment travel together as one item. Only its position changes.

Set generation SHALL:

- keep every question inside its original aptitude area;
- preserve the required question count for every aptitude area;
- keep each question's correct answer attached to it;
- use Set A as the authored order;
- generate B/C/D deterministically from recorded seeds;
- prevent duplicate ordering where another usable permutation exists;
- leave answer-choice order unchanged in the first implementation;
- regenerate only by creating a new draft version, never by mutating a finalized Set.

### Answer-key-only mode

```text
BOOKLET
  ├── Set A
  │     ├── Verbal Aptitude: positions + answers
  │     ├── Numerical Aptitude: positions + answers
  │     └── Spatial Aptitude: positions + answers
  └── Set B
        └── Imported final key grouped by aptitude
```

NEXIAM cannot generate a printed shuffled booklet in key-only mode because it does not possess the question content. It validates and uses the externally finalized Sets without pretending to create them.

### Finalization and the internal Exam Kit

The Booklet has one explicit terminal authoring action: **Finalize booklet**. This confirms the reviewed Set orderings, freezes the derived/imported answer keys, and makes the Booklet available to Exam Sessions. It is necessary because printed Sets and their keys must not change afterward.

There is no **Publish for exams** button and no staff-facing Exam Kit screen in Exam Materials.

When staff later publishes an Exam Session, the session workflow selects a finalized Booklet and automatically binds:

```text
Answer Sheet version
+ Finalized Booklet version
+ Included Set versions and answer keys
+ Scoring policy
= Immutable session material snapshot
```

That snapshot is the technical purpose of the Exam Kit aggregate: reproducible printing, seating allocation, scanning, and scoring. It is created or selected by the session workflow, not manually assembled or published by staff.

## Protected Question Content

Stored-question mode is available only when the institution enables protected question storage. Its implementation requires:

- a dedicated capability for viewing or changing question content;
- private encrypted storage and encrypted backups;
- audit events for view, create, update, import, export, print, generation, finalization, and session use;
- no question content in OMR detector requests, logs, browser telemetry, or ordinary seeded demos;
- explicit print/export controls;
- immutable finalized Booklet versions and generated Sets;
- an approved retention and deletion policy.

Staff who may manage answer sheets or scan responses do not automatically receive access to question content.

## Voice and Tone

| Do | Don't |
|---|---|
| “Add questions under each aptitude area.” | “Create booklet-question mapping rows.” |
| “Generate Sets B and C.” | “Create shuffled booklet versions.” |
| “Questions are shuffled only inside their aptitude area.” | “Apply domain permutation.” |
| “Set B needs 4 answers.” | “Pair geometry coverage mismatch.” |
| “Finalize booklet.” | “Publish Exam Kit” or “Activate configuration pair.” |
| “Questions stay outside NEXIAM in this Booklet.” | Show a security architecture essay inside the form |

## Component Patterns

| Component | Use | Behavioral rules |
|---|---|---|
| Material summary row | Exam Materials | Name, state, next action, one button |
| Booklet mode choice | New Booklet dialog | Two choices only: store questions or answer keys only |
| Aptitude navigation | Booklet workspace | Comes from the Answer Sheet/aptitude catalog; shows current and required counts |
| Question list/editor | Stored-question mode | Adds questions directly inside the selected aptitude area |
| Answer-key editor | Key-only mode | Shows only positions and answers for the selected aptitude area |
| Generate Sets dialog | Stored-question mode | Asks only for total Sets; shuffle rules are fixed and explained briefly |
| Bottom action bar | Booklet workspace | Save state, one next action, and one short blocking reason |

No permanent readiness sidebar. No separate Overview, Sets, Compatibility, Pairing, or Exam Kit pages.

## State Patterns

| State | Treatment |
|---|---|
| No Answer Sheet | Booklets may be drafted. Finalization explains that a compatible Answer Sheet is still needed. |
| Empty stored-question Booklet | Open the first aptitude area and show Add first question. |
| Aptitude area incomplete | Show `12 of 25 questions`; keep Generate Sets disabled. |
| Generated Sets stale | A question edit marks generated Sets out of date; regenerating creates a new draft result. |
| Key-only Booklet | Replace question editor with grouped key import/editing. Never show Generate Sets. |
| Sets ready for review | Show Set A/B/C/D previews and Finalize booklet. |
| Finalized | Content, ordering, and keys are read-only. The Booklet is selectable by an Exam Session. Corrections create a new draft. |
| Used by a published session | The session keeps its immutable material snapshot even if a later Booklet draft is created. |
| Save conflict | Preserve local input, show that another update exists, and offer compare/reload. |

## Interaction Primitives

- New Booklet asks for name and content mode only.
- Aptitude areas are created from the chosen/current Answer Sheet contract; staff does not repeatedly select an area for every question.
- Add Question acts inside the currently selected aptitude area.
- Stored-question mode uses one focused question editor with stem, choices, and correct answer.
- Generate Sets asks only for 2, 3, or 4 total Sets. The system owns deterministic within-aptitude shuffling.
- Key-only mode supports bounded paste/import separately for each aptitude area and Set.
- Finalize booklet uses one confirmation layer and never fills missing answers. Exam Session publication creates the internal material snapshot.
- Banned: separate Pair screens, visible hash/version plumbing, permanent readiness dashboards, drag-only ordering, cross-aptitude shuffle, and answer-choice shuffle in the first implementation.

## Accessibility Floor

- WCAG 2.2 AA on the responsive staff surface.
- Every state includes text; color alone never conveys Draft, Incomplete, Ready, or Published.
- Aptitude navigation announces current and required question counts.
- Question fields and answer-key cells expose labels, validation, and errors to assistive technology.
- Full keyboard operation, visible focus, no focus traps, and focus restoration after dialogs.
- Touch targets remain at least 44×44 CSS pixels.
- At narrow widths, aptitude navigation becomes a selector and the active question occupies the page.

## Responsive & Platform

| Width | Behavior |
|---|---|
| Desktop (`>=1024px`) | Compact aptitude list on the left and one focused editor on the right |
| Tablet (`768–1023px`) | Aptitude tabs above a full-width editor |
| Mobile (`<768px`) | Aptitude selector, question list, then one full-width question editor |

## Key Flows

### Flow 1 — Store questions and generate Sets

1. Test Administrator Ana opens Exam Materials and selects New Booklet.
2. She enters “2027 Entrance Examination” and chooses **Store questions in NEXIAM**.
3. The Booklet opens with aptitude areas already grouped from the Answer Sheet contract.
4. Ana enters question text, choices, and the correct answer inside each aptitude area.
5. When every required area count is complete, Generate Sets becomes available.
6. She chooses three Sets.
7. NEXIAM keeps Set A in authored order and creates deterministic Sets B and C by moving whole questions inside their own aptitude areas.
8. It derives each Set's numbering and answer key.
9. Ana reviews the generated Sets and selects **Finalize booklet**.
10. **Climax:** the Booklet becomes read-only and available for Exam Sessions without exposing an Exam Kit or Pairing workflow.

### Flow 2 — Keep confidential questions outside NEXIAM

1. Ana creates another Booklet and chooses **Answer keys only**.
2. The same aptitude-area groups appear, but the surface shows no question-content fields.
3. She imports Set A and Set B keys prepared with the external booklets.
4. NEXIAM validates counts and allowed options per aptitude area.
5. Ana finalizes the Booklet.
6. **Climax:** the Booklet becomes available for Exam Sessions with no false claim that NEXIAM produced its question documents.

### Flow 3 — Publish an Exam Session

1. Ana creates an Exam Session and selects a finalized Booklet.
2. NEXIAM selects its compatible Answer Sheet and shows the available Sets.
3. Ana selects a seating profile; the system verifies that its required Set labels exist.
4. She publishes the Exam Session.
5. The system snapshots the exact Answer Sheet, Booklet, Sets, keys, and scoring policy, then assigns applicants to seats and Sets.
6. **Climax:** scanning resolves each applicant's exact Set against the frozen session snapshot.

Failure: a marked Set disagrees with the sealed assignment. Scoring stops for that sheet and requires audited Test Administrator resolution.

## Simplified ASCII Wireframes

### WF-01 — Exam Materials

```text
+--------------------------------------------------------------------------+
| Exam materials                                                           |
+--------------------------------------------------------------------------+
| CURRENT ANSWER SHEET                  | BOOKLETS                          |
| Digitally verified                    | 3 Booklets · 1 finalized          |
| [ Open Answer Sheet Studio ]          | [ Open Booklets ]                 |
+--------------------------------------------------------------------------+
```

This overview presents two destinations only. It does not embed Booklet creation, authoring, Set, key, or finalization controls.

### WF-02 — Booklets

```text
+--------------------------------------------------------------------------+
| Booklets                                              [ New Booklet ]     |
+--------------------------------------------------------------------------+
| +----------+  2027 Entrance Examination                  [ Draft ]       |
| | ENTRANCE |  Stored questions · 150 items                               |
| | EXAM     |  6 aptitude areas · Sets A-D generated       [ Manage ]     |
| |      A-D |                                                               |
| +----------+                                                               |
+--------------------------------------------------------------------------+
| +----------+  Staff Aptitude Practice                    [ Draft ]       |
| | EXTERNAL |  Answer keys only · Questions not stored                    |
| | BOOKLET  |  Set A complete · Set B incomplete           [ Manage ]     |
| |       A B|                                                               |
| +----------+                                                               |
+--------------------------------------------------------------------------+
```

Answer Sheet Studio uses the same preview/name/status/progress/action row. Its preview is the latest authorized persisted first-page raster when one exists; otherwise it uses a stable no-preview sheet placeholder. Neither low-volume index shows search.

### WF-03 — New Booklet

```text
+--------------------------------------------------------------+
| New booklet                                                  |
+--------------------------------------------------------------+
| Name                                                         |
| [ 2027 Entrance Examination______________________________ ]  |
|                                                              |
| What will NEXIAM keep?                                       |
|                                                              |
| (o) Questions and answers                                    |
|     Create questions here and generate shuffled Sets.        |
|                                                              |
| ( ) Answer keys only                                         |
|     Questions stay outside NEXIAM. Import each final key.    |
|                                                              |
| [ Cancel ]                              [ Create booklet ]    |
+--------------------------------------------------------------+
```

### WF-03 — Stored-question Booklet

```text
+--------------------------------------------------------------------------------+
| 2027 Entrance Examination                                  Draft · Saved       |
| Questions  >  Sets  >  Finalize                                               |
+--------------------------+-----------------------------------------------------+
| APTITUDE AREAS           | VERBAL APTITUDE                                    |
|                          |                                                     |
| Verbal          25/25  ✓ | 01  Analogy question...                     [Edit]  |
| Numerical       22/25    | 02  Reading question...                     [Edit]  |
| Abstract         0/25    | 03  Vocabulary question...                  [Edit]  |
| Spatial          0/25    |                                                     |
| Clerical         0/25    |                         [ + Add question ]           |
| Mechanical       0/25    |                                                     |
+--------------------------+-----------------------------------------------------+
| Complete Numerical Aptitude: 3 questions remaining.                            |
+--------------------------------------------------------------------------------+
```

Selecting **Add question** opens one focused editor:

```text
+--------------------------------------------------------------+
| Verbal Aptitude · New question                               |
+--------------------------------------------------------------+
| Question                                                     |
| [__________________________________________________________] |
| [__________________________________________________________] |
|                                                              |
| A  [______________________________________________________] |
| B  [______________________________________________________] |
| C  [______________________________________________________] |
| D  [______________________________________________________] |
|                                                              |
| Correct answer  [ B v ]                                      |
|                                                              |
| [ Cancel ]                                  [ Save question ]|
+--------------------------------------------------------------+
```

Question numbering belongs to generated Sets, not the stored question itself.

### WF-04 — Generate Sets

```text
+--------------------------------------------------------------+
| Generate booklet Sets                                       |
+--------------------------------------------------------------+
| How many Sets?                                               |
|                                                              |
|          ( ) 2          (o) 3          ( ) 4                 |
|                                                              |
| Set A keeps the authored order.                              |
| Sets B and C shuffle questions inside each aptitude area.    |
| Correct answers move with their questions.                   |
| Answer choices are not shuffled.                             |
|                                                              |
| [ Cancel ]                                  [ Generate Sets ]|
+--------------------------------------------------------------+
```

After generation:

```text
+--------------------------------------------------------------------------+
| SETS                                                                     |
| Set A · Ready       Set B · Ready       Set C · Ready                    |
| [ Preview ]         [ Preview ]         [ Preview ]                      |
|                                                                          |
| Answer Sheet: Standard Entrance Answer Sheet · selected automatically    |
|                                                                          |
| [ Back to questions ]                               [ Finalize booklet ] |
+--------------------------------------------------------------------------+
```

Finalization has one short confirmation:

```text
+--------------------------------------------------------------+
| Finalize this booklet?                                      |
+--------------------------------------------------------------+
| Sets A, B, and C and their answer keys will be locked.       |
| Corrections after this create a new draft.                   |
|                                                              |
| [ Keep editing ]                         [ Finalize booklet ] |
+--------------------------------------------------------------+
```

### WF-05 — Answer-key-only Booklet

```text
+--------------------------------------------------------------------------------+
| Staff Aptitude Practice                              Draft · Answer keys only   |
+--------------------------+-----------------------------------------------------+
| SETS                     | SET A · NUMERICAL APTITUDE                          |
| Set A                   ✓ | Position     Correct answer                        |
| Set B                22/25|    01             [ A v ]                          |
|                          |    02             [ C v ]                          |
| APTITUDE AREAS           |    03             [ B v ]                          |
| Verbal                 ✓ |    ...                                             |
| Numerical          22/25 |                                                     |
| Abstract               ✓ | [ Import this aptitude key ]                       |
+--------------------------+-----------------------------------------------------+
| Set B needs 3 Numerical Aptitude answers.                                      |
+--------------------------------------------------------------------------------+
```

There is no aptitude-area column in every row because the selected group already owns the rows.

### WF-06 — Exam Session material selection

```text
+--------------------------------------------------------------------------+
| Exam session / Materials                                                 |
+--------------------------------------------------------------------------+
| Booklet                                                                 |
| [ 2027 Entrance Examination v ]              Finalized · Sets A/B/C     |
|                                                                          |
| Answer Sheet                                                             |
| Standard Entrance Answer Sheet                         Selected automatically |
|                                                                          |
| Seating profile                                                          |
| [ Room A · Checkerboard v ]                    Uses Sets A and B          |
|                                                                          |
| Everything needed for this session is ready.                             |
|                                                        [ Continue ]      |
+--------------------------------------------------------------------------+
```

The session's existing publication action later freezes the exact Booklet, Answer Sheet, Sets, keys, scoring policy, seating pattern, and applicant assignments. That internal snapshot is the Exam Kit. Staff does not create or publish it separately.

## Deferred Decisions

1. Exact capability names and retention period for protected question content.
2. Whether stored questions support images, mathematical notation, or rich passages in the first cut.
3. Whether institutions may define Set labels beyond A/B/C/D.
4. The audited resolution screen when a marked Set conflicts with the sealed seat assignment.

These decisions must be settled in the owning OpenSpec before implementation.
