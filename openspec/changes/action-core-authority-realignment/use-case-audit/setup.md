# SET: Institutional setup and reference governance

## 1. Scope, owner, and evidence

This is an inventory-only audit under `action-core-authority-realignment`; that change owns the cross-domain ledger and sequencing, not setup implementation authority. The setup domain has **44 assigned route entries** in `setup-routes.json`. All route IDs map to eleven use cases, including six redirect adapters whose destination workflows remain specialist-owned. A complete route map does not mean all system behavior or possible inputs were proved.

**Target owners and authority.** `SetupDashboardController` reads `ComputeSetupReadinessQuery`; it does not approve or activate an institutional launch. `HasSetupCapabilities` centralizes the Registrar institutional setup gate as `registrar.setup.manage`; the catalog comment names Registrar + Guidance shared access (D-087). `SeatingArrangementController` instead authorizes with the Guidance exam-session management capability set. GF-21 `CapabilityAuthorizer` is decision authority, not role helper labels. Academic cycle/window lifecycle Actions live in `system/app/Setup/Actions/`; room/seating writes live in `system/app/Foundation/Actions/`. Application setup routes generally show only `web,auth` middleware in the captured route snapshot, so the controller/FormRequest/final Action gates are material to access control.

**Inspected target sources:**

- Routes/snapshot: `openspec/changes/action-core-authority-realignment/use-case-audit/setup-routes.json`; OMR and legacy alias route adapters: `system/routes/web.php:1001,1025-1026,1180-1191`.
- Readiness and capability entry points: `system/app/Http/Controllers/Setup/SetupDashboardController.php:32-55`; `system/app/Setup/Queries/ComputeSetupReadinessQuery.php:40-160,244-302`; `system/app/Http/Controllers/Setup/Concerns/HasSetupCapabilities.php:21-47`.
- Cycle and window: `system/app/Http/Controllers/Setup/AcademicCycleController.php:28-134`; `system/app/Setup/Actions/CreateAcademicCycle.php:22-83`; `ActivateAcademicCycle.php:18-54`; `UpdateAcademicCycle.php:21-86`; `DeactivateAcademicCycle.php:18-46`; `system/app/Http/Controllers/Setup/ApplicationWindowController.php:20-30`; `system/app/Setup/Actions/StoreApplicationWindow.php:23-94`.
- Privacy, intake fields and requirements: `system/app/Http/Controllers/Setup/PrivacyPolicyController.php:23-59`; `system/app/Setup/Actions/PublishPrivacyPolicy.php:20-90`; `IntakeGradeFieldController.php:25-81`; `IntakeRequirementController.php:22-97`; `IntakeFieldPolicyController.php:28-153`; FormRequests cited in `setup.json`.
- Rooms/seating: `system/app/Http/Controllers/Setup/RoomController.php:27-228`; `system/app/Http/Controllers/Setup/SeatingArrangementController.php:26-321`; Foundation Actions and request validators cited in `setup.json`.
- Existing exact test source reviewed (not run): `system/tests/Feature/Setup/SetupHubTest.php:18-143`; `SetupFoundationAuthorityTest.php:27-59`; `IntakeFieldPolicyTest.php:42-147`; `SpaceKindAndIntakeRequirementsTest.php:35-100`; `RoomSeatingProfileTest.php:36-181`; `SetupRouteBindingTest.php:15-40`.
- Product/legacy authority reviewed: `docs/GREENFIELD-MASTER-REFERENCE.md:168-183`; `docs/project-context.md:175-177`; `docs/legacy-reference/03-legacy-to-greenfield-crosswalk.md:7-25`; legacy `legacy_codebase/application/app/Http/Controllers/Admin/AcademicYearController.php`; legacy `RoomController.php`; legacy `resources/js/Pages/Admin/Setup/Index.svelte`.

**Legacy disposition.** Preserve the known staff affordances: readiness hub and checklist, list-first academic year management with separate create/edit and explicit activation, searchable room list with separate create/edit, recognizable Academic Year/Semester terminology, and visible policy/catalog configuration. Rewrite authorization, institution scoping, state transitions, transaction/concurrency/audit behavior under current GF contracts. Master reference explicitly calls legacy readiness semantics important but target disposition historically unverified; current target computes readiness, yet target completeness/operational semantics still need stakeholder confirmation. Legacy room source includes soft-delete/destroy/restore behavior that is not in this assigned route set; do not imply greenfield retains it. Legacy shape references are evidence, not target authority. This audit did not fully inspect legacy controller/page bodies, so exact parity and edge branches are **UNVERIFIED**.

