# [DRAFT - UNDER REVIEW] NEXIAM Admission Support & Course Triage Manuscript Sections
**Date:** 2026-10-10  
**Status:** DRAFT WORKING COPY — Prepared for manuscript integration (Chapters 1 to 3)  
**Style Standard:** Anti-AI writing profile (No em dashes, no AI buzzwords, no textbook definition dumps, no code-level CQRS jargon, varied rhythm)

---

## 1. Chapter 1: Background of the Study (Insertion / Revision)
*(Position: Under local institutional precedents, contextualizing Yukee et al. and Ballesteros et al. with modern foundation model decision support)*

Institutional research at ISPSC Tagudin Campus has already established that student profiles can be clustered systematically. Yukee et al. (2025) confirmed that K-Means clustering could classify applicants using local entrance examination scores, while Ballesteros et al. (2025) grouped first-year students using Grade 12 General Weighted Average and socioeconomic background. Both studies, however, treated applicant profiling as a retrospective research exercise rather than an active tool for daily counseling. When guidance staff interview applicants, they evaluate incoming credentials manually, cross-referencing exam percentiles with high school records from memory.

Automating this review requires balancing accuracy with practical data constraints. Traditional machine learning models demand thousands of historical training records and fixed data tables, an approach that risks compounding past admission biases while failing whenever secondary records are missing (Van Busum & Fang, 2025). Rather than fitting an unvalidated model on small local cohorts, educational data systems can apply pre-trained tabular foundation models through in-context evaluation (Hollmann et al., 2025). This method evaluates an applicant's academic standing and exam percentiles against approved institutional benchmarks in a single forward calculation. The system provides immediate decision-support triage during post-exam counseling while leaving final placement decisions in the hands of the counselor.

---

## 2. Chapter 1: Scope and Limitations of the Study (Block SO2-D Revision)
*(Position: Scope & Limitations, defining the course triage and decision-support boundaries)*

The course triage and decision-support module is restricted to generating advisory guidance indicators during post-examination counseling. It holds no autonomous authority to admit applicants, reject candidates, modify department quotas, or confirm enrollments. All final placement decisions remain the sole responsibility of the Guidance Counselor.

The module enforces a strict separation between objective academic triage and qualitative career alignment advisory:

1. *Core Academic Feature Set (The Clean 8):* The automated predictive model evaluates applicant suitability using eight standardized indicators: Senior High School academic strand, Grade 12 General Weighted Average (GWA), and six norm-referenced cognitive subtest percentiles (Logic, Verbal, Quantitative, Spatial, Memory, and Language) from the institutional entrance examination. Granular high school subject grades (such as Mathematics, Science, and English) were deliberately excluded from the core inference matrix to eliminate inter-school grading disparities and teacher-level evaluation variance across secondary feeder institutions.

2. *Vocational Interest Advisory (Holland RIASEC):* Career interest exploration is decoupled from automated admission scoring. The system incorporates an exploratory vocational alignment module adapted from the Department of Education (DepEd) National Career Assessment Examination (NCAE) Occupational Interest Inventory (OII) taxonomy (DepEd Memorandum No. 108, s. 2025). Institutional degree program profiles are anchored to target Holland codes derived from Commission on Higher Education (CHED) Memorandum Orders and the Philippine Qualifications Framework (PQF / RA 10647). This exploratory profile functions solely as a qualitative counseling aid and does not influence the automated Course Match Index (CMI).

3. *Institutional Program Boundary:* The decision-support system is calibrated strictly for the undergraduate degree programs offered at ISPSC Tagudin Campus: Bachelor of Science in Information Technology (BSIT), Bachelor of Secondary Education (BSEd), Bachelor of Elementary Education (BEEd), Bachelor of Physical Education (BPEd), Bachelor of Science in Business Administration (BSBA), Bachelor of Science in Entrepreneurship (BSEntrep), Bachelor of Science in Mathematics (BSMath), Bachelor of Arts in English Language (BA-EL), Bachelor of Arts in Psychology (BA-Psych), Bachelor of Arts in Social Science (BASS), and Bachelor in Public Administration (BPA).

---

## 3. Chapter 2: Review of Related Literature (Course Routing & Recommender Systems)
*(Position: Literature review subsection covering student course recommendation models)*

