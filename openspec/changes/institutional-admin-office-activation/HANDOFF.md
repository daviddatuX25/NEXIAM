# Developer Handoff: Institutional Admin Office Activation & AI Governance Engine

**Status:** IMPLEMENTED & VERIFIED (2026-10-11)

---

## Verified Acceptance Evidence (2026-10-11)

- PostgreSQL 16 Compose runtime migrations `2026_10_11_000001` through `2026_10_11_000004` plus `2026_10_11_030000_add_scopes_to_institutional_setup_delegations`, `2026_10_11_030010_create_public_homepage_tables`, and `2026_10_11_030020_create_staff_presence_sessions_table`, along with seeders `CapabilityCatalogSeeder`, `StaffIdentitySeeder`, `XiamModelTariffSeeder`, `PublicHomepageSeeder`, and `AdminOfficeDemoSeeder`, executed cleanly.
- Production frontend bundle built cleanly with `npm run build -- --emptyOutDir=false` (**7,471 modules transformed**).
- Laravel Pint passed: `{"tool":"pint","result":"passed"}`.
- All 16 feature/unit test suites across Contexts 1–4 and Admin Office / AI Governance passed: **166 passed / 2,143 assertions, 0 failed** (`PublicHomepageStudioTest`, `PublicPoliciesTest`, `PublicCommunicationsTest`, `ProgramPublicProfileTest`, `StaffPresenceTelemetryTest`, `SetupReadinessRegistryTest`, `SetupHubTest`, `SetupDelegationTest`, `AdminOfficeSetupTest`, `StaffNavigationTest`, `PersonnelLifecycleTest`, `StaffDashboardTest`, `DocumentRequirementManagementTest`, `IntakeFieldPolicyTest`, `AiControlCenterTest`, and `AiGovernanceOfficeScopingTest`).
- Live Chromium verification exercised `http://localhost:18000/admin`, `/setup`, `/communications/policies` (200 OK), `/communications/homepage` (Homepage Studio split-pane editor + live Hero preview), `/staff/personnel` (3-scope Setup Delegation), and `/staff/logs` (`Audit & Staff Presence` with `Online Now`, `Recent (30m)`, `Active Sessions`, and `Live Staff Presence & Devices` tab).
- The Guidance Counselor `/setup` HTTP 500 (`Undefined variable $actor` in `ComputeSetupReadinessQuery::xiamKnowledgeGovernance()`) and setup-card capability dispatch for `booklet`, `consultation_policy`, `report_templates`, `notifications`, and `ai_governance` were diagnosed by `SetupGuidanceDiagnosisReviewer`, repaired, and verified with rebuilt production assets.

## Feature Summary

- **Admin Office Activation (`office: 'admin'`):** Establishes the unified **Admin Office** housing both the **Institutional Administrator** (`institutional_admin`, Rank 4) and **Staffing / HR Administrator** (`hr_administrator`, Rank 4). Migrates existing `office = 'hr'` profiles and defaults to `'admin'` while preserving strict separation of duty (`hr.staff.manage` is exclusive to HR; `setup.institution.delegate` is exclusive to Institutional Admin).
- **Complete Setup Authority Cutover:** Replaces the historical `registrar.setup.manage` umbrella with `setup.institution.manage` (cycles, rooms, seating policies, windows, intake requirements/fields/grades, master notification controls, privacy policy) and `setup.programs.manage` (colleges, departments, degree offerings, quota-grant issuance) across all 43+ HTTP, FormRequest, Action, Query, Setup Hub, and Xiam `CapabilityDefinitions` callers, and purges residual direct grants from `model_has_permissions`.
- **Preserved Operational Autonomy Without Setup Delegation:** Removing `registrar.setup.manage` from operational roles does **not** break daily office work:
  - **Registrar Admin** retains admissions communication template editing, notification occurrence inspection/retry (`registrar.applications.view`), Registrar report-template authoring (`DocumentSurfaceRegistry`), and own-office AI governance (`ai.governance.office.manage`).
  - **Guidance Counselor** retains assessment catalogs (`guidance.assessment.catalog`), booklets, OMR, exam scheduling (`guidance.exam.schedule`), consultation planning (`guidance.consultation.plan`), and own-office AI governance (`ai.governance.office.manage`).
