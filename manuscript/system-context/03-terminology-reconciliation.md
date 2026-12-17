# Comprehensive Domain Terminology Reconciliation

This document establishes the reconciled vocabulary for NEXIAM, harmonizing language across the canonical domain dictionary (`GLOSSARY.md`), foundational architecture contracts (`GF-04`, `GF-21`), active OpenSpecs, conversational decision audits (`SRC-OMP-01`, `SRC-OMP-02`), and the capstone manuscript drafts.

---

## 1. Domain Framing: Admissions vs. Application vs. Removal of "Intake"

A major operational correction from campus reality is the **complete deprecation and removal of the term "Intake"**. "Intake" is corporate/foreign jargon; in Philippine state universities (such as ISPSC Tagudin), students and personnel operate strictly under the concepts of **Admissions** and **Applications**.

```
┌────────────────────────────────────────────────────────────────────────────────────────┐
│  ❌ INTAKE           ──►  COMPLETELY REMOVED & BANNED                                  │
│                          (Corporate/foreign jargon; never used by Philippine colleges) │
├────────────────────────────────────────────────────────────────────────────────────────┤
│  🏢 ADMISSION(S)     ──►  THE INSTITUTIONAL MANDATE & DOMAIN                           │
│                          (The university process of admitting qualified applicants)    │
├────────────────────────────────────────────────────────────────────────────────────────┤
│  📝 APPLICATION      ──►  THE STUDENT'S TRANSACTION & FORM                             │
│                          (The actual form filled, submitted, and verified by staff)    │
└────────────────────────────────────────────────────────────────────────────────────────┘
```

| Old / Deprecated Jargon | Reconciled Canonical Term | Exact Context & Operational Usage |
|---|---|---|
| *"Applicant Intake"* | **Application Submission** | Student completing and submitting form at `/apply` |
| *"Intake Review"* | **Application Review & Verification** | Registrar staff reviewing credentials at counter |
| *"Intake Source"* | **Application Channel** | `Online Public`, `Staff Counter`, or `Batch Import` |
| *"Intake Acceptance"* | **Application Acceptance** | Transitioning status from `Pending` to `Accepted` |
| *"Intake Requirements"* | **Admission Requirements** | Document checklist (Form 138, Good Moral, PSA Birth Certificate) |
| *"Intake Window"* | **Application Period** | Scheduled dates in an Academic Cycle |
| *"Admissions Management"* | **Admissions** | The overarching institutional domain and Registrar function |

---

## 2. Universal Identifier: Notice of Admission Number (NOA No.)

The institution does **not** issue a generic "Applicant Number" or raw "Reference Code". In real campus practice, the Registrar issues an official **Notice of Admission (NOA)** slip. The identifier is the **NOA Number (NOA No.)** (e.g., `NOA-2026-0142`).

```
┌────────────────────────────────────────────────────────────────────────┐
│                        NOA NUMBER (e.g. NOA-2026-0142)                 │
├────────────────────────────────────────────────────────────────────────┤
│  1. ADMISSIONS: Printed on physical Notice of Admission slip & portal  │
│  2. EXAMS: Shaded/written on the ICAT Answer Sheet as examinee ID      │
│  3. SCORING: OMR computer vision reads the NOA No. to bind test scores │
│  4. RESULTS: Printed on official Certificate of Rating & Result Sheets │
│  5. CLEARANCE: Registrar uses the NOA No. to pull up pre-enrollment    │
└────────────────────────────────────────────────────────────────────────┘
```

* **Database representation:** Column `reference_code` (e.g., `NOA-2026-00123`).
* **UI, Printed Slips & Manuscript representation:** Always displayed as **NOA No.** or **Notice of Admission No.**

---

## 3. Subject Identity & Research Participant Classification

The following distinctions are strictly enforced across the manuscript:

