<x-app-layout>
    <x-slot name="header">
        <p class="eyebrow">{{ __('Admin workspace') }}</p>
        <h1 class="mt-1 text-2xl font-bold tracking-tight text-brand">{{ __('Admin history') }}</h1>
    </x-slot>

    <div class="mx-auto max-w-5xl px-4 py-8 sm:px-6 lg:px-8">
        <form method="GET" action="{{ route('admin.history') }}" class="mb-6 grid gap-3 rounded-2xl border border-line bg-white p-4 shadow-sm sm:grid-cols-[1fr_1fr_auto] sm:items-end">
            <div class="min-w-0">
                <label for="history-search" class="block text-xs font-semibold text-muted">{{ __('Admin, listing, or account name') }}</label>
                <input id="history-search" name="q" type="search" maxlength="100" value="{{ $filters['q'] ?? '' }}" class="mt-1 block w-full rounded-xl border-field text-sm focus:border-brand focus:ring-brand">
            </div>
            <div class="min-w-0">
                <label for="history-action" class="block text-xs font-semibold text-muted">{{ __('Action') }}</label>
                <select id="history-action" name="action" class="mt-1 block w-full rounded-xl border-field text-sm focus:border-brand focus:ring-brand">
                    <option value="">{{ __('Any action') }}</option>
                    @foreach (\App\Models\AdminAction::LABELS as $value => $label)
                        <option value="{{ $value }}" @selected(($filters['action'] ?? '') === $value)>{{ __($label) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex items-center gap-4">
                <button type="submit" class="btn btn-main">{{ __('Search') }}</button>
                <a href="{{ route('admin.history') }}" class="link">{{ __('Clear') }}</a>
            </div>
        </form>

        <ul class="divide-y divide-line-soft rounded-2xl border border-line bg-white shadow-sm">
            @forelse ($actions as $action)
                <li class="p-5 text-sm">
                    <div class="flex flex-wrap items-baseline justify-between gap-x-4 gap-y-1">
                        <p class="font-semibold text-brand">{{ __(\App\Models\AdminAction::LABELS[$action->action] ?? $action->action) }}</p>
                        <p class="text-xs text-muted">{{ $action->created_at->format('M j, Y g:i A') }}</p>
                    </div>
                    <p class="mt-1 break-words text-body">{{ $action->subject }}</p>
                    @if ($action->details)
                        <p class="mt-2 whitespace-pre-line break-words rounded-xl bg-cream px-3 py-2 leading-6 text-body">{{ $action->details }}</p>
                    @endif
                    <p class="mt-2 text-xs text-muted">{{ __('By :name', ['name' => $action->admin_name]) }}</p>
                </li>
            @empty
                <li class="px-5 py-12 text-center text-sm text-muted">{{ __('No admin actions found.') }}</li>
            @endforelse
        </ul>
        <p class="mt-3 text-xs text-muted">{{ __('Entries are deleted after :count days.', ['count' => \App\Models\AdminAction::KEEP_DAYS]) }}</p>
        <div class="mt-6">{{ $actions->links() }}</div>
    </div>
</x-app-layout>
