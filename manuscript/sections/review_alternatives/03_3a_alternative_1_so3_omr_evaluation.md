# 3.3A Alternative 1: Specific Objective 3: Optical Mark Recognition (OMR) Answer-Sheet Scoring Evaluation

This section presents the evaluation structure and interface documentation for Specific Objective 3. In Specific Objective 1, Guidance personnel reported that manual stencil checking of paper answer sheets takes five or more working days per admission cycle (FM1). NEXIAM addresses this step through an Optical Mark Recognition (OMR) scoring pipeline (FR-05, FR-06). Technical comparison data remain pending until the researcher-run answer-sheet check sheet is completed on the evaluated build.

```mermaid
flowchart LR
    subgraph INPUT["Input"]
        I1["• Prepared Answer Sheet<br/>  (Digital Sheet or Photo)<br/>• Approved Template Mapping<br/>• Independent Answer Key"]
    end
    subgraph PROCESS["Process"]
        P1["• Page Alignment Check<br/>• Bubble Mark Reading<br/>• Unread / Ambiguous Flagging<br/>• Subtest Score Calculation"]
    end
    subgraph OUTPUT["Output"]
        O1["• Read Item Answers<br/>• Flagged or Rejected Items<br/>• Subtest Raw and Final Scores<br/>• OMR Comparison Sheet Log"]
    end
    INPUT ==> PROCESS ==> OUTPUT
```

**Figure 3.4.** IPO diagram of the OMR answer-sheet scoring evaluation.

Figure 3.4 shows how each prepared answer sheet is checked against its independent answer key. Before running the system, the researchers record the intended answer for every item and calculate the reference subtest scores. After the sheet is processed, the system output is logged on the OMR comparison sheet without changing the reference key. Generated digital answer sheets and photographs of printed answer sheets are recorded in separate rows so that digital software tests are not mistaken for physical scanner qualification.

### Plate 6: Computer-Vision OMR Scoring Interface

[PLATE 6: Scoring interface. Insert a verified screenshot with synthetic/redacted data.]
> **Slot metadata (working note):**
> - **Brief:** Capture the prepared-sheet OMR scoring screen with synthetic/redacted data, showing the uploaded sheet, alignment status, and extracted subtest scores.
> - **Source:** This section, Plate 6; Guidance task C2 in Appendix N.
> - **Confirm:** Verify displayed behavior; item agreement and score match counts require Table 3.5A records.

**Plate 6.** Computer-Vision OMR Scoring Interface.

Plate 6 shows the Guidance Office OMR scoring screen. Staff select a prepared answer sheet, run the page-alignment and bubble-reading pipeline, and view the extracted item answers and subtest scores.

### Plate 7: Mark Review and Exception Handling View

[PLATE 7: Mark review interface. Insert a verified screenshot only if available in the evaluated build; use synthetic/redacted data.]
> **Slot metadata (working note):**
> - **Brief:** Capture the mark-review or rejected-capture evidence screen with synthetic/redacted data.
> - **Source:** This section, Plate 7; FR-05 exception handling.
> - **Confirm:** Keep this as a researcher technical check; Guidance TAM participants do not adjudicate uncertain marks in Scenario C.

**Plate 7.** Mark Review and Exception Handling View.

Plate 7 shows how NEXIAM displays unread, faint, or double-marked items and rejected captures. Instead of silently accepting an uncertain mark as a valid score, the system flags the item or blocks promotion until a verified record is available.

### Plate 8: Score Finalization and Aptitude Area Score Summary

[PLATE 8: Score completion or batch state. Insert a verified screenshot with synthetic/redacted data.]
> **Slot metadata (working note):**
> - **Brief:** Capture the finalized score summary screen showing the active 0–100 subtest and aptitude area scores with synthetic/redacted data.
> - **Source:** This section, Plate 8; FR-06 score recording.
> - **Confirm:** Match the displayed score scale (0–100 final score per Aptitude Area) to the evaluated build.

**Plate 8.** Score Finalization and Aptitude Area Score Summary.

Plate 8 shows the score summary screen after answer-sheet reading is complete. It displays the raw subtest totals and the converted 0 to 100 final score for each Aptitude Area before result sheets are printed for consultation.

Table 3.5A reserves the item-reading agreement and score-comparison results for the prepared answer-sheet test set.

**Table 3.5A**  
*OMR Answer-Sheet Item Agreement and Score Comparison by Input Category*

| Input category and sheet version | Sheets submitted | Scored sheets / rejected sheets | Reference items submitted | Correctly read items (%) | Unread or review-flagged items | Exact sheet score matches | Mean absolute score difference |
|---|---:|---:|---:|---:|---:|---:|---:|
| Generated digital sheets (1-page / 2-page) | [Insert] | [Insert] | [Insert] | [Insert] | [Insert] | [Insert] | [Insert] |
| Uploaded PDF / image artifacts | [Insert] | [Insert] | [Insert] | [Insert] | [Insert] | [Insert] | [Insert] |
| Photographs of printed sheets (if tested) | [Insert / Not tested] | [Insert] | [Insert] | [Insert] | [Insert] | [Insert] | [Insert] |
> **Slot metadata (working note):**
> - **Brief:** Report researcher-run OMR comparison counts separately for generated digital sheets, uploaded artifacts, and any printed-sheet photographs.
> - **Source:** Section 2.5 Alternative 1 OMR comparison sheet and Section 2.6 Alternative 1 SO3 formula.
> - **Confirm:** Do not pool digital fixtures with physical photos or drop rejected sheets from the denominator.

[EVIDENCE: Populate Table 3.5A from the completed OMR comparison sheets for the evaluated build. State the exact template version, mapped item count, and whether physical printed captures were tested.]
