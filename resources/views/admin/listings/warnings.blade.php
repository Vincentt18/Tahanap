@if ($check['warnings'] !== [])
    <section aria-labelledby="warnings-heading" class="mt-5 rounded-2xl border border-warn-line bg-warn-soft p-4 text-sm text-warn sm:p-5">
        <h3 id="warnings-heading" class="flex items-center gap-2 text-base font-bold"><x-icon name="shield" />{{ trans_choice(':count warning sign to check|:count warning signs to check', count($check['warnings'])) }}</h3>
        <p class="mt-1 leading-6">{{ __('These are automatic hints and can be wrong. Only admins see them.') }}</p>
        <ul class="mt-4 space-y-3">
            @foreach ($check['warnings'] as $warning)
                <li class="flex gap-3 rounded-xl bg-white p-4 text-body">
                    <x-icon :name="$warning['icon']" class="mt-0.5 text-warn" />
                    <div class="min-w-0">
                        <p class="font-semibold text-brand">{{ $warning['title'] }}</p>
                        <p class="mt-1 break-words leading-6">{{ $warning['text'] }}</p>
                        @if ($warning['photoPairs'] !== [])
                            <ul class="mt-3 flex flex-wrap gap-3">
                                @foreach ($warning['photoPairs'] as [$photo, $otherPhoto])
                                    <li class="flex gap-1 rounded-xl border border-line p-1">
                                        <img src="{{ $photo->thumbnailUrl() }}" loading="lazy" alt="{{ __('Photo in this listing') }}" class="h-20 w-24 rounded-lg object-cover">
                                        <img src="{{ $otherPhoto->thumbnailUrl() }}" loading="lazy" alt="{{ __('Photo in the other listing') }}" class="h-20 w-24 rounded-lg object-cover">
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                        @if ($warning['listing'])
                            <a href="{{ route('listings.show', $warning['listing']->slug) }}" class="link mt-3 inline-block">{{ __('Open the other listing') }}</a>
                        @endif
                    </div>
                </li>
            @endforeach
        </ul>
    </section>
@else
    <p class="mt-5 flex items-start gap-2 rounded-2xl bg-cream p-4 text-sm leading-6 text-body"><x-icon name="shield" class="mt-0.5 text-brand" />{{ __('The automatic check found no warning signs. Please still read the listing yourself.') }}</p>
@endif
@if (! $check['isRentCompared'] && $listing->rooms->isNotEmpty())
    <p class="mt-2 text-xs leading-5 text-muted">{{ __('The rent was not compared, because there are not enough similar rooms nearby yet.') }}</p>
@endif
