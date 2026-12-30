<x-app-layout>
    <x-slot name="header">
        <p class="text-sm font-semibold uppercase tracking-[0.15em] text-[#b66b1e]">{{ __('Admin workspace') }}</p>
        <h1 class="mt-1 text-2xl font-bold tracking-tight text-[#123f42]">{{ __('Admin history') }}</h1>
    </x-slot>

    <div class="mx-auto max-w-5xl px-4 py-8 sm:px-6 lg:px-8">
        <form method="GET" action="{{ route('admin.history') }}" class="mb-6 grid gap-3 rounded-3xl border border-[#e7e2d7] bg-white p-4 shadow-sm sm:grid-cols-[1fr_1fr_auto] sm:items-end">
            <div class="min-w-0">
                <label for="history-search" class="block text-xs font-semibold text-[#52676a]">{{ __('Admin, listing, or account name') }}</label>
                <input id="history-search" name="q" type="search" maxlength="100" value="{{ $filters['q'] ?? '' }}" class="mt-1 block w-full rounded-xl border-[#d6d2c8] text-sm focus:border-[#123f42] focus:ring-[#123f42]">
            </div>
            <div class="min-w-0">
                <label for="history-action" class="block text-xs font-semibold text-[#52676a]">{{ __('Action') }}</label>
                <select id="history-action" name="action" class="mt-1 block w-full rounded-xl border-[#d6d2c8] text-sm focus:border-[#123f42] focus:ring-[#123f42]">
                    <option value="">{{ __('Any action') }}</option>
                    @foreach (\App\Models\AdminAction::LABELS as $value => $label)
                        <option value="{{ $value }}" @selected(($filters['action'] ?? '') === $value)>{{ __($label) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex items-center gap-4">
                <button type="submit" class="rounded-xl bg-[#123f42] px-5 py-2.5 text-sm font-semibold text-white hover:bg-[#0d3032] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#c57d2a]">{{ __('Search') }}</button>
                <a href="{{ route('admin.history') }}" class="text-sm font-semibold text-[#123f42] underline decoration-[#c57d2a] underline-offset-4">{{ __('Clear') }}</a>
            </div>
        </form>

        <ul class="divide-y divide-[#eeeae2] rounded-3xl border border-[#e7e2d7] bg-white shadow-sm">
            @forelse ($actions as $action)
                <li class="p-5 text-sm">
                    <div class="flex flex-wrap items-baseline justify-between gap-x-4 gap-y-1">
                        <p class="font-semibold text-[#123f42]">{{ __(\App\Models\AdminAction::LABELS[$action->action] ?? $action->action) }}</p>
                        <p class="text-xs text-[#52676a]">{{ $action->created_at->format('M j, Y g:i A') }}</p>
                    </div>
                    <p class="mt-1 break-words text-[#40575a]">{{ $action->subject }}</p>
                    @if ($action->details)
                        <p class="mt-2 whitespace-pre-line break-words rounded-xl bg-[#f7f5ef] px-3 py-2 leading-6 text-[#40575a]">{{ $action->details }}</p>
                    @endif
                    <p class="mt-2 text-xs text-[#52676a]">{{ __('By :name', ['name' => $action->admin_name]) }}</p>
                </li>
            @empty
                <li class="px-5 py-12 text-center text-sm text-[#52676a]">{{ __('No admin actions found.') }}</li>
            @endforelse
        </ul>
        <p class="mt-3 text-xs text-[#52676a]">{{ __('Entries are deleted after :count days.', ['count' => \App\Models\AdminAction::KEEP_DAYS]) }}</p>
        <div class="mt-6">{{ $actions->links() }}</div>
    </div>
</x-app-layout>
