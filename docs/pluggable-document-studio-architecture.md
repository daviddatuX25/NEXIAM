# Pluggable Document Studio — Result Sheet Proving-Ground Plan

**Status:** Active architecture contract for `feature/result-sheet-printing`
**First consumer:** Result Sheet HTML builder
**OMR status:** Frozen, reference-only; migration explicitly deferred

## 1. Architecture decision

Use a **headless interaction kernel with domain-owned adapters**.

- `lib/studio/` owns only generic IDs, rectangles, ordered items, selection, history, commands, viewport math, alignment, and snap guides.
- Result Sheet owns component types, properties, bindings, schema, diagnostics, compilation, persistence, preview, and print behavior.
- OMR keeps its existing studio, physical geometry, native mapping, compiler, qualification, and capture pipeline unchanged.
- Do not extract a generic Svelte visual shell until a second non-OMR consumer proves duplicated structure.
- Do not publish/package the kernel until two consumers pass the same contract suite.

```mermaid
flowchart LR
  Core[Headless studio core\nIDs · rects · history · selection · layers · keymap · viewport]
  RS[Result Sheet consumer\ncomponents · bindings · schema · DomPDF]
  Future[Future non-OMR consumer\ncertificate or roster poster]
  OMR[Existing OMR Studio\nfrozen reference]
  Core --> RS
  Core -. second-consumer proof .-> Future
  OMR -. characterization only .-> Core
```

## 2. Non-negotiable invariants

### Core

1. Pure TypeScript; no Svelte, Laravel, Result Sheet, applicant, score, roster, OMR, QR, bubble, fiducial, raster, capture, or native-mapping imports.
2. Immutable inputs and deterministic outputs.
3. Core never owns the durable document; the consumer does.
4. Selection, pan, zoom, active tool, marquee, and inspector sheet state are transient and never persisted.
5. Every continuous pointer gesture is one transaction: begin from the pre-gesture document, live-update, commit once on release, restore on Escape/cancel.
6. Numeric/text changes coalesce by stable `component + property` key; one user edit equals one Undo step.
7. Layers use the same ordered array compiled by the consumer; no parallel z-index authority.
8. Keyboard commands run only while the editor surface owns focus and ignore inputs, contenteditable, IME composition, and unsafe repeats.

### Result Sheet

1. Existing builder JSON shapes and compiler output remain authoritative.
2. `ResultSheetBuilderSchema` and `ResultSheetBuilderCompiler` remain server decision authorities.
3. HTML preview and print continue through the same compiler/rendering path.
4. Word/ODT copy, upload, analysis, checksum, LibreOffice preview, activation, private storage, print jobs, and release tracking remain separate from HTML Studio interactions.
5. Locked items may be selected and inspected but cannot move, resize, delete, duplicate, align, distribute, or reorder.
6. Fatal diagnostics, stale preview evidence, or optimistic-lock conflict block save/activation without false success.

### OMR freeze

Until an explicit future decision:

- No modifications under OMR Studio, geometry, native bundle, mapping, qualification, inference, or capture paths.
- No attempt to wrap OMR with the generic core.
- No shared type may gain OMR-only fields.
- OMR serves only as behavior evidence for interaction patterns.
- Any future migration requires golden geometry characterization, physical qualification, scanner perturbation tests, and a separate OpenSpec.

## 3. Current maturity and resolved audit blockers

The core modules remain structurally domain-neutral and OMR-frozen. The Result Sheet proving ground has now closed the audited interaction blockers:

1. Real non-passive WheelEvents zoom unconditionally over background and nested components with transformed-frame anchor preservation.
2. Space temporary-pan wins over component/marquee/resize gestures, including when the editor has body focus; keyup, blur, visibility loss, Escape, and pointer cancel restore state.
3. Pointer ownership and gesture cancellation restore document, selection, pan, and tool state.
4. All editor shortcuts are focus-owned and repeat-safe; NumericControl and typography/appearance paths use stable coalescing keys.
5. Visual layer indexes translate explicitly to canonical compiler-array order; locked items are immutable.
6. Responsive chrome uses flow-based toolbar/stage layout, a persistent Components rail/sidebar, a contextual non-modal Inspector dock, breakpoint-safe openers, and no document overflow.
7. Stage 3 uses flex-column PDF containment and safe insets so the real iframe clears fixed assistant chrome at all verified viewports.
8. Activation verification is centralized for builder HTML and Word/ODT, including compiler/PDF evidence and private document checksum integrity.

