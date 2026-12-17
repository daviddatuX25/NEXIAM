# PHP runtime security research — 2026-10-26

## Decision

**NEXIAM's public PHP runtime is behind a critical security release. Treat rebuilding and replacing the pinned production application image with PHP 8.4.27 as urgent.** The user asked for research only; no files, images, containers, or settings were changed in this research.

## Critical PHP core release: PHP 8.4.27

On 21 October 2026, the PHP security team released PHP 8.4.27. It fixes two critical, unauthenticated remote-code-execution vulnerabilities, CVE-2026-109618 and CVE-2026-109619, rated CVSS v4 9.2. PHP lists fixed versions as 8.4.27, 8.3.36, 8.2.35, and 8.5.12. The PHP team says to update; its advisories state that updating is the only complete mitigation. [PHP release announcement](https://www.php.net/releases/8_4_27.php) · [PHP security notice](https://www.php.net/archive/2026.php#2026-10-21-5) · [CVE-2026-109618 advisory](https://github.com/php/php-src/security/advisories/GHSA-w8hw-w9fx-j79w) · [CVE-2026-109619 advisory](https://github.com/php/php-src/security/advisories/GHSA-6wmf-4rv5-p3rp)

- **CVE-2026-109618 — OOM corruption:** PHP's out-of-memory bailout can leave partially initialized request state that request cleanup later consumes. The advisory's multipart parsing examples include missing usable content length, excess part headers, empty file controls, and nested field names. The impact is unauthenticated RCE as the web-worker user. Upstream's confirmed exploit targets Apache mod_php; it also identifies FPM and other web-serving SAPIs as susceptible, with differing exploitation conditions.
- **CVE-2026-109619 — stale global state:** request-owned state can survive in a persistent worker after request memory is freed; a later request can consume that stale state before normal initialization. The advisory confirms session upload-progress and other state/error paths and says the complete patch is the reliable mitigation.

PHP's published guidance covers PHP installations serving web requests. The exact exploitability of the project's `cli-server` SAPI has not been independently established here; that uncertainty does not make the affected PHP version safe or change PHP's upgrade recommendation.

### NEXIAM version and exposure evidence

Checked the canonical running app (`nexiam-document-demo-app-1`) on 2026-10-26:

- `PHP_VERSION=8.4.25`; affected because it is `< 8.4.27`.
- `PHP_SAPI=cli`; the image starts `php artisan serve --host=0.0.0.0 --port=8000` (`system/docker/php/Dockerfile:27,85-89`), so this runtime serves public HTTP requests.
- `session.upload_progress.enabled=1` and `memory_limit=512M`. Upload progress is therefore enabled, and the finite memory limit is relevant to the advisory's OOM discussion. Neither setting is a substitute for patching.
- The running image is the old immutable image `sha256:84707c1d3d1afa8e6d35eb2de2d3a50dfff2da277d514f18cbb3e462e7329579`.
- `system/composer.json` requires `php: ^8.4`; PHP 8.4.27 satisfies it. This is a PHP runtime/base-image update, not a Composer dependency update.

## Separate current Brotli issue: CVE-2026-111497

The PHP news archive on 26 October announced updated **Windows** PHP package builds containing Brotli 1.2.1; that Windows package notice does not itself update this Linux container. [PHP notice](https://www.php.net/archive/2026.php#2026-10-26-1) · [Brotli 1.2.1 release](https://github.com/google/brotli/releases/tag/v1.2.1)

The production image has a separate Linux Brotli dependency finding:

- The PHP cURL extension reports `Brotli` support, and `curl --version` reports `brotli/1.0.9`.
- Installed Debian packages are `libbrotli1 1.0.9-2+b6` and `libcurl4 7.88.1-10+deb12u15`.
- Debian's tracker says Brotli 1.0.3–1.2.0 is vulnerable to an out-of-bounds write that can permit RCE, lists Bookworm `1.0.9-2` as vulnerable, and lists `1.0.9-2+deb12u1` as the fixed Bookworm security package. The installed `1.0.9-2+b6` is not that fixed revision. [Debian CVE tracker](https://security-tracker.debian.org/tracker/CVE-2026-111497)
- The application uses Laravel's HTTP client (`Http::` call sites in `system/app`). Its locked Guzzle version defaults `decode_content` to `true` and enables libcurl automatic decoding when applicable (`system/vendor/guzzlehttp/guzzle/src/Client.php:344`, `Handler/CurlFactory.php:2170-2178`). This makes decompression relevant to outbound HTTP responses; actual exposure depends on whether an attacker can influence a fetched endpoint or response. Do not treat the PHP core update alone as proof this OS library is fixed.

The project Dockerfile runs `apt-get update` and installs `libcurl4-openssl-dev` (`system/docker/php/Dockerfile:29-33`). A rebuild should be verified to install Debian's fixed `libbrotli1` package rather than assuming the Windows PHP package notice covers Linux.

## Why a simple local version check is insufficient

`system/docker/php/Dockerfile:27` uses the floating base tag `php:8.4-cli-bookworm`, but the production Compose file uses the exact validated app image supplied through protected `DOCUMENT_DEMO_APP_IMAGE` and `pull_policy: never` (`system/compose.document-demo.yaml:42-43`; validated by `system/bin/document-demo-ops.sh:99-101,291-293`). Updating Docker Hub's tag does not change the running image. On 2026-10-26, Docker Official Images published `php:8.4-cli-bookworm` as PHP 8.4.27 (current index digest `sha256:496b5e02fe9fe44fcfb715023b931048111dc4e0bc719789d83c906be9f04b05`, linux/amd64 manifest `sha256:a2d10c137d6ec9a41331e8e03e9d5468c85bfa8b1971436ffb2ad4f19d890e27`). [Docker Official Images version matrix](https://github.com/docker-library/php/blob/master/versions.json) · [Docker Hub official image manifest](https://hub.docker.com/layers/library/php/8.4-cli-bookworm/images/sha256-a2d10c137d6ec9a41331e8e03e9d5468c85bfa8b1971436ffb2ad4f19d890e27)

A complete remediation is therefore a **new application image build from the patched PHP base**, with current Debian security packages; validate `php -v` is 8.4.27 or newer and `dpkg-query -W libbrotli1` reports the fixed Bookworm revision; update the protected image-ID pin and recreate the PHP-serving app and PHP workers. Verify post-deploy logs, health, and focused application tests. Do not rely on `composer update`, changing only the host CLI, or restarting the current image.

The host now has about 4.6 GB free after the owner ran the disk-headroom wizard; the configured 2-GiB safety reserve leaves limited build headroom. Plan the rebuild carefully and preserve the currently working public route.

## Scope and uncertainty

- This report confirms installed versions and official fixed-version advisories; it does **not** claim an exploit has occurred or that this application has been exploited.
- No log review for indicators of compromise, image build, PHP upgrade, package upgrade, config mitigation, container recreation, or code change was performed for this research request.
- Upstream PHP published an additional 23 October informational advisory about the unusual runtime `session.serialize_handler` switch to `php` before `session_start()` (CVE-2026-115560), with `session.upload_progress.enabled=0` as a temporary mitigation for that specific path. A repository search found no application code changing `session.serialize_handler`; this does not substitute for updating PHP. [PHP advisory](https://www.php.net/archive/2026.php#2026-10-23-1)
