# NEXIAM Admission Support Engine — Dynamic Aptitude Architecture & Benchmark Management
**Document Version:** 1.0.0  
**Status:** ARCHITECTURAL SPECIFICATION & RESEARCH GROUNDING  
**Target:** Setup Hub Benchmark Management, Dynamic AptitudeArea Binding, and TabPFN Inference  
**Date:** 2026-09-30  
**Authors:** NEXIAM Engineering & Capstone Research Team  

---

## 1. System Role & Capstone Scope Framing

The Admission Support Engine is **one bounded decision-support component** within NEXIAM's larger role-based college admission testing platform. The primary research and engineering contribution of NEXIAM remains the **end-to-end governed operational pipeline**:

1. Registration & intake data management.
2. AI-assisted scheduling & proctoring (offline-resilient).
3. Computer-vision OMR scoring (OpenCV/OMRChecker).
4. Dual-office result verification & release (Registrar & Guidance).
5. Applicant 24/7 self-service portal & digital QR slips.
6. Role-Based Access Control (RBAC) & RA 10173 data privacy governance.
7. **Post-examination course triage decision support (The Admission Engine).**

> **Defense Invariant:** NEXIAM does not make autonomous admission decisions. The engine operates purely as an advisory signal ("Models advise, counselors decide"). All final placement decisions remain exclusively with the human Guidance Counselor via the existing `SetGuidanceProgramPool` Domain Action.

---

## 2. Institutional Aptitude Ground Truth

The actual entrance testing instrument at ISPSC Tagudin Campus utilizes **six aptitude areas** (derived from the General Aptitude Test Battery / ICAT standard), which are already represented in NEXIAM's `AptitudeArea` foundation model:

| Area Code | Official Sub-Test Name | Metric | Function in Counseling |
|---|---|---|---|
| `LOGIC` | **General Ability** | Percentile (0–100) | Overall abstract problem-solving & learning index |
| `PROFILE_VERBAL` | **Verbal Aptitude** | Percentile (0–100) | Language comprehension & communication ability |
| `PROFILE_QUANT` | **Numerical Aptitude** | Percentile (0–100) | Mathematical reasoning & computational facility |
| `SPATIAL` | **Spatial Aptitude** | Percentile (0–100) | Geometric visualization & 3D space perception |
| `MEMORY` | **Perceptual Aptitude** | Percentile (0–100) | Detail observation speed, clerical accuracy |
| `LANGUAGE` | **Manual Dexterity** | Percentile (0–100) | Psychomotor coordination & fine motor accuracy |

### Dynamic Binding Invariant:
The Admission Engine **never hardcodes column names or array keys in code**. It queries the active catalog:
`AptitudeArea::query()->where('is_active', true)->orderBy('display_order')->get()`
and snapshots the active definitions into each versioned benchmark set.

---

## 3. Mathematical Formulation: Pairwise In-Context Learning

### The Modeling Trap of Naive Multi-Class:
If you train or prompt TabPFN with rows like:
`[GWA=78, Math=60, Logic=60] → BSIT`
even if labeled "Tier 5 (Below Cutoff)", a standard multi-class model will associate low scores *with* BSIT and increase its probability.

### The Solution: Applicant-Program Pairwise Evaluation
Instead of a single multi-class guess, the system evaluates **applicant-program compatibility pairs**:

1. **Features in Context ($X$):**
   `[Dynamic Aptitude Percentiles, GWA, SHS Strand, Optional Grades, Candidate_Program_Code]`
2. **Context Labels ($y$):**
   * Tiers 1–4 (Honors, Regular, Minimum, Non-Traditional) are labeled `admissible = 1`.
   * Tier 5 (Below Threshold / Failing) is labeled `admissible = 0`.
3. **Inference for Student Juan:**
   For Juan, the system constructs query rows across all active campus programs:
   - Query 1: `[Juan_Scores, Program="BSIT"]` $\to$ Model outputs $P(\text{admissible}=1) = 0.89$ ($89\%$)
   - Query 2: `[Juan_Scores, Program="BSCS"]` $\to$ Model outputs $P(\text{admissible}=1) = 0.82$ ($82\%$)
   - Query 3: `[Juan_Scores, Program="BSN"]` $\to$ Model outputs $P(\text{admissible}=1) = 0.44$ ($44\%$)

* **Why this is mathematically superior:**
  - Each program match score is an **independent compatibility percentage**, not a forced zero-sum distribution that must arbitrarily add up to 100%.
  - Tier 5 correctly suppresses the match score for courses where the student fails to meet the minimum threshold.

---

## 4. CQRS Architecture & Database Schema

The benchmark training and management system adheres to NEXIAM's strict CQRS rules:

```
┌────────────────────────────────────────────────────────────────────────┐
│ SETUP HUB: /setup/admission-support/benchmarks                         │
│                                                                        │
│ Query: AdmissionBenchmarkSetupQuery                                    │
│ - Reads active benchmark set, active aptitude areas, programs, & tiers │
│                                                                        │
│ Actions (Audited, Locked, Governed by GUIDANCE_SETUP_MANAGE):          │
│ • DraftAdmissionBenchmarkSet (clones active catalog into new draft)    │
│ • UpdateBenchmarkExemplarValues (saves 5-tier values per program)      │
│ • PublishAdmissionBenchmarkSet (freezes schema & content SHA-256)      │
│ • ActivateAdmissionBenchmarkSet (binds published set to academic cycle)│
└───────────────────────────────────┬────────────────────────────────────┘
                                    │
                                    ▼
┌────────────────────────────────────────────────────────────────────────┐
│ DATABASE: Immutable, Versioned Benchmark Storage                       │
│                                                                        │
│ 1. admission_benchmark_sets: Version, status, content_sha256, author   │
│ 2. admission_benchmark_features: Dynamic snapshot of AptitudeArea rows │
│ 3. admission_benchmark_exemplars: 5 tiers per program (40 rows total)  │
│ 4. admission_benchmark_exemplar_values: Normalized numeric/missing vals│
│ 5. admission_benchmark_activations: One active set per academic cycle  │
└───────────────────────────────────┬────────────────────────────────────┘
                                    │
                                    ▼
┌────────────────────────────────────────────────────────────────────────┐
│ COUNSELING RUNTIME: /consultation/applicants/{attempt}                 │
│                                                                        │
│ Query: ConsultationAdmissionSupportQuery (Read-only, non-mutating)     │
│ - Assembles Juan's released score records & academic facts             │
│ - Sends active benchmark context + Juan's vector to Python worker      │
│ - Renders ranked matches & modality checklist on Svelte card           │
│                                                                        │
│ Action: SetGuidanceProgramPool (Human Counselor Decision)              │
│ - Counselor confirms final endorsed programs into student pool         │
└────────────────────────────────────────────────────────────────────────┘
```

---

## 5. Python Inference Worker Contract

The PHP backend dispatches an authenticated JSON payload to the isolated Python container (`system/docker/inference/`):

```json
{
  "task": "admission_pair_match",
  "version": "nexiam.admission.tabpfn.v1",
  "schema": {
    "feature_keys": [
      "aptitude:LOGIC@1",
      "aptitude:PROFILE_VERBAL@1",
      "aptitude:PROFILE_QUANT@1",
      "aptitude:SPATIAL@1",
      "aptitude:MEMORY@1",
      "aptitude:LANGUAGE@1",
      "academic:gwa",
      "academic:strand",
      "candidate_program"
    ],
    "categorical_features": ["academic:strand", "candidate_program"]
  },
  "context": [
    {
      "features": [85, 78, 88, 82, 80, 75, 91.0, "STEM", "BSIT"],
      "target": 1
    },
    {
      "features": [60, 62, 65, 60, 62, 58, 78.0, "GAS", "BSIT"],
      "target": 0
    }
  ],
  "queries": [
    {
      "program_code": "BSIT",
      "features": [88, 80, 85, 84, 82, 79, 89.5, "STEM", "BSIT"]
    },
    {
      "program_code": "BSN",
      "features": [88, 80, 85, 84, 82, 79, 89.5, "STEM", "BSN"]
    }
  ]
}
```

### Worker Response:
```json
{
  "status": "succeeded",
  "execution_time_ms": 38.4,
  "engine": "TabPFN-v2-CPU",
  "results": [
    {
      "program_code": "BSIT",
      "match_score": 0.89,
      "drivers": ["Numerical Aptitude (85)", "STEM Strand"]
    },
    {
      "program_code": "BSN",
      "match_score": 0.44,
      "drivers": ["Science/Perceptual gap relative to benchmark"]
    }
  ]
}
```

---

## 6. Defense Script: Why This Protects Your Research

When panelists ask about the course triage feature during the oral defense, deliver this three-point defense:

1. **"The system is governed, not hardcoded":**  
   *"NEXIAM does not lock admissions to a rigid four-subject formula. Our architecture dynamically queries the college's approved aptitude battery—reflecting the six sub-tests of the ICAT—and allows the Guidance Office to calibrate program benchmarks directly through an administrative interface."*
2. **"Models advise, counselors decide":**  
   *"The model produces non-authoritative compatibility percentages. It possesses zero database write authority. The Guidance Counselor reviews the output alongside student preferences and retains complete discretion to approve or modify the program placement."*
3. **"Integration is the contribution":**  
   *"We are not presenting a standalone machine learning model. Our contribution is the role-governed integration of automated OMR scoring, offline-resilient proctoring, applicant portals, and counselor decision support under Philippine data privacy standards."*