### Phase 30 closeout note (historical; superseded by the latest reference-led checkpoint below)

Phase 30 closes the centered, adapter-first responsive chrome without changing document or print authority:

- HTML remains `Setup → Design → Verify`; Word/ODT remains `Copy → Upload → Preview`.
- The shell consumes opaque adapter-owned stage descriptors and callbacks. It renders one compact current-stage control centered on mobile and desktop; desktop ordered progress is optional, and no fixed count, numeric neighbor, `current ± 1`, or duplicate generic stepper is assumed.
- The Result Sheet adapter owns the `More` menu source action and `Source & Prompt` slots (`Builder JSON`, `Suite Prompt`, `Component HTML`); the source action is hidden by default. A standalone generic Svelte shell remains unextracted until a second non-OMR consumer proves duplicated structure.
- Components is closed by default on mobile, expands to a full bottom catalog, and dismisses to a compact icon-only rail pinned left; the header opener becomes close while expanded, and the canvas width is unchanged. Pointer or marquee selection contextually opens Inspector; close, Escape, and backdrop preserve selection and restore selected/canvas focus. Layers remains a sibling/context action, with selected rows mirroring canvas highlights through shared selection IDs.
- Final evidence: frontend `npx vitest run` **13 files / 148 tests passed** (three existing ResultSheetStudio `state_referenced_locally` warnings plus the no-Svelte-config notice); `npm run build` passed with one no-Svelte-config informational message plus **199 existing diagnostics** (**187 `state_referenced_locally`, 4 a11y, 3 unused CSS, 5 invalid self-closing tags**); ResultSheet backend **65 tests / 612 assertions passed**; strict OpenSpec closed at **148/148** after the pre-close **140/148** state.
- Browser/runtime gates passed: centered stage context and desktop path, Components closed/sheet/rail/sheet-close at `1024/768/390` with unchanged canvas and left-pinned rail, contextual Inspector and Layers selection/focus behavior, default-hidden More/source action, contained Stage 3 `%PDF-1.7`, light/dark/restored-light theme, no viewport overflow/Nexi obstruction, healthy Compose `app`/`queue`/`scheduler`/`postgres`/`mailpit`/`inference` on app port `18100`, zero tracked OMR diff, and untouched pre-existing untracked `NativeBundles`. Screenshots are transient `/tmp` evidence, not repository assets.

Package publication and generic-shell extraction remain deferred until a second non-OMR consumer passes the same contract suite.
### Latest reference-led chrome maturity checkpoint — final two-state correction

- The Result Sheet remains the first consumer of the headless, domain-neutral core. One host-owned breadcrumb lineup keeps route crumbs followed by ordered `Setup → Design → Verify` stage buttons on the same desktop line; current `Design` has `aria-current`/primary styling and future `Verify` is muted. At `768/390`, the compact current-stage control remains in the same header flow with previous/next controls. The Studio has no stage or source controls, and adapter-owned descriptors remain opaque and callback-driven.
- Components has exactly two states at every viewport: `rail | expanded`. A persistent `56/64px` rail always remains visible; expanded mode is a labeled `224/260px` sidebar, and the sole header toggle is one icon-only `Blocks` button with no visible text, arrow, or X. The palette is always visible: there is no closed/hidden state, bottom sheet, dialog, `aria-modal`, or backdrop. Palette visibility, the canvas rectangle, and body/document scroll remain stable.
- Contextual pointer, keyboard, or completed-marquee selection opens a non-modal complementary Inspector dock; no Deselect control, modal semantics, backdrop, or focus trap exists. Layers `aria-selected` rows mirror canvas `aria-pressed` selection, and close/Escape preserves selection and selected-component focus. Alt-drag cancellation restores selection, keyboard layer locking toggles once, no-op clicks emit nothing, and Nexi safe-area measurement observes DOM swaps.
- Final gates: frontend **14 files / 164 tests passed**; production build **passed** with **1 no-Svelte-config informational message** plus **202 diagnostics** (**188 `state_referenced_locally`, 6 a11y, 3 `css_unused_selector`, 5 invalid self-closing**); ResultSheet backend **65 tests / 612 assertions passed**; both strict OpenSpec checks were valid; `git diff --check` clean.
- Browser/runtime proof passed fresh baselines at `1365×900`, `1280×800`, `1024×768`, `768×1024`, and `390×844`; desktop starts expanded at `1365/1280`, smaller surfaces start in rail, and `rail → expanded → rail` passes at `1024/768/390/1365`. Stage 3 mobile evidence decoded `%PDF-1.7` at `5824` bytes with containment and no overflow. All six Compose services were healthy after one supervised restart; tracked OMR diff is zero; only pre-existing untracked `NativeBundles` remain.
- Latest correction captures are transient `/tmp` browser evidence, not repository assets: `1365×900` expanded Components + host breadcrumb lineup (`/tmp/omp-sshots-156deb65105bbaf7.webp`); `1024×768` persistent rail + host breadcrumb lineup (`/tmp/omp-sshots-156deb9ab81bbaf8.webp`); `768×1024` persistent rail (`/tmp/omp-sshots-156debd2f51bbaf9.webp`) and expanded Components (`/tmp/omp-sshots-156debd34d1bbafa.webp`); `390×844` persistent rail (`/tmp/omp-sshots-156debf2521bbafc.png`) and expanded Components (`/tmp/omp-sshots-156debe6a65bbafb.webp`). The persisted reference image is `openspec/changes/print-quality/evidence/mobile-studio-reference.png`.
- Generic Svelte shell extraction and package publication did not happen here; both remain deferred until a second genuinely non-OMR consumer proves duplicated structure and passes the shared contract suite.

