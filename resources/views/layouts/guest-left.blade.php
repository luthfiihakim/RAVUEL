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
    <div class="grid min-h-screen lg:grid-cols-2">
        <div class="relative hidden flex-col overflow-hidden bg-indigo-700 text-white lg:flex">
            <div class="relative z-10 px-12 pt-12">
                <div class="inline-flex items-center gap-2.5">
                    <svg class="h-10 w-10 shrink-0" viewBox="0 0 32 32" aria-hidden="true">
                        <rect width="32" height="32" rx="9" fill="#FFFFFF" />
                        <path d="M8 22 L14 12 L18 18 L24 10" fill="none" stroke="#0A64A8" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" />
                        <circle cx="8" cy="22" r="2.6" fill="#0A64A8" />
                        <circle cx="24" cy="10" r="3" fill="#E69F00" stroke="#FFFFFF" stroke-width="1.4" />
                    </svg>
                    <span class="text-2xl font-extrabold tracking-[0.18em]">{{ strtoupper(config('app.name')) }}</span>
                </div>

                <div class="mt-14 max-w-md">
                    <h1 class="text-3xl font-bold leading-tight">Every shipment, in plain sight.</h1>
                    <p class="mt-4 text-lg text-indigo-100">Track status, ETA and delays from booking to delivery, with a clear timeline and live map.</p>
                    <ul class="mt-8 space-y-3 text-indigo-50">
                        <li class="flex items-center gap-3"><svg class="h-5 w-5 shrink-0" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="10" cy="10" r="7.5" /><path d="M6.5 10.5l2.5 2.5 4.5-5" /></svg>Real-time tracking timeline</li>
                        <li class="flex items-center gap-3"><svg class="h-5 w-5 shrink-0" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="10" cy="10" r="7.5" /><path d="M6.5 10.5l2.5 2.5 4.5-5" /></svg>Delay alerts with severity levels</li>
                        <li class="flex items-center gap-3"><svg class="h-5 w-5 shrink-0" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="10" cy="10" r="7.5" /><path d="M6.5 10.5l2.5 2.5 4.5-5" /></svg>Colour-blind friendly interface</li>
                    </ul>
                </div>
            </div>

            <div class="relative mt-6 flex-1" style="min-height: 17rem">
                <x-world-map tone="dark" class="absolute inset-0 h-full w-full" preserveAspectRatio="xMidYMid meet" />
                <div class="pointer-events-none absolute inset-x-0 top-0 h-20 bg-gradient-to-b from-indigo-700 to-transparent"></div>
            </div>

            <p class="relative z-10 px-12 pb-8 pt-2 text-sm text-indigo-100">&copy; {{ date('Y') }} {{ strtoupper(config('app.name')) }}</p>
        </div>

        <div class="flex flex-col items-center justify-center px-4 py-10 sm:px-6 bg-gray-50">
            <a href="/" class="mb-8 lg:hidden" aria-label="{{ config('app.name') }}">
                <x-application-logo />
            </a>

            <div class="w-full max-w-md rounded-2xl p-8 shadow-sm ring-1 ring-gray-200 bg-white">
                {{ $slot }}
            </div>
        </div>
    </div>
</body>
</html>
