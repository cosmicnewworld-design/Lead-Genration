# Operations Runbook (SOP)

Short procedures for on-call / ops. Aligns with Admin **Ops Health** (`/admin/ops-health`) and Artisan commands.

## When queue looks stuck (jobs not processing)

1. Confirm worker process is running (Supervisor / systemd / Docker `queue:work` or Horizon).
2. Run: `php artisan queue:health-check --threshold=25`
3. If `failed_jobs` is high, open **Recent Failed Jobs** on Ops Health and read exception snippets.
4. Fix root cause (config, API keys, rate limits), then retry failed jobs if your process allows (`php artisan queue:retry all` — use with care in production).
5. Re-run: `php artisan ops:scorecard` to confirm alerts cleared.

## When Stripe or API webhooks spike errors

1. Open Ops Health → **Webhook Metrics** (counts in cache since deploy).
2. Verify endpoint URLs and secrets: `STRIPE_WEBHOOK_SECRET`, API signing for `v1/webhooks`.
3. Check application logs around the same time window for 4xx/5xx.
4. After fix, redeploy or clear cache only if documented; prefer fixing config + replaying events from provider dashboard if needed.

## When lead imports fail or success rate drops

1. Ops Health → **Import failures by source** + **Top failure messages**.
2. Verify keys: `GOOGLE_PLACES_API_KEY`, `YELP_API_KEY`, quotas, and billing on provider consoles.
3. Check **Recent Lead Import Runs** — use **Retry** only for `failed` / `completed` rows as intended.
4. Run: `php artisan ops:scorecard --strict` in CI or staging to fail builds when thresholds breach (optional).

## Escalation data to collect

- Output of `php artisan ops:scorecard --json`
- Output of `php artisan app:preflight`
- Last 20 lines of queue worker logs + failed job exception (first occurrence)
