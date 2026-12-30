<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h1 class="text-2xl font-bold tracking-tight text-brand">{{ __('Notifications') }}</h1>
            @if ($hasUnread)
                <form method="POST" action="{{ route('notifications.read') }}">
                    @csrf
                    <button type="submit" class="btn btn-secondary btn-small">{{ __('Mark all as read') }}</button>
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
                        <a href="{{ route('notifications.show', $notification->id) }}" class="flex items-start gap-4 rounded-2xl border p-4 transition hover:border-brand focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-gold {{ $notification->read_at ? 'border-line bg-white' : 'border-warn-line bg-warn-soft' }}">
                            <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl {{ $notification->read_at ? 'bg-brand-soft text-brand' : 'bg-gold-dark text-white' }}"><x-icon :name="$notification->data['icon']" /></span>
                            <span class="min-w-0 flex-1">
                                <span class="block break-words text-brand {{ $notification->read_at ? 'font-medium' : 'font-bold' }}">{{ __($notification->data['text'], $notification->data['replacements']) }}</span>
                                <span class="mt-1 block text-sm text-muted">{{ $notification->created_at->format('M j, Y g:i A') }}@unless ($notification->read_at) · {{ __('New') }}@endunless</span>
                            </span>
                        </a>
                    </li>
                @endforeach
            </ul>
            <div class="mt-6">{{ $notifications->links() }}</div>
        @else
            <x-empty-state icon="bell" :title="__('No notifications yet.')" :text="__('Updates about visits, listings, reviews, and saved searches will appear here.')" :href="route('dashboard')" :action="__('Go to dashboard')" />
        @endif
    </div>
</x-app-layout>
