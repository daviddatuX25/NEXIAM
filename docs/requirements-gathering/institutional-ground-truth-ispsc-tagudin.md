# Institutional Admissions & Testing Ground Truth — ISPSC Tagudin Campus

**Document Authority:** Primary Field Evidence & Office Workflow Validation  
**Source:** Guidance and Counseling Services & Registrar Intake Operations, Ilocos Sur Polytechnic State College (ISPSC), Tagudin Campus  
**Target System:** NEXIAM Greenfield Admissions Management System  
**Status:** VALIDATED FIELD EVIDENCE — Binds requirements traceability, terminology cutover, and default configuration seeds  

---

## 1. Executive Summary & Campus Touchpoint Map

Empirical validation with the Guidance and Counseling Services and Registrar staff at ISPSC Tagudin Campus establishes the concrete 3-visit applicant lifecycle and resolves open questions regarding physical credential custody, applicant identification, exam batching, and results distribution.

```
[Visit 1: Physical Intake]
Applicant arrives on campus -> Registrar Window 1
  ├── Presents physical credentials in long brown envelope + long white folder
  ├── Staff cross-checks portal-encoded data (LRN, Senior High, GWA) against Form 138 (SF9)
  ├── Staff marks credentials verified & labels brown envelope: LAST NAME, FIRST NAME, M.I. & NOA #
  └── Staff issues Notice of Admission (NOA) with NOA Number + Registrar Claim Stub

[Visit 2: Examination Administration]
Applicant arrives at Examination Venue -> ITBR 106 (or designated testing room)
  ├── Applicants batched into examination sessions strictly by NOA Number
  ├── Proctors administer the ISPSC College Admission Test (ICAT)
  └── Answer sheets indexed and batched by NOA Number (Set A / Set B alternating)

[Visit 3: Requirement Check → Result Release → Enrollment Clearance]
Prerequisite Check & Score Release:
  ├── Staff confirm all physical credentials (Form 138, PSA, Good Moral, photos, folders) are complete
  └── Once verified, applicant receives ICAT exam results and participates in course advising
Enrollment Clearance:
  └── Applicant proceeds to enrollment clearance via the existing Eligibility Checker to obtain enrollment form

---

## 2. Institutional Intake Operations (Registrar Window 1)

### 2.1 Physical Credential Requirements

First-phase physical intake is administered at **Registrar Window 1**. Applicants submit physical originals enclosed in mandatory institutional folders:

| Applicant Track | Mandatory Physical Submissions | Verification Invariant |
|---|---|---|
| **Senior High Graduate (Freshman)** | 1. Report Card (Form 138 / SF9 - Original)<br>2. PSA Birth Certificate (SECPA Original)<br>3. Certificate of Good Moral Character (Original)<br>4. Two (2) identical passport-size photos with nametag<br>5. One (1) Long Brown Envelope<br>6. One (1) Long White Folder | Form 138 must have school dry seal/signature and "Eligible for College Admission" notation. GWA must match encoded portal data. |
| **Transferee** | 1. Official Transcript of Records (TOR)<br>2. Honorable Dismissal / Transfer Credential<br>3. PSA Birth Certificate (SECPA Original)<br>4. Certificate of Good Moral Character (Original)<br>5. Two (2) identical passport-size photos with nametag<br>6. One (1) Long Brown Envelope + One (1) Long White Folder | TOR must be evaluated for subject crediting; no derogatory conduct annotations. |
| **ALS Passer** | 1. Certificate of Rating (COR - Original)<br>2. PSA Birth Certificate (SECPA Original)<br>3. Certificate of Good Moral Character (Original)<br>4. Two (2) identical passport-size photos with nametag<br>5. Folders as above | Equivalent rating verified against DepEd passing percentile standards. |

### 2.2 Portal Encoding vs. Physical Verification Boundary

* **Applicant Portal Encodes:** Learner Reference Number (LRN), Senior High School Name, and High School General Weighted Average (GWA).
* **Staff Verification at Window 1:** Staff physically inspects the original Form 138 to confirm the applicant did not misrepresent their GWA or school origin.
* **Good Moral Character (GMRC):** Treated purely as a physical prerequisite checklist item. The system **does not** encode artificial principal names or issuance dates; staff record only `Verified`, `Deficient`, or `Missing`.

---

## 3. Examination Batching & Identifier Unification (NOA Number)

### 3.1 Unification of Applicant Identity

* **Legacy / Field Fact:** At ISPSC Tagudin, applicant identity on examination answer sheets, admission notices, and proctor rosters is governed by the **Notice of Admission (NOA) Number**.
* **Greenfield Architecture Cutover:** 
  * The system unifies the NOA Number as the primary public application reference code (`AdmissionAttempt::$reference_code`, formatted as `NOA-YYYY-XXXX`, e.g., `NOA-2026-0142`).
  * A single, immutable identifier key is maintained across portal login, admission slips, OMR answer sheets, result sheets, and registrar clearance.
  * Eliminates historical confusion between registration numbers, user IDs, and testing numbers (closing `CR-004` and `CR-025`).

### 3.2 Examination Room Batching & Sample Venue (ITBR 106)

* **Operational Batching:** Examinees are assigned to exam sessions sequentially or by cohort according to their NOA Number.
* **Sample Testing Venue:** **ITBR 106** (Information Technology Building Room 106).
* **Seating Characteristics:** Capacity of 40 examinees arranged in a 5-row by 8-column checkerboard layout with alternating test booklet versions (Set A / Set B).

---

## 4. Physical Dossier Labeling Standard

To ensure seamless tracking of physical documents across Registrar, Guidance, and Academic Department offices, all physical folders are standardized:

* **Label Placement:** Upper face of the Long Brown Envelope.
* **Mandatory Labeling Format:**
  $$\mathbf{LAST\ NAME,\ FIRST\ NAME,\ M.I.\ \ \&\ \ NOA\ \#}$$
  *Example:* `AGUSTIN, JUAN CARLO M.  ·  NOA #2026-0142`
