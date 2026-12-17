# OMR Shared Workbench — Unified Design Thinking & Phased Execution Plan

**Founder correction (2026-10-19):** The production `Assessment/Omr/Capture.svelte` layout is now explicitly frozen. Its current camera, controls, queue, evidence review and responsive presentation take precedence over the redesign blueprints below. Preserve that UI while sharing actual capture/batch mechanics with Mock; do not implement the full-viewport replacement as a cleanup. Current authority: `omr-dual-mode-and-flexible-paper-lifecycle` task10 and its founder-locked design amendment.

**Document Status:** DRAFT FOR FOUNDER DECISION  
**Target Milestone:** Greenfield OMR Scoring & Scanner Modernization  
**Owning Change:** `openspec/changes/omr-dual-mode-and-flexible-paper-lifecycle/`  
**Reference Design:** ASCII Specifications & Live Browser Audit (`local://omr-scoring-ui-architecture-audit.md`)  

---

## 1. Executive Summary & Core Paradigm

This document formalizes the unified architecture, interaction design, and phased execution plan for the shared OMR Scanner & Review Workbench across **Desktop (`1440×900`)** and **Mobile (`390×844`)**.

### The Core Unification Rule:
**OMR Test (`Setup/OmrTest.svelte`) and Production OMR Scoring (`Assessment/Omr/Capture.svelte`) share 100% identical camera, queue, triage, and Stage 3 evidence review components.**
- **The only difference**: OMR Test has a prior setup stage (selecting Answer Sheet + Booklet + Set A). 
- Once inside the scanner and review workflows, **zero competing components exist**. Both routes render the exact same `OmrWorkbench` stack.

---

## 2. Component Architecture & System Hierarchy

```mermaid
flowchart TB
    subgraph Routes["Page-Level Wrappers (Route Context Only)"]
        OmrTestRoute["/setup/exam-materials/omr-test<br/>(Setup/OmrTest.svelte)<br/>Pre-Run Material Setup"]
        OmrScoringRoute["/grading/sessions/{id}/omr<br/>(Assessment/Omr/Capture.svelte)<br/>Live Exam Session & Batch"]
    end

    subgraph SharedCore["UNIFIED CORE: OmrWorkbench.svelte"]
        Header["OmrWorkbenchHeader.svelte<br/>(1 Global Application Bar: Session · Status · Settings)"]
        
        subgraph StageView["Center Stage (Exclusive Mode Switching)"]
            CameraStage["CAMERA STAGE<br/>(OmrCameraDeck.svelte)<br/>• Edge-to-Edge Viewfinder<br/>• Dead-Center Shutter<br/>• Floating Mode Pill<br/>• Top-Right Progress Pill<br/>• Tools Popover [ ⋯ ]"]
            
            ReviewStage["EVIDENCE THEATER<br/>(OmrEvidenceStage.svelte)<br/>• Identity Credentials Bar<br/>• Stage 3 SVG Paper Canvas<br/>  (Pinch/Wheel Zoom · Clickable Bubbles)<br/>• Focused Item Inspector Drawer<br/>• Bottom Batch Filmstrip Reel"]
            
            TriageStage["RAPID TRIAGE GRID<br/>(OmrRapidTriageGrid.svelte)<br/>• Multi-Sheet Card Grid<br/>• 1-Click Mark / ID Overrides<br/>• Batch Commit"]
        end
        
        QueueComponent["UNIVERSAL BATCH QUEUE<br/>(OmrBatchQueue.svelte)<br/>• Desktop: Centered Modal Dialog<br/>• Mobile: Native Slide-Up Bottom Drawer"]
    end

    OmrTestRoute --> SharedCore
    OmrScoringRoute --> SharedCore
```

---

## 3. The 8 Approved Screen Blueprints & Interactions

