<x-app-layout>
    <x-slot name="header">
        <p class="text-sm font-semibold uppercase tracking-[0.15em] text-[#b66b1e]">{{ __('Tenant account') }}</p>
        <h1 class="mt-1 text-2xl font-bold tracking-tight text-[#123f42]">{{ __('Messages') }}</h1>
    </x-slot>

    <div class="mx-auto max-w-4xl px-4 py-8 sm:px-6 lg:px-8">
        <x-flash-status class="mb-6" />

        @forelse ($inquiries as $inquiry)
            @include('tenant.inquiries.card')
        @empty
            <div class="rounded-3xl border border-dashed border-[#cfc9bc] bg-white px-6 py-14 text-center">
                <h2 class="text-lg font-semibold text-[#123f42]">{{ __('No messages yet.') }}</h2>
                <p class="mt-2 text-sm leading-6 text-[#52676a]">{{ __('You have not sent an inquiry yet. Open a listing to ask the landlord a question.') }}</p>
                <a href="{{ route('listings.search') }}" class="mt-5 inline-flex rounded-xl bg-[#123f42] px-5 py-3 text-sm font-semibold text-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#c57d2a]">{{ __('Find a room') }}</a>
            </div>
        @endforelse
        <div class="mt-6">{{ $inquiries->links() }}</div>
    </div>
</x-app-layout>
