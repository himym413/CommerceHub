<?php

use App\Enums\AccessLevel;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Staff;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\RoleSeeder;

test('authorized staff can update role details and replace a permission level', function () {
    $this->seed(RoleSeeder::class);
    $this->seed(PermissionSeeder::class);
    $this->seed(RolePermissionSeeder::class);

    $adminRole = Role::where('slug', 'admin')->firstOrFail();

    $staffMember = Staff::factory()->for($adminRole)->create([
        'is_active' => true,
    ]);

    $this->actingAs($staffMember, 'staff');

    $managerRole = Role::where('slug', 'manager')->firstOrFail();

    $managerOriginalSlug = $managerRole->slug;
    $managerOriginalPermissionIds = [];

    foreach ($managerRole->permissions as $permission) {
        $managerOriginalPermissionIds[] = $permission->id;
    }

    $payload = [
        'name' => 'Store Manager',
        'description' => 'Manages catalog and orders',
        'permissions' => $managerRole->permissions
            ->map(fn ($permission) => [
                'name' => $permission->name,
                'access_level' => $permission->name === 'manage-products'
                    ? AccessLevel::VIEW->value
                    : $permission->access_level->value,
            ])
            ->all(),
    ];

    $editProductsPermissionId = Permission::where('name', 'manage-products')->where('access_level', AccessLevel::EDIT->value)->firstOrFail()->id;
    $viewProductsPermissionId = Permission::where('name', 'manage-products')->where('access_level', AccessLevel::VIEW->value)->firstOrFail()->id;

    $this->patch(
        route('admin.roles.update', ['role' => $managerRole]),
        $payload,
    )
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.roles'));

    $this->assertDatabaseHas('roles', [
        'id' => $managerRole->id,
        'name' => 'Store Manager',
        'description' => 'Manages catalog and orders',
        'slug' => $managerOriginalSlug,
    ]);

    $this->assertDatabaseHas('permission_role', [
        'role_id' => $managerRole->id,
        'permission_id' => $viewProductsPermissionId,
    ]);

    $this->assertDatabaseMissing('permission_role', [
        'role_id' => $managerRole->id,
        'permission_id' => $editProductsPermissionId,
    ]);

    foreach ($managerOriginalPermissionIds as $permissionId) {
        if ($permissionId === $editProductsPermissionId) {
            continue;
        }

        $this->assertDatabaseHas('permission_role', [
            'role_id' => $managerRole->id,
            'permission_id' => $permissionId,
        ]);
    }

    expect($managerRole->permissions()->count())->toBe(8);
});

test('staff with view-level role permission cannot update roles', function () {
    $this->seed(RoleSeeder::class);
    $this->seed(PermissionSeeder::class);
    $this->seed(RolePermissionSeeder::class);

    $permission = Permission::where('name', 'manage-roles')->where('access_level', AccessLevel::VIEW->value)->firstOrFail();

    $staffMember = Staff::factory()->create([
        'is_active' => true,
    ]);

    $staffMember->role->permissions()->attach($permission);

    $managerRole = Role::where('slug', 'manager')->firstOrFail();

    $managerOriginalDetails = [
        'name' => $managerRole->name,
        'description' => $managerRole->description,
        'slug' => $managerRole->slug,
    ];

    $managerOriginalPermissionIds = [];

    foreach ($managerRole->permissions as $permission) {
        $managerOriginalPermissionIds[] = $permission->id;
    }

    $this->actingAs($staffMember, 'staff');

    $payload = [
        'name' => 'Store Manager',
        'description' => 'Manages catalog and orders',
        'permissions' => $managerRole->permissions
            ->map(fn ($permission) => [
                'name' => $permission->name,
                'access_level' => $permission->name === 'manage-products'
                    ? AccessLevel::VIEW->value
                    : $permission->access_level->value,
            ])
            ->all(),
    ];

    $this->patch(
        route('admin.roles.update', ['role' => $managerRole]),
        $payload,
    )->assertForbidden();

    $this->assertDatabaseHas('roles', [
        'id' => $managerRole->id,
        'name' => $managerOriginalDetails['name'],
        'description' => $managerOriginalDetails['description'],
        'slug' => $managerOriginalDetails['slug'],
    ]);

    foreach ($managerOriginalPermissionIds as $permissionId) {
        $this->assertDatabaseHas('permission_role', [
            'role_id' => $managerRole->id,
            'permission_id' => $permissionId,
        ]);
    }

    expect($managerRole->permissions()->count())->toBe(8);
});

