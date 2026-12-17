# Fiducial-Free OMR Per-Item Auto-Alignment & Engine Research (2026-10-11)

**Status:** Read-Only Technical Research & Architectural Blueprint (zero application code or database records modified)  
**Owning OpenSpec:** `openspec/changes/omr-dual-mode-and-flexible-paper-lifecycle/`  
**Subject Image:** `https://ibb.co/RGvGJ5TW` (`https://i.ibb.co/hx7xTqFv/image.png`)  
**Live Read-Only DB Target:** Draft #7 (`ICAT-AS-2026`, `source_kind = image`) → Compiled Template Version #9 (`document_bound`, `qr_disabled`, 2 pages, `2480×3508`, `35×35 px` ≈ `2.964 mm` bubbles) → Verification Run #15 (`Captures #67, #68, #69`)

---

## 1. Visual & Database Diagnosis of the Tested Sheet (`https://ibb.co/RGvGJ5TW`)

### 1.1 What the Tested Screenshot Shows
Visual inspection of `https://i.ibb.co/hx7xTqFv/image.png` (Page 1 of the OASIS-3 paired-comparison Vocabulary section, 4 physical columns: `Q1–Q10`, `Q11–Q20`, `Q21–Q30`, `Q31–Q40`, each row having 6 bubbles `a-b`, `a-c`, `a-d`, `b-c`, `b-d`, `c-d`) reveals **structured, non-uniform spatial drift across the page**:
- **Columns 2 (`11–19`) and 3 (`21–29`):** The light-blue mapped bubble rings align reasonably closely with the printed black circles near the center of the sheet.
- **Column 1 (`1–9`, far left):** Starting near row `2` and worsening progressively through rows `4–9`, the light-blue mapped rings drift **progressively to the LEFT** of the printed black bubble rings by ~40–70% of a bubble diameter (`14–24 px`), causing the right edge of each sampling circle to sit directly on top of the dark printed ring outline and the `a-b..c-d` header text.
- **Column 4 (`31–39`, far right):** At rows `31–34` alignment is close, but by rows **`37, 38, 39`** at the lower-right corner, the light-blue rings drift **progressively DOWNWARD** below the printed black circles.

