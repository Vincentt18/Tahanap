{{-- Uses no session, login, or database, so it still works when those are what failed. --}}
@props(['title', 'code' => null])
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="robots" content="noindex">
        <title>{{ $title }} · Tahanap</title>
        @vite(['resources/css/app.css'])
    </head>
    <body class="font-sans text-[#17383a] antialiased">
        <main class="flex min-h-screen flex-col items-center justify-center bg-[#f7f5ef] px-4 py-10 sm:px-6">
            <a href="{{ url('/') }}" class="mb-8 text-2xl font-bold tracking-tight text-[#123f42] focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-[#c57d2a]">Tahanap<span class="text-[#c57d2a]">.</span></a>
            <div class="w-full max-w-md rounded-3xl border border-[#e7e2d7] bg-white px-6 py-8 shadow-[0_16px_50px_rgba(18,63,66,0.08)] sm:px-9">
                @if ($code)
                    <p class="text-sm font-semibold uppercase tracking-[0.16em] text-[#b66b1e]">{{ __('Error :code', ['code' => $code]) }}</p>
                @endif
                <h1 class="mt-2 text-3xl font-bold tracking-tight text-[#123f42]">{{ $title }}</h1>
                <div class="mt-3 text-sm leading-6 text-[#52676a]">{{ $slot }}</div>
                <div class="mt-6 flex flex-wrap items-center gap-4">
                    {{ $actions ?? '' }}
                    <a href="{{ url('/') }}" class="font-semibold text-[#123f42] underline decoration-[#c57d2a] underline-offset-4">{{ __('Go to the home page') }}</a>
                </div>
            </div>
        </main>
    </body>
</html>
