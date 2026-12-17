## ADDED Requirements

### Requirement: Explicit owned practice data
The system MUST track practice sets by an explicit opaque identity, institution, current academic cycle, fixed scenario, purpose, creator, revision and active/retired state. Case/session roots MUST carry hidden set provenance independent of display names, email or code prefixes. Normal office-entered descendants of a fictional case MUST remain fictional through their root relationship; entry source/actor MUST NOT establish authenticity. Unknown legacy rows MUST NOT be adopted, rewritten or cleaned through naming heuristics.

#### Scenario: Same natural identity exists in operational data
- **WHEN** preparation creates a practice applicant whose natural name and birthdate match an operational identity
- **THEN** the practice identity and attempt are separate and the operational contacts, credentials, state and descendants remain unchanged

#### Scenario: An office actor enters attendance for a fictional case
- **WHEN** an authorized ordinary attendance command records a practice examinee's outcome
- **THEN** the record retains that case/session's set identity and does not become an operational examinee merely because staff entered it

#### Scenario: An unresolved OMR page has no matched applicant
- **WHEN** an ordinary owned grading batch receives a sheet/page before applicant matching
- **THEN** that page derives practice ownership through its batch/session, can be changed only in its authorized active context, and rejects foreign or retired writes

#### Scenario: An old configured email has no practice ownership
- **WHEN** a preparation or cleanup request encounters the email/code in an existing unclassified row
- **THEN** it neither overwrites nor adopts/deletes that row, and new preparation uses a fresh owned identity

### Requirement: Institutional preservation and operational separation
Preparation MUST preserve genuine/unknown records and institutional program titles/activation, quotas, cycles/windows, rooms, authorized role grants and authored answer-sheet/booklet/conversion/benchmark/document-template inputs. Preparation MUST NOT reset existing quotas to canned values or fabricate reference materials. Practice cases MUST be excluded from operational reports and operational quota commitments; selected practice-set projections MUST not aggregate other practice sets or genuine records. Existing operational authority remains unchanged.

#### Scenario: Office configuration differs from demo defaults
- **WHEN** the operator prepares a scenario after offices entered their own quota/material/catalog settings
- **THEN** those values and asset versions are unchanged, and the practice set identifies the actual approved dependencies it uses

#### Scenario: A practice applicant reserves a program
- **WHEN** a permitted practice selection is recorded
- **THEN** the practice-set commitment changes without consuming operational quota commitments or altering configured capacity

#### Scenario: Official report and practice view use the same cycle
- **WHEN** authorized users request an official report and a selected practice-set projection
- **THEN** the report excludes practice applicants and the practice view contains only the selected set under ordinary role/resource scope

#### Scenario: A genuine consultation session enables automatic assignment
- **WHEN** practice scoring/result preparation reaches a ready document
- **THEN** it does not add a fictional assignment or change the genuine session; practice requires an explicit permitted consultation handoff

### Requirement: Fixed authorized preview and confirmation
Preparation operations MUST use normal web/auth/CSRF, local/testing and fresh `demo.stage.control` plus current institution/cycle/owned-set scope. Clients MUST NOT supply arbitrary commands, classes, paths, database names or grant payloads. An expiring actor-bound preview MUST disclose exact creates/replacements/preservations and relevant prerequisites without executing case/session mutations. Confirmation MUST lock/recheck the exact snapshot and revision, atomically execute/audit the operation, and persist a replay-safe committed outcome.

#### Scenario: Guest, ordinary actor or production tries a mutation
- **WHEN** a caller lacks the current capability/scope or the environment is not local/testing
- **THEN** no preparation, time, reminder or retirement write runs

#### Scenario: Preview is cancelled
- **WHEN** an operator closes the confirmation without confirming
- **THEN** no case/session data changes and the selected reader activity remains unchanged

#### Scenario: Grant, material, set revision or ownership changes
- **WHEN** the operator confirms an expired/stale preview or one created by another actor
- **THEN** the request fails closed with denied/conflict feedback and no case/session side effects

#### Scenario: Confirmation is repeated
- **WHEN** the same valid confirmation identity is submitted again
- **THEN** the committed result is returned without duplicate applicants, sets, notifications or audit outcome

