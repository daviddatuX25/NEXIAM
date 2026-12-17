# Design: Staff Platform Overhaul

## 1. Architectural Decisions

### 1.1 Ownership and authorities

This change owns the three tracks as one cross-cutting staff-platform contract. Laravel adapters remain thin: Form Requests validate transport shape, Actions own mutations, Queries/projections own reads, and `CapabilityAuthorizer` plus existing staffing rank/office ceilings decide access. Spatie roles supply role facts only. UI visibility is progressive disclosure, never a substitute for a fresh server decision.

Legacy `Admin/Users` pages are interaction evidence: preserve list → create/edit separation, table/card presentation, activation on the list, and familiar staff vocabulary. Rewrite identity scope, authorization, persistence, concurrency, and audit boundaries. See `TRACEABILITY.md` for sources, disposition, and acceptance mapping.

### 1.2 Personnel directory and assignment boundary

- Every row/card has one primary CTA (open/edit when permitted) and one accessible overflow menu for secondary actions. The menu retains the full permission-appropriate action set: activate/deactivate, reset MFA voucher, require MFA, delegation, and other existing lifecycle actions. Read-only rows do not show mutation affordances.
- Use **Test Administrator** everywhere user-facing; internal capability identifiers remain unchanged.
- Remove the redundant Access column/card section. Preserve distinct role/designation, status, and actual capability semantics; do not imply that access is a directly editable role.
- Keep `/staff/personnel` filter, pagination, sorting, and query-string contracts. Academic filters and assignment choices are available only for relevant program-office work. For a central office (`admin`, `registrar`, `guidance`), department is null and program scope is empty. Ignore/reject crafted central academic fields server-side and clear stale URL filters/chips on office changes.
- For `office=program`, accept only active programs belonging to the same institution. Program Head/Dean relationship derivation and existing capability restrictions remain authoritative. Office-derived support assignments remain derived, not pickable permanent roles. When editing support staff, omit the role key rather than sending an empty or fabricated permanent-role list.
- Keep assignment changes, derived-role synchronization, and associated audit/delegation cleanup in the existing transaction boundary. The scope normalization migration is forward-only and preserves old values in chained audit evidence; rollback must not restore prohibited central scope.

#### Mobile filter refinement — founder-directed 2026-10-15

This bounded presentation repair uses the existing S1 / FR-076 / BR-012 / CAP-029/030 trace in `TRACEABILITY.md`. Preserve the legacy list-first journey and collapsible mobile filters; retain current query parameters, immediate filtering, sort/reset, chips, authorization, and desktop controls. No domain mutation, transaction, audit, seed, or MFA/session-policy change is involved.

Use the existing canvas-first mobile disclosure with a full-width Office selector and paired Department/Program and Role/Status fields. Bound expanded height to the available viewport, scroll only the field grid, and keep Sort/Reset outside that scrolling area. Sort, direction, reset, and filter triggers retain at least 44 CSS-pixel touch height. Shared portaled select menus remain unclipped; trigger labels truncate internally without displacing chevrons.

Acceptance: at 320px/390px portrait and short landscape, expanded filters fit horizontally, every field remains reachable by scrolling, and Sort/Reset remain visible after scrolling the toolbar into view. At desktop, existing controls remain unchanged. Actual filter, direction, reset, and disclosure actions must work through the running authenticated page; screenshots alone do not prove their behavior.


### 1.3 MFA policy and mutation boundaries

A single `StaffMfaPolicy` decision evaluates role policy plus an individual forced-MFA flag. There is no environment conditional. Central administrative roles, including `institutional_admin`, are enforced. Academic Program Heads and Deans are enrollment-exempt by default; an individual fresh force flag overrides exemption. A confirmed factor is always challenge-required regardless of enrollment policy. Enforcement of MFA is not authorization to manage accounts.

The personnel Require MFA command locks and rechecks the target and staff security state, changes only the forced policy state, invalidates stale authentication/setup attempts and remembered authentication anchors using established security mechanisms, and records audit. An already-forced request is an idempotent no-op. It never resets an enrolled factor. Reset MFA Voucher opens the existing `mfa_reset` voucher flow directly; it does not invent a second reset mechanism.

