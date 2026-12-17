## ADDED Requirements

### Requirement: Thin Kit and independent definitions
The system MUST keep Test Setup scoring definitions, intrinsic Booklet items/Sets/keys, physical Answer Sheets and norm packages independently owned. A Test Kit MUST be a thin configuration referencing one exact selected Test Setup version from the existing pool and only applicable material versions and explicit matching. It MUST NOT copy, redefine or independently evaluate client scoring/conversion rules. Existing staff preparation/editor surfaces MUST remain the entry points; Kit context MUST NOT grant component permissions or rewrite component content. Save/Lock/Edit MUST follow the version-and-verification capability without a second authoring workflow.

#### Scenario: Reuse a component without shared mutation
- **WHEN** two kit preparations select the same exact compiled Answer Sheet with different compatible Booklets
- **THEN** each saves its own explicit composition and changing either preparation does not alter the sheet, other preparation or a sealed version

### Requirement: Explicit conditional input and material requirements
The approved scoring definition/procedure and sealed composition MUST determine required inputs, allowed sources, units, bounds, precision, required metrics and applicable materials. The system MUST distinguish genuine no-paper scoring, paper-backed manual input, automated item recognition and mixed inputs. Manual/import route names, a null material ID, an intent flag and simple seating MUST NOT establish no-paper applicability.

#### Scenario: Lock a Setup-only Kit
- **WHEN** an authorized actor explicitly locks a complete approved no-paper Test Setup selection with its procedure and allowed manual/import contracts
- **THEN** one immutable numbered Kit version references that exact definition without invented Sheet/Booklet/Set/mapping/OMR receipt records or copied client scoring rules

#### Scenario: Paper entry is not no-paper
- **WHEN** staff manually enter raw results obtained from a paper assessment
- **THEN** the administration retains the actual applicable paper/form identity and approved procedure instead of borrowing the no-paper path

#### Scenario: Missing an applicable material
- **WHEN** an input requires keyed recognized answers but its exact sheet, Booklet/form/key or saved mapping is absent or incompatible
- **THEN** sealing for that configuration is rejected without losing the editable preparation

### Requirement: Conditional sealing preserves structural integrity
Sealing MUST validate exact institution/provenance/version ownership, applicable response coverage, key/option integrity, composition digest and current revisions atomically. Inapplicable fields MUST be null with explicit approved applicability, while required fields MUST be complete. Unknown applicability MUST block sealing/use; schema nullability MUST NOT become permission to omit required evidence.

#### Scenario: Reject foreign or stale selection
- **WHEN** a preparation contains another institution's component or a component/map revision changes before sealing
- **THEN** no sealed version or closed preparation is created and no component or prior evidence is mutated

#### Scenario: Repeated save and seal
- **WHEN** the same authorized sealing command is replayed with the same payload and identity
- **THEN** it returns the original sealed version, while a conflicting payload is rejected

### Requirement: One mixed-source raw-scoring authority
Manual, import and reviewed OMR inputs MUST use the same existing raw-result authority with exact administration/metric identity and permitted source. Accepted partial work MUST retain per-metric provenance; required missing values MUST remain distinct from zero. Derived metrics MUST use current dependencies. A missing automation prerequisite MUST block the dependent automated operation, not unrelated permitted measurements; finalization MUST still require the complete applicable result contract.

#### Scenario: Combine recognized answers and a manual measurement
- **WHEN** reviewed recognized subtest results and an approved manually recorded measurement are accepted for the same mixed administration
- **THEN** both retain their sources and exact revisions, a composite uses only those same-sitting current inputs, and incomplete required work cannot finalize

#### Scenario: Protect an existing recognized result
- **WHEN** manual/import input attempts to replace a current OMR-derived metric
- **THEN** existing authorized reasoned source-replacement rules apply and prior evidence/revisions remain immutable

### Requirement: Independent material preparation remains useful
Sheet save/compile MUST retain physical integrity without formal scoring ownership. Booklet save/finalize MUST retain intrinsic item/Set/key integrity without requiring a sheet. Compiler/finalization status MUST NOT independently authorize institutional assessment use.

#### Scenario: Prepare a Booklet independently
- **WHEN** authorized staff save, reopen and finalize complete intrinsic Booklet content and valid keys without a sheet/profile link
- **THEN** the Booklet remains usable for later exact kit composition without fake mappings or component activation

### Requirement: Draft incompleteness does not fabricate readiness
An authorized draft MUST permit saving incomplete selections with truthful issues when its supplied references satisfy ownership/permission integrity. Lock MUST require complete applicable approved configuration. Existing real client definitions and seeded conversion data MUST remain unchanged by Kit wrapping; unresolved input/material applicability MUST be named rather than inferred or silently repaired.

#### Scenario: Select an existing Setup with unresolved applicability
- **WHEN** staff select an existing client Setup whose required applicability declaration is incomplete
- **THEN** its exact selection can be saved as a draft with the precise issue, Lock remains blocked, and no migration/test invents declarations or changes its client rules to force readiness

