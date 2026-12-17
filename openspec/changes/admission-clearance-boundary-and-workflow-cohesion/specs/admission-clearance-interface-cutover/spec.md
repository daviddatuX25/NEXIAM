## ADDED Requirements

### Requirement: Complete Audience-Specific Consumer Migration
All prospective enrollment-stage consumers SHALL migrate to authoritative admission readiness/confirmation/handoff facts or explicitly history-only disposition. The implementation SHALL inventory and update Registrar, applicant, Guidance, PH/Dean, quota/reports/exports/dashboard, QR, messaging/inquiries, notification validity/templates, AI/catalog/proposals/projectors, walkthrough/help, demo/research fixtures, schema/authz and permanent contracts. Unrelated MFA enrollment, previous-school fields and historical event wording SHALL remain unchanged. No active enrolling/enrolled field alias SHALL silently mean cleared.

#### Scenario: Applicant completes admission
- **WHEN** clearance is confirmed and the physical sheet issue is recorded
- **THEN** portal says admission clearance and sheet issue complete, explains external enrollment is outside NEXIAM and has no Start enrolling/Mark enrolled action

#### Scenario: Registrar opens legacy enrollment record
- **WHEN** an authorized checker opens an old enrollment stamp
- **THEN** it displays labeled legacy history/reconciliation status and does not infer new clearance or verification

#### Scenario: PH candidate list
- **WHEN** the PH/Dean views their scoped program candidates
- **THEN** current admission-cleared candidates and targeted follow-ups are distinguished from Potential/Upcoming and separately labeled legacy external-enrollment history

### Requirement: Safe Retirement of Enrollment Commands and Proposals
After cutover the old human/AI enrollment write commands, routes, executable handlers and operational grants SHALL be retired rather than aliased. Pending old proposals SHALL be invalidated with reason before they can execute. Historical command receipts SHALL remain readable with original meanings. New clearance and paper-verification mutations SHALL be human-only unless separately approved for AI publication.

#### Scenario: Old proposal confirmed after cutover
- **WHEN** a previously pending stamp_enrolling/stamp_enrolled/reverse-enrollment proposal is confirmed
- **THEN** it is rejected as a retired command and cannot invoke clearance or old domain writes

#### Scenario: Historical execution receipt
- **WHEN** authorized staff read a previously committed stamp receipt
- **THEN** it retains its old operation/program/paper provenance without being renamed as current clearance

### Requirement: Truthful Scheduling and Stage Facts
Exam/consultation surfaces SHALL separate staff assignment, applicant reservation, publication, individual conduct, raw/norm/finalized scoring, document readiness, print, advice and issuance. Existing assignment SHALL take precedence over empty calendars. Conditional future scheduling methods MAY be explained only where policy supports them; a Book CTA SHALL require present eligible availability. Ended sessions SHALL use individual submitted/absent/void/unverified evidence, never Passed inference or future-appointment wording.

#### Scenario: Assigned by Guidance with no open slots
- **WHEN** an applicant is already assigned by staff and calendar has no public availability
- **THEN** the page shows their actual assignment/publication state and no self-booking-completed or redundant Book prompt

#### Scenario: No appointment and no available booking
- **WHEN** both supported paths may apply but no slot is currently reservable
- **THEN** the page states current absence and conditionally describes future booking/direct assignment without promising either date or event

#### Scenario: Session closed but applicant absent
- **WHEN** a session closed with this applicant absent or unverified
- **THEN** the page states that individual outcome instead of Exam completed/Passed and waiting for nonexistent scores

#### Scenario: Advice complete with pending issuance
- **WHEN** the applicant is advised but result delivery remains pending
- **THEN** stale Book consultation prompts disappear while delivery remains pending and unissued portal scores remain hidden

### Requirement: Shared Blockers and Normal Recovery
Staff list/detail/preflight/final Action SHALL share action-specific current predicates and name exact blockers. Start Advising MAY show a subtle explanation when needed but SHALL allow authorized workspace review and normal printing/recovery links. Direct walk-in SHALL remain normal decision flow, not scan-created encounter or generic override. External Word official intake, screen-only F2F and retrospective conduct SHALL remain policy-required methods rather than automatic bypasses.

