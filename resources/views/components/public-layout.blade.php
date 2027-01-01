@props(['title' => null, 'description' => null, 'image' => null, 'canonical' => null, 'indexable' => true])
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <x-page-meta :title="$title ?? __('Find a room')" :description="$description" :image="$image" :canonical="$canonical" :indexable="$indexable" />
        <x-site-icons />
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-screen pb-16 sm:pb-0 bg-cream font-sans text-ink antialiased">
        <a href="#main-content" class="sr-only z-50 rounded-xl bg-white p-3 text-brand focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:ring-2 focus:ring-gold">{{ __('Skip to content') }}</a>
        <header class="border-b border-line bg-paper">
            <nav aria-label="{{ __('Main navigation') }}" class="mx-auto flex min-h-16 max-w-7xl items-center justify-between gap-3 px-4 py-2 sm:px-6 lg:px-8">
                <x-logo :href="route('home')" />
                <div class="flex flex-wrap items-center justify-end gap-x-3 gap-y-1 sm:gap-6">
                    <a href="{{ route('listings.search') }}" class="max-sm:hidden text-sm font-semibold text-body hover:text-brand focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-gold">{{ __('Find a room') }}</a>
                    <a href="{{ route('comparison.index') }}" class="text-sm font-semibold text-body hover:text-brand focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-gold">{{ __('Compare') }}</a>
                    <x-language-switcher />
                    @auth
                        <x-notification-bell :count="$unreadNotificationCount" />
                        <a href="{{ route('dashboard') }}" class="btn btn-main btn-small max-sm:hidden">{{ __('My account') }}</a>
                    @else
                        <a href="{{ route('login') }}" class="link max-sm:hidden">{{ __('Log in') }}</a>
                    @endauth
                </div>
            </nav>
        </header>

        <main id="main-content">
            @if (session('status'))
                <div class="mx-auto max-w-7xl px-4 pt-6 sm:px-6 lg:px-8"><x-flash-status /></div>
            @endif
            {{ $slot }}
        </main>

        <footer class="border-t border-line bg-paper">
            <div class="mx-auto flex max-w-7xl flex-col gap-3 px-4 pb-20 pt-7 text-sm text-muted sm:flex-row sm:items-center sm:justify-between sm:px-6 sm:pb-24 lg:px-8">
                <p><span class="font-semibold text-brand">{{ __('Tahanap.') }}</span> {{ __('Hanap-tahanan, malapit lang.') }}</p>
                <nav aria-label="{{ __('More information') }}" class="flex flex-wrap gap-x-5 gap-y-2">
                    @foreach (['terms' => __('Terms of Use'), 'privacy' => __('Privacy Notice'), 'contact' => __('Contact us')] as $routeName => $label)
                        <a href="{{ route($routeName) }}" class="font-medium underline decoration-gold underline-offset-4">{{ $label }}</a>
                    @endforeach
                    <x-install-button class="font-medium underline decoration-gold underline-offset-4" />
                </nav>
            </div>
        </footer>
        <x-bottom-nav />
        <x-help-assistant />
        <x-confirm-dialog />
        @include('layouts.js-translations')
    </body>
</html>
