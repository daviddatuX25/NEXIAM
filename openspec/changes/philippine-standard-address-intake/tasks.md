## 1. Dependency & Provider Adapter

- [x] 1.1 Install `@aivangogh/ph-address` in `system/` and define `AddressProvider` TypeScript interface in `resources/js/lib/address/types.ts`
- [x] 1.2 Implement `PhAddressAdapter` in `resources/js/lib/address/ph-address-adapter.ts` with dynamic import, caching, and NCR / HUC handling
- [x] 1.3 Add Vitest unit tests for `PhAddressAdapter` verifying PSGC hierarchy retrieval and postal code mapping in `tests/frontend/ph-address-adapter.test.ts`

## 2. Reusable Svelte 5 Component

- [x] 2.1 Build `resources/js/Components/PhilippineAddressSelector.svelte` with cascading dropdowns (Region $\rightarrow$ Province $\rightarrow$ City $\rightarrow$ Barangay) and ZIP code auto-fill
- [x] 2.2 Implement NCR automatic province bypass, cascade reset handlers, and manual entry fallback
- [x] 2.3 Implement backward-compatible serialization binding cleanly to existing 4-column form fields (`address_line`, `city`, `province`, `zip_code`)
- [x] 2.4 Add Vitest unit tests covering cascade behavior and payload formatting in `tests/frontend/philippine-address-selector.test.ts`

## 3. Public & Staff Form Integration

- [x] 3.1 Update public admission application form (`resources/js/Pages/Admission/Apply.svelte`) to use `PhilippineAddressSelector`
- [x] 3.2 Update staff intake correction (`resources/js/Pages/Admission/IntakeCorrectionFields.svelte`) and applicant portal (`resources/js/Pages/Applicant/Correction.svelte`) with `PhilippineAddressSelector`

## 4. Verification and Handoff

- [x] 4.1 Run TypeScript verification, linting, and tests (`npm run check && npm run test`)
- [x] 4.2 Verify frontend build (`npm run build`) and live `/apply` submission in browser
- [x] 4.3 Create `HANDOFF.md` with instructions, test credentials, and verification proof
