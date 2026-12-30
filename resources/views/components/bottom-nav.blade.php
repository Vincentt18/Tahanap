@php
    $items = match (auth()->user()?->role) {
        'tenant' => [
            [__('Search'), 'search', route('listings.search'), ['listings.*', 'home']],
            [__('Saved'), 'heart', route('tenant.favorites.index'), ['tenant.favorites.*', 'tenant.saved-searches.*']],
            [__('Messages'), 'message', route('tenant.inquiries.index'), ['tenant.inquiries.*', 'inquiries.*']],
            [__('Account'), 'user', route('dashboard'), ['*.dashboard', 'profile.*']],
        ],
        'landlord' => [
            [__('Dashboard'), 'home', route('dashboard'), ['*.dashboard']],
            [__('Listings'), 'list', route('landlord.listings.index'), ['landlord.listings.*']],
            [__('Messages'), 'message', route('landlord.inquiries.index'), ['landlord.inquiries.*', 'inquiries.*']],
            [__('Account'), 'user', route('profile.edit'), ['profile.*']],
        ],
        'admin' => [
            [__('Dashboard'), 'home', route('dashboard'), ['*.dashboard']],
            [__('Listings'), 'list', route('admin.listings.index'), ['admin.listings.*']],
            [__('Reports'), 'flag', route('admin.reports.index'), ['admin.reports.*']],
            [__('Account'), 'user', route('profile.edit'), ['profile.*']],
        ],
        default => [
            [__('Search'), 'search', route('listings.search'), ['listings.*', 'home']],
            [__('Saved'), 'heart', route('tenant.favorites.index'), []],
            [__('Messages'), 'message', route('tenant.inquiries.index'), []],
            [__('Log in'), 'user', route('login'), []],
        ],
    };
@endphp
<nav data-bottom-nav aria-label="{{ __('Quick menu') }}" class="fixed inset-x-0 bottom-0 z-30 border-t border-[#e7e2d7] bg-white sm:hidden">
    <ul class="grid h-16 grid-cols-4">
        @foreach ($items as [$label, $icon, $url, $patterns])
            @php($isActive = request()->routeIs(...$patterns))
            <li class="min-w-0">
                <a href="{{ $url }}" @if ($isActive) aria-current="page" @endif class="flex h-full flex-col items-center justify-center gap-1 px-1 text-xs font-semibold focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-[#c57d2a] {{ $isActive ? 'text-[#123f42]' : 'text-[#66797b]' }}">
                    <x-icon :name="$icon" class="h-6 w-6 {{ $isActive ? 'text-[#b66b1e]' : '' }}" />
                    <span class="max-w-full truncate">{{ $label }}</span>
                </a>
            </li>
        @endforeach
    </ul>
</nav>