### Screen 1: Desktop Live Camera Stage (`1440×900`)
- **Viewport Layout**: Full 100% width and height of the main stage. The obsolete `.omr-workspace.split-mode` inner grid is deleted, eliminating the 35% black negative void completely.
- **Top Bar**: Exactly 1 application header (`OmrWorkbenchHeader.svelte`). No stacked duplicate topbars.
- **Top-Right Ingestion Pill**: `[ Ingesting: 12/50 · 1 Flagged ]` with an animated circular progress indicator. Clicking opens the Queue Modal.
- **Floating Mode Pill**: `[ Manual | Auto | ● Batch ]` floats translucently inside the bottom of the viewfinder.
- **Dead-Center Circular Shutter**: A prominent 64px button `(( CameraIcon ))` centered directly below the paper quad.
- **Tools Menu (`MoreVertical` icon)**: Translucent button holding secondary actions: Voice Cues toggle, In-Frame QR Trigger toggle, Switch Camera Device, and Upload Image File.

### Screen 2: Desktop Batch Queue & Progress Modal
- **Trigger**: Click top-right progress pill or press `Q` shortcut.
- **Presentation**: Clean centered modal dialog (`max-w-2xl bg-card border-border shadow-2xl`).
- **Content**:
  - Overall progress bar (`24% Complete · 1 Flagged`).
  - Filter tabs: `All (12) | Needs Review (1) | Clean (11)`.
  - Sheet list sorted by attention needed: flagged sheets appear first with clear issue badges (`Q14 Ambiguous bubble`, `Unresolved Examinee ID`).
  - Action buttons: `[ Open Rapid Triage Grid ]` and `[ Commit & Finalize Batch ]`.

### Screen 3: Desktop Interactive Paper Evidence Theater
- **Trigger**: Click any sheet in the queue, click `[ Review Sheet ]`, or tap `Next needs review`.
- **Center Stage**:
  - **Top Identity Credentials Bar**: Prominently shows the physical handwritten **Applicant Number write-in crop** with recognized digit boxes, the candidate name crop, Answer Sheet serial number, and Exam Session.
  - **Main Canvas (`OmrSheetEvidenceCanvas.svelte`)**: High-resolution interactive SVG vector sheet with smooth mouse-wheel zoom, drag-to-pan, and double-click to fit. Bubbles glow green (matched), amber (ambiguous), or gray (unshaded).
  - **Click-to-Inspect**: Clicking ANY bubble on the sheet highlights it and immediately loads its crop in the side inspector.
- **Right Item Decision Drawer**:
  - Displays high-res crop zoom, machine density metrics (`B: 64% vs C: 48%`), 1-click decision buttons (`A | B | C | D | Void`), and reason dropdown. Zero text collisions.
- **Bottom Batch Filmstrip**:
  - Floating pill bar at the bottom: `[ ◄ Prev ] [#1 ✓] [#2 ✓] [● #4 ⚠️] [#5 ✓] [ Next ► ]`. Allows flipping through sheets with keyboard arrow keys (`← / →`) without returning to camera.

### Screen 4: Desktop Rapid Triage Grid
- **Trigger**: Click `[ Open Rapid Triage Grid ]` in the queue modal.
- **Presentation**: Responsive 2-column or 3-column dense card grid.
- **Purpose**: High-speed batch clearing of all ambiguous bubbles and unverified IDs across the stack in seconds.
- **Card Content**: Cropped problem area (e.g. Q14 smudge, handwritten ID digit) + candidate matches + 1-click override buttons (`[ B (Keep) ]` → `[ Confirm Decision ✓ ]`).

### Screen 5: Mobile Camera Viewfinder (`390×844`)
- **Native Camera Experience**: 100% full-screen camera feed.
- **Thumb Zone**: Large dead-center shutter button `(( CameraIcon ))` in the natural thumb rest zone.
- **Floating Mode Pill**: `[ Manual | ● Auto | Batch ]` floating directly above the shutter.
- **Bottom-Left Badge `[ LayersIcon 12 (1⚠️) ]`**: Shows last scanned thumbnail + badge; tapping slides up the Queue Drawer.

### Screen 6: Mobile Slide-Up Batch Queue Drawer
- **Presentation**: Apple-style native slide-up bottom sheet with swipe-down drag handle.
- **Content**: Progress bar, sheet list, and 1-tap navigation to Paper Review.

