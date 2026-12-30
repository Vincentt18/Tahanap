<x-app-layout>
    <x-slot name="header">
        <p class="text-sm font-semibold uppercase tracking-[0.15em] text-[#b66b1e]">{{ __('Admin workspace') }}</p>
        <h1 class="mt-1 text-2xl font-bold tracking-tight text-[#123f42]">{{ __('Visit disagreements') }}</h1>
    </x-slot>

    <div class="mx-auto max-w-5xl px-4 py-8 sm:px-6 lg:px-8">
        <x-flash-status class="mb-6" />
        <p class="mb-5 text-sm leading-6 text-[#52676a]">{{ __('The tenant says these visits took place, and the landlord says they did not. Contact both before you decide.') }}</p>

        <div class="space-y-4">
            @forelse ($visitRequests as $visitRequest)
                @php($review = $visitRequest->listing->reviews->firstWhere('user_id', $visitRequest->user_id))
                <article class="rounded-3xl border border-[#e7e2d7] bg-white p-5 shadow-sm">
                    <h2 class="font-bold text-[#123f42]">{{ $visitRequest->listing->title }}</h2>
                    <p class="mt-1 text-sm text-[#52676a]">{{ $visitRequest->requested_at->format('M j, Y g:i A') }}</p>
                    <dl class="mt-3 grid gap-3 text-sm sm:grid-cols-2">
                        @foreach ([[__('Tenant'), $visitRequest->tenant], [__('Landlord'), $visitRequest->listing->landlord]] as [$label, $person])
                            <div class="min-w-0">
                                <dt class="text-xs font-semibold text-[#52676a]">{{ $label }}</dt>
                                <dd class="break-words text-[#40575a]">{{ $person->name }}<br>{{ $person->email }}@if ($person->phone)<br>{{ $person->phone }}@endif</dd>
                            </div>
                        @endforeach
                    </dl>
                    @if ($review)
                        <div class="mt-4 rounded-2xl bg-[#f7f5ef] p-4 text-sm leading-6 text-[#40575a]">
                            <p class="font-semibold text-[#123f42]">{{ __('Review of this tenant') }} · {{ __(':rating out of 5', ['rating' => $review->rating]) }}</p>
                            <p class="whitespace-pre-line break-words">{{ $review->comment }}</p>
                        </div>
                    @endif
                    <form method="POST" action="{{ route('admin.visits.update', $visitRequest) }}" class="mt-4 flex flex-wrap gap-3 border-t border-[#eeeae2] pt-4">
                        @csrf
                        @method('PATCH')
                        <button type="submit" name="took_place" value="1" class="rounded-xl bg-[#123f42] px-4 py-2.5 text-sm font-semibold text-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#c57d2a]">{{ __('It took place') }}</button>
                        <button type="submit" name="took_place" value="0" class="rounded-xl border border-[#e2b9ae] px-4 py-2.5 text-sm font-semibold text-[#8b3c2c] hover:bg-[#fff0ec] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#c57d2a]">{{ $review ? __('It did not take place, delete the review') : __('It did not take place') }}</button>
                    </form>
                </article>
            @empty
                <p class="rounded-3xl border border-dashed border-[#cfc9bc] bg-white px-6 py-10 text-center text-sm text-[#52676a]">{{ __('No visit disagreements to check.') }}</p>
            @endforelse
        </div>
        <div class="mt-6">{{ $visitRequests->links() }}</div>
    </div>
</x-app-layout>
