<?php

namespace App\Http\Controllers;

use App\Models\Campaign;
use App\Models\CampaignAlertAcknowledgement;
use App\Models\CampaignAlertEvent;
use App\Models\User;
use App\Services\CampaignService;
use Illuminate\Http\Request;

class CampaignsController extends Controller
{
    protected $campaignService;

    public function __construct(CampaignService $campaignService)
    {
        $this->campaignService = $campaignService;
    }

    public function index()
    {
        $campaigns = $this->campaignService->getCampaigns();
        return view('campaigns.index', compact('campaigns'));
    }

    public function create()
    {
        $this->authorize('create', Campaign::class);
        return view('campaigns.create');
    }

    public function store(Request $request)
    {
        $this->authorize('create', Campaign::class);
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
        ]);
        $this->campaignService->createCampaign($validated);
        return redirect()->route('campaigns.index')->with('success', 'Campaign created successfully.');
    }

    public function show(Campaign $campaign)
    {
        $this->authorize('view', $campaign);
        $startDate = request()->query('start_date');
        $endDate = request()->query('end_date');
        $data = $this->campaignService->getCampaignDataForShow($campaign, $startDate, $endDate);
        $alertStates = CampaignAlertAcknowledgement::query()
            ->where('tenant_id', $campaign->tenant_id)
            ->where('campaign_id', $campaign->id)
            ->get();
        $ownerIds = $alertStates->pluck('owner_user_id')->filter()->unique()->values()->all();
        $owners = User::query()->whereIn('id', $ownerIds)->pluck('name', 'id');
        $events = CampaignAlertEvent::query()
            ->where('tenant_id', $campaign->tenant_id)
            ->where('campaign_id', $campaign->id)
            ->latest()
            ->limit(100)
            ->get();
        $eventUserIds = $events->pluck('user_id')->filter()->unique()->values()->all();
        $eventUsers = User::query()->whereIn('id', $eventUserIds)->pluck('name', 'id');

        $data['alertStates'] = $alertStates->mapWithKeys(function ($state) use ($owners) {
            return [
                $state->alert_code => [
                    'status' => $state->status,
                    'acknowledged_at' => optional($state->acknowledged_at)->toDateTimeString(),
                    'resolved_at' => optional($state->resolved_at)->toDateTimeString(),
                    'owner_user_id' => $state->owner_user_id,
                    'owner_name' => $owners[$state->owner_user_id] ?? null,
                ],
            ];
        })->all();
        $data['alertTimelines'] = $events
            ->groupBy('alert_code')
            ->map(function ($items) use ($eventUsers) {
                return $items->take(5)->map(function ($event) use ($eventUsers) {
                    return [
                        'event_type' => $event->event_type,
                        'actor' => $eventUsers[$event->user_id] ?? 'System',
                        'at' => optional($event->created_at)->toDateTimeString(),
                    ];
                })->values()->all();
            })->all();
        return view('campaigns.show', $data);
    }

    public function edit(Campaign $campaign)
    {
        $this->authorize('update', $campaign);
        return view('campaigns.edit', compact('campaign'));
    }

    public function update(Request $request, Campaign $campaign)
    {
        $this->authorize('update', $campaign);
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
        ]);
        $this->campaignService->updateCampaign($campaign, $validated);
        return redirect()->route('campaigns.index')->with('success', 'Campaign updated successfully.');
    }

    public function destroy(Campaign $campaign)
    {
        $this->authorize('delete', $campaign);
        $this->campaignService->deleteCampaign($campaign);
        return redirect()->route('campaigns.index')->with('success', 'Campaign deleted successfully.');
    }

    public function exportAnalyticsCsv(Campaign $campaign)
    {
        $this->authorize('view', $campaign);

        $startDate = request()->query('start_date');
        $endDate = request()->query('end_date');

        $data = $this->campaignService->getCampaignDataForShow($campaign, $startDate, $endDate);
        $analytics = $data['analytics'];

        $filename = 'campaign_' . $campaign->id . '_analytics_' . now()->format('Ymd_His') . '.csv';

        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ];

        $callback = function () use ($campaign, $analytics) {
            $out = fopen('php://output', 'w');

            fputcsv($out, ['Campaign', $campaign->name]);
            fputcsv($out, ['Range Start', $analytics['range']['start'] ?? '']);
            fputcsv($out, ['Range End', $analytics['range']['end'] ?? '']);
            fputcsv($out, []);

            fputcsv($out, ['Metric', 'Value']);
            foreach ($analytics['totals'] as $key => $value) {
                fputcsv($out, [$key, $value]);
            }
            fputcsv($out, []);

            fputcsv($out, ['Funnel Stage', 'Count', 'Rate From Previous (%)']);
            foreach ($analytics['funnel'] as $step) {
                fputcsv($out, [$step['stage'], $step['count'], $step['rate_from_prev']]);
            }
            fputcsv($out, []);

            fputcsv($out, ['Rep', 'Total Leads', 'Sent', 'Opened', 'Clicked', 'Replied', 'Open Rate', 'Click Rate', 'Reply Rate']);
            foreach ($analytics['rep_breakdown'] as $rep) {
                fputcsv($out, [
                    $rep['rep_name'],
                    $rep['total_leads'],
                    $rep['sent'],
                    $rep['opened'],
                    $rep['clicked'],
                    $rep['replied'],
                    $rep['open_rate'],
                    $rep['click_rate'],
                    $rep['reply_rate'],
                ]);
            }
            fputcsv($out, []);

            fputcsv($out, ['Date', 'Processed', 'Opens', 'Clicks']);
            foreach ($analytics['trend_14d'] as $point) {
                fputcsv($out, [$point['date'], $point['processed'], $point['opens'], $point['clicks']]);
            }
            fputcsv($out, []);

            fputcsv($out, ['Alert Level', 'Alert Code', 'Message']);
            foreach ($analytics['alerts'] as $alert) {
                fputcsv($out, [$alert['level'], $alert['code'], $alert['message']]);
            }

            fclose($out);
        };

        return response()->stream($callback, 200, $headers);
    }
}
