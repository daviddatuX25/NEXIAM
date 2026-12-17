# 3.3B Alternative 1: Specific Objective 4: Advisory Admission-Support Integration Evaluation

This section presents the evaluation structure and interface documentation for Specific Objective 4. In Specific Objective 1, Guidance personnel reported handling 70 to 80 result-release visits per day within two- to five-minute counseling windows, and noted that an earlier score-clustering study was not used because it stood outside the admission workflow (FM4). NEXIAM embeds an advisory program-match card directly inside the consultation workspace (FR-07, FR-08).

```mermaid
flowchart LR
    subgraph INPUT["Input"]
        I1["• Finalized 0–100 Subtest Scores<br/>• Senior High School Strand & GWA<br/>• Versioned Benchmark Table<br/>  (Cutoff, Regular, Honors)"]
    end
    subgraph PROCESS["Process"]
        P1["• Input Scale & Readiness Check<br/>• TabFM / TabPFN Pairwise Comparison<br/>• Model & Benchmark Version Logging"]
    end
    subgraph OUTPUT["Output"]
        O1["• Ranked Course Match Index (0–100)<br/>• Six-Axis Aptitude Comparison Chart<br/>• Uncommitted Staff Decision Controls"]
    end
    INPUT ==> PROCESS ==> OUTPUT
```

**Figure 3.5.** IPO diagram of the advisory admission-support integration check.

Figure 3.5 shows how the TabFM workspace prepares program-match information for the counselor. The service reads the applicant's finalized 0 to 100 subtest scores, Senior High School strand, and GWA, compares them against the active versioned benchmark table using the `tabpfn_pytorch` worker, and returns a ranked Course Match Index (0 to 100) with a six-axis radar chart. If the model service or benchmark approval is unavailable, the screen shows an unavailable status rather than generating a fallback score, and the counselor continues the session manually.

### Plate 9: Advisory Program-Match Review (TabFM / TabPFN Decision Support)

[PLATE 9: Program-match review. Insert a verified screenshot with synthetic/redacted data and identify the model/provider and benchmark version shown.]
> **Slot metadata (working note):**
> - **Brief:** Capture Guidance's program-match card and six-axis comparison chart with synthetic/redacted data.
> - **Source:** This section, Plate 9; Guidance task C3 in Appendix N.
> - **Confirm:** Match the displayed 0–100 aptitude scale, benchmark anchors (Cutoff, Regular, Honors), and model version to the evaluated build.

**Plate 9.** Advisory Program-Match Review (TabFM / TabPFN Decision Support).

Plate 9 shows the advisory program-match card inside the Guidance consultation record. It displays the ranked Course Match Index (0 to 100) for the campus degree programs, compares the applicant's six aptitude scores against the selected program's Cutoff, Regular, and Honors benchmark anchors, and leaves the endorsement decision to the counselor.

Table 3.5B reserves the results of the predefined integration test cases for Specific Objective 4.

**Table 3.5B**  
*Advisory Admission-Support Integration and Rule-Adherence Check Results*

| Predefined check category | Cases run | Expected system behavior | Cases matching expected behavior (%) | Observed output and recorded limitation |
|---|---:|---|---:|---|
| Complete applicant profile with active synthetic benchmark | [Insert] | Reads designated subtest scores, strand, and GWA; returns ranked 0–100 CMI values | [Insert] | [Insert model/checkpoint ID, benchmark version, and synthetic-data note] |
| Provenance and version logging | [Insert] | Records model version, checkpoint hash, benchmark version, and input snapshot | [Insert] | [Insert] |
| Missing, incompatible, or unapproved input / service unavailable | [Insert] | Rejects incompatible scales or shows unavailable status without fallback scores | [Insert] | [Insert] |
| Preservation of human decision authority | [Insert] | Viewing recommendations creates no automatic endorsement or quota change | [Insert] | [Insert] |
> **Slot metadata (working note):**
> - **Brief:** Report the researcher-run conformance checks for input handling, version logging, failure handling, and human decision control.
> - **Source:** Section 2.5 Alternative 1 admission-support check sheet and Section 2.6 Alternative 1 SO4 analysis.
> - **Confirm:** Label the benchmark table as synthetic unless institutional norm calibration and approval are completed before evaluation.

[EVIDENCE: Populate Table 3.5B from the completed admission-support check sheets. State the evaluated build, `tabpfn` package/checkpoint identity, benchmark set version, and whether the benchmark values are synthetic software fixtures.]
