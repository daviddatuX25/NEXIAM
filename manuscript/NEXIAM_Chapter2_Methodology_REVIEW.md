# Chapter 2: Methodology

> **Review draft, prepared 2026-11-10T03:19:49.838Z.** This reading copy is generated from the canonical section files. Bracketed FIGURE, PLATE, TABLE, and EVIDENCE instructions reserve insertion locations; pending values and images are not research results. Edit the source sections, then regenerate this copy before final integration.

## 2.1 Research Design

This study utilized a descriptive-developmental research design (Frey, 2022). The descriptive component addressed Specific Objective 1 by examining the existing college admission-testing workflow at ISPSC Tagudin Campus through administrative questionnaires, semi-structured interviews, field observations, and applicant journey surveys. These empirical findings identified operational bottlenecks across participating offices and established the foundation for determining system requirements.

The developmental component covered Specific Objectives 2 and 3 and followed the Rapid Application Development (RAD) lifecycle to design, construct, and evaluate NEXIAM. Participants completed role-specific simulations; respondents then completed the TAM post-test questionnaire.

---

## 2.2 Software Development Model

The development of NEXIAM was guided by the Rapid Application Development (RAD) model (Martin, 1991; Pressman & Maxim, 2020). The RAD methodology was selected due to its iterative structure, emphasis on active user involvement, and ability to compress development cycles without sacrificing software quality, drawing on established Philippine higher education systems research (Melendres & Aranda, 2024; Olipas, 2020). The development process iterates through four sequential phases: Requirements Planning, User Design, Rapid Construction, and Cutover.

```mermaid
flowchart TD
    A["Requirements Planning<br/>Process inquiry and system requirements"] --> B["User Design<br/>Workflows, data structures, and interface prototypes"]
    B --> C["Rapid Construction<br/>Application engineering and system integration<br/>Researcher code review, testing, and revision"]
    C --> D["Cutover<br/>Deployment milestone<br/>Role-based simulation and TAM evaluation"]
    C -.->|"Iterative design refinement"| B
```

**Figure 2.1. Rapid Application Development (RAD) Model**

In the Requirements Planning phase, the researchers conducted descriptive inquiries with Guidance and Registrar personnel to assess existing operational workflows, identify procedural bottlenecks, and establish baseline system requirements. This phase defined the functional scope necessary to address manual scoring delays, informal scheduling communication, and unintegrated result advising.

During the User Design phase, administrative requirements were translated into concrete system specifications. The researchers modeled the Role-Based Access Control (RBAC) security architecture, database entity relationships, and operational data-flow diagrams. Interactive wireframes and interface prototypes were iteratively designed and reviewed with institutional stakeholders to ensure that administrative workflows accurately mirrored campus policies and office boundaries.

In the Rapid Construction phase, the software was engineered in iterative sprints using modern web frameworks. AI-assisted coding tools were utilized to accelerate development velocity, followed immediately by rigorous researcher code review, boundary testing, and continuous refactoring before integration, consistent with modern verification-focused software engineering standards (Osmani et al., 2026). During this phase, the automated scoring engine, tabular foundation model adapter, and conversational inquiry pipeline were developed and integrated into a unified web application.

In Cutover, the platform was deployed in an isolated operational environment. The phase included deployment checks, user orientation, participant role-based simulations, and a post-test TAM questionnaire completed by respondents.

---

## 2.3 Project Plan and Assignments

The project was conducted over a five-month period from June to October 2026, structured systematically according to the four phases of the Rapid Application Development (RAD) lifecycle. Requirements Planning was carried out from June to mid-July 2026, capturing baseline workflow bottlenecks and institutional requirements through administrative questionnaires and follow-up interviews with the Guidance Office and Registrar Office. User Design spanned mid-July to mid-August 2026, translating operational requirements into Role-Based Access Control schemas, data-flow models, entity-relationship diagrams, and interface prototypes. Rapid Construction occurred from mid-August through mid-October 2026, implementing the web platform in iterative increments—integrating the automated scoring engine, tabular foundation model adapter, and conversational inquiry assistant under continuous code review and user-feedback checkpoints. Cutover was executed in late October 2026, marked by the formal system deployment milestone on October 21, 2026, followed by role-based operational simulations and TAM user-acceptance evaluation on October 21–22, 2026, across the participating stakeholder groups. Figure 2.2 illustrates the project schedule and Gantt chart across the four RAD phases.