Profile enrollment is explicitly separate from account setup, login challenge, and re-enrollment. Begin/confirm attempts bind actor, browser session, purpose (`mfa_profile_enrollment`), expected security/factor generations, and expiry. Only the profile enrollment Actions consume that purpose. Existing login/setup finalizers reject it. Enrollment returns a secret/QR/recovery codes only through a no-store response with one-time display; persistence stores protected factor material and only digests of single-use recovery codes. Existing confirmed factors and real staff identities are preserved.

### 1.4 Atomic staff session lease

One row represents one authenticated staff browser session. It is keyed by a keyed digest of the framework session identifier (HMAC using the application key), not a raw cookie/session ID. The lease is distinct from presence telemetry and does not replace the framework session or authentication epoch.

`EstablishStaffSessionLease` creates lease state only at the actual successful staff authentication finalizer. Password, bound Google, TOTP/recovery completion, approved account setup and trusted remembered restoration must use that finalizer contract. A remembered restoration must carry the verified prior human-interaction anchor; it must not copy a newly observed time into an unbound session. The strict versioned remembered credential uses a bounded `n2` format with a 32-character CSPRNG nonce and preserves existing secure multi-workstation recaller behavior. A legacy/missing lease fails closed and requires reauthentication; do not globally log out every browser based on a stale tab's cached deadline.

The server owns these timestamps:

- `shift_started_at`: immutable authentication/remembered-human-interaction anchor.
- `absolute_expires_at`: immutable `shift_started_at + 8 hours` (never beyond eight hours).
- `idle_expires_at`: mutable current human idle deadline, always `<= absolute_expires_at`.
- `last_human_activity_at`: last accepted trusted interaction time.
- `timeout_preference_minutes`: 15, 30, or 60.
- `extended_until`: most recent approved extension idle deadline, nullable and clipped to the absolute expiry.

A timeout preference determines the ordinary idle deadline (`last_human_activity_at + preference`); it does not change `shift_started_at` or `absolute_expires_at`. Extension is a distinct explicit command: `max(current idle deadline, now + preset)` clipped to the absolute expiry. It is not additive to a prior extension and repeated clicks cannot extend beyond the same server-relative target or ceiling. Human activity may renew an expired/shorter idle deadline only while the lease and absolute deadline are still valid; an expired lease cannot be revived. All mutations lock the row and recheck session digest, authentication generation, active staff identity, current time, and state before commit.

### 1.5 Lease schema

Proposed `staff_session_leases` table (engine-portable SQLite/PostgreSQL types):

| Column | Type | Constraints / meaning |
|---|---|---|
| `id` | bigint primary key | Internal key; never projected to browser as authority |
| `institution_id` | foreign key, nullable only if existing staff identity permits no institution | Scope anchor; match authenticated staff identity |
| `user_id` | foreign key to users | Cascade/revoke policy follows existing account lifecycle; indexes for lookup |
| `session_key_hash` | char(64) | HMAC-SHA-256 hex digest of framework session ID; unique |
| `auth_generation` | string/UUID | Bind to current server-owned authentication epoch/generation |
| `shift_started_at` | timestamp with timezone semantics | Immutable anchor |
| `absolute_expires_at` | timestamp with timezone semantics | Immutable shift ceiling; database/application invariant `= anchor + 8h` |
| `last_human_activity_at` | timestamp | Server-accepted trusted activity |
| `idle_expires_at` | timestamp | Current deadline, bounded by absolute expiry |
| `timeout_preference_minutes` | small integer | Check/validation allowlist `{15,30,60}` |
| `extended_until` | nullable timestamp | Last explicit extension result, not an additive duration |
| `created_at`, `updated_at` | timestamps | Standard lifecycle metadata |

