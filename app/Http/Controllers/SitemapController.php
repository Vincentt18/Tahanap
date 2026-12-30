<?php

namespace App\Http\Controllers;

use App\Models\Listing;
use Illuminate\Http\Response;

class SitemapController extends Controller
{
    private const int MAX_LISTINGS = 40000;

    public function sitemap(): Response
    {
        return response()
            ->view('sitemap', [
                'listings' => Listing::query()
                    ->published()
                    ->select(['listings.id', 'listings.slug', 'listings.updated_at'])
                    ->latest('listings.updated_at')
                    ->limit(self::MAX_LISTINGS)
                    ->get(),
            ])
            ->header('Content-Type', 'application/xml; charset=UTF-8');
    }

    public function robots(): Response
    {
        $lines = [
            'User-agent: *',
            ...array_map(
                fn (string $path): string => "Disallow: {$path}",
                ['/admin/', '/landlord/', '/tenant/', '/inquiries/', '/places/', '/dashboard', '/profile', '/notifications'],
            ),
            '',
            'Sitemap: '.route('sitemap'),
        ];

        return response(implode("\n", $lines)."\n")->header('Content-Type', 'text/plain; charset=UTF-8');
    }
}
