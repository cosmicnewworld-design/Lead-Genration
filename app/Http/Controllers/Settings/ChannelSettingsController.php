<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Models\TenantChannelCredential;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ChannelSettingsController extends Controller
{
    /**
     * Show channel settings page
     */
    public function index(): View
    {
        $this->authorize('viewChannelSettings', auth()->user()->tenant);

        $credentials = auth()->user()->tenant->channelCredentials 
            ?? TenantChannelCredential::create(['tenant_id' => auth()->user()->tenant_id]);

        return view('settings.channels.index', [
            'credentials' => $credentials,
        ]);
    }

    /**
     * Update channel credentials
     */
    public function updateTwilio(Request $request): RedirectResponse
    {
        $this->authorize('updateChannelSettings', auth()->user()->tenant);

        $validated = $request->validate([
            'twilio_account_sid' => 'nullable|string',
            'twilio_auth_token' => 'nullable|string',
            'twilio_from_number' => 'nullable|string|regex:/^\+?[1-9]\d{1,14}$/',
            'clear_twilio' => 'nullable|boolean',
        ]);

        $credentials = auth()->user()->tenant->channelCredentials 
            ?? TenantChannelCredential::create(['tenant_id' => auth()->user()->tenant_id]);

        if ($request->boolean('clear_twilio')) {
            $credentials->clearTwilio();
            return redirect()->route('settings.channels')
                ->with('success', 'Twilio credentials cleared.');
        }

        // Update only provided fields
        $updates = [];
        
        if ($request->filled('twilio_account_sid')) {
            $updates['twilio_account_sid'] = $request->string('twilio_account_sid');
        }
        
        if ($request->filled('twilio_auth_token')) {
            $updates['twilio_auth_token'] = $request->string('twilio_auth_token');
        }
        
        if ($request->filled('twilio_from_number')) {
            $updates['twilio_from_number'] = $request->string('twilio_from_number');
        }

        if (! empty($updates)) {
            $credentials->update($updates);
        }

        return redirect()->route('settings.channels')
            ->with('success', 'Twilio credentials updated.');
    }

    /**
     * Update WhatsApp credentials
     */
    public function updateWhatsApp(Request $request): RedirectResponse
    {
        $this->authorize('updateChannelSettings', auth()->user()->tenant);

        $credentials = auth()->user()->tenant->channelCredentials
            ?? TenantChannelCredential::create(['tenant_id' => auth()->user()->tenant_id]);

        $request->validate([
            'whatsapp_phone_number_id' => [
                'nullable',
                'string',
                'max:64',
                Rule::unique('tenant_channel_credentials', 'whatsapp_phone_number_id')->ignore($credentials->getKey()),
            ],
            'whatsapp_access_token' => 'nullable|string',
            'whatsapp_verify_token' => 'nullable|string',
            'whatsapp_app_secret' => 'nullable|string',
            'clear_whatsapp' => 'nullable|boolean',
        ]);

        if ($request->boolean('clear_whatsapp')) {
            $credentials->clearWhatsApp();
            return redirect()->route('settings.channels')
                ->with('success', 'WhatsApp credentials cleared.');
        }

        $updates = [];
        
        if ($request->filled('whatsapp_phone_number_id')) {
            $updates['whatsapp_phone_number_id'] = $request->string('whatsapp_phone_number_id');
        }
        
        if ($request->filled('whatsapp_access_token')) {
            $updates['whatsapp_access_token'] = $request->string('whatsapp_access_token');
        }
        
        if ($request->filled('whatsapp_verify_token')) {
            $updates['whatsapp_verify_token'] = $request->string('whatsapp_verify_token');
        }
        
        if ($request->filled('whatsapp_app_secret')) {
            $updates['whatsapp_app_secret'] = $request->string('whatsapp_app_secret');
        }

        if (! empty($updates)) {
            $credentials->update($updates);
        }

        return redirect()->route('settings.channels')
            ->with('success', 'WhatsApp credentials updated.');
    }
}
