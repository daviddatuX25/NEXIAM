# Tasks: Web Push Notification Channel, PWA Integration, and Post-Admission Offboarding

- [ ] 1. Schema & Models
  - [ ] 1.1 Create `create_push_subscriptions_table` migration.
  - [ ] 1.2 Create `PushSubscription` Eloquent model with scope methods (`active`, `forRecipient`).
- [ ] 2. Web Push Crypto & Channel Adapter
  - [ ] 2.1 Implement `WebPushPayloadEncryptor` using native PHP 8.4 OpenSSL (RFC 8291 aes128gcm & RFC 8292 VAPID).
  - [ ] 2.2 Implement `PushDeliveryChannel` implementing `DeliveryChannel`.
  - [ ] 2.3 Wire `CHANNEL_PUSH` into `NotificationDelivery`, `NotificationIntentDispatcher`, and `ProcessNotificationDelivery`.
- [ ] 3. HTTP Endpoints & Controllers
  - [ ] 3.1 Create `PushSubscriptionController` with `PUT /notifications/push-subscriptions` and `DELETE /notifications/push-subscriptions/{id}`.
  - [ ] 3.2 Wire routes in `system/routes/web.php` with CSRF and auth middleware.
- [ ] 4. PWA Assets & Service Worker
  - [ ] 4.1 Create `public/sw.js` with push and notificationclick listeners.
  - [ ] 4.2 Create `public/manifest.webmanifest`.
- [ ] 5. Frontend Integration & Offboarding UI
  - [ ] 5.1 Create `system/resources/js/lib/push-notifications.ts` service helper.
  - [ ] 5.2 Add offboarding card to `AdmissionClearance.svelte` for confirmed clearance.
  - [ ] 5.3 Add contextual device alerts prompt to applicant portal.
- [ ] 6. Verification & Tests
  - [ ] 6.1 Feature test: subscription registration, idempotency, ownership fencing, and revocation.
  - [ ] 6.2 Feature test: push channel outbox delivery, VAPID encryption, and 410 cleanup.
  - [ ] 6.3 Vitest: frontend push notification service and clearance offboarding button.
  - [ ] 6.4 Pint code formatting and live smoke verification.

## Bounded applicant preference correction — 2026-10-23

- [x] Fence the opening subscription lookup against newer Enable/Disable actions and closed/reopened popovers in `PreferencesMenu.svelte`.
- [x] Reproduce success → stale Off in a component regression, then pass the regression and surrounding helper/staff preference suites (9 tests / 3 files).
- [x] Exercise the real component/helper in an isolated Chromium mobile-width surface with controlled browser push APIs: Enable → delayed old lookup → stays Enabled; Disable → Off. No public rollout or physical push delivery claimed. Evidence is recorded in the existing notification handoff's applicant alert correction section.

## Browser-alert toggle audit and correction — 2026-10-24

- [x] Reproduce applicant Disable remaining Enabled after a prior staff opt-in and false Off after failed unsubscribe; preserve the earlier stale-opening-lookup regression.
- [x] Reproduce incorrect applicant User recipient persistence, then resolve `ApplicantAccount::identity` for registration/revocation without bulk rewriting historical rows.
- [x] Add current-endpoint, authenticated-recipient-scoped revocation; retain the explicit-ID API and preserve other recipients/devices and replay timestamps.
- [x] Use shared current-cookie CSRF headers, handle browser/server failures and missing worker registration, and propagate failures through preferences, clearance offboarding and bell enable.
- [x] Run focused frontend/backend checks, scoped Pint and detector; exercise actual compiled applicant/mobile and staff/desktop controls with controlled Push APIs.
- [x] Record evidence, legacy disposition, recreation limits and separately scoped audit findings in the existing [notification handoff](../notification-policy-and-delivery-cohesion/HANDOFF.md#browser-alert-toggle-audit--source-corrected-2026-10-24).
- [x] Founder authorizes granular commits and scoped public frontend publication (2026-10-24).
- [x] Activate the incumbent-preserving alert-only assets and verify public serving; both manifests `090a2cdd254d3fe18fe7066cbc385dc390b21cef93fa51a887fc03a7782a3a4b`, exact candidate and actual public shared-control proof, clean applicant login200/errors`[]`.
- [ ] Authenticated public/physical-device push acceptance remains distinct from controlled browser proof.
- [x] Restore the existing public HTTP2 tunnel after the founder's reset; verify core services healthy and public health/staff login/applicant login200 without restarting old proof environments.
