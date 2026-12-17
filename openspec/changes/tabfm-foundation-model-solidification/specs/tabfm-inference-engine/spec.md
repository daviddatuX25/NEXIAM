## ADDED Requirements

### Requirement: Isolated TabFM inference service
The system MUST run TabFM inference in a dedicated service isolated from the OMR worker and its pinned image, source, and qualification artifacts.

#### Scenario: Approved TabFM service runs beside OMR
- **GIVEN** the exact TabFM model artifact and license have been approved and the service is configured with that pinned identity
- **WHEN** the Compose environment starts and the TabFM service passes its real-inference readiness check
- **THEN** TabFM requests are handled by the dedicated inference service
- **AND** the OMR worker image, source, and qualification artifacts remain unchanged

### Requirement: Approved and pinned model identity
The system MUST NOT report model readiness or successful inference unless it uses an externally approved, exactly identified model release and checkpoint with confirmed provenance and license/distribution permission.

#### Scenario: Required model approval or artifact is absent
- **GIVEN** the release, checkpoint, provenance, or license approval is missing or does not match the deployed configuration
- **WHEN** the TabFM worker starts or receives an inference request
- **THEN** the worker remains not ready or returns an unavailable result
- **AND** it returns no recommendation score
- **AND** it does not select an unpinned or substitute model

### Requirement: Readiness proves an actual inference
The TabFM service MUST report ready only after the approved checkpoint is loaded and a real forward pass succeeds using a fixed, non-applicant readiness fixture. Object construction alone MUST NOT establish readiness.

#### Scenario: Classifier object exists but inference is not proven
- **GIVEN** the worker can construct a model object but has not completed its readiness forward pass
- **WHEN** a health/readiness check is requested
- **THEN** the service reports not ready

#### Scenario: Readiness inference succeeds
- **GIVEN** the configured approved checkpoint is loaded
- **WHEN** the fixed readiness fixture completes a valid forward pass
- **THEN** the service may report ready for requests using that same pinned model identity

### Requirement: Neural-only inference with no score fallback
The system MUST produce TabFM recommendations only from a successful run of the approved neural model. On missing artifacts, service failure, timeout, invalid model output, or inference exception, the system MUST return an unavailable result with an empty recommendation list and MUST NOT return heuristic, kernel, cached, or synthetic fallback scores.

#### Scenario: Inference service is unavailable
- **GIVEN** a counselor requests TabFM results while the service is unreachable or the neural inference fails
- **WHEN** the provider handles the failure
- **THEN** the result has `status = unavailable`
- **AND** the recommendation list is empty
- **AND** no fallback score or fallback-backend provenance is returned
- **AND** the ordinary manual consultation workflow remains available

### Requirement: Pairwise compatibility and bounded CMI semantics
The system MUST evaluate applicant-program compatibility as a binary in-context comparison. Program/course identifiers MUST be comparison context rather than multiclass output classes. Any returned CMI MUST be a value on a 0–100 compatibility-index scale, not an admission probability, cutoff determination, or guarantee.

#### Scenario: Successful applicant-program evaluation
- **GIVEN** an eligible applicant profile, an active benchmark context, and a successful run of the approved neural model
- **WHEN** the TabFM provider evaluates one program context
- **THEN** the response represents binary applicant-program compatibility
- **AND** any CMI is labeled and persisted as a 0–100 compatibility index
- **AND** the response does not describe CMI as admission probability or guaranteed success

### Requirement: Required applicant strand without universal alignment gate
The evaluated applicant profile MUST include the required Senior High School strand indicator as a feature. The system MUST NOT require the applicant's strand to match a program's preferred strand as a universal condition for evaluating compatibility.

#### Scenario: Applicant strand differs from program preference
- **GIVEN** an applicant has a recorded strand that differs from a program's preferred strand
- **WHEN** the program's compatibility is evaluated
- **THEN** the strand remains an input feature
- **AND** the mismatch alone does not block evaluation or create an automatic cross-strand tier

#### Scenario: Required applicant strand is absent
- **GIVEN** the applicant profile has no recorded Senior High School strand
- **WHEN** a TabFM evaluation is requested
- **THEN** the system does not invent or default a strand value
- **AND** it does not return a compatibility recommendation unless the approved input contract explicitly defines and verifies how that missing required field is handled

### Requirement: Preserve dynamic benchmark fields and options
The system MUST preserve declared dynamic benchmark field definitions, option tokens, and values across authoring, persistence, inference requests, snapshots, and consultation projections. It MUST NOT silently discard or replace them with a fixed field whitelist.

#### Scenario: Dynamic option values round-trip through inference
- **GIVEN** a benchmark contains a dynamic field with declared option tokens
- **WHEN** that benchmark is saved, used for inference, and projected to the consultation workspace
- **THEN** the field definition and its option tokens remain unchanged at each boundary

