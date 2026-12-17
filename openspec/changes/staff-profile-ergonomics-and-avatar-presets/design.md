## Context

Staff users navigate NEXIAM through `StaffLayout.svelte`. Currently, the sidebar footer only exposes the user's name and email with a "Sign out" button, providing no direct route to `/staff/profile`. Additionally, the existing staff visual identity is limited to a plain monogram circle. Staff members operating in campus admissions, guidance, and proctoring need an institutional avatar (with zero-network-overhead SVG presets tailored to university roles) and optional photo upload, along with campus directory info (extension, room number, consultation hours).

## Goals / Non-Goals

**Goals:**
- Provide direct, intuitive navigation to `/staff/profile` from the desktop sidebar footer, mobile navigation drawer, and mobile top header.
- Provide a curated set of 9 office-worker SVG vector avatar presets that work 100% offline with zero external network requests or disk storage overhead.
- Provide an optional local photo upload feature with strict client-side and server-side validation (JPEG/PNG/WebP, max 2MB, maximum 4096×4096 source dimensions).
- Provide self-service contact fields on `staff_profiles` (`phone_extension`, `room_number`, `consultation_hours`) displayed only to the owning staff member in `/staff/profile`; a directory browse/share surface is explicitly outside this cut.
- Share the user's avatar, office title, and role helpers globally through `HandleInertiaRequests.php` for authenticated shell presentation.

**Non-Goals:**
- Hotlinking or importing external Google profile images.
- External CDN avatar dependencies (e.g. Gravatar or external DiceBear API) that would fail on airgapped campus LANs.
- Public or staff-wide directory lookup, or exposing the owner-only contact fields to other users.

## Decisions

### 1. Hybrid Avatar Strategy: Role-Tailored SVG Presets First, Local Storage Upload Second
- **SVG Presets:** Curate 9 role-themed SVG avatars (`counselor`, `records`, `academic_exec`, `tech_admin`, `admissions`, `exam_proctor`, `health`, `evaluator`, `faculty`). These render client-side with zero storage overhead and remain available offline.
- **Local Photo Upload:** Accept JPEG/PNG/WebP up to 2 MB and 4096×4096 source dimensions. The server decodes each image, center-crops it to a square, resizes to 256×256, and re-encodes it as PNG before storage, stripping source metadata and normalizing the output. Replacement/reset deletes the prior file.
- **Audience:** Uploaded photos use the public disk so authenticated shells can render a direct avatar URL. Staff must not upload confidential images; the URL itself is not an authenticated access boundary. A private-media serving contract is a separate decision.

### 2. Sidebar Footer Split Action & Popover
- The desktop sidebar footer identity card is a two-part interactive component:
  1. The primary area (avatar, name, office, presence indicator) is an Inertia `Link` directly targeting `/staff/profile`.
  2. A dedicated menu button (`MoreVertical`) opens an accessible popover containing quick links ("My Profile & Directory", "Security & Credentials", and "Sign Out").

### 3. Mobile Viewport Touch Targets ($\ge 48\text{px}$)
- In the mobile drawer, the user card is rendered as a full-width card with minimum height of 48px to satisfy WCAG touch targets.
- In the mobile header, an avatar button is mounted next to theme and notification controls to allow 1-tap navigation to the profile without opening the drawer.

## Risks / Trade-offs

- **Risk: Disk Exhaustion / DoS on Photo Upload:**
  - *Mitigation:* Cap uploads at 2MB, restrict to JPEG/PNG/WebP, and purge previous avatar files upon replacement or revert. SVG presets require zero disk space.

- **Risk: Photo URL is not private:** Public-disk avatar URLs can be fetched by anyone who obtains the URL. Keep this use limited to non-sensitive staff portraits; do not upload ID documents or confidential images.
- **Risk: Office contact fields may be mistaken for a browsable directory:** They are owner-only profile settings in this cut. No staff-wide or applicant-facing directory consumes them.
- **Risk: Airgapped Network Failures:**
  - *Mitigation:* All SVG presets and icon assets are packaged directly within the application bundle; zero external CDNs are contacted.
