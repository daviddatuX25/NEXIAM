# Implementation Tasks: Institutional Admin Office Activation & AI Governance Engine

## Phase 1: Database Migrations, Capabilities, HR-to-Admin Realignment & Ceilings

- [x] 1.1 Create migration `2026_10_11_000001_create_institutional_setup_delegations_table.php` with foreign keys to `institutions`, `users`, `academic_cycles`, `revocation_reason`, timestamps, and partial unique index `uq_active_setup_delegation_recipient` (`ON institutional_setup_delegations (recipient_id) WHERE revoked_at IS NULL`).
- [x] 1.2 Create migration `2026_10_11_000002_create_xiam_provider_configurations_and_tariffs_tables.php` for `xiam_provider_configurations` (including `config_version`, `is_on_premises`, encrypted `custom_api_key`) and `xiam_model_tariffs` (fractional micro-USD per token `NUMERIC(14,6)` for prompt, completion, cache read, cache write, reasoning).
- [x] 1.3 Create migration `2026_10_11_000003_add_governance_monetary_and_step_columns_to_xiam_tables.php`:
  - Add `office`, `granted_by_user_id`, `extension_reason` to `xiam_usage_reservations`.
  - Add `admin_locked_tools`, `applicant_inquiry_enabled`, `applicant_self_booking_enabled`, `daily_institution_ask_ceiling`, `daily_applicant_pool_asks`, `office_ask_allocations`, `daily_institution_budget_micro`, `office_budget_allocations_micro` to `xiam_institution_policies`.
  - Add `provider_driver`, `model_id`, `tariff_id`, `rate_snapshot_json`, `cache_read_tokens`, `cache_write_tokens`, `reasoning_tokens`, `step_cost_micro` to `xiam_run_steps`.
- [x] 1.4 Create forward data migration `2026_10_11_000004_migrate_hr_office_to_admin_and_retire_legacy_setup_grants.php`:
  - Update existing `staff_profiles` where `office = 'hr'` to `office = 'admin'`.
  - Delete obsolete `registrar.setup.manage` rows from `model_has_permissions` and `role_has_permissions` so no legacy direct-grant fixture retains hidden setup authority.
- [x] 1.5 Register new atomic capabilities in `system/app/Authorization/CapabilityCatalog.php`:
  - `SETUP_INSTITUTION_MANAGE = 'setup.institution.manage'`
  - `SETUP_PROGRAMS_MANAGE = 'setup.programs.manage'`
  - `SETUP_INSTITUTION_DELEGATE = 'setup.institution.delegate'`
  - `EXECUTIVE_DASHBOARD_VIEW = 'executive.dashboard.view'`
  - `AI_GOVERNANCE_INSTITUTION_MANAGE = 'ai.governance.institution.manage'`
  - `AI_GOVERNANCE_OFFICE_MANAGE = 'ai.governance.office.manage'`
  - `AUDIT_EXPORT = 'audit.export'`
- [x] 1.6 Register `institutional_admin` in `CapabilityCatalog::personnelRoleHelpers()` and `personnelRoleDisplayNames()` (`'Institutional Administrator'`).
- [x] 1.7 Update `CapabilityCatalog::roleHelperGrants()`:
  - Define `institutional_admin` bundle (`FOUNDATION_PROBE`, `NOTIFY_READ_OWN`, `SETUP_INSTITUTION_MANAGE`, `SETUP_PROGRAMS_MANAGE`, `SETUP_INSTITUTION_DELEGATE`, `EXECUTIVE_DASHBOARD_VIEW`, `AI_GOVERNANCE_INSTITUTION_MANAGE`, `AI_GOVERNANCE_OFFICE_MANAGE`, `COMMUNICATIONS_ANNOUNCEMENTS_CAMPUS`, `COMMUNICATIONS_POLICIES_MANAGE`, `COMMUNICATIONS_POLICIES_PUBLISH`, `KNOWLEDGE_SOURCES_MANAGE`, `KNOWLEDGE_SOURCES_APPROVE`, `KNOWLEDGE_GOVERNANCE`, `AUDIT_LOGS_VIEW`, `AUDIT_EXPORT`).
  - Update `hr_administrator` bundle to include `EXECUTIVE_DASHBOARD_VIEW` and `AUDIT_LOGS_VIEW` alongside `HR_STAFF_MANAGE`.
  - Add `AI_GOVERNANCE_OFFICE_MANAGE`, `KNOWLEDGE_SOURCES_APPROVE`, and `KNOWLEDGE_GOVERNANCE` to `registrar_admin`; add `AI_GOVERNANCE_OFFICE_MANAGE` to `guidance_counselor`.
  - Remove `REGISTRAR_SETUP_MANAGE` from `registrar_admin`, `registrar_clerk`, `guidance_counselor`, and `guidance_clerk`.
