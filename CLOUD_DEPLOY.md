# Cloud Deploy (Production Ready)

Yeh project production deployment ke liye Docker-based flow ke saath ready hai.
PHP/Composer/Node host machine par install karna zaruri nahi, sirf Docker chahiye.

## Fastest Path (VM + Docker)

### 1) Server prerequisites
- Docker Engine + Docker Compose plugin install karo
- Port `8080` allow karo
- Repo clone karo

### 2) Production env file banao
`.env.production.example` ko copy karke `.env.production` banao:

```bash
cp .env.production.example .env.production
```

Then required values update karo:
- `APP_URL`
- `APP_KEY` (real value)
- `DB_PASSWORD` (strong password)
- Billing keys as needed (Stripe/Razorpay)
- Twilio keys (click-to-call): `TWILIO_ACCOUNT_SID`, `TWILIO_AUTH_TOKEN`, `TWILIO_FROM_NUMBER`, `TWILIO_WEBHOOK_TOKEN`
- Email sending:
  - `send_email` automation Resend ke through karega (connected emails UI me Resend API key add hota hai)
  - Welcome/weekly digest type mails Laravel mail config ke through ja sakte hain (agar SMTP set nahi hai to configure karein)

`APP_KEY` generate karne ke options:
- Existing server/app key use karo, ya
- local PHP machine se `php artisan key:generate --show` run karo, ya
- Docker container me temporary generate karke paste karo

### 3) One-command deployment
Linux/macOS:

```bash
chmod +x deploy-prod.sh
./deploy-prod.sh
```

Windows PowerShell:

```powershell
.\deploy-prod.ps1
```

Ye commands automatically:
1. `.env.production` -> `.env` copy karte hain
2. `docker-compose.prod.yml` se containers build/start karte hain
3. migrations run karte hain
4. Laravel caches warm karte hain

App URL:
- `https://waymakers.co.in` (best: reverse proxy ke through port 80/443)
- For testing (without reverse proxy): `http://SERVER_IP:8080`

## Files used in production flow
- `docker-compose.prod.yml`
- `deploy-prod.sh`
- `deploy-prod.ps1`
- `.env.production.example`
- `docs/HOSTINGER_DAY1_DEPLOY.md` (copy-paste Day-1 runbook)

## Post-deploy recommendations
- Reverse proxy (Nginx/Caddy/Cloudflare) ke through HTTPS enable karo
- Queue worker + scheduler alag process/container me run karo
- Backups for PostgreSQL and `.env.production`

## Hostinger quick start

If you are deploying on Hostinger VPS, follow:

- `docs/HOSTINGER_DAY1_DEPLOY.md`

This includes exact commands for:
- VPS hardening
- Docker install
- DNS checks for `waymakers.co.in` and `app.waymakers.co.in`
- SSL via Caddy
- post-deploy validation checklist

