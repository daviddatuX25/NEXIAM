## ADDED Requirements

### Requirement: Save edits drafts and Lock creates numbered versions
Save MUST update the current editable Kit draft and its concurrency revision without creating a numbered locked version. Explicit Lock MUST atomically create one numbered immutable configuration with exact applicable selections and mapping, close/link its draft and record required audit/replay state. Editing a locked version MUST open or reuse the next editable draft without changing the locked version. Internal saved-vector/map generation keys MUST NOT become independently managed staff authoring stages. Operational material, question/key/form, mapping or raw-rule changes MUST use applicable component/Kit successors; retained administrations/evidence/results/documents MUST keep their original pins.

#### Scenario: Repeated Save then Lock
- **WHEN** authorized staff save several draft changes and then explicitly Lock the acknowledged draft
- **THEN** Saves create zero locked editions and Lock creates one numbered edition; exact authorized replay returns that same edition and a stale/conflicting command cannot create a duplicate

#### Scenario: Correct a sealed key
- **WHEN** an answer key used by a sealed kit must change
- **THEN** staff use a successor Booklet/form and kit; the old version and its existing sittings/results do not change, and prior OMR acceptance cannot qualify the successor

#### Scenario: Edit then save unchanged selections
- **WHEN** staff edit a locked version, save the copied selections without material changes and Lock the next draft
- **THEN** the saved exact vector and applicable explicit mapping remain available, the next numbered version is created once, and neither the prior locked version nor its accepted evidence/results is modified

### Requirement: Norm and protocol changes have distinct consequences
A norm-only change MUST create a norm successor and require validated explicit conversion selection without altering raw observations, material identity or requiring a scanner dry run. A protocol/plan currency change with unchanged materials MUST permit fresh acceptance of the same immutable kit. Post-finalization corrections MUST remain subject to existing D-043 authority rather than automatic recomputation or release.

#### Scenario: Replace a conversion table
- **WHEN** an approved new norm table is selected for an eligible unfinalized conversion
- **THEN** the conversion pins the new norm/raw revisions, earlier conversions remain historical and no sheet/key/kit successor or OMR rerun is required solely by that norm change

#### Scenario: Upgrade acceptance protocol only
- **WHEN** the current protocol changes without a material/composition change
- **THEN** old evidence remains history but cannot satisfy current verification until reacceptance under the current protocol, without changing material hashes

### Requirement: Renew proof without rewriting a used administration
An unchanged Candidate, Active or legitimately pinned Retired kit MUST support authorized reacceptance under current protocol/worker requirements without reactivation, material changes or permission for new retired use. Subsequent permitted automated operations MUST record the exact renewed passing receipt in their own immutable operation/run evidence, alongside the unchanged kit/manifest/administration identity. Original binding receipts, previous operation evidence and accepted inputs MUST NOT be replaced or restamped. Current proof MUST NOT override revocation, source/physical holds or require superseding a used administration merely to renew proof.

#### Scenario: Resume a partially processed sitting after proof renewal
- **WHEN** an already-used administration is held because its protocol/worker proof became stale and a complete current run accepts the same unchanged composition
- **THEN** a permitted continuation records the renewed exact receipt for that operation while original binding/input/evidence history remains unchanged, and a revoked or improperly unbound retired use remains denied

### Requirement: One exact composition for preview, diagnostics and scoring
All kit-bound preview, plan freezing, diagnostic comparison, receipt generation, applicant-bound material use and production-scoring callers MUST resolve the saved/sealed exact composition. Physical-only unassigned stock preparation and quarantined pre-identity intake MUST retain their exact physical context without inferring a formal mapping or authorizing production use. The mapper MUST NOT reconstruct missing mappings from equal counts, names, global/local ordinal positions, old sheet-owned maps or fabricated component/owner IDs. Transport positions MUST remain physical addresses resolved through the frozen mapping when bound, not formal identity guesses.

#### Scenario: Equal counts with different mapping
- **WHEN** a saved kit mapping intentionally associates nonordinal physical locations and Booklet/formal items
- **THEN** preview, acceptance and production use those exact associations; omitting the map is rejected rather than reconstructing a plausible order

#### Scenario: Opaque response token
- **WHEN** a mapped option is the literal token A-B
- **THEN** recognition, preview and evaluation preserve it as one token without splitting or substituting defaults

### Requirement: Complete independent OMR acceptance
A current automated-scoring verification MUST require one complete passing acceptance run for the exact applicable composition and supported required modes/pages/Sets, with known responses, independently established expected raw outputs, matching production kernel/worker/protocol identities and complete selected reviewed evidence. Receipt creation/selection, operational checks and status projections MUST use the same canonical current-evidence and protocol/plan identity authorities.

#### Scenario: Correctly read wrong and blank answers
- **WHEN** a complete run recognizes independently known wrong and blank responses and returns their independently expected raw contributions
- **THEN** those cases can pass; matching the answer key alone or a single scanned page cannot establish acceptance

#### Scenario: Retake or stale evidence
- **WHEN** a selected page attempt/review, run revision, required protocol or worker context changes
- **THEN** old receipts remain immutable but all current projections and dependent automated commands consistently reject their use until complete current evidence is accepted

### Requirement: Verification is earned and independent of lifecycle
Automated-scoring verification MUST be read-only derived current software evidence, not preparation intent, an arbitrary passed row, percentage or lifecycle label. Candidate rehearsal MUST remain possible without Active status. A scoring-only kit MUST NOT require or claim OMR verification. Applicable institutional source/rights/physical holds MUST remain independently visible and enforced at their dependent operation.

#### Scenario: Intent without evidence
- **WHEN** a paper preparation is configured but lacks complete current acceptance
- **THEN** it cannot display earned automated verification even if intent is true, an old receipt says passed or the lifecycle is Active

#### Scenario: Software pass with institutional hold
- **WHEN** complete current software acceptance passes but applicable institutional evidence is missing
- **THEN** software verification and the independent use hold are both reported truthfully without a claim of institutional qualification
