# Track F: bounded ingress hardening

## Why
The current application trust configuration accepts proxy input from the runtime environment directly, the registered security headers do not cover every HTTP path, and shared numeric throttle signatures can couple independent endpoints. The implementation is limited to the concrete ingress/workspace fixes explicitly authorized by the founder.

## Scope
- Configure trusted proxy peers only from explicit environment-provided IP addresses/CIDRs. An unset or empty value trusts no remote proxies; loopback is the only local guard against platform-level automatic proxy trust. Do not add private-network defaults.
- Apply baseline security headers to all Laravel-handled HTTP responses, including framework errors and middleware short circuits. Set defaults only when absent so route-specific restrictions (including token-page `no-referrer`, `DENY`, existing CSP, and HSTS) remain intact. Static responses outside Laravel and failures before middleware are excluded. Emit HSTS only when securely established, without adding subdomain coverage.
- Use independently named limiters for search suggestions (60/minute), consultation lookup (60/minute), Xiam turns (30/minute), and intake apply (10/minute), retaining the existing endpoint distinctions and identity keys.
- Restore the scoped `PracticeWorkspace` binding and prove the same scoped service is used by middleware and callers and is cleared between requests.
- Keep Compose workstation setup portable through explicit environment passthrough; the HTTPS test topology must supply its verified proxy address through configuration rather than code defaults.

## Out of scope
CSP, server-side human inactivity, AI token/financial budgets, upload limits/inspection, broad NFR audits, and Track G audit-platform work are not authorized by this change. This package makes no full deployment-readiness claim.

## Acceptance
- Focused Pest regressions cover explicit/empty trusted CIDRs and forwarded-header behavior, limiter thresholds and independent buckets, response headers on success/redirect/denial/error/health-check paths, HTTPS-only HSTS without `includeSubDomains`, and scoped PracticeWorkspace request cleanup. An isolated config-cache smoke (temporary `APP_CONFIG_CACHE` path, not the shared app cache) remains an integration verification task.