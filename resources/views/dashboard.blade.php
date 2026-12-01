<x-app-layout>
    <x-slot name="header">
        <h2 class="font-bold text-2xl text-gray-900 leading-tight">Dashboard</h2>
    </x-slot>

    @php($k = $summary['kpis'])

    <div class="py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            <div class="grid grid-cols-2 gap-4 lg:grid-cols-5">
                <x-kpi-card label="Active shipments" :value="$k['active']" :note="$k['total'].' in total'" tone="brand" icon="box" />
                <x-kpi-card label="Delivered" :value="$k['delivered']" tone="green" icon="check" />
                <x-kpi-card label="On-time rate" :value="$k['on_time_rate'] === null ? '—' : $k['on_time_rate'].'%'" note="of delivered shipments" tone="brand" icon="clock" />
                <x-kpi-card label="Delayed (active)" :value="$k['delayed_active']" tone="red" icon="alert" :alert="$k['delayed_active'] > 0 ? 'Needs attention' : null" note="No active delays" />
                <x-kpi-card label="Open exceptions" :value="$k['open_exceptions']" tone="amber" icon="flag" :alert="$k['open_exceptions'] > 0 ? 'Awaiting action' : null" note="All clear" />
            </div>

            <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
                <div class="bg-white shadow-sm ring-1 ring-gray-200 rounded-xl p-5">
                    <h3 class="font-semibold text-gray-800">Shipments by status</h3>
                    <div class="mt-3" style="height: 16rem"><canvas id="chart-status" role="img" aria-label="Shipments by status"></canvas></div>
                </div>
                <div class="bg-white shadow-sm ring-1 ring-gray-200 rounded-xl p-5">
                    <h3 class="font-semibold text-gray-800">Shipments created, last 6 months</h3>
                    <div class="mt-3" style="height: 16rem"><canvas id="chart-monthly" role="img" aria-label="Shipments created per month"></canvas></div>
                </div>
                <div class="bg-white shadow-sm ring-1 ring-gray-200 rounded-xl p-5">
                    <h3 class="font-semibold text-gray-800">Exceptions by type</h3>
                    <div class="mt-3" style="height: 16rem"><canvas id="chart-exceptions" role="img" aria-label="Exceptions by type"></canvas></div>
                </div>
            </div>

            <p id="chart-fallback" class="hidden rounded-lg bg-amber-50 px-4 py-3 text-sm text-amber-800 ring-1 ring-amber-200">
                Charts could not be loaded. Run <code>npm install chart.js</code> and restart <code>npm run dev</code>. The figures above and below are not affected.
            </p>

            <div class="bg-white shadow-sm ring-1 ring-gray-200 rounded-xl overflow-x-auto">
                <div class="px-6 py-4 font-semibold text-gray-800">Scenario KPIs</div>
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50 text-left text-xs font-semibold uppercase tracking-wide text-gray-600">
                        <tr>
                            <th class="px-4 py-3">Scenario</th>
                            <th class="px-4 py-3">Delay threshold</th>
                            <th class="px-4 py-3">Shipments</th>
                            <th class="px-4 py-3">Delayed</th>
                            <th class="px-4 py-3">On-time rate</th>
                            <th class="px-4 py-3">Avg delay</th>
                            <th class="px-4 py-3">Avg exception resolution</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($summary['scenarios'] as $row)
                            <tr>
                                <td class="px-4 py-3">
                                    <div class="font-medium text-gray-900">{{ $row['code'] }} · {{ $row['name'] }}</div>
                                    <div class="text-xs text-gray-500">{{ $row['route_label'] }}</div>
                                    <div class="text-xs text-indigo-600">Primary KPI: {{ $row['kpi_label'] }}</div>
                                </td>
                                <td class="px-4 py-3">{{ $row['threshold_hours'] }} h</td>
                                <td class="px-4 py-3">{{ $row['total'] }}</td>
                                <td class="px-4 py-3">{{ $row['delayed'] }}</td>
                                <td class="px-4 py-3 {{ $row['kpi'] === 'on_time_rate' ? 'font-semibold text-indigo-700' : '' }}">{{ $row['on_time_rate'] === null ? '—' : $row['on_time_rate'].'%' }}</td>
                                <td class="px-4 py-3 {{ $row['kpi'] === 'avg_delay_duration' ? 'font-semibold text-indigo-700' : '' }}">{{ $row['avg_delay_human'] ?? '—' }}</td>
                                <td class="px-4 py-3 {{ $row['kpi'] === 'exception_resolution_time' ? 'font-semibold text-indigo-700' : '' }}">{{ $row['avg_resolution_human'] ?? '—' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="px-4 py-6 text-center text-gray-500">No data yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="bg-white shadow-sm ring-1 ring-gray-200 rounded-xl overflow-x-auto">
                <div class="px-6 py-4 font-semibold text-gray-800">Needs attention: most delayed active shipments</div>
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($summary['attention'] as $shipment)
                            <tr>
                                <td class="px-4 py-3 font-medium"><a href="{{ route('shipments.show', $shipment) }}" class="text-indigo-600 hover:underline">{{ $shipment->shipment_number }}</a></td>
                                <td class="px-4 py-3">{{ $shipment->customer->name }}</td>
                                <td class="px-4 py-3">{{ $shipment->scenario->code }}</td>
                                <td class="px-4 py-3"><x-severity-badge :severity="$shipment->delay_severity" /></td>
                                <td class="px-4 py-3">{{ intdiv($shipment->delay_minutes, 60) }} h {{ str_pad((string) ($shipment->delay_minutes % 60), 2, '0', STR_PAD_LEFT) }} min late</td>
                            </tr>
                        @empty
                            <tr><td class="px-4 py-6 text-center text-gray-500">No delayed shipments right now.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script nonce="{{ $cspNonce ?? '' }}">
        document.addEventListener('DOMContentLoaded', function () {
            const charts = @json($summary['charts']);

            if (typeof window.Chart === 'undefined') {
                document.getElementById('chart-fallback').classList.remove('hidden');
                return;
            }

            Chart.defaults.font.family = "Figtree, ui-sans-serif, system-ui, sans-serif";
            Chart.defaults.font.size = 12;
            Chart.defaults.color = '#46566D';

            const grid = { color: '#D9E2EE' };
            const integerAxis = { beginAtZero: true, ticks: { precision: 0 }, grid: grid };

            const statusLabels = charts.status.labels.map(function (label, i) {
                return label + ' (' + charts.status.values[i] + ')';
            });

            new Chart(document.getElementById('chart-status'), {
                type: 'doughnut',
                data: { labels: statusLabels, datasets: [{ data: charts.status.values, backgroundColor: charts.status.colors, borderColor: '#FFFFFF', borderWidth: 3, hoverOffset: 6 }] },
                options: { maintainAspectRatio: false, cutout: '62%', plugins: { legend: { position: 'bottom', labels: { usePointStyle: true, pointStyle: 'rectRounded', boxWidth: 10, padding: 14 } } } }
            });

            new Chart(document.getElementById('chart-monthly'), {
                type: 'line',
                data: { labels: charts.monthly.labels, datasets: [{ label: 'Shipments', data: charts.monthly.values, borderColor: '#0A64A8', backgroundColor: 'rgba(10, 100, 168, 0.12)', fill: true, borderWidth: 3, pointStyle: 'rectRot', pointRadius: 6, pointHoverRadius: 8, pointBackgroundColor: '#FFFFFF', pointBorderColor: '#0A64A8', pointBorderWidth: 2, tension: 0.25 }] },
                options: { maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { y: integerAxis, x: { grid: { display: false } } } }
            });

            new Chart(document.getElementById('chart-exceptions'), {
                type: 'bar',
                data: { labels: charts.exceptions.labels, datasets: [{ label: 'Exceptions', data: charts.exceptions.values, backgroundColor: '#E69F00', borderColor: '#965F00', borderWidth: 2, borderRadius: 6, maxBarThickness: 48 }] },
                options: { maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { y: integerAxis, x: { grid: { display: false } } } }
            });
       });
    </script>
</x-app-layout>
