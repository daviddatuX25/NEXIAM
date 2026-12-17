# Implementation contract — founder decisions 2026-10-24

Founder requested implementation, then explicitly selected:

1. Authorized Registrar/Guidance office groups participate in office-addressed topic threads through explicit coordination permission. Applicant/session context optional. No academic-case, program, HR/admin or other-office access inferred.
2. Either authorized office may resolve; explicit authorized reopen is required before continuing. Historical-cycle conversations read-only under continuing scoped access. Preserve history; no automatic deletion.
3. Applicant support: optional named handling claim, authorized release/reclaim; separate internal cross-office assistance using explicitly reviewed safe summary, no automatic transcript forwarding. Closed applicant inquiries stay closed; follow-up uses a linked new inquiry.
4. Public-policy Publish after saving defaults Off; existing source-scoped manage+publish authority, exact revision, atomic/idempotent operation, no intake designation or FAQ/internal review bypass.
5. Existing academic/governance discussions appear in Messages using the SAME existing threads and original domain authority. Context pages remain entry points. Program governance requires typed identity/independent access, no copied history.

## Integration ownership

Parent is sole integration owner for routes/web.php, CapabilityCatalog/GF-21 grant registration, navigation, shared Messages hub/controller/workspace/badges/notifications, master checkpoint, integration tests/build/browser, commits and any separately authorized deployment. Independent agents have exclusive owned paths; no tests/build/lint/formatter mid-flight. Agents do not reset/reseed/migrate databases, commit, deploy or change public assets.

- Content slice owns Knowledge controller/catalog/detail + Knowledge pages and content-only newly named adapters; not policy form, routes, capabilities, navigation or shared Messages.
- Publication slice owns public-policy composite command/request/controller changes and public PolicyForm only; not Knowledge pages, routes, navigation, catalog capabilities or Messages.
- Office domain slice owns NEW coordination domain models/actions/queries/migrations/access/tests only; no shared CapabilityCatalog, routes, notification/badge/nav or existing applicant-inquiry changes. Communicate exact capability/interface requirements to parent.

All workers preserve concurrent user/other-session changes. Shared-file edits require parent integration, never competing edits. Report precise changed files and necessary integration hunks. Parent sequences any later governance/support workers against shared ownership rather than launching overlapping edits.

Research instrument source conflict remains a research-acceptance gate, not a reason to invent evaluated results or block approved engineering. No manuscript/instrument edits. Existing local/testing inquiry eligibility remains until an explicitly approved production-eligibility amendment; this implementation request does not authorize removal of privacy gates or shared real-person test data.
