## Context

Founder-approved connected workflow: dynamic institution-derived staff readiness → reviewed recipient preparation → private grouped setup slips → restricted email/Google/password/MFA setup → normal staff access. Full reset is distinct and protected. One active owner: this change. Existing staff-platform/authentication/voucher/profile/lookup changes remain dependency evidence, not parallel owners of this work.

Initial planning and implementation occurred in `/tmp/nexiam-staff-preparation-20261020`, a current-source snapshot including uncommitted work. After its verified handoff, the founder explicitly approved allowlisted integration into `/home/user/Projects/NEXIAM`; preserve existing concurrent changes, especially shared Setup/assessment/routes. Combined-source verification runs in `/tmp/nexiam-staff-main-integration-20261021` with private environment, dependencies, database, storage and generated build. QA environment/Compose/fixture seeder/runtime artifacts are excluded from main. Source integration does not authorize shared/public migrations, seeding, resets, service operations or frontend publication. Current local/public containers bind-mount main PHP source, so edits can be immediately visible without a restart; a later coordinated maintenance/schema/application/asset rollout remains necessary. Exact integration evidence and external acceptance gates are in HANDOFF.

## Goals / Non-Goals

**Goals:** usable non-seeder staff provisioning; scoped coverage warnings; no default passwords; months-later first use; pending email; optional Google linking under restricted proof; grouped private slips; truthful state/recovery; review-safe repeat/batch behavior.

**Non-Goals:** new HR authority for Institutional Admin or Dean titles; automatic grants/account creation on program writes; account deletion/reuse for a successor; applicant auth redesign; public signup; generic workflow engine; storing plaintext voucher secrets for later retrieval; new package dependencies; infrastructure credentials or public deployment.

## Decisions

### 1. One readiness query, no position-account multiplication

Reuse canonical Program and Department ownership plus valid staff assignments; never seed an alternative ownership catalog. Program/department stable IDs identify needs. Person identity stays User. Do not introduce permanent position rows just to display missing coverage: derive needs and keep staff assignments canonical. Central-office support counts are explicit operator inputs using currently assignable roles, not invented quotas. Readiness checks institution, active structure, valid employment, role basis and setup state. A pending prepared person is awaiting setup, not another missing-person candidate.

Personnel and Setup use the same query with actor-specific projection. Unauthorized rows/PII are not returned. Warnings show their exact review action; no background write. Moved/deactivated/deleted structure changes current readiness without deleting people/history. Used structural records use existing deletion guards; do not implement unrelated catalog deletion policy.

Coverage is not actor-scope expansion: Program has no `head_user_id`; head coverage requires an eligible `program_head` account's explicit `staff_profiles.program_codes`. Dean coverage uses active `Department.dean_user_id` with a valid same-institution active staff account. Dean-derived access to all department programs does not automatically fill every Program Head position. Multiple explicit heads for one program are a review conflict, not an arbitrary first-person selection. `ComputeSetupReadinessQuery.php` is the actual readiness aggregation seam in addition to the registry/definition; Setup users without personnel visibility receive only an authorized readiness summary/action, never staff identity data.

Evidence mapping identified current `isDean()` active-department lookup and same-office fallback risks. New commands require active actor employment, exact same-institution active department ownership and target membership before accepting Dean authority; do not adopt that fallback as blanket academic access. Recovery-route counting uses fresh HR capability plus usable authentication, not the `institutional_admin` title.

### 2. Preserve existing authority; separate operation checks

| Actor | Creation | Target management / print / reset |
|---|---|---|
| HR with `hr.staff.manage` | Existing assignable institution role catalog | Eligible same-institution targets, protected exclusions, fresh proof for reset |
| Guidance Counselor with office-management capability | Derived Guidance support roles only | Strictly lower-ranked Guidance targets |
| Registrar Admin with office-management capability | Derived Registrar support roles only | Strictly lower-ranked Registrar targets |
| Dean through active department ownership | No arbitrary role-creation grant from ownership alone | Eligible strictly lower-ranked staff in assigned active departments |
| Institutional Admin | Only separately granted personnel capabilities | Title/rank alone grants no new HR operation |

GF-21 fresh resource decisions and StaffRoleCeiling are both required; no role middleware. The existing Dean fallback/office checks must not leak broader academic scope in new commands. No-expiry remains HR-only. An assign-existing operation must not let a Dean create a new authority edge the existing assignment contract does not permit. HR resolves unassignable missing heads; Dean may see the actionable escalation without a mutation affordance.

### 3. Account state, identity and migration

