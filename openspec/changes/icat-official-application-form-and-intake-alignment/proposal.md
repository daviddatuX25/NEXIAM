## Why

Applicants and Tagudin staff need the supplied official ICAT Application Form 1a and Notice of Admission Form 1b to agree with NEXIAM's digital record, Registrar acceptance and published examination schedule. Earlier discussion mixed this Letter-size form with the separate Folio result sheet and overstated numbering, auto-assignment and image-processing readiness; this plan separates those concerns before implementation.

## Status

Implementation authorized by the founder's 2026-10-27 handoff for the official Word candidates, nullable intake fields, exactly two active choices, standard request/evaluator validation, native intake alignment, private two-stage printing and bounded Registrar quick-copy. This authorization does not permit shared/public migration, reseeding, live policy mutation, template activation or deployment. Existing domain Actions retain decision authority.

Founder amendment: applicable new submissions require citizenship, birthplace and complete track-specific school facts. Storage for all eleven new school/ALS fields remains nullable and has no historical backfill; new-entry validation is conditional: current SHS and SHS graduates use the upper school section with expected versus actual completion month/year, transferees use last-attended month/year in the lower section, and ALS uses separate provider/address/completion facts without an invented SHS strand. Preserve historical unknowns and unrelated partial corrections. Email and religion remain optional; sensitive declarations retain their existing rules. School-address suggestions may prefill only explicit stored addresses, with editable/manual fallback. Remove Received by/Date and Testing Personnel template tags while retaining physical handwriting lines; permit validity remains system-controlled. Add empty named photo-frame slots only—no applicant-photo upload or photo resolution.


## Problem Statement

The official paper workflow and online intake currently ask applicants and clerks to repeat information. Printing must remain optional, the supplied artwork must remain recognizable and geometrically faithful, and a submitted application or tentative allocation must never look like an approved scheduled exam permit. Tagudin staff must not receive applications pretending to be processed for other campuses.

## Solution

Keep one official combined Letter document and one applicant record. Offer an early application copy whose NOA portion is clearly not yet valid, followed by a schedule-complete copy only when the Registrar has accepted the application and Guidance has published a current assignment. Applicants who use a school-provided paper form can write their reference and later their published schedule without paying to reprint. Use the existing Word-template workflow, private document delivery and native intake surfaces; add only the fields and bindings supported by the actual form and approved collection policy.

## What Changes

- Preserve exact official Form 1a/1b artwork, unequal section proportions, labels, photo frames, signature lines, branding and cutting line; no redesign or replacement by the result sheet.
- Add typed native intake support for LRN and place of birth, plus a field-by-field mapping for school address, completion/attendance month-year, citizenship, optional religion and optional cultural-group specification. Unknown historical values remain unknown. The proposal to default citizenship to Filipino is not proof of anyone's citizenship; require review rather than silent attribution.
- Derive the primary processing campus server-side from Tagudin's existing institution scope. Record an optional second campus as preference-only information; it never selects another campus's programs, offices, quotas or exam sessions.
- Keep the current number authoritative until an institutional application-number format and migration/lookup contract are confirmed. Never hardcode the specimen's MC2025 or invent a TC prefix.
- Provide two-stage download access with explicit pending/accepted/unpublished/published/cancelled/reassigned behavior; rendering never performs acceptance, assignment, publication, physical verification or clearance.
- Make optional applicant-photo evidence eligible for both official photo boxes through the existing document-upload ownership boundary, with a safe print derivative and no-photo glue-on fallback. Keep production upload defaults off; enabling this item is a separate authorized choice, not implicit in adding a photo binding.
- Add full-school-name help text without rewriting existing applicant text. The official application uses full school names, not result-sheet abbreviation tags.
- Provide a bounded, authorized quick-copy view in admission-clearance review using existing disclosed fields; no external SIS connection or new generic export project.
- Record fresh-seed defaults, existing-record preservation, runtime separation and safe demonstrations. A seed default does not update a staff-edited live policy.

## User Stories

1. As an online applicant, I want my saved answers printed in the official form so I do not need to retype them.
2. As an applicant without printing access, I want to use the institution's paper form and my existing reference so I am not forced to buy a printout.
3. As an offline applicant, I want authorized counter assistance so phone or internet ownership is not an admissions prerequisite.
4. As an applicant, I want to distinguish submitting an application from Registrar acceptance so I do not assume I already have an exam slot.
5. As Registrar staff, I want to accept applicants under existing authority, including the institution's handling of partial documents, without a print operation making that decision.
6. As Guidance staff, I want only accepted applicants to enter the eligible scheduling pool.
7. As an applicant, I want tentative room/time allocations withheld so I do not travel on an unpublished schedule.
8. As an accepted scheduled applicant, I want a published-schedule copy of Form 1b so my exam instructions match my current assignment.
9. As an applicant who already printed, I want to write the later published details on my existing paper without a mandatory reprint.
10. As staff, I want a cancelled or superseded assignment to stop producing a current permit while old documents remain historical.
11. As a Tagudin applicant, I want to see clearly that my application and course choices are for Tagudin.
12. As an applicant, I want an optional second-campus preference without a false promise of cross-campus processing or transfer.
13. As an applicant, I want guidance to enter my full school name rather than an abbreviation so the official form is accurate.
14. As an applicant, I want to supply my LRN and place of birth without guessed values being inserted for me.
15. As a transferee, I want the appropriate prior-school/attendance section populated without fabricating high-school completion facts.
16. As an applicant, I want to leave sensitive optional declarations unanswered without the form interpreting omission as No.
17. As an applicant, I want to upload a suitable photo when explicitly enabled, without mandatory manual file resizing.
18. As an applicant without an uploaded photo, I want both original photo frames preserved so I can attach physical photos.
19. As an applicant, I want a preview that does not crop my face or name tag without my awareness.
20. As staff, I want receipt and testing-personnel fields filled only from actual authorized facts, not from whoever requests a print.
21. As staff, I want template preview and final output to use the same production conversion path so a one-page preview is meaningful.
22. As staff, I want long names, addresses and school names handled without clipped text, unreadable shrinking or a silently added second page.
23. As Registrar staff reviewing clearance, I want to copy permitted applicant details individually without manual retyping or implying enrollment was completed.
24. As an operator, I want fresh production seed defaults to disable unapproved ID-copy requirements and online uploads without rewriting historical evidence or staff choices.

