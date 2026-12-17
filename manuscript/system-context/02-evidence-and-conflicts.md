# System Evidence, Architectural Conflicts & Open Questions

This document details the grounded discrepancies between historical system assumptions, capstone manuscript claims, and executable greenfield reality. It serves as an audit ledger so that researchers do not inadvertently present unverified proposals or interim engineering states as verified capstone facts.

---

## 1. Primary Conflict Register

### Conflict 1: ICAT Expansion & Subtest Composition
- **Manuscript Draft Claim (Chapter 1, §1.6):** Expands ICAT with a typo as *"Ilocos Sur Polytechnic State College College Admission Test"* and asserts unverified fixed psychometric properties.
- **System & Institutional Reality (`SRC-SPEC-01`, `GLOSSARY.md`, Founder Lock 2026-10-08):**
  - **Reconciled Name:** **ICAT — ISPSC College Admission Test** (formal: *Ilocos Sur Polytechnic State College Admission Test*).
  - Evaluates the **6 Aptitude Subtests** (General Ability, Verbal, Numerical, Spatial, Perceptual, Manual Dexterity).
  - RIASEC career interest dimensions are supported as an **optional, forward-compatible preparation** for upcoming institutional test revisions without claiming RIASEC is part of the current cognitive battery.
- **Evidence Status:** `[RESOLVED & RECONCILED]`
- **Prescribed Academic Handling:** Use **"ICAT — ISPSC College Admission Test"**. Retain Chapter 1 as defended; in Chapters 2 and 3, explain that the software models the ICAT flexibly as a versioned `TestInstrument` with 6 Aptitude Subtests, while optional RIASEC profiles anticipate upcoming institutional standards.
### Conflict 2: Automated OMR Grading vs Mark Recognition
- **Manuscript Draft Claim (Chapter 3, SO2):** Describes "Automated OMR Grading" where sheet scanning immediately produces final student grades.
- **System Reality (`SRC-SPEC-05`, `GF-06`):** The system enforces a strict 4-stage pipeline:
  1. *Optical Recognition:* Inference worker detects bubble circles and emits fill probabilities (`OmrDetectedItem`).
  2. *Uncertainty Review:* Low-confidence bubbles or multi-marked items enter a human review desk (`OmrItemReview`).
  3. *Key Application:* Clean observations are evaluated against a Booklet Set answer key (`EvaluateItemResponses`).
  4. *Score Finalization:* Finalized scores are immutably signed and committed by a designated Test Administrator.
- **Evidence Status:** `[IMPLEMENTED-TESTED]`, but physical scanner qualification is `[UNVERIFIED - HARDWARE PENDING]` (synthetic digital fixtures pass; physical paper test-kit qualification matrix is open).
- **Prescribed Academic Handling:** Clearly separate *optical bubble recognition* from *attributable scoring review*. Do not claim 100% autonomous grading without human oversight.

### Conflict 3: TabFM Foundation Model vs K-Means Recommender
- **Manuscript Draft Claim (Chapter 2 & 3):** Mentions adaptive student course recommendations driven by TabPFN or historical K-Means clustering.
- **System Reality (`SRC-SPEC-04`):**
  - **TabFM / TabPFN:** The Prior-Labs `tabpfn-v3-classifier` checkpoint is containerized, and offline synthetic proof passed on CPU. However, active HTTP inference is backed by an in-context pairwise compatibility matcher.
  - **YuKee / K-Means:** Standalone clustering from the 2025 predecessor study is on **formal standby** awaiting verified `.joblib` model artifact packages. It does not actively generate recommendations in current production builds.
- **Evidence Status:** `[IMPLEMENTED-TESTED - PARTIAL INFERENCE]`
- **Prescribed Academic Handling:** Refer to the recommendation component as an *evidence-based program compatibility engine* using benchmark exemplars and tabular foundation model priors. Do not claim production deployment of YuKee K-Means clustering.

### Conflict 4: Admission Clearance vs College Matriculation (Enrollment)
- **Manuscript Draft Claim:** Suggests that NEXIAM completes the college enrollment process.
- **System Reality (`SRC-SPEC-02`, `SRC-OMP-01`):** NEXIAM's lifecycle strictly terminates at **Admission Clearance** (Registrar verification that entrance criteria are met) and the physical **Enrollment-Sheet Handoff** (issuing the paper authorization slip). The university's official matriculation (accounting, registrar subject load, student ID card creation) is managed by external institutional systems.
- **Evidence Status:** `[IMPLEMENTED-TESTED]`
- **Prescribed Academic Handling:** Explicitly define NEXIAM as an *Admission, Assessment, and Consultation Management System*, not an end-to-end Student Information System (SIS).

### Conflict 5: Examination Scheduling Defaults (Simple vs Assigned)
- **Manuscript Draft Claim:** Asserts that NEXIAM provides automated spatial desk seating arrangements for examinees.
- **System Reality (`openspec/changes/exam-seating-mode-and-booklet-distribution-policy/`):** By founder lock, the operational default is **Simple Capacity** (booking a room up to its seat limit without specifying spatial seat numbers). Spatial desk grids and assigned seat codes are gated behind an optional institutional policy toggle (`enable_seating_arrangements = false` by default).
- **Evidence Status:** `[IMPLEMENTED-TESTED]`
- **Prescribed Academic Handling:** Describe room-capacity scheduling as the primary institutional workflow; present spatial desk assignment as a configurable advanced policy.

