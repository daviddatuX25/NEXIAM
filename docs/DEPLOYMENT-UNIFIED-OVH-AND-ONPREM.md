# NEXIAM Unified CI/CD & Dual-Target Deployment (`icat.ispsctagudin.online` + `nexiam.dxtechph.online`)

No GitHub Actions and no Dokploy are used. One self-hosted build pipeline produces one verified **PHP-FPM + Caddy (`Dockerfile.production`)** immutable image pair and deploys the exact same bits (`php_image_id` + `web_image_id`) to both targets:

1. **OVH VPS (`https://icat.ispsctagudin.online`, `158.69.190.243`)** — TLS-verified PostgreSQL (`nexiam_fresh_domain_20261113`), outer Caddy HTTPS ingress (`nexiam-https-maintenance`), hardened `compose.production.yaml` + `docker/production-preflight.sh`.
2. **Local On-Prem (`https://nexiam.dxtechph.online`)** — Local Cloudflare Tunnel (`cloudflared`) routing to `127.0.0.1:${NEXIAM_ONPREM_HTTP_PORT:-18882}:8080`, `compose.unified-onprem.yaml` + `docker/Caddyfile.onprem` (no hardcoded container IPs), preserving `document_submission_demo`, `document_demo_app_storage`, and `tam_evaluations.sqlite`.

---

## 1. Unified Self-Hosted CI + Immutable Image Build

Run from `system/` inside `/home/user/Projects/NEXIAM-unified-candidate`:

```bash
cd /home/user/Projects/NEXIAM-unified-candidate/system

# CI verification only (audit, ESLint, Vitest, Vite asset closure, Pint, Pest SQLite + Postgres):
NEXIAM_CI_WITH_PG=1 ./bin/ci-release.sh ci

# Full CI + build immutable production-php and production-web images (tag = git SHA):
NEXIAM_CI_WITH_PG=1 ./bin/ci-release.sh build

# Optional: export gzipped multi-image archive for offline SSH transfer to OVH:
./bin/ci-release.sh export
```

The build writes `/tmp/nexiam-release-receipts/release-<tag>.json` containing exact content-addressed `php_image_id` and `web_image_id` (`sha256:...`).

---

## 2. Reconciled Feature Set Included in This Single Release

- **Scheduling before Registrar acceptance** (`exam-scheduling-before-acceptance`): per-intake switcher, outbox/Auto Distribute backlog, Form 1b permit unlock, pre-reversal sitting preservation.
- **Dynamic Xiam Show Me walkthroughs** (`xiam-walkthrough-quiet-chrome`): sitewide coverage, no deferred scheduling instructions, live dynamic guidance on cycles, examination sessions, my application, and exam schedule.
- **First-HR Bootstrap & Operator Voucher Provenance**: `2026_11_13_000001_add_operator_provenance_to_staff_activation_vouchers.php`, `staffing:bootstrap-first-hr`, `StaffActivationVoucher`, `VoucherSlipPrintService`, and `RedeemApplicantLoginVoucher` staff-collision guard.
- **Live CMI, TabPFN Successor, Catalog Demo Label, ICAT Print, WebPush**.

---

## 3. OVH Cutover Workflow (`icat.ispsctagudin.online`)

Before mutating OVH:

1. Back up PostgreSQL + `production_storage` + runtime env/certs via OVH root backup tooling (`nexiam-production-backup.sh`).
2. Transfer `/tmp/nexiam-release-receipts/nexiam-release-<tag>.tar.gz` to OVH via SSH (`nexiam-private-handoff`) and run `docker load` (verifying `sha256:...` matches the build receipt).
3. Update the owner-protected OVH env file with the new `NEXIAM_PHP_IMAGE`, `NEXIAM_WEB_IMAGE`, `NEXIAM_EXPECTED_PHP_IMAGE_ID`, and `NEXIAM_EXPECTED_WEB_IMAGE_ID`.
4. Run database migrations using an ephemeral one-off `NEXIAM_PHP_IMAGE` container on the private DB network before starting workers (`php artisan migrate --force`), verifying new migrations (`2026_11_18_000001` & `2026_11_18_000002`) apply cleanly after existing `2026_11_13_000001`.
5. Validate and start via `docker/production-preflight.sh config --quiet`, `up -d` (and `cmi-up` if CMI is enabled), then verify `/up` and `/build/manifest.json` on `https://icat.ispsctagudin.online`.

---

## 4. On-Prem Cutover Workflow (`nexiam.dxtechph.online`)

Why the previous `nexiam-document-demo-app-1` died (`Exited (255)`): its legacy Compose definition pinned static container IPs (`192.168.208.4` / `192.168.224.9`), causing `Address already in use`. `compose.unified-onprem.yaml` removes static IP pins and runs the exact same `nexiam-production-php` + `nexiam-production-web` Caddy image on `127.0.0.1:18882:8080`.

Before switching `nexiam.dxtechph.online` onto `compose.unified-onprem.yaml`:

1. Create a paired cold/logical backup of `document_submission_demo` (`pg_dump`), `document_demo_app_storage` (`tar`), and `storage/app/private/research-tam/tam_evaluations.sqlite`.
2. Quiesce legacy `nexiam-document-demo` app/worker/maintenance containers (keeping Postgres + volume untouched or dumping into the Compose Postgres volume).
3. Put secrets into an owner-protected env file (`chmod 600`), point `NEXIAM_PHP_IMAGE` and `NEXIAM_WEB_IMAGE` to the **exact same `sha256:...` IDs**, run `php artisan migrate --force`, and bring up `compose.unified-onprem.yaml`:
   ```bash
   docker compose -f compose.unified-onprem.yaml run --rm php-fpm php artisan migrate --force
   docker compose -f compose.unified-onprem.yaml up -d
   ```
4. Verify `http://127.0.0.1:18882/up` and `https://nexiam.dxtechph.online/up` return `200`, and `/build/manifest.json` SHA-256 matches `release-<tag>.json` on **both** `icat.ispsctagudin.online` and `nexiam.dxtechph.online`.
