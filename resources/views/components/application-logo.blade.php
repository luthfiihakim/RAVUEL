@props(['tone' => 'dark'])

@php
    $tile = $tone === 'light' ? '#FFFFFF' : '#0A64A8';
    $line = $tone === 'light' ? '#0A64A8' : '#FFFFFF';
    $ring = $tone === 'light' ? '#FFFFFF' : '#FFFFFF';
    $text = $tone === 'light' ? 'text-white' : 'text-gray-900';
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-2.5']) }}>
    <svg class="h-9 w-9 shrink-0" viewBox="0 0 32 32" aria-hidden="true">
        <rect width="32" height="32" rx="9" fill="{{ $tile }}" />
        <path d="M8 22 L14 12 L18 18 L24 10" fill="none" stroke="{{ $line }}" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" />
        <circle cx="8" cy="22" r="2.6" fill="{{ $line }}" />
        <circle cx="24" cy="10" r="3" fill="#E69F00" stroke="{{ $ring }}" stroke-width="1.4" />
    </svg>
    <span class="text-xl font-extrabold tracking-[0.18em] {{ $text }}">{{ strtoupper(config('app.name')) }}</span>
</span>
