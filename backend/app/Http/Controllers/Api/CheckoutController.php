<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Support\Storefront\CheckoutProcessor;
use App\Support\Storefront\OrderPayload;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CheckoutController extends Controller
{
    public function store(Request $request, CheckoutProcessor $checkoutProcessor): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email:rfc'],
            'phone' => ['nullable', 'string', 'max:50'],
            'shipping_method' => ['required', 'string', 'max:255'],
            'payment_method' => ['required', 'string', 'max:255'],
            'shipping_same_as_billing' => ['required', 'boolean'],
            'note' => ['nullable', 'string', 'max:2000'],
            'billing_address.first_name' => ['required', 'string', 'max:255'],
            'billing_address.last_name' => ['required', 'string', 'max:255'],
            'billing_address.company_name' => ['nullable', 'string', 'max:255'],
            'billing_address.line_one' => ['required', 'string', 'max:255'],
            'billing_address.line_two' => ['nullable', 'string', 'max:255'],
            'billing_address.city' => ['required', 'string', 'max:255'],
            'billing_address.postcode' => ['required', 'string', 'max:50'],
            'billing_address.country_code' => ['nullable', 'string', 'max:3'],
            'shipping_address.first_name' => ['nullable', 'string', 'max:255'],
            'shipping_address.last_name' => ['nullable', 'string', 'max:255'],
            'shipping_address.company_name' => ['nullable', 'string', 'max:255'],
            'shipping_address.line_one' => ['nullable', 'string', 'max:255'],
            'shipping_address.line_two' => ['nullable', 'string', 'max:255'],
            'shipping_address.city' => ['nullable', 'string', 'max:255'],
            'shipping_address.postcode' => ['nullable', 'string', 'max:50'],
            'shipping_address.country_code' => ['nullable', 'string', 'max:3'],
        ]);

        $order = $checkoutProcessor->place($data);

        return response()->json([
            'data' => OrderPayload::from($order),
        ], 201);
    }
}
