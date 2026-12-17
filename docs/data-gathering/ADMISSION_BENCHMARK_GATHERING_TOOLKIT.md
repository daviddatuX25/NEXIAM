# NEXIAM Admission Benchmark & Exemplar Gathering Toolkit
**Document Type:** Stakeholder Data Collection Instrument & Psychometric Protocol  
**Target Audience:** Guidance Counselors, Psychometrician, and Program Heads (ISPSC Tagudin Campus)  
**System Target:** NEXIAM In-Context Admission Decision-Support Engine (TabPFN)  
**Date:** 2026-09-30  
**Version:** 1.0.0

---

## 1. Theoretical Grounding: Aptitude vs. Interest

In educational placement and counseling psychology (Dawis & Lofquist, Theory of Work Adjustment; Holland, 1997), course placement rests on two distinct, complementary dimensions:

1. **Aptitude (Capability — "Can they do it?"):**  
   Measured objectively through the **ICAT sub-tests** (Mathematics, Logic/Abstract, Reading Comprehension, Subject Knowledge) and **Grade 12 GWA**. Aptitude measures whether an applicant possesses the cognitive foundations to meet curriculum rigors without failing.
2. **Interest (Inclination — "Will they persist?"):**  
   Captured through stated **Program Preferences** and optional **Holland RIASEC Career Interest Themes**. Interest measures motivation, passion, and likelihood of retention.

> **Core System Rule:** Aptitude establishes the feasibility boundary; Interest steers the guidance dialogue. The model calculates the mathematical compatibility distribution, but the **human counselor integrates aptitude and interest** during the interview.

---

## 2. Why Stepped Ladders? (Boundary Construction in TabPFN)

A naive model with only 2–3 rows per course creates blurry decision boundaries. To build a sharp, reliable probability distribution across programs, we use a **4-Step Qualification Ladder** per degree program.

For each college course, we define 5 distinct exemplar profiles:

| Step / Tier | Archetype Purpose | What it Teaches the Model |
|---|---|---|
| **Tier 1: Priority / Honors** | The exemplary applicant | High GWA, high domain percentile, aligned SHS strand. High probability anchor. |
| **Tier 2: Solid Regular** | The typical successful student | Meets expectations cleanly across all domains with standard effort. |
| **Tier 3: Minimum Admissible** | The strict lower threshold | The lowest combination of GWA and test percentiles the department will accept. |
| **Tier 4: Cross-Strand Non-Traditional** | High aptitude, divergent strand | E.g., A HUMSS student with an 88 Math percentile applying for BSIT. |
| **Tier 5: Sub-Threshold (Negative Anchor)** | Borderline failing / excluded | Just below minimum cutoff. Teaches the model where the probability *must drop to zero*. |

With 8 ISPSC programs $\times$ 5 stepped exemplars = **40 to 50 structured benchmark rows**. This sits in the mathematical sweet spot for Tabular Foundation Models (TabPFN), enabling calibrated multi-class probability estimation.

---

## 3. Data Dictionary: The 11 Benchmark Features

When filling out the worksheet with the psychometrician, each row consists of 11 standardized attributes:

### A. Identifier & Classification
1. **`Program`**: Degree program code (e.g., `BSIT`, `BSN`, `BSCE`, `BSEd-Eng`, `BSEd-Math`, `BSBA`, `BSHM`, `BAT`).
2. **`Tier`**: `Tier 1 (Honors)`, `Tier 2 (Regular)`, `Tier 3 (Minimum)`, `Tier 4 (Cross-Strand)`, or `Tier 5 (Negative/Below)`.

### B. Institutional Aptitude Areas (Dynamically Bound to Active AptitudeArea Catalog)
In NEXIAM, the aptitude vector is dynamically bound to the campus's active institutional testing instrument (GATB/ICAT sub-test catalog in `AptitudeArea`):
3. **`General_Ability`** (`LOGIC`): General cognitive aptitude percentile (`0` to `100`).
4. **`Verbal_Aptitude`** (`PROFILE_VERBAL`): Verbal reasoning and comprehension percentile (`0` to `100`).
5. **`Numerical_Aptitude`** (`PROFILE_QUANT`): Mathematical and numerical calculation percentile (`0` to `100`).
6. **`Spatial_Aptitude`** (`SPATIAL`): Spatial perception and geometric visualization percentile (`0` to `100`).
7. **`Perceptual_Aptitude`** (`MEMORY`): Detail observation, speed, and accuracy percentile (`0` to `100`).
8. **`Manual_Dexterity`** (`LANGUAGE`): Psychomotor coordination / clerical accuracy percentile (`0` to `100`).

