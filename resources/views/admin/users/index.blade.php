<x-app-layout>
    <x-slot name="header">
        <p class="eyebrow">{{ __('Admin workspace') }}</p>
        <h1 class="mt-1 text-2xl font-bold tracking-tight text-brand">{{ __('Manage users') }}</h1>
    </x-slot>

    <div class="mx-auto max-w-6xl px-4 py-8 sm:px-6 lg:px-8">
        <x-flash-status class="mb-6" />

        <form method="GET" action="{{ route('admin.users.index') }}" class="mb-6 grid gap-3 rounded-2xl border border-line bg-white p-4 shadow-sm sm:grid-cols-2 lg:grid-cols-[1fr_auto_auto_auto] lg:items-end">
            <div>
                <label for="user-search" class="block text-xs font-semibold text-muted">{{ __('Name, email, or phone') }}</label>
                <input id="user-search" name="q" type="search" maxlength="100" value="{{ $filters['q'] ?? '' }}" class="mt-1 block w-full rounded-xl border-field text-sm focus:border-brand focus:ring-brand">
            </div>
            <div>
                <label for="user-role" class="block text-xs font-semibold text-muted">{{ __('Role') }}</label>
                <select id="user-role" name="role" class="mt-1 block w-full rounded-xl border-field text-sm focus:border-brand focus:ring-brand">
                    <option value="">{{ __('Any role') }}</option>
                    @foreach (['tenant' => 'Tenant', 'landlord' => 'Landlord', 'admin' => 'Admin'] as $value => $label)
                        <option value="{{ $value }}" @selected(($filters['role'] ?? '') === $value)>{{ __($label) }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="user-status" class="block text-xs font-semibold text-muted">{{ __('Status') }}</label>
                <select id="user-status" name="status" class="mt-1 block w-full rounded-xl border-field text-sm focus:border-brand focus:ring-brand">
                    <option value="">{{ __('Any status') }}</option>
                    @foreach (\App\Http\Requests\UserSearchRequest::STATUSES as $value => $label)
                        <option value="{{ $value }}" @selected(($filters['status'] ?? '') === $value)>{{ __($label) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex items-center gap-4 sm:self-end">
                <button type="submit" class="btn btn-main">{{ __('Search') }}</button>
                <a href="{{ route('admin.users.index') }}" class="link">{{ __('Clear') }}</a>
            </div>
        </form>
        <p class="mb-3 text-sm text-muted">{{ trans_choice(':count account found|:count accounts found', $users->total()) }}</p>

        <div class="relative overflow-x-auto rounded-2xl border border-line bg-white shadow-sm">
            <table class="w-full md:min-w-[46rem] text-left text-sm">
                <caption class="sr-only">{{ __('Tahanap user accounts and landlord verification') }}</caption>
                <thead class="bg-cream text-xs uppercase tracking-wide text-muted">
                    <tr>
                        <th scope="col" class="px-4 py-3">{{ __('Account') }}</th>
                        <th scope="col" class="px-4 py-3">{{ __('Role') }}</th>
                        <th scope="col" class="px-4 py-3 max-md:hidden">{{ __('Landlord verification') }}</th>
                        <th scope="col" class="px-4 py-3 max-md:hidden">{{ __('Joined') }}</th>
                        <th scope="col" class="px-4 py-3 text-end max-md:px-2"><span class="max-md:sr-only">{{ __('Manage') }}</span></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line-soft">
                    @forelse ($users as $user)
                        <tr>
                            <td class="px-4 py-2.5">
                                <div class="flex items-center gap-3">
                                    <x-initials :name="$user->name" class="max-sm:hidden" />
                                    <div class="min-w-0">
                                        <p class="font-semibold text-brand">{{ $user->name }}@if ($user->isSuspended()) <span class="ms-1 rounded-full bg-danger-soft px-2 py-0.5 text-xs text-danger">{{ __('Suspended') }}</span>@endif</p>
                                        <p class="text-xs text-muted [overflow-wrap:anywhere]">{{ $user->email }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-2.5"><span class="rounded-full px-3 py-1 text-xs font-semibold {{ match ($user->role) { 'admin' => 'bg-brand text-white', 'landlord' => 'bg-warn-soft text-warn', default => 'bg-good-soft text-good' } }}">{{ __(ucfirst($user->role)) }}</span></td>
                            <td class="px-4 py-2.5 text-body max-md:hidden">
                                @if ($user->role === 'landlord')
                                    {{ $user->landlord_verified_at ? __('Verified') : __('Not verified') }}
                                @else
                                    <span class="text-muted">{{ __('Not applicable') }}</span>
                                @endif
                            </td>
                            <td class="px-4 py-2.5 text-xs text-muted max-md:hidden">{{ $user->created_at->format('M j, Y') }}</td>
                            <td class="px-4 py-2.5 text-end max-md:px-2">
                                @include('admin.users.manage')
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-12 text-center text-muted">{{ __('No accounts are available.') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-6">{{ $users->links() }}</div>
    </div>
</x-app-layout>
