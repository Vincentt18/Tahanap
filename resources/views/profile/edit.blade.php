@php
    $openTab = match (true) {
        $errors->userDeletion->isNotEmpty() => 'delete',
        $errors->updatePassword->isNotEmpty() || $errors->twoStep->isNotEmpty() || $errors->twoStepOff->isNotEmpty() || in_array(session('status'), ['password-updated', 'two-step-turned-off'], true) => 'security',
        default => 'details',
    };
    $tabs = ['details' => [__('Details'), 'user'], 'security' => [__('Security'), 'shield'], 'delete' => [__('Delete Account'), 'close']];
@endphp
<x-app-layout>
    <x-slot name="header">
        <p class="eyebrow">{{ __('Account settings') }}</p>
        <h1 class="mt-1 text-2xl font-bold tracking-tight text-brand">{{ __('Profile') }}</h1>
    </x-slot>

    <div x-data="{ tab: @js($openTab), tabs: @js(array_keys($tabs)), move(by) { this.tab = this.tabs[(this.tabs.indexOf(this.tab) + by + this.tabs.length) % this.tabs.length]; this.$nextTick(() => document.getElementById(`tab-${this.tab}`).focus()); } }" class="mx-auto max-w-3xl px-4 py-8 sm:px-6 lg:px-8">
        <div x-cloak role="tablist" aria-label="{{ __('Account settings') }}" x-on:keydown.right.prevent="move(1)" x-on:keydown.left.prevent="move(-1)" class="mb-6 flex gap-1 border-b border-line">
            @foreach ($tabs as $name => [$label, $icon])
                <button type="button" role="tab" id="tab-{{ $name }}" aria-controls="panel-{{ $name }}" x-on:click="tab = '{{ $name }}'" x-bind:aria-selected="(tab === '{{ $name }}').toString()" x-bind:tabindex="tab === '{{ $name }}' ? 0 : -1" class="group -mb-px flex min-w-0 items-center gap-2 border-b-2 border-transparent px-3 py-3 text-sm font-semibold text-muted hover:text-brand focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-gold aria-selected:border-gold aria-selected:text-brand sm:px-4">
                    <x-icon :name="$icon" class="max-sm:hidden" />{{ $label }}
                </button>
            @endforeach
        </div>

        <div id="panel-details" role="tabpanel" aria-labelledby="tab-details" x-show="tab === 'details'" class="space-y-6">
            <div class="rounded-2xl border border-line bg-white p-5 shadow-sm sm:p-8">
                @include('profile.partials.update-profile-information-form')
            </div>
            <div class="rounded-2xl border border-line bg-white p-5 shadow-sm sm:p-8">
                @include('profile.partials.download-data-form')
            </div>
        </div>
        <div id="panel-security" role="tabpanel" aria-labelledby="tab-security" x-show="tab === 'security'" class="space-y-6">
            <div class="rounded-2xl border border-line bg-white p-5 shadow-sm sm:p-8">
                @include('profile.partials.update-password-form')
            </div>
            @if ($user->role === 'admin')
                <div class="rounded-2xl border border-line bg-white p-5 shadow-sm sm:p-8">
                    @include('profile.partials.two-step-sign-in')
                </div>
            @endif
        </div>
        <div id="panel-delete" role="tabpanel" aria-labelledby="tab-delete" x-show="tab === 'delete'" class="rounded-2xl border border-line bg-white p-5 shadow-sm sm:p-8">
            @include('profile.partials.delete-user-form')
        </div>
    </div>
</x-app-layout>
