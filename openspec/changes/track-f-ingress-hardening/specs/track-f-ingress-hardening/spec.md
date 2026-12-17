# Track F Ingress Hardening

## ADDED Requirements

### Requirement: Explicit trusted proxy configuration

The application SHALL trust forwarded request headers only from operator-configured IP addresses or CIDRs. Empty or unset configuration SHALL trust no remote proxy; local loopback proxies may be trusted to prevent platform-level automatic proxy trust. The trust list SHALL be resolved through Laravel configuration so runtime behavior remains stable after `config:cache`.

#### Scenario: Direct client cannot spoof forwarded identity or transport
- **GIVEN** no proxy peers are configured
- **WHEN** a direct client sends `X-Forwarded-For` or `X-Forwarded-Proto`
- **THEN** those headers SHALL NOT change the client IP or secure-request determination.

#### Scenario: Configured proxy supplies forwarded request context
- **GIVEN** the immediate proxy peer is included in the configured IP/CIDR list
- **WHEN** it supplies valid forwarded IP/protocol headers
- **THEN** Laravel SHALL resolve the forwarded client IP and secure state from those headers.

### Requirement: Global baseline response headers

Every Laravel-handled HTTP response SHALL receive baseline defaults for `X-Content-Type-Options: nosniff`, `X-Frame-Options: SAMEORIGIN`, `X-XSS-Protection: 0`, and `Referrer-Policy: strict-origin-when-cross-origin` only when that header is absent. Existing route-specific response headers, including stricter `DENY`, `no-referrer`, CSP, or HSTS values, SHALL be preserved. This does not cover static assets served outside Laravel or bootstrap failures before the middleware pipeline. HSTS SHALL be added only for securely established HTTPS requests and SHALL NOT include `includeSubDomains`. This requirement does not introduce CSP.

#### Scenario: Headers cover all response outcomes
- **WHEN** a request returns success, redirect, denial, framework error, or health response
- **THEN** each response SHALL include the baseline headers.

#### Scenario: HSTS follows trusted HTTPS only
- **WHEN** the request is securely established directly or by a configured trusted proxy
- **THEN** the response SHALL include HSTS with a max-age and without `includeSubDomains`.
- **WHEN** the request is not securely established
- **THEN** the response SHALL omit HSTS.

#### Scenario: Route-specific security headers survive baseline middleware
- **GIVEN** a response already sets `X-Frame-Options: DENY`, `Referrer-Policy: no-referrer`, CSP, or an HSTS value
- **WHEN** global baseline middleware processes that response
- **THEN** the route-specific values SHALL remain unchanged.
- **AND** a staff email confirmation page containing its token in the URL SHALL retain `Referrer-Policy: no-referrer`.

### Requirement: Isolated endpoint limiter namespaces

The application SHALL define named rate limiters with these limits: `search-suggestions` (60/minute), `consultation-lookup` (60/minute), `xiam-turns` (30/minute), and `intake-apply` (10/minute). Each limiter SHALL use its endpoint's established actor/IP key and SHALL not share counters with another limiter merely because limits match.

#### Scenario: Independent named limits
- **WHEN** requests reach a named limiter's configured threshold
- **THEN** only that named limiter's bucket SHALL be exhausted for the applicable actor or client.

#### Scenario: Ordinary consultation dashboard reads remain unaffected
- **WHEN** an authorized staff member opens the consultation dashboard without a search query
- **THEN** the lookup limiter SHALL not consume a request from the 60/minute search allowance.
- **WHEN** the dashboard is requested with a search query
- **THEN** that search SHALL use the consultation lookup limiter.

### Requirement: Request-scoped practice workspace binding

The service container SHALL bind `PracticeWorkspace` with request scope, resolving the same instance for consumers within one request and not retaining selected workspace state across requests.

#### Scenario: Workspace does not leak between requests
- **WHEN** a request selects a practice workspace and completes or short-circuits
- **THEN** the next request SHALL begin with no selected workspace while consumers within the first request share the same workspace instance.
