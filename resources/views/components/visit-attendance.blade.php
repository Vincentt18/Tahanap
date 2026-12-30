@props(['visitRequest', 'isLandlord' => false])
@if ($visitRequest->hasPassed())
    @php($answer = $isLandlord ? $visitRequest->landlord_attended : $visitRequest->tenant_attended)
    <div {{ $attributes->merge(['class' => 'rounded-2xl bg-cream p-4 text-sm leading-6 text-body']) }}>
        @if (! $visitRequest->canAnswerAttendance())
            <p>{{ $visitRequest->attendance_decision ? __('An admin decided that this visit took place.') : __('An admin decided that this visit did not take place.') }}</p>
        @else
            <p class="font-semibold text-brand">{{ $isLandlord ? __('Did the tenant come to this visit?') : __('Did you go to this visit?') }}</p>
            <p class="text-xs text-muted">{{ $visitRequest->requested_at->format('M j, Y g:i A') }}</p>
            <form method="POST" action="{{ route('visit-requests.attendance', $visitRequest) }}" class="mt-2 flex flex-wrap items-center gap-2">
                @csrf
                @method('PATCH')
                @foreach ([1 => __('Yes'), 0 => __('No')] as $value => $label)
                    @php($isChosen = $answer === (bool) $value)
                    <button type="submit" name="attended" value="{{ $value }}" aria-pressed="{{ $isChosen ? 'true' : 'false' }}" class="rounded-xl border px-4 py-2 text-sm font-semibold focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-gold {{ $isChosen ? 'border-brand bg-brand text-white' : 'border-field bg-white text-brand hover:border-brand' }}">{{ $label }}</button>
                @endforeach
            </form>
            @if ($visitRequest->isDisputed())
                <p class="mt-2">{{ __('The tenant and landlord gave different answers. An admin will check.') }}</p>
            @elseif (! $isLandlord && $visitRequest->landlord_attended === false)
                <p class="mt-2">{{ __('The landlord said you did not come. If you did, answer “Yes” and an admin will check.') }}</p>
            @elseif (! $isLandlord && $answer === null)
                <p class="mt-2">{{ __('Answer “Yes” to review this place.') }}</p>
            @endif
        @endif
    </div>
@endif
