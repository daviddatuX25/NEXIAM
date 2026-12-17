# D-086 — Intake academic grades snapshot + privacy consent link

**Status:** GO WITH CONDITION — approved by David on 2026-08-05 (**amended same day: catalog-driven grades**)  
**Related:** E2-S02 intake field contract; D-085 applicant access; GF-08 consent

## Decision

### A. Digital academic grades on public apply (consultation evidence)

Hard-copy Form 138 / TOR remains required at the Registrar. Independently, the apply form collects a **digital academic grade snapshot** so Guidance can use it during later consultation without re-keying from paper.

| Item | Binding |
|---|---|
| Purpose | Consultation / counseling evidence only — not enrollment SIS or long-term academic records (BR-026 still holds) |
| Hard copy | Still required F2F at Registrar (Form 138 / TOR) |
| **Data model (scalable)** | Grades are **not** hard-coded subject columns in PHP/UI. Catalog table `intake_grade_fields` (code, label, kind, required, scale, sort, active) drives the apply form; submitted values live in `admission_attempt_grade_values`. Same pattern as `privacy_policies`: seed now, Registrar CRUD later |
| E2 seed defaults | GWA + English + Filipino + Mathematics + Science (active rows — editable via data, not code releases) |
| Disposition | **REWRITE / ADD** — legacy apply had GWA only; founder requires digital grades for consultation |
| **REJECT** | Hard-bounding subject names (`grade_english`, …) in schema/UI/validation |

### B. Privacy / terms consent with full-text link

Legacy apply used: “I have read and agree to the **Privacy Policy**” with a dialog loading the active published policy.

| Item | Binding |
|---|---|
| Disposition | **PRESERVE** legacy consent pattern |
| UI | Checkbox required + hyperlink opens full active privacy/terms text (dialog) |
| Content | Active `privacy_policies` row; seed includes collection of personal data **and** digital academic grades for consultation |
| Staff manage | Registrar setup CRUD may follow later; E2 ships seeded active policy + public read |

## Non-goals (E2)

- Upload of scanned report-card images (separate file intake gate)
- Replacing Registrar hard-copy verification
- Full staff CRUD UI for grade-field catalog / privacy CMS (data model + seed first; CRUD screens follow)

## Amendment — unified published PublicPolicy consent (2026-10-08)

Founder direction supersedes Part B's separate `privacy_policies` active-row source for **new** intake consent. New intake MUST use the current institution's general designated `kind=privacy` `PublicPolicy` and its exact immutable `PublicPolicyRevision` selected by `published_revision_id`. The applicant receives the published revision's full text and submits its PublicPolicy ID, revision-row ID, and SHA-256 digest of `title + NUL + content`; the final submission Action locks and rechecks the policy and revision before any write. An absent/invalid designated published policy means no submittable intake. `privacy_policies` is not a fallback.

This changes no historical provenance: retain existing `admission_attempts.privacy_policy_id` values and the legacy relation for old records; do not remap numeric IDs, backfill old attempts, or infer old revisions from a current policy. New PublicPolicy-consented attempts store `public_policy_id` plus the immutable consent receipt in payload and leave `privacy_policy_id` null. A historical public policy row without an explicit receipt revision remains of unknown revision.

Local/testing demo data MAY provide a visibly synthetic designated policy only when no eligible policy or any prior designation exists, and MUST use the same PublicPolicy Save/Publish/Designate actions as staff. The fixture is not institution-approved legal content and MUST NOT auto-seed or designate production policy; production text remains subject to institutional review.

The founder also authorizes the existing `/communications/policies` workspace to manage PublicPolicy `kind` and, separately, to designate an already-published general privacy policy for intake using the existing policy publish authority. Designation is a separate receipt/audit mutation after publication, not a draft checkbox or publish side effect; it changes no text/published revision and adds no role/grant or central approval stage. Retire the legacy `/setup/privacy` editor as a writer, while preserving its table, old rows and `admission_attempts.privacy_policy_id` as history. The designated published PublicPolicy revision—not the legacy editor—is the current public and consent source.

Clarification (2026-10-08): `PublicPolicy.kind` is a draft classification, may change only before first publication/reference, and is snapshotted on each new revision; historical revision kinds remain NULL/unknown. `is_designated_intake` is current institution-selection metadata, not draft or revision content, and changes only through the separate receipt/audit-backed `DesignateIntakePublicPolicy` action using existing own-source publish authority. Selection uses expected target revision and expected current selected policy ID, changes no content/published pointer, and does not automatically replace a withdrawn selection. A published privacy root whose old snapshot kind is NULL may be explicitly republished unchanged to establish new privacy-kind evidence; a published root classified as ordinary policy cannot be relabeled and requires a new privacy policy. Duplicate existing selector flags cause migration failure rather than automatic reconciliation.

Only general office-issued PublicPolicy documents may use the `privacy` kind or become the institution's intake source; program-attached policies remain ordinary policy documents and cannot be designated.

## Amendment — Catalog-grade intake retirement (2026-10-11)

Founder direction retires Part A's digital academic grade snapshot collection and seeded GWA/subject requirements from active Public Apply, staff intake/review/correction/amendment, Applicant Portal, intake imports, setup readiness (`/setup/grades`), and ordinary demo/practice preparation. New ordinary intake records store no catalog grade values and leave the existing nullable `admission_attempts.gwa` column `NULL`.

Existing catalog definitions (`intake_grade_fields`), grade snapshots (`admission_attempt_grade_values`), benchmark source bindings (`admission_benchmark_subject_bindings`), and historical scalar/payload evidence remain intact and dormant for historical records and independently governed downstream model bindings. This amendment does not remove physical Form 138 / TOR verification at the Registrar (governed by the document checklist and admission clearance) or examination assessment. Part B and the 2026-10-08 unified published `PublicPolicy` consent amendment remain binding; `Admission/Show` renders privacy consent in its own dedicated **Privacy policy consent** card without catalog grade rows or the `"No catalog grades on this attempt."` empty state.
