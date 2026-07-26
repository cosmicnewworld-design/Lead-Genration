<?php

namespace App\Http\Controllers;

use App\Models\Lead;
use Illuminate\Support\Facades\Auth;

class AnalyticsController extends Controller
{
    public function showLeadScoreDistribution()
    {
        return view('analytics.lead-score-distribution');
    }

    public function leadScoreDistribution()
    {
        $tenantId = Auth::user()?->tenant_id;

        if (!$tenantId) {
            return response()->json([]);
        }

        $scores = Lead::where('tenant_id', $tenantId)
            ->pluck('score')
            ->toArray();

        $scoreDistribution = array_count_values($scores);

        return response()->json($scoreDistribution);
    }
}
