<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\BuildsCatalogFacets;
use App\Http\Controllers\Controller;
use App\Http\Resources\Storefront\ProductDetailResource;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Lunar\Models\Channel;
use Lunar\Models\Currency;
use Lunar\Models\CustomerGroup;
use Lunar\Models\Language;
use Lunar\Models\Product;

class StorefrontCatalogController extends Controller
{
    use BuildsCatalogFacets;

    public function show(Request $request): JsonResponse
    {
        $payload = Cache::remember('storefront.catalog.v1', 300, function () use ($request): array {
            $products = $this->catalogueQuery()->get();
            $productIds = $products
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->all();

            return [
                'data' => ProductDetailResource::collection($products)->toArray($request),
                'facets' => $this->buildFacets($productIds, $productIds),
                'store' => [
                    'currency' => Currency::getDefault()?->code,
                    'language' => Language::getDefault()?->code,
                ],
                'generated_at' => now()->toIso8601String(),
            ];
        });

        return response()->json($payload);
    }

    protected function catalogueQuery(): Builder
    {
        return Product::query()
            ->status('published')
            ->channel(Channel::getDefault())
            ->customerGroup(CustomerGroup::getDefault())
            ->with([
                'brand.defaultUrl',
                'collections.brands',
                'collections.defaultUrl',
                'defaultUrl',
                'media',
                'shopdockBadges',
                'shopdockFilterValues.filterGroup',
                'tags',
                'thumbnail',
                'variants.prices.currency',
                'variants.values',
            ])
            ->orderByDesc('id');
    }
}
