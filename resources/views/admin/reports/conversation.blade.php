@php($reportedUser = $report->reportedUser)
<article class="mb-5 rounded-2xl border border-line bg-white p-5 shadow-sm sm:p-7">
    <span class="rounded-full bg-danger-soft px-3 py-1 text-xs font-semibold text-danger">{{ __(\App\Models\ConversationReport::REASONS[$report->reason] ?? $report->reason) }}</span>
    <h3 class="mt-3 break-words text-xl font-bold text-brand">{{ $reportedUser->name }}</h3>
    <p class="mt-1 break-words text-sm text-muted">{{ __(ucfirst($reportedUser->role)) }} · {{ $reportedUser->email }}</p>
    <a href="{{ route('admin.users.index', ['q' => $reportedUser->email]) }}" class="link mt-1 inline-block">{{ __('Open account') }}</a>
    <p class="mt-1 break-words text-sm text-muted">{{ __('Reported by :name (:email)', ['name' => $report->reporter->name, 'email' => $report->reporter->email]) }} · {{ $report->updated_at->format('M j, Y g:i A') }}</p>
    @if ($report->details)
        <p class="mt-4 whitespace-pre-line break-words text-sm leading-6 text-body">{{ $report->details }}</p>
    @endif

    <details class="mt-4 rounded-2xl bg-cream p-4">
        <summary class="cursor-pointer text-sm font-semibold text-brand">{{ __('Read the conversation as it was reported') }}</summary>
        <ol class="mt-3 max-h-96 space-y-3 overflow-y-auto">
            @foreach ($report->transcript as $message)
                <li class="rounded-xl bg-white p-3 text-sm">
                    <p class="text-xs text-muted"><span class="font-semibold">{{ $message['name'] }}</span> · {{ \Illuminate\Support\Carbon::parse($message['sent_at'])->format('M j, Y g:i A') }}</p>
                    <p class="mt-1 whitespace-pre-line break-words leading-6 text-body">{{ $message['message'] }}</p>
                </li>
            @endforeach
        </ol>
    </details>

    <div class="mt-6 border-t border-line-soft pt-5">
        @if ($reportedUser->role === 'admin' || $reportedUser->isSuspended())
            <p class="text-sm text-muted">{{ $reportedUser->isSuspended() ? __('This account is already suspended.') : __('Admin accounts cannot be suspended. Change the role first.') }}</p>
        @else
            @php($hasError = (int) old('conversation_report_id') === $report->id)
            <form id="suspend-{{ $report->id }}" method="POST" action="{{ route('admin.conversation-reports.suspend', $report) }}">
                @csrf
                <input type="hidden" name="conversation_report_id" value="{{ $report->id }}">
                <label for="suspension-{{ $report->id }}" class="block text-sm font-semibold text-brand">{{ __('Reason sent to this person') }}</label>
                <textarea id="suspension-{{ $report->id }}" name="suspension_reason" rows="2" minlength="10" maxlength="1000" required class="mt-1 block w-full rounded-xl border-field text-sm focus:border-brand focus:ring-brand">{{ $hasError ? old('suspension_reason') : '' }}</textarea>
                <p class="mt-1 text-xs leading-5 text-muted">{{ __('This signs them out, hides their listings, and cancels their upcoming visits.') }}</p>
                @if ($hasError)
                    <x-input-error :messages="$errors->get('suspension_reason')" class="mt-1" />
                @endif
            </form>
        @endif
        <div class="mt-4 flex flex-wrap items-center justify-end gap-3">
            @unless ($reportedUser->role === 'admin' || $reportedUser->isSuspended())
                <button type="submit" form="suspend-{{ $report->id }}" class="btn btn-danger">{{ __('Suspend account') }}</button>
            @endunless
            <form method="POST" action="{{ route('admin.conversation-reports.dismiss', $report) }}">
                @csrf
                @method('PATCH')
                <button type="submit" class="btn btn-main">{{ __('Dismiss report') }}</button>
            </form>
        </div>
    </div>
</article>
