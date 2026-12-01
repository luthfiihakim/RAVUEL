@props(['severity' => null, 'label' => null])

@php
    [$classes, $bars] = match ($severity?->value) {
        'LOW' => ['bg-yellow-100 text-yellow-800 ring-yellow-400', 1],
        'MEDIUM' => ['bg-orange-100 text-orange-800 ring-orange-400', 2],
        'HIGH' => ['bg-red-700 text-white ring-red-700', 3],
        default => ['bg-gray-100 text-gray-700 ring-gray-300', 0],
    };
    $text = $severity?->label() ?? ($label ? null : 'Delayed');
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-1.5 whitespace-nowrap rounded-full px-2.5 py-1 text-xs font-semibold ring-1 ring-inset '.$classes]) }}>
    <svg class="h-3 w-4 shrink-0" viewBox="0 0 16 12" fill="currentColor" aria-hidden="true">
        <rect x="1" y="7" width="3.5" height="5" rx="1" opacity="{{ $bars >= 1 ? 1 : 0.3 }}" />
        <rect x="6.25" y="3.5" width="3.5" height="8.5" rx="1" opacity="{{ $bars >= 2 ? 1 : 0.3 }}" />
        <rect x="11.5" y="0" width="3.5" height="12" rx="1" opacity="{{ $bars >= 3 ? 1 : 0.3 }}" />
    </svg>
    <span>{{ $label ? $label.($text ? ' · ' : '') : '' }}{{ $text }}</span>
</span>
