# NEXIAM Master Operational Roles, Authorization & RACI Intent

**Status:** ARCHITECTURAL & OPERATIONAL INTENT — Settled Operational Truth  
**Authority:** Derived from Founder Operational Decisions (2026-10-08 Grilling Session), `docs/GREENFIELD-MASTER-REFERENCE.md`, `docs/project-context.md`, and `docs/DOMAIN-AUTHORIZATION-AUDIT.md`.  
**Purpose:** Serves as the authoritative blueprint of organizational roles, CQRS capabilities, data-scoping boundaries, and manuscript RACI references, ready for phased engineering deliverance.

---

## 1. Executive Summary & Design Principles

1. **Decoupled Three-Tier Enforcement:**
   - **Tier 1 (Server-Side CQRS Query Fence):** Data queries enforce strict tenant/office/program/session ownership before records leave PostgreSQL (e.g. `WHERE program_id IN (...)`). No reliance on client-side filtering.
   - **Tier 2 (Route & Domain Action Authority):** Every HTTP request and domain command validates capabilities via `CapabilityAuthorizer` and re-verifies resource predicates.
   - **Tier 3 (UI & Navigation Affordances):** Menus, sidebars, and buttons render strictly based on user capabilities (`auth.user.capabilities`), providing a distraction-free staff interface.
2. **Academic vs. Operational Wall:**
   - Academic leaders (Program Heads and Deans) are strictly barred from examination scheduling, live monitoring, test booklets, and scoring.
   - Academic leadership focuses entirely on curriculum, program quotas, admission cutoffs/benchmarks, referred candidate interviews, and aggregate forecasting analytics.
3. **Advisory Quota Baseline (Planned vs. Actual):**
   - Quotas are planned capacity baselines set by Program Heads and Deans, never hard blocking stops. Admissions proceed with visual badges (`Normal <100%`, `At Capacity 100%`, `Over-Quota +X`) for accreditation and resource justification.
4. **Counter Bottleneck Prevention:**
   - During peak admission and enrollment seasons, front-counter Support Staff are empowered to **Accept** applications and **Confirm** standard admission clearance, while high-risk mutations (Dismiss/Reject, Reopen Clearance) remain reserved for Clerks and Administrators.

---

## 2. Institutional Office Taxonomy & Role Catalog

```mermaid
graph TD
  subgraph AdminOffice["Admin Office (Institutional Oversight)"]
    AdminLead["Institutional Admin / Office Lead"]
    HRAdmin["Staffing / HR Administrator"]
    ITAdmin["IT / Systems Officer (Future)"]
  end

  subgraph RegistrarOffice["Registrar's Office (Intake & Clearance)"]
    RegAdmin["Registrar Administrator"]
    RegClerk["Registrar Clerk"]
    RegSupport["Registrar Support Staff"]
  end

  subgraph GuidanceOffice["Guidance & Testing Office (Assessment & Consultation)"]
    GC["Guidance Counselor (Inherent TA)"]
    TA["Delegated Test Administrator (Clerk/Support w/ TA)"]
    GClerk["Guidance Clerk"]
    GSupport["Guidance Support Staff"]
    Proctor["Assigned Proctor (Session Duty)"]
  end

  subgraph AcademicLeadership["Academic Leadership (Colleges & Programs)"]
    Dean["Dean (College Scope)"]
    ProgHead["Program Head (Assigned Programs Scope)"]
  end

  subgraph ApplicantPublic["Applicant (Public Portal)"]
    App["Applicant (Own Record Only)"]
  end
```

---

## 3. Comprehensive CQRS Capability Matrix (Office-by-Office, Stage-by-Stage)

Legend:
- **`[ALLOW]`**: Unrestricted capability within the actor's authorized domain/office.
- **`[DUTY]`**: Requires an active, explicit duty assignment (e.g. Proctor for a specific session).
- **`[SCOPE]`**: Bounded strictly to assigned programs (Program Head) or college departments (Dean).
- **`[REFERRED]`**: Accessible only for candidates formally referred to the department for interview/endorsement.
- **`[DENY]`**: Strictly forbidden by system gates.

