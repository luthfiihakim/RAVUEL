@php
    $fromTracking = old('_form') === 'tracking';
@endphp

<div class="bg-white shadow-sm ring-1 ring-gray-200 rounded-xl p-6">
    <h3 class="font-semibold text-gray-800">Add tracking event</h3>

    <form method="POST" action="{{ route('shipments.tracking.store', $shipment) }}" class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
        @csrf
        <input type="hidden" name="_form" value="tracking">

        <div>
            <x-input-label for="event_type" value="Event type" />
            <select id="event_type" name="event_type" class="mt-1 block w-full border-gray-300 rounded-lg shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                <option value="STATUS_CHANGE" @selected(($fromTracking ? old('event_type') : 'STATUS_CHANGE') === 'STATUS_CHANGE')>Status change</option>
                <option value="CHECKPOINT" @selected(($fromTracking && old('event_type') === 'CHECKPOINT'))>Checkpoint (position update)</option>
            </select>
            <x-input-error :messages="$errors->get('event_type')" class="mt-2" />
        </div>

        <div id="status-wrapper">
            <x-input-label for="status" value="New status" />
            <select id="status" name="status" class="mt-1 block w-full border-gray-300 rounded-lg shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                @foreach ($allowedStatuses as $status)
                    <option value="{{ $status->value }}" @selected(($fromTracking && old('status') === $status->value))>{{ $status->label() }}</option>
                @endforeach
            </select>
            <x-input-error :messages="$errors->get('status')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="occurred_at" value="Occurred at" />
            <x-text-input id="occurred_at" name="occurred_at" type="datetime-local" class="mt-1 block w-full" :value="($fromTracking ? old('occurred_at') : null) ?? now()->format('Y-m-d\TH:i')" required />
            <x-input-error :messages="$errors->get('occurred_at')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="location_id" value="Known location (optional)" />
            <select id="location_id" name="location_id" class="mt-1 block w-full border-gray-300 rounded-lg shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                <option value="">None</option>
                @foreach ($locations as $location)
                    <option value="{{ $location->id }}" @selected(($fromTracking && (string) old('location_id') === (string) $location->id))>{{ $location->code }} · {{ $location->name }}</option>
                @endforeach
            </select>
            <x-input-error :messages="$errors->get('location_id')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="location_name" value="Location name (optional)" />
            <x-text-input id="location_name" name="location_name" type="text" class="mt-1 block w-full" :value="$fromTracking ? old('location_name') : null" />
            <x-input-error :messages="$errors->get('location_name')" class="mt-2" />
        </div>

        <div class="grid grid-cols-2 gap-2">
            <div>
                <x-input-label for="latitude" value="Latitude" />
                <x-text-input id="latitude" name="latitude" type="number" step="any" class="mt-1 block w-full" :value="$fromTracking ? old('latitude') : null" />
                <x-input-error :messages="$errors->get('latitude')" class="mt-2" />
            </div>
            <div>
                <x-input-label for="longitude" value="Longitude" />
                <x-text-input id="longitude" name="longitude" type="number" step="any" class="mt-1 block w-full" :value="$fromTracking ? old('longitude') : null" />
                <x-input-error :messages="$errors->get('longitude')" class="mt-2" />
            </div>
        </div>

        <div class="sm:col-span-2">
            <x-input-label for="description" value="Description" />
            <textarea id="description" name="description" rows="2" class="mt-1 block w-full border-gray-300 rounded-lg shadow-sm focus:border-indigo-500 focus:ring-indigo-500">{{ $fromTracking ? old('description') : '' }}</textarea>
            <x-input-error :messages="$errors->get('description')" class="mt-2" />
        </div>

        <div class="sm:col-span-2">
            <x-primary-button>Add event</x-primary-button>
        </div>
    </form>

    <script nonce="{{ $cspNonce ?? '' }}">
        const eventType = document.getElementById('event_type');
        const statusWrapper = document.getElementById('status-wrapper');

        function syncStatusField() {
            statusWrapper.classList.toggle('hidden', eventType.value !== 'STATUS_CHANGE');
        }

        eventType.addEventListener('change', syncStatusField);
        syncStatusField();
    </script>
</div>
