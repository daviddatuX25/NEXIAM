# 2.6 Alternative 1: Data Analysis

The data analysis follows the six Specific Objectives. Baseline inquiry records, software requirements and revision logs, component check sheets, and TAM survey responses are analyzed separately so that technical test results are not confused with user perceptions.

### Specific Objective 1: Process Mapping and Workflow Analysis

Questionnaire responses, interview notes, and applicant journey survey records are grouped by admission-testing step and office handoff. The two applicant survey batches (n = 12 multi-year examinees and n = 10 first-year CBME students) are kept separate, and percentages use the valid responses in that specific batch as the denominator. Summary tables are checked against the raw survey rows before reporting. These findings identify the manual scoring, scheduling, advising, and inquiry concerns that motivate Specific Objectives 2 to 5.

### Specific Objective 2: System Requirements and Development Traceability

Each process concern from Specific Objective 1 is mapped to its functional requirement identifier (FR-01 to FR-13), system feature, and interface plate. Development records separate features that are built and exercised in the simulation from optional features that are not tested by participants. Implementing a digital workflow establishes that the feature exists in the evaluated build; it does not by itself prove a reduction in office waiting time or staff workload.

### Specific Objective 3: Optical Mark Recognition (OMR) Scoring Analysis

For each prepared answer sheet in the test set, the item answers read by NEXIAM are compared against the answer key recorded beforehand. Item-reading agreement is calculated as the number of correctly read items divided by the total number of items on the submitted sheets:

> **Item Agreement (%) = (Correctly Read Items / Total Submitted Reference Items) × 100**

Items that the system leaves unread or flags for staff review stay in the denominator and are also counted separately. If an answer-sheet image is rejected without a score, it is counted as an unscored sheet rather than dropped from the test total. For sheets that produce a score, the system score is compared with the manually calculated score using exact-match counts and absolute score differences. Results from generated digital answer sheets and photographs of printed sheets are reported in separate rows so that digital test runs are not presented as physical scanner qualification.

### Specific Objective 4: Advisory Program-Match Integration Analysis

Each predefined advising test case is checked against four criteria: whether the system reads only the designated applicant subtest scores and GWA, whether it uses the active versioned benchmark table, whether the output card logs the model and benchmark version, and whether the applicant's program endorsement remains uncommitted until a staff member submits a decision. Results are reported as the number and percentage of test cases that pass each check. Course Match Index values are reported as advisory compatibility scores (0 to 100), not as probabilities of admission or academic success. Test runs that use synthetic benchmark tables are labeled as software-integration checks rather than institutionally calibrated counseling validation.

### Specific Objective 5: Xiam Inquiry Response Analysis

Each predefined admission-requirements question is compared against the approved reference document loaded for the test build. A reply is classified into one of four outcomes: accurate and supported by the reference document, partially supported, unsupported or incorrect, or appropriately reported as unavailable when no source document covers the question. Substantive answer accuracy is calculated across all questions that have an approved reference document loaded in the system. When multiple runs are executed under the same model setting, all runs are kept and reported.

### Specific Objective 6: Descriptive TAM Statistics

The role-adapted questionnaire uses a five-point agreement scale: 1 = Strongly Disagree, 2 = Disagree, 3 = Neutral, 4 = Agree, and 5 = Strongly Agree. Perceived Usefulness (PU) and Perceived Ease of Use (PEOU) are analyzed separately. For each respondent, a construct mean is calculated only when all items assigned to that construct are answered:

> **x̄ (person, construct) = (∑ xᵢ) / k**

where **xᵢ** is the rating on item *i*, and **k** is the number of items in that construct for the respondent's role (Registrar: 4 PU, 4 PEOU; Guidance: 7 PU, 6 PEOU; Students: 5 PU, 4 PEOU; Academic Leaders: 4 PU, 4 PEOU). Blank items are treated as missing rather than Neutral, and incomplete constructs are excluded from the mean and counted by group and reason.

Primary results are reported separately for Registrar personnel, Guidance personnel, Academic Program Heads or Deans, and first-year students using actual valid respondent counts (*n*), means, and standard deviations. If a group has fewer than two valid responses, the standard deviation is marked as not calculable. A secondary pooled mean across all valid respondents may be reported alongside the four group tables, giving each person equal weight while keeping PU and PEOU separate.
