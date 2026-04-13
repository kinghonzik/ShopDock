<?php

namespace App\Support\ShopDock;

use App\Models\PaymentMethod;
use App\Models\ShippingMethod;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class SyncCheckoutDefaults
{
    /**
     * @return array{shipping_methods_count:int,payment_methods_count:int,combinations_count:int}
     */
    public function handle(): array
    {
        return DB::transaction(function (): array {
            $shippingDefinitions = $this->shippingDefinitions();
            $paymentDefinitions = $this->paymentDefinitions($shippingDefinitions->pluck('handle')->all());

            $shippingMap = [];
            $paymentMap = [];

            foreach ($shippingDefinitions as $index => $definition) {
                $shippingMethod = ShippingMethod::query()->updateOrCreate(
                    ['handle' => $definition['handle']],
                    [
                        'name' => $definition['name'],
                        'description' => $definition['description'],
                        'price' => $definition['price'],
                        'is_active' => $definition['is_active'],
                        'position' => $definition['position'] ?? (($index + 1) * 10),
                    ]
                );

                $shippingMap[$shippingMethod->handle] = $shippingMethod;
            }

            $combinationsCount = 0;

            foreach ($paymentDefinitions as $index => $definition) {
                $paymentMethod = PaymentMethod::query()->updateOrCreate(
                    ['handle' => $definition['handle']],
                    [
                        'name' => $definition['name'],
                        'description' => $definition['description'],
                        'instructions' => $definition['instructions'],
                        'price' => $definition['price'],
                        'is_active' => $definition['is_active'],
                        'position' => $definition['position'] ?? (($index + 1) * 10),
                    ]
                );

                $allowedShippingIds = collect($definition['shipping_handles'] ?? [])
                    ->map(fn (string $handle) => $shippingMap[$handle]->id ?? null)
                    ->filter()
                    ->values()
                    ->all();

                $paymentMethod->shippingMethods()->sync($allowedShippingIds);

                $paymentMap[$paymentMethod->handle] = $paymentMethod;
                $combinationsCount += count($allowedShippingIds);
            }

            return [
                'shipping_methods_count' => count($shippingMap),
                'payment_methods_count' => count($paymentMap),
                'combinations_count' => $combinationsCount,
            ];
        });
    }

    protected function shippingDefinitions(): Collection
    {
        $definitions = collect();

        if (Schema::hasTable('legacy_shipping_options') && DB::table('legacy_shipping_options')->exists()) {
            $definitions = DB::table('legacy_shipping_options')
                ->orderBy('id')
                ->get()
                ->map(function (object $option, int $index): array {
                    return [
                        'handle' => Str::slug((string) $option->legacy_id),
                        'name' => [
                            'cs' => (string) $option->name,
                            'en' => (string) $option->name,
                        ],
                        'description' => filled($option->hint)
                            ? ['cs' => (string) $option->hint, 'en' => (string) $option->hint]
                            : null,
                        'price' => $option->price !== null ? (float) $option->price : 0.0,
                        'is_active' => (bool) $option->allowed,
                        'position' => ($index + 1) * 10,
                    ];
                });
        }

        if ($definitions->isEmpty()) {
            $definitions = collect([
                [
                    'handle' => 'doruceni-na-adresu',
                    'name' => ['cs' => 'Doručení na adresu', 'en' => 'Home delivery'],
                    'description' => ['cs' => 'Standardní doručení na zadanou adresu.', 'en' => 'Standard delivery to the provided address.'],
                    'price' => 0.0,
                    'is_active' => true,
                    'position' => 10,
                ],
                [
                    'handle' => 'doruceni-na-postu',
                    'name' => ['cs' => 'Doručení na poštu / výdejní místo', 'en' => 'Post office / pickup point delivery'],
                    'description' => ['cs' => 'Výdejní místo nebo pošta podle zvolené služby.', 'en' => 'Pickup point or post office delivery.'],
                    'price' => 0.0,
                    'is_active' => true,
                    'position' => 20,
                ],
            ]);
        }

        if (! $definitions->contains(fn (array $definition): bool => $definition['handle'] === 'zasilkovna')) {
            $definitions->push([
                'handle' => 'zasilkovna',
                'name' => [
                    'cs' => 'Zásilkovna',
                    'en' => 'Packeta',
                ],
                'description' => [
                    'cs' => 'Výdejní místo nebo Z-BOX. Plná integrace poboček se může doplnit později.',
                    'en' => 'Pickup point or Z-BOX. Full branch integration can be added later.',
                ],
                'price' => 79.0,
                'is_active' => true,
                'position' => ($definitions->count() + 1) * 10,
            ]);
        }

        return $definitions->values();
    }

    protected function paymentDefinitions(array $shippingHandles): Collection
    {
        $definitions = collect();

        if (Schema::hasTable('legacy_payment_options') && DB::table('legacy_payment_options')->exists()) {
            $definitions = DB::table('legacy_payment_options')
                ->orderBy('id')
                ->get()
                ->map(function (object $option, int $index) use ($shippingHandles): array {
                    return [
                        'handle' => Str::slug((string) $option->legacy_id),
                        'name' => [
                            'cs' => (string) $option->name,
                            'en' => (string) $option->name,
                        ],
                        'description' => filled($option->hint)
                            ? ['cs' => (string) $option->hint, 'en' => (string) $option->hint]
                            : null,
                        'instructions' => filled($option->hint)
                            ? ['cs' => (string) $option->hint, 'en' => (string) $option->hint]
                            : null,
                        'price' => $option->price !== null ? (float) $option->price : 0.0,
                        'is_active' => (bool) $option->allowed,
                        'shipping_handles' => $shippingHandles,
                        'position' => ($index + 1) * 10,
                    ];
                });
        }

        if (! $definitions->contains(fn (array $definition): bool => $definition['handle'] === 'qr-platba')) {
            $definitions->push([
                'handle' => 'qr-platba',
                'name' => [
                    'cs' => 'QR platba',
                    'en' => 'QR payment',
                ],
                'description' => [
                    'cs' => 'Rychlá offline platba pomocí QR kódu.',
                    'en' => 'Quick offline payment using a QR code.',
                ],
                'instructions' => [
                    'cs' => 'Po dokončení objednávky lze zobrazit nebo zaslat QR kód s platebními údaji.',
                    'en' => 'A QR code with payment details can be shown or sent after the order is completed.',
                ],
                'price' => 0.0,
                'is_active' => true,
                'shipping_handles' => $shippingHandles,
                'position' => ($definitions->count() + 1) * 10,
            ]);
        }

        return $definitions->values();
    }
}
