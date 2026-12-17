# NEXIAM 280-Student Applicant TAM Live Evaluation Runbook
**ISPSC Tagudin Campus · A.Y. 2026–2027 2nd Semester · Live Google Meet Evaluation**

This runbook orchestrates a 20-minute live evaluation call with **280 concurrent student respondents** on Google Meet. Every action and presenter line is anchored directly to the **Student TAM Questionnaire (Appendix J: 9 approved statements)** and the **Applicant Tasks (Appendix N: A1–A6)**.

---

## The 4 Operating Lanes
1. **Lane 1: Teammate A (Presenter on Mic):** Narrates from the **student's perspective**, explaining why each feature matters to an applicant, giving instructions, and anchoring to TAM evaluation items.
2. **Lane 2: Teammate B (Staff Console Operator):** Manages the backend, executing bounded batch actions (25–50 chunks) on `/admissions`, `/exams/sessions`, `/grading`, and `/registrar/enrollment-eligibility` without blocking server workers.
3. **Lane 3: Teammate C (Pacesetter Pilot — Mobile Screen Share `390×844`):** The visual leader. Demonstrates each action on mobile first, then loops to show special edge cases (correction notice, self-booking, walk-in migration).
4. **Lane 4: 280 Students (Active Cohort on Phones):** Actively mirror Teammate C on their own phones, experiencing their own personal data and completing the 9 TAM questions.

---

## Approved Student TAM Evaluation Matrix (Appendix J — 9 Items)

| Item Code | Construct | Statement Evaluated by Students |
|---|---|---|
| **`STU-PU-01`** | Perceived Usefulness | The applicant portal provides useful information about admission requirements and application progress. |
| **`STU-PU-02`** | Perceived Usefulness | Using the portal's inquiry function helps resolve admission-related questions effectively. |
| **`STU-PU-03`** | Perceived Usefulness | The schedule view makes finding examination details straightforward. |
| **`STU-PU-04`** | Perceived Usefulness | Reviewing consultation results through the portal helps clarify academic options. |
| **`STU-PU-05`** | Perceived Usefulness | Overall, the applicant portal is useful for managing my college admission process. |
| **`STU-PEOU-01`** | Perceived Ease of Use | Signing in with my access key and birthdate is easy to do. |
| **`STU-PEOU-02`** | Perceived Ease of Use | Submitting an inquiry to an office through the portal is clear and easy. |
| **`STU-PEOU-03`** | Perceived Ease of Use | Locating information on the portal requires little mental effort. |
| **`STU-PEOU-04`** | Perceived Ease of Use | Overall, I find the applicant portal easy to use. |

---

## Phase-by-Phase Granular Coordination Plot

### Phase 1: Live Intake & Document Guidance (Minutes 00:00 – 03:30)
*Target TAM Items: `STU-PU-01` (Requirements & Progress) | Task: Ingress*

