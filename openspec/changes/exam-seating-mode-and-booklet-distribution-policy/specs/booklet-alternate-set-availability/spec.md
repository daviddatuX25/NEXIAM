## ADDED Requirements

### Requirement: One Booklet SHALL normally own one complete answer key
Each brand-new Booklet version SHALL default `allow_multiple_sets=false` and require only its own Set A. Separate Booklets SHALL retain separate answer keys. Institution alternate availability SHALL not enable per-version multiple Sets automatically. A compatible complete A key SHALL suffice for normal finalization; absent/invalid positions SHALL still block it. Ordinary one-key editor copy SHALL not promise A–D or show alternate tabs/badges/generation controls.

#### Scenario: Two Booklets have independent ordinary keys
- **WHEN** staff creates two new Booklets without opting into multiple Sets
- **THEN** each SHALL own and finalize its own complete Set A without sharing key rows or requiring B–D.

#### Scenario: Availability on leaves new Booklet single-key
- **WHEN** alternate availability is on and a new Booklet is created
- **THEN** its mode SHALL still be single-key until staff explicitly enables multiple Sets with current authority/version.

### Requirement: Alternate authoring SHALL require institutional and version opt-in
Enabling A–D, generating/writing alternate Sets and finalizing a multi-Set draft SHALL require institution alternate availability, matching Booklet policy, ordinary material capability, draft lifecycle and current lock version under consistent transaction locks. All Action/direct/HTTP/import authoring callers SHALL enforce the same rule, including authored-order generation and key-only writers. In multi-Set mode all A/B/C/D keys SHALL be complete; enabling it SHALL not fabricate missing keys. No frontend-only gate SHALL be treated as authority.

#### Scenario: Direct alternate write while institution availability is off
- **WHEN** an authorized material editor directly requests B/C/D saving or multi-Set generation with institution alternate availability off
- **THEN** the Action SHALL reject it without changing keys, mode, hashes or success audit state.

#### Scenario: Explicit multi-Set draft with availability on
- **WHEN** authorized staff enables multiple Sets with current lock version and alternate availability on
- **THEN** A SHALL be preserved, A–D SHALL be allowed, and finalization SHALL require all four complete keys without generating placeholders.

#### Scenario: Alternate finalization races policy disable
- **WHEN** alternate finalization and institution toggle-off execute concurrently
- **THEN** one consistent ordering SHALL either freeze a complete multi-Set version before disable or reject finalization after disable, with no mixed policy/keys.

### Requirement: Disabling availability SHALL not delete or misrepresent saved alternate keys
Existing multi-Set drafts SHALL preserve their mode and saved keys when institution availability is off. They SHALL have a retained-disabled state with re-enable or explicit single-key conversion recovery. Set A editing SHALL retain ordinary draft rules; new alternate changes/generation and multi-Set finalization SHALL be unavailable. Finalized source versions and published pins SHALL remain truthful authorized history, not be rendered as A-only because a setting is off.

#### Scenario: Existing multi-Set draft is reopened while availability is off
- **WHEN** staff opens a multi-Set draft containing populated B–D after institutional disable
- **THEN** the page SHALL explain the retained-disabled state, expose no active alternate editor/generation/finalization actions, and preserve the exact persisted keys.

#### Scenario: Finalized multi-Set history remains readable
- **WHEN** an authorized material reader opens a finalized A–D version after institution disable
- **THEN** its immutable policy/keys SHALL remain readable under ordinary material authorization and SHALL not be falsely labelled single-key.

### Requirement: Single-key conversion SHALL require exact destructive confirmation
Converting a multi-Set draft to single-key SHALL use the current lock version and explicitly name populated B/C/D affected by the change. Without required confirmation it SHALL change nothing. Confirmed conversion SHALL atomically remove only draft alternate rows, preserve Set A/source content, update policy/hash/version and audit. Finalized mode/keys SHALL not be mutable. Settings disable alone SHALL never count as conversion confirmation.

#### Scenario: Conversion requested without confirmation
- **WHEN** populated alternate keys exist and staff requests single-key mode without confirmation
- **THEN** the command SHALL return the named affected Sets and SHALL leave all persisted mode/key/hash/version state unchanged.

#### Scenario: Confirmed conversion while availability is off
- **WHEN** authorized staff confirms conversion of a current-version retained-disabled draft
- **THEN** only its B/C/D draft keys SHALL be removed atomically, A SHALL remain identical and normal A-only completion SHALL become available.

#### Scenario: Stale or finalized conversion
- **WHEN** conversion targets a stale draft version or finalized Booklet
- **THEN** it SHALL fail without destructive changes or rewriting historical keys.

### Requirement: Successor drafts SHALL preserve source policy without bypassing availability
Copy-to-draft SHALL preserve the finalized source's Set policy/keys as existing contract requires. A copied multi-Set version under institution disable SHALL enter retained-disabled state and obey all alternate mutation/finalization gates. New unrelated Booklets SHALL still start single-key. No copy or import SHALL bypass institution gating or erase finalized source history.

#### Scenario: Multi-Set successor under disable
- **WHEN** staff creates a successor draft from a finalized multi-Set source while alternate availability is off
- **THEN** the source SHALL remain immutable, the copy SHALL preserve its A–D policy/keys, and alternate editing/finalization SHALL remain blocked until re-enable or explicit conversion.
