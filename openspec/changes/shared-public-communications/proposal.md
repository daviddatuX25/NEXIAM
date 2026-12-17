## Why

The founder corrected public content placement: only general Registrar and Guidance announcements belong in the homepage ticker; program-attached announcements belong inside that program's detail page. The lower homepage news area must become general public policies, and program heads need scoped public-description/photo editing rather than a navigation-like news strip.

## What Changes

- **BREAKING placement correction:** homepage ticker selects eligible general Registrar/Guidance announcements only. Any announcement with a program attachment is excluded, even when Registrar or Guidance issued it. HR/campus sources do not acquire homepage eligibility.
- Separate issuing authority (`publisher_key`) from destination (`program_id`, nullable). Academic-owned notices require their own program attachment; Registrar/Guidance can target an active same-institution program without gaining program-catalog editing rights.
- Use the existing bounded `title` as the announcement subject/lead, 1–80 characters with a form counter. Per the latest founder approval, the thin right-to-left ticker includes subtle office/program badges and urgent-only severity, but no View all action, visible playback buttons or nav-like controls. Empty hides the entire strip; retain pointer/keyboard persistent stopping, reduced motion and native manual access.
- Remove the lower homepage announcement/news list. That area becomes Public policies and displays general approved PublicPolicies only, including the same-institution designated published privacy revision used for new intake consent. Program policies remain in their own program context.
- Link actual active program cards to `/programs/{code}`. Program detail contains the canonical title, published description and photos, its own title-only announcement ticker/details, and program-specific public policies. No program content is promoted to the homepage or general public policy/announcement directory.
- Add a scoped public-profile editing journey from existing program setup/My Programs: select owned program → separate Edit public details page → save draft/preview → explicitly publish. Program heads/deans edit their assigned programs' descriptions/photos; this does not grant catalog code/name/department/activation, quota, policy, or applicant-record authority.
- Keep announcements, program public profiles/media, and public policies distinct. Extend the existing PublicPolicy workspace to manage privacy kind and explicit intake designation under its existing own-scope manage/publish authority, including Registrar/Guidance Clerks and office leads plus current owned program scopes. Retire the legacy PrivacyPolicy editor while preserving its rows/FK history; no new roles/grants/central approval. Announcement clerks retain own-scope publish eligibility rather than draft-only defaults.
- Preserve existing announcement transaction, revision, replay, scheduling, withdrawal and audit contracts; implement forward migration/backfill rather than rewriting the locally applied announcement migration or changing historical issuer attribution.
- Preserve theme, shared UI sounds, modest radii, homepage auto theme/sound-on/100% scale, no staff/preferences links, applicant navigation, accessible mobile layouts and browser zoom. No announcement audio, synthetic legal text, or unrelated feature edits.

## Capabilities

### New Capabilities
- `shared-public-communications`: Scoped publication, general-versus-program placement, minimal tickers, canonical public policies and editable program public profiles.

### Modified Capabilities
- `shared-public-communications`: refine the existing policy lifecycle/read capability to manage privacy kind and intake designation; applicant consent remains the intake owner's exact immutable revision receipt.

## Impact

The approved UI is the visual baseline; authoritative implementation is in progress. Future code remains under `system/`: source/target forward migrations, scoped Actions/Queries, private published profiles/media, versioned policy-kind/designation management in the current PublicPolicy workspace and real UI binding. New policy ownership remains own-scope under existing grants (CAP-050/051); no new grant, role or central approval. Retire the old privacy writer without deleting historical records. Preserve the isolated compiled preview and concurrent agents' runtime during the cutover.
