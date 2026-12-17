# Chapter 2: Methodology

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
