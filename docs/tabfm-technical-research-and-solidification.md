# Technical Research & Solidification Strategy: NEXIAM TabFM & In-Context Tabular Inference
**Document:** `docs/tabfm-technical-research-and-solidification.md`  
**Date:** 2026-10-04  
**Context:** NEXIAM Greenfield Admission Decision-Support Subsystem (`system/app/AdmissionEngine/`)  
**Scope:** Moving from Heuristic / Simulated Fallbacks to a Production-Solidified Tabular Foundation Model (TabPFN) Architecture  
**Authoritative References:** 
- `docs/greenfield-foundation/10-capstone-research-and-technical-validation.md` (GF-10 Evidence Separation & Model Contracts)
- `docs/architecture/ADMISSION_SUPPORT_ENGINE_DYNAMIC_ARCHITECTURE.md` (Pairwise Formulation & Dynamic Aptitude Binding)
- `docs/data-gathering/ADMISSION_BENCHMARK_GATHERING_TOOLKIT.md` (ISPSC Tagudin Curriculum Stepped Ladders)
- `manuscript/DRAFT_Admission_Model_Manuscript_Sections.md` (Chapters 1–3 Foundation Model Framing)
- Hollmann et al. (Nature, 2025): *Accurate predictions on small data with a tabular foundation model*

---

## 1. Executive Problem Statement: What Is Currently "Simulated"?

Across the codebase, the TabFM (Tabular Foundation Model) Course Match Index currently operates on **heuristic and synthetic approximations** rather than an operational PyTorch-backed foundation model:

| Architectural Plane | Current Implementation | Simulated / Heuristic Characteristic | Primary File Reference |
|---|---|---|---|
| **Python Inference Worker** | `_tabpfn_available()` returns `None` because `torch` and `tabpfn` are not in the environment; falls back to `backend = "bayesian_prior_kernel_v1"`. | Custom hand-crafted Gaussian RBF kernel density formula with global beta smoothing (`_score_program`). | `system/docker/inference/tabpfn_worker.py:217-287, 371-397` |
| **Python Docker Container** | `docker/inference/Dockerfile` only runs OMRChecker on port 8100 (`server.py`). Neither `torch` nor `tabpfn` is in `requirements.lock`. | Port 8101 is not running in Docker Compose; no TabPFN dependencies are installed. | `system/docker/inference/Dockerfile`, `system/docker/inference/requirements.in` |
| **PHP Engine Provider** | `TabFmPairwiseProvider::evaluate()` defaults to `config('admission_engine.tabfm.driver') === 'in_process'`. | PHP-level heuristic similarity loop over exemplars with manual additive bonuses (`+5` for STEM strand, `-4` for technical mismatch, `+2` per RIASEC match). | `system/app/AdmissionEngine/Providers/TabFmPairwiseProvider.php:220-265` |
| **Benchmark Exemplar Data** | `AdmissionBenchmarkSeeder` seeds `synthesized_exemplars` using a hardcoded synthetic step offset (`[1 => 94, 2 => 89, 3 => 84, 4 => 75, 5 => 65]`). | Procedural artificial offsets rather than authentic psychometrician-calibrated cutoffs. | `system/database/seeders/AdmissionBenchmarkSeeder.php:33-63` |
| **Frontend Setup Studio** | `TabFmStudio.svelte` maintains a client-side JavaScript calculation for the 60fps sandbox dials. | Client-side heuristic calculation mirroring the PHP rules for instant slider feedback. | `system/resources/js/Pages/Setup/AdmissionSupport/TabFmStudio.svelte:120-200` |

---

## 2. TabPFN Primary-Source Research

### 2.1 Theoretical Foundation & Mechanics
- **Original Citation:** Hollmann, N., Müller, S., Eggensperger, K., & Hutter, F. (2025). *Accurate predictions on small data with a tabular foundation model*. Nature / ICLR.
- **In-Context Bayesian Inference:** Unlike classical ML (e.g., XGBoost, Random Forests, Multi-Layer Perceptrons) that require iterative gradient descent, backpropagation, and extensive hyperparameter tuning on local training sets, TabPFN is a pre-trained Transformer that acts as a prior-data fitted network.
- **The Forward Pass:** The model takes an entire tabular context matrix $D_{context} = \{(x_1, y_1), \dots, (x_n, y_n)\}$ and query points $X_{query} = \{x_{query, 1}, \dots, x_{query, m}\}$ as tokenized input. In a single forward pass through the transformer attention layers, it approximates the posterior predictive distribution:
  $$P(y_{query} \mid x_{query}, D_{context})$$
