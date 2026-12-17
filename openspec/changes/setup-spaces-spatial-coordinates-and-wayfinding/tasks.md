# Tasks: setup-spaces-spatial-coordinates-and-wayfinding

## 1. Database Schema & Room Foundation
- [x] 1.1 Create migration `add_spatial_and_visual_columns_to_rooms_table` adding nullable `latitude`, `longitude`, `building_name`, `floor_level`, `photo_path`, `directions_hint` with spatial index.
- [x] 1.2 Update `Room.php` model with casts (`latitude` and `longitude` as float/decimal, fillable fields, pair-invariant helper).
- [x] 1.3 Update `StoreRoomRequest.php` and `UpdateRoomRequest.php` with validation rules (pair completeness, WGS84 bounds, max string lengths).
- [x] 1.4 Update `CreateRoom.php` and `UpdateRoom.php` actions to persist spatial fields.
- [x] 1.5 Write Pest feature test `tests/Feature/Setup/RoomSpatialAttributesTest.php` asserting PostgreSQL & SQLite parity for spatial updates, pair validation, and bounds checking.

## 2. Media Pipeline & Staff Authoring
- [x] 2.1 Implement `StoreRoomPhoto.php` action and controller endpoint `POST /setup/rooms/{room}/photo` with EXIF orientation correction, GD resizing to WebP, and public disk storage.
- [x] 2.2 Create `system/resources/js/Components/Setup/CoordinatePicker.svelte` embedding Leaflet with OpenStreetMap tiles, draggable pin, attribution, and manual input fallback.
- [x] 2.3 Create `system/resources/js/Components/Setup/RoomPhotoUploader.svelte` with dropzone and 3:4 portrait preview.
- [x] 2.4 Update `RoomForm.svelte` to integrate building name, floor level, directions hint, CoordinatePicker, GPS auto-stamp button, and photo uploader.

## 3. Seeded Privacy Notice & Pre-Flight Consent
- [x] 3.1 Update `PublicPoliciesDemoSeeder.php` to seed the published "Campus Navigation & Geolocation Privacy Notice" under `office:registrar`.
- [x] 3.2 Implement `LocationPrivacyDrawer.svelte` with non-technical zero-tracking notice, direct link to published policy, and voluntary accept/decline choices.
- [x] 3.3 Write feature test asserting seeded wayfinding policy exists with valid SHA-256 content digest.

## 4. Client Wayfinding Engine & Mathematical Tests
- [x] 4.1 Implement `wayfinding-engine.ts` with Haversine distance, forward azimuth, Android 3D tilt normalization, circular low-pass filter, and `ContinuousRotationTracker`.
- [x] 4.2 Write Vitest unit tests in `tests/Unit/wayfinding-engine.test.ts` verifying geodesic distance, angle wrap-around, continuous rotation, and tilt projection.

## 5. Proximity HUD & Kuya Xiam Integration
- [x] 5.1 Implement `VenueCompassHud.svelte` with 3-stage adaptive layout (Overview >100m, Walking 20-100m, Arrival <20m), hysteresis, Kuya Xiam reactive states, and embedded status chips.
- [x] 5.2 Integrate wayfinding HUD launcher into applicant `Schedule.svelte` and `Consultation.svelte`.
- [x] 5.3 Write Vitest component test for `VenueCompassHud.svelte` asserting stage transitions and manual override.

## 6. Verification & Handoff
- [x] 6.1 Run `vendor/bin/pint --dirty --format agent` on modified PHP files.
- [x] 6.2 Run Pest feature tests and Vitest suite to ensure all tests pass.
- [x] 6.3 Run `npm run build` to verify clean frontend bundle.
- [x] 6.4 Validate OpenSpec change via `openspec validate`.
- [x] 6.5 Update `HANDOFF.md` with demo credentials and verification steps.

## 7. Desktop Find Venue modal correction — 2026-10-19
- [x] 7.1 Bound the shared destination-selected desktop HUD and reduce desktop map/compass proportions without changing the existing mobile sheet, consent or navigation state.
- [x] 7.2 Verify compiled destination mode at desktop/mobile/short-desktop sizes, independently scrolling details, directory search, map orientation, Back to Map and Close; record focused tests/build, rollout and existing diagnostic limits.
- [x] 7.3 Document the lower Tools/Compass entry's current Xiam-dependent visibility separately from Schedule's direct Find Venue entry; do not add a duplicate launcher or change publication/permission rules without a separate traced decision.

## 8. Optional destination-only Maps handoff — founder approved 2026-10-29

- [x] 8.1 Record the destination-only privacy/product boundary without changing internal sensor consent, tracking or manual navigation.
- [x] 8.2 Add the explicit external link for valid venue coordinates only; enforce a fixed HTTPS provider, destination-only query, no-referrer/opener protection and no automatic provider fetch. Focused component suite: 23 tests passed.
- [x] 8.3 Verify the matched compiled link and manual/GPS behavior, record actual release state and preserve the physical-device qualification limit. Do not claim that an installed Maps app was exercised by desktop browser inspection.

