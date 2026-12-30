@props(['label', 'trend', 'days'])
@php
    $highest = max(1, ...array_column($trend['bars'], 'value'));
    $change = $trend['change'];
@endphp
<section class="rounded-2xl border border-[#e7e2d7] bg-white p-5 shadow-sm" x-data="{ active: null, bars: {{ Js::from($trend['bars']) }} }">
    <h3 class="text-sm font-semibold text-[#52676a]">{{ $label }}</h3>
    <p class="mt-1 text-3xl font-bold text-[#123f42]">{{ number_format($trend['total']) }}</p>
    <p class="mt-1 text-sm text-[#52676a]">
        @if ($change === null)
            {{ __('Not enough history to compare yet') }}
        @elseif ($change === 0)
            {{ __('Same as the :days days before', ['days' => $days]) }}
        @elseif ($change > 0)
            ↑ {{ __(':amount more than the :days days before', ['amount' => number_format($change), 'days' => $days]) }}
        @else
            ↓ {{ __(':amount fewer than the :days days before', ['amount' => number_format(abs($change)), 'days' => $days]) }}
        @endif
    </p>

    @if ($trend['total'] === 0)
        <p class="mt-4 grid h-32 place-items-center rounded-xl bg-[#f7f5ef] px-4 text-center text-sm text-[#52676a]">{{ __('Nothing in this period.') }}</p>
    @else
        <div class="mt-3" aria-hidden="true">
            <p class="h-5 truncate text-sm text-[#52676a]"><template x-if="active !== null"><span><strong class="text-[#123f42]" x-text="bars[active].value"></strong> · <span x-text="bars[active].label"></span></span></template></p>
            <div class="relative mt-1 border-t border-[#e7e2d7]">
                <span class="absolute right-0 top-0.5 text-xs text-[#52676a]">{{ number_format($highest) }}</span>
                <div class="me-7 flex h-24 items-stretch border-b border-[#cfc9bc]" @mouseleave="active = null">
                    @foreach ($trend['bars'] as $index => $bar)
                        <div data-trend-bar class="flex min-w-0 flex-1 cursor-default items-end justify-center px-px" @mouseenter="active = {{ $index }}" @click="active = {{ $index }}" :class="active === {{ $index }} && 'bg-[#eaf2ef]'">
                            @if ($bar['value'] > 0)
                                <span class="block w-full max-w-6 rounded-t bg-[#2f7a78]" style="height: {{ max(3, round($bar['value'] / $highest * 100, 1)) }}%"></span>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
            <p class="me-7 mt-1 flex justify-between text-xs text-[#52676a]"><span>{{ $trend['bars'][0]['label'] }}</span><span>{{ last($trend['bars'])['label'] }}</span></p>
        </div>
    @endif

    <details class="mt-3 text-sm text-[#40575a]">
        <summary class="cursor-pointer font-semibold text-[#123f42] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#c57d2a]">{{ __('Show as a table') }}</summary>
        <div class="mt-2 max-h-56 overflow-y-auto">
            <table class="w-full text-left">
                <thead><tr><th scope="col" class="py-1">{{ __('Date') }}</th><th scope="col" class="py-1 pe-3 text-right">{{ $label }}</th></tr></thead>
                <tbody>
                    @foreach (array_reverse($trend['bars']) as $bar)
                        <tr class="border-t border-[#eeeae2]"><td class="py-1">{{ $bar['label'] }}</td><td class="py-1 pe-3 text-right tabular-nums">{{ number_format($bar['value']) }}</td></tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </details>
</section>
