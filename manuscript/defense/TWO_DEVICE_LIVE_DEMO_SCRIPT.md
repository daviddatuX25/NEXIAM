# NEXIAM Two-Device Live Demonstration Script (Final Defense)
**System Host:** NEXIAM Local Demonstration Environment (Laptop Server & Local Network)  
**Persona Followed:** **Juan Dela Cruz** (Permanent Applicant Identifier: `NOA-2026-0842`)  
**Hardware & Role Setup:**
* **Device 1 (Laptop - Staff Workstation):** Operated by **David D. Sarmiento**  
  * *Browser Profile A (Registrar):* Applications Queue & Admission Clearance Desk  
  * *Browser Profile B (Guidance Counselor / Proctor):* Session Scheduling, Attendance Roll Lock & Scoring  
  * *Browser Profile C (Program Head / Dean):* Academic Program Workspace (Quota & Endorsement)  
  * *Browser Profile D (Audit Inspector):* Cryptographic Audit Ledger (`/staff/logs`)  
* **Device 2 (Tablet / Mobile - Applicant Portal):** Operated by **Jaypee G. Pagaduan** (Applicant Self-Service)  
* **Lead Narration & Timekeeper:** **Christine M. Lopez** / Team Rotation  
**Demonstration Duration:** Approximately 12 to 14 Minutes  

---

## 🧭 The 4-Part Handoff Demonstration Rule
For every step, the panel should see a clear, four-part handoff:
1. **Applicant Baseline State:** Show what the applicant sees on the Tablet (Device 2).
2. **Staff Operational Action:** Execute the authorized role action on the Laptop (Device 1).
3. **Applicant Updated State:** Tap refresh on the Tablet to observe the newly committed state.
4. **Audit Evidence:** Correlate the transaction with the persistent server record.

---

## The 7-Step Operational Demonstration Flow

### Step 1: Application Intake & Registrar Credential Review
* **Macro-Phase:** Phase 1 · Application Intake (FR-01, FR-02)
* **Initial State (Device 2 - Tablet):** Jaypee displays the clean mobile application portal.
* **Applicant Action (Tablet):**
  * Juan enters high school academic background (Senior High GWA: 89.5), selects first-choice program (BS Information Technology) and second-choice (BS Business Administration), attaches digitized Form 1a/1b credentials, and checks the mandatory RA 10173 Informed Consent box.
  * Clicks **"Submit Application"**.
  * Tablet instantly displays: **"Application Submitted"** with permanent tracking code **`NOA-2026-0842`**.
* **Staff Handoff (Device 1 - Laptop · Registrar Profile):**
  * David opens the Registrar Applications Queue.
  * Juan's application appears under *Pending Verification*.
  * David clicks **"Inspect Credentials"**, reviews the attached grades and identity documents, and clicks **"Confirm Credential Eligibility"**.
* **Observed Reaction (Device 2 - Tablet):**
  * Jaypee refreshes the tablet: Status badge transitions from *Pending Verification* to **"Credentials Verified — Eligible for Exam Scheduling"**.
* **Spoken Narration (Christine):**
  > "Notice the immediate efficiency gain over the baseline: In the past, applicants from outside Tagudin traveled to campus just to submit physical folders, and Registrars sorted them manually into filing cabinets. Here, intake is digital, tracking is permanent, and credential verification is confirmed in one click."

---

### Step 2: Examination Session Scheduling
* **Macro-Phase:** Phase 2 · Examination (FR-03, FR-04)
* **Initial State (Device 1 - Laptop · Guidance Profile):**
  * David switches to the Guidance Workspace (`/guidance/sessions`).
* **Staff Action (Laptop):**
  * Shows Room 25 session setup with strict desk-capacity limit ($N = 30$ seats).
  * Guidance selects verified candidates and assigns Juan Dela Cruz to Room 25, Session 02.
  * System allocates an assigned desk number.
