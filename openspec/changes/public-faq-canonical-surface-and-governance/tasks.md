## 1. Database Migrations & Domain Persistence

- [x] 1.1 Inspect existing knowledge-source office taxonomy, version persistence, policy revision schema, and migration conventions in `system/`; identify the minimal compatible persistence changes.
- [x] 1.2 Add `admin` to the supported office taxonomy for knowledge ownership without widening unrelated office authorization or capability grants.
- [x] 1.3 Add version-bound multi-office consensus signature persistence linked to `knowledge_source_versions`, recording participating office, signer, signed digest, reviewed version, and signature time; enforce uniqueness needed to prevent duplicate office signatures for a version/digest.
- [x] 1.4 Add revision-bound FAQ policy dependency persistence linking `knowledge_source_versions` to immutable `public_policy_revisions`, including the policy/revision identity and digest needed to validate currency.
- [x] 1.5 Add database constraints and indexes for office values, FAQ-version relationships, policy-revision relationships, and efficient lookup of dependent FAQs; preserve existing records and migration rollback safety.
- [x] 1.6 Update relevant model relationships, casts, and persistence mappings for consensus signatures and policy dependencies.
- [x] 1.7 Add migration/model tests covering supported offices, exact version/revision links, duplicate or invalid relationships, and preservation of existing knowledge records.

## 2. Authorization, Admin Office Scoping & Multi-Office Consensus Engine

- [x] 2.1 Update `KnowledgeSourceAccess` to resolve `admin` office ownership through its own `institutional_admin` head verification while preserving existing Registrar and Guidance checks.
- [x] 2.2 Ensure Admin authorization is based on fresh capability, institution, office, and resource-scope checks through the established authorization authority; do not grant global knowledge access or rely on role middleware.
- [x] 2.3 Enforce that Admin may create and manage only General Institutional FAQs, rejecting Admin edits, approvals, publication, or revocation of Registrar- or Guidance-owned content unless Admin is an explicitly authorized participant in that joint FAQ.
- [x] 2.4 Preserve creator/approver separation for each FAQ version and verify an approver is distinct from the version creator.
- [x] 2.5 Implement a canonical consensus digest over the FAQ version's reviewed public content, audience/publication governance fields, and exact normalized participating-office set.
- [x] 2.6 Implement the typed Action that records a participating office lead's signature against the exact FAQ version and digest; reject non-participants, unauthorized signers, stale versions, and altered replay payloads.
- [x] 2.7 Update publication to transactionally re-check the FAQ version and digest and require valid signatures from every exact participating office lead before publishing a joint FAQ.
- [x] 2.8 Invalidate prior signatures when the FAQ content, audience, governance state, office participant set, or version changes; retain historical signature evidence for audit.
- [x] 2.9 Add authorization and lifecycle tests for Admin own-office access, Registrar/Guidance isolation, creator self-approval rejection, exact participant requirements, unilateral publication rejection, stale digest invalidation, and concurrent edit/sign/publish conflicts.

## 3. Public Policy Linkage & Logical Invalidation

- [x] 3.1 Implement an authoring Action to attach one or more governing `PublicPolicyRevision` dependencies to a specific FAQ version and preserve the immutable revision identity in its history.
- [x] 3.2 Validate linked revisions against the FAQ institution, scope, and eligible governing-policy state; reject foreign-institution, revoked, or otherwise ineligible revisions without changing existing links.
- [x] 3.3 Implement current-dependency eligibility checks that compare each pinned revision with the authoritative current policy state and fail closed for superseded, withdrawn, revoked, or mismatched revisions.
- [x] 3.4 Integrate policy publication and withdrawal with dependent FAQ invalidation so affected FAQs become `needs_review` or equivalent and are immediately ineligible for public/applicant delivery and grounding.
- [x] 3.5 Ensure invalidation is transactional where feasible; where fan-out is deferred, keep the live revision check as the decisive read gate so no stale answer can be served during reconciliation.
- [x] 3.6 Implement an office-head re-certification Action that reconciles an FAQ against current same-institution policy revisions and requires the normal approval and any required consensus signatures before restoring publication eligibility.
- [x] 3.7 Preserve immutable policy revisions and historical FAQ dependency records when policies change or FAQs are re-certified; create a new reviewed FAQ version rather than rewriting history.
- [x] 3.8 Add tests for valid linkage, foreign-institution rejection, supersession and withdrawal invalidation, hidden retrieval during incomplete review, re-certification, and policy-publication/FAQ-publication race conditions.

## 4. Public & Applicant Delivery Surface (Backend & DTO)

