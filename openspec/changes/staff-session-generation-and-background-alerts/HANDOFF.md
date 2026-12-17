# Staff session generation and background alerts handoff

## Status — 2026-10-05

Resumed the interrupted 2026-10-04 session `01a10594-6291-7553-8a48-940bd386ea2f`. Its implementation existed, but verification and task recording were unfinished. This change owns stale countdown after re-login, absolute-deadline reconciliation, best-effort audio, and opt-in local browser alerts. It does not change the 13-minute warning / 15-minute expiry policy or make browser timers an authorization authority.

## Implemented behavior

- `EstablishStaffSession` establishes the staff session and rotates a session-only `auth.staff_inactivity_generation`. Password, MFA/recovery, bound-provider login, and both setup-completion branches converge on this boundary. The durable `auth.session_version` remains separate.
- `HandleInertiaRequests` shares the generation only with staff sessions and initializes it once for existing staff sessions.
- `staff-idle-marker.ts` stores `{ generation, lastActivityAt }` in tab-local session storage. Same-login reloads preserve the interval; new-login, malformed, legacy, future, or mismatched values start fresh. Ordinary staff shell sign-out clears the marker and closes alerts before posting logout.
- `IdleTimeoutGuard.svelte` reconciles absolute deadlines on visibility, focus, and pageshow. Focus alone never renews the interval. Expiry does not wait for audio or notification delivery.
- `sound.js` awaits asynchronous AudioContext resume and rechecks currentness before scheduling inactivity cues. The guard checks wall-clock deadline/current second inside deferred cue predicates, rather than trusting a countdown value whose timer may have been suspended.
- `PreferencesMenu.svelte` has separate Interface Sounds and Browser alert when tab is hidden controls. Browser alerts default off; permission is requested only from an explicit enable action. Denied/unavailable states remain visible.
- `staff-idle-alerts.svelte.ts` sends generic hidden-page notifications, never private record details. Click requests focus without keepalive. Lifecycle transitions close notices. The last notified episode is persisted in session storage to avoid duplicate notices on same-generation reload; blocked storage falls back to in-memory deduplication.
- Restored the missing `OmrQrCodeRenderer` import in the touched `AccountSetupController`: real MFA enrollment returned 500 without it. Its provenance within the pre-existing aggregate working-tree edits is unknown; no unrelated policy changes were reverted.

## Observed verification

Commands run from `system/` unless noted:

```sh
npx vitest run tests/frontend/staff-idle-marker.test.ts tests/frontend/staff-idle-alerts.test.ts tests/frontend/staff-idle-guard.test.ts tests/frontend/sound-and-scale.test.ts
```

**4 files / 33 tests passed.** The reload-notification regression failed before the deduplication fix (two notices instead of one), then passed. Guard component regressions exercise deferred warning and urgent-pulse predicates after advancing wall-clock time without executing countdown callbacks.

```sh
docker compose exec -T app php artisan test --compact tests/Feature/Auth/StaffInactivityGenerationTest.php
```

**14 passed / 168 assertions.** Includes successful password, TOTP, recovery, Google and real MFA enrollment/completion; pending/failed/cancelled challenge behavior; explicit provider-link generation preservation; rejected providers; logout/re-login; staff-only sharing; legacy sessions; security-epoch revocation after real login. Enrollment policy is enabled via a test-local policy mock because local/testing environments intentionally bypass required enrollment.

`StaffAccountSetupTest.php` and `StaffSessionEpochTest.php` also passed all **8 tests** during the combined run. The enrollment QR route first failed with `ReflectionException: App\\Http\\Controllers\\Staff\\OmrQrCodeRenderer does not exist`, then passed after restoring the import.

```sh
docker compose exec -T app vendor/bin/pint app/Auth/Actions/EstablishStaffSession.php app/Auth/Actions/CompleteStaffAuthentication.php app/Http/Controllers/Staff/AccountSetupController.php app/Http/Middleware/HandleInertiaRequests.php tests/Feature/Auth/StaffInactivityGenerationTest.php --format agent
npm run build
```

