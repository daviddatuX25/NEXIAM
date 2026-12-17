# Identity domain use-case audit

## Scope, authority, and inspected sources

Inventory owner: `action-core-authority-realignment` (inventory only). The implementation behavior contract is the approved `openspec/changes/staff-authentication-and-onboarding/` change and its `staff-authentication` spec; the session-generation behavior is separately recorded under `staff-session-generation-and-background-alerts/`. This audit does not authorize implementation changes. Evidence hierarchy remains founder decisions and verified evidence, master reference, GF contracts, owning OpenSpec, tests, then legacy evidence.

The assigned surface is the 42 fixed identity route IDs in `identity-routes.json`: Google OAuth, shared login/logout, voucher activation and account setup, staff personnel and profile, delegated Test Administrator (TA) grants, keepalive, and two-factor challenge. Every route is accounted for below. The principal source trace includes:

- `system/app/Providers/FortifyServiceProvider.php:10-23`; `system/app/Auth/Pipeline/ValidateStaffPrimaryCredentials.php:12-35`; `system/app/Auth/Pipeline/RedirectIfStaffTwoFactorAuthenticatable.php:15-56`.
- `system/app/Auth/Actions/BeginStaffAuthentication.php:11-35`; `CompleteStaffAuthentication.php:10-27`; `EstablishStaffSession.php:10-21`; `ConsumeStaffTwoFactorChallenge.php:14-124`; `AuthenticateGoogleCallback.php:18-147`.
- `system/app/Http/Controllers/Auth/AuthenticatedSessionController.php:14-56`; `GoogleAuthController.php:9-22`; `TwoFactorChallengeController.php:14-66`.
- `system/app/Http/Controllers/Staff/AccountSetupController.php:28-296`; `PersonnelController.php:30-240`; `VoucherController.php:18-91`; `ProfileController.php:35-324`; `TestAdministratorController.php:13-42`.
- `system/app/Staffing/Actions/RedeemStaffActivationVoucher.php:13-91`; `IssueStaffActivationVoucher.php:15-96`; `RevokeStaffActivationVoucher.php:12-52`; `SetStaffSetupPassword.php:12-47`; `ConfirmStaffTwoFactorEnrollment.php:12-106`; `CreateStaffAccount.php:16-103`; `UpdateStaffAssignment.php:12-74`; `ActivateStaffAccount.php:12-48`; `DeactivateStaffAccount.php:15-84`; `GrantTestAdministratorCapabilities.php:14-53`; `RevokeTestAdministratorCapabilities.php:14-44`; self-password, email, recovery, and MFA actions listed in `identity.json`.
- `system/app/Authorization/CapabilityAuthorizer.php:14-123`; `system/app/Staffing/Support/StaffRoleCeiling.php:12-264`; `EligibleTaRecipients.php:14-85`; `system/app/Http/Middleware/EnsurePersonnelAccess.php:15-42`; `EnsureActiveStaffSession.php:14-48`.
- `system/resources/js/Components/kit/IdleTimeoutGuard.svelte:19-163,444-482`; `system/routes/web.php:146-180`.
- Contract/test pointers are given on cards and in `identity.json`.

### Authorization authority and conflicts

GF-21's `CapabilityAuthorizer` is the decision authority: default deny, persisted permission grants as data, optional office/institution/cycle/program scope, and fresh-principal re-resolution where callers request it. Spatie role and permission APIs are persistence/helper mechanisms, not an independent role-based authorization authority. `EnsurePersonnelAccess` and `StaffRoleCeiling` allow either `hr.staff.manage` or `office.support_staff.manage`; downstream role/scope rules constrain office operators. The TA route has `capability:guidance.ta.delegate` middleware and each grant/revoke action independently checks that same capability. This is duplicated enforcement of one application capability, not two authority systems.

Separately, `StaffRoleCeiling` uses helper-role-derived office rank and target office as additional personnel-command ceilings: support < clerk < office lead < HR; office actors manage only strictly lower ranks in their own office; self-management belongs on `/staff/profile`. HR may manage any staff and reassign permanent roles. Support roles derive from office, rather than being selectable. On deactivation, the final active HR guard blocks removing the last active HR account. These rules are not substitutes for GF-21 capability checks.

