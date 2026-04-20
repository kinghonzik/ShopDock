<?php

namespace Tests\Feature;

use App\Mail\OrderAwaitingPaymentMail;
use App\Models\LegacySetting;
use App\Models\PaymentMethod;
use App\Models\ShippingMethod;
use App\Support\Storefront\CartPayload;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Lunar\Models\Cart;
use Lunar\Models\Channel;
use Lunar\Models\Country;
use Lunar\Models\Currency;
use Lunar\Models\CustomerGroup;
use Lunar\Models\Language;
use Lunar\Models\Order;
use Lunar\Models\Product;
use Lunar\Models\ProductVariant;
use Lunar\Models\TaxClass;
use Lunar\Models\TaxZone;
use Tests\TestCase;

class StorefrontCheckoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_checkout_uses_server_side_pricing_and_ignores_client_supplied_amounts(): void
    {
        Mail::fake();
        $this->withoutMiddleware(VerifyCsrfToken::class);

        $currency = $this->prepareStorefrontContext();
        $variant = $this->createVariantWithPrice($currency, 349);
        [$shippingMethod, $paymentMethod] = $this->createCheckoutMethods();

        $addResponse = $this->withSession([])->postJson('/api/cart/lines', [
            'variant_id' => $variant->id,
            'quantity' => 1,
            'price' => 1,
            'line_total' => 1,
        ]);

        $addResponse
            ->assertCreated()
            ->assertJsonPath('data.item_count', 1)
            ->assertJsonPath('data.totals.sub_total.value', 349)
            ->assertJsonPath('data.lines.0.line_total.value', 349);

        $cartId = $addResponse->json('data.id');
        $this->assertNotNull($cartId);

        $checkoutResponse = $this
            ->withSession([config('lunar.cart_session.session_key') => $cartId])
            ->postJson('/api/checkout', [
                ...$this->checkoutPayload($shippingMethod->handle, $paymentMethod->handle),
                'payment_total' => 1,
                'shipping_total' => 1,
                'grand_total' => 1,
                'totals' => [
                    'sub_total' => 1,
                    'shipping_total' => 1,
                    'payment_total' => 1,
                    'grand_total' => 1,
                ],
            ]);

        $checkoutResponse
            ->assertCreated()
            ->assertJsonPath('data.status', 'awaiting-payment')
            ->assertJsonPath('data.status_label', 'Ceka na platbu')
            ->assertJsonPath('data.shipping_method', 'Test doprava')
            ->assertJsonPath('data.shipping_method_handle', $shippingMethod->handle)
            ->assertJsonPath('data.shipping_method_name', 'Test doprava')
            ->assertJsonPath('data.payment_method', 'Test dobirka')
            ->assertJsonPath('data.payment_method_handle', $paymentMethod->handle)
            ->assertJsonPath('data.payment_method_name', 'Test dobirka')
            ->assertJsonPath('data.totals.sub_total.value', 349)
            ->assertJsonPath('data.totals.shipping_total.value', 80)
            ->assertJsonPath('data.totals.payment_total.value', 20)
            ->assertJsonPath('data.totals.grand_total.value', 449);

        /** @var Order $order */
        $order = Order::query()->latest('id')->firstOrFail();

        $this->assertSame(349, $order->getRawOriginal('sub_total'));
        $this->assertSame(80, $order->getRawOriginal('shipping_total'));
        $this->assertSame(449, $order->getRawOriginal('total'));
        $this->assertSame(20, data_get($order->meta, 'shopdock.payment_total'));

        Mail::assertSent(OrderAwaitingPaymentMail::class);
    }

    public function test_checkout_rejects_payment_method_that_is_not_allowed_for_selected_shipping(): void
    {
        Mail::fake();
        $this->withoutMiddleware(VerifyCsrfToken::class);

        $currency = $this->prepareStorefrontContext();
        $variant = $this->createVariantWithPrice($currency, 349);
        [$shippingMethod] = $this->createCheckoutMethods();
        $otherShippingMethod = ShippingMethod::query()->create([
            'handle' => 'other-doruceni',
            'name' => ['cs' => 'Jina doprava'],
            'description' => ['cs' => 'Jina doprava popis'],
            'price' => 50,
            'is_active' => true,
            'position' => 2,
        ]);

        $otherPaymentMethod = PaymentMethod::query()->create([
            'handle' => 'other-platba',
            'name' => ['cs' => 'Jina platba'],
            'description' => ['cs' => 'Jina platba popis'],
            'instructions' => ['cs' => 'Jine instrukce'],
            'price' => 0,
            'is_active' => true,
            'position' => 2,
        ]);

        $otherPaymentMethod->shippingMethods()->attach($otherShippingMethod);

        $addResponse = $this->withSession([])->postJson('/api/cart/lines', [
            'variant_id' => $variant->id,
            'quantity' => 1,
        ]);

        $cartId = $addResponse->json('data.id');
        $this->assertNotNull($cartId);

        $this->withSession([config('lunar.cart_session.session_key') => $cartId])
            ->postJson('/api/checkout', $this->checkoutPayload($shippingMethod->handle, $otherPaymentMethod->handle))
            ->assertStatus(422)
            ->assertJsonValidationErrors('payment_method');

        $this->assertDatabaseCount(Order::class, 0);
        Mail::assertNothingSent();
    }

    public function test_checkout_rejects_duplicate_submit_for_same_cart(): void
    {
        Mail::fake();
        $this->withoutMiddleware(VerifyCsrfToken::class);

        $currency = $this->prepareStorefrontContext();
        $variant = $this->createVariantWithPrice($currency, 349);
        [$shippingMethod, $paymentMethod] = $this->createCheckoutMethods();

        $addResponse = $this->withSession([])->postJson('/api/cart/lines', [
            'variant_id' => $variant->id,
            'quantity' => 1,
        ]);

        $cartId = $addResponse->json('data.id');
        $this->assertNotNull($cartId);

        $payload = $this->checkoutPayload($shippingMethod->handle, $paymentMethod->handle);

        $this->withSession([config('lunar.cart_session.session_key') => $cartId])
            ->postJson('/api/checkout', $payload)
            ->assertCreated()
            ->assertJsonPath('data.totals.grand_total.value', 449);

        $this->withSession([config('lunar.cart_session.session_key') => $cartId])
            ->postJson('/api/checkout', $payload)
            ->assertStatus(422)
            ->assertJsonValidationErrors('checkout')
            ->assertJsonPath('errors.checkout.0', 'Tento kosik uz byl odeslany.');

        $this->assertDatabaseCount(Order::class, 1);
        Mail::assertSent(OrderAwaitingPaymentMail::class, 1);
    }

    public function test_cart_payload_includes_selected_method_names_from_cart_meta(): void
    {
        $this->withoutMiddleware(VerifyCsrfToken::class);

        $currency = $this->prepareStorefrontContext();
        $variant = $this->createVariantWithPrice($currency, 349);
        [$shippingMethod, $paymentMethod] = $this->createCheckoutMethods();

        $addResponse = $this->withSession([])->postJson('/api/cart/lines', [
            'variant_id' => $variant->id,
            'quantity' => 1,
        ]);

        $cartId = $addResponse->json('data.id');
        $this->assertNotNull($cartId);

        /** @var Cart $cart */
        $cart = Cart::query()->findOrFail($cartId);
        $cart->update([
            'meta' => [
                'shopdock' => [
                    'shipping_method' => $shippingMethod->handle,
                    'payment_method' => $paymentMethod->handle,
                ],
            ],
        ]);

        $payload = CartPayload::from($cart->fresh());

        $this->assertSame($shippingMethod->handle, data_get($payload, 'selected.shipping_method'));
        $this->assertSame('Test doprava', data_get($payload, 'selected.shipping_method_name'));
        $this->assertSame($paymentMethod->handle, data_get($payload, 'selected.payment_method'));
        $this->assertSame('Test dobirka', data_get($payload, 'selected.payment_method_name'));
        $this->assertSame(20, data_get($payload, 'totals.payment_total.value'));
        $this->assertSame(369, data_get($payload, 'totals.grand_total.value'));
    }

    private function prepareStorefrontContext(): Currency
    {
        LegacySetting::setStoreMode(LegacySetting::MODE_SHOP);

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

    private function createVariantWithPrice(Currency $currency, int $price): ProductVariant
    {
        $product = Product::factory()->create([
            'status' => 'published',
        ]);

        $taxClass = TaxClass::factory()->create([
            'name' => 'Zero tax',
            'default' => true,
        ]);

        $variant = ProductVariant::factory()->create([
            'product_id' => $product->id,
            'sku' => 'LKK-TEST-001',
            'tax_class_id' => $taxClass->id,
        ]);

        $variant->prices()->create([
            'currency_id' => $currency->id,
            'price' => $price,
            'compare_price' => null,
            'customer_group_id' => null,
            'min_quantity' => 1,
        ]);

        return $variant->refresh();
    }

    /**
     * @return array{0: ShippingMethod, 1: PaymentMethod}
     */
    private function createCheckoutMethods(): array
    {
        $shippingMethod = ShippingMethod::query()->create([
            'handle' => 'test-doruceni',
            'name' => ['cs' => 'Test doprava'],
            'description' => ['cs' => 'Test popis dopravy'],
            'price' => 80,
            'is_active' => true,
            'position' => 1,
        ]);

        $paymentMethod = PaymentMethod::query()->create([
            'handle' => 'test-dobirka',
            'name' => ['cs' => 'Test dobirka'],
            'description' => ['cs' => 'Test popis platby'],
            'instructions' => ['cs' => 'Test instrukce'],
            'price' => 20,
            'is_active' => true,
            'position' => 1,
        ]);

        $paymentMethod->shippingMethods()->attach($shippingMethod);

        return [$shippingMethod, $paymentMethod];
    }

    /**
     * @return array<string, mixed>
     */
    private function checkoutPayload(string $shippingMethod, string $paymentMethod): array
    {
        return [
            'email' => 'checkout@example.com',
            'phone' => '+420123456789',
            'shipping_method' => $shippingMethod,
            'payment_method' => $paymentMethod,
            'shipping_same_as_billing' => true,
            'note' => 'Test note',
            'billing_address' => [
                'first_name' => 'Test',
                'last_name' => 'Zakaznik',
                'company_name' => null,
                'line_one' => 'Testovaci 123',
                'line_two' => null,
                'city' => 'Praha',
                'postcode' => '11000',
                'country_code' => 'CZ',
            ],
            'shipping_address' => null,
        ];
    }
}
