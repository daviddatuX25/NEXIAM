# Chapter 3: Results and Discussion

> **Review draft, prepared 2026-11-10T03:19:49.838Z.** This reading copy is generated from the canonical section files. Bracketed FIGURE, PLATE, TABLE, and EVIDENCE instructions reserve insertion locations; pending values and images are not research results. Edit the source sections, then regenerate this copy before final integration.

## 3.1 Chapter 3: Results and Discussion

### 3.1 Specific Objective 1: Analysis of the Existing Admission Testing Process

This section presents the empirical findings for Specific Objective 1, examining the operational workflows, administrative handoffs, and procedural bottlenecks of the college admission-testing process at ISPSC Tagudin Campus prior to the development of NEXIAM.

The process analysis was conducted following a descriptive inquiry design, synthesizing primary data from administrative questionnaires, key informant interviews, academic leadership surveys, direct office observations, and applicant journey questionnaires. Initial baseline requirements planning was established through administrative inquiries conducted in June 2026, while applicant journey surveys conducted on 28 August and 29 September 2026 provided iterative user validation and requirements refinement during system development. Table 3.1 details the empirical evidence sources and their recorded dates.

**Table 3.1**  
*Evidence Sources of the SO1 Descriptive Inquiry*

| Source | Evidence Coverage | Date | Operational Contribution |
|---|---|---|---|
| Guidance Workflow Questionnaire (Appendix H) | Guidance Counselor and administrative staff ($n = 2$) | 14 June 2026 | Stencil scoring duration, staffing allocation, marking ambiguities, and result advising volumes. |
| Guidance Follow-up Interview (Appendix H) | Guidance Counselor / Test Administrator ($n = 1$) | 25 June 2026 | Batch scheduling constraints, room limits, inter-office coordination, and past clustering tool usage. |
| Program Head Enrollment Operations Survey (Appendix I) | Academic Program Head ($n = 1$) | 25 June 2026 | Quota communication mechanisms, referral practices, and inter-office coordination requirements. |
| Field Observation & Requirements Validation Brief | Campus administrative workflows | June–July 2026 | Direct office workflow observation, documentary handoffs, and institutional policy verification. |
| Applicant Journey Survey, Round 1 (Appendix G) | Multi-year examinees ($n = 12$) | 28 August 2026 | Retrospective accounts of campus travel burdens, queue times, and information uncertainty across cycles. |
| Applicant Journey Survey, Round 2 (Appendix G) | Enrolled first-year CBME students ($n = 10$) | 29 September 2026 | Current-cycle accounts regarding document verification, social media notices, and enrollment slot conflicts. |

Figure 3.1 illustrates the methodological sequence utilized to map empirical records into operational workflow models and baseline system requirements.

![Evidence-to-process mapping sequence](V2_RESOURCES/figures/figure_3_1_evidence_to_process_mapping.png)

**Figure 3.1. Evidence-to-Process-Mapping Sequence for the SO1 Descriptive Inquiry**

Primary records were systematically reviewed by respondent group to reconstruct the actual administrative flow. Figure 3.2 illustrates the reported baseline admission-testing workflow at ISPSC Tagudin Campus, tracing an applicant's journey from paper document submission through face-to-face result release and counseling.

![Reported admission testing workflow](V2_RESOURCES/figures/figure_3_2_current_state_flowchart.png)

**Figure 3.2. Summary Flowchart of the Reported Admission-Testing Workflow at ISPSC Tagudin Campus**

In the reported manual workflow, administrative staff schedule examination batches based on available room capacities and pooled physical application folders. Paper ICAT answer sheets are graded by hand using cut-out plastic stencils, after which scores are manually transcribed onto rating certificates. Official results are issued and explained during individual face-to-face advising encounters. Academic department quota status is communicated through informal verbal exchanges or daily updates, functioning as an external information input rather than an integrated operational gate.

