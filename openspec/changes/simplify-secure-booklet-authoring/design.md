## Context

Current Booklets are key-only `OmrQuestionBookletVersion` records whose questions contain global position, aptitude area, and correct option. `ActivateOmrConfiguration` couples draft Answer Sheet activation, Booklet activation, compatibility validation, optional fabricated key generation, and Pair creation. Staff sees separate Booklet and Pair screens. Capture batches pin one Answer Sheet version and one Booklet version.

The target experience has three staff surfaces: Exam Materials, Answer Sheet Studio, and one Booklet workspace. A Booklet selects its matching Answer Sheet, uses either protected stored questions or external answer keys, groups work by aptitude, generates whole-item shuffled Sets within each aptitude, and finalizes once. Exam Session publication later consumes that finalized configuration without exposing Pair or Exam Kit plumbing.

## Goals / Non-Goals

**Goals:**

- Provide one deep Booklet authoring module covering mode selection, Answer Sheet compatibility, aptitude-grouped content, deterministic Set generation, finalization, and staff projection.
- Protect optional question content at rest and in access paths.
- Preserve immutable historical capture pins and active legacy configurations.
- Make every generated Set scorable with its exact derived key.
- Remove fabricated answer keys and staff-facing Pair/Exam Kit management.

**Non-Goals:**

- Shuffling choices inside an item.
- Moving items across aptitude areas.
- A reusable institution-wide question bank shared between Booklets.
- Rich passages, media attachments, or mathematical authoring in this cut.
- Renaming internal OMR tables/classes solely to remove technical vocabulary from staff copy.

## Decisions

### 1. The Booklet version is the immutable authoring aggregate

Extend `omr_question_booklet_versions` with the selected `template_version_id`, `authoring_mode`, `lock_version`, content hash, and finalized actor/time. Add version-owned item and Set tables:

```text
omr_booklet_items
- booklet_version_id, aptitude_area_id, authored_position
- encrypted_content (stem + ordered choices)
- correct_option_code, content_hash

omr_booklet_sets
- booklet_version_id, set_code A-D, generation_seed, order_hash, answer_key_hash

omr_booklet_set_items
- booklet_set_id, booklet_item_id nullable
- aptitude_area_id, area_position, global_position, correct_option_code
```

Stored-question Sets reference source items. Key-only Set rows have no source item and contain only positions and correct answers. Database uniqueness enforces one Set code per Booklet version, contiguous positions are enforced by the application module, and finalized versions are immutable.

Existing `omr_question_booklet_questions` remain read-only historical key projections. Existing Booklet versions and Pairs continue to score unchanged. New capture/session code uses Set rows; no destructive migration rewrites historical evidence.

**Alternative rejected:** represent every Set as an unrelated Booklet version. That leaks Set mechanics into staff identity and cannot express one finalized Booklet containing A/B/C/D.

### 2. Answer Sheet selection establishes the authoring contract

A Booklet draft selects one immutable Answer Sheet version. Its projected aptitude areas, item counts, and option sets define the required authoring groups. When only one compatible version exists it is selected automatically; multiple candidates require explicit choice; none blocks content creation/finalization. Changing the sheet revalidates without deleting content and commits only when every group remains compatible.

**Alternative rejected:** choose the sheet only in the Pair page or Exam Session. That discovers incompatibility after questions and Sets are already prepared.

### 3. Question content uses application encryption and least privilege

`OmrBookletItem` stores stem and ordered choices in one encrypted array cast backed by a `text` column; a separate SHA-256 content hash supports change detection without plaintext search. Controllers never serialize protected content unless `CapabilityAuthorizer` grants the dedicated question-content capability. Logs, audits, detector envelopes, normal seeds, and list projections contain identifiers/counts/hashes only—not plaintext.

Correct options remain in the NEXIAM scoring store because key-only mode already requires them, but they never cross the detector seam. Audit records identify the Booklet/item/action without copying content.

**Alternative rejected:** encrypt each choice in separate rows. It increases persistence surface without improving the current fixed ordered-choice contract.

### 4. Set generation is deterministic whole-item permutation

`GenerateBookletSets` accepts the draft version and requested Set count `2..4`. Set A preserves authored order. B/C/D derive a recorded seed from the Booklet version identity plus Set code and use one deterministic permutation per aptitude area. The stem, choices, correct answer, aptitude ownership, and content hash move together. Global positions are then assigned by Answer Sheet area display order and within-area position; keys derive from those rows.

The action locks the draft, validates exact area coverage/options, replaces only non-finalized generated Sets atomically, rejects duplicate permutations when an alternative exists, recomputes hashes, and audits identities only.