Indexes: unique `session_key_hash`; `(user_id, absolute_expires_at)` for pruning; `(institution_id, user_id)` where useful to match existing query patterns. Do not add raw user-agent, IP, applicant, or location tracking to lease state. Use standard model pruning for expired rows and daily scheduler registration; no separate custom prune command. Revocation/expiry state is checked server-side; security rejection or explicit logout revokes only the current lease. Audit events omit session IDs, tokens, and factor values.

### 1.6 HTTP contracts

#### `POST /staff/session-keepalive`

Existing route name retained. Staff-surface middleware, CSRF, typed request validation, and bounded throttling apply. Contract distinguishes:

- ordinary trusted-interaction renewal / preference synchronization (allowlisted preference and current generation);
- explicit extension with `extension_minutes: 15 | 30 | 60`.

Only a human-interaction path may update `last_human_activity_at`; extension is explicit and never inferred from a keepalive ping. Notification polling and presence writes use other paths and cannot alter the lease. The response returns only safe server-confirmed values: `status`, `session_active`, `generation`, `server_now`, `shift_started_at`, `idle_expires_at`, `absolute_expires_at`, `timeout_preference_minutes`, and, where applicable, `extension_minutes` / `extended_until`. Datetimes are ISO-8601 UTC. No token/hash, factor status secret, session key, or recovery data is returned.

`401` means no authenticated principal; `403` means wrong surface/inactive/unauthorized; `409` means expired, stale generation, or mismatch requiring reauthentication/status reconciliation; `419` remains CSRF failure; `422` is invalid preference/extension shape; `429` is throttle. Errors are typed and do not claim a renewal. A read-only lease status/resume projection may be added under the same authenticated staff boundary for tab reconciliation; it is not a renewal endpoint.

#### `POST /staff/personnel/{user}/require-mfa`

Empty-body action request (no client-supplied target role/force flags). Request authorization freshly checks existing personnel capability and rank/office/resource scope. Success is a safe status projection (`required: true`, `enrolled`, `updated`, no factor values). Repeated forced state is idempotent. Denial/conflict does not expose target security secrets. Action audit identifies actor, target, institution, and outcome/reason code, not factor material.

#### `POST /staff/profile/mfa/enroll`

Purpose-scoped first-enrollment begin/confirm contract. Begin and confirm are explicit operations (e.g. `operation: begin|confirm`, confirm code plus required current-password proof according to existing local-account policy). Request is self-only, active staff surface, CSRF protected, bounded/throttled, and no-store. Begin returns the one-time provisioning URI/QR payload and expiry; confirm returns recovery codes once, then a safe confirmed status. Inputs are actually serialized by `Show.svelte`. Responses never enter shared Inertia props, analytics, logs, URL query strings, referrers, or durable browser storage. Existing re-enrollment/recovery endpoints retain their own proof contract and are not aliases for first enrollment.

### 1.7 Frontend lease and timeout behavior

The two-minute warning is driven by authoritative idle expiry. In the warning dialog provide `+15m`, `+30m`, `+1h`; acceptance sends one explicit extension request and UI updates only after a matching generation's server confirmation. Keepalive and extension requests are single-flight, bounded to eight seconds, and generation-fenced; late/aborted responses cannot resurrect expired UI.

`PreferencesMenu` includes a staff-only Workstation Idle Timeout section with `15m Standard`, `30m Extended`, and `60m Desk work`. Preference is browser-local and isolated per staff identity/browser. A confirmed server lease mirrors the preference for the active lease. Storage blocked, malformed, or stale values fall back to 15m. Other menu callers do not show timeout controls by default. Notification refresh never feeds the human activity handler.

Client states:

```text
[active]
  ├─ authoritative idle deadline enters 2-minute window ─► [warning]
  │     ├─ explicit extension accepted by server ────────► [active]
  │     ├─ trusted human activity accepted by server ───► [active]
  │     └─ deadline / server rejection ─────────────────► [expired]
  ├─ server confirms lease expired/revoked ──────────────► [expired]
  └─ deliberate logout ─────────────────────────────────► [logged_out]

[warning] ─ server status says still valid / current generation ─► [active or warning]
[expired] ─ no mutation can revive this lease; sign in again ───► [logged_out]
```

