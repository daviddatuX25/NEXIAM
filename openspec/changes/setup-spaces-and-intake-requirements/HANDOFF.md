# Setup Spaces and Intake Requirements Handoff

**Change:** `setup-spaces-and-intake-requirements`  
**Status:** IMPLEMENTED & REVIEWED (Pass)  
**Date:** 2026-09-20  

---

## 1. Feature URLs & Access

| Route Name | URL | Authorized Personnel | Description |
|---|---|---|---|
| `setup.index` | `/setup` | Staff with `registrar.setup.manage` | Readiness Hub showing spaces and intake requirements categories |
| `setup.rooms.index` | `/setup/rooms` | Staff with `registrar.setup.manage` | Spaces & Venues catalog with segregation tabs (`All`, `Exam Rooms`, `Assembly Venues`, `Service Windows`) |
| `setup.rooms.create` | `/setup/rooms/create` | Staff with `registrar.setup.manage` | Create space with `space_kind` selector |
| `setup.requirements` | `/setup/requirements` | Staff with `registrar.setup.manage` | Intake document requirements catalog (Form 138, PSA SECPA, Good Moral, Photos, Folders) |

---

## 2. Seed Credentials & Reset Commands

* **Staff Login (Registrar):** `registrar.clerk@nexiam.test` / `password`
* **Staff Login (Guidance):** `guidance.counselor@nexiam.test` / `password`
* **Applicant Login:** `applicant.juan@nexiam.test` / `password` (or via access key challenge)

### Seed Commands (Run in `system/` via Compose):

```bash
# Run new migrations (space_kind and intake_requirements)
docker compose exec app php artisan migrate

# Seed intake requirements catalog defaults
docker compose exec app php artisan db:seed --class=IntakeRequirementSeeder

# Seed reference catalog rooms (includes ITBR-106 and CC-01 Covered Court)
docker compose exec app php artisan db:seed --class=ReferenceCatalogSeeder
docker compose exec app php artisan db:seed --class=RoomSeatingProfileSeeder
```

---

## 3. Expected Starting State

1. **Spaces & Venues (`/setup/rooms`):**
   * Tabs: `All`, `Exam Rooms`, `Assembly Venues`, `Service Windows` with live counts.
   * Testing rooms (`RM-101`, `RM-LabA`, `ITBR-106`) display active seating arrangements.
   * `Covered Court` (`CC-01`) is categorized as `Assembly Venue` with capacity `150` and seating layout marked as `Bypassed (Open/Deskless)`.
2. **Document Requirements (`/setup/requirements`):**
   * Configured requirements on file: Form 138 (Freshman), PSA SECPA (All), Certificate of Good Moral Character (All), 2x Passport Photos (All), Long Brown Envelope (All), Long White Folder (Freshman), TOR (Transferee), Honorable Dismissal (Transferee), ALS COR (ALS).
   * Responsive desktop table and mobile card layout with instant activation toggles.
3. **Setup Readiness (`/setup`):**
   * `Document requirements` category appears under `Institutional setup` and reports 100% passed.
   * `Rooms & seating` checks seating layouts only against active `space_kind === 'room'` spaces; `Covered Court` does not penalize exam readiness.

---

## 4. Adversarial Code Review Triage & Resolution

The independent `reviewer` subagent evaluated the implementation and raised findings which were resolved prior to handoff:

1. **Result Release Gate:** `ReleaseResult` now checks `$attempt->status === AdmissionAttempt::STATUS_ACCEPTED`, preventing unverified attempts from receiving examination results.
2. **Resource Scoping:** `IntakeRequirementController::update()` now strictly enforces `requireCurrentInstitution()`, preventing cross-tenant mutation.
3. **Readiness Scoping:** `ComputeSetupReadinessQuery::requirements()` now filters by `Institution::current()->id`.
4. **Seed Alignment:** `ReferenceCatalogSeeder` explicitly seeds `CC-01` with `SpaceKind::AssemblyVenue`.
5. **Seating Invariant Hardening:** `UpdateRoom` atomically detaches `seating_arrangement_rooms` pivot rows when a room is converted to a non-room space kind, and skips capacity-against-desk checks for non-room targets.
6. **Consumer Filtering:** `SeatingArrangementController` and `ExamSessionPresenter` filter room selectors strictly to `examRooms()`.
7. **Code Normalization:** `StoreIntakeRequirementRequest` normalizes codes via `prepareForValidation()`.
8. **UI & Mobile Reactivity:** `Requirements.svelte` exposes `form.errors`, mandatory/sort controls, and a dedicated mobile card list.

---

## 5. Test Proof

All focused feature test suites pass in the container:
```bash
docker compose exec app php artisan test --compact \
  tests/Feature/Setup/SpaceKindAndIntakeRequirementsTest.php \
  tests/Feature/Setup/RoomSeatingProfileTest.php \
  tests/Feature/ReferenceCatalogTest.php \
  tests/Feature/Setup/SetupHubTest.php \
  tests/Feature/Release/ReleaseFlowTest.php
```
* **Result:** `28 passed (242 assertions)`
* **Pint Linter:** `Passed cleanly`
