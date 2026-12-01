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
    <div class="relative min-h-screen overflow-hidden bg-indigo-700 text-white">
        <x-world-map tone="dark" class="pointer-events-none absolute left-1/2 top-1/2 h-auto -translate-x-1/2 -translate-y-1/2" style="width: max(100%, 1100px)" />

        <div class="pointer-events-none absolute inset-0 bg-gradient-to-br from-indigo-800/70 via-transparent to-indigo-900/50"></div>

        <div class="relative z-10 mx-auto grid min-h-screen max-w-7xl items-center gap-10 px-6 py-10 lg:grid-cols-[1.1fr_1fr] lg:gap-16 lg:px-12">
            <div class="flex flex-col items-center text-center lg:items-start lg:text-left">
                <a href="/" class="inline-flex items-center gap-4 sm:gap-5" aria-label="{{ config('app.name') }}">
                    <svg class="h-16 w-16 shrink-0 drop-shadow-lg sm:h-20 sm:w-20" viewBox="0 0 32 32" aria-hidden="true">
                        <rect width="32" height="32" rx="9" fill="#FFFFFF" />
                        <path d="M8 22 L14 12 L18 18 L24 10" fill="none" stroke="#0A64A8" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" />
                        <circle cx="8" cy="22" r="2.6" fill="#0A64A8" />
                        <circle cx="24" cy="10" r="3" fill="#E69F00" stroke="#FFFFFF" stroke-width="1.4" />
                    </svg>
                    <span class="text-4xl font-extrabold tracking-[0.18em] sm:text-6xl">{{ strtoupper(config('app.name')) }}</span>
                </a>

                <h1 class="mt-6 text-xl font-semibold text-white sm:text-2xl lg:mt-10 lg:text-3xl">Every shipment, in plain sight.</h1>
                <p class="mt-3 max-w-md text-base text-indigo-100 lg:text-lg">Track status, ETA and delays from booking to delivery, with a clear timeline and live map.</p>

                <ul class="mt-8 hidden space-y-3 text-indigo-50 lg:block">
                    <li class="flex items-center gap-3"><svg class="h-5 w-5 shrink-0" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="10" cy="10" r="7.5" /><path d="M6.5 10.5l2.5 2.5 4.5-5" /></svg>Real-time tracking timeline</li>
                    <li class="flex items-center gap-3"><svg class="h-5 w-5 shrink-0" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="10" cy="10" r="7.5" /><path d="M6.5 10.5l2.5 2.5 4.5-5" /></svg>Delay alerts with severity levels</li>
                    <li class="flex items-center gap-3"><svg class="h-5 w-5 shrink-0" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="10" cy="10" r="7.5" /><path d="M6.5 10.5l2.5 2.5 4.5-5" /></svg>Colour-blind friendly interface</li>
                </ul>
            </div>

            <div class="w-full max-w-md justify-self-center text-gray-900 lg:justify-self-end">
                <div class="rounded-2xl bg-white p-8 shadow-2xl shadow-indigo-950/30 ring-1 ring-white/40">
                    {{ $slot }}
                </div>
                <p class="mt-6 text-center text-sm text-indigo-100 lg:text-right">&copy; {{ date('Y') }} {{ strtoupper(config('app.name')) }}</p>
            </div>
        </div>
    </div>
</body>
</html>