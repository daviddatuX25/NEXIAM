## Context

Under founder decisions D-010, D-048, D-093, and D-094 ("Models advise — humans decide"), the Admission Support Engine is a non-authoritative analytical subsystem embedded inside the counselor's consultation workspace (`/consultation/applicants/{attempt}`). It must never write domain decisions or blend multiple models into an opaque score. Furthermore, `OmrPhysicalCorpusRunner` pins the SHA-256 hash of `system/docker/inference/server.py`, so any Python tabular inference worker must reside in a separate module (`system/docker/inference/tabpfn_worker.py`).

## Goals / Non-Goals

**Goals:**
- Provide a normalized, cycle-versioned database schema for storing pairwise benchmark exemplars bound dynamically to the 6 `AptitudeArea` sub-tests, GWA, SHS strand, optional subject grades, and 6 binary RIASEC flags.
- Implement the `AdmissionEngineProvider` SPI with `TabFmPairwiseProvider` (Card 1: TabFM Course Match Index) and `YuKeeKMeansProvider` (Card 2: YuKee Standby Slot).
- Support both in-process pairwise Bayesian kernel evaluation and HTTP sidecar dispatch (`POST /inference/tabpfn` via `tabpfn_worker.py`).
- Preserve existing E2 test behavior when no benchmark set is activated for an academic cycle (`analysis.status === 'no_analysis'`), while projecting full ranked compatibility indices when a benchmark set is active.
- Render interactive, accessible ranked compatibility bars and driver pills in `ApplicantAdmissionSupport.svelte`.

**Non-Goals:**
- Building a separate standalone rules engine card (dropped by founder direction in favor of focusing 100% on TabFM in Card 1 and YuKee standby in Card 2).
- Auto-selecting or mutating `ProgramPool` or `ProgramSelection` from model outputs.
- Modifying `system/docker/inference/server.py` (which is hash-pinned by OMR qualification).

## Decisions

1. **Dynamic `AptitudeArea` Feature Binding:**
   Benchmark sets snapshot the active `AptitudeArea` rows (`LOGIC`, `PROFILE_VERBAL`, `PROFILE_QUANT`, `SPATIAL`, `MEMORY`, `LANGUAGE`) into `admission_benchmark_features` alongside `gwa`, `shs_strand`, `shs_math`, `shs_sci`, `shs_eng`, and `riasec_r`..`riasec_c`. Exemplar cells are stored in `admission_benchmark_exemplar_values`.

2. **Pairwise Formulation & Leak-Free Negative Anchors:**
   Each benchmark exemplar belongs to a specific `Program` and carries `target_class = 1` (Tiers 1–3: Honors, Regular, Minimum Cutoff) or `target_class = 0` (Tier 4: Below Cutoff). Negative anchors retain realistic non-aligned RIASEC flags so all-zero interest vectors never become a proxy shortcut for `target_class = 0`.

3. **Dual-Mode TabFM Execution (`in_process` + `http`):**
   `TabFmPairwiseProvider` supports `config('admission_engine.tabfm.driver')` set to `'in_process'` (default deterministic pairwise Bayesian kernel density posterior over the active benchmark set's exemplars) or `'http'` (dispatching the context matrix and query rows to `tabpfn_worker.py` at `/inference/tabpfn`). Both modes share the exact same input/output schema and produce calibrated 0–100 Benchmark Compatibility Indices and feature driver explanations.

4. **Non-Breaking Consultation Query Contract:**
   In `ConsultationAdmissionSupportQuery::for(AdmissionAttempt $attempt)`, if no active `AdmissionBenchmarkActivation` exists for `$attempt->academic_cycle_id` (or results are not yet ready), the query returns the exact legacy `no_analysis` / `no_provider` structure so existing E2 workflow tests remain green without modification. When an active benchmark set exists and the attempt is result-ready, `analysis.status` becomes `'evaluated'` and `models` projects the populated `tabfm_pairwise` and `yu_kee` slots.

## Risks / Trade-offs

- *Missing optional modalities (SHS subject grades or RIASEC flags) on an applicant:* Mitigated by native missing-value marginalization — features that are `null` on the applicant are ignored during distance/posterior evaluation and explicitly reported in `modality_coverage`.
- *OMR worker hash coupling:* Mitigated by placing the Python TabPFN worker in `system/docker/inference/tabpfn_worker.py` and `system/docker/inference/test_tabpfn_worker.py`, leaving `server.py` untouched.
