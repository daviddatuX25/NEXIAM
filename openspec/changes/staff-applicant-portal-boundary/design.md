## Context

The preceding browser investigation proved that a clerk signed in through `/login` reaches `/staff`, but the same valid session can open `/applicant/portal` and render Applicant Menu with only public links. `ApplicantPortalController::dashboard()` renders `Applicant/Portal` with `page_state = empty` when its applicant projection is null. That empty state is appropriate for a real applicant without an application, not for a staff session.

`CompleteStaffAuthentication::handle()` establishes a staff session and then honors `url.intended`. This permits an old destination to survive login without destination authorization. The founder's precise intermittent trigger is not yet attributed; regression proof must distinguish this risk from the reported symptom.

Founder corrections: Registrar Clerk/Admin/Support share one existing workspace. On 2026-10-19 the founder additionally approved safe staff landing and old-tab recovery after account switching. The amendment below supersedes earlier exclusions only for that bounded generation-correlation behavior.

## Goals / Non-Goals

**Goals:** land each completed staff login at its current `/staff` workspace; recover stale staff pages without executing actions as the new account; stop staff applicant-shell rendering; preserve capabilities and real applicant behavior.

**Non-Goals:** separate role portals; role-name authorization; new grants/guards; intended-URL policy engines; all-route permission audit; dual-profile workflows; changed MFA/expiry/lease policy; automatic write retries; blanket 403 redirects; notification/QR/Xiam redesign.

## Decisions

### 1. Reuse authentication to select the workspace, GF-21 to authorize its functions

Use the existing validated staff session and `App\Auth\Support\StaffSurface` identification. Do not add a second actor classifier, capability catalog, or role-specific portal URL. The existing `staff.home` route resolves the user's staff workspace; Registrar staff continue through the same Registrar layout and navigation.

`CapabilityAuthorizer` and existing CQRS query/action checks remain decision authority for functions and resource scope. A navigation link is only a reflection of that authority. Fixing the destination grants no new access: Support Staff cannot acquire Clerk/Admin functions by reaching `/staff` or typing a direct URL.

Alternative rejected: portal-per-role or new surface subsystem. Both solve a different problem and duplicate existing boundaries.

### 2. Fix the two existing routing/rendering seams

- In `system/app/Auth/Actions/CompleteStaffAuthentication.php`, clear `url.intended` after successful establishment and redirect to named `staff.home`. All completed staff logins use this safe landing, including previously legitimate staff deep links; this deliberate tradeoff avoids restoring another account's workspace or introducing a destination resolver.
- In `system/app/Http/Controllers/Applicant/ApplicantPortalController.php`, check the existing staff-session predicate at the beginning of `dashboard()`. A valid staff session returns a redirect to named `staff.home` before the applicant projection or empty-state rendering. Adjust the method's response type for that redirect as required. Invalid/expired staff sessions remain governed by the existing security middleware; never bypass it.
- Trace the actual login/entry-link journey. If an existing public/shared link selects the applicant destination for this staff session, correct that selector using existing session/auth information and cover the reproduced case. Do not rewrite all Home/Notifications/Messages consumers merely because they exist. No new workspace chooser.

Use symbol references before source edits where a language server exists; record unavailable PHP LSP rather than claiming references were resolved. Do not group/reclassify routes or change their capability authority.

### 3. Preserve applicant and staff behavior outside the defect

Real applicants still use existing key/birthdate or voucher login and the applicant portal. A genuine applicant without an application retains the existing empty state. Own-attempt, release/state, capability checks, permitted mutation transactions, idempotency, and audit remain unchanged.

The dashboard/login routing performs navigation only. Authentication and denial audits remain intact. The stale-request fence below rejects a mismatched rendered context before domain commands, so no new domain transaction, idempotency receipt or after-commit effect is introduced. It must never clear, renew or log out the new session.

### 4. Fence stale staff requests and recover tabs

Reuse the existing `auth.staff_inactivity_generation`, already shared by `HandleInertiaRequests`. It is correlation metadata, not a credential or capability. While a staff page is mounted, same-origin Inertia, shared Axios and fetch requests carry `X-Staff-Generation` with that rendered page's generation. Normal document navigations/downloads without this header retain their current behavior.