### Readiness is not operational proof

The readiness hub is a configuration/readiness projection with capability-specific destinations. It can report configured prerequisites; it does not prove that a physical room is available, an applicant can successfully submit, an exam can be safely published, a privacy-consent receipt is correctly captured, an external provider is ready, or staff have performed the work. The reviewed cycle and room counters are not visibly constrained to `Institution::current()` despite institutional context, so multi-institution readiness isolation remains uncertain. Example: the master checkpoint documents OMR software-path successes alongside missing physical/device and institutional corpus proof. Keep such evidence separate. The readiness query is not a universal launch preflight unless an owning contract explicitly makes it one.

## 2. Use-case cards

### UC-SET-001: Inspect institutional readiness hub

- **Actor/scope:** signed-in staff possessing at least one destination capability: institutional setup, assessment catalog, quota, knowledge management/approval, or consultation planning. The hub denies when none apply. Each destination retains its own gate. This is not a global Setup grant.
- **Trigger/prerequisites:** GET `/setup`; dashboard obtains capability flags and `ComputeSetupReadinessQuery` result.
- **Normal/state:** display ready page with grouped category checks and authorized destination links. A failing readiness item means incomplete configuration check, not failed operation. Hub test asserts no duplicate readiness destinations and tests permission distinctions.
- **Denied/error/empty/stale:** no qualifying capability returns 403; exact unexpected readiness dependency failure behavior and empty-state behavior were not inspected. No mutating state or freshness/version token is visible on this read.
- **Final owner/transaction/audit:** `ComputeSetupReadinessQuery` owns read projection; no setup write transaction/audit. Query dependencies not fully reviewed.
- **Evidence:** controller and tests cited above. `SetupHubTest` explicitly checks setup route grouping/links, TA-only distinction, roles with shared capability, and denial without allowed capabilities.
- **Gap:** legacy readiness distinguished critical/important/optional checks, progress bars, and first failing category expansion. Master says target disposition required. Current target computes categories/checks, but readiness completeness and tenant scoping remain unverified; it must not be described as exhaustive operational proof.

### UC-SET-002: Create, edit, activate, or deactivate academic cycle

 - **Actor/capability/scope:** staff with `registrar.setup.manage`; D-087 describes Registrar and Guidance shared institutional setup. Create assigns current institution, but cycles listing is not filtered by current institution and edit/update/activate/deactivate routes do not visibly assert the bound cycle's institution. Do not assume current-institution scope is enforced for those bound resources.
- **Trigger/prerequisites:** list `/setup/cycles`; create page `/setup/cycles/create`; POST create; edit page `/setup/cycles/{cycle}/edit`; PUT changes; explicit activate/deactivate actions.
 - **Normal/state:** cycle starts inactive. Creation rejects an existing same cycle institution + school-year + semester pair, normalizes fields, and may create a draft window when dates were supplied. List displays active status and application-window label. Activation transaction locks the cycle's institution and target cycle, deactivates any other active cycle in that institution, marks selected cycle active, publishes its primary window and closes other published windows on that cycle, then audits. Deactivation locks cycle, rejects already-inactive state, sets inactive, closes its published windows, and audits transactionally. Update and audit owner are `UpdateAcademicCycle`.
- **Alternate/denied/error/stale/concurrent:** validation duplicate/date errors are possible at create/update request/action boundaries; missing model binding yields framework not-found. Setup capability denied 403. Transaction lock serializes activation writes; source test proves singleton invariant and activation audit for sequential execution, not concurrent HTTP races or stale browser intents. No explicit expected cycle revision is present on activate/deactivate routes.
 - **Cross-domain impact:** active cycle/window is an admission submission prerequisite and intake field policy scope. Cycle activation is configuration, not proof of readiness. The cycle controller's incomplete current-institution filtering is a scope handoff requiring domain/authorization review.
