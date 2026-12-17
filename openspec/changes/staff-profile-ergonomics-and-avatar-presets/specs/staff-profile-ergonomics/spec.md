## ADDED Requirements

### Requirement: Staff Avatar Customization
The system SHALL allow authenticated staff members to personalize their profile representation using either a curated office-worker SVG vector preset, an uploaded square photo, or the default two-letter monogram initials.

#### Scenario: Selecting an Office-Worker SVG Preset
- **WHEN** an authenticated staff member submits `POST /staff/profile/avatar` with `type="preset"` and a valid `preset` key from `['counselor', 'records', 'academic_exec', 'tech_admin', 'admissions', 'exam_proctor', 'health', 'evaluator', 'faculty']`
- **THEN** the system SHALL update `staff_profiles.avatar_type` to `preset`, persist the `avatar_preset`, purge any previously stored uploaded photo file, and project the updated SVG avatar across all authenticated staff shells.

#### Scenario: Uploading a Custom Staff Photo
- **WHEN** an authenticated staff member uploads a valid image file (JPEG, PNG, WebP up to 2MB) via `POST /staff/profile/avatar` with `type="upload"`
- **THEN** the system SHALL validate the file format and dimensions, securely store the asset in public disk storage under `avatars/`, update `staff_profiles.avatar_type` to `upload` with the storage path, clear any preset value, and return the public URL.

#### Scenario: Resetting Avatar to Monogram Initials
- **WHEN** an authenticated staff member submits `POST /staff/profile/avatar` with `type="initials"`
- **THEN** the system SHALL update `staff_profiles.avatar_type` to `initials`, remove any stored avatar file, clear the preset key, and fall back to the two-letter display initials.

### Requirement: Staff Office and Contact Details
The system SHALL let an authenticated staff member manage their own office contact fields on `/staff/profile`. In this change, those fields are available only in the owning staff member's profile; they SHALL NOT be exposed through a public or staff-wide directory.

#### Scenario: Updating Personal Office Details
- **WHEN** an authenticated staff member submits `POST /staff/profile/directory` with valid `phone_extension`, `room_number`, and `consultation_hours`
- **THEN** the system SHALL update only the authenticated user's `staff_profiles` record, display the saved values to that profile owner, and emit an audit log entry for the change.

### Requirement: Navigation Shell Identity and Profile Quick Access
The system SHALL integrate staff identity, presence, and profile navigation into both desktop and mobile layouts.

#### Scenario: Desktop Sidebar Footer Profile Navigation and Menu
- **WHEN** an authenticated staff member views the desktop staff layout
- **THEN** the sidebar footer SHALL display their avatar badge, display name, office title, and presence indicator; clicking the identity card SHALL navigate to `/staff/profile`, and clicking the menu trigger SHALL display a popover with quick links to profile sections and sign-out.

#### Scenario: Mobile Navigation Drawer and Header Quick Access
- **WHEN** an authenticated staff member accesses the application on a mobile viewport
- **THEN** the mobile navigation drawer footer SHALL provide a $\ge 48\text{px}$ touch-target identity card linking to `/staff/profile`, and the top header SHALL display an avatar button enabling direct single-tap access to `/staff/profile`.