### Requirement: Bounded versioned raw formulas and exact item scopes
The approved formula-scoring extension MUST support explicit same-version raw metric variables with bounded deterministic arithmetic and SUM, AVERAGE/AVG, MIN, MAX and ROUND. It MUST compile untrusted expressions server-side, reject unknown or unused attached variables and unsupported operations, retain explicit output precision, and use exact arithmetic with declared rounding. A keyed count MAY select an explicit nonempty subset of stable scored items belonging to its pinned subtest. Formula and item-scope semantics MUST be included in new immutable configuration identities without rewriting retained locked identities.

#### Scenario: Weighted and single-variable calculations
- **WHEN** authorized staff save a valid weighted or single-variable formula and reopen the draft
- **THEN** the exact expression, attached inputs and precision survive, and preview and accepted same-sitting inputs produce the same decimal result

#### Scenario: Invalid expression or foreign subset
- **WHEN** a formula uses an unchecked variable, unsupported function, cycle or divisor range including zero, or a subset includes a foreign, unscored or unknown item
- **THEN** the affected configuration is rejected with an actionable issue and existing versions and accepted results remain untouched

#### Scenario: Missing subset evidence
- **WHEN** only a whole-subtest total is available for a selected-item count
- **THEN** the system does not invent selected item correctness from that total; an independently permitted exact subset total or reviewed selected responses are required

#### Scenario: Decimal range and norm coverage
- **WHEN** a formula yields decimal or negative bounds
- **THEN** norm coverage follows its declared decimal grid and exact numeric comparisons, and generation cannot truncate bounds or silently produce an unbounded number of rows

### Requirement: Frozen advising calculation explanations
The authorized advising result detail MUST distinguish direct measurements from derived metrics, preserve metric and construct names separately, and explain the selected finalized calculation using its exact frozen component revisions and source lineage. Percentile rank MUST be presented as PR rather than percent correct. Later draft or current-revision changes MUST NOT alter historical explanations. Missing retained lineage and externally supplied converted-only results MUST remain explicit rather than receiving fabricated raw formulas.

#### Scenario: Composite result and later edits
- **WHEN** advising opens a finalized composite after a later draft or current component revision changes
- **THEN** it shows the original component values, formula and actual leaf sources from the selected finalized result, not the later values

#### Scenario: Converted-only result
- **WHEN** the selected result contains an authorized typed external final without internal raw lineage
- **THEN** advising shows the recorded converted result and does not invent a raw score, norm-table derivation or capture source

### Requirement: Approvable pure aptitude-final definition
The system MUST support a final-only definition using existing metrics with explicit `external_final` rule kind, six selected unique institutional aptitude construct bindings and required `percentile_rank` output contracts. This definition MUST be approvable with no subtests, items, raw bounds/rules/formulas/dependencies, norm tables or OMR materials. Acquisition MUST be explicitly manual/import, resources MUST be empty and OMR MUST be disallowed. Actual external source/authority, permitted-use and intake-procedure review MUST remain required; unrelated publisher/raw-method metadata MUST NOT be fabricated to satisfy approval. PR values MUST NOT be inferred from generic percentages. Existing raw-profile approval and its supported external-final entry alternative MUST remain unchanged.

#### Scenario: Approve a complete zero-subtest final definition
- **GIVEN** authorized staff select the six constructs, required PR contracts and actual reviewed external source/use/procedure references
- **WHEN** they save, reopen and approve the final-only definition
- **THEN** the exact external-final metrics persist without a dummy subtest, raw maximum, norm package or scanner evidence

#### Scenario: Reject mixed or incomplete final-only declarations
- **WHEN** a final-only definition has duplicate/missing construct bindings, a non-PR output, raw/formula/item inputs, a paper resource or OMR acquisition
- **THEN** approval is rejected with a precise editable issue rather than silently changing the declared assessment kind

#### Scenario: Preserve ordinary raw definitions
- **GIVEN** an existing item-count, raw-sum/formula or recorded-measure definition
- **WHEN** it is edited or used through its existing workflow
- **THEN** its real subtests/raw rules, material and norm requirements remain enforced and zero-subtest approval is not globally enabled

### Requirement: Final-only authoring and Kit wrapping do not create norms
Both existing Setup editors and their standalone/Kit-bound save/query/receipt contracts MUST support final-only definitions without creating/selecting an empty Norm Package or requiring norm IDs in an operation result. Exact Kit Save/Lock/Activate MUST wrap the approved final definition without invented material/map/receipt rows; readiness MUST evaluate the applicable final operation rather than default OMR eligibility. Existing raw/norm authoring behavior MUST remain unchanged.

#### Scenario: Save and lock through either existing editor
- **WHEN** authorized staff save/reopen a final-only definition through either existing editor and lock its exact Kit selection
- **THEN** saved identity/source/construct/scale values agree, a norm is genuinely absent, the Kit can reach applicable activation readiness without rehearsal, and material cards truthfully show not required

#### Scenario: A raw draft already contains work
- **WHEN** staff request a final-only definition while an existing raw draft contains subtests/formulas/norm selections
- **THEN** no populated draft content is silently deleted or reclassified; an explicit new-definition or existing reviewed successor/clear operation is required