MFA role policy is a distinct authentication policy (`StaffMfaPolicy` / `config/ciam.php`), not authorization to business capabilities. The handoff reports enforced HR/Registrar/Guidance roles and exempt Program Head/Dean/Secretary roles, while confirmed factors always require challenge. The current policy file itself was not inspected here; see uninspected dependencies.

## Use-case cards

### UC-IDN-001: Authenticate and end a staff session

- **Actor, capability, scope:** Staff candidate with active staff profile, correct email/password; login is an authentication boundary, not a business capability authorization. Login UI also links applicants to their separate `/applicant/login` entry.
- **Trigger/prerequisites:** `GET /login`, then Fortify's route-mounted `POST /login`. Route throttle is five/minute. Fortify package routes are ignored and the app provides its own pipeline.
- **Normal branches:** Candidate lookup by email, password hash verification, and `staffProfile->isActive()` succeed. Confirmed factor routes to restricted pending challenge (UC-IDN-005); unconfirmed role requiring MFA enters `mfa_enrollment`; unconfirmed exempt role completes login. `EstablishStaffSession` logs in, regenerates session ID, clears pending attempt ID, sets `auth.surface=staff`, stores `auth.session_version`, and creates fresh `auth.staff_inactivity_generation`. Successful login is audited.
- **Alternate/denied/stale:** Unknown account, wrong password, or no active staff profile throws generic auth validation error. A locked/inactive/suspended actor is rejected by active-profile gate; no separate locked-state branch was found. Applicant-only principal is redirected to applicant schedule by shared login controller, a handoff to admissions, not part of the staff flow. A staff session with absent/inactive profile is invalidated by `EnsureActiveStaffSession`. Session-version mismatch logs out, invalidates session, regenerates CSRF token, and redirects to login. Remember option is handled through Laravel's remember cookie, not browser storage. Logout invalidates session and regenerates token; redirect selects applicant or staff login based on account class.
- **State/owner/audit:** Fortify pipeline, `CompleteStaffAuthentication`, and `EstablishStaffSession`; session ID rotation and session-generation start on successful auth. Audit events identify staff/applicant logout branch.
- **Evidence:** `StaffAuthenticationTest.php:7-69`; `StaffLoginIngressTest.php:13-89`; `StaffSessionEpochTest.php:13-68`; `StaffInactivityGenerationTest.php:16-49`. Tests inspected only.
- **Gaps:** No runtime evidence; route-level rate throttle tested/observed status is not asserted here. Applicant auth mechanics and any lockout policy are outside identity.

### UC-IDN-002: Redeem staff voucher and complete activation/recovery setup

