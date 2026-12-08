<div id="eta" class="bg-white shadow-sm ring-1 ring-gray-200 rounded-xl p-6">
    <div class="flex items-center justify-between">
        <h3 class="font-semibold text-gray-800">ETA &amp; delay</h3>
        @if ($eta['cancelled'])
            <span class="inline-flex rounded-full bg-gray-100 px-2 py-1 text-xs font-semibold text-gray-800">Cancelled</span>
        @elseif ($eta['is_delayed'])
            <x-severity-badge :severity="$eta['severity']" label="Delayed" />
        @else
            <span class="inline-flex rounded-full bg-green-100 px-2 py-1 text-xs font-semibold text-green-800">On time</span>
        @endif
    </div>

    <dl class="mt-4 grid grid-cols-1 gap-4 text-sm sm:grid-cols-4">
        <div>
            <dt class="text-gray-500">Expected arrival</dt>
            <dd class="font-medium text-gray-900">{{ $eta['expected_at']->format('d M Y H:i') }}</dd>
        </div>
        <div>
            <dt class="text-gray-500">{{ $eta['effective_label'] }}</dt>
            <dd class="font-medium text-gray-900">{{ $eta['effective_at']->format('d M Y H:i') }}</dd>
        </div>
        <div>
            <dt class="text-gray-500">Delay</dt>
            <dd class="font-medium text-gray-900">{{ $eta['is_delayed'] ? $eta['delay_human'] : '—' }}</dd>
        </div>
        <div>
            <dt class="text-gray-500">Scenario threshold</dt>
            <dd class="font-medium text-gray-900">{{ $eta['threshold_hours'] }} h</dd>
        </div>
    </dl>

    <p class="mt-4 rounded-md bg-gray-50 p-3 text-sm text-gray-700">{{ $eta['summary'] }}</p>

    @if ($canUpdateEta)
        <form method="POST" action="{{ route('shipments.eta.update', $shipment) }}" class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-3">
            @csrf
            @method('PATCH')

            <div>
                <x-input-label for="estimated_arrival_at" value="New estimated arrival" />
                <x-text-input id="estimated_arrival_at" name="estimated_arrival_at" type="datetime-local" class="mt-1 block w-full" :value="old('estimated_arrival_at', $shipment->estimated_arrival_at->format('Y-m-d\TH:i'))" required />
                <x-input-error :messages="$errors->get('estimated_arrival_at')" class="mt-2" />
            </div>

            <div class="sm:col-span-2">
                <x-input-label for="reason" value="Reason" />
                <x-text-input id="reason" name="reason" type="text" class="mt-1 block w-full" :value="old('reason')" required />
                <x-input-error :messages="$errors->get('reason')" class="mt-2" />
            </div>

            <div class="sm:col-span-3">
                <x-primary-button>Update ETA</x-primary-button>
            </div>
        </form>
    @endif
</div>
