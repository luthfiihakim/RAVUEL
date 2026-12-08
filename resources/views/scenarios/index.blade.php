<x-app-layout>
    <x-slot name="header">
        <h2 class="font-bold text-2xl text-gray-900 leading-tight">Scenarios</h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <x-flash />

            <div class="bg-white shadow-sm ring-1 ring-gray-200 rounded-xl overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50 text-left text-xs font-semibold uppercase tracking-wide text-gray-600">
                        <tr>
                            <th class="px-4 py-3">Code</th>
                            <th class="px-4 py-3">Name</th>
                            <th class="px-4 py-3">Route</th>
                            <th class="px-4 py-3">Delay threshold</th>
                            <th class="px-4 py-3">Main exception</th>
                            <th class="px-4 py-3">KPI</th>
                            <th class="px-4 py-3">Active</th>
                            <th class="px-4 py-3">Shipments</th>
                            <th class="px-4 py-3"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach ($scenarios as $scenario)
                            <tr>
                                <td class="px-4 py-3 font-medium text-gray-900">{{ $scenario->code }}</td>
                                <td class="px-4 py-3">{{ $scenario->name }}</td>
                                <td class="px-4 py-3">{{ $scenario->route_label }}</td>
                                <td class="px-4 py-3">{{ $scenario->delay_threshold_hours }} h</td>
                                <td class="px-4 py-3">{{ $scenario->primary_exception_type->label() }}</td>
                                <td class="px-4 py-3">{{ $scenario->kpi->label() }}</td>
                                <td class="px-4 py-3">{{ $scenario->is_active ? 'Yes' : 'No' }}</td>
                                <td class="px-4 py-3">{{ $scenario->shipments_count }}</td>
                                <td class="px-4 py-3 text-right">
                                    @can('update', $scenario)
                                        <a href="{{ route('scenarios.edit', $scenario) }}" class="text-indigo-600 hover:underline">Edit</a>
                                    @endcan
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-app-layout>
