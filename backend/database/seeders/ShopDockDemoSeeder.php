<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Lunar\FieldTypes\Text;
use Lunar\FieldTypes\TranslatedText;
use Lunar\Models\Brand;
use Lunar\Models\Currency;
use Lunar\Models\Language;
use Lunar\Models\Product;
use Lunar\Models\ProductType;
use Lunar\Models\ProductVariant;
use Lunar\Models\TaxClass;

class ShopDockDemoSeeder extends Seeder
{
    public function run(): void
    {
        $language = Language::getDefault();
        $currency = Currency::getDefault();
        $productType = ProductType::query()->firstOrFail();
        $taxClass = TaxClass::query()->where('default', true)->first() ?: TaxClass::query()->firstOrFail();

        $products = [
            [
                'sku' => 'SD-SERUM-001',
                'name' => 'Botanical Repair Serum',
                'description' => 'A lightweight daily serum for hydration, recovery, and a cleaner product detail demo.',
                'brand' => 'ShopDock Labs',
                'price' => 3290,
                'compare_price' => 3690,
                'stock' => 18,
                'backorder' => 0,
                'purchasable' => 'in_stock',
            ],
            [
                'sku' => 'SD-MASK-001',
                'name' => 'Stone Clay Mask',
                'description' => 'A weekly reset mask with a simple catalogue payload and enough fields to test the storefront.',
                'brand' => 'ShopDock Labs',
                'price' => 2190,
                'compare_price' => null,
                'stock' => 7,
                'backorder' => 5,
                'purchasable' => 'in_stock',
            ],
            [
                'sku' => 'SD-CREAM-001',
                'name' => 'Night Barrier Cream',
                'description' => 'A richer evening cream seeded as a third product so the first listing page is not empty.',
                'brand' => 'North Harbor',
                'price' => 2790,
                'compare_price' => 2990,
                'stock' => 0,
                'backorder' => 0,
                'purchasable' => 'in_stock',
            ],
        ];

        foreach ($products as $record) {
            if (ProductVariant::query()->where('sku', $record['sku'])->exists()) {
                continue;
            }

            $brand = Brand::query()->firstOrCreate([
                'name' => $record['brand'],
            ]);

            $product = Product::query()->create([
                'product_type_id' => $productType->id,
                'status' => 'published',
                'brand_id' => $brand->id,
                'attribute_data' => collect([
                    'name' => new TranslatedText([
                        $language?->code ?? 'en' => new Text($record['name']),
                    ]),
                    'description' => new TranslatedText([
                        $language?->code ?? 'en' => new Text($record['description']),
                    ]),
                ]),
            ]);

            $variant = $product->variants()->create([
                'tax_class_id' => $taxClass->id,
                'sku' => $record['sku'],
                'unit_quantity' => 1,
                'shippable' => true,
                'stock' => $record['stock'],
                'backorder' => $record['backorder'],
                'purchasable' => $record['purchasable'],
            ]);

            $variant->prices()->create([
                'currency_id' => $currency?->id,
                'price' => $record['price'],
                'compare_price' => $record['compare_price'],
                'min_quantity' => 1,
            ]);
        }
    }
}
