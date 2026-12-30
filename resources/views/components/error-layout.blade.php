{{-- Uses no session, login, or database, so it still works when those are what failed. --}}
@props(['title', 'code' => null])
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="robots" content="noindex">
        <title>{{ $title }} · Tahanap</title>
        <x-site-icons />
        @vite(['resources/css/app.css'])
    </head>
    <body class="font-sans text-ink antialiased">
        <main class="flex min-h-screen flex-col items-center justify-center bg-cream px-4 py-10 sm:px-6">
            <x-logo :href="url('/')" class="mb-8" />
            <div class="w-full max-w-md rounded-2xl border border-line bg-white px-6 py-8 shadow-[0_16px_50px_rgba(18,63,66,0.08)] sm:px-9">
                @if ($code)
                    <p class="eyebrow">{{ __('Error :code', ['code' => $code]) }}</p>
                @endif
                <h1 class="mt-2 text-3xl font-bold tracking-tight text-brand">{{ $title }}</h1>
                <div class="mt-3 text-sm leading-6 text-muted">{{ $slot }}</div>
                <div class="mt-6 flex flex-wrap items-center gap-4">
                    {{ $actions ?? '' }}
                    <a href="{{ url('/') }}" class="link">{{ __('Go to the home page') }}</a>
                </div>
            </div>
        </main>
    </body>
</html>
