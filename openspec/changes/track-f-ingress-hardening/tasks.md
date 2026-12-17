# Tasks: Track F Ingress Hardening

- [x] 1.1 Read trusted proxy CIDRs from config backed by `TRUSTED_PROXIES`; trust no remote peer by default (loopback only to prevent platform auto-trust) and pass explicit values through Compose/HTTPS test configuration without private-network defaults.
- [x] 1.2 Register outer global security headers for Laravel-handled health, short-circuit, redirect, denied, and error responses; set only absent defaults, preserve stricter route headers, and emit HTTPS-only HSTS without `includeSubDomains` or CSP additions.
- [x] 1.3 Register independent named limiters for search suggestions (60/min), consultation lookup (60/min), Xiam turns (30/min), and intake apply (10/min); apply consultation lookup limiter to lookup and only searched consultation index requests.
- [x] 1.4 Restore the `App\Testing\PracticeWorkspace` import and request-scoped binding.
- [x] 1.5 Add focused ingress/workspace regressions for explicit proxy trust, hosting-domain proxy auto-trust bypass, loopback IPv6, ordinary LAN peer exclusion, response headers and route-header preservation (including the actual email-token confirmation response), all limiter thresholds/Retry-After and actor-bucket isolation, consultation route attachment, invalid-session ordering, and middleware-to-container PracticeWorkspace identity/cleanup. Tests are authored but not run.
- [ ] 1.6 Integration owner runs both focused Pest files and Pint, exercises config-cache parsing only with a temporary `APP_CONFIG_CACHE` path, and runs approved Compose HTTP/HTTPS smoke requests; record only actually exercised evidence in `HANDOFF.md`.

## Excluded work
CSP; server-side human inactivity and polling exceptions; AI token or financial budget/reservation work; upload-size/inspection changes; Track G audit-platform changes; comprehensive NFR audit and deployment certification.