<div class="bg-white shadow-sm ring-1 ring-gray-200 rounded-xl p-6">
    <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
        <h3 class="font-semibold text-gray-800">Route map</h3>
        <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-gray-600">
            <span class="inline-flex items-center gap-1.5"><span style="display: inline-block; height: 0.8rem; width: 0.8rem; background: #009E73; border: 2px solid #fff; box-shadow: 0 0 0 1px #46566D; border-radius: 9999px;"></span>Origin</span>
            <span class="inline-flex items-center gap-1.5"><span style="display: inline-block; height: 0.8rem; width: 0.8rem; background: #CC79A7; border: 2px solid #fff; box-shadow: 0 0 0 1px #46566D; transform: rotate(45deg); border-radius: 2px;"></span>Destination</span>
            <span class="inline-flex items-center gap-1.5"><span style="display: inline-block; height: 0.8rem; width: 0.8rem; background: #0A64A8; border: 2px solid #fff; box-shadow: 0 0 0 1px #46566D; border-radius: 9999px;"></span>Current position</span>
            <span class="inline-flex items-center gap-1.5"><span class="inline-block" style="width: 1.25rem; border-top: 3px dashed #5B6B82"></span>Planned route</span>
            <span class="inline-flex items-center gap-1.5"><span class="inline-block" style="width: 1.25rem; border-top: 3px solid #0A64A8"></span>Travelled path</span>
        </div>
    </div>

    <div id="shipment-map" class="w-full rounded-lg ring-1 ring-gray-200" style="height: 24rem; z-index: 0"></div>

    <div id="weather-panel" data-url="{{ route('shipments.weather', $shipment) }}" class="mt-4 rounded-lg bg-gray-50 px-4 py-3 text-sm text-gray-700">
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
        const add = function (point, icon, title, lines) {
            const latlng = [point.latitude, point.longitude];
            bounds.push(latlng);
            L.marker(latlng, { icon: icon, title: title, keyboard: true })
                .addTo(map)
                .bindPopup(popup(title, lines));
        };

        L.polyline([
            [data.origin.latitude, data.origin.longitude],
            [data.destination.latitude, data.destination.longitude]
        ], { color: '#5B6B82', weight: 3, dashArray: '6 8' }).addTo(map);

        if (data.path.length > 1) {
            L.polyline(data.path.map(function (p) { return [p.latitude, p.longitude]; }), { color: '#0A64A8', weight: 4 }).addTo(map);
        }

        data.path.forEach(function (p) {
            add(p, pin('circle', '#78B3E8', 10), p.label, [new Date(p.occurred_at).toLocaleString(), p.description]);
        });

        add(data.origin, pin('circle', '#009E73', 18), 'Origin: ' + data.origin.name, [data.origin.city + ', ' + data.origin.country]);
        add(data.destination, pin('diamond', '#CC79A7', 16), 'Destination: ' + data.destination.name, [data.destination.city + ', ' + data.destination.country]);

        if (data.current) {
            add(data.current, pin('circle', '#0A64A8', 22), 'Current position', [data.current.label, new Date(data.current.occurred_at).toLocaleString()]);
        }

        map.fitBounds(bounds, { padding: [30, 30], maxZoom: 8 });

        const panel = document.getElementById('weather-panel');
        const show = function (text, tone) {
            panel.textContent = text;
            panel.className = 'mt-4 rounded-lg px-4 py-3 text-sm ' + (tone === 'warning' ? 'bg-amber-50 text-amber-800 ring-1 ring-amber-200' : 'bg-gray-50 text-gray-700');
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
