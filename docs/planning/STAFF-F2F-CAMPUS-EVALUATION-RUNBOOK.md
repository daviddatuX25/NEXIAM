# NEXIAM Staff Face-to-Face (F2F) Campus Evaluation Runbook
**ISPSC Tagudin Campus · Administration & Student Affairs Buildings · In-Person Research Runbook**

This runbook orchestrates the **in-person, face-to-face (F2F) university staff evaluation sessions** conducted by the three researchers across three campus office stations:
1. **Station 1: Office of the University Registrar** (Administration Building, Ground Floor)
2. **Station 2: Guidance & Testing Center** (Student Affairs Building, Ground Floor)
3. **Station 3: College Deans & Academic Program Heads** (College Department Offices)

---

## 1. The 3-Person Researcher Team Division of Responsibilities

```mermaid
flowchart TD
    Staff["👤 Office Evaluator<br/>(Registrar / Guidance Counselor / Dean)<br/>Sits at desk with evaluation laptop & printed Task Card"]
    
    A["🎙️ Teammate A: Lead Facilitator<br/>• Greets the campus official & maintains professional tone<br/>• Reads the 60-second verbatim neutral briefing<br/>• Hands over Task Card & physical Paper Questionnaire<br/>• Narrates transitions and leads the bonus showcase"]
    
    B["💻 Teammate B: Tech & Reset Operator<br/>• Executes the 1-click background stage reset command before entry<br/>• Sets up evaluation laptop & verifies local/tunnel network connectivity<br/>• Operates staff counterpart controls during paired demonstrations"]
    
    C["📝 Teammate C: Silent Scribe & Live Mobile Pilot<br/>• Holds smartphone (390×844) demonstrating live student reactions<br/>• Timestamps each task on clipboard (Time on Task)<br/>• Records qualitative quotes verbatim without coaching or speaking"]

    A <--> Staff
    B --> Staff
    Staff <--> C
```

---

## 2. Station 1: Office of the University Registrar (Scenario B — Tasks B1–B6)
*Target Personnel: Registrar Administrator & Admissions Records Clerk*  
*Session Time Budget: 12–15 Minutes*  
*TAM Questionnaire: Appendix J Section A (10 Statements: `REG-PU-01..05`, `REG-PEOU-01..05`)*

### Step 0: Background Reset (Before Entering Office)
```bash
docker compose -f system/compose.yaml exec -T app php artisan demo:stage registrar --purpose=research --operator=5 --action=prepare
docker compose -f system/compose.yaml exec -T app php artisan demo:stage registrar --purpose=research --operator=5 --confirm=<UUID>
```

### Core TAM Sequence Diagram (Minutes 00:00 – 11:30)

