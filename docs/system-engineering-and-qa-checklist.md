# System Implementation, QA & Deployment Master Checklist

A consolidated, categorized verification checklist synthesized from Security Engineering and Software Engineering Architecture standards for greenfield feature delivery.

## Triage & Applicability Rules

To avoid premature optimization or cargo-culting, evaluate checklist items according to their assigned tier:
* **`[Core / Always]`**: Mandatory baseline for every single feature, form, and endpoint.
* **`[Conditional]`**: Required only when the feature touches that specific capability (e.g., file uploads, webhooks, payments).
* **`[Scale / Distributed]`**: Defer until traffic, data volume, or architecture demands it (avoid unnecessary complexity).
* **`[Release Gate]`**: Required before merging to `main` or deploying to staging/production.

---

## 1. Input Validation, Forms & Client State (QA & Form Level)

*What happens in the browser and across the client-server boundary.*

### Client-Side UI & UX States `[Core / Always]`
- [ ] **Default Values Verified**:
  - Default values represent safe, valid states (e.g., default status = `draft`, not `approved`).
  - Required fields without explicit defaults are strictly validated as non-empty.
  - Resetting or clearing the form reverts fields to intended defaults without crashing or submitting phantom values.
- [ ] **The 4 Data States Handled**:
  - [ ] **Loading State**: Form buttons disable during submit; lists show skeletons or loading indicators.
  - [ ] **Empty State**: Explicit zero-data UX when lists, filters, or relations return no results (no broken cards or raw `null`).
  - [ ] **Error State**: Field-level validation errors render next to inputs; global server errors display a toast or banner.
  - [ ] **Success State**: Clear confirmation banner, toast, or redirect upon successful mutation.
- [ ] **Double-Click & Re-Submission Prevention**:
  - Submit buttons disable immediately upon submission (`isSubmitting = true`).
  - Rapid double-clicks do not send concurrent duplicate HTTP requests.
- [ ] **Input Bounds & Edge Cases Tested**:
  - Min/max length limits enforced in UI (`maxlength`) and visually handle boundary values (0, 1, max length, max length + 1).
  - Special characters tested: emojis (4-byte UTF-8 `utf8mb4`), unicode, `<script>`, quotes `' "`, trailing whitespace.
  - Number fields reject negative values, zero, non-numeric strings, or scientific notation (`1e10`) unless explicitly permitted.
- [ ] **Interactive Responsiveness `[Conditional: Autocomplete / Scroll]`**:
  - Search inputs and autocomplete queries use **debounce** (e.g., 250–400ms delay).
  - Infinite scrolls, resize handlers, or mouse movement handlers use **throttle**.

---

## 2. Server-Side Validation, Correctness & Business Rules

*The server is authoritative; never trust client-side validation.*

### Input & Trust Boundaries `[Core / Always]`
- [ ] **Server-Side Validation Authority**:
  - Every field validated server-side (FormRequest / schema validation) with strict types, formats, and bounds.
  - Client-side validation is strictly UX; directly calling the endpoint with invalid data fails with HTTP `422 Unprocessable Entity`.
  - Input normalization applied: strings trimmed, whitespace normalized, canonical representations enforced (e.g., lowercased emails).
- [ ] **Mass Assignment & Overposting Protected**:
  - Eloquent/ORM writes use `$request->validated()` or explicit DTOs.
  - Submitting unexposed parameters (e.g., `is_admin: true`, `role: "manager"`, `balance: 9999`) is ignored or rejected.
- [ ] **Validation vs. Sanitization vs. Escaping**:
  - **Validation** checks conformance (reject invalid format).
  - **Sanitization** cleans structure (strip dangerous characters where raw input must be retained).
  - **Context-Aware Escaping** happens at render time (Blade `{{ }}`, JSX auto-escaping; avoid raw unescaped output `{!! !!}`).

### Business Invariants & State Transitions `[Core / Always]`
- [ ] **Preconditions & Invariants Enforced**:
  - Invariants asserted with guard clauses before executing state changes (fail fast).
  - Domain invariants enforced in code, not left to UI hiding.
- [ ] **State Machine Integrity**:
  - Entity lifecycle transitions are strictly allowlisted (e.g., `draft` → `submitted` → `approved` / `rejected`).
  - Directly requesting illegal jumps (e.g., `rejected` → `approved`, or `completed` → `draft`) returns HTTP `400` or `422`.
