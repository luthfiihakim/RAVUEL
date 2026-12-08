@props(['active' => false, 'icon', 'tone' => 'blue', 'mobile' => false])

@php
    $inactiveIcon = [
        'blue' => 'text-blue-300',
        'orange' => 'text-orange-300',
        'green' => 'text-green-300',
        'purple' => 'text-purple-300',
        'yellow' => 'text-yellow-300',
        'gray' => 'text-gray-300',
    ][$tone] ?? 'text-blue-300';

    $activeIcon = [
        'blue' => 'text-blue-600',
        'orange' => 'text-orange-600',
        'green' => 'text-green-600',
        'purple' => 'text-purple-600',
        'yellow' => 'text-yellow-700',
        'gray' => 'text-gray-600',
    ][$tone] ?? 'text-blue-600';

    if ($mobile) {
        $classes = $active
            ? 'flex w-full items-center gap-3 rounded-lg bg-white px-3 py-2.5 text-base font-semibold text-indigo-800 shadow-sm'
            : 'flex w-full items-center gap-3 rounded-lg px-3 py-2.5 text-base font-medium text-indigo-50 hover:bg-white/15 hover:text-white';
    } else {
        $classes = $active
            ? 'inline-flex items-center gap-2 rounded-lg bg-white px-3 py-2 text-sm font-semibold text-indigo-800 shadow-sm'
            : 'inline-flex items-center gap-2 rounded-lg px-3 py-2 text-sm font-medium text-indigo-50 transition duration-150 ease-in-out hover:bg-white/15 hover:text-white';
    }

    $labelClasses = $mobile || $active ? 'inline' : 'hidden xl:inline';
@endphp

<a {{ $attributes->merge(['class' => $classes, 'title' => trim((string) $slot)]) }} @if ($active) aria-current="page" @endif>
    <x-icon :name="$icon" class="h-5 w-5 shrink-0 {{ $active ? $activeIcon : $inactiveIcon }}" />
    <span class="{{ $labelClasses }}">{{ $slot }}</span>
</a>
