# HANDOFF: Admission Support Engine & Modular Model Adapters
**Document:** `docs/handoffs/HANDOFF-ADMISSION-SUPPORT-ENGINE.md`  
**Date:** 2026-09-30  
**Context Phase:** Transition from Research & Architecture Grilling $\to$ System Code Implementation (`system/`)  
**Authority Reference:** `docs/GREENFIELD-MASTER-REFERENCE.md`, `docs/project-context.md`, Decisions D-010, D-048, D-093, and D-094  
**Primary Authors:** NEXIAM Engineering Team  

---

## 1. Executive Summary & Core Invariants

This handoff captures the complete architectural, psychometric, and engineering specification for the **Admission Support Engine** in NEXIAM, bridging the research phase to direct implementation in `system/`.

### Core Invariants:
1. **"Models Advise — Humans Decide" (BR-024, D-010, D-093):**  
   The engine is an **advisory decision-support subsystem**. It possesses **zero database write authority** over core admission records (`AdmissionAttempt`, `ProgramPool`, `ProgramSelection`, quotas, follow-ups, or enrollment stamps).
2. **Pluggable Multi-Model Adapter SPI:**  
   The engine does not hardcode an algorithm. It defines a clean Service Provider Interface (`AdmissionEngineProvider`). Multiple models plug into the consultation workspace as independent evidence slots:
   * **Provider 1:** `InstitutionalRulesProvider` (Deterministic cutoffs, strand matching, and quota headroom).
   * **Provider 2:** `TabFmPairwiseProvider` (Tabular Foundation Model / TabPFN in-context compatibility matcher).
   * **Provider 3:** `YuKeeKMeansProvider` (Campus K-Means clustering artifact loaded via Python runner once `.joblib` arrives under GF-10 Path A).
   * **Provider 4 (Future):** `BgeInterestProvider` (Semantic career text embedding similarity).
3. **Evidence Independence (D-093):**  
   Outputs from different models are **never averaged, ensembled, or blended** into a single synthetic master score. Each provider's findings and visual coordinates remain attributable and transparent.
4. **Strict CQRS Alignment (`action-core-authority-realignment`):**  
   * **Read paths (Query):** Pure read projections (`ConsultationAdmissionSupportQuery`, `AdmissionBenchmarkSetupQuery`). Non-mutating; running model inference creates zero state changes in domain tables.
   * **Write paths (Action):** Benchmark configurations and activations are executed through locked, audited, idempotency-protected Domain Actions (`DraftAdmissionBenchmarkSet`, `UpdateBenchmarkExemplarValues`, `PublishAdmissionBenchmarkSet`, `ActivateAdmissionBenchmarkSet`) gated by `GUIDANCE_SETUP_MANAGE`.
   * **Business Placement:** The human counselor commits the pool via the canonical `SetGuidanceProgramPool` action.

---

## 2. Institutional Instrument Truth: Dynamic Aptitude Binding

The actual admission testing instrument at ISPSC Tagudin Campus evaluates **six aptitude sub-tests** (derived from the General Aptitude Test Battery / ICAT standard), which are already seeded in NEXIAM's `AptitudeArea` foundation model (`system/app/Models/Foundation/AptitudeArea.php`):

| Area Code | Official Sub-Test Name | Metric | Function in Counseling |
|---|---|---|---|
| `LOGIC` | **General Ability** | Percentile (0–100) | Overall abstract problem-solving & learning index |
| `PROFILE_VERBAL` | **Verbal Aptitude** | Percentile (0–100) | Language comprehension & communication ability |
| `PROFILE_QUANT` | **Numerical Aptitude** | Percentile (0–100) | Mathematical reasoning & computational facility |
| `SPATIAL` | **Spatial Aptitude** | Percentile (0–100) | Geometric visualization & 3D space perception |
| `MEMORY` | **Perceptual Aptitude** | Percentile (0–100) | Detail observation speed, clerical accuracy |
| `LANGUAGE` | **Manual Dexterity** | Percentile (0–100) | Psychomotor coordination & fine motor accuracy |

### Dynamic Binding Invariant:
The Admission Engine **never hardcodes column names**. When creating or evaluating benchmark sets, it queries `AptitudeArea::query()->where('is_active', true)->orderBy('display_order')->get()` and snapshots the active definitions. Historical evaluations remain locked to the snapshot version even if the catalog is modified later.

