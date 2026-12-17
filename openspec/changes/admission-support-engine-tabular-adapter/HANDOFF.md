# HANDOFF — Admission Support Engine & TabFM Pairwise Adapter

**OpenSpec Change:** `admission-support-engine-tabular-adapter`  
**Status:** COMPLETE — Verified 2026-09-30  
**Date:** 2026-09-30  

## Verification Evidence
- **Pest Feature Tests:** `tests/Feature/Setup/AdmissionSupportSetupTest.php`, `tests/Feature/Admission/AdmissionSupportEngineTest.php`, and `tests/Feature/Consultation/RecordSupplementalEvidenceTest.php` — **14 passed (223 assertions)** verifying immutable evaluation snapshots, supplemental Form 138 evidence recording, 6-axis `applicant_radar` vectors, program `benchmark_radar` cut-offs, and non-mutation state invariants.
- **Python Worker Unit Tests:** `python3 -m unittest discover -s system/docker/inference -p "test_tabpfn_worker.py"` — **9 passed**.
- **Frontend Production Build:** `npm run build` in `system/` — compiled all modified Svelte 5 components with zero errors (`ApplicantAdmissionSupport.svelte`, `SupplementalEvidenceModal.svelte`, `ApplicantEvidenceBar.svelte`, `TabFmConsultationCard.svelte`, `Dashboard.svelte`).
- **PostgreSQL 16 Compose Migrations & Seeding:** `2026_10_03_100000_create_admission_support_snapshots_table` executed cleanly with `UNIQUE(admission_attempt_id, version)` and `academic_cycle_id` foreign keys.
- **Code Style:** `vendor/bin/pint --dirty --format agent` — **passed**.

### Section 5: Consultation Workspace & Snapshot Specifications
- **Immutable Evaluation Snapshots (`admission_support_snapshots`):** Every engine evaluation stores complete JSON deliverable (rankings, drivers, radar vectors, evidence) scoped to cycle with unique attempt/version tracking. Prevents future benchmark or code changes from retroactively corrupting historical consultation evidence.
- **Supplemental Evidence Capture (`POST /consultation/{attempt}/evidence`):** Counselors record verified Form 138 grades (Math, Sci, Eng [75..100]) and vocational activities with counselor attribution and audit logging. Original intake facts and OMR scores remain 100% immutable.
- **Swapped 3-Tab Consultation Workspace:**
  - **Tab 1: Candidate Profile & Assessment:** Candidate demographics, preferences, and clean Standardized Aptitude Scores Table (zero internal database codes, zero normalized rank bars).
  - **Tab 2: Recommendations & Analysis:** Evidence Bar with `[+ Record Supplemental Evidence]`, compact Top 4 Triage with collapsible 5–10 list, and 6-Axis Radar Hexagon.
  - **Tab 3: Referrals & Consultation History:** Academic Department Referrals and attributable consultation logs (redundant program pool removed).
- **Overhauled Decision Modal:**
  - 1-row horizontal action selector (`Endorse Program`, `Refer to Dean`, `Defer Session`).
  - Unified course chooser with advisory circular quota meters (`◐ 84% full`).
  - 1-click alternate addition (`+ Add Alternate Degree Option` immediately appends row).
- **Dashboard Sorting & Pagination:** Unscheduled and Re-Advising queues support live filtering, 4 sort modes (Name A–Z/Z–A, Reference Asc/Desc), and 8-item pagination.
### 6-Axis Aptitude Radar Hexagon Specifications
- **Psychometric Invariant:** Evaluates the 6 standardized ICAT cognitive aptitude areas: `General Ability` (Logic), `Verbal`, `Numerical` (Math), `Spatial`, `Perceptual`, and `Manual Dexterity` on a normalized $0–100$ percentile scale.
- **Dual-Layer Polygon Visualization:**
  - **Polygon 1 (Applicant Actual):** Solid Indigo polygon (`#4f46e5`) plotted from released scores in `ScoreRecord`.
  - **Polygon 2 (Program Benchmark Cutoff):** Dashed Emerald polygon (`#059669`) plotted dynamically from the selected program's Tier 4/3 benchmark in `admission_benchmark_sets`.
- **Interactive Counseling Triage:** Clicking any program in the ranked list immediately shifts the benchmark polygon and updates the 6-axis surplus/deficit readout (`+Delta` emerald badge vs `-Delta` amber badge).
## Demo Credentials & Seed Commands

### Seed / Reset Commands
```bash
cd system
docker compose exec -T app php artisan migrate --force
docker compose exec -T app php artisan db:seed --class=DatabaseSeeder --force
docker compose exec -T app php artisan db:seed --class=AdmissionSupportDemoSeeder --force
```

### Staff & Applicant Logins
| Role | Email | Password | Starting URL |
|---|---|---|---|
| **Guidance Counselor** | `guidance.counselor@nexiam.test` | `password` | `/consultation` |
| **Program Head (BSN)** | `program.head.bsn@nexiam.test` | `password` | `/program-head` |
| **Registrar Clerk** | `registrar.clerk@nexiam.test` | `password` | `/admissions` |

### Feature URLs
- **Admission Support Models Hub:** `/setup/admission-support` (Overview hub with dedicated studio hero cards for registered decision-support models)
- **TabFM Dedicated Calibration Studio:** `/setup/admission-support/tabfm` (Full workspace for cycle benchmarks, 60fps live reactive sandbox with instant dial recalculation, and runtime driver status)
- **YuKee K-Means Dedicated Studio:** `/setup/admission-support/yukee` (Grounded in ISPSC Tagudin research by Yukee et al. 2025: model artifact dropzone, 3 discovered learner clusters, and program alignment)
- **Main System Setup Hub:** `/setup` (Includes Admission Decision Support & Benchmarks under the readiness checklist)
- **Consultation Dashboard:** `/consultation`
- **Applicant Consultation Workspace (with TabFM Card 1 & YuKee Standby Card 2):** `/consultation/applicants/{attempt}`
- **Standalone Offline Benchmark Studio (for Psychometrician Campus Interview):** `/admission-benchmark-studio.html`