### C. Mandatory Academic Background
9. **`SHS_Strand`**: Senior High School track/strand (`STEM`, `HUMSS`, `ABM`, `GAS`, `TVL-ICT`, `TVL-HE`, `TVL-Agri`).
10. **`GWA`**: Grade 12 General Weighted Average on a percentage scale (`80.0` to `95.0`).

### D. Optional Secondary Indicators & Interest
11. **`SHS_Core_Math`**: Final grade in General Mathematics or Statistics (`75` to `100`, or leave *BLANK*).
12. **`SHS_Core_Science`**: Final grade in Earth & Life Science or Physical Science (`75` to `100`, or leave *BLANK*).
13. **`SHS_Core_English`**: Final grade in Oral Communication or Reading & Writing (`75` to `100`, or leave *BLANK*).
14. **`Primary_RIASEC`**: Top 1 or 2 Holland interest codes (`R`, `I`, `A`, `S`, `E`, `C`) as interim optional motivation indicators.
---

## 4. Master Data Collection Worksheet (For Campus Visit)

*Instructions for Psychometrician / Guidance Counselor:*  
Please fill in the benchmark score profiles for each degree program offered at ISPSC Tagudin Campus. If a specific high school subject grade is not strictly prioritized for that program, leave that column blank.

```
┌──────────┬──────────┬───────────┬──────┬──────┬───────┬──────┬──────┬──────┬──────┬──────────┬──────────┬──────────┬──────────────┐
│ Program  │ Ladder   │ SHS       │ GWA  │ Gen  │ Verbal│ Num  │ Spat │ Perc │ Man  │ SHS Math │ SHS Sci  │ SHS Eng  │ Dominant     │
│ Code     │ Tier     │ Strand    │      │ Abil │ Apt   │ Apt  │ Apt  │ Apt  │ Dext │ Grade    │ Grade    │ Grade    │ RIASEC Code  │
├──────────┼──────────┼───────────┼──────┼──────┼───────┼──────┼──────┼──────┼──────┼──────────┼──────────┼──────────┼──────────────┤
│ BSIT     │ Tier 1   │ STEM      │ 91.0 │  85  │  78   │  88  │  82  │  80  │  75  │    92    │    88    │  [BLANK] │ I, R         │
│ BSIT     │ Tier 2   │ TVL-ICT   │ 86.0 │  78  │  72   │  80  │  78  │  75  │  72  │    86    │  [BLANK] │  [BLANK] │ I, R         │
│ BSIT     │ Tier 3   │ GAS       │ 83.0 │  72  │  68   │  75  │  70  │  70  │  68  │    80    │  [BLANK] │  [BLANK] │ I            │
│ BSIT     │ Tier 4   │ HUMSS     │ 88.0 │  80  │  85   │  82  │  75  │  72  │  70  │    85    │  [BLANK] │    90    │ I, A         │
│ BSIT     │ Tier 5   │ GAS       │ 78.0 │  60  │  62   │  65  │  60  │  62  │  58  │    75    │    75    │  [BLANK] │ S, A         │
├──────────┼──────────┼───────────┼──────┼──────┼───────┼──────┼──────┼──────┼──────┼──────────┼──────────┼──────────┼──────────────┤
│ BSN      │ Tier 1   │ STEM      │ 93.0 │  88  │  90   │  80  │  75  │  85  │  88  │    88    │    94    │    92    │ S, I         │
│ BSN      │ Tier 2   │ STEM      │ 88.0 │  82  │  84   │  75  │  72  │  80  │  82  │    84    │    88    │    86    │ S, I         │
│ BSN      │ Tier 3   │ GAS       │ 85.0 │  78  │  80   │  70  │  68  │  75  │  78  │    80    │    82    │    82    │ S            │
│ BSN      │ Tier 4   │ TVL-HE    │ 89.0 │  80  │  82   │  72  │  70  │  82  │  85  │    80    │    84    │    85    │ S, R         │
│ BSN      │ Tier 5   │ TVL-ICT   │ 80.0 │  65  │  68   │  60  │  62  │  65  │  60  │  [BLANK] │    76    │  [BLANK] │ R, C         │
├──────────┼──────────┼───────────┼──────┼──────┼───────┼──────┼──────┼──────┼──────┼──────────┼──────────┼──────────┼──────────────┤
│ BSEd-Eng │ Tier 1   │ HUMSS     │ 92.0 │  85  │  95   │  68  │  70  │  75  │  70  │  [BLANK] │  [BLANK] │    95    │ A, S         │
│ BSEd-Eng │ Tier 2   │ HUMSS     │ 87.0 │  80  │  88   │  62  │  65  │  70  │  68  │  [BLANK] │  [BLANK] │    90    │ A, S         │
│ BSEd-Eng │ Tier 3   │ GAS       │ 84.0 │  75  │  82   │  60  │  62  │  68  │  65  │  [BLANK] │  [BLANK] │    84    │ S            │
│ BSEd-Eng │ Tier 4   │ STEM      │ 88.0 │  82  │  85   │  78  │  75  │  72  │  70  │    85    │    85    │    88    │ S, I         │
│ BSEd-Eng │ Tier 5   │ TVL-Agri  │ 79.0 │  62  │  65   │  55  │  58  │  60  │  60  │  [BLANK] │  [BLANK] │    75    │ R            │
├──────────┼──────────┼───────────┼──────┼──────┼───────┼──────┼──────┼──────┼──────┼──────────┼──────────┼──────────┼──────────────┤
│ BSCE     │ Tier 1   │ STEM      │ 92.0 │  90  │  75   │  92  │  92  │  85  │  80  │    94    │    90    │  [BLANK] │ R, I         │
│ BSCE     │ Tier 2   │ STEM      │ 87.0 │  85  │  82   │  70  │  85  │  80  │  78  │    88    │    85    │  [BLANK] │ R, I         │
│ BSCE     │ Tier 3   │ TVL-ICT   │ 84.0 │  78  │  68   │  80  │  80  │  75  │  75  │    82    │    80    │  [BLANK] │ R            │
│ BSCE     │ Tier 4   │ GAS       │ 88.0 │  84  │  74   │  84  │  82  │  78  │  76  │    85    │    82    │  [BLANK] │ R, I         │
│ BSCE     │ Tier 5   │ HUMSS     │ 80.0 │  68  │  78   │  65  │  65  │  65  │  62  │    75    │    75    │  [BLANK] │ A, S         │
└──────────┴──────────┴───────────┴──────┴──────┴───────┴──────┴──────┴──────┴──────┴──────────┴──────────┴──────────┴──────────────┘

*(Note: Repeat the 5 tiers for remaining campus programs: BSBA, BSHM, BSEd-Math, BAT).*

---

## 5. Stakeholder Communication Protocol (Script for Interview)

When presenting this instrument to the campus psychometrician:

1. **Acknowledge their professional domain:**
   > *"Ma'am/Sir, we know that test scores alone do not dictate a student's destiny. Aptitude measures capability, while interest measures motivation. We designed this decision-support system so that your clinical judgment remains in charge."*
2. **Explain the stepped ladder:**
   > *"Rather than relying on static cutoffs, we want the system to understand what an excellent student, an average student, and a borderline student looks like for each department. We also include a Tier 5 'sub-minimum' row so the model learns where the boundary ends."*
3. **Clarify missing data:**
   > *"If an applicant does not have their Grade 11 science or math grade, that's completely fine. As you see on the sheet, optional fields can be left blank, and our underlying model accommodates missing grades without assigning a zero penalty."*
4. **Clarify future interest testing:**
   > *"We include Holland's RIASEC themes as high-level indicators today. If the college later adopts an official standardized interest battery, the system will ingest those exact scores seamlessly."*
