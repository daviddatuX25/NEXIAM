# Technical Design: Institutional Admin Office Activation & AI Governance Engine

## 1. Office Taxonomy, HR Migration, Hierarchy Ceilings & Personnel Boundaries

### 1.1 The Unified Admin Office Umbrella (`office: 'admin'`)
Under GF-04 and Founder Operational Decisions, institutional oversight unites physical infrastructure, academic calendaring, curricular structure, personnel management, and system accountability under a single office domain: `office: 'admin'`.

- **Institutional Administrator (`institutional_admin`):**
  - Office Lead for the Admin Office.
  - Holds `setup.institution.manage`, `setup.programs.manage`, `setup.institution.delegate`, `executive.dashboard.view`, `ai.governance.institution.manage`, `communications.announcements.campus`, `communications.policies.manage`, `communications.policies.publish`, `knowledge.sources.approve`, `knowledge.governance`, `audit.logs.view`, and `audit.export`.
  - Accountable and Responsible (A / R) for Phase 1 (Institutional Setup & Calendaring) and Phase 10 (Audit, Accreditation & Accomplishments).
- **Staffing / HR Administrator (`hr_administrator`):**
  - Personnel Administrator within the Admin Office (`office: 'admin'`).
  - Holds `hr.staff.manage`, `executive.dashboard.view`, `audit.logs.view`, `foundation.probe`, and `notify.read.own`.
  - Retains exclusive authority over staff account creation, permanent role assignments, onboarding vouchers, and deactivations across all campus offices.

### 1.2 Complete `office = 'hr'` to `'admin'` Migration
To prevent split-office regressions across seeders and personnel workflows:
1. **Forward Data Migration:** Update all existing `staff_profiles` rows where `office = 'hr'` to `office = 'admin'`.
2. **Seeder & Fixture Alignment:**
   - `StaffIdentitySeeder.php`: Seed both `admin.lead@nexiam.test` (`institutional_admin`) and `config('seed.hr.email')` (`hr_administrator`) with `'office' => 'admin'`. Preserve existing passwords and reactivate profiles idempotently; always run `CapabilityCatalogSeeder` before `StaffIdentitySeeder`.
   - `MessagingAcceptanceDemoSeeder.php:290-295`: Update `foundationStaffSeedIsOwned()` manifest for the HR bootstrap account from `'hr'` to `'admin'` so seeder replay passes validation.
   - `StaffRoleCeiling.php:161,164,174,177,257,261`, `PersonnelController.php:90,134`, and `Personnel/Create.svelte:8`: Update fallback office defaults from `'hr'` to `'admin'` and provide an explicit allowlisted Office `<Select>` (`admin`, `registrar`, `guidance`, `program`) rather than a free-text input.

### 1.3 Hierarchy Ceilings (`StaffRoleCeiling.php`) & Separate Personnel vs. Delegation Boundaries
Both institutional roles sit at **Rank 4**:

```php
public const ROLE_RANKS = [
    'registrar_support_staff' => 1,
    'guidance_support_staff'  => 1,
    'registrar_clerk'          => 2,
    'guidance_clerk'          => 2,
    'registrar_admin'          => 3,
    'guidance_counselor'      => 3,
    'institutional_admin'     => 4, // Institutional Executive & Setup Authority
    'hr_administrator'        => 4, // Institutional Personnel Authority
];
```

