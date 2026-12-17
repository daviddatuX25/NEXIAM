## Context

The current applicant Messages entry already presents independently authorized Program support and Offices collections; the office collection has its own inquiry protocol, and case conversations have their own roots, IDs, snapshots and authorization. The existing case-messaging and office-inquiry OpenSpecs establish those domain boundaries. This change composes those collections into a two-pane hub and adds shared attention presentation; it does not turn either domain into a generic chat backend.

Office inquiry discovery currently has synthetic/demo actor plumbing. The target authorization authority is GF-21 `CapabilityAuthorizer::decideFresh()` using the real user, applicant identity or staff profile, and institution, office, cycle and applicable practice fixture. The demo actor relation may remain as an in-memory compatibility projection only; it MUST NOT be a runtime eligibility/exclusion query or an authorization authority. The local/testing environment restriction on `ApplicantOfficeInquiryAccess::actor()` remains where specified by the approved contract.

## Goals and non-goals

**Goals:** capability-driven office inquiry access; one unified Messages list/detail shell for staff and applicants; cross-domain presentation with domain-local access and bounds; revisioned navigation badges; a single notification/messaging pulse; lazy Inertia props and a post-commit broadcast seam.

**Non-goals:** merge case and office storage, routes, roots, cursors, snapshots, search or write protocols; create general employee messaging; add external email/SMS or a new websocket dependency; change conversation retention or lifecycle; introduce a second authorization engine; show denied-group counts or content; replace current message read markers with notification-read state.

## Decisions

### 1. GF-21 remains the only access decision authority

Grant `admission.office-inquiry.handle` from `CapabilityCatalog::roleHelperGrants()` to `$registrarSupportCounterOps` (including registrar support staff, clerks and admins) and Guidance counselor/clerk/support helpers. Include `applicant.office-inquiry.use` in `ApplicantCapabilityGrants::capabilityKeys()`. Grants are role/personnel-assignment helpers only; every operational request and projection makes a fresh capability decision with real scope.

`ApplicantOfficeInquiryAccess::actor()` reloads `User` with applicant and staff profiles, fails closed for missing, dual-surface or no-surface principals, validates applicant identity/institution and applicant capability, or validates an active Registrar/Guidance profile, active matching cycle and office-scoped staff capability. It may attach the existing demo-actor model as an in-memory compatibility relation. Authorization and discoverability MUST NOT query the demo-actor table. Eligible attempt checks require a linked `ApplicantAccount` and a linked user whose applicant capability is freshly allowed. Staff enumeration scopes `staffProfile` by office, institution, active status, non-deactivated state and cycle, narrows practice fixture actor bindings when applicable, and filters each candidate through the same fresh access contract.

Practice workspace isolation remains explicit: practice fixtures only enumerate bound actors for the requested office and fixture set; production/non-practice scope never inherits fixture bindings. Unknown or mismatched institution, office, cycle, actor, identity or attempt is opaque/fail-closed. No change to existing inquiry eligibility, lifecycle or persistence is implied.

### 2. Unified presentation; independent domain adapters

`/staff/inquiries` and `/applicant/admission-support` render a common two-pane Messages shell. The collection side lists only group summaries available to the authenticated user; the detail pane fetches the selected record only through that domain's existing authorized resolver. Staff's primary collection is Offices and applicant groups are Program support and Offices. Group selection and URL parameters are presentation state, never authority.

Each group retains its own query, authorization, selection resolver, cursor, bounds, search, failure behavior and ID namespace. Do not merge numeric IDs or expose counts, subjects, previews, activity, links, or unread state until each candidate passes its domain's fresh authorization. A selected cross-domain identifier is never resolved by fallback into another domain. Existing conversation components and message endpoints remain authoritative. Preserve the legacy-supported list-to-detail layout and responsive back/list behavior; do not invent domain lifecycle or new pages.

### 3. Projection-based modular badges

`NavigationBadgeProjector::forUser(User $user)` returns a stable shape with schema `version`, opaque `context_key`, deterministic `revision`, `as_of`, item badges and top-level per-group messaging counts. Context binds user, institution, cycle, office and practice-set identity without leaking those raw values. The revision is SHA-256 over context, item content and watermark state; it changes when visible attention changes and is stable otherwise. Even when the messaging total is zero, `items.messaging` is null and `groups.messaging` includes zero counts for `case_threads`, `program_support` and `offices`.

`MessagingBadgeProvider` performs bounded SQL counts against existing unread/read-watermark state for case threads and program-support messages, plus office inquiries, after applying the relevant authorized group scope. Counts exclude messages authored by the current user, are grouped by the three stable group keys, and do not fetch/render whole transcripts. Query limits/aggregate strategies follow existing schemas and indexes; no unbounded per-row count loops. Missing or unauthorized group is not reported as a zero-valued discoverable group; where the contract requires a stable group key its exposed count is zero only after the user's group access has been established. `NavBadge` renders accessible `count` or `dot` semantics and is shared by staff/applicant navigation and the two-pane group tabs.

### 4. One lazy revision-driven pulse

`realtimePulse.svelte.ts` exports `initRealtimePulse()` and `subscribeRealtimePulse(domain, callback)`, where domains include notifications and messaging. A single lifecycle owns one 30-second REST-mode poll while the document is visible and online, using `router.reload({ only: ['notifications', 'navigation_badges'] })`. Polls are coalesced/non-overlapping; hidden or offline states pause them; focus/online transitions trigger one reconciliation. A 401/419 stops the pulse and clears its active schedule. On initial props, revisions establish a baseline without emitting changes; subsequent changes to notification or navigation-badge revision notify the corresponding subscriber domain with revision and workspace ID. Subscribers can unsubscribe; layout initialization is idempotent and mounted in both `StaffLayout` and `ApplicantLayout`.

When `window.Echo` is already present, `handleRealtimeWakeup({domains, workspace_id, revision})` accepts attention wakeups sourced from the authenticated user's `private-user.{id}` `.user.attention.updated` channel. Events are hints, not authorization or content; they coalesce a reconciliation and do not duplicate independently owned conversation polling. Without Echo, REST polling remains complete fallback. No Echo provider/dependency is added by this change.

### 5. Lazy Inertia and after-commit notification seam

`HandleInertiaRequests::share()` provides staff navigation as a lazy closure and provides `navigation_badges` lazily only for a `User`. Existing notification projection remains lazy and adds a deterministic revision derived from unread count, latest visible delivery identity/timestamps and current workspace ID. Lazy closures must not be evaluated unless requested, and rendering an unrelated page must not trigger notification delivery reads or read audits. Projection remains body-free and workspace-scoped.

`UserAttentionUpdated` is an event seam dispatched/broadcast only after the transaction producing attention changes has committed. It targets the private per-user channel, carries only domains, workspace identity and an opaque revision/wakeup token, and contains no message body, recipient-sensitive metadata or authorization claim. Commit rollback MUST not broadcast. Event wiring is optional for production transport readiness; REST partial reload is the required behavior.

## Integration and sequencing

Before implementation, identify current file owners for capability/access, notification spine, route/controller shared props, navigation/layout and case/office page integration. Coordinate and record accepted handoffs; re-read sources at execution. Map legacy list/detail shape and current domain state contracts before frontend changes. Implementation stays in `system/`, uses existing patterns and dependencies, and tests each authorization, scope, query, lazy-prop, revision, pulse and responsive group behavior. Update the active change handoff with actual demo access and safe recreation only after a feature seeder/state is verified; do not fabricate credentials or reset shared data.