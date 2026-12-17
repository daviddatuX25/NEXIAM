# Manuscript alignment review and manual-edit register — 2026-11-01

## Decision and preservation boundary

The manuscript is **not yet aligned end to end** with the current system decisions. Keep the integrated admission-testing system as the main research contribution. Explain scoring, CMI and Xiam as distinct components; TAM measures respondents' perceived usefulness/ease of use, not the technical validity of those components.

This is an author review and manual-edit guide, **not a replacement manuscript or a new findings dataset**. Existing section sources, chapter reading copies, diagrams, published snapshots, downloaded DOCX/PDF and Drive copies are not edited or regenerated. OMR implementation, diagrams, tests and research expansion are excluded at the researcher's direction. The currently retained Word artifact is `manuscript/exports/docx-engineering/NEXIAM-slice-08-cumulative-author-corrections.docx`, SHA-256 `38993e17d10789b4c1c2970da7237c1bd3d7093c7ea8acd07c482896b3709a7f`. Its text was read directly, not inferred from Markdown alone. Original and Alternative 1 chapters are different study designs; do not silently combine them.

The separate, authorized online-form change makes **Evaluator Name required for new first-year TAM submissions**, with nonblank server/browser validation and a named-response notice. Signature remains optional. No historical anonymous responses, ratings, sample targets or questionnaire statements are rewritten. The paper instrument/download remains its historical version until the researcher manually records a successor version.

### Historical-session reconciliation

The supplied session `01a1690e-2acc-7230-93de-3d03e18e8588` resolves to the Serbizyu project, not NEXIAM. It is excluded from this evidence base. Relevant NEXIAM archive records located instead:

- `01a16489-de52-77d1-9289-8525521e8711`: manuscript/slice08 preparation and preservation, forked from `01a15a89-9bea-739c-b00d-474c1a2b4647`.
- `01a18ac8-97ab-702b-a53c-75e534ef00e2`: catalog-first CMI successor, four labels, private authoring/generation and regression preparation.
- Related NEXIAM benchmark discussion prefixes `01a1869c-f961`, `01a187ea-c197`, `01a1880c-94b7`, `01a18873-3721`, `01a188c6-b621` were located in prompt history; prompts establish discussion provenance, not implementation proof.

Current domain handoffs take precedence over historical recaps. The CMI workstream is changing concurrently; all status statements below are the inspected checkpoint, not a prediction of its next release.

## 1. Macro alignment map

| Topic | Current authority / evidence | Manuscript consequence |
|---|---|---|
| Research structure | The retained DOCX has three objectives: process analysis, RAD development, TAM acceptance. Alternative 1 proposes six, including separate component evaluations. | Retain the three-objective structure for this review. Explain features under SO2; do not claim the unexecuted Alternative 1 component studies were completed. Adding explanatory detail does not require adding objectives. |
| Admission workflow | Four macro-phases/seven operational steps; current visible name is Release Day; normal terminal action is Confirm Admission Clearance, not external enrollment or sheet issue. | Update current-system vocabulary, not quotations of historical office practice or immutable evidence. Do not collapse encounter completion, result delivery, program follow-up and clearance. |
| Authorization | GF-21 CapabilityAuthorizer decides capability/resource/institution scope. Roles are helpers, not sufficient authority. | The role-based title may stay; explanations must not imply role middleware alone authorizes access. |
| Scoring | Configured raw scoring and applicable conversion coexist with attributable direct final aptitude entry. Final-only mode has no invented raw subtest/norm conversion. | Explain computation and acquisition separately. Do not promise universal stanines or universal institutionally validated norm tables. |
| CMI | Historical classifier exists; four-label regression successor remains privately implemented in parts, not integrated or academically validated. | Separate predecessor description from planned successor, and synthetic software evidence from professional/empirical validity. |
| Xiam | Shared domain core, server policy, authorized read tools and human-confirmed proposals; Inquiry is read-only. Applicant public-corpus retrieval remains held in the inspected handoff. | Do not advertise every applicant inquiry as available/source-grounded or declare legal compliance from architecture controls. |
| TAM | Current canonical Appendix J has three matrices/30 items; the web form collects nine student items. Four-group/38-item material is a competing version. | Select/version the actually administered instrument and exposure; never retrofit responses to a different item universe. |
| Evidence | Current manuscript reports numeric TAM findings, while other records say collection/results are unverified. | This is an unresolved provenance conflict, not proof that data were fabricated or absent. Reconcile the actual returns before publishing results or changing them. |

