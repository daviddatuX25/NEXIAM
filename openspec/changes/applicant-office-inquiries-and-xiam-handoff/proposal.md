# Applicant Office Inquiries and Xiam Handoff

## Why

Applicants need a bounded, authenticated way to ask the Registrar or Guidance office a question and follow the resulting exchange. Founder decision D-079 already requires a bounded applicant-confirmed inquiry handoff for a refusal, while leaving general inter-office messaging conditional. The approved scope here is intentionally narrower: two applicant-originated office queues, Registrar and Guidance, backed by synthetic-only actors until institutional privacy approval. It does not authorize general employee messaging, live applicant data, or an exception to any admission, release, or policy rule.

Correction: prior implementation evidence is a bounded dedicated-demo baseline, not acceptance for the founder's current live account. That account's inquiry DemoActor registration was verified false; its source/fixture provenance remains UNVERIFIED. Do not register or modify that account unless ownership is proven. Reopen founder acceptance for the page-availability, safe-owned-fixture, and existing-navigation corrections in tasks 9.1–9.4.

## What Changes

- Add an applicant-owned inquiry for exactly one office (`registrar` or `guidance`), rooted in the applicant's current institution, academic cycle, admission attempt, and stable ApplicantIdentity.
- Add message/read records, open/closed lifecycle, scoped ordinary Actions and Queries, safe notification intents, portal/staff HTTP adapters, and responsive pages using existing admission conversation patterns.
- Reuse the existing Action idempotency/audit/outbox, GF-21 `CapabilityAuthorizer`, `CaseConversationSnapshot` wire shape/token helper (namespaced per inquiry), notification dispatcher, and Xiam proposal/confirmation core. Human pages and confirmed Xiam proposals call the same Actions.
- Add three narrow Xiam catalog definitions: options (read), open (propose), reply (propose). Proposals perform read-only preflight; only authenticated human confirmation may invoke the ordinary Action.
- Register only dedicated synthetic applicant and Registrar/Guidance demo actors for the two new capabilities. Explicitly deny production and unregistered principals irrespective of ordinary role/permission grants.
- Preserve the existing applicant case-messaging feature and its RecordThread/ProgramHead ownership rules unchanged. Add only narrow integration registrations needed by this feature; one owner must integrate each shared registration file using a fresh read and anchored additive edits.
- Integrate the existing Office collection into the independently authorized Offices group in the applicant Messages shell through the founder-released navigation/list/search seam. Preserve the office inquiry roots, Actions, `ApplicantOfficeInquiryAccess` synthetic-only guard, cursor/token namespace, notices and current production denial; do not merge it with case threads.

## Capabilities (New applicant-office-inquiries)

- An applicant can create, list, read, and reply to their own inquiry while the admission attempt is active; they choose one office from currently available Registrar/Guidance destinations. Closed inquiries remain readable but cannot receive messages.
- Authorized synthetic staff can see and handle only the queue for their active office, institution, and cycle; they can reply and resolve, but cannot reassign, reopen, edit, or delete inquiries.
- Every write is payload-bound and idempotent, freshly authorized, audited, transactionally committed with its notice intent, and safe under retry/concurrency. Raw message bodies never appear in idempotency receipts, notifications, or list summaries. Xiam proposals may contain only minimized applicant-authored draft text needed for that applicant's explicit review and confirmation; never credentials or a raw conversation transcript.
- The normal human review-and-send path is complete without Xiam. Xiam may read safe options, prepare a preflighted open/reply proposal containing only the applicant's minimized draft, and execute only through existing confirmation after fresh authorization. Missing policy evidence remains a refusal; personal inquiries never imply a policy exception.
- Synthetic developer data is clearly labelled and clickable; no live data, production actors, attachments, clinical workflow, or new retention schedule is introduced.

## Impact

Implementation remains synthetic-only. The 2026-10-08 founder instruction releases only the narrow Office list/search/navigation integration to the appointed coordinator and authorizes isolated synthetic acceptance; it does not approve institutional privacy, production/live applicants, changes to identity/lifecycle/retention, or office domain protocol changes. Existing correction tasks and historical developer evidence remain distinct from this new alignment work.

The Office group uses the existing inquiry Query and detail/action contract. Any subject-search or navigation adapter must remain bounded to the current actor's already-authorized own inquiries and must not alter create/send/resolve/read semantics. Preserve existing `/applicant/inquiries` and selected detail URLs as compatibility entry points until all callers have migrated; then route them to the same Offices group and exact inquiry root. The case Messages shell never gates or serializes Office results based on case capability.