# Frontend Plan

## File map

| Path | Responsibility |
|---|---|
| `system/resources/js/Pages/Public/Faqs.svelte` | Canonical `/faqs` reader; category/search state, result count, answer disclosure, office/policy links, empty states, escalation. Consume public-safe DTOs only. |
| `system/resources/js/Components/Applicant/ApplicantFaqWidget.svelte` | Applicant-safe FAQ browsing on `/applicant/admission-support`; search/category, empty states, canonical FAQ and office inquiry links. |
| `system/resources/js/Pages/Knowledge/Index.svelte` | Existing list-first staff governance; Admin general FAQs, participating offices, outstanding signatures, policy `needs_review`. |
| `system/resources/js/Pages/Knowledge/Create.svelte` | Existing create flow; Admin General Institutional FAQ fields, valid governing revisions, exact supported joint-office set. |
| `system/resources/js/Pages/Knowledge/Show.svelte` | Staff review detail; reviewed version/digest, signature checklist, pinned policy revisions, re-certification. Public preview receives only `PublicFaqItem`. |
| `system/resources/js/Components/Admission/OfficeInquiryWorkspace.svelte` | Inquiry-subject FAQ deflection during draft input; preserve review and submission stages. Eligible office-scoped FAQ props flow through callers such as `AdmissionSupport.svelte`. |

## DTOs and page props

```ts
type PublicFaqItem = {
  category: string; // One of the allowlisted public FAQ categories.
  id: string;
  slug: string;
  question: string;
  answer: string; // Render as escaped plain text; never trusted HTML.
  office_code: string;
  office_label: string;
  governing_policy: {
    title: string;
    slug: string;
    revision_label: string;
  } | null;
  updated_at: string;
};

type KnowledgeSourceStaffItem = {
  id: string;
  title: string;
  owning_office: string;
  consensus_signatures: Array<{
    office: string;
    signed: boolean;
    signer_name?: string;
  }>;
  upstream_policy_status: 'current' | 'needs_review';
  can_edit: boolean;
};

interface PublicFaqPageProps {
  faqs: PublicFaqItem[];
  categories: Array<{ id: string; label: string }>;
  selectedCategory: string | null;
  search: string;
}

interface ApplicantFaqWidgetProps {
  faqs: PublicFaqItem[];
  categories: Array<{ id: string; label: string }>;
}

interface KnowledgeIndexProps {
  sources: KnowledgeSourceStaffItem[];
}

interface KnowledgeCreateProps {
  governingPolicies: Array<{ id: string; title: string; slug: string; revision_label: string }>;
  supportedJointOfficeSets: string[][];
  defaults: { owning_office: string; category: string };
}

interface KnowledgeShowProps {
  source: KnowledgeSourceStaffItem;
  reviewedVersion: {
    version: number;
    digest: string;
    question: string;
    answer: string;
    status: string;
  };
  capabilities: {
    can_edit: boolean;
    can_approve: boolean;
    can_sign: boolean;
    can_publish: boolean;
    can_recertify: boolean;
  };
  sourceMetadata: {
    source_type: string;
    source_locator: string | null;
  };
  consensusSignatures: KnowledgeSourceStaffItem['consensus_signatures'];
  governingPolicyDependencies: Array<{
    title: string;
    slug: string;
    revision_label: string;
    status: 'current' | 'needs_review';
  }>;
  governingPolicies: Array<{ title: string; slug: string; revision_label: string }>;
  requiredOffices: string[];
  publicPreview: PublicFaqItem | null;
}
```

`PublicFaqItem` is an explicit public allowlist. Staff metadata, internal notes, draft/prior text, source locators, and approval evidence never enter public or applicant props. `can_edit` controls presentation only; server authorization remains decisive.

## Shared component APIs

- `SwitchableListView` renders its own `ViewModeToggle` bound with `bind:viewMode={viewMode}`; when `ViewModeToggle` is used standalone, bind parent state with `bind:value={viewMode}`.
- `FilterToolbar`: search input, mobile disclosure filter dialog, desktop filters snippet, and `ActiveFilterChips`; changing filters updates the parent-owned query/filter state.
- `OperationalCard`: `title: string` prop; snippet slots are `leading`, `titleSuffix`, `status`, `summary`, `details`, `actions`. Omit absent optional snippets and preserve semantic heading/action structure.

`OfficeInquiryWorkspace.svelte` receives eligible office-scoped `PublicFaqItem[]` props through callers such as `AdmissionSupport.svelte`. During inquiry draft subject input, normalize case/whitespace and fuzzy-match subject text against FAQ questions; this is client-side guidance, never authorization or eligibility. When a match is found, show that exact FAQ card (question, escaped answer, canonical `/faqs#<slug>` link) before review/submission. The applicant may open the FAQ or continue the existing inquiry flow. Matching MUST NOT submit, alter, or suppress an inquiry; existing review and submission stages remain unchanged. No match leaves the existing flow unchanged. Never match against staff-only, draft, or stale content.

## Visual and viewport constraints

- Reuse institutional typography, brand colors, shell, and reduced-motion behavior.
- Surface tokens: `bg-card`, `border-border/80`, `backdrop-blur-md`, `rounded-xl`, `shadow-xs hover:shadow-sm`.
- At 390px viewport width, horizontal overflow is exactly `0px` (`scrollWidth === clientWidth`).
- Interactive controls have minimum 44px touch targets; search/filter controls stack at narrow widths.
- Keyboard operation, visible focus, accessible names/status announcements, and reduced-motion support are REQUIRED.
