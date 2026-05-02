# Srijan Engine — Go-Live Acceptance Checklist

**Hindi:** Ye list production launch se pehle verify karne ke liye hai — pehle staging par sab tick karo, phir production par dubara. Har item ke saath owner/ date likhna accha hai.

Is checklist ko **staging** pe pehle complete karo, phir **production** pe repeat karo. Har item ko tick karte waqt owner aur date likhna best practice hai.

---

## 1. Toolchain & Environment

- [ ] PHP version project requirement ke saath match (e.g. 8.2+ / 8.3)
- [ ] Composer installed aur `composer install --no-dev` (prod) ya `composer install` (staging) successful
- [ ] Node + npm available (agar frontend build prod me chahiye)
- [ ] `.env` production values set (copy from `.env.production.example` jahan available ho)
- [ ] `APP_KEY` set (`php artisan key:generate` agar blank ho)
- [ ] `APP_ENV=production`, `APP_DEBUG=false` production par
- [ ] `APP_URL` correct HTTPS URL

---

## 2. Database & Migrations

- [ ] Database create + credentials verify
- [ ] `php artisan migrate --force` successful (production)
- [ ] `backup:run` command tested and backup files verified
- [ ] `backup:restore` command tested with a sample backup file
- [ ] Backup strategy defined (daily automated backup + restore test once)
- [ ] Optional: seed only on non-prod; production par seed policy clear

---

## 3. Preflight & Health

- [ ] `php artisan app:preflight` pass (Stripe/Twilio/WhatsApp/Places jahan use ho)
- [ ] `php artisan queue:health-check` acceptable failed job count
- [ ] Admin: `/admin/ops-health` open karke metrics + failed jobs review

---

## 4. Queue, Scheduler, Workers

- [ ] `QUEUE_CONNECTION` production ke liye set (recommended: `redis` ya managed queue; `database` bhi chal sakta hai with worker)
- [ ] Queue worker process running (Supervisor / systemd / Docker)
- [ ] Cron: `* * * * * php artisan schedule:run` har minute
- [ ] Verify scheduled jobs: digest, queue health, ops metrics report (as per `app/Console/Kernel.php`)

---

## 5. Billing & Subscription (Stripe)

- [ ] Stripe keys live mode (production) correct
- [ ] Webhook endpoint Stripe dashboard me registered: `POST /stripe/webhook`
- [ ] `STRIPE_WEBHOOK_SECRET` match karta ho
- [ ] Test: subscribe → cancel → resume flow (staging/live test mode jahan possible)
- [ ] Middleware `subscription.active` se CRM routes block ho rahe hain expired users ke liye (expected behavior confirm)

---

## 6. Integrations

### Email (connected accounts / campaigns)

- [ ] At least one connected sender working
- [ ] Test campaign email send + tracking (agar open/click enable ho)

### Twilio (VoIP)

- [ ] `TWILIO_*` env set
- [ ] Twilio webhook URLs publicly reachable + signature validation (test call optional)

### WhatsApp

- [ ] Cloud API token + phone number id
- [ ] `WHATSAPP_VERIFY_TOKEN` Meta console se match
- [ ] `WHATSAPP_APP_SECRET` set (signature validation on)
- [ ] `WHATSAPP_DEFAULT_TENANT_ID` sahi tenant par point kare

### Google Places / Scraping

- [ ] `GOOGLE_PLACES_API_KEY` valid + billing enabled (Google Cloud)
- [ ] Test scrape job queue + lead create

---

## 7. API & Security

- [ ] `php artisan route:list` — expected API v1 routes present
- [ ] Sanctum tokens / API auth flow test
- [ ] Tenant webhook `POST /api/v1/webhooks/{tenant}` — secret header/query test
- [ ] Rate limiting / abuse basics review (public endpoints)

---

## 8. Frontend & Assets

- [ ] `npm ci` + `npm run build` successful (agar Vite build prod me use ho)
- [ ] Public landing / marketing: `prewue.html` ya future Blade route — decision clear

---

## 9. Tests & CI

- [ ] `php artisan test` green (local/CI)
- [ ] GitHub Actions (ya CI) green on main branch
- [ ] Smoke test after deploy: login → leads → filters → billing page

---

## 10. Observability & Incidents

- [ ] Application logs centralized (file / cloud logging)
- [ ] Error tracking (Sentry etc.) configured and validated
- [ ] `SENTRY_LARAVEL_DSN` set in production env
- [ ] On-call / owner contact for production incidents
- [ ] Rollback plan: previous release tag + DB migration rollback policy

---

## 11. Legal & Product

- [ ] Privacy policy + terms (public site par) — business requirement ke hisaab se
- [ ] Data retention / GDPR-style requests — policy decide

---

## Final Sign-off

| Role        | Name | Date | Approved |
|------------|------|------|----------|
| Developer  |      |      | [ ]      |
| Ops / DevOps |    |      | [ ]      |
| Product Owner |   |      | [ ]      |

**Production go-live tabhi jab staging par yahi checklist pass ho chuki ho.**
