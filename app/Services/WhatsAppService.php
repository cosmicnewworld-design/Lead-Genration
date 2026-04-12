<?php

namespace App\Services;

use App\Models\TenantChannelCredential;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WhatsAppService
{
    /**
     * Use tenant BYOK WhatsApp credentials when configured; otherwise global config (.env).
     */
    public function sendTextForTenant(string|int $tenantId, string $to, string $message): bool
    {
        $cred = TenantChannelCredential::forTenant((string) $tenantId);
        if ($cred && $cred->hasWhatsApp()) {
            return $this->sendText(
                $to,
                $message,
                $cred->whatsapp_access_token,
                $cred->whatsapp_phone_number_id
            );
        }

        return $this->sendText($to, $message);
    }

    /**
     * @param  string|null  $accessToken  Tenant-specific token, or null to use config (.env)
     * @param  string|null  $phoneNumberId  Tenant-specific Cloud API phone_number_id, or null for config
     */
    public function sendText(string $to, string $message, ?string $accessToken = null, ?string $phoneNumberId = null): bool
    {
        $token = $accessToken ?: config('services.whatsapp.token');
        $phoneNumberId = $phoneNumberId ?: config('services.whatsapp.phone_number_id');

        if (! $token || ! $phoneNumberId) {
            Log::warning('WhatsAppService: token or phone_number_id not configured');
            return false;
        }

        $response = Http::withToken($token)->post(
            "https://graph.facebook.com/v18.0/{$phoneNumberId}/messages",
            [
                'messaging_product' => 'whatsapp',
                'to' => $to,
                'type' => 'text',
                'text' => [
                    'body' => $message,
                ],
            ]
        );

        if (!$response->successful()) {
            Log::error('WhatsApp send failed', [
                'status' => $response->status(),
                'body' => $response->body(),
            ]);
            return false;
        }

        return true;
    }
}

