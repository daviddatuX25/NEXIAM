#!/usr/bin/env bash
set -euo pipefail

# Self-hosted NEXIAM unified CI & immutable release builder (no GitHub Actions, no Dokploy).
# Produces a single verified PHP-FPM + Caddy image pair (Dockerfile.production) for BOTH:
#   - OVH VPS: icat.ispsctagudin.online (compose.production.yaml + docker/production-preflight.sh)
#   - On-prem: nexiam.dxtechph.online    (compose.unified-onprem.yaml)

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
SYSTEM_DIR="$(cd "${SCRIPT_DIR}/.." && pwd)"
REPO_DIR="$(cd "${SYSTEM_DIR}/.." && pwd)"

MODE="${1:-ci}"
RUN_PG="${NEXIAM_CI_WITH_PG:-0}"
STRICT_AUDIT="${NEXIAM_CI_STRICT_AUDIT:-0}"
IMAGE_PREFIX="${NEXIAM_IMAGE_PREFIX:-nexiam-production}"
TEST_IMAGE="${NEXIAM_PHP_TEST_IMAGE:-nexiam-system-app:latest}"

GIT_SHA="$(git -C "${REPO_DIR}" rev-parse --short=12 HEAD 2>/dev/null || echo 'nogit')"
DIRTY_FLAG=""
if [ -n "$(git -C "${REPO_DIR}" status --porcelain 2>/dev/null || true)" ]; then
    DIRTY_FLAG="-dirty"
fi
RELEASE_TAG="${GIT_SHA}${DIRTY_FLAG}"

log() {
    printf '\n==> [ci-release] %s\n' "$1"
}

fail() {
    printf 'ERROR: %s\n' "$1" >&2
    exit 1
}

