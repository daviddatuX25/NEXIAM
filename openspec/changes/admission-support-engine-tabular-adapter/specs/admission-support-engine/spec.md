## ADDED Requirements

### Requirement: Benchmark sets MUST dynamically bind to active AptitudeArea definitions and store pairwise exemplars

`ImportAdmissionBenchmarkSet` MUST snapshot the active `AptitudeArea` definitions alongside academic GWA, SHS strand, optional core subject grades (`shs_math`, `shs_sci`, `shs_eng`), and 6 binary multi-hot RIASEC flags (`riasec_r`..`riasec_c`). Exemplars for admissible bands MUST store `target_class = 1` and sub-threshold negative anchors MUST store `target_class = 0` with non-empty interest flags to prevent target-proxy leakage.

#### Scenario: Importing a valid Studio benchmark package
- **WHEN** an authorized actor invokes `ImportAdmissionBenchmarkSet` with a valid `nexiam.range_benchmarks.v1` payload
- **THEN** a published `AdmissionBenchmarkSet` is persisted with dynamic feature mappings, synthesized pairwise exemplars (`target_class` 1 and 0), SHA-256 content hash, and an `admission_benchmark.imported` audit event

### Requirement: Benchmark activation MUST atomically supersede prior cycle activations

`ActivateAdmissionBenchmarkSet` MUST lock the target `AcademicCycle` and existing active `AdmissionBenchmarkActivation` rows, mark any prior active row with `superseded_at = now()`, create the new activation with incremented `sequence`, and support idempotent replay via `idempotency_key`.

#### Scenario: Activating a benchmark set supersedes the previous active set
- **WHEN** a second benchmark set is activated for the same academic cycle with a new idempotency key
- **THEN** the prior activation has a non-null `superseded_at`, the new activation has `superseded_at = null` and `sequence = 2`, and an `admission_benchmark.activated` audit event is recorded

### Requirement: TabFM Pairwise Provider MUST produce ranked 0–100 compatibility indices without mutating domain state

When an active benchmark set exists for an applicant's academic cycle and the applicant's exam result is ready, `TabFmPairwiseProvider` MUST evaluate the applicant's converted aptitude scores, GWA, strand, and available optional modalities against each program's exemplars, returning ranked **Benchmark Compatibility Indices (0–100)** and primary feature drivers without writing to `ProgramPool`, `ProgramSelection`, or `ConsultationDecision`.

#### Scenario: STEM applicant with high quantitative and logic scores evaluated by TabFM
- **WHEN** a result-ready STEM applicant with high `LOGIC` and `PROFILE_QUANT` scores is evaluated against the active ISPSC benchmark set
- **THEN** `TabFmPairwiseProvider` returns `status = 'evaluated'` with computing/engineering programs (`BSIT`, `BSCS`, `BSCE`) ranked above non-aligned programs, includes human-readable feature drivers, and leaves `ProgramPool` and `ProgramSelection` unchanged

#### Scenario: YuKee K-Means slot remains in formal standby until artifact is present
- **WHEN** `ConsultationAdmissionSupportQuery` projects the model slots without a verified `.joblib` artifact file
- **THEN** the `yu_kee` slot reports `status = 'standby'` with provenance noting it awaits the verified `.joblib` artifact package under GF-10 Path A