---

## 3. Mathematical Formulation: Pairwise In-Context TabPFN

Following the reviewer agent's validation (`DataSpecCredibilityReview`, `APPROVED_WITH_CONDITIONS`), the engine employs an **Applicant-Program Pairwise Formulation** rather than a naive multiclass setup to eliminate target leakage and zero-sum probability distortion:

### Data Contract:
* **Features ($X$):**
  1. `gwa`: Grade 12 General Weighted Average (Required, e.g., 88.5)
  2. `shs_strand`: Categorical track/strand (Required: STEM, TVL-ICT, HUMSS, ABM, GAS, TVL-HE, TVL-Agri)
  3. 6 Dynamic Aptitude Percentiles (`gen_ability`, `verbal_apt`, `num_apt`, `spatial_apt`, `percept_apt`, `manual_dext`)
  4. 3 Optional DepEd Core Grades: `shs_math`, `shs_sci`, `shs_eng` (Nullable / Native `NaN`)
  5. 6 Binary Multi-Hot RIASEC Flags: `riasec_r`, `riasec_i`, `riasec_a`, `riasec_s`, `riasec_e`, `riasec_c` (0 or 1)
  6. `candidate_program`: Categorical program code (e.g., `BSIT`, `BSCS`, `BSCE`, `BSN`, etc.)
* **Context Labels ($y$):**
  * Tiers 1–3 (Honors, Regular, Minimum Passing Cutoff) $\to$ `target = 1` (Admissible)
  * Tier 4 / Negative Anchor (Sub-threshold below cutoff) $\to$ `target = 0` (Inadmissible)
  * *Leak-free rule:* Negative rows carry realistic non-aligned or exploratory RIASEC codes to prevent all-zero flags from becoming an accidental shortcut for `target = 0`.
* **Inference for Student Juan:**
  The server constructs query rows: `[Juan_Vector, Program="BSIT"]`, `[Juan_Vector, Program="BSCS"]`, etc.  
  TabPFN computes independent Bayesian posterior probabilities $P(\text{target}=1 \mid \text{Juan}, \text{Program})$.
* **Terminology Defense Standard:**  
  Presented as **"Benchmark Compatibility Index (0–100)"** or *"Advisory Match Score"*, never *"Probability of Admission"*.

---

## 4. The Backend SPI Architecture (`system/app/AdmissionEngine/`)

### A. The Core SPI Contract: `AdmissionEngineProvider`
```php
namespace App\AdmissionEngine\Contracts;

use App\AdmissionEngine\DTOs\AdmissionInputPayload;
use App\AdmissionEngine\DTOs\EngineEvaluationResult;
use App\AdmissionEngine\DTOs\EngineManifest;

interface AdmissionEngineProvider
{
    public function identifier(): string;
    public function manifest(): EngineManifest;
    public function canEvaluate(AdmissionInputPayload $input): bool;
    public function evaluate(AdmissionInputPayload $input): EngineEvaluationResult;
    public function isHealthy(): bool;
}
```

### B. Standardized DTOs:
* **`AdmissionInputPayload`**:
  * `$attemptId`, `$academicCycleId`
  * `$gwa` (float), `$strand` (string)
  * `$aptitudePercentiles` (array keyed by `AptitudeArea->code`)
  * `?array $subjectGrades` (`['math' => 88, 'sci' => null, 'eng' => 85]`)
  * `?array $riasecFlags` (`['R' => 1, 'I' => 1, 'A' => 0, 'S' => 0, 'E' => 0, 'C' => 0]`)
  * `$programs` (array of active program codes with remaining quotas)
* **`EngineEvaluationResult`**:
  * `$providerId`, `$engineVersion`, `$evaluatedAt`, `$inputHash`
  * `$signals`: Array of `ProgramSignal` (e.g., `BenchmarkSignal` for rules, `PrescriptiveSignal` for TabPFN, `AffinitySignal` for K-Means)
  * `$visualizations`: Array of `VisualizationArtifact` (`ranked_bars`, `radar_coords`, `checklist`)