test('staff with none-level role permission cannot update roles', function () {
    $this->seed(RoleSeeder::class);
    $this->seed(PermissionSeeder::class);
    $this->seed(RolePermissionSeeder::class);

    $permission = Permission::where('name', 'manage-roles')->where('access_level', AccessLevel::NONE->value)->firstOrFail();

    $staffMember = Staff::factory()->create([
        'is_active' => true,
    ]);

    $staffMember->role->permissions()->attach($permission);

    $managerRole = Role::where('slug', 'manager')->firstOrFail();

    $managerOriginalDetails = [
        'name' => $managerRole->name,
        'description' => $managerRole->description,
        'slug' => $managerRole->slug,
    ];

    $managerOriginalPermissionIds = [];

    foreach ($managerRole->permissions as $permission) {
        $managerOriginalPermissionIds[] = $permission->id;
    }

    $this->actingAs($staffMember, 'staff');

    $payload = [
        'name' => 'Store Manager',
        'description' => 'Manages catalog and orders',
        'permissions' => $managerRole->permissions
            ->map(fn ($permission) => [
                'name' => $permission->name,
                'access_level' => $permission->name === 'manage-products'
                    ? AccessLevel::VIEW->value
                    : $permission->access_level->value,
            ])
            ->all(),
    ];

    $this->patch(
        route('admin.roles.update', ['role' => $managerRole]),
        $payload,
    )->assertForbidden();

    $this->assertDatabaseHas('roles', [
        'id' => $managerRole->id,
        'name' => $managerOriginalDetails['name'],
        'description' => $managerOriginalDetails['description'],
        'slug' => $managerOriginalDetails['slug'],
    ]);

    foreach ($managerOriginalPermissionIds as $permissionId) {
        $this->assertDatabaseHas('permission_role', [
            'role_id' => $managerRole->id,
            'permission_id' => $permissionId,
        ]);
    }

    expect($managerRole->permissions()->count())->toBe(8);
});

test('staff without any role permission access level assigned cannot update roles', function () {
    $this->seed(RoleSeeder::class);
    $this->seed(PermissionSeeder::class);
    $this->seed(RolePermissionSeeder::class);

    $staffMember = Staff::factory()->create([
        'is_active' => true,
    ]);

    $managerRole = Role::where('slug', 'manager')->firstOrFail();

    $managerOriginalDetails = [
        'name' => $managerRole->name,
        'description' => $managerRole->description,
        'slug' => $managerRole->slug,
    ];

    $managerOriginalPermissionIds = [];

    foreach ($managerRole->permissions as $permission) {
        $managerOriginalPermissionIds[] = $permission->id;
    }

    $this->actingAs($staffMember, 'staff');

    $payload = [
        'name' => 'Store Manager',
        'description' => 'Manages catalog and orders',
        'permissions' => $managerRole->permissions
            ->map(fn ($permission) => [
                'name' => $permission->name,
                'access_level' => $permission->name === 'manage-products'
                    ? AccessLevel::VIEW->value
                    : $permission->access_level->value,
            ])
            ->all(),
    ];

    $this->patch(
        route('admin.roles.update', ['role' => $managerRole]),
        $payload,
    )->assertForbidden();

    $this->assertDatabaseHas('roles', [
        'id' => $managerRole->id,
        'name' => $managerOriginalDetails['name'],
        'description' => $managerOriginalDetails['description'],
        'slug' => $managerOriginalDetails['slug'],
    ]);

    foreach ($managerOriginalPermissionIds as $permissionId) {
        $this->assertDatabaseHas('permission_role', [
            'role_id' => $managerRole->id,
            'permission_id' => $permissionId,
        ]);
    }

    expect($managerRole->permissions()->count())->toBe(8);
});

test('admin role permission levels cannot be reduced', function (AccessLevel $reducedLevel) {
    $this->seed(RoleSeeder::class);
    $this->seed(PermissionSeeder::class);
    $this->seed(RolePermissionSeeder::class);

    $adminRole = Role::where('slug', 'admin')->firstOrFail();

    $staffMember = Staff::factory()->for($adminRole)->create([
        'is_active' => true,
    ]);

    $this->actingAs($staffMember, 'staff');

    $adminRoleOriginalDetails = [
        'name' => $adminRole->name,
        'description' => $adminRole->description,
        'slug' => $adminRole->slug,
    ];

    $adminRoleOriginalPermissionIds = [];

    foreach ($adminRole->permissions as $permission) {
        $adminRoleOriginalPermissionIds[] = $permission->id;
    }

    $payload = [
        'name' => 'Administrator',
        'description' => 'Full access',
        'permissions' => $adminRole->permissions
            ->map(fn ($permission) => [
                'name' => $permission->name,
                'access_level' => $permission->name === 'manage-products'
                    ? $reducedLevel->value
                    : $permission->access_level->value,
            ])
            ->all(),
    ];

    $productsIndex = array_search(
        'manage-products',
        array_column($payload['permissions'], 'name'),
        true,
    );

    expect($productsIndex)->not->toBeFalse();

    $this->patch(
        route('admin.roles.update', ['role' => $adminRole]),
        $payload,
    )->assertSessionHasErrors(
        "permissions.{$productsIndex}.access_level",
    );

    $this->assertDatabaseHas('roles', [
        'id' => $adminRole->id,
        'name' => $adminRoleOriginalDetails['name'],
        'description' => $adminRoleOriginalDetails['description'],
        'slug' => $adminRoleOriginalDetails['slug'],
    ]);

    foreach ($adminRoleOriginalPermissionIds as $permissionId) {
        $this->assertDatabaseHas('permission_role', [
            'role_id' => $adminRole->id,
            'permission_id' => $permissionId,
        ]);
    }

    expect($adminRole->permissions()->count())->toBe(8);
})->with([
    'reduced to View' => [AccessLevel::VIEW],
    'reduced to None' => [AccessLevel::NONE],
]);