Use existing authentication state (`activation_completed_at`, password lifecycle, generations, attempts) as the source for display states; do not add an independently mutable Ready boolean. Distinguish active employment from setup readiness. New and full-reset users have incomplete activation, unset recipient-password metadata, unconfirmed/no pending factors and no live recovery/provider login. Store a unique random undistributed password through the normal hashed cast if required.

Allow absent `users.email` only for prepared staff before choice using a forward migration preserving existing unique/index attributes. Migrate all affected nullable consumers; no fake addresses, global nullable weakening of ready/applicant validation, or silent conversion of existing users. Recipient setup requires a real canonical email choice before completion. Keep globally unique ownership with database enforcement and conflict handling; do not canonicalize Gmail dots/plus aliases.

Mark bootstrap/recovery protection explicitly in staff security metadata. Existing deployments require reviewed designation of protected identities before enabling bulk full reset; do not guess protected accounts from credentials or row order. Serialize recovery-route checks on the institution row so concurrent resets cannot remove all usable HR recovery paths.

### 4. Reviewed preparation and repeat-safe operations

Separate GET readiness/preview from CSRF-protected commit. Server computes relevant structural/target/authority fingerprint and returns a signed expiring review token containing no secrets. Commit locks current institution/affected owners and targets in deterministic order, rechecks fingerprint, fresh authorization, uniqueness and active scope. Stale review returns conflict without stale assignment writes.

Use small persisted per-row operation receipts under the existing operation convention; bind unique operation identity to actor, institution, purpose and canonical payload digest. Each row's domain changes + receipt + audit commit atomically. Same identity/payload returns prior safe result; payload mismatch conflicts. No batch-wide false success. Receipt stores IDs/outcome only, never raw voucher credentials. A lost issuance response requires explicit replacement rather than secret replay. Restrict/demo-mark generated fictional recipient mode to nonproduction; never deliver to invented contacts or create applicants.

### 5. Full reset is not recovery issuance

Add one explicit full access reset Action, not ad hoc changes in controllers. Verify operator password and enrolled MFA against current generations, with anti-replay and bounded proof. Per-target transaction revokes old password, identities, remember/session anchors, leases, auth/setup/provider/email attempts, pending and confirmed factors, recovery codes and vouchers; advances security generations, clears setup completion and audits reason. Preserve employment status, user ID, approved assignments, authored data and historical identity rows. Inactive target remains inactive. Exclude self/protected/out-of-scope targets; last usable in-scope HR route check is authoritative under lock. Account replacement after an employee leaves is not reset: create a distinct identified recipient.

### 6. Restricted setup and email verification

Retain session-bound pending attempts and existing proof/finalizer architecture. Add email choice as the first activation/full-reset stage, not to unrelated MFA-only recovery. Ordinary password, Google, remembered restoration, sessions and every finalizer reject incomplete setup even if an internal password accidentally matches. At completion require email choice, recipient-set local password, current employment, attempt/purpose/session/generation/expiry and policy MFA. Reuse existing authentication finalizer for session/lease establishment and preserve bounded applicant-locator continuation.

Manual email is unverified until a purpose-bound digest proof is explicitly confirmed; enqueue verification after commit and report queued vs delivered accurately. Use existing email-change lifecycle where compatible, but setup proof replaces current-password-only profile proof; never feed a restricted setup attempt into ordinary profile mutation. Before verification, no mailbox-only recovery. Queuing failure leaves the chosen address unverified and does not manufacture successful delivery.

Use Google within restricted setup only with explicit purpose-bound OAuth state tied to browser, target, attempt and expected generations. Recheck proof after callback; reject unverified/disallowed/owned subjects and cross-user revoked identities; never match/merge by email or perform public signup. Verified callback email can satisfy ownership verification. Keep local password/MFA and no access until final completion. Cancellation returns to manual email; expired/revoked proof cannot link. Real Google credentials and native provider acceptance remain an operational gate, not fulfilled by fake provider tests.

### 7. Setup timeout recovery

Keep attempt at most ten minutes and clipped to finite voucher expiry. Explain before explicit Start setup. Same valid session resumes persisted stage; no raw password re-display. Consumed voucher never revives. Expired incomplete account remains blocked and receives issuer/replacement instructions. Issuer checks state and chooses ordinary replacement proof while preserving confirmed factors, or explicit full reset to restart factors. No silent factor removal and no forcing an unfinished recipient into normal login. Fresh replacement attempts must recognize current policy/password/factor stages accurately. Recovery codes remain one-time reveal; lost codes require the existing authorized factor recovery, not reconstruction.

### 8. Expiry and distribution