- [x] 1.8 Update `system/app/Staffing/Support/StaffRoleCeiling.php`:
  - Add `'institutional_admin' => 4` in `ROLE_RANKS`.
  - Map `supportRoleForOffice('admin') => null`.
  - Replace fallback `'hr'` office literals at lines 161, 164, 174, 177, 257, 261 with `'admin'`.
  - Keep `isFullHr()` strictly checking `HR_STAFF_MANAGE` so `institutional_admin` cannot create/edit/deactivate staff accounts.
- [x] 1.9 Update `system/database/seeders/CapabilityCatalogSeeder.php` to sync the new catalog and purge retired `registrar.setup.manage` direct/role grants.

---

## Phase 2: Pipeline Seeding, Personas & Bootstrapping

- [x] 2.1 Update `system/config/seed.php`: add `admin` credential block (`SEED_ADMIN_NAME`, `SEED_ADMIN_EMAIL`, `SEED_ADMIN_PASSWORD` defaulting to `admin.lead@nexiam.test`).
- [x] 2.2 Update `system/database/seeders/StaffIdentitySeeder.php`:
  - Seed `admin.lead@nexiam.test` with role `institutional_admin` and `office: 'admin'`.
  - Update `config('seed.hr.email')` to `office: 'admin'`.
  - Preserve existing passwords and reactivate profiles idempotently.
- [x] 2.3 Update `system/database/seeders/MessagingAcceptanceDemoSeeder.php`:
  - Update `foundationStaffSeedIsOwned()` at lines 290–295 to expect `'admin'` for the HR bootstrap account so seeder replay succeeds.
- [x] 2.4 Update `system/app/Foundation/DemoPersonaCatalog.php`:
  - Add persona `admin-lead` (`role_label: 'Institutional Administrator (Lead)'`, `office: 'Admin Office'`, `rank: 4`, category `'Institutional Administration'`).
  - Update `hr-admin` category to `'Institutional Administration'` and `office` to `'Admin Office'`.
- [x] 2.5 Update `system/app/Testing/Seeders/Stages/SeedSetupStage.php` to verify Admin Lead readiness alongside institutional prerequisites.

---

## Phase 3: Audited, Idempotent Setup Delegation Engine & Personnel UI

- [x] 3.1 Create Eloquent model `system/app/Models/Staffing/InstitutionalSetupDelegation.php` with relations (`actor`, `recipient`, `revokedBy`, `cycle`) and `scopeActive()`.
- [x] 3.2 Create `system/app/Staffing/Support/EligibleSetupRecipients.php`:
  - Validate active `StaffProfile`, same `institution_id`, Rank 2 or 3 (`registrar_admin`, `registrar_clerk`, `guidance_counselor`, `guidance_clerk`), and non-self.
  - Provide `setupStatus(User $user): string` (`'inherent' | 'delegated' | 'none'`) and `canDelegate(User $actor, User $target): bool`.
- [x] 3.3 Create `system/app/Staffing/Actions/GrantInstitutionalSetupDelegation.php`:
  - Require `CapabilityAuthorizer::decideFresh($actor, CapabilityCatalog::SETUP_INSTITUTION_DELEGATE, ['institution_id' => $instId])`.
  - Inside `DB::transaction()`, lock `$actor` and `$recipient` (`lockForUpdate()`), verify eligibility and same institution.
  - Enforce idempotency: if an active `institutional_setup_delegations` row exists, ensure `[SETUP_INSTITUTION_MANAGE, SETUP_PROGRAMS_MANAGE]` are granted and return existing row.
  - Otherwise insert row, grant direct permissions, flush `PermissionRegistrar`, and record `staff.setup_delegation_granted` with `reason`.
