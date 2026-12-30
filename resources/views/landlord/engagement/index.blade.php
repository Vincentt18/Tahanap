<x-app-layout>
    <x-slot name="header">
        <p class="text-sm font-semibold uppercase tracking-[0.15em] text-[#b66b1e]">{{ __('Landlord workspace') }}</p>
        <h1 class="mt-1 text-2xl font-bold tracking-tight text-[#123f42]">{{ __('Inquiries and visits') }}</h1>
    </x-slot>

    <div class="mx-auto max-w-6xl px-4 py-8 sm:px-6 lg:px-8">
        <x-flash-status class="mb-6" />

        @error('visit')
            <div role="alert" class="mb-6 rounded-2xl border border-[#e2b9ae] bg-[#fff0ec] px-4 py-3 text-sm text-[#8b3c2c]">{{ $message }}</div>
        @enderror

        <section aria-labelledby="inquiries-heading">
            <h2 id="inquiries-heading" class="text-xl font-bold text-[#123f42]">{{ __('Tenant inquiries') }}</h2>
            <div class="mt-4 space-y-4">
                @forelse ($inquiries as $inquiry)
                    <article class="rounded-3xl border border-[#e7e2d7] bg-white p-5 shadow-sm">
                        <div class="flex flex-wrap items-start justify-between gap-4">
                            <div>
                                <h3 class="font-bold text-[#123f42]">{{ $inquiry->listing->title }}</h3>
                                <p class="mt-1 text-sm text-[#52676a]">{{ $inquiry->tenant->name }} · {{ $inquiry->tenant->email }} · {{ $inquiry->created_at->format('M j, Y g:i A') }}</p>
                                @if ($inquiry->room)
                                    <p class="mt-1 text-sm text-[#52676a]">{{ __('Room: :name', ['name' => $inquiry->room->name]) }}</p>
                                @endif
                            </div>
                            <div class="flex flex-wrap gap-2">
                                @if ($inquiry->has_new_reply)
                                    <span class="rounded-full bg-[#c57d2a] px-3 py-1 text-xs font-semibold text-white">{{ __('New reply') }}</span>
                                @endif
                                <span class="rounded-full bg-[#edf4ef] px-3 py-1 text-xs font-semibold text-[#24543e]">{{ __(ucfirst($inquiry->status)) }}</span>
                            </div>
                        </div>
                        <p class="mt-4 whitespace-pre-line text-sm leading-6 text-[#40575a]">{{ $inquiry->message }}</p>
                        <a href="{{ route('inquiries.show', $inquiry) }}" class="mt-3 inline-block text-sm font-semibold text-[#123f42] underline decoration-[#c57d2a] underline-offset-4">{{ $inquiry->replies_count > 0 ? trans_choice('View conversation (:count reply)|View conversation (:count replies)', $inquiry->replies_count) : __('Reply to tenant') }}</a>
                        <form method="POST" action="{{ route('landlord.inquiries.update', $inquiry) }}" class="mt-4 flex flex-wrap items-end gap-3 border-t border-[#eeeae2] pt-4">
                            @csrf
                            @method('PATCH')
                            <div>
                                <label for="inquiry-status-{{ $inquiry->id }}" class="block text-xs font-semibold text-[#52676a]">{{ __('Update status') }}</label>
                                <select id="inquiry-status-{{ $inquiry->id }}" name="status" class="mt-1 rounded-xl border-[#d6d2c8] text-sm focus:border-[#123f42] focus:ring-[#123f42]">
                                    @foreach (['new' => 'New', 'contacted' => 'Contacted', 'closed' => 'Closed'] as $value => $label)
                                        <option value="{{ $value }}" @selected($inquiry->status === $value)>{{ __($label) }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <button type="submit" class="rounded-xl bg-[#123f42] px-4 py-2.5 text-sm font-semibold text-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#c57d2a]">{{ __('Save status') }}</button>
                        </form>
                    </article>
                @empty
                    <p class="rounded-3xl border border-dashed border-[#cfc9bc] bg-white px-6 py-10 text-center text-sm text-[#52676a]">{{ __('No tenant inquiries yet.') }}</p>
                @endforelse
            </div>
            <div class="mt-4">{{ $inquiries->links() }}</div>
        </section>

        <section class="mt-10" aria-labelledby="visits-heading">
            <h2 id="visits-heading" class="text-xl font-bold text-[#123f42]">{{ __('Visit requests') }}</h2>
            <div class="mt-4 space-y-4">
                @forelse ($visitRequests as $visitRequest)
                    <article class="rounded-3xl border border-[#e7e2d7] bg-white p-5 shadow-sm">
                        <div class="flex flex-wrap items-start justify-between gap-4">
                            <div>
                                <h3 class="font-bold text-[#123f42]">{{ $visitRequest->listing->title }}</h3>
                                <p class="mt-1 text-sm text-[#52676a]">{{ $visitRequest->tenant->name }} · {{ $visitRequest->tenant->email }}</p>
                                <p class="mt-1 text-sm text-[#52676a]">{{ __('Preferred time: :time', ['time' => $visitRequest->requested_at->format('M j, Y g:i A')]) }}</p>
                                @if ($visitRequest->room)
                                    <p class="mt-1 text-sm text-[#52676a]">{{ __('Room: :name', ['name' => $visitRequest->room->name]) }}</p>
                                @endif
                            </div>
                            <span class="rounded-full bg-[#fbf4e8] px-3 py-1 text-xs font-semibold text-[#76501d]">{{ __(ucfirst($visitRequest->status)) }}</span>
                        </div>
                        @if ($visitRequest->message)
                            <p class="mt-4 whitespace-pre-line text-sm leading-6 text-[#40575a]">{{ $visitRequest->message }}</p>
                        @endif
                        <x-visit-attendance :visit-request="$visitRequest" is-landlord class="mt-4" />
                        @if ($visitRequest->status !== 'cancelled' && ! $visitRequest->hasPassed())
                        <form method="POST" action="{{ route('landlord.visit-requests.update', $visitRequest) }}" class="mt-4 flex flex-wrap items-end gap-3 border-t border-[#eeeae2] pt-4">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="visit_time" value="{{ $visitRequest->requested_at->format('Y-m-d H:i') }}">
                            <div>
                                <label for="visit-status-{{ $visitRequest->id }}" class="block text-xs font-semibold text-[#52676a]">{{ __('Respond') }}</label>
                                <select id="visit-status-{{ $visitRequest->id }}" name="status" class="mt-1 rounded-xl border-[#d6d2c8] text-sm focus:border-[#123f42] focus:ring-[#123f42]">
                                    @foreach (['confirmed' => 'Confirm', 'declined' => 'Decline'] as $value => $label)
                                        <option value="{{ $value }}" @selected($visitRequest->status === $value)>{{ __($label) }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <button type="submit" class="rounded-xl bg-[#123f42] px-4 py-2.5 text-sm font-semibold text-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#c57d2a]">{{ __('Save response') }}</button>
                        </form>
                        @endif
                    </article>
                @empty
                    <p class="rounded-3xl border border-dashed border-[#cfc9bc] bg-white px-6 py-10 text-center text-sm text-[#52676a]">{{ __('No visit requests yet.') }}</p>
                @endforelse
            </div>
            <div class="mt-4">{{ $visitRequests->links() }}</div>
        </section>
    </div>
</x-app-layout>
