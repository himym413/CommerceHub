<?php

use App\Enums\AccessLevel;
use App\Models\Category;
use App\Models\Permission;
use App\Models\Staff;

test('staff with view-level category permission can view categories but cannot modify them', function () {
    $permission = Permission::factory()->create([
        'name' => 'manage-categories',
        'access_level' => AccessLevel::VIEW,
    ]);

    $staffMember = Staff::factory()->create([
        'is_active' => true,
    ]);

    $staffMember->role->permissions()->attach($permission);

    $this->actingAs($staffMember, 'staff');

    $category = Category::factory()->create();

    $this->get(route('admin.categories'), [
        'name' => 'New category',
    ])->assertOk();

    $this->post(route('admin.categories.store'))
        ->assertForbidden();

    $this->patch(route('admin.categories.update', ['category' => $category]),
        ['name' => 'Changed category'],
    )->assertForbidden();

    $this->delete(route('admin.categories.destroy', ['category' => $category]))
        ->assertForbidden();

    $this->assertDatabaseCount('categories', 1);

    $this->assertDatabaseMissing('categories', [
        'name' => 'New category',
    ]);

    $this->assertDatabaseHas('categories', [
        'id' => $category->id,
        'name' => $category->name,
    ]);
});

test('staff with none-level category permission cannot view or modify categories', function () {
    $permission = Permission::factory()->create([
        'name' => 'manage-categories',
        'access_level' => AccessLevel::NONE,
    ]);

    $staffMember = Staff::factory()->create([
        'is_active' => true,
    ]);

    $staffMember->role->permissions()->attach($permission);

    $this->actingAs($staffMember, 'staff');

    $category = Category::factory()->create();

    $this->get(route('admin.categories'), [
        'name' => 'New category',
    ])->assertForbidden();

    $this->post(route('admin.categories.store'))
        ->assertForbidden();

    $this->patch(route('admin.categories.update', ['category' => $category]),
        ['name' => 'Changed category'],
    )->assertForbidden();

    $this->delete(route('admin.categories.destroy', ['category' => $category]))
        ->assertForbidden();

    $this->assertDatabaseCount('categories', 1);

    $this->assertDatabaseMissing('categories', [
        'name' => 'New category',
    ]);

    $this->assertDatabaseHas('categories', [
        'id' => $category->id,
        'name' => $category->name,
    ]);
});
