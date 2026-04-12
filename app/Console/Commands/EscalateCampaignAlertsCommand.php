<?php

namespace App\Console\Commands;

use App\Models\Campaign;
use App\Models\CampaignAlertAcknowledgement;
use App\Models\CampaignAlertEvent;
use App\Models\User;
use App\Services\CampaignService;
use App\Services\WhatsAppService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;

class EscalateCampaignAlertsCommand extends Command
{
    protected $signature = 'campaigns:escalate-alerts {--minutes= : Escalation SLA in minutes}';

    protected $description = 'Escalate unacknowledged campaign alerts based on SLA.';

    public function handle(CampaignService $campaignService, WhatsAppService $whatsAppService): int
    {
        $slaMinutes = (int) ($this->option('minutes') ?: env('ALERT_ESCALATION_MINUTES', 240));
        $fallbackEmail = env('ALERT_ESCALATION_EMAIL') ?: env('CAMPAIGN_DIGEST_EMAIL');
        $slackWebhook = env('ALERT_ESCALATION_SLACK_WEBHOOK');
        $whatsAppTo = env('ALERT_ESCALATION_WHATSAPP_TO');
        $now = now();
        $threshold = $now->copy()->subMinutes(max(5, $slaMinutes));

        $campaigns = Campaign::query()->latest()->limit(50)->get();
        if ($campaigns->isEmpty()) {
            $this->info('No campaigns found.');
            return self::SUCCESS;
        }

        $escalatedCount = 0;
        foreach ($campaigns as $campaign) {
            $analytics = $campaignService->getCampaignAnalytics($campaign, $campaign->leads()->get());
            $alerts = $analytics['alerts'] ?? [];
            foreach ($alerts as $alert) {
                $code = $alert['code'] ?? '';
                if ($code === '') {
                    continue;
                }

                $state = CampaignAlertAcknowledgement::updateOrCreate(
                    [
                        'tenant_id' => $campaign->tenant_id,
                        'campaign_id' => $campaign->id,
                        'alert_code' => $code,
                    ],
                    [
                        'alert_level' => $alert['level'] ?? null,
                        'status' => 'open',
                        'last_seen_at' => $now,
                    ]
                );

                if (in_array($state->status, ['acknowledged', 'resolved'], true)) {
                    continue;
                }

                $alreadyNotifiedRecently = $state->last_notified_at && $state->last_notified_at->gt($threshold);
                if ($alreadyNotifiedRecently) {
                    continue;
                }

                $createdOrSeenAt = $state->last_seen_at ?: $state->created_at;
                if (!$createdOrSeenAt || $createdOrSeenAt->gt($threshold)) {
                    continue;
                }

                $recipient = null;
                if ($state->owner_user_id) {
                    $recipient = User::query()
                        ->where('id', $state->owner_user_id)
                        ->where('tenant_id', $campaign->tenant_id)
                        ->value('email');
                }
                if (!$recipient) {
                    $recipient = $fallbackEmail;
                }
                if (!$recipient) {
                    continue;
                }

                $subject = "Escalated Campaign Alert: {$campaign->name} ({$code})";
                $body = implode("\n", [
                    'Campaign alert SLA breached.',
                    "Campaign: {$campaign->name} (#{$campaign->id})",
                    'Alert: ' . ($alert['message'] ?? $code),
                    'Level: ' . ($alert['level'] ?? 'unknown'),
                    "SLA: {$slaMinutes} minutes",
                    'Time: ' . $now->toDateTimeString(),
                ]);

                Mail::raw($body, function ($message) use ($recipient, $subject) {
                    $message->to($recipient)->subject($subject);
                });
                if (!empty($slackWebhook)) {
                    Http::timeout(10)->post($slackWebhook, [
                        'text' => $subject . "\n" . $body,
                    ]);
                }
                if (! empty($whatsAppTo)) {
                    $whatsAppService->sendTextForTenant(
                        $campaign->tenant_id,
                        $whatsAppTo,
                        $subject.' | '.($alert['message'] ?? $code)
                    );
                }

                $state->update([
                    'status' => 'escalated',
                    'escalated_at' => $now,
                    'last_notified_at' => $now,
                ]);
                CampaignAlertEvent::create([
                    'tenant_id' => $campaign->tenant_id,
                    'campaign_id' => $campaign->id,
                    'alert_code' => $code,
                    'user_id' => null,
                    'event_type' => 'escalated',
                ]);

                $escalatedCount++;
            }
        }

        $this->info("Escalation check complete. Escalated {$escalatedCount} alerts.");
        return self::SUCCESS;
    }
}