- **Final owner/audit:** `CreateAcademicCycle`, `UpdateAcademicCycle`, `ActivateAcademicCycle`, `DeactivateAcademicCycle`; activation locks institution then cycle, transition and audit share transaction. Handler redirects to list and flashes success, which is command result only.
- **Evidence:** `SetupFoundationAuthorityTest.php:27-59` tests singleton active cycle, primary window publication, audit, and deactivation; `SetupRouteBindingTest.php` maps handlers. No tests run.
- **Gap:** earlier recovery-plan findings about active/same-cycle/published/effective-window admission eligibility are historical, not current findings. The scoped public-intake repair and UC-ADM-002 now describe a fresh locked submit predicate. Cycle activation alone still does not demonstrate the complete applicant submission, scope, or delivery journey.

### UC-SET-003: Create or update an application window

 - **Actor/scope:** `registrar.setup.manage`; FormRequest requires a valid cycle ID. Action locks the selected cycle and rejects it if its institution differs from `Institution::current()`.
- **Trigger/prerequisites:** POST `/setup/windows` uses cycle ID, window code/name/timestamps/status. There is no distinct window list/edit/activate route in this assigned inventory.
 - **Normal/state:** Action locks cycle and matching `(cycle, normalized-code)` window; validates close strictly after open and dates inside cycle range; then upserts. Window may be draft, published, or closed. Audit records resulting window ID/code/status in same DB transaction. Cycle activation may publish primary and close siblings as described by cycle Action.
- **Alternate/denied/error/stale/retry:** wrong-institution cycle and invalid bounds produce validation errors; setup capability denied 403. There is no explicit optimistic version token. Upsert by code makes repeated requests converge on the matching record, but no idempotency receipt or stale/concurrent test was established.
- **Cross-domain impact:** Admissions uses active cycle + eligible published window and temporal validity; operational time transitions are not proved from this route.
- **Owner/evidence:** `StoreApplicationWindow`; `SetupFoundationAuthorityTest.php` window assertions; tests not run.
- **Gap:** scheduled transitions, applicant submission guard, and exact HTTP validation/render states require the Admissions handoff. Do not use readiness as operational schedule proof.

### UC-SET-004: Publish or activate a privacy policy

- **Actor/capability/scope:** `registrar.setup.manage`; target `PrivacyPolicy` data shown by this controller has no visible institution FK or current-institution filter, so system-global versus institution-specific scope is unresolved.
- **Trigger/prerequisites:** GET list `/setup/privacy`; POST a new policy; POST existing `/setup/privacy/{policy}/activate`.
- **Normal/state:** new save locks policy rows, deactivates existing active policy, creates the new active policy, computes/verifies content revision hash and optional expected revision, then records audit in transaction. Activate-existing locks policy set and target, makes it active singleton and audits. List includes title, content, active state. No delete/deactivate route is assigned.
- **Alternate/denied/error/stale/concurrent:** request validation/expected-revision mismatch fails; capability denied 403; route-bound missing policy not-found. Locks serialize the singleton transition. Current policy updates produce immutable new record on store path; activation reuses an existing row. Concurrent race behavior is not runtime-tested.
- **Cross-domain impact:** applicants must be shown and consent to the full active policy; consent must bind the exact viewed revision per D-086. Setup publication is not proof consent or retention behavior is correct.
- **Owner/evidence:** `PublishPrivacyPolicy`; target tests include policy/activation audit assertions and readiness false with no active policy. No tests run.
- **Gap:** institution-owner decision, applicant revision receipt/stale consent/reconsent, historical retention, and downstream deployment are outside inspected controller. Privacy data requires the Admissions owner contract.

### UC-SET-005: Maintain intake grade-field catalog

- **Actor/capability/scope:** institutional setup capability; list/create attach to current institution.
- **Trigger/prerequisites:** GET catalog, POST field, PUT field. No separate create/edit/activate route; active/required flags belong to payload.
- **Normal/state:** current institution's fields are sorted by `sort_order`. Create uppercases code, assigns required/active defaults, default min/max 0/100, and records audit; update writes validated attributes and audits. Toggle is through update.
- **Alternate/denied/error/stale/concurrent:** form validation is in separate Store/Update FormRequests; exact constraints/branches require source/request review. Setup gate denies unauthorized actor. No optimistic version token or stale-write test found in reviewed evidence.
- **Cross-domain impact:** project context D-086 says admissions collects digital grade values from this catalog; hard-copy Form 138/TOR remains a Registrar requirement. Deactivation/edit effects on existing grade values are not established here.
- **Owner/evidence:** `IntakeGradeFieldController`; feature coverage resides in `SpaceKindAndIntakeRequirementsTest` and route binding tests; no tests run.
- **Gap:** update handler has no visible `requireCurrentInstitution` guard unlike requirement and room paths. Request rules may constrain binding but this was not inspected; flag cross-institution binding as unresolved, not as proven vulnerability. Catalog effect on historical values is an Admissions handoff.

