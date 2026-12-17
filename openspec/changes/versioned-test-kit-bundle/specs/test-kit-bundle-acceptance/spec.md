## ADDED Requirements

### Requirement: OMR Test accepts the exact assembled kit
The hub OMR Test MUST accept a specifically selected immutable candidate version and its frozen canonical manifest; it MUST NOT be treated as Studio Verification & Test, generic scanner health, instrument approval, physical qualification, norm validation, or production scoring. Rehearsal MUST be permitted before kit activation. The diagnostic adapter MUST NOT create production claims, adopt production captures, write production scores, activate a kit or satisfy physical qualification.

#### Scenario: Start rehearsal for inactive candidate
- **WHEN** an authorized actor starts OMR Test for a current candidate version
- **THEN** the run pins the candidate manifest and exact profile/scoring/evidence protocol without requiring an Active kit

Protocol/plan schema and hash are bound to the frozen diagnostic run and its receipt; they are not part of the immutable material manifest. A protocol-only upgrade requires reacceptance under the new protocol but does not change material identity or require a successor kit.

#### Scenario: Keep component verification distinct
- **WHEN** a sheet's Studio Verification & Test passes
- **THEN** the system treats it only as component verification and requires separate OMR Test bundle acceptance

#### Scenario: Diagnostic completion has no production side effect
- **WHEN** a diagnostic acceptance run completes, passes or fails
- **THEN** it writes diagnostic evidence only and does not create production claims, adoption, score, activation or qualification

### Requirement: Acceptance proves independent response and raw-score truth
A bundle acceptance receipt MUST be based on comparison of recognized responses with independent known response truth and evaluation of those recognized responses through the same pure raw-scoring kernel used by production against independently established expected raw outputs. The test vector MUST represent known incorrect and blank responses, applicable required pages/items, exact item identities, practice exclusions, repeated local item numbers and supported required metrics. A correctly recognized wrong or blank answer MAY pass when its expected raw result is correct. Missing, ambiguous, unresolved or unsupported required evidence MUST block acceptance; recognition agreement alone or key-perfect comparison alone MUST NOT constitute raw-score proof.

#### Scenario: Correct response and raw output agree
- **WHEN** reviewed recognition matches an independently known response vector and production-kernel output matches independently worked expected raw metrics
- **THEN** the response and raw checks pass for the exact tested manifest

#### Scenario: Wrong and blank responses are correctly scored
- **WHEN** known incorrect and blank responses are recognized correctly and the raw evaluator returns their independently expected zero contribution
- **THEN** acceptance may pass those checks rather than treating a non-key answer as recognition failure

#### Scenario: Missing required mapped evidence
- **WHEN** a required page, item, mapped response, independent expected vector or supported required measure is missing, stale, ambiguous or unresolved
- **THEN** the system records a failed/incomplete check and does not issue a passing receipt

#### Scenario: Unsupported scoring rule
- **WHEN** the pinned profile requires an unimplemented or unverified scoring rule
- **THEN** the acceptance run is blocked with a bounded reason and does not coerce or approximate the expected score

A receipt MUST bind the material manifest hash, protocol/plan schema and hash, scoring/worker identities, run revision and exact selected evidence revision vector. Protocol identity is pinned to the frozen diagnostic run and receipt, not included in immutable material identity. A protocol change makes prior receipts ineligible under the new protocol until a new run and valid receipt are recorded and selected; it does not require a successor kit. Proof MUST NOT be incorporated into the material hash it certifies. Any change to materials, map, key, profile/rule, selected evidence or worker identity MUST make prior acceptance ineligible until a new valid receipt is recorded and selected. A succeeded or completed diagnostic status alone MUST never be interpreted as acceptance.

#### Scenario: Change a mapped item after passing receipt
- **WHEN** a material or item mapping changes after an acceptance receipt passes
- **THEN** the old receipt remains immutable history but cannot satisfy current activation eligibility

