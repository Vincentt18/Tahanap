<x-app-layout>
    <x-slot name="header">
        <p class="eyebrow">{{ __('Admin workspace') }}</p>
        <h1 class="mt-1 text-2xl font-bold tracking-tight text-brand">{{ __('Reports') }}</h1>
    </x-slot>

    <div class="mx-auto max-w-5xl px-4 py-8 sm:px-6 lg:px-8">
        <x-flash-status class="mb-6" />

        <h2 class="mb-4 text-xl font-bold text-brand">{{ __('Reported listings') }}</h2>
        @forelse ($reports as $report)
            <article class="mb-5 rounded-2xl border border-line bg-white p-5 shadow-sm sm:p-7">
                <span class="rounded-full bg-danger-soft px-3 py-1 text-xs font-semibold text-danger">{{ __(\App\Models\ListingReport::REASONS[$report->reason] ?? $report->reason) }}</span>
                <h3 class="mt-3 text-xl font-bold text-brand"><a href="{{ route('listings.show', $report->listing->slug) }}" class="underline decoration-gold underline-offset-4">{{ $report->listing->title }}</a></h3>
                <p class="mt-1 text-sm text-muted">{{ __('Landlord: :name (:email)', ['name' => $report->listing->landlord->name, 'email' => $report->listing->landlord->email]) }}</p>
                <a href="{{ route('admin.users.index', ['q' => $report->listing->landlord->email]) }}" class="mt-1 inline-block text-sm font-semibold text-danger underline decoration-danger-line underline-offset-4">{{ __('Open landlord account') }}</a>
                <p class="mt-1 text-sm text-muted">{{ __('Reported by :name (:email)', ['name' => $report->reporter->name, 'email' => $report->reporter->email]) }} · {{ $report->updated_at->format('M j, Y g:i A') }}</p>
                @if ($report->details)
                    <p class="mt-4 whitespace-pre-line break-words text-sm leading-6 text-body">{{ $report->details }}</p>
                @endif

                <div class="mt-6 grid gap-4 border-t border-line-soft pt-5 md:grid-cols-[1fr_auto]">
                    <form method="POST" action="{{ route('admin.reports.take-down', $report) }}" class="flex flex-col gap-3 sm:flex-row sm:items-end">
                        @csrf
                        <input type="hidden" name="report_id" value="{{ $report->id }}">
                        <div class="min-w-0 flex-1">
                            <label for="reason-{{ $report->id }}" class="block text-sm font-semibold text-brand">{{ __('Reason sent to the landlord') }}</label>
                            <textarea id="reason-{{ $report->id }}" name="rejection_reason" rows="2" minlength="10" maxlength="1000" required class="mt-1 block w-full rounded-xl border-field text-sm focus:border-brand focus:ring-brand">{{ (int) old('report_id') === $report->id ? old('rejection_reason') : '' }}</textarea>
                            <p class="mt-1 text-xs leading-5 text-muted">{{ __('Taking it down also cancels upcoming visits and tells the tenants.') }}</p>
                            @if ((int) old('report_id') === $report->id)
                                <x-input-error :messages="$errors->get('rejection_reason')" class="mt-1" />
                            @endif
                        </div>
                        <button type="submit" class="btn btn-danger">{{ __('Take down listing') }}</button>
                    </form>
                    <form method="POST" action="{{ route('admin.reports.dismiss', $report) }}" class="flex items-end">
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="btn btn-main w-full">{{ __('Dismiss report') }}</button>
                    </form>
                </div>
            </article>
        @empty
            <x-empty-state icon="flag" heading="p" :title="__('There are no reported listings.')" />
        @endforelse

        <div class="mt-6">{{ $reports->links() }}</div>

        <section id="conversation-reports" class="mt-10 scroll-mt-4" aria-labelledby="conversation-reports-heading">
            <h2 id="conversation-reports-heading" class="mb-4 text-xl font-bold text-brand">{{ __('Reported conversations') }}</h2>
            @forelse ($conversationReports as $report)
                @include('admin.reports.conversation')
            @empty
                <x-empty-state icon="message" heading="p" :title="__('There are no reported conversations.')" />
            @endforelse
            <div class="mt-6">{{ $conversationReports->links() }}</div>
        </section>
    </div>
</x-app-layout>
