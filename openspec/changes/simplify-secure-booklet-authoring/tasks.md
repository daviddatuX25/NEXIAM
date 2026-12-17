## 1. Persistence and Compatibility

- [x] 1.1 Generate additive migrations for Booklet authoring fields, encrypted items, Sets, Set items, session material snapshots, assignment Set pins, and capture-sheet Set pins with restrictive foreign keys, checks, and uniqueness constraints.
- [x] 1.2 Add/update Eloquent models and typed relationships for Booklet items, Sets, Set items, session material snapshots, assignments, and capture sheets; use encrypted-array casts only for protected question payloads.
- [x] 1.3 Characterize legacy Booklet/Pairs and active capture pins, then add explicit legacy projections without rewriting historical rows.

## 2. Secure Booklet Authoring Module

- [x] 2.1 Add dedicated question-content capability and enforce it through `CapabilityAuthorizer` on every plaintext question read/write/export path while retaining existing OMR setup authority for key-only operations.
- [x] 2.2 Add Form Requests for Booklet creation, Answer Sheet selection/change, question save/delete, key import/save, Set generation, and finalization with nested allowlisted validation.
- [x] 2.3 Implement `CreateBookletDraft` and Answer Sheet compatibility query/actions using projected aptitude counts/options, generated staff codes, optimistic versions, audit, and atomic sheet-change validation.
- [x] 2.4 Implement stored-question actions that encrypt stem/ordered choices, validate the correct option, hash canonical plaintext before encryption, group by aptitude, audit without content, and reject finalized versions.
- [x] 2.5 Implement key-only Set save/import actions with per-aptitude contiguous positions, complete option validation, deterministic key hashes, optimistic concurrency, and no question-content persistence.
- [x] 2.6 Implement `GenerateBookletSets` with authored Set A plus deterministic B/C/D whole-item permutations inside each aptitude area, stable seeds/hashes, duplicate-order handling, atomic replacement, and no answer-choice shuffle.
- [x] 2.7 Implement `FinalizeBooklet` with row locking, full compatibility/completeness revalidation, immutable hashes/actor/time, internal compatibility binding, and no fabricated questions or keys.
- [x] 2.8 Update copy-to-draft and retirement behavior to copy the aggregate safely, preserve finalized history, and retain legacy Pair/capture references.
- [x] 2.9 Change legacy `ActivateOmrConfiguration` to reject empty Booklets and remove its cycling answer-key generation path.

## 3. Exam Materials Routes and Projection

- [x] 3.1 Add `/setup/exam-materials/booklets/{booklet}` read/mutation routes and controller methods with capability, ownership, and protected-content checks; migrate all generated internal links.
- [x] 3.2 Replace `ExamMaterialsQuery` Pair-derived Booklet/Exam Kit projection with Current Answer Sheet, draft/finalized Booklet summaries, compatible Answer Sheet choices, mode, aptitude progress, Sets, and one next action.
- [x] 3.3 Add authorized legacy GET redirects for resolvable `/setup/omr/booklets*` and `/setup/omr/pairs`, then remove obsolete mutation routes/controllers after caller migration.

## 4. Simplified Staff Interface

- [x] 4.1 Refactor `Setup/ExamMaterials.svelte` to two destination cards—Current Answer Sheet and Booklets—with no embedded Booklet functions or Exam Kit/Pair controls.
- [x] 4.2 Replace legacy Booklet pages with one responsive workspace containing aptitude navigation, counts, selected Answer Sheet, and one contextual next action.
- [x] 4.3 Add the focused stored-question editor for stem, ordered A–D choices, correct answer, validation, and protected-content access states.
- [x] 4.4 Add the key-only Set/aptitude editor with bounded paste/import, positions owned by the active aptitude, and precise incomplete-key feedback.
- [x] 4.5 Add Generate Sets, Set preview, Finalize Booklet confirmation, finalized read-only state, and New Draft action without Pair/Exam Kit/readiness-dashboard UI.
- [x] 4.6 Add focused frontend behavior tests for mode selection, aptitude grouping, whole-item Set previews, protected-content omission, finalization states, and simplified route/copy contracts.
- [x] 4.7 Move the Booklet list, New Booklet dialog, and selected workspace to `/setup/exam-materials/booklets`; reduce Exam Materials to two destination cards and migrate Booklet links/redirects.
- [x] 4.8 Remove source-format selection from Answer Sheet creation and create a neutral draft so Sheet Designer versus Upload Document is chosen only in the editor.
- [x] 4.9 Define the shared low-volume Answer Sheet/Booklet visual index pattern with no search, truthful preview states, concise progress, and one primary action.
- [x] 4.10 Implement safe Answer Sheet thumbnail projection, mode-aware Booklet summaries, the shared preview component, consistent responsive indexes, and focused visual proof.

## 5. Exam Session Material Snapshot and Scoring

- [x] 5.1 Extend Exam Session draft/update projections and forms to select one finalized Booklet and compatible seating profile while displaying the inherited Answer Sheet and available Sets.
- [x] 5.2 Extend `PublishExamSession` to lock/revalidate the Booklet, Answer Sheet, Sets, seating pattern, and assignments; assign deterministic Set pins and persist one immutable material snapshot atomically.
- [x] 5.3 Update capture batch/sheet creation and binding to pin/resolve the exact Set, reject session-material mismatches, and preserve the legacy no-Set fallback only for historical batches.
- [x] 5.4 Update review/scoring projections to use the sheet's Set answer key and require audited resolution when observed/selected Set conflicts with the sealed assignment.
- [x] 5.5 Update capability-handler parity so HTTP page actions and Nexi safe commands invoke the same session publication module and expose the same blockers.

## 6. Seeds, Handoff, and Verification

- [x] 6.1 Update normal seeds with one clickable non-sensitive key-only draft and no plaintext stored-question fixture; keep diagnostic fixtures explicit.
- [x] 6.2 Add focused Pest tests for encryption/redaction, authorization, sheet compatibility, both modes, deterministic shuffling, whole-item movement, finalization immutability/races, legacy compatibility, session snapshots, Set assignment, and Set-correct scoring.
- [x] 6.3 Run singular/focused Pest and frontend tests, Pint on dirty PHP files, production build, and OpenSpec strict validation.
- [x] 6.4 Browser-prove stored-question and key-only Booklet flows, matching Answer Sheet selection, deterministic Set preview/finalization, simplified Exam Materials, and Exam Session snapshot/assignment on desktop and mobile.
- [x] 6.5 Update the UX contracts, this change HANDOFF, setup handoff, and master checkpoint with credentials, recreate commands, URLs, expected seed state, and exact observed evidence.

## 7. Studio Metadata Key Boundary

- [x] 7.1 Ensure the canonical Answer Sheet Studio booklet-options request returns only permitted non-key metadata for every actor and preserves existing ownership authorization; do not add a key endpoint or permission.
- [x] 7.2 Add focused regression coverage proving owned-draft metadata omits `correct_option_code` and equivalent key data, other-owner access is denied without data, and actors without scoring authority gain no key access.
- [x] 7.3 Regress the existing separate Booklet workspace authorization unchanged: `GUIDANCE_BOOKLET_MANAGE` retains key-only authoring, `GUIDANCE_BOOKLET_CONTENT` remains the stored-question plaintext authority, and no Xiam projection exposes keys.
- [x] 7.4 Update the active Booklet `HANDOFF.md` with the metadata-only boundary and the focused evidence/results.
