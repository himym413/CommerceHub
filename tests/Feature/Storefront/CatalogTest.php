<?php

use App\Models\Category;
use App\Models\Product;
use Inertia\Testing\AssertableInertia as Assert;

test('guest can view the homepage', function () {
    $this->get('/')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('home')
            ->has('products.data')
            ->has('categories')
            ->where('filters.search', '')
            ->where('filters.category', null));
});

test('active products are displayed, inactive products are hidden', function () {
    $category = Category::factory()->create();

    $activeProduct = Product::factory()->create([
        'is_active' => true,
        'category_id' => $category->id,
    ]);

    Product::factory()->create([
        'is_active' => false,
        'category_id' => $category->id,
    ]);

    $this->get('/')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('home')
            ->has('products.data', 1)
            ->where('products.data.0.id', $activeProduct->id)
            ->where('products.data.0.category.id', $category->id)
            ->where('products.data.0.category.name', $category->name)
        );
});

test('active products out of stock are visible', function () {
    $category = Category::factory()->create();

    $activeOutOfStockProduct = Product::factory()->create([
        'category_id' => $category->id,
        'is_active' => true,
        'available_stock' => 0,
    ]);

    $this->get('/')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('home')
            ->has('products.data', 1)
            ->where('products.data.0.id', $activeOutOfStockProduct->id)
            ->where('products.data.0.category.id', $category->id)
            ->where('products.data.0.available_stock', 0)
        );
});

test('search matches product names and SKUs', function (
    string $search,
    string $expectedSku,
) {
    $category = Category::factory()->create();

    Product::factory()->create([
        'category_id' => $category->id,
        'name' => 'Product Name',
        'sku' => 'PRO-001',
        'is_active' => true,
    ]);

    Product::factory()->create([
        'category_id' => $category->id,
        'name' => 'Another Product Name',
        'sku' => 'PRO-002',
        'is_active' => true,
    ]);

    $this->get(route('home', ['search' => $search]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('home')
            ->has('products.data', 1)
            ->where('products.data.0.sku', $expectedSku)
            ->where('filters.search', $search)
        );
})->with([
    'partial product name' => ['Another', 'PRO-002'],
    'partial product sku' => ['001', 'PRO-001'],
]);

test('inactive product with matching SKU stays hidden', function () {
    $category = Category::factory()->create();

    Product::factory()->create([
        'category_id' => $category->id,
        'name' => 'Product Name',
        'sku' => 'PRO-001',
        'is_active' => false,
    ]);

    $this->get(route('home', ['search' => 'PRO-001']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('home')
            ->has('products.data', 0)
            ->where('filters.search', 'PRO-001')
        );
});

test('category filtering returns correct products', function () {
    $category1 = Category::factory()->create();
    $category2 = Category::factory()->create();

    $product1 = Product::factory()->create([
        'category_id' => $category1->id,
        'sku' => 'PRO-001',
        'is_active' => true,
    ]);

    Product::factory()->create([
        'category_id' => $category2->id,
        'sku' => 'PRO-002',
        'is_active' => true,
    ]);

    $this->get(route('home', ['category' => $category1->id]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('home')
            ->has('products.data', 1)
            ->where('products.data.0.id', $product1->id)
            ->where('filters.category', (string) $category1->id)
        );
});

test('combined search and category filtering returns correct products', function () {
    $category1 = Category::factory()->create();
    $category2 = Category::factory()->create();

    $product1 = Product::factory()->create([
        'category_id' => $category1->id,
        'name' => 'Product Name',
        'sku' => 'PRO-001',
        'is_active' => true,
    ]);

    Product::factory()->create([
        'category_id' => $category1->id,
        'name' => 'New Name',
        'sku' => 'PRO-002',
        'is_active' => true,
    ]);

    Product::factory()->create([
        'category_id' => $category2->id,
        'name' => 'Another Product Name',
        'sku' => 'PRO-003',
        'is_active' => true,
    ]);

    $this->get(route('home', [
        'search' => 'Product',
        'category' => $category1->id,
    ]))->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('home')
            ->has('products.data', 1)
            ->where('products.data.0.id', $product1->id)
            ->where('products.data.0.category.id', $category1->id)
            ->where('filters.search', 'Product')
            ->where('filters.category', (string) $category1->id)
        );
});

test('no matches return an empty product list', function () {
    $category = Category::factory()->create();

    Product::factory()->create([
        'category_id' => $category->id,
        'name' => 'Product Name',
        'is_active' => true,
    ]);

    $this->get(route('home', [
        'search' => 'Something',
        'category' => $category->id,
    ]))->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('home')
            ->has('products.data', 0)
            ->where('filters.search', 'Something')
            ->where('filters.category', (string) $category->id)
        );
});

test('category options remain available when products are filtered', function () {
    $category1 = Category::factory()->create([
        'name' => 'Beverages',
    ]);
    $category2 = Category::factory()->create([
        'name' => 'Pantry',
    ]);

    $product1 = Product::factory()->create([
        'category_id' => $category1->id,
        'name' => 'Product Name',
        'is_active' => true,
    ]);

    Product::factory()->create([
        'category_id' => $category2->id,
        'name' => 'Another Product Name',
        'is_active' => true,
    ]);

    $this->get(route('home', [
        'category' => $category1->id,
    ]))->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('home')
            ->has('products.data', 1)
            ->where('products.data.0.id', $product1->id)
            ->where('filters.category', (string) $category1->id)
            ->has('categories', 2)
            ->where('categories.0.id', $category1->id)
            ->where('categories.1.id', $category2->id)
        );
});

