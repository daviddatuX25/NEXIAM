## Context

Planning only, 2026-10-05. Founder requests Announcements instead of the announcement-only “Public Communications” page, original staff table/card presentation, nonredundant staff/applicant flows, a pinned-paper public policy bulletin, reconciliation of the older Institutional Policies feature, and correct sources for later Xiam adoption. Preserve the completed `shared-public-communications` feature and other agents' work.

Observed before this plan: a fresh isolated Guidance Counselor session reached `/communications`, `/communications/policies`, `/setup/policies` with HTTP 200. Sidebar labels were Public Communications and Public policies; the policy workspace was table-only and breadcrumbed beneath the announcement workspace. The incumbent screenshot is `/tmp/nexiam-guidance-content-before-plan.png` (temporary evidence, not a committed asset). Prior read-only Compose investigation found independent Knowledge policy/FAQ rows and weak keyword support; no provider answer was exercised. Current applicant corpus retrieval is deliberately fail-closed.

Three overloaded names are distinct: Knowledge's `institution_policy` source class is narrative text; `Models/Ai/XiamInstitutionPolicy.php` configures emergency stop/disabled tools, not public documents; the legacy `PrivacyPolicy` model/table records historical intake provenance but is no longer consent authority for new submissions. The designated same-institution published `PublicPolicy` revision is the canonical public privacy notice and new-intake consent source. Retain legacy PrivacyPolicy rows and source identity for old attempts; do not remap or infer their revisions. The legacy generic KnowledgeDocument metadata/category store was not a third canonical institutional public-policy authority.

### Evidence and disposition

| Existing source / surface | Observed behavior | Target disposition | Trace |
|---|---|---|---|
| `legacy_codebase/application/resources/js/Pages/Admin/KnowledgeDocuments/{Index,Create,Edit}.svelte`, `app/Http/Controllers/Admin/KnowledgeDocumentController.php`, `app/Models/KnowledgeDocument.php` | Generic text/metadata, list then separate authoring, external sync, destructive delete | PRESERVE list/editor feel; REJECT unrestricted corpus-as-authority, unsafe external sync and deletion of referenced history | FR-088, GF-06 policy/own-data separation, GF-21/22; PCN-01/02/05 |
| Legacy `Admin/PrivacyPolicies/{Index,Create,Edit}.svelte` and PrivacyPolicyController | Separate legal catalog/activation; historical attempts may retain its FK | PRESERVE old records as historical provenance; use the same-institution designated immutable published PublicPolicy revision for public privacy reading and all new intake consent | FR-033/034/035, D-086 amendment and current public-intake-window-consent-authority; PCN-01/04 |
| `system/resources/js/Pages/Knowledge/{Index,Create,Show}.svelte`, `Ai/Knowledge/Actions/CreateKnowledgeDraft.php` | Institutional Policy label; independently authored rules/cutoffs/quotas; office-governed versions | REWRITE misleading public/operational authorship; KEEP FAQs and reviewed internal procedures | PCN-01/02/05; existing Xiam knowledge source/privacy gates |
| `Support/Navigation/StaffNavigationBuilder.php`, `Pages/Communications/Index.svelte`, `Pages/Communications/Policies/*` | Public Communications means announcements; policy breadcrumbs imply parentage; bespoke lists | REWRITE labels and navigation; PRESERVE separate editors and domain lifecycle; reuse kit table/card wrapper | FR-088, CAP-045/046/050/051, GF-22; PCN-02/03 |
| `Components/kit/SwitchableListView.svelte`, existing Knowledge/Examination consumers | Shared Responsive/Table/Cards pattern | REUSE, not a new list engine or visual convention | GF-22; PCN-03 |
| `Components/public/PublicPolicyLinks.svelte`, `Pages/Public/{Policies,ProgramPolicies,Policy,PrivacyPolicy}.svelte`, ProgramDetail | General/program link lists, full readers; legacy-only historical consent relation | REWRITE list composition to bulletin; KEEP readable text and exact placement/consent boundary, with new consent bound to designated immutable PublicPolicy revision | FR-088, existing publication contract; PCN-04 |
| Communications Queries and `Models/Foundation/PrivacyPolicy.php` | Current eligible PublicPolicy revisions; legacy PrivacyPolicy references on old attempts | KEEP PublicPolicy as current public policy and new-consent authority; preserve PrivacyPolicy only for recorded historical provenance; add minimal public provenance/preview projections in domain owners | PCN-04/05/06 |

