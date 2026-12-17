## ADDED Requirements

### Requirement: Admission Clearance Ends the Managed Journey
The system SHALL end the normal managed journey at confirmed admission clearance, not a subsequent sheet handoff or external enrolling/enrolled operation. Readiness SHALL be derived from current authoritative prerequisites. Registrar confirmation SHALL record an immutable program-bound receipt. Sheet-issue writes SHALL be retired; retained issue receipts SHALL be read-only historical facts. No new enrolling/enrolled/reverse-enrollment operation SHALL remain callable after cutover.

#### Scenario: Ready is not confirmed
- **WHEN** all applicable admission prerequisites are met but Registrar has not confirmed
- **THEN** the checker shows Ready for admission clearance without claiming clearance, physical handoff or enrollment

#### Scenario: Registrar confirms
- **WHEN** authorized Registrar confirms the exact eligible applicant/program against current evidence
- **THEN** an attributable clearance receipt is committed and the status shows Admission clearance confirmed, never Enrolled

#### Scenario: Confirmation completes the journey
- **WHEN** the latest clearance is confirmed
- **THEN** staff and applicant surfaces show completed admission processing with a thank-you message, without requiring sheet issue or claiming external enrollment

#### Scenario: Reopened records are not complete
- **WHEN** clearance is revoked or is not yet confirmed, even with historical issue receipts
- **THEN** completion messages are absent and retained receipts do not imply current clearance

### Requirement: Exact Prerequisite Vector and Fresh Authority
Confirmation SHALL freshly require accepted application, evidenced required assessment/finalized result, required attributable current issuance and advised decision, applicable mandatory physical verification, acknowledged effective program selection and terminal clearance of every required targeted follow-up. Scope, privacy, ordinary quota and existing score/print/delivery gates SHALL remain independent. Current unresolved track or stale evidence SHALL block. An internal view SHALL remain available to authorized staff when a write is blocked.

#### Scenario: Pending academic follow-up
- **WHEN** a required effective referral is unresolved, awaiting appearance or conflicted, or the currently selected target has an effective decline
- **THEN** clearance cannot be confirmed and the checker names that actual blocking decision without treating unrelated terminal declines as permanent blockers

#### Scenario: Declined prior program and valid successor choice
- **WHEN** program A was terminally declined and the applicant legitimately selects and acknowledges permitted program B with no remaining required unresolved referral
- **THEN** otherwise-valid clearance for B can be confirmed while A's decline remains historical and cannot be used to select A

#### Scenario: Default is not applicant consent
- **WHEN** a pending Guidance default has no attributable applicant acknowledgement
- **THEN** confirmation is blocked until the existing permitted applicant/counter acknowledgement is recorded without staff-presence inference

#### Scenario: Prerequisite changes during confirmation
- **WHEN** a document, classification, selection, follow-up or result dependency changes while confirmation is attempted
- **THEN** root-lock and expected-revision checks make confirmation evaluate the current exact evidence or reject it rather than pin stale facts

### Requirement: Confirmation Freeze and Reasoned Reopening
An effective confirmed clearance SHALL block ordinary prerequisite-invalidating writes. Authorized reopening SHALL append revocation of that exact clearance before admitted repairs and require new confirmation. Prior clearance and physical sheet issue SHALL remain historical. Reopening SHALL NOT claim to reverse external enrollment. Actual admission outcome/record writers SHALL share the same guard rather than a renamed isEnrolled predicate.

#### Scenario: Correction before confirmation
- **WHEN** Registrar verifies a missing original or corrects its outcome before confirmation
- **THEN** the same checklist can be updated without reconsidering application acceptance

#### Scenario: Correction after confirmed handoff
- **WHEN** a defect is found after clearance and physical sheet issue
- **THEN** authorized staff revoke/reopen clearance with reason before repair, preserve the original handoff fact and do not assert paper was un-issued or external enrollment reversed

#### Scenario: Normal transfer after confirmation
- **WHEN** an applicant requests another program while clearance is confirmed
- **THEN** ordinary selection change is blocked until authorized reopening and then uses the unchanged acknowledgement/pool/FCFS quota transfer rules

#### Scenario: Scheduling after clearance
- **WHEN** a manual, automated or applicant-reserved scheduling mutation would replace or invalidate a cleared applicant's pinned conduct evidence
- **THEN** both candidate projection and final Action reject that target until authorized reopening, without cancelling completed history or blocking unrelated applicants

### Requirement: Admission Commitment and Historical Enrollment Conservation
Clearance SHALL retain the current admission reservation without a second commitment, automatic release, paper-final override or external enrolled count. Ordinary capacity rules SHALL govern new program choices. Legacy enrollment records SHALL remain immutable labeled history, not automatic clearance. Cutover SHALL reconcile latest effective legacy commitments with new selections without duplication or silent release; unresolved legacy cases SHALL remain history-readable and require explicit reconciliation before new commands.

#### Scenario: Confirmation holds one slot
- **WHEN** an acknowledged applicant with a held reservation is cleared and receives a sheet
- **THEN** the commitment remains once for that attempt/program and neither confirmation nor issue creates an additional reservation

#### Scenario: Full new program is not external paper truth
- **WHEN** a new admission program transfer targets missing/full quota
- **THEN** ordinary quota rules reject it; the retired signed-enrollment-paper exception does not authorize clearance transfer

#### Scenario: Legacy stamp without document proof
- **WHEN** an old enrolled/enrolling stamp exists without new checklist or clearance evidence
- **THEN** it is shown as Legacy external-enrollment record, not retyped as Cleared or Verified, and ambiguous new operations require reconciliation

#### Scenario: Clean legacy enrolled record cannot create a new pool
- **WHEN** a clean effective legacy stamped applicant with a paper-finalized selection has no reviewed transition to current admission work
- **THEN** new pool, selection, advice and other prerequisite writes remain history-only denied even without a new confirmation, preventing a second different-program commitment

#### Scenario: Conservation report
- **WHEN** commitment projection is cut over
- **THEN** before/after totals explain each attempt/program/cycle using latest effective historical receipts and current reservations, preserving original history without counting both obsolete provisional and final facts as new commitments

### Requirement: Idempotent Atomic Confirmation and Reopening
Clearance/reopen writes SHALL use approved GF21 capability/resource checks at HTTP and Action, expected revisions, exact-payload receipts and atomic audit under established lock order. Same committed replay SHALL return the prior receipt; changed payload SHALL conflict. Existing physical-issue records SHALL remain immutable history, with no new issue operation.

#### Scenario: Duplicate confirmation replay
- **WHEN** the same actor retries the same committed confirmation command
- **THEN** the prior receipt is returned without duplicate confirmation or audit transition

#### Scenario: Retired issue endpoint
- **WHEN** a client attempts the former sheet-issue endpoint
- **THEN** no handoff write is performed and no replacement handoff is inferred from confirmation
