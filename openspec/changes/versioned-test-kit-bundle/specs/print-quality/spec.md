## ADDED Requirements

### Requirement: Exact Test Kit provenance for OMR issuance
Any newly issued paper-backed OMR blank or print job MUST bind the exact applicable Test Kit version and manifest. New unbound issuance MUST use an Active kit with its current selected acceptance receipt for the target session/administration. Authorized issuance for an already-frozen session MAY use that session's exact pinned kit and acceptance receipt even after ordinary retirement; it MUST NOT substitute a successor kit or another receipt. Revocation or hold, changed source applicability, failed physical checks, or any other current required issuance gate MUST still block issuance. Supplier stock and reusable/unique instances MUST remain scoped to that exact kit; component or geometry equality MUST NOT permit cross-kit reuse. Existing signed QR v1 payload, copy policy, reproduction authorization, claim history and protected print semantics remain unchanged. This requirement does not make OMR qualification or institutional source approval a print-quality assertion; their owning authorities remain independent gates.

#### Scenario: Issue new unbound materials
- **WHEN** an authorized print/issuance action creates paper for a paper-backed session without a frozen kit pin
- **THEN** it requires the applicable Active kit and its current selected acceptance receipt, and retains that exact provenance

#### Scenario: Issue replacement for a frozen session after retirement
- **WHEN** authorized issuance creates replacement paper for a session already frozen to a kit and receipt whose kit is ordinarily retired
- **THEN** it uses only that exact pinned kit and receipt, subject to current revocation/source/physical checks, and rejects any successor or cross-kit substitution

#### Scenario: Issue exact kit materials
- **WHEN** an authorized print/issuance action creates paper for a paper-backed session with a valid exact kit pin
- **THEN** the print job and issued instance retain that kit version, manifest and acceptance reference alongside existing artifact and copy-policy provenance

#### Scenario: Reject cross-kit stock or instance
- **WHEN** an issuance or claim attempts to use supplier stock or a blank instance bound to another kit version
- **THEN** the system rejects the operation even if the sheet geometry or component versions match

#### Scenario: Preserve existing QR and reproduction contracts
- **WHEN** issuance uses existing signed QR v1, unique-instance/reusable-master policy or authorized emergency reproduction allowance
- **THEN** those existing behaviors remain intact and the additional kit provenance does not alter signature, copy-policy or append-only claim semantics
