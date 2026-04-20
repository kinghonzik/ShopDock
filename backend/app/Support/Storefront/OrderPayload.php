<?php

namespace App\Support\Storefront;

use Lunar\Models\Order;

class OrderPayload
{
    /**
     * @return array<string, mixed>
     */
    public static function from(Order $order): array
    {
        $order->loadMissing([
            'billingAddress.country',
            'shippingAddress.country',
            'lines',
            'currency',
        ]);

        $shippingMethodHandle = self::shippingMethodHandle($order);
        $shippingMethodName = self::shippingMethodName($order);
        $paymentMethodHandle = self::paymentMethodHandle($order);
        $paymentMethodName = self::paymentMethodName($order);

        return [
            'id' => $order->id,
            'reference' => $order->reference,
            'status' => $order->status,
            'status_label' => self::statusLabel($order),
            'placed_at' => optional($order->placed_at)->toIso8601String(),
            'notes' => $order->notes,
            'payment_instructions' => data_get($order->meta, 'shopdock.payment_instructions')
                ?? data_get($order->meta, 'shopdock.payment.instructions'),
            'shipping_method' => $shippingMethodName ?? $shippingMethodHandle,
            'shipping_method_handle' => $shippingMethodHandle,
            'shipping_method_name' => $shippingMethodName,
            'payment_method' => $paymentMethodName ?? $paymentMethodHandle,
            'payment_method_handle' => $paymentMethodHandle,
            'payment_method_name' => $paymentMethodName,
            'totals' => [
                'sub_total' => MoneyPayload::fromPrice($order->sub_total),
                'shipping_total' => MoneyPayload::fromPrice($order->shipping_total),
                'payment_total' => MoneyPayload::fromMinor(data_get($order->meta, 'shopdock.payment_total'), $order->currency),
                'grand_total' => MoneyPayload::fromPrice($order->total),
            ],
            'billing_address' => self::address($order->billingAddress),
            'shipping_address' => self::address($order->shippingAddress),
            'lines' => $order->lines
                ->map(fn ($line): array => [
                    'id' => $line->id,
                    'type' => $line->type,
                    'description' => $line->description,
                    'option' => $line->option,
                    'quantity' => $line->quantity,
                    'identifier' => $line->identifier,
                    'total' => MoneyPayload::fromPrice($line->total),
                ])
                ->values()
                ->all(),
        ];
    }

    protected static function statusLabel(Order $order): string
    {
        $translation = __("shopdock.orders.statuses.{$order->status}");

        if ($translation !== "shopdock.orders.statuses.{$order->status}") {
            return $translation;
        }

        return (string) $order->status_label;
    }

    protected static function shippingMethodHandle(Order $order): ?string
    {
        return self::metaString($order, 'shopdock.shipping_method')
            ?? self::metaString($order, 'shopdock.shipping.handle');
    }

    protected static function shippingMethodName(Order $order): ?string
    {
        return self::metaString($order, 'shopdock.shipping_method_name')
            ?? self::metaString($order, 'shopdock.shipping.name');
    }

    protected static function paymentMethodHandle(Order $order): ?string
    {
        return self::metaString($order, 'shopdock.payment_method')
            ?? self::metaString($order, 'shopdock.payment.handle');
    }

    protected static function paymentMethodName(Order $order): ?string
    {
        return self::metaString($order, 'shopdock.payment_method_name')
            ?? self::metaString($order, 'shopdock.payment.name');
    }

    /**
     * @return array<string, mixed>|null
     */
    protected static function address(mixed $address): ?array
    {
        if (! $address) {
            return null;
        }

        return [
            'first_name' => $address->first_name,
            'last_name' => $address->last_name,
            'company_name' => $address->company_name,
            'line_one' => $address->line_one,
            'line_two' => $address->line_two,
            'city' => $address->city,
            'postcode' => $address->postcode,
            'country' => $address->country?->name,
            'contact_email' => $address->contact_email,
            'contact_phone' => $address->contact_phone,
        ];
    }

    protected static function metaString(Order $order, string $path): ?string
    {
        $value = data_get($order->meta, $path);

        return is_scalar($value) && $value !== '' ? (string) $value : null;
    }
}
