# NEXIAM Capstone Office Presentation & Field Guide
**Document Version:** 1.0.0  
**Target Date:** 2026-09-16  
**Purpose:** Presentation scripts, field validation questions, and student survey cross-walk for campus office visits (Guidance, Registrar, Program Heads).  
**Route Access in System:** Accessible in browser at `/capstone/office-guide` (via `/capstone/status`).

---

## 🧭 Overview & Student Survey Cross-Walk

NEXIAM was engineered directly in response to empirical student pain points captured during the **First-Year Student Admission Journey Survey** (`docs/requirements-gathering/applicant-admission-journey-survey.md`):

| Student Survey Pain Point (Empirical Reality) | Root Cause in Legacy Process | NEXIAM Solution to Present |
| :--- | :--- | :--- |
| **>2 Weeks Waiting for Exam Results** | Manual scoring with paper stencils takes days/weeks. | **OMR & Automated Scoring:** Results ready in minutes, enabling faster advising. |
| **Long Queues (1–2+ Hours Waiting on Consultation Day)** | "Open queue" arrival where all students arrive at the same time. | **Hourly Appointment Sessions:** Students book or are assigned specific 1-hour slots. |
| **Rushed Consultation ("Mabilisang abot lang ng score")** | Counselors are overwhelmed by 100+ students queuing outside. | **Streamlined Consultation Workspace:** Click-to-pool advising, side-by-side criteria checklists. |
| **Program Choice Heartbreak (Full sections / Quota full)** | Students find out a course is full only when reaching the counter. | **Live Quota Visibility:** Real-time remaining seat counts displayed during advising. |
| **Document Uncertainty & Missing Status** | Students worry whether their papers were accepted until exam day. | **Applicant Portal Dashboard:** Step-by-step transparency from submission to enrollment. |

---

## 🏛️ PART 1: GUIDANCE OFFICE (Testing & Counseling)

### 🎯 What to Present:
1. **The Consultation Dashboard (`/consultation`):**
   - Show how the office views today's scheduled sessions, room capacity, and who is still pending advising.
   - Explain the flexible booking toggle: office can keep sessions **Staff-Assigned** or flip to **Open for Student Reservation**.
2. **The Streamlined Advising Workspace (`ApplicantAdmissionSupport.svelte`):**
   - **Click-to-Pool UX:** Demonstrate how the counselor clicks a program card to add it to the student's pool.
   - **Advised Default:** The first program clicked is automatically highlighted as the recommended default with quota held.
   - **Mistake-Proof:** A second click removes a program instantly.
3. **The Admission Support Engine (Advisory Evidence):**
   - Show the side-by-side view: **Department Cutoff Checklist** (Math, GWA, Strand) beside the **Aptitude Profile Archetype** (Radar chart).
   - Reassure staff: *"The system never makes decisions or rejects students automatically. It provides clear data so you can guide the student with confidence."*
4. **The Physical Result Sheet:**
   - Show that upon completing consultation, the office prints the official Result Sheet with an opaque QR code. This paper serves as the student's physical clearance pass for enrollment.

### ❓ Specific Questions to Ask Guidance:
1. *"During busy consultation days, does a click-to-select program pool (where the first clicked program becomes the recommended default) feel fast and natural for you?"*
2. *"When advising an applicant, would having a side-by-side checklist showing department cutoffs (e.g. Math ≥ 80) and live remaining slots help you guide borderline students?"*
3. *"When a student is borderline (e.g., missed a cutoff by 1–2 points, or wants a heavily quota-constrained program like Nursing), do you currently refer them to the Dean/Program Head for an interview, or does Guidance handle that decision entirely?"*
4. *"For appointment scheduling, would you prefer setting up hourly batches (e.g., 20 students per hour) rather than having all examinees show up in an open line at 8:00 AM?"*

---

## 🏛️ PART 2: REGISTRAR OFFICE (Admissions & Enrollment Verification)

