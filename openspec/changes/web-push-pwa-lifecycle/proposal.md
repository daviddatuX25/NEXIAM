# Proposal: Web Push Notification Channel, PWA Integration, and Post-Admission Offboarding

## Why

NEXIAM currently delivers notifications via `in_app` (portal bell) and `mail` (SMTP/Mailpit). While `in_app` polling updates active tabs every 8 seconds, mobile examinees and staff receive no alerts once their phone screen is locked or browser is closed. Email provides a durable receipt, but lacks the immediacy needed for exam venue updates, same-day schedule announcements, and admission clearance milestones.

Web Push (W3C Push API, RFC 8291 payload encryption, RFC 8292 VAPID) enables background operating system alerts on iOS (Home Screen PWA) and Android/Desktop without keeping active browser connections open. Furthermore, applicants whose admission is finalized must have explicit, respectful offboarding controls ("Turn off notifications on this device") so their devices are not spammed post-admission.

## What Changes

1. **New Outbox Delivery Channel**: Add `NotificationDelivery::CHANNEL_PUSH = 'push'` alongside `in_app` and `mail`.
2. **Push Subscriptions Schema**: Create a dedicated `push_subscriptions` table polymorphic over `User` (staff) and `ApplicantIdentity` (applicant), storing standard W3C endpoints, `p256dh` public keys, and auth secrets.
3. **Native VAPID & RFC 8291 Engine**: Use PHP 8.4 OpenSSL primitives (ECDSA P-256 with SHA-256 for VAPID JWT, ECDH + AES-128-GCM for payload encryption) without adding external Composer dependencies.
4. **Outbox Worker Integration**: Add `PushDeliveryChannel` to `ProcessNotificationDelivery`. Multi-device fan-out per recipient with dead-endpoint deactivation (HTTP 404/410 from APNs/FCM).
5. **PWA & Service Worker**: Provide `public/sw.js` (push/click event listener) and `manifest.webmanifest`.
6. **Contextual Onboarding & Offboarding**:
   - iOS: Educational Home Screen instructions (Share -> Add to Home Screen).
   - Android/Desktop: One-click "Turn on device alerts" opener button.
   - Post-Clearance: "Turn off notifications on this device" offboarding button on the Admission Clearance confirmation screen (`AdmissionClearance.svelte`) and Profile view.

## Scope Boundaries

- Web Push is strictly an **external delivery channel**. It does not create additional bell items, does not replace the database `in_app` bell inbox, and does not replace critical email receipts (such as access key recovery or admission acceptance).
- In-app foreground polling (`usePoll`) remains active while the tab is focused and is not removed.
- Privacy boundary: Push payloads contain generic titles and URLs only. Raw scores, subtest ratings, evaluator notes, and sensitive applicant credentials are strictly excluded.
