## ADDED Requirements

### Requirement: Existing governance discussions have one identity across entry points
Messages SHALL expose a Program governance collection over existing benchmark/quota/advising discussions without copying threads or messages. Discovery, history, send, read and state changes SHALL use the original exact institution/program/cycle/topic authority and protocols. Context pages and Messages SHALL select the same typed governance thread identity; ambiguous cross-domain IDs SHALL be rejected.

#### Scenario: Eligible staff continues a quota discussion
- **WHEN** authorized staff opens an existing quota thread from Messages and then its program quota context
- **THEN** the same stored thread/messages SHALL appear and no new empty discussion SHALL be created.

#### Scenario: Registrar quota-only grant is used
- **WHEN** a Registrar actor has an explicit current quota discussion grant for one program/cycle
- **THEN** only that permitted governance context SHALL be discoverable and benchmark/advising/other-program topics SHALL remain denied.

### Requirement: Governance discovery preserves scoped counts and personal unread
The collection SHALL discover only authorized contexts before retrieving transcripts, count each thread/message once, preserve per-user read state and reuse existing governance cursor/state semantics. Open context links SHALL identify the exact program/cycle/topic and any bound revision, and separately reauthorize the destination.

#### Scenario: Staff reads from a second entry point
- **WHEN** the actor acknowledges observed governance messages through Messages
- **THEN** existing context-page personal unread state SHALL agree without marking other staff read or generating duplicate notifications.

#### Scenario: Membership changes while open
- **WHEN** program ownership or an explicit Registrar grant is revoked
- **THEN** list/count/history/send/context links SHALL reapply the original authority and expose no further restricted subject or body.