These trace rows are planning acceptance targets, not new official FR/capability grants. Implementation must reconcile exact affected story/page and data contracts before schema changes.

## Goals / Non-Goals

**Goals:** one governing public-policy source; issuer distinct from placement; explicit management versus reading; shared staff table/card semantics; a restrained, readable bulletin in the incumbent institutional world; honest source availability and a reusable domain read handoff.

**Non-Goals:** changing Communications publication permission or program placement; replacing historical PrivacyPolicy records/links or remapping old attempts; a new central approver; automatically publishing old Knowledge rows; AI uploads/PDF ingestion, provider/tool changes, applicant corpus activation, new public FAQ routes, a redesigned homepage/ticker, corkboard assets, dragging/personal pinning, rewriting operational quotas/benchmarks/requirements/windows, or a runtime prototype in this planning turn. New intake consent is owned by the current intake authority and uses the designated immutable PublicPolicy revision.

## Decisions

### 1. Keep public policies; narrow Knowledge to its distinct job

“Institutional” is not a competing publishing department. A general public policy can be issued by Registrar or Guidance and apply to its stated audience; a program attachment restricts placement. Both use the existing PublicPolicy aggregate. Office attribution is not a claim that the issuer can enact every institutional rule. Preserve existing authorized issuing competence; uncertain policy ownership/content is a review hold, not a new permission.

| Content | Kept canonical owner | Knowledge treatment |
|---|---|---|
| General/institutional public standing document | Communications PublicPolicy + current published revision | Reference it; no second public-policy body |
| Program standing document | Same PublicPolicy, immutable exact program target | Reference exact eligible program document |
| Privacy notice | Same-institution designated published `PublicPolicyRevision`; historical PrivacyPolicy attempt references remain preserved | Read the exact canonical notice; new consent binds to its immutable revision, with no fallback to the legacy table |
| Internal procedure/runbook | Office-governed Knowledge version | Retain staff-only or explicitly jointly approved cross-office visibility |
| FAQ explanation | Office-governed Knowledge question/answer | Retain; link governing source where applicable; never declare copied live numbers authoritative |
| Deadline, required credential, offering, quota, benchmark, method, assignment | Respective domain Query/configuration | Source reference and contextual explanation, not independently authored live truth |
| Synthetic/unsupported/ambiguous record | Retained history with explicit hold | Not institutional proof; requires attributable owner disposition |

Alternative rejected: delete Knowledge entirely. Internal procedures and explanatory answers have a different audience and governance. Alternative rejected: keep both public-policy editors and manually synchronize. That preserves drift and double publication/revocation.

New Knowledge procedure authoring must accept internal audiences only. FAQ audience labels distinguish intended eligibility from actual enabled delivery; “intended for applicants” cannot mean applicant retrieval is active. Keep existing source IDs/classes until the owning reviewed migration defines their disposition; renaming a UI label alone is not that migration.

Existing rows need an exact version-bound review outcome: `retain_internal`, `reference_public_policy`, `reference_structured_source`, or `hold`. Record source ID/version/digest, owner, actor, reason, target kind/ID and target revision where available. Review cannot create authority by itself. If an old public document lacks a canonical target, an authorized owner creates an ordinary private PublicPolicy draft; publication remains a separate existing command. A link to an unpublished/withdrawn target never becomes public evidence. Keep old text/approval history private under its original access rules. No automatic content similarity match, mass deletion, broad SQL copy, re-attribution or audience widening.

