# Architecture Design: Academic Department Quota, Communication, and Triage Feedback Interface

**Document ID:** ARCH-ACAD-01  
**Category:** System Design & Domain Architecture  
**Status:** Settled System Design Blueprint (For Future Implementation & Manuscript Alignment)  
**Target Roles:** College Deans, Academic Program Heads, Guidance Counselor / Psychometrician  
**Related Documents:**  
* `docs/architecture/ADMISSION_SUPPORT_ENGINE_DYNAMIC_ARCHITECTURE.md`  
* `docs/architecture/ADMISSION_SUPPORT_ENGINE_EXTENSION_GUIDE.md`  
* `docs/dfd-level-0.d2`, `docs/dfd-level-1.d2`  
* `manuscript/sections/04_appendices/04_1_diagrams_and_visual_models_persisted.md`

---

## 1. Executive Summary & Problem Context

In traditional campus enterprise systems, academic leaders (College Deans and Academic Program Heads) are either completely excluded from admission testing workflows or burdened with traditional IT account credentials (usernames, complex passwords, periodic password expirations, and HR onboarding). 

Because academic heads interact with admission testing episodically rather than through daily transactional encoding (setting annual quotas, reviewing candidate rosters, communicating program-specific aptitude priorities, and handling rare discretionary waiver/appeal referrals), requiring traditional credential accounts creates high friction and low adoption.

Furthermore, field interviews at ISPSC Tagudin revealed an institutional hierarchy distinction:
* **College Deans** possess the formal administrative authority to endorse student waivers, appeals, and discretionary admissions for borderline or oversubscribed programs.
* **Academic Program Heads** manage departmental class sections, room allocations, and curriculum-specific competencies.

This document formalizes the **Frictionless Scoped Department Key Access Model** and the **Psychometrician Feedback Loop**, connecting academic leadership to the Guidance Office's in-context TabPFN decision support.

---

## 2. Frictionless Access Model: Scoped Department Access Key

To eliminate credential fatigue and account onboarding overhead, NEXIAM provides academic department access through a **Scoped Department Access Key / Attributable Magic Token**, analogous to the applicant portal's Access Key:

```mermaid
flowchart LR
    Dean["College Dean / Program Head"] -->|"Access via Scoped Key / Magic Link<br/>(e.g., /academic/portal?key=CAS-2026-XXXX)"| Gateway["Academic Gateway Guard"]
    Gateway -->|"Scope Validation"| AuthScope["Scoped Session Context<br/>(Restricted to Assigned College / Programs)"]
    AuthScope --> Dash["Departmental Quota & Candidate Dashboard"]
```

### Key Principles:
1. **Zero Traditional Password Management:** Academic leadership receives an attributable, high-entropy department key (issued by HR or Registrar Admin per cycle). No password resets or account lockouts.
2. **Read-Heavy Visibility:** Deans and Program Heads view real-time quota capacity bars (Target vs. Slotted vs. Remaining), incoming candidate tallies, and sub-test score distributions for applicants targeting their specific programs.
3. **Data Protection Isolation (RA 10173):** Academic heads cannot see raw bubble images, private counseling notes, or candidate records targeting other colleges.
4. **No Destructive Write Access:** Academic leadership cannot modify test scores, override OMR readings, or alter institutional conversion scales.

---

## 3. Departmental Capabilities & Functional Interfaces

| Capability | Operational Description | Traced Feature |
|---|---|---|
| **Real-Time Quota Tracking** | Live visualization of departmental capacity across degree programs (e.g., BSIT, BSBA, BSN) with threshold alerts when quotas approach capacity. | Stage 1 & Stage 7 |
| **Pre-Enrollment Candidate Slates** | Dynamic rosters of applicants recommended or advised for the department's programs, sortable by entrance test rank and SHS strand. | Stage 7 |
| **Referral & Follow-Up Adjudication** | Reviewing "hard cases" referred by Guidance (e.g., borderline applicants, quota appeal candidates) and recording formal administrative endorsements (`Endorsed`, `Alternative Recommended`, or `Declined`). | Stage 6b & Stage 7 |
| **Department Criteria Communication Channel** | A structured communication interface allowing Deans and Program Heads to formally relay curriculum priorities and admission preferences to the Guidance Office. | Stage 6b |

