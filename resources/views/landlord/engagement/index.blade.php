<x-app-layout>
    <x-slot name="header">
        <p class="eyebrow">{{ __('Landlord workspace') }}</p>
        <h1 class="mt-1 text-2xl font-bold tracking-tight text-brand">{{ __('Inquiries and visits') }}</h1>
    </x-slot>

    <div class="mx-auto max-w-6xl px-4 py-8 sm:px-6 lg:px-8">
        <x-flash-status class="mb-6" />

        @error('visit')
            <div role="alert" class="mb-6 rounded-2xl border border-danger-line bg-danger-soft px-4 py-3 text-sm text-danger">{{ $message }}</div>
        @enderror

        <section aria-labelledby="inquiries-heading">
            <h2 id="inquiries-heading" class="text-xl font-bold text-brand">{{ __('Tenant inquiries') }}</h2>
            <div class="mt-4 space-y-4">
                @forelse ($inquiries as $inquiry)
                    <article class="rounded-2xl border border-line bg-white p-5 shadow-sm">
                        <div class="flex flex-wrap items-start justify-between gap-4">
                            <div>
                                <h3 class="font-bold text-brand">{{ $inquiry->listing->title }}</h3>
                                <p class="mt-1 text-sm text-muted">{{ $inquiry->tenant->name }} · {{ $inquiry->tenant->email }} · {{ $inquiry->created_at->format('M j, Y g:i A') }}</p>
                                @if ($inquiry->room)
                                    <p class="mt-1 text-sm text-muted">{{ __('Room: :name', ['name' => $inquiry->room->name]) }}</p>
                                @endif
                            </div>
                            <div class="flex flex-wrap gap-2">
                                @if ($inquiry->has_new_reply)
                                    <span class="rounded-full bg-gold-dark px-3 py-1 text-xs font-semibold text-white">{{ __('New reply') }}</span>
                                @endif
                                <span class="rounded-full bg-good-soft px-3 py-1 text-xs font-semibold text-good">{{ __(ucfirst($inquiry->status)) }}</span>
                            </div>
                        </div>
                        <p class="mt-4 whitespace-pre-line text-sm leading-6 text-body">{{ $inquiry->message }}</p>
                        <a href="{{ route('inquiries.show', $inquiry) }}" class="link mt-3 inline-block">{{ $inquiry->replies_count > 0 ? trans_choice('View conversation (:count reply)|View conversation (:count replies)', $inquiry->replies_count) : __('Reply to tenant') }}</a>
                        <form method="POST" action="{{ route('landlord.inquiries.update', $inquiry) }}" class="mt-4 flex flex-wrap items-end gap-3 border-t border-line-soft pt-4">
                            @csrf
                            @method('PATCH')
                            <div>
                                <label for="inquiry-status-{{ $inquiry->id }}" class="block text-xs font-semibold text-muted">{{ __('Update status') }}</label>
                                <select id="inquiry-status-{{ $inquiry->id }}" name="status" class="mt-1 rounded-xl border-field text-sm focus:border-brand focus:ring-brand">
                                    @foreach (['new' => 'New', 'contacted' => 'Contacted', 'closed' => 'Closed'] as $value => $label)
                                        <option value="{{ $value }}" @selected($inquiry->status === $value)>{{ __($label) }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <button type="submit" class="btn btn-main">{{ __('Save status') }}</button>
                        </form>
                        <x-move-in :listing="$inquiry->listing" :tenant="$inquiry->tenant" :move-in="$moveIns->get($inquiry->listing_id.'-'.$inquiry->user_id)" form-key="inquiry-{{ $inquiry->id }}" class="mt-4 border-t border-line-soft pt-4" />
                    </article>
                @empty
                    <x-empty-state icon="message" heading="p" :title="__('No tenant inquiries yet.')" :href="route('landlord.listings.index')" :action="__('Manage your listings')" />
                @endforelse
            </div>
            <div class="mt-4">{{ $inquiries->links() }}</div>
        </section>

        <section class="mt-10" aria-labelledby="visits-heading">
            <h2 id="visits-heading" class="text-xl font-bold text-brand">{{ __('Visit requests') }}</h2>
            <div class="mt-4 space-y-4">
                @forelse ($visitRequests as $visitRequest)
                    <article class="rounded-2xl border border-line bg-white p-5 shadow-sm">
                        <div class="flex flex-wrap items-start justify-between gap-4">
                            <div>
                                <h3 class="font-bold text-brand">{{ $visitRequest->listing->title }}</h3>
                                <p class="mt-1 text-sm text-muted">{{ $visitRequest->tenant->name }} · {{ $visitRequest->tenant->email }}</p>
                                <p class="mt-1 text-sm text-muted">{{ __('Preferred time: :time', ['time' => $visitRequest->requested_at->format('M j, Y g:i A')]) }}</p>
                                @if ($visitRequest->room)
                                    <p class="mt-1 text-sm text-muted">{{ __('Room: :name', ['name' => $visitRequest->room->name]) }}</p>
                                @endif
                            </div>
                            <span class="rounded-full bg-warn-soft px-3 py-1 text-xs font-semibold text-warn">{{ __(ucfirst($visitRequest->status)) }}</span>
                        </div>
                        @if ($visitRequest->message)
                            <p class="mt-4 whitespace-pre-line text-sm leading-6 text-body">{{ $visitRequest->message }}</p>
                        @endif
                        <x-visit-attendance :visit-request="$visitRequest" is-landlord class="mt-4" />
                        @if ($visitRequest->status !== 'cancelled' && ! $visitRequest->hasPassed())
                        <form method="POST" action="{{ route('landlord.visit-requests.update', $visitRequest) }}" class="mt-4 flex flex-wrap items-end gap-3 border-t border-line-soft pt-4">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="visit_time" value="{{ $visitRequest->requested_at->format('Y-m-d H:i') }}">
                            <div>
                                <label for="visit-status-{{ $visitRequest->id }}" class="block text-xs font-semibold text-muted">{{ __('Respond') }}</label>
                                <select id="visit-status-{{ $visitRequest->id }}" name="status" class="mt-1 rounded-xl border-field text-sm focus:border-brand focus:ring-brand">
                                    @foreach (['confirmed' => 'Confirm', 'declined' => 'Decline'] as $value => $label)
                                        <option value="{{ $value }}" @selected($visitRequest->status === $value)>{{ __($label) }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <button type="submit" class="btn btn-main">{{ __('Save response') }}</button>
                        </form>
                        @endif
                        @if ($visitRequest->hasPassed())
                            <x-move-in :listing="$visitRequest->listing" :tenant="$visitRequest->tenant" :move-in="$moveIns->get($visitRequest->listing_id.'-'.$visitRequest->user_id)" form-key="visit-{{ $visitRequest->id }}" class="mt-4 border-t border-line-soft pt-4" />
                        @endif
                    </article>
                @empty
                    <x-empty-state icon="calendar" heading="p" :title="__('No visit requests yet.')" :href="route('landlord.listings.index')" :action="__('Manage your listings')" />
                @endforelse
            </div>
            <div class="mt-4">{{ $visitRequests->links() }}</div>
        </section>
    </div>
</x-app-layout>
