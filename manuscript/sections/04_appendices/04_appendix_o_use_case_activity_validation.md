# Appendix O: Use-Case Coverage Register and Actor-Lane Activity Diagrams

**Status:** Engineering documentation supplement. This appendix is not an institutional acceptance certificate, a respondent evaluation result, or proof that every possible system input has been validated.

## Purpose

The NEXIAM use-case audit records what an applicant, an authorized staff member, or a background process can request from the greenfield application. Each use-case identifier connects its actor, prerequisites, ordinary path, exceptional branches, state changes, and handoffs to implementation and contract evidence. The same identifiers can support a system manual and controlled testing scenarios without maintaining a separate description of the process for each audience.

The canonical engineering source is the [system use-case audit register](../../../openspec/changes/action-core-authority-realignment/use-case-audit/README.md), under the existing `action-core-authority-realignment` inventory change. Application behavior remains governed by its own approved domain change. This appendix does not authorize a repair or change institutional policy.

## Relationship to the existing visual models

Appendices C–E are reserved for researcher-provided use-case and data-flow diagrams; their images and labels remain pending.

The activity views document office handoffs and record boundaries. Registrar acceptance does not publish an examination schedule. Recorded attendance does not finalize a score; a generated PDF does not prove physical printing. Consultation, Program Head clearance, applicant selection, and Registrar enrollment remain separate records. Actor lanes mark these handoffs.

The activity views use editable D2 sources and rendered figures. They are actor-handoff activity diagrams, not strict UML swimlanes; each shows only the actions and exchanges stated in the source illustration, not additional authorization, audit, or lifecycle states.

## Domain catalogue

| Domain | Register | Main responsibility boundary |
|---|---|---|
| Identity and personnel | [IDN](../../../openspec/changes/action-core-authority-realignment/use-case-audit/identity.md) | Staff authentication, activation, security settings, personnel management, and delegation |
| Institutional setup | [SET](../../../openspec/changes/action-core-authority-realignment/use-case-audit/setup.md) | Reference configuration and readiness versus operational proof |
| Admissions and applicant access | [ADM](../../../openspec/changes/action-core-authority-realignment/use-case-audit/admissions.md) | Public discovery, intake, Registrar decisions, access, and own-record views |
| Examination | [EXM](../../../openspec/changes/action-core-authority-realignment/use-case-audit/examination.md) | Scheduling, publication, reservation, duty, attendance, accommodation, and closure |
| Grading | [GRD](../../../openspec/changes/action-core-authority-realignment/use-case-audit/grading.md) | Eligible roster, score recording, conversion, OMR adapter handoffs, and finalization |
| OMR | [OMR](../../../openspec/changes/action-core-authority-realignment/use-case-audit/omr.md) | Materials, authoring, qualification, issuance, diagnostic and production capture, review, and score commit |
| Result documents | [DOC](../../../openspec/changes/action-core-authority-realignment/use-case-audit/documents.md) | Templates, prepared artifacts, manufacturing, print attestation, release, and private downloads |
| Consultation | [CON](../../../openspec/changes/action-core-authority-realignment/use-case-audit/consultation.md) | Session planning, counselling, applicant choice, referrals, and online encounters |
| Admission support and governance | [SUP](../../../openspec/changes/action-core-authority-realignment/use-case-audit/support.md) | Advisory models, benchmark revisions, program notes, discussions, quotas, and scoped governance |
| Enrollment and reports | [ENR](../../../openspec/changes/action-core-authority-realignment/use-case-audit/enrollment-reports.md) | Readiness, paper-verified stamps, reversals, reporting, dashboards, and audit views |
| Communications | [COM](../../../openspec/changes/action-core-authority-realignment/use-case-audit/communications.md) | Typed recipients, policy, notices, delivery recovery, inbox state, and case messaging |
| Ingestion | [IMP](../../../openspec/changes/action-core-authority-realignment/use-case-audit/ingestion.md) | Analysis, durable staging, Registrar consent, domain commit, and Guidance continuation |
| Xiam and knowledge | [XIA](../../../openspec/changes/action-core-authority-realignment/use-case-audit/xiam-knowledge.md) | Knowledge governance, grounded inquiry, proposals, human confirmation, and run recovery |
| System operations | [OPS](../../../openspec/changes/action-core-authority-realignment/use-case-audit/operations.md) | Restricted demo preparation, diagnostics, storage, background entrypoints, and development references |

## Activity diagram catalogue