## Capabilities

### New Capabilities

- `icat-official-form-lifecycle`: faithful combined official form, stage-safe availability, scoped rendering, source provenance and print acceptance.
- `icat-native-intake-alignment`: fixed typed field parity, full school names and Tagudin-bound campus preferences.
- `icat-optional-photo-and-counter-assistance`: opt-in photo evidence/derivative integration, off-by-default seeds, paper alternatives and clearance quick-copy.

### Modified Capabilities

None in the promoted specification tree. Existing acceptance, publication, private storage, fixed declaration and clearance contracts are preserved, not redefined. The new form MUST NOT import result-release printing side effects.

## Implementation Decisions

- Use the existing institution/program authority and native intake controls; no dynamic application-form builder, campus tenancy engine or generic condition language.
- Separate applicant facts, authorized receipt facts, current published scheduling facts and template layout. One code-owned, purpose-scoped form context projects them for existing template consumers.
- Use Word-based authoring and real PDF conversion; an official-artwork background plus bounded text/image placeholders is a candidate requiring conversion/visual proof, not an assumed supported feature.
- Preserve original source bytes and pin provenance; activate only an approved derived template. Do not change the historical prefix in the original artwork without a documented institutional decision.
- Keep one combined sheet at both stages; applicant portal guidance explains whether the lower portion is not valid, awaiting publication, or current. Early copies cannot expose an apparently valid approval statement.
- Do not assume a morning start matches the printed 8–11 AM interval. Only mark a standard box for the matching actual interval; a nonstandard interval requires an approved supplement treatment with the exact published time.
- Keep optional photo upload separate from physical-photo acceptance, inspection and clearance. Byte ownership and review remain in the existing document/storage workflow.
- Strictly retire the third program preference from active intake, requests and processing; the official Form 1a and digital intake now govern exactly two program choices (`program_preference_1_code` and `program_preference_2_code`).
Require nonblank Strand and two distinct current in-scope program choices on both public submission and staff entry. Add the same direct completeness check before acceptance; direct accepted staff/import writers must not bypass it. Historical incomplete pending applications can be corrected through the existing workflow; no express-intake subsystem is introduced.
- Access Key exclusion: The Access Key is strictly a digital authentication credential and is NEVER embedded or printed on official Form 1a or Form 1b. Beyond official room and date fields, only the exact session interval / call time is permitted on Form 1b, and nothing more.


## Testing Decisions

Primary seam: the authorized applicant/staff official-form request through the real form context, Word filler, queue/converter and private PDF response. Test observable fields, permit validity, access boundaries and artifacts rather than source strings or wiring.

Use existing admission/confirmation-slip, status-declaration, requirement-management, publication, storage and template-rendering test conventions. Add focused coverage for pending-versus-published disclosure, foreign access, stale scheduling/photo revisions, digit-preserving LRN, exact campus/program scope, photo optional failure, full school names and one-page Letter output. Inspect actual PDFs and compiled portal/counter surfaces with synthetic data; include no-phone/no-photo and handwritten-paper alternatives. One-page count alone is insufficient: compare artwork, cut line, field bounds, readability and signatures. Separate Folio result-sheet tests belong to the deferred result-sheet repair.

## Out of Scope

- Application auto-acceptance; auto-distribution changes; new scheduling/clearance policy; automatic physical verification.
- Multi-campus operational processing, foreign course catalogs, cross-campus exam/result transfer and central tenancy architecture.
- External SIS/API integration, bulk import-specific export formats, a new reports project or recording external enrollment.
- Mandatory print purchases, mandatory online photos, e-signatures, synthetic staff signatures or assuming the school provides free paper without confirmation.
- The rejected generic application-form builder, broad document-studio redesign, ODT parity and arbitrary PDF-to-Word conversion promises.
- Implementation of the separate two-copy Folio result-sheet pagination repair.

## Impact

Implementation, when separately authorized, belongs only in `system/` under Compose: native admission entry/correction/import, existing document-template catalog/filler/private artifacts, applicant portal and scoped staff review. Related changes retain ownership of document/storage infrastructure, fixed declarations, publication authority, guided office authoring and result-sheet behavior. See design for source maps, trace, dependency order, acceptance gates and migration safeguards.

## Further Notes

Primary source: https://drive.google.com/file/d/1GzD4GPPazuG-68Mk3c4rWG4oVTrTcCUY/view and the announcing post https://www.facebook.com/61566001350719/posts/122222039204533378/. The PDF inspected on 2026-10-26 is 408,290 bytes, SHA-256 `e94b8f71349ac582359c317d49f8036d695c1c416dfa88fab3457c97b8d9161d`, one page, 612 × 792 points, and already contains searchable text. It is not the Folio ICAT results template. Readiness of planning artifacts is not institutional approval of numbering, sensitive collection, printed-photo equivalence or original-document surrender.
