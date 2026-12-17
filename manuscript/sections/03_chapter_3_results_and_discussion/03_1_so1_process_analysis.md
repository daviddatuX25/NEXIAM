# Chapter 3: Results and Discussion

## 3.1 Specific Objective 1: Analysis of the Existing Admission Testing Process

This section presents the empirical findings for Specific Objective 1, examining the operational workflows, administrative handoffs, and procedural bottlenecks of the college admission-testing process at ISPSC Tagudin Campus prior to the development of NEXIAM.

The process analysis was conducted following a descriptive inquiry design, synthesizing primary data from administrative questionnaires, key informant interviews, academic leadership surveys, direct office observations, and applicant journey questionnaires. Initial baseline requirements planning was established through administrative inquiries conducted in June 2026, while applicant journey surveys conducted on 28 August and 29 September 2026 provided iterative user validation and requirements refinement during system development. Table 3.1 details the empirical evidence sources and their recorded dates.

**Table 3.1**  
*Evidence Sources of the SO1 Descriptive Inquiry*

| Source | Evidence Coverage | Date | Operational Contribution |
|---|---|---|---|
| Guidance Workflow Questionnaire (Appendix H) | Guidance Counselor and administrative staff ($n = 2$) | 14 June 2026 | Stencil scoring duration, staffing allocation, marking ambiguities, and result advising volumes. |
| Guidance Follow-up Interview (Appendix H) | Guidance Counselor / Test Administrator ($n = 1$) | 25 June 2026 | Batch scheduling constraints, room limits, inter-office coordination, and past clustering tool usage. |
| Program Head Enrollment Operations Survey (Appendix I) | Academic Program Head ($n = 1$) | 25 June 2026 | Quota communication mechanisms, referral practices, and inter-office coordination requirements. |
| Field Observation & Requirements Validation Brief | Campus administrative workflows | June–July 2026 | Direct office workflow observation, documentary handoffs, and institutional policy verification. |
| Applicant Journey Survey, Round 1 (Appendix G) | Multi-year examinees ($n = 12$) | 28 August 2026 | Retrospective accounts of campus travel burdens, queue times, and information uncertainty across cycles. |
| Applicant Journey Survey, Round 2 (Appendix G) | Enrolled first-year CBME students ($n = 10$) | 29 September 2026 | Current-cycle accounts regarding document verification, social media notices, and enrollment slot conflicts. |

Figure 3.1 illustrates the methodological sequence utilized to map empirical records into operational workflow models and baseline system requirements.

![Evidence-to-process mapping sequence](../../V2_RESOURCES/figures/figure_3_1_evidence_to_process_mapping.png)

**Figure 3.1. Evidence-to-Process-Mapping Sequence for the SO1 Descriptive Inquiry**

Primary records were systematically reviewed by respondent group to reconstruct the actual administrative flow. Figure 3.2 illustrates the reported baseline admission-testing workflow at ISPSC Tagudin Campus, tracing an applicant's journey from paper document submission through face-to-face result release and counseling.

![Reported admission testing workflow](../../V2_RESOURCES/figures/figure_3_2_current_state_flowchart.png)

**Figure 3.2. Summary Flowchart of the Reported Admission-Testing Workflow at ISPSC Tagudin Campus**

In the reported manual workflow, administrative staff schedule examination batches based on available room capacities and pooled physical application folders. Paper ICAT answer sheets are graded by hand using cut-out plastic stencils, after which scores are manually transcribed onto rating certificates. Official results are issued and explained during individual face-to-face advising encounters. Academic department quota status is communicated through informal verbal exchanges or daily updates, functioning as an external information input rather than an integrated operational gate.

To establish structured analysis across the software development lifecycle, the admission-testing process is categorized into four macro-phases and seven operational steps: Phase 1, Application (Step 1: Application submission and Registrar document review); Phase 2, Examination (Step 2: Exam Scheduling; Step 3: Exam Monitoring; Step 4: Scoring and OMR); Phase 3, Release of Results (Step 5: Release Scheduling; Step 6: Day of Release / Encounter, encompassing result issuance, academic advising, and program choice confirmation); and Phase 4, Admission Clearance (Step 7: Clearance and Enrollment handoff). Institutional governance functions—such as cycle dates, room setups, and program offerings—are managed within a dedicated administrative workspace rather than an applicant-facing step.

