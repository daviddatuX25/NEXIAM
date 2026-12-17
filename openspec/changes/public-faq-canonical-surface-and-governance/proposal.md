## Why

FAQs currently exist as internal knowledge records under `/knowledge`, and office ownership is limited to `registrar` and `guidance`. This leaves public visitors and authenticated applicants without a canonical, supported place to find answers, while the applicant portal has no FAQ widget and applicant requests cannot be grounded safely by Xiam. The `GroundingRouter` deliberately fails closed for applicants; without a narrow applicant-safe read contract, allowing applicant FAQ retrieval risks widening staff knowledge capabilities or exposing internal content.

FAQ authority is also disconnected from policy lifecycle. An FAQ may explain an institutional rule without being tied to the immutable `PublicPolicyRevision` that governs it, so a later policy revision cannot reliably make dependent answers ineligible. Finally, Institutional Administration needs to publish general institutional guidance—such as campus directives, the university calendar, and general guidelines—without acquiring authority over Admissions/Registrar or Guidance content. Joint FAQs also need explicit multi-office approval rather than an implicit single-office decision.

This change establishes one canonical public/applicant FAQ delivery path, makes FAQ publication authority traceable to policy revisions, enables narrowly scoped Admin ownership, and allows applicants to retrieve only active, audience-eligible public FAQ content.

## What Changes

- Add an unauthenticated `/faqs` reader and an FAQ widget in the Applicant Portal. Both surfaces support FAQ categories, search, and a clear escalation path to office inquiries; the public route exposes only published, audience-eligible content.
- Define a dedicated public FAQ DTO/projection that explicitly selects approved fields for public and applicant delivery. Internal notes, draft content, approval metadata, and other staff-only fields are not serialized to either reader.
- Extend FAQ office ownership to `admin` for general institutional FAQs, including campus directives, the university calendar, and general guidelines. Admin authority remains limited to its own office-owned content and does not grant a superuser or cross-office override over Registrar/Admissions or Guidance governance.
- Support cross-office FAQs through an explicit multi-office consensus digest/signature record. A joint FAQ requires the participating offices' required approvals before publication; signatures bind to the reviewed FAQ version so edits cannot reuse stale approval.
- Add an applicant-specific adapter in `GroundingRouter` for safe retrieval of active public FAQs whose audience includes applicants. Keep the existing staff knowledge capability and staff retrieval rules separate; applicant grounding must not grant staff capabilities or retrieve internal FAQ content.
- Track FAQ dependencies on immutable `PublicPolicyRevision` records. Publication records the governing revision(s); when a governing policy advances, dependent FAQs become logically invalid/ineligible until reconciled and approved against the current policy, without rewriting historical policy revisions.

## Capabilities

### New Capabilities
- `public-faq-canonical-surface`: Public unauthenticated and applicant-authenticated FAQ browsing, categorization, search, and escalation to office inquiries.
- `faq-governing-policy-linkage`: Revision-pinned linkage between FAQs and PublicPolicy revisions, with logical invalidation when governing policies update.

### Modified Capabilities
- `knowledge-governance`: Expand supported office ownership to include `admin` for general institutional FAQs, preserve strict own-office authority, and require multi-office consensus signatures for joint FAQ publication.
- `xiam-grounding`: Add safe applicant-scoped retrieval of active, audience-eligible public FAQs without granting staff knowledge capabilities or exposing internal records.

## Impact

- **Database:** FAQ governance persistence will need to represent office ownership including `admin`, version-bound cross-office consensus signatures, and FAQ-to-immutable-`PublicPolicyRevision` dependencies with enough state to determine logical invalidation. Historical policy revisions remain immutable.
- **Backend:** Add canonical public/applicant read routes and narrowly scoped query/projection logic; enforce published status and audience eligibility on the server; integrate applicant-safe FAQ retrieval through `GroundingRouter`; extend governance approval and dependency-validity checks. Existing staff authorization remains the authority for internal knowledge management.
- **Frontend:** Add the public `/faqs` reader and Applicant Portal FAQ widget with category/search states and office-inquiry escalation, using the public FAQ projection rather than staff knowledge payloads. Extend the existing knowledge governance UI to support Admin-owned general FAQs and joint-office approval state.
- **Tests:** Add backend coverage for anonymous and applicant visibility, audience/status filtering, DTO field exclusion, applicant/staff authorization separation, Admin own-office boundaries, consensus signature/version invalidation, and policy-revision dependency invalidation. Add frontend coverage for public and applicant browsing, categories/search, empty states, and escalation links.