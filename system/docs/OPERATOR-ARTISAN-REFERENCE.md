# NEXIAM Operator & Pilot Artisan Command Reference

Run commands inside the production PHP container:

```bash
# On OVH / Production:
docker compose -f compose.production.yaml exec php-fpm php artisan <command>

# On On-Premise:
docker compose -f compose.onprem.yaml exec php-fpm php artisan <command>
```

---

## 1. Pilot Cleanup & Admissions Maintenance

### Remove a Fake / Test Applicant Submission (`admissions:purge-applicant`)
Always runs as a **non-destructive dry-run** unless `--apply` is passed. Deletes the matched `AdmissionAttempt`, dependent rows (documents, exam/consultation assignments, inquiries, threads, clearances, results), matching `notification_deliveries`, matching `audit_events`, private storage files, and orphaned applicant-only portal accounts (`staff` user accounts are never deleted).

```bash
# Step 1: Preview what will be removed (safe dry-run, matches reference code, attempt ID, or email)
php artisan admissions:purge-applicant APP-2026-XXXX
php artisan admissions:purge-applicant fake.tester@example.com --cycle=AY-2026-1

# Step 2: Permanently purge once the preview looks right
php artisan admissions:purge-applicant APP-2026-XXXX --apply --force
```

### Opening-Alert Subscriptions
- `php artisan admission:reconcile-opening-alerts` — Reconcile queued opening-alert notices when an intake window opens (scheduled every minute).
- `php artisan admission:purge-opening-alerts` — Apply retention/erasure policy to expired opening-alert subscriptions (scheduled daily).

---

## 2. Scheduling, Examination & OMR Maintenance

- `php artisan sessions:auto-close --grace=15` — Close past exam sessions once the grace window passes (scheduled every 15 minutes).
- `php artisan exams:recover-post-submit-auto-assign --limit=100` — Recover any missed auto-assignment to open-for-reservation exam sessions (scheduled every minute).
- `php artisan exams:report-seating-modes` — Inspect exam session seating modes across active cycles.
- `php artisan exams:backfill-seating-modes` — Backfill legacy session seating modes if migrating historical fixtures.
- `php artisan omr:recover-stale-runs` — Recover stalled OMR processing runs (scheduled every minute).
- `php artisan omr:prune-camera-frames --limit=100` — Prune temporary camera capture frames (scheduled every 5 minutes).
- `php artisan documents:maintain --limit=50` — Run background document lifecycle maintenance (scheduled every 5 minutes when enabled).
- `php artisan result-sheet:prune` — Prune stale result-sheet print job artifacts (scheduled daily).
- `php artisan storage:prune-staged-bundles` — Prune expired staged import/upload bundles.

---

## 3. Notifications & Personnel Bootstrap

- `php artisan notifications:recover-deliveries --limit=100` — Re-dispatch stalled email/notification deliveries (scheduled every minute).
- `php artisan notifications:send-exam-reminders --window=72h|24h|2h|1h` — Trigger reminder window pass manually if recovering from an outage.
- `php artisan staffing:bootstrap-first-hr <manifest> [--apply --confirm-digest=<sha256>]` — Preview or apply first-HR account bootstrap / audited activation recovery on a clean PostgreSQL environment.
- `php artisan foundation:sync-capabilities` — Re-sync role/capability catalog permissions (`CapabilityCatalogSeeder` runs automatically during deploy).
- `php artisan quota-grants:reconcile` — Reconcile Registrar quota governance grants.

---

## 4. Danger Zone (Do NOT Run on Active Pilot / Production Databases)

- `php artisan foundation:reset --force` — Drops and re-seeds the **entire** database (`migrate:fresh --seed`) and wipes `storage/app/private`. Only for empty/staging rebuilds, never on a configured pilot database.
- `php artisan foundation:scaffold-ground-zero` — One-time initial setup scaffolding onto a fresh First-HR PostgreSQL database (defaults to dry-run without `--apply`).
