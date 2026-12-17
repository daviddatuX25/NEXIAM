# NEXIAM Visual Design System Specification (DESIGN.md)

**Aesthetic Standard:** ISPSC Tagudin Red–Green `60-30-10` Heritage Architecture (Light & Dark Modes)  
**Approved Reference Prototype:** [nexiam-design-prototype.html](file:///home/user/Projects/NEXIAM-unified-candidate/docs/prototypes/nexiam-design-prototype.html)  
**Governing Contract:** `GF-22 User Experience & Interface State Contract`

---

## 1. Core Design Principles

### 1.1 Split-Temperature Red–Green Heritage Pairing (`60-30-10`)
* **60% Mineral Stone Ground & Opaque Elevated Surfaces:** Light canvas `#f6f6f3` and Dark canvas `#0d1110`, paired with 100% opaque `--card-solid` (`#ffffff` / `#141a18`) containers. Mineral stone separation prevents red and green hues from optically vibrating edge-to-edge, and opaque cards guarantee form and table copy never fades into the background.
* **30% Botanical Pine Structural Authority (`#132b23` / `#116847` light, `#17342a` / `#29a374` dark):** Cool forest pine anchors page headers, step chips, verified/completed statuses, and program placement progress.
* **10% Garnet Crimson Primary Signal (`#8d1b2e` light, `#cc3d55` dark):** Blue-undertone heritage crimson leads primary CTAs, active navigation rails, focus rings, and 1st-choice demand indicators, kept visually distinct from burnt-vermilion validation errors (`#b83218`).

### 1.2 Architectural Coordinate Grid Backdrop
* [InstitutionalBackdrop.svelte](file:///home/user/Projects/NEXIAM-unified-candidate/system/resources/js/Components/kit/InstitutionalBackdrop.svelte) replaces heavy campus photography watermarks with a GPU-composited Pine/Crimson architectural lattice (`128px` major / `32px` minor grid + masked edge fade + `prefers-reduced-motion: reduce` safe).

### 1.3 Typography Hierarchy
* **Display & Section Headings (`--font-display`):** `Manrope` (`600–800`), `-0.025em` tracking, balanced wrapping.
* **UI, Forms & Tables (`--font-sans`):** `Public Sans` (`400–700`) tuned for high legibility on Philippine PSGC addresses and verification queues.
* **Metrics, Quotas & Registry Codes (`--font-mono`):** `IBM Plex Mono` with `tabular-nums` so counts and percentages never jitter.

### 1.4 Separated Print Artifact Tokens
* Result Sheet Studio `--studio-*` CSS custom properties in [app.css](file:///home/user/Projects/NEXIAM-unified-candidate/system/resources/css/app.css) remain isolated from UI surface tokens so OMR/sheet printing preserves exact paper contrast.

---

## 2. Token Summary (`app.css`)

| Token Role | Light Value | Dark Value | Usage |
|---|---|---|---|
| `--background` | `#f6f6f3` | `#0d1110` | Page canvas behind architectural grid |
| `--card-solid` | `#ffffff` | `#141a18` | Opaque cards, step containers, sidebars |
| `--anchor` | `#132b23` | `#17342a` | Hero headers & numbered step chips |
| `--pine` | `#116847` | `#29a374` | Verified states, placed quotas, completion bars |
| `--primary` / `--crimson` | `#8d1b2e` | `#cc3d55` | Primary actions, active rail, focus ring |
| `--destructive` | `#b83218` | `#f87171` | Validation & error alerts (distinct from garnet) |
| `--chart-1..5` | Pine / Garnet / Blue / Bronze / Teal | Dark-calibrated equivalents | Distinguishable multi-hue telemetry |

---

## 3. Application Intake (`/apply`) & Address Standard
* [PhilippineAddressSelector.svelte](file:///home/user/Projects/NEXIAM-unified-candidate/system/resources/js/Components/PhilippineAddressSelector.svelte) renders an explicit `label` heading bar (`Home Address (Philippine PSGC Standard)`), manual fallback toggle, and live composed address preview above cascading PSGC selects.
* [Apply.svelte](file:///home/user/Projects/NEXIAM-unified-candidate/system/resources/js/Pages/Admission/Apply.svelte) organizes Steps `1–7` inside opaque step-headed cards paired with a sticky completion rail while preserving all `data-tour` and `data-xiam-surface` walkthrough bindings.