```
 ┌────────────────────────────────┐  ┌──────────────────────────────────┐  ┌──────────────────────────────────┐  ┌────────────────────────────────┐
 │ Teammate A (Lead Facilitator)  │  │ Teammate B (Tech / Reset)        │  │ Staff Evaluator (Registrar Admin)│  │ Teammate C (Silent Scribe)     │
 └───────────────┬────────────────┘  └────────────────┬─────────────────┘  └────────────────┬─────────────────┘  └───────────────┬────────────────┘
                 │                                    │                                     │                                    │
 00:00           │ "Good morning Ma'am! Thank you for │                                     │                                    │
                 │  accommodating our capstone team.  │                                     │                                    │
                 │  Today we are evaluating NEXIAM's  │                                     │                                    │
                 │  admissions and clearance system   │                                     │                                    │
                 │  using synthetic applicant records."                                     │                                    │
                 │────────────────────────────────────┼────────────────────────────────────▶│                                    │
                 │                                    │                                     │                                    │
                 │ Hands printed Task Card B          │                                     │                                    │
                 │ (Tasks B1–B6) & gestures to laptop │                                     │                                    │
                 │────────────────────────────────────┼────────────────────────────────────▶│                                    │
                 │                                    │                                     │                                    │
                 │ "Please read the 6 tasks and work  │                                     │                                    │
                 │  at your natural pace. We cannot   │                                     │                                    │
                 │  guide your clicks, but we are     │                                     │                                    │
                 │  here for any technical glitch."   │                                     │                                    │
                 │────────────────────────────────────┼────────────────────────────────────▶│                                    │
                 │                                    │                                     │                                    │
 01:30           │                                    │                                     │ ┌──────────────────────────────────┴───────────────────┐
                 │                                    │                                     │ │ CORE TAM TASK B1 & B2: INTAKE DOSSIER & CHECKLIST    │
                 │                                    │                                     │ └──────────────────────────────────┬───────────────────┘
                 │                                    │                                     │                                    │
                 │                                    │                                     ├───┐                                │
                 │                                    │                                     │   │ Opens /admissions queue        │
                 │                                    │                                     │   │ Clicks "Robin Reyes"           │
                 │                                    │                                     │   │ Reviews legal name, strand,    │
                 │                                    │                                     │   │ and Tagudin PSGC address (B1)  │
                 │                                    │                                     │   │                                │
                 │                                    │                                     │   │ Scrolls to Document Checklist: │
                 │                                    │                                     │   │ • Form 138 (Card / Sheet)      │
                 │                                    │                                     │   │ • PSA Birth Cert (Security)    │
                 │                                    │                                     │   │ • Brown Envelope (Container)   │
                 │                                    │                                     │   │ Notes clear separation! (B2)   │
                 │                                    │                                     ◀───┘                                │
                 │                                    │                                     │                                    ├───┐
                 │                                    │                                     │                                    │   │ Scribe marks:
                 │                                    │                                     │                                    │   │ • B1: COMPLETED (01m:15s)
                 │                                    │                                     │                                    │   │ • B2: COMPLETED (01m:40s)
                 │                                    │                                     │                                    │   │ Notes quote: "Maganda
                 │                                    │                                     │                                    │   │  hiwalay ang envelope"
                 │                                    │                                     │                                    ◀───┘
                 │                                    │                                     │                                    │
 04:30           │                                    │                                     │ ┌──────────────────────────────────┴───────────────────┐
                 │                                    │                                     │ │ CORE TAM TASK B4: CORRECTION REQUEST                 │
                 │                                    │                                     │ └──────────────────────────────────┬───────────────────┘
                 │                                    │                                     │                                    │
                 │                                    │                                     ├───┐                                │
                 │                                    │                                     │   │ Opens "Rowan Mendoza"          │
                 │                                    │                                     │   │ Clicks [ Return for Correct ]  │
                 │                                    │                                     │   │ Types: "School strand typo"    │
                 │                                    │                                     │   │ Clicks [ Send Request ]        │
                 │                                    │                                     │   │ Status flips: Needs Correction │
                 │                                    │                                     ◀───┘                                │
                 │                                    │                                     │                                    ├───┐
                 │                                    │                                     │                                    │   │ Scribe marks:
                 │                                    │                                     │                                    │   │ • B4: COMPLETED (01m:10s)
                 │                                    │                                     │                                    │   │ • 0 errors / 0 hints
                 │                                    │                                     │                                    ◀───┘
                 │                                    │                                     │                                    │
 06:00           │                                    │                                     │ ┌──────────────────────────────────┴───────────────────┐
                 │                                    │                                     │ │ CORE TAM TASK B3, B5, B6: CLEARANCE & SHEET ISSUANCE │
                 │                                    │                                     │ └──────────────────────────────────┬───────────────────┘
                 │                                    │                                     │                                    │
                 │                                    │                                     ├───┐                                │
                 │                                    │                                     │   │ Opens /registrar/enrollment-el │
                 │                                    │                                     │   │ Searches "Rhea Santos" (B3)    │
                 │                                    │                                     │   │                                │
                 │                                    │                                     │   │ Reviews Milestone Spine (B5):  │
                 │                                    │                                     │   │ • Accepted: Checked            │
                 │                                    │                                     │   │ • Exam Scored: Checked         │
                 │                                    │                                     │   │ • Result Released: Checked     │
                 │                                    │                                     │   │ • Advising: Endorsed BSIT      │
                 │                                    │                                     │   │                                │
                 │                                    │                                     │   │ Verifies Form 138 & PSA        │
                 │                                    │                                     │   │ Clicks [ Confirm Clearance ]   │
                 │                                    │                                     │   │ Clicks [ Issue Sheet ] (B6)    │
                 │                                    │                                     │   │ Official Enrollment Sheet with │
                 │                                    │                                     │   │ transaction code appears!      │
                 │                                    │                                     ◀───┘                                │
                 │                                    │                                     │                                    ├───┐
                 │                                    │                                     │                                    │   │ Scribe marks:
                 │                                    │                                     │                                    │   │ • B3, B5, B6: COMPLETED
                 │                                    │                                     │                                    │   │ Total task time: 08m:45s
                 │                                    │                                     │                                    ◀───┘
                 │                                    │                                     │                                    │
 09:30           │ ┌──────────────────────────────────┴─────────────────────────────────────┴────────────────────────────────────┐       │
                 │ │ MANDATORY RESEARCH GATE: PHYSICAL QUESTIONNAIRE COLLECTION (10 TAM ITEMS)                                  │       │
                 │ └──────────────────────────────────┬─────────────────────────────────────┬────────────────────────────────────┘       │
                 │                                    │                                     │                                    │
                 │ Hands printed paper survey         │                                     │                                    │
                 │ (Section A: 10 TAM statements)     │                                     │                                    │
                 │ with black ballpen to Registrar    │                                     │                                    │
                 │────────────────────────────────────┼────────────────────────────────────▶│                                    │
                 │                                    │                                     │                                    │
                 │                                    │                                     │ Evaluator rates 10 statements      │
                 │                                    │                                     │ on 1–5 scale with pen (2 mins):    │
                 │                                    │                                     │ • REG-PU-01..05: Usefulness        │
                 │                                    │                                     │ • REG-PEOU-01..05: Ease of Use     │
                 │                                    │                                     │                                    │
 11:30           │ Receives signed paper survey       │                                     │                                    │
                 │ Stores in physical research folder │                                     │                                    │
                 │◀───────────────────────────────────┼─────────────────────────────────────│                                    │
```