Course routing systems have historically relied on unsupervised clustering or classical supervised classification. In student preference modeling, Tan (2025) showed that K-Means optimization could group course preferences effectively, mirroring the local findings of Yukee et al. (2025) at ISPSC Tagudin Campus. While clustering identifies natural aptitude patterns, it remains descriptive and cannot directly recommend degree programs without secondary lookup rules. Supervised classifiers attempt to bridge this gap, yet they require large, balanced datasets from past cohorts (Mittal & Malhotra, 2026). In state college campuses where annual cohorts rarely exceed one thousand applicants, training supervised algorithms locally introduces severe risks of overfitting to idiosyncratic grading standards from previous terms.

Recent developments in tabular foundation models resolve this operational tension. Tabular Prior-data Fitted Networks, or TabPFN, apply transformer-based in-context learning to structured tables without requiring gradient-based parameter updates on local data (Hollmann et al., 2025). Because the model is pre-trained across synthetic data distributions, it evaluates new candidate profiles against a curated set of approved institutional exemplars in milliseconds. By restricting the tabular input matrix to the eight defensible academic and cognitive indicators (the Clean 8), the model avoids distortion from teacher-assigned grades and missing elective marks.

In vocational guidance, Holland's Hexagonal Model of Occupational Themes (RIASEC) provides a widely recognized paradigm for measuring person-environment congruence. In the Philippine basic education curriculum, the Department of Education institutionalized this framework as CORE-A of the National Career Assessment Examination (DepEd Memorandum No. 108, s. 2025). Aligning tertiary degree programs with official Holland typologies under CHED curricular policies provides counselors with an interpretable tool for career advising, ensuring that vocational exploration complements rather than contaminates objective cognitive evaluation.

---

## 4. Chapter 3: System Architecture & Methodology (Course Triage Module Specification)
*(Position: Specific Objective 2 / System Design section describing the admission decision-support module)*

The Course Triage and Decision Support Module operates as an advisory component within the Guidance Office counseling interface. It translates raw examination performance and prior academic achievement into structured placement indicators, assisting counselors during post-exam applicant interviews.

The module operates across two decoupled, complementary analytical pipelines:

1. *Quantitative Academic Suitability Pipeline (TabPFN Inference):* Evaluates the applicant vector $[GWA, Strand, P_{logic}, P_{verbal}, P_{quant}, P_{spatial}, P_{memory}, P_{language}]$ against verified curriculum benchmark profiles approved by college academic leadership. The model performs in-context Bayesian inference in a single forward pass, generating a calibrated 0 to 100 percent Course Match Index (CMI) reflecting multi-dimensional cognitive and academic preparedness across all campus programs.

2. *Qualitative Vocational Congruence Pipeline (Holland Radar Hexagon):* Evaluates self-reported activity preferences from an 18-item DepEd-aligned vocational catalog into an emergent RIASEC affinity profile. The interface visualizes this vector alongside the degree program's official CHED/PQF target Holland code on an interactive 6-vertex radar hexagon (Realistic, Investigative, Artistic, Social, Enterprising, Conventional), giving counselors immediate qualitative insight into career congruence.

The 11 undergraduate offerings of ISPSC Tagudin Campus are mapped to national regulatory standards:
- BSIT: Investigative · Realistic (IR), anchored to CHED CMO No. 25, s. 2015.
- BSEd: Social · Artistic (SA), anchored to CHED CMO No. 75, s. 2017.
- BEEd: Social · Artistic (SA), anchored to CHED CMO No. 74, s. 2017.
- BPEd: Realistic · Social (RS), anchored to CHED CMO No. 80, s. 2017.
- BSBA: Enterprising · Conventional (EC), anchored to CHED CMO No. 17, s. 2017.
- BSEntrep: Enterprising · Conventional (EC), anchored to CHED CMO No. 18, s. 2017.
- BSMath: Investigative · Conventional (IC), anchored to CHED CMO No. 48, s. 2017.
- BA-EL: Artistic · Social (AS), anchored to CHED CMO No. 24, s. 2017.
- BA-Psych: Social · Investigative (SI), anchored to CHED CMO No. 34, s. 2017.
- BASS: Social · Investigative (SI), anchored to CHED Social Science Discipline Standards / DepEd CGP HUMSS Social Sciences Alignment.
- BPA: Enterprising · Social (ES), anchored to CHED CMO No. 06, s. 2010.

In accordance with institutional policy (BR-024), all system recommendations remain advisory. The system maintains an immutable audit log whenever a guidance counselor accepts, alters, or overrides a placement recommendation.
