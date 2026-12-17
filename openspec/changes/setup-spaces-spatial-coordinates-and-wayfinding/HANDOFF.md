# Handoff: setup-spaces-spatial-coordinates-and-wayfinding

## 1. Feature Summary
Delivered end-to-end **Interactive Campus Wayfinding, Room Spatial Intelligence & Unified Floating Companion**:
1. **Spatial & Visual Schema:** Nullable `latitude`, `longitude`, `building_name`, `floor_level`, `photo_path`, and `directions_hint` added to `rooms` table with coordinate pair integrity and WGS84 range validation.
2. **Staff Authoring Interface (`/setup/rooms`):** Leaflet map coordinate picker (OpenStreetMap raster tiles with visible attribution), one-shot doorway GPS auto-stamp button (`±3m` accuracy lock), and uncropped 3:4 portrait entrance photo uploader (`rooms/{institution_id}/{uuid}.webp`).
3. **Seeded Demo Venues & SVG Door Assets:** `ReferenceCatalogSeeder.php` seeds realistic coordinates around the developer testing locale in **Tagudin, Ilocos Sur** (`16.935376, 120.443830` / `WCQV+8H Tagudin`) with self-contained 3:4 entrance door SVG illustrations:
   - `ITBR-106` (Testing Lab / Gate Entrance): `16.9355199, 120.4438770` (~16.8m offset, exercises Arrival zone $\le 18\text{m}$ and door photo matching).
   - `RM-101` (Main Hall 101): `16.9356908, 120.4440650` (~43.0m offset, exercises active walking distance and live compass heading).
   - `RM-LabA` (Guidance Lab A): `16.9360055, 120.4445821` (~106.3m offset, exercises mid-range campus guidance).
   - `CC-01` (Covered Court): `16.9339371, 120.4448641` (~194.2m offset, exercises long-range campus orientation).
   - `REG-WIN-1` (Registrar Service Window 1): `16.9351000, 120.4435000` (~46.7m offset southwest).
4. **Public Wayfinding API:** `GET /api/wayfinding/venues` returns active spatial venues ordered by space kind and code with resolved photo paths.
5. **Seeded Privacy Notice & Consent Drawer:** Published Location Privacy Notice under `office:registrar` in `PublicPoliciesDemoSeeder.php` certifying zero server-side tracking (all GPS and heading calculations run transiently in browser RAM), backed by a pre-flight voluntary consent drawer (`LocationPrivacyDrawer.svelte`).
6. **Zero-Dependency Client Wayfinding Engine:** `wayfinding-engine.ts` handling geodesic Haversine distance, forward azimuth, Android 3D tilt normalization, circular low-pass filtering, and `ContinuousRotationTracker` to eliminate $359^\circ \leftrightarrow 1^\circ$ spinning transitions.
7. **Persistent Rotating Live Map, Route Polyline & Outlier Bounding Box:**
   - **Persistent Map Lifecycle & Tile Isolation:** Leaflet map remains mounted and visible in both Directory and Navigating modes (upper canvas, ~240px–280px tall). Bound within an explicit `overflow-hidden isolate` viewport with `leaflet/dist/leaflet.css` imported directly, ensuring tile absolute positioning and zero overflow into the lower scroll pane.
   - **Unified Rotating Compass Rose Card & Dual Trackers:**
     - **Dual Continuous Rotation Trackers:** Independent `ContinuousRotationTracker` instances for both the rotating compass card and destination target pointer to prevent jumpy $359^\circ \leftrightarrow 0^\circ$ spins.
     - **Rotating Compass Rose:** Dial face with cardinal markers (bold red `N` at $0^\circ$, `E` at $90^\circ$, `S` at $180^\circ$, `W` at $270^\circ$) continuously rotates to `-heading` degrees against the top 12 o'clock lubber line, exactly mirroring a physical marine/aviation magnetic compass card.
     - **Destination Target Pointer:** Independent high-visibility directional navigation needle pointing toward `relativeAngle` (`bearing - heading`), pointing straight up at 12 o'clock when the user faces the venue.
     - **Facing Degree Readout:** Clean icon-backed badge displaying actual device heading degrees and cardinal direction without raw emojis.
     - **Absolute Sensor Integration:** Listens to `deviceorientationabsolute` where supported on Android Chrome, falling back to `deviceorientation`, with W3C Euler screen-top projection solving flat-device singularities ($(360 - \alpha) \pmod{360}$).
     - **Zero Emoji Policy:** All raw emojis (`🧭`, `📋`, `🔴`, `🔵`, `▲`) replaced with theme-tokenized Lucide SVG components and pure CSS indicators.
   - **Zoom Retention & Zero Polling Jerk:** Eliminated the continuous `map.setView`/`map.fitBounds` re-zooming loop on GPS ticks. Viewport is framed upon initial venue activation and preserved, with a `[◎ Recenter]` button available on the canvas.
   - **Decluttered Mobile Header (390px Optimized):** Relocated the status chip from the cramped navigation header down into the Telemetry section beside distance counter, leaving the top row spacious with `[← Back to Map]`, venue title, and `[✕]`.
   - **Bottom-Right Location Adjuster:** Positioned `[📍 Adjust My Location]` at `bottom-2 right-2` in compact pill format, eliminating interference with top-left Leaflet zoom controls.
   - **Smart Local Clustering (`clusterLocalVenues`):** Filters out regional outlier test coordinates (>8km away) when calculating bounds, allowing maximum tight zoom (`maxZoom: 19`) focused strictly on the local campus.
   - **Dynamic Bearing Route Vector:** When navigating, draws a live dashed polyline from the user's position (`[🔵 You]`) to the target entrance (`[📍 Destination]`), dynamically updating as the user moves.
   - **Adaptive Dynamic Viewport (`deriveMapViewport`):** Automatically frames both the user and destination with padding during active walking, snapping to high-resolution doorstep zoom (Zoom 19) within 18m of arrival.
   - **Turn-by-Turn Where-to-Go Guidance (`deriveTurnInstruction`):** Displays prominent relative turn indicators (`Straight Ahead`, `Bear Right`, `Turn Right`, `Turn Around`, `Turn Left`, `Bear Left`) above the rotating compass needle.
   - **GPS Jitter Filtering (`filterGpsJitter`):** Suppresses indoor satellite drift under 4m (or within accuracy noise bounds), eliminating erratic map jumping ("playing around the map") when stationary.
   - **Locations Directory Drawer:** Toggled via `[📋 Venues (N)]` button with live search and category chips (`All`, `Rooms`, `Assembly`, `Service Points`).
   - **Unified HUD Console:** Lower scrollable console integrates distance meter telemetry side-by-side with the active rotating compass needle, Kuya Xiam actionable guidance banner, and compact entrance photo preview with `[🔍 Expand Photo]` lightbox modal.
   - **Theme-Aligned Icons:** Replaced raw emojis (`🏛️`, `🧭`, `⚡`, `📍`) with theme-tokenized Lucide SVG icons (`<Building2>`, `<Compass>`, `<Zap>`, `<MapPin>`).