#### Scenario: Reaccept after protocol-only change
- **WHEN** the acceptance protocol changes while all kit materials and their manifest remain unchanged
- **THEN** the prior receipt remains immutable but is ineligible under the new protocol, and a new run/receipt under that protocol restores acceptance eligibility without changing the manifest or creating a successor kit
#### Scenario: Completed run has failed comparison
- **WHEN** a diagnostic run is completed with comparison_passed false or missing required raw checks
- **THEN** it remains a completed diagnostic record but is not selectable as passing acceptance

#### Scenario: Material manifest does not self-certify
- **WHEN** the acceptance receipt is appended
- **THEN** its receipt identity and outcome are excluded from the manifest hash it certifies

### Requirement: QR-disabled pages have immutable diagnostic evidence linkage
The QR-disabled path MUST associate each pending page with the diagnostic run through an immutable server-side linkage to the pending set, page, selected attempt/input asset, evidence hash/revision and mapped diagnostic item evidence. It MUST NOT treat pending-page identifiers as diagnostic item identifiers. Retake MUST append a new attempt, supersede the selected prior page attempt, advance the relevant revision and invalidate dependent reviews/comparisons/readiness without deleting history. Idempotency and audit MUST bind the exact selected page attempt; stale callbacks MUST NOT become current evidence.

#### Scenario: Link a QR-disabled page to the run
- **WHEN** a QR-disabled page is accepted for candidate rehearsal
- **THEN** the server records a run-scoped immutable page-to-capture/item association with exact asset hash and evidence revision

#### Scenario: Retake supersedes earlier page evidence
- **WHEN** staff submit a valid retake for a page in the same diagnostic rehearsal
- **THEN** the new attempt becomes the selected page attempt, prior evidence remains append-only history, and derived dependent review/comparison/readiness is invalidated

#### Scenario: Reject stale page callback
- **WHEN** an asynchronous callback references a superseded attempt or obsolete run revision
- **THEN** it is rejected and cannot alter selected evidence or create a current passing receipt

#### Scenario: Prevent diagnostic-to-production adoption
- **WHEN** the linked diagnostic page evidence is projected or processed
- **THEN** it remains isolated from production claim, adoption, score, activation and physical qualification namespaces

### Requirement: Acceptance receipts are append-only and selected explicitly
Each acceptance attempt MUST append an immutable passed or failed receipt with bounded check outcomes and exact evidence references. Failed evidence MUST remain distinguishable from command/transport failure. Only an explicitly selected current passed receipt for the exact kit version and manifest MAY be used for activation; activation MUST freshly recheck receipt freshness and all other gates. Exact idempotent replay MUST resolve to the same receipt; conflicting payloads MUST be rejected.

#### Scenario: Record a failed acceptance attempt
- **WHEN** a valid acceptance command evaluates and one or more required checks fail
- **THEN** the system appends a failed acceptance receipt with redacted bounded reasons and retains prior receipts

#### Scenario: Select an exact current passing receipt
- **WHEN** an authorized actor selects a passing receipt whose pins still match the candidate
- **THEN** the candidate identifies that receipt as its selected acceptance evidence without changing material identity

#### Scenario: Reject a stale or mismatched receipt
- **WHEN** a receipt belongs to another version, manifest, protocol/evidence revision or has failed checks
- **THEN** activation eligibility rejects it even if the diagnostic run completed successfully

### Requirement: Acceptance displays honest states without redesigning the workbench
The system MUST retain the current OMR camera/review workbench layout and execution-kind distinction. Hub OMR Test MUST identify its purpose as bundle acceptance and show the exact selected kit version. It MUST provide loading, capture, processing, review, correction/retake, dirty-navigation, offline/error/retry, failed-check, stale-conflict, passed-software-with-hold and return-navigation states. Studio verification stage identity and persistence MUST remain unchanged.

#### Scenario: Enter bundle acceptance
- **WHEN** staff open OMR Test from a selected kit candidate
- **THEN** the existing workbench opens with exact kit/version context and a clear bundle-acceptance label, without reindexing Studio stages

#### Scenario: Acceptance passes but operational gate is held
- **WHEN** software checks pass but source or physical qualification remains unavailable
- **THEN** the UI reports software acceptance as passed and independently reports the source/physical hold without a qualified/ready badge
