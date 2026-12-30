<details id="report" class="mt-4 rounded-2xl border border-line p-4" @if ($errors->hasAny(['report_reason', 'report_details'])) open @endif>
    <summary class="cursor-pointer text-sm font-semibold text-danger">{{ __('Report this listing') }}</summary>
    <form method="POST" action="{{ route('listings.reports.store', $listing) }}" class="mt-3">
        @csrf
        <label for="report-reason" class="block text-sm font-semibold text-brand">{{ __('What is wrong?') }}</label>
        <select id="report-reason" name="report_reason" required class="mt-1 block w-full rounded-xl border-field text-sm focus:border-brand focus:ring-brand">
            @foreach (\App\Models\ListingReport::REASONS as $value => $label)
                <option value="{{ $value }}" @selected(old('report_reason') === $value)>{{ __($label) }}</option>
            @endforeach
        </select>
        <x-input-error :messages="$errors->get('report_reason')" class="mt-1" />
        <label for="report-details" class="mt-3 block text-sm font-semibold text-brand">{{ __('Details') }}</label>
        <textarea id="report-details" name="report_details" rows="3" maxlength="1000" class="mt-1 block w-full rounded-xl border-field text-sm focus:border-brand focus:ring-brand">{{ old('report_details') }}</textarea>
        <x-input-error :messages="$errors->get('report_details')" class="mt-1" />
        <p class="mt-2 text-xs text-muted">{{ __('Only admins can see who sent a report.') }}</p>
        <button type="submit" class="btn btn-danger btn-small mt-3">{{ __('Send report') }}</button>
    </form>
</details>
