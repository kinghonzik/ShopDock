<?php

namespace App\Support\Storefront;

use App\Lunar\Shipping\ShopDockShippingMethods;
use App\Mail\OrderAwaitingPaymentMail;
use App\Mail\OrderOfflinePaymentInstructionsMail;
use App\Models\LegacySetting;
use App\Models\PaymentMethod;
use App\Models\ShippingMethod;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Lunar\Exceptions\DisallowMultipleCartOrdersException;
use Lunar\Facades\CartSession;
use Lunar\Facades\Payments;
use Lunar\Facades\ShippingManifest;
use Lunar\Models\Cart;
use Lunar\Models\Country;
use Lunar\Models\Order;

class CheckoutProcessor
{
    /**
     * @param  array<string, mixed>  $payload
     */
    public function place(array $payload): Order
    {
        if (LegacySetting::currentStoreMode() !== LegacySetting::MODE_SHOP) {
            throw ValidationException::withMessages([
                'checkout' => ['Objednavkove flow je momentalne vypnute.'],
            ]);
        }

        $cartId = $this->resolveCheckoutCartId();
        ['order' => $order, 'paymentMethod' => $paymentMethod] = DB::transaction(function () use ($cartId, $payload): array {
            $cart = $this->lockCheckoutCart($cartId);

            if (! $cart) {
                throw ValidationException::withMessages([
                    'cart' => ['Kosik je prazdny.'],
                ]);
            }

            if ($cart->hasCompletedOrders()) {
                throw ValidationException::withMessages([
                    'checkout' => ['Tento kosik uz byl odeslany.'],
                ]);
            }

            if ($cart->lines->isEmpty()) {
                throw ValidationException::withMessages([
                    'cart' => ['Kosik je prazdny.'],
                ]);
            }

            $shippingMethod = ShippingMethod::query()
                ->active()
                ->firstWhere('handle', $payload['shipping_method']);

            if (! $shippingMethod) {
                throw ValidationException::withMessages([
                    'shipping_method' => ['Vyberte platnou dopravu.'],
                ]);
            }

            $paymentMethod = PaymentMethod::query()
                ->active()
                ->whereHas('shippingMethods', fn ($query) => $query->where('shopdock_shipping_methods.id', $shippingMethod->id))
                ->firstWhere('handle', $payload['payment_method']);

            if (! $paymentMethod) {
                throw ValidationException::withMessages([
                    'payment_method' => ['Vyberte platnou platbu pro zvolenou dopravu.'],
                ]);
            }

            if ($user = Auth::guard('web')->user()) {
                if ($customer = $user->latestCustomer()) {
                    $cart->setCustomer($customer);
                }
            }

            $billingAddress = $this->makeAddressPayload(
                data: (array) $payload['billing_address'],
                email: (string) $payload['email'],
                phone: $payload['phone'] ?? null,
            );

            $shippingAddress = $payload['shipping_same_as_billing']
                ? $billingAddress
                : $this->makeAddressPayload(
                    data: (array) $payload['shipping_address'],
                    email: (string) $payload['email'],
                    phone: $payload['phone'] ?? null,
                );

            $cart->setBillingAddress($billingAddress);
            $cart->setShippingAddress($shippingAddress);

            $shopdockMeta = array_merge(
                $this->normalizedShopdockMeta(data_get($cart->meta, 'shopdock', [])),
                [
                    'shipping_method' => $shippingMethod->handle,
                    'shipping_method_name' => $shippingMethod->label(),
                    'shipping_price' => (float) $shippingMethod->price,
                    'payment_method' => $paymentMethod->handle,
                    'payment_method_name' => $paymentMethod->label(),
                    'payment_price' => (float) $paymentMethod->price,
                    'payment_instructions' => $paymentMethod->instructionsText(),
                    'checkout_email' => (string) $payload['email'],
                    'checkout_phone' => $payload['phone'] ?? null,
                    'shipping_same_as_billing' => (bool) $payload['shipping_same_as_billing'],
                ],
            );

            $cart->update([
                'meta' => array_merge((array) $cart->meta, [
                    'shopdock' => $shopdockMeta,
                ]),
            ]);

            $shippingOption = ShippingManifest::getOption(
                $cart,
                ShopDockShippingMethods::identifier($shippingMethod->handle)
            );

            if (! $shippingOption) {
                throw ValidationException::withMessages([
                    'shipping_method' => ['Zvolenou dopravu se nepodarilo nacist do kosiku.'],
                ]);
            }

            $cart->setShippingOption($shippingOption);
            $cart->recalculate();

            try {
                $order = $cart->createOrder();
            } catch (DisallowMultipleCartOrdersException) {
                throw ValidationException::withMessages([
                    'checkout' => ['Tento kosik uz byl odeslany.'],
                ]);
            }

            $this->applyCheckoutDetailsToOrder($order, $paymentMethod, $shippingMethod, $payload['note'] ?? null);

            $status = $this->statusForPaymentMethod($paymentMethod);

            Payments::driver('cash-in-hand')
                ->order($order)
                ->withData([
                    'authorized' => $status,
                    'meta' => array_merge((array) $order->meta, [
                        'shopdock' => array_merge($this->normalizedShopdockMeta(data_get($order->meta, 'shopdock', [])), [
                            'status_source' => 'storefront-checkout',
                        ]),
                    ]),
                ])
                ->authorize();

            return [
                'order' => $order->refresh()->loadMissing(['billingAddress', 'shippingAddress', 'lines', 'currency']),
                'paymentMethod' => $paymentMethod,
            ];
        });

        $this->sendConfirmationMail($order, $paymentMethod, (string) $payload['email']);

        CartSession::forget(false);

        return $order;
    }