Pint completed; production build passed in approximately 74 seconds with existing Svelte/accessibility/reactive-state and chunk-size warnings. Build output temporarily removes the manifest during compilation; browser verification continued after the new manifest was emitted.

From repository root: `openspec validate staff-session-generation-and-background-alerts --strict` passed.

The recovered prior session ran `LARAVEL_BYPASS_ENV_CHECK=1 npm run check`: **168 errors / 545 warnings / 129 affected files**. This is a historical failing repository-wide diagnostic, not a current clean type-check claim. It was not rerun merely to confirm a known failure.

### Authenticated Chromium surface smoke

Against the actual Compose app and production assets:

1. Opened staff Preferences and visually verified separate sounds and browser-alert controls; native permission grant plus the explicit enable button updated the status.
2. Exercised the actual warning guard with a controlled wall-clock offset and hidden-document state. Observed the countdown modal, two oscillator starts on a running native AudioContext, and one generic native Notification construction.
3. Repeated hidden events produced no duplicate; visible return closed the notification and did not alter the activity marker. Stay Logged In returned HTTP 200 and renewed the interval.
4. Ordinary shell Sign out reached login and removed the activity marker. Logging in as `program.head.bsn@nexiam.test` rotated the generation and showed no inherited warning. Reload preserved the exact new-generation activity marker.
5. On the rebuilt bundle, a same-generation hidden-warning reload produced zero additional Notification constructions while retaining the warning.
6. Advancing beyond the absolute deadline and dispatching pageshow immediately removed the countdown, cleared the marker, and showed Session expired. Visual screenshot confirmed no stuck 00:00 warning.

Browser clock/visibility overrides existed only in the managed smoke tab. The tab was closed, test opt-ins removed, and notification permission restored to prompt.

## Browser/platform limits

- Native background timer throttling, actual OS notification presentation, physical speaker output, muted tabs, and Do Not Disturb were **not** certified. Headless Chromium kept both actual tabs visible; hidden-state scenarios therefore used an explicit document-visibility override. Native AudioContext and Notification construction remained real.
- Sound preference is not browser autoplay permission. Notifications require a supported secure context, explicit opt-in, and permission; HTTP localhost is treated as secure by the tested Chromium.
- Frozen, sleeping, closed, or discarded pages cannot guarantee a callback at the warning time. On resume the guard reconciles the deadline instead of extending the session or replaying missed beeps.
- A sessionStorage-denied browser can deduplicate only in memory, not across a full reload.
- Inherited issue outside this change: `SessionExpiredCard.svelte` provides visual concealment but lacks real modal focus containment/inert protected content. Review identified possible keyboard reachability and higher-layer overlays while logout is pending/failed. Do not describe this visual overlay as a proven interaction/security lock; it belongs to `staff-preferences-and-resilient-session-expiry` and requires its own remediation.

## Developer demo and recreation

- Verified login: `http://localhost:18000/login`.
- Verified staff surface: `http://localhost:18000/staff`.
- Actual browser login exercised: `program.head.bsn@nexiam.test` / `password` (synthetic local account).
- Existing Guidance seed: `guidance.counselor@nexiam.test` / `password`; the smoke initially reused its already-authenticated managed session. No new applicant account is needed; applicant behavior is unchanged and staff generation remains null there.
- Expected fresh-login state: active interval; warning at 13 minutes, expiry at 15; sound and browser alerts off unless locally opted in.
- No schema migration or new seed data. On an already initialized synthetic installation, the existing staff credential recreation command is `docker compose exec -T app php artisan db:seed --class=StaffIdentitySeeder --no-interaction`; it requires `SYN-INST-001`, `SYN-CYCLE-2026`, and existing capability/role seeds. Source-inspected, not executed against the shared demo database in this session. It resets synthetic staff identities/passwords; do not use it on institutional data.
- To reset only the client interval, use ordinary Sign out then sign in again. Do not clear the marker on every reload: that would defeat same-login continuity.
- To exercise alerts manually: open top-right sliders, turn on Interface Sounds, then Enable browser alerts and grant permission. Leave the page without activity. Browser/OS sound settings still apply; notification click does not keep the session alive.
