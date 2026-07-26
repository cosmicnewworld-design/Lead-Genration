<?php

namespace App\Http\Controllers;

use App\Models\Campaign;
use App\Models\CampaignAlertAcknowledgement;
use App\Models\Lead;
use App\Models\User;
use App\Services\CampaignService;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class DashboardController extends Controller
{
    public function index()
    {
        // The BelongsToTenant trait will automatically scope these queries

        $totalLeads = Lead::count();
        $hotLeadsCount = Lead::where('status', 'Hot')->count();

        // 1. Lead Acquisition Trend (Last 30 days)
        $leadTrend = Lead::select(DB::raw('DATE(created_at) as date'), DB::raw('count(*) as count'))
            ->where('created_at', ' >=', Carbon::now()->subDays(30))
            ->groupBy('date')
            ->orderBy('date', 'ASC')
            ->get()
            ->pluck('count', 'date');

        // Fill in missing dates with 0 counts for a continuous chart
        $trendData = [];
        for ($i = 29; $i >= 0; $i--) {
            $date = Carbon::now()->subDays($i)->format('Y-m-d');
            $trendData[$date] = $leadTrend->get($date, 0);
        }

        // 2. Lead Status Distribution
        $statusDistribution = Lead::select('status', DB::raw('count(*) as count'))
            ->groupBy('status')
            ->pluck('count', 'status');

        // 3. Top Lead Sources
        $topSources = Lead::select('source', DB::raw('count(*) as count'))
            ->groupBy('source')
            ->orderBy('count', 'DESC')
            ->limit(5) // Get top 5 sources
            ->pluck('count', 'source');

        // 4. At-risk campaigns widget (high bounce/unsub or low open rate).
        $campaignService = app(CampaignService::class);
        $recentCampaigns = Campaign::query()
            ->latest()
            ->limit(12)
            ->get();

        $atRiskCampaigns = $recentCampaigns
            ->map(function (Campaign $campaign) use ($campaignService) {
                $leads = $campaign->leads()->get();
                $analytics = $campaignService->getCampaignAnalytics($campaign, $leads);
                $alerts = $analytics['alerts'] ?? [];
                if (empty($alerts)) {
                    return null;
                }

                $ackedCodes = CampaignAlertAcknowledgement::query()
                    ->where('tenant_id', $campaign->tenant_id)
                    ->where('campaign_id', $campaign->id)
                    ->get()
                    ->keyBy('alert_code');

                $pendingAlerts = collect($alerts)->filter(function (array $alert) use ($ackedCodes) {
                    $state = $ackedCodes->get($alert['code'] ?? '');
                    if (!$state) {
                        return true;
                    }

                    return !in_array($state->status, ['acknowledged', 'resolved'], true);
                })->values()->all();

                return [
                    'campaign_id' => $campaign->id,
                    'campaign_name' => $campaign->name,
                    'totals' => $analytics['totals'] ?? [],
                    'alerts' => $alerts,
                    'pending_alerts' => $pendingAlerts,
                ];
            })
            ->filter()
            ->values()
            ->take(5);

        $weekStart = now()->startOfWeek()->format('Y-m-d');
        $weekEnd = now()->endOfWeek()->format('Y-m-d');
        $previousWeekStart = now()->subWeek()->startOfWeek()->format('Y-m-d');
        $previousWeekEnd = now()->subWeek()->endOfWeek()->format('Y-m-d');

        $weekly = [
            'processed_current' => 0,
            'processed_previous' => 0,
            'opens_current' => 0,
            'opens_previous' => 0,
            'clicks_current' => 0,
            'clicks_previous' => 0,
        ];

        $repTotals = [];
        foreach ($recentCampaigns as $campaign) {
            $current = $campaignService->getCampaignAnalytics($campaign, $campaign->leads()->get(), $weekStart, $weekEnd);
            $previous = $campaignService->getCampaignAnalytics($campaign, $campaign->leads()->get(), $previousWeekStart, $previousWeekEnd);

            $weekly['processed_current'] += (int) ($current['totals']['sent'] ?? 0);
            $weekly['processed_previous'] += (int) ($previous['totals']['sent'] ?? 0);
            $weekly['opens_current'] += (int) ($current['totals']['opened'] ?? 0);
            $weekly['opens_previous'] += (int) ($previous['totals']['opened'] ?? 0);
            $weekly['clicks_current'] += (int) ($current['totals']['clicked'] ?? 0);
            $weekly['clicks_previous'] += (int) ($previous['totals']['clicked'] ?? 0);

            foreach (($current['rep_breakdown'] ?? []) as $rep) {
                $repKey = (string) ($rep['rep_name'] ?? 'Unassigned');
                if (!isset($repTotals[$repKey])) {
                    $repTotals[$repKey] = [
                        'rep_name' => $repKey,
                        'sent' => 0,
                        'opened' => 0,
                        'clicked' => 0,
                        'replied' => 0,
                    ];
                }

                $repTotals[$repKey]['sent'] += (int) ($rep['sent'] ?? 0);
                $repTotals[$repKey]['opened'] += (int) ($rep['opened'] ?? 0);
                $repTotals[$repKey]['clicked'] += (int) ($rep['clicked'] ?? 0);
                $repTotals[$repKey]['replied'] += (int) ($rep['replied'] ?? 0);
            }
        }

        $weekly['processed_delta_percent'] = $this->deltaPercent($weekly['processed_current'], $weekly['processed_previous']);
        $weekly['opens_delta_percent'] = $this->deltaPercent($weekly['opens_current'], $weekly['opens_previous']);
        $weekly['clicks_delta_percent'] = $this->deltaPercent($weekly['clicks_current'], $weekly['clicks_previous']);

        $repLeaderboard = collect($repTotals)
            ->map(function (array $rep) {
                $sent = max(1, (int) $rep['sent']);
                $rep['open_rate'] = round(((int) $rep['opened'] / $sent) * 100, 2);
                $rep['click_rate'] = round(((int) $rep['clicked'] / $sent) * 100, 2);
                $rep['reply_rate'] = round(((int) $rep['replied'] / $sent) * 100, 2);
                return $rep;
            })
            ->sortByDesc('reply_rate')
            ->take(5)
            ->values();

        $scorecardWindowDays = (int) request()->query('alert_window_days', 30);
        $scorecardWindowDays = max(7, min(90, $scorecardWindowDays));
        $tenantId = (int) auth()->user()->tenant_id;
        $alerts = CampaignAlertAcknowledgement::query()
            ->where('tenant_id', $tenantId)
            ->where('created_at', '>=', now()->subDays($scorecardWindowDays))
            ->get();

        $ackMinutes = $alerts
            ->filter(fn ($a) => !empty($a->acknowledged_at) && !empty($a->created_at))
            ->map(fn ($a) => (int) $a->created_at->diffInMinutes($a->acknowledged_at))
            ->values();
        $resolveMinutes = $alerts
            ->filter(fn ($a) => !empty($a->resolved_at) && !empty($a->created_at))
            ->map(fn ($a) => (int) $a->created_at->diffInMinutes($a->resolved_at))
            ->values();

        $totalAlerts = $alerts->count();
        $escalatedCount = $alerts->filter(fn ($a) => !empty($a->escalated_at) || $a->status === 'escalated')->count();
        $unresolved = $alerts->filter(fn ($a) => $a->status !== 'resolved');
        $agingBuckets = [
            'lt_4h' => 0,
            'h4_24' => 0,
            'h24_72' => 0,
            'gt_72h' => 0,
        ];
        foreach ($unresolved as $alert) {
            $ageHours = (int) $alert->created_at->diffInHours(now());
            if ($ageHours < 4) {
                $agingBuckets['lt_4h']++;
            } elseif ($ageHours < 24) {
                $agingBuckets['h4_24']++;
            } elseif ($ageHours < 72) {
                $agingBuckets['h24_72']++;
            } else {
                $agingBuckets['gt_72h']++;
            }
        }

        $alertOpsScorecard = [
            'window_days' => $scorecardWindowDays,
            'total_alerts' => $totalAlerts,
            'mtta_minutes' => $ackMinutes->isNotEmpty() ? round($ackMinutes->avg(), 2) : null,
            'mttr_minutes' => $resolveMinutes->isNotEmpty() ? round($resolveMinutes->avg(), 2) : null,
            'escalation_rate_percent' => $totalAlerts > 0 ? round(($escalatedCount / $totalAlerts) * 100, 2) : 0.0,
            'unresolved_count' => $unresolved->count(),
            'aging_buckets' => $agingBuckets,
        ];

        $ownerIds = $alerts->pluck('owner_user_id')->filter()->unique()->values()->all();
        $ownerNames = User::query()->whereIn('id', $ownerIds)->pluck('name', 'id');
        $ownerOpsLeaderboard = $alerts
            ->filter(fn ($a) => !empty($a->owner_user_id))
            ->groupBy('owner_user_id')
            ->map(function ($items, $ownerId) use ($ownerNames) {
                $ack = $items
                    ->filter(fn ($a) => !empty($a->acknowledged_at))
                    ->map(fn ($a) => (int) $a->created_at->diffInMinutes($a->acknowledged_at));
                $resolve = $items
                    ->filter(fn ($a) => !empty($a->resolved_at))
                    ->map(fn ($a) => (int) $a->created_at->diffInMinutes($a->resolved_at));

                return [
                    'owner_id' => (int) $ownerId,
                    'owner_name' => $ownerNames[(int) $ownerId] ?? 'Unknown',
                    'alerts' => $items->count(),
                    'mtta_minutes' => $ack->isNotEmpty() ? round($ack->avg(), 2) : null,
                    'mttr_minutes' => $resolve->isNotEmpty() ? round($resolve->avg(), 2) : null,
                    'escalated' => $items->filter(fn ($a) => !empty($a->escalated_at) || $a->status === 'escalated')->count(),
                    'unresolved' => $items->filter(fn ($a) => $a->status !== 'resolved')->count(),
                ];
            })
            ->sortBy([
                ['unresolved', 'asc'],
                ['mtta_minutes', 'asc'],
            ])
            ->take(8)
            ->values();

        $startDate = now()->subDays($scorecardWindowDays - 1)->startOfDay();
        $slaBreachTrend = [];
        for ($i = 0; $i < $scorecardWindowDays; $i++) {
            $date = $startDate->copy()->addDays($i)->format('Y-m-d');
            $slaBreachTrend[$date] = 0;
        }
        foreach ($alerts->filter(fn ($a) => !empty($a->escalated_at)) as $alert) {
            $date = $alert->escalated_at->format('Y-m-d');
            if (array_key_exists($date, $slaBreachTrend)) {
                $slaBreachTrend[$date]++;
            }
        }

        return view('dashboard', [
            'totalLeads' => $totalLeads,
            'hotLeadsCount' => $hotLeadsCount,
            'trendData' => $trendData,
            'statusDistribution' => $statusDistribution,
            'topSources' => $topSources,
            'atRiskCampaigns' => $atRiskCampaigns,
            'weekly' => $weekly,
            'repLeaderboard' => $repLeaderboard,
            'alertOpsScorecard' => $alertOpsScorecard,
            'ownerOpsLeaderboard' => $ownerOpsLeaderboard,
            'slaBreachTrend' => $slaBreachTrend,
            'alertWindowDays' => $scorecardWindowDays,
        ]);
    }

    private function deltaPercent(int $current, int $previous): float
    {
        if ($previous <= 0) {
            return $current > 0 ? 100.0 : 0.0;
        }

        return round((($current - $previous) / $previous) * 100, 2);
    }
}
