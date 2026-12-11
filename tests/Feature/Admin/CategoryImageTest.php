<?php

use App\Enums\AccessLevel;
use App\Models\Category;
use App\Models\Permission;
use App\Models\Product;
use App\Models\Staff;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    Storage::fake('public');

    $permission = Permission::factory()->create([
        'name' => 'manage-categories',
        'access_level' => AccessLevel::EDIT,
    ]);

    $staffMember = Staff::factory()->create([
        'is_active' => true,
    ]);

    $staffMember->role->permissions()->attach($permission);

    $this->actingAs($staffMember, 'staff');
});

test('categories can be created without an image', function () {
    $this->post(route('admin.categories.store'), [
        'name' => 'Breakfast Essentials',
        'image' => null,
    ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.categories'));

    $category = Category::where('name', 'Breakfast Essentials')
        ->firstOrFail();

    expect($category->image_path)->toBeNull();

    expect(Storage::disk('public')->allFiles())->toBeEmpty();
});

test('categories can be created with an image', function () {
    $image = UploadedFile::fake()->image('category.png');

    $this->post(route('admin.categories.store'), [
        'name' => 'Breakfast Essentials',
        'image' => $image,
    ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.categories'));

    $category = Category::where('name', 'Breakfast Essentials')
        ->firstOrFail();

    expect($category->image_path)
        ->toBe('categories/'.$image->hashName());

    Storage::disk('public')->assertExists($category->image_path);
});

test('invalid images are rejected when creating categories', function (
    string $imageType,
) {
    $image = match ($imageType) {
        'pdf' => UploadedFile::fake()->create(
            'document.pdf',
            100,
            'application/pdf',
        ),
        'gif' => UploadedFile::fake()->image('category.gif'),
        'oversized' => UploadedFile::fake()
            ->image('category.png')
            ->size(2049),
    };

    $this->post(route('admin.categories.store'), [
        'name' => 'Breakfast Essentials',
        'image' => $image,
    ])->assertSessionHasErrors('image');

    $this->assertDatabaseCount('categories', 0);

    expect(Storage::disk('public')->allFiles())->toBeEmpty();
})->with([
    'non-image file' => ['pdf'],
    'unsupported image format' => ['gif'],
    'image larger than 2 MB' => ['oversized'],
]);

test('failed creation removes the uploaded image', function () {
    $image = UploadedFile::fake()->image('category.png');
    $expectedPath = 'categories/'.$image->hashName();

    Category::creating(function (Category $category) use ($expectedPath) {
        expect($category->image_path)->toBe($expectedPath);

        Storage::disk('public')->assertExists($expectedPath);

        throw new RuntimeException('Simulated category creation failure.');
    });

    $this->withoutExceptionHandling();

    expect(fn () => $this->post(route('admin.categories.store'), [
        'name' => 'Breakfast Essentials',
        'image' => $image,
    ]))->toThrow(
        RuntimeException::class,
        'Simulated category creation failure.',
    );

    $this->assertDatabaseCount('categories', 0);

    expect(Storage::disk('public')->allFiles())->toBeEmpty();
});

test('updating without an upload preserves the existing image', function () {
    $imagePath = UploadedFile::fake()
        ->image('category.png')
        ->store('categories', 'public');

    $category = Category::factory()->create([
        'name' => 'Original Category',
        'image_path' => $imagePath,
    ]);

    $this->patch(route('admin.categories.update', [
        'category' => $category,
    ]), [
        'name' => 'Updated Category',
        'image' => null,
    ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.categories'));

    $category->refresh();

    expect($category->name)->toBe('Updated Category')
        ->and($category->image_path)->toBe($imagePath);

    Storage::disk('public')->assertExists($imagePath);

    expect(Storage::disk('public')->allFiles())->toHaveCount(1);
});

test('uploading a replacement removes the previous image', function () {
    $oldImagePath = UploadedFile::fake()
        ->image('old-category.png')
        ->store('categories', 'public');

    $category = Category::factory()->create([
        'name' => 'Original Category',
        'image_path' => $oldImagePath,
    ]);

    $newImage = UploadedFile::fake()->image('new-category.png');
    $newImagePath = 'categories/'.$newImage->hashName();

    $this->post(route('admin.categories.update', [
        'category' => $category,
    ]), [
        '_method' => 'patch',
        'name' => 'Updated Category',
        'image' => $newImage,
    ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.categories'));

    $category->refresh();

    expect($category->name)->toBe('Updated Category')
        ->and($category->image_path)->toBe($newImagePath)
        ->not->toBe($oldImagePath);

    Storage::disk('public')->assertExists($newImagePath);
    Storage::disk('public')->assertMissing($oldImagePath);

    expect(Storage::disk('public')->allFiles())->toHaveCount(1);
});

test('an image can be added to a category without a previous image', function () {
    $category = Category::factory()->create([
        'image_path' => null,
    ]);

    $image = UploadedFile::fake()->image('category.png');
    $imagePath = 'categories/'.$image->hashName();

    $this->post(route('admin.categories.update', [
        'category' => $category,
    ]), [
        '_method' => 'patch',
        'name' => $category->name,
        'image' => $image,
    ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.categories'));

    $category->refresh();

    expect($category->image_path)->toBe($imagePath);

    Storage::disk('public')->assertExists($imagePath);
});

test('invalid replacement images preserve the category and existing image', function (
    string $imageType,
) {
    $oldImagePath = UploadedFile::fake()
        ->image('old-category.png')
        ->store('categories', 'public');

    $category = Category::factory()->create([
        'name' => 'Original Category',
        'image_path' => $oldImagePath,
    ]);

    $image = match ($imageType) {
        'pdf' => UploadedFile::fake()->create(
            'document.pdf',
            100,
            'application/pdf',
        ),
        'gif' => UploadedFile::fake()->image('category.gif'),
        'oversized' => UploadedFile::fake()
            ->image('category.png')
            ->size(2049),
    };

    $this->post(route('admin.categories.update', [
        'category' => $category,
    ]), [
        '_method' => 'patch',
        'name' => 'Updated Category',
        'image' => $image,
    ])->assertSessionHasErrors('image');

    $category->refresh();

    expect($category->name)->toBe('Original Category')
        ->and($category->image_path)->toBe($oldImagePath);

    Storage::disk('public')->assertExists($oldImagePath);

    expect(Storage::disk('public')->allFiles())->toHaveCount(1);
})->with([
    'non-image file' => ['pdf'],
    'unsupported image format' => ['gif'],
    'image larger than 2 MB' => ['oversized'],
]);

test('failed update removes the new image and preserves the previous image', function () {
    $oldImagePath = UploadedFile::fake()
        ->image('old-category.png')
        ->store('categories', 'public');

    $category = Category::factory()->create([
        'name' => 'Original Category',
        'image_path' => $oldImagePath,
    ]);

    $newImage = UploadedFile::fake()->image('new-category.png');
    $newImagePath = 'categories/'.$newImage->hashName();

    Category::updating(function (Category $category) use ($newImagePath) {
        expect($category->image_path)->toBe($newImagePath);

        Storage::disk('public')->assertExists($newImagePath);

        throw new RuntimeException('Simulated category update failure.');
    });

    $this->withoutExceptionHandling();

    expect(fn () => $this->post(route('admin.categories.update', [
        'category' => $category,
    ]), [
        '_method' => 'patch',
        'name' => 'Updated Category',
        'image' => $newImage,
    ]))->toThrow(
        RuntimeException::class,
        'Simulated category update failure.',
    );

    $category->refresh();

    expect($category->name)->toBe('Original Category')
        ->and($category->image_path)->toBe($oldImagePath);

    Storage::disk('public')->assertExists($oldImagePath);
    Storage::disk('public')->assertMissing($newImagePath);

    expect(Storage::disk('public')->allFiles())->toHaveCount(1);
});

test('deleting an empty category also removes its image', function () {
    $imagePath = UploadedFile::fake()
        ->image('category.png')
        ->store('categories', 'public');

    $category = Category::factory()->create([
        'image_path' => $imagePath,
    ]);

    $this->delete(route('admin.categories.destroy', [
        'category' => $category,
    ]))
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.categories'));

    $this->assertDatabaseMissing('categories', [
        'id' => $category->id,
    ]);

    Storage::disk('public')->assertMissing($imagePath);
});

test('rejected deletion preserves the category image and its products', function () {
    $imagePath = UploadedFile::fake()
        ->image('category.png')
        ->store('categories', 'public');

    $category = Category::factory()->create([
        'image_path' => $imagePath,
    ]);

    $product = Product::factory()->create([
        'category_id' => $category->id,
    ]);

    $this->delete(route('admin.categories.destroy', [
        'category' => $category,
    ]))->assertSessionHasErrors('name');

    $this->assertDatabaseHas('categories', [
        'id' => $category->id,
        'image_path' => $imagePath,
    ]);

    $this->assertDatabaseHas('products', [
        'id' => $product->id,
        'category_id' => $category->id,
    ]);

    Storage::disk('public')->assertExists($imagePath);
});

test('failed database deletion preserves the category and image', function () {
    $imagePath = UploadedFile::fake()
        ->image('category.png')
        ->store('categories', 'public');

    $category = Category::factory()->create([
        'image_path' => $imagePath,
    ]);

    Category::deleting(function () {
        throw new RuntimeException('Simulated category deletion failure.');
    });

    $this->withoutExceptionHandling();

    expect(fn () => $this->delete(route('admin.categories.destroy', [
        'category' => $category,
    ])))->toThrow(
        RuntimeException::class,
        'Simulated category deletion failure.',
    );

    $this->assertDatabaseHas('categories', [
        'id' => $category->id,
        'image_path' => $imagePath,
    ]);

    Storage::disk('public')->assertExists($imagePath);
});

test('homepage returns category images and includes empty categories', function () {
    $categoryWithImage = Category::factory()->create([
        'name' => 'Beverages',
        'image_path' => 'categories/beverages.png',
    ]);

    $categoryWithoutImage = Category::factory()->create([
        'name' => 'Pantry',
        'image_path' => null,
    ]);

    $inactiveOnlyCategory = Category::factory()->create([
        'name' => 'Snacks',
        'image_path' => 'categories/snacks.png',
    ]);

    Product::factory()->create([
        'category_id' => $inactiveOnlyCategory->id,
        'is_active' => false,
    ]);

    $this->get(route('home'))
        ->assertOk()
        ->assertInertia(
            fn (Assert $page) => $page
                ->component('home')
                ->has('categories', 3)
                ->where('categories.0.id', $categoryWithImage->id)
                ->where('categories.0.image_path', 'categories/beverages.png')
                ->where('categories.0.products_count', 0)
                ->where('categories.1.id', $categoryWithoutImage->id)
                ->where('categories.1.image_path', null)
                ->where('categories.1.products_count', 0)
                ->where('categories.2.id', $inactiveOnlyCategory->id)
                ->where('categories.2.image_path', 'categories/snacks.png')
                ->where('categories.2.products_count', 0)
        );
});

test('category counts include active out of stock products and exclude inactive products', function () {
    $category = Category::factory()->create();

    Product::factory()->create([
        'category_id' => $category->id,
        'is_active' => true,
        'available_stock' => 10,
    ]);

    Product::factory()->create([
        'category_id' => $category->id,
        'is_active' => true,
        'available_stock' => 0,
    ]);

    Product::factory()->create([
        'category_id' => $category->id,
        'is_active' => false,
        'available_stock' => 10,
    ]);

    $this->get(route('home'))
        ->assertOk()
        ->assertInertia(
            fn (Assert $page) => $page
                ->component('home')
                ->has('categories', 1)
                ->where('categories.0.id', $category->id)
                ->where('categories.0.products_count', 2)
                ->where('products.total', 2)
        );
});

test('product filters do not change category options images or counts', function () {
    $beverages = Category::factory()->create([
        'name' => 'Beverages',
        'image_path' => 'categories/beverages.png',
    ]);

    $pantry = Category::factory()->create([
        'name' => 'Pantry',
        'image_path' => null,
    ]);

    $coffee = Product::factory()->create([
        'category_id' => $beverages->id,
        'name' => 'Ground Coffee',
        'sku' => 'COFFEE-001',
        'is_active' => true,
    ]);

    Product::factory()->create([
        'category_id' => $beverages->id,
        'name' => 'Chamomile Tea',
        'sku' => 'TEA-001',
        'is_active' => true,
    ]);

    Product::factory()->create([
        'category_id' => $beverages->id,
        'name' => 'Instant Coffee',
        'sku' => 'COFFEE-002',
        'is_active' => false,
    ]);

    Product::factory()->create([
        'category_id' => $pantry->id,
        'name' => 'Long Grain Rice',
        'sku' => 'RICE-001',
        'is_active' => true,
    ]);

    $this->get(route('home', [
        'search' => 'Coffee',
        'category' => $beverages->id,
    ]))
        ->assertOk()
        ->assertInertia(
            fn (Assert $page) => $page
                ->component('home')
                ->has('products.data', 1)
                ->where('products.data.0.id', $coffee->id)
                ->where('products.total', 1)
                ->where('filters.search', 'Coffee')
                ->where('filters.category', (string) $beverages->id)
                ->has('categories', 2)
                ->where('categories.0.id', $beverages->id)
                ->where('categories.0.image_path', 'categories/beverages.png')
                ->where('categories.0.products_count', 2)
                ->where('categories.1.id', $pantry->id)
                ->where('categories.1.image_path', null)
                ->where('categories.1.products_count', 1)
        );
});
