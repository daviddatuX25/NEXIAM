# NEXIAM TabFM Benchmark Calibration & Verification Guide
**Target Audience:** Campus Psychometricians, Guidance Counselors, and Academic Program Heads  
**System Module:** NEXIAM TabFM In-Context Admission Support Engine (`tabfm_pairwise`)  
**Authority Reference:** `docs/data-gathering/ADMISSION_BENCHMARK_GATHERING_TOOLKIT.md`, OpenSpec `tabfm-foundation-model-solidification`  
**Governance Standard:** Advisory Only — Human In The Loop (BR-024, D-010, D-093)

---

## Executive Overview: How Users See If an Applicant "Passes"

Before calibrating institutional benchmarks, understand how NEXIAM presents benchmark compatibility to guidance counselors and interviewers during advising:

```
┌─────────────────────────────────────────────────────────────────────────────┐
│  BSIT — Bachelor of Science in Information Technology                       │
│  [#1 Recommendation]   [Active]   [High Match: 88%]                         │
│  ════════════════════════════════════════════════════════════════════════  │
│  • QUANTITATIVE APTITUDE is close to positive benchmarks                    │
│  • RIASEC INVESTIGATIVE interest aligns                                     │
│  • SHS strand matches curriculum profile                                    │
│                                                                             │
│  6-Axis Aptitude Radar vs Tier 3 Cutoff Line:                               │
│  ┌─────────────────────────┬─────────────────────────────────────────────┐  │
│  │ Aptitude Area           │ Score / Tier 3 Cutoff    Delta Status       │  │
│  ├─────────────────────────┼─────────────────────────────────────────────┤  │
│  │ General Ability (Logic) │  88 / 75                [ +13 Surplus  ● ]  │  │
│  │ Numerical Aptitude      │  92 / 78                [ +14 Surplus  ● ]  │  │
│  │ Verbal Aptitude         │  74 / 68                [  +6 Surplus  ● ]  │  │
│  │ Spatial Aptitude        │  80 / 70                [ +10 Surplus  ● ]  │  │
│  │ Perceptual Aptitude     │  76 / 72                [  +4 Surplus  ● ]  │  │
│  │ Manual Dexterity        │  70 / 68                [  +2 Surplus  ● ]  │  │
│  └─────────────────────────┴─────────────────────────────────────────────┘  │
│  Status: CLEARED MINIMUM CUTOFF (Tier 3)                                    │
└─────────────────────────────────────────────────────────────────────────────┘
```

1. **Visual Hexagon Radar Overlay:**  
   The counselor sees a two-polygon radar:
   - **Solid Indigo Polygon:** The applicant’s actual measured aptitude percentiles.
   - **Dashed Emerald Polygon:** The degree program's authoritative **Tier 3 (Minimum Cutoff)** benchmark threshold.
2. **Delta Interpretation Table (Score vs Cutoff):**  
   Every aptitude sub-test displays `Score / Cutoff` and the calculated delta:
   - **Green Dot (`+Δ` Aptitude Surplus):** The applicant meets or exceeds the departmental threshold for that cognitive dimension.
   - **Amber Dot (`-Δ` Bridging Support Needed):** The applicant falls below the department's recommended baseline, signalling that remedial coursework or bridging modules will be beneficial.
   - **Gray Dot (Not Measured):** The applicant has not taken that sub-test (no artificial zero penalties applied).
3. **Compatibility Index & Match Bands:**  
   - **High Match (≥ 80%):** Strong alignment with Tier 1 and Tier 2 successful student archetypes.
   - **Moderate Match (68%–79%):** Admissible; applicant meets baseline requirements or exhibits high aptitude from a non-traditional strand.
   - **Below Threshold (< 68%):** Score gap relative to the Tier 3 minimum cutoff (`passed_cutoff = false`).
4. **Human Final Discretion:**  
   Even if an applicant falls below the mathematical cutoff for their first choice, the counselor maintains full authority to recommend bridging, explore alternative high-compatibility programs, or approve placement based on qualitative interview findings.

---

## 1. The Core Governance Rule

> ### *"Models advise, counselors decide."*

