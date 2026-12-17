## ADDED Requirements

### Requirement: Traceable domain use-case ownership
The implementation plan SHALL identify each significant active domain state transition and authoritative fact read from human routes, background jobs, imports and legacy-to-target traces. For each use case it SHALL record one ordinary Action or Query owner, every known caller, legacy disposition, FR/BR/story/page state, GF-21 capability and target scope, transaction and final predicate, audit/outbox, execution/retry contract, focused evidence, and Xiam exposure disposition. A missing domain trace SHALL block implementation of that behavior, not authorize an invented contract.

#### Scenario: A scheduled operation has no page
- **WHEN** a batch import or worker changes canonical domain state without a human route
- **THEN** the ledger identifies its system provenance, resource scope, owner and retry semantics instead of omitting it from the inventory

#### Scenario: Existing controller owns a domain rule
- **WHEN** the inventory finds a predicate enforced only in a controller or presenter
- **THEN** the use case is marked not ready for reuse until its scoped domain change makes the Action the final authority and verifies all callers

### Requirement: One channel-independent rule owner
A domain Action SHALL receive explicit actor or system provenance and target identity, enforce GF-21 resource scope and mutable invariants at the final commit boundary, and own its transaction, locking, audit/outbox and typed result. A domain Query SHALL enforce applicable authorization and scope for facts it returns. Human FormRequests and policies MAY reject early but SHALL NOT be the sole owner of a rule required for canonical behavior. A preflight SHALL NOT mutate domain state and SHALL share the Action's domain predicate where preview is required; the Action SHALL recheck the predicate under its final lock.

#### Scenario: Another caller skips a human controller
- **WHEN** a job or approved adapter invokes a domain Action with an unauthorized or stale target
- **THEN** the Action refuses without committing domain state or success audit, even if no FormRequest or page check ran

#### Scenario: Preview becomes stale
- **WHEN** target state changes after a successful preflight but before submission
- **THEN** the final Action rejects the transition using the current target state and reports a typed conflict

### Requirement: Scoped remediation and assistant handoff
Each domain behavior repair SHALL be authorized by its own scoped OpenSpec with matching legacy disposition, FR/BR, story and human page/state mapping before feature implementation. The authority ledger MAY record `internal_only`, `human_only`, `held`, `candidate`, or `published` disposition, but SHALL NOT publish a Tool Definition. Xiam-specific command confirmation, provider projection and privacy SHALL remain governed by `xiam-assistant-architecture-reset`. A tool MAY be published only after both the relevant domain use case and Xiam gates are independently proven.

#### Scenario: Domain fix is ready but assistant execution is not
- **WHEN** exam publication is correct for human users but Xiam proposal recovery is unproven
- **THEN** the exam domain repair may ship while Xiam mutation publication and Cut 7 pilot remain blocked

#### Scenario: An unrelated domain is still in review
- **WHEN** one domain operation and its applicable Xiam gates have passed but a different domain has not
- **THEN** the proven operation may proceed through its own approved Xiam review without asserting system-wide Action parity
