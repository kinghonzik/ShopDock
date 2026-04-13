<?php

namespace App\Support\ShopDock;

use Illuminate\Support\Facades\DB;
use Lunar\Models\Channel;
use Lunar\Models\Currency;
use Lunar\Models\Language;
use Lunar\Models\Price;
use Lunar\Models\TaxZone;
use Spatie\LaravelBlink\BlinkFacade as Blink;

class SyncDefaults
{
    /**
     * @return array{language:string,currency:string,copied_prices:int,channel_url:string,tax_display:string}
     */
    public function handle(): array
    {
        return DB::transaction(function (): array {
            $previousDefaultCurrency = Currency::query()->where('default', true)->first();

            $language = Language::query()->updateOrCreate(
                ['code' => 'cs'],
                ['name' => 'Čeština']
            );

            Language::query()
                ->whereKeyNot($language->id)
                ->where('default', true)
                ->update(['default' => false]);

            $language->forceFill([
                'name' => 'Čeština',
                'default' => true,
            ])->save();

            $currency = Currency::query()->updateOrCreate(
                ['code' => 'CZK'],
                [
                    'name' => 'Česká koruna',
                    'exchange_rate' => 1,
                    'decimal_places' => 0,
                    'enabled' => true,
                    'sync_prices' => false,
                ]
            );

            Currency::query()
                ->whereKeyNot($currency->id)
                ->where('default', true)
                ->update(['default' => false]);

            $currency->forceFill([
                'name' => 'Česká koruna',
                'exchange_rate' => 1,
                'decimal_places' => 0,
                'enabled' => true,
                'sync_prices' => false,
                'default' => true,
            ])->save();

            $copiedPrices = $this->copyPricesToCzk($previousDefaultCurrency, $currency);
            $channel = $this->syncDefaultChannel();
            $taxZone = $this->syncTaxDisplay();

            Blink::flush();

            return [
                'language' => $language->code,
                'currency' => $currency->code,
                'copied_prices' => $copiedPrices,
                'channel_url' => $channel?->url ?? config('app.url'),
                'tax_display' => $taxZone?->price_display ?? 'n/a',
            ];
        });
    }

    private function copyPricesToCzk(?Currency $sourceCurrency, Currency $targetCurrency): int
    {
        if (! $sourceCurrency || $sourceCurrency->is($targetCurrency)) {
            return 0;
        }

        $copied = 0;

        Price::query()
            ->where('currency_id', $sourceCurrency->id)
            ->orderBy('id')
            ->chunkById(100, function ($prices) use ($targetCurrency, &$copied): void {
                foreach ($prices as $price) {
                    $exists = Price::query()
                        ->where('currency_id', $targetCurrency->id)
                        ->where('priceable_type', $price->priceable_type)
                        ->where('priceable_id', $price->priceable_id)
                        ->where('min_quantity', $price->min_quantity)
                        ->where('customer_group_id', $price->customer_group_id)
                        ->exists();

                    if ($exists) {
                        continue;
                    }

                    Price::query()->create([
                        'currency_id' => $targetCurrency->id,
                        'priceable_type' => $price->priceable_type,
                        'priceable_id' => $price->priceable_id,
                        'customer_group_id' => $price->customer_group_id,
                        'price' => (int) $price->getRawOriginal('price'),
                        'compare_price' => $price->getRawOriginal('compare_price'),
                        'min_quantity' => $price->min_quantity,
                    ]);

                    $copied++;
                }
            });

        return $copied;
    }

    private function syncDefaultChannel(): ?Channel
    {
        $channel = Channel::query()->where('default', true)->first();

        if (! $channel) {
            return null;
        }

        $channel->forceFill([
            'url' => config('app.url'),
        ])->save();

        return $channel;
    }

    private function syncTaxDisplay(): ?TaxZone
    {
        $taxZone = TaxZone::query()->where('default', true)->first();

        if (! $taxZone) {
            return null;
        }

        $taxZone->forceFill([
            'price_display' => 'tax_inclusive',
        ])->save();

        return $taxZone;
    }
}
