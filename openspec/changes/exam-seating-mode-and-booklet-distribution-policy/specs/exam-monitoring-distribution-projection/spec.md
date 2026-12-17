## ADDED Requirements

### Requirement: Ordinary operational projections SHALL omit Set mappings
Normal exam scheduling detail, attendance roster, spatial desks and QR check-in responses SHALL omit candidate-to-Set mappings, Set/key/hash/allocation identities and reconstructible distribution patterns. Physical-seat labels and spatial controls SHALL appear only for resolved assigned-seating snapshots and authorized staff; simple internal slots SHALL never be displayed as physical seating. No CSS-hidden sensitive payload SHALL be preloaded. Booklet authoring remains a separately authorized key workspace.

#### Scenario: Default simple monitoring has no advanced affordances
- **WHEN** staff or an assigned proctor opens a simple-capacity exam using one required key
- **THEN** the page and normal payload SHALL have no physical-seat column/grid, Set column/mappings, internal-slot labels, distribution action or arrangement preview.

#### Scenario: Assigned A-only monitoring
- **WHEN** an authorized actor opens an assigned-seating snapshot whose manifest requires only A
- **THEN** normal monitoring SHALL offer frozen physical seating but no Set column or distribution action and SHALL contain no candidate-to-Set reconstruction payload.

#### Scenario: Multi-Set ordinary response remains safe
- **WHEN** an authorized proctor opens a multi-Set session's normal monitoring or records QR check-in
- **THEN** the ordinary response SHALL omit all candidate Set mappings and show distribution only as a separate explicit authorized action.

### Requirement: Distribution SHALL be a separately requested simple monitoring list
The system SHALL offer an explicit distribution list only when the chosen published snapshot actually requires more than one unique Set code. It SHALL derive this from the immutable full manifest/required-code metadata, not total Booklet Sets, institution availability or only occupied candidates. Initial normal Inertia props SHALL not contain the list. An explicit authenticated read SHALL return snapshot ID/revision, generated time, and a simple applicant reference/name → frozen Set code list, plus clearly labelled occupied-candidate counts per Set. It SHALL contain no seat label, row/column/order, logical slot, answer key, question content or material/allocation identifiers. Exact stored Set assignment pins may be listed even if historical physical seating mode is unresolved; they SHALL NOT be presented as physical seat distribution.

#### Scenario: Explicit multi-Set list fetch
- **WHEN** a currently authorized operational actor explicitly opens Distribute Booklets on a resolved or mode-unresolved multi-Set published session
- **THEN** a fresh scoped read SHALL return an accessible applicant-to-Set handout list from exact frozen allocation pins, without seat coordinates or key/question content.

#### Scenario: Unused alternate keys do not create a distribution feature
- **WHEN** the selected Booklet has A–D but the session's simple/uniform manifest requires only A
- **THEN** no distribution entry SHALL be rendered and a direct list request SHALL return unavailable/conflict without any mapping.

#### Scenario: Occupancy does not hide a required multi-Set manifest
- **WHEN** a published arrangement requires multiple Sets but the current occupied rows happen to use only A
- **THEN** the authorized list SHALL still be available based on the full frozen manifest and SHALL report actual occupied-candidate counts truthfully.

### Requirement: Distribution authorization SHALL be fresh session scoped and lifecycle bounded
The list route and Query SHALL freshly require a scoped `guidance.exam.schedule` manager or active duty for this exact session in the existing conduct lifecycle. Historical completed distribution SHALL be management-only read-only. Applicants, unrelated staff, foreign/wrong-cycle/session actors and revoked duty SHALL be denied before sensitive data is returned. The read SHALL append actor/session/snapshot/purpose evidence without keys; mandatory audit failure SHALL prevent payload release. This cut SHALL NOT grant a new staff-wide permission or publish distribution through Xiam.

#### Scenario: Wrong session or revoked duty
- **WHEN** a duty-only actor directly requests another session's distribution or refetches after revocation
- **THEN** access SHALL be denied and no list, count or key-derived mapping SHALL be disclosed.

