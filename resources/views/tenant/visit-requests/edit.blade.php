<x-app-layout>
    <x-slot name="header">
        <p class="eyebrow">{{ __('Your visit requests') }}</p>
        <h1 class="mt-1 text-2xl font-bold tracking-tight text-brand">{{ __('Reschedule your visit') }}</h1>
    </x-slot>

    <div class="mx-auto max-w-xl px-4 py-8 sm:px-6 lg:px-8">
        <form method="POST" action="{{ route('tenant.visit-requests.update', $visitRequest) }}" class="rounded-2xl border border-line bg-white p-6 shadow-sm">
            @csrf
            @method('PATCH')
            <h2 class="text-lg font-bold text-brand">{{ $visitRequest->listing->title }}</h2>
            <p class="mt-1 text-sm text-muted">{{ __('Current time: :time', ['time' => $visitRequest->requested_at->format('M j, Y g:i A')]) }}</p>
            <x-visit-time-input class="mt-5" :slots="$visitSlots" />
            <p class="mt-4 text-sm leading-6 text-muted">{{ __('The landlord needs to confirm the new time.') }}</p>
            <div class="mt-5 flex flex-wrap items-center gap-3">
                <button type="submit" @disabled($visitSlots?->isEmpty()) class="btn btn-main">{{ __('Send new time') }}</button>
                <a href="{{ route('tenant.dashboard') }}" class="btn btn-secondary btn-small">{{ __('Go back') }}</a>
            </div>
        </form>
    </div>
</x-app-layout>
