<x-app-layout>
    <x-slot name="header">
        <p class="text-sm font-semibold uppercase tracking-[0.15em] text-[#b66b1e]">{{ __('Admin workspace') }}</p>
        <h1 class="mt-1 text-2xl font-bold tracking-tight text-[#123f42]">{{ __('Reported listings') }}</h1>
    </x-slot>

    <div class="mx-auto max-w-5xl px-4 py-8 sm:px-6 lg:px-8">
        <x-flash-status class="mb-6" />

        @forelse ($reports as $report)
            <article class="mb-5 rounded-3xl border border-[#e7e2d7] bg-white p-5 shadow-sm sm:p-7">
                <span class="rounded-full bg-[#fff0ec] px-3 py-1 text-xs font-semibold text-[#8b3c2c]">{{ __(\App\Models\ListingReport::REASONS[$report->reason] ?? $report->reason) }}</span>
                <h2 class="mt-3 text-xl font-bold text-[#123f42]"><a href="{{ route('listings.show', $report->listing->slug) }}" class="underline decoration-[#c57d2a] underline-offset-4">{{ $report->listing->title }}</a></h2>
                <p class="mt-1 text-sm text-[#52676a]">{{ __('Landlord: :name (:email)', ['name' => $report->listing->landlord->name, 'email' => $report->listing->landlord->email]) }}</p>
                <a href="{{ route('admin.users.index', ['q' => $report->listing->landlord->email]) }}" class="mt-1 inline-block text-sm font-semibold text-[#8b3c2c] underline decoration-[#e2b9ae] underline-offset-4">{{ __('Open landlord account') }}</a>
                <p class="mt-1 text-sm text-[#52676a]">{{ __('Reported by :name (:email)', ['name' => $report->reporter->name, 'email' => $report->reporter->email]) }} · {{ $report->updated_at->format('M j, Y g:i A') }}</p>
                @if ($report->details)
                    <p class="mt-4 whitespace-pre-line break-words text-sm leading-6 text-[#40575a]">{{ $report->details }}</p>
                @endif

                <div class="mt-6 grid gap-4 border-t border-[#eeeae2] pt-5 md:grid-cols-[1fr_auto]">
                    <form method="POST" action="{{ route('admin.reports.take-down', $report) }}" class="flex flex-col gap-3 sm:flex-row sm:items-end">
                        @csrf
                        <input type="hidden" name="report_id" value="{{ $report->id }}">
                        <div class="min-w-0 flex-1">
                            <label for="reason-{{ $report->id }}" class="block text-sm font-semibold text-[#123f42]">{{ __('Reason sent to the landlord') }}</label>
                            <textarea id="reason-{{ $report->id }}" name="rejection_reason" rows="2" minlength="10" maxlength="1000" required class="mt-1 block w-full rounded-xl border-[#d6d2c8] text-sm focus:border-[#123f42] focus:ring-[#123f42]">{{ (int) old('report_id') === $report->id ? old('rejection_reason') : '' }}</textarea>
                            <p class="mt-1 text-xs leading-5 text-[#52676a]">{{ __('Taking it down also cancels upcoming visits and tells the tenants.') }}</p>
                            @if ((int) old('report_id') === $report->id)
                                <x-input-error :messages="$errors->get('rejection_reason')" class="mt-1" />
                            @endif
                        </div>
                        <button type="submit" class="rounded-xl border border-[#e2b9ae] px-5 py-3 text-sm font-semibold text-[#8b3c2c] hover:bg-[#fff0ec] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#c57d2a]">{{ __('Take down listing') }}</button>
                    </form>
                    <form method="POST" action="{{ route('admin.reports.dismiss', $report) }}" class="flex items-end">
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="w-full rounded-xl bg-[#123f42] px-5 py-3 text-sm font-semibold text-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#c57d2a]">{{ __('Dismiss report') }}</button>
                    </form>
                </div>
            </article>
        @empty
            <p class="rounded-3xl border border-dashed border-[#cfc9bc] bg-white px-6 py-14 text-center text-sm text-[#52676a]">{{ __('There are no open reports.') }}</p>
        @endforelse

        <div class="mt-6">{{ $reports->links() }}</div>
    </div>
</x-app-layout>
