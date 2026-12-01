<x-app-layout>
    <x-slot name="header">
        <h2 class="font-bold text-2xl text-gray-900 leading-tight">Shipment map</h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-4">
            <div class="bg-white shadow-sm ring-1 ring-gray-200 rounded-xl p-6">
                <div class="flex flex-wrap items-center justify-between gap-2 mb-3 text-sm">
                    <span class="text-gray-600">{{ count($markers) }} active {{ \Illuminate\Support\Str::plural('shipment', count($markers)) }}</span>
                    <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-gray-600">
                        <span class="inline-flex items-center gap-1.5"><span style="display: inline-block; height: 0.8rem; width: 0.8rem; background: #0A64A8; border: 2px solid #fff; box-shadow: 0 0 0 1px #46566D; border-radius: 9999px;"></span>On schedule</span>
                        <span class="inline-flex items-center gap-1.5"><span style="display: inline-block; height: 0.8rem; width: 0.8rem; background: #D55E00; border: 2px solid #fff; box-shadow: 0 0 0 1px #46566D; transform: rotate(45deg); border-radius: 2px;"></span>Delayed</span>
                        <span class="inline-flex items-center gap-1.5"><span style="display: inline-block; height: 0.8rem; width: 0.8rem; background: #5B6B82; border: 2px solid #fff; box-shadow: 0 0 0 1px #46566D; border-radius: 9999px; background: #fff; border: 3px solid #5B6B82;"></span>Not tracked yet (shown at origin)</span>
                    </div>
                </div>

                <div id="fleet-map" class="w-full rounded-lg ring-1 ring-gray-200" style="height: 32rem; z-index: 0"></div>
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

            const pin = function (shape, color, size) {
                const shapes = {
                    circle: 'border-radius: 50%;',
                    diamond: 'transform: rotate(45deg); border-radius: 2px;',
                    ring: 'border-radius: 50%; background: #fff; border: 3px solid ' + color + ';'
                };
                const css = 'display: block; box-sizing: border-box; width: ' + size + 'px; height: ' + size + 'px; background: ' + color
                    + '; border: 2px solid #fff; box-shadow: 0 0 0 1px #46566D; ' + shapes[shape];
                return L.divIcon({
                    className: '',
                    html: '<span style="' + css + '"></span>',
                    iconSize: [size, size],
                    iconAnchor: [size / 2, size / 2],
                    popupAnchor: [0, -size / 2]
                });
            };

            const bounds = [];

            markers.forEach(function (m) {
                const icon = m.is_delayed ? pin('diamond', '#D55E00', 17) : (m.tracked ? pin('circle', '#0A64A8', 18) : pin('ring', '#5B6B82', 18));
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

                L.marker(latlng, { icon: icon, title: m.shipment_number, keyboard: true })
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