- **Small-Data Advantage:** TabPFN is specifically optimized for small tabular contexts ($N \le 1,000$ to $10,000$ samples, $D \le 100$ features). At ISPSC Tagudin Campus, where an annual program benchmark set comprises 40 to 50 curated exemplars (10 programs $\times$ 5 ladder tiers), TabPFN operates in its optimal parameter regime, completely bypassing small-sample overfitting risks.

### 2.2 Ecosystem & Packaging (PyPI `tabpfn`)
- **Package:** `tabpfn` (Version 2.x / 2.5 / 3.x by PriorLabs on PyPI).
- **Core Dependencies:**
  - `torch` (PyTorch $\ge 2.0$)
  - `numpy`, `scipy`, `pandas`, `scikit-learn`
  - `huggingface-hub` (for model checkpoint retrieval)
- **Runtime API Contract:**
  ```python
  from tabpfn import TabPFNClassifier

  # Initialize model on CPU or CUDA
  classifier = TabPFNClassifier(device='cpu')

  # Fit in-context dataset (instantaneous, no gradient descent)
  classifier.fit(X_context, y_context)

  # Predict posterior probabilities for candidate queries
  # Returns [N_queries, N_classes] array
  probabilities = classifier.predict_proba(X_query)[:, 1]
  ```
- **Handling Missing Values:** TabPFN natively supports `NaN` (missing values) in numeric features through built-in missingness attention masks, aligning with NEXIAM's 3-tier applicant data model where secondary high school grades (`shs_math`, `shs_sci`, `shs_eng`) are optional.
- **Handling Categoricals:** Non-numeric features (such as `shs_strand` and `candidate_program`) are handled via consistent ordinal or frequency encoding prior to token embedding.

### 2.3 Hardware, Memory, & Latency Profiles on CPU
- **CPU Execution:** TabPFN runs cleanly on standard x86-64 CPUs without requiring a dedicated GPU.
- **Inference Latency:** For $N_{context} = 50$ and $N_{query} = 10$, CPU inference takes between **60ms and 180ms**, well within NEXIAM's 3.0-second HTTP timeout budget (`config('admission_engine.tabfm.timeout_seconds')`).
- **Memory Footprint:** PyTorch CPU wheel + TabPFN model weights require ~**450MB to 650MB RAM** at runtime.
- **Air-Gapped / Offline Requirement:** To maintain strict operational resilience in campus environments without reliable external internet access, the model weights checkpoint (`~50MB–150MB`) must be bundled locally or pre-cached in Docker rather than downloaded dynamically from HuggingFace at startup.

---

## 3. Solidification Architecture: The Non-Simulated Path

To replace the simulated heuristics with genuine, production-grade components while protecting existing system guarantees (such as the hash-pinned OMR scanner), NEXIAM should adopt the following 4-pillar solidification plan:

```
┌────────────────────────────────────────────────────────────────────────┐
│ 1. DATA LAYER: AUTHENTIC INSTITUTIONAL BENCHMARKS                      │
│ - Replace procedural math with calibrated 5-tier curriculum profiles   │
│ - Grounded in ADMISSION_BENCHMARK_GATHERING_TOOLKIT.md                 │
│ - Seed authentic ISPSC Tagudin cutoffs for all 10 programs             │
└───────────────────────────────────┬────────────────────────────────────┘
                                    │
                                    ▼
┌────────────────────────────────────────────────────────────────────────┐
│ 2. PYTHON WORKER LAYER: PYTORCH + TABPFN ENGINE                        │
│ - Dedicated container or sub-process running TabPFNClassifier          │
│ - Pre-cached offline checkpoint weights in container filesystem        │
│ - Clean pairwise evaluation returning P(target = 1 | Juan, Program)    │
│ - Retains deterministic mathematical kernel as fail-safe fallback      │
└───────────────────────────────────┬────────────────────────────────────┘
                                    │
                                    ▼
┌────────────────────────────────────────────────────────────────────────┐
│ 3. APPLICATION LAYER: ADMISSION SUPPORT ENGINE SPI                     │
│ - TabFmPairwiseProvider configured for 'http' sidecar dispatch         │
│ - Modality coverage audit preserving missingness transparency          │
│ - Automatic health check and circuit-breaking to in-process kernel     │
└───────────────────────────────────┬────────────────────────────────────┘
                                    │
                                    ▼
┌────────────────────────────────────────────────────────────────────────┐
│ 4. GOVERNANCE & MANUSCRIPT LAYER                                       │
│ - Upholds "Models Advise — Humans Decide" (BR-024, D-010, D-093)       │
│ - Terminology: "Benchmark Compatibility Index", not "Admission Chance" │
│ - Verifiable alignment between thesis manuscript and running code      │
└────────────────────────────────────────────────────────────────────────┘
```

### Pillar 1: Authentic Benchmark Ground Truth
Instead of generating synthetic exemplar numbers with procedural offsets, seed the database with the authentic 5-tier stepped ladders established in `docs/data-gathering/ADMISSION_BENCHMARK_GATHERING_TOOLKIT.md`:
- **Tier 1 (Honors High):** GWA 91+, Top 10% ICAT aptitudes, Priority Strand (STEM / TVL-ICT / HUMSS).
- **Tier 2 (Regular):** GWA 86–90, Solid mid-70s–80s ICAT percentiles.
- **Tier 3 (Minimum Cutoff):** Strict lower threshold (e.g., GWA 83.0, Math 75, Logic 72 for BSIT).
- **Tier 4 (Non-Aligned High Aptitude):** Divergent strand with compensatory high aptitude (e.g., HUMSS with 82 Math applying for BSIT).
- **Tier 5 (Below Cutoff / Negative Anchor):** Realistic sub-minimum records (`target_class = 0`) teaching the model the exact boundary where compatibility drops to zero.

### Pillar 2: Isolated Docker Inference Service
`OmrPhysicalCorpusRunner` pins the exact SHA-256 hash of `docker/inference/server.py` (`de3f698282...`). Modifying `server.py` or altering the OMR dependencies would invalidate OMR qualification.
Therefore, TabPFN must be hosted either:
1. **As a dedicated Docker Compose service (`tabfm-inference`):** Running on port `8101` from its own Dockerfile with CPU PyTorch and cached TabPFN weights.
2. **Or via a parallel entrypoint** in the inference workspace that leaves `server.py` and the OMR test fixtures intact.

### Pillar 3: Mathematical Integrity of the Fallback Kernel
In production engineering, true resilience requires that if the PyTorch container crashes or runs out of memory, the platform does not fail closed on post-exam counseling day.
However, the fallback must not be an ad-hoc hack. It should be formalized as an approved **TabFM Deterministic Prior-Data Fallback Kernel** (distinct from GF-10 Section 5 Path B, which is specifically the YuKee K-Means baseline):
 - Multidimensional normalized Euclidean distance across available ICAT dimensions.
 - Smooth Gaussian kernel density function ($K(u) = e^{-\frac{1}{2}(u/\sigma)^2}$) with calibrated bandwidth ($\sigma = 0.12$).
 - Bayesian conjugate beta prior smoothing preventing singular 0% or 100% artifacts.
 - Explicit reporting: When running on fallback, the response transparently sets `inference_backend = "bayesian_prior_kernel_v1"`, and when running on TabPFN, it sets `inference_backend = "tabpfn_pytorch"`.

---

## 4. Verification and Empirical Validation Plan

To satisfy research standard **GF-10** (Evidence Separation and Validation):
1. **Unit & Contract Verification:**
   - Execute `test_tabpfn_worker.py` against both backends (`tabpfn_pytorch` and `bayesian_prior_kernel_v1`).
   - Verify that missing optional features (`shs_math = null`) do not produce `NaN` or unhandled exceptions.
