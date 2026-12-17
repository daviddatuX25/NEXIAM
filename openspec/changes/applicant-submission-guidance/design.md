## Context

The public `HomeLayout` already renders the institution name and campus in its sticky header. `Admission/Apply.svelte` repeats the full name above the form and renders the active application-window name plus cycle; those labels do not affect eligibility, which is enforced by `CurrentIntakeQuery`, submitted IDs, and `SubmitAdmissionAttempt`.

`Admission/Confirmation.svelte` currently presents one hard-coded list for every applicant. The existing institution-scoped `IntakeRequirement` catalog distinguishes active all-applicant and track-specific entries, including documents and containers. D-086 keeps physical Form 138/TOR verification at Registrar. Requirements are not verified by an online submission and must not be described as an acceptance, exam, or schedule gate.

## Goals / Non-Goals

**Goals:**
- Make the form heading lean by removing repeated identity and period labels without changing submission props or server eligibility.
- Give successful applicants an immediate, accurate list of current active all-plus-track catalog items for the applicant type submitted.
- Preserve the key/reference safeguards and state clearly that physical documents have not been submitted or verified online.
- Ensure the reminder contains only catalog-owned labels/kinds/mandatory flags; no applicant PII or internal verification data.

**Non-Goals:**
- Change intake opening/closing, application validation, eligibility, acceptance, exam booking, or notification delivery.
- Freeze a document checklist at submission, verify documents, or add applicant document upload.
- Promise a schedule, email, Registrar hours, deadline, or processing time.
- Add or infer an ALS selection option not currently present on the public form.

## Decisions

1. **Use the existing catalog, not a replacement static list.** Add a read-only `IntakeRequirementsForApplicantQuery` that scopes by current institution, active rows, and `all` plus the correct track. Map public `new` to `freshman` and `transferee` to `transferee`; preserve `sort_order`. Return only label, kind, and mandatory flag. The query is a confirmation reminder only; it does not establish checklist evidence.
2. **Store a refresh-safe, non-sensitive reminder.** After `SubmitAdmissionAttempt` succeeds, store only the catalog projection in session; the confirmation GET reads it on every load. Clear that projection when a new `/apply` form GET begins. Keep the reference flash and access-key pull-once behavior unchanged. No DB snapshot or schema change.
3. **Keep public intake identity in the shared shell.** Remove only the in-content institution and visible cycle/window lines. Keep `cycle` and `window` props because their IDs initialize the form and validation still uses them; keep the server closed/empty state.
4. **Use explicit next-step language.** Confirmation order remains reference and one-time access-key instructions, followed by a catalog-derived checklist and a direct applicant-portal action. State that online submission does not submit/verify physical documents and catalog entries are for Registrar review. Do not reuse legacy promises that verification releases an exam schedule.

## Risks / Trade-offs

- **Catalog can change after submission:** the session copy reflects the active catalog read for the successful submission request, not an immutable attempt checklist. Label it as the current preparation list and direct the applicant to confirm any later Registrar instructions; do not call it a verified/final ledger.
- **No catalog rows:** show an honest empty-state instruction to contact the Registrar for the current list; do not fall back to legacy hard-coded documents.
- **Session cleared or no confirmation receipt:** show a neutral message that the reminder is unavailable in this session and direct the applicant to the Registrar; do not claim the catalog is empty. An actually empty list captured at submission uses the separate no-current-list state.

## Confirmation QR recovery — 2026-10-15

Founder report: the QR is missing on application confirmation (canonical route `/apply/confirmation`, not `/apply/confirm`). Legacy `Applications/Success.svelte` supplies the success/next-step shape but no credential QR; PRESERVE the current greenfield collapsible slip and REWRITE only its unavailable-credential rendering. This remains the applicant own-access boundary (FR-030 / REQ-VS-003), not a permanent staff applicant-locator QR.

Observed browser states: a fresh submitted handoff draws a 176×176 QR; a direct visit with consumed/absent credentials leaves a transparent 300×150 default canvas. Entering an access key makes the same renderer draw successfully. The missing input, not the QR library or CSS, is the cause.

Decision: retain supplied handoff URLs verbatim; otherwise encode current-origin `/applicant/login`, adding the existing key fragment only when a key is present. Without credentials, explain that scanning opens sign-in and requires the saved access key and birthdate. Show the access key as unavailable rather than suggesting a hidden credential exists. Preserve the collapsed drawer and read-only GET; no authorization, session persistence, transaction, idempotency, audit, seed, or notification changes. Canvas rendering failure retains its existing visible error.

Acceptance: direct/reloaded confirmation renders a genuine credential-free login QR; fresh handoff preserves its exact encoded URL. Test real QR pixels in the component, then inspect the built Compose surface on desktop/mobile.

## Confirmation portal-entry repair — 2026-10-18

The confirmation CTA previously redeemed a voucher only while `credential_handoff` was present in the page props. That handoff is intentionally pulled from the session on its first render, so the CTA instead scrolled/focused the bottom access-key/birthdate form on a reload. A database-attached `ApplicantAccount` was not itself the cause: voucher redemption already resolves an existing account by applicant identity.

Keep the short-lived voucher server-side in the submitting session and expose only a CSRF-protected `POST /apply/confirmation/enter` action. The action reads the session-bound voucher, redeems the existing single-use challenge, verifies that the authenticated account belongs to the session's confirmation attempt, and redirects to the applicant portal. A matching authenticated applicant proceeds directly; another authenticated account is not silently replaced. `/apply/confirmation` remains canonical; do not add `/apply/confirm`.

Remove the confirmation-only access-key/birthdate form and its focus/scroll fallback. Keep manual sign-in on `/applicant/login` and keep the one-time QR behavior unchanged. Visiting `/apply` clears an unused confirmation voucher so a later application cannot reuse stale portal-entry state.