The [activity diagram catalogue](../../../openspec/changes/action-core-authority-realignment/use-case-audit/ACTIVITY-DIAGRAMS.md) supplies the source location, actor-lane title, and rendered SVG for each view. The source remains in the domain register; the SVG is a derived illustration. Exported figure labels use stable engineering identifiers rather than invented manuscript page numbers.

The catalogue contains separate views for materially different processes. Authoring an answer sheet, qualifying its physical evidence, and committing reviewed production scores are not one activity. Notification delivery, notification reading, and notice-template publication also have different actors and state owners.

## What the evidence establishes

| Evidence level | What may be stated | What it does not establish |
|---|---|---|
| Source reviewed | The cited adapter and relevant owner branches were inspected | Successful execution for every actor, input, or deployment |
| Existing test assertions inspected | The cited test expresses a specific expected outcome | A fresh passing test result or full coverage of the use case |
| Historical result cited | A dated handoff recorded a result | That the changing worktree still has the same behavior |
| Runtime observed | The recorded actor, path, interaction, and response were actually observed | Unexercised writes, replay, races, external delivery, or physical evidence |
| Blocked or unverified | A prerequisite, authority conflict, or evidence boundary remains explicit | Permission to invent a successful path |

The [runtime observation log](../../../openspec/changes/action-core-authority-realignment/use-case-audit/RUNTIME-OBSERVATIONS.md) records entry-page navigation, permission denials, and a public browse-to-application handoff. No application was submitted during that handoff. No seeder, reset, workflow mutation, worker drain, provider request, paired media call, printer operation, or physical scan was intentionally executed by this audit. Read-side session, audit, notification seen-state, or cache effects may occur; an unchanged database is not claimed.

A registered route is not a use case, and a mapped route is not a passing scenario. The [route snapshot](../../../openspec/changes/action-core-authority-realignment/use-case-audit/route-snapshot.json) records the initial capture and the later added endpoint without renumbering earlier identifiers. Standalone public HTML files and discovered background callers are listed separately from that HTTP denominator. Dependencies and callers not fully inspected remain named in the domain registers.

## Unresolved validation and contract boundaries

The register records source-derived concerns and missing proof rather than treating the existing demonstration as acceptance:

- Identity linking and MFA-reset session revocation require the identity owner's contract review.
- Bulk examination booking updates, Direct Assessment authority and replay, and accommodation scope require examination-owner reconciliation.
- Current result artifacts, print attestation, release, and generated-job timestamps must not be treated as interchangeable evidence.
- Direct partial imports have recorded failed-row recovery limits; interoffice continuation is a separate retryable workflow.
- Consultation scope, referral readiness, protected field projections, and live online media need distinct verification.
- Quota edits must be reconciled with every reservation and selection writer; advisory model output does not make a placement decision.
- Dashboard sample/static values are not institutional measurements or research results.
- Notification outcome-unknown handling differs from terminal retry, and the corrected notice-document bridge has not acquired full acceptance evidence.
- Physical OMR qualification and activation require genuine printer/device provenance; synthetic software fixtures do not satisfy that gate.
- Public development references and diagnostic tools must be distinguished from the authorized staff manual and restricted demo operations.

Exact identifiers, source citations, scope limits, and owning handoffs are retained in the [coverage register](../../../openspec/changes/action-core-authority-realignment/use-case-audit/COVERAGE-REGISTER.md). A finding is not a demonstrated exploit, and missing execution evidence is not automatically a defect.

## Use in the manuscript and system manual

This appendix supports the software construction and engineering-verification discussion. It supplies traceable control-flow illustrations and a reproducible list of validation boundaries. It must not be used to fill missing TAM responses, claim institutional deployment acceptance, infer physical device accuracy, or report sample dashboard values as empirical data.

For the proposed `/demo` manual, the engineering register is the source for reviewed instructions, role-aware entry links, prerequisites, expected outcomes, and blocked-state guidance. Credentials, seeding/reset commands, internal diagnostics, clinical fields, answer keys, and unresolved policy proposals do not belong in the ordinary tester view. Existing contextual page guides can reference the same identifiers. Module retirement and document cleanup remain a separate change after useful content and research provenance have been accounted for.

## Operational Governance and Responsibility Matrix (RACI)

To establish unequivocal institutional accountability across the admission-testing lifecycle, Table O.1 formalizes the Operational Governance and Responsibility Matrix using the standard RACI framework. This matrix operationalizes the role boundaries, supervisory authorities, and task distributions defended in the system architecture.

