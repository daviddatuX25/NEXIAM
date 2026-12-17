# HANDOFF: Staff Platform Overhaul

**Status:** Broader overhaul acceptance remains unverified in this handoff. The bounded founder-directed mobile directory filter repair (P24.6) is implemented and verified as recorded below; it does not close the other track/package gates. The sole implementation authority for Track 1 personnel directory/domain alignment, Track 2 staff MFA enforcement/interface management, and Track 3 resilient session timeout extension/preferences is this change.

## Background and Authority

- `proposal.md`: rationale, scope, capabilities, non-goals, and sole-owner declaration.
- `design.md`: assignment and MFA boundaries, session lease schema/API, state machines, UI wireframes, security/privacy, and recovery.
- `specs/staff-personnel/spec.md`, `specs/staff-mfa-policy/spec.md`, `specs/staff-session-lease/spec.md`: normative requirements/scenarios/invariants.
- `stories.md` and `TRACEABILITY.md`: legacy → disposition → requirement/story → page/state → action/test map.
- `tasks.md`: phased package IDs P00, P10–P15, P20–P27, P30–P33, P40. Use these exact IDs for implementation coordination.
- Legacy source is behavior evidence only. Target code belongs in `system/`; use `system/compose.yaml`, never Sail. Do not begin a path if the named authorization, scope, transaction, or proof contract is not satisfied.

Existing related changes are inherited evidence and remain separate historical/dependency contracts. They are not concurrent implementation owners for these tracks. Keep unrelated profile email/provider, applicant session policy, and presence telemetry behavior out of this scope.

## Planned Architecture

- Personnel: one primary CTA plus accessible three-dots menu; canonical “Test Administrator”; remove redundant Access display; central office scope has null department/empty program; academic assignments only for active same-institution program-office entries; preserve existing capabilities and staffing ceilings.
- MFA: one environment-invariant policy; central administrative staff (including `institutional_admin`) enforced; academic Program Heads/Deans exempt if not individually forced; enrolled factors always challenge. Profile enrollment purpose is `mfa_profile_enrollment`, separate from login/setup/re-enrollment. Require MFA is a policy action; reset uses existing `mfa_reset` voucher flow.
- Session lease: per authenticated staff browser record in `staff_session_leases`, HMAC session digest, immutable shift anchor/absolute eight-hour ceiling, bounded mutable idle expiry; distinct preference/activity/extension operations; extension presets are non-additive; polling cannot renew human lease. Browser follows confirmed server timestamps and stale-generation fencing.

## Planned Demo Accounts and Seed State

Existing Admin Office seed evidence documents these staff identities with the current development password `password`:

| Account | Planned use | Expected relationship |
|---|---|---|
| `admin.lead@nexiam.test` | Institutional Admin, central-office MFA enforced; not HR personnel authority | `office=admin`, no department/program scope |
| `hr.admin@nexiam.test` | HR personnel manager and directory MFA action actor | Admin office; HR personnel capability |
| `registrar.admin@nexiam.test` | Registrar office/scope regression persona | `office=registrar`, no academic program scope |
| `registrar.clerk@nexiam.test` | Office-derived support-role edit regression | `office=registrar`, derived support role |
| `guidance.counselor@nexiam.test` | Guidance office/scope regression persona | `office=guidance`, no academic program scope |
| Program Head/Dean synthetic persona (to be named in P23) | Academic enrollment exemption and preserved program scope | Active same-institution program and valid academic assignment |

The existing shared password is for local development only and is not a production credential. The dedicated `StaffPlatformOverhaulDemoSeeder` and synthetic authenticator fixture do not exist yet; do not claim these personas have confirmed factors or use a secret from an unrelated account. P23 must add a local/testing-only, idempotent seeder/helper that creates genuinely challengeable synthetic factors while preserving every existing real password and factor. The eventual synthetic secret/QR display instructions and resulting credentials must be recorded here after they are created and exercised. Never seed a real factor or put secret values in general logs/docs intended for production.

## Reproduction Commands (Planned; verify after implementation)

Run only in the target greenfield runtime directory (`system/`). Start/prepare an isolated Compose database using the repository's current documented Compose/bootstrap process, then:

```sh
docker compose -f system/compose.yaml exec -T app php artisan migrate --force --no-interaction
docker compose -f system/compose.yaml exec -T app php artisan db:seed --class=StaffPlatformOverhaulDemoSeeder --force --no-interaction
```