### UC-SET-006: Create or edit intake requirement

- **Actor/capability/scope:** `registrar.setup.manage`; data is filtered by current institution. Update compares requirement's `institution_id` against current institution and returns 404 if mismatched.
- **Trigger/prerequisites:** list `/setup/requirements`; POST creates; PUT updates. No dedicated create/edit/activation routes in assigned inventory.
- **Normal/state:** list provides track options All/Freshman/Transferee/ALS and item kind Document/Container. Create lowercases code, defaults sort order 100, mandatory/active true, and audits; update writes validated request values and audits. Active state is a catalog attribute.
- **Alternate/denied/error/stale/concurrent:** invalid request rejected by FormRequest; foreign-institution update is hidden as 404; no explicit version/lock against stale writes inspected. Unauthorized 403.
- **Cross-domain impact:** Admissions renders requirement checklist by applicant track and handles document evidence/completion; setup values alone do not prove institutional receipt or applicant eligibility.
- **Owner/evidence:** `IntakeRequirementController`; `SpaceKindAndIntakeRequirementsTest` and route binding test cover relevant areas; no test execution.
- **Gap:** no separate activation endpoint, so UI's exact update toggling and applicant-side effects are not proven by setup controller inspection.

### UC-SET-007: Revise cycle intake-field policy / Guidance delegation

- **Actor/capability/scope:** `registrar.setup.manage`. GET selects a query-specified institution-owned cycle, otherwise active then latest; selected foreign/missing cycle silently falls through to latest rather than a clear not-found result.
- **Trigger/prerequisites:** GET `/setup/intake-fields` lists cycle-specific policy; PUT changes policy levels; PUT `/setup/cycles/{cycle}/guidance-delegation` toggles one cycle-level boolean.
- **Normal/state:** registry can seed initial policy rows on GET; displays version, grouped field values and system-mandatory floor. Policy update maps requested field keys/requirement levels into registry `updateRevision`, returns new policy version and audit. Delegation handler validates boolean, locks owned cycle, updates the property and audit inside a transaction.
- **Alternate/denied/error/stale/concurrent:** locked mandatory fields below system floor are rejected per `IntakeFieldPolicyTest`. Bad/foreign cycle policy update is request/owned lookup failure. Delegation serializes cycle writes but has no expected version; a last-write-wins concurrent setting is possible, not tested. Capability denial 403.
- **Cross-domain impact:** applicant form behavior consumes versioned cycle policy. Delegation allows Guidance all-in-one intake; it does not itself grant arbitrary institutional catalog capability.
- **Owner/evidence:** `IntakeFieldPolicyController` + `IntakeFieldPolicyRegistry`; test asserts defaults seed mandatory floor, floor refusal, configurable revision versioning. No tests run.
- **Gap:** read-side seed has write effects; exact duplicate/replay/concurrency semantics, downstream policy version pinning, and every consumer require Admissions review.

### UC-SET-008: Maintain rooms, venues, and service points

- **Actor/capability/scope:** institutional setup capability. Listing/search/kind counts, detail, and edit are scoped to current institution; create assigns current institution. Detail/edit/update/activate/deactivate enforce same-institution ownership (404 for foreign resource).
- **Trigger/prerequisites:** GET `/setup/rooms` with search/kind/pagination; separate `/create`; create, detail, edit, update, activate, deactivate.
- **Normal/state:** room catalog distinguishes exam/testing room, assembly venue, and service point. List reports active arrangements and filter counts. Room create/update uses domain Action and audit. Activation reuses `UpdateRoom` with `is_active=true`; deactivation uses dedicated Action. Detail shows active applicable arrangements compatible with room capacity and selected/all-room availability. Reference `capacity` is a configured limit, not verified occupancy.
- **Alternate/denied/error/stale/concurrent:** empty listing returns empty page state. Validation handled in Store/Update requests; unauthorized actor 403, foreign IDs 404. Deactivation invariant, existing session impact, and concurrent behavior depend on Action and exact test, not fully inspected.
- **Cross-domain impact:** Exam Scheduling consumes exam room active/capacity; Assembly Venue is an intended later release/counselling location; service point is reference location. Setup never attests physical inspection, access/safety, actual chairs, or occupancy.
- **Owner/evidence:** `RoomController` and Foundation Actions. `SpaceKindAndIntakeRequirementsTest`, `RoomSeatingProfileTest`, `SetupRouteBindingTest`; no tests run.
- **Legacy disposition:** preserve list → separate create/edit and recognizable room fields, rewrite permission, institution isolation, state/concurrency. Legacy controller also has destroy/restore behavior not included in this route denominator; no parity claim for those.

