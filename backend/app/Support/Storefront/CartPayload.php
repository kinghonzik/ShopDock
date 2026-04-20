<?php

namespace App\Support\Storefront;

use App\Models\PaymentMethod;
use App\Models\ShippingMethod;
use Lunar\Models\Cart;
use Lunar\Models\Currency;
use Lunar\Models\ProductVariant;

class CartPayload
{
    /**
     * @return array<string, mixed>
     */
    public static function from(?Cart $cart): array
    {
        $cart?->loadMissing([
            'currency',
            'lines.purchasable.product.defaultUrl',
            'lines.purchasable.product.thumbnail',
        ]);

        $currency = $cart?->currency ?: Currency::getDefault();
        $selectedShippingHandle = data_get($cart?->meta, 'shopdock.shipping_method');
        $selectedPaymentHandle = data_get($cart?->meta, 'shopdock.payment_method');
        $selectedShippingMethod = self::selectedShippingMethod($selectedShippingHandle);
        $paymentMethod = self::selectedPaymentMethod($cart);
        $paymentTotal = self::paymentFeeAmount($paymentMethod, $currency);
        $cartTotal = $cart?->total?->value ?? 0;

        return [
            'id' => $cart?->id,
            'is_empty' => ! $cart || $cart->lines->isEmpty(),
            'line_count' => $cart?->lines->count() ?? 0,
            'item_count' => $cart?->lines->sum('quantity') ?? 0,
            'currency' => $currency?->code,
            'selected' => [
                'shipping_method' => $selectedShippingHandle,
                'shipping_method_name' => $selectedShippingMethod?->label()
                    ?? self::metaString($cart, 'shopdock.shipping_method_name'),
                'payment_method' => $selectedPaymentHandle,
                'payment_method_name' => $paymentMethod?->label()
                    ?? self::selectedPaymentLabel($selectedPaymentHandle)
                    ?? self::metaString($cart, 'shopdock.payment_method_name'),
            ],
            'lines' => $cart?->lines
                ->map(fn ($line): array => self::line($line))
                ->values()
                ->all() ?? [],
            'totals' => [
                'sub_total' => MoneyPayload::fromPrice($cart?->subTotal),
                'shipping_total' => MoneyPayload::fromPrice($cart?->shippingTotal),
                'payment_total' => MoneyPayload::fromMinor($paymentTotal, $currency),
                'grand_total' => MoneyPayload::fromMinor($cartTotal + $paymentTotal, $currency),
            ],
        ];
    }

    protected static function selectedShippingMethod(?string $handle): ?ShippingMethod
    {
        if (! $handle) {
            return null;
        }

        return ShippingMethod::query()->firstWhere('handle', $handle);
    }

    protected static function selectedPaymentMethod(?Cart $cart): ?PaymentMethod
    {
        $handle = data_get($cart?->meta, 'shopdock.payment_method');

        if (! $handle) {
            return null;
        }

        return PaymentMethod::query()
            ->active()
            ->firstWhere('handle', $handle);
    }

    protected static function selectedPaymentLabel(?string $handle): ?string
    {
        if (! $handle) {
            return null;
        }

        return PaymentMethod::query()
            ->firstWhere('handle', $handle)
            ?->label();
    }

    protected static function paymentFeeAmount(?PaymentMethod $paymentMethod, ?Currency $currency): int
    {
        if (! $paymentMethod) {
            return 0;
        }

        return StorefrontAmount::fromDecimal($paymentMethod->price, $currency);
    }

    protected static function metaString(?Cart $cart, string $path): ?string
    {
        $value = data_get($cart?->meta, $path);

        return is_scalar($value) && $value !== '' ? (string) $value : null;
    }

    /**
     * @return array<string, mixed>
     */
    protected static function line(mixed $line): array
    {
        /** @var ProductVariant|null $variant */
        $variant = $line->purchasable;
        $product = $variant?->product;

        return [
            'id' => $line->id,
            'quantity' => $line->quantity,
            'product' => [
                'id' => $product?->id,
                'name' => $product?->translateAttribute('name'),
                'slug' => $product?->defaultUrl?->slug,
                'thumbnail_url' => $product?->getThumbnailImage() ?: $variant?->getThumbnailImage(),
            ],
            'variant' => [
                'id' => $variant?->id,
                'sku' => $variant?->sku,
                'option' => $variant?->getOption(),
                'options' => $variant?->getOptions()->values()->all() ?? [],
                'stock_status' => $variant ? self::stockStatus($variant) : null,
            ],
            'unit_price' => MoneyPayload::fromPrice($line->unitPrice),
            'line_total' => MoneyPayload::fromPrice($line->total),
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
}
