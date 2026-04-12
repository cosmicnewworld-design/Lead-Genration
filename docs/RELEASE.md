# Release & migration discipline

Inspired by mature OSS projects: every deploy should be **planned**, **reversible**, and **observable**.

## Pre-release (staging first)

1. Merge to a release branch; run `php artisan test` + `php artisan app:preflight` on staging.
2. Run migrations on staging: `php artisan migrate` and tenant migrations as you use in production (`tenants:migrate` if applicable).
3. Smoke test: login, billing webhook test (if used), one lead import scrape, Ops Health page.

## Production deploy

1. **Backup** database (and files if you store uploads locally) before migrate.
2. Deploy code + run `php artisan migrate --force` (and tenant migrate) as per `deploy-prod.sh` / `deploy-prod.ps1`.
3. Post-deploy: scripts run `app:preflight` + `ops:scorecard` (see deploy scripts).
4. Watch logs for 15–30 minutes; check `/admin/ops-health`.

## Rollback strategy

- **Code:** redeploy previous image/commit; run `php artisan config:cache` etc. again.
- **Database:** avoid down migrations in production unless you have a tested restore from backup. Prefer **forward-fix** migrations for data issues.
- **Cache:** `php artisan config:clear` only if you need to roll back bad cached config (rare).

## Migration risk notes

- New tables: usually safe; verify foreign keys and tenant vs central DB if using Stancl.
- Column drops / renames: require **data backfill** or **multi-phase deploy** (add column → backfill → switch reads → remove old).
- Long-running migrations: run in maintenance window or use `Schema::table` with online-friendly patterns.

## Communication

- Record release time, owner, and “what changed” in your team channel.
- If `ops:scorecard --strict` fails in CI, do not promote to production until resolved or thresholds adjusted.