### Stage 1: Institutional Setup & System Configuration

| CQRS Capability | Action / Endpoint | Admin Office | Registrar Office | Guidance Office | Academic Leadership |
|---|---|:---:|:---:|:---:|:---:|
| `setup.institution.manage` | Manage cycles, campuses, buildings, rooms | **`[ALLOW]`** | `[DENY]` | `[DENY]` | `[DENY]` |
| `setup.programs.manage` | Manage colleges, departments, degree offerings | **`[ALLOW]`** | `[DENY]` | `[DENY]` | `[DENY]` |
| `program.public_profile.manage` | Edit public program overview, careers, tracks | **`[ALLOW]`** | `[DENY]` | `[DENY]` | **`[SCOPE]`** (PH & Dean) |
| `program.public_profile.publish`| Publish program overview to public portal | **`[ALLOW]`** | `[DENY]` | `[DENY]` | **`[SCOPE]`** (PH & Dean) |
| `hr.staff.manage` | Create staff accounts, manage profile metadata | **`[ALLOW]`** (HR) | `[DENY]` | `[DENY]` | `[DENY]` |
| `office.support_staff.manage` | Manage subordinate office support staff | `[DENY]` | **`[ALLOW]`** (Admin) | **`[ALLOW]`** (Lead) | `[DENY]` |

### Stage 2: Applicant Intake & Submission Verification

| CQRS Capability | Action / Endpoint | Reg Admin | Reg Clerk | Reg Support | Guidance | Academic | Applicant |
|---|---|:---:|:---:|:---:|:---:|:---:|:---:|
| `applicant.portal.submit` | Submit application form & upload requirements | `[DENY]` | `[DENY]` | `[DENY]` | `[DENY]` | `[DENY]` | **`[ALLOW]`** |
| `applicant.portal.edit_pending` | Edit form before acceptance | `[DENY]` | `[DENY]` | `[DENY]` | `[DENY]` | `[DENY]` | **`[ALLOW]`** |
| `registrar.applications.view` | View applicant queue & search submissions | **`[ALLOW]`** | **`[ALLOW]`** | **`[ALLOW]`** | `[DENY]` | `[DENY]` | `[DENY]` |
| `applicant.qr.resolve` | Scan counter physical QR slip | **`[ALLOW]`** | **`[ALLOW]`** | **`[ALLOW]`** | **`[ALLOW]`** | `[DENY]` | `[DENY]` |
| `registrar.applications.correct` | Correct typos, LRN, high school strands | **`[ALLOW]`** | **`[ALLOW]`** | **`[ALLOW]`** | `[DENY]` | `[DENY]` | `[DENY]` |
| `registrar.applications.accept` | **Accept applicant → eligible for exam scheduling** | **`[ALLOW]`** | **`[ALLOW]`** | **`[ALLOW]`** *(Unlocked)* | `[DENY]` | `[DENY]` | `[DENY]` |
| `registrar.applications.dismiss` | Formally reject/disqualify with mandatory reason | **`[ALLOW]`** | **`[ALLOW]`** | `[DENY]` | `[DENY]` | `[DENY]` | `[DENY]` |
| `registrar.applications.import` | Batch upload applicant CSV/Excel rosters | **`[ALLOW]`** | **`[ALLOW]`** | `[DENY]` | `[DENY]` | `[DENY]` | `[DENY]` |

### Stage 3: Examination Scheduling & Proctoring