```
 ┌─────────────────────────────────────────┐  ┌───────────────────────────────────────────────┐  ┌─────────────────────────────────────────────────┐  ┌───────────────────────────────┐
 │ LANE 1: Presenter (Teammate A on Mic)   │  │ LANE 2: Staff Console (Teammate B - Registrar)│  │ LANE 3: Demo Pilot (Teammate C - Student Screen)│  │ LANE 4: 280 Students on Phones│
 └────────────────────┬────────────────────┘  └───────────────────────┬───────────────────────┘  └────────────────────────┬────────────────────────┘  └───────────────┬───────────────┘
                      │                                               │                                                   │                                           │
 00:00:00             │ "Welcome everyone! You are the incoming class │                                                   │                                           │
                      │  of 2026. Look at Teammate C's mobile screen. │                                                   │                                           │
                      │  Open http://portal.ispsc.edu.ph/apply        │                                                   │                                           │
                      │  on your phone right now and apply with us!"  │                                                   │                                           │
                      │───────────────────────────────────────────────┼───────────────────────────────────────────────────┼──────────────────────────────────────────▶│
                      │                                               │                                                   │                                           │
 00:00:20             │                                               │                               ┌───────────────────┴───────────────────┐                       │
                      │                                               │                               │ TEAMMATE C SHARES PHONE (390×844)     │                       │
                      │                                               │                               │ • Enters Name: "Mika Reyes"           │                       │
                      │                                               │                               │ • Program 1: BSIT (Tagudin)           │                       │
                      │                                               │                               │ • Program 2: BAP (Psychology)         │                       │
                      │                                               │                               │ • Address: Region I → Ilocos Sur →    │                       │
                      │                                               │                               │            Tagudin → Bitalag          │                       │
                      │                                               │                               └───────────────────┬───────────────────┘                       │
                      │                                               │                                                   │                                           │
 00:00:40             │ "Notice how simple the address selector is—you│                                                   │                       [ PARALLEL COHORT WORK ]    │
                      │  never have to worry about typos in your      │                                                   │                       280 Students on phones:     │
                      │  barangay or province. Fill in your details   │                                                   │                       • Open /apply on mobile     │
                      │  and tap Submit Application!"                 │                                                   │                       • Pick BSIT or BAP          │
                      │───────────────────────────────────────────────┼───────────────────────────────────────────────────┼──────────────────────▶│ • Select Tagudin barangay │
                      │                                               │                                                   │                       • Tap [ Submit ]            │
                      │                                               │                                                   │                                           │
 00:01:05             │                                               │                               ┌───────────────────┴───────────────────┐                       │
                      │                                               │                               │ CONFIRMATION SCREEN LOADS             │                       │
                      │                                               │                               │ • Reference: APP-2026-00001           │                       │
                      │                                               │                               │ • Access Key: MK01-2026               │                       │
                      │                                               │                               │ • Document Checklist: Form 138, PSA,  │                       │
                      │                                               │                               │   Good Moral, Long Brown Envelope     │                       │
                      │                                               │                               └───────────────────┬───────────────────┘                       │
                      │                                               │                                                   │                                           │
 00:01:20             │ "Take a screenshot of your Access Key now!    │                                                   │                       All 280 students save       │
                      │  Notice your document checklist on screen:    │                                                   │                       their unique Access Keys    │
                      │  NEXIAM clearly tells you which are physical  │                                                   │                       and review the document     │
                      │  paper sheets and which are envelope folders."│                                                   │                       checklist [STU-PU-01]!      │
                      │───────────────────────────────────────────────┼───────────────────────────────────────────────────┼──────────────────────────────────────────▶│
                      │                                               │                                                   │                                           │
 00:01:45             │                               ┌───────────────┴───────────────┐                                   │                                           │
                      │                               │ TEAMMATE B OPENS ADMISSIONS   │                                   │                                           │
                      │                               │ 280 incoming applications     │                                   │                                           │
                      │                               │ Runs Bulk Accept in safe      │                                   │                                           │
                      │                               │ chunks of 50 (takes 3.8s!)    │                                   │                                           │
                      │                               │ Designates Student #48 (Rowan)│                                   │                                           │
                      │                               │ with a Correction Notice!     │                                   │                                           │
                      │                               └───────────────┬───────────────┘                                   │                                           │
                      │                                               │                                                   │                                           │
 00:02:15             │ "In a regular school, you wait weeks for an   │                                                   │                                           │
                      │  admissions letter. But look at Rowan Mendoza │                                                   │                                           │
                      │  (Student #48): her school background info had│                                                   │                                           │
                      │  a typo. Watch how the Registrar sends her an │                                                   │                                           │
                      │  official Notice of Correction to update it!" │                                                   │                                           │
                      │───────────────────────────────────────────────┼──────────────────────────────────────────────────▶│                                           │
                      │                                               │                                                   │                                           │
 00:02:25             │                               ┌───────────────┴───────────────┐                                   │                                           │
                      │                               │ EDGE-CASE CORRECTION ACTION   │                                   │                                           │
                      │                               │ Clicks Rowan Mendoza (#48)    │                                   │                                           │
                      │                               │ Clicks [ Return for Correct ] │                                   │                                           │
                      │                               │ Reason: "Senior High School   │                                   │                                           │
                      │                               │ contact number & strand       │                                   │                                           │
                      │                               │ incomplete; please update."   │                                   │                                           │
                      │                               │ Status flips: NEEDS CORRECTION│                                   │                                           │
                      │                               └───────────────┬───────────────┘                                   │                                           │
                      │                                               │                                                   │                                           │
 00:02:40             │ "Rowan, switch to your phone screen and show  │                                                   │                                           │
                      │  the audience what your portal looks like!"   │                                                   │                                           │
                      │───────────────────────────────────────────────┼──────────────────────────────────────────────────▶│                                           │
                      │                                               │                                                   │                                           │
 00:02:45             │                                               │                               ┌───────────────────┴───────────────────┐                       │
                      │                                               │                               │ TEAMMATE C SWITCHES TO ROWAN (#48)    │                       │
                      │                                               │                               │ Opens /applicant/portal on mobile     │                       │
                      │                                               │                               │                                       │                       │
                      │                                               │                               │ 🔶 AMBER NOTICE BANNER DISPLAYS:      │                       │
                      │                                               │                               │ "Registrar needs a correction:        │                       │
                      │                                               │                               │  Senior High School contact number &  │                       │
                      │                                               │                               │  strand incomplete; please update."   │                       │
                      │                                               │                               │                                       │                       │
                      │                                               │                               │ Taps [ Edit Application Info ]:       │                       │
                      │                                               │                               │ Updates SHS contact & strand          │                       │
                      │                                               │                               │ Taps [ Resubmit for Review ] in 10s!  │                       │
                      │                                               │                               │                                       │                       │
                      │                                               │                               │ ℹ️ Note: Physical documents (Form 138,│                       │
                      │                                               │                               │ PSA, photos) are submitted in person  │                       │
                      │                                               │                               │ at Registrar Window 1 (REG-WIN-1)     │                       │
                      │                                               │                               │ during enrollment clearance!          │                       │
                      │                                               │                               └───────────────────┬───────────────────┘                       │
                      │                                               │                                                   │                                           │
 00:03:00             │                               ┌───────────────┴───────────────┐                                   │                       [ PARALLEL COHORT WORK ]    │
                      │                               │ Teammate B reloads Rowan:     │                                   │                       279 Students on phones:     │
                      │                               │ Sees corrected school info    │                                   │                       • Log into /applicant/portal│
                      │                               │ Clicks [ Accept Application ] │                                   │                       • See green "ACCEPTED" badge│
                      │                               │ Rowan status: ACCEPTED!       │                                   │                       • Inspect document checklist│
                      │                               └───────────────────────────────┘                                   │                       • Form 138 / PSA verified!  │
                      │                                                                                                   │                                           │
 00:03:20             │ "Rowan is approved! Notice that physical      │                                                   │                                           │
                      │  document certificates are submitted in person│                                                   │                                           │
                      │  at Registrar Window 1 during final clearance,│                                                   │                                           │
                      │  saving students unnecessary trips right now!"│                                                   │                                           │
                      │───────────────────────────────────────────────┼───────────────────────────────────────────────────┼──────────────────────────────────────────▶│
```

