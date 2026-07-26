<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AdminLeadImportRunController;
use App\Http\Controllers\AdminOpsHealthController;
use App\Http\Controllers\AdminSecurityAuditLogController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\PublicLeadCaptureController;
use App\Http\Controllers\AdminDashboardController;
use App\Http\Controllers\SubscriptionController;
use App\Http\Controllers\WebhookController;
use App\Http\Controllers\TenantRegistrationController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\BusinessController;
use App\Http\Controllers\CampaignsController;
use App\Http\Controllers\CampaignStepController;
use App\Http\Controllers\ScoringRuleController;
use App\Http\Controllers\AutomationRuleController;
use App\Http\Controllers\ConnectedEmailController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LeadsController;
use App\Http\Controllers\ActivityController;
use App\Http\Controllers\AttachmentController;
use App\Http\Controllers\ScraperController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\VoipController;
use App\Http\Controllers\Settings\LeadSourceController;
use App\Http\Controllers\Settings\LeadSourceCategoryController;
use App\Http\Controllers\EmailTrackingController;
use App\Http\Controllers\ResendWebhookController;
use App\Http\Controllers\CampaignAlertAcknowledgementController;

Route::get('/', function () {
    return redirect()->route('login');
});

// Twilio webhooks (public, no auth; CSRF bypass for POST callbacks)
Route::get('/twilio/twiml/{call}', [VoipController::class, 'twiml']);
Route::post('/twilio/status/{call}', [VoipController::class, 'status'])
    ->withoutMiddleware([\Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class]);
Route::post('/api/twilio/webhook', [\App\Http\Controllers\TwilioWebhookController::class, 'handle'])
    ->withoutMiddleware([\Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class])
    ->name('twilio.webhook');

// Email tracking endpoints (public)
Route::get('/email/track/open/{token}', [EmailTrackingController::class, 'open'])
    ->name('email.track.open');
Route::get('/email/track/click/{token}', [EmailTrackingController::class, 'click'])
    ->name('email.track.click');
Route::get('/email/track/unsubscribe/{token}', [EmailTrackingController::class, 'unsubscribe'])
    ->name('email.track.unsubscribe');

// Resend webhooks (public)
Route::post('/webhooks/resend', [ResendWebhookController::class, 'handle'])
    ->withoutMiddleware([\Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class]);

// New Tenant and User Registration Routes
Route::get('register', [TenantRegistrationController::class, 'create'])
    ->middleware('guest')
    ->name('register');

Route::post('register', [TenantRegistrationController::class, 'store'])
    ->middleware('guest');

// Primary auth routes (single source of truth)
Route::get('login', [AuthenticatedSessionController::class, 'create'])
    ->middleware('guest')
    ->name('login');

Route::post('login', [AuthenticatedSessionController::class, 'store'])
    ->middleware('guest');

Route::post('logout', [AuthenticatedSessionController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

// Password Reset Routes
Route::get('forgot-password', [PasswordResetLinkController::class, 'create'])
    ->middleware('guest')
    ->name('password.request');

Route::post('forgot-password', [PasswordResetLinkController::class, 'store'])
    ->middleware('guest')
    ->name('password.email');

Route::get('reset-password/{token}', [NewPasswordController::class, 'create'])
    ->middleware('guest')
    ->name('password.reset');

Route::post('reset-password', [NewPasswordController::class, 'store'])
    ->middleware('guest')
    ->name('password.update');


// --- All other existing routes from the original file ---

Route::get('admin/login', [AdminController::class, 'login'])->name('admin.login');
Route::post('admin/login', [AdminController::class, 'doLogin']);
Route::post('admin/logout', [AdminController::class, 'logout'])->name('admin.logout');

Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('admin.dashboard');
    Route::get('/ops-health', [AdminOpsHealthController::class, 'index'])->name('ops-health');
    Route::get('/security-audit-logs', [AdminSecurityAuditLogController::class, 'index'])->name('security-audit-logs');
    Route::get('/security-audit-logs/export', [AdminSecurityAuditLogController::class, 'exportCsv'])->name('security-audit-logs.export');
    Route::post('/lead-import-runs/{leadImportRun}/retry', [AdminLeadImportRunController::class, 'retry'])
        ->name('lead-import-runs.retry');
});

Route::get('/capture/{tenant_slug}', [PublicLeadCaptureController::class, 'show'])->name('public.capture.show');
Route::post('/capture/{tenant_slug}', [PublicLeadCaptureController::class, 'store'])
    ->middleware('throttle:public-capture')
    ->name('public.capture.store');

