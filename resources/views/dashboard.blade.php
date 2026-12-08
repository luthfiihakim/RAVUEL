<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Dashboard</h2>
    </x-slot>

    @php($k = $summary['kpis'])

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            <div class="grid grid-cols-2 gap-4 lg:grid-cols-5">
                <div class="bg-white shadow-sm sm:rounded-lg p-5">
                    <div class="text-xs font-semibold uppercase text-gray-500">Active shipments</div>
                    <div class="mt-2 text-3xl font-semibold text-gray-900">{{ $k['active'] }}</div>
                    <div class="text-xs text-gray-500">{{ $k['total'] }} in total</div>
                </div>
                <div class="bg-white shadow-sm sm:rounded-lg p-5">
                    <div class="text-xs font-semibold uppercase text-gray-500">Delivered</div>
                    <div class="mt-2 text-3xl font-semibold text-gray-900">{{ $k['delivered'] }}</div>
                </div>
                <div class="bg-white shadow-sm sm:rounded-lg p-5">
                    <div class="text-xs font-semibold uppercase text-gray-500">On-time rate</div>
                    <div class="mt-2 text-3xl font-semibold text-gray-900">{{ $k['on_time_rate'] === null ? '—' : $k['on_time_rate'].'%' }}</div>
                    <div class="text-xs text-gray-500">of delivered shipments</div>
                </div>
                <div class="bg-white shadow-sm sm:rounded-lg p-5">
                    <div class="text-xs font-semibold uppercase text-gray-500">Delayed (active)</div>
                    <div class="mt-2 text-3xl font-semibold {{ $k['delayed_active'] > 0 ? 'text-red-600' : 'text-gray-900' }}">{{ $k['delayed_active'] }}</div>
                </div>
                <div class="bg-white shadow-sm sm:rounded-lg p-5">
                    <div class="text-xs font-semibold uppercase text-gray-500">Open exceptions</div>
                    <div class="mt-2 text-3xl font-semibold {{ $k['open_exceptions'] > 0 ? 'text-amber-600' : 'text-gray-900' }}">{{ $k['open_exceptions'] }}</div>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
                <div class="bg-white shadow-sm sm:rounded-lg p-5">
                    <h3 class="font-semibold text-gray-800">Shipments by status</h3>
                    <div class="mt-3" style="height: 16rem"><canvas id="chart-status" role="img" aria-label="Shipments by status"></canvas></div>
                </div>
                <div class="bg-white shadow-sm sm:rounded-lg p-5">
                    <h3 class="font-semibold text-gray-800">Shipments created, last 6 months</h3>
                    <div class="mt-3" style="height: 16rem"><canvas id="chart-monthly" role="img" aria-label="Shipments created per month"></canvas></div>
                </div>
                <div class="bg-white shadow-sm sm:rounded-lg p-5">
                    <h3 class="font-semibold text-gray-800">Exceptions by type</h3>
                    <div class="mt-3" style="height: 16rem"><canvas id="chart-exceptions" role="img" aria-label="Exceptions by type"></canvas></div>
                </div>
            </div>

            <p id="chart-fallback" class="hidden rounded-md bg-amber-50 px-4 py-3 text-sm text-amber-800">
                Charts could not be loaded. Run <code>npm install chart.js</code> and restart <code>npm run dev</code>. The figures above and below are not affected.
            </p>

            <div class="bg-white shadow-sm sm:rounded-lg overflow-x-auto">
                <div class="px-6 py-4 font-semibold text-gray-800">Scenario KPIs</div>
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50 text-left text-xs font-semibold uppercase text-gray-500">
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

            <div class="bg-white shadow-sm sm:rounded-lg overflow-x-auto">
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

            const grid = { color: '#e5e7eb' };
            const integerAxis = { beginAtZero: true, ticks: { precision: 0 }, grid: grid };

            new Chart(document.getElementById('chart-status'), {
                type: 'doughnut',
                data: { labels: charts.status.labels, datasets: [{ data: charts.status.values, backgroundColor: charts.status.colors, borderWidth: 1 }] },
                options: { maintainAspectRatio: false, plugins: { legend: { position: 'bottom' } } }
            });

            new Chart(document.getElementById('chart-monthly'), {
                type: 'line',
                data: { labels: charts.monthly.labels, datasets: [{ label: 'Shipments', data: charts.monthly.values, borderColor: '#4f46e5', backgroundColor: '#4f46e5', tension: 0.25 }] },
                options: { maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { y: integerAxis, x: { grid: { display: false } } } }
            });

            new Chart(document.getElementById('chart-exceptions'), {
                type: 'bar',
                data: { labels: charts.exceptions.labels, datasets: [{ label: 'Exceptions', data: charts.exceptions.values, backgroundColor: '#d97706' }] },
                options: { maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { y: integerAxis, x: { grid: { display: false } } } }
            });
       });
    </script>
</x-app-layout>