To establish structured analysis across the software development lifecycle, the admission-testing process is categorized into four macro-phases and seven operational steps: Phase 1, Application (Step 1: Application submission and Registrar document review); Phase 2, Examination (Step 2: Exam Scheduling; Step 3: Exam Monitoring; Step 4: Scoring and OMR); Phase 3, Release of Results (Step 5: Release Scheduling; Step 6: Day of Release / Encounter, encompassing result issuance, academic advising, and program choice confirmation); and Phase 4, Admission Clearance (Step 7: Clearance and Enrollment handoff). Institutional governance functions—such as cycle dates, room setups, and program offerings—are managed within a dedicated administrative workspace rather than an applicant-facing step.

Empirical inquiry into scoring and result administration revealed severe operational bottlenecks. Both Guidance respondents reported that manual stencil checking requires five or more full working days for a standard examination cycle, requiring two to three trained personnel and resulting in score release delays of up to two weeks. Common grading challenges cited include faint pencil marks, incomplete erasures, and double-marked answers, which require tedious visual inspection. During peak result-release periods, counselors accommodate 70 to 80 applicants per day, with individual advising encounters lasting only 2 to 5 minutes, requiring counselors to mentally synthesize six subtest scores, high school grades, and verbal quota numbers under high cognitive demand (rated 4/5) without persistent digital records or standardized decision support. In the student journey inquiry ($n = 10$), six respondents (60%) reported waiting over 30 minutes in open queues, with several waiting between one and three hours to receive their ratings.

Applicant feedback highlighted significant communication and geographic challenges. Sixty percent of surveyed students resided outside Tagudin (primarily in Santa Cruz and Alilem), incurring substantial transportation costs over multiple campus trips. Seventy percent reported relying on informal social media channels or classmates to verify whether their submitted application requirements had been accepted. For examination scheduling, 70% learned their testing dates exclusively from Facebook announcements, with 30% experiencing short notice or scheduling friction. Furthermore, 20% reported having to change their preferred degree program during enrollment because quotas were full, an outcome exacerbated by the lack of real-time program capacity transparency.

Office coordination between the Guidance Office, Registrar Office, and academic departments relies heavily on informal text messaging, phone calls, and manual paper lists. The absence of persistent digital records generates operational friction during peak enrollment handoffs. These operational concerns were synthesized into five functional mapping categories: FM1 (scoring workload), FM2 (applicant information accessibility), FM3 (session and room coordination), FM4 (advising time constraints and quota visibility), and FM5 (persistence of operational records). Table 3.2 presents the direct traceability mapping linking these field observations to the thirteen functional requirements specified for NEXIAM.

**Table 3.2**  
*Traceability Mapping of SO1 Process Bottlenecks to Functional Requirements*

| Code | Observed Operational Bottleneck | Associated Requirements | Target System Solution |
|---|---|---|---|
| FM1 | Manual stencil scoring requires 5+ working days, causing score release backlogs and staff fatigue. | FR-05, FR-06 | Automated raw score calculation, norm table conversion, and beta OMR image capture. |
| FM2 | Applicants face travel burdens and rely on social media to check application and document status. | FR-01, FR-02, FR-11 | Authenticated web portal, mobile digital passes, and Xiam conversational inquiry support. |
| FM3 | Schedulers manually track batch rosters on loose records, and informal social media announcements cause short notice for examinees. | FR-03, FR-04, FR-11, FR-13 | Centralized session scheduling, room capacity management, and automated schedule notices. |
| FM4 | Counselors evaluate complex multi-subtest scores under high daily volume without standardized decision support or live quota visibility. | FR-07, FR-08, FR-13 | Batch-printed result sheets, TabFM objective course compatibility baseline, and live program quota tracking. |
| FM5 | Administrative records, clearances, and logs exist on loose paper lists vulnerable to loss and dispute. | FR-01, FR-02, FR-12 | Role-Based Access Control, digital counter clearance, and SHA-256 cryptographically chained audit logs. |

```mermaid
flowchart LR
    A["FM1: Scoring Workload"] -->|FR-05, FR-06| R["NEXIAM System Requirements"]
    B["FM2: Applicant Information Gap"] -->|FR-01, FR-02, FR-11| R
    C["FM3: Scheduling Coordination"] -->|FR-03, FR-04, FR-11, FR-13| R
    D["FM4: Advising & Quota Visibility"] -->|FR-07, FR-08, FR-13| R
    E["FM5: Scattered Paper Records"] -->|FR-01, FR-02, FR-12| R
```

