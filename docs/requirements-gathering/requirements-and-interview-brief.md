# NEXIAM Requirements Gathering — Office Read-through Brief

**Working status:** Requirements preparation is complete for the current capstone draft. Chapter 3 (Results and Discussion) is treated as complete for this working version from the existing process matrix and implemented system evidence. The next client interview remains an open task in the project status route.

## 1. What we are aligning

NEXIAM is an institutional admissions-to-results system. It connects applicant intake, staff review, consultation, examination scheduling, attendance, grading, result preparation, and controlled release. The system keeps the existing office responsibilities but replaces hidden or paper-only handoffs with traceable digital records.

**Primary conversation:** Guidance Office.  
**Supporting conversations:** Registrar and Program Head.  
**Working form factor:** Web application used on office desktops and applicant devices.

## 2. First session — compact recap

The first session established the current office flow and the need for one shared record:

1. An applicant submits information and supporting details.
2. Staff review the application and request corrections when information is incomplete.
3. Guidance staff conduct assessment, consultation, examination, and grading work.
4. Program and registrar decisions depend on the latest verified record.
5. Results must be prepared, released, and explainable without searching through separate paper handoffs.

The key observation is not that staff lack a process. The issue is that important transitions are difficult to see, prove, and follow up. The proposed system therefore focuses on status, ownership, evidence, and the next action.

## 3. Second session — requirements and decision matrix

The second-session material below is a working baseline for discussion. It is written in plain language so the Guidance Office can validate it quickly.

| Current process | NEXIAM direction | Why it matters to the office | Validation question |
|---|---|---|---|
| Paper application | Digital application with an applicant portal | Less re-encoding; the applicant can see what is missing | Which fields and attachments are mandatory before review? |
| Stencil or manual scoring | OMR-powered checking with manual fallback | Faster checking without removing human judgment | Which answer-sheet errors must always go to manual review? |
| Consultation handoff is invisible | Trackable handoff with remarks, follow-ups, and quota status | Guidance can see who owns the next action and why | Which follow-up statuses and due dates are required? |
| One release or consultation mode | Support online and face-to-face modes | The office can use the appropriate mode per applicant or session | Who may choose or change the mode? |
| School admin controls all scheduling | Allow policy-controlled applicant booking for examination and consultation | Reduces back-and-forth while preserving office control | Should booking be open, invitation-only, or staff-assigned per activity? |
| Review corrections are informal | Versioned correction request and resubmission flow | The office can see what changed and who authorized it | Which changes require an authority reason? |
| Program choice is a verbal handoff | Program choice, quota, transfer, and decline are recorded | Program Head and Registrar see the same decision state | Which quota rules and tie-breakers apply? |
| Attendance is recorded separately | Session roster with attendance and submission status | Guidance and proctors have one live conduct record | What is the correction process for a late or wrong attendance mark? |
| Results are distributed manually | Controlled preparation, approval, print, and release flow | Results have a clear owner and audit trail | Which staff roles may prepare, approve, release, or reverse results? |
| Role boundaries depend on habit | Capability-aware access with scope and audit | Staff see only the actions their office duty allows | Which office, cycle, or program limits must be enforced? |
| Applicant questions are handled outside the record | Applicant/staff messages and notifications tied to the case | Follow-up does not disappear into personal chat | Which messages are official record and which are convenience only? |

## 4. Plain-language requirements to confirm

### Guidance Office

- See every applicant's current stage, missing requirement, owner, and next action.
- Review and correct application information without losing the previous version.
- Manage consultation, examination, attendance, grading, and follow-up in one traceable flow.
- Use online or face-to-face mode per the approved office rule.
- Let applicants book only when the office policy allows it.
- Run OMR checking when appropriate and send exceptions to manual review.
- Prevent incomplete or unauthorized records from moving to release.

### Registrar

- See accepted, dismissed, correction-requested, enrolled, and releasable records.
- Maintain shared institutional setup data and enrollment eligibility decisions.
- See the authority reason, version, and audit evidence for sensitive changes.

### Program Head

- See applicants assigned to the program and the current quota position.
- Record selection, decline, transfer, follow-up, and internal messages.
- Avoid accepting more applicants than the approved quota rule permits.

### Applicant

- Submit and correct an application through a clear portal.
- See status, required corrections, consultation/examination instructions, and confirmed schedule.
- Receive a stable reference/QR entry point without exposing another applicant's data.

## 5. Chapter 3 working completion

**Status for the current capstone draft: COMPLETE.** The results and discussion can now explain:

- the paper-to-digital process change;
- the decision and authority boundaries;
- the OMR/manual fallback decision;
- consultation and quota traceability;
- online/face-to-face scheduling flexibility;
- the role-specific workflow and audit model; and
- the evidence shown by the implemented system surfaces.

This is a working completion for the draft. It does not close validation: the next client interview remains open so the office can confirm wording, priorities, and exceptions.

## 6. Questions to take to the office

1. Which three handoffs cause the most follow-up today?
2. What information must Guidance see immediately when an applicant is opened?
3. Which changes require Registrar, Guidance, or Program Head approval?
4. What should happen when an OMR sheet is unreadable or disputed?
5. Which activities may an applicant book, and which must remain staff-assigned?
6. What is the minimum information a follow-up remark must contain?
7. Which result states are allowed before release, and who can reverse a release?
8. Which terms in this brief do staff use differently in daily work?

## 7. Evidence and follow-up

- Process and authority detail: `docs/requirements-gathering/process-decision-matrix.md`
- User design packet: `docs/user-design/session-1-wireframe-packet.md`
- Standalone browser packet: `/capstone-wireframe-review.html`
- Existing UI kit: `/ui-kit`
- Live project status and open tasks: `/foundation/status`
- Next interview: intentionally unchecked in `docs/requirements-gathering/tasks.md`
