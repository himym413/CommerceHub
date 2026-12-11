<?php

use App\Enums\AccessLevel;
use App\Models\Category;
use App\Models\Permission;
use App\Models\Product;
use App\Models\Staff;
use Inertia\Testing\AssertableInertia as Assert;

test('staff with permissions receive correct summary counts and low stock products', function () {
    $categories = Category::factory(3)->create();

    Product::factory(3)->create([
        'category_id' => $categories->first()->id,
        'available_stock' => 10,
        'is_active' => true,
    ]);

    Product::factory(2)->create([
        'category_id' => $categories->first()->id,
        'available_stock' => 3,
        'is_active' => true,
    ]);

    Product::factory()->create([
        'category_id' => $categories->first()->id,
        'available_stock' => 0,
        'is_active' => false,
    ]);

    $permission1 = Permission::factory()->create([
        'name' => 'manage-categories',
        'access_level' => AccessLevel::EDIT,
    ]);

    $permission2 = Permission::factory()->create([
        'name' => 'manage-products',
        'access_level' => AccessLevel::EDIT,
    ]);

    $staffMember = Staff::factory()->create([
        'is_active' => true,
    ]);

    $staffMember->role->permissions()->attach($permission1);
    $staffMember->role->permissions()->attach($permission2);

    $this->actingAs($staffMember, 'staff');

    $this->get(route('admin.dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/dashboard')
            ->where('summary.total_products', 6)
            ->where('summary.active_products', 5)
            ->where('summary.low_stock_products', 2)
            ->where('summary.categories', 3)
            ->has('lowStockProducts', 2)
            ->where('lowStockThreshold', 5)
        );
});

test('low stock includes zero and threshold stock but excludes higher stock and inactive products', function () {
    $category = Category::factory()->create();

    $product1 = Product::factory()->create([
        'category_id' => $category->id,
        'available_stock' => 0,
        'is_active' => true,
    ]);

    $product2 = Product::factory()->create([
        'category_id' => $category->id,
        'available_stock' => 5,
        'is_active' => true,
    ]);

    Product::factory()->create([
        'category_id' => $category->id,
        'available_stock' => 6,
        'is_active' => true,
    ]);

    Product::factory()->create([
        'category_id' => $category->id,
        'available_stock' => 0,
        'is_active' => false,
    ]);

    $permission1 = Permission::factory()->create([
        'name' => 'manage-categories',
        'access_level' => AccessLevel::EDIT,
    ]);

    $permission2 = Permission::factory()->create([
        'name' => 'manage-products',
        'access_level' => AccessLevel::EDIT,
    ]);

    $staffMember = Staff::factory()->create([
        'is_active' => true,
    ]);

    $staffMember->role->permissions()->attach($permission1);
    $staffMember->role->permissions()->attach($permission2);

    $this->actingAs($staffMember, 'staff');

    $this->get(route('admin.dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/dashboard')
            ->where('summary.low_stock_products', 2)
            ->has('lowStockProducts', 2)
            ->where('lowStockProducts.0.id', $product1->id)
            ->where('lowStockProducts.1.id', $product2->id)
        );
});

test('dashboard returns the five lowest-stock products and counts all matches', function () {
    $product1 = Product::factory()->create([
        'available_stock' => 5,
        'is_active' => true,
    ]);

    $product2 = Product::factory()->create([
        'available_stock' => 3,
        'is_active' => true,
    ]);

    $product3 = Product::factory()->create([
        'available_stock' => 1,
        'is_active' => true,
    ]);

    $product4 = Product::factory()->create([
        'available_stock' => 5,
        'is_active' => true,
    ]);

    $product5 = Product::factory()->create([
        'available_stock' => 4,
        'is_active' => true,
    ]);

    $product6 = Product::factory()->create([
        'available_stock' => 0,
        'is_active' => true,
    ]);

    $product7 = Product::factory()->create([
        'available_stock' => 2,
        'is_active' => true,
    ]);

    $permission1 = Permission::factory()->create([
        'name' => 'manage-categories',
        'access_level' => AccessLevel::EDIT,
    ]);

    $permission2 = Permission::factory()->create([
        'name' => 'manage-products',
        'access_level' => AccessLevel::EDIT,
    ]);

    $staffMember = Staff::factory()->create([
        'is_active' => true,
    ]);

    $staffMember->role->permissions()->attach($permission1);
    $staffMember->role->permissions()->attach($permission2);

    $this->actingAs($staffMember, 'staff');

    $this->get(route('admin.dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/dashboard')
            ->where('summary.low_stock_products', 7)
            ->has('lowStockProducts', 5)
            ->where('lowStockProducts.0.id', $product6->id)
            ->where('lowStockProducts.1.id', $product3->id)
            ->where('lowStockProducts.2.id', $product7->id)
            ->where('lowStockProducts.3.id', $product2->id)
            ->where('lowStockProducts.4.id', $product5->id)
        );
});

test('staff without product permission do not receive product statistics or low-stock products', function () {
    $permission = Permission::factory()->create([
        'name' => 'manage-categories',
        'access_level' => AccessLevel::EDIT,
    ]);

    $staffMember = Staff::factory()->create([
        'is_active' => true,
    ]);

    $staffMember->role->permissions()->attach($permission);

    $this->actingAs($staffMember, 'staff');

    $category = Category::factory()->create();

    Product::factory()->create([
        'category_id' => $category->id,
        'available_stock' => 10,
        'is_active' => true,
    ]);

    Product::factory()->create([
        'category_id' => $category->id,
        'available_stock' => 1,
        'is_active' => true,
    ]);

    $this->get(route('admin.dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/dashboard')
            ->where('summary.categories', 1)
            ->where('summary.total_products', null)
            ->where('summary.active_products', null)
            ->where('summary.low_stock_products', null)
            ->has('lowStockProducts', 0)
        );
});

test('staff without category permission receive product statistics and low-stock products but no category count', function () {
    $permission = Permission::factory()->create([
        'name' => 'manage-products',
        'access_level' => AccessLevel::EDIT,
    ]);

    $staffMember = Staff::factory()->create([
        'is_active' => true,
    ]);

    $staffMember->role->permissions()->attach($permission);

    $this->actingAs($staffMember, 'staff');

    $category = Category::factory()->create();

    $product = Product::factory()->create([
        'category_id' => $category->id,
        'available_stock' => 2,
        'is_active' => true,
    ]);

    $this->get(route('admin.dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/dashboard')
            ->where('summary.total_products', 1)
            ->where('summary.active_products', 1)
            ->where('summary.low_stock_products', 1)
            ->where('summary.categories', null)
            ->has('lowStockProducts', 1)
            ->where('lowStockProducts.0.id', $product->id)
        );
});

test('authorized staff receive zero counts and an empty stock list for an empty catalog', function () {
    $permission1 = Permission::factory()->create([
        'name' => 'manage-categories',
        'access_level' => AccessLevel::EDIT,
    ]);

    $permission2 = Permission::factory()->create([
        'name' => 'manage-products',
        'access_level' => AccessLevel::EDIT,
    ]);

    $staffMember = Staff::factory()->create([
        'is_active' => true,
    ]);

    $staffMember->role->permissions()->attach($permission1);
    $staffMember->role->permissions()->attach($permission2);

    $this->actingAs($staffMember, 'staff');

    $this->get(route('admin.dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/dashboard')
            ->where('summary.total_products', 0)
            ->where('summary.active_products', 0)
            ->where('summary.low_stock_products', 0)
            ->where('summary.categories', 0)
            ->has('lowStockProducts', 0)
        );
});