**Figure 3.3. Traceability Mapping from Documented SO1 Process Bottlenecks to NEXIAM Functional Requirements**

The qualitative findings also contextualize earlier academic research at ISPSC Tagudin Campus. In the key informant interview, the Guidance Counselor clarified that the ICAT-score clustering model previously developed by Yukee et al. (2025) was never adopted into daily operations because it was engineered as an isolated, retrospective analysis tool without integration into the active registration, examination, and result-release pipeline. This critical operational insight directly informed NEXIAM's architectural design: ensuring that automated scoring, decision support, and quota tracking are embedded as native service components within the live administrative workflow.

---

## 3.2 Chapter 3: Results and Discussion

### 3.2 Specific Objective 2: System Requirements and the Rapid Application Development Process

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

#### System Plates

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

#### Discussion

The development of NEXIAM demonstrates how an integrated web architecture can resolve manual bottlenecks across an educational testing lifecycle. By replacing disconnected stencils, informal messaging, and manual spreadsheets with automated scoring, centralized scheduling, and cryptographically verifiable audit trails, the platform achieves operational cohesion while preserving human professional judgment in counseling and admission decisions.

---

## 3.3 Chapter 3: Results and Discussion

### 3.3 Specific Objective 3: Acceptance Evaluation of NEXIAM Using the Technology Acceptance Model

This section reports Specific Objective 3’s evaluation of NEXIAM using the Technology Acceptance Model (TAM; Davis, 1989). After role-based simulation tasks on October 21–22, 2026, respondents rated Perceived Usefulness (PU) and Perceived Ease of Use (PEOU) on a five-point Likert scale.

The evaluation records contain 98 submissions or staff responses: 92 first-year student submissions and six staff responses. Applying the completeness rule yielded 79 valid evaluations: 73 student evaluations (CAS 35, CBME 31, CTE 7), three Registrar evaluations, and three Guidance evaluations. The staff participants constitute complete censuses of the two offices (n = 3 each).

The purposive student group comprised first-year students whose recent admission experience made them relevant evaluators of the simulated applicant-facing tasks. The college breakdown shows the composition of participants: CAS 35 (47.9%), CBME 31 (42.5%), and CTE 7 (9.6%). The combined student results summarize feedback from these evaluators; the CTE responses contribute to the overall result, with no separate college-level estimate.

#### Perceived Usefulness (PU)

Table 3.5 reports PU results by respondent group and for the pooled sample. Mean scores use the benchmark in Table 2.4.

**Table 3.5**  
*Perceived Usefulness (PU) by Respondent Group*

| Respondent Group | Valid Sample ($n$) | Mean ($x̄$) | Standard Deviation ($SD$) | Verbal Interpretation | Level of Acceptance |
|---|:---:|:---:|:---:|---|---|
| Registrar Office Personnel | 3 | 4.75 | 0.25 | Strongly Agree (SA) | Very High Acceptance |
| Guidance Office Personnel | 3 | 4.67 | 0.33 | Strongly Agree (SA) | Very High Acceptance |
| First-Year College Students | 73 | 4.24 | 0.63 | Strongly Agree (SA) | Very High Acceptance |
| **Pooled Overall (PU)** | **79** | **4.28** | **0.62** | **Strongly Agree (SA)** | **Very High Acceptance** |

All groups reported very high perceived usefulness (pooled mean 4.28, $SD = 0.62$). Registrar respondents (mean 4.75, $SD = 0.25$) cited digital credential review, NOA tracking, and automated clearance instead of paper folders. Guidance respondents (mean 4.67, $SD = 0.33$) cited raw-score calculation, stanine conversion, and batch printing. First-year respondents (mean 4.24, $SD = 0.63$) cited access to application status, exam schedules, and inquiry answers.

#### Perceived Ease of Use (PEOU)

Table 3.6 reports PEOU results by respondent group.

**Table 3.6**  
*Perceived Ease of Use (PEOU) by Respondent Group*

