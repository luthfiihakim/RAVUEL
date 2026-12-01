@props(['active'])

@php
    $classes = ($active ?? false)
        ? 'block w-full border-l-4 border-indigo-600 bg-indigo-50 ps-3 pe-4 py-2 text-start text-base font-semibold text-indigo-800 transition duration-150 ease-in-out focus:outline-none'
        : 'block w-full border-l-4 border-transparent ps-3 pe-4 py-2 text-start text-base font-medium text-gray-600 transition duration-150 ease-in-out hover:border-gray-300 hover:bg-gray-50 hover:text-gray-900 focus:outline-none';
@endphp

<a {{ $attributes->merge(['class' => $classes]) }} @if ($active ?? false) aria-current="page" @endif>{{ $slot }}</a>
