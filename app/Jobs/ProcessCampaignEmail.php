<?php

namespace App\Jobs;

use App\Models\CampaignRun;
use App\Models\CampaignStep;
use App\Models\Lead;
use App\Models\Tenant;
use App\Services\EmailIntegrationService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class ProcessCampaignEmail implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 5;

    public int $timeout = 120;

    public int $maxExceptions = 3;

    /**
     * @return list<int>
     */
    public function backoff(): array
    {
        return [60, 120, 300, 600];
    }

    public $tenant;
    public $campaignRun;
    public $lead;
    public $campaignStep;

    /**
     * Create a new job instance.
     */
    public function __construct(Tenant $tenant, CampaignRun $campaignRun, Lead $lead, CampaignStep $campaignStep)
    {
        $this->tenant = $tenant;
        $this->campaignRun = $campaignRun;
        $this->lead = $lead;
        $this->campaignStep = $campaignStep;
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        // Set the tenant for this job
        tenancy()->initialize($this->tenant);

        if (
            empty($this->lead->email) ||
            !filter_var($this->lead->email, FILTER_VALIDATE_EMAIL) ||
            $this->lead->do_not_contact ||
            $this->lead->unsubscribed_at ||
            $this->lead->bounced_at
        ) {
            $this->campaignRun->leads()->updateExistingPivot($this->lead->id, [
                'current_step_id' => $this->campaignStep->id,
                'status' => 'skipped',
                'processed_at' => now(),
            ]);
            return;
        }

        $campaign = $this->campaignRun->campaign()->with('senderEmail')->first();

        // 1) Send the email using the connected sender email provider.
        $senderEmail = $campaign?->senderEmail;
        if (!$senderEmail) {
            Log::warning('Campaign sender email not configured', [
                'tenant_id' => $this->tenant->id,
                'campaign_id' => $this->campaignRun->campaign_id,
            ]);
        } else {
            $emailService = app(EmailIntegrationService::class);

            $bodyHtml = (string) ($this->campaignStep->body ?? '');

            // Inject tracking pixel + click redirects when enabled.
            $trackingSecret = env('EMAIL_TRACKING_SECRET');
            if ($trackingSecret && ($campaign?->track_opens || $campaign?->track_clicks)) {
                $tenantId = $this->tenant->id;
                $campaignId = (int) ($this->campaignRun->campaign_id ?? $campaign?->id);
                $leadId = (int) ($this->lead->id);
                $stepId = (int) ($this->campaignStep->id);

                $makeToken = function (array $payload) use ($trackingSecret): string {
                    $payloadJson = json_encode($payload, JSON_UNESCAPED_SLASHES);
                    $sig = hash_hmac('sha256', $payloadJson, $trackingSecret);
                    $payloadB64 = rtrim(strtr(base64_encode($payloadJson), '+/', '-_'), '=');
                    return $payloadB64 . '.' . $sig;
                };

                if ($campaign?->track_opens) {
                    $openToken = $makeToken([
                        'event' => 'open',
                        'tenant_id' => $tenantId,
                        'campaign_id' => $campaignId,
                        'lead_id' => $leadId,
                        'campaign_step_id' => $stepId,
                        'ts' => now()->timestamp,
                    ]);
                    $openUrl = route('email.track.open', ['token' => $openToken], false);

                    $pixelHtml = '<img src="' . e($openUrl) . '" width="1" height="1" style="display:none" alt="" />';
                    $bodyHtml .= "\n" . $pixelHtml;
                }

                if ($campaign?->track_clicks) {
                    // Replace absolute http(s) links with tracking redirect links.
                    $bodyHtml = preg_replace_callback(
                        '/href=(["\'])(https?:\/\/[^"\']+)\1/i',
                        function ($m) use ($makeToken, $tenantId, $campaignId, $leadId, $stepId, $trackingSecret) {
                            $quote = $m[1];
                            $dest = $m[2];

                            // Avoid double-wrapping tracking endpoints
                            if (stripos($dest, '/email/track/click/') !== false) {
                                return $m[0];
                            }

                            $clickToken = $makeToken([
                                'event' => 'click',
                                'tenant_id' => $tenantId,
                                'campaign_id' => $campaignId,
                                'lead_id' => $leadId,
                                'campaign_step_id' => $stepId,
                                'dest' => $dest,
                                'ts' => now()->timestamp,
                            ]);

                            $trackedUrl = route('email.track.click', ['token' => $clickToken], false);
                            return 'href=' . $quote . $trackedUrl . $quote;
                        },
                        $bodyHtml
                    );
                }
            }

            $unsubscribeSecret = env('EMAIL_TRACKING_SECRET');
            if ($unsubscribeSecret) {
                $tenantId = $this->tenant->id;
                $campaignId = (int) ($this->campaignRun->campaign_id ?? $campaign?->id);
                $leadId = (int) ($this->lead->id);
                $stepId = (int) ($this->campaignStep->id);

                $unsubscribePayload = json_encode([
                    'event' => 'unsubscribe',
                    'tenant_id' => $tenantId,
                    'campaign_id' => $campaignId,
                    'lead_id' => $leadId,
                    'campaign_step_id' => $stepId,
                    'ts' => now()->timestamp,
                ], JSON_UNESCAPED_SLASHES);

                $unsubscribeSig = hash_hmac('sha256', $unsubscribePayload, $unsubscribeSecret);
                $unsubscribeB64 = rtrim(strtr(base64_encode($unsubscribePayload), '+/', '-_'), '=');
                $unsubscribeToken = $unsubscribeB64 . '.' . $unsubscribeSig;
                $unsubscribeUrl = route('email.track.unsubscribe', ['token' => $unsubscribeToken], false);

                if (str_contains($bodyHtml, '{{unsubscribe_url}}')) {
                    $bodyHtml = str_replace('{{unsubscribe_url}}', $unsubscribeUrl, $bodyHtml);
                } else {
                    $bodyHtml .= '<br><br><small style="color:#888">If you do not want further emails, unsubscribe here: '
                        . '<a href="' . e($unsubscribeUrl) . '">Unsubscribe</a></small>';
                }
            }

            $sent = $emailService->sendViaProvider(
                $senderEmail,
                $this->lead->email,
                $this->campaignStep->subject ?? $campaign?->name ?? 'Campaign Update',
                $bodyHtml,
                $campaign?->reply_to_email
            );

            if (!$sent) {
                Log::warning('Campaign email send failed', [
                    'tenant_id' => $this->tenant->id,
                    'lead_id' => $this->lead->id,
                    'campaign_step_id' => $this->campaignStep->id,
                ]);
                $this->lead->update(['last_email_status' => 'failed']);
            } else {
                $this->lead->update([
                    'last_email_status' => 'sent',
                    'last_contacted_at' => now(),
                    'status' => 'Contacted',
                ]);
            }
        }

        // 2. Update the pivot table to mark this step as processed
        $this->campaignRun->leads()->updateExistingPivot($this->lead->id, [
            'current_step_id' => $this->campaignStep->id,
            'status' => 'sent',
            'processed_at' => now(),
        ]);

        // 3. Find the next step
        $nextStep = CampaignStep::where('campaign_id', $this->campaignStep->campaign_id)
            ->where('tenant_id', $this->campaignStep->tenant_id)
            ->where('order', '>', $this->campaignStep->order)
            ->orderBy('order', 'asc')
            ->first();

        // 4. If there is a next step, dispatch a new job for it
        if ($nextStep) {
            $delay = Carbon::now()
                ->addDays($nextStep->delay_in_days ?? 0)
                ->addHours($nextStep->delay_in_hours ?? 0)
                ->addMinutes($nextStep->delay_in_minutes ?? 0);
            self::dispatch($this->tenant, $this->campaignRun, $this->lead, $nextStep)->delay($delay);
            // If the delay ends up negative (clock skew), delay(negative) can error.
            // dispatch above already handles a timestamp; keep as-is for simplicity.
        } else {
            // 5. If there are no more steps, mark the lead as completed in this campaign run
            $this->campaignRun->leads()->updateExistingPivot($this->lead->id, [
                'status' => 'completed',
            ]);

            // Optional: Check if all leads in the run are completed, and if so, mark the run as completed.
            $allLeadsCompleted = $this->campaignRun->leads()->wherePivot('status', '!=', 'completed')->count() === 0;
            if ($allLeadsCompleted) {
                $this->campaignRun->update(['status' => 'completed']);
            }
        }
    }

    public function backoff(): array
    {
        return [30, 120, 300, 900];
    }

    public function failed(\Throwable $exception): void
    {
        Log::error('ProcessCampaignEmail permanently failed', [
            'tenant_id' => $this->tenant->id ?? null,
            'campaign_run_id' => $this->campaignRun->id ?? null,
            'lead_id' => $this->lead->id ?? null,
            'campaign_step_id' => $this->campaignStep->id ?? null,
            'error' => $exception->getMessage(),
        ]);
    }
}
