<x-app-layout>
    <x-slot name="header">
        <p class="eyebrow">{{ $listing->title }}</p>
        <h1 class="mt-1 text-2xl font-bold tracking-tight text-brand">{{ __('Edit room') }}</h1>
    </x-slot>

    <div class="mx-auto max-w-3xl px-4 py-8 sm:px-6 lg:px-8">
        <form method="POST" action="{{ route('landlord.listings.rooms.update', [$listing, $room]) }}" class="space-y-5 rounded-2xl border border-line bg-white p-6 shadow-sm sm:p-8">
            @csrf
            @method('PUT')
            @include('landlord.rooms.form', ['room' => $room])
            <div class="flex justify-end gap-3 border-t border-line-soft pt-5">
                <a href="{{ route('landlord.listings.edit', $listing) }}" class="btn btn-secondary">{{ __('Cancel') }}</a>
                <button type="submit" class="btn btn-main">{{ __('Save room') }}</button>
            </div>
        </form>
    </div>
</x-app-layout>
