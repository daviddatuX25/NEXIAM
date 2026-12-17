## ADDED Requirements

### Requirement: Exact attributable administration binding
Every new accepted assessment input MUST resolve the exact applicant attempt, session/assignment, locked applicable Kit/Test Setup and approved procedure through the shared administration authority. New direct and scheduled workflows MUST use this same authority without a parallel no-paper engine. Binding MUST precede applicant-specific material issuance/use or score acceptance and identify actual use; a late selection MUST NOT retrospectively assert prior use without attributable evidence. Unassigned blank stock MUST NOT require an invented sitting. Historical records retained outside an explicitly approved disposable development closure MUST keep their original meaning; that preservation MUST NOT become a new-work null-Kit bypass.

#### Scenario: Bind direct no-paper work
- **WHEN** authorized staff accept new direct-assessment inputs for a valid scoring-only composition
- **THEN** the administration pins that exact scoring definition/procedure without invented paper, Set, physical seat or OMR evidence

#### Scenario: Multiple sittings
- **WHEN** an applicant has more than one assignment/administration
- **THEN** scoring/import/OMR requires the exact target sitting and never selects by applicant-only, newest assignment, shared construct name or latest active kit

### Requirement: Eligibility is specific to the requested operation
The shared eligibility authority MUST derive requirements from the sealed input/material contract and the requested operation, alongside new-use/pinned-use lifecycle purpose. Manual/import raw entry for approved no-paper or paper-manual work MUST NOT require scanner acceptance. Production OMR adoption/claim/use and score commit MUST require exact binding and complete current automation evidence. Scoped quarantined image acquisition/physical parsing for unresolved identity and isolated diagnostic rehearsal MUST remain possible before that production approval, without production or stock claims and score writes. Applicable source/rights, physical, ownership, cycle, revocation and frozen-retirement rules MUST remain enforced without broad manual or synthetic bypasses.

#### Scenario: Manual paper input without OMR acceptance
- **WHEN** a properly bound paper-manual assessment has approved scoring/procedure and actual applicable material/form provenance but no OMR run
- **THEN** authorized permitted manual/import raw inputs can be accepted without claiming automated verification, while OMR use remains denied

#### Scenario: Unknown applicability or forbidden source
- **WHEN** a caller supplies a manual/import label or null materials inconsistent with the frozen procedure/source contract
- **THEN** the operation is rejected without score or evidence mutation

#### Scenario: Retired or revoked composition
- **WHEN** a new unbound use selects an ordinarily retired kit or an affected commit selects a revoked kit
- **THEN** the new use is denied; legitimate previously frozen use follows existing pinned-retirement rules, and revocation does not erase past evidence/results

### Requirement: Issuance and Set evidence preserve actual identity
Unassigned printing/blank-stock preparation MUST retain exact physical/component identity, any already-bound kit/form identity, custody and applicable print permission without requiring an applicant administration or claiming automated readiness. When stock is assigned, issued to an applicant, claimed or used, the system MUST validate and bind its exact applicable composition/form and sitting before use; already kit-bound stock MUST NOT be reassigned across kits. QR-enabled/disabled capture, adoption, review and commit MUST preserve those exact identities. Existing signature, page-set, reproduction, custody, uploaded-original restrictions and diagnostic isolation MUST remain. Template identity MUST NOT be treated as Set identity. Distribution, issuance and observed form evidence MUST be checked for conflicts rather than resolved by a hidden precedence/default key.

#### Scenario: Prepare unassigned stock before a roster exists
- **WHEN** authorized staff prepare permitted blank stock with exact physical identity before applicant assignments or sitting bindings exist
- **THEN** the existing stock-preparation workflow remains usable without fabricated administrations, and applicant use remains separately gated by exact composition/form/sitting validation

#### Scenario: Conflicting form evidence
- **WHEN** the distribution record indicates Set A and issued/scanned evidence indicates another Set
- **THEN** key-dependent processing is held for an authorized recorded resolution and neither key is silently substituted

#### Scenario: Same geometry from another kit
- **WHEN** a stock item or capture identifies a different kit/form from the administration despite sharing the sheet geometry
- **THEN** cross-kit/form use is rejected with no production claim or raw score

#### Scenario: Incomplete QR-disabled page set
- **WHEN** a required page is missing, duplicated or belongs to another attempt/sitting
- **THEN** automated commit remains blocked and no template-only or latest-page fallback supplies the missing evidence

#### Scenario: Acquire unresolved scanner evidence before production binding
- **WHEN** the existing scanner receives an image whose applicant/sitting/form is unresolved or ambiguous
- **THEN** it may retain scoped quarantined intake and perform permitted physical/identity parsing without choosing a kit/sitting or creating production/stock claims or scores; later adoption/claim/use requires exact resolution and applicable current acceptance, and ambiguity remains held