- **Audited, Idempotent Setup Delegation:** Allows the Admin Lead (`setup.institution.delegate`) to view same-institution eligible staff (Rank 2–3 in Registrar/Guidance) on `/staff/personnel` without HR account-management rights, and issue/revoke an audited setup overlay (`institutional_setup_delegations`, enforced by a partial unique active index and automatic cleanup on HR deactivation or role demotion).
- **Dedicated Executive Workspace (`/admin`) & Canonical Home:** Gated by `executive.dashboard.view` (granted to `institutional_admin` and `hr_administrator`), composing extracted read-only aggregate slices (`AdmissionsFunnelAggregateQuery`, `AssessmentThroughputAggregateQuery`, `ProgramQuotaVarianceAggregateQuery`), facility/delegation health, and 24h/7d accomplishment summaries. Serves as the canonical Home for Admin Office users with exclusive single-placement sidebar navigation.
- **Two-Tier AI Governance, Connection-Pinned Adapter & Disjoint Token Cost Engine:**
  - `ai.governance.institution.manage` (Admin Lead): Global Emergency Stop, runtime-enforced central Applicant AI switches (`applicant_inquiry_enabled`, `applicant_self_booking_enabled`), institutional ask and monetary pool ceilings, master tool locks (`admin_locked_tools`), unknown-hold reconciliation, and dynamic provider/model configuration.
  - `ai.governance.office.manage` (Registrar Admin & Guidance Counselor): Own-office AI tool toggles and own-office staff ask extensions. Clerks have no AI governance capability and obey the 200-ask daily limit.
  - **Dynamic Adapter & True Spending:** Uses installed `laravel/ai` versioned named providers with `AiManager` cache eviction, `EndpointSecurityGuard` connection-time IP pinning (`CURLOPT_RESOLVE`) + `Http::withoutRedirecting()` + 2 MB response ceiling, mandatory `XiamModelTariff` validation before model activation, per-step tariff snapshots (`XiamRunStep`), and provider-aware disjoint token math settled onto `xiam_usage_reservations`.

---

## Staff Credentials (Target Post-Seed State)

| Role / Persona | Email | Password | Office | Canonical Home | Primary Responsibilities |
|---|---|---|---|---|---|
| **Institutional Administrator (Lead)** | `admin.lead@nexiam.test` | `password` | `admin` | `/admin` | Master calendar, rooms, programs, setup delegation, global Emergency Stop, LLM provider adapter, global audit & CSV export (`/admin`, `/setup`, `/setup/ai-center`, `/staff/logs`). |
| **Staffing / HR Administrator** | `hr.admin@nexiam.test` | `password` | `admin` | `/admin` | Personnel directory, staff account creation, permanent role ceilings, onboarding vouchers, global audit view (`/staff/personnel`, `/admin`, `/staff/logs`). |
| **Guidance Counselor (Office Lead)** | `guidance.counselor@nexiam.test` | `password` | `guidance` | `/staff` | Inherent TA, assessment catalog, Guidance AI tools & staff quota extensions (`/setup/ai-center`), Office Audit Logs. Denied cycle/room/program setup unless delegated. |
| **Registrar Administrator (Office Lead)** | `registrar.admin@nexiam.test` | `password` | `registrar` | `/staff` | Admissions counter lead, admissions notices/retries, Registrar AI tools & quota extensions (`/setup/ai-center`), Office Audit Logs. Denied cycle/room/program setup unless delegated. |
| **Registrar Clerk / Guidance Clerk** | `registrar.clerk@nexiam.test`<br/>`guidance.clerk@nexiam.test` | `password` | `registrar`<br/>`guidance` | `/staff` | Front-line intake / scheduling operations; 200 daily AI ask limit; denied `/setup/cycles`, `/setup/rooms`, `/setup/programs`, and `/setup/ai-center`. |