| CQRS Capability | Action / Endpoint | Counselor (TA) | Delegated TA | G-Clerk | G-Support | Assigned Proctor | Academic (PH/Dean) |
|---|---|:---:|:---:|:---:|:---:|:---:|:---:|
| `guidance.ta.delegate` | Delegate Test Administrator authority | **`[ALLOW]`** | `[DENY]` | `[DENY]` | `[DENY]` | `[DENY]` | `[DENY]` |
| `guidance.exam.schedule` | Draft and edit exam sessions, dates, capacities | **`[ALLOW]`** | **`[ALLOW]`** | **`[ALLOW]`** | **`[ALLOW]`** (Draft) | `[DENY]` | **`[DENY]`** |
| `guidance.exam.schedule.publish`| Publish exam sessions to applicant booking | **`[ALLOW]`** | **`[ALLOW]`** | **`[ALLOW]`** | `[DENY]` | `[DENY]` | **`[DENY]`** |
| `guidance.exam.proctor.assign` | Assign staff members as session proctors | **`[ALLOW]`** | **`[ALLOW]`** | `[DENY]` | `[DENY]` | `[DENY]` | **`[DENY]`** |
| `exams.monitoring.master_view` | Master live monitor across ALL rooms & sessions | **`[ALLOW]`** | **`[ALLOW]`** | `[DENY]` | `[DENY]` | `[DENY]` | **`[DENY]`** |
| `exams.monitoring.room_view` | View live examinees & attendance in room | **`[ALLOW]`** | **`[ALLOW]`** | `[DENY]` | `[DENY]` | **`[DUTY]`** | **`[DENY]`** |
| `exams.monitoring.attendance` | Record Present, Absent, or Void status | **`[ALLOW]`** | **`[ALLOW]`** | `[DENY]` | `[DENY]` | **`[DUTY]`** | **`[DENY]`** |
| `exams.monitoring.accommodate` | Process walk-in transfers and late arrivals | **`[ALLOW]`** | **`[ALLOW]`** | `[DENY]` | `[DENY]` | **`[DUTY]`** | **`[DENY]`** |
| `exams.sessions.start_close` | Formally start session and seal after completion | **`[ALLOW]`** | **`[ALLOW]`** | `[DENY]` | `[DENY]` | **`[DUTY]`** | **`[DENY]`** |

### Stage 4: Scoring, OMR & Assessment Standardization

| CQRS Capability | Action / Endpoint | Counselor (TA) | Delegated TA | G-Clerk | G-Support | Registrar | Academic (PH/Dean) |
|---|---|:---:|:---:|:---:|:---:|:---:|:---:|
| `guidance.assessment.catalog` | Manage aptitude areas, construct definitions | **`[ALLOW]`** | **`[ALLOW]`** | `[DENY]` | `[DENY]` | `[DENY]` | `[DENY]` |
| `guidance.scoring.omr` | Run OMR batch scanner on captured answer sheets | **`[ALLOW]`** | **`[ALLOW]`** | `[DENY]` | `[DENY]` | `[DENY]` | **`[DENY]`** |
| `guidance.scoring.manual` | Enter manual scores & verify bubble reading | **`[ALLOW]`** | **`[ALLOW]`** | `[DENY]` | `[DENY]` | `[DENY]` | **`[DENY]`** |
| `guidance.scoring.standardize`| Compute percentiles, stanines, composite indices| **`[ALLOW]`** | **`[ALLOW]`** | `[DENY]` | `[DENY]` | `[DENY]` | **`[DENY]`** |
| `guidance.scoring.finalize` | Lock and commit final official examination scores | **`[ALLOW]`** | **`[ALLOW]`** | `[DENY]` | `[DENY]` | `[DENY]` | **`[DENY]`** |

### Stage 5: Results Release & Preparation (Printing)

| CQRS Capability | Action / Endpoint | Counselor (TA) | Delegated TA | G-Clerk | G-Support | Academic (PH/Dean) | Applicant |
|---|---|:---:|:---:|:---:|:---:|:---:|:---:|
| `guidance.results.batch_print` | Batch print physical Result Sheets (F2F handoff)| **`[ALLOW]`** | **`[ALLOW]`** | **`[ALLOW]`** | **`[ALLOW]`** | `[DENY]` | `[DENY]` |
| `guidance.results.release` | Publish exam results to the online applicant portal| **`[ALLOW]`** | **`[ALLOW]`** | **`[ALLOW]`** | `[DENY]` | `[DENY]` | `[DENY]` |
| `applicant.portal.view_rating`| View and download official Certificate of Rating | `[DENY]` | `[DENY]` | `[DENY]` | `[DENY]` | `[DENY]` | **`[ALLOW]`** |

