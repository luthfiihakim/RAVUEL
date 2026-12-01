@props(['status'])

@if ($status)
    <div {{ $attributes->merge(['class' => 'flex items-start gap-2 rounded-lg bg-green-50 p-3 text-sm font-medium text-green-800 ring-1 ring-green-200']) }} role="status">
        <svg class="mt-0.5 h-4 w-4 shrink-0" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="10" cy="10" r="7.5" /><path d="M6.5 10.5l2.5 2.5 4.5-5" /></svg>
        <span>{{ $status }}</span>
    </div>
@endif