### UC-SET-009: Set institution seating mode

- **Actor/capability/scope:** `registrar.setup.manage`, current Institution.
- **Trigger/prerequisites:** POST `/setup/rooms/seating-policy` with required boolean.
- **Normal/state:** updates institutional `enable_seating_arrangements`; records `setup.seating_policy_updated`; returns enabled/disabled message. False means simple room-capacity mode, not evidence that seating arrangements have been physically checked.
- **Alternate/denied/error/stale/concurrent:** invalid/missing boolean is framework validation response; no explicit concurrency token. Capability denial 403. The inspected controller calls update and audit sequentially rather than showing a wrapping transaction, so atomic failure semantics are unproven.
- **Cross-domain impact:** Exam assignment/material manifest behavior must obey institutional mode under examination owner. Do not infer that old session seating snapshots mutate when mode changes.
- **Evidence/gap:** `RoomController.php:199-222`; seating profile tests provide relevant domain coverage but no exact observed toggle assertions in this audit; no tests run.

### UC-SET-010: Maintain reusable seating arrangements and assign room default

- **Actor/capability/scope:** arrangement management uses `CapabilityCatalog::examSessionManagementCapabilities()` (guidance exam scheduling capability set), not the Registrar setup gate. The default arrangement endpoint sits on RoomController and requires the setup capability; Action eligibility verifies compatibility. Arrangement records are reusable reference patterns applied to exam rooms.
- **Trigger/prerequisites:** arrangement list/search; separate create/edit pages; create/update/activate/deactivate; room detail may set/clear default using R0458. Form carries rows, columns, pattern, availability mode, room links, activation state, and `lock_version`.
- **Normal/state:** arrangement preview derives desk count/row-major placements and pattern. Index shows room count/default assignment counts. Form projections show referenced sessions and material snapshot counts. `SaveSeatingArrangement` owns writes, version checks, validation and conflict outcomes; controller returns `page_state=conflict` for ValidationException/RuntimeException, otherwise redirects/status. Toggle sends existing arrangement data plus submitted version. Default selection validates candidate by capacity/availability/active status through eligibility Action. Published material snapshots are references, not rewritten merely because reusable setup changes.
- **Alternate/denied/error/stale/concurrent:** empty list state; 403 without management capability; request validation; stale `lock_version` or domain runtime conflict returned with errors/conflict state. Arrangement route controller does not show institution check for the arrangement itself, so Action/room link scope owns this critical guard and requires scrutiny. Room default uses current-institution room filter, candidate find and eligibility. No runtime race test performed.
- **Cross-domain impact:** examination session scheduling/publication consumes seating configuration and material/seat manifest. A valid configuration or snapshot count is not an operational proof of correct printed seating or live venue.
- **Owner/evidence:** `SeatingArrangementController`, `SaveSeatingArrangement`, `SeatingArrangementEligibility`, and `SetRoomDefaultSeatingArrangement`; tests in `RoomSeatingProfileTest` check save/audit/derived desks and relevant Action behavior. No tests run. `SetupRouteBindingTest` asserts handler assignment.

## 3. Assigned route-to-use-case coverage

All 44 fixed route IDs appear in `setup.json` exactly once. The table below preserves adapter distinctions while grouping equivalent behavior. `source_reviewed` means relevant handler and final owner branches were inspected to the extent named above; it is not runtime proof. Six specialist routes are explicitly excluded and routed to owner audits.

