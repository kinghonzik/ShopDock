<?php

namespace App\Support\Storefront;

use App\Lunar\Shipping\ShopDockShippingMethods;
use App\Mail\OrderAwaitingPaymentMail;
use App\Mail\OrderOfflinePaymentInstructionsMail;
use App\Models\LegacySetting;
use App\Models\PaymentMethod;
use App\Models\ShippingMethod;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Lunar\Facades\CartSession;
use Lunar\Facades\Payments;
use Lunar\Facades\ShippingManifest;
use Lunar\Models\Country;
use Lunar\Models\Order;
use Lunar\Models\OrderLine;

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

        $cart = CartSession::current(calculate: true);

        if (! $cart || $cart->lines->isEmpty()) {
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

        $cart->update([
            'meta' => array_merge((array) $cart->meta, [
                'shopdock' => [
                    'shipping_method' => $shippingMethod->handle,
                    'payment_method' => $paymentMethod->handle,
                    'payment' => [
                        'instructions' => $paymentMethod->instructionsText(),
                        'price' => (float) $paymentMethod->price,
                    ],
                    'checkout' => [
                        'email' => $payload['email'],
                        'phone' => $payload['phone'] ?? null,
                        'shipping_same_as_billing' => (bool) $payload['shipping_same_as_billing'],
                    ],
                ],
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

        $order = $cart->createOrder();

        $this->applyCheckoutDetailsToOrder($order, $paymentMethod, $shippingMethod, $payload['note'] ?? null);

        $status = $this->statusForPaymentMethod($paymentMethod);

        Payments::driver('cash-in-hand')
            ->order($order)
            ->withData([
                'authorized' => $status,
                'meta' => array_merge((array) $order->meta, [
                    'shopdock' => array_merge((array) data_get($order->meta, 'shopdock', []), [
                        'status_source' => 'storefront-checkout',
                    ]),
                ]),
            ])
            ->authorize();

        $order->refresh()->loadMissing(['billingAddress', 'shippingAddress', 'lines', 'currency']);

        $this->sendConfirmationMail($order, $paymentMethod, (string) $payload['email']);

        CartSession::forget(false);

        return $order;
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
        $paymentTotal = (int) round(((float) $paymentMethod->price) * 100);

        $order->update([
            'notes' => filled($note) ? trim((string) $note) : null,
            'meta' => array_merge((array) $order->meta, [
                'shopdock' => array_merge((array) data_get($order->meta, 'shopdock', []), [
                    'shipping_method' => $shippingMethod->handle,
                    'payment_method' => $paymentMethod->handle,
                    'shipping' => [
                        'name' => $shippingMethod->label(),
                        'price' => (float) $shippingMethod->price,
                    ],
                    'payment' => [
                        'instructions' => $paymentMethod->instructionsText(),
                        'name' => $paymentMethod->label(),
                        'price' => (float) $paymentMethod->price,
                    ],
                    'payment_total' => $paymentTotal,
                ]),
            ]),
        ]);

        $order->lines()
            ->where('type', 'payment')
            ->delete();

        if ($paymentTotal > 0) {
            OrderLine::query()->create([
                'order_id' => $order->id,
                'purchasable_type' => PaymentMethod::class,
                'purchasable_id' => $paymentMethod->id,
                'type' => 'payment',
                'description' => $paymentMethod->label(),
                'option' => null,
                'identifier' => "shopdock_payment:{$paymentMethod->handle}",
                'unit_price' => $paymentTotal,
                'unit_quantity' => 1,
                'quantity' => 1,
                'sub_total' => $paymentTotal,
                'discount_total' => 0,
                'tax_breakdown' => [],
                'tax_total' => 0,
                'total' => $paymentTotal,
                'notes' => $paymentMethod->instructionsText(),
                'meta' => [
                    'handle' => $paymentMethod->handle,
                ],
            ]);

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
}