- **Actor/scope:** Target staff member possessing a one-use HR-issued token or fallback. Issuance is restricted to HR or office lead for a target inside hierarchy/scope (see UC-IDN-003); the staff member is not authenticated as a full staff principal until completion.
- **Trigger/prerequisites:** Landing `GET /staff/activate`; `POST /staff/activate` accepts 10-char public reference and either 32-hex token or fallback credential. Redeem action normalizes reference and fallback and locks voucher row.
- **Normal path:** Voucher is valid and unused; redemption marks it used and creates session-bound setup attempt. Attempt purposes include activation, password reset, and MFA reset. Password step locks attempt, validates pending phase/expiry/session digest, hashes password, timestamps password set, and closes setup step. MFA enrollment begins with a temporary secret/QR payload, limited 10-minute pending-factor lifetime, confirms six-digit TOTP, stores factor/recovery credentials via owning action, then yields one-time recovery codes. Completion checks purpose/readiness and mandatory MFA policy, writes activation-completed/audit state, establishes staff session, and redirects to `/staff`.
- **Alternates and failures:** Missing, expired, revoked, redeemed voucher rejects. Token/fallback mismatch increments failure count under lock; after five failures it applies a 15-minute block. Reissue/revocation invalidate pending attempts bound to the prior voucher. Wrong setup purpose, missing/mismatched/expired attempt, session-binding mismatch, password-phase mismatch, invalid TOTP, or required-but-unconfirmed MFA blocks completion. MFA reset clears confirmed/pending factor and unused recovery codes on redemption, but the inspected reset branch does not advance `session_version`; whether existing authenticated sessions should be revoked is unresolved. It does not imply staff account reactivation. Completion behavior is inline in `AccountSetupController.php:183-253`.
- **State/owner/audit:** `RedeemStaffActivationVoucher`, `SetStaffSetupPassword`, `ConfirmStaffTwoFactorEnrollment`, and inline setup completion own transitions. Setup attempts are session-bound, expiring, and phased. Voucher digests are persisted; one-time issuance response is no-store. Audit event is written for successful activation/MFA enrollment; audit sink internals not traced.
- **Evidence:** `StaffAccountSetupTest.php:29-50` asserts password setup, attempt completion, setup completion, and authentication; `:52-100` tests QR and TOTP/recovery issuance; `:102-135` covers pre-existing-password MFA setup. `StaffActivationVoucherTest.php:18-45` asserts HR issue, digest-only token/fallback state and audit; `:47-80` covers token/fallback redemption; `:82-135` covers reuse, expiry and five-failure lockout. `StaffActivationEmailTest.php:12-81` covers invite, reissue, and pending-attempt invalidation. Tests inspected only.
- **Gaps:** PostgreSQL concurrent redemption assertions cited by owning handoff were not inspected. The delivery worker/provider is unobserved. Setup UI retry/cancel behavior is not exhaustively reviewed.

### UC-IDN-003: Manage staff accounts, assignments, activation, and vouchers

- **Actor/capability/scope:** HR with `hr.staff.manage` can manage any staff. Office personnel require the appropriate capability and can manage only strictly lower rank targets in their office; self, peer, other office, and higher rank are denied. Office staff creation derives the office support role; only HR may choose permanent role helpers/reassign role helpers. Password reset by directory is HR or office lead, for a lower-rank same-office target; self password changes are in profile (UC-IDN-004).
- **Trigger/prerequisites:** Personnel index/create/edit and create/update/activate/deactivate actions. Index is office filtered for non-HR, searchable, role-filtered, and paginated 15 records. Displayed controls such as manage/reset/delegate flags are projections, not authorization.
- **Normal path:** Create a user + staff profile through `CreateStaffAccount`, assignment update through `UpdateStaffAssignment` (role sync separately HR-only), or activate/deactivate target. Issue, reissue, or revoke voucher for activation/password reset/MFA reset. Voucher issue/reissue uses same action; reissue invalidates prior outstanding voucher/setup credentials. Returned voucher is one-time data and no-store; optional mail is sent through mail facade.
- **Alternate/denied/stale:** Missing staff profile, invalid roles, empty role list, rank/office mismatch, self-target, missing personnel capability, unauthorized reset, final-active-HR deactivation, redeemed voucher revocation, or voucher-target mismatch returns denied/error. Deactivation atomically sets inactive state, increments session epoch, revokes unused vouchers and pending attempts, records audit; middleware rejects prior staff session. Re-activation marks status active but does not establish a new session. Updating a password through directory advances epoch.
- **State/owner/audit:** Staffing Actions own transactional mutations/audit; controllers and requests are adapters. GF-21 authorizer decides capabilities; role helpers shape staffing rank/assignment only. Voucher issue transaction locks state, supersedes outstanding vouchers of same purpose and pending attempts, persists digests, and records audit.
- **Evidence:** `PersonnelLifecycleTest.php:8-50` asserts HR seed and office-filtered directory index; `:78-135` covers valid/invalid HR role/helper creation; `StaffSessionEpochTest.php:28-73` deactivation epoch/revocation; `StaffActivationVoucherTest.php:18-45` HR issue; `StaffActivationEmailTest.php:12-` invite/reissue.
- **Gaps:** Listed management tests do not exhaust every hierarchy, reassignment, HR last-active, and persistence-failure branch. No runtime or email-delivery evidence.

### UC-IDN-004: Maintain own profile and security settings

