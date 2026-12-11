<?php

use App\Enums\AccessLevel;
use App\Models\Category;
use App\Models\Permission;
use App\Models\Product;
use App\Models\Staff;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

test('authorized staff can view products and creation page', function () {
    $permission = Permission::factory()->create([
        'name' => 'manage-products',
        'access_level' => AccessLevel::EDIT,
    ]);
    $staffMember = Staff::factory()->create([
        'is_active' => true,
    ]);

    $staffMember->role->permissions()->attach($permission);

    $this->actingAs($staffMember, 'staff');

    $this->get(route('admin.products'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/products/index'));

    $this->get(route('admin.products.create'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/products/create'));
});

test('authorized staff can create products without image', function () {
    $permission = Permission::factory()->create([
        'name' => 'manage-products',
        'access_level' => AccessLevel::EDIT,
    ]);
    $staffMember = Staff::factory()->create([
        'is_active' => true,
    ]);
    $staffMember->role->permissions()->attach($permission);

    $category = Category::factory()->create();

    $productData = [
        'name' => 'Product',
        'description' => 'Product description',
        'category_id' => $category->id,
        'sku' => 'PRO-001',
        'price' => 1,
        'available_stock' => 1,
        'is_active' => true,
    ];

    $this->actingAs($staffMember, 'staff')
        ->post(route('admin.products.store'), $productData)
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.products'));

    $product = Product::where('sku', 'PRO-001')->firstOrFail();

    expect($product->category_id)->toBe($category->id)
        ->and($product->price)->toBe('1.00')
        ->and($product->available_stock)->toBe(1)
        ->and($product->is_active)->toBeTrue()
        ->and($product->image_path)->toBeNull();
});

test('authorized staff can create products with image', function () {
    $permission = Permission::factory()->create([
        'name' => 'manage-products',
        'access_level' => AccessLevel::EDIT,
    ]);
    $staffMember = Staff::factory()->create([
        'is_active' => true,
    ]);
    $staffMember->role->permissions()->attach($permission);

    Storage::fake('public');
    $image = UploadedFile::fake()->image('product.png');

    $category = Category::factory()->create();
    $productData = [
        'name' => 'Product',
        'description' => 'Product description',
        'category_id' => $category->id,
        'sku' => 'PRO-001',
        'price' => 1,
        'available_stock' => 1,
        'is_active' => true,
        'image' => $image,
    ];

    $this->actingAs($staffMember, 'staff')
        ->post(route('admin.products.store'), $productData)
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.products'));

    $product = Product::where('sku', 'PRO-001')->firstOrFail();

    expect($product->image_path)->toBe('products/'.$image->hashName());

    Storage::disk('public')->assertExists($product->image_path);
});

test('invalid fields are rejected when creating a product', function () {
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
    $productData = [
        'name' => 'Product',
        'description' => 'Product description',
        'category_id' => $category->id,
        'sku' => 'PRO-001',
        'price' => 1,
        'available_stock' => 1,
        'is_active' => false,
    ];

    $invalidCases = [
        ['name', ''],
        ['name', '       '],
        ['name', str_repeat('a', 151)],
        ['name', ['invalid']],
        ['description', ['invalid']],
        ['category_id', null],
        ['category_id', $category->id + 1],
        ['category_id', 'invalid'],
        ['sku', ''],
        ['sku', '       '],
        ['sku', str_repeat('a', 101)],
        ['price', 0],
        ['price', -1],
        ['price', 'invalid'],
        ['price', '1.001'],
        ['price', '100000000'],
        ['available_stock', -1],
        ['available_stock', '1.5'],
        ['available_stock', 'invalid'],
        ['available_stock', '4294967296'],
        ['is_active', 'invalid'],
    ];

    foreach ($invalidCases as [$field, $value]) {
        $payload = array_replace($productData, [$field => $value]);

        $this->post(route('admin.products.store'), $payload)
            ->assertSessionHasErrors($field);
    }

    $requiredFields = [
        'name',
        'category_id',
        'sku',
        'price',
        'available_stock',
        'is_active',
    ];

    foreach ($requiredFields as $field) {
        $payload = $productData;
        unset($payload[$field]);

        $this->post(route('admin.products.store'), $payload)
            ->assertSessionHasErrors($field);
    }

    $this->assertDatabaseCount('products', 0);
});

test('duplicate SKU is rejected when creating a product', function () {
    $permission = Permission::factory()->create([
        'name' => 'manage-products',
        'access_level' => AccessLevel::EDIT,
    ]);
    $staffMember = Staff::factory()->create([
        'is_active' => true,
    ]);
    $staffMember->role->permissions()->attach($permission);

    $category = Category::factory()->create();
    Product::factory()->create([
        'sku' => 'PRO-001',
    ]);

    Storage::fake('public');
    $image = UploadedFile::fake()->image('product.png');
    $productData = [
        'name' => 'Product',
        'description' => 'Product description',
        'category_id' => $category->id,
        'sku' => 'PRO-001',
        'price' => 1,
        'available_stock' => 1,
        'is_active' => true,
        'image' => $image,
    ];

    $this->actingAs($staffMember, 'staff')
        ->post(route('admin.products.store'), $productData)
        ->assertSessionHasErrors('sku');

    expect(Product::count())->toBe(1);
    expect(Storage::disk('public')->allFiles())->toBeEmpty();
});

test('staff without permission receives 403 when trying to create a product', function () {
    $staffMember = Staff::factory()->create([
        'is_active' => true,
    ]);

    $category = Category::factory()->create();

    Storage::fake('public');
    $image = UploadedFile::fake()->image('product.png');
    $productData = [
        'name' => 'Product',
        'description' => 'Product description',
        'category_id' => $category->id,
        'sku' => 'PRO-001',
        'price' => 1,
        'available_stock' => 1,
        'is_active' => true,
        'image' => $image,
    ];

    $this->actingAs($staffMember, 'staff')
        ->post(route('admin.products.store'), $productData)
        ->assertForbidden();

    $this->assertDatabaseMissing('products', [
        'sku' => 'PRO-001',
    ]);
    expect(Storage::disk('public')->allFiles())->toBeEmpty();
});

test('inactive staff with permission receives 403 when trying to create a product', function () {
    $permission = Permission::factory()->create([
        'name' => 'manage-products',
        'access_level' => AccessLevel::EDIT,
    ]);
    $staffMember = Staff::factory()->create([
        'is_active' => false,
    ]);

    $staffMember->role->permissions()->attach($permission);

    $category = Category::factory()->create();

    Storage::fake('public');
    $image = UploadedFile::fake()->image('product.png');
    $productData = [
        'name' => 'Product',
        'description' => 'Product description',
        'category_id' => $category->id,
        'sku' => 'PRO-001',
        'price' => 1,
        'available_stock' => 1,
        'is_active' => true,
        'image' => $image,
    ];

    $this->actingAs($staffMember, 'staff')
        ->post(route('admin.products.store'), $productData)
        ->assertForbidden();

    $this->assertDatabaseMissing('products', [
        'sku' => 'PRO-001',
    ]);
    expect(Storage::disk('public')->allFiles())->toBeEmpty();
});

test('customer receives 403 when trying to create a product', function () {
    $customer = User::factory()->create([
        'is_active' => true,
    ]);

    $category = Category::factory()->create();

    Storage::fake('public');
    $image = UploadedFile::fake()->image('product.png');
    $productData = [
        'name' => 'Product',
        'description' => 'Product description',
        'category_id' => $category->id,
        'sku' => 'PRO-001',
        'price' => 1,
        'available_stock' => 1,
        'is_active' => true,
        'image' => $image,
    ];

    $this->actingAs($customer, 'web')
        ->post(route('admin.products.store'), $productData)
        ->assertForbidden();

    $this->assertDatabaseMissing('products', [
        'sku' => 'PRO-001',
    ]);
    expect(Storage::disk('public')->allFiles())->toBeEmpty();
});

test('guests are redirected to login when trying to create a product', function () {
    $category = Category::factory()->create();

    Storage::fake('public');
    $image = UploadedFile::fake()->image('product.png');
    $productData = [
        'name' => 'Product',
        'description' => 'Product description',
        'category_id' => $category->id,
        'sku' => 'PRO-001',
        'price' => 1,
        'available_stock' => 1,
        'is_active' => true,
        'image' => $image,
    ];

    $this->post(route('admin.products.store'), $productData)
        ->assertRedirect(route('login'));

    $this->assertDatabaseMissing('products', [
        'sku' => 'PRO-001',
    ]);
    expect(Storage::disk('public')->allFiles())->toBeEmpty();
});

test('invalid file types are rejected when creating a product', function () {
    $permission = Permission::factory()->create([
        'name' => 'manage-products',
        'access_level' => AccessLevel::EDIT,
    ]);

    $staffMember = Staff::factory()->create([
        'is_active' => true,
    ]);

    $staffMember->role->permissions()->attach($permission);

    $this->actingAs($staffMember, 'staff');

    Storage::fake('public');
    $image = UploadedFile::fake()->create('document.pdf', 100, 'application/pdf');
    $category = Category::factory()->create();
    $productData = [
        'name' => 'Product',
        'description' => 'Product description',
        'category_id' => $category->id,
        'sku' => 'PRO-001',
        'price' => 1,
        'available_stock' => 1,
        'is_active' => true,
        'image' => $image,
    ];

    $this->post(route('admin.products.store'), $productData)
        ->assertSessionHasErrors('image');

    $this->assertDatabaseCount('products', 0);
    expect(Storage::disk('public')->allFiles())->toBeEmpty();
});

test('images larger than 2MB are rejected when creating a product', function () {
    $permission = Permission::factory()->create([
        'name' => 'manage-products',
        'access_level' => AccessLevel::EDIT,
    ]);

    $staffMember = Staff::factory()->create([
        'is_active' => true,
    ]);

    $staffMember->role->permissions()->attach($permission);

    $this->actingAs($staffMember, 'staff');

    Storage::fake('public');
    $image = UploadedFile::fake()->image('product.png')->size(2049);
    $category = Category::factory()->create();
    $productData = [
        'name' => 'Product',
        'description' => 'Product description',
        'category_id' => $category->id,
        'sku' => 'PRO-001',
        'price' => 1,
        'available_stock' => 1,
        'is_active' => true,
        'image' => $image,
    ];

    $this->post(route('admin.products.store'), $productData)
        ->assertSessionHasErrors('image');

    $this->assertDatabaseCount('products', 0);
    expect(Storage::disk('public')->allFiles())->toBeEmpty();
});

test('removes the uploaded image when product creation fails', function () {
    $permission = Permission::factory()->create([
        'name' => 'manage-products',
        'access_level' => AccessLevel::EDIT,
    ]);

    $staffMember = Staff::factory()->create([
        'is_active' => true,
    ]);

    $staffMember->role->permissions()->attach($permission);

    $this->actingAs($staffMember, 'staff');

    Storage::fake('public');

    $image = UploadedFile::fake()->image('product.png');
    $category = Category::factory()->create();

    $productData = [
        'name' => 'Whole Milk',
        'description' => 'Fresh whole milk, 1 L.',
        'category_id' => $category->id,
        'sku' => 'MILK-001',
        'price' => '2.80',
        'available_stock' => 10,
        'is_active' => false,
        'image' => $image,
    ];

    Product::creating(function (Product $product) {
        Storage::disk('public')->assertExists($product->image_path);

        throw new RuntimeException('Simulated product creation failure.');
    });

    $this->withoutExceptionHandling();

    expect(fn () => $this->post(
        route('admin.products.store'),
        $productData,
    ))->toThrow(
        RuntimeException::class,
        'Simulated product creation failure.',
    );

    $this->assertDatabaseCount('products', 0);

    expect(Storage::disk('public')->allFiles())->toBeEmpty();
});

test('creates an inactive product with zero stock and empty optional fields', function () {
    $permission = Permission::factory()->create([
        'name' => 'manage-products',
        'access_level' => AccessLevel::EDIT,
    ]);

    $staffMember = Staff::factory()->create([
        'is_active' => true,
    ]);

    $staffMember->role->permissions()->attach($permission);

    $category = Category::factory()->create();

    $this->actingAs($staffMember, 'staff')
        ->post(route('admin.products.store'), [
            'name' => 'Product',
            'description' => '',
            'category_id' => $category->id,
            'sku' => 'PRO-001',
            'price' => '2.80',
            'available_stock' => 0,
            'is_active' => false,
            'image' => null,
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.products'));

    $product = Product::where('sku', 'PRO-001')->firstOrFail();

    expect($product->name)->toBe('Product')
        ->and($product->category_id)->toBe($category->id)
        ->and($product->price)->toBe('2.80')
        ->and($product->available_stock)->toBe(0)
        ->and($product->is_active)->toBeFalse()
        ->and($product->description)->toBeNull()
        ->and($product->image_path)->toBeNull();
});
