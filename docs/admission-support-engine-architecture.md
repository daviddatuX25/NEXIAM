# NEXIAM Admission Support Engine Architecture & Provider SPI

**Document Version:** 1.0.0  
**Status:** DRAFT SPECIFICATION / FOUNDATION ARCHITECTURE  
**Target Date:** 2026-09-16  
**Related ADRs / Founder Decisions:** D-010, D-012, D-048, D-049, D-080, D-087, D-089, D-090, D-093, GF-10, GF-17, GF-20, GF-22  

---

## 1. Core Architectural Principles

1. **"Models Advise — Humans Decide" (BR-024, D-010, D-093)**  
   The Admission Support Engine is a pure **analytical decision-support subsystem**. It produces advisory evidence only. It has **zero database write authority** over core admission records (`AdmissionAttempt`, `ProgramPool`, `ProgramSelection`, quotas, or enrollment stamps).
2. **Decoupled from Presentation & RBAC**  
   The engine does not care about user roles, permissions, or frontend views. It simply takes structured multi-modal applicant data, executes analytical logic, and emits standardized, immutable evaluation payloads.
3. **Pluggable Provider SPI (Service Provider Interface)**  
   The system is an extensible platform. Different analytical models (transparent institutional rules, K-Means clustering artifacts, narrative embeddings, or future neural nets) plug in as modular providers without altering core database schemas or application plumbing.
4. **Side-by-Side Independent Evidence**  
   Independent models are never averaged or blended into a single synthetic score. Each provider's findings and visual coordinates remain attributable and transparent.
5. **Separation of Configuration vs. Evaluation**  
   Consultation and admission-support workspaces are strictly for evaluating applicants and recording decisions. All criteria thresholds, cutoff rules, model configurations, and provider toggles live centrally in the **Setup Hub (`/setup/admission-support`)**.

---

## 2. Standardized Engine Contract: The Two-Collection DTO

To prevent schema bloat and ensure future extensibility, the engine contract uses strong typing and a simplified **Two-Collection Output Structure**:

### 2.1 Standard Input Payload (`AdmissionInputPayload`)
```php
namespace App\AdmissionEngine\DTOs;

readonly class AdmissionInputPayload
{
    public function __construct(
        public string $applicantId,
        public string $admissionCycle,

        // Modality 1: Converted Entrance Exam Aptitude Scores
        public ?AptitudeModality $aptitude = null,

        // Modality 2: High School Background (GWA, Strand, School Origin)
        public ?AcademicModality $academic = null,

        // Modality 3: Standardized Interview Rubric Ratings
        public ?InterviewModality $interview = null,

        // Modality 4: Career Interests (RIASEC Codes / Career Questionnaire)
        public ?CareerModality $career = null,

        // Program Catalog Context (with live remaining quotas)
        public array $programs = [],
    ) {}
}
```

#### Multi-Modal Missingness Rule:
- Missing modalities are **NEVER defaulted to zero**.
- If an interview is pending, `$interview` carries `status: "missing"`. The engine evaluates available modalities and marks its evaluation as `partial_evidence`.

---

### 2.2 Standard Output Payload (`EngineEvaluationResult`)
All analytical outputs reduce to two concerns: **What did the engine evaluate?** (`signals`) and **How do we graph it?** (`visualizations`).

```php
namespace App\AdmissionEngine\DTOs;

use DateTimeImmutable;

readonly class EngineEvaluationResult
{
    public function __construct(
        public string $providerId,
        public string $engineVersion,
        public DateTimeImmutable $evaluatedAt,
        public string $inputHash,

        /**
         * 1. SIGNALS (Polymorphic array of evaluation findings)
         * - Benchmark Checks (Cutoff pass/fail/marginal)
         * - Affinity Archetypes (Cluster assignments)
         * - Prescriptive Recommendations (Ranked fit for future ML models)
         * - Bridging Requirements (Remedial flags)
         * - Discordance Flags (High aptitude vs. low GWA)
         * 
         * @var array<ProgramSignal>
         */
        public array $signals,

        /**
         * 2. VISUALIZATIONS (Raw coordinate series for UI rendering)
         * - Radar chart coordinates (student vs. cluster centroid)
         * - Percentile distribution curves
         * - Bar comparison profiles
         * 
         * @var array<VisualizationArtifact>
         */
        public array $visualizations = [],
    ) {}
}
```

