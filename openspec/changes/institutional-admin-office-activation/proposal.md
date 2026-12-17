# Change Proposal: Institutional Admin Office Activation & AI Governance Engine

## Why

NEXIAM's architecture and research manuscript mandate the architectural separation of institutional infrastructure governance away from front-line operational staff (Registrar and Guidance) into a dedicated institutional authority (Track B Gate in `docs/FINAL-SYSTEM-PRE-DEPLOYMENT-TODO.md`, §1/§2/§5 RACI in `docs/OPERATIONAL-ROLES-AND-AUTHORIZATION-INTENT.md`, and Recommendation #3 in `manuscript/sections/03_chapter_3_results_and_discussion/03_4_conclusions_and_recommendations.md`).

Currently, the historical `registrar.setup.manage` capability umbrella is shared across Registrar and Guidance staff, allowing counter clerks to modify academic years, campus rooms, degree offerings, and AI circuit breakers. Furthermore:
1. **Personnel & Office Taxonomy:** Human Resources (`hr_administrator`) sits isolated under a generic "System" section with `office: 'hr'`, while university governance naturally unites personnel administration, institutional space/calendars, curricular offerings, and global audit oversight under the **Admin Office** (`office: 'admin'`).
2. **Setup Isolation & Delegation:** Operational staff (Registrar Intake, Guidance Testing & Counseling) must focus on their primary student-facing duties. When an institution designates a Counselor or Registrar Lead to handle institutional setup, it must be performed through an **audited, idempotent capability overlay** (mirroring Test Administrator delegation), preserving base office identity and role ceilings without mutating underlying roles or granting HR account-management rights.
3. **Dedicated Executive Workspace:** Institutional leadership lacks an overarching command center. Extracting reusable aggregate query slices from `StaffDashboardProjection` into an Executive Dashboard (`/admin`, gated by `executive.dashboard.view` and serving as the canonical home for Admin Office leads) provides real-time cross-college application funnels, assessment throughput, advisory quota variance, and staff accomplishment auditing.
4. **AI Governance, Dynamic Adapter & True Spending Control:** Today, `/setup/ai-center` allows any setup-authorized clerk to trip the campus-wide Emergency Stop, toggle another office's AI capabilities, or receive unlimited personal AI quotas. The Admin Office must hold umbrella authority over global circuit breakers, runtime-enforced central applicant AI switches, institutional ask and monetary budget ceilings, and dynamic LLM provider/endpoint adapters (including DeepSeek, OpenRouter, Gemini, and Anthropic with connection-pinned anti-SSRF model discovery and provider-aware disjoint token cost accounting), while operational Office Leads manage tools and quotas strictly within their own office domain through an uncluttered, progressive-disclosure interface.

## What Changes

1. **Office Taxonomy, HR Migration & Role Ceilings:**
   - Establish the unified **Admin Office** (`office: 'admin'`) housing both the **Institutional Administrator** (`institutional_admin`, Rank 4) and **Staffing / HR Administrator** (`hr_administrator`, Rank 4).
   - Migrate existing `office = 'hr'` profiles and defaults across `StaffIdentitySeeder`, `MessagingAcceptanceDemoSeeder`, `StaffRoleCeiling`, `PersonnelController`, and `Personnel/Create.svelte` to `'admin'`.
   - Seed `admin.lead@nexiam.test` as the primary initial institutional account alongside `hr.admin@nexiam.test`, maintaining strict separation of duty (`hr.staff.manage` remains exclusive to HR; `setup.institution.delegate` remains exclusive to Institutional Admin).
2. **Complete Capability Realignment & Consumer Cutover (CQRS & RABAC):**
   - Register atomic capabilities: `setup.institution.manage` (cycles, rooms, seating policies, windows, intake requirements/fields/grades, master notification controls, privacy policy), `setup.programs.manage` (colleges, departments, degree offerings, quota-grant issuance), `setup.institution.delegate` (setup delegation authority), `executive.dashboard.view` (campus executive overview), `ai.governance.institution.manage` (umbrella AI), `ai.governance.office.manage` (office AI), and `audit.export` (neutralized CSV export).
   - Deprecate `registrar.setup.manage`: remove it from `roleHelperGrants()`, purge residual direct grants in `model_has_permissions`, and migrate all 43+ HTTP, FormRequest, Action, Query, Notification scope, Report surface, Setup readiness, and Xiam `CapabilityDefinitions` consumers according to an explicit preserve/reassign/retire disposition matrix.
3. **Audited, Idempotent Setup Delegation Engine:**
   - Implement `EligibleSetupRecipients`, `GrantInstitutionalSetupDelegation`, and `RevokeInstitutionalSetupDelegation` backed by `institutional_setup_delegations` with a partial unique index enforcing at most one active delegation per recipient.
   - Provide a dedicated same-institution delegation recipient projection and capability-gated `/staff/personnel/{user}/grant-setup` and `/revoke-setup` endpoints outside `EnsurePersonnelAccess`, plus automatic lifecycle cleanup on account deactivation or role/office demotion.
4. **Dedicated Admin Office Workspace (`/admin`) & Anti-Clutter UI Ergonomics:**
   - Extract shared aggregate query services from `StaffDashboardProjection` and compose them in `AdminExecutiveDashboardProjection` (`GET /admin`, gated by `executive.dashboard.view`), routing Admin Office leads to `/admin` as their canonical Home.
   - Update `StaffNavigationBuilder` with an exclusive-placement rule so each destination appears once, and scope `/staff/logs` between global institutional audit (with PII-neutralized, CSV-formula-safe `audit.export`) and domain-scoped office lead audit.
   - Enforce progressive disclosure and anti-clutter UX (`docs/DESIGN.md`): Bits-UI `AlertDialog` confirmations with required reasons (no native `confirm()`), a clean "Manage Access" action menu in Staff Directory, and a tabbed/drawer layout in AI Control Center with 0px horizontal overflow at 390px mobile.
