# Track F Ingress Hardening Handoff

## Bounded delivery

This package covers explicit trusted proxy configuration, global baseline response headers, independent named rate limiters, and PracticeWorkspace request-scope restoration. It does not add CSP, server-side human inactivity, AI token/financial budgets, upload changes, Track G work, or broad NFR certification.

`TRUSTED_PROXIES` is parsed in `config/app.php` and consumed in `bootstrap/app.php`, so request-time code does not call `env()`. An unset/empty list trusts no remote proxy. Laravel's proxy middleware is configured to trust loopback only in that empty case, preventing hosting-environment auto-trust behavior; no private-network range is trusted by default. Operators must supply only verified immediate proxy hops whose forwarded-header authority and sanitization behavior are proven; a Docker/NAT gateway address alone is not proof. The public Compose port remains direct/untrusted unless the real topology proves requests pass through a filtering edge. `system/docker/jitsi/compose.https-test.yaml` is loopback-bound and requires `NEXIAM_TEST_TRUSTED_PROXIES`; verify connector ownership and the actual header-filtering hop first, never substitute a guessed gateway or subnet.

Baseline headers now wrap the Laravel global middleware pipeline, including `/up` and route responses from middleware short circuits/errors. Defaults are added only when absent, preserving route-specific restrictions such as email-token `no-referrer`, `X-Frame-Options: DENY`, existing CSP, and existing HSTS. Static assets served outside Laravel and bootstrap failures before the pipeline are not covered; external/static ingress headers remain deployment verification. HSTS is HTTPS-only and has no `includeSubDomains`. Consultation lookup is limited at 60/minute; consultation index requests without a search query bypass that limiter, while index searches use the same isolated 60/minute named bucket. Other registered names/limits are search suggestions 60/minute, Xiam turns 30/minute, and intake submission 10/minute. The staff session validity middleware runs before practice workspace selection and Inertia projections.

## Authored regression coverage

- `system/tests/Feature/Ingress/TrackFIngressTest.php` — includes on-forge/on-vapor forwarded-header spoofing, loopback IPv6, ordinary 192.168 LAN peer, all named limiter thresholds/429/Retry-After and actor-bucket isolation, route-specific `DENY`/`no-referrer`/CSP/HSTS preservation, actual staff email-token confirmation `no-referrer`, and invalid-session sorted-pipeline order.
- `system/tests/Feature/Testing/PracticeIsolationTest.php` — exercises middleware-selected workspace in a route consumer and verifies same-request projection and post-request cleanup.

These tests are authored but were not run in this implementation slice. No syntax check, Pint, build, migration, container restart, or smoke request was performed. The configuration unit assertion does not prove `config:cache`; an isolated temporary-cache smoke remains required for integration verification.

## Compose workstation verification commands

Run from `system/` after all parallel code edits land and runtime state is approved. The TEST-NET address below is only an isolated config serialization value for `config:cache`; it is not a trusted live proxy and must not be used for HTTP requests.

```sh
docker compose -f compose.yaml exec -T app php artisan test --compact tests/Feature/Ingress/TrackFIngressTest.php
docker compose -f compose.yaml exec -T app php artisan test --compact tests/Feature/Testing/PracticeIsolationTest.php
docker compose -f compose.yaml exec -T app vendor/bin/pint --dirty --format agent
docker compose -f compose.yaml exec -T -e TRUSTED_PROXIES=198.51.100.42/32 -e APP_CONFIG_CACHE=/tmp/nexiam-track-f-config.php app sh -lc 'php artisan config:cache && php artisan config:show app.trusted_proxies && rm -f "$APP_CONFIG_CACHE"'
curl -i http://127.0.0.1:18000/up
```

The HTTP smoke response should have the four baseline headers and no HSTS. For the HTTPS test stack, verify loopback connector ownership and the actual header-filtering proxy hop, then set `NEXIAM_TEST_TRUSTED_PROXIES` to only those proven peers and use the existing `docker/jitsi/compose.https-test.yaml`; its required variable has no guessed default. Compare a direct request with forged forwarded headers against a request passing through that edge before describing the configured deployment as secure. An HTTPS response should have HSTS without `includeSubDomains`; a direct untrusted peer must not gain a secure scheme or spoofed client IP.