### Stage 6: Consultation, Counselling & Program Governance

| CQRS Capability | Action / Endpoint | Guidance / TA | Program Head | Dean | Admin Office |
|---|---|:---:|:---:|:---:|:---:|
| `guidance.consultation.decide`| Conduct consultation, record advising decision | **`[ALLOW]`** | `[DENY]` | `[DENY]` | `[DENY]` |
| `guidance.consultation.refer` | Formally refer student to department for interview | **`[ALLOW]`** | `[DENY]` | `[DENY]` | `[DENY]` |
| `program.head.follow_up.view` | View released scores of referred candidate | `[DENY]` | **`[REFERRED]`** | **`[REFERRED]`** | `[DENY]` |
| `program.head.follow_up.endorse`| Record interview clearance & department decision | `[DENY]` | **`[REFERRED]`** | **`[REFERRED]`** | `[DENY]` |
| `program.quota.manage` | Edit advisory target quota (Planned vs Actual) | Propose only | **`[SCOPE]`** (Direct Edit) | **`[SCOPE]`** (Direct Edit) | View / Review |
| `admission.benchmark.draft` | Author TabFM cutoff scores & advising notes | **`[ALLOW]`** | **`[SCOPE]`** | **`[SCOPE]`** | View / Review |
| `admission.benchmark.publish`| Publish official benchmark revision to live engine | **`[ALLOW]`** | **`[SCOPE]`** | **`[SCOPE]`** | **`[ALLOW]`** |
| `analytics.academic.forecast` | View aggregate applicant metrics & score distributions| Full View | **`[SCOPE]`** (Assigned) | **`[SCOPE]`** (College) | Institutional View |

### Stage 7: Admission Clearance & Pre-Enrollment Handoff

| CQRS Capability | Action / Endpoint | Reg Admin | Reg Clerk | Reg Support | Guidance | Academic | Applicant |
|---|---|:---:|:---:|:---:|:---:|:---:|:---:|
| `registrar.documents.verify` | Inspect physical hard-copy credentials at window | **`[ALLOW]`** | **`[ALLOW]`** | **`[ALLOW]`** | `[DENY]` | `[DENY]` | `[DENY]` |
| `registrar.admission.clearance.confirm`| Issue final pre-enrollment admission clearance | **`[ALLOW]`** | **`[ALLOW]`** | **`[ALLOW]`** *(Unlocked)* | `[DENY]` | `[DENY]` | `[DENY]` |
| `registrar.enrollment_sheet.issue` | Print and issue official enrollment clearance slip | **`[ALLOW]`** | **`[ALLOW]`** | **`[ALLOW]`** | `[DENY]` | `[DENY]` | `[DENY]` |
| `registrar.admission.clearance.reopen` | Reopen a settled clearance case with reason | **`[ALLOW]`** | `[DENY]` | `[DENY]` | `[DENY]` | `[DENY]` | `[DENY]` |
| `applicant.portal.view_clearance`| View required document checklist and clearance status| `[DENY]` | `[DENY]` | `[DENY]` | `[DENY]` | `[DENY]` | **`[ALLOW]`** |

---

## 4. Audit Domain, Security & Staff Accomplishment Reports

### 1. View & Export Controls
- **Audit Log Viewing (`audit.logs.view`):**
  - **Admin Office:** Global view across all institutional operations.
  - **Registrar Administrator:** View events restricted to the Registrar domain.
  - **Guidance Counselor:** View events restricted to the Guidance & Examination domain.
- **Audit Log Export (`audit.export`):**
  - Restricted strictly to the **Admin Office**. Exports mandate PII neutralization (masking passwords, birthdates, and applicant sensitive credentials) and CSV formula escaping.

