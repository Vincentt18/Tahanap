@if ($paginator->hasPages())
    @php
        $box = 'inline-flex min-h-10 min-w-10 items-center justify-center rounded-xl border px-3 text-sm font-semibold';
        $link = $box.' border-[#d6d2c8] bg-white text-[#123f42] hover:border-[#123f42] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#c57d2a]';
        $disabled = $box.' cursor-not-allowed border-[#e7e2d7] bg-[#f7f5ef] text-[#8a9899]';
    @endphp
    <nav role="navigation" aria-label="{{ __('Pagination Navigation') }}" class="flex flex-wrap items-center justify-between gap-3">
        <p class="text-sm text-[#52676a]">
            {{ __('Showing') }} <span class="font-semibold">{{ $paginator->firstItem() }}</span> {{ __('to') }} <span class="font-semibold">{{ $paginator->lastItem() }}</span> {{ __('of') }} <span class="font-semibold">{{ $paginator->total() }}</span> {{ __('results') }}
        </p>
        <div class="flex flex-wrap items-center gap-2">
            @if ($paginator->onFirstPage())
                <span aria-disabled="true" class="{{ $disabled }}">{{ __('Previous') }}</span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="{{ $link }}">{{ __('Previous') }}</a>
            @endif
            @foreach ($elements as $element)
                @if (is_string($element))
                    <span class="hidden px-1 text-[#52676a] sm:inline" aria-hidden="true">{{ $element }}</span>
                @else
                    @foreach ($element as $page => $url)
                        @if ($page === $paginator->currentPage())
                            <span aria-current="page" class="{{ $box }} hidden border-[#123f42] bg-[#123f42] text-white sm:inline-flex">{{ $page }}</span>
                        @else
                            <a href="{{ $url }}" aria-label="{{ __('Go to page :page', ['page' => $page]) }}" class="{{ $link }} hidden sm:inline-flex">{{ $page }}</a>
                        @endif
                    @endforeach
                @endif
            @endforeach
            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="{{ $link }}">{{ __('Next') }}</a>
            @else
                <span aria-disabled="true" class="{{ $disabled }}">{{ __('Next') }}</span>
            @endif
        </div>
    </nav>
@endif
