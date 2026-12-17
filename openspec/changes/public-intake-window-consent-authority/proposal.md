## Why

Public `/apply` displays a hard-coded synthetic cycle and the first published window, while submission trusts posted cycle/window IDs and substitutes the currently active policy for the text the applicant saw. The ordinary `SubmitAdmissionAttempt` Action does not enforce active-cycle, same-institution effective-window or viewed-policy invariants, so a stale, foreign or closed intake can become a canonical attempt.

## What Changes

- Resolve the currently active cycle and currently effective published application window for the current institution through an admission Query; show the established P-PUB-01 empty/read-only state when no intake is open, while retaining the legacy-shaped form and policy dialog when ready.
- **BREAKING:** Require the submitted designated PublicPolicy ID, exact published `PublicPolicyRevision` ID, and SHA-256 digest of that immutable snapshot; reject missing/stale consent rather than substituting a current or legacy PrivacyPolicy. New attempts retain the existing nullable `public_policy_id` FK and an immutable consent receipt in `payload`; `privacy_policy_id` remains untouched for historical legacy provenance and is null on new PublicPolicy-consented submissions.
- At the final `SubmitAdmissionAttempt` transaction boundary, lock and recheck the persisted institution, cycle, window, designated policy and its exact same-policy published revision before identity, audit or access-challenge writes. Both HTTP and trusted seed/system callers use the same Action and final invariant. No active designated published public policy means `/apply` remains non-submittable; the legacy `privacy_policies` table is not a fallback.
- Extend the existing Communications/PublicPolicy workspace to manage document `kind` and explicit intake selection using existing policy authority. `kind` is a draft classification; selecting a published, general privacy policy for intake is a separate POST after Publish, not a Save/Publish checkbox. Retire the legacy `/setup/privacy` editor while preserving its table, old attempt links and historical consent evidence. Add no roles/grants or central approval.

## Capabilities

### New Capabilities

- `public-intake-authority`: Current effective intake discovery, final public attempt eligibility and exact viewed-policy consent binding for E2-S02.

### Modified Capabilities

- `shared-public-communications`: existing PublicPolicy authoring now also owns privacy kind and intake designation; legacy PrivacyPolicy authoring is retired, while historical records remain read-only provenance.

## Impact

- `system/app/Admission/{Queries,Actions,Data}`, `system/app/Models/{Admission,Communications}`, `system/app/Communications/{Actions,Queries}`, `system/app/Setup/Queries` plus the setup readiness definition, `system/app/Http/{Controllers,Requests}/Admission`, existing Communications/Policies pages and FormRequests/actions, public Apply/privacy reader/detail projection, all direct/seed/test consent callers, local/testing consent fixture, forward migration/revision history, focused Pest tests, and coordinated retirement of the legacy privacy editor routes/pages. No new capability/grant or central approval.
- Crosswalk: legacy application create/store (`docs/legacy-reference/08-e2-connected-slice-trace.md`), FR-001/002/004 and E2-S02 (`docs/epics-and-stories-e2.md`), P-PUB-01 (`docs/e2-page-state-catalog.md`), D-086 consent (`docs/greenfield-foundation/decisions/D-086-intake-grades-and-privacy-consent.md`), authority inventory (`../action-core-authority-realignment/USE-CASE-LEDGER.md`).
- No separate privacy CMS, new capability/grant or central approval; extend the current Communications PublicPolicy workspace under the shared-public-communications authority and retire the legacy editor with the route owner. No Xiam exposure or applicant-consent bypass.
