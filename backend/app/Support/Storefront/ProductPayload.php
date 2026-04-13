<?php

namespace App\Support\Storefront;

use App\Models\Badge;
use App\Models\FilterGroup;
use App\Models\FilterValue;
use Illuminate\Support\Str;
use Lunar\Exceptions\MissingCurrencyPriceException;
use Lunar\Models\Collection as LunarCollection;
use Lunar\Models\Currency;
use Lunar\Models\Product;
use Lunar\Models\ProductVariant;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class ProductPayload
{
    /**
     * @return array<string, mixed>
     */
    public static function summary(Product $product): array
    {
        $primaryVariant = self::primaryVariant($product);

        return [
            'id' => $product->id,
            'name' => $product->translateAttribute('name'),
            'slug' => $product->defaultUrl?->slug,
            'status' => $product->status,
            'brand' => self::brand($product),
            'short_description' => $product->translateAttribute('short_description'),
            'description' => $product->translateAttribute('description'),
            'seo' => self::seo($product),
            'thumbnail_url' => self::thumbnailUrl($product, $primaryVariant),
            'collections' => self::collections($product),
            'badges' => self::badges($product),
            'filters' => self::filters($product),
            'variant_count' => $product->variants->count(),
            'primary_variant' => $primaryVariant ? self::variant($primaryVariant) : null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function detail(Product $product): array
    {
        $payload = self::summary($product);
        $payload['specifications'] = $product->translateAttribute('specifications');
        $payload['gallery'] = self::gallery($product);
        $payload['variants'] = $product->variants
            ->sortBy('id')
            ->map(fn (ProductVariant $variant) => self::variant($variant))
            ->values()
            ->all();

        return $payload;
    }

    /**
     * @return array<string, mixed>
     */
    protected static function variant(ProductVariant $variant): array
    {
        return [
            'id' => $variant->id,
            'sku' => $variant->sku,
            'option' => $variant->getOption(),
            'options' => $variant->getOptions()->values()->all(),
            'stock' => $variant->stock,
            'backorder' => $variant->backorder,
            'available_quantity' => $variant->getTotalInventory(),
            'purchasable' => $variant->purchasable,
            'stock_status' => self::stockStatus($variant),
            'thumbnail_url' => $variant->getThumbnailImage() ?: null,
            'price' => self::price($variant),
        ];
    }

    protected static function primaryVariant(Product $product): ?ProductVariant
    {
        return $product->variants->sortBy('id')->first();
    }

    protected static function thumbnailUrl(Product $product, ?ProductVariant $variant): ?string
    {
        return $product->getThumbnailImage() ?: $variant?->getThumbnailImage() ?: null;
    }

    /**
     * @return array<string, string|null>
     */
    protected static function seo(Product $product): array
    {
        $title = trim((string) $product->translateAttribute('meta_title'));
        $description = trim((string) $product->translateAttribute('meta_description'));

        if ($title === '') {
            $title = trim((string) $product->translateAttribute('name'));
        }

        if ($description === '') {
            $description = self::fallbackMetaDescription($product);
        }

        return [
            'title' => $title !== '' ? $title : null,
            'description' => $description !== '' ? $description : null,
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    protected static function collections(Product $product): array
    {
        return $product->collections
            ->sortBy('pivot.position')
            ->map(fn (LunarCollection $collection) => [
                'id' => $collection->id,
                'name' => $collection->translateAttribute('name'),
                'slug' => $collection->defaultUrl?->slug,
                'brand' => $collection->brands->first()?->name,
            ])
            ->values()
            ->all();
    }

    /**
     * @return array<string, mixed>|null
     */
    protected static function brand(Product $product): ?array
    {
        if (! $product->brand) {
            return null;
        }

        return [
            'id' => $product->brand->id,
            'name' => $product->brand->name,
            'slug' => $product->brand->defaultUrl?->slug,
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    protected static function filters(Product $product): array
    {
        return $product->shopdockFilterValues
            ->sortBy(fn (FilterValue $value) => sprintf(
                '%05d-%05d-%05d',
                (int) ($value->filterGroup?->position ?? 0),
                (int) $value->position,
                (int) $value->id
            ))
            ->groupBy(fn (FilterValue $value) => $value->filterGroup?->id ?? 0)
            ->map(function ($values): ?array {
                /** @var FilterValue|null $first */
                $first = $values->first();
                /** @var FilterGroup|null $group */
                $group = $first?->filterGroup;

                if (! $group) {
                    return null;
                }

                return [
                    'id' => $group->id,
                    'handle' => $group->handle,
                    'name' => $group->label(),
                    'selection_mode' => $group->selection_mode,
                    'values' => $values
                        ->map(fn (FilterValue $value) => [
                            'id' => $value->id,
                            'handle' => $value->handle,
                            'name' => $value->label(),
                        ])
                        ->values()
                        ->all(),
                ];
            })
            ->filter()
            ->values()
            ->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    protected static function badges(Product $product): array
    {
        return $product->shopdockBadges
            ->sortBy(fn (Badge $badge) => sprintf('%05d-%05d', (int) $badge->position, (int) $badge->id))
            ->map(fn (Badge $badge) => [
                'id' => $badge->id,
                'handle' => $badge->handle,
                'name' => $badge->label(),
            ])
            ->values()
            ->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    protected static function gallery(Product $product): array
    {
        return $product->media
            ->where('collection_name', config('lunar.media.collection'))
            ->sortBy('order_column')
            ->map(fn (Media $media) => [
                'id' => $media->id,
                'name' => data_get($media->custom_properties, 'name'),
                'is_primary' => (bool) data_get($media->custom_properties, 'primary', false),
                'url' => $media->getUrl(),
                'small_url' => $media->getUrl('small'),
                'medium_url' => $media->getUrl('medium'),
                'large_url' => $media->getUrl('large'),
            ])
            ->values()
            ->all();
    }

    /**
     * @return array<string, mixed>|null
     */
    protected static function price(ProductVariant $variant): ?array
    {
        $currency = Currency::getDefault();

        if (! $currency) {
            return null;
        }

        try {
            $pricing = $variant->pricing()
                ->currency($currency)
                ->get();
        } catch (MissingCurrencyPriceException) {
            return null;
        }

        $price = $pricing->matched->price;
        $comparePrice = $pricing->matched->compare_price;
        $hasComparePrice = $comparePrice && $comparePrice->value > 0;

        return [
            'currency' => $price->currency->code,
            'value' => $price->value,
            'decimal' => $price->decimal,
            'formatted' => $price->formatted,
            'compare' => $hasComparePrice ? [
                'value' => $comparePrice->value,
                'decimal' => $comparePrice->decimal,
                'formatted' => $comparePrice->formatted,
            ] : null,
        ];
    }

    protected static function stockStatus(ProductVariant $variant): string
    {
        if ($variant->purchasable === 'always' || $variant->stock > 0) {
            return 'in_stock';
        }

        if ($variant->backorder > 0) {
            return 'backorder';
        }

        return 'out_of_stock';
    }

    protected static function fallbackMetaDescription(Product $product): string
    {
        $source = (string) ($product->translateAttribute('short_description') ?: $product->translateAttribute('description'));
        $plain = trim(html_entity_decode(strip_tags($source), ENT_QUOTES | ENT_HTML5, 'UTF-8'));

        if ($plain === '') {
            return '';
        }

        return Str::limit(preg_replace('/\s+/u', ' ', $plain) ?? $plain, 160, '...');
    }
}