8. **Sensor Honesty & Truthfulness Invariants:**
   - Eliminated false "ON TRACK" badges when GPS is null/unavailable. Status displays `[ 📍 GPS UNAVAILABLE ]` or `[ ⏳ WAITING FOR GPS ]` or `[ 🧭 MANUAL LANDMARK MODE ]`.
   - Eliminated false "You've arrived" claims when distance is unknown. Kuya Xiam truthfully explains: *"Here is what the entrance looks like so you can spot it when you arrive."*
   - Declining location access keeps HUD open in unhindered Manual Landmark Mode.
9. **Unified Expandable Draggable Floating Capsule:**
   - On Public (`HomeLayout`) and Applicant (`ApplicantLayout`) shells, replaces separate standalone launchers with a single shared movable floating capsule.
   - Reuses existing 1:1 pointer drag physics, edge snapping, and localStorage position coordinates.
   - When tapped without drag, expands into two 48px circular buttons: 🧭 Campus Compass (opens `VenueCompassHud`) and ✨ Kuya Xiam AI (opens Xiam Chat).
   - On Staff shell: strictly preserved as the classic single direct-open Xiam AI workspace launcher (never expands; never mounts compass).
---

## 2. Seed & Reset Instructions

To re-seed or verify demo credentials:
```bash
# In system/
docker compose exec -T app php artisan db:seed --class=Database\\Seeders\\ReferenceCatalogSeeder
docker compose exec -T app php artisan db:seed --class=Database\\Seeders\\PublicPoliciesDemoSeeder
```

### Public Homepage
- **URL:** `/`
- **Floating Companion:** Bottom-right draggable launcher
- **Action:** Tap launcher $\to$ Expands to 🧭 Campus Compass and ✨ Kuya Xiam AI $\to$ Tap Compass $\to$ Opens `VenueCompassHud` with destination chips (`ITBR-106`, `CC-01`, `REG-WIN-1`)

