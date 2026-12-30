<x-app-layout>
    <x-slot name="header">
        <p class="text-sm font-semibold uppercase tracking-[0.15em] text-[#b66b1e]">{{ __('Your visit requests') }}</p>
        <h1 class="mt-1 text-2xl font-bold tracking-tight text-[#123f42]">{{ __('Reschedule your visit') }}</h1>
    </x-slot>

    <div class="mx-auto max-w-xl px-4 py-8 sm:px-6 lg:px-8">
        <form method="POST" action="{{ route('tenant.visit-requests.update', $visitRequest) }}" class="rounded-3xl border border-[#e7e2d7] bg-white p-6 shadow-sm">
            @csrf
            @method('PATCH')
            <h2 class="text-lg font-bold text-[#123f42]">{{ $visitRequest->listing->title }}</h2>
            <p class="mt-1 text-sm text-[#52676a]">{{ __('Current time: :time', ['time' => $visitRequest->requested_at->format('M j, Y g:i A')]) }}</p>
            <x-visit-time-input class="mt-5" :slots="$visitSlots" />
            <p class="mt-4 text-sm leading-6 text-[#52676a]">{{ __('The landlord needs to confirm the new time.') }}</p>
            <div class="mt-5 flex flex-wrap items-center gap-3">
                <button type="submit" @disabled($visitSlots?->isEmpty()) class="rounded-xl bg-[#123f42] px-5 py-3 text-sm font-semibold text-white hover:bg-[#0d3032] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#c57d2a] disabled:cursor-not-allowed disabled:opacity-50">{{ __('Send new time') }}</button>
                <a href="{{ route('tenant.dashboard') }}" class="rounded-xl border border-[#d6d2c8] px-4 py-2 text-sm font-semibold text-[#123f42] hover:border-[#123f42] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#c57d2a]">{{ __('Go back') }}</a>
            </div>
        </form>
    </div>
</x-app-layout>
