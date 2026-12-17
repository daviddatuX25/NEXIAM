# Design: Admission Lifecycle Four-Phase / Seven-Step Realignment

## Context

NEXIAM needs one canonical map of the admission lifecycle across staff and applicant presentation. The target is a presentation realignment, not a rewrite of domain workflows governed by their owning contracts. The Reviewer Blueprint locks four macro-phases and seven operational steps, with Institutional Governance in a separate top-level Admin Office workspace. Every existing URI, Laravel route name, method, parameter, middleware assignment, capability/tool/model identifier, Jitsi callback, and external configuration remains unchanged. GF-21 `CapabilityAuthorizer` remains the authorization decision authority.

Existing lifecycle projections and the operational lifecycle taxonomy are not interchangeable: current applicant projection records (submitted, review, exam, results, consultation, program choice, and admission clearance) do not constitute the seven operational steps. The presentation must map each step to existing authorized facts without collapsing state owners or fabricating progress. The final phase covers clearance and separately evidenced enrollment-sheet issue only; external university enrollment is outside NEXIAM.

## Goals / Non-Goals

### Goals
- Use one ordered four-phase/seven-step taxonomy throughout lifecycle presentation.
- Keep Admin Office governance separate from the sequential applicant lifecycle.
- Preserve all route and domain identifiers and keep destination authorization independent from navigation grouping.
- Preserve F2F result privacy, the existing online-release policy branch, program-choice alternatives, and the clearance boundary.

### Non-Goals
- Changing admission, examination, scoring, result-release, counseling/advising, program-choice, follow-up, clearance, or sheet-issue domain rules or state ownership.
- Changing any URI, route name, method, parameter, middleware, capability/tool/model identifier, controller ownership, database state, Jitsi callback, or external configuration.
- Treating a phase, step, menu item, or progress indicator as a new authorization decision or business state.
- Adding a fifth lifecycle phase for governance or asserting NEXIAM performs external university registration.

## Decisions

### 1. Canonical phase and step map

| Macro-phase | Step | Canonical presentation | Included work |
|---|---:|---|---|
| **Application** | 1 | **Applications** | Application submission/intake and Registrar review. |
| **Examination** | 2 | **Exam Scheduling** | Examination session scheduling. |
| **Examination** | 3 | **Exam Monitoring** | Exam-day monitoring and conduct. |
| **Examination** | 4 | **Scoring & OMR** | Scoring and Optical Mark Recognition (OMR) presentation. Preserve existing scoring/OMR domain ownership and `/grading` path. |
| **Release of Results** | 5 | **Release Scheduling** | Scheduling for result release. |
| **Release of Results** | 6 | **Day of Release / Encounter** | Release-day encounter, academic advising/counseling, and program-pool/choice confirmation. Supporting print destination is included in this step's context, not counted as a separate step. |
| **Admission Clearance** | 7 | **Clearance & Enrollment** | Admission clearance and separately evidenced physical enrollment-sheet issue/handoff. No university course registration or enlistment. |

The phase headings are the primary grouping level and the numbered steps are the operational sequence. Use the presentation IDs `application`, `exam_scheduling`, `exam_monitoring`, `scoring`, `release_scheduling`, `release_encounter`, and `admission_clearance` in the existing stages presentation contract. These IDs identify presentation nodes only; they do not replace or rename persisted models, actions/tools, route parameters, or domain states.

The existing applicant projection's seven records (submitted, review, exam, results, consultation, program choice, admission clearance) are not the approved seven operational steps. Map each presentation step to existing authorized facts/details. Do not treat simple relabeling as complete realignment, collapse existing state owners, or synthesize state. Result release may precede an advising decision; result release, encounter, advice, program choice, follow-up, clearance, and sheet issue remain separate facts with their existing owners.

Step 4's canonical label includes Scoring & OMR; `/grading` and all scoring/OMR identifiers remain stable. Avoid duplicate navigation entries and duplicate `href` values. A destination may support more than one lifecycle step only where presentation context makes this explicit and does not create a duplicate navigation target.

### 2. Route and authorization compatibility

- Preserve all existing URI paths, Laravel route names, HTTP methods, parameters, middleware assignments, capability identifiers, tool identifiers, model identifiers, Jitsi callbacks, and external configuration. Specifically preserve `/consultation`, `/consultation/sessions`, `/exams/*`, `/grading`, and `/registrar/enrollment-eligibility`; that list is illustrative, not exhaustive.
- Link phase/step presentations to existing destinations; create no path aliases and derive no destination access from phase membership.
- Exam Monitoring remains independently gated by existing scheduling authorization or active proctor duty. The new grouping must not broaden proctor access.
- Protected links and destinations continue to use current server-authored permission projections and GF-21 `CapabilityAuthorizer`. Hiding a link is never authorization.
- Existing domain contracts remain authoritative for actions, state, and disclosure. Presentation does not create or mutate business state.

### 3. Release-of-results encounter and program choice

Step 6 makes the encounter, academic advising, and program pool/choice confirmation discoverable within one lifecycle context while retaining separate actions and ownership. The applicant must be able to confirm a counselor-endorsed choice or deviate into the program pool under the existing rules; neither option is an automatic counselor mutation or unconditional override. Supporting print is visible in the Release of Results context, without an extra step or duplicate destination link.

