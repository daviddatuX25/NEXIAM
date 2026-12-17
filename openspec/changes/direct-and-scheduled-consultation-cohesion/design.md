# Design: Direct and Scheduled Consultation Cohesion with Academic Department Referral

## Context

Stage 6 of NEXIAM's 7-stage admissions pipeline models the Guidance & Counselling phase. An examinee who has completed examination and received finalized scoring undergoes academic advising, review of score percentiles, and AI benchmark recommendations (TabFM Course Match Index and YuKee cluster profiles).

In institutional reality:
1. **Consultation Modalities:**
   - **Scheduled Consultations:** The applicant was assigned to an official consultation session/room slot during Stage 6a.
   - **Direct Walk-in Consultations:** The applicant presents their Universal QR code or reference slip directly at the counseling desk without a prior session booking.
2. **Advising & Department Referral Split (The 90/10 Rule):**
   - **90% Normal Admissions:** Qualified candidates are advised directly by Guidance Counselors, proceeding immediately to Stage 7 (Registrar Enrollment) without department head bottlenecks.
   - **10% Department Referrals (Edge Cases):** Borderline candidates (e.g. missed Math cutoff by 1–2 points), quota-constrained programs (e.g. Nursing BSN), bridging requirements, or special interview waivers are referred to the Academic Department Head (Program Head) or College Dean.
3. **Dual-Modality Student Handoff:**
   - **Digital Track:** Candidate presents printed physical result sheet featuring the **Universal Applicant QR code**. Dean/Program Head scans this QR code on `/staff/programs/{code}` to instantly open the candidate's protected admission record.
   - **Offline Fallback:** Dean physically countersigns the paper sheet; Registrar/Guidance verifies the signature and records resolution in software.
4. **Post-Resolution Flow:**
   - **Cleared (`cleared_by_ph`):** Atomically confirms program selection (`STATUS_ACTIVE`), allocates quota, marks attempt advised, and unlocks immediate Registrar Enrollment.
   - **Declined (`declined_by_ph`):** Frees quota reservation and routes applicant to Guidance's actionable **Re-advising Queue**.

---

## Goals / Non-Goals

**Goals:**
1. Support both **Scheduled** and **Direct Walk-in** consultations within `RecordConsultationDecision` with attempt-root lock ordering (`AdmissionAttempt` -> `ConsultationAssignment` -> `ProgramFollowUp`).
2. Perform preflight replay check before mutating release or assignment rows.
3. Mode-aware physical gate: F2F consultation requires printed result sheet evidence (`result_printed_at !== null` or ready result document). Online mode requires active portal release.
4. Support first-class `refer` decision in `RecordConsultationDecision`, atomically creating an open `ProgramFollowUp` bound to target program and reason.
5. In `ResolveProgramFollowUp`, handle both clearance (atomic program selection + advice) and decline (release reservation + flag Guidance re-advising).
6. In `ConsultationDashboardQuery`, differentiate `Advised`, `Deferred`, and `Referred to Department` outcomes, and expose actionable `re_advising` queue.
7. Exclude already-advised candidates from all assignment producers (`AssignmentInvariant`, `ConsultationReadyPoolQuery`, `CandidatePoolQuery`).
8. Provide clean, clutterless UI: restored workspace header, decision dialog with `refer` option, and responsive Dean review card with 30s actions (`Clear`, `Decline`, `Request Appearance`).

**Non-Goals:**
- Allowing consultation before scoring finalization or on unaccepted attempts.
- Forcing Program Heads to approve normal non-referred applicants.
