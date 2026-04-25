<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\Storefront\ProductDetailResource;
use App\Http\Resources\Storefront\ProductListResource;
use App\Models\Badge;
use App\Models\FilterGroup;
use App\Models\FilterValue;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Lunar\Models\Brand;
use Lunar\Models\Channel;
use Lunar\Models\Collection as LunarCollection;
use Lunar\Models\Currency;
use Lunar\Models\CustomerGroup;
use Lunar\Models\Language;
use Lunar\Models\Product;
use Lunar\Models\ProductVariant;

class ProductController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $cacheKey = 'products.index.v1.' . md5((string) $request->getQueryString());

        $payload = Cache::remember($cacheKey, 300, function () use ($request) {
            $catalogueProductIds = $this->catalogueProductIds();
            $query = $this->applyFilters($this->catalogueQuery(), $request);
            $matchedProductIds = $this->matchedProductIds(clone $query);

            $products = $this->applySorting($query, $request)
                ->paginate($this->perPage($request))
                ->withQueryString();

            return ProductListResource::collection($products)->additional([
                'store' => [
                    'currency' => Currency::getDefault()?->code,
                    'language' => Language::getDefault()?->code,
                ],
                'selected' => [
                    'availability' => $this->selectedAvailability($request),
                    'badges' => $this->selectedBadgeHandles($request),
                    'brands' => $this->selectedBrandSlugs($request),
                    'collections' => $this->selectedCollectionSlugs($request),
                    'filters' => $this->selectedFilterHandles($request),
                    'price_max' => $this->selectedMaxPrice($request),
                    'price_min' => $this->selectedMinPrice($request),
                    'sort' => $this->selectedSort($request),
                ],
                'facets' => $this->buildFacets($matchedProductIds, $catalogueProductIds),
            ])->response($request)->getData(true);
        });

        return response()->json($payload);
    }

    public function show(string $slug): ProductDetailResource
    {
        $product = $this->catalogueQuery()
            ->whereHas('defaultUrl', fn (Builder $query) => $query->where('slug', $slug))
            ->firstOrFail();

        return new ProductDetailResource($product);
    }

    protected function catalogueQuery(): Builder
    {
        return $this->catalogueBaseQuery()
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
            ]);
    }

    protected function catalogueBaseQuery(): Builder
    {
        return Product::query()
            ->status('published')
            ->channel(Channel::getDefault())
            ->customerGroup(CustomerGroup::getDefault());
    }

    /**
     * @return array<int, int>
     */
    protected function catalogueProductIds(): array
    {
        return $this->matchedProductIds($this->catalogueBaseQuery());
    }

    protected function applyFilters(Builder $query, Request $request): Builder
    {
        $availability = $this->selectedAvailability($request);

        if ($availability !== []) {
            $query->whereHas('variants', function (Builder $builder) use ($availability): void {
                $this->applyAvailabilityConstraint($builder, $availability);
            });
        }

        $brandSlugs = $this->selectedBrandSlugs($request);

        if ($brandSlugs !== []) {
            $query->whereHas('brand.defaultUrl', function (Builder $builder) use ($brandSlugs): void {
                $builder->whereIn('slug', $brandSlugs);
            });
        }

        $collectionSlugs = $this->selectedCollectionSlugs($request);

        if ($collectionSlugs !== []) {
            $query->whereHas('collections.defaultUrl', function (Builder $builder) use ($collectionSlugs): void {
                $builder->whereIn('slug', $collectionSlugs);
            });
        }

        $badgeHandles = $this->selectedBadgeHandles($request);

        if ($badgeHandles !== []) {
            $query->whereHas('shopdockBadges', function (Builder $builder) use ($badgeHandles): void {
                $builder->whereIn('shopdock_badges.handle', $badgeHandles);
            });
        }

        foreach ($this->selectedFilterHandles($request) as $groupHandle => $valueHandles) {
            $query->whereHas('shopdockFilterValues', function (Builder $builder) use ($groupHandle, $valueHandles): void {
                $builder
                    ->whereIn('shopdock_filter_values.handle', $valueHandles)
                    ->whereHas('filterGroup', fn (Builder $groupQuery) => $groupQuery->where('handle', $groupHandle));
            });
        }

        $currency = Currency::getDefault();
        $minPrice = $this->selectedMinPrice($request);
        $maxPrice = $this->selectedMaxPrice($request);

        if ($currency && ($minPrice !== null || $maxPrice !== null)) {
            $query->whereHas('variants.basePrices', function (Builder $builder) use ($currency, $minPrice, $maxPrice): void {
                $builder->where('currency_id', $currency->id);

                if ($minPrice !== null) {
                    $builder->where('price', '>=', $minPrice);
                }

                if ($maxPrice !== null) {
                    $builder->where('price', '<=', $maxPrice);
                }
            });
        }

        return $query;
    }

    /**
     * @return array<int, int>
     */
    protected function matchedProductIds(Builder $query): array
    {
        $table = (new Product)->getTable();

        return $query
            ->select("{$table}.id")
            ->orderBy("{$table}.id")
            ->pluck("{$table}.id")
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    /**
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

    /**
     * @return array<int, string>
     */
    protected function selectedBrandSlugs(Request $request): array
    {
        return $this->normalizeList($request->query('brands', $request->query('brand')));
    }

    /**
     * @return array<int, string>
     */
    protected function selectedCollectionSlugs(Request $request): array
    {
        return $this->normalizeList($request->query('collections', $request->query('collection')));
    }

    /**
     * @return array<int, string>
     */
    protected function selectedBadgeHandles(Request $request): array
    {
        return $this->normalizeList($request->query('badges', $request->query('badge')));
    }

    /**
     * @return array<int, string>
     */
    protected function selectedAvailability(Request $request): array
    {
        return collect($this->normalizeList($request->query('availability')))
            ->filter(fn (string $value): bool => in_array($value, ['in_stock', 'backorder', 'out_of_stock'], true))
            ->values()
            ->all();
    }

    /**
     * @return array<string, array<int, string>>
     */
    protected function selectedFilterHandles(Request $request): array
    {
        $filters = $request->query('filters', []);

        if (! is_array($filters)) {
            return [];
        }

        return collect($filters)
            ->mapWithKeys(function (mixed $value, mixed $key): array {
                $handle = trim((string) $key);
                $normalized = $this->normalizeList($value);

                return $handle !== '' && $normalized !== []
                    ? [$handle => $normalized]
                    : [];
            })
            ->all();
    }

    /**
     * @return array<int, string>
     */
    protected function normalizeList(mixed $value): array
    {
        if ($value === null || $value === '') {
            return [];
        }

        if (is_array($value)) {
            return collect($value)
                ->flatMap(fn (mixed $item) => is_string($item) ? explode(',', $item) : [$item])
                ->map(fn (mixed $item) => trim((string) $item))
                ->filter()
                ->unique()
                ->values()
                ->all();
        }

        return collect(explode(',', (string) $value))
            ->map(fn (string $item) => trim($item))
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    protected function selectedMinPrice(Request $request): ?int
    {
        $value = $request->query('price_min');

        if ($value === null || $value === '') {
            return null;
        }

        $normalized = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);

        return $normalized === false ? null : (int) $normalized;
    }

    protected function selectedMaxPrice(Request $request): ?int
    {
        $value = $request->query('price_max');

        if ($value === null || $value === '') {
            return null;
        }

        $normalized = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);

        return $normalized === false ? null : (int) $normalized;
    }

    /**
     * @param  array<int, string>  $handles
     */
    protected function applyAvailabilityConstraint(Builder $builder, array $handles): void
    {
        $builder->where(function (Builder $query) use ($handles): void {
            foreach ($handles as $handle) {
                match ($handle) {
                    'in_stock' => $query->orWhere(function (Builder $status): void {
                        $status->where('purchasable', 'always')
                            ->orWhere('stock', '>', 0);
                    }),
                    'backorder' => $query->orWhere(function (Builder $status): void {
                        $status->where('purchasable', '!=', 'always')
                            ->where('stock', '<=', 0)
                            ->where('backorder', '>', 0);
                    }),
                    'out_of_stock' => $query->orWhere(function (Builder $status): void {
                        $status->where('purchasable', '!=', 'always')
                            ->where('stock', '<=', 0)
                            ->where('backorder', '<=', 0);
                    }),
                    default => null,
                };
            }
        });
    }

    protected function perPage(Request $request): int
    {
        $perPage = (int) $request->integer('per_page', 12);

        return min(max($perPage, 1), 48);
    }

    protected function selectedSort(Request $request): string
    {
        $sort = strtolower(trim((string) $request->query('sort', 'recommended')));

        return in_array($sort, ['recommended', 'newest', 'price_asc', 'price_desc'], true)
            ? $sort
            : 'recommended';
    }

    protected function applySorting(Builder $query, Request $request): Builder
    {
        $productTable = $query->getModel()->getTable();
        $sort = $this->selectedSort($request);

        return match ($sort) {
            'newest', 'recommended' => $query
                ->orderByDesc("{$productTable}.id"),
            'price_asc' => $query
                ->orderBy($this->productPriceSubquery(), 'asc')
                ->orderByDesc("{$productTable}.id"),
            'price_desc' => $query
                ->orderBy($this->productPriceSubquery(), 'desc')
                ->orderByDesc("{$productTable}.id"),
            default => $query
                ->orderByDesc("{$productTable}.id"),
        };
    }

    protected function productPriceSubquery()
    {
        $currency = Currency::getDefault();
        $variantTable = (new ProductVariant)->getTable();
        $priceTable = config('lunar.database.table_prefix', 'lunar_').'prices';
        $productTable = (new Product)->getTable();

        return DB::table($variantTable)
            ->join($priceTable, function ($join) use ($priceTable, $variantTable): void {
                $join->on("{$priceTable}.priceable_id", '=', "{$variantTable}.id")
                    ->where("{$priceTable}.priceable_type", '=', (new ProductVariant)->getMorphClass())
                    ->whereNull("{$priceTable}.customer_group_id")
                    ->where("{$priceTable}.min_quantity", '=', 1);
            })
            ->whereColumn("{$variantTable}.product_id", "{$productTable}.id")
            ->when($currency, fn ($builder) => $builder->where("{$priceTable}.currency_id", $currency->id))
            ->selectRaw("MIN({$priceTable}.price)");
    }
}
