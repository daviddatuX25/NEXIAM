# Chapter 2: Methodology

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
