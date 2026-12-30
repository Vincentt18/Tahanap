<x-app-layout>
    <x-slot name="header">
        <p class="text-sm font-semibold uppercase tracking-[0.15em] text-[#b66b1e]">{{ __('Admin workspace') }}</p>
        <h1 class="mt-1 text-2xl font-bold tracking-tight text-[#123f42]">{{ __('Landlord verifications') }}</h1>
    </x-slot>

    <div class="mx-auto max-w-5xl px-4 py-8 sm:px-6 lg:px-8">
        <x-flash-status class="mb-6" />

        @forelse ($verifications as $verification)
            <article class="mb-5 rounded-3xl border border-[#e7e2d7] bg-white p-5 shadow-sm sm:p-7">
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div class="min-w-0">
                        <h2 class="break-words text-xl font-bold text-[#123f42]">{{ $verification->landlord->name }}</h2>
                        <p class="mt-1 break-words text-sm text-[#52676a]">{{ $verification->landlord->email }}@if ($verification->landlord->phone) · {{ $verification->landlord->phone }}@endif</p>
                        <p class="mt-1 text-sm text-[#52676a]">{{ __(\App\Models\LandlordVerification::DOCUMENT_TYPES[$verification->document_type] ?? $verification->document_type) }} · {{ $verification->created_at->format('M j, Y g:i A') }}</p>
                    </div>
                    <a href="{{ route('admin.verifications.document', $verification) }}" target="_blank" rel="noopener" class="rounded-xl border border-[#d6d2c8] px-4 py-2 text-sm font-semibold text-[#123f42] hover:border-[#123f42] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#c57d2a]">{{ __('Open document') }}</a>
                </div>

                <div class="mt-6 grid gap-4 border-t border-[#eeeae2] pt-5 md:grid-cols-[1fr_auto]">
                    <form method="POST" action="{{ route('admin.verifications.reject', $verification) }}" class="flex flex-col gap-3 sm:flex-row sm:items-end">
                        @csrf
                        <input type="hidden" name="verification_id" value="{{ $verification->id }}">
                        <div class="min-w-0 flex-1">
                            <label for="reason-{{ $verification->id }}" class="block text-sm font-semibold text-[#123f42]">{{ __('Reason sent to the landlord') }}</label>
                            <textarea id="reason-{{ $verification->id }}" name="rejection_reason" rows="2" minlength="10" maxlength="1000" required class="mt-1 block w-full rounded-xl border-[#d6d2c8] text-sm focus:border-[#123f42] focus:ring-[#123f42]">{{ (int) old('verification_id') === $verification->id ? old('rejection_reason') : '' }}</textarea>
                            @if ((int) old('verification_id') === $verification->id)
                                <x-input-error :messages="$errors->get('rejection_reason')" class="mt-1" />
                            @endif
                        </div>
                        <button type="submit" class="rounded-xl border border-[#e2b9ae] px-5 py-3 text-sm font-semibold text-[#8b3c2c] hover:bg-[#fff0ec] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#c57d2a]">{{ __('Reject and delete document') }}</button>
                    </form>
                    <form method="POST" action="{{ route('admin.verifications.approve', $verification) }}" class="flex items-end">
                        @csrf
                        <button type="submit" class="w-full rounded-xl bg-[#123f42] px-5 py-3 text-sm font-semibold text-white hover:bg-[#0d3032] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#c57d2a]">{{ __('Approve and verify') }}</button>
                    </form>
                </div>
            </article>
        @empty
            <p class="rounded-3xl border border-dashed border-[#cfc9bc] bg-white px-6 py-14 text-center text-sm text-[#52676a]">{{ __('There are no documents to check.') }}</p>
        @endforelse

        <div class="mt-6">{{ $verifications->links() }}</div>
    </div>
</x-app-layout>