---

## 3. Pluggable Provider Interface (SPI)

Every analytical provider implements this contract:

```php
namespace App\AdmissionEngine\Contracts;

use App\AdmissionEngine\DTOs\AdmissionInputPayload;
use App\AdmissionEngine\DTOs\EngineEvaluationResult;
use App\AdmissionEngine\DTOs\EngineManifest;

interface AdmissionEngineProvider
{
    /** Unique machine identifier (e.g. 'institutional_rules_v1', 'yukee_kmeans_v1') */
    public function identifier(): string;

    /** Metadata, author, algorithm type, and version info */
    public function manifest(): EngineManifest;

    /** Validates whether the available input modalities satisfy minimum requirements */
    public function canEvaluate(AdmissionInputPayload $input): bool;

    /** Executes analysis and returns the two-collection result */
    public function evaluate(AdmissionInputPayload $input): EngineEvaluationResult;

    /** Health and readiness probe */
    public function isHealthy(): bool;
}
```

### Initial Provider Implementations:
1. **Provider 1: Institutional Rules Engine (In-Process PHP)**  
   - Zero training required. Evaluates published university criteria: domain cutoffs, Senior High School strand prerequisites, and live quota limits.  
   - Emits `BenchmarkSignal` records (`meets_criteria`, `conditional_margin`, `ineligible`).
2. **Provider 2: YuKee K-Means Clustering Model (Python Sidecar / Artifact)**  
   - Unsupervised clustering artifact loaded via a lightweight internal Python runner.  
   - Emits `AffinitySignal` (Cluster Archetype) and a `radar` `VisualizationArtifact` (student vector vs. cluster centroid).
3. **Provider 3: Future Prescriptive Recommender (Extensible Slot)**  
   - Reserved for future supervised machine-learning models, neural networks, or narrative interest vector embeddings (BGE).

---

## 4. Setup Hub Integration (`/setup/admission-support`)

Configuration is cleanly isolated from operational consultation. The code defines the math; the Setup UI provides the administrative controls:

```text
┌────────────────────────────────────────────────────────────────────────┐
│ NEXIAM SETUP HUB ── Admission Support & Model Management              │
│ URL: /setup/admission-support                                          │
├────────────────────────────────────────────────────────────────────────┤
│                                                                        │
│ 1. INSTALLED ENGINE PROVIDERS                                          │
│    Toggle which analytical engines are active for this admission cycle:│
│                                                                        │
│    [x] Model 1: Institutional Criteria & Cutoffs (v1.2)   [ Active ]   │
│        Type: Rule-based · Latency: 2ms · Health: Healthy               │
│                                                                        │
│    [x] Model 2: YuKee K-Means Aptitude Clustering (v1.0)  [ Active ]   │
│        Type: Python Sidecar · Latency: 14ms · Health: Healthy          │
│                                                                        │
│    [ ] Model 3: BGE Career Interest Embeddings            [ Disabled ] │
│        Type: NLP Semantic Matching · Health: Offline                   │
│                                                                        │
├────────────────────────────────────────────────────────────────────────┤
│                                                                        │
│ 2. WORKSPACE DISPLAY ARRANGEMENT                                       │
│    How should multiple models be arranged on the Counselor's screen?   │
│                                                                        │
│    Layout Mode:                                                        │
│    (o) Side-by-Side (Split Columns) ── Best for comparing two models   │
│    ( ) Tabbed Cards ── Best when 3 or more models are active           │
│    ( ) Primary / Collapsed Secondary ── One main view, others in modal │
│                                                                        │
│    Display Priority (Drag or click to re-order):                       │
│    [ 1. Model 1 (Rules) ] ── Shows in Column 1                         │
│    [ 2. Model 2 (YuKee) ] ── Shows in Column 2                         │
│                                                                        │
├────────────────────────────────────────────────────────────────────────┤
│                                                                        │
│ 3. AUDIENCE VISIBILITY MATRIX                                          │
│    Which actor gets to see which model output?                         │
│                                                                        │
│    Model                       Guidance   Program Head   Applicant     │
│    ───────────────────────────────────────────────────────────────     │
│    Institutional Rules           [x]          [x]           [x]        │
│    YuKee K-Means Radar           [x]          [x]           [ ]        │
│    Bridging Warning Flags        [x]          [x]           [ ]        │
│                                                                        │
│ [ Save Changes ]                                                       │
└────────────────────────────────────────────────────────────────────────┘
```