- [x] 3.4 Create `system/app/Staffing/Actions/RevokeInstitutionalSetupDelegation.php`:
  - `handle(User $actor, User $target, string $reason)`: require fresh `SETUP_INSTITUTION_DELEGATE` and same `institution_id`, lock `$target`, mark active row `revoked_at = now()`, `revoked_by_id = $actor->id`, `revocation_reason = $reason`, revoke `[SETUP_INSTITUTION_MANAGE, SETUP_PROGRAMS_MANAGE]`, flush `PermissionRegistrar`, and log `staff.setup_delegation_revoked`. Idempotent no-op if already revoked.
  - `revokeForLifecycleChange(User $target, User $actor, string $systemReason)`: trusted internal method invoked inside `DeactivateStaffAccount`, `SyncStaffRoles`, and `UpdateStaffAssignment` when a recipient is deactivated or reassigned to an ineligible role/office/institution—without requiring HR to hold `SETUP_INSTITUTION_DELEGATE`.
- [x] 3.5 Wire `RevokeInstitutionalSetupDelegation::revokeForLifecycleChange()` into `DeactivateStaffAccount.php`, `SyncStaffRoles.php`, and `UpdateStaffAssignment.php`.
- [x] 3.6 Update `system/app/Http/Controllers/Staff/PersonnelController.php` and `system/routes/web.php`:
  - In `PersonnelController::index()`, expand the query beyond own-office when `$actor` holds `HR_STAFF_MANAGE` OR `SETUP_INSTITUTION_DELEGATE` (always bounded to `$actor->actorScope()->institutionId`).
  - Project `setup_status`, `can_delegate_setup`, and top-level `can_delegate_setup` while keeping `can_manage_personnel` and `can_manage_user` false for `institutional_admin`.
  - Replace `'hr'` fallback literals in `PersonnelController.php:90,134` with `'admin'`.
  - Register `POST /staff/personnel/{user}/grant-setup` and `POST /staff/personnel/{user}/revoke-setup` in `routes/web.php` under `middleware('capability:'.CapabilityCatalog::SETUP_INSTITUTION_DELEGATE)` outside `EnsurePersonnelAccess`.
- [x] 3.7 Update `system/resources/js/Pages/Staff/Personnel/Index.svelte` and `Create.svelte`:
  - In `Create.svelte`, default `office` to `'admin'` and replace the free-text office input with an allowlisted Office `<Select>` (`admin`, `registrar`, `guidance`, `program`).
  - In `Index.svelte`, keep primary row actions uncluttered: display compact `TA Delegated` / `Setup Delegated` status badges and consolidate `Grant/Revoke TA` and `Delegate/Revoke Setup` into an accessible **"Manage Access"** menu/dialog using Bits-UI `AlertDialog` with a required reason field and focus restoration (replacing native `confirm()`).

---

## Phase 4: Complete `REGISTRAR_SETUP_MANAGE` Consumer Cutover

- [x] 4.1 Update `system/app/Http/Controllers/Setup/Concerns/HasSetupCapabilities.php`:
  - Return `setup_institution`, `setup_programs`, `setup` (alias for `setup_institution || setup_programs`), `assessment`, `quota`, and `ai_governance`.
  - Add `requireInstitutionSetup()` (`SETUP_INSTITUTION_MANAGE`) and `requireProgramSetup()` (`SETUP_PROGRAMS_MANAGE`).
- [x] 4.2 Migrate Setup controllers, FormRequests, and Actions:
  - `AcademicCycleController`, `ApplicationWindowController`, `RoomController`, `SeatingArrangementController`, `IntakeRequirementController`, `IntakeFieldPolicyController`, `IntakeGradeFieldController`, `UpdateExamSeatingAvailabilityRequest`, `UpdateIntakeFieldPolicyRequest`, `CreateDocumentRequirement`, `SetDocumentRequirementActive` -> `SETUP_INSTITUTION_MANAGE` (`['institution_id' => $instId]`).
  - Add fresh `SETUP_INSTITUTION_MANAGE` check inside `Foundation\Actions\UpdateRoom.php`.
  - `ProgramController`, `DepartmentController` -> `SETUP_PROGRAMS_MANAGE` (`['institution_id' => $instId]`).
- [x] 4.3 Migrate Program Hub, Quota Governance Grants, Report Surfaces, Privacy & Monitoring callers:
  - `ProgramHubController.php:49,137`, `ProgramQuotaController.php:111`, and `ManageRegistrarQuotaGovernanceGrant.php:100,104,137,141`: accept `SETUP_PROGRAMS_MANAGE` / `SETUP_INSTITUTION_MANAGE` and allow issuer office in `['admin', 'registrar', 'guidance']`.
  - `DocumentSurfaceRegistry.php:108-109`: allow Registrar report-template authoring with `REGISTRAR_REPORTS_VIEW` (for `registrar_admin` or `SETUP_INSTITUTION_MANAGE`) without requiring setup delegation.
  - `AnnouncementQuery.php:97`: gate `canManagePrivacy` on `SETUP_INSTITUTION_MANAGE`.
  - `ExamMonitoringController.php:78-82`: remove residual `REGISTRAR_SETUP_MANAGE` check.
