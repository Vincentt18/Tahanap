<x-app-layout>
    <x-slot name="header">
        <p class="eyebrow">{{ __('Tenant account') }}</p>
        <h1 class="mt-1 text-2xl font-bold tracking-tight text-brand">{{ __('Messages') }}</h1>
    </x-slot>

    <div class="mx-auto max-w-4xl px-4 py-8 sm:px-6 lg:px-8">
        <x-flash-status class="mb-6" />

        @forelse ($inquiries as $inquiry)
            @include('tenant.inquiries.card')
        @empty
            <x-empty-state icon="message" :title="__('No messages yet.')" :text="__('You have not sent an inquiry yet. Open a listing to ask the landlord a question.')" :href="route('listings.search')" :action="__('Find a room')" />
        @endforelse
        <div class="mt-6">{{ $inquiries->links() }}</div>
    </div>
</x-app-layout>