## 4. OMR-like zoom and semantic Studio theme

The Result Sheet proving ground adopts the OMR editor's compact visual intent without copying its fixed layout:

- Wheel over the canvas always zooms around the actual rendered paper-frame point, with normalized pixel/line/page deltas and fine Ctrl/Meta trackpad sensitivity.
- Fit derives scale from the available canvas after responsive panel and assistant safe insets; manual wheel zoom does not feed back into safe-inset measurement.
- Space is a temporary pan modifier, not a persistent tool mutation; pointer boundary crossings do not cancel it, while keyup, blur, visibility loss, Escape, and pointer cancellation do.
- Studio chrome uses semantic `studio-*` tokens for light/dark shell, toolbar, canvas, paper, panels, selection, focus, overlays, warning, and success. Result Sheet print typography and Word source typography remain separate authorities.
- A queued DOCX/ODT preview renders a checksum-pinned private source copy, preventing later template replacement from changing the queued artifact.

### 4.1 Centered stage context and responsive editor chrome

- This cut preserves the current HTML `Setup → Design → Verify` workflow and Word / ODT `Copy → Upload → Preview` workflow; the chrome redesign changes display, not stage order.
- Shared chrome renders one compact current-stage control centered on mobile and desktop. It consumes adapter-provided ordered stage descriptors and callbacks and never assumes a fixed count, numeric neighbors, or `current ± 1`.
- Desktop MAY add ordered progress from the same descriptors; mobile keeps the centered current-stage control primary and does not duplicate it with a generic standalone stepper.
- Components uses exactly two states: `rail | expanded`. Fresh mobile/tablet surfaces start with a persistent `56px` left rail, which remains visible in both states; expanded mode is a labeled `224px` left sidebar, and the header toggles `rail ↔ expanded`. The canvas rectangle stays unchanged; there is no closed/hidden state, palette bottom sheet, dialog, backdrop, or `aria-modal` branch.
- Mobile has no generic Inspector opener. Pointer, keyboard, or completed-marquee selection opens a contextual non-modal `complementary` dock: a bottom dock below the content at smaller widths and a right rail on desktop. Close/Escape preserves selected IDs and focus; Layers remains a sibling/context action with shared selection IDs and highlights.
- The host owns stage workflow: desktop ordered stages render at `1365/1280/1024`, centered current stage renders at `768/390`, and the Studio has no stage or source controls. Adapter descriptors remain opaque (`currentId`/`descriptors`) and callback-driven, without numeric neighbor fields.
- `Source & Prompt` is Result Sheet adapter UI, not generic Studio chrome. The shared shell exposes adapter slots only; future template or placeholder surfaces enter through those slots.
- Adapter seam comes first: do not extract a standalone generic Svelte shell until a second non-OMR consumer proves duplicated structure. Keep the shared core headless and domain-neutral until that proof exists.
- The horizontal Nexi safe-area reservation remains active, Stage 3's real `%PDF-1.7` iframe stays contained, and Result Sheet print-artifact plus Word/ODT source/print styling remain outside semantic Studio chrome tokens.

