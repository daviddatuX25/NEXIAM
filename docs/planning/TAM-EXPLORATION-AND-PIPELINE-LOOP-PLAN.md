# NEXIAM TAM-First Exploration, Demo Pipeline Alignment & Bug-Hunt Loop Plan

**Status:** ACTIVE MASTER LOOP HANDOFF (Reviewed & Adjudicated with `SchedulingAndTestingReviewer` — 2026-10-13)
**Canonical Research Sources (Immutable):**
- Appendix N (`24` participant tasks: `A1–A6` Student, `B1–B6` Registrar, `C1–C8` Guidance, `D1–D4` Academic Leader)
- Appendix J (`38` TAM questionnaire items across `REG`, `GUD`, `STU`, `LEAD`)
- Published runtime catalog: `system/resources/views/capstone/research-session-guide/research-data.json` & `system/app/Testing/Queries/PracticeResearchAssignments.php`

---

## 1. Sequencing Decision: Hybrid Pipeline Alignment (Not All-Upfront, Not Post-Hoc)

**Verdict from `SchedulingAndTestingReviewer`:**
1. **Do NOT rewrite all 7 `demo:stage` / `BaseStageSeeder` stage builders upfront before exploring.** Rewriting all seeders upfront would hard-code today's incomplete feature list and miss newly shipped features discovered during the UI/route sprawl.
2. **Do NOT run explorers on stale, unverified seeders first and promise to fix the seeders later.**
3. **Use Hybrid In-Wave Alignment (Wave 0 Foundation → Align Each Stage's Starter Inside Its Wave):**
   - **Wave 0 (Small Shared Foundation):** Lock the 24-task / 38-item crosswalk, real HTTP cookie-session auth (`browser.setCookies` so screenshots stay 100% enabled without disabling Laravel auth/CSRF/GF-21 middleware), and the Stage 0/1 Setup & Review starter (`demo:stage`).
   - **Waves 1–7 (In-Wave Starter Alignment → Ring 1 → Ring 2 → Fix → Re-Verify):** At the start of each wave, align that stage's `demo:stage` builder (`SeedReviewStage`, `SeedReservationStage`, `SeedConductStage`, `SeedGradingStage`, `SeedConsultationStage`, `SeedProgramStage`, `SeedEnrollmentStage`) with all current shipped features (Wayfinding Compass room coordinates/photos, Document Requirements catalog, Notice/Document Templates, Unified Messaging Hub, TabFM dynamic subjects/RIASEC) via **real `FormRequest` / Action contracts**, stopping at the exact **Ready-to-Attempt** state.

```mermaid
flowchart TD
    W0["Wave 0: Shared Foundation & Setup Verification<br/>• Verify Rooms (WGS84 coords, 3:4 photos, Compass HUD), Cycles, Programs,<br/>  Document Requirements Catalog, & Notice/Result Templates<br/>• Lock Real HTTP Cookie Auth (Screenshots 100% ON, Middleware 100% ON)"]
    W1_7["For Each Wave (Wave 1 → Wave 7):"]
    StepA["Step A: Align Stage Starter (demo:stage)<br/>Ensure prior-stage records pass real FormRequest/Action rules,<br/>include new shipped features, & stop at READY-TO-ATTEMPT state"]
    StepB["Step B: Ring 1 — Core TAM Task & FormRequest Bash<br/>Execute exact TAM tasks (A1–A6, B1–B6, C1–C8, D1–D4) across<br/>Staff ↔ Applicant views + test invalid/empty FormRequest feedback"]
    StepC["Step C: Ring 2 — Outward Black-Box Sprawl<br/>Explore surrounding 3-dot menus, modals, filters, & sub-flows;<br/>record newly discovered features + Facilitator Demo Script talking points"]
    StepD["Step D: Reviewer Gate, Parallel Fix Pass & 3 Documentation Deliverables<br/>Consult reviewer on critical decisions; fan out parallel task/scout/sonic<br/>subagents for fixes, tests, & updating FEATURE-MAP, STAGE-ACTIVITY-DIAGRAMS,<br/>and CAPSTONE-DEMO-AND-PLATE-GUIDE; re-verify + granular commit"]

    W0 --> W1_7 --> StepA --> StepB --> StepC --> StepD
    StepD -->|"Next Wave"| W1_7
```

---

## 2. Mandatory Agent Governance Rules (Pure Orchestrator Architecture)

### Rule 1: Main Agent = Pure Coordinator (Never Inline Heavy Execution)
The **Main agent** acts strictly as a **pure orchestrator**:
- Dispatches wave charters and file-scoped slices to subagents (`scout`, `task`, `sonic`),
- Routes findings, lifecycle questions, and proposed fix designs to the `reviewer` subagent,
- Merges subagent outputs, tracks wave progress in `docs/planning/FEATURE-MAP.md`, and records granular git commits.
- **Never** performs multi-file exploration, code implementation, Vite builds, or test suite runs inline in the Main thread—delegate all execution and verification to subagents.

### Rule 2: `reviewer` Subagent = Direction & Architecture Decision Authority
Before any `task` subagent implements an **architectural change, domain lifecycle adjustment, policy contradiction resolution, or non-trivial bug fix**, the Main orchestrator **MUST consult the `reviewer` subagent** with a bounded packet containing:
- Current source/contract authority (`OpenSpec`, `GF-*`, `D-*`),
- Exact actor, capability, route, `FormRequest`, and Action/Query call chain,
- Observed failure or contradiction (with screenshot/repro evidence),
- Proposed fix options and affected downstream consumers.
The Main orchestrator must pass the `reviewer` agent's approved design directly into the `task` subagent's contract.

### Rule 3: `task` / `scout` / `sonic` Subagents = All Exploration, Coding, Fixes & Verification
All discovery, implementation, builds, tests, and browser verification are executed by subagents:
- **`scout` (Read-Only Discovery):** Parallel route/controller/`FormRequest`/Svelte component discovery, cross-role state tracing, and finding unmapped UI controls across stages.
- **`task` (Implementation, Builds, Tests & Browser Verification):** Scoped code edits, `demo:stage` seeder alignment, Pest/Vitest/Playwright test writing and execution, `npm --prefix system run build`, `vendor/bin/pint`, and multi-role Chromium verification passes.
- **`sonic` (Mechanical Updates):** High-speed mechanical edits, fixture/catalog wiring, and structured data collection.
- **Non-Overlapping Ownership:** Sibling `task` subagents never edit the same file or mutate the same live database rows concurrently; a dedicated verification `task` subagent runs the integrated build, test suite, and browser checks after code slices land.

### Rule 4: Real Ingress, Mobile-First Applicant Testing & Strict DB Preservation
- **Real Auth & Guards:** Never disable Laravel `auth`, `EnsureActiveStaffSession`, `CSRF`, or GF-21 `CapabilityAuthorizer` middleware. Use real HTTP login (`POST /login`, `POST /applicant/login`) + cookie transfer (`browser.setCookies`) so screenshots stay enabled while all server guards run authentically.
- **Mobile-First Applicant & Dual-Viewport Staff Execution:**
  - **Applicant / Public flows (`A1–A6`, `/apply`, Applicant Portal, Wayfinding Compass, Messaging Hub, Slot Reservation, Result View) MUST start and execute interactively at `390×844` (Mobile-First)**—performing actual taps, form fills, validation checks, drawers, and Compass interactions on mobile before capturing `1440×900` desktop parity plates.
  - **Staff flows (`B1–B6`, `C1–C8`, `D1–D4`, Setup/Admin)** execute at `1440×900` (Desktop) AND interactively at `390×844` (Mobile) for mobile-relevant operational surfaces (Proctor Monitoring/Attendance, table↔card switching, sticky mobile filter bars, Messaging Hub, and row-action menus).
- **Strict DB Preservation Gate (Hands Off Document Templates & OMR Answer Sheets):**
  - **NEVER** mutate, overwrite, delete, or re-seed live DB rows or assets in the **Document Template graph** (`result_sheet_templates`, `communication_templates`, notice/result document template versions/drafts/assets) or the **OMR Answer Sheet / Test Kit / Booklet graph** (`answer_sheet_templates`, `exam_booklets`, test kits, OMR studio layouts). Read/select existing active versions read-only.
  - All other domains (rooms/wayfinding spatial attributes, cycles, canonical Tagudin programs, quotas, requirements, applications, exam sessions, attendance, manual scores, consultations, referrals, messaging, clearance) are open for scoped experimentation.
- **Canonical ISPSC Tagudin Courses Only (No `BSN`):** Never seed or reference `BSN` in active demo/test seeders; use canonical `TagudinUndergraduateCatalog` / `DepartmentSeeder` codes (`BSIT`, `BSEd`, `BSEd-Eng`, `BSEd-Math`, `BEEd`, `BPEd`, `BSBA`, `BSMath`, `BA-EL`, `BA-Psych`, `BASS`, `BSEntrep`, `BPA`).
- **Ready-to-Attempt Boundary:** Never pre-complete a participant's TAM task inside a starter command, and keep **Defense Presenter Scripts** strictly separate from **verbatim neutral Appendix N participant task cards**.
---

## 3. Wave-by-Wave Execution & Feature Integration Matrix

| Wave | Starter Cluster (`demo:stage`) | Core TAM Tasks & Items (Ring 1) | Newer Shipped Features to Align & Verify in Starter + Sprawl (Ring 2) |
|---|---|---|---|
| **Wave 0** | `setup` (`staff-accounts-delegation`) | Setup prerequisites for all 24 tasks | • **Rooms & Wayfinding Compass:** `/setup/rooms` WGS84 `latitude`/`longitude`, `building_name`, `floor_level`, 3:4 WebP `photo_path`, `directions_hint`, public `/api/wayfinding/venues` & floating companion<br/>• **Document Requirements Catalog:** `/setup/requirements` (`document` vs `container` cards)<br/>• **Notice & Document Templates:** `/setup/notifications` & `/communications/policies`<br/>• **Institutional Admin & Staff Directory:** `/staff/personnel`, TA/Setup delegations |
| **Wave 1** | `review` (`application-review` / `student` / `registrar`) | **A1, A2, A3, A4**<br/>**B1, B2, B4**<br/>(`STU-PEOU-01/02/04`, `STU-PU-01..03`, `REG-PU-01/02`, `REG-PEOU-01/03`) | • Real `/apply` submission (`SubmitAdmissionRequest`), Philippine standard address selector, birthdate input<br/>• Applicant Portal status, Notice of Acceptance / Correction notice (`A4`)<br/>• **Unified Two-Pane Messaging Hub (`/applicant/admission-support` & `/staff/inquiries`)** for `A3` office inquiry<br/>• Registrar document checklist verification & bulk accept/dismiss |
| **Wave 2** | `reservation` (`exam-scheduling-attendance` / `guidance` / `student`) | **C1, A5**<br/>(`GUD-PU-06`, `GUD-PEOU-01`, `STU-PU-05`) | • **Exam Scheduling Lifecycle Fixes:** Per-row `...` menu `Open Reservation` ↔ `Close Reservation (Staff Only)`, `Assignment` vs `Status` columns<br/>• Draft `Open for reservation` self-booking → Close Reservation → `Auto-Distribute` remaining seats → `Publish` (Final Roster for Permits & future FB share)<br/>• Waitlist Pool (`WaitlistPool.svelte`) & Direct Assessment |
| **Wave 3** | `conduct` (`exam-scheduling-attendance` / `guidance`) | **C8**<br/>(`GUD-PU-07`, `GUD-PEOU-05`) | • Proctor Station (`/exams/sessions/{id}/monitoring`), single-click `Present`/`Absent`/`Void` attendance<br/>• Manual applicant lookup & Walk-in / Early-traveler accommodation (`AccommodateApplicantExamSession`)<br/>• Automated session-close submission reconciliation (`CloseExamSession`)<br/>• Fix applicant portal projection so QR check-in is not mislabeled as Exam Completed |
| **Wave 4** | `grading` (`scoring-results` / `guidance`) | **C2** + Manual Scoring Progression<br/>(`GUD-PU-05`, `GUD-PEOU-02`) | • **Manual Scoring (`RecordScoresRequest`):** Dual-mode `GradingScoreInput.svelte` (`manual_raw` subtest cards + area scores, `0–100` no-stanine scale) to build real finalized scores for Waves 5–7<br/>• **Explicit Boundary:** `C2` (`GUD-PU-05`) specifically names OMR scoring; test prepared software OMR if available, while keeping physical OMR camera/sheet hardware explicitly marked `EXCLUDED — physical OMR hardware` |
| **Wave 5** | `consultation` (`scoring-results` / `guidance` / `student`) | **C3, C4, C6, C7, A6**<br/>(`GUD-PU-01..03`, `GUD-PEOU-03/04/06`, `STU-PU-04`, `STU-PEOU-03`) | • **Result Release & Batch Printing (`/release`):** Result Sheet Studio templates, PDF generation & batch print receipts<br/>• **Consultation Scheduling (`ConsultationSessions.svelte`):** Same `Assignment` vs `Status` & `Auto-Distribute` lifecycle<br/>• **TabFM Course Match (`C3`) & Dynamic Evidence:** Dynamic grade fields, RIASEC activities, range calibrator, & 5-card unified decision modal (`C6`) |
| **Wave 6** | `program` (`consultation-referral` / `academic-leader` / `guidance`) | **D1, D2, D3, D4, C5**<br/>(`LEAD-PU-01..04`, `LEAD-PEOU-01..04`, `GUD-PU-04`) | • **Academic Leader Workspace:** Own-program quota & headroom (`D1`), candidate list (`D2`), targeted open referral (`D3`), foreign-program `403` isolation<br/>• **Paired Case Messaging (`C5 ↔ D4`):** Same-case internal staff thread opened by Guidance (`C5`) and replied to by PH/Dean (`D4`) |
| **Wave 7** | `enrollment` (`enrollment-verification` / `registrar`) | **B3, B5, B6**<br/>(`REG-PU-03/04`, `REG-PEOU-02/04`) | • **Registrar Enrollment Eligibility Desk (`/registrar/eligibility`):** Scoped eligibility cards, progressive document clearance confirmation, enrollment sheet issuance<br/>• **Audit Log Explorer (`/staff/logs`):** Batch actor resolution, 6-domain taxonomy, 5-tab event diff inspector<br/>• **End-to-End Sentinel Rehearsal:** 1 complete applicant journey from `/apply` through Wave 7 |

---

## 4. Three Mandatory Per-Wave Documentation Deliverables & Publication Gate

Every wave **MUST** produce and integrate three evidence-linked planning/handoff deliverables in `docs/planning/` (without modifying frozen manuscript files or Appendix N/J digests unless separately approved):

### Deliverable 1: `docs/planning/FEATURE-MAP.md` (Formal System Feature & Use-Case Catalog)
- **Schema per Use Case:** `Use Case ID` (reusing canonical IDs from `openspec/changes/action-core-authority-realignment/use-case-audit/`: `IDN`, `SET`, `ADM`, `EXM`, `GRD`, `OMR`, `DOC`, `CON`, `SUP`, `ENR`, `COM`, `IMP`, `XIA`, `OPS`) | `Feature Name` | `Actors / Capability Scope` | `Route / Controller / Action / Query` | `Preconditions` | `Normal Flow` | `Validation / Alternative / Denied Flows` | `Postconditions & Audit/Notice Effects` | `TAM Item Mapping` (or `"Adjacent — Not assessed by TAM"`) | `Evidence Status` (`source-reviewed`, `runtime-observed`, `post-fix-verified`, `blocked/excluded`).

### Deliverable 2: `docs/planning/STAGE-ACTIVITY-DIAGRAMS.md` (Actor-Lane & Lifecycle State Diagrams per Stage)
- **Cross-Role Actor-Lane Flowcharts (Mermaid):** `Applicant ↔ Registrar ↔ Guidance ↔ Academic Leader` (plus `System / Queue` or `Proctor / Admin` where applicable), showing capability/scope gates, `FormRequest` validation branches, transaction commits, and after-commit notifications.
- **Owner-Specific Lifecycle `stateDiagram-v2` Views:** Separate state machines for distinct state owners (e.g., `ExamSession.status` vs `booking_mode` vs `auto_assign_enabled`; attendance vs submission vs score finalization; generated document vs print receipt; consultation decision vs program quota/referral vs Registrar clearance).
- **Post-Fix Evidence Gate:** Canonical diagrams MUST depict **verified post-fix behavior** on the integrated build; any unexercised or blocked branch must be explicitly labeled.

### Deliverable 3: `docs/planning/CAPSTONE-DEMO-AND-PLATE-GUIDE.md` (Live Defense Script + Manuscript Plate Registry)
- **Manuscript Plate & Supplemental Capture Registry (`1440×900` Desktop & `390×844` Mobile):**
  - Maps verified post-fix screenshots to the 15 canonical manuscript slots (`[PLATE 1]` Public Application, `[PLATE 2]` Applicant Portal/Schedule, `[PLATE 3]` Registrar Review, `[PLATE 4]` Exam Session Management, `[PLATE 5]` Roster/Attendance, `[PLATE 6]` OMR Scoring [or explicit hold], `[PLATE 7]` Mark Review, `[PLATE 8]` Scoring/Finalization [noting 0–100 vs legacy stanine caption], `[PLATE 9]` Program Match, `[PLATE 10]` F2F Advising, `[PLATE 11]` Result Artifact, `[PLATE 12]` Academic Leader, `[PLATE 13]` Clearance, `[PLATE 14]` Audit Log Explorer, `[PLATE 15]` Paired Guidance/Academic Thread) plus **Supplemental Engineering Capture IDs** for newer surfaces (Wayfinding Compass, Requirements Catalog, Unified Messaging Hub, Manual Scoring, Institutional Admin).
  - Uses synthetic data only; redacts passwords, access keys, cookies, and tokens.
- **Defense / Demo Presenter Script (Per Scene):**
  - Exact runnable `demo:stage` starter command, actor login switch, **What to Click**, **Expected Visible Result**, **What to Say**, and **Exact Claim Proven** (kept strictly separate from Appendix N's neutral, non-coaching TAM participant task cards).

---

## 5. Reusable Unattended Loop Prompt (Copy-Paste for Loop Execution)

```text
You are the Pure Orchestrator executing the TAM-first NEXIAM verification, demo-pipeline alignment, and feature-discovery plan in `docs/planning/TAM-EXPLORATION-AND-PIPELINE-LOOP-PLAN.md` while keeping the 24 canonical tasks (Appendix N) and 38 TAM questionnaire items (Appendix J) unchanged.

Strict Role Separation (Non-Negotiable):
- Main Agent (You) = Pure Coordinator ONLY: Dispatch waves, route findings/decisions to `reviewer`, merge subagent outputs into the 3 documentation deliverables, and manage wave state/commits. Do NOT run multi-file exploration, code edits, builds, or test suites inline.
- `reviewer` Subagent = Technical Review & Decision Gate: Consult `reviewer` before any novel design choice, lifecycle rule change, policy contradiction, or non-trivial bug-fix architecture. Pass `reviewer`'s verdict into the `task` subagents' contracts (escalate genuine founder/institutional policy holds rather than inventing policy).
- `scout` / `task` / `sonic` Subagents = All Execution & Verification: Use `scout` for parallel read-only discovery, `sonic` for mechanical updates, and `task` subagents for all code edits, `demo:stage` builder alignment, Pest/Vitest/Playwright test runs, Vite builds, and multi-role Chromium screenshot verification.

Loop Procedure (Wave 0 → Wave 7):
1. Work sequentially through Wave 0 → Wave 7. Never stop at a wave boundary while reachable work remains.
2. For each Wave:
   a. Align Stage Starter: Spawn `task`/`scout` subagents to align the wave's `demo:stage` starter builder (reading/asserting/pinning global Setup prerequisites like Rooms/Wayfinding Compass, Document Requirements, and Notice/Result Templates, and creating per-case facts through real FormRequest/Action contracts) so it stops at a READY-TO-ATTEMPT state (never pre-completing the participant's task).
   b. Ring 1 (Core TAM & FormRequests): Delegate `task` subagents using real HTTP cookie-authenticated sessions (`browser.setCookies` so screenshots stay enabled without secret-fill taint and all Laravel auth/CSRF/GF-21 middleware remain active) to execute every mapped TAM task for the wave across Staff and Applicant views, test empty/invalid FormRequest inputs, and capture 1440x900 desktop + 390x844 mobile screenshots.
   c. Ring 2 (Outward Black-Box Sprawl): Delegate `scout`/`task` subagents to explore surrounding menus, 3-dot row actions, modals, filters, and sub-flows on that stage, recording newly discovered features and any bugs/missing validations.
   d. Reviewer Gate & Parallel Fix Pass: Send discovered bugs and lifecycle questions to `reviewer`. Once `reviewer` approves the fix design, fan out parallel `task`/`sonic` subagents (with non-overlapping file ownership) to implement fixes and regression tests, followed by a verification `task` subagent to run Pint, Vite build, Pest/Vitest/Playwright, and post-fix browser re-verification.
   e. Wave Documentation Gate (3 Deliverables): Merge the wave's verified post-fix outputs into:
      1) `docs/planning/FEATURE-MAP.md` (formal use-case tables with canonical IDs & TAM/non-TAM mappings),
      2) `docs/planning/STAGE-ACTIVITY-DIAGRAMS.md` (verified post-fix actor-lane & state diagrams),
      3) `docs/planning/CAPSTONE-DEMO-AND-PLATE-GUIDE.md` (runnable starter commands, defense click/say/prove script, and 1440x900 + 390x844 `[PLATE 1..15]` / supplemental screenshot registry),
      then record granular git commits.
3. Only stop when ALL 12 Hard Completion Criteria in Section 6 of `docs/planning/TAM-EXPLORATION-AND-PIPELINE-LOOP-PLAN.md` are satisfied (or emit an explicit BLOCKED / SAFE PAUSE if an external/founder-only gate is reached after finishing all reachable work).
```

---

## 6. Hard End-Goal Stop Conditions (All 12 Required Before Stopping)

An agent running this loop **MUST NOT yield `COMPLETE`** until all 12 measurable criteria below are met:

1. **Canonical TAM Integrity Preserved:** All `38` TAM item codes/texts and `24` task IDs (`6` Student, `6` Registrar, `8` Guidance, `4` Academic Leader) remain unaltered.
2. **Real Auth & Middleware Active:** Every browser and HTTP check ran with real Laravel sessions, CSRF, `FormRequest` validation, and GF-21 `CapabilityAuthorizer` active (using HTTP login + `browser.setCookies` for screenshot-enabled sessions; zero disabled middleware).
3. **Starter Commands (`demo:stage`) Aligned & Runnable:** Each wave cluster has a working, documented starter recipe that builds prior-stage records with current shipped features (Wayfinding Compass room data, Document Requirements, Templates, Messaging, TabFM) and stops at **Ready-to-Attempt** without pre-manufacturing the participant's task outcome.
4. **Ring-1 Core Coverage Complete:** All reachable tasks among `A1–A6`, `B1–B6`, `C1–C8`, `D1–D4` are verified across both Staff and Applicant roles with `FormRequest` invalid/empty input checks and desktop/mobile screenshots; hardware/physical gates (`C2` physical OMR camera, `A6/C7` physical paper handover, `C3` external model artifact) are honestly recorded in the Exclusion Ledger (never faked).
5. **Three Per-Wave Documentation Deliverables Complete (`Wave Documentation Gate`):** `docs/planning/FEATURE-MAP.md` (canonical use-case tables), `docs/planning/STAGE-ACTIVITY-DIAGRAMS.md` (post-fix actor-lane & state diagrams), and `docs/planning/CAPSTONE-DEMO-AND-PLATE-GUIDE.md` (defense presenter script + inspected `1440×900` / `390×844` `[PLATE 1..15]` and supplemental capture registry) are populated and cross-linked for every completed wave, strictly separated from neutral TAM participant task cards.
6. **Exam Scheduling & Sibling Lifecycle Bugs Fixed:** All 6 Exam Scheduling lifecycle bugs (`Open Reservation` / `Close Reservation` 3-dot actions, `OpenExamSessionReservation` draft guard + `auto_assign_enabled` reset, `bulkBookingMode` Action delegation, `PublishExamSession` final-roster lock, `ApplicantSlotCalendar` / `ReserveExamSlot` draft+capacity guard, `CommitCohortDistribution` auto-assign preservation) and the applicant QR check-in vs. completion projection bug are fixed and regression-tested.
7. **Zero Unresolved Confirmed In-Scope Bugs:** Every confirmed bug found during Ring 1 and Ring 2 across Waves 0–7 is fixed at the root cause with a passing regression test (Pest / Vitest / Playwright).
8. **Cross-Stage Writer/Consumer Consistency:** Any fix to a stage's state or payload is verified against its downstream stage consumer.
9. **Integrated Build & Test Verification Green:** `vendor/bin/pint --dirty`, `npm --prefix system run build`, and the targeted Pest, Vitest, and Playwright suites pass on the integrated code.
10. **End-to-End Pipeline Continuity Sentinel Verified:** At least one applicant record is walked through real HTTP/UI ingress from Stage 1/2 (`/apply`) → Registrar Accept → Exam Scheduling → Monitoring Attendance/Close → Manual Scoring Finalize → Result Release & Consultation Decision → Registrar Eligibility/Clearance without raw DB status forcing.
11. **Granular Git Commits & Handoff Updated:** All code, test, and documentation changes are committed in clean, descriptive granular commits, and `HANDOFF.md` / `FEATURE-MAP.md` are updated with exact recreate commands, logins, and URLs.
12. **Zero Reachable Actionable Work Remaining:** The completion ledger has no unchecked in-scope wave, unapplied `reviewer` verdict, or unverified fix.
