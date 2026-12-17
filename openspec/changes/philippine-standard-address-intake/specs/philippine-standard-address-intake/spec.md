## ADDED Requirements

### Requirement: PSGC Hierarchy Resolution
The system SHALL provide a modular address provider interface resolving Philippine Standard Geographic Code (PSGC) units: Regions, Provinces, Cities/Municipalities, and Barangays, with offline caching and typed interfaces.

#### Scenario: Resolve regions
- **WHEN** the address provider is initialized
- **THEN** it returns all official Philippine administrative regions sorted by geographic order.

#### Scenario: Resolve provinces for a region
- **WHEN** a valid region code is supplied
- **THEN** the provider returns only the provinces belonging to that region sorted alphabetically.

#### Scenario: Resolve municipalities or cities for a province
- **WHEN** a valid province code is supplied
- **THEN** the provider returns all component municipalities and cities within that province sorted alphabetically.

#### Scenario: Resolve barangays for a municipality or city
- **WHEN** a valid municipality or city code is supplied
- **THEN** the provider returns all constituent barangays sorted alphabetically.

---

### Requirement: Special Handling for NCR and Independent Cities
The address selector SHALL dynamically handle administrative divisions where provinces are absent, specifically the National Capital Region (NCR) and independent/highly urbanized cities (HUCs).

#### Scenario: Region selection is NCR
- **WHEN** the applicant selects "National Capital Region (NCR)"
- **THEN** the province selection is automatically bypassed or set to "Metro Manila", and the city dropdown directly populates with NCR's constituent cities and municipality.

#### Scenario: Independent City selection
- **WHEN** an independent city without a provincial parent is selected
- **THEN** the system retains the city name in the intake payload and marks the province as equivalent to the city or parent administrative designation.

---

### Requirement: Postal Code Auto-Resolution
The system SHALL cross-reference the selected municipality or city against PhilPost postal codes and auto-populate the ZIP code field while preserving applicant editability.

#### Scenario: City selected with single postal code
- **WHEN** the applicant selects a municipality or city associated with a known postal code
- **THEN** the ZIP code input is automatically populated with the 4-digit PhilPost code.

#### Scenario: Applicant modifies auto-populated postal code
- **WHEN** the applicant manually edits the auto-populated ZIP code
- **THEN** the manually edited ZIP code is retained and submitted with the form payload.

---

### Requirement: Cascading Selection State Management
The address selector component SHALL maintain cascade integrity so that selecting a higher-level geographic unit resets invalid lower-level selections.

#### Scenario: Region is changed after lower selections exist
- **WHEN** the applicant selects a different region after having previously chosen a province, city, or barangay
- **THEN** the province, city, and barangay selections are cleared, and dependent dropdowns reset to their placeholder states.

#### Scenario: City is changed after barangay is chosen
- **WHEN** the applicant selects a different city within the same province
- **THEN** the barangay selection is cleared, and the barangay dropdown re-populates with the newly selected city's barangays.

---

### Requirement: Backward-Compatible Intake Payload Serialization
The address selector component SHALL bind or serialize chosen values to conform with NEXIAM's existing 4-column demographic storage contract (`address_line`, `city`, `province`, `zip_code`).

#### Scenario: Complete address submitted
- **WHEN** the applicant fills in street/sitio (`123 Rizal St.`), barangay (`Poblacion`), city (`Tagudin`), province (`Ilocos Sur`), and zip (`2714`)
- **THEN** `city` is serialized as `Tagudin`, `province` as `Ilocos Sur`, `zip_code` as `2714`, and `address_line` is formatted as `123 Rizal St., Brgy. Poblacion` (or `Brgy. Poblacion` if street is blank).
