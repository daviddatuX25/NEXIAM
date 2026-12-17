---
title: 'Simplify secure Booklet authoring'
type: 'feature'
created: '2026-09-10'
status: 'done'
review_loop_iteration: 2
baseline_commit: '796b68827da1aa5d9eb09571aa77519d73644315'
context:
  - 'docs/GREENFIELD-MASTER-REFERENCE.md'
  - 'docs/project-context.md'
  - 'docs/ux-designs/ux-nexiam-2026-09-10/DESIGN.md'
  - 'docs/ux-designs/ux-nexiam-2026-09-10/EXPERIENCE.md'
  - 'openspec/changes/simplify-secure-booklet-authoring/design.md'
  - 'openspec/changes/simplify-secure-booklet-authoring/specs/secure-booklet-authoring/spec.md'
  - 'openspec/changes/simplify-secure-booklet-authoring/specs/exam-materials-workspace/spec.md'
---

<frozen-after-approval reason="human-owned intent — do not modify unless human renegotiates">

## Intent

**Problem:** Exam Materials exposes separate Booklet, Pair, and Exam Kit plumbing while Booklets store only global answer keys. It cannot safely author aptitude-grouped questions, generate deterministic Sets, or pin one exact Set through Exam Session publication and scoring.

**Approach:** Replace the staff workflow with one Answer Sheet-driven Booklet aggregate and workspace. Support protected stored questions or externally authored Set keys, deterministic whole-item shuffling inside aptitude areas, atomic finalization, and session-owned immutable material snapshots.

## Boundaries & Constraints

**Always:** Use the selected immutable Answer Sheet version as the aptitude/count/option contract; keep Set A authored order; move whole question items only within their aptitude; keep A–D choice order unchanged; encrypt question payloads and audit access without plaintext; use `CapabilityAuthorizer`; preserve immutable historical OMR capture pins; leave clickable developer-ready demo data and handoff instructions.

**Ask First:** Any change to the approved two authoring modes, first-release choice-order policy, aptitude boundaries, Set A semantics, authorization split, or destructive migration of historical Pair/capture data.

**Never:** Add staff Pair or Exam Kit management; publish materials from Exam Materials; fabricate questions/keys; log, seed normally, index, or send plaintext question content to OMR; mutate finalized versions; silently delete content after an Answer Sheet change; reintroduce legacy role middleware.

## I/O & Edge-Case Matrix

| Scenario | Input / State | Expected Output / Behavior | Error Handling |
|----------|---------------|----------------------------|----------------|
| Stored questions | Complete aptitude groups | Generate A–D deterministically; preserve item integrity and area boundaries | Name incomplete/undersized aptitude; no partial Sets |
| Key-only | Complete external keys per Set/area | Persist exact positional keys without question content | Block missing, duplicate, or invalid positions/options |
| Finalize | Compatible complete draft and current lock version | Freeze sheet, Sets, hashes, actor, and time | Roll back on stale version or validation failure |
| Publish session | Finalized Booklet and compatible seating profile | Snapshot material and deterministically pin applicant Sets | Block unavailable required Set before state change |
| Capture/score | Bound sheet with exact Set pin | Use that Set's frozen key | Audit and block assignment/observed-Set mismatch |
| Legacy capture | Historical batch without Set pin | Use existing immutable Booklet projection | Never infer a new Set |

</frozen-after-approval>

## Code Map

- `system/app/Assessment/Actions/Omr/SaveAuthoredBookletVersion.php` -- legacy key-only persistence to replace at the authoring seam.
- `system/app/Assessment/Actions/Omr/ActivateOmrConfiguration.php` -- current Pair authority and unsafe empty-key fabrication path.
- `system/app/Assessment/Omr/Queries/ExamMaterialsQuery.php` -- Pair-derived workspace projection to simplify.
- `system/app/Http/Controllers/Setup/OmrConfigurationController.php` -- legacy Booklet/Pair routes and inline validation.
- `system/resources/js/Pages/Setup/ExamMaterials.svelte` -- two-destination Exam Materials overview.
- `system/resources/js/Pages/Setup/Booklets.svelte` -- dedicated Booklet list, create dialog, and selected workspace.
- `system/app/Examination/Actions/PublishExamSession.php` -- owner of material snapshot and Set assignments.
- `system/app/Assessment/Actions/Omr/OmrPinnedSnapshot.php` -- historical capture compatibility boundary.

