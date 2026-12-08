<x-app-layout>
    <x-slot name="header">
        <h2 class="font-bold text-2xl text-gray-900 leading-tight">Edit scenario {{ $scenario->code }}</h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-2xl mx-auto sm:px-6 lg:px-8">
            <form method="POST" action="{{ route('scenarios.update', $scenario) }}" class="bg-white shadow-sm ring-1 ring-gray-200 rounded-xl p-6 space-y-4">
                @csrf
                @method('PUT')

                <div>
                    <x-input-label for="name" value="Name" />
                    <x-text-input id="name" name="name" type="text" class="mt-1 block w-full" :value="old('name', $scenario->name)" required />
                    <x-input-error :messages="$errors->get('name')" class="mt-2" />
                </div>

                <div>
                    <x-input-label for="route_label" value="Route" />
                    <x-text-input id="route_label" name="route_label" type="text" class="mt-1 block w-full" :value="old('route_label', $scenario->route_label)" required />
                    <x-input-error :messages="$errors->get('route_label')" class="mt-2" />
                </div>

                <div>
                    <x-input-label for="delay_threshold_hours" value="Delay threshold (hours)" />
                    <x-text-input id="delay_threshold_hours" name="delay_threshold_hours" type="number" min="1" max="720" class="mt-1 block w-full" :value="old('delay_threshold_hours', $scenario->delay_threshold_hours)" required />
                    <p class="mt-1 text-xs text-gray-500">Delays above this value are HIGH. Saving re-evaluates every shipment in this scenario.</p>
                    <x-input-error :messages="$errors->get('delay_threshold_hours')" class="mt-2" />
                </div>

                <div>
                    <x-input-label for="primary_exception_type" value="Main exception" />
                    <select id="primary_exception_type" name="primary_exception_type" class="mt-1 block w-full border-gray-300 rounded-lg shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                        @foreach ($exceptionTypes as $type)
                            <option value="{{ $type->value }}" @selected(old('primary_exception_type', $scenario->primary_exception_type->value) === $type->value)>{{ $type->label() }}</option>
                        @endforeach
                    </select>
                    <x-input-error :messages="$errors->get('primary_exception_type')" class="mt-2" />
                </div>

                <div>
                    <x-input-label for="kpi" value="KPI" />
                    <select id="kpi" name="kpi" class="mt-1 block w-full border-gray-300 rounded-lg shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                        @foreach ($kpis as $kpi)
                            <option value="{{ $kpi->value }}" @selected(old('kpi', $scenario->kpi->value) === $kpi->value)>{{ $kpi->label() }}</option>
                        @endforeach
                    </select>
                    <x-input-error :messages="$errors->get('kpi')" class="mt-2" />
                </div>

                <div class="flex items-center gap-2">
                    <input type="hidden" name="is_active" value="0">
                    <input id="is_active" type="checkbox" name="is_active" value="1" class="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500" @checked(old('is_active', $scenario->is_active))>
                    <x-input-label for="is_active" value="Active" />
                </div>

                <div class="flex items-center gap-3 pt-2">
                    <x-primary-button>Save</x-primary-button>
                    <a href="{{ route('scenarios.index') }}" class="text-sm text-gray-600 hover:underline">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
