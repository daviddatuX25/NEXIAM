# Specification: spatial-wayfinding

## ADDED Requirements

### Requirement: Spatial Data Attributes on Rooms
The `Room` model MUST support nullable spatial coordinates (`latitude`, `longitude`), architectural hierarchy (`building_name`, `floor_level`), entrance photo path (`photo_path`), and textual landmark cues (`directions_hint`).

#### Scenario: Valid geographic coordinates are stored
- **GIVEN** an authorized staff user with `setup.rooms.manage` capability
- **WHEN** updating a room with `latitude = 17.0823410` and `longitude = 120.4489120`
- **THEN** the coordinates are persisted with 7 decimal places of precision.

#### Scenario: Incomplete coordinate pair is rejected
- **GIVEN** an authorized staff user
- **WHEN** updating a room with `latitude = 17.0823410` and `longitude = null`
- **THEN** the request is rejected with validation error that coordinates must be provided as a complete pair.

#### Scenario: Out of range coordinates are rejected
- **GIVEN** an authorized staff user
- **WHEN** updating a room with `latitude = 95.0`
- **THEN** the request is rejected with validation error that latitude must be between -90 and 90.

### Requirement: Entrance Photo Media Handling
Staff MUST be able to upload a photo of the entrance doorway for an active room. The image MUST be sanitized, stripped of personal metadata, and stored in WebP format on the public asset disk.

#### Scenario: Valid entrance photo upload
- **GIVEN** an authorized staff user with `setup.rooms.manage`
- **WHEN** uploading a valid JPEG or PNG image under 2 MiB
- **THEN** the server corrects orientation, strips EXIF metadata, resizes to a max of 1200x900, encodes to WebP, and updates `photo_path`.

### Requirement: Zero-Tracking Location Privacy Policy
The institution MUST publish an immutable Location Privacy Notice certifying that real-time applicant GPS and heading sensors are processed exclusively client-side in browser RAM, with zero transmission or logging to the server.

#### Scenario: Seeded privacy notice exists
- **GIVEN** an initialized institution database
- **WHEN** querying published public policies for `office:registrar` with kind `privacy`
- **THEN** the "Campus Navigation & Geolocation Privacy Notice" is active with a verifiable SHA-256 content digest.

### Requirement: Voluntary Pre-Flight Consent
Before requesting browser location or orientation permissions, the client MUST display a voluntary pre-flight consent drawer explaining the zero-tracking guarantee and providing manual navigation alternatives.

#### Scenario: Applicant declines location access
- **GIVEN** an applicant opening the wayfinding HUD
- **WHEN** clicking "Browse Manually (Photo & Map Only)"
- **THEN** no browser sensor permissions are requested, and the UI displays the uncropped door photo, floor level, and textual landmarks.

### Requirement: 3-Stage Proximity-Adaptive HUD
The client HUD MUST adapt its layout dynamically based on applicant distance to the target venue:
- Far (>100m): Ambient photo backdrop with centered Kuya Xiam welcome.
- Walking (20m to 100m): Large rotating compass needle with distance readout and walking Kuya Xiam companion.
- Arrival (<20m or indoor weak GPS): Full 3:4 entrance door photo hero with mini needle chip and celebrating Kuya Xiam.

#### Scenario: Transitioning from walking to arrival
- **GIVEN** an applicant navigating to ITBR 106
- **WHEN** their distance decreases below 18 meters
- **THEN** the HUD transitions smoothly to the uncropped 3:4 door photo view with Kuya Xiam in arrival celebration posture.

### Requirement: Responsive Wayfinder Modal Containment
The shared Wayfinder MUST preserve both assigned-destination navigation and destination-directory entry while using a bounded centered modal on desktop and the existing full-width bottom sheet on mobile. Desktop map and compass proportions MUST leave usable space for venue details without changing sensor consent or navigation state.

#### Scenario: Find Venue opens a compact desktop navigation window
- **GIVEN** an applicant has an assigned exam venue
- **WHEN** the applicant opens Find Venue on a desktop viewport
- **THEN** the shared destination-selected HUD MUST use a desktop width cap and a height capped by both 680px and the available viewport
- **AND** its header and map remain visible while the lower details pane scrolls to guidance and entrance-photo controls
- **AND** mobile keeps its existing full-width sheet, map height and navigation behavior.

### Requirement: Optional destination-only external navigation

Under the founder's 2026-10-29 decision, a selected venue with a complete, finite, in-range coordinate pair MAY offer an explicitly labeled Google Maps link as an alternative to internal Wayfinder. This supersedes only the earlier exclusion of third-party handoff. NEXIAM SHALL construct a fixed HTTPS Google Maps directions URL containing only `api=1` and the selected destination coordinates. It SHALL NOT include the device's GPS origin, heading, applicant identity, application number, access key, session, or portal URL. It SHALL NOT prefetch or invoke the external service automatically.

The link SHALL use `noopener noreferrer` and a no-referrer policy. Adjacent copy SHALL explain that Google handles its own location permissions; the internal zero-tracking sensor processing and voluntary consent behavior remain unchanged. Availability of the external link SHALL NOT require the applicant to grant NEXIAM location permission.

#### Scenario: Applicant deliberately opens an external destination
- **GIVEN** a selected venue has a valid coordinate pair
- **WHEN** the applicant chooses the labeled external Google Maps action
- **THEN** the link contains only the venue destination and the Maps API version
- **AND** NEXIAM does not append the applicant's live origin or account/application context
- **AND** the internal Wayfinder remains available and does not gain a new location-collection event

#### Scenario: Venue coordinates are unavailable or invalid
- **GIVEN** either coordinate is missing, blank, nonnumeric, nonfinite, or outside WGS84 bounds
- **WHEN** the venue details are displayed
- **THEN** no external navigation link is offered and existing landmark guidance remains available

