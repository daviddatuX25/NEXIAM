# NEXIAM Dynamic Pipeline Flowchart & Navigation Compass Architecture

**Status:** PARKED / PROSPECTIVE ARCHITECTURE (Brainstorming & Design Phase)  
**Date:** 2026-10-07  
**Context:** Solves staff navigation disorientation across the 7-stage admissions lifecycle by introducing a dynamic, clickable process graph into walkthroughs, top-level navigation, and future Xiam grounding.

---

## 1. Problem Statement

Staff encounter friction navigating across complex cross-office workflows. While Kuya Xiam walkthroughs (`XiamNpcDialog.svelte`) provide conversational instruction, they rely exclusively on text dialogue without spatial orientation. Staff lack visual clarity on:
1. Where they are within the complete 7-stage university lifecycle.
2. What page-specific micro-steps must be completed.
3. Why certain actions (e.g., *Publish Exam Session* or *Finalize Scores*) are locked by institutional business gates.

---

## 2. Core Architectural Decisions

1. **Native Svelte 5 + Tailwind 4 (Zero-Library Dependency):**
   - Reject heavy canvas/node engines (`@xyflow/svelte`, Cytoscape, D3) to prevent bundle weight and Svelte 5 rune / Tailwind 4 layout conflicts.
   - Nodes are native interactive Svelte elements (`<button>`) leveraging Inertia `router.visit()` for instant navigation.
   - Dynamic stage highlighting is reactively derived from Inertia `$page.url`.

2. **Single Source of Truth (SSOT) Topology Schema:**
   - Define stages, gates, routes, and sub-steps in a central versioned schema (`system/resources/js/lib/pipeline/topology.ts`).
   - Any future changes to terminology (e.g., renaming *Consultation* to *Advising*) or workflow sequence are configured once and immediately propagate to the UI, walkthroughs, and Xiam.

3. **Future-Proof Xiam AI Grounding Seam:**
   - Topology schema mirrors to a backend read query (`GetPipelineStageStatusQuery.php`).
   - Exposed via `AssistantToolGateway` as a typed read tool (`pipeline.stage_status@1`).
   - Xiam inspects active stage and gate predicates to answer questions (e.g., *"Why is publishing locked?"*) using the exact same invariants shown in the UI.

4. **Academic Manuscript Dual-Use Parity:**
   - Keep Mermaid.js integration for generating high-resolution, static 300 DPI vector plates (Figures 3.1, 3.2, and Appendix O) for thesis defense and evaluation panels.

---

## 3. UI/UX Wireframe Specifications

### A. Walkthrough Dialog Micro-Compass (`XiamNpcDialog.svelte`)
```text
┌────────────────────────────────────────────────────────────────────────────────────────┐
│ 🗺️ ADMISSION CYCLE ROADMAP                                                Step 2 of 4 ✕│
├────────────────────────────────────────────────────────────────────────────────────────┤
│  [1. Setup] ──► [2. Apply] ──► [3. Schedule] ──► [4. Exam Day] ──► [5. Scoring]...     │
│     ✔ Done         ✔ Done       📍 YOU ARE HERE      ⚡ Next up          (Upcoming)    │
├────────────────────────────────────────────────────────────────────────────────────────┤
│  THIS PAGE'S WORKFLOW:                                                                 │
│   ┌────────────────────┐     ┌────────────────────┐     ┌────────────────────┐         │
│   │ 1. Pick Room & Cap │ ──► │ 2. Match Applicants│ ──► │ 3. Publish & Issue │         │
│   └────────────────────┘     └────────────────────┘     └────────────────────┘         │
│         [✔ DONE]                 [📍 CURRENT STEP]          [🔒 LOCKED]                │
│       35 seats set             Auto-grouped by strand     Needs applicants first       │
├────────────────────────────────────────────────────────────────────────────────────────┤
│    (\_/)   KUYA XIAM:                                                                  │
│   ( •_•)   "Step 3 is locked until applicants are distributed to seats.                │
│   / >👍    Click 'Auto-distribute' below to finish Step 2."                            │
│  [◄ Previous Step]                                                    [Next Step ►]    │
└────────────────────────────────────────────────────────────────────────────────────────┘
```

### B. Global Header Compass (Full-Screen Airport Map Modal)
- Accessible via a `Compass` icon on the persistent top navigation bar.
- Shows all 7 stages:
  1. **Setup & Governance** (`/setup/dashboard`)
  2. **Application Intake** (`/admissions/applications`)
  3. **Exam Scheduling** (`/examination/sessions`)
  4. **Examination Day** (`/examination/monitoring`)
  5. **Result Scoring & OMR** (`/assessment/grading`)
  6. **Guidance Consultation** (`/consultation/dashboard`)
  7. **Registrar Clearance** (`/registrar/enrollment-eligibility`)
- Displays live status: Completed (green check), Active (pulsing ring), Blocked (lock icon with 1-sentence plain rule).

### C. Unified 4-Pillar Setup Checklist
- Unifies fragmented setup routes into a linear sequence:
  1. *Academic Year & Term* ➔ 2. *Degree Programs & Quotas* ➔ 3. *Test Booklets & Keys* ➔ 4. *Pass Scores & Norms* ➔ *Admissions Authorization*.

---

## 4. Data Contract Definition

```ts
export interface PipelineGate {
  readonly id: string;
  readonly label: string;
  readonly plainRule: string;
  readonly predicateKey: string;
}

export interface PipelineSubStep {
  readonly id: string;
  readonly stepNumber: number;
  readonly title: string;
  readonly description: string;
  readonly lockedUntilGate?: string;
  readonly targetElement?: string;
}

export interface PipelineStageNode {
  readonly id: string;
  readonly stageNumber: number;
  readonly version: string;
  readonly title: string;
  readonly subtitle: string;
  readonly office: 'Admin' | 'Registrar' | 'Guidance' | 'Testing';
  readonly route: string;
  readonly gateToNext?: PipelineGate;
  readonly subSteps?: readonly PipelineSubStep[];
}
```

---

## 5. Next Steps When Ready to Implement

1. Propose an OpenSpec change (e.g. `openspec/changes/interactive-pipeline-compass-and-navigation-graph/`).
2. Implement `system/resources/js/lib/pipeline/topology.ts`.
3. Build the presentation components (`PipelineCompassModal.svelte`, `PipelineStageStrip.svelte`).
4. Mount the strip in `XiamNpcDialog.svelte` and the Compass trigger in `StaffLayout.svelte`.
5. Expose `pipeline.stage_status@1` in `AssistantToolCatalog.php` when connecting Xiam.