### Requirement: Fresh preparation and honest retirement
The default preparation operation MUST create a new bounded set of fictional initial cases with natural display names and secure assigned applicant credentials. Replacing an owned set MUST retire it and create a successor rather than erase historical failures or rewrite participants' outcomes. Cleanup MUST be labelled retirement and preserve records/audits/artifacts; it MUST NOT expose global database/private-storage reset. Retired sets MUST reject new time/reminder/preparation actions.

#### Scenario: Prepare a fresh scenario
- **WHEN** all required software/input prerequisites for that scenario hold and the operator confirms
- **THEN** only the defined starting cases are created and actual counts/states/handoff URLs are returned, not a blanket claim that research is ready

#### Scenario: Replace a consumed set
- **WHEN** the creator confirms replacement of their selected active set
- **THEN** a fresh successor is returned, the prior set is retired and historic outcomes/audit remain intact

#### Scenario: Retained practice sessions use the same room
- **WHEN** a fresh successor or independent set prepares its own exam starting session
- **THEN** retired/other-set occupancy does not consume its practice capacity, and the retained sessions remain unchanged

#### Scenario: Retire another actor's or unclassified data
- **WHEN** cleanup targets a foreign-owned set or rows with no set ownership
- **THEN** the operation is denied without changing those rows

### Requirement: Verified assigned handoffs and paired cases
Protected preparation MUST provide actual assigned-account/case/session links and checks for current permissions and institution/cycle/program/own/duty scope. It MUST NOT impersonate actors, guess changed staff passwords, grant staff handling authority, broaden roles, change real/unclassified accounts or restore revoked grants. Student inquiry preparation MUST use the registered practice inquiry boundary and permitted counterpart; a newly created owned applicant account MAY receive the existing OWN inquiry capability through the native demo-actor provisioning authority, only after identity/attempt/account/set verification. Ordinary login and later replay MUST NOT silently repair a revoked inquiry grant. Paired C5/D4 MUST use one case/thread and only the eligible Guidance and Program Head OR Dean parties; Registrar/private-clinical access and assumed three-party membership are prohibited.

#### Scenario: Operator prepares Student inquiry
- **WHEN** the fresh assigned applicant and allowed staff counterpart meet the inquiry registry/capability rules
- **THEN** the assigned inquiry path is usable through ordinary authentication, with no unrelated or real recipients substituted

#### Scenario: Owned applicant bootstrap and later revocation
- **WHEN** preparation provisions a genuinely new owned applicant account through native access-key authentication and inquiry marker creation
- **THEN** only its existing own inquiry capability is provisioned, no browser principal or staff/real/unclassified account is changed, and subsequent explicit grant revocation remains effective on login and operation replay

#### Scenario: Academic leader is not allowed on the case
- **WHEN** the selected case lacks current result/relationship/program scope or the leader lacks the required thread capability
- **THEN** paired preparation is blocked with its actual reason, no account impersonation or membership widening occurs

#### Scenario: Registrar has multiple task starting states
- **WHEN** Registrar preparation supplies correction and eligibility/handoff cases
- **THEN** the pending correction case is distinct where necessary from progressed records and only authorized handoff facts are exposed

### Requirement: Real prerequisite and paper boundaries
Checks MUST distinguish available, missing and unverified dependencies. Required institutional OMR/material bindings, permitted ordinary scoring and genuine stored match provenance MUST NOT be replaced by invented templates, fake engine results or an unrelated workflow. Physical printing/handover, model-performance and study approval MUST NOT be inferred from fixture creation. Preparation MUST expose the assigned actual document and ordinary print workflow where available, never generate a fake physical print/delivery receipt.

#### Scenario: Required material is absent
- **WHEN** an exam-dependent scenario has no eligible selected material binding
- **THEN** dependent confirmation is blocked before case/session writes and the UI links to the normal preparation workspace

#### Scenario: Multiple institutional booklet bindings are eligible
- **WHEN** an operator reviews an exam-dependent new or replacement set
- **THEN** an explicit eligible binding is required, the exact choice is rechecked on confirmation, existing set bindings stay frozen, and no authored asset is deactivated