After existing authentication/MFA/version/lease validation, `EnsureActiveStaffSession` compares a nonempty supplied generation against the current session. A mismatch returns HTTP 409 with `{error: "staff_account_changed"}`, `Cache-Control: no-store`, and `X-Inertia-Location` targeting named `staff.home`; downstream controllers/actions do not execute. A stale staff header against a now-applicant session must likewise not execute as that applicant. Do not accept a mismatched generation by updating the page identity in place.

The application root publishes only the non-secret generation to origin-local browser storage. Other mounted staff tabs recover with `location.replace('/staff')` on a different generation, resume or a pre-visit mismatch. This is a navigation hint only: server authorization remains authoritative even if storage is unavailable or manipulated. Header fencing still covers delayed cross-tab signals; transport handling must preserve request headers, exclude external origins and never replay a rejected mutation.

If an old tab has already returned to the staff `/login` during sign-out, it listens for the next completed staff-generation signal and reloads `/staff` through normal server authentication. Do not apply this recovery to public pages or `/applicant/login`. Remove the prior staff request headers on a genuine guest-page transition so the next login is not fenced as stale work.

Account-change 409 must navigate, not invoke idle-expiry logout against the new account. Keep real 401/expired/revoked handling unchanged. Clean up lifecycle listeners/interceptors. No polling, new endpoint, stored identity or credentials. A genuinely denied request from the current generation remains 403 with its existing denial audit.


## Legacy → requirements → story → page trace

| Evidence / disposition | Requirement and story | Target page/state | Proof |
|---|---|---|---|
| Legacy `routes/web.php`, `AuthController::store()`, and `PortalAuthController::store()` distinguish staff dashboard from applicant portal. PRESERVE workspace separation; REWRITE intended-login behavior to always land `/staff` under founder's 2026-10-19 decision. | FR-001, BR-007, REQ-VS-026/027. As staff, after switching accounts I reach my workspace, not the previous account's page. | Existing staff completion and applicant dashboard; valid staff redirects before projection. Existing ready/empty applicant states remain. | Login with old staff/applicant intent; direct applicant-dashboard recovery; real applicant regression. |
| GF-21 and founder-confirmed shared Registrar workspace. PRESERVE current capability/own-resource CQRS enforcement. | NFR-002/003/004. As Support Staff, I use the same workspace but only explicitly granted functions. | Existing Registrar navigation and queries/actions; allowed functions remain allowed, denied functions remain denied. | Existing capability tests plus representative Clerk/Admin/Support shared-workspace acceptance; no role-routing tests. |
| Existing greenfield shared inactivity UUID, global session validator and Svelte application root; no equivalent safe legacy cross-tab isolation. REWRITE correlation only, not authz/MFA/lease policy. | FR-001; NFR-002/003/004; BR-005/007. As staff switching accounts, an old tab cannot submit work as my new account. | Root generation guard, same-origin transport headers, pre-controller stale-request fence. Recovery reloads `/staff`; actual denied/expired states remain authoritative. | Mismatched read/write 409 without action execution/session clearing; matching-generation allowed/denied checks; actual two-tab switch; no mutation replay. |

Detailed Given/When/Then cases are in the existing spec file. No new page layout is introduced. Redirects render no applicant content, genuinely denied functions retain existing errors, and failed authentication is never relabeled as successful navigation.

## Risks / Trade-offs

- Original entry trigger is unknown → distinguish the proven dashboard defect from the saved-intent risk; trace the journey during implementation instead of declaring a cause without evidence.
- An easy role-name check would duplicate authorization → use existing staff session identification only; no Clerk/Admin branches.
- Broad cleanup could destabilize shared auth work → limit changes to login/dashboard routing and generation correlation at existing client/server seams; do not change MFA, leases, grants or unrelated consumers.
- Simplification must not weaken access → keep existing GF-21/CQRS gates untouched and verify representative allowed/denied staff functions and applicant ownership.

## Migration Plan

1. Add focused existing Auth/Applicant regressions and client lifecycle/transport regressions; observe fail-before at the actual seams.
2. Repair login/dashboard routing and the existing global staff validator's stale-generation branch; implement root/transport recovery. No schema or grant migration.
3. Run affected tests in Compose, scoped Pint, frontend checks and production build; exercise actual compiled account switching, stale tabs, capability denial and applicant separation without shared reset/reseed.
4. Record observed results, safe fixture/recreation details and limits in HANDOFF and the master checkpoint. A source/build rollback requires no data rollback.

## Open Questions

No permission or workspace-policy decision remains open. Account-change signal/header ordering and actual switching paths require verification; they are not authority to weaken authentication or build a role-routing subsystem.
