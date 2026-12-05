<?php

namespace App\Http\Controllers;

use App\Models\Listing;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;

class SitemapController extends Controller
{
    public function __invoke(): Response
    {
        $xml = Cache::remember('sitemap.xml', now()->addHour(), function (): string {
            $urls = collect([['loc' => route('home'), 'lastmod' => null]])
                ->merge(
                    Listing::live()->latest('updated_at')->limit(5000)->get(['slug', 'updated_at'])
                        ->map(fn (Listing $listing) => [
                            'loc' => route('listings.show', $listing),
                            'lastmod' => $listing->updated_at->toAtomString(),
                        ]),
                );

            $entries = $urls->map(fn (array $url) => '<url><loc>'.e($url['loc']).'</loc>'
                .($url['lastmod'] ? '<lastmod>'.$url['lastmod'].'</lastmod>' : '').'</url>')->implode('');

            return '<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'.$entries.'</urlset>';
        });

        return response($xml, 200, ['Content-Type' => 'application/xml']);
    }
}
