<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Dashboard') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 bg-white border-b border-gray-200">
                    
                    <!-- Main Grid -->
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">

                        <!-- KPI: Total Leads -->
                        <div class="bg-blue-500 text-white rounded-lg shadow-lg p-6">
                            <h3 class="text-lg font-semibold mb-2">Total Leads</h3>
                            <p class="text-4xl font-bold">{{ $totalLeads }}</p>
                        </div>

                        <!-- KPI: Hot Leads -->
                        <div class="bg-red-500 text-white rounded-lg shadow-lg p-6">
                            <h3 class="text-lg font-semibold mb-2">Hot Leads</h3>
                            <p class="text-4xl font-bold">{{ $hotLeadsCount }}</p>
                        </div>
                        
                        <!-- Chart: Lead Acquisition Trend (Full Width on Mobile) -->
                        <div class="md:col-span-2 lg:col-span-3 bg-gray-50 rounded-lg shadow p-4">
                            <h3 class="text-lg font-semibold mb-4 text-center">Lead Acquisition Trend (Last 30 Days)</h3>
                            <canvas id="leadTrendChart"></canvas>
                        </div>

                        <!-- Chart: Lead Status Distribution -->
                        <div class="bg-gray-50 rounded-lg shadow p-4">
                            <h3 class="text-lg font-semibold mb-4 text-center">Lead Status Distribution</h3>
                            <canvas id="statusDistributionChart"></canvas>
                        </div>

                        <!-- Chart: Top Lead Sources -->
                        <div class="md:col-span-2 bg-gray-50 rounded-lg shadow p-4">
                             <h3 class="text-lg font-semibold mb-4 text-center">Top 5 Lead Sources</h3>
                            <canvas id="topSourcesChart"></canvas>
                        </div>

                        <!-- At-risk Campaigns -->
                        <div class="md:col-span-2 lg:col-span-3 bg-gray-50 rounded-lg shadow p-4">
                            <h3 class="text-lg font-semibold mb-4">At-risk Campaigns</h3>
                            @if(($atRiskCampaigns ?? collect())->isEmpty())
                                <p class="text-sm text-gray-600">No high-risk campaign signals right now. Great health!</p>
                            @else
                                <div class="overflow-x-auto">
                                    <table class="min-w-full divide-y divide-gray-200">
                                        <thead class="bg-white">
                                            <tr>
                                                <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Campaign</th>
                                                <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Sent</th>
                                                <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Open %</th>
                                                <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Bounce %</th>
                                                <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Unsub %</th>
                                                <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Alerts</th>
                                                <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Pending</th>
                                            </tr>
                                        </thead>
                                        <tbody class="bg-white divide-y divide-gray-200">
                                            @foreach($atRiskCampaigns as $risk)
                                                <tr>
                                                    <td class="px-4 py-2 text-sm text-gray-800">
                                                        <a class="text-indigo-600 hover:text-indigo-800" href="{{ route('campaigns.show', $risk['campaign_id']) }}">
                                                            {{ $risk['campaign_name'] }}
                                                        </a>
                                                    </td>
                                                    <td class="px-4 py-2 text-sm text-gray-700">{{ $risk['totals']['sent'] ?? 0 }}</td>
                                                    <td class="px-4 py-2 text-sm text-gray-700">{{ $risk['totals']['open_rate'] ?? 0 }}%</td>
                                                    <td class="px-4 py-2 text-sm text-gray-700">{{ $risk['totals']['bounce_rate'] ?? 0 }}%</td>
                                                    <td class="px-4 py-2 text-sm text-gray-700">{{ $risk['totals']['unsubscribe_rate'] ?? 0 }}%</td>
                                                    <td class="px-4 py-2 text-sm">
                                                        <div class="space-y-1">
                                                            @foreach(($risk['alerts'] ?? []) as $alert)
                                                                <span class="inline-flex items-center px-2 py-1 text-xs rounded {{ ($alert['level'] ?? '') === 'high' ? 'bg-rose-100 text-rose-700' : 'bg-amber-100 text-amber-700' }}">
                                                                    {{ $alert['code'] ?? 'alert' }}
                                                                </span>
                                                            @endforeach
                                                        </div>
                                                    </td>
                                                    <td class="px-4 py-2 text-sm text-gray-700">{{ count($risk['pending_alerts'] ?? []) }}</td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            @endif
                        </div>

                        <!-- Manager Weekly Delta -->
                        <div class="md:col-span-2 lg:col-span-3 bg-gray-50 rounded-lg shadow p-4">
                            <h3 class="text-lg font-semibold mb-4">Manager Weekly Delta</h3>
                            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                                <div class="bg-white rounded border p-4">
                                    <p class="text-xs text-gray-500">Processed (vs last week)</p>
                                    <p class="text-2xl font-semibold {{ ($weekly['processed_delta_percent'] ?? 0) >= 0 ? 'text-emerald-700' : 'text-rose-700' }}">
                                        {{ ($weekly['processed_delta_percent'] ?? 0) >= 0 ? '+' : '' }}{{ $weekly['processed_delta_percent'] ?? 0 }}%
                                    </p>
                                </div>
                                <div class="bg-white rounded border p-4">
                                    <p class="text-xs text-gray-500">Opens (vs last week)</p>
                                    <p class="text-2xl font-semibold {{ ($weekly['opens_delta_percent'] ?? 0) >= 0 ? 'text-emerald-700' : 'text-rose-700' }}">
                                        {{ ($weekly['opens_delta_percent'] ?? 0) >= 0 ? '+' : '' }}{{ $weekly['opens_delta_percent'] ?? 0 }}%
                                    </p>
                                </div>
                                <div class="bg-white rounded border p-4">
                                    <p class="text-xs text-gray-500">Clicks (vs last week)</p>
                                    <p class="text-2xl font-semibold {{ ($weekly['clicks_delta_percent'] ?? 0) >= 0 ? 'text-emerald-700' : 'text-rose-700' }}">
                                        {{ ($weekly['clicks_delta_percent'] ?? 0) >= 0 ? '+' : '' }}{{ $weekly['clicks_delta_percent'] ?? 0 }}%
                                    </p>
                                </div>
                            </div>
                        </div>

                        <!-- Rep Leaderboard -->
                        <div class="md:col-span-2 lg:col-span-3 bg-gray-50 rounded-lg shadow p-4">
                            <h3 class="text-lg font-semibold mb-4">Rep Leaderboard (This Week)</h3>
                            <div class="overflow-x-auto">
                                <table class="min-w-full divide-y divide-gray-200">
                                    <thead class="bg-white">
                                        <tr>
                                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Rep</th>
                                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Sent</th>
                                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Open %</th>
                                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Click %</th>
                                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Reply %</th>
                                        </tr>
                                    </thead>
                                    <tbody class="bg-white divide-y divide-gray-200">
                                        @forelse(($repLeaderboard ?? collect()) as $rep)
                                            <tr>
                                                <td class="px-4 py-2 text-sm text-gray-800">{{ $rep['rep_name'] }}</td>
                                                <td class="px-4 py-2 text-sm text-gray-700">{{ $rep['sent'] }}</td>
                                                <td class="px-4 py-2 text-sm text-gray-700">{{ $rep['open_rate'] }}%</td>
                                                <td class="px-4 py-2 text-sm text-gray-700">{{ $rep['click_rate'] }}%</td>
                                                <td class="px-4 py-2 text-sm text-gray-700">{{ $rep['reply_rate'] }}%</td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="5" class="px-4 py-2 text-sm text-gray-500">No rep performance data yet.</td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <!-- Alert Ops Scorecard -->
                        <div class="md:col-span-2 lg:col-span-3 bg-gray-50 rounded-lg shadow p-4">
                            <h3 class="text-lg font-semibold mb-4">Alert Ops Scorecard (Last {{ $alertOpsScorecard['window_days'] ?? 30 }} days)</h3>
                            <div class="mb-4 flex flex-wrap items-center gap-3">
                                <form method="GET" action="{{ route('dashboard') }}" class="flex items-center gap-2">
                                    <label for="alert_window_days" class="text-xs text-gray-600">Window</label>
                                    <select id="alert_window_days" name="alert_window_days" class="rounded border-gray-300 text-sm">
                                        @foreach([7, 30, 60, 90] as $d)
                                            <option value="{{ $d }}" {{ (int) ($alertWindowDays ?? 30) === $d ? 'selected' : '' }}>{{ $d }} days</option>
                                        @endforeach
                                    </select>
                                    <button type="submit" class="px-3 py-2 text-xs rounded bg-indigo-600 text-white hover:bg-indigo-700">Apply</button>
                                </form>
                                <a href="{{ url('/api/v1/campaigns/alerts/scorecard/export?window_days=' . ($alertWindowDays ?? 30)) }}"
                                   class="inline-flex items-center px-3 py-2 text-xs rounded bg-emerald-600 text-white hover:bg-emerald-700">
                                    Export Ops CSV
                                </a>
                            </div>
                            <div class="grid grid-cols-2 md:grid-cols-5 gap-4 mb-4">
                                <div class="bg-white rounded border p-3">
                                    <p class="text-xs text-gray-500">Total Alerts</p>
                                    <p class="text-xl font-semibold text-gray-900">{{ $alertOpsScorecard['total_alerts'] ?? 0 }}</p>
                                </div>
                                <div class="bg-white rounded border p-3">
                                    <p class="text-xs text-gray-500">MTTA (min)</p>
                                    <p class="text-xl font-semibold {{ (($alertOpsScorecard['mtta_minutes'] ?? 999999) <= 30) ? 'text-emerald-700' : 'text-indigo-700' }}">{{ $alertOpsScorecard['mtta_minutes'] ?? 'N/A' }}</p>
                                </div>
                                <div class="bg-white rounded border p-3">
                                    <p class="text-xs text-gray-500">MTTR (min)</p>
                                    <p class="text-xl font-semibold {{ (($alertOpsScorecard['mttr_minutes'] ?? 999999) <= 120) ? 'text-emerald-700' : 'text-amber-700' }}">{{ $alertOpsScorecard['mttr_minutes'] ?? 'N/A' }}</p>
                                </div>
                                <div class="bg-white rounded border p-3">
                                    <p class="text-xs text-gray-500">Escalation Rate</p>
                                    <p class="text-xl font-semibold text-rose-700">{{ $alertOpsScorecard['escalation_rate_percent'] ?? 0 }}%</p>
                                </div>
                                <div class="bg-white rounded border p-3">
                                    <p class="text-xs text-gray-500">Unresolved</p>
                                    <p class="text-xl font-semibold text-amber-700">{{ $alertOpsScorecard['unresolved_count'] ?? 0 }}</p>
                                </div>
                            </div>
                            <div class="overflow-x-auto">
                                <table class="min-w-full divide-y divide-gray-200">
                                    <thead class="bg-white">
                                        <tr>
                                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Aging Bucket</th>
                                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Count</th>
                                        </tr>
                                    </thead>
                                    <tbody class="bg-white divide-y divide-gray-200">
                                        <tr>
                                            <td class="px-4 py-2 text-sm text-gray-700">&lt; 4 hours</td>
                                            <td class="px-4 py-2 text-sm text-gray-700">{{ $alertOpsScorecard['aging_buckets']['lt_4h'] ?? 0 }}</td>
                                        </tr>
                                        <tr>
                                            <td class="px-4 py-2 text-sm text-gray-700">4 - 24 hours</td>
                                            <td class="px-4 py-2 text-sm text-gray-700">{{ $alertOpsScorecard['aging_buckets']['h4_24'] ?? 0 }}</td>
                                        </tr>
                                        <tr>
                                            <td class="px-4 py-2 text-sm text-gray-700">24 - 72 hours</td>
                                            <td class="px-4 py-2 text-sm text-gray-700">{{ $alertOpsScorecard['aging_buckets']['h24_72'] ?? 0 }}</td>
                                        </tr>
                                        <tr>
                                            <td class="px-4 py-2 text-sm text-gray-700">&gt; 72 hours</td>
                                            <td class="px-4 py-2 text-sm text-gray-700">{{ $alertOpsScorecard['aging_buckets']['gt_72h'] ?? 0 }}</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <!-- Owner Ops Leaderboard -->
                        <div class="md:col-span-2 lg:col-span-3 bg-gray-50 rounded-lg shadow p-4">
                            <h3 class="text-lg font-semibold mb-4">Owner Ops Leaderboard</h3>
                            <div class="overflow-x-auto">
                                <table class="min-w-full divide-y divide-gray-200">
                                    <thead class="bg-white">
                                        <tr>
                                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Owner</th>
                                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Alerts</th>
                                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">MTTA (min)</th>
                                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">MTTR (min)</th>
                                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Escalated</th>
                                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Unresolved</th>
                                        </tr>
                                    </thead>
                                    <tbody class="bg-white divide-y divide-gray-200">
                                        @forelse(($ownerOpsLeaderboard ?? collect()) as $owner)
                                            <tr>
                                                <td class="px-4 py-2 text-sm text-gray-800">{{ $owner['owner_name'] }}</td>
                                                <td class="px-4 py-2 text-sm text-gray-700">{{ $owner['alerts'] }}</td>
                                                <td class="px-4 py-2 text-sm text-gray-700">{{ $owner['mtta_minutes'] ?? 'N/A' }}</td>
                                                <td class="px-4 py-2 text-sm text-gray-700">{{ $owner['mttr_minutes'] ?? 'N/A' }}</td>
                                                <td class="px-4 py-2 text-sm text-gray-700">{{ $owner['escalated'] }}</td>
                                                <td class="px-4 py-2 text-sm text-gray-700">{{ $owner['unresolved'] }}</td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="6" class="px-4 py-2 text-sm text-gray-500">No owner metrics available.</td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <!-- SLA Breach Trend -->
                        <div class="md:col-span-2 lg:col-span-3 bg-gray-50 rounded-lg shadow p-4">
                            <h3 class="text-lg font-semibold mb-4">SLA Breach Trend (Last {{ $alertWindowDays ?? 30 }} Days)</h3>
                            <canvas id="slaBreachTrendChart" height="100"></canvas>
                        </div>

                    </div>
                </div>
            </div>
        </div>
    </div>

    @push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            // 1. Lead Trend Chart (Line)
            const trendCtx = document.getElementById('leadTrendChart').getContext('2d');
            new Chart(trendCtx, {
                type: 'line',
                data: {
                    labels: Object.keys(@json($trendData)),
                    datasets: [{
                        label: 'New Leads',
                        data: Object.values(@json($trendData)),
                        backgroundColor: 'rgba(54, 162, 235, 0.2)',
                        borderColor: 'rgba(54, 162, 235, 1)',
                        borderWidth: 2,
                        tension: 0.4
                    }]
                },
                options: {
                    scales: {
                        y: {
                            beginAtZero: true
                        }
                    },
                    responsive: true,
                    maintainAspectRatio: false
                }
            });

            // 2. Status Distribution Chart (Doughnut)
            const statusCtx = document.getElementById('statusDistributionChart').getContext('2d');
            new Chart(statusCtx, {
                type: 'doughnut',
                data: {
                    labels: Object.keys(@json($statusDistribution)),
                    datasets: [{
                        data: Object.values(@json($statusDistribution)),
                        backgroundColor: [
                            'rgba(255, 99, 132, 0.7)', 
                            'rgba(54, 162, 235, 0.7)',
                            'rgba(255, 206, 86, 0.7)', 
                            'rgba(75, 192, 192, 0.7)',
                            'rgba(153, 102, 255, 0.7)'
                        ]
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false
                }
            });

            // 3. Top Sources Chart (Bar)
            const sourcesCtx = document.getElementById('topSourcesChart').getContext('2d');
            new Chart(sourcesCtx, {
                type: 'bar',
                data: {
                    labels: Object.keys(@json($topSources)),
                    datasets: [{
                        label: 'Lead Count',
                        data: Object.values(@json($topSources)),
                        backgroundColor: 'rgba(75, 192, 192, 0.7)'
                    }]
                },
                options: {
                     indexAxis: 'y', // Horizontal Bar Chart
                     scales: {
                        x: {
                            beginAtZero: true
                        }
                    },
                    responsive: true,
                    maintainAspectRatio: false
                }
            });

            // 4. SLA Breach Trend
            const slaCanvas = document.getElementById('slaBreachTrendChart');
            if (slaCanvas) {
                const trend = @json($slaBreachTrend ?? []);
                new Chart(slaCanvas, {
                    type: 'line',
                    data: {
                        labels: Object.keys(trend),
                        datasets: [{
                            label: 'Escalated Alerts',
                            data: Object.values(trend),
                            borderColor: 'rgba(244, 63, 94, 1)',
                            backgroundColor: 'rgba(244, 63, 94, 0.15)',
                            borderWidth: 2,
                            tension: 0.3,
                            fill: false,
                        }]
                    },
                    options: {
                        scales: {
                            y: { beginAtZero: true, ticks: { precision: 0 } }
                        },
                        responsive: true,
                        maintainAspectRatio: false
                    }
                });
            }
        });
    </script>
    @endpush
</x-app-layout>
