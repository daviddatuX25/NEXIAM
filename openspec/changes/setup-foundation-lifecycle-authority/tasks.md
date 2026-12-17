## 1. Action Implementation & Invariant Guards

- [x] 1.1 `ActivateAcademicCycle` and `DeactivateAcademicCycle` enforce singleton active cycle per institution, primary window synchronization, and `foundation.cycle_activated` audit.
- [x] 1.2 `StoreApplicationWindow` enforces current-institution cycle scope, timestamp chronological ordering, and cycle date bounds under lock with `setup.window_upserted` audit.
- [x] 1.3 `PublishPrivacyPolicy` enforces singleton active policy, SHA-256 revision verification, and audit event.
- [x] 1.4 `UpdateRoom` guards against deactivating or converting room space kind when active future exam or consultation sessions exist.

## 2. Feature Tests & Verification

- [x] 2.1 Verify `SetupFoundationAuthorityTest.php` covering positive cycle activation/deactivation, foreign cycle window rejection, window timestamp bounds, room future-session deactivation rejection, and policy publication revision audit (**4 passed / 22 assertions**).
- [x] 2.2 Validate OpenSpec artifacts with `--strict`.
