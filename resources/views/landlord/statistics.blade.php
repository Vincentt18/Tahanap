<x-app-layout>
    <x-slot name="header">
        <p class="eyebrow">{{ __('Landlord workspace') }}</p>
        <h1 class="mt-1 text-2xl font-bold tracking-tight text-brand">{{ __('Statistics') }}</h1>
    </x-slot>

    <div class="mx-auto max-w-6xl px-4 py-8 sm:px-6 lg:px-8">
        <x-flash-status class="mb-6" />

        <section aria-labelledby="trends-heading" class="mb-10">
            <h2 id="trends-heading" class="text-xl font-bold text-brand">{{ __('Over time') }}</h2>
            <form method="GET" action="{{ route('landlord.statistics') }}" class="mt-3 flex flex-wrap items-end gap-3">
                <div>
                    <label for="days" class="block text-sm font-semibold text-brand">{{ __('Period') }}</label>
                    <select id="days" name="days" class="mt-1 block rounded-xl border-field text-sm focus:border-brand focus:ring-brand">
                        @foreach ([7 => __('Last 7 days'), 30 => __('Last 30 days'), 84 => __('Last 12 weeks')] as $value => $label)
                            <option value="{{ $value }}" @selected($days === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                @if ($listings->count() > 1)
                    <div class="min-w-0 max-w-full">
                        <label for="listing" class="block text-sm font-semibold text-brand">{{ __('Listing') }}</label>
                        <select id="listing" name="listing" class="mt-1 block max-w-full rounded-xl border-field text-sm focus:border-brand focus:ring-brand sm:max-w-xs">
                            <option value="">{{ __('All listings') }}</option>
                            @foreach ($listings->sortBy('title') as $listing)
                                <option value="{{ $listing->id }}" @selected($selectedListing?->is($listing))>{{ $listing->title }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif
                <button type="submit" class="btn btn-main">{{ __('Show') }}</button>
            </form>
            <div class="mt-4 grid gap-4 md:grid-cols-2">
                @foreach ($trends as $label => $trend)
                    <x-trend-chart :label="__($label)" :trend="$trend" :days="$days" />
                @endforeach
            </div>
            <p class="mt-3 text-xs text-muted">
                @if ($viewsRecordedSince)
                    {{ __('Daily views are recorded since :date.', ['date' => $viewsRecordedSince->format('M j, Y')]) }}
                @endif
                {{ __('Saves that tenants removed later are not counted.') }}
            </p>
        </section>

        <h2 class="mb-3 text-xl font-bold text-brand">{{ __('All time') }}</h2>
        <dl class="grid grid-cols-2 gap-4 md:grid-cols-3 lg:grid-cols-5">
            @foreach ($totals as $label => $total)
                <div class="rounded-2xl border border-line bg-white p-5 shadow-sm">
                    <dt class="text-sm text-muted">{{ __($label) }}</dt>
                    <dd class="mt-1 text-3xl font-bold text-brand">{{ number_format($total) }}</dd>
                </div>
            @endforeach
        </dl>
        <p class="mt-3 text-xs text-muted">{{ __('Views count each visitor once per visit to the site. Your own views are not included.') }} {{ __('Move-ins are the tenants you marked as moved in.') }}</p>

        <div class="mt-6 overflow-x-auto rounded-2xl border border-line bg-white shadow-sm">
            <table class="w-full min-w-[48rem] text-left text-sm">
                <caption class="sr-only">{{ __('Statistics for each listing') }}</caption>
                <thead class="bg-cream text-xs uppercase tracking-wide text-muted">
                    <tr>
                        <th scope="col" class="px-5 py-4">{{ __('Listing') }}</th>
                        <th scope="col" class="px-5 py-4 text-right">{{ __('Views') }}</th>
                        <th scope="col" class="px-5 py-4 text-right">{{ __('Saves') }}</th>
                        <th scope="col" class="px-5 py-4 text-right">{{ __('Inquiries') }}</th>
                        <th scope="col" class="px-5 py-4 text-right">{{ __('Visit requests') }}</th>
                        <th scope="col" class="px-5 py-4 text-right">{{ __('Move-ins') }}</th>
                        <th scope="col" class="px-5 py-4">{{ __('Reviews') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line-soft text-body">
                    @forelse ($listings as $listing)
                        <tr>
                            <td class="px-5 py-4">
                                <a href="{{ route('landlord.listings.edit', $listing) }}" class="link">{{ $listing->title }}</a>
                                <p class="mt-1 text-xs">{{ __(ucfirst($listing->status)) }}</p>
                            </td>
                            <td class="px-5 py-4 text-right tabular-nums">{{ number_format($listing->view_count) }}</td>
                            <td class="px-5 py-4 text-right tabular-nums">{{ number_format($listing->favorites_count) }}</td>
                            <td class="px-5 py-4 text-right tabular-nums">{{ number_format($listing->inquiries_count) }}</td>
                            <td class="px-5 py-4 text-right tabular-nums">{{ number_format($listing->visit_requests_count) }}</td>
                            <td class="px-5 py-4 text-right tabular-nums">{{ number_format($listing->move_ins_count) }}</td>
                            <td class="px-5 py-4">
                                @if ($listing->reviews_count > 0)
                                    <a href="{{ route('listings.show', $listing->slug) }}#reviews" class="underline decoration-gold underline-offset-2"><x-rating :average="$listing->reviews_avg_rating" :count="$listing->reviews_count" /></a>
                                @else
                                    {{ __('No reviews yet') }}
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="p-5"><x-empty-state compact icon="chart" heading="p" :title="__('Statistics will appear after you add a listing.')" :href="route('landlord.listings.create')" :action="__('Add a listing')" /></td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-app-layout>