5. **AI Governance, Connection-Pinned Dynamic Adapter & Disjoint Token Cost Engine:**
   - Restrict the global Emergency Stop and runtime-wired central Applicant AI switches (`applicant_inquiry_enabled`, `applicant_self_booking_enabled`) exclusively to `ai.governance.institution.manage`.
   - Scope the 44 active `xiam_safe` tools via code-owned `governance_scope` and friendly labels on `CapabilityDefinition`; strip `'xiam_safe'` from the 3 retired enrollment tools.
   - Implement `xiam_provider_configurations` and `ModelDiscoveryService` using installed `laravel/ai` versioned named providers with `AiManager` cache eviction, normalized versioned base URLs, `Http::withoutRedirecting()`, DNS/IP pinning (`EndpointSecurityGuard`), and a 2 MB streamed response ceiling.
   - Require an active `XiamModelTariff` before model activation (with seeded official rates plus inline custom tariff authoring), snapshot the provider/tariff per generation step (`XiamRunStep`), normalize provider-specific disjoint token buckets (`uncached_input`, `cache_read`, `cache_write`, `non_reasoning_output`, `reasoning_output`), preserve paid step usage on mid-run failures, and enforce both ask and monetary pool ceilings under deterministic advisory locks.

## Capabilities

### New Capabilities
- `setup.institution.manage`: Manage academic cycles, terms, application windows, campus exam rooms, seating policies, intake requirements/fields/grades, and master notification/privacy policies.
- `setup.programs.manage`: Manage colleges, departments, degree offerings, and Registrar quota-governance grants.
- `setup.institution.delegate`: View eligible same-institution staff and issue/revoke audited institutional setup capability overlays.
- `executive.dashboard.view`: View the campus-wide Executive Dashboard (`/admin`) and cross-college aggregate projections.
- `ai.governance.institution.manage`: Full umbrella AI authority: global Emergency Stop, central applicant AI switches, campus ask/monetary budget caps, dynamic provider/model adapter, tariff catalog, unknown-hold reconciliation, and master tool locks.
- `ai.governance.office.manage`: Office-scoped AI authority: toggle own-office AI tools, view own-office staff usage/proposals/refusals, and grant own-office staff quota extensions.
- `audit.export`: Export PII-neutralized, CSV-formula-escaped institutional audit logs.

### Modified Capabilities
- `registrar.setup.manage`: Retired from default role-helper bundles and direct permission tables; all live callers migrated to `setup.institution.manage`, `setup.programs.manage`, `ai.governance.*`, or operational office capabilities.
- `hr.staff.manage`: Scoped to `hr_administrator` within the unified `office: 'admin'` umbrella.
- `audit.logs.view`: Global institutional view for `institutional_admin` and `hr_administrator`; domain-filtered view for `registrar_admin` and `guidance_counselor`.

## Impact

- **Database:** Migrations for `institutional_setup_delegations` (with partial unique active index), `xiam_provider_configurations`, and `xiam_model_tariffs`; additive governance/monetary/step columns on `xiam_institution_policies`, `xiam_usage_reservations`, and `xiam_run_steps`; forward data migration for `office = 'hr'` -> `'admin'` and retirement of direct `registrar.setup.manage` grants.
- **Backend:** Complete consumer cutover across Setup, Notifications, Quota Grants, Document Surfaces, Audit Logs, Personnel, Navigation, Dashboard Projections, and Xiam Runtime/Gateway/Policy services.
- **Frontend:** Progressive-disclosure Svelte interfaces on `/admin`, `/setup`, `/staff/personnel`, and `/setup/ai-center` with accessible dialogs, deterministic toast feedback, and 390px mobile fit.
- **Testing & Seeds:** Updated existing Pest/Vitest suites for the new capability boundaries plus new dedicated suites for Admin Office setup, delegation lifecycle, office-scoped AI governance, SSRF-safe model discovery, and multi-step cost settlement.

## Reviewer Refinements — Four-Context Integration

The implementation contract is refined to preserve authorization ownership at each Setup entry point and to add the public-content and staff-observability surfaces to this same change:

1. **Admin Office publishing and Application Privacy Policy:** `office:admin` is an ordinary scoped publisher source for its own announcements and policies. Setup's Application Privacy Policy card uses communications policy management, not setup delegation. Institutional Admin receives cycles, rooms, Registrar requirements, and Homepage Studio capabilities, but not Program Public Profile management or publication. Assigned Program Heads and Deans remain responsible for their own active programs.
2. **Granular Setup and Registrar ownership:** Academic cycles, rooms, and programs remain three independent setup domains. Requirements and form fields belong to Registrar through `registrar.requirements.manage`, with central Admin authority kept distinct from delegated domain scopes. Seating Arrangements are Guidance/Testing-owned through `guidance.exam.schedule` and are not projected while the institution disables that workflow.
3. **Editable Homepage Studio:** `communications.homepage.manage` gates the staff studio at `/communications/homepage`, including curated homepage sections, stories, media staging, and ordering. Public media delivery remains guest-readable through the public homepage media route; editing remains authenticated and capability-gated.
4. **Staff-only live presence:** staff activity/device telemetry is projected into `/staff/logs` through `staff_presence_sessions` and `StaffPresenceProjection`. Telemetry is an authenticated staff audit/operations surface, not applicant-facing content or an additional authorization source.

These refinements do not widen program-profile authority, turn setup scopes into an institutional umbrella, or make staff telemetry publicly readable.
