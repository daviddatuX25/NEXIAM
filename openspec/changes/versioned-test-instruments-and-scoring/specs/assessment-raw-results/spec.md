## ADDED Requirements

### Requirement: Observation and correctness remain separate
The system MUST preserve machine observations and human review evidence independently of scored-item correctness/points. The detector and client viewfinder MUST remain blind to answer keys, expected answers, correctness, raw scores and norm tables. Accepted item scoring SHALL reference the current effective reviewed observation, stable profile/form item identity, exact key/Set and supported scoring-rule revision. A key change MUST NOT rewrite an observation or silently recalculate an accepted result.

#### Scenario: Keyed correct item count
- **WHEN** a synthetic approved profile with a correct-item-count rule receives a resolved selected response equal to its pinned key
- **THEN** scoring awards one raw point while the original detection/review evidence remains unchanged and independent

#### Scenario: Detector receives scoring data
- **WHEN** a detector payload or response includes an answer key, expected answer, correctness or score
- **THEN** the existing blind-detection contract rejects or redacts it and no accepted score follows from that payload

### Requirement: Incompleteness and invalidity are not zero
A reliably located mapped item with an accepted blank or incorrect response SHALL score zero only under the approved rule. Unresolved/ambiguous/stale evidence, missing pages, missing/unlocated mapped rows, absent/ineligible applicants and invalid or unadministered required measurements MUST NOT be replaced with zero or a partial accepted total. Acceptance SHALL be atomic for the explicitly requested complete metric subset: unresolved inputs required by a requested metric MUST reject that command, but unsubmitted incomplete subtests MUST NOT prevent retaining a different complete subtest/measurement. A dependent composite with missing components SHALL remain unavailable; retaining a valid component alone MUST NOT invent or require that composite.

#### Scenario: Confirmed blank versus missing item
- **WHEN** one candidate has a reviewed located blank and another has an unlocated required row
- **THEN** the approved blank rule can produce zero for the first item but the second candidate's required raw result remains incomplete

#### Scenario: Missing second page
- **WHEN** a two-page required capture has only Page 1 or Page 2 resolves to a different applicant
- **THEN** raw acceptance is blocked by the existing pairing/completeness rules without partial raw writes

### Requirement: Valid raw metrics and explicit composites
The system SHALL calculate subtest raw totals from the exact accepted scored-item inventory, distinguish item count from metric bounds/units and calculate derived raw metrics only from the specified current valid inputs in the same administration. Supported sums MUST reject cycles, repeated inputs, incompatible units, out-of-range totals and converted-scale inputs. Composite outputs SHALL be read-only with respect to independent manual entry while their components are authoritative. Numeric precision MUST follow a supported approved procedure rather than hidden integer truncation.

#### Scenario: Complete synthetic raw composite
- **WHEN** two approved same-administration raw components are 2 and 3 in compatible count units and the profile specifies their sum
- **THEN** the derived raw metric is 5 with dependencies on both exact raw revisions, not an additional five-item observation grid

#### Scenario: Incomplete or incompatible composite
- **WHEN** a required component is missing/invalid or an input is a final converted `0–100` score rather than a raw metric
- **THEN** the composite is unavailable and no partial sum or converted-scale input is accepted as raw

#### Scenario: Precision unsupported by the profile
- **WHEN** a decimal measurement is submitted to an integer-only count metric or unsupported measurement procedure
- **THEN** the system rejects the input instead of truncating or rounding it into a valid raw result

### Requirement: Authoritative manual measurements without fabricated items
The system SHALL preserve provider-independent manual and imported raw-result entry for eligible administrations. The request MUST explicitly identify metric and raw scale and validate the profile's source-defined bounds/procedure, not a global 0..100 limit. An approved manual subtest total or separate timed/recorded measurement MUST be source-attributed and MUST NOT fabricate item observations, correctness or confidence. Required recorded measurements remain incomplete until valid procedure evidence exists. A raw maximum MUST NOT imply an equal number of MCQ items.

#### Scenario: Approved measure above one hundred
- **WHEN** a synthetic approved recorded metric permits an integer raw value above 100 and the scorer submits an in-range measurement with required procedure evidence
- **THEN** profile-specific validation accepts it without applying the legacy 0..100 request cap or inventing item answers

#### Scenario: Unverified Manual Dexterity procedure
- **WHEN** a draft references Manual Dexterity but the official units/timing/error rules/procedure are unverified
- **THEN** that procedure cannot approve or yield an authoritative measured raw result from a guessed count or apparatus

### Requirement: Reviewed raw retention while norms are unavailable
The system SHALL allow authorized staff to retain accepted immutable raw-result revisions when approved applicable norm tables are unavailable. These results MUST be shown as `Awaiting norm conversion` when required raw work is complete but conversions are missing. Raw-result persistence MUST NOT populate legacy complete-score markers, finalize grading, trigger consultation auto-assignment, prepare a final result document, release results or supply percentile-based admission inputs. Existing OMR physical qualification and source gates MUST remain prerequisites for production OMR raw acceptance.

#### Scenario: Save raw work without norm tables
- **WHEN** all required verified raw inputs are accepted but no approved applicable norm package exists
- **THEN** the raw evidence is durable and reviewable, the state is Awaiting norm conversion, and all normative finalization/release/model gates remain blocked

#### Scenario: Incremental complete subtest retention
- **WHEN** staff submits a complete valid Vocabulary raw result while Computation and a recorded measure are not yet available
- **THEN** Vocabulary is durably accepted with its own provenance, the other metrics and dependent composite remain incomplete/unavailable, and the administration remains raw_incomplete with finalization/release/model progression blocked

#### Scenario: Complete the remaining raw work later
- **WHEN** the remaining required subtest/measurement results are validly accepted later
- **THEN** the system derives only composites whose exact required components are now current and valid, retains the earlier accepted provenance, and projects Awaiting norm conversion while required conversions are missing

