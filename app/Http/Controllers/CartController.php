<?php

namespace App\Http\Controllers;

use App\Http\Requests\Cart\ResolveCartRequest;
use App\Models\Product;
use Illuminate\Http\JsonResponse;

class CartController extends Controller
{
    public function resolve(ResolveCartRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $items = $validated['items'];

        $productIds = array_column($items, 'product_id');

        $products = Product::select(
            'id',
            'name',
            'price',
            'available_stock',
            'image_path',
        )
            ->whereIn('id', $productIds)
            ->where('is_active', true)
            ->get()
            ->keyBy('id');

        $resolvedItems = [];
        $subtotalCents = 0;
        $itemsReady = $items !== [];

        foreach ($items as $item) {
            $productId = (int) $item['product_id'];
            $quantity = (int) $item['quantity'];

            $product = $products->get($productId);

            if ($product === null) {
                $resolvedItems[] = [
                    'product_id' => $productId,
                    'quantity' => $quantity,
                    'name' => null,
                    'image_path' => null,
                    'unit_price_cents' => null,
                    'line_total_cents' => null,
                    'available_stock' => 0,
                    'status' => 'unavailable',
                ];

                $itemsReady = false;

                continue;
            }

            // Product::price uses the decimal:2 cast.
            $unitPriceCents = (int) str_replace('.', '', $product->price);
            $lineTotalCents = $unitPriceCents * $quantity;

            $status = 'available';

            if ($product->available_stock <= 0) {
                $status = 'out_of_stock';
            } elseif ($quantity > $product->available_stock) {
                $status = 'insufficient_stock';
            }

            if ($status === 'available') {
                $subtotalCents += $lineTotalCents;
            } else {
                $itemsReady = false;
            }

            $resolvedItems[] = [
                'product_id' => $product->id,
                'quantity' => $quantity,
                'name' => $product->name,
                'image_path' => $product->image_path,
                'unit_price_cents' => $unitPriceCents,
                'line_total_cents' => $lineTotalCents,
                'available_stock' => $product->available_stock,
                'status' => $status,
            ];
        }

        return response()->json([
            'items' => $resolvedItems,
            'subtotal_cents' => $subtotalCents,
            'items_ready' => $itemsReady,
        ]);
    }
}
