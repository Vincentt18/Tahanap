<x-app-layout>
    <x-slot name="header">
        <p class="text-sm font-semibold uppercase tracking-[0.15em] text-[#b66b1e]">{{ __('Landlord workspace') }}</p>
        <h1 class="mt-1 text-2xl font-bold tracking-tight text-[#123f42]">{{ __('Create a listing') }}</h1>
    </x-slot>

    <div class="mx-auto max-w-4xl px-4 py-8 sm:px-6 lg:px-8">
        <form method="POST" action="{{ route('landlord.listings.store') }}" enctype="multipart/form-data" class="space-y-6 rounded-3xl border border-[#e7e2d7] bg-white p-6 shadow-sm sm:p-8">
            @csrf
            @include('landlord.listings.form', ['listing' => null])
            <div class="flex flex-wrap justify-end gap-3 border-t border-[#eeeae2] pt-5">
                <a href="{{ route('landlord.listings.index') }}" class="rounded-xl border border-[#d6d2c8] px-5 py-3 text-sm font-semibold text-[#123f42]">{{ __('Cancel') }}</a>
                <button type="submit" class="rounded-xl bg-[#123f42] px-5 py-3 text-sm font-semibold text-white hover:bg-[#0d3032] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#c57d2a]">{{ __('Save for review') }}</button>
            </div>
        </form>
    </div>
</x-app-layout>