```mermaid
gantt
    title Figure 2.2. Project Schedule and Gantt Chart for NEXIAM
    dateFormat YYYY-MM-DD
    axisFormat %b %d
    section Phase 1: Requirements Planning
    Process Inquiry & Baseline Analysis     :done, req1, 2026-06-01, 2026-07-15
    Guidance & Registrar Questionnaires     :done, req2, 2026-06-14, 2026-06-25
    section Phase 2: User Design
    RBAC & Database Schema Modeling         :done, des1, 2026-07-16, 2026-08-05
    UI Wireframing & Prototyping            :done, des2, 2026-07-25, 2026-08-15
    section Phase 3: Rapid Construction
    Core Admission Pipeline Engineering     :done, dev1, 2026-08-16, 2026-09-15
    Applicant Journey Survey Round 1        :done, sur1, 2026-08-28, 2026-08-28
    Scoring, TabFM & Xiam Integration       :done, dev2, 2026-09-16, 2026-10-15
    Applicant Journey Survey Round 2        :done, sur2, 2026-09-29, 2026-09-29
    section Phase 4: Cutover & Evaluation
    System Deployment Milestone             :milestone, dep, 2026-10-21, 0d
    Stakeholder Role-Based Simulations      :active, sim, 2026-10-21, 2026-10-22
    TAM Post-Test Evaluation Gathering      :milestone, tam, 2026-10-22, 0d
    Data Analysis & Manuscript Finalization :active, doc, 2026-10-22, 2026-10-23
```

**Figure 2.2. Project Schedule and Gantt Chart for NEXIAM**

Project responsibilities were distributed among the three researchers according to technical specialization and shared duties. Technical documentation, quality assurance, and system analysis were shared throughout the project.

**Table 2.1**  
*Project Roles and Responsibilities*

| Project Role | Researcher(s) | Key Responsibilities |
|---|---|---|
| Project Manager | David Datu N. Sarmiento | Coordinates project milestones, schedules, institutional liaison with the Guidance and Registrar Offices, and overall research administration. |
| System Analyst and Designer | David Datu N. Sarmiento; Jaypee G. Pagaduan | Analyzes administrative workflows, specifies database schemas, designs Role-Based Access Control models, and architects user interfaces. |
| Lead Developer and Programmer | David Datu N. Sarmiento; Jaypee G. Pagaduan | Develops the full-stack web application, implements backend actions and APIs, frontend dashboards, automated scoring services, and model integrations. |
| Quality Assurance Tester | David Datu N. Sarmiento; Jaypee G. Pagaduan; Christine M. Lopez | Formulates test cases, validates user workflows across administrative roles, logs defects, and facilitates stakeholder simulation trials. |
| Technical Writer and Documenter | David Datu N. Sarmiento; Jaypee G. Pagaduan; Christine M. Lopez | Jointly prepares, reviews, and aligns the research manuscript, evaluation instruments, user manuals, and institutional documentation. |

---

## 2.4 Population and Locale of the Study

The study was conducted at Ilocos Sur Polytechnic State College (ISPSC) Tagudin Campus located in Tagudin, Ilocos Sur, Philippines. The campus serves tertiary students from southern municipalities of Ilocos Sur (including Tagudin, Sta. Cruz, Sta. Lucia, Alilem, Sugpon, and Suyo) and neighboring towns in northern La Union (such as Bangar, Sudipen, and Luna). The research focuses specifically on the admission-testing operations administered by the campus Guidance Office and Registrar Office.

The study used purposive sampling to include first-year students with recent experience of the campus admission process. As members of the group served by that process, they contributed a student perspective to the study's examination of admission-related needs and evaluation of NEXIAM's applicant-facing services. Registrar and Guidance personnel were included for their respective roles in administering the admission and examination process.

The student evaluation received 92 submissions from CAS, CBME, and CTE. Of these, 73 complete evaluations were included in the TAM analysis: 35 from CAS, 31 from CBME, and 7 from CTE. Together with three Registrar and three Guidance evaluations, the study analyzed 79 complete evaluations. The college breakdown describes the composition of the student evaluator group.

**Table 2.2**  
*Recorded Submissions and Valid Completed Evaluations*

| Respondent Group | Student Submissions / Staff Enumerated (n) | Valid Complete TAM Evaluations (n) | Sampling Basis |
|---|:---:|:---:|---|
| Registrar Office Personnel | 3 | 3 | Complete office census |
| Guidance Office Personnel | 3 | 3 | Complete office census |
| First-Year Students (CAS) | 44 | 35 | Purposive: recent admission experience |
| First-Year Students (CBME) | 40 | 31 | Purposive: recent admission experience |
| First-Year Students (CTE) | 8 | 7 | Purposive: recent admission experience |
| **First-Year Student Subtotal** | **92** | **73** | — |
| **OVERALL TOTAL** | **98** | **79** | — |

Among the 73 complete student evaluations, 35 (47.9%) were from CAS, 31 (42.5%) from CBME, and 7 (9.6%) from CTE. These percentages use the 73 complete student evaluations as their denominator and show the composition of the student evaluator group. The combined first-year results include the seven CTE responses; no separate college-level estimate is drawn.

The TAM results are analyzed descriptively for the evaluator groups. The applicant journey surveys used in the process analysis and the TAM evaluation are separate sources.

Because the evaluation fell outside the peak live admission cycle, participants completed role-specific simulations in an isolated build before respondents completed the role-adapted TAM questionnaire. The tasks represented routine staff and student functions. This approach follows established usability and system-evaluation methods (Borlund, 2003; Carroll, 2000; Rubin & Chisnell, 2008) and measures PU and PEOU in simulated workflows.

---

## 2.5 Research Instruments

The study utilized two primary categories of research instruments to address its specific research objectives: descriptive inquiry instruments for process analysis (Specific Objective 1) and a role-adapted Technology Acceptance Model (TAM) questionnaire for user acceptance evaluation (Specific Objective 3).

