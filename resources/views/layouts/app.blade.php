<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <meta name="robots" content="noindex">
        <title>{{ $title ?? __('Account') }} · Tahanap</title>

        <x-site-icons />
        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased">
        <a href="#main-content" class="sr-only z-50 rounded-xl bg-white p-3 text-brand focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:ring-2 focus:ring-gold">{{ __('Skip to content') }}</a>
        <div class="min-h-screen bg-cream pb-32 text-ink sm:pb-20 {{ $hasSideMenu ? 'lg:pl-64' : '' }}">
            @include('layouts.navigation')

            <!-- Page Heading -->
            @isset($header)
                <header class="border-b border-line bg-white">
                    <div class="max-w-7xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
                        {{ $header }}
                    </div>
                </header>
            @endisset

            <!-- Page Content -->
            <main id="main-content">
                {{ $slot }}
            </main>
        </div>
        <x-bottom-nav />
        <x-help-assistant />
        <x-confirm-dialog />
        @include('layouts.js-translations')
    </body>
</html>
