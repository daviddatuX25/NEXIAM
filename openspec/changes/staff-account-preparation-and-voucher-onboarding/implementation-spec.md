---
title: Staff account preparation and voucher onboarding
type: feature
created: 2026-10-20
status: done
review_loop_iteration: 0
baseline_commit: 57837a1da049f408901e65f7396aa63ea44574c7
context:
  - docs/project-context.md
  - openspec/changes/staff-account-preparation-and-voucher-onboarding/design.md
---

<frozen-after-approval reason="human-owned intent — do not modify unless human renegotiates">

## Intent

**Problem:** Staff need months-later first access without default passwords; issuers need dynamic coverage warnings and grouped slips without seed commands.

**Approach:** Extend Personnel with scoped readiness, reviewed recipients, protected reset and private QR distribution. Recipients complete restricted email/Google choice, local password and required MFA before normal access.

## Boundaries & Constraints

**Always:** Separate current-source snapshot and private Compose/database/build. Preserve concurrent source. Reuse GF-21, staffing ceilings, canonical ownership and authentication finalizers. One person may cover several positions. Employment, setup and voucher states remain separate. No user-set/default password before setup; unique random undistributed hashed value only if required. Block password/Google/remember/session access while setup is incomplete. Never persist secrets in print URLs, logs, receipts or browser storage.

**Ask First:** Broader role/assignment powers; changed MFA/lease policy; production credentials/data; shared/public migrations, reset/deployment or integration over changed files.

**Never:** Automatic grants/creation/reset on program change; anonymous real-recipient accounts; invented real emails; account deletion/reuse for successors; public Google signup; long recovery vouchers; plaintext secret retention; applicant auth redesign; new dependencies.

## I/O & Edge-Case Matrix

| Scenario | Input / State | Expected Output / Behavior | Error Handling |
|---|---|---|---|
| Program added | Uncovered active program | Missing need + review action | No automatic writes |
| Structure changes | Rename/move/inactivate/delete | Preserve identity/history; scoped warning | Stale preview conflicts |
| Coverage | Multi-program person | Reuse account | No duplicates |
| Authority | HR, office lead, Dean | Existing operation-specific ceilings | Reject scope/role/peer violations |
| Preparation | Identified recipient, no email | Awaiting setup + voucher | No invented contact/mail |
| Batch retry | Same operation/payload | Prior safe row receipt | Mismatched payload conflicts |
| Full reset | Fresh proof + reason | Revoke access, retain identity/history | Exclude self/protected/last HR route |
| Delayed use | Activation preset/custom/no-expiry | Single use before expiry/revocation | Recovery stays short-lived |
| Scan | Voucher/applicant pass | Exact supported flow | External/malformed rejected |
| Setup | Manual email/explicit Google | Password + required MFA before access | Safe conflict/cancel/outage |
| Interruption | Attempt expires | Issuer replacement instructions | Never revive used voucher |
| Print | Current preview | Private grouped cut-outs, same voucher | Lost reveal requires replacement |

</frozen-after-approval>

## Code Map

- `system/app/Staffing/Support/StaffRoleCeiling.php` — creation versus target-management ceilings.
- `system/app/Staffing/Actions/`, `system/app/Auth/Actions/` — creation, assignment, vouchers, proof, invalidation/finalizers.
- `system/app/Http/Controllers/Staff/AccountSetupController.php` — existing setup completion.
- `system/app/Models/User.php`, `Models/Auth/`, `database/migrations/` — pending email/protection/receipts (all under `system/`).
- `system/app/Setup/Registry/SetupReadinessRegistry.php` — shared query integration.
- `system/app/Reports/Services/VoucherSlipPrintService.php` — private template rendering.
- `system/resources/js/Pages/Staff/Personnel/`, `Staff/AccountSetup.svelte`, `Staff/Activate.svelte`, `Auth/Login.svelte` — existing UI.
- `tasks.md` — full dependency-ordered paths and ownership.

## Tasks & Acceptance

**Execution:**
- [x] `system/database/migrations/` and identity consumers — pending-email/protection/receipt schema and consumer migration.
- [x] `system/app/Staffing/Queries/StaffAccountReadiness.php` and Setup definition — single scoped readiness query.
- [x] Staffing Actions, Personnel adapters/pages — reviewed preparation, protected reset and row-safe retries.
- [x] Auth Actions, setup controller/UI — email/Google proof, ingress gates, interruption recovery, truthful saving.
- [x] Voucher Actions/dialog/report surface — longer/custom expiry and private grouped output.
- [x] `system/resources/js/Pages/Auth/Login.svelte` — general QR classifier, applicant compatibility.
- [x] `system/tests/Feature/Auth/`, `Feature/Staffing/`, `frontend/` — behavior and concurrency coverage.

**Acceptance Criteria:**
- Given a new program, when readiness refreshes, then missing coverage appears without writes or duplicates.
- Given an office lead/Dean, when a forged out-of-scope command arrives, then no target changes.
- Given awaiting/reset state, when old login methods are attempted, then access fails until required setup completes.
- Given issuance/printing, when output succeeds, then activation stays incomplete and only authorized matching secrets appear.
- Given a partial batch, when retried, then completed rows are not recreated/reset/rotated.
- Given private compiled runtime, when HR prepares and the recipient scans/setups, then exact permitted access works without shared-data changes.

## Spec Change Log

- 2026-10-20: Founder froze scope to blocking defects, focused security proof and isolated handoff. Preserved all frozen intent; no integration or deployment. Corrected exact-mode program cardinality, batch proof reuse, stable coverage keys, final persisted security status, real Google browser navigation, queued-secret encryption and actual DomPDF geometry. KEEP existing capabilities/ceilings, consumed-voucher rejection, applicant continuation and concurrent original source. Final evidence and external gates are in HANDOFF/tasks.
- 2026-10-21: Founder explicitly approved main-source integration after the isolated handoff. Apply only reviewed feature deltas; preserve current Results Notifications, application suggestions and AD-15 readiness operation. Recheck the combined source privately, without shared migration, reset or frontend publication. This authorizes source integration only, not deployment or broader feature work.


## Design Notes

Preserve legacy list → separate form and existing setup presentation. HR creates approved roles; office leads create only currently assignable own-office support roles. Dean management is not arbitrary creation authority. Full reset differs from password/MFA recovery. Keep existing ready staff/applicants unchanged. Integration owner handles shared routes/registry and fresh-source merge.

## Verification

Private runtime: affected Pest Auth/Staffing tests, frontend Vitest, scoped Pint/lint and one Vite build; compiled desktop/390px permitted/denied flow, PDF, timeout/reset recovery and PostgreSQL contention. `openspec validate staff-account-preparation-and-voucher-onboarding --strict` validates contracts. Real Google/mail/physical scans require actual evidence; report unexercised limits. No public rollout.

Isolated implementation results: 132 backend tests / 1,239 assertions; 21 frontend tests / 5 files; actual voucher/manual-entry → email → password → required MFA → staff access; four-up A4 PDF with all four exact recipient QRs decoded; real PostgreSQL replay/reset contention; private queue/Mailpit/explicit ownership confirmation. Subsequent main-tree integration passed the same132/1,239 and21/5 focused sets, a73s combined production build and actual compiled390px recipient flow. Source is integrated; shared schema/frontends remain undeployed. Current app containers bind-mount main PHP and can see source changes immediately; rollout caveats are in HANDOFF/README. No actual Google consent or physical-phone/paper acceptance.