test('admin role details can be updated while its permissions remain unchanged', function () {
    $this->seed(RoleSeeder::class);
    $this->seed(PermissionSeeder::class);
    $this->seed(RolePermissionSeeder::class);

    $adminRole = Role::where('slug', 'admin')->firstOrFail();

    $staffMember = Staff::factory()->for($adminRole)->create([
        'is_active' => true,
    ]);

    $this->actingAs($staffMember, 'staff');

    $originalPermissionIds = $adminRole->permissions
        ->pluck('id')
        ->all();

    $payload = [
        'name' => 'Administrator',
        'description' => 'Full administrative access.',
        'permissions' => $adminRole->permissions
            ->map(fn ($permission) => [
                'name' => $permission->name,
                'access_level' => $permission->access_level->value,
            ])
            ->all(),
    ];

    $this->patch(
        route('admin.roles.update', ['role' => $adminRole]),
        $payload,
    )
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.roles'));

    $this->assertDatabaseHas('roles', [
        'id' => $adminRole->id,
        'name' => 'Administrator',
        'description' => 'Full administrative access.',
        'slug' => 'admin',
    ]);

    foreach ($originalPermissionIds as $permissionId) {
        $this->assertDatabaseHas('permission_role', [
            'role_id' => $adminRole->id,
            'permission_id' => $permissionId,
        ]);
    }

    expect($adminRole->permissions()->count())->toBe(8);
});

test('incomplete permission lists are rejected without changing the role', function () {
    $this->seed(RoleSeeder::class);
    $this->seed(PermissionSeeder::class);
    $this->seed(RolePermissionSeeder::class);

    $adminRole = Role::where('slug', 'admin')->firstOrFail();

    $staffMember = Staff::factory()->for($adminRole)->create([
        'is_active' => true,
    ]);

    $this->actingAs($staffMember, 'staff');

    $managerRole = Role::where('slug', 'manager')->firstOrFail();

    $originalDetails = $managerRole->only([
        'id',
        'name',
        'description',
        'slug',
    ]);

    $originalPermissionIds = $managerRole->permissions
        ->pluck('id')
        ->all();

    $payload = [
        'name' => 'Store Manager',
        'description' => 'Manages catalog and orders.',
        'permissions' => $managerRole->permissions
            ->map(fn ($permission) => [
                'name' => $permission->name,
                'access_level' => $permission->access_level->value,
            ])
            ->all(),
    ];

    array_pop($payload['permissions']);

    $this->patch(
        route('admin.roles.update', ['role' => $managerRole]),
        $payload,
    )->assertSessionHasErrors('permissions');

    $this->assertDatabaseHas('roles', $originalDetails);

    foreach ($originalPermissionIds as $permissionId) {
        $this->assertDatabaseHas('permission_role', [
            'role_id' => $managerRole->id,
            'permission_id' => $permissionId,
        ]);
    }

    expect($managerRole->permissions()->count())->toBe(8);
});

test('invalid access levels are rejected without changing the role', function (mixed $invalidLevel) {
    $this->seed(RoleSeeder::class);
    $this->seed(PermissionSeeder::class);
    $this->seed(RolePermissionSeeder::class);

    $adminRole = Role::where('slug', 'admin')->firstOrFail();

    $staffMember = Staff::factory()->for($adminRole)->create([
        'is_active' => true,
    ]);

    $this->actingAs($staffMember, 'staff');

    $managerRole = Role::where('slug', 'manager')->firstOrFail();

    $originalDetails = $managerRole->only([
        'id',
        'name',
        'description',
        'slug',
    ]);

    $originalPermissionIds = $managerRole->permissions
        ->pluck('id')
        ->all();

    $payload = [
        'name' => 'Store Manager',
        'description' => 'Manages catalog and orders.',
        'permissions' => $managerRole->permissions
            ->map(fn ($permission) => [
                'name' => $permission->name,
                'access_level' => $permission->name === 'manage-products'
                    ? $invalidLevel
                    : $permission->access_level->value,
            ])
            ->all(),
    ];

    $productsIndex = array_search(
        'manage-products',
        array_column($payload['permissions'], 'name'),
        true,
    );

    expect($productsIndex)->not->toBeFalse();

    $this->patch(
        route('admin.roles.update', ['role' => $managerRole]),
        $payload,
    )->assertSessionHasErrors(
        "permissions.{$productsIndex}.access_level",
    );

    $this->assertDatabaseHas('roles', $originalDetails);

    foreach ($originalPermissionIds as $permissionId) {
        $this->assertDatabaseHas('permission_role', [
            'role_id' => $managerRole->id,
            'permission_id' => $permissionId,
        ]);
    }

    expect($managerRole->permissions()->count())->toBe(8);
})->with([
    'negative level' => [-1],
    'out-of-range level' => [3],
    'non-integer level' => ['invalid'],
    'null level' => [null],
]);

