## Why

In both legacy and greenfield admission forms, applicant address input is fragmented into unguided text fields (`address_line`, `city`, `province`, `zip_code`) lacking Region, Barangay, and standardized Philippine Standard Geographic Code (PSGC) validation. Applicants routinely enter misordered or misspelled addresses, conflate province with municipality, omit barangays, or guess postal codes, causing noisy intake records that require manual staff correction before result release, examinee verification, and enrollment.

Integrating a modular, offline-first PSGC address selector with PhilPost ZIP codes standardizes applicant demographic intake while preserving zero-latency form responsiveness and full privacy.

## What Changes

- **Modular Address Adapter (`AddressProvider`):** Establish a clean provider interface in `resources/js/lib/address/` decoupled from concrete data sources, backed by an offline-first `@aivangogh/ph-address` adapter featuring compressed official PSGC hierarchy (Region, Province, City/Municipality, Barangay) and PhilPost postal codes.
- **Cascading Address Selector Component (`PhilippineAddressSelector.svelte`):** Provide a reusable Svelte 5 component with cascading dropdowns (Region $\rightarrow$ Province $\rightarrow$ City $\rightarrow$ Barangay), auto-resolved ZIP code, street/sitio/purok free text, and automatic bypass for NCR (Metro Manila) and independent cities.
- **Public & Staff Intake Form Integration:** Replace raw text inputs with the standard cascading selector in the public admission application form (`Apply.svelte`), staff correction modal (`IntakeCorrectionFields.svelte`), and applicant correction portal (`Applicant/Correction.svelte`).
- **Normalized Legacy Payload Compatibility:** Format address payloads to seamlessly satisfy current 4-column database contracts (`address_line` containing street and barangay, `city`, `province`, `zip_code`) ensuring zero migration disruption and zero regression on existing backend submission actions (`SubmitAdmissionAttempt`).

## Capabilities

### New Capabilities

- `philippine-standard-address-intake`: Modular PSGC-compliant cascading address selection (Region, Province, City/Municipality, Barangay, ZIP code, Street) with offline data resolution, NCR handling, and automatic legacy payload normalization.

### Modified Capabilities

None.

## Impact

- **Frontend:** Adds `@aivangogh/ph-address` dependency; adds `resources/js/lib/address/` adapter layer and `resources/js/Components/PhilippineAddressSelector.svelte`; updates `resources/js/Pages/Admission/Apply.svelte`, `system/resources/js/Pages/Admission/IntakeCorrectionFields.svelte`, and `system/resources/js/Pages/Applicant/Correction.svelte`.
- **Backend / Database:** Fully backwards compatible with existing `admission_attempts` schema and `SubmitAdmissionRequest` validation rules. Zero schema migrations required for initial cut.
- **Tests:** Adds frontend unit tests for address adapter and cascading logic; verifies public intake form rendering and submission via Vitest and browser smoke tests.