### Screen 7: Mobile Full-Screen Interactive Paper Review
- **Paper Canvas**: 100% width and height with native touch **pinch-to-zoom** and **drag-to-pan**.
- **Student Credentials Pill**: Floating translucent pill at top: `[ UserIcon Juan Dela Cruz · ID: 2026-0841 ]`.
- **Slide-Up Bottom Decision Sheet**: Tapping any bubble on the paper slides up the decision sheet with crop zoom, thumb buttons `[ A ] [● B] [ C ] [ D ]`, and `[ Save & Next Flagged → ]`.
- **Bottom Filmstrip**: `◄ Prev Sheet [ 4⚠️ / 12 ] Next ►`.

### Screen 8: Mobile Remote Stand Camera Node
- **Purpose**: Phone mounted on an overhead stand acting as a pure wireless camera sensor node for a laptop workbench.
- **Screen WakeLock**: Uses `navigator.wakeLock.request('screen')` on mount to prevent display timeout or locking.
- **OLED Low-Power Dim Mode**: Optional black screen mode to keep the phone sensor cool during 300-sheet batches.
- **Hands-Free In-Frame QR Commands**: Detects physical `CAPTURE` and `REDO_LAST` cards.

---

## 4. Design System & Iconography Guidelines

### Icon Guidelines (STRICT: NO RAW EMOJIS):
Replace all unicode emojis with clean SVG icons from `lucide-svelte`:
| Purpose | Lucide Icon Symbol | Component Name |
| :--- | :--- | :--- |
| Camera / Shutter | `Camera` | `import { Camera } from 'lucide-svelte'` |
| Redo Last Page | `RotateCcw` | `import { RotateCcw } from 'lucide-svelte'` |
| Secondary Tools | `MoreVertical` | `import { MoreVertical } from 'lucide-svelte'` |
| Queue / Filmstrip | `Layers` | `import { Layers } from 'lucide-svelte'` |
| Settings | `Settings` | `import { Settings } from 'lucide-svelte'` |
| Zoom In / Out / Fit | `ZoomIn`, `ZoomOut`, `Maximize2` | `import { ZoomIn, ZoomOut, Maximize2 } from 'lucide-svelte'` |
| Pan Mode | `Hand` | `import { Hand } from 'lucide-svelte'` |
| Success / Clean | `CheckCircle2` | `import { CheckCircle2 } from 'lucide-svelte'` |
| Flagged / Warning | `AlertTriangle` | `import { AlertTriangle } from 'lucide-svelte'` |
| Voice Cues | `Volume2`, `VolumeX` | `import { Volume2, VolumeX } from 'lucide-svelte'` |
| QR Trigger | `QrCode` | `import { QrCode } from 'lucide-svelte'` |
| Student / User | `User` | `import { User } from 'lucide-svelte'` |

### Semantic Theme Tokens:
- **Surfaces**: `bg-background`, `bg-card`, `bg-muted`
- **Text**: `text-foreground`, `text-muted-foreground`
- **Borders**: `border-border`, `border-input`
- **Pills & Overlays**: `bg-black/60 backdrop-blur-md text-white border-white/20`
- **Status Colors**: Success `text-emerald-500 bg-emerald-500/10`, Warning `text-amber-500 bg-amber-500/10`, Destructive `text-rose-500 bg-rose-500/10`

---

## 5. File Inventory & Refactoring Boundaries

```
system/resources/js/
├── Components/Omr/
│   ├── Workbench/
│   │   ├── OmrWorkbench.svelte             # REFACTOR: Single shell, stage-swapper (Camera/Review/Triage)
│   │   ├── OmrWorkbenchHeader.svelte       # REFACTOR: Exactly 1 topbar, responsive mobile title
│   │   ├── OmrCameraDeck.svelte            # REFACTOR: Centered shutter, floating mode pill, top-right pill
│   │   ├── OmrBatchQueueModal.svelte       # NEW: Centered modal on Desktop, Slide-Up drawer on Mobile
│   │   ├── OmrRapidTriageGrid.svelte       # NEW: Responsive multi-sheet crop decision grid
│   │   ├── OmrEvidenceStage.svelte         # NEW: Unifies Stage 3 Canvas + Identity Bar + Item Drawer
│   │   ├── OmrCaptureStage.svelte          # RETIRE: Obsolete plain <img> viewer replaced by OmrEvidenceStage
│   │   └── OmrReviewStage.svelte           # RETIRE: Squeezed 3-header rail replaced by OmrEvidenceStage
│   └── Diagnostics/
│       ├── OmrDiagnosticEvidencePanel.svelte # REUSE: Clean item decision editor & ticket
│       └── OmrSheetEvidenceCanvas.svelte     # REUSE: Interactive SVG engine (zoom/pan/bubble-click)
└── Pages/
    ├── Setup/OmrTest.svelte                # REFACTOR: Prior setup card -> delegates to OmrWorkbench
    └── Assessment/Omr/
        ├── Capture.svelte                  # REFACTOR: Deletes obsolete split grid -> delegates to OmrWorkbench
        └── CameraSensor.svelte             # STAND NODE: WakeLock, OLED dim mode, auto-upload
```