- [x] 4.4 Migrate Notification & Communication Template callers (`NotificationSetupController`, `CycleNotificationPolicyController`, `UpdateAdmissionNotificationPolicy`, `CommunicationTemplateScope`, `NotificationOccurrenceQuery`):
  - Remove hardcoded `'office' => 'registrar'` fence when evaluating `SETUP_INSTITUTION_MANAGE` (`['institution_id' => $instId]`) so Admin Lead and Setup delegates can manage master notification controls and cycle policies.
  - Preserve `REGISTRAR_APPLICATIONS_VIEW` (`office = 'registrar'`) for Registrar admissions template editing, occurrence viewing, and delivery retries alongside `SETUP_INSTITUTION_MANAGE`.
- [x] 4.5 Migrate Xiam `applicationCapabilities` in `system/app/Application/Capabilities/CapabilityDefinitions.php:135,156,175,218,240,262,307,372,428,455`:
  - Replace `REGISTRAR_SETUP_MANAGE` with `SETUP_INSTITUTION_MANAGE` (and `SETUP_PROGRAMS_MANAGE` where applicable).
  - Change `setup.rooms.update@1` (`:175-176`) to `applicationCapabilities: [CapabilityCatalog::SETUP_INSTITUTION_MANAGE]`, `authorizationMode: 'all'`.
- [x] 4.6 Update `SetupReadinessRegistry`, domain definitions, `SetupDashboardController`, `ComputeSetupReadinessQuery`, and `Setup/Index.svelte`:
  - Update `AcademicCyclesDefinition`, `RoomsDefinition`, `SeatingArrangementsDefinition`, `IntakeRequirementsDefinition`, `IntakeFieldsDefinition`, `GradeScalesDefinition`, `PublicIntakePrivacyPolicyDefinition`, `NotificationsDefinition` to `CAPABILITY = SETUP_INSTITUTION_MANAGE`, `DESK = 'admin'`.
  - Update `ProgramsDefinition`, `DepartmentsDefinition` to `CAPABILITY = SETUP_PROGRAMS_MANAGE`, `DESK = 'admin'`.
  - Update `AiCenterDefinition` to `CAPABILITY = AI_GOVERNANCE_OFFICE_MANAGE`, `DESK = 'system'`.
  - Update `SetupDashboardController::index()` admission check and default `user_desk = 'admin'` when holding `setup_institution` or `setup_programs`.
  - Update `Setup/Index.svelte` `desks` (`Admin Desk`), `cardCanOpen()`, `requiredAccess()`, and diagnostic links.

---

## Phase 5: Dedicated `/admin` Workspace, Canonical Home, Exclusive Navigation & Audit Export

- [x] 5.1 Extract reusable aggregate query classes from `StaffDashboardProjection`:
  - `system/app/Staff/Queries/AdmissionsFunnelAggregateQuery.php`
  - `system/app/Staff/Queries/AssessmentThroughputAggregateQuery.php`
  - `system/app/Staff/Queries/ProgramQuotaVarianceAggregateQuery.php` (using `QuotaReservation::committedForCycle()`)
  - Reuse these slices in both `StaffDashboardProjection` and `AdminExecutiveDashboardProjection`.
- [x] 5.2 Create `system/app/Staff/Queries/AdminExecutiveDashboardProjection.php` composing the three aggregate queries plus facility readiness, active `InstitutionalSetupDelegation` rows, and 24h/7d audit accomplishment summaries.
- [x] 5.3 Create `system/app/Http/Controllers/Staff/AdminDashboardController.php` (`GET /admin`, gated by `capability:executive.dashboard.view`) and update `HomeController.php` so Admin/HR actors holding `EXECUTIVE_DASHBOARD_VIEW` (without front-line operational views) land on the Executive Dashboard as their canonical Home.
- [x] 5.4 Create `system/resources/js/Pages/Staff/Admin/Dashboard.svelte` with Bento summary cards, college filter pills (`All`, `CAS`, `CBME`, `CTE`, `CCIT`), accessible `<Table>` equivalents, and 0px overflow at 390px mobile.
- [x] 5.5 Update `system/app/Support/Navigation/StaffNavigationBuilder.php` and `StaffLayout.svelte`:
  - Render top-level `Admin Office` section for `office === 'admin'` (`Executive Dashboard`, `Institutional Setup`, `Personnel & Staff`, `Global Audit Logs`) and suppress duplicate entries from `System`.
  - Keep single `Setup` and `Office Audit Logs` entries under `System` for delegated/operational office leads.
  - Map `admin => 'Admin Office'` in `StaffLayout.svelte`.
