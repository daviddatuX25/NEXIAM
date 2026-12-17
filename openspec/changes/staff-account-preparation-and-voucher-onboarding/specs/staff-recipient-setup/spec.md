## ADDED Requirements

### Requirement: Setup State Is an Authentication Boundary
New and explicitly full-reset staff accounts SHALL be Awaiting setup with no distributed/default password, no confirmed factor or recovery codes, and no completed activation. If schema requires a password, it SHALL be a hash of a unique cryptographically random undistributed value. Normal password, Google, remembered restoration and existing staff-session access SHALL require active employment and completed current setup. Voucher redemption SHALL create only a restricted session-bound attempt; only the completion finalizer MAY establish ordinary access after recipient email choice, local password and applicable MFA requirements. Issuing/printing SHALL not activate accounts.

#### Scenario: New account has an internal password hash
- **GIVEN** a prepared account has a random internal password value but incomplete activation
- **WHEN** any normal authentication ingress or finalizer is attempted
- **THEN** it SHALL reject ordinary access based on current account state rather than relying on password secrecy.

#### Scenario: Successful setup
- **GIVEN** an active target and valid setup attempt bound to the current session/security generations
- **WHEN** recipient email choice, local password and required MFA are complete and setup is deliberately finalized
- **THEN** activation SHALL complete once and the existing staff authentication finalizer SHALL establish normal access.

### Requirement: Pending Email Without Fabricated Contacts
Prepared identified staff MAY have no email before recipient choice. Existing applicant/ready staff identities SHALL not be rewritten or relaxed. All affected projections, notification dispatch, identity uniqueness and login consumers SHALL handle absent email explicitly. Invitations SHALL be unavailable when there is no deliverable address. Recipient email choice SHALL bind the address to the exact voucher target, require canonical uniqueness under lock and clear verification on change. An unverified manually entered email MAY complete voucher-authorized setup but SHALL not enable mailbox-only account recovery or be presented as verified.

#### Scenario: Missing email at preparation
- **WHEN** HR prepares an identified recipient without an email
- **THEN** the account SHALL have a stable internal identity, show Email to be supplied during setup, support printed voucher delivery and send no email to an invented address.

#### Scenario: Email conflict or mail outage
- **WHEN** recipient email conflicts with another identity or verification delivery fails
- **THEN** conflict SHALL not merge/transfer accounts, delivery SHALL not mark ownership verified, and the UI SHALL preserve safe retry/alternative guidance without granting email recovery.

### Requirement: Explicit Setup-Bound Google Linking
The recipient MAY choose Enter email address or Use Google within a valid setup attempt. Google SHALL supply a verified email and immutable subject accepted by the current approved provider/domain policy. OAuth start, state and callback SHALL bind setup purpose, target, initiating browser, expiry and expected security/provider generations; callback SHALL recheck current proof and uniqueness transactionally. Google SHALL never create a second staff account, transfer an identity, merge by email, bypass password/MFA requirements or complete activation. Cancellation/failure SHALL return to the usable email-choice step. Ordinary authenticated profile linking SHALL remain a distinct existing purpose.

#### Scenario: Google link during setup
- **GIVEN** a valid restricted voucher setup attempt and an unowned verified accepted Google identity
- **WHEN** the recipient explicitly consents and the callback completes
- **THEN** that identity SHALL be associated only with the voucher target, the verified email choice SHALL be recorded, and password/required MFA SHALL still precede access.

#### Scenario: OAuth cancellation or expiry
- **WHEN** OAuth is cancelled or the setup proof expires/is revoked while away at Google
- **THEN** no provider binding or activation SHALL commit; the UI SHALL offer manual email or appropriate expired-setup recovery without reviving proof.

### Requirement: Short-Lived Setup and Recoverable Interruption
Voucher calendar validity SHALL be independent from its session-bound setup attempt, which SHALL remain at most ten minutes and not exceed a finite voucher expiry. The UI SHALL explain this before explicit redemption. A used voucher SHALL never be revived. A still-valid same-session attempt MAY resume its current stage without replaying completed side effects. On expiry, incomplete setup SHALL remain blocked from ordinary access, displayed security stages SHALL reflect persisted truth, and the recipient SHALL receive an explicit authorized-issuer replacement route. Replacement SHALL revoke prior attempts and restart securely; previously confirmed factors SHALL not be silently removed by ordinary activation/password replacement. Full setup restart including factor replacement SHALL require the distinct full reset authority.

