## Why

Setup domain operations (`AcademicCycle`, `ApplicationWindow`, `PrivacyPolicy`, `Room`) are foundational prerequisites for admission intake and examination scheduling. Direct controller database writes and missing Action-level locks, cycle-date validations, and future-session deactivation guards risk corrupted state when invoked by concurrent human staff, system jobs, or future AI agents.

## What Changes

- Canonical Action ownership for `AcademicCycle`: `ActivateAcademicCycle` (locks institution, enforces singleton active cycle, synchronizes primary/other windows, and audits) and `DeactivateAcademicCycle`.
- Canonical Action ownership for `ApplicationWindow`: `StoreApplicationWindow` locks cycle, enforces institution scope, validates window timestamps are chronologically ordered and bounded within the cycle's dates, and audits under transaction.
- Canonical Action ownership for `PrivacyPolicy`: `PublishPrivacyPolicy` locks policies, deactivates previous active policies, validates SHA-256 content revision, and audits.
- Invariant guard for `Room`: `UpdateRoom` rejects deactivating a room or converting it to a non-room space kind if the room is assigned to active future exam or consultation sessions.
- Controllers (`AcademicCycleController`, `ApplicationWindowController`, `PrivacyPolicyController`, `RoomController`) act as thin HTTP adapters delegating to these Actions.

## Capabilities

### New Capabilities

- `setup-foundation-lifecycle-authority`: Action-first lifecycle, institution/date scoping, and future-session guards for Setup foundation models.

### Modified Capabilities

None.
