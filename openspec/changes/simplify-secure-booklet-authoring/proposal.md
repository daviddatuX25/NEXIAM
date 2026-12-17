## Why

Booklet setup currently exposes a technical answer-key table and separate template–booklet pairing workflow, so staff must understand OMR internals and manually remap every shuffled key. A secure booklet authoring workflow should group questions by aptitude, optionally retain protected question content, generate whole-item shuffled Sets safely, and select the matching Answer Sheet before finalization.

## What Changes

- **BREAKING** Replace the staff-facing `/setup/omr/booklets*` and `/setup/omr/pairs` workflow with a dedicated Booklets surface at `/setup/exam-materials/booklets` and its per-Booklet workspace; retain authorized GET redirects only for bookmark continuity.
- Add a per-Booklet content mode: `stored_questions` or `answer_keys_only`. The mode cannot be mixed and becomes fixed once content exists.
- Require a matching immutable Answer Sheet version at Booklet creation or before content authoring; its areas, counts, and allowed options define the Booklet contract.
- In stored-question mode, protect question stems and choices with dedicated authorization, encrypted persistence, private projections, and audit; organize authoring directly by aptitude area.
- Generate Set A from authored order and deterministic Sets B/C/D by moving whole question items only within their aptitude area; derive every generated Set answer key automatically. Do not shuffle answer choices.
- In answer-key-only mode, keep question content outside NEXIAM and allow each externally prepared Set key to be entered/imported by aptitude area.
- Add `Finalize booklet` as the only terminal authoring action. It locks the selected Answer Sheet version, question content or imported keys, Set orderings, and derived keys; later corrections create a new draft version.
- Remove visible Pair and Exam Kit creation/publication controls. Exam Session publication consumes a finalized Booklet and creates the immutable internal material snapshot used by seating, scanning, and scoring.
- Keep the canonical Answer Sheet Studio booklet-options request metadata-only for every actor; it never returns `correct_option_code`. Correct keys remain available only through the existing separately authorized Booklet workspace. This does not add a key endpoint or permission, alter existing key-only versus stored-question authorization, or expose keys to Xiam.
- Simplify `/setup/exam-materials` to Current Answer Sheet and Booklets destination cards with no embedded Booklet functions, technical hashes, codes, pair IDs, or permanent readiness dashboard.

## Capabilities

### New Capabilities

- `secure-booklet-authoring`: Optional protected question storage, aptitude-grouped authoring, key-only authoring, deterministic within-aptitude Set generation, matching Answer Sheet selection, Booklet finalization, and simplified staff interfaces.

### Modified Capabilities

- `exam-materials-workspace`: Replace retained legacy booklet/pair destinations with the unified Booklet workspace and remove staff-facing Exam Kit management.

## Impact

- Database: additive Booklet mode/answer-sheet/finalization fields plus question-item, choice, Set, and Set-item/key persistence; historical booklet-version and pair rows remain readable for existing capture batches.
- Backend: new Booklet authoring/finalization modules, capability checks, audit events, deterministic generation, projections, and compatibility validation; existing pair activation must stop fabricating empty answer keys.
- Frontend: make Exam Materials a two-destination overview, put Booklet list/create/authoring on the dedicated Booklets page, and let the Answer Sheet editor own its single Sheet Designer versus Upload Document decision.
- Routes: add `/setup/exam-materials/booklets` as the Booklets index, retain `/setup/exam-materials/booklets/{booklet}` for selection, and redirect authorized legacy Booklet GET routes to them.
- Sessions/scanning: finalized Booklets provide exact Answer Sheet and Set/key versions; existing one-pair capture compatibility remains until the session-material snapshot cutover is implemented.
- Documentation/seeds: update the UX contracts, active OpenSpec handoff, master checkpoint, and normal demo seed with one clickable non-sensitive Booklet draft.
