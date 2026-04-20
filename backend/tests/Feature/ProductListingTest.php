<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Lunar\FieldTypes\Text;
use Lunar\FieldTypes\TranslatedText;
use Lunar\Models\Channel;
use Lunar\Models\Country;
use Lunar\Models\Currency;
use Lunar\Models\CustomerGroup;
use Lunar\Models\Language;
use Lunar\Models\Product;
use Lunar\Models\ProductVariant;
use Lunar\Models\TaxClass;
use Lunar\Models\TaxZone;
use Tests\TestCase;

class ProductListingTest extends TestCase
{
    use RefreshDatabase;

    public function test_products_can_be_sorted_by_price_ascending(): void
    {
        $currency = $this->prepareStorefrontContext();
        $channel = Channel::getDefault();
        $customerGroup = CustomerGroup::getDefault();

        $this->assertNotNull($channel);
        $this->assertNotNull($customerGroup);

        $this->createProductWithPrice('Alpha produkt', 300, $currency, $channel, $customerGroup);
        $this->createProductWithPrice('Beta produkt', 100, $currency, $channel, $customerGroup);
        $this->createProductWithPrice('Gamma produkt', 200, $currency, $channel, $customerGroup);

        $response = $this->getJson('/api/products?sort=price_asc');

        $response
            ->assertOk()
            ->assertJsonPath('selected.sort', 'price_asc')
            ->assertJsonPath('meta.total', 3)
            ->assertJsonPath('data.0.name', 'Beta produkt')
            ->assertJsonPath('data.1.name', 'Gamma produkt')
            ->assertJsonPath('data.2.name', 'Alpha produkt');
    }

    private function prepareStorefrontContext(): Currency
    {
        Channel::factory()->create([
            'default' => true,
            'handle' => 'web',
            'url' => 'http://localhost',
        ]);

        CustomerGroup::factory()->create([
            'default' => true,
            'name' => 'Retail',
            'handle' => 'retail',
        ]);

        Language::factory()->create([
            'code' => 'cs',
            'name' => 'Cestina',
            'default' => true,
        ]);

        Country::factory()->create([
            'name' => 'Czech Republic',
            'iso2' => 'CZ',
            'iso3' => 'CZE',
            'phonecode' => '+420',
            'capital' => 'Prague',
            'currency' => 'CZK',
            'native' => 'Cestina',
            'emoji' => 'CZ',
            'emoji_u' => 'CZ',
        ]);

        TaxZone::factory()->create([
            'name' => 'Default CZ Zone',
            'zone_type' => 'country',
            'price_display' => 'tax_inclusive',
            'active' => true,
            'default' => true,
        ]);

        return Currency::factory()->create([
            'name' => 'Czech Koruna',
            'code' => 'CZK',
            'decimal_places' => 0,
            'exchange_rate' => 1,
            'default' => true,
            'enabled' => true,
        ]);
    }

    private function createProductWithPrice(
        string $name,
        int $price,
        Currency $currency,
        Channel $channel,
        CustomerGroup $customerGroup,
    ): Product {
        $product = Product::factory()->create([
            'status' => 'published',
            'attribute_data' => $this->productAttributeData($name),
        ]);

        $product->channels()->syncWithoutDetaching([$channel->id]);
        $product->customerGroups()->syncWithoutDetaching([$customerGroup->id]);

        $taxClass = TaxClass::factory()->create([
            'name' => 'Zero tax '.$name,
            'default' => false,
        ]);

        $variant = ProductVariant::factory()->create([
            'product_id' => $product->id,
            'sku' => strtoupper(str_replace(' ', '-', $name)),
            'tax_class_id' => $taxClass->id,
        ]);

        $variant->prices()->create([
            'currency_id' => $currency->id,
            'price' => $price,
            'compare_price' => null,
            'customer_group_id' => null,
            'min_quantity' => 1,
        ]);

        return $product->refresh();
    }

    private function productAttributeData(string $name): Collection
    {
        return collect([
            'name' => $this->translatedText($name),
            'short_description' => $this->translatedText($name.' kratky popis'),
            'description' => $this->translatedText($name.' delsi popis'),
        ]);
    }

    private function translatedText(string $value): TranslatedText
    {
        return new TranslatedText([
            'cs' => new Text($value),
        ]);
    }
}
