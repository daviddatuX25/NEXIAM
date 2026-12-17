# Change: Interactive Campus Wayfinding & Room Spatial Intelligence

## Why

NEXIAM's venue model (`Room`) currently captures administrative scalars (`code`, `name`, `space_kind`, `capacity`, `is_active`) but lacks the spatial coordinates, architectural topology, and visual entrance markers required for physical campus wayfinding. On examination days and consultation appointments, candidates arriving at the campus must locate physical rooms (e.g. ITBR 106), assembly venues (e.g. Covered Court), or service counters (e.g. Registrar Window 1) without visual door recognition or directional assistance.

This change introduces:
1. Spatial coordinates (`latitude`, `longitude`), building/floor hierarchy, and uncropped 3:4 entrance door photos to the `rooms` aggregate.
2. An interactive staff authoring experience in `/setup/rooms` powered by a lightweight Leaflet pin picker (OpenStreetMap raster tiles with visible attribution, zero API keys) and a one-shot doorway GPS auto-stamp button.
3. An immutable, seeded Location Privacy Notice under `office:registrar` in compliance with RA 10173 (Philippine Data Privacy Act), featuring an audited pre-flight voluntary consent drawer and a zero-server-tracking guarantee (coordinates and orientation are processed strictly inside browser RAM; zero telemetry is transmitted to the server).
4. A zero-dependency client wayfinding engine (`wayfinding-engine.ts`) with geodesic Haversine distance, forward azimuth bearing, Android 3D tilt compensation, and continuous non-spinning needle rotation tracking.
5. A dynamic 3-stage proximity-adaptive HUD on mobile (`VenueCompassHud.svelte`) that morphs between:
   - Stage 1 (>100m): Immersive Overview (door photo backdrop + centered Kuya Xiam).
   - Stage 2 (20–100m): Walking Compass Hero (large rotating needle + side Kuya Xiam + photo peek).
   - Stage 3 (<20m or indoors): Visual Door Match (3:4 doorway hero photo + mini needle chip + celebrating Kuya Xiam).

## What Changes

- **Database Migration:** Adds nullable `latitude`, `longitude`, `building_name`, `floor_level`, `photo_path`, and `directions_hint` to `rooms` table with coordinate pair invariants and WGS84 range validation.
- **Model Invariants:** Updates `Room.php` with casts, spatial fillables, and pair integrity checks.
- **Form Requests & Actions:** Updates `StoreRoomRequest`, `UpdateRoomRequest`, `CreateRoom`, and `UpdateRoom` to handle spatial fields, and adds `StoreRoomPhoto` for sanitized WebP entrance photo uploads.
- **Setup Authoring Interface:** Updates `RoomForm.svelte` to include building/floor inputs, directions hint, Leaflet coordinate picker with OSM tiles, GPS auto-stamp review, and photo upload.
- **Seeded Privacy Notice:** Seeds an active, published `PublicPolicy` revision titled "Campus Navigation & Geolocation Privacy Notice" under `office:registrar` in `PublicPoliciesDemoSeeder.php`.
- **Pre-Flight Consent:** Implements `LocationPrivacyDrawer.svelte` providing voluntary informed consent with direct policy reference and zero-tracking guarantees.
- **Wayfinding Engine:** Implements `wayfinding-engine.ts` with geodesic calculations, Android 3D tilt normalization, circular low-pass filtering, and `ContinuousRotationTracker`.
- **Proximity HUD & Kuya Xiam Guidance:** Implements `VenueCompassHud.svelte` with 3-stage adaptive layouts, hysteresis, and Kuya Xiam reactive states (`walking`, `wrong_way`, `stationary`, `arrived`, `indoor_fallback`).
- **Applicant & Public Integration:** Embeds wayfinding trigger into applicant `Schedule.svelte`, `Consultation.svelte`, and venue exploration.

## Capabilities

### New Capabilities
- `room-spatial-intelligence`: Manages spatial coordinates, architectural topology, and entrance visual media on rooms for campus wayfinding.
- `campus-compass-wayfinding`: Provides client-only, zero-tracking mobile compass guidance and proximity-adaptive venue recognition for applicants.

### Modified Capabilities
- `setup.rooms.manage`: Extended to authorize spatial coordinate updates, architectural placement, and entrance photo uploads.
