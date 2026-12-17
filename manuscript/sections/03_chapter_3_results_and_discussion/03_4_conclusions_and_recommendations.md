# Chapter 3: Results and Discussion

## 3.4 Conclusions

Based on the empirical findings, software engineering deliverables, and user evaluation results, the following conclusions are established across the three Specific Objectives:

**1. Analysis of Existing Admission Testing Processes (Specific Objective 1).**  
The descriptive inquiry established that the admission-testing process at ISPSC Tagudin Campus prior to NEXIAM was severely constrained by manual, paper-dependent workflows. Hand-scoring of ICAT answer sheets using cut-out plastic stencils required five or more full working days, pulling all available testing staff into manual checking and delaying score releases by up to two weeks. Examination scheduling relied on informal social media channels and text messaging, creating notification friction and travel burdens for the sixty percent of applicants residing in outlying provincial municipalities. During post-examination encounters, counselors accommodated peak volumes of 70 to 80 applicants daily with interviews lasting only two to five minutes, offering oral course advice without persistent records or real-time departmental quota transparency. These findings confirmed the urgent institutional need for a centralized, role-governed digital testing platform.

**2. System Requirements and Rapid Application Development (Specific Objective 2).**  
NEXIAM was successfully designed, developed, and deployed following the Rapid Application Development (RAD) lifecycle to directly resolve the documented operational bottlenecks. The platform fulfills thirteen core functional requirements (FR-01 to FR-13) structured across the four admission macro-phases: Application, Examination, Release of Results, and Admission Clearance. The system successfully centralizes application credential verification under authoritative NOA tracking, automates subtest raw score calculations and Guidance norm conversions through configurable test kits, delivers advisory Course Match Index (0–100%) indicators via an in-context tabular foundation model adapter (TabFM), supports policy-grounded inquiry assistance via Xiam under a propose-and-confirm safety constraint, and maintains tamper-evident auditability through an append-only SHA-256 cryptographically chained event ledger.
**3. Technology Acceptance Evaluation (Specific Objective 3).**
The 79 valid completed evaluations produced pooled descriptive means of PU = 4.28 ($SD = 0.62$), PEOU = 4.07 ($SD = 0.69$), and overall acceptance = 4.18 ($SD = 0.65$), interpreted as **Agree / High Acceptance**. For PU, the group means were Registrar 4.75 ($n = 3$), Guidance 4.67 ($n = 3$), and first-year students 4.24 ($n = 73$); for PEOU they were 4.67, 4.56, and 4.03, respectively. The student component was purposively focused on first-year evaluators with recent admission-cycle experience. Its 73 complete responses were CAS 35, CBME 31, and CTE 7; the conclusion summarizes acceptance among these evaluators, with no separate college-level comparison.

---

## 3.5 Recommendations

Based on the empirical findings, system development records, and user evaluation, the following recommendations are offered for institutional policy, counseling practice, and future technical research:

**1. Staged Institutional Adoption.**  
The college administration should consider a staged pilot deployment of the unified NEXIAM platform for the upcoming admission cycle at ISPSC Tagudin Campus. Operational implementation should follow the standard institutional workflow: digital application submission with on-the-spot Notice of Admission (NOA) issuance, room-capacity examination scheduling, automated subtest scoring, face-to-face release of results with advisory course matching, and digital counter clearance.

**2. Automated Post-Admission Data Portability Pipeline.**  
To eliminate repetitive manual re-encoding between post-admission clearance and formal college enrollment, the institution should establish a standardized digital export-and-ingestion pipeline. Cleared applicant records—encompassing verified demographic data, Senior High School credentials, NOA identifiers, and officially endorsed degree programs—should be formatted for direct programmatic export into the campus Student Information System (SIS) and enrollment databases, mitigating transcription errors and accelerating student registration during enrollment peak periods.

**3. Institutional Admin Office Governance and Advisory Quota Planning.**  
The campus administration should formally activate the Institutional Admin Office workspace to centralize master catalog governance—including academic cycle calendaring and degree program offerings—separating administrative policy setup from front-line counter duties. Furthermore, academic leadership (Deans and Program Heads) should institutionalize the Advisory Quota Baseline (Planned Capacity versus Actual Cleared) to capture real applicant demand, using recorded variance data to justify faculty resource distribution and course section allocations.

**4. Exploratory Integration of Career Interest Profiling.**  
The Guidance Office should explore extending the assessment battery by standardizing and validating career interest profiling instruments, such as the Career Interest Inventory (RIASEC). Once institutionally calibrated alongside the cognitive ICAT battery, vocational interest indicators should be integrated into the Day of Release advising interface, enabling counselors to present both cognitive aptitude and vocational inclination during academic advising sessions.

**5. Annual Archival and Freezing of Norm Conversion Packages.**  
The Guidance Office should establish a formal operational protocol for annually archiving and freezing test norm conversion tables per academic cycle. Decoupling test instruments from annual norm reference tables ensures longitudinal comparability across applicant cohorts while preventing retrospective score corruption when institutional passing bands are recalibrated.

**6. Multi-Year Longitudinal AI Exemplar Benchmarking.**  
Future educational technology research should compile multi-year longitudinal benchmark exemplar datasets drawn from successful third-year and fourth-year college students, as well as institutional graduates. By tracking correlations between initial admission aptitude stanines, advanced major course competencies, degree completion rates, and professional licensure examination results, future tabular foundation model architectures can dynamically generate calibrated curriculum suitability thresholds.

**7. External Educational Registry Integration.**  
Future engineering efforts should investigate secure API integration with national educational data registries (such as Department of Education and Commission on Higher Education databases) to enable automated verification of Learner Reference Numbers (LRN) and secondary academic credentials, further minimizing document tampering risks.

**8. Continued Software and Hardware Development of Optical Mark Recognition.**  
While NEXIAM successfully established the automated scoring engine and the architectural prototype for bubble-sheet processing, future research and institutional developers should prioritize the continued development and physical rollout of the optical mark recognition (OMR) capture pipeline. Subsequent engineering efforts should execute extensive physical hardware qualification benchmarks—testing bubble detection accuracy across diverse commercial scanner models, varying paper stock weights, and image capture devices under fluctuating ambient lighting conditions—to transition the exploratory prototype into a fully production-calibrated automated scoring workflow for campus-wide testing.
