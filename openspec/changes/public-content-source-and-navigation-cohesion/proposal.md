## Why

Staff can author overlapping “institutional policies” in Xiam Knowledge and office/program public policies in Communications, while the current labels imply both are the governing source. The founder requests clear Announcements/Public policies navigation, the incumbent staff table/card management pattern, a readable pinned-paper public policy bulletin, and a canonical source handoff for later Xiam integration.

## What Changes

- Label the existing announcement workspace **Announcements** throughout staff navigation, headings, breadcrumbs, links and guidance. Keep **Communications** as a navigation group, not an announcement-only page pretending to be a content hub. Public policies is its sibling, not its child.
- Reuse `SwitchableListView`, the existing Table/Card/Responsive toggle, kit tables/cards, pagination and separate Create/Edit pages for announcements, public policies and retained FAQ/internal-procedure management. Both presentations consume the same scoped rows and actions.
- Use the existing Communications public-policy aggregate as the single canonical authoring/publication source for public standing documents, including institutional/general policies. Registrar/Guidance identifies the issuing owner; General versus Program identifies placement. This does not confer institution-wide regulatory authority on any publisher or introduce a central approval stage.
- Retain genuinely internal procedures and explanatory FAQs in governed Knowledge. Retire its misleading “Institutional Policies / GWA cutoffs / quotas” authoring promise. Public-policy copies and operational fact copies require record-by-record disposition; do not bulk migrate, publish, delete or reclassify sensitive text.
- **BREAKING, implementation-gated:** inventory and migrate every caller of retired Institutional Policies authoring, then remove obsolete editors, routes, commands, navigation, prompts, tools, seeds, indexes and fallbacks. Converge retained Knowledge management on `/knowledge` (`knowledge.*`) and retire duplicate `/setup/policies` wiring. Preserve required source/version/approval/citation history and legitimate canonical retrieval; content migration or disposable-record deletion needs explicit approval. No permanent route aliases or competing public-policy store.
- Replace general and program public-policy link lists with a consistent responsive **policy bulletin**: restrained paper-like cards, a decorative pin, issuer/placement context, published-version metadata, a derived excerpt and one Read policy link. Full documents remain readable pages, not image/PDF-only cards. Preserve the institutional theme and legal consent boundary.
- Distinguish staff **Manage your office/program policies** from **Read published policies**. Guests, applicants and staff use the same public reader; private drafts/history remain capability scoped. Applicant policy reading and basic navigation must not depend on Xiam availability or ask allowance.
- Record actor/resource/purpose/destination-aware domain source contracts and verify their allowed/denied reads. **Published-only applies to public guidance, not every Xiam read:** authorized staff draft inspection, previews, internal procedures and operations remain available only through existing capabilities/scope/purpose; applicant own records obey their access/release rules. NEXIAM viewing does not grant provider disclosure. Future domains reuse their owners' Queries/lifecycle rules, not AI copies. New provider/tool/applicant-source activation remains separately gated in Xiam.

## Capabilities

### New Capabilities

- `public-content-cohesion`: source responsibility and safe legacy disposition; clear staff/applicant navigation; equivalent staff table/card management; eligible general/program public-policy bulletin and full reading; domain-owned read handoff and independently gated Xiam adoption.

### Modified Capabilities

None in the current `openspec/specs/` baseline. This follow-on extends the completed, unarchived `shared-public-communications` delivery and narrows overlapping Knowledge authoring semantics; it does not rewrite its historical tasks or claim the new behavior is shipped. Existing announcement, policy, profile/media and PrivacyPolicy authority/lifecycle contracts remain binding except the explicitly planned display/navigation and duplicate-authoring cutover.

## Impact

- Human surfaces: `Support/Navigation/StaffNavigationBuilder`, Communications Index/Form/policy pages, Knowledge pages/controller route callers, Setup readiness copy, public Home/policy directories/readers/program policy links, and capability-filtered applicant navigation.
- Read owners: `AnnouncementQuery`, `PublicPolicyQuery`, `ProgramPublicProfileQuery`, canonical PrivacyPolicy/consent, `KnowledgeCatalogQuery`/source access and lifecycle. A minimal safe bulletin projection derives previews from the published revision; no independently editable summary copy.
- Source cutover needs exact row/version mappings, fresh existing authorization, immutable review evidence and atomic replay/audit under the owning domain before application. Unknown/synthetic/internally classified sources remain held, never automatically public.
- Later Xiam gateway, evidence/navigation, provider/privacy and evaluation work belongs to `xiam-assistant-architecture-reset`, especially pending tasks 17.9–17.10 and the public guidance handoff. This plan records its prerequisites, not permission to edit that concurrent implementation.
- Physical requirements, digital fields, grade catalogs, admission availability, quotas, benchmarks, windows and notification settings remain separate owners. Their previously observed consumer gaps are explicit external prerequisites for authoritative answers, not bundled operational rewrites.
- No dependencies, production runtime/services, shared hot pointer, database rows, accounts, grant sets, private inquiries, canonical legal text or implementation files change during this planning turn. Bulletin composition needs founder visual acceptance before code; planning validation is not runtime acceptance.
