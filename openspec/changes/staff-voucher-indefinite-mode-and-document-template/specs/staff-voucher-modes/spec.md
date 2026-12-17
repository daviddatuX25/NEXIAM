## ADDED Requirements

### Requirement: Multi-Mode Staff Voucher Issuance
The system SHALL support issuing staff vouchers in three validity modes: `standard_24h` (24-hour expiration), `extended_7d` (7-day expiration), and `never_expires_single_use` (no calendar expiration, valid indefinitely until redeemed or revoked).

#### Scenario: Issuing a standard 24-hour voucher
- **WHEN** an authorized actor issues a voucher with mode `standard_24h`
- **THEN** the voucher `expires_at` is set to 24 hours from the current time.

#### Scenario: Issuing an extended 7-day voucher
- **WHEN** an authorized actor issues a voucher with mode `extended_7d`
- **THEN** the voucher `expires_at` is set to 7 days from the current time.

#### Scenario: Issuing a non-expiring activation voucher
- **WHEN** an authorized HR actor issues a voucher with mode `never_expires_single_use` for an unactivated staff account with `purpose = 'activation'`
- **THEN** the voucher `expires_at` is set to `null` and the audit event records `expiry_mode: 'indefinite'`.

### Requirement: Non-Expiring Onboarding Exclusivity
The system SHALL reject any request to issue a `never_expires_single_use` voucher when the purpose is `password_reset` or `mfa_reset`, or when the target account has already completed setup.

#### Scenario: Attempting non-expiring password reset
- **WHEN** an actor requests a `never_expires_single_use` voucher with `purpose = 'password_reset'`
- **THEN** the request is rejected with a validation error indicating non-expiring mode is restricted to initial account activation.

#### Scenario: Attempting non-expiring MFA reset
- **WHEN** an actor requests a `never_expires_single_use` voucher with `purpose = 'mfa_reset'`
- **THEN** the request is rejected with a validation error indicating non-expiring mode is restricted to initial account activation.

### Requirement: Fallback PIN Cumulative Brute-Force Protection
The system SHALL maintain a cumulative count of failed fallback PIN redemption attempts and permanently lock fallback PIN redemption after 10 cumulative failed attempts, while keeping high-entropy QR redemption functional.

#### Scenario: Exceeding cumulative fallback attempts
- **WHEN** a voucher incurs 10 cumulative failed fallback PIN redemption attempts
- **THEN** the voucher marks fallback PIN redemption disabled and subsequent fallback attempts fail with a locked error message directing the user to scan the QR code or contact HR.

### Requirement: Downstream Setup Continuation Safety
The system SHALL permit valid unredeemed vouchers with `expires_at = null` to be redeemed and continue through the 10-minute setup attempt pipeline without SQL exclusion.

#### Scenario: Redeeming a non-expiring voucher
- **WHEN** a candidate redeems a valid unused voucher where `expires_at` is `null`
- **THEN** the voucher is marked redeemed at the current time and a session-bound setup attempt with a 10-minute timeout is created.
