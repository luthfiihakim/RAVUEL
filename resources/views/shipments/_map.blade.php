<div class="bg-white shadow-sm sm:rounded-lg p-6">
    <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
        <h3 class="font-semibold text-gray-800">Route map</h3>
        <div class="flex flex-wrap items-center gap-4 text-xs text-gray-500">
            <span class="inline-flex items-center gap-1"><span class="inline-block rounded-full" style="height: 0.75rem; width: 0.75rem; background: #16a34a"></span>Origin</span>
            <span class="inline-flex items-center gap-1"><span class="inline-block rounded-full" style="height: 0.75rem; width: 0.75rem; background: #dc2626"></span>Destination</span>
            <span class="inline-flex items-center gap-1"><span class="inline-block rounded-full" style="height: 0.75rem; width: 0.75rem; background: #4f46e5"></span>Current position</span>
            <span class="inline-flex items-center gap-1"><span class="inline-block" style="width: 1.25rem; border-top: 2px dashed #9ca3af"></span>Planned route</span>
        </div>
    </div>

    <div id="shipment-map" class="w-full rounded-md" style="height: 24rem; z-index: 0"></div>

    <div id="weather-panel" data-url="{{ route('shipments.weather', $shipment) }}" class="mt-4 rounded-md bg-gray-50 px-4 py-3 text-sm text-gray-600">
        Loading weather…
    </div>
</div>

<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
<script nonce="{{ $cspNonce ?? '' }}">
    (function () {
        const data = @json($map);

        const popup = function (title, lines) {
            const box = document.createElement('div');
            const strong = document.createElement('strong');
            strong.textContent = title;
            box.appendChild(strong);
            lines.filter(Boolean).forEach(function (line) {
                const row = document.createElement('div');
                row.textContent = line;
                box.appendChild(row);
            });
            return box;
        };

        const map = L.map('shipment-map', { scrollWheelZoom: false });
        L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 18,
            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
        }).addTo(map);

        const bounds = [];
        const add = function (point, color, radius, title, lines) {
            const latlng = [point.latitude, point.longitude];
            bounds.push(latlng);
            L.circleMarker(latlng, { radius: radius, color: color, fillColor: color, fillOpacity: 0.9, weight: 2 })
                .addTo(map)
                .bindPopup(popup(title, lines));
        };

        L.polyline([
            [data.origin.latitude, data.origin.longitude],
            [data.destination.latitude, data.destination.longitude]
        ], { color: '#9ca3af', weight: 3, dashArray: '6 8' }).addTo(map);

        if (data.path.length > 1) {
            L.polyline(data.path.map(function (p) { return [p.latitude, p.longitude]; }), { color: '#4f46e5', weight: 3 }).addTo(map);
        }

        data.path.forEach(function (p) {
            add(p, '#818cf8', 4, p.label, [new Date(p.occurred_at).toLocaleString(), p.description]);
        });

        add(data.origin, '#16a34a', 8, 'Origin: ' + data.origin.name, [data.origin.city + ', ' + data.origin.country]);
        add(data.destination, '#dc2626', 8, 'Destination: ' + data.destination.name, [data.destination.city + ', ' + data.destination.country]);

        if (data.current) {
            add(data.current, '#4f46e5', 10, 'Current position', [data.current.label, new Date(data.current.occurred_at).toLocaleString()]);
        }

        map.fitBounds(bounds, { padding: [30, 30], maxZoom: 8 });

        const panel = document.getElementById('weather-panel');
        const show = function (text, tone) {
            panel.textContent = text;
            panel.className = 'mt-4 rounded-md px-4 py-3 text-sm ' + (tone === 'warning' ? 'bg-amber-50 text-amber-800' : 'bg-gray-50 text-gray-600');
        };

        fetch(panel.dataset.url, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' })
            .then(function (response) {
                if (!response.ok) { throw new Error('unavailable'); }
                return response.json();
            })
            .then(function (body) {
                const w = body.data.weather;
                const where = body.data.location.source === 'tracking' ? 'current position' : 'origin (no tracked position yet)';
                let text = 'Weather at ' + where + ' (' + body.data.location.name + '): ' + w.condition + ', '
                    + w.temperature + ' ' + w.temperature_unit + ', wind ' + w.wind_speed + ' ' + w.wind_unit
                    + ', precipitation ' + w.precipitation + ' ' + w.precipitation_unit + '.';
                if (w.risk === 'warning') { text += ' Severe conditions: this may affect the schedule.'; }
                if (w.stale) { text += ' (Cached data, the weather service is not responding.)'; }
                show(text, w.risk);
            })
            .catch(function () {
                show('Weather data is currently unavailable. The rest of the page is not affected.', 'normal');
            });
    })();
</script>