| Route ID | Route / operation | Use case | Classification and reason |
|---|---|---|---|
| R0223 | setup.index | UC-SET-001 | source_reviewed, hub capability branches/readiness projection |
| R0257 | setup.cycles | UC-SET-002 | source_reviewed, cycle list |
| R0258 | setup.cycles.store | UC-SET-002 | source_reviewed, create Action |
| R0259 | setup.cycles.create | UC-SET-002 | source_reviewed, create page |
| R0260 | setup.cycles.update | UC-SET-002 | source_reviewed, update Action |
| R0261 | setup.cycles.activate | UC-SET-002 | source_reviewed, lock/singleton/window transition |
| R0262 | setup.cycles.deactivate | UC-SET-002 | source_reviewed, deactivation Action |
| R0263 | setup.cycles.edit | UC-SET-002 | source_reviewed, edit projection |
| R0264 | setup.cycles.guidance-delegation | UC-SET-007 | source_reviewed, owned cycle lock + audit |
| R0307 | setup.grades | UC-SET-005 | source_reviewed, scoped list |
| R0308 | setup.grades.store | UC-SET-005 | source_reviewed, create/audit |
| R0309 | setup.grades.update | UC-SET-005 | source_reviewed, update; institution check gap |
| R0310 | setup.intake-fields | UC-SET-007 | source_reviewed, cycle selection and policy seed/projection |
| R0311 | setup.intake-fields.update | UC-SET-007 | source_reviewed, revision Action/service |
| R0336 | setup.omr.index | UC-SET-011 | source_reviewed, GET redirect `/setup/omr` → `/setup/exam-materials` |
| R0337 | setup.omr.booklets | UC-SET-011 | source_reviewed, capability-guarded redirect to booklet index |
| R0338 | setup.omr.booklets.create | UC-SET-011 | source_reviewed, capability-guarded legacy-create redirect |
| R0339 | setup.omr.booklets.show | UC-SET-011 | source_reviewed, capability-guarded legacy-detail redirect |
| R0343 | setup.omr.pairs | UC-SET-011 | source_reviewed, capability-guarded redirect to exam-materials |
| R0348 | setup.omr.templates.canonical | UC-SET-011 | source_reviewed, capability-guarded redirect to canonical answer-sheet authoring |
| R0408 | setup.privacy | UC-SET-004 | source_reviewed, policy catalog |
| R0409 | setup.privacy.store | UC-SET-004 | source_reviewed, publish new revision |
| R0410 | setup.privacy.activate | UC-SET-004 | source_reviewed, activate existing revision |
| R0433 | setup.requirements | UC-SET-006 | source_reviewed, institution-scoped catalog |
| R0434 | setup.requirements.store | UC-SET-006 | source_reviewed, create/audit |
| R0435 | setup.requirements.update | UC-SET-006 | source_reviewed, ownership check/update |
| R0450 | setup.rooms | UC-SET-008 | source_reviewed, paginated/search list |
| R0451 | setup.rooms.store | UC-SET-008 | source_reviewed, create Action |
| R0452 | setup.rooms.create | UC-SET-008 | source_reviewed, separate create page |
| R0453 | setup.rooms.seating-policy | UC-SET-009 | source_reviewed, institutional policy mutation |
| R0454 | setup.rooms.show | UC-SET-008 | source_reviewed, ownership and compatible arrangements |
| R0455 | setup.rooms.update | UC-SET-008 | source_reviewed, ownership/update Action |
| R0456 | setup.rooms.activate | UC-SET-008 | source_reviewed, ownership + update Action |
| R0457 | setup.rooms.deactivate | UC-SET-008 | source_reviewed, ownership + deactivate Action |
| R0458 | setup.rooms.default-seating-arrangement | UC-SET-010 | source_reviewed, room default assignment |
| R0459 | setup.rooms.edit | UC-SET-008 | source_reviewed, edit projection and institution scope |
| R0460 | setup.seating-arrangements.index | UC-SET-010 | source_reviewed, arrangement list |
| R0461 | setup.seating-arrangements.store | UC-SET-010 | source_reviewed, save Action/conflict branch |
| R0462 | setup.seating-arrangements.create | UC-SET-010 | source_reviewed, separate form/preview |
| R0463 | setup.seating-arrangements.update | UC-SET-010 | source_reviewed, save Action/stale conflict branch |
| R0464 | setup.seating-arrangements.activate | UC-SET-010 | source_reviewed, version-checked toggle |
| R0465 | setup.seating-arrangements.deactivate | UC-SET-010 | source_reviewed, version-checked toggle |
| R0466 | setup.seating-arrangements.edit | UC-SET-010 | source_reviewed, edit/reference projection |
| R0467 | setup.windows.store | UC-SET-003 | source_reviewed, cycle-locked window upsert |

`R0336-R0348` denotes only the assigned compatibility IDs, not a route range. Each adapter is individually mapped above and in `setup.json`; destination actions, policies and workflow branches remain with OMR or examination/exam-material owners. The complete OMR surface is separately audited as 108 routes.

