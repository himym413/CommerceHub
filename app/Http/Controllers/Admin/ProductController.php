<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreProductRequest;
use App\Http\Requests\Admin\UpdateProductRequest;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class ProductController extends Controller
{
    public function index(Request $request): Response
    {
        $validated = $request->validate([
            'search' => 'nullable|string|max:100',
            'category' => 'nullable|integer|exists:categories,id',
            'status' => 'nullable|boolean',
        ]);

        $searchQuery = trim($validated['search'] ?? '');
        $categoryQuery = $validated['category'] ?? null;
        $statusQuery = $validated['status'] ?? null;

        $products = Product::when(
            $searchQuery !== '',
            fn ($query) => $query
                ->where(
                    fn ($search) => $search
                        ->where('name', 'like', "%{$searchQuery}%")
                        ->orWhere('sku', 'like', "%{$searchQuery}%")
                )
        )
            ->when(
                $categoryQuery !== null,
                fn ($query) => $query
                    ->where('category_id', $categoryQuery)
            )
            ->when(
                $statusQuery !== null,
                fn ($query) => $query
                    ->where('is_active', $statusQuery)
            )
            ->with('category:id,name')
            ->orderBy('name')
            ->orderBy('id')
            ->paginate(12)
            ->withQueryString();

        $categories = Category::select('id', 'name')->orderBy('name')->get();

        return Inertia::render('admin/products/index', [
            'products' => $products,
            'categories' => $categories,
            'filters' => [
                'search' => $searchQuery,
                'category' => $categoryQuery !== null ? (string) $categoryQuery : null,
                'status' => $statusQuery !== null ? (bool) $statusQuery : null,
            ],
        ]);
    }

    public function create(): Response
    {
        $categories = Category::select('id', 'name')
            ->orderBy('name')
            ->get();

        return Inertia::render('admin/products/create', [
            'categories' => $categories,
        ]);
    }

    public function store(StoreProductRequest $request): RedirectResponse
    {
        $data = $request->validated();
        unset($data['image']);

        if ($request->hasFile('image')) {
            $data['image_path'] = $request->file('image')->store('products', 'public');
        }

        $imagePath = $data['image_path'] ?? null;

        try {
            Product::create($data);
        } catch (Throwable $exception) {
            if ($imagePath !== null) {
                Storage::disk('public')->delete($imagePath);
            }

            throw $exception;
        }

        return redirect()->route('admin.products');
    }

    public function edit(Product $product): Response
    {
        $categories = Category::select('id', 'name')
            ->orderBy('name')
            ->get();

        return Inertia::render('admin/products/edit', [
            'product' => $product,
            'categories' => $categories,
        ]);
    }

    public function update(UpdateProductRequest $request, Product $product): RedirectResponse
    {
        $data = $request->validated();
        unset($data['image']);

        $oldImagePath = $product->image_path;

        if ($request->hasFile('image')) {
            $data['image_path'] = $request->file('image')->store('products', 'public');
        }

        $newImagePath = $data['image_path'] ?? null;

        try {
            $product->update($data);
        } catch (Throwable $exception) {
            if ($newImagePath !== null) {
                Storage::disk('public')->delete($newImagePath);
            }

            throw $exception;
        }

        if (
            $newImagePath !== null
            && is_string($oldImagePath)
            && trim($oldImagePath) !== ''
            && $oldImagePath !== $newImagePath
        ) {
            Storage::disk('public')->delete($oldImagePath);
        }

        return redirect()->route('admin.products');
    }

    public function destroy(Product $product): RedirectResponse
    {
        $imagePath = $product->image_path;

        $product->delete();

        if ($imagePath !== null) {
            Storage::disk('public')->delete($imagePath);
        }

        return redirect()->route('admin.products');
    }
}
