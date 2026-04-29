<?php

namespace App\Http\Controllers\Api\Concerns;

use App\Models\Badge;
use App\Models\FilterGroup;
use App\Models\FilterValue;
use Illuminate\Support\Facades\DB;
use Lunar\Models\Brand;
use Lunar\Models\Collection as LunarCollection;
use Lunar\Models\Currency;
use Lunar\Models\Product;
use Lunar\Models\ProductVariant;

trait BuildsCatalogFacets
{
    /**
     * @param  array<int, int>  $productIds
     * @param  array<int, int>  $catalogueProductIds
     * @return array<string, mixed>
     */
    protected function buildFacets(array $productIds, array $catalogueProductIds): array
    {
        return [
            'availability' => $this->buildAvailabilityFacets($productIds, $catalogueProductIds),
            'badges' => $this->buildBadgeFacets($productIds, $catalogueProductIds),
            'brands' => $this->buildBrandFacets($productIds, $catalogueProductIds),
            'collections' => $this->buildCollectionFacets($productIds, $catalogueProductIds),
            'filters' => $this->buildFilterFacets($productIds, $catalogueProductIds),
            'price_range' => $this->buildPriceRangeFacet($productIds),
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    protected function buildAvailabilityFacets(array $productIds, array $catalogueProductIds): array
    {
        $catalogueCounts = $this->availabilityCounts($catalogueProductIds);

        if (collect($catalogueCounts)->sum() === 0) {
            return [];
        }

        $counts = $this->availabilityCounts($productIds);

        $labels = [
            'in_stock' => 'Skladem',
            'backorder' => 'Na objednani',
            'out_of_stock' => 'Nedostupne',
        ];

        return collect($catalogueCounts)
            ->map(fn (int $count, string $handle): array => [
                'handle' => $handle,
                'name' => $labels[$handle],
                'count' => (int) ($counts[$handle] ?? 0),
            ])
            ->filter(fn (array $facet, string $handle): bool => $catalogueCounts[$handle] > 0)
            ->values()
            ->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    protected function buildBadgeFacets(array $productIds, array $catalogueProductIds): array
    {
        if ($catalogueProductIds === []) {
            return [];
        }

        $counts = DB::table('shopdock_badge_product')
            ->select(['badge_id', DB::raw('COUNT(*) as aggregate')])
            ->whereIn('product_id', $productIds)
            ->groupBy('badge_id')
            ->pluck('aggregate', 'badge_id');

        $catalogueCounts = DB::table('shopdock_badge_product')
            ->select(['badge_id', DB::raw('COUNT(*) as aggregate')])
            ->whereIn('product_id', $catalogueProductIds)
            ->groupBy('badge_id')
            ->pluck('aggregate', 'badge_id');

        return Badge::query()
            ->public()
            ->whereIn('id', $catalogueCounts->keys())
            ->orderBy('position')
            ->orderBy('id')
            ->get()
            ->map(fn (Badge $badge): array => [
                'id' => $badge->id,
                'handle' => $badge->handle,
                'name' => $badge->label(),
                'count' => (int) ($counts[$badge->id] ?? 0),
            ])
            ->values()
            ->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    protected function buildBrandFacets(array $productIds, array $catalogueProductIds): array
    {
        if ($catalogueProductIds === []) {
            return [];
        }

        $counts = DB::table((new Product)->getTable())
            ->select(['brand_id', DB::raw('COUNT(*) as aggregate')])
            ->whereIn('id', $productIds)
            ->whereNotNull('brand_id')
            ->groupBy('brand_id')
            ->pluck('aggregate', 'brand_id');

        $catalogueCounts = DB::table((new Product)->getTable())
            ->select(['brand_id', DB::raw('COUNT(*) as aggregate')])
            ->whereIn('id', $catalogueProductIds)
            ->whereNotNull('brand_id')
            ->groupBy('brand_id')
            ->pluck('aggregate', 'brand_id');

        return Brand::query()
            ->with('defaultUrl')
            ->whereIn('id', $catalogueCounts->keys())
            ->get()
            ->sortBy('name')
            ->map(fn (Brand $brand): array => [
                'id' => $brand->id,
                'name' => $brand->name,
                'slug' => $brand->defaultUrl?->slug,
                'count' => (int) ($counts[$brand->id] ?? 0),
            ])
            ->values()
            ->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    protected function buildCollectionFacets(array $productIds, array $catalogueProductIds): array
    {
        if ($catalogueProductIds === []) {
            return [];
        }

        $tablePrefix = config('lunar.database.table_prefix', 'lunar_');
        $pivotTable = "{$tablePrefix}collection_product";

        $counts = DB::table($pivotTable)
            ->select(['collection_id', DB::raw('COUNT(*) as aggregate')])
            ->whereIn('product_id', $productIds)
            ->groupBy('collection_id')
            ->pluck('aggregate', 'collection_id');

        $catalogueCounts = DB::table($pivotTable)
            ->select(['collection_id', DB::raw('COUNT(*) as aggregate')])
            ->whereIn('product_id', $catalogueProductIds)
            ->groupBy('collection_id')
            ->pluck('aggregate', 'collection_id');

        return LunarCollection::query()
            ->with(['brands', 'defaultUrl'])
            ->whereIn('id', $catalogueCounts->keys())
            ->get()
            ->sortBy(fn (LunarCollection $collection) => $collection->translateAttribute('name'))
            ->map(fn (LunarCollection $collection): array => [
                'id' => $collection->id,
                'name' => $collection->translateAttribute('name'),
                'slug' => $collection->defaultUrl?->slug,
                'brand' => $collection->brands->first()?->name,
                'count' => (int) ($counts[$collection->id] ?? 0),
            ])
            ->values()
            ->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    protected function buildFilterFacets(array $productIds, array $catalogueProductIds): array
    {
        $counts = collect();
        $catalogueCounts = collect();

        if ($productIds !== []) {
            $counts = DB::table('shopdock_filter_value_product')
                ->select(['filter_value_id', DB::raw('COUNT(*) as aggregate')])
                ->whereIn('product_id', $productIds)
                ->groupBy('filter_value_id')
                ->pluck('aggregate', 'filter_value_id');
        }

        if ($catalogueProductIds !== []) {
            $catalogueCounts = DB::table('shopdock_filter_value_product')
                ->select(['filter_value_id', DB::raw('COUNT(*) as aggregate')])
                ->whereIn('product_id', $catalogueProductIds)
                ->groupBy('filter_value_id')
                ->pluck('aggregate', 'filter_value_id');
        }

        return FilterGroup::query()
            ->public()
            ->with(['values' => fn ($query) => $query->public()->orderBy('position')->orderBy('id')])
            ->orderBy('position')
            ->orderBy('id')
            ->get()
            ->map(function (FilterGroup $group) use ($counts, $catalogueCounts): array {
                $values = $group->values
                    ->map(fn (FilterValue $value): array => [
                        'id' => $value->id,
                        'handle' => $value->handle,
                        'name' => $value->label(),
                        'count' => (int) ($counts[$value->id] ?? 0),
                    ])
                    ->filter(fn (array $value): bool => (int) ($catalogueCounts[$value['id']] ?? 0) > 0)
                    ->values()
                    ->all();

                return [
                    'id' => $group->id,
                    'handle' => $group->handle,
                    'name' => $group->label(),
                    'selection_mode' => $group->selection_mode,
                    'values' => $values,
                ];
            })
            ->filter(fn (array $group): bool => $group['values'] !== [])
            ->values()
            ->all();
    }

    /**
     * @return array<string, int>
     */
    protected function availabilityCounts(array $productIds): array
    {
        if ($productIds === []) {
            return [
                'in_stock' => 0,
                'backorder' => 0,
                'out_of_stock' => 0,
            ];
        }

        $table = (new ProductVariant)->getTable();
        $baseQuery = DB::table($table)->whereIn('product_id', $productIds);

        return [
            'in_stock' => (clone $baseQuery)
                ->where(function ($query): void {
                    $query->where('purchasable', 'always')
                        ->orWhere('stock', '>', 0);
                })
                ->distinct('product_id')
                ->count('product_id'),
            'backorder' => (clone $baseQuery)
                ->where('purchasable', '!=', 'always')
                ->where('stock', '<=', 0)
                ->where('backorder', '>', 0)
                ->distinct('product_id')
                ->count('product_id'),
            'out_of_stock' => (clone $baseQuery)
                ->where('purchasable', '!=', 'always')
                ->where('stock', '<=', 0)
                ->where('backorder', '<=', 0)
                ->distinct('product_id')
                ->count('product_id'),
        ];
    }

    /**
     * @return array<string, int|null>
     */
    protected function buildPriceRangeFacet(array $productIds): array
    {
        if ($productIds === []) {
            return [
                'min' => null,
                'max' => null,
            ];
        }

        $currency = Currency::getDefault();

        if (! $currency) {
            return [
                'min' => null,
                'max' => null,
            ];
        }

        $variantTable = (new ProductVariant)->getTable();
        $priceTable = config('lunar.database.table_prefix', 'lunar_').'prices';

        $range = DB::table($variantTable)
            ->join($priceTable, function ($join) use ($priceTable, $variantTable): void {
                $join->on("{$priceTable}.priceable_id", '=', "{$variantTable}.id")
                    ->where("{$priceTable}.priceable_type", '=', (new ProductVariant)->getMorphClass())
                    ->whereNull("{$priceTable}.customer_group_id")
                    ->where("{$priceTable}.min_quantity", '=', 1);
            })
            ->whereIn("{$variantTable}.product_id", $productIds)
            ->where("{$priceTable}.currency_id", $currency->id)
            ->selectRaw("MIN({$priceTable}.price) as min_price, MAX({$priceTable}.price) as max_price")
            ->first();

        return [
            'min' => isset($range?->min_price) ? (int) $range->min_price : null,
            'max' => isset($range?->max_price) ? (int) $range->max_price : null,
        ];
    }
}
