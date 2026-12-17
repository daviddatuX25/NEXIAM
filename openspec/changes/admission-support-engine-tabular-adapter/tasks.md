## 1. OpenSpec & Database Foundation

- [x] 1.1 Create OpenSpec change package under `openspec/changes/admission-support-engine-tabular-adapter/`.
- [x] 1.2 Create migration `system/database/migrations/2026_09_30_100000_create_admission_benchmark_tables.php` and Eloquent models (`AdmissionBenchmarkSet`, `AdmissionBenchmarkFeature`, `AdmissionBenchmarkExemplar`, `AdmissionBenchmarkExemplarValue`, `AdmissionBenchmarkActivation`).

## 2. Pluggable Admission Engine SPI, CQRS Actions & Python Worker

- [x] 2.1 Implement `AdmissionEngineProvider` contract, DTOs (`AdmissionInputPayload`, `EngineEvaluationResult`, `ProgramCompatibilityItem`), `TabFmPairwiseProvider`, `YuKeeKMeansProvider`, and `AdmissionEngineRegistry` in `system/app/AdmissionEngine/`, plus `system/config/admission_engine.php`.
- [x] 2.2 Implement CQRS Actions (`ImportAdmissionBenchmarkSet`, `ActivateAdmissionBenchmarkSet`) and `AdmissionBenchmarkSeeder` (seeding the 10 ISPSC Tagudin degree programs with pairwise exemplars and wiring into `AdmissionSupportDemoSeeder`).
- [x] 2.3 Create standalone Python TabPFN pairwise inference module `system/docker/inference/tabpfn_worker.py` and unit test suite `system/docker/inference/test_tabpfn_worker.py` without touching OMR `server.py`.

## 3. Consultation Workspace Wiring & Verification

- [x] 3.1 Wire `ConsultationAdmissionSupportQuery` and `ApplicantAdmissionSupport.svelte` to render Card 1 (`TabFM Course Match Index` with ranked compatibility bars, driver badges, and modality coverage) and Card 2 (`YuKee / K-Means compatibility` in standby).
- [x] 3.2 Write and run Pest feature/unit tests (`AdmissionSupportEngineTest.php`), run Python worker unit tests, format with Laravel Pint, update `HANDOFF.md`, and complete code review.

## 4. 6-Axis Aptitude Radar Hexagon & Dynamic Program Benchmarking

- [x] 4.1 Enrich DTOs (`ProgramCompatibilityItem`, `EngineEvaluationResult`) and `TabFmPairwiseProvider` with 6-axis canonical radar vectors (`applicant_radar` and `benchmark_radar` per program).
- [x] 4.2 Wire `ConsultationAdmissionSupportQuery` to forward `applicant_radar` and `benchmark_radar` in consultation view payload.
- [x] 4.3 Create pure SVG Svelte 5 component `AptitudeRadarHexagon.svelte` with dual overlapping polygons, concentric webs, and surplus/deficit delta indicators.
- [x] 4.4 Integrate Hexagon into `TabFmConsultationCard.svelte` with interactive program selection and real-time benchmark transitions.
- [x] 4.5 Verify with Pest feature tests (`AdmissionSupportEngineTest.php`), Laravel Pint formatting, and update `HANDOFF.md`.

## 5. Evaluation Snapshots, Supplemental Evidence & Consultation Workspace Overhaul

- [x] 5.1 Create migration and model for immutable `admission_support_snapshots` table scoped to `academic_cycle_id` with `UNIQUE(admission_attempt_id, version)`.
- [x] 5.2 Implement `RecordSupplementalEvidence` Action, FormRequest, and route `POST /consultation/{attempt}/evidence` with attribution and audit event.
- [x] 5.3 Replace simulation drawer with `SupplementalEvidenceModal.svelte` and update `ApplicantEvidenceBar.svelte` with `[+ Record Supplemental Evidence]`.
- [x] 5.4 Consolidate `ApplicantAdmissionSupport.svelte` into swapped 3-tab layout (Tab 1: Profile & Assessment, Tab 2: Recommendations & Analysis, Tab 3: Referrals & Logs) with clean scores table.
- [x] 5.5 Overhaul Decision Modal with 1-row horizontal action selector, unified course chooser with circular quota meter, and 1-click alternate addition.
- [x] 5.6 Add client-side sorting and pagination on Consultation Dashboard queue tables.
