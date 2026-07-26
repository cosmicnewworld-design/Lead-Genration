<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Campaign;
use App\Models\CampaignAlertAcknowledgement;
use App\Models\CampaignAlertEvent;
use App\Models\User;
use App\Services\CampaignService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CampaignAlertController extends Controller
{
    public function index(Request $request, CampaignService $campaignService): JsonResponse
    {
        $user = $request->user();
        if (!$user) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 401);
        }

        $tenantId = (int) $user->tenant_id;
        $onlyUnack = filter_var($request->query('only_unacknowledged', true), FILTER_VALIDATE_BOOL);

        $campaigns = Campaign::query()
            ->where('tenant_id', $tenantId)
            ->latest()
            ->limit(25)
            ->get();

        $rows = [];
        foreach ($campaigns as $campaign) {
            $analytics = $campaignService->getCampaignAnalytics($campaign, $campaign->leads()->get());
            $alerts = $analytics['alerts'] ?? [];
            if (empty($alerts)) {
                continue;
            }

            $states = CampaignAlertAcknowledgement::query()
                ->where('tenant_id', $tenantId)
                ->where('campaign_id', $campaign->id)
                ->get()
                ->keyBy('alert_code');

            $alertItems = collect($alerts)->map(function (array $alert) use ($states, $campaign, $tenantId) {
                $code = $alert['code'] ?? '';
                $state = $states->get($code);

                if (!$state) {
                    $state = CampaignAlertAcknowledgement::create([
                        'tenant_id' => $tenantId,
                        'campaign_id' => $campaign->id,
                        'alert_code' => $code,
                        'status' => 'open',
                        'alert_level' => $alert['level'] ?? null,
                        'last_seen_at' => now(),
                    ]);
                } else {
                    $state->update([
                        'alert_level' => $alert['level'] ?? $state->alert_level,
                        'last_seen_at' => now(),
                    ]);
                }

                return array_merge($alert, [
                    'acknowledged' => !empty($state->acknowledged_at),
                    'status' => $state->status,
                    'owner_user_id' => $state->owner_user_id,
                    'resolved_at' => optional($state->resolved_at)->toISOString(),
                ]);
            });

            if ($onlyUnack) {
                $alertItems = $alertItems->filter(function ($a) {
                    return empty($a['acknowledged']) && ($a['status'] ?? 'open') !== 'resolved';
                })->values();
            }

            if ($alertItems->isEmpty()) {
                continue;
            }

            $rows[] = [
                'campaign_id' => $campaign->id,
                'campaign_name' => $campaign->name,
                'alerts' => $alertItems->values()->all(),
                'totals' => $analytics['totals'] ?? [],
            ];
        }

        return response()->json([
            'success' => true,
            'data' => $rows,
        ]);
    }

    public function acknowledge(Request $request, Campaign $campaign): JsonResponse
    {
        $user = $request->user();
        if (!$this->canManageAlerts($user, false)) {
            return response()->json(['success' => false, 'message' => 'Forbidden'], 403);
        }
        if (!$user || (int) $user->tenant_id !== (int) $campaign->tenant_id) {
            return response()->json(['success' => false, 'message' => 'Not found'], 404);
        }

        $validated = $request->validate([
            'alert_code' => ['required', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $ack = CampaignAlertAcknowledgement::updateOrCreate(
            [
                'tenant_id' => $campaign->tenant_id,
                'campaign_id' => $campaign->id,
                'alert_code' => $validated['alert_code'],
            ],
            [
                'owner_user_id' => $user->id,
                'acknowledged_by_user_id' => $user->id,
                'acknowledged_at' => now(),
                'resolved_at' => null,
                'status' => 'acknowledged',
                'notes' => $validated['notes'] ?? null,
                'last_seen_at' => now(),
            ]
        );
        $this->recordEvent($campaign, $validated['alert_code'], (int) $user->id, 'acknowledged');

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $ack->id,
                'campaign_id' => $ack->campaign_id,
                'alert_code' => $ack->alert_code,
                'acknowledged_at' => optional($ack->acknowledged_at)->toISOString(),
            ],
        ]);
    }

    public function assign(Request $request, Campaign $campaign): JsonResponse
    {
        $user = $request->user();
        if (!$this->canManageAlerts($user, false)) {
            return response()->json(['success' => false, 'message' => 'Forbidden'], 403);
        }
        if (!$user || (int) $user->tenant_id !== (int) $campaign->tenant_id) {
            return response()->json(['success' => false, 'message' => 'Not found'], 404);
        }

        $validated = $request->validate([
            'alert_code' => ['required', 'string', 'max:100'],
        ]);

        $ack = CampaignAlertAcknowledgement::updateOrCreate(
            [
                'tenant_id' => $campaign->tenant_id,
                'campaign_id' => $campaign->id,
                'alert_code' => $validated['alert_code'],
            ],
            [
                'owner_user_id' => $user->id,
                'status' => 'open',
                'last_seen_at' => now(),
            ]
        );
        $this->recordEvent($campaign, $validated['alert_code'], (int) $user->id, 'assigned_to_me');

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $ack->id,
                'campaign_id' => $ack->campaign_id,
                'alert_code' => $ack->alert_code,
                'owner_user_id' => $ack->owner_user_id,
                'status' => $ack->status,
            ],
        ]);
    }

    public function resolve(Request $request, Campaign $campaign): JsonResponse
    {
        $user = $request->user();
        if (!$this->canManageAlerts($user, true)) {
            return response()->json(['success' => false, 'message' => 'Forbidden'], 403);
        }
        if (!$user || (int) $user->tenant_id !== (int) $campaign->tenant_id) {
            return response()->json(['success' => false, 'message' => 'Not found'], 404);
        }

        $validated = $request->validate([
            'alert_code' => ['required', 'string', 'max:100'],
        ]);

        $ack = CampaignAlertAcknowledgement::updateOrCreate(
            [
                'tenant_id' => $campaign->tenant_id,
                'campaign_id' => $campaign->id,
                'alert_code' => $validated['alert_code'],
            ],
            [
                'owner_user_id' => $user->id,
                'acknowledged_by_user_id' => $user->id,
                'acknowledged_at' => now(),
                'resolved_at' => now(),
                'status' => 'resolved',
                'last_seen_at' => now(),
            ]
        );
        $this->recordEvent($campaign, $validated['alert_code'], (int) $user->id, 'resolved');

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $ack->id,
                'campaign_id' => $ack->campaign_id,
                'alert_code' => $ack->alert_code,
                'status' => $ack->status,
                'resolved_at' => optional($ack->resolved_at)->toISOString(),
            ],
        ]);
    }

    public function scorecard(Request $request): JsonResponse
    {
        $user = $request->user();
        if (!$user || !$this->canManageAlerts($user, false)) {
            return response()->json(['success' => false, 'message' => 'Forbidden'], 403);
        }

        $windowDays = (int) $request->query('window_days', 30);
        $windowDays = max(7, min(90, $windowDays));
        $tenantId = (int) $user->tenant_id;

        $alerts = CampaignAlertAcknowledgement::query()
            ->where('tenant_id', $tenantId)
            ->where('created_at', '>=', now()->subDays($windowDays))
            ->get();
        $data = $this->buildScorecardData($alerts, $windowDays);

        return response()->json([
            'success' => true,
            'data' => $data,
        ]);
    }

    public function exportScorecardCsv(Request $request)
    {
        $user = $request->user();
        if (!$user || !$this->canManageAlerts($user, false)) {
            return response()->json(['success' => false, 'message' => 'Forbidden'], 403);
        }

        $windowDays = (int) $request->query('window_days', 30);
        $windowDays = max(7, min(90, $windowDays));
        $tenantId = (int) $user->tenant_id;
        $alerts = CampaignAlertAcknowledgement::query()
            ->where('tenant_id', $tenantId)
            ->where('created_at', '>=', now()->subDays($windowDays))
            ->get();
        $data = $this->buildScorecardData($alerts, $windowDays);

        $filename = 'alert_ops_scorecard_' . now()->format('Ymd_His') . '.csv';
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ];

        $callback = function () use ($data) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Metric', 'Value']);
            fputcsv($out, ['window_days', $data['window_days']]);
            fputcsv($out, ['total_alerts', $data['total_alerts']]);
            fputcsv($out, ['mtta_minutes', $data['mtta_minutes'] ?? '']);
            fputcsv($out, ['mttr_minutes', $data['mttr_minutes'] ?? '']);
            fputcsv($out, ['escalation_rate_percent', $data['escalation_rate_percent']]);
            fputcsv($out, ['unresolved_count', $data['unresolved_count']]);
            fputcsv($out, []);

            fputcsv($out, ['Aging Bucket', 'Count']);
            foreach (($data['aging_buckets'] ?? []) as $bucket => $count) {
                fputcsv($out, [$bucket, $count]);
            }
            fputcsv($out, []);

            fputcsv($out, ['Owner', 'Alerts', 'MTTA (min)', 'MTTR (min)', 'Escalated', 'Unresolved']);
            foreach (($data['owner_leaderboard'] ?? []) as $row) {
                fputcsv($out, [
                    $row['owner_name'],
                    $row['alerts'],
                    $row['mtta_minutes'] ?? '',
                    $row['mttr_minutes'] ?? '',
                    $row['escalated'],
                    $row['unresolved'],
                ]);
            }
            fputcsv($out, []);

            fputcsv($out, ['Date', 'Escalated Alerts']);
            foreach (($data['sla_breach_trend'] ?? []) as $date => $count) {
                fputcsv($out, [$date, $count]);
            }
            fclose($out);
        };

        return response()->stream($callback, 200, $headers);
    }

    private function canManageAlerts(?User $user, bool $requireManager): bool
    {
        if (!$user) {
            return false;
        }

        $canBase = $user->isAdmin() || $user->isManager() || $user->isSalesRep();
        $canResolve = $user->isAdmin() || $user->isManager();
        return $canBase && (!$requireManager || $canResolve);
    }

    private function recordEvent(Campaign $campaign, string $alertCode, int $userId, string $eventType): void
    {
        CampaignAlertEvent::create([
            'tenant_id' => $campaign->tenant_id,
            'campaign_id' => $campaign->id,
            'alert_code' => $alertCode,
            'user_id' => $userId,
            'event_type' => $eventType,
        ]);
    }

    private function buildScorecardData($alerts, int $windowDays): array
    {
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

        $ownerIds = $alerts->pluck('owner_user_id')->filter()->unique()->values()->all();
        $ownerNames = User::query()->whereIn('id', $ownerIds)->pluck('name', 'id');
        $ownerLeaderboard = $alerts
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
            ->take(10)
            ->values()
            ->all();

        $startDate = now()->subDays($windowDays - 1)->startOfDay();
        $slaBreachTrend = [];
        for ($i = 0; $i < $windowDays; $i++) {
            $date = $startDate->copy()->addDays($i)->format('Y-m-d');
            $slaBreachTrend[$date] = 0;
        }
        foreach ($alerts->filter(fn ($a) => !empty($a->escalated_at)) as $alert) {
            $date = $alert->escalated_at->format('Y-m-d');
            if (array_key_exists($date, $slaBreachTrend)) {
                $slaBreachTrend[$date]++;
            }
        }

        return [
            'window_days' => $windowDays,
            'total_alerts' => $totalAlerts,
            'mtta_minutes' => $ackMinutes->isNotEmpty() ? round($ackMinutes->avg(), 2) : null,
            'mttr_minutes' => $resolveMinutes->isNotEmpty() ? round($resolveMinutes->avg(), 2) : null,
            'escalation_rate_percent' => $totalAlerts > 0 ? round(($escalatedCount / $totalAlerts) * 100, 2) : 0.0,
            'unresolved_count' => $unresolved->count(),
            'aging_buckets' => $agingBuckets,
            'owner_leaderboard' => $ownerLeaderboard,
            'sla_breach_trend' => $slaBreachTrend,
        ];
    }
}