## 4. Non-HTTP entrypoints and limits

| Entry | Source | Observed relationship | Scope limit |
|---|---|---|---|
| Setup readiness query | `system/app/Setup/Queries/ComputeSetupReadinessQuery.php` | Readiness hub projection (UC-SET-001). | Reviewed query as a declared setup projection; not every dependency/caller or operational outcome traced. |
| Cycle intake policy registry seed-on-read | `system/app/Setup/Services/IntakeFieldPolicyRegistry.php` | GET policy projection may initialize cycle-specific policy records (UC-SET-007). | Bootstrap/seed callers, all policy readers and scheduled jobs not exhaustively discovered. |

No scheduled/CLI transition or callback was established in the inspected source. This is not a claim none exists: background window transitions and every non-HTTP caller remain explicit search boundaries for integration. Do not execute seeders, commands, workers or database resets as part of this audit.

## 5. Cross-domain handoffs and unresolved contracts

| Setup use case | Recipient | Handoff | Unresolved |
|---|---|---|---|
| UC-SET-003, cycle/window | admissions | Current cycle and eligible window determine submission availability. | Recovery plan explicitly flags missing active/same-cycle/published/effective-window guard in submission Action. Admissions owns that decision and applicant outcome. |
| UC-SET-004 privacy | admissions | Applicant must see full policy and consent to exact current revision. | Policy owner scope, exact revision consent receipt, stale-consent refusal and retention remain unverified. D-086 (`docs/greenfield-foundation/decisions/D-086-intake-grades-and-privacy-consent.md`) is requirements authority. |
| UC-SET-005 grades | admissions | Configured active intake grade field informs application capture. | Historical data impact on field update/deactivation and exact values/validation not inspected. |
| UC-SET-006 requirements | admissions / registrar | Requirement type/track catalog drives application checklist; hard copy documents remain Registrar-verifiable. | Upload, verification and completion are not established by setup catalog. |
| UC-SET-007 field policy/delegation | admissions | Cycle-level policy revision determines form fields; delegation setting allows Guidance one-all-in-one-intake option. | Consumer version pinning and exact permission delegation semantics require owner review. |
| UC-SET-008 room/venue | examination and consultation/release | Rooms affect exam placement; assembly venues may be used by onsite workflows. | No physical capacity proof, occupancy, accessibility/inspection or current assignment effects from this setup surface. |
| UC-SET-010 seating | examination | Reusable patterns feed session-level assignments and material snapshot manifest. | Which current configurations may alter draft/published sessions and readiness equality is owned by examination/material-routing. |
| UC-SET-001 readiness | OMR, documents, other setup domains | Hub links to independently governed configure surfaces. | Link visibility/completeness does not certify OMR physical qualification or document generation readiness. OMR evidence includes outstanding physical/device proof in master checkpoint. |
| UC-SET-011 redirect adapters | OMR and examination/exam-material | Six assigned compatibility endpoints redirect `/setup/omr` or legacy booklet/pairs/canonical URLs to specialist destinations. | Adapter and route guards reviewed; destination actions, permissions, operational OMR workflows and physical proof are not part of this setup route audit. |

## 6. Actor-lane activity diagrams

### Cycle setup and activation

Source-derived branches are configuration and Action outcomes only. No lane implies that all configuration is ready or that applicant operations were verified.

```mermaid
flowchart TD
  subgraph Staff[Registrar or Guidance setup actor]
    A([Entry: open academic cycles]) --> B{registrar.setup.manage allowed?}
    B -- no --> D([Denied: 403])
    B -- yes --> C[Review cycles and active/window labels]
    C --> E{Create or edit?}
    E -- create --> F[Submit school year, semester, optional dates]
    E -- edit --> G[Open cycle edit and submit changes]
    F --> H
    G --> I
  end
  subgraph Setup[Setup controller and Actions]
    H{Duplicate institution/year/semester?} -- yes --> J([Validation error])
    H -- no --> K[Create inactive cycle; optional draft window; audit transaction]
    K --> X
    I[UpdateAcademicCycle validates/mutates and audits]
    I --> X
    X{Activate or deactivate?} -- no --> Y([Exit: saved configuration])
    X -- activate --> L[Lock institution then cycle]
    L --> M[Deactivate other active cycles; activate target]
    M --> N{Primary window exists?}
    N -- yes --> O[Close other published cycle windows; publish primary]
    N -- no --> P[Leave window publication unchanged]
    O --> Q[Record activation audit in transaction]
    P --> Q
    Q --> R([Exit: active cycle configuration])
    X -- deactivate --> S[Invoke DeactivateAcademicCycle and audit]
    S --> T([Exit: inactive cycle configuration])
  end
  subgraph Consumer[Admissions owner, outside setup operation]
    R -. configuration handoff only .-> U[Admission Action must freshly check cycle/window/time]
    U --> V{Current published effective window?}
    V -- no --> W([Submission denied or unavailable; exact consumer outcome unverified here])
    V -- yes --> Z([Consumer can evaluate remaining admission prerequisites])
  end
```

