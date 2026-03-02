<?php

namespace App\Http\Controllers;

use App\Models\Lead;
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

        if ($mode === 'subscribe' && $token === config('services.whatsapp.verify_token')) {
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

        Log::info('WhatsApp webhook received', ['payload' => $payload]);

        $entry = $payload['entry'][0] ?? null;
        $changes = $entry['changes'][0] ?? null;
        $value = $changes['value'] ?? null;
        $messages = $value['messages'][0] ?? null;

        if (!$messages || ($messages['type'] ?? '') !== 'text') {
            return response()->json(['status' => 'ignored'], 200);
        }

        $from = $messages['from'] ?? null; // WhatsApp phone number (including country code)
        $body = $messages['text']['body'] ?? '';

        if (!$from) {
            return response()->json(['status' => 'ignored'], 200);
        }

        $tenantId = (int) (config('services.whatsapp.default_tenant_id') ?? 0);
        if ($tenantId <= 0) {
            Log::warning('WhatsAppWebhookController: default_tenant_id not configured');
            return response()->json(['status' => 'no-tenant'], 200);
        }

        $lead = Lead::updateOrCreate(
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

        $replyText = "Thanks for your message! Our team will get back to you shortly.";

        $whatsAppService->sendText($from, $replyText);

        return response()->json(['status' => 'ok'], 200);
    }
}

