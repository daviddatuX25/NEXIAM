## ADDED Requirements

### Requirement: Consistent unavailable-intake signup entry
The homepage and every public Apply CTA SHALL use the effective intake predicates shared with `/apply`. When intake is unavailable, an enabled Notify me when applications open CTA SHALL lead to `/apply` and its subtle email-only signup panel. It SHALL preserve institution branding, explanation, privacy link, FAQs/inquiry and applicant portal access, with explicit purpose consent and no implied application or reserved place. An open state SHALL retain the ordinary application form and its independent current published privacy-consent contract.

#### Scenario: No active or future cycle exists
- **WHEN** a visitor arrives while intake is unavailable and no future cycle is configured
- **THEN** signup remains possible at institution scope without a fabricated cycle, opening date, account or application.

#### Scenario: Availability changes during signup
- **WHEN** intake becomes available before signup submission or ownership verification completes
- **THEN** the visitor receives an explicit direct Apply path with editable email rather than being silently queued for an unknown future cycle.

### Requirement: Verified consent-based subscription lifecycle
The system SHALL use a distinct anonymous subscription, normalized institution-scoped duplicate protection, attributable purpose-specific consent, bounded generic signup/resend responses, secure expiring ownership confirmation and unsubscribe. It SHALL NOT create a User or ApplicantIdentity to send mail. Mailbox confirmation SHALL precede eligibility, and one consent SHALL cover only the next actual opening. Design§5/§10 and GF-08 define bounded controlled-development retention defaults; institutional notice/retention clearance SHALL precede real public collection.

#### Scenario: Duplicate or abusive request
- **WHEN** repeated, case-varied or excessive signup/resend requests arrive
- **THEN** the system preserves one current subscription generation, avoids address-existence disclosure and enforces bounded rate limits without repeated unbounded mail.

#### Scenario: Token scanner and real confirmation
- **WHEN** a verification or unsubscribe URL is fetched automatically and later explicitly confirmed by a person
- **THEN** GET causes no lifecycle mutation, the purpose-bound POST applies once, and expired, replaced or wrong-purpose tokens cannot modify another subscription.

#### Scenario: Unsubscribe races delivery
- **WHEN** a verified subscriber unsubscribes before pending notice transport begins
- **THEN** later claims/send-time validation cancel unsent work and do not manufacture another consent generation or resend.

### Requirement: Actual-opening detection and recoverable common delivery
Opening alerts SHALL use the shared notification outbox, configured mail transport, worker, immutable templates and truthful delivery states, with an explicit closed anonymous-recipient extension that permits only mail. A durable bounded reconciler SHALL detect clock-based and mutation-based actual availability using current institution/cycle/window/privacy readiness, recover missed enqueue/scans while still available, and deduplicate occurrence/subscription-generation claims. It SHALL NOT announce activation alone, an already-ended period or a read-only page visit. No exactly-once external delivery guarantee is made.

#### Scenario: Scheduled opening and duplicate scans
- **WHEN** a published eligible window begins without a staff request and two scans observe it
- **THEN** eligible confirmed subscribers acquire one logical opening receipt and one mail delivery per intended occurrence, with durable progress recovery and no portal/bell/push item.

#### Scenario: Activation before opening or missing privacy policy
- **WHEN** staff activate a future period or required published consent policy is unavailable
- **THEN** no Applications are open notice is dispatched until actual effective intake becomes available.

#### Scenario: Stale window or provider failure
- **WHEN** intake closes, consent is revoked, deadline content becomes obsolete, enqueue fails or transport outcome is uncertain
- **THEN** validity/reconciliation retains truthful suppressed, superseded, pending, retrying or unknown-outcome evidence without announcing closed intake, rewriting sent snapshots or blindly duplicating an uncertain external send.

### Requirement: Safe editable email prefill
Returning visitors SHALL be able to prefill only the email field through explicit remembered-device consent or an opaque scoped expiring email-link handoff. Prefill SHALL NOT overwrite user edits or a recovered application draft, authenticate the visitor, submit an application, satisfy application privacy consent, or expose plaintext email in URLs/logs. Device memory SHALL offer clear/expiry and SHALL NOT persist email by default.

#### Scenario: Opening notice on another device
- **WHEN** a person follows the valid opening-email Apply handoff
- **THEN** the server binds a short-lived prefill, redirects away from the opaque URL token and renders an editable email without revealing application records or granting portal access.

### Requirement: Authorized subtle subscriber inspection
The existing cycles page SHALL offer a lazy-loaded count/list dialog only under explicitly approved same-institution Registrar admissions-setup authority. Cycle/Guidance access alone SHALL NOT expose emails or counts. The dialog SHALL use server pagination, bounded search/status filters, truthful verification/delivery states, accessible focus/close behavior and protected-read audit without adding broadcast/export/retry permissions.

#### Scenario: Cycle manager without subscriber authority
- **WHEN** a cycle viewer lacks the separately approved subscriber-read scope
- **THEN** no count, address or existence metadata reaches its page props or direct endpoint response.

#### Scenario: Staff review on mobile or a failed request
- **WHEN** an authorized staff member opens the list at 390px, filters/pages it, encounters a fetch error and closes with Escape
- **THEN** the list remains usable, offers local retry, retains filter context and restores focus without exposing other institutions or forcing a new management page.

### Requirement: Real acceptance prerequisites and retention
The implementation SHALL repair or resolve the observed `/apply` duplicate-key rendering failure through its owning path before acceptance, without bypassing intake checks or deleting presumed duplicate data. It SHALL implement approved erasure/retention across subscription, secure tokens, outbox payloads and audit, and provide isolated developer fixtures and recreate steps without public reset or external test mail.

#### Scenario: End-to-end private acceptance
- **WHEN** the complete flow is exercised in isolated Compose with Mailpit and verified disposable database/storage
- **THEN** real closed CTA, signup, confirmation, opening reconciliation, email handoff, editable Apply prefill and authorized staff list work at desktop and mobile, with evidence distinguishing transport acceptance from human receipt.
