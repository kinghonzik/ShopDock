<?php

namespace App\Support\Storefront;

use Lunar\Models\Contracts\Currency as CurrencyContract;
use Lunar\Models\Currency;

class StorefrontAmount
{
    public static function fromDecimal(int|float|string|null $value, ?CurrencyContract $currency = null): int
    {
        $currency ??= Currency::getDefault();

        if (! $currency || ! is_numeric($value)) {
            return 0;
        }

        return (int) round(((float) $value) * (int) $currency->factor);
    }
}
