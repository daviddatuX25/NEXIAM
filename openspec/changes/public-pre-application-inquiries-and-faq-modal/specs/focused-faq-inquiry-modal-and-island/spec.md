## ADDED Requirements

### Requirement: focused-faq-and-inquiry-modal-surface
The system SHALL provide a single-focus modal (`PublicFaqInquiryModal`) on public and `/apply` surfaces (and accessible from the authenticated Applicant Portal moving island) that opens to the canonical FAQ search and category view first and transitions in-place to the office inquiry creation form or active inquiry conversation view without navigating away from the current page. Standalone pages (`/faqs`, `/applicant/admission-support`, and `/staff/inquiries`) MUST remain full pages.

#### Scenario: Open focused FAQ modal on `/apply` without losing form state
- **GIVEN** a prospective applicant has entered partial data into the online application form on `/apply`
- **WHEN** they activate the `?` (`HelpCircle`) moving island launcher on desktop or the inline/header help trigger on mobile
- **THEN** the system MUST open the focused FAQ modal over `/apply` showing the search input, category filters, and published FAQ accordions
- **AND** closing the modal MUST preserve all entered `/apply` form values intact.

#### Scenario: Swap from FAQ view to New Inquiry and Thread view inside the modal
- **GIVEN** a visitor or applicant has opened the focused FAQ modal
- **WHEN** they activate the `New inquiry` action in the modal footer
- **THEN** the modal body MUST transition in-place to the focused `New office inquiry` form with a `Back to FAQs` navigation control instead of rendering a multi-tab dashboard bar
- **AND** after reviewing and sending the inquiry, the modal body MUST transition in-place to the focused `CaseConversation` thread view for that inquiry.

#### Scenario: Shared help modal adapts to desktop and narrow viewports
- **GIVEN** a public visitor or authenticated applicant opens the shared FAQ/inquiry modal
- **WHEN** the viewport reaches tablet or desktop breakpoints
- **THEN** every focused view MUST use the modal's explicit responsive reading width rather than inheriting the shared dialog's small desktop width
- **AND** on narrow or short viewports the modal MUST remain within the viewport, allow vertical scrolling when needed, and preserve the underlying application draft when closed.


### Requirement: moving-island-and-applicant-three-action-capsule
The system SHALL render a magnetic edge-snapping `?` (`HelpCircle`) moving island on desktop viewports (`>= 768px`) for public and `/apply` pages while keeping mobile viewports (`< 768px`) free of floating screen clutter, and SHALL expand the authenticated Applicant Portal desktop moving island capsule into three distinct actions: `?` (`HelpCircle` for FAQs & Quick Inquiry Modal), `Compass` (Campus Compass / Wayfinder), and `Sparkles` (Xiam AI Chat).

#### Scenario: Desktop public or `/apply` visitor uses the `?` moving island
- **GIVEN** an unauthenticated visitor is viewing `/` or `/apply` on a desktop viewport (`>= 768px`)
- **WHEN** they click the `?` (`HelpCircle`) moving island launcher (or drag and snap it to the left or right viewport edge)
- **THEN** clicking without dragging MUST open the focused FAQ & Office Inquiry Modal directly
- **AND** on a mobile viewport (`< 768px`), the floating moving island MUST be hidden while the header and inline help buttons open the same modal.

#### Scenario: Authenticated applicant expands the 3-action desktop island capsule or mobile tandem drop-up
- **GIVEN** an authenticated applicant is viewing an Applicant Portal page
- **WHEN** they click the moving island launcher on desktop (`>= 768px`)
- **THEN** the horizontal capsule MUST display three separate tool actions—`?` (FAQs & Quick Inquiry Modal), `Compass` (Wayfinder), and `Sparkles` (Xiam AI Chat)—plus the close control
- **AND** when viewing on a mobile viewport (`< 768px`) and activating the right-hand tandem (`?` + `Sparkles`) button in the bottom quick bar, the system MUST open a vertical drop-up menu with labeled actions for `Xiam Chat` and `FAQs & Office Inquiry`.
