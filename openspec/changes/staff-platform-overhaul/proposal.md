# Change: Staff Platform Overhaul

## Why

NEXIAM's staff identity and personnel surfaces need one coherent contract across directory administration, multifactor authentication (MFA), and workstation-session continuity. The current design evidence describes useful legacy journeys, but the greenfield target must retain their legibility while replacing loose UI actions and implicit state with capability-authorized, auditable, concurrency-safe commands.

### Track 1 — Personnel Directory Modernization & Domain Alignment

The `/staff/personnel` list currently gives each row two equally prominent 9.5rem actions. That makes routine navigation visually compete with secondary administration, consumes table/card space, and does not scale as delegation and lifecycle actions accumulate. Replace these with one clear primary action and an accessible three-dots overflow menu; keep every authorized action available within the menu and preserve the legacy index-first, separate Create/Edit journey.

Use the canonical designation **Test Administrator**, not casual “TA,” in staff-facing labels. Remove the redundant **Access** column/section when the same access state is already represented by roles/designations and status. Keep assignment vocabulary meaningful: role/designation remains distinct from capabilities and office. Central Admin, Registrar, and Guidance accounts must not inherit academic department/program scope through stale defaults or hidden form fields; the legacy academic taxonomy string “Guidance Office CAS BSIT” is leakage, not valid central-office scope. Academic department/program assignment belongs only to program-office personnel and must reference active same-institution programs. Existing office-wide capability behavior must remain institution/office scoped rather than being “fixed” with broad permission grants.

### Track 2 — Staff MFA Enforcement & Interface Management

Authentication security must not change between local/testing and production. Remove local/testing policy bypasses, include `institutional_admin` in centrally enforced MFA roles, and enforce MFA for administrative staff. Academic Program Heads and Deans remain enrollment-exempt unless explicitly forced for an individual; an already-enrolled factor still requires a challenge. The exemption is an enrollment policy, never a bypass of an existing factor or a source of authorization.

Fix the profile security UI's `Show.svelte` request-payload omission so user-entered current-password/verification-code values actually reach the intended server endpoints. In personnel management, provide an auditable **Require MFA** action and reuse the established reset-voucher purpose/flow to **Reset MFA Voucher** without exposing factor secrets, weakening proof, changing roles, or silently replacing an enrolled factor. Separate optional first-time profile enrollment from account setup and factor replacement; consumers must be purpose-bound so a profile-enrollment attempt cannot authenticate a login or complete onboarding.

### Track 3 — Resilient Session Timeout Extension & Preferences

The current client inactivity warning has no user-selected extension presets and must not be the authority for session lifetime. Offer `+15m`, `+30m`, and `+1h` in the warning dialog, plus workstation timeout preferences of `15m`, `30m`, or `60m` in `PreferencesMenu`. Preferences select the idle duration; they do not add time to a granted extension.

Use an atomic server-side staff session lease: each authenticated staff session has an immutable shift anchor and immutable absolute expiry no later than eight hours after that anchor, with a mutable idle deadline bounded by that expiry. An extension sets a new idle deadline relative to the server's current time, bounded by the absolute ceiling; repeated clicks are not additive. Trusted human interaction may renew the idle lease according to the selected preference, but notification polling, background refreshes, and synthetic activity must never renew the human lease. Browser tabs consume server-confirmed deadlines, not optimistic client clocks.

## What Changes

- Modernize the personnel list's action hierarchy, canonical terminology, redundant access display, office/program filters, and central-office assignment handling while preserving table/card support and legacy Create/Edit flows.
- Make one central role-policy decision consistent across environments: HR and institutional administration require MFA; academic Program Heads/Deans are enrollment-exempt unless a fresh individual forced-MFA flag applies. Confirmed factors always challenge.
- Add safe profile first-enrollment request/confirm adapters, correct profile payload construction, and audited personnel Require MFA/reset-voucher controls.
- Add `staff_session_leases`, lease lifecycle actions, a typed projection/status interface, human-interaction renewal and explicit extension API semantics, workstation preference support, and fail-closed timeout UX.
- Keep notification/presence telemetry independent of the human session-lease timeline.
- Preserve central-office scope integrity using forward-only, audited normalization; preserve valid academic records and historical identities/factors.

## Capabilities

### New Capabilities
- `staff-personnel`: safe, scoped personnel directory behavior and canonical office/academic assignment boundaries, including MFA controls.
- `staff-mfa-policy`: environment-invariant role/individual MFA policy, challenge behavior, and purpose-bound profile enrollment/reset controls.
- `staff-session-lease`: atomic staff idle leases, bounded extensions, workstation preferences, and secure browser-session synchronization.

### Modified Capabilities
- Existing staff authentication and personnel behavior is refined by these capabilities; this proposal does not authorize unrelated profile/email/provider changes or a broad authentication rewrite.

## Non-Goals

- Changing institutional roles, capabilities, office rank ceilings, program ownership, or permission grants to work around scope defects.
- Using Spatie roles as the authorization decision authority; `CapabilityAuthorizer` remains authoritative.
- Removing a confirmed MFA factor because its role is exempt, or introducing factor replacement/recovery flows outside the specified controls.
- Resetting or auto-enrolling real staff MFA factors during seeding; moving/transferring user identities; deleting personnel records.
- Making a timeout preference extend the absolute shift ceiling; adding time cumulatively; allowing poll/heartbeat traffic to count as human activity.
- Changing applicant/public session policy, or exposing staff session presence/lease details to applicants.
- Adding unrelated profile fields, avatar upload, global visual redesign, or a concurrent implementation owner in the older staff changes.

## Ownership and Readiness

This is the sole owning OpenSpec change for all three tracks. Existing staff-authentication, staff-preferences, staff-personnel, staff-account-profile-security, and Admin Office changes are inherited behavior/evidence and their shipped boundaries remain intact; they are not concurrent implementation owners for this work. Implementation is authorized only through the phased tasks and must preserve the legacy → disposition → requirement/story → page/state → OpenSpec → tests trace. The required trace, stories, page states, security boundaries, acceptance, and developer handoff are specified in this change.