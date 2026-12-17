## ADDED Requirements

### Requirement: Explicit owner-preserving asset family registration
Every inventoried asset family MUST have an explicit adoption disposition and finite registration path: owner-authorized metadata-only registration, specialized owner adapter, or explicit non-registration/exclusion with its owner/gate. Registration MUST preserve source owner, references, publication/visibility, encryption and retention semantics. No asset family may be indiscriminately moved or treated as generic media merely because it is file-backed. A registered object MUST map to one physical allocation independent of its logical reference count.

#### Scenario: Existing compatible object is registered
- **WHEN** an asset family has an approved owner adapter and a source object is registered
- **THEN** registration preserves its original locator/bytes and owner-specific metadata, links existing logical references and charges its physical bytes once
- **AND** rollback removes only the registration link if safe, not the owner object or its domain history

#### Scenario: Family lacks an approved owner handler
- **WHEN** inventory discovers an object whose family has no current authorization/reference/hold handler
- **THEN** it remains explicitly unknown/unregistered or excluded from user-visible inventory actions
- **AND** the system does not authorize a generic read, export, move or delete

### Requirement: Reference samples have separate classification and owner-controlled publication
Staff-uploaded catalog/reference/example samples MUST be classified separately from applicant evidence, generated result documents and template preview outputs. Their owning domain MUST control descriptive record, audience, visibility and publication; storage provides private bytes, safe bounded preview/thumbnail processing and delivery only after fresh owner authorization. The source catalog MUST supply and retain accurate descriptive detail (including its approved title, description and example/sample purpose); storage MUST NOT infer or rewrite those semantics from a filename, MIME type or thumbnail. Storage operations MUST NOT publish a sample, infer applicant evidence or change its owner-defined semantics.

#### Scenario: Staff adds a reference sample
- **WHEN** an authorized staff member uploads a sample for a domain-owned catalog record
- **THEN** the storage object is classified as a reference sample with its owner/resource and one accountable allocation
- **AND** it remains unpublished/invisible except to the owner-approved audience until the domain's publication decision
- **AND** the catalog's verified descriptive detail is retained and shown with the sample; storage does not generate substitute claims from the file

#### Scenario: Authorized viewer opens a safe sample preview
- **WHEN** an actor is authorized by the domain owner to view a published reference sample
- **THEN** the system serves only a safely processed permitted preview or explicitly authorized original through controlled streaming
- **AND** neither the preview nor sample is represented as applicant-submitted evidence or generated result

#### Scenario: Applicant uploads evidence or a print artifact is generated
- **WHEN** an applicant submission or generated result/template output enters storage
- **THEN** it retains its own owner-approved classification and lifecycle
- **AND** it cannot be reclassified as a catalog sample or cause a sample record/publication to be created


### Requirement: Historical unresolved objects use storage-only preservation custody
Historical unregistered objects approved for preservation MUST be represented in a distinct storage-specific custody ledger, not adopted into a managed asset family, ordinary revision, applicant evidence, or catalog sample. Registration MUST be limited to the exact approved disposition manifest, preserve files at their original locators, record unresolved ownership and a named system custodian/allocation, and retain provenance as historical evidence only. It MUST NOT recreate current owner references or infer relationships from historical metadata. Custody remains excluded from ordinary owner-serving, export, processing and destruction operations. Any later adoption/release requires a separately approved, audited transition.

#### Scenario: Historical ownership is unresolved
- **WHEN** an exact manifest-listed historical object has no verified current owner relationship
- **THEN** the object is recorded only as ownership-unresolved preservation custody
- **AND** no applicant, sample, family, revision, or logical owner link is fabricated

#### Scenario: Another unexplained object is discovered
- **WHEN** reconciliation encounters any object outside the exact custody manifest and registered managed allocations
- **THEN** it remains unknown/unregistered and blocks complete coverage and new growth
- **AND** exact custody entries do not broaden the allowed adoption set