Sources: `docs/project-context.md:6-35,48-59,76-102`; `openspec/changes/manuscript-browser-review/HANDOFF.md:224-253`; `openspec/changes/assessment-composition-and-session-independence/HANDOFF.md:134-146`; `openspec/changes/dean-program-head-tabfm-governance/HANDOFF.md:3-29,138-162`; `openspec/changes/xiam-assistant-architecture-reset/HANDOFF.md:508-538,552-577`; canonical Objectives and Appendix J.

## 2. CMI: an explanation that does not overclaim

### Why four alignment levels?

**Four is a selected design granularity, not a statistically established property of applicants or a requirement of TabPFN.** The founder selected Very strong alignment, Strong alignment, Moderate alignment and Low alignment. The defensible rationale is a small, consistent vocabulary for discussing course-specific benchmark relationships, with distinguishable criteria to be defined/reviewed. Literature supports criterion descriptions and understandable wording; it does **not** validate this project's exact four labels, cutoffs, number of levels or resulting CMI.

The University of Illinois Chicago rubric guide describes separate criteria, level labels and criterion descriptions, and notes that analytic rubrics typically have three to five levels. That makes four a plausible design choice, not proof that four is optimal for NEXIAM. The UK Department for Education recommends audience-understood language and user research. Staff comprehension and reviewer agreement still need evidence. These are communication/rubric analogies, not validation of an admissions rubric. Do not adopt the numerical grade examples on those pages as NEXIAM thresholds.

Low alignment must not mean zero, rejection, ineligibility or no relationship. **Unknown/unreviewed, not applicable, and missing evidence are separate states**, not additional low-performance levels. Do not claim that a four-level scale removes neutral responding: these are benchmark authoring labels, not the five-point TAM response scale.

