# Tasks: Staff Preferences & Resilient Session Expiry

- [x] 1. Core Services & Audio Synthesis <!-- id: 1-core-services -->
  - [x] 1.1 Add `warning()`, `countdownUrgent(sec)`, and `expired()` synthesized sine routines to `system/resources/js/lib/sound.js` <!-- id: 1.1-sound-routines -->
  - [x] 1.2 Implement `system/resources/js/lib/app-scale.svelte.ts` reactive Svelte 5 store for interface scaling <!-- id: 1.2-app-scale-store -->
  - [x] 1.3 Add anti-FOUC scale initialization script to `system/resources/views/app.blade.php` <!-- id: 1.3-anti-fouc-scale -->

- [x] 2. Resilient Inactivity Guard & Expiry UI <!-- id: 2-inactivity-guard -->
  - [x] 2.1 Refactor `system/resources/js/Components/kit/IdleTimeoutGuard.svelte` to 4-state machine (`active`, `warning`, `expired`, `logged_out`) <!-- id: 2.1-state-machine -->
  - [x] 2.2 Implement countdown urgent sound triggers (seconds 10..1) and warning sound in `IdleTimeoutGuard.svelte` <!-- id: 2.2-audio-triggers -->
  - [x] 2.3 Create `system/resources/js/Components/kit/SessionExpiredCard.svelte` opaque security overlay with direct login navigation <!-- id: 2.3-expired-card -->
  - [x] 2.4 Update `system/resources/js/Pages/Auth/Login.svelte` to read `?expired=1` and render accessible session timeout notice <!-- id: 2.4-login-expired-notice -->

- [x] 3. Preferences Hub & Layout Integration <!-- id: 3-preferences-hub -->
  - [x] 3.1 Build `system/resources/js/Components/kit/PreferencesMenu.svelte` using Bits-UI Popover, theme 3-way toggle, sound toggle, and scale stepper <!-- id: 3.1-preferences-menu -->
  - [x] 3.2 Integrate `PreferencesMenu.svelte` into `system/resources/js/Pages/Staff/StaffLayout.svelte` replacing individual sound and theme buttons <!-- id: 3.2-staff-layout -->
  - [x] 3.3 Integrate `PreferencesMenu.svelte` into `system/resources/js/Layouts/AuthenticatedLayout.svelte` <!-- id: 3.3-auth-layout -->

- [x] 4. Verification & Testing <!-- id: 4-verification -->
  - [x] 4.1 Create Vitest test `tests/Unit/sound-and-scale.test.ts` covering audio routines and scale calculations <!-- id: 4.1-vitest -->
  - [x] 4.2 Run frontend production build `npm run build` and verify clean module compilation <!-- id: 4.2-build -->
  - [x] 4.3 Run Pint code formatter and compile verification evidence into `HANDOFF.md` <!-- id: 4.3-pint-handoff -->
