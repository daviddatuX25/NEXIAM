## ADDED Requirements

### Requirement: Concise public application heading
The public application page MUST NOT repeat the institution name already displayed by the shared public header or display the current window/cycle name as an additional heading. Removing these labels MUST NOT change server-projected eligibility, submitted cycle/window identifiers, or the closed-intake state.

#### Scenario: Applicant opens an available application
- **WHEN** a guest opens `/apply` during an effective intake window
- **THEN** the page displays the application heading without a second institution name or visible window/cycle label
- **AND** the form still submits the cycle and window identifiers supplied by the server

#### Scenario: No eligible intake window exists
- **WHEN** a guest opens `/apply` without an effective window
- **THEN** the existing non-submittable empty state remains visible
- **AND** removing the period label does not make the form submittable

### Requirement: Immediate, truthful submission guidance
After a successful public application submission, the confirmation page MUST show the applicant reference, the one-time access key when available, and immediate portal-entry instructions. It MUST explain that the application was received but physical documents have not been submitted or verified online. It MUST NOT imply that submission equals acceptance, document verification, exam assignment, schedule publication, or email delivery.

#### Scenario: Successful new-applicant submission
- **WHEN** a guest submits a valid application
- **THEN** confirmation immediately explains how to save the reference and access key and offers a direct portal-entry action
- **AND** the access key remains hidden by default and is not shown on a subsequent confirmation load

### Requirement: Session-bound portal entry from confirmation
Confirmation MUST keep its one-time portal handoff in the server session until the applicant activates the portal-entry action, independently of the one-time credential props rendered to the page. The action MUST NOT require the client to resubmit the voucher token. It MUST redeem the existing single-use voucher and establish an applicant session for the identity attached to the submitted attempt, including when an ApplicantAccount already exists. An already-authenticated applicant whose account matches that attempt MUST proceed directly to their portal. The confirmation page MUST NOT render a second access-key/birthdate login form or scroll/focus to one. If the handoff is absent or expired, a guest MUST be directed to the normal applicant sign-in fallback; an authenticated account that does not match MUST remain on confirmation with a clear error.

#### Scenario: Confirmation reload before portal entry
- **WHEN** the applicant reloads the confirmation page before activating the portal-entry action
- **THEN** the one-time key and credential props remain unavailable on the reloaded page
- **AND** activating the portal-entry action redeems the session-bound voucher and redirects to the applicant portal

#### Scenario: Existing applicant account is attached to the submitted identity
- **WHEN** a valid confirmation handoff is activated for an identity that already has an ApplicantAccount
- **THEN** the existing account is authenticated and redirected to its applicant portal
- **AND** a matching applicant already authenticated in this browser proceeds directly to the portal without being prompted to sign in again

#### Scenario: Confirmation handoff is unavailable
- **WHEN** the applicant activates portal entry without a live session-bound voucher or matching authenticated applicant
- **THEN** a guest is redirected to applicant sign-in with an access-key-and-birthdate fallback message
- **AND** a signed-in account that does not match the confirmation receives an error on confirmation without being silently switched to another account

### Requirement: Applicant-type intake requirements reminder
The confirmation page MUST list the active institution-scoped requirements applicable to the submitted applicant type by combining all-applicant rows with its track-specific rows, in catalog order. Each item MUST preserve its catalog label, document/container kind, and mandatory/optional status. An empty catalog MUST produce an honest instruction to contact the Registrar rather than a hard-coded fallback. The list is a preparation reminder only and MUST NOT imply that the listed items were received, inspected, or verified.

#### Scenario: Fresh applicant receives current track requirements
- **WHEN** a new applicant submits successfully
- **THEN** the reminder includes active all-applicant and freshman requirements
- **AND** it excludes transferee-only items and inactive catalog rows

#### Scenario: Transferee receives current track requirements
- **WHEN** a transferee submits successfully
- **THEN** the reminder includes active all-applicant and transferee requirements
- **AND** it excludes freshman-only items and inactive catalog rows

#### Scenario: No active applicable requirements are configured
- **WHEN** the successful submission has no active applicable catalog rows
- **THEN** the confirmation states that no current list is published there and directs the applicant to contact the Registrar
- **AND** it does not substitute hard-coded legacy requirements

#### Scenario: Confirmation refresh preserves the reminder, not the key
- **WHEN** the applicant reloads confirmation within the same session after successful submission
- **THEN** the same session-captured requirements reminder remains visible
- **AND** the access key is not reissued or shown again

#### Scenario: A new application visit clears the prior reminder
- **WHEN** a guest opens `/apply` after viewing a previous confirmation in the same browser session
- **THEN** the previous applicant-type reminder is cleared
- **AND** a confirmation without a new successful submission does not show that prior list as current

#### Scenario: Physical documents remain unverified
- **WHEN** confirmation displays the requirements reminder
- **THEN** it says the physical documents must be brought for in-person Registrar review
- **AND** it does not state that documents block application acceptance, exam scheduling, or another step unless a separate approved policy requires that gate

### Requirement: Confirmation QR remains usable without one-time credentials
The confirmation QR MUST retain the supplied credential-handoff URL after submission. When that one-time handoff and access key are unavailable, it MUST encode the current-origin applicant sign-in page instead of leaving a blank canvas. The page MUST explain that this fallback requires the saved access key and birthdate; it MUST NOT restore consumed credentials or imply automatic authentication.

#### Scenario: Direct visit or reload after credentials are consumed
- **WHEN** a visitor opens the confirmation QR without an access key or credential handoff
- **THEN** a rendered QR opens `/applicant/login` on the current origin without credential fragments
- **AND** the page explains that the saved access key and birthdate are required

#### Scenario: Fresh credential handoff
- **WHEN** the successful submission supplies its one-time QR URL
- **THEN** the QR preserves that exact URL and the existing one-time credential lifecycle