Before enabling narrowed authoritative guidance, unreviewed/held duplicate candidates must fail closed under their owning source-eligibility contract. This is not a blanket prohibition on authorized staff draft/history/review inspection. A classification/reconciliation write needs an ordinary domain Action with fresh source and target scope, exact versions, normalized payload, stable operation/request identity, actor/source lock order, atomic review receipt/audit, stale/altered/revoked denial and retry-safe result. Source and target privileges are independent; no target publish right is inferred from Knowledge approval. Schema choice for retained review/binding evidence must be finalized from the audited row inventory before migration; it must not become a second policy-body store.

### 2. Labels and destinations identify the job

| Location | Planned label | Canonical destination / behavior |
|---|---|---|
| Staff Communications group | Announcements | Existing `/communications`; announcement rows only |
| Staff Communications group | Public policies | Existing `/communications/policies`; manage current authorized issuing scope |
| Setup readiness category | FAQs & Internal Procedures | Existing `/knowledge`; governed explanatory/internal records |
| AI controls | Xiam settings / existing controls | Existing `/setup/ai-center`; availability/tools/budget, not content publishing |
| Staff policy/announcement workspace secondary link | Read published policies / Read published announcements | `/policies` / `/announcements`; readonly public source, not another management action |
| Applicant existing help/navigation | Public policies; Announcements | Existing public directories, ordinary reading without an AI turn |
| My Programs | Public details; Program policies; Program announcements | Existing authorized editor and exact program reading links; catalog remains separate |

Policies and Announcements are siblings. Breadcrumbs: `Communications → Announcements → Create/Edit` and `Communications → Public policies → Create/Edit`; Communications is a non-link group label unless an actual hub is separately approved. Do not send a policy breadcrumb to an announcement list. General document terminology is “Public policy”; public placement says “General” or the actual program code, and issuing office is separately visible.

Knowledge converges on `/knowledge` and existing `knowledge.*` names. Migrate controller redirects, forms, filters, readiness, walkthroughs, page-pack alias, navigation and other callers of `setup.policies.*` before removing that duplicate family. No redirect/alias scaffold remains. Persisted citations/source keys are history, not obsolete route aliases; preserve them and freshly reproject eligible navigation through the existing Xiam owner when that caller participates. Route cleanup cannot widen access or invalidate existing source identities. The two old route families currently address the same records; do not migrate them as separate datasets.

### 3. Staff uses the original management pattern

Use `SwitchableListView` and its existing toggle: Responsive defaults to desktop table/mobile cards, with explicit Table/Cards selection. Reuse kit Table/Badge/Button and pagination. Tables/cards are presentations of one server-scoped, filtered/paginated collection; no second card fetch/filter/authz engine. Changing view preserves filters, page and record state, and executes no write. Header, modest filter bar and primary New action precede the list; create/edit stays on inner pages. Do not use public pinned-paper cards as a staff editor.

| List | Required table columns and equivalent card facts | Actions |
|---|---|---|
| Announcements | Subject, issuer, General/program placement, effective status, publication schedule, current revision | Draft Edit/Publish; released Correct/Withdraw/Read; withdrawn History only, each fresh-grant gated |
| Public policies | Title, issuer, placement, public state, published revision, saved revision/pending changes | Edit/history, Publish saved revision when newer, reasoned Withdraw; public Read only when eligible |
| FAQs/internal procedures | Question/title, content kind, owning office, intended audience, review/index state, version | Inspect/Create and existing authorized review/approve/index/revoke actions; historical public-copy disposition made explicit |

Search/status/placement filters must run after authorization in the Query and before pagination; empty versus filtered-empty versus denied are distinct. Do not expose foreign/private content through a search result, counter or hidden card. Existing table/card filter and pagination conventions govern parameter names. Avoid adding a giant dashboard or displaying cryptographic evidence by default; show technical approval/digest details on demand in the separate inspector.

