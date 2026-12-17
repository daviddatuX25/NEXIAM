# 3.2 Alternative 1: System Requirements and the Rapid Application Development Process

This section presents the functional requirements and Rapid Application Development (RAD) account for Specific Objective 2 (Martin, 1991; Pressman & Maxim, 2020). It covers the shared admission-testing workflow across the Registrar Office, Guidance Office, academic departments, and applicant portal, while the technical evaluations for Optical Mark Recognition (OMR) scoring, advisory program matching, and Xiam inquiry replies appear in Sections 3.3A to 3.3C.

Table 3.3 lists the thirteen functional requirements derived from the process bottlenecks in Specific Objective 1. The full system use-case, data-flow, and entity-relationship diagrams appear in Appendices C to F.

**Table 3.3**  
*Proposed Functional Requirements of NEXIAM: Mapping and Verification Pending*

| ID | Proposed functional requirement for review | Proposed trace | Status |
|---|---|---|---|
| FR-01 | Support online and counter application submission with validated demographic and academic fields, privacy notice and consent handling, and issuance of a Notice of Admission (NOA) number. | FM5; decision mapping to confirm | Proposed; use-case and evidence review pending |
| FR-02 | Support attributable Registrar review of submitted application credentials and verification actions. | FM5; decision mapping to confirm | Proposed; state and action mapping pending |
| FR-03 | Support staff-managed examination session setup with room-capacity limits, proctor assignments, and examinee roster allocations. | FM3; decision mapping to confirm | Proposed; actor and capacity rules pending |
| FR-04 | Support applicant self-booking only where enabled by policy; staff-managed assignment remains the evaluated default. | FM3; decision mapping to confirm | Optional/policy-gated capability; not an evaluated task |
| FR-05 | Support answer-sheet scoring through Optical Mark Recognition (OMR) and staff review screens established by the approved design. | FM1; evaluated in SO3 | Proposed; technical check sheet in Section 3.3A |
| FR-06 | Support recording and review of examination scores and batch state under approved conversion and correction rules. | FM1; evaluated in SO3 | Proposed; gate and audit evidence pending |
| FR-07 | Support recording of post-examination Release of Results with academic advising and course endorsement outcomes. | FM4; evaluated in SO2 and SO4 | Proposed; role and state mapping pending |
| FR-08 | Support recording program preferences and advisory departmental capacity baselines for resource planning. | FM4; evaluated in SO2 and SO4 | Proposed; data and decision boundary pending |
| FR-09 | Support result preparation and batch-printed physical rating sheets with attributable state changes. | FM2; decision mapping to confirm | Proposed; physical delivery is the evaluated scenario |
| FR-10 | Support Registrar review of admission clearance and issuance of the official enrollment slip using approved criteria. | FM2; decision mapping to confirm | Proposed; criteria and authority pending |
| FR-11 | Support an applicant-facing view of authorized admission milestones, schedule, rating sheet status, and clearance status. | FM2; decision mapping to confirm | Proposed; visibility and delivery states pending |
| FR-12 | Apply capability- and resource-scoped access rules and record state-changing actions in an append-only audit trail. | FM3, FM5; decision mapping to confirm | Proposed; security and audit verification pending |
| FR-13 | Support applicant admission inquiries and cross-office thread replies within approved scope and privacy boundaries. | FM2, FM3; evaluated in SO2 and SO5 | Proposed; inquiry check sheet in Section 3.3C |

Table 3.4 groups the system features across the seven operational stages and identifies which functions are covered by the general workflow build in SO2 versus the component checks in SO3 to SO5.

**Table 3.4**  
*System Feature Areas and Evaluation Mapping Across Specific Objectives*

| Lifecycle stage | Feature area | Related FR IDs | Evaluation location and scope |
|---|---|---|---|
| 1. Configuration and setup | Academic cycle, rooms, programs, and requirement catalog setup | FR-05, FR-06, FR-08, FR-09, FR-12 | Researcher setup before sessions; not a TAM participant task |
| 2. Admission and application | Online application form, Registrar review, and applicant milestone view | FR-01, FR-02, FR-11 | Documented in SO2 Plates 1–3; evaluated in Registrar and Student TAM tasks (SO6) |
| 3. Exam scheduling | Staff-managed session creation and room-capacity allocation | FR-03, FR-04 | Documented in SO2 Plate 4; applicant self-booking is optional and not evaluated |
| 4. Examination day | Session roster and proctor attendance recording | FR-03 | Documented in SO2 Plate 5; evaluated in Guidance TAM tasks (SO6) |
| 5. Result preparation | OMR answer-sheet scoring and score finalization | FR-05, FR-06 | Evaluated in SO3 (Section 3.3A, Plates 6–8) and Guidance TAM tasks (SO6) |
| 6. Consultation and counselling | Advisory program matching, face-to-face advising, physical result sheet, and department thread | FR-07, FR-08, FR-09, FR-13 | Program matching evaluated in SO4 (Section 3.3B, Plate 9); workflow in SO2 Plates 10–12, 15 |
| 7. Post-admission handoff | Registrar admission clearance, audit log, and applicant inquiry replies | FR-10, FR-11, FR-12, FR-13 | Clearance and audit in SO2 Plates 13–14; Xiam inquiry evaluated in SO5 (Section 3.3C, Plate 16) |

