## ADDED Requirements

### Requirement: preset-inquiry-subjects-with-auto-office-routing
The system SHALL present curated inquiry subject presets in both pre-application and authenticated applicant office inquiry forms that automatically select the responsible receiving office (`registrar` or `guidance`), populate the subject field, and immediately evaluate FAQ deflection (`matchFaqDeflection`), while permitting the user to override the selected office or edit the subject text before reviewing and sending.

#### Scenario: Selecting a preset subject auto-selects the receiving office and triggers FAQ deflection
- **GIVEN** a user opens the `New office inquiry` form in the modal or on `/applicant/admission-support?group=offices`
- **WHEN** they select a preset topic such as `"Entrance Exam Schedule & Slot Reservation"`
- **THEN** the form MUST automatically select `guidance` as the receiving office and populate the subject input
- **AND** if a published FAQ matches the populated subject, the inline FAQ deflection card MUST be displayed immediately
- **AND** the user MUST still be able to change the receiving office dropdown or edit the subject text before reviewing the inquiry.

### Requirement: pre-application-inquiry-rate-limiting-and-open-cap
The system SHALL protect pre-application office inquiry endpoints with dedicated rate limiters, a per-device cap on concurrent open inquiries, idempotency keys, and plain-text payload bounds.

#### Scenario: Enforce rate limit and open-inquiry cap on pre-application inquiry creation
- **GIVEN** an unauthenticated device session already has 2 `open` pre-application inquiries in the active cycle OR has exceeded 3 inquiry creation attempts within 15 minutes
- **WHEN** the caller attempts to create another pre-application inquiry
- **THEN** the server MUST reject the request (`422` when the 2-open-inquiry cap is reached, or `429` with `Retry-After` when the rate limit is exceeded) without persisting a new inquiry row.
