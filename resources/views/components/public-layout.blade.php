<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <title>{{ $title ?? 'Find a room' }} · Tahanap</title>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-screen bg-[#f7f5ef] font-sans text-[#17383a] antialiased">
        <a href="#main-content" class="sr-only z-50 rounded-lg bg-white p-3 text-[#123f42] focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:ring-2 focus:ring-[#c57d2a]">Skip to content</a>
        <header class="border-b border-[#e7e2d7] bg-[#fffefa]">
            <nav aria-label="Main navigation" class="mx-auto flex h-16 max-w-7xl items-center justify-between px-4 sm:px-6 lg:px-8">
                <a href="{{ route('home') }}" class="text-xl font-bold tracking-tight text-[#123f42] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#c57d2a]">
                    Tahanap<span class="text-[#c57d2a]">.</span>
                </a>
                <div class="flex items-center gap-3 sm:gap-6">
                    <a href="{{ route('listings.search') }}" class="text-sm font-semibold text-[#40575a] hover:text-[#123f42] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#c57d2a]">Find a room</a>
                    <a href="{{ route('comparison.index') }}" class="text-sm font-semibold text-[#40575a] hover:text-[#123f42] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#c57d2a]">Compare</a>
                    @auth
                        <a href="{{ route('dashboard') }}" class="rounded-xl bg-[#123f42] px-4 py-2 text-sm font-semibold text-white hover:bg-[#0d3032] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#c57d2a]">My account</a>
                    @else
                        <a href="{{ route('login') }}" class="text-sm font-semibold text-[#123f42] underline decoration-[#c57d2a] underline-offset-4 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#c57d2a]">Log in</a>
                    @endauth
                </div>
            </nav>
        </header>

        <main id="main-content">
            {{ $slot }}
        </main>

        <footer class="border-t border-[#e7e2d7] bg-[#fffefa]">
            <div class="mx-auto flex max-w-7xl flex-col gap-3 px-4 py-7 text-sm text-[#52676a] sm:flex-row sm:items-center sm:justify-between sm:px-6 lg:px-8">
                <p><span class="font-semibold text-[#123f42]">Tahanap.</span> Hanap-tahanan, malapit lang.</p>
                <a href="{{ route('privacy') }}" class="w-fit font-medium underline decoration-[#c57d2a] underline-offset-4">Privacy Notice</a>
            </div>
        </footer>
    </body>
</html>
