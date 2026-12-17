## Why

The consultation workspace (`/consultation/applicants/{attempt}`) currently reserves two non-authoritative visualization slots (`yu_kee` and `deterministic_rule_based` / `tabfm_pairwise`) that render static empty states (`no_provider`). To complete the post-examination consultation decision-support subsystem under founder decisions D-010, D-048, D-093, and D-094, NEXIAM requires a modular **Admission Support Engine SPI** with its primary operational engine: **Card 1: TabFM Course Match Index** (`tabfm_pairwise`) backed by versioned, dynamic `AptitudeArea`-bound benchmark exemplars, while keeping **Card 2: YuKee Aptitude Archetype** (`yu_kee`) in a formal standby contract awaiting the verified `.joblib` artifact package under GF-10 Path A.

## What Changes

1. **CQRS Benchmark Schema (`admission_benchmark_sets`, `features`, `exemplars`, `values`, `activations`):**
   - Stores versioned, institution- and academic-cycle-scoped benchmark exemplar matrices dynamically bound to the active `AptitudeArea` catalog (`LOGIC`, `PROFILE_VERBAL`, `PROFILE_QUANT`, `SPATIAL`, `MEMORY`, `LANGUAGE`), GWA, SHS strand, optional DepEd core subject grades (`shs_math`, `shs_sci`, `shs_eng`), and 6 binary multi-hot Holland RIASEC flags (`riasec_r`..`riasec_c`).
   - Enforces pairwise classification target encoding (`target_class = 1` for admissible bands, `target_class = 0` for sub-threshold negative anchors with leak-free interest profiles).

2. **Pluggable Provider SPI (`App\AdmissionEngine`):**
   - Defines `AdmissionEngineProvider` interface, `AdmissionInputPayload`, `EngineEvaluationResult`, `ProgramCompatibilityItem`, and `AdmissionEngineRegistry`.
   - Implements **`TabFmPairwiseProvider` (`slot: 'tabfm_pairwise'`)**: evaluates applicant profiles against the active cycle benchmark set using pairwise Bayesian posterior compatibility estimation (supporting both in-process execution and the Python `tabpfn_worker.py` HTTP microservice) and outputs ranked **Benchmark Compatibility Indices (0–100)** with transparent feature driver attributions.
   - Implements **`YuKeeKMeansProvider` (`slot: 'yu_kee'`)**: formal standby adapter that reports `standby` until a verified `.joblib` artifact and manifest are present under GF-10 Path A.

3. **Domain Actions & Seeder:**
   - `ImportAdmissionBenchmarkSet`: validates and imports Benchmark Studio JSON exports (`nexiam.range_benchmarks.v1`), snapshots active `AptitudeArea` features, and records an immutable SHA-256 content hash and audit trail.
   - `ActivateAdmissionBenchmarkSet`: atomically activates a published benchmark set for an `AcademicCycle`, superseding any prior active set under row lock with idempotency protection.
   - `AdmissionBenchmarkSeeder`: seeds the default ISPSC Tagudin 10-program pairwise benchmark set so demo journeys render live compatibility rankings out of the box.

4. **Python TabPFN Pairwise Worker (`system/docker/inference/tabpfn_worker.py`):**
   - Standalone Python inference module and HTTP handler (`POST /inference/tabpfn`) that accepts `context_exemplars` and `query_rows`, executes pairwise TabPFN / Bayesian prior-data posterior inference without mutating the pinned OMR `server.py` hash, and returns calibrated 0–100 compatibility indices and feature drivers.

5. **Consultation Projection & UI (`ConsultationAdmissionSupportQuery` & `ApplicantAdmissionSupport.svelte`):**
   - Preserves `status = 'no_analysis'` when no benchmark set is activated for the cycle (keeping all existing E2 consultation workflow tests intact).
   - When an active benchmark set exists for the attempt's cycle and results are released, populates `analysis` and `models` with Card 1 (`TabFM Course Match Index` — ranked compatibility bars, driver badges, benchmark version provenance) and Card 2 (`YuKee / K-Means compatibility` — formal standby card).
   - Preserves strict human authority: zero automatic writes to `ProgramPool`, `ProgramSelection`, or `ConsultationDecision`.

## Capabilities

### New Capabilities
- `admission-support-engine`: Pluggable Admission Engine SPI, CQRS benchmark exemplar storage and activation actions, pairwise TabFM compatibility evaluation, and consultation analysis card rendering.

### Modified Capabilities
- None.
