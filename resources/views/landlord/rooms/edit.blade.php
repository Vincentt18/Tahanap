<x-app-layout>
    <x-slot name="header">
        <p class="text-sm font-semibold uppercase tracking-[0.15em] text-[#b66b1e]">{{ $listing->title }}</p>
        <h1 class="mt-1 text-2xl font-bold tracking-tight text-[#123f42]">{{ __('Edit room') }}</h1>
    </x-slot>

    <div class="mx-auto max-w-3xl px-4 py-8 sm:px-6 lg:px-8">
        <form method="POST" action="{{ route('landlord.listings.rooms.update', [$listing, $room]) }}" class="space-y-5 rounded-3xl border border-[#e7e2d7] bg-white p-6 shadow-sm sm:p-8">
            @csrf
            @method('PUT')
            @include('landlord.rooms.form', ['room' => $room])
            <div class="flex justify-end gap-3 border-t border-[#eeeae2] pt-5">
                <a href="{{ route('landlord.listings.edit', $listing) }}" class="rounded-xl border border-[#d6d2c8] px-5 py-3 text-sm font-semibold text-[#123f42]">{{ __('Cancel') }}</a>
                <button type="submit" class="rounded-xl bg-[#123f42] px-5 py-3 text-sm font-semibold text-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#c57d2a]">{{ __('Save room') }}</button>
            </div>
        </form>
    </div>
</x-app-layout>