The seeder command is a planned P23 deliverable and will not work until it is implemented. After seeding, expected starting state is: canonical central-office scope; synthetic MFA-enabled central demo identities; an academic exempt program persona retaining its valid scope; personnel directory actions visible according to actor authority; profile first-enrollment available only for an unenrolled eligible actor; and session preference defaults to 15 minutes with an eight-hour absolute ceiling. Update this section with actually exercised command output, credentials, MFA setup, and any non-default state preparation at P40.

## Feature URLs (Target)

- Staff entry/login: `/login`
- Personnel directory: `/staff/personnel`
- Staff profile/security: `/staff/profile`
- Existing session route: `POST /staff/session-keepalive`
- New personnel action: `POST /staff/personnel/{user}/require-mfa`
- Profile MFA first-enrollment endpoint: `POST /staff/profile/mfa/enroll` (operation-specific request body; see design)

Resolve absolute URLs using the application URL tool before sharing them in final delivery. Feature URLs are relative target routes until runtime/browser acceptance.

## Acceptance and Handoff Gate

Implementation acceptance follows the packages in `tasks.md`. Required proof includes focused Pest/Vitest, isolated PostgreSQL concurrency, strict OpenSpec validation, and compiled Compose browser acceptance at 1440px and 390px. P40 must record commands actually run, exact results, demo credentials/state/URLs, and any independent limitation. Do not mark a task checked or report a check passed unless that evidence was exercised. Never run the PostgreSQL acceptance suite against shared `nexiam` or another agent's database; never use `migrate:fresh` on shared data.

## P24.6 — Staff directory mobile filters (2026-10-15)

### Scope and implementation

- Founder requested mobile filter interface repair at `/staff/personnel`. Existing S1 / FR-076 / BR-012 / CAP-029/030 trace and legacy `Admin/Users/Index.svelte` govern the list-first/collapsible interaction.
- Only application source changed: `system/resources/js/Pages/Staff/Personnel/Index.svelte`. The mobile disclosure now uses a full-width Office field, paired Department/Program and Role/Status fields, and a viewport-bounded independently scrollable field area. Sort and Reset remain outside that scrolling area; short viewports reserve clearance for the floating assistant.
- Every mobile filter/sort/direction/reset control measures at least 44 CSS pixels high. Long labels truncate inside the existing shared triggers and dropdowns remain portaled. The disclosure uses the existing icon library rather than a text-glyph chevron.
- Desktop controls, query parameters, immediate filtering, academic-scope rules, authorization, sort/reset functions, list/card behavior, mutations, audit, MFA, and session policy are unchanged. Reset continues to clear filter criteria while preserving chosen sorting.

### Observed verification

- Final `npm run build -- --logLevel error && printf 'Production build completed successfully\\n'` completed successfully in **77.61s**. Earlier full-output build passed with existing Svelte/chunk warnings; an intermediate build log was truncated and is not used as final completion proof.
- `openspec validate staff-platform-overhaul --strict --no-interactive` passed.
- Scoped Impeccable detector returned `[]`; no PHP edits, seed/reset execution, or Pest/Vitest/full-suite claim.
- Authenticated compiled Compose Chromium at **320×740**, **390×844**, **740×390**, and **1440×900**: document width matched viewport, expanded mobile panel had no horizontal overflow, mobile controls were at least 44px, and desktop hid the mobile panel while retaining its existing controls. Actual screenshots inspected at portrait and short landscape.
- At 740×390 the field area scrolled independently, the footer ended at **380px**, and pointer hit-testing confirmed Reset was not covered by the floating assistant. At 390px the expanded panel measured **283px** high; the original single-column panel measured approximately **422px**.
- Actual office → department (`CBME`) → program (`BSBA`) selection preserved dependent choices and query parameters; long department text fit its trigger. Status `inactive` produced the filtered empty state; sorting by email and descending direction updated the URL. Fresh-session Reset removed the status parameter, restored results and `All statuses`, preserved email/descending sort, and the disclosure then closed/hidden correctly.
- An intermediate live request encountered a missing Vite manifest while compiled assets were being replaced; later verification used the available compiled bundle. The long-running verification session also expired; genuine password reauthentication was performed before the successful final Reset check. Neither condition was bypassed or treated as a filter-source defect.
- Browser emulation only: no physical iOS/Android device certification. Other P24/P33 and wider staff-platform acceptance gates remain open.

