<x-app-layout>
    <x-slot name="header">
        <p class="text-sm font-semibold uppercase tracking-[0.15em] text-[#b66b1e]">{{ __('Conversation') }}</p>
        <h1 class="mt-1 text-2xl font-bold tracking-tight text-[#123f42]">{{ $inquiry->listing->title }}</h1>
    </x-slot>

    <div class="mx-auto max-w-3xl px-4 py-8 sm:px-6 lg:px-8">
        <x-flash-status class="mb-6" />

        @php($isLandlord = $inquiry->listing->user_id === auth()->id())
        <a href="{{ $isLandlord ? route('landlord.inquiries.index') : route('tenant.inquiries.index') }}" class="text-sm font-semibold text-[#123f42] underline decoration-[#c57d2a] underline-offset-4">← {{ __('Back to inquiries') }}</a>

        <div class="mt-5 rounded-3xl border border-[#e7e2d7] bg-white p-5 shadow-sm sm:p-7">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <p class="text-sm text-[#52676a]">
                    @if ($isLandlord)
                        {{ $inquiry->tenant->name }} · {{ $inquiry->tenant->email }}
                    @else
                        {{ $inquiry->listing->landlord->name }}
                    @endif
                    @if ($inquiry->room)
                        · {{ $inquiry->room->name }}
                    @endif
                </p>
                <span class="rounded-full bg-[#edf4ef] px-3 py-1 text-xs font-semibold text-[#24543e]">{{ __(ucfirst($inquiry->status)) }}</span>
            </div>

            <ol class="mt-5 space-y-4">
                <li class="rounded-2xl bg-[#f7f5ef] p-4">
                    <p class="text-xs font-semibold text-[#52676a]">{{ $inquiry->tenant->name }} · {{ $inquiry->created_at->format('M j, Y g:i A') }}</p>
                    <p class="mt-2 whitespace-pre-line break-words text-sm leading-6 text-[#40575a]">{{ $inquiry->message }}</p>
                </li>
                @foreach ($inquiry->replies as $reply)
                    <li class="rounded-2xl p-4 {{ $reply->user_id === $inquiry->user_id ? 'bg-[#f7f5ef]' : 'bg-[#eaf2ef]' }}">
                        <p class="text-xs font-semibold text-[#52676a]">{{ $reply->author->name }} · {{ $reply->created_at->format('M j, Y g:i A') }}</p>
                        <p class="mt-2 whitespace-pre-line break-words text-sm leading-6 text-[#40575a]">{{ $reply->message }}</p>
                    </li>
                @endforeach
            </ol>

            @if ($inquiry->status === 'closed')
                <p class="mt-6 rounded-2xl bg-[#fbf4e8] p-4 text-sm text-[#5b482e]">{{ __('This inquiry is closed, so new replies cannot be added.') }}</p>
            @else
                <form method="POST" action="{{ route('inquiries.replies.store', $inquiry) }}" class="mt-6 border-t border-[#eeeae2] pt-5">
                    @csrf
                    <label for="message" class="block text-sm font-semibold text-[#123f42]">{{ __('Your reply') }}</label>
                    <textarea id="message" name="message" rows="4" maxlength="2000" required class="mt-1 block w-full rounded-xl border-[#d6d2c8] text-sm focus:border-[#123f42] focus:ring-[#123f42]">{{ old('message') }}</textarea>
                    <x-input-error :messages="$errors->get('message')" class="mt-2" />
                    <button type="submit" class="mt-3 rounded-xl bg-[#123f42] px-5 py-3 text-sm font-semibold text-white hover:bg-[#0d3032] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#c57d2a]">{{ __('Send reply') }}</button>
                </form>
            @endif
        </div>
    </div>
</x-app-layout>