- [x] 5.6 Update `system/app/Http/Controllers/Staff/AuditLogController.php` and `system/app/Staff/Queries/AuditLogProjection.php`:
  - Scope `AuditLogProjection` to `institution_id`, showing all institutional events to `office === 'admin'` and domain-filtered events to `registrar_admin` / `guidance_counselor`.
  - Gate `GET /staff/logs/export` on `CapabilityCatalog::AUDIT_EXPORT`, apply active query filters, recursively mask sensitive payload keys (`password`, `token`, `secret`, `custom_api_key`, `access_key`, `birthdate`), and escape CSV formula prefixes (`=`, `+`, `-`, `@`, `\t`, `\r`).

---

## Phase 6: AI Governance, Connection-Pinned Dynamic Adapter & Progressive Disclosure UI

- [x] 6.1 Create Eloquent models `system/app/Models/Ai/XiamProviderConfiguration.php` (hidden `custom_api_key` with `'encrypted'` cast, `config_version`, `is_on_premises`) and `system/app/Models/Ai/XiamModelTariff.php`, plus `XiamModelTariffSeeder.php` seeding baseline Gemini, OpenAI, Anthropic, and DeepSeek (`deepseek-chat`, `deepseek-reasoner`) tariffs.
- [x] 6.2 Update `system/app/Application/Capabilities/CapabilityDefinitions.php`:
  - Add `governance_scope` (`applicant_central`, `institution_setup`, `registrar`, `guidance`, `shared_staff`), `display_group`, and friendly `display_title` to all 44 active `xiam_safe` tools.
  - Remove `'xiam_safe'` from the 3 retired enrollment tools (`registrar.enrollment.stamp_enrolling@1`, `.stamp_enrolled@1`, `.reverse_stamp@1`).
- [x] 6.3 Wire `applicant_inquiry_enabled` and `applicant_self_booking_enabled` from `XiamInstitutionPolicy` into `ToolPolicyGate.php`, `SurfaceProfileResolver.php`, `TurnSubmitter.php`, `AssistantToolCatalog.php`, and `ProposalService.php`, and pass explicit `$institutionId` to all 6 `EmergencyStop::active()` call sites (`TurnSubmitter`, `ProcessXiamRun`, `ProposalService`, `XiamSessionViewBuilder`, `ComputeSetupReadinessQuery`, `LaravelAiGateway::timeout()`).
- [x] 6.4 Create `system/app/Ai/Support/EndpointSecurityGuard.php`:
  - Enforce HTTPS outside `local`/`testing`, reject cloud metadata and userinfo URLs, validate all `DNS_A` and `DNS_AAAA` records against private/loopback/CGNAT/ULA/link-local/mapped ranges (allowing `localhost` only for `local`/`testing` + `ollama`), pin the validated IP via `CURLOPT_RESOLVE`, disable redirects (`withoutRedirecting()`), and enforce a 2 MB (`2,097,152` bytes) streamed response ceiling.
- [x] 6.5 Create `system/app/Ai/Discovery/ModelDiscoveryService.php` using the single versioned base-URL convention across OpenRouter (`/models` with live tariff upsert), OpenAI-compatible (`/models` including DeepSeek), Gemini (`/models`), and Anthropic (`/models`).
- [x] 6.6 Create `system/app/Ai/Adapters/LaravelAi/DynamicAiProviderResolver.php` and update `system/app/Ai/Adapters/LaravelAi/LaravelAiGateway.php`:
  - Register versioned named providers (`inst_{id}_v{ver}_{driver}`) in `config('ai.providers.*')` and evict stale cached instances via `app(\Laravel\Ai\AiManager::class)->forgetInstance(...)`.
  - Require an active `XiamModelTariff` for both primary and fallback models before activation; allow pre-first-event failover only.
