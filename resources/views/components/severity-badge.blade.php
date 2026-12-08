@props(['severity', 'label' => null])

@php
    $classes = match ($severity->value) {
        'LOW' => 'bg-yellow-100 text-yellow-800',
        'MEDIUM' => 'bg-orange-100 text-orange-800',
        'HIGH' => 'bg-red-100 text-red-800',
    };
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex rounded-full px-2 py-1 text-xs font-semibold '.$classes]) }}>{{ $label ? $label.' · ' : '' }}{{ $severity->label() }}</span>