#### Scenario: Synthetic detection proof without physical qualification
- **WHEN** a new profile has passing synthetic digital OMR evidence but lacks genuine required supplier/device qualification
- **THEN** profile/raw-layer readiness does not enable production OMR capture acceptance

### Requirement: One source-aware revision authority for all ingress
Manual entry, staged imports and reviewed OMR confirmation SHALL use one authorized raw-result acceptance authority with fresh eligible-roster/administration scope, deterministic locks, expected revisions, exact-payload idempotency receipts and atomic redacted audit. Accepted raw/item/measurement revisions MUST be immutable and include source/dependency provenance. Source replacement MUST require an explicit reasoned successor and MUST NOT silently overwrite manual or OMR evidence. Ingestion staging/row review/office consent and existing OMR claim/duplicate rules MUST be preserved.

#### Scenario: Retry and conflicting payload
- **WHEN** an accepted raw command is retried with the same idempotency key and identical payload, then with different values
- **THEN** the identical retry returns its receipt without another revision and the changed payload is rejected as conflict

#### Scenario: Manual overwrite of reviewed OMR result
- **WHEN** a manual/import path targets an accepted OMR raw metric without a reasoned source-replacement command
- **THEN** the write is rejected without changing capture provenance or accepted metric revisions

#### Scenario: Atomic multi-metric acceptance
- **WHEN** one requested metric is valid but an input of another explicitly requested metric is stale or the actor's authority/roster eligibility has changed
- **THEN** the command rejects that submitted vector, preserving all prior accepted raw results; a missing unsubmitted metric is not a failed member of the command

#### Scenario: Idempotent demo refresh preserves unrelated history
- **WHEN** a developer refreshes the named synthetic fixture through its approved demo seeder/reset command
- **THEN** the operation touches only demo-owned profile/package/applicant/assignment/result data, preserves unrelated and institutional history, reuses stable identities without duplicate receipts or revisions, and reports the documented starting state; no destructive global reset is implied
### Requirement: Raw-result authority is scoped to the exam and its exact administration
Every raw-result read or write MUST resolve the completed exam's internal grading ledger by the scoped E foreign key and bind the exact eligible applicant assignment and administration. Numeric overlap between exam, ledger, or child identifiers MUST NOT select a different target. Fresh capability and resource/workspace scope, expected revisions, and source-aware acceptance remain mandatory; an exam-based transport does not broaden raw-result authority.

#### Scenario: Overlapping identifiers do not select another administration
- **GIVEN** the requested exam identifier equals an unrelated grading-ledger or administration identifier
- **WHEN** an authorized scorer submits raw results for an eligible applicant
- **THEN** acceptance uses only the ledger and administration related to that exam and rejects any foreign assignment without changing prior raw evidence

#### Scenario: No-paper manual-only raw acceptance
- **GIVEN** a Direct Assessment administration is explicitly bound as no-paper with a valid profile and no paper, seat, Set, kit, or capture pins
- **WHEN** an authorized scorer records a supported manual raw measurement
- **THEN** the source-attributed raw revision may be retained without fabricated item observations, while import and OMR sources remain denied for that no-paper administration

#### Scenario: Imported result cannot claim manual no-paper provenance
- **GIVEN** a no-paper Direct Assessment accepts only manual-source raw input
- **WHEN** an import or OMR command attempts raw acceptance
- **THEN** the command is rejected without changing accepted revisions or relabeling its source as manual

### Requirement: External Direct Assessment finals remain distinct from raw and norm evidence
A supported externally computed Direct Assessment final MUST be recorded with its explicit external source/provenance as one `0–100` final score per required Aptitude Area, distinct from raw-result revisions and norm-converted final-score provenance. It MUST NOT fabricate raw metrics, norm/table identities, or conversion revisions. Existing raw retention, conversion applicability, material qualification, finalization, and release holds remain independent and unchanged.

#### Scenario: Accept externally computed Direct Assessment final
- **GIVEN** an eligible Direct Assessment has an approved supported direct-final contract and an external `0–100` value for a required Aptitude Area
- **WHEN** an authorized scorer records that result
- **THEN** the system retains the explicit external provenance for that area without creating raw observations or a norm conversion

#### Scenario: External final is not norm evidence
- **GIVEN** a Direct Assessment has an external final but no applicable approved norm data
- **WHEN** a norm-dependent consumer or conversion action evaluates the administration
- **THEN** no norm package, norm-converted score, or conversion is inferred from the external final; external provenance remains distinct

### Requirement: Exam-scoped raw changes preserve history under conflicts and material holds
Raw save and clear operations MUST use the exact exam-led administration and current accepted revisions. A material/source hold MUST remain distinct from an `Awaiting norm conversion` state. Stale, unauthorized, or conflicting save/clear/finalize operations MUST preserve accepted revisions and their provenance; existing review, qualification, and post-finalization correction holds remain independent.

#### Scenario: Material hold is not a norm wait
- **GIVEN** required raw work is absent or has a material/source integrity hold
- **WHEN** the administration readiness is evaluated
- **THEN** it remains blocked by that hold rather than being represented as valid raw work merely awaiting norms

#### Scenario: Stale save or clear preserves accepted evidence
- **GIVEN** a raw revision or administration state changed after the command's expected revision was read
- **WHEN** a stale save or clear is attempted
- **THEN** the command conflicts and leaves all accepted raw revisions and their source/dependency history unchanged

#### Scenario: Finalization race preserves accepted history
- **GIVEN** a raw save or clear races explicit finalization
- **WHEN** the losing command observes the finalized or stale state
- **THEN** it is rejected without changing the immutable result snapshot or accepted raw history
