<x-app-layout>
    <x-slot name="header">
        <h2 class="font-bold text-2xl text-gray-900 leading-tight">Audit log</h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-4">
            <form method="GET" action="{{ route('audit.index') }}" class="bg-white shadow-sm ring-1 ring-gray-200 rounded-xl p-4">
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-5">
                    <div>
                        <label for="entity" class="block text-xs font-semibold uppercase tracking-wide text-gray-600">Entity</label>
                        <select id="entity" name="entity" class="mt-1 block w-full rounded-lg border-gray-300 text-sm shadow-sm">
                            <option value="">All</option>
                            @foreach (['shipment' => 'Shipment', 'carrier' => 'Carrier', 'location' => 'Location', 'scenario' => 'Scenario', 'exception' => 'Exception', 'auth' => 'Sign-in'] as $value => $label)
                                <option value="{{ $value }}" @selected(($filters['entity'] ?? '') === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="action" class="block text-xs font-semibold uppercase tracking-wide text-gray-600">Action</label>
                        <select id="action" name="action" class="mt-1 block w-full rounded-lg border-gray-300 text-sm shadow-sm">
                            <option value="">All</option>
                            @foreach ($actions as $action)
                                <option value="{{ $action }}" @selected(($filters['action'] ?? '') === $action)>{{ $action }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="user_id" class="block text-xs font-semibold uppercase tracking-wide text-gray-600">User ID</label>
                        <input id="user_id" name="user_id" type="number" min="1" value="{{ $filters['user_id'] ?? '' }}" class="mt-1 block w-full rounded-lg border-gray-300 text-sm shadow-sm">
                    </div>
                    <div>
                        <label for="date_from" class="block text-xs font-semibold uppercase tracking-wide text-gray-600">From</label>
                        <input id="date_from" name="date_from" type="date" value="{{ $filters['date_from'] ?? '' }}" class="mt-1 block w-full rounded-lg border-gray-300 text-sm shadow-sm">
                    </div>
                    <div>
                        <label for="date_to" class="block text-xs font-semibold uppercase tracking-wide text-gray-600">To</label>
                        <input id="date_to" name="date_to" type="date" value="{{ $filters['date_to'] ?? '' }}" class="mt-1 block w-full rounded-lg border-gray-300 text-sm shadow-sm">
                    </div>
                </div>
                @if ($errors->any())
                    <ul class="mt-3 text-sm text-red-600">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                @endif
                <div class="mt-4 flex items-center gap-3">
                    <button type="submit" class="inline-flex items-center px-4 py-2 bg-indigo-600 border border-transparent rounded-lg font-semibold text-sm text-white shadow-sm hover:bg-indigo-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2 transition">Apply</button>
                    <a href="{{ route('audit.index') }}" class="text-sm text-gray-600 hover:underline">Reset</a>
                </div>
            </form>

            <div class="bg-white shadow-sm ring-1 ring-gray-200 rounded-xl overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50 text-left text-xs font-semibold uppercase tracking-wide text-gray-600">
                        <tr>
                            <th class="px-4 py-3">Time</th>
                            <th class="px-4 py-3">User</th>
                            <th class="px-4 py-3">Action</th>
                            <th class="px-4 py-3">Entity</th>
                            <th class="px-4 py-3">Changes</th>
                            <th class="px-4 py-3">IP</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($logs as $log)
                            <tr class="align-top">
                                <td class="px-4 py-3 whitespace-nowrap">{{ $log->created_at->format('d M Y H:i:s') }}</td>
                                <td class="px-4 py-3">{{ $log->user?->name ?? 'System / guest' }}</td>
                                <td class="px-4 py-3"><span class="rounded bg-gray-100 px-2 py-0.5 text-xs font-medium text-gray-700">{{ $log->action }}</span></td>
                                <td class="px-4 py-3">{{ $log->entityLabel() }}@if ($log->auditable_id) #{{ $log->auditable_id }}@endif</td>
                                <td class="px-4 py-3 text-xs text-gray-600">
                                    @foreach (array_keys(($log->new_values ?? []) + ($log->old_values ?? [])) as $key)
                                        <div>
                                            <span class="font-medium">{{ $key }}</span>:
                                            @if ($log->old_values !== null && array_key_exists($key, $log->old_values))
                                                <span class="text-red-600 line-through">{{ \Illuminate\Support\Str::limit(is_scalar($log->old_values[$key]) || $log->old_values[$key] === null ? (string) $log->old_values[$key] : json_encode($log->old_values[$key]), 60) }}</span>
                                            @endif
                                            @if ($log->new_values !== null && array_key_exists($key, $log->new_values))
                                                <span class="text-green-700">{{ \Illuminate\Support\Str::limit(is_scalar($log->new_values[$key]) || $log->new_values[$key] === null ? (string) $log->new_values[$key] : json_encode($log->new_values[$key]), 60) }}</span>
                                            @endif
                                        </div>
                                    @endforeach
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap text-gray-500">{{ $log->ip_address }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-4 py-6 text-center text-gray-500">No audit entries match.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div>{{ $logs->links() }}</div>
        </div>
    </div>
</x-app-layout>
