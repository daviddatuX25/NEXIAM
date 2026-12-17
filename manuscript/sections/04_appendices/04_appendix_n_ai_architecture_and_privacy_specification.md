# Appendix N: Artificial Intelligence Architecture, Privacy Firewall and Security Specification

This appendix provides the formal engineering and security specification for the artificial intelligence components and data protection mechanisms integrated within NEXIAM, specifically detailing the Xiam Conversational Assistant, the TabFM In-Context Compatibility Engine, and the SHA-256 Cryptographic Audit Ledger.

---

## 1. Architectural Foundation: The "One Auth, One Core" Security Model

All artificial intelligence services within NEXIAM operate under the "One Auth, One Core" architectural principle. Rather than interacting with external models through unconstrained direct API calls or separate service accounts, the AI runtime shares the exact same authenticated session principal and capability authorization gates (GF-21 Capability Catalog) enforced on human web users.

1. **Contextual Authorization:** AI tool execution is strictly bounded by the authenticated actor's verified role and institutional scope. A student session cannot trigger administrative queries, and a staff session cannot access cross-departmental records outside assigned capability boundaries.
2. **Zero Autonomous Database Writes:** The AI runtime possesses zero direct database mutation authority (`INSERT`, `UPDATE`, `DELETE`). All state-modifying suggestions must follow the two-step Propose-and-Confirm protocol.

---

## 2. Xiam Conversational Inquiry Engine and Four-Layer Privacy Firewall

Xiam provides applicants with real-time, source-grounded answers regarding admission requirements, testing schedules, and campus procedures. To ensure strict statutory compliance with Republic Act No. 10173 (Data Privacy Act of 2012), all conversational turns pass through a deterministic, four-layer privacy firewall.

![Figure N.1. Stated Xiam four-layer privacy pipeline](../../V2_RESOURCES/figures/appendix_n_xiam_privacy_pipeline.png)

*Figure N.1. Stated Xiam four-layer privacy pipeline. This figure represents the design described in this appendix; it is not independent verification or test evidence.*

### Privacy Firewall Implementation Details

* **Input Minimization (`InputMinimizer.php`):** Before a prompt is compiled, a first-party regular expression filter intercepts the text stream. Twelve-digit Learner Reference Numbers (LRN) matching `(?<![A-Za-z0-9_-])\d{12}(?![A-Za-z0-9_-])` are replaced with `[redacted_lrn]`. Philippine mobile phone strings matching standard prefixes (`09XXXXXXXXX` or `+639XXXXXXXXX`) are replaced with `[redacted_phone]`, and standard email patterns are replaced with `[redacted_email]`. Direct inputs containing raw access keys trigger an immediate `credential_input_refused` exception.
* **PII Token Vault (`PiiTokenVault.php`):** Establishes a temporary, cryptographically isolated token mapping for session-bound entities with a 24-hour time-to-live (TTL), ensuring external Large Language Model (LLM) endpoints receive synthetic surrogate tokens rather than institutional database identifiers.
* **Projector Registry (`XiamProjectorRegistry.php`):** Tool outputs returned from database queries pass through capability-scoped projectors that fail closed. Denied keys—including `first_name`, `last_name`, `birthdate`, and raw contact fields—are permanently stripped from the prompt context.
* **Output Firewall (`OutputFirewall.php`):** Prior to streaming the response to the browser client, the output firewall executes a post-generation scan verifying that the payload contains zero unredacted PII (`containsRawPii($clean) === false`) and conforms to response length boundaries.
* **Propose-and-Confirm Protocol:** When an authorized user asks Xiam to perform an administrative action, the assistant prepares a structured `XiamProposalCard` detailing the proposed parameters. The mutation is committed to the database only when the human user explicitly clicks "Confirm Action", triggering fresh server-side capability authorization.

---

## 3. TabFM In-Context Compatibility Architecture

The TabFM module provides guidance counselors with advisory decision-support indicators during Day of Release result encounters. It implements the pre-trained Tabular Prior-data Fitted Network (TabPFN; Hollmann et al., 2025) architecture, utilizing in-context learning to eliminate the need for local model retraining.

![Figure N.2. Stated TabFM compatibility and advisory flow](../../V2_RESOURCES/figures/appendix_n_tabfm_compatibility.png)

*Figure N.2. Stated TabFM compatibility and advisory flow. This figure represents the design described in this appendix; it is not independent verification or test evidence.*

### Decision-Support Specifications and Governance

1. **In-Context Inference:** TabFM evaluates the applicant's standardized feature vector—General Ability, Verbal Aptitude, Numerical Aptitude, Spatial Aptitude, Perceptual Aptitude, Manual Dexterity, and Grade 12 GWA—against an in-context support set of approved degree program benchmark exemplars (e.g., BSIT, BSED, BSBA).
2. **Advisory Course Match Index (CMI):** The model outputs a compatibility index between 0% and 100%, indicating the degree of alignment between the applicant's cognitive strengths and the benchmark aptitude requirements of the target academic program.
3. **Fail-Safe Graceful Degradation:** As illustrated in Plate 9, if the inference service is unconfigured, network-limited, or unavailable, the system displays an explicit "TabFM evaluation unavailable" notice. Counselor workflows are never blocked; staff proceed using standard subtest ratings and high school credentials.
4. **Advisory Limitation:** The Course Match Index represents an advisory compatibility estimate. It does not constitute an admission probability, a qualification guarantee, or a prediction of college graduation. Final course endorsement rests solely under the professional judgment of institutional guidance counselors.

---

## 4. SHA-256 Cryptographically Chained Audit Ledger

To satisfy institutional accountability mandates under Republic Act No. 10173, NEXIAM maintains an immutable, append-only security event ledger (`audit_events`).

![Figure N.3. Stated chained audit-event structure](../../V2_RESOURCES/figures/appendix_n_audit_event_chain.png)

*Figure N.3. Stated chained audit-event structure. This figure represents the design described in this appendix; it is not independent verification or test evidence.*

### Cryptographic Chaining Implementation

* **Cryptographic Function (`RecordAuditEvent.php`):** Every state-modifying transaction computes its `event_hash` using the SHA-256 algorithm:
  $$\text{event\_hash} = \text{hash}\Big(\text{'sha256'},\; \text{canonical\_json\_payload} \;+\; \text{prev\_hash}\Big)$$
* **Tamper Evidence:** If an attacker or rogue administrator modifies a historical record or deletes an event row in the database, the stored `event_hash` values of all subsequent records fail cryptographic recalculation during integrity audits, immediately isolating the exact point of tampering.
* **Audit Scoping and Inspection:** The audit log viewer (Plate 15) provides authorized administrators with scoped, role-filtered inspection and export capabilities, with sensitive applicant identifiers redacted to preserve privacy.
