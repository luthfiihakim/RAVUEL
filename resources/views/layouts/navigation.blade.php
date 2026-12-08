<nav x-data="{ open: false }" class="bg-white border-b border-gray-200 border-t-4 border-t-indigo-600 shadow-sm">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between h-16">
            <div class="flex">
                <div class="shrink-0 flex items-center">
                    <a href="{{ route('dashboard') }}" aria-label="{{ config('app.name') }} dashboard">
                        <x-application-logo />
                    </a>
                </div>

                <div class="hidden space-x-6 lg:space-x-8 sm:-my-px sm:ms-8 lg:ms-10 sm:flex">
                    <x-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard')">
                        {{ __('Dashboard') }}
                    </x-nav-link>
                    <x-nav-link :href="route('shipments.index')" :active="request()->routeIs('shipments.*')">
                        Shipments
                    </x-nav-link>
                    <x-nav-link :href="route('map.index')" :active="request()->routeIs('map.*')">
                        Map
                    </x-nav-link>
                    @can('viewAny', \App\Models\Carrier::class)
                        <x-nav-link :href="route('carriers.index')" :active="request()->routeIs('carriers.*')">
                            Carriers
                        </x-nav-link>
                        <x-nav-link :href="route('locations.index')" :active="request()->routeIs('locations.*')">
                            Locations
                        </x-nav-link>
                        <x-nav-link :href="route('scenarios.index')" :active="request()->routeIs('scenarios.*')">
                            Scenarios
                        </x-nav-link>
                    @endcan
                    @can('viewAny', \App\Models\AuditLog::class)
                        <x-nav-link :href="route('audit.index')" :active="request()->routeIs('audit.*')">
                            Audit log
                        </x-nav-link>
                    @endcan
                </div>
            </div>

            <div class="hidden sm:flex sm:items-center sm:ms-6">
                <a href="{{ route('notifications.index') }}" class="relative me-3 inline-flex h-10 w-10 items-center justify-center rounded-full text-gray-600 hover:bg-gray-100 hover:text-gray-900" aria-label="Notifications">
                    <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 005.454-1.31A8.967 8.967 0 0118 9.75V9A6 6 0 006 9v.75a8.967 8.967 0 01-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 01-5.714 0m5.714 0a3 3 0 11-5.714 0" />
                    </svg>
                    @php($unread = Auth::user()->unreadNotifications()->count())
                    @if ($unread > 0)
                        <span class="absolute -top-1 -end-2 rounded-full bg-red-700 px-1.5 text-xs font-semibold text-white ring-2 ring-white">{{ $unread > 99 ? '99+' : $unread }}</span>
                    @endif
                </a>
                <x-dropdown align="right" width="48">
                    <x-slot name="trigger">
                        <button class="inline-flex items-center px-3 py-2 border border-transparent text-sm leading-4 font-medium rounded-lg text-gray-700 bg-white hover:bg-gray-100 hover:text-gray-900 focus:outline-none transition ease-in-out duration-150">
                            <span class="me-2 inline-flex h-7 w-7 items-center justify-center rounded-full bg-indigo-100 text-xs font-bold text-indigo-800" aria-hidden="true">{{ strtoupper(mb_substr(Auth::user()->name, 0, 1)) }}</span>
                            <div>{{ Auth::user()->name }}</div>

                            <div class="ms-1">
                                <svg class="fill-current h-4 w-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                                </svg>
                            </div>
                        </button>
                    </x-slot>

                    <x-slot name="content">
                        <x-dropdown-link :href="route('profile.edit')">
                            {{ __('Profile') }}
                        </x-dropdown-link>

                        <form method="POST" action="{{ route('logout') }}">
                            @csrf

                            <button type="submit" class="block w-full px-4 py-2 text-start text-sm leading-5 text-gray-700 hover:bg-gray-50 focus:outline-none focus:bg-gray-50 transition duration-150 ease-in-out">{{ __('Log Out') }}</button>
                        </form>
                    </x-slot>
                </x-dropdown>
            </div>

            <div class="-me-2 flex items-center sm:hidden">
                <button @click="open = ! open" aria-label="Toggle menu" class="inline-flex items-center justify-center p-2 rounded-md text-gray-600 hover:text-gray-800 hover:bg-gray-100 focus:outline-none focus:bg-gray-100 focus:text-gray-800 transition duration-150 ease-in-out">
                    <svg class="h-6 w-6" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                        <path :class="{'hidden': open, 'inline-flex': ! open }" class="inline-flex" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        <path :class="{'hidden': ! open, 'inline-flex': open }" class="hidden" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </div>
    </div>

    <div :class="{'block': open, 'hidden': ! open}" class="hidden sm:hidden">
        <div class="pt-2 pb-3 space-y-1">
            <x-responsive-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard')">
                {{ __('Dashboard') }}
            </x-responsive-nav-link>
            <x-responsive-nav-link :href="route('shipments.index')" :active="request()->routeIs('shipments.*')">
                Shipments
            </x-responsive-nav-link>
            <x-responsive-nav-link :href="route('map.index')" :active="request()->routeIs('map.*')">
                Map
            </x-responsive-nav-link>
            @can('viewAny', \App\Models\Carrier::class)
                <x-responsive-nav-link :href="route('carriers.index')" :active="request()->routeIs('carriers.*')">
                    Carriers
                </x-responsive-nav-link>
                <x-responsive-nav-link :href="route('locations.index')" :active="request()->routeIs('locations.*')">
                    Locations
                </x-responsive-nav-link>
                <x-responsive-nav-link :href="route('scenarios.index')" :active="request()->routeIs('scenarios.*')">
                    Scenarios
                </x-responsive-nav-link>
            @endcan
            @can('viewAny', \App\Models\AuditLog::class)
                <x-responsive-nav-link :href="route('audit.index')" :active="request()->routeIs('audit.*')">
                    Audit log
                </x-responsive-nav-link>
            @endcan
            <x-responsive-nav-link :href="route('notifications.index')" :active="request()->routeIs('notifications.*')">
                Notifications
            </x-responsive-nav-link>
        </div>

        <div class="pt-4 pb-1 border-t border-gray-200">
            <div class="px-4">
                <div class="font-medium text-base text-gray-800">{{ Auth::user()->name }}</div>
                <div class="font-medium text-sm text-gray-500">{{ Auth::user()->email }}</div>
            </div>

            <div class="mt-3 space-y-1">
                <x-responsive-nav-link :href="route('profile.edit')">
                    {{ __('Profile') }}
                </x-responsive-nav-link>

                <form method="POST" action="{{ route('logout') }}">
                    @csrf

                    <button type="submit" class="block w-full ps-3 pe-4 py-2 border-l-4 border-transparent text-start text-base font-medium text-gray-600 hover:text-gray-800 hover:bg-gray-50 hover:border-gray-300 focus:outline-none focus:text-gray-800 focus:bg-gray-50 focus:border-gray-300 transition duration-150 ease-in-out">{{ __('Log Out') }}</button>
                </form>
            </div>
        </div>
    </div>
</nav>
