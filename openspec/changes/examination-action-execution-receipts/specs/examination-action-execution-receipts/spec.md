## ADDED Requirements

### Requirement: Confirmed Xiam execution identity is server-authored and action-bound
The system MUST pass an execution identity to an Examination Action only from the server-side, explicitly confirmed Xiam proposal context. The identity MUST bind the execution ID, capability/action key, authenticated actor, complete target resource identifiers, canonical proposal digest, and normalized command fingerprint. Browser fields, model output, and tool arguments MUST NOT choose or override the execution identity.

#### Scenario: Unconfirmed tool input cannot execute or claim an identity
- **WHEN** a tool invocation is not in the server-confirmed proposal context, or its input attempts to supply an execution identity or force execution
- **THEN** the Examination Action MUST NOT run and no Action receipt or domain mutation MUST be created

#### Scenario: Confirmed execution binds all command targets
- **WHEN** a confirmed assignment command names both an exam session and an admission attempt
- **THEN** the Action receipt MUST bind the actor and both target identifiers to the server-created execution identity and normalized command fingerprint

### Requirement: Examination mutation and Action receipt commit atomically
For `OpenExamSessionReservation`, `AssignApplicantToExamSession`, `PublishExamSession`, and `ReserveExamSlot`, the system MUST commit the Action receipt in the same database transaction as the domain mutation, audit evidence, and database notification intent. An Action failure MUST leave no committed receipt or partial domain effect. Notification dispatch MUST occur only after the combined transaction commits.

#### Scenario: Successful command commits one receipt with its effects
- **WHEN** an authorized confirmed Examination Action completes successfully
- **THEN** its domain mutation, audit evidence, notification intent when applicable, and safe Action receipt MUST be committed together

#### Scenario: Failed command leaves no receipt or partial effect
- **WHEN** validation, authorization, or a domain invariant fails before the transaction completes
- **THEN** the transaction MUST roll back its Action receipt claim, domain changes, audit evidence, and notification intent

#### Scenario: Applicant reservation keeps receipt inside reservation transaction
- **WHEN** `ReserveExamSlot` creates an assignment through `ReservationGuard`
- **THEN** the receipt MUST share the transaction with the reservation, audit, and notification intent, and notification dispatch MUST wait until that transaction commits

### Requirement: Exact execution replay returns the stored safe result
After the existing actor/capability and target gates succeed, a repeat of the same execution ID, action key, actor, complete target set, proposal digest, and normalized command fingerprint MUST return the original allowlisted result without rerunning the domain mutation, audit write, or notification-intent creation. Reuse with any mismatched identity or command field MUST return a conflict and MUST NOT mutate domain state.

#### Scenario: Exact replay has no duplicate effects
- **WHEN** the same authorized actor confirms the exact same command with the same execution identity after its receipt committed
- **THEN** the system MUST return the stored safe result and MUST NOT change the aggregate again or create another audit/notification effect

#### Scenario: Execution identity reused for a different target conflicts
- **WHEN** an execution ID already has a receipt and a later invocation changes its action, actor, target set, proposal digest, or normalized command fingerprint
- **THEN** the system MUST return a conflict and MUST leave the existing receipt and domain state unchanged

#### Scenario: Existing authority is rechecked before replay
- **WHEN** a Test Administrator capability, TaskGrant target, or applicant-own-attempt check denies the caller
- **THEN** the gateway/handler MUST deny before returning an Action receipt

### Requirement: Receipt handling preserves the approved exam actor and booking rules
This change MUST reuse the approved Test Administrator capability and applicant booking path without introducing a new role or changing booking behavior. Staff exam-session commands MUST continue to use `guidance.exam.schedule`. A new applicant reservation MUST remain limited to the authenticated applicant's own accepted attempt and a session whose `booking_mode` is open, subject to the existing same-cycle, eligibility, capacity, and active-assignment checks. Exact receipt replay MUST NOT create a new reservation or bypass the existing applicant-ownership check.

#### Scenario: Staff commands retain the Test Administrator capability gate
- **WHEN** a staff user without `guidance.exam.schedule` invokes an open-reservation, assignment, or publish command
- **THEN** the existing gateway/page capability gate MUST deny the command and no Action receipt or mutation MUST be created

#### Scenario: Applicant cannot reserve another applicant's attempt
- **WHEN** an applicant proposes or confirms a reservation for an attempt not owned by that authenticated applicant identity
- **THEN** the existing `ApplicantScope` check MUST deny it before the Action receipt is returned or any assignment is created

#### Scenario: New applicant reservation respects the open booking mode
- **WHEN** an applicant attempts a new reservation while the session is `staff_only`, the attempt is not accepted, the cycles differ, or capacity is exhausted
- **THEN** the existing Action/`ReservationGuard` MUST reject the reservation without creating an assignment or successful Action receipt

### Requirement: Proposal recovery consults an exact Action receipt only
Xiam confirmation recovery MUST settle a proposal from an Action-owned receipt only when execution ID, action key, actor, target set, proposal digest, and normalized command fingerprint match the confirmed proposal and the existing gateway/handler authorization succeeds. Current session or assignment state MUST NOT be used to infer that an execution committed.

#### Scenario: Matching Action receipt settles interrupted confirmation
- **WHEN** a confirmed proposal has no Xiam proposal receipt but has an exact authorized Action receipt
- **THEN** Xiam MUST persist and return the safe result from that Action receipt without executing the Action again

#### Scenario: Missing Action receipt is not inferred from current rows
- **WHEN** a confirmation is interrupted and no exact Action receipt exists even though current domain rows resemble the proposed result
- **THEN** Xiam MUST NOT synthesize success or a receipt from those rows

#### Scenario: Mismatched Action receipt cannot settle proposal
- **WHEN** an Action receipt exists for the execution ID but its action, actor, target, digest, or fingerprint differs from the proposal
- **THEN** Xiam MUST return a conflict and MUST NOT settle the proposal from that receipt

### Requirement: Action receipt stores only an allowlisted result
An Action receipt MUST persist only the minimal action-specific result needed for exact Xiam recovery. It MUST NOT store provider arguments/results, arbitrary tool payloads, or raw exception text.

#### Scenario: Provider or exception data is not copied into the receipt
- **WHEN** an Examination Action succeeds or fails during a provider-backed assistant turn
- **THEN** the Action receipt MUST contain only its defined safe result projection, and MUST NOT contain provider payloads or exception messages
