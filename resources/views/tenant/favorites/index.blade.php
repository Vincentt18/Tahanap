<x-app-layout>
    <x-slot name="header">
        <p class="text-sm font-semibold uppercase tracking-[0.15em] text-[#b66b1e]">Saved places</p>
        <h1 class="mt-1 text-2xl font-bold tracking-tight text-[#123f42]">Your favorites</h1>
    </x-slot>

    <div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
        @if (session('status'))
            <div role="status" class="mb-6 rounded-2xl border border-[#bfd8cc] bg-[#edf7f0] px-4 py-3 text-sm text-[#24543e]">{{ session('status') }}</div>
        @endif

        @if ($listings->isNotEmpty())
            <div data-card-stagger class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($listings as $listing)
                    @include('listings.card', ['listing' => $listing])
                @endforeach
            </div>
            <div class="mt-6">{{ $listings->links() }}</div>
        @else
            <div class="rounded-3xl border border-dashed border-[#cfc9bc] bg-white px-6 py-14 text-center">
                <h2 class="text-lg font-semibold text-[#123f42]">No favorites saved yet.</h2>
                <p class="mt-2 text-sm leading-6 text-[#52676a]">Save a place while browsing to keep it close at hand.</p>
                <a href="{{ route('listings.search') }}" class="mt-5 inline-flex rounded-xl bg-[#123f42] px-5 py-3 text-sm font-semibold text-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#c57d2a]">Browse rooms</a>
            </div>
        @endif
    </div>
</x-app-layout>