Lifecycle language remains honest: announcement Correct requires publish authority and immediately releases the correction; policies/profiles Save draft does not change the current public revision. Use explicit “Save public correction” versus “Save draft” and show Current public/Saved draft versions separately. Withdraw explains public removal/history retention, requires a reason and retains input on failure. Pending actions prevent duplicate submits; conflict/offline/revoked state cannot show success before a domain receipt. Do not harmonize semantics by silently changing the shipped Actions.

### 4. Public policies become a bulletin, not another editor

Visitor mode Read within the existing institutional design. Homepage general policy section, `/policies`, program policy section and `/programs/{code}/policies` reuse one publication-card pattern and the same eligibility owners. The founder's paper-and-pin motif is the selected concept; its final visual execution still needs founder acceptance before code.

```text
Public policies                                      View all policies

+-----------------------------+  +-----------------------------+
|             o               |  |             o               |
| Privacy notice              |  | Guidance  ·  General         |
| Privacy Policy              |  | Policy title                |
| Short canonical excerpt...  |  | Short published excerpt...  |
| Reference ...               |  | Published date · Version 4  |
| Read policy                 |  | Read policy                 |
+-----------------------------+  +-----------------------------+

Program page: same cards, exact program documents only.
```

- Flat readable paper-like surface, modest border/shadow and a small decorative pin at the top. Use existing theme/type/radius/spacing tokens; readable dark-mode paper surface. No random rotations, paper image backgrounds, faux handwriting, corkboard, flutter/sound/drag, or pin button/state. The pin is aria-hidden and means no priority, endorsement or featured flag.
- Card order: issuer/content kind and placement → complete wrapping title → bounded plain-text excerpt derived from the exact public revision → actual publication/version metadata → one descriptive Read policy link. No nested competing links, invisible whole-card click handler or editing controls. Title remains fully accessible; excerpt is a preview, not the full policy.
- Derive the excerpt in the owning Query, not a separately editable/stored summary. Escape text; handle content safely without evaluating supplied HTML. Do not fetch private current drafts just to fill a card.
- The designated intake privacy PublicPolicy uses its actual published revision and truthful issuer/version metadata. Do not fabricate publication date/version from the legacy PrivacyPolicy hash. Reading cards/full text never accepts consent.
- Homepage remains a compact general bulletin with View all policies. Use a bounded preview (recommended six cards) and a complete discoverable general directory; exact bound is a view limit, never source eligibility. Include the designated privacy PublicPolicy once among the canonical general documents; never duplicate or silently substitute a legacy PrivacyPolicy row. No program attachment or lower homepage recent-news rail.
- Public directories use the same bulletin presentation; general and exact-program eligibility remain distinct. No program document leaks through general search or an “All” filter. A program reader can navigate to the general directory without duplicating its documents into the program collection.
- Small screens use one column, tablet/desktop increase columns only with readable card widths. No horizontal page overflow at 320/390px, 200% zoom or long titles. Read targets meet the existing 44px minimum, keyboard focus is visible, reading order is DOM order, and metadata is not color-only. Do not animate pins; existing reduced-motion behavior applies.
- The full reader is a calm document page: context/back link, complete title, issuer/placement, true publication/version metadata, full escaped text and matching directory link. Do not force a screenshot/PDF, card accordion or AI chat to read a document. Direct withdrawn/inactive-program access obeys the same denial as the list. Show neutral unavailability and a valid directory link without revealing private history.

### 5. Staff and applicants share reading, not editing rights

A Guidance Counselor manages Guidance-issued drafts through Public policies but can Read published policies from other authorized public sources through the same reader as a guest. An applicant uses the existing public directory and exact program destinations; no knowledge-manage capability or Xiam ask is required. Staff private inspection remains scoped. No new applicant authority to inspect drafts/internal procedures, no anonymous Knowledge catalog and no automatic creation of private inquiries from reading.

