# 🚀 Setup Instructions - Lead Generation SaaS

## Current Status ✅

```
✅ Node.js 24.14.1 - Ready
✅ npm - Ready  
✅ Composer.phar - Downloaded (D:\Lead-Genration\composer.phar)
✅ .env file - Ready
✅ Docker Desktop - Installed but needs config
```

---

## Choose Your Path: 1 of 3

## PATH 1: Manual PHP Install (RECOMMENDED - 10 minutes)

### Step 1: Download PHP 8.2 (Portable Version)
1. Go to: https://windows.php.net/downloads/releases/
2. Download: **php-8.2.20-nts-Win32-vs17-x64.zip** (~26 MB)
3. Extract to: `C:\php`

### Step 2: Configure PHP
1. Copy `php.ini-development` to `php.ini` in the `C:\php` folder
2. Add `C:\php` to Windows PATH:
   - Press `Win + X` → System Properties
   - Click "Environment Variables"  
   - Under "User variables" → Click "Path" → Edit
   - Click "New" → Add: `C:\php`
   - Click OK, OK, OK
   - **Close and reopen PowerShell**

### Step 3: Verify & Setup Project
```powershell
php -v  # Should show PHP 8.2.20

cd D:\Lead-Genration

# Use composer.phar via PHP
php composer.phar install

# Generate APP_KEY
php artisan key:generate

# Run migrations
php artisan migrate

# Start development server
php artisan serve &
npm run dev
```

---

## PATH 2: Docker (RECOMMENDED IF YOU HAVE GOOD INTERNET - 5 minutes)

### Step 1: Start Docker Desktop
- Open start menu → Search "Docker"
- Click "Docker Desktop" 
- Wait 30-60 seconds for it to fully start
- You should see whale icon in taskbar

### Step 2: Run Project
```powershell
cd D:\Lead-Genration
docker-compose up -d
```

That's it! Server will be at `http://localhost:8000`

Docker commands:
```powershell
docker-compose down          # Stop containers
docker-compose logs -f       # View logs
docker-compose ps            # See running containers
```

---

## PATH 3: Online Deploy (NO SETUP NEEDED - Deploy Direct)

Deploy to a free tier service (they provide everything):

**Option A: Railway.app** (Easiest)
```bash
npm install -g @railway/cli
railway login
railway init
railway up
```

**Option B: Heroku**
```bash
heroku create your-app-name
git push heroku main
```

---

## Preferred Path Summary:

| Path | Difficulty | Time | Requirements |
|------|-----------|------|--------------|
| PATH 1 (Manual PHP) | 🟢 Easy | 10 min | Download + PATH |
| PATH 2 (Docker) | 🟡 Medium | 5 min | Docker running smoothly |
| PATH 3 (Cloud Deploy) | 🟢 Easy | 2 min | Free account |

---

## Quick Troubleshooting

**Problem: `php: not found` after PATH update**
→ Close and reopen PowerShell completely

**Problem: Docker won't start**
→ Ensure Windows is fully updated: `Settings → Update & Security → Check for updates`

**Problem: composer.phar not found**
→ Make sure you're in `D:\Lead-Genration` directory

---

## After Setup: Important Commands

```powershell
# Check app health
php artisan app:preflight

# See all failing jobs
php artisan queue:health-check

# View full metrics
php artisan ops:scorecard

# Run tests
php artisan test
```

---

**Which path you want? I'll help set it up!** 🎯