**RACI Definition:**
- **Responsible (R):** The role that conducts and executes the day-to-day operational task.
- **Accountable (A):** The sole role with decision authority, supervisory approval, and governance sign-off.
- **Consulted (C):** Roles providing two-way feedback, input, or advisory review prior to execution.
- **Informed (I):** Roles receiving read-only operational updates or status notifications.

**Table O.1**  
*NEXIAM Operational Governance and Lifecycle RACI Matrix*

| Operational Lifecycle Phase | Admin Office | Registrar Admin | Registrar Clerk / Support | Guidance Counselor | Delegated Test Admin / Staff | Program Head / Dean | Applicant |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|
| **1. Institutional Setup & Calendaring** | **A / R** | C | I | C | I | C | I |
| **2. Admissions & Application Review** | I | **A** | **R** | I | I | I | R (Submit) |
| **3. Exam Scheduling & Logistics** | I | I | I | **A** | **R** | I | I |
| **4. Examination Day Conduct & Monitoring** | I | I | I | **A** | **R** (Test Admin) | I | R (Examinee) |
| **5. Exam Scoring & Assessment Engine** | I | I | I | **A** | **R** (Scoring TA) | I | I |
| **6. Results Preparation & Rating Release** | I | I | I | **A** | **R** (Batch Print) | I | I (Receive) |
| **7. Release of Results & Academic Advising** | I | I | I | **A** | **R** (Advising) | **A (Quota) / C** | R (Decide) |
| **8. Department Referral & Coordination** | I | I | I | C | I | **A / R** | R (Interview) |
| **9. Admission Clearance Confirmation** | I | **A** | **R** | I | I | I | R (Receive) |
| **10. Audit, Integrity & Accomplishment Reports** | **A / R** (Global) | R (Domain) | I (Self-Service) | R (Domain) | I (Self-Service) | I | I |

---

## Reconciled 7-Step Operational Activity Diagrams

The overview shows the seven-stage admission-testing sequence and its audit-event links.

![Figure O.1: NEXIAM 7-Step Operational Activity Lifecycle Diagram](../../V2_RESOURCES/figures/figure_activity_diagram_lifecycle.png)

**Figure O.1. NEXIAM 7-Step Operational Activity Lifecycle Diagram**

The following actor-handoff diagrams detail each operational step.

### Step 1: Application Submission and Registrar Document Review
![Figure O.2. Step 1 application submission and Registrar document-review actor handoffs](../../V2_RESOURCES/figures/appendixo_step_1.png)

**Figure O.2. Step 1 application submission and Registrar document-review actor handoffs**

### Step 2: Examination Session Management & Scheduling
![Figure O.3. Step 2 examination session management and scheduling actor handoffs](../../V2_RESOURCES/figures/appendixo_step_2.png)

**Figure O.3. Step 2 examination session management and scheduling actor handoffs**

### Step 3: Examination Room Conduct and Attendance Monitoring
![Figure O.4. Step 3 examination-room conduct and attendance-monitoring actor handoffs](../../V2_RESOURCES/figures/appendixo_step_3.png)

**Figure O.4. Step 3 examination-room conduct and attendance-monitoring actor handoffs**

### Step 4: Assessment Test Kit Setup and Automated Subtest Scoring
![Figure O.5. Step 4 assessment-kit setup and automated subtest-scoring actor handoffs](../../V2_RESOURCES/figures/appendixo_step_4.png)

**Figure O.5. Step 4 assessment-kit setup and automated subtest-scoring actor handoffs**

### Step 5: Result Release Scheduling
![Figure O.6. Step 5 Release Day scheduling actor handoffs](../../V2_RESOURCES/figures/appendixo_step_5.png)

**Figure O.6. Step 5 Release Day scheduling actor handoffs**

### Step 6: Day of Release Advising Encounter and Result Delivery
![Figure O.7. Step 6 Release Day advising encounter and result-delivery actor handoffs](../../V2_RESOURCES/figures/appendixo_step_6.png)

**Figure O.7. Step 6 Release Day advising encounter and result-delivery actor handoffs**

### Step 7: Confirmation of Admission Clearance
![Figure O.8. Step 7 admission-clearance confirmation actor handoffs](../../V2_RESOURCES/figures/appendixo_step_7.png)

**Figure O.8. Step 7 admission-clearance confirmation actor handoffs**
