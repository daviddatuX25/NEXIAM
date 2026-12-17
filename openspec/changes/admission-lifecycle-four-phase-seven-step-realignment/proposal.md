# Proposal: Admission Lifecycle Four-Phase / Seven-Step Realignment

## Why

NEXIAM's admission journey spans application intake, examinations, result release and encounter, and final Registrar clearance/handoff. Its presentation needs a clear four-phase/seven-step organization, consistently mapped to existing authorized facts. The existing applicant projection's seven records (submitted, review, exam, results, consultation, program choice, admission clearance) are not the operational seven-step lifecycle; a relabeling alone will not satisfy the contract.

Institutional governance also needs its own top-level Admin Office workspace, separate from applicant progress. This presentation must preserve all existing route and domain identifiers, authorization scope, operational state ownership, release privacy/policy gates, and the boundary that NEXIAM records admission clearance and the enrollment-sheet handoff—not external university registration.

## What Changes

- Establish the four macro-phases and seven steps:
  1. **Application** — Step 1, **Applications**: submission/intake and Registrar review.
  2. **Examination** — Step 2, **Exam Scheduling**; Step 3, **Exam Monitoring**; Step 4, **Scoring & OMR**.
  3. **Release of Results** — Step 5, **Release Scheduling**; Step 6, **Day of Release / Encounter**, including academic advising/counseling and program-pool/choice confirmation; supporting print destination.
  4. **Admission Clearance** — Step 7, **Clearance & Enrollment**: admission clearance and separately evidenced physical enrollment-sheet issue.
- Define presentation IDs `application`, `exam_scheduling`, `exam_monitoring`, `scoring`, `release_scheduling`, `release_encounter`, and `admission_clearance`, mapped to existing authorized facts without replacing/merging state owners or fabricating progress.
- Establish a separate top-level **Admin Office** workspace for Cycles, Personnel & Delegations, Policies, AI Governance, and System Audits. It is governance, not a fifth phase or eighth step.
- Align lifecycle labels, navigation grouping, links, walkthroughs, and approved presentation documentation while avoiding duplicate destination links.
- Preserve every existing URI, route name, HTTP method, parameter, middleware assignment, capability/tool/model identifier, Jitsi callback, and external configuration. Preserve GF-21 `CapabilityAuthorizer` as authorization decision authority and existing independent proctor-duty scope.
- Preserve F2F score-profile non-serialization until the in-person encounter and the existing policy-gated online release branch. Result release may precede advising; booking, advice, choice, follow-up, release, clearance, and sheet issue remain distinct.
- Present applicant confirmation of a counselor-endorsed choice and applicant deviation into the pool under existing rules.
- State accurately that Step 7 covers NEXIAM-managed clearance and physical sheet handoff, not external university course registration.

## Capabilities

### New Capabilities
- `admission-lifecycle-presentation`: canonical four-phase/seven-step lifecycle mapping and separate Admin Office governance workspace.

### Modified Capabilities
- None. This change defines presentation only and does not amend underlying domain behavior or identifiers.