test('duplicate permission names are rejected without changing the role', function () {
    $this->seed(RoleSeeder::class);
    $this->seed(PermissionSeeder::class);
    $this->seed(RolePermissionSeeder::class);

    $adminRole = Role::where('slug', 'admin')->firstOrFail();

    $staffMember = Staff::factory()->for($adminRole)->create([
        'is_active' => true,
    ]);

    $this->actingAs($staffMember, 'staff');

    $managerRole = Role::where('slug', 'manager')->firstOrFail();

    $originalDetails = $managerRole->only([
        'id',
        'name',
        'description',
        'slug',
    ]);

    $originalPermissionIds = $managerRole->permissions
        ->pluck('id')
        ->all();

    $payload = [
        'name' => 'Store Manager',
        'description' => 'Manages catalog and orders.',
        'permissions' => $managerRole->permissions
            ->map(fn ($permission) => [
                'name' => $permission->name,
                'access_level' => $permission->access_level->value,
            ])
            ->all(),
    ];

    $payload['permissions'][1] = $payload['permissions'][0];

    $this->patch(
        route('admin.roles.update', ['role' => $managerRole]),
        $payload,
    )->assertSessionHasErrors('permissions.1.name');

    $this->assertDatabaseHas('roles', $originalDetails);

    foreach ($originalPermissionIds as $permissionId) {
        $this->assertDatabaseHas('permission_role', [
            'role_id' => $managerRole->id,
            'permission_id' => $permissionId,
        ]);
    }

    expect($managerRole->permissions()->count())->toBe(8);
});

test('unknown permission names are rejected without changing the role', function () {
    $this->seed(RoleSeeder::class);
    $this->seed(PermissionSeeder::class);
    $this->seed(RolePermissionSeeder::class);

    $adminRole = Role::where('slug', 'admin')->firstOrFail();

    $staffMember = Staff::factory()->for($adminRole)->create([
        'is_active' => true,
    ]);

    $this->actingAs($staffMember, 'staff');

    $managerRole = Role::where('slug', 'manager')->firstOrFail();

    $originalDetails = $managerRole->only([
        'id',
        'name',
        'description',
        'slug',
    ]);

    $originalPermissionIds = $managerRole->permissions()
        ->pluck('permissions.id')
        ->sort()
        ->values()
        ->all();

    $payload = [
        'name' => 'Store Manager',
        'description' => 'Manages catalog and orders',
        'permissions' => $managerRole->permissions
            ->map(fn (Permission $permission) => [
                'name' => $permission->name,
                'access_level' => $permission->access_level->value,
            ])
            ->values()
            ->all(),
    ];

    $payload['permissions'][0]['name'] = 'unknown-permission';

    $this->patch(
        route('admin.roles.update', ['role' => $managerRole]),
        $payload,
    )->assertSessionHasErrors('permissions.0.name');

    $this->assertDatabaseHas('roles', $originalDetails);

    $currentPermissionIds = $managerRole->permissions()
        ->pluck('permissions.id')
        ->sort()
        ->values()
        ->all();

    expect($currentPermissionIds)->toBe($originalPermissionIds);
});