## 5. Required Result Sheet behavior

### Tools and viewport

- **Select tool (`V`)**: click, Shift-toggle, marquee, drag/resize selection.
- **Pan tool (`H`)**: pointer drag pans regardless of underlying component.
- **Temporary pan (`Space`)**: keydown temporarily activates Pan; Space-drag over background or components pans; keyup/blur/visibility loss/Escape restores the prior tool.
- **Wheel**: wheel anywhere over the canvas zooms around the pointer. Pointer drag—not wheel—is the pan mechanism.
- **Zoom bounds**: clamp to `0.25–3.0`; cursor anchoring uses the transformed paper frame rectangle.
- **Fit (`Mod+0`)**: recompute scale and center from the actual available canvas viewport.

### Selection and mutation

- Blank click clears selection.
- Shift-click toggles.
- Marquee selects intersecting components and visibly renders while active.
- Multi-item movement clamps aggregate bounds and preserves relative offsets.
- Alt-drag duplicates and moves as one transaction; Undo/Escape removes the clone.
- Arrow nudge: `1mm`; Shift+Arrow: `5mm`.
- Align edges/centers and distribute gaps use pure geometry functions.

### Layers

- Visual top-to-bottom stack corresponds deterministically to reverse compiler array order.
- Drag reorder converts visual indexes to document indexes explicitly.
- Provide keyboard/button alternatives: step forward/back and move to front/back.
- Locked selected IDs are filtered from every mutation.
- Persisted visibility and persistent grouping remain deferred.

### Inspector and history

- Paired slider and exact numeric input for geometry, margin, padding, border, font size, line height, and letter spacing.
- Invalid partial input never writes `NaN` or corrupts the document.
- Live edits update canvas; blur/change commits one coalesced history record.
- History depth: 100, labeled, redo cleared on new durable edit, selection/view excluded.

### Stages and conflicts

- HTML Verify requires valid builder/legacy content and current successful production PDF evidence.
- Preview requests use abort + sequence guards; stale responses cannot enable Save.
- `template_conflict` shows reload/recovery UI and never overwrites newer data.
- Word activation verifies source existence, checksum, placeholder analysis, and production PDF before transactionally replacing the active template.

## 6. Implementation sequence

### Phase A — Correct audited interaction failures

1. Replace tool-dependent wheel routing with one non-passive canvas wheel listener that always zooms.
2. Give Space temporary-pan precedence before component/marquee/resize handlers.
3. Add pointer-ID ownership and complete pointercancel/blur/visibility cleanup.
4. Correct paper-frame cursor anchor math.
5. Route all keyboard commands through the shared keymap.
6. Correct visual/document layer-index conversion.
7. Coalesce every inspector property path.

### Phase B — Replace false-positive tests

Rendered Svelte tests must dispatch actual:

- plain, Ctrl, and Meta `WheelEvent` at center/corners/nested components;
- Space keydown → pointer drag over component → Space keyup;
- pointercancel and window blur;
- marquee pointer lifecycle;
- layer drag in the reversed visual list;
- NumericControl invalid/decimal/live/commit lifecycle;
- stage conflict and stale-preview races.

Assertions inspect actual scale, translation, tool, selection, geometry, history, document order, focus, and default prevention.

### Phase C — Stabilization gate

Required before another consumer:

- no open P0/P1 studio findings;
- complete frontend, build, and Result Sheet backend suites pass;
- desktop, tablet, and 390px browser proofs pass using mouse, keyboard, and pointer/touch;
- unchanged builder state produces unchanged compiler output/checksum;
- Word path remains fully operational;
- zero OMR diff;
- two review cycles without state-corruption findings.

### Phase D — Second non-OMR consumer

Choose a small, genuinely different document such as a certificate or roster poster. Reuse only existing interfaces that fit without adding its domain fields. When duplicated Svelte structure is proven, extract the smallest generic shell. Only after this phase may the core receive a versioned package interface.

### Phase E — Future OMR decision

Not part of the current work. Requires explicit approval, separate planning, geometry golden masters, physical/scanner qualification, and rollback strategy.

## 7. Subagent execution contract

Every implementation task must include:

```text
Target: exact owned files and symbols.
Invariant: one durable Result Sheet document owner; server compiler unchanged; OMR forbidden.
Change: one bounded behavior slice, including failure/cancel paths.
Acceptance: rendered behavior plus focused tests that fail on the reported bug.
Validation: skip project-wide commands; integration owner runs them once after merge.
Handoff: exact files, observable evidence, and unresolved risks—never “should work.”
```

Ownership for the immediate correction:

- **Viewport owner:** wheel routing, cursor anchoring, temporary Space pan, pointer cleanup, viewport rendered tests.
- **Command/history owner:** keymap routing and edit coalescing tests.
- **Layers owner:** visual/document index translation, lock filtering, rendered layer tests.
- **Integration owner:** merge boundaries, run all gates once, browser proof, adversarial review, OpenSpec/HANDOFF evidence.

## 8. Definition of package-ready

The studio core is package-ready only when:

1. Two non-OMR consumers use it without domain-specific parameters.
2. Public exports are minimal, documented, and versioned.
3. Consumers pass a shared adapter contract suite.
4. No consumer bypasses core command/history policies.
5. No generic module imports consumer code.
6. A generic Svelte shell has been proven by duplication—not predicted.
7. OMR remains outside until separately approved and qualified.

## 9. Pluggable Component & Capability Trait Contract (Settled Architecture Decisions)

### 9.1 Decision 1 — Hybrid Server-Authoritative Schema Seam

1. **Authority**: The backend PHP domain owns the canonical `DocumentSchema` for each document type (Result Sheet, Admission Slip, Seat Layout). It defines allowed component types, required data bindings, page geometry constraints, and compiler rules.
2. **Inertia Transmission**: Schema rules and default dimensions pass to the client via standard Inertia props (`builderCatalog`, `builderDefaults`, `domainPlaceholders`).
3. **Engine Decoupling**: The frontend Studio core remains a headless interaction and layout engine. It does not hardcode document-specific validation; it maps `component.type` to registered visual renderers and validates constraints against the schema received from the server.
4. **Zero Drift**: DomPDF/PHPWord server-side compilers and client-side Studio editors share the exact same definitions, preventing drift between visual canvas layout and compiled print output.

### 9.2 Decision 2 — Component Trait / Capability Contract (Standardized Physics)

To support components with unique physical behaviors across heterogeneous document types (e.g. Admission Slip QR code, Seat Layout desk grid, Result Sheet score table) without hacky type-checks in the core canvas engine:

1. **Standardized Capability Traits**: Every component definition declares capability traits:
   - `aspectRatio?: 'square' | number | 'free'` — Enforces fixed scaling (e.g. 1:1 for QR codes, 3:4 for applicant photos, free for text blocks).
   - `resizeAxes?: 'both' | 'horizontal' | 'vertical'` — Restricts resize handles (e.g. horizontal-only for dividers and signature lines).
   - `minDimensions?: { w: number, h: number }` / `maxDimensions` — Enforces printable limits in millimeters.
   - `dynamicRows?: boolean` — Flags dynamic collections that require content-fit measurement and printable overflow diagnostics.
2. **Separation of Physics vs Graphics**:
   - The Studio canvas engine enforces only outer physics (bounding box bounds, aspect-ratio locked corner drags, printable margin clamping, snap guides, and Undo/Redo transactions).
   - The component renderer is responsible for drawing its own internal graphics, grids, or tables inside its assigned millimeter frame `(x, y, w, h)`.
3. **Extensibility**: Adding a new document type requires only declaring its component definitions with standard capability traits; zero modifications to the core drag, resize, zoom, or history algorithms are permitted.

### 9.3 Decision 3 — Unified Sample Data & Placeholder Resolution

1. **Canonical Server Sample Context**: Each backend document schema defines a `sampleContext()` dictionary providing realistic test data for all advertised placeholders.
2. **Single Source of Truth**: DomPDF server compilation and client-side Studio canvas rendering consume the exact same sample dictionary passed via Inertia, eliminating visual drift between on-screen design and rendered PDF output.
3. **Universal Binding Resolver**: The Studio core provides a standard text/property resolver `resolveText(template, sampleData, mode)` supporting two switchable preview modes:
   - `sample`: Renders realistic dummy values (e.g. `Maria Clara Santos`, `October 15, 2026`) for visual layout proof.
   - `tags`: Renders exact placeholder syntax (e.g. `{{applicant_name}}`, `{{exam_date}}`) for technical binding verification.
