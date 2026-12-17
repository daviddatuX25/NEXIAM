## 1. Database Schema & Models

- [X] 1.1 Create migration `2026_10_02_150000_add_avatar_and_directory_to_staff_profiles_table.php` for `avatar_type`, `avatar_preset`, `avatar_path`, `phone_extension`, `room_number`, and `consultation_hours`
- [X] 1.2 Update `StaffProfile` model with fillable attributes, `avatarProjection()`, and `directoryProjection()` methods
- [X] 1.3 Run database migrations in Compose runtime

## 2. Backend Domain Actions & Inertia Data Sharing

- [X] 2.1 Implement `UpdateStaffAvatar` action validating allowed presets and handling normalized image storage under public disk
- [X] 2.2 Implement `UpdateStaffDirectoryInfo` action validating phone extension, room number, and consultation hours
- [X] 2.3 Implement ProfileController endpoints (`updateAvatar`, `updateDirectory`) and define routes in `routes/web.php`
- [X] 2.4 Update `HandleInertiaRequests` middleware to project `avatar`, `office`, and `roles` on `auth.user`

## 3. Svelte 5 Avatar Components & Profile Cards

- [X] 3.1 Build `AvatarBadge.svelte` supporting SVG vector presets, uploaded photos, and two-letter monogram initials across sizes (`xs`, `sm`, `md`, `lg`, `xl`)
- [X] 3.2 Build `AvatarSelector.svelte` featuring the 9 campus role SVG presets, file upload dropzone, and initials reset
- [X] 3.3 Integrate Avatar selector and owner-only office detail cards into `Profile/Show.svelte`

## 4. Navigation Shell Modernization (Desktop & Mobile)

- [X] 4.1 Update desktop sidebar footer in `StaffLayout.svelte` with interactive staff card (avatar badge, presence indicator, direct `/staff/profile` link) and responsive, keyboard-dismissible account popover
- [X] 4.2 Update mobile navigation drawer footer with ≥48px touch targets and add top-header avatar button for 1-tap profile access

## 5. Verification & Testing

- [X] 5.1 Write Pest feature tests covering every avatar mode, upload validation/normalization/replacement, directory ownership isolation, and Inertia projections in `tests/Feature/Staff/StaffProfileErgonomicsTest.php`
- [X] 5.2 Add a profile-ergonomics demo staff seed and record its credentials and recreate commands in `HANDOFF.md`
- [X] 5.3 Run Pint code style formatting, Vite build, and full test suite verification; record outcomes and unrelated baseline failures in `HANDOFF.md`