The browser may cover sensitive content immediately when its locally observed cached deadline passes, but it must not issue a global logout merely because a tab's cache elapsed. The server lease is authoritative; an explicit status reconciliation can establish whether the current lease remains valid. On confirmed expiration, lock UI synchronously, remove the countdown (never display frozen `00:00`), discard late responses, conceal underlying data, and require fresh authentication. The browser sends no ordinary renewals from timer ticks, synthetic events, notification polling, or incidental activity while the warning is open.

### 1.8 Wireframes

#### Directory table

```text
Personnel & Staff                                      [ + Create Staff ]
[ Search staff…                         ] [Office ▾] [Role ▾] [Status ▾]

Name / Email       Office       Role / Designation      Status     Actions
────────────────────────────────────────────────────────────────────────────
A. Santos          Guidance     Test Administrator      Active     [Open] [⋯]
M. Reyes            Program      Program Head · BSIT      Active     [Open] [⋯]
R. Dela Cruz        Admin        Institutional Admin     Active     [Open] [⋯]

[⋯] menu (permission-filtered): Edit · Require MFA · Reset MFA Voucher
    Delegate setup / Test Administrator (where eligible)
    Deactivate (or Activate)

No “Access” column. No academic department/program fields for central-office rows.
```

#### Personnel card mode

```text
┌────────────────────────────────────────────────────────────────┐
│ A. Santos                                         [Open] [⋯]   │
│ a.santos@example.edu                                           │
│ Guidance · Test Administrator                  ● Active       │
│ MFA: Required · Enrolled                                      │
└────────────────────────────────────────────────────────────────┘
```

Card summary preserves status and designation without a repeated Access block. The overflow menu is reachable by keyboard and has a programmatic label including the staff member's name.

#### Session warning modal

```text
┌──────────────────────────────────────────────────────────────┐
│ Your workstation session is ending soon                      │
│ Your session will expire in 01:42 unless you continue.        │
│                                                              │
│  [ +15m ]       [ +30m ]       [ +1h ]                        │
│                                                              │
│ Extension ends at 5:30 PM (shift limit: 6:00 PM)             │
│ [Sign out]                                  [Continue work]   │
└──────────────────────────────────────────────────────────────┘
```

Buttons show pending/error states; the displayed deadline changes only after a matching server response. If server deadline is clipped, explain the resulting earlier expiry. Modal is keyboard accessible, announces time remaining, and reduced-motion preferences are respected.

## 2. State and Consistency Invariants

1. A central staff assignment has `department_id = null` and no program assignment. Academic assignments are valid only for active same-institution program-office entities.
2. The actor's active institution/office/scope is re-derived server-side; no hidden field or query string establishes scope.
3. `institutional_admin` requires MFA but does not gain HR personnel management authority by that fact.
4. Program Head/Dean role exemption permits unenrolled login; existing confirmed factors and explicit individual force still require enrollment/challenge.
5. First profile enrollment cannot be consumed by account setup or login-finalization code.
6. `shift_started_at` and `absolute_expires_at` never change during lease renewal, extension, preference changes, notifications, or ordinary page requests.
7. `idle_expires_at <= absolute_expires_at`; expiry equality is denied. A lease cannot be revived once expired/revoked or when generation/session identity mismatches.
8. Extension is server-relative, non-additive, row-locked, and clipped to the hard ceiling. Preference updates are separate from extension and activity mutation.
9. Only an explicitly classified trusted human activity may renew the human lease. Notification polling, staff presence heartbeats, and other background work cannot do so.
10. A stale browser/tab cannot change or revoke another lease. Server-confirmed generation/deadline gates all cross-tab synchronization.
11. Secrets, raw session IDs, HMAC hashes, TOTP seed/QR, recovery-code plaintext, and remembered-token material are never projected or logged.
12. Row and action changes are atomic with audit. Audit failure rolls back the associated security mutation.

## 3. Security and Privacy Boundaries

