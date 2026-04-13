<?php

namespace App\Support\Legacy;

use Carbon\CarbonImmutable;
use Illuminate\Database\Connection;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use RuntimeException;

class LkkosmetikaStager
{
    /**
     * Stage legacy data from the old LKKosmetika schema into normalized legacy_* tables.
     *
     * @return array<string, int>
     */
    public function stage(string $sourceConnection = 'legacy_mysql'): array
    {
        $source = DB::connection($sourceConnection);

        $this->assertSourceTablesExist($source);
        $this->truncateStageTables();

        return DB::transaction(function () use ($source) {
            $config = $this->decodeJson(
                raw: $source->table('config')->value('data'),
                label: 'config.data',
            );

            $brandRows = $this->stageBrands($config);
            $brandMap = DB::table('legacy_brands')->pluck('id', 'legacy_id')->all();

            $categoryRows = $this->stageCategories($config, $brandMap);
            $categoryMap = DB::table('legacy_categories')->pluck('id', 'legacy_id')->all();

            $usageRows = $this->stageUsages($config);
            $usageMap = DB::table('legacy_usages')->pluck('id', 'legacy_id')->all();

            $settingsRows = $this->stageSettings($config);
            $shippingRows = $this->stageShippingOptions($config);
            $paymentRows = $this->stagePaymentOptions($config);
            $documentRows = $this->stageDocuments($source);

            $productStats = $this->stageProducts(
                source: $source,
                brandMap: $brandMap,
                categoryMap: $categoryMap,
                usageMap: $usageMap,
            );

            return [
                'brands' => $brandRows,
                'categories' => $categoryRows,
                'usages' => $usageRows,
                'documents' => $documentRows,
                'settings' => $settingsRows,
                'shipping_options' => $shippingRows,
                'payment_options' => $paymentRows,
                'source_product_rows' => $productStats['source_product_rows'],
                'products' => $productStats['products'],
                'duplicate_product_rows' => $productStats['duplicate_product_rows'],
                'variants' => $productStats['variants'],
                'media' => $productStats['media'],
                'specifications' => $productStats['specifications'],
            ];
        });
    }

    protected function assertSourceTablesExist(Connection $source): void
    {
        foreach (['config', 'docs', 'product'] as $table) {
            if (! $source->getSchemaBuilder()->hasTable($table)) {
                throw new RuntimeException(sprintf(
                    'Legacy connection "%s" is missing table "%s".',
                    $source->getName(),
                    $table,
                ));
            }
        }
    }

    protected function truncateStageTables(): void
    {
        Schema::disableForeignKeyConstraints();

        foreach ([
            'legacy_product_usages',
            'legacy_product_categories',
            'legacy_product_specifications',
            'legacy_product_media',
            'legacy_product_variants',
            'legacy_products',
            'legacy_payment_options',
            'legacy_shipping_options',
            'legacy_settings',
            'legacy_documents',
            'legacy_categories',
            'legacy_usages',
            'legacy_brands',
        ] as $table) {
            DB::table($table)->truncate();
        }

        Schema::enableForeignKeyConstraints();
    }

