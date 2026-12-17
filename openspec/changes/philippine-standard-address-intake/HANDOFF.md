# Handoff: Philippine Standard Address Intake Module

## Summary of Shipped Changes

Integrated a modular, offline-first Philippine Standard Geographic Code (PSGC) and PhilPost ZIP code address selector into NEXIAM's admission intake surfaces:

1. **Address Adapter Architecture (`resources/js/lib/address/`):**
   - Declared pluggable `AddressProvider` contract interface (`types.ts`).
   - Implemented `PhAddressAdapter` (`ph-address-adapter.ts`) wrapping `@aivangogh/ph-address` (~328 KB gzipped dynamic chunk).
   - Traverses 2026 official PSGC hierarchy: Regions (18, including newly created Negros Island Region / NIR), Provinces (82), Cities/Municipalities (1,634), and Barangays (42,000+).
   - Auto-resolves PhilPost 4-digit postal codes by municipality/city.
   - Built-in special handling for the National Capital Region (NCR): bypasses province selection and sets virtual province to `Metro Manila`.

2. **Reusable Component (`resources/js/Components/PhilippineAddressSelector.svelte`):**
   - Cascading dropdowns: Region $\rightarrow$ Province $\rightarrow$ City/Municipality $\rightarrow$ Barangay.
   - Street / House No. / Purok / Sitio free-text input.
   - Auto-populated yet editable ZIP code input.
   - Cascade state management (upstream change clears invalid downstream selections).
   - Non-breaking serialization formatting to NEXIAM's existing 4-column contract (`address_line` = `${street}, Brgy. ${barangay}`, `city`, `province`, `zip_code`).
   - "Enter address manually" toggle fallback for foreign addresses or unlisted areas.

3. **Surface Integration:**
   - **Public Application Form:** `resources/js/Pages/Admission/Apply.svelte`
   - **Staff Intake Correction:** `resources/js/Pages/Admission/IntakeCorrectionFields.svelte`
   - **Applicant Self-Correction Portal:** `resources/js/Pages/Applicant/Correction.svelte`
   - **Staff Admission Detail Edit:** `resources/js/Pages/Admission/Show.svelte`

---

## URLs to Test

- **Public Apply Form:** `http://localhost:18000/apply`
- **Staff Admissions Hub:** `http://localhost:18000/admissions`
- **Applicant Portal:** `http://localhost:18000/applicant/login`

---

## Seed Credentials & Verification Steps

### Staff Logins (if verifying correction from staff side)
- **Registrar:** `registrar@nexiam.test` / `password`
- **Guidance Counselor:** `guidance@nexiam.test` / `password`
- **Superadmin:** `admin@nexiam.test` / `password`

### Reset / Re-seed Command (if needed)
```bash
docker compose exec -T app php artisan migrate:fresh --seed
```

### Manual Browser Verification Steps:
1. Navigate to `http://localhost:18000/apply`.
2. Scroll to the **Contact information** section.
3. Observe the **Philippine Standard Address (PSGC)** component.
4. Select **Region I (Ilocos Region)** $\rightarrow$ observe Province dropdown populates with `Ilocos Norte`, `Ilocos Sur`, `La Union`, `Pangasinan`.
5. Select **Ilocos Sur** $\rightarrow$ observe City dropdown populates with `Tagudin`, `Candon City`, `Vigan City`, etc.
6. Select **Tagudin** $\rightarrow$ observe Barangay dropdown populates with `Ambalayat`, `Bitalag`, `Bio`, etc., and ZIP Code automatically populates with `2714`.
7. Select **Ambalayat** and type `Purok 4` in the Street input $\rightarrow$ payload serializes `address_line` as `Purok 4, Brgy. Ambalayat`.
8. Select **National Capital Region (NCR)** $\rightarrow$ observe Province automatically displays `Metro Manila (NCR)` and City dropdown populates with NCR cities (`City of Manila`, `Quezon City`, etc.) with ZIP code `1000` auto-filled upon choosing Manila.
9. Click **"Enter address manually"** $\rightarrow$ verify seamless switch to free-text inputs for manual override.

---

## Automated Test Evidence

- **Frontend Vitest Suites:**
  - `tests/frontend/ph-address-adapter.test.ts` — **8 passed**
  - `tests/frontend/philippine-address-selector.test.ts` — **3 passed**
  - Total: **11 passed tests** (hierarchy resolution, NCR virtual province, Tagudin 2714 postal code, cascading resets, street formatting, manual toggle).
- **Backend Pest Suites:**
  - `tests/Feature/Admission/PublicIntakeAuthorityTest.php` — **7 passed (96 assertions)**
  - `tests/Feature/Admission/AdmissionFlowTest.php` — **9 passed (43 assertions)**
- **Build & Quality:**
  - `npm run build` compiled clean with dynamic code-splitting for `@aivangogh/ph-address` (`index-*.js`, 328 kB gzip).
  - Pint formatted.