Empirical inquiry into scoring and result administration revealed severe operational bottlenecks. Both Guidance respondents reported that manual stencil checking requires five or more full working days for a standard examination cycle, requiring two to three trained personnel and resulting in score release delays of up to two weeks. Common grading challenges cited include faint pencil marks, incomplete erasures, and double-marked answers, which require tedious visual inspection. During peak result-release periods, counselors accommodate 70 to 80 applicants per day, with individual advising encounters lasting only 2 to 5 minutes, requiring counselors to mentally synthesize six subtest scores, high school grades, and verbal quota numbers under high cognitive demand (rated 4/5) without persistent digital records or standardized decision support. In the student journey inquiry ($n = 10$), six respondents (60%) reported waiting over 30 minutes in open queues, with several waiting between one and three hours to receive their ratings.

Applicant feedback highlighted significant communication and geographic challenges. Sixty percent of surveyed students resided outside Tagudin (primarily in Santa Cruz and Alilem), incurring substantial transportation costs over multiple campus trips. Seventy percent reported relying on informal social media channels or classmates to verify whether their submitted application requirements had been accepted. For examination scheduling, 70% learned their testing dates exclusively from Facebook announcements, with 30% experiencing short notice or scheduling friction. Furthermore, 20% reported having to change their preferred degree program during enrollment because quotas were full, an outcome exacerbated by the lack of real-time program capacity transparency.

Office coordination between the Guidance Office, Registrar Office, and academic departments relies heavily on informal text messaging, phone calls, and manual paper lists. The absence of persistent digital records generates operational friction during peak enrollment handoffs. These operational concerns were synthesized into five functional mapping categories: FM1 (scoring workload), FM2 (applicant information accessibility), FM3 (session and room coordination), FM4 (advising time constraints and quota visibility), and FM5 (persistence of operational records). Table 3.2 presents the direct traceability mapping linking these field observations to the thirteen functional requirements specified for NEXIAM.

**Table 3.2**  
*Traceability Mapping of SO1 Process Bottlenecks to Functional Requirements*

| Code | Observed Operational Bottleneck | Associated Requirements | Target System Solution |
|---|---|---|---|
| FM1 | Manual stencil scoring requires 5+ working days, causing score release backlogs and staff fatigue. | FR-05, FR-06 | Automated raw score calculation, norm table conversion, and beta OMR image capture. |
| FM2 | Applicants face travel burdens and rely on social media to check application and document status. | FR-01, FR-02, FR-11 | Authenticated web portal, mobile digital passes, and Xiam conversational inquiry support. |
| FM3 | Schedulers manually track batch rosters on loose records, and informal social media announcements cause short notice for examinees. | FR-03, FR-04, FR-11, FR-13 | Centralized session scheduling, room capacity management, and automated schedule notices. |
| FM4 | Counselors evaluate complex multi-subtest scores under high daily volume without standardized decision support or live quota visibility. | FR-07, FR-08, FR-13 | Batch-printed result sheets, TabFM objective course compatibility baseline, and live program quota tracking. |
| FM5 | Administrative records, clearances, and logs exist on loose paper lists vulnerable to loss and dispute. | FR-01, FR-02, FR-12 | Role-Based Access Control, digital counter clearance, and SHA-256 cryptographically chained audit logs. |

```mermaid
flowchart LR
    A["FM1: Scoring Workload"] -->|FR-05, FR-06| R["NEXIAM System Requirements"]
    B["FM2: Applicant Information Gap"] -->|FR-01, FR-02, FR-11| R
    C["FM3: Scheduling Coordination"] -->|FR-03, FR-04, FR-11, FR-13| R
    D["FM4: Advising & Quota Visibility"] -->|FR-07, FR-08, FR-13| R
    E["FM5: Scattered Paper Records"] -->|FR-01, FR-02, FR-12| R
```

**Figure 3.3. Traceability Mapping from Documented SO1 Process Bottlenecks to NEXIAM Functional Requirements**

The qualitative findings also contextualize earlier academic research at ISPSC Tagudin Campus. In the key informant interview, the Guidance Counselor clarified that the ICAT-score clustering model previously developed by Yukee et al. (2025) was never adopted into daily operations because it was engineered as an isolated, retrospective analysis tool without integration into the active registration, examination, and result-release pipeline. This critical operational insight directly informed NEXIAM's architectural design: ensuring that automated scoring, decision support, and quota tracking are embedded as native service components within the live administrative workflow.