### C. The 3 Initial Providers:
1. **`InstitutionalRulesProvider` (PHP in-process):**  
   Evaluates published departmental criteria: minimum GWA, strand prerequisites, and aptitude cutoffs. Emits `BenchmarkSignal` (`meets_criteria`, `conditional_bridging`, `ineligible`).
2. **`TabFmPairwiseProvider` (Python inference sidecar):**  
   Loads the active `admission_benchmark_sets` context, dispatches Juan's vector to `system/docker/inference/`, and returns ranked Compatibility Indices with feature driver attribution.
3. **`YuKeeKMeansProvider` (Python sidecar / standby):**  
   Ready to ingest the trained `.joblib` model artifact and centroid package when delivered by Yukee's authors under GF-10 Path A. Emits archetype labels and radar plot coordinates.

---

## 5. CQRS Schema & Database Tables

```sql
-- 1. Versioned benchmark set headers
CREATE TABLE admission_benchmark_sets (
    id BIGSERIAL PRIMARY KEY,
    institution_id BIGINT NOT NULL REFERENCES institutions(id),
    version INT NOT NULL,
    predecessor_id BIGINT REFERENCES admission_benchmark_sets(id),
    status VARCHAR(32) NOT NULL DEFAULT 'draft', -- draft | published | retired
    name VARCHAR(255) NOT NULL,
    change_reason VARCHAR(500),
    schema_sha256 VARCHAR(64) NOT NULL,
    content_sha256 VARCHAR(64) NOT NULL,
    lock_version INT NOT NULL DEFAULT 0,
    created_by_user_id BIGINT REFERENCES users(id),
    published_by_user_id BIGINT REFERENCES users(id),
    published_at TIMESTAMPTZ,
    created_at TIMESTAMPTZ DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMPTZ,
    UNIQUE(institution_id, version)
);

-- 2. Dynamic feature snapshot bound to AptitudeArea catalog
CREATE TABLE admission_benchmark_features (
    id BIGSERIAL PRIMARY KEY,
    benchmark_set_id BIGINT NOT NULL REFERENCES admission_benchmark_sets(id) ON DELETE CASCADE,
    position INT NOT NULL,
    feature_key VARCHAR(64) NOT NULL, -- e.g. aptitude:LOGIC@1, academic:gwa, riasec_i
    label VARCHAR(128) NOT NULL,
    logical_type VARCHAR(32) NOT NULL, -- numeric | categorical | binary
    aptitude_area_id BIGINT REFERENCES aptitude_areas(id),
    is_required BOOLEAN NOT NULL DEFAULT true,
    UNIQUE(benchmark_set_id, position),
    UNIQUE(benchmark_set_id, feature_key)
);

-- 3. Program exemplar headers (5 tiers per course)
CREATE TABLE admission_benchmark_exemplars (
    id BIGSERIAL PRIMARY KEY,
    benchmark_set_id BIGINT NOT NULL REFERENCES admission_benchmark_sets(id) ON DELETE CASCADE,
    program_id BIGINT NOT NULL REFERENCES programs(id),
    tier_level INT NOT NULL, -- 1=Honors High, 2=Honors Low, 3=Regular, 4=Cutoff, 5=Below
    tier_label VARCHAR(64) NOT NULL,
    target_class INT NOT NULL DEFAULT 1, -- 1 for Tiers 1-4, 0 for Tier 5
    UNIQUE(benchmark_set_id, program_id, tier_level)
);

-- 4. Dynamic normalized values (No hardcoded columns!)
CREATE TABLE admission_benchmark_exemplar_values (
    id BIGSERIAL PRIMARY KEY,
    exemplar_id BIGINT NOT NULL REFERENCES admission_benchmark_exemplars(id) ON DELETE CASCADE,
    benchmark_feature_id BIGINT NOT NULL REFERENCES admission_benchmark_features(id) ON DELETE CASCADE,
    is_missing BOOLEAN NOT NULL DEFAULT false,
    numeric_value NUMERIC(6,2),
    categorical_value VARCHAR(64),
    UNIQUE(exemplar_id, benchmark_feature_id)
);

-- 5. Academic cycle activations (One active set per cycle)
CREATE TABLE admission_benchmark_activations (
    id BIGSERIAL PRIMARY KEY,
    institution_id BIGINT NOT NULL REFERENCES institutions(id),
    academic_cycle_id BIGINT NOT NULL REFERENCES academic_cycles(id),
    benchmark_set_id BIGINT NOT NULL REFERENCES admission_benchmark_sets(id),
    sequence INT NOT NULL,
    activated_by_user_id BIGINT NOT NULL REFERENCES users(id),
    activated_at TIMESTAMPTZ DEFAULT CURRENT_TIMESTAMP,
    superseded_at TIMESTAMPTZ,
    UNIQUE(academic_cycle_id, sequence)
);
```