- **Actor/scope:** Authenticated staff acting on own profile, independent of HR directory authority. Profile projection includes staff scope, avatar, directory details, password/MFA/Google state, pending email, and remaining recovery-code count.
- **Triggers:** `GET /staff/profile`; updates to avatar, directory details, name, password, email, provider link, and MFA/recovery through profile routes.
- **Normal path:** Avatar/directory/name changes update own data. Password change requires current password, and fresh non-replayed TOTP if a factor is enrolled; current session is updated to new epoch while other sessions become stale. Email change request checks password/TOTP, cancels any prior pending request, persists expiring token digest, then queues notice to new address; confirmation GET is safe/no-store and confirmation POST requires session principal, current password and enrolled TOTP. Cancel removes pending email change. Recovery code regeneration requires current password and TOTP if enrolled, revokes old unused generation, creates eight digest-only single-use codes in new generation, returns no-store. Re-enrollment requires current password and expires pending TOTP after 10 minutes. Google unlink requires local password, current password, and fresh TOTP when enrolled.
- **Alternates/errors:** Email duplicate/current-equals-new, expired/revoked/cancelled/invalid token, wrong password/TOTP, missing factor prerequisites, invalid avatar input, and recovery code reuse deny/fail. Passkeys are not represented by the assigned route set; no passkey workflow is described. Google identity mismatch is UC-IDN-007.
- **State/owner/audit:** Individual profile controllers/actions own mutations; email confirmation persists token digest and updates identity/linked provider state; self-password increments session version and writes audit. These are not directory-management actions.
- **Evidence:** `StaffProfileErgonomicsTest.php:52-237` asserts profile projections, valid/invalid presets, photo upload/cleanup, directory update and ownership isolation; `StaffWorkstationAndGoogleBindingTest.php:76-` authenticated Google bind sequence; `StaffTwoFactorAuthenticationTest.php:81-106` one-time recovery consumption.
- **Gaps:** Email-change/password/re-enrollment endpoint tests are not included in these precise pointers; actual message delivery/provider outcomes are unobserved. Passkeys are not represented in the assigned routes.

### UC-IDN-005: Complete or cancel MFA challenge; recovery and enrollment branches

- **Actor/prerequisites:** Candidate whose primary password or voucher proof created a pending attempt; challenge attempt must be incomplete, unrevoked, unexpired, session-bound, and linked to active staff with current auth epoch and factor generation.
- **Normal path:** GET renders challenge only for eligible pending attempt. POST accepts exactly one of six-digit TOTP or recovery code. TOTP is checked against current factor and anti-replay step; recovery-code digest is locked, checked against current generation and unused state, then atomically consumed. Successful attempt closes and delegates session establishment; remember intent is preserved.
- **Branches:** Missing/both fields, malformed/incorrect/replayed TOTP, invalid/consumed/revoked recovery code, expired or session-mismatched attempt, missing state/user, inactive staff, stale session-version/factor-generation all reject. DELETE challenge revokes incomplete pending attempt and clears session pointer, then returns to login. Enrollment routes are shared with UC-IDN-002 and own-profile re-enrollment with UC-IDN-004.
- **Owner/evidence:** `ConsumeStaffTwoFactorChallenge` owns transaction/locks; enrollment owner is `ConfirmStaffTwoFactorEnrollment`. Exact tests: `StaffTwoFactorAuthenticationTest.php:43-79` challenge, correct TOTP and replay rejection; `:81-117` single-use recovery code and cancellation; `StaffLoginIngressTest.php:13-70` enforced enrollment and MFA gate; `StaffMfaPolicyTest.php:27-61` policy roles; `StaffAccountSetupTest.php:52-100` enrollment and recovery issuance. No tests run.
- **Gaps:** Client UI retry/error states and physical authenticator/device behavior were not observed. Owning session-generation handoff records historical tests and Chromium observations, but they are not runtime evidence for this audit.

### UC-IDN-006: Keep alive and inactivity timeout