- **Zero Automated Admissions:** NEXIAM’s TabFM inference engine is an advisory decision-support system. It computes pairwise compatibility indices ($0\%\text{ to }100\%$) and relative match rankings. It **never** issues automated rejections, never mutates applicant enrollment status, and never overrides the discretion of the guidance counselor or admissions committee.
- **Explainable Alignment:** Recommendations highlight specific drivers (e.g., *"Numerical Aptitude aligns with departmental benchmarks"* or *"Score gap relative to minimum cutoff"*), giving counselors concrete talking points during the intake interview.
- **Audit Trails & Privacy:** Benchmark evaluations are advisory snapshots stored immutably for auditability and accreditation evidence.

---

## 2. The 5-Step Stepped Ladder per Program

When calibrating a degree program, benchmark authors must specify **exactly five archetype rows** for each curriculum offering. This stepped structure establishes clear mathematical decision boundaries in the TabPFN in-context attention space:

| Tier | Archetype Level | Purpose & Profile | What it Teaches the Engine |
|:---:|:---|:---|:---|
| **Tier 1** | **Honors High** | Exemplary applicant (top 10% of intake cohort): high GWA (91.0–96.0+), priority aligned SHS strand, high core percentiles (85–95+). | Establishes the ideal upper anchor for highest compatibility ($90\%+$). |
| **Tier 2** | **Solid Regular** | Typical successful student meeting all departmental criteria comfortably: GWA 85.0–89.0, standard aligned strand, solid percentiles (72–82). | Teaches the core distribution of students who persist and graduate in good standing. |
| **Tier 3** | **Minimum Cutoff** | **The strict lower boundary** accepted by the department. Authoritative passing cutoff used for the radar polygon line and `passed_cutoff` gate. | Teaches the exact demarcation line between admissible and non-admissible profiles. |
| **Tier 4** | **Cross-Strand / Non-Traditional** | High-aptitude applicant from a non-priority strand (e.g., HUMSS or ABM with high math applying for BSIT/BSCE, or STEM applying for BSHM). | Prevents rigid strand gatekeeping; rewards strong cognitive capacity even when high school track differed. |
| **Tier 5** | **Below Cutoff (Negative Anchor)** | Borderline failing / excluded applicant (`target_class = 0`). Must carry realistic non-aligned RIASEC interests, **not all zeroes**. | Teaches the model where the compatibility probability *must drop*. Realistic values prevent distribution collapse. |

---

## 3. Feature Input Standards

Each row in the benchmark calibration sheet contains standardized features aligned with the institutional ICAT battery and DepEd Form 138:

### A. Mandatory Academic Background
- **`gwa` (Grade 12 General Weighted Average):** Percentage scale from `75.0` to `98.0` (e.g., `88.5`).
- **`shs_strand` (Senior High School Strand):** The priority or recognized strand for that tier:
  - `STEM`, `TVL-ICT`, `HUMSS`, `ABM`, `GAS`, `TVL-HE`, `TVL-Agri`.

### B. Mandatory Aptitude Battery (6 ICAT Percentiles, 0–100)
Every archetype row must define target percentiles for the campus's active aptitude catalog:
1. **`gen_ability` (`LOGIC`):** General abstract reasoning, logic, and pattern completion.
2. **`verbal_apt` (`PROFILE_VERBAL`):** Reading comprehension and verbal deduction.
3. **`num_apt` (`PROFILE_QUANT`):** Quantitative calculation, algebra, and numerical reasoning.
4. **`spatial_apt` (`SPATIAL`):** 2D/3D geometric rotation and spatial perception.
5. **`perceptual_apt` (`MEMORY`):** Visual observation speed, clerical accuracy, and detail detection.
6. **`manual_dexterity` (`LANGUAGE`):** Fine motor coordination and perceptual-motor response.

### C. Optional Secondary Grades (DepEd Form 138)
- **`shs_math` / `shs_sci` / `shs_eng`:** Final Grade 12 subject ratings (`75.0` to `100.0`).
- **Missingness Rule:** Leaving these cells blank or `null` is **fully supported without penalty**. NEXIAM’s TabPFN worker preserves `NaN` in attention masks so applicants without secondary transcripts are not disadvantaged.

### D. Optional Career Interests (Holland RIASEC Themes)
- Binary indicator flags (`0` or `1`) across the 6 Holland vocational themes:
  - **`riasec_r` (Realistic):** Practical, hands-on, mechanical, physical.
  - **`riasec_i` (Investigative):** Analytical, scientific, intellectual, inquisitive.
  - **`riasec_a` (Artistic):** Creative, expressive, original, independent.
  - **`riasec_s` (Social):** Helping, teaching, counseling, cooperative.
  - **`riasec_e` (Enterprising):** Persuasive, leadership, entrepreneurial, assertive.
  - **`riasec_c` (Conventional):** Structured, organized, detailed, data-oriented.
