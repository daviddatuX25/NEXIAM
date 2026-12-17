# Setup Foundation Lifecycle Authority — Handoff

## Delivered Scope

This change establishes Action-first authority for Setup foundation models:
- `App\Setup\Actions\ActivateAcademicCycle`:
  - Locks the institution and target cycle under transaction with `lockForUpdate()`.
  - Deactivates previous active cycles for the institution, ensuring the singleton active cycle invariant.
  - Automatically updates primary window status to `published` and any other windows to `closed`.
  - Emits `foundation.cycle_activated` audit event.
- `App\Setup\Actions\DeactivateAcademicCycle`:
  - Updates target cycle to `is_active = false` and closes published windows under lock and audit.
- `App\Setup\Actions\StoreApplicationWindow`:
  - Enforces current-institution cycle scope (rejects foreign cycles).
  - Validates chronological timestamp order (`closes_at > opens_at`).
  - Enforces window date bounds strictly within the academic cycle's `opens_on` and `closes_on` dates.
  - Emits `setup.window_upserted` audit event.
- `App\Setup\Actions\PublishPrivacyPolicy`:
  - Locks policies, deactivates previous active policies, validates computed SHA-256 content revision, and emits `setup.privacy_published` audit event.
- `App\Foundation\Actions\UpdateRoom`:
  - Guards against deactivating a room (`is_active = false`) or changing its space kind to a non-room (`SpaceKind::AssemblyVenue` etc.) if active future exam or consultation sessions exist.

## Verification Evidence

- Backend tests passed:
  - `tests/Feature/Setup/SetupFoundationAuthorityTest.php`: **4 passed / 22 assertions**
- Scoped Pint: passed.
- OpenSpec validation: `openspec validate setup-foundation-lifecycle-authority --strict` passed.