- [ ] **Idempotency on Mutations**:
  - Critical endpoints (submitting an application, making a reservation, placing an order) handle network retries safely without creating duplicate records.

---

## 3. Authorization & Data Isolation (Security Baseline)

*Who can perform what action on which exact record.*

### Authentication & Authorization `[Core / Always]`
- [ ] **Server-Side Authorization Enforced**:
  - Route middleware is not the only check; controller/action explicitly checks policies/gates (`$this->authorize('update', $model)`).
  - Hidden UI elements (hidden buttons or tabs) are strictly verified on the backend. Directly issuing `POST`/`PATCH`/`DELETE` returns HTTP `403 Forbidden`.
- [ ] **IDOR / BOLA Prevention**:
  - Accessing `/resources/{id}` where `{id}` belongs to another user/tenant is rejected with `403` or `404`.
  - Queries scoped to the authenticated user/tenant context (e.g., `$request->user()->items()->findOrFail($id)`).
  - Route Model Binding utilizes scoped resolution or policy checks.
- [ ] **Least Privilege Applied**:
  - Roles/capabilities granularly mapped; general staff accounts cannot execute administrative/financial actions without explicit capability permission.

### Tenant Isolation `[Conditional: Multi-Tenant Architecture]`
- [ ] **Tenant Boundaries Respected**:
  - All read/write queries include `tenant_id` / `organization_id` (via Global Scopes or repository boundaries).
  - Cross-tenant data leakage verified: changing tenant identifiers in payloads or route params fails hard.

### Injection & CSRF Defenses `[Core / Always]`
- [ ] **SQL Injection Protected**:
  - All database queries use ORM or parameterized query binding (`DB::select('... WHERE id = ?', [$id])`).
  - Dynamic `ORDER BY` and column names validated against strict allowlists.
- [ ] **CSRF Defense Active**:
  - Web routes protected with CSRF tokens (`VerifyCsrfToken` middleware).
  - Mutation endpoints (`POST`, `PUT`, `PATCH`, `DELETE`) reject requests missing valid CSRF tokens.

---

## 4. Data Integrity, Database & Concurrency

*Preventing data corruption, deadlocks, and query degradation.*

### Schema Integrity `[Core / Always]`
- [ ] **Database Constraints Enforced**:
  - Foreign keys define relational constraints (`ON DELETE RESTRICT` / `CASCADE`).
  - Unique constraints applied at schema level (e.g., composite unique index on `[tenant_id, code]`, unique `email`).
  - `NOT NULL` constraints explicitly declared for non-optional fields.
  - `CHECK` constraints added where supported for strict range or enum verification.
- [ ] **Source of Truth vs. Derived Data**:
  - Financial totals, counts, and statuses have single authoritative sources. Derived snapshots (e.g., item price at purchase) are explicitly locked at transaction time.

### Transactions & Concurrency `[Core / Always]`
- [ ] **Atomic Transaction Boundaries**:
  - Multi-table writes wrapped in database transactions (`DB::transaction(fn() => ...)`).
  - Partial failure test: if step 2 of 3 fails, steps 1 and 3 roll back completely.
- [ ] **Race Conditions & Lost Updates Addressed**:
  - Shared resource mutations (inventory counts, quota limits, balance deductions) use pessimistic row locks (`lockForUpdate()`), atomic increments (`increment()`), or optimistic locking (version column).
  - Avoid TOCTOU (Time of Check to Time of Use) bugs: do not check balance in query 1 and deduct in query 2 without locking or atomic conditions.

### Query Efficiency & Pagination `[Core / Always]`
- [ ] **N+1 Query Elimination**:
  - Relationship loops eager-loaded using `with([...])`.
  - Verified via query inspector/profiler (single query for relation, not 1 query per row).
- [ ] **Index Coverage**:
  - Foreign keys, frequently filtered columns, and `WHERE ... ORDER BY` composite paths covered by indexes.
  - Verified with `EXPLAIN` to prevent full table scans.
- [ ] **Pagination Enforced**:
  - All list endpoints enforce pagination (`paginate()` or cursor pagination).
  - Client-controlled `per_page` or `limit` parameters have server-enforced caps (e.g., default `15`, maximum `100`).

---

## 5. Contextual Subsystem Checklists

*Execute these only when the feature touches the specific capability.*