### Staff Login
- **URL:** `/login`
- **Email:** `registrar.clerk@nexiam.test` (or `admin.lead@nexiam.test`)
- **Password:** `Admin!2026` / standard demo password
- **Role/Capability:** Holds `setup.rooms.manage` (`CapabilityCatalog::SETUP_ROOMS_MANAGE`)
- **Feature Surface:** `/setup/rooms` $\to$ Edit any venue (e.g. `RM-102` or `ITBR 106`)
- **Launcher Behavior:** Single direct-open Xiam AI workspace (no compass or expansion)

### Applicant Login
- **URL:** `/applicant/login`
- **Reference:** Any seeded applicant (e.g., `PORT-DEFL`)
- **Feature Surface:** `/applicant/schedule` or `/applicant/consultation` $\to$ Assigned appointment card $\to$ Click `[ 🧭 Find Venue ]` or use floating companion capsule

---

## 3. Verification Evidence

### Pest Feature Tests
- `tests/Feature/PublicSite/WayfindingVenuesApiTest.php`: 2 tests / 15 assertions pass.
- `tests/Feature/Setup/RoomSpatialAttributesTest.php`: 7 tests / 26 assertions pass.
- `tests/Feature/Setup/RoomPhotoUploadTest.php`: 4 tests / 19 assertions pass.
- `tests/Feature/Communications/WayfindingPrivacyPolicyTest.php`: 1 test / 8 assertions pass.
- **Total Backend:** 14 tests / 68 assertions passed (0 failures).

### Vitest Frontend Tests
- `tests/frontend/wayfinding-engine.test.ts`: 41 unit tests pass (geodesic distance, bearing, 3D tilt, continuous rotation accumulator, stage transitions, local cluster filtering, dynamic map viewport derivation, turn-by-turn guidance derivation, flat cardinal headings, and GPS jitter suppression).
- `tests/frontend/location-privacy-drawer.test.ts`: 3 component tests pass (zero-tracking notice, voluntary accept/decline choices, localStorage persistence).
- `tests/frontend/venue-compass-hud.test.ts`: 13 component tests pass (locked venue, directory loading, persistent map container, route polyline rendering, doorstep arrival zoom 19, Back to Map navigation, heads-up/north-up rotation toggle, turn guidance display, manual location adjustment on map tap, truthful status labels, manual landmark mode, weak GPS, expanded photo lightbox).
- `tests/frontend/applicant-portal.test.ts`: 8 tests pass.
- **Total Frontend:** 4 test files / 65 tests passed (0 failures).

### Production Vite Bundle
- `npm run build` completed cleanly in 57s with 7,501 modules transformed and zero errors.
### Code Style
- `vendor/bin/pint --dirty --format agent` passed cleanly.

### OpenSpec Validation
- `openspec validate setup-spaces-spatial-coordinates-and-wayfinding` passed cleanly.

## 4. Desktop Find Venue modal sizing — repaired (2026-10-19)

- **Reported entry:** applicant Exam Schedule → assigned appointment → Find Venue. `Schedule.svelte` mounts `VenueCompassHud` with the assigned venue; this repair changes that shared component, not the schedule or booking contracts.
- **Cause/change:** destination mode previously reached **672×864px** at 1440×900 (`max-w-3xl`, `96dvh`, 280px desktop map). Desktop now uses `sm:max-w-2xl`, `sm:max-h-[min(680px,calc(100dvh-3rem))]`, viewport padding, 220px/35dvh map containment and a smaller compass. Headers do not shrink; the lower detail pane continues to scroll. Mobile's full-width `96dvh` sheet, 240px map and larger compass remain.
- **Compiled Chromium evidence:** selected actual local venue `ITBR-104`, declined sensor access and exercised the same shared destination mode used by Find Venue. Desktop **1440×900 → 588×680px**, top/bottom **110/790px**; directory **588×465px**. Mobile **390×844 → 390×810.23px**, bottom-aligned, map **240px**. Short desktop **1280×600 → 588×558px**, top/bottom **21/579px**, map **210px**, lower pane independently scrollable. All measured HUD horizontal overflow was zero; entrance panel was reachable, North Up toggle, Back to Map, Registrar search and Close worked; browser errors were empty.
- **Verification:** `venue-compass-hud.test.ts` + `wayfinding-engine.test.ts` **54 passed / 2 files**; production Vite build passed in **1m 24s**. Scoped ESLint remains failing on existing TS signature/global diagnostics (29 errors / 23 warnings, including arbitrary-value warnings); the detector flagged the unchanged 13px CSS triangle used for the map's heading marker. No geometry/sensor code or diagnostics were suppressed to pass checks.
- **Rollout:** compiled hashed assets copied additively to `system/public/build/assets` and `system/storage/app/nexiam-public-build/assets`, manifests updated, old hashed files retained. Recreate from `system/` with `npm run build -- --outDir storage/app/nexiam-wayfinder-desktop-build-20261019`, then publish that output using the existing additive build procedure. No migration, reset/reseed, new identity, reservation mutation or commit is part of this cut. Existing staff/applicant seed credentials above are unchanged; use the founder's current applicant account at `/applicant/schedule` → Find Venue. Historical demo keys are not asserted current.
- **Lower Tools visibility:** mobile quick-bar Wayfinder and desktop floating `?` → Compass use the generic HUD owned by the mounted/enabled non-staff Xiam panel. Direct Schedule Find Venue owns a separate shared-HUD instance and does not depend on that dock. Current source/local capsule were inspected; no authenticated founder applicant page was available to confirm why their lower control is absent (browser relay unavailable). This styling cut does not change visibility gates or add a second launcher.
- **Acceptance boundary:** actual compiled shared destination-mode browser smoke, not a claim of signing into the founder's account or clicking their specific assigned-session button. No physical-device GPS/heading or entrance-photo lightbox was requalified.

