## Context

The NEXIAM greenfield system uses Svelte 5 with Inertia.js v3 on the client and Laravel 12 on the server. The admission intake pipeline captures applicant demographic data across multiple surfaces:
1. Public Application Portal (`resources/js/Pages/Admission/Apply.svelte`)
2. Staff Admission Intake Correction (`resources/js/Pages/Admission/IntakeCorrectionFields.svelte`)
3. Applicant Self-Correction Portal (`resources/js/Pages/Applicant/Correction.svelte`)

Historically, addresses were collected via 4 raw text fields: `address_line`, `city`, `province`, and `zip_code`. This design introduces a standardized, modular address selection pipeline without breaking existing database schemas or Action invariants.

## Goals / Non-Goals

**Goals:**
- Provide a clean, modular `AddressProvider` interface decoupling the frontend from specific address data sources.
- Package the complete 2026 Philippine Standard Geographic Code (PSGC) hierarchy and PhilPost ZIP codes via `@aivangogh/ph-address` for fast, offline, privacy-first resolution.
- Deliver an accessible, reactive Svelte 5 component (`PhilippineAddressSelector.svelte`) with cascading dropdowns and special NCR/HUC handling.
- Preserve 100% backward compatibility with NEXIAM's current 4-column database storage contract (`address_line`, `city`, `province`, `zip_code`).

**Non-Goals:**
- Altering the backend database schema or running migrations during this phase (columns remain `address_line`, `city`, `province`, `zip_code`).
- Map pinning or GPS geocoding (e.g. OpenStreetMap / Google Maps).
- International postal address resolution (form remains scoped to domestic Philippine admissions).

## Decisions

### Decision 1: Offline PSGC Package (`@aivangogh/ph-address`) over External REST API
- **Decision:** Use `@aivangogh/ph-address` with dynamic `import()` rather than querying an external cloud API (like `psgc.gitlab.io/api` or Google Places).
- **Rationale:** 
  - College/university admissions experience sharp traffic spikes near deadlines where external public APIs risk downtime or rate-limiting.
  - Many rural applicants access portals on slow or spotty mobile data; once loaded, offline data provides <1ms instant cascading without round-trip network lag.
  - High data density: uses gzipped CSV structure requiring only ~370 KB, parsing in ~39 ms.
- **Alternatives Considered:**
  - *Google Places Autocomplete:* Expensive ($17-$32/k calls) and unreliable for Philippine barangay/sitio boundaries.
  - *Local SQLite / Laravel API:* Adds server latency to every dropdown change and requires server-side maintenance.

### Decision 2: Pluggable `AddressProvider` Interface
- **Decision:** Wrap the underlying address package behind an `AddressProvider` interface (`resources/js/lib/address/types.ts`).
- **Rationale:** Keeps frontend components decoupled from `@aivangogh/ph-address`. If the institution later decides to host an internal microservice or switch packages, only the adapter is swapped.

### Decision 3: NCR and Independent City Bypass Logic
- **Decision:** When the applicant selects "National Capital Region (NCR)", the province step is automatically marked as "Metro Manila" and hidden or disabled, flowing directly into City/Municipality selection.
- **Rationale:** NCR is a region composed directly of 16 cities and 1 municipality (Pateros) without provincial governors or capitols. Forcing applicants to select a "Province" in NCR creates confusion and form drop-offs.

### Decision 4: Non-Breaking Serialization Contract
- **Decision:** The component emits individual structured fields (`region`, `province`, `city`, `barangay`, `zip_code`, `street`) while serializing directly into the existing form object:
  - `form.province` = selected province name (or "Metro Manila")
  - `form.city` = selected city/municipality name
  - `form.zip_code` = auto-filled or edited postal code
  - `form.address_line` = `${street ? street + ', ' : ''}Brgy. ${barangay}`
- **Rationale:** Allows immediate production deployment without database downtime, table alters, or modifying existing `SubmitAdmissionAttempt` action invariants.

## Risks / Trade-offs

- **Risk: Bundle Size Increase:** Adding ~370 KB to the client bundle.
  - *Mitigation:* Implement dynamic import inside `PhAddressAdapter.load()`. The address dataset chunk is only fetched when the applicant actually opens or navigates to the address section.
- **Risk: Outdated LGU Boundaries:** The Philippine Congress periodically creates new barangays or municipalities.
  - *Mitigation:* The library follows quarterly calendar releases (`YYYY.Q.P`). Additionally, the component allows a fallback "Other / Manual Entry" toggle if an applicant's newly minted barangay is missing.
