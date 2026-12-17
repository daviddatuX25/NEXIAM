# Chapter 3: Results and Discussion

## 3.2 Specific Objective 2: System Requirements and the Rapid Application Development Process

This section presents the system requirements and development account for Specific Objective 2, detailing how the operational bottlenecks identified in Specific Objective 1 were translated into functional specifications, architectural models, and operational software modules using the Rapid Application Development (RAD) model (Martin, 1991; Pressman & Maxim, 2020).

The software architecture is structured across the four operational admission macro-phases—Application, Examination, Release of Results, and Admission Clearance—with cross-cutting institutional governance and security services managed through dedicated administrative workspaces.

**Functional Requirements.**

Table 3.3 presents the thirteen core functional requirements established for NEXIAM. Each requirement is mapped directly to the corresponding process bottleneck code (FM1 to FM5) identified during the SO1 descriptive inquiry, ensuring direct traceability between field observations and software deliverables.

**Table 3.3**  
*Functional Requirements of NEXIAM*

| Requirement ID | Functional Requirement Statement | Traceability to SO1 Bottleneck |
|---|---|:---:|
| **FR-01** | Support digital and counter application submission with verified demographic and Senior High School academic data, issuing an authoritative Notice of Admission (NOA) number. | FM2, FM5 |
| **FR-02** | Provide Registrar personnel with an attributable application review desk to inspect submitted credentials, track document corrections, and record verification status. | FM2, FM5 |
| **FR-03** | Enable Guidance personnel to configure examination sessions governed by venue room capacities, session dates, and testing staff allocation. | FM3 |
| **FR-04** | Disseminate examination schedule notifications and generate mobile-responsive digital examination passes for verified applicants. | FM2, FM3 |
| **FR-05** | Automate raw item scoring across all six ICAT cognitive subtests and execute Guidance norm-table conversions into institutional converted ratings. | FM1 |
| **FR-06** | Provide configurable assessment test kits supporting automated subtest calculation or direct score entry, establishing the architectural framework for future optical mark recognition hardware integration. | FM1 |
| **FR-07** | Generate an advisory Course Match Index (0–100%) and aptitude driver visualization using an in-context tabular foundation model adapter (TabFM) benchmarked against degree program exemplars. | FM4 |
| **FR-08** | Deliver real-time departmental program quota and capacity tracking (planned versus actual utilization) for Academic Program Heads and Deans. | FM4 |
| **FR-09** | Support Guidance personnel in scheduling Day of Release sessions and batch-printing official ICAT Result Sheets for face-to-face result release encounters. | FM1, FM4 |
| **FR-10** | Provide Registrar personnel with counter credential verification and authoritative confirmation of Admission Clearance with digital clearance receipts. | FM5 |
| **FR-11** | Deliver an authenticated, mobile-responsive applicant portal enabling examinees to monitor application milestones, view examination details, and access official results. | FM2 |
| **FR-12** | Enforce capability- and resource-scoped access authorization and maintain an append-only SHA-256 cryptographically chained audit log for all state-modifying actions. | FM5 |
| **FR-13** | Integrate Xiam, an embedded conversational assistant featuring automated PII redaction (DepEd LRN, mobile, email) and a propose-and-confirm safety constraint without autonomous database write authority. | FM2, FM3 |

The complete architectural models—including the system use-case diagrams, data-flow diagrams (Level 0 and Level 1), and entity-relationship models—appear in Appendices C to F.

**System Feature Areas.**

Table 3.4 organizes the system features across the four operational admission macro-phases and supporting administrative workspaces, distinguishing core operational workflows across the seven sequential steps.

**Table 3.4**  
*System Feature Areas across the Admission Lifecycle*

| Admission Phase / Workspace | Operational Step and Feature Area | Associated FR | Operational Scope and Boundary |
|---|---|:---:|---|
| **Phase 1: Application** | **Step 1 — Applications:** Online application submission and credential verification | FR-01, FR-02 | Captures applicant demographic and Grade 12 academic records; Registrar review desk with NOA number generation. |
| **Phase 2: Examination** | **Step 2 — Exam Scheduling:** Session management and room allocation | FR-03, FR-04 | Staff-managed exam batch creation, simple room-capacity limits, and digital examination pass generation. |
| **Phase 2: Examination** | **Step 3 — Exam Monitoring:** Attendance and roster management | FR-03 | Room-scoped examinee roster and attendance toggles (Present / Absent) administered by designated testing staff. |
| **Phase 2: Examination** | **Step 4 — Scoring & Assessment:** Scoring engine and norm conversions | FR-05, FR-06 | Automated subtest scoring, Guidance norm-table stanine conversions, and flexible test kit configuration. |
| **Phase 3: Release of Results** | **Step 5 — Release Scheduling:** Day of Release session planning | FR-09 | Guidance scheduling of release dates, counselor time slots, and examinee queue batching. |
| **Phase 3: Release of Results** | **Step 6 — Day of Release / Encounter:** Advisory matching, advising, and result printing | FR-07, FR-08, FR-09 | TabFM Course Match Index (0–100%) visualization, face-to-face counselor dialogue, batch-printed result sheets, and referral threads. |
| **Phase 4: Admission Clearance** | **Step 7 — Admission Clearance:** Document verification and clearance confirmation | FR-08, FR-10 | Registrar counter credential review, confirmation of Admission Clearance, and digital clearance receipt issuance. |
| **Institutional Governance** | Academic cycles, program quotas, venue allocations, and audit trails | FR-08, FR-12 | Centralized administrative management of cycle dates, degree offerings, room catalogs, and immutable security audit logs. |
| **Cross-Cutting Services** | Xiam inquiry assistant and role-governed access security | FR-11, FR-12, FR-13 | Capability domain isolation, SHA-256 audit chaining, and policy-grounded natural language inquiry replies with PII filtering. |

