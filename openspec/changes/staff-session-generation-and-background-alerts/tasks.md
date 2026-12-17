## 1. Authentication generation

- [x] 1.1 Add one staff-session establishment action that rotates session-only inactivity generation after Laravel session regeneration; keep it distinct from `auth.session_version`.
- [x] 1.2 Route `CompleteStaffAuthentication` and both successful `AccountSetupController::complete()` branches through the shared finalizer while preserving their existing audit events, redirects, and remember behavior.
- [x] 1.3 Initialize a missing generation once for existing active staff sessions and share nullable `auth.staff_inactivity_generation` only for staff sessions; add feature coverage for direct login, MFA/provider completion, both setup completions, failed/pending paths, legacy sessions, and guest/applicant props.

## 2. Client idle marker lifecycle

- [x] 2.1 Add a focused client helper for safe read/write/clear of `{ generation, lastActivityAt }`; reject legacy, malformed, future, or mismatched values and tolerate blocked session storage.
- [x] 2.2 Update `IdleTimeoutGuard.svelte` to use the current Inertia generation, preserve time only within that generation, reset on a new generation, and reconcile absolute deadlines on visibility, `pageshow`, and resume.
- [x] 2.3 Clear the browser marker before normal staff sign-out; preserve same-generation reload behavior and ensure focus/visibility changes alone do not extend the deadline.

## 3. Background warning channels

- [x] 3.1 Harden warning audio delivery for asynchronously resumed/interrupted contexts; fence deferred cues to the still-current warning generation and skip stale/missed countdown pulses.
- [x] 3.2 Add a default-off local browser-notification preference/service; request permission only from an explicit user action and emit generic warnings only while the page is hidden and permission is granted.
- [x] 3.3 Add the separate browser-alert control/status to `PreferencesMenu.svelte`; close notifications on visible return, successful keepalive, generation change, sign-out, or expiry. Deduplicate per warning episode, including same-generation reloads; notification clicks may request focus but never renew the session.

## 4. Regression coverage

- [x] 4.1 Add Pest regressions for generation rotation after successful login, no generation for failed/pending/link-only paths, both setup branches, and preservation of durable session-version behavior.
- [x] 4.2 Add Vitest coverage for same-generation reload preservation, stale-generation reset, malformed/blocked storage, and normal logout cleanup.
- [x] 4.3 Add Vitest coverage for delayed/suspended audio resume, stale cue cancellation, hidden/visible notification delivery, permission denial/unsupported behavior, deduplication, and lifecycle dismissal.
- [x] 4.4 Run authenticated browser smoke for same-tab sign-out/re-login countdown reset, hidden-tab warning/permission behavior, and resume after the 15-minute deadline. Actual Compose surface exercised with controlled clock/visibility; physical sound, native throttling, and OS presentation are not certified. See `HANDOFF.md`.

## 5. Delivery evidence

- [x] 5.1 Run focused feature/frontend tests, PHP style formatting, Svelte diagnostics, and production build; record only observed outcomes. Frontend 33 passed; generation 14/168; related setup/epoch 8 passed; Pint/build passed. Recovered prior Svelte diagnostics remain failing; no clean repository type-check claim.
- [x] 5.2 Update this task list and `HANDOFF.md` with verified paths, exact commands, limitations, and browser/permission behavior; update the master checkpoint after acceptance.
