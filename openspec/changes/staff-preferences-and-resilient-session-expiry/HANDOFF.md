# Handoff: Staff Preferences & Resilient Session Expiry

## Shipped Capabilities

1. **Top-Right Accessibility & Preferences Hub (`PreferencesMenu.svelte`):**
   - Replaced loose top-right icon buttons in `StaffLayout.svelte` and `AuthenticatedLayout.svelte` with a consolidated Bits-UI Popover triggered by `SlidersHorizontal` (`aria-label="Accessibility and display preferences"`, `aria-haspopup="dialog"`).
   - Keeps `NotificationBell` (live count badges) and mobile avatar link outside the popover.
   - Hosts 3-way theme selection (`Light`, `Dark`, `Auto` / `System`) using `theme.svelte.ts`.
   - Hosts tactile sounds switch with immediate auditory feedback (`sound.toggle()`, `sound.press()`).
   - Hosts interface scaling controls with discrete rem density steps (`100% [14px]`, `115% [16.1px]`, `125% [17.5px]`), stepper buttons (`-` and `+`), and dynamic reset button (`RotateCcw`).

2. **Web Audio Pure Mathematical Sine Synthesis (`sound.js`):**
   - Added Tier 7 Inactivity Warning Chime (`warning()`): 2-tone gentle chime at 523.25 Hz -> 659.25 Hz with linear attack and smooth release.
   - Added Tier 8 Urgent Countdown Pulse (`countdownUrgent(remainingSec)`): 660 Hz pulse emitted on integer second boundaries (10 down to 1).
   - Added Tier 9 Session Expired Cadence (`expired()`): 2-tone downward cadence at 392.00 Hz -> 261.63 Hz signifying session lock.
   - Guaranteed non-throwing, safe degradation when AudioContext is suspended, closed, or audio is muted.

3. **Resilient 4-State Inactivity Guard (`IdleTimeoutGuard.svelte`):**
   - Replaced fragile boolean flags with an explicit 4-state machine: `active` -> `warning` -> `expired` -> `logged_out`.
   - Bounded keepalive requests using `AbortController` (8-second timeout). Late responses cannot resurrect an expired session.
   - Zero-freeze guarantee: At $t=0$, synchronously transitions to `'expired'`, terminates countdown intervals, and immediately unmounts the numeric countdown element. The UI can never freeze at `00:00`.
   - Renders `SessionExpiredCard.svelte`: an opaque, full-viewport security backdrop that conceals underlying applicant/exam data with a primary button "Sign in again" (`window.location.replace('/login?expired=1')`).
   - Updated `Auth/Login.svelte` to read `?expired=1` and display an accessible session timeout notice banner (`role="alert"`).

4. **Interface Scale Persistence & Anti-FOUC:**
   - Synchronous pre-paint inline script in `system/resources/views/app.blade.php` reads `localStorage('app_scale')` and sets `document.documentElement.style.fontSize` before first paint.
   - Initialized alongside theme in `system/resources/js/app.ts`.

---

## Verification Evidence

- **Vitest Unit Tests:**
  `npx vitest run tests/frontend/sound-and-scale.test.ts`
  - 12 passed / 12 tests (100% pass rate).
  `npx vitest run tests/frontend/theme.test.ts`
  - 12 passed / 12 tests (no theme regressions).
- **Frontend Production Build:**
  `npm run build`
  - 7,363 modules compiled cleanly in 45s.
  - Assets emitted: `PreferencesMenu-Aj-BA6xc.js`, `StaffLayout-Cg42gynB.js`, `Login-BT_FAP9Y.js`.
- **Pint Code Formatter:**
  `docker compose exec app vendor/bin/pint --dirty --format agent`
  - Passed cleanly.

---

## Demo & Verification Steps

1. **Staff Portal URL:**
   - `http://localhost:8000/staff` (or `http://127.0.0.1:8000/staff`)
   - Credentials: standard staff seed account (`admin@ispsc.edu.ph` / `password`).
2. **Preferences Hub:**
   - Click the sliders icon button in the top right.
   - Verify theme switches between Light, Dark, and Auto.
   - Toggle "Interface Sounds" on/off; notice click feedback.
   - Click `+` to scale interface to 115% and 125%; observe clean reflow. Click reset button to return to 100%.
   - Refresh the browser; observe no layout shift (anti-FOUC).
3. **Inactivity Guard & Expiration:**
   - Inspect `IdleTimeoutGuard`: warning dialog triggers with countdown.
   - At expiration, observe immediate transition to the opaque "Session expired" card (no `00:00` freeze).
   - Click "Sign in again"; observe navigation to `/login?expired=1` showing the session expiration notice banner.