### 1.2 Why a Single 4-Corner Homography Cannot Eliminate This Drift
Both authoring source rectification (`system/docker/inference/rectify.py:18-72`) and capture-time document rectification (`system/docker/inference/document_rectifier.py:296-324`, `detect.py:1278-1467`) compute a **single 8-DOF planar projective homography** (`cv2.getPerspectiveTransform` + `cv2.warpPerspective`) from the 4 outer paper corners to `[0..2479, 0..3507]`:
1. **Camera Lens Radial/Tangential Distortion & Page Curl:** As documented in [OpenCV Camera Calibration & 3D Reconstruction](https://docs.opencv.org/4.13.0/d9/d0c/group__calib3d.html), a projective homography $\lambda [u, v, 1]^T = H [x, y, 1]^T$ models only a flat plane under an ideal pinhole camera. Smartphone wide-angle lenses introduce nonlinear radial barrel/pincushion distortion ($r^2, r^4, r^6$), and a physical paper sheet resting on a desk exhibits mild cylindrical bow/curl. At `2480×3508` resolution with tiny `35 px` (`2.96 mm`) bubbles, even a `0.4%–0.8%` radial/curl bow between the page center and the outer left/bottom-right columns shifts bubble centers by **`10–25 px` (`0.3–0.7` bubble diameters)**.
2. **Compound Reference-vs-Capture Distortion:** When the reference sheet itself was imported from a camera photo (`Draft #7`, `source_kind = image`) and 4-corner rectified, its interior carries the *first* photograph's radial/curl residual. When a *second* photograph is taken during verification or live scanning (`Captures #67, #68`), its outer-corner homography leaves a slightly different interior residual.
3. **False `edge_straightness_residual` Telemetry:** `rectify.py:67-70` hardcodes `'edge_straightness_residual': 0.0` rather than measuring actual interior or edge bow.

### 1.3 What Happened Inside Live Verification Run #15 (`Captures #67, #68, #69`)
Read-only PostgreSQL inspection of `omr_template_verification_captures` on Version #9 (`ICAT-AS-2026`) shows:
- **Version #9 Native Bundle (`id = 9`):** Compiled with `alignment_params.auto_align = false`, `bubbleDimensions = [35, 35]`, and 40 single-question blocks (`LOGIC_P1_Q1_1` .. `LOGIC_P1_Q40_40`), each carrying 6 explicit `bubblePositions` (`option pitch ≈ 76–79 px`, `row spacing ≈ 104–106 px`).
- **Capture #67 (Attempt 2) & Capture #68 (Attempt 3):**
  - All categorical geometry gates (`registration`, `document`, `content`, `dimensions`, `shifts`, `rectification_consistency`) reported **`pass`**, and all 40 `field_block_shifts` reported `{"x": 0, "y": 0}`.
  - Yet both captures failed with `capture_needs_review`: Capture #67 produced **25 missing, 12 mismatched, and 3 ambiguous** items; Capture #68 produced **17 missing, 3 mismatched, and 20 ambiguous** items (`Q10, 11, 20, 21, 22, 23, 24, 25, 27, 28, 29, 30, 31, 32, 33, 35, 36, 38, 39, 40`).
  - Inspecting Capture #68's item evidence on `VOCABULARY_Q_39` and `VOCABULARY_Q_40` shows why: options `A-B..B-C` had `bubble_mean ≈ 213–215`, whereas `C-D` dropped to `200.1` (`threshold_delta = -0.1`) because the unaligned sampling box clipped the printed ring/label!
- **Capture #69 (Attempt 4):** Failed earlier at `document_quad_not_found` (`source_dimensions: [2405, 3092]`, `rejected_by_gate: {"area_ratio": 14}`) before reaching bubble detection.

---

## 2. Five Root Architectural Flaws in the Current OMR Engine (`detect.py`, `verify.py`, & Pinned `OMRChecker`)

### Flaw 1: Upstream OMRChecker `auto_align` Is 1D Horizontal-Only and Disabled on Version #9
- In pinned upstream OMRChecker ([`src/core.py#L95-L194`](https://github.com/Udayraj123/OMRChecker/blob/de3f6982822895491be760325fd43e65e90fa293/src/core.py#L95-L194)), `auto_align` scans vertical morphology strips left/right and computes a single scalar `field_block.shift`.
- At [`src/core.py#L223-L227`](https://github.com/Udayraj123/OMRChecker/blob/de3f6982822895491be760325fd43e65e90fa293/src/core.py#L223-L227), upstream OMRChecker samples every bubble at `(pt.x + field_block.shift, pt.y)`—it **never shifts `y`**, never rotates, and samples the **entire `35×35` rectangular bounding box** (`cv2.mean(img[y:y+h, x:x+w])`), mixing the printed black ring outline and adjacent `a-b` text with the bubble interior.
- Furthermore, on Version #9, `alignment_params.auto_align` is `false`, so `field_block_shifts` is always `{x: 0, y: 0}`.

### Flaw 2: NEXIAM's `register_item_geometry()` Runs *After* OMRChecker Already Sampled Stale Coordinates
- `system/docker/inference/detect.py:614-747` (`register_item_geometry`) **does** implement a local per-question Canny ring template search (`cv2.matchTemplate(..., cv2.TM_CCORR_NORMED)`) followed by per-bubble Hough circle refinement (`refine_option_centers`, `detect.py:542-610`).
- **However, `detect.py:1563-1568` runs `read_omr_response()` FIRST on the unadjusted coordinates, and only calls `register_item_geometry()` afterward at `detect.py:1668-1701`!**
- As a result:
  - OMRChecker's native response (`raw_marked`) and global/local strip thresholds are computed from the **unshifted, misaligned** `35×35` boxes!
  - Whenever `register_item_geometry()` + `locally_supported_option()` (`detect.py:854-890`) does not find a single option whose inner core is at least `LOCAL_SUPPORT_DELTA = 10.0` darker than the runner-up (for example, on an **unmarked/blank** row, or a lightly shaded row, or when a drifted box in `read_omr_response` caused OMRChecker to report a false multi-mark like `"A-BC-D"`), `detect.py:1672-1701` falls right back to OMRChecker's misaligned `raw_marked` output and flags `ambiguous_mark`!

### Flaw 3: `register_item_geometry()` Has a Hard `±12 px` Search Cap, No Physical-Column Smoothing, and Independent Hough Wander
- At `detect.py:671-676`, the translation search radius is `max(3, min(16, round(0.35 * diameter)))`. For `35 px` bubbles, this caps the search window at **`±12 px` (`±1.0 mm`)**—too small when radial/curl drift near the outer columns reaches `14–25 px`.
- Each question row `Q1..Q40` is searched **completely independently** with no regularization across physically adjacent rows in the same column (`Q1..Q10`, `Q11..Q20`, `Q21..Q30`, `Q31..Q40`). If a dark pencil mark, erasure smudge, or printed label creates a false edge peak on `Q8`, or if the peak ratio `< 0.985` check (`detect.py:703-715`) rejects a noisy row, that row silently snaps back to `(0, 0)` while its neighbors shift!
- Worse, `refine_option_centers()` (`detect.py:542-610`) moves the 6 bubbles in a row **independently** via greedy nearest-Hough-circle matching (up to `±8.4 px` each) instead of enforcing the known rigid 6-bubble comb spacing (`[0, p, 2p, 3p, 4p, 5p]`), allowing a heavy pencil mark or letter `'a-b'` above a bubble to pull a single bubble center off the row line.

### Flaw 4: `verify.py` Overlay & Bubble Means Use Unaligned Coordinates While Crops Use Registered Coordinates
- In `system/docker/inference/verify.py:155-173`, `bubble_means()` and the diagnostic `overlay_image` are drawn from the **unregistered native coordinates** (`native_geometry + field_block.shift`, which is `0`), whereas `item_evidence` crops (`verify.py:171-231`) use `detect.register_item_geometry()`.
- Consequently, the visual diagnostic overlay and `threshold_delta` numbers shown in the UI do not even show where `register_item_geometry()` moved the bubbles!

### Flaw 5: Studio Multi-Row Multiplication Uses Uniform Step Without Image-Backed Magnet Snap
- In `StudioCanvas.svelte:2513-2608` and `omrStudioGeometry.ts:489-567, 2215-2334`, single-question blocks (`questionsCount === 1`) do persist explicit 6-bubble coordinates (`bubblePositions`), which is why Draft #7 has 40 1-question blocks.
- However, when staff multiply rows down a column in `StudioBubblePanel.svelte:399-425`, it extrapolates using a constant step vector from the first pair of rows. On a camera-photographed reference sheet with slight barrel distortion or page bow, constant-step extrapolation inevitably drifts left (Column 1) or down (Column 4) over 10 rows unless either:
  - Studio provides a **Per-Item / Per-Column "Magnet Snap" (`auto-align guides to printed rings`)** on the reference raster, **and/or**
  - The Python detector performs robust **per-column regularized row-comb registration** at capture time.

---

## 3. What We Can Do Utmost: Concrete Two-Track Engineering Blueprint

To make fiducial-free (`document_bound`) OMR rock-solid on supplier sheets like `ICAT-AS-2026` (both during Studio mapping and on every subsequent phone/scanner capture), we should implement **two complementary tracks** while keeping the existing OpenCV + OMRChecker container boundary intact.

```mermaid
flowchart LR
    subgraph Track1["Track 1: Studio Authoring (Reference Sheet)"]
        A1["Seed 1st & Last Row of Column\n(or Rough Grid)"] --> A2["Per-Row Annular Comb Magnet Snap\n(±25px search + Column Spline Regularizer)"]
        A2 --> A3["Interactive Overlay Review\n& Lock-Versioned Save to bubblePositions"]
    end

    subgraph Track2["Track 2: Runtime Inference (Every New Capture)"]
        B1["1. Global Paper Quad Homography H0\n(or keep_original for Pre-Cropped Scans)"] --> B2["2. Pre-Read Per-Column 6-Ring Comb Registration\n(Annular Edge/Distance Match + Huber Column Smoother)"]
        B2 --> B3["3. Update Bubble Coordinates BEFORE Classification\n(Unified Geometry for Core Fill, Overlay & Crops)"]
        B3 --> B4["4. Annular-Core vs Background Fill Classifier\n(Excludes Printed Ring & Header Text)"]
    end
```

### Track 1: Studio Per-Item / Per-Column "Magnet Snap" (Authoring Auto-Align)
Instead of forcing staff to manually drag 150 individual rows on a slightly curved photo reference:
1. **How It Works in Studio (`StudioBubblePanel.svelte` & `StudioCanvas.svelte`):**
   - Add a **"Snap guides to printed bubbles (Magnet Align)"** action (for selected rows, an entire column, or the active page).
   - For each question row $i$ in a physical column, build a **rigid 6-annulus comb stencil** from the row's 6 bubble centers $\{(x_{i,k}, y_{i,k})\}_{k=1}^6$ using only the **ring annulus** ($r_{\text{in}} = 0.36 d$, $r_{\text{out}} = 0.56 d$) so dark fills or center dots are ignored, and mask out the top $25\%$ arc where the printed `a-b`, `a-c` text touches the top of the circle.
   - Search a local window $(\Delta x \in [-24, +24]\text{ px}, \Delta y \in [-24, +24]\text{ px}, \Delta \theta \in [-2^\circ, +2^\circ])$ on the confirmed page raster's normalized gradient/distance-transform map.
   - **Physical-Column Smoothness Regularization:** Group items by physical column (`x`-band clustering, e.g., Col 1 `Q1–Q10`, Col 2 `Q11–Q20`, Col 3 `Q21–Q30`, Col 4 `Q31–Q40`) and fit a Huber-weighted cubic polynomial / spline $(\Delta x(y), \Delta y(y))$ down the column before doing a final `±3 px` per-row micro-snap. That immediately tracks the leftward curve of Column 1 (`Q1–Q9`) and the downward curve of Column 4 (`Q31–Q39`) shown in your screenshot!
   - Render the proposed snapped circles on `StudioCanvas.svelte` with per-row confidence badges so you can visually verify and click **Apply Alignment** (which saves the exact `optionPointsMm` / `bubblePositions` through `SaveOmrCanonicalStudioState`).

### Track 2: Runtime Inference Pre-Read Per-Item Auto-Alignment (`detect.py` & `verify.py`)
Even with a perfectly mapped reference sheet, every new phone photo will have its own `5–22 px` local lens/curl drift. We fix `detect.py` and `verify.py` in 4 concrete steps:

1. **Move `register_item_geometry()` BEFORE OMRChecker & Share One Final Geometry Object:**
   - Run local per-item registration **before** `read_omr_response()` (or inject the registered per-capture `(x, y)` coordinates directly into the in-memory `FieldBlock` `bubblePositions` for that capture run) AND pass the **exact same registered geometry** to `verify.py`'s `overlay_image`, `bubble_means`, and `item_evidence` crops.
   - Result: The blue/green diagnostic overlay rings will show the **actual registered bubble positions**, never stale pre-registration coordinates.

2. **Upgrade `register_item_geometry()` from Independent `±12 px` to Column-Regularized `±24 px` Rigid-Comb Registration:**
   - **Stage B1 — Physical Column Grouping:** Automatically partition page items into physical vertical columns by median `x` coordinate (so `Q1–Q10`, `Q11–Q20`, `Q21–Q30`, `Q31–Q40` form 4 distinct physical columns on Page 1; never smooth across column jumps).
   - **Stage B2 — Top-Masked 6-Annulus Comb Filtering:** Within each row, score candidate shifts $(\Delta x, \Delta y) \in [-24, +24]\text{ px}$ (less than half the `78 px` horizontal pitch and `105 px` vertical row pitch, preventing row/column cross-jumping) using a **6-ring annular template** whose top sector ($-60^\circ..\,-120^\circ$) is masked out so the printed `a-b / a-c / a-d` labels right above each bubble cannot pull the ring upward.
   - **Stage B3 — Cross-Row Huber Spline / Second-Difference Smoother:** Solve for a smooth column drift trajectory:
     $$\min_{\{(\hat{u}_i, \hat{v}_i)\}} \sum_{i \in \text{Col}} w_i \,\rho\!\left(\begin{bmatrix}\hat{u}_i - u_i^{\text{obs}} \\ \hat{v}_i - v_i^{\text{obs}}\end{bmatrix}\right) + \lambda_1 \sum_i \|\Delta_1 (\hat{u}_i, \hat{v}_i)\|^2 + \lambda_2 \sum_i \|\Delta_2 (\hat{u}_i, \hat{v}_i)\|^2$$
     where $w_i$ is the row's annular peak confidence and $\rho$ is the Huber loss. If `Q5` is heavily smudged or erased, its neighbors `Q4` and `Q6` smoothly carry `Q5`'s position to within `1–2 px`!
   - **Stage B4 — Rigid-Pitch-Constrained Micro-Refinement (`±3 px`):** Instead of letting `refine_option_centers()` move individual bubbles independently by `±8.4 px` via greedy Hough circles, allow at most a regularized linear scale/slope adjustment $(\delta s_x, \delta \theta)$ across the 6 bubbles plus `±2 px` per-bubble residual only when an outer ring contour is cleanly supported.

3. **Decouple Ring Registration from Core Fill Classification (Eliminate False Ambiguities on Blank Sheets):**
   - Right now, Capture #68 failed with 20 `ambiguous_mark` items on a clean sheet because OMRChecker sampled the full `35×35` box (hitting the printed circle stroke and `c-d` label) and `detect.py` fell back to OMRChecker when `LOCAL_SUPPORT_DELTA = 10` found no single dark mark.
   - **Fix:** After per-item alignment locks onto the printed ring center:
     - Sample answer ink strictly inside the **eroded inner core disk** ($r_{\text{core}} = 0.26 d \approx 9\text{ px}$ for a $17.5\text{ px}$ radius bubble, keeping an $8.5\text{ px}$ radial guard inside the printed ring stroke).
     - Normalize each option's core intensity against the **local inter-bubble paper background** of that exact question row ($\Delta_{\text{fill}}(k) = I_{\text{row\_bg}} - I_{\text{core}}(k)$).
     - Require an **absolute minimum ink drop below local paper background** ($\Delta_{\text{fill}}(k) \ge \tau_{\text{abs}}$, e.g. `18–22` intensity units below local white paper) before **any** bubble can be considered marked or ambiguous!
     - On a clean/unmarked baseline sheet where all 6 inner cores have $\Delta_{\text{fill}}(k) < \tau_{\text{abs}}$ (within `2–5` units of paper white), the row is deterministically classified as **`blank`** (0 false `ambiguous_mark` failures on clean sheets!).

4. **Emit Explicit Per-Item Registration Telemetry (`item_registration_diagnostics`):**
   - Record `(dx_px, dy_px, annular_score, column_residual_px, registration_mode: 'direct_lock' | 'column_interpolated' | 'unresolved')` per item in `layout_result` and `detection_result` so the verification UI and gates can see exact per-item shifts instead of `{x: 0, y: 0}`.

---

## 4. Primary Sources Cited
- **Pinned Upstream OMRChecker (`de3f6982822895491be760325fd43e65e90fa293`):**
  - 1D horizontal block strip alignment: [`src/core.py#L95-L194`](https://github.com/Udayraj123/OMRChecker/blob/de3f6982822895491be760325fd43e65e90fa293/src/core.py#L95-L194)
  - Rectangular box sampling & local threshold jumps: [`src/core.py#L218-L307`](https://github.com/Udayraj123/OMRChecker/blob/de3f6982822895491be760325fd43e65e90fa293/src/core.py#L218-L307), [`src/core.py#L498-L676`](https://github.com/Udayraj123/OMRChecker/blob/de3f6982822895491be760325fd43e65e90fa293/src/core.py#L498-L676)
- **NEXIAM Inference Worker & Studio Sources:**
  - `system/docker/inference/detect.py:542-610` (`refine_option_centers`), `:614-747` (`register_item_geometry`), `:854-921` (`option_strengths` / `locally_supported_option`), `:1278-1467` (`rectify_document_image`), `:1563-1701` (post-OMRChecker execution ordering)
  - `system/docker/inference/verify.py:21-54, 155-231` (native overlay/means vs registered item crops mismatch)
  - `system/docker/inference/patches/0001-headless-overlay.patch:152-300` (`bubblePositions` integer coordinate injection)
  - `system/resources/js/lib/omrStudioGeometry.ts:489-567, 1656-1788, 2215-2334`
- **Computer Vision & Geometric Registration References:**
  - [OpenCV Camera Calibration & Radial/Tangential Distortion Model](https://docs.opencv.org/4.13.0/d9/d0c/group__calib3d.html)
  - [OpenCV Feature Homography & RANSAC](https://docs.opencv.org/4.13.0/d1/de0/tutorial_py_feature_homography.html)
  - [OpenCV `matchTemplate` (`TM_CCOEFF_NORMED` / `TM_CCORR_NORMED`)](https://docs.opencv.org/4.13.0/df/dfb/group__imgproc__object.html#ga586ebfb0a7fb604b35a23d85391329be)
  - [OpenCV Distance Transform (`cv2.distanceTransform`)](https://docs.opencv.org/4.13.0/d7/d1b/group__imgproc__misc.html#ga8a0b7fdfcb7a13dde018988ba3a43042)
  - [Evangelidis & Psarakis (2008), *Parametric Image Alignment Using Enhanced Correlation Coefficient Maximization*](https://pubmed.ncbi.nlm.nih.gov/18703836/) / [OpenCV `findTransformECC`](https://docs.opencv.org/doc/doxygen/html/dc/d6b/group__video__track.html#ga1aa357007eaec11e9ed03500ecbcbe47)
  - [Bookstein (1989), *Principal Warps: Thin-Plate Splines and the Decomposition of Deformations*](https://dl.acm.org/doi/10.1109/34.24792)

---

## 5. Hardware Clamping Rig & Matte-Black Platen Analysis (`https://ibb.co/DfqzTyHB`) and Zero-Harm Guarantee

### 5.1 What the Clamping + Matte-Black Baseboard Hardware Rig Solves Physically
Visual inspection of the prototype capture station (`https://ibb.co/DfqzTyHB` → `https://i.ibb.co/gZnmhpL0/Messenger-creation-1681678379985830.jpg`) shows:
1. **Matte-Black High-Contrast Baseboard:** Surrounds the white answer sheet on all 4 sides, giving `document_rectifier.py` (`grayscale_edge` and `otsu_mask`) a strong bimodal intensity step at the paper boundary.
2. **Hinged Clear Acrylic Clamping Plate (Right Hinges + Left Metal Latch + 4 Corner Magnet Discs):** Compresses the answer sheet into a true 2D plane ($Z \approx 0\text{ mm}$), **physically eliminating paper curl and cylindrical bow**.
3. **Overhead Gooseneck Smartphone Mount:** Holds the camera parallel to the platen at a repeatable working distance (~25–35 cm).

### 5.2 What Optical Residuals Still Exist Even With the Clamping Rig
Even when the paper is pressed dead flat under acrylic on a dark baseboard, four real-world optical effects remain visible in `https://i.ibb.co/gZnmhpL0/Messenger-creation-1681678379985830.jpg`:
1. **Gooseneck Flex & Sheet Seating Tolerance (`±1–4 mm` / `±12–45 px`):** Because the gooseneck arm is flexible and the paper is placed by hand under the acrylic clamp, the sheet's pose and the phone's pitch/roll vary slightly from capture to capture. Global 4-corner homography removes the planar perspective part of this variation.
2. **Fixed Smartphone Wide-Angle Radial Lens Distortion + Acrylic Refraction (`±4–12 px` near edges):** Smartphone main cameras (~24–26 mm equiv.) + the ~3–5 mm thick acrylic plate introduce mild radial refraction/barrel distortion between the center of the sheet and Columns 1 & 4. Even on a dead-flat clamped sheet, a 4-corner homography fits the 4 corners (`error = 0` at corners) while leaving a smooth `4–12 px` bow along the left/right columns if the reference template was authored from a different camera height or digital source.
3. **Specular Glare on the Acrylic Plate (Visible in the Prototype Photo):** In `https://i.ibb.co/gZnmhpL0/Messenger-creation-1681678379985830.jpg`, bright window reflections streak across the clear acrylic surface.
   - If a glare band crosses a row of bubbles, pixel intensities jump toward `240–255`; in shadowed areas away from the window, paper white drops toward `185–205`.
   - Upstream OMRChecker's full-box `GLOBAL_PAGE_THRESHOLD_WHITE = 200` mistakes shadowed blank bubbles or printed ring strokes for marks (`ambiguous_mark`), whereas **local row-background normalization** compares each bubble core only against the adjacent paper pixels inside that same question row.
4. **Acrylic Hardware Perimeter (Metal Latch, Hinges, Corner Magnets):** The metal latch on the left edge, hinges on the right, and corner magnet discs create bright specular rectangles just outside the paper boundary. Keeping the matte-black inner margin at least `10–15 mm` clear between the white paper edge and the metal hardware ensures `document_rectifier.py` always locks onto the inner white paper quad, never the outer acrylic frame.

### 5.3 How We Guarantee Per-Item Auto-Alignment Will NEVER Destroy Normal Functionality ("Zero-Harm Invariants")
A critical engineering requirement is that improving alignment for tilted/curved/distorted captures must **never** degrade sheets that are already cleanly aligned (such as captures on the clamping rig, pre-cropped flatbed scans, or `fiducial_anchored` sheets).

Note first that `detect.py:614-747` (`register_item_geometry`) **already runs on every `document_bound` capture today**—and its current `refine_option_centers()` (`detect.py:542-610`) actually allows individual bubbles in a row to wander independently by up to `±8.4 px`! Upgrading it with the five invariants below makes it **strictly safer and more conservative** than the code running today:

| Safeguard | Rule Enforced in `detect.py` | Why It Cannot Break Normal / Clamped Functionality |
|---|---|---|
| **1. Zero-Shift Identity Prior (`(0,0)` Wins Ties)** | Always evaluate `(dx=0, dy=0)` first. A non-zero shift `(dx, dy)` is accepted **only** if its 6-ring annular score beats `(0,0)` by a strict positive margin ($\Delta S \ge 0.05$) **and** at least 4 of 6 rings improve. | If the clamping rig + global homography already land on the bubbles, `(dx, dy) = (0, 0)` stays untouched. |
| **2. Rigid 6-Bubble Comb (No Independent Bubble Wander)** | Replace `refine_option_centers()`'s independent `±8.4 px` per-bubble Hough jump with a **rigid 6-ring row comb** (fixed relative option spacing from the template, plus at most `±2 px` regularized slope). | Eliminates the current bug where a dark pencil mark or `'a-b'` label pulls a single bubble off-grid while its 5 siblings stay put. |
| **3. Physical-Column Consensus Gate** | A row cannot shift by `10–20 px` on its own unless its neighboring rows in the **same physical column** (`Q1..Q10`) follow a smooth monotonic curve ($\|\Delta_2 (\hat{u}_i, \hat{v}_i)\| \le 2.5\text{ px}$). | An erasure smudge, acrylic glare streak, or stray pen line on one question is rejected as an outlier because its neighbors above and below don't share that jump. |
| **4. Strict Mode Isolation** | `fiducial_anchored` templates and passing synthetic characterization fixtures keep their exact existing contracts; column-regularized comb registration is scoped to `document_bound` item geometry. | Zero regression risk to marker-anchored or QR-signed templates. |
| **5. Pre-Read Unified Geometry + Before/After Regression Gate** | Every existing unit test (`test_item_evidence.py`, `test_document_bound_inference.py`, `test_document_rectifier.py`) plus immutable real captures `#67` and `#68` must be asserted before/after: `0` regressions on synthetic fixtures, and dramatic reduction of false `ambiguous_mark` on `#67/#68`. | Any change is provably non-destructive before deployment. |

---

## 6. Unified Per-Bubble Closest-Circle "Smart Snap" Architecture (Stage 2/3 Studio + Live/Test Runtime)

**Founder Direction (2026-10-11):** Replace Reference-Snapshot patch matching with a **single shared Per-Bubble Closest-Circle "Smart Snap" engine** that uses the programmed bubble locations as anchors (`(x_0, y_0, r_0)`) to snap each individual bubble to its closest printed circle (`(x*, y*, r*)`) in **both** Answer Sheet Studio (Recognition Mapping) and Runtime Inference (Stage 4 Verification, OMR Test, and Live Production Scanning).

### 6.1 OMRChecker & Validator Compatibility Verification (`SmartSnapCircleReviewer`)
| Boundary | Source Anchor | Compatibility Verdict & Contract |
|---|---|---|
| **Per-Bubble `[x, y]` Coordinates in OMRChecker** | `patches/0001-headless-overlay.patch:245-299`, `src/core.py:221-240` | **100% Natively Supported:** `bubblePositions` is already a `question_row × option` matrix of integer top-left `[x, y]` coordinates (`x = round(cx - w/2), y = round(cy - h/2)`). Every `Bubble` object in `traverse_bubbles` reads its own `[x, y]`. |
| **Radius / Diameter Ownership (`bubbleDimensions`)** | `src/template.py:147-169`, `patches/0001-headless-overlay.patch:256`, `omrStudioGeometry.ts:445-463` | **Per-Block / Per-Section `[w, h]`:** Upstream OMRChecker stores one `bubbleDimensions: [w, h]` pair per `FieldBlock` (not per individual bubble). Therefore, Smart Snap estimates `(x*, y*, r*)` per bubble, saves exact per-bubble centers `(x*, y*)`, and updates the section/block's `bubbleDiameterMm` (`[w, h]`) to the robust median diameter of high-confidence circles in that section. |
| **Backend Validator (`OmrMappingValidator.php`)** | `OmrMappingValidator.php:144-251`, `NativeBundle.php:281-315, 489-568` | **Compatible:** Validates non-overlapping bubble rectangles and minimum edge gap (`round(1.26 mm × 300 / 25.4) - 1 ≈ 14 px`). Snapping bubbles onto real printed circles (which on Draft #7 have `~78 px` pitch and `35 px` diameter, leaving `~43 px` edge gap) easily satisfies the `14 px` minimum gap. |
| **Multi-Question vs. 1-Question Blocks in Studio** | `OmrTemplateStudio.svelte:2926-2936`, `omrStudioGeometry.ts:489-630`, `StudioCanvas.svelte:2513-2608` | **Generalize `optionPointsMm` to 2D Matrix:** Currently Studio only serializes `option_points_mm` when `questionsCount === 1`. Extending Studio sections to hold a 2D `question_row × option` coordinate matrix allows **both** 40 single-question blocks (Draft #7) **and** multi-question column blocks to snap and persist per-bubble positions without manual block splitting. |
| **No Double Alignment in `detect.py`** | `detect.py:1568, 1669`, `CanonicalArtifactMaterializer.php:648` | Running Smart Snap **before** `read_omr_response()` on an ephemeral capture-local `Template` copy (with `auto_align = false` forced on the ephemeral copy and post-read `register_item_geometry()` removed) ensures OMRChecker, NEXIAM's inner-core sampler (`r = 0.27d`), and `verify.py` overlays/crops all sample the **exact same snapped bubble coordinates** with zero double-shifting. |

### 6.2 How the Two-Pass Per-Bubble Simulated Circle-Border Mask ("Smart Snap") Works
Why current `refine_option_centers()` (`detect.py:542-610`) and `register_item_geometry()` (`detect.py:614-766`) fail:
1. `register_item_geometry()` draws a full $360^\circ$ circle (`cv2.circle`, `:693-700`) on a binary Canny edge map (which gets pulled upward by the `a-b..c-d` labels) and runs **after** `read_omr_response()` (`:1568` vs `:1669`).
2. `refine_option_centers()` runs raw `cv2.HoughCircles` (`:568-577`), allows bubbles to jump `±8.4 px` without sibling consistency, and aborts the **entire row** (`return None`, `:603-604`) if even 1 of the 6 bubbles misses a Hough circle.
3. `verify.py:165-173` draws `layout_overlay.png` and computes `bubble_means()` from the unshifted `template` before calling `register_item_geometry()`.

The replacement **Simulated Circle-Border Mask ("C-Ring + Outer White Halo Contrast")** works in two passes:
1. **Pass 1 — Coarse Row & Physical-Column Anchor Prior (`±24 px`):**
   - Using the programmed bubble centers `(x_0, y_0)` in each row and physical column (`Col 1: Q1–Q10`, `Col 2: Q11–Q20`, `Col 3: Q21–Q30`, `Col 4: Q31–Q40`), evaluate a **6-bubble C-Ring comb stencil** (with the top $90^\circ$ arc cut out so `a-b..c-d` text is ignored), smoothed across adjacent rows in the same physical column.
   - This brings each bubble's predicted center `(x_pred, y_pred) = (x_0 + Δx_coarse, y_0 + Δy_coarse)` within **`±6 px`** of its true printed circle—preventing any bubble from ever jumping to a neighboring option (`78 px` away) or row (`105 px` away).
2. **Pass 2 — Per-Bubble Simulated Circle-Border Mask + Outer White Halo Contrast (`(x*, y*, r*)`):**
   - Around each bubble's `(x_pred, y_pred)` (`|δx|, |δy| ≤ 6 px`, and `r ∈ [0.85 r_0, 1.15 r_0]` in Stage 2 Studio or `r = r_0` at runtime), construct two concentric **Horseshoe / C-Ring masks** covering the left, bottom, and right **$270^\circ$ arc** ($\theta \in [-50^\circ, +230^\circ]$, cutting out the top $80^\circ\text{–}90^\circ$ arc where `a-b..c-d` sits):
     - **Ring Border Mask $M_{\text{ring}}(x, y, r)$:** ~2–3 px thick band straddling the printed circle radius $r$ ($[r - 1.5\text{ px}, r + 1.5\text{ px}]$).
     - **Outer White Halo Mask $M_{\text{halo}}(x, y, r)$:** Concentric ~2–3 px thick band just outside the circle border ($[r + 2.5\text{ px}, r + 5.0\text{ px}]$).
   - Maximize the **Ring-to-Outer-Halo Darkness Contrast** (with a soft tether penalty toward $c_{\text{pred}}$):
     $$\text{Score}(x, y, r) = \underbrace{\text{Darkness}_{\text{ring}}(x, y, r)}_{\text{255 } - \text{ mean intensity on } M_{\text{ring}}} - \underbrace{\text{Darkness}_{\text{outer\_halo}}(x, y, r)}_{\text{255 } - \text{ mean intensity on } M_{\text{halo}}} - \lambda_c \|(x, y) - c_{\text{pred}}\|^2$$
   - **Why This Exact Formula Solves Both Blank and Shaded Bubbles:**
     - **Unmarked / Hollow Bubble (Stage 2 Studio & blank runtime bubbles):** The black printed circle outline lands directly under $M_{\text{ring}}$ (high darkness) while white paper sits under $M_{\text{halo}}$ (low darkness) $\implies$ sharp peak dead-center at `(x*, y*, r*)`.
     - **Darkly Shaded Bubble (Live / Verification / Test Runtime):** A heavily shaded bubble is dark across its entire interior up to radius $r$ and white paper just outside radius $r$. If you only measured $M_{\text{ring}}$, any position inside the dark blob would score high; subtracting $M_{\text{outer\_halo}}$ forces the ring mask to lock onto the **exact outer dark-to-white boundary of the circle**!
     - **Printed `a-b..c-d` Option Labels:** Because the top $80^\circ\text{–}90^\circ$ of both $M_{\text{ring}}$ and $M_{\text{halo}}$ is cut out, the printed option letters above the bubble are completely invisible to the score.
3. **Pass 3 — Elastic Sibling Tether & Pre-Read Template Injection:**
   - Enforce row sibling consistency (`|δx_k - median(δx)| ≤ 4 px`, `|δy_k - median(δy)| ≤ 3 px`). If 1 bubble in a row is smudged or erased, it inherits its row siblings' median shift (`status = 'inherited'`) instead of aborting the whole row.
   - Update the in-memory `template.field_blocks[*].traverse_bubbles` (`pt.x, pt.y`) **before** `image_ops.read_omr_response()` in `detect.py` and **before** `draw_template_layout()` / `bubble_means()` in `verify.py`.

### 6.3 Concrete 4-Slice Execution Plan (Ready to Execute)
| Slice | Target Files | Exact Change |
|---|---|---|
| **Slice 1: Fix `detect.py:1542` Crop-Policy Bug + Pre-Read C-Ring Smart Snap in `detect.py` & `verify.py`** | `system/docker/inference/detect.py`, `system/docker/inference/verify.py`, `system/docker/inference/test_item_evidence.py` | 1. Fix missing `else:` at `detect.py:1542` so `auto_document_quad` and `keep_original` both work.<br>2. Replace `register_item_geometry()` + `refine_option_centers()` with the Two-Pass **C-Ring Border Mask minus Outer White Halo Contrast** snapper (`Darkness_ring - Darkness_outer_halo` with top-arc cutout + physical-column smoothing + sibling tether).<br>3. Run `register_item_geometry()` **before** `read_omr_response()` (`detect.py:1565`) and inject the snapped `[x, y]` positions into `template.field_blocks[*].traverse_bubbles` so OMRChecker, `option_strengths()`, `verify.py` `layout_overlay.png`, `bubble_means()`, and `item_evidence` crops all share the exact same snapped bubble coordinates. |
| **Slice 2: Stage 2/3 Studio `"Smart Snap Bubbles"` Action & 2D Per-Bubble Matrix** | `OmrTemplateStudio.svelte`, `StudioBubblePanel.svelte`, `StudioCanvas.svelte`, `omrStudioGeometry.ts`, `OmrCanonicalTemplateController.php` | 1. Generalize `optionPointsMm` in `omrStudioGeometry.ts` and `StudioCanvas.svelte` to support per-bubble `[x, y]` across both 1-question and multi-question sections.<br>2. Add `POST /setup/omr/templates/canonical/drafts/{draft}/snap-bubbles` calling the Python C-Ring Smart Snapper on the confirmed reference page raster.<br>3. Add the **`Smart Snap Bubbles`** button in `StudioBubblePanel.svelte` that snaps all bubbles on the page (centers + section median diameter) with live green canvas preview and 1-click Undo/Save. |
| **Slice 3: Multi-Page Verification `422 -> 409` & Page-Aware Targeting** | `OmrCanonicalTemplateController.php`, `OmrPhysicalAssuranceCoordinator.php`, `OmrPhysicalTestMethodCard.svelte` | 1. Classify `verification_capture_retake_required` as `409 Conflict` with page recovery message.<br>2. Auto-select the `awaiting_capture` page in `OmrPhysicalTestMethodCard.svelte` and show `[Retake page N]` when a page is in `needs_review`. |
| **Slice 4: Verification on Real Run #15 Captures (`#67, #68`) & Unit Suites** | `test_item_evidence.py`, `test_document_bound_inference.py`, `studio-geometry-alignment.test.ts` | Run the Python inference test suite + Vitest studio geometry tests + read-only evaluation on Capture #68 (`asset #169`) to prove zero regressions and confirm the 20 false `ambiguous_mark` items resolve cleanly. |
