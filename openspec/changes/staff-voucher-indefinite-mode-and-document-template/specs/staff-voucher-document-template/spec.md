## ADDED Requirements

### Requirement: Staff Voucher Document Surface Registration
The system SHALL register `staff_voucher_slip` as an official `DocumentSurfaceInterface` in `App\DocumentTemplate\DocumentSurfaceRegistry` and declare the `personnel_voucher_modal` mount slot in `MountSlotRegistry`.

#### Scenario: Resolving the voucher slip surface
- **WHEN** the document subsystem resolves surface `staff_voucher_slip`
- **THEN** it returns an implementation defining layout dimensions, placeholders, default blueprint, and component catalog.

### Requirement: Document Template Studio Customization
The system SHALL allow authorized administrators to view, customize, and save institutional templates for `staff_voucher_slip` within `/setup/report-templates` (Document Template Studio).

#### Scenario: Previewing voucher slip template in studio
- **WHEN** an administrator views `staff_voucher_slip` in Document Template Studio
- **THEN** the preview renders using synthetic demo placeholder data (`SAMPLE-REF-001`, dummy verification QR) with no active credentials exposed.

### Requirement: Secure Voucher Slip Printing & PDF Generation
The system SHALL provide a dedicated `VoucherSlipPrintService` that compiles the active template, embeds dynamic QR codes in memory from ephemeral HMAC signatures, and returns responsive HTML print layouts or PDF streams.

#### Scenario: Printing voucher slip via ephemeral ticket
- **WHEN** an authorized issuer requests printing for an issued voucher using a valid ephemeral HMAC ticket
- **THEN** the print service renders the official template with the verification QR code and fallback PIN, streaming with `Cache-Control: no-store, private` and bypassing browser IndexedDB print queue persistence.

#### Scenario: Standalone and iframe embedded print modes
- **WHEN** the print endpoint is accessed with `embedded=1`
- **THEN** the response renders cleanly inside an iframe without standalone action bars, enabling silent print triggering from `VoucherDialog.svelte`.