test('unavailable permission variants are rejected without changing the role', function () {
    $this->seed(RoleSeeder::class);
    $this->seed(PermissionSeeder::class);
    $this->seed(RolePermissionSeeder::class);

    $adminRole = Role::where('slug', 'admin')->firstOrFail();

    $staffMember = Staff::factory()->for($adminRole)->create([
        'is_active' => true,
    ]);

    $this->actingAs($staffMember, 'staff');

    $managerRole = Role::where('slug', 'manager')->firstOrFail();

    $originalDetails = $managerRole->only([
        'id',
        'name',
        'description',
        'slug',
    ]);

    $originalPermissionIds = $managerRole->permissions()
        ->pluck('permissions.id')
        ->sort()
        ->values()
        ->all();

    // This variant is not assigned to any seeded role.
    Permission::where('name', 'manage-products')
        ->where('access_level', AccessLevel::NONE->value)
        ->firstOrFail()
        ->delete();

    $payload = [
        'name' => 'Store Manager',
        'description' => 'Manages catalog and orders',
        'permissions' => $managerRole->permissions
            ->map(fn (Permission $permission) => [
                'name' => $permission->name,
                'access_level' => $permission->name === 'manage-products'
                    ? AccessLevel::NONE->value
                    : $permission->access_level->value,
            ])
            ->values()
            ->all(),
    ];

    $productsIndex = array_search(
        'manage-products',
        array_column($payload['permissions'], 'name'),
        true,
    );

    expect($productsIndex)->not->toBeFalse();

    $this->patch(
        route('admin.roles.update', ['role' => $managerRole]),
        $payload,
    )->assertSessionHasErrors("permissions.{$productsIndex}.access_level");

    $this->assertDatabaseHas('roles', $originalDetails);

    $currentPermissionIds = $managerRole->permissions()
        ->pluck('permissions.id')
        ->sort()
        ->values()
        ->all();

    expect($currentPermissionIds)->toBe($originalPermissionIds);
});

test('submitted slugs cannot change a role identifier', function () {
    $this->seed(RoleSeeder::class);
    $this->seed(PermissionSeeder::class);
    $this->seed(RolePermissionSeeder::class);

    $adminRole = Role::where('slug', 'admin')->firstOrFail();

    $staffMember = Staff::factory()->for($adminRole)->create([
        'is_active' => true,
    ]);

    $this->actingAs($staffMember, 'staff');

    $managerRole = Role::where('slug', 'manager')->firstOrFail();

    $originalSlug = $managerRole->slug;

    $originalPermissionIds = $managerRole->permissions()
        ->pluck('permissions.id')
        ->sort()
        ->values()
        ->all();

    $payload = [
        'name' => 'Store Manager',
        'description' => 'Manages catalog and orders',
        'slug' => 'replacement-manager',
        'permissions' => $managerRole->permissions
            ->map(fn (Permission $permission) => [
                'name' => $permission->name,
                'access_level' => $permission->access_level->value,
            ])
            ->values()
            ->all(),
    ];

    $this->patch(
        route('admin.roles.update', ['role' => $managerRole]),
        $payload,
    )
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.roles'));

    $this->assertDatabaseHas('roles', [
        'id' => $managerRole->id,
        'name' => $payload['name'],
        'description' => $payload['description'],
        'slug' => $originalSlug,
    ]);

    $currentPermissionIds = $managerRole->permissions()
        ->pluck('permissions.id')
        ->sort()
        ->values()
        ->all();

    expect($currentPermissionIds)->toBe($originalPermissionIds);
});

test('role descriptions can be cleared', function (?string $description) {
    $this->seed(RoleSeeder::class);
    $this->seed(PermissionSeeder::class);
    $this->seed(RolePermissionSeeder::class);

    $adminRole = Role::where('slug', 'admin')->firstOrFail();

    $staffMember = Staff::factory()->for($adminRole)->create([
        'is_active' => true,
    ]);

    $this->actingAs($staffMember, 'staff');

    $managerRole = Role::where('slug', 'manager')->firstOrFail();

    $managerRole->update([
        'description' => 'Existing description',
    ]);

    $originalSlug = $managerRole->slug;

    $originalPermissionIds = $managerRole->permissions()
        ->pluck('permissions.id')
        ->sort()
        ->values()
        ->all();

    $payload = [
        'name' => $managerRole->name,
        'description' => $description,
        'permissions' => $managerRole->permissions
            ->map(fn (Permission $permission) => [
                'name' => $permission->name,
                'access_level' => $permission->access_level->value,
            ])
            ->values()
            ->all(),
    ];

    $this->patch(
        route('admin.roles.update', ['role' => $managerRole]),
        $payload,
    )
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.roles'));

    $this->assertDatabaseHas('roles', [
        'id' => $managerRole->id,
        'name' => $managerRole->name,
        'description' => null,
        'slug' => $originalSlug,
    ]);

    $currentPermissionIds = $managerRole->permissions()
        ->pluck('permissions.id')
        ->sort()
        ->values()
        ->all();

    expect($currentPermissionIds)->toBe($originalPermissionIds);
})->with([
    'null description' => [null],
    'empty description' => [''],
]);

