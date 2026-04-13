<?php

namespace App\Support\Storefront;

use Lunar\DataTypes\Price;
use Lunar\Models\Contracts\Currency as CurrencyContract;
use Lunar\Models\Currency;

class MoneyPayload
{
    /**
     * @return array<string, mixed>|null
     */
    public static function fromPrice(?Price $price): ?array
    {
        if (! $price) {
            return null;
        }

        return [
            'currency' => $price->currency->code,
            'value' => $price->value,
            'decimal' => $price->decimal,
            'formatted' => $price->formatted,
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function fromMinor(?int $value, ?CurrencyContract $currency = null): ?array
    {
        $currency ??= Currency::getDefault();

        if ($value === null || ! $currency) {
            return null;
        }

        return self::fromPrice(new Price($value, $currency, 1));
    }
}