test('invalid search and category parameters produce validation errors', function () {
    $category = Category::factory()->create();

    $this->get(route('home', [
        'search' => str_repeat('a', 101),
    ]))->assertSessionHasErrors('search');

    $this->get(route('home', [
        'category' => $category->id + 1,
    ]))->assertSessionHasErrors('category');

    $this->get(route('home', [
        'category' => 'invalid',
    ]))->assertSessionHasErrors('category');
});

test('pagination displays correct amount of products', function () {
    $category = Category::factory()->create();

    Product::factory(13)->create([
        'category_id' => $category->id,
        'is_active' => true,
    ]);

    Product::factory()->create([
        'category_id' => $category->id,
        'is_active' => false,
    ]);

    $this->get(route('home'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('home')
            ->has('products.data', 12)
            ->where('products.total', 13)
            ->where('products.current_page', 1)
            ->where('products.last_page', 2)
            ->where('products.prev_page_url', null)
        );

    $this->get(route('home', ['page' => 2]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('home')
            ->has('products.data', 1)
            ->where('products.total', 13)
            ->where('products.current_page', 2)
            ->where('products.last_page', 2)
            ->where('products.next_page_url', null)
        );
});

test('pagination links preserve search and category filters', function () {
    $category = Category::factory()->create();

    Product::factory(13)->create([
        'category_id' => $category->id,
        'name' => 'Product Name',
        'is_active' => true,
    ]);

    $this->get(route('home', [
        'search' => 'Product',
        'category' => $category->id,
    ]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('home')
            ->has('products.data', 12)
            ->where('products.total', 13)
            ->where('products.next_page_url', function ($url) use ($category) {
                if (! is_string($url)) {
                    return false;
                }

                parse_str(
                    parse_url($url, PHP_URL_QUERY) ?? '',
                    $parameters,
                );

                return ($parameters['search'] ?? null) === 'Product'
                    && ($parameters['category'] ?? null) === (string) $category->id
                    && ($parameters['page'] ?? null) === '2';
            })
        );
});

test('default sort is alphabetical order', function () {
    $product1 = Product::factory()->create([
        'name' => 'A starting name',
        'is_active' => true,
    ]);

    $product2 = Product::factory()->create([
        'name' => 'C starting name',
        'is_active' => true,
    ]);

    $product3 = Product::factory()->create([
        'name' => 'B starting name',
        'is_active' => true,
    ]);

    $this->get(route('home'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('home')
            ->has('products.data', 3)
            ->where('products.data.0.id', $product1->id)
            ->where('products.data.1.id', $product3->id)
            ->where('products.data.2.id', $product2->id)
            ->where('filters.sort', 'name_asc')
        );
});

test('price ascending and descending sort options correctly display products', function () {
    $product1 = Product::factory()->create([
        'price' => 5.00,
        'is_active' => true,
    ]);

    $product2 = Product::factory()->create([
        'price' => 2.00,
        'is_active' => true,
    ]);

    $product3 = Product::factory()->create([
        'price' => 10.00,
        'is_active' => true,
    ]);

    $this->get(route('home', ['sort' => 'price_asc']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('home')
            ->has('products.data', 3)
            ->where('products.data.0.id', $product2->id)
            ->where('products.data.1.id', $product1->id)
            ->where('products.data.2.id', $product3->id)
            ->where('filters.sort', 'price_asc')
        );

    $this->get(route('home', ['sort' => 'price_desc']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('home')
            ->has('products.data', 3)
            ->where('products.data.0.id', $product3->id)
            ->where('products.data.1.id', $product1->id)
            ->where('products.data.2.id', $product2->id)
            ->where('filters.sort', 'price_desc')
        );
});

test('products with same price are ordered by id', function () {
    $product1 = Product::factory()->create([
        'name' => 'C starting name',
        'price' => 2.00,
        'is_active' => true,
    ]);

    $product2 = Product::factory()->create([
        'name' => 'B starting name',
        'price' => 5.00,
        'is_active' => true,
    ]);

    $product3 = Product::factory()->create([
        'name' => 'A starting name',
        'price' => 2.00,
        'is_active' => true,
    ]);

    $this->get(route('home', ['sort' => 'price_asc']))
        ->assertOk()
        ->assertInertia(
            fn (Assert $page) => $page
                ->component('home')
                ->has('products.data', 3)
                ->where('products.data.0.id', $product1->id)
                ->where('products.data.1.id', $product3->id)
                ->where('products.data.2.id', $product2->id)
                ->where('filters.sort', 'price_asc')
        );

    $this->get(route('home', ['sort' => 'price_desc']))
        ->assertOk()
        ->assertInertia(
            fn (Assert $page) => $page
                ->component('home')
                ->has('products.data', 3)
                ->where('products.data.0.id', $product2->id)
                ->where('products.data.1.id', $product1->id)
                ->where('products.data.2.id', $product3->id)
                ->where('filters.sort', 'price_desc')
        );
});

test('invalid sort values produce sort validation errors', function () {
    $this->get(route('home', [
        'sort' => 'invalid',
    ]))->assertSessionHasErrors('sort');
});

test('pagination links preserve the sort value', function () {
    Product::factory(13)->create([
        'is_active' => true,
    ]);

    $this->get(route('home', [
        'sort' => 'price_desc',
    ]))
        ->assertOk()
        ->assertInertia(
            fn (Assert $page) => $page
                ->component('home')
                ->has('products.data', 12)
                ->where('products.total', 13)
                ->where('products.next_page_url', function ($url) {
                    if (! is_string($url)) {
                        return false;
                    }

                    parse_str(
                        parse_url($url, PHP_URL_QUERY) ?? '',
                        $parameters,
                    );

                    return ($parameters['sort'] ?? null) === 'price_desc'
                        && ($parameters['page'] ?? null) === '2';
                })
        );
});
