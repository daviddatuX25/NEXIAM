## Why

A logged-in Registrar Clerk can reach `/applicant/portal` and see an applicant shell. The founder also reports frequent Forbidden pages after switching staff accounts and approved account-aware workspace recovery on 2026-10-19. These are navigation/session-context defects, not reasons to weaken capability checks or split the Registrar workspace.

## What Changes

- Reuse existing staff authentication/session identification to keep an authenticated staff user in the existing staff workspace. Prevent the applicant dashboard from rendering its empty applicant shell for that staff session.
- At existing staff login completion, clear saved intent and use named `staff.home` for every completed login. This founder-approved safe landing supersedes preserving staff deep links across authentication; no intended-URL authorization resolver is introduced.
- Correlate requests from an already-rendered staff page with the existing non-secret staff inactivity generation. Reject stale-generation requests before downstream actions and recover old tabs to the current workspace without replaying writes or logging out the new session.
- Keep Registrar Clerk, Registrar Admin, and Support Staff in the same Registrar workspace. GF-21 `CapabilityAuthorizer`, existing CQRS queries/actions, and capability-backed navigation continue to decide available functions and scope. Support Staff retain only their explicitly granted subset.
- Preserve actual applicant login, own-data access, and legitimate no-application states.

## Capabilities

### New Capabilities

- `authenticated-portal-boundary`: staff workspace landing, stale-tab recovery and applicant-shell separation using existing authentication and capability authority. This spec name is not a new permission or portal subsystem.

### Modified Capabilities

None in the published baseline. Existing staff and applicant domain/security contracts remain authoritative and unchanged.

## Impact

- Implementation seams under `system/`: `CompleteStaffAuthentication::handle()`, `EnsureActiveStaffSession`, `ApplicantPortalController::dashboard()`, and the existing Svelte application root/request bootstrap. Reuse `StaffSurface` and the existing shared inactivity-generation UUID.
- Focused Auth/Applicant and frontend regression tests plus a real compiled Compose account-switch smoke. No staff page redesign or new role-based routes.
- Authority: founder clarification on one Registrar workspace; FR-001; NFR-002/003/004; BR-005/007; REQ-VS-026/027; GF-21 capability/resource scope. Legacy staff dashboard versus applicant portal separation is preserved as behavior, not copied as a new guard architecture.
- Remain excluded: new surface classes, generic intended-URL resolver, role routing, all-route permission sweep, dual-profile workflow and shared-service redesign.
- No guards, grants, dependencies, schema, MFA/lease-policy changes, resets or business workflow changes. Existing global session validation gains only the stale-page generation comparison after real session validation.
