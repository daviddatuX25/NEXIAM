## Context

Greenfield staff Create/Edit, profile, directory, and Home currently consume one `users.name` string. Result-sheet role-specific signatory names, titles, and credentials come from static config; `counselor_name` is separately derived from the applicant’s current consultation decision. `{{full_name}}` is already an applicant alias. `staff_profiles` is the staff-only identity boundary, so applicant-linked `User` names must not be decomposed or rewritten by this feature.

Legacy personnel screens also used a single free-text name, and legacy result-sheet configuration treated signatory strings as institutional settings. These are behavior evidence only. Existing free-text staff names and historical result documents are not safe to parse or rewrite.

## Goals / Non-Goals

**Goals:**
- Capture first and last name for every newly created staff account; middle name, suffix, and professional credentials remain optional.
- Keep existing staff accounts operable without guessed name-part backfills; use the existing display string until an authorized editor structures the name.
- Keep `users.name` as the composed full-name projection for existing staff consumers; keep applicant account behavior unchanged. Use only the structured first name (or neutral “Colleague” for unstructured legacy records) in the greeting.
- Explicitly assign one active same-institution staff account per signatory position, with HR as the assignment authority and an atomic audit trail.
- Resolve role-specific name/credentials tags from those assignments, and expose a clearly described generic `{{full_name_and_credentials}}` alias for the Guidance Counselor signatory. Keep `{{full_name}}` as applicant full name.
- Restrict signature components to signer-name bindings and derive the role line from the selected signatory binding.

**Non-Goals:**
- Editing historical PDFs/DOCX, changing non-default templates, or changing the public/production active template remains out of scope.
- Inferring signatory appointments from role helpers, capability grants, department labels, or counselor decisions.
- Changing result-release, score, applicant visibility, or general personnel authorization semantics.
- Adding new dependencies or a second role/authorization engine.

## Decisions

1. **Store staff-only name components on `StaffProfile`.** Add nullable `first_name`, `middle_name`, `last_name`, `suffix`, and `credentials` columns. New staff creation requires first and last names; edit requests accept no name-part change for legacy rows, but require first and last together when either is submitted. When structured identity is saved, compose `users.name` as first, middle, last, suffix in that order. Preserve unstructured `users.name` unchanged otherwise. This avoids altering shared ApplicantAccount names and avoids guessing culturally variable name order from existing text.

2. **Keep formal credentials separate from role/title.** Credentials live on `StaffProfile` and are optional. The staff member may set or clear their own credentials from My Profile; HR may also manage them on personnel Create/Edit. Credentials never enter `users.name`. Signatory position/title remains a separate institutional assignment. Composite output is the composed name alone when credentials are blank; otherwise append `, ` plus trimmed credentials. No automatic punctuation or credential parsing is attempted.

3. **Use an institution-scoped signatory assignment table.** Store `(institution_id, role_key, user_id)` with a unique institution/role constraint. The controlled role-key set matches the existing signatory slots. HR edits assignments through personnel Create/Edit (`hr.staff.manage`); office-level personnel actors cannot change the assignment set. Assignment changes, user/profile identity changes, and the existing personnel audit event stay in the same transaction. The assignment is explicit and is not inferred from Spatie roles or capabilities. Only active staff profiles in the same institution are selectable/resolved; an unassigned or inactive slot yields empty name/credentials, never a stale static-name fallback. Existing configured role titles remain usable as titles.
An assigned profile must also have structured first and last names; a stale assignment to an unstructured legacy profile resolves empty rather than falling back to `users.name`.

4. **Keep macros source-specific.** Existing `full_name` continues to alias `applicant_name`. Add canonical role-specific composites such as `guidance_counselor_full_name_and_credentials` and `registrar_full_name_and_credentials`; map the requested unscoped `full_name_and_credentials` to the explicitly labelled Guidance Counselor institutional signatory. Existing `counselor_name` remains the applicant’s consultation-decision counselor. Existing role-specific `*_name`/`*_credentials` keep their field meanings but resolve from the assigned staff profile.

5. **Make signature binding typed.** The server’s builder diagnostics accepts only designated signer-name/composite bindings for a signature component. Picker insertion supplies a role label derived from the canonical binding; preview and server rendering use that role label rather than the free-form field caption. Ordinary text/field components retain their existing binding behavior. The Personnel picker group is built from the explicit signatory catalog, not a substring filter that also captures applicant and institution names.

6. **Keep legacy data readable and seeded demos reproducible.** The additive migration leaves existing values untouched. Local/testing seeds exercise a structured staff account and one signatory assignment without changing real passwords/factors. Production activation requires an authorized HR operator to review and assign signatory positions; no source-code config name is treated as verified ownership.

## Risks / Trade-offs