---

## 6. Expected UI & Consultation Presentation

### A. Consultation Workspace (`/consultation/applicants/{attempt}`)
Rendered via `ApplicantAdmissionSupport.svelte`. Under the **"Analysis & Evidence"** tab, three side-by-side cards appear:

1. **Card 1: Institutional Criteria (Rules Engine):**  
   Cutoff pass/marginal/gap checks against published university criteria and remaining quotas.
2. **Card 2: Aptitude Profile Archetype (YuKee / K-Means):**  
   Cluster archetype (e.g. *Math-Dominant Profile*) with centroid radar visual.
3. **Card 3: Adaptive Program Compatibility (TabPFN In-Context):**  
   Ranked Compatibility Indices (e.g. *BSIT: 89%, BSCS: 82%, BSN: 44%*) with primary feature driver notes and an evaluation modality audit.
4. **Counselor Action Bar:**  
   `[ + Endorse BSIT into Approved Pool ]` and `[ Record Consultation Decision ]`.

### B. Setup Hub (`/setup/admission-support`)
Authorized Guidance Administrators manage active providers, calibrate cutoffs, and edit the benchmark matrix directly in the browser (using the twin design from `admission-benchmark-studio.html`).

---

## 7. Field Data Gathering Assets Prepared & Synced

The following tools and templates are completed, verified, and synced to **Google Drive (`NEXIAM_Capstone_Benchmarks/`)** and `docs/data-gathering/`:

1. **`admission-benchmark-studio.html`** *(Interactive twin design wizard for the campus visit; auto-saves locally, runs offline, exports pairwise JSON and CSV)*.
2. **`NEXIAM_Admission_Benchmark_Template.pdf`** *(Printable A4 landscape reference with institutional sign-off block)*.
3. **`NEXIAM_Admission_Benchmark_Template.xlsx`** *(Excel / Google Sheets spreadsheet)*.
4. **`docs/architecture/ADMISSION_SUPPORT_ENGINE_DYNAMIC_ARCHITECTURE.md`** *(Complete architectural reference)*.
5. **`manuscript/DRAFT_Admission_Model_Manuscript_Sections.md`** *(Chapters 1 to 3 anti-AI research text ready to merge into main manuscript)*.

---

## 8. Immediate Implementation Tasks for the System Code Session

When opening the coding session in `system/`:

1. **Create Active OpenSpec Change:**  
   `openspec/changes/admission-support-engine-tabular-adapter/`
2. **Run Migrations in `system/database/migrations/`:**  
   Create the benchmark aggregate tables (`admission_benchmark_sets`, `features`, `exemplars`, `values`, `activations`).
3. **Build Domain Actions & Queries in `system/app/AdmissionEngine/`:**  
   * Actions: `DraftAdmissionBenchmarkSet`, `UpdateBenchmarkExemplarValues`, `PublishAdmissionBenchmarkSet`, `ActivateAdmissionBenchmarkSet`.
   * Queries: `AdmissionBenchmarkSetupQuery`.
4. **Implement the Core SPI & Providers in `system/app/AdmissionEngine/`:**  
   * `AdmissionEngineProvider` interface & DTOs.
   * `InstitutionalRulesProvider` (in-process PHP).
   * `TabFmPairwiseProvider` (HTTP client to Docker worker).
   * `AdmissionEngineRegistry` resolver.
5. **Add Python TabPFN Worker in `system/docker/inference/`:**  
   Add the pairwise TabPFN runner script and endpoint (`/inference/tabpfn`).
6. **Wire `ConsultationAdmissionSupportQuery.php`:**  
   Replace `no_provider` placeholders with live results from `AdmissionEngineRegistry::evaluateAll($attempt)`.
7. **Verify with Pest Tests:**  
   Write feature tests for benchmark publishing, pairwise inference contract, and counselor consultation display.
