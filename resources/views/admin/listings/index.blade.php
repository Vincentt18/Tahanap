<x-app-layout>
    <x-slot name="header">
        <p class="text-sm font-semibold uppercase tracking-[0.15em] text-[#b66b1e]">{{ __('Admin workspace') }}</p>
        <h1 class="mt-1 text-2xl font-bold tracking-tight text-[#123f42]">{{ __('Listing approval queue') }}</h1>
    </x-slot>

    <div class="mx-auto max-w-6xl px-4 py-8 sm:px-6 lg:px-8">
        <x-flash-status class="mb-6" />

        @forelse ($listings as $listing)
            <article class="mb-5 rounded-3xl border border-[#e7e2d7] bg-white p-5 shadow-sm sm:p-7">
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <span class="rounded-full bg-[#fbf4e8] px-3 py-1 text-xs font-semibold text-[#76501d]">{{ __('Pending review') }}</span>
                        <h2 class="mt-3 text-xl font-bold text-[#123f42]">{{ $listing->title }}</h2>
                        <p class="mt-1 text-sm text-[#52676a]">{{ $listing->neighborhood }} · {{ __('Submitted :time', ['time' => $listing->created_at->diffForHumans()]) }}</p>
                        <p class="mt-2 text-sm text-[#52676a]">{{ __('Landlord: :name (:email)', ['name' => $listing->landlord->name, 'email' => $listing->landlord->email]) }}</p>
                        <a href="{{ route('listings.show', $listing->slug) }}" class="mt-2 inline-block text-sm font-semibold text-[#123f42] underline decoration-[#c57d2a] underline-offset-4">{{ __('Preview public page') }}</a>
                    </div>
                </div>

                <p class="mt-5 whitespace-pre-line text-sm leading-6 text-[#40575a]">{{ $listing->description }}</p>

                @if ($listing->photos->isNotEmpty())
                    <div class="mt-5 grid grid-cols-2 gap-3 sm:grid-cols-4">
                        @foreach ($listing->photos as $photo)
                            <img src="{{ $photo->thumbnailUrl() }}" loading="lazy" alt="{{ $photo->alt_text ?? $listing->title }}" class="aspect-[4/3] w-full rounded-2xl object-cover">
                        @endforeach
                    </div>
                @endif

                <div class="mt-5 overflow-x-auto">
                    <table class="w-full min-w-[36rem] text-left text-sm">
                        <thead class="text-xs uppercase tracking-wide text-[#52676a]">
                            <tr><th class="pb-2 pe-4">{{ __('Room') }}</th><th class="pb-2 pe-4">{{ __('Type') }}</th><th class="pb-2 pe-4">{{ __('Rent') }}</th><th class="pb-2 pe-4">{{ __('Availability') }}</th></tr>
                        </thead>
                        <tbody class="divide-y divide-[#eeeae2]">
                            @forelse ($listing->rooms as $room)
                                <tr>
                                    <td class="py-2 pe-4 font-medium text-[#123f42]">{{ $room->name }}</td>
                                    <td class="py-2 pe-4">{{ __(ucfirst($room->room_type)) }}</td>
                                    <td class="py-2 pe-4">₱{{ number_format($room->monthly_rent) }} / {{ __('month') }}</td>
                                    <td class="py-2 pe-4">{{ $room->is_available ? __('Available') : __('Unavailable') }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="py-3 text-[#8b3c2c]">{{ __('No rooms added yet. Ask the landlord to add room information before publication.') }}</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="mt-6 grid gap-4 border-t border-[#eeeae2] pt-5 md:grid-cols-[1fr_auto]">
                    <form method="POST" action="{{ route('admin.listings.reject', $listing) }}" class="flex flex-col gap-3 sm:flex-row sm:items-end">
                        @csrf
                        <div class="min-w-0 flex-1">
                            <label for="reason-{{ $listing->id }}" class="block text-sm font-semibold text-[#123f42]">{{ __('Feedback if changes are needed') }}</label>
                            <textarea id="reason-{{ $listing->id }}" name="rejection_reason" rows="2" minlength="10" maxlength="1000" required placeholder="{{ __('Explain what the landlord should update.') }}" class="mt-1 block w-full rounded-xl border-[#d6d2c8] text-sm focus:border-[#123f42] focus:ring-[#123f42]">{{ old('rejection_reason') }}</textarea>
                            @error('rejection_reason')<p class="mt-1 text-sm text-[#8b3c2c]">{{ $message }}</p>@enderror
                        </div>
                        <button type="submit" class="rounded-xl border border-[#e2b9ae] px-5 py-3 text-sm font-semibold text-[#8b3c2c] hover:bg-[#fff0ec] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#c57d2a]">{{ __('Request changes') }}</button>
                    </form>

                    @if ($listing->rooms->isNotEmpty())
                        <form method="POST" action="{{ route('admin.listings.approve', $listing) }}" class="flex items-end">
                            @csrf
                            <button type="submit" class="w-full rounded-xl bg-[#123f42] px-5 py-3 text-sm font-semibold text-white hover:bg-[#0d3032] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#c57d2a]">{{ __('Approve listing') }}</button>
                        </form>
                    @else
                        <p class="self-end text-sm text-[#52676a]">{{ __('Approval is available after room details are added.') }}</p>
                    @endif
                </div>
            </article>
        @empty
            <div class="rounded-3xl border border-dashed border-[#cfc9bc] bg-white px-6 py-14 text-center">
                <p class="text-lg font-semibold text-[#123f42]">{{ __('The approval queue is clear.') }}</p>
                <p class="mt-2 text-sm text-[#52676a]">{{ __('New landlord submissions will appear here.') }}</p>
            </div>
        @endforelse

        <div class="mt-6">{{ $listings->links() }}</div>
    </div>
</x-app-layout>
