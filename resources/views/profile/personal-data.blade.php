{{-- Saved on the person's device, so it uses no files from the site. --}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>{{ __('Your Tahanap data') }}</title>
        <style>
            body { max-width: 46rem; margin: 0 auto; padding: 2rem 1rem; color: #33494a; font: 1rem/1.6 system-ui, sans-serif; }
            h1, h2 { color: #123f42; line-height: 1.25; }
            h2 { margin-top: 2.5rem; }
            dl { margin: 0 0 1rem; padding: 1rem; border: 1px solid #ddd8cc; border-radius: 0.75rem; }
            dt { font-size: 0.875rem; font-weight: 600; color: #123f42; }
            dd { margin: 0 0 0.75rem; white-space: pre-line; overflow-wrap: anywhere; }
        </style>
    </head>
    <body>
        <h1>{{ __('Your Tahanap data') }}</h1>
        <p>{{ __('Saved for :name on :date.', ['name' => $user->name, 'date' => now()->format('M j, Y g:i A')]) }}</p>
        @foreach ($sections as $title => $entries)
            <section>
                <h2>{{ $title }}</h2>
                @forelse ($entries as $entry)
                    <dl>
                        @foreach ($entry as $label => $value)
                            @if ($value !== null && $value !== '')
                                <dt>{{ $label }}</dt>
                                <dd>{{ $value }}</dd>
                            @endif
                        @endforeach
                    </dl>
                @empty
                    <p>{{ __('Nothing here.') }}</p>
                @endforelse
            </section>
        @endforeach
    </body>
</html>