---

## Seed and Recreate Commands

All Compose commands MUST be executed from `system/` (or with `-f system/compose.yaml`), and `CapabilityCatalogSeeder` MUST run before `StaffIdentitySeeder`:

```bash
cd /home/user/Projects/NEXIAM/system
docker compose exec -T app php artisan migrate --force --no-interaction
docker compose exec -T app php artisan db:seed --class=CapabilityCatalogSeeder --force --no-interaction
docker compose exec -T app php artisan db:seed --class=StaffIdentitySeeder --force --no-interaction
docker compose exec -T app php artisan db:seed --class=XiamModelTariffSeeder --force --no-interaction
docker compose exec -T app php artisan db:seed --class=AdminOfficeDemoSeeder --force --no-interaction
```

*Note: `StaffIdentitySeeder` preserves existing passwords on already-seeded accounts and reactivates profiles idempotently. `AdminOfficeDemoSeeder` leaves the 4 operational personas (`registrar.admin`, `registrar.clerk`, `guidance.counselor`, `guidance.clerk`) **undelegated by default** so baseline denial is immediately testable.*

---

## Expected Starting State & Clickable Journeys

1. **Undelegated Baseline (Default):**
   - `admin.lead@nexiam.test` logs in -> lands on `/admin` (Executive Dashboard), sees the top-level **Admin Office** sidebar section (`Executive Dashboard`, `Institutional Setup`, `Personnel & Staff`, `Global Audit Logs`) with zero duplicate links in `System`.
   - `guidance.counselor@nexiam.test` and `registrar.admin@nexiam.test` have **0 active rows** in `institutional_setup_delegations`. Navigating to `/setup/cycles` or `/setup/rooms` returns `403 Forbidden`, and Xiam setup mutation tools (`setup.cycles.*`, `setup.rooms.*`) are unavailable.
2. **Setup Delegation Journey (`/staff/personnel`):**
   - Log in as `admin.lead@nexiam.test` -> open `/staff/personnel`.
   - The directory displays same-institution Registrar and Guidance staff with `Manage Access` controls, while HR account-mutation buttons (`Create staff`, `Edit`, `Voucher`, `Deactivate`) are hidden.
   - Click `Manage Access` -> `Delegate Setup` on `guidance.counselor@nexiam.test`, enter a reason in the `AlertDialog`, and confirm.
   - `guidance.counselor@nexiam.test` now displays the `Setup Delegated` badge, defaults to `Admin Desk` on `/setup`, and can create/edit cycles, rooms, and programs via both the UI and Xiam. Clicking `Revoke Setup` (or deactivating the account as HR) immediately removes setup access while keeping all Guidance counseling and TA capabilities intact.
3. **AI Control Center Journey (`/setup/ai-center`):**
   - **As `admin.lead@nexiam.test`:** Sees the 3-tab Progressive Disclosure workspace (`Overview & Budgets`, `Capability Switchboard`, `Activity & Holds`), the `[ Configure Provider & Model ]` Drawer, the `[ Emergency Stop ]` `AlertDialog`, the Central Applicant AI switches (`applicant_inquiry_enabled`, `applicant_self_booking_enabled`), all 44 active tools with friendly labels and `Lock for Office` pins, and today's ask/token/USD/PHP spend across all offices.
   - **As `guidance.counselor@nexiam.test` (or `registrar.admin@nexiam.test`):** Sees a read-only Campus Status banner, own-office daily pool consumption, own-office Staff Quota table with `[+ Extend Quota]` Dialog, and only their own office's tools (`22` for Guidance; `3` for Registrar) with Admin-locked tools badged `Locked by Admin`.

---

## DeepSeek & OpenRouter Dynamic Adapter Configuration Guide