Route::middleware(['auth'])->group(function () {
    Route::middleware(['subscription.active'])->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

        // Scraper UI + action
        Route::get('/scraper', function () {
            return view('scraper');
        })->name('scraper.index');

        Route::post('/scraper', [ScraperController::class, 'scrape'])->name('scrape.post');

        // Scoring Rules Resource Route
        Route::resource('scoring-rules', ScoringRuleController::class);

        // Automation Rules Resource Route
        Route::resource('automation-rules', AutomationRuleController::class);

        // Connected Emails Routes
        Route::get('/connected-emails', [ConnectedEmailController::class, 'index'])->name('connected-emails.index');
        Route::get('/connected-emails/connect', [ConnectedEmailController::class, 'connect'])->name('connected-emails.connect');
        Route::post('/connected-emails/connect-resend', [ConnectedEmailController::class, 'storeResend'])->name('connected-emails.connect-resend');
        Route::get('/connected-emails/callback', [ConnectedEmailController::class, 'callback'])->name('connected-emails.callback');
        Route::delete('/connected-emails/{connectedEmail}', [ConnectedEmailController::class, 'destroy'])->name('connected-emails.destroy');

        Route::get('/audit-log', [AuditLogController::class, 'index'])->name('audit-log.index');
        Route::get('/audit-log/export', [AuditLogController::class, 'exportCsv'])->name('audit-log.export');

        // Lead Import (CSV)
        Route::get('/leads/import', [LeadsController::class, 'import'])->name('leads.import');
        Route::post('/leads/import', [LeadsController::class, 'importStore'])->name('leads.import.store');
        Route::post('/leads/filters', [LeadsController::class, 'storeFilter'])->name('leads.filters.store');
        Route::get('/leads/filters/{filter}/apply', [LeadsController::class, 'applyFilter'])->name('leads.filters.apply');
        Route::delete('/leads/filters/{filter}', [LeadsController::class, 'destroyFilter'])->name('leads.filters.destroy');
        Route::get('/leads/filters/export', [LeadsController::class, 'exportFilters'])->name('leads.filters.export');
        Route::post('/leads/filters/import', [LeadsController::class, 'importFilters'])->name('leads.filters.import');

        // Leads Resource Route
        Route::resource('leads', LeadsController::class);

        // Twilio click-to-call
        Route::post('/leads/{lead}/voip/call', [VoipController::class, 'clickToCall'])
            ->name('voip.click-to-call');

        // Businesses
        Route::resource('businesses', BusinessController::class);
        Route::get('businesses/{business}/outreach', [BusinessController::class, 'outreach'])->name('businesses.outreach');
        Route::post('businesses/{business}/outreach/send', [BusinessController::class, 'sendOutreach'])->name('businesses.outreach.send');

        // Campaigns + Steps
        Route::resource('campaigns', CampaignsController::class);
        Route::get('campaigns/{campaign}/analytics/export', [CampaignsController::class, 'exportAnalyticsCsv'])
            ->name('campaigns.analytics.export');
        Route::post('campaigns/{campaign}/alerts/acknowledge', [CampaignAlertAcknowledgementController::class, 'store'])
            ->name('campaigns.alerts.acknowledge');
        Route::post('campaigns/{campaign}/alerts/assign', [CampaignAlertAcknowledgementController::class, 'assignToMe'])
            ->name('campaigns.alerts.assign');
        Route::post('campaigns/{campaign}/alerts/resolve', [CampaignAlertAcknowledgementController::class, 'resolve'])
            ->name('campaigns.alerts.resolve');
        Route::post('campaigns/{campaign}/steps', [CampaignStepController::class, 'store'])->name('campaigns.steps.store');
        Route::put('steps/{step}', [CampaignStepController::class, 'update'])->name('steps.update');

        // Settings: Lead Sources + Categories
        Route::resource('settings/lead-source-categories', LeadSourceCategoryController::class)->names('settings.lead-source-categories');
        Route::resource('settings/lead-sources', LeadSourceController::class)->names('settings.lead-sources');

        // Settings: Channel Credentials (Twilio VoIP + WhatsApp)
        Route::get('settings/channels', [\App\Http\Controllers\Settings\ChannelSettingsController::class, 'index'])->name('settings.channels');
        Route::post('settings/channels/twilio', [\App\Http\Controllers\Settings\ChannelSettingsController::class, 'updateTwilio'])->name('settings.channels.update-twilio');
        Route::post('settings/channels/whatsapp', [\App\Http\Controllers\Settings\ChannelSettingsController::class, 'updateWhatsApp'])->name('settings.channels.update-whatsapp');

        // Lead Activities
        Route::post('leads/{lead}/activities', [ActivityController::class, 'store'])->name('leads.activities.store');

        // Lead Attachments
        Route::post('leads/{lead}/attachments', [AttachmentController::class, 'store'])->name('leads.attachments.store');
        Route::get('leads/{lead}/attachments/{attachment}', [AttachmentController::class, 'download'])->name('leads.attachments.download');
        Route::delete('leads/{lead}/attachments/{attachment}', [AttachmentController::class, 'destroy'])->name('leads.attachments.destroy');
    });

    // Billing and Subscription Routes
    Route::get('/billing', [SubscriptionController::class, 'index'])->name('billing.index'); // Use SubscriptionController
    Route::get('/checkout/{plan}', [SubscriptionController::class, 'checkout'])->name('billing.checkout');
    Route::post('/subscriptions', [SubscriptionController::class, 'store'])->name('subscriptions.store');
    Route::post('/subscriptions/cancel', [SubscriptionController::class, 'cancel'])->name('subscriptions.cancel');
    Route::post('/subscriptions/resume', [SubscriptionController::class, 'resume'])->name('subscriptions.resume');
    Route::get('/subscriptions/portal', [SubscriptionController::class, 'portal'])->name('subscriptions.portal');
});

Route::post('stripe/webhook', [WebhookController::class, 'handleWebhook'])->name('cashier.webhook');


// Role-based access control routes
Route::middleware(['auth'])->group(function () {
    Route::get('/admin-dashboard', [DashboardController::class, 'showAdminDashboard'])
        ->middleware('role:admin')->name('admin.dashboard.test');

    Route::get('/management-dashboard', [DashboardController::class, 'showManagerDashboard'])
        ->middleware('role:admin,manager')->name('management.dashboard.test');

    Route::get('/sales-dashboard', [DashboardController::class, 'showSalesDashboard'])
        ->middleware('role:admin,manager,sales_rep')->name('sales.dashboard.test');
});

Route::get('/unauthorized', [DashboardController::class, 'showUnauthorized'])->name('unauthorized');
