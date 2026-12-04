<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class HomeController extends Controller
{
    public function index(Request $request): Response
    {
        $validated = $request->validate([
            'search' => 'nullable|string|max:100',
            'category' => 'nullable|integer|exists:categories,id',
        ]);

        $searchQuery = trim($validated['search'] ?? '');
        $categoryQuery = $validated['category'] ?? null;

        $products = Product::where('is_active', true)
            ->when($searchQuery !== '', fn ($query) => $query->where(fn ($search) => $search->where('name', 'like', "%{$searchQuery}%")
                ->orWhere('sku', 'like', "%{$searchQuery}%")
            )
            )
            ->when($categoryQuery !== null, fn ($query) => $query->where('category_id', $categoryQuery)
            )
            ->with('category:id,name')
            ->orderBy('name')
            ->orderBy('id')
            ->paginate(12)
            ->withQueryString();

        $categories = Category::select('id', 'name', 'image_path')
            ->withCount([
                'products' => fn ($query) => $query->where('is_active', true),
            ])
            ->orderBy('name')
            ->get();

        return Inertia::render('home', [
            'products' => $products,
            'categories' => $categories,
            'filters' => [
                'search' => $searchQuery,
                'category' => $categoryQuery !== null ? (string) $categoryQuery : null,
            ],
        ]);
    }
}
