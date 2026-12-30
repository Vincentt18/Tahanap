<x-app-layout>
    <x-slot name="header">
        <p class="text-sm font-semibold uppercase tracking-[0.15em] text-[#b66b1e]">{{ __('Landlord workspace') }}</p>
        <h1 class="mt-1 text-2xl font-bold tracking-tight text-[#123f42]">{{ __('Statistics') }}</h1>
    </x-slot>

    <div class="mx-auto max-w-6xl px-4 py-8 sm:px-6 lg:px-8">
        <x-flash-status class="mb-6" />

        <section aria-labelledby="trends-heading" class="mb-10">
            <h2 id="trends-heading" class="text-xl font-bold text-[#123f42]">{{ __('Over time') }}</h2>
            <form method="GET" action="{{ route('landlord.statistics') }}" class="mt-3 flex flex-wrap items-end gap-3">
                <div>
                    <label for="days" class="block text-sm font-semibold text-[#123f42]">{{ __('Period') }}</label>
                    <select id="days" name="days" class="mt-1 block rounded-xl border-[#d6d2c8] text-sm focus:border-[#123f42] focus:ring-[#123f42]">
                        @foreach ([7 => __('Last 7 days'), 30 => __('Last 30 days'), 84 => __('Last 12 weeks')] as $value => $label)
                            <option value="{{ $value }}" @selected($days === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                @if ($listings->count() > 1)
                    <div class="min-w-0 max-w-full">
                        <label for="listing" class="block text-sm font-semibold text-[#123f42]">{{ __('Listing') }}</label>
                        <select id="listing" name="listing" class="mt-1 block max-w-full rounded-xl border-[#d6d2c8] text-sm focus:border-[#123f42] focus:ring-[#123f42] sm:max-w-xs">
                            <option value="">{{ __('All listings') }}</option>
                            @foreach ($listings->sortBy('title') as $listing)
                                <option value="{{ $listing->id }}" @selected($selectedListing?->is($listing))>{{ $listing->title }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif
                <button type="submit" class="rounded-xl bg-[#123f42] px-5 py-2.5 text-sm font-semibold text-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#c57d2a] focus-visible:ring-offset-2">{{ __('Show') }}</button>
            </form>
            <div class="mt-4 grid gap-4 md:grid-cols-2">
                @foreach ($trends as $label => $trend)
                    <x-trend-chart :label="__($label)" :trend="$trend" :days="$days" />
                @endforeach
            </div>
            <p class="mt-3 text-xs text-[#52676a]">
                @if ($viewsRecordedSince)
                    {{ __('Daily views are recorded since :date.', ['date' => $viewsRecordedSince->format('M j, Y')]) }}
                @endif
                {{ __('Saves that tenants removed later are not counted.') }}
            </p>
        </section>

        <h2 class="mb-3 text-xl font-bold text-[#123f42]">{{ __('All time') }}</h2>
        <dl class="grid grid-cols-2 gap-4 lg:grid-cols-4">
            @foreach ($totals as $label => $total)
                <div class="rounded-2xl border border-[#e7e2d7] bg-white p-5 shadow-sm">
                    <dt class="text-sm text-[#52676a]">{{ __($label) }}</dt>
                    <dd class="mt-1 text-3xl font-bold text-[#123f42]">{{ number_format($total) }}</dd>
                </div>
            @endforeach
        </dl>
        <p class="mt-3 text-xs text-[#52676a]">{{ __('Views count each visitor once per visit to the site. Your own views are not included.') }}</p>

        <div class="mt-6 overflow-x-auto rounded-3xl border border-[#e7e2d7] bg-white shadow-sm">
            <table class="w-full min-w-[44rem] text-left text-sm">
                <caption class="sr-only">{{ __('Statistics for each listing') }}</caption>
                <thead class="bg-[#f7f5ef] text-xs uppercase tracking-wide text-[#52676a]">
                    <tr>
                        <th scope="col" class="px-5 py-4">{{ __('Listing') }}</th>
                        <th scope="col" class="px-5 py-4 text-right">{{ __('Views') }}</th>
                        <th scope="col" class="px-5 py-4 text-right">{{ __('Saves') }}</th>
                        <th scope="col" class="px-5 py-4 text-right">{{ __('Inquiries') }}</th>
                        <th scope="col" class="px-5 py-4 text-right">{{ __('Visit requests') }}</th>
                        <th scope="col" class="px-5 py-4">{{ __('Reviews') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#eeeae2] text-[#40575a]">
                    @forelse ($listings as $listing)
                        <tr>
                            <td class="px-5 py-4">
                                <a href="{{ route('landlord.listings.edit', $listing) }}" class="font-semibold text-[#123f42] underline decoration-[#c57d2a] underline-offset-2">{{ $listing->title }}</a>
                                <p class="mt-1 text-xs">{{ __(ucfirst($listing->status)) }}</p>
                            </td>
                            <td class="px-5 py-4 text-right tabular-nums">{{ number_format($listing->view_count) }}</td>
                            <td class="px-5 py-4 text-right tabular-nums">{{ number_format($listing->favorites_count) }}</td>
                            <td class="px-5 py-4 text-right tabular-nums">{{ number_format($listing->inquiries_count) }}</td>
                            <td class="px-5 py-4 text-right tabular-nums">{{ number_format($listing->visit_requests_count) }}</td>
                            <td class="px-5 py-4">
                                @if ($listing->reviews_count > 0)
                                    <a href="{{ route('listings.show', $listing->slug) }}#reviews" class="underline decoration-[#c57d2a] underline-offset-2"><x-rating :average="$listing->reviews_avg_rating" :count="$listing->reviews_count" /></a>
                                @else
                                    {{ __('No reviews yet') }}
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-12 text-center text-[#52676a]">{{ __('Statistics will appear after you add a listing.') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-app-layout>