### Advanced Registrar Showcase (Minutes 12:00 – 16:00)

```
 12:00           │ "Now that our evaluation is signed,│                                     │                                    │
                 │  Ma'am, let us show you 4 advanced │                                     │                                    │
                 │  features built for the Registrar!"│                                     │                                    │
                 │────────────────────────────────────┼────────────────────────────────────▶│                                    │
                 │                                    │                                     │                                    │
 12:15           │ ┌──────────────────────────────────┴─────────────────────────────────────┴──────────────────────────────────┐ │
                 │ │ REGISTRAR ADVANCED 1: CUSTOM TRACK REQUIREMENTS CATALOG                                                   │ │
                 │ └──────────────────────────────────┬─────────────────────────────────────┬──────────────────────────────────┘ │
                 │                                    │                                     │                                    │
                 │                                    ├───┐                                 │                                    │
                 │                                    │   │ Opens /setup/requirements       │                                    │
                 │                                    │   │ Clicks [ Add Requirement ]      │                                    │
                 │                                    │   │ Shows track targeting: mandate  │                                    │
                 │                                    │   │ Honorable Dismissal for Trans-  │                                    │
                 │                                    │   │ ferees without asking Freshmen! │                                    │
                 │                                    ◀───┘                                 │                                    │
                 │                                    │                                     │                                    │
 13:15           │ ┌──────────────────────────────────┴─────────────────────────────────────┴──────────────────────────────────┐ │
                 │ │ REGISTRAR ADVANCED 2: CREDENTIAL REISSUANCE & FRAUD REVOCATION                                            │ │
                 │ └──────────────────────────────────┬─────────────────────────────────────┬──────────────────────────────────┘ │
                 │                                    │                                     │                                    │
                 │                                    ├───┐                                 │                                    │
                 │                                    │   │ Opens applicant dossier         │                                    │
                 │                                    │   │ Clicks [ Reissue Access Key ]   │                                    │
                 │                                    │   │ Invalidates lost phone key,     │                                    │
                 │                                    │   │ issues fresh secure challenge!  │                                    │
                 │                                    │   │                                 │                                    │
                 │                                    │   │ Opens cleared applicant:        │                                    │
                 │                                    │   │ Clicks [ Revoke Clearance ]     │                                    │
                 │                                    │   │ Enters reason: "Fake PSA cert"  │                                    │
                 │                                    │   │ Clearance revoked cleanly!      │                                    │
                 │                                    ◀───┘                                 │                                    │
                 │                                    │                                     │                                    │
 14:30           │ ┌──────────────────────────────────┴─────────────────────────────────────┴──────────────────────────────────┐ │
                 │ │ REGISTRAR ADVANCED 3: SIS ENROLLMENT EXPORT & AUDIT DATA PRIVACY                                          │ │
                 │ └──────────────────────────────────┬─────────────────────────────────────┬──────────────────────────────────┘ │
                 │                                    │                                     │                                    │
                 │                                    ├───┐                                 │                                    │
                 │                                    │   │ Opens /reports                  │                                    │
                 │                                    │   │ Clicks [ Export CSV for SIS ]   │                                    │
                 │                                    │   │ Streams 270 cleared students    │                                    │
                 │                                    │   │ formatted for campus SIS import!│                                    │
                 │                                    │   │                                 │                                    │
                 │                                    │   │ Opens /staff/logs (Admissions)  │                                    │
                 │                                    │   │ Shows audit trail: all clerk    │                                    │
                 │                                    │   │ actions recorded, student birth-│                                    │
                 │                                    │   │ dates & phones securely masked! │                                    │
                 │                                    ◀───┘                                 │                                    │
                 │                                    │                                     │                                    ├───┐
                 │                                    │                                     │                                    │   │ Scribe captures
                 │                                    │                                     │                                    │   │ Registrar remark:
                 │                                    │                                     │                                    │   │ "May proteksyon sa
                 │                                    │                                     │                                    │   │  data privacy ang opisina"
                 │                                    │                                     │                                    ◀───┘
```

