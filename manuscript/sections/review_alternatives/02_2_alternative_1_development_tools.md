# 2.2 Alternative 1: Software Development Model

NEXIAM development follows the Rapid Application Development (RAD) model across four phases: Requirements Planning, User Design, Rapid Construction, and Cutover (Martin, 1991; Pressman & Maxim, 2020). This structure connects the baseline process inquiry in Specific Objective 1 to the system build in Specific Objective 2, the component checks in Specific Objectives 3 to 5, and the user-acceptance survey in Specific Objective 6.

```mermaid
flowchart TD
    A["Requirements Planning<br/>Process inquiry, office workflows, and functional requirements"] --> B["User Design<br/>Role boundaries, database schema, and interface prototypes"]
    B --> C["Rapid Construction<br/>Laravel + Svelte build, oh-my-pi coding support,<br/>researcher code review, and component verification"]
    C --> D["Cutover<br/>Synthetic test setup, technical check sheets (SO3–SO5),<br/>and role-based TAM evaluation (SO6)"]
    C -.->|"Design refinement"| B
```

[FIGURE 2.1: RAD model with AI-assisted construction and component verification. Insert the approved figure using the four-phase draft above.]
> **Slot metadata (working note):**
> - **Brief:** Show the four RAD phases from Requirements Planning to Cutover, including researcher review during Rapid Construction and separate technical/TAM checks during Cutover.
> - **Source:** Martin (1991) and Pressman and Maxim (2020) for RAD; Osmani et al. (2026) for researcher-verified AI-assisted coding.
> - **Confirm:** Match the diagram to the recorded development log and evaluated system build.

**Figure 2.1.** RAD model applied to NEXIAM development and evaluation.

In Requirements Planning, the researchers review the staff questionnaires, interviews, and applicant survey records from Specific Objective 1 to list the workflow bottlenecks and office rules. In User Design, these findings are converted into functional requirements, role-based access rules, database tables, and screen prototypes for the Guidance Office, Registrar Office, academic departments, and applicants.

During Rapid Construction, the system is built in short iterations using Laravel 13 (PHP 8.4) for the backend, Inertia and Svelte for the web interface, PostgreSQL for the database, and Python services for Optical Mark Recognition (OMR) and TabPFN program matching inside a Docker Compose environment. Table 2.1A lists the software tools and versions used in the build. The researchers use oh-my-pi as an AI coding assistant to draft code and tests, then review the code, check the requirements, and run verification tests before keeping any change (Osmani et al., 2026). This development tool is separate from Xiam, the read-only inquiry assistant inside NEXIAM.

**Table 2.1A**  
*Development Environment, Frameworks, and Supporting Tools*

| Layer or function | Tool or framework | Version / environment | Purpose in the study |
|---|---|---|---|
| Backend application | Laravel / PHP | Laravel 13.24.0 / PHP 8.4 | Handles routing, role-based access checks, workflows, and audit logs |
| Web interface | Inertia.js / Svelte / Tailwind CSS | Inertia v3 / Svelte 5 / Tailwind v4 | Renders staff workspaces and the applicant portal |
| Database and runtime | PostgreSQL / Docker Compose | PostgreSQL 16 / Compose | Stores application records and runs the app and worker services |
| Answer-sheet scoring | Python OMR worker | OpenCV / OMRChecker pipeline | Reads shaded bubbles on prepared answer sheets for SO3 checks |
| Program-match service | TabFM / TabPFN worker | `tabpfn` 9.1.0 (`tabpfn_pytorch`) | Computes advisory Course Match Index values against benchmark tables for SO4 checks |
| AI coding assistant | oh-my-pi | Researcher workstation tool | Assists researchers during coding and test drafting under human review |

In Cutover, the researchers prepare the isolated evaluation build, load the synthetic applicant and exam records, and run the technical check sheets for OMR scoring (SO3), advisory program matching (SO4), and Xiam inquiry replies (SO5). After the technical setup is ready, participating staff, academic leaders, and students complete their assigned simulation tasks and answer the role-adapted TAM questionnaire (SO6).
