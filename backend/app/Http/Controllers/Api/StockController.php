<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Lunar\Models\ProductVariant;

class StockController extends Controller
{
    protected const UNLIMITED_QTY = 9999;

    protected const MAX_IDS_PER_REQUEST = 200;

    public function show(Request $request): JsonResponse
    {
        $productIds = $this->parseIds($request->query('products'));
        $variantIds = $this->parseIds($request->query('variants'));

        return response()->json([
            'products' => $productIds === [] ? (object) [] : $this->productStock($productIds),
            'variants' => $variantIds === [] ? (object) [] : $this->variantStock($variantIds),
        ])->header('Cache-Control', 'public, max-age=15');
    }

    protected function parseIds(mixed $value): array
    {
        if ($value === null || $value === '') {
            return [];
        }

        $raw = is_array($value) ? implode(',', $value) : (string) $value;

        return collect(explode(',', $raw))
            ->map(fn ($id) => (int) trim((string) $id))
            ->filter(fn (int $id) => $id > 0)
            ->unique()
            ->take(self::MAX_IDS_PER_REQUEST)
            ->values()
            ->all();
    }

    /**
     * @param  array<int, int>  $productIds
     * @return array<string, array{status: string, qty: int}>
     */
    protected function productStock(array $productIds): array
    {
        $rows = DB::table((new ProductVariant)->getTable())
            ->select(['product_id', 'stock', 'purchasable', 'backorder'])
            ->whereIn('product_id', $productIds)
            ->get();

        $byProduct = $rows->groupBy('product_id');
        $result = [];

        foreach ($productIds as $id) {
            $variants = $byProduct->get($id, collect());
            $totalStock = 0;
            $hasInStock = false;
            $hasBackorder = false;
            $hasUnlimited = false;

            foreach ($variants as $v) {
                $stock = (int) $v->stock;
                $isAlways = $v->purchasable === 'always';

                if ($isAlways) {
                    $hasInStock = true;
                    $hasUnlimited = true;
                    continue;
                }

                if ($stock > 0) {
                    $hasInStock = true;
                    $totalStock += $stock;
                } elseif ((int) $v->backorder > 0) {
                    $hasBackorder = true;
                }
            }

            if ($hasInStock) {
                $status = 'in_stock';
                $qty = $hasUnlimited ? self::UNLIMITED_QTY : $totalStock;
            } elseif ($hasBackorder) {
                $status = 'backorder';
                $qty = 0;
            } else {
                $status = 'out_of_stock';
                $qty = 0;
            }

            $result[(string) $id] = [
                'status' => $status,
                'qty' => $qty,
            ];
        }

        return $result;
    }

    /**
     * @param  array<int, int>  $variantIds
     * @return array<string, array{status: string, qty: int}>
     */
    protected function variantStock(array $variantIds): array
    {
        $rows = DB::table((new ProductVariant)->getTable())
            ->select(['id', 'stock', 'purchasable', 'backorder'])
            ->whereIn('id', $variantIds)
            ->get();

        $result = [];

        foreach ($rows as $v) {
            $stock = (int) $v->stock;
            $isAlways = $v->purchasable === 'always';

            if ($isAlways) {
                $status = 'in_stock';
                $qty = self::UNLIMITED_QTY;
            } elseif ($stock > 0) {
                $status = 'in_stock';
                $qty = $stock;
            } elseif ((int) $v->backorder > 0) {
                $status = 'backorder';
                $qty = 0;
            } else {
                $status = 'out_of_stock';
                $qty = 0;
            }

            $result[(string) $v->id] = [
                'status' => $status,
                'qty' => $qty,
            ];
        }

        return $result;
    }
}