- **Actor/scope:** Authenticated web user invokes keepalive; the inactivity widget is driven by staff session-generation shared props. Do not assume endpoint itself checks `auth.surface=staff`.
- **Normal path:** Frontend records activity from mouse/keyboard/click/scroll/wheel/touch events, warning after 13 minutes and expiry/logout after 15 minutes. Warning offers immediate logout or keepalive. Keepalive has an 8-second client timeout and calls `POST /staff/session-keepalive`; route writes `auth.last_keepalive` timestamp to session and returns `{status: ok, session_active: true}`. Session generation survives page reload but changes on successful login. Terminal expiry replaces workstation with expired card and attempts logout.
- **Alternate/error:** Guest keepalive is denied. Request abort/timeout surfaces keepalive error; endpoint response still does not prove staff epoch/status remains valid on subsequent request. Inactivity guard timer reconciles wall-clock deadlines, and generation change resets the episode. The expired component is visual concealment, not a proven secure interaction lock: the owning session-generation handoff records possible keyboard reachability/overlay risk while logout is pending or fails. Native background timer, OS notification/audio, and device behavior remain unverified here.
- **Evidence:** `StaffWorkstationAndGoogleBindingTest.php:43-56` endpoint authenticated/guest; `StaffInactivityGenerationTest.php:16-49` generation creation/reload stability. UI source `IdleTimeoutGuard.svelte:19-163,444-482`.

### UC-IDN-007: Bind/authenticate a Google identity

- **Actor/scope:** The OpenSpec contract says initial linking requires authenticated staff session or active redeemed-HR-voucher proof. The inspected callback explicit-link branch checks only `Auth::user()` before creating the provider identity; it does not locally assert a staff profile, and no voucher-proof branch appears. The callback route uses `web` middleware. This is a source/spec conflict; applicant-session reachability is a boundary risk, not resolved here.
- **Normal/denied branches:** Subject and email must be valid, email verified, domain allowed. Existing active bound subject branches to MFA policy; unlinked subject without actor returns login error. An existing subject bound to another actor is rejected; current owner sees already-linked status. Provider email text alone never links. Google unlink is a separate profile action requiring current password and, if enrolled, fresh TOTP.
- **Evidence:** `StaffGoogleAuthenticationTest.php:16-90` asserts no auto-link for unlinked exempt and enforced staff; `:92-137` asserts unverified email, denied domain, and unknown email; `:139-180` checks existing binding logs in without another identity. `StaffWorkstationAndGoogleBindingTest.php:58-74` no auto-link and `:76-98` authenticated link. No live provider evidence.
- **Gap/disposition:** Resolve the source/spec and applicant reachability conflict before presenting Google identity binding as contract-aligned. OAuth/provider behavior is unexercised; use-case disposition is `blocked`.

### UC-IDN-008: Delegate Test Administrator capability set

- **Actor/scope:** Only an actor authorized for `guidance.ta.delegate`; target must be active, Guidance office, role helper `guidance_clerk` or `guidance_support_staff`, and cannot be actor. Guidance counselor is inherent source of capability, not a delegated role. HR/Registrar/other actors are not authorized merely by rank or role name.
- **Normal path:** Personnel projection marks `inherent`, `delegated`, or `none`; grant action directly grants each `CapabilityCatalog::testAdministratorCapabilities()` permission and records audit, without assigning `test_administrator` role. Repeated grant if all delegated capabilities exist is idempotent/no-op. Revoke removes test administrator set and audits; target remains staff account.
- **Denied path:** Missing delegate capability, self-target, inactive/out-of-office/ineligible role target denies. Middleware and action both check delegate capability. Authority at downstream operation remains the same GF-21 `CapabilityAuthorizer`; role label is not authority.
- **Evidence:** `TaCapabilityDelegationTest.php:39-100` checks counselor grant, capability-set persistence without role assignment, downstream proctor assignment and denial after revoke; `:102-135` covers HR/Registrar/cross-office denials and hidden HR controls. `CapabilityAuthorizerTest.php:9-73` asserts default-deny, persisted grant decisions, unauthenticated denial, and middleware behavior.
- **Gaps:** No runtime grant/use/revoke scenario supplied; downstream operation/duty contract remains examination-owned.

## Assigned route coverage (all 42 fixed IDs)