---

### Phase 2: Easy Portal Sign-In & Admissions Messaging (Minutes 03:30 – 06:30)
*Target TAM Items: `STU-PEOU-01` (Sign-in Ease) | `STU-PU-02` & `STU-PEOU-02` (Inquiry Helpfulness & Ease) | `STU-PEOU-03` (Mental Effort)*

```
 ┌─────────────────────────────────────────┐  ┌───────────────────────────────────────────────┐  ┌─────────────────────────────────────────────────┐  ┌───────────────────────────────┐
 │ LANE 1: Presenter (Teammate A on Mic)   │  │ LANE 2: Staff Console (Teammate B - Staff)    │  │ LANE 3: Demo Pilot (Teammate C - Student Screen)│  │ LANE 4: 280 Students on Phones│
 └────────────────────┬────────────────────┘  └───────────────────────┬───────────────────────┘  └────────────────────────┬────────────────────────┘  └───────────────┬───────────────┘
                      │                                               │                                                   │                                           │
 00:03:30             │ "Now everyone, open /applicant/login on your  │                                                   │                                           │
                      │  phones. Sign in with your Access Key and     │                                                   │                                           │
                      │  birthdate. Notice how easy sign-in is!"      │                                                   │                                           │
                      │───────────────────────────────────────────────┼───────────────────────────────────────────────────┼──────────────────────────────────────────▶│
                      │                                               │                                                   │                                           │
 00:03:45             │                                               │                               ┌───────────────────┴───────────────────┐                       │
                      │                                               │                               │ TEAMMATE C SIGNS IN ON MOBILE         │                       │
                      │                                               │                               │ • Enters Access Key & Birthdate       │                       │
                      │                                               │                               │ • Signs in in 2 seconds [STU-PEOU-01] │                       │
                      │                                               │                               │ • Dashboard loads: green "ACCEPTED"!  │                       │
                      │                                               │                               └───────────────────┬───────────────────┘                       │
                      │                                               │                                                   │                                           │
 00:04:00             │ "Look at your dashboard. You immediately see  │                                                   │                       [ PARALLEL COHORT WORK ]    │
                      │  your application reference, your program     │                                                   │                       280 Students on phones:     │
                      │  choices, and your verified documents."       │                                                   │                       • Enter key & birthdate     │
                      │───────────────────────────────────────────────┼───────────────────────────────────────────────────┼──────────────────────▶│ • Log in [STU-PEOU-01]     │
                      │                                               │                                                   │                       • See green ACCEPTED!       │
                      │                                               │                                                   │                       • Check portal progress     │
                      │                                               │                                                   │                                           │
 00:04:25             │ "Now: what if you have a question about exam  │                                                   │                                           │
                      │  day or documents? You don't need to call the │                                                   │                                           │
                      │  switchboard. Look at Teammate C tap Messages"│                                                   │                                           │
                      │───────────────────────────────────────────────┼──────────────────────────────────────────────────▶│                                           │
                      │                                               │                                                   │                                           │
 00:04:40             │                                               │                               ┌───────────────────┴───────────────────┐                       │
                      │                                               │                               │ TAPS [ MESSAGES ] (390×844)           │                       │
                      │                                               │                               │ • Taps 44px [ New inquiry ] button    │                       │
                      │                                               │                               │ • Office: Registrar                   │                       │
                      │                                               │                               │ • Subject: "Exam Day Pencils"         │                       │
                      │                                               │                               │ • Message: "Do we need 2B pencils?"   │                       │
                      │                                               │                               │ • Taps [ Send Inquiry ] [STU-PEOU-02] │                       │
                      │                                               │                               └───────────────────┬───────────────────┘                       │
                      │                                               │                                                   │                                           │
 00:05:00             │ "Tap Messages on your own phones right now and│                                                   │                       Students tap Messages:      │
                      │  send a test question to Admissions!"         │                                                   │                       • Send inquiry on mobile    │
                      │───────────────────────────────────────────────┼───────────────────────────────────────────────────┼──────────────────────▶│ • Real-time thread created│
                      │                                               │                                                   │                       • Zero mental effort!       │
                      │                                               │                                                   │                                           │
 00:05:20             │                               ┌───────────────┴───────────────┐                                   │                                           │
                      │                               │ TEAMMATE B OPENS INQUIRIES    │                                   │                                           │
                      │                               │ /staff/inquiries              │                                   │                                           │
                      │                               │ Sees incoming inquiries       │                                   │                                           │
                      │                               │ Types quick reply:            │                                   │                                           │
                      │                               │ "Yes, standard 2B lead only." │                                   │                                           │
                      │                               └───────────────┬───────────────┘                                   │                                           │
                      │                                               │                                                   │                                           │
 00:05:45             │                                               │                               ┌───────────────────┴───────────────────┐                       │
                      │                                               │                               │ Mika's phone screen buzzes:           │                       │
                      │                                               │                               │ Live reply from Registrar appears!    │                       │
                      │                                               │                               │ Inquiry resolved [STU-PU-02]!         │                       │
                      │                                               │                               └───────────────────────────────────────┘                       │
```

