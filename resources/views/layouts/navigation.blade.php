<nav x-data="{ open: false }" class="bg-gradient-to-r from-indigo-800 via-indigo-700 to-indigo-600 shadow-md" aria-label="Main">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="flex h-16 items-center justify-between">
            <div class="flex items-center">
                <a href="{{ route('dashboard') }}" class="shrink-0" aria-label="{{ config('app.name') }} dashboard">
                    <x-application-logo tone="light" />
                </a>

                <div class="ms-8 hidden items-center gap-1 lg:flex">
<x-menu-link :href="route('dashboard')" :active="request()->routeIs('dashboard')" icon="dashboard" tone="blue">Dashboard</x-menu-link>
<x-menu-link :href="route('shipments.index')" :active="request()->routeIs('shipments.*')" icon="box" tone="orange">Shipments</x-menu-link>
<x-menu-link :href="route('map.index')" :active="request()->routeIs('map.*')" icon="map" tone="green">Map</x-menu-link>
@can('viewAny', \App\Models\Carrier::class)
<x-menu-link :href="route('carriers.index')" :active="request()->routeIs('carriers.*')" icon="truck" tone="purple">Carriers</x-menu-link>
<x-menu-link :href="route('locations.index')" :active="request()->routeIs('locations.*')" icon="pin" tone="yellow">Locations</x-menu-link>
<x-menu-link :href="route('scenarios.index')" :active="request()->routeIs('scenarios.*')" icon="sliders" tone="blue">Scenarios</x-menu-link>
@endcan
@can('viewAny', \App\Models\AuditLog::class)
<x-menu-link :href="route('audit.index')" :active="request()->routeIs('audit.*')" icon="shield" tone="gray">Audit log</x-menu-link>
@endcan
                </div>
            </div>

            <div class="hidden items-center gap-2 lg:flex">
                <a href="{{ route('notifications.index') }}" class="relative inline-flex h-10 w-10 items-center justify-center rounded-full text-indigo-50 transition hover:bg-white/15 hover:text-white {{ request()->routeIs('notifications.*') ? 'bg-white/20' : '' }}" aria-label="Notifications">
                    <x-icon name="bell" class="h-6 w-6" />
                    @php($unread = Auth::user()->unreadNotifications()->count())
                    @if ($unread > 0)
                        <span class="absolute -end-1 -top-1 rounded-full bg-orange-500 px-1.5 text-xs font-bold text-gray-900 ring-2 ring-indigo-700">{{ $unread > 99 ? '99+' : $unread }}</span>
                    @endif
                </a>

                <x-dropdown align="right" width="48">
                    <x-slot name="trigger">
                        <button class="inline-flex items-center rounded-lg border border-white/25 bg-white/10 px-3 py-2 text-sm font-medium leading-4 text-white transition duration-150 ease-in-out hover:bg-white/20 focus:outline-none">
                            <span class="me-2 inline-flex h-7 w-7 items-center justify-center rounded-full bg-white text-xs font-bold text-indigo-800" aria-hidden="true">{{ strtoupper(mb_substr(Auth::user()->name, 0, 1)) }}</span>
                            <span>{{ Auth::user()->name }}</span>
                            <svg class="ms-1 h-4 w-4 fill-current" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" aria-hidden="true">
                                <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                            </svg>
                        </button>
                    </x-slot>

                    <x-slot name="content">
                        <div class="border-b border-gray-100 px-4 py-2">
                            <div class="truncate text-sm font-semibold text-gray-900">{{ Auth::user()->name }}</div>
                            <div class="truncate text-xs text-gray-500">{{ Auth::user()->email }}</div>
                        </div>

                        <x-dropdown-link :href="route('profile.edit')">
                            {{ __('Profile') }}
                        </x-dropdown-link>

                        <form method="POST" action="{{ route('logout') }}">
                            @csrf

                            <button type="submit" class="block w-full px-4 py-2 text-start text-sm leading-5 text-gray-700 transition duration-150 ease-in-out hover:bg-gray-50 focus:bg-gray-50 focus:outline-none">{{ __('Log Out') }}</button>
                        </form>
                    </x-slot>
                </x-dropdown>
            </div>

            <div class="-me-2 flex items-center lg:hidden">
                <button @click="open = ! open" aria-label="Toggle menu" :aria-expanded="open.toString()" class="inline-flex items-center justify-center rounded-md p-2 text-indigo-50 transition duration-150 ease-in-out hover:bg-white/15 hover:text-white focus:outline-none">
                    <svg class="h-6 w-6" stroke="currentColor" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                        <path :class="{'hidden': open, 'inline-flex': ! open }" class="inline-flex" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        <path :class="{'hidden': ! open, 'inline-flex': open }" class="hidden" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </div>
    </div>

    <div :class="{'block': open, 'hidden': ! open}" class="hidden border-t border-white/15 bg-indigo-800 lg:hidden">
        <div class="space-y-1 px-4 py-3">
<x-menu-link :href="route('dashboard')" :active="request()->routeIs('dashboard')" icon="dashboard" tone="blue" mobile>Dashboard</x-menu-link>
<x-menu-link :href="route('shipments.index')" :active="request()->routeIs('shipments.*')" icon="box" tone="orange" mobile>Shipments</x-menu-link>
<x-menu-link :href="route('map.index')" :active="request()->routeIs('map.*')" icon="map" tone="green" mobile>Map</x-menu-link>
@can('viewAny', \App\Models\Carrier::class)
<x-menu-link :href="route('carriers.index')" :active="request()->routeIs('carriers.*')" icon="truck" tone="purple" mobile>Carriers</x-menu-link>
<x-menu-link :href="route('locations.index')" :active="request()->routeIs('locations.*')" icon="pin" tone="yellow" mobile>Locations</x-menu-link>
<x-menu-link :href="route('scenarios.index')" :active="request()->routeIs('scenarios.*')" icon="sliders" tone="blue" mobile>Scenarios</x-menu-link>
@endcan
@can('viewAny', \App\Models\AuditLog::class)
<x-menu-link :href="route('audit.index')" :active="request()->routeIs('audit.*')" icon="shield" tone="gray" mobile>Audit log</x-menu-link>
@endcan
            <x-menu-link :href="route('notifications.index')" :active="request()->routeIs('notifications.*')" icon="bell" tone="orange" mobile>Notifications</x-menu-link>
        </div>

        <div class="border-t border-white/15 px-4 py-4">
            <div class="text-base font-semibold text-white">{{ Auth::user()->name }}</div>
            <div class="text-sm text-indigo-200">{{ Auth::user()->email }}</div>

            <div class="mt-3 space-y-1">
                <a href="{{ route('profile.edit') }}" class="block w-full rounded-lg px-3 py-2.5 text-base font-medium text-indigo-50 hover:bg-white/15 hover:text-white">{{ __('Profile') }}</a>

                <form method="POST" action="{{ route('logout') }}">
                    @csrf

                    <button type="submit" class="block w-full rounded-lg px-3 py-2.5 text-start text-base font-medium text-indigo-50 hover:bg-white/15 hover:text-white focus:outline-none">{{ __('Log Out') }}</button>
                </form>
            </div>
        </div>
    </div>
</nav>
