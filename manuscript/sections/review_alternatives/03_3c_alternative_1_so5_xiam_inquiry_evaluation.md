# 3.3C Alternative 1: Specific Objective 5: Xiam Read-Only Admission Inquiry Evaluation

This section presents the evaluation structure and interface documentation for Specific Objective 5. In Specific Objective 1, seven of the ten first-year CBME respondents reported relying on Facebook Messenger or classmates to check whether their requirements were accepted, and open-ended responses asked for clearer instructions on admission requirements and exam procedures (FM2). NEXIAM provides a read-only inquiry function for signed-in applicants (FR-11, FR-13).

```mermaid
flowchart LR
    subgraph INPUT["Input"]
        I1["• Predefined Admission Question<br/>• Synthetic Applicant Context<br/>• Approved Reference Document"]
    end
    subgraph PROCESS["Process"]
        P1["• Read-Only Inquiry Routing<br/>• Source Availability Check<br/>• Reply Generation"]
    end
    subgraph OUTPUT["Output"]
        O1["• Applicant Inquiry Reply<br/>• Source Match Classification<br/>  (Supported, Partial, Unsupported,<br/>   or Unavailable)"]
    end
    INPUT ==> PROCESS ==> OUTPUT
```

**Figure 3.6.** IPO diagram of the Xiam read-only admission inquiry check.

Figure 3.6 shows how each predefined admission-requirements question is checked in a synthetic applicant account. Before running the test, the researchers pair each question with its approved reference document and reference answer. After the inquiry is submitted, the returned reply is compared line by line against the reference document. If an approved reference document is not enabled for the applicant inquiry route in the evaluated build, that question is logged as source-unavailable rather than scored as a factual match.

### Plate 16: Applicant Admission Inquiry and Reply View (Xiam)

[PLATE 16: Applicant admission inquiry view. Insert a verified screenshot from the synthetic applicant account showing the supplied admission-requirements question and reply.]
> **Slot metadata (working note):**
> - **Brief:** Capture the signed-in synthetic applicant inquiry view used in Student task A3, showing the question and reply with synthetic data only.
> - **Source:** This section, Plate 16; Student task A3 in Appendix N.
> - **Confirm:** Verify whether the reply comes from an enabled approved source or displays an unavailable-source notice in the evaluated build.

**Plate 16.** Applicant Admission Inquiry and Reply View (Xiam).

Plate 16 shows the admission inquiry panel in the applicant portal. A signed-in applicant enters an admission-requirements question and receives a read-only reply without modifying application or examination records.

Table 3.5C reserves the results of the predefined admission-inquiry check sheet for Specific Objective 5.

**Table 3.5C**  
*Xiam Read-Only Admission Inquiry Check Results*

| Question category | Questions in test set | Source available in evaluated build | Replies matching reference source (%) | Partially supported replies | Unsupported or incorrect replies | Appropriately reported as unavailable |
|---|---:|---:|---:|---:|---:|---:|
| Documentary requirements and submission steps | [Insert] | [Insert] | [Insert] | [Insert] | [Insert] | [Insert] |
| Examination schedule and permit instructions | [Insert] | [Insert] | [Insert] | [Insert] | [Insert] | [Insert] |
| Result release and consultation procedures | [Insert] | [Insert] | [Insert] | [Insert] | [Insert] | [Insert] |
| **Total** | **[Insert]** | **[Insert]** | **[Insert]** | **[Insert]** | **[Insert]** | **[Insert]** |
> **Slot metadata (working note):**
> - **Brief:** Report researcher-run inquiry check counts by question category, separating source-available questions from source-unavailable cases.
> - **Source:** Section 2.5 Alternative 1 inquiry check sheet and Section 2.6 Alternative 1 SO5 analysis.
> - **Confirm:** Keep student TAM ratings (STU-PU-02, STU-PEOU-02) in Section 3.3D; do not substitute perception scores for factual-accuracy counts.

[EVIDENCE: Populate Table 3.5C from the completed inquiry check sheets. Identify the model/provider configuration, the reference documents loaded in the evaluated build, and whether applicant corpus retrieval was enabled or blocked.]