### 🎯 What to Present:
1. **The 2-Second Clearance Check (Zero Grunt Work at Counter):**
   - Emphasize that NEXIAM **does not ask the Registrar to re-encode the student's schedule or curriculum at the counter**.
   - Show the simple lookup screen: Registrar scans the student's QR code or types their name, and immediately sees:
     ```
     ✓ DELA CRUZ, JUAN A. (APP-2026-0042)
     STATUS: CLEARED FOR ENROLLMENT
     Advised Program: BS Information Technology
     ```
   - The Registrar verifies the physical Result Sheet, stamps `ENROLLED`, and sends the student to sectioning/cashier.
2. **Handling Program Variances ("Signed Paper is Final Truth"):**
   - Explain: *"If the student was advised for BSIT, but physically brings an approved enrollment waiver for BS Computer Science, the system will never block you. You select the course on the paper, the system enrolls them, releases the old BSIT seat automatically, and logs the change for institutional research."*
3. **Post-Enrollment SIS Masterlist Sync:**
   - Explain: *"Instead of encoding during the enrollment rush, your office can simply provide a CSV or official export from your SIS after enrollment closes. Our system will pair the records and generate university admission analytics overnight."*

### ❓ Specific Questions to Ask the Registrar:
1. *"On enrollment day, is seeing a fast 'CLEARED FOR ENROLLMENT' status (confirming the student took the exam and finished guidance counseling) the primary verification you need at your counter?"*
2. *"If a student presents an official printed Result Sheet signed by Guidance, is that physical paper sufficient for your counter staff, or do you require a digital checkmark in software?"*
3. *"During the peak enrollment rush, would you prefer NOT having to encode the final course in our software student-by-student, and instead provide the official enrolled master list after enrollment week concludes?"*
4. *"When an applicant brings an authorized waiver to enroll in a course that is already technically at full quota, how does your office currently record that special acceptance?"*

---

## 🏛️ PART 3: PROGRAM HEADS & DEANS (Department Review & Quotas)

### 🎯 What to Present:
1. **Zero Bottlenecks for Normal Students:**
   - Clarify immediately: *"Program Heads are never forced to approve normal applicants. 90% of qualified students pass directly from Guidance to Enrollment without waiting on you."*
2. **Unified, Clean Follow-Up Queue (Edge Cases Only):**
   - Program Heads only see students specifically referred by Guidance (e.g. bridging candidates, second-interview requirements, quota appeals).
   - Show the clean mobile/desktop interface with three direct actions:
     - `[ ✓ Clear / Approve ]`
     - `[ ✕ Decline ]` (releases quota seat)
     - `[ 📅 Request Office Appearance / Interview ]`
3. **Real-Time Quota & Talent Pipeline (`/staff/programs/{program}`):**
   - Show how Deans can monitor their department's live seat capacity (`32 / 50 seats filled`) and review the academic background of incoming freshmen.

### ❓ Specific Questions to Ask Program Heads / Deans:
1. *"For normal applicants who meet all entrance cutoffs, do you agree that Guidance should advise them directly into your program without requiring your manual signature or click in software?"*
2. *"When Guidance refers borderline or special-consideration applicants to your office, would you prefer receiving them in a simple digital queue on your phone/desktop, or do you prefer physical printed referral slips?"*
3. *"For quota-limited programs, who has the final authority to adjust or override the maximum student cap for the school year?"*

---

## 🏛️ PART 4: POST-ADMISSION SURVEY (Institutional Research)

### 🎯 The Research Value-Add:
Once a student is marked `ENROLLED`, the applicant portal displays an optional, 1-minute survey:
- **For Matched Students (Advised == Enrolled):** 2 quick questions on counseling helpfulness and academic confidence.
- **For Variance Students (Advised != Enrolled):** A smart branching question:
  - *"We noticed you enrolled in BSCS after being advised for BSIT. What was the primary factor?"*
  - Options: *Quota full in first choice / Parental influence / Career opportunity / Changed mind / Department policy.*

### Research Outcome:
Gives the University President, Deans, and Guidance Director empirical data on:
- Program demand vs. real faculty capacity.
- Why qualified students shift out of specific degree tracks.
- Objective data for opening new sections or hiring faculty for the next academic year.