Use existing capability/state-aware applicant navigation for deterministic public links. This cut does not create a new public FAQ page or claim candidate FAQ audience metadata enables applicant AI access. Existing own-attempt/application/appointment/help routes remain authoritative for personal next steps. Do not promote a generic policy into a personalized instruction.

### 6. Canonical source handoff; Xiam connects later

| Question/fact | Read owner | Version/scope handoff | Current gap / later owner |
|---|---|---|---|
| Public general/program policy | PublicPolicyQuery current published revision | Stable policy + revision, issuer, institution, exact nullable program, status/time, canonical URI | Add minimal safe preview/provenance here; Xiam adapter/privacy approval later |
| Announcement/update | AnnouncementQuery + publiclyEligible | ID/revision, issuer/placement, starts/ends/withdrawal, URI | No independently authored FAQ copy; source class/tool handoff later |
| Program descriptions/photos | ProgramPublicProfileQuery published snapshot for public guidance; separately authorized staff editor/preview for staff work | Canonical Program identity + explicit profile/publication or draft revision/state, eligible media locators | Public DTO currently lacks citation provenance; extend owner projections without leaking drafts into public guidance or suppressing legitimate staff previews |
| Legal notice | PublicPolicy Query for the same-institution designated published privacy revision; legacy PrivacyPolicy relation only for historical admission provenance | Stable policy and immutable revision ID/number/digest + canonical legal URI; old consent revisions remain unknown unless already recorded | Reading is not acceptance; no generated legal copy |
| Explanatory FAQ/internal procedure | Knowledge source/version + current access/lifecycle | Version/approval, actual audience/office, source binding/disposition | Retained procedures do not become public-policy authority; applicant delivery remains held |
| Physical credential checklist | Registrar IntakeRequirement owner | Institution, applicant track, active/mandatory items; content-change revision must be defined by owner | Existing catalog not connected to applicant checklist; owner repair before AI answers |
| Required digital fields/grades | IntakeFieldPolicyRegistry + IntakeGradeField owner | Cycle/version and resolved constraints | UI/server policy parity gap is external prerequisite |
| Offering/windows | IntakeCatalogQuery/CurrentIntakeQuery + final submission Action | Institution/current period and offered state | Public display/control gaps external; no copied teaser/deadline as authority |
| Quotas/benchmarks/consultation/schedule/notification | Respective authorized domain Queries/Actions | Actual program/cycle/publication/state, only safe allowed fields | Separate owners; advisory benchmark not admission decision; internal settings not automatically public |
| Applicant next step/office inquiry | Existing own-attempt and scoped navigation/inquiry Queries | Authenticated own record + fresh release/lifecycle/office availability | Private conversation is never public corpus |

Use a small immutable read projection from existing owners, not a second content registry/body store. A later source reference needs kind, ID, version, issuer, institution, placement/audience/purpose, eligibility, locator, publication/effective metadata and observed-at time. Keep published-at distinct from retrieved-at. An optional derived index stores only source/version locators/minimum text and must rehydrate/reauthorize current source before release; deletion/withdrawal/scope loss cannot be hidden by stale embeddings. Source ID namespaces and exact registry classification for announcements/profile facts are the Xiam owner's gate, not an invented ninth class here.

Later Xiam tool work must re-use server InvocationContext, GF-21, GroundingRouter, EvidenceBundle and typed official navigation. Public reading alone does not authorize provider disclosure. Fix irrelevant-any-word support, exact-span citation, no-support/conflict and content-freshness handling before reporting grounded reliability. New factual paths are read-only; confirmation/mutation APIs and capability grants do not expand. Keep current applicant fail-closed until approved domain/projection/privacy/evaluation gates close. Existing Xiam tasks 16.4–16.6/17.9–17.10 and HANDOFF “Later content classification, integration, and redundancy assessment” retain ownership.

#### Founder correction: Verify canonical source ownership, removal of obsolete policy wiring, and context-aware Xiam access