2. **Feature Integration Tests:**
   - Run `tests/Feature/Admission/AdmissionSupportEngineTest.php` with `admission_engine.tabfm.driver = 'http'`.
   - Ensure the provider maps remote TabPFN predictions into `ProgramCompatibilityItem` DTOs with ranking 1..10 and driver explanations.
3. **Counseling Invariant Check:**
   - Confirm that zero database mutations occur on `ProgramPool`, `ProgramSelection`, or `ConsultationDecision` during model execution.

---

## 5. Summary Recommendation

To transition from "simulated" to "solidified":
1. **Adopt authentic benchmark exemplars** from the ISPSC Tagudin Psychometrician instrument in `AdmissionBenchmarkSeeder.php`.
2. **Containerize the real `TabPFNClassifier` (CPU)** in a dedicated service on port 8101 with pre-cached model weights.
3. **Maintain the formal Bayesian prior kernel as an explicit, documented resilience fallback** (GF-10 Path B) rather than an undocumented shortcut.
4. **Preserve strict advisory governance:** The output remains a non-authoritative **Benchmark Compatibility Index**, fully aligning the running system with the Capstone Defense manuscript.

---

## 6. Reviewer Agent Consultation (`TabFmSolidificationReview`)

A formal adversarial review of this proposal was conducted on 2026-10-04 by the `reviewer` agent. The evaluation yielded **Approve with Conditions** across the architectural direction, establishing 11 evidence-backed release gates:

1. **Pin and Explicitly Load Offline Checkpoint**: Load a verified, immutable model checkpoint at startup using an explicit `device='cpu'` parameter and pre-cached file path, avoiding on-the-fly downloads on first inference.
2. **Preserve Backend Provenance Across the Entire Pipeline**: The `inference_backend` attribute must not be discarded at the HTTP boundary. It must be propagated through `TabFmPairwiseProvider`, `EngineEvaluationResult`, `admission_support_snapshots`, and displayed on the Counselor UI.
3. **Require a Separate Resource-Bounded Container Service**: Deploy TabFM as an independent container service (`tabfm-inference:8101`) with its own Dockerfile and cgroup limits (1024MB RAM, 1.0 CPU) rather than sharing the OMRChecker container, preserving OMR qualification hashes.
4. **Migrate Tier Semantics Across the Full Stack**: Authoritatively establish Tier 3 as Minimum Passing Cutoff and Tier 4 as Cross-Strand/Non-Traditional across the importer, radar extractor, and cutoff evaluator.
5. **Treat Worksheet Profiles as Reference Calibration**: Clearly label seeded benchmark ladders as expert-calibrated institutional reference profiles, with versioned provenance (`ispsc-tagudin-calibrated-v1`).
6. **Separate Negative Anchors from Hard Cutoffs & Interest Leakage**: Construct leak-free negative anchors (`target_class = 0`) with realistic non-aligned RIASEC interests, preventing all-zero interest vectors from becoming an accidental surrogate for disqualification.
7. **Approve a Distinct TabFM Fallback Contract**: Name the fallback explicitly as the "TabFM In-Context Bayesian Prior Kernel (Deterministic Fallback)" rather than conflating it with GF-10 Section 5 Path B (which is reserved for YuKee).
8. **Hardware Gates & Bounded Concurrency**: Measure cold-start and warm latency on actual campus hardware; guard inference with a request semaphore and timeout watchdog.
9. **Native Missingness (Remove Column-Mean Imputation)**: Remove `_tabpfn_scores()`'s query-dependent column-mean imputation; pass `np.nan` directly to TabPFN's native missingness masks.
10. **Backend-Specific Verification Fixtures**: Add explicit unit tests for both backends (`tabpfn_pytorch` and `bayesian_prior_kernel_v1`) in `test_tabpfn_worker.py` rather than running tests solely against the fallback.
11. **Keep Absent Aptitude Values Distinct from Measured Zero in Radar**: Preserve `null` for unmeasured ICAT aptitude areas in `applicant_radar` so `AptitudeRadarHexagon.svelte` displays them as unmeasured rather than an artificial deficit.
