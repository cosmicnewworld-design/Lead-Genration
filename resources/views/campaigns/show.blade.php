<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <div>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                    {{ $campaign->name }}
                </h2>
                <p class="text-sm text-gray-500 mt-1">{{ $campaign->description }}</p>
            </div>
            <div>
                <a href="{{ route('campaigns.edit', $campaign) }}" class="inline-flex items-center px-4 py-2 bg-gray-800 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700 active:bg-gray-900 focus:outline-none focus:border-gray-900 focus:ring ring-gray-300 disabled:opacity-25 transition ease-in-out duration-150">
                    {{ __('Edit Campaign') }}
                </a>
            </div>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg mb-6">
                <div class="p-6 bg-white border-b border-gray-200">
                    <form method="GET" action="{{ route('campaigns.show', $campaign) }}" class="grid grid-cols-1 md:grid-cols-4 gap-3 items-end">
                        <div>
                            <label class="block text-sm text-gray-600 mb-1">Start Date</label>
                            <input type="date" name="start_date" value="{{ request('start_date', $analytics['range']['start'] ?? '') }}" class="w-full rounded border-gray-300" />
                        </div>
                        <div>
                            <label class="block text-sm text-gray-600 mb-1">End Date</label>
                            <input type="date" name="end_date" value="{{ request('end_date', $analytics['range']['end'] ?? '') }}" class="w-full rounded border-gray-300" />
                        </div>
                        <div class="md:col-span-2">
                            <button type="submit" class="px-4 py-2 bg-indigo-600 text-white rounded hover:bg-indigo-700">Apply Filter</button>
                            <a href="{{ route('campaigns.show', $campaign) }}" class="ml-2 px-4 py-2 bg-gray-200 text-gray-800 rounded hover:bg-gray-300">Reset</a>
                            <a href="{{ route('campaigns.analytics.export', $campaign) }}?start_date={{ request('start_date', $analytics['range']['start'] ?? '') }}&end_date={{ request('end_date', $analytics['range']['end'] ?? '') }}"
                               class="ml-2 px-4 py-2 bg-emerald-600 text-white rounded hover:bg-emerald-700">
                               Export CSV
                            </a>
                        </div>
                    </form>
                </div>
            </div>

            <h3 class="text-2xl font-semibold mb-4">Campaign Analytics</h3>

            @if (!empty($analytics['alerts']))
                <div class="mb-6 space-y-2">
                    @foreach ($analytics['alerts'] as $alert)
                        @php
                            $isHigh = ($alert['level'] ?? '') === 'high';
                            $boxClass = $isHigh
                                ? 'bg-rose-50 border-rose-200 text-rose-800'
                                : 'bg-amber-50 border-amber-200 text-amber-800';
                        @endphp
                        @php($state = ($alertStates ?? [])[$alert['code'] ?? ''] ?? null)
                        @php($status = $state['status'] ?? 'open')
                        @php($isAcknowledged = in_array($status, ['acknowledged', 'resolved'], true))
                        <div class="border rounded-md p-3 {{ $boxClass }}">
                            <div class="flex items-start justify-between gap-3">
                                <div>
                                    <p class="font-semibold text-sm uppercase tracking-wide">{{ $alert['level'] ?? 'info' }} alert</p>
                                    <p class="text-sm mt-1">{{ $alert['message'] ?? '' }}</p>
                                    <div class="mt-2 flex flex-wrap items-center gap-2">
                                        <span class="inline-flex items-center px-2 py-1 text-xs rounded {{ $isAcknowledged ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700' }}">
                                            {{ strtoupper($status) }}
                                        </span>
                                        @if(!empty($state['owner_name']))
                                            <span class="inline-flex items-center px-2 py-1 text-xs rounded bg-slate-100 text-slate-700">
                                                Owner: {{ $state['owner_name'] }}
                                            </span>
                                        @endif
                                    </div>
                                    @php($timeline = ($alertTimelines ?? [])[$alert['code'] ?? ''] ?? [])
                                    @if(!empty($timeline))
                                        <div class="mt-2 text-xs text-gray-600">
                                            @foreach($timeline as $item)
                                                <div>
                                                    {{ $item['at'] }} - {{ $item['event_type'] }} by {{ $item['actor'] }}
                                                </div>
                                            @endforeach
                                        </div>
                                    @endif
                                </div>
                                <div class="flex flex-wrap gap-2 justify-end">
                                    @if($status !== 'resolved')
                                        <form method="POST" action="{{ route('campaigns.alerts.assign', $campaign) }}">
                                            @csrf
                                            <input type="hidden" name="alert_code" value="{{ $alert['code'] ?? '' }}">
                                            <button type="submit" class="px-3 py-1.5 text-xs rounded bg-slate-200 text-slate-800 hover:bg-slate-300">
                                                Assign To Me
                                            </button>
                                        </form>
                                    @endif
                                    @if(!$isAcknowledged)
                                        <form method="POST" action="{{ route('campaigns.alerts.acknowledge', $campaign) }}">
                                            @csrf
                                            <input type="hidden" name="alert_code" value="{{ $alert['code'] ?? '' }}">
                                            <button type="submit" class="px-3 py-1.5 text-xs rounded bg-gray-900 text-white hover:bg-gray-700">
                                                Acknowledge
                                            </button>
                                        </form>
                                    @endif
                                    @if($status !== 'resolved')
                                        <form method="POST" action="{{ route('campaigns.alerts.resolve', $campaign) }}">
                                            @csrf
                                            <input type="hidden" name="alert_code" value="{{ $alert['code'] ?? '' }}">
                                            <button type="submit" class="px-3 py-1.5 text-xs rounded bg-emerald-600 text-white hover:bg-emerald-700">
                                                Resolve
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-8">
                <div class="bg-white shadow-sm rounded-lg p-4 border border-gray-100">
                    <p class="text-xs text-gray-500">Processed Delta vs Previous Range</p>
                    @php($pDelta = $analytics['benchmarks']['delta_percent']['processed'] ?? 0)
                    <p class="text-2xl font-semibold {{ $pDelta >= 0 ? 'text-emerald-700' : 'text-rose-700' }}">
                        {{ $pDelta >= 0 ? '+' : '' }}{{ $pDelta }}%
                    </p>
                </div>
                <div class="bg-white shadow-sm rounded-lg p-4 border border-gray-100">
                    <p class="text-xs text-gray-500">Opens Delta vs Previous Range</p>
                    @php($oDelta = $analytics['benchmarks']['delta_percent']['opens'] ?? 0)
                    <p class="text-2xl font-semibold {{ $oDelta >= 0 ? 'text-emerald-700' : 'text-rose-700' }}">
                        {{ $oDelta >= 0 ? '+' : '' }}{{ $oDelta }}%
                    </p>
                </div>
                <div class="bg-white shadow-sm rounded-lg p-4 border border-gray-100">
                    <p class="text-xs text-gray-500">Clicks Delta vs Previous Range</p>
                    @php($cDelta = $analytics['benchmarks']['delta_percent']['clicks'] ?? 0)
                    <p class="text-2xl font-semibold {{ $cDelta >= 0 ? 'text-emerald-700' : 'text-rose-700' }}">
                        {{ $cDelta >= 0 ? '+' : '' }}{{ $cDelta }}%
                    </p>
                </div>
            </div>

            <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-8">
                <div class="bg-white shadow-sm rounded-lg p-4 border border-gray-100">
                    <p class="text-xs text-gray-500">Total Leads</p>
                    <p class="text-2xl font-semibold text-gray-900">{{ $analytics['totals']['total_leads'] }}</p>
                </div>
                <div class="bg-white shadow-sm rounded-lg p-4 border border-gray-100">
                    <p class="text-xs text-gray-500">Sent</p>
                    <p class="text-2xl font-semibold text-gray-900">{{ $analytics['totals']['sent'] }}</p>
                </div>
                <div class="bg-white shadow-sm rounded-lg p-4 border border-gray-100">
                    <p class="text-xs text-gray-500">Open Rate</p>
                    <p class="text-2xl font-semibold text-emerald-700">{{ $analytics['totals']['open_rate'] }}%</p>
                </div>
                <div class="bg-white shadow-sm rounded-lg p-4 border border-gray-100">
                    <p class="text-xs text-gray-500">Click Rate</p>
                    <p class="text-2xl font-semibold text-indigo-700">{{ $analytics['totals']['click_rate'] }}%</p>
                </div>
                <div class="bg-white shadow-sm rounded-lg p-4 border border-gray-100">
                    <p class="text-xs text-gray-500">Reply Rate</p>
                    <p class="text-2xl font-semibold text-purple-700">{{ $analytics['totals']['reply_rate'] }}%</p>
                </div>
                <div class="bg-white shadow-sm rounded-lg p-4 border border-gray-100">
                    <p class="text-xs text-gray-500">Opened</p>
                    <p class="text-2xl font-semibold text-gray-900">{{ $analytics['totals']['opened'] }}</p>
                </div>
                <div class="bg-white shadow-sm rounded-lg p-4 border border-gray-100">
                    <p class="text-xs text-gray-500">Clicked</p>
                    <p class="text-2xl font-semibold text-gray-900">{{ $analytics['totals']['clicked'] }}</p>
                </div>
                <div class="bg-white shadow-sm rounded-lg p-4 border border-gray-100">
                    <p class="text-xs text-gray-500">Replied</p>
                    <p class="text-2xl font-semibold text-gray-900">{{ $analytics['totals']['replied'] }}</p>
                </div>
                <div class="bg-white shadow-sm rounded-lg p-4 border border-gray-100">
                    <p class="text-xs text-gray-500">Delivered</p>
                    <p class="text-2xl font-semibold text-emerald-700">{{ $analytics['totals']['delivered'] }}</p>
                </div>
                <div class="bg-white shadow-sm rounded-lg p-4 border border-gray-100">
                    <p class="text-xs text-gray-500">Bounce Rate</p>
                    <p class="text-2xl font-semibold text-rose-700">{{ $analytics['totals']['bounce_rate'] }}%</p>
                </div>
                <div class="bg-white shadow-sm rounded-lg p-4 border border-gray-100">
                    <p class="text-xs text-gray-500">Unsubscribe Rate</p>
                    <p class="text-2xl font-semibold text-amber-700">{{ $analytics['totals']['unsubscribe_rate'] }}%</p>
                </div>
            </div>

            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg mb-8">
                <div class="p-6 bg-white border-b border-gray-200">
                    <h4 class="text-lg font-semibold mb-4">Conversion Funnel</h4>
                    <div class="space-y-4">
                        @foreach ($analytics['funnel'] as $step)
                            <div>
                                <div class="flex justify-between text-sm mb-1">
                                    <span class="font-medium text-gray-700">{{ ucfirst($step['stage']) }}</span>
                                    <span class="text-gray-600">{{ $step['count'] }} ({{ $step['rate_from_prev'] }}%)</span>
                                </div>
                                <div class="w-full bg-gray-200 rounded-full h-2.5">
                                    <div class="bg-indigo-600 h-2.5 rounded-full" style="width: {{ min(100, $step['rate_from_prev']) }}%"></div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>

            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg mb-8">
                <div class="p-6 bg-white border-b border-gray-200">
                    <h4 class="text-lg font-semibold mb-4">Last 14 Days Trend</h4>
                    <div class="mb-6">
                        <canvas id="campaignTrendChart" height="120"></canvas>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Date</th>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Processed</th>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Opens</th>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Clicks</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                @foreach ($analytics['trend_14d'] as $point)
                                    <tr>
                                        <td class="px-4 py-2 text-sm text-gray-700">{{ $point['date'] }}</td>
                                        <td class="px-4 py-2 text-sm text-gray-700">{{ $point['processed'] }}</td>
                                        <td class="px-4 py-2 text-sm text-gray-700">{{ $point['opens'] }}</td>
                                        <td class="px-4 py-2 text-sm text-gray-700">{{ $point['clicks'] }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg mb-8">
                <div class="p-6 bg-white border-b border-gray-200">
                    <h4 class="text-lg font-semibold mb-4">Rep-wise Performance</h4>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Rep</th>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Leads</th>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Sent</th>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Open %</th>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Click %</th>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Reply %</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                @forelse ($analytics['rep_breakdown'] as $rep)
                                    <tr>
                                        <td class="px-4 py-2 text-sm text-gray-700">{{ $rep['rep_name'] }}</td>
                                        <td class="px-4 py-2 text-sm text-gray-700">{{ $rep['total_leads'] }}</td>
                                        <td class="px-4 py-2 text-sm text-gray-700">{{ $rep['sent'] }}</td>
                                        <td class="px-4 py-2 text-sm text-gray-700">{{ $rep['open_rate'] }}%</td>
                                        <td class="px-4 py-2 text-sm text-gray-700">{{ $rep['click_rate'] }}%</td>
                                        <td class="px-4 py-2 text-sm text-gray-700">{{ $rep['reply_rate'] }}%</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="px-4 py-4 text-sm text-gray-500">No rep data available.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <h3 class="text-2xl font-semibold mb-6">Leads in this Campaign</h3>
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 bg-white border-b border-gray-200">
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Name</th>
                                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Email</th>
                                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Score</th>
                                    <th scope="col" class="relative px-6 py-3">
                                        <span class="sr-only">Actions</span>
                                    </th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                @forelse ($leads as $lead)
                                    <tr>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">{{ $lead->name }}</td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">{{ $lead->email }}</td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                            <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-green-100 text-green-800">
                                                {{ ucfirst($lead->status) }}
                                            </span>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 font-bold">{{ $lead->score }}</td>
                                        <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                            <a href="{{ route('leads.show', $lead) }}" class="text-indigo-600 hover:text-indigo-900">View</a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 text-center">No leads found in this campaign.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div class="mt-4">
                        {{ $leads->links() }}
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        (function () {
            const trend = @json($analytics['trend_14d'] ?? []);
            const labels = trend.map(p => p.date);
            const processed = trend.map(p => p.processed);
            const opens = trend.map(p => p.opens);
            const clicks = trend.map(p => p.clicks);

            const canvas = document.getElementById('campaignTrendChart');
            if (!canvas) return;

            new Chart(canvas, {
                type: 'line',
                data: {
                    labels,
                    datasets: [
                        {
                            label: 'Processed',
                            data: processed,
                            borderColor: '#4b5563',
                            backgroundColor: 'rgba(75,85,99,0.12)',
                            tension: 0.25,
                            fill: false,
                        },
                        {
                            label: 'Opens',
                            data: opens,
                            borderColor: '#10b981',
                            backgroundColor: 'rgba(16,185,129,0.12)',
                            tension: 0.25,
                            fill: false,
                        },
                        {
                            label: 'Clicks',
                            data: clicks,
                            borderColor: '#6366f1',
                            backgroundColor: 'rgba(99,102,241,0.12)',
                            tension: 0.25,
                            fill: false,
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { position: 'top' }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: { precision: 0 }
                        }
                    }
                }
            });
        })();
    </script>
</x-app-layout>
