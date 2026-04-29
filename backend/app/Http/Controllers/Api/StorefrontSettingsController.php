<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\LegacySetting;
use App\Models\PaymentMethod;
use App\Models\ShippingMethod;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class StorefrontSettingsController extends Controller
{
    public function show(): JsonResponse
    {
        $payload = Cache::remember('storefront.settings.v1', 300, fn () => $this->buildPayload());

        return response()->json(['data' => $payload]);
    }

    protected function buildPayload(): array
    {
        $settings = DB::table('legacy_settings')
            ->select(['key', 'value_type', 'value_text', 'value_json'])
            ->orderBy('key')
            ->get()
            ->keyBy('key');

        $shippingOptions = $this->shippingOptions();
        $paymentOptions = $this->paymentOptions();

        return [
                'social' => [
                    'facebook' => $this->setting($settings, 'linkFacebook'),
                    'instagram' => $this->setting($settings, 'linkInstagram'),
                ],
                'business' => [
                    'company_name' => $this->setting($settings, 'companyName'),
                    'company_legal_name' => $this->setting($settings, 'companyLegalName'),
                    'ico' => $this->setting($settings, 'companyIco'),
                    'dic' => $this->setting($settings, 'companyDic'),
                    'address' => [
                        'street' => $this->setting($settings, 'companyStreet'),
                        'city' => $this->setting($settings, 'companyCity'),
                        'zip' => $this->setting($settings, 'companyZip'),
                        'country' => $this->setting($settings, 'companyCountry'),
                    ],
                    'bank_account' => $this->setting($settings, 'accNumber'),
                    'bank_iban' => $this->setting($settings, 'bankIban'),
                    'bank_bic' => $this->setting($settings, 'bankBic'),
                    'vat_rate' => $this->numericSetting($settings, 'dph'),
                    'price_unit' => $this->setting($settings, 'priceUnit'),
                    'qr_payments_enabled' => $this->booleanSetting($settings, 'qrPaymentsEnabled'),
                    'qr_payment_note' => $this->setting($settings, 'qrPaymentNote'),
                ],
                'contact' => [
                    'phone' => $this->setting($settings, 'contactPhone'),
                    'mail_from' => $this->setting($settings, 'mailFrom'),
                    'notification_emails' => $this->listSetting($settings, 'mails'),
                ],
                'catalogue' => [
                    'mode' => LegacySetting::currentStoreMode(),
                    'new_orders_allowed' => LegacySetting::currentStoreMode() === LegacySetting::MODE_SHOP,
                    'info_message' => $this->setting($settings, 'infoMsg'),
                    'source' => LegacySetting::currentCatalogSource(),
                ],
                'seo' => [
                    'default_title' => $this->setting($settings, 'defaultMetaTitle') ?: $this->setting($settings, 'companyName'),
                    'default_description' => $this->setting($settings, 'defaultMetaDescription') ?: $this->setting($settings, 'infoMsg'),
                ],
                'shipping_methods' => $shippingOptions,
                'payment_methods' => $paymentOptions,
                'shipping_options' => $shippingOptions,
                'payment_options' => $paymentOptions,
        ];
    }

    protected function shippingOptions(): array
    {
        if (Schema::hasTable('shopdock_shipping_methods') && ShippingMethod::query()->exists()) {
            return ShippingMethod::query()
                ->active()
                ->withCount('paymentMethods')
                ->orderBy('position')
                ->orderBy('id')
                ->get()
                ->map(fn (ShippingMethod $method): array => [
                    'handle' => $method->handle,
                    'name' => $method->label(),
                    'description' => $method->descriptionText(),
                    'price' => (float) $method->price,
                    'allowed' => (bool) $method->is_active,
                    'payment_methods_count' => $method->payment_methods_count,
                ])
                ->values()
                ->all();
        }

        return DB::table('legacy_shipping_options')
            ->select(['legacy_id', 'name', 'price', 'allowed', 'hint'])
            ->orderBy('id')
            ->get()
            ->map(fn (object $option): array => [
                'handle' => $option->legacy_id,
                'name' => $option->name,
                'description' => $option->hint,
                'price' => $option->price !== null ? (float) $option->price : null,
                'allowed' => (bool) $option->allowed,
            ])
            ->values()
            ->all();
    }

    protected function paymentOptions(): array
    {
        if (Schema::hasTable('shopdock_payment_methods') && PaymentMethod::query()->exists()) {
            return PaymentMethod::query()
                ->active()
                ->with(['shippingMethods' => fn ($query) => $query->where('is_active', true)->select('shopdock_shipping_methods.id', 'handle')])
                ->orderBy('position')
                ->orderBy('id')
                ->get()
                ->map(fn (PaymentMethod $method): array => [
                    'handle' => $method->handle,
                    'name' => $method->label(),
                    'description' => $method->descriptionText(),
                    'instructions' => $method->instructionsText(),
                    'price' => (float) $method->price,
                    'allowed' => (bool) $method->is_active,
                    'shipping_methods' => $method->shippingMethods
                        ->pluck('handle')
                        ->values()
                        ->all(),
                ])
                ->values()
                ->all();
        }

        return DB::table('legacy_payment_options')
            ->select(['legacy_id', 'name', 'price', 'allowed', 'hint'])
            ->orderBy('id')
            ->get()
            ->map(fn (object $option): array => [
                'handle' => $option->legacy_id,
                'name' => $option->name,
                'description' => $option->hint,
                'instructions' => $option->hint,
                'price' => $option->price !== null ? (float) $option->price : null,
                'allowed' => (bool) $option->allowed,
                'shipping_methods' => [],
            ])
            ->values()
            ->all();
    }

    protected function setting(Collection $settings, string $key): mixed
    {
        $row = $settings->get($key);

        if (! $row) {
            return null;
        }

        return match ($row->value_type) {
            'json' => json_decode((string) $row->value_json, true),
            'boolean' => filter_var($row->value_text, FILTER_VALIDATE_BOOL, FILTER_NULL_ON_FAILURE),
            'number' => is_numeric($row->value_text) ? $row->value_text + 0 : null,
            default => $row->value_text,
        };
    }

    protected function booleanSetting(Collection $settings, string $key): ?bool
    {
        $value = $this->setting($settings, $key);

        return $value === null ? null : (bool) $value;
    }

    protected function numericSetting(Collection $settings, string $key): int|float|null
    {
        $value = $this->setting($settings, $key);

        return is_numeric($value) ? $value + 0 : null;
    }

    /**
     * @return array<int, string>
     */
    protected function listSetting(Collection $settings, string $key): array
    {
        $value = $this->setting($settings, $key);

        if (is_array($value)) {
            return array_values(array_filter(array_map('trim', $value)));
        }

        if (! is_string($value) || blank($value)) {
            return [];
        }

        return collect(preg_split('/[\r\n,;]+/', $value) ?: [])
            ->map(fn (string $item) => trim($item))
            ->filter()
            ->values()
            ->all();
    }
}