### Requirement: Raw, conversion, finalization and release remain separate
Raw acceptance MUST preserve bounds, precision, provenance, current revisions and reasoned replacements, and invalidate dependent current derived/conversion work atomically where applicable. Internally computed conversion MUST pin exact raw revisions, approved applicable norm/rule versions and typed outputs. Supported externally computed Direct Assessment finals MUST remain a distinct typed-final contract with exact sitting/composition and explicit external provenance; they MUST NOT fabricate raw observations, norm identities or internally computed conversion lineage. Finalization MUST use the existing shared locked completeness predicate appropriate to the declared raw/conversion or external-final contract; raw acceptance, kit activation or attendance closure MUST NOT imply finalized/released results.

#### Scenario: Norm successor does not silently change results
- **WHEN** a new approved norm version becomes available
- **THEN** existing conversions, finalized snapshots, released views and document bytes remain unchanged until the separately permitted explicit operation creates a successor

#### Scenario: Raw correction before finalization
- **WHEN** an authorized permitted raw input changes
- **THEN** dependent current derived/conversion readiness becomes stale atomically and finalization cannot use the old dependency vector

#### Scenario: Accept a supported externally computed final
- **WHEN** an authorized scorer records a supported external Direct Assessment final for an exact eligible administration
- **THEN** it retains the required typed final values and external provenance without invented raw/norm evidence, and norm-dependent consumers cannot treat it as an internally norm-converted result

#### Scenario: Enter externally calculated composite aptitude finals
- **GIVEN** the selected profile declares final output scales for direct and derived raw metrics
- **WHEN** the scorer opens **Aptitude Final Scores**
- **THEN** every such metric is available for typed final entry and included in submission, even when its raw rule is derived; the raw-scoring mode still keeps derived raw values read-only
- **AND** both scoring modes display the configured metric name without appended metric codes or inferred construct-code aliases; external provenance and existing server authorization, scale validation, completeness and audit rules remain unchanged

### Requirement: Downstream consumers retain selection and confidentiality fences
Consultation, applicant/Program Head views, admission support, result sheets/notifications, release scheduling/readiness, reports and assistant projections MUST retain exact selected result/sitting identity and existing typed-scale, source and scope fences. Unbound or unready administrations MUST be unavailable rather than fall back to raw percentages, latest profiles, another sitting or manufactured zero. This change MUST NOT recalibrate models, invent scientific evidence or reopen finalized results.

#### Scenario: Complete attendance without scoring readiness
- **WHEN** a completed session has a grading ledger but no valid assessment binding or complete converted result
- **THEN** existing scoring work remains discoverable and downstream release/result consumers remain unavailable without leaking keys or confidential norm tables

#### Scenario: Historical released result
- **WHEN** a successor kit or norm is prepared after a result was released
- **THEN** authorized consumers and notification/document bindings still resolve the recorded released snapshot rather than the new preparation

### Requirement: Final-only entry and imports use the existing typed-final authority
Scheduled and Direct Assessment final-only work MUST bind the exact eligible Kit/profile/sitting with the `external_final` operation. Entry MUST provide every required PR and attributable source; zero MUST remain a real value and missing MUST remain incomplete. The existing typed-final persistence MUST store the exact outputs and per-metric provenance without raw revisions, norm identities or fabricated ScoreRecords. Reopen MUST restore keyed attribution faithfully. Score-only, all-in-one and multi-session import/review/resume adapters MUST freeze an explicit final-versus-raw contract, output scale, source and exact Kit/target sitting before staging and use the same validation at commit; raw CSV semantics MUST NOT be silently reinterpreted.

#### Scenario: Enter and reopen six finals
- **GIVEN** an exact eligible final-only sitting and authorized scorer
- **WHEN** the scorer saves all six required PRs, including a valid zero, with attribution and reopens them
- **THEN** the same typed values and per-metric sources return, no raw/norm rows are required and no shared-source input silently overwrites distinct references

#### Scenario: Invalid or incomplete external input
- **WHEN** a required final/source is absent, a scale is unsupported or a PR is outside its approved range/precision
- **THEN** save/commit is rejected or remains explicitly unready without manufacturing zero, changing the scale or borrowing another metric/sitting

#### Scenario: Typed-final import review and resume
- **GIVEN** a staged final-only import with exact Kit, metric/construct/PR/source and target-sitting context
- **WHEN** authorized staff review, commit or resume through any supported score-bearing import mode
- **THEN** the same typed-final authority is used and a stale/mismatched target cannot be replaced by a latest/sole session or raw-score interpretation

#### Scenario: Import creates the sitting before recording its finals
- **GIVEN** all-in-one commit or Guidance resume uses the direct-assessment assignment helper before score recording
- **WHEN** that helper binds a final-only definition
- **THEN** the initial frozen procedure operation is `external_final` and import remains acquisition provenance; later same-Kit reuse does not conceal an incorrectly frozen raw-import operation

#### Scenario: Clear and finalize without raw work
- **WHEN** authorized staff clear an unfinalized final-only result, resupply its complete finals and finalize
- **THEN** prior current finals are superseded, the UI returns to awaiting final scores after Clear, completeness depends on the required finals rather than raw rows, and the finalized snapshot freezes exact typed outputs/source/sitting identity without internal raw/norm lineage