---

## 3. Station 2: Guidance & Testing Center (Scenario C — Tasks C1–C8)
*Target Personnel: Licensed Guidance Counselor & Testing Coordinator*  
*Session Time Budget: 15–18 Minutes*  
*TAM Questionnaire: Appendix J Section B (10 Statements: `GUD-PU-01..07`, `GUD-PEOU-01..03`)*

### Step 0: Background Reset (Before Entering Office)
```bash
docker compose -f system/compose.yaml exec -T app php artisan demo:stage guidance --purpose=research --operator=5 --action=prepare
docker compose -f system/compose.yaml exec -T app php artisan demo:stage guidance --purpose=research --operator=5 --confirm=<UUID>
```

### Collaborative Dual-Device Sequence Diagram (Minutes 00:00 – 14:00)

```
 ┌────────────────────────────────┐  ┌──────────────────────────────────┐  ┌──────────────────────────────────┐  ┌────────────────────────────────┐
 │ Teammate A (Lead Facilitator)  │  │ Staff Evaluator (Guidance Couns.)│  │ Teammate C (Live Student Phone)  │  │ Teammate B (Tech / Pipeline)   │
 └───────────────┬────────────────┘  └────────────────┬─────────────────┘  └────────────────┬─────────────────┘  └───────────────┬────────────────┘
                 │                                    │                                     │                                    │
 00:30           │ "Good morning Ma'am! You will      │                                     │                                    │
                 │  drive the Guidance console, while │                                     │                                    │
                 │  my teammate plays a live student  │                                     │                                    │
                 │  on her smartphone right beside us"│                                     │                                    │
                 │───────────────────────────────────▶│                                     │                                    │
                 │                                    │                                     │                                    │
 01:15           │ ┌──────────────────────────────────┴─────────────────────────────────────┴──────────────────────────────────┐ │
                 │ │ TASK C1: EXAM SCHEDULING — AUTO-DISTRIBUTE & STUDENT SELF-BOOKING                                         │ │
                 │ └──────────────────────────────────┬─────────────────────────────────────┬──────────────────────────────────┘ │
                 │                                    │                                     │                                    │
                 │                                    ├───┐                                 │                                    │
                 │                                    │   │ Opens /exams/sessions           │                                    │
                 │                                    │   │ Clicks [ Auto-Distribute ]      │                                    │
                 │                                    │   │ Balances 35 students in 1 sec!  │                                    │
                 │                                    │   │ Clicks 3-dot on Friday slot →   │                                    │
                 │                                    │   │ Selects [ Open Reservation ]    │                                    │
                 │                                    ◀───┘                                 │                                    │
                 │                                    │                                     │                                    │
 02:30           │ "Watch Teammate C's phone book     │                                     ├───┐                                │
                 │  that Friday slot live!"           │                                     │   │ Teammate C opens phone:        │
                 │───────────────────────────────────▶│                                     │   │ /applicant/schedule            │
                 │                                    │                                     │   │ Friday AM slot appears live!   │
                 │                                    │                                     │   │ Taps [ Book Slot ] → Confirmed!│
                 │                                    │                                     │   │ Shows permit on phone screen   │
                 │                                    │                                     ◀───┘                                │
                 │                                    │                                     │                                    │
 03:00           │                                    ├───┐                                 │                                    │
                 │                                    │   │ Counselor reloads desktop:      │                                    │
                 │                                    │   │ Friday capacity updates: 1/5!   │                                    │
                 │                                    │   │ Clicks [ Publish Sessions ]     │                                    │
                 │                                    ◀───┘                                 │                                    │
                 │                                    │                                     │                                    │
 03:45           │ ┌──────────────────────────────────┴─────────────────────────────────────┴──────────────────────────────────┐ │
                 │ │ TASK C8 & EMERGENCY WALK-IN: PROCTOR STATION & REASSIGNMENT                                               │ │
                 │ └──────────────────────────────────┬─────────────────────────────────────┬──────────────────────────────────┘ │
                 │                                    │                                     │                                    │
                 │                                    ├───┐                                 │                                    │
                 │                                    │   │ Opens /exams/sessions/1/monitor │                                    │
                 │                                    │   │ Marks Examinee #1 PRESENT       │                                    │
                 │                                    │   │ Marks Examinee #2 ABSENT        │                                    │
                 │                                    ◀───┘                                 │                                    │
                 │                                    │                                     │                                    │
 04:45           │ "Now the emergency: Teammate C was │                                     │                                    │
                 │  scheduled for Friday, but her     │                                     │                                    │
                 │  family traveled 80km from Santa   │                                     │                                    │
                 │  Cruz and she is at your door today│                                     │                                    │
                 │  asking to take the test now!"     │                                     │                                    │
                 │───────────────────────────────────▶│                                     │                                    │
                 │                                    │                                     ├───┐                                │
                 │                                    │                                     │   │ Shows Friday scheduled permit: │
                 │                                    │                                     │   │ "Ma'am, pwede po mag-exam now?"│
                 │                                    │                                     ◀───┘                                │
                 │                                    │                                     │                                    │
 05:20           │                                    ├───┐                                 │                                    │
                 │                                    │   │ Clicks [ Accommodate Applicant ]│                                    │
                 │                                    │   │ Enters Teammate C reference code│                                    │
                 │                                    │   │ Reason: "travel_distance"       │                                    │
                 │                                    │   │ System allocates Desk #38       │                                    │
                 │                                    │   │ Binds AssessmentAdministration! │                                    │
                 │                                    │   │ Clicks [ Confirm ]              │                                    │
                 │                                    ◀───┘                                 │                                    │
                 │                                    │                                     │                                    │
 06:00           │ "Teammate C, pull down to reload   │                                     ├───┐                                │
                 │  your phone right in front of her!"│                                     │   │ PULLS DOWN TO REFRESH PHONE:   │
                 │───────────────────────────────────▶│                                     │   │ 💥 DATE JUMPS LIVE:            │
                 │                                    │                                     │   │ Friday → TODAY MONDAY 09:00 AM │
                 │                                    │                                     │   │ Room ITBR-106 · DESK #38!      │
                 │                                    │                                     │   │ Taps [ View Permit ] → QR Code │
                 │                                    │                                     ◀───┘                                │
                 │                                    │                                     │                                    │
 06:30           │                                    ├───┐                                 │                                    │
                 │                                    │   │ Counselor scans QR code:        │                                    │
                 │                                    │   │ Desk #38 turns green: PRESENT!  │                                    │
                 │                                    │   │ Clicks [ Close Session ]        │                                    │
                 │                                    ◀───┘                                 │                                    │
                 │                                    │                                     │                                    │
 07:30           │ ┌──────────────────────────────────┴─────────────────────────────────────┴──────────────────────────────────┐ │
                 │ │ TASK C2: STANDARDIZED SCORING PROGRESSION (0–100 SCALE)                                                   │ │
                 │ └──────────────────────────────────┬─────────────────────────────────────┬──────────────────────────────────┘ │
                 │                                    │                                     │                                    │
                 │                                    ├───┐                                 │                                    │
                 │                                    │   │ Opens /grading                  │                                    │
                 │                                    │   │ Opens Teammate C's scoring card │                                    │
                 │                                    │   │ Enters subtests (0–100 scale):  │                                    │
                 │                                    │   │ • Verbal: 88, Math: 92, Sci: 85 │                                    │
                 │                                    │   │ Tries 105 → rejected by bounds! │                                    │
                 │                                    │   │ Clicks [ Finalize Session ]     │                                    │
                 │                                    │   │ Score snapshot frozen!          │                                    │
                 │                                    ◀───┘                                 │                                    │
                 │                                    │                                     │                                    │
 09:15           │ ┌──────────────────────────────────┴─────────────────────────────────────┴──────────────────────────────────┐ │
                 │ │ TASK C3, C5, C6, C7: ADVISING ENCOUNTER, PAIRED CHAT & RESULT DELIVERY                                   │ │
                 │ └──────────────────────────────────┬─────────────────────────────────────┬──────────────────────────────────┘ │
                 │                                    │                                     │                                    │
                 │                                    ├───┐                                 │                                    │
                 │                                    │   │ Opens /consultation/applicants  │                                    │
                 │                                    │   │ Inspects Holland/RIASEC Radar   │                                    │
                 │                                    │   │ Hexagon & aptitude profile (C3) │                                    │
                 │                                    │   │                                 │                                    │
                 │                                    │   │ Opens Student 2 (Carlos)        │                                    │
                 │                                    │   │ Clicks [ Refer for Review ]     │                                    │
                 │                                    │   │ Types note to BSIT Dean (C5)    │                                    │
                 │                                    │   │ Sends message to Dean!          │                                    │
                 │                                    ◀───┘                                 │                                    │
                 │                                    │                                     │ ┌──────────────────────────────────┴───────────────────┐
                 │                                    │                                     │ │ Teammate B logs in as Dean on tablet:                │
                 │                                    │                                     │ │ Opens /staff/programs/BSIT → Checks Quota headroom   │
                 │                                    │                                     │ │ Opens thread → Types: "Approved for BSIT."           │
                 │                                    │                                     │ └──────────────────────────────────┬───────────────────┘
                 │                                    │                                     │                                    │
 11:30           │                                    ├───┐                                 │                                    │
                 │                                    │   │ Counselor refreshes thread:     │                                    │
                 │                                    │   │ Dean's reply appears in real    │                                    │
                 │                                    │   │ time! Referral cleared for BSIT!│                                    │
                 │                                    │   │                                 │                                    │
                 │                                    │   │ Opens Student 1 (Mika Reyes):   │                                    │
                 │                                    │   │ Clicks [ Record Decision ] (C6) │                                    │
                 │                                    │   │ Endorses Mika into BSIT!        │                                    │
                 │                                    │   │                                 │                                    │
                 │                                    │   │ Opens /release (C7):            │                                    │
                 │                                    │   │ Shows active DOCX Legal template│                                    │
                 │                                    │   │ Generates batch print receipt   │                                    │
                 │                                    │   │ for Covered Court distribution! │                                    │
                 │                                    ◀───┘                                 │                                    │
                 │                                    │                                     │                                    ├───┐
                 │                                    │                                     │                                    │   │ Scribe marks:
                 │                                    │                                     │                                    │   │ • C1 to C8: ALL COMPLETED!
                 │                                    │                                     │                                    │   │ Total task time: 13m:15s
                 │                                    │                                     │                                    ◀───┘
                 │                                    │                                     │                                    │
 13:30           │ ┌──────────────────────────────────┴─────────────────────────────────────┴────────────────────────────────────┐       │
                 │ │ MANDATORY RESEARCH GATE: PHYSICAL QUESTIONNAIRE COLLECTION (10 TAM ITEMS)                                  │       │
                 │ └──────────────────────────────────┬─────────────────────────────────────┬────────────────────────────────────┘       │
                 │                                    │                                     │                                    │
                 │ Hands printed Section B survey     │                                     │                                    │
                 │ (10 statements) with black ballpen │                                     │                                    │
                 │───────────────────────────────────▶│                                     │                                    │
                 │                                    │ Counselor completes 10 items        │                                    │
                 │                                    │ with pen in 2 minutes               │                                    │
                 │                                    │                                     │                                    │
 15:30           │ Receives signed paper survey       │                                     │                                    │
                 │ Stores in physical research folder │                                     │                                    │
                 │◀───────────────────────────────────│                                     │                                    │
```