- [x] 4.1 Implement `PublicFaqProjection` as an explicit allowlist DTO for stable FAQ identifier/link, question, approved answer, category, minimal office label/identity, updated time, and eligible governing-policy link.
- [x] 4.2 Implement `PublicFaqQuery` with authoritative active/publication/audience/governance/policy-dependency checks and optional category, office, and text-search filtering over eligible records only.
- [x] 4.3 Ensure public and applicant projections never serialize staff-only audiences, draft/prior content, internal notes, approval/signature metadata, source objects, private locators, or extraction/index diagnostics.
- [x] 4.4 Add the unauthenticated `GET /faqs` route and `PublicFaqController` action in `system/routes/web.php`, using the canonical query and public audience scope.
- [x] 4.5 Add applicant FAQ query/prop integration to `/applicant/admission-support`, requiring applicant audience eligibility and reusing the same public-safe projection without exposing staff knowledge payloads.
- [x] 4.6 Implement honest empty and no-match result responses and an office-specific inquiry escalation destination without implying that an inquiry was submitted.
- [x] 4.7 Add backend tests for anonymous access, audience and office/category/search filtering, exclusion of ineligible FAQs and result counts, applicant visibility, DTO allowlisting, and escalation destinations.

## 5. GroundingRouter Applicant-Safe Adapter

- [x] 5.1 Implement `ApplicantPublicFaqRetrievalAdapter` as a read-only adapter for the fixed `public_faq` source class and register it through the existing `GroundingRouter` path.
- [x] 5.2 Resolve applicant identity, institution, and surface only from trusted invocation context; fail closed when required trusted context is absent or mismatched.
- [x] 5.3 Filter candidate FAQs by caller institution, active status, explicit `staff_and_applicant_inquiry` audience eligibility, current approval/publication state, and valid policy dependencies.
- [x] 5.4 Rehydrate candidate locators from authoritative current FAQ versions and re-check eligibility before producing evidence; do not treat search indexes as authority.
- [x] 5.5 Return a validated applicant-safe `EvidenceBundle` containing only approved question/answer evidence and version/as-of provenance; return typed no-support/refusal when no eligible evidence exists.
- [x] 5.6 Attach verified canonical FAQ version links (`/faqs#<slug>` or equivalent exact entry) and eligible policy links (`/policies/<slug>`); withhold evidence when an exact canonical citation cannot be resolved.
- [x] 5.7 Verify applicant retrieval does not invoke or grant staff `knowledge.search` capabilities, staff detail queries, or any staff-only corpus path.
- [x] 5.8 Add tests for trusted institution scoping, active/audience filtering, policy invalidation, stale index candidates, exact citation/version links, missing context, and staff/applicant retrieval separation.

## 6. Frontend UI: Public Reader, Applicant Widget & Staff Governance Studio