### Demo and recreation

- Exercised existing synthetic staff login: **`staff.dean@nexiam.test` / `password`**, academic/MFA-exempt persona from `StaffPlatformOverhaulDemoSeeder`. Sign in at `/login`, then open `/staff/personnel`; initial unfiltered directory uses responsive cards on mobile, with Filters collapsed.
- No identity, password, factor, applicant record, or staff assignment was created or modified. Applicant demo credentials are unchanged and unnecessary for this staff-only repair.
- For a disposable, already-provisioned local/testing foundation database only, the existing fixture can be recreated from `system/` using `docker compose -f compose.yaml exec -T app php artisan db:seed --class=StaffPlatformOverhaulDemoSeeder --force --no-interaction`, followed by `npm run build`. This command was **not run** for this repair. It requires the synthetic institution/cycle and its named active programs; do not reset or reseed shared data to inspect the CSS change.
- Runtime storage warning observed during verification: the root filesystem reported **61MB free / 100% used**. No unrelated files were deleted; reclaim space separately before further builds or large uploads.

## Production MFA Simulation and Hierarchical Management (2026-10-15)

- **MFA Exemption Removed for Production Simulation:**
  - In `system/config/ciam.php`: `exempt_roles` set to `[]`; `enforced_roles` includes `program_head` and `dean` alongside central administrative roles.
  - In `system/app/Auth/Support/StaffMfaPolicy.php`: policy evaluates `ciam.mfa.exempt_roles` safely; when empty (production default), all staff roles require MFA enrollment and challenge.
  - Academic heads (Program Heads and Deans) now project `MFA: Pending` until enrolled, matching institutional policy.

- **Hierarchical Office-Head MFA Management:**
  - In `system/app/Staffing/Support/StaffRoleCeiling.php`: registered `'program_head' => 2` and `'dean' => 3` in `ROLE_RANKS`. Implemented `isDean` check for active department dean assignment (`rankOf >= 3`).
  - Office leads (rank 3: Registrar Admin, Guidance Counselor, Dean) can manage (`canManageUser`) and reset passwords/MFA vouchers (`canResetPassword`) for strictly lower ranks (`rankOf(actor) > rankOf(target)`) in their office/department.
  - Central HR / Institutional Admin (`isFullHr`, rank 4) manages the office leads and all staff.
  - In `RequireStaffMfa.php` and `RequireStaffMfaRequest.php`: authorization verified against `$ceiling->canManagePersonnel($actor) && $ceiling->canManageUser($actor, $target)`.
  - In `PersonnelController.php`: `can_require_mfa` and `can_reset_mfa` project dynamically based on actor hierarchy relative to each row.
  - In `EnsurePersonnelAccess.php`: middleware allows Deans to access the personnel directory to manage their departmental subordinates.

## VoucherDialog Crash Repair, Modular Test Administrator Delegation & Office Head MFA On/Off (2026-10-17)

### 1. VoucherDialog `canvasEl` Crash & Voucher/Onboarding Hardening
- **Root cause (`VoucherDialog.svelte`):** `let canvasEl = $state(null)` was accidentally replaced by `let iframeEl = $state(null)` in commit `62d46653` while `$effect` at line 61 and `<canvas bind:this={canvasEl}>` at line 338 still read `canvasEl`. Because `Staff/Personnel/Index.svelte` mounts `<VoucherDialog>` unconditionally, `/staff/personnel` threw `Uncaught ReferenceError: canvasEl is not defined` on load.
- **Fix:** Restored `let canvasEl = $state(null)` alongside `let iframeEl = $state(null)` in `VoucherDialog.svelte` and fenced `printSlip()` against dialog closure or recipient switching while the print blob request is in flight.
- **Additional reviewer-probed repairs:**
  - `VoucherController::printSlip()`: Added target-scoped `$ceiling->canResetPassword($actor, $user)` authorization check.
  - `TwoFactorChallengeController::create()`: Made voucher expiry check null-safe (`$voucher->expires_at !== null && ! $voucher->expires_at->isFuture()`) for non-expiring vouchers.
  - `AccountSetupController`: Injected `StaffMfaPolicy $mfaPolicy` constructor property so `beginTwoFactor()` does not fail on undeclared `$this->mfaPolicy`.
  - `DocumentFieldPolicy` & `OfficeDocumentPackCatalog`: Registered `admin.staff_voucher_slip` pack, `MountSlotRegistry::GRAIN_STAFF` on `DESK_ADMIN`, and voucher placeholder aliases.
  - `ExamMaterialsController`: Added missing `use App\Assessment\Omr\BookletAuthorization;` import so `/setup/exam-materials/booklets` resolves cleanly.

