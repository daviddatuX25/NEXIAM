# Design: Interactive Campus Wayfinding & Room Spatial Intelligence

## Architecture & Data Flow

### 1. Spatial Invariant Contract
- Coordinates must be either both null or both present: `(latitude IS NULL AND longitude IS NULL) OR (latitude IS NOT NULL AND longitude IS NOT NULL)`.
- Numeric bounds: `-90.0000000 <= latitude <= 90.0000000` and `-180.0000000 <= longitude <= 180.0000000`.
- Precision: 7 decimal places represents ~1.11 cm at the equator, ample for physical doorway target pins. `0.0` is a valid coordinate, never conflated with missing/null.
- Spatial pins denote the physical entrance doorway of the venue.

### 2. Media Lifecycle & Visual Door Recognition
- Photo storage uses the `public` storage disk at `rooms/{institutionId}/{uuid}.webp`.
- Server-side upload handler (`StoreRoomPhoto`):
  - Validates MIME type (JPEG, PNG, WebP) and maximum file size (2 MiB).
  - Inspects raster signatures using PHP GD.
  - Automatically respects and corrects EXIF orientation prior to stripping all metadata (including camera GPS tags).
  - Resizes proportionally to a max of 1200×900 and re-encodes to WebP.
  - Client framing: uncropped 3:4 portrait aspect ratio with `object-cover object-top` ensuring that room plaques and number signs above the door are never clipped.

### 3. OpenStreetMap Leaflet Coordinate Picker
- Uses Leaflet v1.9.x (~42 KB JS + 4 KB CSS).
- Basemap: OpenStreetMap standard tiles (`https://tile.openstreetmap.org/{z}/{x}/{y}.png`) with required visible attribution.
- Zero API key dependencies. Graceful fallback to manual decimal coordinate inputs if tile fetching fails.
- One-shot GPS auto-stamp button calls `navigator.geolocation.getCurrentPosition()` to populate the draft marker with an explicit accuracy readout (e.g. `±3m`), requiring staff to review before saving.

### 4. Zero-Tracking Privacy Architecture (RA 10173)
- Seeded `PublicPolicy` record:
  - `publisher_key`: `'office:registrar'`
  - `kind`: `'privacy'`
  - `title`: `'Campus Navigation & Geolocation Privacy Notice'`
  - Content details: transient RAM-only processing, zero server logging, voluntary participation, and complete manual fallback.
- Client-Only Geodesic Processing:
  - The server only pushes down static room coordinates and entrance media.
  - Device GPS and orientation are never transmitted over HTTP or WebSocket.
  - Pre-flight drawer (`LocationPrivacyDrawer.svelte`) renders before native browser permission dialogs, binding to the published policy digest.
  - If refused or revoked, candidate immediately receives full access to the 3:4 door photo, building name, floor level, and textual landmark cues.

### 5. Client Wayfinding Engine & Geodesics
- **Haversine Distance:**
  $$d = 2R \arcsin\left(\sqrt{\sin^2(\Delta\phi/2) + \cos\phi_1\cos\phi_2\sin^2(\Delta\lambda/2)}\right)$$
- **Forward Azimuth Bearing:**
  $$\theta = \operatorname{atan2}(\sin\Delta\lambda\cos\phi_2, \; \cos\phi_1\sin\phi_2 - \sin\phi_1\cos\phi_2\cos\Delta\lambda)$$
- **Android 3D Tilt Normalization:**
  Computes Euler matrix projection of the device's top vector $(0, 1, 0)$ onto the horizontal ground plane:
  $$V_x = -\cos(z)\sin(y) - \sin(z)\sin(x)\cos(y), \quad V_y = -\sin(z)\sin(y) + \cos(z)\sin(x)\cos(y)$$
  $$\text{heading} = (\operatorname{atan2}(V_x, V_y) \cdot \frac{180}{\pi} + 360) \pmod{360}$$
- **Continuous Rotation Tracking:**
  Maintains continuous cumulative degrees to prevent reverse $358^\circ$ spinning transitions across the $0^\circ / 360^\circ$ North boundary.

### 6. Proximity HUD State Machine
- **Stage 1 (Overview, $d > 100\text{m}$):** Ambient door photo backdrop with soft dark scrim, top-right radar pill, centered Kuya Xiam welcome dialog.
- **Stage 2 (Walking, $20\text{m} \le d \le 100\text{m}$):** Large center rotating needle, distance pill, walking Kuya Xiam companion, door photo peek thumbnail.
- **Stage 3 (Arrival, $d < 20\text{m}$ or indoor weak GPS):** Uncropped 3:4 door hero photo, mini needle badge, celebrating Kuya Xiam, check-in instructions.
- **Hysteresis:** Thresholds incorporate $\pm 3\text{m}$ buffer to eliminate boundary flicker.
- **Manual Stage Tabs:** Applicants can toggle between Overview, Compass, and Door Photo at any moment.

### 7. Compact desktop modal — founder correction (2026-10-19)
- `Applicant/Schedule.svelte` Find Venue supplies the assigned room directly to the shared `VenueCompassHud`. Its destination-selected mode, not only the generic directory, is the sizing target.
- Keep mobile's `96dvh` full-width bottom sheet and 240px map. From `sm`, center within padded viewport bounds, cap width at `max-w-2xl` and height at `min(680px, calc(100dvh - 3rem))`; use a 220px map capped at `35dvh`, smaller compass and existing internally scrolling details.
- Preserve map identity, directory/search, consent, manual/GPS behavior, orientation, Back to Map, photo expansion and Close. Do not change shared dialog primitives, navigation availability or Xiam publication rules for this styling correction.
- Lower launcher visibility is separate: applicant mobile Wayfinder dispatches `nexiam:open-wayfinding`; the desktop Compass action is inside Xiam's floating `?` capsule. That generic HUD is gated by `XiamDock` mounting and non-staff/enabled panel state; Schedule's direct Find Venue mount is independent. No missing-control cause for the founder's authenticated account is inferred from the sizing repair.


### 8. Founder-approved destination-only Maps handoff — 2026-10-29

Keep internal GPS/heading processing, consent, manual positioning and OpenStreetMap behavior unchanged. The founder separately approved one optional external directions link that includes only the selected venue's validated latitude/longitude. Build `https://www.google.com/maps/dir/?api=1&destination=...` from a fixed origin and encoded numeric coordinates; never use device origin or applicant data. No Google SDK, API key, tile layer, preconnect, automatic fetch, analytics click event or new storage is introduced.

Render the secondary link in the selected destination's details, visibly name Google Maps as external, retain a 44px activation target, and suppress opener/referrer disclosure. Google handles its own permissions and app/browser routing after the deliberate click. Missing or invalid venue coordinates withhold only this link, not internal landmark navigation.

Primary API reference: [Google Maps URLs](https://developers.google.com/maps/documentation/urls/get-started#directions-action). The universal HTTPS URL can open the installed Maps app where supported; physical-device/app handoff is not inferred from a browser URL check.

