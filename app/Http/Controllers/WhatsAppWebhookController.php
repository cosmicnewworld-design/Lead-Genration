<?php

namespace App\Http\Controllers;

use App\Models\Lead;
use App\Models\TenantChannelCredential;
use App\Services\WhatsAppService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class WhatsAppWebhookController extends Controller
{
    /**
     * Verification endpoint for WhatsApp Cloud API webhook setup.
     */
    public function verify(Request $request)
    {
        $mode = $request->query('hub_mode') ?? $request->query('hub.mode');
        $token = $request->query('hub_verify_token') ?? $request->query('hub.verify_token');
        $challenge = $request->query('hub_challenge') ?? $request->query('hub.challenge');

        if ($mode === 'subscribe' && $token && $this->hubVerifyTokenIsValid((string) $token)) {
            return response($challenge, 200);
        }

        return response('Forbidden', 403);
    }

    /**
     * Handle incoming WhatsApp messages.
     */
    public function handle(Request $request, WhatsAppService $whatsAppService)
    {
        $payload = $request->all();
        $phoneNumberId = data_get($payload, 'entry.0.changes.0.value.metadata.phone_number_id');

        $credential = $phoneNumberId
            ? TenantChannelCredential::where('whatsapp_phone_number_id', (string) $phoneNumberId)->first()
            : null;

        if (! $this->isValidWhatsAppSignature($request, $credential)) {
            return response()->json(['status' => 'forbidden'], 403);
        }

        Log::info('WhatsApp webhook received', ['payload' => $payload]);

        $entry = $payload['entry'][0] ?? null;
        $changes = $entry['changes'][0] ?? null;
        $value = $changes['value'] ?? null;
        $messages = $value['messages'][0] ?? null;

        if (! $messages || ($messages['type'] ?? '') !== 'text') {
            return response()->json(['status' => 'ignored'], 200);
        }

        $from = $messages['from'] ?? null;
        if (! $from) {
            return response()->json(['status' => 'ignored'], 200);
        }

        $replyText = "Thanks for your message! Our team will get back to you shortly.";

        if ($credential && $credential->hasWhatsApp()) {
            $tenantId = (string) $credential->tenant_id;

            Lead::updateOrCreate(
                [
                    'tenant_id' => $tenantId,
                    'phone' => $from,
                ],
                [
                    'name' => $from,
                    'status' => 'New',
                    'source' => 'whatsapp',
                ]
            );

            $whatsAppService->sendText(
                $from,
                $replyText,
                $credential->whatsapp_access_token,
                $credential->whatsapp_phone_number_id
            );

            return response()->json(['status' => 'ok'], 200);
        }

        $defaultTenantId = config('services.whatsapp.default_tenant_id');
        if ($defaultTenantId && config('services.whatsapp.token') && config('services.whatsapp.phone_number_id')) {
            $tenantId = (string) $defaultTenantId;

            Lead::updateOrCreate(
                [
                    'tenant_id' => $tenantId,
                    'phone' => $from,
                ],
                [
                    'name' => $from,
                    'status' => 'New',
                    'source' => 'whatsapp',
                ]
            );

            $whatsAppService->sendText($from, $replyText);

            return response()->json(['status' => 'ok'], 200);
        }

        Log::warning('WhatsAppWebhookController: no tenant credentials and no global WhatsApp config');

        return response()->json(['status' => 'no-tenant'], 200);
    }

    private function hubVerifyTokenIsValid(string $token): bool
    {
        $global = (string) config('services.whatsapp.verify_token', '');
        if ($global !== '' && hash_equals($global, $token)) {
            return true;
        }

        return TenantChannelCredential::where('whatsapp_verify_token', $token)->exists();
    }

    private function isValidWhatsAppSignature(Request $request, ?TenantChannelCredential $credential): bool
    {
        $appSecret = (string) ($credential?->whatsapp_app_secret ?: config('services.whatsapp.app_secret', ''));

        if ($appSecret === '') {
            Log::warning('WhatsApp webhook signature validation is skipped because no app secret is configured (tenant or WHATSAPP_APP_SECRET).');

            return true;
        }

        $header = (string) $request->header('X-Hub-Signature-256', '');
        if ($header === '' || ! str_starts_with($header, 'sha256=')) {
            Log::warning('WhatsApp webhook rejected due to missing signature header.');

            return false;
        }

        $provided = substr($header, 7);
        $expected = hash_hmac('sha256', $request->getContent(), $appSecret);

        return hash_equals($expected, $provided);
    }
}
