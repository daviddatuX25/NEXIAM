# Change: Theme State Persistence and Anti-FOUC Synchronization

## Why

Users experience dark mode resetting to light mode upon browser refresh across NEXIAM pages (including staff portal, login, and authenticated views). Root-cause analysis by the reviewer agent confirmed:
1. `app.blade.php` lacks a pre-bundle anti-FOUC (Flash of Unstyled Content) script in `<head>`, so the document root initially renders without `.dark`.
2. Layouts (`StaffLayout`, `AuthenticatedLayout`, `GuestLayout`) take a one-time snapshot of `document.documentElement.classList.contains('dark')` which evaluates to `false` on initial load and never consult `localStorage` on refresh.
3. `HomeLayout` has a post-mount `$effect` that reads `localStorage`, causing a visible white flash before toggling, and ignores OS system preferences (`prefers-color-scheme: dark`) when unset.
4. There is no centralized, reactive theme state service or multi-tab (`storage` event) and OS media-query change synchronization.

## What Changes

1. **Centralized Browser Theme Service (`system/resources/js/lib/theme.svelte.ts`):**
   - Single Svelte 5 reactive service owning theme preference (`'light' | 'dark' | 'system'`) and resolved appearance (`'light' | 'dark'`).
   - Normalizes missing, empty, or invalid storage values safely to `'system'`.
   - Synchronously reconciles `.dark` class on `document.documentElement`.
   - Listens for cross-tab `storage` events and OS `prefers-color-scheme` media-query changes without echoing loops.
   - Fully guarded against storage exceptions (e.g. private browsing, security blocks).

2. **Pre-Bundle Anti-FOUC Bootstrap Script (`system/resources/views/app.blade.php`):**
   - Synchronous, zero-dependency inline script in `<head>` before stylesheets and Vite scripts.
   - Evaluates `localStorage.getItem('theme')` and `window.matchMedia('(prefers-color-scheme: dark)')` to immediately apply `dark` class to `document.documentElement` before first paint.

3. **Application Bootstrap Integration (`system/resources/js/app.ts`):**
   - Synchronously initializes the theme service before Inertia mounts.
   - Hooks into Vite HMR disposal to clean up listeners during development.

4. **Layout Harmonization:**
   - `StaffLayout.svelte`, `AuthenticatedLayout.svelte`, `GuestLayout.svelte`, and `HomeLayout.svelte` consume the shared theme service.
   - Removes scattered local state, direct class mutations, and delayed `$effect` restorations.
   - Preserves existing button placements, icons, and accessible labels.

5. **CSS Root Palette and Native Control Support (`system/resources/css/app.css`):**
   - Explicit `color-scheme: light` on `:root` and `color-scheme: dark` on `.dark`.
   - Explicit root background color to avoid white flashes on overscroll or empty canvas.

## Capabilities

### Modified Capabilities
- `ui-theme-persistence`: Client-side theme preference persistence across reloads, navigation, multi-tab sync, and system preference changes.

## Non-Goals
- Server-side theme storage (no database migrations, session attributes, or cookies required; client/browser preference per GF-22 §12).
- Layout redesigns (existing desktop/mobile placement and button styling preserved).
