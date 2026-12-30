<details id="report" class="mt-4 rounded-2xl border border-[#e7e2d7] p-4" @if ($errors->hasAny(['report_reason', 'report_details'])) open @endif>
    <summary class="cursor-pointer text-sm font-semibold text-[#8b3c2c]">{{ __('Report this listing') }}</summary>
    <form method="POST" action="{{ route('listings.reports.store', $listing) }}" class="mt-3">
        @csrf
        <label for="report-reason" class="block text-sm font-semibold text-[#123f42]">{{ __('What is wrong?') }}</label>
        <select id="report-reason" name="report_reason" required class="mt-1 block w-full rounded-xl border-[#d6d2c8] text-sm focus:border-[#123f42] focus:ring-[#123f42]">
            @foreach (\App\Models\ListingReport::REASONS as $value => $label)
                <option value="{{ $value }}" @selected(old('report_reason') === $value)>{{ __($label) }}</option>
            @endforeach
        </select>
        <x-input-error :messages="$errors->get('report_reason')" class="mt-1" />
        <label for="report-details" class="mt-3 block text-sm font-semibold text-[#123f42]">{{ __('Details') }}</label>
        <textarea id="report-details" name="report_details" rows="3" maxlength="1000" class="mt-1 block w-full rounded-xl border-[#d6d2c8] text-sm focus:border-[#123f42] focus:ring-[#123f42]">{{ old('report_details') }}</textarea>
        <x-input-error :messages="$errors->get('report_details')" class="mt-1" />
        <p class="mt-2 text-xs text-[#52676a]">{{ __('Only admins can see who sent a report.') }}</p>
        <button type="submit" class="mt-3 rounded-xl border border-[#e2b9ae] px-4 py-2 text-sm font-semibold text-[#8b3c2c] hover:bg-[#fff0ec] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#c57d2a]">{{ __('Send report') }}</button>
    </form>
</details>