| Term | Exact System Meaning | Context & Boundaries | Prohibited / Deprecated Usage |
|---|---|---|---|
| **Applicant** | A prospective student who has submitted an application for admission. | Active from application submission until admission clearance or dismissal. | Do *not* refer to an applicant as a "student" before institutional enrollment. |
| **Examinee** | An applicant who is confirmed on an examination session roster and is taking or has taken the ICAT. | Applicable during Stage 3 (Scheduling) and Stage 4 (Examination Day). Bounded by `ExamAssignment`. | Do *not* use "examinee" to describe applicants browsing public notices or waiting for initial application approval. |
| **Enrolled Student** | A matriculated individual who has completed all external campus registration and tuition procedures. | External to NEXIAM. NEXIAM stops at admission clearance and enrollment-sheet handoff; it does not track active campus student rosters. | Do *not* claim NEXIAM manages "enrolled students" or campus academic records (SIS/LMS scope). |
| **Research Participant / Evaluator** | A human being participating in the capstone study by executing standardized simulation tasks and completing the TAM questionnaire. | Methodological entity (n=263 planned across 4 cohorts). In the study, actual first-year college students act as *evaluators* operating simulated applicant accounts. | Do *not* confuse the evaluation participant cohort (first-year volunteers) with real admission candidates. |
| **Simulated Persona** | A pre-seeded, synthetic test account (e.g., `Celia`, `PORT-DEFL`) used during task evaluation or development testing. | Created deterministically via `demo:stage` or seeders; possesses known milestones, scores, and mock records. | Never present synthetic test personas as real institutional applicants in research results. |

---

## 4. Test Architecture, Instruments & Psychometrics

In accordance with root `GLOSSARY.md` and `SRC-SPEC-01`, psychometric definitions are strictly decoupled from physical paper layouts:

### Institutional Entrance Test Naming
* **Official Reconciled Name:** **ICAT — ISPSC College Admission Test**  
  *(Formal expanded form: Ilocos Sur Polytechnic State College Admission Test; resolves accidental duplicate "College" typo in early drafts).*

### The 6 Aptitude Components (Subtests)
The test measures 6 cognitive dimensions. We preserve the term **"Aptitude"** while replacing the informal legacy database term *"Aptitude Area"* with **Aptitude Subtests**:
1. **General Ability**
2. **Verbal Aptitude**
3. **Numerical Aptitude**
4. **Spatial Aptitude**
5. **Perceptual Aptitude**
6. **Manual Dexterity**

```
┌────────────────────────────────────────────────────────────────────────┐
│               TEST INSTRUMENT (ICAT — ISPSC College Admission Test)   │
├────────────────────────────────────────────────────────────────────────┤
│  Subtest 1: Verbal Reasoning           Subtest 2: Numerical Aptitude   │
│  (Named test division; 40 items)       (Named test division; 30 items) │
└───────────────────┬───────────────────────────────────┬────────────────┘
                    │                                   │
                    ▼                                   ▼
┌───────────────────────────────────────┐ ┌──────────────────────────────┐
│       APTITUDE CONSTRUCT              │ │     MAPPING BLOCK            │
│  Psychological attribute measured     │ │  Plotted bubbles on page     │
│  (e.g., Verbal Aptitude)              │ │  (e.g., Sheet Page 1, Q1-40) │
└───────────────────────────────────────┘ └──────────────────────────────┘
```

