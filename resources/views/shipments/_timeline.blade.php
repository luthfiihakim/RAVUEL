<div id="timeline" class="bg-white shadow-sm sm:rounded-lg p-6">
    <h3 class="font-semibold text-gray-800">Tracking timeline</h3>

    @if ($currentLocation)
        <p class="mt-1 text-sm text-gray-600">
            Current location:
            <span class="font-medium text-gray-900">{{ $currentLocation->location_name ?? 'Unnamed position' }}</span>
            ({{ $currentLocation->latitude }}, {{ $currentLocation->longitude }})
            · as of {{ $currentLocation->occurred_at->format('d M Y H:i') }}
        </p>
    @endif

    <ol class="relative ms-2 mt-6 border-s border-gray-200">
        @forelse ($shipment->trackingEvents as $event)
            <li class="relative mb-6 ps-6">
                <span class="absolute -start-1.5 top-1.5 h-3 w-3 rounded-full {{ $event->is_exception ? 'bg-red-500' : 'bg-indigo-500' }}"></span>
                <div class="rounded-md border p-3 {{ $event->is_exception ? 'border-red-200 bg-red-50' : 'border-gray-200' }}">
                    <div class="flex flex-wrap items-center gap-2 text-sm">
                        <x-status-badge :status="$event->status_after" />
                        <span class="font-medium text-gray-900">{{ $event->event_type->label() }}</span>
                        <span class="text-gray-500">{{ $event->occurred_at->format('d M Y H:i') }}</span>
                    </div>
                    @if ($event->location_name || $event->latitude)
                        <p class="mt-1 text-sm text-gray-700">
                            {{ $event->location_name ?? 'Position' }}
                            @if ($event->latitude)
                                <span class="text-gray-500">({{ $event->latitude }}, {{ $event->longitude }})</span>
                            @endif
                        </p>
                    @endif
                    @if ($event->description)
                        <p class="mt-1 text-sm text-gray-600">{{ $event->description }}</p>
                    @endif
                    <p class="mt-1 text-xs text-gray-400">Recorded by {{ $event->creator->name }}</p>
                </div>
            </li>
        @empty
            <li class="ps-6 text-sm text-gray-500">No tracking events yet.</li>
        @endforelse
    </ol>
</div>
