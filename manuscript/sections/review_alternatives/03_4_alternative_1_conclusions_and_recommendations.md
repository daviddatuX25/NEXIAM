# 3.4 Alternative 1: Conclusions and Recommendations

The conclusions and recommendations follow the six Specific Objectives. Baseline process findings from Specific Objective 1 are summarized below, while the conclusion statements for Specific Objectives 2 to 6 remain reserved until the technical check sheets and TAM evaluation sessions are completed.

## 3.4 Conclusions

### Specific Objective 1: Existing Admission-Testing Process

The Guidance Office inquiry records five or more working days for one cycle of manual stencil scoring, with two to three staff assigned, and peak result-release consultation volumes of 70 to 80 applicants per day. In the separate first-year CBME applicant survey batch (n = 10), six respondents (60%) reported living outside Tagudin, seven (70%) reported relying on Facebook Messenger or classmates to check whether their requirements were accepted, three (30%) reported scheduling friction, and two (20%) reported changing from their first-choice program because its quota was closed. These baseline records identify the scoring workload, status-information, scheduling, and advising concerns that guide Specific Objectives 2 to 5, while remaining bounded to the cited respondent groups.

[EVIDENCE: Reconcile the schedule-channel and consultation-wait counts between Appendix G and the raw September 29, 2026 CSV export before finalizing the Specific Objective 1 summary.]

### Specific Objective 2: System Requirements and RAD Development

The baseline inquiry established thirteen functional requirements (FR-01 to FR-13) covering online and counter application intake, staff-managed examination scheduling, examination roster attendance, OMR answer-sheet scoring, advisory program matching, face-to-face result release, departmental coordination, admission clearance, and audit logging. Developing NEXIAM through the four RAD phases integrated these workflows into a single role-governed web platform for the Registrar Office, Guidance Office, academic leaders, and applicants.

[EVIDENCE: Complete the Specific Objective 2 conclusion after reconciling the final use-case mapping, design figures (Appendices C–F), and verified interface plates.]

### Specific Objective 3: Optical Mark Recognition (OMR) Answer-Sheet Scoring

The conclusion for Specific Objective 3 will summarize the item-reading agreement, flagged or rejected items, and score matches recorded on the OMR comparison sheet (Table 3.5A), keeping generated digital answer sheets separate from any photographs of printed answer sheets.

[EVIDENCE: Complete after Table 3.5A is populated from the evaluated build.]

### Specific Objective 4: Advisory Admission-Support Integration

The conclusion for Specific Objective 4 will summarize the conformance test results for the TabFM / TabPFN counseling card (Table 3.5B), covering designated score and GWA inputs, versioned benchmark logging, unavailable-state handling, and preservation of staff decision control under synthetic benchmark conditions.

[EVIDENCE: Complete after Table 3.5B is populated from the evaluated build.]

### Specific Objective 5: Xiam Read-Only Admission Inquiry

The conclusion for Specific Objective 5 will summarize the accuracy and source-support counts for predefined admission-requirements questions in the synthetic applicant account (Table 3.5C), separating questions backed by loaded reference documents from source-unavailable cases.

[EVIDENCE: Complete after Table 3.5C is populated from the evaluated build.]

### Specific Objective 6: User Acceptance (TAM)

The conclusion for Specific Objective 6 will summarize Perceived Usefulness and Perceived Ease of Use separately for Registrar personnel, Guidance personnel, Academic Program Heads or Deans, and first-year students (Tables 3.5 to 3.7).

[EVIDENCE: Complete after the TAM evaluation sessions and Tables 3.5 to 3.7 are finalized.]

## 3.5 Recommendations

Based on the baseline process findings, system architecture, and study limitations, the researchers present the following recommendations:

1. **Staged Campus Pilot.** ISPSC Tagudin Campus may conduct a pilot run of NEXIAM during an upcoming admission cycle using staff-managed examination scheduling, prepared answer-sheet scoring, face-to-face result release with printed rating sheets, and Registrar admission clearance.
2. **Physical Answer-Sheet and Camera Qualification (for SO3).** Before using camera-based OMR scoring on live examination batches, future researchers and Guidance staff should test printed answer sheets across local printer models, paper stocks, and mobile capture devices under varied room lighting to complete physical scanner qualification.
3. **Institutional Norm Calibration and Multi-Year Benchmark Building (for SO4).** Before treating Course Match Index values as institutionally calibrated norms, the Guidance Office and academic departments should compile approved multi-year student performance records, validate subtest conversion tables on the 0 to 100 scale, and confirm formal model licensing for operational deployment.
4. **Approved Policy Corpus Publication for Applicant Inquiries (for SO5).** Before enabling open applicant inquiry retrieval in production, the Registrar and Guidance Offices should publish verified cycle dates, documentary checklists, and examination rules into the approved knowledge base so that Xiam replies draw only from current institutional policies.
5. **Enrollment System Data Export.** Future developers may add a structured export from the Registrar admission-clearance list into the campus enrollment system so that verified applicant records do not need to be re-encoded during registration.