In Requirements Planning, the staff questionnaires, interviews, and applicant survey batches in Appendices G to I provided the baseline concerns mapped in Table 3.2. In User Design, those concerns were translated into role boundaries, database tables, and screen designs (Appendices C to F). During Rapid Construction, the researchers implemented the application in Laravel 13, Inertia and Svelte, PostgreSQL 16, and Python worker containers, using oh-my-pi for coding assistance under researcher review. In Cutover, the researchers prepared the synthetic evaluation records for the component check sheets (Sections 3.3A to 3.3C) and the role-based simulation sessions (Section 3.3D).

Plates 1 to 5 and Plates 10 to 15 show the workflow interfaces for application intake, exam scheduling, attendance, consultation, departmental coordination, admission clearance, and audit logging. Plates 6 to 8 appear in Section 3.3A for OMR scoring, Plate 9 appears in Section 3.3B for advisory program matching, and Plate 16 appears in Section 3.3C for Xiam inquiry handling.

### Plate 1: Public Application Portal

[PLATE 1: Public application portal. Insert a verified screenshot; show only relevant visible fields and use synthetic/redacted data.]
> **Slot metadata (working note):**
> - **Brief:** Capture the public application portal screen with synthetic/redacted data.
> - **Source:** This section, Table 3.4 and Plate 1.
> - **Confirm:** Verify each described field and control against the captured image.

**Plate 1.** Public Application Portal.

Plate 1 shows the online application form used by an incoming applicant. It includes demographic and Senior High School academic fields, the institutional privacy notice and consent checkbox, and the submission button that records the application for Registrar review.

### Plate 2: Applicant Milestone and Schedule View

[PLATE 2: Applicant milestone view. Insert a verified screenshot with synthetic/redacted data.]
> **Slot metadata (working note):**
> - **Brief:** Capture the applicant milestone and assigned-schedule view with synthetic/redacted data.
> - **Source:** This section, Plate 2; student tasks A1, A2, A4, and A5 in Appendix N.
> - **Confirm:** Verify the displayed status and schedule details against the image.

**Plate 2.** Applicant Milestone and Schedule View.

Plate 2 shows the signed-in applicant portal. It displays the applicant's current admission stage, document verification status, assigned examination date and room, and portal notices.

### Plate 3: Registrar Application Review and Verification

[PLATE 3: Registrar application review. Insert a verified screenshot with synthetic/redacted data.]
> **Slot metadata (working note):**
> - **Brief:** Capture the Registrar application-review screen with synthetic/redacted data.
> - **Source:** This section, Plate 3; Registrar tasks in Appendix N.
> - **Confirm:** Verify the reviewer role, displayed fields, and action buttons against the capture.

**Plate 3.** Registrar Application Review and Verification.

Plate 3 shows the Registrar intake workspace. Staff inspect submitted Senior High School credentials, request document corrections when needed, or approve the application to issue the Notice of Admission (NOA) number.

### Plate 4: Examination Session Management

[PLATE 4: Examination session management. Insert a verified screenshot with synthetic/redacted data.]
> **Slot metadata (working note):**
> - **Brief:** Capture the staff-managed exam session screen with synthetic/redacted data.
> - **Source:** This section, Plate 4; Guidance task C1 in Appendix N.
> - **Confirm:** Verify visible session dates, room capacities, and proctor assignments.

**Plate 4.** Examination Session Management.

Plate 4 shows the examination scheduling workspace used by Guidance personnel. Staff set the testing date, time block, room capacity, and assigned proctor for each batch of qualified applicants.

### Plate 5: Examination Roster and Attendance

[PLATE 5: Examination roster and attendance. Insert a verified screenshot with synthetic/redacted data.]
> **Slot metadata (working note):**
> - **Brief:** Capture the examination roster and attendance controls with synthetic/redacted data.
> - **Source:** This section, Plate 5; Guidance task C8 in Appendix N.
> - **Confirm:** Distinguish examination attendance from consultation records.

