# Tasks: Theme State Persistence and Anti-FOUC Synchronization

## 1. Automated Verification Suite (Test-First)
- [x] 1.1 Create `system/tests/frontend/theme.test.ts` verifying theme service preference normalization, resolved state, toggle behavior, storage sync, and OS changes.
- [x] 1.2 Create `system/tests/frontend/theme-bootstrap.test.ts` verifying the anti-FOUC head script against light, dark, system, and edge-case inputs.
- [x] 1.3 Create `system/tests/frontend/theme-server.test.ts` verifying safe import and invocation in environments without DOM globals.

## 2. Core Theme Service & Bootstrap
- [x] 2.1 Implement `system/resources/js/lib/theme.svelte.ts` with Svelte 5 runes, reactive accessors, multi-tab sync, media-query listeners, and storage error guards.
- [x] 2.2 Add synchronous anti-FOUC script to `system/resources/views/app.blade.php`.
- [x] 2.3 Add `color-scheme` declarations to `:root` and `.dark` in `system/resources/css/app.css`.
- [x] 2.4 Initialize theme service and register HMR disposal in `system/resources/js/app.ts`.

## 3. Layout Harmonization
- [x] 3.1 Refactor `system/resources/js/Pages/Staff/StaffLayout.svelte` to consume shared theme service.
- [x] 3.2 Refactor `system/resources/js/Layouts/AuthenticatedLayout.svelte` to consume shared theme service.
- [x] 3.3 Refactor `system/resources/js/Layouts/GuestLayout.svelte` to consume shared theme service.
- [x] 3.4 Refactor `system/resources/js/Layouts/HomeLayout.svelte` to consume shared theme service.

## 4. Verification and Handoff
- [x] 4.1 Run targeted vitest suite and ensure 100% pass rate.
- [x] 4.2 Run `npm run build` to confirm production asset compilation.
- [x] 4.3 Update tasks and record complete handoff in `HANDOFF.md`.