### Requirement: External-final explanations distinguish origin and audience
The selected finalized result's origin MUST determine its explanation independently of the profile's raw-derived classification. Guidance MUST receive the supplied PR, external-final origin, attributable staff-only source and an explicit not-calculated-locally state rather than a fabricated raw/component/norm table. Actual internally calculated results MUST retain their frozen explanations; absent internal evidence MUST remain unavailable, not be labeled externally supplied. Applicant and eligible academic released projections MUST use explicit audience-safe fields, PR notation and a generic method note; private attribution, raw/capture fields, actor/Kit/internal result IDs and confidential norm details MUST NOT be serialized merely because a component does not render them.

#### Scenario: Staff sees supplied finals rather than a fake formula
- **WHEN** Guidance opens an external-final result, including supplied composite aptitudes
- **THEN** each supplied PR is identified as external, source attribution is available under staff authority and calculation state says not calculated in NEXIAM; no internal formula or norm derivation is invented

#### Scenario: Student and academic released score views
- **GIVEN** an authorized current release tied to an exact frozen result/document
- **WHEN** the applicant or eligible academic viewer opens the score table
- **THEN** values come from that released result, show PR and a safe external-final explanation, and the serialized payload contains only that audience's permitted fields

#### Scenario: A newer sitting exists after release
- **WHEN** a later active/finalized sitting exists while an earlier result document remains the authorized current release
- **THEN** the released inline table, academic view, document and notification binding still agree with the released snapshot rather than displaying the newer live result; pre-release and held access remain denied

### Requirement: Final-only documents preserve supported tags and missingness
Word, HTML, builder and preview data MUST resolve the exact selected finalized result and its explicit construct mappings. Existing supported aptitude aliases and `scores_rows` MUST remain usable without a new metric-code placeholder family. Available final PR0 MUST render as zero; absent raw/final/overall data MUST remain unavailable/blank and MUST NOT be filled from an attempt-wide ScoreRecord or another sitting. An overall alias MAY use an explicitly defined supplied overall/General Ability output under its existing meaning; it MUST NOT average six PRs or invent zero. System-owned builder tables MUST adapt final-only headers/columns to final/PR semantics. Authored Word/HTML headings and structure MUST remain template-owned; authored HTML `scores_rows` MUST retain its three-cell body shape with blank raw cells rather than silently rewriting headers or misaligning rows.

#### Scenario: Existing Word and HTML templates
- **GIVEN** supported per-aptitude final/raw tags in a Word template and `scores_rows` in HTML
- **WHEN** a final-only result is rendered
- **THEN** final aliases resolve the correct supplied constructs, raw cells are blank and authored headings/structure remain unchanged; HTML `scores_rows` keeps its established three-cell shape, context diagnostics flag raw-oriented wording for owner review and no nonexistent raw observations are introduced

#### Scenario: Overall, zero and missing values differ
- **WHEN** a final-only result has a real PR0 but no defined overall output
- **THEN** that PR renders as0 and overall aliases remain blank/unavailable; neither a six-PR average nor a fabricated zero overall is produced

#### Scenario: Final-only canvas and template diagnostics
- **WHEN** a final-only result is previewed with builder score components or a template requesting raw-only/unavailable overall fields
- **THEN** canvas and real output use the same final-only data, no illustrative raw rows appear, and existing diagnostics explain the unavailable fields without rewriting templates or relaxing unknown/malformed-tag validation

#### Scenario: System-owned final-score table differs from authored templates
- **WHEN** a builder-owned score table is rendered for final-only data
- **THEN** its generated headers/columns and canvas use final/PR presentation without a raw column, while arbitrary authored HTML/Word remains unchanged and acceptance uses an owner-reviewed suitably labeled template

#### Scenario: Exact selected result has no raw values
- **GIVEN** the applicant also has legacy score rows or a different finalized sitting
- **WHEN** data for the selected final-only result is prepared
- **THEN** those other rows cannot fill its missing raw/final fields and no already rendered/released bytes are changed

### Requirement: Final-only downstream availability does not invent raw statistics
Approved external PRs MUST use the existing explicit construct/typed-scale mappings for aptitude-plus-GWA admission support without changing model calibration, benchmark policy, cutoffs or admission/clearance decisions. Score availability in academic lists MUST recognize the applicable finalized typed result rather than require ScoreRecords. Raw-only distribution/average/passing statistics MUST explicitly exclude or mark final-only data not applicable instead of manufacturing raw rows, all-zero distributions or failed applicants.

#### Scenario: Existing model consumes an approved PR
- **WHEN** an approved final-only PR enters existing admission support
- **THEN** its value/scale/construct and independent GWA retain their established meanings and the course-compatibility output is not represented as the aptitude-score calculation

#### Scenario: No raw rows in a scored final-only cohort
- **WHEN** an academic list or raw-only report encounters finalized final-only applicants
- **THEN** valid typed results are recognized as scored where applicable and unsupported raw/pass statistics are explicitly N/A/excluded, not zero or an invented PR cutoff