| Route ID | Route | Use case | Classification / disposition |
|---|---|---|---|
| R0040 | GET auth/google | UC-IDN-007 | Source reviewed, OAuth redirect |
| R0041 | GET auth/google/callback | UC-IDN-007 | Source reviewed, validation/binding/MFA branches |
| R0042 | GET auth/google/redirect | UC-IDN-007 | Source reviewed, alternate redirect |
| R0190 | GET login | UC-IDN-001 | Source reviewed, login page |
| R0191 | POST login | UC-IDN-001 | Source reviewed, Fortify pipeline |
| R0192 | POST logout | UC-IDN-001 | Source reviewed; applicant branch handed to admissions |
| R0469 | GET staff/account-setup | UC-IDN-002 | Source reviewed |
| R0470 | POST staff/account-setup/complete | UC-IDN-002 | Source reviewed |
| R0471 | POST staff/account-setup/password | UC-IDN-002 | Source reviewed |
| R0472 | POST staff/account-setup/two-factor | UC-IDN-002, UC-IDN-005 | Source reviewed |
| R0473 | POST staff/account-setup/two-factor/confirm | UC-IDN-002, UC-IDN-005 | Source reviewed |
| R0474 | GET staff/activate | UC-IDN-002 | Source reviewed |
| R0475 | POST staff/activate | UC-IDN-002 | Source reviewed |
| R0478 | GET staff/personnel | UC-IDN-003 | Source reviewed |
| R0479 | POST staff/personnel | UC-IDN-003 | Source reviewed, create action and request validation |
| R0480 | GET staff/personnel/create | UC-IDN-003 | Source reviewed |
| R0481 | PUT staff/personnel/{user} | UC-IDN-003 | Source reviewed, assignment/role-sync actions and validation |
| R0482 | POST staff/personnel/{user}/activate | UC-IDN-003 | Source reviewed |
| R0483 | POST staff/personnel/{user}/deactivate | UC-IDN-003 | Source reviewed |
| R0484 | GET staff/personnel/{user}/edit | UC-IDN-003 | Source reviewed |
| R0485 | POST staff/personnel/{user}/grant-ta | UC-IDN-008 | Source reviewed |
| R0486 | POST staff/personnel/{user}/revoke-ta | UC-IDN-008 | Source reviewed |
| R0487 | POST staff/personnel/{user}/vouchers | UC-IDN-003 | Source reviewed |
| R0488 | POST staff/personnel/{user}/vouchers/reissue | UC-IDN-003 | Source reviewed |
| R0489 | DELETE staff/personnel/{user}/vouchers/{voucher} | UC-IDN-003 | Source reviewed |
| R0490 | GET staff/profile | UC-IDN-004 | Source reviewed |
| R0491 | POST staff/profile/avatar | UC-IDN-004 | Source reviewed, preset/upload/initials action |
| R0492 | POST staff/profile/directory | UC-IDN-004 | Source reviewed, field validation and own-profile action |
| R0493 | DELETE staff/profile/email/cancel | UC-IDN-004 | Source reviewed |
| R0494 | GET staff/profile/email/confirm/{token} | UC-IDN-004 | Source reviewed; confirmation display only |
| R0495 | POST staff/profile/email/confirm/{token} | UC-IDN-004 | Source reviewed; mutation after credential checks |
| R0496 | POST staff/profile/email/request | UC-IDN-004 | Source reviewed, password/TOTP and pending-email branches |
| R0497 | POST staff/profile/google/unlink | UC-IDN-004, UC-IDN-007 | Source reviewed |
| R0498 | POST staff/profile/mfa/re-enroll/begin | UC-IDN-004, UC-IDN-005 | Source reviewed |
| R0499 | POST staff/profile/mfa/re-enroll/confirm | UC-IDN-004, UC-IDN-005 | Source reviewed, expiry/TOTP/recovery replacement |
| R0500 | POST staff/profile/mfa/recovery-codes | UC-IDN-004, UC-IDN-005 | Source reviewed |
| R0501 | PUT staff/profile/name | UC-IDN-004 | Source reviewed |
| R0502 | PUT staff/profile/password | UC-IDN-004 | Source reviewed |
| R0513 | POST staff/session-keepalive | UC-IDN-006 | Source reviewed |
| R0522 | GET two-factor-challenge | UC-IDN-005 | Source reviewed |
| R0523 | POST two-factor-challenge | UC-IDN-005 | Source reviewed |
| R0524 | DELETE two-factor-challenge | UC-IDN-005 | Source reviewed |

