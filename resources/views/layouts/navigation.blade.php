@if ($hasSideMenu)
    <aside class="fixed inset-y-0 left-0 z-30 hidden w-64 flex-col border-r border-line bg-white lg:flex">
        <div class="flex h-16 shrink-0 items-center justify-between px-5">
            <x-logo :href="route('dashboard')" />
            <x-notification-bell :count="$unreadNotificationCount" />
        </div>
        <nav aria-label="{{ __('Main navigation') }}" class="flex-1 overflow-y-auto px-3 py-4">
            <ul class="space-y-1">
                @foreach ($menuItems as $item)
                    @php($isActive = request()->routeIs(...$item['patterns']))
                    <li>
                        <a href="{{ route($item['route']) }}" @if ($isActive) aria-current="page" @endif class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-semibold transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-gold {{ $isActive ? 'bg-brand text-white' : 'text-body hover:bg-cream hover:text-brand' }}">
                            <x-icon :name="$item['icon']" />
                            <span class="min-w-0 flex-1">{{ $item['label'] }}</span>
                            <x-menu-count :count="$item['count']" />
                        </a>
                    </li>
                @endforeach
            </ul>
        </nav>
        <div class="shrink-0 border-t border-line p-4">
            <a href="{{ route('profile.edit') }}" class="flex items-center gap-3 rounded-xl p-2 hover:bg-cream focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-gold">
                <x-initials :name="Auth::user()->name" />
                <span class="min-w-0">
                    <span class="block truncate text-sm font-semibold text-brand">{{ Auth::user()->name }}</span>
                    <span class="block text-xs text-muted">{{ __('Profile') }}</span>
                </span>
            </a>
            <div class="mt-3 flex items-center justify-between gap-3 px-2">
                <x-language-switcher />
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="link">{{ __('Log Out') }}</button>
                </form>
            </div>
        </div>
    </aside>
@endif

<nav x-data="{ open: false }" aria-label="{{ $hasSideMenu ? __('Menu') : __('Main navigation') }}" class="border-b border-line bg-white {{ $hasSideMenu ? 'lg:hidden' : '' }}">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="flex h-16 justify-between">
            <div class="flex items-center">
                <x-logo :href="route('dashboard')" />
                @unless ($hasSideMenu)
                    <div class="hidden h-full space-x-5 xl:-my-px xl:ms-8 xl:flex">
                        @foreach ($menuItems as $item)
                            <x-nav-link :href="route($item['route'])" :active="request()->routeIs(...$item['patterns'])">{{ $item['label'] }}<x-menu-count :count="$item['count']" class="ms-2" /></x-nav-link>
                        @endforeach
                    </div>
                @endunless
            </div>

            @unless ($hasSideMenu)
                <div class="hidden xl:ms-6 xl:flex xl:items-center xl:gap-4">
                    <x-language-switcher />
                    <x-notification-bell :count="$unreadNotificationCount" />
                    <x-dropdown>
                        <x-slot name="trigger">
                            <button type="button" x-bind:aria-expanded="open" class="flex items-center gap-2 rounded-xl p-1 text-sm font-semibold text-brand hover:bg-cream focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-gold">
                                <x-initials :name="Auth::user()->name" />
                                <span class="max-w-40 truncate">{{ Auth::user()->name }}</span>
                                <svg class="h-4 w-4 fill-current" viewBox="0 0 20 20" aria-hidden="true"><path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" /></svg>
                            </button>
                        </x-slot>
                        <x-slot name="content">
                            <x-dropdown-link :href="route('profile.edit')">{{ __('Profile') }}</x-dropdown-link>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="menu-item">{{ __('Log Out') }}</button>
                            </form>
                        </x-slot>
                    </x-dropdown>
                </div>
            @endunless

            <div class="-me-2 flex items-center gap-3 xl:hidden">
                <x-language-switcher />
                <x-notification-bell :count="$unreadNotificationCount" />
                <button type="button" aria-label="{{ __('Menu') }}" :aria-expanded="open" @click="open = ! open" class="grid h-11 w-11 place-items-center rounded-xl text-brand hover:bg-cream focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-gold">
                    <svg class="h-6 w-6" stroke="currentColor" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                        <path :class="{ 'hidden': open }" stroke-linecap="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        <path :class="{ 'hidden': ! open }" class="hidden" stroke-linecap="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </div>
    </div>

    <div :class="{ 'hidden': ! open }" class="hidden border-t border-line px-3 py-3 xl:hidden">
        <ul class="space-y-1">
            @foreach ($menuItems as $item)
                @php($isActive = request()->routeIs(...$item['patterns']))
                <li>
                    <a href="{{ route($item['route']) }}" @if ($isActive) aria-current="page" @endif class="flex items-center gap-3 rounded-xl px-3 py-3 text-sm font-semibold focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-gold {{ $isActive ? 'bg-brand-soft text-brand' : 'text-body hover:bg-cream' }}">
                        <x-icon :name="$item['icon']" />
                        <span class="min-w-0 flex-1">{{ $item['label'] }}</span>
                        <x-menu-count :count="$item['count']" />
                    </a>
                </li>
            @endforeach
        </ul>
        <div class="mt-3 border-t border-line pt-3">
            <a href="{{ route('profile.edit') }}" class="flex items-center gap-3 rounded-xl px-3 py-2 hover:bg-cream focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-gold">
                <x-initials :name="Auth::user()->name" />
                <span class="min-w-0">
                    <span class="block truncate text-sm font-semibold text-brand">{{ Auth::user()->name }}</span>
                    <span class="block truncate text-xs text-muted">{{ Auth::user()->email }}</span>
                </span>
            </a>
            <x-install-button class="menu-item rounded-xl" />
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="menu-item rounded-xl">{{ __('Log Out') }}</button>
            </form>
        </div>
    </div>
</nav>
