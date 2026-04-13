<?php

namespace App\Support\Legacy;

use App\Models\FilterGroup;
use App\Models\FilterValue;
use App\Support\ShopDock\SyncCatalogAttributes;
use App\Support\ShopDock\SyncFilterDefaults;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Lunar\FieldTypes\Text;
use Lunar\FieldTypes\TranslatedText;
use Lunar\Models\Attribute;
use Lunar\Models\AttributeGroup;
use Lunar\Models\Brand;
use Lunar\Models\Collection as LunarCollection;
use Lunar\Models\CollectionGroup;
use Lunar\Models\Currency;
use Lunar\Models\Language;
use Lunar\Models\Product;
use Lunar\Models\ProductOption;
use Lunar\Models\ProductOptionValue;
use Lunar\Models\ProductType;
use Lunar\Models\ProductVariant;
use Lunar\Models\Tag;
use Lunar\Models\TaxClass;
use RuntimeException;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class LkkosmetikaCatalogImporter
{
    private const LEGACY_VARIANT_OPTION_HANDLE = 'legacy-variant';

    private const DEFAULT_STOCK = 10;

    /**
     * @return array{brands:int,collections:int,products:int,variants:int,tagged_products:int,media:int,missing_media:int,filter_groups:int,filter_values:int,fresh:bool}
     */
    public function import(bool $fresh = false): array
    {
        $this->assertStagingDataExists();

        if ($fresh) {
            $this->freshCatalog();
        }

        $language = Language::getDefault();
        $currency = Currency::getDefault();
        $productType = ProductType::query()->first();
        $collectionGroup = CollectionGroup::query()->first();
        $taxClass = TaxClass::query()->where('default', true)->first() ?: TaxClass::query()->first();

        if (! $language || ! $currency || ! $productType || ! $collectionGroup || ! $taxClass) {
            throw new RuntimeException('Lunar defaults are incomplete. Run shopdock:sync-defaults and verify the install.');
        }

        $this->ensureCatalogAttributes($productType);

        $brandMap = $this->syncBrands($language);
        $collectionMap = $this->syncCollections($language, $collectionGroup, $brandMap);
        $defaultFilters = app(SyncFilterDefaults::class)->handle();
        $usageFilterSummary = $this->syncUsageFilters(
            $defaultFilters['groups']['oblast-pouziti'] ?? null,
            $defaultFilters['values']['oblast-pouziti'] ?? []
        );
        $productSummary = $this->syncProducts(
            language: $language,
            currency: $currency,
            productType: $productType,
            taxClass: $taxClass,
            brandMap: $brandMap,
            collectionMap: $collectionMap,
            usageFilterValueMap: $usageFilterSummary['values'],
        );

        return [
            'brands' => count($brandMap),
            'collections' => count($collectionMap),
            'products' => $productSummary['products'],
            'variants' => $productSummary['variants'],
            'tagged_products' => $productSummary['tagged_products'],
            'media' => $productSummary['media'],
            'missing_media' => $productSummary['missing_media'],
            'filter_groups' => $defaultFilters['groups_count'],
            'filter_values' => $defaultFilters['values_count'],
            'fresh' => $fresh,
        ];
    }

    private function assertStagingDataExists(): void
    {
        if (! Schema::hasTable('legacy_products') || ! DB::table('legacy_products')->count()) {
            throw new RuntimeException('No staged legacy products found. Run php artisan legacy:stage-lkkosmetika first.');
        }
    }

    private function freshCatalog(): void
    {
        $prefix = config('lunar.database.table_prefix', 'lunar_');

        Schema::disableForeignKeyConstraints();

        foreach ([
            'media',
            "{$prefix}product_option_value_product_variant",
            "{$prefix}product_product_option",
            "{$prefix}collection_product",
            "{$prefix}brand_collection",
            "{$prefix}taggables",
            "{$prefix}customer_group_product",
            "{$prefix}collection_customer_group",
            "{$prefix}channelables",
            "{$prefix}media_product_variant",
            "{$prefix}prices",
            "{$prefix}product_option_values",
            "{$prefix}product_options",
            "{$prefix}product_variants",
            "{$prefix}products",
            "{$prefix}collections",
            "{$prefix}brands",
            "{$prefix}tags",
            "{$prefix}urls",
        ] as $table) {
            if (Schema::hasTable($table)) {
                DB::table($table)->truncate();
            }
        }

        Schema::enableForeignKeyConstraints();
    }

    private function ensureCatalogAttributes(ProductType $productType): void
    {
        app(SyncCatalogAttributes::class)->handle();
    }

    /**
     * @return array<int, Brand>
     */
    private function syncBrands(Language $language): array
    {
        $map = [];

        $legacyBrands = DB::table('legacy_brands')
            ->select(['id', 'legacy_id', 'name'])
            ->orderBy('id')
            ->get();

        foreach ($legacyBrands as $legacyBrand) {
            $brand = Brand::query()
                ->whereHas('defaultUrl', function ($query) use ($legacyBrand, $language): void {
                    $query
                        ->where('language_id', $language->id)
                        ->where('slug', $legacyBrand->legacy_id);
                })
                ->first();

            if (! $brand) {
                $brand = Brand::query()->where('name', $legacyBrand->name)->first();
            }

            if (! $brand) {
                $brand = Brand::query()->create([
                    'name' => $legacyBrand->name,
                ]);
            } else {
                $brand->forceFill([
                    'name' => $legacyBrand->name,
                ])->save();
            }

            $this->syncUrl($brand, $language, $legacyBrand->legacy_id);
            $map[(int) $legacyBrand->id] = $brand;
        }

        return $map;
    }

    /**
     * @param  array<int, Brand>  $brandMap
     * @return array<int, LunarCollection>
     */
    private function syncCollections(Language $language, CollectionGroup $collectionGroup, array $brandMap): array
    {
        $map = [];

        $legacyCategories = DB::table('legacy_categories')
            ->select(['id', 'legacy_id', 'brand_id', 'name', 'description_html'])
            ->orderBy('id')
            ->get();

        foreach ($legacyCategories as $legacyCategory) {
            $collection = LunarCollection::query()
                ->whereHas('defaultUrl', function ($query) use ($legacyCategory, $language): void {
                    $query
                        ->where('language_id', $language->id)
                        ->where('slug', $legacyCategory->legacy_id);
                })
                ->first();

            $payload = [
                'collection_group_id' => $collectionGroup->id,
                'parent_id' => null,
                'type' => 'static',
                'sort' => 'custom',
                'attribute_data' => $this->buildCollectionAttributeData(
                    name: $legacyCategory->name,
                    descriptionHtml: $legacyCategory->description_html,
                    locale: $language->code,
                ),
            ];

            if (! $collection) {
                $collection = LunarCollection::query()->create($payload);
            } else {
                $collection->forceFill($payload)->save();
            }

            $this->syncUrl($collection, $language, $legacyCategory->legacy_id);

            if ($legacyCategory->brand_id && isset($brandMap[(int) $legacyCategory->brand_id])) {
                $collection->brands()->syncWithoutDetaching([$brandMap[(int) $legacyCategory->brand_id]->id]);
            }

            $map[(int) $legacyCategory->id] = $collection;
        }

        return $map;
    }

    /**
     * @param  array<int, Brand>  $brandMap
     * @param  array<int, LunarCollection>  $collectionMap
     * @param  array<int, FilterValue>  $usageFilterValueMap
     * @return array{products:int,variants:int,tagged_products:int,media:int,missing_media:int}
     */
    private function syncProducts(
        Language $language,
        Currency $currency,
        ProductType $productType,
        TaxClass $taxClass,
        array $brandMap,
        array $collectionMap,
        array $usageFilterValueMap,
    ): array {
        $legacyProducts = DB::table('legacy_products')
            ->select([
                'id',
                'legacy_slug',
                'title',
                'brand_id',
                'description_short_html',
                'description_html',
                'base_price',
                'stock_status',
                'is_published',
            ])
            ->orderBy('id')
            ->get();

        $variantRows = DB::table('legacy_product_variants')
            ->select(['legacy_product_id', 'position', 'title', 'price', 'stock_status'])
            ->orderBy('position')
            ->get()
            ->groupBy('legacy_product_id');

        $categoryRows = DB::table('legacy_product_categories')
            ->select(['legacy_product_id', 'legacy_category_id'])
            ->get()
            ->groupBy('legacy_product_id');

        $usageRows = DB::table('legacy_product_usages as usage_link')
            ->join('legacy_usages as usage', 'usage.id', '=', 'usage_link.legacy_usage_id')
            ->select(['usage_link.legacy_product_id', 'usage_link.legacy_usage_id', 'usage.name'])
            ->orderBy('usage.name')
            ->get()
            ->groupBy('legacy_product_id');

        $specRows = DB::table('legacy_product_specifications')
            ->select(['legacy_product_id', 'position', 'attribute', 'value'])
            ->orderBy('position')
            ->get()
            ->groupBy('legacy_product_id');

        $mediaRows = DB::table('legacy_product_media')
            ->select(['legacy_product_id', 'kind', 'position', 'path'])
            ->orderBy('position')
            ->get()
            ->groupBy('legacy_product_id');

        $summary = [
            'products' => 0,
            'variants' => 0,
            'tagged_products' => 0,
            'media' => 0,
            'missing_media' => 0,
        ];

        foreach ($legacyProducts as $legacyProduct) {
            $product = Product::query()
                ->whereHas('defaultUrl', function ($query) use ($legacyProduct, $language): void {
                    $query
                        ->where('language_id', $language->id)
                        ->where('slug', $legacyProduct->legacy_slug);
                })
                ->first();

            $payload = [
                'product_type_id' => $productType->id,
                'status' => $legacyProduct->is_published ? 'published' : 'draft',
                'brand_id' => $legacyProduct->brand_id ? ($brandMap[(int) $legacyProduct->brand_id]->id ?? null) : null,
                'attribute_data' => $this->buildProductAttributeData(
                    title: $legacyProduct->title,
                    descriptionHtml: $legacyProduct->description_html,
                    shortDescriptionHtml: $legacyProduct->description_short_html,
                    specifications: $specRows->get($legacyProduct->id, collect()),
                    locale: $language->code,
                ),
            ];

            if (! $product) {
                $product = Product::query()->create($payload);
            } else {
                $product->forceFill($payload)->save();
            }

            $this->syncUrl($product, $language, $legacyProduct->legacy_slug);
            $this->syncProductCollections($product, $categoryRows->get($legacyProduct->id, collect()), $collectionMap);

            $tagged = $this->syncProductTags($product, $usageRows->get($legacyProduct->id, collect()));
            if ($tagged) {
                $summary['tagged_products']++;
            }
            $this->syncProductFilters($product, $usageRows->get($legacyProduct->id, collect()), $usageFilterValueMap);

            $mediaSummary = $this->syncProductMedia(
                product: $product,
                mediaRows: $mediaRows->get($legacyProduct->id, collect()),
            );
            $summary['media'] += $mediaSummary['imported'];
            $summary['missing_media'] += $mediaSummary['missing'];

            $summary['products']++;
            $summary['variants'] += $this->syncProductVariants(
                product: $product,
                legacyProduct: $legacyProduct,
                variantRows: $variantRows->get($legacyProduct->id, collect()),
                taxClass: $taxClass,
                currency: $currency,
                locale: $language->code,
            );
        }

        return $summary;
    }

    /**
     * @param  Collection<int, object>  $categoryRows
     * @param  array<int, LunarCollection>  $collectionMap
     */
    private function syncProductCollections(Product $product, Collection $categoryRows, array $collectionMap): void
    {
        $sync = [];

        foreach ($categoryRows->values() as $index => $row) {
            $collection = $collectionMap[(int) $row->legacy_category_id] ?? null;

            if (! $collection) {
                continue;
            }

            $sync[$collection->id] = [
                'position' => $index + 1,
            ];
        }

        $product->collections()->sync($sync);
    }

    /**
     * @param  Collection<int, object>  $usageRows
     */
    private function syncProductTags(Product $product, Collection $usageRows): bool
    {
        $tagIds = $usageRows
            ->pluck('name')
            ->filter(fn (?string $value) => filled($value))
            ->unique()
            ->values()
            ->map(fn (string $value) => Tag::query()->firstOrCreate(['value' => $value])->id)
            ->all();

        $product->tags()->sync($tagIds);

        return $tagIds !== [];
    }

    /**
     * @param  array<string, FilterValue>  $usageValues
     * @return array{groups:int,count:int,values:array<int, FilterValue>}
     */
    private function syncUsageFilters(?FilterGroup $usageGroup, array $usageValues): array
    {
        if (! $usageGroup) {
            return [
                'groups' => 0,
                'count' => 0,
                'values' => [],
            ];
        }

        $legacyUsages = DB::table('legacy_usages')
            ->select(['id', 'name'])
            ->orderBy('id')
            ->get();

        if ($legacyUsages->isEmpty()) {
            return [
                'groups' => 0,
                'count' => 0,
                'values' => [],
            ];
        }

        $map = [];

        foreach ($legacyUsages as $legacyUsage) {
            $handle = $this->mapLegacyUsageToUsageAreaHandle((string) $legacyUsage->name);

            if (! $handle || ! isset($usageValues[$handle])) {
                continue;
            }

            $map[(int) $legacyUsage->id] = $usageValues[$handle];
        }

        return [
            'groups' => 1,
            'count' => count($usageValues),
            'values' => $map,
        ];
    }

    /**
     * @param  Collection<int, object>  $usageRows
     * @param  array<int, FilterValue>  $usageFilterValueMap
     */
    private function syncProductFilters(Product $product, Collection $usageRows, array $usageFilterValueMap): void
    {
        $filterValueIds = $usageRows
            ->map(fn (object $usageRow) => $usageFilterValueMap[(int) $usageRow->legacy_usage_id]->id ?? null)
            ->filter()
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();

        $product->shopdockFilterValues()->sync($filterValueIds);
    }

    private function mapLegacyUsageToUsageAreaHandle(string $legacyName): ?string
    {
        $normalized = mb_strtolower($legacyName);

        return match (true) {
            str_contains($normalized, 'vlasy') => 'vlasy',
            str_contains($normalized, 'obli') => 'oblicej',
            str_contains($normalized, 'ple') => 'oblicej',
            str_contains($normalized, 'obo') => 'oboci',
            str_contains($normalized, 'rasy') => 'rasy',
            str_contains($normalized, 'ruce') => 'ruce',
            str_contains($normalized, 'telo') => 'telo',
            default => null,
        };
    }

    /**
     * @param  Collection<int, object>  $variantRows
     */
    private function syncProductVariants(
        Product $product,
        object $legacyProduct,
        Collection $variantRows,
        TaxClass $taxClass,
        Currency $currency,
        string $locale,
    ): int {
        $desiredVariants = $this->buildDesiredVariants($legacyProduct, $variantRows);
        $existingVariants = $product->variants()->get()->keyBy('sku');
        $keptVariantIds = [];
        $keptOptionValueIds = [];

        $option = count($desiredVariants) > 1
            ? $this->findOrCreateLegacyVariantOption($product, $locale)
            : null;

        foreach ($desiredVariants as $index => $desiredVariant) {
            $variant = $existingVariants->get($desiredVariant['sku']);

            if (! $variant) {
                $variant = $product->variants()->create([
                    'tax_class_id' => $taxClass->id,
                    'sku' => $desiredVariant['sku'],
                    'unit_quantity' => 1,
                    'min_quantity' => 1,
                    'quantity_increment' => 1,
                    'shippable' => true,
                    'stock' => self::DEFAULT_STOCK,
                    'backorder' => 0,
                    'purchasable' => 'always',
                ]);
            }

            $variant->forceFill([
                'tax_class_id' => $taxClass->id,
                'sku' => $desiredVariant['sku'],
                'unit_quantity' => 1,
                'min_quantity' => 1,
                'quantity_increment' => 1,
                'shippable' => true,
                'stock' => self::DEFAULT_STOCK,
                'backorder' => 0,
                'purchasable' => 'always',
            ])->save();

            $variant->prices()->updateOrCreate(
                [
                    'currency_id' => $currency->id,
                    'customer_group_id' => null,
                    'min_quantity' => 1,
                ],
                [
                    'price' => $desiredVariant['price'],
                    'compare_price' => null,
                ]
            );

            if ($option) {
                $optionValue = ProductOptionValue::query()->updateOrCreate(
                    [
                        'product_option_id' => $option->id,
                        'position' => $index,
                    ],
                    [
                        'name' => [
                            $locale => $desiredVariant['label'],
                        ],
                    ]
                );

                $variant->values()->sync([$optionValue->id]);
                $keptOptionValueIds[] = $optionValue->id;
            } else {
                $variant->values()->sync([]);
            }

            $keptVariantIds[] = $variant->id;
        }

        $product->variants()
            ->whereNotIn('id', $keptVariantIds)
            ->get()
            ->each
            ->forceDelete();

        if ($option) {
            $product->productOptions()->syncWithoutDetaching([
                $option->id => ['position' => 1],
            ]);

            $option->values()
                ->whereNotIn('id', $keptOptionValueIds)
                ->get()
                ->each
                ->delete();
        } else {
            $this->removeLegacyVariantOption($product);
        }

        return count($desiredVariants);
    }

    /**
     * @param  Collection<int, object>  $mediaRows
     * @return array{imported:int,missing:int}
     */
    private function syncProductMedia(Product $product, Collection $mediaRows): array
    {
        $collectionName = config('lunar.media.collection', 'images');
        $desiredPaths = $mediaRows
            ->pluck('path')
            ->filter()
            ->unique()
            ->values()
            ->all();

        $existingMedia = $product->media()
            ->where('collection_name', $collectionName)
            ->get()
            ->keyBy(fn (Media $media) => (string) data_get($media->custom_properties, 'legacy_path'));

        $imported = 0;
        $missing = 0;

        foreach ($mediaRows->unique('path')->values() as $row) {
            $legacyPath = (string) $row->path;
            $customProperties = [
                'name' => $product->translateAttribute('name'),
                'primary' => $row->kind === 'primary',
                'legacy_path' => $legacyPath,
                'legacy_kind' => $row->kind,
            ];

            $media = $existingMedia->get($legacyPath);

            if (! $media) {
                $resolvedPath = $this->resolveLegacyProductImagePath($legacyPath);

                if (! $resolvedPath) {
                    $missing++;
                    continue;
                }

                $media = $product->addMedia($resolvedPath)
                    ->usingFileName(basename($resolvedPath))
                    ->withCustomProperties($customProperties)
                    ->preservingOriginal()
                    ->toMediaCollection($collectionName);

                $imported++;
            }

            $media->custom_properties = $customProperties;
            $media->order_column = (int) $row->position + 1;
            $media->save();
        }

        $product->media()
            ->where('collection_name', $collectionName)
            ->get()
            ->filter(fn (Media $media) => ! in_array((string) data_get($media->custom_properties, 'legacy_path'), $desiredPaths, true))
            ->each
            ->delete();

        return [
            'imported' => $imported,
            'missing' => $missing,
        ];
    }

    /**
     * @param  Collection<int, object>  $variantRows
     * @return array<int, array{sku:string,label:string,price:int}>
     */
    private function buildDesiredVariants(object $legacyProduct, Collection $variantRows): array
    {
        $baseSku = sprintf('LKK-%04d', (int) $legacyProduct->id);
        $basePrice = $this->toMinorUnit($legacyProduct->base_price);

        if ($variantRows->isEmpty()) {
            return [[
                'sku' => $baseSku,
                'label' => $legacyProduct->title,
                'price' => $basePrice,
            ]];
        }

        return $variantRows
            ->values()
            ->map(function (object $variantRow, int $index) use ($baseSku, $basePrice): array {
                return [
                    'sku' => sprintf('%s-%02d', $baseSku, $index + 1),
                    'label' => trim((string) ($variantRow->title ?: sprintf('Varianta %d', $index + 1))),
                    'price' => $variantRow->price !== null
                        ? $this->toMinorUnit($variantRow->price)
                        : $basePrice,
                ];
            })
            ->all();
    }

    private function findOrCreateLegacyVariantOption(Product $product, string $locale): ProductOption
    {
        $option = $product->productOptions()
            ->where('handle', self::LEGACY_VARIANT_OPTION_HANDLE)
            ->first();

        if ($option) {
            $option->forceFill([
                'name' => [
                    $locale => 'Varianta',
                ],
                'label' => [
                    $locale => 'Varianta',
                ],
                'shared' => false,
            ])->save();

            return $option;
        }

        $option = ProductOption::query()->create([
            'name' => [
                $locale => 'Varianta',
            ],
            'label' => [
                $locale => 'Varianta',
            ],
            'handle' => self::LEGACY_VARIANT_OPTION_HANDLE,
            'shared' => false,
        ]);

        $product->productOptions()->attach($option->id, ['position' => 1]);

        return $option;
    }

    private function removeLegacyVariantOption(Product $product): void
    {
        $options = $product->productOptions()
            ->where('handle', self::LEGACY_VARIANT_OPTION_HANDLE)
            ->get();

        foreach ($options as $option) {
            $product->variants()->withTrashed()->get()->each(function (ProductVariant $variant): void {
                $variant->values()->detach();
            });

            $product->productOptions()->detach($option->id);
            $option->values()->delete();
            $option->delete();
        }
    }

    private function syncUrl(Model $model, Language $language, string $slug): void
    {
        $model->urls()
            ->where('language_id', $language->id)
            ->where('slug', '!=', $slug)
            ->delete();

        $model->urls()->updateOrCreate(
            [
                'language_id' => $language->id,
            ],
            [
                'slug' => $slug,
                'default' => true,
            ]
        );

        $model->urls()
            ->where('language_id', '!=', $language->id)
            ->update(['default' => false]);
    }

    private function resolveLegacyProductImagePath(string $legacyPath): ?string
    {
        $root = rtrim((string) env('LEGACY_PRODUCT_IMAGE_ROOT', ''), '/');

        if (! $root) {
            return null;
        }

        $relativePath = str_replace('\\', '/', trim($legacyPath));
        $fileName = basename($relativePath);

        $candidates = [
            "{$root}/{$relativePath}",
            "{$root}/BeatifulBorows/{$fileName}",
            "{$root}/beautiful-brows/{$fileName}",
            "{$root}/Biohearth/{$fileName}",
            "{$root}/Naobay/{$fileName}",
            "{$root}/PhysioNatura/{$fileName}",
        ];

        foreach (array_unique($candidates) as $candidate) {
            if (is_file($candidate)) {
                return $candidate;
            }
        }

        return null;
    }

    private function buildCollectionAttributeData(string $name, ?string $descriptionHtml, string $locale): Collection
    {
        return collect([
            'name' => $this->translatedText($name, $locale),
            'description' => $descriptionHtml ? $this->translatedText($descriptionHtml, $locale) : null,
        ])->filter();
    }

    /**
     * @param  Collection<int, object>  $specifications
     */
    private function buildProductAttributeData(
        string $title,
        ?string $descriptionHtml,
        ?string $shortDescriptionHtml,
        Collection $specifications,
        string $locale,
    ): Collection {
        $data = collect([
            'name' => $this->translatedText($title, $locale),
            'description' => $this->translatedText(
                $descriptionHtml ?: $shortDescriptionHtml ?: '<p></p>',
                $locale,
            ),
        ]);

        if ($shortDescriptionHtml) {
            $data->put('short_description', $this->translatedText($shortDescriptionHtml, $locale));
        }

        $data->put('meta_title', $this->translatedText($title, $locale));

        $metaDescription = $this->buildMetaDescription($shortDescriptionHtml, $descriptionHtml);

        if ($metaDescription !== '') {
            $data->put('meta_description', $this->translatedText($metaDescription, $locale));
        }

        $specificationsHtml = $this->buildSpecificationsHtml($specifications);

        if ($specificationsHtml) {
            $data->put('specifications', $this->translatedText($specificationsHtml, $locale));
        }

        return $data;
    }

    private function buildMetaDescription(?string $shortDescriptionHtml, ?string $descriptionHtml): string
    {
        $source = $shortDescriptionHtml ?: $descriptionHtml ?: '';
        $plain = trim(html_entity_decode(strip_tags($source), ENT_QUOTES | ENT_HTML5, 'UTF-8'));

        if ($plain === '') {
            return '';
        }

        return Str::limit(preg_replace('/\s+/u', ' ', $plain) ?? $plain, 160, '...');
    }

    /**
     * @param  Collection<int, object>  $specifications
     */
    private function buildSpecificationsHtml(Collection $specifications): ?string
    {
        if ($specifications->isEmpty()) {
            return null;
        }

        $rows = $specifications
            ->map(function (object $specification): string {
                $label = e((string) $specification->attribute);
                $value = nl2br(e((string) ($specification->value ?? '')));

                return "<div><strong>{$label}:</strong> {$value}</div>";
            })
            ->implode('');

        return $rows ? "<div>{$rows}</div>" : null;
    }

    private function translatedText(string $value, string $locale): TranslatedText
    {
        return new TranslatedText([
            $locale => new Text($value),
        ]);
    }

    private function toMinorUnit(string|float|int|null $value): int
    {
        if ($value === null || $value === '') {
            return 0;
        }

        return (int) round((float) $value);
    }
}