### 5.1 File Uploads `[Conditional: File Upload Features]`
- [ ] **MIME & Extension Whitelisting**:
  - Validates actual file magic-bytes/MIME type on server, not just client-supplied extension or `Content-Type`.
  - Executable extensions strictly blocked (`.php`, `.sh`, `.exe`, `.js`, `.phtml`).
- [ ] **Storage Security**:
  - Uploaded files stored outside the web root (e.g., private disk / S3).
  - Original filenames discarded; file paths generated using UUIDs/hashes to prevent path traversal (`../../`).
- [ ] **Size & Dimension Limits**:
  - Maximum upload size strictly capped in web server (Nginx/PHP `upload_max_filesize`) and request validation.
  - Image files protected against pixel/decompression bombs (validate image dimensions before in-memory processing).
- [ ] **Download Authorization**:
  - Private files served through authenticated controllers or short-lived presigned/signed URLs.

### 5.2 Financial, Payments & Webhooks `[Conditional: Payments & Webhooks]`
- [ ] **Webhook Signature Verification**:
  - HMAC/signature validated using shared secret before parsing or processing payload.
  - Replay prevention: timestamp verified within tolerance window (e.g., 5 minutes); unique `event_id` recorded.
- [ ] **Webhook Idempotency**:
  - Duplicate webhook deliveries do not re-execute business logic or double-credit accounts.
- [ ] **Business Invariant Verification**:
  - Webhook facts verified against local records (order ID matches, currency matches, amount matches down to minor currency unit/cents).
- [ ] **Financial Precision**:
  - Money stored as integers (minor currency units/cents) or high-precision decimals (`DECIMAL(12, 4)`). Zero floating-point arithmetic.
- [ ] **Immutable Audit Trails**:
  - Ledger entries / payment records are append-only. Cancellations/refunds use reversal entries rather than mutating historical rows.

### 5.3 Background Jobs & Asynchronous Queues `[Conditional: Async Processing]`
- [ ] **Job Payload Minimization**:
  - Jobs accept model IDs or scalar primitives, not serialized database connections or huge object graphs.
- [ ] **Idempotent Consumers**:
  - Background workers handle at-least-once delivery; re-running a job does not cause duplicate side effects.
- [ ] **Failure Handling & Timeouts**:
  - Explicit retry counts (`$tries`) and timeouts (`$timeout`) defined.
  - Unrecoverable failures route to Dead Letter Queue (DLQ) / `failed_jobs` table with actionable stack traces.

### 5.4 External APIs & HTTP Integrations `[Conditional: Third-Party APIs]`
- [ ] **Timeouts Configured**:
  - Every external HTTP request has explicit connect and request timeouts (e.g., connect: 2s, timeout: 5s).
- [ ] **Backoff & Jitter**:
  - Retries on transient network errors use exponential backoff with randomized jitter to prevent thundering herds.
- [ ] **Fallback & Circuit Breaking**:
  - Failures from external dependencies degrade gracefully without bringing down the main user flow.

---

## 6. Observability, Logging & Error Disclosure

*Ensuring operational visibility without exposing attack surfaces.*

### Error Handling & Disclosure `[Core / Always]`
- [ ] **No Internal Leakage in Responses**:
  - SQL errors, database schema details, file paths, and raw stack traces are never returned to clients.
  - Production client errors return sanitized, standard HTTP error responses.
- [ ] **Domain Exceptions**:
  - Specific domain exceptions thrown for known error scenarios rather than generic `500` failures.

### Logging Quality & Data Protection `[Core / Always]`
- [ ] **Sensitive Data Scrubbing / PII Redaction**:
  - Passwords, credit cards, bearer tokens, API secrets, and reset tokens excluded or redacted from log contexts.
  - Sensitive personal information logged only on strict necessity.
- [ ] **Structured & Actionable Logs**:
  - Critical failures logged with structured context (`user_id`, `resource_id`, `action`, `error_code`).
  - Correlation / Request IDs propagated across HTTP requests, jobs, and external calls for traceability.
- [ ] **Security Event Auditing**:
  - Security-sensitive actions recorded in an audit log (logins, password/email changes, privilege grants, admin actions).

---

## 7. Performance & Resource Hygiene

*Sensible resource bounds without premature overengineering.*

### Performance Hygiene `[Core / Always]`
- [ ] **Response Shaping**:
  - Endpoints return only the attributes needed by the client (via API Resources / DTOs). Do not expose whole model tables.
