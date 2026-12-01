@props(['active'])

@php
    $classes = ($active ?? false)
        ? 'inline-flex items-center border-b-2 border-indigo-600 px-1 pt-1 text-sm font-semibold leading-5 text-gray-900 transition duration-150 ease-in-out focus:outline-none'
        : 'inline-flex items-center border-b-2 border-transparent px-1 pt-1 text-sm font-medium leading-5 text-gray-600 transition duration-150 ease-in-out hover:border-gray-300 hover:text-gray-900 focus:outline-none';
@endphp

<a {{ $attributes->merge(['class' => $classes]) }} @if ($active ?? false) aria-current="page" @endif>{{ $slot }}</a>