### Conflict 6: Program Quota Enforcement (Blocking Stop vs Advisory Baseline)
- **Manuscript Draft Claim:** Assumes hard-coded quota enforcement where the system blocks admission once regular course capacity is met.
- **System & Operational Reality (Founder Lock 2026-10-08):**
  - Quotas are maintained as an **Advisory Planned vs. Actual Baseline**.
  - The system removes blocking `abort(422)` errors to prevent operational counter deadlocks in a state university.
  - Visual threshold badges (`Normal <100%`, `At Capacity 100%`, `Over-Quota +X`) trigger department referrals and provide variance data for faculty/section justification.
- **Evidence Status:** `[RESOLVED & RECONCILED]`
- **Prescribed Academic Handling:** Describe program quotas as an *advisory enrollment capacity planning baseline* enabling demand tracking, department referrals, and institutional reporting.

### Conflict 7: "Intake" Terminology vs "Admissions & Applications"
- **Manuscript Draft Claim:** Uses foreign/corporate terms like "Applicant Intake", "Intake Review", and "Intake Window".
- **System & Operational Reality (Founder Lock 2026-10-08):**
  - The term **"Intake" is completely deprecated and removed**.
  - Replaced with **"Admissions"** (institutional domain) and **"Application"** (student transaction and review).
  - Universal public identifier is the **Notice of Admission Number (NOA No.)**, matching ISPSC Tagudin campus practice.
- **Evidence Status:** `[RESOLVED & RECONCILED]`
- **Prescribed Academic Handling:** Use "Admissions" and "Application Submission/Review" across all chapters, tables, and plates; cite "NOA No." as the authoritative identifier.

---

## 2. Research Methodology & Sampling Gaps

### Gap 1: Evaluation Participant Sampling Basis (263 Planned)
- **Documented Plan (Appendix N, §2.4):**
  - Registrar Staff: 3 (Census)
  - Guidance Staff: 2 (Census)
  - Academic Leaders / Deans: 3 (Purposive: CAS, CBME, CTE)
  - First-Year Students: 255 (Purposive / Convenience)
  - **Total:** 263 Planned Evaluators
- **Current Status:** The baseline survey collected n=22 responses (Round 1: 12, Round 2: 10). The planned 255-student post-test evaluation cohort is **unverified in terms of actual completed responses**.
- **Prescribed Academic Handling:** Chapter 3 result tables (Tables 3.5–3.8) must remain designated as *blank reporting structures* until actual evaluation sessions are executed and logged. Never report planned numbers as collected findings.

### Gap 2: Research Participant Informed Consent & Legal Claims
- **Observation (`SRC-OMP-01`):** Appendix J drafts assert strict compliance with Republic Act No. 10173 (Data Privacy Act of 2012) and include institutional consent boilerplate.
- **Current Status:** Formal institutional ethics clearance and signed stakeholder consent protocols remain pending validation.
- **Prescribed Academic Handling:** Treat consent notices in working instruments as draft protocols. Ensure all public exports are scrubbed of identifiable participant names.

---

## 3. System Implementation Status Summary Table

| Functional Domain | Intended Architecture (GF) | Current Runtime State (`system/`) | Tested Evidence | Known Implementation Gaps |
|---|---|---|---|---|
| **Public Portal & Intake** | Self-service application intake with PSGC address selector & one-time access key | Implemented | 19 Pest tests / 244 assertions | DepEd/CHED public school database API is partial; HEIDA Region I list bundled |
| **Exam Scheduling** | Simple capacity sessions with room quotas & proctor duty assignment | Implemented | 12 Pest tests / 178 assertions | Seating grid disabled by default; alternate Booklet sets gated |
| **Live Monitoring** | Real-time candidate attendance (`present`/`absent`/`void`) | Implemented | 68 Pest tests / 771 assertions | QR camera scanning requires physical device confirmation |
| **OMR Sheet Authoring** | Multi-page PDF/image ingestion with 2.5mm bubble threshold & paired option tokens | Implemented | 48 physical challenge tests; Vitest studio suite | Real printed institutional capture & printer provenance matrix pending |
| **Psychometric Scoring** | Versioned test instruments, subtests, raw metrics, and norm packages | Partial Implementation | Unit tests on `NativeBundle` | Studio context disconnected from Profile; Norm packages UI absent |
| **Decision Support (TabFM)** | TabPFN compatibility score + honest hexagon radar comparison | Implemented | 14 Pest tests / 9 Python worker unit tests | YuKee K-Means model on standby; CPU inference optimized |
| **Case Communications** | URL-isolated token messaging between applicants and departments | Implemented | 101 Pest / 28 Vitest / 13 Concurrency tests | Requires active Compose environment; push notifications disabled |
| **Admission Clearance** | Registrar clearance sign-off & physical enrollment-sheet handoff | Implemented | 68 Pest tests / 771 assertions | Paper specimen validation pending; external enrollment excluded |
| **Staff Authentication** | Fortify headless auth, TOTP 2FA, QR activation vouchers | Implemented | Full Auth test suite green | Argon2id fallback requires physical SMS/paper handoff |
