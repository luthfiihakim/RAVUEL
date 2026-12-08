@php($editing = $location->exists)

<x-app-layout>
    <x-slot name="header">
        <h2 class="font-bold text-2xl text-gray-900 leading-tight">{{ $editing ? 'Edit location' : 'New location' }}</h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-2xl mx-auto sm:px-6 lg:px-8">
            <form method="POST" action="{{ $editing ? route('locations.update', $location) : route('locations.store') }}" class="bg-white shadow-sm ring-1 ring-gray-200 rounded-xl p-6 space-y-4">
                @csrf
                @if ($editing)
                    @method('PUT')
                @endif

                <div class="rounded-md border border-dashed border-gray-300 p-4 space-y-3" id="geo-box" data-url="{{ route('locations.geocode') }}">
                    <x-input-label for="geo-q" value="Find coordinates (optional)" />
                    <div class="flex gap-2">
                        <x-text-input id="geo-q" type="text" class="block w-full" placeholder="e.g. Tanjung Priok, Jakarta" autocomplete="off" />
                        <button type="button" id="geo-search" class="shrink-0 rounded-md border border-gray-300 bg-white px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">Search</button>
                    </div>
                    <p id="geo-message" class="text-sm text-gray-500"></p>
                    <ul id="geo-results" class="divide-y divide-gray-100 text-sm"></ul>
                </div>

                <div>
                    <x-input-label for="name" value="Name" />
                    <x-text-input id="name" name="name" type="text" class="mt-1 block w-full" :value="old('name', $location->name)" required />
                    <x-input-error :messages="$errors->get('name')" class="mt-2" />
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <x-input-label for="code" value="Code" />
                        <x-text-input id="code" name="code" type="text" class="mt-1 block w-full uppercase" :value="old('code', $location->code)" required />
                        <x-input-error :messages="$errors->get('code')" class="mt-2" />
                    </div>

                    <div>
                        <x-input-label for="type" value="Type" />
                        <select id="type" name="type" class="mt-1 block w-full border-gray-300 rounded-lg shadow-sm focus:border-indigo-500 focus:ring-indigo-500" required>
                            @foreach ($types as $type)
                                <option value="{{ $type->value }}" @selected(old('type', $location->type?->value) === $type->value)>{{ $type->label() }}</option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('type')" class="mt-2" />
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <x-input-label for="city" value="City" />
                        <x-text-input id="city" name="city" type="text" class="mt-1 block w-full" :value="old('city', $location->city)" required />
                        <x-input-error :messages="$errors->get('city')" class="mt-2" />
                    </div>

                    <div>
                        <x-input-label for="country" value="Country" />
                        <x-text-input id="country" name="country" type="text" class="mt-1 block w-full" :value="old('country', $location->country)" required />
                        <x-input-error :messages="$errors->get('country')" class="mt-2" />
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <x-input-label for="latitude" value="Latitude" />
                        <x-text-input id="latitude" name="latitude" type="number" step="any" class="mt-1 block w-full" :value="old('latitude', $location->latitude)" required />
                        <x-input-error :messages="$errors->get('latitude')" class="mt-2" />
                    </div>

                    <div>
                        <x-input-label for="longitude" value="Longitude" />
                        <x-text-input id="longitude" name="longitude" type="number" step="any" class="mt-1 block w-full" :value="old('longitude', $location->longitude)" required />
                        <x-input-error :messages="$errors->get('longitude')" class="mt-2" />
                    </div>
                </div>

                <div class="flex items-center gap-3 pt-2">
                    <x-primary-button>Save</x-primary-button>
                    <a href="{{ route('locations.index') }}" class="text-sm text-gray-600 hover:underline">Cancel</a>
                </div>
            </form>
        </div>
    </div>

    <script nonce="{{ $cspNonce ?? '' }}">
        (function () {
            const box = document.getElementById('geo-box');
            const input = document.getElementById('geo-q');
            const button = document.getElementById('geo-search');
            const message = document.getElementById('geo-message');
            const list = document.getElementById('geo-results');

            const setField = function (id, value) {
                const field = document.getElementById(id);
                if (field) { field.value = value; }
            };

            const search = function () {
                const q = input.value.trim();
                list.replaceChildren();

                if (q.length < 3) {
                    message.textContent = 'Type at least 3 characters.';
                    return;
                }

                message.textContent = 'Searching…';
                button.disabled = true;

                fetch(box.dataset.url + '?q=' + encodeURIComponent(q), {
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    credentials: 'same-origin'
                })
                    .then(function (response) {
                        return response.json().then(function (body) { return { ok: response.ok, body: body }; });
                    })
                    .then(function (result) {
                        if (!result.ok) {
                            message.textContent = result.body.message || 'Search is unavailable. Enter the coordinates manually.';
                            return;
                        }

                        const rows = result.body.data;
                        message.textContent = rows.length ? 'Choose a result to fill in the fields.' : 'No results. Enter the coordinates manually.';

                        rows.forEach(function (row) {
                            const item = document.createElement('li');
                            const pick = document.createElement('button');
                            pick.type = 'button';
                            pick.className = 'w-full px-2 py-2 text-left hover:bg-gray-50';
                            pick.textContent = [row.name, row.region, row.country].filter(Boolean).join(', ') + '  (' + row.latitude + ', ' + row.longitude + ')';
                            pick.addEventListener('click', function () {
                                setField('city', row.name);
                                setField('country', row.country);
                                setField('latitude', row.latitude);
                                setField('longitude', row.longitude);
                                message.textContent = 'Fields filled in. Check them before saving.';
                                list.replaceChildren();
                            });
                            item.appendChild(pick);
                            list.appendChild(item);
                        });
                    })
                    .catch(function () {
                        message.textContent = 'Search is unavailable. Enter the coordinates manually.';
                    })
                    .finally(function () {
                        button.disabled = false;
                    });
            };

            button.addEventListener('click', search);
            input.addEventListener('keydown', function (event) {
                if (event.key === 'Enter') { event.preventDefault(); search(); }
            });
        })();
    </script>
</x-app-layout>
