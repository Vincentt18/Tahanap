<x-app-layout>
    <x-slot name="header">
        <p class="text-sm font-semibold uppercase tracking-[0.15em] text-[#b66b1e]">{{ __('Admin workspace') }}</p>
        <h1 class="mt-1 text-2xl font-bold tracking-tight text-[#123f42]">{{ __('Manage users') }}</h1>
    </x-slot>

    <div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
        <x-flash-status class="mb-6" />

        <form method="GET" action="{{ route('admin.users.index') }}" class="mb-6 grid gap-3 rounded-3xl border border-[#e7e2d7] bg-white p-4 shadow-sm sm:grid-cols-2 lg:grid-cols-[1fr_auto_auto_auto] lg:items-end">
            <div>
                <label for="user-search" class="block text-xs font-semibold text-[#52676a]">{{ __('Name, email, or phone') }}</label>
                <input id="user-search" name="q" type="search" maxlength="100" value="{{ $filters['q'] ?? '' }}" class="mt-1 block w-full rounded-xl border-[#d6d2c8] text-sm focus:border-[#123f42] focus:ring-[#123f42]">
            </div>
            <div>
                <label for="user-role" class="block text-xs font-semibold text-[#52676a]">{{ __('Role') }}</label>
                <select id="user-role" name="role" class="mt-1 block w-full rounded-xl border-[#d6d2c8] text-sm focus:border-[#123f42] focus:ring-[#123f42]">
                    <option value="">{{ __('Any role') }}</option>
                    @foreach (['tenant' => 'Tenant', 'landlord' => 'Landlord', 'admin' => 'Admin'] as $value => $label)
                        <option value="{{ $value }}" @selected(($filters['role'] ?? '') === $value)>{{ __($label) }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="user-status" class="block text-xs font-semibold text-[#52676a]">{{ __('Status') }}</label>
                <select id="user-status" name="status" class="mt-1 block w-full rounded-xl border-[#d6d2c8] text-sm focus:border-[#123f42] focus:ring-[#123f42]">
                    <option value="">{{ __('Any status') }}</option>
                    @foreach (\App\Http\Requests\UserSearchRequest::STATUSES as $value => $label)
                        <option value="{{ $value }}" @selected(($filters['status'] ?? '') === $value)>{{ __($label) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex items-center gap-4 sm:self-end">
                <button type="submit" class="rounded-xl bg-[#123f42] px-5 py-2.5 text-sm font-semibold text-white hover:bg-[#0d3032] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#c57d2a]">{{ __('Search') }}</button>
                <a href="{{ route('admin.users.index') }}" class="text-sm font-semibold text-[#123f42] underline decoration-[#c57d2a] underline-offset-4">{{ __('Clear') }}</a>
            </div>
        </form>
        <p class="mb-3 text-sm text-[#52676a]">{{ trans_choice(':count account found|:count accounts found', $users->total()) }}</p>

        <div class="relative overflow-x-auto rounded-3xl border border-[#e7e2d7] bg-white shadow-sm">
            <table class="w-full min-w-[54rem] text-left text-sm">
                <caption class="sr-only">{{ __('Tahanap user accounts and landlord verification') }}</caption>
                <thead class="bg-[#f7f5ef] text-xs uppercase tracking-wide text-[#52676a]">
                    <tr>
                        <th scope="col" class="px-5 py-4">{{ __('Account') }}</th>
                        <th scope="col" class="px-5 py-4">{{ __('Role') }}</th>
                        <th scope="col" class="px-5 py-4">{{ __('Landlord verification') }}</th>
                        <th scope="col" class="px-5 py-4">{{ __('Manage') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#eeeae2]">
                    @forelse ($users as $user)
                        <tr>
                            <td class="px-5 py-4">
                                <p class="font-semibold text-[#123f42]">{{ $user->name }}</p>
                                <p class="mt-1 text-[#52676a]">{{ $user->email }}</p>
                                <p class="mt-1 text-xs text-[#52676a]">{{ __('Joined :date', ['date' => $user->created_at->format('M j, Y')]) }}</p>
                                @if ($user->isSuspended())
                                    <div class="mt-2 max-w-xs rounded-xl bg-[#fff0ec] p-3 text-xs leading-5 text-[#8b3c2c]">
                                        <p class="font-semibold">{{ $user->suspendedBy ? __('Suspended :date by :name', ['date' => $user->suspended_at->format('M j, Y'), 'name' => $user->suspendedBy->name]) : __('Suspended :date', ['date' => $user->suspended_at->format('M j, Y')]) }}</p>
                                        <p class="mt-1 break-words">{{ $user->suspension_reason }}</p>
                                    </div>
                                @endif
                            </td>
                            <td class="px-5 py-4 font-medium text-[#40575a]">{{ __(ucfirst($user->role)) }}</td>
                            <td class="px-5 py-4 text-[#40575a]">
                                @if ($user->role === 'landlord')
                                    {{ $user->landlord_verified_at ? __('Verified') : __('Not verified') }}
                                    @if ($user->landlord_verified_at && $user->approvedVerification)
                                        <p class="mt-1 text-xs">{{ __('Checked :date by :name', ['date' => $user->approvedVerification->reviewed_at->format('M j, Y'), 'name' => $user->approvedVerification->reviewer?->name ?? __('a deleted admin')]) }}</p>
                                        <a href="{{ route('admin.verifications.document', $user->approvedVerification) }}" target="_blank" rel="noopener" class="text-xs font-semibold text-[#123f42] underline decoration-[#c57d2a] underline-offset-2">{{ __('Open document') }}</a>
                                    @elseif ($user->landlord_verified_at)
                                        <p class="mt-1 text-xs">{{ __('No document on record') }}</p>
                                    @endif
                                @else
                                    {{ __('Not applicable') }}
                                @endif
                            </td>
                            <td class="px-5 py-4">
                                @if (Auth::id() === $user->id)
                                    <p class="text-sm text-[#52676a]">{{ __('Your own role cannot be changed here.') }}</p>
                                @else
                                    <form method="POST" action="{{ route('admin.users.role.update', $user) }}" data-confirm="{{ __('Change this role? Upcoming visits will be cancelled, and the listings of someone who is no longer a landlord will be hidden.') }}" class="flex flex-wrap items-center gap-2">
                                        @csrf
                                        @method('PATCH')
                                        <label for="role-{{ $user->id }}" class="sr-only">{{ __('Role for :name', ['name' => $user->name]) }}</label>
                                        <select id="role-{{ $user->id }}" name="role" class="rounded-xl border-[#d6d2c8] text-sm focus:border-[#123f42] focus:ring-[#123f42]">
                                            @foreach (['tenant' => 'Tenant', 'landlord' => 'Landlord', 'admin' => 'Admin'] as $value => $label)
                                                <option value="{{ $value }}" @selected($user->role === $value)>{{ __($label) }}</option>
                                            @endforeach
                                        </select>
                                        <button type="submit" class="rounded-xl bg-[#123f42] px-3 py-2 text-xs font-semibold text-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#c57d2a]">{{ __('Update role') }}</button>
                                    </form>

                                    @if ($user->isSuspended())
                                        <form method="POST" action="{{ route('admin.users.restore', $user) }}" class="mt-3">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-xs font-semibold text-[#24543e] underline decoration-[#bfd8cc] underline-offset-2 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#c57d2a]">{{ __('Restore account') }}</button>
                                        </form>
                                    @elseif ($user->role !== 'admin')
                                        <details class="mt-3" @if ((int) old('suspended_user_id') === $user->id && $errors->has('suspension_reason')) open @endif>
                                            <summary class="cursor-pointer text-xs font-semibold text-[#8b3c2c]">{{ __('Suspend account') }}</summary>
                                            <form method="POST" action="{{ route('admin.users.suspend', $user) }}" class="mt-2 max-w-sm">
                                                @csrf
                                                <input type="hidden" name="suspended_user_id" value="{{ $user->id }}">
                                                <label for="suspension-reason-{{ $user->id }}" class="block text-xs text-[#52676a]">{{ __('Reason sent to this person') }}</label>
                                                <textarea id="suspension-reason-{{ $user->id }}" name="suspension_reason" rows="2" minlength="10" maxlength="1000" required class="mt-1 block w-full rounded-xl border-[#d6d2c8] text-sm focus:border-[#123f42] focus:ring-[#123f42]">{{ (int) old('suspended_user_id') === $user->id ? old('suspension_reason') : '' }}</textarea>
                                                @if ((int) old('suspended_user_id') === $user->id)
                                                    <x-input-error :messages="$errors->get('suspension_reason')" class="mt-1" />
                                                @endif
                                                <p class="mt-1 text-xs leading-5 text-[#52676a]">{{ __('This signs them out, hides their listings, and cancels their upcoming visits.') }}</p>
                                                <button type="submit" class="mt-2 rounded-xl border border-[#e2b9ae] px-3 py-2 text-xs font-semibold text-[#8b3c2c] hover:bg-[#fff0ec] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#c57d2a]">{{ __('Suspend account') }}</button>
                                            </form>
                                        </details>
                                    @endif

                                    @if ($user->role === 'landlord')
                                        @if ($user->landlord_verified_at)
                                            <form method="POST" action="{{ route('admin.users.unverify', $user) }}" class="mt-3">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="text-xs font-semibold text-[#8b3c2c] underline decoration-[#e2b9ae] underline-offset-2 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#c57d2a]">{{ __('Remove verification') }}</button>
                                            </form>
                                        @endif
                                    @endif
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-5 py-12 text-center text-[#52676a]">{{ __('No accounts are available.') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-6">{{ $users->links() }}</div>
    </div>
</x-app-layout>
