---
title: Modular Studio Core with Result Sheet First Consumer
type: feature
created: 2026-08-24
status: completed
baseline_commit: d130e886c2bb9d19ce64730797c2827442316c27
review_loop_iteration: 0
context:
  - docs/pluggable-document-studio-architecture.md
  - openspec/changes/print-quality/design.md
  - openspec/changes/print-quality/specs/print-quality/spec.md
---

<frozen-after-approval reason="human-approved proving-ground strategy; OMR migration deferred">

## Intent

**Problem:** The Result Sheet HTML builder has strong domain rendering and a good inspector, but its interaction model is incomplete: single selection, shallow layers, non-transactional history, global shortcuts, and inconsistent exact-value controls. Reusing the OMR page directly would couple domains and risk both systems.

**Approach:** Build a headless, domain-neutral studio interaction core and prove it only through Result Sheet. Keep the Result Sheet schema/compiler authoritative and leave every OMR file untouched. Extract a generic Svelte shell only after a second adapter proves duplicated UI structure.

## Boundaries & Constraints

**Always:** Preserve current builder JSON and compiled PDF behavior; one durable document owner; pure core modules operate on generic IDs/rectangles/ordered items; one undo entry per pointer gesture; text and numeric edits coalesce by property; selection/pan/zoom remain transient; shortcuts require editor focus and ignore inputs, contenteditable, IME, and unsafe repeats; pointer/touch parity; server diagnostics and optimistic locking remain authoritative.

**Ask First:** New persisted schema fields; a new dependency; changing compiler output, paper dimensions, component defaults, or save routes; extracting a generic visual shell; any OMR migration.

**Never:** Modify OMR code; import bubbles, fiducials, QR, raster, capture, native mapping, applicants, scores, or roster fields into studio core; introduce Fabric/Konva or a second document model/compiler; add compatibility shims; persist UI selection/view state.

## I/O & Edge-Case Matrix

| Scenario | Input / State | Expected Behavior | Error Handling |
|---|---|---|---|
| Multi-select | Shift-click or marquee intersects unlocked/locked items | Stable selection set and primary target; group move preserves offsets | Locked items may be selected but not mutated |
| Pointer gesture | Drag/resize with capture; Shift axis lock; Alt duplicate | Live preview, clamped mm geometry, exactly one history transaction | Escape/pointer-cancel restores pre-gesture state |
| Numeric edit | Slider scrub or exact decimal input | Live bounded value; one coalesced history entry on change/blur | Invalid/out-of-range value reports inline and does not corrupt document |
| Shortcut | Editor focused vs text control/IME | Commands act only in editor scope | Browser/text behavior wins outside scope |
| Stage advance | Fatal client/server diagnostics or stale lock | Verify/save blocked with focused summary | Conflict offers reload; no fake success |

</frozen-after-approval>

## Code Map

- `system/resources/js/lib/studio/` — pure history, selection, layer, keymap, geometry, and command modules.
- `system/resources/js/Components/studio/NumericControl.svelte` — paired accessible slider/exact input primitive.
- `system/resources/js/Components/ResultSheet/ResultSheetStudio.svelte` — first consumer and document-state owner.
- `system/resources/js/Components/ResultSheet/ResultSheetLayersPanel.svelte` — ordered layer list and batch commands.
- `system/resources/js/Components/ResultSheet/ResultSheetShortcutHelp.svelte` — discoverable platform-aware command map.
- `system/resources/js/Components/ResultSheet/ResultSheetTemplateEditor.svelte` — stage gates, preview, and conflict recovery.
- `system/app/ResultSheet/Builder/*` — unchanged server schema/compiler authority.

## Tasks & Acceptance

**Execution:**
- [x] Implement pure core modules and unit tests: bounded 100-step labeled history with 400ms coalescing; Set selection/primary target; stable multi-item layer operations; focus-safe keymap; mm geometry, marquee, alignment, and snap-guide math.
- [x] Add `NumericControl` to the UI kit and use it for geometry, page margin, padding, border radius/width, font size, line height, and letter spacing without changing stored value shapes.
- [x] Integrate Shift-click, blank-click clear, marquee, select-all, group move/nudge, Shift axis-lock, Alt-drag duplicate, batch duplicate/delete/lock, edge alignment, and visible snap guides.
- [x] Add full Layers panel: stable drag reorder plus keyboard/button step/front/back actions and lock state; do not add persisted visibility or groups.
- [x] Replace local history/key handling with core modules; support Undo/Redo, Duplicate, Delete, Select All, nudge 1mm/Shift 5mm, layer commands, Escape cancel/clear, and shortcut help.
- [x] Harden HTML diagnostic preflight, preview readiness, optimistic-conflict recovery, current-stage semantics, focus movement, and live announcements.
- [x] Preserve HTML/DOCX pipelines and prove no OMR path changed.

**Acceptance Criteria:**
- Given one or many selected components, when any pointer, keyboard, layer, alignment, lock, or numeric command runs, then the canonical builder document changes deterministically and Undo/Redo restores the exact previous/next document in one logical step.
- Given focus in an input/contenteditable or an active IME composition, when editor shortcuts are pressed, then native editing behavior is untouched.
- Given fatal diagnostics, stale lock state, or unavailable PDF evidence, when staff advance or save, then the operation is blocked with actionable focus and no success claim.
- Given unchanged builder state, when preview/print runs, then compiler output/checksum remains unchanged; Word/ODT analysis and queued LibreOffice preview remain operational; OMR files have zero diff.

## Design Notes

The first consumer proves headless modules, not a speculative universal shell. Result Sheet keeps component registry, rendering, bindings, diagnostics, and persistence. Persistent grouping, layer visibility, clipboard serialization, multi-page documents, generic adapter UI slots, and OMR migration are deferred until a second real consumer establishes those seams.

## Verification

- `npm run test -- --run studio` — pure core and Result Sheet interaction contracts pass.
- `npm run build` — Svelte production build passes.
- `php artisan test tests/Feature/ResultSheet` — all Result Sheet backend contracts pass.
- Browser: desktop and 390px; mouse/touch/keyboard; multi-select, marquee, layer reorder/lock, coalesced history, exact controls, diagnostics/conflict, and real PDF iframe.
- `openspec validate print-quality --strict && git diff --check` — planning and whitespace gates pass.