#### Scenario: Duty-only completed history
- **WHEN** a duty-only actor requests a completed session's distribution history
- **THEN** the history SHALL be denied while scoped management SHALL receive a read-only list under the same protected-view evidence rule.

#### Scenario: Global disable does not rewrite a published obligation
- **WHEN** a scoped actor requests distribution for a valid published multi-Set snapshot while current alternate availability is off
- **THEN** the list SHALL remain available with a published-with-alternate-Sets explanation and no key/assignment change.

### Requirement: Distribution state SHALL not survive its authorized context
Sensitive list responses SHALL be private/no-store, bound to the selected current snapshot revision and freshly checked. Closing the list, changing session, logout or principal change SHALL clear client list state. A superseded revision SHALL produce a visible stale/conflict response rather than display obsolete mappings as current. Existing normal print/export/offline consumers SHALL remain Set-free; this cut SHALL not introduce a new dedicated distribution print/PDF/offline subsystem.

#### Scenario: Superseded snapshot requested
- **WHEN** a cached list request references a snapshot superseded by legal republish
- **THEN** the response SHALL contain no current distribution rows and SHALL require refresh to the actual current revision.

#### Scenario: List closed or session changed
- **WHEN** staff closes distribution or navigates to another session/principal
- **THEN** its sensitive client rows SHALL be cleared and opening a new list SHALL require a fresh authorized read.

### Requirement: Applicant and assistant guidance SHALL reflect actual scheduling state without hidden material facts
Applicant schedule/QR and provider/Xiam-safe projections SHALL omit seat maps, logical slots, another applicant's seat, Set codes/keys/patterns and allocation identifiers. The existing personal publication-notice contract MAY include only the recipient's own `seat_number` when a resolved assigned-seating snapshot and current allocation prove it; simple or unresolved mode SHALL omit it. Tours SHALL reflect booking state and never promise a seat is displayed on the ordinary appointment card. Physical instructions SHALL use coarse resolved session context, never current institution flags.

#### Scenario: Simple assigned appointment walkthrough
- **WHEN** an applicant opens a published simple-capacity appointment and its walkthrough
- **THEN** the appointment SHALL show authorized date/time/room/publication/source and the tour SHALL neither promise a physical seat nor imply alternate Sets; any publication notice SHALL omit logical-slot labels.

#### Scenario: Assigned applicant receives only their own frozen seat notice
- **WHEN** a published assigned-seating session's publication notice is rendered for one currently assigned applicant
- **THEN** the notice MAY include only that recipient's own seat label from the current frozen allocation, while schedule/QR/Xiam props and the notice omit other applicants' seats and all Set/key data.

#### Scenario: Unknown historical mode does not disclose a seat
- **WHEN** an applicant opens a session whose historical seating mode is unresolved or simple
- **THEN** applicant-facing appointment/tour guidance SHALL omit a physical seat label and shall not infer it from the live setting.

#### Scenario: Assigned historical appointment with global flag off
- **WHEN** an applicant opens an assigned-seating session whose frozen mode is resolved and current institution availability is off
- **THEN** the optional coarse instruction SHALL remain grounded in that published session, without exposing another applicant's seat/Set data or claiming the ordinary appointment card shows a seat.

#### Scenario: Staff-only exam booking and independent consultation booking
- **WHEN** exam reservations are closed and a consultation session independently accepts reservations
- **THEN** exam page/tour/Xiam guidance SHALL not promise self-booking or choosing a seat, consultation SHALL follow its own eligible calendar and neither domain SHALL acquire Set props from the other.

### Requirement: Existing reports and exports SHALL use actual capacity and permitted fields
Existing report/print/export consumers SHALL use headcount for simple sessions and frozen desk capacity for assigned published sessions, not current global availability to relabel history. They SHALL obey their existing capability/scope and SHALL not receive ordinary candidate Set mappings or hidden keys. A catalog-only advertised report SHALL be recorded as unverified rather than claimed exercised or implemented by this cut.

#### Scenario: Policy changes after published data enters a report
- **WHEN** an existing authorized capacity report/export reads a published session after institution flags or room configuration change
- **THEN** its applicable capacity interpretation SHALL remain the frozen session contract and unauthorized Set/key data SHALL be absent.