The downstream branch is a handoff, not a claim that setup activation invokes admissions or establishes a valid submission. The recovery plan records an admission Action eligibility gap, so the actor-lane branch is explicitly not verified by setup tests.

### Room and seating configuration

```mermaid
flowchart TD
  subgraph Staff[Registrar setup / Guidance exam scheduler]
    A([Entry: rooms list]) --> B{registrar.setup.manage allowed?}
    B -- no --> D([Denied: 403])
    B -- yes --> C[Search/filter institution rooms]
    C --> E{Create, edit, activate, deactivate, or inspect?}
    E -- create --> F[Choose exam room, assembly venue, or service point]
    E -- edit/status --> G[Open room edit or status operation]
    E -- inspect --> H[Open room detail and compatible arrangement choices]
    F --> I
    G --> I
  end
  subgraph Setup[Institutional room Action]
    I{Resource belongs to current institution?} -- no --> J([Not found: 404])
    I -- yes --> K[Validate fields and save/audit room configuration]
    K --> L{Set seating default?}
    L -- no --> M([Exit: reference room state saved])
    L -- yes --> N[Validate active compatible arrangement and capacity]
    N --> O{Eligible?}
    O -- no --> P([Validation/conflict error])
    O -- yes --> Q[Set or clear room default]
    Q --> R([Exit: room default updated])
  end
  subgraph Guidance[Guidance exam-session scheduler]
    S([Entry: arrangement catalog]) --> T{exam-session management capability allowed?}
    T -- no --> U([Denied: 403])
    T -- yes --> V[Preview pattern and room applicability]
    V --> W[Submit save/activate with lock_version]
    W --> X{Validation and expected version current?}
    X -- no --> Y([Conflict: return errors/page_state conflict])
    X -- yes --> Z[Save reusable arrangement and audit]
    Z --> AA([Exit: configuration saved])
  end
  subgraph Exam[Examination owner, separate operational boundary]
    R -. configuration input .-> AB[Exam workflow assembles session material/seat manifest]
    AA -. configuration input .-> AB
    AB --> AC([Physical room/seat use is not evidenced by setup configuration])
  end
```

### Configuration activation versus actual operational proof

Cycle activation, privacy activation, room activation and arrangement activation are separate state changes with distinct owners and consequences. A label of `active` means only that the catalog record is active under its own rule. It is not equivalent to applicant intake success, staff capability, a physically inspected room, a successfully published exam, a valid current material snapshot, or documented privacy consent. Setup readiness must not collapse these states into one all-green claim.

## 7. Manual disposition

- **Ready to explain with caveat:** pages and configuration transitions identified above, using current route mapping and stated capability gates.
- **Operator-only / explain with caveat:** institution-wide setup changes that alter active cycle, privacy revision, or scheduling references should be explained as staff-owned configuration changes, not automated launch decisions.
- **Research-only / unverified:** readiness completeness semantics versus the historically approved administrative hub; exact legacy branch/page parity; privacy data-owner institution scope; history effects of grades/requirements changes; schedule consumer eligibility and time transitions; physical room/seat evidence; setup edit concurrency where no expected version exists.
- **Specialist handoff:** six OMR/booklet compatibility routes go to OMR/exam-material ownership, not this setup domain. All OMR activity must follow its own 108-route audit; no claim of OMR completeness is made here.
- **Blocked as an operational claim:** asserting that a green Setup page means institution or cycle is operationally ready. Current sources/tests prove selected configuration predicates only; parent runtime observations and domain-owner contracts are separate evidence.

No runtime observations were supplied in this assignment; every JSON `runtime_evidence` array remains empty. No tests/build/lint/formatter were run.
