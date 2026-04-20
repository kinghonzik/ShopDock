<?php

namespace Tests\Unit;

use App\Support\Storefront\StorefrontAmount;
use Lunar\Models\Currency;
use Tests\TestCase;

class StorefrontAmountTest extends TestCase
{
    public function test_it_keeps_whole_czk_amounts_when_currency_has_no_decimals(): void
    {
        $currency = new Currency([
            'code' => 'CZK',
            'decimal_places' => 0,
        ]);

        $this->assertSame(80, StorefrontAmount::fromDecimal('80.00', $currency));
        $this->assertSame(20, StorefrontAmount::fromDecimal(20, $currency));
    }

    public function test_it_scales_decimal_currencies_by_their_factor(): void
    {
        $currency = new Currency([
            'code' => 'EUR',
            'decimal_places' => 2,
        ]);

        $this->assertSame(8000, StorefrontAmount::fromDecimal('80.00', $currency));
        $this->assertSame(2050, StorefrontAmount::fromDecimal('20.50', $currency));
    }
}