---

## 4. The Psychometrician Feedback Loop: How Program Needs Adapt TabPFN Triage

The core innovation of this interface is the closed feedback loop between **Academic Department Heads / Deans** and the **Guidance Counselor / Psychometrician**:

```mermaid
flowchart TD
    subgraph Step1 [1. Academic Department / Dean]
        D1["Review Quotas & Incoming Applicant Cohorts"]
        D2["Relay Program Requirements via Communication Channel<br/>(e.g., 'BSIT requires higher Numerical & Spatial aptitude';<br/>'BSN prioritizes Science and Dexterity')"]
    end

    subgraph Step2 [2. Guidance Office / Psychometrician]
        G1["Receive Department Preferences in Consultation Studio"]
        G2["Tune Curriculum Benchmark Exemplars & Indicator Weights<br/>(Adjusting reference vectors for specific programs)"]
    end

    subgraph Step3 [3. TabPFN Tabular Foundation Model]
        T1["In-Context Bayesian Inference<br/>(Zero Weight Retraining / Pre-Trained Weights Remain Frozen)"]
        T2["Natively Handles Structural Missingness via Built-in Missingness Channels"]
        T3["Single Forward Calculation against Updated Exemplar Tensor"]
    end

    subgraph Step4 [4. Guidance Consultation Workbench]
        C1["Dynamic Program Compatibility % & Primary Feature Drivers"]
        C2["Attributable Human Consultation Decision Confirmed with Student"]
    end

    Step1 --> Step2 --> Step3 --> Step4
```

### Why TabPFN Enables This Evolution:
* **The Classical ML Bottleneck:** In traditional machine learning (K-Means, Random Forests, XGBoost), changing program criteria requires re-gathering training samples, retraining network weights, risking small-cohort overfitting ($N \approx 700$), and redeploying backend code.
* **The TabPFN In-Context Advantage:** TabPFN (`Hollmann et al., 2025`) treats applicant evaluation as an in-context learning problem. When the Psychometrician updates the exemplar benchmark dataset representing a department's ideal student profile, TabPFN evaluates applicant compatibility against that new context **instantaneously in a single forward pass**.
* **Phased Data Model Evolution:**
  * *Phase 1 (Current Baseline):* Senior High School Strand + Grade 12 GWA + 6 ICAT Cognitive Sub-Tests (General Ability, Verbal, Numerical, Spatial, Perceptual, Manual Dexterity).
  * *Phase 2 (Future Granularity):* Granular subject marks (Grade 11/12 Math, Science, English) or standardized vocational interest profiles (Holland RIASEC). If an applicant lacks granular subject marks, TabPFN's native missingness channels evaluate the baseline without synthetic penalties or imputation bias.

---

## 5. Architectural Alignment with DFDs and Use Case

This design directly validates the authoritative system diagrams:
* **Use Case Diagram (`new-usecase-diagram.jpg`):** `PROGRAM HEAD` connects to `LOG-IN` (via Scoped Key) and `CONSULTATION` (criteria relay and follow-up review).
* **DFD Level 0 (`new-DfD-level-0.png`):** The entity is explicitly titled **`Program Head or Dean`**, receiving consultation cases and pre-enrollment lists, and inputting program quotas and endorsement decisions.
* **DFD Level 1 (`new-DfD-Level1.drawio.png`):** Process 10 (`Release & Consultation`) and Process 11 (`Validate Enrollment Eligibility`) connect to **`Program Head or Dean`** for follow-up resolution and candidate candidate list generation.

---

## 6. Research & Evaluation Framing (Manuscript Guidance)

* **Operational Reality:** Because Deans and Program Heads operate in a consultative and review capacity rather than as high-frequency daily transactional encoders, they should be evaluated as a **targeted, purposive sample of key participating academic heads/deans** (representing active programs with high quota contention such as CBME and CAS/IT), or their feedback should be reported through a qualitative usability walkthrough, preventing survey collection bottlenecks while maintaining rigorous representation.
