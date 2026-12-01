@inject('ticker', 'App\Services\TickerService')

@php
    $items = $ticker->for(auth()->user());
    $duration = max(40, count($items) * 9);
    $tones = [
        'info' => 'text-white',
        'ok' => 'text-green-200',
        'warn' => 'text-orange-200',
    ];
@endphp

<div x-data="{ paused: false }" class="bg-gray-900 text-white" role="region" aria-label="Live updates">
    <style nonce="{{ $cspNonce ?? '' }}">
        .rv-ticker-track { animation: rv-ticker var(--rv-duration, 60s) linear infinite; }
        .rv-ticker-viewport:hover .rv-ticker-track,
        .rv-ticker-viewport:focus-within .rv-ticker-track,
        .rv-ticker-track.rv-paused { animation-play-state: paused; }
        @keyframes rv-ticker { from { transform: translateX(0); } to { transform: translateX(-50%); } }
        .rv-live-dot { animation: rv-live 1.8s ease-in-out infinite; }
        @keyframes rv-live { 0%, 100% { opacity: 1; } 50% { opacity: 0.35; } }
        @media (prefers-reduced-motion: reduce) {
            .rv-ticker-track, .rv-live-dot { animation: none; }
            .rv-ticker-viewport { overflow-x: auto; }
            .rv-ticker-copy[data-copy="2"] { display: none; }
        }
    </style>

    <div class="mx-auto flex max-w-7xl items-center gap-3 px-4 sm:px-6 lg:px-8">
        <span class="flex shrink-0 items-center gap-2 py-2 text-xs font-bold uppercase tracking-wider text-orange-300">
            <span class="rv-live-dot inline-block h-2 w-2 rounded-full bg-orange-400" aria-hidden="true"></span>
            Live
        </span>

        <div class="rv-ticker-viewport relative min-w-0 flex-1 overflow-hidden py-2" style="--rv-duration: {{ $duration }}s">
            <div class="rv-ticker-track flex w-max items-center" :class="{ 'rv-paused': paused }">
                @foreach ([1, 2] as $copy)
                    <ul class="rv-ticker-copy flex shrink-0 items-center" style="min-width: 100vw" data-copy="{{ $copy }}" @if ($copy === 2) aria-hidden="true" @endif>
                        @foreach ($items as $item)
                            <li class="flex items-center gap-2 whitespace-nowrap px-5 text-sm {{ $tones[$item['tone']] ?? 'text-white' }}">
                                <x-icon :name="$item['icon']" class="h-4 w-4 shrink-0" />
                                @if ($item['url'])
                                    <a href="{{ $item['url'] }}" class="underline-offset-4 hover:underline" @if ($copy === 2) tabindex="-1" @endif>{{ $item['text'] }}</a>
                                @else
                                    <span>{{ $item['text'] }}</span>
                                @endif
                                <span class="ms-3 text-indigo-300" aria-hidden="true">&#9670;</span>
                            </li>
                        @endforeach
                    </ul>
                @endforeach
            </div>

            <div class="pointer-events-none absolute inset-y-0 start-0 w-8 bg-gradient-to-r from-gray-900 to-transparent"></div>
            <div class="pointer-events-none absolute inset-y-0 end-0 w-8 bg-gradient-to-l from-gray-900 to-transparent"></div>
        </div>

        <button type="button" @click="paused = ! paused" :aria-pressed="paused.toString()" class="shrink-0 rounded-md p-1.5 text-gray-300 hover:bg-white/10 hover:text-white focus:outline-none" aria-label="Pause or resume the scrolling updates" title="Pause or resume">
            <svg x-show="! paused" class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M6 4h3v12H6zM11 4h3v12h-3z" /></svg>
            <svg x-show="paused" x-cloak class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M6 4l10 6-10 6z" /></svg>
        </button>
    </div>
</div>