- Apply the Philippine Data Privacy Act of 2012 (RA 10173) principles of transparency, legitimate purpose, proportionality, security, and retention limitation: collect only the lease state needed to protect a staff session; do not use lease records as attendance, productivity, or employee surveillance.
- Follow OWASP session-management and authentication guidance: unpredictable session credentials, server-side timeout enforcement, reauthentication after expiry/security changes, secure cookie/CSRF boundaries, no secret-bearing URLs, TLS in deployed environments, and fixed upper session lifetime. Client timers are usability aids, never policy authority.
- Separate identity authentication from capability authorization. An MFA-required role does not imply personnel-management access. Every personnel action rechecks current actor capability, institution, office rank, target eligibility, and account state.
- Use parameterized Eloquent/query-builder operations, typed requests, allowlisted duration enums, generic safe conflict messages, and rate limits for security-sensitive endpoints. Do not return factor state beyond required/enrolled/pending status.
- Audit actor/target, action, institution, timestamp, and non-sensitive result. Exclude password, TOTP secret, recovery code, raw/hashed session key, remembered nonce, and sensitive token values. One-time recovery output is no-store and not persisted in browser storage.
- Prune expired lease rows using Laravel model pruning under the documented scheduler. Revoked/current lease cleanup follows auth lifecycle. Do not add a parallel presence/location telemetry dataset.
- The migration is additive and portable. Never delete legacy personnel, factor, audit, or academic assignment data to make the migration pass. Preflight and explicitly normalize only offending central-office scope rows with chained audit evidence.

## 4. Failure and Recovery

- Invalid/stale lease or missing proof: deny protected request and require fresh login/MFA; no client-side attempt may restamp current epoch or lease.
- Network/offline during extension: retain the last confirmed deadline, show failure, do not optimistically extend. At local deadline, conceal sensitive UI; reconcile status when possible without global logout of a potentially valid shared session.
- Migration conflicts or audit failure: fail transaction; retain source assignment and expose no partial success.
- MFA begin/confirm expiry, wrong session, replay, wrong purpose, or wrong code: return a recoverable safe error and leave prior enrolled factor/recovery state intact. Recovery codes are shown only once after successful confirmation.
- Seed rerun: preserve existing passwords and real confirmed factors; seed synthetic demo identities only through dedicated synthetic fixture creation. Never reseed into production.

## 5. Ordinary Guidance scoring grant repair (founder-approved 2026-10-19)

The founder approved correcting Synthetic Guidance Support's unexpected scoring access at the shared capability source, not by account exception. GF-04 §3.1, GF-21 and D-016 govern: ordinary Guidance Clerk and Guidance Support Staff do not receive manual scoring or result preparation without explicit Test Administrator delegation.

- Remove `guidance.scoring.manual` and `guidance.results.prepare` from both ordinary role defaults in `CapabilityCatalog::roleHelperGrants()`. Keep the existing exam-scheduling subset and unrelated capabilities unchanged; no new permission engine, UI layout, role middleware, or account-name checks.
- A forward-only migration removes only those two persisted `web` role-permission edges for `guidance_clerk` and `guidance_support_staff`. Lock targeted roles; append `staff.guidance_default_scoring_grants_removed` audit evidence in the same transaction. Audit failure rolls back removal; repeat application is a no-op. Invalidate permission cache after commit. Never restore unsafe grants on rollback.
- Preserve all direct grants, including full and legacy Test Administrator delegations; preserve Counselor defaults, other roles, personnel, scores and results. Existing Grant/Revoke Actions remain the delegation authority. Catalog sync must not restore the removed defaults or erase legitimate direct delegations.
- Given an ordinary clerk/support account, scoring reads/writes and result preparation are denied by existing capability gates. Given an explicitly delegated account, these capabilities remain allowed after migration/sync. Given revocation, they are denied again; no inherited fallback survives.
- Existing `/scoring` and staff personnel Grant/Revoke surfaces and existing denied states remain unchanged. Tests cover both roles, delegation/sync/revocation and migration preservation/idempotency/audit rollback. Apply only the targeted migration to active runtimes; no shared reset or reseed.