**Core rule:** Xiam reads only information authorized for the current actor, resource scope, purpose and delivery destination, using the owning domain’s Queries and lifecycle rules. **“Published only” applies to public-policy guidance—not every Xiam read.**

- **Public guidance:** use the currently eligible published policy/profile revision and effective announcements. Exclude private drafts, withdrawn/expired content and invalid program placement.
- **Staff work:** permit draft inspection, previews, internal procedures and operational information only where existing capabilities, scope and purpose authorize them. Clearly distinguish drafts/previews/internal material from official public guidance.
- **Applicant work:** use eligible public information and the authenticated applicant’s own records, subject to each domain’s access/release rules. Deny staff-only material, other applicants’ records and protected unreleased information.
- **Provider disclosure:** permission to view information in NEXIAM does not automatically permit sending it to an AI provider. Apply the approved minimization and destination/privacy rules separately.

**One source per fact:** public policies use the canonical Public policies domain. FAQs explain or reference authoritative sources; operational facts come from their owning domains. Future domains must follow the same ownership/access contract rather than being copied into an AI knowledge store.

**Clean cutover:** inventory and migrate all callers of the retired Institutional Policies authoring feature, then remove obsolete editors, routes, commands, navigation, prompts, tools, seeds, indexes and fallbacks. Preserve required history; explicitly approve content migration or disposable-record deletion. Retiring duplicate authoring must not remove legitimate canonical policy retrieval.

**Evidence and freshness:** identify the source, version, relevant state and observation time. Recheck current authorization and eligibility before releasing cached/indexed evidence. Missing, irrelevant, conflicting or unauthorized evidence must produce an honest typed outcome—not a fabricated answer.

**Verification:** exercise allowed and denied staff/applicant/public reads, draft versus published states, withdrawal/expiry, scope changes and relevant release boundaries. Reading must not silently mutate state or record consent. Mutations retain their separate domain authorization and required confirmation.

**Report only exercised results.** Separate implemented, blocked and future-gated behavior; distinguish application integration tests from live-model evidence.

This correction applies to the owner Query handoff and verification ticket; it does not create a new AI-exposure capability. A human-authorized preview may remain `not_exposed` to Xiam or blocked for provider destination until that independent adapter/privacy gate is approved. Shared lifecycle/index helpers still needed by legitimate FAQs/internal procedures are not “obsolete”; inventory must distinguish those consumers before deletion.

Cutover inventory must cover human controllers/forms/readiness, retained private history and citations, named routes/navigation/page packs, Action/Query callers, prompt/skill instructions, tools/projectors, demo seeds/extraction/index workers and cache/fallback readers. Map each to canonical public policy, retained internal/FAQ source, operational owner or approved retirement. Remove duplicate public authoring branches and unused callers after migration, not just labels or one route family. Explicitly authorized disposable synthetic deletion must demonstrate no required history/receipt/reference dependency; otherwise retain it as nonauthoritative history.

### 7. Journeys and page states

| Story | Journey / observable success | Boundary proof |
|---|---|---|
| PCN-01 | Owner reviews an older Institutional Policy; public copy references one canonical public document, genuine procedure remains internal, uncertain/synthetic text is held | Exact revision/digest, independent source/target grants, no automatic publication/deletion/audience widening |
| PCN-02 | Guidance Counselor selects Announcements or Public policies; each opens the named list; Setup opens FAQs & Internal Procedures | No sibling-as-parent breadcrumbs; every obsolete route caller migrated; no permission change |
| PCN-03 | Clerk/lead switches Table ↔ Cards and manages the same record; sees saved-versus-public state and retains input after failed command | Same scoped page/order/count/actions; replay/stale/revoked authority; readonly withdrawn history |
| PCN-04 | Guest/applicant reads general or program bulletin, follows Read policy and returns to the matching directory | General/program separation; no private versions; legal reading creates no consent; mobile/keyboard/dark/zoom |
| PCN-05 | Staff/applicant sees honest source availability and ordinary public links when AI is disabled/exhausted | No provider call, no ask use, no private Knowledge exposure; intended audience not enabled delivery |
| PCN-06 | Xiam owner receives exact source handoff and later evaluates canonical public/own-record answers | New tools/provider activation remain blocked until source, freshness, privacy and independent model evidence |

