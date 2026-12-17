# Proposal: Direct and Scheduled Consultation Cohesion

## Why

Stage 6 (Counselling & Consultation) currently enforces a rigid database invariant in `RecordConsultationDecision` requiring an active `ConsultationAssignment`. If an examinee walks into the Guidance Office without a prior scheduled session slot, attempting to record their consultation outcome throws a fatal 500 error (`RuntimeException: Admission attempt does not have an active consultation assignment`). 

In real-world institutional operations, Guidance Offices operate in two valid modalities:
1. **Scheduled Consultation:** Examinees are booked into designated time slots, rooms, and counselor rosters.
2. **Direct Consultation (Walk-ins):** Examinees present their QR code or reference slip directly at the counseling desk.

Furthermore, while the consultation hub (`/consultation`) supports ambient QR scanning and search, staff lack an explicit "+ Direct Consultation" action dialog for quick examinee lookup with keyboard autofocus. Finally, once Guidance finalizes a program recommendation or pool, academic departments (Program Heads and Deans) require real-time visibility into these consulted candidates to track departmental quotas and capacity without waiting for Stage 7 enrollment.

## What Changes

- **Relax Assignment Requirement in `RecordConsultationDecision`:** If an active `ConsultationAssignment` exists, update its status to `consulted` with `consulted_at = now()`. If no active assignment exists, permit the decision to be recorded with an audit event tagged `origin: 'direct_walk_in'`.
- **Enforce Stage 5 Prerequisite Gate:** Verify that `GradingSession` is finalized and `ResultDocument` is in `STATUS_READY` prior to saving an authoritative consultation decision. Keep `ResultRelease` flexible so both "Release-First" (online portal release precedes advising) and "Consult-First" (advising notes embed into official result print) remain supported.
- **Header Action Dialog for Direct Consultation (`Consultation/Dashboard.svelte`):** Add a "+ Direct Consultation" button in the header bar that opens an auto-focused search dialog with live applicant preview chips and one-click navigation to `/consultation/applicants/{attempt}`.
- **Ambient Search & Scanner Polish:** Maintain zero-friction scanner gun support: exact matches on reference code or QR scanner immediately route straight to `/consultation/applicants/{attempt}` without opening a dialog.
- **Program Head Real-Time Handoff:** Ensure the applicant's primary selection from the consultation decision/pool immediately reflects on the Program Head dashboard (`/my-programs/{program}`) with `status = 'consulted'`.

## Capabilities

### New Capabilities

- `direct-consultation`: Ability to conduct and record an authoritative consultation decision for walk-in examinees without requiring a prior scheduled session slot.

### Modified Capabilities

- `consultation-lifecycle-navigation`: Updated to support dual-modality execution (Scheduled vs. Direct) with unified audit tagging and direct dialog lookup.