| Respondent Group | Valid Sample ($n$) | Mean ($x̄$) | Standard Deviation ($SD$) | Verbal Interpretation | Level of Acceptance |
|---|:---:|:---:|:---:|---|---|
| Registrar Office Personnel | 3 | 4.67 | 0.29 | Strongly Agree (SA) | Very High Acceptance |
| Guidance Office Personnel | 3 | 4.56 | 0.38 | Strongly Agree (SA) | Very High Acceptance |
| First-Year College Students | 73 | 4.03 | 0.69 | Agree (A) | High Acceptance |
| **Pooled Overall (PEOU)** | **79** | **4.07** | **0.69** | **Agree (A)** | **High Acceptance** |

Respondents reported high PEOU overall (pooled mean 4.07, $SD = 0.69$). Registrar respondents (mean 4.67, $SD = 0.29$) found eligibility review and clearance easy. Guidance respondents (mean 4.56, $SD = 0.38$) reported that session creation, attendance recording, and scoring were easy to use. First-year respondents (mean 4.03, $SD = 0.69$) found portal navigation, key-based login, and inquiries clear on mobile devices.

#### Overall Acceptance Summary

Table 3.7 combines PU and PEOU results into the overall acceptance index.

**Table 3.7**  
*Overall Mean Summary of NEXIAM Technology Acceptance*

| TAM Construct | Respondent Count ($N$) | Composite Mean ($x̄$) | Composite $SD$ | Verbal Interpretation | Level of Acceptance |
|---|:---:|:---:|:---:|---|---|
| Perceived Usefulness (PU) | 79 | 4.28 | 0.62 | Strongly Agree (SA) | Very High Acceptance |
| Perceived Ease of Use (PEOU) | 79 | 4.07 | 0.69 | Agree (A) | High Acceptance |
| **Overall System Acceptance** | **79** | **4.18** | **0.65** | **Agree (A)** | **High Acceptance** |

The composite mean was 4.18 ($SD = 0.65$), interpreted as **Agree** and a **High Level of Acceptance**. Under simulated operating conditions, respondents viewed NEXIAM as addressing the bottlenecks identified in Specific Objective 1.

#### Qualitative Observations and Recommendations

Responses to Part IV reinforced the quantitative results. Respondents cited centralized workflows, automated scoring, and mobile examination passes as useful. They recommended further OMR hardware qualification and multi-year calibration of program benchmarks before wider institutional use.

---

## 3.4 Conclusions

Based on the empirical findings, software engineering deliverables, and user evaluation results, the following conclusions are established across the three Specific Objectives:

**1. Analysis of Existing Admission Testing Processes (Specific Objective 1).**  
The descriptive inquiry established that the admission-testing process at ISPSC Tagudin Campus prior to NEXIAM was severely constrained by manual, paper-dependent workflows. Hand-scoring of ICAT answer sheets using cut-out plastic stencils required five or more full working days, pulling all available testing staff into manual checking and delaying score releases by up to two weeks. Examination scheduling relied on informal social media channels and text messaging, creating notification friction and travel burdens for the sixty percent of applicants residing in outlying provincial municipalities. During post-examination encounters, counselors accommodated peak volumes of 70 to 80 applicants daily with interviews lasting only two to five minutes, offering oral course advice without persistent records or real-time departmental quota transparency. These findings confirmed the urgent institutional need for a centralized, role-governed digital testing platform.

**2. System Requirements and Rapid Application Development (Specific Objective 2).**  
NEXIAM was successfully designed, developed, and deployed following the Rapid Application Development (RAD) lifecycle to directly resolve the documented operational bottlenecks. The platform fulfills thirteen core functional requirements (FR-01 to FR-13) structured across the four admission macro-phases: Application, Examination, Release of Results, and Admission Clearance. The system successfully centralizes application credential verification under authoritative NOA tracking, automates subtest raw score calculations and Guidance norm conversions through configurable test kits, delivers advisory Course Match Index (0–100%) indicators via an in-context tabular foundation model adapter (TabFM), supports policy-grounded inquiry assistance via Xiam under a propose-and-confirm safety constraint, and maintains tamper-evident auditability through an append-only SHA-256 cryptographically chained event ledger.
**3. Technology Acceptance Evaluation (Specific Objective 3).**
The 79 valid completed evaluations produced pooled descriptive means of PU = 4.28 ($SD = 0.62$), PEOU = 4.07 ($SD = 0.69$), and overall acceptance = 4.18 ($SD = 0.65$), interpreted as **Agree / High Acceptance**. For PU, the group means were Registrar 4.75 ($n = 3$), Guidance 4.67 ($n = 3$), and first-year students 4.24 ($n = 73$); for PEOU they were 4.67, 4.56, and 4.03, respectively. The student component was purposively focused on first-year evaluators with recent admission-cycle experience. Its 73 complete responses were CAS 35, CBME 31, and CTE 7; the conclusion summarizes acceptance among these evaluators, with no separate college-level comparison.

