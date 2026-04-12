<?php

namespace App\Http\Controllers;

use App\Models\Call;
use App\Models\TenantChannelCredential;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * Optional Twilio status webhook at POST /api/twilio/webhook (configure in Twilio console).
 * Click-to-call flow primarily uses {@see VoipController::status}.
 */
class TwilioWebhookController extends Controller
{
    public function handle(Request $request)
    {
        $payload = $request->all();
        $callSid = $payload['CallSid'] ?? null;
        $callStatus = $payload['CallStatus'] ?? null;

        if (! $callSid) {
            return response()->json(['error' => 'Missing CallSid'], 400);
        }

        $credential = $this->findTenantByTwilioPayload($payload);

        if (! $credential || ! $this->isValidTwilioSignature($request, $credential)) {
            Log::warning('Twilio webhook rejected', ['callSid' => $callSid]);

            return response('Forbidden', 403);
        }

        $call = Call::where('twilio_sid', $callSid)->first();
        if ($call) {
            $call->update([
                'status' => $callStatus ?: $call->status,
                'duration_seconds' => isset($payload['Duration']) && $payload['Duration'] !== ''
                    ? (int) $payload['Duration']
                    : $call->duration_seconds,
                'recording_url' => $payload['RecordingUrl'] ?? $call->recording_url,
            ]);
        }

        return response()->json(['status' => 'ok'], 200);
    }

    public function twiml(Request $request)
    {
        $xml = <<<'XML'
<?xml version="1.0" encoding="UTF-8"?>
<Response>
    <Say>Thank you for calling. Your message is important to us.</Say>
    <Record maxLength="60" />
    <Say>Thank you for your message. Goodbye.</Say>
    <Hangup />
</Response>
XML;

        return response($xml, 200)->header('Content-Type', 'text/xml');
    }

    protected function findTenantByTwilioPayload(array $payload): ?TenantChannelCredential
    {
        $toNumber = $payload['To'] ?? null;
        if ($toNumber) {
            $credential = TenantChannelCredential::where('twilio_from_number', $toNumber)->first();
            if ($credential && $credential->hasTwilio()) {
                return $credential;
            }
        }

        return null;
    }

    protected function isValidTwilioSignature(Request $request, TenantChannelCredential $credential): bool
    {
        $authToken = (string) ($credential->getTwilioAuthToken() ?? '');
        $twilioSignature = (string) $request->header('X-Twilio-Signature', '');

        if ($authToken === '' || $twilioSignature === '') {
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
