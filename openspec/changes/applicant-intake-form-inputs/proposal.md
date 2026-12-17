## Why

The applicant form currently relies on browser-locale date presentation, offers an unrestricted manual-address mode beside the PSGC selector, and uses plain text for school and academic-background fields. Applicants need a consistent date format, structured Philippine address selection, and helpful type-ahead suggestions without being blocked when their real school or program is not listed.

## What Changes

- Standardize public applicant-facing birthdate entry to `MM-DD-YYYY`, converting to the existing canonical `YYYY-MM-DD` request value before submission. Preserve existing validation and credential semantics.
- Make the public `/apply` address flow PSGC-only; keep its current cascading location selection and street/address detail. Do not change staff-only address editing behavior.
- Add accessible searchable suggestions for last school, SHS track/strand/specialization or current-curriculum cluster, and transferee previous course/program. Suggestions remain non-authoritative; applicants can enter unlisted text, which is not replaced by a catalog match and remains subject to existing whitespace normalization.
- Use reviewed local, versioned reference data rather than a live lookup dependency. The cited research found no documented stable public DepEd or CHED directory API; the available school snapshot is dated and CHED program sources are program/regional inventories, not a complete national catalogue.
- Preserve existing string fields and submission contract unless a separate approved requirement establishes a need for identifiers or schema changes.

## Capabilities

### New Capabilities

- `applicant-intake-form-inputs`: Public applicant date format, PSGC-only address entry, and keyboard-accessible searchable suggestions with freeform fallback.

### Modified Capabilities

None.

## Impact

- Applicant surfaces: `system/resources/js/Pages/Admission/Apply.svelte`, `system/resources/js/Pages/Admission/Confirmation.svelte`, and `system/resources/js/Pages/Applicant/Login.svelte`.
- Address selector: `system/resources/js/Components/PhilippineAddressSelector.svelte`, scoped so staff address correction retains its existing manual-entry behavior.
- Existing freeform intake properties: `last_school_enrolled` and `strand` in `SubmitAdmissionRequest`/`AdmissionIntakeData`; no backend schema or auth changes are planned.
- Public-address data remains served by the existing PSGC provider; no new runtime API or dependency is planned.
- External-source findings and citations: [`docs/research/philippine-academic-intake-reference.md`](../../../docs/research/philippine-academic-intake-reference.md). DepEd/CHED directory completeness and freshness are not guaranteed; typed custom entries remain valid.
