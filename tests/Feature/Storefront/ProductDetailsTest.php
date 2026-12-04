<?php

use App\Models\Category;
use App\Models\Product;
use Inertia\Testing\AssertableInertia as Assert;

test('guests can view an active product', function () {
    $category = Category::factory()->create();

    $product = Product::factory()->create([
        'category_id' => $category->id,
        'is_active' => true,
    ]);

    $this->get(route('products.show', ['product' => $product->id]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('storefront/products/show')
            ->has('product')
            ->where('product.id', $product->id)
            ->where('product.name', $product->name)
            ->where('product.price', $product->price)
            ->where('product.category.id', $category->id)
            ->where('product.category.name', $category->name)
        );
});

test('inactive products return 404', function () {
    $category = Category::factory()->create();

    $product = Product::factory()->create([
        'category_id' => $category->id,
        'is_active' => false,
    ]);

    $this->get(route('products.show', ['product' => $product->id]))
        ->assertNotFound();
});

test('nonexistent products return 404', function () {
    $this->get(route('products.show', ['product' => 1]))
        ->assertNotFound();
});

test('active out of stock products return 200', function () {
    $category = Category::factory()->create();

    $product = Product::factory()->create([
        'category_id' => $category->id,
        'is_active' => true,
        'available_stock' => 0,
    ]);

    $this->get(route('products.show', ['product' => $product->id]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('storefront/products/show')
            ->where('product.id', $product->id)
            ->where('product.available_stock', 0)
        );
});

test('products without image or description return 200', function () {
    $category = Category::factory()->create();

    $product = Product::factory()->create([
        'category_id' => $category->id,
        'is_active' => true,
        'description' => null,
        'image_path' => null,
    ]);

    $this->get(route('products.show', ['product' => $product->id]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('storefront/products/show')
            ->has('product')
            ->where('product.description', null)
            ->where('product.image_path', null)
        );
});
