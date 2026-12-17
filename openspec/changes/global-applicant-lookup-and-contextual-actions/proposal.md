## Why

The global applicant QR surface currently auto-opens a viewable destination, conflating navigability with applicant progress and skipping a deliberate staff choice. Staff need one scoped entry point through QR, reference or name, an explicit destination chooser, and access to applicable existing applicant surfaces without rescanning.

## What Changes

- Extend the existing applicant action-menu query into the shared server-authored destination projection for the global lookup and compact **Applicant actions** menus on applicant-context staff pages. Include direct applicant pages and explicitly bound session/sitting/appointment destinations; keep domain writes on their ordinary pages.
- Every lookup entry path SHALL require an explicit destination choice followed by **Open**; scanning, resolving a reference, or selecting a name result MUST NOT navigate automatically. The server MAY suggest one destination only when a reliable exact-attempt progress fact is available and that suggested destination is authorized for the current actor, workspace and resource context. Ambiguous, absent, stale, conflicting or unauthorized progress facts produce no suggestion. Suggestion is advisory; staff still choose and activate **Open**. Progress-to-attempt mapping and actor disclosure are mandatory unresolved gates; no suggestion may be implemented until they are explicitly resolved under GF-21.
- Preserve the old furthest-viewable ranking only as a ranking of selectable destinations, not as applicant progress and not as an implicit default. Current authorized workspace and exact scoped destinations constrain the choices; ambiguous applicable resources require explicit selection.
- Cover existing Guidance examination scheduling, monitoring, scoring, result/printing, Release Day scheduling, applicant advising, existing online encounters and scoped case discussions where supported by real destination contracts. Do not add generic dashboards as applicant-specific substitutes.
- Add bounded server-side applicant name/reference search, current-cycle default and explicit authorized history/cycle filter. Staff select a result; duplicate names never auto-select an applicant.
- Encode a canonical HTTPS entry around the permanent applicant locator for external-camera use. Preserve the underlying locator and legitimate existing printed raw-token copies; purpose-check all ingestion paths.
- Preserve an explicit short-lived pending QR lookup through staff sign-in/MFA, reauthorize it after login and resume to the destination chooser. Ordinary sign-ins retain the safe Home landing and stale-account-generation fence; no post-auth automatic destination opening.
- Add subtle applicant **Scan login QR** and staff **Scan applicant QR** entry controls without introducing permanent staff QR authentication or conflating applicant vouchers with applicant passes.
- Diagnose and repair the reported laptop scanner failure at the shared scanner seam, including truthful camera/permission/decoder failure recovery and reference/name fallback. Dependency changes require separate approval.
- Align menu visibility with destination scope and capabilities before exposing applicant identifiers. Preserve PH/Dean program relationships, release tiers, protected-access audits, session duty and ordinary write preconditions.

## Capabilities

### New Capabilities

- `global-applicant-context`: shared scoped applicant lookup, contextual destination coverage, explicit destination chooser, gated advisory progress suggestion, applicant actions menu, external-camera/auth continuation and usable scanner entry.

### Modified Capabilities

None of the currently promoted `openspec/specs/` capabilities are modified. This change prospectively amends the completed `staff-applicant-portal-boundary` safe-landing rule only for the explicit QR continuation; it does not edit that historical change or reopen arbitrary intended URLs. D-092 / FR-084 universal lookup and current domain changes remain authority for resource access and mutations.

## Impact

Application edits, if later approved, belong only in `system/`: existing QR controllers/support, `ApplicantActionMenuQuery`, staff/global scanner components, staff and applicant login adapters, current applicant-context pages, destination query projections and focused tests. Domain owners retain their admission, assessment, release, messaging and academic-access boundaries. The existing shared-local database incident prohibition remains in force: no shared reset/reseed/restore or unsafe test execution.

Founder approved implementation on2026-10-20. Application changes and isolated acceptance are recorded in tasks/design/HANDOFF; public frontend rollout, shared-data operations and blanket native/physical-device acceptance are not claimed.
