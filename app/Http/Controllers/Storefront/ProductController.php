<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ProductController extends Controller
{
    public function show(Product $product, Request $request): Response
    {
        if (! $product->is_active) {
            abort(404);
        }

        $product->load('category:id,name');

        return Inertia::render('storefront/products/show', [
            'product' => $product,
        ]);
    }
}