#### Scenario: Document exists but paper has not been printed
- **WHEN** an assigned result document has no attributable current physical print evidence
- **THEN** preparation exposes its normal print path and reports the missing/unverified physical prerequisite without inserting a confirmed receipt

#### Scenario: Print confirmation is corrected
- **WHEN** native correction supersedes a physical print confirmation
- **THEN** preparation no longer treats the corrected receipt as confirmed printing and does not imply physical handover

#### Scenario: Match data has fallback provenance
- **WHEN** a research match task has no approved actual TabPFN result or exposes heuristic/fallback provenance
- **THEN** the task prerequisite remains missing/unverified and preparation does not execute or relabel a fake provider result

### Requirement: Separate scoped timeline and reminder operations
Time changes and reminder dispatch MUST require separate exact confirmations. Time changes MUST affect only the selected owned active practice session, not the system clock or automatic delivery. Reminder dispatch MUST support permitted 72h/24h/2h/1h windows through ordinary notification policy, eligibility, time-window, idempotency and after-commit delivery boundaries, restricted to the selected session's registered fictional recipients and safe local in-app/test-mail channels. The HTTP operation MUST NOT run the global reminder scanner or send to real/unclassified recipients. Status MUST reflect actual queued/delivered/failed/suppressed outcomes.

#### Scenario: Prepare a reminder window
- **WHEN** an authorized operator confirms a timing preset
- **THEN** only that practice session's supported timeline fields change and no reminder is dispatched

#### Scenario: Session policy disables the chosen offset
- **WHEN** the operator reviews or confirms a disallowed reminder window
- **THEN** dispatch is blocked/suppressed without overriding policy or producing delivery rows

#### Scenario: A foreign assignment or unsafe transport is encountered
- **WHEN** selected dispatch would include real/unclassified/other-set identities or external mail transport
- **THEN** it fails closed before dispatching messages

#### Scenario: A reminder is queued and replayed
- **WHEN** an eligible practice reminder is confirmed and its confirmation is repeated
- **THEN** delivery records are created once, status is queued until actual worker delivery evidence, and no claim of delivery is inferred from enqueueing

### Requirement: Purpose-specific friendly interfaces
The general demo MUST present Before/Steps/After, exactly one selected actor activity, bounded navigation and contextual protected preparation. Researcher controls MUST stay on separately authenticated/authorized preparation/facilitator surfaces. The approved participant reader and fixed role instruments MUST remain source-bound, neutral, read-only and free of preparation/state/credentials/item mapping even for operators. No questionnaire answers, observations, participant codes or personal session notes are collected or persisted.

#### Scenario: Reader changes demo workflow
- **WHEN** a reader chooses another workflow or navigates first/last activities
- **THEN** selection resets or stays bounded, and preparation does not implicitly run or mark the operation completed

#### Scenario: Operator uses the participant reader
- **WHEN** an operator opens `/demo/research`
- **THEN** the same neutral Before/Tasks/After content is shown with no preparation controls or private set data

#### Scenario: Researcher starts a new attempt
- **WHEN** a researcher prepares before presenting tasks or deliberately starts a fresh set between attempts
- **THEN** exact preparation impact is confirmed separately and prior failures/assistance are not silently erased or turned into successful/Neutral results

### Requirement: Software verification and truthful handoff
Implementation MUST retain focused regression evidence for preservation, duplicate-identity separation, actor/scope/environment/revocation, stale/replay, retirement/history, actual prerequisite/paper gates and safe delivery. It MUST exercise actual desktop/mobile/keyboard reading and confirmation cancellation without live fixture/reset/provider operations. The handoff MUST record default starting state, URLs, credentials/recreation references, source identities and unverified institutional/research/physical gates. Existing unrelated source/runtime errors MUST NOT be suppressed or repaired by this cut.

#### Scenario: Developer opens the preparation surface without institutional prerequisites
- **WHEN** the existing local operator signs in and opens preparation
- **THEN** the surface is clickable/readable with accurate blockers and no unrequested seed, reset or provider/device action executes
