<div id="timeline" class="bg-white shadow-sm ring-1 ring-gray-200 rounded-xl p-6">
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
                <span class="absolute -start-2 top-2 h-4 w-4 {{ $event->is_exception ? 'rotate-45 rounded-sm bg-red-600' : 'rounded-full bg-indigo-600' }} ring-4 ring-white"></span>
                <div class="rounded-lg border p-3 {{ $event->is_exception ? 'border-red-300 bg-red-50' : 'border-gray-200' }}">
                    <div class="flex flex-wrap items-center gap-2 text-sm">
                        <x-status-badge :status="$event->status_after" />
                        <span class="font-medium text-gray-900">{{ $event->event_type->label() }}</span>
                        @if ($event->is_exception)
                            <span class="inline-flex items-center gap-1 rounded-full bg-red-700 px-2 py-0.5 text-xs font-semibold text-white"><svg class="h-3 w-3" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" aria-hidden="true"><path d="M10 4v7M10 15.5h.01" /></svg>Exception</span>
                        @endif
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
                    <p class="mt-1 text-xs text-gray-500">Recorded by {{ $event->creator->name }}</p>
                </div>
            </li>
        @empty
            <li class="ps-6 text-sm text-gray-500">No tracking events yet.</li>
        @endforelse
    </ol>
</div>
