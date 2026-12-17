## ADDED Requirements

### Requirement: Compact Walkthrough Context
The shared Show Me and Read views SHALL use the step title as the primary heading. They MAY show one concise label authored for the active surface; they SHALL NOT display the browser-title suffix, internal page/guide IDs, or step phase enums. The guide SHALL retain an accessible name, unchanged progress identity, existing centered Read layout, animated Xiam avatar, and typewriter and reveal behavior respecting reduced motion.

#### Scenario: Toggle presentation on a compact viewport
- **WHEN** a user switches presentation partway through a step on a compact viewport
- **THEN** the guide retains the same step, revealed text and focus, keeps the avatar and narration controls that already apply, and renders a usable heading and navigation without exposing phase IDs.

### Requirement: First Eligible Replay Reminder
The shared player SHALL display one static reminder during the first eligible opening in the existing browser-local actor/workspace scope, independent of page identity, revision, and completed or skipped progress. It SHALL identify the actual manual walkthrough launcher by an accessible label and accurate location, including a menu when required. The reminder SHALL NOT claim that Xiam Chat or an absent, disabled, hidden, or unrelated control reopens the guide. An unresolved launcher SHALL defer the reminder without marking it seen. Guests SHALL NOT suppress authenticated actors; separate actors or workspaces SHALL NOT inherit each other's seen state. The player SHALL remain usable when browser storage is unavailable.

#### Scenario: First automatic opening with manual replay available
- **WHEN** the shared guide first opens successfully and a reachable replay control is known for the active workspace and viewport
- **THEN** the player presents a static instruction with the real control's name and location, marks the reminder seen after presentation, and keeps it in the same opening across steps and mode switches.

#### Scenario: Replay is inside a collapsed mobile menu
- **WHEN** the only enabled replay control is reachable through a mobile menu
- **THEN** the reminder names the actual menu path and replay control, without opening the menu or initiating a domain action.

#### Scenario: Missing or ambiguous replay
- **WHEN** an automatic fallback opens without a known reachable launcher, or two panes make ownership ambiguous
- **THEN** the guide remains usable without a reminder and does not consume it; a later eligible opening may show it.

#### Scenario: Later opening or different actor
- **WHEN** the same actor and workspace reopen a guide, refresh, or change the automatic walkthrough preference after seeing the reminder
- **THEN** the reminder does not repeat in that browser and tour progress is unchanged.
- **WHEN** a different actor or applicable workspace opens an eligible guide in that browser
- **THEN** the prior actor or workspace does not suppress that reminder.

#### Scenario: Protected task or unavailable storage
- **WHEN** authentication, camera, or a protected task prevents a guide from opening
- **THEN** the reminder does not show or become seen.
- **WHEN** storage fails during an eligible opening
- **THEN** the tour remains functional and may remember the reminder in memory for that browser session without promising persistence.
