<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-bold text-2xl text-gray-900 leading-tight">Shipments</h2>
            @can('create', \App\Models\Shipment::class)
                <a href="{{ route('shipments.create') }}" class="inline-flex items-center px-4 py-2 bg-indigo-600 border border-transparent rounded-lg font-semibold text-sm text-white shadow-sm hover:bg-indigo-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2 transition">New shipment</a>
            @endcan
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <x-flash />

            <form method="GET" action="{{ route('shipments.index') }}" class="bg-white shadow-sm ring-1 ring-gray-200 rounded-xl p-4 mb-4">
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
                    <div class="lg:col-span-2">
                        <label for="search" class="block text-xs font-semibold uppercase tracking-wide text-gray-600">Search</label>
                        <input id="search" name="search" type="text" value="{{ $filters['search'] ?? '' }}" placeholder="Shipment number, cargo, customer" class="mt-1 block w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                    </div>
                    <div>
                        <label for="status" class="block text-xs font-semibold uppercase tracking-wide text-gray-600">Status</label>
                        <select id="status" name="status" class="mt-1 block w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            <option value="">All</option>
                            @foreach ($statuses as $status)
                                <option value="{{ $status->value }}" @selected(($filters['status'] ?? '') === $status->value)>{{ $status->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="is_delayed" class="block text-xs font-semibold uppercase tracking-wide text-gray-600">Delay</label>
                        <select id="is_delayed" name="is_delayed" class="mt-1 block w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            <option value="">Any</option>
                            <option value="1" @selected(($filters['is_delayed'] ?? '') === '1' || ($filters['is_delayed'] ?? null) === true)>Delayed</option>
                            <option value="0" @selected(($filters['is_delayed'] ?? '') === '0' || ($filters['is_delayed'] ?? null) === false)>On time</option>
                        </select>
                    </div>
                    <div>
                        <label for="carrier_id" class="block text-xs font-semibold uppercase tracking-wide text-gray-600">Carrier</label>
                        <select id="carrier_id" name="carrier_id" class="mt-1 block w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            <option value="">All</option>
                            @foreach ($carriers as $carrier)
                                <option value="{{ $carrier->id }}" @selected((string) ($filters['carrier_id'] ?? '') === (string) $carrier->id)>{{ $carrier->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="scenario_id" class="block text-xs font-semibold uppercase tracking-wide text-gray-600">Scenario</label>
                        <select id="scenario_id" name="scenario_id" class="mt-1 block w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            <option value="">All</option>
                            @foreach ($scenarios as $scenario)
                                <option value="{{ $scenario->id }}" @selected((string) ($filters['scenario_id'] ?? '') === (string) $scenario->id)>{{ $scenario->code }} · {{ $scenario->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="date_from" class="block text-xs font-semibold uppercase tracking-wide text-gray-600">Arrival from</label>
                        <input id="date_from" name="date_from" type="date" value="{{ $filters['date_from'] ?? '' }}" class="mt-1 block w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                    </div>
                    <div>
                        <label for="date_to" class="block text-xs font-semibold uppercase tracking-wide text-gray-600">Arrival to</label>
                        <input id="date_to" name="date_to" type="date" value="{{ $filters['date_to'] ?? '' }}" class="mt-1 block w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                    </div>
                    <div>
                        <label for="sort" class="block text-xs font-semibold uppercase tracking-wide text-gray-600">Sort by</label>
                        <select id="sort" name="sort" class="mt-1 block w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            @foreach (['-created_at' => 'Newest first', 'created_at' => 'Oldest first', 'expected_arrival_at' => 'Arrival, earliest', '-expected_arrival_at' => 'Arrival, latest', '-delay_minutes' => 'Most delayed', 'shipment_number' => 'Shipment number'] as $value => $label)
                                <option value="{{ $value }}" @selected(($filters['sort'] ?? '-created_at') === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="per_page" class="block text-xs font-semibold uppercase tracking-wide text-gray-600">Per page</label>
                        <select id="per_page" name="per_page" class="mt-1 block w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            @foreach ([10, 25, 50] as $size)
                                <option value="{{ $size }}" @selected((int) ($filters['per_page'] ?? 10) === $size)>{{ $size }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                @if ($errors->any())
                    <ul class="mt-3 text-sm text-red-600">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                @endif

                <div class="mt-4 flex items-center gap-3">
                    <button type="submit" class="inline-flex items-center px-4 py-2 bg-indigo-600 border border-transparent rounded-lg font-semibold text-sm text-white shadow-sm hover:bg-indigo-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2 transition">Apply</button>
                    @if ($hasFilters)
                        <a href="{{ route('shipments.index') }}" class="text-sm text-gray-600 hover:underline">Reset</a>
                    @endif
                    <span class="ms-auto text-sm text-gray-500">{{ $shipments->total() }} {{ \Illuminate\Support\Str::plural('shipment', $shipments->total()) }}</span>
                </div>
            </form>

            <div class="bg-white shadow-sm ring-1 ring-gray-200 rounded-xl overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50 text-left text-xs font-semibold uppercase tracking-wide text-gray-600">
                        <tr>
                            <th class="px-4 py-3">Shipment</th>
                            <th class="px-4 py-3">Customer</th>
                            <th class="px-4 py-3">Route</th>
                            <th class="px-4 py-3">Carrier</th>
                            <th class="px-4 py-3">Scenario</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3">Delay</th>
                            <th class="px-4 py-3">Expected arrival</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($shipments as $shipment)
                            <tr>
                                <td class="px-4 py-3 font-medium">
                                    <a href="{{ route('shipments.show', $shipment) }}" class="text-indigo-600 hover:underline">{{ $shipment->shipment_number }}</a>
                                </td>
                                <td class="px-4 py-3">{{ $shipment->customer->name }}</td>
                                <td class="px-4 py-3">{{ $shipment->origin->code }} → {{ $shipment->destination->code }}</td>
                                <td class="px-4 py-3">{{ $shipment->carrier->name }}</td>
                                <td class="px-4 py-3">{{ $shipment->scenario->code }}</td>
                                <td class="px-4 py-3"><x-status-badge :status="$shipment->current_status" /></td>
                                <td class="px-4 py-3">
                                    @if ($shipment->is_delayed)
                                        <x-severity-badge :severity="$shipment->delay_severity" />
                                    @else
                                        <span class="text-gray-500">—</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3">{{ $shipment->expected_arrival_at->format('d M Y H:i') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="px-4 py-6 text-center text-gray-500">No shipments match your search.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-4">{{ $shipments->links() }}</div>
        </div>
    </div>
</x-app-layout>