- *Negative Anchor Rule:* For Tier 5 rows, assign genuine non-aligned RIASEC interests (e.g., an Art/Social profile for BS Computer Science) rather than setting all flags to `0`.

---

## 4. Calibration & Import Workflow

Follow this four-step institutional procedure to calibrate and deploy benchmarks:

```
┌──────────────────┐      ┌──────────────────┐      ┌──────────────────┐      ┌──────────────────┐
│  1. Toolkit CSV  │ ──>  │  2. Stakeholder  │ ──>  │  3. Studio       │ ──>  │  4. Activation  │
│     Drafting     │      │     Sign-Off     │      │     Import       │      │     for Cycle    │
└──────────────────┘      └──────────────────┘      └──────────────────┘      └──────────────────┘
```

1. **Step 1: Download & Populate Toolkit Template**
   - Access the offline calibration spreadsheet: `docs/data-gathering/NEXIAM_Admission_Benchmark_Template.csv` (or `.xlsx`).
   - Populate all 5 tiers for each active degree program (e.g., 10 programs $\times$ 5 tiers = 50 rows).
2. **Step 2: Stakeholder Review & Psychometrician Sign-Off**
   - Convene with the campus psychometrician and respective Department Chairs / Program Heads.
   - Verify that Tier 3 cutoffs reflect genuine departmental retention standards (e.g., BS Nursing GWA $\ge 85.0$, BS Computer Science Math Percentile $\ge 78$).
   - Confirm that Tier 5 negative anchors carry plausible sub-cutoff scores.
3. **Step 3: Navigate to TabFM Studio in NEXIAM**
   - Log in with authorized Guidance credentials (`guidance_counselor` or `system_admin`).
   - Go to: **Setup** $\rightarrow$ **Admission Support** $\rightarrow$ **TabFM Studio** (`/setup/admission-support/tabfm`).
   - Click the **Benchmarks** tab and review existing benchmark sets.
4. **Step 4: Import & Activate Benchmark Set**
   - Click **Import Benchmarks**, select your calibrated CSV or JSON file, and confirm import.
   - Click **Activate for Academic Cycle** to link the benchmark set to the current intake period.
   - *Result:* NEXIAM generates an SHA-256 cryptographic provenance hash (`benchmark_hash`), locking the set against untracked tampering.

---

## 5. Studio Verification (Simulation Sandbox)

Before orientation or consultation advising day begins, verify the calibrated benchmarks inside the live system:

1. In **TabFM Studio** (`/setup/admission-support/tabfm`), switch to the **Simulation Sandbox** tab.
2. **Test Typical Applicant Profiles:**
   - **Test Case A (STEM High Achiever):** Set GWA to `92.0`, strand to `STEM`, Math/Quant to `88`, Logic to `85`.  
     *Expected Result:* BSCS, BSIT, or BSCE should rank #1 with Compatibility Index $\ge 85\%$ and `Passed Cutoff: Yes`.
   - **Test Case B (HUMSS Cross-Strand with Strong Logic):** Set GWA to `89.0`, strand to `HUMSS`, Verbal to `90`, Logic to `82`, Math to `76`.  
     *Expected Result:* Communication / Education programs rank highest; BSIT shows Moderate Match ($70\%\text{–}75\%$) reflecting Tier 4 cross-strand capability.
   - **Test Case C (Sub-Threshold Profile):** Set GWA to `77.0`, strand to `GAS`, all percentiles to `60–64`.  
     *Expected Result:* Technical programs drop below $65\%$ (`Below Threshold`), displaying *"Score gap relative to minimum cutoff"*.
3. **Inspect Real-Time Radar & Provenance:**
   - Confirm that the radar chart polygon accurately plots against the newly calibrated Tier 3 dashed cutoff line.
   - Verify the engine status badge displays **`Active · Benchmarked`** and the inference worker reports `TabPFN Transformer` or `Calibrated Prior Kernel`.
4. When simulation results align with institutional expectations, mark the benchmark calibration as **Ready for Advising**.