## 5. Manual-pin GPS accuracy integrity — verified locally (2026-10-28)

- `system/resources/js/Components/Wayfinding/VenueCompassHud.svelte` now keeps the live GPS fix and its accuracy separate from a manually locked pin. Live updates continue refreshing the cached fix for **Reset to GPS**, but cannot attach GPS accuracy or arrival confidence to the manual position. A GPS error clears the cached fix while preserving the manual pin until Reset.
- `system/tests/frontend/venue-compass-hud.test.ts` passed **17 tests**. The regressions prove an in-range manual pin (~6m) remains accuracy-unknown and does not show GPS-near guidance after a live fix; Reset restores the distinct latest GPS fix (~11m). A second case confirms a prior cached fix is discarded after a location error.
- `npx vite build --outDir /tmp/nexiam-issue24/build --emptyOutDir --logLevel error` passed. In an isolated local Compose/SQLite runtime with synthetic data, Chromium at 390×844 opened the applicant Wayfinder, applied a synthetic geolocation, placed a manual pin about 17m from the venue, and visibly showed “GPS accuracy unavailable for manual location” without an arrival claim. Reset returned to the synthetic GPS location and its accuracy. OSM tiles were unavailable in this browser run, and no physical device was tested.
- No Google Maps destination was added: the current contract authorizes OpenStreetMap and manual navigation, not a third-party navigation handoff. No production deployment, shared reset, shared-data mutation, print job, or storage operation occurred. The Impeccable detector reported the existing 13px CSS heading-triangle border at line 657; it is unrelated to this fix and was left unchanged.

## 6. Destination-only external navigation — founder decision and local implementation (2026-10-29)

The founder selected “Add destination-only link”: a deliberate Google Maps action may include the selected venue coordinates only, never the applicant's live origin or account/application context. This supersedes the third-party exclusion in the historical section above, not its internal zero-tracking or manual-navigation rules.

`VenueCompassHud.svelte` now constructs the fixed universal Google Maps directions URL only from a complete finite WGS84 pair. It is explicitly labeled external, has a 44px target and `target=\"_blank\"`, `rel=\"noopener noreferrer\"`, `referrerpolicy=\"no-referrer\"`. No Google SDK, API key, automatic fetch/prefetch, origin coordinate, room/account/application identifier or click telemetry is added. Google handles its own location permissions after the user opens the link.

The current source `venue-compass-hud.test.ts` suite passed **23 tests**, including invalid-coordinate suppression and destination-only/no-referrer/no-auto-fetch checks. An isolated compiled 390px applicant Wayfinder proof with synthetic GPS kept manual accuracy unknown and Reset restored the latest fix. A separate final component build rendered the actual external link at 390px with a measured **44px** hit target, no horizontal overflow, only `api` and `destination` URL parameters, and no-referrer; the link was not clicked. No physical-device GPS, satellite imagery or installed Google Maps app was tested. The separate full-app build timed out under shared memory pressure; no full-build pass or live activation is claimed.

The scoped design detector reported only the pre-existing 13px map-heading triangle border; it was not changed by this link. The current hosted frontend has not received this local amendment.

Existing synthetic credentials, Rooms seed data and recreate commands are unchanged. No migration, reset, applicant data, template, queue, storage provider or immutable published-policy mutation is part of this link change.