* **Additional Dossier Enclosures:** Long White Folder (jacket folder retained for permanent registrar archives upon enrollment).
* **Implementation Boundary:** Physical office practice. Dedicated digital envelope label templates are explicitly **DEFERRED** (can be authored via Document Studio sheet builder in the future; no animated UI or standalone envelope feature built now).
---

## 5. Requirement Completion Prerequisite & Enrollment Transition

### 5.1 Simple Prerequisite Logic (Not a Complex Multi-Step Pass)

As confirmed by institutional staff, the operational rule is direct:
* An applicant **must have completed all physical intake requirements** (Form 138 original, PSA SECPA, Good Moral, photos, folders) before their ICAT examination results are officially claimed/released.
* Once requirements are verified and results released, the applicant undergoes course quota counseling and transitions to enrollment clearance via the existing **Eligibility Checker** to receive their enrollment form.
* There is no need for an artificial digital "2-Step Pass" document; the system simply checks requirement completion state before result release and enrollment stamping.

### 5.2 Explicit Non-Goal: No Queue Management System (QMS)

* **Explicit Invariant:** NEXIAM **does not** include a Queue Management System (QMS), ticketing kiosks, or line-waiting software.
* **Operational Interface:** Staff interact with standard, searchable applicant lists and direct lookup inputs (by Name or NOA Number). No queuing tokens or virtual waiting lines are built.
---

## 6. Institutional Office Consolidation & Vocabulary Cutover

### 6.1 SUC Institutional Structure & Evolution

In Philippine State Universities and Colleges (SUCs), admissions and testing duties are traditionally partitioned:
* **Registrar:** Custody of student permanent records, intake document verification, official enrollment stamping.
* **Guidance and Counseling Services:** Psychometrics, entrance exam scheduling, proctoring, manual/OMR scoring, career triage, and score advising.
* **Academic Program Heads:** Evaluation of department cutoff prerequisites and program seat quotas.

Institutional discussions at ISPSC Tagudin explore consolidating these front-line services under a unified **Admission Office** (or Admissions & Testing Unit).

### 6.2 Future-Proof Functional Vocabulary

To prevent UI churn and avoid hardcoding department names into core code, NEXIAM adopts **functional workflow terminology** across navigation and staff interfaces:

| Legacy / Dual-Office Term | Unified Functional Term | System Domain Aggregate |
|---|---|---|
| Registrar Window 1 / Intake Counter | **Application Intake** | `App\Admission` |
| Guidance Testing / ICAT Scheduling | **Testing & Examination** | `App\Examination` & `App\Assessment` |
| Covered Court / Guidance Counseling | **Results & Consultation** | `App\Consultation` & `App\ResultSheet` |
| Registrar Enrollment Counter | **Enrollment Clearance** | `App\Admission\Actions\StampAttemptEnrolled` |

* **Architectural Advantage:** When operating under the dual-office model, Window 1 staff are assigned intake capabilities and Guidance staff are assigned testing/advising capabilities. If consolidated into a single Admission Office, the exact same capabilities are assigned to Admissions Officers with zero code or route changes.

---

## 7. Architectural Configurability Posture

To ensure that site-specific campus details do not corrupt generic system logic, the following architectural boundaries are locked:

1. **Room Aggregate (`Room` Model):**
   * Physical spaces (`ITBR 106`, `Covered Court`, `Registrar Window 1`) live in the single `rooms` catalog, categorized by `space_kind` (`room`, `assembly_venue`, `service_point`) and capability flags (`desk_seating`, `exam_session`, `consultation_session`, `intake_service`).
   * **Seating Arrangement Invariant:** Only `desk_seating` spaces (`space_kind: room`) can be assigned a `SeatingArrangement`. Mass venues (`Covered Court`) and service points (`Window 1`) bypass seating grids and cannot be assigned checkerboard layouts.
   * **Readiness Invariant:** Setup Hub readiness scoring evaluates seating layouts only for `desk_seating` testing rooms.
2. **Data-Driven Document Requirements:**
   * Document requirements (Form 138, PSA SECPA, Good Moral, Folders) are managed through setup catalogs (`/setup/requirements`), allowing administrators to adjust mandatory items per cycle or track without code refactoring.
3. **Seed Presets:**
   * Specific campus locations (`ITBR 106`, `Covered Court`, `Window 1`) are provided as default seed presets in `RoomSeeder.php` and `DemoDashboardSeeder.php`, demonstrating realistic operations without hardcoding constants into application domain classes.