---

## 6. Phased Implementation Roadmap

### Phase 1: Clean Shell & Centered Camera Viewport
- Remove `.omr-workspace.split-mode` and obsolete second grid track in `Capture.svelte` (eliminates 35% black void).
- Consolidate to **one** `OmrWorkbenchHeader.svelte` (eliminates stacked double topbars).
- In `OmrCameraDeck.svelte`: center the shutter button `(( 📷 ))`, render the floating translucent mode pill `[ Manual | Auto | Batch ]`, and add the top-right `[ ⏳ Ingesting: X/Y · Z⚠️ ]` progress pill.
- Replace raw emojis with Lucide SVG icons.

### Phase 2: Full Stage 3 Interactive Paper Theater in Scoring
- Create `OmrEvidenceStage.svelte` mounting `OmrSheetEvidenceCanvas.svelte` as the 100% center stage in Review mode.
- Mount the **Identity Credentials Bar** (handwritten Examinee ID crop + Name crop) directly above the paper.
- Connect interactive bubble clicks on the SVG paper to the side Item Decision Drawer (`onViewChange`).
- Mount the compact **Bottom Filmstrip Reel** (`◄ Prev | Next ►`) for keyboard-driven sheet switching.
- Retire the plain `<img>` viewer in `OmrCaptureStage.svelte`.

### Phase 3: Universal Responsive Queue (Modal vs. Mobile Bottom Sheet)
- Create `OmrBatchQueueModal.svelte`:
  - On Desktop (`>= 1024px`): renders as a centered modal dialog.
  - On Mobile (`< 1024px`): renders as an Apple-style native slide-up bottom sheet drawer with drag handle.
- Wire opening triggers to the top-right progress pill and the bottom-left thumbnail badge.

### Phase 4: Rapid Triage Grid & Mobile Optimization
- Create `OmrRapidTriageGrid.svelte` for high-speed multi-sheet clearing of ambiguous bubbles and unverified IDs.
- Implement mobile full-screen tab switching (`Camera` | `Paper Review` | `Queue Drawer`).

### Phase 5: Remote Stand Camera Node & In-Frame QR Triggers
- Implement `navigator.wakeLock` screen protection in `CameraSensor.svelte`.
- Add OLED low-power dim screen toggle.
- Finalize pairing token channel and simulated/real in-frame command QR cards.

---

## 7. Open Founder Decisions & Tradeoffs

The following items are framed for explicit founder choice:

### Decision 1: Rapid Triage Grid Launch Point
- **Option A (Recommended)**: Accessible via a prominent button inside the Queue Modal/Drawer (`[ ⚡ Open Rapid Triage Grid (4⚠️) ]`). Keeps the camera stage clean.
- **Option B**: Accessible as an explicit 4th tab in the top header (`[ 📷 Camera | 📄 Review | ⚡ Rapid Triage | 📋 Queue ]`).

### Decision 2: In-Frame Command QR Cards Workflow
- **Option A (Simulated / Staged First)**: Build the full UI/UX and keyboard shortcuts first; keep QR trigger detection optional behind `[ ⋯ ]` tools popover.
- **Option B (Full Cutover Now)**: Wire the worker-based BarcodeDetector immediately alongside the UI build.

---

**Next Action:** Founder review and approval of this plan to begin **Phase 1: Clean Shell & Centered Camera Viewport**.