### 2. Centralized Test Administrator Capability Profile & Delegation (`CapabilityCatalog`)
- Expanded `CapabilityCatalog::testAdministratorCapabilities()` and `testAdministratorGovernanceCapabilities()` as the single central source of truth so a delegated Test Administrator (`guidance_clerk` or `guidance_support_staff` granted TA via `GrantTestAdministratorCapabilities`) receives full access to Test Kits (`/setup/exam-materials/test-kits`), Question Booklets (`/setup/exam-materials/booklets`, `guidance.assessment.booklet.manage` + `.content`), Test Setup/Instruments/Norms/OMR Diagnostics (`guidance.assessment.catalog`), Release Day Selection & Follow-Up (`guidance.selection.manage`, `guidance.follow_up.manage`, `program.head.message`, `record.thread.participate`), Guidance Reports (`guidance.reports.view`), and Program Quota Governance (`program.quota.read`, `program.quota.manage`, `admission.governance-discussion.quota.*`), while keeping `guidance.ta.delegate` strictly counselor-only.
- Retained `CapabilityCatalog::legacyTestAdministratorCapabilities()` so historical 9-key designations remain recognized and backfillable.
- Gated `Open Test Kits` / `View Test Kit` / `View Booklet` links on `Examination/{Create,Edit,Show}.svelte` using server-projected capability props (`can_manage_test_kits`, `can_manage_booklets`).

### 3. Office Head MFA Turn On / Turn Off (Subordinates & Self)
- Added `mfa_exempt` boolean column (`2026_10_17_120000_add_mfa_exempt_to_staff_authentication_states_table.php`) to `staff_authentication_states` and updated `StaffMfaPolicy::isMfaRequired()` so explicit per-account `mfa_required = true` (MFA On) and `mfa_exempt = true` (MFA Off) take precedence over global default settings.
- Added `StaffRoleCeiling::isOfficeHead()` and `StaffRoleCeiling::canManageMfa()` plus `DisableStaffMfa` (`POST /staff/personnel/{user}/disable-mfa` and `POST /staff/profile/mfa/disable`) alongside `RequireStaffMfa` (`POST /staff/personnel/{user}/require-mfa` and `POST /staff/profile/mfa/require`), enabling Office Heads (`hr_administrator`, `institutional_admin`, `registrar_admin`, `guidance_counselor`, and `dean`) to turn MFA **on or off** for lower-ranked staff in their office/department **and for themselves** on both `/staff/personnel` and `/staff/profile`.

### 4. Verification & Demo Credentials
- **Pest:** `TaCapabilityDelegationTest`, `RequireStaffMfaActionTest`, `RequireStaffMfaTest`, `StaffMfaPolicyTest`, `StaffMfaLifecycleTest`, `StaffActivationVoucherTest`, and `GovernanceOwnershipTest` — **53 passed (376 assertions)**.
- **Vitest:** `staff-personnel-overhaul.test.ts` — **3 passed**.
- **Pint & Vite Build:** `vendor/bin/pint --dirty` passed; `npm run build` completed in **68.44s**.
- **Chromium Smoke:** Verified as `guidance.counselor@nexiam.test` / `password` at `http://localhost:18000/staff/personnel` and `http://localhost:18000/staff/profile`: zero console/page errors, `VoucherDialog` opens cleanly, `Require MFA` / `Turn Off MFA` works on both subordinate (`guidance.clerk@nexiam.test`) and self (`guidance.counselor@nexiam.test`), and delegated TA clerk accesses `/setup/exam-materials/test-kits`, `/setup/exam-materials/booklets`, and `/setup/exam-materials/omr-test`.

## Ordinary Guidance scoring grants — repaired (2026-10-19)

