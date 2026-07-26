# Laravel Marketing & Sales Automation Platform

This is a full-stack web application built with the Laravel framework. It's designed to be a powerful, yet easy-to-use platform for managing marketing campaigns, leads, and sales pipelines.

## Getting Started

### 1. Installation

*   **Dependencies:** The project uses Composer for PHP dependencies and NPM for frontend assets. Make sure you have both installed.
*   **Environment:**
    1.  Copy the `.env.example` file to a new file named `.env`.
    2.  Run `php artisan key:generate` to generate a unique application key.
*   **Database:**
    1.  The project is configured to use SQLite by default. A `database/database.sqlite` file will be automatically created.
    2.  Run `php artisan migrate` to create all the necessary database tables.
*   **Serve:**
    1.  Run `npm install` to install frontend dependencies.
    2.  Run `npm run dev` to start the Vite development server.
    3.  In a separate terminal, run `php artisan serve` to start the Laravel development server.

### 1.1 Preflight Check (Recommended)

Before staging/production deploy, run:

```bash
php artisan app:preflight
```

This validates critical configuration keys for app, database, billing, calling, WhatsApp, and scraping integrations.

### 1.1.1 Error Monitoring

The project supports Sentry error monitoring. To enable it, set the following environment variables in production:

```bash
SENTRY_LARAVEL_DSN=https://examplePublicKey@o0.ingest.sentry.io/0
SENTRY_ENVIRONMENT=production
SENTRY_RELEASE=your-app-version
SENTRY_TRACES_SAMPLE_RATE=0.1
SENTRY_ENABLE_LOGS=true
```

Once configured, application errors and queue failures will be captured if the package is installed and `LOG_CHANNEL` includes `sentry`.

### 1.2 Production Support Commands

The project includes several operational commands to support deployment and compliance:

```bash
php artisan queue:health-check --threshold=25
php artisan ops:metrics-report
php artisan ops:scorecard
php artisan backup:run
    php artisan backup:restore {filename}
    php artisan data:export {tenant} {user}
    php artisan reports:attribution --tenant={tenant_id}
    ```

    - `backup:run` exports tenant data to JSON files under `storage/app/backups/`.
    - `backup:restore` restores leads from a saved backup JSON file.
#### Campaigns Management

*   You can create, view, edit, and delete marketing campaigns.
*   Navigate to the "Campaigns" section from the main dashboard to manage your campaigns.

### 3. How to Add a New Feature (Example: "Tasks")

1.  **Create a Model & Migration:**
    ```bash
    php artisan make:model Task -m
    ```
2.  **Define the Schema:** In the newly created migration file (in `database/migrations`), define the columns for your `tasks` table (e.g., `title`, `description`, `due_date`).
3.  **Run the Migration:**
    ```bash
    php artisan migrate
    ```
4.  **Create a Controller:**
    ```bash
    php artisan make:controller TaskController --resource
    ```
5.  **Define Routes:** In `routes/web.php`, add a new resource route:
    ```php
    Route::resource('tasks', TaskController::class);
    ```
6.  **Create Views:** Create the necessary Blade views (e.g., `index.blade.php`, `create.blade.php`, `edit.blade.php`) in the `resources/views/tasks` directory.
7.  **Add Navigation Link:** Add a link to the `navigation.blade.php` file to access the new "Tasks" section.

## Troubleshooting

*   **"Command Hangs" Issue:** If `php artisan` commands are not responding, it's likely a database connection issue. Double-check your `.env` file for the correct database credentials.
*   **404 Errors:** If you're getting 404 errors, make sure the routes are defined correctly in `routes/web.php` and that the corresponding controller methods and views exist.

## Production Deployment (Docker)

1. Copy `.env.production.example` to `.env.production` and set real values (`APP_KEY`, `APP_URL`, DB creds).
2. Run:
   - Linux/macOS: `./deploy-prod.sh`
   - Windows: `.\deploy-prod.ps1`
3. Open `http://SERVER_IP:8080`

Detailed guide: `CLOUD_DEPLOY.md`
Hostinger Day-1 copy-paste runbook: `docs/HOSTINGER_DAY1_DEPLOY.md`
Waymakers preset env template: `.env.production.waymakers.template`

Deploy scripts run **`app:preflight`** (must pass) and **`ops:scorecard`** (informational) after caches.

## API notes

- `POST /api/track` (lead activity) requires **Sanctum authentication** and only accepts `lead_id` for leads in the **same tenant** as the token user.
- Configure **`RESEND_WEBHOOK_SECRET`** before using Resend webhooks; unsigned/misconfigured endpoints are rejected.

## Operations discipline (runbooks & releases)

- **Full product audit + phased roadmap (April 2026):** [`docs/PRODUCT_AUDIT_AND_ROADMAP.md`](docs/PRODUCT_AUDIT_AND_ROADMAP.md)
- **Runbook (incidents / queue / webhooks / imports):** [`docs/RUNBOOK.md`](docs/RUNBOOK.md)
- **Release & migration / rollback:** [`docs/RELEASE.md`](docs/RELEASE.md)
- **Weekly scorecard (scheduled):** `php artisan ops:scorecard` — also `ops:scorecard --json` for logs, `ops:scorecard --strict` to fail CI when alerts fire.
- **Hourly metrics:** `php artisan ops:metrics-report` (includes import summary when `lead_import_runs` exists).

## Lead Source Import (Google Places + Yelp)

The scraper/import pipeline now supports multiple lead sources with adaptive rate-limit handling and admin retry workflows.

### Environment variables

Add these keys in `.env`:

```bash
GOOGLE_PLACES_API_KEY=your_google_places_api_key
YELP_API_KEY=your_yelp_api_key
YELP_BASE_URL=https://api.yelp.com/v3
```

### Run database updates

```bash
php artisan migrate
```

This includes lead import run tracking and retry lineage support.

### Scraper UI usage

1. Open `Scraper` page in app.
2. Select source:
   - `Google Places`
   - `Yelp` (requires location)
3. Enter query and submit.
4. Job runs in background queue and creates/updates leads.

### Admin Ops Health

Open `Admin > Ops Health` to monitor:

- webhook health
- queue failed jobs
- lead import run totals/success rate
- source-wise status breakdown
- top failure reasons
- recent import runs with retry action

### Retry failed/completed imports

From `Admin > Ops Health`, click `Retry` for a completed/failed run.  
This dispatches a new job with same source/query/location and links it to parent run for audit tracking.

### Recommended validation commands (later run)

```bash
php artisan app:preflight
php artisan ops:scorecard
php artisan test --filter=SourceImportFeatureTest
php artisan test --filter=AdminLeadImportRetryTest
php artisan test
```
