## ADDED Requirements

### Requirement: Capability-authorized office inquiries

Office inquiry access SHALL be decided by fresh GF-21 `CapabilityAuthorizer::decideFresh()` checks against a real principal and current attempt, identity, institution, office, cycle and practice-workspace scope. `CapabilityCatalog::roleHelperGrants()` SHALL grant `admission.office-inquiry.handle` to `$registrarSupportCounterOps` and the Guidance counselor, clerk and support helper groups; `$registrarSupportCounterOps` includes `registrar_support_staff`, `registrar_clerk` and `registrar_admin`. `ApplicantCapabilityGrants::capabilityKeys()` SHALL include `applicant.office-inquiry.use`. The demo-actor table MUST NOT be an operational authorization or exclusion source. The existing local/testing-only environment guard for `ApplicantOfficeInquiryAccess::actor()` remains in force. Practice fixture actor bindings and all institution/office/cycle isolation MUST be preserved.

#### Scenario: Authorized applicant reaches own office inquiries
- **WHEN** an applicant has a valid linked identity and fresh `applicant.office-inquiry.use` authorization for an eligible attempt
- **THEN** the applicant may see only inquiries authorized for that identity and attempt, regardless of demo-actor table membership

#### Scenario: Authorized office staff receives scoped inquiries
- **WHEN** an active Registrar or Guidance staff profile has a matching institution and active cycle and fresh `admission.office-inquiry.handle` authorization
- **THEN** the staff member may access only the matching office's eligible inquiries

#### Scenario: Demo registration does not determine runtime access
- **WHEN** an otherwise authorized and properly scoped principal is absent from the demo-actor table, or a demo row exists for a principal without valid fresh authorization
- **THEN** access follows the fresh principal and scope decision and never the demo row's presence

#### Scenario: Invalid or dual-surface principal
- **WHEN** the reloaded user is missing, has both applicant and staff profiles, has neither profile, or fails identity/profile/cycle/capability checks
- **THEN** office inquiry access fails closed with the safe not-found-equivalent behavior

#### Scenario: Practice actors remain fixture-bound
- **WHEN** staff are enumerated for a practice-workspace attempt
- **THEN** only active, authorized staff bound to that office in the exact practice fixture set are eligible, with no cross-office or cross-set discovery

### Requirement: Isolated two-pane Messages hub

The authenticated routes `/staff/inquiries` and `/applicant/admission-support` SHALL present a responsive two-pane Messages experience with list and selected-detail states and only independently authorized groups. Case threads, Program support and Office inquiries MUST retain their existing stores, IDs, domain APIs, cursor/snapshot protocols, selection resolvers and access rules. Group state MUST NOT authorize access, merge identifiers or permit cross-domain fallback. Transcript/detail content SHALL be fetched only after the exact domain resolver authorizes the selected record.

#### Scenario: Applicant uses separate message groups
- **WHEN** an applicant selects Program support or Offices in Messages
- **THEN** the shell uses only that group's authorized collection and resolver while preserving independent query, cursor and selected-record state

#### Scenario: Staff opens an office inquiry
- **WHEN** authorized staff select an Office inquiry from `/staff/inquiries`
- **THEN** the detail pane resolves that inquiry through the existing office-specific authorization and protocol

#### Scenario: Cross-domain identifier collision
- **WHEN** a selected ID exists in a different message domain but not in the selected group
- **THEN** the selected-domain resolver returns its safe not-found behavior and MUST NOT display the other domain's record

#### Scenario: Narrow viewport navigation
- **WHEN** a user opens a selected conversation on a narrow viewport and returns to the collection
- **THEN** the list/detail panes provide a usable responsive back-to-list flow without horizontal overflow or changing domain authorization

### Requirement: Modular messaging navigation badges

`NavigationBadgeProjector::forUser(User $user)` SHALL return:

```php
[
    'version' => 1,
    'context_key' => string, // opaque binding to user, institution, cycle, office and practice set
    'revision' => string,    // deterministic SHA-256 over context, items and watermark state
    'as_of' => string,       // ISO-8601
    'items' => [
        'messaging' => null | [
            'kind' => 'count',
            'count' => int, // > 0
            'unit' => 'unread_messages',
            'variant' => 'neutral' | 'info' | 'warning' | 'critical',
            'accessible_label' => string,
            'groups' => ['case_threads' => int, 'program_support' => int, 'offices' => int],
        ],
    ],
    'groups' => [
        'messaging' => ['case_threads' => int, 'program_support' => int, 'offices' => int],
    ],
]
```

The opaque context key MUST NOT expose raw user or workspace scope values. `MessagingBadgeProvider` SHALL compute bounded unread counts for `case_threads`, `program_support` and `offices` using existing domain state and authorization; counts MUST exclude self-sent messages and MUST NOT materialize complete transcripts. Even when total unread is zero and `items.messaging` is null, top-level `groups.messaging` SHALL report all three exact counts (zero or positive). A non-null messaging item SHALL have a positive total, unit `unread_messages`, one of the listed variants, a truthful singular/plural accessible label, and per-group counts. Each staff navigation item SHALL include a stable `key` and optional `badge_key`; the `/staff/inquiries` item SHALL be `{key: 'messages', label: 'Messages', icon: 'MessagesSquare', match: 'prefix', badge_key: 'messaging'}`. The applicant `admission_support` item SHALL use `badge_key: 'messaging'`. `<NavBadge />` SHALL support `kind: 'count' | 'dot'` with accessible semantics and be used by StaffLayout, ApplicantLayout and Messages group tabs.

