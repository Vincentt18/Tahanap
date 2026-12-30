@php
    $listing = $inquiry->listing;
    $isLandlord = $listing->user_id === auth()->id();
    $otherPerson = $isLandlord ? $inquiry->tenant : $listing->landlord;
    $rent = $inquiry->room?->monthly_rent ?? $listing->rooms->min('monthly_rent');
    $messages = collect([(object) ['user_id' => $inquiry->user_id, 'author' => $inquiry->tenant, 'message' => $inquiry->message, 'created_at' => $inquiry->created_at]])->concat($inquiry->replies);
    $inboxUrl = $isLandlord ? route('landlord.inquiries.index') : route('tenant.inquiries.index');
@endphp
<x-app-layout>
    <x-slot name="header">
        <p class="eyebrow">{{ __('Conversation') }}</p>
        <h1 class="mt-1 text-2xl font-bold tracking-tight text-brand">{{ $otherPerson->name }}</h1>
    </x-slot>

    <div class="mx-auto max-w-6xl px-4 py-6 sm:px-6 lg:px-8">
        <x-flash-status class="mb-6" />

        <div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-[18rem_minmax(0,1fr)]">
            <nav aria-label="{{ __('Conversations') }}" class="hidden overflow-hidden rounded-2xl border border-line bg-white shadow-sm lg:block">
                <ul class="max-h-[70vh] divide-y divide-line-soft overflow-y-auto">
                    @foreach ($conversations as $conversation)
                        @php($isOpen = $conversation->is($inquiry))
                        <li>
                            <a href="{{ route('inquiries.show', $conversation) }}" @if ($isOpen) aria-current="page" @endif class="flex items-center gap-3 p-3 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-gold {{ $isOpen ? 'bg-brand-soft' : 'hover:bg-cream' }}">
                                <x-listing-thumbnail :photo="$conversation->listing->coverPhoto" class="h-12 w-12" />
                                <span class="min-w-0 flex-1">
                                    <span class="block truncate text-sm font-semibold text-brand">{{ $isLandlord ? $conversation->tenant->name : $conversation->listing->title }}</span>
                                    <span class="block truncate text-xs text-muted">{{ $isLandlord ? $conversation->listing->title : $conversation->message }}</span>
                                </span>
                                @if ($conversation->has_new_reply && ! $isOpen)
                                    <span class="h-2.5 w-2.5 shrink-0 rounded-full bg-gold-dark"><span class="sr-only">{{ __('New reply') }}</span></span>
                                @endif
                            </a>
                        </li>
                    @endforeach
                </ul>
                <p class="border-t border-line-soft p-3 text-center"><a href="{{ $inboxUrl }}" class="link">{{ __('See all messages') }}</a></p>
            </nav>

            <div class="min-w-0">
                <a href="{{ $inboxUrl }}" class="link lg:hidden">← {{ __('Back to inquiries') }}</a>
                <section class="overflow-hidden rounded-2xl border border-line bg-white shadow-sm max-lg:mt-4" aria-label="{{ __('Conversation') }}">
                    <div class="flex flex-wrap items-center gap-3 border-b border-line-soft p-4 sm:flex-nowrap sm:gap-4">
                        <x-listing-thumbnail :photo="$listing->coverPhoto" class="h-14 w-14 sm:h-16 sm:w-20" />
                        <div class="min-w-0 flex-1 basis-40">
                            <h2 class="font-bold leading-snug text-brand">
                                @if ($listing->isPublished())
                                    <a href="{{ route('listings.show', $listing->slug) }}" class="hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-gold">{{ $listing->title }}</a>
                                @else
                                    {{ $listing->title }}
                                @endif
                            </h2>
                            <p class="text-sm text-muted">
                                @if ($rent !== null)
                                    <span class="font-semibold text-brand">₱{{ number_format($rent) }}</span> / {{ __('month') }}
                                @endif
                                @if ($inquiry->room)
                                    · {{ $inquiry->room->name }}
                                @endif
                            </p>
                            @if ($isLandlord)
                                <p class="break-words text-xs text-muted">{{ $inquiry->tenant->email }}</p>
                            @endif
                        </div>
                        <span class="shrink-0 rounded-full bg-good-soft px-3 py-1 text-xs font-semibold text-good">{{ __(ucfirst($inquiry->status)) }}</span>
                    </div>

                    <ol class="space-y-4 bg-cream p-4 sm:p-6">
                        @foreach ($messages as $message)
                            @php($isMine = $message->user_id === auth()->id())
                            <li class="flex {{ $isMine ? 'justify-end' : 'justify-start' }}">
                                <div class="min-w-0 max-w-[85%] sm:max-w-[75%]">
                                    <p class="mb-1 px-1 text-xs text-muted {{ $isMine ? 'text-end' : '' }}"><span class="font-semibold">{{ $isMine ? __('You') : $message->author->name }}</span> · {{ $message->created_at->format('M j, Y g:i A') }}</p>
                                    <p class="whitespace-pre-line break-words rounded-2xl px-4 py-3 text-sm leading-6 {{ $isMine ? 'bg-brand text-white' : 'border border-line bg-white text-body' }}">{{ $message->message }}</p>
                                </div>
                            </li>
                        @endforeach
                    </ol>

                    <div class="border-t border-line-soft p-4 sm:p-6">
                        @if ($replyProblem)
                            <p class="rounded-2xl bg-warn-soft p-4 text-sm text-warn">{{ $replyProblem }}</p>
                        @else
                            <form method="POST" action="{{ route('inquiries.replies.store', $inquiry) }}">
                                @csrf
                                <label for="message" class="block text-sm font-semibold text-brand">{{ __('Your reply') }}</label>
                                <textarea id="message" name="message" rows="3" maxlength="2000" required class="mt-1 block w-full rounded-xl border-field text-sm focus:border-brand focus:ring-brand">{{ old('message') }}</textarea>
                                <x-input-error :messages="$errors->get('message')" class="mt-2" />
                                <div class="mt-3 text-end"><button type="submit" class="btn btn-main">{{ __('Send reply') }}</button></div>
                            </form>
                        @endif
                    </div>
                </section>
                @if ($isLandlord)
                    <x-move-in :listing="$listing" :tenant="$inquiry->tenant" :move-in="$moveIn" form-key="conversation" class="mt-4 rounded-2xl border border-line bg-white p-4" />
                @endif
                @include('inquiries.report-form')
            </div>
        </div>
    </div>
</x-app-layout>
