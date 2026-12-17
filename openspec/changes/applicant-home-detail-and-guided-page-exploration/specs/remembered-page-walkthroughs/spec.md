## ADDED Requirements

### Requirement: Automatic First Exploration Across Workspaces
Every eligible human-facing page in the agreed route/surface inventory SHALL have an appropriate Xiam walkthrough that automatically starts on its first exploration after authorized content and safe targets are ready. Coverage SHALL include applicants and other authorized workspaces, not only the applicant shell. The inventory SHALL classify every surface as covered, task-embedded or explicitly excluded with rationale; unimplemented tours SHALL not silently count as coverage. The walkthrough SHALL reuse existing Xiam walkthrough primitives rather than create a second engine or require provider chat availability.

#### Scenario: First applicant detail exploration in a split view
- **WHEN** an applicant first selects Release Day in the desktop detail pane
- **THEN** the Release Day walkthrough starts after its content is ready even though Home remains mounted, without also launching a competing Home tour

#### Scenario: First staff page exploration
- **WHEN** an authorized staff member first opens a covered operational page
- **THEN** its own walkthrough starts using only currently permitted visible controls and not applicant-specific instructions

### Requirement: Stable Page Identity and Remembered Progress
First-use identity SHALL be based on a stable semantic page/tour and meaningful tour revision, scoped to the authenticated account and applicable workspace/institution context. Record IDs, filter values, routine status changes, pane mounting and ordinary asset builds SHALL not create new first visits. Completed and explicitly skipped tours SHALL not automatically repeat. Interrupted tours SHALL resume appropriately rather than restart from step one. Anonymous progress SHALL not suppress another person's authenticated first visit.

#### Scenario: Second entity and page refresh
- **WHEN** a staff member who completed a page introduction opens another applicant record of that same page type or refreshes it
- **THEN** the introductory tour does not automatically repeat

#### Scenario: Shared workstation account switch
- **WHEN** another account signs in on the same browser
- **THEN** the earlier account's progress cannot suppress, expose or overwrite the new account's walkthrough state

#### Scenario: Explicit skip
- **WHEN** the user skips a page introduction
- **THEN** automatic playback stops, the skip is remembered and manual replay remains available

### Requirement: Safe Persistence and Recovery
Authenticated progress SHALL use a freshly scoped persistent account record with a minimal page/revision/cursor/disposition payload; browser state SHALL be a bounded cache or anonymous fallback, not account authority. Writes SHALL reject another account/context, tolerate duplicate progress and prevent older concurrent updates from undoing terminal completion/skip. Storage or network failure SHALL not disable the underlying page or cause a launch loop. Stored progress SHALL contain no applicant case data, credentials, conversation text or authorization claims.

#### Scenario: Stale progress response
- **WHEN** a second tab completes a tour while an older cursor update arrives later
- **THEN** the terminal completion remains effective and the older write cannot restart automatic playback

#### Scenario: Persistence unavailable
- **WHEN** progress cannot be saved
- **THEN** the page remains usable, repeated launches are suppressed for the active session and the interface does not falsely promise cross-device persistence

### Requirement: Walkthrough Is Guidance Not Domain Authority
Walkthrough explanations SHALL use current authorized page facts and published instructions. Walkthrough steps SHALL not submit domain actions, infer consent, alter program/quota/admission state, fabricate locations or promise outcomes. Essential tasks and instructions SHALL remain readable outside the tour. Existing Xiam gateway, privacy, data-scope and proposal/confirmation boundaries SHALL remain unchanged.

#### Scenario: Optional program plan
- **WHEN** the walkthrough explains the program-plan prompt
- **THEN** it identifies the prompt as optional and finishing the tour does not acknowledge a program or submit a report

