# Audit Log Explorer Specification

## ADDED Requirements

### Requirement: Actor Resolution
The system SHALL resolve audit log actor identifiers into rich user identity attributes, displaying name, email, office, and avatar for staff members instead of raw numeric IDs.

#### Scenario: Staff Actor Resolution
- **GIVEN** an audit log entry recorded with an actor ID corresponding to an active staff user
- **WHEN** an authorized administrator views the audit logs explorer
- **THEN** the entry projects the actor's full name, email, office, and avatar badge.

#### Scenario: Automated System Actor Resolution
- **GIVEN** an audit log entry recorded with an actor value of "system"
- **WHEN** an authorized administrator views the audit logs explorer
- **THEN** the entry projects a system process label and automated worker indicator.

### Requirement: Multi-Field Search and Domain Filtering
The system SHALL support tokenized multi-field search across actor identity and payload attributes, as well as category filtering across system domains.

#### Scenario: Searching by Actor Name or Payload Attribute
- **GIVEN** audit log entries stored with various actors and reference codes
- **WHEN** the user searches for an actor name or a reference code
- **THEN** matching audit records are returned in the filtered log list.

#### Scenario: Filtering by Domain Category
- **GIVEN** audit log entries from Admissions, Assessment, Consultation, Setup, Security, and System domains
- **WHEN** the user selects a specific domain category filter
- **THEN** only audit events belonging to that domain category are displayed.

### Requirement: Per-Column Sorting and View Switching
The system SHALL provide interactive per-column sorting and switchable table and card presentations conforming to the application UI kit.

#### Scenario: Sorting by Table Column Headers
- **GIVEN** the audit log explorer table
- **WHEN** the user activates a sortable column header (Timestamp, Actor, Event Key)
- **THEN** the entries reorder by that column with deterministic tie-breaking.

#### Scenario: Switching Between Table and Card Views
- **GIVEN** the audit log explorer
- **WHEN** the user toggles the view mode between table and cards
- **THEN** the interface switches seamlessly with zero horizontal overflow on mobile viewports.

### Requirement: Row Selection and Bulk Actions
The system SHALL support individual and page-level row selection with a floating bulk action bar.

#### Scenario: Selecting Rows and Exporting Selection
- **GIVEN** displayed audit log entries
- **WHEN** the user selects one or more entries and triggers export
- **THEN** the system generates a CSV containing only the selected records with formula-injection neutralization.

### Requirement: Rich Event Inspection Modal
The system SHALL present a structured event inspector with actor profile cards, action definitions, before-and-after diffs, metadata key-value pairs, hash chain links, and formatted JSON.

#### Scenario: Inspecting an Update Event with Changes
- **GIVEN** an audit log entry recording field modifications
- **WHEN** the user clicks inspect on the entry
- **THEN** the modal displays an actor summary card, human-readable action description, visual diff of changes, and hash integrity links.
