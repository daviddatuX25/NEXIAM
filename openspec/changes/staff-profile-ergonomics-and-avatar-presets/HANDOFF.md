# HANDOFF: Staff Profile Ergonomics & Avatar Presets

## Delivered Scope

- `/staff/profile` supports nine bundled office-worker SVG avatar presets, initials fallback, and optional photo upload.
- Uploads accept JPEG/PNG/WebP up to 2 MB and 4096×4096 pixels; server decodes, center-crops, resizes to 256×256 PNG, and stores the normalized image on the public disk. Previous uploads are deleted when replaced or reset.
- Staff can manage campus extension, room/office, and consultation-hour fields on their own profile. This cut does not expose a staff-wide or applicant-facing directory.
- Authenticated staff shell shows avatar, name, office, direct profile link, account-menu profile/security links, and sign-out. Mobile header has a direct avatar-to-profile shortcut; mobile sidebar card has a 48 px minimum target.
- Profile avatars are served via the public storage disk. Do not store sensitive or confidential images as avatars.

## Developer Demo Access

After the standard disposable-development reset, use the seeded accounts below (password `password`):

- **Profile Ergonomics Demo (Program Head):** `profile.ergonomics@nexiam.test` (password `password`; seeded with academic-executive SVG avatar and sample office/contact details)
- Registrar Clerk: `registrar.clerk@nexiam.test`
- Registrar Admin: `registrar.admin@nexiam.test`
- Guidance Counselor: `guidance.counselor@nexiam.test`
- Program Head: `program.head.bsn@nexiam.test`
- HR Administrator: `hr.admin@nexiam.test` (email/password are controlled by `config/seed.php`)

The new profile demo login is additive and does not reset existing user passwords.

Profile URL: `/staff/profile` (for example, `http://localhost:18000/staff/profile`). Staff avatars default to monogram initials until selected; the profile page contains all preset/upload controls and directory fields.

## Reset / Recreate

From `system/` and only against a disposable local development database:

```bash
docker compose exec -T app php artisan migrate:fresh --seed
```

This is destructive to the selected database. `DatabaseSeeder` now creates the profile-ergonomics demo account as part of its standard seed.

To add it without resetting existing demo identities or passwords, run this only on an already-seeded development database:

```bash
docker compose exec -T app php artisan db:seed --class=StaffProfileErgonomicsDemoSeeder
```

## Verification

- `tests/Feature/Staff/StaffProfileErgonomicsTest.php`: 9 passed (96 assertions), including image normalization, preset selection, upload rejection, directory ownership isolation, and shared-auth projection.
- Focused regression run `StaffProfileErgonomicsTest.php`, `StaffProfileSecurityTest.php`, and `PersonnelLifecycleTest.php`: 42 passed (370 assertions).
- Pint passed for the modified PHP files.
- Vite production build completed in 70 seconds. Existing output includes Svelte initial-prop warnings in unrelated admission pages and the repository's large-chunk warning.
- Browser smoke with `profile.ergonomics@nexiam.test` verified the desktop profile, all nine SVG presets, owner-only contact data, account popover, and direct sidebar navigation. At 390×844, the profile avatar shortcut is 48×48, drawer identity link is 55 px tall, and the account menu stays within the viewport and closes on Escape with focus restored. No browser exceptions were recorded.
- Visual space-utilization audit: updated `/staff/profile` from a narrow single-column container (`max-w-2xl`) into a balanced responsive 2-column grid on desktop (`lg:grid-cols-2 max-w-7xl`). Left column presents Identity, Campus Office Details, and Staff Avatar (`AvatarSelector`); right column presents Change Password, Security/MFA, and Linked Accounts. Mobile preserves clean 1-column touch-friendly stacking.
- Applied the same multi-column desktop ergonomics to related staff multi-section forms (`Consultation/ConsultationSessionCreate.svelte`, `Consultation/ConsultationSessionEdit.svelte`, `Setup/Rooms/RoomForm.svelte`, `Setup/Cycles/Create.svelte`, `Setup/Cycles/Edit.svelte`, `Setup/Cycles/Notifications.svelte`, `Staff/Personnel/Create.svelte`, and `Staff/Personnel/Edit.svelte`).
- Photo mode rendered the dropzone and browse/upload controls on mobile. Automated browser file selection was not exercised; upload behavior is covered by Pest.
- Full suite command completed with **122 failed, 11 skipped, 1,628 passed (34,879 assertions)** in 7,510.73s. Failure set includes OMR seeder/data and memory-limit issues, an existing missing `RecordAuditEvent` class in `RoomController`, consultation-release fixture failures, OMR geometry/identity assertions, `SetupHubTest` category-count drift, and `UiKit/GalleryTest` Xiam props. These are outside the staff profile files changed in this cut; the full suite is not green.

## Relevant Tests

```bash
docker compose exec -T app php artisan test --compact tests/Feature/Staff/StaffProfileErgonomicsTest.php tests/Feature/Staff/StaffProfileSecurityTest.php tests/Feature/Staffing/PersonnelLifecycleTest.php
```
