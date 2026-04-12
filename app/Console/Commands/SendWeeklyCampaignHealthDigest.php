<?php

namespace App\Console\Commands;

use App\Models\Campaign;
use App\Services\CampaignService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

class SendWeeklyCampaignHealthDigest extends Command
{
    protected $signature = 'campaigns:send-health-digest {--email= : Recipient email override}';

    protected $description = 'Send weekly campaign health digest with at-risk alerts.';

    public function handle(CampaignService $campaignService): int
    {
        $recipient = $this->option('email') ?: env('CAMPAIGN_DIGEST_EMAIL');
        if (!$recipient) {
            $this->warn('No CAMPAIGN_DIGEST_EMAIL configured. Skipping digest.');
            return self::SUCCESS;
        }

        $campaigns = Campaign::query()->latest()->limit(20)->get();
        if ($campaigns->isEmpty()) {
            $this->info('No campaigns found. Digest skipped.');
            return self::SUCCESS;
        }

        $lines = [];
        $lines[] = 'Weekly Campaign Health Digest';
        $lines[] = '=============================';
        $lines[] = '';

        foreach ($campaigns as $campaign) {
            $leads = $campaign->leads()->get();
            $analytics = $campaignService->getCampaignAnalytics($campaign, $leads);
            $totals = $analytics['totals'] ?? [];
            $alerts = $analytics['alerts'] ?? [];

            $lines[] = "- Campaign: {$campaign->name} (#{$campaign->id})";
            $lines[] = "  Sent: " . ($totals['sent'] ?? 0)
                . " | Open%: " . ($totals['open_rate'] ?? 0)
                . " | Click%: " . ($totals['click_rate'] ?? 0)
                . " | Bounce%: " . ($totals['bounce_rate'] ?? 0)
                . " | Unsub%: " . ($totals['unsubscribe_rate'] ?? 0);

            if (!empty($alerts)) {
                foreach ($alerts as $alert) {
                    $lines[] = "  ALERT [{$alert['level']}] {$alert['code']}: {$alert['message']}";
                }
            } else {
                $lines[] = '  ALERT: none';
            }
            $lines[] = '';
        }

        $body = implode("\n", $lines);
        Mail::raw($body, function ($message) use ($recipient) {
            $message->to($recipient)->subject('Weekly Campaign Health Digest');
        });

        $this->info("Campaign digest sent to {$recipient}");
        return self::SUCCESS;
    }
}

