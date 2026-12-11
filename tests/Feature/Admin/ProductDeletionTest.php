<?php

use App\Enums\AccessLevel;
use App\Models\Category;
use App\Models\Permission;
use App\Models\Product;
use App\Models\Staff;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

test('authorized staff can delete a product without an image', function () {
    $permission = Permission::factory()->create([
        'name' => 'manage-products',
        'access_level' => AccessLevel::EDIT,
    ]);

    $staffMember = Staff::factory()->create([
        'is_active' => true,
    ]);

    $staffMember->role->permissions()->attach($permission);

    $category = Category::factory()->create();

    $product = Product::factory()->create([
        'category_id' => $category->id,
        'name' => 'Product',
        'description' => 'Product description',
        'sku' => 'PRO-001',
        'price' => 1,
        'available_stock' => 1,
        'image_path' => null,
        'is_active' => true,
    ]);

    $this->actingAs($staffMember, 'staff')
        ->delete(route('admin.products.destroy', ['product' => $product]))
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.products'));

    $this->assertDatabaseMissing('products', [
        'id' => $product->id,
    ]);
});

test('deleting a product also removes its image', function () {
    $permission = Permission::factory()->create([
        'name' => 'manage-products',
        'access_level' => AccessLevel::EDIT,
    ]);

    $staffMember = Staff::factory()->create([
        'is_active' => true,
    ]);

    $staffMember->role->permissions()->attach($permission);

    Storage::fake('public');

    $imagePath = UploadedFile::fake()->image('product.png')->store('products', 'public');

    $category = Category::factory()->create();

    $product = Product::factory()->create([
        'category_id' => $category->id,
        'name' => 'Product',
        'description' => 'Product description',
        'sku' => 'PRO-001',
        'price' => 1,
        'available_stock' => 1,
        'image_path' => $imagePath,
        'is_active' => true,
    ]);

    $this->actingAs($staffMember, 'staff')
        ->delete(route('admin.products.destroy', ['product' => $product]))
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.products'));

    $this->assertDatabaseMissing('products', [
        'id' => $product->id,
    ]);

    Storage::disk('public')->assertMissing($imagePath);
});

test('a deletion exception preserves the product and image', function () {
    $permission = Permission::factory()->create([
        'name' => 'manage-products',
        'access_level' => AccessLevel::EDIT,
    ]);

    $staffMember = Staff::factory()->create([
        'is_active' => true,
    ]);

    $staffMember->role->permissions()->attach($permission);

    Storage::fake('public');

    $imagePath = UploadedFile::fake()->image('product.png')->store('products', 'public');

    $category = Category::factory()->create();

    $product = Product::factory()->create([
        'category_id' => $category->id,
        'name' => 'Product',
        'description' => 'Product description',
        'sku' => 'PRO-001',
        'price' => 1,
        'available_stock' => 1,
        'image_path' => $imagePath,
        'is_active' => true,
    ]);

    $this->actingAs($staffMember, 'staff');

    Product::deleting(function () {
        throw new RuntimeException('Simulated product deletion failure.');
    });

    $this->withoutExceptionHandling();

    expect(fn () => $this->delete(
        route('admin.products.destroy', ['product' => $product])
    ))->toThrow(
        RuntimeException::class,
        'Simulated product deletion failure.',
    );

    $this->assertDatabaseHas('products', [
        'id' => $product->id,
    ]);

    Storage::disk('public')->assertExists($imagePath);
});

test('unauthorized staff receives 403 when trying to delete a product', function () {
    $staffMember = Staff::factory()->create([
        'is_active' => true,
    ]);

    $category = Category::factory()->create();

    $product = Product::factory()->create([
        'category_id' => $category->id,
        'name' => 'Product',
        'description' => 'Product description',
        'sku' => 'PRO-001',
        'price' => 1,
        'available_stock' => 1,
        'image_path' => null,
        'is_active' => true,
    ]);

    $this->actingAs($staffMember, 'staff')
        ->delete(route('admin.products.destroy', ['product' => $product]))
        ->assertForbidden();

    $this->assertDatabaseHas('products', [
        'id' => $product->id,
    ]);
});

test('inactive staff receives 403 when trying to delete a product', function () {
    $permission = Permission::factory()->create([
        'name' => 'manage-products',
        'access_level' => AccessLevel::EDIT,
    ]);

    $staffMember = Staff::factory()->create([
        'is_active' => false,
    ]);

    $staffMember->role->permissions()->attach($permission);

    $category = Category::factory()->create();

    $product = Product::factory()->create([
        'category_id' => $category->id,
        'name' => 'Product',
        'description' => 'Product description',
        'sku' => 'PRO-001',
        'price' => 1,
        'available_stock' => 1,
        'image_path' => null,
        'is_active' => true,
    ]);

    $this->actingAs($staffMember, 'staff')
        ->delete(route('admin.products.destroy', ['product' => $product]))
        ->assertForbidden();

    $this->assertDatabaseHas('products', [
        'id' => $product->id,
    ]);
});

test('customer receives 403 when trying to delete a product', function () {
    $customer = User::factory()->create([
        'is_active' => true,
    ]);

    $category = Category::factory()->create();

    $product = Product::factory()->create([
        'category_id' => $category->id,
        'name' => 'Product',
        'description' => 'Product description',
        'sku' => 'PRO-001',
        'price' => 1,
        'available_stock' => 1,
        'image_path' => null,
        'is_active' => true,
    ]);

    $this->actingAs($customer, 'web')
        ->delete(route('admin.products.destroy', ['product' => $product]))
        ->assertForbidden();

    $this->assertDatabaseHas('products', [
        'id' => $product->id,
    ]);
});

test('guests are redirected to login when trying to delete a product', function () {
    $category = Category::factory()->create();

    $product = Product::factory()->create([
        'category_id' => $category->id,
        'name' => 'Product',
        'description' => 'Product description',
        'sku' => 'PRO-001',
        'price' => 1,
        'available_stock' => 1,
        'image_path' => null,
        'is_active' => true,
    ]);

    $this->delete(route('admin.products.destroy', ['product' => $product]))
        ->assertRedirect(route('login'));

    $this->assertDatabaseHas('products', [
        'id' => $product->id,
    ]);
});

test('authorized staff receives 404 for a nonexistent product', function () {
    $permission = Permission::factory()->create([
        'name' => 'manage-products',
        'access_level' => AccessLevel::EDIT,
    ]);

    $staffMember = Staff::factory()->create([
        'is_active' => true,
    ]);

    $staffMember->role->permissions()->attach($permission);

    $category = Category::factory()->create();

    $product = Product::factory()->create([
        'category_id' => $category->id,
        'name' => 'Product',
        'description' => 'Product description',
        'sku' => 'PRO-001',
        'price' => 1,
        'available_stock' => 1,
        'image_path' => null,
        'is_active' => true,
    ]);

    $this->actingAs($staffMember, 'staff')
        ->delete(route('admin.products.destroy', ['product' => $product->id + 1]))
        ->assertNotFound();

    $this->assertDatabaseHas('products', [
        'id' => $product->id,
    ]);
});