#### Scenario: First scan is interrupted
- **GIVEN** redemption succeeded but setup expired before completion
- **WHEN** the recipient returns with the consumed slip
- **THEN** the system SHALL not reuse it or imply readiness and SHALL explain how the authorized issuer can issue replacement proof.

### Requirement: General Login QR Entry
Staff login SHALL expose Scan QR code and manual voucher entry rather than an applicant-only scan action. QR classification SHALL accept only exact configured same-origin staff activation fragment credentials or canonical applicant-pass entry shapes, retain existing applicant locator continuation/GF-21 scope, and reject arbitrary origins, paths, ambiguous payloads and malformed codes. Scan/GET/preview SHALL not consume a voucher; explicit CSRF-protected redemption SHALL do so. Camera denial SHALL retain manual entry. Scanned secrets SHALL not enter localStorage, sessionStorage, audit or analytics.

#### Scenario: Applicant pass compatibility
- **WHEN** the general scanner reads a valid applicant pass
- **THEN** the existing locator/login/MFA continuation SHALL execute with fresh actual-account scope, not voucher handling or arbitrary intended URLs.

#### Scenario: Voucher and unsupported QR
- **WHEN** a valid activation QR or unsupported external QR is scanned
- **THEN** the former SHALL open restricted setup entry without consumption and the latter SHALL show a safe rejection without navigation.

#### Scenario: Login scanner modal
- **WHEN** a staff member opens Scan QR code on the sign-in page
- **THEN** the scanner SHALL open in the existing accessible dialog overlay, not below the login card; cancelling or Escape SHALL close scanning and retain entered login details.

### Requirement: Authenticated Staff General QR Entry
The staff shell SHALL also expose Scan QR code, not an applicant-only global entry. General scanning SHALL classify exact same-origin staff vouchers locally before any applicant lookup request, preserve authorized applicant lookup and contextual preselection, and never send voucher secrets to the applicant resolver. Staff without applicant lookup capability MAY use voucher entry but SHALL not receive applicant reference/name lookup controls or grants. Voucher detection SHALL pause scanning and require an explicit transition to the existing activation page with a warning that redemption replaces the current staff session; detection and opening the page SHALL not redeem the voucher or sign the current actor out. Closing/cancelling or changing account context SHALL clear the in-memory voucher target. Context-specific applicant actions SHALL reject vouchers locally without changing purpose or authority.

#### Scenario: Staff shell voucher scan
- **WHEN** an authenticated staff member scans a supported setup voucher from the global staff scanner
- **THEN** the camera SHALL pause, no applicant API or logout/redemption request SHALL occur, and an explicit warned transition to setup SHALL be offered.

#### Scenario: Applicant lookup authority retained
- **WHEN** a staff member uses the general entry without applicant lookup capability, or scans a voucher in a contextual applicant action
- **THEN** applicant controls SHALL remain unavailable in the former case and the voucher SHALL be rejected locally in the latter; no capability or account transition SHALL be inferred.


### Requirement: Truthful Save and Finish Controls
The existing setup presentation SHALL retain password/authenticator/recovery/finish shape while adding email choice. Finish SHALL display actual password, email-verification, Google and MFA status. Password-manager saving SHALL be supported without claiming browser-prompt success; a non-secret login card MAY contain login address/account email/help only. Recovery codes SHALL be separately copied/downloaded at first issuance. No password/voucher/factor secret SHALL be included in the login card or persisted in browser-readable storage. Shared-device warnings SHALL distinguish saving credentials from remembered-session trust.

#### Scenario: Optional MFA not enrolled
- **WHEN** an exempt recipient finishes without enrolling an authenticator
- **THEN** the final screen SHALL not claim MFA was configured and SHALL still show the real account setup outcome.
