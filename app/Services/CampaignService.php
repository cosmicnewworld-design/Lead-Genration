<?php

namespace App\Services;

use App\Models\Campaign;
use App\Models\User;
use App\Repositories\CampaignRepository;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class CampaignService
{
    protected $campaignRepository;

    public function __construct(CampaignRepository $campaignRepository)
    {
        $this->campaignRepository = $campaignRepository;
    }

    public function getCampaigns()
    {
        return $this->campaignRepository->getCampaigns();
    }

    public function createCampaign(array $data): Campaign
    {
        return $this->campaignRepository->create($data);
    }

    public function updateCampaign(Campaign $campaign, array $data): bool
    {
        return $this->campaignRepository->update($campaign, $data);
    }

    public function deleteCampaign(Campaign $campaign): ?bool
    {
        return $this->campaignRepository->delete($campaign);
    }

    public function getCampaignDataForShow(Campaign $campaign, ?string $startDate = null, ?string $endDate = null): array
    {
        $leads = $this->campaignRepository->getLeadsForCampaign($campaign);
        $analytics = $this->getCampaignAnalytics($campaign, $leads, $startDate, $endDate);

        return [
            'campaign' => $campaign,
            'leads' => $leads,
            'analytics' => $analytics,
        ];
    }

    /**
     * Build campaign metrics and a basic 14-day trend series.
     */
    public function getCampaignAnalytics(Campaign $campaign, Collection $leads, ?string $startDate = null, ?string $endDate = null): array
    {
        $totalLeads = $leads->count();

        $sent = $leads->filter(fn ($lead) => ($lead->pivot->status ?? null) === 'sent')->count();
        $completed = $leads->filter(fn ($lead) => ($lead->pivot->status ?? null) === 'completed')->count();
        $skipped = $leads->filter(fn ($lead) => ($lead->pivot->status ?? null) === 'skipped')->count();
        $opened = $leads->filter(fn ($lead) => !empty($lead->pivot->opened_at))->count();
        $clicked = $leads->filter(fn ($lead) => !empty($lead->pivot->clicked_at))->count();
        $replied = $leads->filter(fn ($lead) => !empty($lead->pivot->replied_at))->count();

        $denominator = max(1, $sent);
        $openRate = round(($opened / $denominator) * 100, 2);
        $clickRate = round(($clicked / $denominator) * 100, 2);
        $replyRate = round(($replied / $denominator) * 100, 2);

        // Deliverability health metrics
        $bounced = $leads->filter(fn ($lead) => !empty($lead->bounced_at))->count();
        $unsubscribed = $leads->filter(fn ($lead) => !empty($lead->unsubscribed_at) || !empty($lead->do_not_contact))->count();
        $delivered = max(0, $sent - $bounced);
        $bounceRate = round(($bounced / $denominator) * 100, 2);
        $unsubscribeRate = round(($unsubscribed / $denominator) * 100, 2);

        // Funnel stage conversion
        $funnel = [
            ['stage' => 'sent', 'count' => $sent, 'rate_from_prev' => 100.0],
            ['stage' => 'opened', 'count' => $opened, 'rate_from_prev' => $sent > 0 ? round(($opened / $sent) * 100, 2) : 0.0],
            ['stage' => 'clicked', 'count' => $clicked, 'rate_from_prev' => $opened > 0 ? round(($clicked / $opened) * 100, 2) : 0.0],
            ['stage' => 'replied', 'count' => $replied, 'rate_from_prev' => $clicked > 0 ? round(($replied / $clicked) * 100, 2) : 0.0],
        ];

        // Rep-wise performance (using assigned_to_user_id on leads)
        $repGroups = $leads->groupBy(fn ($lead) => $lead->assigned_to_user_id ?: 'unassigned');
        $assignedIds = $repGroups->keys()
            ->filter(fn ($id) => $id !== 'unassigned')
            ->map(fn ($id) => (int) $id)
            ->values()
            ->all();

        $repNames = empty($assignedIds)
            ? []
            : User::query()->whereIn('id', $assignedIds)->pluck('name', 'id')->all();

        $repBreakdown = $repGroups->map(function (Collection $repLeads, $repId) use ($repNames) {
            $repSent = $repLeads->filter(fn ($lead) => ($lead->pivot->status ?? null) === 'sent')->count();
            $repOpened = $repLeads->filter(fn ($lead) => !empty($lead->pivot->opened_at))->count();
            $repClicked = $repLeads->filter(fn ($lead) => !empty($lead->pivot->clicked_at))->count();
            $repReplied = $repLeads->filter(fn ($lead) => !empty($lead->pivot->replied_at))->count();

            $repDenominator = max(1, $repSent);

            return [
                'rep_id' => $repId === 'unassigned' ? null : (int) $repId,
                'rep_name' => $repId === 'unassigned'
                    ? 'Unassigned'
                    : ($repNames[(int) $repId] ?? ('User #' . $repId)),
                'total_leads' => $repLeads->count(),
                'sent' => $repSent,
                'opened' => $repOpened,
                'clicked' => $repClicked,
                'replied' => $repReplied,
                'open_rate' => round(($repOpened / $repDenominator) * 100, 2),
                'click_rate' => round(($repClicked / $repDenominator) * 100, 2),
                'reply_rate' => round(($repReplied / $repDenominator) * 100, 2),
            ];
        })->values()->sortByDesc('sent')->values()->all();

        $start = $startDate ? Carbon::parse($startDate)->startOfDay() : Carbon::today()->subDays(13)->startOfDay();
        $end = $endDate ? Carbon::parse($endDate)->endOfDay() : Carbon::today()->endOfDay();
        if ($start->gt($end)) {
            [$start, $end] = [$end->copy()->startOfDay(), $start->copy()->endOfDay()];
        }

        // Keep charts readable and safe for UI rendering.
        $maxDays = 60;
        if ($start->diffInDays($end) > $maxDays) {
            $start = $end->copy()->subDays($maxDays)->startOfDay();
        }

        $periodDays = max(1, $start->diffInDays($end) + 1);
        $prevEnd = $start->copy()->subDay()->endOfDay();
        $prevStart = $prevEnd->copy()->subDays($periodDays - 1)->startOfDay();

        $days = collect();
        $cursor = $start->copy();
        while ($cursor->lte($end)) {
            $days->push($cursor->copy());
            $cursor->addDay();
        }

        $trend = $days->map(function (Carbon $day) use ($leads) {
            $processed = $leads->filter(function ($lead) use ($day) {
                $processedAt = $lead->pivot->processed_at ?? null;
                return $processedAt && Carbon::parse($processedAt)->isSameDay($day);
            })->count();

            $opens = $leads->filter(function ($lead) use ($day) {
                $openedAt = $lead->pivot->opened_at ?? null;
                return $openedAt && Carbon::parse($openedAt)->isSameDay($day);
            })->count();

            $clicks = $leads->filter(function ($lead) use ($day) {
                $clickedAt = $lead->pivot->clicked_at ?? null;
                return $clickedAt && Carbon::parse($clickedAt)->isSameDay($day);
            })->count();

            return [
                'date' => $day->format('Y-m-d'),
                'processed' => $processed,
                'opens' => $opens,
                'clicks' => $clicks,
            ];
        })->values()->all();

        // Benchmark delta vs previous equal-length period based on processed/open/click.
        $currentProcessed = $leads->filter(function ($lead) use ($start, $end) {
            $processedAt = $lead->pivot->processed_at ?? null;
            if (!$processedAt) {
                return false;
            }
            $dt = Carbon::parse($processedAt);
            return $dt->between($start, $end);
        })->count();

        $currentOpened = $leads->filter(function ($lead) use ($start, $end) {
            $openedAt = $lead->pivot->opened_at ?? null;
            if (!$openedAt) {
                return false;
            }
            $dt = Carbon::parse($openedAt);
            return $dt->between($start, $end);
        })->count();

        $currentClicked = $leads->filter(function ($lead) use ($start, $end) {
            $clickedAt = $lead->pivot->clicked_at ?? null;
            if (!$clickedAt) {
                return false;
            }
            $dt = Carbon::parse($clickedAt);
            return $dt->between($start, $end);
        })->count();

        $prevProcessed = $leads->filter(function ($lead) use ($prevStart, $prevEnd) {
            $processedAt = $lead->pivot->processed_at ?? null;
            if (!$processedAt) {
                return false;
            }
            $dt = Carbon::parse($processedAt);
            return $dt->between($prevStart, $prevEnd);
        })->count();

        $prevOpened = $leads->filter(function ($lead) use ($prevStart, $prevEnd) {
            $openedAt = $lead->pivot->opened_at ?? null;
            if (!$openedAt) {
                return false;
            }
            $dt = Carbon::parse($openedAt);
            return $dt->between($prevStart, $prevEnd);
        })->count();

        $prevClicked = $leads->filter(function ($lead) use ($prevStart, $prevEnd) {
            $clickedAt = $lead->pivot->clicked_at ?? null;
            if (!$clickedAt) {
                return false;
            }
            $dt = Carbon::parse($clickedAt);
            return $dt->between($prevStart, $prevEnd);
        })->count();

        $delta = fn (int $current, int $previous): float => $previous > 0
            ? round((($current - $previous) / $previous) * 100, 2)
            : ($current > 0 ? 100.0 : 0.0);

        $benchmarks = [
            'current' => [
                'processed' => $currentProcessed,
                'opens' => $currentOpened,
                'clicks' => $currentClicked,
            ],
            'previous' => [
                'processed' => $prevProcessed,
                'opens' => $prevOpened,
                'clicks' => $prevClicked,
            ],
            'delta_percent' => [
                'processed' => $delta($currentProcessed, $prevProcessed),
                'opens' => $delta($currentOpened, $prevOpened),
                'clicks' => $delta($currentClicked, $prevClicked),
            ],
            'previous_range' => [
                'start' => $prevStart->format('Y-m-d'),
                'end' => $prevEnd->format('Y-m-d'),
            ],
        ];

        $alerts = [];
        if ($bounceRate >= 5) {
            $alerts[] = [
                'level' => 'high',
                'code' => 'high_bounce_rate',
                'message' => "Bounce rate is {$bounceRate}%, which is above the 5% threshold.",
            ];
        }
        if ($unsubscribeRate >= 2) {
            $alerts[] = [
                'level' => 'medium',
                'code' => 'high_unsubscribe_rate',
                'message' => "Unsubscribe rate is {$unsubscribeRate}%, which is above the 2% threshold.",
            ];
        }
        if ($openRate < 10 && $sent >= 25) {
            $alerts[] = [
                'level' => 'medium',
                'code' => 'low_open_rate',
                'message' => "Open rate is {$openRate}% on {$sent} sends; consider subject/sender optimization.",
            ];
        }

        return [
            'totals' => [
                'total_leads' => $totalLeads,
                'sent' => $sent,
                'completed' => $completed,
                'skipped' => $skipped,
                'opened' => $opened,
                'clicked' => $clicked,
                'replied' => $replied,
                'open_rate' => $openRate,
                'click_rate' => $clickRate,
                'reply_rate' => $replyRate,
                'delivered' => $delivered,
                'bounced' => $bounced,
                'unsubscribed' => $unsubscribed,
                'bounce_rate' => $bounceRate,
                'unsubscribe_rate' => $unsubscribeRate,
            ],
            'trend_14d' => $trend,
            'funnel' => $funnel,
            'rep_breakdown' => $repBreakdown,
            'benchmarks' => $benchmarks,
            'alerts' => $alerts,
            'range' => [
                'start' => $start->format('Y-m-d'),
                'end' => $end->format('Y-m-d'),
            ],
        ];
    }
}