### 2. Staff Accomplishment Reports (Audit-Derived)
Because every domain mutation atomically appends an immutable, attributable event in `audit_events` with `actor_id` and timestamp, the system projects verified **Staff Accomplishment Reports** without manual logging:
- **Self-Service Personal Accomplishment Report:**
  - Individual staff members (Clerks, Support Staff, Counselors) can generate their verified operational output summary for any date range/cycle (e.g. for Civil Service IPCR/SPMS performance evaluation):
    - *Registrar Staff:* Total applications encoded, accepted, credentials verified, and enrollment slips issued.
    - *Guidance Staff:* Total sessions scheduled, proctored hours, OMR batches processed, and students counselled.
- **Supervisory Office Accomplishment Report:**
  - Office Leads (Registrar Admin, Guidance Counselor) and the Admin Office generate aggregated team accomplishment and throughput summaries.

---

## 5. Academic Manuscript RACI Matrix (Ready for Research Appendices)

RACI Definition:
- **R (Responsible):** The role that conducts and executes the day-to-day operation.
- **A (Accountable):** The sole role with approval authority and ultimate governance sign-off.
- **C (Consulted):** Roles providing two-way feedback, input, or advice before execution.
- **I (Informed):** Roles notified of the outcome or receiving read-only operational updates.

| Operational Lifecycle Phase | Admin Office | Registrar Admin | Registrar Clerk / Support | Guidance Counselor | Delegated TA / Proctor | Program Head / Dean | Applicant |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|
| **1. Institutional Setup & Calendaring** | **A / R** | C | I | C | I | C | I |
| **2. Applicant Intake & Verification** | I | **A** | **R** | I | I | I | R (Submit) |
| **3. Exam Scheduling & Logistics** | I | I | I | **A** | **R** | I | I (Book) |
| **4. Examination Day Conduct & Proctoring** | I | I | I | **A** | **R** | I | R (Examinee) |
| **5. Exam Scoring & Assessment Engine** | I | I | I | **A** | **R** | I | I |
| **6. Results Preparation & Rating Release** | I | I | I | **A** | **R** | I | I (Receive) |
| **7. Consultation, Advising & Quotas** | I | I | I | **A** | **R** | **A (Quota) / C** | R (Decide) |
| **8. Department Interview & Endorsement** | I | I | I | C | I | **A / R** | R (Interview) |
| **9. Admission Clearance & Enrollment Handoff**| I | **A** | **R** | I | I | I | R (Receive) |
| **10. Audit, Accreditation & Accomplishments**| **A / R** | R (Office) | I | R (Office) | I | I | I |

---

## 6. Implementation Deliverance Blueprint

When scheduled for engineering implementation, the code cut will proceed along these targeted seams without disrupting running infrastructure:

1. **Seed & Capability Catalog Updates (`system/app/Authorization/CapabilityCatalog.php`):**
   - Add `institutional_admin` role bundle and create `setup.institution.manage`.
   - Update `roleHelperGrants()` to grant `registrar.applications.accept` and `registrar.admission.clearance.confirm` to `registrar_support_staff`.
   - Re-sync catalog via `CapabilityCatalogSeeder`.
2. **Quota Barrier Refactoring (`system/app/Admission/Support/SelectionGuard.php`):**
   - Convert hard `abort(422)` quota exceptions into non-blocking advisory flags.
   - Project quota visual badges (`Normal`, `At Capacity`, `Over-Quota`) in `ProgramHubController` and consultation modals.
3. **Examination Route Hardening (`system/routes/web.php` & Controllers):**
   - Apply explicit `capability:guidance.exam.schedule` and `capability:guidance.exam.proctor.assign` across all `/exams/*` endpoints.
   - Enforce server-side `where('session_id', $assignedSessionId)` in `MonitoringRosterQuery` for non-TA Proctors.
4. **Audit Accomplishment Projection (`system/app/Staff/Queries/`):**
   - Build `StaffAccomplishmentReportQuery` aggregating verified event counts grouped by `actor_id` and `event_type`.
   - Add `/staff/accomplishments` self-service view.