**Plate 5.** Examination Roster and Attendance.

Plate 5 shows the room roster used on examination day. Assigned proctors check examinee identities and mark each scheduled applicant as Present or Absent before closing the session for scoring.

### Plate 10: Release of Results and Academic Advising Encounter

[PLATE 10: Release of results and advising. Insert a verified screenshot with synthetic/redacted data.]
> **Slot metadata (working note):**
> - **Brief:** Capture the face-to-face release and advising workspace with synthetic/redacted data.
> - **Source:** This section, Plate 10; Guidance task C6 in Appendix N.
> - **Confirm:** Verify the visible applicant scores, advising notes, and endorsement controls.

**Plate 10.** Release of Results and Academic Advising Encounter.

Plate 10 shows the Guidance consultation workspace used during face-to-face result release. Counselors review the applicant's subtest scores and program choices, record advising notes, and log the consultation decision.

### Plate 11: Official Certificate of Rating (Physical Result Sheet Delivery)

[PLATE 11: Result preparation/delivery. Insert a verified screenshot or physical result-sheet image using synthetic/redacted data.]
> **Slot metadata (working note):**
> - **Brief:** Capture the generated physical result sheet with synthetic/redacted data.
> - **Source:** This section, Plate 11; tasks A6 and C7 in Appendix N.
> - **Confirm:** Verify the score scale and fields shown on the actual printed sheet.

**Plate 11.** Official Certificate of Rating (Physical Result Sheet Delivery).

Plate 11 shows the printed Certificate of Rating issued during face-to-face consultation. It lists the applicant's NOA number, Senior High School GWA, final subtest scores on the active instrument scale, and counselor signature block.

### Plate 12: Academic Leader Quota and Referral View

[PLATE 12: Academic leader view. Insert a verified screenshot with synthetic/redacted data.]
> **Slot metadata (working note):**
> - **Brief:** Capture the Program Head or Dean workspace with synthetic/redacted data.
> - **Source:** This section, Plate 12; academic-leader tasks in Appendix N.
> - **Confirm:** Verify that only the assigned department's programs and referrals appear.

**Plate 12.** Academic Leader Quota and Referral View.

Plate 12 shows the departmental workspace for Academic Program Heads and Deans. It displays program capacity bars, cleared applicant counts, and referred applicant cases for that department.

### Plate 13: Registrar Admission Clearance and Enrollment Handoff

[PLATE 13: Registrar admission clearance view. Insert a verified screenshot with synthetic/redacted data.]
> **Slot metadata (working note):**
> - **Brief:** Capture the Registrar admission-clearance screen with synthetic/redacted data.
> - **Source:** This section, Plate 13; Registrar eligibility tasks in Appendix N.
> - **Confirm:** Verify the visible clearance checklist and enrollment-slip action.

**Plate 13.** Registrar Admission Clearance and Enrollment Handoff.

Plate 13 shows the final pre-enrollment screen in the Registrar Office. Staff check that application verification, testing, consultation, and document requirements are complete before issuing the enrollment clearance slip.

### Plate 14: Tamper-Evident Audit and Event Record View

[PLATE 14: Audit/event record view. Insert a verified screenshot with synthetic/redacted data.]
> **Slot metadata (working note):**
> - **Brief:** Capture the audit log explorer with synthetic/redacted event rows.
> - **Source:** This section, Plate 14; FR-12 in Table 3.3.
> - **Confirm:** Verify visible actor names, event domains, and before/after diffs.

**Plate 14.** Tamper-Evident Audit and Event Record View.

Plate 14 shows the audit log view for authorized administrators. It lists state-changing actions across admissions, assessment, consultation, and setup with the actor identity, timestamp, and recorded field changes.

### Plate 15: Department Referral and Coordination Thread

[PLATE 15: Office Coordination. Insert a verified screenshot showing the Guidance and academic department thread with synthetic/redacted data.]
> **Slot metadata (working note):**
> - **Brief:** Capture the paired Guidance-to-academic-leader case thread with synthetic/redacted data.
> - **Source:** This section, Plate 15; paired tasks C5 and D3 in Appendix N.
> - **Confirm:** Verify both messages and role labels in the captured thread.

**Plate 15.** Department Referral and Coordination Thread.

Plate 15 shows the internal case thread shared between a Guidance counselor and an Academic Program Head or Dean. Staff use this thread to discuss referred applicants and record departmental replies on the applicant's case record.