### Requirement: Honest missing-evidence handling
The system MUST preserve absent applicant evidence as missing rather than coercing it to zero or inventing a value. The system MUST NOT claim that missingness has no effect on model output unless that behavior is verified for the exact approved model and feature contract.

#### Scenario: Optional grade is absent
- **GIVEN** one or more optional grade fields are unrecorded
- **WHEN** a profile is prepared for the approved model
- **THEN** the input remains missing according to that model's verified input contract, or the evaluation returns unavailable if the model cannot accept it
- **AND** no zero value, synthetic score, or guarantee of “no penalty” is introduced

### Requirement: Three-anchor common-range interpolation only
The common benchmark range MUST interpolate only the Cutoff, Regular, and Honors anchors. It MUST NOT automatically create Tier 4, Tier 5, a five-tier ladder, or other additional benchmark profiles. Existing dynamic benchmark fields and options MUST remain unchanged by range interpolation.

#### Scenario: Common range is adjusted
- **GIVEN** an authorized program owner edits the common range
- **WHEN** the system derives the range values
- **THEN** only the three named anchors are interpolated
- **AND** no Tier 4, Tier 5, or other profile is generated automatically
- **AND** dynamic fields and their options remain intact

### Requirement: Program-scoped benchmark ownership, publication, and separate activation

The system MUST preserve Dean/Program Head ownership and program-scoped authoring/editing for the programs under their authority. Only Guidance/designated TA may publish. Saving or publishing MUST NOT activate a benchmark implicitly. Activation MUST remain a separate, explicitly authorized and audited action under the existing capability policy.

#### Scenario: Guidance or designated TA publishes a benchmark
- **GIVEN** a Guidance or designated TA actor is authorized to publish the selected program's benchmark
- **WHEN** they publish that program's benchmark
- **THEN** publication is recorded for that program
- **AND** the benchmark remains inactive until the separately authorized activation action occurs

#### Scenario: Program Head attempts to edit an unowned program
- **GIVEN** a Program Head is authorized only for their governed program
- **WHEN** they attempt to view or mutate another program's benchmark
- **THEN** the system denies the out-of-scope action without exposing or changing that benchmark

### Requirement: Human consultation retains decision authority
TabFM inference MUST NOT write admission outcomes, applicant-program selection, or advised-pool placement. Guidance staff MUST retain the applicable human consultation decision path, and the model result MUST remain advisory.

#### Scenario: Counselor views successful inference
- **GIVEN** an approved model returns a compatibility result
- **WHEN** the result is shown in consultation
- **THEN** the result is presented as advisory compatibility information
- **AND** no admission, selection, or advised-pool state is changed by the inference request

### Requirement: Truthful consultation and benchmark UI states
The consultation and benchmark interfaces MUST distinguish successful neural inference, unavailable inference, and benchmark lifecycle states without fabricated results or unsupported claims. Missing evidence MUST be represented as missing, not as an assurance that it cannot affect the score.

#### Scenario: Consultation model is unavailable
- **GIVEN** the TabFM service returns unavailable
- **WHEN** the consultation workspace renders the result
- **THEN** it shows an unavailable state without a CMI, rank, driver, or substitute score
- **AND** it leaves the manual consultation workflow available

#### Scenario: Benchmark publication is separate from activation in the UI
- **GIVEN** a program benchmark has been published but not activated
- **WHEN** the authorized owner views its lifecycle state
- **THEN** the interface identifies it as published and inactive
- **AND** it does not present it as the active inference benchmark

#### Scenario: Evaluated result visualizes an honestly scaled test-subject radar
- **GIVEN** a successful neural evaluation or applicable frozen result
- **AND** exact subject-source bindings and compatible pinned student/benchmark percentile scale evidence exist for all six axes
- **WHEN** the consultation workspace renders the evaluated result
- **THEN** it displays a visual hexagon comparing recorded applicant test-subject scores with the candidate program's Cutoff (tier 3), Regular (tier 2), and Honors (tier 1) benchmark anchors from the same evaluation/result
- **AND** the axes use exact labels/source keys: Logic/`LOGIC`, Verbal/`PROFILE_VERBAL`, Numerical/`PROFILE_QUANT`, Spatial/`SPATIAL`, Memory/`MEMORY`, Language/`LANGUAGE`
- **AND** it provides friendly student/tier legends and an accessible table containing the exact plotted values
- **AND** it does not relabel subjects as clinical/psychological constructs such as "Perceptual" or "Manual Dexterity"

#### Scenario: Values render without reinterpretation
- **GIVEN** compatible pinned scale and exact source bindings exist, including a recorded zero, fractional values, and missing values
- **WHEN** the comparison renders
- **THEN** zero remains zero, fractional values remain exact, and missing values remain null
- **AND** no value is rounded, clamped, coerced, or imputed
- **AND** incomplete series are not closed with fabricated polygon points

