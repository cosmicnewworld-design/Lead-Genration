<?php

namespace App\Http\Controllers;

use App\Models\Campaign;
use App\Models\CampaignAlertAcknowledgement;
use App\Models\CampaignAlertEvent;
use Illuminate\Http\Request;

class CampaignAlertAcknowledgementController extends Controller
{
    public function store(Request $request, Campaign $campaign)
    {
        $this->authorize('view', $campaign);
        $this->ensureAlertPermission($request, false);

        if ((int) $request->user()->tenant_id !== (int) $campaign->tenant_id) {
            abort(404);
        }

        $validated = $request->validate([
            'alert_code' => ['required', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        CampaignAlertAcknowledgement::updateOrCreate(
            [
                'tenant_id' => $campaign->tenant_id,
                'campaign_id' => $campaign->id,
                'alert_code' => $validated['alert_code'],
            ],
            [
                'owner_user_id' => $request->user()->id,
                'acknowledged_by_user_id' => $request->user()->id,
                'acknowledged_at' => now(),
                'resolved_at' => null,
                'status' => 'acknowledged',
                'notes' => $validated['notes'] ?? null,
                'last_seen_at' => now(),
            ]
        );
        $this->recordEvent($campaign, $validated['alert_code'], $request->user()->id, 'acknowledged');

        return back()->with('success', 'Alert acknowledged.');
    }

    public function assignToMe(Request $request, Campaign $campaign)
    {
        $this->authorize('view', $campaign);
        $this->ensureAlertPermission($request, false);

        if ((int) $request->user()->tenant_id !== (int) $campaign->tenant_id) {
            abort(404);
        }

        $validated = $request->validate([
            'alert_code' => ['required', 'string', 'max:100'],
        ]);

        CampaignAlertAcknowledgement::updateOrCreate(
            [
                'tenant_id' => $campaign->tenant_id,
                'campaign_id' => $campaign->id,
                'alert_code' => $validated['alert_code'],
            ],
            [
                'owner_user_id' => $request->user()->id,
                'status' => 'open',
                'last_seen_at' => now(),
            ]
        );
        $this->recordEvent($campaign, $validated['alert_code'], $request->user()->id, 'assigned_to_me');

        return back()->with('success', 'Alert assigned to you.');
    }

    public function resolve(Request $request, Campaign $campaign)
    {
        $this->authorize('view', $campaign);
        $this->ensureAlertPermission($request, true);

        if ((int) $request->user()->tenant_id !== (int) $campaign->tenant_id) {
            abort(404);
        }

        $validated = $request->validate([
            'alert_code' => ['required', 'string', 'max:100'],
        ]);

        CampaignAlertAcknowledgement::updateOrCreate(
            [
                'tenant_id' => $campaign->tenant_id,
                'campaign_id' => $campaign->id,
                'alert_code' => $validated['alert_code'],
            ],
            [
                'owner_user_id' => $request->user()->id,
                'acknowledged_by_user_id' => $request->user()->id,
                'acknowledged_at' => now(),
                'resolved_at' => now(),
                'status' => 'resolved',
                'last_seen_at' => now(),
            ]
        );
        $this->recordEvent($campaign, $validated['alert_code'], $request->user()->id, 'resolved');

        return back()->with('success', 'Alert resolved.');
    }

    private function ensureAlertPermission(Request $request, bool $requireManager): void
    {
        $user = $request->user();
        if (!$user) {
            abort(401);
        }

        $canBase = $user->isAdmin() || $user->isManager() || $user->isSalesRep();
        $canResolve = $user->isAdmin() || $user->isManager();
        if (!$canBase || ($requireManager && !$canResolve)) {
            abort(403, 'You are not allowed to perform this alert action.');
        }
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
}

