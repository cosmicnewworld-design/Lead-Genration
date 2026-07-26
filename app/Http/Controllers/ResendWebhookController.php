<?php

namespace App\Http\Controllers;

use App\Models\Lead;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class ResendWebhookController extends Controller
{
    public function handle(Request $request): \Illuminate\Http\JsonResponse
    {
        $secret = env('RESEND_WEBHOOK_SECRET');
        if (! is_string($secret) || trim($secret) === '') {
            Log::warning('Resend webhook rejected: RESEND_WEBHOOK_SECRET not configured');

            return response()->json(['ok' => false, 'message' => 'Webhook not configured'], 503);
        }

        $provided = $request->header('X-Webhook-Secret') ?? $request->query('secret');

        if (! hash_equals($secret, (string) $provided)) {
            return response()->json(['ok' => false, 'message' => 'Unauthorized'], 401);
        }

        $payload = $request->all();

        $eventType = (string) ($payload['type'] ?? $payload['event'] ?? '');
        $data = $payload['data'] ?? $payload;

        // Best effort extraction (Resend payload variants may differ by integration setup)
        $to = $data['to'] ?? $data['recipient'] ?? null;
        $tenantId = $data['tenant_id'] ?? null;

        if (is_array($to)) {
            $to = $to[0] ?? null;
        }

        if (!$to) {
            return response()->json(['ok' => true, 'message' => 'No recipient'], 200);
        }

        // If tenant_id wasn't provided, fallback to first matching lead across tenants.
        $leadQuery = Lead::where('email', $to);
        if ($tenantId) {
            $leadQuery->where('tenant_id', $tenantId);
        }

        $lead = $leadQuery->first();
        if (!$lead) {
            return response()->json(['ok' => true, 'message' => 'Lead not found'], 200);
        }

        $eventLower = strtolower($eventType);

        if (str_contains($eventLower, 'bounce') || str_contains($eventLower, 'complaint')) {
            $lead->update([
                'do_not_contact' => true,
                'bounced_at' => now(),
                'last_email_status' => 'bounced',
                'status' => 'Bounced',
            ]);
        } elseif (str_contains($eventLower, 'unsubscribe')) {
            $lead->update([
                'do_not_contact' => true,
                'unsubscribed_at' => now(),
                'last_email_status' => 'unsubscribed',
                'status' => 'Unsubscribed',
            ]);
        } elseif (str_contains($eventLower, 'delivered') || str_contains($eventLower, 'sent')) {
            $lead->update([
                'last_email_status' => 'delivered',
                'last_contacted_at' => now(),
            ]);
        } else {
            Log::info('Resend webhook ignored event', ['type' => $eventType]);
        }

        return response()->json(['ok' => true], 200);
    }
}