* **Observed Reaction (Device 2 - Tablet):**
  * Jaypee refreshes the tablet.
  * Status updates to **"Scheduled for Examination"**.
  * The **Mobile Admission Pass** is generated, displaying the exam date, testing room (Room 25), desk number, and personal QR identification.
* **Spoken Narration (David):**
  > "Previously, Guidance maintained handwritten room logbooks that often led to room overcrowding of 70 to 80 examinees per day during peak season. In NEXIAM, sessions are bounded by strict room desk quotas. The applicant immediately receives their examination room assignment directly on their mobile pass without traveling to campus."

---

### Step 3: Examination Monitoring & Proctor Attendance Roll Lock
* **Macro-Phase:** Phase 2 · Examination (FR-04, FR-05)
* **Context:** Simulated Examination Day at ISPSC Tagudin Campus.
* **Staff Action (Device 1 - Laptop · Proctor Session View):**
  * The assigned proctor opens the Session Roster for Room 25.
  * Proctors verify physical examinee presence: David toggles Juan Dela Cruz as **"Present"** (with absent candidates flagged for rescheduling).
  * Proctor clicks **"Lock Attendance Roll"**.
* **Observed Reaction (Laptop):**
  * System prompts a modal confirmation: *"Lock Attendance Roll? This action cryptographically freezes the session roster."*
  * Once confirmed, the roster locks. The status flips to **"Roster Locked for Scoring"**. No additional candidates or unverified walk-ins can be injected.
* **Spoken Narration (David):**
  > "This is a key governance checkpoint. Locking the attendance roll freezes the active roster. Proctors cannot inject unauthorized walk-in candidates, preventing ghost examinees and attendance tampering."

---

### Step 4: Subtest Scoring & Automated Stanine Conversion
* **Macro-Phase:** Phase 2 · Examination (FR-05, FR-06)
* **Context:** Replacing 5+ days of cut-out plastic stencil manual scoring.
* **Staff Action (Device 1 - Laptop · Guidance Scoring Desk):**
  * Guidance opens Score Entry for Room 25.
  * Prepared raw score totals from the ICAT answer sheet are entered across the 6 cognitive subtests:
    * General Ability: `42`
    * Verbal: `38`
    * Numerical: `45`
    * Spatial: `36`
    * Perceptual: `40`
    * Manual Dexterity: `35`
  * David clicks **"Apply Test Kit Conversion & Commit Scores"**.
* **Observed Reaction (Laptop):**
  * The system immediately applies the configured Academic Test Kit conversion tables and norm benchmarks, outputting normalized **Stanine Scores (1 to 9)** and composite stanine average.
  * Raw scores, converted stanines, and calculation timestamps are saved to the persistent database.
* **Spoken Narration (David):**
  > "Under the baseline, manual scoring of ICAT sheets using cut-out plastic stencils required five or more working days during peak intake, leading to severe visual fatigue and manual transcribing errors. In NEXIAM, once raw totals are entered, the system applies the configured conversion rules instantly, ensuring 100% calculation consistency and eliminating clerical mistakes."

---

### Step 5: Result Release Scheduling
* **Macro-Phase:** Phase 3 · Release of Results (FR-07, FR-08)
* **Context:** Preparing orderly, de-congested result advising encounters.
* **Staff Action (Device 1 - Laptop · Guidance Office):**
  * Guidance initiates session result preparation and assigns counseling queue slots.
  * Official result release is scheduled for Juan Dela Cruz for Day 1 Advising (Slot: 10:15 AM).
* **Observed Reaction (Device 2 - Tablet):**
  * Jaypee refreshes the tablet: Status transitions to **"Results Prepared — Advising Appointment Scheduled"**.
  * Shows the exact date, counselor desk, and time slot.
* **Spoken Narration (Jaypee):**
  > "Notice how Step 5 resolves Baseline Bottleneck FM3 and FM4. Instead of posting scores informally on social media where 60% of rural applicants missed them, NEXIAM schedules an orderly advising encounter, preventing campus overcrowding."

---