Centralize purpose-aware validity validation: activation presets 24h/7d/30d/90d/180d + future custom date/time + HR-only no-expiry; recovery remains current finite modes. Store UTC, display explicit institution timezone. Do not extend an issued slip in place. Reissue revokes old voucher-bound attempts.

Extend existing voucher surface/print service to render authorized selected cards using existing blueprint/template renderer. Private POST transports exact credentials; check every voucher digest/current state/ownership and issuer authority. A4 cut-out groups start new pages with quiet zones/cut lines and individual alternative. In-memory Blob handling/no-store only; no shared queued artifact retaining secrets. Print/retry reuses preview credentials; replacement is explicit. Render/download is not physical handover or successful mail delivery.

### 9. General scanner and save controls

Login says Scan QR code, accepts only exact same-origin activation fragment or applicant locator shapes and provides manual fallback. Reuse QrScanner; do not broaden OMR scanner or arbitrary URL navigation. No passive consumption. Preserve existing applicant pass continuation/authz. Secret URL fragment is cleared before onward interaction; no analytics/storage leakage.

Keep current setup layout and required controls; add email choice and truthful final status. Local password inputs use browser password-manager semantics, not app-managed password storage. Downloadable login card includes only login address/email/help. Recovery download stays separate. Do not claim browser prompt, print, email delivery or optional MFA success without evidence.

## Traceability and stories

FR-076/BR-012/CAP-029/030 + GF-08/21/22 support the personnel/security scope. Legacy `Admin/Users/{Index,Create,Edit}.svelte` and user controller preserve list/create/edit and vocabulary; target authz/state/transactions are rewritten. Existing voucher and setup greenfield presentation is reused.

| Story | Source / disposition | Target and states | Authority / transaction / recovery | Evidence target |
|---|---|---|---|---|
| S1 HR/lead finds missing coverage | Legacy Index + institution ownership; preserve list, add query warning | Personnel/Setup readiness: loading, empty, covered, missing, conflict, inactive, denied | Read-only actor projection; no grants | Staffing scope/readiness tests + compiled UI |
| S2 HR prepares identified recipients | Legacy Create/Edit; preserve separate form, rewrite pending-email/commit | Prepare review: validation, stale, partial, success | Fresh role/scope checks, locks, row receipts/audit, safe retry | Provisioning/assignment/PG concurrency tests |
| S3 issuer distributes slips | Existing VoucherDialog/template; preserve official docs, extend grid | Issuance/preview/print: busy, expired, denied, lost reveal, replacement | Per-card auth/digest + no-store POST; no secret receipt | Voucher/render tests + actual paper scan |
| S4 recipient establishes login | Existing Activate/AccountSetup; preserve shape, extend email/Google | Awaiting/in progress/timeout/conflict/cancel/recovery/finish | Restricted attempt + generations + explicit completion | Auth ingress/finalizer tests + compiled phone flow |
| S5 HR/lead explicitly resets access | Existing reset gates; new distinct full-reset contract | Selection/reason/proof/protected/conflict/partial/success | Target locks + institution recovery lock + generations/audit; identity retained | Reset/security/session tests + actual old-login denial |

## Risks / Trade-offs

- Nullable email affects shared User consumers → enumerate/migrate every affected caller; fail contract checks if incomplete.
- Existing Dean/personnel capability inconsistencies → preserve narrower valid operation-specific authority, never fix by granting arbitrary roles.
- Full reset is destructive to access → require proof/reason/protection/recovery route; no live execution from code acceptance.
- Long-lived paper credential theft → single-use, revocation, account-active gate, lifetime fallback cap, explicit private-slip warning.
- Lost one-time secret response → explicit replacement costs an extra operator action but avoids plaintext secret storage.
- Original source keeps evolving → freeze snapshot for implementation, then integration owner compares only feature-owned changes against fresh originals; no copying stale routes/readiness/UI wholesale.
- Third-party/physical acceptance → real Google, mailbox ownership and printed-phone scans are distinct gates; tests do not claim them.

## Migration / rollout / verification

Only after detailed development approval: create forward schema changes and isolated Compose override with unique project/ports/private DB/storage/build, synthetic credentials and no source .env reuse. Run focused behavior tests, one serialized scoped formatter/build, then real UI desktop/390px flow; run PostgreSQL multi-process uniqueness/reset/preparation contention. Preserve failing-before regressions for state/security changes. Physical QR and real Google acceptance are explicit, separately reported limits until exercised. No public deployment without separate authorization.

Integration copies only reviewed feature changes onto freshly read original files, preserving concurrent work. Update owner tasks/HANDOFF/master checkpoint with exact implementation vs acceptance status, synthetic credentials/recreate commands and route state; no seeded applicants. Prepared artifacts alone do not mean feature implemented.
