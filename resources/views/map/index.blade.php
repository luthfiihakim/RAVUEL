<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Shipment map</h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-4">
            <div class="bg-white shadow-sm sm:rounded-lg p-6">
                <div class="flex flex-wrap items-center justify-between gap-2 mb-3 text-sm">
                    <span class="text-gray-600">{{ count($markers) }} active {{ \Illuminate\Support\Str::plural('shipment', count($markers)) }}</span>
                    <div class="flex flex-wrap items-center gap-4 text-xs text-gray-500">
                        <span class="inline-flex items-center gap-1"><span class="inline-block rounded-full" style="height: 0.75rem; width: 0.75rem; background: #2563eb"></span>On schedule</span>
                        <span class="inline-flex items-center gap-1"><span class="inline-block rounded-full" style="height: 0.75rem; width: 0.75rem; background: #dc2626"></span>Delayed</span>
                        <span class="inline-flex items-center gap-1"><span class="inline-block rounded-full" style="height: 0.75rem; width: 0.75rem; background: #9ca3af"></span>Not tracked yet (shown at origin)</span>
                    </div>
                </div>

                <div id="fleet-map" class="w-full rounded-md" style="height: 32rem; z-index: 0"></div>
            </div>
        </div>
    </div>

    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
    <script nonce="{{ $cspNonce ?? '' }}">
        (function () {
            const markers = @json($markers);
            const map = L.map('fleet-map');
            L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 18,
                attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
            }).addTo(map);

            const bounds = [];

            markers.forEach(function (m) {
                const color = m.is_delayed ? '#dc2626' : (m.tracked ? '#2563eb' : '#9ca3af');
                const latlng = [m.latitude, m.longitude];
                bounds.push(latlng);

                const box = document.createElement('div');
                const link = document.createElement('a');
                link.href = m.url;
                link.textContent = m.shipment_number;
                link.style.fontWeight = '600';
                box.appendChild(link);
                [m.route, m.carrier, m.status + (m.is_delayed ? ' · delayed' : '')].forEach(function (line) {
                    const row = document.createElement('div');
                    row.textContent = line;
                    box.appendChild(row);
                });

                L.circleMarker(latlng, { radius: 9, color: color, fillColor: color, fillOpacity: 0.85, weight: 2 })
                    .addTo(map)
                    .bindPopup(box);
            });

            if (bounds.length) {
                map.fitBounds(bounds, { padding: [40, 40], maxZoom: 6 });
            } else {
                map.setView([-2.5, 118], 4);
            }
        })();
    </script>
</x-app-layout>
