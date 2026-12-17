## Why

The `/apply` page repeats the institution name already present in its shared header and adds an intake-window/cycle label applicants do not need while completing the form. The confirmation page’s hard-coded, non-track-specific document list can mislead applicants; show the current catalog entries matching the submitted applicant type and explain what online submission does and does not complete.

## What Changes

- Remove the duplicate institution-name line and visible window/cycle label from `/apply`; retain the underlying cycle/window IDs, server eligibility check, and closed-state behavior.
- Replace the confirmation page’s hard-coded document sentence with the active `IntakeRequirement` catalog rows applicable to the submitted applicant type, including mandatory/optional labels and document/container distinction.
- Explain immediately that the application was received, physical documents still require in-person Registrar verification, and applicants can continue to the portal with their access key and birthdate.
- Keep the non-sensitive requirements projection in the current session so confirmation refreshes retain the reminder; continue to expose the access key once only, and clear stored guidance when a new `/apply` visit starts.
- Keep the one-time access-key display, reference code, portal sign-in, and key-storage behavior unchanged. Do not promise a schedule, email delivery, office hours, deadline, or acceptance based on submission.

## Capabilities

### New Capabilities
- `applicant-submission-guidance`: Public intake presentation and accurate, track-specific next-step guidance after submission.

### Modified Capabilities
None.

## Impact

- Public pages: `system/resources/js/Pages/Admission/Apply.svelte`, `Confirmation.svelte`.
- Server adapter/query: `ApplicantApplyController` and a read-only query over the existing institution-scoped `IntakeRequirement` catalog.
- Tests: focused Admission feature coverage for the applied form state and freshman/transferee confirmation requirements.
- No schema, authorization capability, intake policy, submission Action, notification, or application state change.
