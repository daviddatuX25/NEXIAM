# Appendix F: Entity-Relationship Diagram

This appendix presents the comprehensive relational database schema of NEXIAM, illustrating the entity models, key constraints, cardinalities, and inter-table relationships that govern data persistence across the admission-testing lifecycle.

![Figure F.1: NEXIAM Entity-Relationship Diagram](../../V2_RESOURCES/latest_diagrams/NEXIAM_Core_Admissions_ERD_A4.png)

**Figure F.1. NEXIAM Entity-Relationship Diagram**

The NEXIAM relational architecture is implemented on PostgreSQL 16, centered around the authoritative `admission_attempts` entity that binds applicant identity, examination session allocations, raw and converted subtest scores, advising decisions, and clearance receipts into a single attributable lifecycle record. To maintain readability within vertical page layouts and thesis documentation, the relational schema is organized below into six operational domains.

### Domain 1: Identity, Personnel and Access Control

This domain models system actors, organizational hierarchy, role assignments, and capability-scoped security boundaries. Staff capabilities are resolved per office and rank, governing access across Guidance, Registrar, Academic Leadership, and Institutional Administration.

![Figure F.2: Identity, Personnel and Access Control](../../V2_RESOURCES/figures/appendix_f_domain_1_identity.png)

**Figure F.2. Identity, Personnel and Access Control.** Relationships and cardinalities are shown only where drawn in the source diagram; roles remain unlinked because no key relationship is specified.

### Domain 2: Admissions, Applicant Identity and Document Verification

This domain governs applicant registration, identity tracking, documentary requirements, and Registrar verification. The persistent `noa_number` binds all testing and advising records without exposing raw applicant credentials.

![Figure F.3: Admissions, Applicant Identity and Document Verification](../../V2_RESOURCES/figures/appendix_f_domain_2_admissions.png)

**Figure F.3. Admissions, Applicant Identity and Document Verification.** The displayed schema and relationships reproduce the source sketch; nullable keys are retained, and unshown related entities are not inferred.

### Domain 3: Examination Logistics, Venues and Attendance Monitoring

This domain manages testing sessions, room allocation, simple-capacity limits, examinee rosters, and live attendance toggling conducted by testing personnel.

![Figure F.4: Examination Logistics, Venues and Attendance Monitoring](../../V2_RESOURCES/figures/appendix_f_domain_3_examination.png)

**Figure F.4. Examination Logistics, Venues and Attendance Monitoring.** Key fields are preserved from the source sketch; the attendance cardinality follows its 1:1 notation, while unrelated IDs are not linked.

### Domain 4: Assessment Test Kits, Subtest Scoring and Norm Packages

This domain models configurable assessment test kits, the six ICAT cognitive subtests, subtest score inputs, and frozen norm conversion packages used to compute Stanines (1–9) and percentiles.

![Figure F.5: Assessment Test Kits, Subtest Scoring and Norm Packages](../../V2_RESOURCES/figures/appendix_f_domain_4_assessment.png)

**Figure F.5. Assessment Test Kits, Subtest Scoring and Norm Packages.** Relationships and cardinalities follow the source sketch; admission and user IDs have no matching entities in this domain view.

### Domain 5: Release Scheduling, Advising Encounters and Result Documents

This domain governs Day of Release scheduling, the face-to-face advising encounter, TabFM in-context Course Match Index (0–100%) generation against degree benchmarks, and official Result Sheet generation.

![Figure F.6: Release Scheduling, Advising Encounters and Result Documents](../../V2_RESOURCES/figures/appendix_f_domain_5_advising.png)

**Figure F.6. Release Scheduling, Advising Encounters and Result Documents.** Only the session-to-assignment relationship is drawn: the source's other connector is ambiguous and is not asserted here.

### Domain 6: Admission Clearance, Program Quotas and Security Audit Ledger

This domain governs the final admission clearance boundary confirmed at the Registrar counter, departmental quota monitoring for academic leadership, and the immutable SHA-256 event audit trail.

![Figure F.7: Admission Clearance, Program Quotas and Security Audit Ledger](../../V2_RESOURCES/figures/appendix_f_domain_6_clearance_audit.png)

**Figure F.7. Admission Clearance, Program Quotas and Security Audit Ledger.** The source shows these tables without relationship connectors; no foreign-key edges are inferred.

---

### Relational Schema Invariants

1. **Attributable Life-Cycle Binding:** The `admission_attempts` table establishes a unique compound constraint on `(applicant_identity_id, academic_cycle_id)`, ensuring an applicant possesses exactly one active application record per admission period.
2. **Deterministic Score Traceability:** Every `assessment_raw_result_revisions` record maintains explicit foreign keys to the bound `test_kits` and `norm_package_version_id`, ensuring historical score records cannot be retroactively altered when institutional norm conversion tables are recalibrated.
3. **Cryptographic Audit Chaining:** The `audit_events` table maintains record integrity by computing each record's `event_hash` through `hash('sha256', canonical_payload + prev_hash)`. This supports mathematical verification of retained records, enabling automated detection of unauthorized modifications or deleted rows during integrity audits.