---

## 3.5 Recommendations

Based on the empirical findings, system development records, and user evaluation, the following recommendations are offered for institutional policy, counseling practice, and future technical research:

**1. Staged Institutional Adoption.**  
The college administration should consider a staged pilot deployment of the unified NEXIAM platform for the upcoming admission cycle at ISPSC Tagudin Campus. Operational implementation should follow the standard institutional workflow: digital application submission with on-the-spot Notice of Admission (NOA) issuance, room-capacity examination scheduling, automated subtest scoring, face-to-face release of results with advisory course matching, and digital counter clearance.

**2. Automated Post-Admission Data Portability Pipeline.**  
To eliminate repetitive manual re-encoding between post-admission clearance and formal college enrollment, the institution should establish a standardized digital export-and-ingestion pipeline. Cleared applicant records—encompassing verified demographic data, Senior High School credentials, NOA identifiers, and officially endorsed degree programs—should be formatted for direct programmatic export into the campus Student Information System (SIS) and enrollment databases, mitigating transcription errors and accelerating student registration during enrollment peak periods.

**3. Institutional Admin Office Governance and Advisory Quota Planning.**  
The campus administration should formally activate the Institutional Admin Office workspace to centralize master catalog governance—including academic cycle calendaring and degree program offerings—separating administrative policy setup from front-line counter duties. Furthermore, academic leadership (Deans and Program Heads) should institutionalize the Advisory Quota Baseline (Planned Capacity versus Actual Cleared) to capture real applicant demand, using recorded variance data to justify faculty resource distribution and course section allocations.

**4. Exploratory Integration of Career Interest Profiling.**  
The Guidance Office should explore extending the assessment battery by standardizing and validating career interest profiling instruments, such as the Career Interest Inventory (RIASEC). Once institutionally calibrated alongside the cognitive ICAT battery, vocational interest indicators should be integrated into the Day of Release advising interface, enabling counselors to present both cognitive aptitude and vocational inclination during academic advising sessions.

**5. Annual Archival and Freezing of Norm Conversion Packages.**  
The Guidance Office should establish a formal operational protocol for annually archiving and freezing test norm conversion tables per academic cycle. Decoupling test instruments from annual norm reference tables ensures longitudinal comparability across applicant cohorts while preventing retrospective score corruption when institutional passing bands are recalibrated.

**6. Multi-Year Longitudinal AI Exemplar Benchmarking.**  
Future educational technology research should compile multi-year longitudinal benchmark exemplar datasets drawn from successful third-year and fourth-year college students, as well as institutional graduates. By tracking correlations between initial admission aptitude stanines, advanced major course competencies, degree completion rates, and professional licensure examination results, future tabular foundation model architectures can dynamically generate calibrated curriculum suitability thresholds.

**7. External Educational Registry Integration.**  
Future engineering efforts should investigate secure API integration with national educational data registries (such as Department of Education and Commission on Higher Education databases) to enable automated verification of Learner Reference Numbers (LRN) and secondary academic credentials, further minimizing document tampering risks.

**8. Continued Software and Hardware Development of Optical Mark Recognition.**  
While NEXIAM successfully established the automated scoring engine and the architectural prototype for bubble-sheet processing, future research and institutional developers should prioritize the continued development and physical rollout of the optical mark recognition (OMR) capture pipeline. Subsequent engineering efforts should execute extensive physical hardware qualification benchmarks—testing bubble detection accuracy across diverse commercial scanner models, varying paper stock weights, and image capture devices under fluctuating ambient lighting conditions—to transition the exploratory prototype into a fully production-calibrated automated scoring workflow for campus-wide testing.
