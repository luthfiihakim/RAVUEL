@props(['label', 'value', 'note' => null, 'tone' => 'brand', 'icon' => 'box', 'alert' => null])

@php
    $chip = match ($tone) {
        'green' => 'bg-green-100 text-green-700',
        'red' => 'bg-red-100 text-red-700',
        'amber' => 'bg-orange-100 text-orange-800',
        'gray' => 'bg-gray-100 text-gray-700',
        default => 'bg-indigo-100 text-indigo-700',
    };
@endphp

<div {{ $attributes->merge(['class' => 'bg-white shadow-sm ring-1 ring-gray-200 rounded-xl p-5']) }}>
    <div class="flex items-start justify-between gap-3">
        <div class="text-xs font-semibold uppercase tracking-wide text-gray-600">{{ $label }}</div>
        <span class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg {{ $chip }}">
            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                @switch($icon)
                    @case('check')<circle cx="12" cy="12" r="9"/><path d="m8 12.5 2.8 2.8L16 9.5"/>@break
                    @case('clock')<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>@break
                    @case('alert')<path d="M12 3.5 21.5 20h-19z"/><path d="M12 10v4.5M12 17.2v.01"/>@break
                    @case('flag')<path d="M5 21V4M5 4h11l-2 4 2 4H5"/>@break
                    @default<path d="M3.5 7.5 12 3.5l8.5 4v9L12 20.5l-8.5-4zM3.5 7.5 12 11.5l8.5-4M12 11.5v9"/>
                @endswitch
            </svg>
        </span>
    </div>
    <div class="mt-2 text-3xl font-bold tracking-tight text-gray-900">{{ $value }}</div>
    @if ($alert)
        <div class="mt-1 inline-flex items-center gap-1 text-xs font-semibold {{ $tone === 'red' ? 'text-red-700' : 'text-orange-800' }}">
            <svg class="h-3.5 w-3.5" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M8 2.5 14 13H2z"/><path d="M8 6.5v3M8 11.3v.01"/></svg>
            {{ $alert }}
        </div>
    @elseif ($note)
        <div class="mt-1 text-xs text-gray-600">{{ $note }}</div>
    @endif
</div>
