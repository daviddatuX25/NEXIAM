## ADDED Requirements

### Requirement: Content-shaped workspaces preserve independent publication authority
The system SHALL present FAQs as a separate sibling of Policies & Procedures within the existing Communications & Support staff group. FAQ management SHALL include only public_faq-class sources, including permitted staff-only FAQ audiences without automatically publishing them. Policies & Procedures SHALL provide distinct Public and Internal server-scoped lists and separate forms using their existing aggregates and governance. A tab label or URL SHALL NOT grant access or convert visibility, source class, office ownership, hold disposition, consent designation or existing version history.

#### Scenario: FAQ manager opens the FAQ workspace
- **WHEN** an authorized staff member opens FAQ management
- **THEN** only currently permitted FAQ sources/counts/actions SHALL be returned, not institutional-policy procedures or unauthorized office material
- **AND** creation/editing SHALL preserve the reviewed successor and exact required-signature contract.

#### Scenario: Internal procedure remains confidential after navigation change
- **WHEN** an existing internal policy/procedure is shown through the Internal destination
- **THEN** its original audience, source identity, version/approval/hold history and fresh authorization SHALL remain unchanged
- **AND** it SHALL NOT become a PublicPolicy or appear on `/policies` or public FAQ retrieval.

#### Scenario: Only one policy audience is authorized
- **WHEN** an actor is authorized for only one policy list
- **THEN** the workspace SHALL open only that permitted list and SHALL NOT reveal inaccessible titles, counts or controls.

### Requirement: Canonical staff route families match visible workspaces
The system SHALL migrate FAQ management to `/communications/faqs`, public-policy management to `/communications/policies/public`, internal procedure management to `/communications/policies/internal`, and staff Messages to `/communications/messages`. All supported create/detail/edit/review/publication actions, named routes, links, notifications, Xiam guidance and navigation SHALL resolve consistently under the correct audience/class. Public `/faqs`, `/policies`, public program readers and applicant message routes SHALL retain their public/audience contracts. Obsolete mixed staff routes SHALL be retired only after complete caller and durable-reference disposition; no duplicate writer or permanent compatibility alias SHALL remain.

#### Scenario: Wrong content family is requested
- **WHEN** a request identifies an internal source through an FAQ family or a foreign source through any management route
- **THEN** the server SHALL reject the mismatched resource opaquely before returning protected content or performing any mutation.

#### Scenario: Existing notification contains a management link
- **WHEN** the route cutover inventory finds a still-actionable durable or signed link
- **THEN** its owning domain SHALL provide a verified migration/expiry strategy before retirement
- **AND** immutable audit bytes and exact historical/legal citations SHALL NOT be rewritten as arbitrary strings.

#### Scenario: Internal procedure lacks a supported edit operation
- **WHEN** an internal procedure can be inspected but has no authorized successor-edit command
- **THEN** its action SHALL be labeled View and its existing lifecycle SHALL remain available rather than advertising a nonfunctional Edit.

### Requirement: Existing page composition and recovery survive the split
The separated workspaces SHALL preserve incumbent list/card layouts, standalone editors, independent authorization, keyboard access and responsive behavior. Invalid/stale form inputs SHALL remain recoverable; empty, denied, no-match and failed states SHALL be explicit. Route changes SHALL NOT introduce a new overview page, all-document megaform or a cosmetic client-only scope filter.

#### Scenario: Staff returns after a stale FAQ edit
- **WHEN** the exact latest FAQ version changed before save
- **THEN** the editor SHALL retain entered values and identify the conflict without changing the predecessor or bypassing independent approval.