#### Scenario: Prepared but not printed
- **WHEN** a F2F applicant has a current prepared result but no print evidence
- **THEN** staff see Print not confirmed and an authorized printing path, without being told result release is required for ordinary counseling or offered an unapproved bypass

#### Scenario: QR lookup
- **WHEN** authorized staff scan the applicant QR
- **THEN** only authorized destinations/current next actions are projected and no clearance, paper decision, encounter or delivery is recorded by scanning

#### Scenario: QR principal has no permitted destination
- **WHEN** a scanned applicant has no destination or record scope permitted for the authenticated principal
- **THEN** HTML and JSON agree on the denied/no-destination state without exposing applicant identifiers, while scoped resolution audit is recorded and no domain mutation occurs

### Requirement: Messaging and Notifications Match the Admission Boundary
Removing an enrollment flag SHALL not automatically close every support thread at confirmation or silently reopen historical closed conversations. Current confirmed applicants SHALL retain bounded admission clarification/correction-request access subject to existing scope/thread/cycle policy. Notifications SHALL describe actual admission confirmation/revocation/handoff facts, never external enrollment; validity SHALL bind the current evidence generation. Existing received messages/history SHALL be retained.

#### Scenario: Applicant asks about a cleared document
- **WHEN** a currently cleared applicant uses a permitted admission-support conversation
- **THEN** existing scope/thread rules govern access rather than a false external-enrolled cutoff; no broader enrollment support is introduced

#### Scenario: Revoked clearance notice
- **WHEN** clearance is revoked before a pending clearance-related notification is delivered
- **THEN** validity suppresses or reconciles the stale success notice without erasing history or claiming external enrollment was reversed

### Requirement: Reports, Endorsements and Quota Are Not Enrollment Certification
New reports/exports/PH endorsements SHALL label admission reservations/cleared candidates accurately and SHALL not rename legacy final-program/enrollment claims without examining their fields and authority. Historical external-enrollment counts MAY remain separately labeled read-only history. Current quota SHALL retain deduplicated admission commitments and approved legacy conservation rules; clearance SHALL not create/release capacity automatically.

#### Scenario: Admission list endorsed
- **WHEN** a scoped PH/Dean endorses a supported current candidate list after content/authority reconciliation
- **THEN** its title, program identity, fields and confirmation describe admission candidates, not students proven enrolled externally

#### Scenario: Clearing does not free capacity
- **WHEN** an applicant obtains clearance and a sheet
- **THEN** dashboards/quota show one retained admission commitment without treating the applicant as enrolled or making their held slot newly available

#### Scenario: Accepted count is not confirmed clearance
- **WHEN** an application is accepted or names a preferred program without an effective reservation/clearance
- **THEN** dashboard/export separately labels that accepted/preference fact and does not count it as admission cleared or subtract it as an actual FCFS commitment

#### Scenario: Browser-supplied endorsement count
- **WHEN** a retained approved academic list endorsement is requested
- **THEN** the authorized current candidate manifest/count is derived server-side and its audit cannot manufacture individual clearance from browser input

### Requirement: Carried Audit Repairs and Typed Owner Dependencies
The cut SHALL retain the printing model repair, accurate unfinished-grading backlog, explicit Unavailable for unsupported fixed metrics, synthetic roster consistency, published reassignment allocation, reasoned reconsideration and approved reservation-time predicate work. Typed scoring consumer implementation SHALL remain dependent on its existing R2/R10/R11 owner and evidence gates, not duplicate score rows or raw/zero-percentile fallback.

#### Scenario: Batch printing entry
- **WHEN** staff open the batch route after the bounded model repair
- **THEN** actual authorized applicants/history render without suppressing a TypeError or fabricating a print receipt

#### Scenario: Published reassignment conduct
- **WHEN** an approved reassignment succeeds
- **THEN** old allocation ends and destination required logical/material allocation is present, including simple-capacity mode, so otherwise-valid closure is not blocked by the transfer

#### Scenario: Typed raw complete awaiting norms
- **WHEN** required typed conversion outputs are not ready
- **THEN** progress distinguishes raw completion from Awaiting norms and finalization/official consumers remain blocked under the owner's predicate

