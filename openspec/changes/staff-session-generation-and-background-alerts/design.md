## Context

The completed `staff-preferences-and-resilient-session-expiry` change introduced a browser-side 13-minute warning / 15-minute timeout. `IdleTimeoutGuard.svelte` stores a raw activity timestamp in per-tab `sessionStorage`; a normal `StaffLayout` sign-out calls `/logout` without clearing it, while the successful staff authentication boundary rotates Laravel's session without identifying a new client idle interval. Fortify's POST `/login` uses the custom pipeline, so `AuthenticatedSessionController::store()` is not the successful-login hook. Password-without-MFA, MFA completion, and bound Google login converge on `CompleteStaffAuthentication`; the two successful account-setup branches currently establish staff sessions directly.

Audio warnings are synthesized by `sound.js`. A cue checks `AudioContext.state` synchronously after an asynchronous `resume()` call; if it is not already `running`, that cue is discarded. Timer callbacks may be delayed in hidden/frozen documents. GF-22 requires sound to remain user-controllable and supplementary, defines client preferences as non-sensitive, and leaves institutional notification channels open. This design adds only a generic, user-opted-in browser notification for the staff member's own local idle warning; it does not add institutional message delivery.

## Goals / Non-Goals

**Goals:**
- Give every successfully completed staff authentication a fresh non-secret generation that is stable for that authenticated session, separate from the durable security `auth.session_version`.
- Scope the browser idle timestamp to that generation; preserve it on reload within the same login and ignore it after a new login.
- Clear the marker on ordinary staff sign-out and make a changed generation visible to an already-mounted guard after Inertia navigation in another tab.
- Reconcile deadlines on visibility/resume events, avoid stale queued beeps, and keep expiration independent of sound/notification availability.
- Offer a separate opt-in browser-notification preference; request permission only after an explicit user action; notify only while the staff page is hidden; use generic copy.

**Non-Goals:**
- Changing the existing 13/15-minute policy or making client timeout a server-side authentication/revocation authority.
- Reusing `auth.session_version`, exposing the Laravel session ID, or persisting applicant/staff-private data in browser storage or notification payloads.
- Forcing browser focus, bypassing autoplay/timer throttling, keeping a page alive, or guaranteeing audible/system notification delivery.
- Server push, service-worker scheduling, durable notifications, or changes to institutional notification delivery.

## Decisions

### 1. One post-authentication session finalizer

Introduce a small `EstablishStaffSession` action that performs the existing successful-session operations: web-guard login, Laravel session regeneration, `auth.surface`, durable `auth.session_version`, pending-attempt cleanup, and a new `auth.staff_inactivity_generation` UUID. Call it from `CompleteStaffAuthentication` and both successful `AccountSetupController::complete()` branches. Keep existing branch-specific audit events and redirects in their current owners. Do not issue a generation during password verification, MFA/provider pending-attempt creation, voucher redemption, explicit account linking, failed/cancelled login, or logout.

The UUID is session-scoped correlation metadata, not a credential, not a user identifier, and not a replacement for `auth.session_version`. A full page reload in the same authenticated session retains it; a new successful login rotates it after Laravel session regeneration.

### 2. Share only the staff generation

`HandleInertiaRequests::share()` adds nullable `auth.staff_inactivity_generation` only when the authenticated principal is on `auth.surface === 'staff'`. For a pre-deployment authenticated staff session lacking this new key, the first valid staff Inertia response creates and stores one UUID exactly once; this compatibility initialization gives that already-authenticated session a fresh client idle interval without changing its security epoch. New successful authentication always replaces it after Laravel session regeneration. The value is not nested in the durable `auth.user` identity projection and is absent for guest/applicant surfaces. Existing `auth.session_version` behavior remains unchanged.

### 3. Store a generation-bound marker per browser tab

