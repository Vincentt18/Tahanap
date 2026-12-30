<?php

namespace App\Notifications\Concerns;

trait ShowsInBell
{
    /**
     * Save to the bell right away, so it works even when the queue worker is stopped.
     *
     * @return array<string, string>
     */
    public function viaConnections(): array
    {
        return ['database' => 'sync'];
    }

    /**
     * Keep the untranslated text so the bell follows the reader's current language.
     *
     * @param  array<string, string>  $replacements
     * @param  array<string, mixed>|string|int  $routeParameters
     * @return array{icon: string, text: string, replacements: array<string, string>, url: string}
     */
    private function bellEntry(string $icon, string $text, array $replacements, string $routeName, array|string|int $routeParameters = [], string $anchor = ''): array
    {
        return [
            'icon' => $icon,
            'text' => $text,
            'replacements' => $replacements,
            'url' => route($routeName, $routeParameters, absolute: false).$anchor,
        ];
    }
}