---

## 4. Station 3: College Deans & Academic Leaders (Scenario D — Tasks D1–D4)
*Target Personnel: College Deans / Academic Program Heads (e.g. BSIT Dean / CIT)*  
*Session Time Budget: 10–12 Minutes*  
*TAM Questionnaire: Appendix J Section D (8 Statements: `LEAD-PU-01..04`, `LEAD-PEOU-01..04`)*

### Step 0: Background Reset (Before Entering Dean's Office)
```bash
docker compose -f system/compose.yaml exec -T app php artisan demo:stage academic-leader --purpose=research --operator=5 --action=prepare
docker compose -f system/compose.yaml exec -T app php artisan demo:stage academic-leader --purpose=research --operator=5 --confirm=<UUID>
```

### Executive Sequence Diagram (Minutes 00:00 – 10:00)

```
 ┌────────────────────────────────┐  ┌──────────────────────────────────┐  ┌──────────────────────────────────┐  ┌────────────────────────────────┐
 │ Teammate A (Lead Facilitator)  │  │ Teammate B (Tech / Reset)        │  │ Staff Evaluator (College Dean)   │  │ Teammate C (Silent Scribe)     │
 └───────────────┬────────────────┘  └────────────────┬─────────────────┘  └────────────────┬─────────────────┘  └───────────────┬────────────────┘
                 │                                    │                                     │                                    │
 00:00           │ "Good morning Dean! Thank you for  │                                     │                                    │
                 │  granting us 10 minutes. Today we  │                                     │                                    │
                 │  are testing the Academic Leader   │                                     │                                    │
                 │  and departmental quota workspace."│                                     │                                    │
                 │────────────────────────────────────┼────────────────────────────────────▶│                                    │
                 │                                    │                                     │                                    │
                 │ Hands printed Task Card D (D1–D4)  │                                     │                                    │
                 │────────────────────────────────────┼────────────────────────────────────▶│                                    │
                 │                                    │                                     │                                    │
 01:00           │                                    │                                     │ ┌──────────────────────────────────┴───────────────────┐
                 │                                    │                                     │ │ CORE TAM TASK D1: OWN-PROGRAM QUOTA & HEADROOM       │
                 │                                    │                                     │ └──────────────────────────────────┬───────────────────┘
                 │                                    │                                     │                                    │
                 │                                    │                                     ├───┐                                │
                 │                                    │                                     │   │ Opens /staff/programs/BSIT     │
                 │                                    │                                     │   │ Inspects Quota Card (D1):      │
                 │                                    │                                     │   │ • Approved Capacity: 80 seats  │
                 │                                    │                                     │   │ • Committed Admissions: 46     │
                 │                                    │                                     │   │ • Remaining Headroom: 34       │
                 │                                    │                                     ◀───┘                                │
                 │                                    │                                     │                                    ├───┐
                 │                                    │                                     │                                    │   │ Scribe marks:
                 │                                    │                                     │                                    │   │ • D1: COMPLETED (01m:10s)
                 │                                    │                                     │                                    │   │ Evaluates LEAD-PU-01
                 │                                    │                                     │                                    │   │ and LEAD-PEOU-01!
                 │                                    │                                     │                                    ◀───┘
                 │                                    │                                     │                                    │
 02:30           │                                    │                                     │ ┌──────────────────────────────────┴───────────────────┐
                 │                                    │                                     │ │ CORE TAM TASK D2: DEPARTMENTAL CANDIDATE LIST        │
                 │                                    │                                     │ └──────────────────────────────────┬───────────────────┘
                 │                                    │                                     │                                    │
                 │                                    │                                     ├───┐                                │
                 │                                    │                                     │   │ Clicks [ Candidates ] tab (D2) │
                 │                                    │                                     │   │ Reviews list of endorsed       │
                 │                                    │                                     │   │ applicants qualified for BSIT  │
                 │                                    │                                     │   │ Tests search by applicant name │
                 │                                    │                                     ◀───┘                                │
                 │                                    │                                     │                                    ├───┐
                 │                                    │                                     │                                    │   │ Scribe marks:
                 │                                    │                                     │                                    │   │ • D2: COMPLETED (01m:20s)
                 │                                    │                                     │                                    │   │ Evaluates LEAD-PU-02!
                 │                                    │                                     │                                    ◀───┘
                 │                                    │                                     │                                    │
 04:00           │                                    │                                     │ ┌──────────────────────────────────┴───────────────────┐
                 │                                    │                                     │ │ CORE TAM TASK D3 & D4: REFERRAL & PAIRED THREAD      │
                 │                                    │                                     │ └──────────────────────────────────┬───────────────────┘
                 │                                    │                                     │                                    │
                 │                                    │                                     ├───┐                                │
                 │                                    │                                     │   │ Clicks [ Follow-ups ] tab (D3) │
                 │                                    │                                     │   │ Sees Carlos Mendoza referral   │
                 │                                    │                                     │   │ Reason: "Wants BSIT slot"      │
                 │                                    │                                     │   │                                │
                 │                                    │                                     │   │ Opens Paired Thread (D4):      │
                 │                                    │                                     │   │ Reads Guidance Counselor note  │
                 │                                    │                                     │   │ Types reply: "Approved BSIT,   │
                 │                                    │                                     │   │               quota reserved." │
                 │                                    │                                     │   │ Clicks [ Send Reply ] (D4)     │
                 │                                    │                                     │   │ Clicks [ Clear Referral ]!     │
                 │                                    │                                     ◀───┘                                │
                 │                                    │                                     │                                    ├───┐
                 │                                    │                                     │                                    │   │ Scribe marks:
                 │                                    │                                     │                                    │   │ • D3, D4: COMPLETED
                 │                                    │                                     │                                    │   │ Total task time: 06m:15s
                 │                                    │                                     │                                    ◀───┘
                 │                                    │                                     │                                    │
 06:45           │ ┌──────────────────────────────────┴─────────────────────────────────────┴────────────────────────────────────┐       │
                 │ │ MANDATORY RESEARCH GATE: PHYSICAL QUESTIONNAIRE COLLECTION (8 TAM STATEMENTS)                               │       │
                 │ └──────────────────────────────────┬─────────────────────────────────────┬────────────────────────────────────┘       │
                 │                                    │                                     │                                    │
                 │ Hands printed Section D survey     │                                     │                                    │
                 │ (8 statements) with black ballpen  │                                     │                                    │
                 │───────────────────────────────────▶│                                     │                                    │
                 │                                    │ Dean completes 8 statements         │                                    │
                 │                                    │ with pen in 90 seconds              │                                    │
                 │                                    │                                     │                                    │
 08:30           │ Receives signed paper survey       │                                     │                                    │
                 │ Stores in physical research folder │                                     │                                    │
                 │◀───────────────────────────────────│                                     │                                    │
                 │                                    │                                     │                                    │
 09:00           │ "Dean, watch our security check:   │                                     ├───┐                                │
                 │  try opening another college's     │                                     │   │ Types /staff/programs/BA-Psych │
                 │  program URL in your browser!"     │                                     │   │ Server returns: HTTP 403       │
                 │───────────────────────────────────▶│                                     │   │ "Access Restricted"            │
                 │                                    │                                     ◀───┘                                │
                 │                                    │                                     │                                    ├───┐
                 │                                    │                                     │                                    │   │ Scribe captures
                 │                                    │                                     │                                    │   │ quote: "Protektado ang
                 │                                    │                                     │                                    │   │  quota ng bawat kolehiyo"
                 │                                    │                                     │                                    ◀───┘
                 │                                    │                                     │                                    │
 10:00           │ "Thank you so much for your time,  │                                     │                                    │
                 │  Dean! We appreciate your support."│                                     │                                    │
                 │───────────────────────────────────▶│                                     │                                    │
```

---

## 5. Golden Facilitator Rules for Campus Office Evaluation

1. **The Survey Must Precede Any Bonus Features:** Never show bonus features (like the Audit Log Explorer, Xiam AI, or reports) until the evaluator has **completed and handed back the signed physical paper questionnaire**. This guarantees that quantitative TAM ratings remain unpolluted by extra features.
2. **Strict Non-Coaching Protocol:** If an evaluator asks, *"Saan ko i-click yung verify?"* or *"Tama ba itong pipiliin ko?"*, Teammate A responds with the standardized ASD-STE100 response:
   > *"Kayo po ang bahala, Ma’am/Sir. Pakitry po kung ano ang pinakanatural sa inyo."*
3. **Capture Verbatim Quotes:** Teammate C records exact spoken words, tone of voice, and body language on the observation clipboard for direct quotation in **Chapter 4 (Qualitative Analysis)**.
4. **Instant Reset Between Participants:** If two staff members evaluate back-to-back in the same office, Teammate B runs the appropriate 1-click stage command to restore the clean Ready-to-Attempt state in 3 seconds.