For Specific Objective 1, the researchers administered semi-structured questionnaires, key informant interview guides, and applicant journey surveys to capture operational workflows and bottleneck accounts across administrative offices and examinee cohorts. Guidance workflow questionnaires and follow-up interview protocols (Appendix H) documented ICAT stencil scoring durations, testing batch constraints, and result advising practices. The Program Head enrollment operations survey (Appendix I) documented departmental quota communication and referral workflows, while applicant journey surveys (Appendix G) gathered student accounts regarding travel burdens, scheduling notices, and document verification.

For Specific Objective 3, the role-adapted Technology Acceptance Model (TAM) questionnaire measured Perceived Usefulness (PU) and Perceived Ease of Use (PEOU) (Davis, 1989). Item adaptations followed information-systems literature (Holden & Karsh, 2010; Lippert & Forman, 2005). Experts reviewed the instrument for content and campus alignment. Three open-ended questions asked respondents about system strengths, operational difficulties, and recommendations for improvement.

Responses were recorded using a standard five-point Likert agreement scale: 5 = Strongly Agree (SA), 4 = Agree (A), 3 = Neutral (N), 2 = Disagree (D), and 1 = Strongly Disagree (SD). Table 2.3 summarizes the distribution of questionnaire items across the three respondent groups, totaling 30 items. The complete, role-specific questionnaire matrices appear in Appendix J (Tables J.1 to J.3).

**Table 2.3**  
*Role-Adapted TAM Instrument Summary*

| Respondent Group | Perceived Usefulness (PU) Items | Perceived Ease of Use (PEOU) Items | Total Items |
|---|---:|---:|---:|
| Registrar Personnel | 4 | 4 | 8 |
| Guidance Personnel | 7 | 6 | 13 |
| First-Year College Students | 5 | 4 | 9 |
| **Total Instrument Items** | **16** | **14** | **30** |

---

## 2.6 Data Analysis

Data gathered throughout this study was analyzed systematically according to the three Specific Objectives, maintaining methodological parallelism between qualitative process-inquiry records, software verification data, and descriptive acceptance statistics.

For Specific Objective 1, process mapping and descriptive qualitative analysis were employed to evaluate the existing college admission-testing workflow at ISPSC Tagudin Campus. Questionnaire responses, key informant interview transcripts, and field observation notes were analyzed to map baseline operational sequences, identify cross-office handoffs, and isolate procedural bottlenecks. Data from the two applicant journey surveys ($n = 22$ total examinees across multi-year and current cohorts) were tabulated to compute frequency distributions and percentage representations for specific applicant experiences, including travel distances, schedule notification channels, queue durations, and document verification uncertainty.

For Specific Objective 2, system requirements and software engineering outcomes were analyzed using traceability and functional verification analysis. Operational gaps identified in Specific Objective 1 were mapped directly to thirteen functional requirements and system feature specifications. Differences between initial designs and validated office workflows were recorded in an architectural revision ledger. Technical verification was conducted by validating system behaviors, cryptographic audit chaining, and role-based capability boundaries against prepared operational test cases, with results documented alongside the corresponding functional plates in Chapter 3.

For Specific Objective 3, descriptive statistics were applied to evaluate user acceptance from the role-adapted Technology Acceptance Model questionnaire. Responses recorded on the five-point Likert scale were analyzed independently for Perceived Usefulness (PU) and Perceived Ease of Use (PEOU). Individual construct mean scores were computed using the formula:

> **x̄ = (∑ xᵢ) / k**

where **xᵢ** is the respondent’s rating for item *i* and **k** is the number of items in the respondent’s role-specific construct. Only complete construct responses were scored; missing items were treated as non-responses, not neutral ratings. The instrument contains 30 items: 8 for Registrar personnel (4 PU, 4 PEOU), 13 for Guidance personnel (7 PU, 6 PEOU), and 9 for students (5 PU, 4 PEOU).

Descriptive results were compiled by respondent group (Registrar, Guidance, and first-year students) using the valid sample count ($n$), mean ($x̄$), and standard deviation ($SD$) for each construct. Because items were adapted to role-specific tasks, group means describe acceptance within each operational domain, not rankings between offices. The pooled mean across the 79 valid completed evaluations is a descriptive summary of participants in this targeted evaluation and is interpreted within that group. Responses to the three open-ended prompts were grouped by recurring observations to contextualize the results and recommendations in Chapter 3.

**Table 2.4**  
*Five-Point Likert Scale Verbal Interpretation Benchmark*

| Rating Scale | Range of Means | Verbal Interpretation | Level of Acceptance |
|:---:|:---:|---|---|
| 5 | 4.21 – 5.00 | Strongly Agree (SA) | Very High Acceptance |
| 4 | 3.41 – 4.20 | Agree (A) | High Acceptance |
| 3 | 2.61 – 3.40 | Neutral (N) | Moderate Acceptance |
| 2 | 1.81 – 2.60 | Disagree (D) | Low Acceptance |
| 1 | 1.00 – 1.80 | Strongly Disagree (SD) | Very Low Acceptance |
