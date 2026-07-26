<?php

namespace App\Http\Controllers;

use App\Models\Campaign;
use App\Models\Lead;
use App\Models\Tenant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class EmailTrackingController extends Controller
{
    private function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    private function base64UrlDecode(string $data): string
    {
        $b64 = strtr($data, '-_', '+/');
        $pad = strlen($b64) % 4;
        if ($pad) {
            $b64 .= str_repeat('=', 4 - $pad);
        }
        $decoded = base64_decode($b64, true);
        return $decoded === false ? '' : $decoded;
    }

    private function verifyToken(string $token): ?array
    {
        $secret = env('EMAIL_TRACKING_SECRET');
        if (!$secret) {
            return null;
        }

        $parts = explode('.', $token, 2);
        if (count($parts) !== 2) {
            return null;
        }

        [$payloadB64, $sig] = $parts;
        $payloadJson = $this->base64UrlDecode($payloadB64);
        if (!$payloadJson) {
            return null;
        }

        $expectedSig = hash_hmac('sha256', $payloadJson, $secret);
        if (!hash_equals($expectedSig, $sig)) {
            return null;
        }

        $payload = json_decode($payloadJson, true);
        if (!is_array($payload)) {
            return null;
        }

        return $payload;
    }

    public function open(string $token): \Illuminate\Http\Response
    {
        $payload = $this->verifyToken($token);
        if (!$payload || ($payload['event'] ?? null) !== 'open') {
            abort(403);
        }

        $tenant = Tenant::find($payload['tenant_id'] ?? null);
        if (!$tenant) {
            abort(404);
        }

        tenancy()->initialize($tenant);

        $campaignId = $payload['campaign_id'] ?? null;
        $leadId = $payload['lead_id'] ?? null;
        $stepId = $payload['campaign_step_id'] ?? null;

        if ($campaignId && $leadId) {
            $campaign = Campaign::find($campaignId);
            if ($campaign) {
                $campaign->leads()->updateExistingPivot($leadId, [
                    'opened_at' => now(),
                    'current_step_id' => $stepId,
                ]);
            }
        }

        // 1x1 transparent GIF
        $gif = 'R0lGODlhAQABAAD/ACwAAAAAAQABAAACADs=';
        return response(base64_decode($gif))
            ->header('Content-Type', 'image/gif')
            ->header('Cache-Control', 'no-cache, no-store, must-revalidate')
            ->header('Pragma', 'no-cache')
            ->header('Expires', '0');
    }

    public function click(string $token): \Illuminate\Http\Response
    {
        $payload = $this->verifyToken($token);
        if (!$payload || ($payload['event'] ?? null) !== 'click') {
            abort(403);
        }

        $tenant = Tenant::find($payload['tenant_id'] ?? null);
        if (!$tenant) {
            abort(404);
        }

        tenancy()->initialize($tenant);

        $campaignId = $payload['campaign_id'] ?? null;
        $leadId = $payload['lead_id'] ?? null;
        $stepId = $payload['campaign_step_id'] ?? null;
        $dest = $payload['dest'] ?? '';

        if ($campaignId && $leadId) {
            $campaign = Campaign::find($campaignId);
            if ($campaign) {
                $campaign->leads()->updateExistingPivot($leadId, [
                    'clicked_at' => now(),
                    'current_step_id' => $stepId,
                ]);
            }
        }

        // Basic safety: only redirect http/https.
        if (!is_string($dest) || !preg_match('#^https?://#i', $dest)) {
            return response('Invalid redirect', 400);
        }

        return redirect()->away($dest);
    }

    public function unsubscribe(string $token): \Illuminate\Http\Response
    {
        $payload = $this->verifyToken($token);
        if (!$payload || ($payload['event'] ?? null) !== 'unsubscribe') {
            abort(403);
        }

        $tenant = Tenant::find($payload['tenant_id'] ?? null);
        if (!$tenant) {
            abort(404);
        }

        tenancy()->initialize($tenant);

        $leadId = $payload['lead_id'] ?? null;
        $lead = $leadId ? Lead::find($leadId) : null;

        if ($lead) {
            $lead->update([
                'do_not_contact' => true,
                'unsubscribed_at' => now(),
                'last_email_status' => 'unsubscribed',
                'status' => 'Unsubscribed',
            ]);
        }

        $html = '<!doctype html><html><head><meta charset="utf-8"><title>Unsubscribed</title></head><body style="font-family:Arial,sans-serif;padding:24px;">'
            . '<h2>You have been unsubscribed</h2>'
            . '<p>You will no longer receive campaign emails from this workspace.</p>'
            . '</body></html>';

        return response($html, 200)->header('Content-Type', 'text/html; charset=utf-8');
    }
}