All affected surfaces define loading, ready, empty, filtered-empty, denied, unavailable, error/offline, conflict/stale, action-pending and success separately. Cards and tables do not manufacture rows on error. Unsaved editor text survives validation/conflict/offline handling; publication only reflects committed result. Read access never writes content or consent.

## Risks / Trade-offs

- Similar policy names conceal different audiences → per-version source review; never classify by title alone.
- An old public-sounding internal record leaks during migration → preserve classification; require explicit target authoring/publication and fail-closed reviewed eligibility.
- Identical labels hide reading versus management → distinct actions and routes; same reader for every public audience.
- Attractive pins imply legal endorsement/priority → decorative-only semantics; true issuer/reference metadata and no invented seal/date.
- Tables/cards drift on scope/actions → one server projection and domain commands, presentation-only toggle.
- Source cleanup touches concurrent Xiam callers → one integration owner, inventory/contract handoff first, no concurrent edits to its execution core.
- Public policy contains an outdated operational claim → operational Query remains authoritative for current behavior; explicit review/source relationship, no semantic “latest wins” or unsupported automatic precedence.
- Old URI references survive in history → preserve event/source identities; freshly resolve navigation; no runtime compatibility route.
- Static preview looked polished before real behavior existed → no implementation acceptance without real source/publication/private-draft browser proof.

## Migration Plan

1. Finish planning, exact legacy/current caller and row inventory; obtain founder acceptance of the bulletin composition and review the per-record content ownership holds. No data mutation during planning.
2. Ship the presentation/read cut using existing Commands/Queries, scoped table/card lists and current eligible published content. Migrate navigation/read metadata; normal public access remains provider-independent.
3. Ship version-bound Knowledge disposition through its owning review Action, retaining old private history. Freeze ambiguous public/operational copies as held in narrowed eligibility; create target drafts only under explicit authority, publish separately. Reuse current independent internal approval rules. Complete canonical `/knowledge` caller migration and remove the duplicate route family in the same cutover, not as a parallel alias.
4. Verify source/list/detail parity, scoped operations/replay/history and actual staff/applicant/guest browsing; use additive visibly synthetic demo fixtures without changing existing accounts/legal content. Release with the established Compose/compiled workflow; do not recreate shared hot or clear other agents' hashed assets.
5. Hand exact Query/fields/eligibility/evidence and unresolved source gaps to the existing Xiam change. Separately approve and implement read adapters/retrieval/navigation, with isolated fake integration and live-model evaluation reported distinctly. This plan does not execute that gate.
6. Rollback is attributable successor disposition/publication through ordinary domain operations, never restoring revoked public copies or deleting history. Preserve mappings/receipts and reviewed content. A UI deployment rollback must not restore retired authoring/routes as permanent aliases; forward-fix until canonical callers agree.

## Open Questions / Execution Gates

- Founder visual acceptance of the proposed restrained pin-paper bulletin is required before a runtime UI cut. No new brand direction is requested; incumbent tokens remain binding.
- Which exact old version is a genuine institutional rule, internal procedure, explanatory FAQ, operational reference or synthetic/unsupported text requires owner evidence. The plan decides the domains, not the legal truth of existing prose.
- Inventory must select the minimal retained review/binding schema and exact ordinary domain command contract before migration; no row count/schema completeness is claimed here.
- Applicant-safe factual/provider source contracts, source-class mapping, public navigation and live-model relevance/grounding evaluation remain separately gated in Xiam.
- Physical checklist wiring, new/transferee/ALS mapping, digital form parity, public program teaser/offering controls, current office hours and operational evidence remain explicit external owner gaps. No current cutoff/deadline/direction is invented or certified by this plan.
