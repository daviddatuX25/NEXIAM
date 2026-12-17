# Design: Staff Preferences & Resilient Session Expiry

## Architectural Decisions

### 1. Inactivity Lifecycle State Machine

The inactivity guard operates strictly on four mutual states:

```
[active]
   │  (13 min idle)
   ▼
[warning] ──────── (keepalive success) ────────► [active]
   │
   │  (deadline reached / 15 min idle / keepalive 401)
   ▼
[expired] (synchronous UI lock, timers killed, opaque card shown)
   │
   │  (router.post('/logout') completes OR user clicks "Sign in again")
   ▼
[logged_out] (hard window.location.replace('/login?expired=1'))
```

#### Invariants:
1. `remainingSeconds` is rendered **only** when `state === 'warning'` and `remainingSeconds > 0`.
2. When the deadline expires, `state` transitions to `'expired'` **before** any network request begins. The countdown element is destroyed; the UI can never display `00:00`.
3. In `state === 'expired'`, an opaque backdrop conceals all underlying student, applicant, or examination data on the screen to satisfy campus security and data privacy mandates.
4. Keepalive requests use an `AbortController` with an 8-second timeout. Any keepalive response that arrives after transition to `expired` is discarded and cannot resurrect the session.
5. "Sign in again" executes `window.location.replace('/login?expired=1')` to bypass any broken Inertia state or stale CSRF tokens.

### 2. Audio Synthesis Architecture (`sound.js`)

Pure sine wave synthesis via Web Audio API. Zero external audio files:

- `warning()`:
  - Tone 1: 523.25 Hz (C5), duration 150 ms, gain 0.035, attack 8 ms, release 142 ms.
  - Tone 2: 659.25 Hz (E5), duration 150 ms, starts at +180 ms, gain 0.035, attack 8 ms, release 142 ms.
  - Total duration ~330 ms. Played once upon entering `warning` state.
- `countdownUrgent(secondsRemaining)`:
  - Tone: 660 Hz (E5/high blip), duration 80 ms, gain 0.035, attack 5 ms, release 75 ms.
  - Triggered strictly once when integer seconds crosses 10, 9, ..., 1. Deduplicated by tracking `lastAnnouncedSecond`.
- `expired()`:
  - Tone 1: 392.00 Hz (G4), duration 180 ms, gain 0.040, attack 10 ms, release 170 ms.
  - Tone 2: 261.63 Hz (C4), duration 220 ms, starts at +200 ms, gain 0.040, attack 10 ms, release 210 ms.
  - Descending resolution signifying session lock.
- Context Safety Guard:
  - Every audio method verifies `this.enabled && this.ctx && this.ctx.state === 'running'`.
  - If suspended or muted, method returns gracefully without throwing or blocking UI state.

### 3. Interface Scaling Baseline (`app-scale.svelte.ts`)

NEXIAM sets `html { font-size: 14px; }` in `app.css`.
To maintain proportional typography and avoid breaking layout arithmetic:
- **Baseline (100%):** `14px` (`87.5%` of default 16px browser base).
- **Step 1 (115%):** `16.1px` (`100.625%`).
- **Step 2 (125%):** `17.5px` (`109.375%`).

Implementation applies `document.documentElement.style.fontSize = '${sizePx}px'` and stores `'100' | '115' | '125'` in `localStorage.getItem('app_scale')`.
Pre-paint inline script in `app.blade.php` reads `localStorage.getItem('app_scale')` synchronously before CSS/Vite loads to prevent layout shifts.

### 4. Preferences Menu UI Contract (`PreferencesMenu.svelte`)

- Trigger: `<Button variant="ghost" size="icon" class="rounded-full min-h-[44px] min-w-[44px]" aria-label="Accessibility and display preferences" aria-haspopup="dialog">` with `<SlidersHorizontal class="h-5 w-5" />`.
- Content:
  - Section 1: Appearance & Theme
    - 3-button segmented radio: Light (`Sun`), Dark (`Moon`), System (`Laptop`).
  - Section 2: Interface Sounds
    - Switch toggle with tactile preview sound on click.
    - Description: "Subtle audio feedback for button presses, commits, and inactivity warnings."
  - Section 3: Interface Scaling
    - Stepper with `-` and `+` buttons and current percentage label (`100%`, `115%`, `125%`).
    - Reset to Default button when scaled.
- Placement: Mounted in `StaffLayout.svelte` and `AuthenticatedLayout.svelte` between `NotificationBell` and profile avatar.
