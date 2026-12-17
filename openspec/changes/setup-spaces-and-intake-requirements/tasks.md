## 1. Database & Domain Models

- [x] 1.1 Create migration adding `space_kind` column to `rooms` table with default `'room'`
- [x] 1.2 Create `SpaceKind` backed enum and update `Room` model with casts and helper scopes
- [x] 1.3 Create migration for `intake_requirements` table (`institution_id`, `code`, `label`, `applicant_track`, `item_kind`, `is_mandatory`, `is_active`, `sort_order`)
- [x] 1.4 Create `IntakeRequirement` model with casts and scopes
- [x] 1.5 Create `IntakeRequirementSeeder` with institutional defaults (Form 138, PSA SECPA, Good Moral, Photos, Folders)

## 2. Invariants & Backend Actions

- [x] 2.1 Update `SaveSeatingArrangement` and `SetRoomDefaultSeatingArrangement` to reject non-room spaces (`assembly_venue`, `service_point`)
- [x] 2.2 Update `ComputeSetupReadinessQuery` to calculate seating readiness from active `room` spaces only
- [x] 2.3 Update `RoomController` and Form Requests to validate and persist `space_kind`
- [x] 2.4 Create `IntakeRequirementController` and actions for `/setup/requirements` CRUD

## 3. Frontend & Setup Hub

- [x] 3.1 Update `/setup/rooms` (`Index.svelte`) with space kind segregation tabs (`All`, `Exam Rooms`, `Assembly Venues`, `Service Windows`)
- [x] 3.2 Update `RoomForm.svelte` to contextualize seating arrangement fields based on selected `space_kind`
- [x] 3.3 Create `/setup/requirements` (`Requirements.svelte`) management page
- [x] 3.4 Add Document Requirements category card to Setup Hub (`/setup`)

## 4. Verification & Code Review

- [x] 4.1 Write feature tests for `space_kind` validation, seating restrictions, and readiness checks
- [x] 4.2 Write feature tests for `IntakeRequirement` management
- [x] 4.3 Run Pint code formatter on all modified files
- [x] 4.4 Delegate full adversarial code review to `reviewer` agent
