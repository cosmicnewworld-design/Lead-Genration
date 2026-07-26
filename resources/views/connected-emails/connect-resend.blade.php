<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Connect Resend Account') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-2xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 bg-white border-b border-gray-200">
                    <form action="{{ route('connected-emails.connect-resend') }}" method="POST" class="space-y-4">
                        @csrf

                        <div>
                            <label for="api_key" class="block text-sm font-medium text-gray-700">
                                {{ __('Resend API Key') }}
                            </label>
                            <input
                                type="password"
                                name="api_key"
                                id="api_key"
                                class="mt-1 block w-full"
                                required
                            />
                        </div>

                        <div>
                            <label for="from_email" class="block text-sm font-medium text-gray-700">
                                {{ __('From Email') }}
                            </label>
                            <input
                                type="email"
                                name="from_email"
                                id="from_email"
                                value="{{ old('from_email') }}"
                                class="mt-1 block w-full"
                                required
                            />
                        </div>

                        @if($errors->any())
                            <div class="bg-red-50 border border-red-200 text-red-700 p-3 rounded">
                                <ul class="list-disc ml-5">
                                    @foreach($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        <div class="flex items-center justify-end">
                            <button type="submit" class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded">
                                {{ __('Connect') }}
                            </button>
                        </div>
                    </form>

                    <p class="mt-4 text-sm text-gray-500">
                        {{ __('Note: Your Resend API key will be stored encrypted in the database.') }}
                    </p>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>

