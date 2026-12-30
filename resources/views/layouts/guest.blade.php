<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <x-page-meta :title="$title ?? __('Hanap-tahanan, malapit lang.')" :indexable="request()->routeIs('privacy', 'terms', 'contact')" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans text-[#17383a] antialiased">
        <div class="min-h-screen flex flex-col items-center justify-center bg-[#f7f5ef] px-4 py-10 sm:px-6">
            <a href="/" class="mb-8 text-2xl font-bold tracking-tight text-[#123f42] focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-[#c57d2a]">
                Tahanap<span class="text-[#c57d2a]">.</span>
            </a>

            <div class="w-full max-w-md rounded-3xl border border-[#e7e2d7] bg-white px-6 py-8 shadow-[0_16px_50px_rgba(18,63,66,0.08)] sm:px-9">
                {{ $slot }}
            </div>

            <p class="mt-6 text-center text-sm text-[#52676a]">{{ __('Hanap-tahanan, malapit lang.') }}</p>
            <div class="mt-3"><x-language-switcher /></div>
        </div>
        @include('layouts.js-translations')
    </body>
</html>
