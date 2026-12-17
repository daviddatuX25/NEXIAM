## 1. Canonical Taxonomy and Source-State Mapping

- [ ] 1.1 Add the canonical four-phase/seven-step taxonomy and stable presentation IDs (`application`, `exam_scheduling`, `exam_monitoring`, `scoring`, `release_scheduling`, `release_encounter`, `admission_clearance`) to the existing stages presentation contract.
- [ ] 1.2 Map the seven operational steps to existing authorized facts/details. Do not mistake current submitted/review/exam/results/consultation/program-choice/admission-clearance projection records for the seven steps or collapse their distinct state owners.
- [ ] 1.3 Group navigation under the four phases, preserve all route destinations, and avoid duplicate navigation entries/duplicate `href` values.
- [ ] 1.4 Present Step 6 Day of Release / Encounter with academic advising, program-pool/choice confirmation, and the supporting print destination; do not add an eighth step.
- [ ] 1.5 Present Step 7 Clearance & Enrollment as admission clearance and separately evidenced sheet issue; explicitly exclude external university registration.
- [ ] 1.6 Add Admin Office as a distinct top-level governance workspace containing Cycles, Personnel & Delegations, Policies, AI Governance, and System Audits—not as an applicant phase or step.

## 2. Surface-Specific Implementation

- [ ] 2.1 Staff navigation/backend: align phase/step presentation while preserving server-authored capabilities, GF-21 decisions, and independent Exam Monitoring scheduling/proctor-duty scope.
- [ ] 2.2 Applicant portal/pipeline: map lifecycle presentation IDs to existing facts without blindly relabeling the current seven projection records; preserve all existing state ownership and copy boundaries.
- [ ] 2.3 Walkthrough and shared copy: align only relevant phase/step labels and links, retain useful existing tools, and prevent duplicate destinations; preserve official Guidance Counselor vocabulary and existing instructions.
- [ ] 2.4 Documentation/manuscript presentation: apply canonical labels only to approved presentation content; preserve manuscript sources, historical evidence, unadopted alternatives, RAD phases, original Figure 3.2 current-state flow, and TAM/Appendix N instrument wording and item codes. Researcher section-by-section approval and measurement wording review/pilot disposition remain prerequisites for canonical prose changes.

## 3. Preserved Domain and Identifier Invariants

- [ ] 3.1 Preserve every existing URI, Laravel route name, HTTP method, parameter, middleware assignment, capability/tool/model identifier, Jitsi callback, and external configuration; at minimum regression-cover `/consultation`, `/consultation/sessions`, `/exams/*`, `/grading`, and `/registrar/enrollment-eligibility`.
- [ ] 3.2 Preserve F2F score-profile non-serialization until in-person encounter and the existing online result-release policy branch; release may precede advising and is not made dependent on it.
- [ ] 3.3 Preserve counselor-endorsed choice confirmation and applicant pool deviation under existing rules; keep booking, advising, choice, follow-up, release, clearance, and sheet issue distinct.
- [ ] 3.4 Preserve sheet issue as separate evidence of physical handoff only; do not claim external registration, tuition/payment, or SIS enrollment.
- [ ] 3.5 Confirm Admin Office grouping creates no grants/scope changes and no new roles, tools, models, or aliases.

## 4. Acceptance Evidence and Handoff

- [ ] 4.1 Add/update focused tests for phase/step order and IDs, source-state mapping, Admin Office separation, stable identifiers/routes, non-duplicate links, and capability-derived visibility.
- [ ] 4.2 Add/update focused tests for proctor-duty scope, Step 6 choice alternatives, release-before-advising, F2F score non-serialization, and the existing online policy branch.
- [ ] 4.3 Add/update focused tests for Step 7 clearance/sheet-handoff language and explicit external-registration boundary.
- [ ] 4.4 Exercise affected staff/applicant navigation and pages at supported desktop/mobile widths, including denied/hidden destination cases; document only observed evidence.
- [ ] 4.5 Update `HANDOFF.md` with actual implementation status, applicable seed credentials/recreation/starting state/URLs, and exercised evidence. If no new fixture is introduced, reference current owning feature seed instructions; do not invent credentials or claim stale evidence.

## 5. Staff Applicant Journey Grouping — Founder Amendment (2026-10-19)

- [x] 5.1 In `ApplicantAdmissionSupport.svelte`, replace peer result-release/advised journey milestones with one Release of Results entry containing independent Result release and Release Day advising facts; preserve all actions, permissions, and checklist behavior.
- [x] 5.2 Cover all four combinations of the existing released/advised facts in the workspace consumer tests, without creating an aggregate completion rule.
- [x] 5.3 Verify the compiled inner page at desktop/mobile widths, run focused tests/build/strict validation, and record actual fixture credentials, starting state and evidence in HANDOFF and the master checkpoint. Do not mark unrelated historical tasks complete.

## 6. Flat Advising-Backed Result Released — Superseding Founder Amendment (2026-10-19)

- [x] 6.1 Replace the section 5 subgroup with a flat Result released journey row backed only by `readiness.advised`, preserving the existing Complete/Pending styling and all workflow commands.
- [x] 6.2 Update the consumer regression for all four release/advice combinations; release alone must not complete the row and advice alone must complete it.
- [x] 6.3 Verify focused tests, production build and compiled desktop/mobile page; record actual evidence in HANDOFF and the master checkpoint.

## 7. Registrar and Applicant Home Release Milestone — Founder Amendment (2026-10-19)

- [x] 7.1 Align Registrar milestones to one decision-backed Result released row with Released/Pending status; preserve publication records and clearance gates.
- [x] 7.2 Merge applicant Home release scheduling/encounter into one Release of Results milestone, preserving actionable booking/detail links and decision-backed completion.
- [x] 7.3 Verify publication/decision combinations, scheduled-versus-completed Home states and compiled desktop/mobile surfaces; record identity limits, fixture and runtime evidence.

## 8. Compact Staff Navigation — Founder Amendment (2026-10-19)

- [x] 8.1 Add stable server section keys/defaults for Governance, Communications & Support, and More Functions without changing existing destinations, labels, or capability gates; keep Dashboard and operational sections visible.
- [x] 8.2 Implement per-current-login section preference persistence using existing actor ID and staff inactivity generation; reveal newly entered active sections, preserve manual collapse, expose accessible disclosure controls, retain focusability only for visible links, and preserve mobile destination-close behavior.
- [x] 8.3 Preserve existing badge semantics and show the Communications Messages badge on its heading only while collapsed.
- [x] 8.4 Add focused frontend tests for section defaults, refresh persistence, actor/login separation, route-entry reveal/manual collapse, and malformed/missing identity or stored state.
- [x] 8.5 Run focused frontend regressions, final integrated build, isolated staff-shell verification and public Guidance desktop/mobile smoke; record exercised evidence in HANDOFF and the master checkpoint without shared DB reset/reseed/migration.
