<?php

use App\Enums\AccessLevel;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Staff;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;

function staffEditRoleFixture(string $name, array $levels = []): Role
{
    $role = Role::factory()->create([
        'name' => $name,
        'slug' => Str::slug($name),
    ]);

    $permissionIds = [];

    foreach ($levels as $permissionName => $level) {
        $permissionIds[] = Permission::where('name', $permissionName)
            ->where('access_level', $level->value)
            ->firstOrFail()
            ->id;
    }

    $role->permissions()->sync($permissionIds);

    return $role;
}

beforeEach(function () {
    $this->withoutVite();

    $this->seed(RoleSeeder::class);
    $this->seed(PermissionSeeder::class);
    $this->seed(RolePermissionSeeder::class);
});

test('an Admin receives the staff editor with only editable account fields', function (
    string $targetSlug,
    string $adminName,
    bool $targetActive,
) {
    $adminRole = Role::where('slug', 'admin')->firstOrFail();
    $adminRole->update(['name' => $adminName]);

    $managerRole = Role::where('slug', 'manager')->firstOrFail();
    $employeeRole = Role::where('slug', 'employee')->firstOrFail();
    $targetRole = Role::where('slug', $targetSlug)->firstOrFail();

    $actor = Staff::factory()->for($adminRole)->create([
        'is_active' => true,
    ]);

    $target = Staff::factory()->for($targetRole)->create([
        'is_active' => $targetActive,
    ]);

    $this->actingAs($actor, 'staff');

    $this->get(route('admin.staff.edit', ['staff' => $target->id]))
        ->assertOk()
        ->assertInertia(
            fn (Assert $page) => $page
                ->component('admin/staff/edit')
                ->where('staff', [
                    'id' => $target->id,
                    'first_name' => $target->first_name,
                    'last_name' => $target->last_name,
                    'email' => $target->email,
                    'role_id' => $targetRole->id,
                ])
                ->where('roles', [
                    ['id' => $adminRole->id, 'name' => $adminName],
                    ['id' => $managerRole->id, 'name' => $managerRole->name],
                    ['id' => $employeeRole->id, 'name' => $employeeRole->name],
                ])
                ->where('canChangeRole', true)
                ->where('auth.can.manageStaff', true)
        );
})->with([
    'Admin target' => ['admin', 'Admin', true],
    'Manager target' => ['manager', 'Admin', true],
    'Employee target' => ['employee', 'Admin', true],
    'inactive target' => ['employee', 'Admin', false],
    'renamed Admin role' => ['admin', 'Store Owner', true],
]);

test('staff editing themselves receive a locked role selector', function (
    string $actorType,
) {
    $role = $actorType === 'admin'
        ? Role::where('slug', 'admin')->firstOrFail()
        : staffEditRoleFixture('Staff Editor', [
            'manage-staff' => AccessLevel::EDIT,
        ]);

    $actor = Staff::factory()->for($role)->create([
        'is_active' => true,
    ]);

    $this->actingAs($actor, 'staff');

    $this->get(route('admin.staff.edit', ['staff' => $actor->id]))
        ->assertOk()
        ->assertInertia(
            fn (Assert $page) => $page
                ->component('admin/staff/edit')
                ->where('staff.id', $actor->id)
                ->where('staff.role_id', $role->id)
                ->where('canChangeRole', false)
        );
})->with([
    'Admin' => ['admin'],
    'delegated editor' => ['delegated'],
]);