---

### Phase 3: Stress-Free Scheduling & Campus Compass (Minutes 06:30 – 10:00)
*Target TAM Items: `STU-PU-03` (Exam Details & Schedule View) | Task: A5 (Assigned Schedule & Venue)*

```
 ┌─────────────────────────────────────────┐  ┌───────────────────────────────────────────────┐  ┌─────────────────────────────────────────────────┐  ┌───────────────────────────────┐
 │ LANE 1: Presenter (Teammate A on Mic)   │  │ LANE 2: Staff Console (Teammate B - Guidance) │  │ LANE 3: Demo Pilot (Teammate C - Student Screen)│  │ LANE 4: 280 Students on Phones│
 └────────────────────┬────────────────────┘  └───────────────────────┬───────────────────────┘  └────────────────────────┬────────────────────────┘  └───────────────┬───────────────┘
                      │                                               │                                                   │                                           │
 00:06:30             │ "Now for the exam schedule. As a student, you │                                                   │                                           │
                      │  want to know your testing date, room, and    │                                                   │                                           │
                      │  directions without campus confusion."        │                                                   │                                           │
                      │───────────────────────────────────────────────┼───────────────────────────────────────────────────┼──────────────────────────────────────────▶│
                      │                                               │                                                   │                                           │
 00:06:45             │                               ┌───────────────┴───────────────┐                                   │                                           │
                      │                               │ BATCH SCHEDULING RUNNER       │                                   │                                           │
                      │                               │ Auto-distributes 265 students │                                   │                                           │
                      │                               │ across Mon/Tue/Wed slots in   │                                   │                                           │
                      │                               │ ITBR 105 & ITBR 106           │                                   │                                           │
                      │                               │ Opens Friday AM for self-book │                                   │                                           │
                      │                               └───────────────┬───────────────┘                                   │                                           │
                      │                                               │                                                   │                                           │
 00:07:05             │ "265 of you were assigned to early weekday    │                                                   │                       [ PARALLEL COHORT WORK ]    │
                      │  slots. Tap 'Schedule' on your phones now!"   │                                                   │                       265 Students on phones:     │
                      │───────────────────────────────────────────────┼───────────────────────────────────────────────────┼──────────────────────▶│ • Tap [ Schedule ]        │
                      │                                               │                                                   │                       │ • See date, time & room   │
                      │                                               │                                                   │                       │   in ITBR 105 or 106!     │
                      │                                               │                                                   │                       │ • Clear schedule view!    │
                      │                                               │                                                   │                                           │
 00:07:25             │ "Now watch Teammate C: what if you work on    │                                                   │                                           │
                      │  weekdays and need a Friday slot? Watch how   │                                                   │                                           │
                      │  self-booking works right on your phone!"     │                                                   │                                           │
                      │───────────────────────────────────────────────┼──────────────────────────────────────────────────▶│                                           │
                      │                                               │                                                   │                                           │
 00:07:40             │                                               │                               ┌───────────────────┴───────────────────┐                       │
                      │                                               │                               │ TEAMMATE C SELF-BOOKS FRIDAY          │                       │
                      │                                               │                               │ Student #49 (Robin Reyes) on mobile   │                       │
                      │                                               │                               │ Opens /applicant/schedule             │                       │
                      │                                               │                               │ • Sees Friday 09:00 AM in ITBR 106    │                       │
                      │                                               │                               │ • Taps [ Book Slot ] → Confirmed!     │                       │
                      │                                               │                               └───────────────────┬───────────────────┘                       │
                      │                                               │                                                   │                                           │
 00:08:00             │ "Now the best feature: how do you find your   │                                                   │                       15 Volunteer students       │
                      │  room on a 20-hectare campus? Tap Find Venue!"│                                                   │                       self-book Friday live!      │
                      │───────────────────────────────────────────────┼───────────────────────────────────────────────────┼──────────────────────▶│                           │
                      │                                               │                                                   │                                           │
 00:08:15             │                                               │                               ┌───────────────────┴───────────────────┐                       │
                      │                                               │                               │ TAPS [ FIND VENUE ]                   │                       │
                      │                                               │                               │ 🧭 CAMPUS COMPASS HUD OPENS ON PHONE: │                       │
                      │                                               │                               │ • Room: ITBR-106                      │                       │
                      │                                               │                               │ • Building: IT Building · 2nd Floor   │                       │
                      │                                               │                               │ • Directions: "Enter lobby, climb     │                       │
                      │                                               │                               │   Staircase B, 2nd door on the left." │                       │
                      │                                               │                               │ • Photo: Crisp 3:4 entrance doorway!  │                       │
                      │                                               │                               └───────────────────┬───────────────────┘                       │
                      │                                               │                                                   │                                           │
 00:08:40             │ "Everyone, tap Find Venue on your own phones! │                                                   │                       All 280 Students tap        │
                      │  You see the exact entrance photo and turn-by-│                                                   │                       Find Venue on phones:       │
                      │  turn directions to your assigned room!"      │                                                   │                       • Campus Compass loads      │
                      │───────────────────────────────────────────────┼───────────────────────────────────────────────────┼──────────────────────▶│ • See entrance photos     │
                      │                                               │                                                   │                       • Find room with ease!      │
                      │                                               │                                                   │                         [STU-PU-03]               │
```

