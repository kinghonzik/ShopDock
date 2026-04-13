<?php

namespace App\Http\Resources\Storefront;

use App\Support\Storefront\ProductPayload;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProductDetailResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return ProductPayload::detail($this->resource);
    }
}
