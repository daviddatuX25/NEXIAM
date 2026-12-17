## ADDED Requirements

### Requirement: Fast-Entry Personnel Provisioning
The system SHALL provide an authorized fast-entry batch interface allowing HR administrators and scoped office leads to define incoming personnel rosters (Full Name, Office, Role Helper, Department, and Programs) and commit them in an atomic, idempotent transaction.

#### Scenario: Provisioning new staff creates credentials and vouchers
- **GIVEN** an authorized actor submits a valid list of personnel rows with unique operation UUIDs
- **WHEN** the batch provisioning command commits
- **THEN** a `User` account SHALL be created with an initial random high-entropy password
- **AND** a `StaffProfile` SHALL be created with `status = 'active'` and `active_cycle_code` set to the target cycle
- **AND** a `StaffAuthenticationState` SHALL be established awaiting activation (`activation_completed_at = null`)
- **AND** a single-use activation voucher SHALL be issued for each row
- **AND** a `StaffAccountOperationReceipt` and `StaffVoucherBatchRowReceipt` SHALL be recorded.

#### Scenario: Fast-entry response provides instant print authorization
- **GIVEN** a successful batch provisioning execution
- **WHEN** the server returns the committed rows
- **THEN** each row SHALL include public reference, token, fallback PIN, expiry display, and a signed print HMAC ticket
- **AND** the client SHALL be able to invoke `VoucherSlipPrintService` for grouped A4 cut slips or PDF generation immediately without a secondary workflow.

#### Scenario: Idempotent replay prevents duplicate accounts
- **GIVEN** a batch provisioning operation ID has already committed
- **WHEN** the identical payload and operation ID are retried
- **THEN** the system SHALL return `already_committed` receipts without creating duplicate accounts or rotating voucher secrets.
