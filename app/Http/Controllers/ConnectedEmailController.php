<?php

namespace App\Http\Controllers;

use App\Models\ConnectedEmail;
use App\Services\EmailIntegrationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ConnectedEmailController extends Controller
{
    public function index()
    {
        $connectedEmails = ConnectedEmail::where('user_id', auth()->id())->get();
        return view('connected-emails.index', compact('connectedEmails'));
    }

    public function connect(Request $request)
    {
        $provider = $request->query('provider', 'gmail');

        if ($provider === 'resend') {
            return view('connected-emails.connect-resend');
        }

        if ($provider === 'outlook') {
            $params = http_build_query([
                'client_id' => config('services.microsoft.client_id'),
                'redirect_uri' => config('services.microsoft.redirect'),
                'response_type' => 'code',
                'scope' => 'offline_access https://graph.microsoft.com/Mail.Send https://graph.microsoft.com/User.Read',
                'response_mode' => 'query',
            ]);

            return redirect()->away('https://login.microsoftonline.com/common/oauth2/v2.0/authorize?' . $params);
        }

        // default to Gmail
        $params = http_build_query([
            'client_id' => config('services.google.client_id'),
            'redirect_uri' => config('services.google.redirect'),
            'response_type' => 'code',
            'scope' => 'https://www.googleapis.com/auth/gmail.send https://www.googleapis.com/auth/userinfo.email https://www.googleapis.com/auth/userinfo.profile',
            'access_type' => 'offline',
            'prompt' => 'consent',
        ]);

        return redirect()->away('https://accounts.google.com/o/oauth2/v2/auth?' . $params);
    }

    public function callback(Request $request, EmailIntegrationService $emailIntegrationService)
    {
        $code = $request->query('code');
        $provider = $request->query('provider', 'gmail');

        if (!$code) {
            return redirect()->route('connected-emails.index')
                ->with('error', 'Authorization code not provided.');
        }

        $tenant = Auth::user()->tenant;
        $user = Auth::user();

        if ($provider === 'outlook') {
            $emailIntegrationService->connectOutlook($tenant, $user, $code);
        } else {
            $emailIntegrationService->connectGmail($tenant, $user, $code);
        }

        return redirect()->route('connected-emails.index')
            ->with('success', 'Email account connected successfully.');
    }

    public function storeResend(Request $request): \Illuminate\Http\RedirectResponse
    {
        $validated = $request->validate([
            'api_key' => ['required', 'string', 'min:20'],
            'from_email' => ['required', 'email'],
        ]);

        $tenant = Auth::user()->tenant;
        $user = Auth::user();

        $connectedEmail = ConnectedEmail::create([
            'tenant_id' => $tenant->id,
            'user_id' => $user->id,
            'email' => $validated['from_email'],
            'provider' => 'custom',
            'access_token' => encrypt($validated['api_key']),
            'refresh_token' => null,
            'token_expires_at' => null,
            'is_active' => true,
            'daily_sent_count' => 0,
            'last_reset_date' => null,
            'settings' => [
                'email_provider' => 'resend',
            ],
        ]);

        return redirect()->route('connected-emails.index')
            ->with('success', 'Resend account connected successfully.');
    }

    public function destroy(ConnectedEmail $connectedEmail)
    {
        $connectedEmail->delete();
        return redirect()->route('connected-emails.index')->with('success', 'Email account disconnected successfully.');
    }
}

