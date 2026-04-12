<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Campaign;
use App\Services\CampaignService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CampaignAnalyticsController extends Controller
{
    public function show(Request $request, Campaign $campaign, CampaignService $campaignService): JsonResponse
    {
        $user = $request->user();
        if (!$user || (int) $user->tenant_id !== (int) $campaign->tenant_id) {
            return response()->json([
                'success' => false,
                'message' => 'Not found',
            ], 404);
        }

        $leads = $campaign->leads()->get();
        $analytics = $campaignService->getCampaignAnalytics(
            $campaign,
            $leads,
            $request->query('start_date'),
            $request->query('end_date')
        );

        return response()->json([
            'success' => true,
            'data' => [
                'campaign_id' => $campaign->id,
                'analytics' => $analytics,
            ],
        ]);
    }
}