test('all permissions on a non-admin role can be set to None', function () {
    $this->seed(RoleSeeder::class);
    $this->seed(PermissionSeeder::class);
    $this->seed(RolePermissionSeeder::class);

    $adminRole = Role::where('slug', 'admin')->firstOrFail();

    $staffMember = Staff::factory()->for($adminRole)->create([
        'is_active' => true,
    ]);

    $this->actingAs($staffMember, 'staff');

    $managerRole = Role::where('slug', 'manager')->firstOrFail();

    $originalSlug = $managerRole->slug;

    $payload = [
        'name' => 'Store Manager',
        'description' => 'No access assigned',
        'permissions' => $managerRole->permissions
            ->map(fn (Permission $permission) => [
                'name' => $permission->name,
                'access_level' => AccessLevel::NONE->value,
            ])
            ->values()
            ->all(),
    ];

    $this->patch(
        route('admin.roles.update', ['role' => $managerRole]),
        $payload,
    )
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.roles'));

    $this->assertDatabaseHas('roles', [
        'id' => $managerRole->id,
        'name' => $payload['name'],
        'description' => $payload['description'],
        'slug' => $originalSlug,
    ]);

    $expectedPermissionIds = Permission::where(
        'access_level',
        AccessLevel::NONE->value,
    )
        ->pluck('id')
        ->sort()
        ->values()
        ->all();

    $currentPermissionIds = $managerRole->permissions()
        ->pluck('permissions.id')
        ->sort()
        ->values()
        ->all();

    expect($currentPermissionIds)->toHaveCount(8);
    expect($currentPermissionIds)->toBe($expectedPermissionIds);
});

test('renaming Admin does not remove its permission protection', function () {
    $this->seed(RoleSeeder::class);
    $this->seed(PermissionSeeder::class);
    $this->seed(RolePermissionSeeder::class);

    $adminRole = Role::where('slug', 'admin')->firstOrFail();

    $adminRole->update([
        'name' => 'Administrator',
    ]);

    $staffMember = Staff::factory()->for($adminRole)->create([
        'is_active' => true,
    ]);

    $this->actingAs($staffMember, 'staff');

    $originalDetails = $adminRole->only([
        'id',
        'name',
        'description',
        'slug',
    ]);

    $originalPermissionIds = $adminRole->permissions()
        ->pluck('permissions.id')
        ->sort()
        ->values()
        ->all();

    $payload = [
        'name' => 'Platform Administrator',
        'description' => 'Changed description',
        'permissions' => $adminRole->permissions
            ->map(fn (Permission $permission) => [
                'name' => $permission->name,
                'access_level' => $permission->name === 'manage-products'
                    ? AccessLevel::VIEW->value
                    : $permission->access_level->value,
            ])
            ->values()
            ->all(),
    ];

    $productsIndex = array_search(
        'manage-products',
        array_column($payload['permissions'], 'name'),
        true,
    );

    expect($productsIndex)->not->toBeFalse();

    $this->patch(
        route('admin.roles.update', ['role' => $adminRole]),
        $payload,
    )->assertSessionHasErrors("permissions.{$productsIndex}.access_level");

    $this->assertDatabaseHas('roles', $originalDetails);

    $currentPermissionIds = $adminRole->permissions()
        ->pluck('permissions.id')
        ->sort()
        ->values()
        ->all();

    expect($currentPermissionIds)->toBe($originalPermissionIds);
});

test('self-updates redirect according to remaining role access', function (
    AccessLevel $newLevel,
    string $expectedRoute,
) {
    $this->seed(RoleSeeder::class);
    $this->seed(PermissionSeeder::class);
    $this->seed(RolePermissionSeeder::class);

    $managerRole = Role::where('slug', 'manager')->firstOrFail();

    $editRolesPermission = Permission::where('name', 'manage-roles')
        ->where('access_level', AccessLevel::EDIT->value)
        ->firstOrFail();

    // Give this role permission to perform the update initially.
    $permissionIds = $managerRole->permissions
        ->map(fn (Permission $permission) => $permission->name === 'manage-roles'
            ? $editRolesPermission->id
            : $permission->id)
        ->all();

    $managerRole->permissions()->sync($permissionIds);
    $managerRole->load('permissions');

    $staffMember = Staff::factory()->for($managerRole)->create([
        'is_active' => true,
    ]);

    $this->actingAs($staffMember, 'staff');

    $originalSlug = $managerRole->slug;

    $payload = [
        'name' => 'Store Manager',
        'description' => 'Updated manager role',
        'permissions' => $managerRole->permissions
            ->map(fn (Permission $permission) => [
                'name' => $permission->name,
                'access_level' => $permission->name === 'manage-roles'
                    ? $newLevel->value
                    : $permission->access_level->value,
            ])
            ->values()
            ->all(),
    ];

    $this->patch(
        route('admin.roles.update', ['role' => $managerRole]),
        $payload,
    )
        ->assertSessionHasNoErrors()
        ->assertRedirect(route($expectedRoute));

    $this->assertDatabaseHas('roles', [
        'id' => $managerRole->id,
        'name' => $payload['name'],
        'description' => $payload['description'],
        'slug' => $originalSlug,
    ]);

    $replacementPermission = Permission::where('name', 'manage-roles')
        ->where('access_level', $newLevel->value)
        ->firstOrFail();

    $expectedPermissionIds = array_values(array_diff(
        $permissionIds,
        [$editRolesPermission->id],
    ));

    $expectedPermissionIds[] = $replacementPermission->id;
    sort($expectedPermissionIds);

    $currentPermissionIds = $managerRole->permissions()
        ->pluck('permissions.id')
        ->sort()
        ->values()
        ->all();

    expect($currentPermissionIds)->toBe($expectedPermissionIds);

    $canViewRoles = $newLevel === AccessLevel::VIEW;

    expect($staffMember->can('view-roles'))->toBe($canViewRoles);
    expect($staffMember->can('manage-roles'))->toBeFalse();

    $this->get(route('admin.roles'))
        ->assertStatus($canViewRoles ? 200 : 403);
})->with([
    'retains View access' => [AccessLevel::VIEW, 'admin.roles'],
    'removes role access' => [AccessLevel::NONE, 'admin.dashboard'],
]);

