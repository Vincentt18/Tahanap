<x-app-layout>
    <x-slot name="header">
        <p class="text-sm font-semibold uppercase tracking-[0.15em] text-[#b66b1e]">Landlord workspace</p>
        <h1 class="mt-1 text-2xl font-bold tracking-tight text-[#123f42]">Inquiries and visits</h1>
    </x-slot>

    <div class="mx-auto max-w-6xl px-4 py-8 sm:px-6 lg:px-8">
        @if (session('status'))
            <div role="status" class="mb-6 rounded-2xl border border-[#bfd8cc] bg-[#edf7f0] px-4 py-3 text-sm text-[#24543e]">{{ session('status') }}</div>
        @endif

        <section aria-labelledby="inquiries-heading">
            <h2 id="inquiries-heading" class="text-xl font-bold text-[#123f42]">Tenant inquiries</h2>
            <div class="mt-4 space-y-4">
                @forelse ($inquiries as $inquiry)
                    <article class="rounded-3xl border border-[#e7e2d7] bg-white p-5 shadow-sm">
                        <div class="flex flex-wrap items-start justify-between gap-4">
                            <div>
                                <h3 class="font-bold text-[#123f42]">{{ $inquiry->listing->title }}</h3>
                                <p class="mt-1 text-sm text-[#52676a]">{{ $inquiry->tenant->name }} · {{ $inquiry->tenant->email }} · {{ $inquiry->created_at->format('M j, Y g:i A') }}</p>
                                @if ($inquiry->room)
                                    <p class="mt-1 text-sm text-[#52676a]">Room: {{ $inquiry->room->name }}</p>
                                @endif
                            </div>
                            <span class="rounded-full bg-[#edf4ef] px-3 py-1 text-xs font-semibold text-[#24543e]">{{ ucfirst($inquiry->status) }}</span>
                        </div>
                        <p class="mt-4 whitespace-pre-line text-sm leading-6 text-[#40575a]">{{ $inquiry->message }}</p>
                        <form method="POST" action="{{ route('landlord.inquiries.update', $inquiry) }}" class="mt-4 flex flex-wrap items-end gap-3 border-t border-[#eeeae2] pt-4">
                            @csrf
                            @method('PATCH')
                            <div>
                                <label for="inquiry-status-{{ $inquiry->id }}" class="block text-xs font-semibold text-[#52676a]">Update status</label>
                                <select id="inquiry-status-{{ $inquiry->id }}" name="status" class="mt-1 rounded-xl border-[#d6d2c8] text-sm focus:border-[#123f42] focus:ring-[#123f42]">
                                    @foreach (['new' => 'New', 'contacted' => 'Contacted', 'closed' => 'Closed'] as $value => $label)
                                        <option value="{{ $value }}" @selected($inquiry->status === $value)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <button type="submit" class="rounded-xl bg-[#123f42] px-4 py-2.5 text-sm font-semibold text-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#c57d2a]">Save status</button>
                        </form>
                    </article>
                @empty
                    <p class="rounded-3xl border border-dashed border-[#cfc9bc] bg-white px-6 py-10 text-center text-sm text-[#52676a]">No tenant inquiries yet.</p>
                @endforelse
            </div>
            <div class="mt-4">{{ $inquiries->links() }}</div>
        </section>

        <section class="mt-10" aria-labelledby="visits-heading">
            <h2 id="visits-heading" class="text-xl font-bold text-[#123f42]">Visit requests</h2>
            <div class="mt-4 space-y-4">
                @forelse ($visitRequests as $visitRequest)
                    <article class="rounded-3xl border border-[#e7e2d7] bg-white p-5 shadow-sm">
                        <div class="flex flex-wrap items-start justify-between gap-4">
                            <div>
                                <h3 class="font-bold text-[#123f42]">{{ $visitRequest->listing->title }}</h3>
                                <p class="mt-1 text-sm text-[#52676a]">{{ $visitRequest->tenant->name }} · {{ $visitRequest->tenant->email }}</p>
                                <p class="mt-1 text-sm text-[#52676a]">Preferred: {{ $visitRequest->requested_at->format('M j, Y g:i A') }}</p>
                                @if ($visitRequest->room)
                                    <p class="mt-1 text-sm text-[#52676a]">Room: {{ $visitRequest->room->name }}</p>
                                @endif
                            </div>
                            <span class="rounded-full bg-[#fbf4e8] px-3 py-1 text-xs font-semibold text-[#76501d]">{{ ucfirst($visitRequest->status) }}</span>
                        </div>
                        @if ($visitRequest->message)
                            <p class="mt-4 whitespace-pre-line text-sm leading-6 text-[#40575a]">{{ $visitRequest->message }}</p>
                        @endif
                        <form method="POST" action="{{ route('landlord.visit-requests.update', $visitRequest) }}" class="mt-4 flex flex-wrap items-end gap-3 border-t border-[#eeeae2] pt-4">
                            @csrf
                            @method('PATCH')
                            <div>
                                <label for="visit-status-{{ $visitRequest->id }}" class="block text-xs font-semibold text-[#52676a]">Respond</label>
                                <select id="visit-status-{{ $visitRequest->id }}" name="status" class="mt-1 rounded-xl border-[#d6d2c8] text-sm focus:border-[#123f42] focus:ring-[#123f42]">
                                    @foreach (['confirmed' => 'Confirm', 'declined' => 'Decline'] as $value => $label)
                                        <option value="{{ $value }}" @selected($visitRequest->status === $value)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <button type="submit" class="rounded-xl bg-[#123f42] px-4 py-2.5 text-sm font-semibold text-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#c57d2a]">Save response</button>
                        </form>
                    </article>
                @empty
                    <p class="rounded-3xl border border-dashed border-[#cfc9bc] bg-white px-6 py-10 text-center text-sm text-[#52676a]">No visit requests yet.</p>
                @endforelse
            </div>
            <div class="mt-4">{{ $visitRequests->links() }}</div>
        </section>
    </div>
</x-app-layout>