Sources: governance `design.md:997-1043`, especially §23.9; `HANDOFF.md:138-144`; [UIC, Rubrics](https://teaching.uic.edu/cate-teaching-guides/assessment-grading-practices/rubrics/); [DfE, Plain language](https://design.education.gov.uk/content-design/plain-language).

### Four concepts that must remain separate

| Concept | Meaning | Not evidence of |
|---|---|---|
| Four benchmark labels | Proposed/reviewed course-specific relationship categories | Four admission decisions, four model classes, or CMI score bins |
| 12 + 3m draft profiles | Three coordinated lower/middle/upper proposals per category; three more per explicitly requested mixed pattern | Twelve categories, real students, an exhaustive Cartesian population, or sufficient validation sample size |
| Profile-generation weights | Inputs to propose synthetic example targets, subject to explicit rule/provenance | Model feature importance, applicant scoring weights, a live CMI formula or a fallback CMI |
| Regression-derived CMI | Intended separate continuous advisory model output for an exact program context | Calibrated admission probability, student-success likelihood, psychometric score or autonomous placement |

The predecessor's five-tier binary classifier and positive-class-probability display are historical contracts. They cannot define successor thresholds or be relabeled retrospectively. For the **synthetic-only software contract**, the founder authorized decimal targets 0–1 and CMI = 100 × a finite prediction within that interval; out-of-range predictions are unavailable, not clipped. That does not approve a real-applicant scale, neural execution, model-use rights or institutional benchmarks.

Aptitude, pathway-appropriate education fit and GWA comparisons are separate, unweighted views; they do not combine into an overall score. Use valid recorded aptitude outputs with their actual units/provenance, including supported direct final scores; do not force nonexistent raw/norm data or normalize twice. Resolve new SHS, previous college course and ALS distinctly. Catalog membership/name similarity does not establish education fit; unknown/Other/unlisted evidence is not penalized as Low alignment.

The inspected workstream has isolated authoring/generator and regression-transport proof; the living checklist still holds integrated rollout and real neural/academic claims. It explicitly records no checkpoint execution for the transport proof. Do not call the successor a deployed, validated recommendation model.

Sources: governance `design.md` §§23.1–23.11; `HANDOFF.md:3-29,33-51,146-162`; [official TabPFN regression API](https://docs.priorlabs.ai/api-reference/python/tabpfn/regressor/fitting-and-prediction), which distinguishes `fit(X,y)` context/targets and `predict(..., output_type="mean")`; this API does not supply NEXIAM's target construct or educational validity.

### Paste-ready explanatory addition for Chapter 3 §3.2 / Appendix N §3

> The planned successor uses four alignment labels—Very strong, Strong, Moderate and Low—to organize course-specific benchmark relationships for discussion. Four is a design choice for a concise interface, not a number of naturally occurring applicant groups. Each level requires explicit criteria and qualified review; missing or unreviewed information remains unknown. The profile generator proposes synthetic examples for staff review, and its weights apply to draft targets only. The intended CMI is a separate continuous TabPFN-regression output, while aptitude, education fit and GWA are shown as independent comparisons. Neither the labels nor the CMI decide admission or estimate a student's probability of success. At this checkpoint, successor integration and real-use validation remain open.

Use planned tense while the current handoff remains held. Do not insert this as if respondents already used or evaluated the successor.

## 3. TAM alignment: what needs reconciliation

### Instrument, exposure and identity

- **Keep the nine student item codes and administered wording unchanged.** Paper Appendix J and the current web form/model are not word-for-word identical: for example STU-PU-03 and STU-PU-05 differ. Record the actual administered version; do not silently harmonize old answers under new wording.
- Appendix J currently contains 8 Registrar + 13 Guidance + 9 student statements = **30 items**. The inventory/Alternative 1 refers to 38 items/four groups including academic leaders. The retained DOCX supports the three-group/30-item account. A fourth role matrix cannot be reconstructed from a count.
- The web flow requires video-watch **self-attestation**, then optional exploration. It does not record objective video completion or standardized hands-on task completion. The hidden/defaulted watch flag is not conduct evidence. If facilitated sessions also occurred, document those actual sessions separately.
- Since this change, **new web responses are named, confidential research records, not anonymous responses**. Keep voluntary participation, show the current notice, date/version the change, and keep historical optional-name responses under their original collection conditions. Names do not prove authentic identity, one response per person, informed consent or unique participation. The separate signature stays optional.
- Name is an evaluator research-profile requirement, **not a new admission/application requirement**.
- The paper instrument's optional-name label remains historically accurate for that version. Add a dated version note for the new web form; do not retroactively change a previously administered paper form.

Evidence: `manuscript/sections/04_appendices/04_appendix_j_tam_evaluation_instrument_sheet.md:17-42,52-114,134`; inventory `:59-61`; `system/resources/views/tam/first-years.blade.php` video/exploration steps and evaluator-profile controls; `system/app/Models/TamEvaluation.php:63-110`; controller `store`.

### Targets are not achieved responses

The existing Manual DOCX Sync checklist records the later supplied departmental population: **CAS 388, CBME 222, CTE 176; total 786**. At e = 0.05, the formula gives 786 / 2.965 ≈ 265.09, rounded up to a **266-student recruitment benchmark**. An overall target of 272 follows only if all six planned staff remain included. Optional proportional recruitment quotas are 131/75/60; they are not observed counts or random sampling.

The retained manuscript instead uses N = 890, students 276 and total 282. The online controller also retains a different older 255 target based on N = 700. **Do not change these counts blindly or infer actual valid n from any target.** This review preserves the controller target and recorded responses; align the study roster and analysis with verified data in a separate authorized change. Purposive convenience recruitment does not warrant a ±5% population margin-of-error claim merely because a sample-size formula used e = 0.05.

Sources: `system/resources/js/manuscript-manual-sync.js:1-79`; manuscript handoff `:243-253`; population section `:7-25`; controller `:14-19`.

### Acceptance is not component validity

TAM can describe perceived utility/ease of the feature actually encountered. Student inquiry items do not independently establish answer correctness, citation faithfulness or applicant access. Guidance scoring items do not validate answer recognition, answer keys, conversions, norms or psychometric interpretation. Current items do not directly establish that users understood the new four CMI labels or used the successor.

The standard reference is Davis (1989), *Perceived Usefulness, Perceived Ease of Use, and User Acceptance of Information Technology*, MIS Quarterly 13(3), 319–340, [DOI 10.2307/249008](https://doi.org/10.2307/249008). Publication metadata was located; the primary full text was access-blocked during this review, so no new quotation or item-adaptation validation is claimed.

### Dashboard summaries are not automatically the study analysis

The web model averages an individual's available answered items. The admin controller averages available **item means**, calculates SD across item means, and combines PU/PEOU item means. These are not the manuscript's person-level complete-construct summaries/SDs, especially with unequal missingness. The app defines only student items; it cannot supply the manuscript's role-specific Registrar/Guidance statistics. Its 4.50/3.50 interpretation thresholds also differ from the manuscript's 4.21/3.41 bands. Do not copy dashboard labels/SDs as thesis results.

Use the actual response export under authorized access, the versioned item map, approved completeness rule and actual person-level denominators. Blank/untested is not Neutral. Do not average standard deviations to manufacture an overall SD or compare role means as office rankings when items/tasks differ. No response-level dataset was accessed or recomputed in this review.

The manuscript's numeric results and qualitative assertions conflict with the evidence register's unverified status. Call this **unreconciled**, not fabricated. Keep findings withheld until the researcher can trace actual questionnaires, administration dates/exposure, exclusions, valid n, method and calculations. Actual valid returns may exceed recruitment targets; a target correction is never permission to delete returns or overwrite findings.

Sources: controller `admin`, `calculateStandardDeviation`, `verbalInterpretation`; model `averagePu`, `averagePeou`, `overallScore`; canonical analysis `:9-31`; canonical Chapter 3 TAM `:5-58`; `manuscript/system-context/02-evidence-and-conflicts.md:69-82`.

## 4. Xiam and scoring explanations

### Xiam

Describe one shared authenticated/domain core and server-resolved policy. Inquiry is read-only; Assistant may propose only catalogued, currently authorized operations. A human confirms an exact proposal, and execution freshly checks ordinary domain authority. A chatbot does not obtain permission from its own answer, from a displayed role label or from browser-selected fields.

Factual provider context must come from accepted read tools/authorized Queries and an EvidenceBundle through the GroundingRouter. This is not a claim that every institutional document is indexed, every applicant question is answerable, or every generated reply is correct. The inspected later handoff restores acknowledged Inquiry/Assistant preferences and records a bounded applicant office-inquiry flow; **that is not an enabled applicant public-FAQ corpus or an automatic course change**. Broader applicant public retrieval/evaluation remains deferred.

Input minimization, projections and output checks are engineering controls, not a proof of zero PII leakage or statutory certification. Avoid blanket “strict compliance,” “zero unredacted PII,” “all facts grounded,” or “fully verified” wording without the necessary policy, security and real-run evidence. Keep implemented controls and outstanding gates explicitly separate. Do not report a single successful model interaction as reliability/accuracy evaluation.

Sources: Xiam spine; Xiam handoff `:16-29,84-91,477-538,552-577,756-786`. The later mode/panel sections supersede the earlier no-toggle presentation statement; do not copy the first checkpoint alone.

### Automated scoring; OMR kept in its existing boundary

Explain three different things: acquiring responses/scores, computing configured results, and interpreting/releasing an authoritative score. A raw-capable path can apply configured answer keys/rules and applicable conversions. A final-only path records attributable externally finalized 0–100 aptitude values and does not invent raw scores, stanines, an overall average or a norm package. Actual output precision, zero/null distinction, source and exact versioned Setup/Kit/sitting matter.

Optical capture is a separate upstream acquisition path. It is not synonymous with automated scoring or a validated final result. Keep the existing prototype/qualification limitation; no added OMR objective, repair, new benchmark, performance percentage or figure is proposed here. This lets the manuscript explain functioning score workflows without implying that the physical scanning problem has been solved.

Source: assessment handoff `:134-146,183-192`; instrument/scoring handoff; current manuscript scope and Appendix F. Institution-specific raw rules/norm tables still require their own authorized evidence. Software functionality is not psychometric validity.

## 5. Manual Find / Replace-or-insert register

**Use one section at a time in the downloaded Word copy. Never Replace All numeric counts, instrument statements, historical identifiers or lifecycle terms.** The Find phrases below occur in the retained DOCX unless identified as a source-only inventory/draft location. Plain text copied from an equation may omit operators; replace the whole equation with the correctly structured formula in Word, rather than trusting extracted equation text.

### M01 — Superseded interim sample recommendation (2026-11-01)
**Superseded by the empirical TAM reconciliation completed on 2026-11-08 and the sampling review dated 2026-11-09.** The 786-person population split and the Slovin-derived n = 266 / optional 131/75/60 recruitment quotas below were interim proposals, not verified selection records or achieved counts. Do not copy them into the current manuscript or claim a 5% margin of error. Current response records and limits are documented in [`2026-11-09-sampling-methodology-review.md`](2026-11-09-sampling-methodology-review.md).

- Location: Chapter 2 §2.4; also Chapter 1 §1.6 Slovin definition and Appendix J student instruction.
- Find: `The student sample was calculated from the Registrar-confirmed population`
- Replace the sample-size description/calculation with: “The supplied first-year population comprised 786 enrolled students: CAS 388, CBME 222 and CTE 176. Slovin's formula with e = 0.05 gave a recruitment benchmark of 266 students. Recruitment used purposive convenience sampling; the benchmark is not an achieved response count or a guarantee of population-level precision.”
- Equation: `n = N / [1 + N(e)²] = 786 / [1 + 786(0.05)²] = 786 / 2.965 ≈ 265.09 → 266`.
- Review Table 2.2 as a plan: 266 students + six staff = 272 only if those staff are still in scope. Record academic year/enrollment cutoff from the actual Registrar source. Do not apply any target numbers to Chapter 3 valid-n cells.

### M02 — Prior interim record-reconciliation warning (superseded for the reported TAM dataset)
**Status:** The 2026-11-08 response-record reconciliation supplied the actual counts and means now reported in canonical Chapter 3 §3.3. Do not paste the interim withholding paragraph below into the current manuscript. The instrument-version, recruitment-mechanism, and population-frame gaps remain open as listed in the 2026-11-09 sampling review.

- Location: Chapter 3 §3.3 and its conclusion; cross-check Chapter 2 §2.4 conduct paragraph.
- Find: `The sample comprised 282 valid respondents`
- Interim replacement, only while records remain unreconciled: “The reported TAM respondent counts and results remain subject to reconciliation with the administered questionnaire versions and response-level records. Acceptance means, standard deviations and qualitative conclusions are withheld pending that reconciliation. Recruitment targets are reported separately from achieved valid responses.”
- Review the entire §3.3 narrative/Tables 3.5–3.7, not that sentence alone; do not leave its numeric tables or favorable qualitative claims presented as verified. Once actual records establish results, report their real counts/calculations instead of this interim paragraph. No automatic result deletion/rewrite was performed.

### M03 — Actual exposure, not assumed hands-on completion

- Location: Chapter 2 §2.4/§2.5 and Appendix J consent/version note.
- Find: `participants completed role-specific simulations in an isolated build`
- For the web condition, replace the conduct sentence with: “The first-year web evaluation presents a walkthrough video with a completion self-attestation and optional portal exploration. The form does not itself verify standardized hands-on task completion. Any separately facilitated hands-on condition must be documented from its actual session records and analyzed as that condition.”
- Preserve truthful documented facilitated sessions if they occurred; do not rewrite them as video-only or infer them from a checkbox.

### M04 — Name-required web version

- Location: Appendix J profile, with a dated web-version note, not historical administered copies.
- Find: `Evaluator Name (Optional)`
- For the current web-version description: “Evaluator Name (Required for new first-year web submissions). Names are collected with the responses; responses are confidential, not anonymous, and research reports use aggregate findings. Participation remains voluntary. The separate evaluator signature is optional.”
- Preserve the old optional-name paper form as its own version. Do not claim naming verifies identity or prevents duplicate submissions. Do not amend original consent retroactively.

### M05 — Instrument content review and version

- Location: Chapter 2 §2.5.
- Find: `Experts reviewed the instrument for content and campus alignment.`
- Until actual dated review records are available: “Content-review and pilot evidence must be documented for the exact instrument version administered. The retained paper draft has three matrices and 30 items, including nine student items; the online student form is a separately versioned administration surface.”
- Source-only inventory correction: `04_appendices_inventory.md` says 38/J.1–J.4 while the actual current page contains 30/J.1–J.3. Verify the adopted study roster, not a guessed fourth questionnaire. Do not change item codes or administered statements to cure that mismatch.

### M06 — CMI glossary

- Location: Chapter 1 §1.6.
- Find: `An advisory percentage indicator (0–100%) generated by the tabular foundation model adapter`
- Replace the CMI definition: “The planned successor's continuous TabPFN-regression-derived advisory output for an exact program context. It is separate from direct aptitude, education-fit and GWA comparisons, and is not an admission or student-success probability. Its real-use interpretation and validity remain subject to qualified review. Historical predecessor values retain their recorded model and interpretation.”

### M07 — CMI development status and four-level rationale

- Location: Chapter 1 §1.4; Chapter 3 §3.2 FR-07/Step 6; Appendix N §3.
- Find: `evaluated against approved degree program benchmark exemplars`
- Replace the model-specific sentence, not the scoring/OMR paragraph wholesale: “The planned successor uses reviewed course benchmarks as context for a separate regression-derived advisory CMI. The selected labels are Very strong, Strong, Moderate and Low alignment; they organize benchmark relationships, not admission decisions or calibrated output bands. The successor is under development, with real-use benchmark, model and integration gates still open.”
- Add the short §2 explanatory paragraph above once, preferably in Appendix N, rather than repeating it across all chapters. FR-07 is a requirement, not proof that every successor behavior is delivered.

### M08 — Scoring modes

- Location: Chapter 1 §1.4, §1.5 and Chapter 3 Step 4/related conclusions; Appendix F assessment description.
- Find: `standard stanine and percentile conversions using ISPSC Guidance norm tables`
- Replace that scoring claim: “Configured raw-scoring paths apply the applicable score rules and authorized conversions. A separate final-only path records attributable externally finalized aptitude values without inventing raw scores, norm conversions or an overall average. Software support does not establish institutional or psychometric validity of a rule or table.”
- Keep the existing optical-capture limitation unchanged; do not remove necessary qualification simply to de-emphasize OMR.

### M09 — Xiam Inquiry versus Assistant

- Location: Chapter 1 §1.4, Chapter 3 cross-cutting service/conclusion, Appendix N §2.
- Find: `Xiam provides applicants with real-time, source-grounded answers`
- Replace the blanket availability sentence: “Xiam supports server-authorized conversational interactions through registered read tools and shared domain Queries. Inquiry is read-only; Assistant may prepare bounded proposals whose execution requires human confirmation and fresh domain authorization. Applicant-owned data, staff tools and public-content retrieval have distinct scopes. The inspected applicant public-FAQ retrieval and wider evaluation remain deferred; no universal applicant-answering or factual-accuracy claim is made.”
- Keep an observed office-inquiry proposal separate from automated course change and from FAQ retrieval. A public page or staff-only reply is not proof of applicant retrieval.

### M10 — Privacy claims

- Location: Appendix N §2 and references to it.
- Find: `To ensure strict statutory compliance with Republic Act No. 10173`
- Replace the guarantee with: “Input minimization, scoped projections and output checks are engineering safeguards. Their coverage and the outstanding privacy-policy approvals must be documented; this specification does not certify statutory compliance or guarantee that every possible disclosure is prevented.”
- Treat exact TTL/regex/projector details as versioned implementation descriptions requiring current source/deployment evidence, not a proof of zero PII. No new legal-compliance assertion is authorized by this review.

### M11 — Current lifecycle terminology

- Location: glossary, current-system workflow/requirements, Appendix F/N/O and captions—not historical quotations.
- Find: `Day of Release / Encounter`
- Replace current visible terminology with `Release Day`, retaining `Release of Results` for its broader phase and `Release Scheduling` for the staff navigation entry. A staff-managed event is a Release Day session; the applicant holds a Release Day appointment.
- Keep actual result issuance, encounter decision, follow-up resolution and confirmed clearance as independent facts. Step 7 ends at confirmed Admission Clearance; do not claim NEXIAM tracks external enrollment or newly issues an enrollment sheet as the normal final action.

### M12 — Public Application Number and credential distinction

- Location: Chapter 1 §1.6 and current interface/document descriptions.
- Find: `Notice of Admission (NOA) Number`
- Replace the definition: “Application Number: The public application identifier displayed as ICAT-TC{cycleYear}-{sequence}, with at least four sequence digits, for example ICAT-TC2026-0001. The stored reference and historical issued artifacts remain unchanged. NOA Number is a contextual institutional alias. The Application Number, five-digit Examinee Number, private Access Key, Portal Sign-in QR and authorized-staff Applicant QR Pass have distinct purposes.”
- Do not globally rewrite historical NOA/AY/APP values or replace credentials with the public number. Authority: intake handoff `:65-70,289-308` supersedes older compact-reference display wording.

### M13 — Role-based title, capability-scoped enforcement

- Location: Chapter 1 scope/glossary and Chapter 2/3 security explanation.
- Find: `Operations are governed through Role-Based Access Control (RBAC)`
- Replace the current enforcement sentence: “Organizational roles help provision access, while GF-21 capability authorization checks the actual actor, operation, resource and institutional or program scope. A role label alone does not authorize an action or access to another applicant's records.”
- This does not rename the approved thesis title. Do not suggest legacy role middleware is decision authority.

### M14 — Audit integrity, not absolute immutability

- Location: Appendix N §4, Chapter 1 glossary, Chapter 3 security claims.
- Find: `maintains an immutable, append-only security event ledger`
- Safer replacement: “The system records attributable security events with chained content digests and scoped inspection. Such controls support tamper evidence where the chain and trusted verification evidence are preserved; they do not by themselves prove complete event coverage, prevent privileged rewriting, or establish authenticity of historical records. Full custody and remediation guarantees require their own evidence.”
- In the same block, qualify “every state-modifying transaction” and guaranteed detection of every deletion. Hash chains alone do not detect a removed tail without a trusted external/checkpoint reference. Source: audit-ledger handoff `:28-43,87-103`; the current reader distinguishes legacy unverified records.

### M15 — Conclusions must not exceed verified findings

- Location: Chapter 3 conclusions.
- Find: `The evaluation found a Very High Level of Acceptance`
- Conditional replacement while data are unreconciled: “The system-development record and user-acceptance findings are reported separately. TAM conclusions remain pending reconciliation of the actual questionnaires and analysis. Neither software demonstrations nor perceived acceptance establishes CMI predictive validity, scoring psychometric validity, factual accuracy of Xiam replies or legal compliance.”
- Also inspect the preceding development conclusion for current-successor, universal norm conversion and broad inquiry-availability claims. Preserve real implemented behavior with its bounded evidence; do not downgrade the whole platform merely because one successor is held.

## 6. Appendix inventory and useful additions

| Appendix | Located/current status | Recommended treatment |
|---|---|---|
| A | Inventory says permission letters on file; no corresponding current section page located | Locate actual signed/authorized artifacts and reproduction permission; do not invent letters. |
| B | Current-state flow is Chapter 3 Figure 3.2 | Preserve placement; don't create a duplicate appendix simply to fill the alphabet. |
| C / D / E | Researcher-owned use-case and DFD placeholders in retained Word | Keep held diagrams/letters. Do not replace them with new models without source/version selection. |
| F | Domain ERD material exists | Review score/norm/CMI terminology against current contracts; diagram presence is not runtime proof. |
| G | Applicant baseline survey results, reported n = 22 | Keep separate from TAM; reconcile the documented raw-export/summary conflicts before carrying baseline percentages forward. |
| H | Guidance workflow inquiry/validation material | Baseline accounts and requirements evidence, not CMI professional validation or TAM findings. |
| I | Academic Program Head operational survey | Requirements/quota/referral evidence, not a fourth TAM matrix or endorsement of benchmark cutoffs. |
| J | Three actual matrices/30 items; paper optional name | Preserve administered items; add a dated paper/web/version/exposure note and reconcile the inventory's 38-item claim. |
| K / L / M | Deployment, language review and plagiarism certifications are pending in inventory | Insert only genuine completed documents; a deployed URL is not institutional acceptance/certification. |
| N | Existing AI/CMI/audit architecture appendix | Best home for the bounded CMI rationale and current Xiam architecture explanation. Correct claims in place manually; preserve figure version history. |
| O | Source-traceable engineering/use-case register and actor-lane figures | Retain the source/test/runtime evidence distinction. Update stale lifecycle vocabulary; don't call route coverage or a RACI diagram institutional sign-off. |

No NEXIAM Appendix P was located; a reference to P in the reader handoff concerns the separate YuKee scan. Existing downloads must not be renumbered.

### Recommended additions without a new appendix letter

1. **Appendix N §3: CMI design rationale and evidence boundary.** Use the paste-ready paragraph in §2, followed by a compact record of category definition/unit/source/reviewer/version/status, the synthetic-only flag, model/context identity and actual evaluation scope. Populate real values only after review; no fabricated approved rubric, cutoffs or model outputs.
2. **Appendix N §2: Xiam policy/grounding/confirmation trace.** Show one separately authorized, de-identified example identifying surface/actor, request, allowed read source, citation or no-support outcome, and whether a proposal/confirmation occurred. A diagram alone is not an executed example. Do not disclose credentials, private records or chat transcripts without permission.
3. **Appendix J: Administration-version note.** Record the actual role matrices, item wording/version, exposure condition, collection dates and the name-required web change. Keep paper and web conditions distinguishable and specify missing-item/construct handling.
4. **Appendix O: Scoring-path explanation.** A short trace can distinguish recorded input → applicable rule or externally finalized score → attributable result → authorized release. Keep physical acquisition in its existing limitation, not a new OMR evaluation appendix.

A new Appendix P is optional only if the adviser wants a separate administration/evidence register. It should hold the approved version/exposure/analysis/privacy record, not extra invented results. Expanding N/J/O is the smaller, less disruptive choice for already downloaded copies.

## 7. Remaining evidence and privacy decisions

- Freeze the evaluated build/date and distinguish it from newer successor work. A November design cannot be presented as something respondents evaluated in October without actual administration evidence.
- Locate verified response-level TAM records, actual exposure and instrument version, expert-review/pilot records, valid/excluded counts and person-level analysis before findings are presented as final.
- Confirm the approved roster: canonical three groups versus Alternative 1 four groups. Keep the three-objective retained Word structure unless the adviser explicitly selects another design.
- Obtain qualified CMI category/range/pathway/target review and relevant model/purpose rights before real-use interpretation. Four labels and toy software tests are not that approval.
- Reconcile current Xiam applicant sources/policy and capture appropriate real evidence before describing applicant-wide grounded answers or feature accuracy.
- Review TAM access/retention/export with the privacy owner. The inspected management authorization accepts a generic authenticated user or access key; records/export contain direct or indirect identifiers including names and IP information. **Required names increase re-identification risk.** This is a pre-existing scope/privacy concern, not a verified exploit; this bounded change does not fix authorization, certify confidentiality or approve publication of identifiable responses. Restrict who receives exports and do not place real returns in public manuscript assets.
- No OMR repair or new optical validation is required or authorized by this review. Keep the qualification caveat and revisit that subsystem only under the researcher's separate work.

## 8. Verification and delivery scope

- Focused Compose test file: `docker compose -f compose.yaml exec -T app php artisan test --compact tests/Feature/TamEvaluationTest.php` from `system/`: **12 passed / 102 assertions**. Before the fix, the five missing/blank-name cases failed (anonymous payloads received success). All application/TAM test databases use SQLite `:memory:`; no real response/reset operation was run.
- Scoped `vendor/bin/pint --dirty --format agent app/Http/Controllers/Foundation/TamEvaluationController.php tests/Feature/TamEvaluationTest.php`: passed.
- Actual local questionnaire GET returned HTTP 200; served HTML inspection verified required/nonblank name constraints, maximum length and optional signature with the updated named-response notice.
- Actual local HTTP form POST with a whitespace-only evaluator name returned **422** with an `evaluator_name` error, refusing submission before response creation. A valid real-response POST was intentionally not made; named acceptance is covered in the isolated tests.
- All **15 Find anchors** in §5 were found directly in `word/document.xml` of the retained slice08 DOCX. SHA-256 comparison confirmed **274 existing manuscript/source/publication files unchanged**, including the retained DOCX.
- `openspec validate manuscript-browser-review --strict`: passed.
- Browser visual proof could not be obtained: repeated Chromium navigation/renderer failures (`ERR_INSUFFICIENT_RESOURCES`, renderer crash, bounded-launch timeout). This is a disclosed visual-verification limit, not a claimed desktop/mobile pass.
- Public deployment is distinct: the inspected public container uses a read-only source mount from the separate unified-release workspace, not this working tree. No live overlay, restart, reset, migration, asset switch or broader deployment was attempted. The name requirement is implemented/verified in this source/local Compose runtime; the unified-release owner must include the two scoped application files for public activation.
- Do not run the ordinary manuscript publisher to apply this review. The current working-tree publisher rewrites chapter copies and replaces its publication directory, and unlike the historical handoff it does not implement a reader-only guard. No publisher or document-generation command ran; no current reader/download is silently replaced.
