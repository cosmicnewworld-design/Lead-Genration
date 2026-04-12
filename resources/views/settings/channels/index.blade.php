<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Twilio & WhatsApp') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8 space-y-8">
            @if (session('success'))
                <div class="rounded-md bg-green-50 p-4 text-sm text-green-800">{{ session('success') }}</div>
            @endif
            @if ($errors->any())
                <div class="rounded-md bg-red-50 p-4 text-sm text-red-800">
                    <ul class="list-disc list-inside">
                        @foreach ($errors->all() as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="bg-white shadow-sm sm:rounded-lg p-6 text-sm text-gray-600">
                <p>{{ __('Store your own Twilio and Meta (WhatsApp Cloud API) keys. Sensitive values are encrypted (APP_KEY). Leave password fields empty to keep the current saved token.') }}</p>
                <p class="mt-2">{{ __('Webhook URL for WhatsApp:') }} <code class="text-xs bg-gray-100 px-1 rounded">{{ url('/api/whatsapp/webhook') }}</code></p>
            </div>

            <div class="bg-white shadow-sm sm:rounded-lg p-6 space-y-4">
                <h3 class="text-lg font-medium text-gray-900">{{ __('Twilio (click-to-call)') }}</h3>
                <p class="text-sm text-gray-500">
                    @if($credentials->hasTwilio())
                        <span class="text-green-600 font-medium">{{ __('Configured') }}</span>
                    @else
                        <span class="text-amber-600 font-medium">{{ __('Not set — will use server .env if present') }}</span>
                    @endif
                </p>
                <form method="post" action="{{ route('settings.channels.update-twilio') }}" class="space-y-3" autocomplete="off">
                    @csrf
                    <label class="flex items-center gap-2 text-sm">
                        <input type="checkbox" name="clear_twilio" value="1" class="rounded border-gray-300">
                        {{ __('Clear Twilio credentials') }}
                    </label>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">{{ __('Account SID') }}</label>
                        <input type="text" name="twilio_account_sid" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm" placeholder="AC…">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">{{ __('Auth token') }}</label>
                        <input type="password" name="twilio_auth_token" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm" placeholder="{{ __('Leave blank to keep') }}">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">{{ __('From number (E.164)') }}</label>
                        <input type="text" name="twilio_from_number" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm" placeholder="+15551234567">
                    </div>
                    <button type="submit" class="inline-flex items-center px-4 py-2 bg-gray-800 text-white text-xs font-semibold uppercase rounded-md">{{ __('Save Twilio') }}</button>
                </form>
            </div>

            <div class="bg-white shadow-sm sm:rounded-lg p-6 space-y-4">
                <h3 class="text-lg font-medium text-gray-900">{{ __('WhatsApp Cloud API') }}</h3>
                <p class="text-sm text-gray-500">
                    @if($credentials->hasWhatsApp())
                        <span class="text-green-600 font-medium">{{ __('Configured') }}</span>
                    @else
                        <span class="text-amber-600 font-medium">{{ __('Not set — will use server .env if present') }}</span>
                    @endif
                </p>
                <form method="post" action="{{ route('settings.channels.update-whatsapp') }}" class="space-y-3" autocomplete="off">
                    @csrf
                    <label class="flex items-center gap-2 text-sm">
                        <input type="checkbox" name="clear_whatsapp" value="1" class="rounded border-gray-300">
                        {{ __('Clear WhatsApp credentials') }}
                    </label>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">{{ __('Phone number ID') }}</label>
                        <input type="text" name="whatsapp_phone_number_id" value="{{ old('whatsapp_phone_number_id', $credentials->whatsapp_phone_number_id) }}"
                               class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">{{ __('Permanent access token') }}</label>
                        <input type="password" name="whatsapp_access_token" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm" placeholder="{{ __('Leave blank to keep') }}">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">{{ __('Webhook verify token') }}</label>
                        <input type="text" name="whatsapp_verify_token" value="{{ old('whatsapp_verify_token', $credentials->whatsapp_verify_token) }}"
                               class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">{{ __('App secret') }}</label>
                        <input type="password" name="whatsapp_app_secret" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm" placeholder="{{ __('Leave blank to keep') }}">
                    </div>
                    <button type="submit" class="inline-flex items-center px-4 py-2 bg-gray-800 text-white text-xs font-semibold uppercase rounded-md">{{ __('Save WhatsApp') }}</button>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