test('delegated editors can access only eligible current roles and receive filtered options', function (
    array $actorPermissions,
    array $currentPermissions,
    bool $allowed,
) {
    $actorRole = staffEditRoleFixture('Account Manager', [
        'manage-staff' => AccessLevel::EDIT,
        ...$actorPermissions,
    ]);

    $currentRole = staffEditRoleFixture('Current Target', $currentPermissions);

    // The actor has no order permission, so this option must be excluded.
    staffEditRoleFixture('Forbidden Orders', [
        'manage-orders' => AccessLevel::VIEW,
    ]);

    $actor = Staff::factory()->for($actorRole)->create([
        'is_active' => true,
    ]);

    $target = Staff::factory()->for($currentRole)->create([
        'is_active' => true,
    ]);

    $this->actingAs($actor, 'staff');

    $response = $this->get(
        route('admin.staff.edit', ['staff' => $target->id]),
    );

    if (! $allowed) {
        $response->assertForbidden();

        return;
    }

    $response
        ->assertOk()
        ->assertInertia(
            fn (Assert $page) => $page
                ->component('admin/staff/edit')
                ->where('staff.id', $target->id)
                ->where('canChangeRole', true)
                ->where('roles', [
                    ['id' => $actorRole->id, 'name' => $actorRole->name],
                    ['id' => $currentRole->id, 'name' => $currentRole->name],
                ])
        );
})->with([
    'equal permissions' => [
        ['manage-products' => AccessLevel::VIEW],
        [
            'manage-staff' => AccessLevel::EDIT,
            'manage-products' => AccessLevel::VIEW,
        ],
        true,
    ],
    'lower permissions' => [
        ['manage-products' => AccessLevel::EDIT],
        ['manage-products' => AccessLevel::VIEW],
        true,
    ],
    'missing actor permission and target None' => [
        [],
        ['manage-stock' => AccessLevel::NONE],
        true,
    ],
    'current role without permissions' => [
        [],
        [],
        true,
    ],
    'higher individual permission' => [
        ['manage-products' => AccessLevel::VIEW],
        ['manage-products' => AccessLevel::EDIT],
        false,
    ],
    'permission missing from actor role' => [
        [],
        ['manage-stock' => AccessLevel::VIEW],
        false,
    ],
    'equal totals with different permissions' => [
        [
            'manage-products' => AccessLevel::VIEW,
            'manage-categories' => AccessLevel::EDIT,
        ],
        [
            'manage-staff' => AccessLevel::EDIT,
            'manage-products' => AccessLevel::EDIT,
            'manage-categories' => AccessLevel::VIEW,
        ],
        false,
    ],
]);

test('non-admins with every Edit permission cannot open the Admin editor', function (
    string $adminName,
) {
    $adminRole = Role::where('slug', 'admin')->firstOrFail();
    $adminRole->update(['name' => $adminName]);

    $actorRole = Role::factory()->create();

    $actorRole->permissions()->sync(
        $adminRole->permissions()->pluck('permissions.id')->all(),
    );

    $actor = Staff::factory()->for($actorRole)->create([
        'is_active' => true,
    ]);

    $target = Staff::factory()->for($adminRole)->create([
        'is_active' => true,
    ]);

    $this->actingAs($actor, 'staff');

    $this->get(route('admin.staff.edit', ['staff' => $target->id]))
        ->assertForbidden();
})->with([
    'original Admin name' => ['Admin'],
    'renamed Admin role' => ['Store Owner'],
]);

test('staff without Edit permission cannot open the editor', function (
    ?AccessLevel $accessLevel,
) {
    $actorRole = Role::factory()->create();

    if ($accessLevel !== null) {
        $permission = Permission::where('name', 'manage-staff')
            ->where('access_level', $accessLevel->value)
            ->firstOrFail();

        $actorRole->permissions()->attach($permission);
    }

    $actor = Staff::factory()->for($actorRole)->create([
        'is_active' => true,
    ]);

    $target = Staff::factory()
        ->for(Role::where('slug', 'employee')->firstOrFail())
        ->create();

    $this->actingAs($actor, 'staff');

    $this->get(route('admin.staff.edit', ['staff' => $target->id]))
        ->assertForbidden();
})->with([
    'View permission' => [AccessLevel::VIEW],
    'None permission' => [AccessLevel::NONE],
    'no permission assigned' => [null],
]);

test('unauthorized accounts cannot open the staff editor', function (
    string $accountType,
) {
    $target = Staff::factory()
        ->for(Role::where('slug', 'employee')->firstOrFail())
        ->create();

    if ($accountType === 'customer') {
        $this->actingAs(User::factory()->create(), 'web');
    } elseif ($accountType === 'inactive-staff') {
        $actor = Staff::factory()
            ->for(Role::where('slug', 'admin')->firstOrFail())
            ->create(['is_active' => false]);

        $this->actingAs($actor, 'staff');
    }

    $response = $this->get(
        route('admin.staff.edit', ['staff' => $target->id]),
    );

    if ($accountType === 'guest') {
        $response->assertRedirect(route('login'));
    } else {
        $response->assertForbidden();
    }
})->with([
    'guest' => ['guest'],
    'customer' => ['customer'],
    'inactive Admin' => ['inactive-staff'],
]);

test('opening the editor for missing staff returns 404', function () {
    $actor = Staff::factory()
        ->for(Role::where('slug', 'admin')->firstOrFail())
        ->create(['is_active' => true]);

    $this->actingAs($actor, 'staff');

    $this->get(route('admin.staff.edit', ['staff' => 999999999]))
        ->assertNotFound();
});