- [Existing templates may display blank signatory names until explicitly assigned] → Provide the HR assignment field in the existing personnel journey and seed local/testing assignments; do not silently use unverified static names.
- [Legacy staff may still have only a full-name string] → Preserve that value and allow unrelated edits; neutral greeting fallback avoids displaying the full name as a greeting.
- [One staff member may hold multiple signatory positions] → Permit multiple role rows for the same staff profile while enforcing one owner per institution/position.
- [A queued render may observe a later assignment update] → Keep current result-sheet job/template pinning unchanged; assignment snapshots are not introduced unless existing renderer contracts require them. Verify the exact prepare/print path in tests and report observed semantics.
- [Existing dirty worktree includes overlapping personnel and result-sheet files] → Re-read each file before surgical edits and preserve unrelated in-progress changes.

## Migration Plan

1. Add nullable staff-profile name/credential columns and an institution-scoped signatory-assignment table with foreign keys, constrained role keys, and a unique institution/role key.
2. Deploy application code and additive migrations without changing existing names or assignments.
3. Local/testing seeders create deterministic structured demo identity and signatory mapping. Production operators review staff identity and explicitly assign each position before using the new composite tags.
4. Rollback is forward-only operationally: keep data rows and revert application code only after all consumers stop using new columns/tags; do not delete assignments or rewrite old generated documents as rollback cleanup.

## Open Questions

None. The unscoped composite is explicitly the institution’s assigned Guidance Counselor signatory; all other positions have role-scoped composites.

## Founder Amendment — One-Page ICAT Default (2026-10-28)

This amendment supersedes task 4.2’s original decision to leave the current seeded result template unchanged. The founder supplied `/tmp/nexiam-default-result-template.docx` as the replacement ICAT Word source (SHA-256 `ac5986c0aff996a52d79d023a95cce100aab42eb055f108a4b10bee7089fa4cf`). The tracked seed bundle and fallback asset must contain identical bytes and matching integrity metadata.

The generic `{{full_name_and_credentials}}` tag remains distinct from applicant `{{full_name}}` and resolves only to the institution’s explicitly assigned active, structured Guidance Counselor. Missing, inactive, foreign, or unstructured assignments render blank; static personnel names are not fallbacks. A clean seed activates the supplied Word template. Re-seeding refreshes the built-in Word asset but preserves an operator-selected active template. Existing generated documents, shared reset state, and public/production activation remain untouched.

Acceptance requires the analyzer to recognize the supplied macro, actual DOCX rendering to resolve the seeded signatory, and LibreOffice output to contain exactly one portrait page at the DOCX’s native page size.

## Founder Amendment — Scoped Public Release and Commit (2026-10-28)

The founder explicitly authorizes a local Git commit and public release of this result-sheet template change to `https://nexiam.dxtechph.online`. The actual public target is the dedicated `nexiam-document-demo` runtime and `document_submission_demo` database, not the main local Compose database. Current public read-only preflight found active `ICAT Results (Word)` row `1` on the prior `919eb5a…` asset; the structured identity columns and signatory-assignment table exist, but there are zero signatory assignments.

Commit and release only this change’s owned source/asset/test/contract deltas. Preserve the pre-existing dirty master-reference additions, untracked test file, unrelated repository work, current frontend build, live app/queue/maintenance split, private overlays, credentials, and persistent storage volume. Prepare a new release snapshot from the exact current app and queue source mounts; do not deploy the mutable full working tree. Back up the current result-template rows and the active DOCX bytes before reseeding. Apply no migration or synthetic/real signatory assignment; an unassigned `{{full_name_and_credentials}}` remains blank as required. Restore the prior source mounts and template row/file if postconditions fail.

## Founder Amendment — Named Guidance Counselor seed and assignment (2026-10-29)

The founder confirms that the existing canonical `guidance.counselor@nexiam.test` account represents **Raveena Galope**, with professional credentials **RGC, RPm**. Seed the structured first/last parts on that same account and store credentials separately from `users.name`; middle name and suffix remain null unless supplied. The local synthetic assignment seed must assign this same account to Guidance Counselor, not the separate `staff.guidance@nexiam.test` platform-test persona.

For the running synthetic public demo, update the same existing account through the authorized HR personnel Action and explicitly assign its Guidance Counselor position. Preserve its password, factor, and roles. Do not run a broad public seeder, reset, migration, create another account, or reseed/replace the active template. Verify `{{full_name_and_credentials}}` produces `Raveena Galope, RGC, RPm`, `{{full_name}}` remains the applicant, and the actual Word output stays one page.

## Founder Amendment — Staff may edit their own credentials (2026-10-29)

Professional credentials such as `RGC, RPm` belong to the staff member’s identity and may be edited or cleared by that same staff member on My Profile. HR retains the ability to correct credentials through personnel Edit. Office personnel may not change another staff member’s credentials; signatory appointment remains HR-only. Credentials stay separate from the name parts and from `users.name`. A legacy free-text name remains untouched when its owner changes only credentials.