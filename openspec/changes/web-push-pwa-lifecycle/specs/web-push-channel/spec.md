# Spec: Web Push Channel, Subscription Management, and Offboarding

## 1. Outbox Delivery Specification

### Requirements
- `NotificationDelivery::CHANNEL_PUSH` MUST be recognized by `NotificationIntentDispatcher` and `ProcessNotificationDelivery`.
- When an intent includes `CHANNEL_PUSH`, the worker MUST resolve active, non-revoked subscriptions for the recipient.
- If no active subscriptions exist for the recipient, the push delivery attempt MUST be marked `delivered` with provider outcome `no_subscriptions`.
- For each active subscription, the worker MUST encrypt the notification payload and issue an authenticated HTTP request to the subscription endpoint with a valid VAPID JWT.
- If the endpoint returns HTTP 404 or HTTP 410, the subscription MUST be marked `revoked_at = now()` with revocation reason `endpoint_unregistered`.

## 2. Push Subscription API Specification

### Endpoints

#### `PUT /notifications/push-subscriptions`
- **Authentication**: Required (`web` guard).
- **Request Body**:
  - `endpoint`: string, required, valid URL starting with `https://`.
  - `p256dh`: string, required, base64url encoded 65-byte uncompressed P-256 public key.
  - `auth`: string, required, base64url encoded 16-byte authentication secret.
  - `device_label`: string, optional, max 100 characters.
- **Behavior**:
  - Idempotently creates or updates the subscription for the authenticated principal (`User` for staff, `ApplicantIdentity` for applicant).
  - Clears `revoked_at` if previously revoked.
- **Response**: HTTP 200 with subscription ID.

#### `DELETE /notifications/push-subscriptions/{id}`
- **Authentication**: Required (`web` guard).
- **Behavior**:
  - Verifies ownership (belongs to authenticated principal).
  - Sets `revoked_at = now()`.
- **Response**: HTTP 200 `{"status": "revoked"}`.

#### `DELETE /notifications/push-subscriptions`
- **Authentication**: Required (`web` guard), with `notify.read.own` and normal CSRF protection.
- **Request Body**: `endpoint`, required HTTPS URL of the current browser subscription; no recipient ID is accepted.
- **Behavior**: Resolve the authenticated recipient exactly as registration does, hash the endpoint, and revoke only that recipient's active matching row. Another recipient sharing the endpoint and the current recipient's other devices remain unchanged.
- **Response**: HTTP 200 `{"status": "revoked"}` for an owned match, an already-revoked match, or no owned match; repeat revocation preserves the original timestamp.
- Browser callers without a retained subscription ID use this route before local unsubscribe. If neither a local subscription nor an explicit ID exists, no server row can be selected; do not invent one.

### Device preference state and recovery
- Applicant status MUST NOT inherit the origin-local staff inactivity-alert opt-in. Only staff surfaces may combine that opt-in with device subscription state; staff-only inactivity alerts MUST NOT claim that background device subscriptions are active.
- Enable MUST report success only after server registration succeeds. Send the latest same-origin CSRF cookie using the shared CSRF-header convention, not a stale Inertia document token.
- Disable MUST check server revocation and the browser unsubscribe result. Failed revocation or failed unsubscribe MUST surface an error, not a success message or a false Off state.
- A missing service-worker registration MUST NOT cause Disable to wait indefinitely on `serviceWorker.ready`.
- Refresh browser permission when the preference surface opens and after a permission-changing action. Keep the existing generation/disposal fence against stale opening lookups.
- Subscription existence describes browser opt-in, not provider delivery health; no physical-delivery guarantee follows from Enabled.

#### Scenario: applicant previously used a staff browser
- Given staff inactivity alerts were enabled in the same browser, when an applicant disables their current device subscription successfully, then applicant status becomes Off and the staff preference is not modified.

#### Scenario: failed device revocation
- Given a subscribed applicant or staff browser, when server revocation or browser unsubscribe fails, then the control retains its enabled state and reports failure without claiming success.

#### Scenario: applicant recipient binding
- Given an authenticated user linked to an applicant account, when registering or revoking a subscription, then the recipient is the account's `identity` relationship, not the login User; staff remain User recipients.


## 3. Post-Admission Offboarding Specification

### Requirements
- On `AdmissionClearance.svelte`, when `clearance.status === 'confirmed'`, the offboarding card MUST be displayed.
- Clicking "Turn off alerts on this device" MUST revoke the current recipient's endpoint through `DELETE /notifications/push-subscriptions` and then execute local `subscription.unsubscribe()`. It MUST show disabled confirmation only when both operations succeed.
- Unsubscribing MUST NOT affect the applicant's official admission clearance record, download availability of clearance slips, or in-app bell notification history.
