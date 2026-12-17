## Why

Staff may first use NEXIAM months after receiving a setup slip. HR and scoped office heads need a safe Personnel workflow that discovers missing coverage from the current institution structure, prepares identified staff without default passwords, and distributes private QR slips without seed commands. Current email-required creation, applicant-only login scanning, individual printing and fixed voucher durations do not complete that workflow.

## What Changes

- Add a shared, read-only staff readiness query used by Personnel and Setup; discover missing active-program heads and active-department deans, with current identity/assignment coverage and actionable conflicts.
- Preserve list → separate preparation/review form → explicit commit; support existing-person assignment and new real-recipient preparation, plus explicit nonproduction fictional demo mode.
- Add pending-email preparation and Awaiting setup/Setup in progress/Ready projections independent of employment status; block ordinary password/Google/remembered/session access before setup completion.
- Add explicit restricted voucher-bound email choice, optional verified-subject Google linking, local password establishment, policy-required MFA, recovery saving and accurate completion.
- Add 30/90/180-day and custom initial activation expiry to existing 24-hour/7-day/no-expiry modes. Preserve HR-only no-expiry and short-lived recovery.
- Add authorized grouped A4 cut-out QR printing via existing document templates. No credential in print URLs; no automatic rotation on preview/print/retry.
- Add protected, freshly verified, reasoned full access reset as a distinct command. Preserve account identity, assignments, business records and audit while revoking old access and requiring setup.
- Generalize the staff login QR entry for exact same-origin applicant-pass and staff-voucher shapes; scanning/GET do not redeem credentials.
- Provide row-specific recovery and idempotent operation receipts; refresh changed institution/target state before mutation.
- **BREAKING:** staff email becomes absent only before recipient choice; consumers must handle that state without fabricated email. New/reset accounts have no shared distributed password. Existing ready accounts and applicant authentication remain unchanged.

## Capabilities

### New Capabilities

- `staff-account-preparation`: dynamic scope-safe readiness, reviewed recipient provisioning/assignment, protected full reset and repeat-safe batch execution.
- `staff-voucher-distribution`: configurable activation lifetimes, secret-safe grouped document output and deliberate replacement.
- `staff-recipient-setup`: pending-email identity, restricted email/Google/password/MFA setup, session expiry recovery and general login QR classification.

### Modified Capabilities

Existing staff personnel, staff authentication, voucher modes, profile email/provider lifecycle and applicant lookup contracts are dependencies. This change owns only the explicitly revised connected workflow; delta scenarios are specified under the new capabilities to avoid pretending changes have been promoted to main specs. Existing role ceilings, GF-21 scope, leases, applicant credentials, applicant locator continuation and independent recovery purposes remain binding.

## Impact

System-only implementation: Staffing Actions/Queries/requests, auth ingress and finalizers, user/security migrations, Personnel/Setup/Auth Svelte surfaces, existing voucher report surface/renderer, routes and behavior tests. No dependencies, shared database, credentials, unrelated business data, branch, public assets or deployment are changed by preparation. All work is isolated at `/tmp/nexiam-staff-preparation-20261020`; original concurrent workspace remains untouched. Founder approved the connected product plan and selected isolated source snapshot; detailed implementation checkpoint precedes code.

Requirement trace: FR-076, BR-012, CAP-029/030 and GF-08/GF-21/GF-22. Stories and exact legacy-to-target state/security trace are maintained in design/spec/tasks. No new global authority or fabricated requirement IDs.