test('invalid role update input leaves the role unchanged', function (
    string $field,
    mixed $invalidValue,
    string $errorField,
) {
    $this->seed(RoleSeeder::class);
    $this->seed(PermissionSeeder::class);
    $this->seed(RolePermissionSeeder::class);

    $adminRole = Role::where('slug', 'admin')->firstOrFail();

    $staffMember = Staff::factory()->for($adminRole)->create([
        'is_active' => true,
    ]);

    $this->actingAs($staffMember, 'staff');

    $managerRole = Role::where('slug', 'manager')->firstOrFail();

    $originalDetails = $managerRole->only([
        'id',
        'name',
        'description',
        'slug',
    ]);

    $originalPermissionIds = $managerRole->permissions()
        ->pluck('permissions.id')
        ->sort()
        ->values()
        ->all();

    $payload = [
        'name' => 'Store Manager',
        'description' => 'Manages catalog and orders',
        'permissions' => $managerRole->permissions
            ->map(fn (Permission $permission) => [
                'name' => $permission->name,
                'access_level' => $permission->access_level->value,
            ])
            ->values()
            ->all(),
    ];

    data_set($payload, $field, $invalidValue);

    $this->patch(
        route('admin.roles.update', ['role' => $managerRole]),
        $payload,
    )->assertSessionHasErrors($errorField);

    $this->assertDatabaseHas('roles', $originalDetails);

    $currentPermissionIds = $managerRole->permissions()
        ->pluck('permissions.id')
        ->sort()
        ->values()
        ->all();

    expect($currentPermissionIds)->toBe($originalPermissionIds);
})->with([
    'empty name' => ['name', '', 'name'],
    'name too long' => ['name', str_repeat('a', 101), 'name'],
    'name not a string' => ['name', 123, 'name'],
    'description too long' => ['description', str_repeat('a', 256), 'description'],
    'description not a string' => ['description', ['invalid'], 'description'],
    'null permissions' => ['permissions', null, 'permissions'],
    'permissions not an array' => ['permissions', 'invalid', 'permissions'],
    'empty permissions' => ['permissions', [], 'permissions'],
    'permission entry not an array' => ['permissions.0', 'invalid', 'permissions.0'],
    'permission name not a string' => ['permissions.0.name', 123, 'permissions.0.name'],
    'unexpected permission key' => ['permissions.0.unexpected', true, 'permissions.0'],
]);

test('missing required role update fields leave the role unchanged', function (
    string $field,
) {
    $this->seed(RoleSeeder::class);
    $this->seed(PermissionSeeder::class);
    $this->seed(RolePermissionSeeder::class);

    $adminRole = Role::where('slug', 'admin')->firstOrFail();

    $staffMember = Staff::factory()->for($adminRole)->create([
        'is_active' => true,
    ]);

    $this->actingAs($staffMember, 'staff');

    $managerRole = Role::where('slug', 'manager')->firstOrFail();

    $originalDetails = $managerRole->only([
        'id',
        'name',
        'description',
        'slug',
    ]);

    $originalPermissionIds = $managerRole->permissions()
        ->pluck('permissions.id')
        ->sort()
        ->values()
        ->all();

    $payload = [
        'name' => 'Store Manager',
        'description' => 'Manages catalog and orders',
        'permissions' => $managerRole->permissions
            ->map(fn (Permission $permission) => [
                'name' => $permission->name,
                'access_level' => $permission->access_level->value,
            ])
            ->values()
            ->all(),
    ];

    data_forget($payload, $field);

    $this->patch(
        route('admin.roles.update', ['role' => $managerRole]),
        $payload,
    )->assertSessionHasErrors($field);

    $this->assertDatabaseHas('roles', $originalDetails);

    $currentPermissionIds = $managerRole->permissions()
        ->pluck('permissions.id')
        ->sort()
        ->values()
        ->all();

    expect($currentPermissionIds)->toBe($originalPermissionIds);
})->with([
    'missing name' => ['name'],
    'missing permissions' => ['permissions'],
    'missing permission name' => ['permissions.0.name'],
    'missing permission access level' => ['permissions.0.access_level'],
]);