- [x] 6.1 Build `system/resources/js/Pages/Public/Faqs.svelte` at canonical `/faqs` with responsive category pills (All, General / Admin, Admissions, Guidance), accessible search, result count, and no-result/no-published-content states; consume `PublicFaqItem[]` from `FRONTEND-PLAN.md`.
- [x] 6.2 Render escaped plain-text answers with approved disclosure/accordion behavior, office badges, keyboard/touch access, visible focus, reduced-motion support, and the `FRONTEND-PLAN.md` institutional surface tokens.
- [x] 6.3 Add public inquiry-deflection CTA and office-specific escalation links without bypassing inquiry submission requirements; pass eligible office-scoped FAQ props through `AdmissionSupport.svelte` callers into `system/resources/js/Components/Admission/OfficeInquiryWorkspace.svelte` for subject-input matching (exact FAQ card before review/submission; applicant may open or continue; never auto-submit or suppress).
- [x] 6.4 Build `system/resources/js/Components/Applicant/ApplicantFaqWidget.svelte for `/applicant/admission-support` with applicant-safe search/category browsing, empty states, and canonical FAQ/office-inquiry links; use `PublicFaqItem[]`.
- [x] 6.5 Update `system/resources/js/Pages/Knowledge/Index.svelte` to display Admin-owned General Institutional FAQs, joint participating offices, outstanding signatures, and `needs_review` policy status while retaining the existing list-first journey; use `KnowledgeSourceStaffItem[]`.
- [x] 6.6 Update `system/resources/js/Pages/Knowledge/Create.svelte` to author Admin General FAQs, select valid governing policy revisions, and declare only exact supported joint-office participant sets; use the `KnowledgeCreateProps` contract.
- [x] 6.7 Update `system/resources/js/Pages/Knowledge/Show.svelte` to show reviewed version/digest, office signature checklist, linked policy revisions, and re-certification state; public preview receives only `PublicFaqItem`, staff metadata never enters public props.
- [x] 6.8 Use shared `SwitchableListView` (which renders its own `ViewModeToggle` with `bind:viewMode={viewMode}`; standalone `ViewModeToggle` binds `bind:value={viewMode}`), `FilterToolbar` (search, mobile disclosure filter dialog, desktop filters snippet, `ActiveFilterChips`), and `OperationalCard` (`title: string` prop; snippet slots `leading`, `titleSuffix`, `status`, `summary`, `details`, `actions`) as specified in `FRONTEND-PLAN.md`; UI-hidden controls do not replace server authorization.
- [x] 6.9 Add frontend tests for public/applicant search and category states, disclosures, empty results, escalation/deflection behavior, staff governance checklist states, and 390px viewport overflow (`0px`) plus minimum 44px interactive targets.

## 7. Verification, Tests & Demo Seeding

- [x] 7.1 Add feature tests for unauthenticated public browsing, active/public audience restrictions, applicant-specific filtering, and public DTO field projection.
- [x] 7.2 Add feature tests for Admin own-office enforcement and denied mutation of Registrar/Guidance content, including broad helper-grant or elevated-rank attempts.
- [x] 7.3 Add feature tests for exact cross-office consensus signatures, signature/version/digest binding, stale signature rejection, and publication blocking until every participant signs.
- [x] 7.4 Add feature tests for policy revision publication/withdrawal invalidation, public and applicant exclusion during `needs_review`, and authorized re-certification against current revisions.
- [x] 7.5 Add feature tests for `GroundingRouter` applicant-safe retrieval, institution/status/audience scoping, policy freshness, no-support behavior, and exact canonical citation links.
- [x] 7.6 Add frontend tests for public reader and applicant widget category/search interactions, empty states, escalation links, and staff FAQ governance controls.
- [x] 7.7 Update seeders with clickable Admin General Institutional FAQ examples, a joint FAQ with realistic signature/review state, and a policy-linked FAQ suitable for public and applicant demonstration; do not seed or expose unsupported/ineligible content as published.
- [x] 7.8 Record demo staff/applicant credentials, seeder commands, and feature URLs in the active OpenSpec `HANDOFF.md`.
- [x] 7.9 Run the focused backend and frontend acceptance tests for the changed surfaces, then validate the OpenSpec change artifacts and report the exercised results in `HANDOFF.md`.

## 8. Staff sidebar destinations

- [x] 8.1 Place Messages, Announcements, Public policies, and FAQs in one `Communications & Support` section, each independently gated by its existing authorization/access check; use the canonical `/knowledge` destination for FAQs and remove the duplicate Public policies sidebar entry.
- [x] 8.2 Add/update focused staff navigation coverage for the four destinations, per-destination authorization omission, one-group placement, and no duplicate destinations; run the focused test and record its result in the handoff.

## 9. Public FAQ Discoverability & Institutional Footer

- [x] 9.1 Rebrand public footer heading from `NEXIAM services` to `Applicant services` in `HomeLayout.svelte`, preserving the separate `Admissions and testing powered by NEXIAM.` attribution.
- [x] 9.2 Add canonical `/faqs` to desktop/mobile institutional header navigation and footer Explore column in `HomeLayout.svelte`.
- [x] 9.3 Add responsive FAQ discoverability section on public homepage (`Home.svelte`) linking to `/faqs`.
- [x] 9.4 Add supplemental `faqs` destination to applicant sidebar navigation in `ApplicantLayout.svelte` mapped to `HelpCircle` icon, leaving server-authored 7-step pipeline builder contract intact.
- [x] 9.5 Add compact FAQ/support signpost card on applicant portal home (`Portal.svelte`) linking to `/faqs` and `/applicant/admission-support`, and restore missing `AlertTriangle` icon import.
- [x] 9.6 Add integration assertions in `tests/frontend/public-faq-surface.test.ts` for public header/footer FAQ discovery, footer institutional rebrand, applicant sidebar navigation, and portal signpost.
- [x] 10.1 Adopt conservative versioned-edit semantics: Edit creates a fresh successor FAQ draft; no prior/signed/approved/active version is rewritten. Only question/answer are editable; source title, key, class, category, audience, office, institution, and policy revision bindings remain protected. Require the exact latest version ID as conflict fence, create fresh citation/refusal fixtures, preserve exact pinned policy dependencies without advancing revisions, preserve the exact required consensus office set as version-bound requirements without copying signatures, and route successors through extraction, independent review, required fresh signatures, and publication. Keep the current active publication until publication of the successor; permit only an explicitly selected current active publication to be revoked while a successor is pending.
- [x] 10.2 Implement the authorized FAQ editor and successor-draft save path using the existing list → editor pattern; preserve validation/conflict input and protect governance metadata.
- [x] 10.3 Add regressions for prefill, save/reopen, immutable predecessor/protected metadata, invalid and stale input preservation, foreign-office denial, published-version continuity, fresh joint-signature requirements, active predecessor revocation versus historical denial, failed storage writes, and database-rollback artifact cleanup.
- [x] 10.4 Reduce redundant icons from the FAQ list's Edit/View actions while retaining accessible names and the existing table/card layout.
- [x] 10.5 Persist successor consensus requirements separately from signatures, include the exact office set in the publication digest, and reject publication until every required office signs the current successor version.
- [x] 10.6 Add capability-scoped revocation of only the current active publication independent of the latest draft, preserve historical revocation denial, check quarantine writes, use unique artifact paths, and clean failed/rolled-back files without deleting committed artifacts.