#### Scenario: Applicant has unread messages in multiple groups
- **WHEN** an authorized applicant has unread messages in Program support and Offices
- **THEN** the projection returns aggregate and exact per-group unread counts without exposing unauthorized groups or transcript content

#### Scenario: Self-sent messages are not unread attention
- **WHEN** a message authored by the current user is newer than that user's read state
- **THEN** it is excluded from that user's unread badge count

#### Scenario: No unread messages
- **WHEN** all currently visible groups have zero unread messages
- **THEN** `items.messaging` is null and `groups.messaging` contains the three authorized group counts as zero

#### Scenario: Badge revision changes with visible attention
- **WHEN** an authorized group's unread state or workspace-bound badge context changes
- **THEN** the revision changes deterministically for the new projection while identical projection inputs retain the same revision

#### Scenario: Navigation entries declare badge identity
- **WHEN** staff or applicant navigation is projected
- **THEN** every staff item has a stable key and the staff Messages and applicant admission-support entries bind to the `messaging` badge

#### Scenario: Count and dot badges are accessible
- **WHEN** a navigation item or Messages group tab has a count or dot badge
- **THEN** `<NavBadge />` exposes an accessible label and the matching count-or-dot presentation in both authenticated layouts and the group tabs

### Requirement: Single notification-spine real-time pulse

`realtimePulse.svelte.ts` SHALL export `initRealtimePulse()` and `subscribeRealtimePulse(domain: 'notifications' | 'messaging' | string, callback: (payload: { revision: string; workspaceId: string }) => void): () => void`. It SHALL also export `handleRealtimeWakeup(event: { domains: string[]; workspace_id: string; revision: string }): void` for optional Echo wakeups. The pulse SHALL own one non-overlapping 30-second REST poll while visible and online. The poll SHALL request only `notifications` and `navigation_badges` through `router.reload({ only: ['notifications', 'navigation_badges'] })`. Polling MUST pause while hidden/offline, reconcile once on focus/online, and stop on HTTP 401/419. Initial revisions establish a baseline; subsequent `notifications.revision` or `navigation_badges.revision` changes notify the corresponding subscribers with revision and workspace ID. Both authenticated layouts SHALL initialize the pulse idempotently. Wakeups from `private-user.{userId}` `.user.attention.updated` MAY trigger coalesced reconciliation but are hints, not authorization or content.


#### Scenario: Visible online polling is singular
- **WHEN** either authenticated layout is mounted while the browser is visible and online
- **THEN** exactly one pulse lifecycle polls at most every 30 seconds for only `notifications` and `navigation_badges`, without overlapping requests

#### Scenario: Hidden or offline browser pauses polling
- **WHEN** the page becomes hidden or the browser goes offline
- **THEN** the poll pauses, then performs one reconciliation when focus or connectivity returns

#### Scenario: Revision changes notify subscribers
- **WHEN** a notification or navigation-badge revision changes after the initial projection
- **THEN** subscribers for the corresponding domain are notified with that revision and workspace ID

#### Scenario: Session expires
- **WHEN** a partial reload receives 401 or 419
- **THEN** the pulse stops scheduling further requests and does not continue under an expired session

#### Scenario: Broadcast wakeup and polling fallback
- **WHEN** a private-user attention wakeup is received while Echo is available
- **THEN** it triggers a coalesced REST reconciliation without carrying message content; without Echo, regular REST reconciliation still updates attention

`HandleInertiaRequests::share(Request $request)` SHALL expose `'staff_navigation' => fn () => $this->staffNavigation($request)` and a lazily evaluated `'navigation_badges' => fn () => app(NavigationBadgeProjector::class)->forUser($user)` for an authenticated `User`; for a non-User principal `navigation_badges` SHALL be null. Notification projections SHALL include a deterministic revision derived from unread count, latest visible delivery `id`, `created_at`, `read_at` and current workspace ID. Unrequested props MUST NOT trigger their projection queries or read-audit side effects. `UserAttentionUpdated` SHALL be emitted/broadcast only after the attention-changing transaction commits to `private-user.{userId}` and SHALL contain only wakeup domains, workspace identity and an opaque revision; it MUST NOT expose message content. Rollback MUST NOT emit an event.

#### Scenario: Unrequested shared prop avoids notification read
- **WHEN** a page response does not request the notifications partial prop
- **THEN** notification delivery reads and any associated read-audit work are not evaluated

#### Scenario: Lazy navigation state is evaluated when requested
- **WHEN** an authenticated Inertia request requests staff navigation or navigation badges
- **THEN** the corresponding lazy closure executes and returns the current user-scoped result

#### Scenario: Commit sends attention wakeup
- **WHEN** an attention-changing transaction commits
- **THEN** `UserAttentionUpdated` is dispatched/broadcast after commit on that user's private channel without message content

#### Scenario: Rollback suppresses wakeup
- **WHEN** the attention-changing transaction rolls back
- **THEN** no `UserAttentionUpdated` broadcast is emitted
