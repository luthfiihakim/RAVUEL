<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#0A64A8">

    <title>{{ config('app.name', 'RAVUEL') }}</title>

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700,800&display=swap" rel="stylesheet" />

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="font-sans antialiased">
    <div class="relative min-h-screen overflow-hidden bg-gradient-to-br from-indigo-50 via-gray-50 to-blue-50">
        <x-world-map tone="light" class="pointer-events-none absolute left-1/2 top-1/2 h-auto -translate-x-1/2 -translate-y-1/2" style="width: max(100%, 900px)" />

        <div class="pointer-events-none absolute inset-y-0 left-0 hidden w-1/2 bg-gradient-to-r from-gray-50/90 via-gray-50/60 to-transparent lg:block"></div>

        <div class="relative z-10 grid min-h-screen lg:grid-cols-2">
            <div class="hidden flex-col justify-between px-12 py-12 lg:flex">
                <x-application-logo />

                <div class="max-w-md">
                    <h1 class="text-3xl font-bold leading-tight text-gray-900">Every shipment, in plain sight.</h1>
                    <p class="mt-4 text-lg text-gray-700">Track status, ETA and delays from booking to delivery, with a clear timeline and live map.</p>
                    <ul class="mt-8 space-y-3 text-gray-800">
                        <li class="flex items-center gap-3 [&>svg]:text-indigo-600"><svg class="h-5 w-5 shrink-0" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="10" cy="10" r="7.5" /><path d="M6.5 10.5l2.5 2.5 4.5-5" /></svg>Real-time tracking timeline</li>
                        <li class="flex items-center gap-3 [&>svg]:text-indigo-600"><svg class="h-5 w-5 shrink-0" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="10" cy="10" r="7.5" /><path d="M6.5 10.5l2.5 2.5 4.5-5" /></svg>Delay alerts with severity levels</li>
                        <li class="flex items-center gap-3 [&>svg]:text-indigo-600"><svg class="h-5 w-5 shrink-0" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="10" cy="10" r="7.5" /><path d="M6.5 10.5l2.5 2.5 4.5-5" /></svg>Colour-blind friendly interface</li>
                    </ul>
                </div>

                <p class="text-sm text-gray-600">&copy; {{ date('Y') }} {{ strtoupper(config('app.name')) }}</p>
            </div>

        <div class="flex flex-col items-center justify-center px-4 py-10 sm:px-6 ">
            <a href="/" class="mb-8 lg:hidden" aria-label="{{ config('app.name') }}">
                <x-application-logo />
            </a>

            <div class="w-full max-w-md rounded-2xl p-8 shadow-sm ring-1 ring-gray-200 bg-white/90 backdrop-blur-sm">
                {{ $slot }}
            </div>
        </div>
        </div>
    </div>
</body>
</html>
