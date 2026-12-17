## Context

During institutional ground truth validation at ISPSC Tagudin Campus, two key architectural requirements emerged:
1. Physical spaces serve different operational purposes: classrooms/labs (`ITBR 106`) require individual desk grid arrangements and booklet checkerboards; mass assembly venues (`Covered Court`) require open-floor capacity for counseling without desk grids; and service counters (`Registrar Window 1`) handle 1-on-1 intake.
2. Intake credentials (Form 138, PSA SECPA, Good Moral, photos, folders) are physical prerequisites for score release, but must be data-driven rather than hardcoded into domain controllers.

## Goals / Non-Goals

**Goals:**
- Add `space_kind` (`room`, `assembly_venue`, `service_point`) to the `Room` aggregate.
- Enforce that seating arrangements and desk grids only associate with `room` spaces.
- Update `/setup/rooms` with space-kind segregation tabs (`All`, `Exam Rooms`, `Assembly Venues`, `Service Windows`) and contextual form inputs.
- Update `ComputeSetupReadinessQuery` so non-room spaces (Covered Court, Window 1) do not penalize exam readiness scores.
- Create an `IntakeRequirement` model and `/setup/requirements` management page for physical credentials.

**Non-Goals:**
- **No Queue Management System (QMS):** No virtual lines, ticketing, or queue tracking. Staff use direct search/lookup by Name or NOA Number.
- **No Standalone Envelope Printing:** Offline physical folder labeling is standard; dedicated envelope label templates are deferred.
- **No Hardcoded Room/Requirement Constants:** Core domain actions must never reference string constants like `ITBR 106` or `Form 138`.

## Decisions

### Decision 1: Single Room Aggregate with `space_kind` Enum
* **Decision:** Keep all physical locations in the `rooms` table with a `space_kind` column (VARCHAR(32) backed by a PHP Enum `SpaceKind: string { case Room = 'room'; case AssemblyVenue = 'assembly_venue'; case ServicePoint = 'service_point'; }`).
* **Why over separate tables:** Avoids polymorphic foreign keys in `exam_sessions` and `consultation_sessions`, reuses the active/capacity/institution lifecycle, and matches existing room seeders.

### Decision 2: Guarding Seating Arrangements by Space Kind
* **Decision:** `SaveSeatingArrangement` and room-seating associations reject any room where `space_kind !== SpaceKind::Room`. In `Room`, `default_seating_arrangement_id` is automatically set to `null` if space kind is not `room`.
* **Why:** Prevents staff from accidentally generating a 30-desk grid for a gymnasium or an intake window.

### Decision 3: Data-Driven Intake Requirements Catalog
* **Decision:** Create an `intake_requirements` table (`institution_id`, `code`, `label`, `applicant_track`, `item_kind`, `is_mandatory`, `is_active`, `sort_order`) managed at `/setup/requirements`, following the exact pattern of `/setup/grades`.
* **Why:** Allows campuses to add or modify required documents (e.g. adding a vaccination card or honorable dismissal) without schema migrations or code refactoring.

## Risks / Trade-offs

- **Existing Room Records:** Adding `space_kind` could break existing rooms if non-null without default.
  * *Mitigation:* Migration adds `space_kind` with default `'room'`, making it 100% backward compatible with existing seeders and tests.
- **Readiness Score Drift:** If `ComputeSetupReadinessQuery` is not updated, adding `Covered Court` would flag a missing seating arrangement.
  * *Mitigation:* Explicitly scope the seating readiness check to `Room::query()->active()->where('space_kind', 'room')`.