On the consultation workspace, counselors see an unobtrusive gear icon or link:  
`[ ⚙️ Criteria & Model Settings ]` ── navigates authorized staff directly to `/setup/admission-support`.


## 5. Minimalist Consultation UI Design

To prevent cognitive overload, the consultation view is minimal, scannable, and focused strictly on the decisions the counselor must make.

```
┌────────────────────────────────────────────────────────────────────────┐
│ DELA CRUZ, JUAN A. (APP-2026-0042)                 [Record Decision]   │
│ SHS: STEM · GWA: 88.5                                Status: Advised   │
├────────────────────────────────────────────────────────────────────────┤
│ Overview  ·  Scores  ·  [Admission Support]  ·  Pool  ·  Follow-up     │
├────────────────────────────────────────────────────────────────────────┤
│                                                                        │
│ ┌─ ADMISSION SUPPORT ─────────────────────── [ ⚙️ Setup / Criteria ] ─┐ │
│ │                                                                    │ │
│ │ Student Preference #1: BS Information Technology (BSIT)            │ │
│ │ 🟢 QUALIFIED · All departmental criteria met                       │ │
│ │ Math: 88 (≥80) · Abstract: 90 (≥75) · Quota: 18 seats available    │ │
│ │                                                                    │ │
│ │ [ + Endorse BSIT into Approved Pool ]                              │ │
│ │                                                                    │ │
│ ├────────────────────────────────────────────────────────────────────┤ │
│ │ OTHER PROGRAM AFFINITIES & ALTERNATIVES                            │ │
│ │                                                                    │ │
│ │ • BS Computer Science (BSCS)   🟢 Meets criteria      [+ Add Pool] │ │
│ │ • BS Nursing (BSN)             🟡 Science gap (-3)    [Interview]  │ │
│ │ • BS Accountancy (BSA)         🔴 Math/Verbal missed  [Ineligible] │ │
│ │                                                                    │ │
│ ├────────────────────────────────────────────────────────────────────┤ │
│ │ ADVISORY NOTES & BRIDGING                                          │ │
│ │ • ℹ️ Strong quantitative & abstract profile archetype.             │ │
│ │ • [ ] Require MATH01: Pre-Calculus Summer Workshop (Optional)      │ │
│ └────────────────────────────────────────────────────────────────────┘ │
│                                                                        │
│ Approved Program Pool: [ BS Information Technology (Default) ]         │
│ Action: [ Finalize Pool & Advise Student ]                             │
└────────────────────────────────────────────────────────────────────────┘
```

---

## 6. Implementation & Roadmap Alignment

- **Phase 1 (Immediate Baseline):** Implement the `AdmissionEngineProvider` interface and Provider #1 (Institutional Rules Engine) in pure PHP. Connect the `/setup/admission-support` page to the Setup Hub.
- **Phase 2 (YuKee K-Means Artifact):** When the verified `.joblib` model artifact and parameter manifest are delivered, connect Provider #2 via the Python inference sidecar without altering the frontend or database.
- **Phase 3 (Multi-Modal Extensions):** Add database migrations for versioned Interview Rubrics and Career Inventories as separate optional modalities.