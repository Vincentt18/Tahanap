<x-app-layout>
    <x-slot name="header">
        <p class="eyebrow">{{ __('Landlord workspace') }}</p>
        <h1 class="mt-1 text-2xl font-bold tracking-tight text-brand">{{ __('Create a listing') }}</h1>
    </x-slot>

    <div class="mx-auto max-w-6xl px-4 py-8 sm:px-6 lg:px-8">
        <form x-data="listingForm({{ Js::from([
            'canSaveEarly' => false,
            'labels' => [
                'steps' => collect([__('Details'), __('Location'), __('Amenities'), __('Photos'), __('Review')])->map(fn (string $name, int $index): string => __('Step :number of :total: :name', ['number' => $index + 1, 'total' => 5, 'name' => $name])),
                'none' => __('None'),
                'pinSet' => __('Pin placed on the map'),
                'pinMissing' => __('Place the pin on the map to show where your place is.'),
            ],
        ]) }})" x-on:submit="submit($event)" method="POST" action="{{ route('landlord.listings.store') }}" enctype="multipart/form-data" class="grid grid-cols-1 items-start gap-6 lg:grid-cols-[minmax(0,1fr)_18rem]">
            @csrf
            <div class="space-y-6 rounded-2xl border border-line bg-white p-5 shadow-sm sm:p-8">
                @include('landlord.listings.form', ['listing' => null])
            </div>
            @include('landlord.listings.card-preview', ['listing' => null])
        </form>
    </div>
</x-app-layout>
