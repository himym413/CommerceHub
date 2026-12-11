<?php

use App\Enums\AccessLevel;
use App\Models\Category;
use App\Models\Permission;
use App\Models\Product;
use App\Models\Staff;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

test('staff with view-level product permission can view products but cannot modify them', function () {
    $permission = Permission::factory()->create([
        'name' => 'manage-products',
        'access_level' => AccessLevel::VIEW,
    ]);

    $staffMember = Staff::factory()->create([
        'is_active' => true,
    ]);

    $staffMember->role->permissions()->attach($permission);

    $this->actingAs($staffMember, 'staff');

    $category = Category::factory()->create();

    $product = Product::factory()->create([
        'category_id' => $category->id,
        'sku' => 'EXISTING-001',
        'is_active' => true,
    ]);

    $this->get(route('admin.products'))
        ->assertOk();

    $this->get(route('admin.products.create'))
        ->assertForbidden();

    $this->get(route('admin.products.edit', ['product' => $product]))
        ->assertForbidden();

    Storage::fake('public');
    $image = UploadedFile::fake()->image('product.png');
    $newProduct = [
        'name' => 'Product',
        'description' => 'Product description',
        'category_id' => $category->id,
        'sku' => 'PRO-001',
        'price' => 1,
        'available_stock' => 1,
        'is_active' => true,
        'image' => $image,
    ];

    $this->post(route('admin.products.store'), $newProduct)
        ->assertForbidden();

    $updatedProduct = [
        'name' => 'Changed Product',
        'description' => $product->description,
        'category_id' => $product->category_id,
        'sku' => $product->sku,
        'price' => $product->price,
        'available_stock' => $product->available_stock,
        'is_active' => $product->is_active,
    ];

    $this->patch(route('admin.products.update', ['product' => $product]), $updatedProduct)
        ->assertForbidden();

    $this->delete(route('admin.products.destroy', ['product' => $product]))
        ->assertForbidden();

    $this->assertDatabaseMissing('products', [
        'sku' => $newProduct['sku'],
    ]);

    Storage::disk('public')->assertMissing('products/'.$image->hashName());

    $this->assertDatabaseHas('products', [
        'id' => $product->id,
        'name' => $product->name,
    ]);
});

test('staff with none-level product permission cannot view or modify products', function () {
    $permission = Permission::factory()->create([
        'name' => 'manage-products',
        'access_level' => AccessLevel::NONE,
    ]);

    $staffMember = Staff::factory()->create([
        'is_active' => true,
    ]);

    $staffMember->role->permissions()->attach($permission);

    $this->actingAs($staffMember, 'staff');

    $category = Category::factory()->create();

    $product = Product::factory()->create([
        'category_id' => $category->id,
        'sku' => 'EXISTING-001',
        'is_active' => true,
    ]);

    $this->get(route('admin.products'))
        ->assertForbidden();

    $this->get(route('admin.products.create'))
        ->assertForbidden();

    $this->get(route('admin.products.edit', ['product' => $product]))
        ->assertForbidden();

    Storage::fake('public');
    $image = UploadedFile::fake()->image('product.png');
    $newProduct = [
        'name' => 'Product',
        'description' => 'Product description',
        'category_id' => $category->id,
        'sku' => 'PRO-001',
        'price' => 1,
        'available_stock' => 1,
        'is_active' => true,
        'image' => $image,
    ];

    $this->post(route('admin.products.store'), $newProduct)
        ->assertForbidden();

    $updatedProduct = [
        'name' => 'Changed Product',
        'description' => $product->description,
        'category_id' => $product->category_id,
        'sku' => $product->sku,
        'price' => $product->price,
        'available_stock' => $product->available_stock,
        'is_active' => $product->is_active,
    ];

    $this->patch(route('admin.products.update', ['product' => $product]), $updatedProduct)
        ->assertForbidden();

    $this->delete(route('admin.products.destroy', ['product' => $product]))
        ->assertForbidden();

    $this->assertDatabaseMissing('products', [
        'sku' => $newProduct['sku'],
    ]);

    Storage::disk('public')->assertMissing('products/'.$image->hashName());

    $this->assertDatabaseHas('products', [
        'id' => $product->id,
        'name' => $product->name,
    ]);
});

test('category edit permission does not grant product editing access', function () {
    $permission1 = Permission::factory()->create([
        'name' => 'manage-products',
        'access_level' => AccessLevel::VIEW,
    ]);

    $permission2 = Permission::factory()->create([
        'name' => 'manage-categories',
        'access_level' => AccessLevel::EDIT,
    ]);

    $staffMember = Staff::factory()->create([
        'is_active' => true,
    ]);

    $staffMember->role->permissions()->attach($permission1);
    $staffMember->role->permissions()->attach($permission2);

    $this->actingAs($staffMember, 'staff');

    $category = Category::factory()->create();

    $product = Product::factory()->create([
        'category_id' => $category->id,
        'sku' => 'EXISTING-001',
        'is_active' => true,
    ]);

    $this->get(route('admin.products'))
        ->assertOk();

    $this->get(route('admin.products.edit', ['product' => $product]))
        ->assertForbidden();

    $updatedProduct = [
        'name' => 'Changed Product',
        'description' => $product->description,
        'category_id' => $product->category_id,
        'sku' => $product->sku,
        'price' => $product->price,
        'available_stock' => $product->available_stock,
        'is_active' => $product->is_active,
    ];

    $this->patch(route('admin.products.update', ['product' => $product]), $updatedProduct)
        ->assertForbidden();

    $this->assertDatabaseHas('products', [
        'id' => $product->id,
        'name' => $product->name,
    ]);
});
