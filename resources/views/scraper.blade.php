<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Scraper') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 bg-white border-b border-gray-200">
                    @if (session('status'))
                        <div class="mb-4 rounded border border-green-200 bg-green-50 px-3 py-2 text-sm text-green-700">
                            {{ session('status') }}
                        </div>
                    @endif

                    <form method="POST" action="{{ route('scrape.post') }}">
                        @csrf

                        <div>
                            <x-input-label for="query" :value="__('Query')" />

                            <x-text-input id="query" class="block mt-1 w-full" type="text" name="query" :value="old('query')" required autofocus />
                        </div>

                        <div class="mt-4">
                            <x-input-label for="source" :value="__('Source')" />
                            <select id="source" name="source" class="block mt-1 w-full border-gray-300 rounded-md shadow-sm" required>
                                <option value="google_places" @selected(old('source', 'google_places') === 'google_places')>Google Places</option>
                                <option value="yelp" @selected(old('source') === 'yelp')>Yelp</option>
                            </select>
                        </div>

                        <div class="mt-4">
                            <x-input-label for="location" :value="__('Location (required for Yelp)')" />
                            <x-text-input id="location" class="block mt-1 w-full" type="text" name="location" :value="old('location')" />
                        </div>

                        <div class="flex items-center justify-end mt-4">
                            <x-primary-button class="ml-4">
                                {{ __('Scrape') }}
                            </x-primary-button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
