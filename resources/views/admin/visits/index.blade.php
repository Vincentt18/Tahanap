<x-app-layout>
    <x-slot name="header">
        <p class="eyebrow">{{ __('Admin workspace') }}</p>
        <h1 class="mt-1 text-2xl font-bold tracking-tight text-brand">{{ __('Visit disagreements') }}</h1>
    </x-slot>

    <div class="mx-auto max-w-5xl px-4 py-8 sm:px-6 lg:px-8">
        <x-flash-status class="mb-6" />
        <p class="mb-5 text-sm leading-6 text-muted">{{ __('The tenant says these visits took place, and the landlord says they did not. Contact both before you decide.') }}</p>

        <div class="space-y-4">
            @forelse ($visitRequests as $visitRequest)
                @php($review = $visitRequest->listing->reviews->firstWhere('user_id', $visitRequest->user_id))
                <article class="rounded-2xl border border-line bg-white p-5 shadow-sm">
                    <h2 class="font-bold text-brand">{{ $visitRequest->listing->title }}</h2>
                    <p class="mt-1 text-sm text-muted">{{ $visitRequest->requested_at->format('M j, Y g:i A') }}</p>
                    <dl class="mt-3 grid gap-3 text-sm sm:grid-cols-2">
                        @foreach ([[__('Tenant'), $visitRequest->tenant], [__('Landlord'), $visitRequest->listing->landlord]] as [$label, $person])
                            <div class="min-w-0">
                                <dt class="text-xs font-semibold text-muted">{{ $label }}</dt>
                                <dd class="break-words text-body">{{ $person->name }}<br>{{ $person->email }}@if ($person->phone)<br>{{ $person->phone }}@endif</dd>
                            </div>
                        @endforeach
                    </dl>
                    @if ($review)
                        <div class="mt-4 rounded-2xl bg-cream p-4 text-sm leading-6 text-body">
                            <p class="font-semibold text-brand">{{ __('Review of this tenant') }} · {{ __(':rating out of 5', ['rating' => $review->rating]) }}</p>
                            <p class="whitespace-pre-line break-words">{{ $review->comment }}</p>
                        </div>
                    @endif
                    <form method="POST" action="{{ route('admin.visits.update', $visitRequest) }}" class="mt-4 flex flex-wrap gap-3 border-t border-line-soft pt-4">
                        @csrf
                        @method('PATCH')
                        <button type="submit" name="took_place" value="1" class="btn btn-main">{{ __('It took place') }}</button>
                        <button type="submit" name="took_place" value="0" class="btn btn-danger">{{ $review ? __('It did not take place, delete the review') : __('It did not take place') }}</button>
                    </form>
                </article>
            @empty
                <x-empty-state icon="calendar" heading="p" :title="__('No visit disagreements to check.')" :href="route('dashboard')" :action="__('Go to dashboard')" />
            @endforelse
        </div>
        <div class="mt-6">{{ $visitRequests->links() }}</div>
    </div>
</x-app-layout>