4. **Zero Domain Logic in Engine**: New document builders (Admission Slip, Seat Layout) supply their own domain dictionary from Laravel; the canvas engine requires zero code changes to resolve new data shapes.

### 9.4 Decision 4 — Concurrency, Claim Fencing & Settled Progress Protocol

1. **Lease-Fenced Worker Claim**:
   - High-throughput mass printing processes items concurrently across multiple queue workers.
   - Workers claim queued items atomically within a short database transaction with `lockForUpdate()`, assigning a UUID `claim_token`, a `claimed_at` timestamp, and a 5-minute `claim_expires_at` expiration lease.
   - Lock acquisition order is strictly **parent row (`print_jobs`) then item row (`print_job_items`)** to eliminate deadlock.
   - Stale claims (`status = 'filling'` with expired lease) can be reclaimed by subsequent worker retries or supervisor recovery sweeps without permanent job stalls.
2. **Atomic Settlement Transaction**:
   - Heavy PDF rendering and document filling execute strictly outside database locks.
   - Terminal settlement updates (`ready` / `failed`) are conditional on ownership: `WHERE id = ? AND claim_token = ?`. If zero rows update, the worker detects it lost its lease and exits cleanly without mutating shared files.
   - In the exact same settlement transaction, parent batch progress increments atomically (`UPDATE print_jobs SET progress_done = progress_done + 1 WHERE id = ?`), eliminating count overwrite race conditions.
   - `AssemblePrintJob` records settled progress (`ready + failed`) so partial failures never cause batch progress counters to regress.
3. **Lease-Owned Preview Job Cleanup**:
   - `PreviewResultSheetJob` claims preview jobs under atomic transactions with `claim_token` fencing.
   - `cleanupSources()` is executed only when the worker successfully commits terminal state under its lease, preventing stale workers from unlinking temporary files while active workers are converting them.
   - `result-sheet:prune` purges only strictly terminal preview records (`ready`/`failed` completed > 24 hours ago) and cleans orphaned temporary upload sources without racing active `queued` or `rendering` jobs.

### 9.5 Decision 5 — Monotonic Type-Scoped Component ID Allocator

1. **Elimination of Entropy Jitter**:
   - Previous timestamp (`Date.now()`) and random bytes (`bin2hex(random_bytes(3))`) generated non-deterministic IDs that jittered on every save, reload, or clone, breaking golden snapshot tests and caching.
2. **Pure Two-Pass Allocator**:
   - Backend `ResultSheetBuilderSchema::normalize()` and frontend `allocateComponentId()` implement a pure monotonic type-scoped counter (`header-1`, `text-1`, `score_table-1`).
   - The allocator pre-scans all existing IDs in the document to record `max($ordinal)` per type prefix, then allocates `$max + 1` for missing or duplicate IDs, guaranteeing collision-free, deterministic component identities across reloads and duplication.

### 9.6 Decision 6 — 3-Tier Pluggable Builder Roadmap

The Pluggable Document Studio establishes three distinct architectural tiers:

```mermaid
flowchart TD
  T1[Tier 1: Shared Headless Interaction Core\nCanvas physics · zoom/pan · snap guides · history undo/redo · millimeter layout]
  T2[Tier 2: Universal Base Components\nHeader · Footer · Text · Image/Logo · Divider · Spacer]
  T3A[Tier 3A: Result Sheet Pack\nScore Table · Identity · Recommendations · Counselor Signatures]
  T3B[Tier 3B: Admission Slip Pack\nStudent Photo Box · Verification QR Code · Schedule Matrix]
  T3C[Tier 3C: Seat Layout Pack\nDesk Grid · Room Outline · Door/Board Markers · Seat Labels]

  T1 --> T2
  T2 --> T3A
  T2 --> T3B
  T2 --> T3C
```

- **Result Sheet (Proving Ground)**: Validates the shared core, dual HTML Studio / Word DOCX pipelines, and mass print assembly.
- **Admission Slip**: Plugs in student photo bindings, square QR code traits, and exam schedule tables without modifying core canvas algorithms.
- **Seat Layout Sheet Builder**: Plugs in physical desk grid components, hall dimensions, and seating matrices using the same core interaction and layer modules.
