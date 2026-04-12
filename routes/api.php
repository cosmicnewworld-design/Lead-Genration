<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\V1\CampaignAlertController;
use App\Http\Controllers\Api\V1\CampaignAnalyticsController;
use App\Http\Controllers\Api\V1\LeadController as ApiV1LeadController;
use App\Http\Controllers\Api\V1\SecurityAuditLogController as ApiV1SecurityAuditLogController;
use App\Http\Controllers\Api\V1\WebhookController as ApiV1WebhookController;
use App\Http\Controllers\LeadActivityController;
use App\Http\Controllers\WhatsAppWebhookController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

Route::middleware('auth:sanctum')->post('/track', [LeadActivityController::class, 'store']);

// WhatsApp webhook (Cloud API)
Route::get('/whatsapp/webhook', [WhatsAppWebhookController::class, 'verify']);
Route::post('/whatsapp/webhook', [WhatsAppWebhookController::class, 'handle']);

// Versioned API
Route::prefix('v1')->group(function () {
    Route::middleware('auth:sanctum')->group(function () {
        Route::apiResource('leads', ApiV1LeadController::class);
        Route::get('campaigns/{campaign}/analytics', [CampaignAnalyticsController::class, 'show']);
        Route::get('campaigns/alerts', [CampaignAlertController::class, 'index']);
        Route::get('campaigns/alerts/scorecard', [CampaignAlertController::class, 'scorecard']);
        Route::get('campaigns/alerts/scorecard/export', [CampaignAlertController::class, 'exportScorecardCsv']);
        Route::post('campaigns/{campaign}/alerts/acknowledge', [CampaignAlertController::class, 'acknowledge']);
        Route::post('campaigns/{campaign}/alerts/assign', [CampaignAlertController::class, 'assign']);
        Route::post('campaigns/{campaign}/alerts/resolve', [CampaignAlertController::class, 'resolve']);
        Route::get('security-audit-logs', [ApiV1SecurityAuditLogController::class, 'index']);
        Route::get('security-audit-logs/export', [ApiV1SecurityAuditLogController::class, 'exportCsv']);
    });

    Route::post('/webhooks/{tenant}', [ApiV1WebhookController::class, 'handle']);
});