Route coverage is complete for the fixed assignment and classifications are per route in `identity.json`; complete mapping is not proof that all code was reviewed or behavior runtime-validated. GET|HEAD pairs remain one Laravel route entry as in snapshot. No assigned route is excluded.

## Non-HTTP entrypoints and scheduled/background activity

| Entry | Source | Use cases | Scope boundary |
|---|---|---|---|
| Fortify login pipeline | `system/app/Providers/FortifyServiceProvider.php:10-23` | UC-IDN-001, UC-IDN-005 | Framework routes ignored; application login POST uses custom pipeline. Internal package behavior not independently reviewed. |
| Activation invitation email | `system/app/Http/Controllers/Staff/VoucherController.php:20-70` | UC-IDN-002, UC-IDN-003 | Controller optionally calls mail facade; delivery/provider outcome unobserved. |
| Email-change verification mail | `system/app/Staffing/Actions/RequestStaffEmailChange.php:101-103` | UC-IDN-004 | Queued after transaction; queue worker/provider not reviewed. |
| Capability grants/seeds | `system/app/Authorization/CapabilityAuthorizer.php:9-14`; role grant tests include `ActorScopeTest.php:36-46` | UC-IDN-003, UC-IDN-008 | Authorization decisions are GF-21 based; seed/sync invocation set not exhaustive. |
| Staff identity seeder | `system/database/seeders/DatabaseSeeder.php:15-29,35-60`; `system/database/seeders/StaffIdentitySeeder.php:12-150` | UC-IDN-003 | Listed by test/demo seeder sets; synthetic account mutation/reset was not executed and credentials are omitted. |
| Capability catalog seeder | `system/database/seeders/CapabilityCatalogSeeder.php:11-26` | UC-IDN-003, UC-IDN-008 | Creates capability rows and syncs helper grants; execution was not performed. |
| `capabilities:sync` CLI | `system/app/Console/Commands/Foundation/SyncCapabilitiesCommand.php:19-40` | UC-IDN-003, UC-IDN-008 | Reconciles capability catalog and helper grants idempotently; command was not run. |
No identity-specific scheduled command or callback consumer was found in targeted searches of `app/Console`, `app/Jobs`, `routes/console.php`, and seeders. This is search-limited, not a claim that none exists. Voucher/attempt expiry is checked on request/use; a background expiry transition was not discovered. Email queue workers/providers were not inspected or exercised.

The 536-route denominator is the captured runtime route inventory only; static public files and conditional production-only routes remain outside it and were not audited as routes by this assignment.

## Cross-domain handoffs and unresolved contracts

| Origin | Handoff | Trigger / observed contract | Open boundary |
|---|---|---|---|
| UC-IDN-001 | Admissions | Shared login redirects an applicant-only account to `applicant.schedule`; shared logout redirects it to `applicant.login`. `AuthenticatedSessionController.php:21-56`. | Applicant access-key/birthdate auth, recovery and session semantics belong to admissions and were not audited here. |
| UC-IDN-008 | Examination | Delegated capabilities unlock downstream Guidance exam/proctor operations; `TaCapabilityDelegationTest.php:39-100` source asserts delegated clerk proctor assignment and denial after revoke. | Examination owns operation capability/duty validation and transaction; no live execution evidence. |
| UC-IDN-003 | Staff domains | Office/role/program assignment, status, and auth epoch affect future scope/session access. `UpdateStaffAssignment.php:32-73`; `DeactivateStaffAccount.php:22-82`. | Domain-specific downstream projection and authorization consequences are not enumerated exhaustively here. |

## Activity diagrams

Source-derived flows only; no live provider, user-device, email delivery, or runtime timing claim is implied.

### Staff login, onboarding, and MFA

