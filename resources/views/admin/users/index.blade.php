<x-app-layout>
    <x-slot name="header">
        <p class="text-sm font-semibold uppercase tracking-[0.15em] text-[#b66b1e]">{{ __('Admin workspace') }}</p>
        <h1 class="mt-1 text-2xl font-bold tracking-tight text-[#123f42]">{{ __('Manage users') }}</h1>
    </x-slot>

    <div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
        <x-flash-status class="mb-6" />

        <div class="overflow-x-auto rounded-3xl border border-[#e7e2d7] bg-white shadow-sm">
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
                            </td>
                            <td class="px-5 py-4 font-medium text-[#40575a]">{{ __(ucfirst($user->role)) }}</td>
                            <td class="px-5 py-4 text-[#40575a]">
                                @if ($user->role === 'landlord')
                                    {{ $user->landlord_verified_at ? __('Verified') : __('Not verified') }}
                                @else
                                    {{ __('Not applicable') }}
                                @endif
                            </td>
                            <td class="px-5 py-4">
                                @if (Auth::id() === $user->id)
                                    <p class="text-sm text-[#52676a]">{{ __('Your own role cannot be changed here.') }}</p>
                                @else
                                    <form method="POST" action="{{ route('admin.users.role.update', $user) }}" class="flex flex-wrap items-center gap-2">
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

                                    @if ($user->role === 'landlord')
                                        @if ($user->landlord_verified_at)
                                            <form method="POST" action="{{ route('admin.users.unverify', $user) }}" class="mt-3">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="text-xs font-semibold text-[#8b3c2c] underline decoration-[#e2b9ae] underline-offset-2 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#c57d2a]">{{ __('Remove verification') }}</button>
                                            </form>
                                        @else
                                            <form method="POST" action="{{ route('admin.users.verify', $user) }}" class="mt-3">
                                                @csrf
                                                <button type="submit" class="text-xs font-semibold text-[#24543e] underline decoration-[#bfd8cc] underline-offset-2 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#c57d2a]">{{ __('Verify landlord') }}</button>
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
