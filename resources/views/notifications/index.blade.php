<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h1 class="text-2xl font-bold tracking-tight text-[#123f42]">{{ __('Notifications') }}</h1>
            @if ($hasUnread)
                <form method="POST" action="{{ route('notifications.read') }}">
                    @csrf
                    <button type="submit" class="rounded-xl border border-[#d6d2c8] px-4 py-2 text-sm font-semibold text-[#123f42] hover:border-[#123f42] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#c57d2a]">{{ __('Mark all as read') }}</button>
                </form>
            @endif
        </div>
    </x-slot>

    <div class="mx-auto max-w-3xl px-4 py-8 sm:px-6 lg:px-8">
        <x-flash-status class="mb-6" />

        @if ($notifications->isNotEmpty())
            <ul class="space-y-3">
                @foreach ($notifications as $notification)
                    <li>
                        <a href="{{ route('notifications.show', $notification->id) }}" class="flex items-start gap-4 rounded-2xl border p-4 transition hover:border-[#123f42] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#c57d2a] {{ $notification->read_at ? 'border-[#e7e2d7] bg-white' : 'border-[#ecd3a6] bg-[#fdf5e6]' }}">
                            <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl {{ $notification->read_at ? 'bg-[#eaf2ef] text-[#123f42]' : 'bg-[#c57d2a] text-white' }}"><x-icon :name="$notification->data['icon']" /></span>
                            <span class="min-w-0 flex-1">
                                <span class="block break-words text-[#123f42] {{ $notification->read_at ? 'font-medium' : 'font-bold' }}">{{ __($notification->data['text'], $notification->data['replacements']) }}</span>
                                <span class="mt-1 block text-sm text-[#52676a]">{{ $notification->created_at->format('M j, Y g:i A') }}@unless ($notification->read_at) · {{ __('New') }}@endunless</span>
                            </span>
                        </a>
                    </li>
                @endforeach
            </ul>
            <div class="mt-6">{{ $notifications->links() }}</div>
        @else
            <div class="rounded-3xl border border-dashed border-[#cfc9bc] bg-white px-6 py-14 text-center">
                <h2 class="text-lg font-semibold text-[#123f42]">{{ __('No notifications yet.') }}</h2>
                <p class="mt-2 text-sm leading-6 text-[#52676a]">{{ __('Updates about visits, listings, reviews, and saved searches will appear here.') }}</p>
            </div>
        @endif
    </div>
</x-app-layout>