**Alternative rejected:** randomize in the browser. It is non-reproducible, unauditable, and risks key/order divergence.

### 5. Finalization replaces Pair activation for new Booklets

`FinalizeBooklet` locks and revalidates the draft, requires at least one complete Set, freezes the Booklet version, and creates/updates the internal version compatibility record without activating or mutating the Answer Sheet. It never manufactures questions or answers. A later edit uses the existing copy-to-draft pattern and copies items/Sets under a new version.

Legacy `ActivateOmrConfiguration` remains only for historical/diagnostic fixtures and is changed to reject empty Booklets rather than generate cycling answers. Its staff route is removed.

### 6. Set identity is resolved per captured sheet

Add a nullable `booklet_set_id` pin to capture sheets and a finalized Booklet/material selection to Exam Sessions. Exam Session publication snapshots the exact Answer Sheet version, Booklet version, included Set IDs/keys, scoring policy identity, seating profile, and assignments. Each active assignment receives a Set code from the seating pattern. When a sheet is bound to an applicant, analysis/review resolves that assignment's exact Set; a marked/selected mismatch blocks scoring for audited resolution.

Capture batches retain the Answer Sheet and Booklet version pins for batch integrity; scoring reads the sheet-level Set pin. Legacy batches with no Set pin continue using `omr_question_booklet_questions`.

### 7. The UI exposes only the staff workflow

`/setup/exam-materials` contains two destination cards: Current Answer Sheet and Booklets. `/setup/exam-materials/booklets` owns the Booklet list, New Booklet dialog, and mode-aware workspace; `/setup/exam-materials/booklets/{booklet}` opens the same page with that Booklet selected. The Answer Sheet list creates a neutral draft from code and name, then its editor asks once between Sheet Designer and Upload Document. Exam Session edit/publish shows finalized Booklet, inherited Answer Sheet, Sets, and seating profile. Existing `/setup/omr/booklets*` GET routes redirect to the dedicated Booklets routes; mutation routes remain removed.

### 8. Answer Sheet Studio booklet options never expose keys

The canonical Answer Sheet Studio booklet-options request is metadata-only for every actor, including actors who can access key authoring or scoring elsewhere. Its response may describe Booklet identity, ownership, mode, status, and other non-key metadata needed by Studio, but never contains `correct_option_code` or another answer-key representation. Existing authorization and ownership checks still govern which Booklets can appear; this response does not grant access to another owner's draft.

Correct keys remain available only in the existing separate Booklet authoring workspace under its unchanged authorization: `GUIDANCE_BOOKLET_MANAGE` for key-only authoring and `GUIDANCE_BOOKLET_CONTENT` for stored-question plaintext. This decision adds no endpoint or permission, does not reinterpret either capability, and does not expose keys to Xiam.

## Risks / Trade-offs

- **Protected content leaks through projections or logs** → dedicated capability, encrypted cast, allowlisted props, redaction tests, and audit payload tests.
- **Generated order and key diverge** → one transaction/action creates both from the same Set-item rows; hashes cover ordering and key.
- **Tiny aptitude groups cannot produce unique permutations** → keep authored order where mathematically unavoidable and report the affected area; never pretend uniqueness.
- **Finalization races with autosave/generation** → optimistic `lock_version`, row lock, and complete revalidation in one transaction.
- **Historical captures break** → additive schema, nullable Set pins, and explicit legacy scoring fallback; no historical row rewrites.
- **Session scope expands the cut** → reuse existing `PublishExamSession` transaction and room seating profiles; do not create a second publication workflow.
- **Current active OpenSpecs overlap OMR ownership** → this change owns Booklet/Set/session-material behavior; canonical Answer Sheet geometry and scanner evidence remain with their existing changes.

## Migration Plan

1. Add nullable/versioned Booklet authoring fields, item/Set tables, session material snapshot tables, assignment Set pin, and capture-sheet Set pin.
2. Keep existing Booklet/Pairs as legacy-readable; project existing versions as key-only in the new staff view without rewriting them.
3. Implement authoring, generation, finalization, and session snapshot modules behind focused Actions/Form Requests.
4. Cut routes/controllers/pages to Exam Materials and migrate all internal callers.
5. Update capture review/scoring to prefer the exact Set pin and retain legacy fallback.
6. Seed one non-sensitive key-only draft and no plaintext protected questions.
7. Verify focused backend/frontend behavior and browser-run both modes through session publication.

Rollback hides the new routes and stops new session snapshots; additive rows remain. Historical and newly finalized versions are not deleted or downgraded.
