# NEXIAM System Domains & Interactive Tutorial Master Catalog

This document is the canonical system-wide reference for NEXIAM's operational domains, backend module lifecycles, and the code-configured **Xiam NPC Walkthrough & Tutorial System**.

It serves a dual purpose:
1. **Architectural & Code Reference:** Explains the data contracts, lifecycles, capabilities, and controllers governing each operational domain.
2. **Pedagogical & Tutorial Blueprint:** Documents how each domain is explained to end users through persona-tuned, interactive walkthroughs with zero database overhead.

---

## Table of Contents
1. [Core Architectural Philosophy & Triad of Governance](#1-core-architectural-philosophy--triad-of-governance)
2. [Persona Framework & Conversational Tone](#2-persona-framework--conversational-tone)
3. [Domain 1: Applicant & Student Admission Journey](#3-domain-1-applicant--student-admission-journey)
4. [Domain 2: Institutional Setup, Readiness & Governance](#4-domain-2-institutional-setup-readiness--governance)
5. [Domain 3: Examination Operations, Scheduling & Monitoring](#5-domain-3-examination-operations-scheduling--monitoring)
6. [Domain 4: Assessment, Grading & OMR Computer Vision](#6-domain-4-assessment-grading--omr-computer-vision)
7. [Domain 5: Guidance Consultation, Triage & Holistic Advising](#7-domain-5-guidance-consultation-triage--holistic-advising)
8. [Domain 6: Academic Department Quota & Decision Verdicts](#8-domain-6-academic-department-quota--decision-verdicts)
9. [Domain 7: Results Release, Printing & University Enrollment Clearance](#9-domain-7-results-release-printing--university-enrollment-clearance)
10. [Domain 8: Executive Leadership & Cross-Department Operations](#10-domain-8-executive-leadership--cross-department-operations)
11. [Walkthrough Engineering Specifications & Ergonomics](#11-walkthrough-engineering-specifications--ergonomics)

---

## 1. Core Architectural Philosophy & Triad of Governance

NEXIAM powers high-stakes state university admissions, where procedural integrity, transparency, and applicant equity are non-negotiable. To achieve this, the architecture strictly decouples responsibilities:

```
┌────────────────────────────────────────────────────────────────────────┐
│                        THE TRIAD OF GOVERNANCE                         │
│                                                                        │
│   1. Algorithmic Integrity & Provenance                                │
│      • Cryptographic hashes on policies, OMR master keys, and scoring. │
│      • Two-stage authorization gates (Verify -> Release).              │
│                                                                        │
│   2. Operational Ergonomics & Zero-Clutter UX                          │
│      • Impeccable Bento dashboards with instant client-side filtering. │
│      • Jitter-free 440px fixed-height walkthrough modals.              │
│                                                                        │
│   3. Empathetic, Persona-Tuned Guidance                                │
│      • Student pages: warm, older-sibling mentorship.                  │
│      • Staff pages: crisp, reassurance-driven co-pilot telemetry.      │
└────────────────────────────────────────────────────────────────────────┘
```

---

## 2. Persona Framework & Conversational Tone

Interactive tutorials adapt their voice and emotional delivery based on the audience and operational context:

| Persona Key | Target Audience | Voice Characteristics | Bubble Styling | Avatar Ring |
| :--- | :--- | :--- | :--- | :--- |
| `applicant-mentor` | Senior high students, examinees, parents | Warm, empathetic, calming, encouraging; demystifies bureaucratic jargon into everyday analogies | Amber / Gold tones (`border-amber-500/25 bg-white/40`) | Amber glow |
| `staff-copilot` | Admissions staff, program heads, testing officers | Crisp, efficient, professional, reassurance-focused; emphasizes safety gates and audit trails | Emerald / Slate (`border-emerald-500/20 bg-white/45`) | Emerald glow |
| `proctor-guide` | Exam room proctors, building marshals | Alert, protocol-driven, checklist-oriented; emphasizes timing, fairness, and irregularity handling | Blue / Cyan (`border-blue-500/25 bg-white/40`) | Blue glow |

---

## 3. Domain 1: Applicant & Student Admission Journey

### Architectural Overview
The applicant journey covers the entire student lifecycle—from public registration through document review, exam reservation, test day admittance, post-exam guidance advising, major selection, and registrar enrollment clearance.

### Key Backend Modules & Lifecycles
- **`ApplicantPortalController.php`:**
  - Manages passwordless 2FA login using an 8-character `AccessKey` (`ABCD-1234`) and date of birth.
  - Builds the dynamic `ApplicantPortalProjection`, tracking active milestones, action cards, and urgent notices.
  - Controls document resubmissions when evaluators flag correction notices on high school report cards (Form 138).
- **`AuthenticateApplicantWithAccessKey.php` & `ApplicantAccessKey.php`:**
  - Generates secure, high-entropy 8-character access keys with constant-time cryptographic hash verification (`hash('sha256', ...)`).
  - Enforces IP and key rate-limiting (10 attempts/min) to prevent brute-force attacks.
- **`ApplicantScheduleController.php`:**
  - Handles self-booking or automatic slot reservation across campus buildings, rooms, and AM/PM batches.
- **`ApplicantQrController.php`:**
  - Generates the Universal Exam QR Pass token linked to the applicant's verified attempt, with printable SVG/PDF rendering.
- **`ApplicantProgramChoiceController.php`:**
  - Powers candidate review and formal acknowledgment of counselor-recommended majors or alternative open degree slots.

### Frontend Client Pages
- `system/resources/js/Pages/Applicant/Portal.svelte`
- `system/resources/js/Pages/Applicant/MyApplication.svelte`
- `system/resources/js/Pages/Applicant/Schedule.svelte`
- `system/resources/js/Pages/Applicant/Qr.svelte`
- `system/resources/js/Pages/Applicant/ProgramChoice.svelte`
- `system/resources/js/Pages/Applicant/AccessKeySafetyModal.svelte`

### Walkthrough & Tutorial Definitions
1. **`applicant-portal.ts` (`applicant-portal`)**
   - *Persona:* `applicant-mentor`
   - *Steps:*
     1. `welcome` (Emotion: `hi`): Calming welcome; positions the portal as the student's personal admissions compass.
     2. `milestones` (Emotion: `star-eyes`): Explains the 6 progressive milestones and automated unlock triggers.
     3. `action-cards` (Emotion: `thumbs-up`): Explains illuminated action cards and Registrar bell notifications.
     4. `guidance` (Emotion: `celebrating`): Reassures applicant that progress is saved; encourages keeping the Access Key private.
2. **`applicant-my-application.ts` (`applicant-my-application`)**
   - *Persona:* `applicant-mentor`
   - *Steps:*
     1. `welcome` (Emotion: `hi`): Introduces the official application dossier.
     2. `review-concept` (Emotion: `star-eyes`): Explains Form 138 report card verification and correction notice handling.
     3. `preferences-workflow` (Emotion: `thumbs-up`): Reviews 1st, 2nd, and 3rd degree preferences.
     4. `guidance` (Emotion: `celebrating`): Previews the upcoming exam scheduling unlock.
3. **`applicant-exam-schedule.ts` (`applicant-exam-schedule`)**
   - *Persona:* `applicant-mentor`
   - *Steps:*
     1. `welcome` (Emotion: `hi`): Welcomes examinee to test appointment coordination.
     2. `scheduling-concept` (Emotion: `star-eyes`): Demystifies morning vs. afternoon shifts and auto-assignment.
     3. `appointment-workflow` (Emotion: `thumbs-up`): Details room, building, call time, and seat code.
     4. `guidance` (Emotion: `celebrating`): Exam day checklist: Mongol #2 pencils, school ID, and QR Pass.
4. **`applicant-qr.ts` (`applicant-qr`)**
   - *Persona:* `applicant-mentor`
   - *Steps:*
     1. `welcome` (Emotion: `hi`): Introduces the Universal Exam QR Pass as a digital admissions superpower.
     2. `pass-concept` (Emotion: `star-eyes`): Explains how one QR code verifies identity across security, proctors, and counselors.
     3. `print-workflow` (Emotion: `thumbs-up`): Recommends printing a physical paper backup in case phone battery dies.
     4. `guidance` (Emotion: `celebrating`): Privacy advice: treat the pass like an ATM card; avoid posting on social media.
5. **`applicant-program-choice.ts` (`applicant-program-choice`)**
   - *Persona:* `applicant-mentor`
   - *Steps:*
     1. `welcome` (Emotion: `hi`): Celebrates reaching the college major selection stage.
     2. `qualification-concept` (Emotion: `star-eyes`): Explains how entrance scores, strand, and quotas intersect.
     3. `advising-workflow` (Emotion: `thumbs-up`): Explains counselor recommendations and exploring alternative open slots.
     4. `guidance` (Emotion: `celebrating`): Encourages consulting with family before confirming for enrollment clearance.
6. **`applicant-access-key-safety.ts` (`applicant-access-key-safety`)**
   - *Persona:* `applicant-mentor`
   - *Steps:*
     1. `welcome` (Emotion: `celebrating`): Congratulates applicant on submitting their application.
     2. `key-concept` (Emotion: `star-eyes`): Explains the 8-character passwordless digital keycard.
     3. `safety-workflow` (Emotion: `thumbs-up`): Contrasts personal phones vs. shared internet cafe PCs.
     4. `guidance` (Emotion: `hi`): Directs applicant to jump into their main portal.

---

## 4. Domain 2: Institutional Setup, Readiness & Governance

### Architectural Overview
Guarantees institutional integrity before admission gates open. An admission cycle cannot activate without passing the four foundational readiness pillars. Additionally, all institutional knowledge (policies, FAQs, testing guidelines) passes through an immutable 4-stage governance pipeline.

### Key Backend Modules & Lifecycles
- **`SetupDashboardController.php` & `ComputeSetupReadinessQuery.php`:**
  - Evaluates the Four Foundational Pillars:
    1. *Academic Cycle:* Year, intake terms, active dates.
    2. *Degree Programs:* Senior high strand compatibility, capacity quotas.
    3. *Examination Architecture:* Room capacities, OMR master template calibration.
    4. *Scoring Rules:* Aptitude area weights, percentile cutoffs.
  - Projects readiness percentages (`0%` to `100%`) with actionable missing-item alerts.
- **`KnowledgeSourceController.php`, `KnowledgeCatalogQuery.php`, & `KnowledgeSourceVersion.php`:**
  - Enforces the 4-Stage Governance Pipeline:
    `Draft` ➔ `Text Extraction` ➔ `Supervisor Review` ➔ `Final Publication`.
  - Only active, published policies are vectorized and injected into Xiam AI's Retrieval-Augmented Generation (RAG) context.
  - Maintains cryptographic SHA-256 source hash provenance to prevent hallucination or policy tampering.
- **`AdmissionSupportSetupController.php` & `AdmissionSupportQuery.php`:**
  - Manages neural compatibility models (TabFM & YuKee), benchmark cohorts, and strand synergy weights.
  - Provides mathematical explainability metrics for post-exam applicant triage.
- **`ExamMaterialsController.php` & `OmrConfigurationController.php`:**
  - Governs calibrated master answer keys, bubble geometry grids, and test booklet print bundles.

### Frontend Client Pages
- `system/resources/js/Pages/Setup/Dashboard.svelte`
- `system/resources/js/Pages/Knowledge/Index.svelte`
- `system/resources/js/Pages/Knowledge/Show.svelte`
- `system/resources/js/Pages/Knowledge/Create.svelte`
- `system/resources/js/Pages/Setup/AdmissionSupport/Index.svelte`
- `system/resources/js/Pages/Setup/ExamMaterials/Index.svelte`

### Walkthrough & Tutorial Definitions
1. **`setup-readiness-hub.ts` (`setup-readiness-hub`)**
   - *Persona:* `staff-copilot`
   - *Steps:* Overview, The Four Readiness Pillars, Live Readiness Audit, Launch Authorization.
2. **`xiam-knowledge.ts` (`xiam-knowledge`)**
   - *Persona:* `staff-copilot`
   - *Steps:* Governed Knowledge Hub, 4-Stage Governance Pipeline, Active Memory & Branching choices, Supervisor Approval.
3. **`admission-support.ts` (`admission-support`)**
   - *Persona:* `staff-copilot`
   - *Steps:* Neural Compatibility Hub, TabFM & YuKee Synergy, Benchmark Cohort Calibration, Counselor Transparency.
4. **`exam-materials.ts` (`exam-materials`)**
   - *Persona:* `staff-copilot`
   - *Steps:* Physical & Digital Test Assets, Master Sheet Calibration, Booklet Cryptographic Anchors, Printing Audit.

---

## 5. Domain 3: Examination Operations, Scheduling & Monitoring

### Architectural Overview
Coordinates testing logistics across hundreds or thousands of examinees while maintaining strict session capacities, proctor accountability, and real-time exam-day telemetry.

### Key Backend Modules & Lifecycles
- **`ExamSessionController.php`:**
  - Manages test date shifts (Morning AM / Afternoon PM).
  - Enforces room capacity caps and prevents proctor double-booking.
  - Auto-distributes examinee cohorts based on testing track.
- **`ExamMonitoringController.php` & `ExamMonitoringProjection.php`:**
  - Provides a live server-sent/polling stream of entrance door check-ins.
  - Flags room anomalies: examinees reporting to the wrong room, late arrivals, or capacity overflows.
- **`ImportController.php` & `ImportAnalyzeController.php`:**
  - Ingestion sandbox for high-volume CSV/Excel examinee master lists.
  - Enforces two-phase staging: schema validation & deduplication in an isolated staging table before committing to active records.

### Frontend Client Pages
- `system/resources/js/Pages/Examination/Sessions/Index.svelte`
- `system/resources/js/Pages/Examination/Monitoring/Index.svelte`
- `system/resources/js/Pages/Ingestion/Index.svelte`

### Walkthrough & Tutorial Definitions
1. **`exam-sessions.ts` (`exam-sessions`)**
   - *Persona:* `staff-copilot`
   - *Steps:* Scheduling Overview, Rooms & Shifts Capacity, Publication & Cohort Distribution, Proctor Duty Assignment.
2. **`exam-monitoring.ts` (`exam-monitoring`)**
   - *Persona:* `proctor-guide`
   - *Steps:* Mission Control Overview, Live QR Check-in Stream, Room Irregularity & Roster Matching, Incident Reporting.
3. **`data-ingestion.ts` (`data-ingestion`)**
   - *Persona:* `staff-copilot`
   - *Steps:* Ingestion Hub, Staged Ingestion Sandbox, Schema Validation & Deduplication, Final Commit Pipeline.

---

## 6. Domain 4: Assessment, Grading & OMR Computer Vision

### Architectural Overview
Enables instant, accurate grading using either standard document scanners or browser-native camera feeds. Eliminates manual bubble counting while providing transparent psychometric scoring.

### Key Backend Modules & Lifecycles
- **`OmrProductionWorkbenchController.php` & `OmrDiagnosticWorkbenchController.php`:**
  - Coordinates sheet scanning workflows, fiducial alignment checks, and item-by-item verification reviews.
- **`GradingController.php` & `GradingScoreController.php`:**
  - Aggregates raw item answers across defined aptitude areas (e.g. Abstract Reasoning, Verbal, Quantitative).
  - Converts raw points into normalized standard scores, percentiles, and composite university ranking metrics.

### Frontend Client Pages
- `system/resources/js/Pages/Assessment/Grading/Index.svelte`
- `system/resources/js/Pages/Assessment/Omr/CameraScanner.svelte`
- `system/resources/js/Pages/Assessment/Omr/ProductionWorkbench.svelte`

### Walkthrough & Tutorial Definitions
1. **`assessment-grading-dashboard.ts` (`assessment-grading-dashboard`)**
   - *Persona:* `staff-copilot`
   - *Steps:* Operations Hub, Aptitude Areas & Composite Weights, Item Calibration & Anomaly Flags, Batch Grade Computation.
2. **`assessment-omr-camera-scanner.ts` (`assessment-omr-camera-scanner`)**
   - *Persona:* `staff-copilot`
   - *Steps:* High-Speed Camera Station, Browser Computer Vision, Real-Time Bubble Density Thresholding, Instant Grade Output.

---

## 7. Domain 5: Guidance Consultation, Triage & Holistic Advising

### Architectural Overview
Ensures that test scores are never the sole determinant of an applicant's future. Guidance counselors review holistic interview ratings, career interests, and academic track synergy to guide applicants toward optimal degree programs.

### Key Backend Modules & Lifecycles
- **`ConsultationDashboardController.php`:**
  - Triages post-exam examinees into advising queues: Top Qualifiers, Borderline Candidates, and Career Re-alignment cases.
- **`ConsultationSessionController.php`:**
  - Manages counselor appointments, morning/afternoon shifts, and room capacity limits.
- **`ConsultationDecisionController.php`:**
  - Records counselor recommendations, holistic interview ratings, and alternative program endorsements.

### Frontend Client Pages
- `system/resources/js/Pages/Consultation/Dashboard.svelte`
- `system/resources/js/Pages/Consultation/Shifts/Index.svelte`
- `system/resources/js/Pages/Consultation/Index.svelte`

### Walkthrough & Tutorial Definitions
1. **`consultation-hub.ts` (`consultation-hub`)**
   - *Persona:* `staff-copilot`
   - *Steps:* Guidance & Triage Hub, Student Triage & Holistic Assessment, Advising Interview & Degree Recommendation, Endorsement Handoff.
2. **`consultation-scheduling.ts` (`consultation-scheduling`)**
   - *Persona:* `staff-copilot`
   - *Steps:* Rostering Hub, Dedicated Counseling Windows, Counselor Caseload Balance, Appointment Verification.

---

## 8. Domain 6: Academic Department Quota & Decision Verdicts

### Architectural Overview
Empowers academic deans and program department heads to monitor applicant pools, manage authorized intake quotas, conduct specialized departmental interviews, and record formal acceptance verdicts.

### Key Backend Modules & Lifecycles
- **`ProgramHeadController.php` & `ProgramHeadActionController.php`:**
  - Provides department-scoped visibility into qualified candidates.
  - Enforces program quota ceilings set by the university academic senate.
  - Records official verdicts: *Accepted*, *Waitlisted*, or *Referred to Alternative Major*.

### Frontend Client Pages
- `system/resources/js/Pages/ProgramHead/Overview.svelte`
- `system/resources/js/Pages/ProgramHead/CandidatePool.svelte`

### Walkthrough & Tutorial Definitions
1. **`program-head-overview.ts` (`program-head-overview`)**
   - *Persona:* `staff-copilot`
   - *Steps:* Departmental Quota Hub, Program Quotas & Governance, Candidate Pool & Evaluation Verdicts, Registrar Clearance Handoff.

---

## 9. Domain 7: Results Release, Printing & University Enrollment Clearance

### Architectural Overview
Governs the final legal clearance of students into the university. Prevents unverified score releases and ensures every enrolled student has satisfied all statutory milestones.

### Key Backend Modules & Lifecycles
- **`ReleaseController.php` & `ReleasePrintController.php`:**
  - Enforces the Two-Stage Release Protocol:
    1. *Stage 1:* Internal Grade Verification by Testing Officers.
    2. *Stage 2:* Executive Approval by the University Registrar / President.
  - Manages batch PDF printing of tamper-evident student result slips.
- **`EnrollmentEligibilityController.php` & `EnrollmentStampController.php`:**
  - Enforces the Four Clearance Milestones:
    1. *Application Verified* (valid documents on file).
    2. *Exam Attended* (verified score record).
    3. *Guidance Consulted* (counselor advising completed).
    4. *Program Endorsed* (department quota slot confirmed).
  - Applies the official cryptographic Registrar Enrollment Stamp.

### Frontend Client Pages
- `system/resources/js/Pages/Release/BatchReleasing.svelte`
- `system/resources/js/Pages/Registrar/EnrollmentEligibility.svelte`

### Walkthrough & Tutorial Definitions
1. **`release-batch-releasing.ts` (`release-batch-releasing`)**
   - *Persona:* `staff-copilot`
   - *Steps:* Results Release Hub, Two-Stage Release Authorization, Multi-Channel Candidate Delivery, Official Result Slip Batch Printing.
2. **`enrollment-eligibility.ts` (`enrollment-eligibility`)**
   - *Persona:* `staff-copilot`
   - *Steps:* Enrollment Clearance Hub, The Four Clearance Milestones, Candidate Triage & Blocked Resolution, Official Registrar Stamping.

---

## 10. Domain 8: Executive Leadership & Cross-Department Operations

### Architectural Overview
Provides executive university leadership with high-level operational visibility, bottleneck detection across admissions stages, personnel access governance, and immutable audit tracking.

### Key Backend Modules & Lifecycles
- **`HomeController.php`:**
  - Consolidates institutional funnel metrics: Total Applicants ➔ Examined ➔ Advised ➔ Endorsed ➔ Cleared.
- **`PersonnelController.php` & `AuditLogController.php`:**
  - Manages staff capability delegation and logs every sensitive action with IP, timestamp, and cryptographic user signature.

### Frontend Client Pages
- `system/resources/js/Pages/Staff/Home.svelte`
- `system/resources/js/Pages/Staff/Personnel/Index.svelte`
- `system/resources/js/Pages/Staff/AuditLog/Index.svelte`

### Walkthrough & Tutorial Definitions
1. **`staff-operations-dashboard.ts` (`staff-operations-dashboard`)**
   - *Persona:* `staff-copilot`
   - *Steps:* Institutional Operations Dashboard, The Operational Intake Funnel, Cross-Departmental Bottleneck Detection, Audit Logs & System Integrity.

---

## 11. Walkthrough Engineering Specifications & Ergonomics

The walkthrough system was architected from first principles to ensure zero operational risk and an impeccable user experience:

### A. Zero-Database System-Twinned Catalog
- All tour definitions are pure TypeScript modules located under `system/resources/js/lib/walkthrough/tours/`.
- No database tables, no migration dependencies, no API latency, and zero AI quota consumption.

### B. Two-Layer Height Stabilization Architecture
To prevent vertical jitter and layout reflow during typewriter text streaming:
- **Outer Modal:** Pinned to `min-h-[440px] flex flex-col justify-between`.
- **Reading Canvas / Speech Bubble:** Pinned to `h-[168px] sm:h-[184px] overflow-y-auto`.
- **Invisible Ghost Pre-Sizer:** Pre-renders the full step text in an invisible grid layer (`col-start-1 row-start-1 select-none pointer-events-none`) to establish final layout dimensions from Frame 0. The visible typewriter characters are streamed into the exact same grid cell without causing reflows.

### C. Ambient Non-Polluting Trigger (`TourTriggerGlyph.svelte`)
- Embedded directly beside the page title `<h1>` in `PageHeaderBar.svelte`.
- **Unexplored:** Subtle 12-second CSS micro-wiggle; one-shot focus shake on first visit.
- **Explored:** Automatically recedes into translucent quiet mode (`opacity-35 hover:opacity-100 transition-opacity`).
- Persisted securely in `localStorage` under `nexiam:walkthrough:v1:<tourId>:r<revision>` with an in-memory fallback for private browsing.

### D. No-Cutout Glass Aesthetic
- Avoids clumsy hole-punch overlays and viewport clipping.
- Uses an Apple-like translucent frosted glass dialog (`bg-white/45 dark:bg-zinc-950/45 backdrop-blur-2xl border border-white/50 shadow-2xl`) over a softly dimmed backdrop (`bg-black/35 backdrop-blur-md`).
