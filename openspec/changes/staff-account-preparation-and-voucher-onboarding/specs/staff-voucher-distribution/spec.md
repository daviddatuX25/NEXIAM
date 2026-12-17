## ADDED Requirements

### Requirement: Explicit Initial Activation Expiry
Initial activation SHALL support 24 hours, 7/30/90/180 days, an explicit future expiry date/time interpreted in institution timezone and stored in UTC, and HR-only no calendar expiry. The recommended delayed-onboarding choice SHALL be 180 days. Invalid, past or noncanonical custom dates SHALL fail validation. Password-reset and MFA-reset purposes SHALL retain existing finite short-lived modes and SHALL reject long activation-only/custom/no-expiry requests. Already issued vouchers SHALL retain their expiry; changing it SHALL require deliberate replacement and invalidation of prior voucher-bound attempts.

#### Scenario: Delayed first use
- **GIVEN** an active unactivated staff recipient has an unused 180-day voucher
- **WHEN** the recipient starts setup months later before expiry
- **THEN** redemption SHALL succeed once and SHALL create only a bounded setup session.

#### Scenario: Recovery cannot inherit activation lifetime
- **WHEN** an actor requests a 180-day, custom or no-expiry password/MFA recovery voucher
- **THEN** issuance SHALL fail without changing prior credentials or vouchers.

#### Scenario: Custom expiry display
- **GIVEN** the operator selected a valid date/time
- **WHEN** issuance succeeds
- **THEN** the issued response, slip and invitation SHALL identify the same exact expiry with timezone, without an inaccurate hardcoded 24-hour label.

### Requirement: No Activation Through Issuance or Printing
Generating, emailing, previewing, printing or downloading a voucher SHALL NOT complete activation, clear setup requirements or establish a staff session. Active employment and setup completion SHALL remain independent. Every voucher SHALL remain single-use and revocable; inactive targets SHALL fail redemption. Existing fallback throttling and lifetime attempt caps SHALL remain enforced.

#### Scenario: HR prints an awaiting-setup account
- **WHEN** HR prints a valid newly issued voucher
- **THEN** the target SHALL remain Awaiting setup and SHALL not be able to use normal password or Google login.

### Requirement: Secret-Safe Grouped Cut-Out Documents
The system SHALL offer selected-recipient grouped A4 grid output, preview, print and PDF via the existing document-template architecture, with office/department/program grouping, group page breaks, cut lines, adequate QR quiet zones and an individual-slip alternative. Each card SHALL identify recipient, current role/scope, exact activation QR, reference, fallback code, expiry and short private-use/setup instructions. Every card SHALL be independently authorized, matched to its exact credential digest and checked for current target/voucher state immediately before render. Responses SHALL be private/no-store; secrets SHALL travel in CSRF-protected POST bodies, never query strings, audit payloads, durable browser storage or shared document-job artifacts. Temporary object URLs SHALL be revoked.

#### Scenario: Mixed-scope print request
- **WHEN** a request includes a target or voucher outside the actual actor's authorized scope
- **THEN** rendering SHALL reject that unauthorized request without leaking that card's data or credentials.

#### Scenario: Physical grouping
- **GIVEN** issued cards for several offices and programs
- **WHEN** grouped print output is produced
- **THEN** cards SHALL remain matched to their recipients, groups SHALL start on a new page, and cut-out scans SHALL enter the exact intended activation flow.

### Requirement: Reprint Is Not Reissue
Reprinting from a still-valid in-memory issuance preview SHALL reuse the same voucher. Lost preview SHALL not enable digest reversal or permanent plaintext credential storage. Replacing an unused slip SHALL require explicit warning/confirmation that prior credentials and attempts will become invalid. Batch issuance retry SHALL not automatically rotate completed rows; if the one-time reveal response is lost, safe receipt state SHALL explain replacement rather than claiming the original secret can be recovered.

#### Scenario: Printer retry
- **GIVEN** the operator still has a valid issuance preview
- **WHEN** printing is repeated
- **THEN** no voucher, expiry or activation state SHALL change.

#### Scenario: Issuance response is lost
- **GIVEN** issuance committed but its secret response is unavailable
- **WHEN** the same operation is retried
- **THEN** a safe existing receipt SHALL be returned without new credentials and the operator SHALL receive an explicit replacement route.

### Requirement: Actual Distribution Is Distinct from Rendering
Document generation/download SHALL not claim physical printing, recipient handover, successful email delivery or account activation. The whole sheet SHALL be treated as a confidential multi-recipient credential artifact and the issuer SHALL receive separate-slip distribution instructions.

#### Scenario: PDF download only
- **WHEN** a PDF response is generated or downloaded
- **THEN** the UI/audit SHALL describe generation or download only, not recipient receipt or activation.
