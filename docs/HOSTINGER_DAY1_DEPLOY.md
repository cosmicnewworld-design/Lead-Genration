# Hostinger VPS Day-1 Deploy (Copy-Paste Runbook)

This runbook is for `waymakers.co.in` and `app.waymakers.co.in` with Docker deployment.
Goal: bring production online safely in one pass.

## 1) Required DNS setup

In your domain DNS panel:

- `A` record: `@` -> `YOUR_VPS_PUBLIC_IP`
- `A` record: `app` -> `YOUR_VPS_PUBLIC_IP`

Verify from your machine:

```bash
nslookup waymakers.co.in
nslookup app.waymakers.co.in
```

Both must resolve to your VPS IP.

## 2) VPS hardening + base setup (Ubuntu)

SSH into server:

```bash
ssh root@YOUR_VPS_PUBLIC_IP
```

Run:

```bash
apt update && apt upgrade -y
apt install -y ca-certificates curl gnupg lsb-release ufw fail2ban git
ufw allow OpenSSH
ufw allow 80/tcp
ufw allow 443/tcp
ufw --force enable
systemctl enable fail2ban --now
```

## 3) Install Docker + Compose plugin

```bash
install -m 0755 -d /etc/apt/keyrings
curl -fsSL https://download.docker.com/linux/ubuntu/gpg -o /etc/apt/keyrings/docker.asc
chmod a+r /etc/apt/keyrings/docker.asc
echo "deb [arch=$(dpkg --print-architecture) signed-by=/etc/apt/keyrings/docker.asc] https://download.docker.com/linux/ubuntu $(. /etc/os-release && echo $VERSION_CODENAME) stable" > /etc/apt/sources.list.d/docker.list
apt update
apt install -y docker-ce docker-ce-cli containerd.io docker-buildx-plugin docker-compose-plugin
systemctl enable docker --now
docker --version
docker compose version
```

## 4) Clone project and prepare env

```bash
mkdir -p /opt && cd /opt
git clone https://github.com/adarshmishrap111/lead-genration.git Lead-Genration
cd /opt/Lead-Genration
cp .env.production.example .env.production
```

For domain-preconfigured template:

```bash
cp .env.production.waymakers.template .env.production
```

Edit file:

```bash
nano .env.production
```

## 5) Minimum `.env.production` values (must set)

- `APP_ENV=production`
- `APP_DEBUG=false`
- `APP_URL=https://app.waymakers.co.in`
- `APP_KEY=base64:...` (real key)
- `DB_*` values with strong password
- `QUEUE_CONNECTION=database`
- `SESSION_DRIVER=redis`
- `CACHE_DRIVER=redis`
- `CAMPAIGN_DIGEST_EMAIL=your-email@domain.com`
- `ALERT_ESCALATION_MINUTES=240`
- `ALERT_ESCALATION_EMAIL=your-email@domain.com`

Optional now, can set later when ready:

- `TWILIO_ACCOUNT_SID`, `TWILIO_AUTH_TOKEN`, `TWILIO_FROM_NUMBER`, `TWILIO_WEBHOOK_TOKEN`
- `EMAIL_TRACKING_SECRET`
- `RESEND_WEBHOOK_SECRET`
- `ALERT_ESCALATION_SLACK_WEBHOOK`
- `ALERT_ESCALATION_WHATSAPP_TO`

If `APP_KEY` missing, generate quickly:

```bash
docker run --rm php:8.2-cli php -r "echo 'base64:'.base64_encode(random_bytes(32)).PHP_EOL;"
```

## 6) Deploy application (single command)

```bash
chmod +x deploy-prod.sh
./deploy-prod.sh
```

If successful, app should open on:

- `http://YOUR_VPS_PUBLIC_IP:8080`

## 7) Reverse proxy + SSL (recommended with Caddy)

Create Caddyfile:

```bash
cat > /opt/Lead-Genration/Caddyfile <<'EOF'
waymakers.co.in {
    encode gzip
    reverse_proxy 127.0.0.1:8080
}

app.waymakers.co.in {
    encode gzip
    reverse_proxy 127.0.0.1:8080
}
EOF
```

Run Caddy container:

```bash
docker run -d --name caddy --restart unless-stopped \
  -p 80:80 -p 443:443 \
  -v /opt/Lead-Genration/Caddyfile:/etc/caddy/Caddyfile \
  -v caddy_data:/data -v caddy_config:/config \
  caddy:2
```

## 8) Post-deploy verification checklist

Run health checks:

```bash
cd /opt/Lead-Genration
docker compose -f docker-compose.prod.yml ps
docker compose -f docker-compose.prod.yml logs --tail=80 app
docker compose -f docker-compose.prod.yml logs --tail=80 worker
docker compose -f docker-compose.prod.yml logs --tail=80 scheduler
```

Laravel checks:

```bash
docker compose -f docker-compose.prod.yml exec app php artisan app:preflight
docker compose -f docker-compose.prod.yml exec app php artisan ops:scorecard --json
docker compose -f docker-compose.prod.yml exec app php artisan queue:failed
```

Browser checks:

- `https://waymakers.co.in` loads
- `https://app.waymakers.co.in` loads login
- Login works
- Dashboard opens
- Campaign analytics opens

## 9) First-week operations commands

```bash
cd /opt/Lead-Genration
docker compose -f docker-compose.prod.yml logs -f worker
docker compose -f docker-compose.prod.yml logs -f scheduler
```

Manual runs (if needed):

```bash
docker compose -f docker-compose.prod.yml exec app php artisan campaigns:escalate-alerts
docker compose -f docker-compose.prod.yml exec app php artisan campaigns:send-health-digest --email=your-email@domain.com
```

## 10) Done criteria for Day-1

- DNS points correctly for both domains.
- HTTPS valid for both domains.
- App, worker, scheduler all up.
- Migrations applied.
- Preflight passes.
- Ops scorecard command runs.
- Login + dashboard + campaigns pages working.