    protected function resolveCheckoutCartId(): ?int
    {
        $cartId = session()->get(config('lunar.cart_session.session_key'));

        if (! $cartId && ($user = Auth::guard('web')->user())) {
            $cartId = $user->carts()->active()->first()?->id;
        }

        return $cartId ? (int) $cartId : null;
    }

    protected function lockCheckoutCart(?int $cartId): ?Cart
    {
        if (! $cartId) {
            return null;
        }

        $cart = Cart::query()
            ->lockForUpdate()
            ->find($cartId);

        if (! $cart) {
            return null;
        }

        $cart->load(config('lunar.cart.eager_load', []));

        return $cart;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function makeAddressPayload(array $data, string $email, mixed $phone): array
    {
        return [
            'country_id' => $this->resolveCountryId($data['country_code'] ?? null),
            'first_name' => trim((string) ($data['first_name'] ?? '')),
            'last_name' => trim((string) ($data['last_name'] ?? '')),
            'company_name' => filled($data['company_name'] ?? null) ? trim((string) $data['company_name']) : null,
            'line_one' => trim((string) ($data['line_one'] ?? '')),
            'line_two' => filled($data['line_two'] ?? null) ? trim((string) $data['line_two']) : null,
            'city' => trim((string) ($data['city'] ?? '')),
            'postcode' => trim((string) ($data['postcode'] ?? '')),
            'contact_email' => $email,
            'contact_phone' => filled($phone) ? trim((string) $phone) : null,
        ];
    }

    protected function resolveCountryId(mixed $countryCode): int
    {
        $normalized = strtoupper(trim((string) $countryCode));

        $country = Country::query()
            ->when($normalized !== '', function ($query) use ($normalized): void {
                $query->where(function ($countryQuery) use ($normalized): void {
                    $countryQuery
                        ->where('iso2', $normalized)
                        ->orWhere('iso3', $normalized);
                });
            })
            ->first();

        $country ??= Country::query()->firstWhere('iso2', 'CZ');
        $country ??= Country::query()->firstWhere('iso3', 'CZE');
        $country ??= Country::query()->first();

        if (! $country) {
            throw ValidationException::withMessages([
                'country' => ['V Lunaru neni nastavena zadna zeme.'],
            ]);
        }

        return $country->id;
    }

    protected function statusForPaymentMethod(PaymentMethod $paymentMethod): string
    {
        return in_array($paymentMethod->handle, ['bankovni-prevod', 'qr-platba'], true)
            ? 'payment-offline'
            : 'awaiting-payment';
    }

    protected function applyCheckoutDetailsToOrder(Order $order, PaymentMethod $paymentMethod, ShippingMethod $shippingMethod, mixed $note): void
    {
        $paymentTotal = StorefrontAmount::fromDecimal($paymentMethod->price, $order->currency);
        $shopdockMeta = array_merge(
            $this->normalizedShopdockMeta(data_get($order->meta, 'shopdock', [])),
            [
                'shipping_method' => $shippingMethod->handle,
                'shipping_method_name' => $shippingMethod->label(),
                'shipping_price' => (float) $shippingMethod->price,
                'payment_method' => $paymentMethod->handle,
                'payment_method_name' => $paymentMethod->label(),
                'payment_price' => (float) $paymentMethod->price,
                'payment_instructions' => $paymentMethod->instructionsText(),
                'payment_total' => $paymentTotal,
            ],
        );

        $order->update([
            'notes' => filled($note) ? trim((string) $note) : null,
            'meta' => array_merge((array) $order->meta, [
                'shopdock' => $shopdockMeta,
            ]),
        ]);

        if ($paymentTotal > 0) {
            $order->update([
                'total' => $order->total->value + $paymentTotal,
            ]);
        }
    }

    protected function sendConfirmationMail(Order $order, PaymentMethod $paymentMethod, string $email): void
    {
        if (blank($email)) {
            return;
        }

        $content = $paymentMethod->instructionsText();

        if ($order->status === 'payment-offline') {
            Mail::to($email)->send(new OrderOfflinePaymentInstructionsMail($order, $content));

            return;
        }

        Mail::to($email)->send(new OrderAwaitingPaymentMail($order, $content));
    }

    /**
     * @param  array<string, mixed>  $meta
     * @return array<string, scalar|null>
     */
    protected function normalizedShopdockMeta(array $meta): array
    {
        $normalized = [];

        foreach ($meta as $key => $value) {
            if (is_scalar($value) || $value === null) {
                $normalized[$key] = $value;
            }
        }

        $shipping = data_get($meta, 'shipping');
        if (is_array($shipping)) {
            $normalized['shipping_method_name'] ??= $this->nullableString($shipping['name'] ?? null);
            $normalized['shipping_price'] ??= $this->nullableFloat($shipping['price'] ?? null);
        }

        $payment = data_get($meta, 'payment');
        if (is_array($payment)) {
            $normalized['payment_method_name'] ??= $this->nullableString($payment['name'] ?? null);
            $normalized['payment_price'] ??= $this->nullableFloat($payment['price'] ?? null);
            $normalized['payment_instructions'] ??= $this->nullableString($payment['instructions'] ?? null);
        }

        $checkout = data_get($meta, 'checkout');
        if (is_array($checkout)) {
            $normalized['checkout_email'] ??= $this->nullableString($checkout['email'] ?? null);
            $normalized['checkout_phone'] ??= $this->nullableString($checkout['phone'] ?? null);
            $normalized['shipping_same_as_billing'] ??= array_key_exists('shipping_same_as_billing', $checkout)
                ? (bool) $checkout['shipping_same_as_billing']
                : null;
        }

        return $normalized;
    }

    protected function nullableString(mixed $value): ?string
    {
        if (! is_scalar($value) || $value === '') {
            return null;
        }

        return (string) $value;
    }

    protected function nullableFloat(mixed $value): ?float
    {
        if (! is_numeric($value)) {
            return null;
        }

        return (float) $value;
    }
}