- [x] 6.7 Refactor `system/app/Http/Controllers/Setup/AiControlCenterController.php` and domain Actions (`ToggleInstitutionalEmergencyStop`, `UpdateApplicantAiPolicy`, `UpdateInstitutionalAiBudget`, `ToggleAiToolAvailability`, `GrantStaffUsageExtension`, `ReconcileUnknownUsageReservation`, `UpsertModelTariff`):
  - Gate `/setup/ai-center` read access on `allowsAny([AI_GOVERNANCE_INSTITUTION_MANAGE, AI_GOVERNANCE_OFFICE_MANAGE])`.
  - Fix `"Today's Usage"` queries to filter `whereDate('created_at', today())`, subtract `'asks_extension'` credits, and group by `xiam_usage_reservations.office`.
  - Restrict global Emergency Stop, Central Applicant AI switches, pool allocations, provider/model configuration, and `admin_locked_tools` to `AI_GOVERNANCE_INSTITUTION_MANAGE`.
  - Scope Office Leads (`AI_GOVERNANCE_OFFICE_MANAGE`) to their own office's tools, staff usage ledger, quota extensions, proposals, and refusals.
- [x] 6.8 Redesign `system/resources/js/Pages/Setup/AiCenter.svelte` with progressive disclosure and anti-clutter ergonomics:
  - 3 segmented workspace tabs (`Overview & Budgets`, `Capability Switchboard`, `Activity & Holds`).
  - Slide-over Sheet/Dialog for `Configure Provider & Model` (with live `Discover Available Models` status banner and inline `Set Model Tariff` form when pricing is missing).
  - Collapsible, searchable domain accordions with friendly tool titles and Bits-UI `AlertDialog` confirmations (no native `confirm()`), deterministic toast feedback, and 0px overflow at 390px mobile.

---

## Phase 7: True Disjoint Token & Micro-Dollar Cost Accounting Engine

- [x] 7.1 Update `system/app/Ai/Adapters/LaravelAi/LaravelAiGateway.php`:
  - Normalize provider-specific `Usage` into disjoint buckets (`uncached_input_tokens`, `cache_read_tokens`, `cache_write_tokens`, `non_reasoning_output_tokens`, `reasoning_tokens`, `total_tokens`) and carry the resolved `(provider_driver, model_id, tariff_id)` snapshot on step completion events.
- [x] 7.2 Update `system/app/Ai/Orchestration/ProcessXiamRun.php` and `system/app/Ai/Runtime/XiamRunExecutionBudget.php`:
  - Call `beginProviderStep()` before each provider generation with the immutable provider/tariff snapshot.
  - Call `completeProviderStep()` on each completed generation step to persist disjoint token counts and `step_cost_micro` idempotently.
  - On terminal run completion—or when a later step fails/cancels after an earlier paid step succeeded—settle the sum of completed step tokens and micro-costs onto `xiam_usage_reservations` (`STATE_SETTLED`). Mark ambiguous mid-flight aborts/timeouts as `STATE_UNKNOWN` and release (`STATE_RELEASED`) only when zero billable inference occurred.
- [x] 7.3 Update `system/app/Ai/Policy/UsageBudgetService.php`:
  - Update `isAdministrator()` to check `AI_GOVERNANCE_INSTITUTION_MANAGE` (removing `REGISTRAR_SETUP_MANAGE` and `GUIDANCE_ASSESSMENT_CATALOG` so clerks and regular staff obey the 200-ask daily limit).
  - Update `reserve()` to acquire deterministic hierarchical advisory locks (`institution_id` -> `office`/`applicant` pool -> `actor_id`) and enforce both ask headroom and conservative pre-generation monetary headroom (`daily_institution_budget_micro`, `office_budget_allocations_micro`).
  - Update `grantExtension()` to enforce same-institution and (for Office Leads) same-office scope, persist `office`, `granted_by_user_id`, and `extension_reason`, and record `ai.usage.extension_granted`.

---

## Phase 8: Verification, Existing Suite Migration & Demo Handoff