- [ ] **Resource Exhaustion Limits**:
  - Unbounded queries prevented (enforce `LIMIT` on queries, batch size on exports).
  - Heavy operations (PDF generation, bulk imports, external syncing) delegated to background queues.
- [ ] **Asset Footprint (Frontend)**:
  - Large libraries imported dynamically when not needed on initial load.
  - Images responsive and appropriately sized/compressed.

### Scaled Performance `[Scale / Distributed: Use Only When Triggered]`
- [ ] **Server Caching**:
  - Applied to hot, read-heavy, low-churn datasets.
  - Invalidation strategy defined (cache tags or explicit invalidation on model save/delete).
  - TTL configured; stampede protection considered for high-concurrency keys.

---

## 8. Release Gate & Deployment Checklist

*Pre-flight operational checks before production release.*

### Environment & Secrets `[Release Gate]`
- [ ] **Environment Flags Confirmed**:
  - `APP_ENV=production`
  - `APP_DEBUG=false`
  - Error reporting set to log, not display.
- [ ] **Secrets & Configuration Separation**:
  - No production API keys, database credentials, or signing secrets committed to Git history.
  - `.env` excluded in `.gitignore`; configuration cached in deploy pipeline (`config:cache`).
  - Distinct secrets used across local, staging, and production environments.

### Database Migration Safety `[Release Gate]`
- [ ] **Non-Destructive Migrations**:
  - Migrations tested against realistic dataset size.
  - Schema changes backward-compatible (expand-and-contract pattern: add nullable column first; drop legacy columns in subsequent release).
  - Migration rollback tested and verified.

### Operational Readiness `[Release Gate]`
- [ ] **HTTPS & Security Headers Configured**:
  - Transport encrypted over HTTPS.
  - Cookies configured with `Secure`, `HttpOnly`, and `SameSite` flags.
  - Core security headers set (`X-Content-Type-Options: nosniff`, `X-Frame-Options` / CSP `frame-ancestors`, `Referrer-Policy`).
- [ ] **Dependency Audit**:
  - Dependency lockfiles committed (`composer.lock`, `package-lock.json`).
  - Automated security audit run (`composer audit`, `npm audit`) with zero high/critical vulnerabilities.
- [ ] **Health & Worker Checks**:
  - Health check endpoint verifies application, database connectivity, and queue readiness.
  - Queue workers configured for graceful restart/shutdown on release (`queue:restart`).

---

## 9. QA Feature Verification Matrix (Quick-Reference Card)

*Copy and paste this compact matrix into individual PRs or QA tickets:*

```markdown
### QA Feature Sign-Off: [Feature Name]

#### 1. Input & Form Behavior
- [ ] Default values render correctly and represent safe initial states
- [ ] Form submit disables button (no double-click duplicates)
- [ ] 4 states verified: Loading / Empty / Error / Success
- [ ] Min/max limits, unicode, and boundary edge cases tested
- [ ] Clearing/resetting form maintains expected state

#### 2. Server Boundary & Correctness
- [ ] Server validates all inputs independently of client UI (test direct HTTP request)
- [ ] Protected/internal fields cannot be mass-assigned
- [ ] State transitions follow strict lifecycle rules (no illegal status jumps)
- [ ] Invariant violations fail fast with clean 422/400 errors

#### 3. Security & Authorization
- [ ] Route & controller enforce server-side authorization (UI hiding != security)
- [ ] Changing record ID to another user's/tenant's resource returns 403/404 (IDOR test)
- [ ] CSRF active on mutations; raw SQL injection payloads safely escaped
- [ ] Sensitive operations require appropriate permissions

#### 4. Data Integrity & Persistence
- [ ] Database constraints match domain rules (FKs, unique constraints, NOT NULL)
- [ ] Multi-table mutations wrapped in atomic transactions (verify partial-failure rollback)
- [ ] Concurrent updates protected with row locks or atomic increments
- [ ] Relationships eager-loaded (no N+1 queries); list queries paginated

#### 5. Errors & Logging
- [ ] Production-safe errors (no database dumps or stack traces exposed to client)
- [ ] Sensitive data (passwords, tokens, keys) excluded from application logs
- [ ] Critical state changes properly audited

#### 6. Deployment Readiness
- [ ] Migrations run cleanly forward and backward
- [ ] Required environment variables documented
- [ ] Any background jobs or async side effects tested for idempotency
```
