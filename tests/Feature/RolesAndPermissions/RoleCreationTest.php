<?php

use App\Enums\AccessLevel;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Staff;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

test('authorized staff receive the role creation page with None-level permissions set as defaults', function () {
    $this->seed(RoleSeeder::class);
    $this->seed(PermissionSeeder::class);
    $this->seed(RolePermissionSeeder::class);

    $adminRole = Role::where('slug', 'admin')->firstOrFail();

    $staffMember = Staff::factory()->for($adminRole)->create([
        'is_active' => true,
    ]);

    $this->actingAs($staffMember, 'staff');

    $this->get(route('admin.roles.create'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/roles/create')
            ->has('permissions', 8)
            ->where('permissions.0.access_level', 0)
            ->where('permissions.1.access_level', 0)
            ->where('permissions.2.access_level', 0)
            ->where('permissions.3.access_level', 0)
            ->where('permissions.4.access_level', 0)
            ->where('permissions.5.access_level', 0)
            ->where('permissions.6.access_level', 0)
            ->where('permissions.7.access_level', 0)
        );
});

test('authorized staff can create a role with selected permission levels', function () {
    $this->seed(RoleSeeder::class);
    $this->seed(PermissionSeeder::class);
    $this->seed(RolePermissionSeeder::class);

    $adminRole = Role::where('slug', 'admin')->firstOrFail();

    $staffMember = Staff::factory()->for($adminRole)->create([
        'is_active' => true,
    ]);

    $this->actingAs($staffMember, 'staff');

    $payload = [
        'name' => 'Warehouse Manager',
        'description' => 'Manages warehouse operations',
        'permissions' => $adminRole->permissions
            ->map(fn ($permission) => [
                'name' => $permission->name,
                'access_level' => $permission->name === 'manage-products'
                    ? AccessLevel::EDIT->value
                    : ($permission->name === 'manage-categories'
                    ? AccessLevel::VIEW->value
                    : AccessLevel::NONE->value),
            ])
            ->values()
            ->all(),
    ];

    $originalPermissions = Permission::orderBy('id')->get()->toArray();

    $this->post(route('admin.roles.store'), $payload)
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.roles'));

    $role = Role::where('slug', 'warehouse-manager')->firstOrFail();

    $this->assertDatabaseHas('roles', [
        'name' => 'Warehouse Manager',
        'description' => 'Manages warehouse operations',
        'slug' => 'warehouse-manager',
    ]);

    $expectedPermissionIds = [];

    foreach ($payload['permissions'] as $permission) {
        $expectedPermissionIds[] = Permission::where('name', $permission['name'])->where('access_level', $permission['access_level'])->firstOrFail()->id;
    }

    $actualPermissionIds = $role->permissions()
        ->pluck('permissions.id')
        ->all();

    sort($expectedPermissionIds);
    sort($actualPermissionIds);

    expect($actualPermissionIds)->toBe($expectedPermissionIds);

    expect(Permission::orderBy('id')->get()->toArray())
        ->toBe($originalPermissions);
});

test('restricted staff cannot access role creation or create roles', function (?AccessLevel $accessLevel) {
    $this->seed(PermissionSeeder::class);

    $role = Role::factory()->create();

    $staffMember = Staff::factory()->for($role)->create([
        'is_active' => true,
    ]);

    if ($accessLevel !== null) {
        $permission = Permission::where('name', 'manage-roles')->where('access_level', $accessLevel->value)->firstOrFail();
        $staffMember->role->permissions()->attach($permission);
    }

    $this->actingAs($staffMember, 'staff');

    $payload = [
        'name' => 'Warehouse Manager',
        'description' => 'Manages warehouse operations',
        'permissions' => Permission::where('access_level', AccessLevel::NONE->value)
            ->get()
            ->map(fn ($permission) => [
                'name' => $permission->name,
                'access_level' => $permission->name === 'manage-products'
                    ? AccessLevel::EDIT->value
                    : ($permission->name === 'manage-categories'
                        ? AccessLevel::VIEW->value
                        : AccessLevel::NONE->value),
            ])
            ->values()
            ->all(),
    ];

    $this->get(route('admin.roles.create'))
        ->assertForbidden();

    $this->post(route('admin.roles.store'), $payload)
        ->assertForbidden();

    $this->assertDatabaseCount('roles', 1);

    $this->assertDatabaseMissing('roles', [
        'slug' => 'warehouse-manager',
    ]);
})->with([
    'View access' => [AccessLevel::VIEW],
    'None access' => [AccessLevel::NONE],
    'no permission assigned' => [null],
]);

test('unauthorized accounts cannot access role creation or create roles', function (string $accountType) {
    $this->seed(RoleSeeder::class);
    $this->seed(PermissionSeeder::class);
    $this->seed(RolePermissionSeeder::class);

    $adminRole = Role::where('slug', 'admin')->firstOrFail();

    if ($accountType === 'customer') {
        $this->actingAs(User::factory()->create([
            'is_active' => true,
        ]), 'web');
    } elseif ($accountType === 'inactive-staff') {
        $this->actingAs(Staff::factory()->for($adminRole)->create([
            'is_active' => false,
        ]), 'staff');
    }

    $initialRoleCount = Role::count();

    $payload = [
        'name' => 'Warehouse Manager',
        'description' => 'Manages warehouse operations',
        'permissions' => Permission::where('access_level', AccessLevel::NONE->value)
            ->get()
            ->map(fn ($permission) => [
                'name' => $permission->name,
                'access_level' => $permission->name === 'manage-products'
                    ? AccessLevel::EDIT->value
                    : ($permission->name === 'manage-categories'
                        ? AccessLevel::VIEW->value
                        : AccessLevel::NONE->value),
            ])
            ->values()
            ->all(),
    ];

    $pageResponse = $this->get(route('admin.roles.create'));

    $storeResponse = $this->post(route('admin.roles.store'), $payload);

    if ($accountType === 'guest') {
        $pageResponse->assertRedirect(route('login'));
        $storeResponse->assertRedirect(route('login'));
    } else {
        $pageResponse->assertForbidden();
        $storeResponse->assertForbidden();
    }

    $this->assertDatabaseCount('roles', $initialRoleCount);

    $this->assertDatabaseMissing('roles', [
        'slug' => 'warehouse-manager',
    ]);

})->with([
    'guest' => ['guest'],
    'customer' => ['customer'],
    'inactive staff with Edit permission' => ['inactive-staff'],
]);

test('duplicate generated slugs are rejected without changing the existing role', function () {
    $this->seed(RoleSeeder::class);
    $this->seed(PermissionSeeder::class);
    $this->seed(RolePermissionSeeder::class);

    $adminRole = Role::where('slug', 'admin')->firstOrFail();

    $staffMember = Staff::factory()->for($adminRole)->create([
        'is_active' => true,
    ]);

    $this->actingAs($staffMember, 'staff');

    $role = Role::create([
        'name' => 'Warehouse Manager',
        'description' => 'Existing warehouse role',
        'slug' => 'warehouse-manager',
    ]);

    $permissions = Permission::where('access_level', AccessLevel::NONE->value)
        ->get();

    $role->permissions()->sync($permissions->pluck('id')->all());

    $originalDetails = $role->only([
        'id',
        'name',
        'description',
        'slug',
    ]);

    $originalPermissionIds = $role->permissions()
        ->pluck('permissions.id')
        ->sort()
        ->values()
        ->all();

    $initialRoleCount = Role::count();

    $payload = [
        'name' => 'Warehouse-Manager',
        'description' => 'Changed warehouse description',
        'permissions' => $permissions
            ->map(fn (Permission $permission) => [
                'name' => $permission->name,
                'access_level' => match ($permission->name) {
                    'manage-products' => AccessLevel::EDIT->value,
                    'manage-categories' => AccessLevel::VIEW->value,
                    default => AccessLevel::NONE->value,
                },
            ])
            ->values()
            ->all(),
    ];

    $this->from(route('admin.roles.create'))
        ->post(route('admin.roles.store'), $payload)
        ->assertRedirect(route('admin.roles.create'))
        ->assertSessionHasErrors('name');

    $this->assertDatabaseCount('roles', $initialRoleCount);
    $this->assertDatabaseHas('roles', $originalDetails);

    $currentPermissionIds = $role->permissions()
        ->pluck('permissions.id')
        ->sort()
        ->values()
        ->all();

    expect($currentPermissionIds)->toBe($originalPermissionIds);
});

test('the admin slug is reserved even when no Admin role exists', function (
    string $name,
) {
    $this->seed(PermissionSeeder::class);

    $role = Role::factory()->create([
        'name' => 'Role Manager',
        'slug' => 'role-manager',
    ]);

    $permission = Permission::where('name', 'manage-roles')
        ->where('access_level', AccessLevel::EDIT->value)
        ->firstOrFail();

    $role->permissions()->attach($permission);

    $staffMember = Staff::factory()->for($role)->create([
        'is_active' => true,
    ]);

    $this->actingAs($staffMember, 'staff');

    $initialRoleCount = Role::count();

    $payload = [
        'name' => $name,
        'description' => 'Attempted administrative role',
        'permissions' => Permission::where('access_level', AccessLevel::NONE->value)
            ->get()
            ->map(fn (Permission $permission) => [
                'name' => $permission->name,
                'access_level' => AccessLevel::NONE->value,
            ])
            ->values()
            ->all(),
    ];

    $this->from(route('admin.roles.create'))
        ->post(route('admin.roles.store'), $payload)
        ->assertRedirect(route('admin.roles.create'))
        ->assertSessionHasErrors([
            'name' => 'This role name is reserved.',
        ]);

    $this->assertDatabaseCount('roles', $initialRoleCount);

    $this->assertDatabaseMissing('roles', [
        'slug' => 'admin',
    ]);
})->with([
    'canonical name' => ['Admin'],
    'uppercase name' => ['ADMIN'],
    'surrounding whitespace' => [' Admin '],
]);

test('generated role slugs are normalized within the length limit', function (
    string $name,
    string $expectedSlug,
) {
    $this->seed(RoleSeeder::class);
    $this->seed(PermissionSeeder::class);
    $this->seed(RolePermissionSeeder::class);

    $adminRole = Role::where('slug', 'admin')->firstOrFail();

    $staffMember = Staff::factory()->for($adminRole)->create([
        'is_active' => true,
    ]);

    $this->actingAs($staffMember, 'staff');

    $permissions = Permission::where('access_level', AccessLevel::NONE->value)
        ->get();

    $initialRoleCount = Role::count();

    $payload = [
        'name' => $name,
        'description' => null,
        'permissions' => $permissions
            ->map(fn (Permission $permission) => [
                'name' => $permission->name,
                'access_level' => AccessLevel::NONE->value,
            ])
            ->values()
            ->all(),
    ];

    $this->post(route('admin.roles.store'), $payload)
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.roles'));

    $role = Role::where('slug', $expectedSlug)->firstOrFail();

    $this->assertDatabaseCount('roles', $initialRoleCount + 1);

    $this->assertDatabaseHas('roles', [
        'id' => $role->id,
        'name' => $name,
        'description' => null,
        'slug' => $expectedSlug,
    ]);

    expect(strlen($role->slug))->toBeLessThanOrEqual(100);

    $expectedPermissionIds = $permissions->pluck('id')
        ->sort()
        ->values()
        ->all();

    $actualPermissionIds = $role->permissions()
        ->pluck('permissions.id')
        ->sort()
        ->values()
        ->all();

    expect($actualPermissionIds)->toBe($expectedPermissionIds);
})->with([
    'empty slug uses fallback' => [
        '!!!',
        'role',
    ],
    'slug exactly at length limit' => [
        str_repeat('a', 100),
        str_repeat('a', 100),
    ],
    'expanded transliteration is truncated' => [
        str_repeat('ß', 100),
        str_repeat('s', 100),
    ],
    'trailing hyphen from truncation is removed' => [
        str_repeat('ß', 49).'s a',
        str_repeat('s', 99),
    ],
]);

test('invalid role creation input does not create a role', function (
    string $field,
    mixed $value,
    string $errorField,
    bool $removeField,
) {
    $this->seed(RoleSeeder::class);
    $this->seed(PermissionSeeder::class);
    $this->seed(RolePermissionSeeder::class);

    $adminRole = Role::where('slug', 'admin')->firstOrFail();

    $staffMember = Staff::factory()->for($adminRole)->create([
        'is_active' => true,
    ]);

    $this->actingAs($staffMember, 'staff');

    $initialRoleCount = Role::count();

    $payload = [
        'name' => 'Warehouse Manager',
        'description' => 'Manages warehouse operations',
        'permissions' => Permission::where('access_level', AccessLevel::NONE->value)
            ->get()
            ->map(fn (Permission $permission) => [
                'name' => $permission->name,
                'access_level' => AccessLevel::NONE->value,
            ])
            ->values()
            ->all(),
    ];

    if ($removeField) {
        data_forget($payload, $field);
    } else {
        data_set($payload, $field, $value);
    }

    $this->from(route('admin.roles.create'))
        ->post(route('admin.roles.store'), $payload)
        ->assertRedirect(route('admin.roles.create'))
        ->assertSessionHasErrors($errorField);

    $this->assertDatabaseCount('roles', $initialRoleCount);

    $this->assertDatabaseMissing('roles', [
        'slug' => 'warehouse-manager',
    ]);
})->with([
    'missing name' => ['name', null, 'name', true],
    'empty name' => ['name', '', 'name', false],
    'name too long' => ['name', str_repeat('a', 101), 'name', false],
    'name not a string' => ['name', 123, 'name', false],

    'description too long' => ['description', str_repeat('a', 256), 'description', false],
    'description not a string' => ['description', ['invalid'], 'description', false],

    'missing permissions' => ['permissions', null, 'permissions', true],
    'null permissions' => ['permissions', null, 'permissions', false],
    'empty permissions' => ['permissions', [], 'permissions', false],
    'permissions not an array' => ['permissions', 'invalid', 'permissions', false],

    'permission entry not an array' => ['permissions.0', 'invalid', 'permissions.0', false],
    'unexpected permission key' => ['permissions.0.unexpected', true, 'permissions.0', false],
    'missing permission name' => ['permissions.0.name', null, 'permissions.0.name', true],
    'permission name not a string' => ['permissions.0.name', 123, 'permissions.0.name', false],

    'missing access level' => ['permissions.0.access_level', null, 'permissions.0.access_level', true],
    'null access level' => ['permissions.0.access_level', null, 'permissions.0.access_level', false],
    'negative access level' => ['permissions.0.access_level', -1, 'permissions.0.access_level', false],
    'access level above maximum' => ['permissions.0.access_level', 3, 'permissions.0.access_level', false],
    'access level not numeric' => ['permissions.0.access_level', 'invalid', 'permissions.0.access_level', false],
    'fractional access level' => ['permissions.0.access_level', 1.5, 'permissions.0.access_level', false],
]);

test('invalid permission names prevent role creation', function (
    string $scenario,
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

    $initialRoleCount = Role::count();

    $payload = [
        'name' => 'Warehouse Manager',
        'description' => 'Manages warehouse operations',
        'permissions' => Permission::where('access_level', AccessLevel::NONE->value)
            ->get()
            ->map(fn (Permission $permission) => [
                'name' => $permission->name,
                'access_level' => AccessLevel::NONE->value,
            ])
            ->values()
            ->all(),
    ];

    if ($scenario === 'incomplete') {
        array_pop($payload['permissions']);
    } elseif ($scenario === 'duplicate') {
        $payload['permissions'][1] = $payload['permissions'][0];
    } else {
        $payload['permissions'][0]['name'] = 'unknown-permission';
    }

    $this->from(route('admin.roles.create'))
        ->post(route('admin.roles.store'), $payload)
        ->assertRedirect(route('admin.roles.create'))
        ->assertSessionHasErrors($errorField);

    $this->assertDatabaseCount('roles', $initialRoleCount);

    $this->assertDatabaseMissing('roles', [
        'slug' => 'warehouse-manager',
    ]);
})->with([
    'incomplete permission list' => ['incomplete', 'permissions'],
    'duplicate permission name' => ['duplicate', 'permissions.1.name'],
    'unknown permission name' => ['unknown', 'permissions.0.name'],
]);

test('unavailable permission variants prevent role creation', function () {
    $this->seed(RoleSeeder::class);
    $this->seed(PermissionSeeder::class);
    $this->seed(RolePermissionSeeder::class);

    $adminRole = Role::where('slug', 'admin')->firstOrFail();

    $staffMember = Staff::factory()->for($adminRole)->create([
        'is_active' => true,
    ]);

    $this->actingAs($staffMember, 'staff');

    $initialRoleCount = Role::count();

    $payload = [
        'name' => 'Warehouse Manager',
        'description' => 'Manages warehouse operations',
        'permissions' => Permission::where('access_level', AccessLevel::NONE->value)
            ->get()
            ->map(fn (Permission $permission) => [
                'name' => $permission->name,
                'access_level' => AccessLevel::NONE->value,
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

    // Remove an unassigned variant after building the complete payload.
    Permission::where('name', 'manage-products')
        ->where('access_level', AccessLevel::NONE->value)
        ->firstOrFail()
        ->delete();

    $this->from(route('admin.roles.create'))
        ->post(route('admin.roles.store'), $payload)
        ->assertRedirect(route('admin.roles.create'))
        ->assertSessionHasErrors("permissions.{$productsIndex}.access_level");

    $this->assertDatabaseCount('roles', $initialRoleCount);

    $this->assertDatabaseMissing('roles', [
        'slug' => 'warehouse-manager',
    ]);
});

test('role creation rolls back when permission assignment fails', function () {
    $this->seed(RoleSeeder::class);
    $this->seed(PermissionSeeder::class);
    $this->seed(RolePermissionSeeder::class);

    $adminRole = Role::where('slug', 'admin')->firstOrFail();

    $staffMember = Staff::factory()->for($adminRole)->create([
        'is_active' => true,
    ]);

    $this->actingAs($staffMember, 'staff');

    $initialRoleCount = Role::count();

    $originalAssignments = DB::table('permission_role')
        ->orderBy('role_id')
        ->orderBy('permission_id')
        ->get()
        ->map(fn ($assignment) => (array) $assignment)
        ->all();

    $payload = [
        'name' => 'Warehouse Manager',
        'description' => 'Manages warehouse operations',
        'permissions' => Permission::where('access_level', AccessLevel::NONE->value)
            ->get()
            ->map(fn (Permission $permission) => [
                'name' => $permission->name,
                'access_level' => AccessLevel::NONE->value,
            ])
            ->values()
            ->all(),
    ];

    DB::listen(function (QueryExecuted $query): void {
        $sql = strtolower(str_replace(['`', '"'], '', $query->sql));

        if (str_starts_with($sql, 'insert into permission_role ')) {
            throw new RuntimeException('Simulated permission assignment failure.');
        }
    });

    $this->withoutExceptionHandling();

    expect(fn () => $this->post(
        route('admin.roles.store'),
        $payload,
    ))->toThrow(
        RuntimeException::class,
        'Simulated permission assignment failure.',
    );

    $this->assertDatabaseCount('roles', $initialRoleCount);

    $this->assertDatabaseMissing('roles', [
        'slug' => 'warehouse-manager',
    ]);

    $currentAssignments = DB::table('permission_role')
        ->orderBy('role_id')
        ->orderBy('permission_id')
        ->get()
        ->map(fn ($assignment) => (array) $assignment)
        ->all();

    expect($currentAssignments)->toBe($originalAssignments);
});
