<?php

namespace App\Lunar\Shipping;

use App\Models\ShippingMethod;
use App\Support\Storefront\StorefrontAmount;
use Closure;
use Lunar\Base\ShippingManifestInterface;
use Lunar\DataTypes\Price;
use Lunar\DataTypes\ShippingOption;
use Lunar\Models\Cart;
use Lunar\Models\TaxClass;

class ShopDockShippingMethods
{
    public function handle(Cart $cart, Closure $next): mixed
    {
        $currency = $cart->currency;
        $taxClass = TaxClass::getDefault() ?: TaxClass::query()->first();

        if ($currency && $taxClass) {
            $manifest = app(ShippingManifestInterface::class);

            ShippingMethod::query()
                ->active()
                ->orderBy('position')
                ->orderBy('id')
                ->get()
                ->each(function (ShippingMethod $method) use ($currency, $manifest, $taxClass): void {
                    $manifest->addOption(new ShippingOption(
                        name: $method->label(),
                        description: $method->descriptionText(),
                        identifier: self::identifier($method->handle),
                        price: new Price(StorefrontAmount::fromDecimal($method->price, $currency), $currency, 1),
                        taxClass: $taxClass,
                        option: $method->label(),
                        meta: [
                            'handle' => $method->handle,
                            'shopdock_shipping_method_id' => $method->id,
                        ],
                    ));
                });
        }

        return $next($cart);
    }

    public static function identifier(string $handle): string
    {
        return "shopdock_shipping:{$handle}";
    }
}