Keep the marker in `sessionStorage`, not `localStorage`, because the countdown is tab-local and non-sensitive. Store a validated `{generation, lastActivityAt}` record. On mount, use the prior timestamp only when its generation exactly matches the current staff generation and its timestamp is valid. A missing, legacy numeric, malformed, future-dated, or mismatched record starts a new full interval at the current time. Do not reset on a component remount/reload when the generation is unchanged.

When an Inertia response updates the current guard's generation, cancel the old timers/keepalive, close that generation's notification, and start a fresh interval for the new generation. Normal staff sign-out removes the marker before posting `/logout`; expiry and the guard's explicit Log Out Now path continue clearing it. `onDestroy` alone must not clear it, since that would restart the timer on every page transition.

### 4. Reconcile deadlines, never timer ticks

Retain the absolute `lastActivityAt + logoutAfter` deadline as authority for this client state machine. On `visibilitychange`, `pageshow`, and focus/resume, recompute remaining time from the deadline before accepting activity or rendering protected content. If the deadline passed while the page was throttled/frozen, enter expired immediately; do not grant a new interval or replay skipped countdown pulses. If still in warning, emit only the currently relevant cue/milestone.

The sound API remains opt-in. When a context is suspended/interrupted, attempt resume safely and await readiness without awaiting audio in session transitions. A cue may play only if its warning generation is still current, sound remains enabled, and the context becomes `running`; otherwise drop it. Expiry and auth lock state never depend on sound completion.

### 5. Browser notification is explicit, generic, and best-effort

Add an independent "Browser alert when tab is hidden" setting in the existing Preferences popover. It is off by default. Its explicit enable button requests `Notification` permission from that trusted click only; disabling the app setting stops notifications without attempting to revoke browser-level permission. Store only the non-sensitive local opt-in preference. Unsupported API, insecure-context restriction, default permission, or denied permission must leave the sound and in-page warning usable and must not trigger a prompt at timeout.

When an opted-in, permission-granted warning begins while `document.visibilityState === 'hidden'`, create at most one generic notification per warning episode within the staff authentication generation, with no user, office, applicant, score, or exam details. The warning episode ID is derived from the staff generation and its absolute idle deadline, so successful keepalive can start a distinct later warning without replaying the old one. Use a stable tag for replacement/deduplication. Close it on return to visible page, successful keepalive/new generation, normal logout, or expiry. Notification click closes it and calls `window.focus()` as a request only; it must not send keepalive, clear the countdown, or change auth state. OS/browser presentation and sound remain outside application guarantees.

## Risks / Trade-offs

- [A branch misses the generation finalizer] → Cover password, MFA/recovery, provider, and both account-setup completion paths with focused auth tests; pending/rejected paths must remain unauthenticated and must not issue one.
- [Generation is mistaken for the durable auth epoch] → Name it distinctly, keep `auth.session_version` unchanged, share only the opaque non-secret value, and test that security-epoch enforcement still behaves identically.
- [A hidden/frozen page cannot run its timeout callback] → Reconcile on resume and document that browser-local alerts cannot be guaranteed while frozen/closed; do not substitute fake success or background keepalive.
- [Audio resumes after its warning has become stale] → Fence deferred audio by authentication/warning generation and remaining deadline; cancel on keepalive/logout/expiry.
- [Permission denial or OS suppression prevents a browser alert] → Default off, request only on explicit preference action, provide truthful visible status, and preserve the existing in-page/sound fallback.
- [Notification exposes sensitive data] → Fixed generic title/body, no applicant/record identifiers, no route parameters, no personalized details.

## Migration Plan

No database migration. Older raw timestamp values in `sessionStorage` are treated as legacy and replaced with the current timestamp on the first guard mount after deployment. Existing theme, scale, and sound preferences are untouched. Existing server `auth.session_version` values and sessions are not migrated; successful staff authentication writes a fresh session-only inactivity generation. Rollback removes the generation read/write and browser alert preference without changing durable account/session data; stale client markers are ignored by the current numeric-marker behavior after rollback.

## Open Questions

None. Browser notifications are a user-opted-in local fallback only; no institutional or server-push channel is authorized by this change.