Result release may precede an advising decision. Grouping release and encounter does not make advice a prerequisite for release or merge their state owners. Booking, advice, choice, follow-up, and result release remain distinct.

For F2F release, result score profiles must not be serialized to the applicant at any point before the in-person encounter. Online result release remains governed by the existing policy branch without alteration. Phase grouping removes neither gate.

### 4. Separate Admin Office governance workspace

Admin Office is a distinct top-level workspace alongside—not within—the four sequential lifecycle phases. Its named areas are Cycles, Personnel & Delegations, Policies, AI Governance, and System Audits. This grouping does not grant capabilities, expand administrative scope, or relocate functions contrary to existing authorization contracts. Each destination retains existing GF-21 authorization and scoped projections.

### 5. Admission-clearance endpoint wording

Use **Admission Clearance** for Phase 4 and **Clearance & Enrollment** for Step 7. Explain that the step covers document verification, admission-clearance confirmation, and separate evidence of physical enrollment-sheet issue. Do not imply university registration, course registration, tuition/payment completion, or SIS matriculation. Sheet issue is not evidence of external registration.

### 6. Presentation reuse and legacy fidelity

Preserve existing user journeys, staff vocabulary, routes, and useful tools. Realign grouping/context only unless an approved owner contract explicitly authorizes behavior change. Before changing any legacy-backed page shape, inspect its matching legacy page/controller and document the disposition and complete trace required by `docs/project-context.md` §3. This design does not claim that audit has been completed or authorize invented layouts.

## Risks / Trade-offs

- Phase labels could imply new gates or state. Mitigation: labels/progress remain descriptive; existing domain contracts own state and action eligibility.
- New grouping could conceal access or broaden proctor access. Mitigation: preserve all identifiers and server-authored capability projections; assert exact scope and avoid duplicate links.
- “Enrollment” could imply external registration. Mitigation: state that only clearance and separate sheet handoff are represented.
- Combining release-day encounter and choice could imply online score exposure or advice-gated release. Mitigation: preserve F2F non-serialization, the existing online policy branch, and separate release/advice states.

## Ownership Boundary

This change owns canonical lifecycle taxonomy and its presentation contract only. It does not supersede `admission-clearance-boundary-and-workflow-cohesion`, consultation/navigation owners, examination/scoring/release owners, or GF-21 authorization contracts. Stop and obtain the appropriate separately approved owner change if implementation requires changing their domain rules or identifiers.

## Bounded staff navigation collapse amendment

The server-authored staff navigation keeps Dashboard and all authorized operational links visible. Only Governance, Communications & Support, and More Functions become independent collapsible sections; stable keys and server-provided default flags are presentation metadata, never authorization. All existing section/item labels, route destinations, and GF-21 capability gates remain unchanged. Operational sections—including dean My Programs, Program Head assigned programs, Registrar Applications and Admission Clearance, and authorized Examination/Release of Results links—are not moved into collapsed groups.

### Legacy-to-target trace

- **Legacy source:** `legacy_codebase/application/resources/js/Layouts/AuthenticatedLayout.svelte`, especially `navSections` (lines 65–90), active matching (97–122), and sidebar rendering (156–213). Legacy Dashboard was standalone; authorized links were rendered as labelled groups; only the legacy System group used a collapsible heading, initially expanded; destination links closed the mobile sidebar.
- **Observed actor/scope:** legacy role filtering is historical UI evidence only. Greenfield visibility continues to use `StaffNavigationBuilder` and GF-21 `CapabilityAuthorizer`; program and proctor duty scope remain server-authored. Collapse metadata does not grant, revoke, or establish access.
- **States:** default collapsed for Communications & Support and More Functions; Governance defaults collapsed except for Institutional Admin. Saved preferences are per existing `auth.user.id` plus `auth.staff_inactivity_generation`; a new account or login starts from defaults. Initial direct entry and each new pathname entry expand the active collapsible section, including entry to another destination in the same section; the user can manually collapse it until the next pathname entry. Other section choices persist through refresh. Storage failure or corrupt data falls back to defaults. Collapsed links remain in a hidden controlled region and cannot receive focus; the heading retains a current-section indicator. Communications shows the existing Messages badge on the heading only while collapsed and on the Messages link only while expanded.
- **Disposition:** preserve the legacy direct-link shell, labels, and destination-close behavior; extend the existing authorized grouping with independent disclosure affordances. No application route/controller/action/query, domain state, transaction, idempotency, audit, authorization, or recovery rule changes.
- **FR/BR and page contract:** this is a bounded presentation refinement of the existing GF-22 server-authored staff-navigation contract, not a new capability or business requirement. The page is `StaffLayout.svelte`; its section disclosure button uses `aria-expanded`/`aria-controls`, visible keyboard focus, and does not close the mobile drawer. Only destination links close the drawer. The existing single-active-link resolver remains authoritative for current destination highlighting.
- **Evidence target:** focused frontend state tests cover defaults, persistence across refresh, actor/login separation, active-section reveal/manual collapse, and malformed or unavailable identity/preferences. Parent integration verification covers the compiled staff shell and badge/drawer behavior; no shared-database action is required.
