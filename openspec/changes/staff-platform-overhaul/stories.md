# Staff Platform Overhaul Stories

These stories connect the inherited legacy behavior, product requirements, page states, and implementation tasks. Legacy disposition is `PRESERVE` for useful interaction shape and `REWRITE` for security/state boundaries. These are planning stories, not evidence that implementation has shipped.

## S1 — Operate the personnel directory

**As** an authorized HR or in-scope office manager, **I want** a clear personnel list with one obvious primary action and a compact secondary-action menu, **so that** I can manage staff without confusing designation, access, and account status.

- **Legacy evidence/disposition:** `Admin/Users/Index.svelte`, `Create.svelte`, `Edit.svelte` and user controller/forms; PRESERVE list-first, filters, table/cards, separate create/edit, lifecycle affordance; REWRITE authorization, role catalog, scope, transaction, audit, and deactivate-not-delete behavior.
- **Requirements:** FR-076, BR-012, CAP-029/030; `staff-personnel` Canonical Staff Directory Presentation.
- **Page/state:** `/staff/personnel`: loading, populated, empty, filtered, denied; row menu open/closed, keyboard focus, busy, success, failure/conflict; `/create` and `/edit` remain distinct.
- **Acceptance:** exactly one primary row CTA plus one overflow menu; no “Access” column/section; “Test Administrator” vocabulary; every authorized action retained; role/status/capability distinctions truthful.
- **Tasks:** P00, P24, P30, P33.

## S2 — Preserve assignment domain boundaries

**As** an authorized personnel administrator, **I want** central office records to remain free of academic scope while academic staff are assigned only to valid programs, **so that** records and capability checks reflect the real institutional jurisdiction.

- **Legacy evidence/disposition:** legacy Admin Users create/edit inputs are behavior evidence; REWRITE target office taxonomy/authorization and correct historically leaked central scope without changing legitimate program assignments.
- **Requirements:** FR-076, BR-012, CAP-029/030; `staff-personnel` Central and Academic Assignment Separation and Preserve Derived Support Assignments.
- **Page/state:** office-dependent fields; central form with no academic selectors; invalid/foreign/inactive program, denied scope, validation, conflict, persisted result; central list filters hidden/cleared.
- **Acceptance:** central department null/program empty in request and database; active same-institution academic program only; omitted support-role field preserves derived assignment; dean/program head linkage and office-wide capabilities remain valid.
- **Tasks:** P00, P10, P20, P23, P24, P31, P33.

## S3 — Enforce role and individual MFA policy

**As** a staff member or security administrator, **I want** consistent MFA enrollment policy with a genuine academic exemption and safe force/reset controls, **so that** administrative accounts are protected without weakening confirmed factors or granting unrelated authority.

- **Legacy/evidence disposition:** inherit staff auth/login and MFA-voucher flows as evidence; PRESERVE confirmed factor challenges and voucher proof lifecycle; REWRITE environment bypass, policy precedence, purpose binding, and payload correctness.
- **Requirements:** `staff-mfa-policy` Environment-Invariant Role-Based MFA Policy, Challenge Dispatch Is Purpose-Bound, Profile First Enrollment and Personnel Force Controls, MFA Status and Secret Privacy.
- **Page/state:** profile required/enrolled/pending/exempt/forced state; begin/confirm/errors/expired/re-authenticated, one-time codes; directory Require MFA confirm/busy/success/denied; Reset MFA Voucher opens `mfa_reset` issue journey.
- **Acceptance:** same policy all environments; institutional admin enforced but not thereby HR; Program Head/Dean exempt only when unenrolled and not forced; confirmed factor challenge always; profile-enrollment purpose rejected by login/setup finalizer; UI sends actual proof fields; no factor replacement.
- **Tasks:** P11, P13, P14, P21, P23, P24, P25, P30, P33.

## S4 — Continue work with bounded session time

**As** an authenticated staff member, **I want** a truthful warning, an explicit extension choice, and a workstation idle preference, **so that** I can finish focused work while the shift's absolute security limit remains enforced.

- **Legacy/evidence disposition:** inherit current warning/expiry/audio/preferences experience; PRESERVE accessible warning and terminal concealment; REWRITE client-only lifetime authority, implicit activity, extension arithmetic, and cross-tab decisions.
- **Requirements:** `staff-session-lease` bounded lease, distinct preference/activity/extension, cross-tab reconciliation, warning state machine, retention/privacy.
- **Page/state:** staff `PreferencesMenu` includes 15m/30m/60m; guard has active, warning (two-minute lead), extension pending/confirmed/failure, expired, logged-out; status/resume states handle stale generation/offline.
- **Acceptance:** server-confirmed lease; immutable eight-hour ceiling; non-additive extension; trusted activity only; no renewal from notification/presence polling; no optimistic deadline; cached tab does not globally log out a still-valid shared lease.
- **Tasks:** P12, P15, P22, P26, P27, P30, P32, P33.

## S5 — Recreate and verify the staff-platform demo

**As** a developer or reviewer, **I want** safe synthetic demo personas and exact recreate instructions, **so that** I can exercise all three tracks without manual fixtures or changing real factors.

- **Evidence/disposition:** preserve only existing confirmed seed accounts/credentials; REWRITE fixture establishment so tests do not restamp after security mutation and demo reseeds do not overwrite real factor/password state.
- **Requirements:** all three capability specs; HANDOFF seed contract.
- **State:** clean Compose database; canonical central assignments; synthetic central MFA personas; academic exempt personas; profile/directories/lease flows available at documented URLs.
- **Acceptance:** dedicated seeder is idempotent and local/testing restricted, synthetic factor usable in test, real identities untouched, commands and actual exercised credentials/start states recorded.
- **Tasks:** P23, P33, P40.