run_ci() {
    cd "${SYSTEM_DIR}"
    command -v docker >/dev/null 2>&1 || fail "docker is required"
    command -v node >/dev/null 2>&1 || fail "node is required"
    [ -x ./node_modules/.bin/vitest ] || fail "node_modules is missing in ${SYSTEM_DIR}"
    [ -d ./vendor ] || fail "vendor is missing in ${SYSTEM_DIR}"

    local ephemeral_key
    ephemeral_key="base64:$(openssl rand -base64 32)"

    log "1/5 Frontend dependency production audit (package-lock.json)"
    if ! npm audit --omit=dev --audit-level=high --package-lock-only; then
        if [ "${STRICT_AUDIT}" = "1" ]; then
            fail "npm audit reported high/critical vulnerabilities with NEXIAM_CI_STRICT_AUDIT=1"
        fi
        log "WARN: npm audit reported advisories (non-blocking unless NEXIAM_CI_STRICT_AUDIT=1)."
    fi

    log "2/5 ESLint + Vitest unified walkthrough, scheduling, CMI & ICAT suites"
    ./node_modules/.bin/eslint \
        resources/js/lib/walkthrough/types.ts \
        resources/js/lib/walkthrough/tours/applicant-exam-schedule.ts \
        resources/js/lib/walkthrough/tours/applicant-my-application.ts \
        resources/js/lib/walkthrough/tours/exam-sessions.ts \
        resources/js/lib/walkthrough/tours/setup-cycles.ts \
        resources/js/lib/walkthrough/page-guides.ts \
        resources/js/lib/sentry-lite.ts \
        tests/frontend/exam-scheduling-dynamic-guides.test.ts \
        tests/frontend/setup-cycles-guide.test.ts \
        tests/frontend/examination-page-guides.test.ts \
        tests/frontend/opening-alert-ui.test.ts \
        tests/frontend/sentry-lite.test.ts
    ./node_modules/.bin/vitest run \
        tests/frontend/exam-scheduling-dynamic-guides.test.ts \
        tests/frontend/setup-cycles-guide.test.ts \
        tests/frontend/examination-page-guides.test.ts \
        tests/frontend/applicant-schedule-reference.test.ts \
        tests/frontend/applicant-my-application-reference.test.ts \
        tests/frontend/cmi-preparation.test.ts \
        tests/frontend/cmi-consultation.test.ts \
        tests/frontend/successor-publication-panel.test.ts \
        tests/frontend/icat-form-downloads-guidance.test.ts \
        tests/frontend/registrar-hand-in-reminder.test.ts \
        tests/frontend/setup-sitewide-guide-bindings.test.ts \
        tests/frontend/opening-alert-ui.test.ts \
        tests/frontend/sentry-lite.test.ts

    log "3/5 Vite production asset build + manifest & closure check"
    rm -rf public/build
    ./node_modules/.bin/vite build
    test -f public/build/manifest.json || fail "public/build/manifest.json missing after vite build"
    local manifest_sha
    manifest_sha="$(sha256sum public/build/manifest.json | cut -d ' ' -f 1)"
    node -e '
        const fs = require("node:fs");
        const path = require("node:path");
        const manifest = JSON.parse(fs.readFileSync("public/build/manifest.json", "utf8"));
        const files = new Set();
        for (const entry of Object.values(manifest)) {
            if (entry.file) files.add(entry.file);
            for (const css of entry.css || []) files.add(css);
            for (const asset of entry.assets || []) files.add(asset);
        }
        for (const rel of files) {
            const full = path.join("public/build", rel);
            if (!fs.existsSync(full)) {
                console.error("Missing built asset:", full);
                process.exit(1);
            }
        }
        console.log(`Verified ${Object.keys(manifest).length} manifest entries and ${files.size} built assets.`);
    '
    log "Manifest SHA-256: ${manifest_sha}"
    node ./bin/sync-xiam-voice-cache.mjs --check

    log "4/5 PHP Pint check on release-branch modified PHP files"
    local changed_php
    changed_php="$(git -C "${REPO_DIR}" diff --name-only HEAD -- 'system/*.php' || true)"
    if [ -n "${changed_php}" ]; then
        printf '%s\n' "${changed_php}" | sed 's|^system/||' | xargs docker run --rm \
            -v "${SYSTEM_DIR}:/var/www/html" -w /var/www/html \
            --entrypoint ./vendor/bin/pint "${TEST_IMAGE}" --test
    fi
    docker run --rm -v "${SYSTEM_DIR}:/var/www/html" -w /var/www/html \
        --entrypoint ./vendor/bin/pint "${TEST_IMAGE}" --test \
        app/Admission/Actions/RedeemApplicantLoginVoucher.php \
        app/Http/Controllers/Applicant/ApplicantScheduleController.php \
        app/Http/Controllers/Applicant/ApplicantPortalController.php \
        app/Examination/Support/ExamSessionPresenter.php \
        app/Models/Auth/StaffActivationVoucher.php \
        app/Reports/Services/VoucherSlipPrintService.php \
        app/Staffing/Actions/BootstrapFirstHrAccount.php \
        app/Console/Commands/BootstrapFirstHrAccountCommand.php \
        tests/Feature/Scheduling/ExamSchedulingBeforeAcceptanceTest.php

    log "5/5 Pest SQLite feature suites (scheduling, voucher provenance, demo labels, webpush, ICAT)"
    docker run --rm \
        -u "$(id -u):$(id -g)" \
        -v "${SYSTEM_DIR}:/var/www/html" \
        -v "${SYSTEM_DIR}/.env.example:/var/www/html/.env:ro" \
        -w /var/www/html \
        -e "APP_KEY=${ephemeral_key}" \
        -e "APP_ENV=testing" \
        -e "NEXIAM_TEST_PIN_SQLITE=1" \
        --entrypoint php "${TEST_IMAGE}" ./vendor/bin/pest \
        tests/Feature/Scheduling/ExamSchedulingBeforeAcceptanceTest.php \
        tests/Feature/Setup/EducationCatalogDemoLabelTest.php \
        tests/Feature/Notifications/WebPushConfigurationTest.php \
        tests/Feature/Notifications/WebPushDestinationPolicyTest.php \
        tests/Feature/Printing/IcatEmailTypographyClipControlTest.php \
        tests/Feature/Printing/IcatDownloadFilenameTest.php \
        tests/Feature/Communications/PublicHomepageStudioTest.php \
        tests/Feature/Observability/PulseAndSentryTest.php

    if [ "${RUN_PG}" = "1" ]; then
        log "5b/5 PostgreSQL contention suite (ephemeral postgres:16-alpine container)"
        CI_PG_NET="nexiam-ci-pg-${RELEASE_TAG}-$$"
        CI_PG_NAME="nexiam-ci-postgres-$$"
        local pg_db="nexiam_sched_pg_test_ci"
        local pg_pass
        pg_pass="$(openssl rand -hex 24)"
        cleanup_pg() {
            docker rm -f "${CI_PG_NAME:-}" >/dev/null 2>&1 || true
            docker network rm "${CI_PG_NET:-}" >/dev/null 2>&1 || true
        }
        trap cleanup_pg EXIT

        docker network create "${CI_PG_NET}" >/dev/null
        docker run -d --name "${CI_PG_NAME}" --network "${CI_PG_NET}" \
            -e "POSTGRES_DB=${pg_db}" \
            -e POSTGRES_USER=nexiam_test \
            -e "POSTGRES_PASSWORD=${pg_pass}" \
            postgres:16-alpine >/dev/null

        for _ in $(seq 1 30); do
            if docker exec "${CI_PG_NAME}" pg_isready -U nexiam_test -d "${pg_db}" >/dev/null 2>&1; then
                break
            fi
            sleep 1
        done

        docker run --rm \
            --network "${CI_PG_NET}" \
            -u "$(id -u):$(id -g)" \
            -v "${SYSTEM_DIR}:/var/www/html" \
            -v "${SYSTEM_DIR}/.env.example:/var/www/html/.env:ro" \
            -w /var/www/html \
            -e "APP_KEY=${ephemeral_key}" \
            -e "APP_ENV=testing" \
            -e "NEXIAM_TEST_PIN_SQLITE=0" \
            -e "NEXIAM_SCHED_PG_TESTS=1" \
            -e "NEXIAM_SCHED_PG_DATABASE=${pg_db}" \
            -e "DB_CONNECTION=pgsql" \
            -e "DB_HOST=${CI_PG_NAME}" \
            -e "DB_PORT=5432" \
            -e "DB_DATABASE=${pg_db}" \
            -e "DB_USERNAME=nexiam_test" \
            -e "DB_PASSWORD=${pg_pass}" \
            --entrypoint php "${TEST_IMAGE}" ./vendor/bin/pest -c phpunit-scheduling-pg.xml
        cleanup_pg
        trap - EXIT
    fi

    log "CI passed cleanly for release tag ${RELEASE_TAG}."
}

