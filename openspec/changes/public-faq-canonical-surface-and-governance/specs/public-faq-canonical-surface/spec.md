# Specification: Public FAQ Canonical Surface

## ADDED Requirements

### Requirement: canonical-public-faq-reader
The system MUST provide an unauthenticated `GET /faqs` reader that returns only FAQs currently eligible for public display.

#### Scenario: Browse published public FAQs
- GIVEN a visitor without an authenticated session requests `GET /faqs`
- WHEN the public FAQ reader loads its results
- THEN it MUST include only FAQs that are active, approved for publication, and eligible for the public audience
- AND it MUST present available FAQ categories and search over the eligible FAQ content
- AND it MUST NOT require an account to read the results.

#### Scenario: Preserve current published FAQ while a successor is in review
- GIVEN an active FAQ has a new successor draft created for editing
- WHEN the successor has not completed extraction, independent approval, any required office consensus, and publication
- THEN public and applicant readers MUST continue to use the existing eligible active version
- AND MUST NOT expose the successor draft
- AND publication of the successor MUST make the prior version ineligible through the ordinary version lifecycle.

#### Scenario: Exclude non-public or unavailable FAQs
- GIVEN an FAQ is draft, unapproved, revoked, invalidated, or not eligible for the public audience
- WHEN an unauthenticated visitor requests `GET /faqs`
- THEN that FAQ MUST NOT appear in the response or in category, search, or result counts.

### Requirement: applicant-portal-faq-widget
The authenticated applicant portal MUST provide an FAQ widget using the same public-safe FAQ content and eligibility rules as the unauthenticated reader.

#### Scenario: Applicant searches eligible FAQs
- GIVEN an authenticated applicant opens the FAQ widget
- WHEN the applicant selects a category or searches for a question
- THEN the widget MUST show only active FAQs whose audience includes applicants
- AND the widget MUST NOT expose staff-only FAQ content or staff knowledge-management data.

#### Scenario: Applicant has no eligible matches
- GIVEN no active applicant-audience FAQ matches the applicant's selected category or search
- WHEN the FAQ widget displays its result state
- THEN it MUST show an honest empty-result state
- AND it MUST offer an escalation link to the relevant office inquiry path without implying that an inquiry has already been submitted.

### Requirement: public-faq-dto-projection
The public and applicant FAQ surfaces MUST serialize FAQ content through a dedicated public DTO/projection with an explicit allowlist of display fields.

#### Scenario: Project approved FAQ fields
- GIVEN an FAQ is eligible for the requested public or applicant surface
- WHEN the server builds its response
- THEN it MUST project only approved public FAQ display fields, including the question, answer, category, and office identity needed for its office badge
- AND it MUST NOT serialize staff metadata, draft content, internal notes, approval details, or other staff-only fields.

#### Scenario: Filter office badges
- GIVEN eligible FAQs have different owning offices
- WHEN a visitor filters by office badge
- THEN the reader MUST return only eligible FAQs owned by the selected office
- AND the office badge MUST identify the FAQ's actual owning office rather than confer or imply cross-office authority.

### Requirement: faq-to-office-inquiry-escalation
Public and applicant FAQ surfaces MUST provide a clear bridge from an FAQ to the applicable office inquiry route.

#### Scenario: Escalate an unanswered question
- GIVEN a visitor or applicant cannot find an adequate FAQ answer
- WHEN they activate the FAQ escalation control
- THEN the system MUST link them to the inquiry path for the responsible office
- AND the destination MUST preserve the existing inquiry authorization and submission requirements.
