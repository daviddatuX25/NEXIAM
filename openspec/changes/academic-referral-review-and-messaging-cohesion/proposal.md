## Why

A saved academic referral is discoverable only after staff find My Program's Follow-up tab; the referral emits no recipient notification or program navigation badge. Opening a referred applicant also crosses inconsistent route, release-evidence, protected-record and conversation-entry seams, so adding a bell notice alone would link staff into an incomplete workflow.

## What Changes

- Preserve the existing per-program **Follow-up** queue (canonical domain term: Targeted Follow-up Case); clarify that these are academic-review referrals, with an unresolved-case navigation count and accessible tab attention dot. Keep pending review distinct from unread messages and unread bell notices.
- Add privacy-safe, deduplicated in-app academic-referral notices to current authorized target-program reviewers; determine Program Head/Dean routing from explicit current ownership, not broad role strings. Do not add applicant/email notices in this cut.
- Repair canonical applicant entry, exact program/cycle context and tab/deep-link state; remove stale route references without compatibility aliases.
- Deliver one applicant-specific, read-only academic review using the shared result presentation where authorized: released results/sheet, referral reason, advising outcome and explicitly shared program-relevant context. Never expose the full Guidance workspace, unrelated counseling notes or other programs' information.
- Reconcile actual physical/digital issuance evidence with D-080 before changing protected access or academic thread eligibility. A ready document or print receipt alone is not permission to expose unreleased results; an unresolved policy gap blocks this portion.
- Converge case-page and Messages presentation on the same exact conversation root, shared component and read watermark. Retain **Staff discussion** and **Applicant conversation** as separate audiences; one selected transcript/composer at a time. No automatic copying, root creation on page load, storage merge or general employee chat.
- Produce isolated end-to-end proof across Guidance/Test Administrator, Program Head, owning Dean and applicant, including direct links, reply/read propagation, denied contexts and mobile.

## Capabilities

### New Capabilities

- `academic-referral-case-cohesion`: Connected referral attention, scoped academic review and exact-root conversation navigation across existing program, case and Messages surfaces. This is a behavioral contract, not a new authorization capability.

### Modified Capabilities

None in the published main-spec tree. This bounded integration builds on D-080/D-092, existing notification delivery, case-messaging and unified-hub contracts; it does not replace their independent domain rules.

## Impact

Implementation is confined to `system/`: existing consultation/referral Actions, protected-record and result-issuance predicates, Program Head/Admission controllers and queries, notification recipient/validity/template seams, navigation badges, shared applicant review and conversation surfaces. No new dependency, role, portal, general inbox, messaging backend or shared-data reset. Existing release, governance and notification work remains independent outside the named seams. This change is the single prospective owner for this connected correction, not a claim that historical owner tasks are complete.

Status: the founder-authorized minimal feature is integrated into the main working tree and published to the existing system. Complete dependencies preceded route/link activation; assets were published additively, old hashes retained and workers gracefully reloaded. Later parallel publication was preserved and its thread opener verified against byte-identical live assets. Office/AI expansion remains excluded; no shared reset, seed, credential change or fabricated release. HANDOFF separates actual synthetic creation proof from unauthenticated public deployment checks.

Follow-on scope requested 2026-10-20: fill out the existing Academic review using shared read-only Guidance assessment/TABFM display modules, exact-program safe evidence, persistent unavailable states and explicitly approved academic/vocational background. Preserve the existing advising layout, tabs, navigation, Discussion and workflow controls. Design §12 and tasks §12 record the contract and pending implementation; earlier rollout completion does not certify this follow-on.

Founder-approved follow-on: recording a completed F2F **Refer for Academic Review** must initiate the same current-document portal-copy issuance path as approve/modify/override. An effective unresolved target-program referral independently authorizes bounded academic review and its permitted sheet/discussion before asynchronous issuance completes. Issuance, referral resolution and admission clearance remain separate facts. This supersedes the blanket release prerequisite for that referral path only; Defer, applicant result access, Registrar scope, private-note exclusions and actual physical-delivery evidence remain unchanged. No automatic historical issuance backfill or public publication. Design/tasks §13 own this connected correction.