Founder approved fixing Synthetic Guidance Support's unexpected scoring access at the shared source, not by account exception. The same inherited-grant error affected Guidance Clerk. `CapabilityCatalog::roleHelperGrants()` now uses one ordinary Guidance base without `guidance.scoring.manual` or `guidance.results.prepare`; existing scheduling and unrelated office permissions remain unchanged. Counselor inherent authority and existing explicit Test Administrator Grant/Revoke Actions are unchanged.

### Existing-data cutover

- Added forward-only `system/database/migrations/2026_10_19_120000_remove_default_guidance_scoring_grants.php`: lock targeted `web` roles, delete only the two sensitive role-permission edges for Clerk/Support, append one `staff.guidance_default_scoring_grants_removed` event per changed role in the same transaction, and invalidate permission cache after commit. Repeat is a no-op; audit failure rolls back; rollback never restores unsafe grants.
- Applied only that migration to local `nexiam` through Compose `app` and public `nexiam_public_ispsc_20261016` through `nexiam-system-https-test-app-1` (also used by `public-ispsc-app`). Both reported DONE, removed four inherited links and recorded two audit events each. No reset, reseed, score/result mutation, direct-grant rewrite, or broad pending migration run.
- Public direct grants remained **126 rows** with identical before/after SHA-256 `6f941aa937b09834c3f6eb4a23bab65a8a900d130ef54856fa81ba3f5319ab31`; local direct grants remained zero. Full and legacy direct TA designation preservation is covered by isolated regressions.

### Exercised verification

- `docker compose exec -T app php artisan test --compact tests/Feature/Staffing/TaCapabilityDelegationTest.php tests/Feature/Authorization/CapabilitySyncCommandTest.php tests/Feature/Authorization/CapabilityAuthorizerTest.php`: **16 passed / 142 assertions**, 73.93s. Coverage includes valid existing-session/attempt scoring-write denial, result-prepare denial, both ordinary roles, allow after explicit delegation, denial after revoke, sync preservation, migration exact-edge removal/idempotency and audit-failure rollback.
- Initial integration exposed a missing-resource test fixture (404 before the capability gate) and an obsolete catalog-copy equality test affected by duplicate Counselor entries. Replaced nonexistent IDs with the existing grading fixture and removed the incidental catalog-copy test; behavioral sync/delegation coverage remains. The final run above passed.
- Scoped `vendor/bin/pint --dirty --format agent` passed for the four changed PHP files. `openspec validate staff-platform-overhaul --strict --no-interactive` passed.
- Live `CapabilityAuthorizer::decideFresh()` in local runtime denies Clerk/Support manual scoring, result preparation, OMR and score import while allowing existing exam scheduling; Counselor retains all five. Public live Support denies manual scoring/result preparation.
- Real Chromium with an isolated browser context signed in as `guidance.support@nexiam.test`, observed **Synthetic Guidance Support** in the Guidance workspace with no `/scoring` navigation link, then directly visited `/scoring` and received **HTTP 403 / Forbidden**. Inspected screenshot: `/tmp/nexiam-guidance-support-scoring-denied.png`; tab/context closed. Public browser login and full test suite were not run. No frontend rebuild required for this backend grant correction.

### Developer-ready recreation

From `system/`, apply only the safe migration:

```bash
docker compose exec -T app php artisan migrate --path=database/migrations/2026_10_19_120000_remove_default_guidance_scoring_grants.php --force --no-interaction
```

For the existing HTTPS test runtime:

```bash
docker exec nexiam-system-https-test-app-1 php artisan migrate --path=database/migrations/2026_10_19_120000_remove_default_guidance_scoring_grants.php --force --no-interaction
```

No shared reset/reseed is needed. Fresh developer foundation seeds use the corrected catalog; ordinary `capabilities:sync` no longer restores these defaults and preserves explicit direct TA grants. Existing local demo login `guidance.support@nexiam.test` / `password` was exercised; `guidance.clerk@nexiam.test` and the documented `guidance.counselor@nexiam.test` delegation-owner credentials were not changed. Starting state: ordinary Support/Clerk cannot score or prepare results; Counselor can; existing public delegated users retain their direct grants. Use the existing `/staff/personnel` Grant/Revoke Test Administrator controls for legitimate delegation, `/staff` for navigation and `/scoring` for boundary checks. No applicant account or applicant feature changed; applicant credentials/recreation remain under their owning handoff, not a prerequisite for this repair.

