<x-app-layout>
    <x-slot name="header">
        <p class="eyebrow">{{ __('Admin workspace') }}</p>
        <h1 class="mt-1 text-2xl font-bold tracking-tight text-brand">{{ __('Landlord verifications') }}</h1>
    </x-slot>

    <div class="mx-auto max-w-5xl px-4 py-8 sm:px-6 lg:px-8">
        <x-flash-status class="mb-6" />

        @forelse ($verifications as $verification)
            <article class="mb-5 rounded-2xl border border-line bg-white p-5 shadow-sm sm:p-7">
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div class="min-w-0">
                        <h2 class="break-words text-xl font-bold text-brand">{{ $verification->landlord->name }}</h2>
                        <p class="mt-1 break-words text-sm text-muted">{{ $verification->landlord->email }}@if ($verification->landlord->phone) · {{ $verification->landlord->phone }}@endif</p>
                        <p class="mt-1 text-sm text-muted">{{ __(\App\Models\LandlordVerification::DOCUMENT_TYPES[$verification->document_type] ?? $verification->document_type) }} · {{ $verification->created_at->format('M j, Y g:i A') }}</p>
                    </div>
                    <a href="{{ route('admin.verifications.document', $verification) }}" target="_blank" rel="noopener" class="btn btn-secondary btn-small">{{ __('Open document') }}</a>
                </div>

                <div class="mt-6 grid gap-4 border-t border-line-soft pt-5 md:grid-cols-[1fr_auto]">
                    <form method="POST" action="{{ route('admin.verifications.reject', $verification) }}" class="flex flex-col gap-3 sm:flex-row sm:items-end">
                        @csrf
                        <input type="hidden" name="verification_id" value="{{ $verification->id }}">
                        <div class="min-w-0 flex-1">
                            <label for="reason-{{ $verification->id }}" class="block text-sm font-semibold text-brand">{{ __('Reason sent to the landlord') }}</label>
                            <textarea id="reason-{{ $verification->id }}" name="rejection_reason" rows="2" minlength="10" maxlength="1000" required class="mt-1 block w-full rounded-xl border-field text-sm focus:border-brand focus:ring-brand">{{ (int) old('verification_id') === $verification->id ? old('rejection_reason') : '' }}</textarea>
                            @if ((int) old('verification_id') === $verification->id)
                                <x-input-error :messages="$errors->get('rejection_reason')" class="mt-1" />
                            @endif
                        </div>
                        <button type="submit" class="btn btn-danger">{{ __('Reject and delete document') }}</button>
                    </form>
                    <form method="POST" action="{{ route('admin.verifications.approve', $verification) }}" class="flex items-end">
                        @csrf
                        <button type="submit" class="btn btn-main w-full">{{ __('Approve and verify') }}</button>
                    </form>
                </div>
            </article>
        @empty
            <x-empty-state icon="shield" heading="p" :title="__('There are no documents to check.')" :href="route('dashboard')" :action="__('Go to dashboard')" />
        @endforelse

        <div class="mt-6">{{ $verifications->links() }}</div>
    </div>
</x-app-layout>