## Tasks & Acceptance

**Execution:**
- [x] `system/database/migrations`, models -- add aggregate, Set, snapshot, assignment, and capture pins without rewriting history.
- [x] `system/app/Assessment` -- implement protected authoring, import, deterministic generation, finalization, audit, and legacy fallback.
- [x] `system/app/Http`, `system/routes/web.php` -- add Form Requests/workspace endpoints, migrate callers, and retain safe GET redirects only.
- [x] `system/resources/js/Pages/Setup` -- ship the two-card Exam Materials overview, dedicated Booklets surface, and one mode-aware aptitude Booklet workspace; defer Answer Sheet mode choice to its editor.
- [x] `system/app/Examination`, capture/scoring actions -- snapshot finalized materials and resolve the exact sealed Set.
- [x] `system/tests` -- prove authorization/redaction, both modes, deterministic shuffling, concurrency, immutability, legacy compatibility, session pins, and scoring.
- [x] seeds and active handoffs -- provide non-sensitive clickable state, credentials, recreate commands, and URLs.

**Acceptance Criteria:**
- Given a compatible Answer Sheet, staff can create either Booklet mode, complete aptitude-owned content, preview Sets, and finalize without Pair/Exam Kit steps.
- Given protected stored questions, unauthorized projections/logs/audits/capture payloads contain no plaintext.
- Given the same complete draft, Set generation is idempotent and every whole item remains in its aptitude with unchanged choices.
- Given a published session, every active assignment and captured sheet resolves to one frozen Set key; mismatches stop scoring.
- Given historical capture data, existing immutable Booklet scoring remains usable.

## Spec Change Log

- 2026-09-10: Implemented the approved aggregate, completed focused verification, and closed the review loop. Parallel review workers were unavailable because their model usage limits were exhausted; the main implementation audit caught and fixed protected-content checks on Set generation/finalization/copy and changed scoring to consume the immutable session Set snapshot.

## Design Notes

The Booklet version is the aggregate root. `omr_booklet_items` owns encrypted authored content; `omr_booklet_sets` and ordered Set items own immutable positional keys. Finalization is the compatibility boundary for new work. Exam Session publication—not staff Pair CRUD—creates the operational snapshot. Full schema, state transitions, security boundaries, risks, and migration strategy live in `design.md`; executable requirement scenarios live in `specs/`; ordered implementation slices live in `tasks.md`.

## Suggested Review Order

1. `system/app/Assessment/Actions/Omr` — authoring modes, deterministic Set generation, protected-content authorization, finalization, and copy-to-draft.
2. `system/app/Examination/Actions/PublishExamSession.php` and `system/app/Assessment/Omr/Review/GradingOmrEffectiveAnswerProjector.php` — immutable material snapshot, assignment Set pins, and scoring key resolution.
3. `system/resources/js/Pages/Setup/ExamMaterials.svelte` — unified workflow, Answer Sheet selection, protected editor, bounded key import, finalization, and responsive behavior.
4. `system/tests/Feature/Setup/SecureBookletAuthoringTest.php` and `system/tests/Feature/Assessment/OmrEffectiveAnswerProjectionTest.php` — core behavioral evidence.

## Verification

**Commands:**
- `php artisan test --compact <focused files/filters>` -- all changed contracts pass in Compose.
- `npm test -- <focused files>` -- Booklet interaction contracts pass.
- `vendor/bin/pint --dirty --format agent` -- changed PHP follows project style.
- `npm run build` -- Svelte/TypeScript production bundle succeeds.
- `openspec validate simplify-secure-booklet-authoring --strict` -- planning artifacts remain coherent.

**Manual checks:**
- Browser-prove both modes, Answer Sheet matching, aptitude authoring/import, Set preview/finalization, session publication, Set assignment, responsive layout, and keyboard-accessible dialogs.