### Requirement: Honest Rollout and Full Surface Acceptance
The cutover SHALL be additive/history-preserving and SHALL provide denial/stale/replay/legacy-reconciliation states, safe synthetic fixtures, capability/caller parity and actual mobile/desktop cross-stage evidence. Old plans SHALL be marked superseded; completion SHALL not be claimed while required paper policy or owner dependencies remain absent. No institutional reset, invented paper signature or collected research evidence rewrite SHALL occur as rollout convenience.

#### Scenario: Unresolved legacy migration case
- **WHEN** a legacy record cannot be reconciled without guessing verification/program/commitment facts
- **THEN** it remains history-readable with an actionable reconciliation reason and new commands are not falsely certified ready

#### Scenario: Full interface verification
- **WHEN** the cut is declared delivered
- **THEN** actual Registrar/applicant/Guidance/academic/QR/report/AI-denial paths and 320/390/768/1440px surface states are evidenced, not inferred from structural spec validation or a legacy-only test

### Requirement: Standard Registrar Admission Clearance Workspace
The Registrar clearance interface SHALL use the title, breadcrumb, document-slot labels, and help title **Admission Clearance** while retaining existing route/slot identities. Its list SHALL reuse the standard search/filter/sort toolbar, active filter chips, Auto/Table/Card presentation, per-row selection, and current-page bulk selection. Applicants of mixed statuses SHALL be selectable. A dedicated Bulk actions section SHALL distinguish total selected, confirmed/print-eligible selected, and ineligible selected. Clearance printing SHALL receive only the current confirmed subset; selection SHALL NOT change status or make accepted/ready applicants printable. Selection SHALL stay synchronized between table and cards and discard records no longer present on the result page.

#### Scenario: Registrar reviews the clearance list
- **WHEN** authorized Registrar staff opens the clearance list
- **THEN** search and clearance-status filters precede a standard Auto/Table/Card list with applicant identity, reference, program preference, application status, clearance status, and a Review clearance action
- **AND** Auto uses cards on narrow screens and a table on desktop without horizontal page overflow

#### Scenario: Registrar selects clearances for printing
- **WHEN** staff selects applicants with mixed statuses on the current page
- **THEN** the selected count and checkboxes agree in table/card views and the existing print slot receives only selected confirmed IDs
- **AND** the bulk section shows eligible/ineligible counts and disables clearance printing when no selected clearance is confirmed
- **AND** changing the result page removes selection for records no longer present

#### Scenario: Mixed selection changes status
- **WHEN** a selected confirmed record becomes revoked or an incomplete selected record becomes confirmed in refreshed results
- **THEN** the eligible/ineligible breakdown and print subset use the new status without silently confirming any applicant
- **AND** Select all, Deselect page, Select confirmed only and Clear selection keep the selection count accurate

#### Scenario: Minimal conditional bulk section
- **WHEN** no applicant is selected or the selection is cleared
- **THEN** the Bulk actions section is absent while row and page-selection controls remain available
- **WHEN** at least one applicant is selected
- **THEN** the section appears with labels, counts and actions only, without explanatory descriptions

#### Scenario: Registrar opens an applicant clearance record
- **WHEN** staff opens a clearance detail
- **THEN** applicant identity and current clearance status lead the page, prerequisite/program facts and document checks occupy distinct desktop columns and stack on mobile, and confirmation completes the workflow
- **AND** confirmed records show a completion message, compact confirmation details and reasoned reopening, without a sheet-issue action or pending-handoff section
- **AND** historical enrollment and sheet-issue records remain read-only disclosures without implying current clearance or external enrollment
- **AND** private-note boundaries, expected versions, idempotency, and server authorization remain unchanged

### Requirement: Program Views End at Ready for Enrollment
Active program views SHALL NOT expose Enrolling/Enrolled queues. **Ready for enrollment** SHALL mean current confirmed admission clearance for the exact program, not unconfirmed clearance readiness or historical enrollment stamps. Historical stamps remain read-only and SHALL NOT count as current confirmed clearance.

#### Scenario: Cleared applicant appears in program view
- **WHEN** the latest clearance receipt is confirmed for that program
- **THEN** the applicant appears as Ready for enrollment without an external Enrolled claim

#### Scenario: Clearance is reopened
- **WHEN** the latest clearance is revoked
- **THEN** the applicant leaves Ready for enrollment even if an old confirmed receipt or enrollment stamp exists
