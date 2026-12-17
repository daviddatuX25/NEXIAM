# Change: Staff Preferences & Resilient Session Expiry

## Why

1. **Header Clutter and Icon Semantics:** In `StaffLayout.svelte` and `AuthenticatedLayout.svelte`, top-right header actions currently stack separate icon buttons for notification bell, tactile sounds toggle, theme toggle, and mobile avatar link. Grouping display and sensory preferences into a dedicated popover streamlines the header. Crucially, a standard hamburger/three-bar icon cannot be used because `StaffLayout` already uses a hamburger (`Menu`) for the mobile navigation drawer. Instead, a dedicated preferences control (`SlidersHorizontal`) with `aria-label="Accessibility and preferences"` and `aria-haspopup="dialog"` is required.
2. **Inactivity Guard Countdown Freeze (`00:00`):** In `IdleTimeoutGuard.svelte`, reaching `remainingSeconds === 0` calls `logOut()`, latches `loggingOut = true`, and issues `router.post('/logout')`. If that request encounters an expired CSRF token (419), backend session termination, or a slow/offline network, there is no error handler or completion recovery. The dialog remains stuck at `00:00` while subsequent user clicks return immediately.
3. **Auditory Inactivity Warnings:** Currently, `sound.js` contains UI feedback sounds (`tick`, `press`, `success`, `error`, `pop`, `slot`), but lacks warning or alarm cues when the workstation is about to lock, during final countdown urgency, or when session expiry concludes.
4. **Interface Scaling Baseline:** Users needing magnified interfaces require accessible text/interface scaling. Using global CSS `zoom` introduces severe coordinate calculation discrepancies with OMR paper coordinate transforms (`StudioCanvas.svelte:1021-1060`). Rem-based root font-size scaling anchored to NEXIAM's 14px design baseline (87.5% browser baseline) provides clean reflow without distorting coordinate-based canvas elements.

## What Changes

1. **Pure Synthesized Web Audio Cues (`system/resources/js/lib/sound.js`):**
   - `warning()`: 2-tone gentle chime (523.25 Hz -> 659.25 Hz, 150 ms each, peak gain 0.035, 8 ms attack) on warning dialog opening.
   - `countdownUrgent()`: 660 Hz pulse (80 ms, peak gain 0.035) emitted strictly once per integer second during the final 10 seconds (10s down to 1s).
   - `expired()`: 2-tone downward cadence (392.00 Hz -> 261.63 Hz, 180 ms each, peak gain 0.040) on session expiration.
   - All sounds enforce `this.enabled && this.ctx?.state === 'running'` and never block or fail the UI if audio is disabled, muted, or suspended.

2. **Interface Scaling Engine (`system/resources/js/lib/app-scale.svelte.ts`):**
   - Svelte 5 reactive service managing discrete interface zoom levels: `100%` (14px baseline), `115%` (16.1px), and `125%` (17.5px).
   - Synchronizes with `document.documentElement.style.fontSize` and persists to `localStorage('app_scale')`.
   - Pre-paint anti-FOUC script in `app.blade.php` to prevent layout jumps on initial load.

3. **Inactivity Guard 4-State Machine (`system/resources/js/Components/kit/IdleTimeoutGuard.svelte`):**
   - Transitions strictly between `active` -> `warning` -> `expired` -> `logged_out`.
   - AbortController with bounded timeouts on keepalive and logout requests.
   - Terminal expiration synchronously unmounts the countdown timer, prevents any `00:00` freeze, and renders an opaque, full-viewport `SessionExpiredCard`.
   - Hard navigation to `/login?expired=1` on "Sign in again".

4. **Session Timeout Notice (`system/resources/js/Pages/Auth/Login.svelte`):**
   - Reads `?expired=1` parameter and displays an accessible session expiration notice.

5. **Preferences & Accessibility Popover (`system/resources/js/Components/kit/PreferencesMenu.svelte`):**
   - Accessible Bits-UI Popover triggered by `SlidersHorizontal` button.
   - Contains: Theme 3-way toggle (Light / Dark / System), Tactile Sounds toggle (with note "Includes inactivity alerts"), and Interface Scale stepper (100% / 115% / 125%).
   - Integrated into `StaffLayout.svelte` and `AuthenticatedLayout.svelte`.
   - Preserves `NotificationBell` and mobile profile links outside the popover.

## Capabilities

### Modified Capabilities
- `staff-inactivity-guard`: Robust 4-state lifecycle, auditory countdown warnings, zero-freeze terminal expiration, and opaque workstation lock screen.
- `staff-interface-preferences`: Consolidated accessibility and display preferences popover with theme selection, tactile sound toggles, and rem-based interface scaling.

## Non-Goals
- Global CSS `zoom` property (rejected due to OMR paper canvas coordinate conflicts).
- Secondary hamburger menu icon (rejected due to navigation drawer collision).
- Server-side database preferences persistence (client-side browser storage per GF-22 §12).