**Separation of Duty on `/staff/personnel`:**
1. **`institutional_admin` is NOT Full HR:** `StaffRoleCeiling::isFullHr()` checks `hr.staff.manage` only. `institutional_admin` cannot create, edit, issue vouchers for, or deactivate staff accounts (`can_manage_personnel = false`, `can_manage_user = false`).
2. **Cross-Office Recipient Visibility for Delegators:** In `PersonnelController::index()`, the user query expands beyond own-office when `$actor` holds `hr.staff.manage` **OR** `setup.institution.delegate` (scoped strictly to the actor's `institution_id`). This allows the Admin Lead to see eligible Registrar and Guidance staff in the directory and delegate Setup to them while all HR mutation controls (`Create staff`, `Edit`, `Voucher`, `Deactivate`) remain hidden and server-denied.
3. **Dedicated Delegation Routes Outside `EnsurePersonnelAccess`:** `POST /staff/personnel/{user}/grant-setup` and `POST /staff/personnel/{user}/revoke-setup` are registered in `routes/web.php` under `middleware('capability:'.CapabilityCatalog::SETUP_INSTITUTION_DELEGATE)` (outside the `EnsurePersonnelAccess` group, just like `/grant-ta` and `/revoke-ta`).

---

## 2. Complete `REGISTRAR_SETUP_MANAGE` Cutover & Audited Setup Delegation Engine

### 2.1 Complete Consumer Disposition Matrix (All 43+ Callers)
Before removing `registrar.setup.manage` from role bundles and `model_has_permissions`, every live caller is migrated as follows:

| Consumer Surface / File | Current Gate & Scope | Target Gate, Scope & Disposition |
|---|---|---|
| **Academic Cycles, Windows, Rooms, Seating, Requirements, Intake Fields, Grade Scales** (`AcademicCycleController`, `ApplicationWindowController`, `RoomController`, `SeatingArrangementController`, `IntakeRequirementController`, `IntakeFieldPolicyController`, `IntakeGradeFieldController`, `UpdateExamSeatingAvailabilityRequest`, `UpdateIntakeFieldPolicyRequest`, `CreateDocumentRequirement`, `SetDocumentRequirementActive`) | `registrar.setup.manage` | **Reassign to `setup.institution.manage`** (`['institution_id' => $instId]`). Also add fresh `setup.institution.manage` check inside `Foundation\Actions\UpdateRoom`. |
| **Departments & Degree Programs** (`DepartmentController`, `ProgramController`) | `registrar.setup.manage` | **Reassign to `setup.programs.manage`** (`['institution_id' => $instId]`). |
| **Program Hub & Registrar Quota Grants** (`ProgramHubController:49,137`, `ProgramQuotaController:111`, `ManageRegistrarQuotaGovernanceGrant:100,104,137,141`) | `registrar.setup.manage` + issuer office in `['registrar', 'guidance']` | **Reassign to `setup.programs.manage` (or `setup.institution.manage`)** with `['institution_id' => $instId]` and allow issuer office in `['admin', 'registrar', 'guidance']` so Admin Lead and delegated leads can issue/revoke Registrar quota grants. |
| **Master Notification Controls & Cycle Policies** (`NotificationSetupController:47,140`, `CycleNotificationPolicyController:30,64`, `UpdateAdmissionNotificationPolicy:28`) | `registrar.setup.manage` with `['office' => 'registrar']` | **Remove hardcoded `'office' => 'registrar'` fence on setup capability:** Permit `setup.institution.manage` (`['institution_id' => $instId]`, allowing Admin Lead and Setup delegates) **OR** `registrar.applications.view` with `office = 'registrar'` for Registrar Admin (`rank >= 3`) on admissions-specific templates/policies. |
| **Admissions Communication Templates & Delivery Occurrences/Retries** (`CommunicationTemplateScope:75,95`, `NotificationOccurrenceQuery:53,263`, `NotificationSetupController:194,235`) | `registrar.setup.manage` / `registrar.applications.view` with `office = 'registrar'` | **Preserve Registrar operational access + Add Admin Umbrella:** Allow `registrar.applications.view` (`office = 'registrar'`) for operational inspection/retry/templates, OR `setup.institution.manage` (`['institution_id' => $instId]`) for Admin Office. |
| **Report Surface Authoring** (`DocumentSurfaceRegistry:108-109`) | `registrar.setup.manage && registrar.reports.view` | **Preserve Registrar Admin report authoring + Add Admin:** Allow `registrar.reports.view` (when `rank >= 3` or holds `setup.institution.manage`). |
| **Privacy Policy Management Affordance** (`AnnouncementQuery:97`, `PublicIntakePrivacyPolicyDefinition`) | `registrar.setup.manage` | **Reassign to `setup.institution.manage`** (`['institution_id' => $instId]`). |
| **Exam Monitoring Residual Check** (`ExamMonitoringController:78-82`) | `registrar.setup.manage` (`office = 'registrar'`) | **Retire:** Exam monitoring is strictly `guidance.exam.schedule` or active session `ProctorDuty` (Track B exam barrier). |
| **Xiam Assistant Tool Catalog** (`CapabilityDefinitions.php:135,156,175,218,240,262,307,372,428,455`) | `registrar.setup.manage` (`setup.rooms.update@1` uses `any` with `guidance.exam.schedule`) | **Reassign to `setup.institution.manage` / `setup.programs.manage`:** Change `setup.rooms.update@1` to `applicationCapabilities: [SETUP_INSTITUTION_MANAGE]`, `authorizationMode: 'all'` so undelegated Guidance staff cannot mutate rooms through Xiam. |
| **Setup Readiness Hub & Definitions** (`HasSetupCapabilities`, `SetupDashboardController`, `SetupReadinessRegistry`, `Setup/Index.svelte`) | `caps['setup']`, `DESK = 'registrar'` / `'testing'` | **Split props & update dispatch:** `HasSetupCapabilities` returns `setup_institution` and `setup_programs`. `AcademicCycles`, `Rooms`, `SeatingArrangements`, `IntakeRequirements`, `IntakeFields`, `GradeScales`, `PublicIntakePrivacyPolicy`, `Notifications` use `SETUP_INSTITUTION_MANAGE` (`DESK = 'admin'`); `Programs`, `Departments` use `SETUP_PROGRAMS_MANAGE` (`DESK = 'admin'`); `AiCenter` uses `AI_GOVERNANCE_OFFICE_MANAGE` (`DESK = 'system'`). `SetupDashboardController` admits any actor holding at least one authorized Setup/AI/Assessment/Quota/Knowledge/Communications capability and defaults `user_desk = 'admin'` when holding `setup_institution` or `setup_programs`. |

### 2.2 Retiring Direct & Role Grants of `registrar.setup.manage`
`CapabilityCatalogSeeder` syncs role bundles via `Role::syncPermissions()`, which does not clear `model_has_permissions`. A forward migration and `CapabilityCatalogSeeder` cleanup step explicitly deletes `registrar.setup.manage` from `model_has_permissions`, `role_has_permissions`, and `permissions`, recording an audit summary event so no legacy direct-grant fixture retains hidden setup access.

### 2.3 Audited, Idempotent Setup Delegation Contract
- **Eligibility (`EligibleSetupRecipients.php`):**
  - Target has an active `StaffProfile` (`status = 'active'`, `deactivated_at = null`) in the **same `institution_id`** as the actor.
  - Target holds a permanent operational role with Rank 2 or 3 (`registrar_admin`, `registrar_clerk`, `guidance_counselor`, `guidance_clerk`).
  - Rejects Rank 1 support staff, Rank 4 Admin/HR roles (`institutional_admin` already holds setup inherently; `hr_administrator` is barred by separation of duty), and self-delegation.
- **Database Schema & Uniqueness (`institutional_setup_delegations`):**
  ```sql
  CREATE TABLE institutional_setup_delegations (
      id BIGSERIAL PRIMARY KEY,
      institution_id BIGINT NOT NULL REFERENCES institutions(id) ON DELETE CASCADE,
      actor_id BIGINT NOT NULL REFERENCES users(id) ON DELETE CASCADE,
      recipient_id BIGINT NOT NULL REFERENCES users(id) ON DELETE CASCADE,
      academic_cycle_id BIGINT NULL REFERENCES academic_cycles(id) ON DELETE SET NULL,
      reason TEXT NOT NULL,
      granted_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
      revoked_at TIMESTAMP NULL,
      revoked_by_id BIGINT NULL REFERENCES users(id) ON DELETE SET NULL,
      revocation_reason TEXT NULL,
      created_at TIMESTAMP NULL,
      updated_at TIMESTAMP NULL
  );
  CREATE UNIQUE INDEX uq_active_setup_delegation_recipient
      ON institutional_setup_delegations (recipient_id)
      WHERE revoked_at IS NULL;
  ```
- **Grant Action (`GrantInstitutionalSetupDelegation`):**
  - Verifies `CapabilityAuthorizer::decideFresh($actor, CapabilityCatalog::SETUP_INSTITUTION_DELEGATE, ['institution_id' => $instId])`.
  - Inside `DB::transaction()`, locks both `$actor` and `$recipient` (`lockForUpdate()`).
  - Re-verifies `EligibleSetupRecipients::isEligible($freshRecipient)` and same institution.
  - **Idempotency:** If an active row (`revoked_at IS NULL`) already exists for `$recipient->id`, ensures `setup.institution.manage` and `setup.programs.manage` are present and returns the existing delegation without inserting a duplicate row.
  - Otherwise inserts the active row, calls `$freshRecipient->givePermissionTo([SETUP_INSTITUTION_MANAGE, SETUP_PROGRAMS_MANAGE])`, flushes `PermissionRegistrar`, and records `staff.setup_delegation_granted`.
- **Revoke Action & Lifecycle Cleanup (`RevokeInstitutionalSetupDelegation`):**
  1. **User-Initiated Revocation (`handle(User $actor, User $target, string $reason)`):**
     - Requires `CapabilityAuthorizer::decideFresh($actor, CapabilityCatalog::SETUP_INSTITUTION_DELEGATE, ['institution_id' => $instId])` and same `institution_id`.
     - Inside `DB::transaction()`, locks `$target`, marks the active `institutional_setup_delegations` row with `revoked_at = now()`, `revoked_by_id = $actor->id`, `revocation_reason = $reason`, revokes `[SETUP_INSTITUTION_MANAGE, SETUP_PROGRAMS_MANAGE]` (unless the target now holds `institutional_admin`), flushes `PermissionRegistrar`, and logs `staff.setup_delegation_revoked`. Idempotent no-op if already revoked.
  2. **Trusted Lifecycle Cleanup (`revokeForLifecycleChange(User $target, User $actor, string $systemReason)`):**
     - Invoked automatically inside the transaction of `DeactivateStaffAccount`, `SyncStaffRoles` (when target no longer meets `EligibleSetupRecipients`), and `UpdateStaffAssignment` (when office or institution changes make target ineligible).
     - Does **not** require `$actor` to hold `setup.institution.delegate` (allowing HR to deactivate or reassign a staff member cleanly while automatically stripping any active setup overlay and recording `revoked_by_id = $actor->id`, `revocation_reason = $systemReason`).

---

## 3. Dedicated `/admin` Workspace, Canonical Home, Exclusive Navigation & Audit Export

### 3.1 Dedicated Capability & Canonical Home Routing
- **Capability:** `CapabilityCatalog::EXECUTIVE_DASHBOARD_VIEW = 'executive.dashboard.view'`, granted to `institutional_admin` and `hr_administrator` (never inferred from `audit.logs.view` or a delegated `setup.institution.manage` overlay).
- **Canonical Home (`HomeController.php`):**
  - When an authenticated staff user accesses `GET /staff` (`staff.home`) and holds `EXECUTIVE_DASHBOARD_VIEW` without holding front-line operational capabilities (`registrar.applications.view`, `guidance.exam.schedule`, `program.head.view`), `HomeController` redirects to `/admin` so Admin and HR officers land directly on their institutional workspace instead of an empty generic home view.
  - `GET /admin` (`admin.dashboard`) is gated by `middleware('capability:'.CapabilityCatalog::EXECUTIVE_DASHBOARD_VIEW)` and fresh institution scope.

### 3.2 Exclusive Sidebar Placement (`StaffNavigationBuilder.php`)
Each navigation destination appears **at most once**:
1. **`Admin Office` Section (Rendered for `institutional_admin` and `hr_administrator`):**
   - `Executive Dashboard` (`/admin`, `match: 'exact'`, when `EXECUTIVE_DASHBOARD_VIEW`)
   - `Institutional Setup` (`/setup`, `match: 'prefix'`, when `SETUP_INSTITUTION_MANAGE` or `SETUP_PROGRAMS_MANAGE`)
   - `Personnel & Staff` (`/staff/personnel`, `match: 'prefix'`, when `HR_STAFF_MANAGE` or `SETUP_INSTITUTION_DELEGATE`)
   - `Global Audit Logs` (`/staff/logs`, `match: 'prefix'`, when `AUDIT_LOGS_VIEW` and `office === 'admin'`)
2. **`System` Section (De-duplicated):**
   - Suppresses `/setup`, `/staff/personnel`, and `/staff/logs` whenever they are already placed in the `Admin Office` section.
   - For a **delegated Guidance Counselor or Registrar Admin** (`office !== 'admin'`), `/setup` remains in its single `System` slot (no `Admin Office` section is created, preventing duplicate `/setup` links), and `/staff/logs` is labeled `Office Audit Logs`.

### 3.3 Extracted Aggregate Query Slices (`AdminExecutiveDashboardProjection.php`)
Rather than calling `StaffDashboardProjection::for()` (which suppresses slices when the caller lacks front-line operational capabilities), extract three shared, institution/cycle-scoped read-only aggregate query classes:
1. **`AdmissionsFunnelAggregateQuery`:** Total applications, pending/needs-correction/accepted pipeline, dismissed count, confirmed admission clearances (`AdmissionClearanceReceipt`), issued enrollment sheets (`EnrollmentSheetHandoffReceipt`), and YoY delta.
2. **`AssessmentThroughputAggregateQuery`:** Scheduled/completed exam sessions, total room seat capacity vs. booked examinees, attendance rate (`ExamAttendanceRecord`), finalized grading sessions, and recorded consultation decisions.
3. **`ProgramQuotaVarianceAggregateQuery`:** Per-college (`CAS`, `CBME`, `CTE`, `CCIT`) and per-program planned capacity (`ProgramQuota`) vs. actual committed slots (`QuotaReservation::committedForCycle()`) with advisory status badges (`Normal <100%`, `At Capacity 100%`, `Over-Quota +X`, `Unconfigured`).
4. **Facility, Delegation & Accomplishment Summary:** Active cycle & open window status, active exam rooms count, active setup delegations list (`InstitutionalSetupDelegation`), and 24h/7d audit event counts by office.

### 3.4 Scoped Audit Viewing & PII-Neutralized `audit.export` (`AuditLogController.php` & `AuditLogProjection.php`)
1. **Scoped Viewing (`GET /staff/logs`):**
   - Actors in `office === 'admin'` (`institutional_admin`, `hr_administrator`) view all institutional audit events for their `institution_id`.
   - Office Leads (`registrar_admin`, `guidance_counselor`) view only events scoped to their office domain (by actor office or event prefix `registrar.*`/`admissions.*` vs `guidance.*`/`exams.*`/`assessment.*`/`consultation.*`).
2. **Export Gate & Sanitization (`GET /staff/logs/export`):**
   - Strictly requires `CapabilityAuthorizer::decideFresh($user, CapabilityCatalog::AUDIT_EXPORT, ['institution_id' => $instId])` (granted only to `institutional_admin`; Office Leads receive `403`).
   - Applies the same current query filters (`event`, `date_from`, `date_to`, `search`) and institution scope.
   - **PII Neutralization:** Recursively strips/masks sensitive payload keys (`password`, `token`, `secret`, `custom_api_key`, `access_key`, `birthdate`, `totp_secret`, `recovery_codes`).
   - **CSV Formula Escaping:** Prefixes any cell starting with `=`, `+`, `-`, `@`, `\t`, or `\r` with a single quote `'` before writing to the CSV stream.

---

## 4. AI Governance, Connection-Pinned Dynamic Adapter & Disjoint Token Cost Engine

### 4.1 Runtime-Wired Two-Tier AI Governance
- **`ai.governance.institution.manage` (`institutional_admin`):**
  - Exclusive authority over Global Emergency Stop (`ToggleInstitutionalEmergencyStop`), Central Applicant AI Policy (`UpdateApplicantAiPolicy`), Institutional Ask & Monetary Budgets (`UpdateInstitutionalAiBudget`), Dynamic Provider & Tariff Configuration, Unknown-Hold Reconciliation, and Master Tool Locks (`admin_locked_tools`).
- **`ai.governance.office.manage` (`registrar_admin`, `guidance_counselor`, `institutional_admin`):**
  - View and toggle only AI tools where `tool->governanceScope === $actor->actorScope()->office` (cannot override `admin_locked_tools`).
  - View own-office daily ask/token/monetary pool telemetry, own-office proposals/refusals, and grant personal ask extensions (`GrantStaffUsageExtension`) to same-institution, same-office staff.
  - Clerks (`registrar_clerk`, `guidance_clerk`) do **not** hold this capability and obey the standard `per_staff_daily_ask_limit` (`200`).
- **Runtime Applicant Switch Wiring:**
  - `ToolPolicyGate::resolveEnvelope()`, `SurfaceProfileResolver`, `TurnSubmitter`, and `AssistantToolCatalog::forActor()` read `XiamInstitutionPolicy` for the actor's `institution_id`:
    - When `applicant_inquiry_enabled === false`, applicant turns and `admission.office_inquiries.*` tools are rejected fail-closed (`403` / `read_denied`).
    - When `applicant_self_booking_enabled === false`, the applicant envelope downgrades to `read_allowed` and excludes `exams.slot.reserve@1` (and rejects confirmation of any previously drafted slot-reserve proposal).

### 4.2 Connection-Pinned Anti-SSRF Guardrails & Single Base-URL Convention
- **Normalized Base-URL Convention:**
  - `xiam_provider_configurations.base_url` always stores the **versioned API root** matching `system/config/ai.php` conventions (e.g. `https://openrouter.ai/api/v1`, `https://api.openai.com/v1`, `https://api.deepseek.com/v1`, `https://generativelanguage.googleapis.com/v1beta`, `https://api.anthropic.com/v1`, `http://localhost:11434/v1`).
  - Both `ModelDiscoveryService` and `DynamicAiProviderResolver` normalize with `rtrim($baseUrl, '/')` once and append `/models` directly—never doubling `/v1/v1/models` or `/v1beta/v1beta/models`.
- **Connection-Time Anti-SSRF (`EndpointSecurityGuard.php`):**
  1. **Scheme & Format:** Rejects userinfo (`user:pass@`), non-HTTP(S) schemes, and non-HTTPS URLs outside `local`/`testing`.
  2. **DNS Resolution & Dual-Stack Validation:** Queries both `DNS_A` and `DNS_AAAA` records (`dns_get_record()`). Every returned IP must pass `filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)` AND explicitly reject IPv4 CGNAT (`100.64.0.0/10`), cloud metadata (`169.254.169.254`, `fd00:ec2::254`), IPv6 loopback (`::1`), ULA (`fc00::/7`), link-local (`fe80::/10`), and IPv4-mapped IPv6 private ranges (`::ffff:0:0/96`). Only `local`/`testing` with `driver === 'ollama'` may resolve to `127.0.0.1` / `::1`.
  3. **Connection Pinning & Redirect Blocking:** Returns the validated IP and configures the Guzzle/Laravel HTTP client with `->withoutRedirecting()` and `->withOptions(['curl' => [CURLOPT_RESOLVE => ["{$host}:{$port}:{$validatedIp}"]]])` so the outbound socket connects to the exact validated IP (defeating DNS rebinding) while preserving TLS SNI and certificate hostname verification.
  4. **2 MB Streamed Response Ceiling:** Discovery probes enforce a 10-second timeout, a maximum of 1 page (`limit=500`), and a strict **2 MB (`2,097,152` bytes) maximum decompressed stream ceiling** (`CURLOPT_MAXFILESIZE` / stream byte counter), aborting immediately if an endpoint streams oversized data.

### 4.3 Installed-SDK Dynamic Provider Resolution (`DynamicAiProviderResolver.php`)
Because the installed `laravel/ai` `AiManager` (`MultipleInstanceManager`) caches resolved driver instances by name and does not expose `Ai::build()`:
- `xiam_provider_configurations` carries an integer `config_version` (incremented on every save).
- `DynamicAiProviderResolver::resolveForInstitution(int $institutionId)` constructs a versioned provider key: `"inst_{$institutionId}_v{$config->config_version}_{$config->driver}"`, writes its definition into `config(["ai.providers.{$providerKey}" => ...])` (including `EndpointSecurityGuard` curl pinning options), and calls `app(\Laravel\Ai\AiManager::class)->forgetInstance($providerKey)` when evicting stale versions so long-running queue workers immediately use updated credentials and endpoints.
- **Failover Semantics:** When `fallback_model_id` is configured (with a verified tariff), `LaravelAiGateway` passes the ordered `[ $providerKey => $config->active_model_id, ... ]` map for pre-first-event failover only; once any stream chunk has been emitted to the run, mid-stream failover is forbidden to prevent mixed-model responses.

### 4.4 Mandatory Tariffs, Immutable Step Snapshots & Disjoint Token Cost Formula
1. **Tariff Precondition (`XiamModelTariff`):**
   - `DatabaseSeeder` / `XiamModelTariffSeeder` seeds official baseline tariffs for standard Gemini, OpenAI, Anthropic, and DeepSeek (`deepseek-chat`, `deepseek-reasoner`) models.
   - OpenRouter discovery (`GET /api/v1/models`) automatically upserts live tariffs (`pricing_source = 'openrouter_api'`).
   - For any other discovered model lacking a `XiamModelTariff` row, the UI displays a `"Pricing Required"` badge and an inline **"Set Model Tariff"** form. Saving `active_model_id` or `fallback_model_id` validates that an active `XiamModelTariff` exists for `(model_id, driver)`—failing closed with a 422 validation error if missing. Only a provider configuration explicitly marked `is_on_premises = true` may save a `$0.00` tariff.
2. **Provider-Aware Disjoint Token Normalization (`LaravelAiGateway.php`):**
   - Different providers report cached and reasoning tokens differently in `Laravel\Ai\Responses\Data\Usage`:
     - **OpenAI & DeepSeek:** `promptTokens` is already uncached input; `completionTokens` is total output *including* `reasoningTokens`.
     - **Gemini:** `promptTokens` is uncached input; `completionTokens` (`candidatesTokenCount`) and `reasoningTokens` (`thoughtsTokenCount`) are disjoint.
     - **Anthropic / OpenRouter:** Normalized into explicit disjoint buckets:
       - $T_{\text{uncached\_in}}$: Uncached prompt tokens
       - $T_{\text{cache\_read}}$: Cache-hit input tokens
       - $T_{\text{cache\_write}}$: Cache-write input tokens
       - $T_{\text{out\_std}}$: Non-reasoning completion tokens ($\max(0, \text{completionTokens} - \text{reasoningTokens})$ for OpenAI/DeepSeek; $\text{completionTokens}$ for Gemini)
       - $T_{\text{reasoning}}$: Reasoning tokens
       - $T_{\text{total}} = T_{\text{uncached\_in}} + T_{\text{cache\_read}} + T_{\text{cache\_write}} + T_{\text{out\_std}} + T_{\text{reasoning}}$
3. **Exact Micro-USD Cost Formula (Fractional Rates, Rounded per Step):**
   Given `XiamModelTariff` rates in **USD per 1M tokens** (which equals **micro-USD per token**, stored as `NUMERIC(14,6)`):
   $$\text{cost\_micro} = \text{round}\Big( T_{\text{uncached\_in}} \cdot R_{\text{prompt}} + T_{\text{cache\_read}} \cdot R_{\text{cache\_read}} + T_{\text{cache\_write}} \cdot R_{\text{cache\_write}} + T_{\text{out\_std}} \cdot R_{\text{comp}} + T_{\text{reasoning}} \cdot R_{\text{reasoning}} \Big)$$
   *(If a model has $R_{\text{reasoning}} = 0$ but reports $T_{\text{reasoning}} > 0$, $R_{\text{reasoning}}$ defaults to $R_{\text{comp}}$).*
4. **Per-Step Accounting & Mid-Run Failure Preservation (`app/Ai/Orchestration/ProcessXiamRun.php`):**
   - Before each provider generation step, `ProcessXiamRun` snapshots `(provider_driver, model_id, tariff_id, rate_snapshot_json)` onto `XiamRunStep` via `XiamRunExecutionBudget::beginProviderStep()`.
   - When a step completes, `completeProviderStep()` records that step's disjoint token counts and `step_cost_micro` idempotently.
   - **Terminal Settlement:** On run completion—**or** when a later step fails/cancels after an earlier step already completed—`UsageBudgetService::settleFromCompletedSteps($run->id)` sums all completed `XiamRunStep` receipts for that run and settles `reserved_tokens` and `reserved_cost_micro` onto `xiam_usage_reservations` (`STATE_SETTLED`).
   - If a provider call times out or aborts mid-flight with unknown provider billing, the reservation transitions to `STATE_UNKNOWN` (never `STATE_RELEASED`) until reconciled by the Admin Office. `STATE_RELEASED` is used only when zero provider steps were dispatched or the provider rejected the request before inference (e.g. HTTP 400/401/429 pre-inference).
5. **Atomic Ask & Monetary Pool Headroom Reservation (`UsageBudgetService::reserve()`):**
   - Acquires deterministic PostgreSQL advisory locks in hierarchy order (`institution_id` -> `office`/`applicant` pool -> `actor_id`).
   - Verifies both:
     1. **Ask Headroom:** Actor daily limit (`per_staff_daily_ask_limit` + personal extensions, or `per_applicant_daily_ask_limit`), Office/Applicant pool ask cap (`office_ask_allocations[$office]` or `daily_applicant_pool_asks`), and Institutional ask ceiling.
     2. **Monetary Headroom:** Estimates a conservative pre-generation hold (`estimated_cost_micro` based on max output tokens and active tariff) and checks against `office_budget_allocations_micro[$office]` and `daily_institution_budget_micro` (summing `STATE_RESERVED`, `STATE_SETTLED`, and `STATE_UNKNOWN` rows for `today()`).

---

## 5. UI/UX Philosophy: Anti-Clutter, Progressive Disclosure & Ergonomics

All new and updated surfaces strictly follow `docs/DESIGN.md`, `docs/ui-ux-defaults-and-ergonomics-audit.md`, and `docs/PAGE-FEEDBACK-AND-TOAST-AUDIT.md`:

1. **AI Control Center (`/setup/ai-center`) — Summary First, Progressive Disclosure:**
   - **Header & Status Bar:** Shows active model badge, Circuit Breaker status pill, and two clean header buttons for `institutional_admin`: `[ Configure Provider & Model ]` (opens a slide-over Sheet/Dialog) and `[ Emergency Stop ]` (opens a Bits-UI `AlertDialog` with mandatory reason—removing native `confirm()`).
   - **3 Segmented Workspace Tabs (No Vertical Wall of Controls):**
     - **Tab 1: `Overview & Budgets` (Default):** 4 compact KPI cards (`Today's Asks`, `Today's Spend ($ USD / ₱ PHP)`, `Active Model & Latency`, `Circuit Breaker & Holds`) + Office Pool Allocation bars (for Admin) or Own-Office Staff Quota table with `[+ Extend Quota]` Dialog (for Office Leads) + Central Applicant AI toggle card (Admin only).
     - **Tab 2: `Capability Switchboard`:** Search input + collapsible domain accordions (`Applicant Portal (5)`, `Institutional Setup (10)`, `Registrar Office (3)`, `Guidance & Testing (22)`, `Shared Knowledge (4)`) showing enabled counts (e.g. `20 / 22 active`). Each row displays a **friendly human title and 1-line summary**; raw `@1` tool IDs are tucked into a subtle monospace badge. Office Leads see only their own office group.
     - **Tab 3: `Activity & Holds`:** Scoped Recent Assistant Proposals, Safety Refusals, and (for Admin) the Unknown Reservation Hold reconciliation queue.
2. **Staff Directory (`/staff/personnel`) — Uncluttered Row Actions:**
   - Primary row cells show Name/Email, Office badge, Role badge, and compact status pills (`TA Delegated`, `Setup Delegated`).
   - Secondary delegation actions (`Grant/Revoke TA`, `Delegate/Revoke Setup`) are consolidated into a clean **"Manage Access"** dropdown/dialog triggered by a single button, with a Bits-UI `AlertDialog` requiring a reason before granting or revoking Setup.
3. **Executive Dashboard (`/admin`) — Bento Summary Grid:**
   - Uses clean 2- and 3-column responsive Bento cards (`grid-cols-1 md:grid-cols-2 xl:grid-cols-3`) with accessible `<Table>` equivalents, college filter pills (`All`, `CAS`, `CBME`, `CTE`, `CCIT`), and direct Setup/Audit drill-down links.
4. **Visible Feedback & Mobile Ergonomics:**
   - Every Inertia mutation returns a redirect with shared flash toast (`success` / `error`); async model discovery renders an inline live status banner (`aria-live="polite"`) inside the Provider Sheet while preserving form inputs on validation/timeout errors.
   - All views maintain $\ge 44\text{px}$ touch targets and `0px` horizontal document overflow at `390px` mobile width.

## 6. Reviewer Refinements — Ownership, Public Homepage, and Presence

### 6.1 Capability and Setup ownership

The setup umbrella remains central Admin authority; it is not the delegation key for every setup surface. Setup delegation offers exactly the cycles, rooms, and programs capabilities. The Admin role also carries `registrar.requirements.manage` for its explicitly authorized institutional override and `communications.homepage.manage`; Registrar Admin and Registrar Clerk carry the requirements capability as their own application-requirements responsibility. `setup.institution.manage` remains an OR authority for central cycle, room, and requirements management, but is not added to selectable delegation scopes.

Program Public Profiles stay exclusively scoped to assigned active Program Head/Dean actors. The setup dashboard projects a dedicated profile-management boolean only when the actor is in the program office, has current program assignments, and passes `PROGRAM_PUBLIC_PROFILE_MANAGE`. Its card points to `/staff/programs`, not the institutional programs catalog.

### 6.2 Program Public Profiles and privacy

The Application Privacy Policy card remains on `/communications/policies`, but its access source is `communications.policies.manage`; publishing is governed by the normal scoped policy publisher authorization. Its Admin Desk placement is descriptive navigation ownership, not an exclusive Admin access restriction.

### 6.3 Seating readiness visibility

Setup readiness retains its static 23-definition registry catalog. `forInstitution(Institution $institution)` filters only `seating_arrangements` when `usesSeatingArrangements()` is false, and the query builds its stage/card projection from that filtered set. When seating is disabled, the room readiness diagnostic omits the default-arrangement check instead of emitting a fabricated passing check. When enabled, seating belongs to Testing Unit and requires `guidance.exam.schedule`.

### 6.4 Homepage Sections & Stories Studio

The staff editor lives at `/communications/homepage` and is gated by `communications.homepage.manage`. The editor manages curated public homepage sections and stories, including images and ordering; it does not grant editorial rights merely because an actor has policy or announcement publishing access. Public media is delivered by a guest GET endpoint at `/homepage/images/{media}`. All write/editor routes remain authenticated and capability-gated.

### 6.5 Staff-only live presence and device telemetry

Live presence and device telemetry is retained in `staff_presence_sessions` and joined into the existing staff-only `/staff/logs` experience through `StaffPresenceProjection`. The keepalive endpoint updates authenticated staff presence through the presence boundary; non-staff authenticated principals do not acquire a staff telemetry record. Telemetry projections must be institution/actor scoped and must not expose applicant or public-site presence.

### 6.6 Vocabulary and readiness labels

Staff-facing readiness copy uses Application Privacy Policy, Application Requirements, and Application Form Fields. Existing technical identifiers, model names, and route slugs remain stable where they are part of internal contracts; visible "Intake" wording is not presented in the Setup hub.
