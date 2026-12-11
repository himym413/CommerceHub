<?php

use App\Enums\AccessLevel;
use App\Models\Category;
use App\Models\Permission;
use App\Models\Product;
use App\Models\Staff;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $permission = Permission::factory()->create([
        'name' => 'manage-products',
        'access_level' => AccessLevel::EDIT,
    ]);

    $staffMember = Staff::factory()->create([
        'is_active' => true,
    ]);

    $staffMember->role->permissions()->attach($permission);

    $this->actingAs($staffMember, 'staff');
});

test('pagination displays correct amount of products', function () {
    $category = Category::factory()->create();

    Product::factory(10)->create([
        'category_id' => $category->id,
        'is_active' => true,
    ]);

    Product::factory(3)->create([
        'category_id' => $category->id,
        'is_active' => false,
    ]);

    $this->get(route('admin.products'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/products/index')
            ->has('products.data', 12)
            ->where('products.total', 13)
            ->where('products.current_page', 1)
            ->where('products.last_page', 2)
            ->where('products.prev_page_url', null)
        );

    $this->get(route('admin.products', ['page' => 2]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/products/index')
            ->has('products.data', 1)
            ->where('products.total', 13)
            ->where('products.current_page', 2)
            ->where('products.last_page', 2)
            ->where('products.next_page_url', null)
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
        'is_active' => false,
    ]);

    $this->get(route('admin.products', ['search' => $search]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/products/index')
            ->has('products.data', 1)
            ->where('products.data.0.sku', $expectedSku)
            ->where('filters.search', $search)
        );

})->with([
    'partial product name' => ['Another', 'PRO-002'],
    'partial product sku' => ['001', 'PRO-001'],
]);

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

    $this->get(route('admin.products', ['category' => $category1->id]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/products/index')
            ->has('products.data', 1)
            ->where('products.data.0.id', $product1->id)
            ->where('filters.category', (string) $category1->id)
        );
});

test('status filtering returns correct products', function (
    string $status,
    string $expectedSku,
) {
    $category = Category::factory()->create();

    Product::factory()->create([
        'category_id' => $category->id,
        'sku' => 'PRO-001',
        'is_active' => true,
    ]);

    Product::factory()->create([
        'category_id' => $category->id,
        'sku' => 'PRO-002',
        'is_active' => false,
    ]);

    $this->get(route('admin.products', ['status' => $status]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/products/index')
            ->has('products.data', 1)
            ->where('products.data.0.sku', $expectedSku)
            ->where('filters.status', (bool) $status)
        );
})->with([
    'only active products' => ['1', 'PRO-001'],
    'only inactive products' => ['0', 'PRO-002'],
]);

test('combined filters return correct results', function (
    string $search,
    int $category,
    string $status,
    string $expectedSku,
) {
    $category1 = Category::factory()->create([
        'id' => 1,
        'name' => 'Category 1',
    ]);
    $category2 = Category::factory()->create([
        'id' => 2,
        'name' => 'Category 2',
    ]);

    Product::factory()->create([
        'category_id' => $category1->id,
        'name' => 'Product Name',
        'sku' => 'PRO-001',
        'is_active' => true,
    ]);

    Product::factory()->create([
        'category_id' => $category1->id,
        'name' => 'Another Product Name',
        'sku' => 'PRO-002',
        'is_active' => false,
    ]);

    Product::factory()->create([
        'category_id' => $category1->id,
        'name' => 'Unrelated Item',
        'sku' => 'OTHER-001',
        'is_active' => true,
    ]);

    Product::factory()->create([
        'category_id' => $category2->id,
        'name' => 'Yet Another Product Name',
        'sku' => 'PRO-003',
        'is_active' => true,
    ]);

    Product::factory()->create([
        'category_id' => $category2->id,
        'name' => 'Yet Another New Product Name',
        'sku' => 'PRO-004',
        'is_active' => false,
    ]);

    $this->get(route('admin.products', [
        'search' => $search,
        'category' => $category,
        'status' => $status,
    ]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/products/index')
            ->has('products.data', 1)
            ->where('products.data.0.sku', $expectedSku)
            ->where('filters.search', $search)
            ->where('filters.category', (string) $category)
            ->where('filters.status', (bool) $status)
        );

})->with([
    'searchQuery: Product, category1, only active' => ['Product', 1, '1', 'PRO-001'],
    'searchQuery: yet, category2, only inactive' => ['yet', 2, '0', 'PRO-004'],
    'searchQuery: product, category2, only inactive' => ['product', 2, '0', 'PRO-004'],
]);

test('pagination links preserve applied filters', function () {
    $category = Category::factory()->create();

    Product::factory(13)->create([
        'category_id' => $category->id,
        'name' => 'Product Name',
        'is_active' => true,
    ]);

    $this->get(route('admin.products', [
        'search' => 'Product',
        'category' => $category->id,
        'status' => '1',
    ]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/products/index')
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
                    && ($parameters['status'] ?? null) === '1'
                    && ($parameters['page'] ?? null) === '2';
            })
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

    $this->get(route('admin.products', [
        'category' => $category1->id,
    ]))->assertOk()
        ->assertInertia(
            fn (Assert $page) => $page
                ->component('admin/products/index')
                ->has('products.data', 1)
                ->where('products.data.0.id', $product1->id)
                ->where('filters.category', (string) $category1->id)
                ->has('categories', 2)
                ->where('categories.0.id', $category1->id)
                ->where('categories.1.id', $category2->id)
        );
});

test('invalid filter parameters produce validation errors', function () {
    $category = Category::factory()->create();

    $this->get(route('admin.products', [
        'search' => str_repeat('a', 101),
    ]))->assertSessionHasErrors('search');

    $this->get(route('admin.products', [
        'category' => $category->id + 1,
    ]))->assertSessionHasErrors('category');

    $this->get(route('admin.products', [
        'category' => 'invalid',
    ]))->assertSessionHasErrors('category');

    $this->get(route('admin.products', [
        'status' => 'invalid',
    ]))->assertSessionHasErrors('status');
});

test('no matches return an empty product list', function () {
    $category = Category::factory()->create();

    Product::factory()->create([
        'category_id' => $category->id,
        'name' => 'Product Name',
        'is_active' => true,
    ]);

    $this->get(route('admin.products', [
        'search' => 'Something',
        'category' => $category->id,
        'status' => '1',
    ]))->assertOk()
        ->assertInertia(
            fn (Assert $page) => $page
                ->component('admin/products/index')
                ->has('products.data', 0)
                ->where('filters.search', 'Something')
                ->where('filters.category', (string) $category->id)
                ->where('filters.status', true)
        );
});
