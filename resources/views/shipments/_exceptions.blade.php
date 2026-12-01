<div id="exceptions" class="bg-white shadow-sm ring-1 ring-gray-200 rounded-xl p-6">
    <h3 class="font-semibold text-gray-800">Exceptions</h3>

    <div class="mt-4 space-y-4">
        @forelse ($shipment->exceptions as $exception)
            @php
                $statusClasses = match ($exception->status->value) {
                    'OPEN' => 'bg-red-100 text-red-800',
                    'INVESTIGATING' => 'bg-yellow-100 text-yellow-800',
                    'RESOLVED' => 'bg-green-100 text-green-800',
                };
            @endphp

            <div class="rounded-md border border-gray-200 p-4">
                <div class="flex flex-wrap items-center gap-2 text-sm">
                    <span class="font-medium text-gray-900">{{ $exception->type->label() }}</span>
                    <x-severity-badge :severity="$exception->severity" />
                    <span class="inline-flex rounded-full px-2 py-1 text-xs font-semibold {{ $statusClasses }}">{{ $exception->status->label() }}</span>
                    <span class="text-gray-500">Detected {{ $exception->detected_at->format('d M Y H:i') }}</span>
                </div>

                <p class="mt-2 text-sm text-gray-700">{{ $exception->description }}</p>
                <p class="mt-1 text-xs text-gray-500">Reported by {{ $exception->reporter->name }}</p>

                @if ($exception->resolved_at)
                    <p class="mt-2 text-sm text-gray-700">
                        <span class="font-medium">Resolved {{ $exception->resolved_at->format('d M Y H:i') }}</span>
                        by {{ $exception->resolver?->name ?? 'unknown' }}: {{ $exception->resolution_notes }}
                    </p>
                @endif

                @can('update', $exception)
                    <form method="POST" action="{{ route('exceptions.update', $exception) }}" class="mt-3 grid grid-cols-1 gap-3 sm:grid-cols-4">
                        @csrf
                        @method('PATCH')

                        <div>
                            <label class="block text-xs font-medium text-gray-600">Change status</label>
                            <select name="status" class="mt-1 block w-full border-gray-300 rounded-lg shadow-sm text-sm">
                                @foreach ($exception->status->allowedTransitions() as $next)
                                    <option value="{{ $next->value }}">{{ $next->label() }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="sm:col-span-2">
                            <label class="block text-xs font-medium text-gray-600">Resolution notes (required when resolving)</label>
                            <input name="resolution_notes" type="text" class="mt-1 block w-full border-gray-300 rounded-lg shadow-sm text-sm">
                        </div>

                        <div class="flex items-end">
                            <x-secondary-button type="submit">Update</x-secondary-button>
                        </div>
                    </form>
                @endcan
            </div>
        @empty
            <p class="text-sm text-gray-500">No exceptions recorded for this shipment.</p>
        @endforelse
    </div>

    @php
        $exceptionErrors = $errors->getBag('exception');
        $fromException = old('_form') === 'exception';
    @endphp

    @foreach (['status', 'resolution_notes'] as $field)
        @foreach ($exceptionErrors->get($field) as $message)
            <p class="mt-3 text-sm text-red-600">{{ $message }}</p>
        @endforeach
    @endforeach

    @if ($canManageExceptions)
        <form method="POST" action="{{ route('shipments.exceptions.store', $shipment) }}" class="mt-6 grid grid-cols-1 gap-4 border-t border-gray-100 pt-4 sm:grid-cols-3">
            @csrf
            <input type="hidden" name="_form" value="exception">

            <div>
                <x-input-label for="exception_type" value="Exception type" />
                <select id="exception_type" name="type" class="mt-1 block w-full border-gray-300 rounded-lg shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                    @foreach (\App\Enums\ExceptionType::cases() as $type)
                        <option value="{{ $type->value }}" @selected($fromException && old('type') === $type->value)>{{ $type->label() }}</option>
                    @endforeach
                </select>
                <x-input-error :messages="$exceptionErrors->get('type')" class="mt-2" />
            </div>

            <div>
                <x-input-label for="exception_severity" value="Severity" />
                <select id="exception_severity" name="severity" class="mt-1 block w-full border-gray-300 rounded-lg shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                    @foreach (\App\Enums\Severity::cases() as $severity)
                        <option value="{{ $severity->value }}" @selected($fromException && old('severity') === $severity->value)>{{ $severity->label() }}</option>
                    @endforeach
                </select>
                <x-input-error :messages="$exceptionErrors->get('severity')" class="mt-2" />
            </div>

            <div class="sm:col-span-3">
                <x-input-label for="exception_description" value="Description" />
                <textarea id="exception_description" name="description" rows="2" class="mt-1 block w-full border-gray-300 rounded-lg shadow-sm focus:border-indigo-500 focus:ring-indigo-500" required>{{ $fromException ? old('description') : '' }}</textarea>
                <x-input-error :messages="$exceptionErrors->get('description')" class="mt-2" />
            </div>

            <div class="sm:col-span-3">
                <x-primary-button>Open exception</x-primary-button>
            </div>
        </form>
    @endif
</div>
