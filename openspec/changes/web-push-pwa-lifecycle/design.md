# Design: Web Push Notification Channel, PWA Integration, and Post-Admission Offboarding

## Architecture Overview

```text
Domain Action (e.g. PublishExamSession)
      │
      ▼
NotificationIntentDispatcher
      │
      ├──────────────────────────────┬──────────────────────────────┐
      ▼                              ▼                              ▼
Outbox: `in_app`               Outbox: `mail`                Outbox: `push`
(Navbar Bell)                  (SMTP / Mailpit)              (PushDeliveryChannel)
      │                              │                              │
      │                              │                    Load active subscriptions
      │                              │                    from `push_subscriptions`
      │                              │                              │
      │                              │                    Encrypt payload (RFC 8291)
      │                              │                    Sign VAPID JWT (RFC 8292)
      │                              │                              │
      │                              │                    POST to Push Gateway
      │                              │                    (APNs / FCM / Autopush)
      │                              │                              │
      │                              │                    Wake Mobile OS Service Worker
      │                              │                    Show Lock-screen Alert
```

## Decisions

### 1. Delivery Channel Separation
- `NotificationDelivery::CHANNEL_PUSH = 'push'` is a distinct delivery row in `notification_deliveries`.
- In-app projection (`NotificationProjection`) queries only `channel = 'in_app'`.
- Push delivery failure (or missing device subscriptions) does not block or invalidate in-app delivery.
- Operational status: `accepted_push` on success; `failed_terminal` on permanent rejection; dead endpoints (HTTP 404/410) deactivate the subscription row in `push_subscriptions`.

### 2. Recipient Polymorphism and Authentication Scope
- Table `push_subscriptions`:
  - `id`: UUID primary key.
  - `recipient_type`: `App\Models\User` or `App\Models\Admission\ApplicantIdentity`.
  - `recipient_id`: Target entity ID.
  - `institution_id`: Scoped institution.
  - `endpoint`: Public push service URL.
  - `endpoint_hash`: SHA-256 of endpoint for fast lookup and uniqueness.
  - `p256dh`: Client's public key (base64url).
  - `auth_token`: Client's authentication secret (base64url).
  - `vapid_key_id`: Identifier of the server VAPID key used.
  - `device_label`: Optional client-provided device label (e.g. "iPhone 15", "Chrome on macOS").
  - `revoked_at`: Timestamp if deactivated/unsubscribed.
- Authorization: Registration endpoints derive identity strictly from the authenticated session. Never accept an arbitrary applicant or user ID from request inputs.

### 3. Native PHP VAPID & Payload Encryption (RFC 8291 / RFC 8292)
- Zero external package dependencies.
- Use PHP 8.4 `OpenSSL` extension:
  - ECDSA P-256 curve (`prime256v1`) for VAPID signing.
  - ECDH key derivation for shared secret.
  - HKDF (RFC 5869) for salt and PRK derivation.
  - `openssl_encrypt($payload, 'aes-128-gcm', ...)` for message encryption.
- Keys configured via `.env`:
  - `VAPID_PUBLIC_KEY`
  - `VAPID_PRIVATE_KEY`
  - `VAPID_SUBJECT` (mailto or HTTPS contact URL)

### 4. Payload Content and Privacy Contract
- Payloads are JSON:
  ```json
  {
    "title": "NEXIAM — Central State University",
    "body": "Your examination schedule is available.",
    "url": "/applicant/schedule",
    "tag": "exam-session-published"
  }
  ```
- No raw test scores, percentile ranks, rejection reasons, or evaluator notes are transmitted over push.

### 5. Service Worker (`public/sw.js`)
- Listens to `self.addEventListener('push')`:
  - Parses encrypted JSON payload.
  - Calls `self.registration.showNotification(title, options)`.
- Listens to `self.addEventListener('notificationclick')`:
  - Focuses existing open window if on the same origin, or calls `clients.openWindow(url)`.

### 6. Offboarding & Revocation Flow
- `DELETE /notifications/push-subscriptions/{id}`:
  - Validates ownership against the authenticated actor.
  - Updates `revoked_at = now()`.
- Client calls `subscription.unsubscribe()`.
- Admission Clearance Completion Screen (`AdmissionClearance.svelte`):
  - Surfaces clean, minimal `[Turn off alerts on this device]` button when clearance is confirmed.
