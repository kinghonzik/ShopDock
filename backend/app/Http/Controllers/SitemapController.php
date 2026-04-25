<?php

namespace App\Http\Controllers;

use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
use Lunar\Models\Channel;
use Lunar\Models\CustomerGroup;
use Lunar\Models\Product;

class SitemapController extends Controller
{
    private const STATIC_PATHS = [
        ['path' => '/', 'priority' => '1.0', 'changefreq' => 'weekly'],
        ['path' => '/o-mne', 'priority' => '0.8', 'changefreq' => 'monthly'],
        ['path' => '/kontakt', 'priority' => '0.9', 'changefreq' => 'monthly'],
        ['path' => '/kosmetika', 'priority' => '0.8', 'changefreq' => 'monthly'],
        ['path' => '/mezoterapie', 'priority' => '0.8', 'changefreq' => 'monthly'],
        ['path' => '/depilace', 'priority' => '0.8', 'changefreq' => 'monthly'],
        ['path' => '/pedikura', 'priority' => '0.8', 'changefreq' => 'monthly'],
        ['path' => '/brow-lash-bar', 'priority' => '0.8', 'changefreq' => 'monthly'],
        ['path' => '/eshop/products', 'priority' => '0.9', 'changefreq' => 'daily'],
        ['path' => '/gdpr', 'priority' => '0.2', 'changefreq' => 'yearly'],
        ['path' => '/obchodni-podminky', 'priority' => '0.2', 'changefreq' => 'yearly'],
    ];

    public function __invoke(): Response
    {
        $xml = Cache::remember('sitemap.xml', now()->addMinutes(15), function (): string {
            return $this->buildXml();
        });

        return response($xml, 200, [
            'Content-Type' => 'application/xml; charset=utf-8',
        ]);
    }

    private function buildXml(): string
    {
        $baseUrl = rtrim((string) config('services.storefront.url', env('SHOPDOCK_STOREFRONT_URL', 'http://localhost:3000')), '/');

        $urls = [];

        foreach (self::STATIC_PATHS as $entry) {
            $urls[] = $this->urlEntry(
                $baseUrl . $entry['path'],
                null,
                $entry['changefreq'],
                $entry['priority'],
            );
        }

        $products = Product::query()
            ->status('published')
            ->channel(Channel::getDefault())
            ->customerGroup(CustomerGroup::getDefault())
            ->with('defaultUrl')
            ->get();

        foreach ($products as $product) {
            $slug = $product->defaultUrl?->slug;

            if (! $slug) {
                continue;
            }

            $urls[] = $this->urlEntry(
                $baseUrl . '/eshop/products/' . $slug,
                $product->updated_at?->toAtomString(),
                'weekly',
                '0.7',
            );
        }

        return '<?xml version="1.0" encoding="UTF-8"?>' . "\n"
            . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n"
            . implode("\n", $urls) . "\n"
            . '</urlset>' . "\n";
    }

    private function urlEntry(string $loc, ?string $lastmod, string $changefreq, string $priority): string
    {
        $entry = '  <url>' . "\n"
            . '    <loc>' . htmlspecialchars($loc, ENT_XML1) . '</loc>' . "\n";

        if ($lastmod) {
            $entry .= '    <lastmod>' . htmlspecialchars($lastmod, ENT_XML1) . '</lastmod>' . "\n";
        }

        $entry .= '    <changefreq>' . $changefreq . '</changefreq>' . "\n"
            . '    <priority>' . $priority . '</priority>' . "\n"
            . '  </url>';

        return $entry;
    }
}
