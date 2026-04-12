<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class TwilioService
{
    public function initiateCall(string $accountSid, string $authToken, string $fromNumber, string $toNumber, string $twimlUrl, string $statusCallbackUrl): string
    {
        $url = "https://api.twilio.com/2010-04-01/Accounts/{$accountSid}/Calls.json";

        $payload = [
            'To' => $toNumber,
            'From' => $fromNumber,
            'Url' => $twimlUrl,
            'StatusCallback' => $statusCallbackUrl,
            'StatusCallbackEvent' => 'initiated ringing answered completed',
            'StatusCallbackMethod' => 'POST',
        ];

        $response = Http::withBasicAuth($accountSid, $authToken)
            ->asForm()
            ->acceptJson()
            ->post($url, $payload);

        if (!$response->successful()) {
            Log::error('Twilio call initiation failed', [
                'status' => $response->status(),
                'body' => $response->body(),
            ]);

            throw new \RuntimeException('Twilio call initiation failed');
        }

        $data = $response->json();

        $sid = $data['sid'] ?? null;
        if (!$sid) {
            throw new \RuntimeException('Twilio did not return Call SID');
        }

        return (string) $sid;
    }
}

