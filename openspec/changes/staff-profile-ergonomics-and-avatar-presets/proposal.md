## Why

Staff users currently lack a direct, prominent way to navigate to `/staff/profile` from the navigation sidebar or mobile drawer, and staff identity is restricted to a plain monogram without institutional context. Furthermore, staff need role-tailored visual identity (office-worker SVG vector presets) and an optional photo upload without compromising campus LAN airgap requirements, external CDN dependencies, or leaking unauthorized external photo telemetry.

## What Changes

- **Navigation Sidebar Modernization (Desktop):** Upgrade the sidebar footer in `StaffLayout.svelte` to feature an interactive staff identity card with the user's avatar badge, display name, office title, and active presence dot. Clicking the identity card navigates directly to `/staff/profile`. An accessible dropup menu provides one-click navigation to Profile, Security/MFA, and Sign Out.
- **Mobile Navigation Ergonomics:** Ensure mobile drawer footer features a $\ge 48\text{px}$ touch-target staff identity card, and add a quick-tap avatar button to the mobile top header for instant 1-tap profile access without opening the drawer.
- **Office-Worker SVG Vector Avatar Presets:** Introduce 9 zero-storage, self-contained, inline SVG presets designed for academic campus roles (`counselor`, `records`, `academic_exec`, `tech_admin`, `admissions`, `exam_proctor`, `health`, `evaluator`, `faculty`) and monogram fallback. Operates 100% offline without external CDN calls.
- **Optional Local Photo Upload Studio:** Provide optional square photo upload (JPEG, PNG, WebP ≤2 MB), decoded/cropped to a normalized square image and stored on the public disk. This is for non-sensitive portraits only; the URL is not a private access boundary.
- **Owner-Only Office Contact Fields:** Add `phone_extension`, `room_number`, and `consultation_hours` to the staff member's own `/staff/profile`. A staff-wide or applicant-facing directory is not included in this change.
- **Global Inertia Share Projection:** Update `HandleInertiaRequests.php` to project `avatar`, `office`, and `roles` on `auth.user` globally across all staff views.

## Capabilities

### New Capabilities
- `staff-profile-ergonomics`: Self-service staff avatar selection (office-worker SVG presets and local photo upload), campus desk directory information, and sidebar/mobile navigation shell integration.

### Modified Capabilities
- None.
