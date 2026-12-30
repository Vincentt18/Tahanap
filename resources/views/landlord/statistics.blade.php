<x-app-layout>
    <x-slot name="header">
        <p class="text-sm font-semibold uppercase tracking-[0.15em] text-[#b66b1e]">{{ __('Landlord workspace') }}</p>
        <h1 class="mt-1 text-2xl font-bold tracking-tight text-[#123f42]">{{ __('Statistics') }}</h1>
    </x-slot>

    <div class="mx-auto max-w-6xl px-4 py-8 sm:px-6 lg:px-8">
        <x-flash-status class="mb-6" />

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
                                    <x-rating :average="$listing->reviews_avg_rating" :count="$listing->reviews_count" />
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