```text
1. Log in as admin.lead@nexiam.test and navigate to /setup/ai-center.
2. Click [ Configure Provider & Model ] in the header to open the slide-over configuration drawer.
3. Configure DeepSeek (or OpenRouter):
   - Driver: "DeepSeek" (or "OpenAI-Compatible")
   - Versioned Base URL: "https://api.deepseek.com/v1" (or "https://openrouter.ai/api/v1")
   - Credential Mode: "Store Encrypted Dedicated Key in DB"
   - API Key: Enter key (sk-...).
4. Click [ Discover Available Models ]:
   - EndpointSecurityGuard validates HTTPS, resolves A/AAAA records, blocks private/metadata IPs, disables redirects, pins the validated IP via CURLOPT_RESOLVE, and enforces the 2 MB stream ceiling.
   - Displays discovered models (`deepseek-chat`, `deepseek-reasoner`) with tool-support and seeded tariff badges ($0.27/1M uncached prompt, $0.07/1M cache read, $1.10/1M completion).
   - If selecting a custom model without a seeded tariff, complete the inline "Set Model Tariff" fields first (mandatory before activation unless marked On-Premises).
5. Select `deepseek-chat` as Active Chat Model and click [ Save Configuration ]:
   - Increments config_version, evicts cached AiManager driver instances across workers, and shows a confirmation toast.
   - Subsequent Xiam runs snapshot the DeepSeek tariff per step and settle disjoint uncached/cached/reasoning token costs into xiam_usage_reservations.
```

---

## Inference Metering & Accounting Invariants

| Tier | Environment & Driver | Tariff Rate | Ledger Behavior |
|---|---|---|---|
| **1. Offline Testing** | `fake` driver (`FakeAiGateway`, Pest/CI) | Zero ($0.00/1M) | Bypassed; deterministic fake assertions only. |
| **2. Current Runtime** | Local dev / LAN bridge / Cloud APIs (Gemini, OpenRouter, DeepSeek) | Active rate in `xiam_model_tariffs` | **MANDATORY.** Pre-generation ask + monetary headroom reserved under advisory lock; per-step disjoint tokens and micro-USD settled on completion or partial failure. Never treated as free. |
| **3. Future On-Premises** | Self-hosted GPU cluster (`is_on_premises = true`) | Explicit `$0.00/1M` tariff | Identical pipeline: meters asks, disjoint tokens, and step latency while evaluating `reserved_cost_micro = 0`. |

---

## Verification Suite Commands

Run from `/home/user/Projects/NEXIAM/system`:

```bash
# New feature & security suites
docker compose exec -T app php artisan test --compact tests/Feature/Staffing/AdminOfficeSetupTest.php
docker compose exec -T app php artisan test --compact tests/Feature/Staffing/SetupDelegationTest.php
docker compose exec -T app php artisan test --compact tests/Feature/Ai/AiGovernanceOfficeScopingTest.php
docker compose exec -T app php artisan test --compact tests/Feature/Ai/DynamicModelDiscoveryAndCostAccountingTest.php

# Migrated existing regression suites
docker compose exec -T app php artisan test --compact tests/Feature/Foundation/ActorScopeTest.php
docker compose exec -T app php artisan test --compact tests/Feature/Setup/AcademicYearSetupTest.php
docker compose exec -T app php artisan test --compact tests/Feature/Setup/DepartmentSetupTest.php
docker compose exec -T app php artisan test --compact tests/Feature/Setup/SetupHubTest.php
docker compose exec -T app php artisan test --compact tests/Unit/Setup/SetupReadinessRegistryTest.php
docker compose exec -T app php artisan test --compact tests/Feature/Staffing/PersonnelLifecycleTest.php
docker compose exec -T app php artisan test --compact tests/Feature/Staffing/StaffNavigationTest.php
docker compose exec -T app php artisan test --compact tests/Feature/Ai/AiControlCenterTest.php
docker compose exec -T app php artisan test --compact tests/Feature/Ai/XiamTieredQuotasTest.php
docker compose exec -T app php artisan test --compact tests/Unit/Ai/LaravelAiGatewayAdapterTest.php

# Formatting & Frontend checks
docker compose exec -T app vendor/bin/pint --dirty --format agent
npm test -- --run
npm run build
```