```mermaid
flowchart TD
  subgraph Candidate[Staff candidate]
    A([Entry: login or voucher activation])
    P[Submit email/password]
    V[Submit voucher reference and token or fallback]
    F[Submit TOTP or recovery code]
    X[Cancel MFA challenge]
  end
  subgraph Web[HTTP adapter and Fortify]
    B{Password and active staff profile valid?}
    C{Confirmed factor?}
    D{Policy requires enrollment?}
    E[Create bound pending MFA attempt]
    G[Create voucher-bound setup attempt]
    H{Challenge GET has live, bound attempt?}
    I{Exactly one MFA credential supplied?}
    J[Revoke pending attempt and clear pointer]
    K([Exit: login])
  end
  subgraph Identity[Identity actions and auth state]
    L[Check voucher expiry, revocation, reuse, lockout]
    M{Voucher valid?}
    N[Consume voucher atomically]
    O[Set password and/or enroll factor]
    Q{MFA valid, active user and current epoch/factor?}
    R[Consume recovery code or advance TOTP replay step]
    S[Establish session, rotate id, store epoch and fresh inactivity generation]
    T([Exit: staff home])
    U([Denied: validation/login])
    W([Expired/stale: return to login])
  end
  A --> P --> B
  B -- no: unknown/bad password/inactive --> U
  B -- yes --> C
  C -- yes --> E --> H
  H -- no --> W
  H -- yes --> F --> I
  I -- no --> U
  I -- yes --> Q
  Q -- no: wrong/replayed code, inactive or stale attempt --> U
  Q -- yes --> R --> S --> T
  C -- no --> D
  D -- yes --> E
  D -- no --> S
  A --> V --> L --> M
  M -- no: expired/revoked/redeemed/blocked/mismatch --> U
  M -- yes --> N --> O
  O -- required factor confirmed and setup valid --> S
  O -- required factor missing/expired/invalid --> U
  E --> X --> J --> K
```

### Personnel lifecycle, epoch revocation, and delegated duty

```mermaid
flowchart TD
  subgraph Manager[HR or office manager]
    A([Entry: personnel list/create/edit])
    B[Request create/update/activate/deactivate/voucher]
    C[Request TA grant or revoke]
  end
  subgraph Personnel[Capability and personnel owners]
    D{GF-21 personnel capability allowed?}
    E{Target within hierarchy and office scope?}
    F{Final active HR or self/peer/higher target?}
    G[Create/update account, assignment or role helper]
    H[Issue/reissue/revoke voucher]
    I[Set inactive and advance session epoch]
    J[Set active]
    K{guidance.ta.delegate allowed?}
    L{Target active Guidance clerk/support and not self?}
    M[Grant/revoke Test Administrator capability set]
    N([Denied with domain error])
  end
  subgraph Staff[Staff session and downstream work]
    O[Existing staff request checks active profile and epoch]
    P{Profile active and epoch matches?}
    Q([Exit: staff session continues])
    R([Exit: logout and re-authentication required])
    S[Downstream examination action checks capability/duty]
    T{Required capability/duty still present?}
    U([Exit: downstream operation allowed])
    V([Exit: downstream operation denied])
  end
  A --> B --> D
  D -- no --> N
  D -- yes --> E
  E -- no --> N
  E -- yes --> F
  F -- unsafe target/last HR --> N
  F -- allowed --> G
  G --> H
  G --> I --> O --> P
  P -- yes --> Q
  P -- no --> R
  G --> J --> O
  A --> C --> K
  K -- no --> N
  K -- yes --> L
  L -- no --> N
  L -- yes --> M --> S --> T
  T -- yes --> U
  T -- no after revoke --> V
```

## Manual disposition

**Explain with caveat.** The source and assigned route denominator support a finite account of staff login, MFA, activation/recovery, HR personnel boundaries, profile changes, session timeout, and TA delegation. Distinguish code/test evidence from actual runtime evidence; no runtime observations are supplied. Keep applicant authentication with admissions; do not claim passkeys, physical authenticator behavior, mail delivery, Google provider availability, all possible locked-account behavior, or complete edge-case closure. Never reproduce credentials, voucher tokens, TOTP secrets, recovery codes, applicant personal data, or provider secrets. See `identity.json` for machine-readable route coverage, source/test pointers, non-HTTP entries, handoffs, and explicit uninspected dependencies.