### Requirement: Honest scale and source binding for radar comparison
The radar comparison MUST use applicant values from typed `percentile_scale` values on an `AssessmentResultSet` and benchmark values with exact `aptitude_area_id`/source-code bindings and explicit pinned `percentile` or `percentile_rank` scale evidence compatible with the applicant scale. The system MUST NOT infer compatibility from a numeric range, legacy `ScoreRecord`, `AptitudeArea` label/code alone, or an unpinned/guessed norm; it MUST NOT alias subject keys or silently map one subject to another. Values MUST be displayed without rounding, clamping, coercion, or imputation. Missing values MUST remain null, and incomplete series MUST NOT be drawn as fabricated closed polygons.

#### Scenario: Required radar source or compatible scale evidence is absent
- **GIVEN** the neural result is otherwise successful/current but one or more radar subject values, exact source bindings, or compatible pinned percentile-scale evidence is absent or ambiguous
- **WHEN** the consultation workspace renders the result
- **THEN** the neural result and its applicability are not invalidated or rewritten
- **AND** the radar comparison is unavailable/partial rather than using guessed mappings, scale, norms, or a fabricated polygon

#### Scenario: Frozen result predates the radar source/scale contract
- **GIVEN** an otherwise applicable frozen neural result has no recorded radar source/scale contract
- **WHEN** the consultation workspace renders the result
- **THEN** it preserves the frozen result, provenance, currentness, and CMI under their existing rules
- **AND** it suppresses only the radar comparison without backfill, reevaluation, or invalidation

### Requirement: Successful inference provenance
A successful TabFM result MUST record that it came from the approved neural inference path and identify the exact configured model/checkpoint provenance. Unavailable or failed results MUST NOT be labeled as successful neural inference.

#### Scenario: Successful result records approved identity
- **GIVEN** the approved model completes a valid applicant-program inference
- **WHEN** the result and its snapshot are persisted or projected
- **THEN** provenance identifies the successful neural backend and exact approved model/checkpoint identity
- **AND** only values actually established by configuration and execution are recorded

### Requirement: Snapshot applicability and recorded history

The system MUST capture the current assessment context ID and input digest only when creating new snapshots; it MUST NOT invent or backfill IDs or currentness data into legacy snapshots. A snapshot is current-applicable only when the current assessment is ready, its captured assessment context ID matches the selected current assessment context, its captured input digest matches current applicant evidence, and its stored backend provenance identifies the neural backend.

An applicable frozen neural result MUST be explicitly recorded as `current_applicable = true` and MAY be presented as current human advice; applicability does not imply that the result is recalculated when unrelated benchmark context changes. A stale or legacy snapshot MUST remain in its original recorded history, be explicitly historical-only with `current_applicable = false`, and MUST NOT enter current radar/rank projections, trigger automatic evaluation or inference, alter/delete/backfill snapshot or applicant evidence, mutate assessment/advice/pool/admission state, or expose a modal/advice callback. Reading history MUST NOT rewrite historical result state; the sole permitted read-side database effect is the existing mandatory, append-only, data-minimized GF-21 protected-view access audit, recorded quietly with no extra UI or interaction. Existing authorization, privacy scope, and fail-closed audit behavior remain unchanged.

#### Scenario: New snapshot is applicable to the selected current assessment
- **GIVEN** a newly created snapshot records the selected assessment context ID, current input digest, and neural backend
- **AND** the current assessment is ready and those captured values match the selected current assessment and current applicant evidence
- **WHEN** consultation results are read
- **THEN** the frozen neural result is explicitly marked `current_applicable = true`
- **AND** it may be used as current human advice without recalculating the frozen result

#### Scenario: Assessment context changes after a retake
- **GIVEN** a snapshot belongs to an earlier or different assessment context (including the ScenarioDeltaH2 stale-source case), has a mismatched input digest, or lacks a captured context ID
- **WHEN** consultation results are read
- **THEN** it remains in its original recorded history and is marked `current_applicable = false`
- **AND** no data from a later retake is borrowed to replace or repair the stale source record
- **AND** it is excluded from current radar/rank projections and shown only in explicit recorded history
- **AND** the history entry has no modal/advice callback
- **AND** reading history does not evaluate, infer, delete, backfill, or mutate snapshot/result/applicant/admission state; only the existing mandatory append-only protected-view access audit may be recorded, quietly and without extra UI

#### Scenario: Assessment is not ready or stored backend is not neural
- **GIVEN** the current assessment is not ready or a snapshot does not record the neural backend
- **WHEN** consultation results are read
- **THEN** the snapshot is not current-applicable, regardless of matching IDs or digests
- **AND** it is not presented as current advice or included in current radar/rank projections

#### Scenario: Benchmark context changes while assessment input remains current
- **GIVEN** a frozen neural result was recorded for the same current input digest and selected assessment context
- **AND** the programme benchmark context later changes
- **WHEN** consultation results are read
- **THEN** the original frozen result may remain current-applicable with its original source/context recorded
- **AND** benchmark changes do not retake, overwrite, or silently recalculate that result
