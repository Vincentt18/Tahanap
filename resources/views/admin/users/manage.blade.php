@php($hasSuspensionError = (int) old('suspended_user_id') === $user->id && $errors->has('suspension_reason'))
<div x-data x-init="if (@js($hasSuspensionError)) $refs.manage.showModal()" class="inline-block text-start">
    <button type="button" aria-haspopup="dialog" x-on:click="$refs.manage.showModal()" aria-label="{{ __('Manage :name', ['name' => $user->name]) }}" class="grid h-10 w-10 place-items-center rounded-xl text-brand hover:bg-cream focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-gold"><x-icon name="more" /></button>
    <dialog x-ref="manage" aria-labelledby="manage-{{ $user->id }}" x-on:click.self="$el.close()" class="m-auto max-h-[90dvh] w-[calc(100%-2rem)] max-w-md overflow-y-auto rounded-2xl bg-white p-0 text-sm text-body shadow-xl backdrop:bg-ink/55">
        <div class="p-5 sm:p-6">
            <div class="flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <h2 id="manage-{{ $user->id }}" class="break-words text-lg font-bold text-brand">{{ $user->name }}</h2>
                    <p class="break-words text-muted">{{ $user->email }}</p>
                </div>
                <button type="button" x-on:click="$refs.manage.close()" aria-label="{{ __('Close') }}" class="grid h-10 w-10 shrink-0 place-items-center rounded-xl text-brand hover:bg-cream focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-gold"><x-icon name="close" /></button>
            </div>

            @if ($user->isSuspended())
                <div class="mt-4 rounded-xl bg-danger-soft p-3 leading-6 text-danger">
                    <p class="font-semibold">{{ $user->suspendedBy ? __('Suspended :date by :name', ['date' => $user->suspended_at->format('M j, Y'), 'name' => $user->suspendedBy->name]) : __('Suspended :date', ['date' => $user->suspended_at->format('M j, Y')]) }}</p>
                    <p class="break-words">{{ $user->suspension_reason }}</p>
                </div>
            @endif

            @if (Auth::id() === $user->id)
                <p class="mt-4 text-muted">{{ __('Your own role cannot be changed here.') }}</p>
            @else
                <form method="POST" action="{{ route('admin.users.role.update', $user) }}" data-confirm="{{ __('Change this role? Upcoming visits will be cancelled, and the listings of someone who is no longer a landlord will be hidden.') }}" class="mt-4 border-t border-line-soft pt-4">
                    @csrf
                    @method('PATCH')
                    <label for="role-{{ $user->id }}" class="font-semibold text-brand">{{ __('Role') }}</label>
                    <div class="mt-1 flex gap-2">
                        <select id="role-{{ $user->id }}" name="role" class="min-w-0 flex-1 rounded-xl border-field text-sm focus:border-brand focus:ring-brand">
                            @foreach (['tenant' => 'Tenant', 'landlord' => 'Landlord', 'admin' => 'Admin'] as $value => $label)
                                <option value="{{ $value }}" @selected($user->role === $value)>{{ __($label) }}</option>
                            @endforeach
                        </select>
                        <button type="submit" class="btn btn-main btn-small shrink-0">{{ __('Update role') }}</button>
                    </div>
                </form>
            @endif

            @if ($user->role === 'landlord' && $user->landlord_verified_at)
                <div class="mt-4 border-t border-line-soft pt-4">
                    <p class="font-semibold text-brand">{{ __('Landlord verification') }}</p>
                    @if ($user->approvedVerification)
                        <p class="mt-1">{{ __('Checked :date by :name', ['date' => $user->approvedVerification->reviewed_at->format('M j, Y'), 'name' => $user->approvedVerification->reviewer?->name ?? __('a deleted admin')]) }}</p>
                    @else
                        <p class="mt-1">{{ __('No document on record') }}</p>
                    @endif
                    <div class="mt-3 flex flex-wrap items-center gap-3">
                        @if ($user->approvedVerification)
                            <a href="{{ route('admin.verifications.document', $user->approvedVerification) }}" target="_blank" rel="noopener" class="btn btn-secondary btn-small">{{ __('Open document') }}</a>
                        @endif
                        <form method="POST" action="{{ route('admin.users.unverify', $user) }}">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-danger btn-small">{{ __('Remove verification') }}</button>
                        </form>
                    </div>
                </div>
            @endif

            @if (Auth::id() !== $user->id && $user->isSuspended())
                <form method="POST" action="{{ route('admin.users.restore', $user) }}" class="mt-4 border-t border-line-soft pt-4">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-secondary btn-small">{{ __('Restore account') }}</button>
                </form>
            @elseif (Auth::id() !== $user->id && $user->role !== 'admin')
                <form method="POST" action="{{ route('admin.users.suspend', $user) }}" class="mt-4 border-t border-line-soft pt-4">
                    @csrf
                    <input type="hidden" name="suspended_user_id" value="{{ $user->id }}">
                    <p class="font-semibold text-brand">{{ __('Suspend account') }}</p>
                    <p class="mt-1 text-xs leading-5 text-muted">{{ __('This signs them out, hides their listings, and cancels their upcoming visits.') }}</p>
                    <label for="suspension-reason-{{ $user->id }}" class="mt-3 block text-xs font-semibold text-muted">{{ __('Reason sent to this person') }}</label>
                    <textarea id="suspension-reason-{{ $user->id }}" name="suspension_reason" rows="2" minlength="10" maxlength="1000" required class="mt-1 block w-full rounded-xl border-field text-sm focus:border-brand focus:ring-brand">{{ $hasSuspensionError ? old('suspension_reason') : '' }}</textarea>
                    @if ($hasSuspensionError)
                        <x-input-error :messages="$errors->get('suspension_reason')" class="mt-1" />
                    @endif
                    <button type="submit" class="btn btn-danger btn-small mt-3">{{ __('Suspend account') }}</button>
                </form>
            @endif
        </div>
    </dialog>
</div>
