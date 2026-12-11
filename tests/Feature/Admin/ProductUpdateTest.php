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

test('authorized staff can access edit page with correct product and categories', function () {
    $category = Category::factory()->create();

    $product = Product::factory()->create([
        'name' => 'Product',
        'description' => 'Product description',
        'category_id' => $category->id,
        'sku' => 'PRO-001',
        'price' => 1,
        'available_stock' => 1,
        'is_active' => true,
    ]);

    $permission = Permission::factory()->create([
        'name' => 'manage-products',
        'access_level' => AccessLevel::EDIT,
    ]);

    $staffMember = Staff::factory()->create([
        'is_active' => true,
    ]);

    $staffMember->role->permissions()->attach($permission);

    $this->actingAs($staffMember, 'staff');

    $this->get(route('admin.products.edit', ['product' => $product]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/products/edit')
            ->where('product.id', $product->id)
            ->where('product.name', $product->name)
            ->where('product.category_id', $product->category_id)
            ->has('categories', 1)
            ->where('categories.0.id', $category->id)
            ->where('categories.0.name', $category->name));
});

test('updating without an upload preserves the existing image', function () {
    $category = Category::factory()->create();

    Storage::fake('public');

    $image = UploadedFile::fake()->image('product.png');

    $imagePath = $image->store('products', 'public');

    $product = Product::factory()->create([
        'name' => 'Product',
        'description' => 'Product description',
        'category_id' => $category->id,
        'sku' => 'PRO-001',
        'price' => 1,
        'available_stock' => 1,
        'is_active' => true,
        'image_path' => $imagePath,
    ]);

    $permission = Permission::factory()->create([
        'name' => 'manage-products',
        'access_level' => AccessLevel::EDIT,
    ]);

    $staffMember = Staff::factory()->create([
        'is_active' => true,
    ]);

    $staffMember->role->permissions()->attach($permission);

    $this->actingAs($staffMember, 'staff');

    $this->patch(route('admin.products.update', ['product' => $product]),
        [
            'name' => 'Changed Product',
            'description' => $product->description,
            'category_id' => $product->category_id,
            'sku' => $product->sku,
            'price' => $product->price,
            'available_stock' => $product->available_stock,
            'is_active' => $product->is_active,
        ],
    )->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.products'));

    $product->refresh();

    expect($product->name)->toBe('Changed Product')
        ->and($product->image_path)->toBe($imagePath);

    Storage::disk('public')->assertExists($imagePath);
});

test('updating with an upload replaces existing image', function () {
    $category = Category::factory()->create();

    Storage::fake('public');

    $image = UploadedFile::fake()->image('product.png');

    $imagePath = $image->store('products', 'public');

    $product = Product::factory()->create([
        'name' => 'Product',
        'description' => 'Product description',
        'category_id' => $category->id,
        'sku' => 'PRO-001',
        'price' => 1,
        'available_stock' => 1,
        'is_active' => true,
        'image_path' => $imagePath,
    ]);

    $permission = Permission::factory()->create([
        'name' => 'manage-products',
        'access_level' => AccessLevel::EDIT,
    ]);

    $staffMember = Staff::factory()->create([
        'is_active' => true,
    ]);

    $staffMember->role->permissions()->attach($permission);

    $this->actingAs($staffMember, 'staff');

    $newImage = UploadedFile::fake()->image('new-product.png');

    $this->post(
        route('admin.products.update', ['product' => $product]),
        [
            '_method' => 'patch',
            'name' => 'Product',
            'description' => $product->description,
            'category_id' => $product->category_id,
            'sku' => $product->sku,
            'price' => $product->price,
            'available_stock' => $product->available_stock,
            'is_active' => $product->is_active,
            'image' => $newImage,
        ],
    )->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.products'));

    $product->refresh();

    expect($product->image_path)
        ->toBe('products/'.$newImage->hashName())
        ->not->toBe($imagePath);

    Storage::disk('public')->assertExists($product->image_path);
    Storage::disk('public')->assertMissing($imagePath);
});

test('updating with an upload works for a product that has no previous image', function () {
    $category = Category::factory()->create();

    $product = Product::factory()->create([
        'name' => 'Product',
        'description' => 'Product description',
        'category_id' => $category->id,
        'sku' => 'PRO-001',
        'price' => 1,
        'available_stock' => 1,
        'is_active' => true,
        'image_path' => null,
    ]);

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

    $image = UploadedFile::fake()->image('new-product.png');

    $this->post(
        route('admin.products.update', ['product' => $product]),
        [
            '_method' => 'patch',
            'name' => 'Product',
            'description' => $product->description,
            'category_id' => $product->category_id,
            'sku' => $product->sku,
            'price' => $product->price,
            'available_stock' => $product->available_stock,
            'is_active' => $product->is_active,
            'image' => $image,
        ],
    )->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.products'));

    $product->refresh();

    expect($product->image_path)
        ->toBe('products/'.$image->hashName());

    Storage::disk('public')->assertExists($product->image_path);
});

test('failed update removes new image from storage', function () {
    $category = Category::factory()->create();

    Storage::fake('public');

    $image = UploadedFile::fake()->image('product.png');

    $imagePath = $image->store('products', 'public');

    $product = Product::factory()->create([
        'name' => 'Product',
        'description' => 'Product description',
        'category_id' => $category->id,
        'sku' => 'PRO-001',
        'price' => 1,
        'available_stock' => 1,
        'is_active' => true,
        'image_path' => $imagePath,
    ]);

    $permission = Permission::factory()->create([
        'name' => 'manage-products',
        'access_level' => AccessLevel::EDIT,
    ]);

    $staffMember = Staff::factory()->create([
        'is_active' => true,
    ]);

    $staffMember->role->permissions()->attach($permission);

    $this->actingAs($staffMember, 'staff');

    $newImage = UploadedFile::fake()->image('new-product.png');

    $productData = [
        '_method' => 'patch',
        'name' => 'Changed Product',
        'description' => 'Product description',
        'category_id' => $category->id,
        'sku' => 'PRO-001',
        'price' => 1,
        'available_stock' => 1,
        'is_active' => true,
        'image' => $newImage,
    ];

    $newImagePath = 'products/'.$newImage->hashName();

    Product::updating(function (Product $product) use ($newImagePath) {
        expect($product->image_path)->toBe($newImagePath);

        Storage::disk('public')->assertExists($product->image_path);

        throw new RuntimeException('Simulated product update failure.');
    });

    $this->withoutExceptionHandling();

    expect(fn () => $this->post(
        route('admin.products.update', ['product' => $product]),
        $productData,
    ))->toThrow(
        RuntimeException::class,
        'Simulated product update failure.',
    );

    $product->refresh();

    expect($product->name)->toBe('Product')
        ->and($product->image_path)->toBe($imagePath);

    Storage::disk('public')->assertExists($imagePath);
    Storage::disk('public')->assertMissing($newImagePath);
});

test("another product's sku is submitted", function () {
    $category = Category::factory()->create();

    $product1 = Product::factory()->create([
        'name' => 'Product 1',
        'description' => 'Product 1 description',
        'category_id' => $category->id,
        'sku' => 'PRO-001',
        'price' => 1,
        'available_stock' => 1,
        'is_active' => true,
    ]);

    $product2 = Product::factory()->create([
        'name' => 'Product 2',
        'description' => 'Product 2 description',
        'category_id' => $category->id,
        'sku' => 'PRO-002',
        'price' => 1,
        'available_stock' => 1,
        'is_active' => true,
    ]);

    $permission = Permission::factory()->create([
        'name' => 'manage-products',
        'access_level' => AccessLevel::EDIT,
    ]);

    $staffMember = Staff::factory()->create([
        'is_active' => true,
    ]);

    $staffMember->role->permissions()->attach($permission);

    $this->actingAs($staffMember, 'staff');

    $this->post(route('admin.products.update', ['product' => $product2]), [
        '_method' => 'patch',
        'name' => 'Changed Product 2',
        'description' => $product2->description,
        'category_id' => $product2->category_id,
        'sku' => $product1->sku,
        'price' => $product2->price,
        'available_stock' => $product2->available_stock,
        'is_active' => $product2->is_active,
    ])->assertSessionHasErrors('sku');

    $product1->refresh();
    $product2->refresh();

    $this->assertDatabaseCount('products', 2);

    expect($product1->name)->toBe('Product 1')
        ->and($product1->sku)->toBe('PRO-001');

    expect($product2->name)->toBe('Product 2')
        ->and($product2->sku)->toBe('PRO-002');
});

test('invalid field values are rejected', function () {
    $category = Category::factory()->create();

    $product = Product::factory()->create([
        'name' => 'Product',
        'description' => 'Product description',
        'category_id' => $category->id,
        'sku' => 'PRO-001',
        'price' => 1,
        'available_stock' => 1,
        'is_active' => true,
    ]);

    $updateProductData = [
        'name' => 'Changed Product',
        'description' => 'Product description',
        'category_id' => $category->id,
        'sku' => 'PRO-001',
        'price' => 1,
        'available_stock' => 1,
        'is_active' => true,
    ];

    $permission = Permission::factory()->create([
        'name' => 'manage-products',
        'access_level' => AccessLevel::EDIT,
    ]);

    $staffMember = Staff::factory()->create([
        'is_active' => true,
    ]);

    $staffMember->role->permissions()->attach($permission);

    $this->actingAs($staffMember, 'staff');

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

    $product->refresh();
    $originalAttributes = $product->getRawOriginal();

    foreach ($invalidCases as [$field, $value]) {
        $payload = array_replace($updateProductData, [$field => $value]);

        $this->patch(route('admin.products.update', ['product' => $product]), $payload)
            ->assertSessionHasErrors($field);

        expect($product->refresh()->getRawOriginal())->toBe($originalAttributes);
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
        $payload = $updateProductData;
        unset($payload[$field]);

        $this->patch(route('admin.products.update', ['product' => $product]), $payload)
            ->assertSessionHasErrors($field);

        expect($product->refresh()->getRawOriginal())->toBe($originalAttributes);
    }

    $this->assertDatabaseCount('products', 1);
});

test('invalid file types are rejected', function () {
    $category = Category::factory()->create();

    Storage::fake('public');

    $image = UploadedFile::fake()->image('product.png');

    $imagePath = $image->store('products', 'public');

    $product = Product::factory()->create([
        'name' => 'Product',
        'description' => 'Product description',
        'category_id' => $category->id,
        'sku' => 'PRO-001',
        'price' => 1,
        'available_stock' => 1,
        'is_active' => true,
        'image_path' => $imagePath,
    ]);

    $permission = Permission::factory()->create([
        'name' => 'manage-products',
        'access_level' => AccessLevel::EDIT,
    ]);

    $staffMember = Staff::factory()->create([
        'is_active' => true,
    ]);

    $staffMember->role->permissions()->attach($permission);

    $this->actingAs($staffMember, 'staff');

    $newFile = UploadedFile::fake()->create('document.pdf', 100, 'application/pdf');

    $this->post(route('admin.products.update', ['product' => $product]),
        [
            '_method' => 'patch',
            'name' => 'Changed Product',
            'description' => 'Product description',
            'category_id' => $category->id,
            'sku' => 'PRO-001',
            'price' => 1,
            'available_stock' => 1,
            'is_active' => true,
            'image' => $newFile,
        ],
    )->assertSessionHasErrors('image');

    $product->refresh();

    expect($product->name)->toBe('Product')
        ->and($product->image_path)->toBe($imagePath);

    expect(Storage::disk('public')->allFiles())->toEqual([$imagePath]);

    Storage::disk('public')->assertExists($imagePath);
    Storage::disk('public')->assertMissing('products/'.$newFile->hashName());
});

test('images larger than 2MB are rejected', function () {
    $category = Category::factory()->create();

    Storage::fake('public');

    $image = UploadedFile::fake()->image('product.png');

    $imagePath = $image->store('products', 'public');

    $product = Product::factory()->create([
        'name' => 'Product',
        'description' => 'Product description',
        'category_id' => $category->id,
        'sku' => 'PRO-001',
        'price' => 1,
        'available_stock' => 1,
        'is_active' => true,
        'image_path' => $imagePath,
    ]);

    $permission = Permission::factory()->create([
        'name' => 'manage-products',
        'access_level' => AccessLevel::EDIT,
    ]);

    $staffMember = Staff::factory()->create([
        'is_active' => true,
    ]);

    $staffMember->role->permissions()->attach($permission);

    $this->actingAs($staffMember, 'staff');

    $newImage = UploadedFile::fake()->image('new-product.png')->size(2049);

    $this->post(
        route('admin.products.update', ['product' => $product]),
        [
            '_method' => 'patch',
            'name' => 'Changed Product',
            'description' => 'Product description',
            'category_id' => $category->id,
            'sku' => 'PRO-001',
            'price' => 1,
            'available_stock' => 1,
            'is_active' => true,
            'image' => $newImage,
        ],
    )->assertSessionHasErrors('image');

    $product->refresh();

    expect($product->name)->toBe('Product')
        ->and($product->image_path)->toBe($imagePath);

    expect(Storage::disk('public')->allFiles())->toEqual([$imagePath]);

    Storage::disk('public')->assertExists($imagePath);
    Storage::disk('public')->assertMissing('products/'.$newImage->hashName());
});

test('staff without permission receives 403 when trying to update the product', function () {
    $category = Category::factory()->create();

    $product = Product::factory()->create([
        'name' => 'Product',
        'description' => 'Product description',
        'category_id' => $category->id,
        'sku' => 'PRO-001',
        'price' => 1,
        'available_stock' => 1,
        'is_active' => true,
    ]);

    $staffMember = Staff::factory()->create([
        'is_active' => true,
    ]);

    $this->actingAs($staffMember, 'staff')
        ->patch(route('admin.products.update', ['product' => $product]),
            [
                'name' => 'Changed Product',
                'description' => $product->description,
                'category_id' => $category->id,
                'sku' => $product->sku,
                'price' => $product->price,
                'available_stock' => $product->available_stock,
                'is_active' => $product->is_active,
            ],
        )->assertForbidden();

    $product->refresh();

    expect($product->name)->toBe('Product');
});

test('inactive staff with permission receives 403 when trying to update the product', function () {
    $category = Category::factory()->create();

    $product = Product::factory()->create([
        'name' => 'Product',
        'description' => 'Product description',
        'category_id' => $category->id,
        'sku' => 'PRO-001',
        'price' => 1,
        'available_stock' => 1,
        'is_active' => true,
    ]);

    $permission = Permission::factory()->create([
        'name' => 'manage-products',
        'access_level' => AccessLevel::EDIT,
    ]);

    $staffMember = Staff::factory()->create([
        'is_active' => false,
    ]);

    $staffMember->role->permissions()->attach($permission);

    $this->actingAs($staffMember, 'staff')
        ->patch(
            route('admin.products.update', ['product' => $product]),
            [
                'name' => 'Changed Product',
                'description' => $product->description,
                'category_id' => $category->id,
                'sku' => $product->sku,
                'price' => $product->price,
                'available_stock' => $product->available_stock,
                'is_active' => $product->is_active,
            ],
        )->assertForbidden();

    $product->refresh();

    expect($product->name)->toBe('Product');
});

test('customer receives 403 when trying to update the product', function () {
    $category = Category::factory()->create();

    $product = Product::factory()->create([
        'name' => 'Product',
        'description' => 'Product description',
        'category_id' => $category->id,
        'sku' => 'PRO-001',
        'price' => 1,
        'available_stock' => 1,
        'is_active' => true,
    ]);

    $customer = User::factory()->create();

    $this->actingAs($customer, 'web')
        ->patch(
            route('admin.products.update', ['product' => $product]),
            [
                'name' => 'Changed Product',
                'description' => $product->description,
                'category_id' => $category->id,
                'sku' => $product->sku,
                'price' => $product->price,
                'available_stock' => $product->available_stock,
                'is_active' => $product->is_active,
            ],
        )->assertForbidden();

    $product->refresh();

    expect($product->name)->toBe('Product');
});

test('guest are redirected to login when trying to update the product', function () {
    $category = Category::factory()->create();

    $product = Product::factory()->create([
        'name' => 'Product',
        'description' => 'Product description',
        'category_id' => $category->id,
        'sku' => 'PRO-001',
        'price' => 1,
        'available_stock' => 1,
        'is_active' => true,
    ]);

    $this->patch(
        route('admin.products.update', ['product' => $product]),
        [
            'name' => 'Changed Product',
            'description' => $product->description,
            'category_id' => $category->id,
            'sku' => $product->sku,
            'price' => $product->price,
            'available_stock' => $product->available_stock,
            'is_active' => $product->is_active,
        ],
    )->assertRedirect(route('login'));

    $product->refresh();

    expect($product->name)->toBe('Product');
});

test('staff without permission cannot access the product edit page', function () {
    $category = Category::factory()->create();

    $product = Product::factory()->create([
        'name' => 'Product',
        'description' => 'Product description',
        'category_id' => $category->id,
        'sku' => 'PRO-001',
        'price' => 1,
        'available_stock' => 1,
        'is_active' => true,
    ]);

    $staffMember = Staff::factory()->create([
        'is_active' => true,
    ]);

    $this->actingAs($staffMember, 'staff')
        ->get(route('admin.products.edit', ['product' => $product]))
        ->assertForbidden();
});

test('inactive staff with permission cannot access the product edit page', function () {
    $category = Category::factory()->create();

    $product = Product::factory()->create([
        'name' => 'Product',
        'description' => 'Product description',
        'category_id' => $category->id,
        'sku' => 'PRO-001',
        'price' => 1,
        'available_stock' => 1,
        'is_active' => true,
    ]);

    $permission = Permission::factory()->create([
        'name' => 'manage-products',
        'access_level' => AccessLevel::EDIT,
    ]);

    $staffMember = Staff::factory()->create([
        'is_active' => false,
    ]);

    $staffMember->role->permissions()->attach($permission);

    $this->actingAs($staffMember, 'staff')
        ->get(route('admin.products.edit', ['product' => $product]))
        ->assertForbidden();
});

test('customer cannot access the product edit page', function () {
    $category = Category::factory()->create();

    $product = Product::factory()->create([
        'name' => 'Product',
        'description' => 'Product description',
        'category_id' => $category->id,
        'sku' => 'PRO-001',
        'price' => 1,
        'available_stock' => 1,
        'is_active' => true,
    ]);

    $customer = User::factory()->create();

    $this->actingAs($customer, 'web')
        ->get(route('admin.products.edit', ['product' => $product]))
        ->assertForbidden();
});

test('guests cannot access the product edit page', function () {
    $category = Category::factory()->create();

    $product = Product::factory()->create([
        'name' => 'Product',
        'description' => 'Product description',
        'category_id' => $category->id,
        'sku' => 'PRO-001',
        'price' => 1,
        'available_stock' => 1,
        'is_active' => true,
    ]);

    $this->get(route('admin.products.edit', ['product' => $product]))
        ->assertRedirect(route('login'));
});

test('authorized staff requests nonexistent product', function () {
    $category = Category::factory()->create();

    $product = Product::factory()->create([
        'name' => 'Product',
        'description' => 'Product description',
        'category_id' => $category->id,
        'sku' => 'PRO-001',
        'price' => 1,
        'available_stock' => 1,
        'is_active' => true,
    ]);

    $permission = Permission::factory()->create([
        'name' => 'manage-products',
        'access_level' => AccessLevel::EDIT,
    ]);

    $staffMember = Staff::factory()->create([
        'is_active' => true,
    ]);

    $staffMember->role->permissions()->attach($permission);

    $missingProductId = $product->id + 1;

    $this->actingAs($staffMember, 'staff');

    $this->get(route('admin.products.edit', [
        'product' => $missingProductId,
    ]))->assertNotFound();

    $this->patch(route('admin.products.update', [
        'product' => $missingProductId,
    ]), [])->assertNotFound();
});