---

### Phase 4: Ceremonial 2-Minute Countdown & Emergency Walk-In (Minutes 10:00 – 13:00)
*Target TAM Items: `STU-PU-03` (Exam Protocol Clarity) | Task: Digital Permit & Door Check-In*

```
 ┌─────────────────────────────────────────┐  ┌───────────────────────────────────────────────┐  ┌─────────────────────────────────────────────────┐  ┌───────────────────────────────┐
 │ LANE 1: Presenter (Teammate A on Mic)   │  │ LANE 2: Staff Console (Teammate B - Proctor)  │  │ LANE 3: Demo Pilot (Teammate C - Student Screen)│  │ LANE 4: 280 Students on Phones│
 └────────────────────┬────────────────────┘  └───────────────────────┬───────────────────────┘  └────────────────────────┬────────────────────────┘  └───────────────┬───────────────┘
                      │                                               │                                                   │                                           │
 00:10:00             │                               ┌───────────────┴───────────────┐                                   │                                           │
                      │                               │ SETS SESSION STARTS_AT =      │                                   │                                           │
                      │                               │ now() + 2 minutes             │                                   │                                           │
                      │                               └───────────────┬───────────────┘                                   │                                           │
                      │                                               │                                                   │                                           │
 00:10:05             │ "Students, look at your phones right now.     │                               ┌───────────────────┴───────────────────┐                       │
                      │  A live 2-minute countdown timer is ticking:  │                               │ Mobile screen shows live countdown:   │   Live countdown ticks    │
                      │  the exam doors open in 01:55!"               │                               │ "Doors opening in 01:55...            │   on all 280 phones!      │
                      │───────────────────────────────────────────────┼──────────────────────────────▶│  Please prepare permit and QR code" │──────────────────────▶│
                      │                                               │                               └───────────────────┬───────────────────┘                       │
                      │                                               │                                                   │                                           │
 00:10:30             │ "Proctor briefing: Standard 2B lead pencils   │                                                   │                       Students tap [ Permit ]     │
                      │  only, no scientific calculators, all mobile  │                                                   │                       and preview their digital   │
                      │  phones powered off and stowed in bags."      │                                                   │                       permit with QR code!        │
                      │───────────────────────────────────────────────┼───────────────────────────────────────────────────┼──────────────────────────────────────────▶│
                      │                                               │                                                   │                                           │
 00:12:00             │                 ┌───────────────────────────────────────────────────────────────────┐             │                                           │
                      │                 │ COUNTDOWN REACHES 00:00 → DOORS OPEN & ATTENDANCE IN PROGRESS     │             │                                           │
                      │                 └───────────────────────────────────────────────────────────────────┘             │                                           │
                      │                                               │                                                   │                                           │
 00:12:05             │                                               │                               ┌───────────────────┴───────────────────┐                       │
                      │                                               │                               │ Teammate C displays Examination Permit│                       │
                      │                                               │                               │ Signed QR code shown (Desk #14)       │                       │
                      │                                               │                               └───────────────────┬───────────────────┘                       │
                      │                                               │                                                   │                                           │
 00:12:15             │                               ┌───────────────┴───────────────┐        Presents QR code to proctor│                                           │
                      │                               │ Proctor Station (/monitoring) │◀──────────────────────────────────│                                           │
                      │                               │ Scans QR token in 0.5s!       │                                   │                                           │
                      │                               │ Roster row 14: PRESENT!       │                                   │                                           │
                      │                               └───────────────┬───────────────┘                                   │                                           │
                      │                                               │                                                   │                                           │
 00:12:25             │                                               │                               ┌───────────────────┴───────────────────┐                       │
                      │                                               │                               │ Phone updates immediately:            │                       │
                      │                                               │                               │ "Checked in at 09:02 AM —             │                       │
                      │                                               │                               │  Please proceed to Desk #14"          │                       │
                      │                                               │                               └───────────────────────────────────────┘                       │
                      │                                               │                                                                                               │
 00:12:35             │ "Now: Student #50 arrives early from Santa    │                                                                                               │
                      │  Cruz! She was scheduled for Friday, but is   │                                                   │                       [ PARALLEL COHORT WORK ]    │
                      │  at the door today. Watch her get accommodated"                                                   │                       279 Students on phones:     │
                      │───────────────────────────────────────────────┼───────────────────────────────────────────────────┼──────────────────────▶│ • Tap floating XIAM orb   │
                      │                                               │                                                   │                       │ • Ask: "What if I arrive  │
                      │                               ┌───────────────┴───────────────┐                                   │                       │   late to the exam?"      │
                      │                               │ EMERGENCY WALK-IN REASSIGNMENT│                                   │                       │ • Xiam replies with campus│
                      │                               │ • Clicks [ Accommodate ]      │                                   │                       │   accommodation policy!   │
                      │                               │ • Enters Student #50 reference│                                   │                                           │
                      │                               │ • Selects "Early traveler"    │                                   │                                           │
                      │                               │ • System finds lowest desk #38│                                   │                                           │
                      │                               │ • Binds AssessmentAdmin!      │                                   │                                           │
                      │                               │ • Marks Student #50 PRESENT!  │                                   │                                           │
                      │                               │ • Marks 3 no-shows ABSENT     │                                   │                                           │
                      │                               │ • Clicks [ Close Session ]    │                                   │                                           │
                      │                               └───────────────┬───────────────┘                                   │                                           │
                      │                                               │                                                   │                                           │
 00:12:45             │ "The exam session is officially closed. Before│                                                   │                       [ PARALLEL COHORT WORK ]    │
                      │  Release Day scheduling opens, students can   │                                                   │                       All 280 Students:           │
                      │  check their portal: notice your status now   │                                                   │                       • Pull down to reload phone │
                      │  reads: 'Examination Completed — Scoring and  │                                                   │                       • Status reads:             │
                      │  Result Preparation In Progress'!"            │                                                   │                       • 'Examination Completed —  │
                      │───────────────────────────────────────────────┼───────────────────────────────────────────────────┼──────────────────────▶│    Scoring & Result       │
                      │                                               │                                                   │                       │    Preparation In         │
                      │                                               │                               ┌───────────────────┴───────────────────┐   │    Progress'              │
                      │                                               │                               │ Teammate C shows phone screen:        │   │ • Submission confirmed!   │
                      │                                               │                               │ Portal displays:                      │   │   [STU-PU-01 / STU-PU-03] │
                      │                                               │                               │ 'Examination Completed — Scoring &    │   └───────────────────────────┘
                      │                                               │                               │  Result Preparation In Progress'      │                               │
                      │                                               │                               │ Attendance recorded, waiting scores!  │                               │
                      │                                               │                               └───────────────────────────────────────┘                               │
                      │                                               │                                                                                                       │
                      │           ┌────────────────────────────────────────────────────────────────────────┐                                                          │
                      │           │ PHASE 5: Scoring Progression & Release Scheduling (Min 13:00 – 15:00)  │                                                          │
                      │           └────────────────────────────────────────────────────────────────────────┘                                                          │
                      │                                               │                                                                                                       │
 00:13:00             │                               ┌───────────────┴───────────────┐                                                                                       │
                      │                               │ FAST-TRACK SCORING RUNNER     │                                                                                       │
                      │                               │ Calculates standardized 0–100 │                                                                                       │
                      │                               │ scores for all 279 examinees  │                                                                                       │
                      │                               │ in 3 seconds! Finalizes state!│                                                                                       │
                      │                               │ Prepares DOCX certificates!   │                                                                                       │
                      │                               └───────────────┬───────────────┘                                                                                       │
                      │                                               │                                                                                                       │
 00:13:20             │ "Scores are finalized! Just like on Exam Day, │                                                   │                                           │
                      │  Release Day uses the same scheduling engine. │                                                   │                                           │
                      │  Most students are automatically assigned to  │                                                   │                                           │
                      │  their Covered Court counseling batch, while  │                                                   │                                           │
                      │  special conflict cases can self-book slots!" │                                                   │                                           │
                      │───────────────────────────────────────────────┼───────────────────────────────────────────────────┼──────────────────────────────────────────▶│
                      │                                               │                                                   │                                           │
 00:13:35             │                               ┌───────────────┴───────────────┐                                   │                                           │
                      │                               │ RELEASE DAY SCHEDULING        │                                   │                                           │
                      │                               │ Opens /consultation/sessions  │                                   │                                           │
                      │                               │ • Auto-assigns 265 students   │                                   │                                           │
                      │                               │   into Covered Court batches  │                                   │                                           │
                      │                               │ • Opens 15 Friday slots for   │                                   │                                           │
                      │                               │   self-booking conflict cases │                                   │                                           │
                      │                               │ • Generates batch print       │                                   │                                           │
                      │                               │   receipt for Covered Court   │                                   │                                           │
                      │                               └───────────────┬───────────────┘                                   │                                           │
                      │                                               │                                                   │                                           │
 00:13:50             │ "Students, refresh your portals. 265 of you   │                                                   │                       [ PARALLEL COHORT WORK ]    │
                      │  are assigned to your Covered Court batch, and│                                                   │                       All 280 Students:           │
                      │  those with conflicts can self-book Friday!"  │                                                   │                       • Refresh /applicant/portal │
                      │───────────────────────────────────────────────┼───────────────────────────────────────────────────┼──────────────────────▶│ • See assigned Covered   │
                      │                                               │                                                   │                       │   Court counseling slot!  │
                      │                                               │                                                   │                       │ • Self-book if conflict   │
                      │                                               │                                                   │                       │ • View rating release date│
                      │                                               │                                                   │                                           │
 00:14:10             │ "Now for the Advising Encounter. In professional                                                  │                                           │
                      │  guidance ethics, career recommendations are  │                                                   │                                           │
                      │  discussed face-to-face with a licensed       │                                                   │                                           │
                      │  counselor. Watch these two distinct cases!"  │                                                   │                                           │
                      │───────────────────────────────────────────────┼──────────────────────────────────────────────────▶│                                           │
                      │                                               │                                                   │                                           │
 00:14:25             │                                               │                               ┌───────────────────┴───────────────────┐                       │
                      │                                               │                               │ CASE A: DIRECT ENDORSEMENT (STUDENT 1)│                       │
                      │                                               │                               │ Teammate C shows Mika Reyes:          │                       │
                      │                                               │                               │ • High Math & Logical Aptitude        │                       │
                      │                                               │                               │ • Holland / RIASEC: Investigative     │                       │
                      │                                               │                               │ • Discussed with Guidance Counselor   │                       │
                      │                                               │                               └───────────────────┬───────────────────┘                       │
                      │                                               │                                                   │                                           │
 00:14:40             │                               ┌───────────────┴───────────────┐                                   │                                           │
                      │                               │ GUIDANCE ENDORSES MIKA        │                                   │                                           │
                      │                               │ Opens /consultation/applicants│                                   │                                           │
                      │                               │ Selects [ Endorse: BSIT ]     │                                   │                                           │
                      │                               │ Mika's portal updates live:   │                                   │                                           │
                      │                               │ "Officially Endorsed for BSIT │                                   │                                           │
                      │                               │  Proceed to Window 1 for      │                                   │                                           │
                      │                               │  Enrollment Clearance!"       │                                   │                                           │
                      │                               └───────────────┬───────────────┘                                   │                                           │
                      │                                               │                                                   │                                           │
 00:15:00             │ "Now Case B: an edge case where Guidance refers an applicant to the College Dean for slot review!"│                                           │
                      │───────────────────────────────────────────────┼──────────────────────────────────────────────────▶│                                           │
                      │                                               │                                                   │                                           │
 00:15:15             │                               ┌───────────────┴───────────────┐                                   │                                           │
                      │                               │ CASE B: DEAN REFERRAL         │                                   │                                           │
                      │                               │ Opens Carlos Mendoza (#02)    │                                   │                                           │
                      │                               │ Wants BSIT but marginal score │                                   │                                           │
                      │                               │ Selects [ Refer for Review ]  │                                   │                                           │
                      │                               │ Target: Dean of CIT           │                                   │                                           │
                      │                               └───────────────┬───────────────┘                                   │                                           │
                      │                                               │                                                   │                                           │
 00:15:30             │                                               │                               ┌───────────────────┴───────────────────┐                       │
                      │                                               │                               │ Carlos's phone portal updates:        │                       │
                      │                                               │                               │ "Status: Referred to College Dean     │                       │
                      │                                               │                               │  for Slot Confirmation & Review"      │                       │
                      │                                               │                               └───────────────────────────────────────┘                       │
                      │                                               │                                                                                               │
 00:15:45             │ "Carlos's portal informs him he is routed to  │                                                                                               │
                      │  the Dean. Now watch the Dean's workspace!"   │                                                                                               │
                      │───────────────────────────────────────────────┼──────────────────────────────────────────────────▶│                                           │
                      │                                               │                                                   │                                           │
 00:16:00             │                               ┌───────────────┴───────────────┐                                   │                                           │
                      │                               │ DEAN WORKSPACE & PAIRED CHAT  │                                   │                                           │
                      │                               │ Logs in as program.head.bsit  │                                   │                                           │
                      │                               │ Opens /staff/programs/BSIT    │                                   │                                           │
                      │                               │ • Quota: Cap 80, Left 34      │                                   │                                           │
                      │                               │ • Opens Follow-up: Carlos     │                                   │                                           │
                      │                               │ • Opens Paired Thread (C5/D4):│                                   │                                           │
                      │                               │   Guidance: "Wants BSIT"      │                                   │                                           │
                      │                               │   Dean: "Headroom available,  │                                   │                                           │
                      │                               │          approved for BSIT."  │                                   │                                           │
                      │                               │ Clicks [ Clear Referral ]     │                                   │                                           │
                      │                               │ Carlos is cleared for BSIT!   │                                   │                                           │
                      │                               └───────────────────────────────┘                                   │                                           │

---

### Phase 7: Clearance & The 9-Item TAM Survey Blitz (Minutes 17:00 – 20:00)
*Target TAM Items: `STU-PU-05` (Overall Usefulness) | `STU-PEOU-04` (Overall Ease of Use)*

```
 ┌─────────────────────────────────────────┐  ┌───────────────────────────────────────────────┐  ┌─────────────────────────────────────────────────┐  ┌───────────────────────────────┐
 │ LANE 1: Presenter (Teammate A on Mic)   │  │ LANE 2: Staff Console (Teammate B - Registrar)│  │ LANE 3: Demo Pilot (Teammate C - Student Screen)│  │ LANE 4: 280 Students on Phones│
 └────────────────────┬────────────────────┘  └───────────────────────┬───────────────────────┘  └────────────────────────┬────────────────────────┘  └───────────────┬───────────────┘
                      │                                               │                                                   │                                           │
 00:17:00             │                               ┌───────────────┴───────────────┐                                   │                                           │
                      │                               │ REGISTRAR CLEARANCE DESK      │                                   │                                           │
                      │                               │ Opens /registrar/enrollment   │                                   │                                           │
                      │                               │ • Explains milestone facts:   │                                   │                                           │
                      │                               │   Accepted, Scored, Released, │                                   │                                           │
                      │                               │   Advised.                    │                                   │                                           │
                      │                               │                               │                                   │                                           │
                      │                               │ ⚠️ MISSING DOCUMENT GATE:      │                                   │                                           │
                      │                               │ Student #03 has missing PSA!  │                                   │                                           │
                      │                               │ Clearance button is DISABLED! │                                   │                                           │
                      │                               │ Cannot enroll without docs!   │                                   │                                           │
                      │                               │                               │                                   │                                           │
                      │                               │ Student #01 (Mika) presents   │                                   │                                           │
                      │                               │ complete physical documents at│                                   │                                           │
                      │                               │ Window 1 (Form 138, PSA, Good │                                   │                                           │
                      │                               │ Moral, Brown Envelope).       │                                   │                                           │
                      │                               │ Registrar clicks [ Verify ]   │                                   │                                           │
                      │                               │ on all items → Clicks         │                                   │                                           │
                      │                               │ [ Confirm Admission Clearance]│                                   │                                           │
                      │                               │ Clicks [ Issue Sheet ]!       │                                   │                                           │
                      │                               │ Official Enrollment Sheet     │                                   │                                           │
                      │                               │ with security hash issued!    │                                   │                                           │
                      │                               └───────────────┬───────────────┘                                   │                                           │
 00:17:15             │ "Before we finish, look at Teammate C's screen:                                                   │                                           │
                      │  she is opening our Public Homepage (/) to show                                                   │                                           │
                      │  the campus announcements and cycle health!"  │                                                   │                                           │
                      │───────────────────────────────────────────────┼──────────────────────────────────────────────────▶│                                           │
                      │                                               │                                                   │                                           │
 00:17:25             │                                               │                               ┌───────────────────┴───────────────────┐                       │
                      │                                               │                               │ TEAMMATE C OPENS HOMEPAGE (/)         │                       │
                      │                                               │                               │ • Live admission cycle health status  │                       │
                      │                                               │                               │ • Campus Announcement Banner:         │                       │
                      │                                               │                               │   "Free Tumblers & Welcome Kits for   │                       │
                      │                                               │                               │    Incoming Freshmen at Student Ctr"  │                       │
                      │                                               │                               │ • Admission guidelines & FAQs clean!  │                       │
                      │                                               │                               └───────────────────┬───────────────────┘                       │
                      │                                               │                                                   │                                           │
 00:17:45             │ "That completes the entire institutional cycle!                                                   │                                           │
                      │  Look at your Google Meet chat: I just dropped                                                    │                                           │
                      │  the link to our 9-question TAM survey.       │                                                   │                                           │
                      │  Watch our shared screen as your responses    │                                                   │                                           │
                      │  stream live into Google Sheets!"             │                                                   │                                           │
                      │───────────────────────────────────────────────┼───────────────────────────────────────────────────┼──────────────────────────────────────────▶│
                      │                                               │                                                   │                                           │
 00:18:00             │                                               │                               ┌───────────────────┴───────────────────┐   280 Students open Google    │
                      │                                               │                               │ SHARES LIVE GOOGLE SHEETS DASHBOARD   │   Form link on phones:        │
                      │                                               │                               │                                       │   • STU-PU-01: Portal Useful  │
                      │                                               │                               │ 📊 LIVE RESPONSE COUNTER STREAMING:   │   • STU-PU-02: Messages Easy  │
                      │                                               │                               │ • 00:30: 64 responses                 │   • STU-PU-03: Schedule Clear │
                      │                                               │                               │ • 01:00: 158 responses                │   • STU-PU-04: Results Help   │
                      │                                               │                               │ • 01:30: 242 responses                │   • STU-PEOU-01: Login Easy   │
                      │                                               │                               │ • 02:00: 280 / 280 RESPONSES!         │   • STU-PEOU-02: Inquiry Easy │
                      │                                               │                               │                                       │   • STU-PEOU-03: Mental Effort│
                      │                                               │                               │ Full N=280 statistical dataset        │   • STU-PU/PEOU-Overall       │
                      │                                               │                               │ captured live on call!                │                               │
                      │                                               │                               └───────────────────────────────────────┘                               │
                      │                                                                                                                                                       │
 00:19:45             │ "All 280 responses received! Full statistical dataset secured. Thank you everyone for participating!"                                                 │
                      │───────────────────────────────────────────────┼───────────────────────────────────────────────────┼──────────────────────────────────────────▶│

---

### What Makes This Runbook Complete:

1. **Every student action is 100% anchored to the 9 signed TAM questions.** When students answer `STU-PU-03` (schedule view), they just tapped Find Venue and viewed the Campus Compass 2 minutes ago.
2. **Teammate C is the visual anchor.** The 280 students never wonder where to tap; they follow Teammate C's mobile screen in real time.
3. **The 279 students are actively engaged in parallel.** While edge cases (like Rowan's blurred report card or Student #50's early walk-in) are showcased on screen, the 279 students test their own compass, explore their desk numbers, or try out the Xiam AI assistant.
4. **All 280 TAM responses are collected live on the call** before anyone leaves Google Meet.
5. Saved permanently as [`docs/planning/APPLICANT-TAM-DEMO-RUNBOOK.md`](docs/planning/APPLICANT-TAM-DEMO-RUNBOOK.md).
