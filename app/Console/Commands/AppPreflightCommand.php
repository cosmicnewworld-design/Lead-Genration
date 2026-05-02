<?php

namespace App\Console\Commands;

use App\Models\TenantChannelCredential;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AppPreflightCommand extends Command
{
    protected $signature = 'app:preflight {--minimal : Only core app + database (for local dev without integrations)}';

    protected $description = 'Validate critical app configuration before deploy';

    public function handle(): int
    {
        $this->line('Running preflight checks...');

        if ($this->option('minimal')) {
            return $this->runMinimalChecks();
        }

        return $this->runFullChecks();
    }

    private function runMinimalChecks(): int
    {
        $checks = [
            'APP_KEY' => (string) config('app.key'),
            'APP_URL' => (string) config('app.url'),
            'DB_CONNECTION' => (string) config('database.default'),
        ];

        $missing = $this->reportMissing($checks);
        if (! empty($missing)) {
            $this->error('Preflight (--minimal) failed: fix missing values above.');
            return self::FAILURE;
        }

        try {
            DB::connection()->getPdo();
            $this->info('OK: database connection');
        } catch (\Throwable $e) {
            $this->error('Database connection failed: '.$e->getMessage());

            return self::FAILURE;
        }

        $this->newLine();
        $this->info('Preflight (--minimal) passed.');

        return self::SUCCESS;
    }

    private function runFullChecks(): int
    {
        $checks = [
            'APP_KEY' => (string) config('app.key'),
            'APP_URL' => (string) config('app.url'),
            'DB_CONNECTION' => (string) config('database.default'),
        ];

        if ($this->usesStripeBilling()) {
            $checks['STRIPE_KEY'] = (string) config('cashier.key');
            $checks['STRIPE_SECRET'] = (string) config('cashier.secret');
        }

        if ($this->twilioIntegrationSatisfied()) {
            $checks['TWILIO_ACCOUNT_SID'] = '1';
            $checks['TWILIO_AUTH_TOKEN'] = '1';
            $checks['TWILIO_FROM_NUMBER'] = '1';
        } else {
            $checks['TWILIO_ACCOUNT_SID'] = (string) env('TWILIO_ACCOUNT_SID', '');
            $checks['TWILIO_AUTH_TOKEN'] = (string) env('TWILIO_AUTH_TOKEN', '');
            $checks['TWILIO_FROM_NUMBER'] = (string) env('TWILIO_FROM_NUMBER', '');
        }

        if ($this->whatsAppIntegrationSatisfied()) {
            $checks['WHATSAPP_TOKEN'] = '1';
            $checks['WHATSAPP_PHONE_NUMBER_ID'] = '1';
            $checks['WHATSAPP_VERIFY_TOKEN'] = '1';
        } else {
            $checks['WHATSAPP_TOKEN'] = (string) config('services.whatsapp.token', '');
            $checks['WHATSAPP_PHONE_NUMBER_ID'] = (string) config('services.whatsapp.phone_number_id', '');
            $checks['WHATSAPP_VERIFY_TOKEN'] = (string) config('services.whatsapp.verify_token', '');
        }

        $checks['GOOGLE_PLACES_API_KEY'] = (string) config('services.google.places_key', '');

        $missing = $this->reportMissing($checks);
        if (! empty($missing)) {
            $this->newLine();
            $this->error('Preflight failed. Configure missing values or use --minimal for dev-only checks.');
            return self::FAILURE;
        }

        if (config('app.env') === 'production' && ! env('SENTRY_LARAVEL_DSN', env('SENTRY_DSN'))) {
            $this->warn('Sentry DSN is not configured for production. Set SENTRY_LARAVEL_DSN to enable error monitoring.');
        }

        $this->newLine();
        $this->info('Preflight passed. Configuration looks ready.');
        return self::SUCCESS;
    }

    /**
     * @param  array<string, string>  $checks
     * @return list<string>
     */
    private function reportMissing(array $checks): array
    {
        $missing = [];
        foreach ($checks as $key => $value) {
            if (trim($value) === '') {
                $missing[] = $key;
                $this->error("Missing: {$key}");
            } else {
                $this->info("OK: {$key}");
            }
        }

        return $missing;
    }

    private function usesStripeBilling(): bool
    {
        $key = (string) config('cashier.key');
        $secret = (string) config('cashier.secret');

        return trim($key) !== '' || trim($secret) !== '';
    }

    private function tenantChannelCredentialsTableExists(): bool
    {
        try {
            return Schema::hasTable('tenant_channel_credentials');
        } catch (\Throwable) {
            return false;
        }
    }

    private function twilioIntegrationSatisfied(): bool
    {
        if (trim((string) env('TWILIO_ACCOUNT_SID', '')) !== ''
            && trim((string) env('TWILIO_AUTH_TOKEN', '')) !== ''
            && trim((string) env('TWILIO_FROM_NUMBER', '')) !== '') {
            return true;
        }

        if (! $this->tenantChannelCredentialsTableExists()) {
            return false;
        }

        return TenantChannelCredential::query()
            ->whereNotNull('twilio_account_sid')
            ->whereNotNull('twilio_auth_token')
            ->whereNotNull('twilio_from_number')
            ->exists();
    }

    private function whatsAppIntegrationSatisfied(): bool
    {
        if (trim((string) config('services.whatsapp.token', '')) !== ''
            && trim((string) config('services.whatsapp.phone_number_id', '')) !== ''
            && trim((string) config('services.whatsapp.verify_token', '')) !== '') {
            return true;
        }

        if (! $this->tenantChannelCredentialsTableExists()) {
            return false;
        }

        return TenantChannelCredential::query()
            ->whereNotNull('whatsapp_access_token')
            ->whereNotNull('whatsapp_phone_number_id')
            ->whereNotNull('whatsapp_verify_token')
            ->exists();
    }
}
