<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\LegacySetting;
use App\Support\Storefront\CartPayload;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Lunar\Facades\CartSession;
use Lunar\Models\Channel;
use Lunar\Models\CustomerGroup;
use Lunar\Models\ProductVariant;

class CartController extends Controller
{
    public function show(): JsonResponse
    {
        $cart = CartSession::current(calculate: true);

        return response()->json([
            'data' => CartPayload::from($cart),
        ]);
    }

    public function storeLine(Request $request): JsonResponse
    {
        $this->ensureShopMode();

        $data = $request->validate([
            'variant_id' => ['required', 'integer'],
            'quantity' => ['nullable', 'integer', 'min:1', 'max:99'],
        ]);

        $variant = ProductVariant::query()
            ->whereKey($data['variant_id'])
            ->whereHas('product', function ($query): void {
                $query
                    ->status('published')
                    ->channel(Channel::getDefault())
                    ->customerGroup(CustomerGroup::getDefault());
            })
            ->first();

        if (! $variant) {
            throw ValidationException::withMessages([
                'variant_id' => ['Vybrana varianta uz neni dostupna.'],
            ]);
        }

        $cart = CartSession::manager()->add(
            purchasable: $variant,
            quantity: (int) ($data['quantity'] ?? 1),
        );

        return response()->json([
            'data' => CartPayload::from($cart),
        ], 201);
    }

    public function updateLine(Request $request, int $lineId): JsonResponse
    {
        $this->ensureShopMode();

        $data = $request->validate([
            'quantity' => ['required', 'integer', 'min:1', 'max:99'],
        ]);

        $cart = CartSession::manager()->updateLine(
            cartLineId: $lineId,
            quantity: (int) $data['quantity'],
        );

        return response()->json([
            'data' => CartPayload::from($cart),
        ]);
    }

    public function destroyLine(int $lineId): JsonResponse
    {
        $this->ensureShopMode();

        $cart = CartSession::manager()->remove($lineId);

        return response()->json([
            'data' => CartPayload::from($cart),
        ]);
    }

    public function clear(): JsonResponse
    {
        $this->ensureShopMode();

        $cart = CartSession::current(calculate: false);

        if ($cart) {
            $cart->clear();
        }

        return response()->json([
            'data' => CartPayload::from($cart),
        ]);
    }

    protected function ensureShopMode(): void
    {
        if (LegacySetting::currentStoreMode() !== LegacySetting::MODE_SHOP) {
            throw ValidationException::withMessages([
                'cart' => ['Objednavkove flow je momentalne vypnute.'],
            ]);
        }
    }
}
