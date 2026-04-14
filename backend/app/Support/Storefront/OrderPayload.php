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

        return [
            'id' => $order->id,
            'reference' => $order->reference,
            'status' => $order->status,
            'status_label' => $order->status_label,
            'placed_at' => optional($order->placed_at)->toIso8601String(),
            'notes' => $order->notes,
            'payment_instructions' => data_get($order->meta, 'shopdock.payment_instructions')
                ?? data_get($order->meta, 'shopdock.payment.instructions'),
            'shipping_method' => data_get($order->meta, 'shopdock.shipping_method_name')
                ?? data_get($order->meta, 'shopdock.shipping.name')
                ?? data_get($order->meta, 'shopdock.shipping_method'),
            'payment_method' => data_get($order->meta, 'shopdock.payment_method_name')
                ?? data_get($order->meta, 'shopdock.payment.name')
                ?? data_get($order->meta, 'shopdock.payment_method'),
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
}