build_images() {
    run_ci
    cd "${SYSTEM_DIR}"

    local php_image="${IMAGE_PREFIX}-php:${RELEASE_TAG}"
    local web_image="${IMAGE_PREFIX}-web:${RELEASE_TAG}"
    local receipt_dir="/tmp/nexiam-release-receipts"
    mkdir -p "${receipt_dir}"
    local receipt_path="${receipt_dir}/release-${RELEASE_TAG}.json"

    log "Building immutable OVH & on-prem PHP-FPM image: ${php_image}"
    docker build \
        --network=host \
        --target production-php \
        -f "${SYSTEM_DIR}/docker/php/Dockerfile.production" \
        -t "${php_image}" \
        "${SYSTEM_DIR}"

    log "Building immutable OVH & on-prem Caddy web image: ${web_image}"
    docker build \
        --network=host \
        --target production-web \
        -f "${SYSTEM_DIR}/docker/php/Dockerfile.production" \
        -t "${web_image}" \
        "${SYSTEM_DIR}"

    log "Verifying hardened immutable image contents (zero .env, .git, or OMR READMEs)"
    docker run --rm --entrypoint sh "${php_image}" -c \
        "test ! -e /var/www/html/.env && test ! -e /var/www/html/.git && test -f /var/www/html/public/build/manifest.json"
    docker run --rm --entrypoint sh "${web_image}" -c \
        "test -f /var/www/html/public/build/manifest.json && test ! -e /var/www/html/public/omr-test-kit/README.md"

    local php_id web_id manifest_sha
    php_id="$(docker image inspect "${php_image}" --format '{{.Id}}')"
    web_id="$(docker image inspect "${web_image}" --format '{{.Id}}')"
    manifest_sha="$(docker run --rm --entrypoint sha256sum "${web_image}" /var/www/html/public/build/manifest.json | cut -d ' ' -f 1)"

    cat > "${receipt_path}" <<EOF
{
  "release_tag": "${RELEASE_TAG}",
  "git_sha": "${GIT_SHA}",
  "php_image": "${php_image}",
  "php_image_id": "${php_id}",
  "web_image": "${web_image}",
  "web_image_id": "${web_id}",
  "frontend_manifest_sha256": "${manifest_sha}"
}
EOF

    log "Immutable single release built for BOTH icat.ispsctagudin.online (OVH) and nexiam.dxtechph.online (on-prem):"
    cat "${receipt_path}"
}

export_tarball() {
    local receipt_dir="/tmp/nexiam-release-receipts"
    local receipt_path="${receipt_dir}/release-${RELEASE_TAG}.json"
    [ -f "${receipt_path}" ] || fail "Run './bin/ci-release.sh build' first for ${RELEASE_TAG}"

    local php_image web_image out_path
    php_image="${IMAGE_PREFIX}-php:${RELEASE_TAG}"
    web_image="${IMAGE_PREFIX}-web:${RELEASE_TAG}"
    out_path="${receipt_dir}/nexiam-release-${RELEASE_TAG}.tar.gz"

    log "Exporting paired PHP-FPM + Caddy archive: ${out_path}"
    docker save "${php_image}" "${web_image}" | gzip -1 > "${out_path}"
    sha256sum "${out_path}"
}

case "${MODE}" in
    ci)
        run_ci
        ;;
    build)
        build_images
        ;;
    export)
        export_tarball
        ;;
    *)
        fail "Unknown mode '${MODE}'. Use: ci | build | export"
        ;;
esac
