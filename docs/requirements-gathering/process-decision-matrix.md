# NEXIAM Process and Decision Matrix

This matrix is the compact working contract for the second requirements session. Confirm or amend it with the Guidance Office; do not treat an unchecked validation question as a final policy decision.

## A. Digitized processes

| # | From | To | Primary owner | System evidence |
|---|---|---|---|---|
| D1 | Paper application | Digital application and applicant portal | Applicant / Registrar | Application record, correction request, resubmission version |
| D2 | Manual identity and intake checking | Registrar Window 1 intake review (Form 138, PSA SECPA, Good Moral, photos, brown/white folders) with unified NOA # issuance | Registrar | Review status, authority reason, audit event, physical envelope label |
| D3 | Stencil scoring | OMR-powered checking with manual fallback | Guidance | Capture batch, sheet status, review issue, manual score |
| D4 | Paper examination schedule | Published session, roster, room (e.g. ITBR 106), and proctor duty; batching by NOA # | Guidance | Session status, assignment, attendance, submission, seating matrix |
| D5 | Verbal consultation notes | Consultation record with mode, remarks, and next action | Guidance | Applicant workspace, thread, follow-up, decision draft |
| D6 | Manual program choice handoff | Recorded program selection, quota, transfer, or decline | Program Head / Guidance | Selection state, quota lock, decline reason |
| D7 | Physical enrollment handoff | Eligibility view with enrolling/enrolled stamps | Registrar | Eligibility evidence, stamp, reversal reason |
| D8 | Manual result preparation | Grading session with versioned scores and completion gate | Guidance | Score version, correction, finalize action |
| D9 | Printed result handoff | Physical requirements completion prerequisite before ICAT score release & enrollment clearance | Registrar / Guidance | Intake requirement status, score release, eligibility checker, audit event |
| D10 | Office-only status updates | Applicant-visible status and notifications where appropriate | Staff / Applicant | Portal state, notification delivery, message thread |

## B. Breaking process changes

| # | Current problem | New decision | Boundary or guardrail |
|---|---|---|---|
| B1 | Consultation ends with an invisible handoff | Every handoff has an owner, remark, state, and next action | A follow-up cannot disappear without a terminal reason |
| B2 | Consultation and release assume one mode | Online and face-to-face modes are both supported | Mode changes are recorded and restricted by policy |
| B3 | School admin controls every booking | Applicant booking may be enabled separately for examination and consultation | Staff can keep activities invitation-only or staff-assigned |
| B4 | A correction overwrites the old value | Corrections create a new version and preserve the old evidence | Sensitive corrections require an authority reason |
| B5 | OMR is treated as the only answer | OMR is the fast path; manual review is the safe fallback | Unreadable, disputed, or low-confidence sheets stop for review |
| B6 | Program choice depends on private communication | Program choice and quota state are visible to authorized staff | Quota checks occur before a selection is accepted |
| B7 | Attendance and submission are separate lists | The session roster is the shared conduct record | Submission is only available after the required attendance state |
| B8 | Results can move forward with missing evidence | Preparation and release have explicit completeness gates | Reopen/reverse actions require authority and audit reason |
| B9 | Roles are broad labels | Capabilities and scope decide allowed actions | Office, cycle, program, and own-record boundaries are enforced |
| B10 | Applicant and staff conversations are disconnected | Official messages and follow-ups attach to the applicant record | Private convenience chat is not treated as official evidence |
| B11 | Physical desks differ from long-term office structure | System adopts functional workflow vocabulary (`Application`, `Testing & Examination`, `Results & Consultation`, `Enrollment Clearance`) and capability-based room segregation | Core logic decoupled from physical room/counter names; supports both dual-office and unified Admission Office |

## C. Decision ownership

| Decision | Guidance Office | Registrar | Program Head | Applicant |
|---|---:|---:|---:|---:|
| Intake review and correction request | Consulted | Owns | — | Supplies correction |
| Examination/consultation mode | Owns within policy | Consulted | — | Follows confirmed mode |
| Applicant booking policy | Recommends/operates | Approves institutional rule | — | Books only when enabled |
| OMR/manual review | Owns | — | — | — |
| Consultation decision draft | Owns | Consulted | Consulted when program-related | Receives outcome |
| Program selection and quota | Consulted | — | Owns | Confirms choice |
| Enrollment eligibility | Consulted | Owns | Consulted | Supplies evidence |
| Score finalization | Owns | — | — | — |
| Result release | Prepares/consulted | Owns release rule | — | Receives result |

## D. Validation status

- **Validated Field Ground Truth (ISPSC Tagudin):** Intake credentials (Form 138, PSA, Good Moral, photos, folders), NOA Number unification, ITBR 106 exam batching, offline envelope labeling standard, physical requirements prerequisite before score release & enrollment clearance, and functional workflow terminology (`institutional-ground-truth-ispsc-tagudin.md`).
- **Explicit Non-Goals & Deferrals:** No Queue Management System (QMS) — staff use direct search/lookup; standalone envelope label template deferred.
- **Remaining open technical/policy validations:** Institutional retake policy parameters and physical scanner hardware acceptance.