    /**
     * @param  array<string, mixed>  $config
     */
    protected function stageBrands(array $config): int
    {
        $now = now();

        $rows = collect($config['manufacturers'] ?? [])
            ->map(fn (mixed $brand) => $this->normalizeTerm($brand))
            ->filter()
            ->map(function (array $brand) use ($now) {
                return [
                    'legacy_id' => $brand['legacy_id'],
                    'name' => $brand['name'],
                    'source_payload' => $this->encodeJson($brand['source_payload']),
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            })
            ->values()
            ->all();

        if ($rows !== []) {
            DB::table('legacy_brands')->upsert(
                $rows,
                ['legacy_id'],
                ['name', 'source_payload', 'updated_at'],
            );
        }

        return count($rows);
    }

    /**
     * @param  array<string, mixed>  $config
     * @param  array<string, int>  $brandMap
     */
    protected function stageCategories(array $config, array &$brandMap): int
    {
        $now = now();

        $rows = collect($config['categories'] ?? [])
            ->map(function (mixed $category) use (&$brandMap) {
                if (! is_array($category)) {
                    return null;
                }

                $legacyId = $this->normalizeLegacyId($category['id'] ?? null);

                if (! $legacyId) {
                    return null;
                }

                $brandLegacyId = $this->normalizeLegacyId($category['manufacturer'] ?? null);
                $brandId = $brandLegacyId ? $this->ensureBrandExists($brandLegacyId, $brandMap) : null;

                return [
                    'legacy_id' => $legacyId,
                    'brand_id' => $brandId,
                    'name' => $this->normalizeString($category['title'] ?? null) ?? $this->humanizeLegacyId($legacyId),
                    'description_html' => $this->normalizeLongText($category['description'] ?? null),
                    'source_payload' => $category,
                ];
            })
            ->filter()
            ->map(function (array $category) use ($now) {
                return [
                    'legacy_id' => $category['legacy_id'],
                    'brand_id' => $category['brand_id'],
                    'name' => $category['name'],
                    'description_html' => $category['description_html'],
                    'source_payload' => $this->encodeJson($category['source_payload']),
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            })
            ->values()
            ->all();

        if ($rows !== []) {
            DB::table('legacy_categories')->upsert(
                $rows,
                ['legacy_id'],
                ['brand_id', 'name', 'description_html', 'source_payload', 'updated_at'],
            );
        }

        return count($rows);
    }

    /**
     * @param  array<string, mixed>  $config
     */
    protected function stageUsages(array $config): int
    {
        $now = now();

        $rows = collect($config['usages'] ?? [])
            ->map(fn (mixed $usage) => $this->normalizeTerm($usage))
            ->filter()
            ->map(function (array $usage) use ($now) {
                return [
                    'legacy_id' => $usage['legacy_id'],
                    'name' => $usage['name'],
                    'source_payload' => $this->encodeJson($usage['source_payload']),
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            })
            ->values()
            ->all();

        if ($rows !== []) {
            DB::table('legacy_usages')->upsert(
                $rows,
                ['legacy_id'],
                ['name', 'source_payload', 'updated_at'],
            );
        }

        return count($rows);
    }

    /**
     * @param  array<string, mixed>  $config
     */
    protected function stageSettings(array $config): int
    {
        $now = now();
        $settings = collect($config)
            ->except(['categories', 'manufacturers', 'usages', 'shippingOptions', 'paymentOptions'])
            ->map(function (mixed $value, string $key) use ($now) {
                $type = match (true) {
                    is_bool($value) => 'boolean',
                    is_int($value), is_float($value) => 'number',
                    is_array($value) => 'json',
                    default => 'text',
                };

                return [
                    'key' => $key,
                    'value_type' => $type,
                    'value_text' => is_array($value) ? null : $this->normalizeScalarValue($value),
                    'value_json' => is_array($value) ? $this->encodeJson($value) : null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            })
            ->values()
            ->all();

        if ($settings !== []) {
            DB::table('legacy_settings')->upsert(
                $settings,
                ['key'],
                ['value_type', 'value_text', 'value_json', 'updated_at'],
            );
        }

        return count($settings);
    }

    /**
     * @param  array<string, mixed>  $config
     */
    protected function stageShippingOptions(array $config): int
    {
        $now = now();

        $rows = collect($config['shippingOptions'] ?? [])
            ->map(fn (mixed $option) => $this->normalizeOption($option))
            ->filter()
            ->map(function (array $option) use ($now) {
                return [
                    'legacy_id' => $option['legacy_id'],
                    'name' => $option['name'],
                    'price' => $option['price'],
                    'allowed' => $option['allowed'],
                    'hint' => $option['hint'],
                    'source_payload' => $this->encodeJson($option['source_payload']),
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            })
            ->values()
            ->all();

        if ($rows !== []) {
            DB::table('legacy_shipping_options')->upsert(
                $rows,
                ['legacy_id'],
                ['name', 'price', 'allowed', 'hint', 'source_payload', 'updated_at'],
            );
        }

        return count($rows);
    }

    /**
     * @param  array<string, mixed>  $config
     */
    protected function stagePaymentOptions(array $config): int
    {
        $now = now();

        $rows = collect($config['paymentOptions'] ?? [])
            ->map(fn (mixed $option) => $this->normalizeOption($option))
            ->filter()
            ->map(function (array $option) use ($now) {
                return [
                    'legacy_id' => $option['legacy_id'],
                    'name' => $option['name'],
                    'price' => $option['price'],
                    'allowed' => $option['allowed'],
                    'hint' => $option['hint'],
                    'source_payload' => $this->encodeJson($option['source_payload']),
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            })
            ->values()
            ->all();

        if ($rows !== []) {
            DB::table('legacy_payment_options')->upsert(
                $rows,
                ['legacy_id'],
                ['name', 'price', 'allowed', 'hint', 'source_payload', 'updated_at'],
            );
        }

        return count($rows);
    }

    protected function stageDocuments(Connection $source): int
    {
        $docsRow = $source->table('docs')->first();

        if (! $docsRow) {
            return 0;
        }

        $now = now();
        $rows = [
            [
                'key' => 'conditions',
                'title' => 'Obchodní podmínky',
                'content_html' => $this->normalizeDocumentContent('conditions', $docsRow->conditions ?? null),
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'key' => 'gdpr',
                'title' => 'GDPR',
                'content_html' => $this->normalizeDocumentContent('gdpr', $docsRow->GDPR ?? null),
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ];

        DB::table('legacy_documents')->upsert(
            $rows,
            ['key'],
            ['title', 'content_html', 'updated_at'],
        );

        return count($rows);
    }

    /**
     * @param  array<string, int>  $brandMap
     * @param  array<string, int>  $categoryMap
     * @param  array<string, int>  $usageMap
     * @return array<string, int>
     */
    protected function stageProducts(Connection $source, array &$brandMap, array &$categoryMap, array &$usageMap): array
    {
        $sourceRows = $source
            ->table('product')
            ->select(['id', 'data'])
            ->orderBy('id')
            ->get();

        $dedupedProducts = $this->dedupeProducts($sourceRows);

        $stats = [
            'source_product_rows' => $sourceRows->count(),
            'duplicate_product_rows' => $sourceRows->count() - count($dedupedProducts),
            'products' => 0,
            'variants' => 0,
            'media' => 0,
            'specifications' => 0,
        ];

        foreach ($dedupedProducts as $product) {
            $brandLegacyId = $this->normalizeLegacyId($product['payload']['manufacturer'] ?? null);
            $brandId = $brandLegacyId ? $this->ensureBrandExists($brandLegacyId, $brandMap) : null;

            $productId = DB::table('legacy_products')->insertGetId([
                'source_row_id' => $product['source_row_id'],
                'source_row_ids' => $this->encodeJson($product['source_row_ids']),
                'duplicate_count' => count($product['source_row_ids']),
                'legacy_slug' => $product['slug'],
                'title' => $this->normalizeString($product['payload']['title'] ?? null) ?? $this->humanizeLegacyId($product['slug']),
                'brand_id' => $brandId,
                'description_short_html' => $this->normalizeLongText($product['payload']['descriptionShort'] ?? null),
                'description_html' => $this->normalizeLongText($product['payload']['description'] ?? null),
                'base_price' => $this->normalizeMoney($product['payload']['price'] ?? null),
                'stock_status' => $this->normalizeString($product['payload']['stockStatus'] ?? null),
                'is_published' => $this->toBool($product['payload']['published'] ?? false),
                'source_created_at' => $this->normalizeTimestamp($product['payload']['created'] ?? null),
                'primary_image_path' => $this->extractImagePath($product['payload']['image'] ?? null),
                'source_payload' => $this->encodeJson($product['payload']),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $stats['products']++;

            $stats['media'] += $this->stageProductMedia($productId, $product['payload']);
            $stats['variants'] += $this->stageProductVariants($productId, $product['payload']);
            $stats['specifications'] += $this->stageProductSpecifications($productId, $product['payload']);

            $this->attachCategories($productId, $product['payload'], $categoryMap);
            $this->attachUsages($productId, $product['payload'], $usageMap);
        }

        return $stats;
    }

    /**
     * @param  Collection<int, object>  $sourceRows
     * @return array<int, array{slug:string, source_row_id:int, source_row_ids:array<int, int>, payload:array<string, mixed>}>
     */
    protected function dedupeProducts(Collection $sourceRows): array
    {
        $deduped = [];

        foreach ($sourceRows as $row) {
            $payload = $this->decodeJson($row->data, sprintf('product.data row %d', $row->id));
            $slug = $this->normalizeLegacyId($payload['id'] ?? null);

            if (! $slug) {
                throw new RuntimeException(sprintf('Product row %d is missing a usable slug.', $row->id));
            }

            if (! isset($deduped[$slug])) {
                $deduped[$slug] = [
                    'slug' => $slug,
                    'source_row_id' => (int) $row->id,
                    'source_row_ids' => [(int) $row->id],
                    'payload' => $payload,
                ];

                continue;
            }

            $deduped[$slug]['source_row_ids'][] = (int) $row->id;

            if ((int) $row->id >= $deduped[$slug]['source_row_id']) {
                $deduped[$slug]['source_row_id'] = (int) $row->id;
                $deduped[$slug]['payload'] = $payload;
            }
        }

        return array_values($deduped);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    protected function stageProductMedia(int $productId, array $payload): int
    {
        $rows = [];
        $now = now();

        $primaryImage = $this->normalizeImage($payload['image'] ?? null);

        if ($primaryImage) {
            $rows[] = [
                'legacy_product_id' => $productId,
                'kind' => 'primary',
                'position' => 0,
                'path' => $primaryImage['path'],
                'status' => $primaryImage['status'],
                'saved_on_server' => $primaryImage['saved_on_server'],
                'source_payload' => $this->encodeJson($primaryImage['source_payload']),
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        foreach (array_values($this->normalizeArray($payload['additionalImages'] ?? [])) as $index => $image) {
            $normalizedImage = $this->normalizeImage($image);

            if (! $normalizedImage) {
                continue;
            }

            $rows[] = [
                'legacy_product_id' => $productId,
                'kind' => 'gallery',
                'position' => $index + 1,
                'path' => $normalizedImage['path'],
                'status' => $normalizedImage['status'],
                'saved_on_server' => $normalizedImage['saved_on_server'],
                'source_payload' => $this->encodeJson($normalizedImage['source_payload']),
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        if ($rows !== []) {
            DB::table('legacy_product_media')->insert($rows);
        }

        return count($rows);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    protected function stageProductVariants(int $productId, array $payload): int
    {
        $variants = array_values($this->normalizeArray($payload['variants'] ?? []));

        if ($variants === []) {
            return 0;
        }

        $now = now();
        $rows = [];

        foreach ($variants as $index => $variant) {
            if (! is_array($variant)) {
                continue;
            }

            $rows[] = [
                'legacy_product_id' => $productId,
                'position' => $index,
                'title' => $this->normalizeString($variant['title'] ?? null),
                'price' => $this->normalizeMoney($variant['price'] ?? null),
                'stock_status' => $this->normalizeString($variant['stockStatus'] ?? null),
                'source_payload' => $this->encodeJson($variant),
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        if ($rows !== []) {
            DB::table('legacy_product_variants')->insert($rows);
        }

        return count($rows);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    protected function stageProductSpecifications(int $productId, array $payload): int
    {
        $specifications = array_values($this->normalizeArray($payload['specifications'] ?? []));

        if ($specifications === []) {
            return 0;
        }

        $now = now();
        $rows = [];

        foreach ($specifications as $index => $specification) {
            if (! is_array($specification)) {
                continue;
            }

            $rows[] = [
                'legacy_product_id' => $productId,
                'position' => $index,
                'attribute' => $this->normalizeString($specification['title'] ?? null) ?? 'attribute',
                'value' => $this->normalizeLongText($specification['value'] ?? null),
                'source_payload' => $this->encodeJson($specification),
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        if ($rows !== []) {
            DB::table('legacy_product_specifications')->insert($rows);
        }

        return count($rows);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @param  array<string, int>  $categoryMap
     */
    protected function attachCategories(int $productId, array $payload, array &$categoryMap): void
    {
        $categoryIds = collect($this->normalizeArray($payload['categories'] ?? []))
            ->filter(fn (mixed $value) => $this->normalizeLegacyId($value) !== null)
            ->map(fn (mixed $value) => $this->normalizeLegacyId($value))
            ->unique()
            ->values()
            ->all();

        $rows = [];
        $now = now();

        foreach ($categoryIds as $legacyCategoryId) {
            $categoryId = $this->ensureCategoryExists($legacyCategoryId, $categoryMap);

            $rows[] = [
                'legacy_product_id' => $productId,
                'legacy_category_id' => $categoryId,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        if ($rows !== []) {
            DB::table('legacy_product_categories')->insert($rows);
        }
    }

    /**
     * @param  array<string, mixed>  $payload
     * @param  array<string, int>  $usageMap
     */
    protected function attachUsages(int $productId, array $payload, array &$usageMap): void
    {
        $usageIds = collect($this->normalizeArray($payload['usages'] ?? []))
            ->filter(fn (mixed $value) => $this->normalizeLegacyId($value) !== null)
            ->map(fn (mixed $value) => $this->normalizeLegacyId($value))
            ->unique()
            ->values()
            ->all();

        $rows = [];
        $now = now();

        foreach ($usageIds as $legacyUsageId) {
            $usageId = $this->ensureUsageExists($legacyUsageId, $usageMap);

            $rows[] = [
                'legacy_product_id' => $productId,
                'legacy_usage_id' => $usageId,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        if ($rows !== []) {
            DB::table('legacy_product_usages')->insert($rows);
        }
    }

    /**
     * @param  array<string, int>  $brandMap
     */
    protected function ensureBrandExists(string $legacyId, array &$brandMap): int
    {
        if (isset($brandMap[$legacyId])) {
            return (int) $brandMap[$legacyId];
        }

        $now = now();

        DB::table('legacy_brands')->insert([
            'legacy_id' => $legacyId,
            'name' => $this->humanizeLegacyId($legacyId),
            'source_payload' => null,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return $brandMap[$legacyId] = (int) DB::table('legacy_brands')
            ->where('legacy_id', $legacyId)
            ->value('id');
    }

    /**
     * @param  array<string, int>  $categoryMap
     */
    protected function ensureCategoryExists(string $legacyId, array &$categoryMap): int
    {
        if (isset($categoryMap[$legacyId])) {
            return (int) $categoryMap[$legacyId];
        }

        $now = now();

        DB::table('legacy_categories')->insert([
            'legacy_id' => $legacyId,
            'brand_id' => null,
            'name' => $this->humanizeLegacyId($legacyId),
            'description_html' => null,
            'source_payload' => null,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return $categoryMap[$legacyId] = (int) DB::table('legacy_categories')
            ->where('legacy_id', $legacyId)
            ->value('id');
    }

    /**
     * @param  array<string, int>  $usageMap
     */
    protected function ensureUsageExists(string $legacyId, array &$usageMap): int
    {
        if (isset($usageMap[$legacyId])) {
            return (int) $usageMap[$legacyId];
        }

        $now = now();

        DB::table('legacy_usages')->insert([
            'legacy_id' => $legacyId,
            'name' => $this->humanizeLegacyId($legacyId),
            'source_payload' => null,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return $usageMap[$legacyId] = (int) DB::table('legacy_usages')
            ->where('legacy_id', $legacyId)
            ->value('id');
    }

    /**
     * @return array{legacy_id:string,name:string,source_payload:array<string,mixed>}|null
     */
    protected function normalizeTerm(mixed $term): ?array
    {
        if (! is_array($term)) {
            return null;
        }

        $legacyId = $this->normalizeLegacyId($term['id'] ?? null);

        if (! $legacyId) {
            return null;
        }

        return [
            'legacy_id' => $legacyId,
            'name' => $this->normalizeString($term['title'] ?? null) ?? $this->humanizeLegacyId($legacyId),
            'source_payload' => $term,
        ];
    }

    /**
     * @return array{legacy_id:string,name:string,price:string,allowed:bool,hint:?string,source_payload:array<string,mixed>}|null
     */
    protected function normalizeOption(mixed $option): ?array
    {
        if (! is_array($option)) {
            return null;
        }

        $legacyId = $this->normalizeLegacyId($option['id'] ?? null);

        if (! $legacyId) {
            return null;
        }

        return [
            'legacy_id' => $legacyId,
            'name' => $this->normalizeString($option['title'] ?? null) ?? $this->humanizeLegacyId($legacyId),
            'price' => $this->normalizeMoney($option['price'] ?? null) ?? '0.00',
            'allowed' => $this->toBool($option['allowed'] ?? false),
            'hint' => $this->normalizeLongText($option['hint'] ?? null),
            'source_payload' => $option,
        ];
    }

    /**
     * @return array{path:string,status:?string,saved_on_server:?bool,source_payload:array<string,mixed>}|null
     */
    protected function normalizeImage(mixed $image): ?array
    {
        if (is_string($image)) {
            $path = $this->normalizeString($image);

            return $path ? [
                'path' => $path,
                'status' => null,
                'saved_on_server' => null,
                'source_payload' => ['src' => $path],
            ] : null;
        }

        if (! is_array($image)) {
            return null;
        }

        $path = $this->normalizeString($image['src'] ?? null);

        if (! $path) {
            return null;
        }

        return [
            'path' => $path,
            'status' => $this->normalizeString($image['status'] ?? null),
            'saved_on_server' => array_key_exists('savedOnServer', $image)
                ? $this->toNullableBool($image['savedOnServer'])
                : null,
            'source_payload' => $image,
        ];
    }

    protected function extractImagePath(mixed $image): ?string
    {
        return $this->normalizeImage($image)['path'] ?? null;
    }

    /**
     * @return array<string, mixed>
     */
    protected function decodeJson(mixed $raw, string $label): array
    {
        if (! is_string($raw) || trim($raw) === '') {
            throw new RuntimeException(sprintf('Missing JSON payload for %s.', $label));
        }

        try {
            $decoded = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException $e) {
            throw new RuntimeException(sprintf('Invalid JSON payload for %s: %s', $label, $e->getMessage()), 0, $e);
        }

        if (! is_array($decoded)) {
            throw new RuntimeException(sprintf('JSON payload for %s did not decode to an object.', $label));
        }

        return $decoded;
    }

    /**
     * @param  array<mixed>|null  $payload
     */
    protected function encodeJson(?array $payload): ?string
    {
        if ($payload === null) {
            return null;
        }

        try {
            return json_encode($payload, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        } catch (\JsonException $e) {
            throw new RuntimeException('Unable to encode staging payload to JSON.', 0, $e);
        }
    }

    protected function normalizeLegacyId(mixed $value): ?string
    {
        $normalized = $this->normalizeString($value);

        return $normalized === null ? null : Str::lower($normalized);
    }

    protected function normalizeString(mixed $value): ?string
    {
        if (! is_scalar($value)) {
            return null;
        }

        $normalized = trim((string) $value);

        return $normalized === '' ? null : $normalized;
    }

    protected function normalizeLongText(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $normalized = trim((string) $value);

        return $normalized === '' ? null : $normalized;
    }

    protected function normalizeDocumentContent(string $key, mixed $value): ?string
    {
        $normalized = $this->normalizeLongText($value);

        if ($normalized === null || $key !== 'gdpr') {
            return $normalized;
        }

        return strtr($normalized, [
            'Firma / n&aacute;zev: Česk&aacute; Běl&aacute; 221' => 'Firma / n&aacute;zev: Lucie Kováříková',
            'Firma / název: Česká Bělá 221' => 'Firma / název: Lucie Kováříková',
            'Zastoupen&yacute;: Česk&aacute; Běl&aacute; 221' => 'Zastoupen&yacute;: Lucie Kováříková',
            'Zastoupený: Česká Bělá 221' => 'Zastoupený: Lucie Kováříková',
        ]);
    }

    protected function normalizeScalarValue(mixed $value): ?string
    {
        return match (true) {
            $value === null => null,
            is_bool($value) => $value ? '1' : '0',
            is_scalar($value) => trim((string) $value),
            default => null,
        };
    }

    protected function normalizeMoney(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (is_string($value)) {
            $value = str_replace(',', '.', trim($value));
        }

        if (! is_numeric($value)) {
            return null;
        }

        return number_format((float) $value, 2, '.', '');
    }

    /**
     * @return array<int, mixed>
     */
    protected function normalizeArray(mixed $value): array
    {
        return is_array($value) ? $value : [];
    }

    protected function normalizeTimestamp(mixed $value): ?CarbonImmutable
    {
        $normalized = $this->normalizeString($value);

        if (! $normalized) {
            return null;
        }

        try {
            return CarbonImmutable::parse($normalized);
        } catch (\Throwable) {
            return null;
        }
    }

    protected function toBool(mixed $value): bool
    {
        return filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) ?? false;
    }

    protected function toNullableBool(mixed $value): ?bool
    {
        return filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
    }

    protected function humanizeLegacyId(string $legacyId): string
    {
        return (string) Str::of($legacyId)
            ->replace(['-', '_'], ' ')
            ->squish()
            ->title();
    }
}
