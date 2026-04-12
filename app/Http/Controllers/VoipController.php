<?php

namespace App\Http\Controllers;

use App\Models\Call;
use App\Models\Lead;
use App\Models\TenantChannelCredential;
use App\Services\TwilioService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class VoipController extends Controller
{
    public function clickToCall(Lead $lead, TwilioService $twilioService): RedirectResponse
    {
        $this->authorize('view', $lead);

        $toNumber = $lead->phone;
        if (empty($toNumber)) {
            return back()->with('error', 'Lead phone number is missing.');
        }

        $config = $this->twilioConfigForTenant((string) $lead->tenant_id);
        if ($config === null) {
            return back()->with('error', 'Twilio not configured. Add your keys under Settings → Twilio & WhatsApp, or set TWILIO_* in server .env.');
        }

        $webhookToken = env('TWILIO_WEBHOOK_TOKEN', '');

        $baseUrl = rtrim(request()->getSchemeAndHttpHost(), '/');

        $call = Call::create([
            'tenant_id' => $lead->tenant_id,
            'lead_id' => $lead->id,
            'provider' => 'twilio',
            'to' => $toNumber,
            'from' => $config['from'],
            'status' => 'queued',
        ]);

        $twimlUrl = "{$baseUrl}/twilio/twiml/{$call->id}";
        $statusCallbackUrl = "{$baseUrl}/twilio/status/{$call->id}";

        if ($webhookToken !== '') {
            $twimlUrl .= '?token='.urlencode($webhookToken);
            $statusCallbackUrl .= '?token='.urlencode($webhookToken);
        }

        try {
            $twilioSid = $twilioService->initiateCall(
                $config['account_sid'],
                $config['auth_token'],
                $config['from'],
                $toNumber,
                $twimlUrl,
                $statusCallbackUrl
            );

            $call->update([
                'twilio_sid' => $twilioSid,
                'status' => 'initiated',
            ]);
        } catch (\Throwable $e) {
            Log::error('Twilio click-to-call failed', [
                'lead_id' => $lead->id,
                'error' => $e->getMessage(),
            ]);

            $call->update(['status' => 'failed']);

            return back()->with('error', 'Failed to initiate call. Check server logs.');
        }

        return back()->with('success', 'Call initiated. Tracking will update when Twilio sends callbacks.');
    }

    public function twiml(Request $request, Call $call): Response
    {
        if (! $this->isValidTwilioWebhook($request, $call)) {
            return response('Forbidden', 403);
        }

        $expectedToken = env('TWILIO_WEBHOOK_TOKEN', '');
        $providedToken = $request->query('token', '');

        if ($expectedToken !== '' && ! hash_equals((string) $expectedToken, (string) $providedToken)) {
            return response('Forbidden', 403);
        }

        $to = $call->to;

        $twiml = '<?xml version="1.0" encoding="UTF-8"?>'
            .'<Response>'
            .'<Dial record="record-from-answer">'
            ."<Number>{$to}</Number>"
            .'</Dial>'
            .'</Response>';

        return response($twiml, 200)->header('Content-Type', 'text/xml');
    }

    public function status(Request $request, Call $call): Response
    {
        if (! $this->isValidTwilioWebhook($request, $call)) {
            return response('Forbidden', 403);
        }

        $expectedToken = env('TWILIO_WEBHOOK_TOKEN', '');
        $providedToken = $request->query('token', '');

        if ($expectedToken !== '' && ! hash_equals((string) $expectedToken, (string) $providedToken)) {
            return response('Forbidden', 403);
        }

        $callSid = $request->input('CallSid');
        $callStatus = $request->input('CallStatus');
        $duration = $request->input('Duration');
        $recordingUrl = $request->input('RecordingUrl');

        $call->update([
            'twilio_sid' => $callSid ?: $call->twilio_sid,
            'status' => $callStatus ?: $call->status,
            'duration_seconds' => $duration !== null && $duration !== '' ? (int) $duration : $call->duration_seconds,
            'recording_url' => $recordingUrl ?: $call->recording_url,
        ]);

        return response('OK', 200);
    }

    /**
     * @return array{account_sid: string, auth_token: string, from: string}|null
     */
    private function twilioConfigForTenant(string $tenantId): ?array
    {
        $c = TenantChannelCredential::forTenant($tenantId);
        if ($c && $c->hasTwilio()) {
            return [
                'account_sid' => $c->twilio_account_sid,
                'auth_token' => $c->twilio_auth_token,
                'from' => $c->twilio_from_number,
            ];
        }

        $accountSid = env('TWILIO_ACCOUNT_SID');
        $authToken = env('TWILIO_AUTH_TOKEN');
        $fromNumber = env('TWILIO_FROM_NUMBER');
        if ($accountSid && $authToken && $fromNumber) {
            return [
                'account_sid' => $accountSid,
                'auth_token' => $authToken,
                'from' => $fromNumber,
            ];
        }

        return null;
    }

    private function twilioAuthTokenForCall(Call $call): string
    {
        $c = TenantChannelCredential::forTenant((string) $call->tenant_id);
        if ($c && $c->twilio_auth_token) {
            return $c->twilio_auth_token;
        }

        return (string) env('TWILIO_AUTH_TOKEN', '');
    }

    private function isValidTwilioWebhook(Request $request, Call $call): bool
    {
        $authToken = $this->twilioAuthTokenForCall($call);
        $twilioSignature = (string) $request->header('X-Twilio-Signature', '');

        if ($authToken === '' || $twilioSignature === '') {
            Log::warning('Twilio webhook rejected due to missing auth token or signature header.');

            return false;
        }

        $url = $request->fullUrl();
        $params = $request->all();
        ksort($params);

        $data = $url;
        foreach ($params as $key => $value) {
            if (is_array($value)) {
                continue;
            }
            $data .= $key.$value;
        }

        $expected = base64_encode(hash_hmac('sha1', $data, $authToken, true));

        return hash_equals($expected, $twilioSignature);
    }
}