### Step 6: Advising Encounter, TabPFN Advisory Match & Program Endorsement
* **Macro-Phase:** Phase 3 · Release of Results (FR-08, FR-09)
* **Staff Action Part A (Device 1 - Laptop · Guidance Counselor View):**
  * Counselor opens Juan's **Advisory Program-Match Review (Plate 7)**.
  * The system displays the **Course Match Index (0–100%)** generated by the TabPFN foundation model:
    * *BS Information Technology (First Choice):* **88% Match** (High aptitude alignment).
    * *BS Business Management (Second Choice):* **74% Match** (Moderate alignment).
  * Counselor logs encounter dialogue: *"Examinee demonstrates strong numerical and spatial aptitudes; endorsed for first-choice program."*
* **Staff Action Part B (Device 1 - Laptop · Dean / Program Head Profile):**
  * Program Head logs into the **Academic Program Workspace (Plate 10)**.
  * Inspects the live program capacity meter (e.g., `42 / 60 Quota Slots Allocated`).
  * Reviews Juan's CMI score and Guidance note, and clicks **"Endorse Applicant for Admission"**.
* **Spoken Narration (Christine):**
  > "The TabPFN Course Match Index provides an empirical advisory indicator comparing applicant stanines against degree benchmarks. It does not automate the admission decision—it supports human advising dialogue. The Program Head then formally endorses the candidate based on live departmental quota visibility."

---

### Step 7: Final Admission Clearance & Digital Rating Sheet Handoff
* **Macro-Phase:** Phase 4 · Admission Clearance (FR-10, FR-11)
* **Staff Action (Device 1 - Laptop · Registrar Profile):**
  * The Registrar opens the **Admission Clearance Desk (Plate 11)**.
  * Reviews completed Guidance score release and Program Head endorsement.
  * Clicks **"Apply Digital Admission Clearance Stamp"**.
* **Observed Reaction (Device 2 - Tablet):**
  * Jaypee refreshes the tablet.
  * The screen immediately updates to <span style="color:#2ecc71; font-weight:bold;">"OFFICIALLY CLEARED FOR ENROLLMENT"</span>.
  * The official **ICAT Rating Slip (PDF)** download becomes available, bearing the institutional verification mark and signatory clearances.
* **Spoken Narration (Jaypee / David):**
  > "With that final click, Juan Dela Cruz is officially cleared. The applicant downloads his official rating sheet and clearance certificate directly on his mobile device, ready for formal college enrollment. The disconnected paper trail has been replaced by a unified, transparent digital workflow."

---

### Security, Governance & RA 10173 Audit Demonstration
* **Device 1 (Laptop · Audit Inspector Profile):**
* **Action Performed:**
  * David opens the **Audit Event Records (`/staff/logs` - Plate 12)**.
  * Filter by `NOA-2026-0842`.
  * Show the sequential chain of events: Application Submitted $
ightarrow$ Credential Verified $
ightarrow$ Attendance Locked $
ightarrow$ Scores Committed $
ightarrow$ Endorsed $
ightarrow$ Clearance Stamped.
  * Point out the **Current Hash** and **Previous Hash** columns linking every transaction sequentially using SHA-256.
  * Open the **Xiam Policy Assistant**: Query *"Show applicant contact details for NOA-2026-0842"*.
  * Show that Xiam responds with academic standing, but **automatically redacts the applicant's Learner Reference Number (LRN), mobile number, and email address** in compliance with the Data Privacy Act of 2012.
* **Spoken Narration (David):**
  > "To ensure institutional accountability, every state mutation links cryptographically to the preceding record with a SHA-256 digest. Furthermore, our Xiam policy assistant enforces automated PII redaction under Republic Act 10173, protecting sensitive student data across all administrative queries."

---

## Panel Q&A Transition
* All three researchers stand together at the podium.
* **David concludes:**
  > "Respected members of the panel, this concludes our live two-device operational demonstration of NEXIAM. Across all seven lifecycle steps, we have proven that the platform eliminates the five documented operational bottlenecks, preserves role separation, and provides verifiable institutional dignity to state college admissions. We are now ready for your questions."