| Term | Canonical Definition (`GLOSSARY.md`) | System Entity / Scope | Conflicting / Deprecated Terms |
|---|---|---|---|
| **Test Instrument** | An identified assessment with an edition or form, administration instructions, scoring rules, and intended interpretation. | `TestInstrument` (e.g., "ICAT Form 2026"). | *Avoid:* Calling an answer sheet a "test instrument". |
| **Aptitude Subtest** | A named part of a test instrument evaluating a specific cognitive trait. | `TestSubtest`. A subtest may span multiple answer-sheet mapping blocks. | *Avoid:* "Aptitude area" or "Domain one". |
| **Answer-Sheet Mapping Block** | A grouped layout of physical answer coordinates on a specific paper page. | `NativeMappingBlock` / `OmrTemplateArea`. | *Avoid:* Using "subtest" when referring only to a visual cluster of plotted bubbles. |
| **Aptitude Construct** | The latent psychological ability being assessed. | `AptitudeConstruct`. Distinct from raw item measurements. | *Avoid:* Treating raw subtest scores as identical to latent constructs without psychometric derivation. |
| **Conversion Table / Norm Package** | The standardized reference tables converting unadjusted raw scores into Stanines (1–9) and Percentile Ranks. | `AssessmentNormPackage`. Completely preserved, frozen, and versioned per admission cycle. | Conversion tables are *not* hard-coded in logic; they are versioned reference data. |

---

## 5. Scoring & Computer-Vision OMR Processing

| Term | Canonical Definition (`GLOSSARY.md`) | Technical Nuance & Verification State | Prohibited Assumptions |
|---|---|---|---|
| **Item Observation** | The detected optical mark, verified absence of a mark, or unresolved ambiguity recorded for a single item. | Emitted by OMR inference worker as `detected_items`. Does *not* indicate whether the response is correct. | Do *not* claim an optical observation is a score before key comparison. |
| **Item Score** | The numerical points awarded to an item under the applicable scoring rule and answer key. | Result of `EvaluateItemResponses(observations, answer_key)`. | Item scores are binary (0/1) or weighted; distinct from norm conversions. |
| **Raw Metric** | An unadjusted numerical summary before norm conversion (sum of correct item scores). | Units and validity belong strictly to the test instrument specification. | Do *not* report raw scores as percentile ranks. |
| **Stanine** | A standard nine-point scale (mean 5, SD 2) used for institutional band ranking (1=Very Low, 9=Very High). | Formally modeled as discrete integers 1..9. | *Avoid:* Treating stanines as continuous real numbers or raw percentages. |
| **Computer-Vision OMR Pipeline** | Four-stage pipeline: Detection $\rightarrow$ Uncertainty Review $\rightarrow$ Key Scoring $\rightarrow$ Score Finalization. | Verified via digital fixtures; physical scanner qualification matrix open. | Do *not* claim 100% autonomous AI grading without human oversight. |

---

## 6. Examination Operations: Simple-Capacity Default vs Advanced Mode

* **Simple-Capacity Exam (The Standard Operational Default):**
  - Sessions schedule against **Room Capacity** (e.g., 30 slots available $\rightarrow$ 30 applicants assigned).
  - Every examinee receives the **Single Standardized Test Form (OASIS-3 / ICAT Form)**.
  - No complex spatial desk grids, seat-swap interfaces, or alternating Set A / Set B distribution ledgers clutter daily operations.
* **Assigned-Seating & Multi-Set Exam (The Advanced Policy Toggle):**
  - Kept in system architecture as optional policy toggles (`allow_assigned_seating = false`, `allow_alternate_booklet_sets = false` by default).
  - Distracting advanced terms are eliminated from the primary manuscript evaluation narrative and retained as a configurable architectural capability.

---

## 7. Stage 5: Release of Results & Academic Advising

The Guidance Office does **not** advertise a separate clinical "Counseling & Triage" stage. In real campus practice, the milestone is **Release of Results**, during which academic advising is embedded directly:

```
┌────────────────────────────────────────────────────────────────────────┐
│                   STAGE 5: RELEASE OF RESULTS                          │
├────────────────────────────────────────────────────────────────────────┤
│ 1. Physical Result Sheet Handover: Counselor provides printed          │
│    official Certificate of Rating to student during F2F consultation.  │
│ 2. Embedded Academic Advising: Counselor explains stanines and         │
│    Grade 12 GWA against program cutoffs.                               │
│ 3. Honest Hexagon Radar: Displays 6 Aptitude Subtest stanines plotted  │
│    against the degree program benchmark (Cutoff, Regular, Honors).     │
│ 4. Optional Career Interest (RIASEC): Forward-compatible interest      │
│    profile preparing the platform for upcoming institutional standards.│
│ 5. TabPFN Program Compatibility Augmentation: In-context ML model      │
│    estimates multi-factor compatibility (0-100%) and feature drivers   │
│    to augment human counselor judgment; counselor retains sole authority│
└────────────────────────────────────────────────────────────────────────┘
```

---

## 8. Department Referrals & Quota Management

* **Department Referral (Stage 6):**
  - Issued when a student requires academic department evaluation before final admission clearance.
  - **Reason Presets:**
    1. *Slot Capacity Reached (Overflowing):* Program target met; referred for extra capacity review.
    2. *Below Cutoff / Student Insistence:* Student misses benchmark but passionately insists on this course; referred for faculty interview and conditional review.
    3. *Department Skill / Interview Requirement:* Mandatory department trial (e.g. BPEd fitness audition, Nursing interview).
  - Program Head evaluates the candidate and records their **Department Endorsement**.

* **Advisory Quotas (Planned vs. Actual Baseline):**
  - Quotas are **Advisory Baselines**, not hard blocking stops.
  - The system never artificially halts admissions with an `abort(422, 'Quota Full')` error.
  - Visual badges indicate status: `Normal (<100%)`, `At Capacity (100%)`, `Over-Quota (+X)`.
  - The variance between Planned Capacity and Actual Enrolled is projected in **Accomplishment & Cycle Reports** for faculty and section justification.

---

## 9. Admission Clearance & Institutional Handoff (The Boundary)

```
[Release of Results & Advising]
             │
             ├──────────────────────────────────────────┐
             ▼ (Qualified directly)                    ▼ (Referred)
   [Direct Clearance Queue]                   [Department Referral & Interview]
             │                                         │
             └────────────────────┬────────────────────┘
                                  ▼
                    [Ready for Admission Clearance]
                                  │
                                  ▼
                    [Admission Clearance Confirmed]  --> Registrar verification of physical credentials
                                  │
                                  ▼
                    [Enrollment-Sheet Handoff]       --> Physical paper slip issued to applicant
                                  │
         ═════════════════════════╪══════════════════════════════ [NEXIAM BOUNDARY CLOSES] ═══════════
                                  ▼
                    [Institutional Enrollment]       --> External university registration & billing
```

| Term | Exact Definition | Boundary Rule |
|---|---|---|
| **Ready for Admission Clearance** | State where an applicant has qualified exam scores and program endorsement. | Data state: `AdmissionStatus::ReadyForClearance`. |
| **Admission Clearance** | Registrar's official confirmation that an applicant has satisfied all institutional entrance criteria. | Digital transaction: `ConfirmAdmissionClearance`. Does *not* mean the applicant is enrolled in classes. |
| **Enrollment-Sheet Handoff** | The physical recording of issuing an official college enrollment clearance slip to the candidate. | Transaction: `RecordEnrollmentSheetIssue`. NEXIAM's final milestone. |
| **Institutional Enrollment** | External campus registrar registration (fee payment, subject encoding, section assignment, ID cards). | **OUT OF SCOPE.** NEXIAM does not track campus student records. |

---

## 10. Document Delivery: Hybrid Operational Policy

* **Notice of Admission (NOA) / Exam Permit:**
  - **Hybrid:** Available on mobile portal (digital pass with QR) AND 1-click printable on-the-spot at Registrar counter. Proctors accept either paper or phone screen.
* **Certificate of Rating (Test Results):**
  - **Physical Batch Print by Guidance:** Guidance batch-prints physical sheets for face-to-face release and signing.
  - **Permanent Portal Access:** Available permanently for download on the student portal after consultation.