**Rapid Application Development Execution.**

In the Requirements Planning phase, empirical inquiries with Guidance and Registrar staff established the functional baseline. The documented manual bottlenecks (FM1 to FM5) directly drove the formulation of the thirteen functional requirements.

During User Design, the team translated administrative workflows into structural system models. The authorization matrix was formalized into five primary capability scopes: Applicant, Guidance Personnel, Registrar Personnel, Academic Program Heads/Deans, and Institutional Setup. Interactive Svelte wireframes were iteratively reviewed with campus personnel to ensure screen layouts mirrored authentic institutional practices.

In Rapid Construction, the system was engineered using Laravel 13, Inertia.js with Svelte, PostgreSQL 16, and Python worker services. Assessment composition was architected around versioned Test Setups and thin Kits, allowing personnel to bind specific subtest configurations and norm conversion tables. Automated raw score calculation and stanine conversions were implemented using validated Guidance norm algorithms, with camera-based bubble recognition established as an exploratory prototype design. Decision support was integrated via a pre-trained tabular foundation model adapter (TabPFN; Hollmann et al., 2025) executing in-context inference against degree program benchmark exemplars to output advisory compatibility ratings. For inquiry support, Xiam was embedded within the applicant portal using a multi-layer privacy architecture: first-party input minimization automatically redacting 12-digit DepEd LRNs, mobile numbers, and emails; fail-closed tool projectors dropping private database fields; and a propose-and-confirm safety constraint ensuring that all administrative actions require explicit human confirmation.

In Cutover, the platform was deployed for operational evaluation on October 21, 2026. Operational tests checked database migrations, capability boundaries, and SHA-256 audit chaining. Participants completed role-based simulations on October 21–22; respondents then completed the TAM questionnaire.

### System Plates

The manuscript reserves 15 canonical plate slots for researcher-supplied desktop (1440×900) and mobile (390×844) captures. These are image placeholders, not formal captions or evidence claims.

- **Placeholder slot 01 — Public Applicant Intake:** desktop and mobile captures pending.
- **Placeholder slot 02 — Applicant Portal and Assigned Schedule:** desktop and mobile captures pending.
- **Placeholder slot 03 — Registrar Intake Review:** desktop and mobile captures pending.
- **Placeholder slot 04 — Examination Session Management:** desktop and mobile captures pending.
- **Placeholder slot 05 — Exam Roster and Attendance:** desktop and mobile captures pending.
- **Placeholder slot 06 — Software OMR Viewfinder:** desktop and mobile captures pending.
- **Placeholder slot 07 — OMR Mark Review:** desktop and mobile captures pending.
- **Placeholder slot 08 — Score Finalization:** desktop and mobile captures pending.
- **Placeholder slot 09 — Program Match Review:** desktop and mobile captures pending.
- **Placeholder slot 10 — Guidance Consultation Decision:** desktop and mobile captures pending.
- **Placeholder slot 11 — Result Release and Batch Printing:** desktop and mobile captures pending.
- **Placeholder slot 12 — Academic Leader Workspace:** desktop and mobile captures pending.
- **Placeholder slot 13 — Registrar Clearance Handoff:** desktop and mobile captures pending.
- **Placeholder slot 14 — Audit Event Record:** desktop and mobile captures pending.
- **Placeholder slot 15 — Department Referral Coordination:** desktop and mobile captures pending.

### Discussion

The development of NEXIAM demonstrates how an integrated web architecture can resolve manual bottlenecks across an educational testing lifecycle. By replacing disconnected stencils, informal messaging, and manual spreadsheets with automated scoring, centralized scheduling, and cryptographically verifiable audit trails, the platform achieves operational cohesion while preserving human professional judgment in counseling and admission decisions.