### Requirement: Accessible Noncompeting Presentation and Replay
The system SHALL allow only one active walkthrough, prioritize an already-open task/security dialog, avoid camera/MFA/unsaved-work disruption and wait for late targets without indefinite blocking. Missing/hidden targets SHALL lead to a truthful non-targeted explanation, safe next step or deferral, never a spotlight on unrelated content. Focus, Escape/skip, reduced motion, keyboard operation, mobile safe areas and return focus SHALL remain usable. A visible reachable manual replay entry SHALL remain on covered pages.

#### Scenario: Critical dialog already open
- **WHEN** an eligible page is first encountered with authentication, confirmation, camera or an unsaved-work dialog active
- **THEN** the introduction waits until safe without closing, submitting or marking the protected task complete

#### Scenario: Page or access changes mid-tour
- **WHEN** navigation or a fresh scope/state change invalidates the current step
- **THEN** stale guidance stops or recomputes against current permitted content without exposing retained private data or executing an action

### Requirement: Explicit Automatic Playback Preference
Display & Accessibility SHALL expose Auto / Always / Off for Xiam walkthroughs. Auto SHALL retain remembered first-exploration behavior. Always SHALL permit one automatic introduction per eligible semantic page visit even after completion or skip, without erasing remembered progress. Off SHALL suppress pending and future automatic launches and interrupt an active automatic introduction without recording a skip. Deliberate manual replay SHALL remain available in every mode.

The preference SHALL be browser-local and scoped by the existing account/institution/workspace/surface key, defaulting to Auto for an unseen scope. It SHALL synchronize across mounted menus and same-origin tabs, tolerate unavailable storage in memory, and never confer authorization. Always SHALL retain existing excluded/deferred-page, authentication, camera, unsaved-work and competing-dialog restrictions; it SHALL NOT mean every reactive update or filter change.

#### Scenario: Disable while a launch is pending
- **WHEN** a user selects Off before a queued introduction can start
- **THEN** that introduction does not open after the blocker clears and remembered progress remains unchanged

#### Scenario: Replay completed pages automatically
- **WHEN** a user selects Always and revisits an eligible completed page
- **THEN** its introduction starts once for that visit, while returning to Auto restores the existing terminal completion suppression

#### Scenario: Shared browser scope isolation
- **WHEN** a user selects Off and another account or workspace becomes current
- **THEN** the new scope uses its own saved preference or Auto, not the prior scope's override

#### Scenario: Manual help with automatic playback disabled
- **WHEN** a user selects Off and deliberately opens an available page guide
- **THEN** manual guidance remains usable without changing the automatic playback preference

### Requirement: Show Me Is the Default Walkthrough Presentation
When an eligible guide opens, the shared player SHALL default to Show Me without a new user preference. A user SHALL be able to switch to Read mode and return without losing the active step or writing separate progress. Both views SHALL identify the host by its current display title while preserving stable semantic page and guide identities. Existing eligibility, delay, blocking and replay rules SHALL apply in either mode.

#### Scenario: Default on automatic launch and manual replay
- **WHEN** an eligible introduction opens automatically, or the user manually replays an eligible guide with automatic playback Off
- **THEN** the guide opens in Show Me, and switching modes keeps the current step and does not change the automatic playback preference.

#### Scenario: Panel would cover the target
- **WHEN** a single approved target is visible in the active surface
- **THEN** the guide highlights that real element and uses the opposite edge if the bottom dock would cover it, or reserves footer space when neither edge fits.

#### Scenario: Target is unsafe or unavailable
- **WHEN** a target is missing, hidden, ambiguous, sensitive, outside the active surface, or cannot be usefully exposed
- **THEN** the guide does not spotlight it or infer another target, and presents only truthful non-targeted guidance or defers playback.
- **WHEN** a protected task interrupts an open guide
- **THEN** the overlay and any audio stop, and the protected task takes priority without an automatic skip.

#### Scenario: Narration in either presentation
- **WHEN** a user requests narration in either view and a matching local voice is available
- **THEN** the player reads only reviewed guide content and stops on step change or dismissal.
- **WHEN** a matching local voice is not available, or the user stays muted
- **THEN** all guide content and navigation remain available as text.