test('unauthorized accounts cannot update roles', function (string $accountType) {
    $this->seed(RoleSeeder::class);
    $this->seed(PermissionSeeder::class);
    $this->seed(RolePermissionSeeder::class);

    $managerRole = Role::where('slug', 'manager')->firstOrFail();

    $originalDetails = $managerRole->only([
        'id',
        'name',
        'description',
        'slug',
    ]);

    $originalPermissionIds = $managerRole->permissions()
        ->pluck('permissions.id')
        ->sort()
        ->values()
        ->all();

    if ($accountType === 'customer') {
        $this->actingAs(User::factory()->create(), 'web');
    } elseif ($accountType === 'inactive-staff') {
        $adminRole = Role::where('slug', 'admin')->firstOrFail();

        $staffMember = Staff::factory()->for($adminRole)->create([
            'is_active' => false,
        ]);

        $this->actingAs($staffMember, 'staff');
    }

    $payload = [
        'name' => 'Store Manager',
        'description' => 'Manages catalog and orders',
        'permissions' => $managerRole->permissions
            ->map(fn (Permission $permission) => [
                'name' => $permission->name,
                'access_level' => $permission->access_level->value,
            ])
            ->values()
            ->all(),
    ];

    $response = $this->patch(
        route('admin.roles.update', ['role' => $managerRole]),
        $payload,
    );

    if ($accountType === 'guest') {
        $response->assertRedirect(route('login'));
    } else {
        $response->assertForbidden();
    }

    $this->assertDatabaseHas('roles', $originalDetails);

    $currentPermissionIds = $managerRole->permissions()
        ->pluck('permissions.id')
        ->sort()
        ->values()
        ->all();

    expect($currentPermissionIds)->toBe($originalPermissionIds);
})->with([
    'guest' => ['guest'],
    'customer' => ['customer'],
    'inactive staff with Edit permission' => ['inactive-staff'],
]);

test('updating a missing role returns 404', function () {
    $this->seed(RoleSeeder::class);
    $this->seed(PermissionSeeder::class);
    $this->seed(RolePermissionSeeder::class);

    $adminRole = Role::where('slug', 'admin')->firstOrFail();

    $staffMember = Staff::factory()->for($adminRole)->create([
        'is_active' => true,
    ]);

    $this->actingAs($staffMember, 'staff');

    $managerRole = Role::where('slug', 'manager')->firstOrFail();

    $payload = [
        'name' => 'Store Manager',
        'description' => 'Manages catalog and orders',
        'permissions' => $managerRole->permissions
            ->map(fn (Permission $permission) => [
                'name' => $permission->name,
                'access_level' => $permission->access_level->value,
            ])
            ->values()
            ->all(),
    ];

    $missingRoleId = (int) Role::max('id') + 1;

    $this->patch(
        route('admin.roles.update', ['role' => $missingRoleId]),
        $payload,
    )->assertNotFound();
});

test('role changes roll back when saving fails after a database write', function () {
    $this->seed(RoleSeeder::class);
    $this->seed(PermissionSeeder::class);
    $this->seed(RolePermissionSeeder::class);

    $adminRole = Role::where('slug', 'admin')->firstOrFail();

    $staffMember = Staff::factory()->for($adminRole)->create([
        'is_active' => true,
    ]);

    $this->actingAs($staffMember, 'staff');

    $managerRole = Role::where('slug', 'manager')->firstOrFail();

    $originalDetails = $managerRole->only([
        'id',
        'name',
        'description',
        'slug',
    ]);

    $originalPermissionIds = $managerRole->permissions()
        ->pluck('permissions.id')
        ->sort()
        ->values()
        ->all();

    $payload = [
        'name' => 'Store Manager',
        'description' => 'Manages catalog and orders',
        'permissions' => $managerRole->permissions
            ->map(fn (Permission $permission) => [
                'name' => $permission->name,
                'access_level' => $permission->name === 'manage-products'
                    ? AccessLevel::VIEW->value
                    : $permission->access_level->value,
            ])
            ->values()
            ->all(),
    ];

    $targetRoleId = $managerRole->id;

    Role::updated(function (Role $updatedRole) use ($targetRoleId): void {
        if ($updatedRole->id === $targetRoleId) {
            throw new RuntimeException('Simulated role update failure.');
        }
    });

    $this->withoutExceptionHandling();

    expect(fn () => $this->patch(
        route('admin.roles.update', ['role' => $managerRole]),
        $payload,
    ))->toThrow(RuntimeException::class, 'Simulated role update failure.');

    $this->assertDatabaseHas('roles', $originalDetails);

    $currentPermissionIds = $managerRole->permissions()
        ->pluck('permissions.id')
        ->sort()
        ->values()
        ->all();

    expect($currentPermissionIds)->toBe($originalPermissionIds);
});
