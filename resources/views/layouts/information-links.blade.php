<nav aria-label="{{ __('More information') }}" class="mt-8 flex flex-wrap items-center gap-x-5 gap-y-2 border-t border-line-soft pt-5 text-sm">
    @foreach (['home' => __('Home'), 'terms' => __('Terms of Use'), 'privacy' => __('Privacy Notice'), 'contact' => __('Contact us')] as $routeName => $label)
        @unless (request()->routeIs($routeName))
            <a href="{{ route($routeName) }}" class="link">{{ $label }}</a>
        @endunless
    @endforeach
    @guest
        <a href="{{ route('register') }}" class="link">{{ __('Create account') }}</a>
    @endguest
</nav>
