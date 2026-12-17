# Change: Staff Session Generation and Background Alerts

## Why

The staff idle guard stores its last-activity timestamp in tab-scoped `sessionStorage`, while normal logout invalidates only the server session and successful authentication does not establish a new client-timer boundary. In the same tab, a later login can therefore inherit the prior login's countdown. Hidden-tab warnings are also best-effort: timer callbacks can be delayed and a suspended Web Audio context causes one-shot cues to be dropped.

## What Changes

- Establish a fresh, non-secret staff authentication generation only after successful authentication, covering direct password completion, MFA completion, bound Google completion, and both account-setup completion paths. Share that generation with authenticated staff Inertia pages; keep it distinct from `auth.session_version`, which remains the security-revocation epoch.
- Bind the client idle timestamp to that generation. Preserve remaining time across reload/navigation within one authentication, but start a fresh 15-minute interval when the generation changes or stored data is invalid. Clear the marker on normal staff sign-out.
- Reconcile the absolute idle deadline on page visibility/resume transitions. Resume an already-authorized audio context safely, do not lose a still-current warning merely because resume resolves asynchronously, and never replay stale countdown beeps after a delayed callback.
- Add a separate, default-off browser-notification preference for generic session warnings while the staff page is hidden. Request permission only from an explicit user action; never request it at timeout. Emit at most one notice per inactivity-warning episode; if unavailable or denied, keep the in-page warning and best-effort sound. Notification click may request that the browser focus the tab but never extends the session.
- Keep notifications generic and free of applicant, exam, or staff account details. Treat browser/OS muting, interruption, timer suspension, and notification suppression as external limitations, not successful delivery.

## Capabilities

### New Capabilities
- `staff-inactivity-alerts`: Authentication-generation-scoped idle timing, normal logout cleanup, and accessible best-effort warning behavior while a staff page is hidden.

### Modified Capabilities
None.

## Non-Goals

- Changing the existing 13-minute warning / 15-minute idle deadline or introducing server-side staff-idle enforcement.
- Repurposing `auth.session_version`, exposing Laravel session IDs, or treating the browser generation as an authorization credential.
- Forcing browser/tab focus, bypassing autoplay or background throttling, keeping a page alive with silent audio/wake locks, or guaranteeing sound/notification display.
- Service-worker push, server-scheduled alarms, durable institutional notifications, or notification history.
- Changing applicant logout behavior, reminder/notification delivery policy, or other domain workflows.

## Constrained Product Assumption

The browser notification is a personal, client-local alert for the signed-in staff member, not an institutional/provider message. It is off by default, uses generic copy, and is activated only after an explicit in-app user action and browser permission grant. The OS/browser retains authority over sound, presentation, and suppression.