- [x] 8.1 Migrate existing Pest tests impacted by removing `REGISTRAR_SETUP_MANAGE` from operational bundles and moving HR to `office = 'admin'`:
  - `ActorScopeTest.php`, `AcademicYearSetupTest.php`, `DepartmentSetupTest.php`, `SetupHubTest.php`, `SetupReadinessRegistryTest.php`, `GovernanceHttpIntegrationTest.php`, `PersonnelLifecycleTest.php`, `StaffNavigationTest.php`, `AiControlCenterTest.php`, `XiamTieredQuotasTest.php`, `LaravelAiGatewayAdapterTest.php`, `XiamFullSetupAndOperationsChatEvalTest.php`, and setup fixtures (`DocumentRequirementManagementTest`, `IntakeFieldPolicyTest`, `SpaceKindAndIntakeRequirementsTest`, `RoomSeatingProfileTest`, `RegistrarQuotaGovernanceGrantTest`, `DocumentRecoveryFixtures`).
- [x] 8.2 Write `tests/Feature/Staffing/AdminOfficeSetupTest.php` covering `/admin` canonical home, exclusive sidebar placement, `audit.export` PII neutralization/CSV escaping, and undelegated Registrar/Guidance setup denial across HTTP and Xiam tools.
- [x] 8.3 Write `tests/Feature/Staffing/SetupDelegationTest.php` covering cross-office recipient visibility without HR rights, idempotent grant/revoke, duplicate click protection, catalog re-sync preservation, and automatic revocation on HR account deactivation or role demotion.
- [x] 8.4 Write `tests/Feature/Ai/AiGovernanceOfficeScopingTest.php` covering Admin Umbrella vs. Office Lead tool toggles, `admin_locked_tools`, runtime applicant switch enforcement (`applicant_inquiry_enabled`, `applicant_self_booking_enabled`), and scoped staff quota extensions.
- [x] 8.5 Write `tests/Feature/Ai/DynamicModelDiscoveryAndCostAccountingTest.php` covering SSRF IP pinning/redirect blocking, 2 MB stream ceiling, `AiManager` worker cache eviction, mandatory tariff validation, provider-specific disjoint token math (OpenAI, DeepSeek, Gemini), multi-step paid usage preservation on mid-run failure, and monetary pool headroom locks.
- [x] 8.6 Create `system/database/seeders/AdminOfficeDemoSeeder.php` (keeping the default seed state undelegated as documented, with an explicit opt-in helper/command for demoing active Setup delegation), run Pint and Vitest/Pest suites from `system/`, and record verified outputs in `HANDOFF.md`.


---

## Phase 9: Reviewer Refinements — Publishing, Granular Setup, Homepage Studio & Presence

- [ ] 9.1 Register `setup.cycles.manage`, `setup.rooms.manage`, `registrar.requirements.manage`, and `communications.homepage.manage`; update role-helper bundles so Institutional Admin receives only central setup/domain and Homepage Studio access, Registrar Admin/Clerk receive requirements access, and Program Public Profile grants remain outside the Institutional Admin role.
- [ ] 9.2 Align Setup capability projection and dashboard admission/default desk behavior for cycle, room, Registrar requirements, exam scheduling, Homepage Studio, and scoped Program Public Profiles. Add exact per-capability dispatch in the Svelte readiness hub and preserve fail-closed profile access.
- [ ] 9.3 Keep the readiness registry's `all()` catalog at 23 definitions; add institution-aware filtering for disabled seating, assign seating to Testing Unit / `guidance.exam.schedule`, and update cycles/rooms/requirements/form-fields/privacy category labels and capability metadata.
- [ ] 9.4 Update Kernel tool capability declarations so cycle list/create/activate/window tools accept cycle scope OR central Admin, room create/update accept room scope OR central Admin, and readiness reads recognize cycles, rooms, Registrar requirements, and exam scheduling.
- [ ] 9.5 Register authenticated capability-gated Homepage Studio routes at `/communications/homepage` and guest public media delivery at `/homepage/images/{media}`. Add the Admin Office Homepage Studio sidebar link and include granular setup/requirements owners in Setup navigation visibility.
- [ ] 9.6 Route `/staff/session-keepalive` through the staff-presence boundary, and integrate staff-only `staff_presence_sessions` projections into `/staff/logs` without changing public or applicant-facing access.
- [ ] 9.7 Extend this change's Context 1–4 acceptance coverage, seed/demo guidance, and browser/API route evidence. Preserve existing seed credentials: Admin Lead `admin.lead@nexiam.test` / `password`; Registrar Admin/Clerk `registrar.admin@nexiam.test`, `registrar.clerk@nexiam.test` / `password`; Guidance Counselor `guidance.counselor@nexiam.test` / `password`. Record actual commands, starting states, and feature URLs after the integrated implementation is exercised.
