<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\BuildsCatalogFacets;
use App\Http\Controllers\Controller;
use App\Http\Resources\Storefront\ProductDetailResource;
use App\Http\Resources\Storefront\ProductListResource;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Lunar\Models\Channel;
use Lunar\Models\Currency;
use Lunar\Models\CustomerGroup;
use Lunar\Models\Language;
use Lunar\Models\Product;
use Lunar\Models\ProductVariant;

class ProductController extends Controller
{
    use BuildsCatalogFacets;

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
