@php($hasPhoto = request()->routeIs('login', 'register', 'password.request', 'password.reset'))
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <x-page-meta :title="$title ?? __('Hanap-tahanan, malapit lang.')" :indexable="request()->routeIs('privacy', 'terms', 'contact')" />

        <x-site-icons />
        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="bg-cream font-sans text-ink antialiased">
        <div class="min-h-screen {{ $hasPhoto ? 'lg:grid lg:grid-cols-2' : '' }}">
            <div class="flex min-h-screen flex-col items-center justify-center px-4 pb-20 pt-10 sm:px-6">
                <x-logo href="/" class="mb-8 text-2xl" />

                <div class="w-full max-w-md rounded-2xl border border-line bg-white px-6 py-8 shadow-sm sm:px-9">
                    {{ $slot }}
                </div>

                <p class="mt-6 text-center text-sm text-muted">{{ __('Hanap-tahanan, malapit lang.') }}</p>
                <div class="mt-3"><x-language-switcher /></div>
            </div>
            @if ($hasPhoto)
                <aside class="relative hidden overflow-hidden bg-brand lg:block">
                    <img src="{{ asset('images/study-corner.webp') }}" alt="" width="960" height="640" class="absolute inset-0 h-full w-full object-cover">
                    <div class="absolute inset-0 bg-gradient-to-t from-brand-dark via-brand-dark/40 to-transparent"></div>
                    <div class="sticky top-0 flex h-screen flex-col justify-end p-12 text-white">
                        <p class="max-w-md text-3xl font-bold leading-tight tracking-tight">{{ __('A good room makes everything else easier.') }}</p>
                        <ul class="mt-5 space-y-2 text-brand-line">
                            @foreach ([__('Listings checked by our team'), __('Clear monthly rent'), __('Walking times to your school or work')] as $point)
                                <li class="flex items-center gap-3"><x-icon name="check" class="text-gold-light" />{{ $point }}</li>
                            @endforeach
                        </ul>
                    </div>
                </aside>
            @endif
        </div>
        <x-help-assistant :has-bottom-nav="false" />
        <x-confirm-dialog />
        @include('layouts.js-translations')
    </body>
</html>