---

## Contexts 1–4 Refinements — Implemented & Verified (2026-10-11)

1. **Context 1 — Admin Office Policies, Application Privacy Policy & UI Vocabulary:**
   - Enabled `office:admin` in `PublicPolicySourceAuthorizer` and `AnnouncementSourceAuthorizer` (`communications.policies.manage`, `communications.policies.publish`, `communications.announcements.manage`, `communications.announcements.publish`), resolving the `/communications/policies` 404 for `admin.lead@nexiam.test` while preserving own-office publisher isolation.
   - Aligned `PublicIntakePrivacyPolicyDefinition` and `ComputeSetupReadinessQuery::privacy()` to `communications.policies.manage` (`Application Privacy Policy`).
   - Removed `program.public_profile.manage` and `program.public_profile.publish` from `institutional_admin`; aligned `ProgramPublicProfilesDefinition` (`DESK = 'guidance'`, `HREF = '/staff/programs'`) so Program Heads and Deans retain exclusive ownership of their program profiles.
   - Replaced visible `"Intake"` terminology with `"Application"` (`Application Privacy Policy`, `Application Requirements`, `Application Form Fields`, `Guidance Application Delegation`) across Setup and Communications views.
2. **Context 2 — Seating Arrangements, Registrar Requirements Desk & Granular 3-Scope Setup Delegation:**
   - Filtered `SeatingArrangementsDefinition` out of `/setup` when `Institution::usesSeatingArrangements()` is `false` (default) via `SetupReadinessRegistry::forInstitution()`, moved its desk to `testing` (`guidance.exam.schedule`), and enforced a 404/Guidance gate on `SeatingArrangementController` and `SaveSeatingArrangement`.
   - Moved `IntakeRequirementsDefinition` (`Application Requirements`) and `IntakeFieldsDefinition` (`Application Form Fields`) to `DESK = 'registrar'` under `registrar.requirements.manage` (granted to `registrar_admin`, `registrar_clerk`, and `institutional_admin`).
   - Upgraded `institutional_setup_delegations` with a `scopes` JSON column (`['cycles', 'rooms', 'programs']`) and atomic `setup.cycles.manage` / `setup.rooms.manage` capabilities alongside `setup.programs.manage`, with 3 independent checkboxes in the `/staff/personnel` `Delegate Setup` / `Update Setup Scopes` dialog.
3. **Context 3 — Editable Public Homepage Sections & Stories Studio (`/communications/homepage`):**
   - Created `public_homepage_sections`, `public_homepage_stories`, `public_homepage_media`, and `public_homepage_command_receipts` tables (`2026_10_11_030010_create_public_homepage_tables`) and idempotent `PublicHomepageSeeder`.
   - Delivered `HomepageStudioController`, `HomepageMediaController` (GD decode/re-encode sanitizer for JPEG/PNG/WebP), `PublicHomeProjection` database-backed Hero + Campus Stories cutover, and the split-pane `Communications/Homepage/Index.svelte` Studio gated by `communications.homepage.manage`.
4. **Context 4 — Staff-Only Presence & Device Telemetry (`/staff/logs`):**
   - Created `staff_presence_sessions` (`2026_10_11_030020_create_staff_presence_sessions_table`), `UserAgentDeviceParser`, `StaffPresenceWorkspace`, and `Start`/`Touch`/`EndStaffPresenceSession` wired into `EstablishStaffSession`, `EnsureActiveStaffSession` (60s throttled touch), `SessionKeepaliveController`, and `AuthenticatedSessionController::destroy`.
   - Upgraded `/staff/logs` (`Audit & Staff Presence`) with live `Online Now` (`<= 2m`), `Recent (30m)`, and `Active Sessions` summary cards and the `Live Staff Presence & Devices` tab (device icon, browser/OS label, current workspace badge, masked IP for non-Admin/HR viewers, and strict office scoping).
