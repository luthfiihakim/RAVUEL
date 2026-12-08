@props(['status'])

@php
    $map = [
        'CREATED' => ['bg-gray-100 text-gray-700 ring-gray-300', '<circle cx="10" cy="10" r="6.5" stroke-dasharray="2.5 2.5" />'],
        'BOOKED' => ['bg-blue-100 text-blue-800 ring-blue-300', '<circle cx="10" cy="10" r="7" /><path d="M10 6v4l3 2" />'],
        'PICKED_UP' => ['bg-purple-100 text-purple-800 ring-purple-300', '<path d="M3 6.5 10 3l7 3.5v7L10 17l-7-3.5z" /><path d="M3 6.5l7 3.5 7-3.5M10 10v7" />'],
        'IN_TRANSIT' => ['bg-indigo-100 text-indigo-800 ring-indigo-300', '<path d="M3.5 10h12M11 5l5 5-5 5" />'],
        'DELIVERED' => ['bg-green-100 text-green-800 ring-green-300', '<circle cx="10" cy="10" r="7.5" /><path d="M6.5 10.5l2.5 2.5 4.5-5" />'],
        'CANCELLED' => ['bg-gray-700 text-white ring-gray-700', '<circle cx="10" cy="10" r="7.5" /><path d="M7.5 7.5l5 5m0-5l-5 5" />'],
    ];
    [$classes, $icon] = $map[$status->value];
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-1 whitespace-nowrap rounded-full px-2.5 py-1 text-xs font-semibold ring-1 ring-inset '.$classes]) }}>
    <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $icon !!}</svg>
    {{ $status->label() }}
</span>
